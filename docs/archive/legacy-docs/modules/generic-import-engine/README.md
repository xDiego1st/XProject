# SIDAK Generic Import Engine — Master PRD & Blueprint

> **Versi Dokumen:** 1.0.0  
> **Tanggal:** 2 Desember 2026  
> **Status:** Draft Blueprint (Menunggu Review & Persetujuan Sebelum Implementasi)  
> **Target Repositori:** SIDAK — Sistem Informasi Data Kependudukan & Kewilayahan Kota Pekanbaru  
> **Direktori Dokumentasi:** `docs/modules/generic-import-engine/`

---

## 1. Ringkasan Eksekutif

**SIDAK Generic Import Engine** adalah infrastruktur inti (*Core Platform Infrastructure*) untuk pemrosesan import data berbasis spreadsheet (`.xlsx`, `.xlsm`, `.xls`, `.csv`) yang **dinamis, reusable, schema-driven, cerdas dalam pemetaan kolom, aman secara otorisasi & integritas relasional, serta skalabel secara asinkron** melalui arsitektur **Scheduler Task V.1.0**.

> [!IMPORTANT]
> **Prinsip Utama Produk:**  
> *"Struktur file adalah tanggung jawab sistem untuk dipahami, bukan pengguna yang harus dipaksa mengikuti satu template Excel tertentu."*

Selama ini, fitur import di SIDAK terfragmentasi menjadi beberapa mekanisme terpisah dengan tingkat kematangan yang sangat timpang. Di satu sisi, modul Integrasi Data OPD (`/opd/import`) sudah memiliki pipeline streaming XML/CSV berkecepatan tinggi dan pengalaman pengguna multi-step yang matang. Di sisi lain, **Import Data Petugas** (`/admin/data/user/user/list`) masih memakai komponen legacy berbasis kolom posisional kaku (bahkan mengalami bug `abort(404)` di `ImportRegistry`), sementara modul **Master Wilayah** (`/data/master/wilayah`) belum memiliki kemampuan import massal sama sekali.

PRD ini merancang **satu mesin import terpusat** yang menggabungkan pengalaman UI/UX terbaik dari **Import Data OPD** (`<x-custom.import.*>` & `import-wizard.css`), mewarisi dan menyempurnakan **100% aturan bisnis serta koreksi kewilayahan Import Data Petugas**, dan menyediakan fondasi **Adapter Pattern + Field Schema Registry** agar seluruh modul SIDAK—dimulai dari **Import Data Petugas** (`UserImportAdapter`) dan **Import Master Wilayah** (`RegionImportAdapter`)—berjalan di atas satu mesin universal.

---

## 2. Enam Pilar Arsitektur Generic Import Engine

1. **Core Import Engine**: Pipeline universal untuk upload aman, *O(1)-RAM streaming reader* (`ZipArchive` + `XMLReader` + `fgetcsv` + `RowRangeReadFilter` fallback), deteksi baris header otomatis, *data profiling*, deduplikasi berbasis staging database, dan laporan eksekusi.
2. **Import Adapter Contract (`ImportAdapterInterface`)**: Lapisan definisi bisnis per entitas yang menentukan *field whitelist* (zero mass-assignment), *unique/composite identifier*, strategi import (`insert_only`, `update_only`, `upsert`, `skip_duplicate`, `reject_duplicate`), relasi antar-tabel, dan *post-persist hooks*.
3. **Field Schema Registry (`FieldSchema` & `FieldSchemaRegistry`)**: Registri metadata deklaratif (key, label, tipe data, wajib/opsional, kamus sinonim/alias multi-bahasa, aturan normalisasi, aturan validasi, sensitivitas PII, dan editabilitas di preview).
4. **8-Layer Intelligent Mapping & Mapping Profile**: Algoritma pemetaan kolom deterministik tanpa ketergantungan wajib pada API AI berbayar—menggabungkan *exact match*, normalisasi agresif tahan typo spasi, kamus sinonim, *token/fuzzy similarity*, *data-type profiling gate* (anti false-positive NIK vs No. HP), histori profil terverifikasi, serta *Confidence Scoring* (`High`, `Medium`, `Low`, `Unmapped`).
5. **Intelligent Region Resolver & Bulk Correction**: Layanan terpadu penyelesaian hierarki wilayah Kota Pekanbaru (`kabupaten_id = 480`: 15 Kecamatan, 83 Kelurahan, 328+ RW) lengkap dengan kamus historis pemekaran (*Tampan*, *Rumbai Pesisir*), pencegahan *silent auto-pick* saat ambigu, validasi parent-child ketat, dan antarmuka koreksi massal per kelompok.
6. **Staging-Backed Safe Execution (`Scheduler Task V.1.0`)**: Tabel staging terindeks (`import_staging_rows`) untuk preview interaktif bebas *payload bloat* Livewire, *inline edit*, *dry-run simulation*, serta eksekusi asinkron `ExecuteGenericImportJob` (`TrackedJob`) di queue `bulk` dengan *Soft Time-Sliced Continuation*, *PostgreSQL Savepoint/Batch Transaction*, dan audit lengkap di `scheduled_task_logs`.

