# Isolasi Cache, Queue, Background Jobs & Scheduler (`ADMIN-OPD`)

> **Dokumen:** `docs/modules/admin-opd/CACHE_AND_JOBS.md`  
> **Lingkup:** Audit lengkap & spesifikasi isolasi seluruh cache key per tenant OPD, validasi ownership ulang di dalam Queue Jobs (`TrackedJob` *Scheduler Task V.1.0* & `App\Jobs\Opd\*`), pemindahan ekspor ke private storage, pengamanan `OpdScanProgressController`, serta sinkronisasi scheduler per-dataset.

---

## 1. Alur Validasi Cache & Queue Multi-OPD

```mermaid
flowchart LR
    subgraph REQ["HTTP / Livewire Request"]
        U["Actor (SUPER-ADMIN | WALIKOTA | ADMIN-OPD)"]
        CTX["OpdScopeResolverService::resolve(user)\n-> scopeKey: 'global' | 'opd_{opdId}'"]
        U --> CTX
    end

    subgraph CACHE["1. Tenant-Isolated Cache Layer"]
        CK["Cache Key Wajib:\n{module}:{resource}:v{N}:{scopeKey}:v{scopeVer}:{filterHash}"]
        INV["Invalidation Terisolasi:\nOPD X hanya bump exec_opd_cache_ver:{X}\n& flush dataset milik X (TIDAK Cache::flush!)"]
        CTX --> CK
    end

    subgraph QUEUE["2. Queue & TrackedJob Layer (Zero Trust Payload)"]
        DISP["Dispatch Job:\nSimpan actorUserId, expectedOpdId, datasetId\n(TIDAK simpan pd_asal string mentah\n& TIDAK simpan NIK plaintext!)"]
        HANDLE["Inside Job::handle():\n1. Muat ulang User dari DB\n2. Re-resolve OpdScopeResolverService::resolve(actor)\n3. Verifikasi dataset.opd_id === ctx.opdId\n4. Tolak & Log SecurityEvent jika mismatch/revoked"]
        OUT["Output & Audit:\n- Storage privat: storage/app/private/exports/opd_{id}/\n- JobProgress: tag user_id & opd_id\n- ScheduledTaskLog: redaksi PII & secret"]
        CTX --> DISP --> HANDLE --> OUT
    end
```

---

## 2. Matriks Refactoring Cache Key (Zero Cross-OPD Contamination)

Hasil audit mengidentifikasi **14 kelompok cache key** yang saat ini bersifat global atau hanya memakai nama role (sehingga dua `ADMIN-OPD` dari `DISNAKER` dan `BAPENDA` berisiko membaca cache satu sama lain!). Setiap key wajib direfaktor mengikuti standar berikut:

