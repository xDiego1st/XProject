<script @nonce src="{{ url('/assets/js/bundle.js') }}" data-navigate-once></script>
<script @nonce src="{{ url('/assets/js/scripts.js') }}?v={{ filemtime(public_path('assets/js/scripts.js')) }}" data-navigate-once></script>
<script @nonce src="{{ url('/assets/js/sidebar-menu.js') }}?v={{ filemtime(public_path('assets/js/sidebar-menu.js')) }}" data-navigate-once></script>
<script @nonce src="{{ url('/assets/js/quill.min.js') }}" data-navigate-once></script>
<script @nonce src="{{ url('/assets/js/simplebar.min.js') }}" data-navigate-once></script>
<script @nonce data-navigate-once>
    /**
     * SVG NaN Shield
     * Prevents ApexCharts and SVG libraries from passing invalid NaN values to SVG attributes
     * (e.g. width="NaN", height="NaN", transform="translate(NaN, 0)", points="NaN,NaN")
     * when containers are unmeasured, detached, or during Livewire DOM morphing.
     */
    (function () {
        if (window.__svgNanShieldInstalled) return;
        window.__svgNanShieldInstalled = true;

        function isInvalidSvgAttribute(name, value) {
            if (Number.isNaN(value) || value === 'NaN' || (typeof value === 'string' && value.indexOf('NaN') !== -1)) {
                return true;
            }
            if ((name === 'r' || name === 'rx' || name === 'ry' || name === 'width' || name === 'height') && (value < 0 || parseFloat(value) < 0)) {
                return true;
            }
            return false;
        }

        var originalSetAttribute = Element.prototype.setAttribute;
        Element.prototype.setAttribute = function (name, value) {
            var isSvg = (this instanceof SVGElement) ||
                (this.namespaceURI && this.namespaceURI.indexOf('svg') !== -1) ||
                ['svg', 'foreignobject', 'g', 'polygon', 'path', 'rect', 'circle', 'text', 'line'].indexOf(this.tagName.toLowerCase()) !== -1;
            if (isSvg && isInvalidSvgAttribute(name, value)) {
                return;
            }
            return originalSetAttribute.call(this, name, value);
        };

        if (Element.prototype.setAttributeNS) {
            var originalSetAttributeNS = Element.prototype.setAttributeNS;
            Element.prototype.setAttributeNS = function (ns, name, value) {
                var isSvg = (this instanceof SVGElement) ||
                    (this.namespaceURI && this.namespaceURI.indexOf('svg') !== -1) ||
                    ['svg', 'foreignobject', 'g', 'polygon', 'path', 'rect', 'circle', 'text', 'line'].indexOf(this.tagName.toLowerCase()) !== -1;
                if (isSvg && isInvalidSvgAttribute(name, value)) {
                    return;
                }
                return originalSetAttributeNS.call(this, ns, name, value);
            };
        }
    })();
</script>
<script @nonce src="{{ url('/assets/js/apexcharts.min.js') }}" data-navigate-once></script>
<script @nonce src="{{ url('/assets/js/swiper-bundle.min.js') }}" data-navigate-once></script>
<script @nonce src="{{ url('/assets/js/custom/custom-scripts.js') }}?v={{ filemtime(public_path('assets/js/custom/custom-scripts.js')) }}" data-navigate-once></script>
<!-- MapLibre GL & MapPickerV2 Core Scripts -->
<script @nonce src="{{ asset('assets/vendor/maplibre/maplibre-gl.js') }}" data-navigate-once></script>
<script @nonce src="{{ asset('assets/vendor/maplibre/map-picker-v2.js') }}?v={{ file_exists(public_path('assets/vendor/maplibre/map-picker-v2.js')) ? filemtime(public_path('assets/vendor/maplibre/map-picker-v2.js')) : '1.0' }}" data-navigate-once></script>
<script @nonce src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js" integrity="sha384-5JqMv4L/Xa0hfvtF06qboNdhvuYXUku9ZrhZh3bSk8VXF0A/RuSLHpLsSV9Zqhl6" crossorigin="anonymous" data-navigate-once></script>
<script @nonce src="{{ asset('assets/js/dinamis-form-alpine-v2.js') }}?v={{ filemtime(public_path('assets/js/dinamis-form-alpine-v2.js')) }}" data-navigate-once></script>

