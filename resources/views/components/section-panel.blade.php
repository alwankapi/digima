@props(['title', 'href' => null, 'linkLabel' => 'Lihat Semua →', 'count' => null, 'icon' => null])
<section {{ $attributes->class(['min-w-0 rounded-xl border border-slate-200 bg-white p-5 shadow-sm']) }}>
    <header class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h2 class="flex items-center gap-2 text-sm font-bold text-blue-950">
            @if ($icon)<span class="text-blue-600"><x-icon :name="$icon" class="h-5 w-5" /></span>@endif
            <span>{{ $title }}</span>
        </h2>
        @if ($count !== null)<span class="rounded-md bg-slate-100 px-2 py-1 text-[10px] font-bold text-slate-600 tabular-nums">{{ $count }} tugas</span>@endif
        @if ($href)<a href="{{ $href }}" aria-label="{{ $linkLabel }}: {{ $title }}" class="rounded-lg text-xs font-bold text-blue-600 hover:underline focus-visible:ring-2 focus-visible:ring-blue-600">{{ $linkLabel }}</a>@endif
    </header>
    {{ $slot }}
</section>
