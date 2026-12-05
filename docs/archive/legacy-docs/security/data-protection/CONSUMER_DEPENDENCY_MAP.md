# Peta Ketergantungan Konsumen Data NIK & No. KK (Consumer Dependency Map)

Dokumen ini memetakan seluruh konsumen NIK dan Nomor KK di dalam codebase **SIDAK Pekanbaru** berdasarkan fungsi operasional, sumber data, ketergantungan terhadap plaintext, serta rencana perubahan arsitektural.

---

## 1. Pengelompokan Konsumen Berdasarkan 13 Kategori Operasi

| Kategori Operasi | Konsumen Utama |
|---|---|
| **1. Write NIK / No. KK** | `HouseholdSyncHandler`, `PersonIdentityService`, `BuildingSyncHandler`, `Kk::applyEncryptedNoKk`, `SurveyHelper::syncKkFromAnswer`, `SyncKKFromSurveyAnswer`, `DatasetIngestionService`, `OpdIntegrationService`, `Api\AuthController`, `OAuthSSOPKUController`, `OAuthWebViewSSOPKUController`, `PageFormSurveyAnswer`, `PageDetailBlokSurvey`, `ModalPendataanKeluarga`, `Profile`, `PageSetProfile`, `Api\OpdCallbackController`, `GenerateSurveyAnswers`, `GenerateExampleFormAnswers`, `DetectAnomalyNikCommand` |
| **2. Read NIK / No. KK** | `FormAnswer`, `Kk`, `KkAnggota`, `Person`, `PersonIdentifier`, `BuildingOwnership`, `OpdDatasetRecord`, `OpdPersonMatch`, `TableWargaList`, `TableMapWargaList`, `DashboardDataModal`, `OpdNikInspector`, `TableOpdDataRecap`, `OpdDatasetExplorer`, `MapOpdDatasetViewerService`, `UniversalTableQueryService`, `Api\KKController`, `Api\SurveyController` |
| **3. Search NIK / No. KK** | `Api\KKController::index`, `Api\SurveyController` (index, search, map), `Api\Maps\MapDataController::search`, `Api\UserController::index`, `Livewire\Data\SummaryWargaList`, `Livewire\Data\TableWargaList`, `Livewire\Data\TableMapWargaList`, `Livewire\Dashboard\DashboardDataModal`, `Livewire\Opd\OpdNikInspector`, `Livewire\Opd\TableOpdDataRecap`, `Livewire\Opd\OpdDatasetExplorer`, `Livewire\Opd\OpdCallbackLogsList`, `UniversalTableQueryService`, `KependudukanFilterSidebar`, `WithFormDinamisAutoFill` |
| **4. Compare NIK / No. KK** | `SurveyHelper::extractNiksFromAnswers`, `SurveyHelper::validateUniqueNiksInPayload`, `PersonIdentityService::upgradeOrCorrectNik`, `OpdDynamicImportService::buildPreviewMulti`, `DatasetIngestionService::ingestRows`, `DetectAnomalyNikCommand` |
| **5. Match NIK antar tabel** | `PersonIdentityService::findPersonByNik`, `NikMatchingService::matchRecord`, `OpdIntegrationService::reconcileWithKkAnggotas`, `PopulationSyncService::rematchUnmatchedOpdRecords`, `MapOpdCatalogService::collectCitizensForAnswers`, `OpdFilterIndexerService`, `SurveyHelper::getPreviousNikLocations`, `Api\KKController::checkNik`, `TableOpdDataRecap`, `OpdDatasetExplorer`, `OpdMatchingCenter`, `KkAnggota::handleTemporaryNik` |
| **6. Join berdasarkan NIK** | `Api\SurveyController` (join `kk_anggotas.nik = integrasi_data_opd.nik`), `AnalyticsQueryEngine` (via `extracted_nik_hash` & `person_id`), `DatasetProfilerService` (via `extracted_nik_hash`), `InternalMapDataProviderController` (via `kk_anggotas.person_id` -> `opd_person_matches`) |
| **7. Send NIK ke API eksternal** | `OpdIntegrationService::syncSingleNik`, `HighSpeedChunkSyncJob`, `ChunkSyncOpdJob`, `SyncNikToOpdJob`, `RefreshOpdNikJob`, `GenericJsonOpdAdapter`, `AbstractOpdAdapter`, `DailyOpdSyncCommand`, `PopulationSyncService::dispatchRealtimeOpdEnrichment` |
| **8. Return NIK ke frontend** | `InternalMapDataProviderController`, `Api\SurveyController`, `Api\Maps\MapDataController`, `Api\KKController`, `MapOpdDatasetViewerService`, `UniversalTableQueryService`, `DynamicSpatialMap`, `KependudukanFilterSidebar`, `SummaryWargaList`, `TableWargaList`, `TableOpdDataRecap`, `OpdDatasetExplorer`, `OpdNikInspector`, `Profile`, `PageSetProfile` |
| **9. Export NIK** | `DaftarSurveyExport`, `ExportDaftarSurveyJob`, `ExportUniversalAnalyticsTableJob`, `DataExportCollection`, `OpdDataRecapExport`, `RekapBulananExport`, `RekapHarianExport`, `RekapHarianMultiSheetExport`, `KartuKontrolBaasExport`, `KependudukanLogPage` (CSV), `ExportUserJob` |
| **10. Import NIK** | `OpdDynamicImportService`, `ExcelDatasetImporter`, `TableImportOpdExcel`, `ProcessOpdExcelImportJob`, `ImportOpdDynamicExcelJob`, `LegacyCustomerImport` |
| **11. Log NIK** | `SurveyLogHelper` (`form_answers.logs` & `form_answer_workflow_histories`), `RefreshOpdNikJob::failed()`, `SyncNikToOpdJob`, `OpdIntegrationService`, `KependudukanVerificationLog`, `DetectAnomalyNikCommand` |
| **12. Cache NIK** | `OpdNikSyncState` (`nik_hash`), Redis telemetry & circuit breaker (`circuit:state:*`), `OpdIntegrationService::testConnection` preview |
| **13. Restore NIK** | `RestoreSurveyorDataCommand`, `PopulationBackfillCommand`, `PopulationReconcileCommand`, `SyncKKFromSurveyAnswer`, `OpdLegacyMigrateCommand` |

