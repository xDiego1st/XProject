# PRD Master: `ADMIN-OPD` & Multi-OPD Data Governance — SIDAK Pekanbaru

> [!IMPORTANT]
> **Status Dokumen:** `APPROVED ARCHITECTURAL PRD (Selaras Keputusan Desain D1–D10)` — siap dieksekusi bertahap mulai bundel inti **P0 + P1 + P2**.  
> **Lingkup:** Desentralisasi integrasi data sektoral OPD, *Guided Analytics Studio*, *Role-Scoped Executive Intelligence*, *Restricted Population GIS*, dan *Multi-OPD Data Isolation* berbasis `pd_asal` pada proyek **SIDAK / Surveyor Pekanbaru** (Laravel 13 + PHP 8.5 + Livewire 4 + PostgreSQL/PostGIS).  
> **Basis Audit:** Inspeksi langsung seluruh source code (`app/`, `routes/`, `config/`, `resources/`, `database/`) dan database live PostgreSQL (`db_sidak`) per 26 November 2026.

---

## 1. Ringkasan Eksekutif & Tujuan Bisnis

Selama ini hampir seluruh manajemen sumber data OPD (`/opd/sources`, `/opd/import`, `/opd/recap`), konfigurasi analitik (`/analytics/studio`), dan kurasi *Executive Intelligence* (`/executive-intelligence`) dikunci secara eksklusif untuk `SUPER-ADMIN` melalui middleware `role.superadmin` (`EnsureSuperAdmin`). Model tersentralisasi ini menciptakan *bottleneck* operasional ketika Pemerintah Kota Pekanbaru mengintegrasikan **12+ Organisasi Perangkat Daerah (OPD)** dan puluhan dataset sektoral (API maupun Excel).

Dokumen PRD ini merancang transformasi SIDAK menjadi platform **Multi-OPD Data Governance** dengan menambahkan satu peran fungsional terisolasi baru: **`ADMIN-OPD`**.

### Pilar Tujuan Strategis
1. **Kemandirian OPD (Self-Service Data Governance):** Setiap OPD mengelola dataset miliknya sendiri secara penuh (buat dataset, konfigurasi koneksi API, impor Excel, pemetaan skema & NIK, klasifikasi sensitivitas/GIS dengan pagar `top_secret`, hapus cascade terkonfirmasi, monitoring pencocokan warga, rekapitulasi data, pembuatan indikator/grafik melalui *Guided Analytics Studio*, dan publikasi mandiri ke *Executive Intelligence*).
2. **Isolasi Data Lintas OPD Mutlak (*Fail-Closed*):** Seluruh pembatasan ditegakkan di backend melalui rantai kepemilikan otoritatif `Auth::user()->pd_asal` → `opds.pd_asal` → `opd_datasets` → seluruh entitas turunan. `ADMIN-OPD` dari `DISNAKER` tidak pernah bisa melihat, mencari, mengekspor, atau mengetahui keberadaan dataset milik `BAPENDA` (maupun OPD lainnya).
3. **Konsolidasi Strategis Wali Kota & Kontrol Infrastruktur Platform:** `WALIKOTA` tetap memperoleh satu *Executive Intelligence Dashboard* lintas OPD yang mengonsolidasikan widget terpublikasi dari seluruh dinas; `SUPER-ADMIN` memegang kendali penuh atas master OPD, pemetaan `pd_asal`, IAM global, dan widget global SIDAK; serta seluruh peran existing (`ADMIN`, `ADMIN-KECAMATAN`, `ADMIN-KELURAHAN`, `ADMIN-RW`, `ADMIN-RT`, `USER`) tetap beroperasi tanpa regresi.

