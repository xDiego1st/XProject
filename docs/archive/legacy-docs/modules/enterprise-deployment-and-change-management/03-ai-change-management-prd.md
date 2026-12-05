# 03 — PRD System B: AI-Powered Development Change Management

**Status:** Draft untuk Persetujuan Arsitektur  
**Target IDE & Agent:** Google Antigravity (termasuk mode *Always Proceed / Always Process*)  
**Target Repositori:** SIDAK — Sistem Informasi Data Kependudukan Kota Pekanbaru

---

## 1. Executive Summary

System B menetapkan tata kelola perubahan kode berbasis AI Agent agar setiap pekerjaan pengembangan yang dilakukan Google Antigravity di repositori SIDAK secara konsisten menghasilkan ringkasan teknis berbasis *diff* aktual, entri `CHANGELOG.md` terstruktur, pembaruan `README.md` bila relevan, usulan *Conventional Commit* berkualitas, proteksi *secret*, serta pemisahan tegas antara persetujuan eksekusi lokal (*Always Proceed*) dengan persetujuan publikasi Git (`git commit` / `git push`).

---

## 2. Background

Developer SIDAK aktif memanfaatkan Google Antigravity untuk perbaikan bug, pengembangan fitur, refactoring UI/UX, optimasi query PostgreSQL, hingga perubahan arsitektur. Dalam praktiknya, histori Git repositori masih kerap memiliki pesan commit generik seperti `Update`, tidak terdapat `CHANGELOG.md`, dan belum ada aturan eksplisit mengenai isolasi *baseline* kerja developer maupun gerbang persetujuan Git.

---

## 3. Problem Statement

1. Histori commit generik (`Update`, `fix bug`) menghilangkan konteks *mengapa* dan *apa* yang berubah.
2. Penggunaan mode *Always Proceed* berisiko menyebabkan AI melakukan `git add .`, mencampur perubahan lokal developer, atau melakukan `git commit`/`git push` tanpa tinjauan eksplisit.
3. Tidak ada pemeliharaan sistematis terhadap `CHANGELOG.md` dan `README.md` seiring bertambahnya fitur.
4. Risiko kebocoran kredensial ke Git (terbukti dari temuan `.env.example` dan `.vscode/sftp.json` pada audit).

---

## 4. Objectives

1. Menjadikan setiap task implementasi AI terdokumentasi otomatis berdasarkan perubahan aktual (`git status` & `git diff`), bukan menyalin mentah prompt pengguna.
2. Menstandarkan `CHANGELOG.md` (Keep a Changelog) dan *Conventional Commits* pada seluruh sesi AI.
3. Menerapkan *Baseline Change Tracking* agar pekerjaan manual developer tidak pernah tertimpa atau tercampur.
4. Menegakkan *Git Approval Workflow* yang ketat dan proteksi *secret* berlapis.
5. Menjaga akurasi `README.md` melalui *README Maintenance Policy*.

---

## 5. Scope

- Audit kapabilitas integrasi Google Antigravity (memisahkan fitur native, instruksi workspace, Git hooks, dan skrip eksternal).
- Aturan AI permanen yang akan ditempatkan pada `AGENTS.md` dan `.agents/rules/00-global/`.
- Standar `CHANGELOG.md`, *Conventional Commits*, *Development Change Summary*, dan *Session Change Tracking*.
- Mekanisme *Baseline Change Tracking* dan *Git Approval Workflow*.
- Proteksi *secret* (aturan AI + Git *pre-commit hook* + pembersihan `.env.example`).

---

## 6. Non-Goals

- Tidak membangun aplikasi SaaS eksternal atau *bot* GitHub berbayar untuk mengelola changelog.
- Tidak mengubah pengaturan global *Always Proceed* milik developer di IDE Antigravity.
- Tidak menyimpan transkrip percakapan mentah AI ke dalam repositori Git.

---

## 7. Existing Architecture

Saat ini SIDAK telah memiliki `AGENTS.md` dan `.agents/rules/` (5 kategori: `00-global`, `10-public`, `20-admin`, `30-components`, `40-laravel`) serta `.agents/skills/`. Namun belum terdapat aturan khusus mengenai *Change Management*, *Conventional Commits*, `CHANGELOG.md`, *Git Approval Gate*, maupun *Git hooks* lokal.

---

## 8. Proposed Architecture

### 8.1 Pemetaan Kapabilitas Antigravity (Audit Integrasi)

