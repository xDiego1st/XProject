# PRD v4.0 — Audit Menyeluruh, Hardening Reliabilitas & Ekspansi Fitur
## Asisten Analis Kebijakan & Data Wali Kota Pekanbaru (`/executive-intelligence`)
### Project Surveyor / SIDAK — Pemerintah Kota Pekanbaru

> **Versi Dokumen:** 4.0 (Forensic Audit, Multi-Vendor Tool-Call Hardening & Full Executive Workspace Upgrade)  
> **Tanggal:** 27 November 2026  
> **Status:** Siap Implementasi Penuh  
> **Halaman Target Utama:** `https://sidak.test/executive-intelligence` (`/executive-intelligence`)  
> **Pengguna Utama:** Wali Kota Pekanbaru (`WALIKOTA`), `SUPER-ADMIN`, dan Eksekutif Pemko Pekanbaru (`ADMIN`)  
> **Dokumen Induk:** [Master PRD v3.0 (`PRD.md`)](PRD.md)

---

## 1. Ringkasan Eksekutif & Latar Belakang Insiden

Berdasarkan laporan insiden aktual pada **Asisten Analis Kebijakan & Data Wali Kota Pekanbaru** (`/executive-intelligence`), terkadang jawaban yang muncul langsung ke pengguna berupa markup mentah pemanggilan tool internal model LLM, seperti:

```xml
<ernie:tool_call>
<invoke name="get_metric"><parameter name="indicator_code">kpi_pop_warga_tersurvei</parameter></invoke>
</ernie:tool_call>
```

Audit forensik menyeluruh telah dilakukan terhadap **seluruh lapisan kode** (`app/Services/Ai/*`, `app/Livewire/Analytics/ExecutiveAiAssistant.php`, `app/Http/Controllers/Internal/AiExecutiveStreamController.php`, `resources/views/livewire/analytics/executive-ai-assistant.blade.php`, `resources/js/modules/executive-ai-assistant.js`, `resources/css/executive-ai-workspace.css`) serta **rekam data aktual database `db_sidak`** (`ai_messages`, `ai_tool_executions`, `ai_usage_logs`, `analytics_indicators`, `opd_datasets`).

Audit menemukan **bukan hanya 1 bug markup**, melainkan **12 temuan struktural** (5 P0 Kritis, 4 P1 Fungsional/Data/Keamanan, dan 3 P2 UX/Arsitektur) yang secara langsung memengaruhi kualitas, keandalan, keamanan privasi, serta kelengkapan fitur bagi Wali Kota Pekanbaru.

---

## 2. Hasil Audit Forensik Menyeluruh (Bukti Aktual Kode & Database)

### 2.1 Temuan P0 — Kritis (Kebocoran Markup, Gagal Sintesis & Pesan Menggantung)

