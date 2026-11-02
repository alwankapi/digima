@props(['label', 'count', 'note', 'href', 'icon', 'tone' => 'bg-blue-50 text-blue-600'])
<a href="{{ $href }}" aria-label="{{ $label }}: {{ $count }} tugas" class="block min-w-0 rounded-xl border border-gray-200 bg-white p-4 shadow-sm focus-visible:ring-2 focus-visible:ring-blue-600">
    <span class="inline-flex rounded-lg p-2 {{ $tone }}"><x-icon :name="$icon" /></span>
    <p class="mt-3 text-xs font-semibold text-slate-500">{{ $label }}</p>
    <p class="mt-1 text-3xl font-bold text-slate-900 tabular-nums">{{ $count }}</p>
    <p class="mt-2 text-xs text-slate-500">{{ $note }}</p>
</a>
