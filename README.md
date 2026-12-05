<div align="center">

<img src="docs/assets/banner/github-banner.svg" alt="ProjectStarter v2.1 (xProject) Banner" width="100%">

<br><br>

<h1>ProjectStarter v2.1 (xProject)</h1>

<p><strong>Enterprise Application Platform Foundation</strong> — Fondasi Laravel 13 + Livewire 4 modular yang bersih, aman, teruji, dan siap pakai untuk membangun aplikasi skala enterprise.</p>

<p>
  <img src="https://img.shields.io/badge/PHP-8.5%20(%5E8.3)-777BB4?style=flat-square&logo=php&logoColor=white" alt="PHP 8.5 (^8.3)">
  <img src="https://img.shields.io/badge/Laravel-13.45-FF2D20?style=flat-square&logo=laravel&logoColor=white" alt="Laravel 13.45">
  <img src="https://img.shields.io/badge/Livewire-4.4.8-FB70A9?style=flat-square&logo=livewire&logoColor=white" alt="Livewire 4.4.8">
  <img src="https://img.shields.io/badge/Vite-8.4.1-646CFF?style=flat-square&logo=vite&logoColor=white" alt="Vite 8.4.1">
  <img src="https://img.shields.io/badge/Database-PostgreSQL%20%7C%20MySQL%20%7C%20SQLite-336791?style=flat-square&logo=postgresql&logoColor=white" alt="PostgreSQL | MySQL | SQLite">
  <img src="https://img.shields.io/badge/Tests-616%20passing-22C55E?style=flat-square&logo=phpunit&logoColor=white" alt="Tests 616 passing">
  <img src="https://img.shields.io/badge/License-MIT-0EA5E9?style=flat-square" alt="License: MIT">
  <img src="https://img.shields.io/github/last-commit/xDiego1st/XProject?style=flat-square" alt="Last Commit">
  <img src="https://img.shields.io/github/stars/xDiego1st/XProject?style=flat-square" alt="GitHub Stars">
</p>

<p>
  <a href="#sorotan-utama">Sorotan Utama</a> •
  <a href="#tangkapan-layar">Tangkapan Layar</a> •
  <a href="#arsitektur-modular-4-lapisan">Arsitektur</a> •
  <a href="#kontrol-ekstensi-2-lapis-16-ekstensi-bawaan">16 Ekstensi</a> •
  <a href="#instalasi--pengembangan-lokal">Instalasi</a> •
  <a href="#pengujian-kualitas--snapshot-performa">Kualitas</a> •
  <a href="#peta-dokumentasi">Dokumentasi</a>
</p>

</div>

---

## Sorotan Utama