| Mekanisme | Kategori | Status di SIDAK | Peran dalam System B |
| :--- | :--- | :--- | :--- |
| **`AGENTS.md`** | Workspace Instruction (Native dibaca Antigravity) | **Ada** | Ringkasan aturan wajib *Change Management* & *Git Approval Gate* di level root |
| **`.agents/rules/*.md`** | Workspace Rules (Modular) | **Ada** | Aturan detail `00-global/ai-change-management.md` & `00-global/git-release-and-secret-guard.md` |
| **`.agents/skills/`** | Reusable Skill | **Ada** | Opsional: skill khusus *Release Notes & Changelog Generator* (fase lanjut) |
| **Git Hooks (`.githooks/pre-commit`, `commit-msg`)** | Native Git Hook (Deterministik) | **Belum ada** | Penjaga keras (*hard gate*) terhadap *secret*, `.env`, file dump/zip, dan validasi format *Conventional Commits* |
| **External Script (Bash/PHP)** | Skrip Bantu Lokal | **Belum ada** | Opsional: helper *secret scanner* lokal (`gitleaks` / regex scanner) |

> [!NOTE]
> Instruksi workspace (`AGENTS.md` / `.agents/rules/`) bersifat **probabilistik** (memandu perilaku AI), sedangkan Git hooks (`.githooks/`) bersifat **deterministik** (menolak keras commit yang melanggar format atau mengandung *secret*). Kombinasi keduanya menghasilkan keandalan tertinggi dengan kompleksitas paling rendah.

```mermaid
flowchart TD
    S1["1. Awal Task: Baseline Snapshot<br/>git status + git diff + staged"] --> S2["2. Implementasi & Testing<br/>PHPUnit / Pint / Build"]
    S2 --> S3["3. Akhir Task: Diff Comparison<br/>Isolasi file task vs perubahan lama"]
    S3 --> S4["4. Update CHANGELOG.md & Cek README.md"]
    S4 --> S5["5. Tampilkan Development Change Summary<br/>+ Proposed Conventional Commit"]
    S5 --> S6{"6. Persetujuan Eksplisit Developer?"}
    S6 -- Belum --> S7["Stop: Tunggu Review / Revisi Commit"]
    S6 -- Disetujui --> S8["7. Selective git add + Secret Gate"]
    S8 --> S9["8. Git Hooks: pre-commit + commit-msg"]
    S9 -- Lulus --> S10["9. Commit & Normal Push ke Upstream"]
```

---

## 9. Functional Requirements

### 9.1 Persistent AI Development Rules (16 Langkah Wajib Pasca-Task)
Setiap kali AI menyelesaikan task implementasi, AI wajib:
1. Mengidentifikasi tujuan task.
2. Memeriksa daftar file yang diubah.
3. Menjalankan `git status --short --branch`.
4. Memeriksa `git diff`.
5. Memeriksa `git diff --cached`.
6. Mengidentifikasi file baru.
7. Mengidentifikasi file dihapus.
8. Mengidentifikasi dampak database (migrasi, index, trigger, MV).
9. Mengidentifikasi perubahan dependensi (`composer.json`/`package.json`).
10. Mengidentifikasi dampak keamanan (auth, PII, CSP, secret).
11. Menjalankan test/validasi yang relevan.
12. Menyusun *Development Change Summary* (berdasarkan *diff* aktual, bukan salinan prompt).
13. Memperbarui `CHANGELOG.md` pada bagian `[Unreleased]`.
14. Mengevaluasi dan memperbarui `README.md` jika perubahan memengaruhi fitur utama, instalasi, env vars, command, arsitektur, API, role, atau deployment.
15. Menyiapkan *Conventional Commit* (judul + body lengkap).
16. Menjalankan gerbang persetujuan Git: berhenti untuk meminta persetujuan developer kecuali developer secara eksplisit mengotorisasi commit/push pada task tersebut.

### 9.2 Standar `CHANGELOG.md`
Menggunakan format **Keep a Changelog** dengan kategori baku: `Added`, `Changed`, `Fixed`, `Security`, `Performance`, `Database`, `Deprecated`, `Removed`, `Documentation`.
- Tanggal hanya ditulis saat rilis resmi (`## [vX.Y.Z] - YYYY-MM-DD`); pekerjaan berjalan masuk ke `## [Unreleased]`.
- Dilarang menghapus histori lama, membuat duplikat, mencatat file cache/generated, atau menyertakan *secret*/data warga.

### 9.3 Standar Conventional Commits
Format: `<type>(<scope>): <description>`  
Tipe baku: `feat`, `fix`, `refactor`, `perf`, `security`, `docs`, `test`, `build`, `ci`, `chore`.  
Body wajib memuat (bila relevan): *Context*, *Problem*, *Root Cause* (hanya jika terbukti), *Solution*, *Impact*, *Testing*, *Database Impact*, dan *Breaking Changes*.

