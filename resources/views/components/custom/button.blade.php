@props([
    'variant' => 'white', // 'white', 'primary', 'secondary', 'light', 'success', 'danger', 'warning', 'info', 'outline-primary', 'outline-light'
    'size' => 'sm',       // 'xs', 'sm', 'md', 'lg'
    'pill' => true,
    'icon' => null,       // e.g. 'ni-layers' or 'ni ni-layers'
    'iconColor' => null,  // e.g. 'text-info', 'text-primary'
    'dropdown' => false,  // adds dropdown-toggle and data-bs-toggle="dropdown"
    'loading' => null,    // Livewire target method for automatic loading spinner
    'type' => 'button',
])

@php
    $variantClasses = [
        'white' => 'btn-white custom-btn-surface-white border shadow-sm',
        'primary' => 'btn-primary text-white shadow-sm',
        'secondary' => 'btn-secondary text-white shadow-sm',
        'light' => 'btn-light custom-btn-surface-light border shadow-xs',
        'success' => 'btn-success text-white shadow-sm',
        'danger' => 'btn-danger text-white shadow-sm',
        'warning' => 'btn-warning text-dark shadow-sm',
        'info' => 'btn-info text-white shadow-sm',
        'outline-primary' => 'btn-outline-primary custom-btn-surface-outline-primary shadow-xs',
        'outline-light' => 'btn-outline-light custom-btn-surface-outline-light border shadow-xs',
    ];

    $sizeClasses = [
        'xs' => 'btn-xs px-2.5 py-1 fs-12px',
        'sm' => 'btn-sm px-3 py-2 fs-13px',
        'md' => 'px-3.5 py-2 fs-14px',
        'lg' => 'btn-lg px-4 py-2.5 fs-15px',
    ];

    $classes = [
        'btn',
        $variantClasses[$variant] ?? $variantClasses['white'],
        $sizeClasses[$size] ?? $sizeClasses['sm'],
        $pill ? 'rounded-pill' : 'rounded-8',
        'fw-semibold',
        'd-inline-flex',
        'align-items-center',
        'gap-1.5',
    ];

    if ($dropdown) {
        $classes[] = 'dropdown-toggle';
    }

    $finalClass = implode(' ', array_filter($classes));

    if ($icon && !str_starts_with($icon, 'ni ')) {
        $icon = 'ni ' . $icon;
    }
@endphp

<button
    type="{{ $type }}"
    {{ $attributes->merge(['class' => $finalClass]) }}
    @if($dropdown) data-bs-toggle="dropdown" aria-expanded="false" @endif
    @if($loading) wire:loading.attr="disabled" wire:target="{{ $loading }}" @endif
>
    @if($loading)
        <span wire:loading wire:target="{{ $loading }}" style="display: none;" class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
    @endif

    @if($icon)
        <em class="icon {{ $icon }} {{ $iconColor ?? '' }}" @if($loading) wire:loading.remove wire:target="{{ $loading }}" @endif></em>
    @endif

    <span>{{ $slot }}</span>
</button>

