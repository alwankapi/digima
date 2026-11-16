<?php

namespace Tests\Feature;

use App\ContentStatus;
use App\Models\ActivityLog;
use App\Models\Content;
use App\Models\User;
use App\UserRole;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EditorDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo(Carbon::parse('2026-10-15 00:30:00', 'Asia/Jakarta'));
    }

    public function test_only_editors_can_access_dashboard(): void
    {
        $this->get('/editor/dashboard')->assertRedirect(route('login'));
        foreach (UserRole::cases() as $role) {
            if ($role !== UserRole::Editor) {
                $this->actingAs(User::factory()->create(['role' => $role]))->get('/editor/dashboard')->assertForbidden();
            }
        }
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $this->actingAs($editor)->get('/editor/dashboard')->assertOk()
            ->assertSee('Tidak ada tugas yang ditugaskan kepada Anda')
            ->assertSee('Tidak ada deadline yang perlu ditindaklanjuti')
            ->assertSee('Tidak ada tugas berstatus Revision')->assertSee('Filter Dashboard')->assertSee('Export PDF');
        $this->get('/workspace/editor/dashboard')->assertOk();
    }

    public function test_counts_use_assignment_all_periods_and_jakarta_deadline_boundaries(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $factory = Content::factory()->state(['editor_id' => $editor->id, 'draft_date' => '2026-10-01']);
        $late = $factory->create(['status' => ContentStatus::Revision, 'production_deadline' => '2026-10-14T17:00']);
        $today = $factory->create(['status' => ContentStatus::OnProgress, 'production_deadline' => '2026-10-15T17:00']);
        $edge = $factory->create(['status' => ContentStatus::ForReview, 'production_deadline' => '2026-10-22T17:00']);
        $later = $factory->create(['status' => ContentStatus::ToDo, 'production_deadline' => '2026-10-23T17:00']);
        $completed = [];
        foreach ([ContentStatus::Approved, ContentStatus::Done, ContentStatus::Scheduled, ContentStatus::Uploaded, ContentStatus::Canceled] as $status) {
            $completed[] = $factory->create(['status' => $status, 'production_deadline' => '2026-10-14T17:00']);
        }
        $previousMonth = $factory->create(['draft_date' => '2026-09-30', 'production_deadline' => '2026-10-15T17:00']);
        $nextMonth = $factory->create(['draft_date' => '2026-11-01', 'production_deadline' => '2026-10-15T17:00']);
        Content::factory()->create(['title' => 'Tugas editor lain', 'draft_date' => '2026-10-15']);
        $this->actingAs($editor)->get('/editor/dashboard?period=yearly')->assertOk()->assertDontSee('Tugas editor lain')->assertSee('period=yearly')->assertSee('Tahunan · tanggal draft')
            ->assertViewHas('dashboard', function (array $data) use ($late, $today, $edge, $previousMonth, $nextMonth, $completed): bool {
                $this->assertSame(11, $data['total']);
                $this->assertSame(1, $data['counts']['on-progress']);
                $this->assertSame(1, $data['counts']['for-review']);
                $this->assertSame(1, $data['counts']['revision']);
                $this->assertSame([$late->id], $data['overdue']->pluck('id')->all());
                $this->assertSame([$today->id, $previousMonth->id, $nextMonth->id, $edge->id], $data['soon']->pluck('id')->all());
                $this->assertCount(4, $data['summary']);
                $this->assertSame([$nextMonth->id, $previousMonth->id, $completed[3]->id, $completed[2]->id], $data['summary']->pluck('id')->all());
                $this->assertNotContains('canceled', $data['summary']->pluck('statusKey'));
                $this->assertCount(3, $data['trend']);

                return true;
            });
        foreach (['overdue' => [$late->id], 'due-soon' => [$today->id, $previousMonth->id, $nextMonth->id, $edge->id], 'deadlines' => [$late->id, $today->id, $previousMonth->id, $nextMonth->id, $edge->id]] as $scope => $ids) {
            $this->get(route('my-tasks.index', ['scope' => $scope]))->assertOk()
                ->assertViewHas('contents', function ($contents) use ($ids, $scope): bool {
                    $this->assertSame(collect($ids)->sort()->values()->all(), $contents->pluck('id')->sort()->values()->all(), $scope);

                    return true;
                });
        }
        $this->get(route('my-tasks.index', ['deadline' => '2026-10-22', 'scope' => 'actionable']))->assertOk()
            ->assertViewHas('contents', fn ($contents) => $contents->pluck('id')->all() === [$edge->id]);
        $this->getJson(route('my-tasks.index', ['period' => 'invalid']))->assertUnprocessable();
    }

    public function test_distribution_only_shows_editor_statuses_without_publication_statuses(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $factory = Content::factory()->state(['editor_id' => $editor->id]);
        foreach (ContentStatus::cases() as $status) {
            $factory->create(['status' => $status]);
        }
        $factory->count(4)->create(['status' => ContentStatus::Uploaded]);
        Content::factory()->count(3)->create(['status' => ContentStatus::ToDo]);

        $this->actingAs($editor)->get('/editor/dashboard')->assertOk()
            ->assertSee('Menampilkan On Progress, For Review, Revision, Approved, dan Canceled.')
            ->assertViewHas('dashboard', function (array $data): bool {
                $this->assertSame(14, $data['total']);
                $this->assertSame(['On Progress', 'For Review', 'Revision', 'Approved', 'Canceled'], $data['statuses']->pluck('label')->all());
                $this->assertSame([1, 1, 1, 8, 1], $data['statuses']->pluck('count')->all());
                $this->assertSame(12, $data['statuses']->sum('count'));
                $this->assertSame([5, 5, 5, 40, 5], $data['statuses']->pluck('units')->all());
                $this->assertSame(route('my-tasks.index', ['status' => 'on-progress']), $data['statuses']->first()['url']);
                $this->assertSame(route('my-tasks.index', ['status' => 'canceled']), $data['statuses']->last()['url']);

                return true;
            });
    }

    public function test_approved_distribution_link_excludes_publication_tasks(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $completedIds = [];
        foreach ([ContentStatus::Approved, ContentStatus::Done, ContentStatus::Scheduled, ContentStatus::Uploaded] as $status) {
            $completedIds[] = Content::factory()->create(['editor_id' => $editor->id, 'status' => $status])->id;
        }
        Content::factory()->create(['status' => ContentStatus::Uploaded]);

        $response = $this->actingAs($editor)->get('/editor/dashboard')->assertOk()
            ->assertViewHas('dashboard', function (array $data): bool {
                $this->assertSame(4, $data['total']);
                $this->assertSame(['Approved'], $data['statuses']->pluck('label')->all());
                $this->assertSame(4, $data['statuses']->first()['count']); // Approved + Done + Scheduled + Uploaded all mapped to Approved

                return true;
            });
        Content::factory()->create(['editor_id' => $editor->id, 'status' => ContentStatus::Revision]);
        Content::factory()->create(['editor_id' => $editor->id, 'status' => ContentStatus::Canceled]);
        $this->get($response->viewData('dashboard')['statuses']->first()['url'])->assertOk()
            ->assertViewHas('contents', function ($contents) use ($completedIds): bool {
                $this->assertSame($completedIds, $contents->pluck('id')->sort()->values()->all()); // Approved filter includes Done/Scheduled/Uploaded

                return true;
            });
    }

    public function test_summary_shows_four_latest_created_tasks_regardless_of_deadline(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $factory = Content::factory()->state(['editor_id' => $editor->id]);
        $newest = $factory->create(['created_at' => '2026-10-15 00:00:00', 'production_deadline' => '2026-11-01T17:00']);
        $oldest = $factory->create(['created_at' => '2026-10-10 00:00:00', 'production_deadline' => '2026-10-01T17:00']);
        $third = $factory->create(['created_at' => '2026-10-13 00:00:00']);
        $second = $factory->create(['created_at' => '2026-10-14 00:00:00']);
        $fourth = $factory->create(['created_at' => '2026-10-12 00:00:00']);
        $factory->create(['created_at' => '2026-10-15 00:10:00', 'status' => ContentStatus::Canceled]);
        Content::factory()->create(['created_at' => '2026-10-15 00:20:00']);

        $this->actingAs($editor)->get('/editor/dashboard')->assertOk()
            ->assertViewHas('dashboard', function (array $data) use ($newest, $second, $third, $fourth): bool {
                $this->assertSame([$newest->id, $second->id, $third->id, $fourth->id], $data['summary']->pluck('id')->all());

                return true;
            });
    }

    public function test_revision_feedback_uses_latest_review_actor_and_time(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $reviewer = User::factory()->create(['name' => 'Reviewer Satu']);
        $older = Content::factory()->create(['editor_id' => $editor->id, 'status' => ContentStatus::Revision]);
        $newer = Content::factory()->create(['editor_id' => $editor->id, 'status' => ContentStatus::Revision]);
        foreach ([[$older, '2026-10-13', 'Feedback lama'], [$newer, '2026-10-14', 'Perbaiki audio terbaru']] as [$content, $date, $comment]) {
            ActivityLog::factory()->create(['actor_id' => $reviewer->id, 'subject_type' => 'content', 'subject_id' => $content->id, 'action' => 'requested_revision', 'properties' => ['comment' => $comment], 'created_at' => $date]);
        }
        $this->actingAs($editor)->get('/editor/dashboard')->assertOk()->assertSee('Reviewer Satu')->assertSee('Perbaiki audio terbaru')
            ->assertViewHas('dashboard', fn ($data) => $data['revisions']->pluck('id')->all() === [$newer->id, $older->id]);
    }
}
