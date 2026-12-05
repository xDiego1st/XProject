# Smart Navigation Confirmation System (SIDAK)

Modul **Smart Navigation Confirmation** adalah standar pengalaman pengguna (UX) terpadu di aplikasi SIDAK (Sistem Informasi Pendataan & Kependudukan Kota Pekanbaru) untuk mengelola transisi antarmuka ketika pengguna mengeklik menu sidebar yang mengarah ke tata letak (layout) berbeda atau portal eksternal.

---

## 1. Latar Belakang & Masalah

Pada aplikasi SIDAK terdapat beberapa modul spesifik yang menggunakan layout berbeda secara mendasar dari shell administrator DashLite:
- **Command Center Spasial (GIS Map)** (`kependudukan.map`, `kependudukan.log`, `kependudukan.block_log`) yang menggunakan layout `layouts.cctv-fullscreen` / `layouts.map` berbasis peta layar penuh MapLibre GL JS tanpa sidebar admin.
- **Portal Publik Unduh APK** (`landing-page-aplikasi-survayer`) yang menggunakan layout publik responsif tanpa navigasi administrator.

Sebelum adanya sistem ini:
1. Pengguna sering terkejut saat berpindah konteks secara mendadak (kehilangan sidebar, header, dan konteks kerja).
2. Navigasi SPA Livewire (`wire:navigate`) dapat merusak siklus hidup aset peta dan memicu crash JavaScript pada library MapLibre GL JS.
3. Developer sebelumnya menggunakan workaround hardcoded `!str_starts_with($route, 'kependudukan.')` yang tidak dapat dikonfigurasi dan tidak ramah pengguna.

---

## 2. Solusi: Smart Navigation Confirmation

Sistem ini memperkenalkan modal konfirmasi modern yang memberikan 3 pilihan elegan kepada pengguna:
1. **Buka di Tab Baru (Disarankan)**: Membuka halaman tujuan di browser tab baru menggunakan `window.open(url, '_blank', 'noopener,noreferrer')`. Halaman admin saat ini tetap utuh, data form tidak hilang, dan modal langsung ditutup.
2. **Lanjutkan di Tab Ini**: Melakukan navigasi penuh di tab yang sama menggunakan `window.location.href = url` setelah membersihkan backdrop dan scroll lock.
3. **Batalkan**: Menutup modal dan tetap berada di halaman saat ini tanpa mengubah rute.

---

## 3. Komponen Utama

- **Konfigurasi Master**: `config/sidebar.php` (mendukung deklarasi atribut `'navigation_confirm' => [...]`).
- **Layanan Navigasi**: `App\Services\Sidebar\SmartNavigationService` (registry aturan default, override database via `WebSettings`, validasi keamanan Open Redirect, dan caching).
- **Injeksi Menu**: `App\Services\Sidebar\SidebarService` (memperkaya menu item dengan metadata konfirmasi navigasi).
- **Komponen Sidebar**: `resources/views/partials/sidebar.blade.php` (menangkap klik menu bertarget tanpa mengganggu menu normal atau parent accordion).
- **Modal Konfirmasi Reusable**: `<x-custom.modal.navigation-confirmation />` (Alpine.js murni, performa 0ms latency, dual-theme, accessible).
- **Manajemen Admin**: `App\Livewire\System\SmartNavigationSettings` (`/admin/system/smart-navigation` dan tab di `/admin/web/settings`).

---

## 4. Alur Kerja Navigasi

```mermaid
flowchart TD
    UserClick[Pengguna Klik Menu Sidebar] --> CheckConfirm{Menu Memerlukan Konfirmasi?}
    CheckConfirm -->|Tidak| NormalNav[Navigasi Normal / SPA wire:navigate]
    CheckConfirm -->|Ya| OpenModal[Tampilkan Smart Navigation Confirmation Modal]
    OpenModal --> Choice{Pilihan Pengguna}
    Choice -->|Buka di Tab Baru| TabBaru[Buka di Tab Baru via window.open]
    Choice -->|Lanjutkan di Tab Ini| TabIni[Navigasi Penuh via window.location.href]
    Choice -->|Batalkan| Batal[Tutup Modal & Tetap di Halaman]
    TabBaru --> AdminStay[Halaman Admin Saat Ini Tetap Terbuka]
```

---

## 5. Navigasi Dokumentasi

- [Audit & Inventarisasi Menu](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/modules/smart-navigation-confirmation/audit.md)
- [Arsitektur Teknis](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/modules/smart-navigation-confirmation/architecture.md)
- [Panduan Konfigurasi](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/modules/smart-navigation-confirmation/configuration.md)
- [Keamanan & Open Redirect Protection](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/modules/smart-navigation-confirmation/security.md)
- [Pengujian & Verifikasi](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/modules/smart-navigation-confirmation/testing.md)
