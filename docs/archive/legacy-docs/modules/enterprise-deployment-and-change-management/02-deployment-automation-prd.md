# 02 — PRD System A: Enterprise Laravel Deployment Automation

**Status:** Draft untuk Persetujuan Arsitektur  
**Target Aplikasi:** SIDAK — Sistem Informasi Data Kependudukan Kota Pekanbaru (Laravel 13, Livewire 4, PostgreSQL/PostGIS, Redis, Reverb)  
**Target Eksekusi:** `./deploy.sh production` (dari macOS ke Ubuntu 24.04 LTS)

---

## 1. Executive Summary

System A merancang mekanisme deployment otomatis satu perintah (`./deploy.sh production`) dari mesin macOS developer ke server produksi Ubuntu 24.04 LTS menggunakan Git, SSH, `rsync`, Bash, Composer, NPM/Vite, Laravel Artisan, dan `pg_dump`. Arsitektur ini **mempertahankan struktur direktori existing `/var/www/<domain>/html/`** (DocumentRoot `html/public`) tanpa *release-based symlink*, dengan kompensasi pengamanan ketat berupa *preflight validation*, *external maintenance mode*, backup PostgreSQL otomatis, klasifikasi risiko migrasi, optimasi pasca-deploy, *health check*, dan *Deployment Report*.

---

## 2. Background

Workflow deployment SIDAK saat ini mengandalkan arsip ZIP manual, FileZilla, perintah manual di server (`composer install`/`update`, `npm run build`, `migrate`), serta sinkronisasi SFTP otomatis. Pendekatan ini rentan terhadap *orphan files*, ketidakkonsistenan dependensi, *downtime* tak terkelola, absennya backup sebelum migrasi, dan tidak adanya jejak audit deployment.

---

## 3. Problem Statement

1. File yang dihapus atau diubah namanya di lokal sering tertinggal di server produksi.
2. Folder pengembangan (`.git`, `node_modules`, `.agents`, `.vscode`, `.playwright-mcp`) berisiko ikut terkirim jika tidak disaring ketat.
3. Tidak ada mekanisme *guardrail* untuk migrasi PostgreSQL/PostGIS destruktif atau *table lock* panjang.
4. Tidak ada verifikasi kesehatan aplikasi otomatis pasca-deployment maupun laporan terstruktur yang menghubungkan *commit hash* dengan status produksi.

---

## 4. Objectives

1. Menyediakan deployment satu perintah yang deterministik, idempoten, dan transparan (`./deploy.sh production`).
2. Menjamin kode produksi identik dengan *commit* Git yang telah diverifikasi dan di-push ke remote.
3. Mempertahankan struktur `/var/www/<domain>/html/` agar 100% kompatibel dengan VirtualHost Apache existing.
4. Melindungi data persisten (`.env`, `storage/`, `public/storage`, unggahan warga) dan database PostgreSQL/PostGIS selama proses sinkronisasi dan migrasi.
5. Menghasilkan *Deployment Report* yang dapat diaudit pada setiap eksekusi.

---

## 5. Scope

- Orkestrasi CLI `./deploy.sh <environment> [options]` beserta file konfigurasi per-environment (tanpa kredensial).
- Preflight lokal & remote (Git, SSH, PHP, Composer, disk space, permission, database).
- Strategi *Local Vite Build* dan sinkronisasi `rsync` dengan *allowlist path* dan *exclusion policy*.
- Pengelolaan *maintenance mode* tahan-putus (*external marker* + `php artisan down/up`).
- Analisis risiko migrasi (LOW/MEDIUM/HIGH), *Expand-Migrate-Contract*, dan backup `pg_dump` terverifikasi.
- Tugas pasca-deployment Laravel (cache optimization, restart 11+ queue, Reverb restart, storage link check).
- *Health check* multi-lapis dan *Deployment Report*.

---

## 6. Non-Goals

- Tidak menggunakan arsitektur *release symlink* (`releases/`, `current`, `shared/`) maupun Deployer.
- Tidak menyediakan *auto-provisioning* server (instalasi Apache, PHP, PostgreSQL, Redis dari nol).
- Tidak melakukan `git add`, `git commit`, atau `git push` secara otomatis saat deployment dipanggil.
- Tidak melakukan *auto-rollback* database secara otomatis apabila migrasi terlanjur diterapkan (menggunakan pendekatan *forward-fix*).

---

## 7. Existing Architecture

