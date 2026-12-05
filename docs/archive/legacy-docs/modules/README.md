# 📦 Modules — README

## Daftar Modul SURVEYOR

> **Versi**: 3.1.0 | **Tanggal**: 20 September 2026  
> **Update**: Penambahan modul 26–30 berdasarkan Rapat LLTT 14 September 2026 — Rebranding ke SELARAS Pekanbaru

---

## Module Map

```
┌───────────────────── SYSTEM MANAGEMENT MODULES ─────────────────────┐
│                                                                      │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐              │
│  │ 00. System   │  │ 01. Dashboard│  │ 02. Backup   │              │
│  │ Mgmt Center  │  │ (Enhanced)   │  │ Center       │              │
│  │ 🔲 Planned   │  │ 🔲 Planned   │  │ 🔲 Planned   │              │
│  │ Sprint 5.1   │  │ Sprint 5.1   │  │ Sprint 5.2   │              │
│  └──────────────┘  └──────────────┘  └──────────────┘              │
│                                                                      │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐              │
│  │ 03. Storage  │  │ 04. Health   │  │ 05. Database │              │
│  │ Center       │  │ Monitoring   │  │ Monitor      │              │
│  │ 🔲 Planned   │  │ 🔲 Planned   │  │ 🔲 Planned   │              │
│  │ Sprint 5.2   │  │ Sprint 5.1   │  │ Sprint 5.1   │              │
│  └──────────────┘  └──────────────┘  └──────────────┘              │
│                                                                      │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐              │
│  │ 06. Queue    │  │ 07. Scheduler│  │ 08. Notif    │              │
│  │ Monitor      │  │ Monitor      │  │ Center       │              │
│  │ 🔲 Planned   │  │ 🔲 Planned   │  │ 🔲 Planned   │              │
│  │ Sprint 5.3   │  │ Sprint 5.3   │  │ Sprint 5.4   │              │
│  └──────────────┘  └──────────────┘  └──────────────┘              │
│                                                                      │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐              │
│  │ 09. Security │  │ 10. Audit    │  │ 11. Maint    │              │
│  │ Center       │  │ Trail        │  │ Center       │              │
│  │ 🔲 Planned   │  │ 🔲 Planned   │  │ 🔲 Planned   │              │
│  │ Sprint 5.4   │  │ Sprint 5.4   │  │ Sprint 5.5   │              │
│  └──────────────┘  └──────────────┘  └──────────────┘              │
│                                                                      │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐              │
│  │ 12. System   │  │ 13. Visitor  │  │ 14. Device   │              │
│  │ Settings     │  │ Management   │  │ Management   │              │
│  │ 🔲 Planned   │  │ 🔲 Planned   │  │ 🔲 Planned   │              │
│  │ Sprint 5.5   │  │ Sprint 5.5   │  │ Sprint 5.5   │              │
│  └──────────────┘  └──────────────┘  └──────────────┘              │
│                                                                      │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐              │
│  │ 15. Access   │  │ 16. Advanced │  │ 17. IAM      │              │
│  │ Key          │  │ Audit Trail  │  │ Center       │              │
│  │ 🔲 Planned   │  │ 📝 Draft     │  │ 📝 Draft     │              │
│  │ Sprint 5.5   │  │ Sprint 6.1   │  │ Sprint 6.2   │              │
│  └──────────────┘  └──────────────┘  └──────────────┘              │
│                                                                      │
└─────────────────────────────────────────────────────────────────────┘
```

---

## Module Index

