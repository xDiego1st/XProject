@props(['item', 'readyToLoad' => true])

@php
    $layout = $item['layout'] ?? [];
    $type = $layout['type'] ?? 'default';
    $bgCard = $layout['bg_card'] ?? 'bg-white';
    $bgHeader = $layout['bg_header'] ?? null;
    $children = $item['children'] ?? [];
    $title = $item['title'] ?? '-';
    $icon = $item['icon'] ?? 'ni ni-dot';
    $unit = $item['unit'] ?? null;
    $rawValue = $item['value'] ?? null;
    $showValue = $item['show_value'] ?? true;
    $targetVal = is_numeric($rawValue) ? (int) $rawValue : null;
    $urlApi = $item['url_api'] ?? null;
    $colLg = $layout['col_lg'] ?? 12;
    $isCarousel = $type === 'carousel';
@endphp

<div class="msc-wrapper {{ $isCarousel ? 'w-100' : '' }}" x-data="modernCard({{ $targetVal ?? 'null' }})" x-init="init()">
    <div class="msc-card {{ $bgCard }} {{ $bgHeader ? 'msc-card--header' : '' }}">

        {{-- Card Header for specific layouts --}}
        @if ($bgHeader)
            <div class="msc-header {{ $bgHeader }}">
                <div class="msc-icon msc-icon--glow">
                    <i class="{{ $icon }}"></i>
                </div>
                <h3 class="msc-title text-white mt-2 mb-0">{{ $title }}</h3>
                @if ($showValue && (!is_null($targetVal) || !$readyToLoad))
                    <div class="msc-value-header mt-1 text-white font-weight-bolder"
                        style="font-size: 28px; line-height: 1;">
                        @if (!$readyToLoad)
                            <i class="fas fa-spinner fa-spin"></i>
                        @else
                            <span x-text="display"></span>
                            @if ($unit)
                                <span class="msc-unit text-white opacity-8"
                                    style="font-size: 14px;">{{ $unit }}</span>
                            @endif
                        @endif
                    </div>
                @endif
                @if ($urlApi)
                    <button class="btn btn-sm btn-white mt-3 mb-0 text-primary rounded-pill px-4 shadow-sm"
                        @click="$dispatch('open-summary-modal', { url: '{{ $urlApi }}', title: '{{ $title }}' })">
                        <i class="ni ni-bold-right mr-1"></i> Lihat Data
                    </button>
                @endif
            </div>
        @else
            <div class="msc-body-top">
                <div class="msc-icon">
                    <i class="{{ $icon }}"></i>
                </div>
                <div class="msc-title-group">
                    <h4 class="msc-title">{{ $title }}</h4>
                    @if ($showValue && (!is_null($targetVal) || !$readyToLoad))
                        <div class="msc-value">
                            @if (!$readyToLoad)
                                <i class="fas fa-spinner fa-spin text-muted" style="font-size: 24px;"></i>
                            @else
                                <span x-text="display"></span>
                                @if ($unit)
                                    <span class="msc-unit">{{ $unit }}</span>
                                @endif
                            @endif
                        </div>
                    @endif
                </div>
                @if ($urlApi)
                    <button class="btn btn-sm btn-outline-primary mt-2 mb-0 rounded-pill px-4 shadow-sm"
                        @click="$dispatch('open-summary-modal', { url: '{{ $urlApi }}', title: '{{ $title }}' })">
                        <i class="ni ni-bold-right mr-1"></i> Lihat Data
                    </button>
                @endif
            </div>
        @endif

        {{-- Main Body Content (Children) --}}
        @if (count($children))
            <div class="msc-body-content">
                <div class="{{ $isCarousel ? 'swiper msc-carousel' : 'msc-grid' }}"
                    @if ($isCarousel)
                        @php
                            $isHalf = $colLg <= 6;
                            $mdSlides = $isHalf ? 2 : 3;
                            $lgSlides = $isHalf ? 2 : 4;
                        @endphp
                        x-init="initSwiperCarousel($el, {
                            slidesPerView: 1,
                            slidesPerGroup: 1,
                            spaceBetween: 16,
                            loop: false,
                            autoplay: {
                                delay: 4000,
                                disableOnInteraction: false
                            },
                            pagination: {
                                el: $el.querySelector('.swiper-pagination'),
                                clickable: true,
                                dynamicBullets: true
                            },
                            navigation: {
                                nextEl: $el.querySelector('.swiper-button-next'),
                                prevEl: $el.querySelector('.swiper-button-prev')
                            },
                            breakpoints: {
                                '640': { slidesPerView: 2, slidesPerGroup: 2 },
                                '1024': { slidesPerView: {{ $mdSlides }}, slidesPerGroup: {{ $mdSlides }} },
                                '1280': { slidesPerView: {{ $lgSlides }}, slidesPerGroup: {{ $lgSlides }} }
                            }
                        })"
                    @endif>
                    @if ($isCarousel)
                        <div class="swiper-wrapper py-2 px-1 align-items-stretch">
                    @endif

                    @foreach ($children as $child)
                        @if ($isCarousel)
                            <div class="swiper-slide h-auto d-flex">
                        @endif

                        @php
                            $cLayout = $child['layout'] ?? [];
                            $cType = $cLayout['type'] ?? null;
                            $cBgCard = $cLayout['bg_card'] ?? 'bg-white';
                            $grand = $child['children'] ?? [];
                            $childUrl = $child['url_api'] ?? null;

                            // Flatten grand children for UMKM/Detail lists
                            if (
                                $cType !== 'umkm_detail' &&
                                isset($grand[0]['children']) &&
                                is_array($grand[0]['children']) &&
                                count($grand[0]['children'])
                            ) {
                                $grand = $grand[0]['children'];
                            }
                        @endphp

                        @if ($cType === 'umkm_detail')
                            <div class="msc-grand-grid w-100 mt-2" data-count="{{ count($grand) }}">
                                @foreach ($grand as $g)
                                    <div class="msc-grand-item">
                                        <div class="msc-grand-icon"><i
                                                class="{{ $g['icon'] ?? 'ni ni-grid-alt' }}"></i></div>
                                        <div class="msc-grand-label">{{ $g['title'] }}</div>
                                        <div class="msc-grand-value">
                                            @if (!$readyToLoad)
                                                <i class="fas fa-spinner fa-spin text-muted"
                                                    style="font-size: 14px;"></i>
                                            @else
                                                {{ number_format($g['value'] ?? 0, 0, ',', '.') }}
                                            @endif
                                        </div>
                                        @if (isset($g['unit']))
                                            <div class="msc-grand-unit">{{ $g['unit'] }}</div>
                                        @endif
                                        @if (isset($g['url_api']))
                                            <button class="btn btn-link btn-sm text-primary p-0 m-0 mt-1"
                                                @click="$dispatch('open-summary-modal', { url: '{{ $g['url_api'] }}', title: '{{ $g['title'] }}' })">
                                                Detail <i class="ni ni-bold-right"></i>
                                            </button>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="msc-child-tile {{ $cBgCard }} {{ $isCarousel ? 'w-100' : '' }}">
                                <div class="msc-child-icon"><i class="{{ $child['icon'] ?? 'ni ni-help-alt' }}"></i>
                                </div>
                                <div class="msc-child-info text-center">
                                    <div class="msc-child-title">{{ $child['title'] }}</div>
                                    @if (isset($child['subtitle']))
                                        <div class="text-xs text-muted mb-1">{{ $child['subtitle'] }}</div>
                                    @endif
                                    @if (isset($child['value']) || !$readyToLoad)
                                        <div class="msc-child-value">
                                            @if (!$readyToLoad)
                                                <i class="fas fa-spinner fa-spin text-muted"
                                                    style="font-size: 20px;"></i>
                                            @else
                                                {{ number_format($child['value'] ?? 0, 0, ',', '.') }}
                                                @if (isset($child['unit']))
                                                    <span class="msc-child-unit">{{ $child['unit'] }}</span>
                                                @endif
                                            @endif
                                        </div>
                                    @endif
                                    @if ($childUrl)
                                        <button class="btn btn-link btn-sm text-primary p-0 m-0 mt-1"
                                            @click="$dispatch('open-summary-modal', { url: '{{ $childUrl }}', title: '{{ $child['title'] }}' })">
                                            Detail <i class="ni ni-bold-right"></i>
                                        </button>
                                    @endif
                                </div>

                                @if (count($grand) && $cType !== 'umkm_detail')
                                    <div class="msc-grand-grid w-100 mt-3" data-count="{{ count($grand) }}">
                                        @foreach ($grand as $g)
                                            <div class="msc-grand-item">
                                                <div class="msc-grand-icon"><i
                                                        class="{{ $g['icon'] ?? 'ni ni-help-alt' }}"></i></div>
                                                <div class="msc-grand-label">{{ $g['title'] }}</div>
                                                <div class="msc-grand-value">
                                                    @if (!$readyToLoad)
                                                        <i class="fas fa-spinner fa-spin text-muted"
                                                            style="font-size: 12px;"></i>
                                                    @else
                                                        {{ number_format($g['value'] ?? 0, 0, ',', '.') }}
                                                    @endif
                                                </div>
                                                @if (isset($g['url_api']))
                                                    <button class="btn btn-link btn-sm text-primary p-0 m-0 mt-1"
                                                        style="font-size: 10px;"
                                                        @click="$dispatch('open-summary-modal', { url: '{{ $g['url_api'] }}', title: '{{ $g['title'] }}' })">
                                                        Lihat
                                                    </button>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endif

                        @if ($isCarousel)
                </div>
        @endif
        @endforeach

        @if ($isCarousel)
    </div>
    <div class="swiper-pagination mt-4 position-relative bottom-0"></div>
    <div class="swiper-button-prev"></div>
    <div class="swiper-button-next"></div>
    @endif
