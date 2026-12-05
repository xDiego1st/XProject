@props(['item'])

@php
    $layout = $item['layout'] ?? [];
    $bgCard = $layout['bg_card'] ?? 'bg-white';
    $bgHeader = $layout['bg_header'] ?? null;
    $children = $item['children'] ?? [];
    $title = $item['title'] ?? '-';
    $icon = $item['icon'] ?? 'ni ni-dot';
    $unit = $item['unit'] ?? null;
    $urlApi = $item['url_api'] ?? null;
    $rawValue = $item['value'] ?? null;
    $showValue = $item['show_value'] ?? true;
    $source = $item['source'] ?? null;
    $colLg = $layout['col_lg'] ?? 12;
    $isFull = $colLg >= 12;
    $targetVal = is_numeric($rawValue) ? (int) $rawValue : null;

    // label collapse
    $detailLabel = $item['detail_label'] ?? null;

    foreach ($children as $child) {
        $t = $child['layout']['type'] ?? null;
        if (in_array($t, ['detail_list', 'umkm_detail']) && !empty($child['title'])) {
            $detailLabel = $child['title'];
            break;
        }

        foreach ($child['children'] ?? [] as $g) {
            $gt = $g['layout']['type'] ?? null;
            if (in_array($gt, ['detail_list', 'umkm_detail']) && !empty($g['title'])) {
                $detailLabel = $g['title'];
                break 2;
            }
        }
    }
@endphp

