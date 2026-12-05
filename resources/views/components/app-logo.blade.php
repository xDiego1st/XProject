@props([
    'size' => 'md',
    'showText' => true,
    'showTagline' => false,
    'link' => url('/'),
    'class' => '',
])

@php
    $height = match($size) {
        'xs' => '24px',
        'sm' => '32px',
        'lg' => '60px',
        'xl' => '76px',
        default => '44px',
    };
    $logoSrc = asset(\App\Models\WebSettings::get('app_icon', 'assets/images/logo-default.svg'));
@endphp

<div class="d-inline-flex align-items-center gap-2 app-brand-logo {{ $class }}">
    @if($link)
        <a href="{{ $link }}" class="d-inline-flex align-items-center gap-2 text-decoration-none">
    @endif

    <img src="{{ $logoSrc }}" alt="{{ config('platform.name', 'ProjectStarter') }} Logo" style="height: {{ $height }}; width: auto; object-fit: contain;" class="brand-logo-img">

    @if($showText)
        <div class="brand-text-block d-flex flex-column justify-content-center text-start">
            <span class="brand-title fw-bold text-dark lh-1" style="font-size: {{ $size === 'sm' ? '1rem' : ($size === 'lg' ? '1.4rem' : '1.15rem') }}; letter-spacing: -0.02em;">
                {{ config('platform.name', 'ProjectStarter') }}
            </span>
            @if($showTagline)
                <small class="brand-tagline text-muted lh-sm mt-1" style="font-size: 0.65rem; max-width: 260px;">
                    {{ config('platform.tagline', 'Enterprise Application Platform Foundation') }}
                </small>
            @endif
        </div>
    @endif

    @if($link)
        </a>
    @endif
</div>
