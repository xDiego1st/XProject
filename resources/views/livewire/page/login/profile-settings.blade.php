<div class="admin-profile-wrapper" wire:init="loadDataInit">
    @once
        <style @nonce>
            /* Profile Hero Card — Adaptive Dual-Theme Amber (Light Default + 5 Quad Dark Mode) */
            .admin-profile-wrapper .profile-hero {
                background: linear-gradient(135deg, #ffffff 0%, #fffbeb 48%, #fef3c7 100%) !important;
                border: 1px solid #fde68a !important;
                border-top: 3px solid #d97706 !important;
                color: #0f172a !important;
                box-shadow: 0 12px 28px -12px rgba(217, 119, 6, 0.16), 0 2px 6px rgba(15, 23, 42, 0.04) !important;
            }
            .admin-profile-wrapper .profile-hero::before {
                background: radial-gradient(circle, rgba(245, 158, 11, 0.15) 0%, rgba(255, 255, 255, 0) 70%) !important;
            }
            .admin-profile-wrapper .profile-hero::after {
                background: radial-gradient(circle, rgba(251, 191, 36, 0.12) 0%, rgba(255, 255, 255, 0) 70%) !important;
            }
            .admin-profile-wrapper .profile-hero h2 {
                color: #0f172a !important;
            }
            .admin-profile-wrapper .profile-hero p {
                color: #475569 !important;
            }
            .admin-profile-wrapper .profile-hero .badge-info-pill {
                background: rgba(255, 255, 255, 0.88) !important;
                border: 1px solid #fcd34d !important;
                color: #334155 !important;
            }
            .admin-profile-wrapper .profile-hero .badge-info-pill.profile-verified-pill {
                background: rgba(16, 185, 129, 0.12) !important;
                border-color: rgba(16, 185, 129, 0.34) !important;
                color: #047857 !important;
            }
            .admin-profile-wrapper .profile-hero .badge-info-pill.profile-unverified-pill {
                background: rgba(239, 68, 68, 0.12) !important;
                border-color: rgba(239, 68, 68, 0.34) !important;
                color: #be123c !important;
            }
            .admin-profile-wrapper .profile-hero .btn-outline-light {
                background: rgba(255, 255, 255, 0.90) !important;
                border-color: #fcd34d !important;
                color: #1e293b !important;
            }
            .admin-profile-wrapper .profile-hero .btn-outline-light:hover {
                background: #ffffff !important;
                border-color: #d97706 !important;
                color: #b45309 !important;
            }
            .admin-profile-wrapper .profile-hero .app-tooltip-hint,
            .admin-profile-wrapper .profile-hero .app-tooltip-hint.is-on-dark {
                background: rgba(15, 23, 42, 0.06) !important;
                border-color: rgba(15, 23, 42, 0.16) !important;
                color: #475569 !important;
            }
            .admin-profile-wrapper .profile-hero .app-tooltip-hint:hover,
            .admin-profile-wrapper .profile-hero .app-tooltip-hint:focus-visible {
                background: #d97706 !important;
                border-color: #d97706 !important;
                color: #ffffff !important;
            }
            .dark-mode .admin-profile-wrapper .profile-hero,
            [data-theme="dark"] .admin-profile-wrapper .profile-hero,
            [data-bs-theme="dark"] .admin-profile-wrapper .profile-hero,
            html.dark-mode .admin-profile-wrapper .profile-hero,
            body.dark-mode .admin-profile-wrapper .profile-hero {
                background: linear-gradient(135deg, #0f172a 0%, #451a03 52%, #0f172a 100%) !important;
                border: 1px solid rgba(255, 255, 255, 0.14) !important;
                border-top: 3px solid #f59e0b !important;
                color: #ffffff !important;
                box-shadow: 0 16px 36px -12px rgba(0, 0, 0, 0.55) !important;
            }
            .dark-mode .admin-profile-wrapper .profile-hero h2,
            [data-theme="dark"] .admin-profile-wrapper .profile-hero h2,
            [data-bs-theme="dark"] .admin-profile-wrapper .profile-hero h2,
            html.dark-mode .admin-profile-wrapper .profile-hero h2,
            body.dark-mode .admin-profile-wrapper .profile-hero h2 {
                color: #ffffff !important;
            }
            .dark-mode .admin-profile-wrapper .profile-hero p,
            [data-theme="dark"] .admin-profile-wrapper .profile-hero p,
            [data-bs-theme="dark"] .admin-profile-wrapper .profile-hero p,
            html.dark-mode .admin-profile-wrapper .profile-hero p,
            body.dark-mode .admin-profile-wrapper .profile-hero p {
                color: rgba(226, 232, 240, 0.85) !important;
            }
            .dark-mode .admin-profile-wrapper .profile-hero .badge-info-pill,
            [data-theme="dark"] .admin-profile-wrapper .profile-hero .badge-info-pill,
            [data-bs-theme="dark"] .admin-profile-wrapper .profile-hero .badge-info-pill,
            html.dark-mode .admin-profile-wrapper .profile-hero .badge-info-pill,
            body.dark-mode .admin-profile-wrapper .profile-hero .badge-info-pill {
                background: rgba(255, 255, 255, 0.12) !important;
                border-color: rgba(255, 255, 255, 0.22) !important;
                color: #f8fafc !important;
            }
            .dark-mode .admin-profile-wrapper .profile-hero .badge-info-pill.profile-verified-pill,
            [data-theme="dark"] .admin-profile-wrapper .profile-hero .badge-info-pill.profile-verified-pill,
            [data-bs-theme="dark"] .admin-profile-wrapper .profile-hero .badge-info-pill.profile-verified-pill,
            html.dark-mode .admin-profile-wrapper .profile-hero .badge-info-pill.profile-verified-pill,
            body.dark-mode .admin-profile-wrapper .profile-hero .badge-info-pill.profile-verified-pill {
                background: rgba(16, 185, 129, 0.22) !important;
                border-color: rgba(52, 211, 153, 0.42) !important;
                color: #6ee7b7 !important;
            }
            .dark-mode .admin-profile-wrapper .profile-hero .badge-info-pill.profile-unverified-pill,
            [data-theme="dark"] .admin-profile-wrapper .profile-hero .badge-info-pill.profile-unverified-pill,
            [data-bs-theme="dark"] .admin-profile-wrapper .profile-hero .badge-info-pill.profile-unverified-pill,
            html.dark-mode .admin-profile-wrapper .profile-hero .badge-info-pill.profile-unverified-pill,
            body.dark-mode .admin-profile-wrapper .profile-hero .badge-info-pill.profile-unverified-pill {
                background: rgba(239, 68, 68, 0.22) !important;
                border-color: rgba(251, 113, 133, 0.42) !important;
                color: #fda4af !important;
            }
            .dark-mode .admin-profile-wrapper .profile-hero .btn-outline-light,
            [data-theme="dark"] .admin-profile-wrapper .profile-hero .btn-outline-light,
            [data-bs-theme="dark"] .admin-profile-wrapper .profile-hero .btn-outline-light,
            html.dark-mode .admin-profile-wrapper .profile-hero .btn-outline-light,
            body.dark-mode .admin-profile-wrapper .profile-hero .btn-outline-light {
                background: rgba(255, 255, 255, 0.12) !important;
                border-color: rgba(255, 255, 255, 0.26) !important;
                color: #ffffff !important;
            }
            .dark-mode .admin-profile-wrapper .profile-hero .btn-outline-light:hover,
            [data-theme="dark"] .admin-profile-wrapper .profile-hero .btn-outline-light:hover,
            [data-bs-theme="dark"] .admin-profile-wrapper .profile-hero .btn-outline-light:hover,
            html.dark-mode .admin-profile-wrapper .profile-hero .btn-outline-light:hover,
            body.dark-mode .admin-profile-wrapper .profile-hero .btn-outline-light:hover {
                background: rgba(255, 255, 255, 0.22) !important;
                border-color: rgba(255, 255, 255, 0.42) !important;
                color: #ffffff !important;
            }
            .dark-mode .admin-profile-wrapper .profile-hero .app-tooltip-hint,
            [data-theme="dark"] .admin-profile-wrapper .profile-hero .app-tooltip-hint,
            [data-bs-theme="dark"] .admin-profile-wrapper .profile-hero .app-tooltip-hint,
            html.dark-mode .admin-profile-wrapper .profile-hero .app-tooltip-hint,
            body.dark-mode .admin-profile-wrapper .profile-hero .app-tooltip-hint {
                background: rgba(255, 255, 255, 0.14) !important;
                border-color: rgba(255, 255, 255, 0.28) !important;
                color: #e2e8f0 !important;
            }
            .profile-section-banner {
                background-color: #f8fafc;
                border: 1px solid #e2e8f0;
                border-radius: 16px;
                padding: 14px 18px;
                margin-bottom: 18px;
            }
            .profile-subcard {
                background-color: #f8fafc;
                border: 1px solid #e2e8f0;
                border-radius: 18px;
                padding: 20px;
            }
            .profile-subcard-inner {
                background-color: #ffffff;
                border: 1px solid #e2e8f0;
                border-radius: 12px;
                padding: 14px 16px;
            }
            .badge.profile-session-chip {
                --bs-badge-color: #0284c7;
                background-color: rgba(14, 165, 233, 0.1) !important;
                border: 1px solid rgba(14, 165, 233, 0.28) !important;
                color: #0284c7 !important;
            }
            .profile-strong-text {
                color: #0f172a;
            }
            @media (max-width: 575.98px) {
                .admin-profile-wrapper .profile-hero {
                    padding: 16px 14px !important;
                    border-radius: 14px !important;
                }
                .admin-profile-wrapper .profile-subcard {
                    padding: 14px !important;
                }
            }
            /* 5 Quad-Ancestor Dark Mode Selectors */
            .dark-mode .admin-profile-wrapper,
            [data-theme="dark"] .admin-profile-wrapper,
            [data-bs-theme="dark"] .admin-profile-wrapper,
            html.dark-mode .admin-profile-wrapper,
            body.dark-mode .admin-profile-wrapper {
                color: #cbd5e1 !important;
            }
            .dark-mode .admin-profile-wrapper .metric-card,
            [data-theme="dark"] .admin-profile-wrapper .metric-card,
            [data-bs-theme="dark"] .admin-profile-wrapper .metric-card,
            html.dark-mode .admin-profile-wrapper .metric-card,
            body.dark-mode .admin-profile-wrapper .metric-card,
            .dark-mode .admin-profile-wrapper .tab-content-container,
            [data-theme="dark"] .admin-profile-wrapper .tab-content-container,
            [data-bs-theme="dark"] .admin-profile-wrapper .tab-content-container,
            html.dark-mode .admin-profile-wrapper .tab-content-container,
            body.dark-mode .admin-profile-wrapper .tab-content-container,
            .dark-mode .admin-profile-wrapper .profile-subcard-inner,
            [data-theme="dark"] .admin-profile-wrapper .profile-subcard-inner,
            [data-bs-theme="dark"] .admin-profile-wrapper .profile-subcard-inner,
            html.dark-mode .admin-profile-wrapper .profile-subcard-inner,
            body.dark-mode .admin-profile-wrapper .profile-subcard-inner {
                background-color: #141c26 !important;
                border-color: #203247 !important;
                color: #e2e8f0 !important;
            }
            .dark-mode .admin-profile-wrapper .profile-section-banner,
            [data-theme="dark"] .admin-profile-wrapper .profile-section-banner,
            [data-bs-theme="dark"] .admin-profile-wrapper .profile-section-banner,
            html.dark-mode .admin-profile-wrapper .profile-section-banner,
            body.dark-mode .admin-profile-wrapper .profile-section-banner,
            .dark-mode .admin-profile-wrapper .profile-subcard,
            [data-theme="dark"] .admin-profile-wrapper .profile-subcard,
            [data-bs-theme="dark"] .admin-profile-wrapper .profile-subcard,
            html.dark-mode .admin-profile-wrapper .profile-subcard,
            body.dark-mode .admin-profile-wrapper .profile-subcard,
            .dark-mode .admin-profile-wrapper .perm-category-card,
            [data-theme="dark"] .admin-profile-wrapper .perm-category-card,
            [data-bs-theme="dark"] .admin-profile-wrapper .perm-category-card,
            html.dark-mode .admin-profile-wrapper .perm-category-card,
            body.dark-mode .admin-profile-wrapper .perm-category-card {
                background-color: #192534 !important;
                border-color: #2b3d52 !important;
                color: #cbd5e1 !important;
            }
            .dark-mode .admin-profile-wrapper .metric-value,
            [data-theme="dark"] .admin-profile-wrapper .metric-value,
            [data-bs-theme="dark"] .admin-profile-wrapper .metric-value,
            html.dark-mode .admin-profile-wrapper .metric-value,
            body.dark-mode .admin-profile-wrapper .metric-value,
            .dark-mode .admin-profile-wrapper .profile-strong-text,
            [data-theme="dark"] .admin-profile-wrapper .profile-strong-text,
            [data-bs-theme="dark"] .admin-profile-wrapper .profile-strong-text,
            html.dark-mode .admin-profile-wrapper .profile-strong-text,
            body.dark-mode .admin-profile-wrapper .profile-strong-text {
                color: #f1f5f9 !important;
            }
            .dark-mode .admin-profile-wrapper .security-progress-track,
            [data-theme="dark"] .admin-profile-wrapper .security-progress-track,
            [data-bs-theme="dark"] .admin-profile-wrapper .security-progress-track,
            html.dark-mode .admin-profile-wrapper .security-progress-track,
            body.dark-mode .admin-profile-wrapper .security-progress-track {
                background-color: #1e293b !important;
            }
            .dark-mode .admin-profile-wrapper .perm-tag,
            [data-theme="dark"] .admin-profile-wrapper .perm-tag,
            [data-bs-theme="dark"] .admin-profile-wrapper .perm-tag,
            html.dark-mode .admin-profile-wrapper .perm-tag,
            body.dark-mode .admin-profile-wrapper .perm-tag {
                background-color: #141c26 !important;
                border-color: #2b3d52 !important;
                color: #cbd5e1 !important;
            }
            .dark-mode .admin-profile-wrapper .badge.profile-session-chip,
            [data-theme="dark"] .admin-profile-wrapper .badge.profile-session-chip,
            [data-bs-theme="dark"] .admin-profile-wrapper .badge.profile-session-chip,
            html.dark-mode .admin-profile-wrapper .badge.profile-session-chip,
            body.dark-mode .admin-profile-wrapper .badge.profile-session-chip {
                --bs-badge-color: #38bdf8;
                background-color: rgba(56, 189, 248, 0.16) !important;
                border-color: rgba(56, 189, 248, 0.34) !important;
                color: #38bdf8 !important;
            }
        </style>
    @endonce

    {{-- Alert Kelengkapan Profil --}}
    @if (!$user->status_account)
        <div class="alert alert-pro alert-danger alert-dismissible mb-4 shadow-sm" style="border-radius: 18px; border-left: 6px solid #ef4444;">
            <div class="alert-text d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="mb-1 text-danger fw-bold"><em class="icon ni ni-alert-circle me-1"></em> Perhatian: Profil Belum Lengkap</h6>
                    <p class="mb-0 text-sm">
                        @if ($user->isPelanggan())
                            Mohon lengkapi data diri Anda (NIK, Nomor WhatsApp, dan alamat domisili) untuk mengaktifkan seluruh fungsionalitas akun Anda.
                        @else
                            Mohon lengkapi data profil administratif dan Nomor WhatsApp resmi Anda untuk mengaktifkan seluruh fungsionalitas akun Anda.
                        @endif
                    </p>
                </div>
            </div>
            <button class="close" data-bs-dismiss="alert" aria-label="Tutup peringatan"></button>
        </div>
    @endif

    {{-- Hero Profile Banner --}}
    <div class="profile-hero">
        <div class="hero-content">
            <div class="d-flex flex-column flex-md-row align-items-center gap-4">
                {{-- Avatar --}}
                <div class="avatar-container"
                    data-bs-toggle="tooltip"
                    data-bs-placement="bottom"
                    data-bs-title="Foto profil resmi akun Anda (dapat diubah pada tab Profil & Identitas)">
                    <img src="{{ $user->profile_photo_url }}" alt="{{ $user->name }}" class="hero-avatar">
                    <span class="online-pulse"
                        data-bs-toggle="tooltip"
                        data-bs-placement="top"
                        data-bs-title="Status akun Anda aktif dan sedang masuk"></span>
                </div>

                {{-- User Info --}}
                <div class="text-center text-md-start flex-grow-1">
                    <div class="d-flex flex-wrap align-items-center justify-content-center justify-content-md-start gap-2 mb-2">
                        <span class="badge-role"
                            style="background: {{ $roleBadgeColor }};"
                            data-bs-toggle="tooltip"
                            data-bs-placement="top"
                            data-bs-title="Peran jabatan utama yang menentukan hak akses menu pada akun Anda">
                            <em class="icon ni ni-shield-check"></em> {{ $roleName }}
                        </span>
                        <span class="badge-info-pill"
                            data-bs-toggle="tooltip"
                            data-bs-placement="top"
                            data-bs-title="Nama pengguna (username) unik milik akun Anda">
                            <em class="icon ni ni-at"></em> {{ $user->username }}
                        </span>
                        @if ($user->hasVerifiedEmail())
                            <span class="badge-info-pill profile-verified-pill"
                                data-bs-toggle="tooltip"
                                data-bs-placement="top"
                                data-bs-title="Alamat email Anda sudah dikonfirmasi dan siap menerima pemberitahuan keamanan">
                                <em class="icon ni ni-check-circle-fill"></em> Email Terverifikasi
                            </span>
                        @else
                            <span class="badge-info-pill profile-unverified-pill"
                                data-bs-toggle="tooltip"
                                data-bs-placement="top"
                                data-bs-title="Alamat email Anda belum dikonfirmasi, segera lakukan verifikasi demi keamanan pemulihan sandi">
                                <em class="icon ni ni-alert-fill"></em> Email Belum Verifikasi
                            </span>
                        @endif
                    </div>

                    <div class="d-flex align-items-center justify-content-center justify-content-md-start gap-2 mb-1">
                        <h2 class="h3 fw-bold text-white mb-0">{{ $user->name }}</h2>
                        <x-custom.tooltip-hint light text="Halaman pengelolaan identitas diri, kata sandi, pengaman dua langkah (2FA), daftar perangkat aktif, dan rincian hak akses akun Anda." />
                    </div>
                    <p class="text-white/80 mb-3 text-sm d-flex flex-wrap align-items-center justify-content-center justify-content-md-start gap-3">
                        <span data-bs-toggle="tooltip" data-bs-placement="bottom" data-bs-title="Alamat email utama yang terhubung ke akun ini">
                            <em class="icon ni ni-mail me-1"></em> {{ $user->email }}
                        </span>
                        @if ($user->no_wa)
                            <span data-bs-toggle="tooltip" data-bs-placement="bottom" data-bs-title="Nomor WhatsApp aktif pada profil Anda">
                                <em class="icon ni ni-whatsapp me-1"></em> {{ $user->no_wa }}
                            </span>
                        @endif
                    </p>

                    <div class="d-flex flex-wrap align-items-center justify-content-center justify-content-md-start gap-2">
                        <span class="badge-info-pill"
                            style="font-size: 11px;"
                            data-bs-toggle="tooltip"
                            data-bs-placement="bottom"
                            data-bs-title="Tanggal pertama kali akun Anda terdaftar di dalam sistem">
                            <em class="icon ni ni-calendar me-1"></em> Bergabung: {{ $user->created_at ? $user->created_at->translatedFormat('d M Y') : '-' }}
                        </span>
                        <span class="badge-info-pill"
                            style="font-size: 11px;"
                            data-bs-toggle="tooltip"
                            data-bs-placement="bottom"
                            data-bs-title="Waktu terakhir Anda tercatat masuk ke aplikasi">
                            <em class="icon ni ni-signin me-1"></em> Login Terakhir: {{ $user->last_login_at ? \Carbon\Carbon::parse($user->last_login_at)->diffForHumans() : 'Hari Ini' }}
                        </span>
                        @if($user->last_login_ip)
                            <span class="badge-info-pill"
                                style="font-size: 11px;"
                                data-bs-toggle="tooltip"
                                data-bs-placement="bottom"
                                data-bs-title="Alamat jaringan internet perangkat saat terakhir kali Anda masuk">
                                <em class="icon ni ni-globe me-1"></em> IP: {{ $user->last_login_ip }}
                            </span>
                        @endif
                    </div>
                </div>

                {{-- Quick Action Pill --}}
                <div class="d-flex flex-wrap flex-xl-column gap-2 justify-content-center text-end">
                    <button type="button"
                        wire:click="setTab('profile')"
                        wire:loading.attr="disabled"
                        wire:target="setTab('profile')"
                        class="btn btn-white btn-sm rounded-pill fw-semibold text-primary px-3 shadow-sm"
                        data-bs-toggle="tooltip"
                        data-bs-placement="left"
                        data-bs-title="Buka formulir untuk mengubah foto profil, nama, email, dan nomor kontak Anda">
                        <span wire:loading.remove wire:target="setTab('profile')">
                            <em class="icon ni ni-edit me-1"></em> Edit Informasi
                        </span>
                        <span wire:loading wire:target="setTab('profile')" style="display: none;">
                            <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Membuka...
                        </span>
                    </button>
                    <button type="button"
                        wire:click="setTab('security')"
                        wire:loading.attr="disabled"
                        wire:target="setTab('security')"
                        class="btn btn-outline-light btn-sm rounded-pill text-white px-3"
                        data-bs-toggle="tooltip"
                        data-bs-placement="left"
                        data-bs-title="Buka pengaturan kata sandi baru dan kunci pengaman dua langkah (2FA)">
                        <span wire:loading.remove wire:target="setTab('security')">
                            <em class="icon ni ni-lock me-1"></em> Pengaturan Sandi
                        </span>
                        <span wire:loading wire:target="setTab('security')" style="display: none;">
                            <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Membuka...
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Metric Cards Grid --}}
    <div class="metric-cards-grid">
        {{-- Card 1: Skor Keamanan --}}
        <div class="metric-card">
            <div class="metric-icon-box" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);">
                <em class="icon ni ni-shield-star"></em>
            </div>
            <div class="metric-details">
                <div class="d-flex justify-content-between align-items-center gap-1">
                    <span class="metric-value">{{ $securityScore }}%</span>
                    <span class="badge {{ $securityScore >= 80 ? 'bg-success' : ($securityScore >= 50 ? 'bg-warning' : 'bg-danger') }} rounded-pill"
                        style="font-size: 10px;"
                        data-bs-toggle="tooltip"
                        data-bs-placement="top"
                        data-bs-title="{{ $securityScore >= 80 ? 'Perlindungan akun Anda sudah sangat lengkap' : 'Tingkatkan skor dengan melengkapi foto, verifikasi email, dan mengaktifkan 2FA' }}">
                        {{ $securityScore >= 80 ? 'Sangat Aman' : ($securityScore >= 50 ? 'Cukup' : 'Perlu Proteksi') }}
                    </span>
                </div>
                <div class="metric-label d-flex align-items-center gap-1">
                    <span>Skor Keamanan Akun</span>
                    <x-custom.tooltip-hint text="Skor 0–100% yang dihitung otomatis dari kelengkapan foto profil, verifikasi email, nomor telepon, dan pengaman 2FA." />
                </div>
                <div class="security-progress-track">
                    <div class="security-progress-fill" style="width: {{ $securityScore }}%; background: {{ $securityScore >= 80 ? '#10b981' : ($securityScore >= 50 ? '#f59e0b' : '#ef4444') }};"></div>
                </div>
            </div>
        </div>

        {{-- Card 2: Status 2FA --}}
        <div class="metric-card cursor-pointer"
            wire:click="setTab('security')"
            data-bs-toggle="tooltip"
            data-bs-placement="top"
            data-bs-title="Klik untuk membuka pengaturan pengaman dua langkah (Two-Factor Authentication)">
            <div class="metric-icon-box" style="background: {{ !empty($user->two_factor_secret) ? 'linear-gradient(135deg, #6366f1 0%, #4f46e5 100%)' : 'linear-gradient(135deg, #f59e0b 0%, #d97706 100%)' }};">
                <em class="icon ni ni-security"></em>
            </div>
            <div class="metric-details">
                <div class="metric-value" style="font-size: 16px;">
                    {{ !empty($user->two_factor_secret) ? 'Aktif Terproteksi' : 'Belum Aktif' }}
                </div>
                <div class="metric-label d-flex align-items-center gap-1">
                    <span>Two-Factor Auth (2FA)</span>
                    <x-custom.tooltip-hint text="Pengaman tambahan berupa kode 6 angka dari aplikasi autentikator di ponsel Anda setiap kali masuk." />
                </div>
                <div class="mt-1 text-xs">
                    @if(!empty($user->two_factor_secret))
                        <span class="text-success fw-semibold"><em class="icon ni ni-check-circle me-1"></em>Google Auth On</span>
                    @else
                        <span class="text-primary text-xs fw-semibold">
                            Aktifkan Segera <em class="icon ni ni-arrow-right"></em>
                        </span>
                    @endif
                </div>
            </div>
        </div>

        {{-- Card 3: Sesi Perangkat --}}
        <div class="metric-card cursor-pointer"
            wire:click="setTab('sessions')"
            data-bs-toggle="tooltip"
            data-bs-placement="top"
            data-bs-title="Klik untuk memeriksa daftar perangkat yang sedang login dan memutus akses perangkat lain">
            <div class="metric-icon-box" style="background: linear-gradient(135deg, #0ea5e9 0%, #0284c7 100%);">
                <em class="icon ni ni-laptop"></em>
            </div>
            <div class="metric-details">
                <div class="metric-value">{{ $activeSessionsCount }} Perangkat</div>
                <div class="metric-label d-flex align-items-center gap-1">
                    <span>Sesi Browser Aktif</span>
                    <x-custom.tooltip-hint text="Banyaknya peramban pada komputer atau ponsel yang saat ini tercatat sedang masuk menggunakan akun Anda." />
                </div>
                <div class="mt-1 text-xs">
                    <span class="badge profile-session-chip rounded-pill">Lihat Detail Sesi <em class="icon ni ni-arrow-right"></em></span>
                </div>
            </div>
        </div>

        {{-- Card 4: Otoritas & Izin --}}
        <div class="metric-card cursor-pointer"
            wire:click="setTab('roles')"
            data-bs-toggle="tooltip"
            data-bs-placement="top"
            data-bs-title="Klik untuk melihat daftar peran dan izin fitur yang dimiliki akun Anda">
            <div class="metric-icon-box" style="background: linear-gradient(135deg, #ec4899 0%, #db2777 100%);">
                <em class="icon ni ni-policy"></em>
            </div>
            <div class="metric-details">
                <div class="metric-value">{{ $permissions->count() }} Izin</div>
                <div class="metric-label d-flex align-items-center gap-1">
                    <span>Hak Akses Sistem</span>
                    <x-custom.tooltip-hint text="Jumlah kewenangan menu dan tindakan yang diizinkan pada akun Anda sesuai peran jabatan." />
                </div>
                <div class="mt-1 text-xs">
                    <a href="#" wire:click.prevent="setTab('roles')" class="text-pink-600 fw-semibold">
                        Lihat Otoritas <em class="icon ni ni-arrow-right"></em>
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Navigation Tabs --}}
    <x-custom.tabs.scrollable-nav id="profileSettingsTabs" card-class="mb-3">
        <x-custom.tabs.tab-pill
            :active="$activeTab === 'profile'"
            icon="ni-user-circle"
            title="Profil & Identitas"
            theme="primary"
            wire:click="setTab('profile')"
            wireTarget="setTab('profile')"
            data-bs-toggle="tooltip"
            data-bs-placement="bottom"
            data-bs-title="Ubah foto profil, nama lengkap, alamat email, dan nomor kontak Anda" />
        <x-custom.tabs.tab-pill
            :active="$activeTab === 'preferences'"
            icon="ni-globe"
            icon-color="text-indigo"
            title="Preferensi & Bahasa"
            theme="indigo"
            wire:click="setTab('preferences')"
            wireTarget="setTab('preferences')"
            data-bs-toggle="tooltip"
            data-bs-placement="bottom"
            data-bs-title="Atur bahasa antarmuka (ID/EN), zona waktu, format tanggal, dan kepadatan tabel" />
        <x-custom.tabs.tab-pill
            :active="$activeTab === 'security'"
            icon="ni-lock-alt"
            icon-color="text-warning"
            title="Keamanan & 2FA"
            theme="amber"
            wire:click="setTab('security')"
            wireTarget="setTab('security')"
            data-bs-toggle="tooltip"
            data-bs-placement="bottom"
            data-bs-title="Perbarui kata sandi akun dan kelola pengaman dua langkah (2FA)" />
        <x-custom.tabs.tab-pill
            :active="$activeTab === 'sessions'"
            icon="ni-laptop"
            icon-color="text-info"
            title="Sesi Perangkat"
            theme="cyan"
            wire:click="setTab('sessions')"
            wireTarget="setTab('sessions')"
            data-bs-toggle="tooltip"
            data-bs-placement="bottom"
            data-bs-title="Pantau perangkat yang sedang masuk dan keluarkan perangkat lain dari jarak jauh" />
        @role('SUPER-ADMIN')
            <x-custom.tabs.tab-pill
                :active="$activeTab === 'api'"
                icon="ni-lock-alt"
                icon-color="text-purple"
                title="Kunci API Token"
                theme="purple"
                wire:click="setTab('api')"
                wireTarget="setTab('api')"
                data-bs-toggle="tooltip"
                data-bs-placement="bottom"
                data-bs-title="Buat atau cabut kunci akses khusus (API Token) untuk integrasi aplikasi luar" />
        @endrole
        <x-custom.tabs.tab-pill
            :active="$activeTab === 'roles'"
            icon="ni-shield-star"
            icon-color="text-success"
            title="Hak Akses Admin"
            theme="emerald"
            wire:click="setTab('roles')"
            wireTarget="setTab('roles')"
            data-bs-toggle="tooltip"
            data-bs-placement="bottom"
            data-bs-title="Periksa rincian peran jabatan dan daftar izin fitur pada akun Anda" />
    </x-custom.tabs.scrollable-nav>

    <div wire:loading.delay.shortest wire:target="setTab" style="display: none;" class="table-micro-progress mb-3"></div>

    {{-- Tab Contents --}}
    <div class="tab-content-container">
        @if (! $readyToLoad)
            <x-custom.shimmer.cards-grid :count="2" />
        @else
        {{-- Tab 1: Profile Information --}}
        @if ($activeTab === 'profile')
            <div class="tab-pane-profile">
                <div class="profile-section-banner d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <em class="icon ni ni-user-circle-fill text-primary fs-5"></em>
                        <div>
                            <h6 class="fw-bold mb-0 fs-14px profile-strong-text d-inline-flex align-items-center gap-1.5">
                                <span>Data Diri &amp; Identitas Akun</span>
                                <x-custom.tooltip-hint text="Pastikan alamat email dan nomor telepon Anda selalu aktif agar proses pemulihan akun serta pengiriman pemberitahuan berjalan lancar." />
                            </h6>
                            <p class="text-muted fs-12px mb-0">Perbarui foto profil, nama lengkap, dan kontak resmi yang terhubung dengan akun Anda.</p>
                        </div>
                    </div>
                </div>
                @if (Laravel\Fortify\Features::canUpdateProfileInformation())
                    @livewire('profile.update-profile-information-form')
                @endif
            </div>
        @endif

        {{-- Tab 2: Security & 2FA --}}
        @if ($activeTab === 'security')
            <div class="tab-pane-security">
                {{-- Update Password --}}
                @if (Laravel\Fortify\Features::enabled(Laravel\Fortify\Features::updatePasswords()))
                    <div class="mb-5">
                        <div class="profile-section-banner d-flex align-items-center justify-content-between flex-wrap gap-2">
                            <div class="d-flex align-items-center gap-2">
                                <em class="icon ni ni-lock-alt-fill text-warning fs-5"></em>
                                <div>
                                    <h6 class="fw-bold mb-0 fs-14px profile-strong-text d-inline-flex align-items-center gap-1.5">
                                        <span>Pembaruan Kata Sandi</span>
                                        <x-custom.tooltip-hint text="Gunakan kata sandi yang kuat (gabungan huruf besar, kecil, angka, dan simbol) serta jangan gunakan sandi yang sama dengan layanan lain." />
                                    </h6>
                                    <p class="text-muted fs-12px mb-0">Ganti kata sandi secara berkala untuk menjaga kerahasiaan akses akun Anda.</p>
                                </div>
                            </div>
                        </div>
                        @livewire('profile.update-password-form')
                    </div>
                    <hr class="my-5 border-slate-200">
                @endif

                {{-- Two Factor Authentication --}}
                @if (Laravel\Fortify\Features::canManageTwoFactorAuthentication())
                    <div>
                        <div class="profile-section-banner d-flex align-items-center justify-content-between flex-wrap gap-2">
                            <div class="d-flex align-items-center gap-2">
                                <em class="icon ni ni-shield-star-fill text-primary fs-5"></em>
                                <div>
                                    <h6 class="fw-bold mb-0 fs-14px profile-strong-text d-inline-flex align-items-center gap-1.5">
                                        <span>Verifikasi Dua Langkah (Two-Factor Authentication / 2FA)</span>
                                        <x-custom.tooltip-hint text="Saat fitur ini aktif, setiap kali login dari perangkat baru Anda akan diminta kode 6 angka dari aplikasi Google Authenticator/Authy di ponsel, ditambah kode cadangan darurat (Recovery Codes) bila ponsel hilang." />
                                    </h6>
                                    <p class="text-muted fs-12px mb-0">Tambahkan lapisan kunci ekstra agar akun tetap aman meskipun kata sandi Anda diketahui orang lain.</p>
                                </div>
                            </div>
                            <x-custom.badge.live-status
                                :status="!empty($user->two_factor_secret) ? 'success' : 'warning'"
                                :label="!empty($user->two_factor_secret) ? '2FA Aktif' : '2FA Belum Aktif'"
                                size="xs"
                                data-bs-toggle="tooltip"
                                data-bs-placement="top"
                                :data-bs-title="!empty($user->two_factor_secret)
                                    ? 'Akun Anda sudah dilindungi verifikasi dua langkah'
                                    : 'Disarankan segera mengaktifkan 2FA di bawah ini'" />
                        </div>
                        @livewire('profile.two-factor-authentication-form')
                    </div>
                @endif
            </div>
        @endif

        {{-- Tab 3: Browser Sessions --}}
        @if ($activeTab === 'sessions')
            <div class="tab-pane-sessions">
                <div class="profile-section-banner d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <em class="icon ni ni-laptop text-info fs-5"></em>
                        <div>
                            <h6 class="fw-bold mb-0 fs-14px profile-strong-text d-inline-flex align-items-center gap-1.5">
                                <span>Daftar Perangkat &amp; Sesi Peramban Aktif</span>
                                <x-custom.tooltip-hint text="Jika Anda melihat perangkat yang tidak dikenali atau pernah login di komputer umum dan lupa keluar, tekan tombol Keluar dari Sesi Perangkat Lain untuk memutus semuanya sekaligus." />
                            </h6>
                            <p class="text-muted fs-12px mb-0">Periksa komputer atau ponsel mana saja yang saat ini sedang terhubung ke akun Anda.</p>
                        </div>
                    </div>
                    <x-custom.badge.live-status
                        status="info"
                        :pulse="false"
                        :label="$activeSessionsCount . ' Sesi Terdeteksi'"
                        size="xs"
                        data-bs-toggle="tooltip"
                        data-bs-placement="top"
                        data-bs-title="Jumlah peramban perangkat yang saat ini tercatat memiliki sesi login aktif" />
                </div>
                @livewire('profile.logout-other-browser-sessions-form')
            </div>
        @endif

        {{-- Tab 4: API Tokens (SUPER-ADMIN Only) --}}
        @if ($activeTab === 'api' && auth()->user()?->hasRole('SUPER-ADMIN'))
            <div class="tab-pane-api">
                <div class="profile-section-banner d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <em class="icon ni ni-key-fill text-purple fs-5"></em>
                        <div>
                            <h6 class="fw-bold mb-0 fs-14px profile-strong-text d-inline-flex align-items-center gap-1.5">
                                <span>Manajemen Kunci Akses API (Personal Access Tokens)</span>
                                <x-custom.tooltip-hint text="Kunci API bekerja seperti kata sandi khusus bagi program atau sistem luar agar dapat terhubung ke aplikasi atas nama akun Anda. Berikan izin seminimal mungkin dan segera hapus token yang tidak lagi dipakai." />
                            </h6>
                            <p class="text-muted fs-12px mb-0">Buat, batasi kewenangan, atau cabut kunci integrasi API untuk layanan eksternal.</p>
                        </div>
                    </div>
                    <x-custom.badge.live-status
                        status="purple"
                        :pulse="false"
                        :label="$tokensCount . ' Token Tercatat'"
                        size="xs"
                        data-bs-toggle="tooltip"
                        data-bs-placement="top"
                        data-bs-title="Jumlah kunci API Token yang saat ini terdaftar pada akun Anda" />
                </div>
                @if (Laravel\Jetstream\Jetstream::hasApiFeatures())
                    @livewire('api.api-token-manager')
                @else
                    <div class="text-center py-5">
                        <em class="icon ni ni-alert-circle text-warning display-4 mb-3"></em>
                        <h5 class="profile-strong-text">Fitur API Token Tidak Aktif</h5>
                        <p class="text-muted">Fitur API tokens saat ini dinonaktifkan pada konfigurasi sistem.</p>
                    </div>
                @endif
            </div>
        @endif

        {{-- Tab 5: Admin Roles & Permissions --}}
        @if ($activeTab === 'roles')
            <div class="tab-pane-roles">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4 pb-2 border-bottom">
                    <div>
                        <h4 class="fw-bold profile-strong-text mb-1 d-inline-flex align-items-center gap-1.5">
                            <em class="icon ni ni-shield-check text-primary me-1"></em>
                            <span>Peran &amp; Otoritas Sistem</span>
                            <x-custom.tooltip-hint text="Daftar peran jabatan dan izin akses yang menentukan menu serta tombol apa saja yang dapat Anda gunakan di dalam aplikasi." />
                        </h4>
                        <p class="text-muted text-sm mb-0">Informasi hak akses dan kapabilitas administratif yang melekat pada akun Anda.</p>
                    </div>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 rounded-pill fw-bold"
                        data-bs-toggle="tooltip"
                        data-bs-placement="top"
                        data-bs-title="Jalur penjaga autentikasi sistem tempat izin akun Anda diverifikasi">
                        Guard: {{ $user->guard_name ?? 'web' }}
                    </span>
                </div>

                {{-- Role Cards --}}
                <div class="row g-4 mb-4">
                    <div class="col-md-6">
                        <div class="profile-subcard h-100">
                            <h6 class="fw-bold profile-strong-text mb-3 d-flex align-items-center gap-2">
                                <em class="icon ni ni-user-check text-success"></em>
                                <span>Role Utama</span>
                                <x-custom.tooltip-hint text="Kelompok jabatan utama yang diberikan pengelola sistem kepada akun Anda." />
                            </h6>
                            @forelse ($roles as $r)
                                <div class="profile-subcard-inner mb-2 d-flex align-items-center justify-content-between">
                                    <div>
                                        <div class="fw-bold profile-strong-text">{{ $r->name }}</div>
                                        <div class="text-xs text-muted">Tingkat Hirarki: Level {{ $r->level ?? 1 }}</div>
                                    </div>
                                    <span class="badge bg-success-subtle text-success rounded-pill px-3 py-1">Aktif</span>
                                </div>
                            @empty
                                <div class="text-muted text-sm">Tidak ada role terdaftar.</div>
                            @endforelse
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="profile-subcard h-100">
                            <h6 class="fw-bold profile-strong-text mb-3 d-flex align-items-center gap-2">
                                <em class="icon ni ni-lock-check text-indigo-600"></em>
                                <span>Ringkasan Otoritas</span>
                                <x-custom.tooltip-hint text="Gambaran singkat jumlah total izin aktif dan siapa yang berwenang mengubah hak akses." />
                            </h6>
                            <div class="profile-subcard-inner">
                                <div class="d-flex justify-content-between mb-2 pb-2 border-bottom">
                                    <span class="text-muted text-sm">Total Hak Akses (Permissions)</span>
                                    <span class="fw-bold text-primary">{{ $permissions->count() }} Izin</span>
                                </div>
                                <div class="d-flex justify-content-between mb-2 pb-2 border-bottom">
                                    <span class="text-muted text-sm">Status Akun Admin</span>
                                    <span class="badge bg-success rounded-pill px-2">Aktif / Berhak Penuh</span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="text-muted text-sm">Manajemen IAM</span>
                                    @can('super-admin')
                                        <a href="{{ route('admin.iam.settings.index') }}"
                                            class="text-xs fw-semibold text-primary"
                                            data-bs-toggle="tooltip"
                                            data-bs-placement="top"
                                            data-bs-title="Buka halaman pengelolaan peran dan hak akses pengguna">
                                            Buka Pengaturan IAM <em class="icon ni ni-arrow-right"></em>
                                        </a>
                                    @else
                                        <span class="text-xs text-muted">Dikelola oleh Super Admin</span>
                                    @endcan
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- List of Permissions --}}
                <div class="perm-category-card">
                    <h6 class="fw-bold profile-strong-text mb-3 d-flex align-items-center gap-2">
                        <em class="icon ni ni-tags text-purple-600"></em>
                        <span>Daftar Perizinan Aktif (Permissions)</span>
                        <x-custom.tooltip-hint text="Daftar kode hak akses spesifik yang diizinkan untuk dijalankan oleh akun Anda." />
                    </h6>
                    <div class="d-flex flex-wrap">
                        @forelse ($permissions as $perm)
                            <span class="perm-tag"
                                data-bs-toggle="tooltip"
                                data-bs-placement="top"
                                data-bs-title="Izin aktif: {{ $perm->name }}">
                                <em class="icon ni ni-check text-success me-1"></em>{{ $perm->name }}
                            </span>
                        @empty
                            <span class="text-muted text-sm fst-italic">Tidak ada permissions eksplisit.</span>
                        @endforelse
                    </div>
                </div>
            </div>
        @endif

        @if ($activeTab === 'preferences')
            @php
                $prefLocaleOptions = collect(\App\Platform\Settings\UserPreferenceService::ALLOWED_LOCALES)
                    ->map(static fn (string $label, string $value): array => ['value' => $value, 'label' => $label])
                    ->values()
                    ->all();
                $prefTimezoneOptions = collect(\App\Platform\Settings\UserPreferenceService::ALLOWED_TIMEZONES)
                    ->map(static fn (string $label, string $value): array => ['value' => $value, 'label' => $label])
                    ->values()
                    ->all();
                $prefDateFormatOptions = collect(\App\Platform\Settings\UserPreferenceService::ALLOWED_DATE_FORMATS)
                    ->map(static fn (string $label, string $value): array => ['value' => $value, 'label' => $label])
                    ->values()
                    ->all();
                $prefDensityOptions = collect(app(\App\Platform\Settings\UserPreferenceService::class)->localizedTableDensities())
                    ->map(static fn (string $label, string $value): array => ['value' => $value, 'label' => $label])
                    ->values()
                    ->all();
            @endphp
            <div class="animate__animated animate__fadeIn">
                <div class="profile-section-banner">
                    <h5 class="fw-bold profile-strong-text mb-1">
                        <em class="icon ni ni-globe text-primary me-1"></em> {{ __('profile.preferences.title') }}
                    </h5>
                    <p class="text-muted text-sm mb-0">
                        {{ __('profile.preferences.subtitle') }}
                    </p>
                </div>
                <div class="profile-subcard p-4">
                    <form wire:submit.prevent="savePreferences">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">{{ __('profile.preferences.locale_label') }}</label>
                                <x-custom.forms.select2
                                    model="prefLocale"
                                    :label="__('profile.preferences.locale_label')"
                                    :placeholder="__('profile.preferences.locale_placeholder')"
                                    :data="$prefLocaleOptions"
                                    :allow-clear="false"
                                    :required="true"
                                />
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">{{ __('profile.preferences.timezone_label') }}</label>
                                <x-custom.forms.select2
                                    model="prefTimezone"
                                    :label="__('profile.preferences.timezone_label')"
                                    :placeholder="__('profile.preferences.timezone_placeholder')"
                                    :data="$prefTimezoneOptions"
                                    :allow-clear="false"
                                    :required="true"
                                />
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">{{ __('profile.preferences.date_format_label') }}</label>
                                <x-custom.forms.select2
                                    model="prefDateFormat"
                                    :label="__('profile.preferences.date_format_label')"
                                    :placeholder="__('profile.preferences.date_format_placeholder')"
                                    :data="$prefDateFormatOptions"
                                    :allow-clear="false"
                                    :required="true"
                                />
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">{{ __('profile.preferences.table_density_label') }}</label>
                                <x-custom.forms.select2
                                    model="prefTableDensity"
                                    :label="__('profile.preferences.table_density_label')"
                                    :placeholder="__('profile.preferences.table_density_placeholder')"
                                    :data="$prefDensityOptions"
                                    :allow-clear="false"
                                    :required="true"
                                />
                            </div>
                            <div class="col-12 d-flex justify-content-end pt-2">
                                <button type="submit" class="btn btn-primary rounded-pill px-4"
                                    wire:loading.attr="disabled" wire:target="savePreferences">
                                    <span wire:loading.remove wire:target="savePreferences">
                                        <em class="icon ni ni-check me-1"></em>{{ __('profile.preferences.save_btn') }}
                                    </span>
                                    <span wire:loading wire:target="savePreferences" style="display: none;">
                                        <span class="spinner-border spinner-border-sm me-1"></span>{{ __('profile.preferences.saving_btn') }}
                                    </span>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        @endif
    </div>
</div>
