# Audit Inventory — Table Pagination System SIDAK

Dokumen ini memuat hasil pemindaian dan inventarisasi menyeluruh terhadap seluruh penggunaan pagination di dalam aplikasi SIDAK, mencakup Livewire Components, Blade Views, Modal Dialog, Multi-Tab, dan Shared Components.

---

## 1. Ringkasan Eksekutif Audit

- **Total Lokasi Pagination Teridentifikasi**: 46 Lokasi
- **Penggunaan `layouts.pagination-links` (Legacy Custom)**: 28 Lokasi
- **Penggunaan `->links()` Bawaan Livewire**: 12 Lokasi
- **Penggunaan Pagination di Dalam Modal**: 2 Lokasi (`DashboardDataModal`, `TopSurveyorModal`)
- **Penggunaan Multiple Paginator dalam Satu Komponen**: 3 Komponen (`TableDatabaseStatistics` [dbStatsPage], `TableStorage*` [tempPage, largePage, logsPage], `SecurityCenter` [eventsPage, blacklistPage, sessionsPage, loginLogsPage])
- **Client-Side / Leaflet Modal JS Pagination**: 1 File (`map-block-data-rumah.blade.php`)
- **Temuan Masalah Arsitektur Legacy**:
  1. `resources/views/layouts/pagination-links.blade.php` memiliki inline `<script>` tags, dependensi jQuery/Select2 yang memicu benturan CSP dan kegagalan morphing Livewire.
  2. `layouts/pagination-links-card.blade.php` merupakan file duplikat yang tidak terintegrasi.
  3. Berbagai modul IAM, OPD Callback, Service Index, Berita, dan Verifikasi masih menggunakan `->links()` bawaan yang merender SVG raksasa Tailwind di dalam template Bootstrap DashLite.
  4. Selector `$perPage` pada `WithCustomPagination` sebelumnya menggunakan opsi `[10, 20, 50, 100]` alih-alih standar resmi SIDAK `[10, 25, 50, 100, 250]`.
  5. Perubahan `$perPage` tidak memiliki hook `updatedPerPage()` sehingga berisiko menampilkan halaman kosong jika pengguna berada pada nomor halaman tinggi saat page size diperbesar.

---

## 2. Tabel Inventaris Lengkap Seluruh Modul Administrator

