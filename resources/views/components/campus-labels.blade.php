@props(['campuses', 'empty' => 'Belum diatur'])
<span {{ $attributes->class(['inline-flex flex-wrap items-center gap-3']) }}>
    @forelse ($campuses as $campus)
        <x-campus-label :campus="$campus" />
    @empty
        {{ $empty }}
    @endforelse
</span>
