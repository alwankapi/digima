<?php

namespace Tests\Feature;

use App\ContentStatus;
use App\Models\Content;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardFiltersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo(now()->setDate(2026, 10, 24)->setTime(12, 0));
    }

    public function test_periods_filter_draft_dates_inclusively_and_reset_defaults_to_all(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        foreach (['2025-12-31', '2026-01-01', '2026-09-30', '2026-10-01', '2026-10-19', '2026-10-25', '2026-10-31', '2026-11-01', '2026-12-31', '2027-01-01'] as $date) {
            Content::factory()->create(['planner_id' => $planner->id, 'draft_date' => $date]);
        }
        Content::factory()->create(['draft_date' => '2026-10-24']);

        foreach ([['all', 10], ['monthly', 4], ['weekly', 2], ['yearly', 8], ['custom', 2], [null, 10]] as [$period, $expected]) {
            $filters = $period === null ? [] : ['period' => $period];
            if ($period === 'custom') {
                $filters += ['start_date' => '2026-10-19', 'end_date' => '2026-10-25'];
            }
            $this->actingAs($planner)->get(route('content-planner.dashboard', $filters))
                ->assertOk()->assertSee('Terapkan Filter')->assertSee('Reset Filter')
                ->assertViewHas('dashboardData', fn (array $data): bool => $data['plannerCounts']['Total Konten'] === $expected)
                ->assertViewHas('contentStatusChart', fn (array $chart): bool => array_sum($chart['data']) === $expected);
        }
    }

    public function test_categories_filter_metrics_workloads_table_and_deadlines(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $content = Content::factory()->create(['planner_id' => $planner->id, 'editor_id' => $editor->id, 'status' => ContentStatus::OnProgress]);
        $attributes = $content->only(['campus_id', 'content_pillar_id', 'content_type_id', 'section', 'status']);
        foreach (['campus_id', 'content_pillar_id', 'content_type_id', 'section', 'status'] as $column) {
            $other = Content::factory()->create(['planner_id' => $planner->id]);
            $other->update(array_merge($attributes, [$column => $column === 'section' ? 'Marcom' : ($column === 'status' ? ContentStatus::Revision : $other->$column)]));
        }
        Content::factory()->create($attributes);
        $filters = ['campus' => $content->campus_id, 'pillar' => $content->content_pillar_id, 'type' => $content->content_type_id, 'section' => 'DIGIMA', 'status' => 'on-progress'];

        $this->actingAs($planner)->get(route('content-planner.dashboard', $filters))->assertOk()
            ->assertViewHas('dashboardData', function (array $data) use ($content, $editor): bool {
                $this->assertSame(1, $data['plannerCounts']['Total Konten']);
                $this->assertSame([$content->id], $data['recent']->modelKeys());
                $this->assertSame([$content->id], $data['plannerDeadlines']->modelKeys());
                $this->assertSame([$content->id], $data['editorWorkloads'][$editor->id]->modelKeys());
                $this->assertSame(1, $data['deadlineTrend']->sum->count());

                return true;
            });
    }

    public function test_applied_filters_show_removable_chips_without_badge_and_reset_hides_them(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $filters = ['period' => 'custom', 'start_date' => '2026-10-01', 'end_date' => '2026-10-31', 'section' => 'DIGIMA'];

        $this->actingAs($planner)->get(route('content-planner.dashboard', $filters))
            ->assertOk()->assertSee('Hapus semua')->assertSee('Hapus filter Periode: Custom')
            ->assertSee('Hapus filter Tanggal Awal: 2026-10-01')->assertSee('Hapus filter Bagian: DIGIMA')
            ->assertSee('href="'.e(route('content-planner.dashboard', ['section' => 'DIGIMA'])).'" aria-label="Hapus filter Periode: Custom"', false)
            ->assertSee('href="'.e(route('content-planner.dashboard', array_diff_key($filters, ['section' => true]))).'" aria-label="Hapus filter Bagian: DIGIMA"', false)
            ->assertDontSee('data-filter-count', false);

        $this->get(route('content-planner.dashboard'))->assertOk()
            ->assertDontSee('Hapus semua')->assertDontSee('Hapus filter Periode:');
    }

    public function test_chart_details_keep_dashboard_filters_without_conflicting_with_chart_type(): void
    {
        $user = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $content = Content::factory()->create(['status' => ContentStatus::Revision, 'draft_date' => '2026-10-10']);
        Content::factory()->create(['status' => ContentStatus::Revision, 'draft_date' => '2026-09-10']);

        $this->actingAs($user)->getJson(route('dashboard.chart-detail', [
            'type' => 'status', 'key' => 'Revision',
            'filters' => ['period' => 'monthly', 'type' => $content->content_type_id],
        ]))->assertOk()->assertJsonPath('total', 1);
    }

    public function test_other_roles_filter_dashboard_and_export_with_access_boundaries(): void
    {
        foreach ([UserRole::SuperAdmin, UserRole::Editor, UserRole::AdminSocialMedia] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $content = Content::factory()->create(['editor_id' => $role === UserRole::Editor ? $user->id : null, 'status' => ContentStatus::Done, 'draft_date' => '2026-10-10', 'is_priority' => true]);
            $outside = Content::factory()->create(['status' => ContentStatus::Done, 'draft_date' => '2026-10-10']);
            if ($role === UserRole::AdminSocialMedia) {
                $user->campuses()->attach($content->campus_id);
            }
            $filters = ['period' => 'custom', 'start_date' => '2026-10-01', 'end_date' => '2026-10-31', 'campus' => $content->campus_id, 'priority' => '1'];
            $response = $this->actingAs($user)->get(route($role->value.'.dashboard', $filters));
            $response->assertOk()->assertSee('Export PDF')->assertSee('Terapkan Filter');
            foreach (['period', 'campus', 'section', 'status', 'start_date', 'end_date'] as $field) {
                $response->assertSee('name="'.$field.'"', false);
            }
            foreach (['pillar', 'type', 'platform', 'editor', 'priority'] as $field) {
                if ($role === UserRole::AdminSocialMedia) {
                    $response->assertDontSee('name="'.$field.'"', false);
                } else {
                    $response->assertSee('name="'.$field.'"', false);
                }
            }
            if ($role === UserRole::Editor) {
                $response->assertViewHas('dashboard', fn (array $data): bool => $data['total'] === 1);
            } else {
                $response->assertViewHas('dashboardData', fn (array $data): bool => ($data['counts'][$role === UserRole::SuperAdmin ? 'total' : 'ready']) === 1);
            }
            $pdf = $this->get(route($role->value.'.dashboard.pdf', $filters));
            $pdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF-', $pdf->getContent());
            $this->getJson(route($role->value.'.dashboard.pdf', ['priority' => 'invalid']))->assertUnprocessable();
            if ($role === UserRole::AdminSocialMedia) {
                $response->assertViewHas('campuses', fn ($campuses): bool => $campuses->modelKeys() === [$content->campus_id]);
                $this->getJson(route($role->value.'.dashboard', ['campus' => $outside->campus_id]))->assertUnprocessable();
                $this->getJson(route($role->value.'.dashboard.pdf', ['campus' => $outside->campus_id]))->assertUnprocessable();
            }
        }
    }

    public function test_invalid_filters_are_rejected_and_empty_results_render(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        foreach ([
            ['period' => 'custom'],
            ['period' => 'custom', 'start_date' => '2026-10-25', 'end_date' => '2026-10-19'],
            ['period' => 'custom', 'start_date' => 'invalid', 'end_date' => '2026-10-19'],
            ['period' => 'invalid'], ['campus' => 999999], ['pillar' => -1], ['type' => 'invalid'], ['section' => 'invalid'], ['status' => 'invalid'],
        ] as $filters) {
            $this->actingAs($planner)->getJson(route('content-planner.dashboard', $filters))->assertUnprocessable();
        }
        $this->actingAs($planner)->get(route('content-planner.dashboard', ['section' => 'none']))
            ->assertOk()->assertViewHas('dashboardData', fn (array $data): bool => $data['plannerCounts']['Total Konten'] === 0);
    }
}
