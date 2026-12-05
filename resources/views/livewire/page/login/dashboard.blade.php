@php
    $isReady = ($readyToLoad ?? true) && is_array($analytics);
    $scopes = $analytics['scopes'] ?? [];
    $kpis = $analytics['kpis'] ?? [];
    $charts = $analytics['charts'] ?? [];
    $recentEvents = $analytics['recentEvents'] ?? [];
    $health = $analytics['systemHealth'] ?? null;
    $banners = $shortcuts['banners'] ?? [];
    $quickLinks = $shortcuts['quickLinks'] ?? [];

    $periods = [
        'today' => __('dashboard.periods.today'),
        '7_days' => __('dashboard.periods.7_days'),
        '30_days' => __('dashboard.periods.30_days'),
        'this_month' => app()->getLocale() === 'en' ? 'This Month' : 'Bulan Ini',
        'this_year' => __('dashboard.periods.this_year'),
    ];

    $periodTooltips = [
        'today' => 'Tampilkan ringkasan angka dan aktivitas khusus sepanjang hari ini',
        '7_days' => 'Tampilkan tren kunjungan dan aktivitas selama 7 hari terakhir',
        '30_days' => 'Tampilkan rekapitulasi performa selama 30 hari terakhir',
        'this_month' => 'Tampilkan akumulasi data sejak awal bulan hingga hari ini',
        'this_year' => 'Tampilkan keseluruhan statistik sepanjang tahun berjalan',
    ];
@endphp

