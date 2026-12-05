# 03. Source Code Audit & Dependency Map

> **Tujuan:** Memetakan seluruh komponen Laravel (Model, Observer, Trait, Service, Job, Command, Controller, Livewire, Export, Policy, Migration/View) yang berinteraksi dengan `form_answers`, `kks`, `kk_anggotas`, `building_owners`, `building_owner_records`, `integrasi_data_opd`, `integrasi_opd_search_index`, dan kolom redundan `survey_answer_id`.

---

## 1. Audit Eloquent Models & Traits

| File | Tabel | Peran & Temuan Kritis |
|---|---|---|
| [FormAnswer.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Models/DinamisForm/FormAnswer.php) | `form_answers` | Model utama survei. Memiliki `SoftDeletes`, `Auditable`, `HasRowLevelSecurity`, `ScopedQuery`, `HasPolymorphicMedia`. Hook `deleting` otomatis soft-delete `kkAnggotas()`. Hook `saved` menyinkronkan `FormAnswerLocation` & `FormAnswerWorkflowState`. Memiliki relasi `kkAnggotas()` via `form_answer_id` (`withTrashed()`). |
| [FormAnswerLocation.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Models/DinamisForm/FormAnswerLocation.php) | `form_answer_locations` | Menyimpan `kelurahan_id`, `kecamatan_id`, `rw`, `rt`, `alamat`, `koordinat`, `latitude`, `longitude`, `point_koordinat`. |
| [Kk.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Models/Kk.php) | `kks` | Sangat minimal (`hasMany(KkAnggota::class, 'kk_id')`), belum menggunakan `SoftDeletes`. |
| [KkAnggota.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Models/KkAnggota.php) | `kk_anggotas` | Menggunakan `ScopedByWilayahName` (filter teks `kelurahan`/`kecamatan`!) & `SoftDeletes`. Memiliki mutator `setSurveyAnswerIdAttribute` yang mengisi `form_answer_id` dan `survey_answer_id` bersamaan. Hook `created`/`updated` memanggil `handleTemporaryNik()` & `syncOpdIntegrationStatus()`. Memiliki `addRiwayatMenetap()` (append JSONB) dan `scopeEligibleForOpdSync()`. |
| [BuildingOwner.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Models/BuildingOwner.php) & [BuildingOwnerRecord.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Models/BuildingOwnerRecord.php) | `building_owners`, `building_owner_records` | Model ada, tetapi tabel kosong (0 baris) karena bug di `SurveyHelper::syncBuildingOwnership()`. |
| [OpdDataSource.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Models/OpdDataSource.php) | `opd_data_sources` | Sudah sangat matang: enkripsi `auth_credentials` & `callback_secret` via `Crypt::encryptString`, `hidden` dari JSON/Livewire, mendukung tipe `API` dan `EXCEL`. |
| [IntegrasiDataOpd.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Models/IntegrasiDataOpd.php) | `integrasi_data_opd` | Relasi `opd()`, scope `exist()`, `notExist()`, `hasError()`, `whereOpdCode()`. Belum berelasi ke entitas penduduk (`person_id`). |
| [IntegrasiOpdSearchIndex.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Models/IntegrasiOpdSearchIndex.php) | `integrasi_opd_search_index` | **Temuan:** Relasi `formAnswer()` masih memakai foreign key `'survey_answer_id'` bukan `'form_answer_id'`. |
| [TemporaryNik.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Models/TemporaryNik.php) | `temporary_niks` | Mengelola NIK sementara prefix `00`. |
| [ScopedByWilayahName.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Traits/ScopedByWilayahName.php) | - | Scoping RBAC untuk `KkAnggota` memakai string match (`where('kecamatan', $actor->kecamatan)`), rentan salah ketik/spasi dibanding FK ID. |
| [HasRowLevelSecurity.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Traits/HasRowLevelSecurity.php) | - | Row-Level Security berbasis Spatie Role/Permission untuk `FormAnswer` dan model lain. |

---

## 2. Audit Mekanisme Sinkronisasi Saat Ini

### 2.1 Sinkronisasi Real-Time (`FormAnswer` → `kks` & `kk_anggotas`)
- **Lokasi Kode:** [SurveyHelper.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Traits/SurveyHelper.php) — method `moveNikToNewSurvey()` (baris 928–1079), `syncKkFromAnswer()` (baris 1130–1312), `syncBuildingOwnership()` (baris 1314–1355).
- **Pemicu (Callers — 5 titik):**
  1. `App\Http\Controllers\Api\SurveyController` (store baris 112–116; update baris 298–300 — `syncBuildingOwnership` bahkan di-comment pada update!).
  2. `App\Livewire\Page\Login\PageFormSurveyAnswer` (update baris 365; store baris 403–406).
  3. `App\Livewire\Page\Login\PageDetailBlokSurvey` (baris 884).
  4. `App\Livewire\Modals\ModalPendataanKeluarga` (baris 522).