| No | Module | Priority | Sprint | Effort | Access |
|----|--------|----------|--------|--------|--------|
| 00 | [System Management Center](./00-system-management-center/) | P0 | 5.1 | 5d | SUPER-ADMIN |
| 01 | [Dashboard Enhanced](./01-dashboard/) | P1 | 5.1 | 3d | ALL (scoped) |
| 02 | [Backup Center](./02-backup-center/) | P0 | 5.2 | 8d | SUPER-ADMIN, ADMIN (view) |
| 03 | [Storage Center](./03-storage-center/) | P1 | 5.2 | 5d | SUPER-ADMIN |
| 04 | [Health Monitoring](./04-health-monitoring/) | P0 | 5.1 | 5d | SUPER-ADMIN, ADMIN (view) |
| 05 | [Database Monitor](./05-database-monitor/) | P0 | 5.1 | 3d | SUPER-ADMIN |
| 06 | [Queue Monitor](./06-queue-monitor/) | P0 | 5.3 | 5d | SUPER-ADMIN, ADMIN (view) |
| 07 | [Scheduler Monitor](./07-scheduler-monitor/) | P1 | 5.3 | 3d | SUPER-ADMIN |
| 08 | [Notification Center](./08-notification-center/) | P1 | 5.4 | 5d | ALL (scoped) |
| 09 | [Security Center](./09-security-center/) | P0 | 5.4 | 8d | SUPER-ADMIN |
| 10 | [Audit Trail](./10-audit-trail/) | P0 | 5.4 | 8d | SUPER-ADMIN, ADMIN (view) |
| 11 | [Maintenance Center](./11-maintenance-center/) | P1 | 5.5 | 5d | SUPER-ADMIN |
| 12 | [System Settings](./12-system-setting/) | P1 | 5.5 | 5d | SUPER-ADMIN |
| 13 | [Visitor Management](./13-visitor-management/) | P2 | 5.5 | 3d | SUPER-ADMIN |
| 14 | [Device Management](./14-device-management/) | P2 | 5.5 | 3d | ALL (own devices) |
| 15 | ~~Access Key~~ *(Dihapus)* | - | - | - | - |
| 16 | [Advanced Audit Trail](./16-advanced-audit-trail/) | P0 | 6.1 | 12d | SUPER-ADMIN, ADMIN (view) |
| 17 | [IAM Center](./17-identity-access-management/) | P0 | 6.2 | 25d | SUPER-ADMIN |
| 18 | [Cloud Storage Management](./18-cloud-storage-management/) | P1 | 6.2 | 8d | SUPER-ADMIN |
| 19 | [Dynamic Form Engine & Service Catalog](./19-dynamic-form/) | P0 | 6.3 | 20d | SUPER-ADMIN, ADMIN, USER |
| 20 | [FAQ Management](./20-faq/) | P2 | 6.2 | 3d | SUPER-ADMIN, ALL (view) |
| 21 | [Legal Pages](./21-legal-pages/) | P2 | 6.2 | 2d | SUPER-ADMIN, ALL (view) |
| 22 | [User Detail Profiling](./22-user-detail/) | P1 | 6.3 | 4d | SUPER-ADMIN, ADMIN |
| 23 | [Public Page Landing](./23-public-page/) | P2 | 6.3 | 5d | PUBLIC (Guest) |
| 24 | [Public Content Management](./24-public-content-management/) | P1 | 6.4 | 10d | SUPER-ADMIN, Admin UPT PAL, Kepala UPT PAL |
| 25 | [Storage Center Enterprise](./25-storage-center/) | P1 | 7.1 – 7.2 | 12d | SUPER-ADMIN |
| **26** | [**App Rebranding → SELARAS**](./26-app-rebranding/) | **P0** | **7.1** | **2d** | **SUPER-ADMIN** |
| **27** | [**Public Mitra Sanitasi & LT3**](./27-public-mitra-sanitasi/) | **P1** | **7.2** | **5d** | **PUBLIC, Admin UPT PAL** |
| **28** | [**Sistem Berlangganan Layanan**](./28-subscription-system/) | **P1** | **7.3–7.5** | **15d** | **Pelanggan, Admin UPT PAL, Kepala UPT PAL** |
| **29** | [**Peningkatan Operator & Kepala UPT**](./29-operator-armada-enhancement/) | **P1** | **7.4–7.6** | **10d** | **Operator, Kepala UPT PAL, Admin UPT PAL** |
| **30** | [**Realtime Notification System**](./30-realtime-notification/) | **P1** | **7.5–7.7** | **8d** | **ALL (role-scoped)** |
| **31** | [**Dynamic Form Auto-Fill (Dev Local)**](./31-dynamic-form-autofill/) | **P1** | **7.8** | **3d** | **DEVELOPER, TESTER (Local Env Only)** |
| **32** | [**Pembuangan IPAL & Penyempurnaan Layanan**](./32-layanan-pembuangan-ipal-dan-penyempurnaan-layanan/PRD.md) | **P0** | **8.1–8.3** | **14d** | **Masyarakat, Truk Swasta, Operator IPAL, Admin & Kepala UPT** |
| **33** | [**Optimalisasi Performa Booking (Frontend-First)**](./33-optimalisasi-performa-booking-frontend-dan-penyempurnaan-layanan/PRD.md) | **P0** | **9.1–9.2** | **5d** | **Calon Pelanggan / Publik, Tim Dev, UPT PAL** |
| **34** | [**Penyesuaian Tarif & Klasifikasi Perda 1/2024**](./34-penyesuaian-tarif-dan-klasifikasi-layanan-perda-1-2024/PRD.md) | **P0** | **9.3** | **4d** | **Publik, Operator, Kasir, Admin UPT PAL** |
| **35** | [**Overhaul Dinamis Form Booking Frontend**](./35-overhaul-mekanisme-dinamis-form-booking-frontend/PRD.md) | **P0** | **9.4** | **3d** | **Publik, Tim Dev Frontend** |
| **36** | [**Pusat Informasi Layanan Publik**](./36-public-service-information/PRD.md) | **P1** | **9.5** | **5d** | **Publik, Admin Konten** |
| **37** | [**Unifikasi Audit Log (IAM) & Audit Trail (System)**](./37-unifikasi-audit-log-dan-audit-trail/PRD.md) | **P0** | **9.6** | **3d** | **SUPER-ADMIN, IAM Security Officer** |
| **38** | [**Universal Schema-Driven Auto-Fill (Starter Kit)**](./38-universal-schema-driven-dynamic-form-autofill/PRD.md) | **P0** | **10.1** | **4d** | **DEVELOPER, QA, ARCHITECT (Local Env Only)** |
| **39** | [**Manajemen Pengguna: Role Visibility & Hierarchical Scoping**](./39-manajemen-pengguna-role-visibility-scoping/PRD.md) | **P0** | **10.2** | **3d** | **SUPER-ADMIN, Kepala UPT PAL, Admin UPT PAL** |
| **40** | [**Sidebar Submenu Toggle: Expand All / Collapse All**](./40-sidebar-expand-all-submenu-toggle/PRD.md) | **P1** | **10.3** | **2d** | **ALL (Admin Dashboard Users)** |
| **41** | [**Advanced Multi-Layer GIS Live Tracking (Armada, Pelanggan & JDL Zona 2)**](./41-map-livetracking-advanced-gis-pipeline/PRD.md) | **P0** | **10.4** | **5d** | **SUPER-ADMIN, Kepala UPT PAL, Admin UPT PAL** |
| **42** | [**Alur Penundaan Lapangan (Pending) & Pembatalan Otomatis Armada**](./42-operator-submission-pending-cancellation-workflow/PRD.md) | **P1** | **10.5** | **4d** | **Operator, USER (Pelanggan), Admin UPT PAL, Kepala UPT PAL** |
| **43** | [**Perombakan Seeder Formulir & Survei Sumber Informasi Pasca-Submit**](./43-post-submission-source-survey-and-form-seeder-overhaul/PRD.md) | **P1** | **11.0** | **3d** | **USER (Pelanggan Pemohon), Admin UPT PAL, SUPER-ADMIN** |
| **44** | [**Admin WhatsApp Template Management**](./44-admin-whatsapp-template-management/PRD.md) | **P1** | **11.1** | **4d** | **SUPER-ADMIN, Admin UPT PAL** |
| **46** | [**Custom Penomoran Surat & Arsip Dokumen**](./46-custom-penomoran-surat-dan-arsip-dokumen/PRD.md) | **P0** | **11.2** | **5d** | **SUPER-ADMIN, Tata Usaha, Kepala UPT PAL** |
| **47** | [**Desain Login System Interaktif**](./47-design-login-system-interaktif/PRD.md) | **P1** | **11.3** | **3d** | **ALL (Public & Authenticated Users)** |
| **48** | [**Migrasi & Penerapan Content Security Policy (CSP) Aman**](./48-content-security-policy-csp-safe-migration/PRD.md) | **P0** | **11.4** | **7d** | **SUPER-ADMIN, Technical Architect, Security Officer** |

