# PROACTIVE GOVERNMENT INTELLIGENCE & EXECUTIVE BRIEFING
## Arsitektur Analisis Otomatis, Quick Question Responsive Grid & Policy Recommendation Tracking

> **Induk Dokumen:** [Master PRD v3.0 (`PRD.md`)](PRD.md)  
> **Komponen Utama:** `ProactiveIntelligenceService`, `RunProactiveIntelligenceCommand`, `RunProactiveIntelligenceJob`, `ExecutiveAiAssistant`

---

## 1. Arsitektur Alur Proactive Government Intelligence

```mermaid
flowchart LR
    SCHED["Laravel Scheduler\nsidak:ai-proactive-briefing\n(Harian 06:00 WIB / Manual)"] --> LOCK["Idempotency Lock\nCache::lock('ai:proactive_intelligence_lock')"]
    LOCK --> DISC["1. Dataset Discovery &\nGranularity Audit\n(persons vs kks vs form_answers vs OPD)"]
    DISC --> PROF["2. Data Quality &\nFreshness Profiling\n(Empty/Stale Datasets, Antrean Verifikasi)"]
    PROF --> STAT["3. Deterministic Analytics &\nAnomaly/Pareto Engine\n(0% LLM Hallucination)"]
    STAT --> DEDUP["4. Fingerprint Deduplication\n(analytics_ai_insights)\nPertahankan workflow_status Pimpinan"]
    DEDUP --> BRIEF["5. Executive Briefing Snapshot\n(ai_executive_briefings)\nOverview + Dynamic Questions + Readiness"]
    BRIEF --> UI["6. Executive AI Workspace\n(/executive-intelligence)\nBriefing + Kartu Temuan + Tindak Lanjut"]
```

---

## 2. Perbaikan Quick Question Button (Zero Overflow & Zero Clipping)

- **Akar Masalah Sebelumnya:** Tombol pertanyaan cepat memakai class `.btn` DashLite yang membawa `white-space: nowrap !important;` sehingga teks panjang melewati batas tombol dan terpotong pada berbagai resolusi.
- **Solusi Implementasi ([`executive-ai-workspace.css`](file:///Users/rasyidabdulhalim/Herd/SIDAK/resources/css/executive-ai-workspace.css)):**
  - Container `.ai-quick-question-grid` memakai `display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 280px), 1fr)); gap: 10px;`.
  - Item `.ai-quick-question-card` memakai `min-width: 0`, `height: auto`, `white-space: normal !important`, `overflow-wrap: anywhere`, `word-break: break-word`, dan ikon tetap `.ai-quick-question-icon` dengan `flex-shrink: 0`.
  - Mendukung penuh hover, focus-visible, active, disabled/loading state, dan 5 Quad-Ancestor Dark Mode.

---

## 3. Cara Menjalankan Ulang Analisis & Monitoring

- **Manual via UI:** Klik tombol **Perbarui Analisis** pada panel **Executive Briefing** di `/executive-intelligence`.
- **Manual via Artisan CLI:**
  ```bash
  php artisan sidak:ai-proactive-briefing --force
  ```
- **Otomatis via Scheduler (`routes/console.php`):** Dijadwalkan setiap hari pukul `06:00` WIB dengan `withoutOverlapping(30)` dan `onOneServer()`, serta mencatat log ke `scheduled_task_logs` untuk dipantau di **Scheduler Monitor**.

---

## 4. Pelacakan Tindak Lanjut Rekomendasi Kebijakan

Setiap temuan pada `analytics_ai_insights` mendukung alur status keputusan pimpinan tanpa mengeksekusi tindakan operasional otomatis:
`new` (*Baru*) → `reviewing` (*Sedang Ditinjau*) → `recommended` (*Direkomendasikan*) → `approved` (*Disetujui*) → `in_progress` (*Dalam Tindak Lanjut*) → `completed` (*Selesai*) / `rejected` (*Ditolak*).
Ketika siklus analisis proaktif berjalan ulang, deduplikasi berbasis `fingerprint` memperbarui angka aktual **tanpa menimpa `workflow_status`** yang sudah ditetapkan pimpinan.
