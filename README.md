<div align="center">

<h1>ProjectStarter v2.0 (XProject)</h1>

<p>Enterprise Application Platform Foundation — Modular Laravel 13, Livewire 4, Unified IAM, Append-Only Audit Ledger, Scheduler Task V.1.0, Cloud Storage, Multi-Channel Notifications, &amp; 11 Configurable Extensions.</p>

<p>
  <img src="https://img.shields.io/badge/PHP-%5E8.3-777BB4?style=flat-square&logo=php&logoColor=white" alt="PHP ^8.3">
  <img src="https://img.shields.io/badge/Laravel-13.x-FF2D20?style=flat-square&logo=laravel&logoColor=white" alt="Laravel 13">
  <img src="https://img.shields.io/badge/Livewire-4.x-FB70A9?style=flat-square&logo=livewire&logoColor=white" alt="Livewire 4">
  <img src="https://img.shields.io/badge/Database-PostgreSQL%20%7C%20MySQL%20%7C%20SQLite-336791?style=flat-square&logo=postgresql&logoColor=white" alt="Database">
  <a href="LICENSE"><img src="https://img.shields.io/badge/License-MIT-22C55E?style=flat-square" alt="License: MIT"></a>
</p>

</div>

---

## Daftar Isi

- [Arsitektur Modular 4 Lapisan](#arsitektur-modular-4-lapisan)
- [Kontrol Ekstensi 2-Lapis (11 Ekstensi Bawaan)](#kontrol-ekstensi-2-lapis-11-ekstensi-bawaan)
- [Inisialisasi & Provisioning CLI (`platform:init` & `create-project.sh`)](#inisialisasi--provisioning-cli)
- [Dual-Theme UI Kit & Scheduler Task V.1.0](#dual-theme-ui-kit--scheduler-task-v10)
- [Instalasi & Pengembangan Lokal](#instalasi--pengembangan-lokal)
- [Standar Pengujian Terisolasi & Keamanan Staging](#standar-pengujian-terisolasi--keamanan-staging)
- [Perintah Artisan & Kualitas Kode](#perintah-artisan--kualitas-kode)

---

## Arsitektur Modular 4 Lapisan

`ProjectStarter v2.0` memisahkan fondasi inti platform dari ekstensi opsional dan modul bisnis turunan:

```text
app/
├── Platform/              # Layer 1: Platform Core (selalu aktif, 0 upward imports ke Extensions/Modules)
│   ├── Contracts/         # Layer 2: Interface kontrak & registry lintas modul
│   ├── Auth/              # Hardened auth guard, OTP challenge, session/token invalidation
│   ├── Iam/               # UnifiedAuthorizationService (skala role 0–100), SudoMode, FeatureFlagService
│   ├── Audit/             # Append-only system_audit_logs (HMAC chain, PII redaction, Correlation ID)
│   ├── Security/          # IP Firewall, SecurityPolicyEnforcer (18 rules), CSP @nonce, EncryptedFieldService
│   ├── System/            # SystemHealth, Maintenance, LogTail, DB Monitor (PG/MySQL/SQLite), Spatie Backup
│   ├── TaskQueue/         # Scheduler Task V.1.0 (TrackedJob, JobProgress, QueueMonitor, Recovery)
│   ├── Storage/           # CloudStorageManager (Local, S3/MinIO/R2, Google Drive) & Private Media Vault
│   ├── Notification/      # NotificationOrchestrator (In-App, Mail, WAKU WhatsApp, Reverb)
│   ├── Settings/          # TypedWebSettingsRepository, SidebarService, SmartNavigationService
│   └── UI/Traits/         # WithCustomPagination, WithBulkAction, WithTableFilter, WithProgressiveDeferredLoad
├── Extensions/            # Layer 3: 11 Ekstensi Konfigurabel (di-gate oleh config/platform.php)
└── Modules/               # Layer 4: Ruang modul bisnis aplikasi turunan (bersih secara default)
```

### Kontrak Utama (`app/Platform/Contracts/`)
- `PlatformExtensionContract` & `RegisteredFileManifestRegistry`
- `SidebarCounterRegistry`, `DashboardWidgetRegistry`, & `CustomFieldTypeRegistry`
- `ImportAdapterContract` & `LookupReconciliationContract`
- `WorkflowSubjectContract`, `DatabaseInspectorDriverContract`
- `StorageProviderContract`, `FileScannerContract`, `NotificationChannelContract`, `NotificationAudienceExtensionContract`

---

## Kontrol Ekstensi 2-Lapis (11 Ekstensi Bawaan)

Seluruh ekstensi aktif secara default dan dikendalikan melalui dua lapisan (`DEC-05`, `DEC-14`):

1. **Tier 1 — Konfigurasi Deploy (`config/platform.php` + `.env`)**:
   Variabel `EXT_<KEY>_ENABLED=true|false` mengontrol pemuatan migrasi (`database/migrations/extensions/<key>/`), rute, menu sidebar, serta *file manifest*.
2. **Tier 2 — Runtime Feature Flags (`iam_feature_flags`)**:
   Ekstensi yang aktif di Tier 1 dapat diaktifkan/dinonaktifkan secara dinamis per peran, pengguna, atau persentase *rollout* melalui menu **IAM Center → Feature Flags** dan middleware `feature:module.<key>`.

| Kunci Ekstensi | Variabel `.env` | Deskripsi |
| :--- | :--- | :--- |
| `dynamic_forms` | `EXT_DYNAMIC_FORMS_ENABLED` | Studio Form Dinamis ber-versi (`form_versions`), Schema Builder 18+ field, Hybrid Storage |
| `workflow` | `EXT_WORKFLOW_ENABLED` | Mesin workflow polimorfik multi-peran & transisi status |
| `service_catalog` | `EXT_SERVICE_CATALOG_ENABLED` | Katalog layanan & pemetaan SOP opsional |
| `import_export` | `EXT_IMPORT_EXPORT_ENABLED` | `UniversalImportWizard` & `StreamingXlsxWriter` (`O(1)` RAM, anti formula injection) |
| `campaigns` | `EXT_CAMPAIGNS_ENABLED` | Kampanye siaran notifikasi terjadwal lintas kanal |
| `organization_scope` | `EXT_ORGANIZATION_SCOPE_ENABLED` | Struktur unit organisasi & *fail-closed* `HasDataScope` |
| `document_numbering` | `EXT_DOCUMENT_NUMBERING_ENABLED` | Format & sekuens penomoran dokumen atomik |
| `digital_signature` | `EXT_DIGITAL_SIGNATURE_ENABLED` | Tanda tangan digital raster privat (`png`/`webp`, tervalidasi GD) |
| `api_access_keys` | `EXT_API_ACCESS_KEYS_ENABLED` | Manajemen token API Sanctum dengan *scoped abilities* |
| `visitor_analytics` | `EXT_VISITOR_ANALYTICS_ENABLED` | Pelacakan kunjungan asinkron non-blocking |
| `short_urls` | `EXT_SHORT_URLS_ENABLED` | Pemendek URL `/s/{code}` dengan `UrlSafetyValidator` |

---

## Inisialisasi & Provisioning CLI

### 1. Inisialisasi Identitas & Ekstensi Proyek Eksisting (`php artisan platform:init`)

Perintah ini memperbarui identitas aplikasi (`APP_NAME`, `PLATFORM_APP_SLUG`, `APP_TAGLINE`, `APP_URL`) dan seluruh 11 flag `EXT_*_ENABLED` pada `.env` secara aman tanpa menyentuh kredensial database maupun menjalankan migrasi destruktif:

```bash
# Simulasi pratinjau tanpa menulis file
php artisan platform:init \
    --name="Acme Portal" \
    --slug=acme-portal \
    --extensions=dynamic_forms,workflow \
    --dry-run

# Eksekusi non-interaktif
php artisan platform:init \
    --name="Acme Portal" \
    --slug=acme-portal \
    --tagline="Enterprise Application Portal" \
    --url=https://acme.test \
    --extensions=dynamic_forms,workflow \
    --force
```

Dukungan mode interaktif cukup dengan menjalankan `php artisan platform:init`.

### 2. Provisioning Proyek Baru Otomatis (`./scripts/create-project.sh`)

Untuk membuat repositori proyek turunan baru lengkap dengan penyesuaian `composer.json`, `package.json`, `.env`, `config/app.php`, `config/platform.php`, dan integrasi `platform:init`:

```bash
# Simulasi offline (tanpa menyentuh disk, GitHub, maupun jaringan)
./scripts/create-project.sh \
    --dry-run \
    --name="Demo App" \
    --target=/tmp/xproject_cli_dry_run

# Provisioning penuh
./scripts/create-project.sh \
    --name="Acme Portal" \
    --slug=acme-portal \
    --extensions=dynamic_forms,workflow \
    --owner=my-org \
    --visibility=private \
    --target=~/Projects/acme-portal \
    --yes
```

Lihat detail lengkap di [scripts/README.md](scripts/README.md).

---

## Dual-Theme UI Kit & Scheduler Task V.1.0

- **Dual-Theme & 4 Skin**: Mendukung mode terang dan mode gelap bebas *flicker* (`app_theme`) dengan aturan **5 Quad-Ancestor Dark Mode Selectors** (`.dark-mode`, `[data-theme="dark"]`, `[data-bs-theme="dark"]`, `html.dark-mode`, `body.dark-mode`) serta 4 pilihan skin (`blue`, `emerald`, `indigo`, `slate`).
- **App-Shell First & Shimmer**: Komponen halaman Livewire menggunakan `WithProgressiveDeferredLoad` (`$readyToLoad` + `wire:init="loadDataInit"`) dan `<x-custom.shimmer.*>` sehingga *initial shell mount* memenuhi anggaran `<= 5` query ringan.
- **Modular Table & Cross-Page Bulk Action**: Standar `<x-custom.table.*>`, `<x-custom.tabs.scrollable-nav>`, `<x-custom.forms.select2>`, `<x-custom.badge.live-status>`, serta seleksi lintas halaman (*Gmail Exclusion Model*) via `WithBulkAction`.
- **Scheduler Task V.1.0**: Seluruh aksi massal/ekspor/impor berjalan asinkron di belakang `TrackedJob`, `JobProgress`, dan `GlobalSchedulerTaskDock` tanpa memblokir HTTP request Livewire.

---

## Instalasi & Pengembangan Lokal

1. **Pasang dependensi PHP & frontend:**
   ```bash
   composer install
   npm ci
   npm run build
   ```
2. **Siapkan konfigurasi lingkungan:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   php artisan platform:init
   ```
3. **Jalankan migrasi & seeder pada database baru:**
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```
4. **Jalankan layanan pengembangan:**
   ```bash
   php artisan serve
   php artisan queue:work --queue=bulk,exports,notifications,audit,default
   ```

---

## Standar Pengujian Terisolasi & Keamanan Staging

- **Isolasi Database Pengujian**: `phpunit.xml` mengonfigurasi pengujian otomatis secara terisolasi menggunakan `DB_CONNECTION=sqlite` dan `DB_DATABASE=:memory:`.
- **Perlindungan Kredensial & Staging**:
  - Seluruh test wajib menggunakan `DatabaseTransactions` atau `RefreshDatabase` serta akun dummy terisolasi via `User::factory()->create()`.
  - **Dilarang keras** mengubah/mereset password akun pengguna atau admin yang sudah ada di database staging/produksi, dan **dilarang** menjalankan `migrate:fresh`, `migrate:reset`, atau `db:wipe` terhadap database `.env` staging yang berisi data aktif.
  - Pemulihan backup database dibatasi hanya melalui CLI (`php artisan platform:backup-restore <id>`) dengan verifikasi checksum `SHA-256` dan *pre-restore safety snapshot*.

---

## Perintah Artisan & Kualitas Kode

```bash
# Pengujian suite otomatis (SQLite :memory:)
php artisan test

# Pemeriksaan gaya kode PHP (Laravel Pint)
./vendor/bin/pint --test

# Kompilasi aset produksi Vite
npm run build

# Verifikasi integritas rantai HMAC Unified Audit Ledger
php artisan audit:verify-integrity

# Pemulihan backup database terenkripsi (CLI-only)
php artisan platform:backup-restore <backup_id> --dry-run
```

---

## Lisensi

Repositori ini menggunakan lisensi [MIT License](LICENSE).
