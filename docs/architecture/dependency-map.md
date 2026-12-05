# Dependency Map — Peta Ketergantungan Antar-Modul

## 1. Tujuan & Ruang Lingkup
Dokumen ini memvisualisasikan dan menganalisis hubungan ketergantungan antar-subsistem inti (`Platform Core`) dan 10+1 ekstensi di **xProject**, mengidentifikasi *shared services*, coupling ketat, siklus namespace, serta klasifikasi modul mana yang wajib menjadi **Core Platform** vs **Optional Feature**.

---

## 2. Diagram Relasi Antar-Modul

```mermaid
flowchart LR
    subgraph Core["Core Platform Subsystems (Always Active)"]
        AUTH["Core Auth & Users"]
        IAM["Core IAM"]
        AUDIT["Core Audit Ledger"]
        SEC["Core Security Center"]
        SET["Core Settings & UI"]
        STOR["Core Storage & Media"]
        NOTIF["Core Notifications"]
        TASK["Core Task Queue"]
        SYS["Core System Ops"]
    end

    subgraph Extensions["Configurable Extensions"]
        DFORM["dynamic_forms"]
        SCAT["service_catalog"]
        WF["workflow (PHANTOM)"]
        IMP["import_export"]
        CAMP["campaigns"]
        ORG["organization_scope"]
        DOCNUM["document_numbering"]
        DSIG["digital_signature"]
        APIKEY["api_access_keys"]
        VIS["visitor_analytics"]
        SHORT["short_urls"]
    end

    AUTH --> IAM
    AUTH --> SEC
    AUTH --> AUDIT
    AUTH --> NOTIF

    IAM --> AUDIT
    IAM --> SEC
    SET --> IAM
    SET --> SEC
    SYS --> TASK
    SYS --> STOR
    SYS --> AUDIT
    SYS --> NOTIF
    STOR --> AUDIT
    STOR --> TASK
    NOTIF --> TASK
    NOTIF --> SEC

    DFORM --> IAM
    DFORM --> STOR
    DFORM --> SEC
    DFORM --> TASK
    DFORM -. "Broken ref: WorkflowState" .-> WF
    AUDIT -. "Boundary violation: FormAnswer" .-> DFORM

    SCAT ==>|"Hard FK: service_catalogs.form_id"| DFORM
    IMP --> IAM
    IMP --> STOR
    IMP --> TASK
    IMP --> AUTH

    CAMP --> NOTIF
    CAMP --> TASK
    ORG --> IAM
    DOCNUM --> IAM
    DOCNUM --> AUDIT
    DSIG --> IAM
    DSIG --> STOR
    DSIG --> AUTH
    APIKEY --> IAM
    APIKEY --> AUTH
    VIS --> AUTH
    SHORT --> SEC
```

---

## 3. Analisis Ketergantungan & Coupling

### 3.1 Shared Services yang Paling Banyak Dikonsumsi (Core Hubs)
1. **`UnifiedAuthorizationService` (`app/Platform/Iam/`)**: dikonsumsi oleh `User`, seluruh middleware IAM/menu, 23 Policy, `SidebarService`, `IamSimulator`, dan seluruh komponen Livewire admin.
2. **`UnifiedAuditLogger` (`app/Platform/Audit/`)**: dipanggil oleh Auth listeners, IAM mutations, Security Center, Backup, Storage, Dynamic Forms, Import/Export, dan `AuditableModel`.
3. **`UrlSafetyValidator` (`app/Platform/Security/`)**: dipakai lintas 7 modul (`User`, `Notification`, `WebSettings`, `ShortUrlService`, `SmartNavigationService`, `JobProgress`, `TemplateRenderer`) — namun terlewat di `PageDinamisForm::executeFieldAction()`.
4. **`TrackedJob` / `JobProgress` (`app/Platform/TaskQueue/`)**: fondasi asinkron untuk aksi bulk, backup cloud upload, storage scan, export, `import_export`, dan `campaigns`.
5. **`RegisteredFileManifestRegistry` (`app/Platform/Contracts/`)**: hub penghubung antara Core (`users`, `web_settings`, `backups`) dan seluruh 10 ekstensi menuju `StorageService` (orphan scanner).

