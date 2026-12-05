<x-guest-layout>
    <x-slot name="title">Verifikasi Dua Faktor</x-slot>

    <div class="auth-card-wrap" x-data="twoFactorChallengeFlow">
        @include('auth.partials.brand-header')

        <div class="auth-card">
            <div class="auth-card-header">
                <h1 class="auth-card-title">Autentikasi Dua Faktor</h1>
                <p class="auth-card-subtitle" x-show="!recovery">
                    Masukkan kode autentikasi 6 digit dari aplikasi autentikator Anda.
                </p>
                <p class="auth-card-subtitle" x-cloak x-show="recovery" style="display: none;">
                    Masukkan salah satu kode pemulihan darurat (recovery code) Anda.
                </p>
            </div>

            @include('auth.partials.alerts')

            <form method="POST" action="{{ route('two-factor.login') }}" @submit="handleSubmit">
                @csrf

                <div class="mb-4" x-show="!recovery">
                    <label class="auth-form-label" for="code">Kode Autentikasi</label>
                    <div class="form-control-wrap auth-input-wrap">
                        <input
                            type="text"
                            id="code"
                            name="code"
                            inputmode="numeric"
                            class="form-control auth-input auth-otp-input"
                            placeholder="000000"
                            autofocus
                            x-ref="code"
                            autocomplete="one-time-code"
                        >
                    </div>
                </div>

                <div class="mb-4" x-cloak x-show="recovery" style="display: none;">
                    <label class="auth-form-label" for="recovery_code">Kode Pemulihan</label>
                    <div class="form-control-wrap auth-input-wrap">
                        <input
                            type="text"
                            id="recovery_code"
                            name="recovery_code"
                            class="form-control auth-input"
                            placeholder="xxxxx-xxxxx"
                            x-ref="recovery_code"
                            autocomplete="one-time-code"
                        >
                    </div>
                </div>

                <button type="submit" class="auth-submit-btn" :disabled="isSubmitting">
                    <span x-show="!isSubmitting">Verifikasi &amp; Masuk</span>
                    <span x-show="isSubmitting" x-cloak style="display: none;">
                        <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                        Memverifikasi...
                    </span>
                </button>
            </form>

            <div class="auth-card-footer">
                <button type="button" class="btn btn-link auth-link p-0" x-show="!recovery" @click="switchMode(true)">
                    Gunakan kode pemulihan darurat
                </button>
                <button type="button" class="btn btn-link auth-link p-0" x-cloak x-show="recovery" style="display: none;" @click="switchMode(false)">
                    Gunakan kode autentikator
                </button>
            </div>
        </div>
    </div>
</x-guest-layout>
