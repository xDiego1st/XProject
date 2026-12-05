# Modules Documentation — Katalog & Dossier Modul xProject

Direktori ini mendokumentasikan seluruh modul aktual di dalam **xProject (`ProjectStarter v2.0`)**, dipisahkan secara tegas antara **Core Platform Subsystems** (`app/Platform/*` yang selalu aktif) dan **Configurable Extensions** (`app/Extensions/*` yang dikendalikan 2-lapis oleh `config/platform.php` dan `iam_feature_flags`), serta dokumentasi forensik untuk ekstensi phantom `workflow`.

> **Catatan Ruang Modul Bisnis (`app/Modules/`):** Direktori `app/Modules/` saat ini bersih (hanya `.gitkeep`) dan diperuntukkan bagi modul bisnis spesifik aplikasi turunan. Lihat panduan pembuatannya di [Module Development Guide](../development/module-development.md).

---

## Ringkasan Cepat

- **[Complete Module Catalog (22 Modul & Surface)](module-catalog.md)** — Tabel induk tanggung jawab, rute, service, model, tabel, permission, dependensi, dan status implementasi.

### A. Core Platform Subsystems (10 Dossier)
1. [Core Auth & Users](core-auth-and-users/README.md)
2. [Core IAM (Identity & Access Management)](core-iam/README.md) & [Permissions & Policies Matrix](core-iam/permissions.md)
3. [Core Audit Ledger](core-audit-ledger/README.md)
4. [Core Security Center & Field Encryption](core-security-center/README.md)
5. [Core System Operations (Health, DB Monitor, Backup, Maintenance, Logs)](core-system-operations/README.md)
6. [Core Task Queue (Scheduler Task V.1.0)](core-task-queue/README.md)
7. [Core Storage & Media Vault](core-storage-media/README.md)
8. [Core Notifications](core-notifications/README.md)
9. [Core Settings, Sidebar & Dual-Theme UI Kit](core-settings-and-ui/README.md)
10. [Smart Navigation Confirmation](smart-navigation-confirmation/README.md)

### B. Configurable Platform Extensions (10 Aktif + 1 Phantom)
1. [Dynamic Forms (`dynamic_forms`)](ext-dynamic-forms/README.md)
2. [Workflow (`workflow` — Phantom / Belum Diimplementasikan)](ext-workflow/README.md)
3. [Service Catalog (`service_catalog`)](ext-service-catalog/README.md)
4. [Import / Export (`import_export`)](ext-import-export/README.md)
5. [Notification Campaigns (`campaigns`)](ext-campaigns/README.md)
6. [Organization Scope (`organization_scope`)](ext-organization-scope/README.md)
7. [Document Numbering (`document_numbering`)](ext-document-numbering/README.md)
8. [Digital Signature (`digital_signature`)](ext-digital-signature/README.md)
9. [API Access Keys (`api_access_keys`)](ext-api-access-keys/README.md)
10. [Visitor Analytics & Short URLs (`visitor_analytics`, `short_urls`)](ext-visitor-and-short-url/README.md)

---

## Dokumen Terkait
- [Module Architecture (2-Tier Control & 16 Contracts)](../architecture/module-architecture.md)
- [Dependency Map](../architecture/dependency-map.md)
- [Master Feature Registry](../features/feature-inventory.md)
