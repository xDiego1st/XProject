@props([
    'title',
    'badge' => null,
    'badgeStyle' => null,
    'statusLabel' => null,
    'statusColor' => null,
    'theme' => null, // indigo, blue, teal, purple, emerald, cyan, rose, sky, amber, slate
    'icon' => 'ni-grid-alt',
    'iconGrad' => null,
    'description' => null,
    'moreLabel' => 'Menu aksi tambahan lainnya',
    'tooltip' => null,
])

@php
    $routeName = (string) (request()->route()?->getName() ?? '');
    $resolvedTheme = strtolower(trim((string) ($theme ?? '')));

    if ($resolvedTheme === '') {
        $resolvedTheme = match (true) {
            str_starts_with($routeName, 'admin.iam.'), str_contains($routeName, 'organization-units') => 'emerald',
            str_contains($routeName, 'security'), str_contains($routeName, 'audit'), str_contains($routeName, 'user-activity') => 'rose',
            str_starts_with($routeName, 'admin.system.storage.') => 'sky',
            str_contains($routeName, 'whatsapp'), str_contains($routeName, 'letter-formats') => 'teal',
            str_contains($routeName, 'campaigns') => 'purple',
            str_starts_with($routeName, 'admin.forms.') => 'blue',
            str_starts_with($routeName, 'admin.users.'), $routeName === 'admin.dashboard' => 'indigo',
            str_starts_with($routeName, 'admin.system.') => 'cyan',
            str_contains($routeName, 'settings'), str_contains($routeName, 'notification'), str_contains($routeName, 'signature'), str_contains($routeName, 'account') => 'amber',
            default => 'indigo',
        };
    }

    $validThemes = ['indigo', 'blue', 'teal', 'purple', 'emerald', 'cyan', 'rose', 'sky', 'amber', 'slate'];
    if (! in_array($resolvedTheme, $validThemes, true)) {
        $resolvedTheme = 'indigo';
    }

    $liveBadgeColor = $statusColor ?: match ($resolvedTheme) {
        'emerald', 'teal' => 'emerald',
        'rose' => 'rose',
        'amber' => 'amber',
        'purple' => 'purple',
        'cyan', 'sky', 'blue' => 'cyan',
        default => 'indigo',
    };
@endphp