| No | Modul Administrator | File Blade / Livewire Component | Tipe Pagination | Variabel Paginator | Page Name | Kondisi UI Sebelumnya | Tindakan Standarisasi |
|---|---|---|---|---|---|---|---|
| 1 | Management Pengguna | `resources/views/livewire/data/table-user-list.blade.php`<br>`App\Livewire\Data\TableUserList` | Livewire | `$data` | `page` | Legacy `pagination-links` | Standarisasi ke Canonical Custom Pagination |
| 2 | Data Warga | `resources/views/livewire/data/table-warga-list.blade.php`<br>`App\Livewire\Data\TableWargaList` | Livewire | `$data` | `page` | Legacy `pagination-links` | Standarisasi ke Canonical Custom Pagination |
| 3 | Data GIS Warga | `resources/views/livewire/data/table-map-warga-list.blade.php`<br>`App\Livewire\Data\TableMapWargaList` | Livewire | `$data` | `page` | Legacy `pagination-links` | Standarisasi ke Canonical Custom Pagination |
| 4 | Data Anomali Survey | `resources/views/livewire/data/table-survey-anomaly-list.blade.php`<br>`App\Livewire\Data\TableSurveyAnomalyList` | Livewire | `$data` | `page` | Legacy `pagination-links` | Standarisasi ke Canonical Custom Pagination |
| 5 | Riwayat Login User | `resources/views/livewire/data/table-user-login-history.blade.php`<br>`App\Livewire\Data\TableUserLoginHistory` | Livewire | `$data` | `page` | Legacy `pagination-links` | Standarisasi ke Canonical Custom Pagination |
| 6 | Audit Trail User | `resources/views/livewire/data/table-user-audit-trail.blade.php`<br>`App\Livewire\Data\TableUserAuditTrail` | Livewire | `$data` | `page` | Legacy `pagination-links` | Standarisasi ke Canonical Custom Pagination |
| 7 | FAQ Management | `resources/views/livewire/data/table-faq-list.blade.php`<br>`App\Livewire\Data\TableFaqList` | Livewire | `$data` | `page` | Legacy `pagination-links` | Standarisasi ke Canonical Custom Pagination |
| 8 | Rekap Harian Petugas | `resources/views/livewire/page/login/page-rekap-harian.blade.php`<br>`App\Livewire\Page\Login\PageRekapHarian` | Livewire | `$data` | `page` | Legacy `pagination-links` | Standarisasi ke Canonical Custom Pagination |
| 9 | Notifikasi List | `resources/views/livewire/page/login/page-notifikasi-list.blade.php`<br>`App\Livewire\Page\Login\PageNotifikasiList` | Livewire | `$notifications` | `page` | Legacy `pagination-links` | Standarisasi ke Canonical Custom Pagination |
| 10 | Integrasi OPD (Daftar OPD) | `resources/views/livewire/opd/opd-list.blade.php`<br>`App\Livewire\Opd\OpdList` | Livewire | `$opdList` | `page` | Legacy `pagination-links` | Standarisasi ke Canonical Custom Pagination |
| 11 | Integrasi OPD (Sync Runs) | `resources/views/livewire/opd/opd-sync-runs-list.blade.php`<br>`App\Livewire\Opd\OpdSyncRunsList` | Livewire | `$runs` | `page` | Legacy `pagination-links` | Standarisasi ke Canonical Custom Pagination |
| 12 | Integrasi OPD (Callback Logs) | `resources/views/livewire/opd/opd-callback-logs-list.blade.php`<br>`App\Livewire\Opd\OpdCallbackLogsList` | Livewire | `$events` | `page` | Default `->links()` | Migrasi ke Canonical Custom Pagination |
| 13 | Integrasi OPD (Data Recap) | `resources/views/livewire/opd/table-opd-data-recap.blade.php`<br>`App\Livewire\Opd\TableOpdDataRecap` | Livewire | `$records` | `page` | Legacy `pagination-links` | Standarisasi ke Canonical Custom Pagination |
| 14 | Verifikasi Tugas Surveyor | `resources/views/livewire/page/verifikasi/page-pembagian-tugas-verifikasi.blade.php`<br>`App\Livewire\Page\Verifikasi\PagePembagianTugasVerifikasi` | Livewire | `$paginatedSurveyors` | `page` | Default `->links()` | Migrasi ke Canonical Custom Pagination |
| 15 | Dashboard Data Modal | `resources/views/livewire/dashboard/dashboard-data-modal.blade.php`<br>`App\Livewire\Dashboard\DashboardDataModal` | Livewire (Modal) | `$records` | `page` | Legacy `pagination-links` | Standarisasi ke Canonical Custom Pagination |
| 16 | Top Surveyor Modal | `resources/views/livewire/dashboard/top-surveyor-modal.blade.php`<br>`App\Livewire\Dashboard\TopSurveyorModal` | Livewire (Modal) | `$surveyors` | `page` | Legacy `pagination-links` | Standarisasi ke Canonical Custom Pagination |
| 17 | Database Statistics | `resources/views/livewire/system/database/table-database-statistics.blade.php`<br>`App\Livewire\System\Database\TableDatabaseStatistics` | Livewire | `$tables` | `dbStatsPage` | Legacy `pagination-links` | Standarisasi ke Canonical Custom Pagination |
| 18 | Device Management | `resources/views/livewire/system/device-management/device-list.blade.php`<br>`App\Livewire\System\DeviceManagement\DeviceList` | Livewire | `$data` | `page` | Legacy `pagination-links` | Standarisasi ke Canonical Custom Pagination |
| 19 | Visitor Management | `resources/views/livewire/system/visitor-management/visitor-list.blade.php`<br>`App\Livewire\System\VisitorManagement\VisitorList` | Livewire | `$data` | `page` | Legacy `pagination-links` | Standarisasi ke Canonical Custom Pagination |
| 20 | Advanced Audit Trail | `resources/views/livewire/system/advanced-audit-trail.blade.php`<br>`App\Livewire\System\AdvancedAuditTrail` | Livewire | `$data` | `page` | Legacy `pagination-links` | Standarisasi ke Canonical Custom Pagination |
| 21 | Storage Center (Orphaned Files) | `resources/views/livewire/system/storage-center.blade.php`<br>`App\Livewire\System\StorageCenter` | Livewire (Tab) | `$orphanedFiles` | `page` | Legacy `pagination-links` | Standarisasi ke Canonical Custom Pagination |
| 22 | Storage Center (Unused Assets) | `resources/views/livewire/system/storage-center.blade.php`<br>`App\Livewire\System\StorageCenter` | Livewire (Tab) | `$unusedAssets` | `page` | Legacy `pagination-links` | Standarisasi ke Canonical Custom Pagination |
| 23 | Storage Center (Broken Links) | `resources/views/livewire/system/storage-center.blade.php`<br>`App\Livewire\System\StorageCenter` | Livewire (Tab) | `$brokenLinks` | `page` | Legacy `pagination-links` | Standarisasi ke Canonical Custom Pagination |
| 24 | Storage Center (Quarantined) | `resources/views/livewire/system/storage-center.blade.php`<br>`App\Livewire\System\StorageCenter` | Livewire (Tab) | `$quarantinedFiles` | `page` | Legacy `pagination-links` | Standarisasi ke Canonical Custom Pagination |
| 25 | Storage Temp Table | `resources/views/livewire/system/storage/table-storage-temp.blade.php`<br>`App\Livewire\System\Storage\TableStorageTemp` | Livewire | `$data` | `tempPage` | Legacy `pagination-links` | Standarisasi ke Canonical Custom Pagination |
| 26 | Storage Large Table | `resources/views/livewire/system/storage/table-storage-large.blade.php`<br>`App\Livewire\System\Storage\TableStorageLarge` | Livewire | `$data` | `largePage` | Legacy `pagination-links` | Standarisasi ke Canonical Custom Pagination |
| 27 | Storage Logs Table | `resources/views/livewire/system/storage/table-storage-logs.blade.php`<br>`App\Livewire\System\Storage\TableStorageLogs` | Livewire | `$data` | `logsPage` | Legacy `pagination-links` | Standarisasi ke Canonical Custom Pagination |
| 28 | Queue Monitor | `resources/views/livewire/system/queue-monitor.blade.php`<br>`App\Livewire\System\QueueMonitor` | Livewire | `$failedJobs` | `page` | Legacy `pagination-links` | Standarisasi ke Canonical Custom Pagination |
| 29 | Notification Center | `resources/views/livewire/system/notification-center.blade.php`<br>`App\Livewire\System\NotificationCenter` | Livewire | `$deliveryLogs` | `page` | Legacy `pagination-links` | Standarisasi ke Canonical Custom Pagination |
| 30 | IAM Audit Log List | `resources/views/livewire/system/iam/iam-audit-log-list.blade.php`<br>`App\Livewire\System\Iam\IamAuditLogList` | Livewire | `$data` | `page` | Default `->links()` | Migrasi ke Canonical Custom Pagination |
| 31 | IAM User Scope Manager | `resources/views/livewire/system/iam/iam-user-scope-manager.blade.php`<br>`App\Livewire\System\Iam\IamUserScopeManager` | Livewire | `$data` | `page` | Legacy `pagination-links` | Standarisasi ke Canonical Custom Pagination |
| 32 | IAM User Override Manager | `resources/views/livewire/system/iam/iam-user-override-manager.blade.php`<br>`App\Livewire\System\Iam\IamUserOverrideManager` | Livewire | `$users` | `page` | Default `->links()` | Migrasi ke Canonical Custom Pagination |
| 33 | IAM Role List | `resources/views/livewire/system/iam/iam-role-list.blade.php`<br>`App\Livewire\System\Iam\IamRoleList` | Livewire | `$data` | `page` | Default `->links()` | Migrasi ke Canonical Custom Pagination |
| 34 | IAM Permission List | `resources/views/livewire/system/iam/iam-permission-list.blade.php`<br>`App\Livewire\System\Iam\IamPermissionList` | Livewire | `$data` | `page` | Default `->links()` | Migrasi ke Canonical Custom Pagination |
| 35 | IAM Access Request List | `resources/views/livewire/system/iam/iam-access-request-list.blade.php`<br>`App\Livewire\System\Iam\IamAccessRequestList` | Livewire | `$data` | `page` | Legacy `pagination-links` | Standarisasi ke Canonical Custom Pagination |
| 36 | IAM Feature Flag List | `resources/views/livewire/system/iam/iam-feature-flag-list.blade.php`<br>`App\Livewire\System\Iam\IamFeatureFlagList` | Livewire | `$data` | `page` | Legacy `pagination-links` | Standarisasi ke Canonical Custom Pagination |
| 37 | Public Content: Artikel | `resources/views/livewire/system/public/article/article-index.blade.php`<br>`App\Livewire\System\Public\Article\ArticleIndex` | Livewire | `$articles` | `page` | Default `->links()` | Migrasi ke Canonical Custom Pagination |
| 38 | Public Content: Layanan | `resources/views/livewire/system/public/service/service-index.blade.php`<br>`App\Livewire\System\Public\Service\ServiceIndex` | Livewire | `$services` | `page` | Default `->links()` | Migrasi ke Canonical Custom Pagination |
| 39 | User Activity Log Page | `resources/views/livewire/system/audit/user-activity-log-page.blade.php`<br>`App\Livewire\System\Audit\UserActivityLogPage` | Livewire | `$data` | `page` | Legacy `pagination-links` | Standarisasi ke Canonical Custom Pagination |
| 40 | Cloud Storage Providers | `resources/views/livewire/system/cloud-storage/providers/provider-index.blade.php`<br>`App\Livewire\System\CloudStorage\Providers\ProviderIndex` | Livewire | `$data` | `page` | Legacy `pagination-links` | Standarisasi ke Canonical Custom Pagination |
| 41 | Cloud Storage Upload Queue | `resources/views/livewire/system/cloud-storage/monitoring/upload-queue-index.blade.php`<br>`App\Livewire\System\CloudStorage\Monitoring\UploadQueueIndex` | Livewire | `$data` | `page` | Legacy `pagination-links` | Standarisasi ke Canonical Custom Pagination |
| 42 | Form Dinamis: Service Index | `resources/views/livewire/system/dinamis-form/service/service-index.blade.php`<br>`App\Livewire\System\DinamisForm\Service\ServiceIndex` | Livewire | `$services` | `page` | Legacy `pagination-links` | Standarisasi ke Canonical Custom Pagination |
| 43 | Scheduler Monitor | `resources/views/livewire/system/scheduler-monitor.blade.php`<br>`App\Livewire\System\SchedulerMonitor` | Livewire | `$historyLogs` | `page` | Legacy `pagination-links` | Standarisasi ke Canonical Custom Pagination |
| 44 | Backup Center | `resources/views/livewire/system/backup-center.blade.php`<br>`App\Livewire\System\BackupCenter` | Livewire | `$data` | `page` | Legacy `pagination-links` | Standarisasi ke Canonical Custom Pagination |
| 45 | Security Center | `resources/views/livewire/system/security-center.blade.php`<br>`App\Livewire\System\SecurityCenter` | Livewire (Multi-Tab) | `$blacklists`<br>`$events`<br>`$active_sessions`<br>`$login_logs` | `blacklistPage`<br>`eventsPage`<br>`sessionsPage`<br>`loginLogsPage` | Inconsistent (`pagination-links` & `links()`) | Standarisasi seluruh 4 tab ke Canonical Custom Pagination |
| 46 | Access Key Management | `resources/views/livewire/system/access-key-management/access-key-list.blade.php`<br>`App\Livewire\System\AccessKeyManagement\AccessKeyList` | Livewire | `$data` | `page` | Legacy `pagination-links` | Standarisasi ke Canonical Custom Pagination |
