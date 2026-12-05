# Peta Jalan Implementasi & Matriks Verifikasi (Implementation Roadmap)

Dokumen ini menyusun rencana eksekusi bertahap (**Work Packages WP-1 s/d WP-8**) dari fase audit hingga penutupan plaintext secara aman tanpa mengganggu fitur yang berjalan.

---

## 1. Alur Pelaksanaan Bertahap

```mermaid
flowchart LR
    WP1[WP-1: Security Hygiene &<br/>Crypto Foundation<br/>Phase 2] --> WP2[WP-2: Schema Expand &<br/>Dual-Write Layer<br/>Phase 3A]
    WP2 --> WP3[WP-3: Refactor Commands,<br/>Jobs, API & Map View<br/>Phase 3B]
    WP3 --> WP4[WP-4: Resumable Backfill<br/>& Data Sanitization<br/>Phase 4]
    WP4 --> WP5[WP-5: Verification Gates,<br/>Perf & Security Tests<br/>Phase 5]
    WP5 --> WP6[WP-6: Contract & Plaintext<br/>Removal + MV Update<br/>Phase 6]
    WP6 --> WP7[WP-7: Backup Encryption<br/>& Recovery Drill]
    WP7 --> WP8[WP-8: DPIA Sign-Off &<br/>Production Monitoring]
```

---

## 2. Rincian Work Packages & Deliverables

### WP-1: Segera & Pondasi Kriptografi (Fase 2 — Zero DB Risk)
- **Tindakan Segera (Quick Hygiene)**:
  1. Amankan/hapus file `backup_db_surveyor.dump` dari root repositori & perbarui `.gitignore`.
  2. Perbaiki bug `PopulationSyncService::dispatchRealtimeOpdEnrichment()` (`primary_nik` bukan `primary_nik_encrypted`).
  3. Perbaiki bug `MapOpdCatalogService::collectCitizensForAnswers()` (ganti `hash('sha256')` ke HMAC blind index).
- **Deliverables**:
  - `config/security.php` (konfigurasi 4 kelas kunci terpisah + legacy fallback `v0`).
  - `app/Enums/Security/IdentifierDomain.php`.
  - `app/Services/Security/SensitiveDataService.php` (AES-256-GCM + AAD + versioning + HMAC-SHA-256 + normalisasi + masking + legacy `v0` read).
  - `app/Services/Security/SensitiveFieldResolver.php`, `SensitiveIdentifierRepository.php`, `SensitiveDataAccessPolicy.php`, `SensitiveDataAuditLogger.php`, `SensitiveDataMigrationService.php`.
  - Adapter kompatibilitas pada `PiiCryptoService.php` agar kode lama langsung memanfaatkan service baru.
  - Unit Test Suite (`SensitiveDataServiceTest`).

### WP-2: Expand Schema & Compatibility Layer (Fase 3A — Additive Migrations)
- **Deliverables**:
  - Migration **aditif** (zero drop, zero break):
    - `kk_anggotas`: `+ nik_encrypted`, `nik_hash`, `nik_masked`, `nik_hash_version`, index `idx_kk_anggotas_nik_hash`, `idx_kk_anggotas_nik_masked`.
    - `kks`: `+ no_kk_hash_version`.
    - `persons` & `person_identifiers` & `building_ownerships` & `opd_dataset_records`: `+ *_hash_version`.
    - `users`: `+ nik_encrypted`, `nik_hash`, `nik_masked`, `nik_hash_version`.
    - `temporary_niks`: `+ nik_hash` + unique index `uq_temporary_niks_nik_hash`.
    - `kependudukan_verification_logs`: `+ responden_nik_hash`, `responden_nik_masked`.
    - `opd_callback_events`: `+ nik_encrypted`, `nik_hash`, `nik_masked`.
    - `opd_dataset_fields`: `+ is_sensitive_identifier` (metadata Super-Admin untuk deteksi field sensitif).
    - Tabel `pii_access_audit_logs` untuk mencatat akses dekripsi & ekspor unmasked.
  - Pembaruan `$hidden` & mutator pada seluruh model terkait.
  - Pencatatan *baseline benchmark* performa sebelum backfill.

### WP-3: Pembaruan Seluruh Consumer, Commands, Jobs, API & Map View (Fase 3B)
- **Deliverables**:
  - **Commands**: Update `SyncKKFromSurveyAnswer`, `RestoreSurveyorDataCommand`, `PopulationBackfillCommand`, `PopulationReconcileCommand`, `PopulationValidateCommand`, `DailyOpdSyncCommand`, `DetectAnomalyNikCommand`, `SyncTemporaryNikCommand`, `ReindexOpdSearchCommand`.
  - **Queue Jobs**: Refactor `HighSpeedChunkSyncJob`, `ChunkSyncOpdJob`, `SyncNikToOpdJob`, `RefreshOpdNikJob` agar menggunakan `personIds` / `nikHashes` / `callbackEventId` (0 NIK di `jobs`/`failed_jobs`).
  - **OPD Ingestion & Schema**: Update `DatasetSchemaService::resolveSourceRecordKey()` -> `'nik_hash:'.$nikHash`, proteksi JSONB di `DatasetIngestionService` & `OpdIntegrationService`, update `OpdFilterIndexerService`.
  - **API & Map View**: Update `InternalMapDataProviderController` (hapus `nik_list` plaintext), `Api\Maps\MapDataController`, `Api\SurveyController`, `Api\KKController`, `Api\AuthController`, `OAuthSSOPKUController`, `MapOpdDatasetViewerService`.
  - **Livewire & Export/Import**: Update `TableWargaList`, `TableMapWargaList`, `SummaryWargaList`, `DashboardDataModal`, `UniversalTableQueryService`, `DaftarSurveyExport`, `ExportDaftarSurveyJob`, `SurveyLogHelper`, `TelescopeServiceProvider`, dan Monolog redactor.

