# Arsitektur Multi-OPD Data Isolation (Fondasi Tenant Scoping)

> **Dokumen:** `docs/modules/admin-opd/DATA_ISOLATION.md`  
> **Lingkup:** Mekanisme isolasi data lintas OPD (*fail-closed*), pewarisan kepemilikan (*ownership inheritance*), standar scoping untuk seluruh 16 domain query, dan audit endpoint existing yang berpotensi bocor.

---

## 1. Prinsip Dasar Isolasi Multi-OPD

1. **Zero Trust pada Input Klien:** Parameter `opd_id`, `dataset_id`, `pd_asal`, `indicator_id`, `visualization_id`, `widget_id`, `batch_id`, `record_id`, `drilldown_key`, `layer_code`, maupun `filter_code` yang dikirim dari URL, query string, POST body, AJAX, atau payload komponen Livewire **tidak pernah dipercaya** sebagai bukti kepemilikan.
2. **Authoritative Server Context:** Satu-satunya sumber kebenaran scope adalah `OpdScopeResolverService::resolve(auth()->user())`.
3. **Fail-Closed Default:** Bila context bernilai `DENIED` (mis. `ADMIN-OPD` tanpa `pd_asal` valid atau instansi nonaktif), **setiap** query builder harus menerapkan `->whereRaw('1 = 0')` dan setiap aksi mutasi/baca detail harus mengembalikan `403 Forbidden` (atau `404 Not Found` untuk mencegah enumerasi ID dataset OPD lain).
4. **No Existence Leakage:** Pesan error, dropdown autocomplete, badge counter, tooltip, API response, dan error report import **tidak boleh** membocorkan nama OPD lain, nama dataset lain, jumlah record OPD lain, maupun fakta bahwa suatu NIK terdaftar di OPD lain.

---

## 2. Diagram Pewarisan Kepemilikan Dataset & Entitas Turunan (Mermaid #3)

```mermaid
erDiagram
    USERS ||--o| OPDS : "mapped via UPPER(TRIM(pd_asal))"
    OPDS ||--o{ OPD_DATASETS : "owns (opd_id)"
    OPD_DATASETS ||--o{ OPD_DATASET_CONNECTIONS : "inherits via dataset_id"
    OPD_DATASETS ||--o{ OPD_DATASET_SCHEMAS : "inherits via dataset_id"
    OPD_DATASET_SCHEMAS ||--o{ OPD_DATASET_FIELDS : "inherits via schema_id"
    OPD_DATASETS ||--o{ OPD_INGESTION_BATCHES : "inherits via dataset_id"
    OPD_DATASETS ||--o{ OPD_DATASET_RECORDS : "inherits via dataset_id"
    OPD_DATASET_RECORDS ||--o{ OPD_DATASET_RECORD_HISTORIES : "inherits via record_id & dataset_id"
    OPD_DATASETS ||--o{ OPD_PERSON_MATCHES : "inherits via dataset_id"
    OPD_DATASETS ||--o{ OPD_NIK_SYNC_STATES : "inherits via dataset_id"
    OPD_DATASETS ||--o{ OPD_SYNC_RUNS : "inherits via dataset_id"
    OPD_DATASETS ||--o{ OPD_CALLBACK_EVENTS : "inherits via dataset_id"
    OPD_DATASETS ||--o{ ANALYTICS_INDICATORS : "owner_opd_id & dataset_id"
    ANALYTICS_INDICATORS ||--o{ ANALYTICS_VISUALIZATIONS : "inherits via indicator_id"
    ANALYTICS_INDICATORS ||--o{ ANALYTICS_DRILLDOWN_CONFIGS : "inherits via indicator_id / dataset_id"
    OPDS ||--o| ANALYTICS_DASHBOARDS : "owns OPD dashboard (opd_id)"
    ANALYTICS_DASHBOARDS ||--o{ ANALYTICS_DASHBOARD_WIDGETS : "contains (dashboard_id, owner_opd_id)"
    OPD_DATASETS ||--o{ ANALYTICS_MAP_LAYERS : "inherits via dataset_id"
    OPD_DATASETS ||--o{ ANALYTICS_MAP_FILTERS : "inherits via dataset_id"
```

---

## 3. Matriks Scoping Wajib pada 16 Domain Query

Setiap lapisan query pada 16 domain berikut **WAJIB** memanggil helper `OpdScopeResolverService` (atau `scopeForOpdActor(Builder $q, User $actor)` pada model Eloquent yang mendelegasikan ke service yang sama):

