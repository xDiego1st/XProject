# 09 — UI/UX System Design, Component Standards & Conceptual Wireframes

**Status:** `Target State` UI/UX Specification (`UI-001` s/d `UI-012`)  
**Prinsip Utama:** *Brand-Neutral*, *Dual-Theme Zero-Flicker*, *App-Shell Shimmer First*, *Modular Parameterized Components*, dan *Zero Inline Monolith*.

---

## 1. Evaluasi Audit Desain UI (`ProjectStarter` vs `SIDAK`)

| Aspek Sistem Desain | Temuan pada `ProjectStarter` (`Current State`) | Kematangan pada `SIDAK` (`Reference State`) | Rancangan Target `ProjectStarter v2.0` |
|---|---|---|---|
| **Framework & Token Warna** | Softnio DashLite (Bootstrap 5) + skin `theme-blue.css` (`#0971fe`), `theme-green.css` (`#0fac81`), dll.; kunci `localStorage` masih `selaras_theme`. | Sama, ditambah *View Transitions API* lingkaran mulus saat ganti tema & bootstrapper sinkron di `<head>`. | Token CSS variabel generik (`--app-primary`, `--app-surface-*`), kunci `app_theme`, pilihan skin warna aksen dari `WebSettings`. |
| **Tipografi, Spasi, Radius & Bayangan** | Font `DM Sans` + ikon `Nioicon` (`ni-*`), `RemixIcon`, `Bootstrap Icons`; radius kartu `12px–16px`, tombol/input `8px`, tinggi input `38px`. | Konsisten dan terjaga jarak antar-elemen form, tombol aksi, serta *anti-clipping dropdown* (`z-index: 1065`). | Standarkan skala tipografi `DM Sans`, tinggi kontrol `38px` sejajar Select2, radius `12px` kartu / `8px` input. |
| **Dark Mode Compatibility** | Masih terdapat kebocoran latar putih statis & badge tak terbaca akibat urutan muat `vendor.css` setelah `app.css`. | Menerapkan **5 Quad-Ancestor Dark Mode Selectors** (`.dark-mode`, `[data-theme="dark"]`, `[data-bs-theme="dark"]`, `html.dark-mode`, `body.dark-mode`) + compound selector `.badge.<custom>` `!important`. | Wajibkan **5 Quad-Ancestor Selectors** & komponen `<x-custom.badge.live-status>` di seluruh halaman. |
| **Data Tables, Filter, Bulk & Pagination** | Markup tabel belum seragam; `WithBulkAction` memuat semua model ke RAM dan kehilangan seleksi lintas halaman. | Suite 12 komponen `<x-custom.table.*>`, `<x-custom.table.pagination>`, dan *Gmail Exclusion Cross-Page Selection* `O(perPage)`. | Adopsi penuh suite 12 komponen tabel modular SIDAK (ganti class CSS `.sidak-*` / `.warga-*` menjadi `.app-*`). |
| **Loading, Empty, Error & Modal States** | Banyak halaman mengeksekusi kueri berat saat *initial mount* tanpa *shimmer*; beberapa modal dibuka dengan roundtrip `wire:click`. | **Progressive App-Shell Shimmer** (`WithProgressiveDeferredLoad` + `<x-custom.shimmer.*>`), modal sisi klien (`data-bs-toggle`), dan `wire:loading` aman (`style="display: none;"`, tanpa `.d-flex`). | Wajibkan pola *App-Shell Shimmer*, modal sisi klien 0ms, dan `wire:loading` ber-`wire:target` spesifik. |
| **Kebocoran Identitas Bisnis di UI** | Sidebar/Footer/Login memuat `SELARAS`, `UPT PAL`, `Dinas PUPR`, `logo-kota.png`, dan 3.125 baris CSS/JS inline login IPAL. | `admin-brand-info.blade.php` & `footer.blade.php` memuat `Pemerintah Kota Pekanbaru` & `Diskominfotiksan`. | **Bersihkan 100%**: gunakan logo SVG netral `logo-default.svg` dan teks dinamis dari `WebSettings`. |

---

## 2. Spesifikasi Persyaratan UI/UX (`UI-001` s/d `UI-012`)