---

## 2. Matriks Ketergantungan Konsumen Lengkap (Consumer Dependency Matrix)

### A. Console Commands & Scheduler Tasks

| Consumer | Sumber NIK / KK | Tujuan | Operasi | Ketergantungan Plaintext | Rencana Perubahan |
|---|---|---|---|---|---|
| `SyncKKFromSurveyAnswer` (`survey:sync-kk`) | `form_answers.answers` | `kks`, `kk_anggotas`, `temporary_niks`, `opd_person_matches` | Read JSONB, Match, Write, Reconcile | **Penuh** (`whereIn('no_kk')`, insert plaintext `kk_anggotas.nik`, `TemporaryNik`) | Baca via `SensitiveFieldResolver`, lookup `no_kk_hash` & `nik_hash`, tulis `*_encrypted`/`*_hash`/`*_masked`. |
| `RestoreSurveyorDataCommand` (`sidak:restore-surveyor`) | DB Staging (`survey_answers`, `users`, `integrasi_data_opd`, `temporary_niks`) | `form_answers`, `users`, `persons`, `kks`, `kk_anggotas`, `opd_dataset_records`, `integrasi_opd_search_index` | Restore, Transform, Backfill | **Penuh** (salin mentah JSON `answers`, `users.nik`, `raw_payload`, `mapped_payload`, `source_record_key`) | Enkripsi & hash otomatis saat step restore (`restoreAnswers`, `restoreUsers`, `restoreOpdIntegrationModern`), tambah *Post-Restore Validation Gate*. |
| `PopulationBackfillCommand` (`population:backfill`) | `form_answers.answers` | `persons`, `person_identifiers`, `kks`, `kk_anggotas`, `building_ownerships` | Read, Encrypt, Sync | Baca `answers` via `FormAnswer` | Mendukung pembacaan `answers` baik plaintext (masa transisi) maupun terenkripsi `enc:v1:...` via `SensitiveFieldResolver`. |
| `PopulationReconcileCommand` (`population:reconcile`) | `form_answers.answers` & `survey_sync_logs` | Population Data Hub | Reconcile | Baca `answers` | Gunakan `SensitiveFieldResolver` saat membaca `form_answers.answers`. |
| `PopulationValidateCommand` (`population:validate`) | `kk_anggotas`, `persons`, `integrasi_data_opd`, `opd_dataset_records` | Console output | Validate gates | **Tinggi** (`COUNT(DISTINCT TRIM(nik))` pada `kk_anggotas.nik`) | Ganti validasi Gate 3 dari `TRIM(nik)` menjadi `COUNT(DISTINCT nik_hash)` pada `kk_anggotas`. |
| `DailyOpdSyncCommand` (`opd:sync-daily`) | `kk_anggotas`, `opd_dataset_records`, `opd_nik_sync_states` | `HighSpeedChunkSyncJob`, `ChunkSyncOpdJob`, `SyncNikToOpdJob` | Stream NIK, TTL Check, Dispatch Queue | **Penuh** (baca `kk_anggotas.nik` & `mapped_payload->>'nik'`, kirim array NIK plaintext ke Queue Job) | Stream `person_id` / `nik_hash` ke job queue (zero plaintext in queue payload); fallback dekripsi hanya di worker saat HTTP call. |
| `DetectAnomalyNikCommand` (`survey:detect-anomaly-nik`) | `form_answers.answers` | Console report & update `form_answers.answers` & `logs` | Scan duplicates, Assign temp NIK, Log | **Penuh** (bandingkan string NIK plaintext, cetak tabel plaintext, log plaintext) | Deteksi duplikat via `nik_hash`, masking tampilan console & log, tulis hasil `--fix` dalam format terenkripsi. |
| `SyncTemporaryNikCommand` & `CleanupExpiredTemporaryNik` | `form_answers.answers`, `temporary_niks` | `temporary_niks` | Sync & Cleanup | **Sedang** (membaca `nik` dari JSONB & mencocokkan ke `temporary_niks.nik`) | Gunakan `nik_hash` untuk pencocokan antara `answers` dan `temporary_niks`. |
| `ReindexOpdSearchCommand` | `opd_dataset_records`, `kk_anggotas` | `integrasi_opd_search_index` | Reindex facets | **Sedang** (via `OpdFilterIndexerService`) | Join menggunakan `person_id` / `nik_hash`, hapus ketergantungan kolom `nik` plaintext. |
| `RetryFailedOpdSyncCommand` | `integrasi_data_opd` / `opd_dataset_records` | `SyncNikToOpdJob` / `HighSpeedChunkSyncJob` | Retry failed sync | **Tinggi** | Dispatch berdasarkan `person_id` atau `nik_hash`, bukan plaintext `nik`. |
| `OpdLegacyMigrateCommand` | `integrasi_data_opd_legacy_archive` | `opd_dataset_records` | Migrate legacy OPD | **Tinggi** | Gunakan `SensitiveFieldResolver` & `source_record_key = 'nik_hash:...'`. |
| `GenerateSurveyAnswers`, `GenerateExampleFormAnswers`, `FixAnomaliDataSurvey` | Faker / `form_answers.answers` | `form_answers`, `kks`, `kk_anggotas` | Seed/Fix | **Penuh** | Pastikan generator menulis via mutator/service terenkripsi dan fixer tidak menimpa ciphertext. |

