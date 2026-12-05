# BAGIAN III — AI TOOL CALLING, ORCHESTRATION, EXECUTIVE REASONING & KNOWLEDGE BASE
## Spesifikasi 22+ Controlled Tools, Cross-OPD & Spatial Intelligence, Government RAG, Recommendation Framework & Conversational Memory

> **Induk Dokumen:** [Master PRD v3.0 (`PRD.md`)](PRD.md)  
> **Cakupan Bagian PRD:** Bagian 11, 12, 13, 14, 15, 16, 17, 18, 19

---

## 11. Tool Calling Architecture (Zero Free SQL)

AI **TIDAK PERNAH** diberi akses langsung ke PostgreSQL, tidak pernah diizinkan menulis raw SQL, dan tidak pernah membaca tabel database secara langsung. Seluruh interaksi data melalui **Controlled Tool Registry (`App\Services\Ai\Tools\AiToolRegistry`)** yang menerjemahkan argumen JSON tervalidasi menjadi eksekusi aman di atas Semantic Layer existing (`AnalyticsQueryEngine`, `AnalyticsRuleCompiler`, `DatasetProfilerService`, `DynamicMapAnalyticsService`).

### 11.1 Katalog Lengkap AI Tools (4 Kategori)

#### A. Dataset Discovery Tools (7 Tools)
| Tool Name | Deskripsi & Fungsi | Backend Service Existing / Baru |
|---|---|---|
| `discover_datasets` | Mencari dataset OPD & master kependudukan yang aktif, terisi (`record_count > 0`), dan diizinkan bagi role pengguna berdasarkan kata kunci/sektor OPD. Otomatis menyembunyikan dataset `top_secret`. | `OpdDataset` + `DatasetProfilerService` |
| `get_dataset_metadata` | Mengambil metadata lengkap dataset (OPD pemilik, deskripsi, channel, `last_synced_at`, total record, match rate ke penduduk, schema version). | `DatasetProfilerService::profileDataset()` |
| `get_dataset_fields` | Mengambil daftar field yang tersedia (termasuk nested JSON array `response_payload.data[]`), tipe data, dan peran semantik (`metric`, `category`, `region`, `date`, `geospatial`) — **field PII ditandai `restricted_pii` dan tidak dapat dipilih untuk raw dump**. | `DatasetProfilerService::discoverAvailableFields()` |
| `get_dataset_quality` | Mengambil skor kualitas data, persentase nilai kosong, duplikasi, `match_rate_pct`, peringatan *column shift* / variasi kapitalisasi, dan keterbatasan cakupan. | `DatasetProfilerService::profileDataset()` |
| `get_indicator_catalog` | Mengambil daftar `AnalyticsIndicator` aktif yang dapat diakses pengguna beserta kode, kategori, definisi, dan unit. | `AnalyticsIndicator::isAccessibleBy()` |
| `get_dimension_catalog` | Mengambil dimensi standar yang tersedia untuk pengelompokan (Kecamatan, Kelurahan, kategori sektoral, periode) beserta daftar nilai unik teratas (top-K agregat). | `DatasetProfilerService` + `kecamatan`/`kelurahan` |
| `get_relationship_catalog` | Mengambil kamus relasi tervalidasi antar-dataset dari `analytics_relationships` beserta tingkat kepastian (`deterministic_exact`, `regional_dimension`). | `AnalyticsRelationship` |

