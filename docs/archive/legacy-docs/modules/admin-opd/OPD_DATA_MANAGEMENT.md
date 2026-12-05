# Manajemen Sumber Data, Integrasi API & Import Excel OPD

> **Dokumen:** `docs/modules/admin-opd/OPD_DATA_MANAGEMENT.md`  
> **Lingkup:** Pemisahan kewenangan `SUPER-ADMIN` vs `ADMIN-OPD` pada `/opd/sources` (`OpdList`), `/opd/import` (`TableImportOpdExcel`), konfigurasi koneksi API (`opd_dataset_connections`), pemetaan skema/NIK, dan riwayat sinkronisasi (`/opd/sync-runs`, `/opd/callback-logs`).

---

## 1. Pemisahan Kewenangan: Master Instansi vs Dataset OPD

Prinsip utama BAGIAN 5: **pisahkan pengelolaan Master Instansi OPD (`opds`) dari pengelolaan Dataset OPD (`opd_datasets`, `opd_dataset_connections`, `opd_dataset_schemas`, `opd_dataset_fields`)**.

| Kapabilitas pada `/opd/sources` | `SUPER-ADMIN` | `ADMIN-OPD` (Scoped `ctx.opdId`) | Guard Backend |
|---|---|---|---|
| Melihat seluruh 12+ instansi OPD | ✅ Ya | ❌ Hanya 1 instansi miliknya sendiri | `OpdScopeResolverService::applyOpdScope()` |
| Tambah / Edit / Hapus Master Instansi OPD (`#modalOpdForm`) | ✅ Ya | ❌ Ditolak `403` | `opd.master.manage` (`OpdPolicy::manageMaster`) |
| Mengatur / mengubah `opds.pd_asal` | ✅ Ya | ❌ Ditolak `403` (Read-only badge di header) | `opd.master.manage` |
| Mengaktifkan / menonaktifkan instansi OPD (`is_active`) | ✅ Ya | ❌ Ditolak `403` | `opd.master.manage` |
| Mengubah urutan global kartu OPD (`reorderOpds`) | ✅ Ya | ❌ Ditolak `403` | `opd.master.manage` |
| Menambah / Mengedit Dataset baru di bawah instansinya | ✅ Semua OPD | ✅ **Hanya `opd_id = ctx.opdId`** (D4: kewenangan penuh dataset sendiri) | `opd.datasets.manage_own` + `datasetOpdId` dipaksa di server |
| Mengatur koneksi API, endpoint, token, schedule, & retry | ✅ Semua OPD | ✅ **Hanya dataset milik sendiri** (dengan validasi anti-SSRF) | `opd.sources.manage_own` + `assertOwnsDataset()` |
| Mengatur skema kolom, tipe data, kategori, & mapping NIK | ✅ Semua OPD | ✅ **Hanya dataset milik sendiri** | `opd.datasets.manage_own` + `assertOwnsDataset()` |
| Mengatur klasifikasi sensitivitas (`sensitivity_level`) & `allow_gis_indexing` | ✅ Semua OPD | ✅ **Hanya dataset milik sendiri** *(pagar otomatis: `top_secret` selalu memaksa `allow_gis_indexing = false`; instansi `opds.is_top_secret = true` tidak dapat diturunkan)* | `opd.datasets.manage_own` + `OpdDataset::saving` invariant |
| Test koneksi API & Trigger Sync Manual dataset | ✅ Semua OPD | ✅ **Hanya dataset milik sendiri** | `opd.sync.execute_own` + `assertOwnsDataset()` |
| Mengatur Kamus Label Global (`#modalOpdLabelDictionary`) | ✅ Ya | ❌ Ditolak `403` | `SUPER-ADMIN` only |
| Reset / Kosongkan data dataset & Hapus cascade permanen dataset sendiri | ✅ Semua OPD | ✅ **Hanya dataset milik sendiri** *(D4: wajib konfirmasi kode dataset + alasan + password akun sendiri + `DeleteOpdCascadeJob` asinkron + audit log)* | `opd.datasets.manage_own` + `OpdCascadeDeletionService` |

---