</div>
</div>
@endif
</div>
</div>

@once
    @push('scripts')
        <script @nonce>
            if (typeof modernCardMaster === 'undefined') {
                window.modernCardMaster = true;

                const registerModernCard = () => {
                    window.Alpine.data('modernCard', (initialValue) => ({
                        valueTarget: initialValue,
                        display: '',
                        init() {
                            this.animateValue();
                        },
                        isNumeric(value) {
                            return !isNaN(value) && value !== null && value !== '';
                        },
                        animateValue() {
                            const raw = this.valueTarget;
                            if (!this.isNumeric(raw)) {
                                this.display = raw ?? '';
                                return;
                            }
                            let startTime = null;
                            const duration = 1500;
                            const end = parseInt(raw);

                            const step = (timestamp) => {
                                if (!startTime) startTime = timestamp;
                                const progress = Math.min((timestamp - startTime) / duration, 1);
                                const easeProgress = 1 - Math.pow(1 - progress, 5);
                                const current = Math.floor(easeProgress * end);
                                this.display = current.toLocaleString('id-ID');
                                if (progress < 1) {
                                    window.requestAnimationFrame(step);
                                }
                            };
                            window.requestAnimationFrame(step);
                        }
                    }));
                };

                if (window.Alpine) {
                    registerModernCard();
                } else {
                    document.addEventListener('alpine:init', registerModernCard);
                }
            }
        </script>
    @endpush

    
@endonce