### 9.4 Baseline Change Tracking
- Pada awal task, AI mencatat daftar file yang sudah termodifikasi/untracked milik developer.
- Pada akhir task, AI hanya mengaitkan dan me-*stage* file yang benar-benar bagian dari task (dilarang `git add .` / `git add -A`).
- Jika perubahan developer dan AI tercampur di file yang sama sehingga tidak dapat dipisahkan aman, AI wajib memberi peringatan dan tidak mengeksekusi commit otomatis.

### 9.5 Git Approval Workflow
- **Always Proceed != Persetujuan Git.**
- Tanpa instruksi commit/push eksplisit: AI hanya menyiapkan perubahan, changelog, dan preview commit.
- Dengan instruksi commit/push eksplisit: hanya berlaku untuk **commit biasa dan push biasa** setelah seluruh *pre-push gate* lulus. Dilarang keras `--force`, `--force-with-lease`, `reset --hard`, `clean -fd`, `rebase`, `amend`, atau mengubah remote/upstream.

### 9.6 Session Change Tracking
Untuk task besar/lintas-modul, AI dapat menulis ringkasan ringkas pada log sesi terstruktur (opsional di `docs/changes/YYYY-MM/` atau tercatat pada *body* commit & `CHANGELOG.md`) berisi: Task ID, Tanggal, Judul, Masalah, Solusi, File Terdampak, Dampak DB, Hasil Test, dan Commit Hash.

### 9.7 README Maintenance Policy
Review `README.md` dipicu otomatis apabila task mengubah: fitur/modul utama, langkah instalasi, variabel `.env.example`, skrip Composer/NPM/Artisan, arsitektur/dependensi utama, API publik, hierarki role/izin, atau prosedur deployment aman.

---

## 10. Non-Functional Requirements

- **Rendah Friksi:** Ringkasan perubahan disajikan ringkas dalam format Markdown terstruktur agar dapat dipindai developer dalam < 30 detik.
- **Akurasi Berbasis Bukti:** Tidak boleh ada klaim test lulus, root cause, atau fitur yang tidak diverifikasi dari output terminal/file aktual.
- **Konsistensi Bahasa:** Menggunakan Bahasa Indonesia profesional untuk laporan dan dokumentasi internal, serta bahasa Inggris ringkas atau Indonesia konsisten untuk *Conventional Commits* (direkomendasikan bahasa Inggris untuk judul commit mengikuti pola existing `feat(spatial): ...`, `fix(whatsapp-templates): ...`).

---

## 11. Technical Requirements

- Git >= 2.40 dengan `core.hooksPath=.githooks` (diaktifkan lewat skrip setup lokal).
- Optional: `gitleaks` (Homebrew) untuk pemindaian *secret* cepat di *pre-commit hook*, dengan *fallback* regex Bash bila `gitleaks` belum terpasang.
- Integrasi aturan ke `AGENTS.md` dan `.agents/rules/00-global/`.

---

## 12. Security Requirements

- Memblokir commit jika terdeteksi file `.env`, `.env.local`, `.env.production`, `.vscode/sftp.json`, `*.pem`, `*.key`, `*.sql`, `*.dump`, `*.zip`, `*.geojson` (data mentah), atau pola *secret* (API key, Bearer token, AWS/Pusher/Reverb/WAKU secret, kunci AES/HMAC PII).
- Melarang AI mencetak nilai *secret* ke dalam output chat, `CHANGELOG.md`, maupun *commit body*.
- Memastikan data warga (NIK, KK, nama/alamat nyata) tidak pernah muncul dalam dokumentasi, contoh payload, atau *screenshot*.

---

## 13. Database Requirements

System B tidak memerlukan tabel database aplikasi tambahan. Namun setiap perubahan pada `database/migrations/` wajib dilaporkan secara eksplisit pada bagian `### Database` di `CHANGELOG.md` dan `Database Impact` di *commit body* (termasuk catatan apakah migrasi bersifat *non-blocking*, membutuhkan *backfill*, atau memakai pola *Expand-Migrate-Contract*).

---

## 14. Workflow

1. **Start of Task:** Cek `git status --short` untuk merekam *baseline*.
2. **Execution:** Implementasi kode + jalankan PHPUnit/Pint/build sesuai cakupan.
3. **Inspection:** Analisis `git diff` dan pisahkan perubahan task dari *baseline*.
4. **Documentation:** Perbarui `CHANGELOG.md` (`[Unreleased]`) dan tinjau `README.md`.
5. **Summary & Proposal:** Tampilkan *Development Change Summary* (Task Summary, Technical Changes, Verification, Changelog Preview, Proposed Commit, Git Status).
6. **Approval Gate:** Tunggu konfirmasi developer (atau lanjut jika sudah ada otorisasi eksplisit + semua *gate* lolos).
7. **Commit & Push:** Stage selektif → verifikasi *staged diff* & *secret check* → `git commit` → `git fetch` & cek divergensi → `git push` normal → verifikasi hash & status sinkronisasi.

