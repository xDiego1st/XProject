# Deployment Overview & Production Readiness Audit

## 1. Status Kesiapan Produksi Aktual

> **Verdict Audit Operasional: BELUM SIAP PRODUKSI SEBELUM ITEM `P0` DISELESAIKAN.**
> Meskipun xProject memiliki fondasi operasional unggulan (probe `/up` & `/up/ready`, backup AES-256 + CLI restore, DB Monitor, dan Log Viewer), audit membuktikan adanya beberapa *pre-production blocker* kritis pada keamanan, CSP frontend, jaringan/proxy, dan otomasi DevOps.

---

## 2. Checklist Blocker Produksi (Terverifikasi dari Codebase)

| # | Blocker / Gap | Bukti Aktual | Tindakan Wajib Sebelum Go-Live |
| :---: | :--- | :--- | :--- |
| 1 | **12 Temuan Keamanan Critical** | [Security Audit Findings](../security/audit-findings.md) (`SEC-C01`..`SEC-C12`) | Terapkan seluruh hotfix P0 (IAM authz, `UserController`, `WithSweetAlert`, SSRF `PageDinamisForm`, disk "private", API Notifications). |
| 2 | **CSP Produksi Mematahkan UI Interaktif** | `SecurityHeaders.php:31-32` vs `config/livewire.php:257` (`csp_safe=false`), 55 inline `on*`, `ToastMagic` non-nonce | Aktifkan `livewire.csp_safe`, hapus inline `on*`, patch nonce `ToastMagic`, dan uji browser di `APP_ENV=production`. |
| 3 | **`trustProxies(at: '*')` + Unanchored `trustHosts`** | `bootstrap/app.php:39-51` | Batasi `trustProxies` ke CIDR reverse proxy riil & jangkarkan pola `trustHosts` (hapus `.*\.test`/`localhost` di produksi). |
| 4 | **43 Composer + 19 NPM Security Advisories** | `composer audit` (`laravel/framework 13.39.0`, `symfony/*`), `npm audit` (`form-data`, `axios`, `vite 4.4.11`) | Upgrade ke `laravel/framework >= 13.44.1`, upgrade Vite/PostCSS, hapus paket unused (`laravel-mapku`, `axios`, dll.). |
| 5 | **Skrip `fix-perms-laravel.sh` Berbahaya** | `fix-perms-laravel.sh:16,50,70,188-196` | Mengandung domain `*.pekanbaru.go.id` dan menjalankan `npx rimraf node_modules && npm install && npm run build` di server! **Jangan jalankan di produksi.** |
| 6 | **Seeder Tanpa Guard Produksi** | `DatabaseSeeder.php`, `UsersSeeder.php`, `LetterFormatSeeder.php` | Jangan pernah menjalankan `db:seed` di produksi sebelum guard `app()->isProduction()` ditambahkan. |
| 7 | **Ketiadaan Artefak CI/CD, VCS & Container** | Tidak ada `.git/`, `.gitignore`, `.github/workflows/`, `Dockerfile`/`docker-compose.yml`, `deploy.php`, `pint.json` | Inisialisasi VCS, `.gitignore`, CI pipeline (test + Pint + `composer audit` + `npm run build`), dan resep deployment terstandar. |

---

## 3. Ringkasan Alur Deployment Standar Target (Rekomendasi)

1. **Build Stage (CI / Artifact Builder):** `composer install --no-dev --optimize-autoloader`, `npm ci && npm run build`, verifikasi `composer audit` & `php artisan test`.
2. **Pre-Migration Safety:** ambil snapshot backup PostgreSQL (`pg_dump -Fc` / `backup:run`), verifikasi checksum SHA-256.
3. **Zero-Downtime Release Switch:**
   - `php artisan migrate --force` (tanpa `--seed` di produksi!)
   - `php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan event:cache` *(setelah 2 pemanggilan `env()` luar-config dibersihkan)*
   - `php artisan queue:restart` + restart supervisor worker & Reverb
   - Verifikasi `GET /up` (200) & `GET /up/ready` (200).
4. **PostgreSQL Hardening:** jalankan `REVOKE UPDATE, DELETE ON system_audit_logs FROM app_user;` dan pastikan cron/scheduler membuat partisi bulanan `system_audit_logs_YYYY_MM` sebelum akhir bulan.

---

## 4. Dokumen Terkait
- [Configuration Management](configuration.md)
- [Queue Management](queue-management.md)
- [Backup & Recovery](backup-recovery.md)
- [Security Recommendations](../security/recommendations.md)
