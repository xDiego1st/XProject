# BAGIAN II — MULTI-PROVIDER AI ARCHITECTURE, OPENROUTER FREE & INTELLIGENT ROUTING
## Spesifikasi Provider Gateway, Model Registry, Free-Only Policy, Routing, SUPER-ADMIN Config & Cost Control

> **Induk Dokumen:** [Master PRD v3.0 (`PRD.md`)](PRD.md)  
> **Cakupan Bagian PRD:** Bagian 6, 7, 8, 9, 10, 21, 22, 23

---

## 6. AI Provider Architecture (Multi-Provider Gateway)

Seluruh komunikasi ke model AI eksternal maupun lokal **wajib melewati satu lapisan abstraksi (`AIProviderInterface`)** agar logika bisnis SIDAK tidak pernah terkunci pada satu vendor. Controller dan Livewire component **dilarang keras** memanggil HTTP API OpenRouter/OpenAI/Gemini secara langsung.

### 6.1 Pemisahan 3 Konsep Inti

| Konsep | Tanggung Jawab | Tabel / Konfigurasi |
|---|---|---|
| **1. Provider** | Layanan penyedia inference, kredensial terenkripsi, base URL, header spesifik, timeout, dan mekanisme sinkronisasi katalog | `ai_providers` |
| **2. Model** | Unit model AI spesifik beserta metadata kapabilitas (`supports_tools`, `supports_structured_output`, `supports_reasoning`, `supports_streaming`), `context_length`, dan harga (`pricing_prompt`, `pricing_completion`) | `ai_models` |
| **3. Routing** | Aturan penentuan model mana yang dipakai per tingkat kompleksitas pertanyaan (Tier 0–3), fallback chain, batas tool calls, batas token, dan kuota | `ai_routing_profiles` |

### 6.2 Diagram Provider Abstraction

```mermaid
flowchart LR
    ORCH["AIOrchestratorService"] --> GW["AiProviderGateway\n(Policy, Free-Only Guard,\nQuota Check, Usage Logger)"]
    GW --> FAC["AiProviderFactory"]
    FAC --> IFACE["«interface»\nAiProviderInterface"]

    IFACE -.-> OR["OpenRouterProvider\n(Tahap 1 — Aktif)\nOpenAI-compatible + Catalog Sync"]
    IFACE -.-> GEM["GeminiProvider\n(Google AI Studio / Vertex)"]
    IFACE -.-> OAI["OpenAIProvider\n(OpenAI Official API)"]
    IFACE -.-> COMP["CompatibleOpenAIProvider\n(Groq, Together, DeepSeek, Fireworks)"]
    IFACE -.-> LOC["LocalLLMProvider\n(Ollama / vLLM On-Premise)"]

    GW --> DTO_REQ["AiChatRequest DTO\n(messages, tools, max_tokens,\ntemperature, stream, response_format)"]
    GW --> DTO_RES["AiChatResponse DTO\n(content, tool_calls, actual_model,\nusage_tokens, finish_reason, latency_ms)"]
```

### 6.3 Kontrak `App\Services\Ai\Contracts\AiProviderInterface`

```php
interface AiProviderInterface
{
    public function driver(): string;

    /** Kirim permintaan chat completion (non-streaming) dengan dukungan tool calling. */
    public function chat(AiChatRequest $request): AiChatResponse;

    /** Kirim permintaan chat completion dengan streaming token/event callback. */
    public function streamChat(AiChatRequest $request, callable $onDelta): AiChatResponse;

    /** Uji konektivitas & validitas API key provider. */
    public function testConnection(): AiConnectionTestResult;

    /** Uji kemampuan tool calling aktual pada model tertentu. */
    public function testToolCalling(AiModel $model): AiCapabilityTestResult;

    /** Ambil daftar katalog model terbaru dari API provider (bila didukung). */
    public function fetchModelCatalog(): Collection;
}
```

### 6.4 Penyimpanan Kredensial Aman (Mengikuti Konvensi Project)

Mengikuti pola existing di `App\Models\Opd\OpdDatasetConnection` (`Crypt::encryptString()` / `Crypt::decryptString()` dengan `$hidden`) dan `App\Models\CloudStorage\CloudStorageConnection` (`'encrypted'` cast):
- API Key disimpan terenkripsi (`AES-256-CBC` via Laravel `APP_KEY`) pada kolom `ai_providers.api_key_encrypted`.
- API Key **tidak pernah** dikirim ke frontend, Livewire public property, response JSON, maupun log aplikasi. Di UI `SUPER-ADMIN`, hanya tampil versi tersamar (contoh: `sk-or-v1-••••••8f2a`).
- Mendukung fallback opsional dari environment variable (`env_key_reference`, misal `OPENROUTER_API_KEY`) bila `SUPER-ADMIN` memilih mode *Environment Secret*.

