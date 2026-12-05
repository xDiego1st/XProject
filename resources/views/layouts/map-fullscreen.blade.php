<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full dark">

<head>
    <meta charset="utf-8">
    <meta id="fullscreen-viewport-meta" name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ config('platform.tagline', 'Enterprise Application Platform Foundation') }}">
    <title>{{ $title ?? 'Peta Interaktif' }} | {{ \App\Models\WebSettings::get('app_name_short', config('app.name')) }}</title>
    <link rel="apple-touch-icon" sizes="76x76" href="{{ asset(\App\Models\WebSettings::get('app_icon', 'assets/images/logo-icon.png')) }}">
    <link rel="icon" type="image/png" href="{{ url(\App\Models\WebSettings::get('app_icon', 'assets/images/logo-icon.png')) }}">
    <meta name="author" content="{{ config('platform.name', 'ProjectStarter') }}">
    <meta http-equiv="X-UA-Compatible" content="IE=edge,chrome=1" />

    <!-- Google Fonts: Inter & JetBrains Mono -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/css/vendor.css', 'resources/js/app.js'])

    <!-- Laravel Mapping Styles -->
    @mappingStyles

    @livewireStyles

    <!-- Fast Theme Ingestion to prevent flicker -->
    <script @nonce>
        (function() {
            try {
                const saved = localStorage.getItem('mapping_theme_config_armada-tracking-map') ||
                              localStorage.getItem('spatial_theme_config') ||
                              localStorage.getItem('cctv_theme_config');
                if (saved) {
                    const cfg = JSON.parse(saved);
                    const root = document.documentElement;
                    if (cfg.glassBgBase) root.style.setProperty('--glass-bg-base', cfg.glassBgBase);
                    if (cfg.glassLightBgBase) root.style.setProperty('--glass-light-bg-base', cfg.glassLightBgBase);
                    if (cfg.glassBorderColor) root.style.setProperty('--glass-border-color', cfg.glassBorderColor);
                    if (cfg.glassOpacity !== undefined) root.style.setProperty('--glass-opacity', cfg.glassOpacity);
                    if (cfg.glassBlur !== undefined) root.style.setProperty('--glass-blur', cfg.glassBlur + 'px');
                    if (cfg.glassSaturation !== undefined) root.style.setProperty('--glass-saturation', cfg.glassSaturation + '%');
                    if (cfg.borderOpacity !== undefined) root.style.setProperty('--glass-border-opacity', cfg.borderOpacity);
                    if (cfg.themeAccent) {
                        root.style.setProperty('--theme-accent', cfg.themeAccent);
                        root.style.setProperty('--theme-accent-hover', cfg.themeAccentHover || cfg.themeAccent);
                        root.style.setProperty('--theme-accent-light', cfg.themeAccentLight || cfg.themeAccent);
                    }
                    if (cfg.themeAccentRgb) {
                        root.style.setProperty('--theme-accent-rgb', cfg.themeAccentRgb);
                    }
                }
            } catch (e) {}
        })();
    </script>

    <style>
        html,
        body {
            margin: 0;
            padding: 0;
            width: 100vw;
            height: 100vh;
            overflow: hidden !important;
            background-color: #020617;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            -webkit-tap-highlight-color: transparent;
            overscroll-behavior: none;
        }

        .font-mono {
            font-family: 'JetBrains Mono', monospace;
        }
    </style>
</head>

<body class="w-full h-full text-slate-100 antialiased select-none">
    {{ $slot }}

    @livewireScripts
    @mappingScripts
    @stack('scripts')
</body>

</html>
