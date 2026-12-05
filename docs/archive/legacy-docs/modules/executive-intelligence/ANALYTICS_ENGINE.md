# BAGIAN 5 & 8 — SPESIFIKASI DYNAMIC ANALYTICS ENGINE
## Query Builder, Type-Safe Rule Compiler, Aggregation Engine, Data Lineage & Schema Evolution

---

## 1. Arsitektur Eksekusi Query Analitik (Zero SQL Injection & High Performance)

Seluruh perhitungan indikator pada **Executive Intelligence Dashboard**, **Analytics Studio Preview**, **Drill-Down Modal**, **Dynamic Map Layer**, dan **Natural Language Analytics** diproses melalui satu mesin terpusat: `App\Services\Analytics\AnalyticsQueryEngine`.

```mermaid
sequenceDiagram
    participant Caller as Executive Dashboard / Studio / NLQ
    participant Guard as AnalyticsSchemaGuardService
    participant Engine as AnalyticsQueryEngine
    participant Rule as AnalyticsRuleCompiler
    participant DB as PostgreSQL + PostGIS

    Caller->>Guard: validateIndicatorSchema(indicator)
    Guard-->>Caller: status = valid / warning / invalid
    Caller->>Engine: executeIndicator(indicator, runtimeFilters, actor)
    Engine->>Engine: Check RBAC & Top-Secret Policy (actor)
    Engine->>Engine: Resolve Source Table & Optional JSON Array Unnest
    Engine->>Rule: compileRules(indicator.filter_rules, runtimeFilters)
    Rule-->>Engine: Parameterized SQL Predicates + Bindings
    Engine->>DB: Execute Aggregated Query (with Cache TTL)
    DB-->>Engine: Aggregated Result Rows
    Engine->>Engine: Attach Data Lineage & Provenance Metadata
    Engine-->>Caller: AnalyticsResultDTO (value, series, lineage, freshness)
```

---

## 2. Kemampuan Inti `AnalyticsQueryEngine`

### 2.1 Empat Mode Sumber Data (`source_type`)

1. **`opd_dataset` (Standard JSONB Record Mode)**
   - Mengquery `opd_dataset_records r` dengan filter `r.dataset_id = ? AND r.deleted_at IS NULL AND r.record_status = 'active'`.
   - Mengekstrak field dari `r.mapped_payload->>'field_key'` (atau kolom tabel seperti `r.match_status`, `r.extracted_nik_hash`, `r.observed_at`).

2. **`opd_dataset_unnested` (Nested JSON Array Unnest Mode)**
   - Dirancang khusus untuk dataset seperti **Bapenda (`#2`)** yang menyimpan array objek di dalam JSONB (`mapped_payload->'response_payload'->'data'`).
   - Menggunakan ekspresi PostgreSQL:
     ```sql
     FROM opd_dataset_records r
     CROSS JOIN LATERAL jsonb_array_elements(
         CASE
             WHEN jsonb_typeof(r.mapped_payload #> '{response_payload,data}') = 'array'
             THEN r.mapped_payload #> '{response_payload,data}'
             ELSE '[]'::jsonb
         END
     ) AS elem
     ```
   - Field dengan prefix `response_payload.data[].nop` atau `elem.nop` otomatis diarahkan ke `elem->>'nop'`, sementara field level record tetap dapat diakses melalui `r.match_status` atau `r.extracted_nik_hash`!

3. **`population_master` (Golden Master Population & Survey Mode)**
   - Mengquery entitas inti SIDAK: `persons`, `kks`, `kk_anggotas`, `buildings`, atau `form_answers` dengan menerapkan `scopeForActor($actor)` secara otomatis.

4. **`cross_dataset` (Multi-Dataset Intersection / Ratio Mode)**
   - Menghubungkan Dataset Primer (`dataset_id`) dengan Dataset Sekunder (`join_config.target_dataset_id`) atau Master Penduduk (`persons`/`buildings`) menggunakan:
     - **Exact NIK Blind Index Join:** `EXISTS (SELECT 1 FROM opd_dataset_records r2 WHERE r2.dataset_id = ? AND r2.deleted_at IS NULL AND r2.extracted_nik_hash = r.extracted_nik_hash ...)`
     - **Surrogate Person Join:** `EXISTS (SELECT 1 FROM opd_person_matches m WHERE m.record_id = r.id AND m.match_status = 'matched' AND m.is_active = true ...)`

