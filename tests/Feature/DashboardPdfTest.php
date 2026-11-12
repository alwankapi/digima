<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\User;
use App\UserRole;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardPdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_export_uses_dashboard_filters_and_ownership(): void
    {
        $this->withoutVite();
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $content = Content::factory()->create(['planner_id' => $planner->id, 'draft_date' => '2026-10-10']);
        Content::factory()->create(['planner_id' => $planner->id, 'draft_date' => '2026-09-10']);
        Content::factory()->create(['draft_date' => '2026-10-10']);
        $filters = ['period' => 'custom', 'start_date' => '2026-10-01', 'end_date' => '2026-10-31'];
        $pdf = \Mockery::mock(\Barryvdh\DomPDF\PDF::class);
        Pdf::shouldReceive('loadView')->once()->with('dashboard.content-planner-pdf', \Mockery::on(function (array $data) use ($content, $filters): bool {
            return $data['filters'] === $filters
                && $data['dashboardData']['plannerCounts']['Total Konten'] === 1
                && $data['dashboardData']['recent']->modelKeys() === [$content->id];
        }))->andReturn($pdf);
        $pdf->shouldReceive('setPaper')->with('a4', 'landscape')->andReturnSelf();
        $pdf->shouldReceive('download')->once()->andReturn(response('pdf', 200, ['Content-Type' => 'application/pdf']));

        $this->actingAs($planner)->get(route('content-planner.dashboard', $filters))
            ->assertOk()->assertSee(e(route('content-planner.dashboard.pdf', $filters)), false);
        $this->get(route('content-planner.dashboard.pdf', $filters))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_pdf_renders_one_page_for_empty_and_large_dashboards(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        foreach ([0, 35] as $count) {
            for ($index = 0; $index < $count; $index++) {
                Content::factory()->create([
                    'planner_id' => $planner->id,
                    'editor_id' => User::factory()->create(['role' => UserRole::Editor, 'name' => str_repeat('Editor panjang ', 8)])->id,
                    'draft_date' => today(),
                    'production_deadline' => today()->addDays($index),
                    'title' => str_repeat('Judul panjang ', 15),
                ]);
            }
            $response = $this->actingAs($planner)->get(route('content-planner.dashboard.pdf'));
            $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF-', $response->getContent());
            preg_match_all('~/Type\s*/Page\b~', $response->getContent(), $pages);
            $this->assertCount(1, $pages[0]);
        }
    }

    public function test_export_rejects_invalid_filters_and_unauthorized_users(): void
    {
        $url = route('content-planner.dashboard.pdf');
        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['role' => UserRole::Editor]))->get($url)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => UserRole::ContentPlanner]))
            ->getJson($url.'?period=custom&start_date=2026-10-31&end_date=2026-10-01')->assertUnprocessable();
    }
}
