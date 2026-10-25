@props(['content'])
@if ($content->planner?->affiliation === 'Rankpillar')
    <span {{ $attributes->class(['priority-badge rankpillar-badge']) }} title="Konten dibuat oleh Rankpillar">rankpillar</span>
@endif
