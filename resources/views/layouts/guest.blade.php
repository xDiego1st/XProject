@php
    $rawTheme = request()->cookie('app_theme')
        ?: request()->cookie('trezo_theme')
        ?: request()->cookie('dashlite_theme')
        ?: ($_COOKIE['app_theme'] ?? $_COOKIE['trezo_theme'] ?? $_COOKIE['dashlite_theme'] ?? null);

    if ($rawTheme && ! in_array($rawTheme, ['dark', 'light'], true)) {
        try {
            $decrypted = app('encrypter')->decrypt($rawTheme, false);
            if (is_string($decrypted)) {
                if (str_contains($decrypted, '|')) {
                    $decrypted = explode('|', $decrypted, 2)[1] ?? $decrypted;
                }
                if (in_array($decrypted, ['dark', 'light'], true)) {
                    $rawTheme = $decrypted;
                }
            }
        } catch (\Throwable) {
            $rawTheme = null;
        }
    }

    $isDark = ($rawTheme === 'dark');

    $appSkin = 'blue';
    $appIcon = 'assets/images/logo-default.svg';
    $appName = config('platform.name', config('app.name', 'ProjectStarter'));
    $siteCopyright = config('platform.name', 'ProjectStarter');
    $noticeEnabled = false;
    $noticeMessage = '';

    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('web_settings')) {
            $rawSkin = strtolower((string) \App\Models\WebSettings::get('theme_skin', 'blue'));
            $appSkin = in_array($rawSkin, ['blue', 'emerald', 'indigo', 'slate'], true) ? $rawSkin : 'blue';
            $appIcon = (string) \App\Models\WebSettings::get('app_icon', 'assets/images/logo-default.svg');
            $appName = (string) \App\Models\WebSettings::get('app_name_short', $appName);
            $siteCopyright = (string) \App\Models\WebSettings::get('Site Copyright', $appName);
            $noticeEnabled = \App\Models\WebSettings::bool('login_notice_enabled', false);
            $noticeMessage = \App\Platform\Auth\Support\HtmlNoticeSanitizer::sanitize(
                (string) \App\Models\WebSettings::get('login_notice_message', '')
            );
        }
    } catch (\Throwable) {
        // Fallback to config defaults
    }
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
      class="{{ $isDark ? 'dark-mode' : '' }}"
      data-theme="{{ $isDark ? 'dark' : 'light' }}"
      data-bs-theme="{{ $isDark ? 'dark' : 'light' }}"
      data-app-skin="{{ $appSkin }}"
      style="{{ $isDark ? 'color-scheme: dark;' : 'color-scheme: light;' }}">

<head>
    <script @nonce>
        (function () {
            try {
                var stored = localStorage.getItem('app_theme')
                    || localStorage.getItem('trezo_theme')
                    || localStorage.getItem('dashlite_theme')
                    || localStorage.getItem('theme');
                var isDark = stored === 'dark'
                    || (!stored && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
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

    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, viewport-fit=cover, interactive-widget=overlays-content">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="broadcast-connection" content="null">
    <meta name="author" content="{{ $appName }}">
    <meta name="description" content="{{ config('platform.tagline', $appName) }}">

    <link rel="apple-touch-icon" sizes="76x76" href="{{ asset($appIcon) }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset($appIcon) }}">

    <title>{{ $title ?? $appName }} — {{ $appName }}</title>

    @vite([
        'resources/css/app.css',
        'resources/css/auth.css',
        'resources/js/app.js',
        'resources/js/modules/auth/auth-ui.js',
    ])

    @livewireStyles
    {!! ToastMagic::styles() !!}
</head>

<body class="{{ $isDark ? 'dark-mode' : '' }}" data-theme="{{ $isDark ? 'dark' : 'light' }}" data-bs-theme="{{ $isDark ? 'dark' : 'light' }}" data-app-skin="{{ $appSkin }}">
    <div class="auth-shell">
        <header class="auth-topbar">
            @if ($noticeEnabled && $noticeMessage !== '')
                <button type="button" class="auth-topbar-btn" data-open-login-notice aria-label="{{ __('navigation.header.guest_notice_aria') }}" title="{{ __('navigation.header.guest_notice_aria') }}">
                    <em class="icon ni ni-bell"></em>
                    <span>{{ __('navigation.header.guest_notice') }}</span>
                </button>
            @endif
            @php
                $guestLocale = app()->getLocale() === 'en' ? 'en' : 'id';
            @endphp
            <div class="auth-locale-switch" role="group" aria-label="{{ __('common.locale.choose_language') }}">
                <form method="POST" action="{{ route('locale.switch') }}" class="d-inline">
                    @csrf
                    <input type="hidden" name="locale" value="id">
                    <button type="submit"
                        class="auth-locale-btn {{ $guestLocale === 'id' ? 'is-active' : '' }}"
                        title="{{ __('common.locale.id_label') }}"
                        aria-pressed="{{ $guestLocale === 'id' ? 'true' : 'false' }}">
                        ID
                    </button>
                </form>
                <form method="POST" action="{{ route('locale.switch') }}" class="d-inline">
                    @csrf
                    <input type="hidden" name="locale" value="en">
                    <button type="submit"
                        class="auth-locale-btn {{ $guestLocale === 'en' ? 'is-active' : '' }}"
                        title="{{ __('common.locale.en_label') }}"
                        aria-pressed="{{ $guestLocale === 'en' ? 'true' : 'false' }}">
                        EN
                    </button>
                </form>
            </div>
            <x-theme-toggle size="sm" id="switch-toggle" />
        </header>

        <main class="auth-main">
            {{ $slot }}
        </main>

        <footer class="auth-page-footer">
            <span>&copy; {{ date('Y') }} {{ $siteCopyright }}</span>
        </footer>
    </div>

    @if ($noticeEnabled && $noticeMessage !== '')
        @include('partials.login-notice-modal')
    @endif

    <script @nonce>
        window.__i18n = {!! json_encode(__('common.js'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!};
    </script>
    @livewireScripts
    {!! \App\Platform\Security\CspNonceService::renderWithNonce(ToastMagic::scripts()) !!}
</body>

</html>
