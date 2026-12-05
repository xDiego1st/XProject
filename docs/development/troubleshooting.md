# Development & Operations Troubleshooting Guide

Dokumen ini merangkum penyebab dan solusi cepat untuk masalah paling sering muncul pada codebase **xProject** saat ini (seluruhnya berbasis bukti audit aktual).

---

## 1. Alpine.js / Livewire / Logout Tidak Merespons di `APP_ENV=production`
- **Penyebab Terverifikasi (`SEC-C12`):** Di lingkungan produksi, `SecurityHeaders.php:31-32` memaksa CSP ketat aktif tanpa `'unsafe-eval'`, sementara `config/livewire.php:257` meng-hardcode `'csp_safe' => false`, `partials/header.blade.php:233` memakai `onclick` inline untuk Logout, dan `ToastMagic::scripts()` tidak mengirim `nonce`.
- **Diagnosa:** Buka DevTools Console — akan muncul `Refused to evaluate a string as JavaScript` atau `Refused to execute inline event handler`.
- **Solusi:** Aktifkan `'csp_safe' => env('LIVEWIRE_CSP_SAFE', true)` di `config/livewire.php`, migrasikan atribut `on*` inline ke listener JS/Alpine CSP-safe, dan pastikan `ToastMagic` memakai nonce CSP (atau gunakan `CSP_REPORT_ONLY=true` sementara selama masa remediasi di staging).

## 2. Error "Unable to locate file in Vite manifest" atau Perubahan CSS/JS Tidak Muncul
- **Penyebab:** `public/build/manifest.json` belum dikompilasi ulang setelah mengedit `resources/css/` atau `resources/js/`.
- **Solusi:** Jalankan `npm run build` (atau `npm run dev` untuk HMR lokal).

## 3. `CACHE_STORE` di `.env` Diabaikan oleh Aplikasi
- **Penyebab Terverifikasi:** `config/cache.php:18` masih membaca `env('CACHE_DRIVER', 'file')`, bukan standar Laravel 11–13 `CACHE_STORE`.
- **Solusi:** Pastikan `.env` menyetel `CACHE_DRIVER=...` hingga `config/cache.php:18` diperbarui mendukung `env('CACHE_STORE', env('CACHE_DRIVER', 'file'))`.

## 4. `php artisan config:cache` Mematahkan Static API Token / `expires_in`
- **Penyebab Terverifikasi:** `CheckStaticToken.php:13` jatuh ke `env('APP_STATIC_API_TOKEN')` dan `Api/AuthController.php:58` memanggil `env('TOKEN_EXPIRES_IN')` langsung di luar `config/`.
- **Solusi:** Pastikan `config('app.static_api_token')` dipetakan di `config/app.php` dan pindahkan `TOKEN_EXPIRES_IN` ke file konfigurasi.

## 5. `BackupDatabaseJob` Mengantre Terus dan Tidak Pernah Diproses Worker
- **Penyebab Terverifikasi:** `app/Jobs/System/BackupDatabaseJob.php:26` mengirim job ke antrean `'backup'` (tunggal), sementara `QueueRegistryService::PRIORITY_DEFAULTS` & `UploadBackupToCloudJob` memakai `'backups'` (jamak).
- **Solusi:** Sertakan sementara `backup` di parameter `--queue=...` worker, lalu samakan nama antrean di `BackupDatabaseJob` menjadi `'backups'`.

## 6. Error PostgreSQL `operator does not exist: character varying = integer` pada Media
- **Penyebab:** Kolom `media.model_id` bertipe `VARCHAR(255)` untuk mendukung ID string/UUID maupun integer secara bersamaan.
- **Solusi:** Model ber-PK integer yang mengimplementasikan `HasMedia` **wajib** memakai trait `App\Traits\HasPolymorphicMedia` (bukan `InteractsWithMedia` polos) agar relasi menggunakan `PolymorphicStringMorphMany`.

## 7. Error Saat Menjalankan `TableUserList::export()`, `ScanStorageOrphansJob`, atau `UserActivityLogPage`
- **`TableUserList::export()` (`ClassNotFoundError`):** `TableUserList.php:5,474` mengimpor `App\Exports\UsersExport` (plural), padahal file aktual adalah `App\Exports\UserExport` (singular).
- **`ScanStorageOrphansJob` (`BadMethodCallException`):** baris `50` memanggil `$this->progressSet(...)` yang tidak eksis di `TracksProgress`.
- **`UserActivityLogPage` (SQL 500):** baris `108,110` mencari kolom `summary`/`actor_email` yang sudah dihapus; gunakan `/system/audit` (`UnifiedAuditExplorer`) dan `/account/my-activity` (`MyActivityLog`).

## 8. Livewire Dynamic Form Repeater Hilang Fokus / Duplikasi DOM
- **Penyebab (dari `08-Dinamis-Form-Best-Practices.md`):** Menggunakan `Arr::forget()` pada nested array tanpa re-assignment eksplisit atau memakai indeks numerik sementara sebagai `wire:key`.
- **Solusi:** Selalu gunakan `wire:key="field-{{ $field->field_uuid }}"` yang stabil dan lakukan re-assignment penuh array pada properti Livewire.

## 9. Jangan Menjalankan `fix-perms-laravel.sh` di Server Produksi Saat Ini
- **Penyebab Terverifikasi:** Baris `188–196` mengeksekusi `npx rimraf node_modules && npm install && npm run build` serta meng-hardcode `*.pekanbaru.go.id` dan `/etc/apache2/sites-enabled`.

---

## 10. Dokumen Terkait
- [Local Setup](local-setup.md)
- [Code Quality Audit (18 Confirmed Bugs)](../quality/code-quality.md)
- [Deployment Overview](../operations/deployment-overview.md)
