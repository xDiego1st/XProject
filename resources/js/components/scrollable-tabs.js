/**
 * Alpine.js Scrollable Tabs Component (100% CSP Safe)
 * Provides automatic left/right navigation arrows, smooth scroll,
 * mouse drag-to-scroll, mouse-wheel horizontal scrolling,
 * and automatic synchronization with active tab via MutationObserver.
 */
export function scrollableTabs(config = {}) {
    const scrollStep = (config && config.step) ? Number(config.step) : 220;
    const autoHide = (config && typeof config.autoHideArrows !== 'undefined') ? Boolean(config.autoHideArrows) : true;

    return {
        canScrollLeft: false,
        canScrollRight: false,
        hasOverflow: false,
        autoHideArrows: autoHide,
        scrollStep: scrollStep,
        isDown: false,
        startX: 0,
        scrollLeftStart: 0,
        hasDragged: false,
        _resizeObserver: null,
        _mutationObserver: null,
        _resizeHandler: null,
        _wheelHandler: null,

        init() {
            const el = this.$refs.tabContainer;
            if (el) {
                el.setAttribute('data-lenis-prevent', 'true');
                el.setAttribute('data-lenis-prevent-wheel', 'true');
                el.setAttribute('data-lenis-prevent-touch', 'true');
                el.style.overscrollBehaviorX = 'contain';

                // Mouse wheel to horizontal scroll converter
                this._wheelHandler = (e) => {
                    if (el.scrollWidth > el.clientWidth) {
                        e.preventDefault();
                        e.stopPropagation();
                        const delta = Math.abs(e.deltaY) > Math.abs(e.deltaX) ? e.deltaY : e.deltaX;
                        el.scrollLeft += delta;
                        this.checkScroll();
                    }
                };
                el.addEventListener('wheel', this._wheelHandler, { passive: false });

                // MutationObserver to watch for active class changes on child tab buttons
                if (typeof MutationObserver !== 'undefined') {
                    this._mutationObserver = new MutationObserver((mutations) => {
                        let hasActiveChange = false;
                        for (const mutation of mutations) {
                            if (mutation.type === 'attributes' && (mutation.attributeName === 'class' || mutation.attributeName === 'aria-selected')) {
                                const target = mutation.target;
                                if (target && target.classList && (target.classList.contains('active') || target.classList.contains('active-tab') || target.getAttribute('aria-selected') === 'true')) {
                                    hasActiveChange = true;
                                    break;
                                }
                            }
                        }
                        this.checkScroll();
                        if (hasActiveChange) {
                            this.scrollToActive();
                        }
                    });
                    this._mutationObserver.observe(el, {
                        attributes: true,
                        attributeFilter: ['class', 'aria-selected'],
                        subtree: true,
                    });
                }

                // ResizeObserver for reliable element width change detection
                if (typeof ResizeObserver !== 'undefined') {
                    this._resizeObserver = new ResizeObserver(() => {
                        this.checkScroll();
                    });
                    this._resizeObserver.observe(el);
                }
            }

            this.$nextTick(() => {
                this.checkScroll();
                this.scrollToActive();
            });

            this._resizeHandler = () => {
                this.checkScroll();
            };
            window.addEventListener('resize', this._resizeHandler);

            if (typeof document !== 'undefined') {
                document.addEventListener('livewire:navigated', () => {
                    this.$nextTick(() => {
                        this.checkScroll();
                        this.scrollToActive();
                    });
                });
            }
        },

        destroy() {
            if (this._resizeHandler) {
                window.removeEventListener('resize', this._resizeHandler);
            }
            if (this._resizeObserver) {
                this._resizeObserver.disconnect();
                this._resizeObserver = null;
            }
            if (this._mutationObserver) {
                this._mutationObserver.disconnect();
                this._mutationObserver = null;
            }
            const el = this.$refs.tabContainer;
            if (el && this._wheelHandler) {
                el.removeEventListener('wheel', this._wheelHandler);
            }
        },

        startDrag(e) {
            const el = this.$refs.tabContainer;
            if (!el || e.button !== 0) return;
            this.isDown = true;
            this.hasDragged = false;
            this.startX = e.pageX - el.offsetLeft;
            this.scrollLeftStart = el.scrollLeft;
            el.style.cursor = 'grabbing';
            el.style.userSelect = 'none';
        },

        stopDrag() {
            const el = this.$refs.tabContainer;
            this.isDown = false;
            if (el) {
                el.style.cursor = '';
                el.style.removeProperty('user-select');
            }
            setTimeout(() => {
                this.hasDragged = false;
            }, 60);
        },

        doDrag(e) {
            if (!this.isDown) return;
            const el = this.$refs.tabContainer;
            if (!el) return;
            e.preventDefault();
            const x = e.pageX - el.offsetLeft;
            const walk = (x - this.startX) * 1.4;
            if (Math.abs(walk) > 4) {
                this.hasDragged = true;
            }
            el.scrollLeft = this.scrollLeftStart - walk;
            this.checkScroll();
        },

        checkScroll() {
            const el = this.$refs.tabContainer;
            if (!el) return;
            const overflow = (el.scrollWidth - el.clientWidth) > 4;
            this.hasOverflow = overflow;
            this.canScrollLeft = overflow && el.scrollLeft > 4;
            this.canScrollRight = overflow && (el.scrollWidth - el.clientWidth - el.scrollLeft) > 4;
        },

        scrollLeft() {
            const el = this.$refs.tabContainer;
            if (!el) return;
            el.scrollBy({ left: -this.scrollStep, behavior: 'smooth' });
            setTimeout(() => {
                this.checkScroll();
            }, 250);
        },

        scrollRight() {
            const el = this.$refs.tabContainer;
            if (!el) return;
            el.scrollBy({ left: this.scrollStep, behavior: 'smooth' });
            setTimeout(() => {
                this.checkScroll();
            }, 250);
        },

        scrollToActive(force = false) {
            const el = this.$refs.tabContainer;
            if (!el) return;
            const activeTab = el.querySelector('.active') || el.querySelector('.active-tab') || el.querySelector('[aria-selected="true"]');
            if (activeTab) {
                const containerRect = el.getBoundingClientRect();
                const tabRect = activeTab.getBoundingClientRect();

                const isOutside = tabRect.left < containerRect.left || tabRect.right > containerRect.right;
                if (force || isOutside) {
                    const targetLeft = (activeTab.offsetLeft - (el.clientWidth / 2)) + (activeTab.clientWidth / 2);
                    el.scrollTo({
                        left: Math.max(0, targetLeft),
                        behavior: 'smooth'
                    });
                    setTimeout(() => this.checkScroll(), 250);
                }
            }
        }
    };
}
