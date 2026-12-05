# 06 — Implementation Roadmap & Acceptance Criteria

Implementasi ekosistem ini dibagi menjadi **8 fase terpisah** agar setiap komponen dapat diuji, diverifikasi, dan digulirkan secara bertahap tanpa mengubah kode aplikasi secara serentak.

---

## 1. Peta Jalan Implementasi (Implementation Phases)

### Phase 1 — Foundation & Audit
- **Objective:** Menyelesaikan validasi repositori, konfigurasi remote Git, pembersihan temuan keamanan kritis (`.env.example` & `.vscode/sftp.json`), dan verifikasi kesiapan SSH server produksi.
- **Prerequisites:** Akses repositori GitHub dan akses SSH ke server Ubuntu 24.04.
- **Deliverables:** Remote `origin` aktif, `.env.example` bebas secret (kredensial lama dirotasi), `.vscode/sftp.json` dikeluarkan dari Git index, dokumen verifikasi versi PHP/PostgreSQL/Apache produksi.
- **Files Affected:** `.env.example`, `.gitignore`, konfigurasi Git lokal (remote/upstream).
- **Implementation Tasks:** (1) Konfigurasi `git remote add origin <url>`, (2) Ganti nilai sensitif `.env.example` dengan placeholder & rotasi token di server, (3) `git rm --cached .vscode/sftp.json`, (4) Uji koneksi SSH user non-root `deploy` dengan `ed25519`.
- **Testing:** `git remote -v`, `ssh -T deploy@<host>`, verifikasi `php -v` & `pg_dump --version` di server.
- **Acceptance Criteria:** Remote terverifikasi; 0 secret di `.env.example`; SSH non-root aktif tanpa password.
- **Rollback/Recovery:** Kembalikan konfigurasi SSH lokal jika alias bermasalah; kredensial lama tidak boleh dipakai kembali setelah rotasi.

### Phase 2 — AI Change Tracking (System B)
- **Objective:** Mengaktifkan tata kelola perubahan AI secara permanen pada Google Antigravity dan Git hooks lokal.
- **Prerequisites:** Phase 1 selesai.
- **Deliverables:** Aturan AI permanen, `CHANGELOG.md`, Git hooks `.githooks/pre-commit` & `.githooks/commit-msg`, panduan *README Maintenance Policy*.
- **Files Affected:** `AGENTS.md`, `.agents/rules/00-global/ai-change-management.md`, `.agents/rules/index.md`, `CHANGELOG.md`, `.githooks/pre-commit`, `.githooks/commit-msg`.
- **Implementation Tasks:** (1) Tambahkan aturan 16 langkah & Git Approval Gate ke `AGENTS.md` dan `.agents/rules/00-global/`, (2) Inisialisasi `CHANGELOG.md` berformat Keep a Changelog, (3) Buat dan aktifkan `.githooks/` (`git config core.hooksPath .githooks`).
- **Testing:** Uji commit dengan pesan `update` (harus ditolak), uji commit dengan *dummy secret* (harus ditolak), uji 1 siklus task AI dengan *baseline tracking*.
- **Acceptance Criteria:** Setiap task AI menghasilkan *Change Summary*, pembaruan `CHANGELOG.md`, dan *Conventional Commit*; *secret* diblokir otomatis.
- **Rollback/Recovery:** Nonaktifkan hook sementara hanya oleh developer via `git config --unset core.hooksPath` bila terjadi *false positive* saat debugging hook.

### Phase 3 — Deployment Foundation (System A — Read-Only & Dry-Run)
- **Objective:** Membangun fondasi `deploy.sh` mencakup preflight 20 pemeriksaan, *path allowlist*, *exclusion policy*, dan mode `--dry-run`.
- **Prerequisites:** Phase 1 selesai.
- **Deliverables:** `deploy.sh` (tahap preflight & dry-run), `deploy/rsync-exclude.txt`, `deploy/config/production.env.example`, `deploy/config/staging.env.example`.
- **Files Affected:** `deploy.sh`, `deploy/rsync-exclude.txt`, `deploy/config/*.env.example`, `.gitignore` (untuk `deploy/config/*.env` aktual & `.deploy-logs/`).
- **Implementation Tasks:** (1) Implementasi CLI parser & `--help`, (2) Implementasi 20 pemeriksaan preflight, (3) Implementasi validasi *path allowlist*, (4) Implementasi simulasi `rsync --dry-run --itemize-changes`.
- **Testing:** Jalankan `./deploy.sh production --dry-run` dan uji skenario negatif (dirty working tree, path invalid `/var/www`).
- **Acceptance Criteria:** `--dry-run` menghasilkan daftar file tambah/ubah/hapus akurat dengan 0 file persisten tersentuh.
- **Rollback/Recovery:** Hapus/revisi skrip lokal; 0 dampak ke server produksi karena fase ini murni *read-only*.