### B. Queue Jobs

| Consumer | Sumber NIK / KK | Tujuan | Operasi | Ketergantungan Plaintext | Rencana Perubahan |
|---|---|---|---|---|---|
| `HighSpeedChunkSyncJob` | Serialized `$this->nikList` | Outbound OPD API (`Http::pool`), `OpdIntegrationService::persistBatchResults` | Send API, Match, Persist | **Penuh** (`public array $nikList` plaintext tersimpan di tabel `jobs` / `failed_jobs` / Redis) | Ubah konstruktor agar menerima `array $personIds` atau `array $nikHashes`; dekripsi di dalam `handle()` sesaat sebelum `Http::pool`. |
| `ChunkSyncOpdJob` & `SyncNikToOpdJob` | Serialized `$this->nikList` / `$this->nik` | `OpdIntegrationService::syncSingleNik` | Send API, Log | **Penuh** (NIK plaintext di queue payload & meta error) | Migrasi ke `personId` / `nikHash` atau hapus demi menyatukan ke `HighSpeedChunkSyncJob`. |
| `RefreshOpdNikJob` | Serialized `$this->nik` | `OpdIntegrationService::syncSingleNik`, `laravel.log` | Send API, Log error | **Penuh** (`failed()` mencatat `NIK [{$this->nik}]` ke log!) | Ganti argumen dengan `nikHash` / encrypted token sementara berumur pendek atau `person_id`, mask seluruh error log. |
| `SyncFormAnswerPopulationJob` & `BackfillPopulationHubJob` | `form_answer_id` | `PopulationSyncService` | Background sync | Tidak menyimpan NIK di payload job | Tetap pertahankan ID-only payload; pastikan `PopulationSyncService` membaca via resolver. |
| `ResetAndSyncKkJob` | `form_answers` | Memanggil `survey:sync-kk` | Background sync | Tidak langsung di payload | Bergantung pada pembaruan `SyncKKFromSurveyAnswer`. |
| `ProcessOpdExcelImportJob` & `ImportOpdDynamicExcelJob` | File Excel di storage | `OpdDynamicImportService` / `ExcelDatasetImporter` | Parse & Ingest | Baca file Excel mentah | Amankan file temporary (`0600`), hapus segera di `finally`, pastikan log/summary ter-masking. |
| `ExportDaftarSurveyJob` & `ExportUniversalAnalyticsTableJob` | `form_answers`, `kk_anggotas`, `opd_dataset_records` | File XLSX di `storage/app/public/exports/` | Export Excel | **Penuh** (`nik_kepemilikan_bangunan`, `no_kk`, `nik`) | Masking default via `SensitiveDataAccessPolicy`; izinkan unmasked hanya jika `pii.export.unmasked` + audit log; pindah ke disk private. |

