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
                                data-csp-submit-closest-form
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
