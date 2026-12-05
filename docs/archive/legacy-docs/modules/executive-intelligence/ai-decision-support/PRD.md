# MASTER PRD — AI EXECUTIVE DECISION SUPPORT SYSTEM (v3.0)
## Pengembangan AI Semantic Layer Menjadi Real AI Government Intelligence
### Project Surveyor / SIDAK — Pemerintah Kota Pekanbaru

> **Versi Dokumen:** 3.0 (Audit-Grounded Architecture & Multi-Provider AI Decision Support)  
> **Tanggal:** 23 November 2026  
> **Status:** Audit Mode Complete — Siap Review & Eksekusi Bertahap (Fase 1–9)  
> **Halaman Target Utama:** `https://surveyor.pekanbaru.go.id/executive-intelligence` (`/executive-intelligence`)  
> **Pengguna Utama:** Wali Kota Pekanbaru (`WALIKOTA`), `SUPER-ADMIN`, dan Eksekutif Pemko Pekanbaru (`ADMIN`)  
> **Lingkungan Teknis Aktual:** Laravel `13.43.0`, PHP `8.5`, Livewire `4.4.9`, PostgreSQL + PostGIS `3.6.1` + `pg_trgm 1.6`, Reverb `1.14.0`, Spatie Permission `6.25.0`, Guzzle `7.16.5`

---

## Navigasi Paket Dokumentasi PRD (`ai-decision-support/`)

Seluruh 32 komponen spesifikasi PRD diorganisasi secara modular tanpa duplikasi terhadap dokumentasi [Executive Intelligence v2.2](../README.md):

| Dokumen | Cakupan Bagian PRD | Diagram Mermaid |
|---|---|---|
| [**1. PRD.md (Dokumen Ini)**](PRD.md) | Bag. 1–5: Executive Summary, Problem Statement, Audit Arsitektur AI Existing, Audit Semantic Layer, Audit Kapabilitas Dataset OPD | System Architecture |
| [**2. PROVIDER_AND_ROUTING.md**](PROVIDER_AND_ROUTING.md) | Bag. 6–10 & 21–23: Multi-Provider Gateway, Model Registry, Integrasi OpenRouter Free, Free-Only Policy, Intelligent Routing (Tier 0–3), SUPER-ADMIN Config, Usage Tracking, Quota & Cost Control | Provider Abstraction, Model Routing |
| [**3. TOOL_CALLING_AND_REASONING.md**](TOOL_CALLING_AND_REASONING.md) | Bag. 11–19: Tool Calling Architecture, AI Orchestration Loop (No Free SQL), Analytics/Spatial/Knowledge Tools, Cross-OPD & Spatial Intelligence, Government Knowledge Base (RAG), Executive Reasoning, 11-Point Recommendation Framework, Conversational Memory | Tool Calling Lifecycle, Analytics Execution, Cross-OPD Analysis, Knowledge Retrieval, Conversation Lifecycle |
| [**4. UX_SECURITY_AND_DATA_DESIGN.md**](UX_SECURITY_AND_DATA_DESIGN.md) | Bag. 20 & 24–28: UI/UX Executive AI Assistant, Security & Privacy (Zero-PII & Prompt Injection), Model Evaluation & Benchmark Scorecard, API Contracts, Database Design (DDL), Performance & Caching | Security Boundaries |
| [**5. ROADMAP_AND_TESTING.md**](ROADMAP_AND_TESTING.md) | Bag. 29–32: Mandatory Testing Strategy (Suites A–F), 9-Phase Implementation Roadmap, 28-Point Master Acceptance Criteria, Risk Analysis & Mitigation | — |

---

## 1. Executive Summary

Halaman `/executive-intelligence` pada Project Surveyor / SIDAK Pemerintah Kota Pekanbaru telah memiliki fondasi **Dynamic Analytics Engine** yang kuat (v2.2): `AnalyticsQueryEngine`, `AnalyticsRuleCompiler`, `DatasetProfilerService`, `DynamicMapAnalyticsService`, serta `UniversalDynamicDataTableModal` untuk drill-down dan integrasi peta MapLibre (`/kependudukan`).

