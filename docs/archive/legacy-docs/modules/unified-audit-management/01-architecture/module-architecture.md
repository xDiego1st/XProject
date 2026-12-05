# Module Architecture & Ingestion Flow

> **Modul**: Unified Audit & User Activity Management  
> **Fokus**: Domain Boundaries, Ingestion Pipeline, Integration Flow  

---

## 1. Empat Domain Fungsional Terpadu

Arsitektur Unified Audit Management membagi tanggung jawab pencatatan ke dalam **4 Domain Fungsional Utama**:

```
┌────────────────────────────────────────────────────────────────────────────────────────┐
│                        UNIFIED AUDIT & ACTIVITY MANAGEMENT                             │
├─────────────────────────┬──────────────────────────┬───────────────────────────────────┤
│ 1. USER ACTIVITY        │ 2. SYSTEM AUDIT TRAIL    │ 3. IAM SECURITY AUDIT             │
│ • Siapa melakukan apa   │ • Perubahan record DB    │ • Siapa memberi/mengubah izin     │
│ • Navigasi & Operasional│ • Before vs After (Diff) │ • Role, Permission, Override      │
│ • Export & Download     │ • Rantai SHA-256 Chained │ • Feature Flag & Sesi             │
│ • Status & Tingkat Risiko│ • Integritas Model CRUD  │ • Governance & Policy             │
├─────────────────────────┴──────────────────────────┴───────────────────────────────────┤
│ 4. SECURITY EVENTS & THREAT DEFENSE                                                   │
│ • Deteksi Brute Force & Rate Limit    • IP Blacklisting (Manual/Auto)                 │
│ • Percobaan Akses Tidak Sah           • Anomali Keamanan & Peringatan Dini            │
└────────────────────────────────────────────────────────────────────────────────────────┘
```

### 1.1 Domain A: User Activity (Aktivitas Pengguna)
- **Fokus**: Perjalanan dan perilaku pengguna saat berinteraksi dengan aplikasi.
- **Contoh Kejadian**:
  - `AUTHENTICATION`: Login berhasil, logout, pergantian password mandiri.
  - `NAVIGATION`: Mengakses modul layanan, melihat detail permohonan pemohon.
  - `OPERATION`: Mengklik tombol verifikasi berkas, menyetujui draf surat, mencetak register tanah.
  - `DATA_EXPORT`: Mengunduh rekap Excel permohonan, mencetak laporan bulanan.
  - `SENSITIVE_ACCESS`: Mengakses berkas KTP/KK pemohon (terkoneksi dengan standar PII).
- **Karakteristik Data**: Volume tinggi, waktu eksekusi cepat, pencatatan asinkron via antrean (*async queue*).

### 1.2 Domain B: System Audit Trail (Mutasi Data Sistem)
- **Fokus**: Integritas data pada level penyimpanan basis data (*data mutation*).
- **Contoh Kejadian**: Eloquent lifecycle hooks (`created`, `updated`, `deleted`, `restored`) pada model yang diaudit (misal: `PatenLetterSubmission`, `ServiceCatalog`, `User`, `LetterFormat`).
- **Fitur Khusus**:
  - Smart JSON Diff Viewer (menyimpan nilai sebelum vs sesudah).
  - Tanda tangan kriptografis SHA-256 terantai (*hash chaining*) untuk mencegah manipulasi record langsung di database.

### 1.3 Domain C: IAM Security Audit (Tata Kelola Otorisasi & Akses)
- **Fokus**: Perubahan terhadap struktur keamanan, wewenang, dan batasan akses sistem.
- **Contoh Kejadian**: Pembuatan/pembaruan role, sinkronisasi matriks permission, penambahan Deny Override pada pengguna tertentu, perubahan data scope kelurahan/kecamatan, aktivasi feature flag.
- **Tujuan**: Audit kepatuhan tata kelola TI (*IT Governance & Compliance*) dan pencegahan eskalasi hak istimewa (*Privilege Escalation*).

### 1.4 Domain D: Security Events & Threat Defense
- **Fokus**: Deteksi, mitigasi, dan pencegahan ancaman keamanan jaringan dan sistem.
- **Contoh Kejadian**: Percobaan brute force login, auto-block IP oleh firewall, pelanggaran batasan akses rute terproteksi, anomali aktivitas mencurigakan.
- **Karakteristik**: Berstatus `warning`, `critical`, atau `danger`, memicu aksi mitigasi nyata (pemblokiran IP 10 menit, 24 jam, atau permanen).

---

## 2. Ingestion Flow (Alur Pencatatan Event Terpusat)

Diagram berikut menjelaskan siklus lengkap sejak aksi pengguna terjadi hingga data tersimpan dan dapat diaudit:

```mermaid
sequenceDiagram
    autonumber
    actor User as Pengguna / Aktor
    participant Web as Laravel Web Engine (Request)
    participant Mid as Correlation & Context Middleware
    participant Service as Unified Audit Service / Interceptor
    participant Queue as Asynchronous Queue (Redis/DB)
    participant DB as Storage Hub (PostgreSQL)
    actor Admin as Auditor / Administrator

    User->>Web: Mengirimkan HTTP Request / Aksi Livewire
    Web->>Mid: Inisialisasi Request
    Mid->>Mid: Generate correlation_id (UUIDv7) & Tangkap IP, User Agent, Sesi
    Mid->>Web: Teruskan Request ke Controller / Livewire Action

    alt Aksi Berupa Aktivitas Pengguna (User Activity)
        Web->>Service: Catat User Activity Event (Payload DTO)
        Service->>Queue: Dispatch ProcessUserActivityLogJob
    else Aksi Berupa Mutasi Model Database (CRUD)
        Web->>Web: Model::save() / update() / delete()
        Note over Web: Trait Auditable terpancing
        Web->>Queue: Dispatch ProcessAuditLogJob (Old/New Payload)
    else Aksi Berupa Tata Kelola IAM
        Web->>Service: IamAuditLogger::log()
        Service->>DB: Simpan langsung ke iam_audit_logs
    else Aksi Terindikasi Serangan / Gagal Autentikasi
        Web->>Service: Trigger Security Event / Brute Force Strike
        Service->>DB: Catat ke iam_login_history & security_events
        opt Strikes >= 5 dalam 5 menit
            Service->>DB: Masukkan IP ke ip_blacklists
        end
    end

    Web-->>User: Berikan Respons UI (Instan, Bebas Latensi Audit)

    par Worker Memproses Queue Asinkron
        Queue->>DB: Worker mengeksekusi ProcessUserActivityLogJob -> insert ke user_activity_logs
    and Worker Memproses Audit Hash
        Queue->>DB: Worker mengambil hash terakhir, hitung SHA-256 chain -> insert ke advanced_audit_logs
    end

    Admin->>Web: Membuka Halaman Log Aktivitas / Audit Hub
    Web->>DB: Query terindeks berdasarkan correlation_id / user_id
    DB-->>Web: Data log tersaring
    Web-->>Admin: Menampilkan visual audit dengan Smart Diff & Metadata
```

---

## 3. Integration Flow Antar Subsistem

Bagaimana keempat subsistem saling berkomunikasi tanpa menimbulkan pencatatan ganda?

```mermaid
flowchart LR
    subgraph TriggerSources["Sumber Kejadian"]
        S1["User Web Interaction"]
        S2["Eloquent Model Hooks"]
        S3["Fortify Auth Pipeline"]
        S4["IAM Admin Actions"]
    end

    subgraph CoreBridge["Unified Audit Pipeline (Correlation Broker)"]
        CID["Correlation ID Engine<br>(UUIDv7 Per-Request Context)"]
        Sanitizer["Data Masking & PII Redactor<br>(Sensoring password, secret, token)"]
    end

    subgraph Projections["Dedicated Audit Projections"]
        P_Act["User Activity Projection<br>(user_activity_logs)"]
        P_Mut["Data Mutation Projection<br>(advanced_audit_logs)"]
        P_Auth["Auth History Projection<br>(iam_login_history)"]
        P_Iam["IAM Policy Projection<br>(iam_audit_logs)"]
        P_Threat["Threat Projection<br>(security_events & ip_blacklists)"]
    end

    S1 --> CID
    S2 --> CID
    S3 --> CID
    S4 --> CID

    CID --> Sanitizer

    Sanitizer -->|Jejak Operasional| P_Act
    Sanitizer -->|Mutasi Database| P_Mut
    Sanitizer -->|Sesi Masuk/Keluar| P_Auth
    Sanitizer -->|Hak Akses & Role| P_Iam
    Sanitizer -->|Anomali/Blokir| P_Threat

    P_Act -.->|Correlation Link| P_Mut
    P_Act -.->|Correlation Link| P_Auth
    P_Act -.->|Correlation Link| P_Iam
    P_Threat -.->|Correlation Link| P_Auth
```

### Mekanisme Pencegahan Duplicate Write:
1. **Aturan Tunggal untuk Login/Logout**:
   - `iam_login_history` menjadi satu-satunya tabel yang mencatat keberhasilan dan kegagalan login normal.
   - `security_events` **dilarang** mencatat event `login_success` biasa. `security_events` hanya mencatat peristiwa apabila terjadi ancaman nyata (misal `brute_force_blocked` atau `credential_stuffing_alert`).
2. **Aturan Tunggal untuk CRUD vs Activity**:
   - Trait `Auditable` hanya mencatat kejadian model `created`, `updated`, `deleted`, `restored`.
   - `UserActivity` interceptor tidak mencatat event update database secara granular kolom per kolom, melainkan hanya mencatat aksi tingkat pengguna (misal `SUBMIT_VERIFICATION_FORM`). Perubahan spesifik nilai database dipercayakan penuh kepada `advanced_audit_logs`.
   - Administrator yang melihat User Activity Log dapat mengklik tombol tautan *"Lihat Mutasi Database Terkait"* yang langsung memfilter `advanced_audit_logs` berdasarkan `correlation_id` yang sama!