#### B. Analytics & Cross-OPD Tools (10 Tools)
| Tool Name | Deskripsi & Fungsi | Backend Service |
|---|---|---|
| `get_metric` | Mengeksekusi agregasi (`COUNT`, `COUNT_DISTINCT`, `SUM`, `AVG`, `MIN`, `MAX`, `RATIO`) dari `indicator_code` terdaftar **atau** query semantik dinamis tervalidasi (`dataset_code` + `metric_field` + `filter_rules` AST). | `AnalyticsQueryEngine` + `AnalyticsRuleCompiler` |
| `get_metric_details` | Mengambil rincian metrik lengkap beserta pencapaian target, threshold status, formula manusia, dan lineage. | `AnalyticsQueryEngine::executeIndicator()` |
| `compare_regions` | Membandingkan 1 atau beberapa indikator antar 2–15 kecamatan/kelurahan secara paralel dengan unit & periode sebanding. | `AiRegionalComparisonService` → `AnalyticsQueryEngine` |
| `compare_periods` | Membandingkan nilai indikator antara dua rentang waktu (misal 2025 vs 2026 atau kuartal/bulan) dengan perhitungan delta absolut & persentase pertumbuhan. | `AiTimeSeriesAnalyticsService` |
| `analyze_trend` | Menghitung deret waktu (bulanan/kuartalan/tahunan) berdasarkan field tanggal tervalidasi (`tgl_daftar`, `tgl_permohonan`, `tgl_akad`, `observed_at`) dengan deteksi arah tren. | `AiTimeSeriesAnalyticsService` |
| `get_category_distribution` | Menghitung distribusi frekuensi/nilai berdasarkan dimensi kategori dengan normalisasi `UPPER(TRIM(...))` dan persentase kontribusi. | `AnalyticsQueryEngine` |
| `get_ranking` | Menghasilkan peringkat Top-N atau Bottom-N (wilayah, kategori, pasar, sektor usaha) berdasarkan metrik tertentu. | `AnalyticsQueryEngine` |
| `analyze_anomalies` | Mendeteksi outlier statistik (Z-score / IQR / konsentrasi Pareto > 50% di ≤ 3 wilayah) pada distribusi indikator antarwilayah atau periode. | `AiAnomalyDetectionService` |
| `cross_opd_analysis` | Menganalisis irisan penduduk lintas-OPD berbasis `extracted_nik_hash` / `opd_person_matches` (agregat-only: jumlah irisan, persentase overlap, sebaran per kecamatan) dan identifikasi wilayah multi-indikator masalah. | `AiCrossOpdAnalyticsService` |
| `get_indicator_definition` | Mengambil definisi resmi, rumus, aturan filter, sumber OPD, dan keterbatasan dari sebuah indikator. | `AnalyticsIndicator` |

#### C. Spatial Analytics Tools (5 Tools)
| Tool Name | Deskripsi & Fungsi | Backend Service |
|---|---|---|
| `get_spatial_distribution` | Menghitung agregasi sebaran spasial per kecamatan/kelurahan beserta jumlah titik terpetakan (`dataset_direct_coordinate` vs `survey_building_point`) dan disclaimer lokasi. | `DynamicMapAnalyticsService` + PostGIS |
| `analyze_spatial_concentration` | Mengidentifikasi klaster/konsentrasi spasial tertinggi (hotspot kecamatan/kelurahan/RW) menggunakan agregasi PostGIS tanpa mengekspos koordinat rumah individu sensitif. | `AiSpatialAnalyticsService` + PostGIS |
| `compare_regional_indicators` | Membangun matriks perbandingan lintas-OPD dinamis untuk sekumpulan kecamatan (menggeneralisasi `buildRegionalComparisonMatrix` agar mendukung seluruh dataset aktif). | `AiRegionalComparisonService` |
| `get_region_summary` | Menghasilkan profil komprehensif 1 kecamatan/kelurahan dari seluruh dataset aktif yang diizinkan (kependudukan, perpajakan, UMKM, ketenagakerjaan, perizinan, sosial). | `AiRegionalComparisonService` |
| `get_map_layer_metadata` | Mengambil daftar `AnalyticsMapLayer` dan `AnalyticsMapFilter` aktif beserta URL deep-link `/kependudukan` untuk tombol **Lihat di Peta**. | `DynamicMapAnalyticsService::getActiveLayers()` |

#### D. Government Knowledge Tools (5 Tools)
| Tool Name | Deskripsi & Fungsi | Backend Service |
|---|---|---|
| `search_government_documents` | Pencarian Hybrid RAG terhadap dokumen resmi Pemko Pekanbaru (RPJMD, RKPD, Renstra, Renja, regulasi, SOP) dengan kutipan halaman/pasal dan status keberlakuan dokumen. | `GovernmentKnowledgeRetrievalService` |
| `get_policy_information` | Mengambil ringkasan kebijakan/regulasi berdasarkan topik, tahun berlaku, dan OPD pemilik. | `GovernmentKnowledgeRetrievalService` |
| `search_programs` | Mencari program dan kegiatan resmi OPD yang relevan dengan suatu permasalahan wilayah/sektor. | `GovernmentKnowledgeRetrievalService` |
| `get_opd_responsibilities` | Mengambil tugas pokok dan fungsi (Tupoksi) serta kewenangan resmi OPD Kota Pekanbaru dari dokumen terdaftar. | `GovernmentKnowledgeRetrievalService` |
| `get_performance_targets` | Mengambil target IKU / indikator kinerja resmi dari dokumen RPJMD/RKPD/Renstra untuk dibandingkan dengan realisasi data SIDAK. | `GovernmentKnowledgeRetrievalService` |

