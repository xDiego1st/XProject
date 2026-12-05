<div class="nk-header nk-header-fixed is-light">
    <div class="container-fluid">
        <div class="nk-header-wrap">
            <div class="nk-menu-trigger ms-n1">
                <a href="#" class="nk-nav-compact nk-quick-nav-icon d-none d-xl-inline-flex"
                    data-target="sidebarMenu"
                    data-bs-toggle="tooltip"
                    data-bs-placement="bottom"
                    data-bs-title="{{ __('navigation.header.toggle_sidebar_tooltip') }}"
                    title="{{ __('navigation.header.toggle_sidebar_tooltip') }}">
                    <em class="icon ni ni-menu"></em>
                </a>
                <a href="#" class="nk-nav-toggle nk-quick-nav-icon d-xl-none"
                    data-target="sidebarMenu"
                    aria-label="{{ __('navigation.header.open_sidebar_aria') }}"
                    data-bs-toggle="tooltip"
                    data-bs-placement="bottom"
                    data-bs-title="{{ __('navigation.header.open_sidebar_tooltip') }}"
                    title="{{ __('navigation.header.open_sidebar_tooltip') }}">
                    <em class="icon ni ni-menu"></em>
                </a>
            </div>
            {{-- <div class="nk-header-brand d-xl-none">
                <a href="/" class="logo-link">
                    <img class="logo-light logo-img" src="{{ asset('images/logo.png') }}" alt="logo">
                    <img class="logo-dark logo-img" src="{{ asset('images/logo.png') }}" alt="logo-dark">
                </a>
            </div><!-- .nk-header-brand --> --}}
            <!-- Breadcrumbs Container -->
            <div class="nk-header-search ms-1 ms-sm-2 ms-xxl-0">
                <nav class="breadcrumb-wrapper" aria-label="breadcrumb">
                    <!-- Desktop Version -->
                    <ol class="breadcrumb breadcrumb-desktop d-none d-lg-flex">
                        @if (isset($uuid))
                            @foreach (\Diglactic\Breadcrumbs\Breadcrumbs::generate(Route::currentRouteName(), $uuid) as $index => $breadcrumb)
                                <li class="breadcrumb-item {{ $loop->last ? 'active' : '' }}">
                                    @if ($breadcrumb->url && !$loop->last)
                                        <a href="{{ $breadcrumb->url }}" wire:navigate class="breadcrumb-link">
                                            <i class="icon ni ni-home-alt me-1"
                                                style="display: {{ $index === 0 ? 'inline' : 'none' }}"></i>
                                            {{ ui_trans($breadcrumb->title) }}
                                        </a>
                                    @else
                                        <span class="breadcrumb-current">
                                            {{ ui_trans($breadcrumb->title) }}
                                        </span>
                                    @endif
                                </li>
                            @endforeach
                        @else
                            @foreach (\Diglactic\Breadcrumbs\Breadcrumbs::generate() as $index => $breadcrumb)
                                <li class="breadcrumb-item {{ $loop->last ? 'active' : '' }}">
                                    @if ($breadcrumb->url && !$loop->last)
                                        <a href="{{ $breadcrumb->url }}" wire:navigate class="breadcrumb-link">
                                            <i class="icon ni ni-home-alt me-1"
                                                style="display: {{ $index === 0 ? 'inline' : 'none' }}"></i>
                                            {{ ui_trans($breadcrumb->title) }}
                                        </a>
                                    @else
                                        <span class="breadcrumb-current">
                                            {{ ui_trans($breadcrumb->title) }}
                                        </span>
                                    @endif
                                </li>
                            @endforeach
                        @endif
                    </ol>

                    <!-- Mobile Version -->
                    <div class="breadcrumb-mobile d-lg-none">
                        @if (isset($uuid))
                            @php
                                $breadcrumbs = \Diglactic\Breadcrumbs\Breadcrumbs::generate(
                                    Route::currentRouteName(),
                                    $uuid,
                                );
                                $totalItems = count($breadcrumbs);
                                $currentItem = $breadcrumbs->last();
                                $previousItem = $totalItems > 1 ? $breadcrumbs[$totalItems - 2] : null;
                            @endphp
                        @else
                            @php
                                $breadcrumbs = \Diglactic\Breadcrumbs\Breadcrumbs::generate();
                                $totalItems = count($breadcrumbs);
                                $currentItem = $breadcrumbs->last();
                                $previousItem = $totalItems > 1 ? $breadcrumbs[$totalItems - 2] : null;
                            @endphp
                        @endif

                        <div class="breadcrumb-mobile-content">
                            @if ($previousItem && $previousItem->url)
                                <a href="{{ $previousItem->url }}" wire:navigate class="breadcrumb-back-btn">
                                    <i class="icon ni ni-arrow-left"></i>
                                </a>
                            @endif

                            <div class="breadcrumb-mobile-info">
                                <div class="breadcrumb-mobile-current">
                                    {{ ui_trans($currentItem->title) }}
                                </div>
                                @if ($totalItems > 1)
                                    <div class="breadcrumb-mobile-path">
                                        {{ $totalItems }} {{ __('navigation.header.levels_suffix') }}
                                    </div>
                                @endif
                            </div>

                            @if ($totalItems > 2)
                                <button class="breadcrumb-menu-btn" type="button" data-bs-toggle="dropdown"
                                    aria-expanded="false">
                                    <i class="icon ni ni-more-v"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end breadcrumb-dropdown">
                                    @if (isset($uuid))
                                        @foreach (\Diglactic\Breadcrumbs\Breadcrumbs::generate(Route::currentRouteName(), $uuid) as $breadcrumb)
                                            @if (!$loop->last)
                                                <li>
                                                    @if ($breadcrumb->url)
                                                        <a class="dropdown-item" href="{{ $breadcrumb->url }}">
                                                            <i
                                                                class="icon ni ni-{{ $loop->first ? 'home-alt' : 'folder' }} me-2"></i>
                                                            {{ ui_trans($breadcrumb->title) }}
                                                        </a>
                                                    @endif
                                                </li>
                                            @endif
                                        @endforeach
                                    @else
                                        @foreach (\Diglactic\Breadcrumbs\Breadcrumbs::generate() as $breadcrumb)
                                            @if (!$loop->last)
                                                <li>
                                                    @if ($breadcrumb->url)
                                                        <a class="dropdown-item" href="{{ $breadcrumb->url }}">
                                                            <i
                                                                class="icon ni ni-{{ $loop->first ? 'home-alt' : 'folder' }} me-2"></i>
                                                            {{ ui_trans($breadcrumb->title) }}
                                                        </a>
                                                    @endif
                                                </li>
                                            @endif
                                        @endforeach
                                    @endif
                                </ul>
                            @endif
                        </div>
                    </div>
                </nav>
            </div>
            <div class="right-header-content">
                <ul
                    class="mb-0 nk-quick-nav d-flex align-items-center justify-content-center justify-content-sm-end ps-0 list-unstyled">

                    <li class="me-2 d-none d-lg-block"
                        data-bs-toggle="tooltip"
                        data-bs-placement="bottom"
                        data-bs-title="{{ __('navigation.header.operational_date_tooltip') }}">
                        <ul class="nk-quick-nav">
                            <div class="nk-news-icon">
                                <em class="icon ni ni-calender-date"></em>
                            </div>
                            <div class="user-name">
                                <p class="text-nowrap">{{ date_today() }}</p>
                            </div>
                        </ul>
                    </li>
                    <li class="header-right-item">
                        <button type="button"
                            class="btn btn-sm btn-outline-light border rounded-pill px-2 px-md-3 py-1 d-inline-flex align-items-center justify-content-center gap-1 text-body header-search-trigger-btn"
                            data-open-command-palette="true"
                            data-bs-toggle="tooltip"
                            data-bs-placement="bottom"
                            data-bs-title="{{ __('navigation.header.command_palette_tooltip') }}"
                            aria-label="{{ __('navigation.header.command_palette_tooltip') }}">
                            <em class="icon ni ni-search fs-14px text-primary"></em>
                            <span class="d-none d-md-inline fs-11px fw-semibold">{{ __('navigation.header.search_short') }}</span>
                            <kbd class="d-none d-lg-inline fs-10px px-1 py-0 bg-light text-muted border rounded">⌘K</kbd>
                        </button>
                    </li>
                    @php
                        $currentAppLocale = app()->getLocale() === 'en' ? 'en' : 'id';
                    @endphp
                    <li class="header-right-item dropdown d-none d-sm-inline-flex header-locale-topbar">
                        <button type="button"
                            class="btn btn-xs btn-outline-secondary rounded-pill px-2 py-1 fw-bold fs-11px d-inline-flex align-items-center gap-1 header-locale-trigger"
                            data-bs-toggle="dropdown"
                            data-bs-display="static"
                            aria-expanded="false"
                            title="{{ __('navigation.header.language_tooltip') }}"
                            aria-label="{{ __('common.locale.choose_language') }}">
                            <em class="icon ni ni-globe fs-12px"></em>
                            <span>{{ strtoupper($currentAppLocale) }}</span>
                            <em class="icon ni ni-chevron-down fs-10px opacity-75"></em>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end header-locale-dropdown py-1">
                            <div class="px-3 py-1 fs-11px text-muted fw-semibold border-bottom mb-1">
                                {{ __('common.locale.choose_language') }}
                            </div>
                            <form method="POST" action="{{ route('locale.switch') }}">
                                @csrf
                                <input type="hidden" name="locale" value="id">
                                <button type="submit"
                                    class="dropdown-item d-flex align-items-center justify-content-between gap-2 py-2 px-3 fs-13px {{ $currentAppLocale === 'id' ? 'active fw-semibold' : '' }}">
                                    <span>{{ __('common.locale.id_label') }}</span>
                                    @if ($currentAppLocale === 'id')
                                        <em class="icon ni ni-check text-primary fs-14px"></em>
                                    @endif
                                </button>
                            </form>
                            <form method="POST" action="{{ route('locale.switch') }}">
                                @csrf
                                <input type="hidden" name="locale" value="en">
                                <button type="submit"
                                    class="dropdown-item d-flex align-items-center justify-content-between gap-2 py-2 px-3 fs-13px {{ $currentAppLocale === 'en' ? 'active fw-semibold' : '' }}">
                                    <span>{{ __('common.locale.en_label') }}</span>
                                    @if ($currentAppLocale === 'en')
                                        <em class="icon ni ni-check text-primary fs-14px"></em>
                                    @endif
                                </button>
                            </form>
                        </div>
                    </li>
                    <livewire:notification-component />

                    <li class="header-right-item d-none d-lg-block">
                        <button class="p-0 bg-transparent border-0 fullscreen-btn"
                            id="fullscreen-button"
                            aria-label="Fullscreen"
                            data-bs-toggle="tooltip"
                            data-bs-placement="bottom"
                            data-bs-title="{{ __('navigation.header.fullscreen_tooltip') }}"
                            title="{{ __('navigation.header.fullscreen_tooltip') }}">
                            <i class="material-symbols-outlined text-body">fullscreen</i>
                        </button>
                    </li>
                    <li class="header-right-item">
                        <div class="light-dark"
                            data-bs-toggle="tooltip"
                            data-bs-placement="bottom"
                            data-bs-title="{{ __('navigation.header.theme_tooltip') }}">
                            <x-theme-toggle size="sm" id="switch-toggle" />
                        </div>
                    </li>
                    <li class="dropdown user-dropdown">
                        <a href="#" class="dropdown-toggle me-n1"
                            data-bs-toggle="dropdown"
                            data-tooltip="{{ __('navigation.header.user_menu_tooltip') }}"
                            data-bs-placement="bottom">
                            <div class="user-toggle">
                                <x-user-avatar />
                                <div class="user-info d-none d-xl-block">
                                    <div class="user-status">{{ strtoupper((string) ($user->role ?? ($user->roles->first()?->name ?? 'User'))) }}</div>
                                    <div class="user-name dropdown-indicator">{{ $user->name }}
                                    </div>
                                </div>
                            </div>
                        </a>
                        <div class="dropdown-menu dropdown-menu-md dropdown-menu-end">
                            <div class="dropdown-inner user-card-wrap bg-lighter">
                                <div class="user-card">
                                    <x-user-avatar />
                                    <div class="user-info">
                                        <span class="lead-text">{{ $user->name }}</span>
                                        {{-- <span class="sub-text">{{ Auth::user()->email }}</span> --}}
                                        <span class="sub-text">{{ Auth::user()->username }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="dropdown-inner">
                                <ul class="link-list">
                                    <li><a href="{{ route('admin.profile.show', ['tab' => 'profile']) }}" wire:navigate><em
                                                class="icon ni ni-user-alt"></em><span>{{ __('navigation.header.view_profile') }}</span></a></li>
                                    <li><a href="{{ route('admin.profile.show', ['tab' => 'security']) }}" wire:navigate><em
                                                class="icon ni ni-setting-alt"></em><span>{{ __('navigation.header.account_settings') }}</span></a></li>
                                    <li><a href="{{ route('admin.profile.show', ['tab' => 'sessions']) }}" wire:navigate><em
                                                class="icon ni ni-activity-alt"></em><span>{{ __('navigation.header.login_activity') }}</span></a></li>
                                    <li><a href="{{ route('admin.account.my-activity') }}" wire:navigate><em
                                                class="icon ni ni-history"></em><span>{{ __('navigation.header.my_activity') }}</span></a></li>
                                    <li class="d-sm-none border-top mt-1 pt-1">
                                        <form method="POST" action="{{ route('locale.switch') }}">
                                            @csrf
                                            <input type="hidden" name="locale" value="id">
                                            <a href="#" data-csp-submit-closest-form role="button" class="d-flex align-items-center justify-content-between {{ $currentAppLocale === 'id' ? 'text-primary fw-semibold' : '' }}">
                                                <span><em class="icon ni ni-globe"></em>{{ __('common.locale.id_label') }}</span>
                                                @if ($currentAppLocale === 'id')
                                                    <em class="icon ni ni-check text-primary"></em>
                                                @endif
                                            </a>
                                        </form>
                                    </li>
                                    <li class="d-sm-none">
                                        <form method="POST" action="{{ route('locale.switch') }}">
                                            @csrf
                                            <input type="hidden" name="locale" value="en">
                                            <a href="#" data-csp-submit-closest-form role="button" class="d-flex align-items-center justify-content-between {{ $currentAppLocale === 'en' ? 'text-primary fw-semibold' : '' }}">
                                                <span><em class="icon ni ni-globe"></em>{{ __('common.locale.en_label') }}</span>
                                                @if ($currentAppLocale === 'en')
                                                    <em class="icon ni ni-check text-primary"></em>
                                                @endif
                                            </a>
                                        </form>
                                    </li>
                                </ul>
                            </div>
                            <div class="dropdown-inner">
                                <ul class="link-list">
                                    <li>
                                        <form method="POST" action="{{ route('logout') }}">
                                            @csrf
                                            <a href="{{ route('logout') }}"
                                                data-csp-submit-closest-form
                                                role="button">
                                                <em class="icon ni ni-signout"></em><span>{{ __('navigation.header.sign_out') }}</span>
                                            </a>
                                        </form>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </li>

                </ul>
            </div>
        </div><!-- .nk-header-wrap -->
    </div><!-- .container-fliud -->
</div>
