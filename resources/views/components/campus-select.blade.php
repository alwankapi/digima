@props(['campuses'])
<div class="min-w-0 space-y-2" data-campus-select>
    {{ $slot }}
    <div class="flex flex-wrap items-center gap-2 text-xs text-slate-600" data-campus-preview aria-live="polite">
        @foreach ($campuses as $campus)
            <x-campus-label :campus="$campus" size="xs" data-campus-id="{{ $campus->id }}" />
        @endforeach
    </div>
</div>