```mermaid
flowchart LR
    M["MacBook Developer"] -- "ZIP + FileZilla / SFTP Auto-Sync" --> S["/var/www/domain/html/"]
    S -- "Manual SSH: composer, npm, migrate" --> P["Apache + PostgreSQL + Redis"]
```

Kelemahan: tidak ada verifikasi *commit*, tidak ada `--delete` terkontrol, tidak ada *maintenance gate*, tidak ada backup otomatis, tidak ada *health check*.

---

## 8. Proposed Architecture

```mermaid
flowchart TD
    DEV["MacBook Developer: ./deploy.sh production"] --> PRE["1. Local & Remote Preflight<br/>Git Clean + Commit Verified + SSH + Disk + PHP"]
    PRE --> MIG_SCAN["2. Pending Migration & Risk Classifier<br/>LOW / MEDIUM / HIGH Approval Gate"]
    MIG_SCAN --> BUILD["3. Local Frontend Build<br/>npm ci && npm run build -> public/build/"]
    BUILD --> BKP["4. PostgreSQL Backup (pg_dump -Fc)<br/>Outside html/ + Integrity Verify"]
    BKP --> DOWN["5. Maintenance Mode ON<br/>External Marker + php artisan down --retry=60"]
    DOWN --> SYNC["6. Safe rsync to /var/www/domain/html/<br/>--archive --compress --delete + Exclusion Allowlist"]
    SYNC --> COMP["7. Remote Composer<br/>composer install --no-dev --optimize-autoloader"]
    COMP --> MIG["8. Controlled Migration<br/>php artisan migrate --force"]
    MIG --> OPT["9. Laravel Optimization & Workers<br/>optimize + queue:restart + reverb restart"]
    OPT --> UP["10. Maintenance Mode OFF<br/>php artisan up + Remove External Marker"]
    UP --> HC["11. Post-Deploy Health Check<br/>HTTP + Bootstrap + DB + Redis + Queue"]
    HC --> REP["12. Deployment Report & Audit Log"]
```

---

## 9. Functional Requirements

### 9.1 Antarmuka CLI (`./deploy.sh`)
- Target environment: `./deploy.sh production` dan dukungan konfigurasi masa depan `./deploy.sh staging` melalui file konfigurasi terpisah (`deploy/config/production.env.example`, `deploy/config/staging.env.example` — konfigurasi aktual di-ignore Git).
- Opsi yang didukung:
  - `--dry-run` (wajib tersedia; menampilkan simulasi `rsync --itemize-changes` dan rencana migrasi tanpa mengubah server).
  - `--migrate` (default aktif jika ada migrasi terdeteksi dan lulus gerbang risiko).
  - `--no-migrate` (melewati migrasi secara eksplisit).
  - `--skip-build` (melewati `npm ci && npm run build` lokal hanya jika `public/build/manifest.json` sudah ada dan tidak ada perubahan di `resources/` atau `package-lock.json`).
  - `--backup` (default aktif setiap ada migrasi atau saat dipaksa).
  - `--no-backup` (hanya diizinkan bila **tidak ada** pending migration; ditolak keras jika ada migrasi MEDIUM/HIGH).
  - `--verbose` dan `--help`.
- Tidak boleh ada flag `--force-skip-preflight` atau `--ignore-dirty-git` untuk target `production`.

### 9.2 Preflight Checks (20 Pemeriksaan Wajib)
Sebelum menyentuh file produksi, skrip memverifikasi: (1) root proyek (`artisan` & `composer.json`), (2) repositori Git valid, (3) branch sesuai kebijakan (`main`), (4) working tree bersih, (5) tidak ada *uncommitted changes*, (6) tidak ada *staged changes*, (7) tidak ada *untracked files* berisiko, (8) *commit hash* lokal cocok dengan `origin/main`, (9) remote URL terverifikasi, (10) konektivitas SSH & host key valid, (11) target host sesuai konfigurasi, (12) target path masuk *allowlist* (dilarang `/`, `/var/www`, `$HOME`), (13) keberadaan `artisan` & `.env` di remote, (14) kesesuaian versi PHP remote vs `composer.json`, (15) keberadaan Composer remote, (16) sisa ruang disk remote minimal 20% atau >= 2 GB, (17) *write permission* direktori target, (18) konektivitas PostgreSQL & Redis, (19) keberadaan `composer.lock` & `package-lock.json`, (20) kesiapan Node/NPM lokal.

