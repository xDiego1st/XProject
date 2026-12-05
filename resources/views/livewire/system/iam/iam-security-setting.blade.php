<div class="nk-content-body" x-data="{ activeTab: 'all' }" wire:init="loadDataInit">
    @include('livewire.system.iam.partials.iam-styles')

    <div class="sec-main-content-wrap">
        <!-- ========================================================================= -->
        <!-- 1. TOP HERO BANNER & REAL-TIME CONTROLS                                   -->
        <!-- ========================================================================= -->
        <div class="sec-hero-banner p-3 p-md-4 mb-4 text-white position-relative">
            <div class="sec-hero-glow" aria-hidden="true"></div>
            <div class="row align-items-center g-3 position-relative" style="z-index: 2;">
                <div class="col-lg-7">
                    <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                        <x-custom.badge.live-status color="emerald" theme="light" label="LIVE HARDENING • SHIELD ACTIVE" />
                        @if($lastSavedAt)
                            <span class="badge bg-dark bg-opacity-50 text-white-50 border border-white border-opacity-10 px-2 py-1 small">
                                <em class="icon ni ni-clock me-1"></em>Tersimpan: {{ $lastSavedAt }}
                            </span>
                        @endif
                    </div>
                    <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                        <h2 class="text-white fw-bold mb-0" style="font-size: clamp(1.3rem, 2.8vw, 1.85rem);">
                            IAM Security &amp; Hardening Governance
                        </h2>
                        <x-custom.tooltip-hint light text="Pusat kendali lima lapis keamanan akun: verifikasi 2 langkah (2FA), aturan kekuatan sandi, proteksi salah sandi berulang, batas waktu sesi menganggur, dan daftar IP admin terpercaya." />
                    </div>
                    <p class="text-white-50 mb-0 small" style="line-height: 1.5;">
                        Pusat kendali kebijakan keamanan global, proteksi serangan brute-force, tata kelola masa sesi, dan sertifikasi kepatuhan sistem portal.
                    </p>
                </div>
                <div class="col-lg-5 text-lg-end">
                    <div class="d-flex align-items-center justify-content-lg-end gap-2 flex-wrap">
                        <!-- Quick Presets Dropdown -->
                        <div class="dropdown position-relative" style="z-index: 1050;">
                            <x-custom.button variant="white"
                                icon="ni-layers"
                                iconColor="text-info"
                                dropdown
                                data-tooltip="Terapkan paket pengaturan keamanan siap pakai dalam satu klik"
                                data-bs-placement="bottom">
                                Pilih Blueprint
                            </x-custom.button>
                            <ul class="dropdown-menu dropdown-menu-end border border-light rounded-12 p-2" style="min-width: min(320px, calc(100vw - 24px)); max-width: calc(100vw - 24px);">
                                <li>
                                    <a class="dropdown-item rounded-8 py-2" href="#" wire:click="applyPreset('enterprise')">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="sec-icon-circle" style="width: 32px; height: 32px; font-size: 15px; background: linear-gradient(135deg, #059669, #10b981);">
                                                <em class="icon ni ni-shield-check"></em>
                                            </div>
                                            <div>
                                                <div class="fw-bold text-dark">High-Security Enterprise</div>
                                                <div class="small text-muted">2FA Wajib, 10 Karakter, 60m Timeout</div>
                                            </div>
                                        </div>
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item rounded-8 py-2" href="#" wire:click="applyPreset('standard')">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="sec-icon-circle" style="width: 32px; height: 32px; font-size: 15px; background: linear-gradient(135deg, #2563eb, #3b82f6);">
                                                <em class="icon ni ni-shield-half"></em>
                                            </div>
                                            <div>
                                                <div class="fw-bold text-dark">Balanced Standard</div>
                                                <div class="small text-muted">Rekomendasi operasional harian</div>
                                            </div>
                                        </div>
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item rounded-8 py-2" href="#" wire:click="applyPreset('flexible')">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="sec-icon-circle" style="width: 32px; height: 32px; font-size: 15px; background: linear-gradient(135deg, #d97706, #f59e0b);">
                                                <em class="icon ni ni-unlock"></em>
                                            </div>
                                            <div>
                                                <div class="fw-bold text-dark">Flexible Dev Mode</div>
                                                <div class="small text-muted">Akses santai untuk uji coba sistem</div>
                                            </div>
                                        </div>
                                    </a>
                                </li>
                            </ul>
                        </div>

                        <!-- Desktop Top Save Button -->
                        <x-custom.button variant="primary" icon="ni-save" loading="saveSettings" wire:click="saveSettings">
                            Simpan Konfigurasi
                        </x-custom.button>
                    </div>
                </div>
            </div>
        </div>

        <!-- ========================================================================= -->
        <!-- 1.5 QUICK IAM NAVIGATION TABS                                            -->
        <!-- ========================================================================= -->
        @include('livewire.system.iam.partials.iam-navigation', ['active' => 'settings'])

        @if (! $readyToLoad)
            <x-custom.shimmer.metric-cards :count="4" class="mb-4" />
            <x-custom.shimmer.cards-grid :count="4" />
        @else
        <!-- ========================================================================= -->
        <!-- 2. COLORFUL TOP METRIC STATS                                              -->
        <!-- ========================================================================= -->
        <div class="row g-3 mb-4">
            <!-- 1. Security Posture Score -->
            <div class="col-6 col-lg-3">
                <div class="sec-stat-card sec-card-emerald p-3 p-md-4 h-100">
                    <div class="d-flex align-items-start justify-content-between mb-2">
                        <div>
                            <span class="text-muted small fw-bold text-uppercase d-block" style="font-size: 11px;">Skor Postur Keamanan</span>
                            <div class="d-flex align-items-baseline gap-2 mt-1">
                                <h3 class="fw-bold mb-0 text-dark" style="font-size: clamp(1.4rem, 2.5vw, 1.85rem);">
                                    {{ $securityPosture['score'] }}<span class="text-muted fs-6">/100</span>
                                </h3>
                                <span class="badge {{ $securityPosture['badge_class'] }} rounded-pill px-2 py-0 fw-bold" style="font-size: 10px;">
                                    {{ $securityPosture['grade'] }}
                                </span>
                            </div>
                        </div>
                        <div class="sec-icon-circle" style="background: {{ $securityPosture['bg_gradient'] }};">
                            <em class="icon ni ni-shield-check"></em>
                        </div>
                    </div>
                    <div class="progress progress-sm rounded-pill mt-3 mb-2" style="height: 6px; background: #e2e8f0;">
                        <div class="progress-bar rounded-pill" role="progressbar" style="width: {{ $securityPosture['score'] }}%; background: {{ $securityPosture['bg_gradient'] }};" aria-valuenow="{{ $securityPosture['score'] }}" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                    <span class="small fw-semibold d-block text-truncate" style="color: {{ $securityPosture['text_color'] }}; font-size: 11px;">
                        <em class="icon ni ni-check-circle me-1"></em>{{ $securityPosture['status'] }}
                    </span>
                </div>
            </div>

            <!-- 2. Two-Factor Authentication -->
            <div class="col-6 col-lg-3">
                <div class="sec-stat-card sec-card-indigo p-3 p-md-4 h-100">
                    <div class="d-flex align-items-start justify-content-between mb-2">
                        <div>
                            <span class="text-muted small fw-bold text-uppercase d-block" style="font-size: 11px;">Kebijakan 2FA</span>
                            <div class="mt-1">
                                @if($require2fa)
                                    <span class="badge bg-success text-white rounded-pill px-2 py-1 fw-bold" style="font-size: 11px;">
                                        <em class="icon ni ni-shield-check me-1"></em>WAJIB AKTIF
                                    </span>
                                @else
                                    <span class="badge bg-info text-white rounded-pill px-2 py-1 fw-bold" style="font-size: 11px;">
                                        <em class="icon ni ni-shield-half me-1"></em>OPSIONAL
                                    </span>
                                @endif
                            </div>
                        </div>
                        <div class="sec-icon-circle" style="background: linear-gradient(135deg, #4f46e5, #6366f1);">
                            <em class="icon ni ni-lock-alt"></em>
                        </div>
                    </div>
                    <div class="small text-muted mt-3 pt-1 border-top" style="font-size: 11.5px;">
                        Role Pendaftaran: <strong class="text-dark">{{ $defaultUserRole }}</strong>
                    </div>
                </div>
            </div>

            <!-- 3. Brute Force Protection -->
            <div class="col-6 col-lg-3">
                <div class="sec-stat-card sec-card-rose p-3 p-md-4 h-100">
                    <div class="d-flex align-items-start justify-content-between mb-2">
                        <div>
                            <span class="text-muted small fw-bold text-uppercase d-block" style="font-size: 11px;">Brute Force Shield</span>
                            <h4 class="fw-bold mb-0 mt-1 text-dark" style="font-size: clamp(1.1rem, 2vw, 1.4rem);">
                                {{ $maxLoginAttempts }}x Percobaan
                            </h4>
                        </div>
                        <div class="sec-icon-circle" style="background: linear-gradient(135deg, #e11d48, #ea580c);">
                            <em class="icon ni ni-shield-alert"></em>
                        </div>
                    </div>
                    <div class="small text-muted mt-3 pt-1 border-top" style="font-size: 11.5px;">
                        Kunci Akun: <strong class="text-danger">{{ $lockoutDurationMinutes }} Menit</strong>
                    </div>
                </div>
            </div>

            <!-- 4. Session Governance -->
            <div class="col-6 col-lg-3">
                <div class="sec-stat-card sec-card-amber p-3 p-md-4 h-100">
                    <div class="d-flex align-items-start justify-content-between mb-2">
                        <div>
                            <span class="text-muted small fw-bold text-uppercase d-block" style="font-size: 11px;">Masa Idle Sesi</span>
                            <h4 class="fw-bold mb-0 mt-1 text-dark" style="font-size: clamp(1.1rem, 2vw, 1.4rem);">
                                {{ $sessionTimeoutMinutes }} Menit
                            </h4>
                        </div>
                        <div class="sec-icon-circle" style="background: linear-gradient(135deg, #d97706, #f59e0b);">
                            <em class="icon ni ni-clock"></em>
                        </div>
                    </div>
                    <div class="small text-muted mt-3 pt-1 border-top" style="font-size: 11.5px;">
                        Sesi Tunggal: <strong class="{{ $singleSessionPerUser ? 'text-success' : 'text-muted' }}">{{ $singleSessionPerUser ? 'Aktif' : 'Bebas' }}</strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- ========================================================================= -->
        <!-- 3. MOBILE QUICK TABS (HORIZONTAL SWIPE)                                   -->
        <!-- ========================================================================= -->
        <x-custom.tabs.scrollable-nav id="iamSecuritySettingTabs" card-class="mb-3">
            <x-custom.tabs.tab-pill
                alpine-active="activeTab === 'all'"
                @click="activeTab = 'all'"
                icon="ni-grid-sq"
                icon-color="text-primary"
                title="Semua Modul"
                data-bs-toggle="tooltip"
                data-bs-placement="bottom"
                data-bs-title="Tampilkan seluruh kartu pengaturan keamanan sekaligus"
                theme="primary" />
            <x-custom.tabs.tab-pill
                alpine-active="activeTab === 'auth'"
                @click="activeTab = 'auth'"
                icon="ni-shield-half"
                icon-color="text-indigo"
                title="Autentikasi & 2FA"
                data-bs-toggle="tooltip"
                data-bs-placement="bottom"
                data-bs-title="Atur kewajiban OTP 2 langkah, peran bawaan pendaftar baru, dan notifikasi login perangkat asing"
                theme="indigo" />
            <x-custom.tabs.tab-pill
                alpine-active="activeTab === 'password'"
                @click="activeTab = 'password'"
                icon="ni-lock-alt"
                icon-color="text-success"
                title="Kebijakan Password"
                data-bs-toggle="tooltip"
                data-bs-placement="bottom"
                data-bs-title="Atur panjang minimal kata sandi, kombinasi huruf/angka/simbol, dan masa kedaluwarsa sandi"
                theme="emerald" />
            <x-custom.tabs.tab-pill
                alpine-active="activeTab === 'brute_force'"
                @click="activeTab = 'brute_force'"
                icon="ni-shield-alert"
                icon-color="text-danger"
                title="Brute Force & Rate Limit"
                data-bs-toggle="tooltip"
                data-bs-placement="bottom"
                data-bs-title="Batasi jumlah salah kata sandi berturut-turut dan lama penguncian akun sementara"
                theme="rose" />
            <x-custom.tabs.tab-pill
                alpine-active="activeTab === 'session'"
                @click="activeTab = 'session'"
                icon="ni-clock"
                icon-color="text-warning"
                title="Sesi & Perangkat"
                data-bs-toggle="tooltip"
                data-bs-placement="bottom"
                data-bs-title="Atur batas waktu keluar otomatis saat tidak aktif (idle) dan pembatasan login satu perangkat"
                theme="amber" />
            <x-custom.tabs.tab-pill
                alpine-active="activeTab === 'firewall'"
                @click="activeTab = 'firewall'"
                icon="ni-server"
                icon-color="text-purple"
                title="Firewall & Whitelist IP"
                data-bs-toggle="tooltip"
                data-bs-placement="bottom"
                data-bs-title="Batasi akses halaman sistem hanya untuk alamat IP jaringan kantor yang terdaftar"
                theme="purple" />
        </x-custom.tabs.scrollable-nav>

        <!-- ========================================================================= -->
        <!-- 4. MAIN CONFIGURATION CARDS                                               -->
        <!-- ========================================================================= -->
        <form wire:submit.prevent="saveSettings">
            <div class="row g-gs">

                <!-- ----------------------------------------------------------------- -->
                <!-- CARD 1: AUTENTIKASI & MULTI-FAKTOR (2FA)                          -->
                <!-- ----------------------------------------------------------------- -->
                <div class="col-12 col-xl-6" x-show="activeTab === 'all' || activeTab === 'auth'" x-transition>
                    <div class="sec-section-card h-100">
                        <div class="sec-card-header sec-header-indigo">
                            <div class="d-flex align-items-center gap-2">
                                <div class="sec-icon-circle" style="width: 38px; height: 38px; font-size: 18px; background: linear-gradient(135deg, #4f46e5, #6366f1);">
                                    <em class="icon ni ni-shield-half"></em>
                                </div>
                                <div>
                                    <h6 class="mb-0 fw-bold text-dark">Autentikasi &amp; Multi-Faktor (2FA)</h6>
                                    <span class="text-muted small">Kebijakan login dasar dan perlindungan akun berlapis.</span>
                                </div>
                            </div>
                            <span class="badge text-white fw-bold rounded-pill px-2 py-1 shadow-sm" style="background: linear-gradient(135deg, #4f46e5, #6366f1); font-size: 11px;">Layer 1</span>
                        </div>

                        <div class="p-3 p-md-4">
                            <!-- Toggle: Require 2FA -->
                            <div class="sec-switch-box mb-3 {{ $require2fa ? 'active' : '' }}" @click="$refs.require2faInput.click()">
                                <div class="d-flex align-items-start gap-3">
                                    <em class="icon ni ni-security fs-4 {{ $require2fa ? 'text-success' : 'text-muted' }} mt-1"></em>
                                    <div>
                                        <div class="fw-bold text-dark">Wajibkan Autentikasi 2-Faktor (2FA)</div>
                                        <div class="text-muted small">Semua pengguna wajib memasukkan kode OTP Google Authenticator saat login.</div>
                                    </div>
                                </div>
                                <label class="sec-toggle-switch" @click.stop>
                                    <input type="checkbox" x-ref="require2faInput" wire:model.live="require2fa">
                                    <span class="sec-slider"></span>
                                </label>
                            </div>

                            <!-- Role Default Pengguna Baru -->
                            <div class="form-group mb-3">
                                <label class="form-label fw-bold text-dark small" for="defaultUserRole">
                                    <em class="icon ni ni-users text-primary me-1"></em>Role Default Pengguna Baru
                                </label>
                                @php
                                    $secDefaultRoleOptions = collect($availableRoles)->map(fn ($r) => ['value' => (string) $r, 'label' => (string) $r])->values()->all();
                                @endphp
                                <x-custom.forms.select2
                                    model="defaultUserRole"
                                    label="Role Default Pengguna Baru"
                                    placeholder="Pilih Role Default..."
                                    :required="true"
                                    :allow-clear="false"
                                    :data="$secDefaultRoleOptions" />
                                <div class="form-note text-muted small mt-1">
                                    Role bawaan yang otomatis ditetapkan untuk pengguna baru saat pertama kali mendaftar.
                                </div>
                                @error('defaultUserRole') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>

                            <!-- Remember Device Days -->
                            <div class="form-group mb-3">
                                <div class="d-flex align-items-center justify-content-between mb-1">
                                    <label class="form-label fw-bold text-dark small mb-0">
                                        <em class="icon ni ni-laptop text-info me-1"></em>Masa Ingat Perangkat (Remember Me)
                                    </label>
                                    <span class="badge bg-light text-dark fw-bold">{{ $rememberMeDays }} Hari</span>
                                </div>
                                <div class="d-flex align-items-center gap-2 flex-wrap mt-2">
                                    <button type="button" class="sec-pill-btn {{ $rememberMeDays == 7 ? 'active' : '' }}" wire:click="quickSet('rememberMeDays', 7)">7 Hari</button>
                                    <button type="button" class="sec-pill-btn {{ $rememberMeDays == 14 ? 'active' : '' }}" wire:click="quickSet('rememberMeDays', 14)">14 Hari</button>
                                    <button type="button" class="sec-pill-btn {{ $rememberMeDays == 30 ? 'active' : '' }}" wire:click="quickSet('rememberMeDays', 30)">30 Hari</button>
                                    <button type="button" class="sec-pill-btn {{ $rememberMeDays == 60 ? 'active' : '' }}" wire:click="quickSet('rememberMeDays', 60)">60 Hari</button>
                                </div>
                                @error('rememberMeDays') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>

                            <!-- Toggle: Login Alert Notification -->
                            <div class="sec-switch-box {{ $loginAlertNotification ? 'active' : '' }}" @click="$refs.loginAlertInput.click()">
                                <div class="d-flex align-items-start gap-3">
                                    <em class="icon ni ni-bell fs-4 {{ $loginAlertNotification ? 'text-success' : 'text-muted' }} mt-1"></em>
                                    <div>
                                        <div class="fw-bold text-dark">Peringatan Login Perangkat Baru</div>
                                        <div class="text-muted small">Kirim email pemberitahuan ke pengguna jika terdeteksi login dari browser asing.</div>
                                    </div>
                                </div>
                                <label class="sec-toggle-switch" @click.stop>
                                    <input type="checkbox" x-ref="loginAlertInput" wire:model.live="loginAlertNotification">
                                    <span class="sec-slider"></span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ----------------------------------------------------------------- -->
                <!-- CARD 2: KREDENSIAL & KEBIJAKAN PASSWORD                           -->
                <!-- ----------------------------------------------------------------- -->
                <div class="col-12 col-xl-6" x-show="activeTab === 'all' || activeTab === 'password'" x-transition>
                    <div class="sec-section-card h-100">
                        <div class="sec-card-header sec-header-emerald">
                            <div class="d-flex align-items-center gap-2">
                                <div class="sec-icon-circle" style="width: 38px; height: 38px; font-size: 18px; background: linear-gradient(135deg, #059669, #10b981);">
                                    <em class="icon ni ni-lock-alt"></em>
                                </div>
                                <div>
                                    <h6 class="mb-0 fw-bold text-dark">Kebijakan Password &amp; Kredensial</h6>
                                    <span class="text-muted small">Standar kekuatan kata sandi dan siklus kadaluarsa akun.</span>
                                </div>
                            </div>
                            <span class="badge text-white fw-bold rounded-pill px-2 py-1 shadow-sm" style="background: linear-gradient(135deg, #059669, #10b981); font-size: 11px;">Layer 2</span>
                        </div>

                        <div class="p-3 p-md-4">
                            <!-- Password Expiry -->
                            <div class="form-group mb-3">
                                <div class="d-flex align-items-center justify-content-between mb-1">
                                    <label class="form-label fw-bold text-dark small mb-0">
                                        <em class="icon ni ni-calendar text-success me-1"></em>Kedaluwarsa Password
                                    </label>
                                    <span class="badge bg-light text-dark fw-bold">
                                        {{ $passwordExpiryDays > 0 ? $passwordExpiryDays . ' Hari' : 'Tidak Pernah Expire' }}
                                    </span>
                                </div>
                                <div class="d-flex align-items-center gap-2 flex-wrap my-2">
                                    <button type="button" class="sec-pill-btn {{ $passwordExpiryDays == 30 ? 'active' : '' }}" wire:click="quickSet('passwordExpiryDays', 30)">30 Hari</button>
                                    <button type="button" class="sec-pill-btn {{ $passwordExpiryDays == 60 ? 'active' : '' }}" wire:click="quickSet('passwordExpiryDays', 60)">60 Hari</button>
                                    <button type="button" class="sec-pill-btn {{ $passwordExpiryDays == 90 ? 'active' : '' }}" wire:click="quickSet('passwordExpiryDays', 90)">90 Hari</button>
                                    <button type="button" class="sec-pill-btn {{ $passwordExpiryDays == 0 ? 'active' : '' }}" wire:click="quickSet('passwordExpiryDays', 0)">Tanpa Batas (0)</button>
                                </div>
                                <div class="form-note text-muted small">Pengguna akan diminta memperbarui kata sandi secara berkala.</div>
                                @error('passwordExpiryDays') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>

                            <!-- Min Password Length -->
                            <div class="form-group mb-3">
                                <div class="d-flex align-items-center justify-content-between mb-1">
                                    <label class="form-label fw-bold text-dark small mb-0">
                                        <em class="icon ni ni-text text-primary me-1"></em>Panjang Karakter Minimal
                                    </label>
                                    <span class="badge bg-primary bg-opacity-15 text-primary fw-bold">{{ $minPasswordLength }} Karakter</span>
                                </div>
                                <div class="d-flex align-items-center gap-2 flex-wrap my-2">
                                    <button type="button" class="sec-pill-btn {{ $minPasswordLength == 6 ? 'active' : '' }}" wire:click="quickSet('minPasswordLength', 6)">6 Karakter</button>
                                    <button type="button" class="sec-pill-btn {{ $minPasswordLength == 8 ? 'active' : '' }}" wire:click="quickSet('minPasswordLength', 8)">8 Karakter (Standar)</button>
                                    <button type="button" class="sec-pill-btn {{ $minPasswordLength == 10 ? 'active' : '' }}" wire:click="quickSet('minPasswordLength', 10)">10 Karakter (Kuat)</button>
                                    <button type="button" class="sec-pill-btn {{ $minPasswordLength == 12 ? 'active' : '' }}" wire:click="quickSet('minPasswordLength', 12)">12 Karakter (Maksimal)</button>
                                </div>
                                @error('minPasswordLength') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>

                            <!-- Complexity Switches Grid -->
                            <div class="row g-2 mb-3">
                                <div class="col-12 col-sm-4">
                                    <div class="sec-switch-box p-2 {{ $requireUppercase ? 'active' : '' }}" @click="$refs.uppercaseInput.click()">
                                        <span class="small fw-bold text-dark">Huruf Besar (A-Z)</span>
                                        <label class="sec-toggle-switch" style="width: 42px; height: 24px;" @click.stop>
                                            <input type="checkbox" x-ref="uppercaseInput" wire:model.live="requireUppercase">
                                            <span class="sec-slider"></span>
                                        </label>
                                    </div>
                                </div>
                                <div class="col-12 col-sm-4">
                                    <div class="sec-switch-box p-2 {{ $requireNumeric ? 'active' : '' }}" @click="$refs.numericInput.click()">
                                        <span class="small fw-bold text-dark">Angka (0-9)</span>
                                        <label class="sec-toggle-switch" style="width: 42px; height: 24px;" @click.stop>
                                            <input type="checkbox" x-ref="numericInput" wire:model.live="requireNumeric">
                                            <span class="sec-slider"></span>
                                        </label>
                                    </div>
                                </div>
                                <div class="col-12 col-sm-4">
                                    <div class="sec-switch-box p-2 {{ $requireSpecialChar ? 'active' : '' }}" @click="$refs.specialCharInput.click()">
                                        <span class="small fw-bold text-dark">Simbol (!@#$)</span>
                                        <label class="sec-toggle-switch" style="width: 42px; height: 24px;" @click.stop>
                                            <input type="checkbox" x-ref="specialCharInput" wire:model.live="requireSpecialChar">
                                            <span class="sec-slider"></span>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <!-- Prevent Password Reuse -->
                            <div class="form-group">
                                <label class="form-label fw-bold text-dark small" for="passwordHistoryCount">
                                    <em class="icon ni ni-history text-secondary me-1"></em>Cegah Penggunaan Ulang Password Lama
                                </label>
                                <div class="input-group">
                                    <input type="number" class="form-control sec-input" id="passwordHistoryCount" wire:model="passwordHistoryCount" min="0" max="10">
                                    <span class="input-group-text bg-light text-muted small">password terakhir</span>
                                </div>
                                <div class="form-note text-muted small mt-1">Pengguna dilarang memakai kembali sejumlah password yang pernah digunakan sebelumnya.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ----------------------------------------------------------------- -->
                <!-- CARD 3: PROTEKSI BRUTE FORCE & RATE LIMIT                         -->
                <!-- ----------------------------------------------------------------- -->
                <div class="col-12 col-xl-6" x-show="activeTab === 'all' || activeTab === 'brute_force'" x-transition>
                    <div class="sec-section-card h-100">
                        <div class="sec-card-header sec-header-rose">
                            <div class="d-flex align-items-center gap-2">
                                <div class="sec-icon-circle" style="width: 38px; height: 38px; font-size: 18px; background: linear-gradient(135deg, #e11d48, #ea580c);">
                                    <em class="icon ni ni-shield-alert"></em>
                                </div>
                                <div>
                                    <h6 class="mb-0 fw-bold text-dark">Proteksi Brute-Force &amp; Rate Limit</h6>
                                    <span class="text-muted small">Pencegahan serangan penembakan kata sandi otomatis &amp; bot.</span>
                                </div>
                            </div>
                            <span class="badge text-white fw-bold rounded-pill px-2 py-1 shadow-sm" style="background: linear-gradient(135deg, #e11d48, #ea580c); font-size: 11px;">Layer 3</span>
                        </div>

                        <div class="p-3 p-md-4">
                            <!-- Max Login Attempts -->
                            <div class="form-group mb-3">
                                <div class="d-flex align-items-center justify-content-between mb-1">
                                    <label class="form-label fw-bold text-dark small mb-0">
                                        <em class="icon ni ni-user-cross text-danger me-1"></em>Batas Percobaan Login Gagal
                                    </label>
                                    <span class="badge bg-danger bg-opacity-15 text-danger fw-bold">{{ $maxLoginAttempts }} Kali Percobaan</span>
                                </div>
                                <div class="d-flex align-items-center gap-2 flex-wrap my-2">
                                    <button type="button" class="sec-pill-btn {{ $maxLoginAttempts == 3 ? 'active' : '' }}" wire:click="quickSet('maxLoginAttempts', 3)">3 Kali (Ketat)</button>
                                    <button type="button" class="sec-pill-btn {{ $maxLoginAttempts == 5 ? 'active' : '' }}" wire:click="quickSet('maxLoginAttempts', 5)">5 Kali (Rekomendasi)</button>
                                    <button type="button" class="sec-pill-btn {{ $maxLoginAttempts == 10 ? 'active' : '' }}" wire:click="quickSet('maxLoginAttempts', 10)">10 Kali (Longgar)</button>
                                </div>
                                <div class="form-note text-muted small">Akun akan dikunci sementara jika gagal memasukkan kredensial melebihi batas ini.</div>
                                @error('maxLoginAttempts') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>

                            <!-- Lockout Duration -->
                            <div class="form-group mb-3">
                                <div class="d-flex align-items-center justify-content-between mb-1">
                                    <label class="form-label fw-bold text-dark small mb-0">
                                        <em class="icon ni ni-timer text-warning me-1"></em>Durasi Penguncian Akun (Lockout)
                                    </label>
                                    <span class="badge bg-warning bg-opacity-15 text-warning fw-bold">{{ $lockoutDurationMinutes }} Menit</span>
                                </div>
                                <div class="d-flex align-items-center gap-2 flex-wrap my-2">
                                    <button type="button" class="sec-pill-btn {{ $lockoutDurationMinutes == 5 ? 'active' : '' }}" wire:click="quickSet('lockoutDurationMinutes', 5)">5 Menit</button>
                                    <button type="button" class="sec-pill-btn {{ $lockoutDurationMinutes == 15 ? 'active' : '' }}" wire:click="quickSet('lockoutDurationMinutes', 15)">15 Menit</button>
                                    <button type="button" class="sec-pill-btn {{ $lockoutDurationMinutes == 30 ? 'active' : '' }}" wire:click="quickSet('lockoutDurationMinutes', 30)">30 Menit</button>
                                    <button type="button" class="sec-pill-btn {{ $lockoutDurationMinutes == 60 ? 'active' : '' }}" wire:click="quickSet('lockoutDurationMinutes', 60)">60 Menit</button>
                                </div>
                                @error('lockoutDurationMinutes') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>

                            <!-- Toggle: Auto Block Malicious IP -->
                            <div class="sec-switch-box {{ $autoBlockIp ? 'active' : '' }}" @click="$refs.autoBlockInput.click()">
                                <div class="d-flex align-items-start gap-3">
                                    <em class="icon ni ni-crosshair fs-4 {{ $autoBlockIp ? 'text-danger' : 'text-muted' }} mt-1"></em>
                                    <div>
                                        <div class="fw-bold text-dark">Auto-Isolasi IP Mencurigakan</div>
                                        <div class="text-muted small">Blokir otomatis IP pengakses jika melakukan kegagalan login berulang lintas akun.</div>
                                    </div>
                                </div>
                                <label class="sec-toggle-switch" @click.stop>
                                    <input type="checkbox" x-ref="autoBlockInput" wire:model.live="autoBlockIp">
                                    <span class="sec-slider"></span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ----------------------------------------------------------------- -->
                <!-- CARD 4: MANAJEMEN SESI & PERANGKAT                                -->
                <!-- ----------------------------------------------------------------- -->
                <div class="col-12 col-xl-6" x-show="activeTab === 'all' || activeTab === 'session'" x-transition>
                    <div class="sec-section-card h-100">
                        <div class="sec-card-header sec-header-amber">
                            <div class="d-flex align-items-center gap-2">
                                <div class="sec-icon-circle" style="width: 38px; height: 38px; font-size: 18px; background: linear-gradient(135deg, #d97706, #f59e0b);">
                                    <em class="icon ni ni-clock"></em>
                                </div>
                                <div>
                                    <h6 class="mb-0 fw-bold text-dark">Manajemen Sesi &amp; Idle Timeout</h6>
                                    <span class="text-muted small">Pengendalian masa aktif token sesi dan batasan login ganda.</span>
                                </div>
                            </div>
                            <span class="badge text-white fw-bold rounded-pill px-2 py-1 shadow-sm" style="background: linear-gradient(135deg, #d97706, #f59e0b); font-size: 11px;">Layer 4</span>
                        </div>

                        <div class="p-3 p-md-4">
                            <!-- Session Idle Timeout -->
                            <div class="form-group mb-3">
                                <div class="d-flex align-items-center justify-content-between mb-1">
                                    <label class="form-label fw-bold text-dark small mb-0">
                                        <em class="icon ni ni-stopwatch text-warning me-1"></em>Batas Waktu Tidak Aktif (Idle Timeout)
                                    </label>
                                    <span class="badge bg-light text-dark fw-bold">{{ $sessionTimeoutMinutes }} Menit ({{ round($sessionTimeoutMinutes / 60, 1) }} Jam)</span>
                                </div>
                                <div class="d-flex align-items-center gap-2 flex-wrap my-2">
                                    <button type="button" class="sec-pill-btn {{ $sessionTimeoutMinutes == 30 ? 'active' : '' }}" wire:click="quickSet('sessionTimeoutMinutes', 30)">30 Menit</button>
                                    <button type="button" class="sec-pill-btn {{ $sessionTimeoutMinutes == 60 ? 'active' : '' }}" wire:click="quickSet('sessionTimeoutMinutes', 60)">60 Menit</button>
                                    <button type="button" class="sec-pill-btn {{ $sessionTimeoutMinutes == 120 ? 'active' : '' }}" wire:click="quickSet('sessionTimeoutMinutes', 120)">120 Menit (2 Jam)</button>
                                    <button type="button" class="sec-pill-btn {{ $sessionTimeoutMinutes == 240 ? 'active' : '' }}" wire:click="quickSet('sessionTimeoutMinutes', 240)">240 Menit (4 Jam)</button>
                                </div>
                                <div class="form-note text-muted small">Sesi pengguna akan otomatis di-logout jika tidak ada aktivitas di browser.</div>
                                @error('sessionTimeoutMinutes') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>

                            <!-- Single Session Per User -->
                            <div class="sec-switch-box mb-3 {{ $singleSessionPerUser ? 'active' : '' }}" @click="$refs.singleSessionInput.click()">
                                <div class="d-flex align-items-start gap-3">
                                    <em class="icon ni ni-device fs-4 {{ $singleSessionPerUser ? 'text-success' : 'text-muted' }} mt-1"></em>
                                    <div>
                                        <div class="fw-bold text-dark">Batasi Sesi Tunggal (Single Session)</div>
                                        <div class="text-muted small">Otomatis cabut sesi lama jika akun yang sama login di perangkat lain.</div>
                                    </div>
                                </div>
                                <label class="sec-toggle-switch" @click.stop>
                                    <input type="checkbox" x-ref="singleSessionInput" wire:model.live="singleSessionPerUser">
                                    <span class="sec-slider"></span>
                                </label>
                            </div>

                            <!-- Strict IP Binding -->
                            <div class="sec-switch-box mb-3 {{ $strictSessionIp ? 'active' : '' }}" @click="$refs.strictIpInput.click()">
                                <div class="d-flex align-items-start gap-3">
                                    <em class="icon ni ni-shield-check fs-4 {{ $strictSessionIp ? 'text-success' : 'text-muted' }} mt-1"></em>
                                    <div>
                                        <div class="fw-bold text-dark d-inline-flex align-items-center gap-1">
                                            <span>Strict IP Binding</span>
                                            <x-custom.tooltip-hint text="Mengikat sesi login ke alamat IP saat masuk. Jika jaringan pengguna berpindah IP mendadak, pengguna diminta login ulang demi mencegah pembajakan sesi." />
                                        </div>
                                        <div class="text-muted small">Logout paksa sesi jika alamat IP pengguna berubah tiba-tiba saat bekerja.</div>
                                    </div>
                                </div>
                                <label class="sec-toggle-switch" @click.stop>
                                    <input type="checkbox" x-ref="strictIpInput" wire:model.live="strictSessionIp">
                                    <span class="sec-slider"></span>
                                </label>
                            </div>

                            <!-- Emergency Action: Revoke All Sessions -->
                            <div class="p-3 sec-emergency-box rounded-12 border mt-2">
                                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                    <div>
                                        <div class="fw-bold text-danger small"><em class="icon ni ni-alert-circle me-1"></em>Aksi Darurat Sesi</div>
                                        <div class="text-muted small" style="font-size: 11px;">Putus paksa seluruh sesi pengguna aktif selain akun Anda saat ini.</div>
                                    </div>
                                    <button type="button"
                                        class="btn btn-danger btn-sm rounded-pill px-3"
                                        @click.prevent="$confirmAction($wire, 'revokeAllSessions', null, 'PERINGATAN: Seluruh pengguna yang sedang login akan dipaksa logout. Lanjutkan tindakan ini?', true)"
                                        wire:loading.attr="disabled"
                                        wire:target="revokeAllSessions"
                                        data-bs-toggle="tooltip"
                                        data-bs-title="Keluarkan paksa semua akun yang sedang aktif login di perangkat mana pun kecuali sesi Anda">
                                        <span wire:loading.remove wire:target="revokeAllSessions">
                                            <em class="icon ni ni-power"></em> Putus Semua Sesi
                                        </span>
                                        <span wire:loading wire:target="revokeAllSessions" style="display: none;">
                                            <span class="spinner-border spinner-border-sm me-1"></span>Memutus...
                                        </span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ----------------------------------------------------------------- -->
                <!-- CARD 5: FIREWALL JARINGAN & WHITELIST IP                          -->
                <!-- ----------------------------------------------------------------- -->
                <div class="col-12" x-show="activeTab === 'all' || activeTab === 'firewall'" x-transition>
                    <div class="sec-section-card">
                        <div class="sec-card-header sec-header-purple">
                            <div class="d-flex align-items-center gap-2">
                                <div class="sec-icon-circle" style="width: 38px; height: 38px; font-size: 18px; background: linear-gradient(135deg, #7c3aed, #a855f7);">
                                    <em class="icon ni ni-server"></em>
                                </div>
                                <div>
                                    <h6 class="mb-0 fw-bold text-dark">Firewall Jaringan &amp; Whitelist IP Admin</h6>
                                    <span class="text-muted small">Pembatasan akses masuk modul administrator hanya dari alamat IP terpercaya.</span>
                                </div>
                            </div>
                            <span class="badge text-white fw-bold rounded-pill px-2 py-1 shadow-sm" style="background: linear-gradient(135deg, #7c3aed, #a855f7); font-size: 11px;">Layer 5</span>
                        </div>

                        <div class="p-3 p-md-4">
                            <div class="row g-3">
                                <div class="col-lg-6">
                                    <!-- Toggle: IP Whitelist -->
                                    <div class="sec-switch-box mb-3 {{ $ipWhitelistEnabled ? 'active' : '' }}" @click="$refs.ipWhitelistInput.click()">
                                        <div class="d-flex align-items-start gap-3">
                                            <em class="icon ni ni-network fs-4 {{ $ipWhitelistEnabled ? 'text-success' : 'text-muted' }} mt-1"></em>
                                            <div>
                                                <div class="fw-bold text-dark">Aktifkan Pembatasan IP Admin</div>
                                                <div class="text-muted small">Hanya IP di dalam daftar yang diizinkan membuka area kendali <code>/system/*</code>.</div>
                                            </div>
                                        </div>
                                        <label class="sec-toggle-switch" @click.stop>
                                            <input type="checkbox" x-ref="ipWhitelistInput" wire:model.live="ipWhitelistEnabled">
                                            <span class="sec-slider"></span>
                                        </label>
                                    </div>

                                    <div class="p-3 rounded-12 bg-primary bg-opacity-10 border border-primary border-opacity-20 mb-3">
                                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                            <div>
                                                <span class="text-muted small d-block">Alamat IP Anda Saat Ini:</span>
                                                <strong class="text-primary font-monospace fs-6">{{ $currentClientIp }}</strong>
                                            </div>
                                            <button type="button"
                                                class="btn btn-outline-primary btn-sm rounded-pill"
                                                wire:click="addCurrentIp"
                                                wire:loading.attr="disabled"
                                                wire:target="addCurrentIp"
                                                data-bs-toggle="tooltip"
                                                data-bs-title="Masukkan alamat IP perangkat Anda saat ini ke daftar IP yang diizinkan">
                                                <span wire:loading.remove wire:target="addCurrentIp">
                                                    <em class="icon ni ni-plus"></em> Tambahkan IP Saya
                                                </span>
                                                <span wire:loading wire:target="addCurrentIp" style="display: none;">
                                                    <span class="spinner-border spinner-border-sm me-1"></span>Menambahkan...
                                                </span>
                                            </button>
                                        </div>
                                    </div>

                                    <div class="alert alert-warning border-0 bg-warning bg-opacity-10 text-warning-emphasis small py-2 px-3 rounded-10">
                                        <em class="icon ni ni-alert-fill me-1"></em> Pastikan IP Anda masuk dalam daftar sebelum mengaktifkan fitur ini agar tidak terkunci keluar dari sistem.
                                    </div>
                                </div>

                                <div class="col-lg-6">
                                    <div class="form-group">
                                        <label class="form-label fw-bold text-dark small" for="ipWhitelist">
                                            Daftar Alamat IP Terpercaya (Whitelist)
                                        </label>
                                        <textarea class="form-control font-monospace small" id="ipWhitelist" wire:model="ipWhitelist" rows="5" placeholder="Contoh:&#10;127.0.0.1&#10;192.168.1.100&#10;36.88.12.45" style="border-radius: 12px; font-size: 13px; line-height: 1.6;"></textarea>
                                        <div class="form-note text-muted small mt-1">Pisahkan setiap alamat IP dengan baris baru (Enter). Mendukung IPv4 dan IPv6.</div>
                                        @error('ipWhitelist') <span class="text-danger small">{{ $message }}</span> @enderror
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Sudo Mode Confirmation (NFR-SEC-009) -->
            @if (! ($isSudoActive ?? false))
                <div class="sec-section-card p-3 mt-3 border border-warning">
                    <div class="row align-items-center g-3">
                        <div class="col-md-7">
                            <div class="d-flex align-items-center gap-2">
                                <em class="icon ni ni-lock-alt text-warning fs-4"></em>
                                <div>
                                    <div class="fw-bold text-dark small d-inline-flex align-items-center gap-1">
                                        <span>Konfirmasi Sudo Mode (10 Menit)</span>
                                        <x-custom.tooltip-hint text="Sudo Mode adalah pengaman ekstra yang meminta verifikasi ulang kata sandi Anda (berlaku 10 menit) sebelum mengubah kebijakan keamanan penting." />
                                    </div>
                                    <div class="text-muted small">Masukkan kata sandi akun Anda sebelum menyimpan perubahan kebijakan keamanan atau memutus semua sesi.</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-5">
                            <input type="password" class="form-control sec-input @error('sudoPassword') is-invalid @enderror"
                                wire:model="sudoPassword"
                                placeholder="Kata sandi Anda untuk Sudo Mode..."
                                autocomplete="current-password">
                            @error('sudoPassword') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>
            @endif

            <!-- Bottom Desktop Action Button -->
            <div class="d-none d-md-flex align-items-center justify-content-between mt-3 p-3 sec-bottom-bar rounded-16 border shadow-sm">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge {{ $securityPosture['badge_class'] }} rounded-pill px-3 py-1 fw-bold">
                        Skor: {{ $securityPosture['score'] }}/100 ({{ $securityPosture['grade'] }})
                    </span>
                    <span class="text-muted small">{{ $securityPosture['description'] }}</span>
                </div>
                <button type="submit"
                    class="btn btn-primary btn-lg rounded-pill px-4 fw-bold shadow-sm d-inline-flex align-items-center gap-2"
                    wire:loading.attr="disabled"
                    wire:target="saveSettings"
                    data-bs-toggle="tooltip"
                    data-bs-title="Simpan seluruh perubahan kebijakan keamanan global">
                    <span wire:loading.remove wire:target="saveSettings">
                        <em class="icon ni ni-save"></em> Simpan Konfigurasi Keamanan
                    </span>
                    <span wire:loading wire:target="saveSettings" style="display: none;">
                        <span class="spinner-border spinner-border-sm me-1" role="status"></span> Menyimpan Data...
                    </span>
                </button>
            </div>
        </form>
        @endif
    </div>

    <!-- ========================================================================= -->
    <!-- 5. STICKY MOBILE SAVE ACTION BAR                                          -->
    <!-- ========================================================================= -->
    <div class="sec-mobile-save-bar">
        <div class="d-flex align-items-center gap-2">
            <div class="sec-icon-circle" style="width: 36px; height: 36px; font-size: 16px; background: {{ $securityPosture['bg_gradient'] }};">
                <em class="icon ni ni-shield-check"></em>
            </div>
            <div>
                <div class="fw-bold text-dark small" style="font-size: 12px;">Skor: {{ $securityPosture['score'] }}/100</div>
                <div class="small fw-semibold" style="font-size: 10px; color: {{ $securityPosture['text_color'] }};">
                    {{ $securityPosture['grade'] }} • {{ $securityPosture['status'] }}
                </div>
            </div>
        </div>
        <x-custom.button variant="primary" size="sm" icon="ni-save" loading="saveSettings" wire:click="saveSettings">
            Simpan
        </x-custom.button>
    </div>
</div>