### Phase 4 — Deployment Engine (System A — Sync, Build, Maintenance & Optimize)
- **Objective:** Mengaktifkan alur eksekusi *local Vite build*, *external maintenance mode*, `rsync` aktif, Composer, Laravel optimization, dan restart Queue/Reverb.
- **Prerequisites:** Phase 3 lulus uji `--dry-run`.
- **Deliverables:** Modul eksekusi lengkap di `deploy.sh`, aturan Apache `maintenance.enable`, konfigurasi *restricted sudoers* di server.
- **Files Affected:** `deploy.sh`, `deploy/lib/*.sh`, konfigurasi VirtualHost Apache (oleh sysadmin di server).
- **Implementation Tasks:** (1) Implementasi *local build* (`npm ci && npm run build`), (2) Implementasi *external maintenance marker* + `artisan down/up` + Bash `trap`, (3) Implementasi `rsync` aktif + `composer install --no-dev --optimize-autoloader`, (4) Implementasi `optimize`, `queue:restart`, restart Reverb.
- **Testing:** Uji penuh di server staging/sandbox termasuk simulasi interupsi `Ctrl+C` dan pemulihan *maintenance mode*.
- **Acceptance Criteria:** Sinkronisasi menghapus file usang, melindungi `.env`/`storage/`, tidak mengirim `node_modules/`, dan *worker* memuat kode baru.
- **Rollback/Recovery:** Re-deploy *last-known-good commit* via `git worktree` + `rsync`.

### Phase 5 — Database Safety (Migration Classifier & PostgreSQL Backup)
- **Objective:** Mengintegrasikan analisis risiko migrasi (LOW/MEDIUM/HIGH), gerbang persetujuan, dan backup `pg_dump -Fc` terverifikasi.
- **Prerequisites:** Phase 4 selesai.
- **Deliverables:** Analyzer migrasi PHP/AST (`deploy/bin/analyze-migrations.php`), modul backup `pg_dump` + `pg_restore --list`, panduan *Expand-Migrate-Contract*.
- **Files Affected:** `deploy/bin/analyze-migrations.php`, `deploy/lib/database.sh`.
- **Implementation Tasks:** (1) Buat parser migrasi untuk mendeteksi `drop`, `dropColumn`, perubahan tipe, `DB::statement`, `CREATE INDEX CONCURRENTLY`, (2) Integrasikan prompt persetujuan eksplisit untuk `HIGH RISK`, (3) Integrasikan backup ke `/var/backups/sidak/db/` + verifikasi integritas.
- **Testing:** Uji analyzer pada contoh migrasi LOW, MEDIUM, HIGH, dan PostGIS; uji *restore drill* dari hasil `pg_dump` ke database uji.
- **Acceptance Criteria:** Migrasi HIGH memblokir tanpa approval; backup terverifikasi `pg_restore --list` sebelum `migrate --force`.
- **Rollback/Recovery:** Pertahankan *maintenance mode*, gunakan pendekatan *forward-fix* atau *restore* manual terverifikasi.

### Phase 6 — Monitoring, Health Check & Deployment Report
- **Objective:** Menyediakan *post-deployment health check* otomatis, *Deployment Report* terminal, dan audit log JSONL.
- **Prerequisites:** Phase 5 selesai.
- **Deliverables:** Modul *health check* (HTTP, Laravel bootstrap, PostgreSQL, Redis, Queue, Storage Link), generator *Deployment Report*, log `/var/log/sidak-deploy/deployments.jsonl`.
- **Files Affected:** `deploy/lib/healthcheck.sh`, `deploy/lib/report.sh`.
- **Implementation Tasks:** (1) Implementasi pengecekan HTTP 200 & Artisan health probes, (2) Implementasi format output terminal & JSONL log dengan `Deployment ID` dan `Commit Hash`.
- **Testing:** Simulasikan kegagalan Redis/HTTP 500 untuk memastikan status `FAILED` terdeteksi dan dilaporkan.
- **Acceptance Criteria:** Setiap deployment menghasilkan laporan lengkap dengan *commit hash* dan durasi total.
- **Rollback/Recovery:** Jika *health check* gagal, aktifkan ulang *maintenance mode* dan jalankan prosedur pemulihan Phase 4/5.

### Phase 7 — Production Rollout & Operational Handover
- **Objective:** Melaksanakan deployment produksi terkontrol pertama dan serah terima operasional.
- **Prerequisites:** Phase 1–6 lulus di staging/sandbox.
- **Deliverables:** Deployment produksi sukses pertama, *runbook* pemulihan insiden, jadwal *monthly restore drill*.
- **Files Affected:** `docs/sop/` (runbook operasional produksi).
- **Implementation Tasks:** (1) Eksekusi `--dry-run` produksi, (2) Eksekusi `./deploy.sh production` pada *maintenance window*, (3) Verifikasi seluruh modul inti (GIS, Survey, Queue, Reverb, OPD Sync).
- **Testing:** *Smoke test* pasca-deploy pada portal publik, dashboard admin, peta PostGIS MVT, dan queue worker.
- **Acceptance Criteria:** Zero kehilangan data, *downtime* < 60 detik, *Deployment Report* berstatus `SUCCESS`.
- **Rollback/Recovery:** Prosedur *Git-backed rollback* ke *commit* sebelum rollout.