---

## 12. AI Orchestration Engine (`AiOrchestratorService`)

### 12.1 Diagram Tool Calling Lifecycle

```mermaid
sequenceDiagram
    actor User as Wali Kota / Eksekutif
    participant UI as Executive AI Panel (Livewire)
    participant Orch as AiOrchestratorService
    participant Router as IntelligentModelRouter
    participant GW as AiProviderGateway (OpenRouter)
    participant Guard as RBAC + Zero-PII Guard
    participant Tools as Controlled Tool Registry
    participant DB as PostgreSQL + PostGIS

    User->>UI: Kirim Pertanyaan Bahasa Alami
    UI->>Orch: handleUserPrompt(conversation, message, filters)
    Orch->>UI: Emit Progress: "Memahami pertanyaan..."
    Orch->>Router: resolveTierAndModel(message, context)
    Router-->>Orch: Tier + Active Model (Verified Free-Only)

    loop Step 1 .. max_steps (Misal maks 6-10 iterasi)
        Orch->>GW: chat(messages, tool_definitions)
        GW-->>Orch: Response (tool_calls[] atau final_answer)
        alt Model Meminta Tool Calls
            Orch->>UI: Emit Progress: "Mengambil data [tool_name]..."
            Orch->>Guard: Validasi Argumen + RBAC + Scope Wilayah
            Guard->>Tools: execute(tool_name, validated_args, actor)
            Tools->>DB: Parameterized Semantic Query (NO RAW SQL)
            DB-->>Tools: Aggregate Result + Lineage
            Tools->>Guard: sanitizePayloadForAi() + Small-Cell Suppression
            Guard-->>Orch: Safe Aggregate Tool Output + Provenance
            Orch->>Orch: Append Tool Result sebagai UNTRUSTED DATA
        else Model Mengembalikan Final Answer
            Orch->>Orch: Validasi Groundedness & Susun Rich Response Blocks
        end
    end

    Orch->>UI: Simpan ai_messages + Emit Final Structured Response
    UI-->>User: Tampilkan Executive Summary, KPI, Chart, Rekomendasi & Sumber
```

### 12.2 Proteksi Loop & Reliability

- **Batas Iterasi Ketat (`max_steps`):** Tier 1 (`3`), Tier 2 (`6`), Tier 3 (`10`). Jika batas tercapai sebelum jawaban final, orchestrator mengirim 1 panggilan sintesis akhir tanpa definisi tool (`tool_choice: none`) agar model merangkum bukti yang sudah terkumpul secara jujur.
- **Deduplikasi Tool Call:** Jika model memanggil tool yang persis sama dengan argumen identik dalam 1 giliran, kembalikan hasil cache internal giliran tersebut + peringatan agar tidak mengulang.
- **Parallel Tool Execution:** Jika model mengembalikan beberapa `tool_calls` independen dalam 1 respons (misal mengambil data Bapenda + Disnaker + Dinkop bersamaan), backend mengeksekusi seluruhnya dan mengembalikan seluruh `tool_call_id` dalam 1 batch.
- **Zero-Hallucination on Tool Failure:** Jika sebuah tool gagal atau mengembalikan `0` record / dataset kosong, hasil tool secara eksplisit menyertakan `status: "no_data"` atau `status: "error"` beserta pesan instruksi bahwa model **dilarang mengarang angka pengganti**.

---

## 13. Analytics Execution Pipeline