---

## Implementation Pattern

Setiap modul **WAJIB** mengikuti pola berikut:

### 1. Component Pattern

```php
// Menggunakan trait standar
use WithCustomPagination, WithTableFilter;

// Implementasi interface filter
protected function filterDefinitions(): array { ... }
public function filterFields(): array { ... }
```

### 2. Table UI Pattern

Gunakan template dari `TableUserList` sebagai referensi UI:
- Header dengan search bar dan action buttons
- Filter panel (reusable component)
- Table body dengan sorting, pagination
- Bulk actions
- Responsive design

### 3. File Structure per Module

```
docs/modules/XX-module-name/
├── README.md          # Overview dan quick links
├── PRD.md             # Product Requirements
├── DATABASE.md        # Schema & migrations
├── UI.md              # Wireframes & mockups
├── API.md             # API endpoints (if any)
├── IMPLEMENTATION.md  # Technical implementation guide
├── TESTING.md         # Test strategy & cases
├── ACCEPTANCE.md      # Acceptance criteria
└── CHANGELOG.md       # Version history
```

### 4. Sidebar Integration

Setiap modul baru HARUS ditambahkan ke `config/sidebar.php` dengan:
- Icon dari NioIcon library
- `min_role_level` yang sesuai
- Optional: `desc` dan `desc_color`
- Optional: `counter` untuk badge angka

### 5. Route Convention

```
Route prefix: /system/{module-name}
Route name:   system.{module-name}
Middleware:    ['auth:sanctum', 'role:SUPER-ADMIN']
```