### C. Services & Traits

| Consumer | Sumber NIK / KK | Tujuan | Operasi | Ketergantungan Plaintext | Rencana Perubahan |
|---|---|---|---|---|---|
| `PiiCryptoService` | Input string | Ciphertext & HMAC | Encrypt, Decrypt, Blind Index, Mask | Menggunakan `Crypt::encryptString` & fallback `APP_KEY` | Berevolusi / mendelegasikan ke `SensitiveDataService` (AES-256-GCM + AAD + key terpisah + key version). |
| `PersonIdentityService` | `$memberData['nik']` | `persons`, `person_identifiers`, `temporary_niks` | Normalize, Encrypt, Blind Index, Match, Merge | Sudah pakai `PiiCryptoService` | Integrasikan `SensitiveDataService` dengan domain `IdentifierDomain::Nik` dan lookup `temporary_niks.nik_hash`. |
| `HouseholdSyncHandler` | `$answers['pendataan_kartu_keluarga']` | `kks`, `kk_anggotas`, `persons` | Read JSONB, Sync `kks` & `kk_anggotas` | **Tinggi** (`KkAnggota` cari via `nik` & tulis `nik` plaintext; `Kk` tulis dual `no_kk`) | Baca via `SensitiveFieldResolver`, cari `kk_anggotas` via `nik_hash` / `person_id`, tulis `nik_encrypted`/`nik_hash`/`nik_masked`. |
| `BuildingSyncHandler` | `$answers['informasi_bangunan']['nik_kepemilikan_bangunan']` | `building_ownerships` | Read, Encrypt, Blind Index | Sudah enkripsi `owner_nik` | Gunakan `SensitiveFieldResolver` untuk dekripsi input JSONB jika terenkripsi. |
| `PopulationSyncService` | `persons` | `opd_person_matches`, `RefreshOpdNikJob` | Rematch & Dispatch | **Bug**: query kolom `primary_nik_encrypted` yang salah | Perbaiki ke kolom `primary_nik`, gunakan `SensitiveDataService`, dispatch tanpa plaintext NIK. |
| `OpdIntegrationService` | `kk_anggotas`, API OPD | `opd_dataset_records`, `opd_person_matches`, `opd_nik_sync_states`, `OpdFilterIndexerService` | Send API, Match, Persist JSONB | **Tinggi** (`whereIn('nik', $allNiks)` di `kk_anggotas`; tulis NIK plaintext ke `raw_payload` & `mapped_payload`) | Lookup `kk_anggotas` via `nik_hash`; redact/enkripsi NIK pada `raw_payload` & `mapped_payload`; `source_record_key = 'nik_hash:...'`. |
| `DatasetSchemaService` | `$rawRow` (API/Excel) | `opd_dataset_records` | Validasi & `resolveSourceRecordKey` | **Tinggi** (`source_record_key = 'nik:'.$extractedNik`) | Ubah `resolveSourceRecordKey` menjadi `'nik_hash:'.$nikHash` dan proteksi field bertipe `nik`/`is_nik_field`. |
| `DatasetIngestionService` | `$rawRows`, `persons`, `kk_anggotas` | `opd_dataset_records`, `opd_dataset_record_histories`, `opd_person_matches`, `integrasi_opd_search_index` | Ingest, Hash, Match, Index | **Tinggi** (simpan NIK plaintext di JSONB & `integrasi_opd_search_index.nik`) | Enkripsi/masking field NIK sebelum menulis `raw_payload` & `mapped_payload`; isi `nik_hash` pada search index. |
| `NikMatchingService` | `opd_dataset_records.extracted_nik_hash` | `opd_person_matches`, `person_data_conflicts` | Match | Sudah berbasis `nik_hash` | Pertahankan berbasis `nik_hash`; pastikan `source_b_value` hanya masked. |
| `OpdFilterIndexerService` | `kk_anggotas`, payload OPD | `integrasi_opd_search_index` | Lookup & Insert Facet | **Tinggi** (`where('nik', $nik)` & insert kolom `nik`) | Lookup `kk_anggotas` via `nik_hash` / `person_id`; tulis `nik_hash` & `person_id`. |
| `OpdDynamicImportService` & `ExcelDatasetImporter` | File Excel OPD | `DatasetIngestionService`, `IntegrasiDataOpd` | Inspect, Preview, Import | **Tinggi** (`IntegrasiDataOpd::whereIn('nik', ...)` di `buildPreviewMulti`, validasi error tampilkan NIK mentah) | Cek eksisting via `opd_dataset_records.extracted_nik_hash`; masking NIK pada error message jika perlu. |
| `MapOpdCatalogService` | `kk_anggotas`, `form_answers.answers` | Katalog OPD rumah/blok | Collect NIK hashes | **Bug Kritis**: pakai `hash('sha256', ...)` bukan HMAC; baca `kk_anggotas.nik` plaintext | Gunakan `kk_anggotas.nik_hash` & `SensitiveDataService::blindIndex()` untuk owner NIK. |
| `MapOpdDatasetViewerService` | `opd_dataset_records` | Modal Map Viewer | Query, Format, Mask | **Sedang** (membaca `mapped_payload->>'nik'` untuk role `SUPER-ADMIN`/`ADMIN`, `LIKE` pada JSONB) | Dekripsi eksplisit dari `extracted_nik` hanya jika authorized & audited; search NIK 16-digit diarahkan ke `extracted_nik_hash`. |
| `UniversalTableQueryService`, `UniversalValueFormatterService`, `UniversalColumnResolverService` | `kk_anggotas`, `kks`, `persons`, `opd_dataset_records` | Analytics & Drilldown Table | Query, Search, Sort, Mask | **Tinggi** (`ka.nik ILIKE`, `kh.no_kk ILIKE`, `SELECT ka.nik, kh.no_kk`) | Gunakan `nik_masked` / `no_kk_masked` sebagai default display; pencarian 16-digit via `nik_hash`/`no_kk_hash`; dekripsi hanya via policy. |
| `AnalyticsQueryEngine`, `DatasetProfilerService`, `AnalyticsAiIntelligenceService` | `opd_dataset_records`, `kk_anggotas` | Grafik & AI Insights | Aggregate, Profile, Guard | Sudah pakai `extracted_nik_hash` & `AiPrivacyGuard` | Pastikan `AiPrivacyGuard` tidak menerima `answers` atau `mapped_payload` yang belum terproteksi. |
| `SurveyHelper` | `form_answers.answers`, `kk_anggotas`, `kks` | `kk_anggotas`, `kks`, `form_answers` | Extract, Move NIK, Sync, Validate, DOB from NIK | **Penuh** (`whereIn('kk_anggotas.nik', $niks)`, `Kk::firstOrCreate(['no_kk' => $noKk])`) | Refactor ke `SensitiveFieldResolver` & `SensitiveIdentifierRepository` (lookup `nik_hash` / `no_kk_hash`). |
| `SurveyLogHelper` | `form_answers`, `$nikData` | `form_answers.logs`, `form_answer_workflow_histories` | Log mutasi NIK/KK | **Penuh** (mencatat NIK & No. KK plaintext di pesan & detail JSON log) | Masking seluruh NIK & No. KK sebelum ditulis ke log; simpan `nik_hash` bila perlu korelasi. |
| `WithFormDinamisAutoFill` | `users` | Form dinamis inline lookup | Search User by NIK | **Tinggi** (`User::where('nik', $idUpper)`) | Query ke `users.nik_hash = blindIndex($idUpper)`. |

