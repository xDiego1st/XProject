# 09. Synchronization Design — Pipeline `form_answers` → Population Data Hub

---

## 1. Prinsip & Arsitektur Sinkronisasi

Menggantikan sinkronisasi tersebar di `SurveyHelper` (synchronous + mutasi JSON lama) dan `SyncKKFromSurveyAnswer` (non-idempotent + `TRUNCATE --fresh`), arsitektur baru menggunakan **Centralized Domain Service + Idempotent Ledger**:

- **Service Terpusat:** `App\Services\Population\PopulationSyncService` — satu-satunya pintu masuk sinkronisasi dari `FormAnswer` (`form_id = 1`, slug `data-warga-pku`) ke seluruh tabel domain.
- **Tidak Berlebihan (No Over-Engineered Event Mesh):** Tidak memecah sinkronisasi menjadi belasan Event/Listener yang sulit di-debug. Sebaliknya, satu service terpusat mengorkestrasi sub-synchronizer dalam transaksi database yang terukur:
  1. `BuildingSyncHandler` → `buildings` (termasuk atribut lapangan `survey_pbb_*` & `survey_pdam_*`) + `form_answer_locations.building_id` + `building_ownerships`
  2. `PersonIdentitySyncHandler` → `persons` + `person_identifiers` + `person_contacts` + `temporary_niks`
  3. `HouseholdSyncHandler` → `kks` + `kk_anggotas` (menggunakan `form_answer_id` & `person_id`) + `person_domicile_histories`
  4. `PersonProfileSyncHandler` → `person_educations` + `person_employments` + `person_credentials`
  5. `OpdPersonRematchHandler` → mencocokkan ulang `opd_person_matches` (`unmatched` → `matched`) bagi NIK baru/dikoreksi & memicu re-index facet `integrasi_opd_search_index`

---

## 1.5 Pipeline Ingestion Dynamic Multi-OPD (API Engine & Excel Import Engine)

Selain pipeline `form_answers` → Population Data Hub di atas, ingestion data dari seluruh OPD (baik via API maupun Excel) mengalir melalui **Unified Dataset Ingestion Pipeline** (`App\Services\Opd\DatasetIngestionService`):

1. **Channel Ingestion:**
   - **API Engine** (`ApiDatasetFetcher`): membaca konfigurasi `opd_dataset_connections` (`fetch_mode`: `by_nik` / `paginated_list` / `full_pull` / `incremental_pull`, Circuit Breaker, rate limit, retry backoff) dan mengekstrak array record dari `response_data_path`.
   - **Excel Engine** (`ExcelDatasetImporter`): streaming/chunked via `TrackedJob` (Scheduler Task V.1.0), mendukung pemilihan multi-sheet, deteksi header, pemetaan kolom ke `opd_dataset_fields`, dan deteksi duplikasi file via `source_file_hash`.
2. **Schema Validation & Canonical Mapping:** Memvalidasi setiap baris terhadap `opd_dataset_schemas` aktif, menghasilkan `mapped_payload`, mengekstrak `extracted_nik` (hanya jika `has_nik_attribute = true`), dan menghitung `payload_hash`.
3. **Versioned Upsert:** Menyimpan `raw_payload` + `mapped_payload` ke `opd_dataset_records`; jika `payload_hash` berubah (atau baru), mencatat versi ke `opd_dataset_record_histories` dengan `diff_summary` sesuai `history_policy`.
4. **NIK Matching & Facet Indexing:** Menjalankan `NikMatchingService` ke `opd_person_matches` (skip jika `has_nik_attribute = false`), menandai kasus ambigu ke `person_data_conflicts`, serta mengindeks atribut `is_searchable_facet = true` ke `integrasi_opd_search_index`.
5. **Reprocessing:** Jika `schema v(n+1)` diaktifkan, admin dapat menjalankan batch reprocess dari `opd_dataset_records.raw_payload` tanpa memanggil ulang API OPD atau upload ulang Excel.

---

## 2. Alur Eksekusi & Mekanisme Transaksi

```mermaid
flowchart TD
    A["FormAnswer Created / Updated (API / Livewire)"] --> B["Hitung SHA-256 payload_hash (answers)"]
    B --> C{"survey_sync_logs:\npayload_hash sama & status=completed?"}
    C -- "Ya (Idempotent Skip)" --> Z["Skip — Return Success"]
    C -- "Tidak" --> D["Upsert survey_sync_logs (status=processing, attempts++)"]
    D --> E["DB::transaction()"]
    E --> F["1. Sync Building & Ownership"]
    F --> G["2. Upsert Persons & Identifiers (NIK Resolution)"]
    G --> H["3. Sync KKs, KK Anggotas & Domicile History"]
    H --> I["4. Sync Education, Employment, Credentials, Contacts"]
    I --> J["5. Sync Survey PBB & PDAM Objects"]
    J --> K["6. Commit Transaction & Update survey_sync_logs = completed"]
    K --> L["Dispatch Async Job: ReconcileOpdForFormAnswerJob (Queue)"]
    E -- "Exception" --> M["Rollback Transaction"]
    M --> N["Update survey_sync_logs (status=failed, error_message)"]
    N --> O["Dispatch Retryable SyncFormAnswerPopulationJob (Exponential Backoff)"]
```

