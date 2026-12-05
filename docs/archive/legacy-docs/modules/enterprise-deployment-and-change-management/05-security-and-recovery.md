# 05 — Security Governance, Threat Model, Backup & Failure Recovery

Dokumen ini mendefinisikan tata kelola keamanan (*operational governance*), model ancaman (*threat model*), prosedur backup/restore PostgreSQL, matriks 15 skenario kegagalan deployment, dan strategi pemulihan *source code* tanpa direktori *release*.

---

## 1. 12 Pilar Tata Kelola Operasional (Operational Governance)

| No | Pilar | Kebijakan Baku |
| :---: | :--- | :--- |
| 1 | **Least Privilege** | Deployment menggunakan user non-root khusus (`deploy`) dalam grup `www-data`; `sudo` dibatasi hanya untuk reload/restart layanan tertentu. |
| 2 | **Secret Management** | Kredensial hanya disimpan pada `.env` server (permission `640`, owner `deploy:www-data`). `.env.example` wajib hanya berisi *placeholder*. |
| 3 | **Database Backup** | Backup `pg_dump -Fc` wajib berjalan sebelum setiap migrasi, disimpan di luar `html/` (`/var/backups/sidak/db/`), dan diverifikasi via `pg_restore --list`. |
| 4 | **Migration Approval** | Migrasi `HIGH RISK` memblokir deployment sampai developer memberi konfirmasi eksplisit dan memverifikasi pola *Expand-Migrate-Contract*. |
| 5 | **Git Approval** | *Always Proceed* bukan persetujuan Git; commit/push memerlukan instruksi eksplisit dan dilarang menulis ulang histori (`--force`, `rebase`, `amend`). |
| 6 | **Deployment Approval** | Target `production` wajib dijalankan eksplisit oleh developer setelah *dry-run* atau review *pending changes*. |
| 7 | **Source Integrity** | Deployment produksi hanya boleh menggunakan *commit* yang sudah di-push dan diverifikasi pada remote Git (`origin/main`). |
| 8 | **File Sync Safety** | `rsync --delete` dilindungi *path allowlist*, larangan `--delete-excluded`, dan daftar pengecualian file persisten (`.env`, `storage/`, `public/storage`). |
| 9 | **Application Availability** | *Local build* dan backup dilakukan sebelum *maintenance mode* untuk meminimalkan *downtime*; *maintenance mode* menggunakan marker eksternal Apache. |
| 10 | **Failure Recovery** | Kegagalan setelah *maintenance mode* aktif tidak otomatis menjalankan `artisan up`; pemulihan DB memakai *forward-fix*, pemulihan kode via re-deploy *last-known-good commit*. |
| 11 | **Audit Logging** | Setiap deployment mencatat log lokal dan log server JSONL (`/var/log/sidak-deploy/deployments.jsonl`); setiap task AI tercatat di Git & `CHANGELOG.md`. |
| 12 | **Deployment Traceability** | Setiap *Deployment Report* mengikat `Deployment ID`, `Commit Hash`, `Backup File`, daftar migrasi, dan status *Health Check*. |

---

## 2. Threat Model Terpadu