### 1.1 Keputusan Desain Terkunci (Hasil Alignment D1–D10)
- **D1 (`opds.pd_asal` Backfill):** Kolom `opds.pd_asal` bernilai `NULL` saat migrasi; UI `/opd/sources` menyediakan dropdown Select2 saran nilai `users.pd_asal` eksisting (plus input bebas ter-normalisasi) agar `SUPER-ADMIN` menetapkan manual per OPD siap onboarding.
- **D2 (Mutasi `opds.pd_asal`):** Mengubah/mengosongkan `opds.pd_asal` yang masih dirujuk akun `ADMIN-OPD` menampilkan jumlah akun terdampak dengan pilihan eksplisit: sinkronkan atomik khusus akun `ADMIN-OPD` (tidak menyentuh surveyor `USER`) atau putuskan akses (`DENIED`), dengan konfirmasi wajib & audit log.
- **D3 (Multi-Role Exclusivity):** `ADMIN-OPD` bersifat eksklusif (single-role) di validasi UI/backend IAM; jika terjadi anomali role ganda di DB dengan role non-`SUPER-ADMIN`, runtime memaksa mode `OPD_SCOPED` + mencatat security warning.
- **D4 (Siklus Hidup Dataset Sendiri):** `ADMIN-OPD` memiliki kewenangan penuh atas dataset milik OPD-nya sendiri (buat baru, atur API anti-SSRF & Excel, atur sensitivitas/GIS dengan pagar `top_secret` dilarang GIS, dan hapus cascade permanen dengan konfirmasi ketat & audit log).
- **D5 (Publikasi Analytics Mandiri):** Auto-publish langsung (`draft → published`) setelah lolos validasi teknis & keamanan (bukan `top_secret`), tanpa antrean approval dan tanpa tombol disable dari `SUPER-ADMIN`; kendali `draft`/`published`/`archived` sepenuhnya di `ADMIN-OPD` dengan audit log penuh.
- **D6 (Executive Intelligence `ADMIN-OPD`):** Menampilkan widget/KPI milik OPD sendiri + **ringkasan angka agregat penduduk/KK kota secara read-only sebagai benchmark (tanpa drilldown individu warga)**, tombol `Rekapan Data`, tetap tanpa AI Wali Kota, tanpa `Summary Data Warga MV`, dan tanpa data OPD lain.
- **D7 (Masking PII & Reveal Ter-Audit):** Masking default di seluruh list/tabel/export/peta (`147101******0001`, `0812****7890`), disertai tombol **"Tampilkan Penuh (Reveal)"** khusus pada layar detail untuk warga yang cocok dengan dataset OPD sendiri, dan setiap Reveal tercatat ke `pii_access_audit_logs`.
- **D8 (Detail Blok Rumah `/kependudukan`):** Untuk titik rumah/survei yang cocok dengan dataset OPD (tetap fail-closed `403` jika 0 kecocokan), seluruh penghuni rumah tampil dengan PII ter-masking (warga yang cocok ditandai & dapat di-Reveal ter-audit), sementara Tab Integrasi OPD hanya memuat dataset milik OPD sendiri.
- **D9 (UX Analytics Studio):** Guided Wizard 7-Langkah khusus `ADMIN-OPD` (tanpa SQL, Live Preview, KPI/Grafik/Card + Map Layer dataset sendiri), sementara `SUPER-ADMIN` tetap mempertahankan seluruh tab teknis eksisting.
- **D10 (Remediasi Keamanan Existing):** Seluruh 5 temuan keamanan existing (DP3A `#14`, export privat, `OpdScanProgressController` & hapus NIK sampel hardcoded, auth + hapus `Cache::flush()` di `SummaryDataWargaPkuMvPage::refreshMv()`, dan proteksi `auth` pada legacy `/api/tiles/blocks/{z}/{x}/{y}.pbf`) dibereskan dalam rangkaian P0–P6.

---

## 2. Ringkasan Temuan Audit Aktual Repository & Database (`db_sidak`)

Audit menyeluruh terhadap repository dan database live PostgreSQL (`db_sidak`) mengungkap kondisi aktual berikut yang menjadi dasar seluruh keputusan desain:

### 2.1 Kondisi Database Aktual (`db_sidak`)

