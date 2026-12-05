@php
    $theme = $error['theme'];
    $isDark = (bool) ($error['isDarkCookie'] ?? false);
    $inlineCssPath = resource_path('css/errors.css');
    $errorStylesheet = is_file($inlineCssPath) ? (string) file_get_contents($inlineCssPath) : '';
    $homeHref = '/';
    try {
        $homeHref = \Illuminate\Support\Facades\Route::has('home') ? route('home') : url('/');
    } catch (\Throwable) {
        $homeHref = '/';
    }
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
      class="{{ $isDark ? 'dark-mode' : '' }}"
      data-theme="{{ $isDark ? 'dark' : 'light' }}"
      data-bs-theme="{{ $isDark ? 'dark' : 'light' }}"
      style="{{ $isDark ? 'color-scheme: dark;' : 'color-scheme: light;' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, viewport-fit=cover, interactive-widget=overlays-content">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $error['status'] }} {{ $error['label'] }} — {{ $error['appName'] }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('assets/images/logo-default.svg') }}">

    {{-- Synchronous Zero-FOUC Theme Bootstrapper synchronized with ProjectStarter theme cookies & localStorage --}}
    <script @nonce>
        (function () {
            try {
                var stored = localStorage.getItem('app_theme')
                    || localStorage.getItem('trezo_theme')
                    || localStorage.getItem('dashlite_theme')
                    || localStorage.getItem('theme');
                var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                var isDark = stored === 'dark' || (!stored && prefersDark);
                var doc = document.documentElement;
                if (isDark) {
                    doc.classList.add('dark-mode');
                    doc.setAttribute('data-theme', 'dark');
                    doc.setAttribute('data-bs-theme', 'dark');
                    doc.style.colorScheme = 'dark';
                } else if (stored === 'light') {
                    doc.classList.remove('dark-mode');
                    doc.setAttribute('data-theme', 'light');
                    doc.setAttribute('data-bs-theme', 'light');
                    doc.style.colorScheme = 'light';
                }
            } catch (e) {}
        })();
    </script>

    {{-- Self-contained lightweight stylesheet (zero dashboard bundle bloat, zero external CDN dependency) --}}
    <style>
        {!! $errorStylesheet !!}

        /* Per-error semantic accent palette (Light & 5 Quad-Ancestor Dark Mode) */
        body.xp-err-body {
            --xp-accent: {{ $theme['accent'] }};
            --xp-accent-light: {{ $theme['accent_light'] }};
            --xp-accent-soft: {{ $theme['accent_soft_light'] }};
            --xp-accent-border: {{ $theme['accent_border_light'] }};
            --xp-accent-text: {{ $theme['accent_text_light'] }};
            --xp-blob-1: {{ $theme['blob_1'] }};
            --xp-blob-2: {{ $theme['blob_2'] }};
            --xp-grad-from: {{ $theme['grad_from'] }};
            --xp-grad-to: {{ $theme['grad_to'] }};
        }

        .dark-mode body.xp-err-body,
        [data-theme="dark"] body.xp-err-body,
        [data-bs-theme="dark"] body.xp-err-body,
        html.dark-mode body.xp-err-body,
        body.dark-mode.xp-err-body {
            --xp-accent: {{ $theme['accent_light'] }};
            --xp-accent-soft: {{ $theme['accent_soft_dark'] }};
            --xp-accent-border: {{ $theme['accent_border_dark'] }};
            --xp-accent-text: {{ $theme['accent_text_dark'] }};
        }
    </style>
