# File Storage & Media Vault Mechanism

## 1. Tujuan & Ruang Lingkup
Dokumen ini membedah mekanisme penyimpanan berkas di **xProject**: unggahan & validasi, isolasi disk privat vs publik, `PathJail`, `MediaController` + `MediaPolicy` (signed URL & proteksi XSS non-raster), 3 provider cloud storage berbasis Flysystem (`DEC-10`), `RegisteredFileManifestRegistry` & karantina orphan, serta celah keamanan/OOM yang terverifikasi.

**Referensi Implementasi Utama:**
- `app/Platform/Storage/{CloudStorageManager,StorageFilesystemBridge,DefaultFileScanner,Support/PathJail}.php`
- `app/Platform/Storage/Providers/{LocalStorageProvider,S3CompatibleProvider,GoogleDriveProvider}.php`
- `app/Http/Controllers/{MediaController,SchedulerTaskDownloadController,ImageEditorController,CloudStorage/OAuthController}.php`
- `app/Http/Controllers/Internal/GenericImportDownloadController.php`
- `app/Policies/MediaPolicy.php`, `app/Services/System/StorageService.php` (1.811L), `app/Platform/Contracts/RegisteredFileManifestRegistry.php`
- `config/{filesystems,media-library,platform}.php`

---

## 2. Alur Upload, Storage & Akses Berkas Privat

```mermaid
flowchart LR
    UP["Upload Request (Web / Livewire / API)"]
    VAL["Validasi Spesifik Modul - RasterImageUploadService / SignatureService / FormHelper - (GAP: FileScannerContract belum dipanggil!)"]
    DISK{"Target Disk"}
    PRIV["Private Disk (storage/app/private) atau Cloud (S3 / GDrive)"]
    PUB["Public Disk (storage/app/public -> public/storage) - CRITICAL: uploads/signatures/file_excel juga di sini!"]
    ACC["MediaController / SchedulerTaskDownloadController / GenericImportDownloadController"]
    POL["MediaPolicy (Fail-Closed) + Signed URL (15m) + PathJail + finfo MIME"]
    RES["Stream Response: nosniff, private no-store, attachment utk non-raster"]

    UP --> VAL --> DISK
    DISK --> PRIV --> ACC --> POL --> RES
    DISK --> PUB
```

---

## 3. Rincian Mekanisme Internal

### 3.1 Kontrol Akses Berkas Privat (`MediaController`, `MediaPolicy`, Download Controllers)
- **`MediaController` (`routes/web.php:96-98,248`)**:
  - `show()` & `download()` memverifikasi otorisasi via `MediaPolicy` (fail-closed: mendelegasikan ke policy model pemilik `viewMedia`/`downloadMedia`/`view` atau mengecek kepemilikan langsung `user_id`/`created_by`; menolak akses bila pemilik tidak dikenali kecuali `SUPER-ADMIN`).
  - `signed()` memvalidasi `hasValidSignature()` dengan TTL default **15 menit** (`config('platform.storage.signed_url_ttl_minutes', 15)`).
  - Menjalankan `PathJail::assertSafeRelativePath()`, deteksi MIME biner via `finfo`, **memaksa `Content-Disposition: attachment` untuk seluruh MIME non-raster** (mencegah XSS inline SVG/HTML & eksekusi skrip PDF), serta menyetel `X-Content-Type-Options: nosniff` dan `Cache-Control: private, no-store, max-age=0`.
- **`SchedulerTaskDownloadController` & `GenericImportDownloadController`**: keduanya menegakkan *realpath jail* di bawah `storage_path('app')`, menolak eksplisit `storage/app/public`, `..`, dan null-byte, serta memverifikasi kepemilikan tugas/import atau hak admin.
- **Kompatibilitas PostgreSQL Media:** `App\Models\Media` dan trait `HasPolymorphicMedia` (`PolymorphicStringMorphMany`) menjamin kolom polimorfik `media.model_id VARCHAR(255)` kompatibel dengan strict typing PostgreSQL pada `User`, `FormAnswer`, dan `FormSubmission`.

### 3.2 Multi-Provider Cloud Storage (`DEC-10`)
- **`CloudStorageManager`** menyelesaikan record `cloud_storage_connections` (`credentials_encrypted` di-cast `encrypted:array`) menjadi `StorageProviderContract`:
  1. `LocalStorageProvider`: berbasis `PathJail`, default disk `config('platform.storage.private_disk', 'local')`.
  2. `S3CompatibleProvider`: AWS S3, MinIO, Cloudflare R2 via `league/flysystem-aws-s3-v3`, dukungan *path-style endpoint* dan *multipart upload*.
  3. `GoogleDriveProvider`: OAuth2 via `OAuthController` (`SUPER-ADMIN` + `StoragePolicy::manage` + `hash_equals` CSRF state), auto-refresh via `token_expires_at`, root-folder jail (`assertFolderWithinRoot`, 20 tingkat) pada `streamDownload()` & `listDirectory()`.