## 2. Desain Antarmuka `/opd/sources` untuk `ADMIN-OPD`

Komponen existing `App\Livewire\Opd\OpdList` + `resources/views/livewire/opd/opd-list.blade.php` tetap dipertahankan sebagai *Single Source of Truth* (tidak membuat halaman duplikat) dengan adaptasi tampilan otomatis saat `$tenantContext->isOpdScoped()`:

1. **Executive Header (`<x-custom.table.executive-header>`):**
   - Judul dinamis: **"SUMBER DATA & DATASET — {Nama Instansi OPD}"**
   - Badge: `Kode pd_asal: {pd_asal}` (read-only) + jumlah dataset aktif instansi.
   - Tombol Aksi Kanan:
     - Sembunyikan `+ Tambah OPD` dan `Kamus Label`.
     - Tampilkan `+ Tambah Jenis Data / Dataset` (otomatis mengunci `datasetOpdId = $ctx->opdId` di UI & backend), serta pintasan `Import Excel` (`/opd/import`).
2. **4 Metric Cards Scoped (Tanpa Kebocoran Angka Lintas OPD):**
   - **Total Dataset Instansi** (`API • Excel • Hybrid`)
   - **Dataset Aktif / Live**
   - **Total Record Terimport** (khusus `ctx.allowedDatasetIds`)
   - **Warga Tertaut NIK (SIDAK)** (persentase matching khusus instansi sendiri)
3. **Banner Identitas Instansi & Daftar Dataset:**
   - Karena `ADMIN-OPD` hanya mengelola 1 instansi, hapus fitur drag-and-drop `reorderOpds` dan tampilkan **Kartu Detail Instansi OPD** diikuti daftar/grid dataset milik instansi tersebut dengan aksi cepat per dataset:
     - **Import Excel** (`/opd/import?dataset={id}`)
     - **Lihat Rekap Data** (`/opd/recap?dataset={id}`)
     - **Buat Indikator di Studio** (`/analytics/studio?dataset={id}`)
     - **Edit & Konfigurasi API/Excel** (`#modalDatasetForm`, client-side trigger)
     - **Skema Kolom & Mapping NIK** (`#modalSchemaVersion`)
     - **Uji Koneksi / Sinkronisasi API** (untuk channel `api`/`hybrid`)
4. **Field Kategori Dataset pada `#modalDatasetForm`:**
   - Hasil audit menunjukkan seluruh 25 baris `opd_datasets.category` di `db_sidak` masih `NULL`. Tambahkan field **Kategori Sektor / Layanan Dataset** (`datasetCategory`, Select2 dengan pencarian aktif `data-search="on"` + opsi input kategori sesuai urusan instansi, misal `Ketenagakerjaan`, `Pelatihan`, `Penempatan Kerja`, `PBB`, `Objek Pajak`, `Pembayaran Pajak`, `Bansos`, `Kesehatan`) pada `#modalDatasetForm` agar tab sektor strategis dinamis di *Executive Intelligence* langsung terisi bermakna.
5. **Klasifikasi Sensitivitas (`sensitivity_level`):**
   - Jika instansi bertanda `opds.is_top_secret = true` (contoh: DP3A), sistem otomatis memaksa `sensitivity_level = 'top_secret'` dan `allow_gis_indexing = false` pada setiap dataset di bawahnya (`ADMIN-OPD` tidak bisa menurunkan level sensitivitasnya).

---

## 3. Integrasi API Dataset OPD (Scoped & Secure)

Memanfaatkan tabel existing `opd_dataset_connections`, `opd_sync_runs`, `opd_callback_events`, `opd_nik_sync_states`, serta service `ApiDatasetFetcher` & `OpdIntegrationService`.

