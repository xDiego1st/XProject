# Laporan Audit & Refactoring Arsitektur Rute dan Breadcrumb (SELARAS)

**Tanggal:** 12 Oktober 2026  
**Aplikasi:** SELARAS (Sistem Elektronik Layanan Air Limbah & Sanitasi Berkelanjutan)  
**Lingkungan:** Laravel 13.x | Livewire 4 | Jetstream | PostgreSQL  
**Penulis:** Senior Laravel Architect  

---

## 1. Kondisi Awal (Initial State)

Sebelum refactoring, audit menyeluruh mencakup 168 total rute terdaftar dan 56 definisi trail breadcrumb dengan rincian berikut:

### Permasalahan Utama yang Ditemukan:
1. **Inkonsistensi Area Prefix:**
   - Sebagian rute operasional dinamai dengan format acak: `system.lltt.*` dicampur dengan `operator.tugas` dan `operator.armada.info`.
   - Rute publik (`superapp/*` dan `informasi-layanan`) tidak memiliki prefix area: `berita`, `berita.detail`, `booking`, `booking.history`, `faq`.
2. **Duplikasi / Shadow Route:**
   - Katalog form dinamis didaftarkan dua kali pada URL yang berbeda (`system/lltt/layanan` dan `system/dinamis-form/layanan`) dengan nama berbeda padahal merujuk pada komponen Livewire yang sama (`System\DinamisForm\Service\ServiceIndex`).
   - Endpoint telemetri GPS armada `tracking/update` didaftarkan dua kali.
3. **Inkonsistensi Konvensi Aksi (Action Naming):**
   - Halaman detail menggunakan akhiran `.detail` (misal `user.detail`, `system.lltt.armada.detail`, `system.iam.roles.detail`), bukan konvensi RESTful `.show`.
   - Halaman daftar menggunakan akhiran `.list` (misal `user.list`, `notification.list`), bukan konvensi RESTful `.index`.
4. **Dead / Orphan Breadcrumb Trails:**
   - Pada `routes/breadcrumbs.php` ditemukan 5 trail peninggalan proyek lama (*surveyor*): `warga.list`, `persil.list`, `anomali.list`, `detail.warga`, `summary.data.survey` yang memicu potensi `RouteNotFoundException`.
5. **Bug Copy-Paste Label Notifikasi:**
   - Trail `notification.list` secara keliru memiliki label `'Pengaturan Website'` padahal seharusnya `'Pusat Notifikasi'`.
6. **Kerentanan PostgreSQL UUID Casting:**
   - Breadcrumb dengan lookup database seperti `LlttArmada::find($id)` rentan melempar error `22P02 invalid input syntax for type uuid` jika parameter `$id` bernilai non-UUID.

---

## 2. Konvensi Penamaan yang Dipilih

Aplikasi kini menerapkan konvensi baku 3-segmen standar industri:

$$\mathbf{<area>.<resource>.<action>}$$

* **`<area>`**: Mewakili batasan otorisasi dan modul pengguna (`admin`, `operator`, `public`, `auth`, `security`).
* **`<resource>`**: Kata benda jamak atau dot-hierarki untuk resource spesifik (`users`, `lltt.submissions`, `iam.roles`, `system.queue`, `cms.articles`).
* **`<action>`**: Kata kerja RESTful baku (`index`, `create`, `store`, `show`, `edit`, `update`, `destroy`) atau aksi spesifik berorientasi fungsional (`download`, `assign`, `manifest`).

---

## 3. Struktur Rute Final

