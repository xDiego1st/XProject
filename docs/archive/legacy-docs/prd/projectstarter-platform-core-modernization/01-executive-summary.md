# 01 — Executive Summary

**Dokumen:** Product Requirements Document (PRD) — ProjectStarter Platform Core Modernization & SIDAK Feature Extraction  
**Versi:** `1.0.0`  
**Status:** Baseline Architecture & Implementation Blueprint (Analysis & PRD Phase Only)  
**Tanggal Audit:** 4 Desember 2026  

---

## 1. Visi Produk & Tujuan Strategis

**ProjectStarter v2.0** dirancang untuk bertransformasi dari sekadar *application boilerplate* menjadi **Reusable Enterprise Application Platform Foundation** berbasis **Laravel 13, PHP 8.3–8.5, dan Livewire 4**.

Tujuan utama modernisasi ini adalah menghilangkan duplikasi pembangunan infrastruktur dasar setiap kali organisasi memulai proyek baru—baik untuk sistem informasi pemerintahan, aplikasi pendataan/survei, aplikasi administrasi internal, portal layanan terkelola, sistem integrasi data, maupun *enterprise dashboard*. Setiap aplikasi turunan harus dapat:

1. **Berdiri di atas fondasi infrastruktur yang matang** (*Authentication, Single-Engine IAM, Unified Audit Trail, System Center, Security Center, Cloud Storage Center, Multi-Channel Notification, Dynamic Form & Configurable Workflow, Generic Import/Export*).
2. **Mengaktifkan atau menonaktifkan modul secara deklaratif** melalui konfigurasi platform dan *Feature Flags* tanpa harus membongkar kode inti (*Platform Core*).
3. **Membangun tampilan publik (*Public Website / Landing Page*), identitas visual (*branding*), dan logika bisnis sendiri** tanpa mewarisi beban *template* pemasaran bawaan ataupun residu domain aplikasi terdahulu.

---

## 2. Latar Belakang & Temuan Kunci Hasil Reverse Engineering

Audit kode sumber secara *read-only* terhadap repositori `ProjectStarter` (beserta workspace aktif `XProject`) dan aplikasi produksi `SIDAK` mengungkap fakta historis dan teknis yang krusial:

### 2.1. Evolusi Historis Aktual di Kode Sumber (`Current State`)

```mermaid
flowchart LR
    LEG["Aplikasi Pendahulu<br/>(SELARAS / UPT PAL / PATEN / SIMBG)"] -->|Ekstraksi awal belum bersih| PS1["ProjectStarter v1.0<br/>(56 Migrasi, 68 Model)"]
    PS1 -->|Clone & ekspansi masif produksi| SDK["SIDAK Production<br/>(137+ Migrasi, GIS, Population Hub, OPD)"]
    PS1 -->|Baseline kode + Pembersihan Total| PS2["Target: ProjectStarter v2.0<br/>Reusable Platform Core"]
    SDK -.->|Ekstraksi pola & kapabilitas generik<br/>READ-ONLY / TANPA SINKRONISASI BALIK| PS2
```

Berdasarkan inspeksi aktual pada berkas kode sumber (bukan sekadar dokumentasi lama), ditemukan empat kondisi utama:

1. **`ProjectStarter` saat ini sudah memiliki kerangka awal modul sistem v1, namun belum matang dan masih tercemar residu domain lama**:
   - Sudah terdapat fondasi awal untuk *IAM Center*, *System Center*, *Cloud Storage*, *Security Center*, *Dynamic Form*, *WhatsApp Templates*, *Letter Numbering*, dan *Digital Signature*.
   - **Namun**, kode sumber `ProjectStarter` masih menyimpan residu domain **SELARAS / UPT PAL / LLTT / PDAM / SIMBG / Kota Pekanbaru** (contoh: `PdamGeojsonController`, `armada-tracker.js`, `LegacyCustomerImport`, `PetugasImport`, migrasi `lltt_*`, rumus tangki septik di `dinamis-field.blade.php`, serta `OAuthSSOPKUController`).
   - Selain itu, `ProjectStarter` membawa **Public Website & Public CMS bawaan** (`layouts/public.blade.php`, `custom-style-public.css`, `public/front-assets/*`, 6 model CMS publik) yang mengikat aplikasi turunan pada struktur portal tertentu.
