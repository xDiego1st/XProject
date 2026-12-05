<script @nonce src="{{ url('/assets/js/bundle.js') }}" data-navigate-once></script>
<script @nonce src="{{ url('/assets/js/scripts.js') }}?v={{ filemtime(public_path('assets/js/scripts.js')) }}" data-navigate-once></script>
<script @nonce src="{{ url('/assets/js/sidebar-menu.js') }}?v={{ filemtime(public_path('assets/js/sidebar-menu.js')) }}" data-navigate-once></script>
<script @nonce src="{{ url('/assets/js/dragdrop.js') }}" data-navigate-once></script>
<script @nonce src="{{ url('/assets/js/rangeslider.min.js') }}" data-navigate-once></script>
<script @nonce src="{{ url('/assets/js/quill.min.js') }}" data-navigate-once></script>
{{-- <script @nonce src="{{ url('/assets/js/data-table.js') }}"></script> --}}
<script @nonce src="{{ url('/assets/js/prism.js') }}" data-navigate-once></script>
<script @nonce src="{{ url('/assets/js/clipboard.min.js') }}" data-navigate-once></script>
<script @nonce src="{{ url('/assets/js/feather.min.js') }}" data-navigate-once></script>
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
{{-- <script @nonce src="{{ url('/assets/js/echarts.js') }}"></script> --}}
<script @nonce src="{{ url('/assets/js/swiper-bundle.min.js') }}" data-navigate-once></script>
<script @nonce src="{{ url('/assets/js/fullcalendar.main.js') }}" data-navigate-once></script>
<script @nonce src="{{ url('/assets/js/jsvectormap.min.js') }}" data-navigate-once></script>
<script @nonce src="{{ url('/assets/js/world-merc.js') }}" data-navigate-once></script>
<script @nonce src="{{ url('/assets/js/moment.min.js') }}" data-navigate-once></script>
<script @nonce src="{{ url('/assets/js/lightpick.js') }}" data-navigate-once></script>
{{-- custom/apexcharts.js is unused template demo code --}}
<script @nonce src="{{ url('/assets/js/custom/echarts.js') }}" data-navigate-once></script>
<script @nonce src="{{ url('/assets/js/custom/custom.js') }}?v={{ filemtime(public_path('assets/js/custom/custom.js')) }}" data-navigate-once></script>
<script @nonce src="{{ url('/assets/js/custom/custom-scripts.js') }}?v={{ filemtime(public_path('assets/js/custom/custom-scripts.js')) }}" data-navigate-once></script>
<script @nonce src="{{ asset('assets/js/libs/editors/summernote.js') }}" data-navigate-once></script>
<script @nonce src="{{ asset('assets/js/editors.js') }}" data-navigate-once></script>
<script @nonce src="{{ asset('assets/js/libs/editors/tinymce.js') }}" data-navigate-once></script>
<script @nonce src="{{ asset('assets/js/libs/editors/quill.js') }}" data-navigate-once></script>
<script @nonce src="{{ asset('assets/js/example-sweetalert.js') }}" data-navigate-once></script>