| ID | Temuan | Bukti Aktual (`db_sidak` & Source Code) | Akar Masalah (Root Cause) | Dampak ke Wali Kota |
|---|---|---|---|---|
| **P0-1** | **Kebocoran Markup Tool-Call Multi-Vendor (`<ernie:tool_call>`)** | `ai_messages#50` (`baidu/ernie-5.5-flash-preview:free`): `<ernie:tool_call>\n<invoke name="get_metric">...</ernie:tool_call>`. `CompatibleOpenAIProvider.php:394-543`, `AiOrchestratorService.php:270-277`, `AiMarkdownRenderer.php:34-41`, `executive-ai-assistant.js:134-139`. | Regex sanitasi & ekstraksi tool-call diduplikasi di 4 file terpisah dan tidak mendukung tag XML ber-namespace (`<ernie:tool_call>`, `<antml:function_calls>`, `<minimax:tool_call>`, `<[ns]:tool_call>`) maupun format `<invoke name="..."><parameter name="...">`. | Wali Kota melihat kode XML mentah dan nama indikator internal, tidak mendapatkan jawaban analisis. |
| **P0-2** | **Bug Parser `functionget_metric` (Qwen / Nemotron XML)** | `ai_messages#40` step 6 & `ai_messages#48` step 3 (`nvidia/nemotron-3.5-lightning:free`): tercatat `tool_name="functionget_metric"`, `status="denied"`, `args=[]`. `CompatibleOpenAIProvider.php:421-466`. | Pattern 2 (`<tool_call>(.*?)</tool_call>`) menangkap blok `<function=get_metric>\n<parameter=...>` lebih dulu lalu menghapus karakter non-alfanumerik pada baris pertama (`<function=get_metric>` → `functionget_metric`). | Tool call gagal total (`denied`), argumen hilang, dan turn berakhir tanpa data. |
| **P0-3** | **Bypass Zero-Width Space (`\u200B`) pada DeepSeek/Particle DSML** | `ai_messages#42` (`particle-ai/particle-1:free`): `<\u200b｜DSML｜ calls>` dan `<\u200b/｜DSML｜ parameter>`. | Model menyisipkan karakter tak terlihat Unicode (`U+200B` ZWSP) di dalam batas tag `<` dan `/`, sehingga seluruh regex `/<[｜|]DSML[｜|].../` gagal cocok. | Markup mentah DSML bocor utuh ke layar chat Wali Kota. |
| **P0-4** | **Gagal Sintesis di Langkah Terakhir (`$step === $maxSteps`) & Respons Kosong Reasoning Model** | `ai_messages#40`, `#48` (`nvidia/nemotron-3.5-lightning:free`) berakhir dengan pesan generik kosong padahal `kpis=0` & `charts=0`. `ai_messages#50` (`baidu/ernie`) memancarkan tool call di step ke-3 (`max_tool_calls_tier1 = 3`). `AiOrchestratorService.php:134-285`. | Pada `$step === $maxSteps`, orchestrator hanya mengosongkan `tools: []` tanpa instruksi tegas sintesis final. Jika model tetap memancarkan tool call teks di langkah terakhir, loop selesai dengan `$finalAnswer === ''`. Selain itu, reasoning model menghabiskan `max_tokens` pada `reasoning` tanpa teks final, dan tidak ada *forced synthesis recovery* maupun fallback deterministik berbasis bukti tool aktual. | Pengguna mendapat jawaban hampa (*"ringkasan telah disajikan pada grafik berikut"*) padahal tidak ada KPI/grafik sama sekali. |
| **P0-5** | **Pesan Stuck `status = 'streaming'` Permanen** | `ai_messages#52` tersimpan permanen `status='streaming'`, `content=''`, `dur=0ms`. `AiOrchestratorService.php:286`, `AiExecutiveStreamController.php:45-65`. | Blok `catch` hanya menangkap `AiProviderException`, bukan `\Throwable`. Kegagalan runtime / timeout / putus koneksi meninggalkan record `streaming` kosong selamanya dan dirender sebagai kartu kosong rusak di UI. | Muncul kartu "LAPORAN ANALISIS EKSEKUTIF" kosong rusak pada riwayat percakapan. |

### 2.2 Temuan P1 — Data Analytics, Keamanan Privasi, Kuota & Sinkronisasi Filter