```mermaid
flowchart LR
    ARGS["Validated Tool Arguments\n(indicator_code / dataset_code,\naggregation, dimension, filters)"] --> AUTH["1. Actor RBAC &\nTop Secret Check"]
    AUTH --> SCOPE["2. Regional Scope Injection\n(Kecamatan/Kelurahan Actor\n& Dashboard Global Filter)"]
    SCOPE --> SCHEMA["3. AnalyticsSchemaGuardService\n(Cek Validitas Field & Versi Skema)"]
    SCHEMA --> COMP["4. AnalyticsRuleCompiler\n(AST Filter -> Parameterized SQL ?\n+ Safe Numeric Casting)"]
    COMP --> EXEC["5. AnalyticsQueryEngine\n(PostgreSQL + JSONB Unnest\n+ Cache 120s)"]
    EXEC --> SUPP["6. Privacy & Small-Cell Guard\n(Redaksi PII + Threshold K-Anonymity)"]
    SUPP --> PROV["7. Provenance Packager\n(Dataset, OPD, Period, Sync Time,\nBase Count, Limitations, Drilldown Contract)"]
```

---

## 14. Cross-OPD Intelligence

Cross-OPD Intelligence menghubungkan data lintas perangkat daerah melalui **dua mekanisme tervalidasi** (sesuai klasifikasi relasi di `DATASET_AUDIT.md`):

1. **Deterministic Individual Overlap (Aggregate-Only via `extracted_nik_hash` / `opd_person_matches`):**
   - Menghitung irisan jumlah warga unik antar 2 atau lebih dataset OPD (contoh aktual: `340` WP PBB yang juga UMKM Binaan; `168` UMKM Binaan yang pernah ikut Pelatihan; `27` Pencaker AK-1 yang juga pelaku UMKM).
   - Output ke AI **hanya berupa angka agregat dan distribusi wilayah**, tidak pernah daftar NIK/nama individu.
2. **Macro Regional Multi-Indicator Convergence (Level Kecamatan / Kelurahan):**
   - Menggabungkan skor terstandarisasi (percentile / rank) dari beberapa indikator lintas OPD per kecamatan untuk mendeteksi **Wilayah Prioritas Multi-Masalah** (misal kecamatan dengan kombinasi pencari kerja tinggi + tunggakan PBB tinggi + rendahnya cakupan pelatihan UMKM).
   - Setiap perbandingan wajib menyertakan catatan *korelasi ≠ kausalitas* serta menandai nomenklatur pra-pemekaran (`TAMPAN`, `RUMBAI PESISIR`) agar tidak terjadi salah banding.

```mermaid
flowchart TB
    Q["Pertanyaan Lintas-OPD\n(Contoh: Wilayah mana dengan konsentrasi\nmasalah ketenagakerjaan & ekonomi?)"] --> DISC["discover_datasets & get_relationship_catalog"]
    DISC --> REL{"Jenis Relasi\nTersedia?"}
    REL -- "Deterministic Hash\n(extracted_nik_hash)" --> OV["Hitung Irisan Agregat\n(COUNT DISTINCT nik_hash)\nvia opd_dataset_records"]
    REL -- "Regional Dimension\n(UPPER TRIM kecamatan)" --> MAT["Bangun Matriks Multi-Indikator\nper Kecamatan (Normalized)"]
    OV & MAT --> NORM["Normalisasi Nama Wilayah &\nTandai Pra-Pemekaran"]
    NORM --> ANOM["Hitung Ranking, Pareto & Outlier"]
    ANOM --> SYNTH["Sintesis Lintas-OPD\n(Fakta + Irisan + Keterbatasan Cakupan)"]
```

---

## 15. Spatial Intelligence

Spatial Intelligence memanfaatkan **PostGIS `3.6.1`** dan `DynamicMapAnalyticsService` existing dengan aturan tegas:
- **Pembedaan Konteks Lokasi:**
  - `dataset_direct_coordinate`: lokasi fisik objek/proyek OPD (contoh: `757` proyek PBG SIP AMAN PUPR, `2.275` objek pajak PBB Bapenda).
  - `survey_building_point`: lokasi rumah domisili warga yang `matched` ke survei (contoh: `3.879` rumah pelaku UMKM, `268` rumah Pencaker AK-1).
- AI **wajib menyatakan disclaimer lokasi** ketika membahas data `survey_building_point` (bahwa titik merepresentasikan domisili warga tersurvei yang tertaut NIK, bukan lokasi kantor/tempat usaha).
- AI **tidak menerima koordinat rumah individu mentah**; AI menerima ringkasan agregat per kecamatan/kelurahan/RW, indeks konsentrasi, dan URL deep-link MapLibre `/kependudukan?kecamatan=...&opd_layer=...&opd_filter=...` agar Wali Kota dapat membuka visualisasi peta interaktif dengan 1 klik.