| Entitas / Tabel | Temuan Aktual di Database Live | Implikasi Desain `ADMIN-OPD` |
|---|---|---|
| `roles` + `iam_role_metadata` | **8 role aktif:** `SUPER-ADMIN` (lv 8), `WALIKOTA` (lv 7), `ADMIN` (lv 6), `ADMIN-KECAMATAN` (lv 5), `ADMIN-KELURAHAN` (lv 4), `ADMIN-RW` (lv 3), `ADMIN-RT` (lv 2), `USER` (lv 1). **Belum ada `ADMIN-OPD`.** | Tambah `ADMIN-OPD` via seeder aditif pada **level 3** (bukan `>= 4`) agar tidak otomatis lolos kebijakan lama berbasis `highestRoleLevel() >= 4` (`SecurityCenterPolicy`, `AuditTrailPolicy`, `MaintenancePolicy`, `ScheduledTaskLogPolicy`, `SystemSettingPolicy`). |
| `users.pd_asal` | Kolom `text NULL` (tanpa index & tanpa FK). Saat ini **297 user** (`role = USER`, petugas surveyor ASN) sudah memiliki `pd_asal` lintas **29 kode OPD unik** (e.g. `BAPENDA` 31, `DINAS PUPR` 30, `DPMPTSP` 25, `DISPERINDAG` 10, `DISDIK` 10, `DISDALDUK KB` 4, `DINKES` 3, `DP3APM` 3, `DISKOP UKM` 3, `DINSOS` 2, `DISNAKER` 1, `BAPPEDA` 1); **108 user** `NULL` (termasuk seluruh `SUPER-ADMIN`, `WALIKOTA`, `ADMIN`, admin wilayah). | Manfaatkan kolom `users.pd_asal` existing (jangan buat kolom duplikat) + tambah index fungsional `UPPER(TRIM(pd_asal))`. Memiliki `pd_asal` saja **TIDAK PERNAH** memberi akses `ADMIN-OPD` tanpa peran `ADMIN-OPD` eksplisit. |
| `opds` | **12 instansi OPD** aktif (`bappeda`, `bapenda`, `dpmptsp`, `dinas-pupr`, `dinsos`, `dinkes`, `dp3a`, `disdalduk-kb`, `disnaker`, `dinas-koperasi-umkm`, `disperindag`, `disdik`). **Belum ada kolom `pd_asal`**. | Terdapat perbedaan format antara `opds.code` (kebab-case) vs `users.pd_asal` (misal `dp3a` vs `DP3APM`, `dinas-koperasi-umkm` vs `DISKOP UKM`). Wajib tambah kolom opsional unik ter-normalisasi **`opds.pd_asal`**. |
| `opd_datasets` & `opd_dataset_records` | **25 dataset** terdaftar di 12 OPD. Dataset live terbesar saat ini: `bappeda_p3ke_miskin_ekstrem` (**369.672** record, **47.070** matched) dan `bapenda_wajib_pajak_nop` (**9.266** record, **9.265** matched). Seluruh 25 baris saat ini memiliki `category = NULL`. Row #14 (`dp3a_kasus_kekerasan_perempuan_anak`) memiliki `sensitivity_level = 'top_secret'` tetapi `allow_gis_indexing = true`. | Perlu fallback kategori dinamis ketika `opd_datasets.category` masih `NULL`; wajib perbaiki enforcement `allow_gis_indexing = false` untuk `top_secret`; seluruh query wajib SARGable untuk skala 370k–500k+ record. |
| `analytics_*` | **1 dashboard default** (`id=3`, `walikota-executive-intelligence`), **9 indikator aktif**, **11 widget**, **35 `analytics_drilldown_configs`**, **4 `analytics_map_filters`**, **3 `analytics_map_layers`**. **Belum ada** `opd_id` ownership eksplisit pada `analytics_dashboards` maupun `publish_status` (`draft`/`published`/`archived`) pada indikator/widget. | Tambah kolom minimal aditif: `analytics_dashboards.opd_id`, `analytics_indicators.owner_opd_id` + `publish_status`, `analytics_dashboard_widgets.publish_status` + `published_at` + `published_by` (tanpa duplikasi `pd_asal` ke semua tabel). |

### 2.2 Temuan Celah Keamanan & Arsitektur Kritis (Wajib Ditutup Saat Implementasi)

