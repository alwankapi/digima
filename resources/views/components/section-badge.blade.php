@props(['section'])

@php
$colors = [
    'DIGIMA' => 'bg-blue-100 text-blue-700',
    'Task Force' => 'bg-purple-100 text-purple-700',
    'Marcom' => 'bg-green-100 text-green-700',
];
$color = $colors[$section] ?? 'bg-gray-100 text-gray-600';
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center justify-center rounded-full px-2.5 py-1 text-xs font-semibold whitespace-nowrap w-24 {$color}"]) }}>
    {{ $section ?? '—' }}
</span>
