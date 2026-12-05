# Rencana Pengujian & Optimasi Performa (Performance Test Plan)

Dokumen ini menetapkan metodologi pengukuran *baseline*, strategi optimasi arsitektural agar enkripsi tidak mendegradasi performa sistem secara signifikan, serta rencana benchmark sebelum dan sesudah implementasi pada skala data aktual SIDAK (**72.331 survei**, **173.188 warga**, **52.805 KK**, **41.815+ record OPD**).

---

## 1. Prinsip Optimasi Performa

Enkripsi AES-256-GCM dan HMAC-SHA-256 tetap memiliki biaya CPU apabila dipanggil berulang kali secara tidak perlu. Rancangan ini mengeliminasi *overhead* tersebut melalui 5 pola utama:

1. **Zero-Decryption Read Path (99% Request Tanpa Dekripsi)**:
   - Halaman daftar warga (`TableWargaList`, `SummaryWargaList`, `DashboardDataModal`), peta GIS (`InternalMapDataProviderController`, `MapDataController`), tab analitik (`AnalyticsQueryEngine`, `UniversalTableQueryService`), dan Materialized Views (`mv_dashboard_data_warga_pku_facts_warga`) **membaca langsung kolom `*_masked` dan `*_hash` / `person_id`**.
   - **0 pemanggilan dekripsi** pada render halaman list maupun peta 5.000+ titik!
2. **O(1) B-Tree Blind Index & Integer `person_id` Joins**:
   - Seluruh pencocokan exact NIK, cross-table, dan cross-OPD memakai kolom `CHAR(64)` berindeks B-Tree parsial (`WHERE deleted_at IS NULL`) atau FK integer `person_id` — jauh lebih cepat dibandingkan query `ILIKE '%...%'` atau JSONB text scan (`answers::text ILIKE`) saat ini.
3. **In-Process Key Material Caching**:
   - `SensitiveDataService` men-decode key material 32-byte biner **sekali per worker lifecycle** (singleton di container Octane/PHP-FPM/Queue Worker) agar pemrosesan batch 173.188 baris tidak mengulang `base64_decode` / parsing JSON key-ring per baris.
4. **Explicit On-Demand Decryption Only**:
   - Dekripsi hanya dijalankan saat: (a) membuka form edit survei terotorisasi (1 survei = ~1–6 NIK), (b) pengguna berizin klik tombol "Lihat NIK Lengkap", atau (c) worker `HighSpeedChunkSyncJob` bersiap mengirim batch ke API eksternal OPD.
5. **Chunked Cursor & Bulk PostgreSQL Upsert**:
   - Mempertahankan eksekusi bulk PostgreSQL (`INSERT ... ON CONFLICT DO UPDATE`, `chunkById`) pada `SyncKKFromSurveyAnswer`, `DatasetIngestionService`, dan `ExportDaftarSurveyJob`.

---

## 2. Matriks Benchmark Baseline vs Target Pengukuran

> [!NOTE]
> Sesuai prinsip rekayasa performa, angka target persis akan ditetapkan setelah menjalankan script pengukuran **Baseline Phase 1** pada environment staging dengan dataset 72.331 survei / 173.188 warga. Tabel berikut mendefinisikan skenario benchmark, metrik yang diukur, dan ambang batas regresi yang dapat diterima.