| Kode | Lokasi Aktual di Codebase | Temuan Kritis |
|---|---|---|
| **AUD-01** | `OpdDashboard.php:259,285`, `OpdNikInspector.php:300,313`, `TableImportOpdExcel.php:197`, `TableOpdDataRecap.php:150`, `OpdDataSourcePolicy.php:15` | Terdapat referensi role mati `ADMIN-INTEGRASI-OPD` yang memakai **pencocokan substring `LIKE '%pd_asal%'`** dan fallback berbahaya (jika `pd_asal` kosong di `OpdDashboard`, seluruh 12 OPD dikembalikan; di `TableOpdDataRecap:172`, fallback memilih dataset pertama yang punya data lintas OPD!). |
| **AUD-02** | `routes/web.php:186,228` | Seluruh rute `/opd/*` dan `/analytics/studio` dikunci `middleware('role.superadmin')`, sedangkan `config/sidebar.php` juga meng-hardcode `'roles' => ['SUPER-ADMIN']` dan `'min_role_level' => 8`. |
| **AUD-03** | `SidebarMenuRegistry.php:230,373,464-480` | (1) `executive.dashboard` dan `analytics.studio` belum terdaftar di `SidebarMenuRegistry::getMasterMenuList()`; (2) `resolveMenuKey()` salah memetakan `admin.system.user-activity.index` ke `system_center`; (3) `getDefaultPermissionsForRole()` memberi `can_access = true` secara default untuk modul survei/warga global jika role tidak punya branch eksplisit. |
| **AUD-04** | `ExecutiveIntelligenceDashboard.php:311,367,409,596,712,1045` & `OpdMatchingCenter.php:176` | Cache key dashboard (`exec_consolidated_hero_stats_v4`, `exec:freshness_overview`, `exec:regional_matrix`, `exec:kpi_widget` dengan `$filterHash` berbasis nama role saja) **tidak memisahkan `opd_id`** — dua akun `ADMIN-OPD` dari OPD berbeda akan saling membaca cache satu sama lain! |
| **AUD-05** | `UserFormModal.php:85-140`, `TableUserList.php:754` | UI Manajemen Pengguna belum memiliki field `pd_asal`, dan perubahan role di `TableUserList::saveChangeRole()` serta `UserFormModal::logicSave()` belum mencatat `IamAuditLogger::log()`. |
| **AUD-06** | `MapOpdCatalogService.php:100,169-340`, `SpatialAuthorizationService.php:552` | `authorizeHouseAccess()` memiliki *fail-open default* (`return ['allowed' => true]`) untuk role tak dikenal; `buildCatalogForHouse()` mengembalikan seluruh 12 OPD; `SpatialAuthorizationService` memetakan role custom ke `own` (`created_by`) alih-alih `opd_matched`. |
| **AUD-07** | `ExecutiveNikInspector.php:44-48,110-160`, `SensitiveDataAuditLogger.php` | `ExecutiveNikInspector` menampilkan NIK & No. KK plaintext + raw JSON `mapped_payload`, hardcode 3 sample NIK nyata, mengambil data `KkAnggota` global sebelum mengecek kecocokan OPD, dan `SensitiveDataAuditLogger` (**0 pemanggilan di seluruh `app/`**) belum terpasang. |
| **AUD-08** | `InternalMapDataProviderController.php` (`detailKoordinat`), `MapOpdDatasetViewerService.php:43`, `UniversalValueFormatterService.php` | Terdapat **5 kebijakan masking PII yang saling bertolak belakang** antar modul; `detailKoordinat` mengirim `nama*` dan `no_hp` plaintext di JSON; `ExportUniversalAnalyticsTableJob:89` menulis ekspor ke `storage/app/public/exports` (publik); `OpdScanProgressController` belum mengecek pemilik token scan. |
| **AUD-09** | `SummaryDataWargaPkuMvPage.php:95-126` | `refreshMv()` tidak memiliki guard otorisasi dan memanggil `Cache::flush()` global; `SummaryDataWargaPkuPage::getRoleScopeFilter()` salah ketik `'SUPERADMIN'` dan tidak diterapkan ke `loadSummary()`. |
| **AUD-10** | `ImportOpdDynamicExcelJob.php`, `DeleteOpdCascadeJob.php`, `HighSpeedChunkSyncJob.php` | Background jobs tidak memvalidasi ulang kepemilikan OPD dari `$actorUserId` saat `handle()` dieksekusi; `OpdDashboard::cancelRunningSync()` membatalkan seluruh job lintas OPD di queue `opd-sync`. |