### 3.1 Konfigurasi yang Dikelola `ADMIN-OPD` per Dataset Milik Sendiri
- **Endpoint & Protokol:** `base_url`, `endpoint_path`, `http_method` (`GET`/`POST`), `fetch_mode` (`by_nik`, `batch_nik`, `paginated_list`), `response_data_path`, `exist_condition`.
- **Autentikasi & Rahasia API:** `auth_type` (`BEARER`, `API_KEY`, `BASIC`, `NONE`), `auth_credentials`, `custom_headers`, `callback_secret`.
- **Penjadwalan & Keandalan:** `schedule_cron` (dipilih lewat preset ramah pengguna seperti *Harian 02:00 WIB*, *Mingguan*, *Manual*, bukan paksa tulis cron mentah), `rate_limit_per_minute`, `timeout_seconds`, `retry_limit`, `retry_backoff_seconds`, `exist_ttl_days`, `not_found_ttl_days`.
- **Pemantauan Operasional:**
  - Status sinkronisasi terakhir (`last_synced_at`, `opd_sync_runs.status`, jumlah `success`/`not_found`/`error`).
  - Versi skema aktif (`opd_dataset_schemas.version`) dan deteksi drift field.
  - Tombol **Uji Koneksi**, **Sinkronisasi Sekarang** (`triggerSyncDataset`), dan **Retry Gagal** (hanya untuk `dataset_id` milik sendiri!).

### 3.2 Standar Keamanan Rahasia API & Anti-SSRF
1. **Write-Only Secrets di UI:** `OpdDatasetConnection::$hidden` sudah menyembunyikan `auth_credentials` dan `callback_secret`. Saat `#modalDatasetForm` dibuka untuk edit, field token **selalu kosong** (`$this->apiAuthToken = ''`) dengan placeholder *"Biarkan kosong jika tidak ingin mengubah token tersimpan"*. Token terenkripsi (`Crypt::encryptString`) **tidak pernah** dikirim kembali ke browser maupun Livewire state.
2. **Isolasi Rahasia Lintas OPD:** `ADMIN-OPD` tidak pernah bisa memanggil `prepareEditDataset($otherDatasetId)`, `testConnection($otherDatasetId)`, maupun melihat log error/callback dari dataset OPD lain.
3. **Proteksi SSRF pada `base_url` / `endpoint_url`:** Validasi server-side saat menyimpan URL API oleh `ADMIN-OPD` wajib menolak skema non-HTTP(S) (`file://`, `gopher://`), IP loopback (`127.0.0.0/8`, `::1`), link-local / cloud metadata (`169.254.169.254`), dan RFC1918 private network kecuali terdaftar secara eksplisit di whitelist `config('opd.allowed_internal_hosts')` yang dikelola `SUPER-ADMIN`.
4. **Log Redaction:** Error log pada `opd_sync_runs.meta` dan `opd_callback_events.error_details` wajib men-strip header `Authorization`, `X-API-Key`, query param `token`/`secret`, serta 16-digit NIK plaintext sebelum disimpan atau ditampilkan.

---

## 4. Import Data Excel / CSV OPD (`/opd/import`)

Komponen existing `App\Livewire\Opd\TableImportOpdExcel` + `OpdDynamicImportService` + `ImportOpdDynamicExcelJob` (*Scheduler Task V.1.0*) wajib mematuhi standar *Unified Import Wizard* (`<x-custom.import.wizard-shell>`, `<x-custom.import.stepper>`, `<x-custom.import.dropzone>`, `<x-custom.import.step-footer>`).

### 4.1 Alur Import Excel Scoped untuk `ADMIN-OPD`

```mermaid
flowchart LR
    S1["Step 1: Pilih Dataset & Unggah\n(OPD dikunci = ctx.opdId;\nDataset hanya milik OPD sendiri;\nMulti-file / Multi-sheet + Scan Progress)"] --> S2["Step 2: Pemetaan Kolom & NIK\n(Deteksi otomatis kolom NIK,\nRename label, Tipe data, Facet,\nSimpan versi skema dataset)"]
    S2 --> S3["Step 3: Validasi & Live Preview\n(Diff NEW / UPDATE / IDENTICAL / INVALID,\nRingkasan kualitas NIK & error per baris,\nCache key ter-scope opd_id + user_id)"]
    S3 --> S4["Step 4: Eksekusi Asinkron\n(ImportOpdDynamicExcelJob via Queue bulk\n+ JobProgress Overlay + Audit Trail\n+ Auto-update integration_stage='live')"]
    S4 --> S5["Step 5: Hasil & Langkah Lanjut\n(Link ke /opd/recap?dataset={id}\ndan /analytics/studio?dataset={id})"]
```