Namun, hasil **audit source code dan database aktual** membuktikan bahwa fitur **"AI Semantic Layer / Natural Language Analytics (Tanya Data)"** yang saat ini tampil di `/executive-intelligence` **belum menggunakan model AI / LLM sama sekali**. Implementasi `AnalyticsAiIntelligenceService::answerNaturalLanguageQuestion()` saat ini merupakan **pencocokan kata kunci statis (`str_contains`)** terhadap indikator terdaftar dengan beberapa *hardcoded dataset ID* (`17`, `20`, `28`, `29`, `32`), tanpa memori percakapan, tanpa kemampuan memanggil beberapa query sekaligus, tanpa analisis lintas-OPD dinamis, dan tanpa penalaran rekomendasi kebijakan.

PRD v3.0 ini merancang transformasi terukur dari **AI Semantic Layer berbasis rule/keyword** menjadi **Real AI Executive Decision Support System** yang:
1. **Mempertahankan 100% fondasi Semantic Layer & Dashboard v2.2 existing** tanpa merusak KPI, grafik, Universal Data Table, maupun peta MapLibre.
2. **Membangun AI Provider Gateway multi-vendor (`AIProviderInterface`)** dengan **OpenRouter API (Free Models: `openrouter/free` & pinned `:free`)** sebagai provider tahap pertama, dilengkapi **Free-Only Policy** ketat dan manajemen model dinamis oleh `SUPER-ADMIN` tanpa deploy.
3. **Menghubungkan LLM ke data aktual SIDAK melalui Controlled Tool Calling** (Dataset Discovery, Analytics, Spatial, Government Knowledge Base) — **0% raw SQL bebas** dan **0% pengiriman PII (NIK/KK/Nama/HP/Alamat)** ke provider eksternal.
4. **Menghadirkan Executive Reasoning & Evidence-Based Recommendation** yang menggabungkan agregat lintas-OPD dengan dokumen resmi pemerintahan (RPJMD, RKPD, Renstra, IKU) dalam percakapan multi-turn bagi Wali Kota Pekanbaru.

---

## 2. Problem Statement

Berdasarkan audit operasional dan kebutuhan pengambilan keputusan Wali Kota Pekanbaru:

1. **Gap antara Ekspektasi Eksekutif vs Implementasi NLQ Existing:** Wali Kota membutuhkan diskusi strategis multi-tahap (*"Wilayah mana yang perlu perhatian prioritas? Apa keterkaitan pencari kerja dengan UMKM dan tunggakan PBB? OPD mana yang harus bertindak?"*), sementara NLQ existing hanya mencocokkan 1 indikator tunggal berbasis `if (str_contains(...))` dan tidak memahami pertanyaan lanjutan.
2. **Keterbatasan Analisis Lintas-OPD & Kebijakan:** `buildRegionalComparisonMatrix()` hanya menampilkan tabel statis untuk 5 sumber hardcoded (Warga, PBB `#2`, PBG `#28`, UMKM `#20`, Pencaker `#17`). Ketika dataset OPD lain (misal Dinsos DTSEN/Bansos, Dinkes Stunting, Disdik ATS, Bappeda P3KE) mulai terisi, sistem NLQ tidak dapat menemukannya secara dinamis.
3. **Belum Ada Integrasi LLM Multi-Provider & Proteksi Biaya:** Tidak terdapat konfigurasi provider AI, katalog model, pemantauan kuota/token, maupun mekanisme penggantian model tanpa deployment.
4. **Belum Ada Government Knowledge Base:** Belum ada modul penyimpanan dan pencarian dokumen resmi Pemko Pekanbaru (RPJMD, RKPD, Renstra, IKU, regulasi) sehingga rekomendasi belum bisa disandingkan dengan program/kewenangan resmi OPD.
5. **Risiko Privasi Data Kependudukan (UU PDP):** SIDAK menyimpan `133.345+` hingga `173.188` data penduduk dengan NIK, KK, dan alamat. Menghubungkan LLM eksternal tanpa gerbang sanitasi agregat-only dan redaksi PII berisiko fatal membocorkan data pribadi warga.

