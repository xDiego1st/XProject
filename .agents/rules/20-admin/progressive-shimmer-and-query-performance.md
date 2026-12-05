# Progressive App-Shell Shimmer, Lazy/Defer Loading & Query/Index Performance Standard

> **Scope**: Seluruh halaman Livewire admin/internal, komponen tabel, dashboard analitik, wrapper halaman, modal Livewire, dan service layer query database.

## 1. Tujuan & Service Level Agreement (SLA) Halaman Admin

Setiap halaman admin di SIDAK **WAJIB** memprioritaskan kecepatan persepsi (*perceived performance*) dan efisiensi database dengan target berikut:

1. **Initial HTML / `wire:navigate` App-Shell Render**:
   - **< 50 ms** waktu eksekusi server PHP/Livewire.
   - **<= 5 query DB ringan** (0 query agregasi berat, 0 scan tabel besar `form_answers`/`kk_anggotas`/`persons`/`opd_dataset_records`/`advanced_audit_logs`, 0 `RecursiveIteratorIterator` disk scan, 0 `hash_file()` sinkron pada berkas besar).
   - Header halaman + Breadcrumb + Control Bar + **Dual-Theme Shimmer Skeleton (`<x-custom.shimmer.*>`)** HARUS langsung dirender pada payload HTML pertama.
2. **Deferred Hydration Payload (`loadDataInit` / `lazy` Child Component)**:
   - **< 250 ms cold cache**, **< 40 ms warm cache**.
   - **<= 15 query DB total** per request hidrasi, dengan **0 N+1 query**.
3. **Modal Livewire Tertutup**:
   - **0 query DB** saat komponen modal dalam kondisi tertutup (`!$isOpen` / `!$isLoaded`).

---

## 2. Matriks Keputusan 4-Tier Progressive Loading

Pilih pola yang sesuai dengan jenis komponen:

| Tier | Tipe Komponen / Halaman | Mekanisme Wajib | Placeholder / Shimmer Wajib |
| :--- | :--- | :--- | :--- |
| **Tier 1** | **Full-Page Dashboard, Analitik & Halaman Agregasi Berat** (`Dashboard`, `OpdDashboard`, `MasterWilayahIndex`, `StorageCenter`, `PageRekapHarian`, `ExecutiveIntelligenceDashboard`, `DatabaseMonitor`, `PagePembagianTugasVerifikasi`, `AdvancedAuditTrail`, `ApkManagement`, `MapBlockManager`, `OpdList`) | Trait `App\Traits\WithProgressiveDeferredLoad` (`$readyToLoad = false` + `wire:init="loadDataInit"`). Nonaktifkan `wire:poll` sampai `$readyToLoad === true`. | Dual-Theme `<x-custom.shimmer.metric-cards />`, `<x-custom.shimmer.chart />`, `<x-custom.shimmer.cards-grid />`, `<x-custom.shimmer.region-hierarchy />`, atau `<x-custom.table.card :ready="$readyToLoad" />`. |
| **Tier 2** | **Halaman Wrapper & Workspace Multi-Tab** (`PageMapWargaList`, `PageSurveyAnomalyList`, `PageListDataWarga`, `FaqManagement`, `VisitorDeviceCenter`, Tab `DatabaseMonitor`) | Mount child Livewire dengan `lazy` (`<livewire:... lazy />`) + trait `App\Traits\HasShimmerPlaceholder` pada child component. | Method `placeholder()` otomatis merender `<x-custom.shimmer.table />` sesuai konfigurasi `shimmerPlaceholderConfig()`. |
| **Tier 3** | **Global Chrome (Sidebar Badges & Header Notifications)** | `<livewire:... defer.bundle />` + `placeholder()` pill shimmer + Cache TTL >= 180s + 0 `Schema::hasColumn` di runtime loop. | `.sidebar-badge-shimmer` dengan animasi wave Dual-Theme. |
| **Tier 4** | **Seluruh Tabel Interaktif `<x-custom.table.card>`** | Selalu gunakan `<x-custom.table.card>` untuk micro-progress bar dan loading veil pada pagination, search, sort, filter, dan switch tab (`wire:target` eksplisit). | `.table-micro-progress` + `.admin-table-loading-veil` dengan CLS = 0. |

---

## 3. Aturan Keamanan Livewire, Dual-Theme & Kompatibilitas Testing

1. **Test Compatibility via `WithProgressiveDeferredLoad`**:
   - Trait `App\Traits\WithProgressiveDeferredLoad` menyetel `$readyToLoad = true` secara otomatis hanya ketika `app()->runningUnitTests() && !$this->forceDeferInTests` agar test fungsional eksisting tetap menguji data terhidrasi, sedangkan di HTTP browser nyata (`!runningUnitTests()`) dan test performa (`['forceDeferInTests' => true]`) komponen **WAJIB** merender shimmer terlebih dahulu sebelum `loadDataInit()`.
