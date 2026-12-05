# Technology Stack Inventory

## 1. Tujuan & Ruang Lingkup
Dokumen ini mencatat seluruh teknologi, paket backend (Composer), paket frontend (NPM), aset UI vendor, serta komponen infrastruktur yang benar-benar terpasang dan digunakan pada **xProject**, diverifikasi langsung dari `composer.json`, `composer.lock`, `package.json`, `package-lock.json`, `vite.config.js`, `config/*.php`, dan inspeksi kode sumber aktual (bukan dari README).

### Lingkungan Runtime Terverifikasi
| Komponen | Versi Terpasang | Constraint / Catatan |
| :--- | :--- | :--- |
| **PHP Runtime** | `8.5.13` (NTS, OPcache aktif) | `composer.json`: `"php": "^8.3"`, namun `config.platform.php` masih di-pin ke `"8.4.999"` (`composer.json:106`) |
| **Laravel Framework** | `13.39.0` | `composer.json`: `"laravel/framework": "^13.0"` (**17 security advisories** di `composer audit` — perlu upgrade ke `>=13.44.1`) |
| **Node.js / npm** | Node `v22.23.1` / npm `10.9.8` | Build menggunakan Vite `4.4.11` (EOL major) |
| **Database Engine** | Multi-driver: PostgreSQL (primer produksi), MySQL/MariaDB, SQLite (`:memory:` testing) | `config/database.php` default `mysql`, tabel monitor default `pgsql`; koneksi legacy `mbtiles` tidak dipakai |
| **Cache & Session** | Default `file` cache (`CACHE_DRIVER`, bug kunci Laravel 13!) & `database` session (`sessions`), dukungan Redis (`phpredis`) | `config/cache.php:18` membaca `CACHE_DRIVER` alih-alih `CACHE_STORE` |
| **Queue & Broadcasting** | Queue `database`/Redis (9 prioritas), WebSocket **Laravel Reverb `1.12.0`** + `laravel-echo` + `pusher-js` | `config/broadcasting.php` default `null`; `config/reverb.php:85` `allowed_origins: ['*']` |

---

## 2. Backend PHP Dependencies (`composer.json` — `require`, 27 Paket)