<table>
  <tr>
    <td width="33%" valign="top">
      <h3>🛡️ Unified IAM &amp; Governance</h3>
      <p>Skala hirarki peran <code>0–100</code>, <code>UnifiedAuthorizationService</code>, 31 Policy teruji, Sudo Mode, serta kontrol Feature Flag per peran, pengguna, atau persentase <em>rollout</em>.</p>
    </td>
    <td width="33%" valign="top">
      <h3>🧾 Append-Only Audit Ledger</h3>
      <p>Pencatatan <code>system_audit_logs</code> berantai <strong>HMAC-SHA-256</strong>, redaksi PII otomatis, Correlation ID lintas request, partisi bulanan PostgreSQL, dan perintah verifikasi integritas.</p>
    </td>
    <td width="33%" valign="top">
      <h3>⚙️ Scheduler Task V.1.0</h3>
      <p>Eksekusi asinkron untuk bulk action (<em>Gmail Exclusion Model</em>), ekspor, dan impor melalui <code>TrackedJob</code>, <code>JobProgress</code>, <code>GlobalSchedulerTaskDock</code>, serta perlindungan <code>withoutOverlapping</code>.</p>
    </td>
  </tr>
  <tr>
    <td width="33%" valign="top">
      <h3>📋 Dynamic Forms &amp; SOP</h3>
      <p><code>FormBuilderEditor</code> terpadu (18+ tipe field, versioning, Hybrid Storage) dan tata kelola status SOP layanan melalui <code>ServiceStatusManager</code> + <code>WorkflowEngineService</code>.</p>
    </td>
    <td width="33%" valign="top">
      <h3>☁️ Cloud Storage &amp; Media Vault</h3>
      <p>Abstraksi penyimpanan multi-provider (Local, S3/MinIO/R2, Google Drive), Private Media Vault dengan <code>PathJail</code>, <code>MediaPolicy</code>, Signed URL sementara, dan aturan retensi/karantina.</p>
    </td>
    <td width="33%" valign="top">
      <h3>🔔 Notifikasi Multi-Kanal</h3>
      <p><code>NotificationOrchestrator</code> untuk kanal In-App, Email, WhatsApp (WAKU), dan pembaruan real-time berbasis Laravel Reverb + Echo dengan template yang dapat dikonfigurasi.</p>
    </td>
  </tr>
  <tr>
    <td width="33%" valign="top">
      <h3>🌓 Dual-Theme &amp; App-Shell First</h3>
      <p>Mode Terang &amp; Gelap (5 Quad-Ancestor Dark Mode Selectors + 4 skin), progressive shimmer (<code>WithProgressiveDeferredLoad</code>), dan layout responsif teruji pada <code>320px–1440px</code>.</p>
    </td>
    <td width="33%" valign="top">
      <h3>🌐 Lokalisasi Penuh ID / EN</h3>
      <p>Dukungan dwibahasa Bahasa Indonesia &amp; Inggris untuk navigasi, tabel, validasi, SweetAlert2, dan ToastMagic dengan pengujian paritas kunci otomatis (<code>TranslationKeyParityTest</code>).</p>
    </td>
    <td width="33%" valign="top">
      <h3>🔒 Strict CSP &amp; Security Center</h3>
      <p>Livewire <code>csp_safe=true</code> dengan <code>@nonce</code>, IP Firewall, 18 aturan <code>SecurityPolicyEnforcer</code>, SHA-384 SRI pada aset CDN, serta audit 0 kerentanan Composer &amp; NPM.</p>
    </td>
  </tr>
</table>

---

## Tangkapan Layar

### Antarmuka Utama (Desktop 1440px)

<table>
  <tr>
    <td width="50%" align="center">
      <img src="docs/assets/screenshots/responsive/after-dashboard-1440x900.png" alt="Dashboard Eksekutif xProject" width="100%">
      <br><sub><strong>Dashboard Eksekutif</strong> — Metric cards, widget modular, dan navigasi responsif</sub>
    </td>
    <td width="50%" align="center">
      <img src="docs/assets/screenshots/iam-access-manager.png" alt="Unified IAM Access Manager" width="100%">
      <br><sub><strong>Unified IAM Center</strong> — Matriks hak akses, peran berhirarki, dan feature flags</sub>
    </td>
  </tr>
  <tr>
    <td width="50%" align="center">
      <img src="docs/assets/screenshots/dynamic-form-builder.png" alt="Dynamic Form Builder Studio" width="100%">
      <br><sub><strong>Dynamic Form Builder Studio</strong> — Skema formulir dinamis &amp; tata kelola SOP</sub>
    </td>
    <td width="50%" align="center">
      <img src="docs/assets/screenshots/security-center.png" alt="Security Center" width="100%">
      <br><sub><strong>Security Center</strong> — Firewall IP, kebijakan keamanan, dan pemantauan ancaman</sub>
    </td>
  </tr>
  <tr>
    <td width="50%" align="center">
      <img src="docs/assets/screenshots/user-management.png" alt="Manajemen Pengguna" width="100%">
      <br><sub><strong>Manajemen Pengguna</strong> — Tabel modular, filter Select2, dan bulk action lintas halaman</sub>
    </td>
    <td width="50%" align="center">
      <img src="docs/assets/screenshots/system-overview.png" alt="System Overview" width="100%">
      <br><sub><strong>System Center</strong> — Pemantauan kesehatan platform, queue, backup, dan database</sub>
    </td>
  </tr>