### D. Controllers (API & Web)

| Consumer | Sumber NIK / KK | Tujuan | Operasi | Ketergantungan Plaintext | Rencana Perubahan |
|---|---|---|---|---|---|
| `Api\SurveyController` | `form_answers`, `kk_anggotas`, `kks`, `integrasi_data_opd` | JSON API Response (List, Detail, Create, Update, Map) | Search, Filter, Join, Write, Return | **Penuh** (`kk_anggotas.nik ILIKE`, `kks.no_kk ILIKE`, `answers::text ILIKE`, `join ido.nik = ka.nik`, return `nik` & `nik_list` mentah) | Search exact via `nik_hash`/`no_kk_hash`, prefix via `nik_masked`, join via `person_id`/`nik_hash`, masking response API sesuai `SensitiveDataAccessPolicy`. |
| `Api\KKController` | `kks`, `kk_anggotas`, `form_answers.answers`, `BuildingOwner` | JSON API (`/api/kk`, `/api/kk/check-nik`, `/api/kk/check-building-ownership`) | Search, Filter, Return, Check | **Penuh** (`where('no_kk')`, `where('nik')`, `LIKE`, return `no_kk` & `nik` mentah; refer ke `BuildingOwner` yang sudah dihapus) | Lookup via `no_kk_hash`, `nik_hash`, `owner_nik_hash` (`building_ownerships`); response kendaraan & detail warga dimasking sesuai permission. |
| `Api\Maps\MapDataController` | `kk_anggotas`, `form_answers.answers` | JSON Search & Marker Peta | Search & Return | **Penuh** (`kk_anggotas.nik ILIKE`, `answers->...->>'nik_kepemilikan_bangunan' ILIKE`, return `'nik' => ...`) | Search 16-digit via `nik_hash` & `building_ownerships.owner_nik_hash`; return hanya `nik_masked` atau hapus dari marker list. |
| `Internal\InternalMapDataProviderController` | `kk_anggotas`, `opd_person_matches` | JSON Koordinat Peta Internal (`/internal/map-data/coordinates`) | Read & Return | **Tinggi** (mengembalikan `'nik'` dan `'nik_list'` plaintext hingga 5.000 rumah!) | Hilangkan `nik_list` plaintext dari payload koordinat peta; tampilkan `nik_masked` atau muat detail terotorisasi per-rumah saat popup/modal dibuka. |
| `Api\OpdCallbackController` | HTTP POST body | `opd_callback_events`, `RefreshOpdNikJob` | Write & Dispatch | **Penuh** (simpan `nik` plaintext & payload mentah ke DB, kirim `nik` ke job) | Simpan `nik_hash` & `nik_masked`, redaksi NIK di `payload`, dispatch job dengan `nikHash` / `person_id`. |
| `Api\AuthController`, `Api\UserController`, `OAuthSSOPKUController`, `OAuthWebViewSSOPKUController` | `users`, Input/SSO | `users`, Auth response | Read, Search, Validate Unique, Write | **Penuh** (`unique:users,nik`, `orWhere('nik', $nik)`, `where('nik', 'like', ...)`) | Tambah `nik_encrypted`, `nik_hash`, `nik_masked` di `users`; validasi unik & login SSO menggunakan `nik_hash`. |
| `Api\FormController` | Generator random | API Response | Generate temp NIK | Mengembalikan nomor `99...` | Pastikan format konsisten & tidak bertabrakan dengan aturan `00...`. |

