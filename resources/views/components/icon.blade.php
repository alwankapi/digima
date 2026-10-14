@props(['name' => 'dashboard'])
<svg {{ $attributes }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
@switch($name)
@case('dashboard')<path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/>@break
@case('publish-calendar')<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18M8 15h2m4 0h2M8 18h2"/>@break
@case('users')<circle cx="9" cy="8" r="3"/><path d="M3 21v-2a6 6 0 0 1 12 0v2m2-16a3 3 0 0 1 0 6m4 10v-2a6 6 0 0 0-3-5"/>@break
@case('bell')<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/>@break
@case('asset-library')<path d="M3 7V5h6l2 2h10v13H3z"/>@break
@case('activity-history')<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>@break
@case('menu')<path d="M4 6h16M4 12h16M4 18h16"/>@break
@case('chevron')<path d="m6 9 6 6 6-6"/>@break
@case('lock')<rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3m-4 4v3"/>@break
@default<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M9 3v18M12 8h5m-5 4h5m-5 4h5"/>
@endswitch
</svg>