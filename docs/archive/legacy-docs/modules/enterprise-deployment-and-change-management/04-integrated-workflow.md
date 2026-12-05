# 04 — Alur Kerja Terpadu (Integrated Workflow: System B + System A)

Dokumen ini menjelaskan bagaimana **System B (AI Change Management)** dan **System A (Enterprise Deployment Automation)** bekerja sebagai satu rantai pasok perangkat lunak (*software delivery pipeline*) yang utuh, tanpa tumpang tindih tanggung jawab.

---

## 1. Prinsip Pemisahan Tanggung Jawab (Separation of Concerns)

| Aspek | System B (AI Change Management) | System A (Deployment Automation) |
| :--- | :--- | :--- |
| **Tujuan** | Mengelola perubahan kode, pengujian, `CHANGELOG.md`, `README.md`, dan publikasi Git | Menyinkronkan commit terverifikasi ke server produksi `/var/www/<domain>/html/` |
| **Artefak Histori** | `CHANGELOG.md` + Git Commit History (*Development History*) | *Deployment Report* & `/var/log/sidak-deploy/deployments.jsonl` (*Deployment History*) |
| **Batasan Keras** | **Tidak pernah** menyentuh server produksi atau menjalankan `rsync`/migrasi produksi | **Tidak pernah** menjalankan `git add`, `git commit`, atau `git push` secara diam-diam |
| **Titik Penghubung** | Menghasilkan **Verified Git Commit Hash** di remote (`origin/main`) | Membaca & memverifikasi **Commit Hash** tersebut sebelum menyentuh produksi |

> [!IMPORTANT]
> `CHANGELOG.md` dan *Deployment Report* **harus tetap terpisah**. `CHANGELOG.md` menjelaskan *apa yang berubah pada kode* (termasuk fitur, bugfix, migrasi), sedangkan *Deployment Report* mencatat *kapan, siapa, commit hash mana, dan bagaimana status eksekusi di server produksi*.

---

## 2. Alur Kerja Ideal 20 Langkah

### Fase Development & Publication (System B)
1. Developer memberikan prompt implementasi/perbaikan kepada Google Antigravity.
2. AI mencatat *Git baseline* awal, mengimplementasikan perubahan kode pada workspace lokal.
3. AI menjalankan pengujian dan validasi relevan (PHPUnit, Laravel Pint, Vite build check).
4. AI meninjau *diff* aktual, memisahkan perubahan task dari *baseline* lama, lalu memperbarui `CHANGELOG.md` (`[Unreleased]`) dan mengevaluasi `README.md`.
5. AI menyajikan *Development Change Summary* beserta usulan *Conventional Commit* (judul + body).
6. Developer meninjau ringkasan & memberikan persetujuan eksplisit (atau merevisi pesan commit).
7. AI melakukan staging selektif, *secret check*, commit normal, dan push normal ke remote Git (`origin/main`).

### Fase Controlled Deployment (System A)
8. Developer menjalankan `./deploy.sh production` dari terminal macOS.
9. Deployment script memverifikasi working tree bersih dan *commit* lokal sudah sinkron dengan remote (`origin/main`).
10. Deployment script membaca dan mengunci target *commit hash* (misal `4ea015f`) untuk seluruh proses dan laporan.
11. Deployment script menjalankan 20 pemeriksaan *preflight* lokal & remote serta analisis risiko migrasi (`LOW`/`MEDIUM`/`HIGH`).
12. Deployment script menjalankan *local Vite build* dan backup PostgreSQL (`pg_dump -Fc` + verifikasi `pg_restore --list`) sesuai kebijakan.
13. Deployment script mengaktifkan *Maintenance Mode* (Apache external marker + `php artisan down --retry=60`).
14. Deployment script menyinkronkan file aplikasi dengan `rsync --archive --compress --delete` ke `/var/www/<domain>/html/` (mengecualikan file persisten dan folder dev).
15. Deployment script menjalankan `composer install --no-dev --prefer-dist --optimize-autoloader` di server.
16. Deployment script menjalankan `php artisan migrate --force` sesuai hasil persetujuan gerbang migrasi.
17. Deployment script menjalankan optimasi Laravel (`optimize:clear`, `optimize`), verifikasi `storage:link`, `queue:restart`, dan restart Reverb.
18. Deployment script menonaktifkan *Maintenance Mode* (`php artisan up` + hapus marker eksternal) setelah seluruh langkah kritis berhasil.
19. Deployment script menjalankan *Health Check* pasca-aktif (HTTP 200, Laravel bootstrap, PostgreSQL, Redis, Queue).
20. Deployment script menghasilkan dan menyimpan *Deployment Report* yang mencantumkan *commit hash* terverifikasi.

