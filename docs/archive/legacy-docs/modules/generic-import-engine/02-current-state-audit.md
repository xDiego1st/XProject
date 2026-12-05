# 02 — Audit Kondisi Saat Ini (*Current State Audit*)

> **Dokumen:** 02-current-state-audit.md  
> **Metode Audit:** Inspeksi langsung seluruh *source code* (routes, Livewire components, services, imports, models, policies, views, CSS/JS) dan skema database PostgreSQL aktual (`database-schema`, `database-query`).  
> **Tanggal Audit:** 2 Desember 2026

---

## 1. Inventaris Lingkungan & Versi Stack Aktual

Verifikasi dari `composer.json`, `package.json`, `php -v`, dan `composer show`:

| Komponen | Versi Terpasang | Keterangan Teknis |
|---|---|---|
| **PHP** | `8.5.13` (`composer.json`: `^8.3`) | Mendukung typed properties, enums, constructor property promotion, `readonly` DTO, dan `XMLReader`/`ZipArchive`. |
| **Laravel Framework** | `13.43.0` | Menggunakan struktur app modern (`app/Livewire`, `app/Services`, `app/Jobs/Tracked`, `app/Policies`). |
| **Livewire** | `4.4.9` | Proyek ini konsisten menggunakan **class-based components** (`app/Livewire/...` + `resources/views/livewire/...`). |
| **Database** | PostgreSQL + PostGIS (`pgsql`) | Mendukung JSONB, GIN/B-Tree partial index, `ILIKE`, `ON CONFLICT`, dan `SAVEPOINT`. |
| **Spreadsheet Engine** | `maatwebsite/excel` `3.1.70` + `phpoffice/phpspreadsheet` `1.30.8` | Sudah terpasang; ditambah reader streaming XML native (`ZipArchive` + `XMLReader`) pada modul OPD. **Tidak perlu dependency Composer baru.** |
| **Authorization** | `spatie/laravel-permission` `6.25.0` | Diperluas dengan `App\Services\Iam\AuthorizationService` (User-Role Deny Overrides) & `ScopeUser`. |
| **Frontend Stack** | Bootstrap 5 (DashLite) + Alpine.js + jQuery Select2 + Vite `4.0.0` | CSS komponen wizard terpusat sudah tersedia di `resources/css/components/import-wizard.css` dan JS dropzone di `resources/js/components/import-wizard-dropzone.js`. |

---

## 2. Audit Mendalam 15 Area Wajib

### 2.1. Route & Komponen Import OPD (`/opd/import`)
- **Route (`routes/web.php:238-239`)**:
  - `GET /opd/import` (`opd.import`) → `App\Livewire\Opd\TableImportOpdExcel`, dilindungi middleware grup `['auth', config('jetstream.auth_session'), 'verified', 'restrict.user.dashboard', 'ensure.has.set.profile', 'menu.access']` serta middleware rute `opd.scope:opd.import.execute_own`.
  - `GET /opd/scan-progress/{token}` (`opd.scan-progress`) → `App\Http\Controllers\Internal\OpdScanProgressController@show`, dengan isolasi kepemilikan token `opd_scan_owner:{token}`.
- **Livewire Component (`app/Livewire/Opd/TableImportOpdExcel.php`, 1.578 baris)**:
  - Mengimplementasikan wizard 4 tahap (`UPLOAD` → `MAPPING` → `PREVIEW` → `SUCCESS`) baik sebagai halaman mandiri (`/opd/import`) maupun widget tersemat.
  - Mendukung multi-file & multi-sheet (`$uploadedFiles[]`), penyesuaian `headerRow` (`1..50`), pergantian sheet acuan (`inspectFileSheet`), mapping dinamis ke skema `OpdDataset` (`selectTargetField`), penyimpanan preset (`savePreset`), *server-cached preview pagination* (`Cache::put($this->previewCacheKey, ..., now()->addHour())` untuk mencegah *Livewire JSON payload bloat*), filter (`ALL`, `NEW`, `UPDATE`, `IDENTICAL`, `INVALID`), pencarian pratinjau, toggle skip baris, ekspor preview (`OpdPreviewExport`), unduh template (`OpdTemplateExport`), serta dispatch asinkron ke `ImportOpdDynamicExcelJob`.
