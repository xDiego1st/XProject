# Arsitektur Sistem Multi-OPD Data Governance (`ADMIN-OPD`)

> **Dokumen:** `docs/modules/admin-opd/ARCHITECTURE.md`  
> **Lingkup:** Arsitektur menyeluruh Multi-Tenant berbasis OPD, *Single Source of Truth* untuk ownership, lapisan service terpusat, perubahan skema database minimal-aditif, dan integrasi lintas modul SIDAK Pekanbaru.

---

## 1. Visi Arsitektur: Logical Multi-Tenancy di Atas Shared Infrastructure

SIDAK Pekanbaru **tidak** memecah database per-OPD (*database-per-tenant*), karena seluruh nilai strategis SIDAK justru terletak pada kemampuan **pencocokan identitas kependudukan lintas OPD** (`persons`, `kk_anggotas`, `buildings`, `form_answers`) dan **konsolidasi eksekutif Wali Kota**.

Oleh karena itu, arsitektur yang paling tepat, aman, dan berkinerja tinggi adalah **Shared-Database, Strict Row-Level Logical Multi-Tenancy dengan Otorisasi Terpusat (`OpdScopeResolverService`)**:
- **Identitas Tenant Otoritatif:** `opds.id` yang di-resolve secara deterministik dari `users.pd_asal` → `opds.pd_asal` (normalisasi `UPPER(TRIM(...))`).
- **Ownership Inheritance (Pewarisan Kepemilikan):** Semua entitas anak (`opd_dataset_records`, `opd_dataset_record_histories`, `opd_dataset_schemas`, `opd_dataset_fields`, `opd_dataset_connections`, `opd_ingestion_batches`, `opd_person_matches`, `opd_nik_sync_states`, `opd_callback_events`, `opd_sync_runs`) **mewarisi kepemilikan** melalui `dataset_id → opd_datasets.opd_id → opds.id` tanpa perlu menduplikasi kolom `pd_asal` ke semua tabel.
- **Lapisan Analitik & Publikasi Terpisah per Scope:** Setiap OPD memiliki workspace dashboard sendiri (`analytics_dashboards.opd_id = opds.id`), sementara dashboard global Wali Kota (`walikota-executive-intelligence`, `opd_id IS NULL`) mengagregasi widget dari berbagai OPD yang berstatus `publish_status = 'published'`.

---

## 2. Diagram Arsitektur Kepemilikan OPD (Mermaid #1)

```mermaid
flowchart TB
    subgraph AUTH["1. Identity & Tenant Resolution Layer"]
        U["Authenticated User\n(users.id, users.pd_asal, roles)"]
        RESOLVER["OpdScopeResolverService\n(app/Services/Opd/Governance/)"]
        CTX["OpdTenantContext DTO\n(mode: GLOBAL | OPD_SCOPED | DENIED,\nopdId, pdAsalNormalized, allowedDatasetIds)"]
        U --> RESOLVER --> CTX
    end

    subgraph MASTER["2. Authoritative OPD Master (Single Source of Truth)"]
        OPD["opds\n(id, code, name, pd_asal UNIQUE NORM,\nis_active, is_top_secret)"]
        DS["opd_datasets\n(id, opd_id FK, code, name, category,\nintegration_channel, sensitivity_level)"]
        OPD -->|"1 : N"| DS
    end

    subgraph DATA_CHILDREN["3. Inherited Data Assets (Via dataset_id)"]
        CONN["opd_dataset_connections\n(API Encrypted Credentials & Excel Config)"]
        SCH["opd_dataset_schemas\n& opd_dataset_fields"]
        BATCH["opd_ingestion_batches\n& opd_sync_runs & opd_callback_events"]
        REC["opd_dataset_records\n& opd_dataset_record_histories"]
        MATCH["opd_person_matches\n(person_id <-> record_id via HMAC Blind Index)"]
        DS --> CONN & SCH & BATCH & REC & MATCH
    end

    subgraph ANALYTICS["4. Analytics & Publication Layer"]
        IND["analytics_indicators\n(dataset_id, owner_opd_id, publish_status)"]
        VIZ["analytics_visualizations\n(indicator_id FK)"]
        DD["analytics_drilldown_configs\n(dataset_id, indicator_id)"]
        DASH_OPD["analytics_dashboards\n(opd_id = X, target_role = ADMIN-OPD)"]
        DASH_WK["analytics_dashboards\n(opd_id = NULL, target_role = WALIKOTA)"]
        WID["analytics_dashboard_widgets\n(dashboard_id, publish_status, is_visible)"]
        DS --> IND
        IND --> VIZ & DD
        IND & VIZ --> WID
        WID --> DASH_OPD
        WID -->|"Published Only"| DASH_WK
    end

    subgraph GIS["5. Population Core & Restricted GIS Layer"]
        POP["SIDAK Core Population\n(persons, kks, kk_anggotas,\nbuildings, form_answers)"]
        MAP["KependudukanMapQueryService\n(EXISTS match to owned dataset_ids)"]
        MATCH -->|"person_id / nik_hash"| POP
        POP --> MAP
    end

    CTX -->|"Fail-Closed Policy & Scoped Queries"| MASTER & ANALYTICS & GIS
```