| Skenario Benchmark | Skala Uji | Metrik yang Diukur | Cara Pengukuran | Kriteria Penerimaan (Pasca-Enkripsi) |
|---|---|---|---|---|
| **B1. Micro-benchmark Crypto** | 10.000 operasi | Waktu `encrypt`, `decrypt`, `blindIndex`, `mask` (ms & ops/sec) | PHPUnit/Artisan benchmark (`hrtime(true)`) | Throughput AES-256-GCM & HMAC-SHA-256 >= 50.000 ops/detik per core (< 0.02 ms/op) |
| **B2. Blind Index Lookup** | 173.188 rows `kk_anggotas` & `persons` | Query latency `WHERE nik_hash = ?` (ms) & Query Plan | `EXPLAIN (ANALYZE, BUFFERS)` PostgreSQL | Menggunakan `Index Scan` (bukan `Seq Scan`), latency < 2 ms |
| **B3. `survey:sync-kk`** | 72.331 `form_answers` / 173.188 `kk_anggotas` | Total durasi (dtk) & Peak RAM (MB) | Timer eksekusi `--chunk=500` sebelum vs sesudah | Overhead CPU <= 15–20% dari baseline; Peak RAM tetap konstan (<= 256 MB) |
| **B4. `population:backfill`** | 72.331 `form_answers` | Total durasi (dtk) & rows/sec | Timer eksekusi `--chunk=500` | Overhead <= 15% dari baseline |
| **B5. Map View Coordinates** | 5.000 marker (`/internal/map-data/coordinates`) | HTTP response time (ms), SQL time (ms), Payload size (KB) | Laravel Debugbar / HTTP benchmark | **Lebih cepat & payload lebih kecil** dari baseline karena hilangnya `nik_list` & dekripsi 0 baris |
| **B6. Map Search & OPD Match** | Pencarian 16-digit NIK & modal `MapOpdDatasetViewerService` | Response latency (ms) & `EXPLAIN ANALYZE` | HTTP & SQL profiling | Pencarian 16-digit via `nik_hash` **lebih cepat** daripada baseline `ILIKE '%...%'` |
| **B7. Export Excel Streaming** | 72.331 baris (`ExportDaftarSurveyJob`) | Durasi selesai (dtk) & Peak RAM | Queue worker job metrics | Mode default (masked) **sama atau lebih cepat**; mode unmasked (authorized) overhead terukur & tetap O(1) RAM |
| **B8. OPD Batch Ingestion** | 10.000 baris Excel/API (`DatasetIngestionService`) | Durasi per 1.000 baris (ms) & jumlah query | Benchmark ingest mock file 10rb baris | Jumlah SQL query per chunk tetap konstan (~8 query/500 baris); overhead crypto < 300 ms per 10rb baris |
| **B9. Restore (`sidak:restore-surveyor`)** | Full staging restore | Total durasi per step (`restoreAnswers`, `restoreOpdIntegrationModern`) | `DataImportBatch` summary duration | Total waktu restore berada dalam batas SLA pemulihan (< 1,35x baseline plaintext) |

---

## 3. Checklist Validasi Query Plan (`EXPLAIN ANALYZE`)

Sebelum menutup Fase 5 Verification, seluruh query utama berikut wajib diverifikasi tidak melakukan *Sequential Scan* pada tabel besar:
1. `SELECT id, person_id, nik_masked FROM kk_anggotas WHERE nik_hash = $1 AND deleted_at IS NULL;` → wajib `Index Scan using idx_kk_anggotas_nik_hash`.
2. `SELECT id FROM kks WHERE no_kk_hash = $1 AND deleted_at IS NULL;` → wajib `Index Scan using uq_kks_no_kk_hash`.
3. `SELECT id FROM persons WHERE primary_nik_hash = $1 AND identity_status = 'active';` → wajib `Index Scan using uq_persons_primary_nik_hash_active` atau `idx_persons_primary_nik_hash`.
4. `SELECT id, match_status FROM opd_dataset_records WHERE dataset_id = $1 AND extracted_nik_hash = $2 AND deleted_at IS NULL;` → wajib `Index Scan using idx_opd_records_nik_hash` (atau composite index `(dataset_id, extracted_nik_hash)` bila dataset tumbuh jutaan baris).
5. `SELECT form_answer_id FROM integrasi_opd_search_index WHERE opd_code = $1 AND filter_key = $2 AND filter_value = $3;` → wajib `Index Only Scan` / `Index Scan using idx_opd_search_lookup`.
