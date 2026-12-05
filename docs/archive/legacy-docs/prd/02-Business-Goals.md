# 02 — Business Goals

## Tujuan Bisnis & OKR

> **Versi**: 2.0.0 | **Tanggal**: 26 Juni 2026

---

## 1. Business Objectives

### 1.1 Tujuan Utama (Primary Goals)

| ID | Tujuan | Deskripsi | Timeline |
|----|--------|-----------|----------|
| BG-01 | Digitalisasi 100% Pendataan | Seluruh proses pendataan warga beralih dari manual ke digital | Q4 2026 |
| BG-02 | Data Integrity Excellence | Zero data loss, zero undetected anomaly | Ongoing |
| BG-03 | Operational Efficiency | Mengurangi waktu pendataan per KK dari 30 menit menjadi 10 menit | Q3 2026 |
| BG-04 | Data Security Compliance | Memenuhi standar UU PDP dan keamanan data pemerintah | Q3 2026 |
| BG-05 | System Reliability | Uptime ≥ 99.5% dengan disaster recovery < 4 jam | Q3 2026 |

### 1.2 Tujuan Sekunder (Secondary Goals)

| ID | Tujuan | Deskripsi | Timeline |
|----|--------|-----------|----------|
| BG-06 | Decision Support | Menyediakan data real-time untuk pengambilan keputusan | Q4 2026 |
| BG-07 | Cost Reduction | Mengurangi biaya operasional pendataan ≥ 60% | Q4 2026 |
| BG-08 | Scalability | Sistem mampu menangani 1 juta+ record tanpa degradasi | Q1 2027 |
| BG-09 | Knowledge Management | Seluruh proses terdokumentasi lengkap | Q3 2026 |

---

## 2. OKR (Objectives & Key Results)

### OKR Q3 2026

#### Objective 1: Memperkuat Infrastruktur Keamanan dan Keandalan Sistem

| Key Result | Target | Metrik | Status |
|------------|--------|--------|--------|
| KR-1.1 | Implementasi backup otomatis | 3x daily backup + 1x weekly full backup | 🔲 |
| KR-1.2 | Setup monitoring dashboard | CPU, RAM, Disk, DB, Queue, Redis real-time | 🔲 |
| KR-1.3 | Implementasi audit trail | 100% aksi kritikal ter-log | 🔲 |
| KR-1.4 | Disaster recovery drill | ≤ 4 jam recovery time tercapai | 🔲 |
| KR-1.5 | Security audit | Zero critical vulnerability | 🔲 |

#### Objective 2: Meningkatkan Efisiensi Operasional

| Key Result | Target | Metrik | Status |
|------------|--------|--------|--------|
| KR-2.1 | Queue monitoring | 0 unhandled failed job per hari | 🔲 |
| KR-2.2 | Storage optimization | Pengurangan storage usage 30% | 🔲 |
| KR-2.3 | Performance baseline | P95 response time ≤ 500ms | 🔄 |
| KR-2.4 | Automated maintenance | Scheduled cleanup berhasil 100% | 🔲 |

#### Objective 3: Mencapai Coverage Pendataan Penuh

| Key Result | Target | Metrik | Status |
|------------|--------|--------|--------|
| KR-3.1 | Coverage per kelurahan | 83/83 kelurahan aktif | 🔄 |
| KR-3.2 | Data terverifikasi | ≥ 80% data terverifikasi kecamatan | 🔄 |
| KR-3.3 | Anomali tertangani | ≤ 5% data anomali dari total | 🔄 |
| KR-3.4 | User adoption | 200+ petugas aktif menggunakan | ✅ |

---

## 3. Business Value Matrix

