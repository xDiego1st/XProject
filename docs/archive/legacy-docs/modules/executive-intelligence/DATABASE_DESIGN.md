# BAGIAN 8 — DESAIN DATABASE METADATA ANALYTICS
## Spesifikasi Skema Database Aditif, Non-Destruktif & Schema-Evolution Aware

> **Prinsip Database:**
> 1. **Zero Duplicate Tables:** Menggunakan langsung tabel `opds`, `opd_datasets`, `opd_dataset_schemas`, `opd_dataset_fields`, `opd_dataset_records`, dan `opd_person_matches` sebagai Dataset Registry & Schema Registry.
> 2. **100% Aditif & Backward-Compatible:** Hanya menambahkan tabel metadata analitik (`analytics_*`) tanpa mengubah atau menghapus tabel maupun data produksi yang sudah ada.
> 3. **Data Lineage & Schema Evolution Built-in:** Setiap indikator menyimpan referensi `schema_version_snapshot` dan `schema_status` untuk mendeteksi perubahan skema dataset secara otomatis.

---

## 1. Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    opd_datasets ||--o{ analytics_indicators : "analyzed_by"
    opd_datasets ||--o{ analytics_relationships : "source_dataset"
    opd_datasets ||--o{ analytics_relationships : "target_dataset"
    opd_datasets ||--o{ analytics_map_layers : "mapped_by"
    opd_datasets ||--o{ analytics_map_filters : "filtered_by"
    opd_datasets ||--o{ analytics_ai_insights : "generates_insight"

    analytics_indicators ||--o{ analytics_visualizations : "visualized_as"
    analytics_indicators ||--o{ analytics_dashboard_widgets : "displayed_in"
    analytics_indicators ||--o{ analytics_map_layers : "drives_layer"
    analytics_indicators ||--o{ analytics_ai_insights : "explains_indicator"

    analytics_dashboards ||--o{ analytics_dashboard_widgets : "contains"
    analytics_visualizations |o--o{ analytics_dashboard_widgets : "rendered_in"

    analytics_indicators {
        bigint id PK
        varchar code UK
        varchar name
        text description
        varchar category
        varchar priority_level "very_strategic|strategic|operational|exploratory"
        varchar source_type "opd_dataset|opd_dataset_unnested|population_master|cross_dataset"
        bigint dataset_id FK
        varchar target_entity "records|persons|kks|buildings|form_answers"
        varchar json_array_path "e.g. response_payload.data"
        varchar metric_field
        varchar metric_cast "auto|numeric|integer|string|date"
        varchar aggregation_method "COUNT|COUNT_DISTINCT|SUM|AVG|MIN|MAX|PERCENTAGE|RATIO"
        varchar denominator_field
        jsonb filter_rules "AST AND/OR rule tree"
        jsonb join_config "Cross-dataset relationship config"
        varchar default_dimension_field
        varchar regional_resolution_mode "dataset_field|person_domicile|none"
        boolean normalize_dimension
        varchar unit
        varchar number_format "integer|decimal|currency_idr|percentage"
        numeric target_value
        jsonb thresholds "success, warning, danger bounds"
        varchar status_color
        varchar icon
        jsonb allowed_roles
        bigint schema_version_id FK
        varchar schema_status "valid|invalid|warning"
        text schema_Diagnostic
        boolean is_active
        boolean is_ai_recommended
    }

    analytics_visualizations {
        bigint id PK
        varchar code UK
        varchar title
        text subtitle
        bigint indicator_id FK
        varchar chart_type "bar|horizontal_bar|stacked_bar|line|area|donut|pie|heatmap|treemap|table|regional_ranking"
        varchar dimension_field
        varchar secondary_dimension_field
        varchar sort_by "metric_desc|metric_asc|dimension_asc"
        int limit_rows
        varchar color_theme
        jsonb chart_options
        boolean allow_drilldown
        boolean is_active
    }

    analytics_dashboards {
        bigint id PK
        varchar slug UK
        varchar name
        text description
        varchar target_role "WALIKOTA|SUPER-ADMIN|ALL"
        boolean is_default
        boolean is_active
        timestamp catalog_seeded_at "Mencegah re-seed ulang item yang dihapus"
        jsonb global_filter_config
    }

    analytics_drilldown_configs {
        bigint id PK
        varchar drilldown_key UK "e.g. survey.total.submitted, person.gender.male"
        varchar name
        text description
        varchar category "survey|person|opd_dataset|cross_opd"
        varchar profile_type "survey_table_profile|person_nik_table_profile|opd_dataset_table_profile|cross_opd_table_profile"
        varchar source_type
        bigint dataset_id FK
        bigint indicator_id FK
        jsonb query_config "Grain, table/MV source, count reconciliation"
        jsonb default_filters "Immutable indicator WHERE criteria"
        jsonb columns_config "Dynamic column definitions (label, order, format, mask, align)"
        jsonb allowed_roles
        jsonb additional_actions
        boolean is_configured
        boolean is_active
        bigint updated_by FK
    }

    analytics_dashboard_widgets {
        bigint id PK
        bigint dashboard_id FK
        varchar widget_type "kpi_card|visualization|ai_insight|regional_matrix|cross_dataset_summary"
        bigint indicator_id FK
        bigint visualization_id FK
        varchar title_override
        int grid_col_span "3|4|6|8|12"
        int sort_order
        varchar section_key "kpi_deck|primary_charts|sectoral_deep_dive|regional_comparison|ai_briefing"
        boolean is_visible
        jsonb widget_config
    }

    analytics_map_layers {
        bigint id PK
        varchar code UK
        varchar name
        text description
        bigint dataset_id FK
        bigint indicator_id FK
        varchar location_context "dataset_direct_coordinate|dataset_geojson_geometry|survey_building_point|administrative_choropleth"
        varchar coordinate_field "e.g. koordinat or response_payload.data[].titik_koordinat"
        varchar geometry_field "e.g. response_payload.data[].geometry"
        varchar location_disclaimer "Mandatory geospatial provenance label"
        jsonb filter_rules
        varchar visualization_type "circle_marker|cluster|heatmap|polygon|choropleth"
        varchar color_hex
        numeric opacity
        int min_zoom
        int max_zoom
        jsonb popup_fields
        jsonb legend_config
        jsonb allowed_roles
        boolean is_active
        boolean is_default_on
        int sort_order
    }

    analytics_map_filters {
        bigint id PK
        varchar code UK
        varchar label
        varchar category_group
        varchar icon
        varchar color_theme
        bigint dataset_id FK
        jsonb filter_rules "Single or cross-dataset AND/OR rules"
        varchar match_target "survey_building_via_nik|direct_layer"
        boolean is_quick_chip
        boolean is_active
        int sort_order
    }

    analytics_ai_insights {
        bigint id PK
        varchar insight_type "dataset_recommendation|executive_summary|anomaly_alert|regional_disparity|cross_dataset_correlation"
        varchar status "recommended|approved|rejected|archived"
        varchar severity "info|success|warning|danger|strategic"
        varchar title
        text summary_narrative
        bigint dataset_id FK
        bigint indicator_id FK
        varchar region_scope
        varchar period_scope
        jsonb source_metrics "Actual query numbers & formula provenance"
        jsonb recommended_config "Draft indicator/chart/layer config for 1-click approve"
        numeric confidence_score
        text data_limitations
        bigint reviewed_by FK
        timestamp reviewed_at
    }

    analytics_execution_logs {
        bigint id PK
        varchar execution_context "dashboard|studio_preview|drilldown|map_layer|nlq_query"
        bigint indicator_id FK
        bigint dataset_id FK
        bigint user_id FK
        varchar actor_role
        jsonb applied_filters
        int result_count
        int execution_time_ms
        boolean cache_hit
        timestamp created_at
    }
```

---

## 2. Spesifikasi Tabel & Kolom Detail

### 2.1 `analytics_relationships` (Definisi Relasi Lintas-Dataset Tervalidasi)
Menyimpan kamus relasi resmi yang diizinkan untuk *Cross-Dataset Analytics* dan *Cross-Dataset Map Filter*:
- `id` (`BIGSERIAL PK`)
- `code` (`VARCHAR(80) UNIQUE`) — misal `rel_nik_blind_index`, `rel_person_surrogate`, `rel_nop_building`, `rel_kecamatan_aggregate`.
- `name` (`VARCHAR(150)`)
- `source_dataset_id` (`BIGINT NULLABLE FK -> opd_datasets.id`) — `NULL` jika berlaku universal untuk seluruh dataset ber-NIK.
- `target_type` (`VARCHAR(40)`) — `population_persons`, `population_buildings`, `opd_dataset`, `regional_kecamatan`, `regional_kelurahan`.
- `target_dataset_id` (`BIGINT NULLABLE FK -> opd_datasets.id`)
- `relationship_certainty` (`VARCHAR(30)`) — `deterministic_exact` (Pasti/Hash NIK), `validated_identifier` (NOP), `regional_aggregation` (Agregasi Wilayah), `attribute_candidate` (Tidak diizinkan join otomatis).
- `join_strategy` (`VARCHAR(40)`) — `nik_hash_match`, `opd_person_match`, `nop_normalized_match`, `kecamatan_name_normalized`.
- `source_field` (`VARCHAR(120)`)
- `target_field` (`VARCHAR(120)`)
- `semantic_notes` (`TEXT`) — Penjelasan batasan semantik (misal: *"Menghubungkan NIK dataset OPD ke Master Penduduk yang telah disurvei"*).
- `is_active` (`BOOLEAN DEFAULT true`)

### 2.2 `analytics_indicators` (Definisi Indikator & KPI Dinamis)
Menyimpan seluruh formula perhitungan indikator tanpa hardcode:
- Mendukung dataset JSONB datar (`source_type = 'opd_dataset'`), dataset JSONB dengan array bersarang (`source_type = 'opd_dataset_unnested'`, `json_array_path = 'response_payload.data'`), data master populasi (`source_type = 'population_master'`), dan irisan lintas-dataset (`source_type = 'cross_dataset'`).
- Menyimpan `filter_rules` dalam format pohon JSONB AST:
  ```json
  {
    "logical_operator": "AND",
    "conditions": [
      {
        "field": "response_payload.data[].status_sekarang",
        "operator": "in_list",
        "value": ["Belum Bayar", "Kurang Bayar"],
        "cast": "string"
      }
    ],
    "groups": []
  }
  ```
- Menyimpan `schema_version_id`, `schema_status` (`valid`, `warning`, `invalid`), dan `schema_diagnostic` untuk perlindungan evolusi skema.

### 2.3 `analytics_visualizations` (Konfigurasi Grafik & Tabel Analitik)
Menentukan bagaimana sebuah `AnalyticsIndicator` divisualisasikan:
- Mendukung `bar`, `horizontal_bar`, `stacked_bar`, `line`, `area`, `donut`, `pie`, `heatmap`, `treemap`, `regional_ranking`, dan `table`.
- Dapat memiliki `dimension_field` sendiri (override dari default indikator) dan `secondary_dimension_field` (untuk `stacked_bar` / `heatmap`).

### 2.4 `analytics_dashboards` & `analytics_dashboard_widgets`
Memungkinkan `SUPER-ADMIN` mengatur tata letak dashboard Wali Kota:
- Menentukan urutan tampilan (`sort_order`), lebar kolom Bootstrap (`grid_col_span`: `3`, `4`, `6`, `8`, `12`), dan pengelompokan bagian (`section_key`: `kpi_deck`, `primary_charts`, `sectoral_deep_dive`, `regional_comparison`, `ai_briefing`).

### 2.5 `analytics_map_layers` & `analytics_map_filters`
Menyimpan konfigurasi geospasial dinamis:
- `analytics_map_layers` wajib menyimpan `location_context` dan `location_disclaimer` agar pengguna peta selalu mengetahui apakah titik yang tampil di peta adalah **Titik Lokasi Objek Pajak/Proyek PBG Asli** atau **Titik Rumah Domisili Warga yang Terhubung via NIK**.
- `analytics_map_filters` menyimpan konfigurasi chip filter dan filter gabungan lintas-dataset (`AND`/`OR`) yang tampil pada sidebar Command Center Peta (`/kependudukan`).

### 2.6 `analytics_ai_insights` & `analytics_execution_logs`
- `analytics_ai_insights` menyimpan hasil analisis AI (baik berstatus `recommended` yang menunggu persetujuan `SUPER-ADMIN`, maupun `approved` yang tampil di Executive Intelligence Dashboard Wali Kota), lengkap dengan `source_metrics` (angka hasil query aktual), `confidence_score`, dan `data_limitations`.
- `analytics_execution_logs` mencatat jejak audit & performa eksekusi query analitik (`execution_time_ms`, `cache_hit`, `applied_filters`, `result_count`).

### 2.7 `analytics_drilldown_configs` & Kolom Anti-Resurrection Persistence (`v2.2`)
Untuk memisahkan konfigurasi kolom per aksi `Lihat Data` dan menjamin persistensi penuh saat penghapusan di Analytics Studio:
1. **Tabel `analytics_drilldown_configs`:**
   - `drilldown_key` (`VARCHAR(100) UNIQUE`): Identitas unik per fungsi Lihat Data (contoh: `survey.total.submitted`, `survey.anomaly.pending`, `person.gender.male`, `indicator.kpi_bapenda_total_tunggakan_pbb`).
   - `name`, `description`, `category` (`survey` | `person` | `opd_dataset` | `cross_opd`), `profile_type` (`survey_table_profile` | `person_nik_table_profile` | `opd_dataset_table_profile` | `cross_opd_table_profile`).
   - `source_type`, `dataset_id` (`NULLABLE FK`), `indicator_id` (`NULLABLE FK`).
   - `query_config` (`JSONB`): Mendefinisikan grain, sumber tabel/MV (`form_answers`, `kk_anggotas`, `opd_dataset_records`), serta aturan rekonsiliasi jumlah record vs agregat.
   - `default_filters` (`JSONB`): Filter dasar indikator yang terkunci di server dan **terpisah total** dari pengaturan kolom.
   - `columns_config` (`JSONB`): Array objek konfigurasi per kolom (`key`, `visible`, `label`, `order`, `width`, `alignment`, `format`, `sortable`, `searchable`, `filterable`, `tooltip`, `masking_rule`, `pin_column`, `responsive_priority`).
   - `allowed_roles` (`JSONB`), `additional_actions` (`JSONB`), `is_configured` (`BOOLEAN`), `is_active` (`BOOLEAN`), `updated_by` (`FK`).
2. **Kolom Aditif Anti-Resurrection & Referensi `drilldown_key`:**
   - `analytics_dashboards.catalog_seeded_at` (`TIMESTAMP NULLABLE`): Kunci inisialisasi sekali jalan. Begitu terisi, `AnalyticsDefaultCatalogSeederService::ensureInitialized()` tidak akan pernah menghidupkan kembali KPI, visualisasi, atau widget yang telah dihapus `SUPER-ADMIN`.
   - `analytics_indicators.drilldown_key` (`VARCHAR(100) NULLABLE`) & `deleted_at` (`SoftDeletes`): Menghubungkan indikator Executive Intelligence dengan konfigurasi tabel drill-down sekaligus mengamankan histori penghapusan.
   - `analytics_visualizations.deleted_at` & `analytics_dashboard_widgets.deleted_at`: Mendukung soft delete yang persisten lintas refresh.