- **Service Utama (`app/Services/Opd/OpdDynamicImportService.php`, 3.467 baris)**:
  - **Streaming Reader Unggulan**:
    - `extractFastWorksheetInfo()`: membaca `xl/_rels/workbook.xml.rels`, `xl/workbook.xml`, dan `<dimension ref="...">` pada 8 KB pertama tiap sheet XML tanpa memuat PhpSpreadsheet ke memori; untuk `.csv`, menghitung baris dengan stream buffer 64 KB dan auto-deteksi delimiter (`,`, `;`, `\t`, `|`).
    - `extractFastXlsxSampleRows()`: membaca 35 baris pertama menggunakan `XMLReader` streaming dan **hanya** meresolusi index `xl/sharedStrings.xml` yang dipakai oleh 35 baris tersebut (`< 2 MB` RAM).
    - `streamXlsxSheetRows()` & `streamCsvSheetRows()`: streaming penuh $O(N)$ menggunakan `XMLReader::next('row')` / `fgetcsv` dengan *bom stripping* (`\xEF\xBB\xBF`), serta fallback `RowRangeReadFilter` chunk 5.000 baris untuk file `.xls` biner.
  - **Deteksi Cerdas & Auto-Repair**:
    - `detectHeaderRow()`: menilai 15 baris teratas memberi bobot lebih untuk keyword header (`NIK`, `nama`, `alamat`, `kecamatan`, `kelurahan`) dan jumlah sel non-numerik terisi.
    - `detectNikColumn()`: mendeteksi kolom NIK dari regex header, normalisasi `OpdLabelNormalizerService`, atau sampling nilai 16 digit pada 10 baris data pertama.
    - `findBestSchemaFieldMatch()`: pencocokan bertingkat (Exact `100%` → Normalized tanpa spasi/simbol `95%`, misal `"KELURAHA N"` → `"kelurahan"` → Fuzzy `similar_text >= 80%`).
    - `isPresetMatch()`: mencocokkan header saat ini dengan preset tersimpan di `OpdDataset.metadata['import_mapping_presets']` jika tumpang tindih header $\ge 70\%$.
    - **Auto-Clean PDF Artifacts**: `detectRowColumnShift()` memperbaiki baris yang kolom NIK-nya bergeser `[-1, +1, -2, +2]` akibat konversi PDF→Excel; `isContinuationRow()` & `mergeContinuationFragment()` menggabungkan baris lanjutan pecahan teks ke baris induk sebelumnya.
    - `cleanNikString()`: menangani notasi ilmiah Excel (`1,47101E+15`) dan float `.0` sebelum sanitasi digit.
    - `sanitizeCellValue()`: melindungi dari Excel formula injection.
- **Layanan Pendukung OPD**:
  - `app/Services/Opd/ExcelDatasetImporter.php` (199 baris): jalur fallback sederhana untuk dataset non-NIK (`has_nik_attribute = false`).
  - `app/Services/Opd/OpdLabelNormalizerService.php` (602 baris) & `app/Traits/WithOpdLabelDictionary.php` (329 baris): kamus normalisasi label global (NIK, KK, NOP, KOORDINAT, uppercase, underscore-to-space) yang dikelola `SUPER-ADMIN`.
  - `app/Jobs/Tracked/ImportOpdDynamicExcelJob.php` (427 baris): job `TrackedJob` di queue `bulk` dengan *Zero-Trust actor/scope re-validation*, *Soft Time-Sliced Continuation* (`420s`), audit `OpdSyncRun` & `OpdIngestionBatch`, pembersihan file temp, dan logging `ScheduledTaskLog`.