| ID | Temuan | Bukti Aktual | Solusi Target v4.0 |
|---|---|---|---|
| **P1-1** | **Gap Query Dataset Dinamis & Exact-Match `get_indicator_catalog`** | `db_sidak` memiliki **10 dataset OPD terisi (`412.536` record)** termasuk `dinsos_data_kemiskinan` (`369.672`), `umkm_binaan_aktif` (`26.583`), `bapenda_wajib_pajak_nop` (`9.283`), namun `0` `analytics_indicators` aktif. Pada `ai_messages#46,#48,#50,#52`, AI mencari kategori `"pajak"`, `"kemiskinan"`, `"pendapatan"` dan mendapat hasil kosong karena `where('category', $category)` bersifat exact-match. | (1) Smart synonym/fuzzy matcher + auto-fallback di `get_indicator_catalog`; (2) Virtual built-in fallback untuk `kpi_pop_warga_tersurvei`, `kpi_pop_total_kk`, `kpi_pop_bangunan_survei`; (3) **4 Controlled Tools Baru**: `query_dataset_aggregate` (Zero-SQL AST via `AnalyticsRuleCompiler`), `get_population_demographics`, `get_survey_coverage_progress`, dan `get_regional_priority_matrix`. |
| **P1-2** | **Celah Deteksi Nama Field PII pada Dataset OPD Baru** | Inspeksi schema `dinsos_data_kemiskinan`: kolom `nomor_kartu_keluarga` & `tanggal_lahir` tidak tercantum di `config/ai.php:forbidden_keys`, sehingga ditandai `selectable_for_analytics: true`. | Perluas `forbidden_keys` & tambahkan detektor pola regex `AiPrivacyGuard::isPiiFieldName()` yang memblokir otomatis `nomor_kartu_keluarga`, `no_ktp`, `tgl_lahir`/`tanggal_lahir`, `nama_*`, `alamat_*`, `telepon`/`whatsapp`, dsb. di seluruh tool. |
| **P1-3** | **Kuota Harian Terkuras per Sub-Step LLM** | `ai_messages#46` gagal di tengah Step 2 karena `AiQuotaManager` menghitung setiap baris `ai_usage_logs` (1 pertanyaan 4 langkah = 5 kuota). | Hitung kuota harian (`global_daily_limit` & `per_user_daily_limit`) per **`COUNT(DISTINCT trace_id)`** (1 pertanyaan pengguna = 1 unit kuota) dan izinkan `trace_id` aktif menyelesaikan langkah sintesisnya agar tidak mati di tengah jalan. |
| **P1-4** | **Filter Wilayah Global Dashboard Stale di Alpine.js & Normalisasi Nama Kecamatan** | `executive-ai-assistant.blade.php:4-7` mengikat `filterKecamatan` sekali di `x-data`, sehingga perubahan filter kecamatan di `/executive-intelligence` tidak ikut terkirim saat SSE POST! Selain itu, `ai_messages#40` mengirim `kecamatan="Madan"` dan mendapat 0 hasil. | Baca `$wire.get('filterKecamatan')` & `$wire.get('filterKelurahan')` secara dinamis saat kirim SSE; tambahkan normalisasi nama wilayah (`Kec.` prefix strip + resolusi unik terhadap master `kecamatan`). |

### 2.3 Temuan P2 — UX, Transparansi, Ekspor & Kepatuhan Standar UI SIDAK

| ID | Temuan | Kondisi Existing | Peningkatan v4.0 |
|---|---|---|---|
| **P2-1** | **Jejak Analisis, Tabel Terstruktur & Follow-Up Belum Tampil** | `toolExecutions` sudah di-eager-load di `ExecutiveAiAssistant::render()` tetapi tidak pernah dirender; `rich_blocks['tables']` kosong & tidak dirender; belum ada chip pertanyaan lanjutan kontekstual. | (1) Panel collapsible **Jejak Analisis & Transparansi Data** per pesan; (2) Renderer **Structured Data Table** dual-theme + unduh CSV; (3) **Contextual Follow-Up Chips** 1-klik; (4) **Live Tool Timeline Stepper** selama streaming SSE. |
| **P2-2** | **Fitur Eksekutif Belum Lengkap (PDF Resmi, Pin, Feedback, Konfirmasi Hapus)** | Ekspor hanya `.md` mentah; tombol hapus percakapan langsung menghapus tanpa konfirmasi; tidak ada pin percakapan penting; tidak ada feedback kualitas jawaban; retry hanya Livewire sinkron tanpa streaming. | (1) **Export PDF Resmi Pemko Pekanbaru** (per pesan & seluruh percakapan via `barryvdh/laravel-dompdf` + ownership guard); (2) **Cetak / Print**; (3) **Pin Percakapan**; (4) **Feedback Kualitas (👍/👎 + catatan)**; (5) **Client-Side Delete Confirmation Modal** (`data-bs-toggle="modal"`); (6) **Mode Analisis Cepat** (prompt template chips); (7) **Streaming Retry**. |
| **P2-3** | **Kepatuhan Loading States, Anti-Invisible Badge & Dark Mode Chart Sync** | Beberapa tombol (`switchView`, `selectConversation`, `retryLastQuestion`) belum memiliki `wire:loading`/`wire:target`; grafik ApexCharts tidak re-render saat toggle Dark/Light Mode; streaming JS mengabaikan event `error`/`tool_start`/`tool_done`. | Seluruh tombol aksi mematuhi standar loading state SIDAK (tanpa `.d-flex` pada `wire:loading`); compound `.badge.ai-*` + 5 Quad-Ancestor Dark Mode; ApexCharts otomatis sinkron tema via `MutationObserver` & event tema. |

---

## 3. Arsitektur Solusi v4.0 (Mermaid Diagrams)

### 3.1 Single Source of Truth — Universal Tool-Call Markup Parser & Sanitizer

