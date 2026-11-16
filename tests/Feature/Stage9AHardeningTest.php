<?php

namespace Tests\Feature;

use App\ContentStatus;
use App\Models\ActivityLog;
use App\Models\Campus;
use App\Models\Content;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class Stage9AHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_super_admin_detail_is_read_only_and_role_protected(): void
    {
        $content = Content::factory()->create(['publication_date' => now()]);
        $this->actingAs(User::factory()->create(['role' => UserRole::SuperAdmin]))
            ->get(route('publish-calendar.index'))->assertSee(route('publish-calendar.show', $content));
        $this->get(route('publish-calendar.show', $content))->assertOk()->assertSee($content->title)->assertDontSee('name="publication_date"', false);
        $this->actingAs($content->planner)->get(route('publish-calendar.show', $content))->assertForbidden();
    }

    public function test_overflow_contains_scoped_access_paths_only(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $own = Content::factory()->count(5)->create(['planner_id' => $planner->id, 'publication_date' => now()]);
        $other = Content::factory()->create(['publication_date' => now()]);
        $response = $this->actingAs($planner)->get(route('publish-calendar.index'));
        $dayUrl = route('publish-calendar.index', ['date' => now()->format('Y-m-d')]);
        $response->assertOk()->assertSee('+3 more')->assertSee($dayUrl, false)->assertDontSee($other->content_code);
        foreach ($own->take(2) as $content) {
            $response->assertSee(route('content-planning.show', $content));
        }
        foreach ($own->skip(2) as $content) {
            $response->assertDontSee(route('content-planning.show', $content));
        }
        $dayResponse = $this->get($dayUrl)->assertOk()->assertDontSee($other->content_code);
        foreach ($own as $content) {
            $dayResponse->assertSee(route('content-planning.show', $content));
        }
    }

    public function test_invalid_calendar_filters_return_validation_errors(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::SuperAdmin]));
        foreach (['year' => 99999, 'month' => 13, 'status' => 'fake', 'section' => 'fake', 'campus_id' => 99999, 'search' => str_repeat('x', 201)] as $key => $value) {
            $this->getJson(route('publish-calendar.index', [$key => $value]))->assertUnprocessable()->assertJsonValidationErrors($key);
        }
        $admin = User::factory()->create(['role' => UserRole::AdminSocialMedia]);
        $this->actingAs($admin)->get(route('publish-calendar.index', ['campus_id' => Campus::factory()->create()->id]))->assertForbidden();
    }

    public function test_filters_and_reschedule_cannot_override_ownership(): void
    {
        $other = Content::factory()->create(['publication_date' => now(), 'status' => ContentStatus::Scheduled, 'section' => 'Task Force']);
        foreach ([UserRole::ContentPlanner, UserRole::TaskForce, UserRole::AdminSocialMedia] as $role) {
            $user = User::factory()->create(['role' => $role]);
            if ($role === UserRole::AdminSocialMedia) {
                $user->campuses()->attach(Campus::factory()->create()->id);
            }
            $this->actingAs($user)->post(route('publish-calendar.reschedule', $other), ['publication_date' => '2026-10-20T10:00'])->assertForbidden();
        }
        foreach ([UserRole::ContentPlanner, UserRole::TaskForce] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->get(route('publish-calendar.index', ['campus_id' => $other->campus_id]))->assertOk()->assertDontSee($other->content_code);
        }
        $this->actingAs(User::factory()->create(['role' => UserRole::Editor]))->get(route('publish-calendar.index'))->assertForbidden();
        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_reschedule_invalid_same_date_and_self_notification(): void
    {
        Notification::fake();
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $content = Content::factory()->create(['planner_id' => $planner->id, 'status' => ContentStatus::Scheduled, 'publication_date' => '2026-10-13T10:00']);
        $this->actingAs($planner)->postJson(route('publish-calendar.reschedule', $content), ['publication_date' => '2026-02-30T10:00'])->assertUnprocessable();
        $this->post(route('publish-calendar.reschedule', $content), ['publication_date' => '2026-10-13T10:00'])->assertRedirect();
        $this->assertDatabaseCount('activity_logs', 0);
        $this->post(route('publish-calendar.reschedule', $content), ['publication_date' => '2026-10-14T10:00'])->assertRedirect();
        $this->assertSame(['old_date' => '2026-10-13', 'new_date' => '2026-10-14'], ActivityLog::sole()->properties);
        $this->assertSame(ContentStatus::Scheduled, $content->fresh()->status);
        Notification::assertNothingSent();
    }
}