2. **`SIDAK` telah mematangkan banyak komponen infrastruktur generik secara signifikan di lingkungan produksi**:
   - `SIDAK` mengembangkan **Scheduler Task V.1.0** (`TrackedJob`, `GlobalSchedulerTaskDock`, rekonsiliasi pekerja macet, antrean dinamis), **Modular Admin UI & Progressive App-Shell Shimmer** (`WithProgressiveDeferredLoad`, *Cross-Page Selection Gmail Exclusion Model* `O(perPage)`), **DBA-Grade Database Monitor** (telemetri *snapshot*, *slow query collector*, *sandbox* `EXPLAIN`), **Generic Spreadsheet Import Engine** + `StreamingXlsxWriter`, **Notification Orchestrator & Campaign Engine**, **OTP Password Reset**, **Smart Navigation Confirmation**, **User Activity Log**, serta tabel transisi *Workflow* formulir dinamis.
   - Namun, di dalam `SIDAK`, sebagian kapabilitas generik tersebut **terikat langsung (*tightly coupled*) dengan logika bisnis Kota Pekanbaru** (seperti injeksi `OpdScopeResolverService` di `WithJobProgress`, `IntelligentRegionResolver` Pekanbaru di `GenericImportEngine`, `SurveyLifecycleService` Kelurahan/Kecamatan yang memotong kompas `WorkflowService`, serta pembengkakan `FormAnswer` menjadi *God Model* 839 baris).
3. **Ditemukan cacat arsitektur & celah keamanan kritis (`P0`/`P1`) pada kode aktual yang wajib diperbaiki dalam desain target**:
   - Eksekusi perintah Artisan arbitrer tanpa *allowlist* pada `SchedulerMonitor::executeRun()`, pengunggahan logo Base64 tanpa validasi ekstensi/MIME pada `WebSettings`, *Stored XSS* via SVG pada `SignatureSetting` dan `SystemSettingModal`, *IDOR* pemutusan sesi pada `DeviceList`, serta kebocoran berkas ekspor pengguna di disk `'public'`.
   - Akun nonaktif (`status_account = 0`) masih dapat login melalui antarmuka web.
   - **Split-Brain IAM**: `AuthorizationService` dan `EffectivePermissionService` berjalan terpisah dengan dua tabel *override* berbeda; 18 kebijakan keamanan di `IamSecuritySetting` hanya tersimpan di basis data tanpa penegakan *runtime* (*placebo*).
   - **Fragmentasi 7–9 tabel audit/aktivitas** dengan fitur `TRUNCATE` dari UI yang merusak integritas *audit trail*, serta fitur *Backup Restore* yang masih berupa *stub* simulasi dan mengunggah berkas *dummy* 17 byte ketika path meleset.
4. **Jebakan ketergantungan aset bersama (*Shared Asset Traps*) pada rencana penghapusan Public Website**:
   - Folder `public/front-assets/` yang terlihat seperti aset *template* publik ternyata menyimpan **3 berkas kritis Admin & Dynamic Form** (`maplibre-gl.css`, `maplibre-gl.js`, `map-picker-v2.js`), komponen `<x-custom.forms.public-select2>` dipanggil oleh `dinamis-field.blade.php`, dan `LoginResponse` / `LogoutResponse` / `RestrictDashboardForUserRole` / `auth/login.blade.php` memanggil rute `public.home` serta `public.faq.index`. Penghapusan buta akan merusak halaman Login dan Admin.

---

## 3. Ringkasan Klasifikasi Fitur & Ruang Lingkup Platform

Dari hasil inventarisasi menyeluruh terhadap **42 fitur/sub-sistem** di `ProjectStarter` dan `SIDAK`, seluruh fitur diklasifikasikan secara tegas ke dalam tiga kategori:

| Kategori Klasifikasi | Jumlah Fitur | Keputusan Arsitektur untuk `ProjectStarter v2.0` |
|---|:---:|---|
| **A. Generic Platform Core** | **17** | Dipertahankan/diadopsi ke `app/Platform/*`, dibersihkan dari coupling domain, dan diperkeras keamanannya (aktif secara *default* pada instalasi baru). |
| **B. Configurable Platform Features** | **11** | Diadopsi sebagai modul ekstensi yang dapat dikonfigurasi/dinonaktifkan per aplikasi (`app/Extensions/*` / `config/platform.php`), bebas logika bisnis SIDAK. |
| **C. SIDAK & Legacy Business-Specific** | **14** | **Ditolak / Dihapus dari Core** (mencakup *Public Website/CMS* bawaan, residu SELARAS/LLTT/PDAM, SSO Pekanbaru, *Population Hub*, *Survey Kependudukan*, GIS Blok Bangunan, Integrasi OPD, PBB-P2, AK-1, *Executive Intelligence* Wali Kota, dan APK Surveyor). |
| **Total Fitur Teraudit** | **42** | **28 fitur platform (17 Core + 11 Configurable)** masuk arsitektur target; **14 fitur spesifik/legacy** dikeluarkan. |

