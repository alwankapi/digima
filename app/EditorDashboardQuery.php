<?php

namespace App;

use App\Models\Content;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

class EditorDashboardQuery
{
    public function base(User $user): Builder
    {
        return Content::query()->where('editor_id', $user->id);
    }

    public function actionable(Builder $query): Builder
    {
        return $query->whereNotIn('status', [ContentStatus::Approved, ContentStatus::Done, ContentStatus::Scheduled, ContentStatus::Uploaded, ContentStatus::Canceled]);
    }

    /** @return array<string, mixed> */
    public function get(User $user, array $filters = []): array
    {
        $today = CarbonImmutable::today('Asia/Jakarta');
        $contents = DashboardFilters::apply($this->base($user), $filters)
            ->with(['campus', 'reviewHistory' => fn ($query) => $query->where('action', 'requested_revision')->with('actor')])->get();
        $records = $contents->map(function (Content $content) use ($today): array {
            $deadline = $content->production_deadline?->toDateString();
            $active = ! in_array($content->status, [ContentStatus::Approved, ContentStatus::Done, ContentStatus::Scheduled, ContentStatus::Uploaded, ContentStatus::Canceled], true);
            $overdue = $active && $deadline !== null && $deadline < $today->toDateString();
            $soon = $active && $deadline !== null && $deadline >= $today->toDateString() && $deadline <= $today->addDays(7)->toDateString();
            $feedback = $content->reviewHistory->sortByDesc(fn ($log) => [$log->created_at->timestamp, $log->id])->first();

            return [
                'id' => $content->id, 'title' => $content->title, 'campus' => $content->campus,
                'createdAt' => $content->created_at?->timestamp ?? 0,
                'source' => $content->section ?? 'Tidak ditentukan', 'status' => $content->editorStatus()->label(), 'statusKey' => $content->editorStatus()->value,
                'badge' => $this->colors($content->editorStatus())[1], 'priority' => $content->is_priority,
                'deadlineKey' => $deadline, 'deadline' => $content->production_deadline?->locale('id')->translatedFormat('d M Y') ?? 'Belum ditentukan',
                'overdue' => $overdue, 'soon' => $soon, 'rank' => $overdue ? 0 : ($soon ? 1 : 2),
                'url' => route('my-tasks.show', $content),
                'feedback' => $feedback?->properties['comment'] ?? $content->revision_notes ?? 'Belum ada catatan feedback.',
                'reviewer' => $feedback?->actor?->name ?? 'Pemberi feedback tidak tercatat',
                'feedbackDate' => $feedback?->created_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y') ?? 'Tanggal tidak tercatat',
                'feedbackTime' => $feedback?->created_at->timestamp ?? 0,
            ];
        });
        $overdue = $records->where('overdue', true)->sortBy('deadlineKey')->values();
        $soon = $records->where('soon', true)->sortBy('deadlineKey')->values();
        $counts = $records->countBy('statusKey');
        $editorStatuses = collect([ContentStatus::OnProgress, ContentStatus::ForReview, ContentStatus::Revision, ContentStatus::Approved, ContentStatus::Canceled]);
        $distributionCounts = $counts->only($editorStatuses->map(fn (ContentStatus $status): string => $status->value)->all());
        $statuses = $editorStatuses->filter(fn (ContentStatus $status): bool => ($distributionCounts[$status->value] ?? 0) > 0)->map(fn (ContentStatus $status): array => [
            'label' => $status->label(), 'count' => $distributionCounts[$status->value], 'color' => $this->colors($status)[0],
            'units' => (int) round($distributionCounts[$status->value] / max(1, $distributionCounts->max()) * 40),
            'url' => route('my-tasks.index', ['status' => $status->value]),
        ])->values();
        $deadlines = $overdue->concat($soon)->groupBy('deadlineKey')->sortKeys();
        $max = max(1, $deadlines->map->count()->max() ?? 0);
        $trend = $deadlines->map(fn ($items, $date) => [
            'label' => CarbonImmutable::parse($date)->locale('id')->translatedFormat('d M'),
            'count' => $items->count(), 'units' => (int) round($items->count() / $max * 40),
            'color' => $items->first()['overdue'] ? 'bg-red-300' : 'bg-blue-300',
            'url' => route('my-tasks.index', ['deadline' => $date, 'scope' => 'actionable']),
        ])->values();

        return compact('statuses', 'trend', 'overdue', 'soon') + [
            'total' => $records->count(), 'counts' => $counts,
            'updatedDate' => $today->locale('id')->translatedFormat('d F Y'),
            'revisions' => $records->where('statusKey', 'revision')->sortByDesc('feedbackTime')->values(),
            'summary' => $records->where('statusKey', '!=', 'canceled')->sortByDesc(fn ($record) => [$record['createdAt'], $record['id']])->take(4)->values(),
        ];
    }

    /** @return array{string, string} */
    private function colors(ContentStatus $status): array
    {
        return match ($status) {
            ContentStatus::ToDo => ['bg-slate-400', 'border-slate-300 bg-slate-100 text-slate-600'],
            ContentStatus::Filmed => ['bg-violet-400', 'border-violet-200 bg-violet-100 text-violet-700'],
            ContentStatus::OnProgress => ['bg-blue-500', 'border-blue-200 bg-blue-100 text-blue-700'],
            ContentStatus::ForReview => ['bg-amber-400', 'border-amber-200 bg-amber-100 text-amber-800'],
            ContentStatus::Revision => ['bg-orange-500', 'border-orange-200 bg-orange-100 text-orange-800'],
            ContentStatus::Approved => ['bg-emerald-500', 'border-emerald-200 bg-emerald-100 text-emerald-800'],
            ContentStatus::Done => ['bg-cyan-500', 'border-cyan-200 bg-cyan-100 text-cyan-800'],
            ContentStatus::Scheduled => ['bg-fuchsia-500', 'border-fuchsia-200 bg-fuchsia-100 text-fuchsia-800'],
            ContentStatus::Uploaded => ['bg-lime-500', 'border-lime-200 bg-lime-100 text-lime-800'],
            ContentStatus::Canceled => ['bg-rose-500', 'border-rose-200 bg-rose-100 text-rose-800'],
        };
    }
}
