# 07 — Technical Decisions (ADR) & Open Questions

Dokumen ini mencatat keputusan arsitektur (*Architecture Decision Records*) dengan rekomendasi tegas beserta *trade-offs*, serta daftar pertanyaan terbuka yang membutuhkan persetujuan developer sebelum memasuki fase implementasi (Phase 1–7).

---

## Architecture Decision Records (ADR)

### ADR-001: Direct-to-`html/` Sync vs Release-Based Symlink Deployment
- **Status:** Disetujui (Mandat Arsitektur)
- **Keputusan:** Mempertahankan struktur `/var/www/<domain>/html/` (DocumentRoot `html/public`) menggunakan `rsync` langsung, bukan *release symlink* (`releases/`, `current`, `shared/`) maupun `deployer/deployer`.
- **Alasan:** Sederhana, nol penumpukan salinan `vendor/` di disk server, dan 100% kompatibel dengan konfigurasi Apache VirtualHost existing.
- **Trade-off & Mitigasi:** *Zero-downtime atomic switch* tidak tersedia; dimitigasi dengan *external Apache maintenance marker* + `php artisan down` (~20–45 detik *downtime*) serta *Git-backed rollback* untuk pemulihan kode.

### ADR-002: Local Vite Build (macOS) vs Remote Build (Ubuntu Server)
- **Status:** Direkomendasikan
- **Keputusan:** **Gunakan Local Build** (`npm ci && npm run build` di MacBook) dan sinkronkan folder `public/build/` via `rsync`.
- **Alasan:** SIDAK memakai dependensi frontend spasial berat (`maplibre-gl`, `leaflet`, `@turf/turf`). Membangun di server produksi berisiko menghabiskan RAM/CPU saat jam operasional dan memaksa pemeliharaan Node.js 22 di produksi.
- **Trade-off & Mitigasi:** `public/build/` tetap di-ignore Git, namun disertakan pada transfer `rsync` dan divalidasi keberadaan `public/build/manifest.json` sebelum *maintenance mode* aktif.

### ADR-003: Remote Composer Execution (Setelah Rsync) vs Local Vendor Sync
- **Status:** Direkomendasikan
- **Keputusan:** **Jalankan `composer install --no-dev --prefer-dist --optimize-autoloader` di server produksi** (kecualikan `vendor/` dari `rsync`).
- **Alasan:** Mencegah ketidakcocokan ekstensi/biner antara macOS (PHP 8.5) dan Ubuntu 24.04 Linux, serta menghemat bandwidth transfer puluhan ribu file kecil di `vendor/`.
- **Trade-off & Mitigasi:** Membutuhkan akses internet keluar ke Packagist dari server produksi dan sinkronisasi versi PHP (lihat ADR-008).

### ADR-004: External Apache Maintenance Marker + Laravel `artisan down`
- **Status:** Direkomendasikan
- **Keputusan:** Kombinasikan file marker statis `/var/www/<domain>/maintenance.enable` (dibaca Apache `mod_rewrite`) dengan `php artisan down --retry=60 --secret=...`.
- **Alasan:** Saat `rsync` mengganti file PHP di `html/`, request HTTP yang masuk ke PHP-FPM berpotensi memicu *fatal error* jika hanya mengandalkan `artisan down`. Marker Apache menahan trafik pada lapisan web server sebelum PHP dieksekusi dan kebal terhadap `rsync --delete`.
- **Trade-off & Mitigasi:** Membutuhkan 4 baris aturan `RewriteCond`/`RewriteRule` sekali pasang pada VirtualHost Apache.

### ADR-005: Migration Risk Classification Berbasis PHP Parser + Expand-Migrate-Contract
- **Status:** Direkomendasikan
- **Keputusan:** Bangun analyzer migrasi berbasis PHP token/AST (`deploy/bin/analyze-migrations.php`) untuk mengklasifikasikan *pending migrations* ke `LOW`/`MEDIUM`/`HIGH`, dipadukan dengan kebijakan *Expand-Migrate-Contract* dan *forward-fix*.
- **Alasan:** Pencocokan kata kunci mentah (*grep*) rawan *false positive* (misal komentar yang menyebut kata `drop`) dan *false negative* (raw SQL `DB::unprepared`). SIDAK juga memiliki migrasi PostGIS MVT dan `CREATE INDEX CONCURRENTLY` yang membutuhkan pemeriksaan spesifik.
- **Trade-off & Mitigasi:** Membutuhkan skrip PHP kecil (~150 baris) di folder `deploy/bin/`, namun sangat mudah dirawat dan diuji dengan PHPUnit.

