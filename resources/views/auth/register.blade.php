<x-guest-layout>
    <x-slot name="title">Daftar Akun</x-slot>

    <div class="auth-card-wrap" x-data="authForm">
        @include('auth.partials.brand-header')

        <div class="auth-card">
            <div class="auth-card-header">
                <h1 class="auth-card-title">Buat Akun Baru</h1>
                <p class="auth-card-subtitle">Lengkapi data di bawah ini untuk mendaftar.</p>
            </div>

            @include('auth.partials.alerts')

            <form method="POST" action="{{ route('register') }}" @submit="handleSubmit">
                @csrf

                <div class="mb-3">
                    <label class="auth-form-label" for="name">Nama Lengkap</label>
                    <div class="form-control-wrap auth-input-wrap">
                        <input
                            type="text"
                            id="name"
                            name="name"
                            class="form-control auth-input"
                            value="{{ old('name') }}"
                            placeholder="Nama lengkap"
                            required
                            autofocus
                            autocomplete="name"
                        >
                    </div>
                </div>

                <div class="mb-3">
                    <label class="auth-form-label" for="email">Alamat Email</label>
                    <div class="form-control-wrap auth-input-wrap">
                        <input
                            type="email"
                            id="email"
                            name="email"
                            class="form-control auth-input"
                            value="{{ old('email') }}"
                            placeholder="nama@domain.com"
                            required
                            autocomplete="email"
                        >
                    </div>
                </div>

                <div class="mb-3">
                    <label class="auth-form-label" for="username">Username <span class="text-muted fw-normal">(opsional)</span></label>
                    <div class="form-control-wrap auth-input-wrap">
                        <input
                            type="text"
                            id="username"
                            name="username"
                            class="form-control auth-input"
                            value="{{ old('username') }}"
                            placeholder="username_anda"
                            autocomplete="username"
                        >
                    </div>
                </div>

                <div class="mb-3">
                    <label class="auth-form-label" for="password">Kata Sandi</label>
                    <div class="form-control-wrap auth-input-wrap">
                        <input
                            x-bind:type="showPassword ? 'text' : 'password'"
                            type="password"
                            id="password"
                            name="password"
                            class="form-control auth-input has-trailing-icon"
                            placeholder="Minimal {{ \App\Platform\Auth\AuthSettings::minPasswordLength() }} karakter"
                            required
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

                <div class="mb-3">
                    <label class="auth-form-label" for="password_confirmation">Konfirmasi Kata Sandi</label>
                    <div class="form-control-wrap auth-input-wrap">
                        <input
                            x-bind:type="showPasswordConfirmation ? 'text' : 'password'"
                            type="password"
                            id="password_confirmation"
                            name="password_confirmation"
                            class="form-control auth-input has-trailing-icon"
                            placeholder="Ulangi kata sandi"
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

                @if (Laravel\Jetstream\Jetstream::hasTermsAndPrivacyPolicyFeature())
                    <div class="mb-4 form-check">
                        <input type="checkbox" class="form-check-input" id="terms" name="terms" required>
                        <label class="form-check-label small" for="terms">
                            Saya menyetujui
                            <a class="auth-link" target="_blank" href="{{ route('terms.show') }}">Syarat &amp; Ketentuan</a>
                            serta
                            <a class="auth-link" target="_blank" href="{{ route('policy.show') }}">Kebijakan Privasi</a>.
                        </label>
                    </div>
                @endif

                <button type="submit" class="auth-submit-btn" :disabled="isSubmitting">
                    <span x-show="!isSubmitting">Daftar</span>
                    <span x-show="isSubmitting" x-cloak style="display: none;">
                        <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                        Mendaftarkan...
                    </span>
                </button>
            </form>

            <div class="auth-card-footer">
                Sudah memiliki akun?
                <a class="auth-link ms-1" href="{{ route('login') }}">Masuk di sini</a>
            </div>
        </div>
    </div>
</x-guest-layout>