| # | Domain Resource | Tabel Database | Jalur Kepemilikan | Aturan Isolasi untuk `ADMIN-OPD` (`ctx.opdId`) |
|---:|---|---|---|---|
| 1 | **Master OPD** | `opds` | `opds.id` | `WHERE opds.id = ctx.opdId AND opds.is_active = true` |
| 2 | **Dataset** | `opd_datasets` | `opd_datasets.opd_id` | `WHERE opd_datasets.opd_id = ctx.opdId` |
| 3 | **Dataset Records** | `opd_dataset_records` | `dataset_id → opd_datasets.opd_id` | `WHERE dataset_id IN (ctx.allowedDatasetIds)` (selalu divalidasi di backend) |
| 4 | **Record Histories** | `opd_dataset_record_histories` | `dataset_id → opd_datasets.opd_id` | `WHERE dataset_id IN (ctx.allowedDatasetIds)` |
| 5 | **Import Batches** | `opd_ingestion_batches` | `dataset_id → opd_datasets.opd_id` | `WHERE dataset_id IN (ctx.allowedDatasetIds)` |
| 6 | **Source / API Connections** | `opd_dataset_connections`, `opd_data_sources` | `dataset_id → opd_datasets.opd_id` / `legacy_opd_data_source_id` | Hanya koneksi milik `ctx.allowedDatasetIds`; `auth_credentials` & `callback_secret` tetap terenkripsi & tidak pernah bisa dibaca OPD lain |
| 7 | **API Synchronization & Callbacks** | `opd_sync_runs`, `opd_callback_events`, `opd_nik_sync_states` | `dataset_id → opd_datasets.opd_id` | `WHERE dataset_id IN (ctx.allowedDatasetIds)` (**hapus** klausa `orWhereNull('opd_id')` di `OpdDashboard:358` untuk `ADMIN-OPD`!) |
| 8 | **Analytics Indicators** | `analytics_indicators` | `owner_opd_id` + `dataset_id → opd_datasets.opd_id` | `WHERE owner_opd_id = ctx.opdId AND source_type != 'population_master'` (dan jika `cross_dataset`, `join_config.target_dataset_id` wajib juga milik `ctx.opdId`) |
| 9 | **Analytics Rules** | `analytics_indicators.filter_rules` + `join_config` | Di dalam `analytics_indicators` | Validasi field hanya dari schema aktif `dataset_id` milik sendiri; blokir `target_dataset_id` lintas OPD |
| 10 | **Visualizations** | `analytics_visualizations` | `indicator_id → analytics_indicators.owner_opd_id` | `WHERE EXISTS (SELECT 1 FROM analytics_indicators i WHERE i.id = indicator_id AND i.owner_opd_id = ctx.opdId)` |
| 11 | **Dashboard & Widgets** | `analytics_dashboards`, `analytics_dashboard_widgets` | `dashboards.opd_id`, `widgets.owner_opd_id` | Hanya boleh baca/ubah dashboard dengan `opd_id = ctx.opdId` dan widget dengan `owner_opd_id = ctx.opdId` |
| 12 | **Drilldown Configs & Universal Table** | `analytics_drilldown_configs` + `UniversalTableQueryService` | `dataset_id` / `indicator_id` | Blokir `category IN ('survey', 'person', 'cross_opd')` lintas OPD dan blokir `pbb_status` jika OPD bukan pemilik dataset PBB; wajib assert kepemilikan `dataset_id` & `indicator_id` |
| 13 | **Map Layers & Filters** | `analytics_map_layers`, `analytics_map_filters` | `dataset_id → opd_datasets.opd_id` | `WHERE dataset_id IN (ctx.allowedDatasetIds)` + wajib `allow_gis_indexing = true` & non-`top_secret` |
| 14 | **Population GIS & Block Details** | `form_answers`, `form_answer_locations`, `kk_anggotas`, `opd_person_matches` | `EXISTS` match ke `ctx.allowedDatasetIds` | Hanya survei yang memiliki minimal 1 kecocokan valid di `ctx.allowedDatasetIds` (lihat [POPULATION_GIS.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/POPULATION_GIS.md)) |
| 15 | **NIK Inspection & Matching Center** | `ExecutiveNikInspector`, `OpdNikInspector`, `OpdMatchingCenter` | `dataset_id → opd_datasets.opd_id` | Pencarian blind index `HMAC-SHA-256` hanya pada `ctx.allowedDatasetIds`; informasi warga SIDAK hanya tampil jika cocok dengan minimal 1 dataset OPD sendiri |
| 16 | **Recap, Export & AI Analysis** | `TableOpdDataRecap`, `ExportUniversalAnalyticsTableJob`, `OpdDataRecapExport`, `AnalyticsAiIntelligenceService` | `dataset_id → opd_datasets.opd_id` | Export hanya untuk dataset milik sendiri ke storage privat; AI Wali Kota (`ExecutiveAiAssistant`) diblokir 403; rekomendasi AI Studio (`AnalyticsAiIntelligenceService`) hanya memprofil dataset milik `ctx.opdId` |

