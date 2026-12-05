<x-guest-layout>
    <x-slot name="title">Wajib Ganti Kata Sandi</x-slot>

    <div class="auth-card-wrap" x-data="authForm">
        @include('auth.partials.brand-header')

        <div class="auth-card">
            <div class="auth-card-header">
                <h1 class="auth-card-title">Pembaruan Kata Sandi Diperlukan</h1>
                <p class="auth-card-subtitle">
                    Demi keamanan akun, Anda wajib mengganti kata sandi sementara sebelum melanjutkan ke sistem.
                </p>
            </div>

            @include('auth.partials.alerts')

            <form method="POST" action="{{ route('auth.password.force.update') }}" @submit="handleSubmit">
                @csrf

                <div class="mb-3">
                    <label class="auth-form-label" for="current_password">Kata Sandi Saat Ini</label>
                    <div class="form-control-wrap auth-input-wrap">
                        <input
                            type="password"
                            id="current_password"
                            name="current_password"
                            class="form-control auth-input"
                            placeholder="Masukkan kata sandi saat ini"
                            required
                            autofocus
                            autocomplete="current-password"
                        >
                    </div>
                </div>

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
                    <span x-show="!isSubmitting">Simpan &amp; Lanjutkan</span>
                    <span x-show="isSubmitting" x-cloak style="display: none;">
                        <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                        Menyimpan...
                    </span>
                </button>
            </form>

            <div class="auth-card-footer">
                <form method="POST" action="{{ route('logout') }}" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-link auth-link p-0">Keluar dari Sesi Ini</button>
                </form>
            </div>
        </div>
    </div>
</x-guest-layout>