---

## 15. Sequence Diagrams

Lihat [04-integrated-workflow.md](04-integrated-workflow.md) untuk diagram *sequence* lengkap lintas System B dan System A.

---

## 16. Failure Scenarios

- **Dirty Working Tree Bercampur:** AI berhenti sebelum staging dan meminta klarifikasi file mana yang masuk commit.
- **Secret Terdeteksi di Staged Diff:** Hook `pre-commit` menolak commit; AI melaporkan nama file & jenis temuan tanpa mencetak nilainya.
- **Remote/Upstream Tidak Tersedia atau Divergen:** AI berhenti dengan aman sebelum push, tanpa `rebase`/`reset`/`force`, dan menampilkan langkah manual.
- **Test Gagal:** AI melaporkan kegagalan secara jujur dan tidak mengklaim task siap rilis.

---

## 17. Recovery Strategy

- Jika pesan commit perlu diperbaiki **sebelum** di-push: developer dapat mengoreksi secara eksplisit; AI dilarang melakukan `amend` tanpa perintah eksplisit.
- Jika *secret* terlanjur masuk histori Git: segera rotasi kredensial terkait (prioritas utama), lalu bersihkan histori melalui prosedur insiden keamanan terkontrol oleh pemilik repositori.

---

## 18. Logging & Monitoring

- Jejak perubahan tersimpan permanen di `CHANGELOG.md` dan `git log` (berformat *Conventional Commits*).
- Pelacakan kepatuhan dapat diaudit berkala melalui `git log --oneline -n 20` untuk memastikan tidak ada lagi commit generik `Update`.

---

## 19. Acceptance Criteria

Mengacu pada daftar lengkap di [06-implementation-roadmap.md](06-implementation-roadmap.md#acceptance-criteria-sistem-b--ai-change-management).

---

## 20. Testing Strategy

- Uji hook `commit-msg` dengan judul valid (`feat(survey): ...`) dan tidak valid (`update`, `fix bug`).
- Uji hook `pre-commit` dengan *dummy secret pattern* dan file `.env.test` tiruan (tanpa men-commitnya) untuk memastikan pemblokiran bekerja.
- Uji simulasi *baseline tracking* saat terdapat file lokal termodifikasi sebelum task AI dimulai.

---

## 21. Rollout Strategy

Implementasi pada **Phase 2** di [06-implementation-roadmap.md](06-implementation-roadmap.md): aktivasi aturan di `AGENTS.md` & `.agents/rules/`, inisialisasi `CHANGELOG.md`, pemasangan `.githooks/`, dan uji coba pada 3 task pengembangan nyata.

---

## 22. Implementation Phases

- **MVP (Phase 2):** Workspace rules (`AGENTS.md` + `.agents/rules/00-global/ai-change-management.md`), `CHANGELOG.md`, *Conventional Commits*, *Baseline Tracking*, *Git Approval Gate*, `.githooks/pre-commit` & `commit-msg`, *README Maintenance Policy*.
- **Future Enhancements (Pasca-MVP):** Pembuatan *Release Notes* otomatis dari `CHANGELOG.md`, saran *semantic Git tag* (`vX.Y.Z`), *GitHub Release draft*, generator deskripsi *Pull Request*, dan laporan dampak migrasi/keamanan otomatis.

---

## 23. Risks & Mitigations

Lihat *Threat Model* pada [05-security-and-recovery.md](05-security-and-recovery.md#2-threat-model-terpadu) (termasuk mitigasi *Agent Hallucination*, *Unauthorized Commit*, dan *Secret Leakage*).

---

## 24. Open Questions

Lihat [07-technical-decisions.md](07-technical-decisions.md#pertanyaan-terbuka-yang-membutuhkan-persetujuan-developer).

---

## 25. Future Enhancements

- Generator *Release Notes* & *GitHub Release Draft* berbasis rentang commit (`vX.Y.Z..HEAD`).
- Integrasi GitHub Actions *PR lint* untuk memvalidasi *Conventional Commit* dan pembaruan `CHANGELOG.md` pada setiap Pull Request.
- Analisis dampak regresi otomatis yang memetakan file berubah ke daftar file PHPUnit terkait.
