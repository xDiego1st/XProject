@props([
    'closeModalId' => null,
    'cancelText' => 'Batal',
    'submitText' => null,
    'submitAction' => null,
    'submitTarget' => null,
    'submitIcon' => null,
    'submitVariant' => 'primary', // primary, success, danger, warning, info
    'processingText' => 'Memproses...',
    'showCancel' => true,
])

@php
    $target = $submitTarget ?? $submitAction;
@endphp

<div {{ $attributes->merge(['class' => 'modal-footer app-modal-footer-surface border-top px-4 py-3 d-flex align-items-center justify-content-end gap-2 flex-wrap']) }}
     style="flex-shrink: 0;">
    {{ $slot }}

    @if ($showCancel)
        <button
            type="button"
            class="btn btn-outline-secondary app-modal-cancel-btn rounded-3 px-3 py-2 fw-semibold"
            @if ($closeModalId)
                @click="$dispatch('close-modal', '{{ $closeModalId }}')"
            @else
                @click="safeCloseModal($data, $dispatch)"
            @endif
        >
            <em class="icon ni ni-cross me-1"></em>
            <span>{{ $cancelText }}</span>
        </button>
    @endif

    @if ($submitText)
        <button
            type="{{ $submitAction ? 'button' : 'submit' }}"
            @if ($submitAction) wire:click="{{ $submitAction }}" @endif
            @if ($target)
                wire:loading.attr="disabled"
                wire:target="{{ $target }}"
            @endif
            class="btn btn-{{ $submitVariant }} rounded-3 px-4 py-2 fw-semibold shadow-sm"
        >
            @if ($target)
                <span wire:loading.remove wire:target="{{ $target }}">
                    @if ($submitIcon)
                        <em class="icon ni ni-{{ $submitIcon }} me-1.5"></em>
                    @endif
                    <span>{{ $submitText }}</span>
                </span>
                <span wire:loading wire:target="{{ $target }}" style="display: none;">
                    <span class="spinner-border spinner-border-sm me-1.5" role="status" aria-hidden="true"></span>
                    <span>{{ $processingText }}</span>
                </span>
            @else
                @if ($submitIcon)
                    <em class="icon ni ni-{{ $submitIcon }} me-1.5"></em>
                @endif
                <span>{{ $submitText }}</span>
            @endif
        </button>
    @endif
</div>