</table>

### Mode Gelap &amp; Responsivitas Mobile (Terverifikasi 320px)

<table>
  <tr>
    <td width="33%" align="center">
      <img src="docs/assets/screenshots/responsive/after-dark-swal-toast-320x568.png" alt="Dark Mode dengan SweetAlert2 dan ToastMagic (320px)" width="100%">
      <br><sub><strong>Dark Mode + SweetAlert2 &amp; ToastMagic</strong> (320px)</sub>
    </td>
    <td width="33%" align="center">
      <img src="docs/assets/screenshots/responsive/after-dashboard-320x568.png" alt="Dashboard Mobile 320px" width="100%">
      <br><sub><strong>Dashboard Mobile</strong> (320px, 0 horizontal overflow)</sub>
    </td>
    <td width="33%" align="center">
      <img src="docs/assets/screenshots/responsive/after-users-320x568.png" alt="Manajemen Pengguna Mobile 320px" width="100%">
      <br><sub><strong>Manajemen Pengguna Mobile</strong> (320px)</sub>
    </td>
  </tr>
</table>

<details>
  <summary><strong>📸 Lihat lebih banyak tangkapan layar (Login, Portal Publik, IAM Simulator, Profil, WhatsApp &amp; Laporan Mobile)</strong></summary>
  <br>
  <table>
    <tr>
      <td width="50%" align="center">
        <img src="docs/assets/screenshots/login.png" alt="Halaman Login" width="100%">
        <br><sub><strong>Halaman Masuk</strong> — Tema terang/gelap &amp; pergantian bahasa ID/EN</sub>
      </td>
      <td width="50%" align="center">
        <img src="docs/assets/screenshots/public-portal.png" alt="Portal Layanan Publik" width="100%">
        <br><sub><strong>Portal Layanan Publik</strong> — Katalog layanan &amp; formulir publik</sub>
      </td>
    </tr>
    <tr>
      <td width="50%" align="center">
        <img src="docs/assets/screenshots/iam-simulator.png" alt="IAM Access Simulator" width="100%">
        <br><sub><strong>IAM Access Simulator</strong> — Simulasi evaluasi izin lintas peran &amp; override</sub>
      </td>
      <td width="50%" align="center">
        <img src="docs/assets/screenshots/profile-settings.png" alt="Pengaturan Profil & Keamanan Akun" width="100%">
        <br><sub><strong>Pengaturan Profil</strong> — Manajemen sesi, 2FA/OTP, dan preferensi pengguna</sub>
      </td>
    </tr>
    <tr>
      <td width="50%" align="center">
        <img src="docs/assets/screenshots/whatsapp-templates.png" alt="Template Notifikasi WhatsApp" width="100%">
        <br><sub><strong>Template Notifikasi WhatsApp</strong> — Manajemen template gateway WAKU</sub>
      </td>
      <td width="50%" align="center">
        <img src="docs/assets/screenshots/responsive/after-login-320x568.png" alt="Login Mobile 320px" width="48%">
        <img src="docs/assets/screenshots/responsive/after-reports-320x568-full.png" alt="Laporan Mobile 320px" width="48%">
        <br><sub><strong>Tampilan Mobile 320px</strong> — Login &amp; Laporan Responsif</sub>
      </td>
    </tr>
  </table>
</details>

---

## Technology Stack

Seluruh versi di bawah ini diverifikasi langsung terhadap `composer.lock`, `package.json`, dan runtime lokal:

| Lapisan | Teknologi | Versi Terpasang |
| :--- | :--- | :--- |
| **Runtime** | PHP | `8.5.13` (syarat `^8.3`) |
| **Backend Framework** | Laravel Framework | `13.45.0` |
| **Full-Stack Reactive UI** | Livewire (`csp_safe=true`) &amp; Alpine.js | `4.4.8` |
| **Auth &amp; API** | Laravel Jetstream &amp; Laravel Sanctum | `5.5.3` / `4.3.3` |
| **Real-Time Broadcasting** | Laravel Reverb + Laravel Echo + Pusher JS | `1.12.0` / `2.5.0` / `8.6.0` |
| **IAM &amp; Operations** | Spatie Permission, Spatie Backup, Spatie Media Library | `6.25.0` / `10.3.3` / `11.23.10` |
| **UI Feedback &amp; Components** | SweetAlert2 (`v9.17.2`), ToastMagic (`devrabiul/laravel-toaster-magic`), Select2 | `v9.17.2` / `2.6` / `v4.0.x` |
| **Build &amp; Styling** | Vite, Laravel Vite Plugin, Tailwind CSS, PostCSS | `8.4.1` / `3.2.1` / `3.4.x` / `8.5.x` |
| **Database** | PostgreSQL (utama), MySQL, SQLite (`:memory:` untuk test) | Multi-driver |
| **Quality &amp; Testing** | PHPUnit, Laravel Pint, Laravel Debugbar, Telescope | `13.5.1` / `1.32.1` / `4.4.4` / `5.29.0` |

---

## Arsitektur Modular 4 Lapisan

`ProjectStarter v2.1` menerapkan arsitektur **Modular Monolith 4 Lapisan** dengan batas ketergantungan satu arah (*zero upward imports* dari `Platform` ke `Extensions`/`Modules`, dijaga otomatis oleh `PlatformBoundaryTest` dan `php artisan platform:doctor`):

```mermaid
flowchart LR
    L1["Layer 1: Platform Core<br/>app/Platform/*<br/>Auth, IAM, Audit, Security, System,<br/>TaskQueue, Storage, Notification, UI"]
    L2["Layer 2: Platform Contracts<br/>app/Platform/Contracts/*<br/>19 Active IoC Contracts &amp; Registries"]
    L3["Layer 3: Configurable Extensions<br/>app/Extensions/*<br/>14 Default-On + 2 Opt-In Extensions"]
    L4["Layer 4: Application Modules<br/>app/Modules/*<br/>Domain Bisnis Aplikasi Turunan"]

    L1 --> L2
    L3 --> L2
    L4 --> L2
    L4 -.-> L3
```

```text
app/
├── Platform/              # Layer 1: Platform Core (selalu aktif, 0 upward imports ke Extensions/Modules)
│   ├── Contracts/         # Layer 2: 19 interface kontrak & registry lintas modul
│   ├── Auth/              # Hardened auth guard (timing-safe), OTP challenge, session/token invalidation
│   ├── Iam/               # UnifiedAuthorizationService (skala role 0–100), SudoMode, FeatureFlagService
│   ├── Audit/             # Append-only system_audit_logs (HMAC-SHA-256 chain, PII redaction, Correlation ID)
│   ├── Security/          # IP Firewall, SecurityPolicyEnforcer (18 rules), CSP @nonce, EncryptedFieldService
│   ├── System/            # SystemHealth, Maintenance, LogTail, DB Monitor (PG/MySQL/SQLite), Spatie Backup
│   ├── TaskQueue/         # Scheduler Task V.1.0 (TrackedJob, JobProgress, QueueMonitor, Recovery)
│   ├── Storage/           # CloudStorageManager (Local, S3/MinIO/R2, Google Drive) & Private Media Vault
│   ├── Notification/      # NotificationOrchestrator (In-App, Mail, WAKU WhatsApp, Reverb)
│   ├── Settings/          # TypedWebSettingsRepository, SidebarService, SmartNavigationService
│   └── UI/Traits/         # WithCustomPagination, WithBulkAction, WithTableFilter, WithProgressiveDeferredLoad
├── Extensions/            # Layer 3: 16 Ekstensi Konfigurabel (di-gate oleh config/platform.php)
└── Modules/               # Layer 4: Ruang modul bisnis aplikasi turunan (bersih secara default)
```

