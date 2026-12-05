# Role, Permission, Precedence & Navigasi `ADMIN-OPD`

> **Dokumen:** `docs/modules/admin-opd/ROLE_AND_PERMISSION.md`  
> **Lingkup:** Definisi role `ADMIN-OPD` di IAM Center (`/system/iam/roles` & `/system/iam/access`), katalog permission granular, aturan presedensi multi-role, matriks rute backend, dan struktur navigasi sidebar `ADMIN-OPD`.

---

## 1. Definisi Role Baru: `ADMIN-OPD`

Role `ADMIN-OPD` ditambahkan langsung ke sistem IAM existing (`roles`, `iam_role_metadata`, `permissions`, `role_has_permissions`, `iam_permission_groups`, `iam_role_menu_permissions`) melalui seeder aditif `AdminOpdRoleAndPermissionSeeder` (tanpa pernah menyentuh tabel `users` maupun password existing).

### 1.1 Metadata Role di `roles` & `iam_role_metadata`

| Field | Nilai Target | Alasan Arsitektural (Berdasarkan Audit Aktual) |
|---|---|---|
| `roles.name` | **`ADMIN-OPD`** | Konvensi uppercase kebab-case identik dengan `SUPER-ADMIN`, `ADMIN-KECAMATAN`, `ADMIN-KELURAHAN`. |
| `roles.guard_name` | `web` | Guard standar seluruh role admin SIDAK. |
| `roles.level` & `iam_role_metadata.level` | **`3`** | **KRITIS:** Audit membuktikan `SecurityCenterPolicy`, `AuditTrailPolicy`, `MaintenancePolicy`, `ScheduledTaskLogPolicy`, `SystemSettingPolicy`, `ProviderIndex`, `VisitorDeviceCenter`, dan `DeviceList` masih memakai guard `highestRoleLevel() >= 4`. Menempatkan `ADMIN-OPD` pada `level = 3` (lateral fungsional, bukan hierarki wilayah) memastikan **zero privilege escalation** ke modul sistem/keamanan bahkan sebelum seluruh policy lama direfaktor! |
| `iam_role_metadata.display_name` | `Administrator Data OPD` | Nama tampil ramah di IAM Center & Manajemen Pengguna. |
| `iam_role_metadata.description` | `Pengelola mandiri dataset, integrasi API/Excel, analytics studio, dan peta matching untuk satu instansi OPD berdasarkan pd_asal.` | Penjelasan lingkup kewenangan di `/system/iam/roles`. |
| `iam_role_metadata.is_system` | `true` | Melindungi role agar tidak terhapus tidak sengaja melalui `IamRoleList::deleteRole()`. |
| `iam_role_metadata.color` | `indigo` | Pembeda visual jelas di badge profil & daftar user. |
| `iam_role_metadata.icon` | `ni ni-briefcase` | Ikon Nioicon standar DashLite. |

> [!CAUTION]
> **Pembersihan Legacy `ADMIN-INTEGRASI-OPD`:** Audit menemukan role mati `ADMIN-INTEGRASI-OPD` tertulis di `Dashboard.php:50`, `OpdDashboard.php:259`, `OpdNikInspector.php:300`, dan `OpdDataSourcePolicy.php:15,20,65`. Seluruh referensi tersebut **WAJIB diganti** ke mekanisme permission + `ADMIN-OPD` + `OpdScopeResolverService` agar tidak ada celah otorisasi ganda.

---

## 2. Katalog Permission Granular (`permissions` + `iam_permission_groups`)

Seluruh permission mengikuti konvensi penamaan `module.resource.action` yang sudah berjalan di `db_sidak` (76 permission eksisting) dan langsung didaftarkan ke `IamPermissionGroup::syncDefaultGroupsAndItems()` agar dapat dikelola dari `/system/iam/access`.

### 2.1 Grup Permission Baru & Perluasan Grup Eksisting