### 4.2 Kontrol Keamanan Wajib pada `TableImportOpdExcel`
1. **Kunci OPD & Dataset di Backend:**
   - Pada `mount()`, jika user adalah `ADMIN-OPD`:
     - Set `$this->canSelectOpd = false` dan `$this->selectedMasterOpdId = $ctx->opdId`.
     - Jika query param `?dataset={id}` dikirim, verifikasi `$dataset->opd_id === $ctx->opdId`; bila tidak cocok → `abort(403)` (jangan diam-diam tetap membuka dataset lain).
     - Hapus / blokir total fitur `isCreatingNewOpd` (`createQuickOpd`) untuk `ADMIN-OPD`.
   - Pada `updatedSelectedMasterOpdId()`, `updatedSelectedDatasetId()`, `syncSelectionFromRecap()`, `processScan()`, `goToPreview()`, dan `executeImport()`: selalu jalankan `$resolver->assertOwnsDataset(auth()->user(), $this->selectedDatasetId)`.
2. **Isolasi Scan Progress & Preview Cache:**
   - Token scan pada `OpdScanProgressController::show($token)` (`/opd/scan-progress/{token}`) wajib mengecek `cache['user_id'] === auth()->id()` dan `cache['opd_id'] === $ctx->opdId`.
   - Key preview cache wajib mengandung prefix `opd_import_preview:opd_{$ctx->opdId}:u_{auth()->id()}:{$uuid}`.
   - File upload sementara disimpan pada direktori privat terisolasi `storage/app/private/opd_imports/opd_{$ctx->opdId}/` dan wajib dihapus otomatis segera setelah `ImportOpdDynamicExcelJob` selesai/gagal (atau dibersihkan scheduler setelah 24 jam).
3. **Proteksi NIK & Error Report Saat Import:**
   - Kolom bertanda `NIK` langsung dinormalisasi, divalidasi 16 digit, dienkripsi via `SensitiveDataService::encrypt(..., IdentifierDomain::Nik)`, di-hash blind index via `SensitiveDataService::blindIndex(...)` (bukan plaintext `source_record_key = 'nik:<plaintext>'`!), dan disimpan bentuk masked-nya (`extracted_nik_masked`).
   - Error report (`opd_ingestion_batches.error_summary` dan preview invalid rows) hanya menampilkan nomor baris, nama kolom, alasan error, dan **masked NIK** — dan hanya dapat diakses oleh user dari OPD yang sama atau `SUPER-ADMIN`.
4. **Auto-Promosi Tahap Integrasi:**
   - Saat batch selesai dengan `new_count + updated_count > 0`, otomatis ubah `opd_datasets.integration_stage = 'live'` dan `opds.integration_stage = 'live'` serta invalidasi cache `OpdDatasetStatsService` + `opd_{id}` executive cache.

---

## 5. Penanganan Halaman Pendukung (`/opd/sync-runs`, `/opd/callback-logs`, `/opd/matching-center`)

| Halaman | Komponen | Scope Wajib untuk `ADMIN-OPD` |
|---|---|---|
| `/opd/sync-runs` | `OpdSyncRunsList` | Filter `opd_sync_runs` & `opd_ingestion_batches` hanya pada `dataset_id IN ($ctx->allowedDatasetIds)`; blokir aksi cancel/retry pada run milik OPD lain. |
| `/opd/callback-logs` | `OpdCallbackLogsList` | Filter `opd_callback_events` hanya pada `dataset_id IN ($ctx->allowedDatasetIds)`; sensor NIK & secret pada detail payload. |
| `/opd/matching-center` | `OpdMatchingCenter` | Kunci `$opdFilter = $ctx->opdId`; filter `opd_person_matches` & `person_data_conflicts` hanya pada `ctx->allowedDatasetIds`; gunakan cache key metrik `opd:matching_center_metrics:v2:opd_{$ctx->opdId}`; masking NIK default & blokir manual resolve ke data warga global tanpa izin khusus. |
