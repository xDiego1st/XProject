{{--
    Adaptive Multi-Level Sidebar Navigation (UI UX Pro Max)
    Platform: Laravel 13 + Livewire 4 + DashLite/Trezo Hybrid System
    Features: 6 Business Pillars, Instant Client-Side Menu Filter (⌘K), Multi-Level Tree Indicators,
              Full Light/Dark Mode Synchronized, Zero Route/Permission Loss.
--}}
<div class="nk-sidebar nk-sidebar-fixed adaptive-sidebar" data-content="sidebarMenu">
    <!-- Sidebar Header (Brand Identity Area) -->
    <div class="nk-sidebar-element nk-sidebar-head">
        @php
            $brandDashboardRoute = Route::has('admin.dashboard') ? 'admin.dashboard' : 'home';
            $appLogoDefault = \App\Models\WebSettings::get('app_logo', 'assets/images/logo-default.svg');
            $appLogoLight = \App\Models\WebSettings::get('app_logo_light') ?: $appLogoDefault;
            $appLogoDark = \App\Models\WebSettings::get('app_logo_dark') ?: $appLogoDefault;
            $appIconLogo = \App\Models\WebSettings::get('app_icon', 'assets/images/logo-default.svg');
            $appNameShort = \App\Models\WebSettings::get('app_name_short', config('platform.name', 'ProjectStarter'));
            $appTagline = \App\Models\WebSettings::get('app_tagline', config('platform.tagline', 'Platform Foundation'));
        @endphp
        <div class="nk-sidebar-brand min-w-0 flex-grow-1 overflow-hidden">
            <a href="{{ route($brandDashboardRoute) }}" wire:navigate class="logo-link nk-sidebar-logo d-flex align-items-center min-w-0" title="{{ $appNameShort }}">
                <img class="logo-light logo-img app-logo-full flex-shrink-0"
                    src="{{ asset($appLogoLight) }}"
                    alt="{{ $appNameShort }}"
                    width="149"
                    height="38"
                    style="height: 36px; width: auto; max-height: 36px; object-fit: contain;">
                <img class="logo-dark logo-img app-logo-full flex-shrink-0"
                    src="{{ asset($appLogoDark) }}"
                    alt="{{ $appNameShort }}"
                    width="149"
                    height="38"
                    style="height: 36px; width: auto; max-height: 36px; object-fit: contain;">
                <img class="logo-img app-logo-icon flex-shrink-0"
                    src="{{ asset($appIconLogo) }}"
                    alt="{{ $appNameShort }}"
                    width="26"
                    height="26"
                    style="height: 26px; width: auto; max-height: 26px; object-fit: contain; display: none;">
                <div class="sidebar-brand-meta d-none d-xl-flex flex-column ms-2 min-w-0 overflow-hidden">
                    <span class="sidebar-brand-title text-truncate">{{ $appNameShort }}</span>
                    <span class="sidebar-brand-sub text-truncate">{{ $appTagline }}</span>
                </div>
            </a>
        </div>
        <div class="nk-menu-trigger flex-shrink-0 d-inline-flex align-items-center ms-2">
            <a href="#" class="nk-nav-toggle nk-quick-nav-icon d-xl-none" data-target="sidebarMenu"
                aria-label="Tutup Menu Sidebar"
                style="min-width: 44px; min-height: 44px; display: inline-flex; align-items: center; justify-content: center;">
                <em class="icon ni ni-arrow-left fs-5"></em>
            </a>
            <a href="#" class="nk-nav-compact nk-quick-nav-icon d-none d-xl-inline-flex sidebar-compact-toggle-btn"
                data-target="sidebarMenu"
                data-tooltip-title="Lebarkan Sidebar"
                data-tooltip-desc="Klik untuk membuka kembali tampilan navigasi penuh"
                aria-label="Ciutkan / Lebarkan Navigasi"
                title="Ciutkan / Lebarkan Navigasi">
                <em class="icon ni ni-menu"></em>
            </a>
        </div>
    </div>

    <!-- Quick Menu Search Bar & Submenu Expand/Collapse Toggle (⌘K / Ctrl+K) -->
    <div class="sidebar-search-container d-flex align-items-center gap-1">
        <div class="position-relative search-input-wrap flex-grow-1">
            <em class="icon ni ni-search sidebar-search-icon"></em>
            <input type="text"
                   id="sidebarMenuSearchInput"
                   class="form-control form-control-sm sidebar-search-field"
                   placeholder="Cari menu... (⌘K)"
                   autocomplete="off"
                   aria-label="Cari menu administrasi">
            <kbd class="search-kbd-badge position-absolute top-50 end-0 translate-middle-y me-2 d-none d-md-inline-block">⌘K</kbd>
            <button type="button"
                    id="sidebarSearchClearBtn"
                    class="btn btn-sm btn-icon position-absolute top-50 end-0 translate-middle-y me-1 d-none text-muted"
                    aria-label="Bersihkan pencarian">
                <em class="icon ni ni-cross-sm fs-14px"></em>
            </button>
        </div>
        <button type="button"
                id="sidebarExpandAllToggleBtn"
                class="btn btn-sm btn-icon sidebar-expand-toggle-btn flex-shrink-0"
                data-bs-toggle="tooltip"
                data-bs-placement="bottom"
                title="Buka Semua Sub-Menu"
                aria-label="Buka Semua Sub-Menu"
                aria-pressed="false">
            <em class="icon ni ni-unfold-more expand-toggle-icon"></em>
        </button>
    </div>

    <!-- Sidebar Menu Body -->
    <div class="nk-sidebar-element">
        <div class="nk-sidebar-content">
            <aside class="nk-sidebar-menu" data-simplebar>
                <!-- Empty Search Feedback -->
                <div id="sidebarSearchEmptyAlert" class="text-center py-4 px-3 text-muted d-none fs-12px">
                    <em class="icon ni ni-search fs-3 text-primary d-block mb-2 opacity-50"></em>
                    <span class="fw-medium d-block">Tidak ada menu yang sesuai</span>
                    <small class="text-muted d-block mt-1">Coba gunakan kata kunci lain</small>
                </div>

                <ul class="nk-menu" id="sidebarMenuNavList">
                    @php
                        $currentPillarColor = 'indigo';

                        $isItemActive = function ($item) {
                            if (empty($item['route']) || !request()->routeIs($item['route'])) {
                                return false;
                            }
                            if (isset($item['params']['role'])) {
                                $currentRole = request()->route('role') ?? request('role');
                                if (! $currentRole) {
                                    return false;
                                }
                                $targetRole = (string) $item['params']['role'];
                                if (strtolower((string) $currentRole) === strtolower($targetRole)) {
                                    return true;
                                }
                                $cleanCurrent = str_replace(['-', '_'], '', strtolower((string) $currentRole));
                                $cleanTarget = str_replace(['-', '_'], '', strtolower($targetRole));

                                return $cleanCurrent === $cleanTarget;
                            }
                            if (isset($item['params']['slug'])) {
                                $currentSlug = request()->route('slug') ?? request('slug');
                                return $currentSlug === $item['params']['slug'];
                            }
                            if (isset($item['params']['service_id'])) {
                                $currentServiceId = request('service_id') ?? request()->route('service_id');
                                if ($currentServiceId !== $item['params']['service_id']) {
                                    return false;
                                }
                                if (isset($item['params']['status'])) {
                                    return strcasecmp(urldecode((string) request('status')), urldecode((string) $item['params']['status'])) === 0;
                                }
                                return !request()->filled('status');
                            }
                            if (isset($item['params']['category'])) {
                                $currentCategory = request('category') ?? request()->route('category');
                                return $currentCategory === $item['params']['category'];
                            }
                            if (isset($item['params']['status'])) {
                                return strcasecmp(urldecode((string) request('status')), urldecode((string) $item['params']['status'])) === 0;
                            }
                            if (isset($item['params']['mode'])) {
                                return request('mode') === $item['params']['mode'];
                            }
                            return !request()->filled('status') && !request()->filled('mode') && !request()->filled('service_id') && !request()->filled('category');
                        };
                    @endphp

                    @foreach ($menus as $menu)
                        @if (isset($menu['heading']))
                            @php
                                $currentPillarColor = $menu['color'] ?? 'indigo';
                            @endphp
                            <li class="nk-menu-heading pillar-heading-{{ $currentPillarColor }}" data-section-name="{{ strtolower($menu['heading']) }}">
                                <div class="heading-divider"></div>
                                <h6 class="overline-title d-flex align-items-center gap-2 mb-0">
                                    <span class="section-indicator-pill section-pill-{{ $currentPillarColor }}"></span>
                                    <span class="section-heading-text">{{ $menu['heading'] }}</span>
                                </h6>
                            </li>
                            @continue
                        @endif

                        @php
                            $itemPillarColor = $menu['color'] ?? $currentPillarColor;
                        @endphp

                        @if (!empty($menu['children']))
                            @php
                                $hasActiveChild = collect($menu['children'])->contains(function($c) use ($isItemActive) {
                                    return $isItemActive($c) || (!empty($c['children']) && collect($c['children'])->contains(fn($gc) => $isItemActive($gc)));
                                });
                            @endphp
                            <li class="nk-menu-item has-sub pillar-item pillar-{{ $itemPillarColor }} {{ $hasActiveChild ? 'active has-active-child' : '' }}"
                                data-menu-text="{{ strtolower($menu['label'] . ' ' . ($menu['desc'] ?? '') . ' ' . collect($menu['children'])->pluck('label')->join(' ')) }}">
                                <a href="#" class="nk-menu-link nk-menu-toggle {{ isset($menu['counter']) ? 'has-badge' : '' }}" title="{{ $menu['label'] }}">
                                    <span class="nk-menu-icon">
                                        <em class="icon {{ $menu['icon'] }}"></em>
                                    </span>
                                    <span class="nk-menu-text">
                                        <span class="menu-label-text">{{ $menu['label'] }}</span>
                                        @isset($menu['desc'])
                                            <small class="menu-desc-text">{{ $menu['desc'] }}</small>
                                        @endisset
                                    </span>
                                    @isset($menu['counter'])
                                        <livewire:partials.sidebar-counter-badge :counter-config="$menu['counter']" defer.bundle :key="'sidebar-counter-parent-' . $menu['label']" />
                                    @endisset
                                </a>
                                <ul class="nk-menu-sub pillar-sub-{{ $itemPillarColor }}" {!! $hasActiveChild ? 'style="display: block;"' : '' !!}>
                                    @foreach ($menu['children'] as $child)
                                        @php
                                            $isChildActive = $isItemActive($child);
                                            $childColor = $child['color'] ?? $itemPillarColor;
                                            $hasGrandChildren = !empty($child['children']);
                                        @endphp
                                        @if ($hasGrandChildren)
                                            @php
                                                $hasActiveGrandChild = collect($child['children'])->contains(function($gc) use ($isItemActive) {
                                                    return $isItemActive($gc);
                                                });
                                            @endphp
                                            <li class="nk-menu-item has-sub pillar-child-item pillar-child-{{ $childColor }} {{ ($isChildActive || $hasActiveGrandChild) ? 'active has-active-child' : '' }}"
                                                data-menu-text="{{ strtolower($child['label'] . ' ' . ($child['desc'] ?? '') . ' ' . collect($child['children'])->pluck('label')->join(' ')) }}">
                                                <a href="#" class="nk-menu-link nk-menu-toggle {{ isset($child['counter']) ? 'has-badge' : '' }}" title="{{ $child['label'] }}">
                                                    <span class="nk-menu-icon">
                                                        <em class="icon {{ $child['icon'] ?? 'ni ni-dot' }}"></em>
                                                    </span>
                                                    <span class="nk-menu-text">
                                                        <span class="menu-label-text">{{ $child['label'] }}</span>
                                                        @isset($child['desc'])
                                                            <small class="menu-desc-text">{{ $child['desc'] }}</small>
                                                        @endisset
                                                    </span>
                                                    @isset($child['counter'])
                                                        <livewire:partials.sidebar-counter-badge :counter-config="$child['counter']" defer.bundle :key="'sidebar-counter-child-' . $child['label']" />
                                                    @endisset
                                                </a>
                                                <ul class="nk-menu-sub nk-menu-sub-compact" {!! $hasActiveGrandChild ? 'style="display: block;"' : '' !!}>
                                                    @foreach ($child['children'] as $grandChild)
                                                        @php
                                                            $isGrandActive = $isItemActive($grandChild);
                                                            $grandUrl = (!empty($grandChild['route']) && \Illuminate\Support\Facades\Route::has($grandChild['route'])) ? route($grandChild['route'], $grandChild['params'] ?? []) : ($grandChild['url'] ?? '#');
                                                            $grandHasConfirm = !empty($grandChild['navigation_confirm']['enabled']);
                                                            $grandConfirmPayload = $grandHasConfirm ? [
                                                                'url' => $grandUrl,
                                                                'label' => $grandChild['label'],
                                                                'route' => $grandChild['route'] ?? '',
                                                                'icon' => $grandChild['icon'] ?? 'ni ni-dot',
                                                                'layout' => $grandChild['navigation_confirm']['layout'] ?? 'different',
                                                                'layout_name' => $grandChild['navigation_confirm']['layout_name'] ?? 'Tata Letak Khusus',
                                                                'desc' => $grandChild['navigation_confirm']['desc'] ?? '',
                                                                'allow_new_tab' => $grandChild['navigation_confirm']['allow_new_tab'] ?? true,
                                                                'allow_same_tab' => $grandChild['navigation_confirm']['allow_same_tab'] ?? true,
                                                            ] : null;
                                                        @endphp
                                                        <li class="nk-menu-item {{ $isGrandActive ? 'active current-page' : '' }}"
                                                            data-menu-text="{{ strtolower($grandChild['label'] . ' ' . ($grandChild['desc'] ?? '')) }}">
                                                            <a href="{{ $grandUrl }}"
                                                                @if($grandHasConfirm)
                                                                    data-smart-nav="true"
                                                                    data-smart-nav-payload="{{ json_encode($grandConfirmPayload) }}"
                                                                @elseif(!empty($grandChild['route']))
                                                                    wire:navigate
                                                                @endif
                                                                class="nk-menu-link {{ isset($grandChild['counter']) ? 'has-badge' : '' }}" title="{{ $grandChild['label'] }}">
                                                                <span class="nk-menu-icon">
                                                                    <em class="icon {{ $grandChild['icon'] ?? 'ni ni-dot' }}"></em>
                                                                </span>
                                                                <span class="nk-menu-text">
                                                                    <span class="menu-label-text">{{ $grandChild['label'] }}</span>
                                                                </span>
                                                                @isset($grandChild['counter'])
                                                                    <livewire:partials.sidebar-counter-badge :counter-config="$grandChild['counter']" defer.bundle :key="'sidebar-counter-grandchild-' . $grandChild['label']" />
                                                                @endisset
                                                            </a>
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            </li>
                                        @else
                                            @php
                                                $childUrl = (!empty($child['route']) && \Illuminate\Support\Facades\Route::has($child['route'])) ? route($child['route'], $child['params'] ?? []) : ($child['url'] ?? '#');
                                                $childHasConfirm = !empty($child['navigation_confirm']['enabled']);
                                                $childConfirmPayload = $childHasConfirm ? [
                                                    'url' => $childUrl,
                                                    'label' => $child['label'],
                                                    'route' => $child['route'] ?? '',
                                                    'icon' => $child['icon'] ?? 'ni ni-arrow-right',
                                                    'layout' => $child['navigation_confirm']['layout'] ?? 'different',
                                                    'layout_name' => $child['navigation_confirm']['layout_name'] ?? 'Tata Letak Khusus',
                                                    'desc' => $child['navigation_confirm']['desc'] ?? '',
                                                    'allow_new_tab' => $child['navigation_confirm']['allow_new_tab'] ?? true,
                                                    'allow_same_tab' => $child['navigation_confirm']['allow_same_tab'] ?? true,
                                                ] : null;
                                            @endphp
                                            <li class="nk-menu-item pillar-child-item pillar-child-{{ $childColor }} {{ $isChildActive ? 'active current-page' : '' }}"
                                                data-menu-text="{{ strtolower($child['label'] . ' ' . ($child['desc'] ?? '')) }}">
                                                <a href="{{ $childUrl }}"
                                                    @if($childHasConfirm)
                                                        data-smart-nav="true"
                                                        data-smart-nav-payload="{{ json_encode($childConfirmPayload) }}"
                                                    @elseif(!empty($child['route']))
                                                        wire:navigate
                                                    @endif
                                                    class="nk-menu-link {{ isset($child['counter']) ? 'has-badge' : '' }}" title="{{ $child['label'] }}">
                                                    <span class="nk-menu-icon">
                                                        <em class="icon {{ $child['icon'] }}"></em>
                                                    </span>
                                                    <span class="nk-menu-text">
                                                        <span class="menu-label-text">{{ $child['label'] }}</span>
                                                        @isset($child['desc'])
                                                            <small class="menu-desc-text">
                                                                {{ $child['desc'] }}
                                                            </small>
                                                        @endisset
                                                    </span>
                                                    @isset($child['counter'])
                                                        <livewire:partials.sidebar-counter-badge :counter-config="$child['counter']" defer.bundle :key="'sidebar-counter-' . $child['label']" />
                                                    @endisset
                                                </a>
                                            </li>
                                        @endif
                                    @endforeach
                                </ul>
                            </li>
                        @else
                            @php
                                $isSingleActive = $isItemActive($menu);
                                $menuUrl = (!empty($menu['route']) && \Illuminate\Support\Facades\Route::has($menu['route'])) ? route($menu['route'], $menu['params'] ?? []) : ($menu['url'] ?? '#');
                                $menuHasConfirm = !empty($menu['navigation_confirm']['enabled']);
                                $menuConfirmPayload = $menuHasConfirm ? [
                                    'url' => $menuUrl,
                                    'label' => $menu['label'],
                                    'route' => $menu['route'] ?? '',
                                    'icon' => $menu['icon'] ?? 'ni ni-arrow-right',
                                    'layout' => $menu['navigation_confirm']['layout'] ?? 'different',
                                    'layout_name' => $menu['navigation_confirm']['layout_name'] ?? 'Tata Letak Khusus',
                                    'desc' => $menu['navigation_confirm']['desc'] ?? '',
                                    'allow_new_tab' => $menu['navigation_confirm']['allow_new_tab'] ?? true,
                                    'allow_same_tab' => $menu['navigation_confirm']['allow_same_tab'] ?? true,
                                ] : null;
                            @endphp
                            <li class="nk-menu-item pillar-item pillar-{{ $itemPillarColor }} {{ $isSingleActive ? 'active current-page' : '' }}"
                                data-menu-text="{{ strtolower($menu['label'] . ' ' . ($menu['desc'] ?? '')) }}">
                                <a href="{{ $menuUrl }}"
                                    @if($menuHasConfirm)
                                        data-smart-nav="true"
                                        data-smart-nav-payload="{{ json_encode($menuConfirmPayload) }}"
                                    @elseif(!empty($menu['route']))
                                        wire:navigate
                                    @endif
                                    class="nk-menu-link {{ isset($menu['counter']) ? 'has-badge' : '' }}" title="{{ $menu['label'] }}">
                                    <span class="nk-menu-icon">
                                        <em class="icon {{ $menu['icon'] }}"></em>
                                    </span>
                                    <span class="nk-menu-text">
                                        <span class="menu-label-text">{{ $menu['label'] }}</span>
                                        @isset($menu['desc'])
                                            <small class="menu-desc-text">
                                                {{ $menu['desc'] }}
                                            </small>
                                        @endisset
                                    </span>
                                    @isset($menu['counter'])
                                        <livewire:partials.sidebar-counter-badge :counter-config="$menu['counter']" defer.bundle :key="'sidebar-counter-' . $menu['label']" />
                                    @endisset
                                </a>
                            </li>
                        @endif
                    @endforeach

                    <!-- Account & System Actions (Notifikasi, Profil Saya, Keluar Sistem) -->
                    <li class="nk-menu-heading pillar-heading-primary pt-3" data-section-name="pengaturan akun">
                        <div class="heading-divider"></div>
                        <h6 class="overline-title d-flex align-items-center gap-2 mb-0">
                            <span class="section-indicator-pill section-pill-primary"></span>
                            <span class="section-heading-text">Akun & Sistem</span>
                        </h6>
                    </li>

                    @if(!auth()->user() || auth()->user()->can('menu.notification') || auth()->user()->hasRole('SUPER-ADMIN'))
                        @php
                            $isNotifActive = request()->routeIs('admin.notifications.*');
                        @endphp
                        <li class="nk-menu-item pillar-item pillar-primary {{ $isNotifActive ? 'active current-page' : '' }}"
                            data-menu-text="notifikasi pemberitahuan sistem">
                            <a href="{{ route('admin.notifications.index') }}" wire:navigate class="nk-menu-link" title="Notifikasi">
                                <span class="nk-menu-icon">
                                    <em class="icon ni ni-bell"></em>
                                </span>
                                <span class="nk-menu-text">
                                    <span class="menu-label-text">Notifikasi</span>
                                    <small class="menu-desc-text text-info">Pemberitahuan Sistem</small>
                                </span>
                            </a>
                        </li>
                    @endif

                    @php
                        $isProfileActive = request()->routeIs('admin.profile.*');
                    @endphp
                    <li class="nk-menu-item pillar-item pillar-primary {{ $isProfileActive ? 'active current-page' : '' }}"
                        data-menu-text="profil saya pengaturan akun">
                        <a href="{{ route('admin.profile.show') }}" wire:navigate class="nk-menu-link" title="Profil Saya">
                            <span class="nk-menu-icon">
                                <em class="icon ni ni-user-circle"></em>
                            </span>
                            <span class="nk-menu-text">
                                <span class="menu-label-text">Profil Saya</span>
                                <small class="menu-desc-text text-secondary">Pengaturan Akun</small>
                            </span>
                        </a>
                    </li>

                    <!-- Logout Option -->
                    <li class="nk-menu-item sidebar-logout-wrap pt-2 mt-2" data-menu-text="keluar sistem logout">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <a href="{{ route('logout') }}"
                                onclick="event.preventDefault();this.closest('form').submit();"
                                class="nk-menu-link sidebar-logout-link"
                                aria-label="Keluar dari sistem"
                                title="Keluar Sistem">
                                <span class="nk-menu-icon"><em class="icon ni ni-signout text-danger"></em></span>
                                <span class="nk-menu-text">
                                    <span class="fw-semibold text-danger">Keluar Sistem</span>
                                    <small class="d-block text-muted fs-11px mt-1">Kembali Ke Halaman Login</small>
                                </span>
                            </a>
                        </form>
                    </li>
                </ul>
            </aside>
        </div>
    </div>
