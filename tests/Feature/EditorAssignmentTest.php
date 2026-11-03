<?php

namespace Tests\Feature;

use App\ContentStatus;
use App\Models\ActivityLog;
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
            ->assertSee('<a href="'.route('my-tasks.show', $myContent).'"><strong class="text-slate-900">'.e($myContent->title).'</strong></a>', false)
            ->assertDontSee($otherContent->title);
    }

    public function test_approved_card_sums_all_statuses_displayed_as_approved(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        Content::factory()->count(5)->sequence(
            ['status' => ContentStatus::Approved],
            ['status' => ContentStatus::Done],
            ['status' => ContentStatus::Scheduled],
            ['status' => ContentStatus::Uploaded],
            ['status' => ContentStatus::Uploaded],
        )->create(['editor_id' => $editor->id]);
        Content::factory()->create(['editor_id' => $editor->id, 'status' => ContentStatus::OnProgress]);
        Content::factory()->create(['editor_id' => $editor->id, 'status' => ContentStatus::Canceled]);
        Content::factory()->create(['editor_id' => $editor->id, 'status' => ContentStatus::Approved, 'section' => 'Marcom']);
        $otherEditor = User::factory()->create(['role' => UserRole::Editor]);
        Content::factory()->create(['editor_id' => $otherEditor->id, 'status' => ContentStatus::Approved]);

        $response = $this->actingAs($editor)->get(route('my-tasks.index', ['status' => 'approved']));

        $response->assertOk()
            ->assertViewHas('counts', function ($counts): bool {
                $this->assertSame(5, $counts['approved']);
                $this->assertSame(1, $counts['on-progress']);
                $this->assertSame(1, $counts['canceled']);
                $this->assertSame(7, $counts->sum());

                return true;
            })
            ->assertViewHas('contents', fn ($contents): bool => $contents->total() === 5);
    }

    public function test_editor_can_filter_canceled_tasks_with_own_count(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $otherEditor = User::factory()->create(['role' => UserRole::Editor]);
        $canceled = Content::factory()->create(['editor_id' => $editor->id, 'status' => ContentStatus::Canceled]);
        $active = Content::factory()->create(['editor_id' => $editor->id, 'status' => ContentStatus::OnProgress]);
        $other = Content::factory()->create(['editor_id' => $otherEditor->id, 'status' => ContentStatus::Canceled]);

        $response = $this->actingAs($editor)->get(route('my-tasks.index', ['status' => 'canceled']));

        $response->assertOk()
            ->assertSee('href="'.route('my-tasks.index', ['status' => 'canceled']).'"', false)
            ->assertSee('value="canceled" selected', false)
            ->assertSee($canceled->title)
            ->assertDontSee($active->title)
            ->assertDontSee($other->title)
            ->assertViewHas('counts', fn ($counts): bool => $counts['canceled'] === 1)
            ->assertViewHas('contents', fn ($contents): bool => $contents->total() === 1);
    }

    public function test_canceled_filter_shows_empty_state_without_own_canceled_tasks(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        Content::factory()->create(['editor_id' => $editor->id, 'status' => ContentStatus::OnProgress]);

        $response = $this->actingAs($editor)->get(route('my-tasks.index', ['status' => 'canceled']));

        $response->assertOk()
            ->assertSee('Tidak ada tugas sesuai filter saat ini.')
            ->assertSee('value="canceled" selected', false)
            ->assertViewHas('contents', fn ($contents): bool => $contents->total() === 0);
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

    public function test_editor_history_only_shows_activities_for_selected_content(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $content = Content::factory()->create(['editor_id' => $editor->id]);
        $activity = ActivityLog::factory()->create([
            'actor_id' => $editor->id,
            'subject_type' => 'content',
            'subject_id' => $content->id,
            'action' => 'updated_production',
            'properties' => ['comment' => 'Catatan tugas terpilih'],
        ]);
        ActivityLog::factory()->create([
            'subject_type' => 'user',
            'subject_id' => $content->id,
            'properties' => ['comment' => 'Catatan rahasia pengguna'],
        ]);
        ActivityLog::factory()->create([
            'subject_type' => 'content',
            'subject_id' => Content::factory()->create()->id,
            'properties' => ['comment' => 'Catatan konten lain'],
        ]);

        $this->actingAs($editor)->get(route('my-tasks.show', ['content' => $content, 'tab' => 'history']))
            ->assertOk()
            ->assertViewHas('activities', fn ($activities) => $activities->modelKeys() === [$activity->id])
            ->assertSee('Catatan tugas terpilih')
            ->assertDontSee('Catatan rahasia pengguna')
            ->assertDontSee('Catatan konten lain');
    }

    public function test_editor_review_tab_shows_result_and_revision_action(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $content = Content::factory()->create([
            'editor_id' => $editor->id,
            'status' => ContentStatus::Revision,
            'production_result_url' => 'https://drive.google.com/file/d/editor-result/view',
            'revision_notes' => 'Perbaiki transisi video.',
        ]);

        $this->actingAs($editor)->get(route('my-tasks.show', ['content' => $content, 'tab' => 'review']))
            ->assertOk()
            ->assertSee('Informasi Review')
            ->assertSee('Buka Link Hasil Edit')
            ->assertSee('Perbaiki transisi video.')
            ->assertSee('Kirim Ulang Hasil Revisi')
            ->assertDontSee('Setujui Konten');
    }

    public function test_editor_invalid_tab_falls_back_to_read_only_information(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $content = Content::factory()->create(['editor_id' => $editor->id, 'status' => ContentStatus::Done]);

        $this->actingAs($editor)->get(route('my-tasks.show', ['content' => $content, 'tab' => 'invalid']))
            ->assertOk()
            ->assertSee('Perencanaan Konten')
            ->assertSee('Approved')
            ->assertDontSee('Kirim Tugas untuk Review')
            ->assertDontSee('Edit Konten');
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