### ADR-006: Backup PostgreSQL `pg_dump -Fc` di Luar `html/` + Verifikasi `pg_restore --list`
- **Status:** Direkomendasikan
- **Keputusan:** Jalankan `pg_dump --format=custom --compress=9` ke `/var/backups/sidak/db/` sebelum setiap migrasi, lalu verifikasi arsip dengan `pg_restore --list`.
- **Alasan:** *Custom format* mendukung *selective restore*, kompresi tinggi, dan verifikasi struktural cepat tanpa mengekstrak seluruh dump. Menyimpan di luar `html/` menjamin backup tidak pernah terekspos ke web maupun terhapus oleh `rsync`.

### ADR-007: Hybrid AI Change Management (Workspace Rules + Native Git Hooks)
- **Status:** Direkomendasikan
- **Keputusan:** Gabungkan aturan perilaku AI di `AGENTS.md` + `.agents/rules/00-global/` dengan penegakan keras (*hard gate*) pada `.githooks/pre-commit` (secret scan) dan `.githooks/commit-msg` (Conventional Commits).
- **Alasan:** Instruksi AI saja dapat terlewat pada konteks panjang, sedangkan Git hooks bersifat deterministik dan melindungi repositori baik saat dioperasikan AI maupun developer manual.

### ADR-008: Penyelarasan Versi PHP (`composer.json` vs Lokal vs Produksi)
- **Status:** Membutuhkan Konfirmasi
- **Keputusan (Rekomendasi):** Samakan `config.platform.php` di `composer.json` dengan versi PHP aktual server produksi Ubuntu 24.04 (saat ini `composer.json` menyetel `8.4.999` sementara lokal menjalankan `8.5.13`).
- **Alasan:** Mencegah *dependency resolution drift* di `composer.lock` yang dapat menyebabkan `composer install --no-dev` gagal saat deployment produksi.

---

## Pertanyaan Terbuka yang Membutuhkan Persetujuan Developer

| No | Pertanyaan / Keputusan | Rekomendasi Tegas |
| :---: | :--- | :--- |
| **Q1** | **URL Remote GitHub (`origin`)**: Repositori lokal saat ini belum memiliki remote (`git remote -v` kosong). URL repositori mana yang akan dihubungkan? | Hubungkan remote SSH/HTTPS resmi GitHub (`git remote add origin <url>`) lalu aktifkan *Branch Protection* pada `main` (larang *force push*). |
| **Q2** | **Rotasi Secret pada `.env.example`**: Audit menemukan kredensial/token/kunci PII nyata di `.env.example`. Kapan rotasi dan pembersihan dilakukan? | **Prioritas Segera (Phase 1):** Rotasi seluruh kunci/token di server terkait, lalu ganti seluruh nilai sensitif di `.env.example` menjadi *placeholder* kosong/contoh non-rahasia. |
| **Q3** | **Tracking `.vscode/sftp.json`**: File ini masih dilacak Git meskipun baru ditambahkan ke `.gitignore`. | Jalankan `git rm --cached .vscode/sftp.json` pada Phase 1 agar konfigurasi SFTP lokal tidak lagi masuk histori Git. |
| **Q4** | **Detail Server Produksi**: Hostname/SSH alias, user non-root (`deploy`), versi PHP tepat di Ubuntu 24.04, serta nama layanan `supervisor`/`systemd` untuk Queue & Reverb? | Simpan pada `deploy/config/production.env` yang di-ignore Git; hanya commit template `production.env.example`. |
| **Q5** | **Environment Staging**: Apakah server staging tersedia untuk uji coba Phase 4–6 sebelum rollout produksi? | Jika belum tersedia, gunakan kontainer Docker Ubuntu 24.04 + Apache + PostgreSQL/PostGIS lokal untuk pengujian *dry-run* dan *end-to-end* sebelum menyentuh produksi. |
| **Q6** | **Paket `deployer/deployer` di `composer.json`**: Paket ini terpasang di `require-dev` tetapi tidak digunakan. | Hapus `deployer/deployer` pada Phase 3/4 untuk menjaga kebersihan dependensi sesuai ADR-001. |
| **Q7** | **Atribusi `LICENSE` & Metadata `composer.json`/`package.json`**: File `LICENSE` masih menyebut *ProjectStarter Contributors*, dan `composer.json` masih bernama `laravel/starter-kit`. | Perbarui metadata nama paket & copyright sesuai identitas resmi **SIDAK Kota Pekanbaru** pada fase pemeliharaan berikutnya. |
