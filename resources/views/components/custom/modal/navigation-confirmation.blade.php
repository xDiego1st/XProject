{{--
    Component: Smart Navigation Confirmation Modal
    Platform: ProjectStarter (Light & 5 Quad-Ancestor Dark Mode + 4 App Skins)
    Features: Client-side instant open (0ms latency), Alpine.js reactive state,
              New Tab / Same Tab / Cancel actions, URL safety guard, Escape key close,
              Mobile responsive touch targets >= 44px.
--}}
<div x-data="smartNavigationModal()"
     x-cloak
     x-show="isOpen"
     @open-smart-nav-modal.window="openModal($event.detail)"
     @keydown.escape.window="isOpen && closeModal()"
     class="smart-nav-wrapper position-fixed top-0 start-0 w-100 h-100"
     style="z-index: 1095; display: none;"
     data-app-modal="true"
     data-modal-open="false"
     :data-modal-open="isOpen ? 'true' : 'false'"
     role="dialog"
     aria-modal="true"
     aria-labelledby="smartNavModalTitle"
     aria-describedby="smartNavModalDesc">

    <!-- Backdrop with blur -->
    <div class="smart-nav-backdrop position-fixed top-0 start-0 w-100 h-100"
         x-show="isOpen"
         x-transition:enter="smart-nav-fade-enter"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="smart-nav-fade-leave"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="closeModal()"></div>

    <!-- Centered Modal Container -->
    <div class="smart-nav-container d-flex align-items-center justify-content-center min-vh-100 p-3 p-sm-4">
        <div class="smart-nav-card card border-0 shadow-lg position-relative"
             x-show="isOpen"
             x-transition:enter="smart-nav-scale-enter"
             x-transition:enter-start="opacity-0 transform scale-95"
             x-transition:enter-end="opacity-100 transform scale-100"
             x-transition:leave="smart-nav-scale-leave"
             x-transition:leave-start="opacity-100 transform scale-100"
             x-transition:leave-end="opacity-0 transform scale-95"
             @click.stop>

            <!-- Close Button (X) -->
            <button type="button"
                    class="btn-close smart-nav-close-btn position-absolute top-0 end-0 m-3"
                    @click="closeModal()"
                    aria-label="{{ __('navigation.smart_nav.close_aria') }}">
            </button>

            <div class="card-body p-4 p-sm-4.5">
                <!-- Header with Icon & Layout Badge -->
                <div class="d-flex align-items-start gap-3 mb-3">
                    <div class="smart-nav-icon-box flex-shrink-0">
                        <div class="smart-nav-icon-ring">
                            <em :class="'icon ' + (payload.icon || 'ni ni-compass')"></em>
                        </div>
                    </div>
                    <div class="flex-grow-1 min-w-0">
                        <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                            <span class="badge smart-nav-badge-layout rounded-pill d-inline-flex align-items-center gap-1.5">
                                <span class="smart-nav-badge-dot"></span>
                                <span x-text="payload.layout_name || 'Tata Letak Khusus'"></span>
                            </span>
                            <span class="badge smart-nav-badge-tag text-uppercase rounded-pill" x-show="payload.layout">
                                <em class="icon ni ni-layout me-1"></em><span x-text="payload.layout"></span>
                            </span>
                        </div>
                        <h5 class="smart-nav-title mb-1" id="smartNavModalTitle">{{ __('navigation.smart_nav.title') }}</h5>
                        <p class="smart-nav-subtitle text-muted mb-0 fs-13px" id="smartNavModalDesc">
                            {{ __('navigation.smart_nav.subtitle') }}
                        </p>
                    </div>
                </div>

                <!-- Destination Detail Card -->
                <div class="smart-nav-dest-box rounded-3 p-3 mb-3">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <em class="icon text-primary fs-5" :class="payload.icon || 'ni ni-arrow-right'"></em>
                        <span class="smart-nav-dest-label fw-bold fs-15px" x-text="payload.label"></span>
                        <span class="badge smart-nav-route-chip font-monospace fs-11px ms-auto d-none d-sm-inline-block"
                              x-show="payload.route"
                              x-text="payload.route"></span>
                    </div>

                    <p class="smart-nav-dest-desc fs-13px text-muted mb-2" x-text="payload.desc || 'Halaman ini merupakan modul khusus dengan navigasi tersendiri.'"></p>

                    <div class="smart-nav-dest-url d-flex align-items-center gap-1.5 pt-2 border-top border-light-subtle fs-12px text-muted">
                        <em class="icon ni ni-link-alt flex-shrink-0 text-primary opacity-75"></em>
                        <span class="font-monospace text-truncate" x-text="payload.url"></span>
                    </div>
                </div>

                <!-- Helpful Tip Alert -->
                <div class="smart-nav-tip-alert d-flex align-items-center gap-2 p-2.5 rounded-3 mb-4">
                    <em class="icon ni ni-info-fill fs-5 flex-shrink-0 text-info"></em>
                    <span class="fs-12px text-muted">
                        <strong>Tips:</strong> Pilih <em>Buka di Tab Baru</em> agar halaman admin Anda saat ini tetap terbuka dan tidak kehilangan pekerjaan atau form yang sedang diisi.
                    </span>
                </div>

                <!-- Action Buttons Footer -->
                <div class="smart-nav-actions mt-4 pt-3 border-top border-light-subtle d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center justify-content-end gap-2.5">
                    <button type="button"
                            class="btn btn-outline-light smart-nav-btn-cancel d-inline-flex align-items-center justify-content-center gap-1.5"
                            @click="closeModal()">
                        <span>{{ __('navigation.smart_nav.cancel') }}</span>
                    </button>

                    <button type="button"
                            class="btn btn-light smart-nav-btn-same-tab d-inline-flex align-items-center justify-content-center gap-1.5"
                            x-show="payload.allow_same_tab !== false"
                            @click="proceedSameTab()">
                        <em class="icon ni ni-arrow-right"></em>
                        <span>{{ app()->getLocale() === 'en' ? 'Continue in This Tab' : 'Lanjutkan di Tab Ini' }}</span>
                    </button>

                    <button type="button"
                            x-ref="btnNewTab"
                            class="btn btn-primary smart-nav-btn-new-tab d-inline-flex align-items-center justify-content-center gap-1.5 shadow-sm"
                            x-show="payload.allow_new_tab !== false"
                            @click="openNewTab()">
                        <em class="icon ni ni-external"></em>
                        <span class="fw-semibold">{{ app()->getLocale() === 'en' ? 'Open in New Tab' : 'Buka di Tab Baru' }}</span>
                        <span class="badge smart-nav-pill-recommend ms-1 d-none d-md-inline-block">{{ app()->getLocale() === 'en' ? 'Recommended' : 'Disarankan' }}</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script @nonce>
