# Documentation Forensic Audit & Reconstruction Report (Phase 8 & 9)

Dokumen ini melaporkan hasil audit forensik menyeluruh atas **403 file eksisting di `docs/`** sebelum rekonstruksi, temuan kontradiksi terhadap source code, klaster duplikasi, daftar **10 bidang pengetahuan unik yang berhasil dipertahankan**, serta ringkasan rekonstruksi struktur baru `docs/`.

---

## 1. Ringkasan Forensik Korpus Dokumentasi Lama (403 File)

| Metrik Forensik | Hasil Terukur |
| :--- | :--- |
| **Total File Awal di `docs/`** | **403 file** (`389` Markdown = `4,01 MB` / `57.953` baris, `13` aset visual di `docs/assets/`, `1` JSON snapshot `docs/sidak-reconstruction/user_baseline_snapshot.json`) |
| **File Kosong (`0 byte`)** | **1 file:** `docs/bug/README.md` |
| **Duplikat Identik Byte-per-Byte** | `0` (namun ditemukan **5 klaster duplikasi topik masif** meliputi **88 file** di `docs/modules/`!) |
| **Broken Relative Links** | **674 broken links** (terbanyak: `modules/` 290, `audit/` 165, `standards/` 51, `security/` 43, `sidak-reconstruction/` 27, `ai-agent/` 25, `architecture/` 23) |
| **Kontaminasi Domain Warisan** | **326 dari 389 file Markdown** (`83.8%`) mengandung **5.948 kemunculan** istilah SIDAK / PATEN / SELARAS / e-Surat / SURVEYOR / UPT PAL / LLTT / Pekanbaru |
| **Aset Visual (`docs/assets/` — 13 file)** | `logo.svg` (**Accurate**); `github-banner.svg` (**Partially Accurate** — masih tertulis `v1.0` & `Tailwind CSS`); **seluruh 11 PNG di `docs/assets/screenshots/` adalah `Outdated / Misleading`** (tangkapan layar lama **SELARAS / UPT PAL Pekanbaru** dari 10 Nov 2026) |

---

## 2. Klasifikasi Forensik per Direktori Lama (Phase 8.2)

| Direktori Lama | File | Broken Links | Klasifikasi Phase 8.2 | Disposisi Rekonstruksi |
| :--- | :---: | :---: | :--- | :--- |
| `docs/README.md` + 3 `prd-*.md` | 4 | 8 | `Outdated`, `Broken Reference`, `Partially Accurate` | **Arsipkan** -> diganti `docs/README.md` baru; standar state-boundary/dark-mode/counter diserap ke `development/coding-conventions.md` |
| `docs/prd/projectstarter-platform-core-modernization/` | 16 | 0 | **`Accurate` (Blueprint `DEC-01`..`DEC-16`)** | **Serap seluruh `DEC-01..16` & NFR/Risk Register**, lalu arsipkan utuh ke `archive/legacy-docs/prd/` |
| `docs/prd/` (lainnya: `00`–`09`, `README`) | 11 | 0 | `Outdated` (10 SURVEYOR/SELARAS), `Partially Accurate` (`08-Dinamis-Form`) | **Serap `08-Dinamis-Form-Best-Practices`**, lalu arsipkan |
| `docs/architecture/` | 4 | 23 | `Outdated`, `Misleading`, `Broken Reference` | **Arsipkan** -> diganti 5 dokumen akurat di `docs/architecture/` |
| `docs/audit/` | 13 | 165 | `Outdated`, `Broken Reference` (SELARAS Oct–Nov 2026) | **Cross-check temuan masih terbuka** (`faker`, `dompdf`/`fpdf`, `vendor.css`, `sidebar.blade.php`), lalu arsipkan |
| `docs/standards/` | 6 | 51 | `Partially Accurate` (4), `Outdated` (2) | **Dipertahankan di `docs/standards/`** (agar path di `AGENTS.md` tidak patah!) + ditautkan dengan disclaimer dari `coding-conventions.md` |
| `docs/security/data-protection/` | 14 | 43 | `Partially Accurate` (5 spek kripto/STRIDE), `Outdated` (9 SIDAK) | **Serap spek AES-256-GCM, Blind Index, Key Mgmt, & STRIDE T1–T9** ke `security/security-overview.md`, lalu arsipkan |
| `docs/sidak-reconstruction/` | 15 | 27 | `Outdated`, `Broken Reference` (+ JSON snapshot 440 user SIDAK) | **Serap pola `HasPolymorphicMedia` PG**, lalu arsipkan |
| `docs/ai-agent/` | 6 | 25 | `Outdated`, `Broken Reference`, `Misleading` (7 skill tak eksis) | **Serap token `--sb-*`**, lalu arsipkan |
| `docs/ui-ux/public-redesign/` | 10 | 0 | **`Outdated` (100% Nonexistent PATEN e-Surat)** | **Arsipkan penuh** (0% eksis di xProject) |
| `docs/modules/` (55 folder + 4 root) | 282 | 290 | **Group A (51):** Active tapi usang/salah skema; **Group B (88):** 5 klaster duplikat (Storage 11, Audit 58, Autofill 4, Notif 8, Pagination 7); **Group C (32):** Superseded ops/mobile; **Group D (111):** 17 folder murni legacy SIDAK/PATEN/LLTT (0% eksis) | **Serap seluruh pengetahuan unik -> tulis ulang 21 dossier akurat di `docs/modules/`** (termasuk `smart-navigation-confirmation/` untuk menjaga referensi `AGENTS.md`), lalu arsipkan 282 file lama |
| `docs/api/`, `bug/`, `development/`, `prompts/`, `rules/`, `sop/`, `testing/`, `ui/` | 9 | 42 | `Outdated`, `Incomplete`, `Broken Reference`, `Accurate` (`coding-standards.md`) | **Serap SLA P1–P4, coding-standards, client-side modal**, lalu arsipkan |
| `docs/assets/` | 13 | — | `Accurate` (`logo.svg`), `Partially Accurate` (`github-banner.svg`), **`Outdated/Misleading` (11 PNG)** | **Dipertahankan di `docs/assets/`** (0 file dihapus; 11 screenshot SELARAS tidak lagi disematkan sebagai UI v2.0 & dijadwalkan ganti di Stage 3) |

