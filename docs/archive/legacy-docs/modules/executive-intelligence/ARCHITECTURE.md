# BAGIAN 4, 5 & 8 — ARSITEKTUR SISTEM & GAP ANALYSIS
## Rancangan Arsitektur Executive Intelligence Dashboard & Dynamic Analytics Studio

> **Prinsip Arsitektur:** Memanfaatkan 100% fondasi **Golden Master Population Data Hub** dan **Dynamic Multi-OPD Dataset Hub** yang sudah ada tanpa merusak fitur existing, serta menutup seluruh gap analitik melalui lapisan **Semantic Metadata & Dynamic Query Engine**.

---

## 1. Gap Analysis Arsitektur Eksisting vs Kebutuhan Executive Intelligence

Berdasarkan audit kode sumber dan database aktual, berikut adalah perbandingan antara kapabilitas yang sudah tersedia dan gap yang harus dibangun:

| Komponen / Kapabilitas | Kondisi Eksisting di Project SIDAK | Gap yang Ditemukan | Solusi Arsitektur yang Dibangun |
|---|---|---|---|
| **1. Penyimpanan Multi-OPD & Multi-Dataset** | Sudah memiliki `opds`, `opd_datasets`, `opd_dataset_schemas`, `opd_dataset_fields`, `opd_dataset_records` (JSONB `raw_payload` + `mapped_payload` berindeks GIN), dan `opd_person_matches` | Sangat kuat untuk penyimpanan & CRUD, tetapi belum memiliki tabel metadata untuk mendefinisikan **Indikator, Aturan Filter (Rule AST), Visualisasi, Widget Dashboard, dan Layer Peta Dinamis** | Menambahkan 8 tabel metadata analitik (`analytics_*`) yang merujuk langsung ke `opd_datasets` dan entitas inti (`persons`, `buildings`, `kks`, `form_answers`) |
| **2. Dashboard Utama (`/dashboard`) & Dashboard OPD (`/opd/dashboard`)** | `/dashboard` menampilkan progres survei lapangan (Total Survei, Verifikasi Kelurahan/Kecamatan, Top Surveyor). `/opd/dashboard` menampilkan status antrean sinkronisasi teknis API/Excel | Belum ada **Executive Intelligence Dashboard untuk Wali Kota** yang menyajikan informasi kebijakan lintas-OPD (Tunggakan PBB, Retribusi PBG, Pencari Kerja, UMKM, Pasar) secara terkonfigurasi | Membangun halaman `/executive-intelligence` (`ExecutiveIntelligenceDashboard`) untuk `WALIKOTA` & `SUPER-ADMIN` yang 100% digerakkan oleh metadata widget & indikator |
| **3. Pembuatan Indikator & Grafik** | Seluruh metrik di `DashboardService` dan `SummaryDataWargaPkuPage` masih ditulis hardcoded di PHP/SQL khusus untuk `form_id = 1` | `SUPER-ADMIN` belum bisa membuat KPI atau grafik baru dari dataset OPD yang baru diimport tanpa mengubah kode PHP | Membangun **Analytics Studio (`/analytics/studio`)** dengan **Visual LEGO Indicator Builder**, **Rule Builder**, dan **Visualization Builder** |
| **4. Penanganan JSONB & Nested Array pada Query Analitik** | `OpdDatasetExplorer` hanya membaca baris per baris untuk paginasi tabel | Dataset seperti Bapenda menyimpan array objek pajak di dalam `mapped_payload.response_payload.data[]`, dan dataset Excel menyimpan angka sebagai string di JSONB | Membangun **`AnalyticsAggregationEngine`** yang mendukung ekstraksi JSON path dinamis, *Safe Numeric/Date Casting*, *Case-Insensitive Dimension Grouping*, serta *JSON Array Unnesting (`LATERAL jsonb_array_elements`)* |
| **5. Integrasi Peta Kependudukan (`/kependudukan`)** | Peta MapLibre GL JS sudah sangat kaya fitur, tetapi filter OPD di `InternalMapDataProviderController` hanya hardcoded untuk `bapenda_pbb_status` via `integrasi_opd_search_index` (yang saat ini berisi 0 baris) | Layer & filter untuk dataset OPD lain (misal titik proyek PBG PUPR, UMKM Binaan, Pencari Kerja, PKL Pasar) belum dapat ditambahkan secara dinamis oleh `SUPER-ADMIN` | Membangun **`DynamicMapAnalyticsService`** + endpoint GeoJSON/Filter dinamis yang menyuplai **Dynamic Map Layers & Cross-Dataset Filters** ke peta `/kependudukan` tanpa mengubah/merusak UI & interaksi MapLibre existing |
| **6. Schema Evolution Protection** | `opd_dataset_schemas` sudah mendukung versi `v1, v2...` | Jika skema dataset berubah dan sebuah field dihapus, belum ada mekanisme yang menandai indikator/grafik terkait sebagai `invalid_schema` | Membangun **`AnalyticsSchemaGuardService`** yang memvalidasi ketersediaan field pada schema aktif dan menandai indikator dengan peringatan eksplisit jika field sumber hilang |
| **7. AI Data Intelligence & Natural Language Query** | Belum tersedia | Wali Kota & `SUPER-ADMIN` membutuhkan asisten analitik untuk profiling dataset otomatis, rekomendasi KPI, ringkasan insight eksekutif, dan tanya-jawab bahasa alami tanpa risiko kebocoran NIK/PII | Membangun **`AnalyticsAiIntelligenceService`** berbasis **Controlled Semantic Layer** (menerjemahkan pertanyaan ke AST `AnalyticsQueryDefinition`, mengeksekusi query agregat aman, dan memblokir 100% pengiriman PII mentah) |