---

## Kontrol Ekstensi 2-Lapis (16 Ekstensi Bawaan)

Seluruh ekstensi dikendalikan melalui dua lapisan (`DEC-05`, `DEC-12`, `DEC-13`, `DEC-14`):

1. **Tier 1 — Konfigurasi Deploy (`config/platform.php` + `.env`)**: variabel `EXT_<KEY>_ENABLED=true|false` mengontrol pemuatan migrasi (`database/migrations/extensions/<key>/`), rute, menu sidebar, serta *file manifest*.
2. **Tier 2 — Runtime Feature Flags (`iam_feature_flags`)**: ekstensi aktif dapat diatur per peran, pengguna, atau persentase *rollout* melalui **IAM Center → Feature Flags** dan middleware `feature:module.<key>`.

| Kunci Ekstensi | Variabel `.env` | Default | Deskripsi |
| :--- | :--- | :---: | :--- |
| `dynamic_forms` | `EXT_DYNAMIC_FORMS_ENABLED` | `true` | Studio Form Dinamis ber-versi (`FormBuilderEditor`), 18+ tipe field, Hybrid Storage &amp; SOP status |
| `service_catalog` | `EXT_SERVICE_CATALOG_ENABLED` | `true` | Katalog layanan publik/internal &amp; pemetaan SOP layanan (`ServiceStatusManager`) |
| `import_export` | `EXT_IMPORT_EXPORT_ENABLED` | `true` | `UniversalImportWizard` &amp; `StreamingXlsxWriter` (`O(1)` RAM, anti formula injection) |
| `campaigns` | `EXT_CAMPAIGNS_ENABLED` | `true` | Kampanye siaran notifikasi terjadwal lintas kanal |
| `organization_scope` | `EXT_ORGANIZATION_SCOPE_ENABLED` | `true` | Struktur unit organisasi &amp; *fail-closed* `HasDataScope` |
| `document_numbering` | `EXT_DOCUMENT_NUMBERING_ENABLED` | `true` | Format &amp; sekuens penomoran dokumen atomik |
| `digital_signature` | `EXT_DIGITAL_SIGNATURE_ENABLED` | `true` | Tanda tangan digital raster privat (`png`/`webp`, tervalidasi GD) |
| `api_access_keys` | `EXT_API_ACCESS_KEYS_ENABLED` | `true` | Manajemen token API Sanctum dengan *scoped abilities* |
| `visitor_analytics` | `EXT_VISITOR_ANALYTICS_ENABLED` | `true` | Pelacakan kunjungan asinkron non-blocking dengan pruning terjadwal |
| `short_urls` | `EXT_SHORT_URLS_ENABLED` | `true` | Pemendek URL `/s/{code}` dengan `UrlSafetyValidator` |
| `workflow` | `EXT_WORKFLOW_ENABLED` | `true` | Mesin workflow, transisi status, SLA, dan integrasi SOP (`WorkflowEngineService`) |
| `webhooks` | `EXT_WEBHOOKS_ENABLED` | `true` | Outbound Webhooks Hub dengan penandatanganan payload &amp; retry |
| `document_generation` | `EXT_DOCUMENT_GENERATION_ENABLED` | `true` | Pembuatan dokumen terverifikasi (`/documents/verify/{hash}`) |
| `reporting` | `EXT_REPORTING_ENABLED` | `true` | Declarative Report Builder &amp; Saved Reports |
| `sso_oidc` | `EXT_SSO_OIDC_ENABLED` | `false` *(Opt-in)* | Integrasi Enterprise SSO / OpenID Connect (`DEC-12`) |
| `ai_assistant` | `EXT_AI_ASSISTANT_ENABLED` | `false` *(Opt-in)* | Read-Only AI Diagnostics &amp; Copilot dengan PII Redaction Gateway (`DEC-13`) |