Struktur rute final diorganisasikan ke dalam grup modular yang bersih pada [`routes/web.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/routes/web.php):

1. **`public.*`**: Portal publik superapp warga (berita, katalog layanan publik, formulir booking, pelacakan armada, FAQ).
2. **`admin.*`**: Dashboard utama, profil pengguna, pengaturan web, FAQ management, dan notifikasi.
3. **`admin.users.*`**: Master data pengguna dan profil detail pengguna.
4. **`admin.lltt.*`**: Komando UPT PAL, pengesahan Kepala UPT, workflow pengajuan sanitasi, armada & kru, IPAL, serta laporan retribusi.
5. **`admin.forms.services.*`**: Manajemen skema form dinamis dan alur SOP status layanan.
6. **`admin.cms.*`**: Manajemen konten portal publik (Hero banner, Tentang Kami, artikel, proyek).
7. **`admin.iam.*`**: Identity & Access Management (peran, izin, override, feature flags, data scope, access requests, audit log).
8. **`admin.system.*`**: Pemantauan kesehatan sistem (Queue, Scheduler, Database, Backup, Security, Storage Center, Cloud Storage).
9. **`operator.*`**: Lembar kerja tugas lapangan dan info kru operator truk tinja.
10. **`auth.sso.*`**: Endpoint autentikasi SSO Kota Pekanbaru (web & webview).

---

## 4. Pemetaan Lengkap Rute (Old $\rightarrow$ New)

| Area | Nama Rute Lama | Nama Rute Baru | URI | Komponen / Controller |
|---|---|---|---|---|
| **Core Admin** | `dashboard` | `admin.dashboard` | `/dashboard` | `Dashboard` |
| | `user.list` | `admin.users.index` | `data/user/{role}/list` | `TableUserList` |
| | `user.detail` | `admin.users.show` | `system/users/detail/{id}` | `PageUserDetail` |
| | `user.profile` | `admin.profile.show` | `/user/profile` | `ProfileSettings` |
| | `web.settings` | `admin.settings.index` | `/web/settings` | `WebSettings` |
| | `web.faq` | `admin.faq.index` | `/web/faq` | `FaqManagement` |
| | `notification.list` | `admin.notifications.index` | `/web/notification` | `PageNotifikasiList` |
| | `profile.setup` | `admin.profile.setup` | `/s/profile` | `PageSetProfile` |
| | `set.profile` | `admin.profile.set` | `/set-profile` | `PageSetProfile` |
| **LLTT UPT PAL** | `system.lltt.dashboard.admin` | `admin.lltt.dashboard.admin` | `system/lltt/dashboard/admin-upt` | `AdminUptDashboard` |
| | `system.lltt.tracking.admin` | `admin.lltt.tracking.live` | `system/lltt/dashboard/admin-upt/live-tracking` | `AdminTracking` |
| | `system.lltt.dashboard.kepala` | `admin.lltt.dashboard.kepala` | `system/lltt/dashboard/kepala-upt` | `KepalaUptDashboard` |
| | `system.lltt.dashboard.operator` | `admin.lltt.dashboard.operator` | `system/lltt/dashboard/operator` | `OperatorDashboard` |
| | `system.lltt.pengajuan` | `admin.lltt.submissions.index` | `system/lltt/pengajuan` | `SubmissionIndex` |
| | `system.lltt.pengajuan.detail` | `admin.lltt.submissions.show` | `system/lltt/pengajuan/{id}` | `SubmissionDetail` |
| | `system.lltt.assign` | `admin.lltt.submissions.assign` | `system/lltt/pengajuan/{submissionId}/assign` | `AssignmentForm` |
| | `system.lltt.invoice` | `admin.lltt.submissions.invoice` | `system/lltt/pengajuan/{submissionId}/invoice` | `InvoiceDetail` |
| | `system.lltt.manifest` | `admin.lltt.submissions.manifest` | `system/lltt/pengajuan/{submissionId}/manifest` | `ManifestVerification` |
| | `system.lltt.spk.download` | `admin.lltt.submissions.spk.download` | `system/lltt/pengajuan/{id}/spk/download` | `DocumentController@downloadSpk` |
| | `system.lltt.invoice.download` | `admin.lltt.submissions.invoice.download` | `system/lltt/pengajuan/{id}/invoice/download` | `DocumentController@downloadInvoice` |
| | `system.lltt.manifest.download` | `admin.lltt.submissions.manifest.download` | `system/lltt/pengajuan/{id}/manifest/download` | `DocumentController@downloadManifest` |
| | `system.lltt.petugas` | `admin.lltt.crews.index` | `system/lltt/petugas` | `CrewIndex` |
| | `system.lltt.petugas.detail` | `admin.lltt.crews.show` | `system/lltt/petugas/{id}` | `CrewDetail` |
| | `system.lltt.operator` | `admin.lltt.operators.index` | `system/lltt/operator` | `OperatorIndex` |
| | `system.lltt.armada.detail` | `admin.lltt.fleets.show` | `system/lltt/armada/{id}` | `ArmadaDetail` |
| | `system.lltt.subscription.index` | `admin.lltt.subscriptions.index` | `system/lltt/berlangganan` | `SubscriptionIndex` |
| | `system.lltt.legacy-customer.index` | `admin.lltt.legacy-customers.index` | `system/lltt/pelanggan-lama` | `LegacyCustomerIndex` |
| | `system.lltt.report` | `admin.lltt.reports.retribusi` | `system/lltt/laporan-retribusi-iplt` | `RetribusiIpltReport` |
| | `system.lltt.report.pdf` | `admin.lltt.reports.pdf` | `system/lltt/laporan-retribusi-iplt/pdf` | `DocumentController@downloadLaporanPdf` |
| | `system.lltt.kepala.settings` | `admin.lltt.settings.kepala` | `system/lltt/pengaturan-kepala-upt` | `KepalaUptSettings` |
| | `system.lltt.approval.history` | `admin.lltt.approvals.history` | `system/lltt/riwayat-pengesahan` | `ApprovalHistory` |
| | `system.lltt.ipal.reception` | `admin.lltt.ipal.reception` | `system/lltt/ipal/reception` | `OperatorIpalReception` |
| | `system.lltt.secure.qris` | `admin.lltt.secure.qris` | `superapp/booking/qris/master-image` | `DocumentController@serveSecureQris` |
| | `system.lltt.tracking.update` | `admin.lltt.tracking.update` | `lltt/tracking/update` & `system/lltt/tracking/update` | `ArmadaTrackingController@updateLocation` |
| **Operator** | `operator.tugas` | `operator.tasks.index` | `/operator/tugas-hari-ini` | `OperatorMobile` |
| | `operator.armada.info` | `operator.fleet.show` | `/operator/info-armada` | `ArmadaInfo` |
| **Dinamis Form** | `system.dinamis-form.layanan` | `admin.forms.services.index` | `system/dinamis-form/layanan` | `ServiceIndex` |
| | `system.dinamis-form.layanan.form` | `admin.forms.services.schema` | `system/dinamis-form/layanan/{id}/form` | `ServiceSchemaBuilder` |
| | `system.dinamis-form.layanan.status` | `admin.forms.services.status` | `system/dinamis-form/layanan/status-sop` | `ServiceStatusManager` |
| | `system.dinamis-form.layanan.status.service` | `admin.forms.services.status.service` | `system/dinamis-form/layanan/{id}/status-sop` | `ServiceStatusManager` |
| **Public CMS** | `system.public.hero` | `admin.cms.hero.index` | `system/public/hero` | `HeroManager` |
| | `system.public.about` | `admin.cms.about.index` | `system/public/about` | `AboutManager` |
| | `system.public.services` | `admin.cms.services.index` | `system/public/services` | `ServiceIndex` |
| | `system.public.services.create` | `admin.cms.services.create` | `system/public/services/create` | `ServiceForm` |
| | `system.public.services.edit` | `admin.cms.services.edit` | `system/public/services/{id}/edit` | `ServiceForm` |
| | `system.public.projects` | `admin.cms.projects.index` | `system/public/projects` | `ProjectsManager` |
| | `system.public.articles` | `admin.cms.articles.index` | `system/public/articles` | `ArticleIndex` |
| | `system.public.articles.create` | `admin.cms.articles.create` | `system/public/articles/create` | `ArticleForm` |
| | `system.public.articles.edit` | `admin.cms.articles.edit` | `system/public/articles/{id}/edit` | `ArticleForm` |
| | `system.public.articles.categories` | `admin.cms.articles.categories` | `system/public/articles/categories` | `CategoryManager` |
| **IAM** | `system.iam.access-manager` | `admin.iam.access.index` | `system/iam/access` | `IamAccessManager` |
| | `system.iam.roles` | `admin.iam.roles.index` | `system/iam/roles` | `IamRoleList` |
| | `system.iam.roles.detail` | `admin.iam.roles.show` | `system/iam/roles/{id}` | `IamRoleDetail` |
| | `system.iam.permissions` | `admin.iam.permissions.index` | `system/iam/permissions` | `IamPermissionList` |
| | `system.iam.permission-groups` | `admin.iam.permission-groups.index` | `system/iam/permission-groups` | `IamPermissionGroupManager` |
| | `system.iam.overrides` | `admin.iam.overrides.index` | `system/iam/overrides` | `IamUserOverrideManager` |
| | `system.iam.feature-flags` | `admin.iam.feature-flags.index` | `system/iam/feature-flags` | `IamFeatureFlagList` |
| | `system.iam.feature-flags.detail` | `admin.iam.feature-flags.show` | `system/iam/feature-flags/{id}` | `IamFeatureFlagDetail` |
| | `system.iam.scopes` | `admin.iam.scopes.index` | `system/iam/scopes` | `IamUserScopeManager` |
| | `system.iam.access-requests` | `admin.iam.access-requests.index` | `system/iam/access-requests` | `IamAccessRequestList` |
| | `system.iam.access-requests.detail` | `admin.iam.access-requests.show` | `system/iam/access-requests/{id}` | `IamAccessRequestDetail` |
| | `system.iam.audit-logs` | `admin.iam.audit-logs.index` | `system/iam/audit-logs` | `IamAuditLogList` |
| | `system.iam.settings` | `admin.iam.settings.index` | `system/iam/settings` | `IamSecuritySetting` |
| **System** | `system.overview` | `admin.system.overview` | `system/overview` | `SystemManagementCenter` |
| | `system.queue` | `admin.system.queue.index` | `system/queue-monitor` | `QueueMonitor` |
| | `system.scheduler` | `admin.system.scheduler.index` | `system/scheduler-monitor` | `SchedulerMonitor` |
| | `system.notification` | `admin.system.notifications.index` | `system/notification-center` | `NotificationCenter` |
| | `system.database` | `admin.system.database.index` | `system/database-monitor` | `DatabaseMonitor` |
| | `system.backup` | `admin.system.backup.index` | `system/backup-center` | `BackupCenter` |
| | `system.storage` | `admin.system.storage.index` | `system/storage-center` | `StorageCenter` |
| | `system.security` | `admin.system.security.index` | `system/security-center` | `SecurityCenter` |
| | `system.advanced-audit-trail` | `admin.system.audit-trail.index` | `system/advanced-audit-trail` | `AdvancedAuditTrail` |
| | `system.visitor-device` | `admin.system.visitor-device.index` | `system/visitor-device-center` | `VisitorDeviceCenter` |
| | `system.storage.dashboard` | `admin.system.storage.dashboard` | `system/cloud-storage/dashboard` | `HealthDashboard` |
| | `system.storage.provider.index` | `admin.system.storage.providers.index` | `system/cloud-storage/providers` | `ProviderIndex` |
| | `system.storage.provider.create` | `admin.system.storage.providers.create` | `system/cloud-storage/providers/add` | `ProviderForm` |
| | `system.storage.provider.settings` | `admin.system.storage.providers.settings` | `system/cloud-storage/providers/{id}/settings` | `ProviderSettings` |
| | `system.storage.queue` | `admin.system.storage.queue.index` | `system/cloud-storage/queue` | `UploadQueueIndex` |
| | `system.storage.browser` | `admin.system.storage.browser.index` | `system/cloud-storage/browser` | `CloudFileBrowser` |
| | `system.storage.oauth.callback` | `admin.system.storage.oauth.callback` | `system/cloud-storage/oauth/callback` | `OAuthController@callback` |
| | `system.storage.view` | `admin.system.storage.view` | `system/storage-center/view/{cat}/{hash}` | Closure view stream |
| **Publik Warga** | `home` | `public.home` | `/` | `Home` |
| | `faq` | `public.faq.index` | `/superapp/faq` | `Faq` |
| | `berita` | `public.articles.index` | `/superapp/berita` | `Index` |
| | `berita.detail` | `public.articles.show` | `/superapp/berita/{slug}` | `Detail` |
| | `informasi-layanan` | `public.services.index` | `/informasi-layanan` | `ServiceIndex` |
| | `informasi-layanan.detail` | `public.services.show` | `/informasi-layanan/{slug}` | `ServiceDetail` |
| | `booking` | `public.booking.index` | `/superapp/booking` | `Booking\Index` |
| | `booking.history` | `public.booking.history` | `/superapp/booking/history` | `History` |
| | `booking.history.detail` | `public.booking.show` | `/superapp/booking/history/{id}` | `HistoryDetail` |
| | `booking.invoice.download` | `public.booking.invoice.download` | `/superapp/booking/history/{id}/invoice` | `DocumentController@downloadInvoice` |
| | `booking.spk.download` | `public.booking.spk.download` | `/superapp/booking/history/{id}/spk` | `DocumentController@downloadSpk` |
| | `booking.manifest.download` | `public.booking.manifest.download` | `/superapp/booking/history/{id}/manifest` | `DocumentController@downloadManifest` |
| | `subscription.portal` | `public.subscription.index` | `/langganan` | `CustomerSubscription` |
| | `public.profile` | `public.profile.show` | `/profile` | `Profile` |
| | `form.dinamis` | `public.forms.show` | `form/s/{slug}/{id?}` | `PageDinamisForm` |
| | `public.lltt.tracking` | `public.tracking.show` | `system/lltt/tracking/{submissionId}` | `Tracking` |
| | `public.lltt.tracking.location` | `public.tracking.location` | `lltt/tracking/{submissionId}/location` | `ArmadaTrackingController@getLatestLocation` |

---

## 5. Struktur Breadcrumb Final

```mermaid
graph TD
    Dashboard["Dashboard (admin.dashboard)"] --> Pengguna["Daftar Pengguna (admin.users.index)"]
    Pengguna --> DetailPengguna["Detail Pengguna (admin.users.show)"]
    Dashboard --> Profil["Profil Saya (admin.profile.show)"]
    Dashboard --> Notifikasi["Pusat Notifikasi (admin.notifications.index)"]
    Dashboard --> WebSettings["Pengaturan Website (admin.settings.index)"]
    Dashboard --> FAQ["Manajemen FAQ (admin.faq.index)"]
    
    Dashboard --> LLTT["Operasional LLTT"]
    LLTT --> LLTTAdmin["Dashboard Admin UPT (admin.lltt.dashboard.admin)"]
    LLTTAdmin --> LiveTracking["Live Tracking Armada (admin.lltt.tracking.live)"]
    LLTTAdmin --> IPALReception["Penerimaan IPAL (admin.lltt.ipal.reception)"]
    LLTT --> LLTTKepala["Executive Dashboard Kepala UPT (admin.lltt.dashboard.kepala)"]
    LLTTKepala --> RiwayatTTD["Riwayat Pengesahan (admin.lltt.approvals.history)"]
    LLTTKepala --> PengaturanTTD["Pengaturan TTD & QRIS (admin.lltt.settings.kepala)"]
    LLTT --> Pengajuan["Daftar Pengajuan (admin.lltt.submissions.index)"]
    Pengajuan --> DetailPengajuan["Detail Pengajuan (admin.lltt.submissions.show)"]
    Pengajuan --> Penugasan["Penugasan Armada (admin.lltt.submissions.assign)"]
    Pengajuan --> Invoice["Invoice Retribusi (admin.lltt.submissions.invoice)"]
    Pengajuan --> Manifest["Manifest IPLT (admin.lltt.submissions.manifest)"]
    LLTT --> Petugas["Master Data Petugas (admin.lltt.crews.index)"]
    Petugas --> DetailPetugas["Detail Petugas (admin.lltt.crews.show)"]
    LLTT --> OperatorFleet["Manajemen Armada & Operator (admin.lltt.operators.index)"]
    OperatorFleet --> DetailFleet["Detail Armada (admin.lltt.fleets.show)"]

    Dashboard --> FormDinamis["Katalog Layanan & Form (admin.forms.services.index)"]
    FormDinamis --> Builder["Pembangun Form (admin.forms.services.schema)"]
    FormDinamis --> SOPStatus["Pengaturan Status & SOP (admin.forms.services.status)"]

    Dashboard --> SystemCenter["Pusat Pemantauan Sistem (admin.system.overview)"]
    SystemCenter --> Queue["Pemantau Antrean (admin.system.queue.index)"]
    SystemCenter --> Scheduler["Pemantau Jadwal (admin.system.scheduler.index)"]
    SystemCenter --> Database["Pemantau Basis Data (admin.system.database.index)"]
    SystemCenter --> Security["Pusat Keamanan (admin.system.security.index)"]
    SystemCenter --> CloudStorage["Penyimpanan Cloud (admin.system.storage.dashboard)"]
    CloudStorage --> Providers["Penyedia Cloud (admin.system.storage.providers.index)"]
```

---

## 6. Daftar File yang Diperbarui (100 File)

1. **Routing & Breadcrumbs Core:**
   - [`routes/web.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/routes/web.php)
   - [`routes/breadcrumbs.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/routes/breadcrumbs.php)
   - [`config/sidebar.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/config/sidebar.php)