### 9.3 Kebijakan Rsync & Exclusion Policy
- Flag inti: `rsync --archive --compress --delete --itemize-changes --partial --human-readable --exclude-from=deploy/rsync-exclude.txt`.
- Hindari `--delete-excluded` agar file persisten yang dikecualikan (`.env`, `storage/`, `vendor/`) tidak pernah terhapus.
- **Daftar Exclusion Baku:**
  - *Development & IDE:* `.git/`, `.github/`, `.vscode/`, `.idea/`, `.agents/`, `.agent/`, `.playwright-mcp/`, `docs/`, `tests/`, `node_modules/`, `.phpunit.result.cache`, `*.log`, `.DS_Store`, `MASTER_PROMPT_*.md`, `deploy/`.
  - *Persistent Server Files (Dilindungi Penuh):* `.env`, `.env.*`, `storage/`, `public/storage`, `bootstrap/cache/*.php`, `public/maintenance.flag` (marker eksternal).
  - *Remote Dependencies:* `vendor/` (di-install di server via Composer agar ekstensi/biner sesuai Linux Ubuntu 24.04).
- **Wajib Ikut Terkirim:** `public/build/` (hasil Vite *local build*), `composer.json`, `composer.lock`, `app/`, `bootstrap/app.php`, `config/`, `database/`, `resources/`, `routes/`, `artisan`.

### 9.4 Strategi Build Frontend (Local Build vs Remote Build)

| Kriteria | Local Build (MacBook) — **DIREKOMENDASIKAN** | Remote Build (Ubuntu Server) |
| :--- | :--- | :--- |
| Kecepatan & Resource | Sangat cepat di Apple Silicon; 0 beban CPU/RAM di server produksi | Membebani RAM/CPU server produksi (risiko OOM saat *bundling* MapLibre/Turf) |
| Kebutuhan Node.js di Produksi | Tidak wajib memasang Node/NPM di server produksi | Wajib menjaga versi Node 22 & NPM sinkron di produksi |
| Risiko Build Gagal | Gagal sebelum *maintenance mode* aktif (0 *downtime*) | Gagal di tengah *maintenance mode* |
| Transfer File | Hanya mengirim `public/build/` (ringan, beberapa MB) tanpa `node_modules/` | Tidak kirim `public/build/`, tetapi `npm ci` mengunduh ratusan MB di server |

**Keputusan:** Gunakan **Local Build** (`npm ci && npm run build` di macOS), lalu kirim `public/build/` melalui `rsync`. Jangan pernah mengirim `node_modules/`.

### 9.5 Strategi Composer
- Eksekusi di server **setelah** `rsync`: `composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader`.
- **Dilarang keras** menggunakan `composer update` dalam skrip deployment.
- Jalankan `composer validate --no-check-all` saat preflight untuk memastikan `composer.lock` sinkron.

### 9.6 Maintenance Mode Tahan-Putus
- Karena file aplikasi di `html/` diganti langsung, *maintenance mode* tidak boleh hanya mengandalkan kode PHP yang sedang disinkronkan.
- **Mekanisme Ganda:**
  1. Buat file marker statis di luar atau yang dikecualikan `rsync`, misalnya `/var/www/<domain>/maintenance.enable` yang dibaca aturan `mod_rewrite` Apache untuk menyajikan halaman `503 Service Unavailable` statis (`Retry-After: 60`) sebelum menyentuh PHP-FPM/Laravel.
  2. Jalankan `php artisan down --retry=60 --secret="<generated-token>"` agar *CLI/queue* dan *health-check bypass* via *secret cookie* tetap terkoordinasi.
- Gunakan `trap` Bash untuk menangkap sinyal error/interupsi: jika gagal sebelum fase migrasi/sinkronisasi selesai, **jangan** otomatis menjalankan `php artisan up`; cetak instruksi pemulihan eksplisit.

---

## 10. Non-Functional Requirements

- **Durasi Downtime Target:** < 45 detik untuk deployment tanpa migrasi berat (karena *local build* dan backup dilakukan sebelum *maintenance mode* aktif).
- **Idempotensi:** Menjalankan ulang `./deploy.sh production` pada *commit* yang sama tidak menyebabkan korupsi data atau error *symlink*.
- **Transparansi:** Setiap langkah mencetak timestamp, durasi, dan status `[OK]` / `[WARN]` / `[FAIL]`.
- **Portabilitas:** Kompatibel dengan Bash/Zsh macOS (memperhatikan perbedaan BSD `rsync`/`sed` vs GNU `rsync`; rekomendasikan Homebrew `rsync` 3.x).