| Grup (`iam_permission_groups.name`) | Nama Permission (`permissions.name`) | Default `ADMIN-OPD` | Default `SUPER-ADMIN` | Default `WALIKOTA` | Cakupan Aksi Backend |
|---|---|---:|---:|---:|---|
| `opd_integration` *(Existing — Diperluas)* | `opd.sources.view_own` | ✅ | ✅ | ❌ | Melihat kartu instansi & daftar dataset milik OPD sendiri di `/opd/sources` |
| `opd_integration` | `opd.sources.manage_own` | ✅ | ✅ | ❌ | Mengelola konfigurasi API, token, schedule, & koneksi dataset milik OPD sendiri (tidak bisa membuat/edit/hapus master OPD) |
| `opd_integration` | `opd.datasets.view_own` | ✅ | ✅ | ❌ | Melihat skema, field, dan statistik dataset milik OPD sendiri |
| `opd_integration` | `opd.datasets.manage_own` | ✅ | ✅ | ❌ | Kewenangan penuh siklus hidup dataset milik OPD sendiri (D4): buat baru, ubah skema/mapping field & NIK, atur sensitivitas/GIS (dengan pagar `top_secret` dilarang GIS), reset data, & hapus cascade permanen terkonfirmasi |
| `opd_integration` | `opd.import.execute_own` | ✅ | ✅ | ❌ | Mengimpor file Excel/CSV ke dataset milik OPD sendiri di `/opd/import` |
| `opd_integration` | `opd.recap.view_own` | ✅ | ✅ | ❌ | Melihat rekap, riwayat batch, dan mengekspor dataset milik OPD sendiri di `/opd/recap` |
| `opd_integration` | `opd.sync.execute_own` | ✅ | ✅ | ❌ | Menjalankan sinkronisasi manual/retry/test koneksi API khusus dataset milik OPD sendiri |
| `opd_integration` | `opd.nik_inspection.view_own` | ✅ | ✅ | ❌ | Menggunakan fitur *Cari & Inspeksi NIK Warga* terbatas pada hasil kecocokan dataset OPD sendiri (+ Reveal ter-audit) |
| `opd_integration` | `opd.master.manage` *(Baru, pisahkan dari dataset)* | ❌ | ✅ | ❌ | Membuat/mengedit/menghapus instansi master OPD (`opds`), mengubah `opds.pd_asal`, & *Safe Cascade Delete* OPD |
| `analytics_studio` *(Grup Baru, `sort_order: 14`)* | `analytics.studio.view_own` | ✅ | ✅ | ❌ | Mengakses `/analytics/studio` (*Guided Wizard 7-Langkah*) terbatas pada dataset OPD sendiri |
| `analytics_studio` | `analytics.indicators.manage_own` | ✅ | ✅ | ❌ | Membuat, mengedit, preview, dan menghapus indikator & Map Layer/Filter milik OPD sendiri |
| `analytics_studio` | `analytics.visualizations.manage_own` | ✅ | ✅ | ❌ | Membuat, mengedit, dan menghapus grafik/visualisasi dari indikator milik OPD sendiri |
| `analytics_studio` | `analytics.dashboard.manage_own` | ✅ | ✅ | ❌ | Mengatur susunan card KPI & grafik pada dashboard milik OPD sendiri |
| `analytics_studio` | `analytics.dashboard.publish_own` | ✅ | ✅ | ❌ | Memublikasikan / menarik publikasi (`draft`/`published`/`archived`) widget milik OPD sendiri ke *Executive Intelligence* secara mandiri (D5) |
| `analytics_studio` | `analytics.executive.view_own` | ✅ | ✅ | ❌ | Membuka `/executive-intelligence` dalam mode ter-scope OPD sendiri (+ benchmark agregat kota read-only per D6) |
| `analytics_studio` | `analytics.executive.view_global` | ❌ | ✅ | ✅ | Membuka `/executive-intelligence` dalam mode konsolidasi lintas OPD (Wali Kota / Eksekutif) |
| `kependudukan_map` *(Existing — Diperluas)* | `gis.population.view_matched_own` | ✅ | ✅ | ❌ | Melihat peta `/kependudukan` khusus titik survei yang cocok valid dengan dataset OPD sendiri |
| `kependudukan_map` | `gis.opd_integration.view_own` | ✅ | ✅ | ❌ | Melihat *Tab Integrasi OPD* pada Detail Modal Block Rumah khusus dataset milik OPD sendiri |
| `kependudukan_map` *(Existing)* | `kependudukan.map.view` | ✅ *(via scope `opd_matched`)* | ✅ | ✅ | Akses dasar kanvas peta MapLibre `/kependudukan` |
| `kependudukan_map` *(Existing)* | `kependudukan.detail.view` | ✅ *(restricted & masked)* | ✅ | ✅ | Membuka Detail Modal Block Data Rumah hanya untuk survei yang cocok dengan OPD sendiri |
| `kependudukan_map` *(Existing)* | `kependudukan.search.use` | ✅ *(scoped to matched)* | ✅ | ✅ | Mencari di peta terbatas pada survei yang cocok dengan dataset OPD sendiri |
| `kependudukan_map` *(Existing)* | `map-blocks.view` | ✅ *(read-only overlay)* | ✅ | ✅ | Melihat layer polygon blok sebagai konteks spasial (tanpa create/update/delete) |
| `dashboard` & `account_settings` *(Existing)* | `dashboard.view`, `menu.dashboard`, `notifications.view`, `menu.notification`, `profile.view`, `profile.update` | ✅ | ✅ | ✅ | Akses Dashboard Utama (OPD Dashboard), Notifikasi, Log Aktivitas sendiri, dan Profil |