---

## 3. Sequence Diagram End-to-End

```mermaid
sequenceDiagram
    autonumber
    actor Dev as Developer (macOS)
    participant AI as Google Antigravity (System B)
    participant Hook as Git Hooks (.githooks)
    participant Git as GitHub Remote (origin/main)
    participant Dep as ./deploy.sh (System A)
    participant Prod as Ubuntu 24.04 (/var/www/.../html)
    participant DB as PostgreSQL + PostGIS

    Dev->>AI: Prompt implementasi fitur / bugfix
    AI->>AI: Catat Git baseline & implementasi kode
    AI->>AI: Jalankan PHPUnit / Pint / validasi
    AI->>AI: Update CHANGELOG.md & cek README.md
    AI-->>Dev: Tampilkan Change Summary & Proposed Commit
    Dev-->>AI: Persetujuan eksplisit Commit & Push
    AI->>Hook: Selective git add + git commit
    Hook->>Hook: Secret scan & Conventional Commit check
    Hook-->>AI: Commit diterima (SHA: abc1234)
    AI->>Git: git push origin main (normal push)
    Git-->>AI: Push terverifikasi (abc1234)
    AI-->>Dev: Laporkan Release & Commit Hash

    Note over Dev,Prod: Transisi ke Deployment Terkontrol

    Dev->>Dep: ./deploy.sh production
    Dep->>Git: Verifikasi HEAD == origin/main (abc1234)
    Dep->>Prod: Preflight (SSH, allowlist path, PHP, disk, perm)
    Dep->>DB: Inspeksi pending migrations & klasifikasi risiko
    alt Risiko MEDIUM / HIGH
        Dep-->>Dev: Tampilkan MIGRATION REVIEW & minta konfirmasi
        Dev-->>Dep: Persetujuan eksplisit
    end
    Dep->>Dep: Local build (npm ci && npm run build)
    Dep->>DB: pg_dump -Fc -> /var/backups/sidak/db/ + pg_restore --list
    Dep->>Prod: Aktifkan Maintenance Mode (Apache marker + artisan down)
    Dep->>Prod: rsync --archive --compress --delete -> html/
    Dep->>Prod: composer install --no-dev --optimize-autoloader
    Dep->>DB: php artisan migrate --force
    Dep->>Prod: artisan optimize + queue:restart + reverb restart
    Dep->>Prod: Nonaktifkan Maintenance Mode (artisan up + hapus marker)
    Dep->>Prod: Health Check (HTTP, Bootstrap, DB, Redis, Queue)
    Dep-->>Dev: Cetak & simpan Deployment Report (SHA: abc1234)
```

---

## 4. Ketertelusuran Lintas Sistem (End-to-End Traceability)

Setiap perubahan di produksi dapat ditelusuri mundur dalam tiga lompatan:
1. **Deployment Report** (`DEP-YYYYMMDD-HHMMSS-<sha>`) → menunjuk ke **Git Commit Hash**.
2. **Git Commit Hash** (`git show <sha>`) → menampilkan *Conventional Commit* (konteks, solusi, dampak DB, hasil test) dan *exact diff*.
3. **`CHANGELOG.md`** → menampilkan ringkasan histori rilis untuk pemangku kepentingan teknis dan non-teknis.
