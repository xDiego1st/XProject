# Enterprise Laravel Deployment Automation & AI Change Management

Paket dokumentasi **Product Requirements Document (PRD)**, audit kondisi *existing*, arsitektur keamanan, peta jalan implementasi (*implementation roadmap*), dan keputusan teknis (*Architecture Decision Records*) untuk ekosistem pengembangan dan deployment **SIDAK (Sistem Informasi Data Kependudukan Kota Pekanbaru)**.

> [!IMPORTANT]
> Dokumen ini merupakan **rancangan arsitektur dan spesifikasi rekayasa (PRD)**. Implementasi skrip deployment (`deploy.sh`), perubahan konfigurasi server produksi, dan eksekusi migrasi berada di luar cakupan tahap perancangan ini dan dijadwalkan bertahap pada [06-implementation-roadmap.md](06-implementation-roadmap.md).

---

## Ringkasan Eksekutif

Ekosistem ini menggabungkan dua sistem terintegrasi untuk menggantikan alur kerja manual (ZIP/FileZilla/SFTP auto-sync dan pesan commit generik seperti `Update`) menjadi alur kerja *enterprise* yang deterministik, aman, dan dapat diaudit:

| Sistem | Fokus Utama | Target Operasional |
| :--- | :--- | :--- |
| **System A — Enterprise Laravel Deployment Automation** | Otomatisasi deployment satu perintah dari macOS ke server produksi Ubuntu 24.04 LTS langsung ke `/var/www/<domain>/html/` | `./deploy.sh production` berbasis Git, SSH, `rsync`, Bash, Composer, NPM/Vite, Artisan, `pg_dump`, dan Health Check |
| **System B — AI-Powered Development Change Management** | Tata kelola perubahan kode berbasis AI Agent (Google Antigravity) dengan pencatatan perubahan aktual, `CHANGELOG.md`, *Conventional Commits*, dan gerbang persetujuan Git | Konsistensi histori Git, isolasi *baseline* kerja developer, proteksi *secret*, dan pemeliharaan `README.md` |

---

## Arsitektur Sistem Terintegrasi

```mermaid
flowchart LR
    subgraph DEV["MacBook Developer (macOS + Antigravity)"]
        A1["AI Agent Task Execution"] --> A2["Baseline Diff & Test Verification"]
        A2 --> A3["CHANGELOG.md & Conventional Commit Proposal"]
        A3 --> A4{"Developer Git Approval"}
        A4 -- Approved --> A5["Git Commit & Push"]
    end

    subgraph GIT["Git Remote Repository (Source of Truth)"]
        G1["Verified Commit Hash"]
    end

    subgraph DEPLOY["Deployment Orchestrator (./deploy.sh)"]
        D1["Preflight & Migration Risk Analysis"] --> D2["Local Vite Build & Backup Trigger"]
        D2 --> D3["Maintenance Mode + rsync to html/"]
        D3 --> D4["Composer + Migrate + Optimize + Queue Restart"]
        D4 --> D5["Health Check + Exit Maintenance + Report"]
    end

    subgraph PROD["Ubuntu 24.04 LTS Production Server"]
        P1["Apache DocumentRoot: /var/www/domain/html/public"]
        P2["PostgreSQL + PostGIS + Materialized Views"]
        P3["Redis Queue Workers & Laravel Reverb"]
    end

    A5 --> G1
    G1 --> D1
    D3 --> P1
    D4 --> P2
    D4 --> P3
```

---

## Alur Kerja Lintas Sistem (Cross-System Workflow)

1. **Development & Change Tracking (System B):** Developer memberi instruksi ke Antigravity → AI mengimplementasikan perubahan dan menjalankan pengujian → AI membandingkan *baseline* Git, memperbarui `CHANGELOG.md`, meninjau `README.md` bila berdampak, lalu menyusun usulan *Conventional Commit*.
2. **Release Gate:** Developer meninjau *diff* dan memberikan persetujuan eksplisit untuk `git commit` dan `git push` (mode *Always Proceed* tidak pernah dianggap sebagai persetujuan Git).
3. **Controlled Deployment (System A):** Developer menjalankan `./deploy.sh production` dari macOS → skrip memverifikasi *commit hash* terhadap remote, menjalankan *preflight*, melakukan klasifikasi risiko migrasi, menjalankan backup PostgreSQL, mengaktifkan *maintenance mode*, menyinkronkan file via `rsync` langsung ke direktori `html/`, menjalankan `composer install --no-dev --optimize-autoloader`, migrasi terkontrol, optimasi Laravel, restart queue/Reverb, health check, dan menghasilkan *Deployment Report* terpisah dari `CHANGELOG.md`.

---

## Navigasi Dokumentasi

| No | Dokumen | Deskripsi Singkat |
| :---: | :--- | :--- |
| 01 | [01-existing-state-audit.md](01-existing-state-audit.md) | Audit *read-only* repositori SIDAK, fakta terverifikasi, celah arsitektur, risiko, asumsi, dan hal yang butuh konfirmasi developer |
| 02 | [02-deployment-automation-prd.md](02-deployment-automation-prd.md) | PRD lengkap **System A** (25 bagian wajib): arsitektur direct-to-`html/`, `rsync`, Composer, Vite, *maintenance mode*, migrasi PostgreSQL/PostGIS, backup, dan health check |
| 03 | [03-ai-change-management-prd.md](03-ai-change-management-prd.md) | PRD lengkap **System B** (25 bagian wajib): audit kapabilitas Antigravity, aturan AI permanen, `CHANGELOG.md`, *Conventional Commits*, *baseline tracking*, dan gerbang Git |
| 04 | [04-integrated-workflow.md](04-integrated-workflow.md) | Alur terpadu 20 langkah antara System A dan System B, diagram *sequence* Mermaid, pemisahan artefak, dan ketertelusuran *commit hash* |
| 05 | [05-security-and-recovery.md](05-security-and-recovery.md) | Tata kelola keamanan (12 pilar), *threat model* (11 ancaman), protokol backup/restore `pg_dump`, matriks 15 skenario kegagalan, dan pemulihan *source code* tanpa direktori *release* |
| 06 | [06-implementation-roadmap.md](06-implementation-roadmap.md) | Peta jalan implementasi bertahap (Phase 1–8) lengkap dengan prasyarat, *deliverables*, pengujian, dan *Acceptance Criteria* menyeluruh |
| 07 | [07-technical-decisions.md](07-technical-decisions.md) | *Architecture Decision Records* (ADR-001 s.d. ADR-008), rekomendasi tegas, *trade-offs*, dan daftar pertanyaan terbuka untuk persetujuan developer |

---

## Dokumen Terkait

- [Root README.md](../../../README.md) — Halaman utama repositori SIDAK Kota Pekanbaru di GitHub.
- [AGENTS.md](../../../AGENTS.md) — Aturan utama AI Agent pada repositori SIDAK.
- [.agents/rules/index.md](../../../.agents/rules/index.md) — Indeks aturan modular AI Agent berdasarkan domain kode.
