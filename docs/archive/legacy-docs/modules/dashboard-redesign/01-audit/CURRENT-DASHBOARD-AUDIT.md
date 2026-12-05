# Audit Implementasi Dashboard Eksisting

## 1. Komponen & Alur Data Sebelumnya
Sebelum redesign dilakukan, halaman Dashboard SIDAK diakses melalui route `/dashboard` yang ditangani oleh komponen Livewire `App\Livewire\Page\Login\Dashboard`.

### Diagram Alur Permintaan Lama:
```
[User Browser]
      │
      ▼ (GET /dashboard)
[Dashboard Component Mount]
      │
      ├─► [DashboardService::getMetrics()] ──► Memuat seluruh agregasi database
      ├─► [DashboardService::getLabels()]
      ├─► [TableMapWargaList Component] ─────► LANGSUNG DI-RENDER DI AWAL! (Eager Table)
      │                                       (45+ query pagination, location, dll.)
      ▼
[Initial HTML Response] (8.175 detik, 93 queries)
```

## 2. Temuan Bottleneck Utama

### A. Eager Loading Komponen Tabel Detail (`TableMapWargaList`)
Pada template `dashboard.blade.php` baris 535, terdapat pemanggilan langsung:
```blade
@livewire('data.table-map-warga-list', ['f_status' => $this->status_survey, 'f_status_penolakan' => $this->status_penolakan])
```
Komponen tabel ini menjalankan query data warga lengkap, relasi keluarga, eager loading lokasi, pagination, dan filter kompleks saat halaman dashboard pertama kali dibuka, meskipun pengguna belum tentu ingin melihat tabel tersebut. Ini menyumbang **~7 detik** dan **45+ query** pada initial load.

### B. Unrolling JSONB Array dengan `jsonb_array_elements`
Pada method `DashboardService::getMetrics()`, penghitungan total Kartu Keluarga (KK) dan total Warga sebelumnya dilakukan dengan mengekstrak dokumen JSONB formulir survei:
```sql
SELECT 
    COUNT(DISTINCT fa.answers->'data_keluarga'->>'no_kk') as total_kk,
    COUNT(member.value->>'nik') as total_warga
FROM form_answers fa,
LATERAL jsonb_array_elements(fa.answers->'data_keluarga'->'anggota') as member
WHERE fa.deleted_at IS NULL;
```
Query ini memaksa engine PostgreSQL melakukan unrolling (cross-join eksplosif) terhadap 71.424 baris data JSONB yang memakan waktu **647 ms** setiap kali halaman dibuka.

### C. N+1 Loop Queries pada Grafik Wilayah Top 10
Pada method `DashboardService::getWilayahChartData()`, setelah mengambil 10 kelurahan teratas, kode melakukan perulangan `foreach ($kelurahanIds as $kelId)` dan menjalankan 2 query database per kelurahan untuk mencari surveyor terbaik dan statistik kependudukan. Ini menghasilkan **20+ query berulang**.

### D. Nihilnya Mekanisme Caching
Seluruh pemanggilan agregasi, metrik harian, metrik status, dan metrik wilayah dihitung secara komputasi mentah secara terus-menerus pada setiap refresh halaman tanpa adanya penampung cache sementara.
