@props(['name' => 'dashboard'])
<svg {{ $attributes }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
@switch($name)
@case('dashboard')<path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/>@break
@case('publish-calendar')<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18M8 15h2m4 0h2M8 18h2"/>@break
@case('users')<circle cx="9" cy="8" r="3"/><path d="M3 21v-2a6 6 0 0 1 12 0v2m2-16a3 3 0 0 1 0 6m4 10v-2a6 6 0 0 0-3-5"/>@break
@case('alarm')<circle cx="12" cy="13" r="8"/><path d="M12 9v4l3 2M5 3 2 6M19 3l3 3M6 20l-2 2m14-2 2 2"/>@break
@case('user-plus')<circle cx="9" cy="7" r="4"/><path d="M2 21v-2a7 7 0 0 1 14 0v2M19 7v6m-3-3h6"/>@break
@case('refresh')<path d="M20 7v5h-5M4 17v-5h5M5 8a8 8 0 0 1 13-3l2 3M4 16l2 3a8 8 0 0 0 13-3"/>@break
@case('check')<path d="m5 12 4 4L19 6"/>@break
@case('close')<path d="m6 6 12 12M6 18 18 6"/>@break
@case('bell-off')<path d="m3 3 18 18M9 4a6 6 0 0 1 9 5c0 2 .3 3.5 1 5M6 6a6 6 0 0 0 0 3c0 5-3 6-3 8h14M10 21h4"/>@break
@case('volume')<path d="m11 5-6 4H2v6h3l6 4zM15 8a6 6 0 0 1 0 8M18 5a10 10 0 0 1 0 14"/>@break
@case('volume-off')<path d="m11 5-6 4H2v6h3l6 4zM16 9l6 6m0-6-6 6"/>@break
@case('bell')<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/>@break
@case('asset-library')<path d="M3 7V5h6l2 2h10v13H3z"/>@break
@case('activity-history')<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>@break
@case('menu')<path d="M4 6h16M4 12h16M4 18h16"/>@break
@case('chevron')<path d="m6 9 6 6 6-6"/>@break
@case('priority')<path d="m13 2-9 12h7l-1 8 10-13h-7z"/>@break
@case('camera')<rect x="3" y="6" width="13" height="14" rx="2"/><path d="m16 10 5-3v12l-5-3M7 3h5"/>@break
@case('progress')<path d="M20 12a8 8 0 1 1-8-8m4-1v5h5M12 8v4l3 2"/>@break
@case('review')<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12"/><circle cx="12" cy="12" r="3"/>@break
@case('revision')<path d="M3 10a9 9 0 1 1 2 8M3 4v6h6m3-3v5l3 2"/>@break
@case('approved')<path d="m12 3 8 3v6c0 5-8 9-8 9s-8-4-8-9V6zM8 12l3 3 5-6"/>@break
@case('done')<circle cx="12" cy="12" r="9"/><path d="m7 12 3 3 7-7"/>@break
@case('publication')<path d="M12 16V3m-5 5 5-5 5 5M4 14v6h16v-6"/>@break
@case('canceled')<circle cx="12" cy="12" r="9"/><path d="m9 9 6 6m0-6-6 6"/>@break
@case('content-planning')<rect x="4" y="4" width="16" height="17" rx="2"/><path d="M8 2v4m8-4v4M8 11h8m-8 4h5"/>@break
@case('my-tasks')<rect x="4" y="4" width="16" height="17" rx="2"/><path d="M9 3h6v4H9zM8 14l2 2 6-6"/>@break
@case('finished-content')<path d="M3 7h7l2 2h9v11H3zM8 14l3 3 5-5M3 7V4h7l2 3"/>@break
@case('master-data')<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v14c0 4 16 4 16 0V5M4 12c0 4 16 4 16 0"/>@break
@case('profile')<circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/>@break
@case('plus')<path d="M12 5v14M5 12h14"/>@break
@case('edit')<path d="m15 4 5 5M4 20l5-1L21 7l-5-5L4 14z"/>@break
@case('search')<circle cx="10" cy="10" r="6"/><path d="m15 15 6 6"/>@break
@case('back')<path d="m10 5-7 7 7 7M3 12h18"/>@break
@case('lock')<rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3m-4 4v3"/>@break
@case('overdue')<circle cx="12" cy="12" r="9"/><path d="M12 7v5m0 4h.01"/>@break
@case('deadline')<path d="M12 21a9 9 0 1 1 0-18 9 9 0 0 1 0 18z"/><path d="M12 7v5l3 3"/>@break
@case('feedback')<path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8v.5z"/><path d="M8 12h.01M12 12h.01M16 12h.01"/>@break
@case('status')<path d="M3 3h7l7 7v11H3z"/><path d="M10 3v7h7"/><path d="M7 13h5m-5 3h3"/>@break
@default<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M9 3v18M12 8h5m-5 4h5m-5 4h5"/>
@endswitch
</svg>