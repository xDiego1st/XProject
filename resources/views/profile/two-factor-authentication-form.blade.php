<div class="two-factor-auth-card card shadow-sm border-0 rounded-4 overflow-hidden mb-4">
    <!-- Header Card -->
    <div class="card-inner border-bottom p-4 p-md-5 bg-white">
        <div class="d-flex flex-column flex-md-row align-items-start align-items-md-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="d-flex align-items-center justify-content-center flex-shrink-0 shadow-sm"
                    style="width: 52px; height: 52px; border-radius: 16px; 
                           background: {{ $this->enabled ? ($showingConfirmation ? 'linear-gradient(135deg, #6366f1 0%, #4f46e5 100%)' : 'linear-gradient(135deg, #10b981 0%, #059669 100%)') : 'linear-gradient(135deg, #f59e0b 0%, #d97706 100%)' }};">
                    <em class="icon ni {{ $this->enabled ? ($showingConfirmation ? 'ni-scan' : 'ni-shield-check') : 'ni-shield-alert' }} fs-2 text-white"></em>
                </div>
                <div>
                    <h5 class="fw-bold text-dark mb-1 d-flex align-items-center gap-2 flex-wrap">
                        <span>Autentikasi Dua Faktor (2FA)</span>
                    </h5>
                    <p class="text-muted text-sm mb-0">
                        Lapisan proteksi tingkat tinggi menggunakan kode OTP berbasis aplikasi (Google Authenticator / Authy).
                    </p>
                </div>
            </div>

            <!-- Status Pill Badge -->
            <div>
                @if ($this->enabled)
                    @if ($showingConfirmation)
                        <span class="badge rounded-pill px-3 py-2 fs-12px fw-bold bg-warning-subtle text-warning border border-warning">
                            <em class="icon ni ni-clock me-1"></em>MENUNGGU KONFIRMASI OTP
                        </span>
                    @else
                        <span class="badge rounded-pill px-3 py-2 fs-12px fw-bold bg-success-subtle text-success border border-success">
                            <em class="icon ni ni-check-circle me-1"></em>TERPROTEKSI PENUH (AKTIF)
                        </span>
                    @endif
                @else
                    <span class="badge rounded-pill px-3 py-2 fs-12px fw-bold bg-secondary-subtle text-secondary border border-secondary">
                        <em class="icon ni ni-shield-off me-1"></em>BELUM DIAKTIFKAN
                    </span>
                @endif
            </div>
        </div>
    </div>

    <!-- Body Card -->
    <div class="card-inner p-4 p-md-5 bg-white">
        {{-- Status Notification Banner --}}
        @if ($this->enabled)
            @if ($showingConfirmation)
                <div class="p-4 rounded-4 mb-4 d-flex align-items-start gap-3 border shadow-xs"
                    style="background: #fffbeb; border-color: #fde68a !important;">
                    <div class="flex-shrink-0 mt-1">
                        <em class="icon ni ni-alert-circle fs-3 text-warning"></em>
                    </div>
                    <div>
                        <h6 class="fw-bold text-dark mb-1">Langkah Terakhir: Selesaikan Pengaktifan 2FA</h6>
                        <p class="text-slate-700 text-sm mb-0" style="line-height: 1.6;">
                            Silakan pindai QR code berikut menggunakan aplikasi autentikator di ponsel cerdas Anda, lalu masukkan 6-digit kode verifikasi di bawah untuk mengaktifkan proteksi ganda.
                        </p>
                    </div>
                </div>
            @else
                <div class="p-4 rounded-4 mb-4 d-flex align-items-start gap-3 border shadow-xs"
                    style="background: #f0fdf4; border-color: #bbf7d0 !important;">
                    <div class="flex-shrink-0 mt-1">
                        <em class="icon ni ni-check-circle-fill fs-3 text-success"></em>
                    </div>
                    <div>
                        <h6 class="fw-bold text-dark mb-1">Akun Anda Telah Terlindungi 2FA</h6>
                        <p class="text-slate-700 text-sm mb-0" style="line-height: 1.6;">
                            Setiap upaya login ke panel administratif {{ config('platform.name', 'ProjectStarter') }} akan mewajibkan kode token acak yang diperbarui secara dinamis dari ponsel Anda. Perlindungan ini mencegah pengambilalihan akun meskipun kata sandi Anda diketahui pihak ketiga.
                        </p>
                    </div>
                </div>
            @endif
        @else
            <div class="p-4 rounded-4 mb-4 d-flex align-items-start gap-3 border shadow-xs profile-2fa-info-box">
                <div class="flex-shrink-0 mt-1">
                    <em class="icon ni ni-shield fs-3 profile-2fa-info-icon"></em>
                </div>
                <div>
                    <h6 class="fw-bold mb-1 profile-2fa-info-title">Tingkatkan Keamanan Akun Anda</h6>
                    <p class="text-sm mb-2 profile-2fa-info-desc" style="line-height: 1.6;">
                        Autentikasi Dua Faktor (2FA) menambahkan lapisan pertahanan ekstra pada akun administratif Anda. Ketika diaktifkan, Anda akan diminta memasukkan 6 digit kode dari aplikasi <strong>Google Authenticator</strong> atau <strong>Authy</strong> setiap kali login.
                    </p>
                    <div class="d-flex flex-wrap gap-3 mt-2 text-xs profile-2fa-info-benefits">
                        <span><em class="icon ni ni-check text-success me-1"></em>Mencegah Brute Force</span>
                        <span><em class="icon ni ni-check text-success me-1"></em>Proteksi Kebocoran Sandi</span>
                        <span><em class="icon ni ni-check text-success me-1"></em>Standar Enkripsi TOTP</span>
                    </div>
                </div>
            </div>
        @endif

        {{-- QR Code & Setup Key Section (When Setting Up) --}}
        @if ($this->enabled && $showingQrCode)
            <div class="p-4 p-md-4 rounded-4 border mb-4 shadow-xs profile-2fa-qr-box">
                <div class="row g-4 align-items-center">
                    <!-- Left: QR Code Display -->
                    <div class="col-12 col-md-5 text-center">
                        <div class="d-inline-block p-3 rounded-4 border shadow-sm mb-2 profile-qr-wrapper">
                            {!! $this->user->twoFactorQrCodeSvg() !!}
                        </div>
                        <div class="text-muted text-xs">Pindai kode QR di atas dengan aplikasi autentikator</div>
                    </div>

                    <!-- Right: Instructions & Setup Key -->
                    <div class="col-12 col-md-7">
                        <h6 class="fw-bold mb-2 d-flex align-items-center gap-1.5 profile-2fa-info-title">
                            <em class="icon ni ni-help-fill text-primary"></em> Panduan Pengaktifan Cepat
                        </h6>
                        <ol class="text-sm profile-2fa-info-desc ps-3 mb-3" style="line-height: 1.6;">
                            <li>Buka aplikasi <strong>Google Authenticator</strong> atau <strong>Authy</strong> di smartphone Anda.</li>
                            <li>Pilih tombol <strong>Tambah Akun (+)</strong> lalu pilih <strong>Pindai Kode QR</strong>.</li>
                            <li>Arahkan kamera smartphone ke kode QR di samping.</li>
                        </ol>

                        <!-- Manual Setup Key Box -->
                        <div x-data="{ copied: false }" class="p-3 rounded-3 border profile-2fa-key-box">
                            <span class="text-xs text-muted d-block mb-1 fw-semibold">
                                <em class="icon ni ni-lock-alt me-1"></em>Atau masukkan Kunci Setup manual:
                            </span>
                            <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap">
                                <code class="text-indigo-600 fw-bold fs-6 tracking-wide user-select-all" style="font-family: monospace;">
                                    {{ decrypt($this->user->two_factor_secret) }}
                                </code>
                                <button type="button" class="btn btn-xs btn-outline-primary rounded-pill px-3"
                                    x-on:click="copyTextAndSetCopied($data, '{{ decrypt($this->user->two_factor_secret) }}', 'copied', 2000)">
                                    <span x-show="!copied"><em class="icon ni ni-copy me-1"></em>Salin Kunci</span>
                                    <span x-show="copied" style="display: none;" class="text-success fw-bold"><em class="icon ni ni-check me-1"></em>Tersalin!</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- OTP Code Input Box --}}
                @if ($showingConfirmation)
                    <div class="mt-4 pt-4 border-top">
                        <div class="row justify-content-center">
                            <div class="col-12 col-md-8 text-center">
                                <label class="form-label fw-bold fs-14px mb-2 profile-2fa-info-title" for="code">
                                    <em class="icon ni ni-shield-check text-primary me-1"></em>Masukkan 6 Digit Kode OTP dari Smartphone Anda:
                                </label>
                                <div class="d-flex align-items-center justify-content-center gap-2 mb-2">
                                    <input id="code" type="text" name="code"
                                        class="form-control form-control-lg rounded-pill fw-bold text-center border-primary shadow-xs"
                                        style="max-width: 260px; font-size: 24px; letter-spacing: 8px; font-family: monospace; height: 50px;"
                                        inputmode="numeric" autofocus autocomplete="one-time-code" placeholder="000 000" maxlength="6"
                                        wire:model="code"
                                        wire:keydown.enter="confirmTwoFactorAuthentication" />
                                    <x-confirms-password wire:then="confirmTwoFactorAuthentication">
                                        <button type="button"
                                            class="btn btn-primary btn-lg rounded-pill px-4 fw-bold shadow-sm d-inline-flex align-items-center gap-1.5"
                                            style="height: 50px; background: linear-gradient(135deg, #4f46e5 0%, #4338ca 100%); border-color: #4338ca;"
                                            wire:loading.attr="disabled"
                                            wire:target="confirmTwoFactorAuthentication">
                                            <span wire:loading.remove wire:target="confirmTwoFactorAuthentication">
                                                <em class="icon ni ni-check-circle me-1"></em>Verifikasi OTP
                                            </span>
                                            <span wire:loading wire:target="confirmTwoFactorAuthentication">
                                                <span class="spinner-border spinner-border-sm me-1"></span>Memverifikasi...
                                            </span>
                                        </button>
                                    </x-confirms-password>
                                </div>
                                <x-input-error for="code" class="text-danger text-xs fw-semibold mt-1" />
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        @endif

        {{-- Recovery Codes Section --}}
        @if ($this->enabled && $showingRecoveryCodes)
            <div x-data="{ copiedAll: false }" class="p-4 rounded-4 border mb-4 shadow-xs profile-2fa-recovery-box">
                <div class="d-flex align-items-center justify-content-between mb-2 flex-wrap gap-2">
                    <h6 class="fw-bold mb-0 d-flex align-items-center gap-1.5 profile-2fa-recovery-title">
                        <em class="icon ni ni-shield-alert text-warning fs-5"></em> Kode Pemulihan Darurat (Recovery Codes)
                    </h6>
                    @php
                        $recoveryCodesText = implode("\n", json_decode(decrypt($this->user->two_factor_recovery_codes), true));
                    @endphp
                    <button type="button" class="btn btn-xs btn-outline-warning rounded-pill px-3"
                        data-copy-text="{{ $recoveryCodesText }}"
                        x-on:click="copyTextAndSetCopied($data, $el.dataset.copyText, 'copiedAll', 2000)">
                        <span x-show="!copiedAll"><em class="icon ni ni-copy me-1"></em>Salin Semua Kode</span>
                        <span x-show="copiedAll" style="display: none;" class="text-success fw-bold"><em class="icon ni ni-check me-1"></em>Tersalin!</span>
                    </button>
                </div>
                <p class="text-xs mb-3 profile-2fa-recovery-desc" style="line-height: 1.5;">
                    Simpan kode-kode pemulihan ini di tempat yang aman (misalnya pengelola kata sandi / password manager). Setiap kode hanya dapat digunakan satu kali untuk masuk ke akun jika Anda kehilangan akses ke perangkat autentikator.
                </p>

                <div class="row g-2 p-3 rounded-3 border font-monospace text-xs profile-2fa-code-grid">
                    @foreach (json_decode(decrypt($this->user->two_factor_recovery_codes), true) as $code)
                        <div class="col-6 col-md-3 py-1">
                            <span class="badge border px-2.5 py-1.5 w-100 text-center font-monospace fs-12px profile-2fa-code-pill" style="letter-spacing: 1px;">
                                {{ $code }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Action Buttons --}}
        <div class="d-flex flex-wrap align-items-center gap-2 pt-3 border-top">
            @if (!$this->enabled)
                <x-confirms-password wire:then="enableTwoFactorAuthentication">
                    <button type="button" class="btn btn-primary btn-lg rounded-pill px-5 fw-bold shadow-sm d-inline-flex align-items-center gap-2"
                        style="background: linear-gradient(135deg, #059669 0%, #10b981 100%); border: none;"
                        wire:loading.attr="disabled"
                        wire:target="enableTwoFactorAuthentication">
                        <span wire:loading.remove wire:target="enableTwoFactorAuthentication">
                            <em class="icon ni ni-shield-check fs-18px"></em> Aktifkan 2FA Sekarang
                        </span>
                        <span wire:loading wire:target="enableTwoFactorAuthentication">
                            <span class="spinner-border spinner-border-sm me-1"></span>Memproses...
                        </span>
                    </button>
                </x-confirms-password>
            @else
                @if ($showingRecoveryCodes)
                    <x-confirms-password wire:then="regenerateRecoveryCodes">
                        <button type="button" class="btn btn-outline-warning rounded-pill px-4 fw-semibold"
                            wire:loading.attr="disabled"
                            wire:target="regenerateRecoveryCodes">
                            <em class="icon ni ni-reload me-1"></em> Regenerasi Kode Pemulihan
                        </button>
                    </x-confirms-password>
                @elseif ($showingConfirmation)
                    <x-confirms-password wire:then="confirmTwoFactorAuthentication">
                        <button type="button" class="btn btn-primary rounded-pill px-4 fw-semibold shadow-sm"
                            wire:loading.attr="disabled"
                            wire:target="confirmTwoFactorAuthentication">
                            <em class="icon ni ni-check me-1"></em> Konfirmasi & Selesai
                        </button>
                    </x-confirms-password>
                @else
                    <x-confirms-password wire:then="showRecoveryCodes">
                        <button type="button" class="btn btn-outline-secondary rounded-pill px-4 fw-semibold"
                            wire:loading.attr="disabled"
                            wire:target="showRecoveryCodes">
                            <em class="icon ni ni-eye me-1"></em> Tampilkan Kode Pemulihan
                        </button>
                    </x-confirms-password>
                @endif

                @if ($showingConfirmation)
                    <x-confirms-password wire:then="disableTwoFactorAuthentication">
                        <button type="button" class="btn btn-outline-light text-slate-600 rounded-pill px-4 border"
                            wire:loading.attr="disabled"
                            wire:target="disableTwoFactorAuthentication">
                            Batal
                        </button>
                    </x-confirms-password>
                @else
                    <x-confirms-password wire:then="disableTwoFactorAuthentication">
                        <button type="button" class="btn btn-outline-danger rounded-pill px-4 fw-semibold"
                            wire:loading.attr="disabled"
                            wire:target="disableTwoFactorAuthentication">
                            <em class="icon ni ni-cross-circle me-1"></em> Nonaktifkan 2FA
                        </button>
                    </x-confirms-password>
                @endif
            @endif
        </div>
    </div>
</div>
