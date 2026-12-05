# PRD v5.0 — Live Quality, 2-Phase True Upstream Streaming, Curated Free Model Chain & Cross-OPD Numerical Integrity
## Asisten Analis Kebijakan & Data Wali Kota Pekanbaru (`/executive-intelligence`)
### Project Surveyor / SIDAK — Pemerintah Kota Pekanbaru

> **Versi Dokumen:** 5.0 (Hasil Alignment `/grill-me` — Live Speed, Reliability & Accuracy)  
> **Tanggal:** 27 November 2026  
> **Status:** Implementasi End-to-End  
> **Dokumen Sebelumnya:** [PRD v4.0 (`PRD_V4_AUDIT_HARDENING_AND_FEATURES.md`)](PRD_V4_AUDIT_HARDENING_AND_FEATURES.md)

---

## 1. Latar Belakang & Tujuan Strategis v5.0

Setelah **PRD v4.0** menutup seluruh insiden kebocoran markup (`<ernie:tool_call>`, Nemotron `<function=>`, DeepSeek DSML `\u200B`), menambah 4 controlled tools (`27 → 31 tools`), serta melengkapi fitur eksekutif (PDF/CSV, Pin, Feedback, Jejak Analisis), sesi perancangan mendalam (`/grill-me`) menetapkan **5 pilar peningkatan kualitas & kecepatan produksi live**:

| Pilar | Masalah Aktual v4.0 | Target Arsitektur v5.0 |
|---|---|---|
| **P1. Curated Free Model Chain + Circuit Breaker** | Seluruh Tier 1–3 masih mengarah ke meta-router acak `openrouter/free` dengan `fallback_ids: []` sehingga sering jatuh ke model lambat/bocor markup (ERNIE/Particle/Nemotron). | Tetap **100% Free-Only ($0)**, beralih ke **Curated Free Model Chain** via auto-sync katalog OpenRouter (`:free` + native tool-calling), smart ranking Bahasa Indonesia & tool compliance, **Runtime Circuit Breaker** (demote 15 menit saat `429`/timeout/markup-leak), tombol 1-klik di AI Settings, & `openrouter/free` sebagai benteng fallback terakhir. |
| **P2. 2-Phase Smart Streaming (`stream: true`) + Tag-Guard Buffer** | `CompatibleOpenAIProvider::streamChat()` masih mengirim `stream: false` dan memotong teks di PHP setelah menunggu 10–30 detik. | **Phase 1 (Tool Calling):** non-stream + live Tool Timeline Stepper. **Phase 2 (Sintesis Final, `tools: []`):** **True Upstream SSE Streaming (`stream: true`)** dengan **Sliding Tag-Guard Buffer** (`AiStreamTagGuardBuffer`) sehingga teks mengalir token-by-token (`TTFT ~1–2 dtk`) sementara `<think>`/`<ernie:tool_call>` tetap **0% bocor**. |
| **P3. Unified Tool Result Cache (2–5 Menit)** | Tool agregasi berat (misal `dinsos_data_kemiskinan` 369 ribu baris) selalu menjalankan full scan PostgreSQL berulang, sementara semua pertanyaan tetap ingin disintesis luwes oleh LLM. | **Semua pertanyaan tetap disintesis melalui LLM** (tanpa bypass Tier 0 statis), namun seluruh tool baca/agregasi di-cache 3 menit (`TTL 180 dtk`) terikat ke `exec_dashboard_cache_ver` (otomatis ter-invalidasi saat import/sync OPD baru) dengan indikator `cache_hit` transparan. |
| **P4. Live Dataset & Schema Atlas di System Prompt** | `analytics_indicators` memiliki `0` indikator aktif sehingga AI membuang 1–2 roundtrip hanya untuk menebak `dataset_code` dan nama kolom. | Inject **Live Dataset & Schema Atlas** ringkas (< 600 token, 100% Zero-PII, ter-cache) ke `ExecutiveSystemPromptBuilder` berisi daftar dataset OPD terisi, jumlah record, satuan unit (`Jiwa`/`KK`/`Bangunan`/`NOP`), dan nama kolom analitik aman + petunjuk JSONB unnest (`response_payload.data[]`). |
| **P5. Post-Synthesis Number Verifier + 1x Auto-Correction** | Model gratis kadang keliru mengutip/menjumlah angka atau mencampur satuan pada narasi sintesis meskipun bukti tool benar. | Setelah streaming sintesis selesai, `AiPostSynthesisNumberVerifier` mencocokkan angka signifikan & persentase terhadap bukti tool. Bila ada penyimpangan, sistem otomatis menjalankan **1x Corrective Re-synthesis** dan memperbarui kartu secara halus via SSE event `replace` + badge status verifikasi (`Terverifikasi Data Aktual` / `Terkoreksi Otomatis` / `Perlu Cek Tabel Bukti`). |

---

## 2. Arsitektur End-to-End v5.0

