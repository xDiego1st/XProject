@props([
    'variant' => 'flanked', // 'flanked' (default) or 'overlay'
    'containerClass' => '',
    'wrapperClass' => '',
    'cardClass' => 'mb-3',
    'wrapCard' => true,
    'step' => 220,
    'showArrows' => true,
    'autoHideArrows' => true,
    'prevAriaLabel' => 'Geser barisan tab ke kiri untuk melihat menu sebelumnya',
    'nextAriaLabel' => 'Geser barisan tab ke kanan untuk melihat menu berikutnya',
])

@if ($wrapCard)
    <div class="app-tabs-card {{ $cardClass }}">
@endif
<div {{ $attributes->merge(['class' => 'scrollable-tab-nav-wrapper is-' . $variant . ' ' . $wrapperClass]) }}
     x-data="scrollableTabs({ step: {{ (int) $step }}, autoHideArrows: {{ $autoHideArrows ? 'true' : 'false' }} })">

    @if ($showArrows)
        <button type="button"
                class="tab-scroll-btn tab-scroll-prev"
                @click="scrollLeft()"
                :disabled="!canScrollLeft"
                x-show="!autoHideArrows || hasOverflow"
                x-cloak
                aria-label="{{ $prevAriaLabel }}"
                data-bs-toggle="tooltip"
                data-bs-placement="top"
                data-bs-title="{{ $prevAriaLabel }}"
                title="{{ $prevAriaLabel }}">
            <em class="icon ni ni-chevron-left"></em>
        </button>
    @endif

    @if ($variant === 'overlay')
        <div class="tab-scroll-fade-left" x-show="canScrollLeft" x-cloak></div>
    @endif

    <div class="tab-scroll-container flex-nowrap {{ $containerClass }}"
         x-ref="tabContainer"
         @scroll.passive="checkScroll()"
         @mousedown="startDrag($event)"
         @mouseleave="stopDrag()"
         @mouseup="stopDrag()"
         @mousemove="doDrag($event)">
        {{ $slot }}
    </div>

    @if ($variant === 'overlay')
        <div class="tab-scroll-fade-right" x-show="canScrollRight" x-cloak></div>
    @endif

    @if ($showArrows)
        <button type="button"
                class="tab-scroll-btn tab-scroll-next"
                @click="scrollRight()"
                :disabled="!canScrollRight"
                x-show="!autoHideArrows || hasOverflow"
                x-cloak
                aria-label="{{ $nextAriaLabel }}"
                data-bs-toggle="tooltip"
                data-bs-placement="top"
                data-bs-title="{{ $nextAriaLabel }}"
                title="{{ $nextAriaLabel }}">
            <em class="icon ni ni-chevron-right"></em>
        </button>
    @endif
</div>
@if ($wrapCard)
    </div>
@endif
