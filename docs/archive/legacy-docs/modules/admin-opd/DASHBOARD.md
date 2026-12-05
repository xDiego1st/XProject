# Dashboard Utama Khusus `ADMIN-OPD`

> **Dokumen:** `docs/modules/admin-opd/DASHBOARD.md`  
> **Lingkup:** Desain fungsional, metrik aktual, peringatan kualitas data, status publikasi widget, alur *onboarding* 7 langkah saat dataset masih kosong atau `pd_asal` belum ditetapkan, serta integrasi routing post-login (`/dashboard` & `/opd/dashboard`) untuk `ADMIN-OPD`.

---

## 1. Strategi Routing & Post-Login `ADMIN-OPD`

Berdasarkan audit pada `app/Http/Responses/LoginResponse.php`, `routes/web.php:183`, dan `app/Livewire/Page/Login/Dashboard.php:45-57`:
- Seluruh pengguna setelah login diarahkan ke `/dashboard` (`route('dashboard')` → `App\Livewire\Page\Login\Dashboard`).
- Saat ini `Dashboard.php` menampilkan 8 KPI survei lapangan (`total_survey`, `total_kk`, `total_warga`, `Top Surveyor`, `TableMapWargaList`) yang **bukan** merupakan domain kerja `ADMIN-OPD` (dan tidak boleh menampilkan statistik survei kota global kepada `ADMIN-OPD`).

