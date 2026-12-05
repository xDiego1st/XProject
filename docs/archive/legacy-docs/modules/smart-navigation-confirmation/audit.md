# Audit Menyeluruh Dynamic Sidebar & Arsitektur Navigasi Layout SIDAK

Dokumen ini berisi hasil audit komprehensif terhadap sistem Dynamic Sidebar, layout rendering, dan klasifikasi navigasi menu di aplikasi SIDAK (Sistem Informasi Pendataan & Kependudukan Kota Pekanbaru).

---

## 1. Sumber Menu & Arsitektur Pengelolaan

Menu sidebar aplikasi dikelola secara terpusat dan modular melalui:

1. **Master Structure Config (`config/sidebar.php`)**:
   - Mendefinisikan 8 Pilar Bisnis & Heading utama.
   - Mengelompokkan item menu tunggal, bertingkat (parent-child), dan multi-tingkat (parent-child-grandchild).
   - Menyimpan atribut deklaratif: `label`, `icon`, `route`, `params`, `desc`, `desc_color`, `min_role_level`, `roles`, `permissions`, `counter`.

2. **Sidebar Dynamic Service (`App\Services\Sidebar\SidebarService`)**:
   - Menghubungkan user yang login dengan hak akses Spatie Role & Permission (`canShow()`).
   - Melakukan injeksi dinamis untuk Spatie Roles (`dynamic_spatie_roles`), mengurutkan level role dan membatasi akses sesuai hierarki (SUPER-ADMIN vs Non-Super Admin).
   - Melakukan injeksi dinamis formulir lapangan aktif (`dynamic_forms`) dari tabel `forms` dengan cache 60 detik.
   - Memastikan hierarki heading dan anak menu terfilter dengan benar tanpa meninggalkan heading kosong.

3. **Komponen Livewire Sidebar (`App\Livewire\Partials\Sidebar`)**:
   - Berada di `app/Livewire/Partials/Sidebar.php` dan `resources/views/partials/sidebar.blade.php`.
   - Menggunakan `@persist('main-sidebar')` pada `resources/views/layouts/base.blade.php` agar state menu tidak di-mount ulang saat navigasi SPA `wire:navigate`.
   - Mendukung pencarian instan client-side via shortcut keyboard (⌘K / Ctrl+K).
   - Menangani expand/collapse accordion submenu via class Bootstrap/DashLite (`.has-sub`, `.nk-menu-toggle`).

---

## 2. Inventarisasi Layout Aplikasi

Aplikasi SIDAK memiliki beberapa layout arsitektural yang berbeda secara struktural dan visual:

| Layout ID | File Blade | Karakteristik Navigasi & Shell | Konteks Penggunaan |
|---|---|---|---|
| `layouts.base` | `resources/views/layouts/base.blade.php` | Default Admin Shell: DashLite sidebar kiri tetap, sticky topbar header, container utama, footer portal. Mendukung `wire:navigate`. | Dashboard, Manajemen User, IAM, Data Survey, Anomali, Rekap Harian, Form Dinamis, System Monitor, Pengaturan Web. |
| `layouts.cctv-fullscreen` / `layouts.map` | `resources/views/layouts/cctv-fullscreen.blade.php` & `layouts.map.blade.php` | Full Viewport GIS: Tidak memiliki sidebar DashLite standar. Menggunakan floating overlay sidebar khusus MapLibre GL JS, kontrol geospasial, layer map, dan filter spatial. Non-SPA / butuh reload aset map. | Command Center Peta Kependudukan (`kependudukan.map`), Audit Log Verifikasi Marker (`kependudukan.log`), Log Pemetaan Blok (`kependudukan.block_log`). |
| `layouts.public` / Standalone View | `download-apk-surveyor.blade.php` & `layouts.public.blade.php` | Public Landing Page: Menggunakan header landing page publik tanpa sidebar admin, typography Montserrat/Tailwind, fokus download APK dan info publik. | Portal Publik Unduh APK (`landing-page-aplikasi-survayer`), Halaman Beranda Publik (`home`). |
| `layouts.guest` | `resources/views/layouts/guest.blade.php` | Auth Shell: Layar login, registrasi, forgot password terisolasi tanpa navigasi internal admin. | Login, Register, Verifikasi Akun. |

---

## 3. Klasifikasi Navigasi Seluruh Menu Sidebar

Berdasarkan audit rute, view, dan layout target, seluruh menu diklasifikasikan ke dalam 4 kategori:

1. **Same Layout (Navigasi Normal)**: Halaman tujuan menggunakan `layouts.base` yang sama dengan sidebar saat ini. Tidak memerlukan konfirmasi navigasi, berjalan mulus dengan `wire:navigate`.
2. **Different Layout (Perlu Konfirmasi)**: Halaman tujuan menggunakan layout spasial layar penuh (`layouts.cctv-fullscreen` / `layouts.map`) atau landing page publik (`download-apk-surveyor.blade.php`). Berpindah ke konteks ini dapat mengejutkan admin dan menghilangkan shell admin utama jika dibuka di tab yang sama.
3. **External Destination (Perlu Konfirmasi)**: Halaman tujuan mengarah ke URL eksternal (situs OPD lain, dokumentasi eksternal, atau webhook luar).
4. **Submenu Parent Toggle (Dilarang Konfirmasi)**: Menu induk yang hanya berfungsi untuk membuka/menutup accordion sub-menu (`href="#"`). Tidak boleh memicu modal atau navigasi.

### Tabel Inventarisasi Lengkap Menu Administrator

| No | Pilar / Modul | Label Menu | Target Route / URL | Layout Target | Klasifikasi | Rekomendasi Navigasi |
|---|---|---|---|---|---|---|
| 1 | Dasbor & Pemetaan | Dashboard Utama | `dashboard` | `layouts.base` | Same Layout | Normal SPA (`wire:navigate`) |
| 2 | Dasbor & Pemetaan | Peta Kependudukan (GIS) | `kependudukan.map` | - | Submenu Parent | Parent Toggle (No Confirm) |
| 3 | Dasbor & Pemetaan | ↳ Command Center Peta | `kependudukan.map` | `layouts.cctv-fullscreen` | **Different Layout** | **Smart Navigation Confirm** |
| 4 | Dasbor & Pemetaan | ↳ Audit Log Verifikasi | `kependudukan.log` | `layouts.cctv-fullscreen` | **Different Layout** | **Smart Navigation Confirm** |
| 5 | Dasbor & Pemetaan | ↳ Log Pemetaan Blok | `kependudukan.block_log` | `layouts.cctv-fullscreen` | **Different Layout** | **Smart Navigation Confirm** |
| 6 | Dasbor & Pemetaan | Form Survey Lapangan | `survey.form` | `layouts.base` | Same Layout | Normal SPA (`wire:navigate`) |
| 7 | Dasbor & Pemetaan | Statistik Data Survey | `summary.data.survey.mv` | - | Submenu Parent | Parent Toggle (No Confirm) |
| 8 | Dasbor & Pemetaan | ↳ Statistik (Fast MV) | `summary.data.survey.mv` | `layouts.base` | Same Layout | Normal SPA (`wire:navigate`) |
| 9 | Dasbor & Pemetaan | ↳ Statistik (Standar) | `summary.data.survey` | `layouts.base` | Same Layout | Normal SPA (`wire:navigate`) |
| 10 | Data Survey & Lapangan | Data Survey | `persil.list` | - | Submenu Parent | Parent Toggle (No Confirm) |
| 11 | Data Survey & Lapangan | ↳ Seluruh Data Survey | `persil.list` (all) | `layouts.base` | Same Layout | Normal SPA (`wire:navigate`) |
| 12 | Data Survey & Lapangan | ↳ Belum Terverifikasi Kelurahan | `persil.list` | `layouts.base` | Same Layout | Normal SPA (`wire:navigate`) |
| 13 | Data Survey & Lapangan | ↳ Terverifikasi Kelurahan | `persil.list` | `layouts.base` | Same Layout | Normal SPA (`wire:navigate`) |
| 14 | Data Survey & Lapangan | ↳ Terverifikasi Kecamatan | `persil.list` | `layouts.base` | Same Layout | Normal SPA (`wire:navigate`) |
| 15 | Data Survey & Lapangan | ↳ Data Ditolak | `persil.list` | `layouts.base` | Same Layout | Normal SPA (`wire:navigate`) |
| 16 | Data Survey & Lapangan | Data Anomali Survey | `anomali.list` | `layouts.base` | Same Layout | Normal SPA (`wire:navigate`) |
| 17 | Data Survey & Lapangan | Data Warga & Kependudukan | `warga.list` | `layouts.base` | Same Layout | Normal SPA (`wire:navigate`) |
| 18 | Data Survey & Lapangan | Rekapitulasi Harian | `rekap-harian` | `layouts.base` | Same Layout | Normal SPA (`wire:navigate`) |
| 19 | Data Survey & Lapangan | Pembagian Tugas Verifikasi | `verifikasi.distribusi.index` | `layouts.base` | Same Layout | Normal SPA (`wire:navigate`) |
| 20 | Layanan & Form Dinamis | Katalog Layanan & SOP | `admin.forms.services.index` | `layouts.base` | Same Layout | Normal SPA (`wire:navigate`) |
| 21 | Layanan & Form Dinamis | Form Survey Dinamis | Injeksi Database | `layouts.base` | Same Layout | Normal SPA (`wire:navigate`) |
| 22 | Format & Template | Format Pesan WhatsApp | `admin.system.whatsapp-templates.index` | `layouts.base` | Same Layout | Normal SPA (`wire:navigate`) |
| 23 | Integrasi Data Eksternal | Integrasi Data OPD | `opd.dashboard` | `layouts.base` | Same Layout | Normal SPA (`wire:navigate`) |
| 24 | Akses & Pengguna | Manajemen Pengguna | `user.list` / Spatie | `layouts.base` | Same Layout | Normal SPA (`wire:navigate`) |
| 25 | Akses & Pengguna | IAM Security Center | `admin.iam.*` | `layouts.base` | Same Layout | Normal SPA (`wire:navigate`) |
| 26 | Pusat Sistem & Infrastruktur | System Center | `admin.system.*` | `layouts.base` | Same Layout | Normal SPA (`wire:navigate`) |
| 27 | Pusat Sistem & Infrastruktur | Cloud Storage Center | `admin.system.storage.*` | `layouts.base` | Same Layout | Normal SPA (`wire:navigate`) |
| 28 | Akun & Sistem | Log Aktivitas Pengguna | `admin.system.user-activity.index` | `layouts.base` | Same Layout | Normal SPA (`wire:navigate`) |
| 29 | Akun & Sistem | Notifikasi | `admin.notifications.index` | `layouts.base` | Same Layout | Normal SPA (`wire:navigate`) |
| 30 | Akun & Sistem | Profil Saya | `admin.profile.show` | `layouts.base` | Same Layout | Normal SPA (`wire:navigate`) |
| 31 | Akun & Sistem | Pengaturan TTD | `admin.signature.settings` | `layouts.base` | Same Layout | Normal SPA (`wire:navigate`) |
| 32 | Akun & Sistem | Pengaturan Web | `web.settings` | `layouts.base` | Same Layout | Normal SPA (`wire:navigate`) |
| 33 | Akun & Sistem | Halaman Unduh APK | `landing-page-aplikasi-survayer` | `download-apk-surveyor.blade.php` | **Different Layout** | **Smart Navigation Confirm** |
| 34 | Akun & Sistem | Manajemen Versi APK | `system.apk.index` | `layouts.base` | Same Layout | Normal SPA (`wire:navigate`) |

