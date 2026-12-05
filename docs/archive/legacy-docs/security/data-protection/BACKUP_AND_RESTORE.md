# Pengamanan Siklus Hidup Import, Export, Backup & Recovery

Perlindungan data tidak berhenti pada enkripsi kolom database; data sensitif harus tetap terlindungi selama proses upload Excel, temporary storage, ekspor laporan, dump backup, WAL archive, hingga replikasi.

---

## 1. Siklus Hidup Import Excel (OPD & Warga)

### Audit Risiko Saat Ini
- `TableImportOpdExcel`, `OpdDynamicImportService`, `ExcelDatasetImporter`, `ProcessOpdExcelImportJob`, dan `ImportOpdDynamicExcelJob` memproses file Excel/CSV yang mengandung puluhan ribu NIK plaintext (UMKM, Disnaker, Disperindag, PUPR, dll.).
- `opd_ingestion_batches.source_file_path` menyimpan path file di disk.
- `OpdDynamicImportService::buildPreviewMulti()` menulis NIK plaintext ke `$validationErrors` (`"Format NIK tidak valid ({$nikVal})"` / `"NIK {$nikVal} terduplikasi"`).
- `DatasetIngestionService` mencatat `$errorSummary` ke `opd_ingestion_batches.error_summary` JSONB dan `opd_dataset_records.validation_errors`.

### Kontrol Keamanan Import Excel
1. **Isolasi & Permission Temporary Storage**:
   - Simpan file upload impor OPD di direktori **non-publik** (`storage/app/private/opd-imports`) dengan permission file `0600` dan direktori `0700`.
   - Tidak boleh ada symlink dari `public/storage` menuju folder import.
2. **Automatic Cleanup Berbasis `finally` + Scheduler**:
   - Worker import (`ProcessOpdExcelImportJob` & `ImportOpdDynamicExcelJob`) wajib menghapus file sumber dari disk lokal segera setelah `ingestRows()` selesai maupun saat gagal di blok `finally` (atau setelah masa retensi audit maks 24 jam jika memang diperlukan retry, dalam bentuk terenkripsi).
   - Jalankan pembersihan terjadwal `LivewireTemporaryFileCleanup` untuk membersihkan sisa upload gagal di `storage/app/livewire-tmp` (> 2 jam).
3. **Masking pada Error Report & Rejected Rows**:
   - Semua pesan validasi di `OpdDynamicImportService`, `DatasetSchemaService`, `DatasetIngestionService::error_summary`, dan file rejected rows Excel **wajib menyamarkan NIK/No. KK** (`1471********0001`), dan tidak pernah menyimpan plaintext baris mentah di tabel `opd_ingestion_batches`.

---

## 2. Siklus Hidup Export Data (Excel & CSV)

### Audit Risiko Saat Ini
- `DaftarSurveyExport` & `ExportDaftarSurveyJob` mengekspor kolom `NIK Pemilik Bangunan` dan `No. KK Terdaftar` dalam bentuk **plaintext**.
- File ekspor (`ExportDaftarSurveyJob`, `ExportUniversalAnalyticsTableJob`) ditulis ke **`storage/app/public/exports/`** — artinya siapa pun yang mengetahui URL file berpotensi mengunduhnya via web server publik!
- `KependudukanLogPage` mengekspor `responden_nik` ke CSV, `OpdDataRecapExport` mengekspor NIK penuh, dan `DataExportCollection` / `RekapBulananExport` / `RekapHarianExport` menulis NIK ke Excel.

### Kontrol Keamanan Export
1. **Default Masked Export**:
   - Seluruh ekspor Excel/CSV (`DaftarSurveyExport`, `ExportDaftarSurveyJob`, `ExportUniversalAnalyticsTableJob`, `OpdDataRecapExport`, `KependudukanLogPage`, `DataExportCollection`) **wajib mencetak versi tersamarkan (`1471********0001`) secara default**.
2. **Izin Khusus untuk Ekspor Unmasked**:
   - Ekspor NIK/No. KK utuh hanya diizinkan apabila aktor memiliki permission eksplisit `pii.export.unmasked` **dan** memilih opsi ekspor terotorisasi.
   - Setiap ekspor unmasked **wajib** tercatat di `SensitiveDataAuditLogger` (user, role, modul, filter, jumlah baris, timestamp, IP) tanpa mencatat nilai NIK ke audit log.
