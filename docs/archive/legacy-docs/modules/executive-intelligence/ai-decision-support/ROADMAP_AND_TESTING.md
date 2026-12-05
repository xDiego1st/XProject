# BAGIAN V — TESTING STRATEGY, IMPLEMENTATION ROADMAP, ACCEPTANCE CRITERIA & RISK ANALYSIS
## Strategi Pengujian Otomatis (Suites A–F), Roadmap 9 Fase, Matriks 28 Kriteria Penerimaan & Analisis Risiko

> **Induk Dokumen:** [Master PRD v3.0 (`PRD.md`)](PRD.md)  
> **Cakupan Bagian PRD:** Bagian 29, 30, 31, 32

---

## 29. Mandatory Testing Strategy (PHPUnit)

Seluruh automated test **WAJIB** mematuhi aturan keamanan database SIDAK:
- Menggunakan `Illuminate\Foundation\Testing\DatabaseTransactions` dan akun dummy via `User::factory()->create()` dengan role terkait (`SUPER-ADMIN`, `WALIKOTA`, `ADMIN`, `ADMIN-KECAMATAN`, `USER`).
- **DILARANG KERAS** mengubah/mereset password akun pengguna/admin yang sudah ada di database.
- Menggunakan `Http::fake()` untuk menguji kontrak OpenRouter, rate limit (429), error (402/500/502/503/timeout), tool calling multi-step, dan streaming secara deterministik tanpa membakar kuota produksi.

### Matriks 6 Suite Pengujian Wajib (A — F)

| Suite | Cakupan Skenario Wajib | Target File Test |
|---|---|---|
| **A. Provider & Model Switching (Tanpa Deploy)** | (1) Konfigurasi OpenRouter Free aktif; (2) `SUPER-ADMIN` ganti model aktif di UI/service; (3) Refresh/clear in-memory state; (4) Konfigurasi bertahan di DB & cache ter-invalidate; (5) Kirim pertanyaan → request keluar menggunakan model baru tanpa ubah kode/deploy; (6) Switching driver ke `CompatibleOpenAIProvider`/`GeminiProvider` berjalan lewat `AIProviderInterface`. | `tests/Feature/Ai/AiProviderSwitchingTest.php` |
| **B. Free-Only Policy & Quota Handling** | (1) Model dengan harga `\$0` (`openrouter/free` & `:free` terverifikasi) diizinkan; (2) Model dengan harga `> 0` (termasuk yang namanya mengandung kata `"free"` namun pricing `> 0`) ditolak oleh `AiPaidModelBlockedException` **sebelum HTTP request dikirim**; (3) Fallback chain tidak pernah melompat ke model berbayar; (4) Simulasi HTTP 429 / kuota internal habis → ditangani ramah tanpa infinite retry & pertanyaan user tidak hilang. | `tests/Feature/Ai/AiFreeOnlyAndQuotaTest.php` |
| **C. Controlled Tool Calling & Zero Hallucination** | (1) Pertanyaan jumlah warga (Tier 0); (2) Distribusi wilayah & ranking; (3) Perbandingan 2 kecamatan; (4) Analisis lintas-OPD; (5) Analisis tren; (6) Analisis spasial; (7) Pertanyaan multi-tool; (8) Simulasi tool gagal / dataset kosong (`0` record) → mengembalikan `status: no_data/error` & sistem tidak mengarang angka; (9) Raw SQL / invalid field identifier ditolak `AnalyticsRuleCompiler`. | `tests/Feature/Ai/AiToolCallingOrchestrationTest.php` |
| **D. Multi-Turn Conversation & Memory** | (1) Pertanyaan pertama → auto-title; (2) Pertanyaan lanjutan merujuk wilayah baru (misal *"Bagaimana khusus Kecamatan Marpoyan Damai?"*); (3) Rujukan periode sebelumnya; (4) Perubahan konteks topik; (5) Riwayat percakapan tersimpan & dapat dibuka kembali; (6) Rolling `context_summary` terbentuk saat batas token terlampaui. | `tests/Feature/Ai/AiConversationMemoryTest.php` |
| **E. Security, Privacy & RBAC** | (1) Prompt injection di dalam nama field / isi dokumen Knowledge Base tidak dapat memicu tool terlarang; (2) Tool unauthorized (`ADMIN-KECAMATAN` mencoba mengakses kecamatan lain); (3) Dataset `top_secret` (DP3A `#14`) ditolak total; (4) NIK 16-digit, KK, HP, nama, dan raw JSON PII tidak pernah muncul di payload HTTP keluar (`Http::assertSent`); (5) Tidak ada PII di `ai_usage_logs` / `ai_tool_executions`; (6) Small-cell suppression (`< 5`) bekerja pada dataset confidential; (7) Cross-user conversation access (`ADMIN` mencoba baca percakapan `WALIKOTA`) ditolak `403`. | `tests/Feature/Ai/AiSecurityAndPrivacyTest.php` |
| **F. Model Compatibility & Resilience** | Pengujian parser respons terhadap variasi format antar-model: single tool call, multiple parallel tool calls, malformed tool JSON (repair turn), streaming SSE chunking, Bahasa Indonesia UTF-8, long context truncation, dan HTTP 400/500/502/503/timeout recovery. | `tests/Feature/Ai/AiModelCompatibilityTest.php` |

