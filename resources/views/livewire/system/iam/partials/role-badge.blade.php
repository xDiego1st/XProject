@props(['role'])

@php
    $meta = ($role->relationLoaded('metadata') || \Illuminate\Support\Facades\Schema::hasTable('iam_role_metadata')) ? $role->metadata : null;
    $level = $meta?->level ?? $role->level ?? 10;
    $color = $meta?->color ?? 'primary';
    $icon = $meta?->icon ?? 'ni ni-user';
    $isSystem = (bool) ($meta?->is_system ?? $role->is_system ?? false);
    $displayName = $meta?->display_name ?? $role->name;
@endphp

<span class="badge badge-dim bg-{{ $color }} rounded-pill">
    <em class="icon {{ $icon }}"></em>
    <span>{{ $displayName }} (Lvl {{ $level }})</span>
    @if($isSystem)
        <em class="icon ni ni-shield-star ms-1 text-danger" title="System Role"></em>
    @endif
</span>
