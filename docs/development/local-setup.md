# Local Setup & Project Provisioning Guide

## 1. Prasyarat Sistem (Terverifikasi terhadap Manifest Aktual)
- **PHP:** `^8.3` (workspace terverifikasi berjalan pada **PHP 8.5.13** NTS dengan OPcache; ekstensi wajib: `pdo_pgsql`/`pdo_mysql`/`pdo_sqlite`, `gd`, `fileinfo`, `openssl`, `mbstring`, `zip`, `pcntl`, `posix`).
- **Composer:** v2.x (`composer.json` masih mem-pin `config.platform.php: "8.4.999"`).
- **Node.js & npm:** Node `>= 18` (workspace terverifikasi pada **Node v22.23.1**, **npm 10.9.8**).
- **Database:** PostgreSQL 15+ (direkomendasikan untuk fitur penuh DB Monitor & partisi audit) atau MySQL 8+ / SQLite.
- **Opsional:** Redis (`phpredis`) untuk cache lock, queue worker performa tinggi, dan session; Laravel Herd / Nginx / Valet untuk domain lokal `*.test`.

---

## 2. Instalasi Lokal (Proyek Eksisting)

```bash
# 1. Instal dependensi PHP & Frontend
composer install
npm ci
npm run build

# 2. Siapkan environment & kunci aplikasi
cp .env.example .env
php artisan key:generate

# 3. Inisialisasi identitas aplikasi & ekstensi secara aman (tanpa menyentuh DB)
php artisan platform:init --dry-run --name="Acme Portal" --slug=acme-portal --extensions=all
php artisan platform:init --name="Acme Portal" --slug=acme-portal --extensions=all --force

# 4. Jalankan migrasi & seeder HANYA pada database lokal baru (bukan staging!)
php artisan migrate --seed
php artisan storage:link
```

> **Catatan Konfigurasi Lokal Penting (Terverifikasi):**
> - `config/cache.php` membaca `CACHE_STORE` (standar Laravel 13); pastikan `.env` sinkron dengan `CACHE_STORE` & `SESSION_ENCRYPT=true`.
> - `config/session.php` mengatur `'secure' => env('SESSION_SECURE_COOKIE', str_starts_with((string) env('APP_URL', ''), 'https://'))` — aman untuk HTTP lokal (`http://localhost:8000`) sekaligus otomatis secure pada `https://`.
> - Atur `AUDIT_HMAC_SECRET` terpisah dari `APP_KEY` dan isi `BACKUP_ARCHIVE_PASSWORD` untuk backup terenkripsi.
> - Seluruh **16 ekstensi** (`14` default-aktif termasuk `EXT_WORKFLOW_ENABLED=true` + `2` opt-in `EXT_SSO_OIDC_ENABLED=false` & `EXT_AI_ASSISTANT_ENABLED=false`) didukung oleh `config/platform.php`, `platform:init`, dan `scripts/create-project.sh`.
> - `DatabaseSeeder` memisahkan `SystemBootstrapSeeder` (aman idempoten di produksi) dan `DemoSeeder` (dilewati otomatis di produksi).

---

## 3. Menjalankan Layanan Pengembangan

```bash
# HTTP server (atau gunakan Laravel Herd pada *.test)
php artisan serve

# Queue worker sesuai 9 antrean prioritas (QueueRegistryService::PRIORITY_DEFAULTS)
php artisan queue:work --queue=critical,otp,notifications,exports,imports,bulk,backups,audit,default

# Scheduler lokal (menjalankan 14 task di routes/console.php)
php artisan schedule:work

# WebSocket server (opsional jika BROADCAST_CONNECTION=reverb)
php artisan reverb:start

# Vite HMR
npm run dev
```

---

## 4. Provisioning Proyek Turunan Baru (`./scripts/create-project.sh`)

Skrip 10-tahap `scripts/create-project.sh` (beserta pustaka `scripts/lib/{validation,github,project-identity,identity_replacer.py,dependencies,git}.sh`) mengotomatiskan pembuatan repositori baru dari template xProject:

```bash
# Simulasi offline (tanpa menyentuh disk, GitHub, maupun jaringan)
./scripts/create-project.sh \
    --dry-run \
    --name="Demo App" \
    --slug=demo-app \
    --extensions=dynamic_forms,import_export \
    --target=/tmp/xproject_cli_dry_run

# Provisioning penuh
./scripts/create-project.sh \
    --name="Acme Portal" \
    --slug=acme-portal \
    --tagline="Enterprise Application Portal" \
    --extensions=dynamic_forms,import_export,organization_scope \
    --owner=my-org \
    --visibility=private \
    --target=~/Projects/acme-portal \
    --yes
```

**Catatan Operasional Skrip Provisioning (`ProjectStarter v2.1`):**
- `scripts/lib/identity_replacer.py` menghasilkan `REVERB_APP_KEY` & `REVERB_APP_SECRET` acak kriptografis saat provisioning (dan mendukung seluruh 16 ekstensi modular).
- Hindari memakai flag `--resume` pada folder eksisting non-Laravel karena `scripts/lib/github.sh` menjalankan `rm -rf "$dest_dir"` bila `composer.json` tidak ditemukan.

---

## 5. Pengujian & Kualitas Kode

```bash
# Jalankan test suite pada SQLite :memory: (tanpa mengubah riwayat/cache)
php artisan test --do-not-record-test-run-history --compact

# Cek gaya kode PSR-12 / Laravel Pint & Strict CSP
./vendor/bin/pint --test
php artisan csp:refactor --dry-run
php artisan platform:doctor --json

# Verifikasi rantai integritas HMAC Unified Audit Ledger
php artisan audit:verify-integrity
```

*(Seluruh test suite berjalan terisolasi pada SQLite `:memory:` menggunakan `UsesIsolatedStoragePath` dan `User::factory()->create()`, tanpa menyentuh `storage/` riil maupun database PostgreSQL lokal.)*

---

## 6. Dokumen Terkait
- [Getting Started](getting-started.md)
- [Configuration Operations](../operations/configuration.md)
- [Troubleshooting](troubleshooting.md)
