# 09 — Roadmap Implementasi Bertahap (*Implementation Roadmap*)

> **Dokumen:** 09-implementation-roadmap.md  
> **Strategi Rilis:** Inkremental 6 Fase dengan *Feature Flag Cutover* agar fitur lama tetap berjalan stabil tanpa regresi selama masa transisi.

---

## 1. Diagram Ketergantungan Antar-Fase (*Phase Dependency Flow*)

```mermaid
flowchart LR
    P1["Fase 1: Generic Core Engine & DB"] --> P2["Fase 2: Intelligent Mapping, Profiling & Region Resolver"]
    P2 --> P3["Fase 3: Migrasi Import Data Petugas (UserImportAdapter)"]
    P2 --> P4["Fase 4: Import Master Wilayah (RegionImportAdapter)"]
    P3 --> P5["Fase 5: Advanced Features & Konvergensi Modul"]
    P4 --> P5
    P5 --> P6["Fase 6: Testing, Security Hardening & Benchmark"]
```

---

## 2. Rincian Fase Implementasi, Deliverable, & Exit Criteria

### Fase 1 — Generic Core Engine & Fondasi Basis Data
**Tujuan:** Membangun mesin inti reusable, struktur tabel staging PostgreSQL, kontrak adapter, dan kerangka UI Wizard standar SIDAK.

- **Deliverable Kode:**
  1. Konfigurasi `config/import.php` (batas ukuran file, ukuran chunk `500`, `fast_preview_threshold = 2500`, retensi `7`/`30`/`365` hari, dan registrasi adapter).
  2. Migrasi PostgreSQL 6 tabel inti: `import_jobs`, `import_files`, `import_mappings`, `import_mapping_profiles`, `import_mapping_profile_versions`, `import_staging_rows` + model Eloquent di `app/Models/Import/`.
  3. Kontrak & DTO: `ImportAdapterInterface`, `AbstractImportAdapter`, `FieldSchema`, `FieldSchemaRegistry`, `ImportContext`, `ImportAdapterRegistry`, dan Enum `ImportJobStatus`, `ImportStrategy`, `FieldDataType`, `StagingRowStatus`.
  4. `StreamingSpreadsheetReader` (mengekstrak & merapikan logika `extractFastWorksheetInfo`, `extractFastXlsxSampleRows`, `streamXlsxSheetRows`, `streamCsvSheetRows`, dan `RowRangeReadFilter` dari `OpdDynamicImportService` dengan tambahan proteksi Zip-Bomb & Zip-Slip).
  5. `ImportFileService` (private storage `storage/app/private/imports/`, validasi `finfo` MIME, SHA-256 checksum).
  6. `ImportJobPolicy` + `ImportExecutionService` + `ExecuteGenericImportJob` (`extends TrackedJob`, `bulk` queue, time-slice `420s`, PostgreSQL `SAVEPOINT` per baris, `ScheduledTaskLog`).
  7. Base UI Livewire `App\Livewire\Import\UniversalImportWizard` memakai `<x-custom.import.wizard-shell>`, `<x-custom.import.stepper>`, `<x-custom.import.dropzone>`, `<x-custom.import.step-footer>`, `resources/css/components/import-wizard.css`, Select2 search, dan `<x-custom.table.pagination>`.
  8. Command pembersihan `import:cleanup-stale` terjadwal harian.
- **Exit Criteria:**
  - `php artisan migrate` sukses tanpa error di PostgreSQL.
  - Komponen `UniversalImportWizard` dapat menjalankan alur end-to-end dengan *Dummy Test Adapter* pada PHPUnit (upload, baca streaming, staging, eksekusi job `bulk`, laporan akhir).

---

### Fase 2 — Intelligent Mapping, Data Profiling, Normalisasi, & Region Resolver
**Tujuan:** Memberikan kecerdasan dinamis tanpa ketergantungan template serta menyatukan koreksi kewilayahan Pekanbaru.

