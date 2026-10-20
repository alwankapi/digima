@props(['role' => null])
<span {{ $attributes->class(['badge', 'role-badge', 'role-'.($role?->value ?? 'unknown')]) }}>{{ $role?->label() ?? 'Role tidak tersedia' }}</span>
