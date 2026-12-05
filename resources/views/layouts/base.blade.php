@php
    $rawTheme = request()->cookie('trezo_theme')
        ?: request()->cookie('dashlite_theme')
        ?: request()->cookie('app_theme')
        ?: ($_COOKIE['trezo_theme'] ?? $_COOKIE['dashlite_theme'] ?? $_COOKIE['app_theme'] ?? null);

    if ($rawTheme && !in_array($rawTheme, ['dark', 'light'])) {
        try {
            $decrypted = app('encrypter')->decrypt($rawTheme, false);
            if (is_string($decrypted)) {
                if (str_contains($decrypted, '|')) {
                    $decrypted = explode('|', $decrypted, 2)[1] ?? $decrypted;
                }
                if (in_array($decrypted, ['dark', 'light'])) {
                    $rawTheme = $decrypted;
                }
            }
        } catch (\Throwable $e) {}
    }

    $isDark = ($rawTheme === 'dark');
    $rawSkin = strtolower((string) \App\Models\WebSettings::get('theme_skin', 'blue'));
    $appSkin = in_array($rawSkin, ['blue', 'emerald', 'indigo', 'slate'], true) ? $rawSkin : 'blue';
    $appIconPath = (string) \App\Models\WebSettings::get('app_icon', 'assets/images/logo-default.svg');
    $appIconExt = strtolower(pathinfo((string) strtok($appIconPath, '?#'), PATHINFO_EXTENSION));
    $appIconMime = match ($appIconExt) {
        'png' => 'image/png',
        'webp' => 'image/webp',
        'jpg', 'jpeg' => 'image/jpeg',
        default => 'image/svg+xml',
    };
    $appNameShort = (string) \App\Models\WebSettings::get('app_name_short', config('app.name'));
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
      class="{{ $isDark ? 'dark-mode' : '' }}"
      data-theme="{{ $isDark ? 'dark' : 'light' }}"
      data-bs-theme="{{ $isDark ? 'dark' : 'light' }}"
      data-app-skin="{{ $appSkin }}"
      style="{{ $isDark ? 'color-scheme: dark;' : 'color-scheme: light;' }}">