---

## 3. Current AI Architecture Audit (Hasil Audit Aktual)

Audit langsung terhadap repository `/Users/rasyidabdulhalim/Herd/SIDAK` dan database PostgreSQL (`db_sidak`) pada 23 November 2026:

### 3.1 Audit Halaman `/executive-intelligence`

| Komponen | Lokasi File Aktual | Temuan Audit |
|---|---|---|
| **Route** | `routes/web.php:178` (`executive.dashboard`) | `GET /executive-intelligence` di bawah middleware `auth`, `jetstream.auth_session`, `verified`, `restrict.user.dashboard`, `ensure.has.set.profile`, `menu.access`. |
| **Permission & RBAC** | `ExecutiveIntelligenceDashboard::mount()` & `config/sidebar.php:26-33` | Hanya role `['SUPER-ADMIN', 'WALIKOTA', 'ADMIN']` (`min_role_level: 6`). Role lain mendapat `abort(403)`. |
| **Livewire Component** | `app/Livewire/Analytics/ExecutiveIntelligenceDashboard.php` | Memiliki properti `$nlqQuestion` (string) dan `$nlqAnswer` (`?array` tunggal — tertimpa setiap pertanyaan baru). Method `askQuestion()` dan `askPresetQuestion()` memanggil `AnalyticsAiIntelligenceService::answerNaturalLanguageQuestion()` secara sinkron. |
| **Blade View** | `resources/views/livewire/analytics/executive-intelligence-dashboard.blade.php` | Section 7 (baris 1158–1220) berupa 1 kotak input teks (`col-xl-5`) + 3 tombol preset hardcoded + 1 kotak hasil statis (`headline_answer`, `explanation`, `formula_human`). Tidak ada thread percakapan, streaming, cancel, retry, copy, grafik inline, atau tombol drill-down/peta pada jawaban AI. |
| **JavaScript & Streaming** | Tidak ada modul JS khusus AI di `resources/js/` | Tidak ada SSE/WebSocket streaming, tidak ada progres tahap eksekusi tool. Laravel Reverb (`1.14.0`) sudah terpasang di `composer.json` dan `config/reverb.php`. |
| **Loading & Error Handling** | Blade baris 1177–1184 | Sudah mematuhi aturan `wire:loading.attr="disabled"` dan `wire:target="askQuestion"` + `style="display: none;"`. Namun tidak ada penanganan error provider (429/timeout/quota) karena belum ada panggilan API eksternal. |
| **Integrasi AI API** | **TIDAK ADA** pada modul Analytics/Executive | Satu-satunya AI di aplikasi ada pada paket vendor `xdiego1st/wa-integration` (`waku/dashboard/ai/*`). Tidak ada `config/ai.php`, tidak ada env `OPENROUTER_API_KEY` / `OPENAI_API_KEY` / `GEMINI_API_KEY`. |
| **Data Source & Drilldown** | `AnalyticsQueryEngine`, `UniversalDynamicDataTableModal`, `ExecutiveNikInspector` | KPI Cards, Visualisasi Grafik, Regional Matrix, dan `UniversalDynamicDataTableModal` sudah berjalan baik dengan 5 Quad-Ancestor Dark Mode. |

### 3.2 Audit Kemampuan Existing vs Target (Gap Matrix)

