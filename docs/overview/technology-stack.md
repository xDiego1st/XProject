# Technology Stack Inventory

## 1. Tujuan & Ruang Lingkup
Dokumen ini mencatat seluruh teknologi, paket backend (Composer), paket frontend (NPM), aset UI vendor, serta komponen infrastruktur yang benar-benar terpasang dan digunakan pada **xProject**, diverifikasi langsung dari `composer.json`, `composer.lock`, `package.json`, `package-lock.json`, `vite.config.js`, `config/*.php`, dan inspeksi kode sumber aktual (bukan dari README).

### Lingkungan Runtime Terverifikasi (Pasca Stage 2 — 2026-12-05)
| Komponen | Versi Terpasang | Constraint / Catatan |
| :--- | :--- | :--- |
| **PHP Runtime** | `8.5.13` (NTS, OPcache aktif) | `composer.json`: `"php": "^8.3"`; `config.platform.php` dipertahankan di `"8.4.999"` karena `maatwebsite/excel 3.1` bergantung pada `phpoffice/phpspreadsheet 1.30.7` (`<8.5.0`) |
| **Laravel Framework** | `13.45.0` | `composer.json`: `"laravel/framework": "^13.0"` (**di-upgrade di Stage 1 -> `0` Composer advisories**) |
| **Node.js / npm** | Node `v22.23.1` / npm `10.9.8` | Build menggunakan **Vite `8.4.1`** + `laravel-vite-plugin` `3.2.1` (**`0` NPM vulnerabilities**) |
| **Database Engine** | Multi-driver: PostgreSQL (primer produksi), MySQL/MariaDB, SQLite (`:memory:` testing) | Koneksi legacy `mbtiles` dihapus di Stage 2; 26 indeks FK/query baru + auto-partisi PG bulanan (`audit:ensure-partitions`) aktif |
| **Cache & Session** | Default `file` cache (`CACHE_STORE`) & `database` session (`sessions`), dukungan Redis (`phpredis`) | `phpunit.xml` memakai `CACHE_STORE=array`; `IamSetting::get()` di-cache 300 dtk |
| **Queue & Broadcasting** | Queue `database`/Redis (9 prioritas), WebSocket **Laravel Reverb `1.12.0`** + `laravel-echo` `2.6.3` + `pusher-js` `8.6.0` | `config/broadcasting.php` default `null`; `config/reverb.php` & `config/cors.php` menggunakan `REVERB_ALLOWED_ORIGINS` & `CORS_ALLOWED_ORIGINS` dari `.env` |

---

## 2. Backend PHP Dependencies (`composer.json` — `require`, 18 Paket Aktif; 9 Paket Dihapus di Stage 1–2)