@once
    <style>
        /* ==================================================================
           Executive Hero Card — Adaptive Dual-Theme (Light Default + Dark)
           10 Module Color Themes with 5 Quad-Ancestor Dark Mode Selectors
           ================================================================== */
        .exec-hero-card {
            --eh-light-mid: #f5f7ff;
            --eh-light-end: #eef2ff;
            --eh-light-border: #c7d2fe;
            --eh-dark-mid: #1e1b4b;
            --eh-accent: #4f46e5;
            --eh-accent-strong: #3730a3;
            --eh-pill-bg: rgba(79, 70, 229, 0.11);
            --eh-pill-border: rgba(79, 70, 229, 0.28);
            --eh-light-glow-1: rgba(99, 102, 241, 0.16);
            --eh-light-glow-2: rgba(56, 189, 248, 0.08);
            --eh-dark-glow-1: rgba(99, 102, 241, 0.30);
            --eh-dark-glow-2: rgba(129, 140, 248, 0.14);
            --eh-icon-grad: linear-gradient(135deg, #6366f1 0%, #4338ca 100%);
            background: linear-gradient(135deg, #ffffff 0%, var(--eh-light-mid) 48%, var(--eh-light-end) 100%);
            border: 1px solid var(--eh-light-border);
            border-top: 3px solid var(--eh-accent);
            border-radius: 16px;
            padding: 18px 22px;
            position: relative;
            overflow: visible !important;
            box-shadow: 0 10px 26px -12px rgba(15, 23, 42, 0.10), 0 2px 6px rgba(15, 23, 42, 0.04);
            z-index: 25 !important;
            color: #0f172a;
            transition: background 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease;
        }
        .exec-hero-card.theme-indigo  { --eh-light-mid: #f5f7ff; --eh-light-end: #eef2ff; --eh-light-border: #c7d2fe; --eh-dark-mid: #1e1b4b; --eh-accent: #4f46e5; --eh-accent-strong: #3730a3; --eh-pill-bg: rgba(79, 70, 229, 0.11); --eh-pill-border: rgba(79, 70, 229, 0.28); --eh-light-glow-1: rgba(99, 102, 241, 0.16); --eh-light-glow-2: rgba(129, 140, 248, 0.08); --eh-dark-glow-1: rgba(99, 102, 241, 0.30); --eh-dark-glow-2: rgba(129, 140, 248, 0.14); --eh-icon-grad: linear-gradient(135deg, #6366f1 0%, #4338ca 100%); }
        .exec-hero-card.theme-blue    { --eh-light-mid: #f0f7ff; --eh-light-end: #dbeafe; --eh-light-border: #bfdbfe; --eh-dark-mid: #172554; --eh-accent: #2563eb; --eh-accent-strong: #1d4ed8; --eh-pill-bg: rgba(37, 99, 235, 0.11); --eh-pill-border: rgba(37, 99, 235, 0.28); --eh-light-glow-1: rgba(59, 130, 246, 0.16); --eh-light-glow-2: rgba(56, 189, 248, 0.08); --eh-dark-glow-1: rgba(59, 130, 246, 0.30); --eh-dark-glow-2: rgba(56, 189, 248, 0.15); --eh-icon-grad: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%); }
        .exec-hero-card.theme-teal    { --eh-light-mid: #f0fdfa; --eh-light-end: #ccfbf1; --eh-light-border: #99f6e4; --eh-dark-mid: #115e59; --eh-accent: #0d9488; --eh-accent-strong: #0f766e; --eh-pill-bg: rgba(13, 148, 136, 0.11); --eh-pill-border: rgba(13, 148, 136, 0.28); --eh-light-glow-1: rgba(20, 184, 166, 0.16); --eh-light-glow-2: rgba(16, 185, 129, 0.08); --eh-dark-glow-1: rgba(20, 184, 166, 0.30); --eh-dark-glow-2: rgba(16, 185, 129, 0.15); --eh-icon-grad: linear-gradient(135deg, #14b8a6 0%, #0f766e 100%); }
        .exec-hero-card.theme-purple  { --eh-light-mid: #faf5ff; --eh-light-end: #f3e8ff; --eh-light-border: #e9d5ff; --eh-dark-mid: #3b0764; --eh-accent: #9333ea; --eh-accent-strong: #7e22ce; --eh-pill-bg: rgba(147, 51, 234, 0.11); --eh-pill-border: rgba(147, 51, 234, 0.28); --eh-light-glow-1: rgba(168, 85, 247, 0.16); --eh-light-glow-2: rgba(217, 70, 239, 0.08); --eh-dark-glow-1: rgba(168, 85, 247, 0.30); --eh-dark-glow-2: rgba(217, 70, 239, 0.14); --eh-icon-grad: linear-gradient(135deg, #a855f7 0%, #7e22ce 100%); }
        .exec-hero-card.theme-emerald { --eh-light-mid: #ecfdf5; --eh-light-end: #d1fae5; --eh-light-border: #a7f3d0; --eh-dark-mid: #064e3b; --eh-accent: #059669; --eh-accent-strong: #047857; --eh-pill-bg: rgba(5, 150, 105, 0.11); --eh-pill-border: rgba(5, 150, 105, 0.28); --eh-light-glow-1: rgba(16, 185, 129, 0.16); --eh-light-glow-2: rgba(99, 102, 241, 0.07); --eh-dark-glow-1: rgba(16, 185, 129, 0.28); --eh-dark-glow-2: rgba(99, 102, 241, 0.14); --eh-icon-grad: linear-gradient(135deg, #10b981 0%, #047857 100%); }
        .exec-hero-card.theme-cyan    { --eh-light-mid: #ecfeff; --eh-light-end: #cffafe; --eh-light-border: #a5f3fc; --eh-dark-mid: #164e63; --eh-accent: #0891b2; --eh-accent-strong: #0e7490; --eh-pill-bg: rgba(8, 145, 178, 0.11); --eh-pill-border: rgba(8, 145, 178, 0.28); --eh-light-glow-1: rgba(6, 182, 212, 0.16); --eh-light-glow-2: rgba(59, 130, 246, 0.08); --eh-dark-glow-1: rgba(6, 182, 212, 0.30); --eh-dark-glow-2: rgba(59, 130, 246, 0.14); --eh-icon-grad: linear-gradient(135deg, #06b6d4 0%, #0e7490 100%); }
        .exec-hero-card.theme-rose    { --eh-light-mid: #fff1f2; --eh-light-end: #ffe4e6; --eh-light-border: #fecdd3; --eh-dark-mid: #4c0519; --eh-accent: #e11d48; --eh-accent-strong: #be123c; --eh-pill-bg: rgba(225, 29, 72, 0.11); --eh-pill-border: rgba(225, 29, 72, 0.28); --eh-light-glow-1: rgba(244, 63, 94, 0.15); --eh-light-glow-2: rgba(251, 146, 60, 0.08); --eh-dark-glow-1: rgba(244, 63, 94, 0.30); --eh-dark-glow-2: rgba(251, 146, 60, 0.14); --eh-icon-grad: linear-gradient(135deg, #f43f5e 0%, #be123c 100%); }
        .exec-hero-card.theme-sky     { --eh-light-mid: #f0f9ff; --eh-light-end: #e0f2fe; --eh-light-border: #bae6fd; --eh-dark-mid: #0c4a6e; --eh-accent: #0284c7; --eh-accent-strong: #0369a1; --eh-pill-bg: rgba(2, 132, 199, 0.11); --eh-pill-border: rgba(2, 132, 199, 0.28); --eh-light-glow-1: rgba(14, 165, 233, 0.16); --eh-light-glow-2: rgba(56, 189, 248, 0.08); --eh-dark-glow-1: rgba(56, 189, 248, 0.30); --eh-dark-glow-2: rgba(14, 165, 233, 0.15); --eh-icon-grad: linear-gradient(135deg, #0ea5e9 0%, #0369a1 100%); }
        .exec-hero-card.theme-amber   { --eh-light-mid: #fffbeb; --eh-light-end: #fef3c7; --eh-light-border: #fde68a; --eh-dark-mid: #451a03; --eh-accent: #d97706; --eh-accent-strong: #b45309; --eh-pill-bg: rgba(217, 119, 6, 0.12); --eh-pill-border: rgba(217, 119, 6, 0.30); --eh-light-glow-1: rgba(245, 158, 11, 0.17); --eh-light-glow-2: rgba(251, 191, 36, 0.09); --eh-dark-glow-1: rgba(245, 158, 11, 0.28); --eh-dark-glow-2: rgba(251, 191, 36, 0.14); --eh-icon-grad: linear-gradient(135deg, #f59e0b 0%, #b45309 100%); }
        .exec-hero-card.theme-slate   { --eh-light-mid: #f8fafc; --eh-light-end: #f1f5f9; --eh-light-border: #cbd5e1; --eh-dark-mid: #1e293b; --eh-accent: #475569; --eh-accent-strong: #334155; --eh-pill-bg: rgba(71, 85, 105, 0.10); --eh-pill-border: rgba(71, 85, 105, 0.26); --eh-light-glow-1: rgba(100, 116, 139, 0.13); --eh-light-glow-2: rgba(99, 102, 241, 0.06); --eh-dark-glow-1: rgba(148, 163, 184, 0.22); --eh-dark-glow-2: rgba(99, 102, 241, 0.12); --eh-icon-grad: linear-gradient(135deg, #475569 0%, #334155 100%); }

        .exec-hero-glow {
            position: absolute;
            inset: 0;
            border-radius: 15px;
            overflow: hidden;
            pointer-events: none;
            z-index: 0;
        }
        .exec-hero-glow::before {
            content: '';
            position: absolute;
            top: -55%;
            right: -12%;
            width: 310px;
            height: 310px;
            border-radius: 50%;
            background: radial-gradient(circle, var(--eh-light-glow-1) 0%, var(--eh-light-glow-2) 50%, transparent 72%);
            filter: blur(34px);
        }
        .exec-hero-inner {
            position: relative;
            z-index: 2;
        }
        .exec-hero-icon-box {
            width: 48px;
            height: 48px;
            border-radius: 13px;
            background: var(--eh-icon-grad);
            border: 1px solid rgba(255, 255, 255, 0.35);
            box-shadow: 0 8px 18px -5px rgba(15, 23, 42, 0.22);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            font-size: 21px;
            flex-shrink: 0;
        }
        .exec-hero-title {
            color: #0f172a !important;
            font-weight: 700;
            font-size: clamp(1.2rem, 2.2vw, 1.55rem);
            line-height: 1.25;
            letter-spacing: -0.015em;
            margin: 0;
        }
        .exec-hero-desc {
            color: #475569 !important;
            font-size: 12.5px;
            line-height: 1.48;
            margin: 4px 0 0;
            max-width: 720px;
        }
        .badge.exec-hero-pill {
            --bs-badge-color: var(--eh-accent-strong);
            background: var(--eh-pill-bg) !important;
            color: var(--eh-accent-strong) !important;
            border: 1px solid var(--eh-pill-border) !important;
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: 0.04em;
            padding: 4px 10px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            line-height: 1.1;
        }
        .exec-hero-pill-dot {
            width: 6px;
            height: 6px;
            border-radius: 999px;
            background-color: var(--eh-accent);
            box-shadow: 0 0 0 3px var(--eh-pill-bg);
        }

        /* Tooltip Hint inside Light Mode Hero Card */
        .exec-hero-card .app-tooltip-hint,
        .exec-hero-card .app-tooltip-hint.is-on-dark {
            background: rgba(15, 23, 42, 0.06) !important;
            border-color: rgba(15, 23, 42, 0.16) !important;
            color: #475569 !important;
        }
        .exec-hero-card .app-tooltip-hint:hover,
        .exec-hero-card .app-tooltip-hint:focus-visible,
        .exec-hero-card .app-tooltip-hint.is-on-dark:hover,
        .exec-hero-card .app-tooltip-hint.is-on-dark:focus-visible {
            background: var(--eh-accent) !important;
            border-color: var(--eh-accent) !important;
            color: #ffffff !important;
        }

        /* Adaptive Action Buttons inside Light Mode Hero Card */
        .exec-hero-card .exec-action-btn-ghost,
        .exec-hero-card .btn-outline-primary,
        .exec-hero-card .btn-outline-secondary,
        .exec-hero-card .btn-outline-info,
        .exec-hero-card .btn-outline-light,
        .exec-hero-card .exec-more-btn {
            background: rgba(255, 255, 255, 0.90) !important;
            border: 1px solid var(--eh-light-border) !important;
            color: #1e293b !important;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
            backdrop-filter: blur(6px);
        }
        .exec-hero-card .exec-action-btn-ghost:hover,
        .exec-hero-card .btn-outline-primary:hover,
        .exec-hero-card .btn-outline-secondary:hover,
        .exec-hero-card .btn-outline-info:hover,
        .exec-hero-card .btn-outline-light:hover,
        .exec-hero-card .exec-more-btn:hover {
            background: #ffffff !important;
            border-color: var(--eh-accent) !important;
            color: var(--eh-accent-strong) !important;
            transform: translateY(-1px);
        }
        .exec-hero-card .btn-primary {
            background: var(--eh-icon-grad) !important;
            border: 1px solid transparent !important;
            color: #ffffff !important;
            box-shadow: 0 6px 16px -4px rgba(15, 23, 42, 0.22) !important;
        }
        .exec-hero-card .btn-primary:hover {
            filter: brightness(1.06);
            transform: translateY(-1px);
        }
        .exec-hero-card .btn-group.rounded-pill {
            background: rgba(255, 255, 255, 0.88) !important;
            border: 1px solid var(--eh-light-border) !important;
        }
        .exec-hero-card .btn-group.rounded-pill .btn:not(.btn-primary) {
            color: #475569 !important;
        }
        .exec-hero-card .exec-more-dropdown {
            z-index: 1030 !important;
            margin-top: 8px !important;
        }

        /* ==================================================================
           5 Quad-Ancestor Dark Mode Adaptation
           ================================================================== */
        .dark-mode .exec-hero-card,
        [data-theme="dark"] .exec-hero-card,
        [data-bs-theme="dark"] .exec-hero-card,
        html.dark-mode .exec-hero-card,
        body.dark-mode .exec-hero-card {
            background: linear-gradient(135deg, #0f172a 0%, var(--eh-dark-mid) 52%, #0f172a 100%) !important;
            border: 1px solid rgba(255, 255, 255, 0.11) !important;
            border-top: 3px solid var(--eh-accent) !important;
            box-shadow: 0 12px 28px -10px rgba(0, 0, 0, 0.55) !important;
            color: #ffffff !important;
        }
        .dark-mode .exec-hero-card .exec-hero-glow::before,
        [data-theme="dark"] .exec-hero-card .exec-hero-glow::before,
        [data-bs-theme="dark"] .exec-hero-card .exec-hero-glow::before,
        html.dark-mode .exec-hero-card .exec-hero-glow::before,
        body.dark-mode .exec-hero-card .exec-hero-glow::before {
            background: radial-gradient(circle, var(--eh-dark-glow-1) 0%, var(--eh-dark-glow-2) 50%, transparent 72%) !important;
        }
        .dark-mode .exec-hero-card .exec-hero-icon-box,
        [data-theme="dark"] .exec-hero-card .exec-hero-icon-box,
        [data-bs-theme="dark"] .exec-hero-card .exec-hero-icon-box,
        html.dark-mode .exec-hero-card .exec-hero-icon-box,
        body.dark-mode .exec-hero-card .exec-hero-icon-box {
            border-color: rgba(255, 255, 255, 0.22) !important;
            box-shadow: 0 8px 18px -4px rgba(0, 0, 0, 0.42) !important;
        }
        .dark-mode .exec-hero-card .exec-hero-title,
        [data-theme="dark"] .exec-hero-card .exec-hero-title,
        [data-bs-theme="dark"] .exec-hero-card .exec-hero-title,
        html.dark-mode .exec-hero-card .exec-hero-title,
        body.dark-mode .exec-hero-card .exec-hero-title {
            color: #ffffff !important;
        }
        .dark-mode .exec-hero-card .exec-hero-desc,
        [data-theme="dark"] .exec-hero-card .exec-hero-desc,
        [data-bs-theme="dark"] .exec-hero-card .exec-hero-desc,
        html.dark-mode .exec-hero-card .exec-hero-desc,
        body.dark-mode .exec-hero-card .exec-hero-desc {
            color: rgba(226, 232, 240, 0.82) !important;
        }
        .dark-mode .exec-hero-card .badge.exec-hero-pill,
        [data-theme="dark"] .exec-hero-card .badge.exec-hero-pill,
        [data-bs-theme="dark"] .exec-hero-card .badge.exec-hero-pill,
        html.dark-mode .exec-hero-card .badge.exec-hero-pill,
        body.dark-mode .exec-hero-card .badge.exec-hero-pill {
            --bs-badge-color: #f8fafc;
            background: rgba(255, 255, 255, 0.13) !important;
            color: #f8fafc !important;
            border-color: rgba(255, 255, 255, 0.22) !important;
            backdrop-filter: blur(6px);
        }
        .dark-mode .exec-hero-card .exec-hero-pill-dot,
        [data-theme="dark"] .exec-hero-card .exec-hero-pill-dot,
        [data-bs-theme="dark"] .exec-hero-card .exec-hero-pill-dot,
        html.dark-mode .exec-hero-card .exec-hero-pill-dot,
        body.dark-mode .exec-hero-card .exec-hero-pill-dot {
            box-shadow: 0 0 0 3px rgba(255, 255, 255, 0.16);
        }
        .dark-mode .exec-hero-card .app-tooltip-hint,
        [data-theme="dark"] .exec-hero-card .app-tooltip-hint,
        [data-bs-theme="dark"] .exec-hero-card .app-tooltip-hint,
        html.dark-mode .exec-hero-card .app-tooltip-hint,
        body.dark-mode .exec-hero-card .app-tooltip-hint {
            background: rgba(255, 255, 255, 0.14) !important;
            border-color: rgba(255, 255, 255, 0.28) !important;
            color: #e2e8f0 !important;
        }
        .dark-mode .exec-hero-card .exec-action-btn-ghost,
        [data-theme="dark"] .exec-hero-card .exec-action-btn-ghost,
        [data-bs-theme="dark"] .exec-hero-card .exec-action-btn-ghost,
        html.dark-mode .exec-hero-card .exec-action-btn-ghost,
        body.dark-mode .exec-hero-card .exec-action-btn-ghost,
        .dark-mode .exec-hero-card .btn-outline-primary,
        [data-theme="dark"] .exec-hero-card .btn-outline-primary,
        [data-bs-theme="dark"] .exec-hero-card .btn-outline-primary,
        html.dark-mode .exec-hero-card .btn-outline-primary,
        body.dark-mode .exec-hero-card .btn-outline-primary,
        .dark-mode .exec-hero-card .btn-outline-secondary,
        [data-theme="dark"] .exec-hero-card .btn-outline-secondary,
        [data-bs-theme="dark"] .exec-hero-card .btn-outline-secondary,
        html.dark-mode .exec-hero-card .btn-outline-secondary,
        body.dark-mode .exec-hero-card .btn-outline-secondary,
        .dark-mode .exec-hero-card .btn-outline-info,
        [data-theme="dark"] .exec-hero-card .btn-outline-info,
        [data-bs-theme="dark"] .exec-hero-card .btn-outline-info,
        html.dark-mode .exec-hero-card .btn-outline-info,
        body.dark-mode .exec-hero-card .btn-outline-info,
        .dark-mode .exec-hero-card .btn-outline-light,
        [data-theme="dark"] .exec-hero-card .btn-outline-light,
        [data-bs-theme="dark"] .exec-hero-card .btn-outline-light,
        html.dark-mode .exec-hero-card .btn-outline-light,
        body.dark-mode .exec-hero-card .btn-outline-light,
        .dark-mode .exec-hero-card .exec-more-btn,
        [data-theme="dark"] .exec-hero-card .exec-more-btn,
        [data-bs-theme="dark"] .exec-hero-card .exec-more-btn,
        html.dark-mode .exec-hero-card .exec-more-btn,
        body.dark-mode .exec-hero-card .exec-more-btn {
            background: rgba(255, 255, 255, 0.10) !important;
            border: 1px solid rgba(255, 255, 255, 0.22) !important;
            color: #ffffff !important;
            box-shadow: none !important;
        }
        .dark-mode .exec-hero-card .exec-action-btn-ghost:hover,
        [data-theme="dark"] .exec-hero-card .exec-action-btn-ghost:hover,
        [data-bs-theme="dark"] .exec-hero-card .exec-action-btn-ghost:hover,
        html.dark-mode .exec-hero-card .exec-action-btn-ghost:hover,
        body.dark-mode .exec-hero-card .exec-action-btn-ghost:hover,
        .dark-mode .exec-hero-card .btn-outline-primary:hover,
        [data-theme="dark"] .exec-hero-card .btn-outline-primary:hover,
        [data-bs-theme="dark"] .exec-hero-card .btn-outline-primary:hover,
        html.dark-mode .exec-hero-card .btn-outline-primary:hover,
        body.dark-mode .exec-hero-card .btn-outline-primary:hover,
        .dark-mode .exec-hero-card .btn-outline-secondary:hover,
        [data-theme="dark"] .exec-hero-card .btn-outline-secondary:hover,
        [data-bs-theme="dark"] .exec-hero-card .btn-outline-secondary:hover,
        html.dark-mode .exec-hero-card .btn-outline-secondary:hover,
        body.dark-mode .exec-hero-card .btn-outline-secondary:hover,
        .dark-mode .exec-hero-card .btn-outline-info:hover,
        [data-theme="dark"] .exec-hero-card .btn-outline-info:hover,
        [data-bs-theme="dark"] .exec-hero-card .btn-outline-info:hover,
        html.dark-mode .exec-hero-card .btn-outline-info:hover,
        body.dark-mode .exec-hero-card .btn-outline-info:hover,
        .dark-mode .exec-hero-card .btn-outline-light:hover,
        [data-theme="dark"] .exec-hero-card .btn-outline-light:hover,
        [data-bs-theme="dark"] .exec-hero-card .btn-outline-light:hover,
        html.dark-mode .exec-hero-card .btn-outline-light:hover,
        body.dark-mode .exec-hero-card .btn-outline-light:hover,
        .dark-mode .exec-hero-card .exec-more-btn:hover,
        [data-theme="dark"] .exec-hero-card .exec-more-btn:hover,
        [data-bs-theme="dark"] .exec-hero-card .exec-more-btn:hover,
        html.dark-mode .exec-hero-card .exec-more-btn:hover,
        body.dark-mode .exec-hero-card .exec-more-btn:hover {
            background: rgba(255, 255, 255, 0.20) !important;
            border-color: rgba(255, 255, 255, 0.38) !important;
            color: #ffffff !important;
        }
        .dark-mode .exec-hero-card .exec-action-btn-ghost .icon,
        [data-theme="dark"] .exec-hero-card .exec-action-btn-ghost .icon,
        [data-bs-theme="dark"] .exec-hero-card .exec-action-btn-ghost .icon,
        html.dark-mode .exec-hero-card .exec-action-btn-ghost .icon,
        body.dark-mode .exec-hero-card .exec-action-btn-ghost .icon,
        .dark-mode .exec-hero-card .btn-outline-primary .icon,
        [data-theme="dark"] .exec-hero-card .btn-outline-primary .icon,
        [data-bs-theme="dark"] .exec-hero-card .btn-outline-primary .icon,
        html.dark-mode .exec-hero-card .btn-outline-primary .icon,
        body.dark-mode .exec-hero-card .btn-outline-primary .icon,
        .dark-mode .exec-hero-card .btn-outline-secondary .icon,
        [data-theme="dark"] .exec-hero-card .btn-outline-secondary .icon,
        [data-bs-theme="dark"] .exec-hero-card .btn-outline-secondary .icon,
        html.dark-mode .exec-hero-card .btn-outline-secondary .icon,
        body.dark-mode .exec-hero-card .btn-outline-secondary .icon,
        .dark-mode .exec-hero-card .btn-outline-info .icon,
        [data-theme="dark"] .exec-hero-card .btn-outline-info .icon,
        [data-bs-theme="dark"] .exec-hero-card .btn-outline-info .icon,
        html.dark-mode .exec-hero-card .btn-outline-info .icon,
        body.dark-mode .exec-hero-card .btn-outline-info .icon {
            color: #ffffff !important;
        }
        .dark-mode .exec-hero-card .btn-group.rounded-pill,
        [data-theme="dark"] .exec-hero-card .btn-group.rounded-pill,
        [data-bs-theme="dark"] .exec-hero-card .btn-group.rounded-pill,
        html.dark-mode .exec-hero-card .btn-group.rounded-pill,
        body.dark-mode .exec-hero-card .btn-group.rounded-pill {
            background: rgba(255, 255, 255, 0.12) !important;
            border-color: rgba(255, 255, 255, 0.22) !important;
        }
        .dark-mode .exec-hero-card .btn-group.rounded-pill .btn:not(.btn-primary),
        [data-theme="dark"] .exec-hero-card .btn-group.rounded-pill .btn:not(.btn-primary),
        [data-bs-theme="dark"] .exec-hero-card .btn-group.rounded-pill .btn:not(.btn-primary),
        html.dark-mode .exec-hero-card .btn-group.rounded-pill .btn:not(.btn-primary),
        body.dark-mode .exec-hero-card .btn-group.rounded-pill .btn:not(.btn-primary) {
            color: rgba(226, 232, 240, 0.90) !important;
        }

        @media (max-width: 575.98px) {
            .exec-hero-card {
                padding: 14px 15px;
                border-radius: 14px;
            }
            .exec-hero-icon-box {
                width: 42px;
                height: 42px;
                font-size: 18px;
            }
        }
    </style>
@endonce

<div class="nk-block-head nk-block-head-sm mb-3 exec-header-wrap exec-hero-card theme-{{ $resolvedTheme }}">
    <div class="exec-hero-glow" aria-hidden="true"></div>

    <div class="nk-block-between g-3 flex-wrap align-items-center exec-hero-inner">
        {{-- Sisi Kiri: Ikon Modul, Eyebrow Status/Badge, Judul & Deskripsi --}}
        <div class="nk-block-head-content" style="min-width: 0; flex: 1 1 300px;">
            <div class="d-flex align-items-start align-items-sm-center gap-3">
                <div class="exec-hero-icon-box" @if ($iconGrad) style="background: {{ $iconGrad }};" @endif>
                    <em class="icon ni {{ $icon }}"></em>
                </div>

                <div class="min-w-0 flex-grow-1">
                    @if ($statusLabel || $badge || isset($badges))
                        <div class="d-flex align-items-center gap-2 mb-1.5 flex-wrap">
                            @if ($statusLabel)
                                <x-custom.badge.live-status :color="$liveBadgeColor" :label="$statusLabel" />
                            @endif

                            @if ($badge)
                                <span class="badge exec-hero-pill" @if ($badgeStyle) style="{{ $badgeStyle }}" @endif>
                                    <span class="exec-hero-pill-dot" aria-hidden="true"></span>
                                    <span>{{ $badge }}</span>
                                </span>
                            @endif

                            @if (isset($badges))
                                {{ $badges }}
                            @endif
                        </div>
                    @endif

                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <h2 class="nk-block-title page-title exec-hero-title">
                            {{ $title }}
                        </h2>
                        @if ($tooltip)
                            <x-custom.tooltip-hint :text="$tooltip" />
                        @endif
                    </div>

                    @if ($description)
                        <p class="exec-hero-desc">
                            {{ $description }}
                        </p>
                    @endif
                </div>
            </div>
        </div>

        {{-- Sisi Kanan: Action Tools (Slot) --}}
        @if (isset($actions) || isset($moreActions))
            <div class="nk-block-head-content ms-auto">
                <div class="exec-header-actions">
                    @if (isset($actions))
                        {{ $actions }}
                    @endif

                    @if (isset($moreActions))
                        <div class="dropdown d-inline-block position-relative">
                            <button type="button"
                                class="btn exec-more-btn"
                                data-bs-toggle="dropdown"
                                data-bs-display="static"
                                data-bs-auto-close="true"
                                data-tooltip="{{ $moreLabel }}"
                                data-bs-placement="bottom"
                                aria-expanded="false"
                                aria-label="{{ $moreLabel }}">
                                <em class="icon ni ni-more-v"></em>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end exec-more-dropdown">
                                {{ $moreActions }}
                            </ul>
                        </div>
                    @endif
                </div>
            </div>
        @endif
    </div>
</div>
