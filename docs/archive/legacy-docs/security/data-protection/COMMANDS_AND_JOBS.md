# Desain Pembaruan Commands, Queue Jobs & Scheduler

Dokumen ini memetakan rencana perubahan spesifik untuk seluruh Artisan commands, queue jobs, dan tugas terjadwal agar tetap fungsional, idempoten, berkinerja tinggi, dan **bebas kebocoran plaintext PII**.

---

## 1. Blueprint Refaktor `SyncKKFromSurveyAnswer` (`survey:sync-kk`)

### Masalah Kondisi Existing
- Membaca `$answers['pendataan_kartu_keluarga']` sebagai plaintext mentah.
- Meng-query `DB::table('kks')->whereIn('no_kk', $noKks)` dan melakukan bulk insert ke `kks` hanya kolom `no_kk` (mengabaikan `no_kk_encrypted`, `no_kk_hash`, `no_kk_masked`).
- Mencocokkan `kk_anggotas` eksisting dengan `array_shift()` per grup `form_answer_id_kk_id` dan mengisi `kk_anggotas.nik` secara plaintext.
- Mencocokkan `TemporaryNik` via plaintext `nik`.

### Alur Baru yang Aman & Idempoten

```mermaid
flowchart TD
    S1[Chunk FormAnswer ORDER BY id] --> S2[SensitiveFieldResolver::extractHouseholdIdentifiers<br/>Baca no_kk & nik via decrypt/plaintext transisi]
    S2 --> S3[Normalisasi string & hitung<br/>no_kk_hash, nik_hash, masked, ciphertext]
    S3 --> S4[Lookup KKs via WHERE no_kk_hash IN]
    S4 --> S5[Bulk Insert/Upsert kks:<br/>no_kk_encrypted, no_kk_hash, no_kk_masked]
    S5 --> S6[Lookup kk_anggotas eksisting:<br/>by form_answer_id + kk_id + nik_hash]
    S6 --> S7[Bulk Insert/Update kk_anggotas:<br/>nik_encrypted, nik_hash, nik_masked, person_id]
    S7 --> S8[Sync temporary_niks via nik_hash<br/>& Reconcile OPD via matched_nik_hash]
```

**Detail Teknis Kunci:**
1. **Mutual Exclusion & Chunking**: Tetap pertahankan `Cache::lock('survey_sync_kk_mutex', 7200)` dan chunked transaction `DB::transaction()`.
2. **Pembacaan Dual-Format (Masa Transisi & Produksi)**: `SensitiveFieldResolver` otomatis mendekripsi `no_kk` / `nik` jika bernilai `enc:v1:...` atau membaca nilai plaintext bila row tersebut belum dibackfill.
3. **Pengisian Lengkap `kks`**: Setiap insert baru ke `kks` wajib menyertakan `no_kk_encrypted`, `no_kk_hash`, `no_kk_masked`, `no_kk_hash_version`, `is_kk_temporary` (serta `no_kk => $masked` setelah Phase 6 contract).
4. **Pencocokan `kk_anggotas` Stabil & Idempoten**: Pencocokan baris existing per `form_answer_id` menggunakan `nik_hash` (bukan sekadar urutan index array), sehingga menjalankan `survey:sync-kk` berkali-kali tidak menimbulkan duplikasi atau pertukaran `person_id`.
5. **Zero Plaintext Console & Log**: Output ringkasan `ScheduledTaskLog` hanya mencatat jumlah metrik (`KK Baru`, `Insert`, `Update`, `Delete`), tidak pernah mencetak nomor KK atau NIK.

---

## 2. Blueprint Refaktor `RestoreSurveyorDataCommand` (`sidak:restore-surveyor`)

### Tantangan Backup Lama vs Backup Baru
`RestoreSurveyorDataCommand` dapat menerima sumber staging database dari:
1. **Backup Lama (Legacy Plaintext)** seperti `backup_db_surveyor.dump` (`survey_answers`, `users`, `integrasi_data_opd` berisikan plaintext).
2. **Backup Modern Terenkripsi (Key Version Lama atau Aktif)** di mana `form_answers.answers` atau `persons` sudah terenkripsi (`enc:v1:nik_v1:...` atau `v0` Laravel Crypt).