---

## 11. Technical Requirements

- **Mesin Lokal (macOS):** Git >= 2.40, OpenSSH, `rsync` >= 3.2 (via Homebrew disarankan), Node.js 22.x, NPM 10.x, PHP 8.3–8.5.
- **Server Produksi (Ubuntu 24.04 LTS):** Apache 2.4 (`mod_rewrite`), PHP 8.4/8.5 CLI & FPM (harus seragam dengan `composer.json`), Composer 2.x, PostgreSQL 16+ dengan PostGIS, `pg_dump`/`pg_restore`, Redis, Supervisor/`systemd` untuk Queue Workers & Reverb.
- **Struktur Direktori Server:**
  - Aplikasi aktif: `/var/www/<domain>/html/` (DocumentRoot: `html/public`) — **dipertahankan**.
  - Direktori operasional di luar `html/`: `/var/backups/sidak/db/`, `/var/log/sidak-deploy/`, `/var/www/<domain>/maintenance.enable`.

---

## 12. Security Requirements

- Gunakan *dedicated deployment user* non-root (misal `deploy`) yang tergabung dalam grup `www-data`.
- Autentikasi SSH wajib berbasis *SSH key* (`ed25519`), dengan `StrictHostKeyChecking=yes` (verifikasi *host key*).
- Hak `sudo` dibatasi (*restricted sudoers*) hanya untuk perintah spesifik (`supervisorctl restart sidak-worker:*`, `systemctl reload php8.4-fpm`, `systemctl restart sidak-reverb`).
- **Dilarang keras** `chmod -R 777`; gunakan `755` untuk direktori, `644` untuk file, dan `775` dengan `setgid` pada `storage/` dan `bootstrap/cache/`.
- Tidak ada password, token, atau private key di dalam `deploy.sh` maupun repositori Git.

---

## 13. Database Requirements (PostgreSQL, PostGIS & Migration Safety)

### 13.1 Larangan Mutlak
Dilarang keras mengeksekusi `migrate:fresh`, `migrate:refresh`, `db:wipe`, atau `migrate:reset` pada skrip deployment. Hanya `php artisan migrate --force` yang diizinkan.

### 13.2 Klasifikasi Risiko Migrasi
Analisis dilakukan dengan **kombinasi AST/parser PHP (bukan sekadar grep kata kunci)** + inspeksi *raw SQL* (`DB::statement`, `DB::unprepared`):

| Tingkat Risiko | Pola Operasi | Kebijakan Eksekusi |
| :---: | :--- | :--- |
| **LOW** | `Schema::create`, tambah kolom `nullable`, tabel pivot, index ringan (`CONCURRENTLY`), komentar | Aman otomatis setelah backup standar |
| **MEDIUM** | Tambah `foreign` key, kolom `NOT NULL` dengan default, ubah default, *constraint*, backfill kecil | Wajib backup terverifikasi + konfirmasi ringkas |
| **HIGH** | `drop`, `dropColumn`, ubah tipe data kolom, `truncate`, mass `delete`, *raw SQL* destruktif, perubahan fungsi PostGIS MVT atau *Materialized View* besar, operasi berpotensi `ACCESS EXCLUSIVE LOCK` panjang | **Blokir otomatis**; wajib backup penuh + persetujuan eksplisit (ketik frasa konfirmasi) + verifikasi rencana *Expand-Migrate-Contract* |

### 13.3 Pertimbangan Khusus PostgreSQL & PostGIS SIDAK
1. **Transactional DDL & `CREATE INDEX CONCURRENTLY`:** Migrasi SIDAK menggunakan `CREATE INDEX CONCURRENTLY` (misal `2026_11_25_100000_optimize_slow_queries_concurrent_indexes.php`). Operasi ini **wajib** mendeklarasikan `public $withinTransaction = false;` pada kelas migrasi Laravel.
2. **PostGIS & MVT:** Perubahan fungsi `ST_AsMVT` / geometri harus kompatibel dengan kolom `geom` dan `geom_simplified` yang aktif.
3. **Materialized View:** Refresh MV (`mv:refresh data-warga-pku --concurrently`) membutuhkan *unique index* agar non-blocking.
4. **Pola Expand-Migrate-Contract:** Setiap perubahan skema destruktif (rename/drop kolom) wajib dibagi menjadi 3 rilis terpisah: (1) *Expand* (tambah kolom baru nullable + dual-write), (2) *Migrate* (backfill data + validasi), (3) *Contract* (hapus kolom lama setelah kode produksi tidak lagi membacanya).

