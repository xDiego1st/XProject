# PRD — ProjectStarter Platform Core Modernization & SIDAK Feature Extraction

**Versi Dokumen:** `1.0.0`  
**Fase Pekerjaan:** Analysis, Reverse Engineering, Target Architecture & Enterprise PRD (Zero Code Modification)  
**Target Platform:** Laravel 13.x · PHP 8.3–8.5 · Livewire 4.x · PostgreSQL (Primary) & MySQL/SQLite (Compatible)  
**Lokasi Baseline Audit:**
- `ProjectStarter` (`/Users/rasyidabdulhalim/Herd/ProjectStarter` & Workspace Aktif `/Users/rasyidabdulhalim/Herd/XProject`)
- `SIDAK` Production Reference (`/Users/rasyidabdulhalim/Herd/SIDAK` — *100% Read-Only Audit*)

---

## 1. Tujuan Paket Dokumentasi PRD Ini

Paket dokumentasi ini merupakan **cetak biru rekayasa perangkat lunak tingkat enterprise (*implementation-ready blueprint*)** untuk memodernisasi **ProjectStarter** menjadi **Reusable Enterprise Application Platform Foundation**.

Seluruh isi dokumen disusun berdasarkan kondisi kode sumber aktual yang ditemukan melalui *reverse engineering* menyeluruh—bukan asumsi—sehingga dapat langsung diserahkan kepada **AI Engineering Agent** maupun tim pengembang manusia sebagai pedoman eksekusi bertahap dari **Phase 0 hingga Phase 8**.

---

## 2. Peta Navigasi Dokumen PRD

| No | Berkas Dokumen | Fokus & Isi Utama |
|:---:|---|---|
| **01** | [01-executive-summary.md](./01-executive-summary.md) | Visi platform, evolusi historis repositori, temuan kunci audit, ringkasan klasifikasi, dan keputusan strategis arsitektur. |
| **02** | [02-repository-audit.md](./02-repository-audit.md) | Audit mendalam kode sumber `ProjectStarter` & `SIDAK`, daftar bug/celah keamanan aktual (`AUD-SEC-01`..`11`), residu legacy, serta analisis ketergantungan aset pembersihan *Public Website*. |
| **03** | [03-feature-inventory.md](./03-feature-inventory.md) | Inventarisasi lengkap **42 fitur** (`FEAT-001` s/d `FEAT-042`) mencakup model, tabel, rute, service, kelemahan aktual, coupling SIDAK, dan arah refactoring. |
| **04** | [04-feature-classification.md](./04-feature-classification.md) | Klasifikasi tiga tingkat (**17 Generic Core**, **11 Configurable Extensions**, **14 Excluded Domain/Legacy**) beserta matriks evaluasi 7 dimensi modul tambahan. |
| **05** | [05-dependency-mapping.md](./05-dependency-mapping.md) | Analisis *circular coupling* saat ini vs *Directed Acyclic Graph (DAG)* target 4-lapisan dan aturan *Inversion of Control*. |
| **06** | [06-product-requirements.md](./06-product-requirements.md) | Spesifikasi **68 Functional Requirements** (`FR-CLN`, `FR-AUT`, `FR-IAM`, `FR-SYS`, `FR-SEC`, `FR-STO`, `FR-ACT`, `FR-FRM`, `FR-NOT`, `FR-EXT`) lengkap dengan *User Stories*, aturan bisnis, dan kriteria uji *Given/When/Then*. |
| **07** | [07-system-architecture.md](./07-system-architecture.md) | Arsitektur *Domain-Separated Modular Monolith*, kontrak modul, pemisahan lapisan presentasi, arsitektur API/Event/Queue, dan Provisioning CLI v2. |
| **08** | [08-database-architecture.md](./08-database-architecture.md) | Rancangan skema basis data target, Mermaid ERD lengkap 8 domain inti, strategi *Form Schema Versioning*, partisi *Audit Ledger*, dan strategi migrasi bersih lintas-DB. |
| **09** | [09-ui-ux-requirements.md](./09-ui-ux-requirements.md) | Spesifikasi **12 UI/UX Requirements** (`UI-001`..`UI-012`), *Brand-Neutral Design System*, *Dual-Theme 5 Quad-Ancestor*, *Progressive Shimmer*, standar tabel modular, dan *wireframe* konseptual 9 layar utama. |
| **10** | [10-security-requirements.md](./10-security-requirements.md) | Arsitektur keamanan aplikasi & **28 Non-Functional Requirements** (`NFR-SEC`, `NFR-PERF`, `NFR-REL`, `NFR-SCAL`, `NFR-MAIN`, `NFR-OBS`) beserta remediasi celah `P0`/`P1`. |
| **11** | [11-testing-strategy.md](./11-testing-strategy.md) | Strategi pengujian menyeluruh, **12 Testing Requirements** (`TEST-001`..`TEST-012`), protokol keamanan akun pengujian, *Fresh Installation Test*, dan matriks regresi. |
| **12** | [12-migration-strategy.md](./12-migration-strategy.md) | Strategi ekstraksi satu arah dari `SIDAK` ke `ProjectStarter` (tanpa menyentuh `SIDAK`) serta **End-to-End Traceability Matrix** lengkap untuk ke-42 fitur. |
| **13** | [13-implementation-roadmap.md](./13-implementation-roadmap.md) | Peta jalan implementasi **9 Fase (`Phase 0` – `Phase 8`)** yang telah diurutkan ulang berdasarkan dependensi teknis hasil audit. |
| **14** | [14-risk-assessment.md](./14-risk-assessment.md) | Analisis dan matriks mitigasi **20 risiko teknis & arsitektural** (`RSK-001`..`RSK-020`), khususnya penghapusan CSS/JS bersama dan regresi autentikasi. |
| **15** | [15-acceptance-criteria.md](./15-acceptance-criteria.md) | Kriteria penerimaan tingkat platform (*Release Gate*), daftar periksa verifikasi bebas kontaminasi domain, *Proposed Decisions*, dan *Open Questions*. |

