# Acceptance Criteria
**Module:** 18 - Cloud Storage Management Center

Standar *Behavior-Driven Development* (BDD) untuk memastikan kapabilitas bisnis dari modul Cloud Storage terpenuhi secara *Enterprise*.

---

## 1. Provider Connection & OAuth (Google Drive)
- **Scenario:** Koneksi awal ke akun Google Drive.
  - **Given** Admin berada di halaman *Provider Setup* dan menambahkan akun Google Drive baru.
  - **When** Admin memasukkan Client ID, Client Secret, dan menekan *Connect*.
  - **And** memberikan izin (consent) di portal Google.
  - **Then** sistem harus mengembalikan Admin ke halaman Setup dengan status **"Connected"**.
  - **And** `access_token` dan `refresh_token` wajib tersimpan terenkripsi di database.
  - **And** sistem mencatat aktivitas di *Audit Trail*.

## 2. Automated Backup Upload (Event Driven)
- **Scenario:** Upload otomatis terpicu setelah backup selesai.
  - **Given** kebijakan `Auto Upload` dalam keadaan **Aktif** dan Provider Google Drive terkoneksi dengan status **Healthy**.
  - **When** Modul Backup Center menyelesaikan pembuatan file fisik dan mengirimkan _event_ `BackupCompleted`.
  - **Then** Cloud Storage Management wajib menangkap event tersebut dan membuat *record* baru di *Upload Queue* berstatus `pending`.
  - **And** sistem melempar `UploadBackupToCloudJob` ke *Background Queue*.

## 3. Resumable Chunk Upload (Large Files)
- **Scenario:** Mengunggah file backup database berukuran sangat besar (>100MB).
  - **Given** Queue worker mulai mengeksekusi *Job Upload* untuk sebuah file sebesar 500MB.
  - **When** Job berkomunikasi dengan API Google Drive (atau provider lainnya).
  - **Then** file tidak boleh dibaca penuh (load ke memori RAM) melainkan menggunakan metode *Chunked / Resumable Upload*.
  - **And** progres di *Upload Queue Dashboard* harus naik secara bertahap seiring berjalannya transfer data.
  - **And** Checksum (MD5) wajib dicocokkan setelah *upload selesai*. Jika tidak cocok, status job berubah menjadi `Failed`.

## 4. Connection Failure & Retry Mechanism
- **Scenario:** Kegagalan jaringan atau limitasi API saat proses upload berjalan.
  - **Given** *Upload Job* sedang berlangsung.
  - **When** koneksi ke Provider API terputus tiba-tiba atau API merespons dengan HTTP Status *429 Too Many Requests*.
  - **Then** job yang berjalan di Queue tidak boleh dibuang. Sistem wajib merubah status menjadi `Failed` dengan pesan _timeout/limit_ lalu menghitung `retry_count`.
  - **And** jika limit `retry_max` belum tercapai (contoh: masih iterasi ke-2 dari 3), job dijadwalkan ulang (*re-queue*) sesuai `retry_interval`.

## 5. Restore From Cloud (Fallback Mechanism)
- **Scenario:** Merestore database dari backup yang file lokalnya sudah tidak ada.
  - **Given** Admin membuka halaman *Restore Backup* (Backup Center).
  - **And** file fisik backup tersebut sudah dihapus dari server (Disk Lokal).
  - **When** Admin menekan tombol *Restore*.
  - **Then** sistem harus mendeteksi ketersediaan file tersebut di *Google Drive* berdasarkan metadata yang tersimpan.
  - **And** sistem otomatis mengunduh (download) file tersebut dari Cloud ke folder `/tmp` sementara.
  - **And** proses restore database dilanjutkan layaknya memakai file lokal.

## 6. Health & Quota Monitoring
- **Scenario:** Memonitor sisa ruang di Google Drive dan API Latency.
  - **Given** Admin mengakses dashboard *Health Monitoring*.
  - **When** sistem menjalankan _background health-check_ (terjadwal / saat itu juga).
  - **Then** grafik chart Storage Usage harus menampilkan kalkulasi Kapasitas Terpakai dan Sisa Ruang Google Drive yang akurat.
  - **And** jika kuota tersisa di bawah 10%, sistem WAJIB mengirim notifikasi peringatan (Notification Center) ke Admin.

## 7. Cloud File Browser 
- **Scenario:** Menelusuri file dari dalam sistem Admin.
  - **Given** Provider terkoneksi secara valid.
  - **When** Admin membuka *Cloud Browser* menu.
  - **Then** sistem merender antarmuka *file manager* (ikon folder dan file) yang secara *real-time* mengambil daftar direktori langsung dari API Google Drive.
  - **And** Admin dapat membuat folder baru, dan men-set folder tersebut sebagai direktori root default untuk penyimpanan backup selanjutnya.

---
*End of Acceptance Criteria*
