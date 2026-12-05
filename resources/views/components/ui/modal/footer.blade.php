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

<div {{ $attributes->merge(['class' => 'modal-footer border-top px-4 py-3 bg-light-subtle d-flex align-items-center justify-content-end gap-2 flex-wrap']) }}
     style="background: #f8fafc; border-top: 1px solid #e2e8f0; flex-shrink: 0;">
    {{ $slot }}

    @if ($showCancel)
        <button
            type="button"
            class="btn btn-light border rounded-3 px-3 py-2 fw-semibold text-secondary"
            @if ($closeModalId)
                @click="$dispatch('close-modal', '{{ $closeModalId }}')"
            @else
                @click="typeof closeModal === 'function' ? closeModal() : $dispatch('close-modal')"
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
                <span wire:loading wire:target="{{ $target }}">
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