```
┌─────────────────────────────────────────────────────────┐
│                BUSINESS VALUE vs EFFORT                  │
├─────────────────────────────────────────────────────────┤
│                                                          │
│  Value  ▲                                               │
│  Tinggi │  ┌──────────┐    ┌──────────────────┐         │
│         │  │ Backup   │    │ System Monitoring│         │
│         │  │ Center   │    │ Dashboard        │         │
│         │  └──────────┘    └──────────────────┘         │
│         │                                               │
│         │  ┌──────────┐    ┌──────────────────┐         │
│         │  │ Audit    │    │ Security Center  │         │
│         │  │ Trail    │    │                  │         │
│         │  └──────────┘    └──────────────────┘         │
│         │                                               │
│  Value  │  ┌──────────┐    ┌──────────────────┐         │
│  Rendah │  │ Visitor  │    │ Device Mgmt      │         │
│         │  │ Mgmt     │    │                  │         │
│         │  └──────────┘    └──────────────────┘         │
│         │                                               │
│         └──────────────────────────────────────► Effort │
│           Rendah                           Tinggi       │
│                                                          │
└─────────────────────────────────────────────────────────┘
```

---

## 4. ROI Analysis

### 4.1 Penghematan Biaya Operasional

| Item | Sebelum (Manual) | Setelah (SURVEYOR) | Penghematan |
|------|-------------------|--------------------|-------------|
| Formulir kertas (per tahun) | Rp 50.000.000 | Rp 0 | 100% |
| Tenaga entry data | 10 orang × 12 bulan | 0 (langsung input) | Rp 360.000.000/tahun |
| Biaya arsip fisik | Rp 20.000.000/tahun | Rp 0 | 100% |
| Transport koordinasi | Rp 30.000.000/tahun | Rp 5.000.000 (internet) | 83% |
| **Total Penghematan** | | | **Rp 455.000.000/tahun** |

### 4.2 Peningkatan Kualitas

| Aspek | Sebelum | Setelah | Improvement |
|-------|---------|---------|-------------|
| Akurasi data | ~70% | ~98% | +40% |
| Waktu input per KK | 30 menit | 10 menit | -67% |
| Waktu generate laporan | 3-5 hari | < 1 menit | -99.9% |
| Deteksi duplikasi | Manual spot check | Otomatis real-time | +95% |
| Recovery dari kehilangan data | Tidak mungkin | < 4 jam | ∞ |

---

## 5. Revenue Impact (Indirect)

Meskipun SURVEYOR bukan sistem yang menghasilkan revenue langsung, dampak bisnis secara tidak langsung meliputi:

1. **Peningkatan akurasi APBD** — Data warga akurat = alokasi anggaran tepat sasaran
2. **Efisiensi bantuan sosial** — Identifikasi penerima bantuan lebih cepat
3. **Perencanaan pembangunan** — Data spasial untuk perencanaan infrastruktur
4. **Kepatuhan regulasi** — Menghindari sanksi terkait pengelolaan data
5. **Reputasi kota** — Pekanbaru sebagai percontohan smart city

---

## 6. Risk-Adjusted Business Goals

| Goal | Risiko | Probability | Impact | Mitigasi |
|------|--------|-------------|--------|----------|
| 100% Digital | Resistance dari petugas lapangan | 30% | Medium | Training intensif, UX yang mudah |
| Zero Data Loss | Server failure | 10% | Critical | Multi-tier backup, DR plan |
| 99.5% Uptime | Infrastructure issue | 15% | High | Monitoring, auto-scaling |
| UU PDP Compliance | Regulasi berubah | 20% | High | Arsitektur flexible, audit rutin |
| 1M+ Records | Performance degradasi | 25% | High | Indexing, partitioning, caching |

---

## 7. Success Factors

### Critical Success Factors (CSF)

1. **Komitmen manajemen** — Dukungan penuh dari Walikota dan Diskominfo
2. **Infrastruktur andal** — Server dan jaringan yang stabil
3. **SDM terlatih** — Petugas dan admin yang kompeten
4. **SOP yang jelas** — Prosedur operasional standar yang terdokumentasi
5. **Monitoring proaktif** — Deteksi dini masalah sebelum berdampak

### Enablers

1. **Budget yang memadai** untuk infrastruktur dan maintenance
2. **Koordinasi lintas OPD** yang efektif
3. **Jaringan internet** yang memadai di 15 kecamatan
4. **Feedback loop** dari pengguna untuk perbaikan berkelanjutan

---

> 📌 **OKR direvisi setiap kuartal berdasarkan pencapaian dan perubahan prioritas.**