- **UI & Komponen Reusable (`resources/views/livewire/opd/table-import-opd-excel.blade.php`, 2.248 baris + `resources/views/components/custom/import/`)**:
  - Pola UI Import OPD telah distandarkan dalam `.agents/rules/30-components/import-wizard-standard.md` dengan komponen `<x-custom.import.wizard-shell>`, `<x-custom.import.stepper>`, `<x-custom.import.dropzone>`, `<x-custom.import.step-footer>`, stylesheet `resources/css/components/import-wizard.css` (`.iw-*`), dan Alpine module `resources/js/components/import-wizard-dropzone.js`.
  - **Gap pada Import OPD**: `table-import-opd-excel.blade.php` masih menyisipkan blok `<style>` inline ~715 baris (sebelum refactoring penuh ke `import-wizard.css`), terikat ke model penyimpanan JSONB `opd_dataset_records`, tidak memiliki *Field Schema Registry* bertipe relasional/enum/tanggal, dan tidak memiliki tahap *Bulk Region Correction*.

### 2.2. Route, Komponen, & Aturan Bisnis Import Data Petugas (`/admin/data/user/user/list`)
- **Route & Host (`routes/web.php:208`)**:
  - `GET /admin/data/user/{role}/list` (`admin.users.index`) → `App\Livewire\Data\TableUserList` (`resources/views/livewire/data/table-user-list.blade.php`).
  - Pada `table-user-list.blade.php:61-67`, ketika `$f_role == 'USER'`, tombol `"Import Excel"` memanggil `wire:click="showImport"` (`WithCustomPagination::showImport()` di `app/Traits/WithCustomPagination.php:446`) yang men-dispatch event `'show-import-ui'` ke `<livewire:data.table-import-excel type="petugas" />` (`table-user-list.blade.php:169`).
- **Komponen & Engine Legacy**:
  - `app/Livewire/Data/TableImportExcel.php` (373 baris) & `resources/views/livewire/data/table-import-excel.blade.php` (280 baris).
  - `app/Classes/ImportDefinition.php` (40 baris) — interface 14 method (`startRow`, `columnMap`, `rules`, `model`, `label`, `preTransform`, `transform`, `findExisting`, `diffFields`, `fieldLabels`, `customValidate`, `comparableFields`, `generatePlainPassword`, `buildChangedFields`).
  - `app/Imports/GenericExcelImport.php` (49 baris) — membaca seluruh file menjadi array berindeks 0/1 sesuai `columnMap()`.
  - `app/Imports/ImportRegistry.php` (16 baris) & `app/Imports/PetugasImport.php` (475 baris).

> [!WARNING]
> **Temuan Bug Kritis & Gap Keamanan pada Import Petugas Existing:**
> 1. **Bug `abort(404)` di `ImportRegistry` (`app/Imports/ImportRegistry.php:9-15`)**: `match ($type)` hanya mendaftarkan `'legacy_customer' => new LegacyCustomerImport` dan `default => abort(404)`. Key `'petugas'` **tidak terdaftar**, sehingga memanggil `$this->definition()` pada `TableImportExcel` (`type="petugas"`) langsung melempar HTTP 404!
> 2. **Celah Otorisasi pada `TableImportExcel`**: `openImport()`, `parse()`, dan `submit()` tidak melakukan `Gate::authorize('create', User::class)` ataupun mengecek scope `ADMIN-KECAMATAN`/`ADMIN-KELURAHAN` (`ScopeUser`). Tombol UI di `table-user-list.blade.php:61` juga hanya memeriksa `$f_role == 'USER'` tanpa `@can('create', App\Models\User::class)`.
> 3. **Template Posisional Kaku**: `PetugasImport::startRow()` mengunci baris `4` dan `columnMap()` mengunci indeks kolom `1..9`. Tidak ada deteksi header maupun mapping dinamis.
> 4. **Coupling `request()->input('rows', [])` di `rules()` (`PetugasImport.php:67`)**: rapuh di Livewire v4 karena aturan validasi bergantung pada input HTTP request mentah.
> 5. **Celah Sinkronisasi Nama Wilayah (`users.kecamatan` & `users.kelurahan`)**: `PetugasImport::transform()` (`baris 268, 287`) hanya menyimpan `kecamatan_id` & `kelurahan_id` lalu melakukan `unset($row['kecamatan'], $row['kelurahan'])` **tanpa memanggil `User::syncWilayahNames()`**. Padahal modul `FixWilayahMismatchRule` (`app/Services/AnomalyRules/FixWilayahMismatchRule.php:19-20`) dan `RegionalTargetService` (`app/Services/Wilayah/RegionalTargetService.php:52,473-475`) membaca kolom string `users.kecamatan` dan `users.kelurahan`!
> 6. **Risiko Overwrite Field Saat Update**: Pada `PetugasImport::transform()` (`baris 270-280`), nilai `no_wa` dan `pd_asal` selalu menimpa data eksisting walau kosong di Excel (hanya `rw` yang memakai fallback `?: $existingUser->rw`).
> 7. **N+1 Query & Sinkron Blocking**: `preTransform()`, `rules()`, `parse()`, `buildChangedFields()`, dan `submit()` melakukan query database per baris (`User::whereRaw`, `Kecamatan::find`, `Kelurahan::find`), memuat seluruh rows di state Livewire `$rows`, dan mengeksekusi transaksi DB sinkron di satu request (`max:10240` = 10 MB).
> 8. **Ketidakpatuhan Standar UI SIDAK**: View `table-import-excel.blade.php` menggunakan Bootstrap Icons (`bi-*`), hardcoded `#ffffff`/`#f8fafc` tanpa dark mode, native styling tanpa `<x-custom.import.*>`, tanpa paginasi, dan tanpa *Import History*.

