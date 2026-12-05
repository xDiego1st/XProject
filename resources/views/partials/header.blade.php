<div class="nk-header nk-header-fixed is-light">
    <div class="container-fluid">
        <div class="nk-header-wrap">
            <div class="nk-menu-trigger ms-n1">
                <a href="#" class="nk-nav-compact nk-quick-nav-icon d-none d-xl-inline-flex"
                    data-target="sidebarMenu"
                    data-bs-toggle="tooltip"
                    data-bs-placement="bottom"
                    data-bs-title="Kecilkan atau lebarkan menu samping agar ruang kerja lebih lega"
                    title="Kecilkan atau lebarkan menu samping agar ruang kerja lebih lega">
                    <em class="icon ni ni-menu"></em>
                </a>
                <a href="#" class="nk-nav-toggle nk-quick-nav-icon d-xl-none"
                    data-target="sidebarMenu"
                    aria-label="Buka Menu Sidebar"
                    data-bs-toggle="tooltip"
                    data-bs-placement="bottom"
                    data-bs-title="Buka menu navigasi utama aplikasi"
                    title="Buka menu navigasi utama aplikasi">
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
            <div class="nk-header-search ms-3 ms-xxl-0">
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
                                            {{ $breadcrumb->title }}
                                        </a>
                                    @else
                                        <span class="breadcrumb-current">
                                            {{ $breadcrumb->title }}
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
                                            {{ $breadcrumb->title }}
                                        </a>
                                    @else
                                        <span class="breadcrumb-current">
                                            {{ $breadcrumb->title }}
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
                                    {{ $currentItem->title }}
                                </div>
                                @if ($totalItems > 1)
                                    <div class="breadcrumb-mobile-path">
                                        {{ $totalItems }} level{{ $totalItems > 1 ? 's' : '' }}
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
                                                            {{ $breadcrumb->title }}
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
                                                            {{ $breadcrumb->title }}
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

                    <li class="mr-2 d-none d-lg-block"
                        data-bs-toggle="tooltip"
                        data-bs-placement="bottom"
                        data-bs-title="Tanggal operasional sistem hari ini">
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
                            class="btn btn-sm btn-outline-light border rounded-pill px-2.5 py-1 d-inline-flex align-items-center gap-1.5 text-body"
                            data-open-command-palette="true"
                            data-bs-toggle="tooltip"
                            data-bs-placement="bottom"
                            data-bs-title="Buka Global Command Palette (Ctrl+K)"
                            aria-label="Global Command Palette">
                            <em class="icon ni ni-search fs-14px text-primary"></em>
                            <span class="d-none d-md-inline fs-11px fw-semibold">Cari</span>
                            <kbd class="d-none d-lg-inline fs-10px px-1 py-0 bg-light text-muted border rounded">⌘K</kbd>
                        </button>
                    </li>
                    @php
                        $currentAppLocale = app()->getLocale() === 'en' ? 'en' : 'id';
                        $nextAppLocale = $currentAppLocale === 'en' ? 'id' : 'en';
                    @endphp
                    <li class="header-right-item">
                        <form method="POST" action="{{ route('admin.account.locale.update') }}" class="d-inline">
                            @csrf
                            <input type="hidden" name="locale" value="{{ $nextAppLocale }}">
                            <button type="submit"
                                class="btn btn-xs btn-outline-secondary rounded-pill px-2 py-1 fw-bold fs-11px"
                                data-bs-toggle="tooltip"
                                data-bs-placement="bottom"
                                data-bs-title="Ganti bahasa antarmuka ke {{ strtoupper($nextAppLocale) }}"
                                aria-label="Ganti bahasa">
                                {{ strtoupper($currentAppLocale) }}
                            </button>
                        </form>
                    </li>
                    <livewire:notification-component />

                    <li class="header-right-item d-none d-md-block">
                        <button class="p-0 bg-transparent border-0 fullscreen-btn"
                            id="fullscreen-button"
                            aria-label="Fullscreen"
                            data-bs-toggle="tooltip"
                            data-bs-placement="bottom"
                            data-bs-title="Tampilkan halaman kerja dalam mode layar penuh (Fullscreen)"
                            title="Tampilkan halaman kerja dalam mode layar penuh (Fullscreen)">
                            <i class="material-symbols-outlined text-body">fullscreen</i>
                        </button>
                    </li>
                    <li class="header-right-item">
                        <div class="light-dark"
                            data-bs-toggle="tooltip"
                            data-bs-placement="bottom"
                            data-bs-title="Ganti tampilan warna layar antara Mode Terang (Light) dan Mode Gelap (Dark)">
                            <x-theme-toggle size="sm" id="switch-toggle" />
                        </div>
                    </li>
                    <li class="dropdown user-dropdown">
                        <a href="#" class="dropdown-toggle me-n1"
                            data-bs-toggle="dropdown"
                            data-tooltip="Buka menu profil saya, pengaturan keamanan akun, dan tombol keluar sesi"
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
                                                class="icon ni ni-user-alt"></em><span>View
                                                Profile</span></a></li>
                                    <li><a href="{{ route('admin.profile.show', ['tab' => 'security']) }}" wire:navigate><em
                                                class="icon ni ni-setting-alt"></em><span>Account
                                                Setting</span></a></li>
                                    <li><a href="{{ route('admin.profile.show', ['tab' => 'sessions']) }}" wire:navigate><em
                                                class="icon ni ni-activity-alt"></em><span>Login
                                                Activity</span></a></li>
                                    <li><a href="{{ route('admin.account.my-activity') }}" wire:navigate><em
                                                class="icon ni ni-history"></em><span>Aktivitas Saya</span></a></li>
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
                                                <em class="icon ni ni-signout"></em><span>Sign
                                                    out</span>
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