- **Deliverable Kode:**
  1. `HeaderDetectionEngine` (skor heuristik baris `1..30` + handle *horizontal merged headers* + output confidence & tabel inspektor 15 baris).
  2. `DataProfilingService` (`nik_16`, `phone_id`, `email`, `kemendagri_code`, `rw_rt`, `date`, `boolean`, `integer`, `decimal`, `text`, deteksi leading zero & CSV `E+` corruption warning).
  3. `IntelligentMappingEngine` (8 lapis deterministik + L7 *Anti-False-Positive Profiling Gate* + bipartite conflict resolution + interface opsional AI hint yang non-blocking).
  4. `MappingProfileService` (simpan profil, versioning, rekomendasi otomatis overlap $\ge 70\%$, validasi kompatibilitas `schema_fingerprint`).
  5. `NormalizationAndTransformPipeline` (sanitasi `=`, invisible chars, leading zero, HP `62`, RW/RT 3-digit, tanggal multi-format Indonesia, raw vs normalized vs final tracking).
  6. `IntelligentRegionResolver` (konsolidasi logika `PetugasImport` + `RegionReconciliationService` + kamus pemekaran *Tampan* / *Rumbai Pesisir* + anti silent auto-pick saat ambigu) + UI **Step 4 Bulk Region Correction**.
- **Exit Criteria:**
  - Uji unit membuktikan file header baris ke-4 dengan variasi nama Indonesia/Inggris/Singkatan terdeteksi benar ($\ge 90\%$ akurasi), `NIK` tidak pernah auto-mapped ke `no_wa`, dan *"Tampan"* memicu kandidat non-destruktif tanpa menebak buta.

---

### Fase 3 — Migrasi Import Data Petugas (`UserImportAdapter`)
**Tujuan:** Menghidupkan kembali dan memodernisasi Import Data Petugas di `/admin/data/user/user/list` sambil menjaga 100% aturan bisnis eksisting dan menutup celah bug/otorisasi.

- **Deliverable Kode:**
  1. `UserImportAdapter` mengimplementasikan seluruh 10 aturan bisnis `PetugasImport`:
     - Strip `=` awal sel.
     - Generator `username` (`M.Akhyar` → `akhyar`), disambiguasi nama sama + `pd_asal` beda (zero N+1), generator `email` (`{$username}@gmail.com`).
     - Normalisasi `no_wa` (`62...`) dan `rw`/`rt` (`002`).
     - Resolusi `kecamatan_id` & `kelurahan_id` Pekanbaru + **memanggil `User::syncWilayahNames()`** untuk sinkronisasi `users.kecamatan` & `users.kelurahan`.
     - Auto-assign role `'USER'` + auto-sync `RegionalRw` & `RegionalRwAssignment`.
     - **Partial update safety** (kolom tak terpetakan tidak ditimpa) & **larangan mutlak mengubah `password` user eksisting**.
     - Otorisasi `UserPolicy` (`create`, `createWithPayload`) + `ScopeUser` (`ADMIN-KECAMATAN`, `ADMIN-KELURAHAN`).
  2. Perbaikan bug `404` pada `App\Imports\ImportRegistry` untuk menjaga kompatibilitas mundur sementara selama masa transisi.
  3. Integrasi ke `TableUserList` (`table-user-list.blade.php`) di balik **Feature Flag** (`iam_feature_flags` atau `config('import.use_generic_engine_for_petugas')`):
     - Saat flag `true`: tombol `"Import Excel"` membuka `<livewire:import.universal-import-wizard entity="petugas" />`.
     - Saat flag `false`: fallback aman ke komponen lama.
- **Exit Criteria:**
  - Seluruh test paritas `PetugasImport` vs `UserImportAdapter` lulus 100%.
  - Pengujian terverifikasi oleh admin kecamatan & kelurahan (scope isolation) serta update ribuan petugas tanpa menyentuh password user eksisting.

---

### Fase 4 — Implementasi Import Master Wilayah (`RegionImportAdapter`)
**Tujuan:** Menambahkan kemampuan import massal yang aman terhadap relasi FK pada `/data/master/wilayah` tanpa merusak dashboard *Hierarchical Region Cards*.