| Fitur | Kondisi Existing (Hasil Audit) | Keterbatasan Kritis | Rekomendasi Solusi (v3.0) |
|---|---|---|---|
| **Natural Language Analytics** | `AnalyticsAiIntelligenceService::answerNaturalLanguageQuestion()` (baris 329–464) memakai pencocokan kata kunci statis `str_contains()` ke 1 `AnalyticsIndicator`. | Tidak memakai LLM; gagal memahami pertanyaan majemuk, sinonim, sebab-akibat, atau indikator di luar 11 keyword hardcoded; hardcoded `dataset_id` (`17`, `20`, `28`, `29`, `32`). | Ganti pipeline NLQ dengan **LLM Tool-Calling Orchestrator** berbasis `AIProviderInterface` + Semantic Layer Tools, tetap pertahankan Tier 0 deterministic fast-path. |
| **Dataset Discovery** | `DatasetProfilerService::discoverAvailableFields()` & `profileDataset()` hanya dipakai oleh `SUPER-ADMIN` di Analytics Studio. | Tidak dapat dipanggil secara dinamis oleh AI saat menjawab pertanyaan; AI hanya tahu indikator yang sudah didaftarkan di `analytics_indicators`. | Ekspos `discover_datasets`, `get_dataset_metadata`, `get_dataset_fields`, `get_dataset_quality`, `get_indicator_catalog` sebagai AI Tools. |
| **Query Engine** | `AnalyticsQueryEngine` + `AnalyticsRuleCompiler` sangat solid (18 operator AST, JSONB unnest `response_payload.data[]`, safe numeric casting, RBAC, `AnalyticsSchemaGuardService`, cache 120s, `analytics_execution_logs`). | Belum mendukung perbandingan multi-periode (`compare_periods`), tren waktu (`analyze_trend`), deteksi anomali statistik (`analyze_anomalies`), dan ad-hoc multi-dataset join tanpa indikator pra-daftar. | Pertahankan `AnalyticsQueryEngine` & `AnalyticsRuleCompiler` sebagai satu-satunya eksekutor SQL aman; tambah service komparasi, tren, anomali, dan ad-hoc semantic query tervalidasi. |
| **AI Provider** | Tidak ada integrasi LLM pada modul Executive Intelligence. | Tidak bisa mengakses model AI; tidak ada manajemen provider/model di admin. | Bangun **Multi-Provider AI Gateway** (`AIProviderInterface`) dengan `OpenRouterProvider` (tahap 1), `GeminiProvider`, `OpenAIProvider`, `CompatibleOpenAIProvider`, `LocalLLMProvider` (siap plug-in). |
| **Tool Calling** | Belum ada (`0` tool definitions, `0` orchestration loop). | AI tidak bisa melakukan investigasi bertahap (discover → query → compare → retrieve policy → synthesize). | Bangun **AI Orchestration Engine** dengan 20+ tool terklasifikasi, validasi argumen ketat, batas iterasi (`max_steps`), dan graceful fallback bila model gagal tool calling. |
| **Conversation History** | Tidak ada tabel percakapan; hanya properti ephemeral `$nlqAnswer` di Livewire. | Hilang saat refresh; tidak mendukung pertanyaan lanjutan (*follow-up*), tidak ada ringkasan konteks, tidak ada isolasi per-user. | Tambah tabel `ai_conversations`, `ai_messages`, `ai_tool_executions` dengan isolasi ownership per-user dan rolling context summary. |
| **Cross-OPD Analytics** | `analytics_relationships` + `join_config` (`EXISTS`/`NOT EXISTS` via `extracted_nik_hash`) + `buildRegionalComparisonMatrix()` (hardcoded 5 sumber). | Tidak dinamis untuk 25 dataset terdaftar; tidak ada analisis irisan multi-OPD otomatis atau identifikasi wilayah multi-masalah oleh AI. | Bangun `cross_opd_analysis` & `compare_regional_indicators` tools yang membaca `analytics_relationships` dan `opd_person_matches` secara dinamis. |
| **Spatial Analytics** | `DynamicMapAnalyticsService` mendukung GeoJSON `dataset_direct_coordinate` dan `survey_building_point` + `analytics_map_layers` & `analytics_map_filters` di PostGIS `3.6.1`. | Belum terhubung ke AI; AI belum bisa menganalisis konsentrasi spasial atau menyertakan deep-link peta dengan filter spesifik di jawaban. | Ekspos Spatial Tools (`get_spatial_distribution`, `analyze_spatial_concentration`, `get_region_summary`, `get_map_layer_metadata`) + deep-link MapLibre `/kependudukan`. |
| **Government Knowledge Base** | Tidak ada modul dokumen kebijakan / RAG. PostgreSQL memiliki `pg_trgm 1.6` namun **belum memasang `pgvector`**. | AI tidak mengetahui RPJMD, RKPD, Renstra OPD, IKU, atau regulasi Pemko Pekanbaru. | Bangun modul `Government Knowledge Base` dengan Hybrid Retrieval (Fase 1: PostgreSQL `tsvector` + `pg_trgm` + metadata filter; Fase 2: opsional `pgvector`). |

