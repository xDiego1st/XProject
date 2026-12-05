# BAGIAN 9 — KEAMANAN, OTORISASI & PERLINDUNGAN DATA SENSITIF
## Matriks RBAC, Proteksi Data `top_secret` (DP3A), Scope Wilayah & Keamanan Query Backend

---

## 1. Audit Role Existing & Kebijakan Hak Akses

Berdasarkan audit tabel `roles` di database, sistem sudah memiliki 8 role berjenjang (`level 1` s/d `level 8`). **Tidak diperlukan pembuatan role baru** karena struktur role existing sudah sangat lengkap dan tepat:

| ID | Role Name | Level | Hak Akses pada Executive Intelligence & Dynamic Analytics |
|---:|---|---:|---|
| 1 | `SUPER-ADMIN` | **8** | **Akses Penuh:** Mengelola **Analytics Studio** (`/analytics/studio`), membuat/mengubah KPI, grafik, rule, relasi, layer peta, menyetujui rekomendasi AI, mengakses **Executive Intelligence Dashboard** (`/executive-intelligence`), serta membuka drill-down detail (dengan verifikasi password 15 menit untuk dataset `top_secret`). |
| 2 | `WALIKOTA` | **7** | **Akses Eksekutif Kota:** Mengakses penuh **Executive Intelligence Dashboard** (`/executive-intelligence`), menjalankan **Natural Language Analytics**, melakukan **Drill-Down** agregasi wilayah & kategori lintas seluruh Kecamatan/Kelurahan se-Kota Pekanbaru, serta membuka **Dynamic Map Analytics** (`/kependudukan`). Data individual PII tetap ditampilkan dalam format **ter-masking (`1471********0021`)**, dan dataset `top_secret` (DP3A) terproteksi dari eksposur umum. |
| 3 | `ADMIN` | **6** | **Akses Analitik Operasional Kota:** Mengakses Executive Intelligence Dashboard untuk indikator berlevel `public`, `internal`, dan `confidential` yang mengizinkan role `ADMIN`. Tidak dapat mengubah konfigurasi di Analytics Studio. |
| 4 | `ADMIN-KECAMATAN` | **5** | **Scope Terbatas Kecamatan (`user->kecamatan_id`):** Jika diberikan akses ke widget/indikator tertentu, query backend otomatis mengunci filter wilayah ke kecamatan milik akun tersebut. |
| 5 | `ADMIN-KELURAHAN` | **4** | **Scope Terbatas Kelurahan (`user->kelurahan_id`):** Query backend otomatis mengunci filter wilayah ke kelurahan milik akun tersebut. |
| 6–8 | `ADMIN-RW`, `ADMIN-RT`, `USER` | **1–3** | **Tidak Memiliki Akses** ke Analytics Studio maupun Executive Intelligence Dashboard Wali Kota (ditolak dengan HTTP `403 Forbidden`). |

---

## 2. Empat Lapisan Pertahanan Keamanan (Defense-in-Depth)

### 2.1 Backend-Enforced Authorization (Bukan Sekadar Hide di Frontend)
1. **Route & Component Guard:**
   - `/analytics/studio` dikunci dengan middleware `role.superadmin` dan pengecekan eksplisit `auth()->user()->hasRole('SUPER-ADMIN')` pada `mount()` serta setiap action method Livewire (`saveIndicator`, `saveVisualization`, `saveMapLayer`, `approveInsight`, dll.).
   - `/executive-intelligence` dikunci dengan pengecekan role `hasAnyRole(['SUPER-ADMIN', 'WALIKOTA', 'ADMIN'])` serta pemeriksaan `allowed_roles` pada setiap `AnalyticsIndicator` dan `AnalyticsMapLayer`.
2. **Query-Level Role & Sensitivity Filtering:**
   - `AnalyticsQueryEngine` memeriksa `OpdDataset::isTopSecret()` dan `sensitivity_level` sebelum mengeksekusi query apa pun.
   - Dataset dengan `sensitivity_level = 'top_secret'` atau `opds.is_top_secret = true` (contoh: **DP3A — Kasus Kekerasan Perempuan & Anak**):
     - **Diblokir mutlak** dari `DynamicMapAnalyticsService` (tidak pernah dapat dijadikan layer titik peta maupun filter peta).
     - **Diblokir mutlak** dari `NaturalLanguageAnalyticsService` dan pengiriman ke AI eksternal.
     - Pada drill-down record sumber, detail individual otomatis disensor (`[DATA SANGAT RAHASIA — TERPROTEKSI]`) kecuali diakses oleh `SUPER-ADMIN` yang telah membuka kunci sesi verifikasi password (`opd_top_secret_unlocked_until`).

### 2.2 Perlindungan PII pada Drill-Down Data Sumber
Ketika Wali Kota atau eksekutif melakukan **Drill-Down** pada sebuah KPI atau grafik hingga ke tabel *Data Sumber (Source Records)*:
- NIK **selalu** ditampilkan menggunakan `extracted_nik_masked` (contoh: `1471********0021`), **tidak pernah** mendekripsi `extracted_nik` di layar dashboard eksekutif.
- Nomor telepon/HP (`no_hp`, `telphp`, `no_hp_wa`) dan email di dalam `mapped_payload` otomatis disamarkan sebagian oleh `PiiMaskingHelper` (contoh: `0812****7890`) pada tampilan drill-down eksekutif.

### 2.3 Pencegahan SQL Injection pada Dynamic JSONB Query Builder
Karena `SUPER-ADMIN` dapat memilih nama field JSONB dan operator secara dinamis:
1. **Strict Field Key Whitelisting:** Setiap nama field / JSON path divalidasi dengan regex `/^[a-zA-Z0-9_.\[\]]+$/` dan dicocokkan terhadap daftar field yang terdaftar di `opd_dataset_fields` atau sub-field hasil profiling resmi. Karakter berbahaya seperti `'`, `"`, `;`, `--`, `(`, `)`, atau spasi ditolak seketika dengan `InvalidArgumentException`.
2. **100% Parameterized Values:** Seluruh nilai kondisi filter (`value`, `in_list`, `between`) dikirim sebagai parameter binding PDO (`?`), tidak pernah diinterpolasi ke dalam string SQL.
3. **Strict Aggregation Whitelisting:** Metode agregasi hanya menerima konstanta enum resmi (`COUNT`, `COUNT_DISTINCT`, `SUM`, `AVG`, `MIN`, `MAX`, `PERCENTAGE`, `RATIO`).

### 2.4 Audit Trail & Execution Logging
- Setiap perubahan konfigurasi di **Analytics Studio** (membuat/mengubah/menghapus indikator, grafik, widget, layer peta, atau menyetujui rekomendasi AI) dicatat ke `user_activity_logs` dengan `module = 'executive_analytics'`.
- Setiap eksekusi query indikator, drill-down, dan pertanyaan Natural Language Analytics dicatat ke `analytics_execution_logs` beserta waktu eksekusi (`execution_time_ms`) dan filter aktif.
