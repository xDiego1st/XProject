# 04 — Stakeholders

## Pemangku Kepentingan & RACI Matrix

> **Versi**: 2.0.0 | **Tanggal**: 26 Juni 2026

---

## 1. Stakeholder Map

```
┌──────────────────────────────────────────────────────────────┐
│                    STAKEHOLDER MAP                           │
├──────────────────────────────────────────────────────────────┤
│                                                               │
│                    ┌────────────────┐                        │
│                    │   WALIKOTA     │                        │
│                    │   PEKANBARU    │ ◄── Strategic Sponsor  │
│                    └───────┬────────┘                        │
│                            │                                 │
│              ┌─────────────┼─────────────┐                  │
│              │             │             │                   │
│      ┌───────┴───────┐    │    ┌────────┴────────┐          │
│      │  DISKOMINFO   │    │    │ DINAS TERKAIT   │          │
│      │ Product Owner │    │    │ (Dukcapil, dll) │          │
│      └───────┬───────┘    │    └────────┬────────┘          │
│              │            │             │                    │
│      ┌───────┴───────┐    │    ┌────────┴────────┐          │
│      │  TIM IT       │    │    │  BAPPEDA        │          │
│      │  Development  │    │    │  Data Consumer  │          │
│      └───────┬───────┘    │    └─────────────────┘          │
│              │            │                                  │
│    ┌─────────┼────────────┼───────────────┐                 │
│    │         │            │               │                  │
│  ┌─┴───┐ ┌──┴──┐   ┌────┴────┐   ┌─────┴─────┐           │
│  │Camat│ │Lurah│   │Admin RT/│   │ Petugas   │           │
│  │(15) │ │(83) │   │RW       │   │ Survey    │           │
│  └─────┘ └─────┘   └─────────┘   │ (200+)    │           │
│                                    └───────────┘            │
│                                                               │
│                    ┌────────────────┐                        │
│                    │    WARGA       │                        │
│                    │  PEKANBARU     │ ◄── Data Subject       │
│                    └────────────────┘                        │
│                                                               │
└──────────────────────────────────────────────────────────────┘
```

---

## 2. Stakeholder Detail

### 2.1 Tier 1 — Decision Makers (Pengambil Keputusan)

| Stakeholder | Jabatan | Role dalam Sistem | Kepentingan | Pengaruh |
|-------------|---------|-------------------|-------------|----------|
| Walikota Pekanbaru | Kepala Daerah | Strategic Sponsor | ⭐⭐⭐⭐⭐ | ⭐⭐⭐⭐⭐ |
| Kepala Diskominfo | Kepala Dinas | Product Owner | ⭐⭐⭐⭐⭐ | ⭐⭐⭐⭐⭐ |
| Sekretaris Daerah | Sekda | Executive Sponsor | ⭐⭐⭐⭐ | ⭐⭐⭐⭐⭐ |

### 2.2 Tier 2 — Direct Users (Pengguna Langsung)

| Stakeholder | Jumlah | Role Sistem | Level | Akses | Kepentingan |
|-------------|--------|-------------|-------|-------|-------------|
| SUPER-ADMIN | 1-2 | `SUPER-ADMIN` | 8 | Full access semua modul | ⭐⭐⭐⭐⭐ |
| ADMIN | 2-3 | `ADMIN` | 7 | Manajemen data & user | ⭐⭐⭐⭐⭐ |
| Admin Kecamatan | 15 | `ADMIN-KECAMATAN` | 5 | Data per kecamatan | ⭐⭐⭐⭐ |
| Admin Kelurahan | 83 | `ADMIN-KELURAHAN` | 4 | Data per kelurahan | ⭐⭐⭐⭐ |
| Admin RW | ~500 | `ADMIN-RW` | 3 | Data per RW | ⭐⭐⭐ |
| Admin RT | ~2000 | `ADMIN-RT` | 2 | Data per RT | ⭐⭐⭐ |
| Petugas Survey | 200+ | `USER` | 1 | Input survey & view own data | ⭐⭐⭐⭐ |

### 2.3 Tier 3 — Indirect Stakeholders

| Stakeholder | Peran | Kepentingan |
|-------------|-------|-------------|
| Dinas Kependudukan | Data consumer, verifikasi silang | ⭐⭐⭐⭐ |
| BAPPEDA | Perencanaan pembangunan berbasis data | ⭐⭐⭐⭐ |
| Dinas Sosial | Identifikasi penerima bantuan | ⭐⭐⭐⭐ |
| BPS Kota | Validasi data statistik | ⭐⭐⭐ |
| Warga Pekanbaru | Data subject (yang datanya dikelola) | ⭐⭐⭐⭐⭐ |
| Auditor (BPK/Inspektorat) | Audit compliance dan data integrity | ⭐⭐⭐⭐ |

---

## 3. RACI Matrix

### 3.1 Core Operations

