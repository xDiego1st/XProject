# System Architecture Overview — Unified Audit & Activity Management

> **Modul**: Unified Audit & User Activity Management  
> **Level**: Enterprise Architecture Specification  

---

## 1. Visi Arsitektur Terpadu (Unified Audit Hub)

Sistem lama memiliki 6 repositori log audit yang terfragmentasi. Visi arsitektur baru adalah membangun **"Unified Audit & Activity Management Ecosystem"** di mana seluruh aktivitas pengguna, mutasi data sistem, tata kelola identitas/hak akses, dan pertahanan keamanan diintegrasikan melalui satu standar pemodelan event (*Standardized Event Contract*) dan satu gerbang pencatatan (*Unified Audit Pipeline*).

### Prinsip Pokok Arsitektur:
1. **Single Source of Truth**: Satu peristiwa autentikasi atau operasional dicatat sekali saja ke dalam basis data, tanpa duplikasi pencatatan.
2. **Zero Ingestion Bottleneck**: Pencatatan aktivitas non-kritis diproses secara asinkronus via Queue Worker (`ProcessUserActivityLogJob`) sehingga tidak menambah latensi pada interaksi pengguna (latency $\le 5\text{ ms}$).
3. **Cryptographic Tamper-Evidence**: Integritas rekaman mutasi basis data dijamin menggunakan rantai tanda tangan SHA-256 (*Hash Chaining*).
4. **Contextual Correlation**: Setiap request pengguna diberi atribut `correlation_id` (UUIDv7) yang mengikat jejak klik pengguna, aktivitas operasionalnya, perubahan data di database, dan setiap insiden keamanan yang terpicu.
5. **Harmonisasi UI/UX**: Seluruh antarmuka audit mengadopsi standar visual **Log Audit Keamanan Otorisasi (IAM)** yang elegan, informatif, dan mendukung mode ganda (Light & Dark Mode).

---

## 2. Diagram Arsitektur Saat Ini (Existing Architecture)

Diagram berikut merefleksikan kondisi fragmentasi saat ini yang terungkap dalam audit:

```mermaid
flowchart TD
    subgraph ClientLayer["Klien & Pengguna"]
        User["Pengguna / Operator / Admin"]
    end

    subgraph AppTriggers["Pemicu Log Terfragmentasi"]
        AuthListener["EventServiceProvider<br>(Login, Failed, Logout)"]
        AppService["AppServiceProvider<br>(Duplikat Listener Login/Failed)"]
        ModelHook["Auditable Trait<br>(created, updated, deleted)"]
        IamLogger["IamAuditLogger::log()<br>(Manual Service Call)"]
        PatenLogger["PatenAuditLoggerService<br>(Manual Service Call)"]
    end

    subgraph StorageLayer["Penyimpanan Terpisah (6 Tabel)"]
        T1[("security_events<br>(Login, Logout, Threats)")]
        T2[("iam_login_history<br>(Double Insert Login/Failed)")]
        T3[("advanced_audit_logs<br>(Database Model Mutations)")]
        T4[("iam_audit_logs<br>(Roles, Overrides, Flags)")]
        T5[("paten_audit_logs<br>(PII, TTE, Perwako 2026)")]
        T6[("audit_logs<br>(Legacy Dead Table)")]
    end

    subgraph UILayer["Antarmuka Terpisah"]
        UI_Sec["SecurityCenter<br>(/system/security-center)"]
        UI_Adv["AdvancedAuditTrail<br>(/system/advanced-audit-trail)"]
        UI_Iam["IamAuditLogList<br>(/system/iam/audit-logs)"]
        UI_Paten["SecurityAuditTrailViewer<br>(/system/paten/audit-trail - Orphan)"]
        UI_User["PageUserDetail<br>(2 Sub-tabel terpisah)"]
        UI_Dash["DashboardService<br>(Membaca tabel kosong T6)"]
    end

    User -->|Melakukan Aksi| AuthListener
    User -->|Melakukan Aksi| AppService
    User -->|Mutasi Data| ModelHook
    User -->|Aksi IAM| IamLogger
    User -->|Aksi e-Surat| PatenLogger

    AuthListener -->|Write| T1
    AppService -->|Double Write!| T2
    ModelHook -->|Async Job| T3
    IamLogger -->|Write| T4
    PatenLogger -->|Write| T5

    T1 -.->|Read Events| UI_Sec
    T2 -.->|Read Login Logs| UI_Sec
    T3 -.->|Read Model Logs| UI_Adv
    T4 -.->|Read IAM Logs| UI_Adv
    T4 -.->|Read IAM Logs| UI_Iam
    T5 -.->|Read Paten Logs| UI_Paten
    T1 -.->|Read Login Tab| UI_User
    T3 -.->|Read Audit Tab| UI_User
    T6 -.->|Query 0 Data| UI_Dash

    classDef danger fill:#fee2e2,stroke:#ef4444,stroke-width:2px;
    classDef warning fill:#fef3c7,stroke:#f59e0b,stroke-width:2px;
    classDef success fill:#d1fae5,stroke:#10b981,stroke-width:2px;
    classDef primary fill:#e0e7ff,stroke:#6366f1,stroke-width:2px;

    class AppService,T6,UI_Dash danger;
    class T1,T2,AuthListener,UI_User warning;
    class T3,T4,T5,UI_Adv,UI_Iam success;
```

