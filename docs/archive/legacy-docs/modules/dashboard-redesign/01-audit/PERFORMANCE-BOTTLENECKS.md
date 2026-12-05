# AUDIT DASHBOARD SIDAK — PERFORMANCE & ARCHITECTURE

## 1. Executive Summary
Audit performa dan arsitektur dashboard SIDAK dilakukan pada tanggal 20 November 2026. Audit mencakup analisis komponen Livewire (`App\Livewire\Page\Login\Dashboard`), service layer (`App\Services\DashboardService`), view template (`resources/views/livewire/page/login/dashboard.blade.php`), query PostgreSQL, dan child components.

### Ringkasan Temuan Kritis:
| Indikator | Kondisi Saat Ini (Sebelum Optimasi) | Target Optimasi |
|---|---|---|
| **Waktu Initial Render Server** | **8.175 detik** | **< 0.5 - 1.0 detik** |
| **Total Query SQL saat Render Awal** | **93 queries** | **< 5 - 10 queries (cached: 1-2)** |
| **Waktu Query Terlama** | **647.22 ms** (JSONB unrolling) | **< 30 - 50 ms** |
| **Pemuatan Komponen Tabel** | Eager (dimuat penuh di bawah dashboard) | **Lazy On-Demand (Modal)** |
| **Query Loop (N+1)** | Terdeteksi di `getWilayahChartData` (20+ queries) | **0 query loop (single batch/window query)** |
| **Strategi Caching** | Tidak ada (0% hit) | **Role & Scope-Aware Cache (TTL 5m)** |

---

## 2. Analisis Bottleneck Utama

### Bottleneck 1: Pemuatan Eager Komponen Tabel Raksasa (`TableMapWargaList`)
- **Lokasi**: `resources/views/livewire/page/login/dashboard.blade.php:535`
- **Penyebab**: Dashboard menyematkan `@livewire('data.table-map-warga-list')` langsung di badan dashboard.
- **Dampak**: Komponen tabel mengeksekusi hitungan total 71.424 data (`totalAllData`), query paginasi dengan 5 eager loading relations (`kelurahan`, `kelurahan.kecamatan`, `creator`, `blocks`, `media`), filter options, dan merender ribuan elemen DOM bahkan saat pengguna baru membuka dashboard.
- **Solusi**: Pindahkan data detail ke dalam **Interactive Data Modal** yang dimuat secara **LAZY** hanya ketika tombol **Lihat Data** pada kartu statistik diklik.

### Bottleneck 2: Query Agregasi JSONB Ekstrem (`answers->'pendataan_kartu_keluarga'`)
- **Lokasi**: `app/Services/DashboardService.php:40-67`
- **Query**:
  ```sql
  SELECT 
      COALESCE(SUM(jsonb_array_length(
          CASE WHEN jsonb_typeof(sa.answers->'pendataan_kartu_keluarga') = 'array' 
               THEN sa.answers->'pendataan_kartu_keluarga' 
               ELSE '[]'::jsonb 
          END
      )), 0) as total_kk,
      COALESCE(SUM((SELECT COUNT(*) FROM jsonb_array_elements(...) kk, jsonb_array_elements(...) ag ...)), 0) as total_warga
  FROM (SELECT form_answers.* FROM form_answers ...) sa
  ```
- **Dampak**: Query ini memindai 71.424 baris data JSON di tabel `form_answers` dan melakukan *cross-join unrolling* array anggota keluarga secara runtime. Memakan waktu **647.22 ms** sendirian.
- **Solusi**: Gunakan tabel relasional fisik `kks` (53.058 baris) dan `kk_anggotas` (174.309 baris) yang telah diindeks untuk menghitung total KK dan total warga dalam waktu **46.57 ms** (peningkatan kecepatan 14x lipat), lalu bungkus dengan caching.

### Bottleneck 3: N+1 Loop Queries pada Distribusi Wilayah (`getWilayahChartData`)
- **Lokasi**: `app/Services/DashboardService.php:418-438` dan `510-531`
- **Penyebab**: Loop `foreach ($kelurahanIds as $kelId)` menjalankan 2 query database per baris:
  1. `DB::table('form_answers')->where('kelurahan_id', $kelId)->groupBy('created_by')->value('created_by')`
  2. `User::find($topSurveyorId)`
- **Dampak**: Menambah 20–25 query tambahan yang tidak perlu setiap kali dashboard dibuka.
- **Solusi**: Ambil data top surveyor per wilayah dalam 1 query batch menggunakan window function PostgreSQL (`ROW_NUMBER() OVER (PARTITION BY ...)`).

### Bottleneck 4: Ketiadaan Mekanisme Caching Berbasis Scope
- **Penyebab**: Setiap kali ada request dari aktor manapun (Super-Admin, Walikota, Camat, Lurah, Surveyor), seluruh agregasi dihitung ulang.
- **Solusi**: Terapkan caching cerdas berbasis peran dan batas wilayah (`dashboard_metrics_{role}_{scope_id}`, `dashboard_charts_{role}_{scope_id}`) dengan TTL 5 menit dan tombol instant invalidate / refresh.
