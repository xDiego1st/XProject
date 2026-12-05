# COMPREHENSIVE TECHNICAL AUDIT REPORT
## Project: SELARAS (Sistem Elektronik Layanan Air Limbah Dan Sanitasi Kota Pekanbaru)
### UPT Pengelolaan Air Limbah (UPT PAL) — Dinas Pekerjaan Umum dan Penataan Ruang Kota Pekanbaru

> **Tanggal Audit:** 01 November 2026  
> **Lead Auditor:** Senior Software Architect, Laravel & Livewire Specialist, Database Performance Engineer, Security Auditor  
> **Status:** **ANALYSIS & AUDIT COMPLETE (Read-Only Verified)**  
> **Target Lingkungan:** Laravel 13.39.0, PHP 8.5.12, Livewire 4.4.8, PostgreSQL 18.1, Redis  
> **Dokumen Terkait:**  
> - `02-performance-audit.md` (Analisis Performa Database, Backend, Livewire & Frontend)  
> - `03-livewire-component-strategy.md` (Strategi Reusable Component & Dekomposisi Komponen)  
> - `04-feature-roadmap.md` (Peta Jalan Pengembangan Fitur & Kebutuhan Operasional)  
> - `05-refactoring-roadmap.md` (Rencana Teknis Refactoring & Eliminasi Utang Teknis)  
> - `06-implementation-plan.md` (Jadwal & Tahapan Implementasi Berbasis Prioritas)

---

## 1. RINGKASAN EKSEKUTIF (EXECUTIVE SUMMARY)

Audit arsitektur, kualitas kode, performa, keamanan, dan kehandalan telah dilakukan secara menyeluruh terhadap seluruh *source code* aplikasi **SELARAS Pekanbaru**. Pemeriksaan dilakukan secara ketat berbasis bukti (*evidence-based*) tanpa melakukan perubahan *source code* maupun manipulasi struktur basis data pada tahap ini.

Aplikasi **SELARAS** merupakan sistem operasional layanan publik terpadu yang memadukan layanan sanitasi lumpur tinja (LLTT - Layanan Lumpur Tinja Terjadwal/Tidak Terjadwal, perpipaan, non-perpipaan, dan pembuangan IPAL Bambu Kuning) dengan portal publik ramah warga, sistem formulir dinamis (*dynamic schema form engine*), Identity & Access Management (IAM), serta konsol pemantauan infrastruktur (*System Management Center*).

Secara fungsional, aplikasi telah mengakomodasi alur bisnis sanitasi kota Pekanbaru dengan matang. Namun, dari hasil audit mendalam ditemukan **sejumlah utang teknis kritis (*critical technical debt*)** yang berpotensi menimbulkan kerentanan keamanan, perlambatan performa ekstrem saat volume data meningkat, fragmentasi antarmuka, serta kerapuhan pada pengujian otomatis (*automated test suite*).