- **`StorageFilesystemBridge`**: menghubungkan ketiga provider ke `Storage::extend('platform-local|platform-s3|platform-gdrive')` (`PlatformCoreServiceProvider.php:154-156`).

### 3.3 Manifest Berkas Aktif & Karantina Orphan
- `PlatformCoreServiceProvider` (3 manifest inti: `user_profile_photos`, `web_settings_assets`, `backups`) dan seluruh 10 ekstensi mendaftarkan path berkas aktif ke `RegisteredFileManifestRegistry`.
- `StorageService::getRegisteredDatabaseFiles()` (`:340-355`) menggabungkan seluruh manifest untuk mengidentifikasi berkas yatim (*orphaned files*), memindahkannya ke karantina (`storage_quarantined_files`), sebelum dihapus permanen via `storage:purge-quarantine` (`PurgeQuarantineCommand`).

---

## 4. Temuan Kritis, Celah Keamanan & Performa Terverifikasi

| Severitas | Temuan | Bukti Kode |
| :---: | :--- | :--- |
| **Critical** | **Disk berlabel `'visibility' => 'private'` berada di dalam `storage/app/public`** (`uploads`, `signatures`, `file_excel`) yang di-symlink ke `public/storage` — setiap berkas di disk ini dapat diakses publik via HTTP tanpa autentikasi! | `config/filesystems.php:65-82,97` |
| **Critical Bug** | **`ScanStorageOrphansJob` crash 100%** karena memanggil `$this->progressSet(...)` yang tidak ada pada `TracksProgress`/`TrackedJob` (`BadMethodCallException`). | `app/Jobs/Storage/ScanStorageOrphansJob.php:50` |
| **High** | **Latent Arbitrary File Overwrite di `ImageEditorController`** (saat ini unrouted, namun tanpa auth, tanpa validasi MIME, dan menimpa file arbitrary pada disk `public`). | `app/Http/Controllers/ImageEditorController.php:11-58` |
| **High** | **`FileScannerContract` (`DefaultFileScanner`) terikat di IoC namun memiliki 0 pemanggil** — seluruh alur unggahan melewati pemindaian berkas terpusat. | `app/Providers/PlatformCoreServiceProvider.php:92` |
| **High Perf/OOM** | `StorageFilesystemBridge::readStream()` (`:134-147`) & `fileSize()` (`:215-223`) menyangga seluruh berkas ke RAM via `ob_start()`; `StorageService::scanUnusedTemplateAssets()` (`:1268-1301`) menggabungkan seluruh kode + tabel `users` ke satu string RAM. | `app/Platform/Storage/StorageFilesystemBridge.php`, `app/Services/System/StorageService.php` |
| **Medium** | `GoogleDriveProvider::delete()` (`:272-286`) & `exists()` (`:208-225`) tidak memanggil `assertFolderWithinRoot()`; dual-stack legacy `app/Services/CloudStorage/*` masih aktif di `Livewire/System/CloudStorage/*`. | `app/Platform/Storage/Providers/GoogleDriveProvider.php`, `app/Services/CloudStorage/*` |
| **Medium** | `PurgeQuarantineCommand` (`storage:purge-quarantine`) **tidak dijadwalkan** di `routes/console.php`; `ExportAuditLogsJob` & `ExportUserJob` tidak mendaftarkan temp file ke `JobProgress::registerTempStoragePath()` sehingga menumpuk di `private/exports/`. | `routes/console.php`, `app/Jobs/Tracked/Export*Job.php` |
| **Medium** | `FormHelper::processUpload()` (`:745`) memakai `$file->getClientOriginalExtension()` tanpa penegakan ekstensi/MIME terpusat; ketidakkonsistenan default disk (`platform.storage.private_disk = 'local'` vs `media-library.disk_name = 'private'`). | `app/Traits/DinamisForm/FormHelper.php:745`, `config/platform.php:43`, `config/media-library.php:35` |

---

## 5. Dokumen Terkait
- [Core Storage & Media Vault Module](../modules/core-storage-media/README.md)
- [Backup & Recovery Operations](../operations/backup-recovery.md)
- [Security Audit Findings](../security/audit-findings.md)
