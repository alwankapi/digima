<?php

namespace Tests\Feature;

use App\ContentStatus;
use App\Models\ActivityLog;
use App\Models\Campus;
use App\Models\Content;
use App\Models\Platform;
use App\Models\User;
use App\Notifications\EditorAssigned;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class Stage9AUsabilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_operational_navigation_uses_existing_routes_and_active_states(): void
    {
        foreach ([
            [UserRole::AdminSocialMedia, 'admin-social-media.index', 'publication', 'Publikasi'],
            [UserRole::TaskForce, 'task-force.index', 'finished-content', 'Konten Jadi'],
            [UserRole::Editor, 'my-tasks.index', 'my-tasks', 'Tugas Saya'],
            [UserRole::ContentPlanner, 'content-planning.review', 'review', 'Review'],
        ] as [$role, $route, $page, $label]) {
            $user = User::factory()->create(['role' => $role]);
            $response = $this->actingAs($user)->get(route($route));
            $response->assertOk()->assertSee('href="'.route($route).'"  aria-current="page"', false)
                ->assertSee($label)->assertSee('id="mobileMenu"', false)->assertSee(route($role->value.'.dashboard'));
            $response->assertDontSee('href="#"', false);
            if ($role !== UserRole::Editor) {
                $response->assertSee(route('publish-calendar.index'));
            }
            if ($role === UserRole::ContentPlanner) {
                $response->assertSee(route('content-planning.index'));
            }
        }
    }

    public function test_admin_calendar_matches_publication_scope_and_period(): void
    {
        $admin = User::factory()->create(['role' => UserRole::AdminSocialMedia]);
        $campus = Campus::factory()->create();
        $admin->campuses()->attach($campus);
        $visible = Content::factory()->create(['campus_id' => $campus->id, 'status' => ContentStatus::Scheduled, 'publication_date' => '2026-10-17T10:00']);
        $hidden = Content::factory()->create(['status' => ContentStatus::Scheduled, 'publication_date' => '2026-10-17T10:00']);
        $draft = Content::factory()->create(['campus_id' => $campus->id, 'status' => ContentStatus::ToDo, 'publication_date' => '2026-10-17T10:00']);
        $undated = Content::factory()->create(['campus_id' => $campus->id, 'status' => ContentStatus::Done, 'publication_date' => null]);
        $later = Content::factory()->create(['campus_id' => $campus->id, 'status' => ContentStatus::Uploaded, 'publication_date' => '2026-12-17T10:00']);
        $this->actingAs($admin)->get(route('admin-social-media.index'))->assertOk()->assertSee($visible->content_code)
            ->assertSee($undated->content_code)->assertSee($later->content_code)->assertDontSee($hidden->content_code)->assertDontSee($draft->content_code);
        $this->get(route('admin-social-media.show', $undated))->assertOk()->assertSee('Belum dijadwalkan');
        $this->get(route('publish-calendar.index', ['year' => 2026, 'month' => 10]))->assertOk()
            ->assertSee($visible->content_code)->assertDontSee($hidden->content_code)->assertDontSee($draft->content_code)
            ->assertDontSee($undated->content_code)->assertDontSee($later->content_code);
    }

    public function test_task_force_calendar_requires_own_content_and_correct_period(): void
    {
        $owner = User::factory()->create(['role' => UserRole::TaskForce]);
        $own = Content::factory()->create(['planner_id' => $owner->id, 'task_force_id' => $owner->id, 'section' => 'Task Force', 'status' => ContentStatus::Done, 'publication_date' => '2026-10-17T10:00']);
        $other = Content::factory()->create(['task_force_id' => User::factory()->create(['role' => UserRole::TaskForce])->id, 'section' => 'Task Force', 'publication_date' => '2026-10-17T10:00']);
        $this->actingAs($owner)->get(route('task-force.index'))->assertOk()->assertSee($own->content_code)->assertDontSee($other->content_code);
        $this->get(route('publish-calendar.index', ['year' => 2026, 'month' => 10]))->assertOk()->assertSee($own->content_code)->assertDontSee($other->content_code);
        $this->get(route('publish-calendar.index', ['year' => 2026, 'month' => 12]))->assertOk()->assertDontSee($own->content_code)
            ->assertSee('Belum ada jadwal publikasi pada periode ini.')->assertSee(route('task-force.create'))->assertSee('Bulan ini');
    }

    public function test_empty_calendar_explains_missing_campus_and_offers_filter_reset(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::AdminSocialMedia]))
            ->get(route('publish-calendar.index'))->assertOk()->assertSee('Belum ada kampus yang ditugaskan. Hubungi Super Admin.');
        $campus = Campus::factory()->create();
        $this->actingAs(User::factory()->create(['role' => UserRole::SuperAdmin]))
            ->get(route('publish-calendar.index', ['campus_id' => $campus->id, 'year' => 2026, 'month' => 10]))
            ->assertOk()->assertSee('Reset')->assertSee('Bulan ini')->assertSee('Belum ada jadwal publikasi pada periode ini.');
    }

    public function test_create_and_detail_assignment_deliver_tasks_only_to_selected_editor(): void
    {
        Notification::fake();
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $other = User::factory()->create(['role' => UserRole::Editor]);
        $template = Content::factory()->create(['planner_id' => $planner->id, 'section' => 'DIGIMA', 'status' => ContentStatus::Filmed, 'editor_id' => null]);
        $platform = Platform::factory()->create();
        $this->actingAs($planner)->post(route('content-planning.store'), [
            'title' => 'Assigned during creation', 'section' => 'DIGIMA', 'campus_id' => $template->campus_id,
            'content_pillar_id' => $template->content_pillar_id, 'content_type_id' => $template->content_type_id,
            'platforms' => [$platform->id], 'editor_id' => $editor->id,
            'draft_date' => '2026-10-13', 'production_deadline' => '2026-10-20T17:00',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $created = Content::where('title', 'Assigned during creation')->sole();
        $this->assertSame($editor->id, $created->editor_id);
        $this->assertSame(ContentStatus::OnProgress, $created->status);
        $this->post(route('content-planning.assign', $template), ['editor_id' => $editor->id])->assertRedirect();
        $this->assertSame($editor->id, $template->fresh()->editor_id);
        $this->get(route('content-planning.show', $template))->assertSee('Editor ID '.$editor->id)->assertSee($editor->email);
        $this->actingAs($editor)->get(route('my-tasks.index'))->assertOk()->assertSee($created->content_code)->assertSee($template->content_code);
        $this->get(route('my-tasks.show', $created))->assertOk();
        $this->actingAs($other)->get(route('my-tasks.index'))->assertOk()->assertDontSee($created->content_code)->assertDontSee($template->content_code)->assertSee('Belum ada tugas yang ditugaskan kepada Anda.');
        $this->get(route('my-tasks.show', $created))->assertForbidden();
        Notification::assertSentTo($editor, EditorAssigned::class);
    }

    public function test_super_admin_detail_is_read_only_with_both_activity_log_formats(): void
    {
        $admin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $content = Content::factory()->create(['title' => '<script>alert(1)</script>', 'asset_link' => 'javascript:alert(1)', 'brief' => null]);
        foreach ([Content::class, 'content'] as $type) {
            ActivityLog::create(['actor_id' => $admin->id, 'subject_type' => $type, 'subject_id' => $content->id, 'action' => 'created', 'properties' => ['description' => $type]]);
        }
        $this->actingAs($admin)->get(route('publish-calendar.show', $content))->assertOk()->assertSee($content->title)
            ->assertSeeText('Tim & Materi')->assertSee('Riwayat Aktivitas')->assertSee(Content::class)
            ->assertDontSee('<script>alert(1)</script>', false)->assertDontSee('href="javascript:', false)
            ->assertDontSee('name="publication_date"', false)->assertDontSee('Edit Konten');
        $this->actingAs(User::factory()->create(['role' => UserRole::Editor]))->get(route('publish-calendar.show', $content))->assertForbidden();
    }
}