### Kapan Synchronous vs Asynchronous?
- **Saat Create/Update Single FormAnswer (API Mobile / Web Livewire):** Jalankan `PopulationSyncService::sync($formAnswer)` secara **synchronous di dalam DB transaction** (estimasi waktu < 50ms per 1 bangunan dengan 3–5 anggota) agar tampilan detail survei & pencarian NIK langsung konsisten segera setelah tombol Simpan ditekan. Jika terjadi kegagalan parsial/deadlock, catat di `survey_sync_logs` (`status = 'failed'`) dan antrekan `SyncFormAnswerPopulationJob` untuk retry otomatis.
- **Re-index OPD & Materialized Views:** Tetap **asynchronous via Queue** agar tidak memperlambat respons HTTP.
- **Backfill / Re-sync Massal / Bulk Action:** WAJIB berjalan **asynchronous via `TrackedJob` (Scheduler Task V.1.0)** dengan chunk 200–500 record dan pencatatan ke `scheduled_task_logs`, tanpa pernah menggunakan `TRUNCATE ... CASCADE`!

---

## 3. Penanganan Kasus-Kasus Kritis

### 3.1 Idempotensi
- Kunci idempotensi menggunakan `survey_sync_logs.payload_hash = hash('sha256', canonicalJson($answer->answers))` + `sync_version`.
- Jika `PopulationSyncService::sync($answer)` dipanggil 10 kali pada payload yang sama, panggilan ke-2 s/d ke-10 langsung di-skip (kecuali parameter `force: true` untuk rekonsiliasi).
- Seluruh upsert anak menggunakan kunci bisnis deterministik (`primary_nik` untuk `persons`, `no_kk` untuk `kks`, `(person_id, kk_id)` untuk `kk_anggotas`, `(person_id, contact_type, contact_value)` untuk `person_contacts`), **BUKAN** `array_shift` posisional seperti di `SyncKKFromSurveyAnswer` lama!

### 3.2 Perpindahan Penduduk & Pencatatan Histori Domisili (Keputusan Terkonfirmasi)
Menyempurnakan `SurveyHelper::moveNikToNewSurvey()`:
1. Jika NIK (dicocokkan via `primary_nik_hash`) ditemukan memiliki `person_domicile_histories` aktif (`is_current = true`) pada `building_id` / `form_answer_id` lain:
   - **Tetap pertahankan** pembaruan JSON `form_answers.answers` survei lama (menghapus NIK pindah & memperbarui `jumlah_keluarga`/`jumlah_penghuni`/`status_hunian`) agar seluruh query JSONB & Materialized View lama tetap konsisten 100%.
   - **Catat histori relasional lengkap:** Tutup record `person_domicile_histories` lama (`is_current = false`, `effective_to = now()`) dan buka record baru (`event_type = 'moved_in'`, `is_current = true`, `effective_from = now()`, `building_id = newBuildingId`, `form_answer_id = newAnswerId`).
   - Jika KK berubah, tutup baris `kk_anggotas` lama (`is_current = false`, `membership_status = 'moved_out'`, `effective_to = now()`) dan buka/aktifkan baris `kk_anggotas` baru.
   - Rekalkulasi `buildings.family_count`, `buildings.occupant_count`, dan `buildings.occupancy_status` pada bangunan lama dan bangunan baru secara relasional.

### 3.3 Penghapusan Anggota atau Penghapusan Survei (`deleted_at`)
- **Anggota dihapus saat Edit Survei:** Baris `kk_anggotas` terkait ditandai `is_current = false`, `membership_status = 'moved_out'` (atau `corrected`), `effective_to = now()`, serta menutup `person_domicile_histories` aktif untuk survei tersebut. Entitas master `persons` **TIDAK dihapus** (seorang manusia tidak lenyap hanya karena dikeluarkan dari 1 survei).
- **FormAnswer di-soft-delete:** Tutup keanggotaan `kk_anggotas` dan `person_domicile_histories` yang berasal dari `form_answer_id` tersebut; jangan hapus `persons` jika masih tertaut ke OPD atau survei lain.

### 3.4 Koreksi NIK & Upgrade NIK Sementara (`00...` → NIK 16 Digit Resmi)
- Ketika petugas memperbaiki NIK pada survei dari NIK sementara `00...` menjadi NIK 16 digit resmi:
  1. Cek apakah NIK resmi sudah ada di `persons`.
  2. Jika **belum ada**: update `persons.primary_nik`, set `is_nik_temporary = false`, tandai baris lama di `person_identifiers` sebagai `status = 'superseded'`, `effective_to = now()`, dan insert baris `person_identifiers` baru (`identifier_type = 'nik'`, `status = 'active'`).
  3. Jika **sudah ada** di `persons` lain (misal sudah pernah masuk dari Bapenda/Dinkes): lakukan **Person Merge** (`source_person.identity_status = 'merged'`, `merged_into_person_id = target_person.id`) dan pindahkan seluruh relasi anak ke `target_person.id` dalam satu transaksi!

### 3.5 Isolasi Kegagalan Antar-Domain & Rekonsiliasi
- Data sparse/kosong (misal PBB/PDAM kosong, `pengalaman_kerja = []`, `no_hp = ""`) di-skip bersih tanpa error.
- Tanggal lahir tak valid (7 kasus eksisting) tidak menggagalkan penyimpanan `persons`; `birth_date` diisi `NULL` dan nilai mentah disimpan di `birth_date_raw` serta dicatat ke laporan anomali.
- **Command Rekonsiliasi:** `php artisan population:reconcile {--chunk=500} {--only-failed} {--dry-run}` membandingkan:
  - Jumlah `form_answers` aktif vs `survey_sync_logs (status = 'completed')`.
  - Seluruh NIK aktif di JSON `form_answers` vs `persons` & `kk_anggotas (is_current = true)`.
  - Seluruh `integrasi_data_opd` tanpa `person_id`.
- **Failed Recovery:** `php artisan population:retry-failed-syncs --limit=500` memproses ulang seluruh `survey_sync_logs` berstatus `failed` dengan exponential backoff.