| Technology | Version (Lock) | Purpose | Usage Location (Direct & Indirect) | Assessment |
| :--- | :--- | :--- | :--- | :--- |
| `laravel/framework` | `v13.39.0` (`^13.0`) | Core framework web, ORM, queue, auth, console | Seluruh `app/`, `bootstrap/app.php`, `routes/`, `config/` | **Active** (17 CVEs) |
| `livewire/livewire` | `v4.4.8` (`^4.0`) | Full-stack reactive UI & Alpine.js runtime | 90 komponen di `app/Livewire/**`, 329 file lintas `app/` & `resources/` | **Active** |
| `laravel/jetstream` | `v5.5.3` (`^5.0`) | Scaffolding Fortify auth, 2FA, profile photo, API tokens | `FortifyServiceProvider`, `JetstreamServiceProvider`, `app/Actions/Fortify/*`, `User` | **Active** |
| `laravel/sanctum` | `v4.3.3` (`^4.0`) | API Personal Access Token & stateful SPA auth | `routes/api.php`, `Api/AuthController`, `AccessKeyService`, `PersonalAccessTokenPolicy` | **Active** |
| `laravel/reverb` | `v1.12.0` (`^1.11`) | Server WebSocket first-party untuk notifikasi realtime | `config/reverb.php`, `config/broadcasting.php`, `UserNotificationBroadcasted`, `resources/js/bootstrap.js` | **Active** |
| `spatie/laravel-permission` | `6.25.0` (`^6.24`) | Fondasi tabel RBAC roles & permissions | 184 file lintas `app/`, `app/Platform/Iam/*`, `config/permission.php` | **Active** |
| `spatie/laravel-medialibrary` | `11.23.10` (`^11.17`) | Manajemen berkas polimorfik privat/publik | `app/Models/Media.php`, `MediaController`, `MediaPolicy`, `HasPolymorphicMedia`, `FormSubmission` | **Active** |
| `spatie/laravel-backup` | `10.3.3` (`^10.3`) | Backup database & berkas terenkripsi AES-256 | `config/backup.php`, `BackupService`, `BackupRestoreCommand`, `routes/console.php:50-58` | **Active** |
| `league/flysystem-aws-s3-v3` | `3.35.3` (`^3.0`) | Adapter storage S3 / MinIO / Cloudflare R2 | `config/filesystems.php:54-64`, `S3CompatibleProvider`, `CloudStorageManager` | **Active** |
| `google/apiclient` | `v2.20.1` (`^2.15.0`) | Integrasi Google Drive OAuth2 cloud storage | `app/Platform/Storage/Providers/GoogleDriveProvider.php` (+ duplikat di `app/Services/CloudStorage/`) | **Active** |
| `guzzlehttp/guzzle` | `7.16.1` (`^7.2`) | HTTP client (di balik `Http::` facade, Google API, Reverb) | `User.php:350`, `PageDinamisForm.php:952`, `GeocodeController.php:23`, `google/apiclient` | **Active** |
| `maatwebsite/excel` | `3.1.70` (`^3.1`) | Export/Import Excel tradisional | `app/Exports/{User,ImportTemplate,Preview}Export.php`, `ExportUserJob`, `GenericExcelImport` | **Active** (UniversalImportWizard memakai `StreamingXlsxWriter` sendiri) |
| `diglactic/laravel-breadcrumbs` | `v10.1.0` (`^10.0`) | Breadcrumb navigasi dinamis | `routes/breadcrumbs.php` (58 definisi), `resources/views/partials/header.blade.php` | **Active** |
| `devrabiul/laravel-toaster-magic` | `v2.6` (`^2.0`) | Notifikasi toast UI (`ToastMagic`) | `layouts/{base,guest}.blade.php`, `WithSweetAlert`, 15+ Livewire (`livewire_version` masih `v3` & non-nonce CSP) | **Active** (CSP bug) |
| `xdiego1st/wa-integration` | `1.2.6` (`^1.2`) | Gateway WhatsApp WAKU (`DEC-09`) | `config/{waku,wa-notifications}.php`, `WhatsAppChannel`, `OtpChallengeService`, `WaNotificationService` (+ otomatis mendaftarkan 38 route `/waku/*`) | **Active** (security gap pada route vendor) |
| `fakerphp/faker` | `v1.24.1` (`^1.9.1`) | Generator data dummy untuk auto-fill & factories | `DynamicFormAutoFillService`, `WithFormDinamisAutoFill`, `database/factories/*` | **Active** (terpasang di `require`, bukan `require-dev`) |
| `spatie/image` | `3.9.9` (`^3.8`) | Manipulasi gambar (tidak langsung via `medialibrary`) | Diimpor langsung hanya di `app/Services/MediaUploadService.php` (0 pemanggil); dipakai tak langsung oleh `medialibrary` | **Partially Used** |
| `spatie/image-optimizer` | `1.10.0` (`^1.8`) | Optimasi gambar lossless via `medialibrary` | Dikonfigurasi di `config/media-library.php:5-11`; 0 pemanggilan langsung | **Partially Used** |
| `shetabit/visitor` | `v4.5.6` (`^4.4`) | Pelacak kunjungan legacy (`shetabit_visits`) | Hanya di-query oleh `DashboardService.php` (`Visit::count()`) & tabel kompatibilitas; tracking aktif sudah pindah ke `WebAnalyticsVisit` | **Partially Used** (Legacy transition) |
| `xdiego1st/laravel-mapku` | `v1.0.4` (`^1.0`) | Proxy peta/tile MapLibre warisan SIDAK | `config/mapping.php` (*"Diskominfo Drone Survey"*), `layouts/map-fullscreen.blade.php` (orphan). **Otomatis membuka 3 route `/api/mapping/*` tanpa auth/throttle!** | **Legacy** (Security surface) |
| `codedge/laravel-fpdf` | `1.13.1` (`^1.12`) | Generator PDF FPDF warisan AMANBG/KRK | Hanya dipakai di rantai dead-code `FPDF_WriteTag` -> `FPDF_AutoWrapTable` -> `WithFPDF` (0 pemanggil) | **Legacy** |
| `milon/barcode` | `v13.5.1` (`^13.0`) | Generator barcode/QR 1D/2D | Hanya dipakai di dead-code `app/Classes/FPDF_AutoWrapTable.php:6,392` | **Legacy** |
| `anhskohbo/no-captcha` | `3.8.0` (`^3.5`) | Google reCAPTCHA | **0 referensi** di `app/`, `config/`, `resources/`, `routes/`, `tests/` | **Unused Candidate** |
| `barryvdh/laravel-dompdf` | `v3.1.2` (`^3.1.1`) | HTML-to-PDF | Hanya `config/dompdf.php` (`enable_remote => true`, risiko SSRF jika dipakai) & komentar di `UserExport.php:233`; **0 pemanggilan** | **Unused Candidate** |
| `laravolt/avatar` | `6.5.1` (`^6.1`) | Avatar inisial | Hanya alias tak terpakai `'Avatar'` di `config/app.php:151`; **0 pemanggilan runtime** | **Unused Candidate** |
| `phpoffice/phpword` | `1.4.0` (`^1.4`) | Generator DOCX | **0 referensi** di seluruh repositori | **Unused Candidate** |
| `riskihajar/terbilang` | `2.1.1` (`^2.0`) | Konversi angka ke kata Bahasa Indonesia | **0 referensi** (`app/helpers.php:246` membuat fungsi custom `terbilang_id()` terpisah yang juga 0 pemanggil) | **Unused Candidate** |

