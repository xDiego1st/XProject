# Workflow & Flowcharts
**Module**: 18 — Cloud Storage Management Center

Berisi dokumentasi visual alur logika dari modul Cloud Storage menggunakan *Mermaid Diagrams*.

---

## 1. Google Drive OAuth Flow
Alur otorisasi untuk mendapatkan *Access Token* dan *Refresh Token* tanpa *Service Account*.

```mermaid
sequenceDiagram
    participant Admin
    participant System as ERP System
    participant Google as Google Auth API
    
    Admin->>System: Input Client ID & Secret
    Admin->>System: Click "Save & Connect"
    System->>Google: Redirect to Google OAuth Consent Screen (Redirect URI)
    Google->>Admin: Tampilkan Consent Screen
    Admin->>Google: Approve Access (Offline Type)
    Google->>System: Redirect with Auth Code
    System->>Google: Exchange Auth Code for Tokens (via API)
    Google->>System: Return Access Token & Refresh Token
    System->>System: Encrypt Tokens & Save to DB
    System->>Admin: Show Success "Connected"
```

## 2. Upload Flow (From Backup Center)
Proses bagaimana file *backup* dari Modul 02 dipindahkan ke antrean cloud.

```mermaid
sequenceDiagram
    participant BackupCenter
    participant Listener as TriggerCloudUpload
    participant DB as Queue DB
    participant Horizon as Laravel Horizon (Worker)
    participant Cloud as Cloud Provider (GDrive)

    BackupCenter->>BackupCenter: Backup Selesai Dibuat
    BackupCenter->>Listener: Fire Event `BackupCompleted`
    Listener->>Listener: Cek Provider Aktif & Auto Upload Policy
    Listener->>DB: Insert `cloud_storage_uploads` (Status: Pending)
    Listener->>Horizon: Dispatch `UploadBackupToCloudJob`
    Horizon->>Horizon: Job berjalan (Status: Uploading)
    Horizon->>Cloud: Upload File secara parallel / chunks
    Cloud->>Horizon: Upload Sukses (Return File ID & Checksum)
    Horizon->>DB: Update Status "Completed", Save Metadata
    Horizon->>BackupCenter: (Opsional) Hapus file lokal jika policy "Delete after upload" aktif
```

## 3. Queue & Retry Flow
Mekanisme ketahanan sistem jika terjadi kegagalan saat pengunggahan.

```mermaid
stateDiagram-v2
    [*] --> Pending
    Pending --> Uploading : Worker Picks Job
    Uploading --> Completed : Success
    Uploading --> Failed : API Error / Timeout
    
    Failed --> Retrying : Check Retry Policy (Count < Max)
    Retrying --> Pending : Wait Retry Interval
    
    Failed --> [*] : Max Retry Reached
    Completed --> [*]
    
    Uploading --> Paused : User Manual Pause
    Paused --> Pending : User Resume
```

## 4. Folder Creation Flow
Mekanisme sistem membaca format `naming_rules` dan `folder_mapping`, serta pengecekan hierarki *cloud folder*.

```mermaid
flowchart TD
    A[Start Upload Job] --> B{Cek Folder Mapping DB}
    B --> C[Parsing Path Target e.g., 'StarterProject/Production/Database/2026/07/06']
    C --> D[Pecah Path menjadi Array Node]
    D --> E{Apakah Root Folder Exist di Cache/Cloud?}
    E -- No --> F[API: Create Folder di Root GDrive] --> G
    E -- Yes --> G[Pergi ke Child Folder Berikutnya]
    G --> H{Apakah Child Folder Exist?}
    H -- No --> I[API: Create Child Folder] --> J
    H -- Yes --> J[Lanjut ke Level Terdalam]
    J --> K[Folder Ditemukan/Dibuat]
    K --> L[Upload File ke Target Folder ID]
    L --> M[Selesai]
```

## 5. Restore Flow (Cloud to Local)
Saat pengguna melakukan pemulihan (restore) database / file dari versi cloud.

```mermaid
sequenceDiagram
    participant User
    participant System as ERP System
    participant DB as Local Database
    participant Cloud as Cloud Provider

    User->>System: Pilih Backup -> Klik "Restore"
    System->>User: Munculkan Opsi (Local / Cloud Storage)
    User->>System: Pilih "Restore dari Google Drive"
    System->>Cloud: Panggil API Download File (File ID)
    Cloud->>System: Stream File ke /storage/app/temp/
    System->>System: Verifikasi Checksum
    System->>DB: Jalankan pg_restore / ekstrak media
    System->>User: Notifikasi Restore Berhasil
```

## 6. Health Check Flow
Pengecekan rutin status ketersambungan penyedia (API / Token).

```mermaid
flowchart TD
    A[Scheduler Job: Run Setiap 1 Jam] --> B[Ambil semua Provider Status = Connected]
    B --> C[Loop setiap akun]
    C --> D{Apakah Token Perlu di-Refresh?}
    D -- Yes --> E[API: Request Token Baru menggunakan Refresh Token]
    D -- No --> F[Lanjutkan]
    E --> F
    F --> G[Panggil API test (e.g. `about.get`)]
    G --> H{Berhasil?}
    H -- Yes --> I[Simpan Log Health (Status 200, Latency X ms)]
    H -- No --> J[Ubah Status DB ke Error / Disconnected]
    J --> K[Kirim Notifikasi 'Koneksi Terputus' ke Admin]
```