---

## 4. Existing Semantic Layer Audit

Fondasi Semantic Layer yang sudah ada di SIDAK (migrasi `2026_11_22_000010_create_executive_analytics_tables.php`) terdiri dari **10 tabel** dan **12 service class** yang **WAJIB dipertahankan** sebagai fondasi (tidak boleh diganti ulang):

### 4.1 Inventarisasi Tabel Semantic Layer Existing

| Tabel Database | Model Eloquent | Peran dalam Semantic Layer | Status Reuse di PRD v3.0 |
|---|---|---|---|
| `analytics_indicators` | `AnalyticsIndicator` | Katalog metrik/indikator tervalidasi (`source_type`, `dataset_id`, `metric_field`, `aggregation_method`, `filter_rules`, `join_config`, `allowed_roles`, `schema_status`) | **Dipertahankan & Diekspos** ke tool `get_indicator_catalog`, `get_metric`, `get_indicator_definition` |
| `analytics_relationships` | `AnalyticsRelationship` | Kamus relasi lintas-dataset (`deterministic_exact`, `opd_person_match`, `extracted_nik_hash`) | **Dipertahankan & Diekspos** ke tool `get_relationship_catalog` & `cross_opd_analysis` |
| `analytics_visualizations` | `AnalyticsVisualization` | Definisi chart (`bar`, `horizontal_bar`, `donut`, dll.) terikat ke indikator | **Dipertahankan** untuk rendering grafik dashboard & rich response AI |
| `analytics_dashboards` & `analytics_dashboard_widgets` | `AnalyticsDashboard`, `AnalyticsDashboardWidget` | Layout dashboard eksekutif (Single Source of Truth KPI & Chart) | **Dipertahankan utuh** |
| `analytics_map_layers` & `analytics_map_filters` | `AnalyticsMapLayer`, `AnalyticsMapFilter` | Metadata layer GIS (`dataset_direct_coordinate` vs `survey_building_point`) & filter peta lintas-OPD | **Dipertahankan & Diekspos** ke Spatial AI Tools |
| `analytics_drilldown_configs` | `AnalyticsDrilldownConfig` | Konfigurasi `drilldown_key` untuk Universal Dynamic Data Table | **Dipertahankan** untuk tombol aksi `Lihat Data` pada jawaban AI |
| `analytics_ai_insights` | `AnalyticsAiInsight` | Penyimpanan rekomendasi indikator (`recommended` → `approved` oleh `SUPER-ADMIN`) & Executive AI Briefing | **Dipertahankan** untuk Pilar 1 (Dataset Recommender) & Pilar 2 (Approved Briefings) |
| `analytics_execution_logs` | `AnalyticsExecutionLog` | Audit log eksekusi query analitik (`execution_context`, `execution_time_ms`, `cache_hit`) | **Dipertahankan** (konteks `'ai_tool_call'` ditambahkan tanpa mengubah skema tabel) |

### 4.2 Audit Komponen Keamanan Semantic Layer Existing

1. **`AnalyticsRuleCompiler`**: Validasi identifier ketat (`/^[a-zA-Z0-9_.\[\]]+$/`), seluruh nilai filter menggunakan parameterized SQL bindings (`?`), serta `wrapSafeNumericExpression()` mencegah error casting pada data Excel yang kotor (*column shift*).
2. **`AnalyticsSchemaGuardService`**: Memvalidasi kompatibilitas indikator terhadap `activeSchema` sebelum eksekusi.
3. **`AnalyticsIndicator::isAccessibleBy(?User $user)`**: Memeriksa `SUPER-ADMIN`, proteksi `isTopSecret()` (memerlukan permission `opd.view.top_secret`), dan `allowed_roles`.
4. **`AnalyticsQueryEngine::applyActorRegionalScope()`**: Mengunci scope kecamatan/kelurahan untuk `ADMIN-KECAMATAN` / `ADMIN-KELURAHAN`.
5. **`AnalyticsAiIntelligenceService::sanitizePayloadForAi()`**: Sudah memiliki daftar `$forbiddenKeys` (NIK, KK, nama, alamat, HP, email) dan regex 16-digit NIK + nomor HP, namun **belum menangani nested object kunci baru secara menyeluruh, belum memiliki small-cell suppression threshold, dan belum terintegrasi dengan AI Provider Gateway**.

