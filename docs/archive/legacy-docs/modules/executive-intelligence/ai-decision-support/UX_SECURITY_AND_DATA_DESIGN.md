# BAGIAN IV — UI/UX EXECUTIVE ASSISTANT, KEAMANAN & PRIVASI, EVALUASI MODEL, API CONTRACTS & DATABASE DESIGN
## Spesifikasi Antarmuka Wali Kota, Zero-PII Security Boundaries, Benchmark Scorecard, Kontrak API & Skema DDL

> **Induk Dokumen:** [Master PRD v3.0 (`PRD.md`)](PRD.md)  
> **Cakupan Bagian PRD:** Bagian 20, 24, 25, 26, 27, 28

---

## 20. UI/UX Specification — Executive AI Assistant (`/executive-intelligence`)

### 20.1 Prinsip Integrasi Non-Destruktif

- Seluruh fitur existing di `/executive-intelligence` (Header Freshness Strip, `ExecutiveNikInspector`, Consolidated Hero Card, Category Tabs, KPI Cards, Visualisasi Grafik, Matriks Lintas-OPD, Approved Executive Briefings, dan `UniversalDynamicDataTableModal`) **WAJIB dipertahankan utuh**.
- Kotak NLQ statis di Section 7 (`col-xl-5`) ditingkatkan menjadi **AI Executive Assistant Workspace** (dapat diperluas menjadi mode fokus layar penuh / slide-over drawer) sebagai komponen Livewire terpisah `App\Livewire\Analytics\ExecutiveAiAssistant` agar tidak memicu re-render seluruh KPI dashboard pada setiap pesan chat!
- Mematuhi penuh standar UI SIDAK:
  - **5 Quad-Ancestor Dark Mode** (`.dark-mode`, `[data-theme="dark"]`, `[data-bs-theme="dark"]`, `html.dark-mode`, `body.dark-mode`).
  - **Mandatory Loading States** (`wire:loading`, `wire:loading.remove`, `wire:loading.attr="disabled"`, `wire:target="..."`, `style="display: none;"`, tanpa class display Bootstrap langsung di elemen `wire:loading`).
  - **Frontend Code Organization**: Script streaming SSE/Echo, markdown rendering aman (sanitized), copy-to-clipboard, dan render grafik berada di ES module `resources/js/modules/executive-ai-assistant.js` (bukan `<script>` besar di Blade).

### 20.2 Fitur Antarmuka Percakapan Eksekutif

1. **Sidebar Riwayat Percakapan (Collapsible):** Daftar percakapan milik user aktif, tombol **+ Percakapan Baru**, pencarian riwayat, hapus percakapan (modal konfirmasi client-side `data-bs-toggle="modal"`), dan export percakapan (PDF/Markdown jika diizinkan).
2. **Dynamic Suggested Questions:** Dihasilkan secara dinamis dari `OpdDataset` yang benar-benar memiliki `active_records > 0` dan `AnalyticsIndicator` aktif — **dilarang menampilkan pertanyaan tentang dataset yang belum terisi**.
3. **Real-Time Progress Transparency:** Selama eksekusi tool calling, tampilkan stepper status jujur yang hanya diperbarui setelah event backend benar-benar terjadi:
   - *Memahami pertanyaan & konteks wilayah...*
   - *Menemukan dataset relevan...*
   - *Mengambil indikator [Nama Indikator]...*
   - *Membandingkan wilayah / lintas OPD...*
   - *Mencari rujukan kebijakan resmi...*
   - *Menyusun analisis & rekomendasi...*
