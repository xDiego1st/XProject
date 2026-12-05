<div>
    @push('styles')
        <style>
            .otp-modal-content {
                border-radius: 20px;
                border: 1px solid #e2e8f0;
                background: #ffffff;
                box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
                overflow: hidden;
                position: relative;
            }
            .dark-mode .otp-modal-content,
            [data-theme="dark"] .otp-modal-content,
            [data-bs-theme="dark"] .otp-modal-content,
            html.dark-mode .otp-modal-content,
            body.dark-mode .otp-modal-content {
                background: #141c26 !important;
                border-color: #203247 !important;
                color: #e2e8f0 !important;
            }
            .otp-modal-body { padding: 2.5rem 2rem; }
            .otp-icon-wrapper {
                width: 72px; height: 72px;
                background: linear-gradient(135deg, #e0e8ff 0%, #eff3ff 100%);
                border-radius: 50%;
                display: flex; align-items: center; justify-content: center;
                margin: 0 auto 1.25rem;
                color: #4361ee; font-size: 2.2rem;
                box-shadow: 0 8px 16px rgba(67, 97, 238, 0.15);
            }
            .dark-mode .otp-icon-wrapper,
            [data-theme="dark"] .otp-icon-wrapper,
            [data-bs-theme="dark"] .otp-icon-wrapper,
            html.dark-mode .otp-icon-wrapper,
            body.dark-mode .otp-icon-wrapper {
                background: linear-gradient(135deg, #1e293b 0%, #192534 100%) !important;
                color: #60a5fa !important;
            }
            .otp-input-custom {
                width: 48px !important; height: 58px !important;
                font-size: 1.5rem !important; font-weight: 700 !important;
                text-align: center; border-radius: 12px !important;
                border: 2px solid #e2e8f0 !important;
                background-color: #f8fafc !important; color: #1e293b !important;
                transition: all 0.2s ease; padding: 0 !important; outline: none !important;
            }
            .dark-mode .otp-input-custom,
            [data-theme="dark"] .otp-input-custom,
            [data-bs-theme="dark"] .otp-input-custom,
            html.dark-mode .otp-input-custom,
            body.dark-mode .otp-input-custom {
                background-color: #192534 !important;
                border-color: #2b3d52 !important;
                color: #f1f5f9 !important;
            }
            .otp-input-custom:focus {
                border-color: #4361ee !important;
                background-color: #ffffff !important;
                box-shadow: 0 0 0 4px rgba(67, 97, 238, 0.15) !important;
            }
            .dark-mode .otp-input-custom:focus,
            [data-theme="dark"] .otp-input-custom:focus,
            [data-bs-theme="dark"] .otp-input-custom:focus,
            html.dark-mode .otp-input-custom:focus,
            body.dark-mode .otp-input-custom:focus {
                background-color: #0f172a !important;
                border-color: #60a5fa !important;
            }
            .otp-input-container {
                display: flex; justify-content: center; gap: 8px;
                margin-bottom: 1.75rem; margin-top: 1.5rem;
            }
            .btn-otp-verify {
                background: linear-gradient(135deg, #4361ee 0%, #3f37c9 100%);
                border: none; border-radius: 14px; padding: 14px 20px;
                font-weight: 700; font-size: 1rem; color: #ffffff !important;
                width: 100%; display: flex; justify-content: center; align-items: center; gap: 8px;
            }
            .btn-otp-verify:disabled {
                background: #cbd5e1; cursor: not-allowed; color: #64748b !important;
            }
            .otp-title { font-size: 1.35rem; font-weight: 800; color: #0f172a; margin-bottom: 0.5rem; }
            .dark-mode .otp-title,
            [data-theme="dark"] .otp-title,
            [data-bs-theme="dark"] .otp-title,
            html.dark-mode .otp-title,
            body.dark-mode .otp-title { color: #f1f5f9 !important; }
            .otp-text-muted { color: #64748b; font-size: 0.925rem; line-height: 1.5; margin-bottom: 0; }
            .dark-mode .otp-text-muted,
            [data-theme="dark"] .otp-text-muted,
            [data-bs-theme="dark"] .otp-text-muted,
            html.dark-mode .otp-text-muted,
            body.dark-mode .otp-text-muted { color: #94a3b8 !important; }
            .otp-email-highlight {
                color: #1e293b; font-weight: 700; padding: 4px 10px;
                background: #f1f5f9; border-radius: 8px; display: inline-block;
                margin-top: 8px; border: 1px solid #e2e8f0;
            }
            .dark-mode .otp-email-highlight,
            [data-theme="dark"] .otp-email-highlight,
            [data-bs-theme="dark"] .otp-email-highlight,
            html.dark-mode .otp-email-highlight,
            body.dark-mode .otp-email-highlight {
                background: #192534 !important;
                border-color: #2b3d52 !important;
                color: #f1f5f9 !important;
            }
            .otp-close-btn {
                position: absolute; top: 16px; right: 16px;
                background: #f1f5f9; border-radius: 50%; width: 34px; height: 34px;
                display: flex; align-items: center; justify-content: center;
                color: #64748b; text-decoration: none; z-index: 10;
            }
            .dark-mode .otp-close-btn,
            [data-theme="dark"] .otp-close-btn,
            [data-bs-theme="dark"] .otp-close-btn,
            html.dark-mode .otp-close-btn,
            body.dark-mode .otp-close-btn {
                background: #192534 !important;
                color: #94a3b8 !important;
            }
            .otp-resend-container { margin-top: 1.5rem; padding-top: 1.25rem; border-top: 1px solid #e2e8f0; }
            .dark-mode .otp-resend-container,
            [data-theme="dark"] .otp-resend-container,
            [data-bs-theme="dark"] .otp-resend-container,
            html.dark-mode .otp-resend-container,
            body.dark-mode .otp-resend-container {
                border-top-color: #203247 !important;
            }
            .otp-paste-btn {
                background-color: #f1f5f9; border: 1px solid #e2e8f0; color: #64748b;
                border-radius: 12px; width: 48px; height: 58px;
                display: flex; align-items: center; justify-content: center; font-size: 1.25rem; cursor: pointer;
            }
            .dark-mode .otp-paste-btn,
            [data-theme="dark"] .otp-paste-btn,
            [data-bs-theme="dark"] .otp-paste-btn,
            html.dark-mode .otp-paste-btn,
            body.dark-mode .otp-paste-btn {
                background-color: #192534 !important;
                border-color: #2b3d52 !important;
                color: #94a3b8 !important;
            }
        </style>
    @endpush

    @teleport('body')
        <div class="modal fade" data-bs-backdrop="static" tabindex="-1" id="modalSecurityOtp" wire:ignore.self
            style="z-index: 1055;">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content otp-modal-content">
                    <a href="#" class="otp-close-btn" data-bs-dismiss="modal" wire:click.prevent="closeModal">
                        <em class="icon ni ni-cross"></em>
                    </a>

                    <div class="otp-modal-body text-center" x-data="securityOtpModalComponent()">
                        <div class="otp-icon-wrapper">
                            <em class="icon ni ni-shield-check"></em>
                        </div>

                        <h3 class="otp-title">Verifikasi Keamanan</h3>
                        <p class="otp-text-muted">
                            Masukkan 6-digit kode OTP untuk <strong>{{ $actionLabel }}</strong> yang telah dikirim ke email akun Anda:<br>
                            <span class="otp-email-highlight">{{ $maskedEmail ?: '***' }}</span>
                        </p>

                        <div class="otp-input-container" dir="ltr">
                            <template x-for="(digit, index) in digits" :key="index">
                                <input type="text" maxlength="1" class="otp-input-custom" x-model="digits[index]"
                                    @input="handleInput($event, index)" @keydown="handleKeydown($event, index)"
                                    @paste="handlePaste($event)" :id="'sec-otp-input-' + index" autocomplete="off">
                            </template>

                            <button type="button" class="otp-paste-btn" @click="pasteFromClipboard" title="Paste Kode OTP">
                                <em class="icon ni ni-clipboard"></em>
                            </button>
                        </div>

                        @error('otp')
                            <div class="alert alert-danger py-2 mb-3 rounded-3 text-start d-flex align-items-center">
                                <em class="icon ni ni-alert-circle fs-4 me-2"></em>
                                <span class="fw-bold">{{ $message }}</span>
                            </div>
                        @enderror

                        <div>
                            <button type="button" class="btn-otp-verify"
                                @click="submitOtp"
                                wire:loading.attr="disabled"
                                wire:target="submitOtp"
                                :disabled="!isComplete()">
                                <span wire:loading.remove wire:target="submitOtp">Verifikasi Kode OTP</span>
                                <span wire:loading wire:target="submitOtp" style="display: none;">
                                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                                    Memproses...
                                </span>
                            </button>
                        </div>

                        <div class="otp-resend-container">
                            <p class="otp-text-muted">Tidak menerima kode OTP? <br>
                                <button type="button" class="btn btn-link otp-resend-link mt-1 p-0"
                                    wire:click="resendOtp"
                                    wire:loading.attr="disabled"
                                    wire:target="resendOtp"
                                    x-show="!cooldown">
                                    <span wire:loading.remove wire:target="resendOtp">
                                        <em class="icon ni ni-reload me-1"></em>Kirim Ulang Kode
                                    </span>
                                    <span wire:loading wire:target="resendOtp" style="display: none;">
                                        <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Mengirim...
                                    </span>
                                </button>
                                <span class="text-danger fw-bold mt-1 d-inline-block" x-show="cooldown"
                                    style="display: none;">
                                    <em class="icon ni ni-clock me-1"></em><span x-text="'Tunggu ' + cooldownText()"></span>
                                </span>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endteleport
</div>
