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
            ->assertSee($content1->title)
            ->assertDontSee($content2->title);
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
            ->assertSee($content1->title)
            ->assertDontSee($content2->title);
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
            ->assertSee($content1->title)
            ->assertDontSee($content2->title);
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
            ->assertSee($scheduled->title)
            ->assertDontSee($done->title);
    }

    public function test_daily_list_respects_date_and_role_scope(): void
    {
        foreach ([UserRole::SuperAdmin, UserRole::ContentPlanner, UserRole::AdminSocialMedia, UserRole::TaskForce] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $campus = Campus::factory()->create();
            $user->campuses()->attach($campus);
            $attributes = [
                'planner_id' => $user->id,
                'task_force_id' => $user->id,
                'campus_id' => $campus->id,
                'section' => 'Task Force',
                'publication_date' => '2026-10-15T10:00',
                'status' => ContentStatus::Scheduled,
            ];
            $contents = Content::factory()->count(3)->create($attributes);
            $otherDate = Content::factory()->create(array_merge($attributes, ['publication_date' => '2026-10-16T10:00']));
            $hidden = Content::factory()->create(['publication_date' => '2026-10-15T10:00', 'status' => ContentStatus::Scheduled]);

            $response = $this->actingAs($user)->get(route('publish-calendar.index', ['date' => '2026-10-15']))
                ->assertOk()->assertDontSee($otherDate->title);
            foreach ($contents as $content) {
                $response->assertSee($content->title);
            }
            if ($role === UserRole::SuperAdmin) {
                $response->assertSee($hidden->title);
            } else {
                $response->assertDontSee($hidden->title);
            }
        }
    }

    public function test_empty_day_and_invalid_date(): void
    {
        $user = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $this->actingAs($user)->get(route('publish-calendar.index', ['date' => '2026-11-01']))
            ->assertOk()->assertSee('Tidak ada konten hari ini.');
        $this->getJson(route('publish-calendar.index', ['date' => '2026-02-30']))
            ->assertUnprocessable()->assertJsonValidationErrors('date');
    }

    public function test_daily_list_preserves_filters(): void
    {
        $user = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $content = Content::factory()->create(['publication_date' => '2026-10-15T10:00', 'status' => ContentStatus::Scheduled]);
        $this->actingAs($user)->get(route('publish-calendar.index', ['date' => '2026-10-15', 'status' => 'uploaded']))
            ->assertOk()->assertDontSee($content->title)->assertSee('Tidak ada konten hari ini.');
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
                'publication_date' => $newDate->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect();

        $content->refresh();
        $this->assertTrue($content->publication_date->isSameDay($newDate));
        $this->assertSame(ContentStatus::Scheduled, $content->status);
    }

    public function test_admin_can_reschedule_time_on_the_same_day(): void
    {
        Notification::fake();
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $admin = User::factory()->create(['role' => UserRole::AdminSocialMedia]);
        $campus = Campus::factory()->create();
        $admin->campuses()->attach($campus);
        $content = Content::factory()->create([
            'planner_id' => $planner->id,
            'campus_id' => $campus->id,
            'publication_date' => '2026-11-20 10:00:00',
            'status' => ContentStatus::Scheduled,
        ]);

        $this->actingAs($admin)
            ->post(route('publish-calendar.reschedule', $content), [
                'publication_date' => '2026-11-20T14:30',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Tanggal publikasi berhasil diubah.')
            ->assertSessionMissing('error');

        $this->assertDatabaseHas('contents', [
            'id' => $content->id,
            'publication_date' => '2026-11-20 14:30:00',
            'status' => ContentStatus::Scheduled->value,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'subject_type' => Content::class,
            'subject_id' => $content->id,
            'action' => 'publication_rescheduled',
        ]);
        Notification::assertSentTo($planner, ContentRescheduled::class);
    }

    public function test_unchanged_publication_schedule_returns_error_without_side_effects(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role' => UserRole::AdminSocialMedia]);
        $campus = Campus::factory()->create();
        $admin->campuses()->attach($campus);
        $content = Content::factory()->create([
            'campus_id' => $campus->id,
            'publication_date' => '2026-11-20 10:00:00',
            'status' => ContentStatus::Scheduled,
        ]);

        $this->actingAs($admin)
            ->post(route('publish-calendar.reschedule', $content), [
                'publication_date' => '2026-11-20T10:00',
            ])
            ->assertRedirect()
            ->assertSessionHas('error', 'Tanggal publikasi tidak berubah. Pilih tanggal atau jam yang berbeda.')
            ->assertSessionMissing('success');

        $this->assertDatabaseHas('contents', [
            'id' => $content->id,
            'publication_date' => '2026-11-20 10:00:00',
            'status' => ContentStatus::Scheduled->value,
        ]);
        $this->assertDatabaseMissing('activity_logs', [
            'subject_type' => Content::class,
            'subject_id' => $content->id,
            'action' => 'publication_rescheduled',
        ]);
        Notification::assertNothingSent();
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
                'publication_date' => now()->addWeek()->format('Y-m-d\TH:i'),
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
                'publication_date' => now()->addWeek()->format('Y-m-d\TH:i'),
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
                'publication_date' => now()->addWeek()->format('Y-m-d\TH:i'),
            ])
            ->assertForbidden();
    }
}