| No | Ancaman (Threat) | Dampak | Deteksi | Mitigasi Utama |
| :---: | :--- | :---: | :--- | :--- |
| 1 | **Accidental Deletion (`rsync --delete`)** | Kritis | `--dry-run` + `--itemize-changes` | *Path allowlist* absolut, larangan `--delete-excluded`, pengecualian eksplisit `.env`, `storage/`, `public/storage`, `vendor/`. |
| 2 | **Wrong Deployment Target** | Kritis | Preflight host & path check | Validasi kombinasi `TARGET_HOST` + `TARGET_PATH` + verifikasi marker file aplikasi (`artisan` & `APP_NAME=SIDAK`). |
| 3 | **Unauthorized Commit / Push oleh AI** | Tinggi | Git Approval Gate | Aturan permanen di `AGENTS.md`: *Always Proceed* tidak mengizinkan `git commit`/`git push`; larangan `git add .` dan `--force`. |
| 4 | **Secret Leakage** | Kritis | Pre-commit hook (`gitleaks`/regex) + diff review | Blokir `.env*`, `.vscode/sftp.json`, `*.key`, `*.dump`; segera rotasi & bersihkan nilai nyata di `.env.example`. |
| 5 | **Destructive Migration** | Kritis | AST/Static Migration Analyzer | Klasifikasi LOW/MEDIUM/HIGH, blokir `migrate:fresh`/`db:wipe`, wajib *Expand-Migrate-Contract*, wajib backup `pg_dump` terverifikasi. |
| 6 | **Database Corruption** | Kritis | PostgreSQL error log & `pg_restore --list` | Backup *custom format* di luar `html/` + salinan *off-server* + prosedur *restore drill* berkala + pendekatan *forward-fix*. |
| 7 | **Partial Synchronization** | Tinggi | Exit code `rsync` + SSH disconnect trap | *External Apache maintenance marker* menahan trafik HTTP selama `rsync`; jika putus, *maintenance mode* tetap aktif sampai `rsync` ulang sukses. |
| 8 | **Stuck Maintenance Mode** | Sedang | Trap handler + Health check timeout | Sediakan perintah pemulihan manual terdokumentasi (`rm /var/www/.../maintenance.enable && php artisan up`) hanya setelah kondisi aplikasi diverifikasi aman. |
| 9 | **Unverified Source Code** | Tinggi | Git preflight (`git status`, `git rev-parse`) | Tolak deployment produksi jika working tree kotor atau `HEAD != origin/main`. |
| 10 | **Agent Hallucination** | Sedang | Diff verification & test execution | AI wajib menyusun changelog/commit dari `git diff` dan output test aktual, bukan asumsi atau salinan prompt. |
| 11 | **Unintended Git History Modification** | Tinggi | Larangan eksplisit & branch protection | Blokir `push --force`, `reset --hard`, `rebase`, `amend`; aktifkan GitHub Branch Protection pada `main`. |

---

## 3. Strategi Backup, Verifikasi & Restore PostgreSQL

1. **Lokasi Penyimpanan:** `/var/backups/sidak/db/` (di luar `/var/www/<domain>/html/`, permission `750`, tidak dapat diakses via HTTP).
2. **Format & Penamaan:** `sidak_YYYYMMDD_HHMMSS_<short_sha>.dump` menggunakan `pg_dump --format=custom --compress=9 --no-owner --no-privileges`.
3. **Verifikasi Integritas:** Segera jalankan `pg_restore --list <file.dump> > /dev/null` dan catat ukuran file serta checksum `sha256sum`.
4. **Retensi & Off-Server:** Simpan 14 hari lokal + sinkronisasi terenkripsi ke penyimpanan *off-server* (S3/Cloud Storage via modul Backup Center SIDAK).
5. **Uji Restore Berkala (Restore Drill):** Minimal 1 kali per bulan pada database staging/sementara menggunakan `pg_restore --clean --if-exists --dbname=<test_db> <file.dump>`, lalu verifikasi jumlah tabel, fungsi PostGIS, dan *Materialized View*.
6. **Kebijakan Kegagalan Migrasi:** **Jangan otomatis melakukan restore** saat migrasi gagal. Evaluasi error, terapkan migrasi *forward-fix*, dan gunakan restore manual hanya jika terjadi kerusakan data ireversibel sebelum trafik dibuka kembali.

---

## 4. Matriks Skenario Kegagalan Deployment (15 Skenario)

