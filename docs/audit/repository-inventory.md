# Repository Structure Inventory (Phase 1.1)

Dokumen ini memetakan seluruh struktur direktori aktual workspace **xProject** (`/Users/rasyidabdulhalim/Herd/XProject`) beserta jumlah file dan tanggung jawab masing-masing direktori.

---

## 1. Peta Direktori Tingkat Atas

| Direktori / File | Jumlah File | Tanggung Jawab Aktual | Catatan Audit |
| :--- | :---: | :--- | :--- |
| `app/` | **580 PHP** | Inti aplikasi: Platform Core, Contracts, Extensions, Modules, Livewire, Controllers, Models, Services, Policies, Jobs, Commands | Pusat arsitektur 4 lapis + lapisan koeksistensi legacy |
| `bootstrap/` | 3+ | Bootstrap native Laravel 13 (`app.php`, `providers.php`) & cache discovery | `trustProxies('*')`, `UserActivity` di global stack |
| `config/` | **38 PHP** | Konfigurasi framework, platform, security, CSP, sidebar, backup, queue, extensions | Mengandung `mapping.php` & `dompdf.php` legacy/unused |
| `database/` | **32 PHP** | `migrations/` (16), `seeders/` (12), `factories/` (4) | 72 tabel (5 `workflow` unmounted); hanya 3 model punya factory |
| `routes/` | **7 PHP** | `web.php`, `api.php`, `auth_otp.php`, `breadcrumbs.php`, `channels.php`, `console.php`, `jetstream.php` (unused) | Total **213 route** aktif (termasuk 41 route vendor `waku` + `mapku`) |
| `resources/` | **347** | `views/` (270 Blade), `css/` (50), `js/` (27) | 14 CSS unbundled; 62 Blade memuat 11.710L inline CSS/JS |
| `public/` | ~121 MB | Entry `index.php`, Vite `build/` (12 MB), unbundled `assets/` (76 MB), legacy `images/` (32 MB), `vendor/` (1,2 MB) | Banyak aset template & foto survey warisan |
| `tests/` | **101 PHP** | `TestCase.php` (1), `Unit/` (6), `Feature/` (94) (~507 test methods) | Terisolasi SQLite `:memory:`, 7 test menyentuh `storage/` riil |
| `scripts/` | 9 | `create-project.sh`, `README.md`, `lib/*.sh`, `lib/identity_replacer.py` | Provisioning proyek turunan (ada stale `__pycache__`) |
| `lang/` | 40+ | Lokalisasi `id/` & `en/` + 33 locale `vendor/backup/` | Belum ada UI runtime locale switcher |
| `docs/` | Reconstructed | Single Source of Truth dokumentasi teknis + `standards/` (6) + `assets/` (13) + `archive/legacy-docs/` (384) | Sebelumnya 403 file dengan 674 broken links |
| `.agents/` & `AGENTS.md` | Rules/Skills | Aturan dan skill AI coding agent (`laravel-boost`, Livewire, Tailwind, dll.) | `AGENTS.md` masih memuat 1 rule SIDAK `regional-tagging-target` |
| Root Files | — | `composer.json/lock`, `package.json/lock`, `vite.config.js`, `tailwind.config.js`, `phpunit.xml`, `.env.example`, `README.md`, `fix-perms-laravel.sh`, `_ide_helper.php` | **Tidak ada `.git/`, `.gitignore`, `.github/`, `Dockerfile`, `deploy.php`, `pint.json`** |

---

## 2. Rincian Subdirektori `app/` (580 File PHP)

| Subdirektori `app/` | Jumlah / Skala | Tanggung Jawab |
| :--- | :--- | :--- |
| `app/Platform/` | ~125 file (11 subsistem) | **Layer 1 Core:** `Audit` (9), `Auth` (11), `Contracts` (16), `Iam` (23), `Notification` (9), `Security` (6), `Settings` (8), `Storage` (7), `Support` (1), `System` (14), `TaskQueue` (11), `UI/Traits` (5) |
| `app/Extensions/` | 9 folder (10 ekstensi) | **Layer 3 Extensions:** `ApiAccessKeys`, `Campaigns`, `DigitalSignature`, `DocumentNumbering`, `DynamicForms`, `ImportExport`, `OrganizationScope`, `ServiceCatalog`, `VisitorAndShortUrl` |
| `app/Modules/` | Kosong (`.gitkeep`) | **Layer 4 Business Modules** (ruang bersih untuk proyek turunan) |
| `app/Livewire/` | 90 komponen | UI reaktif Livewire 4 (`Platform/`, `Extensions/`, `System/`, `Page/`, `Data/`, `Form/`, `Account/`, `Login/`, `Modals/`, `Partials/`, `Components/`, `Shared/`) |
| `app/Models/` | 54 file | Model inti (`User`, `Media`, `Notification*`, `ServiceCatalog`, `DinamisForm/*`), **19 proxy/alias ganda**, **14 model orphan**, 1 relasi kustom (`PolymorphicStringMorphMany`) |
| `app/Services/` | 44 file | Campuran thin compatibility shims + standalone services (`StorageService`, `DashboardService`, `TableFilterService`, `SecurityCenterService`, dll.) + stack legacy `CloudStorage/*` & `DinamisForm/*` |
| `app/Http/` | 20 Controllers + Middleware/Requests/Resources/Responses | Web & REST API endpoints, middleware security/IAM, unused FormRequests, API Resources |
| `app/Policies/` | 23 file | 17 Policy inti + 6 Policy ekstensi |
| `app/Jobs/` | 21 file | `Tracked/` (15 incl. 2 proxy), `CloudStorage/` (1), `Storage/` (1), `System/` (2), root WA jobs (2) |
| `app/Console/Commands/` | 15 file | Perintah CLI operasional, audit, backup restore, provisioning `platform:init`, & dev utilities |
| `app/Providers/` | 6 file | `App`, `PlatformCore`, `PlatformExtensions`, `Fortify`, `Jetstream`, `Telescope` |
| `app/Actions/`, `Events/`, `Listeners/`, `Mail/`, `Observers/`, `Exports/`, `Imports/`, `Rules/`, `Traits/`, `Helpers/`, `Classes/`, `Support/`, `View/` | Sisanya | Aksi Fortify/Jetstream, event & listener keamanan/backup, mail OTP, 2 observer, export/import, helper (`app/helpers.php`), dead FPDF classes, 4 `View/Components` (`MapLayout` broken) |
| `app/Exceptions/` | **0 file (kosong)** | Penanganan exception dipindahkan penuh ke `bootstrap/app.php` (Laravel 13) |

---

## 3. Dokumen Terkait
- [System Architecture](../architecture/system-architecture.md)
- [Technology Inventory](technology-inventory.md)
- [Audit Summary](audit-summary.md)
