# 13. Implementation Roadmap — Urutan Implementasi Berbasis Dependensi & Risiko

Urutan fase disusun berdasarkan hasil audit aktual SIDAK — mendahulukan perbaikan fondasi & keamanan kolom `form_answer_id` sebelum backfill massal, lalu cutover bertahap dengan zero downtime.

```mermaid
flowchart LR
    P1["Phase 1\nSchema Expansion\n& Hygiene"] --> P2["Phase 2\nPopulation & Identity\nCore Services"]
    P2 --> P3["Phase 3\nBuilding, Address &\nDomicile Domain"]
    P3 --> P4["Phase 4\nCentralized Sync\nEngine"]
    P4 --> P5["Phase 5\nOPD Hub &\nDomain Projections"]
    P5 --> P6["Phase 6\nBackfill &\nReconciliation"]
    P6 --> P7["Phase 7\nApp Refactoring &\nDual-Read Cutover"]
    P7 --> P8["Phase 8\nSecurity, Testing &\nContract Cleanup"]
```

---

### Phase 1 — Schema Expansion & Pra-Migrasi (Additive Only)
- **Dependensi:** Persetujuan PRD ini & backup penuh database produksi.
- **Ruang Lingkup:**
  - Buat migrasi aditif untuk 20 tabel baru (Population/Identity, Building/Domicile, Dynamic Multi-OPD & Multi-Dataset Registry/Storage/Matching, Governance & Sync Logs).
  - Tambah kolom nullable baru pada `form_answer_locations`, `kks`, `kk_anggotas`, `integrasi_data_opd`, `integrasi_opd_search_index`.
  - Buat seluruh Eloquent Model baru beserta relasi, cast, dan factory untuk testing.
  - Perbaiki segera bug penulisan `form_answer_id` di `SyncKKFromSurveyAnswer` dan `OpdFilterIndexerService` (agar tidak ada lagi baris baru yang kosong `form_answer_id`).
- **Estimasi Risiko:** Sangat Rendah (100% aditif, tidak mengubah perilaku fitur lama).

### Phase 2 — Population Identity & Household Domain Services
- **Dependensi:** Phase 1.
- **Ruang Lingkup:**
  - Implementasi `PersonIdentityService` (resolusi NIK, pembuatan Golden Record `persons`, histori `person_identifiers`, upgrade NIK sementara `00...` → NIK resmi, person merge, parsing multi-format `tgl_lahir` + `birth_date_raw`).
  - Implementasi `HouseholdSyncHandler` untuk `kks` (+`head_of_household_person_id`, `head_presence_status`, SoftDeletes) & `kk_anggotas` temporal (`is_current`, `effective_from`, `effective_to`, `kecamatan_id`, `kelurahan_id`).
  - Implementasi `PersonProfileSyncHandler` (`person_contacts`, `person_educations`, `person_employments`, `person_credentials` dengan fallback `penerbit`/`lembaga_penerbit` & `tahun`/`tahun_terbit`).
  - Unit & Feature Test terisolasi (`DatabaseTransactions` + Factory).

### Phase 3 — Building, Ownership & Domicile History Domain
- **Dependensi:** Phase 2.
- **Ruang Lingkup:**
  - Implementasi `BuildingSyncHandler` (`buildings` dengan PostGIS `point_koordinat`, `form_answer_locations.building_id`, rekalkulasi `family_count` & `occupant_count`).
  - Implementasi `BuildingOwnershipSyncHandler` (memperbaiki bug root-path lama dengan membaca `informasi_bangunan.nik_kepemilikan_bangunan` & `nama_kepemilikan_bangunan` ke `building_ownerships` + link `person_id`).
  - Implementasi `DomicileHistoryService` (non-destructive move di `person_domicile_histories` tanpa memutasi JSON `form_answers` lama).

### Phase 4 — Centralized Synchronization Engine (`PopulationSyncService`)
- **Dependensi:** Phase 2 & Phase 3.
- **Ruang Lingkup:**
  - Orkestrasi `PopulationSyncService` + `survey_sync_logs` (`payload_hash`, idempotensi, transaksi DB, retryable `SyncFormAnswerPopulationJob`).
  - Integrasikan (di balik feature flag `POPULATION_HUB_SYNC_ENABLED`) pada 4 titik tulis: `Api\SurveyController`, `PageFormSurveyAnswer`, `PageDetailBlokSurvey`, `ModalPendataanKeluarga`.
  - Buat command rekonsiliasi `population:reconcile` dan recovery `population:retry-failed-syncs`.

