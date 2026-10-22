<a class="block p-2 rounded-md border-l-4 hover:shadow-sm transition-all text-decoration-none {{ match ($content->status->value) {
    'draft' => 'border-gray-400 bg-gray-50 hover:bg-gray-100',
    'on-progress' => 'border-blue-500 bg-blue-50 hover:bg-blue-100',
    'for-review' => 'border-yellow-500 bg-yellow-50 hover:bg-yellow-100',
    'revision' => 'border-orange-500 bg-orange-50 hover:bg-orange-100',
    'approved' => 'border-green-500 bg-green-50 hover:bg-green-100',
    'done' => 'border-teal-500 bg-teal-50 hover:bg-teal-100',
    'scheduled' => 'border-purple-500 bg-purple-50 hover:bg-purple-100',
    'uploaded' => 'border-indigo-500 bg-indigo-50 hover:bg-indigo-100',
    default => 'border-gray-400 bg-gray-50 hover:bg-gray-100',
} }}"
    href="{{ match (auth()->user()->role->value) {
        'content-planner' => route('content-planning.show', $content),
        'admin-social-media' => route('admin-social-media.show', $content),
        'task-force' => route('task-force.show', $content),
        default => route('publish-calendar.show', $content),
    } }}"
    title="{{ $content->title }}">
    <span class="text-xs font-mono text-slate-500 block mb-0.5">{{ $content->content_code }}</span>
    <span class="text-xs font-semibold text-slate-900 block mb-1 line-clamp-1">{{ $content->title }}</span>
    <div class="flex items-center justify-between gap-1">
        <span class="text-xs text-slate-600 truncate"><x-campus-label :campus="$content->campus" size="xs" /></span>
        <x-status-badge :status="$content->status" />
    </div>
</a>
