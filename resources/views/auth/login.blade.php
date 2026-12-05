<x-guest-layout>
    <x-slot name="title">{{ __('Masuk') }}</x-slot>

    <div class="auth-card-wrap" x-data="authForm">
        @include('auth.partials.brand-header')

        <div class="auth-card">
            <div class="auth-card-header">
                <h1 class="auth-card-title">{{ __('Masuk ke Akun') }}</h1>
                <p class="auth-card-subtitle">{{ __('Masukkan kredensial Anda untuk mengakses sistem.') }}</p>
            </div>

            @include('auth.partials.alerts')

            <form method="POST" action="{{ route('login') }}" @submit="handleSubmit">
                @csrf

                <div class="mb-3">
                    <label class="auth-form-label" for="email">{{ __('Email atau Username') }}</label>
                    <div class="form-control-wrap auth-input-wrap">
                        <input
                            type="text"
                            id="email"
                            name="email"
                            class="form-control auth-input"
                            value="{{ old('email') }}"
                            placeholder="{{ __('nama@domain.com atau username') }}"
                            required
                            autofocus
                            autocomplete="username"
                        >
                    </div>
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="auth-form-label mb-0" for="password">{{ __('Kata Sandi') }}</label>
                        @if (Route::has('password.request'))
                            <a class="auth-link" href="{{ route('password.request') }}">{{ __('Lupa kata sandi?') }}</a>
                        @endif
                    </div>
                    <div class="form-control-wrap auth-input-wrap">
                        <input
                            x-bind:type="showPassword ? 'text' : 'password'"
                            type="password"
                            id="password"
                            name="password"
                            class="form-control auth-input has-trailing-icon"
                            placeholder="{{ __('Masukkan kata sandi') }}"
                            required
                            autocomplete="current-password"
                        >
                        <button
                            type="button"
                            class="auth-password-toggle"
                            @click="togglePassword"
                            :aria-label="showPassword ? '{{ __('Sembunyikan kata sandi') }}' : '{{ __('Lihat kata sandi') }}'"
                            aria-label="{{ __('Lihat kata sandi') }}"
                        >
                            <em class="icon ni" :class="showPassword ? 'ni-eye-off' : 'ni-eye'"></em>
                        </button>
                    </div>
                </div>

                <div class="mb-4 form-check">
                    <input
                        type="checkbox"
                        class="form-check-input"
                        id="remember"
                        name="remember"
                        value="1"
                        {{ old('remember') ? 'checked' : '' }}
                    >
                    <label class="form-check-label small" for="remember">{{ __('Ingat saya di perangkat ini') }}</label>
                </div>

                <button type="submit" class="auth-submit-btn" :disabled="isSubmitting">
                    <span x-show="!isSubmitting">{{ __('Masuk') }}</span>
                    <span x-show="isSubmitting" x-cloak style="display: none;">
                        <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                        {{ __('Memproses...') }}
                    </span>
                </button>
            </form>

            @if (config('platform.extensions.sso_oidc.enabled', false))
                @php
                    $ssoProviders = app(\App\Extensions\SsoOidc\Services\OidcClientService::class)->activeProviders();
                @endphp
                @if ($ssoProviders->isNotEmpty())
                    <div class="mt-3 pt-3 border-top">
                        <div class="text-center text-muted small mb-2">{{ __('Atau masuk menggunakan Enterprise SSO') }}</div>
                        <div class="d-grid gap-2">
                            @foreach ($ssoProviders as $ssoProvider)
                                <a href="{{ route('auth.oidc.redirect', ['providerSlug' => $ssoProvider->slug]) }}"
                                    class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center justify-content-center gap-2">
                                    <em class="icon ni ni-key-fill text-primary"></em>
                                    <span>{{ __('Masuk dengan :provider', ['provider' => $ssoProvider->name]) }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endif

            @if (\App\Platform\Auth\AuthSettings::isRegistrationEnabled())
                <div class="auth-card-footer">
                    {{ __('Belum memiliki akun?') }}
                    <a class="auth-link ms-1" href="{{ route('register') }}">{{ __('Daftar sekarang') }}</a>
                </div>
            @endif
        </div>
    </div>
</x-guest-layout>