| ID | Nama Requirement | Deskripsi & Justifikasi Bisnis | Prioritas & Dependensi | Acceptance Criteria (`Given / When / Then`) | Metode Verifikasi |
|---|---|---|---|---|---|
| `UI-001` | Brand-Neutral Design Tokens & Konfigurasi Skin Tema | Menyediakan sistem token CSS variabel (`--app-primary`, `--app-radius`, permukaan terang/gelap), pilihan skin tema (`blue`, `emerald`, `indigo`, `slate`), dan logo/favicon default SVG netral tanpa referensi Pekanbaru/SIDAK/SELARAS di komponen UI maupun modal informasi aplikasi. *Justifikasi*: Aplikasi baru langsung tampil profesional tanpa jejak proyek lama. | **P0**<br>Deps: `FR-CLN-005`, `FR-EXT-001` | **Given** instalasi baru dijalankan, **When** seluruh halaman Auth dan Admin diperiksa, **Then** tidak ditemukan gambar `logo-kota.png` ataupun teks instansi lama, dan perubahan nama/logo di `WebSettings` otomatis tercermin di seluruh UI. | UI Inspection & Feature Test |
| `UI-002` | Protokol Wajib Dual-Theme (Light & 5 Quad-Ancestor Dark Mode) | Memuat skrip sinkron penentu tema di `<head>` (bebas kedipan putih *FOUC*) dan mewajibkan setiap aturan CSS kustom menyertakan 5 selector leluhur mode gelap (`.dark-mode`, `[data-theme="dark"]`, `[data-bs-theme="dark"]`, `html.dark-mode`, `body.dark-mode`) tanpa warna latar inline putih statis (`#fff`, `#f8fafc`). *Justifikasi*: Menjamin keterbacaan kontras tinggi pada kedua mode tampilan. | **P0**<br>Deps: `UI-001` | **Given** pengguna mengaktifkan Dark Mode dan me-refresh halaman, **When** halaman dimuat dari awal hingga selesai hidrasi, **Then** tidak terjadi kilatan putih (*zero-flicker*) dan tidak ada kartu/tabel/modal/dropdown yang berlatar putih bocor. | Dark Mode Target Pages Test |
| `UI-003` |Pemisahan Kode Frontend (Zero Large Inline CSS/JS in Blade) | Melarang blok `<style>` atau `<script>` besar di dalam berkas `.blade.php`; seluruh modul JavaScript ditempatkan di `resources/js/{components,modules,utils}/` dan stylesheet di `resources/css/{components,pages}/` yang dikompilasi melalui Vite. *Justifikasi*: Kepatuhan CSP berbasis nonce, kemudahan *caching*, dan keterpeliharaan kode. | **P1**<br>Deps: `FR-SEC-004` | **Given** seluruh file `.blade.php` dipindai oleh skrip audit frontend, **When** ukuran blok inline diperiksa, **Then** tidak ada komponen halaman yang menanamkan aplikasi JS/CSS monolitik di dalam Blade. | Static Frontend Lint Test |
| `UI-004` | Standar Komponen Tabel Modular & Custom Pagination | Mewajibkan setiap halaman daftar data menggunakan komponen terparameterisasi: `<x-custom.table.executive-header>`, `<x-custom.cards.metric-card>`, `<x-custom.table.card>`, `<x-custom.table.toolbar>`, `<x-custom.table.filter-panel>`, `<x-custom.table.empty-state>`, dan `<x-custom.table.pagination>` (`$show = [10, 25, 50, 100, 250]`, target sentuh mobile `>= 44x44px`). *Justifikasi*: Konsistensi UX di seluruh modul dan bebas duplikasi kode HTML tabel. | **P0**<br>Deps: `None` | **Given** halaman tabel admin dibuka pada desktop maupun layar mobile `375px`, **When** toolbar, filter, dan paginasi diuji, **Then** rentang data, lompat halaman (*jump-to-page*), dan pilihan per-halaman berfungsi tanpa horizontal overflow halaman. | Feature Table Standard Test |
| `UI-005` | Cross-Page Selection (Gmail Exclusion Model) & Async Progress | Mengimplementasikan seleksi baris lintas halaman menggunakan `WithCustomPagination` + `WithBulkAction` (`$selectAllMatching` + `$excludedIds`, menggunakan `wire:model.live="selected"`) beserta `<x-custom.table.selection-banner>` dan `<x-custom.job-progress-overlay />` / `GlobalSchedulerTaskDock`. *Justifikasi*: Memungkinkan admin memilih ribuan baris hasil filter tanpa kehabisan memori atau kehilangan pilihan saat berpindah halaman. | **P1**<br>Deps: `FR-SYS-004`, `UI-004` | **Given** hasil pencarian memiliki 500 baris (20 halaman @ 25 baris), **When** admin mencentang halaman 1, klik *"Pilih seluruh 500 data"*, pindah ke halaman 2, dan menghapus centang 2 baris, **Then** jumlah terpilih menjadi `498` secara akurat. | Feature Cross-Page Bulk Test |
| `UI-006` | Progressive App-Shell Shimmer (`< 50ms` Shell First) | Menerapkan `WithProgressiveDeferredLoad` (`wire:init="loadDataInit"`) atau `HasShimmerPlaceholder` menggunakan `<x-custom.shimmer.{table,metric-cards,cards-grid,chart}>` pada halaman admin ber-kueri berat, tanpa polling aktif sebelum `$readyToLoad === true`, dan memastikan modal tertutup mengeksekusi `0` kueri. *Justifikasi*: Transisi antarmuka seketika tanpa layar membeku saat klik menu. | **P1**<br>Deps: `UI-002` | **Given** pengguna berpindah antar-halaman admin, **When** respons awal diterima, **Then** kerangka halaman dan *shimmer skeleton* langsung tampil sebelum kueri agregasi/tabel selesai dimuat. | Feature Shimmer Render Test |
| `UI-007` | Standar Loading Tombol Livewire Anti-Prematur & Modal Sisi Klien | Mewajibkan setiap tombol aksi Livewire memiliki `wire:loading` (`style="display: none;"`, tanpa class `.d-flex`/`.d-inline-flex` langsung), `wire:loading.remove`, `wire:loading.attr="disabled"`, dan `wire:target="<method>"` spesifik; serta membuka modal konfirmasi/form yang tidak butuh komputasi server langsung di sisi klien (`data-bs-toggle="modal"` / Alpine). *Justifikasi*: Responsivitas instan dan mencegah spinner muncul prematur saat halaman pertama dimuat. | **P0**<br>Deps: `None` | **Given** halaman formulir/tabel pertama kali dirender sebelum klik apa pun, **When** DOM diperiksa, **Then** seluruh indikator `wire:loading` tersembunyi (`display: none`) dan klik tombol konfirmasi membuka modal seketika tanpa request jaringan. | UI & Feature Modal Test |
| `UI-008` | Standar Select2 dengan Pencarian Aktif di Semua Form, Filter & Modal | Mewajibkan seluruh elemen `<select>` memakai komponen `<x-custom.forms.select2>` dengan kotak pencarian aktif (`minimumResultsForSearch: 0`), `width: '100%'`, tinggi `38px` sejajar input teks, auto-deteksi `dropdownParent` di dalam Bootstrap Modal, serta pembungkus `wire:ignore`. *Justifikasi*: Kemudahan memilih opsi panjang dan mencegah kotak pencarian Select2 terkunci fokus di dalam modal. | **P1**<br>Deps: `UI-002` | **Given** sebuah `<select>` berada di dalam modal form maupun panel filter pada Dark & Light Mode, **When** dibuka pengguna, **Then** kolom ketik pencarian langsung aktif dan daftar opsi tidak terpotong batas modal. | UI Select2 Standards Test |
| `UI-009` | Navigasi Tab Horizontal Scrollable Berbungkus Kartu & Indikator Muat | Mewajibkan setiap baris tab horizontal dibungkus permukaan `Card` Dual-Theme melalui `<x-custom.tabs.scrollable-nav>` (`flex-nowrap`, tombol geser `<` dan `>`) dengan indikator spinner per-tab ber-`wire:target` spesifik saat berpindah tab. *Justifikasi*: Mencegah tab terlipat berantakan pada layar sempit dan memberi umpan balik saat berpindah tab. | **P1**<br>Deps: `UI-002`, `UI-007` | **Given** halaman memiliki 7 tab (seperti System/DB/Security Center) pada layar mobile, **When** digeser atau diklik, **Then** baris tab tetap satu baris rapi di dalam kartu dengan tombol navigasi kiri/kanan dan spinner tampil hanya pada tab yang diklik. | UI Responsive Tabs Test |
| `UI-010` | Executive Header Actions, More Dropdown & Mobile Icon-Only Tooltip | Membatasi maksimal 1–2 tombol aksi utama pada sisi kanan `<x-custom.table.executive-header>`, mengelompokkan aksi sekunder ke tombol **More (`ni-more-v`)** (`data-bs-display="static"`, anti-clipping), dan mengubah tombol aksi menjadi *icon-only* ber-tooltip pada layar `< 576px`. *Justifikasi*: Menjaga kerapian header di layar desktop maupun ponsel. | **P2**<br>Deps: `UI-004` | **Given** halaman memiliki 5 aksi header (Tambah, Import, Export, Riwayat, Sinkron), **When** dirender di desktop & mobile, **Then** maksimal 2 tombol utama tampil langsung, sisanya rapi di menu *More*, dan di mobile tampil ikon dengan tooltip aktif. | UI Header Actions Test |
| `UI-011` | Smart Navigation Confirmation untuk Rute Lintas-Layout / Eksternal | Menampilkan modal konfirmasi `<x-custom.modal.navigation-confirmation />` dengan pilihan *"Buka di Tab Baru"* (direkomendasikan) dan *"Lanjutkan di Halaman Ini"* untuk item menu daun (*leaf menu*) yang berpindah ke layout layar penuh atau domain berbeda, tanpa pernah menempelkan trigger modal pada menu induk akordion. *Justifikasi*: Mencegah admin kehilangan konteks pekerjaan atau isian form saat berpindah layout. | **P2**<br>Deps: `FR-EXT-004` | **Given** item sidebar memiliki metadata `navigation_confirm.enabled = true`, **When** diklik oleh admin, **Then** modal pilihan tab muncul seketika di klien tanpa menjalankan `wire:navigate` paksa. | Feature Sidebar Navigation Test |
| `UI-012` | Centered Live Status Badges Anti-Invisible Contrast | Mewajibkan seluruh lencana status menggunakan `<x-custom.badge.live-status>` dengan tata letak `inline-flex align-items-center`, titik indikator terpusat vertikal, serta selector majemuk `.badge.badge-soft-*` dengan `--bs-badge-color` dan `!important` agar tidak pernah tertimpa teks putih tak terlihat oleh `vendor.css`. *Justifikasi*: Menjamin keterbacaan status pada Light & Dark Mode. | **P1**<br>Deps: `UI-002` | **Given** badge status soft (`success`, `warning`, `danger`, `info`, `neutral`) dirender setelah `vendor.css` dimuat, **When** warna teks dan latar dihitung browser pada kedua tema, **Then** rasio kontras memenuhi keterbacaan WCAG AA (tidak putih di atas putih). | CSS Contrast Check |

