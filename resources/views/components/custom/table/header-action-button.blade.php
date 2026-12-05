@props([
    'icon',
    'label',
    'tooltip' => null,
    'variant' => 'ghost', // primary, ghost, outline-primary, outline-secondary, outline-info, danger
    'wireClick' => null,
    'wireTarget' => null,
    'loadingLabel' => null,
    'href' => null,
    'iconOnly' => false,
    'iconClass' => '',
    'type' => 'button',
])

@php
    $label = ui_trans((string) $label);
    $tooltipText = ui_trans((string) ($tooltip ?: $label));
    $loadingLabel = $loadingLabel !== null ? ui_trans((string) $loadingLabel) : null;
    $target = $wireTarget ?: $wireClick;
    $variantClass = match ($variant) {
        'primary' => 'btn-primary shadow-sm',
        'outline-primary' => 'btn-outline-primary',
        'outline-secondary' => 'btn-outline-secondary',
        'outline-info' => 'btn-outline-info',
        'danger' => 'btn-danger shadow-sm',
        default => 'exec-action-btn-ghost',
    };
    $btnClasses = trim('btn exec-action-btn ' . $variantClass . ($iconOnly ? ' exec-action-btn-icon-only' : ''));
@endphp

@if ($href)
    <a href="{{ $href }}"
        {{ $attributes->merge(['class' => $btnClasses]) }}
        data-bs-toggle="tooltip"
        data-bs-placement="bottom"
        data-bs-title="{{ $tooltipText }}"
        title="{{ $tooltipText }}"
        aria-label="{{ $tooltipText }}">
        <em class="icon ni {{ $icon }} exec-action-icon {{ $iconClass }}"></em>
        @if (! $iconOnly)
            <span class="exec-action-label">{{ $label }}</span>
        @endif
    </a>
@else
    <button type="{{ $type }}"
        {{ $attributes->merge(['class' => $btnClasses]) }}
        data-bs-toggle="tooltip"
        data-bs-placement="bottom"
        title="{{ $tooltipText }}"
        aria-label="{{ $tooltipText }}"
        @if ($wireClick) wire:click.prevent="{{ $wireClick }}" @endif
        @if ($target) wire:loading.attr="disabled" wire:target="{{ $target }}" @endif>
        @if ($target)
            <span wire:loading.remove wire:target="{{ $target }}">
                <em class="icon ni {{ $icon }} exec-action-icon {{ $iconClass }}"></em>@if (! $iconOnly)<span class="exec-action-label ms-1">{{ $label }}</span>@endif
            </span>
            <span wire:loading wire:target="{{ $target }}" style="display: none;">
                <span class="spinner-border spinner-border-sm {{ $variant === 'primary' || $variant === 'danger' ? '' : 'text-primary' }}" role="status" aria-hidden="true"></span>@if (! $iconOnly && $loadingLabel)<span class="exec-action-label ms-1">{{ $loadingLabel }}</span>@endif
            </span>
        @else
            <em class="icon ni {{ $icon }} exec-action-icon {{ $iconClass }}"></em>
            @if (! $iconOnly)
                <span class="exec-action-label">{{ $label }}</span>
            @endif
        @endif
    </button>
@endif