---

## 5. OPD Dataset Capability Audit (Data Aktual)

### 5.1 Catatan Transparansi Lingkungan Database

Hasil inspeksi langsung terhadap database lokal `db_sidak` (23 November 2026) vs snapshot audit terisi (`DATASET_AUDIT.md`, 22 November 2026):
- **Populasi Lokal Aktual (`db_sidak`):** `133.345` `persons`, `133.345` `kk_anggotas`, `72.458` `form_answers`, `12` `opds`, `25` `opd_datasets` terdaftar. Pada snapshot lokal saat audit ini dijalankan, `opd_dataset_records = 0` dan `analytics_* = 0` (belum dilakukan import ulang Excel/API sync atau kunjungan pertama `/executive-intelligence` yang memicu `AnalyticsDefaultCatalogSeederService::ensureInitialized()`).
- **Populasi Produksi / Ter-ingest (`DATASET_AUDIT.md`):** `173.188` `persons`, `52.805` `kks`, `71.424` `buildings`, `9` dataset aktif terisi dengan `41.815` `opd_dataset_records` (`15.636` NOP unnested Bapenda) dan `13.796` `opd_person_matches` (`matched`).

> [!IMPORTANT]
> Sistem AI **WAJIB selalu membaca kondisi dataset secara dinamis dari database saat runtime** (bukan hardcode angka atau dataset ID). Apabila suatu dataset memiliki `0` record aktif pada lingkungan tertentu, tool `discover_datasets` dan `get_dataset_quality` wajib melaporkan status `empty / belum tersinkronisasi` secara jujur sehingga AI tidak pernah mengarang angka.

### 5.2 Inventarisasi Aktual 12 OPD & 25 Dataset Terdaftar (`opds` & `opd_datasets`)

