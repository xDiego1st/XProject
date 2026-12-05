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
    $gradientStyle = $isGradient ? 'background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 50%, #0284c7 100%); color: #ffffff;' : 'background: #ffffff; border-bottom: 1px solid #e2e8f0;';
@endphp

<div {{ $attributes->merge(['class' => 'modal-header border-0 px-4 py-3.5 d-flex align-items-center justify-content-between']) }}
     style="{{ $gradientStyle }}">
    <div class="d-flex align-items-center gap-3">
        @if ($icon)
            <div class="rounded-circle d-flex align-items-center justify-content-center shadow-sm flex-shrink-0"
                style="width: 44px; height: 44px; {{ $isGradient ? 'background: rgba(255, 255, 255, 0.2); backdrop-filter: blur(8px); color: #ffffff;' : 'background: #eff6ff; color: #2563eb;' }} font-size: 20px;">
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
            class="btn btn-sm btn-icon rounded-circle flex-shrink-0"
            @if ($closeModalId)
                @click="$dispatch('close-modal', '{{ $closeModalId }}')"
            @else
                @click="typeof closeModal === 'function' ? closeModal() : $dispatch('close-modal')"
            @endif
            aria-label="Tutup modal"
            style="{{ $isGradient ? 'background: rgba(255, 255, 255, 0.15); color: #ffffff; width: 32px; height: 32px;' : 'background: #f1f5f9; color: #64748b; width: 32px; height: 32px;' }}"
        >
            <em class="icon ni ni-cross"></em>
        </button>
    @endif
</div>