---

## 7. Model Registry (`ai_models`)

Model Registry menyimpan katalog model secara terstruktur di database (bukan hardcoded di source code). Setiap baris model mencatat:

- **Identitas:** `provider_id`, `model_id` (ID aktual dari provider, misal `openrouter/free` atau `<vendor>/<model>:free`), `display_name`, `description`.
- **Status & Ketersediaan:** `is_enabled` (oleh SUPER-ADMIN), `availability_status` (`available` | `degraded` | `unavailable` | `deprecated`), `last_synced_at`, `last_verified_at`.
- **Kapabilitas:** `context_length`, `max_output_tokens`, `input_modalities` (JSONB), `output_modalities` (JSONB), `supports_tool_calling` (bool), `supports_structured_output` (bool), `supports_reasoning` (bool), `supports_streaming` (bool).
- **Harga & Klasifikasi:** `pricing_prompt_per_million` (decimal), `pricing_completion_per_million` (decimal), `pricing_request` (decimal), `is_free` (bool — dihitung dari verifikasi metadata harga `== 0`, bukan sekadar nama), `privacy_policy_tier` (`acceptable_aggregate_only` | `zero_data_retention` | `unverified` | `blocked`).
- **Skor Evaluasi:** `benchmark_score` (decimal, dari modul Benchmark SIDAK), `avg_latency_ms`, `tool_success_rate_pct`.

---

## 8. Integrasi OpenRouter (Provider Tahap Pertama)

### 8.1 Endpoint & Konfigurasi Standar

- **Chat Completions:** `POST {base_url}/chat/completions` (default `base_url`: `https://openrouter.ai/api/v1`)
- **Model Catalog Sync:** `GET {base_url}/models`
- **Header Wajib OpenRouter:**
  - `Authorization: Bearer {decrypted_api_key}`
  - `HTTP-Referer: https://surveyor.pekanbaru.go.id` (dari `config('app.url')`)
  - `X-Title: SIDAK Executive Intelligence — Pemko Pekanbaru`
- **Parameter Konfigurasi:** Timeout (default `60s`), Max Output Tokens (default `2048`), Retry Policy (hanya untuk transient 502/503/network dengan exponential backoff maks 2x; **TIDAK retry** pada 429 quota exhausted atau 402 payment required).

### 8.2 Dua Mode Operasional OpenRouter Free

| Aspek | Mode A: Dynamic Free Router (`openrouter/free`) | Mode B: Pinned Free Model (`<vendor>/<model>:free`) |
|---|---|---|
| **Mekanisme** | OpenRouter otomatis memilih model gratis yang tersedia & mendukung parameter `tools` saat request dikirim. | `SUPER-ADMIN` memilih model gratis spesifik dari hasil sinkronisasi katalog `GET /api/v1/models`. |
| **Kelebihan** | Tahan terhadap perubahan katalog harian; otomatis memilih model yang aktif. | Kualitas, gaya Bahasa Indonesia, dan stabilitas tool calling lebih konsisten & dapat di-benchmark. |
| **Kekurangan** | Model aktual berbeda tiap request; sulit reproduksi evaluasi ketat. | Model bisa sementara *unavailable* atau terkena rate limit upstream. |
| **Kewajiban Sistem** | Wajib mencatat `actual_model` yang dikembalikan OpenRouter di field `response.model` ke `ai_usage_logs`. | Wajib validasi `availability_status` & `supports_tool_calling` sebelum dipakai; dukung fallback ke pinned free lain atau `openrouter/free`. |

### 8.3 Sinkronisasi Katalog Dinamis (`GET /api/v1/models`)

- `SUPER-ADMIN` menekan tombol **"Sinkronkan Katalog Model"** (atau via scheduled job harian) yang memanggil `OpenRouterProvider::fetchModelCatalog()`.
- Parser katalog membaca metadata aktual dari OpenRouter:
  - `id`, `name`, `description`, `context_length`
  - `pricing.prompt`, `pricing.completion`, `pricing.request`, `pricing.image`
  - `supported_parameters` (untuk mendeteksi `tools`, `tool_choice`, `structured_outputs`, `response_format`, `reasoning`)
  - `architecture.input_modalities`, `architecture.output_modalities`