### WP-4: Resumable Backfill Encryption (Fase 4)
- **Deliverables**:
  - Implementasi `php artisan security:backfill-pii-encryption` dengan opsi `--dry-run`, `--table`, `--chunk`, `--resume`, `--rate-limit`, `--reencrypt-v0`.
  - Eksekusi bertahap di lingkungan staging terlebih dahulu, ukur waktu & beban DB, lalu eksekusi bertahap di produksi:
    1. `temporary_niks` (357 baris) & `users` (98+ baris).
    2. `persons` (173.188), `person_identifiers` (173.188), `building_ownerships` (30.473), `kks` (52.805) — re-encrypt `v0` -> `v1` & set hash version.
    3. `kk_anggotas` (173.188 baris).
    4. `form_answers.answers` & sanitasi `form_answers.logs` (72.331 survei) + `form_answer_workflow_histories` (2.511 baris).
    5. `opd_dataset_records` (41.815 baris) & `opd_dataset_record_histories` (32.636 baris).

### WP-5: Verification Gates & Testing Penuh (Fase 5)
- **Deliverables**:
  - Implementasi `php artisan security:verify-pii-encryption` (audit 0 plaintext di seluruh tabel & JSONB, audit integritas relasi, audit hash parity).
  - Menjalankan seluruh suite automated test (`SECURITY_TEST_PLAN.md`) dan membandingkan benchmark terhadap baseline (`PERFORMANCE_TEST_PLAN.md`).
  - **Go/No-Go Gate**: Fase 6 **dilarang keras** dijalankan sebelum seluruh verifikasi Fase 5 berstatus 100% PASS.

### WP-6: Plaintext Removal / Contract Migration (Fase 6)
- **Deliverables**:
  - Recreate `mv_dashboard_data_warga_pku_facts_warga` (hanya `nik_masked` & `nik_hash`) dan compatibility view `integrasi_data_opd` (`extracted_nik_masked` & `extracted_nik_hash`).
  - Kosongkan / drop kolom plaintext legacy: `kk_anggotas.nik`, `kks.no_kk` (drop `kks_no_kk_unique`), `users.nik`, `integrasi_opd_search_index.nik` (ubah `uq_opd_search_entry` ke `nik_hash`), `kependudukan_verification_logs.responden_nik`, `opd_callback_events.nik`.
  - Drop `integrasi_data_opd_legacy_archive`.
  - Aktivasi partial unique index `uq_kk_anggotas_form_answer_nik_hash`.
  - Hapus fallback plaintext pada service reader.

### WP-7: Backup Encryption, Export Storage Hardening & Recovery Drill
- **Deliverables**:
  - Pindahkan direktori export ke `storage/app/private/exports/` dengan signed controller download & TTL cleanup.
  - Terapkan enkripsi AES-256 wajib di `BackupService` & `config/backup.php`.
  - Uji coba *Full Recovery Drill* dari backup terenkripsi + key escrow menggunakan `RestoreSurveyorDataCommand`.

### WP-8: DPIA UU PDP & Monitoring Produksi
- **Deliverables**:
  - Finalisasi dokumen DPIA bersama DPO / Diskominfo / Bagian Hukum Pemko Pekanbaru.
  - Pantau dashboard log audit (`pii_access_audit_logs`), `failed_jobs`, dan query latency selama 14 hari pasca-rollout.

---

## 3. Strategi Rollback Aman (Per Fase)

| Fase | Mekanisme Rollback |
|---|---|
| **WP-1 & WP-2** | Cukup rollback kode/feature flag; tabel aditif baru bersifat nullable sehingga tidak mengganggu aplikasi eksisting. |
| **WP-3 & WP-4** | Karena pada Fase 3–5 kolom `*_encrypted` & `*_hash` berdampingan dengan jalur baca legacy (Expand phase), jika terjadi bug consumer, fitur dapat diarahkan sementara dengan tetap mempertahankan data terenkripsi yang sudah masuk. |
| **WP-6 (Contract)** | Tidak dilakukan sampai Fase 5 terverifikasi 100% selama masa stabilisasi; sebelum eksekusi WP-6, lakukan full encrypted snapshot backup terlebih dahulu. |