---

## 3. Indeks Dokumentasi PRD

Seluruh rancangan dipecah ke dalam 10 dokumen terstruktur berikut agar langsung dapat dieksekusi oleh *engineering agent* secara bertahap:

| No | Dokumen | Fokus & Isi Utama |
|---|---|---|
| `01` | [01-product-requirements.md](./01-product-requirements.md) | Latar belakang, *problem statement*, visi, tujuan/KPI, ruang lingkup (*in/out of scope*), persona, *user journey*, *Functional & Non-Functional Requirements* (`FR`/`NFR`), aturan bisnis, dan mitigasi risiko. |
| `02` | [02-current-state-audit.md](./02-current-state-audit.md) | Hasil audit kode sumber & database PostgreSQL untuk Import OPD, Import Petugas, Spatial GeoJSON Import, Master Wilayah (`kecamatan`, `kelurahan`, `regional_rws`, `rt`), temuan bug kritis, inventaris aturan bisnis wajib, dan *Capability Comparison Matrix*. |
| `03` | [03-system-architecture.md](./03-system-architecture.md) | Arsitektur tingkat tinggi (5 diagram Mermaid), struktur direktori `app/Services/Import/` & `app/Livewire/Import/`, kontrak PHP 8.5 (`ImportAdapterInterface`, `FieldSchema`, `ImportContext`), serta desain lengkap `UserImportAdapter` dan `RegionImportAdapter`. |
| `04` | [04-data-model.md](./04-data-model.md) | Evaluasi kandidat tabel, ERD Mermaid, spesifikasi 6 tabel inti (`import_jobs`, `import_files`, `import_mappings`, `import_mapping_profiles`, `import_mapping_profile_versions`, `import_staging_rows`), indeks PostgreSQL, JSONB schema, dan kebijakan retensi. |
| `05` | [05-ui-ux-specification.md](./05-ui-ux-specification.md) | Spesifikasi UI/UX Wizard 8 tahap berbasis `<x-custom.import.*>` & `import-wizard.css`, wireframe ASCII lengkap per tahap, integrasi di halaman Petugas & Master Wilayah, kepatuhan Dual-Theme 5 Quad-Ancestor Dark Mode, Select2 wajib search, dan Livewire loading states. |
| `06` | [06-import-workflow.md](./06-import-workflow.md) | State machine langkah demi langkah (Step 1–8), aturan multi-sheet & multi-file, kebijakan formula/merged cells/hidden rows/date serial/scientific notation, *Dry Run Simulation*, serta *Import History & Reprocessing* baris gagal. |
| `07` | [07-validation-and-transformation.md](./07-validation-and-transformation.md) | Algoritma deteksi header, *Smart Data Profiling*, pipeline *Intelligent Column Mapping* 8 lapis, normalisasi format (leading zero, HP `62`, RW/RT 3 digit, tanggal Indonesia, generator `username`/`email` petugas), *Intelligent Region Resolver*, dan deduplikasi. |
| `08` | [08-security-and-performance.md](./08-security-and-performance.md) | Zero-Trust server entity resolution, RBAC & *tenant/wilayah scoping*, proteksi upload (MIME, Zip-Bomb, XXE, formula injection), proteksi password & PII, atomisitas batch + PostgreSQL Savepoint, idempotensi, konkurensi, serta *O(1) RAM streaming & batch lookup*. |
| `09` | [09-implementation-roadmap.md](./09-implementation-roadmap.md) | Roadmap bertahap 6 Fase (Phase 1 Core Engine → Phase 2 Intelligent Mapping → Phase 3 User Adapter → Phase 4 Region Adapter → Phase 5 Advanced Features → Phase 6 QA & Hardening) dengan mekanisme transisi *zero-downtime* via feature flag. |
| `10` | [10-testing-and-acceptance-criteria.md](./10-testing-and-acceptance-criteria.md) | Pedoman keamanan testing (`DatabaseTransactions`, larangan keras ubah password user eksisting), 22 skenario pengujian terverifikasi (`TC-01` s/d `TC-22`), dan matriks verifikasi *Definition of Done*. |