---

## 3. Komponen Layanan Terpusat Baru (`app/Services/Opd/Governance/`)

Agar tidak ada controller, komponen Livewire, atau job yang mengimplementasikan logika `pd_asal` secara berbeda-beda, dibangun **4 komponen fondasi terpusat**:

| Komponen | Lokasi File Target | Tanggung Jawab Tunggal (*Single Responsibility*) |
|---|---|---|
| **`OpdTenantContext`** | `app/DTO/Opd/OpdTenantContext.php` | Value Object *immutable* berisi: `mode` (`global`, `opd_scoped`, `denied`), `actorId`, `rawPdAsal`, `normalizedPdAsal`, `opdId` (`?int`), `opdCode` (`?string`), `opdName` (`?string`), `isTopSecretOpd` (`bool`), `denialReason` (`?string`). |
| **`OpdScopeResolverService`** | `app/Services/Opd/Governance/OpdScopeResolverService.php` | Service *request-scoped* (registered via `$this->app->scoped(...)` di `AppServiceProvider`) yang me-resolve `User → OpdTenantContext`, menyediakan helper `normalizePdAsal(?string): ?string`, `allowedDatasetIds(User): array`, `applyOpdScope(Builder, User)`, `applyDatasetScope(Builder, User)`, `applyIndicatorScope(Builder, User)`, dan `assertOwnsDataset(User, int|OpdDataset)`. |
| **`OpdGovernancePolicy` & Model Policies** | `app/Policies/OpdPolicy.php`, `app/Policies/OpdDatasetPolicy.php`, `app/Policies/AnalyticsIndicatorPolicy.php`, `app/Policies/AnalyticsVisualizationPolicy.php`, `app/Policies/AnalyticsDashboardWidgetPolicy.php` | Menegakkan otorisasi objek-level (`view`, `create`, `update`, `delete`, `import`, `sync`, `publish`, `unpublish`, `export`) menggunakan `OpdScopeResolverService` + permission Spatie/IAM. Memperbarui `OpdDataSourcePolicy` agar menghapus role mati `ADMIN-INTEGRASI-OPD` dan beralih ke `OpdScopeResolverService`. |
| **`EnsureOpdScopeAccess` Middleware** | `app/Http/Middleware/EnsureOpdScopeAccess.php` | Middleware rute (`opd.scope`) yang menggantikan `role.superadmin` pada rute bersama (`/opd/*`, `/analytics/studio`). Mengizinkan `SUPER-ADMIN` langsung, atau `ADMIN-OPD` **hanya jika** memiliki permission rute terkait **dan** `OpdScopeResolverService::resolve($user)->isOperational()` (memiliki `pd_asal` valid yang terpetakan ke `opds` aktif). |

---

## 4. Strategi Perubahan Skema Database (Minimal, Aditif & Zero-Duplication)

Sesuai hasil audit `db_sidak`, **10 tabel inti Multi-OPD sudah memiliki relasi kepemilikan yang kuat melalui `opds.id` dan `opd_datasets.id`**. Oleh karena itu:
- **TIDAK menambahkan `pd_asal` ke tabel** `opd_datasets`, `opd_dataset_records`, `opd_dataset_record_histories`, `opd_dataset_schemas`, `opd_dataset_fields`, `opd_dataset_connections`, `opd_ingestion_batches`, `opd_person_matches`, `opd_nik_sync_states`, `opd_sync_runs`, `opd_callback_events`, maupun `integrasi_opd_search_index`.
- **HANYA menambahkan kolom minimal-aditif pada 5 tabel** yang memang belum memiliki referensi kepemilikan atau status publikasi:

### 4.1 Tabel `opds` (Mapping `pd_asal`)
- Tambah kolom:
  - `pd_asal` (`VARCHAR(100) NULL`) — key resmi penghubung akun `ADMIN-OPD`.
- Tambah indeks PostgreSQL:
  - **Partial Unique Functional Index**:
    ```sql
    CREATE UNIQUE INDEX uq_opds_pd_asal_normalized
    ON opds (UPPER(TRIM(pd_asal)))
    WHERE pd_asal IS NOT NULL AND TRIM(pd_asal) <> '' AND deleted_at IS NULL;
    ```
  - Menjamin di level engine database bahwa dua instansi OPD aktif **tidak pernah** bisa memiliki `pd_asal` yang sama meskipun beda huruf besar/kecil atau spasi (e.g. `'Disnaker '` vs `'DISNAKER'`).