#### Inventaris Lengkap Aturan Bisnis Wajib `PetugasImport` (`app/Imports/PetugasImport.php`)
Seluruh 10 aturan bisnis di bawah ini **WAJIB dipertahankan** di dalam `UserImportAdapter`:

| # | Aturan Bisnis | Lokasi di `PetugasImport.php` | Perilaku Aktual yang Wajib Dipertahankan |
|---|---|---|---|
| **1** | Sanitasi awalan `=` | `preTransform()` (L98–103) | Setiap sel string yang diawali karakter `'='` dipaksa menjadi string kosong `''` (mencegah formula Excel tersimpan). |
| **2** | Generator `username` cerdas | `preTransform()` (L114–143) | Jika `username` diisi di Excel → lowercase & hapus spasi/titik. Jika kosong & `name` terisi → sisipkan spasi setelah titik sebelum huruf (`M.Akhyar` → `M. Akhyar`), pecah per spasi, buang kata pertama jika $\le 2$ huruf atau mengandung `.` (gelar/inisial `M.`, `S.A.`, `Hj.`), ambil maks 2 kata berikutnya, gabung dengan `_`, hapus titik, lowercase; fallback ke nama tanpa spasi/titik jika hasil kosong. |
| **3** | Disambiguasi Nama Sama + `pd_asal` Beda | `preTransform()` (L150–158) | Jika ada user dengan `LOWER(name)` sama tetapi `LOWER(pd_asal)` berbeda → dianggap orang berbeda, tambahkan suffix `'_' . strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $pdAsal))` pada `username` (ditambah pencegah bentrok intra-file & DB di engine baru). |
| **4** | Generator `email` otomatis | `preTransform()` (L163–169) | Jika `email` di Excel ada → `strtolower(trim($email))`; jika kosong dan `username` ada → `"{$username}@gmail.com"`. |
| **5** | Padding `rw` 3 digit | `preTransform()` (L174–181) | Ambil digit saja lalu `str_pad(..., 3, '0', STR_PAD_LEFT)` (`"2"` → `"002"`). |
| **6** | Normalisasi `no_wa` ke `62` | `normalizePhone()` (L193–210) | Hapus karakter non-angka; awalan `0` → ganti dengan `62`; sudah `62` → pertahankan; tanpa prefix → tambahkan prefix `62`. |
| **7** | Pencarian Eksisting (`findExisting`) | `findExisting()` (L305–321) | Pencocokan `LOWER(name)` + `LOWER(pd_asal)` (jika `pd_asal` ada), diperkuat dengan identifikasi primer `nik` (`nik_hash`), `username`, dan `email` pada `UserImportAdapter`. |
| **8** | Resolusi Wilayah Pekanbaru & Validasi Hierarki | `customValidate()` (L212–242), `resolveKecamatan()` & `resolveKelurahan()` (L445–474) | Memastikan `Kecamatan` berada di `kabupaten_id = 480` (Kota Pekanbaru) dan `Kelurahan` berada di bawah `kecamatan_id` tersebut; menyimpan error spesifik per baris & kolom. |
| **9** | Diff Human-Readable & Auto-Skip Identik | `buildChangedFields()` (L371–428), `TableImportExcel` (L187–195) | Membandingkan `kecamatan`, `kelurahan`, `rw`, `no_wa` (menampilkan nama wilayah manusiawi alih-alih ID); bila `changes` kosong → otomatis masuk `skipRows`. |
| **10** | Password Baru & Role `'USER'` | `generatePlainPassword()` (L362–365), `TableImportExcel` (L245–255), `afterSave()` (L434–439) | Password default user baru = `($row['password'] ?: $row['username'].'123')` dan di-hash dengan `Hash::make()` saat insert (**DILARANG menimpa password user eksisting**); pasca simpan, wajib memastikan user memiliki role `'USER'`. |

