<?php

namespace App\Http\Controllers;

use App\ContentStatus;
use App\Models\ActivityLog;
use App\Models\Campus;
use App\Models\Content;
use App\PublicationSchedule;
use App\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PublishCalendarController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $year = $request->integer('year', now()->year);
        $month = $request->integer('month', now()->month);

        $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:2100-12-31'],
            'year' => ['nullable', 'integer', 'between:2000,2100'],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'status' => ['nullable', Rule::enum(ContentStatus::class)],
            'section' => ['nullable', Rule::in(['DIGIMA', 'Task Force', 'Marcom'])],
            'campus_id' => ['nullable', 'integer', 'exists:campuses,id'],
            'campus' => ['nullable', 'integer', 'exists:campuses,id'],
            'search' => ['nullable', 'string', 'max:200'],
        ]);
        $year = $request->filled('year') ? $request->integer('year') : now()->year;
        $month = $request->filled('month') ? $request->integer('month') : now()->month;
        if ($user->role === UserRole::AdminSocialMedia) {
            foreach (['campus', 'campus_id'] as $filter) {
                abort_if($request->filled($filter) && ! $user->campuses()->where('campuses.id', $request->integer($filter))->exists(), 403);
            }
        }
        if ($request->filled('campus_id')) {
            $request->merge(['campus' => $request->integer('campus_id')]);
        }

        $selectedDate = $request->filled('date') ? Carbon::createFromFormat('!Y-m-d', $request->string('date')->toString()) : null;
        $date = $selectedDate?->copy()->startOfMonth() ?? Carbon::create($year, $month, 1);
        $startOfCalendar = $date->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY);
        $endOfCalendar = $date->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

        // Build query based on role
        $query = Content::query()
            ->with(['campus', 'pillar', 'type', 'planner', 'editor', 'taskForce', 'platforms'])
            ->whereNotNull('publication_date')
            ->whereBetween('publication_date', [$startOfCalendar, $endOfCalendar]);

        // Role-based filtering
        $authorizedCampusIds = match ($user->role) {
            UserRole::ContentPlanner => null,
            UserRole::AdminSocialMedia => $user->campuses()->pluck('campuses.id'),
            UserRole::TaskForce => null,
            UserRole::SuperAdmin => null,
            default => null,
        };

        match ($user->role) {
            UserRole::ContentPlanner => $query->where('planner_id', $user->id),
            UserRole::AdminSocialMedia => $query->when($authorizedCampusIds && $authorizedCampusIds->isNotEmpty(),
                fn ($q) => $q->whereIn('campus_id', $authorizedCampusIds)
                    ->whereIn('status', [ContentStatus::Done, ContentStatus::Scheduled, ContentStatus::Uploaded]),
                fn ($q) => $q->whereRaw('1 = 0') // No campuses = no content
            ),
            UserRole::TaskForce => $query->where('task_force_id', $user->id)->where('section', 'Task Force'),
            UserRole::SuperAdmin => null, // See all
            default => abort(403),
        };

        // Filter by campus (with authorization check)
        if ($request->integer('campus') > 0) {
            $campusId = $request->integer('campus');
            if ($user->role === UserRole::AdminSocialMedia) {
                $authorizedIds = $user->campuses()->pluck('campuses.id');
                if (! $authorizedIds->contains($campusId)) {
                    abort(403);
                }
            }
            $query->where('campus_id', $campusId);
        }

        // Filter by status
        if ($status = ContentStatus::tryFrom($request->string('status')->toString())) {
            $query->where('status', $status);
        }

        // Filter by section
        if ($request->has('section') && in_array($request->string('section')->toString(), ['DIGIMA', 'Task Force', 'Marcom'])) {
            $query->where('section', $request->string('section')->toString());
        }

        // Search
        $search = trim($request->string('search')->toString());
        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->whereLike('title', "%{$search}%")
                    ->orWhereLike('content_code', "%{$search}%");
            });
        }

        if ($selectedDate) {
            $query->whereDate('publication_date', $selectedDate->format('Y-m-d'));
        }

        $contents = $query->orderBy('publication_date')->orderBy('id')->get();

        // Get authorized campuses for filter dropdown
        $campuses = match ($user->role) {
            UserRole::AdminSocialMedia => Campus::whereIn('id', $user->campuses()->pluck('campuses.id'))->orderBy('code')->get(),
            default => Campus::orderBy('code')->get(),
        };

        return view($selectedDate ? 'publish-calendar.day' : 'publish-calendar.index', [
            'selectedDate' => $selectedDate,
            'title' => 'Publish Calendar',
            'page' => 'publish-calendar',
            'date' => $date,
            'contents' => $contents,
            'campuses' => $campuses,
            'startOfCalendar' => $startOfCalendar,
            'endOfCalendar' => $endOfCalendar,
        ]);
    }

    public function show(Request $request, Content $content): View
    {
        abort_unless($request->user()->role === UserRole::SuperAdmin, 403);
        $content->load(['campus', 'pillar', 'type', 'planner', 'editor', 'taskForce', 'platforms']);

        return view('publish-calendar.show', [
            'title' => 'Detail Event', 'page' => 'publish-calendar', 'content' => $content,
            'activities' => ActivityLog::query()
                ->whereIn('subject_type', [Content::class, 'content'])
                ->where('subject_id', $content->id)->with('actor')->latest()->get(),
        ]);
    }

    public function reschedule(Request $request, Content $content): RedirectResponse
    {
        $user = $request->user();

        // Authorization check
        $authorized = match ($user->role) {
            UserRole::ContentPlanner => $content->planner_id === $user->id,
            UserRole::AdminSocialMedia => $user->campuses()->pluck('campuses.id')->contains($content->campus_id),
            UserRole::TaskForce => $content->task_force_id === $user->id && $content->section === 'Task Force',
            UserRole::SuperAdmin => false,
            default => false,
        };

        abort_unless($authorized, 403);
        abort_unless(in_array($content->status, [ContentStatus::Done, ContentStatus::Scheduled, ContentStatus::Uploaded], true), 403);

        $validated = $request->validate([
            'publication_date' => ['required', 'date_format:Y-m-d\TH:i'],
        ]);

        if (! app(PublicationSchedule::class)->change($content, $user, $validated['publication_date'])) {
            return back()->with('error', 'Tanggal publikasi tidak berubah. Pilih tanggal atau jam yang berbeda.');
        }

        return back()->with('success', 'Tanggal publikasi berhasil diubah.');
    }
}
