<?php

namespace App\Http\Controllers;

use App\ContentStatus;
use App\DashboardFilters;
use App\EditorDashboardQuery;
use App\Models\ActivityLog;
use App\Models\Content;
use App\Models\ContentPillar;
use App\Models\User;
use App\UserRole;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private array $plannerFilters = [];

    public function index(Request $request): View
    {
        $user = $request->user();
        $this->plannerFilters = $user->role === UserRole::TaskForce ? [] : DashboardFilters::validate($request);
        $dashboardData = $this->getDashboardData($user);
        $recentActivities = $user->role === UserRole::AdminSocialMedia ? collect() : $this->getRecentActivities($user);

        return view(match ($user->role) {
            UserRole::ContentPlanner => 'dashboard.content-planner',
            UserRole::Editor => 'dashboard.editor',
            UserRole::AdminSocialMedia => 'dashboard.admin-social-media',
            UserRole::TaskForce => 'dashboard.task-force',
            default => 'dashboard.index',
        }, [
            'filters' => $this->plannerFilters,
            ...($user->role === UserRole::TaskForce ? [] : DashboardFilters::options($user)),
            'title' => 'Dashboard',
            'page' => 'dashboard',
            'dashboardData' => $dashboardData,
            'recentActivities' => $recentActivities,
            'contentChart' => $this->getContentChart($user),
            'contentStatusChart' => $this->getContentStatusChart($user),
            'contentCampusChart' => $this->getContentCampusChart($user),
            'contentSectionChart' => $this->getContentSectionChart($user),
            'contentPillarChart' => $this->getContentPillarChart($user),
            'publicationChart' => $this->getPublicationChart($user),
            'upcomingDeadlines' => $this->getUpcomingDeadlines($user, 5),
            'allDeadlines' => $this->getUpcomingDeadlines($user),
        ]);
    }

    public function exportPdf(Request $request): Response
    {
        abort_if($request->user()->role === UserRole::TaskForce, 403);

        $data = $this->index($request)->getData();
        if ($request->user()->role !== UserRole::ContentPlanner) {
            $data['reportTitle'] = $request->user()->role->label();
            if ($request->user()->role === UserRole::Editor) {
                $data = app(EditorDashboardController::class)->index($request, app(EditorDashboardQuery::class))->getData() + $data;
            }

            return Pdf::loadView('dashboard.role-pdf', $data)->setPaper('a4', 'landscape')
                ->download($request->user()->role->value.'-'.now()->format('Y-m-d').'.pdf');
        }
        $data['plannerName'] = $request->user()->name;

        return Pdf::loadView('dashboard.content-planner-pdf', $data)
            ->setPaper('a4', 'landscape')
            ->download('content-planner-'.now()->format('Y-m-d').'.pdf');
    }

    private function applyPlannerFilters(Builder $query): Builder
    {
        return DashboardFilters::apply($query, $this->plannerFilters);
    }

    /** @return array{categories: list<string>, data: list<int>}|null */
    private function getContentChart(User $user): ?array
    {
        $query = $this->applyPlannerFilters(Content::query());

        if ($user->role === UserRole::ContentPlanner) {
            $query->where('planner_id', $user->id);
        } elseif ($user->role === UserRole::Editor) {
            $query->where('editor_id', $user->id);
        } elseif ($user->role !== UserRole::SuperAdmin) {
            return null;
        }

        if ($user->role === UserRole::SuperAdmin) {
            [$start, $end] = DashboardFilters::range($this->plannerFilters, 'draft_date');
            $counts = $query->selectRaw('DATE(draft_date) as date, COUNT(*) as total')
                ->groupByRaw('DATE(draft_date)')->pluck('total', 'date');
            $chart = ['categories' => [], 'keys' => [], 'data' => []];
            for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
                $chart['categories'][] = $date->translatedFormat('d M Y');
                $chart['keys'][] = $date->toDateString();
                $chart['data'][] = (int) ($counts[$date->toDateString()] ?? 0);
            }

            return $chart;
        }

        $start = now()->startOfDay()->subDays(6);
        $counts = $query->where('created_at', '>=', $start)
            ->where('created_at', '<', $start->copy()->addDays(7))
            ->selectRaw('DATE(created_at) as date, COUNT(*) as total')
            ->groupByRaw('DATE(created_at)')
            ->pluck('total', 'date');

        $chart = ['categories' => [], 'keys' => [], 'data' => []];

        for ($day = 0; $day < 7; $day++) {
            $date = $start->copy()->addDays($day);
            $chart['categories'][] = $date->translatedFormat('d M Y');
            $chart['keys'][] = $date->toDateString();
            $chart['data'][] = (int) ($counts[$date->toDateString()] ?? 0);
        }

        return $chart;
    }

    /** @return array{categories: list<string>, data: list<int>}|null */
    private function getContentStatusChart(User $user): ?array
    {
        $query = $this->applyPlannerFilters(Content::query());

        if ($user->role === UserRole::ContentPlanner) {
            $query->where('planner_id', $user->id);
        } elseif ($user->role === UserRole::Editor) {
            $query->where('editor_id', $user->id);
        } elseif ($user->role !== UserRole::SuperAdmin) {
            return null;
        }

        $counts = $query->toBase()->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')->pluck('total', 'status');
        $chart = ['categories' => [], 'data' => []];

        foreach (ContentStatus::cases() as $status) {
            $chart['categories'][] = $status->label();
            $chart['data'][] = (int) ($counts[$status->value] ?? 0);
        }

        return $chart;
    }

    /** @return array{categories: list<string>, data: list<int>}|null */
    private function getContentCampusChart(User $user): ?array
    {
        $query = $this->applyPlannerFilters(Content::query());

        if ($user->role === UserRole::ContentPlanner) {
            $query->where('planner_id', $user->id);
        } elseif ($user->role === UserRole::Editor) {
            $query->where('editor_id', $user->id);
        } elseif ($user->role !== UserRole::SuperAdmin) {
            return null;
        }

        $counts = $query->join('campuses', 'contents.campus_id', '=', 'campuses.id')
            ->selectRaw('campuses.name as campus_name, COUNT(*) as total')
            ->groupBy('campuses.id', 'campuses.name')
            ->orderBy('campuses.name')
            ->pluck('total', 'campus_name');

        $chart = ['categories' => [], 'data' => []];

        foreach ($counts as $campusName => $count) {
            $chart['categories'][] = $campusName;
            $chart['data'][] = (int) $count;
        }

        return $chart;
    }

    /** @return array{categories: list<string>, data: list<int>}|null */
    private function getContentSectionChart(User $user): ?array
    {
        $query = $this->applyPlannerFilters(Content::query());

        if ($user->role === UserRole::ContentPlanner) {
            $query->where('planner_id', $user->id);
        } elseif ($user->role === UserRole::Editor) {
            $query->where('editor_id', $user->id);
        } elseif ($user->role !== UserRole::SuperAdmin) {
            return null;
        }

        $counts = $query->toBase()->selectRaw('section, COUNT(*) as total')
            ->groupBy('section')->pluck('total', 'section');

        $chart = ['categories' => [], 'data' => []];
        $sections = ['DIGIMA', 'Task Force', 'Marcom'];

        foreach ($sections as $section) {
            $chart['categories'][] = $section;
            $chart['data'][] = (int) ($counts[$section] ?? 0);
        }

        return $chart;
    }

    /** @return array{categories: list<string>, data: list<int>}|null */
    private function getContentPillarChart(User $user): ?array
    {
        $query = $this->applyPlannerFilters(Content::query());

        if ($user->role === UserRole::ContentPlanner) {
            $query->where('planner_id', $user->id);
        } elseif ($user->role === UserRole::Editor) {
            $query->where('editor_id', $user->id);
        } elseif ($user->role !== UserRole::SuperAdmin) {
            return null;
        }

        $counts = $query->join('content_pillars', 'contents.content_pillar_id', '=', 'content_pillars.id')
            ->selectRaw('content_pillars.id as pillar_id, COUNT(*) as total')
            ->groupBy('content_pillars.id')
            ->pluck('total', 'pillar_id');

        $chart = ['categories' => [], 'data' => []];
        $pillars = ContentPillar::orderBy('name')->get();

        foreach ($pillars as $pillar) {
            $chart['categories'][] = $pillar->name;
            $chart['data'][] = (int) ($counts[$pillar->id] ?? 0);
        }

        return $chart;
    }

    /** @return array{categories: list<string>, scheduled: list<int>, uploaded: list<int>}|null */
    private function getPublicationChart(User $user): ?array
    {
        $query = $user->role === UserRole::SuperAdmin
            ? DashboardFilters::apply(Content::query(), $this->plannerFilters, 'publication_date')
            : $this->applyPlannerFilters(Content::query());

        if ($user->role === UserRole::ContentPlanner) {
            $query->where('planner_id', $user->id);
        } elseif ($user->role === UserRole::Editor) {
            $query->where('editor_id', $user->id);
        } elseif ($user->role !== UserRole::SuperAdmin) {
            return null;
        }

        $start = now()->startOfDay()->subDays(29);
        $end = now()->endOfDay();
        if ($user->role === UserRole::SuperAdmin) {
            [$start, $end] = DashboardFilters::range($this->plannerFilters, 'publication_date');
            $end = $end->endOfDay();
        }

        $data = $query->whereIn('status', [ContentStatus::Scheduled, ContentStatus::Uploaded])
            ->where('publication_date', '>=', $start)
            ->where('publication_date', '<=', $end)
            ->selectRaw('DATE(publication_date) as date, status, COUNT(*) as total')
            ->groupByRaw('DATE(publication_date), status')
            ->get();

        $scheduledCounts = $data->where('status', ContentStatus::Scheduled)->pluck('total', 'date');
        $uploadedCounts = $data->where('status', ContentStatus::Uploaded)->pluck('total', 'date');

        $chart = ['categories' => [], 'keys' => [], 'scheduled' => [], 'uploaded' => []];

        for ($day = 0; $day <= (int) $start->diffInDays($end); $day++) {
            $date = $start->copy()->addDays($day);
            $dateString = $date->toDateString();
            $chart['categories'][] = $date->translatedFormat('d M');
            $chart['keys'][] = $dateString;
            $chart['scheduled'][] = (int) ($scheduledCounts[$dateString] ?? 0);
            $chart['uploaded'][] = (int) ($uploadedCounts[$dateString] ?? 0);
        }

        return $chart;
    }

    /** Query dasar dengan pembatasan role yang sama seperti semua chart. */
    private function scopedContentQuery(User $user): ?Builder
    {
        $query = $this->applyPlannerFilters(Content::query());

        if ($user->role === UserRole::ContentPlanner) {
            $query->where('planner_id', $user->id);
        } elseif ($user->role === UserRole::Editor) {
            $query->where('editor_id', $user->id);
        } elseif ($user->role !== UserRole::SuperAdmin) {
            return null;
        }

        return $query;
    }

    public function chartDetail(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:daily,status,campus,section,pillar,publication,card,monitoring'],
            'key' => ['required', 'string', 'max:100'],
            'series' => ['nullable', 'in:scheduled,uploaded'],
        ]);

        $request->validate(['filters' => ['sometimes', 'array']]);
        if ($request->has('filters')) {
            $filterRequest = $request->duplicate($request->input('filters'));
            $this->plannerFilters = DashboardFilters::validate($filterRequest);
        }

        $query = $request->user()->role === UserRole::SuperAdmin && $validated['type'] === 'publication'
            ? DashboardFilters::apply(Content::query(), $this->plannerFilters, 'publication_date')
            : $this->scopedContentQuery($request->user());
        abort_if($query === null, 403);

        $type = $validated['type'];
        $key = $validated['key'];
        $subtitle = '';

        if (in_array($type, ['daily', 'publication'], true)) {
            abort_unless(preg_match('/^\d{4}-\d{2}-\d{2}$/', $key) === 1, 422);
            $date = Carbon::createFromFormat('Y-m-d', $key);
        }

        switch ($type) {
            case 'card':
                $subtitle = $this->applyCardFilter($query, $key, $request->user());
                break;

            case 'daily':
                $query->whereDate($request->user()->role === UserRole::SuperAdmin ? 'draft_date' : 'created_at', $date);
                $subtitle = 'Tanggal Draft Konten '.$date->translatedFormat('d M Y');
                break;

            case 'status':
                $status = collect(ContentStatus::cases())->first(fn (ContentStatus $s) => $s->label() === $key);
                abort_if($status === null, 422);
                $query->where('status', $status);
                $subtitle = 'Status '.$key;
                break;

            case 'campus':
                $query->whereHas('campus', fn ($q) => $q->where('name', $key));
                $subtitle = 'Kampus '.$key;
                break;

            case 'section':
                $query->where('section', $key);
                $subtitle = 'Bagian '.$key;
                break;

            case 'pillar':
                $query->whereHas('pillar', fn ($q) => $q->where('name', $key));
                $subtitle = 'Content Pillar '.$key;
                break;

            case 'publication':
                $statuses = match ($validated['series'] ?? null) {
                    'scheduled' => [ContentStatus::Scheduled],
                    'uploaded' => [ContentStatus::Uploaded],
                    default => [ContentStatus::Scheduled, ContentStatus::Uploaded],
                };
                $query->whereIn('status', $statuses)->whereDate('publication_date', $date);
                $subtitle = 'Tanggal Publikasi '.$date->translatedFormat('d M Y');
                break;
        }

        $total = (clone $query)->count();

        if ($type === 'monitoring') {
            abort_unless($request->user()->role === UserRole::SuperAdmin, 403);
            $subtitle = 'Seluruh konten sesuai filter laporan. Detail bersifat baca-saja.';
            $query->latest('updated_at')->orderByDesc('id');
        } else {
            $query->orderBy('production_deadline')->orderBy('id')->limit(100);
        }

        $items = $query->with(['campus', 'pillar'])
            ->get()
            ->map(fn (Content $content): array => [
                'id' => $content->id,
                'title' => $content->title,
                'campus' => $content->campus?->name,
                'section' => $content->section,
                'pillar' => $content->pillar?->name,
                'status' => $content->status->label(),
                'deadline' => $content->production_deadline?->translatedFormat('d M Y'),
                'url' => route('super-admin.content-planning.show', $content->id),
            ])
            ->values();

        return response()->json([
            'subtitle' => $subtitle,
            'total' => $total,
            'items' => $items,
        ]);
    }

    /** Terapkan filter sesuai kartu statistik; return teks subjudul modal. */
    private function applyCardFilter(Builder $query, string $key, User $user): string
    {
        $today = now()->startOfDay();
        $nextWeek = $today->copy()->addDays(7);

        switch ($key) {
            case 'total':
                return 'Seluruh konten sesuai akses Anda';

            case 'in_production':
                $query->whereIn('status', [ContentStatus::Filmed, ContentStatus::OnProgress, ContentStatus::Revision]);

                return 'Status Filmed, On Progress, Revision';

            case 'for_review':
                $query->where('status', ContentStatus::ForReview);

                return 'Status For Review';

            case 'uploaded':
                $query->where('status', ContentStatus::Uploaded);

                return 'Status Uploaded';

            case 'scheduled':
                if ($user->role === UserRole::SuperAdmin) {
                    $query->where('status', ContentStatus::Scheduled);

                    return 'Status Scheduled';
                }

                $query->whereBetween('production_deadline', [$today, $nextWeek])
                    ->whereNotIn('status', [ContentStatus::Done, ContentStatus::Canceled]);

                return 'Deadline produksi dalam 7 hari ke depan';

            case 'overdue':
                $query->whereNotNull('production_deadline')
                    ->where('production_deadline', '<', $today)
                    ->whereNotIn('status', [
                        ContentStatus::Done,
                        ContentStatus::Canceled,
                        ContentStatus::Scheduled,
                        ContentStatus::Uploaded,
                    ]);

                return 'Deadline produksi sudah lewat';

            default:
                abort(422);
        }
    }

    private function getUpcomingDeadlines(User $user, ?int $limit = null)
    {
        $query = $this->applyPlannerFilters(Content::query())
            ->with(['campus', 'pillar', 'type', 'planner', 'editor']);

        if ($user->role === UserRole::ContentPlanner) {
            $query->where('planner_id', $user->id);
        } elseif ($user->role === UserRole::Editor) {
            $query->where('editor_id', $user->id);
        } elseif ($user->role !== UserRole::SuperAdmin) {
            return collect();
        }

        $query->whereNotNull('production_deadline')
            ->whereNotIn('status', [ContentStatus::Done, ContentStatus::Canceled, ContentStatus::Scheduled, ContentStatus::Uploaded])
            ->orderBy('production_deadline', 'asc');

        if ($limit !== null) {
            $query->limit($limit);
        }

        return $query->get();
    }

    private function getDashboardData($user): array
    {
        $today = now()->startOfDay();
        $nextWeek = $today->clone()->addDays(7);

        if ($user->role === UserRole::ContentPlanner) {
            $query = $this->applyPlannerFilters(Content::query())->where('planner_id', $user->id);
            $all = $query->with(['campus', 'pillar', 'type', 'planner', 'editor'])->get();
            $completedStatuses = [ContentStatus::Approved, ContentStatus::Done, ContentStatus::Scheduled, ContentStatus::Uploaded, ContentStatus::Canceled];
            $active = $all->whereNotIn('status', $completedStatuses);
            $plannerCounts = [
                'Total Konten' => $all->count(),
                'On Progress' => $all->where('status', ContentStatus::OnProgress)->count(),
                'Menunggu Review' => $all->where('status', ContentStatus::ForReview)->count(),
                'Revision' => $all->where('status', ContentStatus::Revision)->count(),
                'Deadline Mendekat' => $active->whereBetween('production_deadline', [$today, $nextWeek->copy()->endOfDay()])->count(),
                'Overdue' => $active->whereNotNull('production_deadline')->where('production_deadline', '<', $today)->count(),
            ];
            $editorWorkloads = $all->whereNotNull('editor_id')->groupBy('editor_id');
            $deadlineTrend = $all->whereNotNull('production_deadline')->sortBy('production_deadline')
                ->groupBy(fn (Content $content): string => $content->production_deadline->format('Y-m-d'));
            $plannerDeadlines = $active->whereNotNull('production_deadline')
                ->where('production_deadline', '<=', $nextWeek->copy()->endOfDay())
                ->sortBy('production_deadline')->take(5);

            $counts = [
                'total' => $all->count(),
                'in_production' => $all->whereIn('status', [ContentStatus::Filmed, ContentStatus::OnProgress, ContentStatus::Revision])->count(),
                'for_review' => $all->where('status', ContentStatus::ForReview)->count(),
                'uploaded' => $all->where('status', ContentStatus::Uploaded)->count(),
                'scheduled' => $all
                    ->whereBetween('production_deadline', [$today, $nextWeek])
                    ->whereNotIn('status', [ContentStatus::Done, ContentStatus::Canceled])
                    ->count(),
                'overdue' => $all
                    ->where('production_deadline', '<', $today)
                    ->whereNotIn('status', [ContentStatus::Done, ContentStatus::Canceled, ContentStatus::Scheduled])
                    ->count(),
            ];

            $recent = $query->with(['campus', 'pillar', 'type', 'planner'])
                ->latest('updated_at')
                ->limit(5)
                ->get();

            return compact('counts', 'recent', 'plannerCounts', 'editorWorkloads', 'deadlineTrend', 'plannerDeadlines');
        } elseif ($user->role === UserRole::Editor) {
            $query = Content::query()->where('editor_id', $user->id);
            $all = $query->get();

            $counts = [
                'total' => $all->count(),
                'in_production' => $all->whereIn('status', [ContentStatus::Filmed, ContentStatus::OnProgress, ContentStatus::Revision])->count(),
                'for_review' => $all->where('status', ContentStatus::ForReview)->count(),
                'uploaded' => $all->where('status', ContentStatus::Uploaded)->count(),
                'overdue' => $all
                    ->where('production_deadline', '<', $today)
                    ->whereNotIn('status', [ContentStatus::Done, ContentStatus::Canceled])
                    ->count(),
            ];

            $recent = $query->with(['campus', 'pillar', 'type', 'planner'])
                ->latest('updated_at')
                ->limit(5)
                ->get();

            return compact('counts', 'recent');
        } elseif ($user->role === UserRole::SuperAdmin) {
            $all = $this->applyPlannerFilters(Content::query())->get();
            $counts = [
                'total' => $all->count(),
                'in_production' => $all->whereIn('status', [ContentStatus::Filmed, ContentStatus::OnProgress, ContentStatus::Revision])->count(),
                'for_review' => $all->where('status', ContentStatus::ForReview)->count(),
                'uploaded' => $all->where('status', ContentStatus::Uploaded)->count(),
                'scheduled' => $all->where('status', ContentStatus::Scheduled)->count(),
                'overdue' => $all
                    ->where('production_deadline', '<', $today)
                    ->whereNotIn('status', [ContentStatus::Done, ContentStatus::Canceled, ContentStatus::Scheduled])
                    ->count(),
            ];

            $recent = $this->applyPlannerFilters(Content::query())->with(['campus', 'pillar', 'type', 'planner', 'editor'])
                ->latest('updated_at')->orderByDesc('id')
                ->limit(5)
                ->get();

            return compact('counts', 'recent');
        }

        if ($user->role === UserRole::AdminSocialMedia) {
            $campuses = $user->campuses()->orderBy('code')->get();
            $query = $this->applyPlannerFilters(Content::query())->whereIn('campus_id', $campuses->modelKeys())
                ->whereIn('status', [ContentStatus::Done, ContentStatus::Scheduled, ContentStatus::Uploaded]);
            $statusCounts = (clone $query)->toBase()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
            $counts = [
                'ready' => (int) ($statusCounts[ContentStatus::Done->value] ?? 0),
                'scheduled' => (int) ($statusCounts[ContentStatus::Scheduled->value] ?? 0),
                'uploaded' => (int) ($statusCounts[ContentStatus::Uploaded->value] ?? 0),
                'overdue' => (clone $query)->whereIn('status', [ContentStatus::Done, ContentStatus::Scheduled])->whereDate('publication_date', '<', $today)->count(),
            ];
            $campusCounts = (clone $query)->toBase()->selectRaw('campus_id, COUNT(*) as total')->groupBy('campus_id')->pluck('total', 'campus_id');
            $upcoming = (clone $query)->with(['campus', 'platforms'])
                ->whereIn('status', [ContentStatus::Done, ContentStatus::Scheduled])
                ->whereBetween('publication_date', [$today, $nextWeek->copy()->endOfDay()])
                ->orderBy('publication_date')->orderBy('id')->limit(5)->get();
            $queue = (clone $query)->with(['campus', 'platforms'])
                ->whereIn('status', [ContentStatus::Done, ContentStatus::Scheduled])
                ->orderByDesc('is_priority')->orderByRaw('publication_date IS NULL')
                ->orderBy('publication_date')->orderBy('id')->limit(6)->get();

            return compact('counts', 'campuses', 'campusCounts', 'upcoming', 'queue');
        }

        if ($user->role === UserRole::TaskForce) {
            $query = Content::query()
                ->where('task_force_id', $user->id)
                ->where('section', 'Task Force');

            $all = $query->get();
            $statusCounts = $all->groupBy('status')->map->count();

            $counts = [
                'total' => $all->count(),
                'done' => (int) ($statusCounts[ContentStatus::Done->value] ?? 0),
                'scheduled' => (int) ($statusCounts[ContentStatus::Scheduled->value] ?? 0),
                'uploaded' => (int) ($statusCounts[ContentStatus::Uploaded->value] ?? 0),
                'upcoming' => (clone $query)->whereIn('status', [ContentStatus::Done, ContentStatus::Scheduled])
                    ->whereBetween('publication_date', [$today, $nextWeek->copy()->endOfDay()])
                    ->count(),
                'overdue' => (clone $query)->whereIn('status', [ContentStatus::Done, ContentStatus::Scheduled])
                    ->whereDate('publication_date', '<', $today)
                    ->count(),
            ];

            $campusCounts = (clone $query)->with('campus')
                ->get()
                ->groupBy('campus_id')
                ->map(fn ($items) => [
                    'count' => $items->count(),
                    'campus' => $items->first()->campus,
                ])
                ->sortByDesc('count');

            $upcoming = (clone $query)->with(['campus', 'platforms'])
                ->whereIn('status', [ContentStatus::Done, ContentStatus::Scheduled])
                ->whereBetween('publication_date', [$today, $nextWeek->copy()->endOfDay()])
                ->orderBy('publication_date')
                ->limit(5)
                ->get();

            $recent = (clone $query)->with(['campus', 'platforms'])
                ->latest('updated_at')
                ->limit(6)
                ->get();

            return compact('counts', 'campusCounts', 'upcoming', 'recent');
        }

        return ['counts' => [], 'recent' => collect()];
    }

    private function getRecentActivities($user)
    {
        $query = ActivityLog::query()->with('actor');

        if ($user->role === UserRole::SuperAdmin) {
            $query->latest()->limit(10);
        } elseif ($user->role === UserRole::ContentPlanner) {
            $query->where('actor_id', $user->id)
                ->orWhereHas('actor', fn ($q) => $q->whereIn('id',
                    Content::where('planner_id', $user->id)->pluck('editor_id')->filter()
                ))
                ->latest()->limit(10);
        } elseif ($user->role === UserRole::Editor) {
            $query->where('actor_id', $user->id)->latest()->limit(10);
        } elseif ($user->role === UserRole::AdminSocialMedia) {
            $campusIds = $user->campuses()->pluck('campuses.id');
            $query->whereIn('subject_type', ['content', 'link_uploads'])
                ->latest()->limit(10);
        } elseif ($user->role === UserRole::TaskForce) {
            $query->where('actor_id', $user->id)->latest()->limit(10);
        }

        return $query->get();
    }
}