---

## 3. Indeks Lengkap Dokumentasi PRD (`docs/modules/admin-opd/`)

Seluruh spesifikasi teknis dipecah secara modular menjadi **16 dokumen terstruktur** yang saling terhubung:

| No | Dokumen | Fokus Bahasan Utama | Diagram Mermaid |
|---:|---|---|---|
| 1 | [README.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/README.md) | Ringkasan eksekutif, hasil audit `db_sidak`, indeks 16 dokumen, dan matriks 28 Acceptance Criteria | — |
| 2 | [ARCHITECTURE.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/ARCHITECTURE.md) | Arsitektur Multi-OPD Governance, komponen layanan terpusat, dampak database, dan integrasi modul existing | **#1 OPD Ownership Architecture** |
| 3 | [ROLE_AND_PERMISSION.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/ROLE_AND_PERMISSION.md) | Definisi role `ADMIN-OPD`, katalog permission granular, presedensi multi-role, matriks menu & rute | **#7 Authorization Flow** |
| 4 | [PD_ASAL_MAPPING.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/PD_ASAL_MAPPING.md) | Spesifikasi `opds.pd_asal`, modal *Tambah Instansi OPD Baru*, manajemen user, resolver & migrasi data existing | **#2 User-to-`pd_asal` Mapping** |
| 5 | [DATA_ISOLATION.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/DATA_ISOLATION.md) | Fondasi *Tenant Isolation* fail-closed, `OpdTenantContext`, *ownership inheritance*, dan audit endpoint | **#3 Dataset Ownership & Scoping** |
| 6 | [OPD_DATA_MANAGEMENT.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/OPD_DATA_MANAGEMENT.md) | Manajemen `/opd/sources`, integrasi API & proteksi kredensial, dan *Unified Import Wizard* Excel (`/opd/import`) | Alur Import & API Sync Scoped |
| 7 | [ANALYTICS_STUDIO.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/ANALYTICS_STUDIO.md) | Desain ulang **Guided Analytics Builder** 7 tahap (`/analytics/studio`), *Indicator Wizard*, visualisasi & publikasi | **#4 Analytics Publication Flow** |
| 8 | [EXECUTIVE_INTELLIGENCE.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/EXECUTIVE_INTELLIGENCE.md) | Perilaku dual-role `/executive-intelligence` (`WALIKOTA` vs `ADMIN-OPD`), Hero Card dinamis, & pembatasan AI/MV | **#5 Executive Intelligence Composition** |
| 9 | [POPULATION_GIS.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/POPULATION_GIS.md) | Peta MapLibre `/kependudukan` ter-scope `ADMIN-OPD`, query `EXISTS` anti-duplikasi, Modal Block & Tab Integrasi OPD | **#6 Map Matching Flow** |
| 10 | [NIK_INSPECTION.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/NIK_INSPECTION.md) | *Cari & Inspeksi NIK Warga* scoped, blind index `HMAC-SHA-256`, masking, anti-existence-leak & audit akses | Alur Blind-Index Scoped Lookup |
| 11 | [DASHBOARD.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/DASHBOARD.md) | Dashboard Utama khusus `ADMIN-OPD`, KPI aktual, onboarding 7 langkah, dan kualitas data | Alur Post-Login & App-Shell |
| 12 | [OPD_RECAP.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/OPD_RECAP.md) | Halaman `/opd/recap` scoped, metrik validitas & matching, riwayat batch, dan integrasi *Universal Dynamic Data Table* | — |
| 13 | [SECURITY.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/SECURITY.md) | Threat model lintas OPD, unifikasi masking PII, enkripsi & blind index, proteksi IDOR/export/AI & kepatuhan UU PDP | *Defense-in-Depth Boundary* |
| 14 | [CACHE_AND_JOBS.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/CACHE_AND_JOBS.md) | Isolasi seluruh cache key per `opd_id`, validasi ownership di Queue/Jobs (`TrackedJob`), Scheduler & private export | Alur Validasi Queue & Cache |
| 15 | [TESTING.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/TESTING.md) | Matriks acceptance test isolasi lintas OPD (`DISNAKER` vs `BAPENDA` vs `SUPER-ADMIN` vs `WALIKOTA`) & keamanan fixture | — |
| 16 | [IMPLEMENTATION_ROADMAP.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/IMPLEMENTATION_ROADMAP.md) | Roadmap bertahap P0–P6 dengan daftar file target, urutan dependensi, risiko, rollback & checklist handoff AI Agent | Timeline Fase P0–P6 |

