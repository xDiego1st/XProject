# Roadmap Implementasi Bertahap (`P0` – `P6`) & Panduan Handoff AI Agent

> **Dokumen:** `docs/modules/admin-opd/IMPLEMENTATION_ROADMAP.md`  
> **Lingkup:** Urutan eksekusi bertahap dari fondasi ownership hingga penetration test isolasi lintas-OPD, daftar file target aktual di repository SIDAK, gerbang verifikasi per fase, strategi rollback, dan panduan handoff untuk Agent AI implementator berikutnya.

---

## 1. Timeline & Ketergantungan Antar-Fase (Mermaid)

```mermaid
flowchart LR
    P0["P0: Fondasi Ownership\n& Migrasi Aditif"] --> P1["P1: Role ADMIN-OPD,\nIAM, pd_asal & Menu"]
    P1 --> P2["P2: OPD Data Mgmt,\nImport Excel & Recap"]
    P1 --> P3["P3: Guided Analytics\nStudio & Publish Flow"]
    P2 --> P4["P4: Executive Intelligence\nScoped & NIK Inspector"]
    P3 --> P4
    P2 --> P5["P5: Restricted Population\nGIS & Block Modal"]
    P4 --> P6["P6: Security Pen-Test,\nCache/Queue & Regression"]
    P5 --> P6
```

---

## 2. Rincian Fase Implementasi (`P0` – `P6`)

### P0 — Audit Terverifikasi & Fondasi Ownership + Skema Minimal-Aditif
**Tujuan:** Membangun *Single Source of Truth* untuk tenant context dan skema database tanpa merusak perilaku existing.

- **Deliverables Teknis:**
  1. Migrasi aditif database (zero destructive changes):
     - `database/migrations/07_population_hub/2026_11_27_000001_add_pd_asal_to_opds_and_user_index.php`:
       - Tambah `opds.pd_asal` (`VARCHAR(100) NULL`) + partial unique functional index `uq_opds_pd_asal_normalized`.
       - Tambah functional index `idx_users_pd_asal_normalized` pada `users`.
       - Data fix: pastikan seluruh `opd_datasets` dengan `sensitivity_level = 'top_secret'` memiliki `allow_gis_indexing = false`.
     - `database/migrations/07_population_hub/2026_11_27_000002_add_opd_ownership_and_publish_lifecycle_to_analytics.php`:
       - `analytics_dashboards.opd_id` (nullable FK → `opds.id`, unique partial index).
       - `analytics_indicators.owner_opd_id`, `publish_status` (default `'published'` untuk data existing), `published_at`, `published_by` + backfill `owner_opd_id` dari `opd_datasets.opd_id`.
       - `analytics_visualizations.publish_status`, `published_at`, `published_by`.
       - `analytics_dashboard_widgets.owner_opd_id`, `publish_status`, `published_to_executive` (default `true` untuk existing), `published_at`, `published_by`.
  2. Layanan fondasi terpusat:
     - `app/DTO/Opd/OpdTenantContext.php`
     - `app/Services/Opd/Governance/OpdScopeResolverService.php` (daftarkan `$this->app->scoped(OpdScopeResolverService::class)` di `AppServiceProvider`)
     - `app/Http/Middleware/EnsureOpdScopeAccess.php` (daftarkan alias `'opd.scope'` di `app/Http/Kernel.php`)
     - Policies: `OpdPolicy`, `OpdDatasetPolicy`, `AnalyticsIndicatorPolicy`, `AnalyticsVisualizationPolicy`, `AnalyticsDashboardWidgetPolicy` + refaktor `OpdDataSourcePolicy` (hapus `ADMIN-INTEGRASI-OPD`).
  3. Tambahkan trait `Auditable` pada `App\Models\Opd\Opd` dan auto-flush cache `opd:pd_asal_registry:v1` di `Opd::booted()`.
  4. Buat test fondasi: `PdAsalNormalizerTest` dan `OpdScopeResolverAndPrecedenceTest`.
- **Gate P0:** Migrasi sukses (`php artisan migrate`), semua unit/feature test P0 hijau, seluruh test existing tidak regresi.

---

### P1 — Role `ADMIN-OPD`, Mapping `pd_asal` & Proteksi Rute/Menu
**Tujuan:** Mengaktifkan role `ADMIN-OPD` di IAM Center, field `pd_asal` di Master OPD & Manajemen Pengguna, serta menu & proteksi rute backend.