---

## Standar Wajib UI/UX (7-Gate Governance)

Seluruh halaman dan komponen mematuhi standar UI/UX di [AGENTS.md](AGENTS.md) dan [09-Mandatory-UI-UX-And-PRD-Governance-Standard.md](docs/standards/09-Mandatory-UI-UX-And-PRD-Governance-Standard.md):

| Area | Standar Implementasi Terverifikasi |
| :--- | :--- |
| **Konfirmasi &amp; Bulk Action** | 100% menggunakan **SweetAlert2** (`$confirmAction`, `$confirmBulkAction`, `WithSweetAlert`) — `0` `wire:confirm`, `0` native `confirm()`/`alert()`. |
| **Notifikasi Operasional** | 100% menggunakan **ToastMagic** (`$this->alertMessageSuccess/Error/Warning/Info`, `ToastMagic` facade, `window.toastMagic`) dengan perbaikan spesifisitas Dark Mode. |
| **Select &amp; Tombol Clear (`X`)** | Komponen kanonis `<x-custom.forms.select2>` (`data-search="on"`, `allowClear: true`, anti-reopen saat `X` diklik, sinkronisasi `select2:sync-values`). |
| **Modal &amp; Loading States** | Pembukaan modal client-side `0ms`, Dual-Theme `.app-modal-*`, keyboard `ESC`, `dropdownParent`, serta `wire:loading` bertarget spesifik tanpa konflik `.d-flex`. |
| **Dual-Theme &amp; Responsif** | 5 Quad-Ancestor Dark Mode Selectors (`.dark-mode`, `[data-theme="dark"]`, `[data-bs-theme="dark"]`, `html.dark-mode`, `body.dark-mode`), 4 skin, `0` horizontal overflow pada `320px–1440px`. |

---

## Inisialisasi &amp; Provisioning CLI

### 1. Inisialisasi Proyek Eksisting (`php artisan platform:init`)

Memperbarui identitas aplikasi (`APP_NAME`, `PLATFORM_APP_SLUG`, `APP_TAGLINE`, `APP_URL`) dan seluruh 16 flag `EXT_*_ENABLED` di `.env` tanpa menyentuh kredensial database:

```bash
# Simulasi pratinjau tanpa menulis file
php artisan platform:init \
    --name="Acme Portal" \
    --slug=acme-portal \
    --extensions=dynamic_forms,service_catalog,workflow \
    --dry-run

# Eksekusi non-interaktif
php artisan platform:init \
    --name="Acme Portal" \
    --slug=acme-portal \
    --tagline="Enterprise Application Portal" \
    --url=https://acme.test \
    --extensions=dynamic_forms,service_catalog,workflow \
    --force
```

### 2. Provisioning Proyek Turunan Baru (`./scripts/create-project.sh`)

```bash
# Simulasi offline (tanpa menulis disk atau menyentuh jaringan)
./scripts/create-project.sh \
    --dry-run \
    --name="Demo App" \
    --target=/tmp/xproject_cli_dry_run

# Provisioning penuh proyek baru
./scripts/create-project.sh \
    --name="Acme Portal" \
    --slug=acme-portal \
    --extensions=dynamic_forms,service_catalog,workflow \
    --owner=my-org \
    --visibility=private \
    --target=~/Projects/acme-portal \
    --yes
```

Lihat panduan lengkap skrip di [scripts/README.md](scripts/README.md).

---

## Instalasi &amp; Pengembangan Lokal

1. **Clone repository:**
   ```bash
   git clone https://github.com/xDiego1st/XProject.git
   cd XProject
   ```
2. **Pasang dependensi PHP &amp; frontend:**
   ```bash
   composer install
   npm ci
   npm run build
   ```