---

## 4. Matriks Keterlacakan 28 Acceptance Criteria

| AC# | Kriteria Penerimaan | Dokumen Spesifikasi Utama | Fase Target |
|---:|---|---|---|
| AC-01 | Role `ADMIN-OPD` tersedia pada mekanisme IAM existing | [ROLE_AND_PERMISSION.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/ROLE_AND_PERMISSION.md) | P1 |
| AC-02 | `SUPER-ADMIN` dapat membuat dan mengelola master OPD | [PD_ASAL_MAPPING.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/PD_ASAL_MAPPING.md), [OPD_DATA_MANAGEMENT.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/OPD_DATA_MANAGEMENT.md) | P1 |
| AC-03 | `SUPER-ADMIN` dapat menetapkan `pd_asal` unik pada master OPD | [PD_ASAL_MAPPING.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/PD_ASAL_MAPPING.md) | P1 |
| AC-04 | User `ADMIN-OPD` terhubung dengan OPD melalui `users.pd_asal` | [PD_ASAL_MAPPING.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/PD_ASAL_MAPPING.md) | P1 |
| AC-05 | OPD tanpa `pd_asal` hanya dapat dikelola oleh `SUPER-ADMIN` | [PD_ASAL_MAPPING.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/PD_ASAL_MAPPING.md), [DATA_ISOLATION.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/DATA_ISOLATION.md) | P1 |
| AC-06 | Beberapa akun `ADMIN-OPD` dapat mengelola satu instansi OPD yang sama | [ROLE_AND_PERMISSION.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/ROLE_AND_PERMISSION.md), [DATA_ISOLATION.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/DATA_ISOLATION.md) | P1 |
| AC-07 | `ADMIN-OPD` hanya dapat mengakses dataset miliknya sendiri | [DATA_ISOLATION.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/DATA_ISOLATION.md) | P0–P2 |
| AC-08 | Import Excel dibatasi ketat pada OPD sendiri | [OPD_DATA_MANAGEMENT.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/OPD_DATA_MANAGEMENT.md) | P2 |
| AC-09 | Integrasi API & kredensial dibatasi ketat pada OPD sendiri | [OPD_DATA_MANAGEMENT.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/OPD_DATA_MANAGEMENT.md), [SECURITY.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/SECURITY.md) | P2 |
| AC-10 | Analytics Studio hanya menampilkan dataset & field milik OPD sendiri | [ANALYTICS_STUDIO.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/ANALYTICS_STUDIO.md) | P3 |
| AC-11 | `ADMIN-OPD` dapat membuat indikator melalui *Indicator Wizard* tanpa SQL | [ANALYTICS_STUDIO.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/ANALYTICS_STUDIO.md) | P3 |
| AC-12 | `ADMIN-OPD` dapat membuat visualisasi grafik yang didukung engine existing | [ANALYTICS_STUDIO.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/ANALYTICS_STUDIO.md) | P3 |
| AC-13 | `ADMIN-OPD` dapat mengatur card/layout dashboard OPD sendiri tanpa menimpa global | [ANALYTICS_STUDIO.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/ANALYTICS_STUDIO.md) | P3 |
| AC-14 | `ADMIN-OPD` dapat memublikasikan widget sendiri (`Draft → Preview → Validasi → Publish`) | [ANALYTICS_STUDIO.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/ANALYTICS_STUDIO.md) | P3 |
| AC-15 | Executive Intelligence `ADMIN-OPD` hanya menampilkan data instansinya (tanpa AI Wali Kota & tanpa Summary MV) | [EXECUTIVE_INTELLIGENCE.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/EXECUTIVE_INTELLIGENCE.md) | P4 |
| AC-16 | Executive Intelligence `WALIKOTA` mengonsolidasikan widget terpublikasi lintas OPD sesuai kebijakan | [EXECUTIVE_INTELLIGENCE.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/EXECUTIVE_INTELLIGENCE.md) | P4 |
| AC-17 | Cari & Inspeksi NIK hanya menampilkan hasil dari dataset OPD sendiri (anti-kebocoran eksistensi) | [NIK_INSPECTION.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/NIK_INSPECTION.md) | P4 |
| AC-18 | Peta `/kependudukan` hanya menampilkan survei yang cocok valid dengan dataset OPD sendiri (`EXISTS`, tanpa duplikasi) | [POPULATION_GIS.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/POPULATION_GIS.md) | P5 |
| AC-19 | `ADMIN-OPD` tidak dapat melihat integrasi OPD lain pada Detail Modal Block Rumah | [POPULATION_GIS.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/POPULATION_GIS.md) | P5 |
| AC-20 | Informasi NIK dan Nomor KK pada detail keluarga tersamarkan (*masked*) di backend | [POPULATION_GIS.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/POPULATION_GIS.md), [SECURITY.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/SECURITY.md) | P5 |
| AC-21 | Universal Dynamic Data Table ("Lihat Data") mematuhi scope OPD di backend | [ANALYTICS_STUDIO.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/ANALYTICS_STUDIO.md), [DATA_ISOLATION.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/DATA_ISOLATION.md) | P3–P4 |
| AC-22 | Rekapan data (`/opd/recap`) hanya menampilkan dataset, batch, dan ekspor milik OPD sendiri | [OPD_RECAP.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/OPD_RECAP.md) | P2 |
| AC-23 | Menu sidebar dan direct URL dilindungi penuh di backend berbasis permission | [ROLE_AND_PERMISSION.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/ROLE_AND_PERMISSION.md) | P1 |
| AC-24 | Cache dan Queue/Jobs tidak mencampurkan data antar-OPD | [CACHE_AND_JOBS.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/CACHE_AND_JOBS.md) | P6 |
| AC-25 | `SUPER-ADMIN` tetap memiliki akses global penuh tanpa regresi | [TESTING.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/TESTING.md) | P6 |
| AC-26 | `WALIKOTA` tetap dapat mengakses Executive Intelligence global tanpa regresi | [TESTING.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/TESTING.md) | P6 |
| AC-27 | Fitur existing role lainnya tidak mengalami regresi | [TESTING.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/TESTING.md) | P6 |
| AC-28 | Seluruh automated test isolasi antar-OPD (DISNAKER vs BAPENDA) lulus 100% | [TESTING.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/TESTING.md) | P0–P6 |