### Aturan Transformasi Aman per Step Restore

| Step Restore | Tindakan Proteksi Wajib |
|---|---|
| **Step 1: `restoreUsersAndRoleAssignments()`** | Sebelum upsert `users`, deteksi kolom `nik`: jika plaintext/belum dienkripsi, otomatis panggil `SensitiveDataService` untuk mengisi `nik_encrypted`, `nik_hash`, `nik_masked` (dan hapus plaintext di Fase 6). |
| **Step 5: `restoreAnswers()`** | 1. Jalankan `SensitiveFieldResolver::protectSurveyAnswers($decodedAnswers)` pada setiap baris `survey_answers` agar **100% NIK & No. KK masuk ke `form_answers.answers` langsung dalam format terenkripsi + hash + masked**.<br>2. Jika sumber sudah terenkripsi `enc:v1:...` (idempotent check via `isEncryptedPayload()`), **jangan lakukan double-encryption**; jika menggunakan key version lama dan key lama tersedia, pertahankan atau re-encrypt ke key aktif.<br>3. Jalankan sanitizer pada `form_answers.logs` & `form_answer_workflow_histories` (`action_message` & `meta`) agar setiap 16-digit NIK dari backup lama langsung dimasking (`1471********0001`). |
| **Step 7: `restoreTemporaryNiks()`** | Hitung & isi `nik_hash` untuk setiap baris `temporary_niks`. |
| **Step 10: `runPopulationHubBackfill()`** | Panggil `population:backfill` yang membaca `form_answers` via `SensitiveFieldResolver` dan menulis `persons`, `person_identifiers`, `kks`, `kk_anggotas`, `building_ownerships` dalam format terenkripsi v1. |
| **Step 11: `restoreOpdIntegrationModern()`** | 1. Ganti `$sourceKey = 'nik:'.$nik` menjadi `$sourceKey = 'nik_hash:'.$nikHash`.<br>2. Jalankan `SensitiveFieldResolver::protectOpdPayload()` pada `$rawPayload` dan `$mappedPayload` sebelum insert ke `opd_dataset_records` & `opd_dataset_record_histories`.<br>3. Isi `nik_hash` & mask `nik` pada `integrasi_opd_search_index`. |
| **Step 13 (BARU): Post-Restore Verification Gate** | Sebelum mengembalikan `self::SUCCESS` dan membiarkan aplikasi/MV aktif, jalankan pemeriksaan otomatis yang memverifikasi **0 NIK/No. KK plaintext** tertinggal di `form_answers.answers`, `kk_anggotas`, `kks`, `opd_dataset_records`, dan `users`. Jika gagal, tandai batch restore `verification_failed` dan blokir akses publik. |

---

## 3. Menghilangkan Plaintext NIK dari Queue Jobs & `failed_jobs`

### Kondisi Berbahaya Saat Ini
4 job antrean OPD menyimpan plaintext NIK di properti publik konstruktor (yang otomatis diserialisasi JSON ke tabel `jobs`, Redis queue, dan `failed_jobs` bila gagal):
- `App\Jobs\Opd\HighSpeedChunkSyncJob` (`public array $nikList`)
- `App\Jobs\Opd\ChunkSyncOpdJob` (`public array $nikList`)
- `App\Jobs\Opd\SyncNikToOpdJob` (`public string $nik`)
- `App\Jobs\Opd\RefreshOpdNikJob` (`public string $nik`)

### Desain Queue Payload Baru (Zero-PII Payload)