```mermaid
flowchart TD
    Q["Pertanyaan Wali Kota + Scope Wilayah"] --> R["IntelligentModelRouter\n+ AiModelCircuitBreaker\n(Curated Free Chain -> openrouter/free)"]
    R --> ATLAS["LiveDatasetAtlasBuilder\n(Cached Zero-PII Metadata + Unit Definitions)"]
    ATLAS --> P1["Phase 1: Evidence Gathering (stream: false, tools: 31)"]
    P1 --> TC["AiToolCacheService (TTL 180s)\nkey = exec_dashboard_cache_ver + args hash"]
    TC --> DB[("PostgreSQL SIDAK\n(Master Kependudukan + 10 OPD Datasets)")]
    DB --> P1
    P1 --> P2["Phase 2: Final Synthesis (stream: true, tools: [])\n+ AiStreamTagGuardBuffer (0% Tag Leak)"]
    P2 -- "SSE delta (real-time tokens)" --> UI["Executive AI Workspace UI"]
    P2 --> VER["AiPostSynthesisNumberVerifier\n(Compare Markdown Numbers vs Tool Evidence)"]
    VER -- "Match (0 anomalies)" --> BADGE1["Badge: Terverifikasi Data Aktual"]
    VER -- "Mismatch Detected" --> CORR["1x Corrective Re-synthesis (temperature: 0.0)"]
    CORR -- "SSE replace (smooth card update)" --> UI
    CORR --> BADGE2["Badge: Terkoreksi Otomatis / Peringatan Audit"]
    P2 -. "Telemetry: latency, 429/5xx, markup leak" .-> CB["AiModelCircuitBreaker (15m sliding penalty)"]
```

---

## 3. Spesifikasi Komponen Teknis

### 3.1 `AiModelCircuitBreaker` & `AiFreeModelCuratorService`
- **Circuit Breaker (`config('ai.circuit_breaker')`):**
  - Menyimpan metrik per `model_id` di Cache (`ai:cb:model:{hash}`, TTL `900` detik): `failures`, `rate_limits`, `markup_leaks`, `last_error_code`, `demoted_until`, `avg_latency_ms`.
  - Aturan demosi sementara (15 menit):
    - `rate_limits >= 1` (`HTTP 429`) → demote `900s` (15 menit).
    - `failures >= 2` (`5xx`/`timeout`/`connection_error`) → demote `900s`.
    - `markup_leaks >= 2` (model berulang kali membocorkan `<ernie:tool_call>` / DSML) → demote `900s`.
  - `sortCandidates(array $models)` menempatkan kandidat sehat sesuai prioritas kurasi di depan, kandidat *demoted* di belakang, dan selalu menjaga `openrouter/free` di posisi terakhir sebagai benteng fallback.
- **Curator (`AiFreeModelCuratorService`):**
  - Memfilter model aktif dengan `is_free = true`, `is_enabled = true`, `availability_status = 'available'`, serta `supports_tool_calling = true`.
  - Skor prioritas komposit (`0–100`):
    - Bonus keluarga model handal untuk Bahasa Indonesia & native tool calling (`google/gemini`, `meta-llama/llama-3.3`, `qwen/qwen3`, `qwen/qwen-2.5`, `mistralai/mistral`, `deepseek/deepseek-chat`).
    - Bonus `benchmark_score` (jika tersedia) & `context_length >= 32768`.
    - Penalti model yang diketahui sering membocorkan tag/reasoning berlebih (`ernie`, `particle`, `nemotron` preview) serta penalti aktif dari `AiModelCircuitBreaker`.
  - Memperbarui `AiRoutingProfile` aktif (`default_model_id`, `tier1_model_id`, `tier2_model_id`, `tier3_model_id`, `fallback_model_ids` dengan `openrouter/free` di ekor) tanpa melanggar `free_only_mode = true`.
  - Tersedia via Artisan command `php artisan sidak:ai-sync-free-models [--no-fetch]`, jadwal harian `05:30` di `routes/console.php`, serta tombol 1-klik di Tab 3 **AI Settings**.