---

## 4. Keputusan Arsitektur Utama (`Target State`)

1. **Pola Arsitektur — Domain-Separated Modular Monolith**:
   Mempertahankan kesederhanaan operasional satu repositori Laravel 13 tanpa memecah modul menjadi puluhan *Composer packages* prematur, namun menegakkan batas modul (*module boundaries*) yang ketat antara `Platform Core`, `Configurable Extensions`, dan `Application Business Modules` melalui *Service Contracts*, *Domain Events*, dan *Module Manifests*.
2. **Pemisahan Lapisan Presentasi (*Zero Built-in Public Template*)**:
   Menghapus seluruh *landing page*, *marketing layout*, dan *Public CMS* bawaan. Lapisan presentasi `ProjectStarter` hanya menyediakan **Authentication Layout** yang netral/independen dan **Admin Platform** (DashLite + komponen modular Dual-Theme). Rute `/` secara *default* dapat dikonfigurasi (mengarah ke `/login` atau halaman *placeholder* netral siap ganti oleh aplikasi turunan).
3. **Konsolidasi IAM Tunggal & Skala Hierarki Netral (`0–100`)**:
   Menyatukan mesin otorisasi ke satu pipeline evaluasi (`SuperAdmin Bypass` → `Explicit User Deny` → `Explicit User Allow` → `Role Permissions` → `Menu/Route Gate` → `Feature Flag` → `Data Scope`) dengan role awal netral (`SUPER-ADMIN = 100`, `ADMIN = 80`, `MANAGER = 50`, `USER = 10`) tanpa role spesifik instansi/wilayah.
4. **Konsolidasi 9 Tabel Audit Menjadi 1 Ledger Terpartisi (`system_audit_logs`)**:
   Menggantikan tabel audit yang terpecah menjadi satu *append-only ledger* terpartisi bulanan dengan `correlation_id`, redaksi PII otomatis (`AuditPiiRedactor`), rantai integritas HMAC per partisi, tanpa fitur `TRUNCATE` di antarmuka pengguna.
5. **Dynamic Form v2 dengan *Immutable Schema Versioning* & *Generic Workflow Engine***:
   Setiap publikasi skema formulir menghasilkan snapshot versi (`form_versions`) sehingga perubahan *field* tidak merusak *submission* historis, dipadukan dengan mesin status & persetujuan generik berbasis konfigurasi.
6. **Kompatibilitas Multi-Database dengan Optimasi PostgreSQL**:
   Mendukung **PostgreSQL** sebagai basis data utama produksi sekaligus menjaga kompatibilitas migrasi dan kueri standar terhadap **MySQL/MariaDB** dan **SQLite** agar pengujian otomatis (*Fresh Installation Test*) berjalan mandiri tanpa ketergantungan lingkungan eksternal.

---

## 5. Kepatuhan Aturan Keselamatan Produksi (`SIDAK` Zero-Touch Guarantee)

Seluruh proses audit dan penyusunan PRD ini mematuhi aturan keselamatan mutlak:

- **SIDAK (`/Users/rasyidabdulhalim/Herd/SIDAK`) tidak disentuh sama sekali**: 0 perubahan kode, 0 perubahan konfigurasi, 0 eksekusi migrasi/seeder/Artisan, 0 akses ke server maupun database produksi, dan 0 penyalinan kredensial/rahasia/PII warga.
- **Kode sumber `ProjectStarter` & `XProject` tidak diubah**: Pekerjaan ini murni berada pada fase **Analysis, Architecture Design & PRD Documentation** di dalam `/Users/rasyidabdulhalim/Herd/XProject/docs/prd/projectstarter-platform-core-modernization/`.
- **Kemandirian penuh**: Rencana migrasi pada Dokumen `12-migration-strategy.md` hanya mengadopsi pola arsitektur dan kapabilitas generik satu arah ke `ProjectStarter`, tanpa kewajiban perubahan balik ataupun sinkronisasi otomatis ke `SIDAK`.