### 2.3. Model `User`, Enkripsi PII, dan Kebijakan Akses (`App\Models\User` & `UserPolicy`)
- **Schema `users` (PostgreSQL)**:
  - Kolom kunci: `id`, `name`, `username` (`users_username_unique`), `email` (`users_email_unique`), `password`, `status_account` (boolean default `true`), `nik` (masked), `nik_encrypted` (text), `nik_hash` (`char(64)`, indexed `idx_users_nik_hash`), `nik_key_version`, `nip`, `jk`, `no_wa`, `alamat`, `rt` (`varchar(10)`), `rw` (`varchar(10)`), `kecamatan_id`, `kecamatan`, `kelurahan_id`, `kelurahan`, `pd_asal` (`text`, indexed `idx_users_pd_asal_normalized`), `deleted_at`.
- **Model Boot Hooks (`app/Models/User.php:65-116`)**:
  - `saving`: otomatis mengenkripsi `nik` plaintext menjadi `nik_encrypted`, mengisi `nik_hash` (blind index), `nik_key_version`, dan mem-masking `nik` via `SensitiveDataService`.
  - `updating`: menjaga `pd_asal` agar non-`SUPER-ADMIN` tidak bisa mengubah `pd_asal` milik sendiri atau milik `ADMIN-OPD`.
  - `created`: otomatis memberi role `'USER'` jika belum memiliki role.
  - `syncWilayahNames()` (`L552–567`): sinkronisasi nama `kelurahan` dan `kecamatan` dari relasi `kelurahan_id` dan `kecamatan_id`.
- **Otorisasi (`app/Policies/UserPolicy.php`)**:
  - Permissions terdeteksi di DB: `user.view`/`users.view`, `user.create`/`users.create`, `user.update`/`users.update`, `user.delete`/`users.delete`, `user.reset_password`, `user.reset_2fa`, `user.force_logout`, `users.manage`.
  - `UserPolicy::createWithPayload(User $actor, array $payload)` memeriksa permission, mencegah pembuatan akun dengan level $\ge$ level aktor (`SUPER-ADMIN` hanya oleh `SUPER-ADMIN`), dan memanggil `ScopeUser::canAccess()` untuk memastikan `kecamatan_id`/`kelurahan_id`/`rw`/`rt` berada dalam ruang lingkup wilayah aktor.