---

## 16. Government Knowledge Base (Document Management & Hybrid RAG)

Hasil audit mengonfirmasi **belum ada** modul Government Knowledge Base dan PostgreSQL saat ini memasang `pg_trgm 1.6` + `postgis 3.6.1` (belum ada `pgvector`).

### 16.1 Sumber Dokumen Resmi yang Didukung

RPJMD, RKPD, Renstra OPD, Renja OPD, IKU & Target Kinerja, Dokumen Program/Kegiatan, Laporan Evaluasi, Perda/Perwako/Regulasi, SOP, dan dokumen kebijakan lain yang diizinkan.

### 16.2 Pipeline Ingestion & Hybrid Retrieval

```mermaid
flowchart LR
    subgraph ING["Document Ingestion Pipeline (SUPER-ADMIN / Admin OPD)"]
        UP["Upload PDF / DOCX / TXT\n+ Metadata (OPD, Kategori, Tahun,\nMasa Berlaku, Status Valid, Akses Role)"]
        PARSE["Async TrackedJob Parser\n(Ekstraksi Teks per Halaman/Bagian)"]
        CHUNK["Semantic Chunking\n(500-800 token, overlap 100,\nsimpan page_number & section_title)"]
        IDX["Indexing PostgreSQL\n(tsvector GIN + pg_trgm GIN\n+ Opsional Embedding Vector Fase 2)"]
        UP --> PARSE --> CHUNK --> IDX
    end

    subgraph RET["Hybrid Retrieval Pipeline (Saat Tool Dipanggil)"]
        RQ["Query Kebijakan + Filter\n(OPD, Tahun, Status = active)"]
        FTS["Full-Text Search (ts_rank_cd)\n+ Trigram Similarity (pg_trgm)"]
        VEC["Opsional Vector Rerank\n(Bila pgvector/Embedding Aktif)"]
        CITE["Citation Packager\n(Judul Dokumen, Nomor, Tahun,\nHalaman/Pasal, Status Berlaku)"]
        RQ --> FTS --> VEC --> CITE
    end

    IDX --> FTS
```

### 16.3 Aturan Tata Kelola Dokumen Kebijakan

- Dokumen berstatus `revoked` / `expired` / `superseded` diberi label penanda tegas dan dikecualikan secara default kecuali pengguna secara eksplisit bertanya tentang riwayat kebijakan.
- Setiap kutipan kebijakan wajib menyertakan `document_title`, `document_number`, `year`, `opd_owner`, dan `page_or_section`.
- AI **dilarang keras** mengarang nomor Perwako, pasal, pagu anggaran, atau target kinerja yang tidak muncul di chunk dokumen hasil retrieval.

---

## 17. Executive Reasoning Pipeline

Untuk pertanyaan Tier 2 dan Tier 3, system prompt dan orchestration pipeline menuntun AI melalui 5 tahap penalaran terstruktur:
1. **Problem Identification:** Identifikasi indikator bermasalah, kesenjangan terhadap target, ketimpangan distribusi antarwilayah, atau anomali tren.
2. **Multi-Source Evidence Collection:** Kumpulkan indikator pendukung yang tersedia (misal pertanyaan ketenagakerjaan → cek pencaker per kecamatan, tingkat pendidikan, jurusan, usia, irisan dengan UMKM, dan program pelatihan Disnaker di Knowledge Base).
3. **Comparative & Contextual Reasoning:** Bandingkan antar-kecamatan/kelurahan/periode dengan satuan dan definisi yang setara; periksa *data freshness* dan *match rate*.
4. **Epistemic Separation (Pemisahan Tingkat Kepastian):** Pisahkan secara eksplisit dalam respons:
   - **Fakta & Hasil Perhitungan** (100% dari output tool)
   - **Interpretasi & Keterkaitan** (deskriptif/korelasional)
   - **Hipotesis / Kemungkinan Faktor** (ditandai jelas sebagai hipotesis yang perlu verifikasi lapangan)
   - **Rekomendasi Kebijakan** (berbasis bukti data + dokumen resmi bila tersedia)