```mermaid
flowchart LR
    RAW["Raw LLM Output\n(ERNIE / DeepSeek DSML /\nNemotron / Qwen / Llama /\nMistral / Harmony / Think)"] --> ZW["1. Invisible Char Normalizer\nStrip ZWSP U+200B..U+200D,\nFEFF, U+2060, U+00AD"]
    ZW --> THINK["2. Reasoning Extractor\n<think>, <thought>,\n<ernie:thought>, <reasoning>\n-> reasoningContent"]
    THINK --> PARSE["3. Multi-Dialect Tool Extractor\n- <[ns]:tool_call> + <invoke>\n- <function_calls> + <invoke>\n- <tool_call><function=..><parameter=..>\n- DeepSeek DSML & tool_calls_begin\n- Hermes JSON / Mistral [TOOL_CALLS]\n- Llama <function=..>{json}"]
    PARSE --> CLEAN["4. Residual Markup & Internal\nTool Name Scrubber\n(Zero Tag Leak Guarantee)"]
    CLEAN --> PROV["CompatibleOpenAIProvider\n(Structured AiToolCall[])"]
    CLEAN --> ORCH["AiOrchestratorService\n(Clean Final Answer)"]
    CLEAN --> MD["AiMarkdownRenderer\n(Safe GFM HTML)"]
    CLEAN -. "Mirrored Regex" .-> JS["executive-ai-assistant.js\n(Safe Streaming Preview)"]
```

### 3.2 Resilient Orchestration Loop & Forced Synthesis Recovery

```mermaid
sequenceDiagram
    actor Mayor as Wali Kota / Eksekutif
    participant UI as ExecutiveAiAssistant + SSE
    participant Orch as AiOrchestratorService
    participant San as AiToolCallMarkupSanitizer
    participant Tools as AiToolRegistry (31 Tools)
    participant GW as AiProviderGateway

    Mayor->>UI: Pertanyaan Strategis + Active Scope
    UI->>Orch: POST /internal/ai/conversations/{uuid}/stream
    Orch->>UI: SSE init (trace_id)

    loop Step 1 .. max_steps (Safe Quota by trace_id)
        alt Step == max_steps (Final Synthesis Turn)
            Orch->>Orch: Inject Final Synthesis Directive + tools=[]
        end
        Orch->>GW: executeChat (non-stream during tool phase)
        GW->>San: Parse native + inline markup tool calls & strip <think>
        alt Response has Tool Calls AND Step < max_steps
            loop Each Tool Call
                Orch->>UI: SSE tool_start (human label)
                Orch->>Tools: execute() [Zero-SQL + RBAC + Zero-PII]
                Tools-->>Orch: Verified Aggregate Result + Lineage
                Orch->>UI: SSE tool_done (status, duration_ms, records)
                Orch->>Orch: Collect Evidence + Rich KPI/Chart/Table
            end
        else Final Text Received (Clean & Non-Empty)
            Orch->>Orch: Break Loop with Verified Final Answer
        end
    end

    alt Final Answer Empty / Leaked Markup on Last Step
        Orch->>UI: SSE status ("Menyusun ringkasan akhir terverifikasi...")
        Orch->>GW: 1 Clean Synthesis Recovery Call (tools=[], plain evidence context)
        alt Still Empty / Provider Error
            Orch->>Orch: Build Deterministic Evidence-Grounded Markdown Summary
        end
    end

    Orch->>San: Final Sanitize + Build Follow-Up Chips + Normalize Rich Blocks
    Orch->>UI: SSE delta (clean chunks) + SSE done
    Note over Orch: catch(\Throwable) ALWAYS marks message 'failed'<br/>NEVER leaves ghost 'streaming' rows!
```

---

## 4. Spesifikasi Fitur Lengkap v4.0

### F1. Universal Multi-Vendor Tool-Call Parser & Sanitizer (`AiToolCallMarkupSanitizer`)
- Menangani minimal **9 dialek tool-call LLM** termasuk Baidu ERNIE (`<ernie:tool_call><invoke name="..."><parameter name="...">`), Anthropic/XML (`<function_calls><invoke>`), Qwen/Nemotron (`<tool_call><function=...><parameter=...>`), DeepSeek/Particle DSML (termasuk variasi zero-width space `\u200B`), Hermes JSON `<tool_call>`, Mistral `[TOOL_CALLS]`, Llama `<function=...>{...}`, Harmony tokens, serta blok `<think>`/`<thought>`/`<reasoning>`.
- Dipakai secara tunggal oleh `CompatibleOpenAIProvider`, `AiOrchestratorService`, `AiMarkdownRenderer`, dan `AiModelBenchmarkService`, serta diselaraskan pada `executive-ai-assistant.js`.

