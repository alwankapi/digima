@props(['campuses', 'name' => 'campus', 'selected' => null, 'required' => false])
<div class="relative" data-campus-dropdown>
    <input type="hidden" name="{{ $name }}" value="{{ old($name, $selected) }}" {{ $required ? 'required' : '' }}>
    <button type="button" data-dropdown-trigger
        class="w-full min-h-11 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 bg-white text-left flex items-center justify-between gap-2">
        <span data-dropdown-display class="flex items-center gap-2 min-w-0 truncate">
            @php
                $selectedCampus = $campuses->firstWhere('id', old($name, $selected));
            @endphp
            @if ($selectedCampus)
                <x-campus-label :campus="$selectedCampus" size="sm" />
            @else
                <span class="text-slate-500">Pilih kampus</span>
            @endif
        </span>
        <svg class="size-4 shrink-0 text-slate-400 transition-transform" data-dropdown-arrow viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
        </svg>
    </button>
    <div data-dropdown-menu hidden
        class="absolute z-50 w-full mt-1 bg-white border border-gray-300 rounded-lg shadow-lg max-h-60 overflow-auto">
        <button type="button" data-campus-option data-value=""
            class="w-full min-h-11 px-4 py-2 text-left hover:bg-gray-50 focus:bg-gray-50 focus:outline-none text-slate-500">
            Pilih kampus
        </button>
        @foreach ($campuses as $campus)
            <button type="button" data-campus-option data-value="{{ $campus->id }}"
                class="w-full min-h-11 px-4 py-2 text-left hover:bg-gray-50 focus:bg-gray-50 focus:outline-none flex items-center gap-2 {{ old($name, $selected) == $campus->id ? 'bg-blue-50' : '' }}">
                <x-campus-label :campus="$campus" size="sm" />
            </button>
        @endforeach
    </div>
</div>
