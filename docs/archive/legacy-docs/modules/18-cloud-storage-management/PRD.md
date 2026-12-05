# Product Requirement Document (PRD)
**Module**: 18 — Cloud Storage Management Center  
**Status**: DRAFT  
**Version**: 1.0.0  

---

## 1. Executive Summary
Cloud Storage Management Center adalah pusat kontrol untuk mengelola penyimpanan awan (*cloud storage*). Modul ini bekerja berdampingan dengan *Backup Center* namun fokus pada aspek distribusi data paska-backup, manajemen antrean unggahan (*upload queue*), serta pemantauan kesehatan koneksi provider cloud. Modul ini dirancang dengan pendekatan arsitektur *provider-agnostic*, mempersiapkan sistem untuk integrasi dengan Google Drive, Amazon S3, Cloudflare R2, dan provider lainnya di masa depan.

## 2. Fitur Utama

### 2.1. Cloud Storage Dashboard
Dashboard analitik yang memberikan *helicopter view* terhadap kondisi penyimpanan cloud.
* **Informasi Ditampilkan**: 
  * Daftar Provider aktif.
  * Status Koneksi (Connected, Disconnected, Error).
  * Storage Usage & Quota (Sisa kuota cloud).
  * Last Upload & Last Sync.
  * Upload Queue Status (Pending, Uploading, Paused, Failed).
  * Health Metrics (API Status, Latency).
  * Token Status (Valid, Expiring Soon, Expired).

### 2.2. Provider Management
Manajemen koneksi untuk berbagai layanan cloud. (Fase 1: Google Drive).
* **Fitur**:
  * Enable / Disable Provider.
  * Connect / Disconnect / Reconnect akun.
  * Test Connection (Melakukan ping / request meta info ke API).
  * Health Check terotomatisasi via Scheduler.
  * Menentukan *Default Provider* dan *Priority* unggahan jika multi-cloud.

### 2.3. Google Drive OAuth Integration
Konektivitas eksklusif menggunakan **OAuth User Data** (bukan Service Account) agar keamanan dan visibilitas file langsung terkait ke akun Admin.
* **Mekanisme**:
  * Penginputan *Client ID* & *Client Secret*.
  * Penyimpanan *Access Token* dan *Refresh Token* terenkripsi (AES-256-CBC).
  * Sistem *auto-refresh token* saat token *expired* sebelum proses unggah.

### 2.4. Folder Management (Google Drive)
Admin dapat mengatur secara presisi di folder mana file akan disimpan.
* **Fitur Konfigurasi**:
  * Root Folder (Misal: `StarterProject Backup`).
  * Environment Folder (Misal: `production`, `staging`).
  * Backup Type Folder (`database`, `media`, `full`, `storage`, dll).
  * Folder Frequency / Archive Folder (ON/OFF untuk Folder Tahun, Bulan, Tanggal).
  * Format Folder fleksibel (`YYYY`, `YYYY/MM`, `YYYY/MM/DD`).
  * *Auto-create folder* jika belum ada di cloud.

### 2.5. Backup File Naming Convention
Penentuan dinamis format nama file yang akan diunggah (jika ingin di-*rename* saat proses unggah).
* **Placeholder Didukung**: `{backup_type}`, `{strategy}`, `{date}`, `{time}`, `{datetime}`, `{environment}`, `{hostname}`, `{version}`, `{sequence}`.
* **Fitur**: *Live Preview* penamaan file.

### 2.6. Upload Policy
Aturan canggih untuk proses transmisi data.
* **Automasi**: Upload Otomatis (setelah backup selesai), Upload Manual, Upload by Schedule.
* **Transmisi**: *Chunk Upload* (pengiriman terpotong untuk file besar), *Parallel Upload*, *Bandwidth Limit*, *Maximum Upload Size*.
* **Resiliensi**: *Auto Retry*, *Maximum Retry Count*, *Retry Interval*.
* **Keamanan**: *Compression*, *Encryption* sebelum upload, *Checksum Verification* setelah upload.
* **Resolusi Konflik**: *Overwrite Policy* dan *Duplicate Detection*.