@if (session()->has('alert'))
    <script @nonce>
        document.addEventListener('DOMContentLoaded', function() {
            window.dispatchEvent(new CustomEvent('showAlert', { detail: @json([session('alert')]) }));
        });
    </script>
@endif

@if (session()->has('msg'))
    <script @nonce>
        document.addEventListener('DOMContentLoaded', function() {
            window.dispatchEvent(new CustomEvent('alertToast', { detail: @json([session('msg')]) }));
        });
    </script>
@endif

<script @nonce>
    /**
     * Global Interceptor for ToastMagic
     * Ensures all ToastMagic dispatches (including success) have a close button by default
     */
    window.addEventListener('toastMagic', function(e) {
        // Otomatis tutup dropdown select2 yang terbuka agar tidak menutupi toast ataupun field
        if (typeof $ !== 'undefined' && $.fn && $.fn.select2) {
            $('.select2-hidden-accessible').select2('close');
        }
        if (e && e.detail) {
            if (!e.detail.options) {
                e.detail.options = {};
            }
            if (e.detail.options.closeButton === undefined) {
                e.detail.options.closeButton = true;
            }
        }
    }, true); // Use capture phase to intercept before the package listener

    /**
     * Unified Livewire-Aware Tooltip Anti-Stuck & Lifecycle Supervisor
     * Single canonical supervisor (deduplicated from base.blade.php) preventing ghost/stuck tooltips.
     */
    (function () {
        if (window.__appTooltipSupervisorBound) return;
        window.__appTooltipSupervisorBound = true;

        var tooltipSyncTimer = null;
        var TOOLTIP_SELECTOR = [
            '[data-bs-toggle="tooltip"]',
            '[data-toggle="tooltip"]',
            '[data-tooltip]',
            '.btn-tooltip',
            '.nk-content button[title]',
            '.nk-content a[title]',
            '.nk-footer button[title]',
            '.nk-footer a[title]'
        ].join(', ');

        var TOOLTIP_CONFLICT_TOGGLES = ['dropdown', 'tab', 'pill', 'list', 'popover', 'button'];

        function resolveTooltipHost(el, bsToggle) {
            if (!bsToggle || TOOLTIP_CONFLICT_TOGGLES.indexOf(bsToggle) === -1) return el;
            var host = el.parentElement;
            if (!host || host === document.body || host.hasAttribute('data-bs-toggle')) return null;
            return host;
        }

        function purgeTooltips(forceAll) {
            try {
                if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
                    document.querySelectorAll('[data-bs-toggle="tooltip"], [data-toggle="tooltip"], [data-tooltip], [data-bs-title], [data-tooltip-proxy], .btn-tooltip').forEach(function (el) {
                        var inst = bootstrap.Tooltip.getInstance(el);
                        if (inst) {
                            try { inst.hide(); } catch (err) {}
                        }
                    });
                }
                document.querySelectorAll('.tooltip').forEach(function (tip) {
                    if (forceAll !== false) {
                        tip.remove();
                        return;
                    }
                    var id = tip.getAttribute('id');
                    if (id && !document.querySelector('[aria-describedby="' + id + '"]')) {
                        tip.remove();
                    }
                });
            } catch (e) {}
        }

        function safeInitTooltips(root) {
            try {
                if (typeof bootstrap === 'undefined' || !bootstrap.Tooltip) return;
                purgeTooltips(false);
                var scope = root || document;
                scope.querySelectorAll(TOOLTIP_SELECTOR).forEach(function (el) {
                    if (el.closest('.nk-sidebar')) return;
                    var bsToggle = el.getAttribute('data-bs-toggle');
                    var hasExplicitDataTooltip = el.hasAttribute('data-tooltip');
                    if (bsToggle && bsToggle !== 'tooltip' && !hasExplicitDataTooltip) return;

                    var text = el.getAttribute('data-bs-title') || el.getAttribute('data-tooltip') || el.getAttribute('title');
                    if (!text || !text.trim()) return;

                    var host = resolveTooltipHost(el, bsToggle);
                    if (!host) return;

                    if (host !== el) {
                        var stray = bootstrap.Tooltip.getInstance(el);
                        if (stray) {
                            try { stray.dispose(); } catch (err) {}
                        }
                        host.setAttribute('data-tooltip-proxy', '1');
                    }

                    var existing = bootstrap.Tooltip.getInstance(host);
                    if (existing) {
                        if (typeof existing.setContent === 'function' && host.dataset.lastTipText !== text) {
                            existing.setContent({ '.tooltip-inner': text });
                            host.dataset.lastTipText = text;
                        }
                        return;
                    }

                    host.setAttribute('data-bs-title', text);
                    if (el.hasAttribute('title')) {
                        el.removeAttribute('title');
                    }
                    host.dataset.lastTipText = text;

                    bootstrap.Tooltip.getOrCreateInstance(host, {
                        container: 'body',
                        trigger: 'hover',
                        placement: el.getAttribute('data-bs-placement') || 'top',
                        delay: { show: 160, hide: 50 },
                        boundary: 'clippingParents'
                    });
                });
            } catch (e) {}
        }

        function scheduleTooltipSync() {
            if (tooltipSyncTimer) clearTimeout(tooltipSyncTimer);
            tooltipSyncTimer = setTimeout(safeInitTooltips, 80);
        }

        window.purgeAllTooltips = purgeTooltips;
        window.disposeOrphanedTooltips = purgeTooltips;
        window.safeInitTooltips = safeInitTooltips;
        window.syncAppTooltips = safeInitTooltips;

        document.addEventListener('click', function (e) {
            var trigger = e.target && e.target.closest ? e.target.closest('[data-bs-title], [data-bs-toggle="tooltip"], [data-toggle="tooltip"], [data-tooltip], .btn-tooltip, button, a.btn') : null;
            if (trigger) {
                if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
                    var inst = bootstrap.Tooltip.getInstance(trigger);
                    if (inst) {
                        try { inst.hide(); } catch (err) {}
                    }
                }
                if (typeof trigger.blur === 'function') {
                    trigger.blur();
                }
            }
            document.querySelectorAll('.tooltip.show').forEach(function (tip) {
                tip.remove();
            });
        }, true);

        document.addEventListener('show.bs.dropdown', function (e) {
            var host = e.target && e.target.parentElement;
            if (!host || !host.hasAttribute('data-tooltip-proxy') || typeof bootstrap === 'undefined') return;
            var inst = bootstrap.Tooltip.getInstance(host);
            if (inst) { try { inst.hide(); inst.disable(); } catch (err) {} }
        });

        document.addEventListener('hidden.bs.dropdown', function (e) {
            var host = e.target && e.target.parentElement;
            if (!host || !host.hasAttribute('data-tooltip-proxy') || typeof bootstrap === 'undefined') return;
            var inst = bootstrap.Tooltip.getInstance(host);
            if (inst) { try { inst.enable(); } catch (err) {} }
        });

        document.addEventListener('touchstart', function (e) {
            var isInsideTooltip = e.target && e.target.closest ? e.target.closest('.tooltip') : null;
            if (!isInsideTooltip) {
                setTimeout(function () {
                    document.querySelectorAll('.tooltip').forEach(function (tip) {
                        tip.remove();
                    });
                }, 1500);
            }
        }, { passive: true });

        if (typeof MutationObserver !== 'undefined') {
            var observer = new MutationObserver(function (mutations) {
                mutations.forEach(function (mutation) {
                    if (mutation.addedNodes) {
                        mutation.addedNodes.forEach(function (node) {
                            if (node.nodeType === 1 && (
                                (node.classList && node.classList.contains('swal2-container')) ||
                                (node.classList && node.classList.contains('modal-backdrop')) ||
                                (node.classList && node.classList.contains('modal'))
                            )) {
                                purgeTooltips(true);
                            }
                        });
                    }
                });
            });
            observer.observe(document.body, { childList: true });
        }

        function bindLivewireTooltipHooks() {
            if (window.__appTooltipLivewireBound || typeof Livewire === 'undefined') return;
            window.__appTooltipLivewireBound = true;
            Livewire.hook('commit', function () { purgeTooltips(true); });
            Livewire.hook('morph.updating', function () { purgeTooltips(true); });
            Livewire.hook('morph.updated', scheduleTooltipSync);
        }

        bindLivewireTooltipHooks();
        document.addEventListener('livewire:initialized', function () {
            bindLivewireTooltipHooks();
            scheduleTooltipSync();
        });
        document.addEventListener('livewire:navigating', function () { purgeTooltips(true); });
        document.addEventListener('livewire:navigated', function () {
            purgeTooltips(true);
            scheduleTooltipSync();
        });
        document.addEventListener('DOMContentLoaded', scheduleTooltipSync);
        window.addEventListener('load', scheduleTooltipSync);
    })();

    /**
     * Global Zero-FOUC & Select2 Lifecycle Supervisor
     * Ensures Select2 dropdowns and form controls re-hydrate smoothly without flash or layout jumps
     */
    (function () {
        function autoHydrateSelect2(scope) {
            if (typeof $ === 'undefined' || !$.fn || !$.fn.select2) return;
            var root = scope || document;
            $(root).find('select.js-select2:not(.select2-hidden-accessible)').each(function () {
                var el = $(this);
                // Lewati Select2 yang dikelola penuh oleh Alpine select2Field atau paginationPerPageSelect
                if (el.closest('[x-data^="select2Field"]').length || el.hasClass('custom-pag-s2-input')) {
                    return;
                }
                // Khusus dropdown bulk-select-wrap gunakan konfigurasi standar aksi massal agar tidak stuck
                if (el.closest('.bulk-select-wrap').length || String(el.attr('id') || '').indexOf('selectBulkAction') !== -1) {
                    el.select2({
                        placeholder: el.data('placeholder') || 'Pilih Aksi Massal...',
                        allowClear: false,
                        width: '100%',
                        dropdownAutoWidth: false,
                        minimumResultsForSearch: Infinity,
                        dropdownCssClass: 'bulk-select-dropdown'
                    });
                    return;
                }

                var isSearch = el.data('search') !== 'off';
                var placeholder = String(el.data('placeholder') || el.attr('placeholder') || 'Pilih...').trim();
                var hasEmptyOption = el.find('option[value=""]').length > 0;
                var canAllowClear = !el.prop('multiple') && Boolean(placeholder) && hasEmptyOption;
                var opts = {
                    placeholder: placeholder,
                    allowClear: canAllowClear,
                    width: '100%',
                    dropdownAutoWidth: false,
                    minimumResultsForSearch: isSearch ? 0 : Infinity
                };
                var modalParent = el.closest('.modal');
                if (modalParent.length) {
                    opts.dropdownParent = modalParent;
                }
                el.select2(opts);

                // Anti-reopen when clicking Clear (X) button
                el.off('.autoHydrateClear')
                    .on('select2:unselecting.autoHydrateClear select2:clearing.autoHydrateClear', function () {
                        el.data('s2-unselecting', true);
                    })
                    .on('select2:opening.autoHydrateClear', function (e) {
                        if (el.data('s2-unselecting')) {
                            el.removeData('s2-unselecting');
                            e.preventDefault();
                        }
                    });
            });
        }

        window.autoHydrateSelect2 = autoHydrateSelect2;

        if (typeof Livewire !== 'undefined') {
            Livewire.hook('morph.updated', function ({ component, el }) {
                requestAnimationFrame(function () {
                    autoHydrateSelect2(el);
                });
            });
        }

        document.addEventListener('livewire:initialized', function () {
            if (typeof Livewire !== 'undefined') {
                Livewire.hook('morph.updated', function ({ component, el }) {
                    requestAnimationFrame(function () {
                        autoHydrateSelect2(el);
                    });
                });
            }
            autoHydrateSelect2();
        });

        document.addEventListener('livewire:navigated', function () {
            autoHydrateSelect2();
        });

        document.addEventListener('DOMContentLoaded', function () {
            autoHydrateSelect2();
        });
    })();

    // Sidebar query synchronization & scroll preservation
    (function () {
        var SCROLL_STORAGE_KEY = 'nk_sidebar_scroll_position';

        function getSidebarScrollEl() {
            var sidebar = document.querySelector('.nk-sidebar-menu');
            if (!sidebar) return null;
            return sidebar.querySelector('.simplebar-content-wrapper') || sidebar;
        }

        function saveSidebarScroll() {
            var scrollEl = getSidebarScrollEl();
            if (scrollEl) {
                sessionStorage.setItem(SCROLL_STORAGE_KEY, scrollEl.scrollTop);
            }
        }

        function restoreSidebarScroll() {
            var sidebar = document.querySelector('.nk-sidebar-menu');
            if (!sidebar) return;

            var scrollEl = getSidebarScrollEl();
            if (!scrollEl) return;

            var savedPos = sessionStorage.getItem(SCROLL_STORAGE_KEY);
            var activeItem = sidebar.querySelector('.nk-menu-item.active.current-page, .nk-menu-link.active, .nk-menu-item.active:not(.has-sub), .nk-menu-item.active');

            if (savedPos !== null) {
                var targetTop = parseInt(savedPos, 10);
                if (!isNaN(targetTop)) {
                    scrollEl.scrollTop = targetTop;
                }
            } else if (activeItem) {
                // Posisi belum tersimpan: scroll container sidebar secara internal tanpa membajak window
                try {
                    var containerRect = scrollEl.getBoundingClientRect();
                    var itemRect = activeItem.getBoundingClientRect();
                    if (itemRect.bottom > containerRect.bottom || itemRect.top < containerRect.top) {
                        var offset = itemRect.top - containerRect.top + scrollEl.scrollTop;
                        scrollEl.scrollTop = Math.max(0, offset - (containerRect.height / 2));
                    }
                } catch (e) {}
            }
        }

        function bindScrollListeners() {
            var scrollEl = getSidebarScrollEl();
            if (scrollEl && !scrollEl._scrollSaveBound) {
                scrollEl.addEventListener('scroll', function () {
                    sessionStorage.setItem(SCROLL_STORAGE_KEY, scrollEl.scrollTop);
                }, { passive: true });
                scrollEl._scrollSaveBound = true;
            }

            // Rekam scrollTop sesaat sebelum navigasi klik link menu
            document.querySelectorAll('.nk-sidebar-menu .nk-menu-link').forEach(function (link) {
                if (!link._scrollSaveBound) {
                    link.addEventListener('click', function () {
                        saveSidebarScroll();
                    });
                    link._scrollSaveBound = true;
                }
            });
        }

        function syncActiveSidebarMenu() {
            try {
                var currentUrl = new URL(window.location.href);
                var curPath = currentUrl.pathname.replace(/\/$/, '');
                var statusParam = currentUrl.searchParams.get('status');
                var modeParam = currentUrl.searchParams.get('mode');

                var sidebar = document.querySelector('.nk-sidebar-menu');
                if (!sidebar) return;

                // Tutup mobile drawer jika masih terbuka setelah navigasi
                var activeSidebar = document.querySelector('.nk-sidebar.nk-sidebar-active');
                if (activeSidebar) {
                    activeSidebar.classList.remove('nk-sidebar-active');
                }
                document.querySelectorAll('.nk-sidebar-overlay').forEach(function (el) { el.remove(); });

                // Amankan scrolling: pastikan body dan html tidak terkunci oleh nav-shown / toggle-shown
                document.body.classList.remove('nav-shown', 'toggle-shown');
                document.body.style.overflow = '';

                var allLinks = sidebar.querySelectorAll('.nk-menu-link');
                var bestMatch = null;
                var bestScore = -1;

                allLinks.forEach(function (link) {
                    var href = link.getAttribute('href');
                    if (!href || href === '#' || href.indexOf('javascript:') === 0) return;

                    var linkUrl;
                    try {
                        linkUrl = new URL(href, window.location.origin);
                    } catch (e) {
                        return;
                    }

                    var linkPath = linkUrl.pathname.replace(/\/$/, '');
                    if (linkPath !== curPath) return;

                    var linkStatus = linkUrl.searchParams.get('status');
                    var linkMode = linkUrl.searchParams.get('mode');

                    var score = 1; // Base path match
                    if (statusParam && linkStatus && decodeURIComponent(linkStatus) === decodeURIComponent(statusParam)) {
                        score = 3;
                    } else if (modeParam && linkMode && decodeURIComponent(linkMode) === decodeURIComponent(modeParam)) {
                        score = 3;
                    } else if (!statusParam && !modeParam && !linkStatus && !linkMode) {
                        score = 2; // Clean path without query params
                    } else if (statusParam && !linkStatus) {
                        score = 0.5;
                    }

                    if (score > bestScore) {
                        bestScore = score;
                        bestMatch = link;
                    }
                });

                // Bersihkan penanda current-page tanpa menghapus status sub-menu yang sengaja dibuka
                sidebar.querySelectorAll('.nk-menu-item.current-page').forEach(function (item) {
                    item.classList.remove('current-page');
                });

                if (bestMatch) {
                    var matchedItem = bestMatch.closest('.nk-menu-item');
                    if (matchedItem) {
                        matchedItem.classList.add('active', 'current-page');

                        // Jika berada di dalam sub-menu, aktifkan parent dan tampilkan list
                        var parentSubMenu = matchedItem.closest('.nk-menu-sub');
                        if (parentSubMenu) {
                            parentSubMenu.style.display = 'block';
                            var parentItem = parentSubMenu.closest('.nk-menu-item.has-sub');
                            if (parentItem) {
                                parentItem.classList.add('active', 'current-page');
                            }
                        }
                    }
                }

                bindScrollListeners();
                restoreSidebarScroll();
            } catch (err) {
                console.error('Sidebar sync error:', err);
            }
        }

        syncActiveSidebarMenu();
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', syncActiveSidebarMenu);
        }
        window.addEventListener('load', function () {
            requestAnimationFrame(syncActiveSidebarMenu);
        });
        document.addEventListener('livewire:navigated', function () {
            requestAnimationFrame(syncActiveSidebarMenu);
        });
        document.addEventListener('livewire:initialized', function () {
            if (typeof Livewire !== 'undefined') {
                Livewire.hook('morph.updated', function () {
                    bindScrollListeners();
                    restoreSidebarScroll();
                });
            }
        });
    })();

    /**
     * Global Livewire-Proof Delegated Supervisor for Sidebar Toggles (Mobile & Desktop Compact)
     * Solves: Mobile hamburger button and desktop compact button becoming unresponsive after Livewire wire:navigate morphs the header.
     */
    (function () {
        if (window._sidebarToggleSupervisorBound) return;
        window._sidebarToggleSupervisorBound = true;

        function closeMobileSidebar(targetName) {
            targetName = targetName || 'sidebarMenu';
            var sidebar = document.querySelector('.nk-sidebar[data-content="' + targetName + '"]') || document.querySelector('.nk-sidebar');
            if (sidebar) {
                sidebar.classList.remove('nk-sidebar-active');
            }
            document.querySelectorAll('.nk-nav-toggle[data-target="' + targetName + '"], .nk-nav-toggle').forEach(function (btn) {
                btn.classList.remove('toggle-active');
            });
            document.querySelectorAll('.nk-sidebar-overlay').forEach(function (el) {
                el.remove();
            });
            document.body.classList.remove('nav-shown', 'toggle-shown');
            document.body.style.removeProperty('overflow');
            document.body.style.removeProperty('overflow-y');
        }

        function openMobileSidebar(targetName) {
            targetName = targetName || 'sidebarMenu';
            var sidebar = document.querySelector('.nk-sidebar[data-content="' + targetName + '"]') || document.querySelector('.nk-sidebar');
            if (!sidebar) return;

            sidebar.classList.add('nk-sidebar-active');
            document.querySelectorAll('.nk-nav-toggle[data-target="' + targetName + '"]').forEach(function (btn) {
                btn.classList.add('toggle-active');
            });
            document.body.classList.add('nav-shown');

            // Manage overlay backdrop
            var existingOverlay = document.querySelector('.nk-sidebar-overlay[data-target="' + targetName + '"]');
            if (!existingOverlay) {
                var overlay = document.createElement('div');
                overlay.className = 'nk-sidebar-overlay';
                overlay.setAttribute('data-target', targetName);
                if (sidebar.parentNode) {
                    sidebar.parentNode.insertBefore(overlay, sidebar.nextSibling);
                } else {
                    document.body.appendChild(overlay);
                }
            }
        }

        function toggleMobileSidebar(targetName) {
            targetName = targetName || 'sidebarMenu';
            var sidebar = document.querySelector('.nk-sidebar[data-content="' + targetName + '"]') || document.querySelector('.nk-sidebar');
            if (!sidebar) return;

            if (sidebar.classList.contains('nk-sidebar-active')) {
                closeMobileSidebar(targetName);
            } else {
                openMobileSidebar(targetName);
            }
        }

        function toggleCompactSidebar(targetName) {
            targetName = targetName || 'sidebarMenu';
            var sidebar = document.querySelector('.nk-sidebar[data-content="' + targetName + '"]') || document.querySelector('.nk-sidebar');
            if (!sidebar) return;

            var willBeCompact = !sidebar.classList.contains('is-compact');
            sidebar.classList.toggle('is-compact', willBeCompact);
            document.querySelectorAll('.nk-nav-compact[data-target="' + targetName + '"]').forEach(function (btn) {
                btn.classList.toggle('compact-active', willBeCompact);
            });
        }

        // Delegated capture listener on document - intercepts before any stale/legacy element listeners
        document.addEventListener('click', function (e) {
            // 1. Mobile toggle button (.nk-nav-toggle)
            var navToggle = e.target.closest('.nk-nav-toggle');
            if (navToggle) {
                e.preventDefault();
                e.stopPropagation();
                e.stopImmediatePropagation();
                var target = navToggle.getAttribute('data-target') || 'sidebarMenu';
                toggleMobileSidebar(target);
                return;
            }

            // 2. Desktop compact button (.nk-nav-compact)
            var compactToggle = e.target.closest('.nk-nav-compact');
            if (compactToggle) {
                e.preventDefault();
                e.stopPropagation();
                e.stopImmediatePropagation();
                var target = compactToggle.getAttribute('data-target') || 'sidebarMenu';
                toggleCompactSidebar(target);
                return;
            }

            // 3. Mobile sidebar overlay click (.nk-sidebar-overlay)
            var overlay = e.target.closest('.nk-sidebar-overlay');
            if (overlay) {
                e.preventDefault();
                e.stopPropagation();
                e.stopImmediatePropagation();
                var target = overlay.getAttribute('data-target') || 'sidebarMenu';
                closeMobileSidebar(target);
                return;
            }

            // 4. Click outside mobile drawer when active (close on backdrop/outside click)
            var activeSidebar = document.querySelector('.nk-sidebar.nk-sidebar-active');
            if (activeSidebar && !e.target.closest('.nk-sidebar') && !e.target.closest('.nk-nav-toggle')) {
                closeMobileSidebar();
                return;
            }

            // 5. Clicking a navigation link inside mobile sidebar (auto-close mobile drawer on navigation)
            if (activeSidebar) {
                var menuLink = e.target.closest('.nk-sidebar .nk-menu-link:not(.nk-menu-toggle)');
                if (menuLink) {
                    closeMobileSidebar();
                }
            }
        }, true);

        // Auto close mobile drawer on screen resize if viewport expands to desktop
        window.addEventListener('resize', function () {
            if (window.innerWidth >= 1200) {
                var activeSidebar = document.querySelector('.nk-sidebar.nk-sidebar-active');
                if (activeSidebar || document.querySelector('.nk-sidebar-overlay')) {
                    closeMobileSidebar();
                }
            }
        });

        // Auto close mobile drawer on Livewire SPA navigation
        document.addEventListener('livewire:navigating', function () {
            closeMobileSidebar();
        });
        document.addEventListener('livewire:navigated', function () {
            closeMobileSidebar();
        });
    })();
</script>