---

## 30. Roadmap Implementasi Realistis (9 Fase)

| Fase | Fokus Utama | Deliverables Teknis | Acceptance Criteria Fase |
|---|---|---|---|
| **Fase 1** | **Existing AI Audit & PRD Baseline** *(Selesai)* | Audit source code, DB, Semantic Layer, 12 OPD/25 Dataset, UI `/executive-intelligence`, penyusunan PRD v3.0 lengkap. | Seluruh 32 komponen PRD & 9 diagram Mermaid terdokumentasi tanpa duplikasi; gap teridentifikasi berbasis fakta aktual. |
| **Fase 2** | **Multi-Provider Gateway & OpenRouter Integration** | Migrasi `ai_providers`, `ai_models`, `ai_routing_profiles`, `ai_usage_logs`; `AiProviderInterface`, `AiProviderGateway`, `OpenRouterProvider` (`chat`, `streamChat`, `fetchModelCatalog`, `testConnection`, `testToolCalling`), adapter stub siap pakai (`GeminiProvider`, `OpenAIProvider`, `CompatibleOpenAIProvider`, `LocalLLMProvider`), enkripsi API key. | OpenRouter dapat terhubung via gateway; katalog `GET /api/v1/models` tersinkronisasi; `AiPrivacyGuard` aktif di pre-flight; Test Suite A dasar lulus. |
| **Fase 3** | **SUPER-ADMIN Model Management & Free-Only Policy** | UI manajemen AI di `/analytics/ai-settings` (5 tab, Select2 Search, Client-Side Modals, Dark/Light Mode), Free-Only 3-lapis, konfigurasi kuota internal, cache invalidation instan, Usage Dashboard. | `SUPER-ADMIN` dapat mengganti provider/model tanpa deploy; model berbayar 100% diblokir saat Free-Only aktif; Test Suite A & B lulus. |
| **Fase 4** | **Intelligent Model Routing & Tier Classifier** | `IntelligentModelRouter` (Tier 0–3), Tier 0 deterministic fast-path ke `AnalyticsQueryEngine`, capability validation (`supports_tool_calling`), fallback chain aman. | Pertanyaan sederhana berjalan cepat via Tier 0/1; pertanyaan kompleks terarah ke Tier 2/3; fallback mematuhi Free-Only. |
| **Fase 5** | **Controlled Tool Calling & Orchestration Engine** | `AiToolRegistry`, 17 Tools (7 Discovery + 10 Analytics/Cross-OPD) + 5 Spatial Tools, `AiOrchestratorService` loop (`max_steps`, parallel tools, repair turn, cancel flag), Small-Cell Suppression. | AI dapat menjawab pertanyaan multi-dataset, lintas-OPD, tren, anomali, dan spasial tanpa raw SQL; Test Suite C & E lulus. |
| **Fase 6** | **Executive Reasoning & Conversational Memory** | Migrasi `ai_conversations`, `ai_messages`, `ai_tool_executions`; `ConversationMemoryService` (rolling summary + ownership isolation); System Prompt Pemerintah Kota Pekanbaru & 11-Element Recommendation Formatter + Provenance Packager. | Multi-turn follow-up memahami konteks wilayah/periode; rekomendasi memuat bukti, alternatif, OPD terkait, KPI, dan keterbatasan; Test Suite D lulus. |
| **Fase 7** | **Government Knowledge Base (Hybrid RAG)** | Migrasi `ai_knowledge_documents` & `ai_knowledge_chunks` (`tsvector` + `pg_trgm`); UI upload & manajemen dokumen oleh `SUPER-ADMIN`; `IndexKnowledgeDocumentJob` (`TrackedJob`); 5 Knowledge Tools. | Dokumen RPJMD/RKPD/Renstra/IKU terindeks & dapat dicari AI dengan kutipan halaman/status berlaku; dokumen `revoked` tidak dipakai sebagai kebijakan aktif. |
| **Fase 8** | **Executive AI Assistant UI/UX (`/executive-intelligence`)** | Komponen independen `ExecutiveAiAssistant`, ES module `resources/js/modules/executive-ai-assistant.js`, SSE streaming, progress stepper jujur, dynamic suggested questions, rich response cards, integrasi 1-klik `UniversalDynamicDataTableModal` & MapLibre `/kependudukan`. | UI Executive Intelligence existing tidak rusak; streaming, cancel, retry, copy, history, Lihat Data, Lihat di Peta, dan Dark/Light Mode berjalan mulus. |
| **Fase 9** | **Model Benchmark, Evaluation & Optimization** | Migrasi `ai_benchmark_runs` & `ai_benchmark_results`; 20 skenario Golden Dataset; `RunAiModelBenchmarkJob` (`TrackedJob`); Scorecard UI; tuning prompt, latency & token efficiency. | `SUPER-ADMIN` dapat membandingkan scorecard antar model gratis/berbayar sebelum menetapkan model produksi; seluruh Test Suite A–F + regresi `ExecutiveIntelligenceAnalyticsTest` hijau. |

