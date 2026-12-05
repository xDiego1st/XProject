# Backup & Disaster Recovery Operations

## 1. Kebijakan & Arsitektur Backup (`DEC-11`)
**xProject** menggunakan `spatie/laravel-backup` (`v10.3.3`) yang dibungkus oleh `App\Platform\System\Backup\BackupService`, dikelola dari `/system/backup-center`, dengan aturan tegas:
- **Web UI (`BackupCenter`):** hanya boleh membuat backup, mengunggah ke cloud storage (`UploadBackupToCloudJob`), memverifikasi checksum `SHA-256`, mengunduh, dan menghapus backup (via `BulkBackupDeleteJob`).
- **Restore Strictly CLI-Only (`config/platform.php:55`, `DEC-11`):** `BackupService::restore()` melempar exception jika dipanggil di luar console. Pemulihan hanya diizinkan lewat CLI **`php artisan platform:backup-restore`**.

---

## 2. Prosedur Pemulihan Bencana (`platform:backup-restore`)

```bash
# 1. Simulasi validasi checksum & isi arsip tanpa mengubah DB
php artisan platform:backup-restore <backup_id> --dry-run

# 2. Eksekusi pemulihan (otomatis membuat pre-restore safety snapshot + verifikasi SHA-256)
php artisan platform:backup-restore <backup_id>
```

**Kontrol Keamanan Internal `BackupRestoreCommand`:**
1. Memverifikasi checksum `SHA-256` arsip terhadap kolom `backups.sha256_checksum`.
2. Mengekstrak arsip ZIP terenkripsi AES-256 menggunakan `BACKUP_ARCHIVE_PASSWORD`.
3. Membuat *pre-restore safety snapshot* sebelum menulis ke target database.
4. Mengeksekusi binary native (`psql` / `mysql` / `sqlite3`) menggunakan `Process::env(['PGPASSWORD' / 'MYSQL_PWD'])->run([...])` (argumen array, **0 interpolasi shell**).
5. Mencatat hasil pemulihan secara sinkron ke `system_audit_logs` (`STREAM_SYSTEM`).

---

## 3. Risiko Konfigurasi & Operasional yang Wajib Diperhatikan

| Risiko | Lokasi Bukti | Mitigasi Wajib |
| :--- | :--- | :--- |
| **Backup Tidak Terenkripsi Secara Default** | `config/backup.php:85-86`, `.env.example` | Variabel `BACKUP_ARCHIVE_PASSWORD` tidak ada di `.env.example` dan default `null` (enkripsi ZIP mati diam-diam). Wajib isi password kuat di `.env` produksi dan simpan salinannya di password manager / KMS terpisah! |
| **Recursive Backup-of-Backups saat `BACKUP_DISK=private`** | `config/backup.php:16,34,40-44` | `files.include` mencakup `storage_path('app/private')` sementara `files.exclude` hanya mengecualikan `storage_path('app/{name}')`. Jika `BACKUP_DISK=private`, setiap backup berikutnya menyertakan seluruh arsip backup lama! Gunakan disk terpisah (mis. `backups` atau S3) atau tambahkan `storage_path('app/private/{name}')` ke `files.exclude`. |
| **`BackupDatabaseJob` Salah Nama Antrean** | `app/Jobs/System/BackupDatabaseJob.php:26` | Memakai queue `'backup'` (tunggal) alih-alih `'backups'` (jamak) — pastikan worker mendengarkan `'backup'` hingga diperbaiki. |
| **Email Notifikasi Default Placeholder** | `config/backup.php:112` | Jatuh ke `'admin@example.com'` bila `BACKUP_NOTIFICATION_EMAIL` kosong. |
| **Pemisahan Keyring Enkripsi Field** | `config/security.php` | Jangan pernah menyimpan file `FIELD_ENCRYPTION_KEYRING_PATH` di dalam direktori yang ikut di-backup bersama dump DB (melanggar isolasi kunci `THREAT_MODEL` T1). |

---

## 4. Dokumen Terkait
- [Core System Operations Module](../modules/core-system-operations/README.md)
- [Security Overview & Key Management](../security/security-overview.md)
- [Scheduling Operations](scheduling.md)