- Katalog di-upsert ke `ai_models` dan di-cache 15 menit (otomatis di-invalidate saat `SUPER-ADMIN` mengubah konfigurasi model/routing).

---

## 9. Free-Only Policy (Proteksi Nol Biaya Tak Terduga)

Pada tahap pertama, `free_only_mode = true` aktif secara default pada profil routing utama dan ditegakkan di **3 lapis validasi (Defense in Depth)**:

1. **Lapis 1 — Verifikasi Harga Metadata (Bukan Nama Model):**
   Sebuah model dianggap `is_free = true` **HANYA JIKA**:
   - `pricing_prompt_per_million == 0` **AND** `pricing_completion_per_million == 0` **AND** `pricing_request == 0`, **ATAU**
   - `model_id === 'openrouter/free'` (yang secara eksplisit masuk allowlist router gratis terverifikasi).
   - Model yang hanya mengandung kata `"free"` pada display name tetapi memiliki harga `> 0` **DITOLAK**.
2. **Lapis 2 — Pre-Flight Gateway Guard (`AiProviderGateway::assertFreeOnlyCompliance()`):**
   Sebelum HTTP request dikirim ke provider:
   - Jika `free_only_mode === true` dan model terpilih memiliki `!$model->is_free`, gateway langsung melempar `AiPaidModelBlockedException` (HTTP request **tidak pernah dikirim**).
   - Jika model utama gagal/rate-limited, **fallback chain juga wajib melewati guard yang sama** — dilarang keras fallback otomatis ke model berbayar.
3. **Lapis 3 — Perubahan Eksplisit ke Paid Mode:**
   - Menonaktifkan `free_only_mode` hanya dapat dilakukan oleh `SUPER-ADMIN` melalui modal konfirmasi eksplisit (dengan pencatatan `AuditTrailService` lengkap beserta alasan dan batas anggaran harian/bulanan wajib diisi).

---

## 10. Intelligent Model Routing (Tier 0 — Tier 3)

Sistem memilih strategi eksekusi dan model secara proporsional terhadap kompleksitas pertanyaan, tanpa mengasumsikan secara buta bahwa satu model gratis selalu lebih baik dari yang lain (penentuan model per tier mengacu pada hasil **Model Benchmark SIDAK**).

### 10.1 Diagram Model Routing

```mermaid
flowchart TD
    Q["Pertanyaan Pengguna + Context Summary"] --> CLF["Query Complexity & Intent Classifier\n(Lightweight Rule + Keyword/Pattern + Optional Fast Model)"]

    CLF --> T0{"Tier 0:\nDeterministic Single Metric?"}
    T0 -- "Ya (misal: Total warga?)" --> EXEC0["Eksekusi Langsung Semantic Layer\n(AnalyticsQueryEngine)\n+ Format Narasi Ringkas / Tier 1 Explain"]

    T0 -- "Tidak" --> T1{"Tier 1:\nSimple Analysis\n(1 Dataset / 1 Ranking)?"}
    T1 -- "Ya" --> M1["Model Tier 1\n(Cepat & Hemat Token,\nMax 3 Tool Calls)"]

    T1 -- "Tidak" --> T2{"Tier 2:\nComparative / Trend /\nMulti-Dimension?"}
    T2 -- "Ya" --> M2["Model Tier 2\n(Tool Calling Andal,\nMax 6 Tool Calls)"]

    T2 -- "Tidak (Tier 3)" --> M3["Model Tier 3\n(Advanced Cross-OPD +\nPolicy RAG + Recommendation,\nMax 10 Tool Calls)"]

    M1 & M2 & M3 --> CAP{"Model Mendukung\nTool Calling & Free-Only?"}
    CAP -- "Tidak / Unavailable" --> FB["Fallback Chain\n(Hanya Model Memenuhi Policy)"]
    CAP -- "Ya" --> RUN["AiOrchestratorService\n(Tool Calling Loop)"]
    FB --> RUN
```

### 10.2 Matriks Kategori Pertanyaan & Batas Eksekusi

