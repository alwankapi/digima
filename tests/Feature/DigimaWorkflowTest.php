<?php

namespace Tests\Feature;

use App\ContentStatus;
use App\Models\Content;
use App\Models\Platform;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DigimaWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_planner_marks_own_draft_filmed_and_priority_disappears(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $content = Content::factory()->create(['planner_id' => $planner->id, 'is_priority' => true]);
        $this->actingAs($planner)->get(route('content-planning.show', $content))->assertOk()->assertSee('Tandai Sudah Syuting');
        $this->post(route('content-planning.filmed', $content))->assertRedirect();
        $this->assertSame(ContentStatus::Filmed, $content->fresh()->status);
        $this->assertFalse($content->fresh()->is_priority);
        $this->get(route('content-planning.edit', $content))->assertOk()->assertDontSee('id="is_priority"', false);
        $this->post(route('content-planning.filmed', $content))->assertUnprocessable();
        $this->assertDatabaseHas('activity_logs', ['subject_id' => $content->id, 'action' => 'filmed']);
    }

    public function test_other_planner_and_editor_cannot_mark_filmed_or_cancel(): void
    {
        $content = Content::factory()->create();
        foreach ([UserRole::ContentPlanner, UserRole::Editor, UserRole::SuperAdmin] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user)->post(route('content-planning.filmed', $content))->assertForbidden();
            $this->post(route('content-planning.cancel', $content))->assertForbidden();
        }
        $this->assertSame(ContentStatus::ToDo, $content->fresh()->status);
    }

    public static function workflowStatuses(): array
    {
        return array_map(fn (ContentStatus $status): array => [$status], ContentStatus::cases());
    }

    #[DataProvider('workflowStatuses')]
    public function test_owner_can_cancel_from_any_status(ContentStatus $status): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $content = Content::factory()->create(['planner_id' => $planner->id, 'status' => $status]);
        $response = $this->actingAs($planner)->post(route('content-planning.cancel', $content), [
            'cancellation_reason' => 'Perubahan rencana konten.',
        ]);
        if ($status === ContentStatus::Canceled) {
            $response->assertUnprocessable();
        } else {
            $response->assertRedirect();
        }
        $this->assertSame(ContentStatus::Canceled, $content->fresh()->status);
    }

    public function test_admin_schedules_and_one_link_completes_multiple_platform_content(): void
    {
        $admin = User::factory()->create(['role' => UserRole::AdminSocialMedia]);
        $content = Content::factory()->create(['status' => ContentStatus::Done]);
        $admin->campuses()->attach($content->campus_id);
        $platforms = Platform::factory()->count(2)->create();
        $content->platforms()->attach($platforms->modelKeys());
        $this->actingAs($admin)->post(route('publish-calendar.reschedule', $content), ['publication_date' => '2027-01-01T10:00'])->assertRedirect();
        $this->assertSame(ContentStatus::Scheduled, $content->fresh()->status);
        $this->get(route('admin-social-media.show', $content))->assertOk()->assertSee('Penting: link publikasi belum diisi.');
        $this->post(route('link-upload.store', $content), ['platform_id' => $platforms->first()->id, 'link' => ''])->assertSessionHasErrors('link');
        $this->assertSame(ContentStatus::Scheduled, $content->fresh()->status);
        $this->post(route('link-upload.store', $content), ['platform_id' => $platforms->first()->id, 'link' => 'https://example.com/published'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(ContentStatus::Uploaded, $content->fresh()->status);
        $this->assertSame(1, $content->linkUploads()->count());
        $this->get(route('admin-social-media.show', $content))->assertOk()->assertDontSee('Penting: link publikasi belum diisi.');
    }

    public function test_superadmin_cannot_change_publication_schedule(): void
    {
        $admin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $content = Content::factory()->create(['status' => ContentStatus::Done]);
        $this->actingAs($admin)->post(route('publish-calendar.reschedule', $content), ['publication_date' => '2027-01-01T10:00'])->assertForbidden();
        $this->assertNull($content->fresh()->publication_date);
    }
}
