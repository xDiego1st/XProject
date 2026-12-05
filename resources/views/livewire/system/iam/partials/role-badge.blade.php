@props(['role'])

@php
    $level = $role->level ?? 10;
    $color = match (strtoupper((string) $role->name)) {
        'SUPER-ADMIN' => 'danger',
        'ADMIN', 'ADMINISTRATOR' => 'primary',
        'MANAGER' => 'info',
        default => 'secondary',
    };
    $icon = match (strtoupper((string) $role->name)) {
        'SUPER-ADMIN' => 'ni ni-shield-star',
        'ADMIN', 'ADMINISTRATOR' => 'ni ni-shield-check',
        'MANAGER' => 'ni ni-briefcase',
        default => 'ni ni-user',
    };
    $isSystem = (bool) ($role->is_system ?? false);
    $displayName = $role->name;
@endphp

<span class="badge badge-dim bg-{{ $color }} rounded-pill">
    <em class="icon {{ $icon }}"></em>
    <span>{{ $displayName }} (Lvl {{ $level }})</span>
    @if($isSystem)
        <em class="icon ni ni-shield-star ms-1 text-danger" title="System Role"></em>
    @endif
</span>