### Phase 8 — Repository Presentation & Publication (Dilaksanakan pada Task Ini)
- **Objective:** Menata ulang root `README.md` SIDAK agar akurat dan profesional untuk GitHub, memvalidasi seluruh dokumen PRD, dan menjalankan gerbang rilis Git sesuai C8 & Bagian K.
- **Prerequisites:** Audit repositori (Phase 1 read-only) selesai.
- **Deliverables:** Root `README.md` baru, paket PRD lengkap `docs/modules/enterprise-deployment-and-change-management/`, laporan validasi & status rilis Git.
- **Files Affected:** `README.md`, `docs/modules/enterprise-deployment-and-change-management/*.md`.
- **Implementation Tasks:** (1) Redesign `README.md` berdasarkan fakta terverifikasi, (2) Validasi link, anchor, Mermaid, dan *secret scan*, (3) Evaluasi gerbang Git pre-commit/pre-push.
- **Testing:** Pemeriksaan link relatif, sintaks Mermaid, kecocokan command & env vars, serta pemindaian *secret*.
- **Acceptance Criteria:** Memenuhi seluruh *README & Repository Publication Acceptance Criteria* di bawah ini.
- **Rollback/Recovery:** Tidak ada perubahan destruktif; seluruh perubahan hanya berupa dokumentasi Markdown.

---

## 2. Acceptance Criteria Menyeluruh

### Acceptance Criteria Sistem A — Deployment
- [ ] Deployment dapat dijalankan dengan satu perintah (`./deploy.sh production`).
- [ ] Struktur `/var/www/<domain>/html/` tetap dipertahankan (tanpa direktori `releases/` dan tanpa penumpukan release).
- [ ] Git menjadi *Single Source of Truth*.
- [ ] `rsync` mendeteksi file baru, berubah, dan terhapus secara akurat.
- [ ] File persisten (`.env`, `storage/`, `public/storage`) terlindungi penuh.
- [ ] Folder development (`.git`, `node_modules`, `.agents`, `.vscode`, `docs`, `tests`) dikecualikan.
- [ ] Composer wajib menggunakan lock file (`--no-dev --optimize-autoloader`).
- [ ] NPM/Vite build konsisten melalui *local build*.
- [ ] Migrasi dapat dikontrol (`--migrate` / `--no-migrate`) dan migrasi berisiko (`HIGH`) wajib mendapat persetujuan eksplisit.
- [ ] Backup PostgreSQL (`pg_dump -Fc`) tersedia dan terverifikasi integritasnya sesuai kebijakan.
- [ ] *Maintenance mode* tahan terhadap interupsi dan dapat dipulihkan secara deterministik.
- [ ] Queue worker (11+ kanal) dan Reverb menggunakan kode terbaru.
- [ ] *Health check* berjalan pasca-aktif dan *Deployment Report* tersedia.
- [ ] Tidak ada kredensial/password tersimpan di dalam skrip deployment.

### Acceptance Criteria Sistem B — AI Change Management
- [ ] Setiap task implementasi menghasilkan *Development Change Summary* berdasarkan perubahan aktual.
- [ ] `CHANGELOG.md` diperbarui tanpa menghapus histori lama atau membuat duplikat.
- [ ] *Conventional Commit* dihasilkan dengan judul dan body terstruktur.
- [ ] *Git baseline* dipertahankan; pekerjaan developer sebelumnya tidak tertimpa atau tercampur.
- [ ] *Secret* diblokir agar tidak masuk commit.
- [ ] *Always Proceed* tidak pernah dianggap sebagai persetujuan `git commit`/`git push`; developer tetap dapat merevisi pesan commit.

### Integrated Acceptance Criteria
- [ ] *Commit hash* dapat ditelusuri langsung dari *Deployment Report*.
- [ ] `CHANGELOG.md` (histori development) dan *Deployment Report* (histori deployment) terpisah.
- [ ] Deployment hanya mengambil *source* dari *commit* yang sudah disetujui untuk produksi.
- [ ] Setiap migrasi database tercatat pada kedua sisi (perubahan skema di changelog/commit, hasil eksekusi di *Deployment Report*).

### README & Repository Publication Acceptance Criteria
- [ ] Root `README.md` menampilkan identitas SIDAK Kota Pekanbaru secara profesional dan rapi di GitHub.
- [ ] Seluruh versi, command, modul, role, endpoint, dan variabel lingkungan terverifikasi dari repositori tanpa klaim fiktif.
- [ ] Tidak ada badge palsu, aset *starter kit* lama yang salah atribusi, *secret*, atau data warga.
- [ ] Daftar isi, anchor, link relatif, dan diagram Mermaid valid.
- [ ] Commit dan push hanya dieksekusi jika seluruh *pre-push gate* (termasuk remote/upstream valid dan bebas blocker) terpenuhi tanpa *force push*.