### F2. Resilient Orchestration, Forced Synthesis Recovery & Zero-Ghost Guarantee
- Jika model memancarkan tool call teks di langkah terakhir atau menghabiskan token di `reasoning`, orchestrator menjalankan **1 panggilan pemulihan sintesis bersih** (`tools: []`, konteks bukti terverifikasi tanpa riwayat `tool_calls` mentah).
- Jika pemulihan tetap kosong/gagal, sistem menyusun **ringkasan Markdown deterministik 100% berbasis angka aktual hasil tool** (nol halusinasi).
- Seluruh `\Throwable` tertangkap aman: status `ai_messages` pasti berubah menjadi `failed` dengan pesan ramah & tombol Retry, ditambah pembersihan otomatis pesan `streaming` yatim berusia > 3 menit.

### F3. Ekspansi Controlled Tools (27 → 31 Tools — 100% Zero Raw SQL & Zero PII)
1. **`query_dataset_aggregate` (Baru):** Agregasi dinamis aman (`COUNT`, `COUNT_DISTINCT`, `SUM`, `AVG`, `group_by`, `kecamatan`/`kelurahan`, dan AST `filters`) pada seluruh `OpdDataset` aktif non-`top_secret` — otomatis mendukung JSONB unnest (seperti NOP PBB Bapenda `response_payload.data[]`), resolusi domisili warga (`person_kecamatan`/`person_kelurahan`), pemblokiran field PII, dan Small-Cell Suppression.
2. **`get_population_demographics` (Baru):** Analisis demografi agregat Master Kependudukan SIDAK (jenis kelamin, kelompok usia, pendidikan terakhir, status bekerja, jenis pekerjaan, agama, status warga Pekanbaru, sebaran kecamatan/kelurahan) lengkap pemisahan definisi Jiwa vs KK vs Bangunan Survei.
3. **`get_survey_coverage_progress` (Baru):** Monitoring cakupan survei lapangan & validitas koordinat GPS bangunan per kecamatan (persentase terverifikasi vs belum ada GPS).
4. **`get_regional_priority_matrix` (Baru):** Matriks konvergensi multi-OPD dinamis lintas seluruh dataset terisi + Master Kependudukan untuk mengidentifikasi kecamatan prioritas multi-masalah secara otomatis.
5. **Peningkatan Tools Existing:**
   - `get_indicator_catalog`: Synonym & fuzzy category resolver + fallback otomatis katalog dataset terisi.
   - `get_metric`: Virtual built-in population metrics fallback (`kpi_pop_warga_tersurvei`, `kpi_pop_total_kk`, `kpi_pop_bangunan_survei`) jika indikator belum ter-seed/aktif.
   - Normalisasi nama wilayah (`Kec. `, `Kel. `, resolusi unik master `kecamatan`).

### F4. Perbaikan Kuota Berbasis Giliran (`trace_id`) & Privasi PII Ketat
- Kuota harian dihitung per `COUNT(DISTINCT trace_id)` agar 1 pertanyaan multi-langkah = 1 kuota, dan pertanyaan yang sedang berjalan tidak diputus paksa di tengah langkah sintesis.
- Perluasan blokir PII (`nomor_kartu_keluarga`, `no_ktp`, `tanggal_lahir`, `tgl_lahir`, pola regex nama kolom PII) pada `AiPrivacyGuard` & seluruh tool.

### F5. Transparansi Analisis & Rich Visualization Workspace
- **Live Tool Timeline Stepper:** Menampilkan setiap tahap eksekusi tool secara real-time selama streaming (`tool_start`, `tool_done`, durasi ms, status).
- **Jejak Analisis Collapsible per Jawaban:** Menampilkan jumlah langkah, durasi, model aktual, daftar tool dengan label manusiawi, dan jumlah basis data terverifikasi.
- **Structured Interactive Tables (`rich_blocks.tables`):** Render tabel analitik terstruktur dengan angka rata kanan (`tabular-nums`) dan tombol **Unduh CSV**.
- **Contextual Follow-Up Chips (`rich_blocks.follow_ups`):** 2–3 saran pertanyaan lanjutan kontekstual 1-klik di bawah setiap jawaban AI.
- **Mode Analisis Cepat:** Chip template analisis eksekutif di atas composer (Ringkasan Wilayah, Komparasi Kecamatan, Lintas OPD, Rekomendasi Kebijakan 11 Elemen, Audit Kesiapan Data).