---

## 3. Diagram Arsitektur Baru yang Diusulkan (Proposed Unified Architecture)

```mermaid
flowchart TD
    subgraph Client["Klien / Aktor"]
        Actor["Pengguna Terautentikasi / Tamu / Sistem"]
    end

    subgraph InterceptionLayer["Lapisan Pengambilan Jejak (Ingestion Engine)"]
        ReqCtx["Correlation & Request Context Middleware<br>(Attach correlation_id UUIDv7, IP, UA, Session)"]
        UserActEngine["User Activity Interceptor<br>(Page Navigation, Action Buttons, Export, Download)"]
        ModelAudit["Auditable Trait & Model Observer<br>(Database CRUD Mutations)"]
        AuthUnified["Consolidated Auth Listener<br>(Login, Logout, Failed - Zero Duplicate)"]
        IamBridge["IAM Governance Service<br>(Roles, Permissions, Overrides)"]
        PatenBridge["PATEN Governance Service<br>(PII, TTE, Perwako 2026)"]
    end

    subgraph DispatcherLayer["Unified Audit Broker & Queue Pipeline"]
        EventContract["Standardized Audit Event Contract<br>(Actor, Action, Module, Target, Severity, Metadata)"]
        AuditQueue["Redis / Database Asynchronous Queue<br>(ProcessUserActivityLogJob & ProcessAuditLogJob)"]
    end

    subgraph StorageHub["Penyimpanan Terpadu & Terindeks (PostgreSQL)"]
        UAL[("user_activity_logs<br>• Jejak Operasional & Navigasi<br>• Target, Status, Risk Level")]
        AAL[("advanced_audit_logs<br>• Mutasi Data Sebelum vs Sesudah<br>• Rantai Kriptografis SHA-256")]
        IAL[("iam_audit_logs<br>• Tata Kelola Otorisasi & Akses<br>• Metadata Kebijakan IAM")]
        PAL[("paten_audit_logs<br>• Kepatuhan Perwako 2026<br>• Unit Kewilayahan & PII Access")]
        ILH[("iam_login_history<br>• Sesi Autentikasi Pengguna<br>• Device, Browser, OS, Lokasi")]
        SEC[("security_events & ip_blacklists<br>• Anomali, Brute Force, Firewall Block")]
    end

    subgraph PresentationLayer["Lapisan Antarmuka Terpadu (Unified UI/UX)"]
        UI_UserAct["Log Aktivitas Pengguna<br>(/system/audit/user-activity)"]
        UI_Hub["Pusat Audit Trail Sistem<br>(/system/advanced-audit-trail)<br>[Tabs: User Activity | Mutasi Data | IAM | PATEN | Hash Verify]"]
        UI_IAM["Audit Keamanan IAM<br>(/system/iam/audit-logs)"]
        UI_SecNew["Security Center & Firewall<br>(/system/security-center)"]
        UI_Timeline["User Activity Timeline 360°<br>(Halaman Detail Pengguna / Modal)"]
        UI_DashNew["Dashboard Admin<br>(Metrik Operasional Akurat)"]
    end

    Actor --> ReqCtx
    ReqCtx --> UserActEngine
    ReqCtx --> ModelAudit
    ReqCtx --> AuthUnified
    ReqCtx --> IamBridge
    ReqCtx --> PatenBridge

    UserActEngine --> EventContract
    ModelAudit --> EventContract
    AuthUnified --> EventContract
    IamBridge --> EventContract
    PatenBridge --> EventContract

    EventContract --> AuditQueue

    AuditQueue -->|Insert| UAL
    AuditQueue -->|Hash & Insert| AAL
    AuditQueue -->|Insert| IAL
    AuditQueue -->|Insert| PAL
    AuditQueue -->|Insert| ILH
    AuditQueue -->|Insert if Threat| SEC

    UAL -.->|Stream| UI_UserAct
    UAL -.->|Tab 1| UI_Hub
    AAL -.->|Tab 2| UI_Hub
    IAL -.->|Tab 3| UI_Hub
    PAL -.->|Tab 4| UI_Hub
    AAL -.->|Verify Hash| UI_Hub
    IAL -.->|Lensa IAM| UI_IAM
    SEC -.->|Threats & Blacklist| UI_SecNew
    ILH -.->|Login Logs| UI_SecNew
    UAL -.->|Chronological 360°| UI_Timeline
    AAL -.->|Data Mutasi| UI_Timeline
    ILH -.->|Sesi Masuk| UI_Timeline
    UAL -.->|Metrik Harian| UI_DashNew

    classDef primary fill:#e0e7ff,stroke:#4f46e5,stroke-width:2px;
    classDef success fill:#d1fae5,stroke:#059669,stroke-width:2px;
    classDef warning fill:#fef3c7,stroke:#d97706,stroke-width:2px;
    classDef rose fill:#ffe4e6,stroke:#e11d48,stroke-width:2px;

    class Client,ReqCtx,EventContract primary;
    class UAL,AAL,IAL,PAL,ILH,SEC success;
    class UI_UserAct,UI_Hub,UI_IAM,UI_SecNew,UI_Timeline,UI_DashNew rose;
    class AuditQueue warning;
```

---

## 4. Keunggulan Arsitektur Baru

1. **Konsistensi Data**: Tidak ada lagi duplikasi log login di `iam_login_history` maupun rekaman event ganda di `security_events`.
2. **Keterlacakan Total (End-to-End Traceability)**: Dengan `correlation_id`, satu transaksi (misal: "Verifikasi Berkas Permohonan") dapat dilacak dari tombol yang diklik di User Activity Log, perubahan record di Advanced Audit Trail, hingga audit akses PII di Paten Audit Log.
3. **Pemisahan Beban Kerja (Workload Decoupling)**:
   - Query pencarian operasional cepat diarahkan ke `user_activity_logs`.
   - Query diff data sebelum/sesudah diarahkan ke `advanced_audit_logs`.
   - Verifikasi integritas kriptografis dijalankan pada rantai hash yang bersih dan terisolasi.
4. **UI/UX Enterprise Standar**: Mengadaptasi penuh gaya desain IAM Audit Log yang kaya fitur (Summary Cards, Reusable Live Status Badges, Expandable Filter Panels, dan Detail Payload Modals).