<div class="nk-content-body" wire:init="loadDataInit" x-data="superAdminDashboard" data-charts="{{ json_encode($charts) }}">
    @once
        <style @nonce>
            @keyframes dashFadeSlideUp { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: translateY(0); } }
            @keyframes dashAmbientFloat { 0%, 100% { transform: translate3d(0,0,0) scale(1); } 50% { transform: translate3d(12px,-8px,0) scale(1.06); } }
            /* Dashboard Hero Card — Light Mode Default */
            .dash-hero-surface {
                position: relative;
                overflow: hidden;
                border-radius: 18px;
                padding: 20px 22px;
                background: linear-gradient(135deg, #ffffff 0%, #f5f7ff 48%, #eef2ff 100%) !important;
                border: 1px solid #c7d2fe !important;
                border-top: 3px solid #4f46e5 !important;
                box-shadow: 0 10px 28px -12px rgba(79, 70, 229, 0.14), 0 2px 6px rgba(15, 23, 42, 0.04) !important;
                color: #0f172a !important;
                animation: dashFadeSlideUp 0.45s cubic-bezier(0.22,1,0.36,1) both;
            }
            .dash-hero-surface::before {
                content: '';
                position: absolute;
                top: -65px;
                right: -35px;
                width: 290px;
                height: 290px;
                border-radius: 50%;
                background: radial-gradient(circle, rgba(99, 102, 241, 0.16) 0%, rgba(129, 140, 248, 0.08) 50%, transparent 72%);
                filter: blur(32px);
                pointer-events: none;
                animation: dashAmbientFloat 8s ease-in-out infinite;
            }
            .dash-hero-surface::after {
                content: '';
                position: absolute;
                bottom: -75px;
                left: 18%;
                width: 230px;
                height: 230px;
                border-radius: 50%;
                background: radial-gradient(circle, rgba(56, 189, 248, 0.10) 0%, transparent 70%);
                filter: blur(28px);
                pointer-events: none;
                animation: dashAmbientFloat 11s ease-in-out infinite reverse;
            }
            .dash-hero-surface > * { position: relative; z-index: 1; }
            .dash-hero-icon-box {
                width: 48px;
                height: 48px;
                border-radius: 13px;
                background: linear-gradient(135deg, #6366f1 0%, #4338ca 100%);
                border: 1px solid rgba(255, 255, 255, 0.35);
                box-shadow: 0 8px 18px -5px rgba(79, 70, 229, 0.32);
                display: inline-flex;
                align-items: center;
                justify-content: center;
                color: #ffffff;
                font-size: 21px;
                flex-shrink: 0;
            }
            .dash-hero-surface .dash-hero-title {
                color: #0f172a !important;
                letter-spacing: -0.015em;
                line-height: 1.25;
            }
            .dash-hero-surface .dash-hero-subtitle {
                color: #475569 !important;
                font-size: 12.5px;
                line-height: 1.48;
            }
            .dash-hero-surface .dash-hero-meta {
                color: #64748b !important;
            }
            .dash-hero-surface .dash-hero-meta strong {
                color: #0f172a !important;
            }
            .dash-hero-surface .app-tooltip-hint,
            .dash-hero-surface .app-tooltip-hint.is-on-dark {
                background: rgba(15, 23, 42, 0.06) !important;
                border-color: rgba(15, 23, 42, 0.16) !important;
                color: #475569 !important;
            }
            .dash-hero-surface .app-tooltip-hint:hover,
            .dash-hero-surface .app-tooltip-hint:focus-visible,
            .dash-hero-surface .app-tooltip-hint.is-on-dark:hover,
            .dash-hero-surface .app-tooltip-hint.is-on-dark:focus-visible {
                background: #4f46e5 !important;
                border-color: #4f46e5 !important;
                color: #ffffff !important;
            }
            .badge.dash-hero-eyebrow {
                --bs-badge-color: #4338ca;
                background: rgba(79, 70, 229, 0.10) !important;
                border: 1px solid rgba(99, 102, 241, 0.28) !important;
                color: #4338ca !important;
                font-size: 10.5px;
                font-weight: 700;
                letter-spacing: 0.04em;
            }
            .dash-hero-surface .dash-period-switcher {
                background: rgba(255, 255, 255, 0.90) !important;
                border: 1px solid #c7d2fe !important;
                backdrop-filter: blur(8px);
            }
            .dash-hero-surface .dash-period-btn-idle {
                color: #475569 !important;
                background-color: transparent !important;
            }
            .dash-hero-surface .dash-period-btn-idle:hover {
                color: #3730a3 !important;
                background-color: #eef2ff !important;
            }
            .dash-hero-surface .dash-period-switcher .btn-primary {
                background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%) !important;
                border-color: transparent !important;
                color: #ffffff !important;
                box-shadow: 0 4px 12px rgba(79, 70, 229, 0.30) !important;
            }
            .dash-hero-surface .dash-refresh-btn {
                width: 36px;
                height: 36px;
                background: rgba(255, 255, 255, 0.92) !important;
                border: 1px solid #c7d2fe !important;
                color: #334155 !important;
                backdrop-filter: blur(6px);
            }
            .dash-hero-surface .dash-refresh-btn:hover {
                background: #ffffff !important;
                border-color: #4f46e5 !important;
                color: #4f46e5 !important;
                transform: translateY(-1px);
            }
            .dash-hero-surface .dash-hero-divider {
                border-color: rgba(99, 102, 241, 0.16) !important;
            }
            .dash-hero-surface .dash-health-label {
                color: #475569 !important;
            }
            .dash-hero-surface .badge.dash-status-pill {
                --bs-badge-color: #334155;
                background: rgba(255, 255, 255, 0.90) !important;
                border-color: #cbd5e1 !important;
                color: #334155 !important;
            }
            .dash-hero-surface .badge.dash-status-pill--success {
                --bs-badge-color: #047857;
                background: rgba(16, 185, 129, 0.12) !important;
                border-color: rgba(16, 185, 129, 0.32) !important;
                color: #047857 !important;
            }
            .dash-hero-surface .badge.dash-status-pill--primary {
                --bs-badge-color: #4338ca;
                background: rgba(79, 70, 229, 0.11) !important;
                border-color: rgba(99, 102, 241, 0.30) !important;
                color: #4338ca !important;
            }
            .dash-hero-surface .badge.dash-status-pill--info {
                --bs-badge-color: #0369a1;
                background: rgba(14, 165, 233, 0.12) !important;
                border-color: rgba(14, 165, 233, 0.32) !important;
                color: #0369a1 !important;
            }
            .dash-hero-surface .badge.dash-status-pill--neutral {
                --bs-badge-color: #334155;
                background: rgba(255, 255, 255, 0.90) !important;
                border-color: #cbd5e1 !important;
                color: #334155 !important;
            }

            /* Dashboard Hero Card — 5 Quad-Ancestor Dark Mode Adaptation */
            .dark-mode .dash-hero-surface,
            [data-theme="dark"] .dash-hero-surface,
            [data-bs-theme="dark"] .dash-hero-surface,
            html.dark-mode .dash-hero-surface,
            body.dark-mode .dash-hero-surface {
                background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 52%, #0f172a 100%) !important;
                border: 1px solid rgba(255, 255, 255, 0.12) !important;
                border-top: 3px solid #6366f1 !important;
                box-shadow: 0 12px 30px -10px rgba(0, 0, 0, 0.55) !important;
                color: #ffffff !important;
            }
            .dark-mode .dash-hero-surface::before,
            [data-theme="dark"] .dash-hero-surface::before,
            [data-bs-theme="dark"] .dash-hero-surface::before,
            html.dark-mode .dash-hero-surface::before,
            body.dark-mode .dash-hero-surface::before {
                background: radial-gradient(circle, rgba(99, 102, 241, 0.32) 0%, rgba(129, 140, 248, 0.14) 50%, transparent 72%) !important;
            }
            .dark-mode .dash-hero-surface .dash-hero-title,
            [data-theme="dark"] .dash-hero-surface .dash-hero-title,
            [data-bs-theme="dark"] .dash-hero-surface .dash-hero-title,
            html.dark-mode .dash-hero-surface .dash-hero-title,
            body.dark-mode .dash-hero-surface .dash-hero-title,
            .dark-mode .dash-hero-surface .dash-hero-meta strong,
            [data-theme="dark"] .dash-hero-surface .dash-hero-meta strong,
            [data-bs-theme="dark"] .dash-hero-surface .dash-hero-meta strong,
            html.dark-mode .dash-hero-surface .dash-hero-meta strong,
            body.dark-mode .dash-hero-surface .dash-hero-meta strong {
                color: #ffffff !important;
            }
            .dark-mode .dash-hero-surface .dash-hero-subtitle,
            [data-theme="dark"] .dash-hero-surface .dash-hero-subtitle,
            [data-bs-theme="dark"] .dash-hero-surface .dash-hero-subtitle,
            html.dark-mode .dash-hero-surface .dash-hero-subtitle,
            body.dark-mode .dash-hero-surface .dash-hero-subtitle,
            .dark-mode .dash-hero-surface .dash-hero-meta,
            [data-theme="dark"] .dash-hero-surface .dash-hero-meta,
            [data-bs-theme="dark"] .dash-hero-surface .dash-hero-meta,
            html.dark-mode .dash-hero-surface .dash-hero-meta,
            body.dark-mode .dash-hero-surface .dash-hero-meta {
                color: rgba(226, 232, 240, 0.84) !important;
            }
            .dark-mode .dash-hero-surface .app-tooltip-hint,
            [data-theme="dark"] .dash-hero-surface .app-tooltip-hint,
            [data-bs-theme="dark"] .dash-hero-surface .app-tooltip-hint,
            html.dark-mode .dash-hero-surface .app-tooltip-hint,
            body.dark-mode .dash-hero-surface .app-tooltip-hint {
                background: rgba(255, 255, 255, 0.14) !important;
                border-color: rgba(255, 255, 255, 0.28) !important;
                color: #e2e8f0 !important;
            }
            .dark-mode .badge.dash-hero-eyebrow,
            [data-theme="dark"] .badge.dash-hero-eyebrow,
            [data-bs-theme="dark"] .badge.dash-hero-eyebrow,
            html.dark-mode .badge.dash-hero-eyebrow,
            body.dark-mode .badge.dash-hero-eyebrow {
                --bs-badge-color: #f8fafc;
                background: rgba(99, 102, 241, 0.24) !important;
                border-color: rgba(165, 180, 252, 0.38) !important;
                color: #f8fafc !important;
                backdrop-filter: blur(6px);
            }
            .dark-mode .dash-hero-surface .dash-period-switcher,
            [data-theme="dark"] .dash-hero-surface .dash-period-switcher,
            [data-bs-theme="dark"] .dash-hero-surface .dash-period-switcher,
            html.dark-mode .dash-hero-surface .dash-period-switcher,
            body.dark-mode .dash-hero-surface .dash-period-switcher {
                background: rgba(15, 23, 42, 0.56) !important;
                border: 1px solid rgba(255, 255, 255, 0.18) !important;
            }
            .dark-mode .dash-hero-surface .dash-period-btn-idle,
            [data-theme="dark"] .dash-hero-surface .dash-period-btn-idle,
            [data-bs-theme="dark"] .dash-hero-surface .dash-period-btn-idle,
            html.dark-mode .dash-hero-surface .dash-period-btn-idle,
            body.dark-mode .dash-hero-surface .dash-period-btn-idle {
                color: rgba(226, 232, 240, 0.88) !important;
                background-color: transparent !important;
            }
            .dark-mode .dash-hero-surface .dash-period-btn-idle:hover,
            [data-theme="dark"] .dash-hero-surface .dash-period-btn-idle:hover,
            [data-bs-theme="dark"] .dash-hero-surface .dash-period-btn-idle:hover,
            html.dark-mode .dash-hero-surface .dash-period-btn-idle:hover,
            body.dark-mode .dash-hero-surface .dash-period-btn-idle:hover {
                color: #ffffff !important;
                background-color: rgba(255, 255, 255, 0.14) !important;
            }
            .dark-mode .dash-hero-surface .dash-refresh-btn,
            [data-theme="dark"] .dash-hero-surface .dash-refresh-btn,
            [data-bs-theme="dark"] .dash-hero-surface .dash-refresh-btn,
            html.dark-mode .dash-hero-surface .dash-refresh-btn,
            body.dark-mode .dash-hero-surface .dash-refresh-btn {
                background: rgba(255, 255, 255, 0.12) !important;
                border: 1px solid rgba(255, 255, 255, 0.24) !important;
                color: #ffffff !important;
            }
            .dark-mode .dash-hero-surface .dash-refresh-btn:hover,
            [data-theme="dark"] .dash-hero-surface .dash-refresh-btn:hover,
            [data-bs-theme="dark"] .dash-hero-surface .dash-refresh-btn:hover,
            html.dark-mode .dash-hero-surface .dash-refresh-btn:hover,
            body.dark-mode .dash-hero-surface .dash-refresh-btn:hover {
                background: rgba(255, 255, 255, 0.22) !important;
                border-color: rgba(255, 255, 255, 0.42) !important;
                color: #ffffff !important;
            }
            .dark-mode .dash-hero-surface .dash-hero-divider,
            [data-theme="dark"] .dash-hero-surface .dash-hero-divider,
            [data-bs-theme="dark"] .dash-hero-surface .dash-hero-divider,
            html.dark-mode .dash-hero-surface .dash-hero-divider,
            body.dark-mode .dash-hero-surface .dash-hero-divider {
                border-color: rgba(255, 255, 255, 0.14) !important;
            }
            .dark-mode .dash-hero-surface .dash-health-label,
            [data-theme="dark"] .dash-hero-surface .dash-health-label,
            [data-bs-theme="dark"] .dash-hero-surface .dash-health-label,
            html.dark-mode .dash-hero-surface .dash-health-label,
            body.dark-mode .dash-hero-surface .dash-health-label {
                color: rgba(226, 232, 240, 0.90) !important;
            }
            .dark-mode .dash-hero-surface .badge.dash-status-pill,
            [data-theme="dark"] .dash-hero-surface .badge.dash-status-pill,
            [data-bs-theme="dark"] .dash-hero-surface .badge.dash-status-pill,
            html.dark-mode .dash-hero-surface .badge.dash-status-pill,
            body.dark-mode .dash-hero-surface .badge.dash-status-pill {
                --bs-badge-color: #f8fafc;
                background: rgba(15, 23, 42, 0.52) !important;
                border-color: rgba(255, 255, 255, 0.20) !important;
                color: #f8fafc !important;
                backdrop-filter: blur(6px);
            }
            .dark-mode .dash-hero-surface .badge.dash-status-pill--success,
            [data-theme="dark"] .dash-hero-surface .badge.dash-status-pill--success,
            [data-bs-theme="dark"] .dash-hero-surface .badge.dash-status-pill--success,
            html.dark-mode .dash-hero-surface .badge.dash-status-pill--success,
            body.dark-mode .dash-hero-surface .badge.dash-status-pill--success {
                --bs-badge-color: #6ee7b7;
                background: rgba(16, 185, 129, 0.18) !important;
                border-color: rgba(52, 211, 153, 0.38) !important;
                color: #6ee7b7 !important;
            }
            .dark-mode .dash-hero-surface .badge.dash-status-pill--primary,
            [data-theme="dark"] .dash-hero-surface .badge.dash-status-pill--primary,
            [data-bs-theme="dark"] .dash-hero-surface .badge.dash-status-pill--primary,
            html.dark-mode .dash-hero-surface .badge.dash-status-pill--primary,
            body.dark-mode .dash-hero-surface .badge.dash-status-pill--primary {
                --bs-badge-color: #c7d2fe;
                background: rgba(99, 102, 241, 0.22) !important;
                border-color: rgba(165, 180, 252, 0.40) !important;
                color: #c7d2fe !important;
            }
            .dark-mode .dash-hero-surface .badge.dash-status-pill--info,
            [data-theme="dark"] .dash-hero-surface .badge.dash-status-pill--info,
            [data-bs-theme="dark"] .dash-hero-surface .badge.dash-status-pill--info,
            html.dark-mode .dash-hero-surface .badge.dash-status-pill--info,
            body.dark-mode .dash-hero-surface .badge.dash-status-pill--info {
                --bs-badge-color: #7dd3fc;
                background: rgba(6, 182, 212, 0.18) !important;
                border-color: rgba(56, 189, 248, 0.38) !important;
                color: #7dd3fc !important;
            }
            .dark-mode .dash-hero-surface .badge.dash-status-pill--neutral,
            [data-theme="dark"] .dash-hero-surface .badge.dash-status-pill--neutral,
            [data-bs-theme="dark"] .dash-hero-surface .badge.dash-status-pill--neutral,
            html.dark-mode .dash-hero-surface .badge.dash-status-pill--neutral,
            body.dark-mode .dash-hero-surface .badge.dash-status-pill--neutral {
                --bs-badge-color: #f1f5f9;
                background: rgba(255, 255, 255, 0.12) !important;
                border-color: rgba(255, 255, 255, 0.24) !important;
                color: #f1f5f9 !important;
            }
            .dash-anim-card { animation: dashFadeSlideUp 0.5s cubic-bezier(0.22,1,0.36,1) both; animation-delay: var(--dash-delay, 0ms); transition: transform 0.24s cubic-bezier(0.22,1,0.36,1), box-shadow 0.24s ease, border-color 0.24s ease !important; }
            .dash-anim-card:hover { transform: translateY(-4px); box-shadow: 0 12px 28px rgba(15,23,42,0.08) !important; }
            .dash-anim-card:hover .dash-kpi-icon { transform: scale(1.1) rotate(-4deg); }
            .dash-kpi-icon { transition: transform 0.25s cubic-bezier(0.22,1,0.36,1); }
            .dash-chart-card { animation: dashFadeSlideUp 0.55s cubic-bezier(0.22,1,0.36,1) both; animation-delay: var(--dash-delay, 120ms); transition: box-shadow 0.24s ease, border-color 0.24s ease !important; }
            .dash-chart-card:hover { box-shadow: 0 10px 26px rgba(15,23,42,0.07) !important; }
            .operational-feed-item { transition: transform 0.2s ease, background-color 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease; }
            .operational-feed-item:hover { transform: translateX(4px); }
            .dash-feed-list { max-height: 315px; overflow-y: auto; scrollbar-width: thin; }
            .dash-feed-row { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 10px 12px; border-radius: 10px; border: 1px solid transparent; transition: background-color 0.18s ease, border-color 0.18s ease, transform 0.18s ease; }
            .dash-feed-row + .dash-feed-row { border-top: 1px solid rgba(148, 163, 184, 0.14); border-top-left-radius: 0; border-top-right-radius: 0; }
            .dash-feed-row:hover { background-color: #f8fafc; border-color: #e2e8f0; border-radius: 10px; transform: translateX(3px); }
            .dash-feed-icon { width: 34px; height: 34px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 15px; }
            .dash-feed-code { font-size: 10.5px; font-weight: 600; color: #4f46e5; background: rgba(79, 70, 229, 0.08); padding: 1px 6px; border-radius: 5px; }
            .dash-feed-time { font-size: 11px; color: #64748b; white-space: nowrap; flex-shrink: 0; }
            .dark-mode .dash-feed-row:hover, [data-theme="dark"] .dash-feed-row:hover, [data-bs-theme="dark"] .dash-feed-row:hover, html.dark-mode .dash-feed-row:hover, body.dark-mode .dash-feed-row:hover { background-color: rgba(30, 41, 59, 0.72) !important; border-color: #2b3d52 !important; }
            .dark-mode .dash-feed-code, [data-theme="dark"] .dash-feed-code, [data-bs-theme="dark"] .dash-feed-code, html.dark-mode .dash-feed-code, body.dark-mode .dash-feed-code { color: #a5b4fc !important; background: rgba(99, 102, 241, 0.18) !important; }
            .dark-mode .dash-feed-time, [data-theme="dark"] .dash-feed-time, [data-bs-theme="dark"] .dash-feed-time, html.dark-mode .dash-feed-time, body.dark-mode .dash-feed-time { color: #94a3b8 !important; }
            .dash-shortcut-pill { border: 1px solid #cbd5e1 !important; background-color: #f8fafc !important; color: #334155 !important; font-weight: 600; font-size: 11.5px; transition: all 0.18s ease; }
            .dash-shortcut-pill:hover { border-color: #6366f1 !important; background-color: #eef2ff !important; color: #4338ca !important; transform: translateY(-1px); }
            .dark-mode .dash-shortcut-pill, [data-theme="dark"] .dash-shortcut-pill, [data-bs-theme="dark"] .dash-shortcut-pill, html.dark-mode .dash-shortcut-pill, body.dark-mode .dash-shortcut-pill { border-color: #2b3d52 !important; background-color: #192534 !important; color: #cbd5e1 !important; }
            .dark-mode .dash-shortcut-pill:hover, [data-theme="dark"] .dash-shortcut-pill:hover, [data-bs-theme="dark"] .dash-shortcut-pill:hover, html.dark-mode .dash-shortcut-pill:hover, body.dark-mode .dash-shortcut-pill:hover { border-color: #6366f1 !important; background-color: #203247 !important; color: #ffffff !important; }
            .dash-shortcut-more-menu { min-width: 210px; border-radius: 12px !important; border: 1px solid #e2e8f0 !important; padding: 6px !important; z-index: 1065; }
            .dash-shortcut-more-menu .dropdown-item { border-radius: 8px; font-size: 12.5px; padding: 7px 10px; display: flex; align-items: center; gap: 8px; }
            .dark-mode .dash-shortcut-more-menu, [data-theme="dark"] .dash-shortcut-more-menu, [data-bs-theme="dark"] .dash-shortcut-more-menu, html.dark-mode .dash-shortcut-more-menu, body.dark-mode .dash-shortcut-more-menu { background-color: #141c26 !important; border-color: #2b3d52 !important; }
            .dark-mode .dash-shortcut-more-menu .dropdown-item, [data-theme="dark"] .dash-shortcut-more-menu .dropdown-item, [data-bs-theme="dark"] .dash-shortcut-more-menu .dropdown-item, html.dark-mode .dash-shortcut-more-menu .dropdown-item, body.dark-mode .dash-shortcut-more-menu .dropdown-item { color: #cbd5e1 !important; }
            .dark-mode .dash-shortcut-more-menu .dropdown-item:hover, [data-theme="dark"] .dash-shortcut-more-menu .dropdown-item:hover, [data-bs-theme="dark"] .dash-shortcut-more-menu .dropdown-item:hover, html.dark-mode .dash-shortcut-more-menu .dropdown-item:hover, body.dark-mode .dash-shortcut-more-menu .dropdown-item:hover { background-color: #1e293b !important; color: #ffffff !important; }
            .dark-mode .dash-anim-card:hover, [data-theme="dark"] .dash-anim-card:hover, [data-bs-theme="dark"] .dash-anim-card:hover, html.dark-mode .dash-anim-card:hover, body.dark-mode .dash-anim-card:hover, .dark-mode .dash-chart-card:hover, [data-theme="dark"] .dash-chart-card:hover, [data-bs-theme="dark"] .dash-chart-card:hover, html.dark-mode .dash-chart-card:hover, body.dark-mode .dash-chart-card:hover { border-color: rgba(99,102,241,0.36) !important; box-shadow: 0 14px 32px rgba(0,0,0,0.4) !important; }
            .dash-hero-main-col { min-width: 0; flex: 1 1 320px; max-width: 100%; }
            .badge.dash-hero-eyebrow { max-width: 100%; white-space: normal; text-align: left; }
            .dash-period-switcher { max-width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; flex-wrap: nowrap; scrollbar-width: none; }
            .dash-period-switcher::-webkit-scrollbar { display: none; }
            .dash-period-switcher .btn { white-space: nowrap; flex-shrink: 0; }
            @media (max-width: 767.98px) {
                .dash-hero-main-col { flex: 0 0 auto !important; width: 100% !important; }
                .dash-hero-actions-col { margin-left: 0 !important; width: 100% !important; }
            }
            @media (max-width: 575.98px) {
                .dash-hero-surface { padding: 14px 14px !important; border-radius: 14px; }
                .dash-hero-icon-box { width: 40px; height: 40px; font-size: 18px; border-radius: 11px; }
                .dash-hero-surface .dash-hero-title { font-size: clamp(1.1rem, 4.6vw, 1.35rem) !important; }
            }
        </style>
    @endonce

    <!-- Top Adaptive Deep-Indigo Hero Header & Filter Bar -->
    <div class="nk-block-head nk-block-head-sm mb-4 dash-hero-surface">
        <div class="nk-block-between align-items-center flex-wrap gap-3">
            <div class="nk-block-head-content dash-hero-main-col">
                <div class="d-flex align-items-start align-items-sm-center gap-3">
                    <div class="dash-hero-icon-box" aria-hidden="true">
                        <em class="icon ni {{ $isCommandCenter ? 'ni-grid-alt' : 'ni-user-check' }}"></em>
                    </div>
                    <div class="min-w-0 flex-grow-1">
                        <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                            @if ($isCommandCenter)
                                <span class="badge rounded-pill dash-hero-eyebrow px-3 py-1 d-inline-flex align-items-center gap-1"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="bottom"
                                    data-bs-title="Tampilan pusat kendali untuk memantau seluruh aktivitas, pengguna, dan kesehatan sistem"
                                    title="Tampilan pusat kendali untuk memantau seluruh aktivitas, pengguna, dan kesehatan sistem">
                                    <em class="icon ni ni-shield-check"></em>
                                    <span>{{ __('dashboard.hero.exec_badge') }}</span>
                                </span>
                            @else
                                <span class="badge rounded-pill dash-hero-eyebrow px-3 py-1 d-inline-flex align-items-center gap-1"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="bottom"
                                    data-bs-title="Ruang kerja pribadi yang menampilkan ringkasan akun, notifikasi, dan riwayat aktivitas Anda"
                                    title="Ruang kerja pribadi yang menampilkan ringkasan akun, notifikasi, dan riwayat aktivitas Anda">
                                    <em class="icon ni ni-user-check"></em>
                                    <span>{{ __('dashboard.hero.user_badge') }}</span>
                                </span>
                            @endif
                            <span class="dash-hero-meta small"
                                data-bs-toggle="tooltip"
                                data-bs-placement="bottom"
                                data-bs-title="Waktu terakhir angka statistik di halaman ini diperbarui dari server"
                                title="Waktu terakhir angka statistik di halaman ini diperbarui dari server">
                                | {{ __('dashboard.hero.last_updated') }}: <strong>{{ $analytics['generated_at'] ?? __('common.actions.processing') }}</strong>
                            </span>
                        </div>
                        <h3 class="nk-block-title page-title dash-hero-title fw-bold mb-1" style="font-size: clamp(1.2rem, 2.3vw, 1.7rem);">
                            <span>{{ $isCommandCenter
                                ? (app()->getLocale() === 'en' ? 'Executive Analytics & System Control Center' : 'Executive Analytics & Pusat Kendali Sistem')
                                : (app()->getLocale() === 'en' ? 'Personal Workspace & Activity' : 'Workspace & Aktivitas Pribadi') }}</span>
                            <span class="d-inline-flex align-middle ms-1">
                                <x-custom.tooltip-hint
                                    light
                                    :text="$isCommandCenter
                                        ? (app()->getLocale() === 'en'
                                            ? 'Main overview for monitoring user metrics, web traffic, notification streams, and server health in one screen.'
                                            : 'Halaman utama untuk melihat ringkasan jumlah pengguna, kunjungan web, arus notifikasi, dan kondisi kesehatan server dalam satu layar.')
                                        : (app()->getLocale() === 'en'
                                            ? 'Your personal workspace for tracking notifications, account security, and recent activity logs.'
                                            : 'Halaman utama akun Anda untuk memantau pemberitahuan terbaru, keamanan profil, dan jejak aktivitas pribadi.')" />
                            </span>
                        </h3>
                        <p class="dash-hero-subtitle mb-0">
                            {{ $isCommandCenter
                                ? (app()->getLocale() === 'en'
                                    ? 'Operational command center for service management, activity monitoring, and platform analytics.'
                                    : 'Pusat kendali operasional, manajemen layanan, pemantauan aktivitas, dan analitik aplikasi.')
                                : (app()->getLocale() === 'en'
                                    ? 'Summary of your personal notifications, account activity trail, and quick module access.'
                                    : 'Ringkasan notifikasi pribadi, rekam jejak aktivitas akun Anda, dan akses cepat modul yang tersedia.') }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Time Range Filter & Actions -->
            <div class="nk-block-head-content ms-auto dash-hero-actions-col">
                <div class="d-flex align-items-center flex-wrap gap-2 w-100">
                    <!-- Period Pill Switcher -->
                    <div class="btn-group dash-period-switcher p-1 rounded-pill shadow-xs" role="group" aria-label="Filter Rentang Waktu">
                        @foreach ($periods as $periodKey => $periodLabel)
                            <button type="button"
                                class="btn btn-xs rounded-pill px-3 fw-bold {{ $period === $periodKey ? 'btn-primary text-white shadow-xs' : 'btn-ghost dash-period-btn-idle' }}"
                                wire:click="setPeriod('{{ $periodKey }}')"
                                wire:loading.attr="disabled"
                                wire:target="setPeriod('{{ $periodKey }}')"
                                data-bs-toggle="tooltip"
                                data-bs-placement="bottom"
                                data-bs-title="{{ $periodTooltips[$periodKey] ?? 'Filter periode ' . $periodLabel }}"
                                title="{{ $periodTooltips[$periodKey] ?? 'Filter periode ' . $periodLabel }}">
                                <span wire:loading.remove wire:target="setPeriod('{{ $periodKey }}')">{{ $periodLabel }}</span>
                                <span wire:loading wire:target="setPeriod('{{ $periodKey }}')" style="display: none;">
                                    <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                    <span class="ms-1">{{ $periodLabel }}</span>
                                </span>
                            </button>
                        @endforeach
                    </div>

                    <!-- Refresh Button -->
                    <button type="button" class="btn dash-refresh-btn btn-icon rounded-circle border shadow-xs"
                        wire:click="refreshDashboard"
                        wire:loading.attr="disabled"
                        wire:target="refreshDashboard"
                        data-bs-toggle="tooltip"
                        data-bs-placement="bottom"
                        data-bs-title="Muat ulang seluruh angka statistik, grafik, dan status kesehatan sistem terbaru saat ini"
                        title="Muat ulang seluruh angka statistik, grafik, dan status kesehatan sistem terbaru saat ini"
                        aria-label="Segarkan Data Realtime">
                        <em class="icon ni ni-reload" wire:loading.remove wire:target="refreshDashboard"></em>
                        <span wire:loading wire:target="refreshDashboard" style="display: none;">
                            <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                        </span>
                    </button>
                </div>
            </div>
        </div>

        <!-- System Health Quick Ribbon (Strictly gated to system.overview.view / SUPER-ADMIN) -->
        @if ($canViewSystemHealth)
            @php
                $ribbonHealth = $health ?? [
                    'database' => ['status' => 'Memuat...', 'latency' => '-'],
                    'server' => ['status' => 'Memuat...'],
                    'cache' => ['status' => 'Memuat...'],
                    'security' => ['status' => 'Memuat...'],
                ];
            @endphp
            <div class="d-flex align-items-center flex-wrap gap-2 mt-3 pt-2 border-top dash-hero-divider">
                <span class="dash-health-label fw-bold small me-1 d-inline-flex align-items-center gap-1">
                    <em class="icon ni ni-activity"></em>
                    <span>Status Sistem:</span>
                    <x-custom.tooltip-hint
                        light
                        placement="top"
                        text="Indikator kondisi mesin utama aplikasi saat ini, mencakup kecepatan respons database, kesehatan server, memori cache, dan perlindungan keamanan." />
                </span>
                <span class="badge rounded-pill dash-status-pill dash-status-pill--success border px-2.5 py-1 small d-inline-flex align-items-center gap-1.5"
                    style="line-height: 1;"
                    data-bs-toggle="tooltip"
                    data-bs-placement="top"
                    data-bs-title="Kondisi sambungan pusat penyimpanan data (database) beserta waktu tanggapnya — semakin kecil angkanya semakin cepat"
                    title="Kondisi sambungan pusat penyimpanan data (database) beserta waktu tanggapnya — semakin kecil angkanya semakin cepat">
                    <span class="pulse-dot-green-sm align-self-center"></span>
                    <span>Database: {{ $ribbonHealth['database']['status'] }} ({{ $ribbonHealth['database']['latency'] }})</span>
                </span>
                <span class="badge rounded-pill dash-status-pill dash-status-pill--primary border px-2.5 py-1 small d-inline-flex align-items-center gap-1.5"
                    style="line-height: 1;"
                    data-bs-toggle="tooltip"
                    data-bs-placement="top"
                    data-bs-title="Status kesiapan mesin server aplikasi dalam melayani permintaan pengguna"
                    title="Status kesiapan mesin server aplikasi dalam melayani permintaan pengguna">
                    <em class="icon ni ni-server"></em>
                    <span>{{ $ribbonHealth['server']['status'] }}</span>
                </span>
                <span class="badge rounded-pill dash-status-pill dash-status-pill--info border px-2.5 py-1 small d-inline-flex align-items-center gap-1.5"
                    style="line-height: 1;"
                    data-bs-toggle="tooltip"
                    data-bs-placement="top"
                    data-bs-title="Kondisi memori percepatan (cache) yang membuat halaman aplikasi terbuka jauh lebih gesit"
                    title="Kondisi memori percepatan (cache) yang membuat halaman aplikasi terbuka jauh lebih gesit">
                    <em class="icon ni ni-zap"></em>
                    <span>Cache: {{ $ribbonHealth['cache']['status'] }}</span>
                </span>
                <span class="badge rounded-pill dash-status-pill dash-status-pill--neutral border px-2.5 py-1 small d-inline-flex align-items-center gap-1.5"
                    style="line-height: 1;"
                    data-bs-toggle="tooltip"
                    data-bs-placement="top"
                    data-bs-title="Status lapisan pengamanan sistem dari upaya akses mencurigakan atau serangan otomatis"
                    title="Status lapisan pengamanan sistem dari upaya akses mencurigakan atau serangan otomatis">
                    <em class="icon ni ni-shield-check text-success"></em>
                    <span>{{ $ribbonHealth['security']['status'] }}</span>
                </span>
            </div>
        @endif
    </div>

    @if (! $isReady)
        <x-custom.shimmer.metric-cards :count="$isCommandCenter ? 4 : 3" />

        <div class="row g-3 mb-4">
            <div class="col-lg-7">
                <x-custom.shimmer.chart :withCard="true" :height="290" titleWidth="220px" />
            </div>
            <div class="col-lg-5">
                <x-custom.shimmer.chart :withCard="true" type="donut" :height="290" titleWidth="200px" />
            </div>
        </div>
    @else
        <!-- BARIS 1: ADAPTIVE KPI CARDS -->
        <div class="row g-3 mb-4">
            <!-- 1. Total Pengguna Sistem (ONLY users.view / SUPER-ADMIN) -->
            @if (! empty($kpis['submissions']))
                <div class="col-sm-6 col-xl-3">
                    <div class="card card-bordered dash-card dash-anim-card h-100 rounded-4 shadow-sm border-start border-4 border-primary" style="--dash-delay: 40ms;">
                        <div class="card-inner p-3 d-flex flex-column justify-content-between h-100">
                            <div>
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <span class="text-muted small fw-bold text-uppercase d-inline-flex align-items-center gap-1.5">
                                        <span>Total Pengguna Sistem</span>
                                        <x-custom.tooltip-hint text="Jumlah seluruh akun pengguna yang terdaftar di aplikasi beserta persentase pertumbuhannya pada periode yang dipilih." />
                                    </span>
                                    <div class="rounded-3 d-flex align-items-center justify-content-center dash-kpi-icon dash-kpi-icon--primary">
                                        <em class="icon ni ni-users fs-5"></em>
                                    </div>
                                </div>
                                <div class="d-flex align-items-baseline gap-2 mb-2">
                                    <h3 class="fw-bold dash-heading mb-0 fs-2">{{ number_format($kpis['submissions']['total']) }}</h3>
                                    <span class="badge rounded-pill bg-success-subtle text-success small"
                                        data-bs-toggle="tooltip"
                                        data-bs-placement="top"
                                        data-bs-title="Persentase penambahan pengguna baru pada periode ini"
                                        title="Persentase penambahan pengguna baru pada periode ini">
                                        <em class="icon ni ni-arrow-up-right me-0"></em> +{{ $kpis['submissions']['growth'] }}%
                                    </span>
                                </div>
                            </div>
                            <div class="pt-2 border-top dash-divider">
                                <div class="d-flex align-items-center justify-content-between small text-muted" style="font-size: 11px;">
                                    <span class="text-warning fw-bold" data-bs-toggle="tooltip" data-bs-placement="top" data-bs-title="Akun yang baru mendaftar pada periode ini" title="Akun yang baru mendaftar pada periode ini"><em class="icon ni ni-clock me-1"></em>{{ $kpis['submissions']['menunggu'] }} Baru</span>
                                    <span class="text-info fw-bold" data-bs-toggle="tooltip" data-bs-placement="top" data-bs-title="Akun dengan peran pengelola atau administrator" title="Akun dengan peran pengelola atau administrator"><em class="icon ni ni-shield-star me-1"></em>{{ $kpis['submissions']['diproses'] ?? 0 }} Admin</span>
                                    <span class="text-success fw-bold" data-bs-toggle="tooltip" data-bs-placement="top" data-bs-title="Akun pengguna aktif standar" title="Akun pengguna aktif standar"><em class="icon ni ni-check me-1"></em>{{ $kpis['submissions']['selesai'] }} User</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <!-- 2. Trafik Kunjungan Web (ONLY visitor.view / SUPER-ADMIN) -->
            @if (! empty($kpis['visitors']))
                <div class="col-sm-6 col-xl-3">
                    <div class="card card-bordered dash-card dash-anim-card h-100 rounded-4 shadow-sm border-start border-4 border-info" style="--dash-delay: 90ms;">
                        <div class="card-inner p-3 d-flex flex-column justify-content-between h-100">
                            <div>
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <span class="text-muted small fw-bold text-uppercase d-inline-flex align-items-center gap-1.5">
                                        <span>Trafik Kunjungan Web</span>
                                        <x-custom.tooltip-hint text="Total berapa kali halaman aplikasi dibuka oleh pengunjung serta jumlah perangkat/pengunjung unik." />
                                    </span>
                                    <div class="rounded-3 d-flex align-items-center justify-content-center dash-kpi-icon dash-kpi-icon--info">
                                        <em class="icon ni ni-globe fs-5"></em>
                                    </div>
                                </div>
                                <div class="d-flex align-items-baseline gap-2 mb-2">
                                    <h3 class="fw-bold dash-heading mb-0 fs-2">{{ number_format($kpis['visitors']['total']) }}</h3>
                                    <span class="badge rounded-pill bg-info-subtle text-info small"
                                        data-bs-toggle="tooltip"
                                        data-bs-placement="top"
                                        data-bs-title="Jumlah orang atau perangkat berbeda yang mengunjungi aplikasi"
                                        title="Jumlah orang atau perangkat berbeda yang mengunjungi aplikasi">
                                        <em class="icon ni ni-users me-1"></em>{{ number_format($kpis['visitors']['unique']) }} Unik
                                    </span>
                                </div>
                            </div>
                            <div class="pt-2 border-top dash-divider">
                                <div class="d-flex align-items-center justify-content-between small text-muted" style="font-size: 11px;">
                                    <span data-bs-toggle="tooltip" data-bs-placement="top" data-bs-title="Jumlah kunjungan sepanjang hari ini" title="Jumlah kunjungan sepanjang hari ini">Hari Ini: <strong class="dash-heading">{{ $kpis['visitors']['today_visits'] }}</strong></span>
                                    <span data-bs-toggle="tooltip" data-bs-placement="top" data-bs-title="Perkiraan pengguna yang sedang membuka aplikasi saat ini" title="Perkiraan pengguna yang sedang membuka aplikasi saat ini">Sesi Aktif: <strong class="text-success">{{ $kpis['visitors']['active_sessions'] }} Online</strong></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <!-- 3. Notifikasi (Global untuk notifications.manage/SUPER-ADMIN, Pribadi visibleFor untuk USER/MANAGER) -->
            @if (! empty($kpis['notifications']))
                @php
                    $isGlobalNotif = ($kpis['notifications']['scope'] ?? 'personal') === 'global';
                @endphp
                <div class="{{ $isCommandCenter ? 'col-sm-6 col-xl-3' : 'col-sm-6 col-xl-4' }}">
                    <div class="card card-bordered dash-card dash-anim-card h-100 rounded-4 shadow-sm border-start border-4 border-success" style="--dash-delay: 140ms;">
                        <div class="card-inner p-3 d-flex flex-column justify-content-between h-100">
                            <div>
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <span class="text-muted small fw-bold text-uppercase d-inline-flex align-items-center gap-1.5">
                                        <span>{{ $isGlobalNotif ? 'Pemberitahuan & Notifikasi' : 'Notifikasi Saya' }}</span>
                                        <x-custom.tooltip-hint :text="$isGlobalNotif
                                            ? 'Jumlah seluruh pesan pemberitahuan sistem yang telah dikirimkan kepada pengguna beserta tingkat keterbacaannya.'
                                            : 'Jumlah pemberitahuan yang masuk ke akun Anda beserta jumlah pesan yang belum sempat dibaca.'" />
                                    </span>
                                    <div class="rounded-3 d-flex align-items-center justify-content-center dash-kpi-icon dash-kpi-icon--success">
                                        <em class="icon ni ni-bell fs-5"></em>
                                    </div>
                                </div>
                                <div class="d-flex align-items-baseline gap-2 mb-2">
                                    <h3 class="fw-bold dash-heading mb-0 fs-3">{{ number_format($kpis['notifications']['total'] ?? 0) }}</h3>
                                    <span class="badge rounded-pill bg-success-subtle text-success small">
                                        {{ $isGlobalNotif ? 'Terkirim' : 'Diterima' }}
                                    </span>
                                </div>
                            </div>
                            <div class="pt-2 border-top dash-divider">
                                <div class="d-flex align-items-center justify-content-between small text-muted" style="font-size: 11px;">
                                    <span data-bs-toggle="tooltip" data-bs-placement="top" data-bs-title="Jumlah pemberitahuan yang belum dibuka" title="Jumlah pemberitahuan yang belum dibuka">Belum Dibaca: <strong class="text-warning">{{ number_format($kpis['notifications']['unread'] ?? 0) }}</strong></span>
                                    <span data-bs-toggle="tooltip" data-bs-placement="top" data-bs-title="Persentase pemberitahuan yang sudah dibaca dari total pesan" title="Persentase pemberitahuan yang sudah dibaca dari total pesan">Keterbacaan: <strong class="text-success">{{ $kpis['notifications']['read_rate'] ?? 100 }}%</strong></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <!-- 4. Aktivitas Audit (Global untuk audit.logs.view/SUPER-ADMIN, Pribadi actor_id untuk lainnya) -->
            @if (! empty($kpis['audits']))
                @php
                    $isGlobalAudit = ($kpis['audits']['scope'] ?? 'personal') === 'global';
                @endphp
                <div class="{{ $isCommandCenter ? 'col-sm-6 col-xl-3' : 'col-sm-6 col-xl-4' }}">
                    <div class="card card-bordered dash-card dash-anim-card h-100 rounded-4 shadow-sm border-start border-4 border-warning" style="--dash-delay: 190ms;">
                        <div class="card-inner p-3 d-flex flex-column justify-content-between h-100">
                            <div>
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <span class="text-muted small fw-bold text-uppercase d-inline-flex align-items-center gap-1.5">
                                        <span>{{ $isGlobalAudit ? 'Aktivitas Audit & Log' : 'Aktivitas Akun Saya' }}</span>
                                        <x-custom.tooltip-hint :text="$isGlobalAudit
                                            ? 'Rekam jejak otomatis atas setiap aktivitas login, perubahan data, dan peristiwa keamanan di seluruh sistem.'
                                            : 'Jumlah aktivitas yang tercatat dilakukan menggunakan akun Anda sendiri.'" />
                                    </span>
                                    <div class="rounded-3 d-flex align-items-center justify-content-center dash-kpi-icon dash-kpi-icon--warning">
                                        <em class="icon ni {{ $isGlobalAudit ? 'ni-shield-check' : 'ni-activity-round' }} fs-5"></em>
                                    </div>
                                </div>
                                <div class="d-flex align-items-baseline gap-2 mb-2">
                                    <h3 class="fw-bold dash-heading mb-0 fs-2">{{ number_format($kpis['audits']['total'] ?? 0) }} <span class="text-muted fs-6 fw-normal">Log</span></h3>
                                    <span class="badge rounded-pill bg-success-subtle text-success small">
                                        {{ $isGlobalAudit ? '100% Tercatat' : 'Akun Pribadi' }}
                                    </span>
                                </div>
                            </div>
                            <div class="pt-2 border-top dash-divider">
                                <div class="d-flex align-items-center justify-content-between small text-muted" style="font-size: 11px;">
                                    <span data-bs-toggle="tooltip" data-bs-placement="top" data-bs-title="Jumlah aksi yang terekam sepanjang periode yang dipilih" title="Jumlah aksi yang terekam sepanjang periode yang dipilih">{{ $isGlobalAudit ? 'Audit Trail:' : 'Periode:' }} <strong class="text-primary">{{ number_format($kpis['audits']['period_total'] ?? $kpis['audits']['total'] ?? 0) }} Aksi</strong></span>
                                    @if (! empty($kpis['security']))
                                        <span data-bs-toggle="tooltip" data-bs-placement="top" data-bs-title="Jumlah alamat jaringan (IP) yang diblokir karena aktivitas mencurigakan" title="Jumlah alamat jaringan (IP) yang diblokir karena aktivitas mencurigakan">Blokir IP: <strong class="text-danger">{{ number_format($kpis['security']['blocked_ips']) }}</strong></span>
                                    @else
                                        <span>Status: <strong class="text-success">Terverifikasi</strong></span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <!-- 5. Status Akun Pribadi (Khusus Non-Command Center agar layout tetap seimbang & informatif) -->
            @if (! $isCommandCenter && ! empty($kpis['account']))
                <div class="col-sm-12 col-xl-4">
                    <div class="card card-bordered dash-card dash-anim-card h-100 rounded-4 shadow-sm border-start border-4 border-primary" style="--dash-delay: 220ms;">
                        <div class="card-inner p-3 d-flex flex-column justify-content-between h-100">
                            <div>
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <span class="text-muted small fw-bold text-uppercase d-inline-flex align-items-center gap-1.5">
                                        <span>Profil &amp; Keamanan Akun</span>
                                        <x-custom.tooltip-hint text="Ringkasan jabatan akses, status perlindungan verifikasi dua langkah (2FA), dan waktu terakhir akun Anda masuk." />
                                    </span>
                                    <div class="rounded-3 d-flex align-items-center justify-content-center dash-kpi-icon dash-kpi-icon--primary">
                                        <em class="icon ni ni-user-circle fs-5"></em>
                                    </div>
                                </div>
                                <div class="d-flex align-items-baseline gap-2 mb-2">
                                    <h3 class="fw-bold dash-heading mb-0 fs-4 text-truncate">{{ $kpis['account']['role_label'] }}</h3>
                                    <span class="badge rounded-pill {{ $kpis['account']['two_factor_enabled'] ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning' }} small"
                                        data-bs-toggle="tooltip"
                                        data-bs-placement="top"
                                        data-bs-title="{{ $kpis['account']['two_factor_enabled'] ? 'Akun Anda sudah dilindungi verifikasi 2 langkah (2FA)' : 'Disarankan mengaktifkan 2FA di menu Pengaturan Profil untuk keamanan ekstra' }}"
                                        title="{{ $kpis['account']['two_factor_enabled'] ? 'Akun Anda sudah dilindungi verifikasi 2 langkah (2FA)' : 'Disarankan mengaktifkan 2FA di menu Pengaturan Profil untuk keamanan ekstra' }}">
                                        {{ $kpis['account']['two_factor_enabled'] ? '2FA Aktif' : '2FA Standar' }}
                                    </span>
                                </div>
                            </div>
                            <div class="pt-2 border-top dash-divider">
                                <div class="d-flex align-items-center justify-content-between small text-muted" style="font-size: 11px;">
                                    <span>Email: <strong class="text-success">{{ $kpis['account']['verified'] ? 'Terverifikasi' : 'Belum Verifikasi' }}</strong></span>
                                    <span>Login: <strong class="dash-heading">{{ $kpis['account']['last_login_at'] }}</strong></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <!-- Permission-Gated Quick Banners -->
        @if (! empty($banners))
            <div class="row g-3 mb-4">
                @foreach ($banners as $banner)
                    <div class="{{ count($banners) === 1 ? 'col-12' : 'col-md-6' }}">
                        <div class="card border-0 shadow-xs rounded-4 text-white overflow-hidden dash-anim-card {{ $banner['theme'] }}" style="--dash-delay: 160ms;">
                            <div class="card-body p-3 d-flex align-items-center justify-content-between gap-3">
                                <div class="d-flex align-items-center gap-3 min-w-0">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center text-white dash-promo-icon">
                                        <em class="icon ni {{ $banner['icon'] }} fs-5"></em>
                                    </div>
                                    <div class="min-w-0">
                                        <h6 class="text-white fw-bold mb-0 fs-6 text-truncate">{{ $banner['title'] }}</h6>
                                        <span class="text-white-50 d-block text-truncate" style="font-size: 11px;">{{ $banner['description'] }}</span>
                                    </div>
                                </div>
                                <a href="{{ route($banner['route'], $banner['params'] ?? []) }}"
                                    class="btn btn-xs dash-banner-cta-btn rounded-pill px-3 fw-bold shadow-sm flex-shrink-0"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    data-bs-title="Buka halaman {{ $banner['title'] }}"
                                    title="Buka halaman {{ $banner['title'] }}">
                                    Buka <em class="icon ni ni-arrow-right ms-1"></em>
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <!-- BARIS 2: VISITOR ANALYTICS & WORKLOAD VELOCITY (Permission-Gated) -->
        @if (! empty($charts['visitorTrend']) || ! empty($charts['serviceVelocity']))
            <div class="row g-3 mb-4">
                @if (! empty($charts['visitorTrend']))
                    <div class="{{ ! empty($charts['serviceVelocity']) ? 'col-lg-7' : 'col-12' }}">
                        <div class="card card-bordered dash-card dash-chart-card h-100 rounded-4 shadow-sm" style="--dash-delay: 180ms;">
                            <div class="card-inner">
                                <div class="card-title-group align-start mb-2">
                                    <div class="card-title">
                                        <h6 class="title fs-6 fw-bold dash-heading d-flex align-items-center gap-1.5 flex-wrap">
                                            <em class="icon ni ni-globe text-primary"></em>
                                            <span>Tren Trafik Pengunjung Publik (Visitor Analytics)</span>
                                            <x-custom.tooltip-hint text="Grafik harian yang membandingkan total berapa kali halaman dibuka dengan jumlah orang/perangkat berbeda yang berkunjung." />
                                        </h6>
                                        <p class="text-soft small mb-0">Perbandingan Total Kunjungan vs Pengunjung Unik per hari</p>
                                    </div>
                                    <div class="card-tools">
                                        <span class="badge bg-outline-primary rounded-pill small"
                                            data-bs-toggle="tooltip"
                                            data-bs-placement="top"
                                            data-bs-title="Tanggal dengan jumlah kunjungan harian paling tinggi selama periode terpilih"
                                            title="Tanggal dengan jumlah kunjungan harian paling tinggi selama periode terpilih">
                                            <em class="icon ni ni-spark text-warning me-1"></em>Puncak: <strong>{{ $charts['visitorTrend']['peak_date'] }} ({{ $charts['visitorTrend']['peak_count'] }} Hits)</strong>
                                        </span>
                                    </div>
                                </div>
                                <div wire:ignore id="chart-visitor-trend" style="min-height: 290px; width: 100%;"></div>
                            </div>
                        </div>
                    </div>
                @endif

                @if (! empty($charts['serviceVelocity']))
                    <div class="{{ ! empty($charts['visitorTrend']) ? 'col-lg-5' : 'col-12' }}">
                        <div class="card card-bordered dash-card dash-chart-card h-100 rounded-4 shadow-sm" style="--dash-delay: 180ms;">
                            <div class="card-inner">
                                <div class="card-title-group align-start mb-2">
                                    <div class="card-title">
                                        <h6 class="title fs-6 fw-bold dash-heading d-flex align-items-center gap-1.5 flex-wrap">
                                            <em class="icon ni ni-activity text-teal"></em>
                                            <span>Pertumbuhan Pengguna &amp; Aktivitas</span>
                                            <x-custom.tooltip-hint text="Grafik perbandingan laju pendaftaran akun baru dan intensitas aktivitas sistem setiap harinya." />
                                        </h6>
                                        <p class="text-soft small mb-0">Tren pendaftaran akun dan aktivitas audit harian</p>
                                    </div>
                                    <div class="card-tools">
                                        <span class="badge dash-subtle-badge small"
                                            data-bs-toggle="tooltip"
                                            data-bs-placement="top"
                                            data-bs-title="Rentang waktu data yang sedang ditampilkan pada grafik ini"
                                            title="Rentang waktu data yang sedang ditampilkan pada grafik ini">
                                            Periode: {{ $analytics['period_label'] ?? '' }}
                                        </span>
                                    </div>
                                </div>
                                <div wire:ignore id="chart-service-velocity" style="min-height: 290px; width: 100%;"></div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        @endif

        <!-- BARIS 3: ROLE COMPOSITION, SYSTEM ACTIVITY & DEVICES (Permission-Gated) -->
        @if (! empty($charts['serviceCategories']) || ! empty($charts['systemActivity']) || ! empty($charts['devicePlatforms']))
            <div class="row g-3 mb-4">
                @if (! empty($charts['serviceCategories']))
                    <div class="col-md-6 col-lg-4">
                        <div class="card card-bordered dash-card dash-chart-card h-100 rounded-4 shadow-sm" style="--dash-delay: 180ms;">
                            <div class="card-inner">
                                <div class="card-title-group align-start mb-2">
                                    <div class="card-title">
                                        <h6 class="title fs-6 fw-bold dash-heading d-flex align-items-center gap-1.5 flex-wrap">
                                            <em class="icon ni ni-pie text-info"></em>
                                            <span>Komposisi Peran Pengguna</span>
                                            <x-custom.tooltip-hint text="Diagram pembagian persentase jumlah pengguna berdasarkan peran atau tingkat hak akses mereka di sistem." />
                                        </h6>
                                        <p class="text-soft small mb-0">Pangsa pengguna per peran (Role)</p>
                                    </div>
                                </div>
                                <div wire:ignore id="chart-service-categories" style="min-height: 250px; width: 100%;"></div>
                                <div class="text-center pt-2 border-top dash-divider mt-2">
                                    <span class="text-muted small">Dominan: <strong class="text-primary">{{ $charts['serviceCategories']['top_category'] }}</strong></span>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif

                @if (! empty($charts['systemActivity']))
                    <div class="col-md-6 col-lg-4">
                        <div class="card card-bordered dash-card dash-chart-card h-100 rounded-4 shadow-sm" style="--dash-delay: 180ms;">
                            <div class="card-inner">
                                <div class="card-title-group align-start mb-2">
                                    <div class="card-title">
                                        <h6 class="title fs-6 fw-bold dash-heading d-flex align-items-center gap-1.5 flex-wrap">
                                            <em class="icon ni ni-bar-chart text-warning"></em>
                                            <span>Aktivitas Transaksi Sistem</span>
                                            <x-custom.tooltip-hint text="Pola kepadatan penggunaan aplikasi berdasarkan jam untuk membantu mengenali jam sibuk operasional." />
                                        </h6>
                                        <p class="text-soft small mb-0">Volume interaksi pengguna per rentang jam</p>
                                    </div>
                                </div>
                                <div wire:ignore id="chart-system-activity" style="min-height: 250px; width: 100%;"></div>
                                <div class="text-center pt-2 border-top dash-divider mt-2">
                                    <span class="text-muted small">Jam Sibuk Operasional: <strong class="dash-heading">08:00 – 16:00 WIB</strong></span>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif

                @if (! empty($charts['devicePlatforms']))
                    <div class="col-md-12 col-lg-4">
                        <div class="card card-bordered dash-card dash-chart-card h-100 rounded-4 shadow-sm" style="--dash-delay: 180ms;">
                            <div class="card-inner">
                                <div class="card-title-group align-start mb-2">
                                    <div class="card-title">
                                        <h6 class="title fs-6 fw-bold dash-heading d-flex align-items-center gap-1.5 flex-wrap">
                                            <em class="icon ni ni-mobile text-purple"></em>
                                            <span>Perangkat Pengunjung</span>
                                            <x-custom.tooltip-hint text="Sebaran jenis perangkat (komputer, ponsel, atau tablet) yang digunakan pengunjung saat membuka aplikasi." />
                                        </h6>
                                        <p class="text-soft small mb-0">Platform &amp; ekosistem akses pengunjung</p>
                                    </div>
                                </div>
                                <div wire:ignore id="chart-device-platforms" style="min-height: 250px; width: 100%;"></div>
                                <div class="text-center pt-2 border-top dash-divider mt-2">
                                    <span class="text-muted small">Distribusi Perangkat Terdeteksi</span>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        @endif

        <!-- BARIS 4: ARUS NOTIFIKASI & DISTRIBUSI MODUL (Permission-Gated) -->
        @if (! empty($charts['revenueStream']) || ! empty($charts['districtRankings']))
            <div class="row g-3 mb-4">
                @if (! empty($charts['revenueStream']))
                    <div class="{{ ! empty($charts['districtRankings']) ? 'col-lg-6' : 'col-12' }}">
                        <div class="card card-bordered dash-card dash-chart-card h-100 rounded-4 shadow-sm" style="--dash-delay: 180ms;">
                            <div class="card-inner">
                                <div class="card-title-group align-start mb-2">
                                    <div class="card-title">
                                        <h6 class="title fs-6 fw-bold dash-heading d-flex align-items-center gap-1.5 flex-wrap">
                                            <em class="icon ni ni-bell text-success"></em>
                                            <span>{{ ! empty($scopes['global_notifications']) ? 'Arus Notifikasi & Komunikasi' : 'Arus Notifikasi Saya' }}</span>
                                            <x-custom.tooltip-hint :text="! empty($scopes['global_notifications'])
                                                ? 'Perbandingan jumlah pesan pemberitahuan yang dikirimkan sistem dengan yang sudah dibaca pengguna tiap bulan.'
                                                : 'Perbandingan jumlah pemberitahuan yang masuk ke akun Anda dengan yang sudah Anda baca tiap bulan.'" />
                                        </h6>
                                        <p class="text-soft small mb-0">
                                            {{ ! empty($scopes['global_notifications'])
                                                ? 'Tren volume notifikasi sistem terkirim dan dibaca per bulan'
                                                : 'Tren pemberitahuan yang diterima dan Anda baca per bulan' }}
                                        </p>
                                    </div>
                                    <div class="card-tools">
                                        <span class="badge dash-subtle-badge dash-subtle-badge--success small"
                                            data-bs-toggle="tooltip"
                                            data-bs-placement="top"
                                            data-bs-title="{{ ! empty($scopes['global_notifications']) ? 'Cakupan seluruh pengguna sistem' : 'Cakupan khusus akun pribadi Anda' }}"
                                            title="{{ ! empty($scopes['global_notifications']) ? 'Cakupan seluruh pengguna sistem' : 'Cakupan khusus akun pribadi Anda' }}">
                                            {{ ! empty($scopes['global_notifications']) ? 'Global Sistem' : 'Akun Pribadi' }}
                                        </span>
                                    </div>
                                </div>
                                <div wire:ignore id="chart-revenue-stream" style="min-height: 280px; width: 100%;"></div>
                            </div>
                        </div>
                    </div>
                @endif

                @if (! empty($charts['districtRankings']))
                    <div class="{{ ! empty($charts['revenueStream']) ? 'col-lg-6' : 'col-12' }}">
                        <div class="card card-bordered dash-card dash-chart-card h-100 rounded-4 shadow-sm" style="--dash-delay: 180ms;">
                            <div class="card-inner">
                                <div class="card-title-group align-start mb-2">
                                    <div class="card-title">
                                        <h6 class="title fs-6 fw-bold dash-heading d-flex align-items-center gap-1.5 flex-wrap">
                                            <em class="icon ni ni-layers text-danger"></em>
                                            <span>Distribusi Aktivitas per Modul</span>
                                            <x-custom.tooltip-hint text="Perbandingan tingkat keaktifan penggunaan pada masing-masing menu atau modul di dalam aplikasi." />
                                        </h6>
                                        <p class="text-soft small mb-0">Statistik aktivitas data per modul sistem</p>
                                    </div>
                                </div>
                                <div wire:ignore id="chart-district-rankings" style="min-height: 280px; width: 100%;"></div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        @endif

        <!-- BARIS 5: RADAR KINERJA SLA & FEED AKTIVITAS TERKINI -->
        <div class="row g-3 mb-4">
            @if (! empty($charts['slaRadar']))
                <div class="col-lg-5">
                    <div class="card card-bordered dash-card dash-chart-card h-100 rounded-4 shadow-sm" style="--dash-delay: 180ms;">
                        <div class="card-inner">
                            <div class="card-title-group align-start mb-2">
                                <div class="card-title">
                                    <h6 class="title fs-6 fw-bold dash-heading d-flex align-items-center gap-1.5 flex-wrap">
                                        <em class="icon ni ni-target text-primary"></em>
                                        <span>Radar Kepatuhan Standar SOP &amp; SLA</span>
                                        <x-custom.tooltip-hint text="Penilaian 5 aspek keandalan sistem dan ketepatan layanan (0–100%). Semakin melebar ke luar, semakin prima kualitasnya." />
                                    </h6>
                                    <p class="text-soft small mb-0">Skor pencapaian 5 pilar keandalan sistem (0-100%)</p>
                                </div>
                            </div>
                            <div wire:ignore id="chart-sla-radar" style="min-height: 290px; width: 100%;"></div>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Operational / Personal Activity Stream & Permission-Gated Quick Shortcuts -->
            <div class="{{ ! empty($charts['slaRadar']) ? 'col-lg-7' : 'col-12' }}">
                <div class="card card-bordered h-100 rounded-4 shadow-sm operational-feed-card dash-chart-card" style="--dash-delay: 280ms;">
                    <div class="card-inner d-flex flex-column h-100">
                        {{-- Clean Minimal Header --}}
                        <div class="d-flex align-items-center justify-content-between gap-2 pb-2.5 mb-2 border-bottom dash-divider">
                            <div class="min-w-0">
                                <h6 class="title fs-15px fw-bold dash-heading mb-0 d-flex align-items-center gap-2">
                                    <em class="icon ni ni-activity-round text-primary"></em>
                                    <span class="text-truncate">{{ ! empty($scopes['audit_logs']) ? 'Live Operational Feed' : 'Aktivitas Akun Saya' }}</span>
                                    <x-custom.tooltip-hint :text="! empty($scopes['audit_logs'])
                                        ? 'Daftar kejadian dan aktivitas operasional terbaru yang baru saja berlangsung di sistem secara berurutan.'
                                        : 'Daftar aktivitas terbaru yang dilakukan menggunakan akun Anda.'" />
                                </h6>
                                <p class="text-muted fs-12px mb-0 text-truncate">
                                    {{ ! empty($scopes['audit_logs'])
                                        ? 'Aktivitas operasional & audit sistem terbaru'
                                        : 'Riwayat aktivitas terbaru pada akun Anda' }}
                                </p>
                            </div>
                            <div class="flex-shrink-0"
                                data-bs-toggle="tooltip"
                                data-bs-placement="top"
                                data-bs-title="Aliran aktivitas dipantau secara langsung"
                                title="Aliran aktivitas dipantau secara langsung">
                                <x-custom.badge.live-status status="success" theme="light" label="Live" :pulse="true" size="xs" />
                            </div>
                        </div>

                        {{-- Simple Scannable Events List --}}
                        <div class="dash-feed-list flex-grow-1 mb-2">
                            @forelse ($recentEvents as $evt)
                                <div class="dash-feed-row">
                                    <div class="d-flex align-items-center gap-2.5 min-w-0 flex-grow-1">
                                        <span class="dash-feed-icon {{ $evt['badge'] }}">
                                            <em class="icon ni {{ $evt['icon'] }}"></em>
                                        </span>
                                        <div class="min-w-0 flex-grow-1">
                                            <div class="d-flex align-items-center gap-1.5">
                                                @if (! empty($evt['ticket']))
                                                    <span class="dash-feed-code font-monospace flex-shrink-0">#{{ $evt['ticket'] }}</span>
                                                @endif
                                                <div class="fw-semibold dash-heading fs-13px text-truncate" title="{{ $evt['title'] }}">
                                                    {{ $evt['title'] }}
                                                </div>
                                            </div>
                                            <div class="text-muted fs-11px text-truncate" title="{{ $evt['subtitle'] }}">
                                                {{ $evt['subtitle'] }}
                                            </div>
                                        </div>
                                    </div>
                                    <span class="dash-feed-time" title="{{ $evt['time_ago'] }}">
                                        {{ $evt['time_ago'] }}
                                    </span>
                                </div>
                            @empty
                                <div class="text-center py-5 text-muted">
                                    <em class="icon ni ni-inbox fs-2 mb-1 d-block opacity-50"></em>
                                    <span class="fs-12px">Belum ada aktivitas tercatat.</span>
                                </div>
                            @endforelse
                        </div>

                        {{-- Simple Quick Action Shortcuts (Max 3 Visible + More Dropdown) --}}
                        @if (! empty($quickLinks))
                            @php
                                $primaryQuickLinks = array_slice($quickLinks, 0, 3);
                                $moreQuickLinks = array_slice($quickLinks, 3);
                            @endphp
                            <div class="pt-2.5 mt-auto border-top dash-divider">
                                <div class="d-flex align-items-center flex-wrap gap-1.5">
                                    <span class="text-muted fw-semibold fs-11px me-1 d-inline-flex align-items-center gap-1">
                                        <em class="icon ni ni-bolt text-warning"></em> Pintasan:
                                    </span>

                                    @foreach ($primaryQuickLinks as $link)
                                        <a href="{{ route($link['route'], $link['params'] ?? []) }}"
                                            wire:navigate
                                            class="btn btn-xs dash-shortcut-pill rounded-pill px-2.5 py-1 d-inline-flex align-items-center gap-1"
                                            data-bs-toggle="tooltip"
                                            data-bs-placement="top"
                                            data-bs-title="Buka pintasan cepat menuju halaman {{ $link['label'] }}"
                                            title="Buka pintasan cepat menuju halaman {{ $link['label'] }}">
                                            <em class="icon ni {{ $link['icon'] }} text-primary"></em>
                                            <span>{{ $link['label'] }}</span>
                                        </a>
                                    @endforeach

                                    @if (! empty($moreQuickLinks))
                                        <div class="dropdown">
                                            <button type="button"
                                                class="btn btn-xs dash-shortcut-pill rounded-pill px-2.5 py-1 d-inline-flex align-items-center gap-1"
                                                data-bs-toggle="dropdown"
                                                data-bs-display="static"
                                                data-tooltip="Tampilkan daftar pintasan cepat menu lainnya"
                                                data-bs-placement="top"
                                                aria-expanded="false"
                                                aria-label="Lihat pintasan lainnya">
                                                <em class="icon ni ni-more-h"></em>
                                                <span>Lainnya ({{ count($moreQuickLinks) }})</span>
                                            </button>
                                            <div class="dropdown-menu dropdown-menu-end shadow-lg dash-shortcut-more-menu">
                                                @foreach ($moreQuickLinks as $moreLink)
                                                    <a href="{{ route($moreLink['route'], $moreLink['params'] ?? []) }}"
                                                        wire:navigate
                                                        class="dropdown-item"
                                                        data-bs-toggle="tooltip"
                                                        data-bs-placement="left"
                                                        data-bs-title="Buka halaman {{ $moreLink['label'] }}"
                                                        title="Buka halaman {{ $moreLink['label'] }}">
                                                        <em class="icon ni {{ $moreLink['icon'] }} text-primary"></em>
                                                        <span>{{ $moreLink['label'] }}</span>
                                                    </a>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Modular Dashboard Widget Registry Deck (PROP-CORE-03) --}}
            @if (! empty($registeredWidgets ?? []))
                <div class="nk-block mt-4">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="d-flex align-items-center gap-2">
                            <em class="icon ni ni-grid-add-c text-primary"></em>
                            <h6 class="dash-heading fw-bold fs-14px mb-0">Modular Telemetry Widgets</h6>
                            <span class="badge badge-soft-indigo rounded-pill px-2 py-0.5 fs-10px">
                                {{ count($registeredWidgets) }} Aktif
                            </span>
                        </div>
                        <span class="text-muted fs-11px">Terfilter otomatis berdasarkan otorisasi IAM &amp; ekstensi aktif</span>
                    </div>
                    <div class="row g-3">
                        @foreach ($registeredWidgets as $widget)
                            <div class="col-md-6 col-xl-4" wire:key="dash-widget-{{ $widget['key'] }}">
                                @include($widget['view'], [
                                    'title' => $widget['title'],
                                    'data' => $widget['data'],
                                    'widgetKey' => $widget['key'],
                                ])
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    @endif
</div>