---

## 3. Development & Testing PHP Dependencies (`composer.json` — `require-dev`, 12 Paket)

| Technology | Version (Lock) | Purpose | Usage Location | Assessment |
| :--- | :--- | :--- | :--- | :--- |
| `phpunit/phpunit` | `13.4.3` (`^13.4`) | Framework automated testing | `phpunit.xml`, 101 file test di `tests/` (1 medium CVE) | **Active** |
| `mockery/mockery` | `1.6.15` (`^1.4.4`) | Test mocking library | `tests/Feature/**` (+ bocor ke 2 file produksi: `CorrelationContextMiddleware.php:12`, `WhatsAppChannel.php:113`!) | **Active** |
| `nunomaduro/collision` | `v8.9.5` (`^8.0`) | CLI/PHPUnit error reporting | Auto-discovered CLI | **Active** |
| `laravel/telescope` | `v5.29.0` (`^5.20`) | Request/query/job profiler | `dont-discover` di `composer.json`, kondisional via `TelescopeServiceProvider` + gate `system.diagnostics.telescope` | **Active** |
| `barryvdh/laravel-debugbar` | `v4.4.4` (`^4.0`) | Dev profiler bar | Auto-discovered, `.env.example:7` (`DEBUGBAR_ENABLED=true`), dikecualikan di `AsyncVisitorTrackerMiddleware` | **Active** |
| `laravel/boost` | `v2.10.4` (`^2.10`) | MCP/AI developer toolkit | `boost.json`, `AGENTS.md`, `.agents/skills/*` | **Active** |
| `laravel/tinker` | `v3.2.0` (`^3.0`) | Artisan REPL CLI | Auto-discovered; secara eksplisit di-denylist oleh `SchedulerAllowlistService` | **Active** |
| `laravel/pint` | `v1.32.1` (`^1.0`) | Code style formatter PSR-12/Laravel | CLI `vendor/bin/pint` (tanpa file `pint.json` di root) | **Unclear** (CLI-only) |
| `barryvdh/laravel-ide-helper` | `v3.7.0` (`^3.6`) | Generator autocomplete IDE | `_ide_helper.php` (1,03 MB, usang — dibuat untuk Laravel `12.42.0` Jan 2026) | **Partially Used** |
| `spatie/laravel-ignition` | `2.12.1` (`^2.0`) | Dev exception page | Auto-discovered; 0 config (`ignition.php`/`flare.php`), redundan dengan renderer bawaan Laravel 13 | **Legacy / Unclear** |
| `deployer/deployer` | `v7.5.12` (`^7.5`) | PHP deployment automation | **0 referensi**, tidak ada `deploy.php` atau `deploy.yaml` | **Unused Candidate** |
| `laravel/sail` | `v1.69.0` (`^1.18`) | Docker dev environment | **0 referensi**, `boost.json:14` `sail: false`, tidak ada `docker-compose.yml` | **Unused Candidate** |

