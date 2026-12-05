@props([
    'icon',
    'label',
    'tooltip' => null,
    'wireClick' => null,
    'wireTarget' => null,
    'loadingLabel' => null,
    'href' => null,
    'iconClass' => 'text-primary',
    'danger' => false,
])

@php
    $label = ui_trans((string) $label);
    $tooltip = $tooltip !== null ? ui_trans((string) $tooltip) : null;
    $loadingLabel = $loadingLabel !== null ? ui_trans((string) $loadingLabel) : __('common.actions.processing');
    $target = $wireTarget ?: $wireClick;
    $itemClass = 'dropdown-item exec-more-item' . ($danger ? ' text-danger' : '');
@endphp

<li>
    @if ($href)
        <a href="{{ $href }}"
            {{ $attributes->merge(['class' => $itemClass]) }}
            @if ($tooltip) data-bs-toggle="tooltip" data-bs-placement="left" data-bs-title="{{ $tooltip }}" title="{{ $tooltip }}" @endif>
            <em class="icon ni {{ $icon }} exec-more-item-icon {{ $danger ? 'text-danger' : $iconClass }}"></em>
            <span>{{ $label }}</span>
        </a>
    @else
        <button type="button"
            {{ $attributes->merge(['class' => $itemClass]) }}
            @if ($tooltip) data-bs-toggle="tooltip" data-bs-placement="left" data-bs-title="{{ $tooltip }}" title="{{ $tooltip }}" @endif
            @if ($wireClick) wire:click.prevent="{{ $wireClick }}" @endif
            @if ($target) wire:loading.attr="disabled" wire:target="{{ $target }}" @endif>
            @if ($target)
                <span wire:loading.remove wire:target="{{ $target }}">
                    <em class="icon ni {{ $icon }} exec-more-item-icon {{ $danger ? 'text-danger' : $iconClass }} me-1"></em><span>{{ $label }}</span>
                </span>
                <span wire:loading wire:target="{{ $target }}" style="display: none;">
                    <span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span><span>{{ $loadingLabel ?: 'Memproses...' }}</span>
                </span>
            @else
                <em class="icon ni {{ $icon }} exec-more-item-icon {{ $danger ? 'text-danger' : $iconClass }}"></em>
                <span>{{ $label }}</span>
            @endif
        </button>
    @endif
</li>