3. **Siapkan konfigurasi lingkungan:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   php artisan platform:init
   ```
4. **Jalankan migrasi &amp; seeder sistem (wajib &amp; idempoten):**
   ```bash
   php artisan migrate
   php artisan db:seed --class=SystemBootstrapSeeder
   php artisan storage:link
   ```
5. **Opsional — data demo untuk pengembangan lokal saja:**
   > ⚠️ **PERINGATAN:** `DemoSeeder` hanya untuk environment lokal/development dan dilindungi otomatis di produksi. **Jangan** jalankan `DemoSeeder` pada database produksi.
   ```bash
   php artisan db:seed --class=DemoSeeder
   ```
   Akun demo lokal yang dibuat oleh `DemoSeeder`:
   - **Super Admin:** username `superadmin` / email `superadmin@example.com` / password `password`
   - **Admin:** username `admin` / email `admin@example.com` / password `password`
   - **User:** username `user` / email `user@example.com` / password `password`
6. **Jalankan aplikasi &amp; queue worker:**
   ```bash
   php artisan serve
   php artisan queue:work --queue=bulk,exports,notifications,audit,default
   ```

---

## Jalur Upgrade Instalasi Eksisting

Untuk memperbarui instalasi staging/produksi yang sudah memiliki data aktif secara aman (non-destruktif):

```bash
# 1. Buat backup database sebelum upgrade (disarankan)
php artisan backup:run --only-db

# 2. Terapkan migrasi aditif (termasuk indeks komposit hot-path)
php artisan migrate --force

# 3. Sinkronkan data referensi sistem secara idempoten (non-overwriting)
#    JANGAN jalankan DemoSeeder di produksi!
php artisan db:seed --class=SystemBootstrapSeeder --force

# 4. Kompilasi aset produksi & segarkan cache
npm run build
php artisan optimize:clear
php artisan config:cache
```

---

## Pengujian, Kualitas &amp; Snapshot Performa

Pengujian otomatis di `phpunit.xml` berjalan 100% terisolasi pada `DB_CONNECTION=sqlite` (`:memory:`) tanpa pernah menyentuh database lokal atau staging.

### Snapshot Kualitas Terverifikasi (Pasca Engineering Excellence Campaign M0–M12)

| Dimensi Kualitas | Hasil Terverifikasi | Perintah / Bukti |
| :--- | :--- | :--- |
| **Automated Test Suite** | **616 passed, 0 failed, 6 skipped** (`9.408 assertions`) | `php artisan test --compact` |
| **Code Formatting** | **PASS** (`0` file dirty) | `./vendor/bin/pint --test` |
| **Strict CSP Compliance** | **PASS** (`0` pelanggaran) | `php artisan csp:refactor --dry-run` |
| **Platform Health Doctor** | **10 pass, 0 fail** | `php artisan platform:doctor --json` |
| **Dependency Security Audit** | **0 advisories** (Composer) / **0 vulnerabilities** (NPM) | `composer audit --locked` &amp; `npm audit` |
| **Vite Production Bundle** | **`3.64 MB` (`26` file, `0` warning)** — turun **`-54.8%`** dari `8.06 MB` | `npm run build` (`vite v8.4.1`) |
| **Hot-Path Query Reduction** | **`-92.6%`** (`User::highestRoleLevel`), **`-99.5%`** (`StatusRegistry`), **`-69.6%`** (`FormSubmissionService`) | Benchmark SQLite `:memory:` |
| **Documentation Integrity** | **101 dokumen aktif, `0` broken links** | Validasi silang `docs/` |

### Perintah Operasional &amp; Verifikasi Harian

```bash
# Suite pengujian lengkap (SQLite :memory:)
php artisan test --compact

# Pemeriksaan gaya kode PHP (Laravel Pint)
./vendor/bin/pint --test

# Audit Strict CSP (dry-run)
php artisan csp:refactor --dry-run

# Pemeriksaan kesehatan & batas arsitektur platform
php artisan platform:doctor

# Kompilasi aset produksi Vite
npm run build

# Verifikasi integritas rantai HMAC Unified Audit Ledger
php artisan audit:verify-integrity