### E. Livewire Components, Exports & Imports

| Consumer | Sumber NIK / KK | Tujuan | Operasi | Ketergantungan Plaintext | Rencana Perubahan |
|---|---|---|---|---|---|
| `PageFormSurveyAnswer`, `PageDetailBlokSurvey`, `ModalPendataanKeluarga` | `form_answers.answers`, `TemporaryNik` | Form state & Save | Read, Edit, Validate, Sync | **Tinggi** (hydrating & saving raw `answers`) | Hydrate form edit via `SensitiveFieldResolver::projectAnswersForActor()` (hanya jika berwenang edit); enkripsi ulang saat save. |
| `SummaryWargaList`, `TableWargaList`, `TableMapWargaList`, `DashboardDataModal` | `kk_anggotas`, `kks`, `form_answers` | Tabel UI & Modal | Search, Read, Display | **Penuh** (`nik ILIKE`, `no_kk LIKE`, tampilkan kolom `nik` & `no_kk` langsung) | Tampilkan `nik_masked` / `no_kk_masked` default + tombol "Tampilkan NIK" (dengan audit log & permission); search 16-digit via `*_hash`. |
| `KependudukanFilterSidebar`, `DynamicSpatialMap` | API Peta & State | UI Sidebar & Masking | Search & Mask | Sudah memiliki konfigurasi masking di `DynamicSpatialMap` | Samakan aturan masking ke `SensitiveDataService` & pastikan backend tidak mengirim plaintext ke browser. |
| `OpdNikInspector`, `TableOpdDataRecap`, `OpdDatasetExplorer`, `OpdMatchingCenter`, `OpdCallbackLogsList` | `kk_anggotas`, `persons`, `opd_dataset_records`, `opd_callback_events` | UI Monitoring OPD | Search, View, Recheck | **Tinggi** (`KkAnggota::where('nik')`, `IntegrasiDataOpd::where('nik')`, `syncSingleNik($opd, $record->nik)`) | Lookup via `nik_hash`, tampilan default `nik_masked`, recheck API mengambil NIK via explicit decrypt di service. |
| `Profile`, `PageSetProfile`, `KependudukanLogPage` | `users`, `kependudukan_verification_logs` | UI Profile & Export Log | Read, Edit, Export CSV | **Penuh** (`$user->nik`, CSV export `responden_nik`) | Baca via explicit decrypt untuk pemilik akun, export log menggunakan `responden_nik_masked`. |
| `DaftarSurveyExport`, `DataExportCollection`, `OpdDataRecapExport`, `RekapBulananExport`, `RekapHarianExport`, `RekapHarianMultiSheetExport`, `KartuKontrolBaasExport` | `form_answers`, `kk_anggotas`, `opd_dataset_records` | File Excel XLSX | Export | **Penuh** (menulis plaintext NIK & No. KK ke Excel) | Masking default pada kolom NIK/No. KK; unmasked hanya jika user memiliki permission `pii.export.unmasked` + tercatat di audit log. |