### 2.7. Upload Queue & Manual Upload
Pusat kendali antrean.
* **Monitoring Antrean**: Menampilkan status (*Pending, Uploading, Paused, Completed, Failed, Retrying, Cancelled*).
* **Metrik Upload**: *Progress bar*, *Average Speed*, *Estimated Remaining Time*, *Start/Finish Time*.
* **Aksi Manual**: Memilih satu/banyak backup untuk diunggah manual, *Pause, Resume, Cancel, Retry*. 
* **Custom Destination**: Pilihan untuk mengubah provider tujuan atau folder saat manual upload.

### 2.8. Google Drive Folder Browser
File explorer *in-app* untuk melihat langsung isi Google Drive.
* **Kemampuan**: *Browse, Search, Create, Rename, Delete* folder langsung dari ERP.
* **Informasi**: Kuota folder spesifik dan integrasi langsung untuk "Select as Upload Destination".

### 2.9. Storage Monitoring & Backup Metadata
* **Storage**: *Used, Remaining, Total Quota, Speed, Latency*.
* **Metadata Wajib**: Setiap file yang berhasil diunggah menyimpan *Provider ID, File ID, Folder Path, Filename, Checksum, URL, Upload Duration, Retry Count*.

### 2.10. Restore Destination Selection
Modifikasi pada alur *Restore* di Backup Center. User dapat memilih apakah me-restore file dari direktori *Local*, Google Drive, atau provider lain yang tersedia.

### 2.11. Notification System
Notifikasi *real-time* via *Notification Center* (Modul Sistem).
* *Event Trigger*: Upload Success, Upload Failed, Quota Warning, Token Expired, API Error, Checksum Failed.

### 2.12. Security & Audit Trail
* Semua *Client Secret, Access Token,* dan *Refresh Token* di-enkripsi menggunakan *Laravel Encrypted Casts*.
* *Audit Trail* mencatat setiap aksi kritis (Connect, Upload, Delete, Token Refresh).

---

## 3. Acceptance Criteria (AC)

### Provider Connection
* **Given** Admin memasukkan Client ID dan Secret valid.
* **When** menekan "Connect".
* **Then** sistem harus mengarahkan ke halaman persetujuan Google, dan setelah kembali, status provider berubah menjadi "Connected" dan Token tersimpan terenkripsi.

### Upload Queue Trigger
* **Given** *Upload Policy* diatur ke "Auto Upload" dan *Backup Center* selesai mem-backup.
* **When** *Event BackupCompleted* ditembakkan.
* **Then** sistem harus membuat *Queue Job* unggahan untuk *default provider* dengan status *Pending*.

### Folder Creation & Integrity
* **Given** pengaturan arsip menggunakan format `YYYY/MM/DD`.
* **When** proses unggah dimulai pada 6 Juli 2026.
* **Then** sistem harus memverifikasi atau membuat folder `/2026/07/06/` di Google Drive dan menaruh file di dalamnya, lalu memverifikasi *Checksum* file lokal vs file cloud.

---

## 4. Future Enhancement (Roadmap Enterprise)
Fitur-fitur yang tidak masuk dalam fase ini namun diakomodasi oleh arsitektur dasar:
1. **Multi Cloud Upload & Mirror Upload**: Mengunggah ke AWS S3 dan Google Drive secara simultan (*redundancy*).
2. **Automatic Failover**: Jika Google Drive gagal/kuota habis, otomatis beralih ke S3.
3. **Multi Region Backup**: Menyebar pecahan backup ke beberapa region / provider berbeda.
4. **Lifecycle Management & Cold Storage**: Memindahkan file lama dari S3 Standard ke S3 Glacier secara otomatis setelah 90 hari.
5. **Backup Integrity Verification (AI-assisted)**: Validasi otomatis bahwa file ZIP tidak *corrupt* secara berkala.
6. **Immutable Backup (WORM)**: Integrasi dengan fitur *Write Once Read Many* dari provider untuk proteksi *Ransomware*.