---

## 3. Taksonomi Penomoran Requirement (`120` Formal Requirements)

| Kode Prefix | Domain / Kategori | Rentang ID | Jumlah | Dokumen Lokasi |
|---|---|---|:---:|---|
| `FR-CLN-*` | Public Website Cleanup & Legacy Purge | `FR-CLN-001` – `FR-CLN-006` | 6 | `06-product-requirements.md` |
| `FR-AUT-*` | Authentication, Session & OTP Recovery | `FR-AUT-001` – `FR-AUT-006` | 6 | `06-product-requirements.md` |
| `FR-IAM-*` | Neutral User, RBAC & Unified IAM Center | `FR-IAM-001` – `FR-IAM-008` | 8 | `06-product-requirements.md` |
| `FR-SYS-*` | System Center, DB Monitor, Queue & Backup | `FR-SYS-001` – `FR-SYS-009` | 9 | `06-product-requirements.md` |
| `FR-SEC-*` | Security Center, Firewall, CSP & Field Crypto | `FR-SEC-001` – `FR-SEC-007` | 7 | `06-product-requirements.md` |
| `FR-STO-*` | Cloud Storage Center & Private Media Vault | `FR-STO-001` – `FR-STO-007` | 7 | `06-product-requirements.md` |
| `FR-ACT-*` | Unified User Activity & Audit Ledger | `FR-ACT-001` – `FR-ACT-006` | 6 | `06-product-requirements.md` |
| `FR-FRM-*` | Dynamic Form Engine v2 & Workflow Engine | `FR-FRM-001` – `FR-FRM-009` | 9 | `06-product-requirements.md` |
| `FR-NOT-*` | Multi-Channel Notification & Campaigns | `FR-NOT-001` – `FR-NOT-006` | 6 | `06-product-requirements.md` |
| `FR-EXT-*` | Config, Smart Nav, Import/Export & Utilities | `FR-EXT-001` – `FR-EXT-004` | 4 | `06-product-requirements.md` |
| `UI-*` | Admin Design System, Dual-Theme & UX | `UI-001` – `UI-012` | 12 | `09-ui-ux-requirements.md` |
| `NFR-*` | Security, Performance, Reliability, Scalability, Maintainability, Observability | `NFR-SEC-001` – `NFR-OBS-003` | 28 | `10-security-requirements.md` |
| `TEST-*` | Automated Testing, Fresh Install & Security Gate | `TEST-001` – `TEST-012` | 12 | `11-testing-strategy.md` |
| **Total** | **Seluruh Persyaratan Terukur** | — | **120** | — |

---

## 4. Konvensi Penandaan Status di Dalam PRD

Setiap bagian teknis di dalam rangkaian dokumen ini membedakan empat status informasi secara eksplisit:

- **`Current State`**: Fakta aktual yang benar-benar ditemukan pada kode sumber `ProjectStarter` / `XProject` / `SIDAK` saat audit.
- **`Target State`**: Rancangan arsitektur, skema, dan perilaku sistem yang wajib diimplementasikan pada `ProjectStarter v2.0`.
- **`Proposed Decision`**: Rekomendasi keputusan arsitektural/angka target awal berdasarkan praktik terbaik rekayasa yang disajikan beserta asumsinya untuk persetujuan pemilik produk.
- **`Open Question`**: Keputusan kebijakan atau preferensi operasional yang masih memerlukan konfirmasi sebelum atau saat eksekusi fase terkait (dirangkum pada `15-acceptance-criteria.md`).

---

## 5. Panduan Penggunaan untuk AI Agent Pelaksana Implementasi

Ketika menggunakan PRD ini untuk mengeksekusi pembangunan `ProjectStarter v2.0`:

1. **Mulai dari [13-implementation-roadmap.md](./13-implementation-roadmap.md)** dan kerjakan secara berurutan per fase (`Phase 1` → `Phase 8`). Jangan melompati fase pondasi (`Phase 1–3`).
2. **Sebelum menghapus berkas pada Phase 1**, periksa daftar jebakan aset bersama di [02-repository-audit.md §5.2](./02-repository-audit.md) dan mitigasi risiko di [14-risk-assessment.md](./14-risk-assessment.md).
3. **Patuhi mutlak larangan menyentuh `SIDAK`**: Saat mengadopsi komponen dari `SIDAK` (lihat [12-migration-strategy.md](./12-migration-strategy.md)), hanya baca referensi secara *read-only*, tulis kode bersih di repositori `ProjectStarter`, dan jalankan verifikasi otomatis sesuai [11-testing-strategy.md](./11-testing-strategy.md).