### F6. Ekspor Laporan Resmi, Pin Percakapan, Feedback & Keamanan UI
- **Export PDF Resmi Pemko Pekanbaru:** Endpoint `GET /internal/ai/messages/{id}/export-pdf` dan `GET /internal/ai/conversations/{uuid}/export-pdf` menggunakan `barryvdh/laravel-dompdf` (dengan validasi role & ownership strict anti-IDOR), ditambah tombol **Cetak** dan **Unduh Markdown (.md)**.
- **Pin Percakapan:** Menyematkan diskusi strategis penting di bagian atas sidebar (`ai_conversations.is_pinned`).
- **Feedback Kualitas Jawaban:** Rating `👍 Membantu` / `👎 Perlu Perbaikan` + catatan opsional (`ai_messages.user_feedback`, `user_feedback_note`) untuk audit kualitas model.
- **Client-Side Delete Confirmation Modal:** Menghapus percakapan menggunakan modal konfirmasi client-side (`data-bs-toggle="modal"`) sesuai standar SIDAK.
- **Dual-Theme & Loading States:** 100% kepatuhan 5 Quad-Ancestor Dark Mode, auto re-render ApexCharts saat ganti tema, compound badge contrast, sinkronisasi dinamis filter wilayah global, dan loading state spesifik (`wire:target`) pada seluruh tombol aksi Livewire.

### F7. Benchmark Scorecard Hardening
- `AiModelBenchmarkService` menambahkan deteksi kebocoran markup (`AiToolCallMarkupSanitizer::containsLeakedMarkup()`) untuk menurunkan skor compliance model yang membocorkan tag mentah.

---

## 5. Ekstensi Skema Database (Aditif & Non-Destruktif)

Migrasi `database/migrations/07_population_hub/2026_11_27_000004_add_v4_features_to_ai_tables.php`:
- Tabel `ai_conversations`:
  - `is_pinned` (`boolean`, default `false`) + index `(user_id, is_pinned, last_message_at)`
- Tabel `ai_messages`:
  - `user_feedback` (`string(20)`, nullable — `'helpful'` | `'unhelpful'`)
  - `user_feedback_note` (`string(500)`, nullable)
  - `reasoning_summary` (`text`, nullable)

---

## 6. Kriteria Penerimaan & Strategi Pengujian

1. **Zero Tool-Call Markup Leak (100%):** Seluruh variasi `<ernie:tool_call>`, `<antml:function_calls>`, `<tool_call><function=...>`, `<\u200b｜DSML｜>`, `[TOOL_CALLS]`, `<think>`, dan tag terpotong **tidak pernah** tampil di UI maupun tersimpan utuh sebagai teks jawaban akhir.
2. **Parser Accuracy:** Format ERNIE `<invoke><parameter>` dan Qwen/Nemotron `<function=><parameter=>` diekstrak menjadi `AiToolCall` yang valid dan dieksekusi sampai sintesis final berhasil (tidak pernah muncul `functionget_metric`).
3. **Final Synthesis & Zero Ghost Messages:** Tidak ada pesan kosong generik ketika tool menghasilkan data, dan tidak ada pesan tersangkut di `status = 'streaming'` saat terjadi pengecualian tak terduga.
4. **Dynamic OPD Dataset Analytics:** `query_dataset_aggregate` dan `get_population_demographics` berhasil mengagregasi dataset OPD & Master Kependudukan dengan pemblokiran penuh `top_secret`, PII (`nomor_kartu_keluarga`, `nik`, dll.), SQL injection, dan Small-Cell Suppression.
5. **Quota Fairness:** 1 pertanyaan multi-langkah dihitung sebagai 1 unit kuota harian (`trace_id`), tidak gagal di tengah turn.
6. **Executive Features & Security:** Pinning, feedback, export PDF (dengan proteksi IDOR 403 lintas pengguna), structured tables, follow-up chips, dan Vite production build lulus 100% tanpa error.