---

## 4. Audit Endpoint & Livewire Action yang Berpotensi Bocor (Temuan Aktual)

Setiap titik masuk berikut **telah diaudit langsung di source code** dan wajib diperkeras saat implementasi:

| Komponen / Controller | Method / Endpoint Aktual | Celah Isolasi Aktual | Perbaikan Wajib |
|---|---|---|---|
| `OpdList` (`/opd/sources`) | `mount()`, `prepareEditOpd($opdId)`, `saveOpd()`, `prepareEditDataset($datasetId)`, `saveDataset()`, `prepareSchemaEditor($datasetId)`, `deleteDatasetDirect($id)`, `resetDatasetDataDirect($id)`, `reorderOpds()` | Mengunci `SUPER-ADMIN` saja; tidak ada cek kepemilikan `$datasetId` per OPD; `saveDataset()` percaya `$this->datasetOpdId` dari properti Livewire. | Ganti guard ke `opd.scope`; blokir `prepareCreateOpd`/`prepareEditOpd`/`saveOpd`/`deleteOpd`/`reorderOpds` khusus `SUPER-ADMIN`; paksa `$this->datasetOpdId = $ctx->opdId` untuk `ADMIN-OPD` dan panggil `assertOwnsDataset()` pada setiap aksi dataset. |
| `TableImportOpdExcel` (`/opd/import`) | `mount()`, `updatedSelectedMasterOpdId()`, `updatedSelectedDatasetId()`, `syncSelectionFromRecap()`, `executeImport()`, `createQuickOpd()` | Query param `?dataset={id}` atau Livewire state tampering dapat memilih dataset OPD lain; `isCreatingNewOpd` bisa membuat instansi OPD baru. | Paksa `$this->selectedMasterOpdId = $ctx->opdId`, tolak `?dataset=` milik OPD lain dengan `403/404`, nonaktifkan & blokir `createQuickOpd` untuk `ADMIN-OPD`, validasi ulang kepemilikan sebelum dispatch `ImportOpdDynamicExcelJob`. |
| `OpdScanProgressController` | `GET /opd/scan-progress/{token}` | Membaca `Cache::get("opd_scan:{$token}")` tanpa cek `user_id` / `opd_id`. | Simpan `user_id` & `opd_id` di payload cache scan; kembalikan `403` jika pemilik token tidak cocok. |
| `TableOpdDataRecap` (`/opd/recap`) | `mount()`, `initializeSelectionAndSchema()`, `updatedSelectedDatasetId()`, `exportExcel()`, `viewDetail($recordId)` | Fallback baris 172 memilih dataset pertama dengan data se-kota jika kosong; tidak ada ownership check pada `?dataset=` atau `$recordId`. | Jika OPD belum punya dataset, tampilkan *Empty State* edukatif (JANGAN fallback ke dataset OPD lain!); validasi kepemilikan pada setiap aksi, export, dan detail record. |
| `OpdDashboard` (`/opd/dashboard`) | `render()`, `triggerSyncAll()`, `triggerSyncOpd()`, `triggerSyncDataset()`, `retryFailed()`, `cancelRunningSync()`, `toggleOpdStatus()` | Jika `pd_asal` kosong mengembalikan seluruh 12 OPD; `cancelRunningSync()` menghapus seluruh antrean `opd-sync` lintas OPD; `recentCallbacks` & `health` bersifat global. | Blokir `triggerSyncAll`, `cancelRunningSync` global, dan `toggleOpdStatus` untuk `ADMIN-OPD`; scope seluruh metrik, `recentSyncRuns`, `recentCallbacks`, dan `triggerSyncDataset` ketat ke `$ctx->opdId`. |
| `AnalyticsStudioPage` (`/analytics/studio`) | `mount()`, `selectDatasetForProfiling($id)`, `saveIndicator()`, `editIndicator($id)`, `deleteIndicator($id)`, `saveVisualization()`, `saveWidget()`, `selectDrilldownConfig($key)` | Semua method menerima ID langsung tanpa ownership check; `source_type = 'population_master'` & `cross_dataset` ke OPD lain terbuka; `syncDashboardWidgetsAuto()` menimpa dashboard default Wali Kota. | Validasi ownership di setiap method; kunci `source_type` untuk `ADMIN-OPD`; tulis widget ke dashboard milik OPD (`opd_id = $ctx->opdId`); cegah menyentuh widget/indikator `owner_opd_id !== $ctx->opdId`. |
| `UniversalTableQueryService` | `fetchPage()`, `resolveAndAuthorizeContext()`, `streamChunks()` | `studio_preview_override` hanya cek `SUPER-ADMIN`; mode `pbb_status`, `cross_opd_filter_codes`, `survey_answers`, `population_master` belum menolak `ADMIN-OPD`. | Tolak mutlak `survey_answers` & `population_master` global untuk `ADMIN-OPD`; verifikasi `dataset_id`, `indicator_id`, `cross_opd_filter_codes`, dan `studio_preview_override.dataset_id` milik `$ctx->opdId`. |
| `ExecutiveIntelligenceDashboard` | `render()`, `openUniversalTable()`, `openDrillDown()`, `askQuestion()`, `refreshExecutiveData()` | Memuat dashboard global, hero stats 4 sektor lintas OPD, freshness semua OPD, regional matrix lintas OPD, dan AI Assistant Wali Kota. | Pisahkan jalur eksekusi `ADMIN-OPD` ke dataset & dashboard instansinya sendiri; blokir `askQuestion()` (AI Wali Kota) dengan 403; gunakan cache key bertenant `opd_{id}`. |
| `ExecutiveNikInspector` | `inspectNik()`, `refreshDataset($datasetId)`, `refreshAllApiDatasets()` | Query `KkAnggota` global sebelum cek OPD; query semua `Opd` aktif; `refreshDataset($datasetId)` tidak cek kepemilikan OPD; expose NIK plaintext & raw JSON. | Scope `loadMasterOpdsWithDatasets()` ke `$ctx->opdId`; cek match di dataset OPD sendiri terlebih dahulu; masking wajib + audit ke `SensitiveDataAuditLogger`. |
| `InternalMapDataProviderController` & `MapOpdCatalogService` | `listKoordinat()`, `viewportClusters()`, `viewportPoints()`, `detailKoordinat()`, `searchWarga()`, `tableData()`, `exportData()`, `summary()`, `opdCatalog()`, `opdDatasetRecords()`, `dynamicLayers()`, `dynamicLayerData()`, `getKependudukanBlockMvtTile()` | `MapOpdCatalogService::authorizeHouseAccess()` fail-open (`allowed: true` di baris 100); `buildCatalogForHouse()` mengembalikan semua 12 OPD; `dynamicLayers` & `bapenda_pbb_status` tidak membatasi ke OPD milik `ADMIN-OPD`; `detailKoordinat` mengirim `nama*` & `no_hp` plaintext. | Terapkan scope `'opd_matched'` pada `SpatialAuthorizationService` & `KependudukanMapQueryService`; fail-closed `authorizeHouseAccess()`; filter `opdCatalog`, `opdDatasetRecords`, `dynamicLayers`, `dynamicLayerData`, dan MVT/filter hanya ke dataset milik `$ctx->opdId`; masking penuh di server. |

