<a class="block min-w-0 overflow-hidden p-2 rounded-md border-l-4 hover:shadow-sm transition-all text-decoration-none {{ match ($content->status->value) {
    'to-do' => 'border-slate-400 bg-slate-50 hover:bg-slate-100',
    'filmed' => 'border-violet-500 bg-violet-50 hover:bg-violet-100',
    'canceled' => 'border-rose-500 bg-rose-50 hover:bg-rose-100',
    'on-progress' => 'border-blue-500 bg-blue-50 hover:bg-blue-100',
    'for-review' => 'border-yellow-500 bg-yellow-50 hover:bg-yellow-100',
    'revision' => 'border-orange-500 bg-orange-50 hover:bg-orange-100',
    'approved' => 'border-emerald-500 bg-emerald-50 hover:bg-emerald-100',
    'done' => 'border-cyan-500 bg-cyan-50 hover:bg-cyan-100',
    'scheduled' => 'border-fuchsia-500 bg-fuchsia-50 hover:bg-fuchsia-100',
    'uploaded' => 'border-lime-500 bg-lime-50 hover:bg-lime-100',
    default => 'border-gray-400 bg-gray-50 hover:bg-gray-100',
} }}"
    href="{{ match (auth()->user()->role->value) {
        'content-planner' => route('content-planning.show', $content),
        'admin-social-media' => route('admin-social-media.show', $content),
        'task-force' => route('task-force.show', $content),
        default => route('publish-calendar.show', $content),
    } }}"
    title="{{ $content->title }}">
    <span class="text-xs font-semibold text-slate-900 block mb-1 truncate">{{ $content->title }}</span>
    <x-content-origin :content="$content" />
    <div class="flex flex-wrap items-center justify-between gap-x-2 gap-y-1">
        <span class="shrink-0 whitespace-nowrap text-xs text-slate-600"><x-campus-label :campus="$content->campus" size="xs" /></span>
        <x-status-badge :status="$content->status" class="shrink-0 gap-1 px-1.5 py-0.5 text-[10px] leading-tight [&_svg]:size-3" />
    </div>
</a>