| Technology | Version (Lock) | Purpose | Usage Location (Direct & Indirect) | Assessment |
| :--- | :--- | :--- | :--- | :--- |
| `laravel/framework` | `v13.45.0` (`^13.0`) | Core framework web, ORM, queue, auth, console | Seluruh `app/`, `bootstrap/app.php`, `routes/`, `config/` | **Active** (Patched Stage 1 — 0 CVEs) |
| `livewire/livewire` | `v4.4.8` (`^4.0`) | Full-stack reactive UI & Alpine.js runtime | 89+ komponen di `app/Livewire/**`, `config/livewire.php` (`csp_safe` aktif) | **Active** |
| `laravel/jetstream` | `v5.5.3` (`^5.0`) | Scaffolding Fortify auth, 2FA, profile photo, API tokens | `FortifyServiceProvider`, `JetstreamServiceProvider`, `app/Actions/Fortify/*`, `User` | **Active** |
| `laravel/sanctum` | `v4.3.3` (`^4.0`) | API Personal Access Token & stateful SPA auth | `routes/api.php`, `Api/AuthController`, `AccessKeyService`, `PersonalAccessTokenPolicy` | **Active** |
| `laravel/reverb` | `v1.12.0` (`^1.11`) | Server WebSocket first-party untuk notifikasi realtime | `config/reverb.php`, `config/broadcasting.php`, `UserNotificationBroadcasted`, `resources/js/bootstrap.js` | **Active** |
| `spatie/laravel-permission` | `6.25.0` (`^6.24`) | Fondasi tabel RBAC roles & permissions | 184 file lintas `app/`, `app/Platform/Iam/*`, `config/permission.php` | **Active** |
| `spatie/laravel-medialibrary` | `11.23.10` (`^11.17`) | Manajemen berkas polimorfik privat/publik | `app/Models/Media.php`, `MediaController`, `MediaPolicy`, `HasPolymorphicMedia`, `FormSubmission` | **Active** |
| `spatie/laravel-backup` | `10.3.3` (`^10.3`) | Backup database & berkas terenkripsi AES-256 | `config/backup.php`, `BackupService`, `BackupRestoreCommand`, `routes/console.php:50-58` | **Active** |
| `league/flysystem-aws-s3-v3` | `3.35.3` (`^3.0`) | Adapter storage S3 / MinIO / Cloudflare R2 | `config/filesystems.php:54-64`, `S3CompatibleProvider`, `CloudStorageManager` | **Active** |
| `google/apiclient` | `v2.20.1` (`^2.15.0`) | Integrasi Google Drive OAuth2 cloud storage | `app/Platform/Storage/Providers/GoogleDriveProvider.php` (duplikat legacy dihapus di Stage 2) | **Active** |
| `guzzlehttp/guzzle` | `7.16.1` (`^7.2`) | HTTP client (di balik `Http::` facade, Google API, Reverb) | `User.php`, `PageDinamisForm.php`, `google/apiclient` | **Active** |
| `maatwebsite/excel` | `3.1.70` (`^3.1`) | Export/Import Excel tradisional | `app/Exports/{User,ImportTemplate,Preview}Export.php`, `ExportUserJob`, `GenericExcelImport` | **Active** (UniversalImportWizard memakai `StreamingXlsxWriter` sendiri) |
| `diglactic/laravel-breadcrumbs` | `v10.1.0` (`^10.0`) | Breadcrumb navigasi dinamis | `routes/breadcrumbs.php` (58 definisi), `resources/views/partials/header.blade.php` | **Active** |
| `devrabiul/laravel-toaster-magic` | `v2.6` (`^2.0`) | Notifikasi toast UI (`ToastMagic`) | `layouts/{base,guest}.blade.php`, `WithSweetAlert`, 15+ Livewire (**injeksi nonce CSP aktif via `CspNonceService` di Stage 1**) | **Active** |
| `xdiego1st/wa-integration` | `1.2.6` (`^1.2`) | Gateway WhatsApp WAKU (`DEC-09`) | `config/{waku,wa-notifications}.php`, `WhatsAppChannel`, `OtpChallengeService`, `WaNotificationService` (dashboard `/waku/dashboard/*` dinonaktifkan default & dikunci `iam.permission:whatsapp.manage` di Stage 1) | **Active** |
| `fakerphp/faker` | `v1.24.1` (`^1.9.1`) | Generator data dummy untuk auto-fill & factories | `DynamicFormAutoFillService`, `WithFormDinamisAutoFill`, `database/factories/*` | **Active** (terpasang di `require`, bukan `require-dev`) |
| `spatie/image` | `3.9.9` (`^3.8`) | Manipulasi gambar (tidak langsung via `medialibrary`) | Dipakai tak langsung oleh `spatie/laravel-medialibrary` (dead `MediaUploadService` dihapus di Stage 2) | **Partially Used** |
| `spatie/image-optimizer` | `1.10.0` (`^1.8`) | Optimasi gambar lossless via `medialibrary` | Dikonfigurasi di `config/media-library.php:5-11`; 0 pemanggilan langsung | **Partially Used** |
| `shetabit/visitor` | *Removed* | Pelacak kunjungan legacy (`shetabit_visits`) | Dihapus di Stage 2 (`commit 0978a59`); `DashboardService` kini membaca langsung `web_analytics_visits` (`WebAnalyticsVisit`). | **Removed (Stage 2)** |
| `xdiego1st/laravel-mapku` | *Removed* | Proxy peta/tile MapLibre warisan SIDAK | Dihapus pada Stage 1 (`commit b9d1894`) bersama config mapping, layout map-fullscreen, dan 3 route publik `/api/mapping/*`. | **Removed (Stage 1)** |
| `codedge/laravel-fpdf` | *Removed* | Generator PDF FPDF warisan AMANBG/KRK | Dihapus pada Stage 1 (`commit b9d1894`) bersama dead-code `FPDF_WriteTag`, `FPDF_AutoWrapTable`, dan `WithFPDF`. | **Removed (Stage 1)** |
| `milon/barcode` | *Removed* | Generator barcode/QR 1D/2D | Dihapus pada Stage 1 (`commit b9d1894`) bersama dead-code FPDF. | **Removed (Stage 1)** |
| `anhskohbo/no-captcha` | *Removed* | Google reCAPTCHA (0 referensi) | Dihapus pada Stage 1 (`commit b9d1894`). | **Removed (Stage 1)** |
| `barryvdh/laravel-dompdf` | *Removed* | HTML-to-PDF (0 pemanggilan + risiko SSRF `enable_remote`) | Dihapus pada Stage 1 (`commit b9d1894`) bersama file konfigurasi dompdf. | **Removed (Stage 1)** |
| `laravolt/avatar` | *Removed* | Avatar inisial (0 pemanggilan runtime) | Dihapus pada Stage 1 (`commit b9d1894`) beserta alias di `config/app.php`. | **Removed (Stage 1)** |
| `phpoffice/phpword` | *Removed* | Generator DOCX (0 referensi) | Dihapus pada Stage 1 (`commit b9d1894`). | **Removed (Stage 1)** |
| `riskihajar/terbilang` | *Removed* | Konversi angka ke kata (0 referensi) | Dihapus pada Stage 1 (`commit b9d1894`). | **Removed (Stage 1)** |