</div>

<!-- Scoped Adaptive Sidebar Styles (UI UX Pro Max Design Tokens) -->
<style>
    /* ==========================================================================
       ADAPTIVE SIDEBAR DESIGN SYSTEM TOKENS (LIGHT MODE)
       ========================================================================== */
    :root {
        --sb-bg: #ffffff;
        --sb-surface: #f8fafc;
        --sb-border: #eef2f6;
        --sb-heading: #8da2ba;
        --sb-text: #334155;
        --sb-text-muted: #64748b;
        --sb-icon: #64748b;
        --sb-hover-bg: #f8fafc;
        --sb-hover-text: #0f172a;
        --sb-active-bg: #eff6ff;
        --sb-active-text: #1d4ed8;
        --sb-active-accent: #2563eb;
        --sb-tree-line: #cbd5e1;
        --sb-search-bg: #f8fafc;
        --sb-search-border: #e2e8f0;
        --sb-search-focus: rgba(37, 99, 235, 0.2);
    }

    /* Pillar Color Tokens (Light Mode) */
    .pillar-indigo  { --pillar-color: #4f46e5; --pillar-bg: rgba(79, 70, 229, 0.08); --pillar-active-bg: rgba(79, 70, 229, 0.12); }
    .pillar-emerald { --pillar-color: #059669; --pillar-bg: rgba(5, 150, 105, 0.08); --pillar-active-bg: rgba(5, 150, 105, 0.12); }
    .pillar-purple  { --pillar-color: #7c3aed; --pillar-bg: rgba(124, 58, 237, 0.08); --pillar-active-bg: rgba(124, 58, 237, 0.12); }
    .pillar-amber   { --pillar-color: #d97706; --pillar-bg: rgba(217, 119, 6, 0.08); --pillar-active-bg: rgba(217, 119, 6, 0.12); }
    .pillar-rose    { --pillar-color: #e11d48; --pillar-bg: rgba(225, 29, 72, 0.08); --pillar-active-bg: rgba(225, 29, 72, 0.12); }
    .pillar-cyan    { --pillar-color: #0284c7; --pillar-bg: rgba(2, 132, 199, 0.08); --pillar-active-bg: rgba(2, 132, 199, 0.12); }
    .pillar-primary { --pillar-color: #2563eb; --pillar-bg: rgba(37, 99, 235, 0.08); --pillar-active-bg: rgba(37, 99, 235, 0.12); }

    .pillar-child-indigo  { --pillar-color: #4f46e5; --pillar-bg: rgba(79, 70, 229, 0.08); }
    .pillar-child-emerald { --pillar-color: #059669; --pillar-bg: rgba(5, 150, 105, 0.08); }
    .pillar-child-purple  { --pillar-color: #7c3aed; --pillar-bg: rgba(124, 58, 237, 0.08); }
    .pillar-child-amber   { --pillar-color: #d97706; --pillar-bg: rgba(217, 119, 6, 0.08); }
    .pillar-child-rose    { --pillar-color: #e11d48; --pillar-bg: rgba(225, 29, 72, 0.08); }
    .pillar-child-cyan    { --pillar-color: #0284c7; --pillar-bg: rgba(2, 132, 199, 0.08); }

    /* ==========================================================================
       ADAPTIVE SIDEBAR DESIGN SYSTEM TOKENS (DARK MODE)
       ========================================================================== */
    .dark-mode,
    [data-theme="dark"],
    [data-bs-theme="dark"],
    html.dark-mode,
    body.dark-mode {
        --sb-bg: #0f172a;
        --sb-surface: #1e293b;
        --sb-border: #1e293b;
        --sb-heading: #64748b;
        --sb-text: #e2e8f0;
        --sb-text-muted: #94a3b8;
        --sb-icon: #94a3b8;
        --sb-hover-bg: rgba(255, 255, 255, 0.05);
        --sb-hover-text: #ffffff;
        --sb-active-bg: rgba(59, 130, 246, 0.15);
        --sb-active-text: #60a5fa;
        --sb-active-accent: #3b82f6;
        --sb-tree-line: #334155;
        --sb-search-bg: #1e293b;
        --sb-search-border: #334155;
        --sb-search-focus: rgba(59, 130, 246, 0.3);
    }

    .dark-mode .pillar-indigo, [data-theme="dark"] .pillar-indigo, [data-bs-theme="dark"] .pillar-indigo, html.dark-mode .pillar-indigo, body.dark-mode .pillar-indigo   { --pillar-color: #818cf8; --pillar-bg: rgba(99, 102, 241, 0.16); --pillar-active-bg: rgba(99, 102, 241, 0.22); }
    .dark-mode .pillar-emerald, [data-theme="dark"] .pillar-emerald, [data-bs-theme="dark"] .pillar-emerald, html.dark-mode .pillar-emerald, body.dark-mode .pillar-emerald { --pillar-color: #34d399; --pillar-bg: rgba(16, 185, 129, 0.16); --pillar-active-bg: rgba(16, 185, 129, 0.22); }
    .dark-mode .pillar-purple, [data-theme="dark"] .pillar-purple, [data-bs-theme="dark"] .pillar-purple, html.dark-mode .pillar-purple, body.dark-mode .pillar-purple   { --pillar-color: #c084fc; --pillar-bg: rgba(168, 85, 247, 0.16); --pillar-active-bg: rgba(168, 85, 247, 0.22); }
    .dark-mode .pillar-amber, [data-theme="dark"] .pillar-amber, [data-bs-theme="dark"] .pillar-amber, html.dark-mode .pillar-amber, body.dark-mode .pillar-amber     { --pillar-color: #fbbf24; --pillar-bg: rgba(245, 158, 11, 0.16); --pillar-active-bg: rgba(245, 158, 11, 0.22); }
    .dark-mode .pillar-rose, [data-theme="dark"] .pillar-rose, [data-bs-theme="dark"] .pillar-rose, html.dark-mode .pillar-rose, body.dark-mode .pillar-rose       { --pillar-color: #fb7185; --pillar-bg: rgba(244, 63, 94, 0.16); --pillar-active-bg: rgba(244, 63, 94, 0.22); }
    .dark-mode .pillar-cyan, [data-theme="dark"] .pillar-cyan, [data-bs-theme="dark"] .pillar-cyan, html.dark-mode .pillar-cyan, body.dark-mode .pillar-cyan       { --pillar-color: #38bdf8; --pillar-bg: rgba(14, 165, 233, 0.16); --pillar-active-bg: rgba(14, 165, 233, 0.22); }
    .dark-mode .pillar-primary, [data-theme="dark"] .pillar-primary, [data-bs-theme="dark"] .pillar-primary, html.dark-mode .pillar-primary, body.dark-mode .pillar-primary { --pillar-color: #60a5fa; --pillar-bg: rgba(59, 130, 246, 0.16); --pillar-active-bg: rgba(59, 130, 246, 0.22); }

    .dark-mode .pillar-child-indigo, [data-theme="dark"] .pillar-child-indigo, [data-bs-theme="dark"] .pillar-child-indigo, html.dark-mode .pillar-child-indigo, body.dark-mode .pillar-child-indigo   { --pillar-color: #818cf8; --pillar-bg: rgba(99, 102, 241, 0.16); }
    .dark-mode .pillar-child-emerald, [data-theme="dark"] .pillar-child-emerald, [data-bs-theme="dark"] .pillar-child-emerald, html.dark-mode .pillar-child-emerald, body.dark-mode .pillar-child-emerald { --pillar-color: #34d399; --pillar-bg: rgba(16, 185, 129, 0.16); }
    .dark-mode .pillar-child-purple, [data-theme="dark"] .pillar-child-purple, [data-bs-theme="dark"] .pillar-child-purple, html.dark-mode .pillar-child-purple, body.dark-mode .pillar-child-purple   { --pillar-color: #c084fc; --pillar-bg: rgba(168, 85, 247, 0.16); }
    .dark-mode .pillar-child-amber, [data-theme="dark"] .pillar-child-amber, [data-bs-theme="dark"] .pillar-child-amber, html.dark-mode .pillar-child-amber, body.dark-mode .pillar-child-amber     { --pillar-color: #fbbf24; --pillar-bg: rgba(245, 158, 11, 0.16); }
    .dark-mode .pillar-child-rose, [data-theme="dark"] .pillar-child-rose, [data-bs-theme="dark"] .pillar-child-rose, html.dark-mode .pillar-child-rose, body.dark-mode .pillar-child-rose       { --pillar-color: #fb7185; --pillar-bg: rgba(244, 63, 94, 0.16); }
    .dark-mode .pillar-child-cyan, [data-theme="dark"] .pillar-child-cyan, [data-bs-theme="dark"] .pillar-child-cyan, html.dark-mode .pillar-child-cyan, body.dark-mode .pillar-child-cyan       { --pillar-color: #38bdf8; --pillar-bg: rgba(14, 165, 233, 0.16); }

    /* Core Sidebar Container */
    .nk-sidebar.adaptive-sidebar {
        background-color: var(--sb-bg) !important;
        border-right: 1px solid var(--sb-border) !important;
        color: var(--sb-text) !important;
        transition: background-color 0.25s ease, border-color 0.25s ease, width 0.25s ease;
        display: flex !important;
        flex-direction: column !important;
        height: 100vh !important;
        max-height: 100vh !important;
        overflow: hidden !important;
        overscroll-behavior: contain !important;
        overscroll-behavior-y: contain !important;
    }

    .nk-sidebar.adaptive-sidebar > .nk-sidebar-element:last-of-type {
        flex: 1 1 auto !important;
        min-height: 0 !important;
        overflow: hidden !important;
        display: flex !important;
        flex-direction: column !important;
    }

    .nk-sidebar.adaptive-sidebar .nk-sidebar-content {
        height: 100% !important;
        max-height: 100% !important;
        flex: 1 1 auto !important;
        min-height: 0 !important;
        overflow: hidden !important;
        overscroll-behavior: contain !important;
        overscroll-behavior-y: contain !important;
    }

    .nk-sidebar.adaptive-sidebar .nk-sidebar-menu,
    .nk-sidebar.adaptive-sidebar .nk-sidebar-menu[data-simplebar],
    .nk-sidebar.adaptive-sidebar .simplebar-wrapper,
    .nk-sidebar.adaptive-sidebar .simplebar-mask,
    .nk-sidebar.adaptive-sidebar .simplebar-offset,
    .nk-sidebar.adaptive-sidebar .simplebar-content-wrapper {
        overscroll-behavior: contain !important;
        overscroll-behavior-y: contain !important;
    }

    .nk-sidebar.adaptive-sidebar .nk-sidebar-head {
        border-bottom: 1px solid var(--sb-border) !important;
        padding: 0.85rem 1rem !important;
        background-color: var(--sb-bg);
        min-height: 64px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
    }

    /* Compact Toggle Button (Anti-Clipping & Dual-Theme) */
    .nk-sidebar.adaptive-sidebar .sidebar-compact-toggle-btn {
        width: 36px !important;
        height: 36px !important;
        min-width: 36px !important;
        min-height: 36px !important;
        padding: 0 !important;
        margin: 0 !important;
        border-radius: 10px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        color: var(--sb-text-muted) !important;
        background: transparent !important;
        border: 1px solid transparent !important;
        transition: all 0.2s ease !important;
        line-height: 1 !important;
        overflow: visible !important;
    }

    .nk-sidebar.adaptive-sidebar .sidebar-compact-toggle-btn .icon {
        font-size: 20px !important;
        line-height: 1 !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
    }

    .nk-sidebar.adaptive-sidebar .sidebar-compact-toggle-btn:hover {
        color: var(--sb-active-accent) !important;
        background: var(--sb-hover-bg) !important;
        border-color: var(--sb-border) !important;
    }

    /* Brand Logos (Isolated from DashLite defaults) */
    .nk-sidebar.adaptive-sidebar .app-logo-full {
        display: block !important;
        height: 38px !important;
        max-height: 38px !important;
        width: auto !important;
        object-fit: contain !important;
        position: static !important;
        transform: none !important;
        opacity: 1 !important;
    }

    .nk-sidebar.adaptive-sidebar .app-logo-icon {
        display: none !important;
    }

    .dark-mode .nk-sidebar.adaptive-sidebar .app-logo-full.logo-light,
    [data-theme="dark"] .nk-sidebar.adaptive-sidebar .app-logo-full.logo-light,
    [data-bs-theme="dark"] .nk-sidebar.adaptive-sidebar .app-logo-full.logo-light,
    html.dark-mode .nk-sidebar.adaptive-sidebar .app-logo-full.logo-light,
    body.dark-mode .nk-sidebar.adaptive-sidebar .app-logo-full.logo-light {
        display: none !important;
    }

    html:not(.dark-mode):not([data-theme="dark"]):not([data-bs-theme="dark"]) body:not(.dark-mode):not([data-theme="dark"]):not([data-bs-theme="dark"]) .nk-sidebar.adaptive-sidebar .app-logo-full.logo-dark {
        display: none !important;
    }

    /* Brand Typography */
    .sidebar-brand-meta .sidebar-brand-title {
        font-size: 14.5px;
        font-weight: 700;
        letter-spacing: 0.02em;
        color: var(--sb-text);
        line-height: 1.2;
    }

    .sidebar-brand-meta .sidebar-brand-sub {
        font-size: 11px;
        color: var(--sb-text-muted);
        letter-spacing: 0.01em;
    }

    /* Quick Search Bar */
    .sidebar-search-container {
        padding: 10px 14px 8px 14px;
        border-bottom: 1px solid var(--sb-border);
        background-color: var(--sb-bg);
    }

    .sidebar-search-icon {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--sb-text-muted);
        font-size: 15px;
        pointer-events: none;
        z-index: 2;
    }

    .sidebar-search-field {
        background-color: var(--sb-search-bg) !important;
        border: 1px solid var(--sb-search-border) !important;
        color: var(--sb-text) !important;
        font-size: 12.5px !important;
        height: 34px !important;
        padding-left: 36px !important;
        padding-right: 44px !important;
        border-radius: 8px !important;
        transition: all 0.2s ease;
    }

    .sidebar-search-field::placeholder {
        color: var(--sb-text-muted) !important;
        opacity: 0.85;
    }

    .sidebar-search-field:focus {
        border-color: var(--sb-active-accent) !important;
        box-shadow: 0 0 0 3px var(--sb-search-focus) !important;
        background-color: var(--sb-bg) !important;
    }

    .search-kbd-badge {
        font-size: 10px;
        padding: 2px 5px;
        background-color: var(--sb-border);
        color: var(--sb-text-muted);
        border-radius: 4px;
        font-family: inherit;
        font-weight: 600;
        letter-spacing: 0.05em;
        pointer-events: none;
        line-height: 1.2;
    }

    /* Submenu Expand/Collapse All Button */
    .sidebar-expand-toggle-btn {
        width: 34px !important;
        height: 34px !important;
        min-width: 34px !important;
        padding: 0 !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        background-color: var(--sb-search-bg) !important;
        border: 1px solid var(--sb-search-border) !important;
        color: var(--sb-text-muted) !important;
        border-radius: 8px !important;
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        cursor: pointer;
    }

    .sidebar-expand-toggle-btn:hover {
        background-color: var(--sb-surface) !important;
        border-color: var(--sb-border) !important;
        color: var(--sb-text) !important;
        transform: translateY(-1px);
    }

    .sidebar-expand-toggle-btn:focus-visible {
        outline: none;
        border-color: var(--sb-active-accent) !important;
        box-shadow: 0 0 0 3px var(--sb-search-focus) !important;
    }

    .sidebar-expand-toggle-btn.is-expanded {
        background-color: rgba(133, 79, 255, 0.12) !important;
        border-color: var(--sb-active-accent) !important;
        color: var(--sb-active-accent) !important;
    }

    .sidebar-expand-toggle-btn .expand-toggle-icon {
        font-size: 16px;
        transition: transform 0.2s ease;
    }

    /* ==========================================================================
       SECTION HEADINGS & DIVIDERS (Pembatas Antar Menu)
       ========================================================================== */
    .heading-divider {
        height: 1px;
        margin: 1.15rem 0.5rem 0.65rem 0.5rem;
        background: linear-gradient(90deg, transparent 0%, var(--sb-border) 20%, var(--sb-border) 80%, transparent 100%);
    }

    .nk-sidebar.adaptive-sidebar .nk-menu-heading:first-child .heading-divider {
        display: none !important;
    }

    .nk-sidebar.adaptive-sidebar .nk-menu-heading {
        padding: 0.25rem 1rem 0.35rem 1rem !important;
    }

    .nk-sidebar.adaptive-sidebar .nk-menu-heading .overline-title {
        color: var(--sb-heading) !important;
        font-size: 10.5px !important;
        font-weight: 700 !important;
        letter-spacing: 0.08em !important;
        text-transform: uppercase;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .section-indicator-pill {
        display: inline-block;
        width: 4px;
        height: 13px;
        border-radius: 99px;
        flex-shrink: 0;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    }

    .section-pill-indigo  { background: linear-gradient(180deg, #6366f1, #4f46e5); }
    .section-pill-emerald { background: linear-gradient(180deg, #10b981, #059669); }
    .section-pill-purple  { background: linear-gradient(180deg, #a855f7, #7c3aed); }
    .section-pill-amber   { background: linear-gradient(180deg, #f59e0b, #d97706); }
    .section-pill-rose    { background: linear-gradient(180deg, #f43f5e, #e11d48); }
    .section-pill-cyan    { background: linear-gradient(180deg, #0ea5e9, #0284c7); }
    .section-pill-primary { background: linear-gradient(180deg, #3b82f6, #2563eb); }

    /* ==========================================================================
       MENU ITEMS & COLORFUL SQUIRCLE ICONS
       ========================================================================== */
    .nk-sidebar.adaptive-sidebar ul.nk-menu,
    .nk-sidebar.adaptive-sidebar .nk-menu {
        padding-left: 0 !important;
        margin-left: 0 !important;
        list-style: none !important;
    }

    .nk-sidebar.adaptive-sidebar .nk-menu-item {
        margin: 2px 0;
    }

    .nk-sidebar.adaptive-sidebar .nk-menu-link {
        color: var(--sb-text);
        padding: 0.5rem 0.75rem;
        border-radius: 0.5rem;
        margin: 0.1rem 0.5rem;
        font-size: 13px;
        font-weight: 500;
        display: flex;
        align-items: center;
        position: relative !important;
        min-height: 40px;
        transition: background-color 0.15s ease, color 0.15s ease, transform 0.15s ease;
    }

    /* Colorful Squircle Icon Container */
    .nk-sidebar.adaptive-sidebar .nk-menu-icon {
        background-color: var(--pillar-bg, rgba(100, 116, 139, 0.08));
        color: var(--pillar-color, var(--sb-icon));
        width: 32px;
        height: 32px;
        min-width: 32px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        margin-right: 0.75rem;
        transition: all 0.2s ease;
        border: 1px solid rgba(0, 0, 0, 0.04);
        flex-shrink: 0;
    }

    .dark-mode .nk-sidebar.adaptive-sidebar .nk-menu-icon,
    [data-theme="dark"] .nk-sidebar.adaptive-sidebar .nk-menu-icon,
    [data-bs-theme="dark"] .nk-sidebar.adaptive-sidebar .nk-menu-icon,
    html.dark-mode .nk-sidebar.adaptive-sidebar .nk-menu-icon,
    body.dark-mode .nk-sidebar.adaptive-sidebar .nk-menu-icon {
        border: 1px solid rgba(255, 255, 255, 0.06);
    }

    .nk-sidebar.adaptive-sidebar .nk-menu-link:hover {
        background-color: var(--sb-hover-bg);
        color: var(--sb-hover-text);
    }

    .nk-sidebar.adaptive-sidebar .nk-menu-link:hover .nk-menu-icon {
        transform: scale(1.08);
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
    }

    /* Active Capsule & Pillar Highlight (APPLIES STRICTLY TO DESTINATION LEAF PAGES) */
    .nk-sidebar.adaptive-sidebar .nk-menu-item:not(.has-sub).active > .nk-menu-link,
    .nk-sidebar.adaptive-sidebar .nk-menu-item:not(.has-sub).current-page > .nk-menu-link {
        background-color: var(--pillar-active-bg, var(--sb-active-bg)) !important;
        color: var(--pillar-color, var(--sb-active-text)) !important;
        font-weight: 600 !important;
        border-left: 3.5px solid var(--pillar-color, var(--sb-active-accent)) !important;
        border-top-left-radius: 2px;
        border-bottom-left-radius: 2px;
    }

    .nk-sidebar.adaptive-sidebar .nk-menu-item:not(.has-sub).active > .nk-menu-link .nk-menu-icon,
    .nk-sidebar.adaptive-sidebar .nk-menu-item:not(.has-sub).current-page > .nk-menu-link .nk-menu-icon {
        background-color: var(--pillar-color, var(--sb-active-accent)) !important;
        color: #ffffff !important;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
        transform: scale(1.06);
    }

    /* Submenu Active Leaf Link */
    .nk-sidebar.adaptive-sidebar .nk-menu-sub .nk-menu-item:not(.has-sub).active > .nk-menu-link,
    .nk-sidebar.adaptive-sidebar .nk-menu-sub .nk-menu-item:not(.has-sub).current-page > .nk-menu-link {
        background-color: var(--pillar-active-bg, var(--sb-active-bg)) !important;
        color: var(--pillar-color, var(--sb-active-text)) !important;
        font-weight: 600 !important;
        border-left: 3px solid var(--pillar-color, var(--sb-active-accent)) !important;
        border-top-left-radius: 2px;
        border-bottom-left-radius: 2px;
    }

    .nk-sidebar.adaptive-sidebar .nk-menu-sub .nk-menu-item:not(.has-sub).active > .nk-menu-link .nk-menu-icon,
    .nk-sidebar.adaptive-sidebar .nk-menu-sub .nk-menu-item:not(.has-sub).current-page > .nk-menu-link .nk-menu-icon {
        background-color: var(--pillar-color) !important;
        color: #ffffff !important;
    }

    /* Accordion Toggle Parent Headers (When Merely Open / Expanded) - ZERO CAPSULE OVERLAP! */
    .nk-sidebar.adaptive-sidebar .nk-menu-item.has-sub > .nk-menu-link,
    .nk-sidebar.adaptive-sidebar .nk-menu-item.has-sub.active > .nk-menu-link,
    .nk-sidebar.adaptive-sidebar .nk-menu-item.has-sub.current-page > .nk-menu-link {
        background-color: transparent !important;
        border-left: none !important;
        box-shadow: none !important;
    }

    .nk-sidebar.adaptive-sidebar .nk-menu-item.has-sub > .nk-menu-link .nk-menu-icon,
    .nk-sidebar.adaptive-sidebar .nk-menu-item.has-sub.active > .nk-menu-link .nk-menu-icon,
    .nk-sidebar.adaptive-sidebar .nk-menu-item.has-sub.current-page > .nk-menu-link .nk-menu-icon {
        background-color: var(--pillar-bg, rgba(100, 116, 139, 0.08)) !important;
        color: var(--pillar-color, var(--sb-icon)) !important;
        box-shadow: none !important;
        transform: none !important;
    }

    .nk-sidebar.adaptive-sidebar .nk-menu-item.has-sub > .nk-menu-link:hover {
        background-color: var(--sb-hover-bg) !important;
        color: var(--sb-hover-text) !important;
    }

    .nk-sidebar.adaptive-sidebar .nk-menu-item.has-sub > .nk-menu-link:hover .nk-menu-icon {
        transform: scale(1.08) !important;
    }

    /* Parent Accordion when it contains the currently active page */
    .nk-sidebar.adaptive-sidebar .nk-menu-item.has-sub.has-active-child > .nk-menu-link,
    .nk-sidebar.adaptive-sidebar .nk-menu-item.has-sub:has(.nk-menu-item.current-page) > .nk-menu-link {
        color: var(--sb-text) !important;
        font-weight: 600 !important;
    }

    .nk-sidebar.adaptive-sidebar .nk-menu-item.has-sub.has-active-child > .nk-menu-link .nk-menu-icon,
    .nk-sidebar.adaptive-sidebar .nk-menu-item.has-sub:has(.nk-menu-item.current-page) > .nk-menu-link .nk-menu-icon {
        background-color: var(--pillar-bg) !important;
        color: var(--pillar-color) !important;
        border: 1.5px solid var(--pillar-color) !important;
    }

    .nk-sidebar.adaptive-sidebar .nk-menu-item.has-sub.has-active-child > .nk-menu-sub,
    .nk-sidebar.adaptive-sidebar .nk-menu-item.has-sub:has(.nk-menu-item.current-page) > .nk-menu-sub {
        border-left-color: var(--pillar-color) !important;
    }

    /* Menu Text Container & Safe Margin */
    .nk-sidebar.adaptive-sidebar .nk-menu-text {
        flex: 1 1 auto !important;
        min-width: 0 !important;
        max-width: 100% !important;
        overflow-wrap: break-word !important;
        word-break: break-word !important;
        white-space: normal !important;
        padding-right: 8px;
    }

    /* Safe Padding-Right to PREVENT text colliding with badges & chevron arrows */
    .nk-sidebar.adaptive-sidebar .nk-menu-toggle .nk-menu-text {
        padding-right: 32px !important;
    }

    .nk-sidebar.adaptive-sidebar .nk-menu-link.has-badge:not(.nk-menu-toggle) .nk-menu-text,
    .nk-sidebar.adaptive-sidebar .nk-menu-link:not(.nk-menu-toggle):has(.nk-menu-badge) .nk-menu-text,
    .nk-sidebar.adaptive-sidebar .nk-menu-link:not(.nk-menu-toggle):has(.sidebar-counter-wrapper) .nk-menu-text {
        padding-right: 48px !important;
    }

    .nk-sidebar.adaptive-sidebar .nk-menu-toggle.has-badge .nk-menu-text,
    .nk-sidebar.adaptive-sidebar .nk-menu-toggle:has(.nk-menu-badge) .nk-menu-text,
    .nk-sidebar.adaptive-sidebar .nk-menu-toggle:has(.sidebar-counter-wrapper) .nk-menu-text {
        padding-right: 76px !important;
    }

    .menu-label-text {
        font-size: 13px;
        line-height: 1.25;
        font-weight: 500;
        display: block;
        white-space: normal !important;
        overflow-wrap: break-word !important;
        word-break: break-word !important;
        max-width: 100% !important;
    }

    .nk-sidebar.adaptive-sidebar .nk-menu-sub .menu-label-text {
        font-size: 12px;
        line-height: 1.3;
    }

    .menu-desc-text {
        font-size: 10.5px;
        color: var(--sb-text-muted);
        line-height: 1.25;
        margin-top: 2px;
        opacity: 0.9;
        white-space: normal !important;
        overflow-wrap: break-word !important;
        word-break: break-word !important;
        display: -webkit-box !important;
        -webkit-line-clamp: 2 !important;
        -webkit-box-orient: vertical !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        max-width: 100% !important;
    }

    /* ==========================================================================
       TREE BRANCHING HIERARCHY LINES ("Akar Cabang Submenu")
       ========================================================================== */
    .nk-sidebar.adaptive-sidebar .nk-menu-sub {
        position: relative;
        list-style: none;
        margin-left: 1.7rem !important;
        padding-left: 1.15rem !important;
        padding-top: 0.25rem !important;
        padding-bottom: 0.35rem !important;
        border-left: 2px solid var(--sb-tree-line) !important;
    }

    /* Nested 3rd Level Branching Lines (Ultra Compact) */
    .nk-sidebar.adaptive-sidebar .nk-menu-sub .nk-menu-sub,
    .nk-sidebar.adaptive-sidebar .nk-menu-sub-compact {
        margin-left: 0.75rem !important;
        padding-left: 0.7rem !important;
        padding-top: 0.15rem !important;
        padding-bottom: 0.2rem !important;
        border-left: 1.5px solid var(--sb-tree-line) !important;
    }

    .nk-sidebar.adaptive-sidebar .nk-menu-sub .nk-menu-sub .nk-menu-item,
    .nk-sidebar.adaptive-sidebar .nk-menu-sub-compact .nk-menu-item {
        margin: 1px 0 !important;
    }

    .nk-sidebar.adaptive-sidebar .nk-menu-sub .nk-menu-sub .nk-menu-item::before,
    .nk-sidebar.adaptive-sidebar .nk-menu-sub-compact .nk-menu-item::before {
        left: -0.7rem !important;
        width: 0.6rem !important;
        height: 1.5px !important;
    }

    .nk-sidebar.adaptive-sidebar .nk-menu-sub .nk-menu-sub .nk-menu-item::after,
    .nk-sidebar.adaptive-sidebar .nk-menu-sub-compact .nk-menu-item::after {
        left: -0.7rem !important;
        width: 4px !important;
        height: 4px !important;
    }

    .nk-sidebar.adaptive-sidebar .nk-menu-sub .nk-menu-sub .nk-menu-item:not(.has-sub).active::before,
    .nk-sidebar.adaptive-sidebar .nk-menu-sub-compact .nk-menu-item:not(.has-sub).active::before,
    .nk-sidebar.adaptive-sidebar .nk-menu-sub .nk-menu-sub .nk-menu-item:not(.has-sub).current-page::before,
    .nk-sidebar.adaptive-sidebar .nk-menu-sub-compact .nk-menu-item:not(.has-sub).current-page::before {
        height: 2px !important;
        width: 0.65rem !important;
    }

    .nk-sidebar.adaptive-sidebar .nk-menu-sub .nk-menu-sub .nk-menu-item:not(.has-sub).active::after,
    .nk-sidebar.adaptive-sidebar .nk-menu-sub-compact .nk-menu-item:not(.has-sub).active::after,
    .nk-sidebar.adaptive-sidebar .nk-menu-sub .nk-menu-sub .nk-menu-item:not(.has-sub).current-page::after,
    .nk-sidebar.adaptive-sidebar .nk-menu-sub-compact .nk-menu-item:not(.has-sub).current-page::after {
        transform: translate(-50%, -50%) scale(1.4) !important;
    }

    /* Level 3 Compact Submenu Link & Typography */
    .nk-sidebar.adaptive-sidebar .nk-menu-sub .nk-menu-sub .nk-menu-link,
    .nk-sidebar.adaptive-sidebar .nk-menu-sub-compact .nk-menu-link {
        padding: 0.24rem 0.5rem !important;
        min-height: 28px !important;
        margin: 0.02rem 0.35rem 0.02rem 0.1rem !important;
        border-radius: 0.35rem !important;
    }

    .nk-sidebar.adaptive-sidebar .nk-menu-sub .nk-menu-sub .menu-label-text,
    .nk-sidebar.adaptive-sidebar .nk-menu-sub-compact .menu-label-text {
        font-size: 11.5px !important;
        line-height: 1.25 !important;
        font-weight: 500 !important;
    }

    .nk-sidebar.adaptive-sidebar .nk-menu-sub .nk-menu-sub .nk-menu-icon,
    .nk-sidebar.adaptive-sidebar .nk-menu-sub-compact .nk-menu-icon {
        width: 14px !important;
        height: 14px !important;
        min-width: 14px !important;
        font-size: 8px !important;
        margin-right: 0.35rem !important;
        border-radius: 3px !important;
    }

    .nk-sidebar.adaptive-sidebar .nk-menu-sub .nk-menu-sub .nk-menu-item:not(.has-sub).active > .nk-menu-link,
    .nk-sidebar.adaptive-sidebar .nk-menu-sub-compact .nk-menu-item:not(.has-sub).active > .nk-menu-link,
    .nk-sidebar.adaptive-sidebar .nk-menu-sub .nk-menu-sub .nk-menu-item:not(.has-sub).current-page > .nk-menu-link,
    .nk-sidebar.adaptive-sidebar .nk-menu-sub-compact .nk-menu-item:not(.has-sub).current-page > .nk-menu-link {
        border-left: 2.5px solid var(--pillar-color, var(--sb-active-accent)) !important;
    }

    /* Level 3 Counter Badges */
    .nk-sidebar.adaptive-sidebar .nk-menu-sub .nk-menu-sub .sidebar-counter-wrapper,
    .nk-sidebar.adaptive-sidebar .nk-menu-sub-compact .sidebar-counter-wrapper {
        right: 8px !important;
    }

    .nk-sidebar.adaptive-sidebar .nk-menu-sub .nk-menu-sub .sidebar-counter-wrapper .nk-menu-badge,
    .nk-sidebar.adaptive-sidebar .nk-menu-sub-compact .sidebar-counter-wrapper .nk-menu-badge,
    .nk-sidebar.adaptive-sidebar .nk-menu-sub .nk-menu-sub .nk-menu-badge,
    .nk-sidebar.adaptive-sidebar .nk-menu-sub-compact .nk-menu-badge {
        min-width: 17px !important;
        height: 16px !important;
        padding: 0 4px !important;
        font-size: 9.5px !important;
        line-height: 16px !important;
    }

    .nk-sidebar.adaptive-sidebar .nk-menu-sub .nk-menu-item {
        position: relative;
        margin: 2px 0;
    }

    /* Horizontal branch connector (Akar Cabang Menghubungkan Menu) */
    .nk-sidebar.adaptive-sidebar .nk-menu-sub .nk-menu-item::before {
        content: '';
        position: absolute;
        top: 50%;
        left: -1.15rem;
        width: 0.95rem;
        height: 2px;
        background-color: var(--sb-tree-line);
        transform: translateY(-50%);
        transition: all 0.2s ease;
        z-index: 1;
    }

    /* Junction Node Dot (Titik Simpul Akar) */
    .nk-sidebar.adaptive-sidebar .nk-menu-sub .nk-menu-item::after {
        content: '';
        position: absolute;
        top: 50%;
        left: -1.15rem;
        width: 5px;
        height: 5px;
        border-radius: 50%;
        background-color: var(--sb-tree-line);
        transform: translate(-50%, -50%);
        transition: all 0.2s ease;
        z-index: 2;
    }

    /* Hover State on Branch */
    .nk-sidebar.adaptive-sidebar .nk-menu-sub .nk-menu-item:hover::before {
        background-color: var(--pillar-color, #6366f1);
        width: 1.05rem;
    }

    .nk-sidebar.adaptive-sidebar .nk-menu-sub .nk-menu-item:hover::after {
        background-color: var(--pillar-color, #6366f1);
        transform: translate(-50%, -50%) scale(1.4);
    }

    /* Active State on Branch ("Akar Aktif Menyala" - STRICTLY LEAF ONLY) */
    .nk-sidebar.adaptive-sidebar .nk-menu-sub .nk-menu-item:not(.has-sub).active::before,
    .nk-sidebar.adaptive-sidebar .nk-menu-sub .nk-menu-item:not(.has-sub).current-page::before {
        background-color: var(--pillar-color, var(--sb-active-accent)) !important;
        height: 2.5px;
        width: 1.05rem;
    }

    .nk-sidebar.adaptive-sidebar .nk-menu-sub .nk-menu-item:not(.has-sub).active::after,
    .nk-sidebar.adaptive-sidebar .nk-menu-sub .nk-menu-item:not(.has-sub).current-page::after {
        background-color: var(--pillar-color, var(--sb-active-accent)) !important;
        transform: translate(-50%, -50%) scale(1.7);
        box-shadow: 0 0 6px var(--pillar-color, var(--sb-active-accent));
    }

    /* Submenu Link Styling */
    .nk-sidebar.adaptive-sidebar .nk-menu-sub .nk-menu-link {
        padding: 0.42rem 0.65rem !important;
        font-size: 12.5px !important;
        margin: 0.05rem 0.5rem 0.05rem 0.2rem !important;
        border-radius: 0.375rem;
        min-height: 36px;
    }

    .nk-sidebar.adaptive-sidebar .nk-menu-sub .nk-menu-icon {
        width: 22px;
        height: 22px;
        min-width: 22px;
        font-size: 14px;
        margin-right: 0.5rem;
        border-radius: 5px;
        background-color: transparent;
        color: var(--sb-text-muted);
        border: none;
    }

    .nk-sidebar.adaptive-sidebar .nk-menu-sub .nk-menu-icon .ni-dot {
        font-size: 18px;
    }

    .nk-sidebar.adaptive-sidebar .nk-menu-sub .nk-menu-link:hover .nk-menu-icon {
        background-color: var(--pillar-bg);
        color: var(--pillar-color);
    }

    .nk-sidebar.adaptive-sidebar .nk-menu-sub .nk-menu-item:not(.has-sub).active > .nk-menu-link .nk-menu-icon,
    .nk-sidebar.adaptive-sidebar .nk-menu-sub .nk-menu-item:not(.has-sub).current-page > .nk-menu-link .nk-menu-icon {
        background-color: var(--pillar-color) !important;
        color: #ffffff !important;
    }

    .nk-sidebar.adaptive-sidebar .nk-menu-sub .nk-menu-item.has-sub > .nk-menu-link .nk-menu-icon,
    .nk-sidebar.adaptive-sidebar .nk-menu-sub .nk-menu-item.has-sub.active > .nk-menu-link .nk-menu-icon,
    .nk-sidebar.adaptive-sidebar .nk-menu-sub .nk-menu-item.has-sub.current-page > .nk-menu-link .nk-menu-icon {
        background-color: var(--pillar-bg, rgba(100, 116, 139, 0.08)) !important;
        color: var(--pillar-color, var(--sb-icon)) !important;
        box-shadow: none !important;
        transform: none !important;
    }

    /* ==========================================================================
       CHEVRON TOGGLE ARROW (Always Pinned Right, Never Overlapped)
       ========================================================================== */
    .nk-sidebar.adaptive-sidebar .nk-menu-toggle {
        position: relative !important;
    }

    .nk-sidebar.adaptive-sidebar .nk-menu-toggle:after {
        position: absolute !important;
        top: 50% !important;
        right: 12px !important;
        transform: translateY(-50%) !important;
        font-family: "Nioicon" !important;
        content: "\e9d3" !important;
        font-size: 12px !important;
        line-height: 1 !important;
        width: 14px !important;
        height: 14px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        color: var(--sb-text-muted) !important;
        opacity: 0.7 !important;
        transition: transform 0.25s cubic-bezier(0.4, 0, 0.2, 1), color 0.15s ease, opacity 0.15s ease !important;
        pointer-events: none !important;
        z-index: 3 !important;
    }

    .nk-sidebar.adaptive-sidebar .nk-menu-toggle:hover:after {
        color: var(--sb-text) !important;
        opacity: 1 !important;
    }

    .nk-sidebar.adaptive-sidebar .nk-menu-item.has-sub.active > .nk-menu-toggle:after,
    .nk-sidebar.adaptive-sidebar .nk-menu-item.has-sub.current-page > .nk-menu-toggle:after {
        transform: translateY(-50%) rotate(90deg) !important;
        color: var(--pillar-color, var(--sb-active-accent)) !important;
        opacity: 1 !important;
    }

    /* ==========================================================================
       SIDEBAR COUNTER BADGE SYSTEM (Modern, Non-Overlapping Pill)
       ========================================================================== */
    .nk-sidebar.adaptive-sidebar .sidebar-counter-wrapper {
        position: absolute !important;
        top: 50% !important;
        transform: translateY(-50%) !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        line-height: 1 !important;
        z-index: 2 !important;
        pointer-events: none !important;
    }

    /* When item has chevron arrow, badge sits immediately to its left */
    .nk-sidebar.adaptive-sidebar .nk-menu-toggle .sidebar-counter-wrapper,
    .nk-sidebar.adaptive-sidebar .nk-menu-toggle > .nk-menu-badge {
        right: 32px !important;
    }

    /* When item has NO arrow, badge sits pinned on the right */
    .nk-sidebar.adaptive-sidebar .nk-menu-link:not(.nk-menu-toggle) .sidebar-counter-wrapper,
    .nk-sidebar.adaptive-sidebar .nk-menu-link:not(.nk-menu-toggle) > .nk-menu-badge {
        right: 12px !important;
    }

    /* Badge Pill Core Styling */
    .nk-sidebar.adaptive-sidebar .sidebar-counter-wrapper .nk-menu-badge,
    .nk-sidebar.adaptive-sidebar .nk-menu-badge {
        position: static !important;
        top: auto !important;
        right: auto !important;
        transform: none !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        min-width: 22px !important;
        height: 20px !important;
        padding: 0 6px !important;
        border-radius: 999px !important;
        font-size: 11px !important;
        font-weight: 600 !important;
        font-family: inherit !important;
        line-height: 1 !important;
        letter-spacing: -0.01em !important;
        background-color: var(--pillar-bg, rgba(79, 70, 229, 0.08)) !important;
        color: var(--pillar-color, #4f46e5) !important;
        border: 1px solid rgba(0, 0, 0, 0.06) !important;
        box-sizing: border-box !important;
        transition: all 0.2s ease !important;
    }

    /* Submenu refined badge pill sizing */
    .nk-sidebar.adaptive-sidebar .nk-menu-sub .sidebar-counter-wrapper .nk-menu-badge,
    .nk-sidebar.adaptive-sidebar .nk-menu-sub .nk-menu-badge {
        min-width: 19px !important;
        height: 18px !important;
        padding: 0 5px !important;
        font-size: 10.5px !important;
    }

    /* Badge count === 0 styling */
    .nk-sidebar.adaptive-sidebar .sidebar-counter-wrapper .nk-menu-badge.count-zero,
    .nk-sidebar.adaptive-sidebar .sidebar-counter-wrapper .nk-menu-badge.is-zero,
    .nk-sidebar.adaptive-sidebar .nk-menu-badge.count-zero,
    .nk-sidebar.adaptive-sidebar .nk-menu-badge.is-zero {
        background-color: rgba(148, 163, 184, 0.12) !important;
        color: #94a3b8 !important;
        border-color: transparent !important;
        opacity: 0.65 !important;
        font-weight: 500 !important;
    }

    /* Active item badge contrast highlight (STRICTLY LEAF ONLY) */
    .nk-sidebar.adaptive-sidebar .nk-menu-item:not(.has-sub).active > .nk-menu-link .sidebar-counter-wrapper .nk-menu-badge,
    .nk-sidebar.adaptive-sidebar .nk-menu-item:not(.has-sub).current-page > .nk-menu-link .sidebar-counter-wrapper .nk-menu-badge,
    .nk-sidebar.adaptive-sidebar .nk-menu-item:not(.has-sub).active > .nk-menu-link > .nk-menu-badge,
    .nk-sidebar.adaptive-sidebar .nk-menu-item:not(.has-sub).current-page > .nk-menu-link > .nk-menu-badge {
        background-color: #ffffff !important;
        color: var(--pillar-color, var(--sb-active-accent)) !important;
        font-weight: 700 !important;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.12) !important;
        border-color: rgba(255, 255, 255, 0.8) !important;
    }

    /* Dark mode active badge (STRICTLY LEAF ONLY) */
    .dark-mode .nk-sidebar.adaptive-sidebar .nk-menu-item:not(.has-sub).active > .nk-menu-link .sidebar-counter-wrapper .nk-menu-badge,
    .dark-mode .nk-sidebar.adaptive-sidebar .nk-menu-item:not(.has-sub).current-page > .nk-menu-link .sidebar-counter-wrapper .nk-menu-badge,
    [data-theme="dark"] .nk-sidebar.adaptive-sidebar .nk-menu-item:not(.has-sub).active > .nk-menu-link .sidebar-counter-wrapper .nk-menu-badge,
    [data-theme="dark"] .nk-sidebar.adaptive-sidebar .nk-menu-item:not(.has-sub).current-page > .nk-menu-link .sidebar-counter-wrapper .nk-menu-badge,
    [data-bs-theme="dark"] .nk-sidebar.adaptive-sidebar .nk-menu-item:not(.has-sub).active > .nk-menu-link .sidebar-counter-wrapper .nk-menu-badge,
    [data-bs-theme="dark"] .nk-sidebar.adaptive-sidebar .nk-menu-item:not(.has-sub).current-page > .nk-menu-link .sidebar-counter-wrapper .nk-menu-badge,
    html.dark-mode .nk-sidebar.adaptive-sidebar .nk-menu-item:not(.has-sub).active > .nk-menu-link .sidebar-counter-wrapper .nk-menu-badge,
    html.dark-mode .nk-sidebar.adaptive-sidebar .nk-menu-item:not(.has-sub).current-page > .nk-menu-link .sidebar-counter-wrapper .nk-menu-badge,
    body.dark-mode .nk-sidebar.adaptive-sidebar .nk-menu-item:not(.has-sub).active > .nk-menu-link .sidebar-counter-wrapper .nk-menu-badge,
    body.dark-mode .nk-sidebar.adaptive-sidebar .nk-menu-item:not(.has-sub).current-page > .nk-menu-link .sidebar-counter-wrapper .nk-menu-badge {
        background-color: rgba(255, 255, 255, 0.22) !important;
        color: #ffffff !important;
        border-color: rgba(255, 255, 255, 0.25) !important;
    }

    /* Dark mode default badge */
    .dark-mode .nk-sidebar.adaptive-sidebar .sidebar-counter-wrapper .nk-menu-badge,
    [data-theme="dark"] .nk-sidebar.adaptive-sidebar .sidebar-counter-wrapper .nk-menu-badge,
    [data-bs-theme="dark"] .nk-sidebar.adaptive-sidebar .sidebar-counter-wrapper .nk-menu-badge,
    html.dark-mode .nk-sidebar.adaptive-sidebar .sidebar-counter-wrapper .nk-menu-badge,
    body.dark-mode .nk-sidebar.adaptive-sidebar .sidebar-counter-wrapper .nk-menu-badge,
    .dark-mode .nk-sidebar.adaptive-sidebar .nk-menu-badge,
    [data-theme="dark"] .nk-sidebar.adaptive-sidebar .nk-menu-badge,
    [data-bs-theme="dark"] .nk-sidebar.adaptive-sidebar .nk-menu-badge,
    html.dark-mode .nk-sidebar.adaptive-sidebar .nk-menu-badge,
    body.dark-mode .nk-sidebar.adaptive-sidebar .nk-menu-badge {
        background-color: var(--pillar-bg, rgba(129, 140, 248, 0.16)) !important;
        color: var(--pillar-color, #818cf8) !important;
        border-color: rgba(255, 255, 255, 0.08) !important;
    }

    /* Dark mode zero count badge */
    .dark-mode .nk-sidebar.adaptive-sidebar .sidebar-counter-wrapper .nk-menu-badge.count-zero,
    [data-theme="dark"] .nk-sidebar.adaptive-sidebar .sidebar-counter-wrapper .nk-menu-badge.count-zero,
    [data-bs-theme="dark"] .nk-sidebar.adaptive-sidebar .sidebar-counter-wrapper .nk-menu-badge.count-zero,
    html.dark-mode .nk-sidebar.adaptive-sidebar .sidebar-counter-wrapper .nk-menu-badge.count-zero,
    body.dark-mode .nk-sidebar.adaptive-sidebar .sidebar-counter-wrapper .nk-menu-badge.count-zero,
    .dark-mode .nk-sidebar.adaptive-sidebar .nk-menu-badge.count-zero,
    [data-theme="dark"] .nk-sidebar.adaptive-sidebar .nk-menu-badge.count-zero,
    [data-bs-theme="dark"] .nk-sidebar.adaptive-sidebar .nk-menu-badge.count-zero,
    html.dark-mode .nk-sidebar.adaptive-sidebar .nk-menu-badge.count-zero,
    body.dark-mode .nk-sidebar.adaptive-sidebar .nk-menu-badge.count-zero {
        background-color: rgba(51, 65, 85, 0.3) !important;
        color: #64748b !important;
        border-color: transparent !important;
        opacity: 0.55 !important;
    }

    /* ==========================================================================
       COMPACT SIDEBAR RESPONSIVE SUPPORT (Stays Compact on Hover + Rich Tooltip)
       ========================================================================== */
    @media (min-width: 1200px) {
        /* Lock sidebar width in compact mode even when hovered (NO auto-expand) */
        .nk-sidebar.is-compact,
        .nk-sidebar.is-compact:hover,
        .nk-sidebar.is-compact.has-hover,
        .nk-sidebar.adaptive-sidebar.is-compact,
        .nk-sidebar.adaptive-sidebar.is-compact:hover,
        .nk-sidebar.adaptive-sidebar.is-compact.has-hover {
            width: 76px !important;
            min-width: 76px !important;
            max-width: 76px !important;
            box-shadow: none !important;
        }

        /* Top Header: Centered Expand Button in Compact Mode */
        .nk-sidebar.adaptive-sidebar.is-compact .nk-sidebar-head,
        .nk-sidebar.adaptive-sidebar.is-compact:hover .nk-sidebar-head,
        .nk-sidebar.adaptive-sidebar.is-compact.has-hover .nk-sidebar-head {
            width: 76px !important;
            min-width: 76px !important;
            max-width: 76px !important;
            padding: 0.85rem 0 !important;
            justify-content: center !important;
            align-items: center !important;
            text-align: center !important;
            gap: 0 !important;
        }

        .nk-sidebar.adaptive-sidebar.is-compact .nk-sidebar-brand,
        .nk-sidebar.adaptive-sidebar.is-compact:hover .nk-sidebar-brand,
        .nk-sidebar.adaptive-sidebar.is-compact.has-hover .nk-sidebar-brand {
            display: none !important;
            width: 0 !important;
            height: 0 !important;
            overflow: hidden !important;
        }

        .nk-sidebar.adaptive-sidebar.is-compact .nk-menu-trigger,
        .nk-sidebar.adaptive-sidebar.is-compact:hover .nk-menu-trigger,
        .nk-sidebar.adaptive-sidebar.is-compact.has-hover .nk-menu-trigger {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            margin: 0 auto !important;
            visibility: visible !important;
            width: auto !important;
            height: auto !important;
        }

        /* Hide full-mode elements permanently while compact */
        .nk-sidebar.adaptive-sidebar.is-compact .sidebar-brand-meta,
        .nk-sidebar.adaptive-sidebar.is-compact .sidebar-search-container,
        .nk-sidebar.adaptive-sidebar.is-compact .nk-menu-text,
        .nk-sidebar.adaptive-sidebar.is-compact .nk-menu-badge,
        .nk-sidebar.adaptive-sidebar.is-compact .sidebar-counter-wrapper,
        .nk-sidebar.adaptive-sidebar.is-compact .nk-menu-toggle:after,
        .nk-sidebar.adaptive-sidebar.is-compact .sidebar-logout-wrap small,
        .nk-sidebar.adaptive-sidebar.is-compact .heading-divider,
        .nk-sidebar.adaptive-sidebar.is-compact .nk-menu-sub,
        .nk-sidebar.adaptive-sidebar.is-compact .section-heading-text {
            display: none !important;
            width: 0 !important;
            height: 0 !important;
            overflow: hidden !important;
            visibility: hidden !important;
        }

        /* Zero out all horizontal paddings/margins on wrappers */
        .nk-sidebar.adaptive-sidebar.is-compact .nk-sidebar-content,
        .nk-sidebar.adaptive-sidebar.is-compact .nk-sidebar-menu,
        .nk-sidebar.adaptive-sidebar.is-compact .simplebar-wrapper,
        .nk-sidebar.adaptive-sidebar.is-compact .simplebar-mask,
        .nk-sidebar.adaptive-sidebar.is-compact .simplebar-offset,
        .nk-sidebar.adaptive-sidebar.is-compact .simplebar-content-wrapper,
        .nk-sidebar.adaptive-sidebar.is-compact .simplebar-content,
        .nk-sidebar.adaptive-sidebar.is-compact ul.nk-menu,
        .nk-sidebar.adaptive-sidebar.is-compact .nk-menu {
            padding-left: 0 !important;
            padding-right: 0 !important;
            margin-left: 0 !important;
            margin-right: 0 !important;
            width: 100% !important;
        }

        /* Section Headings Minimal Pill */
        .nk-sidebar.adaptive-sidebar.is-compact .nk-menu-heading {
            padding: 0.55rem 0 !important;
            margin: 0 auto !important;
            text-align: center !important;
            display: flex !important;
            justify-content: center !important;
            align-items: center !important;
            border-top: none !important;
            width: 100% !important;
        }

        .nk-sidebar.adaptive-sidebar.is-compact .nk-menu-heading .overline-title {
            justify-content: center !important;
            padding: 0 !important;
            margin: 0 !important;
            width: auto !important;
        }

        .nk-sidebar.adaptive-sidebar.is-compact .section-indicator-pill {
            width: 20px !important;
            height: 3px !important;
            border-radius: 99px !important;
            margin: 0 auto !important;
            display: block !important;
        }

        /* Menu Item Flex Centering */
        .nk-sidebar.adaptive-sidebar.is-compact .nk-menu-item {
            display: flex !important;
            justify-content: center !important;
            align-items: center !important;
            width: 100% !important;
            padding: 3px 0 !important;
            margin: 2px 0 !important;
            text-align: center !important;
            box-sizing: border-box !important;
        }

        /* Menu Link Square Container Centered */
        .nk-sidebar.adaptive-sidebar.is-compact .nk-menu-link {
            width: 44px !important;
            height: 44px !important;
            min-width: 44px !important;
            min-height: 44px !important;
            max-width: 44px !important;
            max-height: 44px !important;
            padding: 0 !important;
            margin: 0 auto !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            border-radius: 10px !important;
            border-left: none !important;
            text-align: center !important;
            box-sizing: border-box !important;
        }

        /* Squircle Icon Centered in 44px Link */
        .nk-sidebar.adaptive-sidebar.is-compact .nk-menu-icon {
            width: 36px !important;
            height: 36px !important;
            min-width: 36px !important;
            min-height: 36px !important;
            margin: 0 auto !important;
            padding: 0 !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            line-height: 1 !important;
            text-align: center !important;
            border-radius: 9px !important;
            box-sizing: border-box !important;
        }

        .nk-sidebar.adaptive-sidebar.is-compact .nk-menu-icon .icon {
            margin: 0 !important;
            padding: 0 !important;
            font-size: 18px !important;
            line-height: 1 !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
        }

        .nk-sidebar.adaptive-sidebar.is-compact .nk-menu-item.active > .nk-menu-link,
        .nk-sidebar.adaptive-sidebar.is-compact .nk-menu-item.current-page > .nk-menu-link {
            border-left: none !important;
            background-color: var(--pillar-active-bg, var(--sb-active-bg)) !important;
            box-shadow: 0 0 0 2px var(--pillar-color, var(--sb-active-accent)) !important;
        }

        .nk-sidebar.adaptive-sidebar.is-compact .sidebar-logout-wrap {
            margin-top: 0.5rem !important;
            padding-top: 0.5rem !important;
            display: flex !important;
            justify-content: center !important;
            width: 100% !important;
        }

        .nk-sidebar.adaptive-sidebar.is-compact .sidebar-logout-link {
            margin: 0 auto !important;
            justify-content: center !important;
            width: 44px !important;
            height: 44px !important;
            padding: 0 !important;
        }
    }

    /* ==========================================================================
       FLOATING COMPACT SIDEBAR TOOLTIP (Title + Description, Dual-Theme)
       ========================================================================== */
    .sidebar-compact-tooltip {
        position: fixed;
        top: 0;
        left: 0;
        z-index: 10060;
        pointer-events: none;
        max-width: 270px;
        min-width: 170px;
        padding: 10px 14px;
        border-radius: 12px;
        background: #ffffff;
        color: #0f172a;
        border: 1px solid #e2e8f0;
        box-shadow: 0 12px 30px rgba(15, 23, 42, 0.14), 0 4px 10px rgba(15, 23, 42, 0.06);
        opacity: 0;
        transform: translate3d(-6px, -50%, 0) scale(0.96);
        transition: opacity 0.16s ease, transform 0.18s cubic-bezier(0.22, 1, 0.36, 1);
        visibility: hidden;
    }

    .sidebar-compact-tooltip.is-visible {
        opacity: 1;
        transform: translate3d(0, -50%, 0) scale(1);
        visibility: visible;
    }

    .sidebar-compact-tooltip::before {
        content: "";
        position: absolute;
        left: -6px;
        top: 50%;
        width: 10px;
        height: 10px;
        background: #ffffff;
        border-left: 1px solid #e2e8f0;
        border-bottom: 1px solid #e2e8f0;
        transform: translateY(-50%) rotate(45deg);
    }

    .sidebar-compact-tooltip-head {
        display: flex;
        align-items: center;
        gap: 7px;
        margin-bottom: 2px;
    }

    .sidebar-compact-tooltip-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: var(--tt-accent, #4f46e5);
        flex-shrink: 0;
        box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.16);
    }

    .sidebar-compact-tooltip-title {
        font-size: 13px;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.3;
    }

    .sidebar-compact-tooltip-badge {
        margin-left: auto;
        font-size: 10px;
        font-weight: 700;
        padding: 1.5px 7px;
        border-radius: 999px;
        background: rgba(79, 70, 229, 0.12);
        color: #4f46e5;
    }

    .sidebar-compact-tooltip-desc {
        font-size: 11.5px;
        line-height: 1.4;
        color: #64748b;
        margin-top: 3px;
        padding-left: 15px;
    }

    .dark-mode .sidebar-compact-tooltip,
    [data-theme="dark"] .sidebar-compact-tooltip,
    [data-bs-theme="dark"] .sidebar-compact-tooltip,
    html.dark-mode .sidebar-compact-tooltip,
    body.dark-mode .sidebar-compact-tooltip {
        background: #141c26 !important;
        color: #f1f5f9 !important;
        border-color: #263950 !important;
        box-shadow: 0 14px 34px rgba(0, 0, 0, 0.48), 0 4px 12px rgba(0, 0, 0, 0.3) !important;
    }

    .dark-mode .sidebar-compact-tooltip::before,
    [data-theme="dark"] .sidebar-compact-tooltip::before,
    [data-bs-theme="dark"] .sidebar-compact-tooltip::before,
    html.dark-mode .sidebar-compact-tooltip::before,
    body.dark-mode .sidebar-compact-tooltip::before {
        background: #141c26 !important;
        border-left-color: #263950 !important;
        border-bottom-color: #263950 !important;
    }

    .dark-mode .sidebar-compact-tooltip-title,
    [data-theme="dark"] .sidebar-compact-tooltip-title,
    [data-bs-theme="dark"] .sidebar-compact-tooltip-title,
    html.dark-mode .sidebar-compact-tooltip-title,
    body.dark-mode .sidebar-compact-tooltip-title {
        color: #f1f5f9 !important;
    }

    .dark-mode .sidebar-compact-tooltip-desc,
    [data-theme="dark"] .sidebar-compact-tooltip-desc,
    [data-bs-theme="dark"] .sidebar-compact-tooltip-desc,
    html.dark-mode .sidebar-compact-tooltip-desc,
    body.dark-mode .sidebar-compact-tooltip-desc {
        color: #94a3b8 !important;
    }

    .dark-mode .sidebar-compact-tooltip-badge,
    [data-theme="dark"] .sidebar-compact-tooltip-badge,
    [data-bs-theme="dark"] .sidebar-compact-tooltip-badge,
    html.dark-mode .sidebar-compact-tooltip-badge,
    body.dark-mode .sidebar-compact-tooltip-badge {
        background: rgba(129, 140, 248, 0.2) !important;
        color: #a5b4fc !important;
    }

    /* Logout Action Row */
    .sidebar-logout-wrap {
        border-top: 1px solid var(--sb-border);
    }

    .sidebar-logout-link:hover {
        background-color: rgba(239, 68, 68, 0.08) !important;
    }
</style>

<!-- Client-Side Instant Menu Search Script -->
<script @nonce>
    (function () {
        function initSidebarSearch() {
            var searchInput = document.getElementById('sidebarMenuSearchInput');
            var clearBtn = document.getElementById('sidebarSearchClearBtn');
            var emptyAlert = document.getElementById('sidebarSearchEmptyAlert');
            var navList = document.getElementById('sidebarMenuNavList');

            if (!searchInput || !navList) {
                return;
            }

            // Keyboard Shortcut Listener: ⌘K / Ctrl+K
            document.addEventListener('keydown', function (e) {
                if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
                    e.preventDefault();
                    searchInput.focus();
                    searchInput.select();
                } else if (e.key === 'Escape' && document.activeElement === searchInput) {
                    searchInput.value = '';
                    handleSearchFilter('');
                    searchInput.blur();
                }
            });

            // Input Event Listener
            searchInput.addEventListener('input', function () {
                var query = this.value.trim().toLowerCase();
                handleSearchFilter(query);
            });

            // Clear Button Listener
            if (clearBtn) {
                clearBtn.addEventListener('click', function () {
                    searchInput.value = '';
                    handleSearchFilter('');
                    searchInput.focus();
                });
            }

            function handleSearchFilter(query) {
                var menuItems = navList.querySelectorAll('.nk-menu-item:not(.sidebar-logout-wrap)');
                var headings = navList.querySelectorAll('.nk-menu-heading');

                if (!query) {
                    // Reset to normal state
                    if (clearBtn) clearBtn.classList.add('d-none');
                    if (emptyAlert) emptyAlert.classList.add('d-none');

                    var isExpandAllActive = false;
                    try {
                        isExpandAllActive = localStorage.getItem('app_sidebar_expand_all') === 'true';
                    } catch (e) {}

                    menuItems.forEach(function (item) {
                        item.style.display = '';
                        var sub = item.querySelector('.nk-menu-sub');
                        if (sub) {
                            if (isExpandAllActive) {
                                item.classList.add('active');
                                sub.style.display = 'block';
                            } else {
                                if (!item.classList.contains('active') && !item.classList.contains('current-page')) {
                                    sub.style.display = 'none';
                                } else {
                                    sub.style.display = 'block';
                                }
                            }
                        }
                    });

                    headings.forEach(function (heading) {
                        heading.style.display = '';
                    });
                    return;
                }

                // Query active
                if (clearBtn) clearBtn.classList.remove('d-none');
                var visibleCount = 0;

                menuItems.forEach(function (item) {
                    // Cek jika child item
                    var isDirectChild = item.closest('.nk-menu-sub') !== null;
                    if (isDirectChild) {
                        var text = (item.getAttribute('data-menu-text') || item.textContent || '').toLowerCase();
                        if (text.includes(query)) {
                            item.style.display = '';
                            visibleCount++;
                        } else {
                            item.style.display = 'none';
                        }
                        return;
                    }

                    // Top-level item
                    var sub = item.querySelector('.nk-menu-sub');
                    if (sub) {
                        var subItems = sub.querySelectorAll('.nk-menu-item');
                        var anySubVisible = false;

                        subItems.forEach(function (childItem) {
                            var childText = (childItem.getAttribute('data-menu-text') || childItem.textContent || '').toLowerCase();
                            if (childText.includes(query)) {
                                childItem.style.display = '';
                                anySubVisible = true;
                                visibleCount++;
                            } else {
                                childItem.style.display = 'none';
                            }
                        });

                        var parentText = (item.getAttribute('data-menu-text') || item.textContent || '').toLowerCase();
                        if (anySubVisible || parentText.includes(query)) {
                            item.style.display = '';
                            sub.style.display = 'block';
                            if (!anySubVisible) {
                                subItems.forEach(function (ci) { ci.style.display = ''; });
                                visibleCount += subItems.length;
                            }
                        } else {
                            item.style.display = 'none';
                            sub.style.display = 'none';
                        }
                    } else {
                        var itemText = (item.getAttribute('data-menu-text') || item.textContent || '').toLowerCase();
                        if (itemText.includes(query)) {
                            item.style.display = '';
                            visibleCount++;
                        } else {
                            item.style.display = 'none';
                        }
                    }
                });

                // Update headings visibility
                headings.forEach(function (heading) {
                    var nextEl = heading.nextElementSibling;
                    var hasVisibleSibling = false;

                    while (nextEl && !nextEl.classList.contains('nk-menu-heading')) {
                        if (nextEl.classList.contains('nk-menu-item') && nextEl.style.display !== 'none' && !nextEl.classList.contains('sidebar-logout-wrap')) {
                            hasVisibleSibling = true;
                            break;
                        }
                        nextEl = nextEl.nextElementSibling;
                    }

                    heading.style.display = hasVisibleSibling ? '' : 'none';
                });

                // Show/hide empty alert
                if (emptyAlert) {
                    if (visibleCount === 0) {
                        emptyAlert.classList.remove('d-none');
                    } else {
                        emptyAlert.classList.add('d-none');
                    }
                }
            }
        }

        // Initialize on DOM ready and Livewire navigation
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initSidebarSearch);
        } else {
            initSidebarSearch();
        }

        document.addEventListener('livewire:navigated', initSidebarSearch);
    })();

    // Submenu Expand / Collapse All Toggle Controller
    (function () {
        var STORAGE_KEY = 'app_sidebar_expand_all';

        function initSidebarSubmenuToggle() {
            var toggleBtn = document.getElementById('sidebarExpandAllToggleBtn');
            var navList = document.getElementById('sidebarMenuNavList');
            var searchInput = document.getElementById('sidebarMenuSearchInput');

            if (!toggleBtn || !navList) return;

            function isExpandAll() {
                try {
                    return localStorage.getItem(STORAGE_KEY) === 'true';
                } catch (e) {
                    return false;
                }
            }

            function updateToggleButtonUI(expanded) {
                var icon = toggleBtn.querySelector('.expand-toggle-icon');
                var newTitle = expanded ? 'Tutup Semua Sub-Menu' : 'Buka Semua Sub-Menu';

                toggleBtn.setAttribute('aria-pressed', expanded ? 'true' : 'false');
                toggleBtn.setAttribute('aria-label', newTitle);
                toggleBtn.setAttribute('title', newTitle);

                if (expanded) {
                    toggleBtn.classList.add('is-expanded');
                    if (icon) {
                        icon.className = 'icon ni ni-unfold-less expand-toggle-icon';
                    }
                } else {
                    toggleBtn.classList.remove('is-expanded');
                    if (icon) {
                        icon.className = 'icon ni ni-unfold-more expand-toggle-icon';
                    }
                }

                // Update Bootstrap tooltip
                if (window.bootstrap && bootstrap.Tooltip) {
                    var tip = bootstrap.Tooltip.getInstance(toggleBtn);
                    if (tip) {
                        if (typeof tip.setContent === 'function') {
                            tip.setContent({ '.tooltip-inner': newTitle });
                        } else {
                            toggleBtn.setAttribute('data-bs-original-title', newTitle);
                        }
                    }
                }
            }

            function applySubmenuState(expanded) {
                var queryActive = searchInput && searchInput.value.trim().length > 0;
                if (queryActive) {
                    updateToggleButtonUI(expanded);
                    return;
                }

                var parentItems = navList.querySelectorAll('.nk-menu-item.has-sub');

                parentItems.forEach(function (parentItem) {
                    var subMenu = parentItem.querySelector('.nk-menu-sub');
                    if (!subMenu) return;

                    var isCurrentPage = parentItem.classList.contains('current-page') || 
                                        parentItem.querySelector('.nk-menu-item.current-page') !== null;

                    if (expanded) {
                        parentItem.classList.add('active');
                        subMenu.style.display = 'block';
                    } else {
                        if (!isCurrentPage) {
                            parentItem.classList.remove('active');
                            subMenu.style.display = 'none';
                        } else {
                            parentItem.classList.add('active');
                            subMenu.style.display = 'block';
                        }
                    }
                });

                updateToggleButtonUI(expanded);
            }

            // Click event listener
            toggleBtn.onclick = function (e) {
                e.preventDefault();
                var nextState = !isExpandAll();
                try {
                    localStorage.setItem(STORAGE_KEY, nextState ? 'true' : 'false');
                } catch (err) {}

                // Dismiss tooltip on click to avoid lingering overlay
                if (window.bootstrap && bootstrap.Tooltip) {
                    var tip = bootstrap.Tooltip.getInstance(toggleBtn);
                    if (tip) tip.hide();
                }

                applySubmenuState(nextState);
            };

            // Restore state on load / navigation
            applySubmenuState(isExpandAll());
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initSidebarSubmenuToggle);
        } else {
            initSidebarSubmenuToggle();
        }

        document.addEventListener('livewire:navigated', initSidebarSubmenuToggle);
    })();

    // Delegated click supervisor for multi-level sidebar submenus (Anti-Lockup & Livewire-proof)
    (function () {
        if (window._sidebarMenuToggleBound) return;
        window._sidebarMenuToggleBound = true;

        document.addEventListener('click', function (e) {
            var toggle = e.target.closest('.nk-menu-toggle');
            if (!toggle) return;

            var parent = toggle.closest('.nk-menu-item.has-sub');
            if (!parent) return;

            var subMenu = parent.querySelector(':scope > .nk-menu-sub');
            if (!subMenu) return;

            e.preventDefault();
            e.stopPropagation();

            var isDisplayed = subMenu.style.display === 'block' || 
                              (window.getComputedStyle(subMenu).display !== 'none' && subMenu.style.display !== 'none');
            var isOpen = parent.classList.contains('active') && isDisplayed;

            if (isOpen) {
                parent.classList.remove('active');
                if (typeof jQuery !== 'undefined') {
                    jQuery(subMenu).slideUp(250, function () {
                        subMenu.style.display = 'none';
                    });
                } else {
                    subMenu.style.display = 'none';
                }
            } else {
                parent.classList.add('active');
                if (typeof jQuery !== 'undefined') {
                    jQuery(subMenu).slideDown(250, function () {
                        subMenu.style.display = 'block';
                    });
                } else {
                    subMenu.style.display = 'block';
                }
            }
        }, true);
    })();
    /* Delegated click supervisor for Smart Navigation Confirmation links */
    (function () {
        if (window._smartNavClickSupervisorBound) return;
        window._smartNavClickSupervisorBound = true;

        document.addEventListener('click', function (e) {
            var smartLink = e.target.closest('[data-smart-nav="true"]');
            if (!smartLink) return;

            // Never trigger on parent accordion toggles
            if (smartLink.classList.contains('nk-menu-toggle')) {
                return;
            }

            e.preventDefault();
            e.stopPropagation();

            var rawPayload = smartLink.getAttribute('data-smart-nav-payload');
            if (rawPayload) {
                try {
                    var payload = JSON.parse(rawPayload);
                    window.dispatchEvent(new CustomEvent('open-smart-nav-modal', { detail: payload }));
                } catch (err) {
                    console.error('[SmartNav] Failed to parse payload:', err);
                }
            }
        }, false);
    })();

    /* Floating Rich Tooltip (Title + Description) for Compact Sidebar Mode */
    (function () {
        if (window._sidebarCompactTooltipBound) return;
        window._sidebarCompactTooltipBound = true;

        var tooltipEl = null;
        var activeTrigger = null;

        function ensureTooltip() {
            if (tooltipEl && document.body.contains(tooltipEl)) {
                return tooltipEl;
            }
            tooltipEl = document.createElement('div');
            tooltipEl.id = 'sidebarCompactTooltip';
            tooltipEl.className = 'sidebar-compact-tooltip';
            tooltipEl.setAttribute('role', 'tooltip');
            document.body.appendChild(tooltipEl);
            return tooltipEl;
        }

        function hideTooltip() {
            if (activeTrigger && activeTrigger.dataset && activeTrigger.dataset.savedTitle) {
                activeTrigger.setAttribute('title', activeTrigger.dataset.savedTitle);
                delete activeTrigger.dataset.savedTitle;
            }
            activeTrigger = null;
            if (tooltipEl) {
                tooltipEl.classList.remove('is-visible');
            }
        }

        function showTooltipFor(trigger) {
            var sidebar = trigger.closest('.nk-sidebar.adaptive-sidebar');
            if (!sidebar || !sidebar.classList.contains('is-compact') || window.innerWidth < 1200) {
                hideTooltip();
                return;
            }

            var labelEl = trigger.querySelector('.menu-label-text');
            var descEl = trigger.querySelector('.menu-desc-text');
            var badgeEl = trigger.querySelector('.nk-menu-badge');

            var title = (trigger.getAttribute('data-tooltip-title') || (labelEl ? labelEl.textContent : '') || trigger.getAttribute('title') || '').trim();
            var desc = (trigger.getAttribute('data-tooltip-desc') || (descEl ? descEl.textContent : '') || '').trim();
            var badge = badgeEl ? badgeEl.textContent.trim() : '';

            if (!title) {
                hideTooltip();
                return;
            }

            // Suppress native OS tooltip while showing custom rich tooltip
            if (trigger.hasAttribute('title')) {
                trigger.dataset.savedTitle = trigger.getAttribute('title');
                trigger.removeAttribute('title');
            }

            activeTrigger = trigger;
            var el = ensureTooltip();

            var accent = '';
            var pillarParent = trigger.closest('.nk-menu-item');
            if (pillarParent) {
                accent = window.getComputedStyle(pillarParent).getPropertyValue('--pillar-color').trim();
            }
            el.style.setProperty('--tt-accent', accent || '#4f46e5');

            el.innerHTML = '';
            var head = document.createElement('div');
            head.className = 'sidebar-compact-tooltip-head';

            var dot = document.createElement('span');
            dot.className = 'sidebar-compact-tooltip-dot';
            head.appendChild(dot);

            var titleSpan = document.createElement('span');
            titleSpan.className = 'sidebar-compact-tooltip-title';
            titleSpan.textContent = title;
            head.appendChild(titleSpan);

            if (badge && badge !== '0') {
                var badgeSpan = document.createElement('span');
                badgeSpan.className = 'sidebar-compact-tooltip-badge';
                badgeSpan.textContent = badge;
                head.appendChild(badgeSpan);
            }

            el.appendChild(head);

            if (desc) {
                var descDiv = document.createElement('div');
                descDiv.className = 'sidebar-compact-tooltip-desc';
                descDiv.textContent = desc;
                el.appendChild(descDiv);
            }

            var rect = trigger.getBoundingClientRect();
            var topPos = rect.top + (rect.height / 2);
            var clampedTop = Math.max(36, Math.min(window.innerHeight - 36, topPos));

            el.style.left = (rect.right + 14) + 'px';
            el.style.top = clampedTop + 'px';
            el.classList.add('is-visible');
        }

        document.addEventListener('mouseover', function (e) {
            var trigger = e.target.closest('.nk-sidebar.is-compact .nk-menu-link, .nk-sidebar.is-compact .sidebar-logout-link, .nk-sidebar.is-compact .sidebar-compact-toggle-btn');
            if (trigger) {
                if (trigger !== activeTrigger) {
                    showTooltipFor(trigger);
                }
            } else if (activeTrigger) {
                hideTooltip();
            }
        });

        document.addEventListener('mouseout', function (e) {
            if (!activeTrigger) return;
            var related = e.relatedTarget;
            if (!related || !activeTrigger.contains(related)) {
                hideTooltip();
            }
        });

        // If user clicks a parent submenu item while compact, un-collapse cleanly so submenu is accessible
        document.addEventListener('click', function (e) {
            var toggle = e.target.closest('.nk-sidebar.is-compact .nk-menu-toggle');
            if (!toggle) return;
            var sidebar = toggle.closest('.nk-sidebar.is-compact');
            if (sidebar) {
                sidebar.classList.remove('is-compact', 'has-hover');
                var compactBtn = sidebar.querySelector('.nk-nav-compact');
                if (compactBtn) {
                    compactBtn.classList.remove('compact-active');
                }
                hideTooltip();
            }
        }, true);

        window.addEventListener('scroll', hideTooltip, true);
        document.addEventListener('livewire:navigated', hideTooltip);
    })();
</script>