---

## 3. Wireframe Konseptual 9 Antarmuka Inti Platform

### 3.1. Admin Dashboard (`/dashboard`)
```text
+--------------------------------------------------------------------------------------------------+
| [Sidebar]  | [Header: Toggle | Breadcrumb: Dashboard | Theme Switch | Bell (3) | User Dropdown]  |
| - Dashboard|-------------------------------------------------------------------------------------|
| - Forms    | [Executive Header: Dashboard Operasional | Badge: Live | Action: Refresh]           |
| - Users    |-------------------------------------------------------------------------------------|
| - IAM      | [Metric Card 1: Total Users] [Metric Card 2: Active Sessions] [Card 3: Queue] [4: Health]|
| - System   |-------------------------------------------------------------------------------------|
| - Security | [Card Col-8: Tren Aktivitas & Login 7 Hari (Chart)] | [Card Col-4: System Status]   |
| - Storage  |-------------------------------------------------------------------------------------|
| - Settings | [Card Col-6: Aktivitas Terbaru (Audit Stream)]      | [Card Col-6: Plug-in Widgets] |
+--------------------------------------------------------------------------------------------------+
                              [Floating Bottom-Right: Global Scheduler Task Dock (2 Tugas Selesai)]
```

### 3.2. System Center (`/system/overview`, `/queue-monitor`, `/database-monitor`, `/backup-center`)
```text
+--------------------------------------------------------------------------------------------------+
| [Executive Header: System Center | Primary Action: Run Health Check | More (v): Maintenance Mode]|
+--------------------------------------------------------------------------------------------------+
| [Card Scrollable Tabs: < | Overview | Health | Database | Queue & Tasks | Scheduler | Backups | Logs | > ]|
+--------------------------------------------------------------------------------------------------+
| [4 Metric Cards: App & PHP Runtime | DB Latency & Hit% | Queue Workers (SCAN) | Disk & Last Backup] |
+--------------------------------------------------------------------------------------------------+
| [Sub-View Content (Progressive Shimmer -> Data):                                                 |
|  - Tab Queue: Toolbar + Gmail Selection Banner + Tabel Jobs/Failed Jobs + Bulk Retry/Delete      |
|  - Tab Database: Snapshot Chart + Slow Query Table (Sanitized) + Read-Only EXPLAIN Sandbox Modal |
|  - Tab Backups: Spatie Encrypted Archive Table + Create DB/Media Backup + Upload to Cloud        |
|  - Tab Logs: Select2 Log File + Level Filter + Tail-Streamed Monospace Viewer]                   |
+--------------------------------------------------------------------------------------------------+
```