| Modul / Service | Cache Key Saat Ini (Rentan Bocor / Global) | Standar Cache Key Target (Tenant-Isolated) | Strategi Invalidasi |
|---|---|---|---|
| **OPD Mapping Registry** *(Baru)* | *(belum ada)* | `opd:pd_asal_registry:v1` (TTL 300s) | Otomatis di-flush pada `Opd::saved`, `Opd::deleted`, `Opd::restored` |
| **Executive Hero Stats** (`ExecutiveIntelligenceDashboard`) | `exec_consolidated_hero_stats_v4:v{ver}` | Global: `exec:global:hero_stats:v5:v{globalVer}`<br>OPD: `exec:opd_{opdId}:hero_stats:v1:v{opdVer}` | OPD refresh hanya menaikkan `exec_opd_cache_ver:{opdId}` |
| **Executive Freshness & Overview** | `exec:freshness_overview:v2:v{ver}` | Global: `exec:global:freshness:v3:v{globalVer}`<br>OPD: `exec:opd_{opdId}:freshness:v1:v{opdVer}` | Saat dataset/batch OPD berubah |
| **Executive Regional Matrix** | `exec:regional_matrix:v4:v{ver}` | Global: `exec:global:regional_matrix:v5:v{globalVer}`<br>OPD: `exec:opd_{opdId}:regional_matrix:v1:v{opdVer}` | Saat dataset/matching OPD berubah |
| **Executive KPI & Viz Widgets** | `exec:kpi_widget:v1:{wid}:{md5(filters+roles+ver)}` | `exec:{scopeKey}:kpi_widget:v2:{wid}:{md5(filters+scopeKey+canUnmask+ver)}`<br>`exec:{scopeKey}:viz_widget:v2:{wid}:{md5(filters+scopeKey+canUnmask+ver)}` | Memasukkan `scopeKey` (`global` vs `opd_{id}`) & `canUnmask` ke dalam hash! |
| **Executive Map Layers** | `exec:map_layers:v2:v{ver}` | `exec:{scopeKey}:map_layers:v3:v{ver}` | Saat `AnalyticsMapLayer` / dataset berubah |
| **Analytics Query Engine** (`AnalyticsQueryEngine`) | `analytics_ind_v4:{id}:v{ver}:{md5(...+role)}` | `analytics_ind_v5:{scopeKey}:{id}:v{ver}:{md5(...+scopeKey)}` | Bumped saat dataset/indikator berubah |
| **Dataset Profiler Summary** (`DatasetProfilerService`) | `analytics_datasets_summary_v2:s{sv}:c{cv}:d{ms}` | `analytics_datasets_summary_v3:{scopeKey}:s{sv}:c{cv}:d{ms}` | Per-OPD tidak pernah membaca daftar profil dataset OPD lain |
| **Executive NIK Inspector** | `exec:nik_inspect:v1:v{ver}:{uid}:{nikHash}` | `exec:nik_inspect:v2:{scopeKey}:v{ver}:u{uid}:{nikHash}` | Jika `pd_asal` user berubah, `scopeKey` otomatis berbeda |
| **Dashboard Utama `ADMIN-OPD`** | `opd:dashboard:system_health:v1`, `opd:master_list_summary:v1` | `opd:admin_dashboard:v1:opd_{opdId}:v{opdVer}` | Di-flush saat import/sync/widget OPD berubah |
| **OPD Matching Center** (`OpdMatchingCenter`) | `opd:matching_center_metrics:v1` | `opd:matching_center_metrics:v2:{scopeKey}` | Di-flush saat `resolveManually` / import OPD |
| **GIS MVT Tiles & Viewport** (`InternalMapDataProviderController`) | `mvt_block_tile_v2_e{ep}_{z}_{x}_{y}_{only}_{scope}`<br>`viewport_clusters_v2_e{ep}_{hash}`<br>`internal_map_telemetry_meta_v2_e{ep}_{scope}` | Pastikan `$scope` untuk `ADMIN-OPD` adalah **`opd_{opdId}_ds_{md5(allowedDatasetIds)}`** dan sertakan `opd_data_epoch:{opdId}` dalam key! | Saat import/matching OPD X selesai, bump `opd_data_epoch:{opdId}` tanpa mem-flush cache kota! |
| **Scan Progress & Import Preview** (`TableImportOpdExcel`, `OpdScanProgressController`) | `opd_scan:{token}` | Tetap keyed by UUID token + simpan `user_id` & `opd_id` di payload cache, wajib divalidasi di controller; preview cache: `opd_import_preview:opd_{opdId}:u_{uid}:{uuid}` | TTL 1 jam + otomatis dihapus saat import selesai |
| **Summary Data Warga MV** (`SummaryDataWargaPkuMvPage`) | `dashboard_summary_mv:v1:{slug}:{filterHash}` + **`Cache::flush()` BUG!** | **WAJIB HAPUS `Cache::flush()`!** Ganti dengan bump versi key `dashboard_summary_mv_ver:{slug}` (tanpa menghapus cache modul lain maupun cache tenant OPD). | Aman, terisolasi per slug MV |

---

## 3. Audit & Hardening Queue Jobs & Background Tasks

Seluruh operasi massal (import Excel, ekspor tabel, sinkronisasi API massal, dan reset/hapus dataset) tetap menggunakan arsitektur **Scheduler Task V.1.0** (`App\Jobs\Tracked\TrackedJob` + `WithJobProgress` + `<x-custom.job-progress-overlay />` + `scheduled_task_logs`) dan antrean khusus `bulk` / `opd-sync`.

### 3.1 Aturan Wajib pada Setiap Job (`handle()` Re-Validation)
**Job TIDAK BOLEH mempercayai `pd_asal` atau `opd_id` yang dikirim lewat constructor/payload tanpa memverifikasi ulang terhadap database saat `handle()` dijalankan** (karena antara waktu dispatch dan eksekusi di worker, role atau `pd_asal` user bisa saja telah dicabut `SUPER-ADMIN`, atau payload bisa dimanipulasi):

