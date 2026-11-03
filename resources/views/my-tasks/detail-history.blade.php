<h3 class="mb-5 text-sm font-bold text-blue-950">Activity History</h3>
@forelse ($activities as $activity)
    <article class="relative ml-2 border-l border-gray-200 pb-5 pl-6 last:border-transparent last:pb-0">
        <span class="absolute -left-1.5 top-1 h-3 w-3 rounded-full border-2 border-white bg-blue-600"></span>
        <div class="rounded-lg border border-gray-200 p-4">
            <h4 class="text-sm font-semibold text-slate-900">{{ str_replace('_', ' ', ucfirst($activity->action)) }}</h4>
            <p class="mt-2 text-sm text-slate-600">{{ $activity->actor?->name ?? 'Pengguna tidak tersedia' }}</p>
            @if ($activity->properties['comment'] ?? null)
                <p class="mt-2 whitespace-pre-wrap break-words text-sm text-slate-600">{{ $activity->properties['comment'] }}</p>
            @endif
            <time class="mt-2 block text-xs text-slate-500" datetime="{{ $activity->created_at->toIso8601String() }}">{{ $activity->created_at->translatedFormat('d F Y H:i') }}</time>
        </div>
    </article>
@empty
    <p class="rounded-lg border border-dashed border-gray-300 bg-gray-50 p-8 text-center text-sm text-slate-500">Belum ada aktivitas konten.</p>
@endforelse
