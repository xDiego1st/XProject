<x-guest-layout>
    <x-slot name="title">Konfirmasi Kata Sandi</x-slot>

    <div class="auth-card-wrap" x-data="authForm">
        @include('auth.partials.brand-header')

        <div class="auth-card">
            <div class="auth-card-header">
                <h1 class="auth-card-title">Konfirmasi Kata Sandi</h1>
                <p class="auth-card-subtitle">
                    Area ini dilindungi keamanan ekstra. Masukkan kata sandi Anda untuk melanjutkan.
                </p>
            </div>

            @include('auth.partials.alerts')

            <form method="POST" action="{{ route('password.confirm') }}" @submit="handleSubmit">
                @csrf

                <div class="mb-4">
                    <label class="auth-form-label" for="password">Kata Sandi</label>
                    <div class="form-control-wrap auth-input-wrap">
                        <input
                            x-bind:type="showPassword ? 'text' : 'password'"
                            type="password"
                            id="password"
                            name="password"
                            class="form-control auth-input has-trailing-icon"
                            placeholder="Masukkan kata sandi saat ini"
                            required
                            autofocus
                            autocomplete="current-password"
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

                <button type="submit" class="auth-submit-btn" :disabled="isSubmitting">
                    <span x-show="!isSubmitting">Konfirmasi</span>
                    <span x-show="isSubmitting" x-cloak style="display: none;">
                        <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                        Memproses...
                    </span>
                </button>
            </form>
        </div>
    </div>
</x-guest-layout>
