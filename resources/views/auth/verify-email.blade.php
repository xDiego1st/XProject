<x-guest-layout>
    <x-slot name="title">Verifikasi Email</x-slot>

    <div class="auth-card-wrap" x-data="authForm">
        @include('auth.partials.brand-header')

        <div class="auth-card">
            <div class="auth-card-header">
                <h1 class="auth-card-title">Verifikasi Alamat Email</h1>
                <p class="auth-card-subtitle">
                    Sebelum melanjutkan, silakan klik tautan verifikasi yang telah kami kirimkan ke email Anda.
                </p>
            </div>

            @if (session('status') === 'verification-link-sent')
                <div class="alert alert-success auth-alert" role="status">
                    Tautan verifikasi baru telah dikirimkan ke alamat email akun Anda.
                </div>
            @endif

            @include('auth.partials.alerts')

            <form method="POST" action="{{ route('verification.send') }}" @submit="handleSubmit">
                @csrf

                <button type="submit" class="auth-submit-btn" :disabled="isSubmitting">
                    <span x-show="!isSubmitting">Kirim Ulang Email Verifikasi</span>
                    <span x-show="isSubmitting" x-cloak style="display: none;">
                        <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                        Mengirim...
                    </span>
                </button>
            </form>

            <div class="auth-card-footer d-flex align-items-center justify-content-between gap-2 flex-wrap">
                <a class="auth-link" href="{{ Route::has('admin.profile.show') ? route('admin.profile.show') : route('profile.show') }}">
                    Pengaturan Profil
                </a>

                <form method="POST" action="{{ route('logout') }}" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-link auth-link p-0">Keluar</button>
                </form>
            </div>
        </div>
    </div>
</x-guest-layout>