| Aktivitas | Walikota | Diskominfo | SUPER-ADMIN | ADMIN | Admin Kec | Admin Kel | Petugas | Tim IT |
|-----------|----------|------------|-------------|-------|-----------|-----------|---------|--------|
| Kebijakan strategis | **A** | **R** | I | I | I | I | I | I |
| Requirement approval | I | **A** | **R** | C | C | I | I | **R** |
| System configuration | I | **A** | **R** | C | I | I | I | **R** |
| User management | I | **A** | **R** | **R** | C | I | I | C |
| Input survey data | I | I | I | I | C | C | **R** | I |
| Verifikasi kelurahan | I | I | I | I | C | **R** | I | I |
| Verifikasi kecamatan | I | I | I | I | **R** | I | I | I |
| Monitoring system | I | **A** | **R** | C | I | I | I | **R** |
| Backup & recovery | I | **A** | **R** | I | I | I | I | **R** |
| Security management | I | **A** | **R** | I | I | I | I | **R** |
| Audit & compliance | C | **A** | **R** | C | I | I | I | **R** |

> **R** = Responsible, **A** = Accountable, **C** = Consulted, **I** = Informed

### 3.2 System Management (Phase 5)

| Module | SUPER-ADMIN | ADMIN | Admin Kec | Admin Kel | Petugas |
|--------|-------------|-------|-----------|-----------|---------|
| System Management Center | **Full Access** | View Only | ❌ | ❌ | ❌ |
| Backup Center | **Full Access** | View Status | ❌ | ❌ | ❌ |
| Storage Center | **Full Access** | View Only | ❌ | ❌ | ❌ |
| Health Monitoring | **Full Access** | View Only | ❌ | ❌ | ❌ |
| Database Monitor | **Full Access** | ❌ | ❌ | ❌ | ❌ |
| Queue Monitor | **Full Access** | View Only | ❌ | ❌ | ❌ |
| Scheduler Monitor | **Full Access** | View Only | ❌ | ❌ | ❌ |
| Notification Center | **Full Access** | **Config Access** | View | View | View Own |
| Security Center | **Full Access** | View Only | ❌ | ❌ | ❌ |
| Audit Trail | **Full Access** | View (filtered) | ❌ | ❌ | ❌ |
| Maintenance Center | **Full Access** | ❌ | ❌ | ❌ | ❌ |
| System Settings | **Full Access** | View Only | ❌ | ❌ | ❌ |
| Visitor Management | **Full Access** | View Only | ❌ | ❌ | ❌ |
| Device Management | **Full Access** | View Own | View Own | View Own | View Own |
| Access Key | **Full Access** | Manage Own | ❌ | ❌ | ❌ |

---

## 4. Communication Plan

### 4.1 Regular Communication

| Jenis | Frekuensi | Peserta | Media | Tujuan |
|-------|-----------|---------|-------|--------|
| Status Report | Mingguan | Diskominfo, Tim IT | Email/WA Group | Progress update |
| System Health Report | Harian | SUPER-ADMIN | Auto-generated email | Monitoring |
| Sprint Review | 2 Minggu | Tim IT, Diskominfo | Meeting | Demo & feedback |
| Stakeholder Update | Bulanan | Semua Tier 1-2 | Presentasi | Overview progress |
| Incident Report | Ad-hoc | Tim IT, SUPER-ADMIN | Email + WA | Incident response |

### 4.2 Escalation Path

```
Level 1: Petugas → Admin Kelurahan (masalah operasional)
Level 2: Admin Kelurahan → Admin Kecamatan (masalah data)
Level 3: Admin Kecamatan → ADMIN/SUPER-ADMIN (masalah sistem)
Level 4: SUPER-ADMIN → Tim IT (masalah teknis)
Level 5: Tim IT → Diskominfo (masalah critical/policy)
Level 6: Diskominfo → Walikota (masalah strategis/darurat)
```

---

## 5. Training Plan

| Level | Target | Materi | Durasi | Frekuensi |
|-------|--------|--------|--------|-----------|
| Basic | Petugas Survey | Input data, upload foto, navigasi | 4 jam | Per batch baru |
| Intermediate | Admin Kelurahan/Kecamatan | Verifikasi, export, filter | 8 jam | Per batch baru |
| Advanced | ADMIN, SUPER-ADMIN | System management, backup, security | 16 jam | Per release |
| Technical | Tim IT | Infrastructure, DR, deployment | 24 jam | Per quarter |

---

## 6. Feedback Channels

| Channel | Untuk | Response Time |
|---------|-------|---------------|
| WhatsApp Group (per kecamatan) | Masalah operasional | ≤ 2 jam |
| Email helpdesk | Bug report, feature request | ≤ 24 jam |
| In-app Notification | System alerts | Real-time |
| Form feedback in-system | User satisfaction | Bulanan review |
| Meeting langsung | Issue critical | Segera |

---

> 📌 **Daftar stakeholder diperbarui setiap kali ada perubahan organisasi.**
