@if ($paginator->hasPages())
    @php
        $current = $paginator->currentPage();
        $last = $paginator->lastPage();
        $windowStart = max(1, $current - 1);
        $windowEnd = min($last, $windowStart + 2);

        if ($windowEnd - $windowStart < 2) {
            $windowStart = max(1, $windowEnd - 2);
        }

        $showFirst = $windowStart > 1;
        $showLast = $windowEnd < $last;
    @endphp

    <nav class="flex flex-wrap items-center justify-between gap-3" role="navigation" aria-label="Pagination navigasi konten">
        <p class="text-sm text-slate-600">
            Menampilkan <span class="font-semibold text-slate-800">{{ $paginator->firstItem() }}</span>
            sampai <span class="font-semibold text-slate-800">{{ $paginator->lastItem() }}</span>
            dari <span class="font-semibold text-slate-800">{{ $paginator->total() }}</span> konten
        </p>

        <div class="inline-flex items-center gap-1">
            @if ($paginator->onFirstPage())
                <span aria-disabled="true" class="inline-flex size-9 items-center justify-center rounded-lg border border-gray-200 text-slate-300">‹</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya" class="inline-flex size-9 items-center justify-center rounded-lg border border-gray-200 bg-white text-slate-600 hover:border-blue-300 hover:bg-blue-50">‹</a>
            @endif

            @if ($showFirst)
                <a href="{{ $paginator->url(1) }}" aria-label="Ke halaman 1" class="inline-flex size-9 items-center justify-center rounded-lg border border-gray-200 bg-white text-sm font-semibold text-slate-600 hover:border-blue-300 hover:bg-blue-50">1</a>
                @if ($windowStart > 2)
                    <span aria-hidden="true" class="inline-flex size-9 items-center justify-center text-sm font-semibold text-slate-400">…</span>
                @endif
            @endif

            @for ($page = $windowStart; $page <= $windowEnd; $page++)
                @if ($page === $current)
                    <span aria-current="page" class="inline-flex size-9 items-center justify-center rounded-lg bg-blue-600 text-sm font-semibold text-white">{{ $page }}</span>
                @else
                    <a href="{{ $paginator->url($page) }}" aria-label="Ke halaman {{ $page }}" class="inline-flex size-9 items-center justify-center rounded-lg border border-gray-200 bg-white text-sm font-semibold text-slate-600 hover:border-blue-300 hover:bg-blue-50">{{ $page }}</a>
                @endif
            @endfor

            @if ($showLast)
                @if ($windowEnd < $last - 1)
                    <span aria-hidden="true" class="inline-flex size-9 items-center justify-center text-sm font-semibold text-slate-400">…</span>
                @endif
                <a href="{{ $paginator->url($last) }}" aria-label="Ke halaman {{ $last }}" class="inline-flex size-9 items-center justify-center rounded-lg border border-gray-200 bg-white text-sm font-semibold text-slate-600 hover:border-blue-300 hover:bg-blue-50">{{ $last }}</a>
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya" class="inline-flex size-9 items-center justify-center rounded-lg border border-gray-200 bg-white text-slate-600 hover:border-blue-300 hover:bg-blue-50">›</a>
            @else
                <span aria-disabled="true" class="inline-flex size-9 items-center justify-center rounded-lg border border-gray-200 text-slate-300">›</span>
            @endif
        </div>
    </nav>
@endif