| ID | OPD (`opds`) | Dataset Terdaftar (`opd_datasets`) | Channel | Sensitivitas | Kapabilitas AI Analytics |
|---:|---|---|---|---|---|
| 1 | **Bappeda** | `#1` `bappeda_p3ke_miskin_ekstrem` — P3KE Warga Miskin Ekstrem (NIK) | `excel` | `confidential` | Siap otomatis via Schema Discovery saat terisi; aggregate-only lintas wilayah & irisan Bansos/UMKM |
| 2 | **Bapenda** | `#2` `bapenda_wajib_pajak_nop` — Wajib Pajak (NIK) & NOP PBB-P2 | `api` | `confidential` | **Sangat Tinggi** (`9.225` WP / `15.636` NOP pada prod): unnested `response_payload.data[]`, tunggakan Rp, tagihan, kepatuhan Lunas/Belum Bayar, `op_kecamatan`, `2.275` titik koordinat NOP |
| 3 | **DPMPTSP** | `#3` `dpmptsp_pemohon_imb_pbg` (IMB/PBG), `#4` `dpmptsp_pelaku_usaha_nib` (NIB) | `excel` | `internal` | Siap otomatis untuk analisis investasi, perizinan usaha, dan irisan UMKM |
| 4 | **Dinas PUPR** | `#5` `pupr_bantuan_rtlh`, `#6` `pupr_air_bersih_sanitasi`, `#28` `dinas_pupr_pbg_sip_aman` *(prod: 757)* | `excel` | `confidential` / `internal` | **Sangat Tinggi** (`#28`): Retribusi PBG Rp, status pipeline, fungsi bangunan, **100% koordinat langsung (`koordinat`)** untuk spatial analytics |
| 5 | **Dinas Sosial** | `#7` `dinsos_dtsen_nik`, `#8` `dinsos_bansos_pkh_bpnt`, `#9` `dinsos_pmks_binaan` | `excel` | `confidential` | Siap otomatis untuk analisis kesejahteraan sosial, inklusi/eksklusi bansos, irisan kemiskinan & ketenagakerjaan |
| 6 | **Dinas Kesehatan** | `#10` `dinkes_balita_stunting`, `#11` `dinkes_ibu_hamil_kek`, `#12` `dinkes_jkn_kis_pbi` | `excel` | `confidential` | Siap otomatis untuk pemetaan stunting, cakupan PBI JKN-KIS, dan prioritas intervensi kelurahan |
| 7 | **DP3A** | `#13` `dp3a_pekka_rentan` (`restricted`), `#14` `dp3a_kasus_kekerasan_perempuan_anak` (**`top_secret`**) | `excel` | `restricted` / **`top_secret`** | **`#14` DIBLOKIR TOTAL DARI AI EKSTERNAL** (`isTopSecret() === true`); `#13` hanya agregat kasar dengan small-cell suppression |
| 8 | **Disdalduk KB** | `#15` `disdalduk_krs_stunting`, `#16` `disdalduk_pus_akseptor_kb` | `excel` | `confidential` | Siap otomatis untuk korelasi KRS dengan Dinkes Stunting & data KK |
| 9 | **Disnaker** | `#17` `disnaker_kartu_kuning_ak1` *(prod: 2.616)*, `#18` `disnaker_korban_phk`, `#19` `disnaker_pelatihan_vokasi` | `excel` | `internal` / `confidential` | **Tinggi** (`#17`): sebaran pencaker per `kecamat_an`/`keluraha_n`, `pendidika_n`, `jurusan`, `umur`, `jenis_kelamin`, tren `tgl_daftar` (perlu safe cast & normalisasi placeholder `'-`/`null`) |
| 10 | **Dinas Koperasi & UMKM** | `#20` `umkm_binaan_aktif` *(prod: 26.582)*, `#21` `umkm_bantuan_modal_alat`, `#29` `pelatihan_umkm` *(prod: 848)*, `#32` `pinjaman_subsidi_bunga` *(prod: 157)* | `excel` | `internal` / `confidential` | **Sangat Tinggi**: volume terbesar, irisan kuat dengan Bapenda & Disperindag; catatan kualitas: normalisasi kapitalisasi (`#20`) & proteksi *column-shift* Excel (`#29`, `#32`) |
| 11 | **Disperindag** | `#22` `disperindag_pkl_pasar` *(prod: 950)*, `#23` `disperindag_ikm`, `#41` `pedagang_cfd` *(prod: 294)*, `#42` `pedagang_cnd` *(prod: 386)* | `excel` | `internal` | **Menengah–Tinggi**: distribusi 5 pasar tradisional (`keterangan`), irisan pedagang CFD/CND ke domisili warga via `opd_person_matches` |
| 12 | **Disdik** | `#24` `disdik_ats_putus_sekolah`, `#25` `disdik_beasiswa_seragam` | `excel` | `confidential` | Siap otomatis untuk analisis anak tidak sekolah (ATS) & ketepatan sasaran beasiswa |

### 5.3 Kapabilitas Master Kependudukan & Geospasial SIDAK

Selain dataset OPD, AI juga dapat mengakses sumber internal SIDAK (agregat-only):
- **Master Penduduk (`persons`, `kks`, `kk_anggotas`)**: Total warga, KK, komposisi per kecamatan/kelurahan/RW, profil demografi survei.
- **Bangunan & Survei (`buildings`, `form_answers`, `form_answer_locations`)**: Cakupan survei bangunan, koordinat persil (PostGIS `geography(Point, 4326)`), status verifikasi, anomali survei.
- **Master Wilayah (`kecamatan`, `kelurahan`)**: Pemetaan nomenklatur resmi 15 kecamatan Kota Pekanbaru beserta deteksi nomenklatur pra-pemekaran (`TAMPAN`, `RUMBAI PESISIR`).

