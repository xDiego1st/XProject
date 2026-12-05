# 01 — Audit Kondisi Existing & Penemuan Repositori (SIDAK)

**Tanggal Audit:** 26 November 2026  
**Metode:** Inspeksi *read-only* terhadap kode sumber, konfigurasi, *lock files*, histori Git, dan dokumentasi repositori tanpa membaca atau mengekspos nilai rahasia dari `.env`.

---

## 1. Fakta Terverifikasi (Verified Facts)

### 1.1 Runtime & Tooling Lokal (macOS)

| Komponen | Versi Terverifikasi | Sumber Verifikasi |
| :--- | :--- | :--- |
| **PHP (CLI)** | `8.5.13` (Herd) | `php -v` |
| **PHP Constraint (`composer.json`)** | `^8.3` (`config.platform.php: 8.4.999`) | `composer.json` |
| **Laravel Framework** | `13.43.0` (`^13.0`) | `php artisan --version`, `composer.json` |
| **Livewire** | `^4.0` | `composer.json` |
| **Composer** | `2.9.5` | `composer --version` |
| **Node.js** | `v22.23.1` | `node -v` |
| **NPM** | `10.9.8` | `npm -v` |
| **Frontend Build System** | Vite `^4.0.0`, `laravel-vite-plugin ^0.8.0`, Tailwind CSS `^3.1.0`, PostCSS, Autoprefixer | `package.json`, `vite.config.js` |
| **Git** | `2.49.0` | `git --version` |
| **Testing Framework** | PHPUnit `^13.4` (`phpunit.xml`, `tests/Unit`, `tests/Feature`) | `composer.json`, `phpunit.xml` |
| **Code Formatter** | Laravel Pint `^1.0` | `composer.json` |

### 1.2 Database, Spasial, Cache, Queue, & Realtime

| Komponen | Implementasi Terverifikasi | Sumber Verifikasi |
| :--- | :--- | :--- |
| **Database Utama** | PostgreSQL (`pgsql`) dengan ekstensi **PostGIS** (`geometry`, `ST_TileEnvelope`, `ST_Transform`, `ST_AsMVT`, `ST_AsMVTGeom`, `ST_Intersects`) serta **Materialized Views** (`mv:refresh data-warga-pku --concurrently`) | `.env.example`, `config/database.php`, `database/migrations/`, `routes/console.php` |
| **Jumlah Migrasi** | `137` file migrasi (terbagi dalam 7 subfolder domain: `01_core` s.d. `07_population_hub`, ditambah 20 file migrasi terbaru di root `database/migrations/`) | `find database/migrations -name "*.php"` |
| **Cache & Queue** | Redis (`CACHE_DRIVER=redis`, `QUEUE_CONNECTION=redis`), mendukung 11+ kanal antrean dinamis (`bulk`, `exports`, `notifications`, `opd-sync`, `opd-callback`, `backup`, `backups`, `cloud-storage`, `anomaly`, `audit-logs`, `default`, plus `config/job-registry.php`) | `config/queue.php`, `.env.example` |
| **Session** | Database (`SESSION_DRIVER=database`) | `.env.example` |
| **Broadcasting / Realtime** | Laravel Reverb (`laravel/reverb ^1.11`), Laravel Echo (`^2.5.0`), Pusher JS (`^8.6.0`) | `composer.json`, `package.json`, `config/broadcasting.php` |
| **Laravel Horizon** | **Tidak digunakan** (tidak terpasang di `composer.json`) | `composer.json` |
| **Scheduler (`routes/console.php`)** | 6 jadwal aktif dengan `withoutOverlapping()` dan `onOneServer()`: `sidak:ai-proactive-briefing`, `notifications:dispatch-scheduled-campaigns`, `db:monitor-snapshot`, `db:prune-slow-queries`, `mv:refresh data-warga-pku --concurrently`, `scheduler-tasks:reconcile` | `routes/console.php` |
| **Storage & Media** | Local `public` disk (`storage/app/public` → `public/storage`), S3/MinIO, Google Drive/Cloud Storage, Spatie Media Library `^11.17`, disk khusus `uploads`, `signatures`, `file_excel` | `config/filesystems.php`, `composer.json` |
| **Backup Existing** | `spatie/laravel-backup ^10.3` (`config/backup.php`) + Artisan `DailyCloudBackupCommand` | `composer.json`, `config/backup.php`, `app/Console/Commands/` |
| **PII Encryption** | Enkripsi 4 domain khusus (NIK & KK: AES-256-GCM + HMAC-SHA-256 Blind Index) | `.env.example`, `tests/Unit/Population/PiiCryptoServiceTest.php` |

### 1.3 Status Repositori Git & Konfigurasi Existing