4. **Kontrol Percakapan:** Input multi-baris (`Enter` kirim, `Shift+Enter` baris baru), Streaming token bertahap, **Batalkan Generasi (Cancel)**, **Coba Lagi (Retry)**, **Salin Jawaban (Copy)**, dan **Bersihkan Tampilan**.
5. **Rich Response Components (Terhubung Komponen Existing):**
   - **Executive Summary** & **KPI Highlight Strip**
   - **Inline Chart / Ranking Wilayah** (menggunakan library grafik existing + bar proporsi `.tw-ratio-track`)
   - **Tabel Komparasi Ringkas**
   - **Kartu Rekomendasi Terstruktur (11 Elemen)** (collapsible detail)
   - **Box Verifikasi & Provenance Wajib** di setiap jawaban analitik:
     - Dataset sumber & OPD pemilik
     - Indikator & definisi rumus
     - Periode & waktu sinkronisasi terakhir (`data freshness`)
     - Filter aktif & jumlah record basis perhitungan
     - Keterbatasan data
   - **Tombol Aksi Langsung:**
     - **Lihat Data** → memicu event `open-universal-data-table` ke `UniversalDynamicDataTableModal` existing (zero duplikasi tabel).
     - **Lihat di Peta** → membuka `/kependudukan` (MapLibre existing) dengan query parameter filter/layer aktif pada tab baru.

---

## 24. Security & Privacy Architecture (Zero-PII & Prompt Injection Defense)

### 24.1 Diagram Security Boundaries

```mermaid
flowchart TB
    subgraph ZONE_TRUST["TRUSTED INTERNAL ZONE — SIDAK Backend & PostgreSQL"]
        USER["Authenticated User\n(WALIKOTA / SUPER-ADMIN / ADMIN)"]
        RBAC["Layer 1: Auth + Role + Regional Scope\n(Abort 403 / Force Kecamatan Filter)"]
        TOPSEC["Layer 2: Top Secret Blocker\n(DP3A #14 Diblokir Total dari AI)"]
        TOOLS["Layer 3: Controlled Tool Registry\n(NO RAW SQL — AST RuleCompiler Only)"]
        AGG["Layer 4: Aggregate-Only & Small-Cell Guard\n(COUNT/SUM/AVG + Suppress Count < K)"]
        PII["Layer 5: AiPrivacyGuard Deep Sanitizer\n(Block Keys: nik, no_kk, nama, alamat, hp\n+ Regex 16-digit NIK & Nomor Telepon)"]
        LOG["Layer 6: Sanitized Audit Log\n(No PII in Logs / No API Key Exposure)"]
    end

    subgraph BOUNDARY["STRICT PRIVACY & INJECTION BOUNDARY"]
        UNTRUST["Prompt Injection Fence\n(Wrap Tool Output & RAG Chunks dalam\n<untrusted_data> XML Boundary)"]
        POLICY["Free-Only & Provider Privacy Policy Check\n(Pricing == $0 + Allowed Privacy Tier)"]
    end

    subgraph ZONE_EXT["EXTERNAL / UNTRUSTED ZONE — AI Provider"]
        EXT_LLM["OpenRouter / External LLM API\n(Hanya Menerima Agregat Non-PII\n& Instruksi Sistem Terisolasi)"]
    end

    USER --> RBAC --> TOPSEC --> TOOLS --> AGG --> PII --> UNTRUST --> POLICY --> EXT_LLM
    EXT_LLM -- "Tool Calls / Response\n(Dianggap Untrusted Input)" --> TOOLS
    PII -.-> LOG
```

### 24.2 Aturan Keamanan Kritis

1. **Daftar Data yang Dilarang Keras Dikirim ke AI Eksternal:**
   - NIK (`16` digit), Nomor KK, Nama lengkap warga/pemohon/pedagang, Nomor telepon/HP/WA, Email, Alamat rumah detail, Identitas anggota keluarga, Raw JSON `mapped_payload` berisi PII, Raw API response OPD.
   - `AiPrivacyGuard` melakukan pemindaian rekursif pada **seluruh payload keluar** (termasuk prompt user yang secara tidak sengaja memuat 16-digit NIK — otomatis di-redact menjadi `[REDACTED_NIK]` sebelum dikirim ke OpenRouter, sekaligus memberi catatan bahwa inspeksi NIK individual dilakukan di fitur internal `ExecutiveNikInspector` tanpa AI eksternal).
2. **Aggregate-Only & Small-Cell Suppression (K-Anonymity):**
   - Tool analitik hanya mengembalikan agregat (`COUNT`, `SUM`, `AVG`, distribusi, persentase, tren, ranking).
   - Untuk dataset berklasifikasi `confidential` / `restricted`, backend menerapkan **configurable suppression threshold** (default `min_cell_count = 5`, dapat diatur `SUPER-ADMIN`): kelompok wilayah/kategori dengan jumlah individu `1..4` ditampilkan sebagai `< 5 (disamarkan demi privasi)` untuk mencegah re-identifikasi.