| Tier | Contoh Pertanyaan Wali Kota | Strategi Eksekusi | Default Max Tool Calls | Default Timeout |
|---|---|---|---:|---:|
| **Tier 0 — Deterministic Analytics** | *"Berapa total warga tersurvei?"*, *"Berapa jumlah NOP belum lunas?"* | Deteksi exact match ke indikator aktif → eksekusi deterministik `AnalyticsQueryEngine` → LLM opsional hanya untuk memperhalus narasi (0% hitung manual oleh LLM). | 1 | 15s |
| **Tier 1 — Simple Analysis** | *"Kecamatan mana dengan pencari kerja terbanyak?"*, *"Distribusi UMKM per lapangan usaha?"* | Model Tier 1 memanggil `discover_datasets` / `get_ranking` / `get_category_distribution`. | 3 | 30s |
| **Tier 2 — Comparative & Trend** | *"Bandingkan kondisi ketenagakerjaan dan UMKM antara Marpoyan Damai dan Tampan"*, *"Tren PBG 2025–2026"* | Model Tier 2 memanggil `compare_regions`, `compare_periods`, `analyze_trend`. | 6 | 45s |
| **Tier 3 — Advanced Executive & Policy** | *"Identifikasi wilayah prioritas lintas OPD, keterkaitan indikator, dan susun rekomendasi program beserta KPI keberhasilannya"* | Model Tier 3 (lolos benchmark reasoning & multi-tool) memanggil multi-dataset, `cross_opd_analysis`, `analyze_spatial_concentration`, dan `search_government_documents`. | 10 | 90s |

---

## 21. Modul Konfigurasi SUPER-ADMIN (Tanpa Deploy)

Lokasi menu admin mengikuti struktur existing di `config/sidebar.php` di bawah grup **Analytics & Intelligence** (khusus role `SUPER-ADMIN`, `min_role_level: 8`), dengan rute `/analytics/ai-settings` (atau tab terintegrasi di `/analytics/studio` yang terorganisasi rapi menggunakan `<x-custom.tabs.scrollable-nav>`):

### Pengelompokan 5 Tab Pengaturan (Anti-Overload UI)

1. **Tab 1 — AI Providers (`ai_providers`):**
   - Daftar kartu provider (OpenRouter, Google Gemini, OpenAI, Compatible OpenAI, Local LLM).
   - Modal Client-Side (`data-bs-toggle="modal"`) untuk Tambah/Edit Provider (API Key terenkripsi, Base URL, Timeout, Status Aktif).
   - Tombol **Test Connection** dengan `wire:loading` + `wire:target` yang jelas.
2. **Tab 2 — Model Catalog & Registry (`ai_models`):**
   - Tombol **"Sinkronkan Katalog"** (memanggil `GET /api/v1/models`).
   - Standar Tabel SIDAK (`<x-custom.table.card>`, `<x-custom.table.toolbar>`, `<x-custom.table.filter-panel>`, `<x-custom.table.pagination>`).
   - Filter: Provider, Gratis (`is_free`), Berbayar, Tool Calling, Structured Output, Reasoning, Min Context Length.
   - Aksi per model: Aktifkan/Nonaktifkan, Lihat Detail Metadata, **Test Tool Calling**.
3. **Tab 3 — Routing & Free-Only Policy (`ai_routing_profiles`):**
   - Toggle besar **Free-Only Mode** dengan indikator status proteksi biaya.
   - Dropdown **Select2 dengan Search** (`data-search="on"`, `minimumResultsForSearch: 0`) untuk memilih: Default Model, Model Tier 1, Tier 2, Tier 3, Fallback Model 1 & 2 (otomatis terfilter hanya model gratis & mendukung tool calling ketika Free-Only aktif).
   - Pengaturan batas: Max Tool Calls, Max Retries, Max Output Tokens, Request Timeout.
4. **Tab 4 — Quota, Usage & Cost Monitor (`ai_usage_logs`):**
   - Metric Cards: Request Hari Ini vs Limit, Token Terpakai, Rata-rata Latency, Tingkat Sukses Tool Call, Estimasi Biaya (`\$0,00` pada Free-Only).
   - Tabel riwayat request per user, requested model vs actual model, error code (429/502/timeout).
5. **Tab 5 — Model Benchmark & Evaluation:**
   - Jalankan pengujian benchmark SIDAK (via background `TrackedJob` Scheduler Task V.1.0 + `<x-custom.job-progress-overlay />`) dan lihat Scorecard komparasi antar model.

> **Cache Invalidation Instan:** Setiap penyimpanan di Tab 1–3 otomatis memanggil `Cache::forget('ai:active_routing_config')` sehingga perubahan provider/model langsung berlaku pada request berikutnya tanpa deploy atau restart.

---

## 22. Usage Tracking (`ai_usage_logs`)

