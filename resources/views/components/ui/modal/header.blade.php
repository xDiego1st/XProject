@props([
    'title' => null,
    'description' => null,
    'icon' => null,
    'gradient' => false, // false, true, or 'blue', 'primary', 'dark'
    'showClose' => true,
    'closeModalId' => null,
])

@php
    $isGradient = $gradient === true || in_array($gradient, ['blue', 'primary', 'grad-primary']);
    $gradientStyle = $isGradient ? 'background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 50%, #0284c7 100%); color: #ffffff;' : '';
@endphp

<div {{ $attributes->merge(['class' => 'modal-header border-0 px-4 py-3.5 d-flex align-items-center justify-content-between ' . ($isGradient ? 'app-modal-header-gradient' : 'app-modal-header-surface')]) }}
     @if ($gradientStyle !== '') style="{{ $gradientStyle }}" @endif>
    <div class="d-flex align-items-center gap-3">
        @if ($icon)
            <div class="rounded-circle d-flex align-items-center justify-content-center shadow-sm flex-shrink-0 {{ $isGradient ? 'app-modal-header-icon-gradient' : 'app-modal-header-icon' }}"
                style="width: 44px; height: 44px; {{ $isGradient ? 'background: rgba(255, 255, 255, 0.2); backdrop-filter: blur(8px); color: #ffffff;' : '' }} font-size: 20px;">
                <em class="icon ni ni-{{ $icon }}"></em>
            </div>
        @elseif (isset($iconSlot))
            {{ $iconSlot }}
        @endif

        <div>
            @if ($title)
                <h5 class="modal-title fw-bold mb-0 fs-5 {{ $isGradient ? 'text-white' : 'text-dark' }}">
                    {{ $title }}
                </h5>
            @endif

            @if ($description)
                <span class="small d-block mt-0.5 {{ $isGradient ? 'text-white-50' : 'text-muted' }}" style="font-size: 12px;">
                    {{ $description }}
                </span>
            @endif

            {{ $slot }}
        </div>
    </div>

    @if ($showClose)
        <button
            type="button"
            class="btn btn-sm btn-icon rounded-circle flex-shrink-0 {{ $isGradient ? 'app-modal-close-btn-gradient' : 'app-modal-close-btn' }}"
            @if ($closeModalId)
                @click="$dispatch('close-modal', '{{ $closeModalId }}')"
            @else
                @click="safeCloseModal($data, $dispatch)"
            @endif
            aria-label="Tutup modal"
            style="{{ $isGradient ? 'background: rgba(255, 255, 255, 0.15); color: #ffffff; width: 32px; height: 32px;' : 'width: 32px; height: 32px;' }}"
        >
            <em class="icon ni ni-cross"></em>
        </button>
    @endif
</div>