### 4.2 Tabel `users` (Indeks Pencarian `pd_asal` Tanpa Kolom Baru)
- **TIDAK menambah kolom baru** — memakai `users.pd_asal` existing.
- Tambah indeks fungsional PostgreSQL untuk mempercepat lookup admin OPD per instansi & audit dampak perubahan `opds.pd_asal`:
  ```sql
  CREATE INDEX idx_users_pd_asal_normalized
  ON users (UPPER(TRIM(pd_asal)))
  WHERE pd_asal IS NOT NULL AND deleted_at IS NULL;
  ```

### 4.3 Tabel `analytics_dashboards` (Pemisahan Dashboard Global vs Dashboard OPD)
- Tambah kolom:
  - `opd_id` (`BIGINT NULL`, FK → `opds.id` `ON DELETE CASCADE`) — `NULL` untuk dashboard eksekutif global (`walikota-executive-intelligence`), berisi `opds.id` untuk dashboard milik masing-masing OPD (`opd-executive-{opd_code}`).
- Tambah indeks:
  - `UNIQUE (opd_id) WHERE opd_id IS NOT NULL` (1 dashboard default per instansi OPD).

### 4.4 Tabel `analytics_indicators` & `analytics_visualizations` (Ownership & Publication Lifecycle)
- Pada `analytics_indicators`:
  - `owner_opd_id` (`BIGINT NULL`, FK → `opds.id` `ON DELETE CASCADE`) — di-backfill dari `opd_datasets.opd_id` untuk seluruh indikator berbasis dataset OPD; `NULL` khusus indikator global `population_master` milik `SUPER-ADMIN`.
  - `publish_status` (`VARCHAR(20) NOT NULL DEFAULT 'published'`) — nilai kanonik sesuai D5: `'draft'`, `'published'`, `'archived'`. (Default `'published'` pada migrasi agar 9 indikator existing tetap tampil tanpa regresi; default `'draft'` pada pembuatan baru oleh `ADMIN-OPD`).
  - `published_at` (`TIMESTAMP NULL`), `published_by` (`BIGINT NULL`, FK → `users.id` `ON DELETE SET NULL`).
- Pada `analytics_visualizations`:
  - Ownership diturunkan langsung dari `indicator_id → analytics_indicators.owner_opd_id` (tidak perlu kolom `opd_id` duplikat).
  - Tambah `publish_status` (`VARCHAR(20) NOT NULL DEFAULT 'published'`), `published_at` (`TIMESTAMP NULL`), `published_by` (`BIGINT NULL`).

### 4.5 Tabel `analytics_dashboard_widgets` (Kontrol Publikasi Widget ke Executive Wali Kota)
- Tambah kolom:
  - `owner_opd_id` (`BIGINT NULL`, FK → `opds.id` `ON DELETE CASCADE`) — pemilik widget (`NULL` = widget global `SUPER-ADMIN`).
  - `publish_status` (`VARCHAR(20) NOT NULL DEFAULT 'published'`) — `'draft'`, `'published'`, `'archived'` (kendali penuh milik `ADMIN-OPD` pemiliknya sesuai D5).
  - `published_to_executive` (`BOOLEAN NOT NULL DEFAULT true` untuk data existing; `false` untuk draft baru `ADMIN-OPD`) — menandai apakah widget dipublikasikan ke *Executive Intelligence Wali Kota*.
  - `published_at` (`TIMESTAMP NULL`), `published_by` (`BIGINT NULL`, FK → `users.id` `ON DELETE SET NULL`).
- Tambah indeks komposit:
  - `idx_adw_exec_publish (dashboard_id, publish_status, is_visible, sort_order)`
  - `idx_adw_owner_opd (owner_opd_id, publish_status, is_visible)`

