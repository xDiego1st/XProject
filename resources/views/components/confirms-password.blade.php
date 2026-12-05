@props([
    'title' => 'Konfirmasi Keamanan Password',
    'content' => 'Demi keamanan data dan integritas akun administratif Anda, silakan masukkan password akun untuk memverifikasi tindakan ini.',
    'button' => 'Konfirmasi Password'
])

@php
    $confirmableId = md5($attributes->wire('then'));
@endphp

<span
    {{ $attributes->wire('then') }}
    x-data
    x-ref="span"
    x-on:click="$wire.startConfirmingPassword('{{ $confirmableId }}')"
    x-on:password-confirmed.window="handlePasswordConfirmed($event, '{{ $confirmableId }}', $refs.span)"
>
    {{ $slot }}
</span>

@once
<div x-data="confirmPasswordModal()"
    x-show="show"
    x-cloak
    x-on:confirming-password.window="show = true"
    x-on:password-confirmed.window="show = false"
    class="confirm-password-overlay"
    @click.self="close()"
    x-transition:enter="transition ease-out duration-250"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-200"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    @keydown.escape.window="close()">

    <!-- Modal Dialog Card -->
    <div class="confirm-password-card bg-white shadow-2xl"
        @click.outside="close()"
        x-show="show"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 translate-y-4 scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 translate-y-4 scale-95">

        <!-- Header Decoration Bar -->
        <div style="height: 5px; background: linear-gradient(90deg, #6366f1, #4f46e5, #06b6d4);"></div>

        <!-- Close Button (X) -->
        <button type="button"
            @click="close()"
            wire:click="stopConfirmingPassword"
            class="btn btn-sm btn-icon btn-light rounded-circle position-absolute top-0 end-0 m-3 shadow-none text-muted hover-text-danger"
            style="width: 32px; height: 32px; z-index: 10;"
            title="Tutup">
            <em class="icon ni ni-cross fs-16px"></em>
        </button>

        <div class="p-4 p-sm-5 text-center">
            <!-- Icon Security Badge -->
            <div class="d-inline-flex align-items-center justify-content-center mb-3 shadow-sm"
                style="width: 68px; height: 68px; border-radius: 20px; background: linear-gradient(135deg, #e0e7ff 0%, #c7d2fe 100%); border: 2px solid #a5b4fc;">
                <em class="icon ni ni-shield-check fs-2 text-indigo-600" style="color: #4f46e5;"></em>
            </div>

            <!-- Title & Description -->
            <h5 class="fw-bold text-dark mb-2 fs-18px">{{ $title }}</h5>
            <p class="text-muted text-sm mb-4 px-2" style="font-size: 13.5px; line-height: 1.5;">
                {{ $content }}
            </p>

            <!-- Password Input Wrap -->
            <div class="form-group text-start mb-4">
                <label class="form-label fw-bold text-dark text-xs text-uppercase tracking-wider mb-1" for="confirmable_password">
                    Password Akun Anda
                </label>
                <div class="form-control-wrap position-relative">
                    <div class="form-icon form-icon-left text-muted ps-3">
                        <em class="icon ni ni-lock-alt fs-16px"></em>
                    </div>
                    <input :type="showPassword ? 'text' : 'password'"
                        id="confirmable_password"
                        x-ref="confirmable_password"
                        wire:model="confirmablePassword"
                        wire:keydown.enter="confirmPassword"
                        class="form-control form-control-lg rounded-3 ps-5 pe-5 @error('confirmable_password') is-invalid @enderror"
                        placeholder="Ketik password Anda saat ini..."
                        autocomplete="current-password"
                        style="height: 46px; font-size: 14px; border: 1.5px solid #cbd5e1;">
                    <button type="button"
                        @click="showPassword = !showPassword"
                        class="btn btn-icon btn-sm position-absolute top-50 end-0 translate-middle-y me-2 text-muted shadow-none"
                        tabindex="-1"
                        style="width: 32px; height: 32px;">
                        <em class="icon ni" :class="showPassword ? 'ni-eye-off' : 'ni-eye'"></em>
                    </button>
                </div>
                <x-input-error for="confirmable_password" class="mt-1 text-danger text-xs fw-semibold" />
            </div>

            <!-- Action Buttons -->
            <div class="d-flex align-items-center justify-content-end gap-2 pt-2 border-top">
                <button type="button"
                    @click="close()"
                    wire:click="stopConfirmingPassword"
                    wire:loading.attr="disabled"
                    class="btn btn-sm btn-outline-light text-dark rounded-pill px-4 fw-semibold border">
                    Batal
                </button>
                <button type="button"
                    wire:click="confirmPassword"
                    wire:loading.attr="disabled"
                    wire:target="confirmPassword"
                    class="btn btn-sm btn-primary rounded-pill px-4 fw-bold shadow-sm d-inline-flex align-items-center gap-1.5"
                    style="background: linear-gradient(135deg, #4f46e5 0%, #4338ca 100%); border-color: #4338ca;">
                    <span wire:loading.remove wire:target="confirmPassword">
                        <em class="icon ni ni-check-circle me-1"></em>{{ $button }}
                    </span>
                    <span wire:loading wire:target="confirmPassword">
                        <span class="spinner-border spinner-border-sm me-1" role="status"></span>Memverifikasi...
                    </span>
                </button>
            </div>
        </div>
    </div>
</div>
@endonce