---

## 3. Type-Safe Rule Builder (`AnalyticsRuleCompiler`)

### 3.1 Keamanan Identifier & Ekstraksi JSON Path
- Setiap `field` yang masuk ke Rule Builder diverifikasi menggunakan regex whitelist: `/^[a-zA-Z0-9_.\[\]]+$/`.
- Jika `field` merujuk ke elemen unnested (`response_payload.data[].status_sekarang` atau `elem.status_sekarang`), compiler menghasilkan ekspresi `elem->>'status_sekarang'`.
- Jika `field` merujuk ke atribut `mapped_payload` (`status_terakhir`), compiler menghasilkan ekspresi `r.mapped_payload->>'status_terakhir'`.

### 3.2 Matriks Operator & Penyesuaian Tipe Field
Rule Builder mendukung 16 operator dengan perilaku yang menyesuaikan tipe data (`string`, `numeric`, `date`, `boolean`):

| Operator Key | Label UI | Tipe Field yang Didukung | Implementasi SQL PostgreSQL (Parameterized) |
|---|---|---|---|
| `equal` | Sama dengan (`=`) | Semua tipe | `LOWER(TRIM(expr)) = LOWER(TRIM(?))` (string) atau `num_expr = ?` (numerik) |
| `not_equal` | Tidak sama dengan (`!=`) | Semua tipe | `COALESCE(LOWER(TRIM(expr)), '') != LOWER(TRIM(?))` |
| `greater_than` | Lebih besar dari (`>`) | Numerik | `num_expr > ?` |
| `less_than` | Lebih kecil dari (`<`) | Numerik | `num_expr < ?` |
| `greater_or_equal` | Minimal (`>=`) | Numerik / Tanggal | `num_expr >= ?` |
| `less_or_equal` | Maksimal (`<=`) | Numerik / Tanggal | `num_expr <= ?` |
| `contains` | Mengandung teks | String | `expr ILIKE ?` (`%val%`) |
| `not_contains` | Tidak mengandung teks | String | `COALESCE(expr, '') NOT ILIKE ?` |
| `starts_with` | Diawali dengan | String | `expr ILIKE ?` (`val%`) |
| `ends_with` | Diakhiri dengan | String | `expr ILIKE ?` (`%val`) |
| `is_empty` | Kosong / Null | Semua tipe | `(expr IS NULL OR TRIM(expr) IN ('', 'null', '-', '''-'))` |
| `is_not_empty` | Tidak kosong | Semua tipe | `(expr IS NOT NULL AND TRIM(expr) NOT IN ('', 'null', '-', '''-'))` |
| `in_list` | Termasuk dalam daftar (`IN`) | String / Numerik | `LOWER(TRIM(expr)) IN (?, ?, ...)` |
| `not_in_list` | Tidak dalam daftar (`NOT IN`) | String / Numerik | `LOWER(TRIM(expr)) NOT IN (?, ?, ...)` |
| `between` | Di antara (`BETWEEN`) | Numerik | `num_expr BETWEEN ? AND ?` |
| `date_range` | Rentang tanggal | Tanggal | `date_expr BETWEEN ? AND ?` |
| `is_numeric` | Bernilai angka valid | String / Numerik | `TRIM(expr) ~ '^-?[0-9]+(\.[0-9]+)?$'` *(Berguna untuk memfilter baris column-shift!)* |
| `not_numeric` | Bukan angka (Teks) | String | `COALESCE(TRIM(expr), '') !~ '^-?[0-9]+(\.[0-9]+)?$'` |

### 3.3 Safe Numeric Expression Helper
Karena banyak field Excel di `mapped_payload` bertipe string (misalnya `"15000000"`, `"504.11"`), setiap operasi numerik (`SUM`, `AVG`, `MIN`, `MAX`, `>`, `<`, `BETWEEN`) menggunakan ekspresi PostgreSQL yang kebal terhadap data kotor:
```sql
CASE
    WHEN TRIM( COALESCE(expr, '') ) ~ '^-?[0-9]+(\.[0-9]+)?$'
    THEN (TRIM(expr))::numeric
    ELSE NULL
END
```
Dengan pola ini, walaupun sebuah kolom Excel tercemar teks pada 1-2 baris (seperti kasus column shift pada dataset `#32`), query `SUM` atau `AVG` **tidak pernah mengalami crash `invalid input syntax for type numeric`**.