- **Eksekusi:** **Synchronous** di dalam HTTP/Livewire request, dipanggil manual oleh controller/Livewire (BUKAN lewat `FormAnswerObserver`!).
- **Catatan `FormAnswerObserver`:** [FormAnswerObserver.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Observers/FormAnswerObserver.php) hanya menjalankan 4 aksi: `SanitizeCoordinateAction`, `SyncBlockAction`, `DetectAnomalyAction`, `NotifyWhatsAppAction`. Sinkronisasi KK/Penduduk **tidak** berada di observer.

### 2.2 Sinkronisasi Massal / Re-sync (`survey:sync-kk` & `ResetAndSyncKkJob`)
- **Lokasi Kode:** [SyncKKFromSurveyAnswer.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Console/Commands/SyncKKFromSurveyAnswer.php) dan [ResetAndSyncKkJob.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Jobs/ResetAndSyncKkJob.php).
- **Temuan Kritis pada `SyncKKFromSurveyAnswer.php`:**
  1. **Bypass `form_answer_id`:** Menggunakan `DB::table('kk_anggotas')->insert()` dan hanya mengisi `'survey_answer_id' => $surveyAnswer->id` (baris 297). Kolom `form_answer_id` tidak diisi!
  2. **Non-Idempotent Matching (Non-Fresh):** Pada baris 234–286, pencocokan baris lama menggunakan `array_shift($existingRows[$groupKey])` berdasarkan grup `(survey_answer_id, kk_id)` tanpa mencocokkan `nik`. Perubahan urutan anggota di JSON menyebabkan data NIK tertukar antar baris ID.
  3. **Orphan Handling Menyebabkan NULL:** Pada baris 433–439, sisa anggota diset `'survey_answer_id' => null` tanpa soft-delete, menghasilkan 76 baris dengan `form_answer_id = NULL` di database.
  4. **Destructive `--fresh` Mode:** Baris 62 menjalankan `TRUNCATE TABLE kk_anggotas, kks, temporary_niks RESTART IDENTITY CASCADE;` yang menghapus seluruh `riwayat_menetap` historis dan mereset ID!

### 2.3 Bug Kritis pada `SurveyHelper::syncBuildingOwnership()`
- Pada baris 1319–1354, kode membaca `$root['status_kepemilikan_bangunan']`, `$root['nik_kepemilikan_bangunan']`, `$root['alamat_lengkap']`, `$root['nop']` di **root array**. Padahal struktur JSON aktual menyimpannya di bawah `informasi_bangunan.*`, `informasi_alamat.*`, dan `verifikasi_data_pbb.*`. Akibatnya method selalu `return` di baris 1321 dan tabel `building_owners` / `building_owner_records` tetap 0 baris.

### 2.4 Sinkronisasi OPD (`OpdIntegrationService` & `OpdFilterIndexerService`)
- **Lokasi:** [OpdIntegrationService.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Services/Opd/OpdIntegrationService.php), [OpdFilterIndexerService.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Services/Opd/OpdFilterIndexerService.php), `OpdDynamicImportService`, serta Jobs `ChunkSyncOpdJob`, `SyncNikToOpdJob`, `RefreshOpdNikJob`, `FinalizeOpdSyncRunJob`.
- **Mekanisme:** Sudah baik menggunakan Circuit Breaker, Atomic Upsert (`ON CONFLICT (nik, opd_id) DO UPDATE`), dan flat facet indexing ke `integrasi_opd_search_index`.
- **Kelemahan:** (1) `OpdFilterIndexerService` hanya menuliskan `survey_answer_id` (tidak `form_answer_id`); (2) Upsert menimpa `response` lama tanpa mencatat versi/histori; (3) Status `EXIST`/`NOT_EXIST` diikat ke `kk_anggotas` bukan ke `persons`.

---

## 3. Audit Penggunaan `survey_answer_id` di Seluruh Source Code

Ditemukan **18 file aplikasi + 8 file migrasi + 1 view Blade** yang masih mereferensikan `survey_answer_id`:

| Kategori | File | Cara Penggunaan | Tindakan Migrasi |
|---|---|---|---|
| **Core Sync & Helper** | `app/Traits/SurveyHelper.php` | Query `where('survey_answer_id')`, `updateOrCreate`, `moveNikToNewSurvey`, `syncBuildingOwnership` | Ganti ke `form_answer_id` & delegasikan ke `PopulationSyncService` |
| **Core Sync Command** | `app/Console/Commands/SyncKKFromSurveyAnswer.php` | Insert/update/orphan query `kk_anggotas.survey_answer_id` | Ganti ke `form_answer_id` + arsitektur sync baru |
| **Core Sync Command** | `app/Console/Commands/SyncSurveyBlocks.php` | `ON CONFLICT (survey_answer_id, map_block_id)` pada view/tabel | Pastikan target `form_answer_blocks.form_answer_id` |
| **Restore Command** | `app/Console/Commands/RestoreSurveyorDataCommand.php` | Dual-populate `form_answer_id` & `survey_answer_id` saat restore backup | Hapus pengisian `survey_answer_id` pada fase Contract |
| **Models** | `app/Models/KkAnggota.php` | Accessor/mutator alias `survey_answer_id` | Pertahankan read-only accessor kompatibilitas sementara, hapus write ke kolom |
| **Models** | `app/Models/IntegrasiOpdSearchIndex.php` | Cast & `belongsTo(FormAnswer::class, 'survey_answer_id')` | Ubah FK ke `form_answer_id` |
| **OPD Indexer** | `app/Services/Opd/OpdFilterIndexerService.php` | Pluck & insert `survey_answer_id` | Ubah ke `form_answer_id` (+ `person_id`) |
| **API Controllers** | `app/Http/Controllers/Api/SurveyController.php` | 6 query `whereColumn('kk_anggotas.survey_answer_id', 'form_answers.id')` & `oidx.survey_answer_id` | Ubah semua join ke `form_answer_id` |
| **API Controllers** | `app/Http/Controllers/Api/KKController.php` | Select & response payload `'survey_answer_id'` | Query dari `form_answer_id`, alias JSON response `'survey_answer_id'` untuk kompatibilitas mobile |
| **API Controllers** | `app/Http/Controllers/Api/Maps/MapDataController.php` | Fallback `orWhereColumn(...survey_answer_id)` & `COALESCE(form_answer_id, survey_answer_id)` | Sederhanakan langsung ke `form_answer_id` |
| **Internal API** | `app/Http/Controllers/Internal/InternalMapDataProviderController.php` | `oidx.survey_answer_id` & `COALESCE(form_answer_id, survey_answer_id)` | Sederhanakan langsung ke `form_answer_id` |
| **Livewire** | `app/Livewire/Data/TableWargaList.php`, `SummaryWargaList.php`, `TableMapWargaList.php`, `Page/Login/PageRekapHarian.php` | Join `kk_anggotas.survey_answer_id = form_answers.id` | Ubah join ke `kk_anggotas.form_answer_id` |
| **Blade View** | `resources/views/livewire/data/table-survey-anomaly-list.blade.php` | `$i->survey_answer_id` (mengakses alias view/model) | Ubah ke `$i->form_answer_id` |
| **Migrations & Views** | `mv_dashboard_data_warga_pku_*`, `mv_survey_wilayah`, `survey_compatibility_views` | Alias kolom `fa.id AS survey_answer_id` pada VIEW/MV | Tidak bergantung pada kolom `kk_anggotas.survey_answer_id` — aman! |

---

## 4. Dependency Map Modul Utama

```mermaid
flowchart LR
    FA["form_answers (JSONB)"] --> SH["SurveyHelper (Sync)"]
    FA --> OBS["FormAnswerObserver"]
    FA --> CMD["SyncKKFromSurveyAnswer"]
    OBS --> LOC["form_answer_locations"]
    OBS --> BLK["form_answer_blocks"]
    OBS --> ANM["form_answer_anomalies"]
    SH --> KKS["kks & kk_anggotas"]
    CMD --> KKS
    KKS --> OPD["OpdIntegrationService"]
    OPD --> IDO["integrasi_data_opd"]
    OPD --> IDX["integrasi_opd_search_index"]

    KKS --> LW["Livewire: TableWargaList, SummaryWargaList, TableMapWargaList, DashboardDataModal"]
    KKS --> API["API: SurveyController, KKController, MapDataController"]
    KKS --> EXP["Exports: RekapHarian, RekapBulanan, RekapPendataanWarga, TopSurveyor"]
    FA --> MV["Materialized Views (5 MVs)"]
    MV --> DASH["DashboardService & SummaryDataWargaPkuMvPage"]
    IDX --> MAP["MapDataController & InternalMapDataProviderController"]
```

### Konsumen Terbesar `kk_anggotas` (berdasarkan jumlah referensi kode):
1. `app/Livewire/Data/TableWargaList.php` (69 referensi)
2. `app/Http/Controllers/Api/SurveyController.php` (55 referensi)
3. `app/Livewire/Dashboard/DashboardDataModal.php` (42 referensi)
4. `app/Services/DashboardService.php` (35 referensi)
5. `app/Livewire/Data/SummaryWargaList.php` (35 referensi)
6. `app/Http/Controllers/Api/Maps/MapDataController.php` (17 referensi)
7. `app/Traits/SurveyHelper.php` (13 referensi)
8. `app/Livewire/Data/TableMapWargaList.php` (11 referensi)
9. `app/Services/Opd/OpdIntegrationService.php` (9 referensi)
10. Exports (`RekapHarianMultiSheetExport`, `RekapHarianExport`, `RekapBulananExport`, `RekapPendataanWargaExport`, `TopSurveyorExport`).

---

## 5. Kesimpulan Audit Source Code

- Seluruh jalur tulis ke `kk_anggotas` terkonsentrasi hanya di **2 mekanisme**: `SurveyHelper` (real-time dari 4 titik Livewire/API) dan `SyncKKFromSurveyAnswer` (batch CLI/Job). Ini sangat menguntungkan karena kita dapat menyatukan keduanya ke satu `PopulationSyncService` terpusat!
- Seluruh jalur baca (36 file) sudah siap bermigrasi secara bertahap asalkan kompatibilitas kolom baca pada `kk_anggotas` dan kontrak JSON API (`KKController`, `SurveyController`, `MapDataController`) dijaga selama masa transisi.