- **Deliverables Teknis:**
  1. Seeder aditif idempoten `database/seeders/AdminOpdRoleAndPermissionSeeder.php`:
     - Buat role `ADMIN-OPD` (`level = 3`) + `IamRoleMetadata`.
     - Buat seluruh permission granular baru + daftarkan ke `IamPermissionGroup::syncDefaultGroupsAndItems()`.
     - Tetapkan permission default `ADMIN-OPD` & tambahan `analytics.executive.view_global` ke `WALIKOTA` / `SUPER-ADMIN` / `ADMIN` + setting `opd_analytics.require_superadmin_approval = false` di `iam_settings`.
  2. Perbarui `app/Services/Sidebar/SidebarMenuRegistry.php` & `config/sidebar.php`:
     - Tambah menu key `executive_intelligence`, `analytics_studio`, `user_activity` (perbaiki bug `resolveMenuKey()` untuk `admin.system.user-activity.index`).
     - Tambah branch eksplisit `$isAdminOpd` pada `getDefaultPermissionsForRole()`.
     - Ganti hardcode `'roles' => ['SUPER-ADMIN']` pada item bersama menjadi guard `permissions` + pertahankan *Smart Navigation Confirmation* pada `kependudukan.map`.
  3. Perbarui `app/Livewire/Opd/OpdList.php` & `resources/views/livewire/opd/opd-list.blade.php` (`#modalOpdForm`):
     - Tambah input `opdPdAsal` (opsional, unik ter-normalisasi, teks keterangan sesuai PRD, warning dampak perubahan & opsi sync akun `ADMIN-OPD`, khusus `SUPER-ADMIN`, audit ke `IamAuditLogger`).
  4. Perbarui `app/Livewire/Modals/UserFormModal.php`, `app/Livewire/Data/TableUserList.php`, & `app/Models/User.php`:
     - Tambah Select2 `pd_asal` (wajib saat `role_name = ADMIN-OPD`, khusus `SUPER-ADMIN`), guard `User::updating` anti-self-modification, dan panggil `IamAuditLogger::log()` pada perubahan role & `pd_asal`.
  5. Perbarui `routes/web.php`:
     - Ganti `role.superadmin` → `opd.scope` pada grup `/opd/*` dan `/analytics/studio`; pastikan `/system/iam/*`, `/analytics/ai-settings`, `/analytics/map-cross-filter` tetap `role.superadmin`.
  6. Buat test: `OpdMasterPdAsalMappingTest`.
- **Gate P1:** `SUPER-ADMIN` bisa set `pd_asal` pada OPD & akun `ADMIN-OPD`; `ADMIN-OPD` melihat tepat 11 menu & ditolak `403` pada IAM/Summary MV/OPD master.

---

### P2 — OPD Data Management, Import Excel, Recap & Dashboard Utama OPD
**Tujuan:** Membuka kemandirian penuh pengelolaan dataset OPD secara terisolasi.

- **Deliverables Teknis:**
  1. Perbarui `app/Livewire/Opd/OpdList.php` & view: mode scoped `ADMIN-OPD`, field `datasetCategory` Select2, anti-SSRF pada `apiBaseUrl`, write-only credentials.
  2. Perbarui `app/Livewire/Opd/TableImportOpdExcel.php` & `app/Http/Controllers/Internal/OpdScanProgressController.php`: kunci `selectedMasterOpdId = ctx.opdId`, hapus/blokir `isCreatingNewOpd` untuk `ADMIN-OPD`, validasi `?dataset=`, isolasi token scan & temp storage, enkripsi + blind index NIK.
  3. Perbarui `app/Livewire/Opd/TableOpdDataRecap.php` & view: hapus fallback lintas OPD, tambah Tab *Ringkasan Dataset* (10 metrik aktual) + Tab *Data & Riwayat Batch* terintegrasi *Universal Dynamic Data Table*, ekspor asinkron privat.
  4. Perbarui `app/Livewire/Opd/OpdSyncRunsList.php`, `OpdCallbackLogsList.php`, `OpdMatchingCenter.php`, `OpdNikInspector.php`.
  5. Buat `app/Services/Opd/AdminOpdDashboardService.php` & `app/Livewire/Opd/AdminOpdDashboard.php` (+ integrasikan ke `App\Livewire\Page\Login\Dashboard::mount()` dan `OpdDashboard`) dengan 8 KPI aktual, grafik, peringatan kualitas data, dan *Onboarding* 7 langkah.
  6. Buat test: `OpdDataManagementIsolationTest`.
- **Gate P2:** `ADMIN-OPD A` dapat menambah dataset, import Excel, melihat rekap, dan mengakses dashboard OPD-nya tanpa bisa menyentuh data OPD B.

---

### P3 — Guided Analytics Studio & Publication Workflow (`/analytics/studio`)
**Tujuan:** Menyediakan *Guided Analytics Builder* 7 tahap non-teknis terisolasi per OPD + workflow `Draft → Publish`.