---

## 3. Delapan Kontradiksi Utama Dokumentasi Lama vs. Source Code Aktual
1. **Identitas Brand:** `docs/README.md` tertulis **PATEN** (link mati ke `e-surat-prd/`), `architecture/api/standards` tertulis **SURVEYOR**, `audit`/`screenshots` tertulis **SELARAS / UPT PAL Pekanbaru**; kode aktual adalah **ProjectStarter v2.0 (`xProject`)**.
2. **Skala Role:** Dokumen lama mengklaim level `1–5` atau `>= 8` atau `1–3`; kode aktual (`config/platform.php:29-34`) menggunakan skala **`0–100`**.
3. **Struktur Migrasi:** `database-architecture.md` menggambarkan partisi `01_core..05_features` & tabel lama; kode aktual menggunakan baseline `0001_01_01..05` + `database/migrations/extensions/<key>/`.
4. **Backup Restore:** `02-backup-center/PRD.md` menulis Web UI Restore Wizard; kode aktual (`DEC-11`, `BackupRestoreCommand`) membatasi ketat **CLI-only**.
5. **Kriptografi Audit:** `unified-audit-management/` menulis 4 tabel + `SHA256(prev+json+APP_KEY)`; kode aktual (`DEC-08`, `SystemAuditLog`) memakai 1 tabel partisi bulanan + **`HMAC-SHA-256`**.
6. **CSP Engine:** Modul 48 mewajibkan `spatie/laravel-csp`; kode aktual memakai native `CspNonceService` + `SecurityHeaders` (tanpa `spatie/laravel-csp`).
7. **Portal Publik & Login 3D:** 10 file `ui-ux/public-redesign/` + modul 20/23/24/36/47 mendokumentasikan portal publik, FAQ, dan login maskot 3D; kode aktual (`DEC-02`, `DEC-03`) menghapus total semuanya.
8. **Ekstensi `workflow`:** Bahkan `README.md` & `scripts/` modern masih mengklaim **11 ekstensi** termasuk `workflow`, padahal `config/platform.php` hanya mendaftarkan **10** (0 kode PHP/UI).

---

## 4. Sepuluh Bidang Pengetahuan Unik yang Berhasil Dipertahankan
Seluruh pengetahuan bernilai dari dokumen lama telah diverifikasi dan diserap ke struktur baru sebelum pengarsipan:
1. 16 Keputusan Arsitektur (`DEC-01`..`DEC-16`) -> `overview/project-overview.md`.
2. Spesifikasi `AES-256-GCM`, Blind Index `HMAC-SHA-256`, Key Rotation & STRIDE Threat Model `T1–T9` -> `security/security-overview.md`.
3. Prinsip "Audit the Auditors", `X-Correlation-ID`, & `REVOKE` PostgreSQL -> `mechanisms/logging-audit.md` & `modules/core-audit-ledger/README.md`.
4. Tata kelola IAM 6-tahap, anti-eskalasi & Sudo Mode -> `mechanisms/authorization.md` & `modules/core-iam/`.
5. State machine OTP Email/WA & anti-enumerasi -> `mechanisms/authentication.md`.
6. Kebijakan Backup CLI-only, Manifest Berkas & Safe Quarantine -> `mechanisms/file-storage.md` & `operations/backup-recovery.md`.
7. Livewire Dynamic Form best practices (`wire:key` UUID, nested array) & schema-driven auto-fill -> `modules/ext-dynamic-forms/README.md` & `development/troubleshooting.md`.
8. Standar Dual-Theme 5 Quad-Ancestor, Anti-FOUC, Client-Side Modal 0ms, Pagination, & Shimmer -> `development/coding-conventions.md` + `docs/standards/` terpelihara.
9. Arsitektur Smart Navigation Confirmation (`isSafeDestination`, `noopener,noreferrer`, `purgeOrphanedBackdrops`) -> `modules/smart-navigation-confirmation/README.md`.
10. Tuning PostgreSQL OLTP (`random_page_cost=1.1`, `jit_above_cost=500000`), pola `HasPolymorphicMedia`, & tabel SLA insiden P1–P4 -> `quality/performance-audit.md`, `development/troubleshooting.md`, `operations/monitoring.md`.

---

## 5. Dokumen Terkait
- [Archive Index (384 Legacy Files)](../archive/README.md)
- [Documentation Validation Report](documentation-validation.md)
- [Final Executive Audit Report](audit-summary.md)