### 2.2 Permission yang DILARANG KERAS Diberikan ke `ADMIN-OPD` (Default Deny)
- Seluruh grup `iam_center` (`iam.view`, `iam.manage`, `menu.iam_center`)
- Seluruh grup `user_management` (`user.view`, `user.create`, `user.update`, `user.delete`, `user.reset_password`, `user.reset_2fa`, `user.force_logout`)
- Seluruh grup `system_infrastructure` (`menu.system_center`, `menu.cloud_storage_center`, `menu.web_settings`)
- Seluruh grup `surveys` (`forms.view`, `forms.manage`, `formanswer.*`)
- Seluruh `population_hub` (`population.view.unmasked`, `population.export.unmasked`)
- `opd.master.manage`, `opd.create`, `opd.delete`, `opd.view.top_secret` *(kecuali akun `ADMIN-OPD` milik instansi bertanda `is_top_secret = true` seperti DP3A yang hanya bisa melihat dataset miliknya sendiri setelah verifikasi tambahan)*
- Seluruh aksi mutasi peta (`kependudukan.survey.verify/reject/reset`, `kependudukan.marker.move_*`, `kependudukan.photo.edit_*`, `kependudukan.logs.*`, `map-blocks.create/update/delete/import/export`)
- `analytics.executive.view_global`

---

## 3. Aturan Presedensi Multi-Role & Eksklusivitas Single-Role (Keputusan D3)

Sesuai Keputusan **D3**, role `ADMIN-OPD` bersifat **eksklusif (single-role)** pada seluruh validasi UI dan backend Manajemen Pengguna / IAM (`UserFormModal`, `TableUserList`, dan guard assignment role) — kombinasi `ADMIN-OPD` dengan role lain mana pun ditolak saat penyimpanan. Apabila karena anomali data historis/manual di tabel pivot `model_has_roles` ditemukan kombinasi `ADMIN-OPD` dengan role non-`SUPER-ADMIN`, `OpdScopeResolverService` menerapkan **Aturan Presedensi Fail-Restricted** berikut:

| Urutan | Kombinasi Role User | Mode Scope Efektif | Aturan & Alasan Keamanan |
|---:|---|---|---|
| **1** | Memiliki `SUPER-ADMIN` | `GLOBAL` | `SUPER-ADMIN` selalu memiliki akses global sesuai permission IAM existing. |
| **2** | Memiliki `ADMIN-OPD` **bersama** role non-`SUPER-ADMIN` mana pun (e.g. `WALIKOTA`, `ADMIN`, admin wilayah, `USER`) | **`OPD_SCOPED` (Fail-Restricted / Most-Restrictive Wins!)** | **Anti-Escalation Rule (D3):** Konflik multi-role di DB **TIDAK BOLEH** memberikan akses global secara tidak sengaja! Sistem memaksa mode `OPD_SCOPED` (atau `DENIED` jika `pd_asal` tidak valid) + mencatat peringatan `SECURITY_THREAT` (`role_conflict_detected`) di `user_activity_logs`. |
| **3** | Memiliki `ADMIN-OPD` tunggal (kondisi normal) | **`OPD_SCOPED`** (jika `pd_asal` valid & `opds.is_active = true`) atau **`DENIED`** (jika `pd_asal` kosong/tidak cocok/OPD nonaktif) | `ADMIN-OPD` selalu terikat ketat pada `opds.id` dari `users.pd_asal`. |
| **4** | Memiliki `WALIKOTA` (tanpa `ADMIN-OPD`) | `EXECUTIVE_GLOBAL` | Akses read-only eksekutif lintas OPD (widget terpublikasi + GIS kota + AI Assistant Wali Kota). Tidak bisa mengelola sumber data / import / Analytics Studio. |
| **5** | Memiliki `ADMIN`, `ADMIN-KECAMATAN`, `ADMIN-KELURAHAN`, `ADMIN-RW`, `ADMIN-RT`, `USER` (tanpa `ADMIN-OPD`) | **Existing Regional / Own Scope** | **Zero Regression:** Memiliki `users.pd_asal` (seperti 297 surveyor ASN ber-role `USER` saat ini) **sama sekali tidak memberikan hak `ADMIN-OPD`**. |

### 3.1 Validasi di `UserFormModal` & `TableUserList`
- `UserFormModal::assignableRolesMap()` mempertahankan `'SUPER-ADMIN' => ['*']`, sementara `'ADMIN'` **tidak** mencantumkan `'ADMIN-OPD'`, dan `'ADMIN-OPD' => []`. Dengan demikian **hanya `SUPER-ADMIN`** yang dapat membuat atau mengubah akun menjadi `ADMIN-OPD`.
- Setiap perubahan role (`TableUserList::saveChangeRole()`) dan perubahan `pd_asal` (`UserFormModal::logicSave()`) **WAJIB** memanggil `IamAuditLogger::log('user.role_or_opd_assigned', ...)` dan `UserActivityLogger` serta melakukan invalidasi cache `AuthorizationService::invalidateCache($user)` dan `SpatialAuthorizationService::forgetMemoized($user->id)`.

---

## 4. Diagram Alur Otorisasi Backend (Mermaid #7)