### 2.4. Audit Rekonsiliasi Wilayah & Import Spasial (`RegionReconciliationService` & `MapBlockManager`)
- `app/Services/Spatial/RegionReconciliationService.php` (244 baris):
  - Memuat `Kecamatan::where('kabupaten_id', 480)` dan `Kelurahan` terkait di constructor.
  - `normalizeText()`: lowercase, menghapus anotasi dalam kurung seperti `(Dahulu kec Tampan)`, menghapus prefix `kecamatan`, `kec.`, `kelurahan`, `kel.`, mengganti `._-/` dengan spasi.
  - Mendukung `savedOverrides` (`$normKec . '|' . $normKel => ['kelurahan_id' => ...]`), pencocokan `exact`, `exact_unscoped` (jika kelurahan hanya 1 kandidat), serta fuzzy `similar_text >= 80%`.
  - **Gap**: Terbatas pada modul Spasial, tidak mendeteksi ambiguitas saat 2 kandidat memiliki skor berdekatan (langsung memilih skor tertinggi), belum memiliki kamus pemekaran Kota Pekanbaru (`Tampan` → `Binawidya` / `Tuah Madani`), dan belum mendukung unit `RW`.
- `app/Livewire/System/Spatial/MapBlockManager.php`: Menjadi referensi tambahan untuk *staging tables* (`map_block_import_batches`, `map_block_import_items`, `map_block_import_mappings`) serta pola 7-tahap wizard di `<x-custom.import.wizard-shell>`.

### 2.5. Audit Master Wilayah Aktual (`/data/master/wilayah`)
- **Route & Komponen (`routes/web.php:212`)**:
  - `GET /data/master/wilayah` (`admin.master.wilayah.index`) → `App\Livewire\System\MasterWilayahIndex` (`1.102` baris) & `resources/views/livewire/system/master-wilayah-index.blade.php` (`947` baris).
  - UI mengimplementasikan **Hierarchical Region Cards Dashboard** (`KOTA PEKANBARU → KECAMATAN → KELURAHAN → RW`, 6 Metric Cards, `WithProgressiveDeferredLoad` shimmer, single SQL aggregation query realisasi tagging, dan periode hari kerja via `WorkingCalendarService`).
- **Struktur Tabel Aktual di PostgreSQL (Terverifikasi via `database-schema` & `database-query`)**:
  - Data Master Wilayah **TIDAK** disimpan dalam satu tabel tunggal, melainkan hierarki 4+2 tabel relasional:
    1. `provinsi` → `kabupaten` (`id = 480` = Kota Pekanbaru).
    2. `kecamatan` (`id`, `name`, `code`, `full_code`, `kabupaten_id`) — **15 Kecamatan** di Kota Pekanbaru; index: `idx_kecamatan_kabupaten_name (kabupaten_id, name)`.
    3. `kelurahan` (`id`, `name`, `code`, `full_code`, `pos_code`, `kecamatan_id`) — **83 Kelurahan** di Kota Pekanbaru; index: `idx_kelurahan_kecamatan_name (kecamatan_id, name)`.
    4. `regional_rws` (`id`, `kecamatan_id`, `kelurahan_id`, `rw` `varchar(10)` 3-digit `'001'`, `name`, `target_final` `integer nullable`, `target_configured_at`, `target_configured_by`, `is_active`, `created_by`, `updated_by`, `timestamps`) — **328 record RW** di DB lokal; unique constraint: `unique_rw_per_kelurahan (kelurahan_id, rw)`.
    5. `regional_rw_target_histories` (`id`, `regional_rw_id`, `target_sebelumnya`, `target_baru`, `actor_id`, `actor_role`, `metadata` json) — mencatat snapshot histori setiap perubahan target melalui `RegionalTargetService::updateTarget()`.
    6. `regional_rw_assignments` (`id`, `regional_rw_id`, `user_id`, `target_individual`, `start_date`, `end_date`, `is_active`).
  - **Fakta Penting Mengenai RT**: **Tidak ada tabel master `regional_rts` atau `rt` di database SIDAK.** Kolom `rt` (`varchar(10)`) terdapat sebagai atribut operasional pada `users`, `buildings`, `form_answer_locations`, `kk_anggotas`, `map_blocks`, `kependudukan_block_logs`, `kependudukan_verification_logs`, `map_block_import_items`, dan `person_domicile_histories`.
  - **Foreign Key & Blast Radius**:
    - Tabel `kecamatan` direferensikan oleh `buildings.kecamatan_id` (`ON DELETE SET NULL`), `form_answer_locations.kecamatan_id` (`ON DELETE SET NULL`).
    - Tabel `kelurahan` direferensikan oleh `buildings.kelurahan_id`, `form_answer_locations.kelurahan_id`, `form_answer_anomalies.kelurahan_id` & `detected_kelurahan_id` (`ON DELETE SET NULL`), `kelurahan_boundaries`, `map_blocks`, `users`, `kk_anggotas`, `person_domicile_histories`.
    - Tabel `regional_rws` direferensikan oleh `buildings.regional_rw_id` (`ON DELETE SET NULL`), `regional_rw_assignments`, `regional_rw_target_histories`.
  - **Otorisasi Master Wilayah (`app/Policies/RegionalRwPolicy.php`)**:
    - `viewAny`: `SUPER-ADMIN`, `ADMINISTRATOR`, `ADMIN`, `WALIKOTA`, `ADMIN-KECAMATAN`, `ADMIN-KELURAHAN`, `USER`.
    - `create`, `update`, `updateTarget`, `delete`: `SUPER-ADMIN`/`ADMINISTRATOR`/`ADMIN`/`WALIKOTA` global; `ADMIN-KECAMATAN` dibatasi `kecamatan_id`; `ADMIN-KELURAHAN` dibatasi `kelurahan_id`; `USER` ditolak (`false`).