---

## 5. Immutability Ownership Rules

1. **Ownership Tidak Bisa Dipindah oleh Non-`SUPER-ADMIN`:**
   - Field `opd_datasets.opd_id`, `opd_ingestion_batches.dataset_id`, `analytics_indicators.owner_opd_id`, `analytics_dashboards.opd_id`, dan `analytics_dashboard_widgets.owner_opd_id` bersifat **immutable** bagi `ADMIN-OPD`.
   - Model observer / service layer menimpa atau menolak setiap upaya perubahan `opd_id` / `owner_opd_id` saat `update()` oleh `ADMIN-OPD`.
2. **Penghapusan Dataset oleh `ADMIN-OPD` vs Penghapusan Instansi OPD:**
   - `ADMIN-OPD` **tidak boleh** menghapus instansi OPD induk (`opds`).
   - Penghapusan/reset dataset miliknya sendiri (jika diizinkan oleh permission `opd.datasets.manage_own`) tetap harus melewati `OpdCascadeDeletionService` dengan verifikasi kepemilikan (`$dataset->opd_id === $ctx->opdId`), verifikasi password akun saat ini, konfirmasi kode dataset, alasan, dan pencatatan audit kritis — dan hanya membersihkan tabel milik dataset tersebut tanpa pernah menyentuh `persons`, `kks`, `buildings`, atau `form_answers`.
