@props(['record', 'feedback' => false])
<article class="flex min-w-0 flex-wrap items-center justify-between gap-3 rounded-[9px] border border-slate-100 p-3">
    <div class="min-w-0 flex-1">
        <a href="{{ $record['url'] }}" aria-label="Detail tugas {{ $record['title'] }}" class="block truncate rounded font-bold text-blue-950 hover:text-blue-600 hover:underline focus-visible:ring-2 focus-visible:ring-blue-600">{{ $record['title'] }}</a>
        <div class="mt-2 flex flex-wrap items-center gap-1.5 text-[10px] text-slate-500">
            <span class="rounded-md border border-slate-200 px-[7px] py-1 font-bold"><x-campus-label :campus="$record['campus']" size="xs" /></span>
            <span class="rounded-md border border-slate-200 px-[7px] py-1 font-bold">{{ $record['source'] }}</span>
            <span class="rounded-md border px-[7px] py-1 font-bold {{ $record['badge'] }}">{{ $record['status'] }}</span>
            @if ($record['overdue'])<span class="rounded-md border border-red-200 bg-red-50 px-[7px] py-1 font-bold text-red-700">Overdue</span>@endif
            @if ($record['priority'])<span class="rounded-md border border-orange-200 bg-orange-50 px-[7px] py-1 font-bold text-orange-800">Priority</span>@endif
            <span>Deadline: {{ $record['deadline'] }}</span>
        </div>
        @if ($feedback)
            <p class="mt-2 line-clamp-2 text-xs text-slate-600">{{ $record['feedback'] }}</p>
            <p class="mt-1 text-[10px] text-slate-500">{{ $record['reviewer'] }} · {{ $record['feedbackDate'] }}</p>
        @endif
    </div>
    <a href="{{ $record['url'] }}" aria-label="{{ $feedback ? 'Lihat feedback' : 'Lihat detail' }}: {{ $record['title'] }}" class="shrink-0 rounded-lg border border-slate-200 px-3 py-2 text-[10px] font-bold text-slate-600 hover:bg-blue-50 focus-visible:ring-2 focus-visible:ring-blue-600">{{ $feedback ? 'Lihat Feedback' : 'Lihat Detail' }}</a>
</article>
