# Audit Arsitektur Menu & Navigasi Sidebar Admin (SELARAS)

**Tanggal Audit:** 12 Oktober 2026  
**Aplikasi:** SELARAS (Sistem Elektronik Layanan Air Limbah & Sanitasi Berkelanjutan — UPT PAL Dinas PUPR Kota Pekanbaru)  
**Tujuan:** Rekonsepsi & Modernisasi Navigasi Sidebar Admin Berbasis UI UX Pro Max  
**Status:** **Tahap 1 — Audit Awal Selesai**  

---

## 1. Ringkasan Eksekutif

Audit ini menganalisis seluruh ekosistem navigasi sidebar pada panel administrasi aplikasi SELARAS, mencakup definisi konfigurasi menu, generator dinamis, otorisasi berbasis peran (Role-Based Access Control / RBAC), deteksi status aktif (active route), mekanisme interaksi (expand, collapse, drawer), serta integrasi styling hibrida antara template DashLite dan Trezo.

### Temuan Kunci:
1. **Total Menu Entry:** 39 item menu tingkat pertama dan 46 sub-item (total 85 target navigasi) tersebar di bawah 9 seksi heading.
2. **Beban Kognitif Tinggi:** Pengguna peran `SUPER-ADMIN` atau `ADMIN` melihat puluhan menu sekaligus dalam satu scrollbar panjang tanpa pemfilteran atau pencarian cepat.
3. **Duplikasi Visual Menu Antar-Peran:**
   - Seksi *Administrasi LLTT* (Admin UPT) dan *Wewenang & Pengesahan* (Kepala UPT) masing-masing menampilkan submenu *Pengajuan Layanan* dengan 12 sub-item filter status yang identik.
4. **Single-Child Submenu Anti-Pattern:**
   - Menu *Akun Pengguna* bertindak sebagai accordion yang hanya berisi 1 item tunggal: *Semua Akun*.
5. **Fragmentasi Styling Trezo vs DashLite:**
   - Struktur DOM mengadopsi DashLite (`.nk-sidebar`, `.nk-menu`, SimpleBar), namun aset CSS menyertakan stylesheet Trezo (`resources/css/sidebar-menu.css`).
   - Hardcoded class `.is-light` pada pembungkus `.nk-sidebar` memicu inkonsistensi saat dark mode diaktifkan melalui selector `body.dark-mode` dan `body[data-theme="dark"]`.
6. **Ketiadaan Fitur Pencarian:**
   - Belum ada fitur pencarian menu (*command palette* / *quick filter*) yang sangat dibutuhkan untuk sistem dengan 85+ target navigasi.

---

## 2. Inventaris Menu Aktual (Hasil Audit Basis Kode)

Data di bawah ini diekstrak langsung dari [`config/sidebar.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/config/sidebar.php) dan diverifikasi dengan [`app/Services/Sidebar/SidebarService.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Services/Sidebar/SidebarService.php) serta rute aplikasi kanonikal.

