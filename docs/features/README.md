# Feature Registry — Panduan & Konvensi Feature ID

Direktori ini menyimpan **Master Feature & Module Registry** sebagai referensi permanen kemampuan aktual **xProject**, sehingga tim pengembang berikutnya tidak perlu mengaudit ulang seluruh repositori untuk mengetahui status sebuah fitur.

---

## 1. Konvensi Identifier Stabil (`Feature ID`)

| Prefiks Domain | Cakupan |
| :--- | :--- |
| `CORE-AUTH-###` | Autentikasi Web/API, OTP, 2FA, Registrasi, Verifikasi Email, Captcha |
| `CORE-USER-###` | Profil Pengguna, Onboarding, Manajemen User Web & API |
| `CORE-IAM-###` | RBAC Matrix, Role, Permission, Override, Feature Flags, Access Request, Simulator, Security Policy |
| `CORE-AUDIT-###` | Unified Audit Ledger, Integritas HMAC, Arsip, `AuditableModel`, Legacy Viewer |
| `CORE-SEC-###` | IP Firewall, Security Center, Devices/Sessions, CSP Nonce, Enkripsi Field, URL Safety |
| `CORE-SYS-###` | Health Probes, Database Monitor, Backup & CLI Restore, Maintenance, Log Viewer |
| `CORE-TASK-###` | Scheduler Task V.1.0, Queue Monitor, Scheduler Monitor & Allowlist |
| `CORE-STOR-###` | Media Vault, Cloud Storage 3-Provider, Storage Center & Quarantine |
| `CORE-NOTIF-###` | Notification Orchestrator, Inbox & Preferensi, REST API Notifications |
| `CORE-SET-###` | Web Settings & Branding, Sidebar & Smart Nav, Adaptive Dashboard, Error Catalog |
| `EXT-<MOD>-###` | 10 Ekstensi Terdaftar (`DFORM`, `SCAT`, `IMPEXP`, `CAMP`, `ORG`, `DOCNUM`, `DSIG`, `APIKEY`, `VIS`, `SHORT`) + 1 Phantom (`WF`) |
| `APP-API-###` | Permukaan Integrasi / Route Legacy Aplikasi |
| `DEV-PROV-###` | Perkakas Provisioning & Developer Experience (`platform:init`, `create-project.sh`) |

---

## 2. Definisi Status Implementasi (Konsisten di Seluruh Dokumentasi)

| Status | Makna Baku (Berbasis Bukti Kode) |
| :--- | :--- |
| **Implemented** | Fitur tersedia, terhubung end-to-end, dan implementasinya diverifikasi di source code. |
| **Partially Implemented** | Sebagian alur tersedia, namun masih terdapat celah fungsional, bug signifikan, otorisasi tak lengkap, atau belum terintegrasi penuh. |
| **UI Only** | Antarmuka tersedia, namun logika backend/persistensi belum lengkap. |
| **Backend Only** | Logika backend/endpoint tersedia, namun belum memiliki antarmuka admin/pengguna. |
| **Placeholder** | Hanya berupa kerangka, stub, atau paket terpasang tanpa integrasi. |
| **Deprecated** | Masih ditemukan di codebase tetapi sudah digantikan mekanisme baru. |
| **Broken** | Terdapat bukti langsung implementasi gagal berjalan (crash SQL, kelas tidak eksis, atau celah fatal yang mematahkan fungsi aman). |
| **Unverified** | Bukti statis belum cukup untuk menyimpulkan kondisi runtime. |
| **Not Implemented** | Kebutuhan/klaim yang dievaluasi belum memiliki implementasi aplikasi. |

---

## 3. Dokumen Utama
- **[Master Feature & Module Registry (66 Fitur Teraudit)](feature-inventory.md)**
- **[Audit Statistical Summary](../audit/feature-inventory.md)**