```mermaid
sequenceDiagram
    participant Cmd as DailyOpdSyncCommand / Callback
    participant Queue as Queue (jobs / Redis)
    participant Worker as HighSpeedChunkSyncJob / RefreshOpdNikJob
    participant Repo as SensitiveIdentifierRepository + DB
    participant ExtAPI as API Eksternal OPD (HTTPS)

    Cmd->>Queue: Dispatch Job hanya membawa<br/>personIds: [101, 102, ...] atau nikHashes: ['a94f...']
    Note over Queue: Tabel jobs & failed_jobs<br/>ZERO Plaintext NIK!
    Queue->>Worker: Worker memproses job
    Worker->>Repo: Resolve & Explicit Decrypt (purpose: outbound_opd_sync)<br/>dari persons / kk_anggotas di memory worker
    Worker->>ExtAPI: Http::pool() / GET/POST HTTPS dengan NIK
    ExtAPI-->>Worker: Response JSON OPD
    Worker->>Repo: Persist ke opd_dataset_records via SensitiveFieldResolver
    Note over Worker: Exception/Log hanya mencatat nik_masked & nik_hash
```

**Penanganan Kasus Webhook (`OpdCallbackController` -> `RefreshOpdNikJob`)**:
- Ketika OPD mengirim webhook dengan NIK untuk warga yang mungkin belum ada di `persons`/`kk_anggotas`:
  - Simpan `nik_hash` & `nik_masked` di `opd_callback_events`.
  - Jika belum ada di `persons`, enkripsi sementara NIK pada kolom `opd_callback_events.nik_encrypted` (dengan masa retensi/TTL pembersihan otomatis setelah diproses) dan hanya kirim `callbackEventId` ke `RefreshOpdNikJob`!
  - Dengan demikian **100% job queue tidak pernah membawa NIK plaintext** di payload maupun `failed_jobs`.

---

## 4. Audit Commands & Jobs Lainnya

| Command / Job | Perubahan yang Diperlukan |
|---|---|
| `PopulationBackfillCommand` & `PopulationReconcileCommand` | Membaca `form_answers.answers` via `SensitiveFieldResolver`, memperbaiki bug `PopulationSyncService::dispatchRealtimeOpdEnrichment()` (`primary_nik` bukan `primary_nik_encrypted`, dan kirim `personId` bukan plaintext `$nik`). |
| `PopulationValidateCommand` | Ubah Gate 3 dari `COUNT(DISTINCT TRIM(nik))` pada `kk_anggotas` menjadi `COUNT(DISTINCT nik_hash)` agar valid pasca penghapusan kolom `nik` plaintext. |
| `DailyOpdSyncCommand` | Ubah jalur `only_exist` dari `mapped_payload->>'nik'` ke `opd_dataset_records.extracted_nik_hash` / `opd_person_matches.person_id`; ubah cursor `KkAnggota` untuk streaming `person_id` & `nik_hash` saja ke `HighSpeedChunkSyncJob`. |
| `DetectAnomalyNikCommand` | Gunakan `nik_hash` untuk deteksi duplikat lintas survei; cetak `nik_masked` di tabel console; bungkus log `--fix` dengan `SurveyLogHelper` yang sudah dimasking; tulis NIK baru (`TemporaryNik`) melalui `SensitiveFieldResolver`. |
| `SyncTemporaryNikCommand` & `CleanupExpiredTemporaryNik` | Cocokkan berdasarkan `nik_hash` terhadap `kk_anggotas.nik_hash` dan `form_answers`. |
| `ReindexOpdSearchCommand` & `OpdFilterIndexerService` | Hentikan lookup `whereIn('nik', $niks)` pada `kk_anggotas`; gunakan `person_id` atau `nik_hash`; hapus kebutuhan kolom `nik` plaintext pada `integrasi_opd_search_index`. |
| `RetryFailedOpdSyncCommand` | Baca `nik_hash` dari `opd_dataset_records` atau `opd_nik_sync_states` dan dispatch `HighSpeedChunkSyncJob` berbasis `nikHashes`. |
| `OpdLegacyMigrateCommand` | Jalankan `SensitiveFieldResolver` agar migrasi tabel arsip legacy tidak pernah menulis plaintext ke `opd_dataset_records`. |
| `GenerateSurveyAnswers`, `GenerateExampleFormAnswers`, `FixAnomaliDataSurvey` | Pastikan generator data dummy & fixer selalu memanggil `SensitiveFieldResolver::protectSurveyAnswers()` sebelum menyimpan `FormAnswer`. |