---

## 2. Arsitektur Komponen & Aliran Data (Component Architecture)

```mermaid
flowchart LR
    subgraph DATA["Data Layer (PostgreSQL + PostGIS)"]
        T_OPD["opd_dataset_records\n(mapped_payload JSONB + GIN)"]
        T_MATCH["opd_person_matches\n(person_id, extracted_nik_hash)"]
        T_POP["persons / buildings / kks\n(point_koordinat, kecamatan_id, kelurahan_id)"]
        T_META["analytics_indicators\nanalytics_visualizations\nanalytics_dashboards\nanalytics_widgets\nanalytics_map_layers\nanalytics_map_filters\nanalytics_ai_insights\nanalytics_execution_logs"]
    end

    subgraph SERVICES["Application Service Layer (app/Services/Analytics/)"]
        S_PROF["DatasetProfilerService"]
        S_ENG["AnalyticsQueryEngine\n(RuleCompiler + AggregationBuilder)"]
        S_GUARD["AnalyticsSchemaGuardService"]
        S_MAP["DynamicMapAnalyticsService"]
        S_AI["AnalyticsAiIntelligenceService\n(Semantic NLQ + Insight Generator)"]
    end

    subgraph UI["Presentation Layer (Livewire 4 + DashLite + MapLibre)"]
        UI_STUDIO["AnalyticsStudioPage\n(/analytics/studio)\nKhusus SUPER-ADMIN"]
        UI_EXEC["ExecutiveDashboardPage\n(/executive-intelligence)\nWALIKOTA & SUPER-ADMIN"]
        UI_MAP["SpatialMapPage + KependudukanFilterSidebar\n(/kependudukan)\nDynamic OPD Layers & Filters"]
    end

    T_OPD & T_MATCH & T_POP & T_META --> S_PROF & S_ENG & S_GUARD & S_MAP & S_AI
    S_PROF & S_ENG & S_GUARD --> UI_STUDIO
    S_ENG & S_AI --> UI_EXEC
    S_MAP & S_ENG --> UI_MAP
    UI_EXEC -- "Drill-Down & Map Deep-Link" --> UI_MAP
```

---

## 3. Desain Modular Layanan Backend (`app/Services/Analytics/`)

1. **`DatasetProfilerService`**
   - Menginspeksi `opd_datasets` beserta `activeSchema.fields` dan melakukan sampling/agregasi terkontrol pada `opd_dataset_records`.
   - Mendeteksi secara otomatis apabila sebuah field bertipe `json` menyimpan nested array of objects (seperti `response_payload.data[]` pada Bapenda) dan mengekstrak daftar sub-field di dalamnya (`response_payload.data[].nop`, `response_payload.data[].status_sekarang`, `response_payload.data[].total_tunggakan`, dll.) sehingga dapat dipilih langsung di Indicator Builder!
   - Menghitung kelengkapan (*null rate*), kardinalitas (*distinct count*), deteksi string numerik, deteksi koordinat geospasial, tingkat kecocokan NIK (`matched` vs `unmatched`), serta skor kualitas data.