### 4.6 Perbaikan Integritas Data Existing (Data Fix Migration)
- Perbaiki baris `opd_datasets` berklasifikasi `sensitivity_level = 'top_secret'` (termasuk row #14 `dp3a_kasus_kekerasan_perempuan_anak`) agar `allow_gis_indexing = false` secara konsisten di DB dan pada hook `OpdDataset::saving`.

---

## 5. Integrasi Lintas Modul Existing Tanpa Regresi

| Modul Existing | Perubahan Minimal yang Dilakukan | Modul / Perilaku yang Dipertahankan 100% |
|---|---|---|
| **IAM Center (`/system/iam/*`)** | Tambah role `ADMIN-OPD` (lv 3, eksklusif single-role sesuai D3), 15+ permission granular baru, grup permission `analytics_studio`, serta entri menu di `SidebarMenuRegistry`. | Seluruh mekanisme Spatie, `AuthorizationService`, `EffectivePermissionService`, `IamAccessManager`, `IamUserOverride`, `IamFeatureFlag`, dan blokir `/system/iam/*` khusus `SUPER-ADMIN`. |
| **Manajemen Pengguna (`/data/user/{role}/list`)** | Tambah field `pd_asal` (Select2 dari `opds` ter-map, wajib saat role = `ADMIN-OPD`) di `UserFormModal` & `TableUserList`, eksklusivitas single-role `ADMIN-OPD`, + audit ke `IamAuditLogger`. | Modul 39 *Role Visibility & Hierarchical Scoping*, *Self-Role Concealment*, dan proteksi password existing. |
| **Master OPD, Import & Recap (`/opd/*`)** | Ganti `role.superadmin` → `opd.scope`; tambah input `pd_asal` (Select2 saran `users.pd_asal` + custom, konfirmasi dampak mutasi per D1/D2) di `#modalOpdForm` (khusus `SUPER-ADMIN`); kewenangan penuh dataset sendiri per D4 + scope `OpdScopeResolverService` di `OpdList`, `TableImportOpdExcel`, `TableOpdDataRecap`, `OpdDashboard`, `OpdSyncRunsList`, `OpdCallbackLogsList`, `OpdMatchingCenter`, `OpdNikInspector`. | Arsitektur 12 sektor multi-dataset, *Safe Cascading Delete Wajib Password*, `ImportOpdDynamicExcelJob` (*Scheduler Task V.1.0*), dan `OpdDynamicImportService`. |
| **Analytics Studio (`/analytics/studio`)** | Ganti `role.superadmin` → `opd.scope`; hadirkan **Guided Wizard 7-Langkah khusus `ADMIN-OPD`** (D9) dengan auto-publish langsung (`draft → published`, D5) + pengelolaan Map Layer/Filter dataset sendiri; pertahankan seluruh tab teknis eksisting untuk `SUPER-ADMIN`. | `AnalyticsQueryEngine`, `AnalyticsRuleCompiler`, `DatasetProfilerService`, `AnalyticsSchemaGuardService`, dan `UniversalTableQueryService` (1:1 query parity). |
| **Executive Intelligence (`/executive-intelligence`)** | Dual-mode view (`global` untuk `WALIKOTA`/`SUPER-ADMIN`/`ADMIN` vs `opd_scoped` untuk `ADMIN-OPD` dengan benchmark agregat penduduk/KK kota read-only per D6); pisahkan cache key per `opd_id`; tombol `Rekapan Data`, sembunyikan AI Assistant & Summary MV untuk `ADMIN-OPD`; scope `ExecutiveNikInspector` + tombol Reveal ter-audit (D7) + pasang `SensitiveDataAuditLogger`. | Tampilan dan seluruh fitur `WALIKOTA` & `SUPER-ADMIN` (termasuk AI Assistant Wali Kota, Hero Card 4 pilar, dan Summary MV). |
| **Population GIS (`/kependudukan`)** | Tambah level scope `'opd_matched'` pada `SpatialAuthorizationService` & `KependudukanMapQueryService` menggunakan `EXISTS` anti-duplikasi; tampilkan seluruh penghuni rumah cocok secara masked + Reveal hanya warga cocok (D8); scope `MapOpdCatalogService` & `MapOpdDatasetViewerService` hanya ke OPD sendiri; tutup `/api/tiles/blocks/{z}/{x}/{y}.pbf` dengan `auth` (D10). | MapLibre GL JS, PostGIS MVT tiles (`spatial-mvt-blocks.js`), viewport clustering/points (`spatial-viewport-points.js`), basemap switcher, dan seluruh kapabilitas role wilayah & `SUPER-ADMIN`/`WALIKOTA`. |

---

## 6. Kebijakan Konfigurasi Global Publikasi (`iam_settings`)

Sesuai Keputusan **D5**, publikasi widget oleh `ADMIN-OPD` bersifat **auto-publish mandiri langsung** (`draft → published`) setelah lulus validasi teknis & keamanan (skema valid, bukan `top_secret`), tanpa antrean approval maupun tombol disable dari `SUPER-ADMIN`. Konfigurasi operasional pada `iam_settings` (existing):

| Key (`iam_settings.key`) | Tipe | Default | Fungsi |
|---|---|---|---|
| `opd_analytics.max_published_widgets_per_opd` | `integer` | `12` | Batas wajar jumlah widget terpublikasi per OPD ke dashboard Wali Kota agar halaman eksekutif tetap cepat & terkurasi. |
| `opd_gis.allow_admin_opd_export_matched` | `boolean` | `false` | Mengontrol apakah `ADMIN-OPD` boleh mengekspor tabulasi spasial hasil matching (dengan NIK/KK tetap ter-masking). |