---

## Arsitektur Sistem Target (System Architecture)

```mermaid
flowchart TB
    subgraph UI["Layer Presentasi — /executive-intelligence & Admin AI Config"]
        WALIKOTA["Wali Kota / Eksekutif\nAI Executive Assistant Drawer & Panel\n(Multi-turn Chat, Streaming, Rich Cards,\nLihat Data Modal, Lihat di Peta)"]
        ADMIN["SUPER-ADMIN\nAI Provider, Model Registry,\nRouting, Quota & Benchmark UI"]
    end

    subgraph ORCH["AI Executive Orchestration & Reasoning Layer"]
        MEM["Conversation Memory Manager\n(History + Rolling Summary + Ownership)"]
        ROUTER["Intelligent Model Router\n(Tier 0 Deterministic / Tier 1–3 LLM)"]
        LOOP["Tool Calling Orchestrator\n(Max Steps, Argument Validator,\nError & Retry Handler)"]
        REASON["Executive Reasoning & Evidence Formatter\n(11-Point Recommendation + Provenance)"]
    end

    subgraph SEC["Security, Privacy & Cost Control Gate"]
        RBAC["Role & Dataset Scope Guard\n(Top Secret Block + Regional Scope)"]
        PII["Zero-PII & Aggregate-Only Guard\n(Key/Regex Redaction + Small-Cell Suppression)"]
        QUOTA["Quota, Rate Limit & Free-Only Policy Guard\n(Pricing == $0 Enforcement)"]
    end

    subgraph GW["Multi-Provider AI Gateway (AIProviderInterface)"]
        OR["OpenRouterProvider\n(Tahap 1: openrouter/free & :free)"]
        GEM["GeminiProvider\n(Siap Plug-in)"]
        OAI["OpenAIProvider / CompatibleOpenAI\n(Siap Plug-in)"]
        LOC["LocalLLMProvider\n(Siap Plug-in)"]
    end

    subgraph TOOLS["Controlled Backend Tool Registry (NO RAW SQL)"]
        T_DISC["Dataset Discovery Tools\n(DatasetProfilerService + Schema)"]
        T_ANAL["Analytics & Cross-OPD Tools\n(AnalyticsQueryEngine + RuleCompiler)"]
        T_SPAT["Spatial Analytics Tools\n(DynamicMapAnalyticsService + PostGIS)"]
        T_KB["Government Knowledge Tools\n(Hybrid RAG: tsvector + pg_trgm)"]
    end

    subgraph DATA["SIDAK PostgreSQL + PostGIS (db_sidak)"]
        DB_POP["Master Kependudukan & Survei\n(persons, kks, buildings, form_answers)"]
        DB_OPD["Multi-OPD Data Hub\n(opds, opd_datasets, opd_dataset_records,\nopd_person_matches)"]
        DB_SEM["Semantic Layer Existing\n(analytics_indicators, relationships,\nmap_layers, drilldown_configs)"]
        DB_KB["Government Knowledge Base\n(ai_knowledge_documents, chunks)"]
        DB_AI["AI Governance Tables\n(ai_providers, ai_models, ai_routing,\nai_conversations, ai_usage_logs)"]
    end

    WALIKOTA --> MEM --> ROUTER --> LOOP
    ADMIN --> DB_AI
    LOOP --> RBAC --> TOOLS
    TOOLS --> PII --> LOOP
    LOOP --> QUOTA --> GW
    LOOP --> REASON --> WALIKOTA
    T_DISC --> DB_OPD
    T_ANAL --> DB_SEM & DB_OPD & DB_POP
    T_SPAT --> DB_SEM & DB_POP
    T_KB --> DB_KB
    GW --> OR & GEM & OAI & LOC
```

---

> **Lanjut ke Dokumen Berikutnya:** [2. AI Provider Architecture, Model Registry, OpenRouter Free & Intelligent Routing (`PROVIDER_AND_ROUTING.md`)](PROVIDER_AND_ROUTING.md)