<script @nonce src="{{ asset('assets/js/charts/chart-ecommerce.js') }}" data-navigate-once></script>
<!-- MapLibre GL & MapPickerV2 Core Scripts -->
<script @nonce src="{{ asset('assets/vendor/maplibre/maplibre-gl.js') }}" data-navigate-once></script>
<script @nonce src="{{ asset('assets/vendor/maplibre/map-picker-v2.js') }}?v={{ file_exists(public_path('assets/vendor/maplibre/map-picker-v2.js')) ? filemtime(public_path('assets/vendor/maplibre/map-picker-v2.js')) : '1.0' }}" data-navigate-once></script>
<script @nonce src="https://cdn.jsdelivr.net/npm/flatpickr" data-navigate-once></script>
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
     * Global Helper for SweetAlert Confirmations
     * Supports both:
     * 1. CSP-Safe Signature: confirmAction($wire, 'method', arg, message, isDanger)
     * 2. Callback Signature (outside Blade attributes): swalConfirm(callback, message, isDanger)
     */
    window.confirmAction = function(wire, method, arg = null, message = 'Yakin ingin melanjutkan tindakan ini?', isDanger = true) {
        if (typeof Swal === 'undefined') {
            if (confirm(message)) {
                if (arg !== undefined && arg !== null) {
                    Array.isArray(arg) ? wire[method](...arg) : wire[method](arg);
                } else {
                    wire[method]();
                }
            }
            return;
        }

        Swal.fire({
            title: 'Apakah Anda Yakin?',
            text: message,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: isDanger ? 'Ya, Hapus' : 'Ya, Lanjutkan',
            cancelButtonText: 'Batal',
            customClass: {
                confirmButton: isDanger ? 'btn btn-danger' : 'btn btn-primary',
                cancelButton: 'btn btn-light ms-1'
            },
            buttonsStyling: false
        }).then(function(result) {
            if (result.isConfirmed) {
                if (arg !== undefined && arg !== null) {
                    Array.isArray(arg) ? wire[method](...arg) : wire[method](arg);
                } else {
                    wire[method]();
                }
            }
        });
    };

    window.swalConfirmAction = window.confirmAction;

    window.swalConfirm = function(target, message = 'Yakin ingin melanjutkan tindakan ini?', isDanger = true, extraMessage = '', extraIsDanger = true) {
        if (typeof target === 'function') {
            if (typeof Swal === 'undefined') {
                if (confirm(message)) target();
                return;
            }
            Swal.fire({
                title: 'Apakah Anda Yakin?',
                text: message,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: isDanger ? 'Ya, Hapus' : 'Ya, Lanjutkan',
                cancelButtonText: 'Batal',
                customClass: {
                    confirmButton: isDanger ? 'btn btn-danger' : 'btn btn-primary',
                    cancelButton: 'btn btn-light ms-1'
                },
                buttonsStyling: false
            }).then(function(result) {
                if (result.isConfirmed) {
                    target();
                }
            });
        } else if (target && typeof target === 'object' && typeof message === 'string') {
            window.confirmAction(target, message, isDanger, extraMessage || 'Yakin ingin melanjutkan tindakan ini?', extraIsDanger);
        }
    };

    window.confirmBulkAction = function(wire, message = 'Yakin ingin memproses data yang dipilih?') {
        if (wire && wire.bulkAction) {
            window.confirmAction(wire, 'bulkButton', null, message, true);
        } else if (wire && typeof wire.bulkButton === 'function') {
            wire.bulkButton();
        }
    };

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
     * Global Tooltip Anti-Stuck & Lifecycle Supervisor
     * Prevents tooltips from freezing/sticking on buttons, touch taps, Livewire DOM updates, and modal popups.
     */
    (function () {
        function purgeTooltips() {
            try {
                if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
                    document.querySelectorAll('[data-bs-toggle="tooltip"], [data-toggle="tooltip"], .btn-tooltip').forEach(function (el) {
                        var inst = bootstrap.Tooltip.getInstance(el);
                        if (inst) {
                            try { inst.hide(); } catch (err) {}
                        }
                    });
                }
                // Purge any orphaned tooltip elements lingering in the body
                document.querySelectorAll('.tooltip').forEach(function (tip) {
                    tip.remove();
                });
            } catch (e) {}
        }

        function safeInitTooltips(root) {
            try {
                if (typeof bootstrap === 'undefined' || !bootstrap.Tooltip) return;
                var scope = root || document;
                var list = scope.querySelectorAll('[data-bs-toggle="tooltip"], [data-toggle="tooltip"], .btn-tooltip');
                list.forEach(function (el) {
                    bootstrap.Tooltip.getOrCreateInstance(el, {
                        container: 'body',
                        trigger: 'hover', // Crucial: avoid 'focus' trigger so clicks/taps never keep the tooltip stuck
                        boundary: 'clippingParents'
                    });
                });
            } catch (e) {}
        }

        window.purgeAllTooltips = purgeTooltips;
        window.safeInitTooltips = safeInitTooltips;

        // 1. Immediately dismiss tooltip and blur button when clicking or tapping ANY button/link/trigger
        document.addEventListener('click', function (e) {
            var trigger = e.target.closest('[data-bs-toggle="tooltip"], [data-toggle="tooltip"], .btn-tooltip, button, a.btn');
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
            // Ensure no visible tooltip lingers after a click
            document.querySelectorAll('.tooltip.show').forEach(function (tip) {
                tip.remove();
            });
        }, true);

        // 2. Mobile touch auto-dismiss: if touched anywhere, purge visible tooltips shortly
        document.addEventListener('touchstart', function (e) {
            var isInsideTooltip = e.target.closest('.tooltip');
            if (!isInsideTooltip) {
                setTimeout(function () {
                    document.querySelectorAll('.tooltip').forEach(function (tip) {
                        tip.remove();
                    });
                }, 1500);
            }
        }, { passive: true });

        // 3. Purge tooltips when SweetAlert or Bootstrap Modal opens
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
                                purgeTooltips();
                            }
                        });
                    }
                });
            });
            observer.observe(document.body, { childList: true });
        }

        // 4. Livewire hooks to eliminate orphan tooltips during DOM morphing
        if (typeof Livewire !== 'undefined') {
            Livewire.hook('commit', function () {
                purgeTooltips();
            });
            Livewire.hook('morph.updating', function () {
                purgeTooltips();
            });
            Livewire.hook('morph.updated', function () {
                safeInitTooltips();
            });
        }
        document.addEventListener('livewire:initialized', function () {
            if (typeof Livewire !== 'undefined') {
                Livewire.hook('commit', function () {
                    purgeTooltips();
                });
                Livewire.hook('morph.updating', function () {
                    purgeTooltips();
                });
                Livewire.hook('morph.updated', function () {
                    safeInitTooltips();
                });
            }
            safeInitTooltips();
        });

        document.addEventListener('livewire:navigated', function () {
            purgeTooltips();
            safeInitTooltips();
        });

        document.addEventListener('DOMContentLoaded', function () {
            safeInitTooltips();
        });

        window.addEventListener('load', function () {
            safeInitTooltips();
        });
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
                // Khusus dropdown bulk-select-wrap gunakan konfigurasi standar aksi massal agar tidak stuck
                if (el.closest('.bulk-select-wrap').length) {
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

                var isSearch = el.data('search') === 'on';
                var placeholder = el.data('placeholder') || el.attr('placeholder') || 'Pilih...';
                el.select2({
                    placeholder: placeholder,
                    allowClear: Boolean(placeholder),
                    width: '100%',
                    dropdownAutoWidth: false,
                    minimumResultsForSearch: isSearch ? 0 : Infinity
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
