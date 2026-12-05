# Executive Intelligence Dashboard & Dynamic OPD Analytics Platform
## Sistem Pendukung Keputusan Wali Kota Pekanbaru — Project Surveyor / SIDAK

> **Versi Dokumen:** 2.2 (PRD Refinement — Dual Drilldown Profiles, `drilldown_key` Config Manager, Studio Persistence & Visualization Preview)  
> **Tanggal:** 22 November 2026  
> **Target Pengguna:** Wali Kota Pekanbaru (`WALIKOTA`), `SUPER-ADMIN`, dan Eksekutif Pemko Pekanbaru  
> **Dokumen Utama (Master PRD v2.2):** [**`PRD.md` — Product Requirements Document & Functional Audit**](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/modules/executive-intelligence/PRD.md)

---

## 1. Ringkasan Audit Fungsional & Redesign (v2.0 → v2.2)

Berdasarkan evaluasi menyeluruh terhadap implementasi awal (v1), halaman referensi UI (`/data/survey/data-warga-pku/summary/mv` dan `/data/warga/all/list`), serta audit langsung ke source code dan database PostgreSQL (`db_sidak`), spesifikasi modul ini telah diperbarui ke **PRD v2.0 ([PRD.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/modules/executive-intelligence/PRD.md))** yang menetapkan:

1. **Perbaikan Akar Masalah Quick Filter `PBB Lunas` & `PBB Belum Lunas` di `/kependudukan` (Prioritas `P0`):**
   - Mengatasi bug hasil `0` yang disebabkan oleh tabel `integrasi_opd_search_index` yang kosong (`0` baris) dan hardcoded `'bapenda_pbb_status' => null` di `InternalMapDataProviderController::listKoordinat()`.
   - **Melepaskan (decouple) pencarian PBB dari ketergantungan pada polygon block (`form_answer_blocks`):** Dari **8.331** rumah survei wajib pajak yang tertaut ke dataset Bapenda (`dataset_id = 2`), sebanyak **7.951 rumah (95,44%) berada di luar / tanpa polygon block** dan hanya **380 rumah (4,56%) berada di dalam polygon block**. Seluruh survey (dengan block, di luar block, maupun tanpa block) wajib ditemukan dan ditampilkan di peta.
   - Menerapkan **Strict Multi-NOP Aggregation Rule** pada level rumah survei (`form_answers`): menghasilkan **4.286 rumah `PBB Lunas`** (`206` in-block, `4.080` out-of-block) dan **4.045 rumah `PBB Belum Lunas`** (`174` in-block, `3.871` out-of-block).
2. **Penyambungan Penuh Filter Gabungan Lintas OPD & Layer Geospasial OPD di `/kependudukan` (Prioritas `P0`):**
   - Menghubungkan event `dynamic_opd_filters` (`AND`/`OR`) dan `kependudukan-dynamic-opd-layer-toggled` dari `KependudukanFilterSidebar` ke `surveyor-map-scripts.blade.php` dan MapLibre GL JS dengan pembedaan tegas antara **lokasi fisik objek/proyek OPD (`dataset_direct_coordinate`)** vs **lokasi rumah domisili warga (`survey_building_point`)**.
3. **Kontrak Interaksi Terpadu (`AnalyticsDrilldownContract` — `Lihat Data` & `Lihat di Peta`) (Prioritas `P1`):**
   - Mengembangkan komponen **"Total Data Warga — Terkonsolidasi"** (`/data/warga/all/list`) dan seluruh KPI Executive Intelligence agar setiap statistik memiliki aksi **`Lihat Data`** (100% konsisten jumlah record-nya dengan query backend tabel) dan **`Lihat di Peta`** (deep-link ke `/kependudukan` dengan filter aktif dan auto-zoom).
4. **Redesign UI/UX Executive Intelligence & Analytics Studio (Prioritas `P2` & `P3`):**
   - **Executive Intelligence (`/executive-intelligence`):** Mengadopsi pola visual **"Total Data Warga — Terkonsolidasi"** (`.tw-executive-card`, Hero Consolidated Card, Pillar Sub-Cards, Dual/Multi Ratio Bars, dan Executive Drill-Down Modal berpaginasi).
   - **Analytics Studio (`/analytics/studio`):** Mengganti form teknis panjang dengan **10-Step Progressive Disclosure Visual Indicator Wizard**, auto-detection untuk nested JSON array (`response_payload.data[]`), Select2 dengan pencarian aktif, **Zero-Result Diagnostic Preview**, dan **Visual Dashboard Layout Composer**.

---

## 2. Daftar Dokumen dalam Modul `docs/modules/executive-intelligence/`

Seluruh dokumentasi dalam direktori ini telah diselaraskan tanpa duplikasi yang membingungkan:

| No | Dokumen | Peran & Cakupan Spesifikasi |
|---:|---|---|
| **1** | [**PRD.md**](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/modules/executive-intelligence/PRD.md) | **DOKUMEN ACUAN UTAMA (Master PRD v2.2):** Mencakup seluruh audit bug, arsitektur Analytics Studio 3 Tab Utama + Konfigurasi Drilldown, perbaikan persistensi & anti-resurrection seeder, sinkronisasi `analytics_dashboard_widgets` ke Executive Intelligence, Galeri Visualisasi + Preview Modal, Acceptance Criteria, Testing Strategy, Wireframes, dan Diagram Mermaid. |
| **2** | [**UNIVERSAL_DYNAMIC_DATA_TABLE.md**](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/modules/executive-intelligence/UNIVERSAL_DYNAMIC_DATA_TABLE.md) | **ADDENDUM MASTER PRD v2.2 (Universal Dynamic Data Table & Multi-Profile `drilldown_key` Architecture):** Spesifikasi 1 Table Engine untuk 3 Profil (`Survey Data Table` 8 kolom kanonik, `Person/NIK Table`, `Dynamic OPD/Cross-OPD`), katalog 26+ `drilldown_key`, halaman *Drilldown Table Configuration* oleh `SUPER-ADMIN`, serta zero redirect ke `/opd/explorer`. |
| 3 | [DATASET_AUDIT.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/modules/executive-intelligence/DATASET_AUDIT.md) | Inventarisasi detail 12 OPD, 9 dataset aktif (`41.815` record OPD + `15.636` NOP unnested + `173.188` warga tersurvei), metode ingestion, struktur field, dan relasi NIK. |
| 4 | [DATA_PROFILING.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/modules/executive-intelligence/DATA_PROFILING.md) | Hasil data profiling 15 dimensi per dataset, distribusi nilai, temuan anomali kualitas data (*column shift* Excel, variasi nama kecamatan pra-pemekaran, nested JSON array), dan aturan normalisasi. |
| 5 | [ANALYTICS_CATALOG.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/modules/executive-intelligence/ANALYTICS_CATALOG.md) | Katalog indikator & KPI strategis Wali Kota per sektor OPD dan lintas-OPD beserta formula, dimensi, dan mitigasi risiko salah interpretasi. |
| 6 | [ARCHITECTURE.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/modules/executive-intelligence/ARCHITECTURE.md) | Arsitektur komponen modular (`DatasetProfilerService`, `AnalyticsRuleCompiler`, `AnalyticsQueryEngine`, `UniversalTableQueryService`, `UniversalColumnResolverService`, `AnalyticsZeroResultDiagnosticService`, `AnalyticsDrilldownContract`, `DynamicMapAnalyticsService`). |
| 7 | [DATABASE_DESIGN.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/modules/executive-intelligence/DATABASE_DESIGN.md) | Spesifikasi DDL tabel metadata analitik (`analytics_indicators`, `analytics_visualizations`, `analytics_dashboards`, `analytics_dashboard_widgets`, `analytics_map_layers`, `analytics_map_filters`, `analytics_ai_insights`, `analytics_execution_logs`). |
| 8 | [ANALYTICS_ENGINE.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/modules/executive-intelligence/ANALYTICS_ENGINE.md) | Spesifikasi Query Builder, AST Rule Compiler, JSONB & Nested Array Aggregation Engine, Zero-Result Diagnostics, Schema Evolution Guard, dan Data Lineage. |
| 9 | [DYNAMIC_MAP.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/modules/executive-intelligence/DYNAMIC_MAP.md) | Spesifikasi teknis perbaikan Quick Filter PBB (Block-Decoupled & Inclusive Multi-NOP Rule), Cross-OPD Citizen Filter (`AND`/`OR`), dan Dynamic Geospatial Layers pada MapLibre GL JS (`/kependudukan`). |
| 10 | [AI_INTELLIGENCE.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/executive-intelligence/AI_INTELLIGENCE.md) | Arsitektur awal (v2.2) Dataset Intelligence AI, Executive Insight AI, Natural Language Analytics berbasis Semantic Layer, dan protokol Zero-PII *(dikembangkan lebih lanjut pada PRD v3.0 di bawah)*. |
| 11 | [SECURITY.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/executive-intelligence/SECURITY.md) | Matriks RBAC 8 role existing, proteksi dataset `top_secret` (DP3A), PII masking pada drill-down, dan pencegahan SQL injection pada JSONB query builder. |
| 12 | [IMPLEMENTATION_PLAN.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/executive-intelligence/IMPLEMENTATION_PLAN.md) | Roadmap implementasi berdasarkan prioritas **P0 → P1 → P2 → P3 → P4**, pemetaan Acceptance Criteria, dan strategi pengujian otomatis (`DatabaseTransactions`). |
| **13** | [**ai-decision-support/PRD.md**](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/executive-intelligence/ai-decision-support/PRD.md) | **PRD v3.0 — AI Executive Decision Support System:** Transformasi AI Semantic Layer menjadi Real AI Government Intelligence (Audit Aktual, Multi-Provider Gateway + OpenRouter Free, Intelligent Routing Tier 0–3, 22+ Controlled Tools, Cross-OPD & Spatial Intelligence, Government Knowledge Base RAG, 11-Element Recommendation, Security & Privacy, Benchmark Scorecard, Roadmap 9 Fase). |