---

## 3. Audit Mendalam Perintah Inti

### 3.1 `SyncKKFromSurveyAnswer` (`app/Console/Commands/SyncKKFromSurveyAnswer.php`)
**Alur Aktual Saat Ini:**
1. Mengambil mutex cache `survey_sync_kk_mutex` (7200s). Jika `--fresh`, menjalankan `TRUNCATE TABLE kk_anggotas, kks, temporary_niks RESTART IDENTITY CASCADE`.
2. Membaca `FormAnswer::withTrashed()->select(['id', 'answers', ...])->chunk(200)`.
3. Mengumpulkan `no_kk` plaintext dan temporary NIK (`00...`) dari `$answers['pendataan_kartu_keluarga']`.
4. Mencari eksisting KK via `DB::table('kks')->whereIn('no_kk', $noKks)` dan melakukan bulk insert ke `kks` **hanya kolom `no_kk`** (tanpa mengisi `no_kk_encrypted`, `no_kk_hash`, `no_kk_masked`!).
5. Membaca `kk_anggotas` eksisting per `form_answer_id` + `kk_id` (berdasarkan urutan array, bukan identitas NIK!) lalu melakukan bulk insert/update `kk_anggotas.nik` dalam bentuk plaintext.
6. Menangani orphan dengan meng-set `form_answer_id = null` dan memperbarui `riwayat_menetap`.
7. Sinkronisasi `TemporaryNik::updateOrCreate(['nik' => $tempNik], ...)`.
8. Memanggil `OpdIntegrationService::reconcileWithKkAnggotas()`.