---

## 5. Prinsip Non-Negosiabel untuk Agent AI Implementator

1. **Jangan membuat ulang modul yang sudah bekerja** (`OpdList`, `TableImportOpdExcel`, `TableOpdDataRecap`, `AnalyticsQueryEngine`, `UniversalTableQueryService`, `SensitiveDataService`, `SpatialAuthorizationService`, `MapOpdCatalogService`, `TrackedJob`). Perluas secara bedah dan minimal.
2. **Jangan pernah mengubah atau mereset password user existing** di database, seeder, factory, maupun test fixtures (`DatabaseTransactions` + `User::factory()->create()` wajib digunakan).
3. **Fail-Closed di Backend:** Setiap endpoint HTTP, Livewire action, query Eloquent/SQL, export job, dan cache lookup wajib memvalidasi scope OPD dari `auth()->user()`, bukan dari parameter request.
4. **Kepatuhan Penuh Standar UI SIDAK:** Dual-Theme Light & Dark Mode (5 Quad-Ancestor Selectors), Select2 dengan pencarian aktif (`data-search="on"`, `minimumResultsForSearch: 0`, `dropdownParent`), App-Shell Shimmer (`WithProgressiveDeferredLoad`), `<x-custom.table.pagination>`, `<x-custom.tabs.scrollable-nav>`, `<x-custom.import.*>`, client-side modals, serta `wire:loading` + `wire:target` aman tanpa `.d-flex` langsung pada elemen `wire:loading`.