---

## 4. Temuan Penting & Evaluasi Workaround Lama

Sebelum implementasi ini, ditemukan baris kode workaround di `resources/views/partials/sidebar.blade.php`:
```blade
@if(!empty($menu['route']) && !str_starts_with($menu['route'], 'kependudukan.')) wire:navigate @endif
```
Temuan dari pemeriksaan ini:
1. Developer sebelumnya sudah menyadari bahwa menu `kependudukan.*` tidak cocok menggunakan `wire:navigate` karena merusak inisialisasi JavaScript MapLibre GL JS pada layout `cctv-fullscreen`.
2. Namun, workaround tersebut hanya mematikan `wire:navigate` tanpa memberi tahu pengguna bahwa mereka akan berpindah ke layar penuh (Full Viewport) dan kehilangan navigasi sidebar admin saat ini.
3. Pengguna yang sedang mengisi data atau memantau statistik akan langsung terlempar ke layar peta tanpa opsi untuk membuka di Tab Baru.
4. Menu `landing-page-aplikasi-survayer` masih menggunakan navigasi langsung, menyebabkan admin tiba-tiba berpindah ke halaman landing publik tanpa shell admin.

---

## 5. Rencana Standarisasi

Sistem **Smart Navigation Confirmation** akan menggantikan pendekatan hardcoded tersebut dengan arsitektur deklaratif berbasis metadata yang dapat dikonfigurasi melalui:
1. Konfigurasi bawaan (`config/sidebar.php`).
2. Layanan terpusat (`App\Services\Sidebar\SmartNavigationService`).
3. Pengaturan dinamis admin berbasis database (`WebSettings` key `sidebar_navigation_confirmations`).
4. Komponen modal konfirmasi reusable `<x-custom.modal.navigation-confirmation />` dengan performa client-side instan (0ms latency, tanpa roundtrip server Livewire saat membuka).
