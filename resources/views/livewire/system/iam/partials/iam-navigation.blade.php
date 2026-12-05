@props(['active' => 'access'])

<x-custom.tabs.scrollable-nav id="iamNavigationTabs" card-class="mb-3">
    <x-custom.tabs.tab-pill
        tag="a"
        href="{{ route('admin.iam.access.index') }}"
        wire:navigate
        :active="$active === 'access'"
        icon="ni-shield-check"
        icon-color="text-primary"
        title="Akses Role & Izin"
        data-bs-toggle="tooltip"
        data-bs-placement="bottom"
        data-bs-title="Atur daftar hak akses modul untuk setiap peran jabatan secara terpusat"
        theme="emerald" />
    <x-custom.tabs.tab-pill
        tag="a"
        href="{{ route('admin.iam.overrides.index') }}"
        wire:navigate
        :active="$active === 'overrides'"
        icon="ni-user-cross"
        icon-color="text-warning"
        title="Akses Pengguna & Override"
        data-bs-toggle="tooltip"
        data-bs-placement="bottom"
        data-bs-title="Beri pengecualian izin (blokir khusus) pada akun individu tanpa mengubah aturan peran umum"
        theme="amber" />
    <x-custom.tabs.tab-pill
        tag="a"
        href="{{ route('admin.iam.permissions.index') }}"
        wire:navigate
        :active="$active === 'permissions'"
        icon="ni-grid-sq"
        icon-color="text-info"
        title="Katalog Izin (Permissions)"
        data-bs-toggle="tooltip"
        data-bs-placement="bottom"
        data-bs-title="Lihat kamus lengkap seluruh kode izin sistem beserta kelompok modul dan tingkat risikonya"
        theme="cyan" />
    <x-custom.tabs.tab-pill
        tag="a"
        href="{{ route('admin.iam.simulator.index') }}"
        wire:navigate
        :active="$active === 'simulator'"
        icon="ni-cpu"
        icon-color="text-indigo"
        title="Access Simulator"
        data-bs-toggle="tooltip"
        data-bs-placement="bottom"
        data-bs-title="Simulasikan dan lacak alasan apakah seorang pengguna diizinkan atau ditolak mengakses suatu fitur"
        theme="indigo" />
    <x-custom.tabs.tab-pill
        tag="a"
        href="{{ route('admin.iam.audit-logs.index') }}"
        wire:navigate
        :active="$active === 'audit-logs'"
        icon="ni-history"
        icon-color="text-danger"
        title="Audit Log IAM"
        data-bs-toggle="tooltip"
        data-bs-placement="bottom"
        data-bs-title="Tinjau rekam jejak riwayat perubahan peran, hak akses, dan aktivitas otorisasi"
        theme="rose" />
    <x-custom.tabs.tab-pill
        tag="a"
        href="{{ route('admin.iam.settings.index') }}"
        wire:navigate
        :active="$active === 'settings'"
        icon="ni-setting"
        icon-color="text-purple"
        title="Pengaturan Keamanan"
        data-bs-toggle="tooltip"
        data-bs-placement="bottom"
        data-bs-title="Atur kebijakan kata sandi, batas percobaan login, masa berlaku sesi, dan mode darurat"
        theme="purple" />
    <x-custom.tabs.tab-pill
        tag="a"
        href="{{ route('admin.iam.feature-flags.index') }}"
        wire:navigate
        :active="$active === 'feature-flags'"
        icon="ni-flag"
        icon-color="text-teal"
        title="Feature Flags"
        data-bs-toggle="tooltip"
        data-bs-placement="bottom"
        data-bs-title="Nyalakan atau matikan fitur dan modul aplikasi secara instan tanpa perlu mengubah kode program"
        theme="primary" />
</x-custom.tabs.scrollable-nav>

