@props(['activities', 'compact' => false])

@if ($compact)
    <ul role="list" aria-label="Aktivitas terkini" class="max-h-80 divide-y divide-gray-100 overflow-y-auto overscroll-contain">
        @forelse ($activities as $activity)
            @php
                $badgeConfig = match ($activity->action) {
                    'created' => ['label' => 'New', 'class' => 'bg-green-50 text-green-700'],
                    'updated' => ['label' => 'Updated', 'class' => 'bg-blue-50 text-blue-700'],
                    'deleted' => ['label' => 'Deleted', 'class' => 'bg-red-50 text-red-700'],
                    'approved_content' => ['label' => 'Approved', 'class' => 'bg-green-50 text-green-700'],
                    'requested_revision' => ['label' => 'Revision', 'class' => 'bg-amber-50 text-amber-700'],
                    'submitted_for_review' => ['label' => 'Review', 'class' => 'bg-purple-50 text-purple-700'],
                    'uploaded' => ['label' => 'Uploaded', 'class' => 'bg-indigo-50 text-indigo-700'],
                    default => ['label' => ucfirst($activity->action), 'class' => 'bg-gray-100 text-gray-700'],
                };
            @endphp
            <li class="flex gap-3 px-4 py-3 transition-colors hover:bg-slate-50/70">
                <span aria-hidden="true" class="flex size-8 shrink-0 items-center justify-center rounded-full bg-blue-50 text-[11px] font-bold text-blue-700">
                    {{ $activity->actor->initials() }}
                </span>
                <div class="flex min-w-0 flex-1 flex-col gap-1.5">
                    <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
                        <span class="inline-flex rounded-md px-1.5 py-0.5 text-[10px] font-semibold {{ $badgeConfig['class'] }}">{{ $badgeConfig['label'] }}</span>
                        <time datetime="{{ $activity->created_at->toIso8601String() }}" title="{{ $activity->created_at->translatedFormat('d F Y, H:i') }}" class="text-[11px] text-slate-500">{{ $activity->created_at->diffForHumans() }}</time>
                    </div>
                    <p class="break-words text-xs leading-relaxed text-slate-600">
                        <span class="font-semibold text-slate-900">{{ $activity->actor->name }}</span>
                        {{ $activity->properties['description'] ?? str_replace('_', ' ', $activity->action) }}
                    </p>
                    @if (isset($activity->properties['content_code']))
                        <p class="break-words font-mono text-[11px] text-slate-500">{{ $activity->properties['content_code'] }}</p>
                    @endif
                </div>
            </li>
        @empty
            <li class="px-4 py-6 text-center text-xs text-slate-500">Belum ada aktivitas terkini.</li>
        @endforelse
    </ul>
@else
<div class="bg-white rounded-xl border border-gray-200 shadow-sm">
    <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200">
        <h3 class="text-lg font-semibold text-gray-900">Activities</h3>
        <button type="button" class="text-gray-400 hover:text-gray-600 transition">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v.01M12 12v.01M12 19v.01M12 6a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2z"/>
            </svg>
        </button>
    </div>
    
    <div class="divide-y divide-gray-100">
        @forelse($activities as $activity)
        <div class="px-6 py-4 hover:bg-gray-50 transition-colors">
            <div class="flex gap-4">
                <div class="flex-shrink-0">
                    <div class="w-12 h-12 rounded-full bg-gradient-to-br from-blue-500 to-purple-600 flex items-center justify-center text-white font-semibold text-sm">
                        {{ $activity->actor->initials() }}
                    </div>
                </div>
                
                <div class="flex-1 min-w-0">
                    <div class="flex items-start gap-2 mb-1">
                        @php
                            $badgeConfig = match($activity->action) {
                                'created' => ['label' => 'New', 'class' => 'bg-green-100 text-green-700'],
                                'updated' => ['label' => 'Updated', 'class' => 'bg-blue-100 text-blue-700'],
                                'deleted' => ['label' => 'Deleted', 'class' => 'bg-red-100 text-red-700'],
                                'approved_content' => ['label' => 'Approved', 'class' => 'bg-green-100 text-green-700'],
                                'requested_revision' => ['label' => 'Revision', 'class' => 'bg-yellow-100 text-yellow-700'],
                                'submitted_for_review' => ['label' => 'Review', 'class' => 'bg-purple-100 text-purple-700'],
                                'uploaded' => ['label' => 'Uploaded', 'class' => 'bg-indigo-100 text-indigo-700'],
                                default => ['label' => ucfirst($activity->action), 'class' => 'bg-gray-100 text-gray-700'],
                            };
                        @endphp
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-medium {{ $badgeConfig['class'] }}">
                            <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                            </svg>
                            {{ $badgeConfig['label'] }}
                        </span>
                    </div>
                    
                    <p class="text-sm">
                        <span class="font-semibold text-gray-900">{{ $activity->actor->name }}</span>
                        <span class="text-gray-600">
                            {{ $activity->properties['description'] ?? str_replace('_', ' ', $activity->action) }}
                        </span>
                    </p>
                    
                    @if(isset($activity->properties['content_code']))
                    <p class="text-sm text-gray-500 mt-0.5">
                        {{ $activity->properties['content_code'] }}
                    </p>
                    @endif
                    
                    <p class="text-xs text-gray-400 mt-1">
                        {{ $activity->created_at->diffForHumans() }}
                    </p>
                </div>
            </div>
        </div>
        @empty
        <div class="px-6 py-8 text-center text-gray-500">
            <svg class="w-12 h-12 mx-auto mb-3 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
            </svg>
            <p class="text-sm">No recent activities</p>
        </div>
        @endforelse
    </div>
</div>
@endif
