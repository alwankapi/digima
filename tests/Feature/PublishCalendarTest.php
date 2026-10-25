<?php

namespace Tests\Feature;

use App\ContentStatus;
use App\Models\Campus;
use App\Models\Content;
use App\Models\User;
use App\Notifications\ContentRescheduled;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PublishCalendarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_content_planner_sees_only_own_events(): void
    {
        $planner1 = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $planner2 = User::factory()->create(['role' => UserRole::ContentPlanner]);

        $content1 = Content::factory()->create([
            'planner_id' => $planner1->id,
            'publication_date' => now(),
            'status' => ContentStatus::Scheduled,
        ]);
        $content2 = Content::factory()->create([
            'planner_id' => $planner2->id,
            'publication_date' => now(),
            'status' => ContentStatus::Scheduled,
        ]);

        $response = $this->actingAs($planner1)->get(route('publish-calendar.index'));
        $response->assertOk()
            ->assertSee($content1->content_code)
            ->assertDontSee($content2->content_code);
    }

    public function test_admin_social_media_sees_only_authorized_campus(): void
    {
        $adminSM = User::factory()->create(['role' => UserRole::AdminSocialMedia]);
        $campus1 = Campus::factory()->create();
        $campus2 = Campus::factory()->create();
        $adminSM->campuses()->attach($campus1->id);

        $content1 = Content::factory()->create([
            'campus_id' => $campus1->id,
            'publication_date' => now(),
            'status' => ContentStatus::Scheduled,
        ]);
        $content2 = Content::factory()->create([
            'campus_id' => $campus2->id,
            'publication_date' => now(),
            'status' => ContentStatus::Scheduled,
        ]);

        $response = $this->actingAs($adminSM)->get(route('publish-calendar.index'));
        $response->assertOk()
            ->assertSee($content1->content_code)
            ->assertDontSee($content2->content_code);
    }

    public function test_admin_social_media_forbidden_for_unauthorized_campus_filter(): void
    {
        $adminSM = User::factory()->create(['role' => UserRole::AdminSocialMedia]);
        $campus1 = Campus::factory()->create();
        $campus2 = Campus::factory()->create();
        $adminSM->campuses()->attach($campus1->id);

        $this->actingAs($adminSM)
            ->get(route('publish-calendar.index', ['campus' => $campus2->id]))
            ->assertForbidden();
    }

    public function test_task_force_sees_only_own_content(): void
    {
        $tf1 = User::factory()->create(['role' => UserRole::TaskForce]);
        $tf2 = User::factory()->create(['role' => UserRole::TaskForce]);

        $content1 = Content::factory()->create([
            'task_force_id' => $tf1->id,
            'section' => 'Task Force',
            'publication_date' => now(),
            'status' => ContentStatus::Done,
        ]);
        $content2 = Content::factory()->create([
            'task_force_id' => $tf2->id,
            'section' => 'Task Force',
            'publication_date' => now(),
            'status' => ContentStatus::Done,
        ]);

        $response = $this->actingAs($tf1)->get(route('publish-calendar.index'));
        $response->assertOk()
            ->assertSee($content1->content_code)
            ->assertDontSee($content2->content_code);
    }

    public function test_editor_cannot_access_calendar(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor]);

        $this->actingAs($editor)
            ->get(route('publish-calendar.index'))
            ->assertForbidden();
    }

    public function test_calendar_filters_work(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $scheduled = Content::factory()->create([
            'planner_id' => $planner->id,
            'publication_date' => now(),
            'status' => ContentStatus::Scheduled,
            'section' => 'DIGIMA',
        ]);
        $done = Content::factory()->create([
            'planner_id' => $planner->id,
            'publication_date' => now(),
            'status' => ContentStatus::Done,
            'section' => 'Marcom',
        ]);

        $this->actingAs($planner)
            ->get(route('publish-calendar.index', ['status' => 'scheduled']))
            ->assertSee($scheduled->content_code)
            ->assertDontSee($done->content_code);
    }

    public function test_reschedule_changes_date_without_status(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $content = Content::factory()->create([
            'planner_id' => $planner->id,
            'publication_date' => now(),
            'status' => ContentStatus::Scheduled,
        ]);

        $newDate = now()->addWeek();

        $this->actingAs($planner)
            ->post(route('publish-calendar.reschedule', $content), [
                'publication_date' => $newDate->format('Y-m-d'),
            ])
            ->assertRedirect();

        $content->refresh();
        $this->assertTrue($content->publication_date->isSameDay($newDate));
        $this->assertSame(ContentStatus::Scheduled, $content->status);
    }

    public function test_reschedule_creates_activity_log(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $content = Content::factory()->create([
            'planner_id' => $planner->id,
            'publication_date' => now(),
            'status' => ContentStatus::Scheduled,
        ]);

        $this->actingAs($planner)
            ->post(route('publish-calendar.reschedule', $content), [
                'publication_date' => now()->addWeek()->format('Y-m-d'),
            ]);

        $this->assertDatabaseHas('activity_logs', [
            'subject_type' => Content::class,
            'subject_id' => $content->id,
            'action' => 'publication_rescheduled',
        ]);
    }

    public function test_reschedule_notification_sent_to_planner(): void
    {
        Notification::fake();

        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $adminSM = User::factory()->create(['role' => UserRole::AdminSocialMedia]);
        $campus = Campus::factory()->create();
        $adminSM->campuses()->attach($campus->id);

        $content = Content::factory()->create([
            'planner_id' => $planner->id,
            'campus_id' => $campus->id,
            'publication_date' => now(),
            'status' => ContentStatus::Scheduled,
        ]);

        $this->actingAs($adminSM)
            ->post(route('publish-calendar.reschedule', $content), [
                'publication_date' => now()->addWeek()->format('Y-m-d'),
            ]);

        Notification::assertSentTo($planner, ContentRescheduled::class);
    }

    public function test_unauthorized_user_cannot_reschedule(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $content = Content::factory()->create([
            'planner_id' => $planner->id,
            'publication_date' => now(),
            'status' => ContentStatus::Scheduled,
        ]);

        $this->actingAs($editor)
            ->post(route('publish-calendar.reschedule', $content), [
                'publication_date' => now()->addWeek()->format('Y-m-d'),
            ])
            ->assertForbidden();
    }
}