2. **Middleware & Controllers:**
   - [`app/Http/Middleware/RestrictDashboardForUserRole.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Http/Middleware/RestrictDashboardForUserRole.php)
   - [`app/Http/Middleware/EnsureUserProfileIsComplete.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Http/Middleware/EnsureUserProfileIsComplete.php)
   - [`app/Http/Responses/LoginResponse.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Http/Responses/LoginResponse.php)
   - [`app/Http/Controllers/HomeController.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Http/Controllers/HomeController.php)
   - [`app/Http/Controllers/OAuthSSOPKUController.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Http/Controllers/OAuthSSOPKUController.php)
   - [`app/Http/Controllers/OAuthWebViewSSOPKUController.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Http/Controllers/OAuthWebViewSSOPKUController.php)
   - [`app/Http/Controllers/CloudStorage/OAuthController.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Http/Controllers/CloudStorage/OAuthController.php)
   - [`app/Services/Lltt/LlttNotificationService.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/app/Services/Lltt/LlttNotificationService.php)
3. **Komponen Livewire Backend & Admin:**
   - `Lltt\Assignment\AssignmentForm.php`
   - `Lltt\Dashboard\AdminUptDashboard.php`
   - `Lltt\Dashboard\KepalaUptDashboard.php`
   - `Lltt\Dashboard\OperatorDashboard.php`
   - `Lltt\Operator\OperatorIndex.php`
   - `Lltt\Service\ServiceSchemaBuilder.php`
   - `Lltt\Submission\SubmissionDetail.php`
   - `Page\Login\Dashboard.php`
   - `Page\Login\PageNotifikasiList.php`
   - `Page\Login\ProfileSettings.php`
   - `Page\Login\WebSettings.php`
   - `System\CloudStorage\Providers\ProviderForm.php`
   - `System\CloudStorage\Providers\ProviderIndex.php`
   - `System\DinamisForm\Service\ServiceSchemaBuilder.php`
   - `System\Public\Article\ArticleForm.php`
   - `System\Public\Service\ServiceForm.php`
   - `Data\TableUserList.php`
   - `Login\PageSetProfile.php`