</head>
<body class="xp-err-body {{ $isDark ? 'dark-mode' : '' }}" data-error-status="{{ $error['status'] }}" data-error-theme="{{ $error['themeKey'] }}">
    <a href="#xp-error-main" class="xp-skip-link">Lewati ke konten utama</a>

    @include('errors.components.ambient-background')

    <div class="xp-err-shell">
        {{-- Top Identity & Theme Bar --}}
        <header class="xp-err-topbar" role="banner">
            <a href="{{ $homeHref }}" class="xp-brand-link" aria-label="Kembali ke beranda {{ $error['appName'] }}">
                <span class="xp-brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <defs>
                            <linearGradient id="xpBrandGrad" x1="8" y1="6" x2="56" y2="58" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#2563eb" />
                                <stop offset="55%" stop-color="#4f46e5" />
                                <stop offset="100%" stop-color="#0ea5e9" />
                            </linearGradient>
                        </defs>
                        <rect x="4" y="4" width="56" height="56" rx="16" fill="url(#xpBrandGrad)" />
                        <path d="M21 20.5L32 14L43 20.5V33.5L32 40L21 33.5V20.5Z" fill="#ffffff" fill-opacity="0.96" />
                        <path d="M32 27L43 20.5V33.5L32 40V27Z" fill="#93c5fd" fill-opacity="0.55" />
                        <path d="M21 38.5L32 45L43 38.5" stroke="#ffffff" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round" />
                        <circle cx="32" cy="27" r="3.5" fill="#1d4ed8" />
                    </svg>
                </span>
                <span class="xp-brand-text">
                    <span class="xp-brand-name">{{ $error['appName'] }}</span>
                    <span class="xp-brand-sub">{{ $error['appTagline'] }}</span>
                </span>
            </a>

            <div class="xp-topbar-right">
                <button type="button"
                        class="xp-theme-btn"
                        data-xp-theme-toggle
                        aria-label="Ubah tema tampilan antara mode terang dan mode gelap"
                        aria-pressed="{{ $isDark ? 'true' : 'false' }}">
                    <span class="xp-theme-icon-moon" aria-hidden="true">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                    </span>
                    <span class="xp-theme-icon-sun" aria-hidden="true">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
                    </span>
                    <span class="xp-theme-label" data-xp-theme-label>{{ $isDark ? 'Mode Terang' : 'Mode Gelap' }}</span>
                </button>
            </div>
        </header>

        {{-- Primary Error Experience Card --}}
        <main id="xp-error-main" class="xp-err-main" role="main" aria-labelledby="xp-err-headline">
            <article class="xp-err-card">
                <div class="xp-err-hero">
                    <div class="xp-err-copy">
                        @include('errors.components.error-code')

                        <div class="xp-stagger-3">
                            <h1 id="xp-err-headline" class="xp-err-headline">{{ $error['headline'] }}</h1>
                            <p class="xp-err-description">{{ $error['description'] }}</p>
                        </div>

                        @include('errors.components.error-actions')
                    </div>

                    <div class="xp-err-visual xp-stagger-1">
                        @include('errors.components.mascot')
                    </div>
                </div>

                @include('errors.components.recovery-card')
                @include('errors.components.error-footer')
            </article>
        </main>
    </div>

    {{-- Minimal CSP-Safe Micro-Interaction Script (Graceful Degradation When JS Unavailable) --}}
    <script @nonce>
        (function () {
            var doc = document.documentElement;
            var body = document.body;

            function syncThemeUI(isDark) {
                if (isDark) {
                    doc.classList.add('dark-mode');
                    body.classList.add('dark-mode');
                    doc.setAttribute('data-theme', 'dark');
                    doc.setAttribute('data-bs-theme', 'dark');
                    body.setAttribute('data-theme', 'dark');
                    body.setAttribute('data-bs-theme', 'dark');
                    doc.style.colorScheme = 'dark';
                } else {
                    doc.classList.remove('dark-mode');
                    body.classList.remove('dark-mode');
                    doc.setAttribute('data-theme', 'light');
                    doc.setAttribute('data-bs-theme', 'light');
                    body.setAttribute('data-theme', 'light');
                    body.setAttribute('data-bs-theme', 'light');
                    doc.style.colorScheme = 'light';
                }

                var toggleBtn = document.querySelector('[data-xp-theme-toggle]');
                var labelEl = document.querySelector('[data-xp-theme-label]');
                if (toggleBtn) {
                    toggleBtn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
                }
                if (labelEl) {
                    labelEl.textContent = isDark ? 'Mode Terang' : 'Mode Gelap';
                }
            }

            // Synchronize body state with <head> anti-FOUC bootstrapper immediately
            syncThemeUI(doc.classList.contains('dark-mode'));

            // Theme toggle synchronized with ProjectStarter cookies & localStorage
            var themeBtn = document.querySelector('[data-xp-theme-toggle]');
            if (themeBtn) {
                themeBtn.addEventListener('click', function () {
                    var nextDark = !doc.classList.contains('dark-mode');
                    var mode = nextDark ? 'dark' : 'light';
                    syncThemeUI(nextDark);
                    try {
                        localStorage.setItem('app_theme', mode);
                        localStorage.setItem('trezo_theme', mode);
                        localStorage.setItem('dashlite_theme', mode);
                        localStorage.setItem('theme', mode);
                        document.cookie = 'trezo_theme=' + mode + '; path=/; max-age=31536000; SameSite=Lax';
                        document.cookie = 'dashlite_theme=' + mode + '; path=/; max-age=31536000; SameSite=Lax';
                        document.cookie = 'app_theme=' + mode + '; path=/; max-age=31536000; SameSite=Lax';
                    } catch (e) {}
                });
            }

            // Smart Back & Reload progressive enhancement
            document.querySelectorAll('[data-error-action]').forEach(function (btn) {
                btn.addEventListener('click', function (event) {
                    var action = btn.getAttribute('data-error-action');
                    if (action === 'reload') {
                        event.preventDefault();
                        btn.classList.add('is-reloading');
                        window.location.reload();
                        return;
                    }
                    if (action === 'back') {
                        try {
                            var sameOriginReferrer = document.referrer && new URL(document.referrer).origin === window.location.origin;
                            if (sameOriginReferrer && window.history.length > 1) {
                                event.preventDefault();
                                window.history.back();
                            }
                        } catch (e) {}
                    }
                });
            });

            // Subtle XBot reaction on primary button hover/focus
            document.querySelectorAll('[data-mascot-react="true"]').forEach(function (btn) {
                var activate = function () { body.classList.add('xp-mascot-excited'); };
                var deactivate = function () { body.classList.remove('xp-mascot-excited'); };
                btn.addEventListener('mouseenter', activate);
                btn.addEventListener('mouseleave', deactivate);
                btn.addEventListener('focus', activate);
                btn.addEventListener('blur', deactivate);
            });

            // Copyable Reference / Correlation ID
            document.querySelectorAll('[data-copy-ref]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var ref = btn.getAttribute('data-copy-ref') || '';
                    var feedback = btn.querySelector('[data-copy-feedback]');
                    if (!ref) return;

                    var showCopied = function () {
                        if (!feedback) return;
                        feedback.textContent = 'Tersalin';
                        setTimeout(function () {
                            feedback.textContent = '';
                        }, 2200);
                    };

                    if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
                        navigator.clipboard.writeText(ref).then(showCopied).catch(function () {});
                    } else {
                        try {
                            var ta = document.createElement('textarea');
                            ta.value = ref;
                            ta.style.position = 'fixed';
                            ta.style.opacity = '0';
                            document.body.appendChild(ta);
                            ta.select();
                            document.execCommand('copy');
                            document.body.removeChild(ta);
                            showCopied();
                        } catch (e) {}
                    }
                });
            });

            // Real Retry-After live countdown (only runs when server supplied valid Retry-After)
            var retryBanner = document.querySelector('[data-retry-after]');
            if (retryBanner) {
                var remaining = parseInt(retryBanner.getAttribute('data-retry-after') || '0', 10);
                var countEl = retryBanner.querySelector('[data-retry-countdown]');
                if (remaining > 0 && countEl) {
                    var timer = setInterval(function () {
                        remaining -= 1;
                        if (remaining <= 0) {
                            clearInterval(timer);
                            countEl.textContent = '0';
                            var textEl = retryBanner.querySelector('.xp-context-banner-text');
                            if (textEl) {
                                textEl.textContent = 'Masa tunggu telah selesai. Anda sudah dapat mencoba memuat ulang halaman.';
                            }
                            return;
                        }
                        countEl.textContent = String(remaining);
                    }, 1000);
                }
            }
        })();
    </script>
</body>
</html>