# Pemulihan backup database terenkripsi (CLI-only, wajib --dry-run dulu)
php artisan platform:backup-restore <backup_id> --dry-run
```

---

## Sorotan Keamanan

- **Otorisasi &amp; Anti-IDOR:** Penegakan `Gate::authorize(...)`, atribut `#[Locked]` Livewire pada properti sensitif, serta scoping `form_id` ketat pada `ServiceStatusManager` dan `FormBuilderEditor`.
- **Anti-ReDoS &amp; Sanitasi XSS:** Validasi pola regex aman (`validateSafeRegexPattern`) pada Form Builder, sanitasi `DOMParser` + fallback URI sanitizer pada `quill-editor.js`, serta strict CSP `@nonce` tanpa handler HTML inline.
- **Hardening Autentikasi &amp; Sesi:** Dummy `Hash::check` untuk mitigasi timing attack pada `AuthenticateAttemptGuard`, `bcrypt.rounds=12`, dan `session.secure` otomatis mengikuti skema `https://` pada `APP_URL`.
- **Supply Chain &amp; CLI Safety:** SHA-384 Subresource Integrity (SRI) pada seluruh aset CDN aktif, pemulihan backup khusus CLI dengan verifikasi `SHA-256`, serta guard `--dry-run`, `--force`, dan proteksi produksi pada perintah CLI destruktif (`storage:purge-quarantine`, `visitors:prune`, `storage:clear`) + `withoutOverlapping()->onOneServer()` di seluruh 14 jadwal `routes/console.php`.

---

## Peta Dokumentasi

Dokumentasi teknis lengkap tersedia mulai dari [docs/README.md](docs/README.md):

| Kategori | Dokumen Utama |
| :--- | :--- |
| **Gambaran Umum** | [Project Overview](docs/overview/project-overview.md) • [Technology Stack](docs/overview/technology-stack.md) • [Glossary](docs/overview/glossary.md) |
| **Arsitektur** | [System Architecture](docs/architecture/system-architecture.md) • [Modular Monolith](docs/architecture/modular-monolith.md) • [Module Architecture](docs/architecture/module-architecture.md) • [Dependency Map](docs/architecture/dependency-map.md) |
| **Modul &amp; Fitur** | [Module Catalog](docs/modules/module-catalog.md) • [Master Feature Inventory](docs/features/feature-inventory.md) • [API Architecture](docs/api/README.md) • [OpenAPI 3.1](docs/api/openapi.yaml) |
| **Database** | [Database Overview](docs/database/README.md) • [Schema &amp; Migrations](docs/database/schema-overview.md) • [ERD](docs/database/entity-relationship.md) • [Table Catalog](docs/database/table-catalog.md) |
| **Keamanan &amp; Kualitas** | [Security Overview](docs/security/security-overview.md) • [Audit Findings](docs/security/audit-findings.md) • [Performance Audit](docs/quality/performance-audit.md) • [Testing Strategy](docs/quality/testing-strategy.md) |
| **Pengembangan &amp; Standar** | [Getting Started](docs/development/getting-started.md) • [Local Setup](docs/development/local-setup.md) • [Coding Conventions](docs/development/coding-conventions.md) • [Mandatory UI/UX Standard](docs/standards/09-Mandatory-UI-UX-And-PRD-Governance-Standard.md) • [Responsive QA Standard](docs/standards/10-Responsive-UI-UX-And-Cross-Viewport-Standard.md) |
| **Operasional &amp; Roadmap** | [Deployment](docs/operations/deployment-overview.md) • [Queue](docs/operations/queue-management.md) • [Scheduling](docs/operations/scheduling.md) • [Backup &amp; Recovery](docs/operations/backup-recovery.md) • [Product Roadmap](docs/roadmap/product-roadmap.md) |

---

## Lisensi

Repositori ini menggunakan lisensi **MIT** (lihat field `"license": "MIT"` pada [composer.json](composer.json)).