```mermaid
flowchart TD
    REQ["HTTP / Livewire / AJAX / Export Request"] --> M1["Middleware: auth + verified +\nrestrict.user.dashboard"]
    M1 --> M2["Middleware: menu.access\n(EnforceMenuRouteAccess via SidebarMenuRegistry)"]
    M2 -->|"Menu can_access = false"| DENY403["HTTP 403 Forbidden\n+ Log Blocked Access"]
    M2 -->|"Lolos"| M3["Middleware: opd.scope\n(EnsureOpdScopeAccess)"]

    M3 --> CHECK_SA{"User hasRole\nSUPER-ADMIN?"}
    CHECK_SA -->|"Ya"| ALLOW_GLOBAL["OpdTenantContext(GLOBAL)\nLanjut ke Controller / Livewire"]
    CHECK_SA -->|"Tidak"| CHECK_OPD{"User hasRole\nADMIN-OPD?"}

    CHECK_OPD -->|"Tidak"| CHECK_OTHER{"Route diizinkan untuk\nWALIKOTA / Role lain?"}
    CHECK_OTHER -->|"Tidak"| DENY403
    CHECK_OTHER -->|"Ya"| ALLOW_ROLE["Lanjut dengan Policy & Scope Role Existing"]

    CHECK_OPD -->|"Ya"| CHECK_CONFLICT{"Konflik role dengan\nWALIKOTA / ADMIN?"}
    CHECK_CONFLICT -->|"Ya"| LOG_CONFLICT["Catat Peringatan Konflik Role\nPaksa Mode OPD_SCOPED"]
    CHECK_CONFLICT -->|"Tidak"| RESOLVE_PD
    LOG_CONFLICT --> RESOLVE_PD["OpdScopeResolverService::resolve(user)\nBaca users.pd_asal (DB Auth User)"]

    RESOLVE_PD --> HAS_PD{"users.pd_asal terisi &\ncocok opds.pd_asal aktif?"}
    HAS_PD -->|"Tidak (NULL / Unmapped / Inactive)"| DENY_UNMAPPED["OpdTenantContext(DENIED)\nHTTP 403 / Onboarding Unmapped State"]
    HAS_PD -->|"Ya"| CHECK_PERM{"User memiliki\nPermission Granular\n(AuthorizationService)?"}

    CHECK_PERM -->|"Tidak"| DENY403
    CHECK_PERM -->|"Ya"| CHECK_OBJ{"Policy Objek & Ownership:\nresource.opd_id === ctx.opdId?"}
    CHECK_OBJ -->|"Tidak (IDOR / Cross-OPD)"| DENY_IDOR["HTTP 403 / 404 Fail-Closed\n+ SecurityEvent cross_opd_attempt"]
    CHECK_OBJ -->|"Ya"| EXEC["Eksekusi Scoped Query\n+ Tenant-Scoped Cache Key\n+ PII Masking + Audit Trail"]
```

---

## 5. Matriks Rute & Proteksi Backend

