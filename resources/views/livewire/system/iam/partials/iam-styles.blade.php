<style @nonce>
    /* IAM Hero Banner — Adaptive Dual-Theme Emerald (Light Default + 5 Quad Dark Mode) */
    .sec-hero-banner {
        background: linear-gradient(135deg, #ffffff 0%, #ecfdf5 48%, #d1fae5 100%) !important;
        border: 1px solid #a7f3d0 !important;
        border-top: 3px solid #059669 !important;
        border-radius: 16px;
        position: relative;
        overflow: visible;
        box-shadow: 0 10px 26px -12px rgba(5, 150, 105, 0.14), 0 2px 6px rgba(15, 23, 42, 0.04) !important;
        color: #0f172a !important;
        z-index: 10;
        max-width: 100%;
        transition: background 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease;
    }
    .sec-hero-banner .badge {
        max-width: 100%;
        white-space: normal;
        text-align: left;
    }
    .sec-hero-glow {
        position: absolute;
        inset: 0;
        border-radius: 16px;
        overflow: hidden;
        pointer-events: none;
        z-index: 1;
    }
    .sec-hero-glow::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -20%;
        width: 320px;
        height: 320px;
        background: radial-gradient(circle, rgba(16, 185, 129, 0.15) 0%, rgba(99, 102, 241, 0.07) 50%, transparent 70%);
        border-radius: 50%;
        filter: blur(36px);
    }
    .sec-hero-banner :where(h1, h2, h3, .text-white:not(.btn-primary):not(.btn-success):not(.btn-danger):not(.btn-dark):not(.sec-icon-circle):not(.badge.bg-success):not(.badge.bg-danger):not(.badge.bg-primary)) {
        color: #0f172a !important;
    }
    .sec-hero-banner .text-white-50 {
        color: #475569 !important;
    }
    .sec-hero-banner .badge.bg-dark,
    .sec-hero-banner code.bg-dark {
        --bs-badge-color: #065f46;
        background: rgba(16, 185, 129, 0.12) !important;
        color: #065f46 !important;
        border: 1px solid rgba(16, 185, 129, 0.28) !important;
    }
    .sec-hero-banner .btn-outline-light {
        background: rgba(255, 255, 255, 0.92) !important;
        border: 1px solid #a7f3d0 !important;
        color: #0f172a !important;
    }
    .sec-hero-banner .btn-outline-light:hover {
        background: #ffffff !important;
        border-color: #059669 !important;
        color: #047857 !important;
    }
    .sec-hero-banner .btn-white {
        background: #ffffff !important;
        border: 1px solid #a7f3d0 !important;
        color: #0f172a !important;
    }
    .sec-hero-banner .btn-white:hover {
        border-color: #059669 !important;
        color: #047857 !important;
    }
    .sec-hero-banner .app-tooltip-hint,
    .sec-hero-banner .app-tooltip-hint.is-on-dark {
        background: rgba(15, 23, 42, 0.06) !important;
        border-color: rgba(15, 23, 42, 0.16) !important;
        color: #475569 !important;
    }
    .sec-hero-banner .app-tooltip-hint:hover,
    .sec-hero-banner .app-tooltip-hint:focus-visible,
    .sec-hero-banner .app-tooltip-hint.is-on-dark:hover,
    .sec-hero-banner .app-tooltip-hint.is-on-dark:focus-visible {
        background: #059669 !important;
        border-color: #059669 !important;
        color: #ffffff !important;
    }

    /* IAM Hero Banner — 5 Quad-Ancestor Dark Mode Adaptation */
    .dark-mode .sec-hero-banner,
    [data-theme="dark"] .sec-hero-banner,
    [data-bs-theme="dark"] .sec-hero-banner,
    html.dark-mode .sec-hero-banner,
    body.dark-mode .sec-hero-banner {
        background: linear-gradient(135deg, #0f172a 0%, #064e3b 52%, #0f172a 100%) !important;
        border: 1px solid rgba(255, 255, 255, 0.10) !important;
        border-top: 3px solid #10b981 !important;
        box-shadow: 0 12px 30px -10px rgba(0, 0, 0, 0.55) !important;
        color: #ffffff !important;
    }
    .dark-mode .sec-hero-banner .sec-hero-glow::before,
    [data-theme="dark"] .sec-hero-banner .sec-hero-glow::before,
    [data-bs-theme="dark"] .sec-hero-banner .sec-hero-glow::before,
    html.dark-mode .sec-hero-banner .sec-hero-glow::before,
    body.dark-mode .sec-hero-banner .sec-hero-glow::before {
        background: radial-gradient(circle, rgba(16, 185, 129, 0.28) 0%, rgba(99, 102, 241, 0.14) 50%, transparent 70%) !important;
    }
    .dark-mode .sec-hero-banner h1,
    [data-theme="dark"] .sec-hero-banner h1,
    [data-bs-theme="dark"] .sec-hero-banner h1,
    html.dark-mode .sec-hero-banner h1,
    body.dark-mode .sec-hero-banner h1,
    .dark-mode .sec-hero-banner h2,
    [data-theme="dark"] .sec-hero-banner h2,
    [data-bs-theme="dark"] .sec-hero-banner h2,
    html.dark-mode .sec-hero-banner h2,
    body.dark-mode .sec-hero-banner h2,
    .dark-mode .sec-hero-banner h3,
    [data-theme="dark"] .sec-hero-banner h3,
    [data-bs-theme="dark"] .sec-hero-banner h3,
    html.dark-mode .sec-hero-banner h3,
    body.dark-mode .sec-hero-banner h3,
    .dark-mode .sec-hero-banner .text-white,
    [data-theme="dark"] .sec-hero-banner .text-white,
    [data-bs-theme="dark"] .sec-hero-banner .text-white,
    html.dark-mode .sec-hero-banner .text-white,
    body.dark-mode .sec-hero-banner .text-white {
        color: #ffffff !important;
    }
    .dark-mode .sec-hero-banner .text-white-50,
    [data-theme="dark"] .sec-hero-banner .text-white-50,
    [data-bs-theme="dark"] .sec-hero-banner .text-white-50,
    html.dark-mode .sec-hero-banner .text-white-50,
    body.dark-mode .sec-hero-banner .text-white-50 {
        color: rgba(226, 232, 240, 0.80) !important;
    }
    .dark-mode .sec-hero-banner .badge.bg-dark,
    [data-theme="dark"] .sec-hero-banner .badge.bg-dark,
    [data-bs-theme="dark"] .sec-hero-banner .badge.bg-dark,
    html.dark-mode .sec-hero-banner .badge.bg-dark,
    body.dark-mode .sec-hero-banner .badge.bg-dark,
    .dark-mode .sec-hero-banner code.bg-dark,
    [data-theme="dark"] .sec-hero-banner code.bg-dark,
    [data-bs-theme="dark"] .sec-hero-banner code.bg-dark,
    html.dark-mode .sec-hero-banner code.bg-dark,
    body.dark-mode .sec-hero-banner code.bg-dark {
        --bs-badge-color: #e2e8f0;
        background: rgba(15, 23, 42, 0.55) !important;
        color: #e2e8f0 !important;
        border: 1px solid rgba(255, 255, 255, 0.16) !important;
    }
    .dark-mode .sec-hero-banner .btn-outline-light,
    [data-theme="dark"] .sec-hero-banner .btn-outline-light,
    [data-bs-theme="dark"] .sec-hero-banner .btn-outline-light,
    html.dark-mode .sec-hero-banner .btn-outline-light,
    body.dark-mode .sec-hero-banner .btn-outline-light,
    .dark-mode .sec-hero-banner .btn-white,
    [data-theme="dark"] .sec-hero-banner .btn-white,
    [data-bs-theme="dark"] .sec-hero-banner .btn-white,
    html.dark-mode .sec-hero-banner .btn-white,
    body.dark-mode .sec-hero-banner .btn-white {
        background: rgba(255, 255, 255, 0.10) !important;
        border: 1px solid rgba(255, 255, 255, 0.24) !important;
        color: #ffffff !important;
    }
    .dark-mode .sec-hero-banner .btn-outline-light:hover,
    [data-theme="dark"] .sec-hero-banner .btn-outline-light:hover,
    [data-bs-theme="dark"] .sec-hero-banner .btn-outline-light:hover,
    html.dark-mode .sec-hero-banner .btn-outline-light:hover,
    body.dark-mode .sec-hero-banner .btn-outline-light:hover,
    .dark-mode .sec-hero-banner .btn-white:hover,
    [data-theme="dark"] .sec-hero-banner .btn-white:hover,
    [data-bs-theme="dark"] .sec-hero-banner .btn-white:hover,
    html.dark-mode .sec-hero-banner .btn-white:hover,
    body.dark-mode .sec-hero-banner .btn-white:hover {
        background: rgba(255, 255, 255, 0.20) !important;
        border-color: rgba(255, 255, 255, 0.40) !important;
        color: #ffffff !important;
    }
    .dark-mode .sec-hero-banner .app-tooltip-hint,
    [data-theme="dark"] .sec-hero-banner .app-tooltip-hint,
    [data-bs-theme="dark"] .sec-hero-banner .app-tooltip-hint,
    html.dark-mode .sec-hero-banner .app-tooltip-hint,
    body.dark-mode .sec-hero-banner .app-tooltip-hint {
        background: rgba(255, 255, 255, 0.14) !important;
        border-color: rgba(255, 255, 255, 0.28) !important;
        color: #e2e8f0 !important;
    }
    .sec-hero-banner .dropdown-menu {
        z-index: 1060 !important;
        margin-top: 8px !important;
        box-shadow: 0 20px 35px -5px rgba(0, 0, 0, 0.2), 0 10px 15px -5px rgba(0, 0, 0, 0.08) !important;
    }

    .sec-stat-card {
        border-radius: 14px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
        overflow: hidden;
        box-shadow: 0 4px 15px -3px rgba(0, 0, 0, 0.03);
    }
    .sec-stat-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 12px 25px -5px rgba(0, 0, 0, 0.08);
    }
    .sec-stat-card::after {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
    }
    .sec-card-emerald::after { background: linear-gradient(90deg, #059669, #10b981); }
    .sec-card-indigo::after  { background: linear-gradient(90deg, #4f46e5, #6366f1); }
    .sec-card-rose::after    { background: linear-gradient(90deg, #e11d48, #ea580c); }
    .sec-card-amber::after   { background: linear-gradient(90deg, #d97706, #f59e0b); }
    .sec-card-purple::after  { background: linear-gradient(90deg, #7c3aed, #a855f7); }
    .sec-card-cyan::after    { background: linear-gradient(90deg, #0284c7, #06b6d4); }

    .sec-icon-circle {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        color: #ffffff;
        box-shadow: 0 6px 15px -3px rgba(0, 0, 0, 0.2);
        flex-shrink: 0;
    }

    .sec-section-card {
        border-radius: 16px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        margin-bottom: 24px;
        box-shadow: 0 4px 20px -4px rgba(0, 0, 0, 0.04);
        overflow: hidden;
        transition: border-color 0.2s ease;
    }
    .sec-section-card:hover {
        border-color: #cbd5e1;
    }

    .sec-card-header {
        padding: 16px 20px;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
    }
    .sec-header-emerald { background: linear-gradient(135deg, rgba(16, 185, 129, 0.06) 0%, rgba(5, 150, 105, 0.02) 100%); }
    .sec-header-indigo  { background: linear-gradient(135deg, rgba(99, 102, 241, 0.06) 0%, rgba(79, 70, 229, 0.02) 100%); }
    .sec-header-rose    { background: linear-gradient(135deg, rgba(244, 63, 94, 0.06) 0%, rgba(225, 29, 72, 0.02) 100%); }
    .sec-header-amber   { background: linear-gradient(135deg, rgba(245, 158, 11, 0.06) 0%, rgba(217, 119, 6, 0.02) 100%); }
    .sec-header-purple  { background: linear-gradient(135deg, rgba(168, 85, 247, 0.06) 0%, rgba(124, 58, 237, 0.02) 100%); }
    .sec-header-cyan    { background: linear-gradient(135deg, rgba(6, 182, 212, 0.06) 0%, rgba(2, 132, 199, 0.02) 100%); }

    /* Custom Modern Switch */
    .sec-switch-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 14px 16px;
        transition: all 0.2s ease;
        display: flex;
        align-items: center;
        justify-content: space-between;
        cursor: pointer;
        gap: 12px;
    }
    .sec-switch-box:hover {
        background: #f1f5f9;
        border-color: #cbd5e1;
    }
    .sec-switch-box.active {
        background: rgba(16, 185, 129, 0.05);
        border-color: rgba(16, 185, 129, 0.3);
    }

    .sec-toggle-switch {
        position: relative;
        display: inline-block;
        width: 50px;
        height: 28px;
        flex-shrink: 0;
        margin: 0;
    }
    .sec-toggle-switch input {
        opacity: 0;
        width: 0;
        height: 0;
    }
    .sec-slider {
        position: absolute;
        cursor: pointer;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background-color: #cbd5e1;
        transition: .25s cubic-bezier(0.4, 0, 0.2, 1);
        border-radius: 34px;
    }
    .sec-slider:before {
        position: absolute;
        content: "";
        height: 22px;
        width: 22px;
        left: 3px;
        bottom: 3px;
        background-color: white;
        transition: .25s cubic-bezier(0.4, 0, 0.2, 1);
        border-radius: 50%;
        box-shadow: 0 2px 5px rgba(0,0,0,0.2);
    }
    .sec-toggle-switch input:checked + .sec-slider {
        background: linear-gradient(135deg, #059669, #10b981);
    }
    .sec-toggle-switch input:checked + .sec-slider:before {
        transform: translateX(22px);
    }

    /* Preset Pill Buttons */
    .sec-pill-btn {
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        color: #475569;
        transition: all 0.15s ease;
        cursor: pointer;
        user-select: none;
        touch-action: manipulation;
    }
    .sec-pill-btn:hover, .sec-pill-btn:focus {
        background: #e2e8f0;
        color: #0f172a;
    }
    .sec-pill-btn.active {
        background: #0f172a;
        color: #ffffff;
        border-color: #0f172a;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.2);
    }

    /* ========================================================================= */
    /* Reusable Live Status Badge & Centered Dot Standards                       */
    /* ========================================================================= */
    @keyframes live-badge-ping {
        0% { transform: scale(1); opacity: 0.8; }
        70%, 100% { transform: scale(2.4); opacity: 0; }
    }
    .badge-live-status {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        vertical-align: middle !important;
        line-height: 1 !important;
        text-decoration: none !important;
    }
    .badge-live-status .badge-dot-wrap {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        line-height: 0 !important;
    }

    /* Quick Filter Tabs (Scrollable with Prev & Next controls) */
    .scrollable-tab-nav-wrapper {
        position: relative;
        display: flex;
        align-items: center;
        width: 100%;
        margin-bottom: 20px;
    }
    .sec-nav-pills, .tab-scroll-container {
        display: flex;
        gap: 8px;
        overflow-x: auto;
        scrollbar-width: none;
        -webkit-overflow-scrolling: touch;
        scroll-behavior: smooth;
        width: 100%;
        padding: 4px 2px;
        margin-bottom: 0;
    }
    .sec-nav-pills::-webkit-scrollbar, .tab-scroll-container::-webkit-scrollbar {
        display: none;
    }
    .tab-scroll-btn {
        position: absolute;
        top: 50%;
        transform: translateY(-50%);
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        color: #1e293b;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12), 0 2px 4px rgba(0, 0, 0, 0.06);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        z-index: 20;
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        flex-shrink: 0;
        font-size: 16px;
        outline: none;
    }
    .tab-scroll-btn:hover {
        background: #f8fafc;
        color: #0f172a;
        border-color: #94a3b8;
        transform: translateY(-50%) scale(1.08);
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.16);
    }
    .tab-scroll-btn.tab-scroll-prev {
        left: 2px;
    }
    .tab-scroll-btn.tab-scroll-next {
        right: 2px;
    }
    .dark-mode .tab-scroll-btn,
    body.dark-mode .tab-scroll-btn {
        background: #1e293b;
        border-color: #334155;
        color: #f1f5f9;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.4);
    }
    .dark-mode .tab-scroll-btn:hover,
    body.dark-mode .tab-scroll-btn:hover {
        background: #334155;
        color: #ffffff;
        border-color: #64748b;
    }
    .sec-tab-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 18px;
        border-radius: 10px;
        font-size: 13px;
        font-weight: 600;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        color: #475569;
        white-space: nowrap;
        transition: all 0.2s ease;
        cursor: pointer;
        flex-shrink: 0;
        text-decoration: none !important;
    }
    .sec-tab-btn:hover {
        background: #f8fafc;
        color: #0f172a;
    }
    .sec-tab-btn.active {
        background: linear-gradient(135deg, #1e293b, #0f172a);
        color: #ffffff !important;
        border-color: #0f172a;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.15);
    }

    /* Modern Input Styling */
    .sec-input {
        border-radius: 10px;
        border: 1px solid #cbd5e1;
        padding: 10px 14px;
        font-size: 14px;
        transition: all 0.2s ease;
        height: 44px;
    }
    .sec-input:focus {
        border-color: #6366f1;
        box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.15);
    }

    .sec-bottom-bar {
        background: #ffffff;
        border: 1px solid #e2e8f0;
    }
    .dark-mode .sec-bottom-bar,
    body.dark-mode .sec-bottom-bar {
        background: #141c26 !important;
        border-color: #253347 !important;
    }

    .sec-mobile-save-bar {
        position: fixed;
        bottom: 0;
        left: 0;
        right: 0;
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(12px);
        border-top: 1px solid #e2e8f0;
        padding: 12px 16px;
        z-index: 1030;
        box-shadow: 0 -8px 25px rgba(0, 0, 0, 0.08);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }
    .dark-mode .sec-mobile-save-bar,
    body.dark-mode .sec-mobile-save-bar {
        background: rgba(20, 28, 38, 0.95) !important;
        border-top-color: #253347 !important;
    }

    /* ═══════════════════════════════════════════════════════════════
       DARK MODE STANDARDIZATION (Quad-Ancestor Rule Compliance)
       Prevents jarring white cards, panels, inputs & tables
       ═══════════════════════════════════════════════════════════════ */
    .dark-mode .sec-stat-card,
    [data-theme="dark"] .sec-stat-card,
    [data-bs-theme="dark"] .sec-stat-card,
    html.dark-mode .sec-stat-card,
    body.dark-mode .sec-stat-card {
        background: #141c26 !important;
        border-color: #253347 !important;
        color: #cbd5e1 !important;
        box-shadow: 0 4px 15px -3px rgba(0, 0, 0, 0.35) !important;
    }
    .dark-mode .sec-stat-card:hover,
    body.dark-mode .sec-stat-card:hover {
        border-color: #3b82f6 !important;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.5) !important;
    }

    .dark-mode .sec-section-card,
    [data-theme="dark"] .sec-section-card,
    [data-bs-theme="dark"] .sec-section-card,
    html.dark-mode .sec-section-card,
    body.dark-mode .sec-section-card {
        background: #141c26 !important;
        border-color: #253347 !important;
        box-shadow: 0 4px 20px -4px rgba(0, 0, 0, 0.4) !important;
    }
    .dark-mode .sec-section-card:hover,
    body.dark-mode .sec-section-card:hover {
        border-color: #334a66 !important;
    }

    .dark-mode .sec-card-header,
    [data-theme="dark"] .sec-card-header,
    [data-bs-theme="dark"] .sec-card-header,
    html.dark-mode .sec-card-header,
    body.dark-mode .sec-card-header {
        border-bottom-color: #253347 !important;
        background: #192534 !important;
    }
    .dark-mode .sec-header-emerald, body.dark-mode .sec-header-emerald { background: linear-gradient(135deg, rgba(16, 185, 129, 0.15) 0%, #192534 100%) !important; }
    .dark-mode .sec-header-indigo,  body.dark-mode .sec-header-indigo  { background: linear-gradient(135deg, rgba(99, 102, 241, 0.15) 0%, #192534 100%) !important; }
    .dark-mode .sec-header-rose,    body.dark-mode .sec-header-rose    { background: linear-gradient(135deg, rgba(244, 63, 94, 0.15) 0%, #192534 100%) !important; }
    .dark-mode .sec-header-amber,   body.dark-mode .sec-header-amber   { background: linear-gradient(135deg, rgba(245, 158, 11, 0.15) 0%, #192534 100%) !important; }
    .dark-mode .sec-header-purple,  body.dark-mode .sec-header-purple  { background: linear-gradient(135deg, rgba(168, 85, 247, 0.15) 0%, #192534 100%) !important; }
    .dark-mode .sec-header-cyan,    body.dark-mode .sec-header-cyan    { background: linear-gradient(135deg, rgba(6, 182, 212, 0.15) 0%, #192534 100%) !important; }

    .dark-mode .sec-switch-box,
    [data-theme="dark"] .sec-switch-box,
    [data-bs-theme="dark"] .sec-switch-box,
    html.dark-mode .sec-switch-box,
    body.dark-mode .sec-switch-box {
        background: #192534 !important;
        border-color: #253347 !important;
        color: #cbd5e1 !important;
    }
    .dark-mode .sec-switch-box:hover,
    body.dark-mode .sec-switch-box:hover {
        background: #203247 !important;
        border-color: #334a66 !important;
    }
    .dark-mode .sec-switch-box.active,
    body.dark-mode .sec-switch-box.active {
        background: rgba(16, 185, 129, 0.12) !important;
        border-color: rgba(16, 185, 129, 0.4) !important;
    }

    .dark-mode .sec-tab-btn,
    [data-theme="dark"] .sec-tab-btn,
    [data-bs-theme="dark"] .sec-tab-btn,
    html.dark-mode .sec-tab-btn,
    body.dark-mode .sec-tab-btn {
        background: #192534 !important;
        border-color: #253347 !important;
        color: #94a3b8 !important;
    }
    .dark-mode .sec-tab-btn:hover,
    body.dark-mode .sec-tab-btn:hover {
        background: #203247 !important;
        color: #f1f5f9 !important;
    }
    .dark-mode .sec-tab-btn.active,
    body.dark-mode .sec-tab-btn.active {
        background: linear-gradient(135deg, #3b82f6, #1d4ed8) !important;
        color: #ffffff !important;
        border-color: #2563eb !important;
        box-shadow: 0 4px 14px rgba(37, 99, 235, 0.35) !important;
    }

    .dark-mode .sec-pill-btn,
    [data-theme="dark"] .sec-pill-btn,
    [data-bs-theme="dark"] .sec-pill-btn,
    html.dark-mode .sec-pill-btn,
    body.dark-mode .sec-pill-btn {
        background: #192534 !important;
        border-color: #253347 !important;
        color: #cbd5e1 !important;
    }
    .dark-mode .sec-pill-btn:hover,
    body.dark-mode .sec-pill-btn:hover {
        background: #203247 !important;
        color: #f1f5f9 !important;
    }

    .dark-mode .sec-input,
    [data-theme="dark"] .sec-input,
    [data-bs-theme="dark"] .sec-input,
    html.dark-mode .sec-input,
    body.dark-mode .sec-input {
        background: #192534 !important;
        border-color: #253347 !important;
        color: #f1f5f9 !important;
    }
    .dark-mode .sec-input:focus,
    body.dark-mode .sec-input:focus {
        border-color: #6366f1 !important;
        background: #141c26 !important;
    }

    /* Text Overrides inside Dark Cards */
    .dark-mode .sec-stat-card .text-dark,
    .dark-mode .sec-section-card .text-dark,
    .dark-mode .perm-card-compact .text-dark,
    body.dark-mode .sec-stat-card .text-dark,
    body.dark-mode .sec-section-card .text-dark,
    body.dark-mode .perm-card-compact .text-dark {
        color: #f1f5f9 !important;
    }

    .dark-mode .sec-stat-card .border-top,
    .dark-mode .sec-section-card .border-top,
    body.dark-mode .sec-stat-card .border-top,
    body.dark-mode .sec-section-card .border-top {
        border-top-color: #253347 !important;
    }

    /* Badges & Tables in Dark Mode */
    .dark-mode .badge.bg-white,
    body.dark-mode .badge.bg-white,
    .dark-mode .badge.bg-light,
    body.dark-mode .badge.bg-light {
        background: #192534 !important;
        color: #94a3b8 !important;
        border-color: #253347 !important;
    }

    .dark-mode .sec-bottom-bar,
    body.dark-mode .sec-bottom-bar,
    .dark-mode table.bg-white,
    body.dark-mode table.bg-white {
        background: #141c26 !important;
        color: #cbd5e1 !important;
        border-color: #253347 !important;
    }
    .dark-mode table.bg-white td,
    .dark-mode table.bg-white th,
    body.dark-mode table.bg-white td,
    body.dark-mode table.bg-white th {
        background: #141c26 !important;
        color: #cbd5e1 !important;
        border-color: #253347 !important;
    }

    /* Modals in Dark Mode */
    .dark-mode .modal-content,
    [data-theme="dark"] .modal-content,
    [data-bs-theme="dark"] .modal-content,
    html.dark-mode .modal-content,
    body.dark-mode .modal-content {
        background: #141c26 !important;
        border-color: #253347 !important;
        color: #cbd5e1 !important;
    }
    .dark-mode .modal-header,
    .dark-mode .modal-footer,
    body.dark-mode .modal-header,
    body.dark-mode .modal-footer {
        border-color: #253347 !important;
    }
    .dark-mode .modal-header .close,
    body.dark-mode .modal-header .close {
        color: #cbd5e1 !important;
    }
    .dark-mode .modal-body .form-control,
    body.dark-mode .modal-body .form-control {
        background: #192534 !important;
        border-color: #253347 !important;
        color: #f1f5f9 !important;
    }
</style>

