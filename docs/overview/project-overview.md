# Project Overview — xProject (`ProjectStarter v2.1`)

> [!NOTE]
> **Status Terkini (Pasca Stage 1–5 & Campaign M0–M11):** Seluruh temuan transisi pada baseline awal di bawah (14 model orphan, paket unused, `workflow` engine, `IamAccessRequest*` retired, `FormBuilderEditor` & SOP `ServiceStatusManager`, Strict CSP, `SystemBootstrapSeeder`/`DemoSeeder`, dan Vite `3.64 MB` / `3,818,523` bytes) telah tuntas. Bagian di bawah menjaga catatan forensik evolusi & `DEC-01..16` terhadap kondisi terkini.

## 1. Tujuan & Ruang Lingkup
Dokumen ini menjelaskan identitas aktual **xProject**, sejarah evolusinya berdasarkan bukti repositori dan dokumen desain yang diaudit, 16 Keputusan Arsitektur Terkunci (*Locked Architecture Decisions*, `DEC-01` s.d. `DEC-16`), serta batas ruang lingkup platform saat ini.

---

## 2. Apa Sebenarnya xProject?

**xProject** (secara internal juga dinamai **ProjectStarter v2.1** di `config/platform.php`, `README.md`, dan `scripts/create-project.sh`) adalah **fondasi platform aplikasi enterprise berbasis Laravel 13 dan Livewire 4** yang dirancang sebagai *starter platform* modular dan netral-merek (*brand-neutral*) untuk membangun aplikasi operasional, back-office, dan sistem manajemen instansi/korporasi tanpa membangun ulang fondasi autentikasi, IAM, audit trail, keamanan, antrean massal, manajemen penyimpanan, maupun formulir dinamis dari nol.

### Ringkasan Kondisi Terverifikasi (`627` PHP `app/`, `30` migrasi, `129` file test)
1. **Fondasi Inti Platform (`app/Platform/`) sangat matang:** Unified IAM (`0–100` role scale, feature flags, simulator, sudo mode), Append-Only Audit Ledger (HMAC-SHA-256 + auto-partisi bulanan PG + PII redactor), Field Encryption (AES-256-GCM + blind index), Scheduler Task V.1.0 (`TrackedJob` + `JobProgress`), Multi-Driver DB Monitor (PG/MySQL/SQLite + AST EXPLAIN sandbox), Cloud Storage Multi-Provider (Local/S3/GDrive), Media Vault privat, Notification Orchestrator 4 kanal, Command Palette (`Ctrl+K`), Observability (`/metrics`, `platform:doctor`), serta CLI provisioning (`platform:init` dan `scripts/create-project.sh` untuk 16 ekstensi).
2. **Konsolidasi Arsitektur & Keamanan Selesai:** `FormBuilderEditor` reusable (`FormBuilder` + `ServiceSchemaBuilder`), integrasi SOP `ServiceStatusManager` + `WorkflowEngineService` (standalone `WorkflowStudio` & legacy `IamAccessRequest*` dihapus), `SystemBootstrapSeeder` vs `DemoSeeder`, `livewire.csp_safe = true` dengan Strict CSP & 7-Gate UI/UX PASS (`616 passed, 6 skipped, 0 failed`).

---

## 3. Evolusi Historis xProject (Rekonstruksi Forensik)

Penelusuran bukti migrasi (`database/migrations/2026_12_04_000001_reconcile_legacy_staging_tables.php`, `2026_12_04_000002_drop_legacy_audit_tables.php`), aset frontend, dan 389 dokumentasi lama menunjukkan empat generasi evolusi:

```mermaid
flowchart LR
    G1["Gen 1: SURVEYOR / AMANBG - Laravel 10-12, FPDF, KRK/PBG"]
    G2["Gen 2: SIDAK & SELARAS - GIS/Mapku, LLTT, OPD, Public Portal"]
    G3["Gen 3: PATEN Modernization Blueprint - Unified Audit, IAM v2, DEC-01..DEC-16"]
    G4["Gen 4: xProject / ProjectStarter v2.0 - Laravel 13, Livewire 4, 4-Layer Platform"]

    G1 --> G2 --> G3 --> G4
```

- **Jejak yang berhasil dibersihkan:** portal publik (`faqs`, `public_*`), modul LLTT (`lltt_*`), fitur AI internal (`DEC-13`), SSO spesifik instansi (`DEC-12`), tabel audit terpisah (`audit_logs`, `advanced_audit_logs`, `iam_audit_logs`, `security_events`, `iam_login_history`).
- **Jejak yang masih tersisa (utang teknis teraudit):** paket Composer warisan (`xdiego1st/laravel-mapku`, `codedge/laravel-fpdf`, `shetabit/visitor`), beberapa file dead-code (`ModalFilePreview`, `ModalSendMessageWA`, `WithFPDF`, `Api\DashboardController`), kolom lama di `Api\UserController`/`UserResource`/`FormSeeder` (`data-warga-pku`), domain `*.pekanbaru.go.id` di `fix-perms-laravel.sh`, serta 11 screenshot lama SELARAS di `docs/assets/screenshots/`.

---

## 4. Ringkasan 16 Keputusan Arsitektur Terkunci (`DEC-01` s.d. `DEC-16`)

Keputusan arsitektur berikut berasal dari blueprint modernisasi (`docs/archive/legacy-docs/prd/projectstarter-platform-core-modernization/`) dan telah diverifikasi langsung terhadap implementasi aktual xProject:

| ID | Keputusan Arsitektur | Status Implementasi Aktual | Bukti Kode Utama |
| :--- | :--- | :--- | :--- |
| **DEC-01** | Identitas mandiri xProject & migrasi baseline terkompresi (`0001_01_01`..`05`) | **Implemented** | `database/migrations/0001_01_01..05_*.php` |
| **DEC-02** | `GET /` redirect ke `/login` (guest) atau `/dashboard` (auth); 1 Adaptive Dashboard Shell untuk semua role | **Implemented** | `routes/web.php:75`, `app/Livewire/Page/Login/Dashboard.php` |
| **DEC-03** | UI Auth seragam *Centered Card Minimalist Dual-Theme* (`auth.css`, `auth-ui.js`); hapus FAQ | **Implemented** (catatan: `vendor.css` 1.7 MB masih ikut dimuat di `layouts/guest.blade.php`) | `resources/css/auth.css`, `resources/js/modules/auth/auth-ui.js` |
| **DEC-04** | PostgreSQL sebagai DB produksi primer (partisi audit, GIN), tetap kompatibel MySQL 8+ & SQLite | **Partially Implemented** (PG-only DDL di beberapa else-branch migrasi & belum ada scheduler partisi bulanan) | `app/Platform/System/Database/*InspectorDriver.php`, `phpunit.xml` |
| **DEC-05** | Kontrol Ekstensi 2-Lapis (`config/platform.php` Tier 1 + `iam_feature_flags` Tier 2) | **Partially Implemented** (bug boot saat `auth()->user() === null`; `workflow` hilang dari `config/platform.php`) | `config/platform.php:59-100`, `app/Providers/PlatformExtensionsServiceProvider.php` |
| **DEC-06** | Pisahkan `DynamicForms` (`/system/forms`) dari `ServiceCatalog` (tanpa tarif umum/komersil) | **Implemented** (catatan: `service_catalogs` masih memiliki FK `form_id -> forms`) | `app/Extensions/DynamicForms/`, `app/Extensions/ServiceCatalog/` |
| **DEC-07** | Hybrid Storage formulir dinamis (`form_submissions.answers` JSON + `form_submission_values` relasional) | **Implemented** (koeksistensi dengan tabel legacy `form_answers`) | `app/Extensions/DynamicForms/Models/FormSubmission*.php` |
| **DEC-08** | Single Unified Audit Ledger (`system_audit_logs`) dengan HMAC-SHA-256 & 2 UI (`UnifiedAuditExplorer`, `MyActivityLog`) | **Implemented** (dengan celah prefix-deletion pada verifier & bug pada viewer legacy `UserActivityLogPage`) | `app/Platform/Audit/*`, `2026_12_04_000002_drop_legacy_audit_tables.php` |
| **DEC-09** | Standardisasi 1 driver WhatsApp (`xdiego1st/wa-integration` / WAKU) dengan auto-skip bila API key kosong | **Implemented** (catatan: paket vendor juga mendaftarkan 38 route `/waku/*` tanpa IAM!) | `config/platform.php:49`, `app/Platform/Notification/Channels/WhatsAppChannel.php` |
| **DEC-10** | 3 Provider Cloud Storage resmi berbasis Flysystem (`Local`, `S3/MinIO/R2`, `Google Drive`) | **Implemented** (koeksistensi dual-stack dengan `app/Services/CloudStorage/*`) | `app/Platform/Storage/Providers/*` |
| **DEC-11** | Restore backup ketat CLI-only (`php artisan platform:backup-restore`) dengan SHA-256 & pre-restore snapshot | **Implemented** | `config/platform.php:55`, `app/Console/Commands/BackupRestoreCommand.php` |
| **DEC-12** | Penghapusan penuh SSO spesifik instansi dari Core | **Implemented** | Tidak ada route/controller SSO |
| **DEC-13** | Penghapusan penuh fitur AI internal dari Core | **Partially Implemented** (kode AI internal 0%, namun paket vendor `xdiego1st/wa-integration` masih mengekspos `/waku/dashboard/ai/*`) | `routes.json` (`waku/dashboard/ai/*`) |
| **DEC-14** | 5 Ekstensi Utilitas dipertahankan secara modular (`visitor_analytics`, `document_numbering`, `digital_signature`, `api_access_keys`, `short_urls`) | **Implemented** (`short_urls` backend-only tanpa UI admin) | `config/platform.php:80-99` |
| **DEC-15** | Bootstrap native Laravel 13 (`bootstrap/app.php` + `routes/console.php`) & pembersihan paket | **Partially Implemented** (bootstrap native selesai; masih ada beberapa paket unused/legacy seperti `no-captcha`, `phpword`, `terbilang`, `mapku`, `fpdf`, `faker` di `require`) | `bootstrap/app.php`, `composer.json` |
| **DEC-16** | Built-in CLI Provisioning (`php artisan platform:init` & `./scripts/create-project.sh`) | **Implemented** (drift 11 vs 10 ekstensi untuk kunci `workflow`) | `app/Console/Commands/PlatformInitCommand.php`, `scripts/create-project.sh` |

---

## 5. Dokumen Terkait
- [Product Vision](product-vision.md)
- [Technology Stack](technology-stack.md)
- [System Architecture](../architecture/system-architecture.md)
- [Executive Audit Report](../audit/audit-summary.md)