<head>
    <!-- Critical Anti-FOUC & Dark Mode Zero-Flicker Synchronous Bootstrapper -->
    <script @nonce>
        (function() {
            try {
                var stored = localStorage.getItem('app_theme') || localStorage.getItem('trezo_theme') || localStorage.getItem('dashlite_theme') || localStorage.getItem('theme');
                var isDark = stored === 'dark' || (!stored && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
                var doc = document.documentElement;
                if (isDark) {
                    doc.classList.add('dark-mode');
                    doc.setAttribute('data-theme', 'dark');
                    doc.setAttribute('data-bs-theme', 'dark');
                    doc.style.colorScheme = 'dark';
                    document.cookie = 'trezo_theme=dark; path=/; max-age=31536000; SameSite=Lax';
                    document.cookie = 'dashlite_theme=dark; path=/; max-age=31536000; SameSite=Lax';
                    document.cookie = 'app_theme=dark; path=/; max-age=31536000; SameSite=Lax';
                } else if (stored === 'light') {
                    doc.classList.remove('dark-mode');
                    doc.setAttribute('data-theme', 'light');
                    doc.setAttribute('data-bs-theme', 'light');
                    doc.style.colorScheme = 'light';
                    document.cookie = 'trezo_theme=light; path=/; max-age=31536000; SameSite=Lax';
                    document.cookie = 'dashlite_theme=light; path=/; max-age=31536000; SameSite=Lax';
                    document.cookie = 'app_theme=light; path=/; max-age=31536000; SameSite=Lax';
                }

                // Immediately synchronize body attributes as early as possible
                var syncBody = function() {
                    if (document.body) {
                        if (doc.classList.contains('dark-mode')) {
                            document.body.classList.add('dark-mode');
                            document.body.setAttribute('data-theme', 'dark');
                            document.body.setAttribute('data-bs-theme', 'dark');
                        } else {
                            document.body.classList.remove('dark-mode');
                            document.body.setAttribute('data-theme', 'light');
                            document.body.setAttribute('data-bs-theme', 'light');
                        }
                    }
                };
                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', syncBody, { once: true });
                } else {
                    syncBody();
                }
            } catch (e) {}
        })();
    </script>
    <meta charset="utf-8">
    <link rel="apple-touch-icon" sizes="76x76"
        href="{{ asset($appIconPath) }}">
    <link rel="icon" type="{{ $appIconMime }}"
        href="{{ asset($appIconPath) }}">
    <meta name="author" content="{{ config('platform.name', 'ProjectStarter') }}">
    <meta name="description" content="{{ $appNameShort }}">
    <meta http-equiv="X-UA-Compatible" content="IE=edge,chrome=1" />
    <!-- Page Title  -->
    <title>{{ $appNameShort }} | {{ $title ?? '' }}</title>
    <meta name="viewport" id="viewport-meta"
        content="width=device-width, initial-scale=1.0, maximum-scale=5.0, viewport-fit=cover, interactive-widget=overlays-content" />
   
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="broadcast-connection" content="{{ config('broadcasting.default', 'null') }}">
    <!-- Styles -->
    {{-- @include('partials.styles') --}}

    @vite(['resources/css/app.css', 'resources/css/vendor.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css" integrity="sha384-RkASv+6KfBMW9eknReJIJ6b3UnjKOKC5bOUaNgIY778NFbQ8MtWq9Lr/khUgqtTt" crossorigin="anonymous" />



    {{-- @filepondScripts --}}
    @stack('styles')
    
    <!-- Critical Anti-FOUC, Layout Shift Elimination & Smooth Morphing -->
    <style id="anti-fouc-critical" @nonce>
        /* Critical Anti-FOUC Root Background to prevent white flash before paint */
        html.dark-mode,
        html[data-theme="dark"],
        body.dark-mode,
        body[data-theme="dark"],
        .dark-mode .nk-app-root,
        .dark-mode .nk-main,
        .dark-mode .nk-wrap,
        .dark-mode .nk-content {
            background-color: #141c26 !important;
            color-scheme: dark !important;
        }

        [x-cloak] {
            display: none !important;
        }

        /* Document & Layout Root Scrollability Guarantee */
        html {
            overflow-x: hidden !important;
            overflow-y: auto !important;
            min-height: 100vh !important;
        }

        body {
            overflow-x: hidden !important;
            overflow-y: auto !important;
            min-height: 100vh !important;
        }

        /* Anti-Lockup: Ensure body scroll is NEVER suppressed by nav-shown, toggle-shown, or swal2 across ALL screen sizes */
        body.nav-shown,
        body.toggle-shown,
        body.swal2-shown,
        html.swal2-shown {
            overflow-y: auto !important;
            overflow-x: hidden !important;
            height: auto !important;
        }

        /* Only genuine open modals may suppress background scrolling */
        body.modal-open:not(:has(.modal.show)):not(:has([data-app-modal][data-modal-open="true"])) {
            overflow-y: auto !important;
            overflow-x: hidden !important;
        }

        .nk-sidebar-menu,
        .nk-sidebar-content,
        .simplebar-content-wrapper {
            overscroll-behavior: contain !important;
        }

        /* Critical Sidebar & Header Layout Stability (Anti-CLS & Anti-FOUC) */
        .nk-sidebar {
            width: 320px;
        }

        [x-persist="sidebar"] {
            display: contents;
        }

        @media (min-width: 1200px) {
            [x-persist="sidebar"] + .nk-wrap,
            [x-persist="sidebar"] ~ .nk-wrap {
                padding-left: 320px;
                transition: padding 450ms ease;
            }

            [x-persist="sidebar"] + .nk-wrap > .nk-header-fixed,
            [x-persist="sidebar"] ~ .nk-wrap > .nk-header-fixed {
                left: 320px;
                transition: left 450ms ease;
            }

            [x-persist="sidebar"]:has(.is-compact) + .nk-wrap,
            [x-persist="sidebar"]:has(.is-compact) ~ .nk-wrap {
                padding-left: 76px;
            }

            [x-persist="sidebar"]:has(.is-compact) + .nk-wrap > .nk-header-fixed,
            [x-persist="sidebar"]:has(.is-compact) ~ .nk-wrap > .nk-header-fixed {
                left: 76px;
            }
        }

        /* Global Z-Index Layering Guarantee: Top Header & Sidebar ALWAYS stay above scrolled page content */
        .nk-header,
        .nk-header.nk-header-fixed {
            z-index: 1035 !important;
        }

        .nk-sidebar.nk-sidebar-fixed {
            z-index: 1036 !important;
        }

        @media (max-width: 1199.98px) {
            .nk-sidebar.nk-sidebar-fixed.nk-sidebar-active {
                z-index: 1045 !important;
            }
        }

        .exec-header-wrap {
            z-index: 25 !important;
        }

        .exec-header-wrap .exec-more-dropdown .dropdown-menu {
            z-index: 1030 !important;
        }

        /* Global Layman-Friendly Tooltip Hint & Modern Dual-Theme Tooltip Bubble */
        .app-tooltip-hint {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 18px;
            height: 18px;
            border-radius: 999px;
            font-size: 11px;
            line-height: 1;
            color: #64748b;
            background-color: #f1f5f9;
            border: 1px solid #e2e8f0;
            cursor: help;
            vertical-align: middle;
            flex-shrink: 0;
            transition: background-color 0.16s ease, color 0.16s ease, border-color 0.16s ease, transform 0.16s ease;
        }

        .app-tooltip-hint:hover,
        .app-tooltip-hint:focus-visible {
            background-color: #4f46e5;
            border-color: #4f46e5;
            color: #ffffff;
            transform: scale(1.08);
            outline: none;
        }

        .app-tooltip-hint.is-on-dark,
        .exec-hero-card .app-tooltip-hint {
            background-color: rgba(255, 255, 255, 0.16) !important;
            border-color: rgba(255, 255, 255, 0.28) !important;
            color: #ffffff !important;
        }

        .app-tooltip-hint.is-on-dark:hover,
        .exec-hero-card .app-tooltip-hint:hover {
            background-color: rgba(255, 255, 255, 0.3) !important;
            border-color: #ffffff !important;
        }

        .dark-mode .app-tooltip-hint:not(.is-on-dark),
        [data-theme="dark"] .app-tooltip-hint:not(.is-on-dark),
        [data-bs-theme="dark"] .app-tooltip-hint:not(.is-on-dark),
        html.dark-mode .app-tooltip-hint:not(.is-on-dark),
        body.dark-mode .app-tooltip-hint:not(.is-on-dark) {
            background-color: #1e293b;
            border-color: #334155;
            color: #94a3b8;
        }

        .dark-mode .app-tooltip-hint:not(.is-on-dark):hover,
        [data-theme="dark"] .app-tooltip-hint:not(.is-on-dark):hover,
        [data-bs-theme="dark"] .app-tooltip-hint:not(.is-on-dark):hover,
        html.dark-mode .app-tooltip-hint:not(.is-on-dark):hover,
        body.dark-mode .app-tooltip-hint:not(.is-on-dark):hover {
            background-color: #3b82f6;
            border-color: #3b82f6;
            color: #ffffff;
        }

        .tooltip {
            z-index: 1099 !important;
        }

        .tooltip .tooltip-inner {
            max-width: 290px;
            padding: 7px 12px;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 500;
            line-height: 1.45;
            background-color: #0f172a;
            color: #f8fafc;
            border: 1px solid rgba(148, 163, 184, 0.26);
            box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.45);
            text-align: left;
        }

        .nk-sidebar-element.nk-sidebar-head {
            display: flex !important;
            align-items: center !important;
            justify-content: space-between !important;
            height: 64px !important;
            min-height: 64px !important;
            max-height: 64px !important;
            padding: 0.85rem 1.15rem !important;
            flex-shrink: 0 !important;
            box-sizing: border-box !important;
            overflow: hidden !important;
        }

        .nk-sidebar-brand {
            position: relative !important;
            flex-shrink: 0 !important;
            display: flex !important;
            align-items: center !important;
            height: 38px !important;
            max-height: 38px !important;
        }

        .nk-sidebar-logo,
        .logo-link {
            display: inline-flex !important;
            align-items: center !important;
            height: 38px !important;
            max-height: 38px !important;
            text-decoration: none !important;
        }

        .app-logo-full,
        .logo-img {
            display: block !important;
            height: 38px !important;
            max-height: 38px !important;
            width: auto !important;
            max-width: 160px !important;
            object-fit: contain !important;
            position: static !important;
            transform: none !important;
            opacity: 1 !important;
        }

        .app-logo-icon {
            display: none !important;
            height: 26px !important;
            max-height: 26px !important;
            width: auto !important;
        }

        /* Strict Dark/Light Mode Logo Rendering Isolation */
        html.dark-mode .app-logo-full.logo-light,
        html[data-theme="dark"] .app-logo-full.logo-light,
        body.dark-mode .app-logo-full.logo-light,
        body[data-theme="dark"] .app-logo-full.logo-light {
            display: none !important;
        }

        html:not(.dark-mode):not([data-theme="dark"]) .app-logo-full.logo-dark,
        body:not(.dark-mode):not([data-theme="dark"]) .app-logo-full.logo-dark {
            display: none !important;
        }

        /* Stable Icon Dimensions */
        .nk-menu-icon {
            width: 24px !important;
            min-width: 24px !important;
            height: 24px !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            flex-shrink: 0 !important;
        }

        .nk-menu-icon .icon {
            font-size: 1.15rem !important;
            line-height: 1 !important;
        }

        /* Anti-FOUC: Sembunyikan elemen native select2 sebelum terinisialisasi */
        select.js-select2:not(.select2-hidden-accessible) {
            opacity: 0 !important;
            position: absolute !important;
            pointer-events: none !important;
            height: 0 !important;
            width: 0 !important;
        }

        /* Stabilkan wrapper bulk action & pagination select */
        .bulk-select-wrap {
            min-height: 36px;
            position: relative;
        }

        .bulk-select-wrap:not(:has(.select2-container))::before {
            content: 'Memuat opsi...';
            display: flex;
            align-items: center;
            height: 36px;
            padding: 0 12px;
            font-size: 13px;
            color: #94a3b8;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
        }

        .pagination-goto-wrap {
            min-width: 70px;
            height: 32px;
            position: relative;
        }

        .pagination-goto-wrap:not(:has(.select2-container))::before {
            content: '';
            display: block;
            width: 70px;
            height: 32px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
        }

        .dark-mode .bulk-select-wrap:not(:has(.select2-container))::before,
        [data-theme="dark"] .bulk-select-wrap:not(:has(.select2-container))::before,
        [data-bs-theme="dark"] .bulk-select-wrap:not(:has(.select2-container))::before,
        html.dark-mode .bulk-select-wrap:not(:has(.select2-container))::before,
        body.dark-mode .bulk-select-wrap:not(:has(.select2-container))::before,
        .dark-mode .pagination-goto-wrap:not(:has(.select2-container))::before,
        [data-theme="dark"] .pagination-goto-wrap:not(:has(.select2-container))::before,
        [data-bs-theme="dark"] .pagination-goto-wrap:not(:has(.select2-container))::before,
        html.dark-mode .pagination-goto-wrap:not(:has(.select2-container))::before,
        body.dark-mode .pagination-goto-wrap:not(:has(.select2-container))::before {
            background: #192534;
            border-color: #2b3d52;
            color: #94a3b8;
        }

        /* Livewire Table Smooth Morphing & Loading State */
        .table-loading-state {
            opacity: 0.55 !important;
            pointer-events: none !important;
            transition: opacity 0.25s cubic-bezier(0.16, 1, 0.3, 1) !important;
            filter: grayscale(15%) !important;
        }

        /* Micro Top Progress Bar (Sleek Indikator Navigasi / Pagination) */
        .table-micro-progress {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, #6366f1, #3b82f6, #6366f1);
            background-size: 200% 100%;
            animation: tableProgressAnim 1.2s infinite ease-in-out;
            z-index: 15;
            border-top-left-radius: 12px;
            border-top-right-radius: 12px;
        }

        @keyframes tableProgressAnim {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }

        /* Stabilkan tinggi tabel saat data dimuat */
        .table-min-height-card {
            min-height: 220px;
            position: relative;
        }
        @media (min-width: 768px) {
            .table-min-height-card {
                min-height: 380px;
            }
        }
    </style>

    @livewireStyles
    {!! ToastMagic::styles() !!}

</head>

<body class="nk-body bg-lighter npc-default has-sidebar {{ $isDark ? 'dark-mode' : '' }}"
      x-data="globalAppScope"
      data-theme="{{ $isDark ? 'dark' : 'light' }}"
      data-bs-theme="{{ $isDark ? 'dark' : 'light' }}"
      data-app-skin="{{ $appSkin }}">
    {{-- @include('partials.preloader') --}}
    <div class="nk-app-root">
        <div class="nk-main ">
            @persist('sidebar')
                <livewire:partials.sidebar />
            @endpersist
            <div class="nk-wrap d-flex flex-column min-vh-100">
                @include('partials.header')
                <div class="nk-content flex-grow-1 d-flex flex-column">
                    <div class="container-fluid flex-grow-1 d-flex flex-column">
                        <div class="nk-content-inner flex-grow-1 d-flex flex-column">
                            @auth
                                <livewire:platform.announcements.announcement-banner />
                            @endauth
                            {{ $slot }}
                        </div>
                    </div>
                </div>
                @include('partials.footer')
            </div>
        </div>
    </div>
    @auth
        @persist('scheduler-task-dock')
            <livewire:platform.task-queue.global-scheduler-task-dock />
        @endpersist
        @persist('command-palette')
            <livewire:platform.search.global-command-palette />
        @endpersist
    @endauth
    @persist('smart-nav-modal')
        <x-custom.modal.navigation-confirmation />
    @endpersist
    <script @nonce>
        window.__i18n = {!! json_encode(__('common.js'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!};
    </script>
    @livewireScripts
    @include('partials.scripts')
    @stack('modals')
    @stack('scripts')
    {!! \App\Platform\Security\CspNonceService::renderWithNonce(ToastMagic::scripts()) !!}
    <script @nonce>
        (function() {
            function purgeOrphanedBackdrops() {
                var visibleModal = document.querySelector(
                    '.modal.show:not([style*="display: none"]), ' +
                    '.modal.d-block:not([style*="display: none"]), ' +
                    '[data-app-modal][data-modal-open="true"]'
                );

                if (!visibleModal) {
                    document.querySelectorAll('.modal-backdrop').forEach(function(el) {
                        el.remove();
                    });
                    if (document.body.classList.contains('modal-open')) {
                        document.body.classList.remove('modal-open');
                    }
                    document.body.classList.remove('swal2-shown', 'swal2-height-auto');
                    document.body.style.removeProperty('overflow');
                    document.body.style.removeProperty('overflow-y');
                    document.body.style.overflow = '';
                    document.body.style.overflowY = '';
                    document.body.style.paddingRight = '';

                    if (document.documentElement) {
                        document.documentElement.classList.remove('modal-open', 'swal2-shown', 'swal2-height-auto');
                        document.documentElement.style.removeProperty('overflow');
                        document.documentElement.style.removeProperty('overflow-y');
                        document.documentElement.style.overflow = '';
                        document.documentElement.style.overflowY = '';
                    }

                    // Amankan scrolling body di semua ukuran layar (Desktop, Tablet, Mobile)
                    if (!document.querySelector('.nk-sidebar.nk-sidebar-active')) {
                        document.body.classList.remove('nav-shown', 'toggle-shown');
                        document.querySelectorAll('.nk-sidebar-overlay').forEach(function(el) {
                            el.remove();
                        });
                    }
                }
            }
            window.purgeOrphanedBackdrops = purgeOrphanedBackdrops;

            document.addEventListener('DOMContentLoaded', purgeOrphanedBackdrops);
            document.addEventListener('livewire:navigated', purgeOrphanedBackdrops);
            window.addEventListener('hidden.bs.modal', purgeOrphanedBackdrops);
            window.addEventListener('resize', purgeOrphanedBackdrops);
            window.addEventListener('popstate', purgeOrphanedBackdrops);
            window.addEventListener('pageshow', purgeOrphanedBackdrops);

            // Active Self-Healing Wheel & Touch: If user scrolls/touches window and no modal is active, guarantee body is unlocked
            window.addEventListener('wheel', function() {
                if (!document.querySelector('.modal.show:not([style*="display: none"]), [data-app-modal][data-modal-open="true"]')) {
                    if (document.body.style.overflow === 'hidden' || document.documentElement.style.overflow === 'hidden' || document.body.classList.contains('modal-open')) {
                        purgeOrphanedBackdrops();
                    }
                }
            }, { passive: true });

            if (typeof Livewire !== 'undefined') {
                Livewire.hook('morph.updated', purgeOrphanedBackdrops);
                Livewire.hook('commit', purgeOrphanedBackdrops);
            } else {
                document.addEventListener('livewire:init', function() {
                    Livewire.hook('morph.updated', purgeOrphanedBackdrops);
                    Livewire.hook('commit', purgeOrphanedBackdrops);
                });
            }
        })();
    </script>
</body>

</html>
