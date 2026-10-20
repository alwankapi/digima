@props(['content'])
@if($content->status === \App\ContentStatus::ToDo && $content->is_priority)
<span {{ $attributes->class(['priority-badge']) }} title="Prioritaskan konten ini untuk syuting" aria-label="Prioritas syuting"><x-icon name="priority"/><span>Prioritas</span></span>
@endif