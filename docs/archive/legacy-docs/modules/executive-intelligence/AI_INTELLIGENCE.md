# BAGIAN 7 — AI DATA INTELLIGENCE & NATURAL LANGUAGE ANALYTICS (v2.2 Baseline)
## Arsitektur Dataset Profiling AI, Executive Insight Engine, Semantic NLQ & Protokol Privasi Zero-PII

> [!IMPORTANT]
> **Pembaruan Arsitektur (PRD v3.0 — 23 November 2026):**  
> Dokumen ini merupakan baseline v2.2 (rule/keyword-based Semantic Layer). Spesifikasi pengembangan lanjutan menjadi **Real AI Executive Decision Support System** (Multi-Provider Gateway + OpenRouter Free, Free-Only Policy, Intelligent Routing Tier 0–3, Controlled Tool Calling, Cross-OPD & Spatial Intelligence, Government Knowledge Base RAG, Conversational Memory, dan Model Benchmark) terdokumentasi lengkap pada paket [**`ai-decision-support/PRD.md`**](ai-decision-support/PRD.md).

> **Aturan Mutlak AI Intelligence:**
> 1. **Zero Halusinasi Angka:** AI tidak pernah mengarang angka. Setiap angka di dalam narasi insight berasal 100% dari hasil eksekusi aktual `AnalyticsQueryEngine` terhadap database PostgreSQL.
> 2. **Korelasi $\neq$ Kausalitas:** Setiap temuan lintas-dataset selalu dinyatakan sebagai *keterkaitan statistik / irisan data / korelasi kewilayahan*, bukan klaim sebab-akibat sepihak.
> 3. **Human-in-the-Loop Governance:** Rekomendasi indikator/grafik/layer yang dihasilkan oleh Dataset Intelligence AI berstatus `recommended` hingga `SUPER-ADMIN` meninjau, menyetujui (`approve`), mengubah, atau menolak (`reject`).
> 4. **Zero Raw PII:** Dilarang keras mengirim NIK, nama lengkap, nomor HP, atau alamat rumah ke layanan AI eksternal.

---

## 1. Arsitektur 3 Pilar AI Data Intelligence

```mermaid
flowchart TB
    subgraph P1["Pilar 1: Dataset Intelligence AI (Untuk SUPER-ADMIN di Analytics Studio)"]
        SCAN["Introspect Schema & JSONB Sample\n(Field Roles: Identifier, Metric, Category,\nDate, Region, Coordinate, Nested Array)"]
        QUAL["Detect Data Quality & Anomalies\n(Column Shift, Case Discrepancy,\nNull Rate, Legacy District Names)"]
        REC["Generate Draft Recommendations\n(KPI Cards, Charts, Map Layers, Map Filters)\nStatus: RECOMMENDED"]
        REV{"Review oleh SUPER-ADMIN"}
        SCAN --> QUAL --> REC --> REV
        REV -- "Approve / Customize" --> ACT["Active Indicator / Chart / Map Layer"]
        REV -- "Reject" --> REJ["Archived / Ignored"]
    end

    subgraph P2["Pilar 2: Executive Insight AI (Untuk Wali Kota di Executive Dashboard)"]
        EXEC_Q["Execute Validated Indicators via AnalyticsQueryEngine"]
        STAT["Statistical Analysis Engine\n(Pareto Top/Bottom Regions, Concentration Index,\nOutlier Detection, Cross-Dataset Overlap)"]
        NARR["Structured Provenance Narrative Generator\n(Attaches Source Dataset, Formula, Period,\nRegion, Confidence Score, Data Limitations)"]
        EXEC_Q --> STAT --> NARR
    end

    subgraph P3["Pilar 3: Natural Language Analytics (NLQ Semantic Translator)"]
        Q_IN["Pertanyaan Bahasa Alami Wali Kota\nContoh: 'Berapa jumlah objek pajak belum lunas di setiap kecamatan?'"]
        SEM["Semantic Intent & Entity Resolver\n(Maps Keywords -> Registered Dataset + Indicator/Field\n+ Aggregation + Filter Rules + Group By)"]
        SAFE_Q["Controlled AnalyticsQueryEngine Execution\n(100% Parameterized, No Raw SQL Generation)"]
        ANS["Structured Answer: Angka Agregat + Tabel/Grafik\n+ Penjelasan Lineage & Keterbatasan Data"]
        Q_IN --> SEM --> SAFE_Q --> ANS
    end
```

---

## 2. Pilar 1 — Dataset Intelligence AI (`analyzeDatasetAndRecommend()`)

Ketika `SUPER-ADMIN` memilih sebuah dataset di **Analytics Studio** dan menekan tombol **"Analisis AI & Rekomendasi Indikator"**:
1. **Klasifikasi Semantik Field Otomatis:**
   - Mengenali field **Identifier** (`nik`, `nop`, `no_pendaftaran`).
   - Mengenali field **Metrik Numerik** meskipun bertipe string di schema (dengan memeriksa apakah $>70\%$ sampel non-null cocok dengan pola angka `/^-?[0-9]+(\.[0-9]+)?$/`, contoh: `nilai_retribusi_rp`, `plafond`, `subsidi_bunga`, `total_tunggakan`, `tagihan_sekarang`, `umur`).
   - Mengenali field **Dimensi Kategori** (kardinalitas $2 \le K \le 50$, contoh: `status_sekarang`, `status_terakhir`, `pendidika_n`, `jenis_kelamin`, `lapangan_usaha`, `keterangan`).
   - Mengenali field **Dimensi Wilayah** (`kecamatan`, `kecamat_an`, `op_kecamatan`, `kelurahan`, `keluraha_n`, `op_kelurahan`).
   - Mengenali field **Geospasial** (`koordinat`, `titik_koordinat`, `geometry`).
   - Mengenali **Nested JSON Array** (`response_payload.data[]`).
