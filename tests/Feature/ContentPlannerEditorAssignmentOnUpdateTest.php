<?php

namespace Tests\Feature;

use App\ContentStatus;
use App\Models\Content;
use App\Models\User;
use App\Notifications\EditorAssigned;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ContentPlannerEditorAssignmentOnUpdateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Notification::fake();
    }

    public function test_todo_edit_form_shows_active_editors(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $editor = User::factory()->create(['name' => 'Editor Aktif', 'role' => UserRole::Editor]);
        User::factory()->create(['name' => 'Editor Nonaktif', 'is_active' => false]);
        $content = Content::factory()->create(['planner_id' => $planner->id]);

        $this->actingAs($planner)->get(route('content-planning.edit', $content))
            ->assertOk()->assertSee('name="editor_id"', false)
            ->assertSee($editor->name)->assertDontSee('Editor Nonaktif');
    }

    #[DataProvider('assignableStatuses')]
    public function test_edit_can_assign_or_replace_editor(ContentStatus $status, ?string $affiliation): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner, 'affiliation' => $affiliation]);
        $editor = User::factory()->create();
        $oldEditor = $status === ContentStatus::OnProgress ? User::factory()->create() : null;
        $content = Content::factory()->create([
            'planner_id' => $planner->id, 'status' => $status,
            'section' => $affiliation === 'Rankpillar' ? null : 'DIGIMA',
            'editor_id' => $oldEditor?->id, 'is_priority' => $status === ContentStatus::ToDo,
        ]);

        $this->actingAs($planner)->patch(route('content-planning.update', $content), $this->payload($content, $editor->id))
            ->assertRedirect(route('content-planning.show', $content));

        $this->assertSame($editor->id, $content->fresh()->editor_id);
        $this->assertSame(ContentStatus::OnProgress, $content->fresh()->status);
        $this->assertFalse($content->fresh()->is_priority);
        $this->assertDatabaseHas('activity_logs', [
            'subject_id' => $content->id,
            'action' => $oldEditor ? 'reassigned_editor' : 'assigned_editor',
        ]);
        Notification::assertSentTo($editor, EditorAssigned::class);
        $this->actingAs($editor)->get(route('my-tasks.index'))->assertOk()->assertSee($content->title);
    }

    public static function assignableStatuses(): array
    {
        return [
            'todo' => [ContentStatus::ToDo, null],
            'rankpillar' => [ContentStatus::ToDo, 'Rankpillar'],
            'filmed' => [ContentStatus::Filmed, null],
            'reassign' => [ContentStatus::OnProgress, null],
        ];
    }

    public function test_edit_without_editor_preserves_todo_status(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $content = Content::factory()->create(['planner_id' => $planner->id]);

        $this->actingAs($planner)->patch(route('content-planning.update', $content), $this->payload($content, null))
            ->assertRedirect();

        $this->assertNull($content->fresh()->editor_id);
        $this->assertSame(ContentStatus::ToDo, $content->fresh()->status);
        Notification::assertNothingSent();
    }

    #[DataProvider('invalidAssignments')]
    public function test_invalid_assignment_rolls_back_content_changes(string $role, bool $active, ContentStatus $status): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $editor = User::factory()->create(['role' => $role, 'is_active' => $active]);
        $content = Content::factory()->create(['planner_id' => $planner->id, 'status' => $status]);
        $data = $this->payload($content, $editor->id);
        $data['title'] = 'Perubahan harus dibatalkan';

        $this->actingAs($planner)->patch(route('content-planning.update', $content), $data)->assertStatus(422);

        $this->assertSame($content->title, $content->fresh()->title);
        $this->assertNull($content->fresh()->editor_id);
        $this->assertSame($status, $content->fresh()->status);
        Notification::assertNothingSent();
    }

    public static function invalidAssignments(): array
    {
        return [
            'non-editor' => [UserRole::SuperAdmin->value, true, ContentStatus::ToDo],
            'inactive' => [UserRole::Editor->value, false, ContentStatus::ToDo],
            'completed' => [UserRole::Editor->value, true, ContentStatus::Done],
        ];
    }

    public function test_unchanged_editor_does_not_send_another_assignment_notification(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $editor = User::factory()->create();
        $content = Content::factory()->create([
            'planner_id' => $planner->id, 'editor_id' => $editor->id, 'status' => ContentStatus::OnProgress,
        ]);

        $this->actingAs($planner)->get(route('content-planning.edit', $content))
            ->assertOk()->assertSee('value="'.$editor->id.'" selected', false);
        $this->patch(route('content-planning.update', $content), $this->payload($content, $editor->id))->assertRedirect();

        $this->assertSame($editor->id, $content->fresh()->editor_id);
        Notification::assertNothingSent();
    }

    public function test_planner_cannot_edit_or_assign_other_planners_content(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $editor = User::factory()->create();
        $content = Content::factory()->create();

        $this->actingAs($planner)->get(route('content-planning.edit', $content))->assertForbidden();
        $this->patch(route('content-planning.update', $content), $this->payload($content, $editor->id))->assertForbidden();

        $this->assertNull($content->fresh()->editor_id);
        Notification::assertNothingSent();
    }

    public function test_marcom_content_cannot_receive_editor_through_edit(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $editor = User::factory()->create();
        $content = Content::factory()->create([
            'planner_id' => $planner->id, 'section' => 'Marcom', 'status' => ContentStatus::Done,
        ]);
        $data = $this->payload($content, $editor->id);
        $data['asset_link'] = 'https://example.com/asset';
        $data['publication_date'] = now()->addWeek()->format('Y-m-d\TH:i');

        $this->actingAs($planner)->get(route('content-planning.edit', $content))
            ->assertOk()->assertDontSee('name="editor_id"', false);
        $this->patch(route('content-planning.update', $content), $data)->assertSessionHasErrors('editor_id');

        $this->assertNull($content->fresh()->editor_id);
        Notification::assertNothingSent();
    }

    private function payload(Content $content, ?int $editorId): array
    {
        return [
            'title' => $content->title, 'campus_id' => $content->campus_id,
            'section' => $content->section, 'content_pillar_id' => $content->content_pillar_id,
            'content_type_id' => $content->content_type_id, 'editor_id' => $editorId,
            'draft_date' => $content->draft_date->format('Y-m-d'),
            'production_deadline' => $content->production_deadline->format('Y-m-d\TH:i'),
        ];
    }
}