| URL Path | Route Name | Middleware Target | `SUPER-ADMIN` | `WALIKOTA` | `ADMIN-OPD` | Role Lain |
|---|---|---|---|---|---|---|
| `/dashboard`, `/admin/dashboard` | `dashboard`, `admin.dashboard` | `auth`, `verified`, `menu.access` | Dashboard Utama | Dashboard Utama | **Dashboard Utama OPD** | Sesuai Existing |
| `/executive-intelligence` | `executive.dashboard` | `auth`, `verified`, `menu.access` | Global | Global | **OPD-Scoped** | 403 |
| `/analytics/studio` | `analytics.studio` | `auth`, `verified`, `menu.access`, **`opd.scope:analytics.studio.view_own`** | Global (Guided + Advanced) | 403 | **OPD-Scoped Guided Studio** | 403 |
| `/analytics/map-cross-filter` | `analytics.map-cross-filter` | `role.superadmin` | Ya | 403 | **403** | 403 |
| `/analytics/ai-settings` | `analytics.ai-settings` | `role.superadmin` | Ya | 403 | **403** | 403 |
| `/internal/ai/conversations/{uuid}/*` | `internal.ai.stream`, `internal.ai.cancel` | `auth`, `verified`, **`can:analytics.executive.view_global`** | Ya | Ya | **403** | 403 |
| `/opd/dashboard` | `opd.dashboard` | `auth`, `verified`, `menu.access`, **`opd.scope:opd.sources.view_own`** | Global | 403 | **OPD-Scoped** *(atau redirect ke `/dashboard`)* | 403 |
| `/opd/sources` | `opd.sources.index` | `auth`, `verified`, `menu.access`, **`opd.scope:opd.sources.view_own`** | Full Master + Dataset | 403 | **Own OPD & Datasets Only** | 403 |
| `/opd/import` | `opd.import` | `auth`, `verified`, `menu.access`, **`opd.scope:opd.import.execute_own`** | Semua OPD | 403 | **Own Datasets Only** | 403 |
| `/opd/scan-progress/{token}` | `opd.scan-progress` | `auth`, `verified`, **`opd.scope:opd.import.execute_own`** | Owner / SA | 403 | **Owner Token Only** | 403 |
| `/opd/recap` | `opd.data-recap` | `auth`, `verified`, `menu.access`, **`opd.scope:opd.recap.view_own`** | Semua OPD | 403 | **Own Datasets Only** | 403 |
| `/opd/sync-runs`, `/opd/callback-logs` | `opd.sync-runs`, `opd.callback-logs` | `auth`, `verified`, `menu.access`, **`opd.scope:opd.sources.view_own`** | Semua OPD | 403 | **Own Datasets Only** | 403 |
| `/opd/matching-center`, `/opd/nik-inspector` | `opd.matching-center`, `opd.nik-inspector` | `auth`, `verified`, `menu.access`, **`opd.scope:opd.nik_inspection.view_own`** | Semua OPD | 403 | **Own Datasets Only (Masked)** | 403 |
| `/kependudukan` | `kependudukan.map` | `auth`, `verified`, `menu.access` | City-wide | City-wide | **Matched Own OPD Only** | Regional / Own |
| `/kependudukan/log`, `/kependudukan/log/blok` | `kependudukan.log`, `kependudukan.block_log` | `auth`, `verified`, `SpatialAuthorizationService` | Ya | 403 | **403** | Sesuai IAM |
| `/data/warga/{slugUrl}/list` | `warga.list` | `auth`, `verified`, `menu.access` | Ya | Ya | **403** | Regional / Own |
| `/data/survey/{slug}/summary/mv` | `summary.data.survey.mv` | `auth`, `verified`, `menu.access` | Ya | Ya | **403** | Regional |
| `/data/persil/*`, `/data/anomali/*`, `/data/rekap-harian`, `/data/master/*` | `persil.list`, `anomali.list`, `rekap-harian`, `admin.master.*` | `auth`, `verified`, `menu.access` | Ya | Sesuai Existing | **403** | Regional / Own |
| `/data/user/{role}/list`, `/system/users/detail/{id}` | `user.list`, `admin.users.*` | `auth`, `verified`, `menu.access` | Ya | Read-only | **403** | Hierarchical |
| `/system/iam/*` | `admin.iam.*` | `role.superadmin`, `iam.permission` | Ya | 403 | **403** | 403 |
| `/system/audit/user-activity` | `admin.system.user-activity.index` | `auth`, `verified` | Semua User | Own Only | **Own Activity Only** | Own Only |
| `/admin/web/notification`, `/admin/profile` | `admin.notifications.index`, `admin.profile.show` | `auth`, `verified` | Ya | Ya | **Ya (Own)** | Ya |

---

## 6. Navigasi & Struktur Menu Sidebar `ADMIN-OPD`

### 6.1 Pembaruan `SidebarMenuRegistry` & `config/sidebar.php`
Menu **TIDAK** di-hardcode dengan `@if(auth()->user()->hasRole('ADMIN-OPD'))` di Blade. Sebaliknya, seluruh visibilitas dikendalikan melalui kombinasi **`SidebarMenuRegistry` (`iam_role_menu_permissions`) + `permissions` pada `config/sidebar.php`**.

Perbaikan wajib pada `SidebarMenuRegistry.php`:
1. Daftarkan menu key baru di `getMasterMenuList()`:
   - `executive_intelligence` → routes: `['executive.dashboard']`
   - `analytics_studio` → routes: `['analytics.studio']`
   - `user_activity` → routes: `['admin.system.user-activity.index']` *(keluarkan dari `security_center` dan perbaiki bug `resolveMenuKey()` baris 373 yang sebelumnya memetakan `admin.system.user-activity.index` ke `system_center`!)*
