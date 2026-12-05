# Archive Index — Dokumentasi Historis & Warisan (384 File Dipertahankan Utuh)

## 1. Kebijakan Pengarsipan (*Zero-Deletion Policy*)
Karena workspace **xProject** tidak memiliki repositori `.git` aktif, seluruh **384 file dokumentasi lama** yang digantikan pada rekonstruksi ini **tidak dihapus permanen**, melainkan dipindahkan utuh ke bawah `docs/archive/legacy-docs/` dengan mempertahankan struktur folder aslinya. Sementara itu:
- `docs/standards/` (**6 file**) dipertahankan di lokasi aslinya agar referensi dari `AGENTS.md` tetap valid.
- `docs/assets/` (**13 file**) dipertahankan di lokasi aslinya (catatan: 11 screenshot PNG di `docs/assets/screenshots/` adalah UI warisan SELARAS/UPT PAL Pekanbaru dan tidak ditautkan pada dokumentasi v2.0 baru).
- Total pelestarian: `384 (arsip) + 6 (standards) + 13 (assets) = 403 file` (**100% aset historis aman, 0 dihapus**).

> **Peringatan Penggunaan:** File di dalam `docs/archive/legacy-docs/` **BUKAN sumber kebenaran** bagi pengembangan xProject saat ini. Sebagian besar berisi referensi proyek terdahulu (PATEN/e-Surat, SIDAK, SELARAS/UPT PAL, SURVEYOR) serta 674 tautan internal yang sudah rusak. Gunakan [Indeks Dokumentasi Utama](../README.md) sebagai referensi aktif.

---

## 2. Katalog Folder Terarsip (`docs/archive/legacy-docs/`) & Peta Retensi Pengetahuan

| Path di `docs/archive/legacy-docs/` | Jumlah File | Klasifikasi Forensik | Alasan Pengarsipan | Lokasi Pengetahuan Unik yang Diserap |
| :--- | :---: | :--- | :--- | :--- |
| `README.md` | 1 | `Outdated`, `Broken Reference` | Berjudul "Dokumentasi Resmi PATEN" dengan 8/8 link mati (`e-surat-prd/`, `installation/`). | Digantikan penuh oleh [`docs/README.md`](../README.md). |
| `prd-client-vs-server-state-boundary.md`, `prd-dual-theme-dark-light-mode.md`, `prd-sidebar-realtime-counter-invalidation.md` | 3 | `Partially Accurate` (SELARAS-branded) | PRD terpisah di root dengan branding lama. | Standar diserap ke [`development/coding-conventions.md`](../development/coding-conventions.md) & [`modules/core-settings-and-ui/README.md`](../modules/core-settings-and-ui/README.md). |
| `prd/projectstarter-platform-core-modernization/` | 16 | **`Accurate` (Historical Blueprint)** | Blueprint desain pra-implementasi v2.0; kini digantikan dokumentasi kondisi kode aktual. | Seluruh **16 `DEC-01`..`DEC-16`**, NFR, & kontrak IoC diserap ke [`overview/project-overview.md`](../overview/project-overview.md) & [`architecture/module-architecture.md`](../architecture/module-architecture.md). |
| `prd/` (lainnya: `00`–`09`, `README.md`) | 11 | `Outdated` (10), `Partially Accurate` (1) | PRD SURVEYOR Pekanbaru & SELARAS LLTT. | Pola Livewire `08-Dinamis-Form-Best-Practices` diserap ke [`modules/ext-dynamic-forms/README.md`](../modules/ext-dynamic-forms/README.md) & [`development/troubleshooting.md`](../development/troubleshooting.md). |
| `architecture/` | 4 | `Outdated`, `Misleading`, `Broken Reference` | Skala role `1–5`, migrasi `01_core..05_features`, 23 link mati. | Digantikan 5 dokumen baru di [`docs/architecture/`](../architecture/system-architecture.md). |
| `audit/` | 13 | `Outdated`, `Broken Reference` | 2 audit historis SELARAS (Oct–Nov 2026) dengan 165 link mati `SELARAS/`. | Temuan yang masih relevan dikonfirmasi ulang di [`docs/audit/audit-summary.md`](../audit/audit-summary.md) & [`quality/technical-debt.md`](../quality/technical-debt.md). |
| `security/data-protection/` | 14 | `Partially Accurate` (5), `Outdated` (9 SIDAK) | 9 dokumen khusus migrasi SIDAK (`kk_anggotas`, `opd_*`) & 43 link mati. | Spek `AES-256-GCM`, Blind Index, Key Rotation, & STRIDE `T1–T9` diserap ke [`security/security-overview.md`](../security/security-overview.md). |
| `sidak-reconstruction/` | 15 (`14 md` + `1 json`) | `Outdated`, `Broken Reference` | Laporan rekonstruksi Surveyor->SIDAK & snapshot 440 user SIDAK. | Pola `HasPolymorphicMedia` PG diserap ke [`development/troubleshooting.md`](../development/troubleshooting.md). |
| `modules/` (55 subfolder + 4 root `.md`) | **282** | Campuran: 51 aktif usang, **88 klaster duplikat** (Audit 58, Storage 11, Notif 8, Pagination 7, Autofill 4), 32 ops/mobile lama, **111 murni legacy SIDAK/PATEN/LLTT** | Terfragmentasi parah, 290 link mati, bertentangan dengan `DEC-02`/`DEC-08`/`DEC-11`. | Dikonsolidasikan menjadi **21 dossier modul akurat** di [`docs/modules/`](../modules/README.md) (termasuk [`smart-navigation-confirmation/README.md`](../modules/smart-navigation-confirmation/README.md)). |
| `ui-ux/public-redesign/` | 10 | `Outdated` (0% eksis) | Portal publik PATEN e-Surat yang sudah dihapus penuh (`DEC-02`). | Tidak relevan untuk xProject v2.0. |
| `ai-agent/` | 6 | `Outdated`, `Misleading`, `Broken Reference` | Merujuk 7 skill SELARAS tak eksis & sidebar LLTT (25 link mati). | Token `--sb-*` & catatan aturan `.agents/` dicatat di audit. |
| `api/`, `bug/`, `development/`, `prompts/`, `rules/`, `sop/`, `testing/`, `ui/` | 9 | `Outdated`, `Incomplete`, `Broken Reference` (`bug/README.md` 0 byte) | Stub lama SURVEYOR/SELARAS dengan 42 link mati. | SLA P1–P4 -> [`operations/monitoring.md`](../operations/monitoring.md); coding standards & modal 0ms -> [`development/coding-conventions.md`](../development/coding-conventions.md). |

---

## 3. Dokumen Terkait
- [Documentation Forensic Audit Report](../audit/documentation-audit.md)
- [Documentation Validation Report](../audit/documentation-validation.md)
- [Dokumentasi Utama xProject](../README.md)
