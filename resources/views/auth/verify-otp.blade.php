<x-guest-layout>
    <x-slot name="title">Verifikasi OTP</x-slot>

    <div class="auth-card-wrap" x-data="otpChallengeFlow" data-cooldown="60">
        @include('auth.partials.brand-header')

        <div class="auth-card">
            <div class="auth-card-header">
                <h1 class="auth-card-title">Verifikasi Kode OTP</h1>
                <p class="auth-card-subtitle">
                    Masukkan 6 digit kode verifikasi yang dikirimkan melalui {{ $channel === 'whatsapp' ? 'WhatsApp' : 'Email' }}.
                </p>
            </div>

            @include('auth.partials.alerts')

            <form method="POST" action="{{ route('password.otp.verify') }}" @submit="handleSubmit">
                @csrf
                <input type="hidden" name="challenge_id" value="{{ $challengeId }}">

                <div class="mb-4">
                    <label class="auth-form-label" for="otp">Kode OTP (6 Digit)</label>
                    <div class="form-control-wrap auth-input-wrap">
                        <input
                            type="text"
                            id="otp"
                            name="otp"
                            inputmode="numeric"
                            maxlength="6"
                            pattern="[0-9]{6}"
                            class="form-control auth-input auth-otp-input"
                            placeholder="000000"
                            required
                            autofocus
                            autocomplete="one-time-code"
                        >
                    </div>
                </div>

                <button type="submit" class="auth-submit-btn" :disabled="isSubmitting">
                    <span x-show="!isSubmitting">Verifikasi Kode OTP</span>
                    <span x-show="isSubmitting" x-cloak style="display: none;">
                        <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                        Memverifikasi...
                    </span>
                </button>
            </form>

            <form method="POST" action="{{ route('password.otp.resend') }}" class="mt-3">
                @csrf
                <input type="hidden" name="challenge_id" value="{{ $challengeId }}">
                <button type="submit" class="auth-secondary-btn" :disabled="cooldown > 0">
                    <span x-show="cooldown > 0">Kirim Ulang OTP (<span x-text="cooldown"></span>d)</span>
                    <span x-show="cooldown <= 0" x-cloak style="display: none;">Kirim Ulang Kode OTP</span>
                </button>
            </form>

            <div class="auth-card-footer">
                <a class="auth-link" href="{{ route('password.request') }}">&larr; Ubah Metode Pemulihan</a>
            </div>
        </div>
    </div>
</x-guest-layout>
