# Implementation Strategy
**Module**: 18 — Cloud Storage Management Center

Dokumen ini berisi panduan teknis dan arsitektur kode (Code Architecture) yang akan menjadi pedoman bagi *Software Engineer* dalam mengeksekusi *Product Requirement Document* (PRD).

---

## 1. Arsitektur Pola Desain (Design Pattern)

Modul ini diwajibkan menggunakan pola **Strategy Pattern** dan **Manager Pattern** ala Laravel (mirip dengan bagaimana Laravel menangani `Storage` atau `Log` manager). Hal ini memastikan bahwa modul bersifat *provider-agnostic* (tidak peduli apakah menggunakan Google Drive atau AWS S3, fungsi `upload()` tetap sama).

### 1.1. Kontrak Antarmuka (Interface)
Setiap driver yang akan dibuat harus mematuhi sebuah *Interface* yang sama.

```php
interface CloudStorageProviderInterface
{
    public function setCredentials(array $credentials): self;
    public function authenticate(string $authorizationCode): array;
    public function getAuthUrl(string $redirectUri): string;
    public function upload(string $localFilePath, string $destinationPath, array $options = []): CloudFileResponse;
    public function download(string $cloudFileId, string $localDestinationPath): bool;
    public function delete(string $cloudFileId): bool;
    public function testConnection(): ConnectionHealthResponse;
    public function getQuota(): QuotaResponse;
    public function listDirectory(?string $folderId = null): array;
}
```

### 1.2. The Manager
Kelas manajer akan membaca konfigurasi (dari DB) dan melakukan instansiasi kelas driver yang tepat (Misal: `GoogleDriveProvider`).

```php
class CloudStorageManager 
{
    public function driver(CloudStorageAccount $account): CloudStorageProviderInterface
    {
        // Resolving the driver based on $account->provider->driver string ('google', 's3', etc)
    }
}
```

---

## 2. Token Encryption Strategy

Keamanan adalah aspek kritis. Client ID, Client Secret, Access Token, dan Refresh Token **TIDAK BOLEH** disimpan dalam bentuk plain-text di tabel `cloud_storage_connections`. 

**Implementasi:**
- Wajib menggunakan fitur `encrypted` *casting* milik Eloquent Laravel. Data akan dienkripsi dengan algoritma AES-256-CBC menggunakan kunci konfigurasi `APP_KEY`.

```php
namespace App\Models;

class CloudStorageConnection extends Model
{
    protected $casts = [
        'client_id' => 'encrypted',
        'client_secret' => 'encrypted',
        'access_token' => 'encrypted',
        'refresh_token' => 'encrypted',
    ];
}
```

---

## 3. Daftar Permission (Spatie)
Akses kontrol berbasis modul. Masukkan *permission* berikut ke *Database Seeder* Identity Access Management (Module 17).

1. `cloud-storage.view` : Boleh melihat dashboard dan daftar upload queue.
2. `cloud-storage.provider.manage` : Boleh menambah/mengedit provider.
3. `cloud-storage.connect` : Boleh menekan tombol OAuth / Connect.
4. `cloud-storage.disconnect` : Boleh memutuskan koneksi provider.
5. `cloud-storage.upload` : Boleh menekan "Manual Upload" untuk 1 file.
6. `cloud-storage.bulk-upload` : Boleh menekan "Manual Upload" secara massal.
7. `cloud-storage.retry` : Boleh melakukan retry pada queue yang gagal.
8. `cloud-storage.delete` : Boleh menghapus file/koneksi.
9. `cloud-storage.settings` : Boleh mengubah pengaturan (Upload Policy, Naming).
10. `cloud-storage.monitoring` : Boleh melihat Health/Storage Analytics.
11. `cloud-storage.restore` : Boleh me-restore file lokal langsung dari cloud.
12. `cloud-storage.folder.manage` : Boleh mengakses Folder Browser in-app.

---

## 4. Antrean (Queue) & Event Listener

Setiap unggahan dikelola dalam antrean terpisah (`cloud-storage` queue) agar tidak menghambat queue utama (`default` atau `database-backup`).

### 4.1. Trigger Point
Modul 02 (Backup Center) menembakkan *event*:
`event(new BackupCompleted($backup));`

Modul ini memiliki *Listener*:
`App\Listeners\TriggerCloudUploadListener`

Listener akan membuat row data di `cloud_storage_uploads` dengan status `pending` dan memanggil Job:
`UploadBackupToCloudJob::dispatch($uploadId)->onQueue('cloud-storage');`

### 4.2. UploadBackupToCloudJob (Job)
* Pekerjaan ini menggunakan `Illuminate\Contracts\Queue\ShouldQueue`.
* Waktu tunggu (timeout) disetel maksimal (misal 3600 detik/1 jam) jika menangani file bergiga-byte.
* Memiliki konfigurasi `$tries` dan `$backoff` untuk menunjang fitur *Retry Policy*.
* Ketika berhasil/gagal, wajib memperbarui status tabel `cloud_storage_uploads` dan menyimpan meta ke log.
