# PRD & Engineering Plan: Audit Menyeluruh Slow Query Database & Akselerasi Performa PostgreSQL 16 SIDAK

> **Versi Dokumen**: 1.1.0 *(Disepakati via `/grill-me`)*  
> **Tanggal**: 25 November 2026  
> **Platform**: Laravel 13.43 + PHP 8.5 + Livewire 4.4 + PostgreSQL 16.15 / PostGIS + Redis Cache  
> **Dokumen Terkait**: [`07-Progressive-Shimmer-And-Admin-Performance-PRD.md`](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/standards/07-Progressive-Shimmer-And-Admin-Performance-PRD.md) & [`progressive-shimmer-and-query-performance.md`](file:///Users/rasyidabdulhalim/Herd/SIDAK/.agents/rules/20-admin/progressive-shimmer-and-query-performance.md)  
> **Sumber Data Audit**: Telemetry langsung produksi Database Monitor (`/system/database-monitor?activeTab=queries`), statistik `pg_stat_user_tables`, `pg_settings`, `pg_indexes`, serta eksekusi `EXPLAIN (COSTS)` transaksi *read-only* pada database `db_sidak`.

---

## 1. Ringkasan Eksekutif & Skala Masalah Produksi

Setelah standarisasi *App-Shell First* dan *Progressive Shimmer* berhasil memangkas waktu render awal 61 halaman admin di bawah `< 50 ms`, tahap optimasi lanjutan difokuskan pada **lapisan eksekusi query PostgreSQL & API backend** berdasarkan rekaman aktual [`DatabaseSlowQueryService.php`](file:///Users/rasyidabdulhalim/Herd/SIDAK/app/Services/System/Database/DatabaseSlowQueryService.php) (`db_slow_query_logs`) di server produksi.

### 1.1. Headline Telemetry Produksi
- **Total log slow query terekam**: `13.798` baris kejadian di `db_slow_query_logs`, teragregasi pada Top-60 pola query (`R01`–`R60`) di tab *Queries*.
- **Total eksekusi Top-60 pola slow query**: **`7.957` hits** dengan total akumulasi waktu tunggu database sebesar **`7.639,13 detik` (`~2,12 jam` CPU/IO PostgreSQL)**.
- **86,35% dari seluruh beban waktu DB (`6.596,68 detik`, `4.756` hits)** berasal dari satu cacat arsitektural dominan: query agregasi dan pencarian NIK langsung terhadap **PostgreSQL Compatibility VIEW `integrasi_data_opd`** yang tidak termaterialisasi di atas tabel `opd_dataset_records` (`1.470 MB` / `412.282` baris JSONB lebar) dan `opd_person_matches` (`180 MB` / `412.525` baris).

### 1.2. Tiga Query Utama yang Disorot & Peta Dampaknya

| Rank | Caller | Route / Konteks | Hits | Avg (ms) | Max (ms) | Total (s) | Akar Masalah Utama |
| :---: | :--- | :--- | :---: | :---: | :---: | :---: | :--- |
| **R38** | [`OpdDashboard.php`](file:///Users/rasyidabdulhalim/Herd/SIDAK/app/Livewire/Opd/OpdDashboard.php#L320) | `default-livewire.update` | **4.141x** | 1.367,07 | 2.276,95 | **5.661,0** | #1 penyumbang beban kumulatif DB: agregasi redundan via VIEW `integrasi_data_opd` (`Seq Scan` `1,21 GB` heap + join `412k` rows + JIT 27 fungsi) tepat setelah mengagregasi `OpdDatasetRecord`. |
| **R03** | [`OpdHealthService.php`](file:///Users/rasyidabdulhalim/Herd/SIDAK/app/Services/Opd/OpdHealthService.php#L82) | `default-livewire.update` | **599x** | 1.444,48 | 17.189,30 | **865,2** | #2 beban kumulatif DB: `GROUP BY status` via VIEW `integrasi_data_opd` yang memaksa evaluasi JSONB `COALESCE(r.mapped_payload->>'legacy_status', ...)` pada `410k+` baris & `Hash Left Join` berulang. |
| **R01** | [`SurveyController.php`](file:///Users/rasyidabdulhalim/Herd/SIDAK/app/Http/Controllers/Api/SurveyController.php#L2012) | `Console / Job` | **10x** | **18.773,96** | **30.394,39** | **187,7** | #1 puncak durasi (`30,39 dtk`): `OFFSET 70000 LIMIT 5000` (`O(N^2)`), proyeksi `answers::text ILIKE` seluruh dokumen JSONB, plus **3x full `COUNT(*)`** terpisah sebelum `paginate()`. |

> [!IMPORTANT]
> Selain 3 query tersebut, audit terhadap `R01`–`R60` dan `pg_stat_user_tables` mengungkap beban kritis lain: [`OpdList.php`](file:///Users/rasyidabdulhalim/Herd/SIDAK/app/Livewire/Opd/OpdList.php#L925) (`2.144` hits / `255,4s`), [`SidebarCounterBadge.php`](file:///Users/rasyidabdulhalim/Herd/SIDAK/app/Livewire/Partials/SidebarCounterBadge.php#L221) (`474` hits / `93,4s` akibat cache key menyertakan `user_id`), [`WithDashboardSummaryDataWargaPku.php`](file:///Users/rasyidabdulhalim/Herd/SIDAK/app/Traits/WithDashboardSummaryDataWargaPku.php#L225) (`29.503 ms` memuat `72.672` JSONB ke PHP RAM), [`DatasetProfilerService.php`](file:///Users/rasyidabdulhalim/Herd/SIDAK/app/Services/Analytics/DatasetProfilerService.php#L238-L330) (`76,9s`), serta `random_page_cost = 4` dan **5 tabel inti yang belum pernah di-`ANALYZE`**.

---

## 2. Temuan Diagnostik Engine PostgreSQL 16.15 & Statistik Tabel Produksi

Inspeksi langsung transaksi *read-only* terhadap katalog sistem `db_sidak` menemukan kombinasi bottleneck konfigurasi planner, ketiadaan statistik mutakhir, serta *sequential scan* masif.

### 2.1. Profil Ukuran, Sequential Scan & Kesehatan Statistik (`pg_stat_user_tables`)

| Nama Tabel | Total Size | Heap | Index | Live Rows | Dead Rows | `seq_scan` | `seq_tup_read` | `idx_scan` | `last_autoanalyze` | Anomali Kunci |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :--- |
| `opd_dataset_records` | **1.470 MB** | 1.218 MB | 231 MB | 412.282 | 48 | 24.455 | **4.218.347.656** | 3.555.863 | `2026-11-24 11:05` | **4,21 Miliar** tuple dibaca sekuensial (`1,21 GB` heap JSONB) |
| `map_blocks` | 303 MB | 199 MB | 98 MB | 426.037 | 2 | 181 | 22.463.960 | 1.242.615 | `2026-11-23 11:42` | Kurang indeks komposit `(kecamatan_slug, kelurahan_slug, rw, rt)` |
| `kk_anggotas` | 288 MB | 169 MB | 119 MB | 174.869 | 0 | 16.382 | **1.029.025.513** | 7.869.483 | `2026-11-25 00:06` | Tidak ada indeks non-parsial `form_answer_id` untuk command sync |
| `advanced_audit_logs` | 260 MB | 184 MB | 25 MB | 108.944 | 678 | 10 | 872.908 | 9 | **`NEVER`** | Filter `actor_name` pada modal human-actor memicu full `Seq Scan` |
| `opd_person_matches` | 180 MB | 102 MB | 78 MB | 412.525 | 51 | 5.637 | **2.031.931.686** | 1.420.370 | `2026-11-24 11:07` | Tidak ada partial covering index `(dataset_id, person_id) WHERE is_active AND match_status='matched'` |
| `form_answers` | 173 MB | 89 MB | 14 MB | 72.672 | 430 | 12.997 | 455.623.864 | 32.220.581 | **`NEVER`** | Tidak pernah `ANALYZE`; kurang indeks `(form_id, id DESC)` & `(form_id, created_by, id DESC)` |
| `persons` | 115 MB | 54 MB | 61 MB | **369 (!)** | 6 | 2 | 347.386 | 1.862.372 | **`NEVER`** | **Stale statistik ekstrem!** Aktual `~173k` baris terestimasi hanya `369` baris |
| `form_answer_locations` | 39 MB | 13 MB | 26 MB | 72.672 | 233 | 2.484 | 119.883.472 | 8.397.953 | **`NEVER`** | Belum pernah `ANALYZE` sejak migrasi/restore |
| `form_answer_workflow_states` | 17 MB | 9.256 kB | 8.056 kB | 72.672 | 147 | 6.754 | 270.963.242 | 6.565.476 | **`NEVER`** | `COALESCE(status_code, 1)` non-SARGable menghalangi pemakaian indeks |
| `integrasi_opd_search_index` | 11 MB | 3.816 kB | 7.232 kB | 28.316 | 9 | **474.371** | **3.233.532.040** | 129.678 | `2026-11-24 13:36` | Indeks tunggal `form_answer_id` hilang pasca drop constraint lama + `LIKE 'bapenda%'` |
| `form_answer_blocks` | 11 MB | 5.064 kB | 5.792 kB | 67.712 | 4 | **1.155.109** | 160.133.050 | 3.158.933 | `2026-11-23 11:49` | `1,15 juta` seq scan akibat global `EXISTS` / `NOT EXISTS` in-block & out-block |
| `form_answer_anomalies` | 4,8 MB | 1.224 kB | 1.304 kB | 3.669 | 0 | **76.440** | 278.753.395 | **166** | `2026-11-25 00:05` | Hampir 100% subquery anomali melakukan `Seq Scan` karena kurang indeks `form_answer_id WHERE is_ignored = false` |
| `opd_datasets` / `opd_data_sources` | 440 kB / 64 kB | 336 kB / 8 kB | 64 kB / 48 kB | 10 / 0 | 32 / 0 | 1.743.300 / 9.222 | 13,5M / 55k | 806k / 32k | `2026-11-24` / `NEVER` | Tabel katalog kecil normal di-cache planner (`dead=32` pada `opd_datasets` perlu vacuum ringan) |

**Views & Materialized Views Aktif pada `public`:**
- **Compatibility Views (unmaterialized)**: `integrasi_data_opd` (join 3 tabel + JSONB parsing), `survey_answers` (join `form_answers` + `form_answer_locations` + `form_answer_workflow_states`), `surveys`, `survey_sections`, `survey_has_blocks`, `survey_fields`, `survey_answer_anomalies`.
- **Materialized Views Eksisting**: `mv_map_blocks_viewport` (`202 MB`), `mv_dashboard_data_warga_pku_facts_warga` (`51 MB`), `mv_dashboard_data_warga_pku_facts_answer` (`21 MB`), `mv_survey_wilayah` (`9.360 kB`), `mv_dashboard_data_warga_pku_wilayah` (`328 kB`).

### 2.2. Temuan Konfigurasi Engine PostgreSQL (`pg_settings`)

| Parameter | Nilai Saat Ini | Masalah di Produksi | Rekomendasi Target | Penerapan Zero-Downtime |
| :--- | :---: | :--- | :---: | :--- |
| `random_page_cost` | **`4`** (default HDD) | Menghukum *Index Scan* 4x lipat sehingga planner memilih `Seq Scan + Sort` (terbukti pada `EXPLAIN Q3` `form_answers`). | **`1.1`** (SSD/NVMe) | `ALTER DATABASE db_sidak SET random_page_cost = 1.1;` |
| `jit` / `jit_above_cost` | **`on`** (default `100000`) | Memicu kompilasi LLVM **26–27 fungsi JIT** berulang pada setiap query `integrasi_data_opd` (`cost ~238.407`), membakar CPU pada OLTP. | **`jit_above_cost = 500000`** (atau `jit = off` untuk OLTP) | `ALTER DATABASE db_sidak SET jit_above_cost = 500000;` |
| `shared_buffers` | **`512 MB`** (`65536 x 8kB`) | Jauh di bawah *hot working set* `~2,2–2,5 GB` sehingga halaman heap `opd_dataset_records` sering tergusur ke disk IO. | **`2GB`** (sesuai `~25%` RAM server) | Restart PostgreSQL singkat (`< 5 dtk`, *maintenance window*) |
| `shared_preload_libraries` | **`""`** (kosong) | Ekstensi `pg_stat_statements` tidak dimuat saat startup (`ready = false` di tab Engine Database Monitor). | **`'pg_stat_statements'`** | Restart PostgreSQL singkat + `CREATE EXTENSION` |
| `effective_cache_size` / `work_mem` / `maintenance_work_mem` | `4 GB` / `16 MB` / `64 MB` | Relatif memadai untuk OLTP, namun `maintenance_work_mem` `64 MB` memperlambat `VACUUM` & pembuatan indeks tabel `1,47 GB`. | `maintenance_work_mem = 256MB` (saat migrasi sesi) | `SET maintenance_work_mem = '256MB'` per sesi migrasi |

---

## 3. Katalog Lengkap Audit 60 Pola Slow Query (`R01`–`R60`)

### 3.1. Peringkat Beban Akumulatif Berdasarkan Pemanggil (*Caller Footprint*)

| Peringkat | File & Baris Pemanggil | Total DB Time (s) | Pola | Total Hits | Max Latency (ms) | Klaster |
| :---: | :--- | :---: | :---: | :---: | :---: | :---: |
| 1 | `app/Livewire/Opd/OpdDashboard.php:320` | **5.661,0** | 1 | 4.141 | 2.276,95 | `C1` |
| 2 | `app/Services/Opd/OpdHealthService.php:82` | **865,2** | 1 | 599 | 17.189,30 | `C1` |
| 3 | `app/Livewire/Opd/OpdList.php:925` | **255,4** | 1 | 2.144 | 1.162,75 | `C2` |
| 4 | `app/Http/Controllers/Api/SurveyController.php:2012` | **187,7** | 1 | 10 | 30.394,39 | `C3` |
| 5 | `app/Livewire/Partials/SidebarCounterBadge.php:221` | **93,4** | 3 | 474 | 3.274,69 | `C5` |
| 6 | `app/Livewire/Opd/OpdDashboard.php:268` | **65,5** | 1 | 71 | 2.852,65 | `C2` |
| 7 | `app/Services/System/Database/DatabaseTableInspectorService.php:480` | **59,5** | 6 | 20 | 15.627,19 | `C8` |
| 8 | `app/Services/Analytics/DatasetProfilerService.php:238` | **49,2** | 1 | 162 | 3.291,17 | `C2` |
| 9 | `app/Http/Controllers/Api/SurveyController.php:2341` | **39,9** | 1 | 9 | 12.786,93 | `C1` |
| 10 | `app/Services/DashboardSummaryMvService.php:202` | **39,5** | 1 | 29 | 3.052,00 | `C4` |
| 11 | `app/Http/Controllers/Api/SurveyController.php:2047` | **30,5** | 1 | 7 | 8.080,97 | `C1` |
| 12 | `app/Traits/WithDashboardSummaryDataWargaPku.php:225` | **29,5** | 1 | 1 | 29.503,29 | `C4` |
| 13 | `app/Http/Controllers/Internal/InternalMapDataProviderController.php:283` | **28,9** | 1 | 9 | 6.627,36 | `C3` |
| 14 | `app/Services/Analytics/DatasetProfilerService.php:311` | **27,7** | 1 | 6 | 11.224,11 | `C2` |
| 15 | `app/Services/Analytics/AnalyticsQueryEngine.php:357` | **24,0** | 3 | 30 | 5.174,01 | `C6` |
| 16 | `app/Services/Opd/MapOpdCatalogService.php:538` | **18,4** | 2 | 22 | 2.464,26 | `C2` |
| 17 | `app/Services/MapBlockService.php:245` | **18,2** | 9 | 16 | 1.617,36 | `C3` |
| 18 | `app/Services/DashboardService.php:907` | **16,2** | 1 | 58 | 1.415,47 | `C5` |
| 19 | `app/Services/DashboardSummaryMvService.php:164` | **14,3** | 1 | 29 | 1.227,24 | `C4` |
| 20 | `app/Services/Opd/MapOpdCatalogService.php:188` | **12,4** | 1 | 11 | 5.624,44 | `C2` |
| 21 | `app/Livewire/Analytics/ExecutiveIntelligenceDashboard.php:511` | **11,5** | 1 | 3 | 6.356,34 | `C6` |
| 22 | `app/Console/Commands/SyncSurveyCoordinates.php:28/66/84/109` | **11,1** | 4 | 5 | 3.014,61 | `C7` |
| 23 | `app/Services/Opd/MapOpdDatasetViewerService.php:245` | **9,1** | 1 | 2 | 8.645,85 | `C2` |
| 24 | `app/Services/Opd/MapOpdCatalogService.php:204` | **7,0** | 1 | 10 | 5.204,44 | `C2` |
| 25 | `app/Livewire/Analytics/ExecutiveIntelligenceDashboard.php:637` | **6,7** | 1 | 5 | 4.132,29 | `C6` |
| 26 | `app/Services/DashboardService.php:60` | **6,5** | 1 | 7 | 3.025,91 | `C5` |
| 27 | `app/Livewire/System/AdvancedAuditTrail.php:406` | **6,4** | 1 | 4 | 5.801,47 | `C7` |
| 28 | `app/Http/Controllers/Api/SurveyController.php:496` | **6,0** | 1 | 8 | 3.300,74 | `C3` |
| 29 | `app/Livewire/Opd/OpdList.php:915` | **5,2** | 1 | 5 | 2.304,98 | `C2` |
| 30 | `app/Console/Commands/SyncKKFromSurveyAnswer.php:286` | **4,7** | 1 | 19 | 1.850,28 | `C7` |
| 31 | `app/Http/Controllers/Internal/InternalMapDataProviderController.php:326` | **4,6** | 1 | 6 | 3.901,67 | `C3` |
| 32 | `app/Services/Analytics/AnalyticsQueryEngine.php:511` | **4,5** | 1 | 7 | 2.847,32 | `C6` |
| 33 | `app/Livewire/System/Spatial/MapBlockManager.php:259` | **4,5** | 1 | 12 | 2.580,09 | `C7` |
| 34 | `app/Traits/WithCustomPagination.php:131` | **3,9** | 1 | 4 | 2.771,97 | `C3` |
| 35 | `app/Services/System/Database/DatabaseTableInspectorService.php:200` | **3,2** | 1 | 2 | 2.037,19 | `C8` |
| 36 | `app/Services/System/Database/DatabaseTelemetryService.php:419` | **2,6** | 1 | 5 | 1.148,43 | `C8` |
| 37 | `app/Services/Ai/Proactive/ProactiveIntelligenceService.php:66` | **1,8** | 1 | 3 | 1.440,69 | `C6` |
| 38 | `app/Traits/WithDashboardSummaryDataWargaPku.php:306` | **1,6** | 1 | 1 | 1.615,83 | `C4` |
| 39 | `app/Services/Opd/OpdIntegrationService.php:616` | **1,5** | 1 | 1 | 1.537,10 | `C2` |

### 3.2. Matriks Audit Lengkap Seluruh 60 Pola (`R01`–`R60`)

| Rank | Hits | Avg (ms) | Max (ms) | Total (s) | Route / Konteks | Caller (`file:line`) | Klaster | Ringkasan SQL & Diagnosis Akar Masalah |
| :---: | :---: | :---: | :---: | :---: | :--- | :--- | :---: | :--- |
| **R01** | 10 | 18.773,96 | 30.394,39 | 187,74 | `Console / Job` | `Api/SurveyController.php:2012` | `C3` | `form_answers LEFT JOIN fws ... ORDER BY id DESC LIMIT 5000 OFFSET 70000` + `answers::text ILIKE` |
| **R02** | 1 | 29.503,29 | 29.503,29 | 29,50 | `default-livewire.update` | `WithDashboardSummaryDataWargaPku.php:225` | `C4` | Muat seluruh `72.672` JSONB `answers` ke PHP + correlated `COUNT(*) form_answer_anomalies` |
| **R03** | 599 | 1.444,48 | 17.189,30 | 865,24 | `default-livewire.update` | `Opd/OpdHealthService.php:82` | `C1` | `SELECT status, count(*) FROM integrasi_data_opd GROUP BY status` (`Seq Scan` `1,47 GB` VIEW) |
| **R04** | 4 | 6.759,93 | 15.627,19 | 27,04 | `default-livewire.update` | `DatabaseTableInspectorService.php:480` | `C8` | `VACUUM (ANALYZE) "public"."opd_dataset_records"` dieksekusi sinkron di HTTP Livewire |
| **R05** | 9 | 4.434,50 | 12.786,93 | 39,91 | `internal.map.koordinat.detail` | `Api/SurveyController.php:2341` | `C1` | `WHERE ido.nik IN (...)` melalui VIEW `integrasi_data_opd` (`COALESCE` tanpa indeks) |
| **R06** | 6 | 4.611,44 | 11.224,11 | 27,67 | `default-livewire.update` | `DatasetProfilerService.php:311` | `C2` | Self-join overlap `r1` × `r2` pada `extracted_nik_hash` tanpa covering index `dataset_id` |
| **R07** | 2 | 4.573,76 | 8.645,85 | 9,15 | `internal.map.opd-dataset.records` | `MapOpdDatasetViewerService.php:245` | `C2` | `Index Scan Backward` pada PK global + `GROUP BY r.mapped_payload` hanya untuk `LIMIT 10` |
| **R08** | 7 | 4.355,01 | 8.080,97 | 30,49 | `Console / Job` | `Api/SurveyController.php:2047` | `C1` | `WHERE ido.nik IN (...)` batch ribuan NIK peta melalui VIEW `integrasi_data_opd` |
| **R09** | 9 | 3.212,19 | 6.627,36 | 28,91 | `internal.map.koordinat.list` | `InternalMapDataProviderController.php:283` | `C3` | `ORDER BY fa.id DESC LIMIT 5000 OFFSET 5000` dengan 3x `LEFT JOIN` wilayah/lokasi |
| **R10** | 3 | 3.827,35 | 6.356,34 | 11,48 | `executive.dashboard` | `ExecutiveIntelligenceDashboard.php:511` | `C6` | `GROUP BY dataset_id` penuh atas `412k` baris `opd_dataset_records` di luar cache bersama |
| **R11** | 4 | 1.603,04 | 5.801,47 | 6,41 | `default-livewire.update` | `AdvancedAuditTrail.php:406` | `C7` | `COUNT(*)` dengan kondisi `OR actor_name NOT ILIKE '%system%'` memicu `Seq Scan` `260 MB` |
| **R12** | 11 | 1.127,63 | 5.624,44 | 12,40 | `internal.map.opd-catalog` | `MapOpdCatalogService.php:188` | `C2` | `GROUP BY dataset_id` pada `opd_dataset_records` tanpa partial covering index `deleted_at IS NULL` |
| **R13** | 10 | 702,76 | 5.204,44 | 7,03 | `internal.map.opd-catalog` | `MapOpdCatalogService.php:204` | `C2` | `COUNT(DISTINCT person_id)` pada `opd_person_matches` belum memakai index-only `(dataset_id, person_id)` |
| **R14** | 11 | 1.026,49 | 5.174,01 | 11,29 | `executive.dashboard` | `AnalyticsQueryEngine.php:357` | `C6` | `LATERAL jsonb_array_elements` + predikat `LOWER(TRIM(r.match_status::text))` menonaktifkan indeks |
| **R15** | 3 | 2.531,75 | 5.031,79 | 7,60 | `console` | `DatabaseTableInspectorService.php:480` | `C8` | `VACUUM (ANALYZE) "public"."form_answers"` terhitung di slow query aplikasi |
| **R16** | 4 | 3.153,82 | 4.554,08 | 12,62 | `default-livewire.update` | `DatabaseTableInspectorService.php:480` | `C8` | `VACUUM (ANALYZE) "public"."kk_anggotas"` sinkron di request Livewire |
| **R17** | 5 | 1.341,64 | 4.132,29 | 6,71 | `executive.dashboard` | `ExecutiveIntelligenceDashboard.php:637` | `C6` | CTE `fa_pbb`: `LATERAL jsonb_array_elements` payload Bapenda atas seluruh `form_answers` |
| **R18** | 6 | 767,54 | 3.901,67 | 4,61 | `internal.map.koordinat.list` | `InternalMapDataProviderController.php:326` | `C3` | `LATERAL jsonb_array_elements` Bapenda dengan literal `IN (72333, ...)` ratusan ID |
| **R19** | 8 | 748,77 | 3.300,74 | 5,99 | `Console / Job` | `Api/SurveyController.php:496` | `C3` | `SELECT * FROM form_answers WHERE form_id = 1 AND created_by = ? ORDER BY id DESC LIMIT 10 OFFSET 10` |
| **R20** | 162 | 303,65 | 3.291,17 | 49,19 | `default-livewire.update` | `DatasetProfilerService.php:238` | `C2` | Loop N-query terpisah per field dengan `LATERAL jsonb_array_elements` + `COUNT(DISTINCT)` ganda |
| **R21** | 7 | 822,10 | 3.274,69 | 5,75 | `default-livewire.update` | `SidebarCounterBadge.php:221` | `C5` | `COUNT(form_answers.id) WHERE form_id = 1 AND deleted_at IS NULL` per user akibat cache key |
| **R22** | 29 | 1.360,81 | 3.052,00 | 39,46 | `default-livewire.update` | `DashboardSummaryMvService.php:202` | `C4` | CTE `filtered_warga` dipindai ulang 8x oleh 8 subquery terpisah (total `1,38 juta` scan) |
| **R23** | 7 | 931,38 | 3.025,91 | 6,52 | `dashboard` | `DashboardService.php:60` | `C5` | Agregasi KPI status survey (`form_answers LEFT JOIN fws`) saat cold/cache miss |
| **R24** | 1 | 3.014,61 | 3.014,61 | 3,01 | `console` | `SyncSurveyCoordinates.php:84` | `C7` | `SELECT * FROM survey_answers` (VIEW) + regex JSON + `chunk()` dengan `OFFSET` |
| **R25** | 411 | 182,67 | 2.982,75 | 75,08 | `system.apk.index` | `SidebarCounterBadge.php:221` | `C5` | `411x` hit `COUNT(kk_anggotas.id) JOIN form_answers` karena cache key dipecah per `$user->id` |
| **R26** | 71 | 923,15 | 2.852,65 | 65,54 | `default-livewire.update` | `OpdDashboard.php:268` | `C2` | `COUNT(DISTINCT COALESCE(nik_hash, nik))` pada `174k` `kk_anggotas` (TTL 300s sering ter-flush) |
| **R27** | 7 | 647,91 | 2.847,32 | 4,54 | `executive.dashboard` | `AnalyticsQueryEngine.php:511` | `C6` | `COUNT(kka.id) JOIN form_answers LEFT JOIN kecamatan/kelurahan` tanpa cache/indeks komposit |
| **R28** | 8 | 1.109,83 | 2.775,36 | 8,88 | `executive.dashboard` | `AnalyticsQueryEngine.php:357` | `C6` | Agregasi `opd_dataset_records LEFT JOIN opd_person_matches` dengan `LOWER(TRIM(r.match_status::text))` |
| **R29** | 4 | 983,63 | 2.771,97 | 3,93 | `default-livewire.update` | `WithCustomPagination.php:131` | `C3` | Filter JSONB PDAM `COALESCE(answers->'verifikasi_data_pdam'->>..., ...)` tanpa expression index |
| **R30** | 56 | 224,38 | 2.634,60 | 12,57 | `detail.warga` | `SidebarCounterBadge.php:221` | `C5` | `56x` hit `COUNT(form_answers.id)` dari cache key `sidebar.badge.{$user->id}...` |
| **R31** | 12 | 370,89 | 2.580,09 | 4,45 | `default-livewire.update` | `MapBlockManager.php:259` | `C7` | `COUNT(DISTINCT rw)` memindai `426.037` baris `map_blocks` tanpa cache/covering index |
| **R32** | 1 | 2.528,94 | 2.528,94 | 2,53 | `console` | `SyncSurveyCoordinates.php:28` | `C7` | Scan penuh VIEW `survey_answers` untuk mendeteksi format koordinat invalid via regex |
| **R33** | 3 | 1.773,76 | 2.486,04 | 5,32 | `console` | `DatabaseTableInspectorService.php:480` | `C8` | `VACUUM (ANALYZE) "public"."buildings"` terhitung dalam slow log |
| **R34** | 15 | 821,18 | 2.464,26 | 12,32 | `internal.map.opd-catalog` | `MapOpdCatalogService.php:538` | `C2` | Query konteks blok (`opm.person_id IN (...) OR r.extracted_nik_hash IN (...)`) lintas tabel |
| **R35** | 2 | 2.183,66 | 2.451,59 | 4,37 | `console` | `SyncSurveyCoordinates.php:66` | `C7` | `COUNT(*)` penuh di atas VIEW `survey_answers` dengan predikat regex JSON berulang |
| **R36** | 7 | 867,60 | 2.416,97 | 6,07 | `internal.map.opd-catalog` | `MapOpdCatalogService.php:538` | `C2` | Sama dengan `R34` (kombinasi filter hash berbeda menghasilkan query hash baru) |
| **R37** | 5 | 1.038,16 | 2.304,98 | 5,19 | `opd.sources.index` | `Opd/OpdList.php:915` | `C2` | `COUNT(*) FROM opd_person_matches WHERE is_active = true AND match_status = 'matched'` |
| **R38** | 4.141 | 1.367,07 | 2.276,95 | **5.661,04** | `default-livewire.update` | `Opd/OpdDashboard.php:320` | `C1` | Query VIEW `integrasi_data_opd GROUP BY opd_id, status` pada setiap update/poll komponen |
| **R39** | 2 | 1.600,87 | 2.037,19 | 3,20 | `default-livewire.update` | `DatabaseTableInspectorService.php:200` | `C8` | `VACUUM "public"."opd_dataset_records"` sinkron di worker Livewire |
| **R40** | 19 | 249,12 | 1.850,28 | 4,73 | `console` | `SyncKKFromSurveyAnswer.php:286` | `C7` | `SELECT * FROM kk_anggotas WHERE form_answer_id IN (...)` tanpa filter `deleted_at IS NULL` |
| **R41** | 2 | 1.114,96 | 1.617,36 | 2,23 | `internal.map.polygon.area` | `MapBlockService.php:245` | `C3` | `SELECT * FROM form_answers WHERE id IN (...)` (daftar literal besar, memuat JSONB penuh) |
| **R42** | 1 | 1.615,83 | 1.615,83 | 1,62 | `default-livewire.update` | `WithDashboardSummaryDataWargaPku.php:306` | `C4` | `SUM(jsonb_array_length(jsonb_path_query_array(...)))` wilayah langsung pada JSONB mentah |
| **R43** | 3 | 1.233,66 | 1.589,69 | 3,70 | `console` | `DatabaseTableInspectorService.php:480` | `C8` | `VACUUM (ANALYZE) "public"."survey_sync_logs"` |
| **R44** | 1 | 1.584,57 | 1.584,57 | 1,58 | `Console / Job` | `MapBlockService.php:245` | `C3` | Sama dengan `R41` (batch ID berbeda menghasilkan entri terpisah di slow log) |
| **R45** | 2 | 1.070,25 | 1.581,29 | 2,14 | `internal.map.polygon.area` | `MapBlockService.php:245` | `C3` | Sama dengan `R41` |
| **R46** | 3 | 1.075,15 | 1.568,18 | 3,23 | `console` | `DatabaseTableInspectorService.php:480` | `C8` | `VACUUM (ANALYZE) "public"."form_answer_locations"` |
| **R47** | 2 | 1.330,05 | 1.551,30 | 2,66 | `internal.map.polygon.area` | `MapBlockService.php:245` | `C3` | Sama dengan `R41` |
| **R48** | 1 | 1.537,10 | 1.537,10 | 1,54 | `console` | `OpdIntegrationService.php:616` | `C2` | Lookup batch `persons.primary_nik_hash` saat statistik `persons` stale (`live=369`) |
| **R49** | 2 | 1.419,55 | 1.523,04 | 2,84 | `internal.map.polygon.area` | `MapBlockService.php:245` | `C3` | Sama dengan `R41` |
| **R50** | 3 | 611,02 | 1.440,69 | 1,83 | `executive.dashboard` | `ProactiveIntelligenceService.php:66` | `C6` | `COUNT(*) kk_anggotas JOIN form_answers` tidak memakai shared global count cache |
| **R51** | 58 | 278,65 | 1.415,47 | 16,16 | `default-livewire.update` | `DashboardService.php:907` | `C5` | `getTopSurveyors()`: agregasi KK & warga seluruh `174k` baris lalu baru di-lookup Top N di PHP |
| **R52** | 1 | 1.235,37 | 1.235,37 | 1,24 | `console` | `SyncSurveyCoordinates.php:109` | `C7` | `UPDATE form_answer_locations ... FROM form_answers` 5.000 baris per chunk |
| **R53** | 29 | 493,75 | 1.227,24 | 14,32 | `default-livewire.update` | `DashboardSummaryMvService.php:164` | `C4` | CTE `filtered_answers` dipindai ulang 5x untuk atribut bangunan & legalitas |
| **R54** | 2 | 921,45 | 1.220,27 | 1,84 | `internal.map.polygon.area` | `MapBlockService.php:245` | `C3` | Sama dengan `R41` |
| **R55** | 11 | 348,55 | 1.209,24 | 3,83 | `executive.dashboard` | `AnalyticsQueryEngine.php:357` | `C6` | `SUM(total_tunggakan)` dengan `LATERAL` Bapenda + predikat string pada `match_status` |
| **R56** | 1 | 1.164,12 | 1.164,12 | 1,16 | `Console / Job` | `MapBlockService.php:245` | `C3` | Sama dengan `R41` |
| **R57** | 2.144 | 119,12 | 1.162,75 | **255,39** | `opd.sources.index` | `Opd/OpdList.php:925` | `C2` | Subquery berkorelasi `withCount('records')` atas `412k` baris terpicu ulang saat polling UI |
| **R58** | 5 | 523,56 | 1.148,43 | 2,62 | `default-livewire.update` | `DatabaseTelemetryService.php:419` | `C8` | `pg_database_size(datname)` memindai direktori tablespace disk tanpa caching memadai |
| **R59** | 2 | 855,94 | 1.141,09 | 1,71 | `internal.map.polygon.area` | `MapBlockService.php:245` | `C3` | Sama dengan `R41` |
| **R60** | 2 | 1.002,89 | 1.124,09 | 2,01 | `internal.map.polygon.area` | `MapBlockService.php:245` | `C3` | Sama dengan `R41` |

---

## 4. Bukti `EXPLAIN` Produksi & Bedah Arsitektur 8 Klaster Akar Masalah (`C1`–`C8`)

```mermaid
flowchart TD
    L["60 Pola Slow Query (7.957 Hits / 7.639,1s)"] --> C1["C1: VIEW integrasi_data_opd (86,35% beban)"]
    L --> C2["C2: Katalog OPD, Viewer LIMIT 10 & Profiler"]
    L --> C3["C3: Survey API OFFSET 70k & Map Polygons"]
    L --> C4["C4: Summary Warga Legacy & MV Multi-Scan"]
    L --> C5["C5: Sidebar Badge Cache Key & Top Surveyors"]
    L --> C6["C6: Analytics Engine & PBB LATERAL"]
    L --> C7["C7: Spatial, Audit Trail & Sync Commands"]
    L --> C8["C8: Sinkron VACUUM & Observabilitas"]

    C1 --> S1["Physical opd_dataset_records + Partial Index + OpdDatasetStatsService"]
    C2 --> S2["Composite DESC Index + Single-Pass Profiling + Shared Cache"]
    C3 --> S3["Keyset Cursor + =ANY(bigint[]) + Projection Ringan + mv_bapenda_pbb"]
    C4 --> S4["Delegasi MV + Single-Pass GROUPING SETS + Anomalies Index"]
    C5 --> S5["Global Cache Key + SARGable Workflow Predicate + Top-N Filter"]
    C6 --> S6["Predikat Enum Terindeks + Ringkasan PBB Termaterialisasi"]
    C7 --> S7["Non-Partial kk_anggotas Index + chunkById Watermark + Region Index"]
    C8 --> S8["TrackedJob Async VACUUM + Maintenance Filter + pg_stat_statements"]
```

```mermaid
sequenceDiagram
    participant Client as Admin / API / Cron
    participant App as Laravel / Livewire
    participant Cache as Redis Shared Cache
    participant DB as PostgreSQL 16 (Indexed Physical Tables)

    Note over Client,DB: SEBELUM OPTIMASI (OpdDashboard / OpdHealth / SurveyController)
    Client->>App: Request Update / Poll / Page 15
    App->>DB: Scan VIEW integrasi_data_opd / OFFSET 70000
    Note right of DB: Seq Scan 1.21GB opd_dataset_records<br/>+ Hash Left Join 412k opd_person_matches<br/>+ JIT 27 LLVM Functions
    DB-->>App: 1.444 ms - 30.394 ms

    Note over Client,DB: SESUDAH OPTIMASI (Target SLA)
    Client->>App: Request Update / Poll / Keyset Cursor
    App->>Cache: Cek OpdDatasetStatsService / Cached Meta
    alt Cache Hit (Mayoritas Request)
        Cache-->>App: Payload Instan (< 2 ms)
    else Cache Cold / Uncached Cursor
        App->>DB: Index-Only Scan / Keyset WHERE id < cursor LIMIT N
        DB-->>Cache: Hasil Ringkas (< 15 ms)
        Cache-->>App: Kembalikan ke Client
    end
```

---

### Klaster C1 — Eliminasi Bottleneck Compatibility VIEW `integrasi_data_opd`
**Cakupan:** `R38` (`OpdDashboard:320`), `R03` (`OpdHealthService:82`), `R05` (`SurveyController:2341`), `R08` (`SurveyController:2047`), plus `SurveyController:1725/1737/1749` & `TableOpdDataRecap`.  
**Target Performa:** `1.444 ms` / `12.786 ms` $\rightarrow$ **`< 5 ms`** (`> 99%` reduksi).

#### Bukti `EXPLAIN (COSTS)` Produksi Aktual
- **`Q1` (`OpdHealthService:82`) & `Q2` (`OpdDashboard:320`)**:
  ```text
  HashAggregate (cost=225529.29..238407.89 rows=413148)
    Group Key: CASE WHEN m.match_status='matched' THEN 'EXIST' ... ELSE COALESCE(r.mapped_payload->>'legacy_status', 'NOT_EXIST') END
    -> Hash Left Join (cost=22349.06..192606.56)
         -> Seq Scan on opd_dataset_records r (cost=0.00..159983.28 rows=410328 width=697)
         -> Seq Scan on opd_person_matches m  (cost=0.00..17142.48 rows=413148 width=17)
  JIT: Functions: 26-27
  ```
- **`Q4` (`SurveyController:2047/2341` `WHERE ido.nik IN (...)`)**:
  ```text
  Parallel Seq Scan on opd_dataset_records r (cost=0.00..158658.26)
    Filter: (deleted_at IS NULL AND COALESCE(mapped_payload->>'nik', extracted_nik_masked, '') = ANY(...))
  ```

#### Tiga Cacat Desain Sekaligus
1. **VIEW Memaksa Pembacaan Heap `1,21 GB` JSONB + Join `412k` Baris**: Untuk sekadar menghitung status `'EXIST'` vs `'NOT_EXIST'`, VIEW `integrasi_data_opd` mengevaluasi `mapped_payload->>'legacy_status'` dan join `opd_person_matches`, padahal `opd_dataset_records` sudah memiliki kolom fisik `match_status` dan `record_status`.
2. **Hitung Ganda di `OpdDashboard.php`**: Baris `302–309` sudah mengagregasi `OpdDatasetRecord::groupBy('dataset_id', 'match_status')`, namun baris `311–324` kembali memindai ulang 410 ribu record yang sama lewat `IntegrasiDataOpd`!
3. **Kegagalan Indeks + Blind-Spot Enkripsi PII pada `SurveyController`**: Kolom ekspresi VIEW `COALESCE(r.mapped_payload->>'nik', r.extracted_nik_masked, '')` tidak berindeks (`Seq Scan 158k` cost) dan gagal cocok bila dataset menyimpan NIK terenkripsi (`extracted_nik_masked` berbentuk `1471********0001` sedangkan lookup seharusnya lewat `extracted_nik_hash` atau `person_id`).

#### Spesifikasi Solusi Eksak
1. **Buat `App\Services\Opd\OpdDatasetStatsService`** dengan method `getStatusMatrix()` dan `getLegacyAggregates()` yang melakukan **1x single-pass query** langsung ke tabel fisik `opd_dataset_records` (ditopang partial covering index baru `idx_odr_active_dataset_status`), menghasilkan *Index-Only Scan* tanpa menyentuh heap JSONB, dibungkus `Cache::flexible('opd:dataset_status_matrix:v1', [60, 300], ...)` yang diinvalidasi oleh Observer/Event saat impor Excel/sync API/matching selesai.
2. **Refactor [`OpdDashboard.php`](file:///Users/rasyidabdulhalim/Herd/SIDAK/app/Livewire/Opd/OpdDashboard.php#L298-L355)**: Hapus blok `IntegrasiDataOpd::whereIn('opd_id', $allLegacyIds)` dan turunkan seluruh angka status OPD dari `OpdDatasetStatsService`.
3. **Refactor [`OpdHealthService.php`](file:///Users/rasyidabdulhalim/Herd/SIDAK/app/Services/Opd/OpdHealthService.php#L80-L85)**: Baca ringkasan status `'EXIST'`, `'NOT_EXIST'`, `'ERROR'` dari `OpdDatasetStatsService` (filter `opd_datasets` yang memiliki `legacy_opd_data_source_id IS NOT NULL` atau peta kesetaraan `match_status`/`record_status` agar kontrak API `OpdHealthService` tetap identik 100%).
4. **Refactor [`SurveyController.php`](file:///Users/rasyidabdulhalim/Herd/SIDAK/app/Http/Controllers/Api/SurveyController.php#L1719-L1756) (`L1725, 1737, 1749, 2047–2056, 2329–2349`)**: Ganti seluruh join/filter ke VIEW `integrasi_data_opd` dengan **blind-index hash** (`PiiCryptoService::blindIndex()` terhadap `opd_dataset_records.extracted_nik_hash` memakai indeks `idx_odr_nik_hash_dataset_active`) atau **`kk_anggotas.person_id` $\rightarrow$ `opd_person_matches`** (indeks `idx_opm_person_dataset_active`), lalu petakan `nik` asal di PHP. Perbaikan ini menurunkan latency `12.786 ms -> < 8 ms` sekaligus memulihkan kecocokan NIK untuk dataset terenkripsi PII!
5. **Refactor [`TableOpdDataRecap.php`](file:///Users/rasyidabdulhalim/Herd/SIDAK/app/Livewire/Opd/TableOpdDataRecap.php#L945-L1110)**: Gunakan `buildDatasetQuery()` langsung pada `opd_dataset_records` alih-alih `useLegacyIntegrasiTable()`. VIEW `integrasi_data_opd` tetap dipertahankan di PostgreSQL murni untuk kompatibilitas skrip/CLI lama tanpa membebani UI/API.

---

### Klaster C2 — Katalog OPD, Dataset Viewer (`LIMIT 10`), `OpdList` & `DatasetProfilerService`
**Cakupan:** `R06`, `R07`, `R10`, `R12`, `R13`, `R20`, `R26`, `R34`, `R36`, `R37`, `R48`, `R57`.  
**Target Performa:** `MapOpdDatasetViewerService` `8.645 ms -> < 5 ms`; `OpdList` `255,4s -> < 5 ms`; `DatasetProfilerService` `11.224 ms -> < 100 ms`.

1. **Dataset Viewer (`R07`, `MapOpdDatasetViewerService.php:225–245`)**:
   - *Akar Masalah (`EXPLAIN Q5`)*: `Index Scan Backward using opd_dataset_records_pkey` menelusuri hingga ratusan ribu baris karena filter `dataset_id = 2` berada di heap, plus `GROUP BY r.id, r.mapped_payload` atas kolom JSONB besar.
   - *Solusi*: Tambahkan partial index **`idx_odr_dataset_id_desc_active (dataset_id, id DESC) WHERE deleted_at IS NULL`**. Lakukan paginasi murni pada `opd_dataset_records` (`LIMIT 10`) terlebih dahulu tanpa join maupun `GROUP BY mapped_payload`, lalu ambil `MAX(person_id)` dari `opd_person_matches` hanya untuk `10` `record_id` halaman aktif (`idx_opm_record_active`), serta baca total matched dari `OpdDatasetStatsService` bila tidak ada filter teks.
2. **`OpdList` Polling Subquery (`R57`, `R37`, `OpdList.php:872, 915, 925`)**:
   - *Akar Masalah*: `withCount('records')` mengeksekusi correlated count pada `412k` baris di setiap request Livewire/polling `pollJobProgress()`.
   - *Solusi*: Hapus `->withCount('records')` dari `OpdList::search()` dan injeksikan metrik jumlah record & total matched per `dataset_id` dari cache `OpdDatasetStatsService`.
3. **`MapOpdCatalogService` (`R12`, `R13`, `R34`, `R36`)**:
   - *Akar Masalah*: Klausa `WHERE opm.person_id IN (...) OR r.extracted_nik_hash IN (...)` (`L520–531`) melumpuhkan kedua indeks sehingga memicu pemindaian mahal per pembukaan popup blok peta.
   - *Solusi*: Tulis ulang `aggregateDatasetMatchesForContext()` menjadi CTE `UNION` dua cabang terindeks (`person_id = ANY(?)` di `opd_person_matches` UNION `extracted_nik_hash = ANY(?)` di `opd_dataset_records`) sebelum `GROUP BY r.dataset_id`; gunakan `OpdDatasetStatsService` untuk `recordCounts` (`R12`) dan `globalMatchedCounts` (`R13`).
4. **`DatasetProfilerService` (`R20`, `R06`, `L217–330`)**:
   - *Akar Masalah*: Loop `foreach ($availableFields)` menjalankan `N` query terpisah penuh pada tabel `1,47 GB`, sementara *cross-dataset overlap* melakukan *self-join* dengan lookup heap karena indeks `idx_opd_records_nik_hash` tidak mengikutsertakan `dataset_id`.
   - *Solusi*: Konsolidasikan loop menjadi **maksimal 2 query single-pass** (1x flat fields + 1x `LATERAL` unnested) dengan cache per `(dataset_id, last_synced_at)`; tambahkan covering partial index **`idx_odr_nik_hash_dataset_active (extracted_nik_hash, dataset_id) WHERE deleted_at IS NULL AND extracted_nik_hash IS NOT NULL`** plus CTE `DISTINCT extracted_nik_hash` agar *overlap matrix* selesai lewat **Index-Only Scan**.
5. **`OpdDashboard:268` (`R26`) & `OpdIntegrationService:616` (`R48`)**:
   - Perpanjang TTL/gunakan `Cache::flexible('opd:dashboard:nik_kpis:v1', [300, 1800], ...)` yang hanya di-flush saat sinkronisasi KK/survey (bukan setiap aksi OPD), dan perbaiki statistik tabel `persons` (`ANALYZE persons`) agar `whereIn('primary_nik_hash', ...)` memakai Index Scan secara konsisten.

---

### Klaster C3 — Endpoint Bulk API Survey, Peta Koordinat (`OFFSET` Dalam) & Poligon Blok
**Cakupan:** `R01`, `R09`, `R18`, `R19`, `R29`, `R41`, `R44`, `R45`, `R47`, `R49`, `R54`, `R56`, `R59`, `R60`.  
**Target Performa:** `SurveyController:2012` `30.394 ms -> < 50 ms` (cursor) / `< 250 ms` (offset); `MapBlockService:245` `1.617 ms -> < 25 ms`.

1. **Bulk Export & Sinkronisasi API Survey (`R01`, `SurveyController.php:1970–2069`)**:
   - *Bukti `EXPLAIN Q3`*: `Sort (rows=71720)` $\rightarrow$ `Seq Scan on form_answers` + `Seq Scan on form_answer_workflow_states` karena `OFFSET 70000` membuang 70.000 baris setiap panggilan, ditambah 3x full `COUNT(*)` (`$totalOutOfBlock`, `$totalInOfBlock`, dan `paginate()`) serta `answers::text ILIKE '%"status_warga_pku"%'` pada seluruh row.
   - *Solusi*:
     - Tambahkan dukungan **Keyset Cursor Pagination** (`?before_id=<last_id>` dan `next_before_id` pada metadata JSON respons) menggunakan indeks **`idx_fa_form_active_id_desc (form_id, id DESC) WHERE deleted_at IS NULL`**.
     - Hapus ekspresi `CASE WHEN answers::text ILIKE ...` pada proyeksi `SELECT`; ganti dengan path langsung `COALESCE(answers->'informasi_alamat'->>'status_warga_pku', answers->>'status_warga_pku')`.
     - Bungkus `$totalOutOfBlock` & `$totalInOfBlock` (dengan parameter filter aktif) di dalam `Cache::flexible` (60 detik fresh / 300 detik stale) dan gunakan `simplePaginate()` atau reuse total ter-cache saat consumer melakukan *batch sweep* halaman `> 1`.
2. **Peta Koordinat & `LATERAL` Bapenda (`R09`, `R18`, `InternalMapDataProviderController.php:283, 326`)**:
   - Dukung cursor `before_id` pada endpoint `internal.map.koordinat.list`.
   - Ganti interpolasi string `IN (72333, ...)` dengan parameterized PostgreSQL `WHERE kka.form_answer_id = ANY(?::bigint[])`, dan gantikan parsing runtime `LATERAL jsonb_array_elements` Bapenda dengan Materialized View ringan **`mv_bapenda_pbb_record_summary`** (`record_id, total_nop, lunas_cnt, belum_lunas_cnt, total_tunggakan, sample_nop`) yang di-refresh otomatis pasca sinkronisasi dataset Bapenda (`id = 2`).
3. **Poligon Blok Peta (`R41..R60`, 9 Pola Slow Query `MapBlockService.php:235–253`)**:
   - Saat `$compactSurveyIds === true`, `MapBlockService` hanya membutuhkan `id` dan `form_id`! Hentikan `FormAnswer::select('*')->with(['creator', 'location', 'workflowState'])` dalam mode compact — cukup `select('id', 'form_id')` tanpa eager loading berat.
   - Ubah `->whereIn('id', $ids)` ribuan elemen yang memecah SQL hash menjadi **`->whereRaw('id = ANY(?::bigint[])', ['{'.implode(',', array_map('intval', $ids)).'}'])`** (hanya 1 SQL template stabil di parser PostgreSQL & slow log).
4. **Surveyor History (`R19`) & PDAM Filter (`R29`)**:
   - Tambahkan partial index `idx_fa_form_creator_id_desc (form_id, created_by, id DESC) WHERE deleted_at IS NULL` untuk query riwayat API mobile (`R19`).
   - Tambahkan partial expression index untuk keberadaan nomor pelanggan PDAM (`idx_fa_pdam_pelanggan_active`) pada `form_answers` untuk menghilangkan `Seq Scan` saat filter PDAM (`R29`).

---

### Klaster C4 — Konsolidasi Legacy `SummaryDataWargaPkuPage` & Single-Pass `DashboardSummaryMvService`
**Cakupan:** `R02` (`29.503 ms`), `R42` (`1.615 ms`), `R22` (`3.052 ms`), `R53` (`1.227 ms`).  
**Target Performa:** `SummaryDataWargaPku` `29,5s -> < 50 ms`; `DashboardSummaryMvService` `3,05s -> < 180 ms` cold / `< 2 ms` warm.

1. **Hentikan Full-Table JSONB PHP Cursor (`R02`, `R42`)**:
   - [`WithDashboardSummaryDataWargaPku.php`](file:///Users/rasyidabdulhalim/Herd/SIDAK/app/Traits/WithDashboardSummaryDataWargaPku.php#L205-L233) melakukan `$query->cursor()` memuat seluruh **72.672 kolom JSONB `answers`** (`~89 MB` toast/heap) + `COUNT(*)` subquery anomali (`form_answer_anomalies` mengalami `76.440` `seq_scan`!).
   - *Solusi*: Arahkan [`SummaryDataWargaPkuPage`](file:///Users/rasyidabdulhalim/Herd/SIDAK/app/Livewire/SummaryDataWargaPkuPage.php) dan [`Api\SummaryController`](file:///Users/rasyidabdulhalim/Herd/SIDAK/app/Http/Controllers/Api/SummaryController.php) agar langsung memanggil `DashboardSummaryMvService::getSummary()` apabila tabel Materialized View `mv_dashboard_{slug}_facts_answer` tersedia (menjadikan fallback trait lama hanya sebagai cadangan bila MV belum terbentuk), serta tambahkan indeks `idx_faa_answer_active (form_answer_id) WHERE is_ignored = false`.
2. **Single-Pass `GROUPING SETS` di `DashboardSummaryMvService` (`R22`, `R53`)**:
   - *Bukti `EXPLAIN Q9`*: CTE `filtered_warga` (`173.386` baris) dipindai ulang **8 kali** oleh 8 scalar subquery `InitPlan` (`cost=16204`), dan `filtered_answers` dipindai ulang **5 kali**.
   - *Solusi*: Tulis ulang `sqlWarga` dan `sqlAnswers` di [`DashboardSummaryMvService.php`](file:///Users/rasyidabdulhalim/Herd/SIDAK/app/Services/DashboardSummaryMvService.php#L127-L203) memakai **1x `GROUPING SETS (...)`** sehingga tabel MV hanya dibaca **1 kali total**, lalu cache hasil JSON berdasarkan `(slug, mv_last_refresh_timestamp, filter_hash)`.

---

### Klaster C5 — Global `SidebarCounterBadge` & `DashboardService::getTopSurveyors()`
**Cakupan:** `R21`, `R23`, `R25`, `R30` (`474` hits / `93,4s`), `R51` (`58` hits / `16,2s`).  
**Target Performa:** `SidebarCounterBadge` **`0` slow hits** (shared hit rate `> 99%`); `getTopSurveyors()` `1.415 ms -> < 5 ms`.

1. **Bug Kunci Cache `SidebarCounterBadge.php:61–77`**:
   - Method `buildCacheKey()` selalu menyertakan `{$user->id}` di awal kunci (`"sidebar.badge.{$user->id}.{$roleKey}.{$scope}.{$configHash}"`) meskipun `$scope === 'all'` untuk `SUPER-ADMIN` / `ADMIN` atau berbasis `kec_id`/`kel_id`! Akibatnya cache terpecah per akun admin dan ter-miss serentak saat event `reloadTable`.
   - *Solusi*: Gunakan `{$user->id}` **hanya** untuk `$scope === 'usr_*'` (`USER`/`SURVEYOR`); untuk role admin global dan wilayah gunakan kunci bersama `sidebar.badge.v2.{$roleKey}.{$scope}.{$configHash}` dengan `Cache::flexible(..., [180, 900])` + *atomic lock* ringan. Ubah juga `COALESCE(fws_badge.status_code, 1) = ?` menjadi ekspresi SARGable agar indeks `form_answer_workflow_states` terpakai.
2. **Batch Scope pada `DashboardService::getTopSurveyors()` (`R51`, `L900–908`)**:
   - Query `$kkWargaStats` saat ini melakukan `GROUP BY form_answers.created_by` pada seluruh `174.869` baris `kk_anggotas` tanpa memfilter ID surveyor yang terpilih di `$topUsers`.
   - *Solusi*: Tambahkan `->whereIn('form_answers.created_by', $topUsers->pluck('created_by')->filter()->all())` sebelum `groupBy` (didukung indeks `idx_fa_created_by` + `idx_kk_anggotas_fa_kk`).

---

### Klaster C6 — `AnalyticsQueryEngine` & `ExecutiveIntelligenceDashboard`
**Cakupan:** `R10`, `R14`, `R17`, `R27`, `R28`, `R50`, `R55`.  
**Target Performa:** Evaluasi indikator & KPI eksekutif `< 25 ms` warm / `< 120 ms` cold.

1. **Hapus Pembungkus Fungsi pada `r.match_status` (`R14`, `R28`, `R55`, `AnalyticsQueryEngine.php:316–395`)**:
   - Ekspresi SQL yang dihasilkan mengandung `LOWER(TRIM(COALESCE(r.match_status::text, ''))) = LOWER(TRIM('matched'))` padahal kolom `match_status` bertipe string/enum terkontrol lowercase (`matched`, `unmatched`, `ambiguous`, `not_applicable`). Ganti kompilasi filter dengan `r.match_status = ?` agar indeks `idx_odr_active_dataset_status` langsung digunakan optimizer.
2. **Konsolidasi Hitung Dataset & PBB di `ExecutiveIntelligenceDashboard` (`R10`, `R17`)**:
   - Gunakan `OpdDatasetStatsService` di `buildFreshnessAndOverviewPayload()` (`L507`) menggantikan scan mandiri `opd_dataset_records`.
   - Ganti CTE `fa_pbb` (`L637–661`) agar me-join Materialized View `mv_bapenda_pbb_record_summary` sehingga bebas dari `LATERAL jsonb_array_elements` pada ratusan ribu record Bapenda.
   - Selaraskan `ProactiveIntelligenceService:66` (`R50`) dan `AnalyticsQueryEngine:511` (`R27`) dengan cache global KPI teragregasi + indeks `kk_anggotas`.

---

### Klaster C7 — Spatial `MapBlockManager`, `AdvancedAuditTrail` & Background Sync Commands
**Cakupan:** `R11`, `R24`, `R31`, `R32`, `R35`, `R40`, `R52`, plus temuan `integrasi_opd_search_index` (`474.371` seq scan).  
**Target Performa:** `AdvancedAuditTrail` `< 35 ms`; `MapBlockManager` `< 20 ms`; `SyncSurveyCoordinates` & `SyncKKFromSurveyAnswer` inkremental bebas *row-skipping bug*.

1. **`AdvancedAuditTrail.php` (`R11`, `5.801 ms`)**: Tambahkan partial index yang persis cocok dengan predikat tab *Aktor Pengguna* (`WHERE user_id IS NOT NULL OR (actor_name IS NOT NULL AND actor_name <> 'System')`) dan cache `COUNT(*)` per tab selama 30 detik ketika input pencarian kosong.
2. **`MapBlockManager.php:259` (`R31`, `2.580 ms`)**: Konsolidasikan seluruh `COUNT(DISTINCT rw)` / `COUNT(DISTINCT kelurahan_slug)` di `overviewMetrics()` ke dalam 1 query single-pass yang di-cache via `Cache::flexible('spatial:map_blocks_overview:v1', [300, 1800], ...)` + indeks `idx_map_blocks_region_rw_rt`.
3. **`SyncKKFromSurveyAnswer.php:286` (`R40`, `19x`, `1.850 ms`)**: Tambahkan indeks **non-parsial** `idx_kk_anggotas_fa_all ON kk_anggotas (form_answer_id)` karena sinkronisasi sengaja membaca baris soft-deleted (sehingga partial index `WHERE deleted_at IS NULL` tidak pernah dipakai!).
4. **`SyncSurveyCoordinates.php` (`R24`, `R32`, `R35`, `R52`)**:
   - **Perbaikan Bug `chunk()` + `OFFSET`**: `L84` menggunakan `->orderBy('id')->chunk($chunkSize)` sembari memodifikasi kondisi `WHERE` (`loc.point_koordinat IS NULL`), yang berisiko melewatkan baris di setiap halaman berikutnya. Ubah menjadi `->chunkById($chunkSize, ..., 'fa.id', 'id')`.
   - Ubah query dari VIEW `survey_answers` menjadi query langsung ke `form_answers fa LEFT JOIN form_answer_locations loc ON loc.form_answer_id = fa.id` dengan watermark inkremental (`loc.id IS NULL OR fa.updated_at > loc.updated_at`).
5. **Indeks Pendukung `integrasi_opd_search_index` (`474.371` Seq Scans / `3,23 Miliar` tup read)**:
   - Migrasi pembersihan sebelumnya (`2026_11_21_000007`) menghapus `integrasi_opd_search_index_survey_answer_id_index` tanpa menambahkan indeks tunggal `(form_answer_id)` maupun indeks pola `(opd_code varchar_pattern_ops, filter_key, form_answer_id)` yang dibutuhkan oleh `SurveyController:1931/1951` (`WHERE oidx.opd_code LIKE 'bapenda%'`). Tambahkan kedua indeks ini agar `seq_scan` anjlok drastis.

---

### Klaster C8 — Isolasi Operasi Maintenance (`VACUUM`) & Observabilitas `pg_stat_statements`
**Cakupan:** `R04`, `R15`, `R16`, `R33`, `R39`, `R43`, `R46`, `R58`.

1. **Asinkronisasi Aksi `VACUUM` & `VACUUM (ANALYZE)` via Scheduler Task V.1.0**:
   - `DatabaseTableInspectorService.php:200 & 480` mengeksekusi `VACUUM (ANALYZE)` tabel `1,47 GB` secara sinkron di thread HTTP Livewire (`default-livewire.update`, hingga `15.627 ms`), berisiko memicu gateway timeout PHP-FPM / Nginx. Pindahkan eksekusi UI ke `TrackedJob` (`dispatch`) + `WithJobProgress` + `<x-custom.job-progress-overlay />` dan catat ke `scheduled_task_logs`.
2. **Pemisahan Kategori Maintenance pada `DatabaseSlowQueryService`**:
   - Tambahkan filter/klasifikasi SQL agar pernyataan DDL/maintenance (`VACUUM`, `ANALYZE`, `REINDEX`, `REFRESH MATERIALIZED VIEW`, `CREATE INDEX`) dapat disaring (default fokus ke query aplikasi di `TabSlowQueries`, dengan toggle *"Tampilkan Query Maintenance"*).
3. **Cache Ukuran Database (`R58`, `DatabaseTelemetryService.php:419`)**:
   - Cache metrik `pg_database_size()` / `datfrozenxid` di `Cache::flexible` (60 detik fresh / 300 detik stale).

---

## 5. Rencana Migrasi Indeks Non-Blocking & Tuning PostgreSQL

### 5.1. Aturan Keselamatan Migrasi Produksi (`CREATE INDEX CONCURRENTLY`)
Karena ukuran tabel `opd_dataset_records` mencapai **1,47 GB** (`412k` baris) dan `map_blocks` **303 MB**, pembuatan indeks **DILARANG KERAS** memakai `CREATE INDEX` standar yang mengunci penulisan tabel (`SHARE` lock) terhadap surveyor mobile maupun webhook sinkronisasi OPD.

Seluruh indeks baru wajib dimuat dalam migrasi terdedikasi **`2026_11_25_100000_optimize_slow_queries_concurrent_indexes.php`** dengan konfigurasi:
- `public $withinTransaction = false;` (wajib agar PostgreSQL mengizinkan `CONCURRENTLY`).
- Pengecekan driver `DB::getDriverName() === 'pgsql'` (fallback indeks biasa hanya untuk SQLite/MySQL lokal).
- Penambahan klausa `CREATE INDEX CONCURRENTLY IF NOT EXISTS`.
- Penyetelan lokal sesi `SET statement_timeout = '0'; SET maintenance_work_mem = '256MB';` hanya untuk koneksi migrasi.

#### Daftar Lengkap DDL Indeks & Materialized View Baru

| # | Target Tabel | Nama Indeks / MV | Definisi SQL (PostgreSQL 16) | Mempercepat |
| :-: | :--- | :--- | :--- | :--- |
| 1 | `opd_dataset_records` | `idx_odr_active_dataset_status` | `(dataset_id, match_status, record_status) WHERE deleted_at IS NULL` | `C1`, `C2`, `C6` (`R03`, `R10`, `R12`, `R38`, `R57`) |
| 2 | `opd_dataset_records` | `idx_odr_dataset_id_desc_active` | `(dataset_id, id DESC) WHERE deleted_at IS NULL` | `R07` (`MapOpdDatasetViewerService` `LIMIT 10`) |
| 3 | `opd_dataset_records` | `idx_odr_nik_hash_dataset_active` | `(extracted_nik_hash, dataset_id) WHERE deleted_at IS NULL AND extracted_nik_hash IS NOT NULL` | `R06` (`DatasetProfilerService` overlap), `R05`, `R08` |
| 4 | `opd_person_matches` | `idx_opm_active_matched_dataset_person` | `(dataset_id, person_id) WHERE is_active = true AND match_status = 'matched'` | `R13`, `R37` (`COUNT(DISTINCT person_id)`) |
| 5 | `form_answers` | `idx_fa_form_active_id_desc` | `(form_id, id DESC) WHERE deleted_at IS NULL` | `R01`, `R09`, `R21` |
| 6 | `form_answers` | `idx_fa_form_creator_id_desc` | `(form_id, created_by, id DESC) WHERE deleted_at IS NULL` | `R19` (riwayat mobile surveyor) |
| 7 | `form_answers` | `idx_fa_pdam_pelanggan_active` | `((COALESCE(NULLIF(TRIM(answers->'verifikasi_data_pdam'->>'nomor_pelanggan_pdam'), ''), NULLIF(TRIM(answers->'verifikasi_data_pdam'->>'no_pelanggan'), '')))) WHERE deleted_at IS NULL` | `R29` (filter pelanggan PDAM) |
| 8 | `kk_anggotas` | `idx_kk_anggotas_fa_all` | `(form_answer_id)` *(non-partial)* | `R40` (`SyncKKFromSurveyAnswer`) |
| 9 | `form_answer_anomalies` | `idx_faa_answer_active` | `(form_answer_id) WHERE is_ignored = false` | `R02` & subquery anomali aktif (`76k` seq scans) |
| 10 | `integrasi_opd_search_index` | `idx_iosi_form_answer_id` & `idx_iosi_opd_code_pattern` | `(form_answer_id)` dan `(opd_code varchar_pattern_ops, filter_key, form_answer_id)` | Filter `opd_code LIKE 'bapenda%'` (`474k` seq scans) |
| 11 | `map_blocks` | `idx_map_blocks_region_rw_rt` | `(kecamatan_slug, kelurahan_slug, rw, rt)` | `R31` (`MapBlockManager` overview metrics) |
| 12 | `advanced_audit_logs` | `idx_adv_audit_human_actor_created` | `(created_at DESC, id DESC) WHERE (user_id IS NOT NULL OR (actor_name IS NOT NULL AND actor_name <> 'System'))` | `R11` (`AdvancedAuditTrail`) |
| 13 | *(Materialized View)* | `mv_bapenda_pbb_record_summary` | Ringkasan `record_id`, `total_nop`, `lunas_nop_count`, `belum_lunas_nop_count`, `total_tunggakan`, `sample_nop` + `UNIQUE INDEX (record_id)` | `R17`, `R18` (hilangkan `LATERAL jsonb_array_elements`) |

### 5.2. Rencana `ANALYZE` & Konfigurasi PostgreSQL 16 Produksi

1. **Langkah Segera Tanpa Restart (`0 ms` downtime):**
   ```sql
   ANALYZE VERBOSE persons, form_answers, form_answer_locations, form_answer_workflow_states, advanced_audit_logs;
   ALTER DATABASE db_sidak SET random_page_cost = 1.1;
   ALTER DATABASE db_sidak SET jit_above_cost = 500000;
   SELECT pg_reload_conf();
   ```
2. **Langkah Jendela Maintenance Singkat (`< 5 detik` restart PostgreSQL 16):**
   - Sesuaikan `/etc/postgresql/16/main/postgresql.conf`:
     ```ini
     shared_buffers = 2GB
     effective_cache_size = 6GB
     maintenance_work_mem = 256MB
     shared_preload_libraries = 'pg_stat_statements'
     pg_stat_statements.max = 5000
     pg_stat_statements.track = all
     ```
   - Setelah restart, jalankan `CREATE EXTENSION IF NOT EXISTS pg_stat_statements;` pada `db_sidak` untuk mengaktifkan analitik query tingkat kernel di `/system/database-monitor?activeTab=queries`.

---

## 6. Matriks Cache, Roadmap 5 Fase, SLA KPI & Rollback

### 6.1. Matriks Invalidasi Cache Event-Driven

| Cache Key Pattern | Strategi `Cache::flexible` (Fresh / Stale) | Estimasi Memori Redis | Titik Invalidasi Wajib |
| :--- | :---: | :---: | :--- |
| `opd:dataset_status_matrix:v1` | `60s / 300s` | `< 15 KB` | `OpdDynamicImportService`, `OpdIntegrationService`, `OpdDataSource`/`OpdDataset`/`OpdCascadeDeletionService` |
| `opd:dashboard:nik_kpis:v1` | `300s / 1800s` | `< 1 KB` | `SyncKKFromSurveyAnswer`, `FormAnswerObserver` (delete/create) |
| `survey:block_totals:{formId}:{scopeHash}` | `120s / 600s` | `< 5 KB` per scope | `SyncSurveyBlocks`, `MapBlockImport`, mutasi blok `FormAnswerBlock` |
| `summary_mv:v2:{slug}:{mvTs}:{filterHash}` | `600s` (version-keyed `mv_meta`) | `< 40 KB` per region | Otomatis kadaluarsa saat `RefreshMaterializedViewsSurveyor` memperbarui `mv_meta.last_refresh` |
| `sidebar.badge.v2.{roles}.{scope}.{hash}` | `180s / 900s` + Lock | `< 2 KB` total sistem | Event existing `refresh-sidebar-counters`, mutasi verifikasi/anomali, `Cache::forget` wildcard scope |
| `spatial:map_blocks_overview:v1` | `300s / 1800s` | `< 20 KB` | Impor/hapus poligon di `MapBlockService` / `MapBlockManager` |
| `dataset_profile:v2:{datasetId}:{syncedTs}` | `1800s` (version-keyed) | `< 30 KB` per dataset | Otomatis kadaluarsa saat `opd_datasets.last_synced_at` berubah |
| `db_monitor:db_sizes:v1` | `60s / 300s` | `< 2 KB` | Tombol refresh manual / setelah `VACUUM` job selesai |

### 6.2. Roadmap Implementasi Bertahap (5 Fase)

| Fase | Prioritas | Ruang Lingkup Pekerjaan | Dampak Kumulatif |
| :---: | :---: | :--- | :--- |
| **Fase 1** | **P0 (Kritis)** | Eksekusi `ANALYZE` 5 tabel stale + tuning database (`random_page_cost=1.1`, `jit_above_cost=500000`) + Migrasi non-blocking `CREATE INDEX CONCURRENTLY` (`idx_odr_*`, `idx_opm_*`, `idx_fa_*`) + `OpdDatasetStatsService` + Eliminasi VIEW `integrasi_data_opd` dari `OpdDashboard`, `OpdHealthService`, `OpdList`, `SurveyController`, dan `TableOpdDataRecap`. | Memangkas **~87% total beban DB** (`6.917s+` dari `7.639s`). |
| **Fase 2** | **P0 / P1** | Implementasi Keyset Cursor `?before_id=` & hapus `answers::text ILIKE` + 3x count pada `SurveyController:2012` & `InternalMapDataProviderController:283`; perbaikan `MapBlockService:245` (`ANY(?::bigint[])` + compact mode); `MapOpdDatasetViewerService` (`LIMIT 10` sebelum join); `MapOpdCatalogService` (`UNION`); serta `mv_bapenda_pbb_record_summary`. | Mengubah latensi endpoint puncak `30,39 dtk` menjadi `< 50 ms`; bebas bloat hash slow-log. |
| **Fase 3** | **P1** | Delegasi `SummaryDataWargaPkuPage` & `Api\SummaryController` ke `DashboardSummaryMvService`; single-pass `GROUPING SETS` di `DashboardSummaryMvService`; perbaikan cache key global `SidebarCounterBadge`; batas `whereIn` di `DashboardService::getTopSurveyors()`. | Menghilangkan OOM/stall `29,5s` pada Summary PKU & `474` slow miss badge sidebar. |
| **Fase 4** | **P2** | Konsolidasi single-pass `DatasetProfilerService:238`; perbaikan predikat `match_status` di `AnalyticsQueryEngine`; pemakaian `mv_bapenda_pbb_record_summary` di `ExecutiveIntelligenceDashboard:637`; perbaikan `chunkById` & watermark di `SyncSurveyCoordinates`; indeks `integrasi_opd_search_index` & `SyncKKFromSurveyAnswer`. | Memangkas waktu analitik profil dataset, dashboard eksekutif, dan cron sinkronisasi. |
| **Fase 5** | **P2** | Konversi `VACUUM (ANALYZE)` sinkron menjadi `TrackedJob` Scheduler Task V.1.0 (`WithJobProgress`); filter kategori maintenance pada `DatabaseSlowQueryService`; caching `pg_database_size()`; serta aktivasi `pg_stat_statements` + penyesuaian `shared_buffers = 2GB`. | Membebaskan worker PHP-FPM/Livewire dari blokir maintenance & mengaktifkan telemetri kernel PG. |

### 6.3. Matriks Target SLA Terukur (Before vs After)

| Pola / Endpoint | Baseline Aktual Produksi | Target Pasca-Optimasi | Metode Verifikasi |
| :--- | :---: | :---: | :--- |
| `OpdDashboard:320` (`R38`) | `1.367 ms` avg / `4.141x` | **`< 5 ms`** (Cache hit `< 1 ms`) | Benchmark transaksi + pantau slow log 24 jam |
| `OpdHealthService:82` (`R03`) | `1.444 ms` avg / `17.189 ms` max | **`< 5 ms`** | PHPUnit Feature + `EXPLAIN` index-only |
| `SurveyController:2012` (`R01`) | `18.774 ms` avg / `30.394 ms` max | **`< 50 ms`** (Cursor) / **`< 250 ms`** (Offset) | API Feature test cursor & paginasi |
| `SurveyController:2341/2047` (`R05/R08`) | `4.434 ms` avg / `12.787 ms` max | **`< 10 ms`** | Feature test blind-index NIK terenkripsi & polos |
| `SummaryDataWargaPku` (`R02`) | `29.503 ms` (`Seq` + RAM JSONB) | **`< 50 ms`** (delegasi MV + `GROUPING SETS`) | Feature test delegasi MV & fallback |
| `MapOpdDatasetViewerService:245` (`R07`) | `4.574 ms` avg / `8.646 ms` max | **`< 5 ms`** | `EXPLAIN` memakai `idx_odr_dataset_id_desc_active` |
| `DatasetProfilerService:311` (`R06`) | `4.611 ms` avg / `11.224 ms` max | **`< 100 ms`** | `EXPLAIN` Index-Only Scan `idx_odr_nik_hash_dataset_active` |
| `DashboardSummaryMvService:202` (`R22`) | `1.361 ms` avg / `3.052 ms` max | **`< 180 ms`** cold / **`< 2 ms`** warm | Benchmark single-pass `GROUPING SETS` + cache |
| `MapBlockService:245` (`R41..R60`) | `1.000–1.617 ms` | **`< 25 ms`** + 1 SQL hash | Telemetry log & compact projection test |
| `SidebarCounterBadge:221` (`R21/R25/R30`) | `474` slow hits (`93,4s`) | **`0` slow hits** | Uji multi-user shared cache hit |

### 6.4. Strategi Pengujian & Rencana Rollback Aman

1. **Aturan Ketat Pengujian (`AGENTS.md`)**:
   - Seluruh pengujian feature/unit **WAJIB** menggunakan `Illuminate\Foundation\Testing\DatabaseTransactions` dan factory akun uji terisolasi (`User::factory()->create()`), **TIDAK PERNAH** memakai `RefreshDatabase` atau memodifikasi password akun eksisting di database.
   - Uji kontrak kesetaraan hasil (golden-assertion parity check) wajib memastikan bahwa hasil angka `OpdDashboard`, `OpdHealthService`, `SurveyController` (`status`, `opd_integrations`), `SummaryDataWargaPkuPage`, dan `MapBlockService` sebelum vs sesudah refaktor **identik 100%**.
   - Validasi setiap perubahan SQL menggunakan `EXPLAIN (BUFFERS)` di PostgreSQL lokal/staging dalam transaksi *read-only* rollback sebelum deploy ke server.
2. **Rencana Rollback Non-Destruktif**:
   - Seluruh migrasi hanya bersifat **aditif** (`CREATE INDEX CONCURRENTLY IF NOT EXISTS`, MV baru, tanpa mengubah struktur kolom tabel produksi atau menghapus VIEW kompatibilitas `integrasi_data_opd`).
   - Jika terjadi regresi pada salah satu klaster, indeks dapat dilepas tanpa mengunci aplikasi (`DROP INDEX CONCURRENTLY IF EXISTS ...`), dan setiap jalur baca utama (`OpdDatasetStatsService`, delegasi MV `SummaryDataWargaPku`, cursor API) menyediakan mekanisme *backward-compatible fallback* secara terisolasi per kelas layanan.

---

## 7. Keputusan Desain Final Hasil Alignment (`/grill-me`)

Berdasarkan sesi penyelarasan teknis sebelum eksekusi penuh Fase 1–5, disepakati lima keputusan arsitektural final berikut:

1. **Single Source of Truth Data OPD & Kompatibilitas API Peta (`A1`)**:
   - Seluruh UI & API OPD membaca langsung ke tabel fisik `opd_dataset_records` + `opd_person_matches` via **`OpdDatasetStatsService`**, sekaligus memperbaiki bug hitung ganda `2x–3x` di `OpdDashboard` akibat beberapa dataset berbagi `legacy_opd_data_source_id` yang sama (mis. Disperindag ID 9 pada 3 dataset; Disnaker ID 6 & Diskop ID 8 masing-masing pada 2 dataset).
   - Lookup NIK pada `SurveyController` (`listDataWargaPkuKoordinat` & `detailDataWargaPkuKoordinat`) bermigrasi ke **blind-index hash** (`PiiCryptoService::allBlindIndexes()` pada `opd_dataset_records.extracted_nik_hash`) agar akurat untuk dataset terenkripsi PII, sambil mempertahankan key JSON respons API peta eksternal (`opd_integrasi`, `integrasi_opd`) 100% kompatibel.
2. **Strategi Hybrid Paginasi Bulk Koordinat (`A2`)**:
   - Endpoint API koordinat menerapkan **Deferred-Join Index-Only Scan** (mengambil halaman `id` terlebih dahulu via indeks baru `(form_id, id DESC)`, baru me-hydrate kolom penuh via `= ANY(?::bigint[])`) + **1x single-pass cached count** (`in_block` & `total`) sehingga panggilan `?page=1..15` klien eksternal langsung turun dari `30,39 dtk` ke `< 150 ms` tanpa mengubah kontrak klien.
   - Halaman pertama pada endpoint internal juga mengembalikan peta batas `page_cursors` agar **4x concurrent fetch** di [`surveyor-map-scripts.blade.php`](file:///Users/rasyidabdulhalim/Herd/SIDAK/resources/views/livewire/public/surveyor-map-scripts.blade.php) otomatis memakai keyset `?before_id=` (`< 30 ms` per batch).
3. **Penyatuan Statistik Warga PKU ke Materialized View & Jadwal Refresh 10 Menit (`A3`)**:
   - [`SummaryDataWargaPkuPage`](file:///Users/rasyidabdulhalim/Herd/SIDAK/app/Livewire/SummaryDataWargaPkuPage.php) (`/data/survey/{slug}/summary`) dan [`SummaryController`](file:///Users/rasyidabdulhalim/Herd/SIDAK/app/Http/Controllers/Api/SummaryController.php) (`/api/{slug}/summary`) didelegasikan ke [`DashboardSummaryMvService`](file:///Users/rasyidabdulhalim/Herd/SIDAK/app/Services/DashboardSummaryMvService.php) berbasis *Single-Pass `GROUPING SETS`* (dengan fallback ke trait lama hanya jika MV belum terbentuk).
   - Command [`RefreshMaterializedViewsSurveyor`](file:///Users/rasyidabdulhalim/Herd/SIDAK/app/Console/Commands/RefreshMaterializedViewsSurveyor.php) (`mv:refresh data-warga-pku --concurrently`) dijadwalkan setiap **10 menit** pada [`routes/console.php`](file:///Users/rasyidabdulhalim/Herd/SIDAK/routes/console.php), mengecek perubahan pada tabel fisik `form_answers` (`created_at`, `updated_at`, `deleted_at`) serta `form_answer_workflow_states.updated_at`, dan mengganti `Cache::flush()` global dengan invalidasi kunci terarah.
4. **Tuning Engine PostgreSQL 16 Sesuai Kapasitas Server 8 GB RAM / 4 Core (`A4`)**:
   - Parameter produksi disetel ke `random_page_cost = 1.1`, `jit_above_cost = 500000`, `effective_cache_size = '4608MB'`, `maintenance_work_mem = '256MB'`, `shared_buffers = '1536MB'`, dan `shared_preload_libraries = 'pg_stat_statements'` (`pg_stat_statements.track = 'all'`), dilengkapi `ANALYZE` segera pada 5 tabel *stale* (`persons`, `form_answers`, `form_answer_locations`, `form_answer_workflow_states`, `advanced_audit_logs`).
5. **Tata Kelola Observabilitas `TabSlowQueries` & Rollout Penuh Fase 1–5 (`A5`)**:
   - Histori `db_slow_query_logs` dipertahankan utuh (tidak di-truncate), ditambah filter rentang waktu (**1 Jam / 24 Jam / 7 Hari / Semua**, default `24h`) dan toggle **Sembunyikan Maintenance (`VACUUM`)** pada [`TabSlowQueries`](file:///Users/rasyidabdulhalim/Herd/SIDAK/app/Livewire/System/Database/TabSlowQueries.php), pembenahan resolusi rute HTTP `top_route` via `request_path` fallback + pemberian nama rute API di [`routes/api.php`](file:///Users/rasyidabdulhalim/Herd/SIDAK/routes/api.php), serta konversi `VACUUM` tunggal di [`TableDatabaseStatistics`](file:///Users/rasyidabdulhalim/Herd/SIDAK/app/Livewire/System/Database/TableDatabaseStatistics.php) menjadi job asinkron `DatabaseMaintenanceBulkJob`.

