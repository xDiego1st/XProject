{{--
    Component: Admin Brand & Developer Info Modal
    Style: Modern Enterprise Brand Modal (Dual-Theme: Light & 5 Quad-Ancestor Dark Mode)
    Trigger: Client-side window event `open-admin-brand-modal` (0ms latency, Alpine CSP-safe)
--}}
@php
    $appName = \App\Models\WebSettings::get('app_name_short') ?: config('app.name', config('platform.name', 'ProjectStarter'));
    $appTagline = \App\Models\WebSettings::get('dashboard_subtitle') ?: config('platform.tagline', 'Enterprise Application Platform Foundation');
    $appLogoDefault = \App\Models\WebSettings::get('app_logo', 'assets/images/logo-default.svg');
    $appIcon = \App\Models\WebSettings::get('app_icon') ?: $appLogoDefault;
    $appCity = \App\Models\WebSettings::get('city');
    $appProvince = \App\Models\WebSettings::get('province');
    $institutionLine = trim(implode(' — ', array_filter([$appCity, $appProvince]))) ?: 'Enterprise Platform Architecture';
    $instagramUrl = \App\Models\WebSettings::get('instagram') ?: 'https://instagram.com/rasyidabdulhalim';
    $portalUrl = config('app.url', url('/'));
@endphp