---

## 4. Frontend Stack (`package.json` — 10 Paket + Vendor Assets)

| Technology | Version (Lock) | Purpose | Usage Location | Assessment |
| :--- | :--- | :--- | :--- | :--- |
| `vite` | `4.4.11` (`^4.0.0`) | Frontend bundler (5 entry points) | `vite.config.js`, `public/build/manifest.json` (EOL major, high advisories) | **Active** (Outdated) |
| `laravel-vite-plugin` | `0.8.1` (`^0.8.0`) | Integrasi Vite-Laravel | `vite.config.js` (versi lama) | **Active** (Outdated) |
| `tailwindcss` | `3.3.3` (`^3.1.0`) | Utility CSS (`darkMode: ['class', '.dark-mode']`) | `tailwind.config.js`, `resources/css/app.css` (di-override oleh `vendor.css`) | **Active** |
| `postcss` + `autoprefixer` | `8.4.31` / `10.4.16` | CSS post-processing | `postcss.config.js` | **Active** |
| `@tailwindcss/typography` | `0.5.10` (`^0.5.0`) | Styling prose Markdown | Hanya dipakai di Jetstream `policy.blade.php` & `terms.blade.php` | **Partially Used** |
| `@tailwindcss/forms` | `0.5.6` (`^0.5.2`) | Styling form Tailwind (`strategy: 'class'`) | Terdaftar di `tailwind.config.js:24-26`, **0 penggunaan** class `form-input`/`form-checkbox` di Blade | **Unused Candidate** |
| `laravel-echo` | `2.5.0` (`^2.5.0`) | Client WebSocket broadcast | `resources/js/bootstrap.js`, dikonsumsi hanya oleh `NotificationComponent.php:179-180` | **Active** |
| `pusher-js` | `8.6.0` (`^8.6.0`) | Transport WebSocket untuk Echo/Reverb | `resources/js/bootstrap.js` | **Active** |
| `axios` | `1.5.1` (`^1.1.2`) | HTTP client browser | Di-attach ke `window.axios` di `resources/js/bootstrap.js:7-10`, **0 pemanggilan** di `resources/js/` & `resources/views/` (high advisories) | **Unused Candidate** |
| **Bootstrap 5 / DashLite + Trezo + jQuery / Select2 / SweetAlert2 / Quill** | Unbundled (`public/assets/` 76 MB + `resources/css/vendor.css` 1,7 MB) | Framework UI aktual halaman admin | `resources/css/vendor.css`, `public/assets/js/bundle.js` (945 KB), `partials/scripts.blade.php` (30 tag `<script>`, 5,30 MB) | **Active** (Duplikasi berat DashLite + Trezo + library mati TinyMCE/FullCalendar/JSVectorMap) |

---

## 5. Ringkasan Kerentanan Dependensi (`composer audit` & `npm audit`)

Pemeriksaan read-only pada `composer.lock` dan `package-lock.json` mendeteksi:
- **Composer (`composer audit --locked`)**: **43 advisories pada 10 paket** (`laravel/framework` 17 advisories [1 High, 14 Medium, 2 Low], `symfony/http-foundation` 5, `symfony/serializer` 5 [1 High, 1 Medium, 3 Unspecified], `symfony/routing` 3, `symfony/http-kernel` 2, `symfony/mailer` 2, `symfony/mime` 1, `symfony/yaml` 1, `web-auth/webauthn-lib` 6, `phpunit/phpunit` 1 Medium; **0 abandoned**).
- **NPM (`npm audit`)**: **19 kerentanan** (**1 Critical** [`form-data`], **11 High** termasuk direct deps `axios`, `postcss`, `vite`, dan **7 Moderate** termasuk `@tailwindcss/typography`).

Detail lengkap CVE tercantum di [Security Audit Findings](../security/audit-findings.md) dan [Technology Audit Inventory](../audit/technology-inventory.md).

---

## 6. Dokumen Terkait
- [System Architecture](../architecture/system-architecture.md)
- [Performance Audit](../quality/performance-audit.md)
- [Security Audit Findings](../security/audit-findings.md)