---

## 3. Development & Testing PHP Dependencies (`composer.json` — `require-dev`, 9 Paket Aktif; 3 Paket Dihapus di Stage 2)

| Technology | Version (Lock) | Purpose | Usage Location | Assessment |
| :--- | :--- | :--- | :--- | :--- |
| `phpunit/phpunit` | `13.5.1` (`^13.4`) | Framework automated testing | `phpunit.xml`, 108 file test di `tests/` (**547 passed, 0 failed**) | **Active** |
| `mockery/mockery` | `1.6.15` (`^1.4.4`) | Test mocking library | Khusus `tests/**` (kebocoran di kode produksi dibersihkan & dikunci `PlatformBoundaryTest` di Stage 2) | **Active** |
| `nunomaduro/collision` | `v8.9.5` (`^8.0`) | CLI/PHPUnit error reporting | Auto-discovered CLI | **Active** |
| `laravel/telescope` | `v5.29.0` (`^5.20`) | Request/query/job profiler | `dont-discover` di `composer.json`, kondisional via `TelescopeServiceProvider` + gate `system.diagnostics.telescope` | **Active** |
| `barryvdh/laravel-debugbar` | `v4.4.4` (`^4.0`) | Dev profiler bar | Auto-discovered, `DEBUGBAR_ENABLED=false` default | **Active** |
| `laravel/boost` | `v2.10.4` (`^2.10`) | MCP/AI developer toolkit | `boost.json`, `AGENTS.md`, `.agents/skills/*` | **Active** |
| `laravel/tinker` | `v3.2.0` (`^3.0`) | Artisan REPL CLI | Auto-discovered; secara eksplisit di-denylist oleh `SchedulerAllowlistService` | **Active** |
| `laravel/pint` | `v1.32.1` (`^1.0`) | Code style formatter PSR-12/Laravel | `pint.json` + CI `.github/workflows/ci.yml` (**PASS 100% repo-wide**) | **Active** |
| `barryvdh/laravel-ide-helper` | `v3.7.0` (`^3.6`) | Generator autocomplete IDE | `_ide_helper.php` | **Partially Used** |
| `spatie/laravel-ignition` | *Removed* | Dev exception page (redundan di Laravel 13) | Dihapus di Stage 2 (`commit 0978a59`). | **Removed (Stage 2)** |
| `deployer/deployer` | *Removed* | PHP deployment automation (0 referensi) | Dihapus di Stage 2 (`commit 0978a59`). | **Removed (Stage 2)** |
| `laravel/sail` | *Removed* | Docker dev environment (diganti `Dockerfile` + `compose.yaml`) | Dihapus di Stage 2 (`commit 0978a59`). | **Removed (Stage 2)** |

