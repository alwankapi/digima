<?php

namespace Tests\Feature;

use App\ContentStatus;
use App\Models\Campus;
use App\Models\Content;
use App\Models\ContentPillar;
use App\Models\ContentType;
use App\Models\Platform;
use App\Models\User;
use App\Notifications\EditorAssigned;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ContentPlannerEditorAssignmentOnCreateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function createContentData($overrides = [])
    {
        $campus = Campus::factory()->create();
        $pillar = ContentPillar::factory()->create();
        $type = ContentType::factory()->create();
        $platform = Platform::factory()->create();

        return array_merge([
            'title' => 'Test Content',
            'campus_id' => $campus->id,
            'section' => 'DIGIMA',
            'content_pillar_id' => $pillar->id,
            'content_type_id' => $type->id,
            'platforms' => [$platform->id],
            'draft_date' => now()->format('Y-m-d'),
            'production_deadline' => now()->addWeek()->format('Y-m-d\TH:i'),
        ], $overrides);
    }

    public function test_planner_can_create_with_editor(): void
    {
        Notification::fake();
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $editor = User::factory()->create(['role' => UserRole::Editor, 'is_active' => true]);

        $data = $this->createContentData(['editor_id' => $editor->id, 'title' => 'With Editor']);

        $this->actingAs($planner)->post(route('content-planning.store'), $data)
            ->assertRedirect(route('content-planning.index'));

        $content = Content::where('title', 'With Editor')->first();
        $this->assertEquals($editor->id, $content->editor_id);
        $this->assertEquals(ContentStatus::OnProgress, $content->status);
        $this->assertDatabaseHas('activity_logs', ['action' => 'assigned_editor', 'subject_id' => $content->id]);
        Notification::assertSentTo($editor, EditorAssigned::class);
    }

    public function test_planner_can_create_without_editor(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $data = $this->createContentData(['title' => 'Without Editor']);

        $this->actingAs($planner)->post(route('content-planning.store'), $data)
            ->assertRedirect(route('content-planning.index'));

        $content = Content::where('title', 'Without Editor')->first();
        $this->assertNull($content->editor_id);
        $this->assertEquals(ContentStatus::ToDo, $content->status);
    }

    public function test_editor_sees_assigned_task(): void
    {
        Notification::fake();
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $editor = User::factory()->create(['role' => UserRole::Editor, 'is_active' => true]);
        $data = $this->createContentData(['editor_id' => $editor->id, 'title' => 'Editor Task']);

        $this->actingAs($planner)->post(route('content-planning.store'), $data);

        $this->actingAs($editor)->get(route('my-tasks.index'))
            ->assertOk()->assertSee('Editor Task');
    }

    public function test_other_editor_does_not_see_task(): void
    {
        Notification::fake();
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $editor1 = User::factory()->create(['role' => UserRole::Editor, 'is_active' => true]);
        $editor2 = User::factory()->create(['role' => UserRole::Editor, 'is_active' => true]);
        $data = $this->createContentData(['editor_id' => $editor1->id, 'title' => 'For Editor1']);

        $this->actingAs($planner)->post(route('content-planning.store'), $data);

        $this->actingAs($editor2)->get(route('my-tasks.index'))
            ->assertOk()->assertDontSee('For Editor1');
    }

    public function test_cannot_assign_non_editor(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $admin = User::factory()->create(['role' => UserRole::SuperAdmin, 'is_active' => true]);
        $data = $this->createContentData(['editor_id' => $admin->id]);

        $this->actingAs($planner)->post(route('content-planning.store'), $data)
            ->assertStatus(422);
    }

    public function test_cannot_assign_inactive_editor(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $editor = User::factory()->create(['role' => UserRole::Editor, 'is_active' => false]);
        $data = $this->createContentData(['editor_id' => $editor->id]);

        $this->actingAs($planner)->post(route('content-planning.store'), $data)
            ->assertStatus(422);
    }

    public function test_existing_assign_from_detail_works(): void
    {
        Notification::fake();
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $editor = User::factory()->create(['role' => UserRole::Editor, 'is_active' => true]);
        $content = Content::factory()->create(['planner_id' => $planner->id, 'status' => ContentStatus::Filmed]);

        $this->actingAs($planner)->post(route('content-planning.assign', $content), ['editor_id' => $editor->id])
            ->assertRedirect(route('content-planning.show', $content));

        $content->refresh();
        $this->assertEquals($editor->id, $content->editor_id);
        $this->assertEquals(ContentStatus::OnProgress, $content->status);
        Notification::assertSentTo($editor, EditorAssigned::class);
    }

    public function test_reassignment_works(): void
    {
        Notification::fake();
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $editor1 = User::factory()->create(['role' => UserRole::Editor, 'is_active' => true]);
        $editor2 = User::factory()->create(['role' => UserRole::Editor, 'is_active' => true]);
        $content = Content::factory()->create([
            'planner_id' => $planner->id,
            'status' => ContentStatus::OnProgress,
            'editor_id' => $editor1->id,
        ]);

        $this->actingAs($planner)->post(route('content-planning.assign', $content), ['editor_id' => $editor2->id]);

        $content->refresh();
        $this->assertEquals($editor2->id, $content->editor_id);

        $this->actingAs($editor1)->get(route('my-tasks.index'))->assertDontSee($content->title);
        $this->actingAs($editor2)->get(route('my-tasks.index'))->assertSee($content->title);
        Notification::assertSentTo($editor2, EditorAssigned::class);
    }
}
