<?php

namespace App\Http\Controllers;

use App\ContentStatus;
use App\EditorDashboardQuery;
use App\Events\WorkspaceUpdated;
use App\Http\Requests\UpdateProductionRequest;
use App\Models\ActivityLog;
use App\Models\Content;
use App\Notifications\ContentSubmittedForReview;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MyTasksController extends Controller
{
    public function index(Request $request): View
    {
        $query = Content::query()
            ->with(['campus', 'pillar', 'type', 'planner', 'platforms'])
            ->where('editor_id', $request->user()->id)
            ->where(fn ($query) => $query->whereNull('section')->orWhere('section', '!=', 'Marcom'))
            ->latest();

        $search = trim($request->string('search')->toString());
        if ($search !== '') {
            $query->whereLike('title', "%{$search}%");
        }

        if ($status = ContentStatus::tryFrom($request->string('status')->toString())) {
            // When filtering by Approved, include Done/Scheduled/Uploaded (they display as Approved to Editor)
            if ($status === ContentStatus::Approved) {
                $query->whereIn('status', [ContentStatus::Approved, ContentStatus::Done, ContentStatus::Scheduled, ContentStatus::Uploaded]);
            } else {
                $query->where('status', $status);
            }
        }

        $filters = $request->validate([
            'period' => ['nullable', 'date_format:Y-m'],
            'deadline' => ['nullable', 'date_format:Y-m-d'],
            'scope' => ['nullable', 'in:overdue,due-soon,deadlines,actionable'],
        ]);
        if (! empty($filters['period'])) {
            $start = CarbonImmutable::createFromFormat('!Y-m', $filters['period'], 'Asia/Jakarta');
            $query->whereDate('draft_date', '>=', $start->toDateString())
                ->whereDate('draft_date', '<=', $start->endOfMonth()->toDateString());
        }
        if (! empty($filters['deadline'])) {
            $query->whereDate('production_deadline', $filters['deadline']);
        }
        if ($scope = $filters['scope'] ?? null) {
            (new EditorDashboardQuery)->actionable($query);
            $today = CarbonImmutable::today('Asia/Jakarta');
            if ($scope === 'overdue') {
                $query->whereDate('production_deadline', '<', $today->toDateString());
            } elseif ($scope === 'due-soon') {
                $query->whereDate('production_deadline', '>=', $today->toDateString())
                    ->whereDate('production_deadline', '<=', $today->addDays(7)->toDateString());
            } elseif ($scope === 'deadlines') {
                $query->whereDate('production_deadline', '<=', $today->addDays(7)->toDateString());
            }
        }

        $rawCounts = Content::query()
            ->where('editor_id', $request->user()->id)
            ->where(fn ($query) => $query->whereNull('section')->orWhere('section', '!=', 'Marcom'))
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $counts = $rawCounts->groupBy(function (int $count, string $status): string {
            return in_array($status, [ContentStatus::Done->value, ContentStatus::Scheduled->value, ContentStatus::Uploaded->value], true)
                ? ContentStatus::Approved->value
                : $status;
        })->map->sum();

        return view('my-tasks.index', [
            'title' => 'Tugas Saya',
            'page' => 'my-tasks',
            'contents' => $query->paginate(12)->withQueryString(),
            'counts' => $counts,
        ]);
    }

    public function show(Content $content): View
    {
        $this->owns($content);
        $content->load(['campus', 'pillar', 'type', 'planner', 'editor', 'talent', 'platforms', 'reviewHistory.actor', 'linkUploads.platform']);

        return view('my-tasks.show', [
            'title' => 'Detail Tugas',
            'page' => 'my-tasks',
            'content' => $content,
            'activities' => ActivityLog::query()
                ->with('actor')
                ->where('subject_type', 'content')
                ->where('subject_id', $content->id)
                ->latest('id')
                ->get(),
        ]);
    }

    public function edit(Content $content): View
    {
        $this->owns($content);
        abort_unless(
            in_array($content->status, [ContentStatus::OnProgress, ContentStatus::Revision]),
            403,
            'Hanya konten dengan status On Progress atau Revision yang dapat diedit.'
        );

        $content->load(['campus', 'pillar', 'type', 'planner', 'editor', 'talent', 'platforms', 'reviewHistory.actor']);

        return view('my-tasks.edit', [
            'title' => 'Kirim Hasil Konten',
            'page' => 'my-tasks',
            'content' => $content,
        ]);
    }

    public function update(UpdateProductionRequest $request, Content $content): RedirectResponse
    {
        $this->owns($content);
        abort_unless(
            in_array($content->status, [ContentStatus::OnProgress, ContentStatus::Revision]),
            403,
            'Hanya konten dengan status On Progress atau Revision yang dapat diedit.'
        );

        DB::transaction(function () use ($request, $content): void {
            $locked = Content::query()->lockForUpdate()->findOrFail($content->id);
            $this->owns($locked);
            abort_unless(in_array($locked->status, [ContentStatus::OnProgress, ContentStatus::Revision]), 403);
            $locked->production_result_url = $request->validated('production_result_url');
            $locked->save();
            $this->log($request, 'updated_production', $locked);
            $this->sendForReview($request, $locked, $request->validated('comment'));
        });

        return redirect()->route('my-tasks.show', $content)
            ->with('success', 'Konten berhasil dikirim ke review.');
    }

    public function submitReview(Request $request, Content $content): RedirectResponse
    {
        $this->owns($content);

        $validated = $request->validate([
            'comment' => ['nullable', 'string', 'max:5000'],
        ], [
            'comment.string' => 'Komentar harus berupa teks.',
            'comment.max' => 'Komentar maksimal 5.000 karakter.',
        ]);

        DB::transaction(function () use ($request, $content, $validated): void {
            $locked = Content::query()->lockForUpdate()->findOrFail($content->id);
            $this->owns($locked);
            abort_unless(in_array($locked->status, [ContentStatus::OnProgress, ContentStatus::Revision]), 422,
                'Hanya konten dengan status On Progress atau Revision yang dapat dikirim ke review.');
            $this->sendForReview($request, $locked, $validated['comment'] ?? null);
        });

        return redirect()->route('my-tasks.show', $content)
            ->with('success', 'Konten berhasil dikirim ke review.');
    }

    private function sendForReview(Request $request, Content $content, ?string $comment = null): void
    {
        if (! $content->productionReady()) {
            throw ValidationException::withMessages([
                'production_result_url' => 'Masukkan Link Hasil Produksi Google Drive yang valid sebelum mengirim review.',
            ]);
        }

        $content->status = ContentStatus::ForReview;
        $content->production_uploaded = true;
        $content->save();
        $this->log($request, 'submitted_for_review', $content, $comment);
        $content->planner->notify(new ContentSubmittedForReview($content, $request->user()->name));

        // Broadcast ke planner
        WorkspaceUpdated::dispatch(
            [$content->planner_id],
            'review.submitted',
            $content->id,
            ['status' => $content->status->value]
        );
    }

    private function owns(Content $content): void
    {
        abort_unless($content->editor_id === auth()->id(), 403);
        abort_if($content->section === 'Marcom', 403, 'Konten Marcom tidak dapat diproses melalui produksi atau review Editor.');
    }

    private function log(Request $request, string $action, Content $content, ?string $comment = null): void
    {
        ActivityLog::create([
            'actor_id' => $request->user()->id,
            'action' => $action,
            'subject_type' => 'content',
            'subject_id' => $content->id,
            'properties' => ['content_code' => $content->content_code, 'production_result_url' => $content->production_result_url, 'production_location' => $content->production_location, 'comment' => $comment],
        ]);
    }
}
