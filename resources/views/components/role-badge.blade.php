@props(['role'])

@php
    $color = 'primary';
    if ($role->relationLoaded('metadata') && $role->metadata) {
        $color = $role->metadata->color ?? 'primary';
    }
@endphp

<span class="badge badge-dim bg-{{ $color }}">{{ Str::headline($role->name) }}</span>