---

## 4. Target Implementasi Awal & Jalur Konvergensi

| Target Modul | Route / URL Saat Ini | Adapter Engine | Strategi Integrasi UI | Status Rancangan |
|---|---|---|---|---|
| **Import Data Petugas** | `/admin/data/user/user/list` (`admin.users.index`) | `UserImportAdapter` | Menggantikan `<livewire:data.table-import-excel type="petugas" />` di `TableUserList` secara mulus via feature flag | Siap Fase 3 |
| **Import Master Wilayah & Target RW** | `/data/master/wilayah` (`admin.master.wilayah.index`) | `RegionImportAdapter` | Panel wizard collapsible di atas 6 Metric Cards pada `MasterWilayahIndex` (mempertahankan *Hierarchical Region Cards*) | Siap Fase 4 |
| **Import Pelanggan Arsip (Legacy)** | Komponen `TableImportExcel` (`type="legacy_customer"`) | `LegacyCustomerImportAdapter` | Migrasi opsional pasca stabilisasi Fase 4 | Konvergensi Fase 5 |
| **Import Data OPD & Spasial GeoJSON** | `/opd/import`, `/data/master/blok-bangunan` | `OpdDatasetImportAdapter`, `MapBlockImportService` | Berbagi `StreamingSpreadsheetReader`, `IntelligentRegionResolver`, dan `<x-custom.import.*>` | Konvergensi Fase 5 |

---

## 5. Prinsip & Batasan Non-Negosiasi (*Guardrails*)

> [!CAUTION]
> **Seluruh agent coding dan developer WAJIB mematuhi daftar larangan & kewajiban berikut:**
> 1. **Dilarang memaksa pengguna memakai satu template Excel kaku** — sistem wajib mendeteksi header, sheet, dan sinonim kolom secara dinamis.
> 2. **Dilarang membuat dua mesin import terpisah** — baik Import Petugas maupun Import Master Wilayah (serta modul masa depan) wajib memakai satu `Core Import Engine` dan satu komponen UI `UniversalImportWizard`.
> 3. **Dilarang menghilangkan aturan bisnis `PetugasImport`** — generator `username` (termasuk penanganan inisial `M.Akhyar` dan disambiguasi `pd_asal`), generator `email`, normalisasi HP `62`, padding `rw` 3 digit, strip `=`, auto-assign role `USER`, dan koreksi wilayah Pekanbaru wajib dipertahankan 100%.
> 4. **Dilarang mengubah/menimpa/mereset password akun eksisting** saat update user melalui import (dan saat pengujian PHPUnit).
> 5. **Dilarang melakukan auto-mapping atau auto-koreksi wilayah berisiko tinggi secara diam-diam** (contoh: kolom numerik NIK dipetakan ke No. HP, atau `"Tampan"` otomatis dipaksa ke satu kecamatan pemekaran) tanpa konfirmasi eksplisit pengguna.
> 6. **Dilarang memutasi tabel bisnis utama sebelum tahap eksekusi dikonfirmasi** dan **dilarang mengaktifkan operasi destruktif (hapus/replace massal) secara default**.
> 7. **Dilarang melakukan mass-assignment langsung** dari input Excel ke model Eloquent; seluruh kolom wajib melewati whitelist `FieldSchemaRegistry`.
> 8. **Wajib menjaga integritas relasi & Hierarchical Region Cards**: `RegionImportAdapter` tidak boleh menghapus record wilayah atau mengganti primary key `id`, dan halaman `/data/master/wilayah` wajib mempertahankan tampilan *Hierarchical Region Cards*.
> 9. **Wajib mematuhi standar UI & Infrastruktur SIDAK**: `<x-custom.import.*>`, `import-wizard.css`, 5 Quad-Ancestor Dark Mode Selectors, Select2 dengan `data-search="on"` & `minimumResultsForSearch: 0`, Livewire loading states aman (`style="display: none;"`, tanpa `.d-flex` pada host `wire:loading`), `<x-custom.table.pagination>`, dan `TrackedJob` (`Scheduler Task V.1.0`).