---

## 4. Aggregation Engine & Semantic Guardrails

| Metode Agregasi | Kode | Implementasi SQL | Contoh Penggunaan Semantik yang Benar |
|---|---|---|---|
| **Count Records** | `COUNT` | `COUNT(*)` | Jumlah permohonan PBG (`757`), jumlah objek pajak NOP (`15.636`) |
| **Count Distinct** | `COUNT_DISTINCT` | `COUNT(DISTINCT target_expr)` | Jumlah Wajib Pajak unik (`COUNT(DISTINCT r.extracted_nik_hash)` = `9.225`) |
| **Sum** | `SUM` | `COALESCE(SUM(num_expr), 0)` | Total tunggakan PBB (`Rp 17,45 Miliar`), total retribusi PBG (`Rp 5,05 Miliar`) |
| **Average** | `AVG` | `ROUND(COALESCE(AVG(num_expr), 0), 2)` | Rata-rata usia pencari kerja Disnaker (`24,8 tahun`), rata-rata luas tanah SPPT |
| **Min / Max** | `MIN` / `MAX` | `MIN(num_expr)` / `MAX(num_expr)` | Plafond pinjaman terendah / tertinggi |
| **Percentage** | `PERCENTAGE` | `ROUND((COUNT(*) FILTER (WHERE cond) * 100.0) / NULLIF(COUNT(*), 0), 2)` | Persentase NOP PBB Lunas (`54,91%`), persentase SK PBG Selesai (`73,18%`) |
| **Ratio** | `RATIO` | `ROUND(COALESCE(SUM(num_a), 0) / NULLIF(COALESCE(SUM(num_b), 0), 0), 2)` | Rata-rata NOP per Wajib Pajak (`1,69 NOP/WP`) |

---

## 5. Resolusi Dimensi Wilayah (`regional_resolution_mode`)

Ketika mengelompokkan data berdasarkan wilayah (Kecamatan / Kelurahan), engine mendukung 3 mode:
1. **`dataset_field` (Atribut Wilayah Asli Dataset):**
   - Mengambil langsung dari field wilayah pada dataset (misal `op_kecamatan` pada Bapenda, `kecamatan` pada PUPR PBG dan UMKM Binaan, `kecamat_an` pada Disnaker).
   - Bila `normalize_dimension = true`, engine menerapkan `UPPER(TRIM(expr))` dan menstandarkan variasi penulisan seperti `"TUAHMADANI"` → `"TUAH MADANI"`.
2. **`person_domicile` (Resolusi via Relasi NIK Warga Tersurvei):**
   - Digunakan untuk dataset yang tidak memiliki kolom kecamatan/kelurahan (seperti `#41 Pedagang CFD`, `#42 Pedagang CND`, `#22 PKL Pasar`) atau ketika Wali Kota ingin melihat distribusi berdasarkan domisili survei warga (`persons` → `kk_anggotas` / `buildings` → `kecamatan.name`).
3. **`hybrid_fallback` (Prioritas Field Dataset, Fallback ke Domisili Survei):**
   - Menggunakan field kecamatan di dataset jika valid, atau mengambil dari domisili `persons` yang `matched` jika kosong.

---

## 6. Data Lineage & Provenance

Setiap hasil eksekusi indikator (`AnalyticsResultDTO`) selalu menyertakan paket **Data Lineage** berikut yang ditampilkan pada tooltip dan modal Drill-Down Wali Kota:
- **`dataset_name` & `opd_name`:** Nama instansi OPD dan dataset sumber.
- **`schema_version` & `schema_status`:** Versi skema aktif (`v1`) dan status validitas field.
- **`aggregation_formula_human`:** Penjelasan rumus dalam bahasa Indonesia yang jelas (contoh: *"SUM(response_payload.data[].total_tunggakan) pada Dataset Identitas Wajib Pajak & NOP PBB-P2 dengan filter status_sekarang IN (Belum Bayar, Kurang Bayar)"*).
- **`base_record_count` & `matched_person_count`:** Jumlah record dasar yang dihitung dan berapa di antaranya yang terhubung ke warga tersurvei.
- **`last_synced_at` & `data_freshness_label`:** Waktu pembaruan terakhir dataset.
- **`execution_time_ms` & `cache_hit`:** Transparansi kecepatan query.
