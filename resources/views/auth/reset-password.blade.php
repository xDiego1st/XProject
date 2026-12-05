@php
    $otpMode = (bool) ($isOtpReset ?? false);
@endphp

<x-guest-layout>
    <x-slot name="title">Atur Ulang Kata Sandi</x-slot>

    <div class="auth-card-wrap" x-data="authForm">
        @include('auth.partials.brand-header')

        <div class="auth-card">
            <div class="auth-card-header">
                <h1 class="auth-card-title">Atur Ulang Kata Sandi</h1>
                <p class="auth-card-subtitle">Buat kata sandi baru yang kuat untuk mengamankan akun Anda.</p>
            </div>

            @include('auth.partials.alerts')

            <form method="POST" action="{{ $otpMode ? route('password.otp.reset') : route('password.update') }}" @submit="handleSubmit">
                @csrf

                @if ($otpMode)
                    <input type="hidden" name="challenge_id" value="{{ $challengeId ?? '' }}">
                    <input type="hidden" name="reset_token" value="{{ $otpResetToken ?? '' }}">
                @else
                    <input type="hidden" name="token" value="{{ $request->route('token') }}">

                    <div class="mb-3">
                        <label class="auth-form-label" for="email">Alamat Email</label>
                        <div class="form-control-wrap auth-input-wrap">
                            <input
                                type="email"
                                id="email"
                                name="email"
                                class="form-control auth-input"
                                value="{{ old('email', $request->email) }}"
                                required
                                autofocus
                                autocomplete="username"
                            >
                        </div>
                    </div>
                @endif

                <div class="mb-3">
                    <label class="auth-form-label" for="password">Kata Sandi Baru</label>
                    <div class="form-control-wrap auth-input-wrap">
                        <input
                            x-bind:type="showPassword ? 'text' : 'password'"
                            type="password"
                            id="password"
                            name="password"
                            class="form-control auth-input has-trailing-icon"
                            placeholder="Minimal {{ \App\Platform\Auth\AuthSettings::minPasswordLength() }} karakter"
                            required
                            @if ($otpMode) autofocus @endif
                            autocomplete="new-password"
                        >
                        <button
                            type="button"
                            class="auth-password-toggle"
                            @click="togglePassword"
                            aria-label="Lihat kata sandi"
                        >
                            <em class="icon ni" :class="showPassword ? 'ni-eye-off' : 'ni-eye'"></em>
                        </button>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="auth-form-label" for="password_confirmation">Konfirmasi Kata Sandi Baru</label>
                    <div class="form-control-wrap auth-input-wrap">
                        <input
                            x-bind:type="showPasswordConfirmation ? 'text' : 'password'"
                            type="password"
                            id="password_confirmation"
                            name="password_confirmation"
                            class="form-control auth-input has-trailing-icon"
                            placeholder="Ulangi kata sandi baru"
                            required
                            autocomplete="new-password"
                        >
                        <button
                            type="button"
                            class="auth-password-toggle"
                            @click="togglePasswordConfirmation"
                            aria-label="Lihat konfirmasi kata sandi"
                        >
                            <em class="icon ni" :class="showPasswordConfirmation ? 'ni-eye-off' : 'ni-eye'"></em>
                        </button>
                    </div>
                </div>

                <button type="submit" class="auth-submit-btn" :disabled="isSubmitting">
                    <span x-show="!isSubmitting">Simpan Kata Sandi Baru</span>
                    <span x-show="isSubmitting" x-cloak style="display: none;">
                        <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                        Menyimpan...
                    </span>
                </button>
            </form>
        </div>
    </div>
</x-guest-layout>
