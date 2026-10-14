<?php

namespace Tests\Feature;

use App\ContentStatus;
use App\Models\Content;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EditorAssignmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_content_planner_can_assign_editor_to_filmed_content(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $editor = User::factory()->create(['role' => UserRole::Editor, 'is_active' => true]);
        $content = Content::factory()->create([
            'planner_id' => $planner->id,
            'status' => ContentStatus::Filmed,
            'editor_id' => null,
        ]);

        $this->actingAs($planner)->post(route('content-planning.assign', $content), [
            'editor_id' => $editor->id,
        ])->assertRedirect(route('content-planning.show', $content));

        $content->refresh();
        $this->assertSame($editor->id, $content->editor_id);
        $this->assertSame(ContentStatus::OnProgress, $content->status);
    }

    public function test_content_planner_can_reassign_editor_on_progress_content(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $editor1 = User::factory()->create(['role' => UserRole::Editor, 'is_active' => true]);
        $editor2 = User::factory()->create(['role' => UserRole::Editor, 'is_active' => true]);
        $content = Content::factory()->create([
            'planner_id' => $planner->id,
            'status' => ContentStatus::OnProgress,
            'editor_id' => $editor1->id,
        ]);

        $this->actingAs($planner)->post(route('content-planning.assign', $content), [
            'editor_id' => $editor2->id,
        ])->assertRedirect();

        $content->refresh();
        $this->assertSame($editor2->id, $content->editor_id);
        $this->assertSame(ContentStatus::OnProgress, $content->status);
    }

    public function test_cannot_assign_non_editor_role(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $nonEditor = User::factory()->create(['role' => UserRole::SuperAdmin, 'is_active' => true]);
        $content = Content::factory()->create([
            'planner_id' => $planner->id,
            'status' => ContentStatus::Filmed,
        ]);

        $this->actingAs($planner)->post(route('content-planning.assign', $content), [
            'editor_id' => $nonEditor->id,
        ])->assertStatus(422);

        $content->refresh();
        $this->assertNull($content->editor_id);
    }

    public function test_cannot_assign_inactive_editor(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $editor = User::factory()->create(['role' => UserRole::Editor, 'is_active' => false]);
        $content = Content::factory()->create([
            'planner_id' => $planner->id,
            'status' => ContentStatus::Filmed,
        ]);

        $this->actingAs($planner)->post(route('content-planning.assign', $content), [
            'editor_id' => $editor->id,
        ])->assertStatus(422);

        $content->refresh();
        $this->assertNull($content->editor_id);
    }

    public function test_cannot_assign_editor_to_todo_content(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $editor = User::factory()->create(['role' => UserRole::Editor, 'is_active' => true]);
        $content = Content::factory()->create([
            'planner_id' => $planner->id,
            'status' => ContentStatus::ToDo,
        ]);

        $this->actingAs($planner)->post(route('content-planning.assign', $content), [
            'editor_id' => $editor->id,
        ])->assertStatus(422);
    }

    public function test_editor_can_only_see_own_tasks(): void
    {
        $editor1 = User::factory()->create(['role' => UserRole::Editor]);
        $editor2 = User::factory()->create(['role' => UserRole::Editor]);
        $myContent = Content::factory()->create(['editor_id' => $editor1->id]);
        $otherContent = Content::factory()->create(['editor_id' => $editor2->id]);

        $response = $this->actingAs($editor1)->get(route('my-tasks.index'));
        $response->assertOk()
            ->assertSee($myContent->title)
            ->assertDontSee($otherContent->title);
    }

    public function test_editor_cannot_access_other_editor_task_detail(): void
    {
        $editor1 = User::factory()->create(['role' => UserRole::Editor]);
        $editor2 = User::factory()->create(['role' => UserRole::Editor]);
        $otherContent = Content::factory()->create(['editor_id' => $editor2->id]);

        $this->actingAs($editor1)->get(route('my-tasks.show', $otherContent))
            ->assertForbidden();
    }

    public function test_editor_can_view_own_task_detail(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $content = Content::factory()->create(['editor_id' => $editor->id]);

        $this->actingAs($editor)->get(route('my-tasks.show', $content))
            ->assertOk()
            ->assertSee($content->title)
            ->assertSee($content->content_code);
    }

    public function test_non_editor_cannot_access_my_tasks(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);

        $this->actingAs($planner)->get(route('my-tasks.index'))
            ->assertForbidden();
    }

    public function test_planner_cannot_assign_other_planner_content(): void
    {
        $planner1 = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $planner2 = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $editor = User::factory()->create(['role' => UserRole::Editor, 'is_active' => true]);
        $content = Content::factory()->create([
            'planner_id' => $planner2->id,
            'status' => ContentStatus::Filmed,
        ]);

        $this->actingAs($planner1)->post(route('content-planning.assign', $content), [
            'editor_id' => $editor->id,
        ])->assertForbidden();
    }
}
