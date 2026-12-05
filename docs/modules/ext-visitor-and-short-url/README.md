# Extension Modules — Visitor Analytics (`visitor_analytics`) & Short URLs (`short_urls`)

Kedua ekstensi ini berbagi direktori kode `app/Extensions/VisitorAndShortUrl/`, namun dikendalikan secara terpisah oleh dua kunci independen di `config/platform.php:92-99`.

---

## 1. Visitor Analytics (`visitor_analytics`) — **Implemented (dengan Bug Pruning & Dashboard)**

- **Tier 1 Gate:** `EXT_VISITOR_ANALYTICS_ENABLED` (`config/platform.php:92-95`)
- **Tier 2 Gate:** `module.visitor_analytics` (`routes/web.php:160`, `config/sidebar.php:277-279`)
- **Extension Class:** `App\Extensions\VisitorAndShortUrl\VisitorAnalyticsExtension`

### Komponen & Alur Kerja
- **Non-Blocking Tracking:** `app/Http/Middleware/AsyncVisitorTrackerMiddleware.php` (terpasang di grup `web` pada `bootstrap/app.php:77`, mengecualikan request Livewire/Debugbar/asset) mengirimkan `RecordVisitorVisitJob` ke queue untuk menulis ke `web_analytics_visits` (`App\Extensions\VisitorAndShortUrl\Models\WebAnalyticsVisit`).
- **UI & Service:** `GET /system/visitor-device-center` (`VisitorDeviceCenter`, menyematkan `VisitorList` & `DeviceList`), `app/Services/System/VisitorService.php`, permission `visitors.view` / `visitors.manage`.
- **Migrasi:** `database/migrations/extensions/visitor_analytics/0001_01_17_000000_create_visitor_analytics_tables.php` membuat `web_analytics_visits` DAN tabel kompatibilitas sementara `shetabit_visits`.

### Bug Terverifikasi
1. **Unbounded Table Growth (`routes/console.php:28`):** `WebAnalyticsVisit` memakai `MassPrunable` (90 hari), tetapi berada di `app/Extensions/VisitorAndShortUrl/Models/` sehingga perintah harian `php artisan model:prune` (yang default hanya memindai `app/Models/`) **tidak pernah memangkasnya**, sementara `PruneVisitorLogsCommand` (`visitors:prune`) **tidak dijadwalkan** di `routes/console.php`!
2. **Dashboard Terputus (`DashboardService.php:17,68-69,658-661,1017-1020`):** Dashboard masih menanyakan `Shetabit\Visitor\Models\Visit` (`shetabit_visits`) yang selalu kosong, bukan `WebAnalyticsVisit`.

---

## 2. Short URLs (`short_urls`) — **Backend Only (Tanpa Admin UI)**

- **Tier 1 Gate:** `EXT_SHORT_URLS_ENABLED` (`config/platform.php:96-99`)
- **Tier 2 Gate:** `module.short_urls` (dicek di dalam `ShortUrlService::isEnabled()`)
- **Extension Class:** `App\Extensions\VisitorAndShortUrl\ShortUrlExtension`

### Komponen & Alur Kerja
- **Route Publik:** `GET /s/{code}` (`routes/web.php:239-246`) menyelesaikan kode via `App\Services\ShortUrlService::resolve($code)` (mengembalikan 404 bila modul nonaktif, kedaluwarsa, atau gagal `UrlSafetyValidator`), menambah `clicks_count`, lalu menjalankan `redirect()->away()`.
- **Model, Trait & Tabel:** `App\Models\ShortUrl` (`short_urls` di `database/migrations/extensions/short_urls/0001_01_18_000000_create_short_urls_table.php`), `app/Traits/HasShortUrl.php` (0 pemanggil).

### Kesenjangan Terverifikasi
- **Tidak memiliki UI Admin, tidak ada rute CRUD API, tidak ada Policy, dan tidak ada item sidebar** (`sidebarItems()` mengembalikan `[]`), meskipun permission `short-urls.view` & `short-urls.manage` sudah ditanam di seeder.
- Tabel `short_urls` belum memiliki indeks pada `expires_at` (yang difilter oleh `scopeActive()`).

---

## 3. Dokumen Terkait
- [Module Catalog](../module-catalog.md)
- [Scheduling Operations](../../operations/scheduling.md)
- [Feature Gap Analysis](../../roadmap/feature-gap-analysis.md)