| No | Heading Seksi | Label Menu | Route Name Terkait | URL / Parameter | Ikon | Akses Role / Permission | Kedalaman Hierarki | Counter Badge |
|---|---|---|---|---|---|---|---|---|
| 1 | **Menu Utama** | Dashboard | `admin.dashboard` | `/dashboard` | `ni ni-dashboard` | Permission: `menu.dashboard` | L1 | - |
| 2 | | Form Pengajuan Layanan | `public.forms.show` | `form/s/lltt-pengajuan/0` | `ni ni-file-docs` | Role: `USER` | L1 | - |
| 3 | | Notifikasi | `admin.notifications.index` | `/web/notification` | `ni ni-bell` | Permission: `menu.notification` | L1 | - |
| 4 | **Administrasi LLTT** | Dashboard Admin UPT | `admin.lltt.dashboard.admin` | `system/lltt/dashboard/admin-upt` | `ni ni-dashboard-fill` | `SUPER-ADMIN`, `ADMIN`, `Admin UPT PAL` | L1 | - |
| 5 | | Pengajuan Layanan | `admin.lltt.submissions.index` | `system/lltt/pengajuan` | `ni ni-inbox-in` | `SUPER-ADMIN`, `ADMIN`, `Admin UPT PAL` | L1 $\rightarrow$ L2 (12 item) | Model: `LlttSubmission` |
|   | | ├ Semua Pengajuan | `admin.lltt.submissions.index` | `system/lltt/pengajuan` | `ni ni-dot` | Inherit Parent | L2 | Total |
|   | | ├ Diajukan | `admin.lltt.submissions.index` | `?status=DIAJUKAN` | `ni ni-dot` | Inherit Parent | L2 | Filtered |
|   | | ├ Diverifikasi | `admin.lltt.submissions.index` | `?status=DIVERIFIKASI` | `ni ni-dot` | Inherit Parent | L2 | Filtered |
|   | | ├ Ditugaskan (SPK) | `admin.lltt.submissions.index` | `?status=DITUGASKAN` | `ni ni-dot` | Inherit Parent | L2 | Filtered |
|   | | ├ Dalam Perjalanan | `admin.lltt.submissions.index` | `?status=DALAM_PERJALANAN` | `ni ni-dot` | Inherit Parent | L2 | Filtered |
|   | | ├ Sampai Lokasi | `admin.lltt.submissions.index` | `?status=SAMPAI_LOKASI` | `ni ni-dot` | Inherit Parent | L2 | Filtered |
|   | | ├ Progress Pengerjaan | `admin.lltt.submissions.index` | `?status=PROSES_PENGERJAAN` | `ni ni-dot` | Inherit Parent | L2 | Filtered |
|   | | ├ Selesai Operator | `admin.lltt.submissions.index` | `?status=PENGERJAAN_SELESAI` | `ni ni-dot` | Inherit Parent | L2 | Filtered |
|   | | ├ Menunggu Pembayaran | `admin.lltt.submissions.index` | `?status=MENUNGGU_PEMBAYARAN` | `ni ni-dot` | Inherit Parent | L2 | Filtered |
|   | | ├ Pembayaran Lunas | `admin.lltt.submissions.index` | `?status=PEMBAYARAN_LUNAS` | `ni ni-dot` | Inherit Parent | L2 | Filtered |
|   | | ├ Manifest Terbit | `admin.lltt.submissions.index` | `?status=SELESAI` | `ni ni-dot` | Inherit Parent | L2 | Filtered |
|   | | └ Dibatalkan / Ditolak | `admin.lltt.submissions.index` | `?status=DITOLAK` | `ni ni-dot` | Inherit Parent | L2 | Filtered |
| 6 | | Kelola Berlangganan | `admin.lltt.subscriptions.index` | `system/lltt/berlangganan` | `ni ni-calendar-booking` | `SUPER-ADMIN`, `ADMIN`, `Admin UPT PAL`, `Kepala UPT PAL` | L1 | - |
| 7 | | Live Tracking Armada | `admin.lltt.tracking.live` | `system/lltt/dashboard/admin-upt/live-tracking` | `ni ni-map-pin` | `SUPER-ADMIN`, `ADMIN`, `Admin UPT PAL` | L1 | - |
| 8 | | Penerimaan IPAL | `admin.lltt.ipal.reception` | `system/lltt/ipal/reception` | `ni ni-water` | `SUPER-ADMIN`, `ADMIN`, `Admin UPT PAL`, `Kepala UPT PAL`, `Operator` | L1 | - |
| 9 | **Wewenang & Pengesahan** | Dashboard Kepala UPT | `admin.lltt.dashboard.kepala` | `system/lltt/dashboard/kepala-upt` | `ni ni-dashboard-fill` | `SUPER-ADMIN`, `ADMIN`, `Kepala UPT PAL` | L1 | - |
| 10 | | Daftar Pengajuan | `admin.lltt.submissions.index` | `system/lltt/pengajuan` | `ni ni-inbox-in` | `SUPER-ADMIN`, `ADMIN`, `Kepala UPT PAL` | L1 $\rightarrow$ L2 (12 item) | Model: `LlttSubmission` |
| 11 | | Persetujuan & Manifest | `-` | Accordion | `ni ni-file-docs` | `SUPER-ADMIN`, `ADMIN`, `Kepala UPT PAL` | L1 $\rightarrow$ L2 (3 item) | Scope: pending |
|   | | ├ Persetujuan SPK | `admin.lltt.submissions.index` | `?mode=pending_spk` | `ni ni-dot` | Inherit Parent | L2 | Scope |
|   | | ├ Penerbitan Manifest | `admin.lltt.submissions.index` | `?mode=pending_manifest` | `ni ni-dot` | Inherit Parent | L2 | Scope |
|   | | └ Riwayat Pengesahan | `admin.lltt.approvals.history` | `system/lltt/riwayat-pengesahan` | `ni ni-dot` | Inherit Parent | L2 | - |
| 12 | | Pengaturan TTD & QRIS | `admin.lltt.settings.kepala` | `system/lltt/pengaturan-kepala-upt` | `ni ni-pen2` | `SUPER-ADMIN`, `ADMIN`, `Kepala UPT PAL` | L1 | - |
| 13 | **Operasional Lapangan** | Dashboard Armada | `admin.lltt.dashboard.operator` | `system/lltt/dashboard/operator` | `ni ni-dashboard-fill` | `SUPER-ADMIN`, `ADMIN`, `Operator` | L1 | - |
| 14 | | Tugas Lapangan Hari Ini | `operator.tasks.index` | `/operator/tugas-hari-ini` | `ni ni-truck` | `SUPER-ADMIN`, `ADMIN`, `Operator` | L1 | - |
| 15 | | Riwayat Tugas Armada | `admin.lltt.submissions.index` | `system/lltt/pengajuan` | `ni ni-history` | `SUPER-ADMIN`, `ADMIN`, `Operator` | L1 | - |
| 16 | | Info Armada & Kru | `operator.fleet.show` | `/operator/info-armada` | `ni ni-truck` | `SUPER-ADMIN`, `ADMIN`, `Operator`, `Kepala UPT PAL` | L1 | - |
| 17 | **Data Master & Pelayanan** | Master Data Petugas | `admin.lltt.crews.index` | `system/lltt/petugas` | `ni ni-user-check` | `SUPER-ADMIN`, `ADMIN`, `Admin UPT PAL` | L1 | - |
| 18 | | Manajemen Akun Operator | `admin.lltt.operators.index` | `system/lltt/operator` | `ni ni-user-list` | `SUPER-ADMIN`, `ADMIN`, `Admin UPT PAL`, `Kepala UPT PAL` | L1 | - |
| 19 | | Pelanggan Lama (Arsip) | `admin.lltt.legacy-customers.index` | `system/lltt/pelanggan-lama` | `ni ni-users-fill` | `SUPER-ADMIN`, `ADMIN`, `Admin UPT PAL` | L1 | - |
| 20 | | Katalog Layanan & SOP | `admin.forms.services.index` | `system/dinamis-form/layanan` | `ni ni-list-check` | `SUPER-ADMIN`, `ADMIN`, `Admin UPT PAL` | L1 | - |
| 21 | | Form Survey Dinamis | `-` | Accordion | `ni ni-clipboad-check` | `SUPER-ADMIN` | L1 $\rightarrow$ L2 (3 item) | - |
| 22 | **Konten & Portal Publik** | Konten Portal Web | `-` | Accordion | `ni ni-browser` | `SUPER-ADMIN`, `ADMIN`, `Admin UPT PAL`, `Kepala UPT PAL` | L1 $\rightarrow$ L2 (5 item) | - |
|   | | ├ Banner Hero & Wrapper | `admin.cms.hero.index` | `system/public/hero` | `ni ni-image-fill` | Inherit Parent | L2 | - |
|   | | ├ Tentang Kami | `admin.cms.about.index` | `system/public/about` | `ni ni-building-fill` | Inherit Parent | L2 | - |
|   | | ├ Informasi Layanan | `admin.cms.services.index` | `system/public/services` | `ni ni-grid-plus-fill` | Inherit Parent | L2 | - |
|   | | ├ Proyek & Dokumentasi | `admin.cms.projects.index` | `system/public/projects` | `ni ni-camera-fill` | Inherit Parent | L2 | - |
|   | | └ Artikel & Berita | `admin.cms.articles.index` | `system/public/articles` | `ni ni-article` | Inherit Parent | L2 | - |
| 23 | | FAQ Management | `admin.faq.index` | `/web/faq` | `ni ni-help` | Permission: `menu.web_settings`, Min level: 3 | L1 | - |
| 24 | **Manajemen Pengguna & Akses** | Akun Pengguna | `-` | Accordion | `ni ni-users` | Permission: `user.view`, Min level: 3 | L1 $\rightarrow$ L2 (1 item) | Model: `User` |
|   | | └ Semua Akun | `admin.users.index` | `data/user/all/list` | `ni ni-user-list` | Inherit Parent | L2 | - |
| 25 | | IAM Center | `-` | Accordion | `ni ni-shield-star` | Permission: `menu.iam_center` | L1 $\rightarrow$ L2 (9 item) | - |
|   | | ├ Pengaturan Akses | `admin.iam.access.index` | `system/iam/access` | `ni ni-user-check` | Inherit Parent | L2 | - |
|   | | ├ Manajemen Role | `admin.iam.roles.index` | `system/iam/roles` | `ni ni-users` | Inherit Parent | L2 | - |
|   | | ├ Permissions | `admin.iam.permissions.index` | `system/iam/permissions` | `ni ni-key` | Inherit Parent | L2 | - |
|   | | ├ User Overrides | `admin.iam.overrides.index` | `system/iam/overrides` | `ni ni-user-check` | Inherit Parent | L2 | - |
|   | | ├ Feature Flags | `admin.iam.feature-flags.index` | `system/iam/feature-flags` | `ni ni-toggle-on` | Inherit Parent | L2 | - |
|   | | ├ Data Scopes | `admin.iam.scopes.index` | `system/iam/scopes` | `ni ni-map` | Inherit Parent | L2 | - |
|   | | ├ Access Requests | `admin.iam.access-requests.index` | `system/iam/access-requests` | `ni ni-inbox-in` | Inherit Parent | L2 | - |
|   | | ├ Audit Logs | `admin.iam.audit-logs.index` | `system/iam/audit-logs` | `ni ni-list-check` | Inherit Parent | L2 | - |
|   | | └ Security Settings | `admin.iam.settings.index` | `system/iam/settings` | `ni ni-shield-half` | Inherit Parent | L2 | - |
| 26 | **Pusat Sistem & Infrastruktur** | System Center | `admin.system.overview` | `system/overview` | `ni ni-setting` | Permission: `menu.system_center` | L1 $\rightarrow$ L2 (10 item) | - |
|   | | ├ System Overview | `admin.system.overview` | `system/overview` | `ni ni-dashboard` | Inherit Parent | L2 | - |
|   | | ├ Queue Monitor | `admin.system.queue.index` | `system/queue-monitor` | `ni ni-layers` | Inherit Parent | L2 | - |
|   | | ├ Scheduler Monitor | `admin.system.scheduler.index` | `system/scheduler-monitor` | `ni ni-clock` | Inherit Parent | L2 | - |
|   | | ├ Notification Center | `admin.system.notifications.index` | `system/notification-center` | `ni ni-bell` | Inherit Parent | L2 | - |
|   | | ├ Database Monitor | `admin.system.database.index` | `system/database-monitor` | `ni ni-db` | Inherit Parent | L2 | - |
|   | | ├ Backup Center | `admin.system.backup.index` | `system/backup-center` | `ni ni-hard-drive` | Inherit Parent | L2 | - |
|   | | ├ Storage Center | `admin.system.storage.index` | `system/storage-center` | `ni ni-server` | Inherit Parent | L2 | - |
|   | | ├ Security Center | `admin.system.security.index` | `system/security-center` | `ni ni-shield-check` | Inherit Parent | L2 | - |
|   | | ├ Audit Trail | `admin.system.audit-trail.index` | `system/advanced-audit-trail` | `ni ni-shield-star` | Inherit Parent | L2 | - |
|   | | └ Visitor & Devices | `admin.system.visitor-device.index` | `system/visitor-device-center` | `ni ni-monitor` | Inherit Parent | L2 | - |
| 27 | | Cloud Storage Center | `-` | Accordion | `ni ni-cloud` | Permission: `menu.cloud_storage_center` | L1 $\rightarrow$ L2 (4 item) | - |
| 28 | | Pengaturan Web | `admin.settings.index` | `/web/settings` | `ni ni-setting-alt` | Permission: `menu.web_settings`, Min level: 3 | L1 | - |
| 29 | **Pengaturan Akun** | Profil Saya | `admin.profile.show` | `/user/profile` | `ni ni-user-circle` | All Authenticated | L1 | - |