2. Tambahkan cabang eksplisit `if ($isAdminOpd)` pada `SidebarMenuRegistry::getDefaultPermissionsForRole()` yang **hanya** mengaktifkan (`is_visible: true, can_access: true`) 7 menu key berikut:
   - `dashboard`, `executive_intelligence`, `analytics_studio`, `opd_integration`, `kependudukan_map`, `user_activity` *(serta `notifications` & `profile` yang selalu terbuka untuk user terautentikasi)*.
   - Seluruh menu key lain (`survey_form`, `survey_stats`, `data_survey`, `data_anomali`, `data_warga`, `rekap_harian`, `verifikasi_distribusi`, `data_master`, `layanan_sop`, `whatsapp_template`, `user_list`, `iam_center`, `system_center`, `security_center`, `cloud_storage`, `signature_settings`, `web_settings`, `apk_management`) di-set **`is_visible: false, can_access: false`**.
3. Pada `config/sidebar.php`: ganti `'roles' => ['SUPER-ADMIN']` + `'min_role_level' => 8` pada item yang dibagikan dengan `ADMIN-OPD` menjadi guard berbasis `permissions` (misal `'permissions' => ['opd.sources.view_own', 'opd.view']`, `'permissions' => ['analytics.studio.view_own']`, `'permissions' => ['analytics.executive.view_own', 'analytics.executive.view_global']`) dan `min_role_level => 3`.

### 6.2 Daftar Final 11 Menu yang Tampil pada Sidebar `ADMIN-OPD`

| No | Heading Sidebar | Label Menu | Route / Aksi | Smart Navigation Confirmation |
|---:|---|---|---|---|
| 1 | **Dasbor & Pemetaan** | Dashboard Utama | `dashboard` (`/dashboard`) | Tidak (same layout) |
| 2 | **Dasbor & Pemetaan** | Executive Intelligence | `executive.dashboard` (`/executive-intelligence`) | Tidak (same layout) |
| 3 | **Dasbor & Pemetaan** | Analytics Studio | `analytics.studio` (`/analytics/studio`) | Tidak (same layout) |
| 4 | **Integrasi Data OPD** | Sumber Data OPD | `opd.sources.index` (`/opd/sources`) | Tidak (same layout) |
| 5 | **Integrasi Data OPD** | Import Data OPD | `opd.import` (`/opd/import`) | Tidak (same layout) |
| 6 | **Integrasi Data OPD** | Rekapan Data | `opd.data-recap` (`/opd/recap`) | Tidak (same layout) |
| 7 | **Dasbor & Pemetaan** | Peta Kependudukan (GIS) → **Command Center Peta** | `kependudukan.map` (`/kependudukan`) | **WAJIB Aktif** (`layout: 'map'`, modal `<x-custom.modal.navigation-confirmation />` hanya pada leaf item, opsi *Buka di Tab Baru* tersedia) |
| 8 | **Akun & Sistem** | Log Aktivitas Pengguna | `admin.system.user-activity.index` | Tidak |
| 9 | **Akun & Sistem** | Notifikasi | `admin.notifications.index` | Tidak |
| 10 | **Akun & Sistem** | Profil Saya | `admin.profile.show` | Tidak |
| 11 | **Footer / Header** | Keluar Sistem | `POST /logout` | Tidak |

> [!NOTE]
> Sub-menu `Audit Log Verifikasi` (`/kependudukan/log`) dan `Log Pemetaan Blok` (`/kependudukan/log/blok`) di bawah *Peta Kependudukan (GIS)* tetap tersembunyi dan 403-blocked untuk `ADMIN-OPD`. Begitu juga seluruh sub-menu IAM Center, Manajemen OPD Global, Summary Data Warga MV, dan AI Settings.