### 3.2 Coupling Ketat & Risiko Modul Bermasalah
| Hubungan Coupling | Jenis Masalah | Bukti Kode | Risiko Operasional |
| :--- | :--- | :--- | :--- |
| **`service_catalog` -> `dynamic_forms`** | **Hard Dependency (Schema + UI)** | `database/migrations/extensions/service_catalog/0001_01_12_000000_create_service_catalogs_table.php` (`foreignId('form_id')->constrained('forms')`), `ServiceSchemaBuilder`, `ServiceStatusManager` | Menonaktifkan `EXT_DYNAMIC_FORMS_ENABLED=false` sambil menyalakan `EXT_SERVICE_CATALOG_ENABLED=true` menyebabkan **gagal migrasi** karena tabel `forms` tidak ada. |
| **`Platform\Audit\AuditableModel` -> `Models\DinamisForm\FormAnswer`** | **Upward Boundary Violation** | `app/Platform/Audit/AuditableModel.php:7` | Core Audit merujuk langsung ke model ekstensi; melanggar `NFR-MAIN-001`. |
| **`DynamicForms` -> `WorkflowState` (Phantom)** | **Dangling Reference** | `app/Livewire/Extensions/DynamicForms/FormSubmissions.php:10,396-404` | Jika tabel `workflow_states` dibuat manual tanpa class `WorkflowState`, halaman submissions langsung **fatal error**. |
| **`Platform\Iam\*` <-> `Models\Iam\*`** | **Circular Namespace Dependency** | `app/Platform/Iam/Role.php`, `Permission.php`, `IamPermissionGroup.php` vs `app/Models/Iam/*` | Mempersulit penghapusan shim legacy karena kelas kanonis masih mengimpor subclass shim-nya. |
| **`DashboardService` -> `Shetabit\Visitor\Models\Visit`** | **Stale Legacy Coupling** | `app/Services/DashboardService.php:17,68,658,1017` | Membaca tabel kompatibilitas kosong sementara `VisitorAnalyticsExtension` menulis ke `web_analytics_visits`. |
| **`digital_signature` -> Core `users` table** | **Shared Table Ownership** | `users.signature_path`, `users.signature_updated_at` (`0001_01_01_000000`) | Kolom ekstensi berada di migrasi Core `users` (tidak terisolasi di migrasi ekstensi). |

---

## 4. Klasifikasi Core Platform vs. Optional Features

| Kategori | Modul | Rasional Arsitektur |
| :--- | :--- | :--- |
| **Wajib Core Platform** | Auth & Users, Unified IAM (RBAC + Feature Flags + Sudo), Unified Audit Ledger, Security Center & Crypto, Typed Settings & Sidebar/UI Kit, Storage & Media Vault, Multi-Channel Notifications, Task Queue (Scheduler Task V.1.0), System Operations (Health, DB Monitor, Backup, Maintenance, Log Viewer) | Dibutuhkan oleh hampir seluruh aplikasi enterprise; menjadi fondasi lintas-domain yang tidak boleh dibangun ulang per proyek. |
| **Optional Platform Extensions (Sudah Tepat di `app/Extensions/`)** | `dynamic_forms`, `service_catalog` (wajib deklarasikan dependensi ke `dynamic_forms`), `workflow` (saat dibangun nanti), `import_export`, `campaigns`, `organization_scope`, `document_numbering`, `digital_signature`, `api_access_keys`, `visitor_analytics`, `short_urls` | Fitur kapabilitas bisnis/utilitas bernilai tinggi yang hanya diaktifkan sesuai kebutuhan proyek turunan via `EXT_*_ENABLED`. |
| **Kandidat Pindah / Dihapus dari Core** | `xdiego1st/laravel-mapku`, `GeocodeController`, `Api\DashboardController`, dead FPDF/AMANBG traits (`WithFPDF`, `ModalFilePreview`, `ModalSendMessageWA`), `shetabit/visitor` | Sisa proyek domain lama (SIDAK/AMANBG) yang tidak netral-merek dan menambah attack surface. |

---

## 5. Dokumen Terkait
- [System Architecture](system-architecture.md)
- [Modular Monolith Assessment](modular-monolith.md)
- [Module Catalog](../modules/module-catalog.md)
- [Technical Debt Register](../quality/technical-debt.md)
