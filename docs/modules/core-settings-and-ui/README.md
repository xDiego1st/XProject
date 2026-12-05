# Core Module — Settings, Sidebar, Dashboard & Dual-Theme UI Kit

## 1. Tujuan Bisnis & Ruang Lingkup
Modul ini menyatukan pengelolaan konfigurasi runtime aplikasi (`TypedWebSettingsRepository`), navigasi sidebar dinamis + lazy counters, Adaptive Executive Dashboard Shell (`DEC-02`), katalog halaman error zero-DB (`ErrorExperienceCatalog`), serta pustaka komponen UI Dual-Theme (`<x-custom.*>`) dan trait Livewire standar (`WithCustomPagination`, `WithBulkAction`, `WithTableFilter`, `WithProgressiveDeferredLoad`).

---

## 2. Komponen & Traceability Kode

| Subsistem | File Implementasi Aktual |
| :--- | :--- |
| **Settings & Branding** | `app/Platform/Settings/{TypedWebSettingsRepository,WebSettings,RasterImageUploadService}.php`, `app/Livewire/Page/Login/WebSettings.php` (`/web/settings`), `app/Http/Controllers/WebSettingsController.php` (`POST /notice/ack`), `app/Livewire/Modals/SystemSettingModal.php`, `app/Services/System/SystemSettingService.php` *(Orphan: `SystemSettingManager.php`)* |
| **Sidebar & Counters** | `app/Platform/Settings/{SidebarService,SidebarCounterBootstrap,Resolvers/UserCounterResolver,Resolvers/GenericModelCounterResolver}.php`, `app/Livewire/Partials/{Sidebar,SidebarCounterBadge}.php`, `config/sidebar.php`, `resources/views/partials/sidebar.blade.php` (1.781L inline CSS/JS!) |
| **Adaptive Dashboard** | `app/Livewire/Page/Login/Dashboard.php` (`/dashboard`), `app/Livewire/Components/Dashboard/{MetricCards,WelcomeBanner}.php`, `app/Services/DashboardService.php` (1.666L) *(Catatan: `DashboardWidgetRegistry` di `app/Platform/Contracts/` belum dipakai — 0 widget terdaftar!)* |
| **UI Traits & Filter** | `app/Platform/UI/Traits/{WithCustomPagination,WithBulkAction,WithTableFilter,WithProgressiveDeferredLoad,HasShimmerPlaceholder}.php`, `app/Services/Filter/TableFilterService.php`, `app/Traits/WithSweetAlert.php` |
| **Blade Component Kit (`resources/views/components/custom/`)** | Table Suite (`executive-header`, `header-action-button`, `header-more-item`, `card`, `toolbar`, `filter-panel`, `selection-banner`, `trash-banner`, `empty-state`, `pagination` -> `layouts.pagination-custom`), Tabs (`scrollable-nav`, `tab-pill`), `badge.live-status`, `cards.metric-card`, `shimmer.{table,metric-cards,cards-grid,chart}`, `import.{wizard-shell,stepper,dropzone,step-footer}`, `forms.select2`, `job-progress-overlay`, `modal.navigation-confirmation`. |
| **Error Experience** | `app/Platform/Support/ErrorExperienceCatalog.php` (831L), `resources/views/errors/*`, `resources/css/errors.css` |

---

## 3. Penilaian Adopsi Standar UI & Temuan Aktual

### Yang Sudah Solid
- **Canonical Pagination (`<x-custom.table.pagination>`):** adopsi **100%** (45/45 paginator memakai `layouts.pagination-custom`).
- **Scrollable Tabs (`<x-custom.tabs.scrollable-nav>` + `tab-pill`):** 24 nav / 85 tab pills, 0 tab legacy aktif.
- **Anti-Premature `wire:loading`:** 0 pelanggaran Bootstrap `.d-flex` pada elemen `wire:loading`.
- **5 Quad-Ancestor Dark Mode:** 100% hadir di seluruh 10 `resources/css/components/*.css`, `app.css`, `auth.css`, `custom.css`, dan `errors.css`.

### Temuan Kritis & Utang Teknis
1. **[CRITICAL SECURITY] `WithSweetAlert::verifyPasswordAndCall()` (`:169-179`) & `WithCustomTraits::setProperty()` (`:58-63`):** mengeksekusi method arbitrary (termasuk protected/private) dan menimpa properti `#[Locked]` Livewire.
2. **[HIGH SECURITY] `TableFilterService.php:102-103`:** kolom `$columnSearch` tidak di-whitelist (blind `ILIKE` oracle pada kolom sensitif) + bug presedensi operator `??` vs `===` membuat filter teks jatuh ke `'exact'`.
3. **[CRITICAL PROD CSP] Konflik `livewire.csp_safe = false`, ~55 Inline `on*` Handlers & `ToastMagic` Non-Nonce:** mematahkan interaksi frontend saat CSP produksi aktif.
4. **[HIGH PERF] Payload Awal ~7,5 MB & 11.710 Baris Inline Blade:** `vendor.css` (1,7 MB) memuat DashLite + Trezo bersamaan (bahkan di `/login`!); `partials/scripts.blade.php` memuat 30 tag `<script>` (5,30 MB) termasuk library tak terpakai (TinyMCE 862 KB, FullCalendar 685 KB, Quill 2×–3×); `public/` berukuran 121 MB; `WithProgressiveDeferredLoad` baru diadopsi 25/58 halaman (43,1%) dan `HasShimmerPlaceholder` 0/90.
5. **[MEDIUM DATA INTEGRITY] `DashboardService`:** masih meng-query `shetabit_visits` (selalu 0), mengembalikan metrik SLA radar hardcoded `[98,95,99,100,96]` (`:981,1211`), string hardcoded `'Redis / High Speed'` (`:1656`), dan `MapLayout.php` menunjuk view non-eksis `layouts.map`.

---

## 4. Dokumen Terkait
- [Smart Navigation Confirmation](../smart-navigation-confirmation/README.md)
- [Settings Mechanism](../../mechanisms/settings.md)
- [Error Handling Mechanism](../../mechanisms/error-handling.md)
- [Coding Conventions & Preserved UI Standards](../../development/coding-conventions.md)
- [Performance Audit](../../quality/performance-audit.md)
