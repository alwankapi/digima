<a class="pc-event pc-status-{{ $content->status->value }}" href="{{ match(auth()->user()->role->value) {
    'content-planner' => route('content-planning.show', $content),
    'admin-social-media' => route('admin-social-media.show', $content),
    'task-force' => route('task-force.show', $content),
    default => route('publish-calendar.show', $content),
} }}" title="{{ $content->title }}">
<span class="pc-code">{{ $content->content_code }}</span>
<span class="pc-title">{{ $content->title }}</span>
<span class="pc-campus">{{ $content->campus?->code ?? '—' }}</span>
<x-status-badge :status="$content->status"/>
</a>
