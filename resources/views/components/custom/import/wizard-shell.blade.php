@props([
    'title' => 'Universal Import Wizard',
    'subtitle' => null,
    'badge' => null,
    'badgeColor' => 'indigo',
    'icon' => 'ni-upload-cloud',
    'accent' => 'indigo',
    'steps' => [],
    'currentStep' => null,
    'maxStepReached' => 1,
    'allowStepBack' => false,
    'stepClickMethod' => 'goToStep',
    'closeAction' => null,
    'loadingTarget' => null,
    'loadingTitle' => 'Memproses Pipeline Data...',
    'loadingDescription' => 'Sistem sedang memvalidasi struktur berkas dan menyiapkan pemrosesan data.',
    'loadingIcon' => 'ni-cpu',
])

@php
    $allowedAccents = ['indigo', 'primary', 'emerald', 'cyan'];
    $resolvedAccent = in_array($accent, $allowedAccents, true) ? $accent : 'indigo';
    $allowedBadgeColors = ['soft', 'indigo', 'emerald', 'cyan', 'amber', 'rose'];
    $resolvedBadgeColor = in_array($badgeColor, $allowedBadgeColors, true) ? $badgeColor : 'indigo';
@endphp

<div {{ $attributes->merge(['class' => 'iw-animate-fade-down mb-4']) }}>
    <div class="card card-bordered shadow-sm iw-shell-card iw-accent-{{ $resolvedAccent }}">
        <div class="card-inner position-relative">
            @if (! empty($loadingTarget))
                <div wire:loading wire:target="{{ $loadingTarget }}" style="display: none;" class="iw-overlay">
                    <div class="iw-overlay-inner">
                        <div class="iw-pulse-orb mb-3">
                            <em class="icon ni {{ $loadingIcon }}"></em>
                        </div>
                        <h6 class="fw-bold mb-1">{{ $loadingTitle }}</h6>
                        <p class="text-soft small mb-3" style="max-width: 440px;">
                            {{ $loadingDescription }}
                        </p>
                        <div class="iw-shimmer-bar w-100" style="max-width: 320px;">
                            <div class="iw-shimmer-fill" style="width: 100%;"></div>
                        </div>
                    </div>
                </div>
            @endif

            <div class="card-title-group mb-3 pb-3 border-bottom flex-wrap gap-3">
                <div class="card-title d-flex align-items-center gap-3">
                    <div class="iw-hero-icon">
                        <em class="icon ni {{ $icon }}"></em>
                    </div>
                    <div>
                        <div class="d-flex align-items-center flex-wrap gap-2">
                            <h5 class="title mb-0 fw-bold">{{ $title }}</h5>
                            @if (! empty($badge))
                                <span class="badge iw-chip-{{ $resolvedBadgeColor }} rounded-pill fs-10px px-2.5 py-1">
                                    {{ $badge }}
                                </span>
                            @endif
                        </div>
                        @if (! empty($subtitle))
                            <p class="text-soft small mb-0 mt-0.5">{{ $subtitle }}</p>
                        @endif
                    </div>
                </div>

                <div class="card-tools d-flex align-items-center gap-2 flex-wrap">
                    @isset($headerActions)
                        {{ $headerActions }}
                    @endisset

                    @if (! empty($closeAction))
                        <button type="button"
                            wire:click="{{ $closeAction }}"
                            wire:loading.attr="disabled"
                            wire:target="{{ $closeAction }}"
                            class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                            <span wire:loading.remove wire:target="{{ $closeAction }}">
                                <em class="icon ni ni-cross me-1"></em>Tutup
                            </span>
                            <span wire:loading wire:target="{{ $closeAction }}" style="display: none;">
                                <span class="spinner-border spinner-border-sm me-1"></span>Menutup...
                            </span>
                        </button>
                    @endif
                </div>
            </div>

            @isset($beforeStepper)
                <div class="mb-3">
                    {{ $beforeStepper }}
                </div>
            @endisset

            @if (isset($stepper))
                <div class="mb-4">
                    {{ $stepper }}
                </div>
            @elseif (! empty($steps))
                <x-custom.import.stepper
                    :steps="$steps"
                    :current="$currentStep"
                    :max-step-reached="$maxStepReached"
                    :accent="$resolvedAccent"
                    :allow-step-back="$allowStepBack"
                    :step-click-method="$stepClickMethod"
                    class="mb-4"
                />
            @endif

            <div class="iw-animate-slide-up">
                {{ $slot }}
            </div>

            @isset($footer)
                <div class="mt-3 pt-3 border-top">
                    {{ $footer }}
                </div>
            @endisset
        </div>
    </div>
</div>