### Ringkasan Temuan Utama:
1. **Keamanan (Security & Access Control):** Ditemukan celah otorisasi kritis pada level Livewire Action di mana metode mutasi alur kerja (seperti `confirmByKepalaUpt`, `saveInvoice`, `markInvoiceAsPaid`, `approveIpalByHead` pada [`SubmissionDetail`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Lltt/Submission/SubmissionDetail.php) dan `selectTask` pada [`OperatorMobile`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Lltt/Assignment/OperatorMobile.php)) tidak memvalidasi hak akses pemanggil secara independen (*missing per-method authorization* & potensi IDOR).
2. **Performa Database & Query:**
   - Ketiadaan indeks kunci asing (*missing foreign key indexes*) pada relasi vital anak ke pengajuan (`lltt_assignments.submission_id`, `lltt_invoices.submission_id`, `lltt_status_histories.submission_id`, `lltt_manifests.submission_id`).
   - Indeks ganda redundan (*duplicate redundant index*) pada `lltt_submissions.ticket_number`.
   - Pemanggilan *accessors* komputasi rekursif berulang (`getFormDataAttribute`, `getCoordinatesAttribute`, `attached_files`) yang berpotensi memicu N+1 query.
   - Pemuatan massal hingga 2.000 model Eloquent lengkap beserta 4 relasi berat ke dalam memori PHP pada komponen peta pelacakan [`AdminTracking`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Lltt/Dashboard/AdminTracking.php#L257).
   - Multiplikasi kueri agregasi (`count()`) yang dieksekusi hingga 7–8 kali dalam satu kali render komponen tabel pengguna ([`TableUserList`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Data/TableUserList.php#L279)).
3. **Arsitektur Komponen Livewire:**
   - Munculnya komponen raksasa (*God Components*), seperti [`Booking\Index`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Public/Booking/Index.php) (2.645 baris PHP + 2.813 baris Blade = 5.458 baris), [`SubmissionDetail`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Lltt/Submission/SubmissionDetail.php) (1.000 baris), dan [`OperatorMobile`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Lltt/Assignment/OperatorMobile.php) (819 baris).
   - Ditemukan komponen duplikat dan kode mati (*dead code*) yang sudah tidak terpakai, yaitu modul [`App\Livewire\Lltt\Service\*`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Lltt/Service) (3 berkas komponen dan view-nya ditinggalkan demi `System\DinamisForm\Service\*`), berkas cadangan `.bak` di dalam direktori `app/`, serta 8 artefak berkas komponen `⚡*.blade.php` kosong di `resources/views/components/`.
4. **Reliabilitas & Testing:**
   - Dari 65 berkas tes otomatis, saat dijalankan secara menyeluruh terdapat **20 tes gagal** akibat polusi *state* database lokal PostgreSQL karena [`phpunit.xml`](file:///Users/rasyidabdulhalim/Herd/SELARAS/phpunit.xml#L25) menonaktifkan konfigurasi database SQLite in-memory dan [`TestCase.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/tests/TestCase.php) tidak menerapkan trait `DatabaseTransactions` atau `RefreshDatabase`.
5. **Frontend & Aset UI/UX:**
   - Terdapat **3 sistem desain antarmuka berbeda** yang berjalan bersamaan: DashLite (Backoffice Admin), Vuexy (Portal Warga), dan Custom Bootstrap (Landing Page Publik).
   - Bundel CSS vendor ([`vendor-803156cb.css`](file:///Users/rasyidabdulhalim/Herd/SELARAS/public/build/assets/)) berukuran raksasa (**1.6 MB** tanpa kompresi), memuat 6 set font ikon berbeda (FontAwesome, Themify, Bootstrap Icons, RemixIcon, Google Icons, Nioicon) dan 3 editor teks (Summernote, TinyMCE, Quill) secara simultan.

---

## 2. TECHNOLOGY STACK & DEPENDENCY INVENTORY

Audit memverifikasi versi aktual dan status pustaka yang terpasang pada sistem:

### A. Core Stack
| Komponen | Versi Terdeteksi | Catatan & Analisis |
|---|---|---|
| **Framework** | Laravel Framework 13.39.0 | Versi stabil terbaru Laravel 13 |
| **PHP Runtime** | PHP 8.5.12 (cli) | Menjalankan Zend OPcache v8.5.12 (via Laravel Herd) |
| **Reactive Engine** | Livewire 4.4.8 | Livewire 4 modern berbasis SFC/MFC |
| **Database Engine** | PostgreSQL 18.1 (Homebrew) | Database relasional utama (`db_selaras`), 95 tabel, ukuran 3.55 MB |
| **Cache Driver** | Redis | Digunakan untuk cache aplikasi, tag cache IAM, dan session |
| **Queue Driver** | Redis | Antrean pekerjaan background (ekspor, notifikasi) |
| **Broadcasting** | Pusher (Config) / Reverb 1.12.0 | `broadcasting.default = pusher`, namun `laravel/reverb` terpasang |
| **Asset Bundler** | Vite 4.0.0 & Laravel Vite Plugin 0.8.0 | Membangun aset JS dan CSS di `public/build/` |
| **CSS Framework** | Tailwind CSS 3.1.0 + Bootstrap 5 | Terjadi tumpang tindih styling antara Tailwind dan Bootstrap template |

### B. Analisis Dependensi Composer (`composer.json`)
- **Pustaka Tumpang Tindih (Redundant/Overlapping Packages):**
  - **PDF Generation:** Terdapat pustaka [`barryvdh/laravel-dompdf`](file:///Users/rasyidabdulhalim/Herd/SELARAS/composer.json#L13) (^3.1.1) DAN [`codedge/laravel-fpdf`](file:///Users/rasyidabdulhalim/Herd/SELARAS/composer.json#L14) (^1.12) secara bersamaan. DomPDF menggunakan rendering HTML-to-PDF, sedangkan FPDF menggunakan kueri koordinat kanvas langsung. Sebagian dokumen menggunakan DomPDF (SPK, Manifest), sementara laporan lama menggunakan FPDF.
  - **Notification Feedback:** Terpasang [`mckenziearts/laravel-notify`](file:///Users/rasyidabdulhalim/Herd/SELARAS/composer.json#L29) (^3.0) DAN [`devrabiul/laravel-toaster-magic`](file:///Users/rasyidabdulhalim/Herd/SELARAS/composer.json#L15) (^2.0) secara bersamaan, di samping penggunaan custom SweetAlert2 di Livewire.
  - **Production Require Anomaly:** Pustaka [`fakerphp/faker`](file:///Users/rasyidabdulhalim/Herd/SELARAS/composer.json#L17) terdaftar pada bagian `require` (produksi), bukan di `require-dev`.
- **Autoload Anomaly:**
  - Pada [`composer.json`](file:///Users/rasyidabdulhalim/Herd/SELARAS/composer.json#L60), terdapat konfigurasi `"classmap": ["app/Models"]`. Padahal namespace `App\` sudah dipetakan ke direktori `app/` melalui standar PSR-4 (`"App\\": "app/"`). Classmap eksplisit ini redundan dan memperlambat pembuatan peta autoload.

---

## 3. PROJECT STRUCTURE & CODEBASE COMPONENT MAP

Struktur file project terdistribusi sebagai berikut:

```
SELARAS Codebase Metric:
├── Livewire Components : 119 files (32.287 baris kode)
├── Eloquent Models     : 84 files
├── HTTP Controllers    : 21 files
├── Blade Views         : 279 files
├── Service Classes     : 45 files
├── Database Migrations : 79 files (terbagi dalam 6 direktori modular)
├── Policies            : 17 files
├── Middleware          : 20 files
├── Console Commands    : 10 files
└── Automated Tests     : 65 files
```

### Pola Organisasi Direktori
1. **`app/Livewire/`**:
   - `Lltt/`: Seluruh komponen operasional UPT PAL (Submission, Assignment, Operator, Crew, Armada, IPAL, Report, Settings).
   - `Public/`: Komponen interaksi publik warga (Booking, Berita, Tracking, FAQ, Subscription).
   - `System/`: Komponen administrasi pusat (Cloud Storage, IAM Center, Audit Trail, Backup, Security, Notification, Queue).
   - `Form/`: Komponen dynamic form engine publik.
   - `Data/`: Komponen penyedia tabel data (UserList, ImportExcel, dll).
2. **`app/Services/`**:
   - Berisi pemisahan logika bisnis untuk domain spesifik: `Sidebar/`, `CloudStorage/`, `Lltt/`, `DinamisForm/`, `System/`, `Iam/`, `Wilayah/`.
3. **`database/migrations/`**:
   - Dikelompokkan rapi ke dalam 6 tahapan: `01_core/`, `02_iam/`, `03_storage/`, `04_audit/`, `05_features/`, dan `06_lltt/`.

---

## 4. INVENTARIS FITUR & MODUL APLIKASI (APPLICATION FEATURE INVENTORY)

Berikut adalah pemetaan lengkap seluruh modul dan fitur fungsional yang ditemukan di dalam aplikasi Selaras:

| No | Nama Modul | Fungsi Bisnis | Route / Endpoint | Komponen Livewire / Controller | Model Terkait | Tabel Database | Otorisasi & Gate | Status |
|:--:|---|---|---|---|---|---|---|:--:|
| 1 | **Portal Publik & Beranda** | Landing page informasi layanan sanitasi UPT PAL Kota Pekanbaru | `GET /` (`public.home`) | [`Public\Home`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Public/Home.php) | `PublicHomeSection`, `PublicPageBanner` | `public_home_sections`, `public_page_banners` | Public / Guest | **Aktif** |
| 2 | **Katalog Layanan Publik** | Informasi detail jenis layanan sedot tinja & perpipaan | `GET /informasi-layanan` | [`Public\Service\ServiceIndex`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Public/Service/ServiceIndex.php) | `PublicService`, `LlttService` | `public_services`, `lltt_services` | Public / Guest | **Aktif** |
| 3 | **Artikel & Berita Sanitasi** | Publikasi edukasi dan berita sanitasi UPT PAL | `GET /superapp/berita` | [`Public\Berita\Index`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Public/Berita/Index.php) | `PublicArticle`, `PublicArticleCategory` | `public_articles`, `public_article_categories` | Public / Guest | **Aktif** |
| 4 | **Pusat Bantuan & FAQ** | Tanya jawab umum masyarakat perihal retribusi & layanan | `GET /superapp/faq` | [`Public\Faq`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Public/Faq.php) | `Faq` | `faqs` | Public / Guest | **Aktif** |
| 5 | **Booking Layanan Warga** | Formulir pemesanan layanan sanitasi online multi-kategori | `GET /superapp/booking` | [`Public\Booking\Index`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Public/Booking/Index.php) | `LlttSubmission`, `FormAnswer`, `User` | `lltt_submissions`, `form_answers` | `auth` | **Aktif (Monolitik)** |
| 6 | **Riwayat & Bukti Booking** | Pemantauan tiket permohonan, unduh invoice, SPK, dan manifest | `GET /superapp/booking/history` | [`Public\Booking\History`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Public/Booking/History.php), [`HistoryDetail`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Public/Booking/HistoryDetail.php) | `LlttSubmission`, `LlttInvoice`, `LlttManifest` | `lltt_submissions`, `lltt_invoices` | `auth`, IDOR Check | **Aktif** |
| 7 | **Pelacakan Live GPS Warga** | Live tracking posisi truk armada menuju alamat rumah warga | `GET /system/lltt/tracking/{id}` | [`Public\Booking\Tracking`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Public/Booking/Tracking.php) | `LlttArmadaLocation`, `LlttAssignment` | `lltt_armada_locations`, `lltt_assignments` | `auth` | **Aktif** |
| 8 | **Sistem Berlangganan (L2T2)** | Pengelolaan langganan penyedotan rutin 6 bulanan/tahunan | `GET /langganan` | [`Public\Subscription\CustomerSubscription`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Public/Subscription/CustomerSubscription.php) | `LlttSubscription`, `LlttSubscriptionHistory` | `lltt_subscriptions` | `auth` | **Aktif** |
| 9 | **Dasbor Admin UPT PAL** | Pemantauan metrik operasional harian, status armada & tiket | `GET /system/lltt/dashboard/admin-upt` | [`Lltt\Dashboard\AdminUptDashboard`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Lltt/Dashboard/AdminUptDashboard.php) | `LlttSubmission`, `LlttArmada` | `lltt_submissions`, `lltt_armadas` | `iam.permission`, Admin UPT | **Aktif** |
| 10 | **Peta GIS & Live Armada** | Pemantauan spasial armada truk real-time dan pipa JDL Zona 2 | `GET /system/lltt/dashboard/admin-upt/live-tracking` | [`Lltt\Dashboard\AdminTracking`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Lltt/Dashboard/AdminTracking.php) | `LlttArmadaLocation`, `LlttSubmission` | `lltt_armada_locations`, `lltt_submissions` | `iam.permission`, Admin/Kepala | **Aktif (Perlu Optimasi)** |
| 11 | **Dasbor Kepala UPT PAL** | Evaluasi KPI, persetujuan SPK pimpinan, dan penerimaan IPLT | `GET /system/lltt/dashboard/kepala-upt` | [`Lltt\Dashboard\KepalaUptDashboard`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Lltt/Dashboard/KepalaUptDashboard.php) | `LlttSubmission`, `LlttInvoice` | `lltt_submissions`, `lltt_invoices` | `iam.permission`, Kepala UPT | **Aktif** |
| 12 | **Manajemen Pengajuan LLTT** | Verifikasi berkas, penetapan jadwal, penolakan tiket pengajuan | `GET /system/lltt/pengajuan` | [`Lltt\Submission\SubmissionIndex`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Lltt/Submission/SubmissionIndex.php), [`SubmissionDetail`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Lltt/Submission/SubmissionDetail.php) | `LlttSubmission`, `LlttAssignment` | `lltt_submissions`, `lltt_assignments` | `iam.permission`, `lltt.submission.view` | **Aktif (Perlu Hardening)** |
| 13 | **Penugasan Armada (SPK)** | Alokasi unit truk, supir, dan petugas ke pengajuan warga | `GET /system/lltt/pengajuan/{id}/assign` | [`Lltt\Assignment\AssignmentForm`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Lltt/Assignment/AssignmentForm.php) | `LlttAssignment`, `LlttArmada`, `LlttCrew` | `lltt_assignments`, `lltt_armadas` | `iam.permission` | **Aktif** |
| 14 | **Operasional Mobile Petugas** | Lembar kerja mobile supir: rute, foto lapangan, volume riil | `GET /operator/tugas-hari-ini` | [`Lltt\Assignment\OperatorMobile`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Lltt/Assignment/OperatorMobile.php) | `LlttAssignment`, `LlttSubmission` | `lltt_assignments` | `restrict.user.dashboard`, Operator | **Aktif (Celah IDOR)** |
| 15 | **Penerimaan & Dumping IPAL** | Verifikasi volume limbah masuk fasilitas IPLT Bambu Kuning | `GET /system/lltt/ipal/reception` | [`Lltt\Ipal\OperatorIpalReception`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Lltt/Ipal/OperatorIpalReception.php) | `LlttIpalDumping`, `LlttManifest` | `lltt_ipal_dumpings`, `lltt_manifests` | `iam.permission`, Pemeriksa IPAL | **Aktif** |
| 16 | **Penerbitan Manifest & SPK** | Verifikasi pengolahan lumpur tinja dan pengesahan dokumen | `GET /system/lltt/pengajuan/{id}/manifest` | [`Lltt\Manifest\ManifestVerification`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Lltt/Manifest/ManifestVerification.php) | `LlttManifest`, `LlttSubmission` | `lltt_manifests` | `iam.permission`, Kepala UPT | **Aktif** |
| 17 | **Laporan Retribusi IPLT** | Rekapitulasi PAD retribusi daerah (Perda 1/2024) & ekspor PDF | `GET /system/lltt/laporan-retribusi-iplt` | [`Lltt\Report\RetribusiIpltReport`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Lltt/Report/RetribusiIpltReport.php) | `LlttInvoice`, `LlttSubmission` | `lltt_invoices` | `iam.permission` | **Aktif** |
| 18 | **Master Data Truk Armada** | Manajemen nomor polisi, kapasitas tangki (m³), status unit | `GET /system/lltt/operator` | [`Lltt\Operator\OperatorIndex`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Lltt/Operator/OperatorIndex.php) | `LlttArmada`, `User` | `lltt_armadas` | `iam.permission` | **Aktif** |
| 19 | **Master Petugas & Kru** | Manajemen tim lapangan (supir, operator sedot, pembantu) | `GET /system/lltt/petugas` | [`Lltt\Crew\CrewIndex`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Lltt/Crew/CrewIndex.php), [`CrewDetail`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Lltt/Crew/CrewDetail.php) | `LlttCrew`, `LlttCrewArmadaHistory` | `lltt_crews` | `iam.permission` | **Aktif** |
| 20 | **Pelanggan Lama (Arsip)** | Migrasi data pelanggan manual era pra-digital & klaim akun | `GET /system/lltt/pelanggan-lama` | [`Lltt\LegacyCustomer\LegacyCustomerIndex`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Lltt/LegacyCustomer/LegacyCustomerIndex.php) | `LlttLegacyCustomer`, `LlttLegacyCustomerClaim` | `lltt_legacy_customers` | `iam.permission` | **Aktif** |
| 21 | **Pengaturan TTD & QRIS** | Pejabat penandatangan, NIP, barcode QRIS BLUD UPT PAL | `GET /system/lltt/pengaturan-kepala-upt` | [`Lltt\Settings\KepalaUptSettings`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Lltt/Settings/KepalaUptSettings.php) | `LlttOfficialSetting` | `lltt_official_settings` | `iam.permission`, Kepala UPT | **Aktif** |
| 22 | **Template WhatsApp** | Format template pesan WhatsApp notifikasi warga & kru | `GET /system/whatsapp-templates` | [`System\WhatsApp\WaTemplateIndex`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/System/WhatsApp/WaTemplateIndex.php) | `WaNotificationTemplate`, `WaNotificationSetting` | `wa_notification_templates` | `iam.permission` | **Aktif** |
| 23 | **Dynamic Form Schema Builder** | Perancang skema field formulir, seksi, validasi, dan SOP | `GET /system/dinamis-form/layanan` | [`System\DinamisForm\Service\ServiceIndex`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/System/DinamisForm/Service/ServiceIndex.php), [`ServiceSchemaBuilder`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/System/DinamisForm/Service/ServiceSchemaBuilder.php) | `LlttService`, `Form`, `FormField` | `lltt_services`, `forms`, `form_fields` | `iam.permission` | **Aktif** |
| 24 | **Manajemen Pengguna (User)** | Daftar seluruh pengguna, filter bertingkat, penugasan role | `GET /data/user/{role}/list` | [`Data\TableUserList`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Data/TableUserList.php) | `User`, `Role` | `users`, `roles`, `model_has_roles` | `user.view`, Scoped by Role | **Aktif (Kueri Berat)** |
| 25 | **Identity Access Mgmt (IAM)** | Manajemen RBAC komprehensif, permissions, user overrides | `GET /system/iam/*` | [`System\Iam\IamAccessManager`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/System/Iam/IamAccessManager.php), `IamRoleList`, dll | `Role`, `Permission`, `IamUserOverride` | `iam_*`, `roles`, `permissions` | `iam.permission`, SUPER-ADMIN | **Aktif** |
| 26 | **System Management Center** | Dashboard monitoring queue, scheduler, storage, backup | `GET /system/overview` | [`System\SystemManagementCenter`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/System/SystemManagementCenter.php), `QueueMonitor`, `BackupCenter` | `Backup`, `Job`, `ScheduledTaskLog` | `backups`, `jobs`, `failed_jobs` | `menu.system_center` | **Aktif** |
| 27 | **Cloud Storage Center** | Integrasi multi-provider cloud (Google Drive, S3, WebDAV) | `GET /system/cloud-storage/*` | [`System\CloudStorage\Providers\ProviderIndex`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/System/CloudStorage/Providers/ProviderIndex.php) | `CloudStorageProvider`, `CloudStorageAccount` | `cloud_storage_*` | `menu.cloud_storage_center` | **Aktif** |
| 28 | **CMS Portal Web** | Pengelolaan banner hero, profil UPT, mitra sanitasi | `GET /system/public/*` | [`System\Public\HeroManager`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/System/Public/HeroManager.php), `AboutManager`, `PartnersManager` | `PublicHomeSection`, `PublicPartner` | `public_*` | Admin UPT, Kepala UPT | **Aktif** |
| 29 | **Legacy Lltt Service Module** | Komponen lama formulir layanan yang ditinggalkan | *Tidak ada route aktif* | [`App\Livewire\Lltt\Service\*`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Lltt/Service) | `LlttService` | `lltt_services` | - | **Dead Code / Duplikat** |
| 30 | **TableNotifications Component** | Komponen tabel notifikasi kosong tanpa implementasi | *Tidak ada route* | [`App\Livewire\Data\TableNotifications`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Data/TableNotifications.php) | `Notification` | `notifications` | - | **Dead Code** |

---

## 5. TEMUAN AUDIT TEKNIS LENGKAP (CONSOLIDATED TECHNICAL FINDINGS)

Setiap temuan telah diverifikasi secara presisi berdasarkan pembacaan source code aktual:

```
Tingkat Keparahan Temuan:
├── P0 - Critical : 3 Temuan (Keamanan Otorisasi Livewire, Celah IDOR Operator, Kerusakan Isolasi Database Tes)
├── P1 - High     : 5 Temuan (Missing Foreign Key Indexes, Monolithic 2K Models di AdminTracking, Multiplikasi Query TableUserList, Komponen God Booking/Index, Redundansi Cache Flush)
├── P2 - Medium   : 5 Temuan (Duplikasi Komponen Service, Dead Code Artefak ⚡ & .bak, Bloat Aset CSS 1.6MB, Inkonsistensi 3 Sistem Desain, N+1 pada Accessor Model)
└── P3 - Low      : 2 Temuan (Duplikasi Relasi Model, Anomali Classmap Composer)
```

### Tabel Matriks Temuan Berdasarkan Bukti Nyata:

| ID | Kategori | Lokasi File & Kode | Masalah Teknis | Dampak | Prioritas | Kompleksitas Perbaikan |
|---|---|---|---|---|:---:|:---:|
| **SEC-01** | **Security / Authorization** | [`app/Livewire/Lltt/Submission/SubmissionDetail.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Lltt/Submission/SubmissionDetail.php#L520-L760) (Metode: `confirmByKepalaUpt`, `saveInvoice`, `markInvoiceAsPaid`, `approveIpalByHead`) | **Missing per-action authorization checks.** Komponen hanya mengecek `Gate::authorize('lltt.submission.view')` saat `mount()`. Metode mutasi kritis tidak memvalidasi role atau permission pengguna. | Siapa pun yang memiliki hak akses melihat pengajuan dapat mengeksekusi aksi tanda tangan digital Kepala UPT atau melunaskan invoice melalui payload POST Livewire langsung. | **P0 - Critical** | Low (Tambahkan otorisasi eksplisit di tiap metode) |
| **SEC-02** | **Security / IDOR** | [`app/Livewire/Lltt/Assignment/OperatorMobile.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Lltt/Assignment/OperatorMobile.php#L228-L249) (Metode: `selectTask($assignmentId)`) | **Insecure Direct Object Reference (IDOR).** Komponen mengambil assignment menggunakan `LlttAssignment::find($assignmentId)` tanpa memvalidasi apakah penugasan tersebut benar milik operator yang sedang login. | Operator dapat memanipulasi, membatalkan, atau mengubah status pengajuan milik armada lain di seluruh kota dengan mengirimkan ID penugasan target. | **P0 - Critical** | Low (Validasi kepemilikan armada/operator di kueri) |
| **TST-01** | **Testing & Reliability** | [`phpunit.xml`](file:///Users/rasyidabdulhalim/Herd/SELARAS/phpunit.xml#L25-L26) & [`tests/TestCase.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/tests/TestCase.php) | **Missing database test isolation.** Konfigurasi DB in-memory SQLite dinonaktifkan dan `TestCase` tidak menggunakan `DatabaseTransactions`. Tes berjalan di database PostgreSQL aktif (`db_selaras`). | **20 tes gagal** saat dijalankan bersamaan (`RoleAlreadyExists`, polusi state, data sampah tersisa di database operasional). | **P0 - Critical** | Medium (Aktifkan dedicated testing database / in-memory SQLite & DatabaseTransactions) |
| **DB-01** | **Database Performance** | Migrasi tabel [`lltt_assignments`](file:///Users/rasyidabdulhalim/Herd/SELARAS/database/migrations/06_lltt/2026_08_31_135747_03_create_lltt_assignments_table.php), [`lltt_invoices`](file:///Users/rasyidabdulhalim/Herd/SELARAS/database/migrations/06_lltt/2026_08_31_135747_04_create_lltt_invoices_table.php), [`lltt_status_histories`](file:///Users/rasyidabdulhalim/Herd/SELARAS/database/migrations/06_lltt/2026_08_31_135747_02_create_lltt_status_histories_table.php), [`lltt_manifests`](file:///Users/rasyidabdulhalim/Herd/SELARAS/database/migrations/06_lltt/2026_08_31_135747_05_create_lltt_manifests_table.php) | **Missing Foreign Key Indexes.** PostgreSQL tidak membuat indeks otomatis pada kolom foreign key `submission_id`. Tidak ada indeks pada `submission_id` di ke-4 tabel relasi ini. | Setiap kueri relasi (`$submission->assignment`, `$submission->invoice`, `$submission->histories`) memicu full table scan pada tabel anak. Performa menurun drastis seiring bertambahnya data. | **P1 - High** | Low (Buat migrasi penambahan indeks `submission_id`) |
| **DB-02** | **Database Optimization** | [`database/migrations/06_lltt/2026_08_31_135747_01_create_lltt_submissions_table.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/database/migrations/06_lltt/2026_08_31_135747_01_create_lltt_submissions_table.php#L16-L29) | **Duplicate Redundant Index.** Kolom `ticket_number` diberi deklarasi `$table->string('ticket_number')->unique()` DAN `$table->index('ticket_number')`. | PostgreSQL membuat 2 indeks B-Tree yang identik (`ticket_number_unique` dan `ticket_number_index`), membuang ruang disk dan memperlambat operasi INSERT/UPDATE. | **P1 - High** | Low (Hapus indeks redundan) |
| **PRF-01** | **Performance & Memory** | [`app/Livewire/Lltt/Dashboard/AdminTracking.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Lltt/Dashboard/AdminTracking.php#L257-L340) | **Massive In-Memory Hydration.** Komponen memuat hingga 2.000 model `LlttSubmission` lengkap dengan 4 relasi (`customer`, `service`, `assignment.armada`, `media`), lalu mengeksekusi accessor berat di dalam loop PHP. | Konsumsi memori PHP melonjak hingga puluhan megabyte per request, memicu latency tinggi saat render peta GIS dan membebani server saat banyak operator online. | **P1 - High** | Medium (Gunakan query projection langsung: `select('id', 'lat', 'lng', 'status_key', ...)` tanpa memuat model penuh) |
| **PRF-02** | **Query Multiplying** | [`app/Livewire/Data/TableUserList.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Data/TableUserList.php#L279-L328) | **Multiplied Count Queries per Render.** Metode `render()` dan `search()` mengeksekusi 7–8 kueri `count()` terpisah untuk menghitung total, 2FA, verified, trashed, dan total filter. | Eksekusi kueri membengkak tanpa alasan. Terlebih saat pengguna mencentang checkbox, trait `WithCustomPagination` memicu kueri pagination ulang. | **P1 - High** | Low (Gabungkan statistik ke dalam 1 conditional aggregation query) |
| **PRF-03** | **Backend Performance** | [`app/Livewire/Public/Booking/History.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Public/Booking/History.php) & [`HistoryDetail.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Public/Booking/HistoryDetail.php#L60) | **Synchronous Expiration Processing in Web Request.** Metode `mount()` memanggil `LlttAutoApprovalService::autoApproveExpiredSubmissions()` secara sinkron pada siklus request HTTP pengguna. | Padahal perintah tersebut sudah dijadwalkan secara otomatis setiap jam via cron di [`routes/console.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/routes/console.php#L23). Pemanggilan di web request memperlambat load page warga. | **P1 - High** | Low (Hapus pemanggilan sinkron di `mount()`) |
| **PRF-04** | **System Stability** | [`app/Livewire/Lltt/Dashboard/AdminTracking.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Lltt/Dashboard/AdminTracking.php#L89) | **Indiscriminate Global Cache Flush.** Saat admin mengimpor berkas GeoJSON pipa, sistem memanggil `Cache::flush()`. | Mengosongkan SELURUH database Redis cache aplikasi untuk semua user, termasuk session token, IAM permission cache, dan statistik sistem. | **P1 - High** | Low (Ganti dengan targeted cache invalidation: `Cache::tags(['gis'])->flush()` atau `forget()`) |
| **ARC-01** | **Architecture / God Class** | [`app/Livewire/Public/Booking/Index.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Public/Booking/Index.php) | **Massive Monolithic Component.** Komponen memiliki 2.645 baris PHP (69 metode publik) dan 2.813 baris Blade view (total 5.458 baris). Menggabungkan 6 tanggung jawab domain berbeda. | Sulit dipelihara (*unmaintainable*), payload dehidrasi/hidrasi Livewire sangat besar, risiko regresi tinggi saat modifikasi form. | **P1 - High** | High (Dekomposisi modular menjadi Sub-Komponen Livewire 4) |
| **ARC-02** | **Code Duplication & Dead Code** | [`app/Livewire/Lltt/Service/`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/Lltt/Service) vs [`app/Livewire/System/DinamisForm/Service/`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/System/DinamisForm/Service/) | **Duplicate Abandoned Module.** Direktori `app/Livewire/Lltt/Service` (3 file: `ServiceForm`, `ServiceIndex`, `ServiceSchemaBuilder`) beserta view Blade-nya tidak lagi memiliki route dan tidak direferensikan di mana pun. | Membingungkan pengembang baru, potensi salah modifikasi pada berkas yang sudah mati, memperbesar ukuran codebase. | **P2 - Medium** | Low (Hapus berkas dead code setelah backup terverifikasi) |
| **CLN-01** | **Clean Code / Artifacts** | [`resources/views/components/`](file:///Users/rasyidabdulhalim/Herd/SELARAS/resources/views/components/) & [`app/Livewire/`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Livewire/) | **Dangling Artefacts & Backup Files.** Terdapat 8 berkas komponen kosong berawalan simbol petir (`⚡*.blade.php`) dan berkas `.bak` di direktori produksi. | Mengotori struktur view komponen, memicu kebingungan autodiscovery Livewire, melanggar prinsip kebersihan kode. | **P2 - Medium** | Low (Hapus seluruh berkas artefak dan `.bak`) |
| **UI-01** | **Frontend Performance / Bloat** | [`public/build/assets/vendor-803156cb.css`](file:///Users/rasyidabdulhalim/Herd/SELARAS/public/build/assets/) & [`resources/css/vendor.css`](file:///Users/rasyidabdulhalim/Herd/SELARAS/resources/css/vendor.css) | **Monolithic 1.6MB CSS & Multiple Icon Fonts.** Mengimpor 6 pustaka font icon (FontAwesome, Themify, Bootstrap, RemixIcon, Google, Nioicon) dan 3 rich-text editor secara bersamaan. | Ukuran aset CSS 1.6 MB membebani bandwidth pengguna seluler, memperburuk First Contentful Paint (FCP) dan LCP secara drastis. | **P2 - Medium** | Medium (Purge ikon yang tidak terpakai, pisahkan CSS editor menjadi on-demand chunks) |
| **UI-02** | **UI/UX Consistency** | Layouts: `base.blade.php` (DashLite), `base-user.blade.php` (Vuexy), `public.blade.php` (Bootstrap Front) | **Fragmented Design Systems.** Tiga sistem desain antarmuka berbeda berjalan bersamaan tanpa satu standar komponen bersama (*shared component library*). | Tampilan tidak konsisten bagi pengguna, menyulitkan standarisasi form, modal, dan tabel, memperbesar beban pemeliharaan CSS. | **P2 - Medium** | High (Standardisasi shared design tokens dan komponen bersama) |
| **CLN-02** | **Clean Code / Model Relations** | [`app/Models/LlttSubmission.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Models/LlttSubmission.php#L127-L135) | **Duplicate Relationship Definitions.** Metode `histories()` dan `statusLogs()` mendefinisikan relasi yang persis sama ke tabel `LlttStatusHistory`. | Duplikasi relasi membingungkan kueri eager loading (sebagian modul memuat `histories`, modul lain memuat `statusLogs`). | **P3 - Low** | Low (Deprecate salah satu dan unifikasi ke `histories()`) |
| **ARC-03** | **Autoload Configuration** | [`composer.json`](file:///Users/rasyidabdulhalim/Herd/SELARAS/composer.json#L60-L62) | **Redundant Classmap Autoload.** Menetapkan `"classmap": ["app/Models"]` padahal namespace `App\` sudah dipetakan dengan PSR-4. | Konfigurasi redundan yang menambah beban pemindaian autoloader composer. | **P3 - Low** | Low (Hapus `"classmap"` dari `composer.json`) |

---

## 6. KESIMPULAN AUDIT & FOKUS ROADMAP

Hasil audit menunjukkan bahwa aplikasi **SELARAS** memiliki fondasi bisnis yang sangat solid untuk digitalisasi layanan sanitasi perkotaan. Masalah yang dihadapi bukan cacat konseptual, melainkan **utang teknis yang timbul dari akumulasi pengembangan fitur modular yang cepat**.

Perbaikan yang direkomendasikan pada dokumen-dokumen pendukung:
1. **Fase 1 (P0):** Penutupan celah keamanan otorisasi Livewire Action dan perbaikan isolasi database testing.
2. **Fase 2 (P1):** Penambahan indeks foreign key database, optimasi query agregasi, dan pengamanan memory footprint pada peta pelacakan GIS.
3. **Fase 3 (P1/P2):** Dekomposisi komponen raksasa (`Booking\Index`, `SubmissionDetail`) dan implementasi Reusable Dynamic Component Library (Data Table, Form Fields, Modals).
4. **Fase 4 (P2):** Pembersihan dead code, optimasi bundel aset CSS frontend, dan unifikasi design system.
5. **Fase 5 (Roadmap Fitur):** Otomasi rekonsiliasi payment gateway / QRIS, mode PWA offline untuk operator truk di lapangan, dan analitik spasial IPLT.

Dokumen teknis lanjutan merinci analisis performa, katalog komponen, peta jalan refactoring, dan jadwal implementasi secara terstruktur.