---

## 31. Master Acceptance Criteria (28 Kriteria Wajib)

| No | Kriteria Penerimaan | Fase Verifikasi |
|---:|---|---|
| 1 | AI Semantic Layer existing (`AnalyticsQueryEngine`, `AnalyticsRuleCompiler`, `analytics_*`) tetap menjadi fondasi tanpa redesign destruktif. | Fase 1–9 |
| 2 | Tidak ada perubahan arsitektur tanpa berbasis hasil audit aktual. | Fase 1 |
| 3 | Provider AI dapat diganti melalui konfigurasi `SUPER-ADMIN` (`AIProviderInterface`). | Fase 2–3 |
| 4 | Model AI dapat diganti tanpa deploy dan tanpa perubahan source code (cache invalidation instan). | Fase 3 |
| 5 | OpenRouter menjadi provider pertama yang aktif dan terverifikasi. | Fase 2 |
| 6 | OpenRouter Free (`openrouter/free` dan pinned `:free`) keduanya didukung dan dapat digunakan. | Fase 2–3 |
| 7 | Model catalog dapat diperbarui dinamis dari `GET /api/v1/models` melalui tombol refresh. | Fase 2–3 |
| 8 | Model yang mendukung tool calling, structured output, reasoning, dan streaming teridentifikasi dari metadata katalog. | Fase 2–3 |
| 9 | Free-only policy memblokir pemanggilan & fallback ke model berbayar sebelum HTTP request dikirim. | Fase 3 |
| 10 | Intelligent routing (Tier 0–3) tersedia dan dapat dikonfigurasi oleh `SUPER-ADMIN`. | Fase 4 |
| 11 | AI dapat menjalankan beberapa tool (sekuensial maupun paralel) dalam satu percakapan dengan batas iterasi aman. | Fase 5 |
| 12 | AI dapat menganalisis beberapa dataset OPD secara dinamis tanpa hardcode `dataset_id`. | Fase 5 |
| 13 | AI dapat membandingkan kondisi antar-kecamatan dan antar-kelurahan dengan periode/satuan sebanding. | Fase 5 |
| 14 | AI dapat melakukan analisis lintas-OPD (irisan agregat via `extracted_nik_hash` & konvergensi indikator wilayah). | Fase 5 |
| 15 | AI dapat melakukan spatial analysis berdasarkan data GIS yang diizinkan beserta disclaimer lokasi & link peta MapLibre. | Fase 5 & 8 |
| 16 | AI memberikan rekomendasi terstruktur (11 elemen) berdasarkan bukti data dan memisahkan fakta vs hipotesis. | Fase 6 |
| 17 | AI dapat mengakses Government Knowledge Base yang sah dengan kutipan dokumen & status keberlakuan. | Fase 7 |
| 18 | Setiap jawaban analitik menampilkan sumber data, indikator, periode, waktu sinkronisasi, filter aktif, dan jumlah record. | Fase 6 & 8 |
| 19 | Conversation history tersimpan di database, terisolasi per user, dan dapat dibuka kembali/dihapus. | Fase 6 & 8 |
| 20 | Follow-up questions memahami konteks wilayah, indikator, dan periode dari giliran sebelumnya. | Fase 6 |
| 21 | Data NIK, KK, nama lengkap, HP, alamat, dan raw PII **tidak pernah** dikirim ke model eksternal atau tertulis di log. | Fase 2 & 5 |
| 22 | AI **tidak memiliki** akses SQL bebas; seluruh query melewati `AnalyticsRuleCompiler` & `AnalyticsQueryEngine`. | Fase 5 |
| 23 | Authorization (role, `top_secret`, scope wilayah) ditegakkan pada setiap tool call. | Fase 5 |
| 24 | Usage, token, requested vs actual model, latency, dan kuota dapat dipantau di dashboard `SUPER-ADMIN`. | Fase 2–3 |
| 25 | Error provider (429, 402, 400, 500, 502, 503, timeout, invalid tool JSON) ditangani ramah tanpa menghilangkan pertanyaan user. | Fase 2–3 & 5 |
| 26 | Model benchmark berbasis Golden Dataset SIDAK dapat dijalankan dan menghasilkan scorecard. | Fase 9 |
| 27 | UI `/executive-intelligence` tetap utuh dan menyediakan pengalaman asisten eksekutif profesional (Light & Dark Mode). | Fase 8 |
| 28 | Seluruh perubahan memiliki automated test PHPUnit (`DatabaseTransactions`) yang lulus dan diformat dengan Laravel Pint. | Fase 2–9 |

