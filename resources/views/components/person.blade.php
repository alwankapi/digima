@props(['user', 'fallback' => 'Belum ditugaskan'])
<span {{ $attributes->class(['person-chip']) }}>
    <span class="person-avatar" aria-hidden="true">@if($user){{ $user->initials() }}@else<x-icon name="users"/>@endif</span>
    <span>{{ $user?->name ?? $fallback }}</span>
</span>