2. **Polling Guard**:
   - **DILARANG** memasang `wire:poll.*` aktif sebelum `$readyToLoad === true`. Gunakan `@if ($readyToLoad) wire:poll.30s @endif` agar `wire:init="loadDataInit"` tidak bertabrakan dengan timer polling awal.
3. **Zero Inline Shimmer Hacks & Dual-Theme Mandate**:
   - **DILARANG** menulis `@keyframes` atau `<style>` shimmer lokal di dalam file `.blade.php`. Gunakan kelas terkompilasi di `resources/css/components/shimmer-system.css` & `resources/css/components/dashboard.css` serta komponen `<x-custom.shimmer.*>`.
   - Setiap komponen shimmer **WAJIB** mendukung Light Mode dan seluruh **5 Quad-Ancestor Dark Mode Selectors** (`.dark-mode`, `[data-theme="dark"]`, `[data-bs-theme="dark"]`, `html.dark-mode`, `body.dark-mode`).
4. **Anti-Premature Loading**:
   - Setiap elemen `wire:loading` wajib menyertakan `style="display: none;"` dan `wire:target="..."` spesifik, serta **DILARANG** menaruh class `.d-flex`, `.d-inline-flex`, `.d-block`, atau `.d-inline-block` langsung pada elemen `wire:loading` / `wire:loading.remove`.

---

## 4. Aturan Performa Query SQL, Caching & Filesystem

1. **Single-Pass SQL Conditional Aggregation**:
   - Gabungkan multiple `COUNT(*)` pada tabel yang sama menjadi satu query menggunakan `COUNT(*) FILTER (WHERE ...)` (PostgreSQL).
2. **Hindari `STRING_AGG(DISTINCT ...)` pada Join Besar**:
   - Lakukan `GROUP BY` / `leftJoinSub` pada sub-agregasi sebelum men-join ke tabel lookup (`users`, `kecamatan`, `kelurahan`).
3. **Predikat Timestamp SARGable**:
   - Gunakan `whereBetween('created_at', [$start . ' 00:00:00', $end . ' 23:59:59'])` alih-alih `WHERE DATE(created_at) = ...`, atau pastikan indeks fungsional `(DATE(created_at))` tersedia jika wajib `GROUP BY DATE(created_at)`.
4. **Larangan Double Count pada Tabel Paginasi**:
   - **DILARANG** memanggil `$query->count()` atau `(clone $query)->count()` di dalam `search()` apabila hasil akhirnya sudah dipanggil `->paginate(...)` (karena `paginate()` sudah menjalankan `COUNT(*)` secara otomatis).
5. **Eager Loading & Batch Lookup (0 N+1)**:
   - Setiap relasi yang diakses pada `@foreach` Blade wajib di-eager-load via `->with([...])`.
   - Kalkulasi per baris tanggal/wilayah wajib diproses dalam batch query (`getAggregatedTargetsForDates()`) atau lookup map, **bukan** memanggil service di dalam `->transform()` loop.
   - Lookup referensi statis seperti `Kecamatan`, `Kelurahan`, `WebSettings::get()` wajib di-memoize (`once()` / bulk map cache dengan invalidasi otomatis di event `saved`/`deleted`).
6. **Zero Blocking Filesystem & Hashing di Render Cycle**:
   - Operasi `du -sk`, `RecursiveIteratorIterator`, maupun `hash_file('sha256', ...)` pada berkas besar (APK/backup) dilarang dieksekusi sinkron pada initial mount, dan wajib di-cache (key berbasis `mtime` + `size` atau TTL memadai dengan invalidasi saat mutasi).
7. **PHP 8.5 Strict Property Declaration (`WithTableFilter`)**:
   - Setiap filter key yang didaftarkan dalam `filterFields()` / `filterDefinitions()` **WAJIB** dideklarasikan sebagai `public` property pada class Livewire terkait agar bebas dari `Creation of dynamic property ... is deprecated` di PHP 8.5.

---

## 5. Checklist Pra-Commit Halaman & Komponen Admin

- [ ] Initial shell route mengembalikan status `200` dalam `< 50 ms` dengan `<= 5` query DB.
- [ ] Komponen berat memakai `WithProgressiveDeferredLoad` (`wire:init="loadDataInit"`) atau `lazy` (`HasShimmerPlaceholder`).
- [ ] Shimmer memakai `<x-custom.shimmer.*>` dengan dimensi proporsional (`CLS ~ 0`) dan lolos inspeksi Light Mode + 5 Quad-Ancestor Dark Mode.
- [ ] Query terhidrasi tidak memanggil double `COUNT(*)`, bebas N+1, dan filter tanggal memakai predikat SARGable.
- [ ] Zero PHP 8.5 dynamic property deprecation dan zero OS-specific CLI error (`uptime -p` vs BSD/macOS).
- [ ] Aset CSS dikompilasi (`npm run build`), kode PHP diformat (`vendor/bin/pint --dirty --format agent`), dan lulus `php artisan test`.
