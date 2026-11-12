<?php

namespace Tests\Feature;

use App\ContentStatus;
use App\Models\Content;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardChartTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo(now()->setDate(2026, 10, 24)->setTime(12, 0));
    }

    public function test_chart_counts_seven_days_including_empty_days_and_excludes_outside_dates(): void
    {
        $user = User::factory()->create(['role' => UserRole::SuperAdmin]);
        foreach (['2026-10-17 23:59:59', '2026-10-18 00:00:00', '2026-10-24 09:00:00', '2026-10-24 23:59:59', '2026-10-25 00:00:00'] as $date) {
            Content::factory()->create(['created_at' => $date]);
        }

        $response = $this->actingAs($user)->get(route('super-admin.dashboard'));

        $response->assertOk()->assertSee('id="content-chart"', false)
            ->assertViewHas('contentChart', function (array $chart): bool {
                $this->assertCount(7, $chart['categories']);
                $this->assertStringStartsWith('18 ', $chart['categories'][0]);
                $this->assertStringStartsWith('24 ', $chart['categories'][6]);
                $this->assertSame([1, 0, 0, 0, 0, 0, 2], $chart['data']);

                return true;
            });
    }

    public function test_chart_only_counts_contents_visible_to_planner_and_editor(): void
    {
        foreach ([UserRole::ContentPlanner, UserRole::Editor] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $column = $role === UserRole::ContentPlanner ? 'planner_id' : 'editor_id';
            Content::factory()->create([$column => $user->id]);
            Content::factory()->create();

            $this->actingAs($user)->get(route($role->value.'.dashboard'))
                ->assertOk()
                ->assertViewHas('contentChart', fn (array $chart): bool => $chart['data'] === [0, 0, 0, 0, 0, 0, 1]);
        }
    }

    public function test_status_chart_counts_all_periods_and_includes_empty_statuses(): void
    {
        $user = User::factory()->create(['role' => UserRole::SuperAdmin]);
        Content::factory()->count(2)->create(['status' => ContentStatus::Done, 'created_at' => now()->subMonth()]);
        Content::factory()->create(['status' => ContentStatus::ToDo]);

        $this->actingAs($user)->get(route('super-admin.dashboard'))
            ->assertOk()->assertSee('id="content-status-chart"', false)
            ->assertViewHas('contentStatusChart', function (array $chart): bool {
                $this->assertSame(['To Do', 'Filmed', 'On Progress', 'For Review', 'Revision', 'Approved', 'Done', 'Scheduled', 'Uploaded', 'Canceled'], $chart['categories']);
                $this->assertSame([1, 0, 0, 0, 0, 0, 2, 0, 0, 0], $chart['data']);

                return true;
            });
    }

    public function test_status_chart_only_counts_assigned_contents(): void
    {
        foreach ([UserRole::ContentPlanner, UserRole::Editor] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $column = $role === UserRole::ContentPlanner ? 'planner_id' : 'editor_id';
            Content::factory()->create([$column => $user->id, 'status' => ContentStatus::Revision]);
            Content::factory()->create(['status' => ContentStatus::Done]);

            $this->actingAs($user)->get(route($role->value.'.dashboard'))
                ->assertOk()
                ->assertViewHas('contentStatusChart', fn (array $chart): bool => $chart['data'] === [0, 0, 0, 0, 1, 0, 0, 0, 0, 0]);
        }
    }

    public function test_other_roles_do_not_receive_status_chart_data(): void
    {
        foreach ([UserRole::TaskForce, UserRole::AdminSocialMedia] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)->get(route($role->value.'.dashboard'))
                ->assertOk()->assertViewHas('contentStatusChart', null)
                ->assertDontSee('id="content-status-chart"', false);
        }
    }

    public function test_planner_dashboard_scopes_workloads_and_excludes_finished_deadlines(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        Content::factory()->create([
            'planner_id' => $planner->id, 'editor_id' => $editor->id,
            'status' => ContentStatus::OnProgress, 'production_deadline' => today()->subDay(),
        ]);
        Content::factory()->create([
            'planner_id' => $planner->id, 'editor_id' => null,
            'status' => ContentStatus::Revision, 'production_deadline' => today()->addDays(7),
        ]);
        foreach ([ContentStatus::Approved, ContentStatus::Done, ContentStatus::Scheduled, ContentStatus::Uploaded, ContentStatus::Canceled] as $status) {
            Content::factory()->create([
                'planner_id' => $planner->id, 'editor_id' => null,
                'status' => $status, 'production_deadline' => today()->subDays(2),
            ]);
        }
        Content::factory()->create(['title' => 'Konten planner lain', 'production_deadline' => today()->subDay()]);

        $this->actingAs($planner)->get(route('content-planner.dashboard'))
            ->assertOk()->assertViewIs('dashboard.content-planner')
            ->assertSee('Beban Kerja Editor')->assertSee('Tren Deadline Produksi')
            ->assertSee('Filter Dashboard')->assertDontSee('Konten planner lain')
            ->assertViewHas('dashboardData', function (array $data) use ($editor): bool {
                $this->assertSame(7, $data['plannerCounts']['Total Konten']);
                $this->assertSame(1, $data['plannerCounts']['Overdue']);
                $this->assertSame(1, $data['plannerCounts']['Deadline Mendekat']);
                $this->assertCount(2, $data['plannerDeadlines']);
                $this->assertCount(1, $data['editorWorkloads']);
                $this->assertCount(1, $data['editorWorkloads'][$editor->id]);
                $this->assertSame(7, $data['deadlineTrend']->sum(fn ($contents) => $contents->count()));

                return true;
            });
    }

    public function test_planner_kpi_cards_link_to_matching_content_filters(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);

        $response = $this->actingAs($planner)->get(route('content-planner.dashboard'));

        $response->assertOk();
        foreach ([
            'Total Konten' => [],
            'On Progress' => ['status' => 'on-progress'],
            'Menunggu Review' => ['status' => 'for-review'],
            'Revision' => ['status' => 'revision'],
            'Deadline Mendekat' => ['scope' => 'due-soon'],
            'Overdue' => ['scope' => 'overdue'],
        ] as $label => $filters) {
            $response->assertSee('href="'.e(route('content-planning.index', array_merge(['period' => 'monthly'], $filters))).'" aria-label="'.$label.': 0 konten"', false);
        }
    }

    public function test_planner_deadline_filters_match_dashboard_counts_and_exclude_other_planners(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $overdue = Content::factory()->create(['planner_id' => $planner->id, 'status' => ContentStatus::OnProgress, 'production_deadline' => today()->subDay()]);
        $today = Content::factory()->create(['planner_id' => $planner->id, 'status' => ContentStatus::Revision, 'production_deadline' => today()]);
        $lastDay = Content::factory()->create(['planner_id' => $planner->id, 'status' => ContentStatus::ToDo, 'production_deadline' => today()->addDays(7)]);
        Content::factory()->create(['planner_id' => $planner->id, 'status' => ContentStatus::OnProgress, 'production_deadline' => today()->addDays(8)]);
        Content::factory()->create(['status' => ContentStatus::OnProgress, 'production_deadline' => today()]);
        Content::factory()->create(['status' => ContentStatus::OnProgress, 'production_deadline' => today()->subDay()]);
        foreach ([ContentStatus::Approved, ContentStatus::Done, ContentStatus::Scheduled, ContentStatus::Uploaded, ContentStatus::Canceled] as $status) {
            foreach ([today()->subDay(), today()] as $deadline) {
                Content::factory()->create(['planner_id' => $planner->id, 'status' => $status, 'production_deadline' => $deadline]);
            }
        }

        foreach (['due-soon' => [$today->id, $lastDay->id], 'overdue' => [$overdue->id]] as $scope => $expectedIds) {
            $this->actingAs($planner)->get(route('content-planning.index', ['scope' => $scope]))
                ->assertOk()
                ->assertViewHas('contents', fn ($contents): bool => $contents->getCollection()->pluck('id')->sort()->values()->all() === $expectedIds);
        }
    }

    public function test_planner_dashboard_renders_empty_sections(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);

        $this->actingAs($planner)->get(route('content-planner.dashboard'))
            ->assertOk()->assertSee('Belum ada deadline produksi.')
            ->assertSee('Belum ada Editor yang ditugaskan.')
            ->assertSee('Tidak ada deadline yang mendesak.');
    }

    public function test_empty_dashboard_shows_seven_zero_values(): void
    {
        $user = User::factory()->create(['role' => UserRole::SuperAdmin]);

        $this->actingAs($user)->get(route('super-admin.dashboard'))
            ->assertOk()
            ->assertViewHas('contentChart', fn (array $chart): bool => $chart['data'] === [0, 0, 0, 0, 0, 0, 0])
            ->assertViewHas('contentStatusChart', fn (array $chart): bool => $chart['data'] === [0, 0, 0, 0, 0, 0, 0, 0, 0, 0]);
    }
}