### 3.3. Security Center (`/system/security-center`)
```text
+--------------------------------------------------------------------------------------------------+
| [Executive Header: Security Center | Primary: Block IP (Client Modal) | More (v): Security Policy]|
+--------------------------------------------------------------------------------------------------+
| [Card Scrollable Tabs: < | Posture Overview | Active Sessions | Login & Lockouts | IP Firewall | CSP | > ]|
+--------------------------------------------------------------------------------------------------+
| [Metric Cards: Real Posture Score (Enforced Rules) | Locked Accounts | Blocked IPs | 2FA Adoption]|
+--------------------------------------------------------------------------------------------------+
| [Table Card: Toolbar (Search, Severity/Status Filter Select2) + Selection Banner                 |
|  Columns: Timestamp | Actor / IP | Device & UA | Event / Status Badge | Action (Unlock / Unblock)]|
+--------------------------------------------------------------------------------------------------+
```

### 3.4. Cloud Storage Center (`/system/cloud-storage/*`)
```text
+--------------------------------------------------------------------------------------------------+
| [Executive Header: Cloud Storage Center | Primary: + Add Provider | More (v): Run Orphan Scan]   |
+--------------------------------------------------------------------------------------------------+
| [Card Scrollable Tabs: < | Storage Overview | Providers & Disks | File Browser | Upload Queue | Quarantine | > ]|
+--------------------------------------------------------------------------------------------------+
| [Provider Cards Grid: [Local Private (Default) - OK] [S3 / MinIO - OK] [Google Drive OAuth - OK]]|
+--------------------------------------------------------------------------------------------------+
| [File Browser / Quarantine Table: Breadcrumb Jail Root -> Folder | Upload Dropzone | Signed Preview]|
+--------------------------------------------------------------------------------------------------+
```