### 3.2 `AiStreamTagGuardBuffer` & True Upstream SSE Streaming
- `CompatibleOpenAIProvider::streamChat()` membuka HTTP streaming request (`stream: true`, `->withOptions(['stream' => true])`), membaca baris `data: {...}` secara inkremental dari PSR-7 stream, memisahkan `delta.reasoning`/`delta.reasoning_content` dari `delta.content`, dan mengalirkan setiap `delta.content` melalui `AiStreamTagGuardBuffer`:
  - Teks normal langsung di-emit ke `$onDelta($safeChunk)`.
  - Setiap kandidat awalan markup (`<`, `[TOOL_CALLS`, ```` ``` ```` tool/json fence, `&lt;`, `&#60;`) ditahan di sliding buffer hingga selesai diidentifikasi; jika terbukti tag reasoning/tool-call, dibuang/diekstrak secara senyap tanpa pernah mencapai browser.
  - Jika response upstream bukan `text/event-stream` (mis. provider mengabaikan `stream: true` atau test `Http::fake()` mengembalikan JSON), otomatis fallback ke parser JSON dengan sanitasi penuh.
- Di `AiOrchestratorService`:
  - Fase 1 (`$step < $maxSteps`, `tools: $toolDefs`): non-stream dengan live Tool Stepper (`tool_start`, `tool_done`).
  - Fase 2 (`$step === $maxSteps` dengan `tools: []` dan `runCleanSynthesisRecovery()`): menggunakan **True Upstream Streaming** (`onDelta` aktif) sehingga token langsung mengalir ke browser.

### 3.3 `AiToolCacheService` (Unified Read-Only Tool Cache)
- Diintegrasikan di `AiToolRegistry::execute()` untuk seluruh tool read-only analitik/discovery/spasial/knowledge.
- Key deterministik: `ai:tool_cache:v{exec_dashboard_cache_ver}:sc{smallCellThreshold}:scope{opdScope}:{toolName}:{sha256(canonicalArgs)}`.
- TTL default `180` detik (`config('ai.orchestration.tool_cache_ttl_seconds', 180)`), otomatis ter-invalidasi saat `exec_dashboard_cache_ver` naik akibat import/sync/publish OPD.
- Tidak men-cache hasil `status: 'error'` atau `status: 'denied'`; menambahkan metadata `'cache_hit' => true` saat disajikan dari cache.

### 3.4 `LiveDatasetAtlasBuilder`
- Membangun blok teks ringkas (< 600 token, 100% Zero-PII, di-cache `300` detik terikat `exec_dashboard_cache_ver`) yang diinjeksikan oleh `ExecutiveSystemPromptBuilder::build()`:
  - Ringkasan definisi unit Master Kependudukan (`Jiwa`, `KK`, `Bangunan Survei`).
  - Maksimal 12 dataset OPD aktif terisi (non-`top_secret`) lengkap `dataset_code`, nama OPD, jumlah record aktif, kolom wilayah/dimensi/metrik non-PII (terfilter via `AiPrivacyGuard::isPiiFieldName()`), serta catatan array JSONB unnest (misal `response_payload.data[]`).

### 3.5 `AiPostSynthesisNumberVerifier` & 1x Auto-Correction Re-synthesis
- Membandingkan angka signifikan (`>= 10` atau persentase `%` atau nominal `Rp`) pada teks Markdown jawaban terhadap kumpulan angka terverifikasi dari seluruh hasil tool + `rich_blocks` (termasuk derivasi wajar seperti pembulatan, skala `ribu`/`juta`/`miliar`, rasio `a/b*100`, selisih komparasi, serta mengabaikan tahun `1990–2035`, nomor daftar `1.`, tanggal, dan angka regulasi).
- Jika ditemukan `mismatch_detected`:
  1. Emit SSE `status` (*"Memverifikasi & mengoreksi ketepatan angka terhadap bukti data SIDAK..."*).
  2. Jalankan **1x Corrective Re-synthesis** (`tools: []`, `temperature: 0.0`) berisi draf jawaban + daftar angka anomali + daftar angka bukti terverifikasi.
  3. Verifikasi ulang hasil koreksi, emit SSE `replace` (`['content' => ..., 'verification' => ...]`) agar UI memperbarui kartu jawaban secara mulus, dan simpan status audit di `provenance['number_verification']`.

---

## 4. Kriteria Penerimaan & Pengujian Otomatis

1. **Curated Free Chain & Circuit Breaker:** Model `:free` berkinerja tinggi diprioritaskan di atas `openrouter/free`; kegagalan `429`/markup-leak mendemosi model sementara 15 menit; Free-Only Policy tetap 100% memblokir model berbayar.
2. **True Upstream SSE Streaming + Tag-Guard Buffer:** Stream SSE aktual mengalir token-by-token pada `tools: []`, menyembunyikan `<think>`, `<ernie:tool_call>`, DSML `\u200B`, dan `[TOOL_CALLS]` bahkan ketika tag terpotong di batas chunk SSE (`<er` + `nie:tool_call>`).
3. **Unified Tool Cache:** Panggilan tool identik dalam window TTL menghasilkan `cache_hit: true` dengan `0` query ulang, dan otomatis ter-invalidasi saat `exec_dashboard_cache_ver` bertambah.
4. **Live Dataset Atlas:** System prompt memuat atlas dataset OPD non-`top_secret` dengan **0** kolom PII dan tetap memblokir dataset `top_secret`.
5. **Post-Synthesis Number Verifier + 1x Auto-Correction:** Angka cocok menghasilkan status `verified`; angka halusinasi (misal menyebut `888.888` padahal bukti tool `173.046`) memicu 1x corrective re-synthesis, memancarkan SSE `replace`, dan menghasilkan status `auto_corrected`.