function smartNavigationModal() {
    return {
        isOpen: false,
        payload: {
            url: '',
            label: '',
            route: '',
            icon: 'ni ni-compass',
            layout: 'different',
            layout_name: 'Tata Letak Khusus',
            desc: '',
            allow_new_tab: true,
            allow_same_tab: true
        },
        isSafeUrl(rawUrl) {
            if (!rawUrl) return false;
            var trimmed = String(rawUrl).trim();
            var lower = trimmed.toLowerCase();
            if (trimmed === '' || trimmed === '#') return false;
            if (lower.indexOf('javascript:') === 0 || lower.indexOf('data:') === 0 || lower.indexOf('vbscript:') === 0 || lower.indexOf('file:') === 0) {
                return false;
            }
            if (trimmed.indexOf('//') === 0 || trimmed.indexOf('/\\') === 0 || trimmed.indexOf('\\') === 0) {
                return false;
            }
            return true;
        },
        openModal(detail) {
            if (!detail || !detail.url) return;

            var rawUrl = String(detail.url).trim();
            if (!this.isSafeUrl(rawUrl)) {
                console.warn('[SmartNav] Blocked potentially unsafe URL:', rawUrl);
                return;
            }

            this.payload = {
                url: rawUrl,
                label: detail.label || 'Tujuan Navigasi',
                route: detail.route || '',
                icon: detail.icon || 'ni ni-compass',
                layout: detail.layout || 'different',
                layout_name: detail.layout_name || 'Tata Letak Khusus',
                desc: detail.desc || 'Halaman ini menggunakan antarmuka dan struktur navigasi tersendiri.',
                allow_new_tab: detail.allow_new_tab !== false,
                allow_same_tab: detail.allow_same_tab !== false
            };

            this.isOpen = true;
            document.body.classList.add('modal-open');

            this.$nextTick(() => {
                if (this.$refs.btnNewTab && this.payload.allow_new_tab !== false) {
                    this.$refs.btnNewTab.focus();
                }
            });
        },
        closeModal() {
            this.isOpen = false;
            document.body.classList.remove('modal-open');
            if (window.purgeOrphanedBackdrops) {
                window.purgeOrphanedBackdrops();
            }
        },
        openNewTab() {
            var url = this.payload.url;
            if (this.isSafeUrl(url)) {
                window.open(url, '_blank', 'noopener,noreferrer');
            }
            this.closeModal();
        },
        proceedSameTab() {
            var url = this.payload.url;
            this.closeModal();
            if (this.isSafeUrl(url)) {
                window.location.href = url;
            }
        }
    };
}
</script>
