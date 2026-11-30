<?php

namespace Tests\Feature;

use App\ContentStatus;
use App\Exports\ContentExport;
use App\Models\ActivityLog;
use App\Models\Campus;
use App\Models\Content;
use App\Models\ContentPillar;
use App\Models\ContentType;
use App\Models\Platform;
use App\Models\Talent;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Facades\Excel;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ContentPlanningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_planner_can_cancel_with_reason_and_restore_previous_status(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $content = Content::factory()->create(['planner_id' => $planner->id, 'status' => ContentStatus::Revision, 'is_priority' => true]);

        $this->actingAs($planner)->post(route('content-planning.cancel', $content), [
            'cancellation_reason' => 'Menunggu persetujuan kampus.',
        ])->assertRedirect()->assertSessionHas('success');
        $this->assertSame(ContentStatus::Canceled, $content->refresh()->status);
        $this->assertFalse($content->is_priority);
        $log = ActivityLog::where('subject_id', $content->id)->where('action', 'canceled')->sole();
        $this->assertSame($planner->id, $log->actor_id);
        $this->assertSame('revision', $log->properties['previous_status']);
        $this->assertSame('Menunggu persetujuan kampus.', $log->properties['comment']);
        $this->get(route('content-planning.show', ['content' => $content, 'tab' => 'history']))
            ->assertOk()->assertSeeText('Menunggu persetujuan kampus.')->assertSeeText('Reaktivasi Konten');
        $this->get(route('content-planning.index'))->assertOk()->assertSeeText('Reaktivasi Konten');

        $this->post(route('content-planning.reactivate', $content))->assertRedirect()->assertSessionHas('success');
        $this->assertSame(ContentStatus::Revision, $content->refresh()->status);
        $this->assertDatabaseHas('activity_logs', ['subject_id' => $content->id, 'action' => 'reactivated', 'actor_id' => $planner->id]);
        $this->post(route('content-planning.reactivate', $content))->assertUnprocessable();
    }

    public function test_cancel_rejects_invalid_reasons_without_changing_content(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $content = Content::factory()->create(['planner_id' => $planner->id, 'status' => ContentStatus::ToDo]);
        $this->actingAs($planner);

        foreach ([null, '   ', ['invalid'], str_repeat('x', 2001)] as $reason) {
            $this->post(route('content-planning.cancel', $content), ['cancellation_reason' => $reason])
                ->assertSessionHasErrors('cancellation_reason');
            $this->assertSame(ContentStatus::ToDo, $content->refresh()->status);
        }
        $this->assertDatabaseMissing('activity_logs', ['subject_id' => $content->id, 'action' => 'canceled']);
    }

    public function test_planner_cannot_cancel_or_reactivate_another_planners_content(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $content = Content::factory()->create(['status' => ContentStatus::Canceled]);

        $this->actingAs($planner)->post(route('content-planning.cancel', $content), ['cancellation_reason' => 'Tidak diizinkan'])
            ->assertForbidden();
        $this->post(route('content-planning.reactivate', $content))->assertForbidden();
        $this->assertSame(ContentStatus::Canceled, $content->refresh()->status);
    }

    public function test_legacy_canceled_content_uses_safe_status_and_rejects_repeated_cancellation(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $this->actingAs($planner);
        foreach (['DIGIMA' => ContentStatus::ToDo, 'Marcom' => ContentStatus::Done] as $section => $status) {
            $content = Content::factory()->create(['planner_id' => $planner->id, 'section' => $section, 'status' => ContentStatus::Canceled]);
            $this->post(route('content-planning.cancel', $content), ['cancellation_reason' => 'Batal lagi'])
                ->assertUnprocessable();
            $this->post(route('content-planning.reactivate', $content))->assertRedirect();
            $this->assertSame($status, $content->refresh()->status);
        }
    }

    public function test_task_force_content_is_hidden_from_planner_lists_counts_details_and_exports(): void
    {
        $this->freezeTime();
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $taskForce = User::factory()->create(['role' => UserRole::TaskForce]);
        $own = Content::factory()->create(['planner_id' => $planner->id, 'status' => ContentStatus::ToDo, 'production_deadline' => today()->subDay()]);
        $hidden = Content::factory()->create([
            'planner_id' => $taskForce->id,
            'task_force_id' => $taskForce->id,
            'section' => 'Task Force',
            'status' => ContentStatus::ToDo,
            'production_deadline' => today()->subDay(),
        ]);

        $this->actingAs($planner)->get(route('content-planning.index'))
            ->assertOk()
            ->assertViewHas('contents', fn ($contents) => $contents->pluck('id')->all() === [$own->id])
            ->assertViewHas('counts', fn ($counts) => $counts->all() === [ContentStatus::ToDo->value => 1])
            ->assertViewHas('overdueCount', 1);
        $this->get(route('content-planning.index', ['scope' => 'overdue']))
            ->assertOk()->assertViewHas('contents', fn ($contents) => $contents->pluck('id')->all() === [$own->id]);
        $this->get(route('content-planning.index', ['section' => 'Task Force']))
            ->assertOk()->assertViewHas('contents', fn ($contents) => $contents->isEmpty());
        $this->get(route('content-planning.show', $hidden))->assertForbidden();

        Excel::fake();
        $this->get(route('content-planning.export.excel'))->assertOk();
        Excel::assertDownloaded(
            'content-planning-'.now()->format('Y-m-d-His').'.xlsx',
            fn (ContentExport $export) => $export->query()->pluck('id')->all() === [$own->id]
        );
    }

    public function test_planner_can_reach_all_content_counted_by_kpi_through_pagination(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        Content::factory()->count(15)->create(['planner_id' => $planner->id]);
        $taskForce = User::factory()->create(['role' => UserRole::TaskForce]);
        Content::factory()->count(3)->create([
            'planner_id' => $taskForce->id,
            'task_force_id' => $taskForce->id,
            'section' => 'Task Force',
        ]);

        $this->actingAs($planner)->get(route('content-planning.index'))
            ->assertOk()
            ->assertViewHas('counts', fn ($counts) => $counts->sum() === 15)
            ->assertViewHas('contents', fn ($contents) => $contents->total() === 15 && $contents->count() === 10)
            ->assertSee('href="'.route('content-planning.index', ['page' => 2]).'"', false);
        $this->get(route('content-planning.index', ['page' => 2]))
            ->assertOk()
            ->assertViewHas('counts', fn ($counts) => $counts->sum() === 15)
            ->assertViewHas('contents', fn ($contents) => $contents->total() === 15 && $contents->count() === 5
                && $contents->every(fn (Content $content) => $content->planner_id === $planner->id));
    }

    public function test_content_pagination_uses_compact_three_page_window(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        Content::factory()->count(50)->create(['planner_id' => $planner->id]);

        $this->actingAs($planner)->get(route('content-planning.index', ['page' => 3]))
            ->assertOk()
            ->assertSee('aria-label="Ke halaman 2"', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('aria-label="Ke halaman 4"', false)
            ->assertSee('aria-label="Ke halaman 5"', false)
            ->assertDontSeeText('…');
    }

    public function test_overdue_card_counts_and_filters_only_planners_active_past_due_content(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 10)->setTime(12, 0));
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $overdue = Content::factory()->create(['planner_id' => $planner->id, 'status' => ContentStatus::Revision, 'production_deadline' => today()->subDay()]);
        Content::factory()->create(['production_deadline' => today()->subDay()]);
        Content::factory()->create(['planner_id' => $planner->id, 'production_deadline' => today()]);
        Content::factory()->create(['planner_id' => $planner->id, 'production_deadline' => today()->addDay()]);
        foreach ([ContentStatus::Approved, ContentStatus::Done, ContentStatus::Scheduled, ContentStatus::Uploaded, ContentStatus::Canceled] as $status) {
            Content::factory()->create(['planner_id' => $planner->id, 'status' => $status, 'production_deadline' => today()->subDay()]);
        }

        $this->actingAs($planner)->get(route('content-planning.index'))
            ->assertOk()->assertViewHas('overdueCount', 1)
            ->assertSee(route('content-planning.index', ['scope' => 'overdue']), false)
            ->assertDontSee('href="'.route('content-planning.index', ['status' => 'revision']).'"', false);
        $this->get(route('content-planning.index', ['scope' => 'overdue']))
            ->assertOk()->assertViewHas('overdueCount', 1)
            ->assertViewHas('contents', fn ($contents) => $contents->pluck('id')->all() === [$overdue->id]);
    }

    #[DataProvider('draftPeriods')]
    public function test_period_filters_use_draft_dates_and_include_range_boundaries(string $period, string $start, string $end): void
    {
        $this->travelTo(now()->setDate(2026, 11, 10)->setTime(12, 0));
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $first = Content::factory()->create(['planner_id' => $planner->id, 'draft_date' => $start, 'production_deadline' => '2027-01-01T17:00']);
        $last = Content::factory()->create(['planner_id' => $planner->id, 'draft_date' => $end]);
        Content::factory()->create(['planner_id' => $planner->id, 'draft_date' => Carbon::parse($start)->subDay()]);
        Content::factory()->create(['planner_id' => $planner->id, 'draft_date' => Carbon::parse($end)->addDay()]);
        Content::factory()->create(['draft_date' => $start]);
        $filters = ['period' => $period];
        if ($period === 'custom') {
            $filters += ['start_date' => $start, 'end_date' => $end];
        }

        $this->actingAs($planner)->get(route('content-planning.index', $filters))
            ->assertOk()->assertViewHas('contents', fn ($contents) => $contents->pluck('id')->sort()->values()->all() === [$first->id, $last->id]);
    }

    public static function draftPeriods(): array
    {
        return [
            'week' => ['weekly', '2026-11-09', '2026-11-15'],
            'month' => ['monthly', '2026-11-01', '2026-11-30'],
            'year' => ['yearly', '2026-01-01', '2026-12-31'],
            'custom' => ['custom', '2026-09-05', '2026-09-08'],
        ];
    }

    public function test_filters_combine_and_each_excludes_nonmatching_content(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $platform = Platform::factory()->create();
        $match = Content::factory()->create(['planner_id' => $planner->id, 'editor_id' => $editor->id, 'is_priority' => true]);
        $match->platforms()->attach($platform);
        $filters = ['campus' => $match->campus_id, 'pillar' => $match->content_pillar_id, 'type' => $match->content_type_id, 'section' => 'DIGIMA', 'platform' => $platform->id, 'status' => 'to-do', 'editor' => $editor->id, 'priority' => '1'];
        $attributes = $match->only(['planner_id', 'campus_id', 'content_pillar_id', 'content_type_id', 'section', 'status', 'editor_id', 'is_priority']);
        foreach ([
            ['campus_id' => Campus::factory()->create()->id],
            ['content_pillar_id' => ContentPillar::factory()->create()->id],
            ['content_type_id' => ContentType::factory()->create()->id],
            ['section' => 'Marcom'], ['status' => ContentStatus::Filmed],
            ['editor_id' => null], ['is_priority' => false],
            ['planner_id' => User::factory()->create()->id],
        ] as $difference) {
            Content::factory()->create(array_replace($attributes, $difference))->platforms()->attach($platform);
        }
        Content::factory()->create($attributes);

        $this->actingAs($planner)->get(route('content-planning.index', $filters))
            ->assertOk()->assertViewHas('contents', fn ($contents) => $contents->pluck('id')->all() === [$match->id])
            ->assertSeeInOrder(['Periode (Tanggal Draft)', 'Kampus', 'Bagian', 'Content Pillar', 'Jenis Konten', 'Platform', 'Status', 'Editor', 'Priority']);
    }

    public function test_non_priority_and_no_section_filters_include_matching_content(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $match = Content::factory()->create(['planner_id' => $planner->id, 'section' => null, 'is_priority' => false]);
        Content::factory()->create(['planner_id' => $planner->id, 'section' => null, 'is_priority' => true]);
        Content::factory()->create(['planner_id' => $planner->id, 'section' => 'DIGIMA', 'is_priority' => false]);

        $this->actingAs($planner)->get(route('content-planning.index', ['section' => 'none', 'priority' => '0']))
            ->assertOk()->assertViewHas('contents', fn ($contents) => $contents->pluck('id')->all() === [$match->id]);
    }

    #[DataProvider('invalidPlanningFilters')]
    public function test_invalid_filters_return_validation_errors(array $filters, string $field): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);

        $this->actingAs($planner)->getJson(route('content-planning.index', $filters))
            ->assertUnprocessable()->assertJsonValidationErrors($field);
    }

    public static function invalidPlanningFilters(): array
    {
        return [
            'period' => [['period' => 'daily'], 'period'],
            'missing start' => [['period' => 'custom', 'end_date' => '2026-11-10'], 'start_date'],
            'missing end' => [['period' => 'custom', 'start_date' => '2026-11-10'], 'end_date'],
            'invalid date' => [['period' => 'custom', 'start_date' => '2026-02-30', 'end_date' => '2026-11-10'], 'start_date'],
            'reversed dates' => [['period' => 'custom', 'start_date' => '2026-11-10', 'end_date' => '2026-11-09'], 'end_date'],
            'section' => [['section' => 'invalid'], 'section'],
            'platform' => [['platform' => 'invalid'], 'platform'],
            'editor' => [['editor' => '-1'], 'editor'],
            'priority' => [['priority' => 'invalid'], 'priority'],
        ];
    }

    #[DataProvider('contentOrigins')]
    public function test_content_list_and_detail_show_creator_origin(?string $affiliation, ?string $section, string $label): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner, 'affiliation' => $affiliation]);
        $content = Content::factory()->create(['planner_id' => $planner->id, 'section' => $section]);

        $this->actingAs($planner)->get(route('content-planning.index'))
            ->assertOk()->assertSeeText($label);
        $this->get(route('content-planning.show', $content))
            ->assertOk()->assertSeeText($label);
    }

    public function test_internal_content_has_no_origin_badge_or_visible_content_code(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner, 'affiliation' => null]);
        $content = Content::factory()->create(['planner_id' => $planner->id]);

        $this->actingAs($planner)->get(route('content-planning.index'))
            ->assertOk()->assertDontSee('rankpillar-badge', false)->assertDontSeeText($content->content_code);
        $this->get(route('content-planning.show', $content))
            ->assertOk()->assertDontSee('rankpillar-badge', false)->assertDontSeeText($content->content_code);
    }

    public function test_detail_tabs_separate_information_review_and_content_activity(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $content = Content::factory()->create(['planner_id' => $planner->id, 'brief' => 'Brief khusus perencanaan']);
        $other = Content::factory()->create();
        ActivityLog::factory()->create([
            'subject_type' => 'content', 'subject_id' => $content->id,
            'actor_id' => $planner->id, 'action' => 'updated',
            'properties' => ['comment' => 'Aktivitas konten terpilih'],
        ]);
        ActivityLog::factory()->create([
            'subject_type' => 'content', 'subject_id' => $other->id,
            'properties' => ['comment' => 'Aktivitas konten lain'],
        ]);

        $this->actingAs($planner)->get(route('content-planning.show', $content))
            ->assertOk()->assertSeeText('Informasi Utama')->assertSeeText('Activity History')
            ->assertSeeText('Brief khusus perencanaan')->assertDontSeeText('Aktivitas konten terpilih');
        $this->get(route('content-planning.show', ['content' => $content, 'tab' => 'review']))
            ->assertOk()->assertSeeText('Informasi Review')->assertDontSeeText('Brief khusus perencanaan');
        $this->get(route('content-planning.show', ['content' => $content, 'tab' => 'history']))
            ->assertOk()->assertSeeText('Aktivitas konten terpilih')
            ->assertDontSeeText('Aktivitas konten lain')->assertDontSeeText('Brief khusus perencanaan');
    }

    public function test_list_has_requested_columns_and_content_action_menu(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $content = Content::factory()->create(['planner_id' => $planner->id]);

        $this->actingAs($planner)->get(route('content-planning.index'))->assertOk()
            ->assertSeeInOrder(['Tema Konten', 'Kampus', 'Bagian', '>Pillar', '>Jenis', '>Status', '>Deadline', '>Aksi'], false)
            ->assertSee('popovertarget="content-actions-'.$content->id.'"', false)
            ->assertSeeText('Detail Konten')->assertSeeText('Edit Konten')
            ->assertSeeText('Jadikan Prioritas')->assertSeeText('Batalkan Konten');
    }

    public function test_planner_can_set_and_remove_priority_without_changing_content(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $content = Content::factory()->create(['planner_id' => $planner->id, 'is_priority' => false]);

        $this->actingAs($planner)->patch(route('content-planning.priority', $content), ['is_priority' => true])->assertRedirect();

        $this->assertTrue($content->fresh()->is_priority);
        $this->assertSame(ContentStatus::ToDo, $content->fresh()->status);
        $this->assertDatabaseHas('activity_logs', ['subject_id' => $content->id, 'actor_id' => $planner->id, 'action' => 'updated']);
        $this->get(route('content-planning.index'))->assertOk()->assertSeeText('Hapus Prioritas');
        $this->patch(route('content-planning.priority', $content), ['is_priority' => false])->assertRedirect();
        $this->assertFalse($content->fresh()->is_priority);
    }

    public function test_priority_rejects_unauthorized_requests_and_invalid_input(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $content = Content::factory()->create(['planner_id' => $planner->id, 'is_priority' => false]);
        $url = route('content-planning.priority', $content);

        $this->patch($url, ['is_priority' => true])->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['role' => UserRole::Editor]))->patch($url, ['is_priority' => true])->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => UserRole::ContentPlanner]))->patch($url, ['is_priority' => true])->assertForbidden();
        $this->actingAs($planner)->patch($url, ['is_priority' => 'invalid'])->assertSessionHasErrors('is_priority');
        $this->assertFalse($content->fresh()->is_priority);
        $this->assertDatabaseMissing('activity_logs', ['subject_id' => $content->id, 'action' => 'updated']);
    }

    public function test_priority_rejects_non_to_do_and_marcom_content(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $this->actingAs($planner);
        foreach (ContentStatus::cases() as $status) {
            if ($status === ContentStatus::ToDo) {
                continue;
            }
            $content = Content::factory()->create(['planner_id' => $planner->id, 'status' => $status]);
            $this->patch(route('content-planning.priority', $content), ['is_priority' => true])->assertUnprocessable();
            $this->assertFalse($content->fresh()->is_priority);
        }
        $marcom = Content::factory()->create(['planner_id' => $planner->id, 'section' => 'Marcom']);
        $this->patch(route('content-planning.priority', $marcom), ['is_priority' => true])->assertUnprocessable();
        $this->assertFalse($marcom->fresh()->is_priority);
        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_kpi_cards_filter_counts_and_list_with_period_and_category_filters(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 10)->setTime(12, 0));
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $campus = Campus::factory()->create();
        $otherCampus = Campus::factory()->create();

        $todo = Content::factory()->create(['planner_id' => $planner->id, 'campus_id' => $campus->id, 'status' => ContentStatus::ToDo, 'draft_date' => '2026-11-05', 'production_deadline' => '2026-11-09']);
        $filmed = Content::factory()->create(['planner_id' => $planner->id, 'campus_id' => $campus->id, 'status' => ContentStatus::Filmed, 'draft_date' => '2026-11-06']);
        Content::factory()->create(['planner_id' => $planner->id, 'campus_id' => $otherCampus->id, 'status' => ContentStatus::ForReview, 'draft_date' => '2026-11-07']);
        Content::factory()->create(['planner_id' => $planner->id, 'campus_id' => $campus->id, 'status' => ContentStatus::OnProgress, 'draft_date' => '2026-10-31']);

        $filters = ['period' => 'monthly', 'campus' => $campus->id];

        $this->actingAs($planner)->get(route('content-planning.index', $filters))
            ->assertOk()
            ->assertViewHas('kpiCounts', fn (array $counts): bool => $counts['Total Konten'] === 2
                && $counts['To Do'] === 1
                && $counts['Filmed'] === 1
                && $counts['On Progress'] === 0
                && $counts['For Review'] === 0
                && $counts['Overdue'] === 1)
            ->assertViewHas('contents', fn ($contents): bool => $contents->pluck('id')->sort()->values()->all() === collect([$filmed->id, $todo->id])->sort()->values()->all());

        $this->get(route('content-planning.index', array_merge($filters, ['status' => ContentStatus::ToDo->value])))
            ->assertOk()
            ->assertViewHas('contents', fn ($contents): bool => $contents->pluck('id')->all() === [$todo->id]);

        $this->get(route('content-planning.index', array_merge($filters, ['scope' => 'overdue'])))
            ->assertOk()
            ->assertViewHas('contents', fn ($contents): bool => $contents->pluck('id')->all() === [$todo->id]);
    }

    public static function contentOrigins(): array
    {
        return [
            'rankpillar without section' => ['Rankpillar', null, 'rankpillar'],
            'rankpillar legacy section' => ['Rankpillar', 'DIGIMA', 'rankpillar'],
        ];
    }

    public function test_planner_can_create_replace_and_clear_multiple_talents(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $campus = Campus::factory()->create();
        $talents = Talent::factory()->count(3)->create(['campus_id' => $campus->id]);
        $data = [
            'title' => 'Konten dengan beberapa talent',
            'campus_id' => $campus->id,
            'section' => 'DIGIMA',
            'content_pillar_id' => ContentPillar::factory()->create()->id,
            'content_type_id' => ContentType::factory()->create()->id,
            'draft_date' => today()->toDateString(),
            'production_deadline' => now()->addWeek()->format('Y-m-d\TH:i'),
            'talents' => $talents->take(2)->modelKeys(),
        ];

        $this->actingAs($planner)->post(route('content-planning.store'), $data)
            ->assertSessionHasNoErrors()->assertRedirect();
        $content = Content::where('title', $data['title'])->sole();
        $this->assertEqualsCanonicalizing($data['talents'], $content->talents->modelKeys());
        $this->get(route('content-planning.edit', $content))->assertOk()
            ->assertSee('name="talents[]"', false)
            ->assertViewHas('content', fn (Content $content) => $content->talents->count() === 2);
        $this->get(route('content-planning.show', $content))->assertOk()
            ->assertSeeText($talents[0]->name)->assertSeeText($talents[1]->name);

        foreach ([[$talents[0]->id, Talent::factory()->create()->id], [$talents[0]->id, $talents[0]->id], [999999], ['invalid']] as $invalidTalents) {
            $this->patch(route('content-planning.update', $content), [...$data, 'talents' => $invalidTalents])
                ->assertSessionHasErrors();
            $this->assertEqualsCanonicalizing($data['talents'], $content->fresh()->talents->modelKeys());
        }

        $data['talents'] = [$talents[2]->id];
        $this->patch(route('content-planning.update', $content), $data)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame($data['talents'], $content->fresh()->talents->modelKeys());
        $this->assertSame($talents[2]->id, $content->fresh()->talent_id);

        $data['talents'] = '';
        $this->patch(route('content-planning.update', $content), $data)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertCount(0, $content->fresh()->talents);
        $this->assertNull($content->fresh()->talent_id);
    }

    public function test_talent_must_match_campus_on_create_and_update(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $talent = Talent::factory()->create();
        $otherCampus = Campus::factory()->create();
        $data = [
            'title' => 'Konten dengan talent kampus',
            'campus_id' => $otherCampus->id,
            'talent_id' => $talent->id,
            'section' => 'DIGIMA',
            'content_pillar_id' => ContentPillar::factory()->create()->id,
            'content_type_id' => ContentType::factory()->create()->id,
            'platforms' => [Platform::factory()->create()->id],
            'draft_date' => now()->toDateString(),
            'production_deadline' => now()->addWeek()->format('Y-m-d\TH:i'),
        ];

        $this->actingAs($planner)->post(route('content-planning.store'), $data)->assertSessionHasErrors('talent_id');
        $this->assertDatabaseMissing('contents', ['title' => $data['title']]);

        $data['campus_id'] = $talent->campus_id;
        $this->post(route('content-planning.store'), $data)->assertSessionHasNoErrors()->assertRedirect();
        $content = Content::where('title', $data['title'])->sole();
        $this->assertSame($talent->id, $content->talent_id);

        $data['campus_id'] = $otherCampus->id;
        $this->patch(route('content-planning.update', $content), $data)->assertSessionHasErrors('talent_id');
        $this->assertSame($talent->campus_id, $content->fresh()->campus_id);

        $otherTalent = Talent::factory()->create(['campus_id' => $otherCampus->id]);
        $data['talent_id'] = $otherTalent->id;
        $this->patch(route('content-planning.update', $content), $data)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame($otherTalent->id, $content->fresh()->talent_id);

        $data['talent_id'] = null;
        $this->patch(route('content-planning.update', $content), $data)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertNull($content->fresh()->talent_id);
    }

    public function test_content_planner_can_create_and_only_see_own_content(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $otherPlanner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $campus = Campus::factory()->create();
        $pillar = ContentPillar::factory()->create();
        $type = ContentType::factory()->create();
        $platform = Platform::factory()->create();
        $other = Content::factory()->create(['planner_id' => $otherPlanner->id]);

        $this->actingAs($planner)->post(route('content-planning.store'), ['title' => 'Tema konten kampus', 'campus_id' => $campus->id, 'section' => 'DIGIMA', 'content_pillar_id' => $pillar->id, 'content_type_id' => $type->id, 'platforms' => [$platform->id], 'draft_date' => now()->toDateString(), 'production_deadline' => now()->addWeek()->format('Y-m-d\TH:i'), 'is_priority' => true])->assertRedirect(route('content-planning.index'));
        $content = Content::where('title', 'Tema konten kampus')->sole();
        $this->assertSame($planner->id, $content->planner_id);
        $this->assertTrue($content->is_priority);
        $this->assertTrue($content->platforms->contains($platform));
        $this->actingAs($planner)->get(route('content-planning.index'))->assertOk()->assertSee($content->title)->assertDontSee($other->title);
        $this->get(route('content-planning.show', $other))->assertForbidden();
    }

    public function test_rankpillar_content_has_no_section_and_keeps_production_workflow(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner, 'affiliation' => 'Rankpillar']);
        $editor = User::factory()->create(['role' => UserRole::Editor]);
        $data = [
            'title' => 'Konten Rankpillar',
            'campus_id' => Campus::factory()->create()->id,
            'content_pillar_id' => ContentPillar::factory()->create()->id,
            'content_type_id' => ContentType::factory()->create()->id,
            'platforms' => [Platform::factory()->create()->id],
            'draft_date' => '2026-10-23',
            'production_deadline' => '2026-10-30T17:00',
        ];
        $this->actingAs($planner)->get(route('content-planning.create'))->assertOk()->assertDontSee('<select name="section"', false);
        $this->post(route('content-planning.store'), $data)->assertSessionHasNoErrors()->assertRedirect();
        $content = Content::where('title', $data['title'])->sole();
        $this->assertNull($content->section);
        $this->get(route('content-planning.show', $content))->assertOk()->assertSee(route('content-planning.filmed', $content));
        $this->post(route('content-planning.filmed', $content))->assertRedirect();
        $this->assertSame(ContentStatus::Filmed, $content->fresh()->status);
        $this->get(route('content-planning.edit', $content))->assertOk()->assertDontSee('<select name="section"', false)->assertSee('name="editor_id"', false);
        $this->patch(route('content-planning.update', $content), array_merge($data, ['section' => 'Marcom', 'editor_id' => $editor->id]))->assertSessionHasNoErrors()->assertRedirect();
        $this->assertNull($content->fresh()->section);
        $this->assertSame($editor->id, $content->fresh()->editor_id);
        $this->actingAs($editor)->get(route('my-tasks.index'))->assertOk()->assertSee($content->title);
        $this->patch(route('my-tasks.update', $content), ['production_result_url' => 'https://drive.google.com/file/d/rankpillar-result/view'])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(ContentStatus::ForReview, $content->fresh()->status);
        $this->actingAs($planner)->get(route('content-planning.review'))->assertOk()->assertSee($content->title);
    }

    public function test_rankpillar_edit_preserves_existing_section(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner, 'affiliation' => 'Rankpillar']);
        $content = Content::factory()->create(['planner_id' => $planner->id, 'section' => 'DIGIMA']);
        $this->actingAs($planner)->patch(route('content-planning.update', $content), [
            'title' => 'Judul diperbarui',
            'campus_id' => $content->campus_id,
            'content_pillar_id' => $content->content_pillar_id,
            'content_type_id' => $content->content_type_id,
            'platforms' => [Platform::factory()->create()->id],
            'draft_date' => '2026-10-23',
            'production_deadline' => '2026-10-30T17:00',
            'section' => 'Marcom',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('DIGIMA', $content->fresh()->section);
        $this->assertSame('Judul diperbarui', $content->fresh()->title);
    }

    public function test_other_planners_still_require_section(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner, 'affiliation' => null]);
        $this->actingAs($planner)->get(route('content-planning.create'))->assertOk()->assertSee('<select name="section"', false);
        $this->post(route('content-planning.store'), [])->assertSessionHasErrors('section');
    }

    public function test_task_force_is_not_available_on_create_or_update(): void
    {
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner, 'affiliation' => null]);
        $content = Content::factory()->create(['planner_id' => $planner->id, 'section' => 'DIGIMA']);
        $data = [
            'title' => 'Bagian tidak valid',
            'campus_id' => $content->campus_id,
            'section' => 'Task Force',
            'content_pillar_id' => $content->content_pillar_id,
            'content_type_id' => $content->content_type_id,
            'platforms' => [Platform::factory()->create()->id],
            'draft_date' => '2026-10-23',
            'production_deadline' => '2026-10-30T17:00',
        ];

        $this->actingAs($planner)->get(route('content-planning.create'))
            ->assertOk()->assertSee('DIGIMA')->assertSee('Marcom')->assertDontSee('Task Force');
        $this->get(route('content-planning.edit', $content))
            ->assertOk()->assertSee('DIGIMA')->assertSee('Marcom')->assertDontSee('Task Force');
        $this->post(route('content-planning.store'), $data)->assertSessionHasErrors('section');
        $this->assertDatabaseMissing('contents', ['title' => $data['title']]);
        $this->patch(route('content-planning.update', $content), $data)->assertSessionHasErrors('section');
        $this->assertSame('DIGIMA', $content->fresh()->section);
    }

    public function test_non_content_planner_cannot_access_content_planning(): void
    {
        $editor = User::factory()->create(['role' => UserRole::Editor]);

        $this->actingAs($editor)->get(route('content-planning.index'))->assertForbidden();
    }

    public function test_planning_list_has_no_default_period_filter_and_is_latest_first(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 10)->setTime(12, 0));
        $planner = User::factory()->create(['role' => UserRole::ContentPlanner]);
        $olderDraft = Content::factory()->create(['planner_id' => $planner->id, 'draft_date' => '2026-01-01', 'created_at' => now()->subDays(2), 'updated_at' => now()->subDays(2)]);
        $newerDraft = Content::factory()->create(['planner_id' => $planner->id, 'draft_date' => '2026-12-31', 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($planner)->get(route('content-planning.index'))
            ->assertOk()
            ->assertViewHas('contents', fn ($contents): bool => $contents->pluck('id')->all() === [$newerDraft->id, $olderDraft->id]);
    }
}