<div class="sgc-card-wrapper">
    <div
        class="sgc-card {{ $bgCard }} {{ $bgHeader ? 'sgc-card--with-header' : '' }} {{ $isFull ? 'sgc-card--xl' : '' }}">

        {{-- HEADER --}}
        @if ($bgHeader)
            <div class="sgc-card-header {{ $bgHeader }}">
                <div class="sgc-icon-circle sgc-icon-circle--header">
                    <i class="{{ $icon }}"></i>
                </div>

                @if ($showValue)
                    <div class="sgc-title {{ $isFull ? 'sgc-title--xl' : '' }}">{{ $title }}</div>
                @endif
            </div>
        @endif

        {{-- BODY --}}
        <div class="sgc-card-body" x-data="summaryCard({{ $targetVal ?? 'null' }})" x-init="init()">

            @unless ($bgHeader)
                <div class="sgc-icon-circle">
                    <i class="{{ $icon }}"></i>
                </div>
                <div class="sgc-title {{ $isFull ? 'sgc-title--xl' : '' }}">{{ $title }}</div>
            @endunless

            @if (!is_null($targetVal) && $showValue)
                <div class="sgc-value {{ $isFull ? 'sgc-value--xl' : '' }}" x-text="display"></div>
            @endif

            {{-- META --}}
            @if (($unit || $urlApi) && $showValue)
                <div class="sgc-meta">
                    @if ($unit)
                        <span class="sgc-meta-chip">{{ strtoupper($unit) }}</span>
                    @endif
                    @if ($urlApi)
                        {{-- <button class="sgc-meta-chip sgc-meta-chip--action"
                            x-on:click="$dispatch('open-summary-modal',{url:'{{ $urlApi }}',title:'{{ addslashes($title) }}'})">
                            <i class="ni ni-forward-alt"></i> Lihat Data
                        </button> --}}
                    @endif
                </div>
            @endif

            {{-- SOURCE --}}
            @if ($source)
                <div class="sgc-source"><i class="ni ni-info"></i> {{ $source }}</div>
            @endif

            {{-- DETAIL --}}
            @if (count($children))
                <div class="sgc-detail-container" x-data="{ openDetails: true }">

                    {{-- Toggle --}}
                    <button class="sgc-detail-toggle bg-grad-blue-soft" @click="openDetails=!openDetails">
                        <span class="sgc-detail-toggle-label"><i class="ni ni-list"></i>
                            {{ $detailLabel ?? 'Detail' }}</span>
                        <span class="sgc-detail-toggle-icon" :class="{ 'is-open': openDetails }">
                            <svg viewBox="0 0 20 20">
                                <path d="M6 8l4 4 4-4" stroke="currentColor" fill="none" stroke-width="1.6" />
                            </svg>
                        </span>
                    </button>

                    @php
                        $isCarousel = ($layout['type'] ?? '') === 'carousel';
                    @endphp

                    <div class="{{ $isCarousel ? 'swiper sgc-carousel' : 'sgc-detail-grid' }}" x-show="openDetails" x-cloak
                        @if($isCarousel)
                            x-init="initSwiperCarousel($el, {
                                slidesPerView: 1,
                                spaceBetween: 16,
                                loop: true,
                                autoplay: {
                                    delay: 2500,
                                    disableOnInteraction: false
                                },
                                breakpoints: {
                                    '640': { slidesPerView: 2 },
                                    '1024': { slidesPerView: 3 },
                                    '1280': { slidesPerView: 4 }
                                }
                            })"
                        @endif
                    >

                        @if($isCarousel)
                            <div class="swiper-wrapper py-3 px-1 align-items-stretch">
                        @endif

                        @foreach ($children as $child)
                            @if($isCarousel)
                                <div class="swiper-slide h-auto d-flex">
                            @endif

                            @php
                                $cLayout = $child['layout'] ?? [];
                                $cType = $cLayout['type'] ?? null;
                                $cBG = $cLayout['bg_card'] ?? 'sgc-detail-tile--default';

                                // grandchild
                                $grand = $child['children'] ?? [];

                                if (
                                    $cType !== 'umkm_detail' &&
                                    isset($grand[0]['children']) &&
                                    is_array($grand[0]['children']) &&
                                    count($grand[0]['children'])
                                ) {
                                    $grand = $grand[0]['children'];
                                }
                            @endphp

                            {{-- 🔥 UMKM DETAIL --}}
                            @if ($cType === 'umkm_detail')
                                <div class="sgc-grand-grid-wrapper w-100">
                                    <div class="sgc-grand-grid" data-count="{{ count($grand) }}">
                                        @foreach ($grand as $g)
                                            <div class="sgc-grand-item {{ $cBG }}">
                                                <div class="sgc-grand-icon">
                                                    <i class="{{ $g['icon'] ?? 'ni ni-grid-alt' }}"></i>
                                                </div>
                                                <div class="sgc-grand-label">{{ $g['title'] }}</div>

                                                @if (isset($g['value']))
                                                    <div class="sgc-grand-value">
                                                        {{ number_format($g['value'], 0, ',', '.') }}</div>
                                                @endif

                                                @if (isset($g['unit']))
                                                    <div class="sgc-grand-unit">{{ strtoupper($g['unit']) }}</div>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                                @if($isCarousel) </div> @endif
                                @continue
                            @endif

                            {{-- Default --}}
                            <div class="sgc-detail-tile {{ $cBG }} {{ $isCarousel ? 'w-100' : '' }}">
                                <div class="sgc-detail-icon"><i class="{{ $child['icon'] ?? 'ni ni-help-alt' }}"></i>
                                </div>
                                <div class="sgc-detail-title">{{ $child['title'] }}</div>

                                @if (isset($child['value']))
                                    <div class="sgc-detail-value">{{ number_format($child['value'], 0, ',', '.') }}
                                    </div>
                                @endif

                                <div class="sgc-meta sgc-meta--tile">
                                    @if (isset($child['unit']))
                                        <span
                                            class="sgc-meta-chip sgc-meta-chip--tiny">{{ strtoupper($child['unit']) }}</span>
                                    @endif

                                    @if (isset($child['url_api']))
                                        {{-- <button class="sgc-meta-chip sgc-meta-chip--action sgc-meta-chip--tiny"
                                            x-on:click="$dispatch('open-summary-modal',{url:'{{ $child['url_api'] }}',title:'{{ addslashes($child['title']) }}'})">
                                            <i class="ni ni-forward-alt"></i> Lihat Data
                                        </button> --}}
                                    @endif
                                </div>

                                {{-- grandchild non-UMKM --}}
                                @if (count($grand) && $cType !== 'umkm_detail')
                                    <div class="sgc-grand-grid-wrapper">
                                        <div class="sgc-grand-grid" data-count="{{ count($grand) }}">
                                            @foreach ($grand as $g)
                                                <div class="sgc-grand-item {{ $cBG }}">
                                                    <div class="sgc-grand-icon"><i
                                                            class="{{ $g['icon'] ?? 'ni ni-help-alt' }}"></i></div>
                                                    <div class="sgc-grand-label">{{ $g['title'] }}</div>
                                                    @if (isset($g['value']))
                                                        <div class="sgc-grand-value">
                                                            {{ number_format($g['value'], 0, ',', '.') }}</div>
                                                    @endif
                                                    @if (isset($g['unit']))
                                                        <div class="sgc-grand-unit">{{ strtoupper($g['unit']) }}</div>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            </div>
                            
                            @if($isCarousel)
                                </div>
                            @endif
                        @endforeach
                        
                        @if($isCarousel)
                            </div>
                        @endif
                    </div>
                </div>
            @endif

        </div>
    </div>
</div>

@once

    @push('scripts')
        <script @nonce>
            if (typeof summaryCardMaster === 'undefined') {
                var summaryCardMaster = true;

                document.addEventListener('alpine:init', () => {
                    Alpine.data('summaryCard', (initialValue) => ({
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

                            // 👉 kalau bukan angka, langsung tampilkan teks tanpa animasi
                            if (!this.isNumeric(raw)) {
                                this.display = raw ?? '';
                                return;
                            }

                            let start = 0;
                            const end = parseInt(raw);
                            const duration = 1500;
                            let startTime = null;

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
                });
            }
        </script>
    @endpush

    
@endonce
