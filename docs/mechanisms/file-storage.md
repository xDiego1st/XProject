# File Storage & Media Vault Mechanism

## 1. Tujuan & Ruang Lingkup
Dokumen ini membedah mekanisme penyimpanan berkas di **xProject**: unggahan & validasi, isolasi disk privat vs publik, `PathJail`, `MediaController` + `MediaPolicy` (signed URL & proteksi XSS non-raster), 3 provider cloud storage berbasis Flysystem (`DEC-10`), `RegisteredFileManifestRegistry` & karantina orphan, serta celah keamanan/OOM yang terverifikasi.

**Referensi Implementasi Utama:**
- `app/Platform/Storage/{CloudStorageManager,StorageFilesystemBridge,DefaultFileScanner,Support/PathJail}.php`
- `app/Platform/Storage/Providers/{LocalStorageProvider,S3CompatibleProvider,GoogleDriveProvider}.php`
- `app/Http/Controllers/{MediaController,SchedulerTaskDownloadController,CloudStorage/OAuthController}.php` *(legacy `ImageEditorController` dihapus permanen pada Stage 1)*
- `app/Http/Controllers/Internal/GenericImportDownloadController.php`
- `app/Policies/MediaPolicy.php`, `app/Services/System/StorageService.php` (1.811L), `app/Platform/Contracts/RegisteredFileManifestRegistry.php`
- `config/{filesystems,media-library,platform}.php`

---

## 2. Alur Upload, Storage & Akses Berkas Privat

```mermaid
flowchart LR
    UP["Upload Request (Web / Livewire / API)"]
    VAL["Validasi & Pemindaian - RasterImageUploadService / SignatureService / FormHelper + FileScannerContract"]
    DISK{"Target Disk"}
    PRIV["Private Disk (storage/app/private) atau Cloud (S3 / GDrive)"]
    PUB["Public Disk (storage/app/public -> public/storage) - Hanya aset publik tervalidasi"]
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

## 4. Temuan Audit, Status Remediasi Stage 1 & Item Lanjutan

| Severitas | Temuan | Bukti / Catatan Kode | Status |
| :---: | :--- | :--- | :---: |
| **Critical** | Disk berlabel `'visibility' => 'private'` sebelumnya berada di dalam `storage/app/public` (`uploads`, `signatures`, `file_excel`). | `config/filesystems.php` — ketiga disk public-path dihapus; koleksi media `User` dipindahkan ke disk `'private'`. | **Resolved (Stage 1)** |
| **Critical Bug** | `ScanStorageOrphansJob` crash 100% karena `$this->progressSet(...)` tidak ada pada `TracksProgress`. | `app/Platform/TaskQueue/TracksProgress.php`, `app/Jobs/Storage/ScanStorageOrphansJob.php` — method `progressSet()` ditambahkan & teruji. | **Resolved (Stage 1)** |
| **High** | Latent Arbitrary File Overwrite pada legacy ImageEditorController (unrouted, tanpa auth/validasi MIME). | File controller dihapus permanen pada Stage 1 (`commit 5ff075a`). | **Resolved (Stage 1)** |
| **High** | `FileScannerContract` (`DefaultFileScanner`) sebelumnya terikat di IoC tanpa pemanggil. | `app/Traits/DinamisForm/FormHelper.php`, `app/Platform/Storage/DefaultFileScanner.php` — kini dipanggil pada alur unggahan beserta validasi ekstensi berbasis MIME `finfo`. | **Resolved (Stage 1)** |
| **High Perf/OOM** | `StorageFilesystemBridge::readStream()` & `fileSize()` menyangga seluruh berkas ke RAM via `ob_start()`; `StorageService::scanUnusedTemplateAssets()` menggabungkan seluruh kode + tabel `users` ke satu string RAM. | `app/Platform/Storage/StorageFilesystemBridge.php`, `app/Services/System/StorageService.php` — diperbaiki di Stage 2: streaming chunk 64 KB ke `php://temp` & `O(1)` byte-count pada bridge, serta eliminasi kandidat berbasis file/chunk 500 baris pada `scanUnusedTemplateAssets()`. | **Resolved (Stage 2)** |
| **Medium** | `GoogleDriveProvider::delete()` & `exists()` sebelumnya tidak memanggil `assertFolderWithinRoot()`; `TableStorage{Large,Logs,Temp}` kekurangan gate otorisasi; dual-stack `CloudStorage` duplikat. | `app/Platform/Storage/Providers/GoogleDriveProvider.php`, `app/Livewire/System/TableStorage*.php` — root-folder jail & `Gate::authorize` aktif; duplikat legacy `CloudStorage` telah dihapus penuh pada Stage 2. | **Resolved (Stage 2)** |
| **Medium** | `PurgeQuarantineCommand` (`storage:purge-quarantine`) belum dijadwalkan di `routes/console.php`. | `routes/console.php` — kini dijadwalkan harian (`->daily()->withoutOverlapping()`). | **Resolved (Stage 2)** |
| **Medium** | `FormHelper::processUpload()` sebelumnya memakai `$file->getClientOriginalExtension()`. | `app/Traits/DinamisForm/FormHelper.php` — ekstensi kini diturunkan dari MIME tervalidasi `finfo`. | **Resolved (Stage 1)** |

---

## 5. Dokumen Terkait
- [Core Storage & Media Vault Module](../modules/core-storage-media/README.md)
- [Backup & Recovery Operations](../operations/backup-recovery.md)
- [Security Audit Findings](../security/audit-findings.md)