### 3.5. Activity Log / Unified Audit Explorer (`/system/audit` & `/account/my-activity`)
```text
+--------------------------------------------------------------------------------------------------+
| [Executive Header: Unified Audit Explorer | Primary: Export Report (Async) | Badge: Append-Only] |
+--------------------------------------------------------------------------------------------------+
| [Card Scrollable Stream Tabs: < | All | Auth | IAM | Data Diffs | Security | Sensitive | Workflow | > ]|
+--------------------------------------------------------------------------------------------------+
| [Filter Panel: Date Range (SARGable) | Actor Select2 | Module Select2 | Severity | Correlation ID]|
| [Table: Occurred At | Stream Badge | Actor & Role | Action & Subject | IP | [Detail Diff Modal]] |
| *Catatan Keamanan: TIDAK ADA tombol Clear / Truncate Log di seluruh halaman ini.*                |
+--------------------------------------------------------------------------------------------------+
| [Modal Detail Audit: Metadata Context + Correlation Trace + Redacted Side-by-Side Old vs New JSON]|
```

### 3.6. Dynamic Form Builder (`/system/forms/{id}/builder`)
```text
+--------------------------------------------------------------------------------------------------+
| [Header: Form Title (v2 Draft) | Badge: Published v1 | Actions: [Preview] [Save Draft] [Publish v2]]|
+--------------------------------------------------------------------------------------------------+
| [Card Tabs: < | Schema Builder | Validation & Conditions | Workflow & Approval | Access | Submissions | > ]|
+--------------------------------------------------------------------------------------------------+
| [Col-3: Field Palette (18+ Types)] | [Col-5: Drag-Drop Sections & Fields] | [Col-4: Field Inspector]|
| - Text / Number / Email / Phone    |  [Section 1: Data Pemohon]           | - Label & Stable Key   |
| - Date / Time / Select2 / Radio    |    [::] Nama Lengkap (Required)      | - Validation Rules UI  |
| - File / Camera / Signature        |    [::] Kategori (Select2)           | - Conditional Show/Hide|
| - Coordinate (Map Picker v2)       |  [Section 2: Lampiran / Repeater]    | - Sensitive Field Toggle|
| - Nested Repeater / Heading        |    [+ Add Field]                     | - Cascading Depends On |
+--------------------------------------------------------------------------------------------------+
```