@once
    <style>
        .nk-footer-brand-trigger {
            display: inline-flex; align-items: center; gap: 5px; padding: 2px 8px; margin-left: 2px;
            border: 1px solid transparent; border-radius: 6px; background: transparent; color: #3f51b5;
            font-weight: 600; font-size: inherit; line-height: 1.4; cursor: pointer;
            transition: background-color 0.2s ease, border-color 0.2s ease, color 0.2s ease, transform 0.15s ease;
            vertical-align: baseline;
        }
        .nk-footer-brand-trigger:hover { background-color: rgba(63, 81, 181, 0.08); border-color: rgba(63, 81, 181, 0.2); color: #2c3e9f; }
        .nk-footer-brand-trigger:active { transform: scale(0.98); }
        .nk-footer-brand-trigger-dot { width: 6px; height: 6px; border-radius: 9999px; background-color: #10b981; flex-shrink: 0; box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.2); }
        .nk-footer-brand-trigger-name { font-weight: 700; letter-spacing: 0.4px; padding: 2px 6px; }
        .nk-footer-tagline-trigger {
            display: inline-flex; align-items: center; gap: 5px; padding: 5px 15px; border-radius: 50px;
            background: transparent; color: #8094ae; font-size: 11px; font-weight: 600;
            border: 1px solid #e5e9f2; white-space: nowrap; cursor: pointer;
            transition: background-color 0.2s ease, border-color 0.2s ease, color 0.2s ease, transform 0.15s ease;
        }
        .nk-footer-tagline-trigger:hover { background-color: rgba(63, 81, 181, 0.06); border-color: rgba(63, 81, 181, 0.28); color: #3f51b5; }
        .nk-footer-tagline-text { color: #3f51b5; }

        .abm-wrapper { position: fixed; inset: 0; z-index: 1096; display: flex; align-items: center; justify-content: center; padding: 16px; overflow-y: auto; overscroll-behavior: contain; }
        .abm-backdrop { position: fixed; inset: 0; background: rgba(15, 23, 42, 0.65); backdrop-filter: blur(8px); -webkit-backdrop-filter: blur(8px); }
        .abm-card {
            position: relative; z-index: 1; width: 100%; max-width: 600px; margin: auto; border-radius: 24px; padding: 24px;
            background: linear-gradient(165deg, #ffffff 0%, #f8fbff 55%, #f1f6fd 100%);
            border: 1px solid rgba(203, 213, 225, 0.9);
            box-shadow: 0 25px 60px -15px rgba(15, 23, 42, 0.28), 0 0 0 1px rgba(255, 255, 255, 0.7) inset;
            display: flex; flex-direction: column; gap: 18px; overflow: hidden; color: #0f172a;
        }
        @media (min-width: 576px) { .abm-card { padding: 28px; gap: 20px; } }
        .abm-glow { position: absolute; border-radius: 9999px; pointer-events: none; filter: blur(56px); z-index: 0; }
        .abm-glow-tl { top: -56px; left: -56px; width: 210px; height: 210px; background: rgba(59, 130, 246, 0.14); }
        .abm-glow-br { bottom: -56px; right: -56px; width: 210px; height: 210px; background: rgba(16, 185, 129, 0.12); }
        .abm-glow-center { top: 50%; left: 50%; transform: translate(-50%, -50%); width: 260px; height: 260px; background: rgba(99, 102, 241, 0.06); }
        .abm-header, .abm-description-box, .abm-capabilities-grid, .abm-dev-card, .abm-social-section, .abm-footer { position: relative; z-index: 1; }
        .abm-header { display: flex; align-items: flex-start; justify-content: space-between; gap: 14px; }
        .abm-brand-group { display: flex; align-items: center; gap: 14px; min-width: 0; }
        .abm-logo-box {
            position: relative; width: 58px; height: 58px; border-radius: 16px;
            background: linear-gradient(135deg, #eff6ff 0%, #ffffff 60%, #ecfdf5 100%);
            border: 1px solid #cbd5e1; padding: 8px; box-shadow: 0 8px 20px -6px rgba(15, 23, 42, 0.14);
            display: flex; align-items: center; justify-content: center; flex-shrink: 0;
        }
        @media (min-width: 576px) { .abm-logo-box { width: 64px; height: 64px; } }
        .abm-logo-img { width: 100%; height: 100%; object-fit: contain; }
        .abm-live-indicator { position: absolute; top: -4px; right: -4px; display: flex; width: 12px; height: 12px; }
        .abm-live-ping { position: absolute; inset: 0; border-radius: 9999px; background-color: #34d399; opacity: 0.75; animation: abmPing 1.6s cubic-bezier(0, 0, 0.2, 1) infinite; }
        .abm-live-dot { position: relative; display: inline-flex; width: 12px; height: 12px; border-radius: 9999px; background-color: #10b981; border: 2px solid #ffffff; }
        @keyframes abmPing { 75%, 100% { transform: scale(2); opacity: 0; } }
        .abm-title-col { display: flex; flex-direction: column; min-width: 0; }
        .abm-title-row { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        .abm-title { margin: 0; font-size: 1.15rem; font-weight: 800; letter-spacing: -0.02em; line-height: 1.2; color: #0f172a; }
        @media (min-width: 576px) { .abm-title { font-size: 1.25rem; } }
        .badge.abm-version-badge {
            --bs-badge-color: #1d4ed8; display: inline-flex; align-items: center; justify-content: center;
            padding: 4px 10px; font-size: 10px; font-weight: 800; letter-spacing: 0.08em; text-transform: uppercase;
            border-radius: 9999px; background-color: rgba(37, 99, 235, 0.1) !important; color: #1d4ed8 !important;
            border: 1px solid rgba(37, 99, 235, 0.28) !important; line-height: 1;
        }
        .abm-subtitle { margin: 3px 0 0; font-size: 0.875rem; font-weight: 600; color: #2563eb; line-height: 1.35; }
        .abm-institution { margin: 2px 0 0; font-size: 0.75rem; color: #64748b; line-height: 1.35; }
        .abm-close-btn {
            display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px;
            border-radius: 12px; border: 1px solid transparent; background: transparent; color: #64748b;
            cursor: pointer; flex-shrink: 0; transition: all 0.2s ease;
        }
        .abm-close-btn:hover { background-color: #f1f5f9; border-color: #cbd5e1; color: #0f172a; }
        .abm-description-box {
            border-radius: 16px; padding: 14px 16px; background: rgba(248, 250, 252, 0.9);
            border: 1px solid rgba(203, 213, 225, 0.85); font-size: 0.835rem; line-height: 1.6; color: #334155;
        }
        .abm-capabilities-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
        @media (min-width: 576px) { .abm-capabilities-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
        .abm-cap-item {
            border-radius: 14px; padding: 12px 10px; background: rgba(248, 250, 252, 0.88);
            border: 1px solid rgba(226, 232, 240, 0.95); display: flex; flex-direction: column;
            align-items: center; text-align: center; gap: 4px; transition: all 0.2s ease;
        }
        .abm-cap-item:hover { transform: translateY(-2px); border-color: rgba(59, 130, 246, 0.35); box-shadow: 0 8px 16px -8px rgba(37, 99, 235, 0.18); }
        .abm-cap-icon { font-size: 1.15rem; line-height: 1.2; }
        .abm-cap-title { font-size: 0.75rem; font-weight: 700; color: #0f172a; line-height: 1.25; }
        .abm-cap-desc { font-size: 0.65rem; color: #64748b; line-height: 1.3; }
        .abm-dev-card {
            border-radius: 18px; padding: 16px; background: linear-gradient(145deg, #ffffff 0%, #f8fafc 100%);
            border: 1px solid rgba(59, 130, 246, 0.22); box-shadow: 0 10px 24px -12px rgba(15, 23, 42, 0.14);
        }
        .abm-dev-card-header { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 12px; padding-bottom: 10px; border-bottom: 1px solid #e2e8f0; }
        .abm-dev-eyebrow-badge { display: inline-flex; align-items: center; gap: 7px; font-size: 0.675rem; font-weight: 800; letter-spacing: 0.09em; text-transform: uppercase; color: #2563eb; }
        .abm-dev-pulse-dot { width: 7px; height: 7px; border-radius: 9999px; background-color: #2563eb; }
        .badge.abm-role-pill {
            --bs-badge-color: #1d4ed8; display: inline-flex; align-items: center; justify-content: center;
            padding: 4px 10px; border-radius: 8px; font-size: 10px; font-weight: 700;
            background-color: rgba(37, 99, 235, 0.1) !important; color: #1d4ed8 !important;
            border: 1px solid rgba(37, 99, 235, 0.25) !important; line-height: 1.1;
        }
        .abm-dev-profile { display: flex; align-items: center; gap: 14px; }
        .abm-avatar-ring { width: 48px; height: 48px; border-radius: 13px; padding: 2px; background: linear-gradient(135deg, #38bdf8 0%, #4f46e5 55%, #10b981 100%); flex-shrink: 0; box-shadow: 0 6px 14px -4px rgba(59, 130, 246, 0.35); }
        .abm-avatar-inner { width: 100%; height: 100%; border-radius: 11px; background: #0f172a; color: #38bdf8; display: flex; align-items: center; justify-content: center; font-size: 0.875rem; font-weight: 800; letter-spacing: 0.06em; }
        .abm-dev-info { flex: 1; min-width: 0; }
        .abm-dev-created-by { font-size: 0.65rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: #64748b; line-height: 1.2; }
        .abm-dev-name-row { display: flex; align-items: center; gap: 6px; margin-top: 2px; }
        .abm-dev-name { margin: 0; font-size: 0.975rem; font-weight: 800; color: #0f172a; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .abm-verified-icon { width: 16px; height: 16px; color: #2563eb; flex-shrink: 0; }
        .abm-dev-role { margin: 2px 0 0; font-size: 0.78rem; font-weight: 600; color: #2563eb; line-height: 1.35; }
        .abm-social-section { display: flex; flex-direction: column; gap: 9px; }
        .abm-social-heading { font-size: 0.665rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; color: #64748b; }
        .abm-social-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
        @media (min-width: 576px) { .abm-social-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
        .abm-social-link {
            display: flex; align-items: center; gap: 8px; padding: 9px 11px; border-radius: 12px;
            background: rgba(248, 250, 252, 0.92); border: 1px solid #e2e8f0; color: #1e293b;
            text-decoration: none !important; font-size: 0.75rem; font-weight: 600; min-height: 40px;
            transition: all 0.2s ease;
        }
        .abm-social-link:hover { transform: translateY(-1px); color: #0f172a; }
        .abm-social-link svg { width: 16px; height: 16px; flex-shrink: 0; transition: transform 0.2s ease; }
        .abm-social-link:hover svg { transform: scale(1.1); }
        .abm-social-linkedin svg { color: #0a66c2; }
        .abm-social-linkedin:hover { background: rgba(10, 102, 194, 0.08); border-color: rgba(10, 102, 194, 0.35); }
        .abm-social-github svg { color: #334155; }
        .abm-social-github:hover { background: rgba(51, 65, 85, 0.08); border-color: rgba(51, 65, 85, 0.35); }
        .abm-social-instagram svg { color: #db2777; }
        .abm-social-instagram:hover { background: rgba(219, 39, 119, 0.08); border-color: rgba(219, 39, 119, 0.35); }
        .abm-social-portal svg { color: #059669; }
        .abm-social-portal:hover { background: rgba(5, 150, 105, 0.08); border-color: rgba(5, 150, 105, 0.35); }
        .abm-footer { padding-top: 12px; border-top: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; font-size: 0.72rem; color: #64748b; }
        .abm-footer-org { display: inline-flex; align-items: center; gap: 6px; font-weight: 500; }
        .abm-footer-dot { width: 6px; height: 6px; border-radius: 9999px; background-color: #10b981; flex-shrink: 0; }
        .abm-footer-engine { font-size: 0.68rem; color: #64748b; }

        /* 5 Quad-Ancestor Dark Mode Selectors */
        .dark-mode .nk-footer-brand-trigger, [data-theme="dark"] .nk-footer-brand-trigger, [data-bs-theme="dark"] .nk-footer-brand-trigger, html.dark-mode .nk-footer-brand-trigger, body.dark-mode .nk-footer-brand-trigger { color: #60a5fa !important; }
        .dark-mode .nk-footer-brand-trigger:hover, [data-theme="dark"] .nk-footer-brand-trigger:hover, [data-bs-theme="dark"] .nk-footer-brand-trigger:hover, html.dark-mode .nk-footer-brand-trigger:hover, body.dark-mode .nk-footer-brand-trigger:hover { background-color: rgba(56, 189, 248, 0.12) !important; border-color: rgba(56, 189, 248, 0.28) !important; color: #38bdf8 !important; }
        .dark-mode .nk-footer-tagline-trigger, [data-theme="dark"] .nk-footer-tagline-trigger, [data-bs-theme="dark"] .nk-footer-tagline-trigger, html.dark-mode .nk-footer-tagline-trigger, body.dark-mode .nk-footer-tagline-trigger { border-color: #202d3d !important; color: #8094ae !important; }
        .dark-mode .nk-footer-tagline-text, [data-theme="dark"] .nk-footer-tagline-text, [data-bs-theme="dark"] .nk-footer-tagline-text, html.dark-mode .nk-footer-tagline-text, body.dark-mode .nk-footer-tagline-text { color: #60a5fa !important; }
        .dark-mode .abm-backdrop, [data-theme="dark"] .abm-backdrop, [data-bs-theme="dark"] .abm-backdrop, html.dark-mode .abm-backdrop, body.dark-mode .abm-backdrop { background: rgba(2, 6, 23, 0.82) !important; }
        .dark-mode .abm-card, [data-theme="dark"] .abm-card, [data-bs-theme="dark"] .abm-card, html.dark-mode .abm-card, body.dark-mode .abm-card { background: linear-gradient(160deg, #0b172a 0%, #091323 55%, #07101e 100%) !important; border-color: rgba(56, 189, 248, 0.22) !important; box-shadow: 0 28px 65px -15px rgba(0, 0, 0, 0.85) !important; color: #e2e8f0 !important; }
        .dark-mode .abm-logo-box, [data-theme="dark"] .abm-logo-box, [data-bs-theme="dark"] .abm-logo-box, html.dark-mode .abm-logo-box, body.dark-mode .abm-logo-box { background: linear-gradient(135deg, rgba(14, 165, 233, 0.14) 0%, rgba(15, 23, 42, 0.9) 60%, rgba(16, 185, 129, 0.16) 100%) !important; border-color: rgba(71, 85, 105, 0.75) !important; }
        .dark-mode .abm-title, [data-theme="dark"] .abm-title, [data-bs-theme="dark"] .abm-title, html.dark-mode .abm-title, body.dark-mode .abm-title,
        .dark-mode .abm-dev-name, [data-theme="dark"] .abm-dev-name, [data-bs-theme="dark"] .abm-dev-name, html.dark-mode .abm-dev-name, body.dark-mode .abm-dev-name { color: #ffffff !important; }
        .dark-mode .badge.abm-version-badge, [data-theme="dark"] .badge.abm-version-badge, [data-bs-theme="dark"] .badge.abm-version-badge, html.dark-mode .badge.abm-version-badge, body.dark-mode .badge.abm-version-badge,
        .dark-mode .badge.abm-role-pill, [data-theme="dark"] .badge.abm-role-pill, [data-bs-theme="dark"] .badge.abm-role-pill, html.dark-mode .badge.abm-role-pill, body.dark-mode .badge.abm-role-pill { --bs-badge-color: #38bdf8; background-color: rgba(14, 165, 233, 0.14) !important; color: #38bdf8 !important; border-color: rgba(56, 189, 248, 0.35) !important; }
        .dark-mode .abm-subtitle, [data-theme="dark"] .abm-subtitle, [data-bs-theme="dark"] .abm-subtitle, html.dark-mode .abm-subtitle, body.dark-mode .abm-subtitle,
        .dark-mode .abm-dev-eyebrow-badge, [data-theme="dark"] .abm-dev-eyebrow-badge, [data-bs-theme="dark"] .abm-dev-eyebrow-badge, html.dark-mode .abm-dev-eyebrow-badge, body.dark-mode .abm-dev-eyebrow-badge,
        .dark-mode .abm-verified-icon, [data-theme="dark"] .abm-verified-icon, [data-bs-theme="dark"] .abm-verified-icon, html.dark-mode .abm-verified-icon, body.dark-mode .abm-verified-icon,
        .dark-mode .abm-dev-role, [data-theme="dark"] .abm-dev-role, [data-bs-theme="dark"] .abm-dev-role, html.dark-mode .abm-dev-role, body.dark-mode .abm-dev-role { color: #38bdf8 !important; }
        .dark-mode .abm-description-box, [data-theme="dark"] .abm-description-box, [data-bs-theme="dark"] .abm-description-box, html.dark-mode .abm-description-box, body.dark-mode .abm-description-box,
        .dark-mode .abm-cap-item, [data-theme="dark"] .abm-cap-item, [data-bs-theme="dark"] .abm-cap-item, html.dark-mode .abm-cap-item, body.dark-mode .abm-cap-item,
        .dark-mode .abm-dev-card, [data-theme="dark"] .abm-dev-card, [data-bs-theme="dark"] .abm-dev-card, html.dark-mode .abm-dev-card, body.dark-mode .abm-dev-card,
        .dark-mode .abm-social-link, [data-theme="dark"] .abm-social-link, [data-bs-theme="dark"] .abm-social-link, html.dark-mode .abm-social-link, body.dark-mode .abm-social-link { background: rgba(15, 28, 48, 0.72) !important; border-color: rgba(56, 189, 248, 0.2) !important; color: #e2e8f0 !important; }
        .dark-mode .abm-cap-title, [data-theme="dark"] .abm-cap-title, [data-bs-theme="dark"] .abm-cap-title, html.dark-mode .abm-cap-title, body.dark-mode .abm-cap-title { color: #f1f5f9 !important; }
        .dark-mode .abm-cap-desc, [data-theme="dark"] .abm-cap-desc, [data-bs-theme="dark"] .abm-cap-desc, html.dark-mode .abm-cap-desc, body.dark-mode .abm-cap-desc,
        .dark-mode .abm-institution, [data-theme="dark"] .abm-institution, [data-bs-theme="dark"] .abm-institution, html.dark-mode .abm-institution, body.dark-mode .abm-institution,
        .dark-mode .abm-dev-created-by, [data-theme="dark"] .abm-dev-created-by, [data-bs-theme="dark"] .abm-dev-created-by, html.dark-mode .abm-dev-created-by, body.dark-mode .abm-dev-created-by,
        .dark-mode .abm-social-heading, [data-theme="dark"] .abm-social-heading, [data-bs-theme="dark"] .abm-social-heading, html.dark-mode .abm-social-heading, body.dark-mode .abm-social-heading,
        .dark-mode .abm-footer, [data-theme="dark"] .abm-footer, [data-bs-theme="dark"] .abm-footer, html.dark-mode .abm-footer, body.dark-mode .abm-footer { color: #94a3b8 !important; }
        .dark-mode .abm-dev-card-header, [data-theme="dark"] .abm-dev-card-header, [data-bs-theme="dark"] .abm-dev-card-header, html.dark-mode .abm-dev-card-header, body.dark-mode .abm-dev-card-header,
        .dark-mode .abm-footer, [data-theme="dark"] .abm-footer, [data-bs-theme="dark"] .abm-footer, html.dark-mode .abm-footer, body.dark-mode .abm-footer { border-color: rgba(51, 65, 85, 0.7) !important; }
        .dark-mode .abm-social-github svg, [data-theme="dark"] .abm-social-github svg, [data-bs-theme="dark"] .abm-social-github svg, html.dark-mode .abm-social-github svg, body.dark-mode .abm-social-github svg { color: #cbd5e1 !important; }
    </style>

    @push('scripts')
        <script @nonce>
            (function () {
                if (typeof window.adminBrandModal !== 'function') {
                    window.adminBrandModal = function () {
                        return {
                            isOpen: false,
                            openModal() {
                                this.isOpen = true;
                                document.body.style.overflow = 'hidden';
                            },
                            closeModal() {
                                this.isOpen = false;
                                document.body.style.overflow = '';
                            },
                            handleEscape() {
                                if (this.isOpen) {
                                    this.closeModal();
                                }
                            },
                            get modalOpenAttr() {
                                return this.isOpen ? 'true' : 'false';
                            },
                        };
                    };
                }
                const register = () => {
                    if (window.Alpine && typeof window.Alpine.data === 'function') {
                        window.Alpine.data('adminBrandModal', window.adminBrandModal);
                    }
                };
                register();
                document.addEventListener('alpine:init', register);
            })();
        </script>
    @endpush
@endonce

<div id="adminBrandInfoModal"
     x-data="adminBrandModal()"
     x-cloak
     x-show="isOpen"
     @open-admin-brand-modal.window="openModal"
     @keydown.escape.window="handleEscape"
     class="abm-wrapper"
     style="display: none;"
     data-app-modal="true"
     :data-modal-open="modalOpenAttr"
     role="dialog"
     aria-modal="true"
     aria-labelledby="adminBrandModalTitle"
     aria-describedby="adminBrandModalDesc">

    {{-- Backdrop --}}
    <div class="abm-backdrop"
         x-show="isOpen"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="closeModal"></div>

    {{-- Modal Card Container --}}
    <div class="abm-card"
         x-show="isOpen"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         @click.stop>

        {{-- Ambient Glow Accents --}}
        <div class="abm-glow abm-glow-tl" aria-hidden="true"></div>
        <div class="abm-glow abm-glow-br" aria-hidden="true"></div>
        <div class="abm-glow abm-glow-center" aria-hidden="true"></div>

        {{-- HEADER --}}
        <div class="abm-header">
            <div class="abm-brand-group">
                <div class="abm-logo-box">
                    <img src="{{ asset($appIcon) }}" alt="{{ $appName }}" class="abm-logo-img">
                    <span class="abm-live-indicator" aria-hidden="true">
                        <span class="abm-live-ping"></span>
                        <span class="abm-live-dot"></span>
                    </span>
                </div>
                <div class="abm-title-col">
                    <div class="abm-title-row">
                        <h2 class="abm-title" id="adminBrandModalTitle">{{ $appName }}</h2>
                        <span class="badge abm-version-badge">V2.0 ENTERPRISE</span>
                    </div>
                    <p class="abm-subtitle">{{ $appTagline }}</p>
                    <p class="abm-institution">{{ $institutionLine }}</p>
                </div>
            </div>

            <button type="button"
                    @click="closeModal"
                    class="abm-close-btn"
                    title="Tutup Modal"
                    aria-label="Tutup jendela informasi aplikasi dan pengembang">
                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- ABOUT APP DESCRIPTION --}}
        <div class="abm-description-box" id="adminBrandModalDesc">
            Platform terpadu pengelolaan data, formulir dinamis, analitik eksekutif, manajemen layanan, dan kendali akses berbasis arsitektur modern dengan keamanan tingkat enterprise.
        </div>

        {{-- HIGHLIGHT CAPABILITIES (4 MODULAR CARDS) --}}
        <div class="abm-capabilities-grid">
            <div class="abm-cap-item">
                <span class="abm-cap-icon" aria-hidden="true">📊</span>
                <span class="abm-cap-title">Analitik Eksekutif</span>
                <span class="abm-cap-desc">Dashboard &amp; BI Terpadu</span>
            </div>
            <div class="abm-cap-item">
                <span class="abm-cap-icon" aria-hidden="true">🧩</span>
                <span class="abm-cap-title">Dynamic Studio</span>
                <span class="abm-cap-desc">Form &amp; Katalog Layanan</span>
            </div>
            <div class="abm-cap-item">
                <span class="abm-cap-icon" aria-hidden="true">⚡</span>
                <span class="abm-cap-title">Scheduler Queue</span>
                <span class="abm-cap-desc">Ekspor &amp; Impor Asinkron</span>
            </div>
            <div class="abm-cap-item">
                <span class="abm-cap-icon" aria-hidden="true">🛡️</span>
                <span class="abm-cap-title">Keamanan RBAC</span>
                <span class="abm-cap-desc">Audit Trail &amp; Enkripsi</span>
            </div>
        </div>

        {{-- CREATOR & ATTRIBUTION CARD --}}
        <div class="abm-dev-card">
            <div class="abm-dev-card-header">
                <span class="abm-dev-eyebrow-badge">
                    <span class="abm-dev-pulse-dot" aria-hidden="true"></span>
                    <span>Informasi Pengembang</span>
                </span>
                <span class="badge abm-role-pill">Consultant IT</span>
            </div>
            <div class="abm-dev-profile">
                <div class="abm-avatar-ring" aria-hidden="true">
                    <div class="abm-avatar-inner">RAH</div>
                </div>
                <div class="abm-dev-info">
                    <div class="abm-dev-created-by">Dibuat oleh:</div>
                    <div class="abm-dev-name-row">
                        <h3 class="abm-dev-name">Rasyid Abdul Halim, S.Tr.Kom., C.Pro</h3>
                        <svg class="abm-verified-icon" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                        </svg>
                    </div>
                    <p class="abm-dev-role">Consultant IT &bull; Enterprise Systems Architect</p>
                </div>
            </div>
        </div>

        {{-- SOCIAL MEDIA & OFFICIAL LINKS --}}
        <div class="abm-social-section">
            <span class="abm-social-heading">Media Sosial &amp; Informasi Lanjutan</span>
            <div class="abm-social-grid">
                <a href="https://linkedin.com/in/rasyidabdulhalim" target="_blank" rel="noopener noreferrer" class="abm-social-link abm-social-linkedin">
                    <svg fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M19 3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14m-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.28 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.75M6.46 8.76a1.48 1.48 0 0 0 1.48-1.48 1.48 1.48 0 0 0-1.48-1.48 1.48 1.48 0 0 0-1.48 1.48 1.48 1.48 0 0 0 1.48 1.48m1.39 9.74v-8.37H5.07v8.37h2.78z" />
                    </svg>
                    <span>LinkedIn</span>
                </a>

                <a href="https://github.com/rasyidabdulhalim" target="_blank" rel="noopener noreferrer" class="abm-social-link abm-social-github">
                    <svg fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path fill-rule="evenodd" clip-rule="evenodd" d="M12 2C6.477 2 2 6.484 2 12.017c0 4.425 2.865 8.18 6.839 9.504.5.092.682-.217.682-.483 0-.237-.008-.868-.013-1.703-2.782.605-3.369-1.343-3.369-1.343-.454-1.158-1.11-1.466-1.11-1.466-.908-.62.069-.608.069-.608 1.003.07 1.53 1.032 1.53 1.032.892 1.53 2.341 1.088 2.91.832.092-.647.35-1.088.636-1.338-2.22-.253-4.555-1.113-4.555-4.951 0-1.093.39-1.988 1.029-2.688-.103-.253-.446-1.272.098-2.65 0 0 .84-.27 2.75 1.026A9.564 9.564 0 0112 6.844c.85.004 1.705.115 2.504.337 1.909-1.296 2.747-1.027 2.747-1.027.546 1.379.202 2.398.1 2.651.64.7 1.028 1.595 1.028 2.688 0 3.848-2.339 4.695-4.566 4.943.359.309.678.92.678 1.855 0 1.338-.012 2.419-.012 2.747 0 .268.18.58.688.482A10.019 10.019 0 0022 12.017C22 6.484 17.522 2 12 2z" />
                    </svg>
                    <span>GitHub</span>
                </a>

                <a href="{{ $instagramUrl }}" target="_blank" rel="noopener noreferrer" class="abm-social-link abm-social-instagram">
                    <svg fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z" />
                    </svg>
                    <span>Instagram</span>
                </a>

                <a href="{{ $portalUrl }}" target="_blank" rel="noopener noreferrer" class="abm-social-link abm-social-portal">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" />
                    </svg>
                    <span>Portal Resmi</span>
                </a>
            </div>
        </div>

        {{-- FOOTER INFO --}}
        <div class="abm-footer">
            <span class="abm-footer-org">
                <span class="abm-footer-dot" aria-hidden="true"></span>
                <span>{{ $appName }} &bull; {{ $institutionLine }}</span>
            </span>
            <span class="abm-footer-engine">
                Engine: Laravel &bull; Livewire &amp; Enterprise Core
            </span>
        </div>
    </div>
</div>
