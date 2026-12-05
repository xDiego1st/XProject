# PRD: Unified Dynamic Indicator Builder & Drilldown Query Parity Engine (SIDAK v2.3)

**Status:** Diterapkan (Core Parity & Studio Alignment) + Roadmap Fase Lanjutan  
**Modul:** Executive Intelligence Dashboard, Analytics Studio (`indicator_builder`), Universal Dynamic Data Table  
**Tanggal:** November 2026  
**Target URL:** `/executive-intelligence`, `/analytics/studio?tab=indicator_builder`

---

## 1. Latar Belakang & Analisis Insiden (Root Cause Analysis)

### 1.1 Kasus Nyata: Card Summary *Total Pedagang CFD*
Pada halaman `/executive-intelligence`, indikator **Total Pedagang CFD** (dari dataset OPD Disperindag yang menerapkan pola `person_domicile` seperti indikator *Pedagang Pasar* `kpi_disperindag_pedagang_pasar` / `dataset_id = 22`) menampilkan total **44 Data** beserta rincian teratas berdasarkan dimensi **`person_kecamatan`** (misalnya **BINAWIDYA = 11 Data / 25%**) dengan pengaturan:
- **Kelompokkan Berdasarkan (Group By):** `person_kecamatan`
- **Mode Resolusi Filter Wilayah (`regional_resolution_mode`):** `person_domicile` (*Gunakan Domisili Warga Tersurvei via NIK*)

Namun ketika pengguna mengklik baris **BINAWIDYA (11 Data)** atau tombol **Lihat Data**, modal `UniversalDynamicDataTableModal` menampilkan:
> *"Tidak Ada Data yang Cocok — Coba ubah kata kunci pencarian atau reset filter dinamis untuk melihat data indikator."*

### 1.2 Lima Akar Masalah Teknis Hasil Audit Forensik
Audit menyeluruh antara `AnalyticsQueryEngine`, `AnalyticsRuleCompiler`, `DrilldownConfigRegistryService`, `UniversalColumnResolverService`, `UniversalTableQueryService`, dan `AnalyticsStudioPage` (`?tab=indicator_builder`) menemukan **5 celah paritas**:

| # | Komponen / Pengaturan Builder | Perilaku di `AnalyticsQueryEngine` (Card/Chart) | Perilaku Sebelumnya di `UniversalTableQueryService` (Lihat Data) | Dampak ke Pengguna |
| :--- | :--- | :--- | :--- | :--- |
| **1** | **Relasi NIK & Dimensi `person_kecamatan` / `person_kelurahan` + `person_domicile`** | Menggunakan `LEFT JOIN LATERAL` ke `opd_person_matches -> kk_anggotas -> form_answers -> kecamatans/kelurahans` (`pdom`), mengelompokkan nilai kosong sebagai `'BELUM TERSURVEI'` | Tidak memiliki `LATERAL JOIN pdom`. Memetakan `person_kecamatan` ke `r.mapped_payload->>'person_kecamatan'` (selalu `NULL`) dan mengabaikan `regional_resolution_mode = 'person_domicile'` saat filter kecamatan dipilih | Drilldown dimensi `person_kecamatan` (mis. `BINAWIDYA`) atau filter wilayah `person_domicile` selalu mengembalikan **0 baris** |
| **2** | **Lifecycle Filter (`deleted_at` & `record_status`)** | Memfilter `r.deleted_at IS NULL AND r.record_status = 'active'` | Hanya memfilter `r.dataset_id = ?` | Hitungan total baris antara Card vs Modal berpotensi tidak sama jika terdapat arsip/soft-delete |
| **3** | **Sumber `cross_dataset` & `join_config`** (`intersect`, `not_exists`, `require_person_matched`) | Mengevaluasi `join_config` terhadap `dataset_id` utama + `EXISTS` / `NOT EXISTS` ke `target_dataset_id` via `extracted_nik_hash` | `DrilldownConfigRegistryService` mengarahkan `cross_dataset` ke `cross_opd_table_profile` (`queryCrossOpd()`) yang mengabaikan `dataset_id`, `join_config`, dan `filter_rules` indikator | Klik *Lihat Data* pada indikator irisan/irisan negatif antar-OPD menampilkan data salah atau kosong |
| **4** | **Entity `population_master`** (`persons`, `buildings`, `kks`) + `filter_rules` + `Group By` | `computePopulationMaster()` sebelumnya hanya mendukung `persons` dan mengabaikan `buildings`, `kks`, serta `filter_rules` dinamis | `UniversalTableQueryService` hanya memiliki adapter `population_persons`; tidak ada adapter `population_buildings` maupun `population_kks` | Indikator berbasis Bangunan atau Kartu Keluarga tidak bisa dihitung maupun dilihat rincian datanya |
| **5** | **`AnalyticsStudioPage` (`?tab=indicator_builder`)** | Live preview & `saveIndicator()` menyimpan seluruh field ke `analytics_indicators` | View memakai variabel mati `$builderFields` (kolom drilldown tersembunyi), `openPreviewUniversalTable()` tidak mengirim pengaturan yang belum disimpan (`studio_preview_override`), baris preview tidak bisa diklik, dan kontrol `require_person_matched` / `normalize_dimension` / `value_to` range absen | Admin/Analis tidak dapat mengonfigurasi & menguji semua opsi secara *what-you-see-is-what-you-get* |