---

## 32. Risk Analysis & Mitigation Matrix

| Risiko | Dampak | Probabilitas | Strategi Mitigasi |
|---|---|---|---|
| **Kebocoran PII (NIK/KK/Nama) ke API Eksternal** | Kritis (Pelanggaran UU PDP) | Rendah (dengan guard) | `AiPrivacyGuard` deep key + regex sanitizer di pre-flight gateway, aggregate-only tools, small-cell suppression (`< 5`), blokir total `top_secret` (DP3A `#14`), automated test Suite E wajib hijau. |
| **Free Model OpenRouter Rate Limited / Tidak Stabil Tool Calling** | Tinggi (UX terganggu) | Tinggi | Dukung pinned `:free` yang lolos benchmark + fallback chain antar model gratis; Tier 0 deterministic fast-path mengurangi beban LLM; kuota internal SIDAK + pesan ramah tanpa retry loop. |
| **Biaya Tak Terduga Saat Switching Model** | Tinggi | Rendah | Free-Only Policy 3-lapis berbasis metadata harga (`== 0`), blokir fallback berbayar, paid mode hanya via konfirmasi eksplisit `SUPER-ADMIN` + budget limit. |
| **Halusinasi Angka atau Kebijakan oleh LLM** | Kritis (Salah Keputusan Wali Kota) | Menengah | Zero raw calculation oleh LLM; setiap angka wajib dari tool output; `status: no_data` eksplisit saat dataset kosong; provenance box wajib; benchmark Golden Dataset. |
| **Kualitas Data Excel OPD Kotor (*Column Shift*, Kapitalisasi, Pra-Pemekaran)** | Menengah | Tinggi (terbukti di audit) | Reuse `AnalyticsRuleCompiler::wrapSafeNumericExpression()`, `normalize_dimension = true`, peringatan `DatasetProfilerService`, dan deteksi otomatis `TAMPAN`/`RUMBAI PESISIR`. |
| **Prompt Injection dari Dokumen Upload / Teks Dataset** | Tinggi | Menengah | XML delimiter `<untrusted_data>`, validasi argumen tool ketat di PHP, tidak ada tool mutasi DB (`SELECT`/read-only aggregate only), RBAC per-tool. |
| **Penurunan Performa Halaman `/executive-intelligence`** | Menengah | Rendah | Pisahkan `ExecutiveAiAssistant` sebagai child component independen; SSE streaming; cache query 120s & config 15m; background `TrackedJob` untuk indexing & benchmark. |