3. **Penyimpanan Ekspor Privat & Signed Download**:
   - Pindahkan direktori target ekspor dari `storage/app/public/exports/` ke **`storage/app/private/exports/`**.
   - Layani unduhan melalui signed route controller berautentikasi yang memverifikasi `actorUserId === auth()->id()`.
   - Jadwalkan penghapusan file ekspor otomatis setelah **1 jam – 24 jam** (`retention_ttl`).

---

## 3. Pengamanan Backup, WAL Archive & Replikasi

### Temuan Kritis Audit Saat Ini
1. Terdapat file **`backup_db_surveyor.dump`** tidak terenkripsi di root repositori (`base_path('backup_db_surveyor.dump')`) yang memuat data warga plaintext.
2. `BackupService::executeDatabaseBackup()` (`app/Services/System/BackupService.php:53`) mengeksekusi `pg_dump ... | gzip > {$absolutePath}` **tanpa enkripsi arsip**.
3. `config/backup.php` (`spatie/laravel-backup`) menyertakan `storage_path('app/public')` (yang saat ini juga menampung file export!) dan menyandarkan enkripsi ZIP pada variabel opsional `BACKUP_ARCHIVE_PASSWORD`.

### Arsitektur Backup & Recovery Aman

```mermaid
flowchart LR
    DB[(PostgreSQL db_sidak<br/>Sudah Terenkripsi Field-Level)] -->|pg_dump| Dump[Gzip Stream]
    Dump -->|Encrypt AES-256-GCM/CBC<br/>via BACKUP_ENCRYPTION_KEY terpisah| EncArchive[Encrypted Backup Archive<br/>.sql.gz.enc / .zip AES-256]
    EncArchive --> Cloud[Offsite Cloud Storage<br/>Private Bucket / IAM Terbatas]
    KeyEscrow[(Backup Key Escrow<br/>Terpisah dari Server DB & App Keys)] -.->|Hanya saat Restore Drill / DR| EncArchive
```

#### Rencana Tindakan Wajib Backup & Infrastruktur
1. **Remediasi Segera File Dump Root**:
   - Pindahkan/hapus `backup_db_surveyor.dump` dari root workspace proyek setelah dipastikan tidak dibutuhkan lagi atau simpan ke brankas backup offline terenkripsi; tambahkan pola `*.dump`, `*.sql`, `*.sql.gz`, `*.enc` ke `.gitignore`.
2. **Enkripsi Backup Layer-2 (At-Rest Archive Encryption)**:
   - Meskipun isi kolom DB sudah terenkripsi di aplikasi, `BackupService::executeDatabaseBackup()` dan `config/backup.php` tetap wajib mengenkripsi arsip dump menggunakan `BACKUP_ARCHIVE_PASSWORD` / `openssl enc -aes-256-cbc -pbkdf2 -iter 600000` (atau `age`) dengan **Backup Key yang terpisah dari Key-Ring Aplikasi maupun Database**.
   - Keluarkan folder `exports/` dari daftar `files.include` di `config/backup.php`.
3. **Proteksi WAL Archive & Streaming Replicas**:
   - Aktifkan enkripsi disk (*LUKS / dm-crypt* atau volume terenkripsi cloud) untuk volume PostgreSQL data directory, WAL archive (`archive_command`), dan server read-replica.
   - Wajibkan koneksi replikasi PostgreSQL menggunakan `sslmode=verify-full` dengan sertifikat client/server.
4. **Kebijakan Backup Lama (Legacy Plaintext Backups)**:
   - Inventarisir seluruh arsip dump lama yang masih memuat NIK plaintext -> enkripsi di tempat (*wrap with AES-256*) atau hancurkan secara aman (*secure shred*) setelah masa retensi regulasi berakhir.
   - **DILARANG** memulihkan backup produksi ke lingkungan *local development* atau *staging* secara mentah tanpa pipeline sanitasi/pseudonimisasi (`Sidaks Anonymizer Seeder`) atau tanpa enkripsi penuh.
5. **Pengujian Recovery Berkala**:
   - Jadwalkan *Restore & Key-Escrow Drill* minimal 1× setiap kuartal menggunakan `RestoreSurveyorDataCommand` pada database terisolasi untuk membuktikan arsip backup + key escrow + kunci aplikasi versi lama dapat memulihkan 100% data tanpa kebocoran plaintext.