Setiap panggilan ke `AiProviderGateway` (berhasil maupun gagal) wajib mencatat baris audit pada `ai_usage_logs`:
- `user_id`, `conversation_id`, `message_id`, `request_trace_id` (UUID)
- `provider_id`, `requested_model_id`, `actual_model_id` (sangat penting untuk `openrouter/free` agar model aktual terlacak)
- `routing_tier` (`tier_0`..`tier_3`)
- `input_tokens`, `output_tokens`, `reasoning_tokens`, `cached_tokens`, `total_tokens`
- `tool_calls_count`, `execution_steps`, `duration_ms`
- `status` (`success` | `rate_limited` | `quota_exceeded` | `provider_error` | `blocked_policy` | `timeout` | `cancelled`)
- `http_status_code`, `error_code`, `error_message_sanitized` (bebas PII)
- `estimated_cost_usd` (dihitung dari `pricing_prompt` & `pricing_completion` aktual model; tidak boleh di-hardcode `0` tanpa verifikasi pricing metadata)

---

## 23. Quota, Rate Limit & Cost Control

### 23.1 Konfigurasi Kuota Internal SIDAK (Configurable, Tidak Hardcoded)

Karena kebijakan kuota eksternal (misal OpenRouter Free: ~20 RPM / 50 RPD pada saat PRD disusun) dapat berubah sewaktu-waktu, SIDAK mengelola kuota internal yang dapat diatur `SUPER-ADMIN`:
- `global_daily_request_limit` (default konservatif: `45` saat OpenRouter Free aktif, dapat dinaikkan kapan saja)
- `global_per_minute_limit` (default: `15`)
- `per_user_daily_limit` (misal Wali Kota: `30`, Admin: `15`, SUPER-ADMIN: `50`)
- `per_conversation_message_limit` (default: `30`)
- `max_tool_calls_per_request` (default per tier: 3 / 6 / 10)
- `max_execution_duration_seconds` (default: `90`)
- `max_tokens_per_request` (default input context budget: `16.000`, output: `2.048`)
- `max_concurrent_requests_global` (default: `3`, menggunakan Laravel `Cache::lock` / Redis atomic counter)
- `daily_budget_usd_limit` & `monthly_budget_usd_limit` (aktif ketika Paid Mode dinyalakan, dengan warning threshold 80%).

### 23.2 Matriks Penanganan Error Provider

| Error / Kondisi | Perilaku Sistem | Pesan ke Wali Kota / Pengguna |
|---|---|---|
| **HTTP 429 (Rate Limit / Kuota Habis)** | **Hentikan retry agresif**; jangan fallback ke model berbayar; pertahankan teks pertanyaan di input; simpan status `rate_limited` di log; hitung `retry_after_seconds`. | *"Kuota sementara layanan AI sedang tercapai. Silakan coba kembali dalam X detik, atau gunakan filter/KPI dashboard di atas yang tetap berjalan real-time."* |
| **HTTP 402 (Payment Required / Kredit Habis)** | Tolak request, tandai model/provider butuh perhatian `SUPER-ADMIN`, kirim notifikasi internal ke `SUPER-ADMIN`. | *"Layanan AI memerlukan penyesuaian konfigurasi kuota oleh Administrator."* |
| **HTTP 500 / 502 / 503 / Timeout** | Maksimal 1x retry dengan backoff 2 detik → jika tetap gagal, coba 1x fallback model yang lolos Free-Only Policy → jika tetap gagal, kembalikan pesan ramah + opsi tombol **Coba Lagi**. | *"Layanan AI sedang sibuk merespons. Pertanyaan Anda tersimpan — klik Coba Lagi atau coba beberapa saat lagi."* |
| **Invalid Tool Call JSON** | Kirim pesan koreksi skema ke model (maks 1x repair turn); jika tetap gagal, eksekusi fallback aman tanpa mengarang angka. | *"AI memerlukan penyesuaian saat membaca struktur data. Berikut data ringkasan yang berhasil diverifikasi..."* |
| **Context Length Exceeded (HTTP 400)** | Otomatis kompres histori percakapan menjadi ringkasan lebih padat + potong hasil tool besar menjadi top-N agregat, lalu ulangi 1x. | Transparan ke user bila retry berhasil; atau sarankan membuka percakapan baru (*New Conversation*). |

---

> **Lanjut ke Dokumen Berikutnya:** [3. Tool Calling Architecture, Orchestration, Executive Reasoning & Knowledge Base (`TOOL_CALLING_AND_REASONING.md`)](TOOL_CALLING_AND_REASONING.md)