- **Deliverables Teknis:**
  1. Ekstrak inline CSS `analytics-studio-page.blade.php` ke `resources/css/components/analytics-studio.css` (Dual-Theme 5 Quad-Ancestor Dark Mode).
  2. Refaktor `app/Livewire/Analytics/AnalyticsStudioPage.php` (+ sub-komponen / service `OpdAnalyticsPublicationService`):
     - Alur 7 tahap (*Pilih Dataset → Pahami Data → Buat Indikator → Buat Grafik → Susun Dashboard → Preview & Validasi → Publikasikan*) dengan panel bantuan & *progressive disclosure*.
     - Scope ketat semua query & aksi ke `ctx.opdId`, blokir `population_master` & `cross_dataset` lintas OPD bagi `ADMIN-OPD`.
     - Auto-provision dashboard OPD (`analytics_dashboards.opd_id = ctx.opdId`) sehingga layout OPD tidak menimpa dashboard Wali Kota.
     - Validasi 6 gerbang sebelum publish + tab moderasi publikasi global khusus `SUPER-ADMIN`.
  3. Perbarui `app/Services/Analytics/Table/UniversalTableQueryService.php` & `UniversalValueFormatterService.php`:
     - Ownership check `ADMIN-OPD` pada `resolveAndAuthorizeContext()` dan `studio_preview_override`.
     - Unifikasi masking PII via `SensitiveDataAccessPolicy`.
  4. Buat test: `GuidedAnalyticsStudioIsolationTest`.
- **Gate P3:** `ADMIN-OPD` dapat membuat indikator, grafik, menyusun dashboard sendiri, melihat drilldown tabel, dan memublikasikan widget tanpa SQL dan tanpa kebocoran OPD lain.

---

### P4 — Executive Intelligence Dual-Role & Scoped NIK Inspection
**Tujuan:** Memisahkan tampilan `/executive-intelligence` (`WALIKOTA` global vs `ADMIN-OPD` instansi sendiri) dan mengamankan *Cari & Inspeksi NIK Warga*.

- **Deliverables Teknis:**
  1. Perbarui `app/Livewire/Analytics/ExecutiveIntelligenceDashboard.php` & `executive-intelligence-dashboard.blade.php`:
     - Dual-mode composition (`buildGlobalConsolidatedHeroStats` vs `buildOpdScopedHeroStats`).
     - Tab sektor strategis dinamis dari kategori/dataset milik OPD.
     - Ganti tombol `Pangkalan Data Warga` → `Rekapan Data` (`/opd/recap`), sembunyikan `Summary Data Warga MV` & `ExecutiveAiAssistant` bagi `ADMIN-OPD`.
     - Dashboard `WALIKOTA` hanya menampilkan widget `publish_status = 'published' AND published_to_executive = true`.
     - Pisahkan seluruh cache key per `scopeKey` (`global` vs `opd_{id}`).
  2. Perbarui `app/Livewire/SummaryDataWargaPkuMvPage.php` & `SummaryDataWargaPkuPage.php`:
     - Blokir `ADMIN-OPD`, perbaiki typo `'SUPERADMIN'`, dan ganti `Cache::flush()` dengan version bump spesifik.
  3. Perbarui `app/Livewire/Analytics/ExecutiveNikInspector.php` & view:
     - Scope ke `ctx.opdId`, anti-existence-leak (cek match OPD sebelum load ringkasan minimum warga SIDAK), masking NIK/KK, hapus `$sampleNiks` untuk `ADMIN-OPD`, pasang rate limiter, dan pasang **`SensitiveDataAuditLogger::log()`**.
  4. Buat test: `ExecutiveIntelligenceScopedTest` & `NikInspectionIsolationAndAuditTest`.
- **Gate P4:** `WALIKOTA` melihat konsolidasi widget terpublikasi lintas OPD + AI Wali Kota; `ADMIN-OPD` hanya melihat data & hasil NIK instansinya sendiri.

---

### P5 — Restricted Population GIS (`/kependudukan`)
**Tujuan:** Membatasi peta MapLibre, MVT tiles, filter, Detail Modal Block Rumah, dan Tab Integrasi OPD khusus survei yang cocok dengan dataset OPD sendiri.