2. **`AnalyticsQueryEngine`**
   - Menerima definisi indikator (`AnalyticsIndicator`) atau query ad-hoc tervalidasi dari Studio/NLQ.
   - Menyusun query SQL PostgreSQL terparameterisasi (*100% menggunakan parameter binding `?` untuk nilai filter, serta whitelist ketat untuk identifier field*).
   - Mendukung:
     - **Source Modes:** `opd_dataset` (dari `opd_dataset_records`), `opd_dataset_unnested` (dengan `LATERAL jsonb_array_elements`), `population_master` (`persons`, `kks`, `buildings`, `form_answers`), serta `cross_dataset` (join melalui `extracted_nik_hash` atau `opd_person_matches.person_id`).
     - **Rule Compiler:** Mengompilasi pohon kondisi (`AND`/`OR` bersarang) dengan 14 operator tipe-aman (`=`, `!=`, `>`, `<`, `>=`, `<=`, `contains`, `not_contains`, `starts_with`, `ends_with`, `is_empty`, `is_not_empty`, `in_list`, `between`).
     - **Aggregation Engine:** `COUNT`, `COUNT_DISTINCT`, `SUM`, `AVG`, `MIN`, `MAX`, `PERCENTAGE`, `RATIO`, `CONDITIONAL_COUNT`, `CONDITIONAL_SUM`.
     - **Dimension & Regional Grouping:** Pengelompokan berdasarkan field JSONB dataset, atau resolusi otomatis ke wilayah domisili warga (`persons` → `person_domicile_histories` / `buildings` → `kecamatan` / `kelurahan`), lengkap dengan normalisasi `UPPER(TRIM(...))`.
     - **Drill-Down & Lineage Generator:** Menghasilkan metadata sumber data, waktu sinkronisasi terakhir, jumlah populasi record yang dihitung, distribusi per wilayah, dan daftar record sumber yang telah di-masking (`extracted_nik_masked`) sesuai hak akses role.

3. **`AnalyticsSchemaGuardService`**
   - Memeriksa apakah setiap field yang direferensikan oleh `AnalyticsIndicator`, `AnalyticsVisualization`, `AnalyticsMapLayer`, dan `AnalyticsMapFilter` masih tersedia pada `active_schema_version_id` dataset terkait.
   - Jika terjadi perubahan schema yang menghapus atau mengubah tipe field secara breaking, indikator otomatis diberi status `schema_status = 'invalid'` beserta pesan diagnostik tanpa menyebabkan crash pada dashboard Wali Kota.

4. **`DynamicMapAnalyticsService`**
   - Mengelola layer peta dinamis (`AnalyticsMapLayer`) dan filter peta dinamis (`AnalyticsMapFilter`).
   - Membedakan secara eksplisit **Konteks Lokasi Geospasial (`location_context`)**:
     - `survey_building_point`: Titik koordinat bangunan rumah warga dari hasil survei (`buildings.point_koordinat` / `form_answer_locations`) yang tertaut melalui NIK (`opd_person_matches`).
     - `dataset_direct_coordinate`: Titik koordinat langsung dari atribut dataset OPD (contoh: `koordinat` pada 757 record `#28 PUPR PBG SIP AMAN`, atau `titik_koordinat` pada 2.275 NOP `#2 Bapenda`).
     - `dataset_geojson_geometry`: Geometri polygon/point langsung dari field GeoJSON dataset (contoh: `geometry` pada NOP `#2 Bapenda`).
     - `administrative_choropleth`: Agregasi tingkat Kecamatan / Kelurahan (`kelurahan_boundaries`).
   - Menghasilkan payload GeoJSON terkluster/terbatas (server-side pagination/bounding-box/limit) serta mengintegrasikan filter lintas-dataset (`AND`/`OR`) langsung ke `InternalMapDataProviderController::listKoordinat()` dan sidebar `/kependudukan`.