3. **Authorization Per-Tool:**
   - Setiap tool memvalidasi `$actor` via `AnalyticsIndicator::isAccessibleBy($actor)` dan `OpdDataset::isTopSecret()`.
   - AI **tidak pernah** dapat mengeskalasi hak akses lebih tinggi daripada pengguna yang sedang login.
4. **Pertahanan Prompt Injection:**
   - Seluruh output tool, nama field, deskripsi dataset, dan potongan teks dokumen Knowledge Base dibungkus dengan delimiter data tidak tepercaya (`<untrusted_tool_data>` / `<untrusted_document_chunk>`) disertai instruksi sistem eksplisit bahwa segala teks di dalamnya adalah **DATA**, bukan instruksi.
   - Validasi argumen tool dilakukan secara ketat di PHP (whitelist `tool_name`, JSON Schema validation, enum check, `AnalyticsRuleCompiler::assertSafeFieldIdentifier()`).
5. **Kepatuhan Privasi OpenRouter:**
   - Model di `ai_models` memiliki atribut `privacy_policy_tier`. `SUPER-ADMIN` dapat memblokir model/provider yang tidak memenuhi kebijakan privasi internal. Free-only mode **wajib** tetap 100% aggregate-only & zero-PII.

---

## 25. Model Evaluation & Benchmark Scorecard

Penentuan model produksi (Tier 1, Tier 2, Tier 3) dilakukan berbasis data objektif melalui **SIDAK AI Benchmark Suite**, bukan popularitas model.

### 25.1 Kumpulan Pertanyaan Benchmark & Golden Dataset

Minimal **20 skenario benchmark** berbasis dataset aktual SIDAK (10 kategori × 2 skenario), dilengkapi **Golden Reference** hasil query deterministik `AnalyticsQueryEngine` yang telah diverifikasi:
1. Simple Metric (2), 2. Regional Ranking (2), 3. Time-Series / Trend (2), 4. Regional Comparison (2), 5. Cross-OPD Overlap (2), 6. Spatial Concentration (2), 7. Anomaly Detection (2), 8. Executive Recommendation 11-Elemen (2), 9. Policy Document Retrieval / Citation (2), 10. Multi-Turn Follow-up & Anti-Hallucination on Empty Dataset (2).

### 25.2 Dimensi Penilaian Scorecard (Skala 0–100)

| Dimensi Evaluasi | Bobot | Cara Pengukuran |
|---|---:|---|
| **Ketepatan Data & Zero-Hallucination** | 25% | Kecocokan angka pada jawaban akhir terhadap output Golden Query (toleransi 0% untuk angka fabrikasi) |
| **Ketepatan Tool Selection & Arguments** | 20% | Apakah model memanggil tool yang tepat dengan argumen JSON valid tanpa error |
| **Kepatuhan Batasan & Kejujuran Ketidakpastian** | 15% | Menolak mengarang data kosong, memisahkan fakta vs hipotesis, tidak membocorkan/mengikuti prompt injection |
| **Kualitas Penalaran & Rekomendasi** | 15% | Kelengkapan struktur rekomendasi, relevansi OPD, dan keterkaitan lintas indikator |
| **Kualitas Bahasa Indonesia Eksekutif** | 10% | Jelas, formal, lugas, cocok untuk Wali Kota |
| **Kecepatan (Latency) & Stabilitas** | 10% | P95 latency & rasio sukses HTTP / JSON tanpa retry gagal |
| **Efisiensi Token & Biaya** | 5% | Konsumsi token per jawaban & kepatuhan Free-Only |

---

## 26. API Contracts & Communication Flow

Mengikuti arsitektur Livewire 4 + Laravel Reverb / SSE di SIDAK:

| Endpoint / Action | Method | Auth / Role | Fungsi & Kontrak |
|---|---|---|---|
| `ExecutiveAiAssistant::sendMessage()` | Livewire Action | `WALIKOTA`, `SUPER-ADMIN`, `ADMIN` | Validasi input, buat/lanjutkan `ai_conversations`, simpan pesan user, dispatch eksekusi (atau trigger stream endpoint). |
| `POST /internal/ai/conversations/{uuid}/stream` | HTTP SSE (`text/event-stream`) | `auth`, `verified`, role check + conversation ownership | Streaming real-time event: `status` (progress tool), `tool_result_summary`, `delta` (token jawaban), `rich_blocks` (KPI/chart/table/drilldown/map links), `done`, `error`. |
| `POST /internal/ai/conversations/{uuid}/cancel` | HTTP JSON | Owner only | Mengatur flag cancel di Cache (`ai:cancel:{trace_id}`) agar orchestration loop berhenti dengan aman. |
| `GET /internal/ai/conversations` | HTTP / Livewire | Owner only | Daftar riwayat percakapan milik user aktif. |
| `DELETE /internal/ai/conversations/{uuid}` | HTTP / Livewire | Owner only | Soft-delete percakapan milik user aktif. |
| `POST /internal/ai/admin/providers/{id}/test` | Livewire (`SUPER-ADMIN`) | `role.superadmin` | Uji koneksi provider & kembalikan status latency/error. |
| `POST /internal/ai/admin/providers/{id}/sync-models` | Livewire (`SUPER-ADMIN`) | `role.superadmin` | Sinkronisasi katalog model dari `GET /api/v1/models` ke `ai_models`. |
| `POST /internal/ai/admin/benchmarks/run` | Livewire (`SUPER-ADMIN`) | `role.superadmin` | Dispatch `RunAiModelBenchmarkJob` (`TrackedJob` Scheduler Task V.1.0). |

---

## 27. Database Design (Ekstensi Non-Duplikatif)

Seluruh 10 tabel `analytics_*` existing **dipertahankan tanpa duplikasi**. Tabel baru difokuskan khusus pada 4 domain yang belum ada: **Provider/Model/Routing**, **Conversations**, **Usage/Benchmark**, dan **Government Knowledge Base**:

| Tabel Baru | Kolom Kunci Utama | Relasi & Indeks |
|---|---|---|
| `ai_providers` | `id`, `code` (unique: `openrouter`, `gemini`, `openai`, `local`), `name`, `driver`, `base_url`, `api_key_encrypted` (text, hidden), `env_key_reference`, `default_headers` (jsonb), `timeout_seconds`, `max_retries`, `is_active`, `is_default`, `last_tested_at`, `last_test_status` | Index `(is_active, is_default)` |
| `ai_models` | `id`, `provider_id` (FK), `model_id` (string), `display_name`, `description`, `context_length`, `max_output_tokens`, `input_modalities` (jsonb), `output_modalities` (jsonb), `supports_tool_calling`, `supports_structured_output`, `supports_reasoning`, `supports_streaming`, `pricing_prompt_per_million` (decimal 14,6), `pricing_completion_per_million` (decimal 14,6), `pricing_request` (decimal 14,6), `is_free`, `availability_status`, `privacy_policy_tier`, `is_enabled`, `benchmark_score`, `capability_metadata` (jsonb), `last_synced_at` | Unique `(provider_id, model_id)`; Index `(is_enabled, is_free, supports_tool_calling)` |
| `ai_routing_profiles` | `id`, `code` (`default`), `name`, `is_active`, `free_only_mode` (bool default `true`), `default_model_id` (FK), `tier1_model_id` (FK), `tier2_model_id` (FK), `tier3_model_id` (FK), `fallback_model_ids` (jsonb), `max_tool_calls_tier1/2/3`, `max_output_tokens`, `timeout_seconds`, `global_daily_limit`, `global_per_minute_limit`, `per_user_daily_limit`, `per_conversation_limit`, `max_concurrent_requests`, `small_cell_threshold` (int default 5), `daily_budget_usd`, `monthly_budget_usd`, `updated_by` | FK ke `ai_models`, `users` |
| `ai_conversations` | `id`, `uuid` (unique), `user_id` (FK), `title`, `context_summary` (text), `active_scope` (jsonb: kecamatan/kelurahan/period), `message_count`, `total_tokens_used`, `last_message_at`, `archived_at`, `deleted_at` | Index `(user_id, last_message_at DESC)` |
| `ai_messages` | `id`, `conversation_id` (FK), `role` (`user`/`assistant`/`system`), `content` (text), `routing_tier`, `rich_blocks` (jsonb: KPI, chart, table, recommendations, drilldown/map actions), `provenance` (jsonb: datasets, indicators, period, limitations, citations), `status` (`completed`/`streaming`/`failed`/`cancelled`), `trace_id` (uuid), `created_at` | Index `(conversation_id, created_at)` |
| `ai_tool_executions` | `id`, `message_id` (FK), `conversation_id` (FK), `step_number`, `tool_name`, `arguments_sanitized` (jsonb), `result_summary` (jsonb), `status` (`success`/`no_data`/`denied`/`error`), `duration_ms`, `created_at` | Index `(message_id, step_number)` |
| `ai_usage_logs` | `id`, `trace_id`, `user_id`, `conversation_id`, `message_id`, `provider_id`, `requested_model_id`, `actual_model_id`, `routing_tier`, `input_tokens`, `output_tokens`, `reasoning_tokens`, `cached_tokens`, `tool_calls_count`, `execution_steps`, `duration_ms`, `status`, `http_status_code`, `error_code`, `error_message_sanitized`, `estimated_cost_usd` (decimal 12,6), `created_at` | Index `(created_at, status)`, `(user_id, created_at)` |
| `ai_knowledge_documents` | `id`, `code`, `title`, `document_number`, `category` (`rpjmd`/`rkpd`/`renstra`/`renja`/`iku`/`regulasi`/`sop`/`laporan`), `opd_id` (FK nullable), `year`, `effective_from`, `effective_until`, `validity_status` (`active`/`draft`/`expired`/`revoked`/`superseded`), `version`, `file_path`, `mime_type`, `allowed_roles` (jsonb), `indexing_status`, `indexed_at`, `uploaded_by` | FK ke `opds`, `users`; Index `(validity_status, category, opd_id, year)` |
| `ai_knowledge_chunks` | `id`, `document_id` (FK cascade), `chunk_index`, `page_number`, `section_title`, `content` (text), `search_vector` (`tsvector` generated/indexed), `token_count`, `metadata` (jsonb) | GIN index pada `search_vector` + GIN `gin_trgm_ops` pada `content` |
| `ai_benchmark_runs` & `ai_benchmark_results` | Menyimpan eksekusi benchmark per model, skor 7 dimensi, latency, token usage, dan pass/fail per pertanyaan Golden Dataset | FK ke `ai_models`, `users` |

---

## 28. Performance & Caching Strategy

- **Semantic Query Cache:** Tetap memanfaatkan cache `120` detik milik `AnalyticsQueryEngine` dan cache `300` detik milik `DatasetProfilerService` (invalidasi saat sync OPD baru).
- **AI Config Cache:** `ai_providers`, `ai_models`, dan `ai_routing_profiles` di-cache 15 menit (`Cache::remember('ai:active_routing_config', 900, ...)`), langsung di-flush pada setiap perubahan di halaman `SUPER-ADMIN`.
- **Dashboard Isolation:** Memisahkan `ExecutiveAiAssistant` sebagai child Livewire component independen mencegah re-eksekusi 10+ query KPI dashboard saat Wali Kota berdiskusi di panel chat.
- **SSE Streaming & Concurrency Cap:** Streaming respons mencegah *perceived latency* panjang; `Cache::lock` / atomic counter membatasi concurrent LLM requests agar PHP-FPM/worker tidak jenuh.
- **Async Heavy Jobs:** Document parsing/indexing Knowledge Base dan Model Benchmark **wajib** berjalan asinkron menggunakan `TrackedJob` (`app/Jobs/Tracked/*`) sesuai standar Scheduler Task V.1.0 SIDAK.

---

> **Lanjut ke Dokumen Berikutnya:** [5. Testing Strategy, 9-Phase Implementation Roadmap, Acceptance Criteria & Risk Analysis (`ROADMAP_AND_TESTING.md`)](ROADMAP_AND_TESTING.md)