- **Deliverable Kode:**
  1. `RegionImportAdapter` untuk `kecamatan`, `kelurahan` (`pos_code`), dan `regional_rws` (`rw`, `name`, `target_final`, `is_active`).
  2. Validasi ketat hierarki `Kecamatan → Kelurahan → RW`, pemblokiran mutasi primary key `id`, pemblokiran delete/re-parenting otomatis, serta agregasi aman bila file mengandung kolom `RT`.
  3. Integrasi wajib `RegionalTargetService::updateTarget()` setiap kali `target_final` RW berubah agar `regional_rw_target_histories` selalu mencatat snapshot histori dan `user_activity_logs` merekam jejak audit.
  4. Otorisasi sesuai `RegionalRwPolicy` (`ADMIN-KECAMATAN` terkunci kecamatan, `ADMIN-KELURAHAN` terkunci kelurahan).
  5. Integrasi tombol `"Import Wilayah & Target RW"` pada `<x-custom.table.executive-header>` `<x-slot:actions>` di `MasterWilayahIndex` (`master-wilayah-index.blade.php`) + auto-refresh kartu hierarki & flush cache `master_wilayah:realization:v1:*` setelah eksekusi selesai.
- **Exit Criteria:**
  - Halaman `/data/master/wilayah` tetap mempertahankan 100% *Hierarchical Region Cards Dashboard* dan query budget awalnya saat wizard tertutup.
  - Import RW & Target RW berhasil menciptakan snapshot histori target serta menolak pemindahan paksa kelurahan antar kecamatan.

---

### Fase 5 — Fitur Lanjutan (*Advanced Features*) & Konvergensi Ekosistem
**Tujuan:** Melengkapi fitur produktivitas operasional dan menyatukan modul import lain agar menggunakan mesin bersama.

- **Deliverable Kode:**
  1. **Inline Preview Cell Editing** pada Step 5 modal detail baris dengan re-validasi langsung & audit log `manual_edits`.
  2. **Dry Run Simulation** penuh pada Step 6 dengan laporan proyeksi insert/update/skip/error.
  3. **Import History Modal (`ImportHistoryModal`)**, **Error Report Export (`.xlsx` aman formula injection)**, dan **Reprocessing Baris Gagal** (`parent_job_id`).
  4. **Historical Mapping Intelligence**: peningkatan skor rekomendasi berdasarkan pola pemetaan terkonfirmasi di `import_mappings` per aktor/scope.
  5. **Konvergensi Bertahap**:
     - `LegacyCustomerImportAdapter` (mempensiunkan `TableImportExcel` & `GenericExcelImport`).
     - Mengalihkan `MapBlockImportService` agar menggunakan `IntelligentRegionResolver` bersama sebagai *single source of truth* rekonsiliasi wilayah Pekanbaru.
     - Menjadikan `StreamingSpreadsheetReader` sumber tunggal pembacaan Excel bagi `OpdDynamicImportService`.
- **Exit Criteria:**
  - Seluruh fitur advanced berfungsi tanpa regresi dan duplikasi kode reader/region resolver antar modul tereliminasi.

---

### Fase 6 — Testing Menyeluruh, Audit Keamanan, & Optimasi Performa
**Tujuan:** Menjamin kesiapan produksi dengan pembuktian benchmark dan verifikasi penuh.

- **Deliverable:**
  1. Eksekusi penuh test suite `tests/Unit/Import/*` dan `tests/Feature/Import/*` (mencakup seluruh 22 skenario di Dokumen `10`).
  2. Audit keamanan ulang: verifikasi `ImportJobPolicy`, Zip-Bomb, XXE, formula injection ekspor, enkripsi PII `nik`, dan perlindungan password.
  3. Pengukuran *Benchmark Nyata* (1.000, 10.000, dan 50.000 baris pada `.xlsx` & `.csv`) untuk mendokumentasikan konsumsi RAM puncak, waktu eksekusi queue, dan query count per batch.
  4. Verifikasi visual UI di Light Mode, Dark Mode (`5 Quad-Ancestor Selectors`), Blue Super App & Emerald Theme, serta viewport mobile (`375px` & `768px`).
  5. Pengaktifan permanen feature flag & penghapusan kode legacy `TableImportExcel` setelah masa observasi selesai.
- **Exit Criteria:**
  - Seluruh 15 poin *Definition of Done* terverifikasi lolos 100%, nol test di-skip, nol error di console/log Laravel, dan dokumentasi hasil benchmark tercatat.