**Risiko Jika Tidak Diubah:**
- Akan langsung gagal/korup jika `form_answers.answers` berisi ciphertext `enc:v1:...` (ciphertext terpotong/tersimpan sebagai plaintext `no_kk` atau gagal match `kks.no_kk_hash`).
- Merusak kolom terenkripsi pada `kks` karena raw `DB::table('kks')->insert()` mem-bypass `Kk::applyEncryptedNoKk()`.
- Jika `kk_anggotas` dicocokkan berdasarkan indeks posisi array saat anggota berubah urutan, histori relasi `person_id` dapat tertukar.

### 3.2 `RestoreSurveyorDataCommand` (`app/Console/Commands/RestoreSurveyorDataCommand.php`)
**Alur Aktual Saat Ini:**
1. Pre-flight check: memblokir database produksi (`db_sidak_production` / mengandung `prod`), memvalidasi konektivitas `staging` -> `pgsql`, memeriksa `backup_db_surveyor.dump` & PostGIS.
2. Menonaktifkan FK check (`SET session_replication_role = 'replica'`).
3. Step 1 (`restoreUsersAndRoleAssignments`): menyalin `users` mentah dari `staging` (**termasuk `users.nik` plaintext**).
4. Step 5 (`restoreAnswers`): menyalin `survey_answers.answers` dan `survey_answers.logs` langsung ke `form_answers` (**plaintext JSONB NIK/No. KK masuk kembali**), serta memindahkan `logs` ke `form_answer_workflow_histories` (**menginjeksikan kembali 2.511 pesan berisi NIK plaintext**).
5. Step 7 (`restoreTemporaryNiks`): menyalin `temporary_niks` mentah.
6. Step 10 (`runPopulationHubBackfill`): memanggil `population:backfill` -> menghasilkan `persons`, `person_identifiers`, `kks`, `kk_anggotas`, `building_ownerships`.
7. Step 11 (`restoreOpdIntegrationModern`): membaca `staging.integrasi_data_opd` dan mengisi `opd_dataset_records` (`source_record_key = 'nik:'.$nik`, **`raw_payload` & `mapped_payload` berisi NIK plaintext!**) dan `integrasi_opd_search_index`.

**Risiko Jika Tidak Diubah:**
- Setiap kali restore dijalankan dari backup/staging lama, seluruh proteksi enkripsi di `form_answers`, `users`, `opd_dataset_records`, dan `form_answer_workflow_histories` akan kembali tertimpa oleh data plaintext.
- Jika sumber backup adalah dump baru yang sudah terenkripsi dengan *key version* lama, command harus dapat mendeteksi `enc:v1:` vs `v0` vs plaintext agar tidak terjadi *double encryption*.