### 13.4 Backup PostgreSQL (`pg_dump`)
- Perintah: `pg_dump --format=custom --compress=9 --no-owner --no-privileges --file=/var/backups/sidak/db/sidak_<timestamp>_<shortsha>.dump <dbname>`.
- Verifikasi integritas wajib: `pg_restore --list <file.dump> > /dev/null` (jangan anggap sukses hanya karena file > 0 byte).
- Retensi lokal 14 hari + sinkronisasi *off-server* (S3/Cloud Storage via kebijakan backup existing).
- Pemulihan migrasi gagal menggunakan **forward-fix** (migrasi perbaikan baru), bukan *auto-restore* destruktif.

---

## 14. Workflow

Urutan eksekusi final `./deploy.sh production`:
1. Parse argumen & muat konfigurasi environment.
2. Preflight lokal (Git clean, branch, commit sync dengan remote, lock file).
3. Preflight remote (SSH, target path allowlist, PHP/Composer, disk, permission, DB).
4. Deteksi *pending migrations* & cetak laporan klasifikasi risiko (`MIGRATION REVIEW`). Minta persetujuan eksplisit jika MEDIUM/HIGH.
5. Jalankan `npm ci && npm run build` di macOS (kecuali `--skip-build` valid).
6. Jalankan `rsync --dry-run` dan tampilkan ringkasan file tambah/ubah/hapus.
7. Jalankan backup PostgreSQL (`pg_dump -Fc`) di luar `html/` dan verifikasi dengan `pg_restore --list`.
8. Aktifkan *Maintenance Mode* (marker Apache + `php artisan down --retry=60 --secret=...`).
9. Eksekusi `rsync` ke `/var/www/<domain>/html/`.
10. Jalankan `composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader`.
11. Jalankan `php artisan migrate --force` (jika diaktifkan).
12. Jalankan tugas pasca-deployment: `php artisan optimize:clear && php artisan optimize`, verifikasi `public/storage` symlink, `php artisan queue:restart` (seluruh 11+ kanal antrean), restart Reverb bila aktif, dan cek status cron scheduler.
13. Nonaktifkan *Maintenance Mode* (`php artisan up` + hapus marker Apache).
14. Jalankan *Health Check* (HTTP 200, bootstrap Laravel, DB ping, Redis ping, queue heartbeat).
15. Tulis dan tampilkan *Deployment Report*.

---

## 15. Sequence Diagrams

Lihat diagram urutan terpadu antar-sistem pada [04-integrated-workflow.md](04-integrated-workflow.md). Diagram khusus orkestrasi deployment:

```mermaid
sequenceDiagram
    actor Dev as Developer (macOS)
    participant Script as deploy.sh
    participant Git as Git Remote
    participant Srv as Ubuntu Server (html/)
    participant DB as PostgreSQL/PostGIS

    Dev->>Script: ./deploy.sh production
    Script->>Git: Verify HEAD == origin/main
    Script->>Srv: SSH Preflight (disk, PHP, path allowlist)
    Script->>Srv: Check pending migrations & classify risk
    alt HIGH Risk Migration
        Script-->>Dev: Show MIGRATION REVIEW & ask explicit approval
        Dev-->>Script: Confirm approval
    end
    Script->>Script: Local npm ci && npm run build
    Script->>DB: pg_dump -Fc -> /var/backups/sidak/db/ + pg_restore --list
    Script->>Srv: Enable Apache maintenance marker + artisan down
    Script->>Srv: rsync --archive --compress --delete (exclude persistent)
    Script->>Srv: composer install --no-dev --optimize-autoloader
    Script->>DB: php artisan migrate --force
    Script->>Srv: artisan optimize + queue:restart + reverb restart
    Script->>Srv: artisan up + remove maintenance marker
    Script->>Srv: Health Check (HTTP, DB, Redis, Queue)
    Script-->>Dev: Print & save Deployment Report
```

---

## 16. Failure Scenarios