| Aspek | Kondisi Saat Audit |
| :--- | :--- |
| **Branch Aktif** | `main` (HEAD: `4ea015f`) |
| **Git Remote & Upstream** | **Belum dikonfigurasi** (`git remote -v` kosong; tidak ada upstream tracking branch) |
| **Working Tree** | `M .gitignore` (menambah `.vscode/sftp.json`), `M .vscode/sftp.json` (masih dilacak Git), `D README.md`, `?? MASTER_PROMPT_ENTERPRISE_DEPLOYMENT_CHANGE_MANAGEMENT_README.md` |
| **Histori Commit Terakhir** | Campuran antara *Conventional Commits* (`feat(spatial): ...`, `fix(whatsapp-templates): ...`) dan pesan generik (`Update` muncul 4 kali dalam 10 commit terakhir) |
| **Lock Files** | `composer.lock` dan `package-lock.json` keduanya tersedia dan aktif |
| **File Tata Kelola** | `AGENTS.md` (ada), `.agents/rules/` (ada, 5 kategori domain), `.agents/skills/` (ada), `LICENSE` (MIT, copyright masih tertulis *ProjectStarter Contributors*) |
| **File yang Belum Ada** | `CHANGELOG.md`, `CONTRIBUTING.md`, `GEMINI.md`, `.agents/workflows/`, `.github/workflows/`, `deploy.sh`, `deploy.php`, `scripts/` |
| **Package Deployment di `require-dev`** | `deployer/deployer ^7.5` terpasang di `composer.json`, namun tidak digunakan (tidak ada `deploy.php`) dan tidak sejalan dengan keputusan arsitektur direct-to-`html/` |

### 1.4 Identitas Repositori & Aset Visual

- **Identitas Aktual Aplikasi:** **SIDAK — Sistem Informasi Data Kependudukan Kota Pekanbaru** (`APP_NAME="SIDAK"`, `APP_TAGLINE="Sistem Informasi Data Kependudukan Kota Pekanbaru"`).
- **Ketidaksesuaian Identitas Legacy:** `composer.json` (`name: "laravel/starter-kit"`), `package.json` (`name: "starter-kit-laravel"`), `docs/README.md` (masih merujuk *PATEN / ProjectStarter*), `docs/assets/logo/logo.svg` (*ProjectStarter*), dan `docs/assets/banner/github-banner.svg` (*ProjectStarter*) masih membawa sisa metadata *starter kit* lama.
- **Aset Visual Aplikasi:** Folder `public/images/` menyimpan logo dan aset aktual aplikasi (`logo-dark.png`, `logo2x.png`, `KominfoLogo.png`, dll.), sedangkan `docs/assets/screenshots/` berisi 11 tangkapan layar antarmuka generik *starter kit* yang tidak diverifikasi bebas metadata lama.

---

## 2. Implementasi Existing (Existing Implementation)

1. **Workflow Deployment Saat Ini:** Pengarsipan ZIP manual → unggah FileZilla → ekstrak di `/var/www/<domain>/html/` → `composer install`/`composer update` → `storage:link` → `npm run build` → migrasi manual → sinkronisasi berkala via ekstensi VS Code SFTP (`.vscode/sftp.json`).
2. **Aturan AI Agent Existing:** Repositori sudah sangat matang dalam aturan UI/UX dan Laravel melalui `AGENTS.md` serta `.agents/rules/index.md` (mencakup proteksi password testing, *Dual-Theme*, *Select2*, *Scheduler Task V.1.0*, dan *Progressive Shimmer*).
3. **Dokumentasi Teknis Existing:** Folder `docs/` sudah sangat kaya dengan 50+ subfolder modul (`docs/modules/*`), standar UI/performa (`docs/standards/*`), dan audit keamanan (`docs/security/`).

---

## 3. Celah Arsitektur (Architectural Gaps)

1. **Ketiadaan Orkestrasi Deployment Deterministik:** Tidak ada satu perintah terpusat untuk *preflight*, sinkronisasi diferensial (termasuk penghapusan file usang), *maintenance mode* aman, dan laporan pasca-deployment.
2. **Ketiadaan Remote Git pada Lingkungan Lokal:** Repositori lokal saat ini tidak memiliki `origin` maupun *upstream branch*, sehingga Git belum dapat difungsikan sebagai *Single Source of Truth* lintas mesin hingga remote dikonfigurasi.
3. **Ketiadaan Sistem AI Change Management:** Belum ada aturan permanen di `AGENTS.md` / `.agents/rules/` yang mengatur pencatatan perubahan ke `CHANGELOG.md`, isolasi *baseline* Git, format *Conventional Commits* wajib, maupun gerbang persetujuan Git untuk mode *Always Proceed*.
4. **Ketiadaan Proteksi Migrasi PostgreSQL/PostGIS:** Terdapat migrasi dengan `CREATE INDEX CONCURRENTLY`, fungsi PostGIS MVT, *trigger*, dan *Materialized View* yang rentan kegagalan transaksi atau *table lock* apabila dijalankan tanpa analisis risiko dan backup `pg_dump` otomatis.
5. **Ketiadaan CI/CD & Pre-commit Secret Scanning:** Belum ada `.github/workflows/` maupun *Git pre-commit hook* untuk mencegah kebocoran *secret* atau file konfigurasi lokal masuk ke repositori.

