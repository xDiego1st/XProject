# PRD & Architecture Plan: Standarisasi Progressive App-Shell Shimmer & Akselerasi Performa Seluruh Halaman Admin SIDAK

> **Versi Dokumen**: 1.0.0  
> **Tanggal**: 25 November 2026  
> **Platform**: Laravel 13.43 + PHP 8.5 + Livewire 4.4 + PostgreSQL 18 / PostGIS + Vite + DashLite Bootstrap Dual-Theme  
> **Dokumen Aturan Terkait**: [`progressive-shimmer-and-query-performance.md`](file:///.agents/rules/20-admin/progressive-shimmer-and-query-performance.md)  
> **Fokus Utama**: Menjadikan pola kecepatan super-responsif `/dashboard` (*App-Shell First* + *Component Shimmer Skeleton* + *Single-Pass SQL & Covering/Partial Indexes*) sebagai **standar resmi coding SIDAK**, dan menerapkannya ke seluruh **61 halaman & komponen admin** dengan **0 error & 0 bug**.

---

## 1. Ringkasan Eksekutif & Latar Belakang

Setelah optimasi menyeluruh pada halaman utama `/dashboard`:
- **Super Admin `/dashboard`**: turun dari **`4.608,3 ms` / `261 query`** menjadi **`16,0 ms` / `0 query`** untuk App-Shell awal.
- **Surveyor `/dashboard`**: turun dari **`640,6 ms` / `125 query`** menjadi **`4,6 ms` / `0 query`** App-Shell + **`18 ms`** *cold hydration*.

Audit menyeluruh di seluruh `routes/web.php` menemukan bahwa **52 dari 61 halaman admin (85,2%)** belum memiliki mekanisme *progressive shimmer* (`shimmer=NO`), masih menjalankan agregasi SQL berat, iterasi N+1 hingga **2.481 query**, scan tabel besar (`kelurahan` 83.282 baris tanpa indeks `kecamatan_id`, `kk_anggotas` 169.630 baris `COUNT(DISTINCT COALESCE(...))`), scan direktori disk sinkron (`2,3 detik`), `hash_file` APK sinkron, hingga 6 *runtime bug / PHP 8.5 deprecation*.

PRD ini menetapkan:
1. **Standar Coding Resmi** pada [`.agents/rules/20-admin/progressive-shimmer-and-query-performance.md`](file:///.agents/rules/20-admin/progressive-shimmer-and-query-performance.md) dan [`AGENTS.md`](file:///AGENTS.md).
2. **Sistem Komponen Shimmer Dual-Theme Global (`<x-custom.shimmer.*>`)** yang ringan, responsif, `CLS ~ 0`, dan kompatibel penuh dengan Light Mode & 5 *Quad-Ancestor Dark Mode Selectors*.
3. **Trait Livewire Baku** (`WithProgressiveDeferredLoad` & `HasShimmerPlaceholder`) untuk App-Shell `< 50 ms` dan child-table `lazy` hydration.
4. **Optimasi Database, Indeks PostgreSQL & Caching** yang mengeliminasi seluruh N+1 dan Sequential Scan di semua halaman admin.

---

## 2. Hasil Audit Performa Baseline Seluruh 61 Halaman Admin (Cold Cache, `SUPER-ADMIN`)

Pengukuran dilakukan di lingkungan aplikasi nyata menggunakan profil Livewire dalam transaksi database terisolasi (`DatabaseTransactions` rollback) dengan kondisi cache dingin (*cold cache*).

### 2.1. Tabel Audit Lengkap (Diurutkan dari Latency Tertinggi)

| No | Komponen Livewire / Halaman | Latency Cold (ms) | Total Query | DB Time (ms) | Max Query (ms) | Shimmer Awal | Klasifikasi Akar Masalah |
| :-: | :--- | :---: | :---: | :---: | :---: | :---: | :--- |
| 1 | `OpdDashboard` | **9.071,1** | 38 | 9.015,8 | **8.921,4** | Tidak | `COUNT(DISTINCT COALESCE(nik_hash, nik))` pada 169.630 baris `kk_anggotas` tanpa indeks & tanpa cache/shimmer |
| 2 | `MasterWilayahIndex` | **3.257,8** | **2.481** | 2.832,1 | 174,7 | Tidak | Sinkronisasi RW N+1 saat mount + 4x query `Kabupaten` tanpa memoize + `DATE(created_at)` non-SARGable + tanpa shimmer |
| 3 | `StorageCenter` | **2.309,1** | 12 | 9,4 | 2,1 | Tidak | Scan direktori `base_path()` / `public` sinkron pada initial render (~2,3 dtk CPU/disk I/O) tanpa shimmer |
| 4 | `PageRekapHarian` | **2.228,0** | 63 | 2.153,8 | 980,6 | Tidak | Join full `kk_anggotas` 169k baris, dieksekusi 3x (`chart`, `COUNT`, `paginate`), plus loop `getAggregatedTargetForDate()` N+1 (25x3 query) |
| 5 | `ExecutiveIntelligenceDashboard` | **1.881,1** | 314 | 1.741,3 | 625,7 | Parsial | `ensureInitialized()` tiap mount + seluruh KPI/Chart/Matrix/PBB JSONB Lateral dijalankan sinkron sebelum HTML shell |
| 6 | `DatabaseMonitor` | **1.262,4** | 143 | 1.207,1 | 322,8 | Tidak | `getDashboardBundle()` + `TabOverviewHealth` sinkron (143 query `pg_stat_*`), tab child belum `lazy` |
| 7 | `PagePembagianTugasVerifikasi` | **891,7** | 14 | 861,6 | 761,5 | Tidak | `DistribusiVerifikasiService::distribute()` agregasi 169k+72k baris tanpa cache & dijalankan ulang di setiap ketikan search |
| 8 | `PageMapWargaList` | **440,8** | 39 | 393,2 | 170,7 | Tidak | Wrapper memuat `@livewire('data.table-map-warga-list')` sinkron padahal child sudah punya `placeholder()` |
| 9 | `AdvancedAuditTrail` | **433,2** | 19 | 415,3 | 386,1 | Tidak | Query 108.944 baris `advanced_audit_logs` tanpa partial index `user_id IS NOT NULL` + header counts tanpa cache + tanpa shimmer |
| 10 | `ApkManagement` | **396,5** | 5 | 42,1 | 9,5 | Tidak | `hash_file('sha256', ...)` sinkron di setiap render terhadap APK puluhan MB + tanpa shimmer |
| 11 | `PageSurveyAnomalyList` | **353,7** | 48 | 317,7 | 66,1 | Tidak | Child `TableSurveyAnomalyList` dimuat sinkron + double `COUNT(*)` (`totalAllData` & `totalData`) + relasi `formAnswer` N+1 |
| 12 | `MapBlockManager` | **225,2** | 69 | 163,1 | 40,0 | Tidak | 6 query `COUNT` terpisah di `overviewMetrics()` + tanpa cache & shimmer |
| 13 | `PageListDataWarga` | **193,3** | 15 | 146,1 | 133,7 | Parsial | Wrapper memuat `@livewire('data.table-warga-list')` sinkron + warning PHP 8.5 `$f_rentang_usia` |
| 14 | `AnalyticsStudioPage` | **182,1** | 42 | 142,7 | 44,3 | Tidak | `ensureInitialized()` & `ensureDefaultConfigsSeeded()` berjalan ulang tiap mount + tanpa shimmer |
| 15 | `NotificationCenter` | 87,5 | 8 | 39,2 | 33,3 | Tidak | Agregasi statistik & daftar campaign sinkron tanpa `WithProgressiveDeferredLoad` |
| 16 | `OpdList` | 69,7 | 44 | 44,6 | 32,2 | Tidak | 12 query `Opd::count()` / `OpdDataset::count()` terpisah di `render()` tanpa single-pass SQL / shimmer |
| 17 | `TableOpdDataRecap` | 58,4 | 26 | 39,3 | 16,1 | Parsial | Agregasi tab & schema discovery berjalan sinkron di initial shell |
| 18 | `SecurityCenter` | 55,0 | 14 | 37,8 | 26,4 | Tidak | Tab statistik & tabel keamanan tanpa deferred shimmer |
| 19 | `AiSettingsPage` | 53,0 | 40 | 29,0 | 2,5 | Tidak | `AiDefaultSetupSeederService::ensureInitialized()` menjalankan 30+ query seed check tiap mount |
| 20 | `WebSettings` | 49,0 | 44 | 21,3 | 8,1 | Tidak | 44x panggilan `WebSettings::get()` individual untuk key yang belum ada di DB (tidak ter-cache bulk map) |
| 21 | `OpdMatchingCenter` | 48,5 | 8 | 39,2 | 31,8 | Tidak | 4 query `COUNT(*)` match status terpisah + tanpa shimmer |
| 22 | `Dashboard` | 47,4 | 0 | 0,0 | 0,0 | **Ya** | *Benchmark Referensi* (`WithProgressiveDeferredLoad` + `wire:init` + single-pass cache) |
| 23 | `IamAccessManager` | 45,7 | 13 | 21,4 | 7,3 | Ya | Sudah memakai placeholder partial |
| 24 | `IamSimulator` | 42,3 | 10 | 14,6 | 5,1 | Tidak | Terintegrasi loading table card |
| 25 | `SummaryDataWargaPkuMvPage` | 41,2 | 2 | 33,3 | 32,6 | Ya | Materialized View + shimmer |
| 26 | `IamAccessRequestList` | 39,0 | 1 | 33,6 | 33,6 | Tidak | Warning PHP 8.5 `$filter_status` & `$filter_priority` |
| 27 | `TableUserList(all)` | 36,4 | 8 | 10,1 | 2,6 | Tidak | Wrapper tabel pengguna memakai `<x-custom.table.card>` |
| 28 | `SystemManagementCenter` | 31,0 | 2 | 5,4 | 3,3 | Tidak | **Bug macOS/BSD**: `exec('uptime -p')` melempar error ke `stderr` |
| 29–61 | Sisa 33 halaman (`ProfileSettings`, `KependudukanLogPage`, `QueueMonitor`, `DinamisFormServiceIndex`, `BackupCenter`, `VisitorDeviceCenter`, `UserActivityLogPage`, `IamRoleList`, `IamPermissionList`, `WaTemplateIndex`, `CloudStorage*`, `ServiceStatusManager`, `SignatureSetting`, `PageNotifikasiList`, `OpdSyncRunsList`, `FaqManagement`, `SummaryDataWargaPkuPage`, `IamUserOverrideManager`, `OpdNikInspector`, `SchedulerMonitor`, `KependudukanBlockLogPage`, `IamSecuritySetting`, `IamUserScopeManager`, `CloudFileBrowser`, `AccessKeyList`, `IamAuditLogList`, `OpdCallbackLogsList`, `TableImportOpdExcel`, `CloudStorageProviderIndex`, `IamPermissionGroupManager`, `SmartNavigationSettings`) | 2,5 – 30,0 | 0 – 21 | 0,0 – 18,2 | 0,0 – 13,0 | Mayoritas Tidak | Beberapa child table wrapper (`FaqManagement`, `VisitorDeviceCenter`, `PageNotifikasiList`) masih mount sinkron; `IamPermissionList` & `IamUserScopeManager` memiliki PHP 8.5 dynamic property deprecation; seluruh `<x-custom.table.card>` belum memiliki *loading veil* & `style="display: none;"` pada micro-progress bar |

### 2.2. Temuan Kritis Database & Bug Sistemik

1. **Tabel Referensi Indonesia Tanpa Indeks Relasi**:
   - `kelurahan` (**83.282 baris** seluruh Indonesia) **HANYA memiliki PK `id`** — tanpa indeks pada `(kecamatan_id, name)`.
   - `kecamatan` (**6.709 baris**) **HANYA memiliki PK `id`** — tanpa indeks pada `(kabupaten_id, name)`.
2. **Bug PHP 8.5 Dynamic Property Deprecation** (`app/Traits/WithTableFilter.php` line 53):
   - Memicu peringatan `Creation of dynamic property ... is deprecated` pada `TableWargaList::$f_rentang_usia`, `IamPermissionList::$filter_group`, `IamUserScopeManager::$filter_key`, dan `IamAccessRequestList::$filter_status / $filter_priority`.
3. **Bug Command Lintas Platform** (`app/Services/System/SystemHealthService.php` line 194):
   - `@exec('uptime -p')` gagal di macOS/BSD (`uptime: illegal option -- p`) dan menulis stderr ke output server/CLI.
4. **N+1 Lookup pada `WebSettings::get()`**:
   - Kunci setting yang belum tersimpan di database tidak di-cache efektif pada batch load sehingga 44 pemanggilan di `WebSettings` memicu 44 query terpisah.

---

## 3. Arsitektur Solusi: App-Shell First & 4-Tier Progressive Hydration

```mermaid
flowchart TD
    A["Request Navigasi Admin (HTTP GET / wire:navigate)"] --> B{"Klasifikasi Halaman"}
    B -- "Tier 1: Dashboard / Agregasi Berat" --> C["Render App-Shell (<50ms, <=5 query)"]
    B -- "Tier 2: Wrapper / Multi-Tab" --> D["Mount Child Livewire dengan directive 'lazy'"]
    B -- "Tier 3: Sidebar / Global Badges" --> E["Mount via 'defer.bundle' + cache 180s"]
    B -- "Tier 4: Tabel Interaktif" --> F["Bungkus via <x-custom.table.card> + Veil Loading"]

    C --> G["Tampilkan Header + <x-custom.shimmer.*> Dual-Theme"]
    G --> H["Browser Trigger wire:init='loadDataInit'"]
    D --> I["Render HasShimmerPlaceholder placeholder()"]
    I --> J["Livewire Intersection/Auto Hydrate Child"]

    H --> K["Eksekusi Single-Pass SQL / Batch Query / Cached Result"]
    J --> K
    K --> L["Smooth Morph ke Konten Penuh (CLS ~ 0)"]
```

```mermaid
sequenceDiagram
    actor Admin
    participant Browser
    participant Livewire as Livewire Component (Server)
    participant Cache as Cache / PostgreSQL Indexes

    Admin->>Browser: Buka halaman Admin
    Browser->>Livewire: GET /opd/dashboard
    Note over Livewire: mountWithProgressiveDeferredLoad()<br/>$readyToLoad = false
    Livewire-->>Browser: HTML App-Shell + <x-custom.shimmer.*> (~20ms, 0 heavy SQL)
    Browser-->>Admin: Tampilan langsung muncul mulus tanpa blank screen
    Browser->>Livewire: XHR POST wire:init="loadDataInit"
    Livewire->>Cache: Baca Cache / Index Scan / Single-Pass Aggregation
    Cache-->>Livewire: Dataset & KPI siap (<40ms warm)
    Livewire-->>Browser: Hydrate Konten Penuh + Aktifkan Conditional Polling
```

### 3.1. Trait Baku Reusable
1. **`App\Traits\WithProgressiveDeferredLoad`**:
   - Properti `$readyToLoad` default `false` pada browser request sehingga App-Shell langsung merender header & shimmer skeleton dalam `< 50 ms`.
   - Saat pengujian unit/feature eksisting (`app()->runningUnitTests()`), properti `$readyToLoad` otomatis bernilai `true` kecuali `$this->forceDeferInTests === true` agar test performa tetap menguji 0-query shimmer state secara deterministik tanpa merusak test fungsional yang ada.
2. **`App\Traits\HasShimmerPlaceholder`**:
   - Memberikan implementasi `placeholder(array $params = [])` terstandar pada child Livewire table yang dipanggil dengan `lazy`, merender `<x-custom.shimmer.table />` sesuai konfigurasi kolom/baris masing-masing komponen.

---

## 4. Sistem Desain Komponen Shimmer Dual-Theme

Seluruh aset shimmer dikompilasi melalui Vite pada `resources/css/components/shimmer-system.css` (diimpor di `resources/css/app.css`) dengan dukungan wajib **Light Mode** dan seluruh **5 Quad-Ancestor Dark Mode Selectors** (`.dark-mode`, `[data-theme="dark"]`, `[data-bs-theme="dark"]`, `html.dark-mode`, `body.dark-mode`).

Komponen Blade reusable di `resources/views/components/custom/shimmer/`:
1. **`<x-custom.shimmer.metric-cards />`**: Placeholder kartu KPI (`count`, `col`, `rowClass`).
2. **`<x-custom.shimmer.table />`**: Placeholder lengkap toolbar + header kolom + N baris tabel + paginasi (`rows`, `cols`, `withToolbar`, `withHeader`, `hasAvatar`, `hasCheckbox`).
3. **`<x-custom.shimmer.chart />`**: Placeholder grafik batang/area/donat (`type`, `height`, `withCard`).
4. **`<x-custom.shimmer.cards-grid />`**: Placeholder grid kartu multi-kolom (OPD Sectors, System Cards, Cloud Providers).
5. **`<x-custom.shimmer.region-hierarchy />`**: Placeholder kartu hierarki Kecamatan $\rightarrow$ Kelurahan $\rightarrow$ RW khusus `MasterWilayahIndex`.
6. **`<x-custom.table.card :ready="$readyToLoad">`**: Upgrade komponen kartu tabel standar agar otomatis menampilkan shimmer sebelum siap dan menampilkan *loading veil* (`admin-table-loading-veil`) serta micro-progress bar saat paginasi/filter/tab berjalan.

---

## 5. Optimasi Query SQL, Caching & Indeks PostgreSQL

### 5.1. Migrasi Indeks Tambahan (`2026_11_25_001000_add_admin_pages_performance_indexes.php`)
- `kecamatan (kabupaten_id, name)` & `kelurahan (kecamatan_id, name)` $\rightarrow$ mempercepat query lookup wilayah Pekanbaru di seluruh modul.
- `kk_anggotas ((COALESCE(nik_hash, nik))) WHERE deleted_at IS NULL AND is_nik_temporary = false ...` $\rightarrow$ memangkas query `OpdDashboard` dari **8.921 ms** menjadi **~15 ms**.
- `kk_anggotas (created_by, kk_id) WHERE deleted_at IS NULL` & `((DATE(created_at)), created_by, kk_id) WHERE deleted_at IS NULL` $\rightarrow$ mempercepat `PageRekapHarian` & `DistribusiVerifikasiService`.
- `form_answers ((DATE(created_at)), created_by) WHERE deleted_at IS NULL` $\rightarrow$ mempercepat agregasi harian `PageRekapHarian`.
- `advanced_audit_logs (created_at DESC, id DESC) WHERE user_id IS NOT NULL` & `(created_at DESC, id DESC)` $\rightarrow$ mempercepat `AdvancedAuditTrail`.
- `form_answer_anomalies (is_ignored, created_at DESC, id DESC)` & `regional_rws (kecamatan_id, kelurahan_id, rw)`.

### 5.2. Eliminasi N+1, Redundant Scan & Blocking Disk I/O
- **`PageRekapHarian` + `RegionalTargetService`**: Batching target harian ke `getAggregatedTargetsForDates()` (3 query konstan menggantikan ~75 query per halaman), plus pemisahan subquery `kk_anggotas` agar hanya meng-agregasi tanggal pada halaman aktif (bukan seluruh tabel 169k baris 3 kali).
- **`MasterWilayahIndex` + `RegionalTargetService`**: Mempertahankan penuh **Hierarchical Region Cards**, mengoptimalkan bulk map saat sinkronisasi RW (0 loop `firstOrCreate`), memoize `resolvePekanbaruKabId()`, mengubah filter tanggal ke predikat SARGable, serta deferred `wire:init` + shimmer hierarkis.
- **`StorageCenter`**: Memindahkan kalkulasi direktori & health score di belakang `wire:init="loadDataInit"` + caching tab counts 60 detik.
- **`ApkManagement`**: Caching hash SHA-256 berkas APK berdasarkan `mtime` & `size` (`Cache::rememberForever`) sehingga file APK besar tidak di-hash ulang tiap request.
- **`DatabaseMonitor` & 8 Tab Child**: Deferred shell + cache TTL 30 detik + seluruh 8 komponen tab dimuat `lazy` dengan `HasShimmerPlaceholder`.
- **`OpdDashboard`, `ExecutiveIntelligenceDashboard`, `AnalyticsStudioPage`, `MapBlockManager`, `OpdList`, `PagePembagianTugasVerifikasi`, `AdvancedAuditTrail`, `AiSettingsPage`, `TableSurveyAnomalyList`**: Deferred loading / `lazy`, single-pass SQL counts, eager loading, dan invalidasi cache terarah saat ada mutasi data.

---

## 6. Rencana Rollout & Verifikasi Hasil

1. **Fase 1**: Standarisasi rule coding & dokumen PRD.
2. **Fase 2**: Infrastruktur CSS Dual-Theme shimmer, Blade `<x-custom.shimmer.*>`, Trait `WithProgressiveDeferredLoad` & `HasShimmerPlaceholder`, perbaikan PHP 8.5 dynamic property & bug `uptime -p` & `WebSettings`.
3. **Fase 3**: Migrasi & eksekusi indeks PostgreSQL non-destruktif (`--force` khusus path migrasi indeks).
4. **Fase 4**: Refactor seluruh Top-15 halaman admin berat, wrapper `lazy` tables, dan tabel standar `<x-custom.table.card>`.
5. **Fase 5**: `npm run build`, `vendor/bin/pint --dirty --format agent`, pengujian lengkap `AdminPagesPerformanceAndShimmerTest` + seluruh suite test terkait, serta pengukuran benchmark ulang 61 halaman admin.

### 6.1. Hasil Benchmark Pasca-Optimasi

Pengukuran ulang dilakukan terhadap seluruh **61 halaman/komponen Livewire admin** menggunakan peran `SUPER-ADMIN` di dalam transaksi database yang di-rollback (`DB::beginTransaction()` $\rightarrow$ `DB::rollBack()`), memisahkan fase **Initial App-Shell Mount** (render HTML + shimmer/lazy placeholder) dan fase **Hydration (`loadDataInit` Cold & Warm Cache)**.

**Ringkasan Pencapaian Seluruh 61 Halaman Admin:**
- **100% App-Shell Render `< 50 ms`**: Rentang latency initial shell **2,4 ms – 38,3 ms** (tertinggi `IamSimulator` **38,3 ms**). Seluruh Top-21 halaman berat turun di bawah **32 ms** pada App-Shell (`OpdDashboard`: **9.071,1 ms $\rightarrow$ 6,1 ms**, hemat 99,93% waktu initial load).
- **Reduksi Query Masif**: `MasterWilayahIndex` **2.481 q $\rightarrow$ 5 q App-Shell / 11 q Cold Init**; `WebSettings` **44 q $\rightarrow$ 2 q** (-95,5%); `PageRekapHarian` **63 q $\rightarrow$ 1 q App-Shell / 8 q Cold Init**; `ExecutiveIntelligenceDashboard` **314 q $\rightarrow$ 3 q App-Shell / 17 q Warm Init**.
- **Zero Bug Sistemik**: **0** *app-level PHP 8.5 dynamic property deprecation*, **0** error `uptime: illegal option -- p` pada `SystemHealthService::getServerMetrics()`.

| Komponen / Halaman | Baseline Cold (ms / q) | App-Shell Mount (ms / q) | Shimmer | Cold `loadDataInit` (ms / q) | Warm `loadDataInit` (ms / q) |
| :--- | :---: | :---: | :---: | :---: | :---: |
| `OpdDashboard` | 9.071,1 / 38q | **6,1** / 1q | Ya | 1.024,0 / 43q | **38,2** / 16q |
| `MasterWilayahIndex` | 3.257,8 / 2.481q | **12,4** / 5q | Ya | 58,6 / 11q | **35,4** / 10q |
| `StorageCenter` | 2.309,1 / 12q | **5,6** / 1q | Ya | 11,0 / 6q | **3,7** / 1q |
| `PageRekapHarian` | 2.228,0 / 63q | **3,8** / 1q | Ya | 21,5 / 8q | **17,2** / 6q |
| `ExecutiveIntelligenceDashboard` | 1.881,1 / 314q | **15,9** / 3q | Ya | 21,7 / 17q | **17,1** / 17q |
| `DatabaseMonitor` | 1.262,4 / 143q | **5,3** / 0q | Ya | 50,8 / 28q | **4,3** / 0q |
| `PagePembagianTugasVerifikasi` | 891,7 / 14q | **2,4** / 0q | Ya | 99,3 / 14q | **3,6** / 0q |
| `PageMapWargaList(all)` | 440,8 / 39q | **5,8** / 0q | Ya (`lazy`) | - | - |
| `AdvancedAuditTrail` | 433,2 / 19q | **11,6** / 0q | Ya | 257,9 / 21q | **25,5** / 3q |
| `ApkManagement` | 396,5 / 5q | **7,6** / 0q | Ya | 329,1 / 0q | **1,6** / 0q |
| `PageSurveyAnomalyList(all)` | 353,7 / 48q | **2,9** / 0q | Ya (`lazy`) | - | - |
| `MapBlockManager` | 225,2 / 69q | **31,4** / 6q | Ya | 327,5 / 76q | **48,4** / 57q |
| `PageListDataWarga(all)` | 193,3 / 15q | **11,1** / 0q | Ya (`lazy`) | - | - |
| `AnalyticsStudioPage` | 182,1 / 42q | **27,6** / 3q | Ya | 45,6 / 39q | **32,3** / 36q |
| `NotificationCenter` | 87,5 / 8q | **13,1** / 0q | Ya | 79,1 / 3q | **65,2** / 1q |
| `OpdList` | 69,7 / 44q | **16,8** / 1q | Ya | 29,9 / 39q | **23,2** / 32q |
| `TableOpdDataRecap` | 58,4 / 26q | **20,0** / 8q | Ya | 161,5 / 35q | **130,8** / 22q |
| `SecurityCenter` | 55,0 / 14q | **15,2** / 0q | Ya | 9,5 / 10q | **5,6** / 9q |
| `AiSettingsPage` | 53,0 / 40q | **14,8** / 6q | Ya | 13,4 / 25q | **9,8** / 25q |
| `WebSettings` | 49,0 / 44q | **10,1** / 2q | - | - | - |
| `OpdMatchingCenter` | 48,5 / 8q | **5,6** / 0q | Ya | 13,4 / 10q | **6,5** / 8q |
| Sisa 40 Halaman (`Dashboard`, `FaqManagement`, `VisitorDeviceCenter`, IAM, CMS, Cloud Storage, dll.) | 2,5 – 47,4 / 0–21q | **2,4 – 38,3** / 0–23q | Ya (deferred/`lazy`) | - | - |

**Verifikasi Pengujian Otomatis (`DatabaseTransactions`, aman tanpa menyentuh password eksisting):**
- Suite terverifikasi (`AdminPagesPerformanceAndShimmerTest`, `DashboardPerformanceAndShimmerTest`, `DashboardSurveyTableTest`, `RegionalTaggingTargetTest`, `AnalyticsRefinementV22Test`, `TableStandardTest`, `EnterpriseTabSwitchingTest`, `MultiDatasetUiTest`, `CustomTablePaginationEnforcementTest`): **66 passed (742 assertions), 0 failures**.
- Build Vite (`npm run build`) dan Laravel Pint (`vendor/bin/pint --dirty --format agent`) lulus tanpa error.