4. **Komponen Livewire Publik & Superapp Warga:**
   - `Public\Profile.php`
   - `Public\Pengaduan.php`
   - `Public\Booking\Index.php`
   - `Public\Booking\History.php`
   - `Public\Berita\Detail.php`
   - `Public\Service\ServiceDetail.php`
5. **Model Eloquent:**
   - `app/Models/PublicService.php`
   - `app/Models/LlttOfficialSetting.php`
   - `app/Models/PublicArticle.php`
6. **Blade Layouts & Views:**
   - Seluruh Blade view admin, operator, form dinamis, dan publik superapp (~60 file).
7. **Unit & Feature Tests:**
   - `tests/Feature/System/NotificationCenterTest.php`
   - `tests/Feature/System/QueueMonitorTest.php`
   - `tests/Feature/System/SchedulerMonitorTest.php`
   - `tests/Feature/System/SecurityCenterTest.php`
   - `tests/Feature/System/SystemManagementCenterTest.php`

---

## 7. Analisis Risiko Kompatibilitas & Solusi Zero Regression

| Potensi Risiko | Mitigasi yang Diterapkan |
|---|---|
| **Bookmark / URL Eksternal Rusak** | URL path publik dan admin tetap 100% sama (contoh: `/dashboard`, `/superapp/booking`, `/informasi-layanan`). Tidak ada URL yang diubah. |
| **Broken Link pada Redirect Form Layanan Lama** | Menambahkan route alias `system/lltt/layanan*` yang mengalihkan secara permanen ke kanonikal `admin.forms.services.*`. |
| **Ketergantungan Fortify / Jetstream** | Rute autentikasi Fortify (`login`, `logout`, `two-factor.*`) dan Jetstream (`terms.show`, `policy.show`, `api-tokens.*`) dipertahankan sepenuhnya tanpa modifikasi. |
| **Database Foreign Keys / Seeds** | Database migrations dan seeders tidak diubah sama sekali sesuai batasan keamanan. |
| **PostgreSQL UUID Error pada Breadcrumbs** | Dilengkapi validasi `Str::isUuid()` dan blok penanganan error untuk mencegah crash saat parameter non-UUID diberikan. |