2. **Deteksi Anomali & Kualitas Data:**
   - Mendeteksi *Case Discrepancy* (misal `"Perdagangan"` vs `"PERDAGANGAN"` pada `#20`) dan otomatis menyarankan `normalize_dimension = true`.
   - Mendeteksi *Column Shift / Mixed Types* (misal kolom `sektor_usaha` pada `#32` yang berisi angka `"15000000"`, atau kolom `kecamatan` pada `#29` yang berisi tanggal `"04 Juli 2025"`) dan otomatis menambahkan saran aturan filter pembersih (`not_numeric` / `not_contains '2025'`).
3. **Pembuatan Paket Rekomendasi (`status = 'recommended'`):**
   - Menghasilkan rekomendasi **KPI Cards**, **Visualisasi Grafik**, dan **Map Layer / Filter** yang dapat langsung di-approve dengan 1 klik oleh `SUPER-ADMIN` untuk masuk ke Dashboard Wali Kota.

---

## 3. Pilar 2 — Executive Insight AI (`generateExecutiveInsights()`)

Menghasilkan kartu *Executive Intelligence Briefing* untuk Wali Kota yang selalu memuat **7 Atribut Transparansi Wajib**:
1. **Dataset Sumber (`source_dataset`)**: Contoh `Bapenda — Identitas Wajib Pajak (NIK) disandingkan NOP PBB-P2`.
2. **Indikator Sumber (`source_indicator`)**: Contoh `Total Akumulasi Tunggakan PBB-P2`.
3. **Periode Data (`period_scope`)**: Contoh `Data Sinkronisasi s/d 22 Nov 2026`.
4. **Cakupan Wilayah (`region_scope`)**: Contoh `Seluruh Kecamatan Kota Pekanbaru (atau Kecamatan Terfilter)`.
5. **Dasar Perhitungan (`calculation_basis`)**: Contoh `SUM(response_payload.data[].total_tunggakan) dari 15.636 NOP (9.224 Wajib Pajak)`.
6. **Tingkat Keyakinan (`confidence_score`)**: Dihitung dari kelengkapan atribut & tingkat validasi skema (misal `96% — Tinggi`).
7. **Keterbatasan Data (`data_limitations`)**: Penjelasan jujur tentang batas cakupan data (misal: *"Mencakup NOP milik 9.224 NIK warga yang telah disinkronkan di SIDAK; belum termasuk NOP badan usaha/korporasi non-NIK"*).

---

## 4. Pilar 3 — Natural Language Analytics (`askNaturalLanguageQuery()`)

Sistem menyediakan antarmuka tanya-jawab eksekutif di mana Wali Kota atau `SUPER-ADMIN` dapat mengetik pertanyaan atau memilih *prompt template* strategis, seperti:
- *"Kelurahan atau kecamatan mana yang memiliki jumlah pencari kerja terbanyak?"*
- *"Berapa jumlah objek pajak belum lunas dan total tunggakan di setiap kecamatan?"*
- *"Bagaimana distribusi pelaku UMKM binaan berdasarkan lapangan usaha dan kecamatan?"*
- *"Berapa total nilai retribusi PBG SIP AMAN dan bagaimana status penyelesaiannya?"*
- *"Bagaimana perbandingan jumlah pedagang pasar tradisional di setiap pasar pemerintah?"*
- *"Wilayah mana yang memiliki konsentrasi indikator prioritas paling tinggi lintas OPD?"*

### Mekanisme Keamanan Semantic Translator:
1. Pertanyaan pengguna **TIDAK PERNAH** diubah menjadi raw SQL string oleh LLM.
2. `NaturalLanguageAnalyticsService` memetakan token pertanyaan ke **Semantic Catalog** (daftar `AnalyticsIndicator` aktif + daftar `OpdDataset` & `OpdDatasetField` yang diizinkan bagi role pengguna).
3. Hasil pemetaan berupa objek struktur tervalidasi `AnalyticsQueryRequest` (`indicator_id` / `dataset_id`, `aggregation_method`, `dimension_field`, `filter_rules`, `sort_by`, `limit`) yang kemudian dieksekusi oleh `AnalyticsQueryEngine`.
4. Hasilnya dikembalikan dalam bentuk:
   - **Ringkasan Jawaban Eksekutif** dengan angka faktual dari database.
   - **Tabel / Grafik Visualisasi Instan**.
   - **Box Data Lineage & Keterbatasan Data**.

---

## 5. Protokol Privasi AI (`AiPrivacyGuard`)

Untuk menjamin kepatuhan terhadap Bagian 1.3 dan 7.4 Master Prompt:
- Method `AiPrivacyGuard::sanitizeForExternalAi(array $payload)` memindai secara rekursif setiap key dan value:
  - Memblokir key sensitif: `nik`, `extracted_nik`, `primary_nik`, `wp_nik`, `no_kk`, `nama`, `full_name`, `wp_nama`, `nama_pemohon`, `nama_pedagang`, `nama_pemilikpengelola`, `alamat`, `full_address`, `no_hp`, `telphp`, `no_hp_wa`, `email`.
  - Memblokir pola regex 16 digit angka berurutan (`/\b\d{16}\b/`) dan nomor telepon (`/\b(?:\+62|62|08)\d{8,12}\b/`).
  - Menolak pengiriman dataset yang memiliki `sensitivity_level = 'top_secret'` (seperti **DP3A**).