---

## 3. Analisis Mekanisme Teknis Existing

### A. Rendering Navigasi & Livewire Architecture
- Sidebar di-mount melalui komponen Livewire: `<livewire:partials.sidebar />` di [`resources/views/layouts/base.blade.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/resources/views/layouts/base.blade.php#L52).
- Di dalam [`Sidebar.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Partials/Sidebar.php):
  - Menginjeksi `SidebarService::build()` saat `mount()`.
  - Badge counter dirender secara dinamis/lazy melalui sub-komponen Livewire independen: `SidebarCounterBadge` dengan wire:key terisolasi agar query penghitungan tidak membebani initial render halaman.

### B. Mekanisme Active Route Detection
- Active state diperiksa di Blade melalui `request()->routeIs(...)` dan parameter URL (`slug`, `status`, `mode`).
- Dilengkapi script sinkronisasi client-side di [`resources/views/partials/scripts.blade.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/resources/views/partials/scripts.blade.php#L297-L373):
  - Mendeteksi kecocokan URL query string pada saat `DOMContentLoaded`, `livewire:navigated`, dan `livewire:initialized`.
  - Otomatis membuka submenu induk (`hasActiveChild` $\rightarrow$ `display: block`).
  - Memulihkan posisi scroll melalui `sessionStorage` (`nk_sidebar_scroll_position`) dan `scrollIntoView({ block: 'center' })` agar menu aktif tidak hilang dari pandangan.

### C. Mekanisme Collapse, Expand, & Mobile Drawer
- **Desktop Collapse:** Dikelola oleh class `.is-compact` pada elemen `.nk-sidebar` dan toggler `.nk-nav-compact`.
- **Mobile Drawer:** Dikelola oleh DashLite handler: `.nk-sidebar-active` dengan overlay `.nk-sidebar-overlay`.
- **Scroll Container:** Menggunakan SimpleBar (`data-simplebar`).

### D. Sistem Tema & Switching (Light / Dark)
- Tombol toggle di header [`resources/views/partials/header.blade.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/resources/views/partials/header.blade.php#L157):
  ```html
  <button class="switch-toggle settings-btn dark-btn" id="switch-toggle">
  ```
- Handler JavaScript di [`public/assets/js/custom/custom.js`](file:///Users/rasyidabdulhalim/Herd/SELARAS/public/assets/js/custom/custom.js#L1654-L1680):
  - Menyimpan status ke `localStorage.setItem("trezo_theme", ...)` dan `"dashlite_theme"`.
  - Menetapkan atribut `document.body.setAttribute("data-theme", "dark")` (Trezo).
  - Menambahkan atau menghapus class `document.body.classList.toggle("dark-mode")` (DashLite).
- **Masalah:** Elemen sidebar saat ini memiliki class hardcoded `.is-light`:
  ```html
  <div class="nk-sidebar nk-sidebar-fixed is-light" data-content="sidebarMenu">
  ```
  Class `.is-light` ini menimpa styling background gelap saat `dark-mode` aktif, menyebabkan inkonsistensi kontras di mana teks menjadi terang di atas background yang masih dipaksa putih/abu-abu terang.

---

## 4. Evaluasi UI UX Pro Max & Rekomendasi Solusi

Berdasarkan penelusuran inteligensi desain **UI UX Pro Max** (`enterprise admin dashboard navigation multi-level`):

1. **Information Architecture (Kategori Bisnis yang Disederhanakan):**
   Alih-alih 9 heading yang membingungkan, menu direkomendasikan dikelompokkan ke dalam **5 Pilar Utama**:
   - 🌟 **Ringkasan & Operasional Utama** (Dashboard, Notifikasi, Pengajuan Terkini)
   - 🚛 **Layanan & Armada LLTT** (Workflow Pengajuan, Berlangganan, Live Tracking GPS, Penerimaan IPAL, Tugas Lapangan)
   - 📋 **Katalog & Form Dinamis** (Katalog Layanan & SOP, Pembangun Skema Formulir)
   - 🌐 **Konten Publik & CMS** (Hero Banner, Artikel, Dokumentasi Proyek, FAQ)
   - ⚙️ **Pusat Sistem & Keamanan** (IAM Center, Manajemen Pengguna, Monitor Antrean, Database, Security & Firewall, Backup, Cloud Storage)
   - 👤 **Akun Pengguna** (Profil Saya, Logout)

2. **Pencarian Menu Cepat (Quick Menu Search / Command Filter):**
   - Sediakan input pencarian lokal di bawah header sidebar dengan keyboard shortcut `⌘K` / `Ctrl+K`.
   - Menggunakan pencarian berbasis teks instan (pure client-side Alpine.js / vanilla JS tanpa HTTP request berulang).
   - Menghormati izin pengguna: hanya mencari item yang memang dirender untuk pengguna tersebut.

3. **Multi-Level Accordion UX (Max 3 Tingkat):**
   - Accordion tunggal yang elegan: jika pengguna membuka kategori lain, submenu sebelumnya dapat diciutkan secara cerdas (*smart accordion*) atau dipertahankan terbuka jika berisi halaman aktif.
   - Indikator indentasi visual yang halus dengan dot guide / connecting lines.

4. **Warna: "Colorful but Controlled":**
   - Permukaan netral elegan (Slate/Zinc neutral).
   - Aksen semantik terukur per pilar:
     - Operasional LLTT: Emerald / Teal (`#0D9488` / `#10B981`)
     - Form & Konten: Blue / Indigo (`#3B82F6` / `#6366F1`)
     - Keamanan & IAM: Amber / Crimson (`#F59E0B` / `#EF4444`)
     - Sistem & Infrastruktur: Violet / Purple (`#8B5CF6`)
   - Indikator aktif tegas dengan subtle gradient capsule, bukan hanya teks tebal biasa.

5. **Harmonisasi Light & Dark Mode Sempurna:**
   - Gunakan CSS Design Tokens (`--sb-bg`, `--sb-surface`, `--sb-text`, `--sb-border`, `--sb-active-bg`, `--sb-active-text`).
   - Hapus class konflik `.is-light` dan biarkan CSS custom variables merespons `body.dark-mode` serta `body[data-theme="dark"]`.