Rincian lengkap 15 skenario kegagalan (SSH, rsync, wrong destination, disk full, permission denied, Composer, NPM build, migration, DB unavailable, cache, queue restart, health check, server disconnect, process termination, maintenance stuck) didokumentasikan pada [05-security-and-recovery.md](05-security-and-recovery.md#4-matriks-skenario-kegagalan-deployment-15-skenario).

---

## 17. Recovery Strategy

- **Gagal sebelum rsync:** Tidak ada perubahan di produksi; hentikan skrip dengan aman.
- **Gagal saat/setelah rsync (sebelum migrasi):** Pertahankan *maintenance mode*, perbaiki penyebab atau lakukan *re-deploy* dari *commit hash* terakhir yang diketahui sehat (`git checkout <last-known-good-sha>` ke direktori sementara lalu `rsync`).
- **Gagal saat migrasi:** Pertahankan *maintenance mode*, periksa tabel `migrations` dan log PostgreSQL, terapkan *forward-fix* (atau *restore* manual teruji bila terjadi korupsi berat sebelum aplikasi dibuka kembali).

---

## 18. Logging & Monitoring

- Log lokal: `.deploy-logs/<deployment-id>.log` (di-ignore Git).
- Log server: `/var/log/sidak-deploy/deployments.jsonl` (format JSON Lines untuk audit jangka panjang).
- **Contoh Output Terminal Deployment Report:**

```text
========================================================================
 SIDAK ENTERPRISE DEPLOYMENT REPORT
========================================================================
 Deployment ID   : DEP-20261126-143012-4ea015f
 Timestamp       : 2026-11-26 14:30:12 WIB (Duration: 38s)
 Target          : production (surveyor.pekanbaru.go.id)
 Path            : /var/www/surveyor.pekanbaru.go.id/html
 Branch / Commit : main @ 4ea015f
------------------------------------------------------------------------
 Rsync Summary   : 14 updated, 3 added, 1 deleted (0 persistent touched)
 Frontend Build  : OK (Local Vite build -> public/build/)
 Composer        : OK (--no-dev --optimize-autoloader)
 DB Backup       : OK (/var/backups/sidak/db/sidak_20261126_4ea015f.dump)
 Migrations      : OK (2 executed, Risk: LOW)
 Optimization    : OK (config, route, view, event cached)
 Queue & Reverb  : OK (queue:restart signaled; reverb active)
 Health Check    : PASS (HTTP 200, DB OK, Redis OK, Storage Link OK)
------------------------------------------------------------------------
 FINAL STATUS    : SUCCESS
========================================================================
```

---

## 19. Acceptance Criteria

Mengacu pada daftar lengkap di [06-implementation-roadmap.md](06-implementation-roadmap.md#acceptance-criteria-sistem-a--deployment).

---

## 20. Testing Strategy

1. **Unit/Shell Testing:** Uji parser argumen, *path allowlist validator*, dan *migration risk classifier* menggunakan BATS (*Bash Automated Testing System*) atau PHPUnit untuk analyzer PHP.
2. **Dry-Run Testing:** Wajib lulus `./deploy.sh production --dry-run` tanpa kesalahan sintaks maupun *false-positive* penghapusan file persisten.
3. **Staging Simulation:** Uji end-to-end pada server staging (atau kontainer Ubuntu 24.04 + Apache + PostgreSQL/PostGIS lokal) termasuk simulasi putus SSH dan pemulihan *maintenance mode*.

---

## 21. Rollout Strategy

Rollout bertahap: (1) validasi SSH & *dry-run* read-only → (2) uji pada staging/sandbox → (3) deployment produksi pertama pada jam sepi (*maintenance window*) dengan pemantauan manual penuh → (4) operasionalisasi rutin.

---

## 22. Implementation Phases

Tercakup dalam **Phase 1, 3, 4, 5, 6, dan 7** pada [06-implementation-roadmap.md](06-implementation-roadmap.md).

---

## 23. Risks & Mitigations

Lihat *Threat Model* lengkap pada [05-security-and-recovery.md](05-security-and-recovery.md#2-threat-model-terpadu).

---

## 24. Open Questions

Lihat daftar pertanyaan terbuka pada [07-technical-decisions.md](07-technical-decisions.md#pertanyaan-terbuka-yang-membutuhkan-persetujuan-developer).

---

## 25. Future Enhancements

- Integrasi notifikasi *Deployment Report* otomatis ke WhatsApp Gateway (`WAKU`) atau Telegram tim teknis.
- *Automated canary health endpoint* (`/api/health/internal` dengan token terpisah) yang memeriksa konektivitas PostgreSQL, PostGIS, Redis, Reverb, dan *lag* Materialized View.
- Integrasi GitHub Actions *read-only CI* (PHPUnit + Pint + Secret Scan) sebagai prasyarat status hijau sebelum `./deploy.sh production` mengizinkan deployment.
