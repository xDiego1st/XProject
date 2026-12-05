# Testing Strategy
**Module**: 18 — Cloud Storage Management Center

Setiap rilis pembaruan modul wajib lolos melalui berbagai skenario pengujian di bawah ini untuk memastikan tidak adanya kebocoran data dan gagalnya pemulihan (restore) saat terjadi bencana (disaster).

---

## 1. Unit Testing (Pest/PHPUnit)

Fokus pada pengujian kelas logic atau Service.

| Skenario | Expected Result | Status |
|---|---|---|
| Memanggil `CloudStorageManager->driver()` dengan string provider_id yang valid. | Mengembalikan instance yang mengimplementasikan `CloudStorageProviderInterface`. | 🔲 |
| Mencoba mem-*parsing* JSON OAuth tanpa format yang benar di Upload Zone. | Metode `updatedCredentialFile()` melemparkan *ValidationException*. | 🔲 |
| Menguji pembacaan placeholder naming rules (`{strategy}-{date}`). | Helper string berhasil mengubah menjadi `manual-20260706`. | 🔲 |
| Menyimpan Access Token ke model `CloudStorageConnection`. | Mengecek RAW query ke DB harus menghasilkan ciphertext (terenkripsi). | 🔲 |

## 2. Integration Testing

Fokus pada pengujian antar-sistem (Queue, Event, Database).

| Skenario | Expected Result | Status |
|---|---|---|
| Mem- *fire* event `BackupCompleted` (Skenario Auto-Upload = ON). | `cloud_storage_uploads` row dibuat & Job didorong ke tabel `jobs`. | 🔲 |
| Mem- *fire* event `BackupCompleted` (Skenario Auto-Upload = OFF). | Tidak ada job yang dieksekusi / tidak ada row dibuat di DB. | 🔲 |
| Job API Request (Upload) mendapat respons kode 401 dari Google. | Job akan dimasukkan ke tabel `failed_jobs`, status upload menjadi `failed`. | 🔲 |
| Job API Request gagal, tetapi retries belum melebihi `max_attempts`. | Status menjadi `retrying`, Job dirilis kembali ke queue setelah waktu `interval`. | 🔲 |
| HealthCheck Scheduler memanggil `testConnection()` pada Token expired. | Token auto-refresh, ping berhasil, mengembalikan respons HTTP 200. | 🔲 |

## 3. Manual Testing Checklist (UAT)

Fokus pengujian langsung melalui *User Interface* (Browser).

### 3.1. Provider & OAuth
- [ ] Buka halaman Connect Provider, pastikan drag & drop file `client_secret.json` sukses mengisi input.
- [ ] Klik Save & Connect, selesaikan Consent Screen di Google.
- [ ] Pastikan dialihkan kembali ke Dashboard dengan notifikasi Success.
- [ ] Pastikan status berubah dari "Disconnected" ke "Connected".

### 3.2. Upload Flow
- [ ] Buka Module Backup Center, tekan "Trigger Manual Backup".
- [ ] Tunggu hingga status Backup Success.
- [ ] Buka halaman Cloud Storage Queue. Pastikan ada proses upload yang berjalan (Status Uploading).
- [ ] Setelah Completed, buka Google Drive asli di *browser* incognito, pastikan file ZIP ada di sana dan bisa diekstrak/tidak *corrupt*.

### 3.3. Manual Actions
- [ ] Masuk Backup Center, pilih salah satu backup lama yang sukses. Klik dropdown "Upload ke Cloud".
- [ ] Di dalam Modal yang muncul, pastikan Google Drive ada di *list*. Ceklis, lalu submit.
- [ ] Buka Upload Queue, tekan tombol "Cancel" saat proses masih "Uploading".
- [ ] Pastikan Job terhenti, status DB menjadi "Cancelled".

### 3.4. Security & Permissions
- [ ] Login sebagai pengguna yang **TIDAK** memiliki role/permission `cloud-storage.connect`.
- [ ] Cobalah mengakses URL ke OAuth callback atau halaman Provider Form.
- [ ] Pastikan sistem menampilkan pesan 403 (Unauthorized Access).