### 2.6. Infrastruktur Antrean & Riwayat Import Eksisting
- **Queue (`config/queue.php`)**: Mendukung queue terpisah termasuk `bulk`, `exports`, `opd-sync`, `default`; dilengkapi konfigurasi *Scheduler Task Resilience* (`stale_heartbeat_seconds = 180`, `queued_timeout_seconds = 180`, `auto_retry_max = 2`).
- **Scheduler Task V.1.0**: `App\Jobs\Tracked\TrackedJob` + `App\Traits\WithJobProgress` + `App\Jobs\Tracked\JobProgress` + `<x-custom.job-progress-overlay />` + tabel `scheduled_task_logs`.
- **Tabel Import Eksisting**: `data_import_batches` (hanya dipakai command CLI `RestoreSurveyorDataCommand`), `opd_sync_runs` & `opd_ingestion_batches` (khusus OPD), dan `map_block_import_batches`/`items`/`mappings` (khusus GeoJSON blok bangunan). Belum ada tabel universal `import_jobs`, `import_mapping_profiles`, atau `import_staging_rows`.

---

## 3. Matriks Perbandingan Kapabilitas (*Capability Comparison Matrix*)

| Kapabilitas | Import OPD (`/opd/import`) | Import Petugas (`/admin/data/user/...`) | Import Spasial GeoJSON (`/data/master/blok-bangunan`) | Generic Import Engine (Target) |
|---|---|---|---|---|
| **Arsitektur Entitas** | Terikat ke `OpdDataset` / JSONB | Interface `ImportDefinition` (kurang `petugas` di registry → 404) | Terikat ke `MapBlock` PostGIS | **Universal `ImportAdapterInterface` + Server Whitelist Registry** |
| **Deteksi Sheet & Header Dinamis** | Ada (XML streaming + skor baris 1–15 + input manual) | Tidak ada (`startRow = 4` hardcoded) | Tidak relevan (GeoJSON property keys) | **Universal (skor baris 1–30 + merged cells + manual override)** |
| **Smart Data Profiling** | Parsial (hanya deteksi NIK 16 digit) | Tidak ada | Geometri & BBox profiling | **Universal (null%, unik, tipe pola NIK/HP/Kode/Tanggal/Leading Zero)** |
| **Intelligent Column Mapping** | Ada (Exact + Normalized + Fuzzy `similar_text` ke schema dataset) | Tidak ada (kolom posisional statis `1..9`) | Auto-detect array sederhana 5 key | **Universal 8-Layer Mapping + Confidence Score + Anti-False-Positive** |
| **Kontrol Manual & Konflik Mapping** | Select2 `NIK`/`ATTRIBUTE`/`SKIP` + target atribut | Tidak ada | Select2 5 property keys | **Universal (Select2 search, filter, preview nilai, conflict guard)** |
| **Mapping Profile & Versioning** | Preset disimpan dalam JSON `OpdDataset.metadata` | Tidak ada | Tabel `map_block_import_mappings` | **Universal (`import_mapping_profiles` + versi & cek kompatibilitas skema)** |
| **Pipeline Normalisasi** | Sanitasi `=`, newline merge, notasi ilmiah NIK, kamus label OPD | `=` guard, `username`, `email`, HP `62`, RW 3-digit (`PetugasImport`) | Normalisasi teks & padding RW/RT | **Universal Pipeline (raw vs normalized vs final + preservasi 100% Petugas)** |
| **Koreksi Kewilayahan** | Tidak ada (hanya teks/facet) | Validasi teks exact Pekanbaru (gagal per baris jika typo) | Ada (`RegionReconciliationService` + override pasangan) | **Adapter/Shared (`IntelligentRegionResolver` + Bulk Region Correction + anti-ambigu)** |
| **Validasi & Deduplikasi** | Validasi NIK 16-digit & duplikat file + DB via `nik_hash` | Validator Laravel (`request()->input('rows')`) + `findExisting` | Validasi geometri + duplicate hash | **Multi-tier (format, wajib, hierarki, scope, duplikat file & DB, konflik)** |
| **Pratinjau & Diff** | Matriks 2D sticky berpaginasi (cached 1 jam) + `.diff-pill` | Tabel HTML mentah tanpa paginasi, diff field-by-field | Peta Leaflet + tabel staging DB berpaginasi | **Matriks sticky berbasis `import_staging_rows` + filter + row drawer + inline edit** |
| **Strategi & Dry Run** | Upsert otomatis + toggle skip baris | Upsert otomatis + toggle skip baris | `insert_only` vs `insert_update_metadata` | **Configurable per adapter (`insert_only`, `update_only`, `upsert`, `skip/reject`) + Dry Run** |
| **Eksekusi Asinkron & Atomisitas** | `ImportOpdDynamicExcelJob` (`bulk`, time-sliced `420s`) | Sinkron dalam HTTP request (rawan timeout) | Sinkron $\le 500$, `ProcessMapBlockImportJob` $> 500$ | **Universal `ExecuteGenericImportJob` (`TrackedJob` + Savepoint + Idempotency Lock)** |
| **Riwayat, Error Report & Reprocess** | `OpdSyncRun` + export preview `.xlsx` | Export preview `.xlsx`; tidak ada riwayat/reprocess | `MapBlockImportBatch` + detail & resume draft | **Universal `import_jobs`, Error Report `.xlsx` aman formula, & Reprocess gagal** |

---

## 4. Ringkasan Keputusan Migrasi dari Audit

1. **Komponen yang Langsung Dipakai Ulang**: `<x-custom.import.*>`, `import-wizard.css`, `import-wizard-dropzone.js`, algoritma XML/CSV streaming dari `OpdDynamicImportService`, arsitektur `TrackedJob` + `WithJobProgress`, `<x-custom.table.pagination>`, dan seluruh aturan bisnis `PetugasImport` + `RegionalTargetService`.
2. **Defek Eksisting yang Diselesaikan**: Bug `404` `ImportRegistry` (`petugas`), kelalaian sinkronisasi `syncWilayahNames()`, kebocoran otorisasi di `TableImportExcel`, overwrite field tak terpetakan saat update user, N+1 query validasi/diff, serta ketiadaan import massal di `MasterWilayahIndex`.
3. **Kapabilitas Baru yang Dibangun**: `FieldSchemaRegistry`, 8-layer `IntelligentMappingEngine` + anti-false-positive profiling gate, `ImportMappingProfile` terversi, `IntelligentRegionResolver` anti-ambigu + Bulk Correction, serta tabel staging PostgreSQL `import_staging_rows` yang menopang preview skala besar, inline edit, dry run, dan reprocessing.