### Keputusan Arsitektur Routing Dashboard Utama `ADMIN-OPD`
- Pada `Dashboard::mount()` (`app/Livewire/Page/Login/Dashboard.php`):
  - **Hapus** referensi mati `ADMIN-INTEGRASI-OPD`.
  - Apabila `auth()->user()->hasRole('ADMIN-OPD') && !auth()->user()->hasRole('SUPER-ADMIN')`:
    - Render langsung komponen khusus **`<livewire:opd.admin-opd-dashboard />`** pada `/dashboard` (atau delegasikan view tanpa memicu redirect loop — sehingga URL tetap bersih di `/dashboard` sesuai menu #1 *Dashboard Utama*, dan `/opd/dashboard` mengarah ke komponen yang sama bila diakses `ADMIN-OPD`).
    - Dengan demikian, **0 query survei kota global** (`DashboardService::getMetrics`, `TopSurveyorModal`, `TableMapWargaList`) dijalankan untuk `ADMIN-OPD`!
  - Untuk `SUPER-ADMIN`, `WALIKOTA`, `ADMIN`, `ADMIN-KECAMATAN`, `ADMIN-KELURAHAN`, `ADMIN-RW`, `ADMIN-RT`, dan `USER`: **100% perilaku existing dipertahankan tanpa perubahan.**

---

## 2. Alur State Dashboard Utama `ADMIN-OPD`

```mermaid
flowchart TD
    LOGIN["Login User Role ADMIN-OPD"] --> DASH["GET /dashboard\n(AdminOpdDashboard — App-Shell First < 50ms)"]
    DASH --> RESOLVE["OpdScopeResolverService::resolve(user)"]

    RESOLVE --> S1{"State 1:\npd_asal NULL / Unmapped /\nOPD Nonaktif?"}
    S1 -->|"Ya"| VIEW_UNMAPPED["Tampilkan Onboarding State A:\n'Akun Belum Terhubung ke Instansi OPD'\n+ Langkah 1: Minta SUPER-ADMIN menetapkan pd_asal\n(0 query data OPD)"]

    S1 -->|"Tidak (OPD Aktif)"| S2{"State 2:\nJumlah Dataset Milik OPD == 0\natau Total Record == 0?"}
    S2 -->|"Ya"| VIEW_EMPTY["Tampilkan Onboarding State B:\nChecklist Interaktif 7 Langkah Pertama\n+ CTA langsung ke /opd/sources & /opd/import"]

    S2 -->|"Tidak (Ada Dataset & Data)"| VIEW_ACTIVE["Tampilkan Dashboard Operasional OPD Lengkap:\n- 8 KPI Aktual (Single-Pass SQL Scoped)\n- Status Sinkronisasi & Update Terakhir\n- Grafik Dataset & Sebaran Matching\n- Ringkasan KPI & Status Publikasi Widget\n- Aktivitas Import Terakhir\n- Peringatan Kualitas Data"]
```

---

## 3. Spesifikasi Metrik & Komponen Dashboard Aktif (100% Data Aktual, Nol Angka Dummy)

Seluruh angka dihitung dari database aktual (`opd_datasets`, `opd_dataset_records`, `opd_person_matches`, `opd_ingestion_batches`, `opd_sync_runs`, `analytics_indicators`, `analytics_dashboard_widgets`) dengan filter ketat `opd_id = $ctx->opdId` melalui service terpusat **`App\Services\Opd\AdminOpdDashboardService`**.

### 3.1 Executive Header Instansi
- **Judul:** `Dashboard Data Sektoral — {Nama Instansi OPD}`
- **Badge Identitas:** `pd_asal: {ctx.normalizedPdAsal}` + badge status integrasi (`Live BNBA` / `Uji Coba` / `Tahap Integrasi`) + timestamp update terakhir (`last_synced_at` terbaru di antara dataset instansi).
- **Pintasan Aksi Cepat (Client-Side / Route Links):**
  - `+ Import Excel` (`/opd/import`)
  - `Kelola Sumber Data` (`/opd/sources`)
  - `Buat Indikator (Studio)` (`/analytics/studio`)
  - `Buka Executive Intelligence` (`/executive-intelligence`)

### 3.2 Metric Cards Deck (2 Baris × 4 Kartu — `<x-custom.cards.metric-card>`)
Dihitung dalam **single-pass SQL conditional aggregation** (`COUNT(*) FILTER`) yang di-cache di `opd:admin_dashboard:v1:opd_{$opdId}:v{$ver}` (TTL 60 detik):

| Baris | Kartu Metrik | Sumber Aktual SQL (Scoped `dataset_id IN allowedDatasetIds`) |
|---|---|---|
| Baris 1 | **1. Total Dataset** | `COUNT(*)` pada `opd_datasets` milik OPD (subjudul: `{X} API • {Y} Excel • {Z} Aktif`) |
| Baris 1 | **2. Total Record Terimport** | `COUNT(*)` pada `opd_dataset_records WHERE deleted_at IS NULL` |
| Baris 1 | **3. Record Valid** | `COUNT(*) FILTER (WHERE validation_status = 'valid' AND record_status = 'active')` + `% validitas` |
| Baris 1 | **4. NIK Valid Terdeteksi** | `COUNT(*) FILTER (WHERE extracted_nik_hash IS NOT NULL)` (jumlah record memiliki NIK 16-digit valid) |
| Baris 2 | **5. NIK Cocok SIDAK (`Matched`)** | `COUNT(*) FILTER (WHERE match_status = 'matched')` + `% match rate` |
| Baris 2 | **6. NIK Tidak Cocok (`Unmatched`)** | `COUNT(*) FILTER (WHERE extracted_nik_hash IS NOT NULL AND match_status <> 'matched')` |
| Baris 2 | **7. KPI & Grafik Dibuat** | `COUNT(*)` pada `analytics_indicators` & `analytics_visualizations` milik `owner_opd_id = $opdId` |
| Baris 2 | **8. Widget Terpublikasi** | `COUNT(*) FILTER (WHERE publish_status = 'published')` / total widget pada `analytics_dashboard_widgets WHERE owner_opd_id = $opdId` (subjudul: `{D} Draft • {P} Menunggu Review`) |

### 3.3 Panel Status Sinkronisasi & Update Terakhir
- Menampilkan ringkasan kesehatan kanal per dataset milik instansi sendiri:
  - Nama Dataset, Kanal (`API` / `Excel` / `Hybrid`), Status Sync Terakhir (`Berhasil` / `Berjalan` / `Gagal` / `Belum Pernah`), Waktu Update Terakhir (`WIB` + `diffForHumans`), dan tombol aksi cepat (`Import` / `Sinkronkan API` / `Lihat Rekap`).
- **Isolasi:** **TIDAK** menampilkan `OpdHealthService::getSystemHealth()` global (yang berisi *circuit breaker* OPD lain) dan **TIDAK** menampilkan tombol `Trigger Sync All` atau `Cancel All Queue`!

### 3.4 Grafik Dataset & Kualitas Pencocokan (2 Kolom)
1. **Grafik Perbandingan Record per Dataset (`Valid vs Matched vs Unmatched`):** Bar chart horizontal/stacked menampilkan seluruh dataset milik instansi sendiri.
2. **Grafik Tren Aktivitas Import & Sinkronisasi (30 Hari Terakhir):** Line/bar chart jumlah baris terimport dari `opd_ingestion_batches` milik instansi sendiri.

### 3.5 Panel Status Publikasi Widget & KPI
- Daftar ringkas KPI dan Grafik yang sudah dibuat oleh tim OPD:
  - Nama Indikator/Widget, Dataset Sumber, Nilai KPI Terakhir, Status Publikasi (`<x-custom.badge.live-status>`: `Published` hijau / `Draft` abu / `Pending Review` kuning / `Disabled by Admin` merah), dan tombol langsung `Kelola di Studio` (`/analytics/studio`).

### 3.6 Panel Aktivitas Import Terakhir & Peringatan Kualitas Data
1. **Riwayat Aktivitas Import (5 Batch Terakhir):** Diambil dari `opd_ingestion_batches` milik `allowedDatasetIds` (nama file/kanal, waktu selesai, total baris, baru/diperbarui/invalid, aktor pengimpor dari OPD yang sama, tautan ke `/opd/recap`).
2. **Panel Peringatan Kualitas Data (Otomatis & Actionable):**
   Mendeteksi kondisi aktual dan menampilkan kartu peringatan + tombol perbaikan:
   - **Record Invalid > 0:** *"{N} baris pada dataset {X} gagal validasi format."* → Tautan ke `/opd/recap?dataset={id}&statusFilter=INVALID`.
   - **Rasio Unmatched NIK Tinggi (> 50%):** *"{P}% NIK belum terpadankan dengan data survei SIDAK — periksa apakah kolom NIK sudah dipetakan dengan benar."* → Tautan ke `/opd/sources` (Skema Kolom).
   - **Indikator Schema Drift (`schema_status = 'invalid'`):** *"{K} indikator perlu disesuaikan karena skema kolom berubah."* → Tautan ke `/analytics/studio`.
   - **Dataset Belum Sinkron > 7 Hari (`Stale Data`):** *"Dataset {X} terakhir diperbarui {N} hari lalu."* → Tautan ke `/opd/import` / Sync API.
   - **Widget Nonaktif oleh `SUPER-ADMIN`:** Menampilkan alasan (`disabled_reason`) agar tim OPD dapat memperbaiki sebelum mengajukan publikasi ulang.

---

## 4. Onboarding 7 Langkah Pertama (Saat Belum Ada Dataset / Belum Dipetakan)

Sesuai BAGIAN 10, apabila `ADMIN-OPD` belum terhubung ke instansi (`State 1`) atau instansinya belum memiliki dataset/data (`State 2`), dashboard menampilkan **Guided Onboarding Card** (dual-theme Light & Dark Mode) dengan indikator progres real-time per langkah:

| Langkah | Judul Langkah | Status Otomatis (Deteksi DB Aktual) | Tombol Aksi / Keterangan |
|---:|---|---|---|
| **1** | **Tetapkan Instansi OPD (`pd_asal`)** | ✅ Selesai jika `ctx.isOperational()`; ⏳ Menunggu jika `ctx.isDenied()` | Jika belum terhubung: tampilkan pesan jelas agar meminta `SUPER-ADMIN` menetapkan `pd_asal` pada Master OPD dan akun pengguna. |
| **2** | **Tambahkan Sumber Data API atau Import Excel** | ✅ Selesai jika `datasets_count > 0` | Tombol `Tambah Dataset Pertama` → `/opd/sources` |
| **3** | **Definisikan Field & Mapping NIK** | ✅ Selesai jika ada `opd_dataset_schemas` aktif dengan field terpetakan | Tombol `Atur Skema & Mapping` → `/opd/sources` atau `/opd/import` |
| **4** | **Validasi Data** | ✅ Selesai jika preview/validasi batch telah dijalankan | Tombol `Buka Import Wizard` → `/opd/import` |
| **5** | **Lakukan Sinkronisasi / Import Data** | ✅ Selesai jika `total_records > 0` | Tombol `Import Data Sekarang` → `/opd/import` |
| **6** | **Buat Indikator & Grafik** | ✅ Selesai jika `indicators_count > 0` | Tombol `Buka Guided Analytics Studio` → `/analytics/studio` |
| **7** | **Publikasikan Analytics ke Executive Intelligence** | ✅ Selesai jika `published_widgets_count > 0` | Tombol `Publikasikan Widget` → `/analytics/studio?step=7` |

---

## 5. Kepatuhan Performa & UI Standar SIDAK
- **App-Shell First (`WithProgressiveDeferredLoad`):** Initial mount `< 50ms`, `<= 5` query ringan (auth + `OpdScopeResolverService`), merender `<x-custom.shimmer.metric-cards>` & `<x-custom.shimmer.chart>` hingga `wire:init="loadDataInit"` selesai.
- **Dual-Theme Dark & Light Mode:** Nol inline background statis putih/pastel; semua kartu, progress bar, chart, dan badge status menggunakan kelas komponen dual-theme SIDAK + 5 Quad-Ancestor Dark Mode Selectors.
- **Livewire Loading States Aman:** Semua tombol aksi interaktif menggunakan `wire:loading` + `wire:target` spesifik + `style="display: none;"`.