### Phase 5 — Dynamic Multi-OPD & Multi-Dataset Integration Engine
- **Dependensi:** Phase 2 & Phase 4.
- **Ruang Lingkup:**
  - Implementasi Dataset Registry & Schema Versioning (`DatasetRegistryService`, `DatasetSchemaService`, canonical field validation & mapping).
  - Implementasi **API Integration Engine** (`ApiDatasetFetcher`: multi-pattern `by_nik`/`paginated_list`/`full_pull`/`incremental_pull`, nested JSON path, encrypted credentials, Circuit Breaker, retry).
  - Evolusi **Excel Import Engine** (`OpdDynamicImportService` & `TableImportOpdExcel`): multi-sheet detection, optional NIK (mendukung dataset tanpa NIK), dynamic schema mapping, file hash dedup, background `TrackedJob` ke `opd_ingestion_batches` & `opd_dataset_records`.
  - Implementasi **NIK Matching Engine** (`NikMatchingService` → `opd_person_matches`, deteksi `ambiguous`/`conflict` ke `person_data_conflicts`, auto-rematch saat NIK penduduk dikoreksi).
  - Perbarui `OpdFilterIndexerService` untuk mengindeks atribut `is_searchable_facet = true` dari `opd_dataset_records` ke `integrasi_opd_search_index` (menggunakan `form_answer_id`, `dataset_id`, `record_id`, `person_id`).

### Phase 6 — Historical Data Backfill & Full Reconciliation (Staging → Production)
- **Dependensi:** Phase 1–5 lulus pengujian di staging.
- **Ruang Lingkup:**
  - Jalankan `TrackedJob` backfill (Tahap C pada [MIGRATION_STRATEGY.md](./MIGRATION_STRATEGY.md)) pada salinan staging terlebih dahulu: 72.331 `form_answers`, 174.309 `kk_anggotas`, 53.058 `kks`, 9.264 `integrasi_data_opd`.
  - Tangani 17 NIK duplikat, 76 baris `form_answer_id IS NULL`, 7 `tgl_lahir` non-standar, 1 NIK non-16 digit, 41 NIK OPD `NOT_EXIST`.
  - Jalankan seluruh 8 gerbang validasi Tahap D hingga 100% lolos (0 anomali kritis), lalu eksekusi di produksi.

### Phase 7 — Application Refactoring & Gradual Read Cutover
- **Dependensi:** Phase 6 lulus 100% validasi.
- **Ruang Lingkup:**
  - Refaktor seluruh 18 file aplikasi dari `survey_answer_id` → `form_answer_id` (pertahankan alias JSON `'survey_answer_id'` di API mobile).
  - Alihkan komponen baca secara bertahap: `OpdNikInspector` → `TableWargaList` & `SummaryWargaList` → `Api\KKController` & `SurveyController` → `MapDataController` & `InternalMapDataProviderController` → `DashboardService` & Materialized Views → Exports.
  - Bangun & evolusikan 7 modul UI Administrasi Multi-Dataset tanpa hardcoding OPD: **OPD Management**, **Dataset Management (Schema & Versioning)**, **Integration Management**, **Data Import Center**, **Synchronization Center**, **Dataset Explorer**, dan **Data Matching Center**, plus Profil Golden Record Penduduk.

### Phase 8 — Security Hardening, Full Testing & Contract Cleanup
- **Dependensi:** Phase 7 stabil di produksi selama 7–14 hari tanpa error.
- **Ruang Lingkup:**
  - Terapkan `PersonPolicy`, `BuildingPolicy`, migrasi `ScopedByWilayahName` → FK ID, masking NIK/HP & Read-Audit PII.
  - Jalankan full regression test suite (API mobile, Livewire, GIS/MVT, OPD sync, Exports).
  - **Contract Cleanup:** Recreate constraint `integrasi_opd_search_index` pada `form_answer_id`, drop kolom `survey_answer_id` dari `kk_anggotas` & `integrasi_opd_search_index`, drop tabel kosong `building_owners` & `building_owner_records`.