---

## 2. Arsitektur Solusi: Unified Query Parity Engine

Prinsip desain utama: **Single Source of Truth untuk Kompilasi Rule, Join Relasi Warga, dan Resolusi Dimensi**. Tidak boleh ada logika SQL filter/dimensi yang ditulis ganda secara berbeda antara Card KPI (`AnalyticsQueryEngine`) dan Modal Rincian (`UniversalTableQueryService`).

```mermaid
flowchart LR
    Studio["Analytics Studio (indicator_builder)"] -->|buildTransientIndicatorModel + studio_preview_override| Modal["UniversalDynamicDataTableModal"]
    Exec["Executive Intelligence Card / Chart"] -->|indicator_id + selected_dimension / selected_region| Modal
    Modal --> UTQS["UniversalTableQueryService"]
    Engine["AnalyticsQueryEngine (Card KPI & Series)"] --> ARC["AnalyticsRuleCompiler (AST -> PostgreSQL)"]
    UTQS --> ARC
    Engine --> Pdom["1:1 LATERAL JOIN pdom (opd_person_matches -> kk_anggotas -> form_answers -> kec/kel)"]
    UTQS --> Pdom
    UTQS --> Registry["DrilldownConfigRegistryService (Auto-Heal & Sync)"]
    UTQS --> ColRes["UniversalColumnResolverService (Virtual person_* + Dynamic Columns)"]
```

### 2.1 Audit Matriks Kompatibilitas Pengaturan `indicator_builder`

Semua pengaturan di tab **Builder Indikator** kini dijamin sinkron 1:1 antara **Preview Live**, **Card Summary (`AnalyticsQueryEngine`)**, dan **Modal Lihat Data (`UniversalTableQueryService`)**:

| Pengaturan Builder | Kolom DB / Konfigurasi | Dukungan Card KPI (`AnalyticsQueryEngine`) | Dukungan Lihat Data (`UniversalTableQueryService`) |
| :--- | :--- | :--- | :--- |
| **Sumber Data (`source_type`)** | `opd_dataset`, `opd_dataset_unnested`, `cross_dataset`, `population_master` | Didukung penuh (`opd_dataset_unnested` memakai `jsonb_array_elements` / record base sesuai rule) | `cross_dataset` diarahkan ke `opd_dataset_table_profile` dengan `join_config`; `population_master` mendukung `persons`, `buildings`, `kks` |
| **Entitas Master (`target_entity`)** | `persons`, `buildings`, `kks` (untuk `population_master`) | `computePopulationMaster()` + `populationFieldSqlMap()` & `resolvePopulationDimensionExpr()` | Adapter `queryPopulationMaster()` untuk `persons`, `buildings`, `kks` + `fetchPersonRowDetail()`, `fetchBuildingRowDetail()`, `fetchKkRowDetail()` |
| **Fungsi Agregasi (`aggregation_method`) & `metric_field`** | `COUNT`, `COUNT_DISTINCT`, `SUM`, `AVG`, `MIN`, `MAX`, `RATIO` | `buildAggregationSqlExpression()` | Selain paginasi baris data (`total`), menghitung **reconciled_metric_label** secara *single-pass* di query modal sehingga nilai `SUM`/`AVG`/`RATIO` ikut tampil di header modal |
| **Kondisi Filter (`filter_rules`)** | AST `{ logic: AND/OR, conditions: [{ field, operator, value, value_to }] }` | `AnalyticsRuleCompiler::compile()` | `AnalyticsRuleCompiler::compile()` + diagnosa 4 tahap (`AnalyticsZeroResultDiagnosticService`) |
| **Semua Operator Rule** | `=`, `!=`, `>`, `>=`, `<`, `<=`, `contains`, `not_contains`, `starts_with`, `in`, `not_in`, `is_empty`, `is_not_empty`, `is_numeric`, `not_numeric`, `between`, `date_range` | Didukung penuh (`AnalyticsRuleCompiler::compileOperatorOnTextExpression()`) | Didukung penuh pada `opd_dataset`, `cross_dataset`, dan `population_master` + UI `value_to` untuk `between`/`date_range` dan penyembunyian input untuk operator tanpa nilai |
| **Field Khusus & Virtual** | `match_status`, `person_kecamatan`, `person_kelurahan`, `source_record_key`, `extracted_nik_hash` | `AnalyticsRuleCompiler::resolveFieldSqlExpression()` dengan `$hasPersonDomicileJoin` | Tersedia di dropdown **Kondisi Filter**, **Group By**, dan **Kolom Default Modal**; `UniversalColumnResolverService` mengekspos `person_kecamatan` & `person_kelurahan` otomatis |
| **Dimensi Pengelompokan (`default_dimension_field`)** | Field payload apa pun atau field relasi (`person_kecamatan`, `person_kelurahan`, `match_status`, kolom master) | `COALESCE(NULLIF(TRIM(expr), ''), 'Tidak Diketahui')` atau `'BELUM TERSURVEI'` untuk `person_*` | Menyamakan perlakuan `'BELUM TERSURVEI'` dan `'Tidak Diketahui'` saat drilldown sehingga klik bucket kosong pada chart tetap menampilkan seluruh baris tanpa match |
| **Normalisasi Dimensi (`normalize_dimension`)** | Boolean (`UPPER(TRIM(...))`) | Mengelompokkan `"Binawidya"` dan `"BINAWIDYA "` ke satu grup | Filtering drilldown memakai ekspresi normalisasi yang identik + UI toggle tersedia di Studio |
| **Mode Resolusi Wilayah (`regional_resolution_mode`)** | `dataset_field` vs `person_domicile` | Memilih kolom/ekspresi `pdom.kec_name` / `pdom.kel_name` vs field dataset saat filter wilayah aktif | `queryOpdDataset()` dan `resolveSelectedRegionClause()` memakai `pdom` saat mode `person_domicile` dan mendeteksi field wilayah dataset secara dinamis (`detectDatasetRegionField()`) saat `dataset_field` |
| **Wajib Padan NIK (`require_person_matched`)** | `join_config.require_person_matched` | Menambahkan kondisi `r.match_status = 'matched'` | Identik pada `queryOpdDataset()` + UI checkbox tersedia di Studio |
| **Irisan Antar-Dataset (`join_config`)** | `target_dataset_id`, `join_mode` (`intersect` / `not_exists`) | `EXISTS` / `NOT EXISTS` pada `opd_dataset_records r2` aktif via `extracted_nik_hash` | Identik pada `queryOpdDataset()` menggunakan alias `r2` dengan filter `deleted_at IS NULL AND record_status = 'active'` |
| **Kolom Default Modal (`drilldown_columns`)** | Array field paths pilihan admin | Tidak mempengaruhi angka KPI | Diteruskan ke `UniversalColumnResolverService::applyDrilldownConfigOverride()` termasuk saat Live Preview Studio (`studio_preview_override`) |

---

## 3. Desain Kinerja & Ketahanan Skala PostgreSQL

Untuk menjamin waktu respons `< 150ms` di lingkungan produksi dengan puluhan hingga ratusan ribu `opd_dataset_records` dan data kependudukan:

1. **Lazy 1:1 `LATERAL JOIN pdom` Hanya Bila Dibutuhkan**
   - Join ke `opd_person_matches -> kk_anggotas -> form_answers -> kecamatans/kelurahans` hanya disuntikkan (`$needsPersonDomicileJoin = true`) ketika salah satu dari kondisi berikut terpenuhi:
     - `regional_resolution_mode === 'person_domicile'`
     - `default_dimension_field` atau `selected_dimension_field` berupa `person_kecamatan` / `person_kelurahan`
     - `filter_rules` mereferensikan `person_kecamatan` / `person_kelurahan` (`AnalyticsRuleCompiler::referencesPersonDomicile()`)
     - `selected_region` aktif pada mode `person_domicile`
   - Pembatasan `ORDER BY CASE WHEN opm.match_status = 'verified' THEN 0 ELSE 1 END, opm.id DESC LIMIT 1` menjamin relasi **1:1** tanpa duplikasi baris (`row fan-out`).

2. **Pemanfaatan Indeks Komposit PostgreSQL yang Sudah Ada**
   - `idx_odr_active_dataset_status` (`opd_dataset_records(dataset_id, record_status, match_status) WHERE deleted_at IS NULL`)
   - `idx_odr_nik_hash_dataset_active` (`opd_dataset_records(extracted_nik_hash, dataset_id) WHERE deleted_at IS NULL AND extracted_nik_hash IS NOT NULL`)
   - `idx_opm_record_active` (`opd_person_matches`)
   - `idx_kk_anggotas_person_current` (`kk_anggotas`) & `idx_kk_anggotas_kk_id` (`kk_anggotas`)

3. **Zero Full-Scan Dropdown Filter Dinamis**
   - Pada `UniversalTableQueryService::buildOpdDynamicFilterDefinitions()`, opsi filter dropdown untuk `person_kecamatan` dan `person_kelurahan` tidak melakukan `SELECT DISTINCT` ke tabel fakta besar, melainkan membaca langsung dari master `kecamatans` / `kelurahans` yang di-cache (`Cache::remember`) ditambah opsi eksplisit `'BELUM TERSURVEI'`.

4. **0ms App-Shell Shimmer & Non-Blocking Query Modal**
   - `UniversalDynamicDataTableModal::openModal()` membuka modal secara instan tanpa menjalankan query berat di request pembuka (`#[Computed] tableData` dimuat setelah modal tampil melalui shimmer frame + progressive transition).
   - `batchResolveRecordLocations()` menyelesaikan lokasi kec/kel pada baris yang hanya berada di halaman aktif (`LIMIT 25/50`) menggunakan satu batch query (`WHERE IN`) — bebas N+1.

5. **Single-Pass Metric Reconciliation**
   - Saat indikator menggunakan agregasi selain `COUNT` (mis. `SUM(nilai_bantuan)` atau `AVG`), `reconciled_metric_label` dihitung dalam satu pass SQL agregat terhadap query yang sama dengan tabel aktif sehingga badge header modal selalu konsisten dengan angka pada Card.

---

## 4. Keamanan, Privasi PII & Otorisasi

1. **Isolasi Akses Indikator (`isAccessibleBy`) & Studio Override Guard**
   - `UniversalTableQueryService::resolveAndAuthorizeContext()` memvalidasi hak akses user terhadap `AnalyticsIndicator` maupun `OpdDataset`.
   - Flag `studio_preview_override` **dibatasi ketat secara eksplisit hanya untuk peran `SUPER-ADMIN`** (`$user->hasRole('SUPER-ADMIN')`), sehingga peran lain tidak pernah dapat menyuntikkan konfigurasi filter atau dataset arbitrer dari client payload.
2. **Keamanan Ekspresi SQL & Field Identifier**
   - Seluruh nama field payload disanitasi via `AnalyticsRuleCompiler::sanitizeFieldPath()` (whitelist karakter aman `[a-zA-Z0-9_.]`) sebelum masuk ke JSONB path `mapped_payload->>'...'`, sedangkan nilai kondisi wajib menggunakan **parameter binding PDO (`?`)**.
   - Entitas `population_master` hanya memetakan field melalui whitelist `populationFieldSqlMap()` tanpa interpolasi identifier bebas.
3. **Masking NIK Pada Detail Drawer**
   - `opd_dataset_records` menautkan warga via `extracted_nik_hash` (SHA-256), dan `opd_person_matches` terhubung lewat relasi terenkripsi/terindeks di backend.

---

## 5. Roadmap Fitur Lanjutan (Fase Berikutnya)

Fitur berikut direkomendasikan sebagai peningkatan bertahap setelah *Core Parity* stabil di produksi **[PROPOSED / ROADMAP]**:

### Fase 2A — Unit / Grain Switcher pada Modal *Lihat Data* `[PROPOSED]`
- **Masalah Bisnis:** Ketika indikator memakai `COUNT_DISTINCT(nik)` atau `COUNT_DISTINCT(no_kk)` pada dataset OPD yang memiliki >1 baris per warga (mis. penerima bantuan multi-tahap), angka Card menampilkan jumlah *Warga Unik* sementara tabel default menampilkan *Baris Record OPD*.
- **Solusi Teknis:** Menambahkan toggle pill **Mode Tampilan: Baris Record vs Entitas Unik** (`grain = record | distinct_entity`) menggunakan `DISTINCT ON (expr)` / sub-aggregation yang tetap terpaginasi cepat di PostgreSQL.

### Fase 2B — Multi-Level Hierarchical Drill-Through `[PROPOSED]`
- **Masalah Bisnis:** Eksekutif sering ingin menelusuri `Kecamatan -> Kelurahan -> Daftar Data Warga/Pedagang` langsung dari modal tanpa kembali ke halaman utama.
- **Solusi Teknis:** Menambahkan komponen breadcrumb stack di header `UniversalDynamicDataTableModal` yang memungkinkan klik nilai dimensi tingkat 1 (`BINAWIDYA`) melakukan *sub-grouping* ke tingkat 2 (`person_kelurahan`) sebelum turun ke baris record individual.

### Fase 2C — Cross-Dataset Enriched Columns & Diff Inspector `[PROPOSED]`
- **Masalah Bisnis:** Pada indikator bertipe `cross_dataset` (mis. Pedagang CFD yang juga menerima Bantuan UMKM), pengguna ingin melihat atribut kunci dari kedua dataset secara berdampingan.
- **Solusi Teknis:** Mengizinkan `join_config.preview_fields` memilih hingga 3 kolom dari `target_dataset_id` untuk dirender melalui batch lookup `WHERE extracted_nik_hash IN (...)` pada halaman aktif saja (mempertahankan *query budget* O(page_size)).

### Fase 2D — Scheduled Rollup & Query Timeout Guardrail `[PROPOSED]`
- **Masalah Bisnis:** Melindungi worker PHP-FPM dan DB PostgreSQL saat dataset OPD tumbuh menembus `> 500.000` baris dengan filter kompleks (`contains` / JSON nested).
- **Solusi Teknis:** Memasang batas `SET LOCAL statement_timeout = '8000ms'` pada eksekusi preview ad-hoc Studio dan opsi *Materialized Summary Cache* terjadwal via `TrackedJob` + `ScheduledTaskLog` untuk indikator berstatus produksi.

---

## 6. Kriteria Penerimaan (Acceptance Criteria)

1. **Paritas Total Pedagang CFD (`person_domicile` + `person_kecamatan`):** Klik baris dimensi `BINAWIDYA` (`11 Data`) pada Card *Total Pedagang CFD* membuka modal dengan jumlah total **11 Data** persis sama, kolom `Kecamatan Domisili (NIK)` terisi `BINAWIDYA`, serta klik kategori `BELUM TERSURVEI` / `Tidak Diketahui` menampilkan seluruh record yang belum memiliki padanan domisili survei.
2. **Paritas Lifecycle & `cross_dataset`:** Record dengan `deleted_at IS NOT NULL` atau `record_status != 'active'` tidak pernah muncul di modal; indikator bertipe `cross_dataset` (`intersect`, `not_exists`, `require_person_matched`) konsisten 100% antara Card KPI dan Modal.
3. **Kepatuhan `population_master`:** Indikator dengan `target_entity = persons`, `buildings`, atau `kks` mendukung `filter_rules` dinamis dan drilldown dimensi di kedua engine (`AnalyticsQueryEngine` & `UniversalTableQueryService`).
4. **Kepatuhan Analytics Studio (`indicator_builder`):**
   - Checkboxes **Kolom Default Modal "Lihat Data"** tampil untuk seluruh dataset.
   - Tombol preview dan klik baris pada tabel *Live Preview* mengirim `studio_preview_override` beserta perubahan yang belum disimpan.
   - Operator range (`between`, `date_range`) menyediakan input `Dari` dan `Sampai`; operator tanpa nilai (`is_empty`, `is_numeric`, dll.) menyembunyikan input nilai.
   - Simpan indikator menyinkronkan `drilldown_configs` secara otomatis.