| No | Skenario Kegagalan | Deteksi | Perilaku yang Diharapkan | Langkah Pemulihan (Recovery) | Keamanan Data & Ketersediaan |
| :---: | :--- | :--- | :--- | :--- | :--- |
| 1 | **SSH Failure** | Exit code `ssh` != 0 saat preflight | Hentikan sebelum perubahan apa pun | Cek kunci SSH, VPN/firewall, port SSH, lalu ulangi | Data aman; aplikasi tetap online (0 downtime) |
| 2 | **Rsync Failure** | Exit code `rsync` != 0 | Pertahankan *maintenance mode*; log error | Perbaiki koneksi/izin lalu jalankan ulang `rsync` (idempoten) | Data persisten aman; aplikasi tetap di halaman 503 |
| 3 | **Wrong Destination** | Path tidak ada di allowlist / `artisan` tidak ditemukan | Tolak keras saat preflight | Koreksi konfigurasi `TARGET_PATH` di file config environment | 0 perubahan dilakukan di server |
| 4 | **Disk Full** | Preflight `df` < 20% atau < 2 GB / error ENOSPC | Tolak sebelum backup & sync | Bersihkan log lama / backup kadaluarsa (`audit:prune-archive`), lalu ulangi | Mencegah backup korup & *partial write* |
| 5 | **Permission Denied** | Preflight write test gagal / error chmod | Hentikan sebelum `rsync` | Perbaiki ownership `deploy:www-data` & `775` pada `storage/` (tanpa `777`) | Aplikasi tetap stabil pada versi sebelumnya |
| 6 | **Composer Failure** | Exit code `composer install` != 0 | Pertahankan *maintenance mode*; jangan jalankan migrasi | Cek kompatibilitas PHP/ekstensi atau jaringan Packagist; re-deploy *last-known-good commit* bila perlu | DB belum tersentuh; aplikasi tetap 503 |
| 7 | **NPM Build Failure** | Exit code `npm ci` / `npm run build` != 0 di macOS | Hentikan di lokal sebelum kontak server | Perbaiki error JS/CSS/Vite di lokal, commit, push, lalu deploy ulang | 0 dampak ke produksi (0 downtime) |
| 8 | **Migration Failure** | Exit code `php artisan migrate --force` != 0 | Pertahankan *maintenance mode*; **jangan** auto-restore & **jangan** `artisan up` | Cek log PostgreSQL & tabel `migrations`, buat *forward-fix* migration, atau restore manual teruji | Backup terverifikasi tersedia; trafik ditahan aman |
| 9 | **Database Unavailable** | Preflight `pg_isready` / Artisan DB ping gagal | Hentikan sebelum *maintenance mode* | Periksa layanan `postgresql` & kredensial `.env` di server | Tidak memperparah insiden dengan *partial deploy* |
| 10 | **Cache Failure** | Exit code `php artisan optimize` != 0 | Jalankan `optimize:clear`, log error, tahan *maintenance mode* | Cek sintaks `config/*.php` / `routes/*.php` atau koneksi Redis | Mencegah error 500 akibat *corrupted config cache* |
| 11 | **Queue Restart Failure** | Exit code `queue:restart` / `supervisorctl` != 0 | Catat status `DEGRADED`, jangan sembunyikan error | Restart manual worker via `supervisorctl restart` dan cek `scheduler-tasks:reconcile` | Web tetap sehat; worker segera diselaraskan |
| 12 | **Health Check Failure** | HTTP != 200 atau cek DB/Redis gagal | Tandai status `FAILED`; rekomendasikan aktifkan kembali *maintenance mode* bila error 5xx | Inspeksi `storage/logs/laravel.log` & Apache error log; lakukan hotfix atau re-deploy *last-known-good commit* | Terdeteksi dalam hitungan detik pasca-deploy |
| 13 | **Server Disconnect** | SSH pipe putus di tengah proses | Server tetap berada dalam *maintenance mode* (marker file persisten) | SSH kembali, cek proses aktif, jalankan ulang `./deploy.sh production` hingga tuntas | Mencegah pengguna mengakses kode setengah tersinkronisasi |
| 14 | **Process Termination (`Ctrl+C`)** | Bash `trap INT TERM` | Hentikan proses rapi; cetak status fase terakhir & instruksi recovery | Evaluasi apakah fase sudah melewati `rsync`; lanjutkan ulang atau bersihkan marker secara aman | State terakhir selalu jelas terlihat di log |
| 15 | **Maintenance Mode Stuck** | Aplikasi masih mengembalikan 503 setelah deploy selesai | Deteksi oleh *health check* eksternal | Verifikasi DB & aplikasi sehat, lalu jalankan `php artisan up` dan hapus `/var/www/.../maintenance.enable` | Pemulihan satu langkah yang deterministik |

---

## 5. Strategi Pemulihan Source Code Tanpa Direktori Release

Karena arsitektur mempertahankan `/var/www/<domain>/html/` secara langsung (tanpa folder `releases/`), pemulihan *source code* apabila rilis baru bermasalah dilakukan melalui **Git-Backed Rollback**:
1. Catat `PREVIOUS_COMMIT_SHA` yang tersimpan pada `/var/log/sidak-deploy/deployments.jsonl` sebelum setiap deployment.
2. Jika rilis gagal **tanpa migrasi destruktif**: buat *temporary clean export* dari *commit* sebelumnya di macOS (`git worktree add /tmp/sidak-rollback <PREVIOUS_COMMIT_SHA>`), jalankan `npm ci && npm run build`, lalu sinkronkan ulang ke `html/` dengan prosedur *maintenance mode* + `composer install --no-dev` + `optimize` + `queue:restart`.
3. Keunggulan: nol penumpukan salinan `vendor/` di server produksi, tetap kompatibel dengan Apache DocumentRoot `html/public`, dan pemulihan selesai dalam < 2 menit.
