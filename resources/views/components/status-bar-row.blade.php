@props(['row'])
<a href="{{ $row['url'] }}" aria-label="{{ $row['label'] }}: {{ $row['count'] }} tugas" class="flex items-center gap-3 rounded-lg py-2 text-xs hover:bg-slate-50 focus-visible:ring-2 focus-visible:ring-blue-600">
    <span class="w-24 shrink-0 truncate text-slate-600">{{ $row['label'] }}</span>
    <span aria-hidden="true" class="flex h-2.5 min-w-0 flex-1 overflow-hidden rounded-full bg-slate-100">
        @for ($unit = 0; $unit < 40; $unit++)<span class="h-full flex-1 {{ $unit < $row['units'] ? $row['color'] : '' }}"></span>@endfor
    </span>
    <strong class="w-7 text-right text-blue-950 tabular-nums">{{ $row['count'] }}</strong>
</a>