### 3.7. Notification Center & Template Studio (`/system/notification-center`)
```text
+--------------------------------------------------------------------------------------------------+
| [Executive Header: Notification Center | Primary: + Create Broadcast / Campaign | More: Settings]|
+--------------------------------------------------------------------------------------------------+
| [Card Scrollable Tabs: < | Delivery Logs | Multi-Channel Templates | Scheduled Campaigns | Channels | > ]|
+--------------------------------------------------------------------------------------------------+
| [Template Studio Split View:                                                                     |
|  Left: Event Key & Channel Toggles (In-App [x], Email [x], WhatsApp [x]) + Placeholder Chips     |
|  Right: Live Preview Card (In-App Bell Toast, Email Layout, WhatsApp Bubble Preview)]            |
+--------------------------------------------------------------------------------------------------+
```

### 3.8. User Management & IAM Matrix (`/users` & `/system/iam/*`)
```text
+--------------------------------------------------------------------------------------------------+
| [Executive Header: Manajemen Pengguna | Primary: + Tambah User | More (v): Import Wizard, Export]|
+--------------------------------------------------------------------------------------------------+
| [Card Role Filter Tabs: < | Semua Akun | SUPER-ADMIN (100) | ADMIN (80) | MANAGER (50) | USER (10) | Sampah | > ]|
+--------------------------------------------------------------------------------------------------+
| [Toolbar + Filter Panel (Status Akun, 2FA Status, Rentang Login) + Cross-Page Selection Banner]  |
| [Table: [x] | User & Email | Roles Badge | 2FA | Account Status | Last Seen | Actions (...) ]    |
+--------------------------------------------------------------------------------------------------+
```

### 3.9. Application Settings (`/system/settings`)
```text
+--------------------------------------------------------------------------------------------------+
| [Executive Header: Pengaturan Aplikasi | Primary: Simpan Perubahan (wire:loading + target)]      |
+--------------------------------------------------------------------------------------------------+
| [Card Scrollable Tabs: < | Identitas & Branding | Tema & Layout | Autentikasi | Legal & Notice | Navigasi | > ]|
+--------------------------------------------------------------------------------------------------+
| [Form Grid Dual-Theme:                                                                           |
|  - Nama Aplikasi, Tagline, Hak Cipta Footer (Netral)                                             |
|  - Uploader Logo Light, Logo Dark, Favicon (Raster PNG/WebP Tervalidasi GD, Pratinjau Langsung)  |
|  - Skin Warna Default & Mode Default (Light / Dark / System)                                     |
|  - Toggle Registrasi Publik, Verifikasi Email, & Sanitized Login Notice Banner]                  |
+--------------------------------------------------------------------------------------------------+
```