5. **Honest Limitation Disclosure:** Nyatakan secara lugas apabila data belum mencakup seluruh wilayah, memiliki *match rate* rendah, atau dokumen program/anggaran belum diunggah.

---

## 18. Evidence-Based Recommendation Framework (11 Elemen Wajib)

Setiap rekomendasi strategis yang dihasilkan untuk Wali Kota mengikuti struktur kanonik:

1. **Permasalahan Utama** (ringkas, tajam, terukur)
2. **Bukti Data Aktual** (angka agregat, dataset sumber, periode, jumlah record)
3. **Interpretasi Kondisi** (makna strategis bagi Kota Pekanbaru)
4. **Kemungkinan Faktor Terkait** (ditandai sebagai faktor korelasional/hipotesis)
5. **Alternatif Solusi / Opsi Kebijakan** (minimal 2 alternatif jika relevan, beserta pro/kontra)
6. **Rekomendasi Prioritas** (aksi konkret paling berdampak)
7. **OPD Terkait & Peran** (mengacu pada 12 OPD aktual Pemko Pekanbaru & Tupoksi resmi)
8. **Jangka Waktu Pelaksanaan** (Jangka Pendek 0–3 bulan / Menengah 3–12 bulan / Panjang >1 tahun)
9. **Indikator Keberhasilan (KPI)** (metrik terukur yang dapat dipantau kembali di SIDAK)
10. **Risiko Implementasi & Mitigasi**
11. **Data Tambahan / Verifikasi yang Dibutuhkan** (termasuk dataset OPD yang masih kosong atau dokumen kebijakan yang perlu dilengkapi)

---

## 19. Conversational Memory & Lifecycle

### 19.1 Diagram Conversation Lifecycle

```mermaid
stateDiagram-v2
    [*] --> Created: User mulai New Conversation / kirim pesan pertama
    Created --> Active: Pesan pertama diproses & Auto-Generate Title
    Active --> Active: Follow-up Question (Inject Rolling Summary + Last 6 Messages + Active Scope)
    Active --> Summarizing: Total token histori > 60% budget
    Summarizing --> Active: Update context_summary + kompres pesan lama
    Active --> Exported: Export PDF/Markdown (jika diizinkan)
    Active --> Archived: Retensi tercapai (default 90 hari) / User archive
    Active --> Deleted: User hapus percakapan (Soft Delete + Purge jadwal)
    Deleted --> [*]
```

### 19.2 Pengelolaan Context Window & Follow-Up

- **Sliding Window + Rolling Summary:** Sistem **tidak pernah** mengirim seluruh histori percakapan tanpa batas. Payload ke LLM hanya berisi:
  1. `System Prompt` (aturan pemerintahan Pekanbaru, anti-halusinasi, anti-prompt-injection)
  2. `Context Summary` (ringkasan terstruktur: topik aktif, wilayah yang sedang dibahas, periode, indikator yang telah diquery)
  3. `Active Dashboard Filters` (misal filter Kecamatan aktif di `/executive-intelligence`)
  4. Maksimal `6` pesan terakhir (user + ringkasan assistant, tanpa raw JSON tool dump yang usang)
- **Resolvasi Rujukan Follow-Up:** Contoh: Pesan 1 *"Bagaimana kondisi ketenagakerjaan di Pekanbaru?"* → Pesan 2 *"Bagaimana khusus Kecamatan Marpoyan Damai?"* → AI membaca `context_summary` bahwa topik aktif adalah `disnaker_kartu_kuning_ak1` lalu memanggil tool dengan filter `kecamatan = "MARPOYAN DAMAI"`.
- **Isolasi Ownership & Permission:** Setiap `ai_conversations` terikat pada `user_id` pemilik. Percakapan `WALIKOTA` **tidak dapat** dibaca oleh role lain (termasuk `ADMIN`), kecuali audit metadata anonim di `ai_usage_logs`. Setiap pertanyaan lanjutan tetap menjalankan ulang validasi RBAC pada setiap tool.

---

> **Lanjut ke Dokumen Berikutnya:** [4. UI/UX Specification, Security & Privacy, Model Evaluation, API Contracts & Database Design (`UX_SECURITY_AND_DATA_DESIGN.md`)](UX_SECURITY_AND_DATA_DESIGN.md)