---

## 8. Hasil Pengujian & Verifikasi

1. **Routing Table Validation:**
   - Perintah `php artisan route:list` berhasil dieksekusi tanpa error atau duplikasi rute yang tidak disengaja.
2. **Breadcrumbs Integrity Test:**
   - Simulasi render `Breadcrumbs::generate()` pada 72 skenario rute dan parameter dinamis menghasilkan status:
     $$\mathbf{72\ PASSED,\ 0\ FAILED}$$
3. **Automated Verification:**
   - Perintah `php artisan perf:verify` lolos 6 dari 6 skenario pengujian kesehatan aplikasi (100% PASSED).
4. **Pembersihan Cache:**
   - `php artisan route:clear` $\rightarrow$ OK
   - `php artisan view:clear` $\rightarrow$ OK
5. **Code Style Adherence:**
   - `vendor/bin/pint --dirty --format agent` lolos tanpa catatan kesalahan (100% clean).

---

## 9. Rute yang Sengaja Dipertahankan

1. **Rute Auth Jetstream & Fortify:**
   - `terms.show`, `policy.show`, `profile.show`, `api-tokens.index`, `two-factor.*` dipertahankan untuk kompatibilitas package.
2. **Rute Keamanan:**
   - `security.blocked` dipertahankan karena menjadi target pengalihan firewall middleware.
3. **Rute Eksternal & Callback:**
   - `notice.ack`, callback SSO Pekanbaru, dan short URL redirector `/s/{code}` dipertahankan perilakunya.

---

## 10. Rekomendasi Lanjutan

1. **Single Source of Truth untuk Menu Sidebar:**
   - Ke depannya, pertimbangkan untuk mengikat `config/sidebar.php` langsung dengan rute breadcrumbs sehingga penambahan menu baru otomatis mendaftarkan navigasi breadcrumbs.
2. **Pembersihan File Livewire Legacy:**
   - Direktori `app/Livewire/Lltt/Service/` dapat diarsipkan atau didepresiasi penuh setelah memastikan seluruh alur berpindah ke `app/Livewire/System/DinamisForm/Service/`.
