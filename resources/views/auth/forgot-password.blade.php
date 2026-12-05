@php
    $otpChannels = \App\Platform\Auth\AuthSettings::otpChannels();
    $initialMode = ($errors->has('identifier') || old('mode') === 'otp') ? 'otp' : 'link';
@endphp

<x-guest-layout>
    <x-slot name="title">Lupa Kata Sandi</x-slot>

    <div class="auth-card-wrap" x-data="forgotPasswordFlow" data-initial-mode="{{ $initialMode }}">
        @include('auth.partials.brand-header')

        <div class="auth-card">
            <div class="auth-card-header">
                <h1 class="auth-card-title">Pemulihan Kata Sandi</h1>
                <p class="auth-card-subtitle">Pilih metode pengiriman tautan reset atau kode OTP satu kali pakai.</p>
            </div>

            @include('auth.partials.alerts')

            <div class="auth-method-tabs" role="tablist" aria-label="Metode Pemulihan">
                <button
                    type="button"
                    class="auth-method-tab"
                    :class="mode === 'link' ? 'is-active' : ''"
                    @click="setMode('link')"
                >
                    Tautan Email
                </button>
                <button
                    type="button"
                    class="auth-method-tab"
                    :class="mode === 'otp' ? 'is-active' : ''"
                    @click="setMode('otp')"
                >
                    Kode OTP
                </button>
            </div>

            {{-- Form 1: Standard Fortify Email Reset Link --}}
            <form method="POST" action="{{ route('password.email') }}" x-show="mode === 'link'" @submit="handleSubmit">
                @csrf

                <div class="mb-4">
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
                            autofocus
                            autocomplete="email"
                        >
                    </div>
                </div>

                <button type="submit" class="auth-submit-btn" :disabled="isSubmitting">
                    <span x-show="!isSubmitting">Kirim Tautan Reset</span>
                    <span x-show="isSubmitting" x-cloak style="display: none;">
                        <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                        Mengirim...
                    </span>
                </button>
            </form>

            {{-- Form 2: Cross-Channel OTP Challenge --}}
            <form method="POST" action="{{ route('password.otp.send') }}" x-show="mode === 'otp'" x-cloak style="display: none;" @submit="handleSubmit">
                @csrf
                <input type="hidden" name="mode" value="otp">

                <div class="mb-3">
                    <label class="auth-form-label" for="otp_channel">Kanal Pengiriman OTP</label>
                    <input type="hidden" id="otp_channel" name="channel" :value="channel">
                    <div class="auth-method-tabs mb-0" role="radiogroup" aria-label="Kanal Pengiriman OTP">
                        @if (in_array('email', $otpChannels, true))
                            <button
                                type="button"
                                class="auth-method-tab"
                                :class="channel === 'email' ? 'is-active' : ''"
                                :aria-checked="channel === 'email' ? 'true' : 'false'"
                                role="radio"
                                @click="setChannel('email')"
                            >
                                Email Terdaftar
                            </button>
                        @endif
                        @if (in_array('whatsapp', $otpChannels, true))
                            <button
                                type="button"
                                class="auth-method-tab"
                                :class="channel === 'whatsapp' ? 'is-active' : ''"
                                :aria-checked="channel === 'whatsapp' ? 'true' : 'false'"
                                role="radio"
                                @click="setChannel('whatsapp')"
                            >
                                WhatsApp Terdaftar
                            </button>
                        @endif
                    </div>
                </div>

                <div class="mb-4">
                    <label class="auth-form-label" for="identifier">Email, Username, atau Nomor WhatsApp</label>
                    <div class="form-control-wrap auth-input-wrap">
                        <input
                            type="text"
                            id="identifier"
                            name="identifier"
                            class="form-control auth-input"
                            value="{{ old('identifier') }}"
                            placeholder="Masukkan email, username, atau +628..."
                            required
                        >
                    </div>
                </div>

                <button type="submit" class="auth-submit-btn" :disabled="isSubmitting">
                    <span x-show="!isSubmitting">Kirim Kode OTP</span>
                    <span x-show="isSubmitting" x-cloak style="display: none;">
                        <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                        Mengirim OTP...
                    </span>
                </button>
            </form>

            <div class="auth-card-footer">
                <a class="auth-link" href="{{ route('login') }}">&larr; Kembali ke Halaman Masuk</a>
            </div>
        </div>
    </div>
</x-guest-layout>