5. **`AnalyticsAiIntelligenceService`**
   - **Deterministic Statistical & Heuristic Intelligence + Optional LLM Connector (Privacy-Safe):**
     - Mampu bekerja **100% mandiri secara deterministik di dalam server lokal** (tanpa ketergantungan wajib pada API key eksternal) menggunakan *Statistical Anomaly Detection (Z-Score / IQR / Pareto Concentration)*, *Automated Schema Semantic Classifier*, dan *Indonesian Natural Language Semantic Parser*.
     - Apabila dikonfigurasi dengan endpoint LLM eksternal/internal di masa depan, seluruh payload keluar melewati **`AiPrivacyGuard`** yang memverifikasi bahwa hanya metadata skema dan angka agregat yang dikirim (**0% NIK, 0% nama lengkap, 0% nomor HP, 0% alamat rumah**).

6. **`UniversalTableQueryService`, `UniversalColumnResolverService` & Multi-Profile Table Adapters (`app/Services/Analytics/Table/`)**
   - Menangani seluruh aksi **Lihat Data** di dalam satu komponen modal tunggal **`UniversalDynamicDataTableModal`** (`<livewire:analytics.universal-dynamic-data-table-modal />`) berdasarkan **`drilldown_key`** yang tersimpan pada **`analytics_drilldown_configs`**, tanpa pernah mengarahkan drill-down analitik ke `/opd/explorer`.
   - **3 Profil Tampilan Utama & Adapter Generik:**
     1. **`SurveyDataTableAdapter` (`survey_table_profile`)**: Query grain bangunan survei (`form_answers` + `mv_dashboard_data_warga_pku_facts_answer` + `form_answer_workflow_states` + `form_answer_locations` + `form_answer_blocks` + `media`) dengan 8 kolom kanonik *Daftar Data Survey* (`Foto Bangunan`, `Tanggal Pendataan`, `ID Survey & ID Blok`, `Jenis Bangunan`, `Jumlah Penghuni`, `Wilayah`, `Koordinat`, `Status Survey`).
     2. **`PopulationMasterAdapter` (`person_nik_table_profile`)**: Query grain perorangan/NIK (`kk_anggotas` + `mv_dashboard_data_warga_pku_facts_warga` + `persons`) dengan pemilihan atribut individu dinamis (`nik`, `nama`, `jk`, `tgl_lahir`, `usia_range`, `agama`, `status_warga_pekanbaru`, `kecamatan`, `kelurahan`, `rw`, `rt`, dll.).
     3. **`OpdDatasetSchemaAdapter` / `OpdUnnestedJsonArrayAdapter` / `CrossOpdCitizenAdapter` (`opd_dataset_table_profile` & `cross_opd_table_profile`)**: Dataset OPD berbasis schema metadata, item nested array (`15.636` NOP Bapenda), dan irisan lintas-OPD (*Common Columns + Expandable Dataset-Specific Attributes*).
   - Lihat spesifikasi arsitektur lengkap di [UNIVERSAL_DYNAMIC_DATA_TABLE.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/modules/executive-intelligence/UNIVERSAL_DYNAMIC_DATA_TABLE.md).

---

## 4. Integrasi Rute & Navigasi Sidebar

Semua rute baru mengikuti konvensi `routes/web.php`, `routes/breadcrumbs.php`, dan `config/sidebar.php`:

| Nama Rute | URL Path | Komponen Livewire / Controller | Role yang Berhak | Keterangan |
|---|---|---|---|---|
| `executive.dashboard` | `/executive-intelligence` | `App\Livewire\Analytics\ExecutiveIntelligenceDashboard` | `SUPER-ADMIN`, `WALIKOTA`, `ADMIN` | Executive Intelligence Dashboard Wali Kota Pekanbaru |
| `analytics.studio` | `/analytics/studio` | `App\Livewire\Analytics\AnalyticsStudioPage` | `SUPER-ADMIN` | Pusat Konfigurasi Analitik (Dataset Explorer, Indicator Builder, Rule Builder, Map Layer Builder, AI Recommender) |
| `internal.map.dynamic-layers` | `/internal/map-data/dynamic-layers` | `InternalMapDataProviderController::dynamicLayers` | Authenticated (`auth`) | Endpoint daftar konfigurasi layer & filter OPD dinamis untuk Peta `/kependudukan` |
| `internal.map.dynamic-layer-data` | `/internal/map-data/dynamic-layer/{layerCode}` | `InternalMapDataProviderController::dynamicLayerData` | Authenticated (`auth`) | Endpoint GeoJSON server-side untuk merender layer titik/polygon dataset OPD di MapLibre GL JS |