| Job Class | Queue | Celah Saat Ini | Perbaikan Wajib (`handle()` & Payload) |
|---|---|---|---|
| **`ImportOpdDynamicExcelJob`** | `bulk` | Tidak memvalidasi ulang kepemilikan `$this->datasetId` oleh `$this->actorUserId`; menyimpan temp file di path umum. | 1. Simpan `expectedOpdId` & `actorUserId` (bukan `pd_asal` mentah).<br>2. Di awal `handle()` (dan setiap *continuation slice*!), muat `User::find($this->actorUserId)`, resolve `OpdScopeResolverService::resolve($actor)`, dan verifikasi `$targetDataset->opd_id === $ctx->opdId` (kecuali `SUPER-ADMIN`).<br>3. Verifikasi `opd_ingestion_batches.dataset_id` tidak bisa berpindah kepemilikan.<br>4. Tag `JobProgress` dengan `user_id` & `opd_id`; bersihkan file temp privat saat selesai/gagal; bump `opd_data_epoch:{opdId}` & `exec_opd_cache_ver:{opdId}`. |
| **`DeleteOpdCascadeJob`** | `bulk` | Tidak memverifikasi ulang apakah `$actor` berhak atas `$targetType`/`$targetId` di dalam `handle()`. | 1. Jika `$this->targetType === 'opd'`, wajib `$actor->hasRole('SUPER-ADMIN')` (tolak `ADMIN-OPD` mutlak).<br>2. Jika `'dataset'` atau `'reset_dataset'`, wajib verifikasi `$dataset->opd_id === $ctx->opdId` (atau `SUPER-ADMIN`) + permission `opd.datasets.manage_own`. |
| **`ExportUniversalAnalyticsTableJob`** | `bulk` | Menulis file ekspor ke **`storage/app/public/exports`** (berpotensi dapat diakses publik via symlink!). | 1. Pindahkan output ke **`storage/app/private/exports/{scopeKey}/`** (`storage/app/private/exports/opd_{opdId}/` untuk `ADMIN-OPD`).<br>2. `UniversalTableQueryService::fetchPage()` & `streamChunks()` memvalidasi kepemilikan `$actor` ulang saat eksekusi.<br>3. Simpan `user_id` & `opd_id` di `JobProgress`; `SchedulerTaskDownloadController` memvalidasi `ownerId === auth()->id()` **dan** jika `ADMIN-OPD`, memvalidasi `task['opd_id'] === $ctx->opdId`.<br>4. Auto-prune file ekspor privat setelah 24 jam via scheduled task. |
| **`ExportKependudukanMapJob`** | `bulk` | Perlu memastikan scope `opd_matched` & masking NIK/KK diterapkan penuh saat export. | Memakai `KependudukanMapQueryService::buildBaseSurveyQuery()` dengan `$actor` asli → otomatis mengekspor hanya survei yang cocok dengan OPD sendiri dengan NIK/KK/no_hp masked, ke storage privat. |
| **`HighSpeedChunkSyncJob` & `ChunkSyncOpdJob` & `SyncNikToOpdJob` & `RefreshOpdNikJob`** | `opd-sync` | Menyimpan daftar NIK plaintext di payload job `jobs` / `failed_jobs` & mencetak NIK plaintext saat error log; `cancelRunningSync()` di `OpdDashboard` menghapus seluruh queue `opd-sync` lintas OPD! | 1. Simpan `datasetId` & `opdId` eksplisit + `initiatedBy` pada `OpdSyncRun`; validasi `$dataset->opd_id` saat `handle()`.<br>2. Ganti pembatalan sync untuk `ADMIN-OPD` agar **hanya** menandai `opd:sync_run:cancelled:{runId}` untuk `runId` milik dataset OPD-nya sendiri (DILARANG menghapus `jobs` queue `opd-sync` milik OPD lain atau memanggil `queue:restart`!).<br>3. Sejalan dengan *Data Protection PRD*, migrasikan payload job dari NIK plaintext ke `person_id[]` / ciphertext + redaksi error log agar 0 NIK plaintext di `failed_jobs` & `scheduled_task_logs`. |

---

## 4. Scheduler & Sinkronisasi Terjadwal Per-Dataset

1. **Sinkronisasi Per Dataset (`DailyOpdSyncCommand` / `opd:sync-daily`):**
   - Evaluasi `opd_dataset_connections.schedule_cron` secara independen per `opd_datasets.id` (hanya dataset dengan `is_active = true`, `opds.is_active = true`, dan `channel_type IN ('api', 'hybrid')`).
   - Setiap `OpdSyncRun` wajib menyimpan `dataset_id` (dan `opd_id` legacy jika ada) sehingga log, metrik, retry, dan pembatalan terisolasi penuh antar-OPD.
   - Pastikan seluruh scheduled job memakai `->withoutOverlapping()` + `->onOneServer()` (mengikuti konvensi `routes/console.php`).
2. **Isolasi Tampilan `scheduled_task_logs` & `JobProgress`:**
   - `ADMIN-OPD` **tidak** memiliki akses ke `/system/scheduler-monitor` maupun `/system/queue-monitor` (tetap khusus `SUPER-ADMIN`).
   - Pada `<x-custom.job-progress-overlay />` (`WithJobProgress`), endpoint polling status progres wajib memastikan `$task['user_id'] === auth()->id()` agar `ADMIN-OPD` hanya melihat progres tugas miliknya sendiri.
3. **Log Error Bebas Kebocoran Lintas OPD:**
   - Pesan kegagalan yang dicatat ke `JobProgress::fail()`, `opd_ingestion_batches.error_summary`, dan `scheduled_task_logs.output` wajib melalui `UserActivityLogger::sanitize()` untuk men-strip API key, token, password, dan NIK 16-digit sebelum disimpan.