- **Deliverables Teknis:**
  1. Perbarui `app/Services/Spatial/SpatialAuthorizationService.php`: tambah level scope `'opd_matched'` (`EXISTS` anti-duplikasi via `opd_person_matches`, `opd_dataset_records.extracted_nik_hash`, & `building_ownerships.owner_nik_hash`) + `canAccessSurvey()` + `getFrontendCapabilities()`.
  2. Perbarui `app/Services/Spatial/KependudukanMapQueryService.php`, `DynamicMapAnalyticsService.php`, dan `InternalMapDataProviderController.php`:
     - Scoped filter, scoped `dynamicLayers` & `dynamicLayerData`, scoped MVT `survey_count` & `polygonDetail` (`survey_ids` terfilter), tutup endpoint publik unauthenticated `/api/tiles/blocks/{z}/{x}/{y}.pbf`.
     - Data minimization & masking penuh di backend pada `detailKoordinat` (`nik`, `no_kk`, `nama*` masked, `no_hp = null`, sembunyikan tab `verifikasi`/`logs` untuk `ADMIN-OPD`).
  3. Perbarui `app/Services/Opd/MapOpdCatalogService.php`, `MapOpdDatasetViewerService.php`, & `resources/js/modules/map-opd-integration-hub.js`:
     - Perbaiki bug fail-open `authorizeHouseAccess()`, filter `Opd` hanya ke `ctx.opdId`, kosongkan `planned_opds`, tampilkan pesan netral *"Akses integrasi dibatasi pada data instansi Anda."*, dan seragamkan masking PII.
  4. Buat test: `PopulationGisOpdIsolationTest`.
- **Gate P5:** `ADMIN-OPD` hanya melihat titik survei cocok (termasuk non-blok, tanpa duplikasi), detail keluarga masked, dan Tab Integrasi OPD 100% terisolasi.

---

### P6 — Security Hardening, Cache/Queue Isolation, Performance & Full Regression
**Tujuan:** Memastikan seluruh jalur asinkron, export, cache, performa PostgreSQL, dan seluruh role existing teruji tanpa celah.

- **Deliverables Teknis:**
  1. Hardening Queue Jobs: `ImportOpdDynamicExcelJob`, `DeleteOpdCascadeJob`, `ExportUniversalAnalyticsTableJob` (pindah ke `storage/app/private/exports/{scopeKey}/`), `ExportKependudukanMapJob`, `HighSpeedChunkSyncJob`, `RefreshOpdNikJob`, dan `SchedulerTaskDownloadController`.
  2. Audit `EXPLAIN ANALYZE` pada query `EXISTS` GIS `opd_matched` terhadap 370k+ `opd_dataset_records` dan 72k+ `form_answers` (target `< 150ms`).
  3. Pen-test cross-OPD menyeluruh & regression test seluruh role: `OpdCacheAndQueueIsolationTest` + `ExistingRolesRegressionTest`.
  4. Jalankan `vendor/bin/pint --dirty --format agent`, `npm run build`, dan verifikasi visual Light Mode & Dark Mode (5 Quad-Ancestor Selectors) serta mobile responsive pada seluruh halaman terdampak.
- **Gate P6:** Seluruh 28 Acceptance Criteria di [README.md](file:///Users/rasyidabdulhalim/Herd/SIDAK/docs/modules/admin-opd/README.md) tercentang lulus 100%.

---

## 3. Strategi Rollback Aman (Zero Data Loss)

1. **Rollback Fungsional Instan (Feature Flag):** Daftarkan feature flag `admin_opd_module` di `iam_feature_flags` sehingga jika ditemukan anomali produksi, `SUPER-ADMIN` dapat menonaktifkan akses `ADMIN-OPD` seketika tanpa *downtime* dan tanpa mengganggu `SUPER-ADMIN`, `WALIKOTA`, maupun surveyor lapangan.
2. **Rollback Migrasi Database:** Seluruh migrasi P0 bersifat **aditif** (`ADD COLUMN NULL` & `CREATE INDEX`). `down()` cukup men-drop kolom dan indeks baru tanpa pernah menghapus data existing di `users`, `opds`, `opd_datasets`, `opd_dataset_records`, `analytics_indicators`, maupun `persons`.

---

## 4. Checklist Handoff untuk Agent AI Implementator Berikutnya

Sebelum memulai implementasi setiap fase (`P0` → `P6`), Agent AI wajib:
1. Membaca `AGENTS.md` dan aturan terkait pada `.agents/rules/index.md` (`dark-mode-standard.md`, `select2-standards.md`, `livewire-loading-states.md`, `responsive-tabs.md`, `standard-table-and-grid-template.md`, `import-wizard-standard.md`, `progressive-shimmer-and-query-performance.md`, `bulk-action-scheduler-task-standard.md`, `testing-password-safety.md`).
2. Mengikuti spesifikasi eksak pada dokumen modul yang relevan di `docs/modules/admin-opd/*.md`.
3. Mengerjakan **1 fase secara tuntas** beserta automated tests (`DatabaseTransactions` + Factory) dan memverifikasi kelulusan test sebelum berlanjut ke fase berikutnya.
4. Tidak pernah mengubah password akun pengguna/admin yang sudah ada di database maupun menulis filter frontend sebagai pengganti otorisasi backend.