---

## 4. Frontend Stack (`package.json` — 8 Paket Aktif; `axios` & `@tailwindcss/forms` Dihapus + Rationalized Vendor Assets)

| Technology | Version (Lock) | Purpose | Usage Location | Assessment |
| :--- | :--- | :--- | :--- | :--- |
| `vite` | `8.4.1` (`^8.4.1`) | Frontend bundler (5 entry points) | `vite.config.js`, `public/build/manifest.json` (**0 CVEs**) | **Active** |
| `laravel-vite-plugin` | `3.2.1` (`^3.2.1`) | Integrasi Vite-Laravel | `vite.config.js` | **Active** |
| `tailwindcss` | `3.4.19` (`^3.4.19`) | Utility CSS (`darkMode: ['class', '.dark-mode']`) | `tailwind.config.js`, `resources/css/app.css` | **Active** |
| `postcss` + `autoprefixer` | `8.5.34` / `10.7.1` | CSS post-processing | `postcss.config.js` | **Active** |
| `@tailwindcss/typography` | `0.5.20` (`^0.5.19`) | Styling prose Markdown | Jetstream `policy.blade.php` & `terms.blade.php` | **Partially Used** |
| `@tailwindcss/forms` | *Removed* | Styling form Tailwind (0 referensi) | Dihapus di Stage 2 (`commit 0978a59`) dari `package.json` & `tailwind.config.js`. | **Removed (Stage 2)** |
| `laravel-echo` | `2.6.3` (`^2.5.0`) | Client WebSocket broadcast | `resources/js/bootstrap.js`, `NotificationComponent.php` | **Active** |
| `pusher-js` | `8.6.0` (`^8.6.0`) | Transport WebSocket untuk Echo/Reverb | `resources/js/bootstrap.js` | **Active** |
| `axios` | *Removed* | HTTP client browser (0 pemanggilan + high advisories) | Dihapus pada Stage 1 (`commit b9d1894`). | **Removed (Stage 1)** |
| **Bootstrap 5 / DashLite + jQuery / Select2 / SweetAlert2 / Quill / Swiper / ApexCharts** | Rationalized (`vendor.css` **1,22 MB**, `auth.css` **14,6 KB** mandiri, 18 skrip mati ~2,44 MB dibersihkan) | Framework UI aktual halaman admin & auth | `resources/css/vendor.css` (+ `resources/css/components/sidebar.css`), `resources/css/auth.css`, `partials/scripts.blade.php` (Trezo `style.css`, TinyMCE, FullCalendar, JSVectorMap, Summernote, & Quill duplikat dibersihkan di Stage 2; `/login` bebas `vendor.css`) | **Active** |

---

## 5. Ringkasan Kerentanan Dependensi (`composer audit` & `npm audit`)

- **Baseline Audit Awal (sebelum Stage 1):**
  - Composer (`composer audit --locked`): **43 advisories pada 10 paket** (`laravel/framework 13.39.0`, `symfony/*`, `web-auth/webauthn-lib`, `phpunit/phpunit`).
  - NPM (`npm audit`): **19 kerentanan** (`1 Critical`, `11 High`, `7 Moderate`).
- **Status Terverifikasi Pasca Stage 1 (`commit b9d1894`, 2026-12-05):**
  - **Composer (`composer audit --locked`):** **0 security vulnerability advisories** (`laravel/framework v13.45.0`, `symfony/* v8.2.0`, `phpunit/phpunit 13.5.1`, `web-auth/webauthn-lib 5.3.18`).
  - **NPM (`npm audit`):** **0 vulnerabilities** (`vite 8.4.1`, `laravel-vite-plugin 3.2.1`, `tailwindcss 3.4.19`, `postcss 8.5.34`, `postcss-selector-parser 6.1.6`, `axios` dihapus).

Detail lengkap CVE tercantum di [Security Audit Findings](../security/audit-findings.md) dan [Technology Audit Inventory](../audit/technology-inventory.md).

---

## 6. Dokumen Terkait
- [System Architecture](../architecture/system-architecture.md)
- [Performance Audit](../quality/performance-audit.md)
- [Security Audit Findings](../security/audit-findings.md)
