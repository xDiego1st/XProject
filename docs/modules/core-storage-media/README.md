# Core Module — Storage Center, Cloud Storage & Media Vault

## 1. Tujuan Bisnis & Ruang Lingkup
Modul **Core Storage & Media Vault** mengelola penyimpanan berkas privat/publik melalui `spatie/laravel-medialibrary`, integrasi multi-cloud Flysystem (`Local`, `S3/MinIO/R2`, `Google Drive` — `DEC-10`), kontrol akses berkas privat berbasis `MediaPolicy` + signed URL, serta tata kelola kebersihan penyimpanan (*Storage Center*: pemindaian *orphan files*, *Safe Quarantine Vault*, dan aturan retensi).

---

## 2. Komponen & Traceability Kode

| Lapisan | File Implementasi Aktual |
| :--- | :--- |
| **Platform Storage Core** | `app/Platform/Storage/{CloudStorageManager,StorageFilesystemBridge,DefaultFileScanner,Support/PathJail}.php`, `app/Platform/Storage/Providers/{LocalStorageProvider,S3CompatibleProvider,GoogleDriveProvider}.php` |
| **Contracts** | `StorageProviderContract`, `FileScannerContract`, `RegisteredFileManifestRegistry` |
| **Controllers & Policies** | `app/Http/Controllers/{MediaController,CloudStorage/OAuthController}.php` *(Dead/Latent Vuln: `ImageEditorController.php`)*, `app/Policies/{MediaPolicy,StoragePolicy}.php` |
| **Storage Center & Cloud UI** | `app/Livewire/System/StorageCenter.php` (1.315L), `app/Livewire/System/Storage/TableStorage{Large,Logs,Temp}.php`, `app/Livewire/System/CloudStorage/{Browser/CloudFileBrowser,Dashboard/HealthDashboard,Providers/ProviderIndex,Providers/ProviderForm,Providers/ProviderSettings,Queue/UploadQueueIndex}.php` |
| **Legacy / Parallel Layer** | `app/Services/System/StorageService.php` (1.811L), **`app/Services/CloudStorage/*` (6 file duplikat stack lama)**, `app/Jobs/CloudStorage/UploadBackupToCloudJob.php` |
| **Models & Tables (6 aktif + 4 orphan)** | Aktif: `CloudStorageConnection`, `CloudStorageUpload`, `StorageScanHistory` (PK UUID), `StorageQuarantinedFile`, `StorageRetentionRule`, `Media` (`media.model_id VARCHAR(255)`). **Orphan (tabel dihapus `2026_12_04_000001`):** `StorageBrokenLink`, `StorageOrphanedFile`, `StorageUnusedAsset`, `StorageWhitelist`. |
| **Jobs & Commands** | `app/Jobs/Storage/ScanStorageOrphansJob.php` (broken), `app/Jobs/Tracked/{BulkStorageActionJob,UploadBackupToCloudJob}.php`, `app/Console/Commands/{PurgeQuarantineCommand,ClearStorage}.php` |

---

## 3. Temuan Keamanan, Stabilitas & Arsitektur Terverifikasi

1. **[CRITICAL] Disk "Private" di Bawah `storage/app/public` (`config/filesystems.php:65-82,97`):** Disk `uploads`, `signatures`, dan `file_excel` mengonfigurasi `'visibility' => 'private'` tetapi root path-nya berada di dalam `storage/app/public/*` yang di-symlink publik ke `public/storage`.
2. **[CRITICAL BUG] `ScanStorageOrphansJob.php:50`:** Memanggil `$this->progressSet(...)` yang tidak eksis -> fitur pemindaian orphan asinkron selalu gagal (`BadMethodCallException`).
3. **[HIGH] Dual-Stack Cloud Storage & Celah Google Drive:** 6 komponen `Livewire/System/CloudStorage/*` dan `UploadQueueIndex::retryUpload()` masih terikat ke stack lama `app/Services/CloudStorage/*`. Pada stack baru, `GoogleDriveProvider::delete()` (`:272-286`) dan `exists()` (`:208-225`) belum memanggil `assertFolderWithinRoot()`.
4. **[HIGH] `FileScannerContract` Tidak Pernah Dipanggil & `ImageEditorController` Berbahaya:** `DefaultFileScanner` terikat di IoC namun 0 pemanggil di seluruh aplikasi; `ImageEditorController.php` (unrouted) tidak memiliki auth/MIME/path-traversal guard.
5. **[HIGH PERF/OOM]:** `StorageFilesystemBridge::readStream()` & `fileSize()` memuat seluruh berkas ke RAM; `StorageService::scanUnusedTemplateAssets()` menyatukan seluruh file sumber + seluruh baris tabel `users` ke satu string RAM; `StorageService::runBiDirectionalScan()` membuang array penuh ke kolom JSON `scan_summary`.
6. **[MEDIUM]:** `TableStorage{Large,Logs,Temp}` kekurangan `Gate::authorize()` pada `mount()`/`render()`; `PurgeQuarantineCommand` belum dijadwalkan di `routes/console.php`; relasi `StorageScanHistory::brokenLinks()` & `orphanedFiles()` masih menunjuk tabel yang sudah dihapus.

---

## 4. Dokumen Terkait
- [File Storage & Media Vault Mechanism](../../mechanisms/file-storage.md)
- [Database Table Catalog](../../database/table-catalog.md)
- [Security Audit Findings](../../security/audit-findings.md)
