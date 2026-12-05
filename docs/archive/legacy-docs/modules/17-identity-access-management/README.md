
# Identity & Access Management (IAM) Center — README

## Module 17: Identity & Access Management (IAM) Center

> **Status**: 📝 Draft / Concept | **Sprint**: 6.2
> **Priority**: P0 (Mission Critical) | **Effort**: 25 days

---

## Quick Links

| Dokumen | Deskripsi |
|---------|-----------|
| [PRD.md](./PRD.md) | Product Requirements Document — Dokumen utama kebutuhan produk |
| [DATABASE.md](./DATABASE.md) | Skema database, relasi, index, dan migration plan |
| [UI.md](./UI.md) | Desain antarmuka, wireframes, dan komponen UI |
| [IMPLEMENTATION.md](./IMPLEMENTATION.md) | Panduan implementasi teknis lengkap |
| [TESTING.md](./TESTING.md) | Strategi pengujian dan test cases |
| [ACCEPTANCE.md](./ACCEPTANCE.md) | Kriteria penerimaan yang terukur |
| [CHANGELOG.md](./CHANGELOG.md) | Log perubahan versi dokumentasi |

---

## Summary

**Identity & Access Management (IAM) Center** adalah module enterprise-grade untuk pengelolaan akses dan identitas secara terpusat. Module ini melampaui CRUD role dan permission biasa — ia menyediakan sistem kontrol akses berlapis yang mencakup role template, permission override per user (allow & deny), data scope restriction, feature flag, sidebar/menu/route access control, session management, dan audit trail lengkap.

Module ini dibangun di atas **Spatie Permission v6** sebagai engine dasar, namun menambahkan lapisan logika bisnis dan UI yang jauh lebih canggih untuk kebutuhan enterprise.

---

## Key Features

- 🎭 **Role Management** — Role sebagai template permission, bukan satu-satunya sumber izin
- 🔐 **Permission Management** — Grouping, hierarki, dan granular permission control
- 👤 **User Access Override** — Allow/deny permission spesifik per user di atas role
- 🗺️ **Data Scope Restriction** — Pembatasan akses berdasarkan wilayah atau unit kerja
- 🧭 **Access Control Matrix** — Sidebar, menu, route, action, dan button-level access
- 🚩 **Feature Flag** — Kontrol fitur on/off tanpa deployment
- 📊 **Effective Permission Preview** — Kalkulasi real-time hasil akhir semua layer permission
- 🔍 **Permission Simulator** — Simulasi "apa yang bisa dilakukan user X?"
- ⚖️ **Role Comparison** — Bandingkan dua role secara side-by-side
- 📋 **Session Management** — Monitor dan kelola sesi aktif
- 📜 **Login History** — Riwayat login lengkap dengan IP, device, dan geo
- ✅ **Access Request & Approval** — Workflow permintaan dan persetujuan akses
- 🔒 **IAM Audit Log** — Jejak audit untuk seluruh perubahan akses
- ⚙️ **IAM Settings** — Konfigurasi global module IAM

---

## Dependencies

| Dependency | Versi | Keterangan |
|-----------|-------|------------|
| `spatie/laravel-permission` | ^6.24 | Engine dasar role & permission |
| Module 09 — Security Center | - | Integrasi login monitoring |
| Module 10 — Audit Trail | - | Integrasi audit logging dasar |
| Module 16 — Advanced Audit Trail | - | Integrasi audit logging lanjut |
| Module 08 — Notification Center | - | Integrasi notifikasi akses |

---

## Access Control

| Role | Level | Akses |
|------|-------|-------|
| **SUPER-ADMIN** | 8 | Full access — semua fitur IAM tanpa batasan |
| **ADMIN** | 6 | Read-only pada role/permission list, manage user override terbatas |
| **Others** | < 6 | No access (403 Forbidden) |

---

## Architecture Overview

```
┌─────────────────────────────────────────────────────────┐
│              IAM CENTER (Module 17)                      │
├─────────────────────────────────────────────────────────┤
│                                                          │
│  ┌─────────────────────────────────────────────────┐    │
│  │          UI Layer (Livewire Components)           │    │
│  │  Dashboard │ Roles │ Permissions │ Overrides     │    │
│  │  Simulator │ Matrix │ Sessions │ Audit           │    │
│  └──────────────────┬──────────────────────────────┘    │
│                     │                                    │
│  ┌──────────────────▼──────────────────────────────┐    │
│  │          Service Layer (IAM Services)             │    │
│  │  EffectivePermission │ AccessResolver │ Scope     │    │
│  │  FeatureFlag │ SessionManager │ AuditLogger       │    │
│  └──────────────────┬──────────────────────────────┘    │
│                     │                                    │
│  ┌──────────────────▼──────────────────────────────┐    │
│  │        Data Layer (Spatie + Custom Models)         │    │
│  │  Spatie Roles │ Spatie Permissions │ Overrides    │    │
│  │  DataScopes │ FeatureFlags │ AccessRequests       │    │
│  └─────────────────────────────────────────────────┘    │
│                                                          │
└─────────────────────────────────────────────────────────┘
```
