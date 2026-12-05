@props(['permission'])

@php
    $group = \Illuminate\Support\Facades\Schema::hasTable('iam_permission_group_items')
        ? $permission->groupItems->first()?->group
        : $permission->group;
    $color = $group ? $group->color : 'secondary';
    $icon = $group ? $group->icon : 'ni ni-lock-alt';
@endphp

<span class="badge badge-dim bg-{{ $color }} mb-1" title="{{ $permission->name }}">
    <em class="icon {{ $icon }}"></em>
    {{ Str::headline(str_replace(['_', '-'], ' ', $permission->name)) }}
</span>
