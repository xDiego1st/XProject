@php
    $isOnline = $targetUser->last_seen && \Carbon\Carbon::parse($targetUser->last_seen)->diffInMinutes(now()) <= 5;
    $userPhone = $targetUser->phone_e164 ?? $targetUser->phone;
    $roleMeta = $targetUser->role_meta;
    $allPermissions = $targetUser->getAllPermissions();
@endphp

<div class="container-fluid" wire:init="loadDataInit">


    <div class="nk-content-inner">
        <div class="nk-content-body">

            <!-- Breadcrumb & Top Bar -->
            <div class="nk-block-head nk-block-head-sm mb-3">
                <div class="nk-block-between g-3 flex-wrap align-items-center">
                    <div class="nk-block-head-content">
                        <nav aria-label="breadcrumb">
                            <ol class="breadcrumb breadcrumb-arrow mb-1">
                                <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"
                                        class="text-soft">Dashboard</a></li>
                                <li class="breadcrumb-item"><a
                                        href="{{ route('admin.users.index', ['role' => $targetUser->roles->first()?->name ?? 'all']) }}"
                                        class="text-soft">Daftar Akun</a></li>
                                <li class="breadcrumb-item active text-dark fw-bold" aria-current="page">Cockpit Profil
                                </li>
                            </ol>
                        </nav>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <h4 class="nk-block-title page-title text-dark fw-bold fs-20px mb-0">
                                Cockpit Pengguna: <span class="text-indigo">{{ $targetUser->name }}</span>
                            </h4>
                            <x-custom.tooltip-hint text="Pusat informasi lengkap profil pengguna, pengaturan keamanan akun, riwayat perangkat login, serta catatan aktivitas sistem." />
                        </div>
                    </div>
                    <div class="nk-block-head-content">
                        <div class="d-flex align-items-center gap-2">
                            <a href="{{ route('admin.users.index', ['role' => $targetUser->roles->first()?->name ?? 'all']) }}"
                                class="btn cockpit-back-btn shadow-sm rounded-3"
                                data-bs-toggle="tooltip"
                                data-bs-placement="bottom"
                                data-bs-title="Kembali ke daftar seluruh akun pengguna">
                                <em class="icon ni ni-arrow-left me-1"></em><span class="fw-semibold">Daftar Akun</span>
                            </a>
                            @if (auth()->user()->canManage($targetUser))
                                <button type="button"
                                    wire:click="openUserModal"
                                    wire:loading.attr="disabled"
                                    wire:target="openUserModal"
                                    class="btn btn-primary shadow-sm rounded-3 fw-semibold"
                                    style="background: linear-gradient(135deg, #6366f1, #4338ca); border-color: #4338ca;"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="bottom"
                                    data-bs-title="Ubah biodata, alamat email, nomor telepon, atau status aktif akun ini">
                                    <span wire:loading.remove wire:target="openUserModal">
                                        <em class="icon ni ni-edit-fill me-1"></em><span>Edit Akun</span>
                                    </span>
                                    <span wire:loading wire:target="openUserModal" style="display: none;">
                                        <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span><span>Membuka...</span>
                                    </span>
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Hero User Profile Cockpit Banner -->
            <div class="user-hero-card p-3 p-sm-4 mb-4">
                <div class="row g-4 align-items-center position-relative" style="z-index: 2;">
                    <div class="col-xxl-7 col-xl-6 col-lg-12">
                        <div class="d-flex align-items-center flex-wrap flex-sm-nowrap gap-4">
                            <!-- Avatar with Online Pulse Status -->
                            <div class="user-hero-avatar-wrap flex-shrink-0">
                                @if ($targetUser->profile_photo_path)
                                    <img src="{{ $targetUser->profile_photo_url }}" alt="{{ $targetUser->name }}"
                                        class="user-hero-avatar">
                                @else
                                    <div class="user-hero-avatar-initials">
                                        {{ strtoupper(substr($targetUser->name ?? 'U', 0, 2)) }}
                                    </div>
                                @endif
                                <span class="user-hero-status-dot {{ $isOnline ? 'online' : 'offline' }}"
                                    title="{{ $isOnline ? 'Pengguna sedang Online saat ini' : 'Offline' }}"></span>
                            </div>

                            <!-- Name, Username, Role, Status, Contact Strip -->
                            <div class="flex-grow-1">
                                <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                    <h3 class="mb-0 user-hero-name">{{ $targetUser->name }}</h3>
                                    <!-- Role Badge -->
                                    <span
                                        class="badge rounded-pill px-3 py-1 fs-11px fw-bold d-inline-flex align-items-center gap-1"
                                        style="{{ $roleMeta['gradient'] ?? 'background: #64748b; color: #fff;' }}">
                                        <em class="icon ni {{ $roleMeta['icon'] ?? 'ni-user' }}"></em>
                                        <span>{{ $roleMeta['label'] ?? ($targetUser->role_name ?? 'User') }}</span>
                                    </span>
                                    <!-- Status Account Badge -->
                                    @if ($targetUser->status_account == 1 || $targetUser->is_active)
                                        <span class="badge rounded-pill px-3 py-1 fs-11px fw-bold"
                                            style="background: rgba(16, 185, 129, 0.12); color: #059669; border: 1px solid rgba(16, 185, 129, 0.25);">
                                            <em class="icon ni ni-check-circle me-1"></em>Aktif
                                        </span>
                                    @else
                                        <span class="badge rounded-pill px-3 py-1 fs-11px fw-bold"
                                            style="background: rgba(239, 68, 68, 0.12); color: #dc2626; border: 1px solid rgba(239, 68, 68, 0.25);">
                                            <em class="icon ni ni-cross-circle me-1"></em>Non-Aktif
                                        </span>
                                    @endif
                                </div>

                                <div class="d-flex align-items-center gap-2 flex-wrap mb-2 fs-13px">
                                    <span class="user-hero-username-badge"
                                        title="Username: {{ $targetUser->username }}">
                                        <span class="at-icon">&#64;</span><span>{{ $targetUser->username }}</span>
                                    </span>
                                    <span class="badge rounded-pill px-2 py-1 text-break"
                                        style="background: rgba(14, 165, 233, 0.12); color: #0284c7; border: 1px solid rgba(14, 165, 233, 0.25); max-width: 100%; white-space: normal;">
                                        <em class="icon ni ni-mail text-info me-1"></em>{{ $targetUser->email }}
                                    </span>
                                    @if ($userPhone)
                                        <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $userPhone) }}"
                                            target="_blank" class="badge rounded-pill px-2 py-1 text-decoration-none"
                                            style="background: rgba(16, 185, 129, 0.12); color: #059669; border: 1px solid rgba(16, 185, 129, 0.25);"
                                            title="Kirim Chat WhatsApp">
                                            <em class="icon ni ni-whatsapp text-success me-1"></em>{{ $userPhone }}
                                        </a>
                                    @endif
                                </div>

                                <div class="d-flex align-items-center gap-2 flex-wrap fs-12px">
                                    <span class="badge rounded-pill px-2.5 py-1 fw-medium cockpit-meta-pill-slate"
                                        data-bs-toggle="tooltip"
                                        data-bs-title="Tanggal pertama kali akun pengguna ini didaftarkan di sistem">
                                        <em class="icon ni ni-calendar text-indigo me-1"></em>Terdaftar:
                                        {{ $targetUser->created_at ? $targetUser->created_at->translatedFormat('d M Y') : '-' }}
                                    </span>
                                    <span class="badge rounded-pill px-2.5 py-1 fw-medium cockpit-meta-pill-amber"
                                        data-bs-toggle="tooltip"
                                        data-bs-title="Waktu terakhir pengguna ini terpantau membuka halaman aplikasi">
                                        <em class="icon ni ni-clock text-warning me-1"></em>Sesi Terakhir:
                                        @if ($targetUser->last_seen)
                                            {{ \Carbon\Carbon::parse($targetUser->last_seen)->diffForHumans() }}
                                        @else
                                            Belum pernah
                                        @endif
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Fast Stat Metric Pills -->
                    <div class="col-xxl-5 col-xl-6 col-lg-12">
                        <div class="row g-2 justify-content-xl-end align-items-stretch">
                            <!-- Metric 1: 2FA -->
                            <div class="col-sm-4 col-6 d-flex">
                                <div class="user-hero-stat-card stat-2fa w-100">
                                    <div class="user-hero-stat-icon"
                                        style="background: {{ $targetUser->two_factor_secret ? 'linear-gradient(135deg, #10b981, #059669)' : 'linear-gradient(135deg, #f59e0b, #d97706)' }}; box-shadow: 0 4px 12px {{ $targetUser->two_factor_secret ? 'rgba(16, 185, 129, 0.35)' : 'rgba(245, 158, 11, 0.35)' }};">
                                        <em
                                            class="icon ni {{ $targetUser->two_factor_secret ? 'ni-shield-check' : 'ni-shield-off' }}"></em>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="user-stat-val text-nowrap d-flex align-items-center"
                                            style="min-height: 22px;">
                                            @if ($targetUser->two_factor_secret)
                                                <span
                                                    class="badge rounded-pill px-2.5 py-0.5 fs-11px fw-bold text-nowrap"
                                                    style="background: rgba(16, 185, 129, 0.15); color: #059669; border: 1px solid rgba(16, 185, 129, 0.3); white-space: nowrap;">
                                                    Aktif
                                                </span>
                                            @else
                                                <span
                                                    class="badge rounded-pill px-2.5 py-0.5 fs-11px fw-bold text-nowrap"
                                                    style="background: rgba(245, 158, 11, 0.15); color: #d97706; border: 1px solid rgba(245, 158, 11, 0.3); white-space: nowrap;">
                                                    Non-Aktif
                                                </span>
                                            @endif
                                        </div>
                                        <div class="user-stat-lbl text-nowrap d-inline-flex align-items-center gap-1">
                                            <span>Status 2FA</span>
                                            <x-custom.tooltip-hint text="Pengaman ganda (Two-Factor Authentication) yang mewajibkan kode OTP dari aplikasi ponsel saat pengguna masuk." />
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Metric 2: Login Sessions -->
                            <div class="col-sm-4 col-6 d-flex">
                                <div class="user-hero-stat-card stat-sessions w-100">
                                    <div class="user-hero-stat-icon"
                                        style="background: linear-gradient(135deg, #6366f1, #4f46e5); box-shadow: 0 4px 12px rgba(99, 102, 241, 0.35);">
                                        <em class="icon ni ni-activity-round"></em>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="user-stat-val text-nowrap d-flex align-items-center"
                                            style="min-height: 22px; font-size: 16px; font-weight: 800; color: #4f46e5;">
                                            {{ number_format($loginHistoryCount) }}
                                        </div>
                                        <div class="user-stat-lbl text-nowrap d-inline-flex align-items-center gap-1">
                                            <span>Total Sesi</span>
                                            <x-custom.tooltip-hint text="Jumlah keseluruhan riwayat masuk (login) akun ini yang tercatat di buku audit keamanan." />
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Metric 3: Audit Trail -->
                            <div class="col-sm-4 col-12 d-flex">
                                <div class="user-hero-stat-card stat-audit w-100">
                                    <div class="user-hero-stat-icon"
                                        style="background: linear-gradient(135deg, #8b5cf6, #7c3aed); box-shadow: 0 4px 12px rgba(139, 92, 246, 0.35);">
                                        <em class="icon ni ni-history"></em>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="user-stat-val text-nowrap d-flex align-items-center"
                                            style="min-height: 22px; font-size: 16px; font-weight: 800; color: #7c3aed;">
                                            {{ number_format($auditTrailCount) }}
                                        </div>
                                        <div class="user-stat-lbl text-nowrap d-inline-flex align-items-center gap-1">
                                            <span>Audit Log</span>
                                            <x-custom.tooltip-hint text="Jumlah rekam jejak tindakan atau perubahan data yang pernah dilakukan oleh akun ini." />
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabbed Content Section -->
            <div x-data="{ activeTab: 'profile' }" x-cloak>
                <!-- Navigation Tabs -->
                <x-custom.tabs.scrollable-nav id="userDetailTabs" card-class="mb-4">
                    <x-custom.tabs.tab-pill
                        alpine-active="activeTab === 'profile'"
                        @click="activeTab = 'profile'"
                        icon="ni-user-circle-fill"
                        title="Profil & Identitas"
                        theme="indigo"
                        data-bs-toggle="tooltip"
                        data-bs-placement="bottom"
                        data-bs-title="Lihat biodata lengkap, email, nomor kontak, dan alamat pengguna" />
                    <x-custom.tabs.tab-pill
                        alpine-active="activeTab === 'security'"
                        @click="activeTab = 'security'"
                        icon="ni-shield-check-fill"
                        icon-color="text-success"
                        title="Akses & Keamanan"
                        theme="emerald"
                        data-bs-toggle="tooltip"
                        data-bs-placement="bottom"
                        data-bs-title="Kelola peran sistem (RBAC), daftar izin modul, proteksi 2FA, dan tindakan darurat admin" />
                    <x-custom.tabs.tab-pill
                        alpine-active="activeTab === 'login_history'"
                        @click="activeTab = 'login_history'"
                        icon="ni-activity-round"
                        icon-color="text-info"
                        title="Riwayat Login"
                        :count="$loginHistoryCount"
                        theme="cyan"
                        data-bs-toggle="tooltip"
                        data-bs-placement="bottom"
                        data-bs-title="Pantau daftar waktu masuk, alamat IP jaringan, dan perangkat yang digunakan" />
                    <x-custom.tabs.tab-pill
                        alpine-active="activeTab === 'audit_trail'"
                        @click="activeTab = 'audit_trail'"
                        icon="ni-history"
                        icon-color="text-purple"
                        title="Audit Trail"
                        :count="$auditTrailCount"
                        theme="purple"
                        data-bs-toggle="tooltip"
                        data-bs-placement="bottom"
                        data-bs-title="Telusuri rekaman perubahan data yang pernah dilakukan oleh pengguna ini" />
                </x-custom.tabs.scrollable-nav>

                <!-- TAB 1: Profil & Identitas -->
                <div x-show="activeTab === 'profile'" x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 transform scale-98"
                    x-transition:enter-end="opacity-100 transform scale-100">
                    <div class="row g-4">
                        <!-- Card 1: Informasi Akun & Kontak -->
                        <div class="col-lg-6">
                            <div class="cockpit-info-card h-100">
                                <div
                                    class="card-header-bar header-primary border-bottom d-flex align-items-center justify-content-between">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="card-header-icon"
                                            style="background: linear-gradient(135deg, #6366f1, #4f46e5); box-shadow: 0 3px 8px rgba(99, 102, 241, 0.3);">
                                            <em class="icon ni ni-account-setting"></em>
                                        </div>
                                        <div>
                                            <h6 class="mb-0 fw-bold text-dark fs-15px">Informasi Akun & Kontak</h6>
                                            <span class="text-muted fs-11px">Kredensial dan data komunikasi
                                                pengguna</span>
                                        </div>
                                    </div>
                                    @if (auth()->user()->canManage($targetUser))
                                        <button type="button"
                                            wire:click="openUserModal"
                                            wire:loading.attr="disabled"
                                            wire:target="openUserModal"
                                            class="btn btn-sm btn-outline-primary py-1 px-3 rounded-pill fw-semibold"
                                            data-bs-toggle="tooltip"
                                            data-bs-title="Ubah informasi profil dan kontak akun ini">
                                            <span wire:loading.remove wire:target="openUserModal">
                                                <em class="icon ni ni-edit me-1"></em>Ubah
                                            </span>
                                            <span wire:loading wire:target="openUserModal" style="display: none;">
                                                <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Membuka...
                                            </span>
                                        </button>
                                    @endif
                                </div>
                                <div>
                                    <div class="info-row">
                                        <div class="info-label">
                                            <span class="info-icon-badge badge-icon-primary">
                                                <em class="icon ni ni-user"></em>
                                            </span>
                                            <span>Nama Lengkap</span>
                                        </div>
                                        <div class="info-value fw-bold text-dark fs-14px">
                                            {{ $targetUser->name ?? '-' }}</div>
                                    </div>
                                    <div class="info-row">
                                        <div class="info-label">
                                            <span class="info-icon-badge badge-icon-purple">
                                                <em class="icon ni ni-at"></em>
                                            </span>
                                            <span>Username</span>
                                        </div>
                                        <div class="info-value">
                                            <span class="user-card-username-badge"
                                                title="Username: {{ $targetUser->username }}">
                                                <span
                                                    class="at-icon">&#64;</span><span>{{ $targetUser->username }}</span>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="info-row">
                                        <div class="info-label">
                                            <span class="info-icon-badge badge-icon-info">
                                                <em class="icon ni ni-mail"></em>
                                            </span>
                                            <span>Alamat Email</span>
                                        </div>
                                        <div class="info-value">
                                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                                <span class="fw-semibold text-dark">{{ $targetUser->email }}</span>
                                                @if ($targetUser->email_verified_at)
                                                    <span class="badge rounded-pill px-2 py-0 fs-11px fw-bold"
                                                        style="background: rgba(16, 185, 129, 0.12); color: #059669; border: 1px solid rgba(16, 185, 129, 0.25);"
                                                        title="Terverifikasi pada {{ $targetUser->email_verified_at->format('d M Y, H:i') }}">
                                                        <em class="icon ni ni-check-circle me-1"></em>Terverifikasi
                                                    </span>
                                                @else
                                                    <span class="badge rounded-pill px-2 py-0 fs-11px fw-semibold"
                                                        style="background: rgba(245, 158, 11, 0.12); color: #d97706; border: 1px solid rgba(245, 158, 11, 0.25);">
                                                        <em class="icon ni ni-alert-circle me-1"></em>Belum Verifikasi
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                    <div class="info-row">
                                        <div class="info-label">
                                            <span class="info-icon-badge badge-icon-success">
                                                <em class="icon ni ni-call"></em>
                                            </span>
                                            <span>No. WhatsApp / HP</span>
                                        </div>
                                        <div class="info-value">
                                            @if ($userPhone)
                                                <div class="d-flex align-items-center gap-2">
                                                    <span class="fw-bold text-dark">{{ $userPhone }}</span>
                                                    <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $userPhone) }}"
                                                        target="_blank"
                                                        class="btn btn-xs rounded-pill px-2 py-0 text-white"
                                                        style="background: #25D366; font-size: 11px;">
                                                        <em class="icon ni ni-whatsapp me-1"></em>Chat WA
                                                    </a>
                                                </div>
                                            @else
                                                <span class="text-muted fst-italic">Belum diatur</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="info-row">
                                        <div class="info-label">
                                            <span class="info-icon-badge badge-icon-indigo">
                                                <em class="icon ni ni-shield"></em>
                                            </span>
                                            <span>Peran Sistem</span>
                                            <x-custom.tooltip-hint text="Jabatan hak akses pengguna di dalam aplikasi. Semakin tinggi angka level hirarki, semakin luas wewenang pengelolaannya." />
                                        </div>
                                        <div class="info-value">
                                            <span
                                                class="badge rounded-pill px-3 py-1 fs-11px fw-bold d-inline-flex align-items-center gap-1"
                                                style="{{ $roleMeta['gradient'] ?? 'background: #64748b; color: #fff;' }}">
                                                <em class="icon ni {{ $roleMeta['icon'] ?? 'ni-user' }}"></em>
                                                <span>{{ $roleMeta['label'] ?? ($targetUser->role_name ?? 'User') }}</span>
                                            </span>
                                            <span class="text-muted fs-11px ms-2">(Tingkat Hirarki: Level
                                                {{ $targetUser->highestRoleLevel() }})</span>
                                        </div>
                                    </div>
                                    <div class="info-row">
                                        <div class="info-label">
                                            <span class="info-icon-badge badge-icon-success">
                                                <em class="icon ni ni-check-circle"></em>
                                            </span>
                                            <span>Status Akun</span>
                                        </div>
                                        <div class="info-value">
                                            @if ($targetUser->status_account == 1 || $targetUser->is_active)
                                                <span class="badge rounded-pill px-3 py-1 fs-11px fw-bold"
                                                    style="background: rgba(16, 185, 129, 0.12); color: #059669; border: 1px solid rgba(16, 185, 129, 0.3);">
                                                    <em class="icon ni ni-check-circle-fill me-1"></em>Aktif (Dapat
                                                    Login)
                                                </span>
                                            @else
                                                <span class="badge rounded-pill px-3 py-1 fs-11px fw-bold"
                                                    style="background: rgba(239, 68, 68, 0.12); color: #dc2626; border: 1px solid rgba(239, 68, 68, 0.3);">
                                                    <em class="icon ni ni-cross-circle-fill me-1"></em>Non-Aktif
                                                    (Ditangguhkan)
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="info-row">
                                        <div class="info-label">
                                            <span class="info-icon-badge badge-icon-warning">
                                                <em class="icon ni ni-calendar"></em>
                                            </span>
                                            <span>Waktu Terdaftar</span>
                                        </div>
                                        <div class="info-value text-secondary">
                                            {{ $targetUser->created_at ? $targetUser->created_at->translatedFormat('d F Y, H:i:s') : '-' }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Card 2: Alamat & Status Keamanan Akun -->
                        <div class="col-lg-6">
                            <div class="cockpit-info-card h-100">
                                <div
                                    class="card-header-bar header-emerald border-bottom d-flex align-items-center justify-content-between">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="card-header-icon"
                                            style="background: linear-gradient(135deg, #10b981, #059669); box-shadow: 0 3px 8px rgba(16, 185, 129, 0.3);">
                                            <em class="icon ni ni-map-pin"></em>
                                        </div>
                                        <div>
                                            <h6 class="mb-0 fw-bold text-dark fs-15px">Informasi Alamat &amp; Kredensial</h6>
                                            <span class="text-muted fs-11px">Detail alamat kontak dan status verifikasi akun</span>
                                        </div>
                                    </div>
                                    <span class="badge rounded-pill px-3 py-1 fs-11px fw-semibold"
                                        style="background: linear-gradient(135deg, #0ea5e9, #0284c7); color: #fff;">
                                        Profil Pengguna
                                    </span>
                                </div>
                                <div>
                                    <div class="info-row">
                                        <div class="info-label">
                                            <span class="info-icon-badge badge-icon-success">
                                                <em class="icon ni ni-call"></em>
                                            </span>
                                            <span>Verifikasi Telepon</span>
                                        </div>
                                        <div class="info-value">
                                            @if ($targetUser->phone_verified_at)
                                                <span class="badge rounded-pill px-2 py-0 fs-11px fw-bold"
                                                    style="background: rgba(16, 185, 129, 0.12); color: #059669; border: 1px solid rgba(16, 185, 129, 0.25);">
                                                    <em class="icon ni ni-check-circle me-1"></em>Terverifikasi
                                                </span>
                                            @else
                                                <span class="text-muted fst-italic">Belum terverifikasi</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="info-row">
                                        <div class="info-label">
                                            <span class="info-icon-badge badge-icon-info">
                                                <em class="icon ni ni-lock"></em>
                                            </span>
                                            <span>Wajib Ganti Sandi</span>
                                            <x-custom.tooltip-hint text="Jika bernilai Ya, pengguna akan diminta membuat kata sandi baru sesaat setelah berhasil masuk." />
                                        </div>
                                        <div class="info-value">
                                            @if ($targetUser->must_change_password)
                                                <span class="badge rounded-pill px-2 py-0 fs-11px fw-bold"
                                                    style="background: rgba(245, 158, 11, 0.12); color: #d97706; border: 1px solid rgba(245, 158, 11, 0.25);">
                                                    Ya (Login Berikutnya)
                                                </span>
                                            @else
                                                <span class="text-muted">Tidak</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="info-row">
                                        <div class="info-label">
                                            <span class="info-icon-badge badge-icon-warning">
                                                <em class="icon ni ni-home-alt"></em>
                                            </span>
                                            <span>Alamat Lengkap</span>
                                        </div>
                                        <div class="info-value">
                                            {{ $targetUser->alamat ?: 'Belum ada data alamat terdaftar.' }}
                                        </div>
                                    </div>
                                    <div class="info-row">
                                        <div class="info-label">
                                            <span class="info-icon-badge badge-icon-slate">
                                                <em class="icon ni ni-file-text"></em>
                                            </span>
                                            <span>Keterangan Alamat</span>
                                        </div>
                                        <div class="info-value text-muted">
                                            {{ $targetUser->keterangan_alamat ?: '-' }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- TAB 2: Akses & Keamanan -->
                <div x-show="activeTab === 'security'" x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 transform scale-98"
                    x-transition:enter-end="opacity-100 transform scale-100" style="display: none;">
                    <div class="row g-4 mb-4">
                        <!-- Peran & Permissions -->
                        <div class="col-lg-6">
                            <div class="cockpit-info-card h-100">
                                <div
                                    class="card-header-bar header-purple border-bottom d-flex align-items-center justify-content-between">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="card-header-icon"
                                            style="background: linear-gradient(135deg, #a855f7, #7c3aed); box-shadow: 0 3px 8px rgba(168, 85, 247, 0.3);">
                                            <em class="icon ni ni-security"></em>
                                        </div>
                                        <div>
                                            <h6 class="mb-0 fw-bold text-dark fs-15px">Peran & Hak Akses Sistem</h6>
                                            <span class="text-muted fs-11px">Konfigurasi kewenangan dan izin
                                                modul</span>
                                        </div>
                                    </div>
                                    <span class="badge rounded-pill px-3 py-1 fs-11px fw-bold"
                                        style="background: linear-gradient(135deg, #6366f1, #4f46e5); color: #fff;">
                                        {{ $allPermissions->count() }} Hak Akses
                                    </span>
                                </div>
                                <div class="p-3">
                                    <!-- Role Spotlight Banner (Colorful Light Card) -->
                                    <div
                                        class="role-spotlight-card d-flex align-items-center justify-content-between flex-wrap gap-3 mb-3">
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0"
                                                style="width: 46px; height: 46px; {{ $roleMeta['gradient'] ?? 'background: linear-gradient(135deg, #6366f1, #4f46e5);' }} color: #fff; box-shadow: 0 4px 10px rgba(99, 102, 241, 0.3);">
                                                <em
                                                    class="icon ni {{ $roleMeta['icon'] ?? 'ni-shield-check' }} fs-20px"></em>
                                            </div>
                                            <div>
                                                <span
                                                    class="d-block text-primary fs-11px text-uppercase fw-bold tracking-wider">Role
                                                    Utama Pengguna</span>
                                                <span
                                                    class="fs-18px fw-bolder role-title text-dark">{{ $roleMeta['label'] ?? ($targetUser->role_name ?? '-') }}</span>
                                            </div>
                                        </div>
                                        <div class="text-sm-end">
                                            <span
                                                class="d-inline-flex align-items-center gap-1 text-muted fs-11px text-uppercase fw-bold tracking-wider mb-1">
                                                <span>Tingkat Level</span>
                                                <x-custom.tooltip-hint text="Tingkatan otoritas peran. Admin hanya dapat mengelola akun dengan level yang lebih rendah atau setara sesuai kebijakan." />
                                            </span>
                                            <div>
                                                <span class="badge rounded-pill px-3 py-1 fw-bold fs-12px shadow-sm cockpit-level-pill">
                                                    Level {{ $targetUser->highestRoleLevel() }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>

                                    <h6 class="fs-12px text-muted text-uppercase fw-bold mb-2 d-inline-flex align-items-center gap-1">
                                        <span>Daftar Izin & Hak Operasional (Permissions)</span>
                                        <x-custom.tooltip-hint text="Rincian kemampuan spesifik (seperti melihat, menambah, mengubah, atau menghapus data) yang diberikan kepada akun ini." />
                                    </h6>
                                    @if ($allPermissions->count() > 0)
                                        @php
                                            $permColors = [
                                                'background: rgba(99, 102, 241, 0.08); color: #4f46e5; border: 1px solid rgba(99, 102, 241, 0.25);',
                                                'background: rgba(14, 165, 233, 0.08); color: #0284c7; border: 1px solid rgba(14, 165, 233, 0.25);',
                                                'background: rgba(16, 185, 129, 0.08); color: #059669; border: 1px solid rgba(16, 185, 129, 0.25);',
                                                'background: rgba(245, 158, 11, 0.08); color: #d97706; border: 1px solid rgba(245, 158, 11, 0.25);',
                                                'background: rgba(168, 85, 247, 0.08); color: #7c3aed; border: 1px solid rgba(168, 85, 247, 0.25);',
                                            ];
                                        @endphp
                                        <div class="d-flex flex-wrap gap-2"
                                            style="max-height: 240px; overflow-y: auto;">
                                            @foreach ($allPermissions as $idx => $perm)
                                                <span class="badge rounded-pill px-3 py-1 fs-11px fw-semibold"
                                                    style="{{ $permColors[$idx % count($permColors)] }}">
                                                    <em class="icon ni ni-shield-check me-1"></em>{{ $perm->name }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @else
                                        <div class="alert alert-light text-muted fs-13px mb-0 border rounded-3">
                                            <em class="icon ni ni-info me-1 text-primary"></em>Peran ini belum memiliki
                                            hak akses kustom yang terdaftar atau mewarisi hak akses standar sistem.
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- Status Keamanan & Sesi -->
                        <div class="col-lg-6">
                            <div class="cockpit-info-card h-100">
                                <div
                                    class="card-header-bar header-amber border-bottom d-flex align-items-center justify-content-between">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="card-header-icon"
                                            style="background: linear-gradient(135deg, #f59e0b, #d97706); box-shadow: 0 3px 8px rgba(245, 158, 11, 0.3);">
                                            <em class="icon ni ni-lock-alt"></em>
                                        </div>
                                        <div>
                                            <h6 class="mb-0 fw-bold text-dark fs-15px">Status Keamanan & Sesi</h6>
                                            <span class="text-muted fs-11px">Autentikasi dua faktor dan log login
                                                aktif</span>
                                        </div>
                                    </div>
                                    <span class="badge rounded-pill px-3 py-1 fs-11px fw-bold"
                                        style="background: linear-gradient(135deg, #f59e0b, #d97706); color: #fff;">
                                        {{ $isOnline ? 'Online' : 'Offline' }}
                                    </span>
                                </div>
                                <div>
                                    <div class="info-row">
                                        <div class="info-label">
                                            <span class="info-icon-badge badge-icon-warning">
                                                <em class="icon ni ni-shield-star"></em>
                                            </span>
                                            <span>Proteksi 2FA</span>
                                            <x-custom.tooltip-hint text="Verifikasi dua langkah menggunakan kode 6 angka yang berganti setiap 30 detik di aplikasi Authenticator pengguna." />
                                        </div>
                                        <div class="info-value">
                                            @if ($targetUser->two_factor_secret)
                                                <div class="d-flex align-items-center justify-content-between">
                                                    <span class="badge rounded-pill px-3 py-1 fs-11px fw-bold"
                                                        style="background: rgba(16, 185, 129, 0.12); color: #059669; border: 1px solid rgba(16, 185, 129, 0.3);">
                                                        <em class="icon ni ni-check-circle-fill me-1"></em>Aktif &
                                                        Terproteksi
                                                    </span>
                                                    @if (auth()->user()->canManage($targetUser))
                                                        <button type="button"
                                                            @click="$confirmAction($wire, 'reset2FA', null, 'Yakin ingin mereset/menonaktifkan 2FA untuk pengguna ini? Pengguna akan dapat login tanpa kode OTP.', true)"
                                                            class="btn btn-xs btn-outline-danger py-0 px-2 rounded-pill fw-semibold">
                                                            Reset 2FA
                                                        </button>
                                                    @endif
                                                </div>
                                            @else
                                                <span class="badge rounded-pill px-3 py-1 fs-11px fw-semibold"
                                                    style="background: rgba(245, 158, 11, 0.12); color: #d97706; border: 1px solid rgba(245, 158, 11, 0.3);">
                                                    <em class="icon ni ni-alert-circle me-1"></em>Belum Diaktifkan
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="info-row">
                                        <div class="info-label">
                                            <span class="info-icon-badge badge-icon-success">
                                                <em class="icon ni ni-activity"></em>
                                            </span>
                                            <span>Keaktifan Sesi</span>
                                        </div>
                                        <div class="info-value">
                                            @if ($isOnline)
                                                <span class="status-session-badge is-online"
                                                    title="Pengguna sedang aktif (Online)">
                                                    <span class="status-session-dot"></span>
                                                    <span>Online Saat Ini</span>
                                                </span>
                                            @else
                                                <span class="status-session-badge is-offline"
                                                    title="Pengguna tidak aktif (Offline)">
                                                    <span class="status-session-dot"></span>
                                                    <span>Offline</span>
                                                </span>
                                                <span class="text-muted fs-12px ms-2">
                                                    ({{ $targetUser->last_seen ? \Carbon\Carbon::parse($targetUser->last_seen)->diffForHumans() : 'Belum pernah aktif' }})
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="info-row">
                                        <div class="info-label">
                                            <span class="info-icon-badge badge-icon-info">
                                                <em class="icon ni ni-globe"></em>
                                            </span>
                                            <span>IP Login Terakhir</span>
                                        </div>
                                        <div class="info-value">
                                            @if ($targetUser->last_login_ip)
                                                <span
                                                    class="badge bg-light text-dark border font-monospace px-2 py-1 fs-12px">
                                                    <em
                                                        class="icon ni ni-globe text-primary me-1"></em>{{ $targetUser->last_login_ip }}
                                                </span>
                                            @else
                                                <span class="text-muted fst-italic">-</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="info-row">
                                        <div class="info-label">
                                            <span class="info-icon-badge badge-icon-purple">
                                                <em class="icon ni ni-calendar"></em>
                                            </span>
                                            <span>Waktu Login Terakhir</span>
                                        </div>
                                        <div class="info-value text-secondary">
                                            {{ $targetUser->last_login_at ? \Carbon\Carbon::parse($targetUser->last_login_at)->translatedFormat('d F Y, H:i:s') : '-' }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tindakan Administratif Card (Khusus Admin) -->
                    @if (auth()->user()->canManage($targetUser))
                        <div class="cockpit-info-card"
                            style="border: 1px solid #fecaca; box-shadow: 0 4px 20px -2px rgba(239, 68, 68, 0.08);">
                            <div
                                class="card-header-bar header-rose border-bottom d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="card-header-icon"
                                        style="background: linear-gradient(135deg, #ef4444, #dc2626); box-shadow: 0 4px 10px rgba(239, 68, 68, 0.35);">
                                        <em class="icon ni ni-alert-fill"></em>
                                    </div>
                                    <div>
                                        <h6 class="mb-0 text-danger fw-bold fs-16px">Konsol Tindakan Administratif</h6>
                                        <span class="text-muted fs-12px">Aksi otorisasi tingkat tinggi ini berdampak
                                            langsung terhadap kredensial dan akses pengguna.</span>
                                    </div>
                                </div>
                                <span class="badge rounded-pill px-3 py-1 fs-11px fw-bold"
                                    style="background: rgba(239, 68, 68, 0.12); color: #dc2626; border: 1px solid rgba(239, 68, 68, 0.25);">Otoritas
                                    Administrator</span>
                            </div>
                            <div class="p-4">
                                <div class="row g-3">
                                    <!-- Action 1: Reset Password -->
                                    <div class="col-md-6 col-xl-3">
                                        <div
                                            class="admin-action-box box-warning h-100 d-flex flex-column justify-content-between">
                                            <div>
                                                <div class="d-flex align-items-center gap-2 mb-2">
                                                    <div
                                                        class="p-1 bg-warning bg-opacity-10 text-warning rounded-circle">
                                                        <em class="icon ni ni-lock-alt fs-18px"></em>
                                                    </div>
                                                    <h6 class="mb-0 fs-14px fw-bold text-dark">Reset Password</h6>
                                                </div>
                                                <p class="text-muted fs-12px mb-3">Buat sandi acak kriptografis baru dan
                                                    wajibkan pengguna mengganti sandi saat login berikutnya.</p>
                                            </div>
                                            <button type="button"
                                                @click="$confirmAction($wire, 'resetPassword', null, 'Yakin ingin mereset password pengguna ini dengan sandi acak baru?', false)"
                                                wire:loading.attr="disabled"
                                                wire:target="resetPassword"
                                                class="btn btn-sm btn-gradient-warning w-100 rounded-3 fw-semibold">
                                                <span wire:loading.remove wire:target="resetPassword"><em class="icon ni ni-reload me-1"></em>Reset Sandi Acak</span>
                                                <span wire:loading wire:target="resetPassword" style="display: none;"><span class="spinner-border spinner-border-sm me-1"></span>Memproses...</span>
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Action 2: Reset 2FA -->
                                    <div class="col-md-6 col-xl-3">
                                        <div
                                            class="admin-action-box box-info h-100 d-flex flex-column justify-content-between">
                                            <div>
                                                <div class="d-flex align-items-center justify-content-between mb-2">
                                                    <div class="d-flex align-items-center gap-2">
                                                        <div
                                                            class="p-1 bg-info bg-opacity-10 text-info rounded-circle">
                                                            <em class="icon ni ni-shield-off fs-18px"></em>
                                                        </div>
                                                        <h6 class="mb-0 fs-14px fw-bold text-dark">Reset 2FA Otentikasi
                                                        </h6>
                                                    </div>
                                                    <span
                                                        class="badge rounded-pill {{ $targetUser->two_factor_secret ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-warning-subtle text-warning border border-warning-subtle' }} fs-11px px-2 py-0.5 fw-bold">
                                                        {{ $targetUser->two_factor_secret ? 'Aktif' : 'Non-Aktif' }}
                                                    </span>
                                                </div>
                                                <p class="text-muted fs-12px mb-3">Hapus konfigurasi 2FA jika pengguna
                                                    kehilangan akses aplikasi authenticator.</p>
                                            </div>
                                            <button type="button"
                                                @click="$confirmAction($wire, 'reset2FA', null, 'Yakin ingin mereset Two-Factor Authentication akun ini? Pengguna akan dapat login tanpa kode OTP.', true)"
                                                wire:loading.attr="disabled"
                                                wire:target="reset2FA"
                                                class="btn btn-sm btn-gradient-info w-100 rounded-3 fw-semibold shadow-sm text-white">
                                                <span wire:loading.remove wire:target="reset2FA"><em class="icon ni ni-shield-off me-1"></em>Matikan 2FA</span>
                                                <span wire:loading wire:target="reset2FA" style="display: none;"><span class="spinner-border spinner-border-sm me-1"></span>Memproses...</span>
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Action 3: Force Logout -->
                                    <div class="col-md-6 col-xl-3">
                                        <div
                                            class="admin-action-box box-danger h-100 d-flex flex-column justify-content-between">
                                            <div>
                                                <div class="d-flex align-items-center gap-2 mb-2">
                                                    <div
                                                        class="p-1 bg-danger bg-opacity-10 text-danger rounded-circle">
                                                        <em class="icon ni ni-power fs-18px"></em>
                                                    </div>
                                                    <h6 class="mb-0 fs-14px fw-bold text-dark">Force Logout</h6>
                                                </div>
                                                <p class="text-muted fs-12px mb-3">Hentikan paksa seluruh sesi login
                                                    aktif pengguna ini di semua perangkat.</p>
                                            </div>
                                            <button type="button"
                                                @click="$confirmAction($wire, 'forceLogout', null, 'Yakin ingin memutuskan semua sesi aktif pengguna ini secara paksa?', true)"
                                                wire:loading.attr="disabled"
                                                wire:target="forceLogout"
                                                class="btn btn-sm btn-gradient-danger w-100 rounded-3 fw-semibold">
                                                <span wire:loading.remove wire:target="forceLogout"><em class="icon ni ni-na me-1"></em>Force Logout Sesi</span>
                                                <span wire:loading wire:target="forceLogout" style="display: none;"><span class="spinner-border spinner-border-sm me-1"></span>Memproses...</span>
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Action 4: Suspend / Activate Account -->
                                    @php
                                        $targetAccountActive = (int) ($targetUser->status_account ?? 1) === 1;
                                    @endphp
                                    <div class="col-md-6 col-xl-3">
                                        <div
                                            class="admin-action-box {{ $targetAccountActive ? 'box-danger' : 'box-info' }} h-100 d-flex flex-column justify-content-between">
                                            <div>
                                                <div class="d-flex align-items-center justify-content-between mb-2">
                                                    <div class="d-flex align-items-center gap-2">
                                                        <div class="p-1 {{ $targetAccountActive ? 'bg-danger text-danger' : 'bg-success text-success' }} bg-opacity-10 rounded-circle">
                                                            <em class="icon ni {{ $targetAccountActive ? 'ni-user-cross' : 'ni-user-check' }} fs-18px"></em>
                                                        </div>
                                                        <h6 class="mb-0 fs-14px fw-bold text-dark">{{ $targetAccountActive ? 'Tangguhkan Akun' : 'Aktifkan Akun' }}</h6>
                                                    </div>
                                                    <x-custom.badge.live-status :status="$targetAccountActive ? 'emerald' : 'rose'" :pulse="false" size="xs" :label="$targetAccountActive ? 'Aktif' : 'Non-Aktif'" />
                                                </div>
                                                <p class="text-muted fs-12px mb-3">
                                                    {{ $targetAccountActive
                                                        ? 'Bekukan akses login akun ini dan cabut seluruh sesi serta token API aktif secara instan.'
                                                        : 'Pulihkan status aktif akun ini agar pengguna dapat kembali masuk ke sistem.' }}
                                                </p>
                                            </div>
                                            <button type="button"
                                                @click="$confirmAction($wire, 'toggleAccountStatus', null, '{{ $targetAccountActive ? 'Yakin ingin menangguhkan akun ini? Seluruh sesi aktif akan segera dicabut.' : 'Aktifkan kembali akun pengguna ini?' }}', {{ $targetAccountActive ? 'true' : 'false' }})"
                                                wire:loading.attr="disabled"
                                                wire:target="toggleAccountStatus"
                                                class="btn btn-sm {{ $targetAccountActive ? 'btn-gradient-danger' : 'btn-success' }} w-100 rounded-3 fw-semibold">
                                                <span wire:loading.remove wire:target="toggleAccountStatus">
                                                    <em class="icon ni {{ $targetAccountActive ? 'ni-na' : 'ni-check-circle' }} me-1"></em>{{ $targetAccountActive ? 'Tangguhkan Akun' : 'Aktifkan Kembali' }}
                                                </span>
                                                <span wire:loading wire:target="toggleAccountStatus" style="display: none;">
                                                    <span class="spinner-border spinner-border-sm me-1"></span>Memproses...
                                                </span>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- TAB 3: Riwayat Login -->
                <div x-show="activeTab === 'login_history'" x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 transform scale-98"
                    x-transition:enter-end="opacity-100 transform scale-100" style="display: none;">
                    <div class="mb-3 d-flex align-items-center justify-content-between">
                        <div>
                            <h5 class="fs-16px fw-bold text-dark mb-1">Riwayat Sesi Masuk (Login History)</h5>
                            <p class="text-muted fs-13px mb-0">Catatan autentikasi login pengguna dari Unified Audit Ledger beserta alamat IP dan perangkat yang digunakan.</p>
                        </div>
                    </div>
                    <x-custom.table.card :loading="false">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="audit-table-head user-table-head text-muted small text-uppercase fw-bold border-bottom">
                                    <tr>
                                        <th class="ps-4" style="width: 210px;">Waktu &amp; Tanggal</th>
                                        <th style="width: 170px;">
                                            <span class="d-inline-flex align-items-center gap-1">
                                                <span>Alamat IP</span>
                                                <x-custom.tooltip-hint text="Nomor identitas jaringan internet yang digunakan pengguna saat melakukan login." />
                                            </span>
                                        </th>
                                        <th>
                                            <span class="d-inline-flex align-items-center gap-1">
                                                <span>Perangkat / User Agent</span>
                                                <x-custom.tooltip-hint text="Informasi jenis peramban (browser) dan sistem operasi perangkat yang dipakai saat masuk." />
                                            </span>
                                        </th>
                                        <th class="text-end pe-4" style="width: 140px;">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($loginHistory as $item)
                                        <tr>
                                            <td class="ps-4">
                                                <div class="fw-bold text-dark fs-13px">{{ $item->occurred_at?->format('d M Y, H:i:s') ?? '-' }}</div>
                                                <div class="text-muted fs-11px">{{ $item->occurred_at?->diffForHumans() ?? '-' }}</div>
                                            </td>
                                            <td>
                                                <span class="badge audit-pill-badge font-monospace border fs-11px">
                                                    {{ $item->ip_address ?: 'Unknown IP' }}
                                                </span>
                                            </td>
                                            <td>
                                                <span class="d-inline-block text-truncate text-secondary fs-12px" style="max-width: 380px;" title="{{ $item->user_agent }}">
                                                    {{ $item->user_agent ?: 'Unknown Client' }}
                                                </span>
                                            </td>
                                            <td class="text-end pe-4">
                                                <x-custom.badge.live-status
                                                    theme="light"
                                                    size="xs"
                                                    :dot="false"
                                                    :status="strtolower((string) $item->action) === 'login_failed' ? 'danger' : 'success'"
                                                    :label="strtoupper((string) $item->action)" />
                                            </td>
                                        </tr>
                                    @empty
                                        <x-custom.table.empty-state colspan="4" icon="ni-shield-alert" title="Belum Ada Riwayat Login" description="Pengguna belum memiliki catatan autentikasi pada SystemAuditLog." />
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <x-custom.table.pagination :paginator="$loginHistory" />
                    </x-custom.table.card>
                </div>

                <!-- TAB 4: Audit Trail -->
                <div x-show="activeTab === 'audit_trail'" x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 transform scale-98"
                    x-transition:enter-end="opacity-100 transform scale-100" style="display: none;">
                    <div class="mb-3 d-flex align-items-center justify-content-between">
                        <div>
                            <h5 class="fs-16px fw-bold text-dark mb-1">Riwayat Rekam Jejak Sistem (Unified Audit Trail)</h5>
                            <p class="text-muted fs-13px mb-0">Log seluruh aktivitas dan perubahan data yang dilakukan oleh pengguna pada Unified Audit Ledger.</p>
                        </div>
                    </div>
                    <x-custom.table.card :loading="false">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="audit-table-head user-table-head text-muted small text-uppercase fw-bold border-bottom">
                                    <tr>
                                        <th class="ps-4" style="width: 195px;">Waktu &amp; Tanggal</th>
                                        <th style="width: 165px;">
                                            <span class="d-inline-flex align-items-center gap-1">
                                                <span>Stream &amp; Modul</span>
                                                <x-custom.tooltip-hint text="Kategori kelompok aktivitas dan bagian menu aplikasi tempat tindakan dilakukan." />
                                            </span>
                                        </th>
                                        <th>
                                            <span class="d-inline-flex align-items-center gap-1">
                                                <span>Aksi &amp; Target</span>
                                                <x-custom.tooltip-hint text="Jenis tindakan yang dilakukan (misal tambah, ubah, atau hapus) beserta data sasarannya." />
                                            </span>
                                        </th>
                                        <th style="width: 150px;">Alamat IP</th>
                                        <th class="text-end pe-4" style="width: 90px;">Detail</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($auditTrailLogs as $item)
                                        <tr>
                                            <td class="ps-4">
                                                <div class="fw-bold text-dark fs-13px">{{ $item->occurred_at?->format('d M Y, H:i:s') ?? '-' }}</div>
                                                <div class="text-muted fs-11px">{{ $item->occurred_at?->diffForHumans() ?? '-' }}</div>
                                            </td>
                                            <td>
                                                <x-custom.badge.live-status theme="light" size="xs" :dot="false" status="indigo" :label="$item->stream" />
                                                <div class="text-muted fs-11px font-monospace mt-1">{{ $item->module }}</div>
                                            </td>
                                            <td>
                                                <div class="fw-semibold text-dark font-monospace fs-12px">{{ $item->action }}</div>
                                                @if ($item->subject_label || $item->subject_type)
                                                    <div class="text-muted fs-11px">
                                                        {{ $item->subject_label ?? class_basename((string) $item->subject_type) }}
                                                        @if ($item->subject_id)
                                                            #{{ $item->subject_id }}
                                                        @endif
                                                    </div>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="badge audit-pill-badge font-monospace border fs-11px">
                                                    {{ $item->ip_address ?: '-' }}
                                                </span>
                                            </td>
                                            <td class="text-end pe-4">
                                                <button type="button"
                                                    wire:click.prevent="viewAuditDetail({{ $item->id }})"
                                                    wire:loading.attr="disabled"
                                                    wire:target="viewAuditDetail({{ $item->id }})"
                                                    class="btn btn-xs btn-icon rounded-circle user-action-btn border shadow-sm"
                                                    data-bs-toggle="tooltip"
                                                    data-bs-title="Buka perbandingan nilai data sebelum dan sesudah perubahan">
                                                    <span wire:loading.remove wire:target="viewAuditDetail({{ $item->id }})">
                                                        <em class="icon ni ni-eye"></em>
                                                    </span>
                                                    <span wire:loading wire:target="viewAuditDetail({{ $item->id }})" style="display: none;">
                                                        <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                                    </span>
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <x-custom.table.empty-state colspan="5" icon="ni-history" title="Belum Ada Riwayat Aktivitas" description="Pengguna belum memiliki catatan audit pada SystemAuditLog." />
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <x-custom.table.pagination :paginator="$auditTrailLogs" />
                    </x-custom.table.card>
                </div>

                @if ($showAuditDetailModal && $selectedAudit)
                    <div class="modal fade show d-block" tabindex="-1" style="background: rgba(15, 23, 42, 0.68); z-index: 1055; backdrop-filter: blur(4px);">
                        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable" role="document">
                            <div class="modal-content border-0 shadow-lg rounded-4">
                                <div class="modal-header audit-modal-header border-bottom px-4 py-3">
                                    <div>
                                        <h5 class="modal-title fw-bold mb-0">Detail Audit Entry #{{ $selectedAudit->id }}</h5>
                                        <span class="text-muted fs-12px">{{ $selectedAudit->occurred_at?->format('d M Y, H:i:s') ?? '-' }}</span>
                                    </div>
                                    <button type="button" class="btn-close" wire:click.prevent="closeAuditDetailModal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body p-4 audit-modal-body">
                                    <div class="card card-bordered audit-modal-card rounded-3 mb-3">
                                        <div class="card-inner p-3 fs-13px">
                                            <div class="row g-2">
                                                <div class="col-md-6">
                                                    <span class="text-muted fs-11px d-block">Stream / Modul</span>
                                                    <strong>{{ $selectedAudit->stream }} / {{ $selectedAudit->module }}</strong>
                                                </div>
                                                <div class="col-md-6">
                                                    <span class="text-muted fs-11px d-block">Aksi</span>
                                                    <code>{{ $selectedAudit->action }}</code>
                                                </div>
                                                <div class="col-md-6">
                                                    <span class="text-muted fs-11px d-block">Correlation ID</span>
                                                    <span class="font-monospace text-break">{{ $selectedAudit->correlation_id ?: '-' }}</span>
                                                </div>
                                                <div class="col-md-6">
                                                    <span class="text-muted fs-11px d-block">Alamat IP</span>
                                                    <span class="font-monospace">{{ $selectedAudit->ip_address ?: '-' }}</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <h6 class="fw-bold fs-13px mb-2">Before (Old Values)</h6>
                                            <pre class="bg-dark text-white p-3 rounded-3 fs-12px mb-0" style="max-height: 220px; overflow-y: auto;"><code>{{ $selectedAudit->old_values ? json_encode($selectedAudit->old_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : 'null' }}</code></pre>
                                        </div>
                                        <div class="col-md-6">
                                            <h6 class="fw-bold fs-13px mb-2">After (New Values)</h6>
                                            <pre class="bg-dark text-white p-3 rounded-3 fs-12px mb-0" style="max-height: 220px; overflow-y: auto;"><code>{{ $selectedAudit->new_values ? json_encode($selectedAudit->new_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : 'null' }}</code></pre>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer audit-modal-footer border-top px-4 py-2.5">
                                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-4" wire:click.prevent="closeAuditDetailModal">Tutup</button>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>

        </div>
    </div>

    <!-- Edit User Modal Component -->
    @if ($showUserModal)
        <livewire:modals.user-form-modal :ids="$userId" wire:key="form-user-{{ $userId }}" />
    @endif

    <style>
        .cockpit-back-btn {
            background-color: #ffffff;
            border: 1px solid #e2e8f0;
            color: #334155;
        }
        .cockpit-back-btn:hover {
            background-color: #eef2ff;
            border-color: #c7d2fe;
            color: #4338ca;
        }
        .cockpit-meta-pill-slate {
            --bs-badge-color: #475569;
            background-color: #f1f5f9 !important;
            color: #475569 !important;
            border: 1px solid #e2e8f0 !important;
        }
        .cockpit-meta-pill-amber {
            --bs-badge-color: #b45309;
            background-color: #fffbeb !important;
            color: #b45309 !important;
            border: 1px solid #fde68a !important;
        }
        .cockpit-level-pill {
            --bs-badge-color: #4338ca;
            background-color: #eef2ff !important;
            color: #4338ca !important;
            border: 1px solid #c7d2fe !important;
        }

        .dark-mode .cockpit-back-btn,
        [data-theme="dark"] .cockpit-back-btn,
        [data-bs-theme="dark"] .cockpit-back-btn,
        html.dark-mode .cockpit-back-btn,
        body.dark-mode .cockpit-back-btn {
            background-color: #192534 !important;
            border-color: #2b3d52 !important;
            color: #e2e8f0 !important;
        }
        .dark-mode .cockpit-back-btn:hover,
        [data-theme="dark"] .cockpit-back-btn:hover,
        [data-bs-theme="dark"] .cockpit-back-btn:hover,
        html.dark-mode .cockpit-back-btn:hover,
        body.dark-mode .cockpit-back-btn:hover {
            background-color: rgba(99, 102, 241, 0.18) !important;
            border-color: rgba(129, 140, 248, 0.45) !important;
            color: #ffffff !important;
        }
        .dark-mode .badge.cockpit-meta-pill-slate,
        [data-theme="dark"] .badge.cockpit-meta-pill-slate,
        [data-bs-theme="dark"] .badge.cockpit-meta-pill-slate,
        html.dark-mode .badge.cockpit-meta-pill-slate,
        body.dark-mode .badge.cockpit-meta-pill-slate {
            --bs-badge-color: #cbd5e1;
            background-color: #192534 !important;
            color: #cbd5e1 !important;
            border-color: #2b3d52 !important;
        }
        .dark-mode .badge.cockpit-meta-pill-amber,
        [data-theme="dark"] .badge.cockpit-meta-pill-amber,
        [data-bs-theme="dark"] .badge.cockpit-meta-pill-amber,
        html.dark-mode .badge.cockpit-meta-pill-amber,
        body.dark-mode .badge.cockpit-meta-pill-amber {
            --bs-badge-color: #fcd34d;
            background-color: rgba(245, 158, 11, 0.14) !important;
            color: #fcd34d !important;
            border-color: rgba(245, 158, 11, 0.32) !important;
        }
        .dark-mode .badge.cockpit-level-pill,
        [data-theme="dark"] .badge.cockpit-level-pill,
        [data-bs-theme="dark"] .badge.cockpit-level-pill,
        html.dark-mode .badge.cockpit-level-pill,
        body.dark-mode .badge.cockpit-level-pill {
            --bs-badge-color: #a5b4fc;
            background-color: rgba(99, 102, 241, 0.18) !important;
            color: #a5b4fc !important;
            border-color: rgba(99, 102, 241, 0.35) !important;
        }
    </style>
</div>

@push('scripts')
    <script @nonce>
        document.addEventListener('livewire:init', () => {
            window.addEventListener('swal:alert', event => {
                let data = event.detail;
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: data.title || '',
                        text: data.text || '',
                        icon: data.icon || 'info',
                        timer: data.timer > 0 ? data.timer : null,
                        showConfirmButton: data.showConfirmButton ?? true,
                        showCancelButton: data.showCancelButton ?? false,
                        confirmButtonText: data.confirmButtonText || 'OK',
                        cancelButtonText: data.cancelButtonText || 'Batal',
                        customClass: {
                            confirmButton: 'btn btn-primary',
                            cancelButton: 'btn btn-light ms-1'
                        },
                        buttonsStyling: false
                    }).then((result) => {
                        if (result.isConfirmed && data.emitEvent) {
                            Livewire.dispatch(data.emitEvent, data.data || {});
                        }
                    });
                }
            });
        });
    </script>
@endpush