---

## 4. Risiko Teridentifikasi (Risks)

| ID | Risiko | Tingkat | Detail Temuan |
| :---: | :--- | :---: | :--- |
| **R-01** | **Paparan Kredensial & Kunci Enkripsi pada `.env.example`** | **CRITICAL** | File `.env.example` yang dilacak Git saat ini berisi nilai nyata (bukan *placeholder*) untuk `APP_STATIC_API_TOKEN`, `APP_KEY`, `MAIL_PASSWORD`, `PUSHER_APP_SECRET`, `REVERB_APP_SECRET`, `SSO_PKU_CLIENT_SECRET`, `WAKU_API_KEY`, `WAKU_WEBHOOK_SECRET`, serta 5 kunci enkripsi PII (`PII_*_KEY_V1`). **Wajib segera dirotasi dan diganti placeholder.** |
| **R-02** | **File `.vscode/sftp.json` Masih Dilacak Git** | **HIGH** | Meskipun `.vscode/sftp.json` baru ditambahkan ke `.gitignore`, file tersebut masih berada di *Git index* (`M .vscode/sftp.json`), sehingga berisiko membocorkan konfigurasi host/user SFTP jika ter-commit. |
| **R-03** | **Remote Git Belum Terkonfigurasi** | **HIGH** | `git remote -v` kosong. Tanpa remote yang terverifikasi, push rilis otomatis dan verifikasi *commit hash* pada deployment tidak dapat dijalankan. |
| **R-04** | **Sinkronisasi SFTP Meninggalkan File Usang (*Orphan Files*)** | **MEDIUM** | File yang dihapus atau di-*rename* secara lokal berpotensi tetap tertinggal di server produksi dan menyebabkan konflik *autoload* atau rute lama tetap aktif. |
| **R-05** | **Konflik `config.platform.php` (`8.4.999`) vs PHP `8.5.13`** | **MEDIUM** | Perbedaan versi PHP lokal (`8.5.13`), *platform override* Composer (`8.4.999`), dan versi PHP server produksi Ubuntu 24.04 harus diverifikasi agar `composer install --no-dev` tidak gagal di produksi. |
| **R-06** | **Histori Commit Tidak Konsisten (`Update`)** | **MEDIUM** | Sebagian commit terbaru hanya bertuliskan `Update`, menyulitkan penelusuran regresi dan pembuatan catatan rilis. |

---

## 5. Asumsi (Assumptions)

1. Server produksi menjalankan **Ubuntu 24.04 LTS** dengan web server **Apache** yang mengarah ke `/var/www/<domain>/html/public`.
2. Database produksi adalah **PostgreSQL** dengan ekstensi **PostGIS** aktif dan utilitas `pg_dump`/`pg_restore` tersedia pada server.
3. Layanan *background worker* (`php artisan queue:work` atau Supervisor) dan **Laravel Reverb** berjalan sebagai proses daemon terpisah yang dikelola oleh `systemd` atau `supervisor`.
4. Deployment akan dijalankan oleh developer dari macOS menggunakan SSH *key-based authentication* ke pengguna non-root dengan hak akses grup web server (`www-data` atau setara).

---

## 6. Item yang Membutuhkan Konfirmasi Developer

1. **URL Git Remote & Default Branch:** Alamat repositori GitHub resmi yang akan dijadikan `origin` (HTTPS/SSH) dan kebijakan proteksi branch `main`.
2. **Rotasi Kredensial `.env.example`:** Konfirmasi untuk segera mengganti seluruh nilai sensitif di `.env.example` menjadi *placeholder* aman dan merotasi seluruh kunci/token terkait di server.
3. **Konfigurasi Server Produksi Aktual:** Hostname/alias SSH, user deployment non-root, versi PHP tepat di Ubuntu 24.04, path absolut aplikasi produksi, serta nama unit `supervisor`/`systemd` untuk Queue Worker dan Reverb.
4. **Ketersediaan Environment Staging:** Apakah server *staging* sudah tersedia atau akan disiapkan pada fase berikutnya.
5. **Pengelolaan `deployer/deployer`:** Apakah paket `deployer/deployer` di `require-dev` akan dihapus pada tahap implementasi mendatang karena strategi deployment tidak menggunakan *release-based symlink*.
6. **Penghapusan Tracking `.vscode/sftp.json`:** Persetujuan untuk menjalankan `git rm --cached .vscode/sftp.json` pada fase implementasi agar file SFTP tidak lagi terpantau Git.
