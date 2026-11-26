@props(['role' => null])
<span {{ $attributes->class([
    'badge role-badge inline-flex items-center sm:whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold',
    'role-'.($role?->value ?? 'unknown'),
    'bg-purple-100 text-purple-800' => $role === \App\UserRole::SuperAdmin,
    'bg-blue-100 text-blue-800' => $role === \App\UserRole::ContentPlanner,
    'bg-amber-100 text-amber-800' => $role === \App\UserRole::Editor,
    'bg-emerald-100 text-emerald-800' => $role === \App\UserRole::AdminSocialMedia,
    'bg-cyan-100 text-cyan-800' => $role === \App\UserRole::TaskForce,
    'bg-slate-100 text-slate-600' => $role === null,
]) }}>{{ $role?->label() ?? 'Role tidak tersedia' }}</span>
