# 00 — Executive Summary

## SURVEYOR: Sistem Pendataan Kewilayahan Kota Pekanbaru

> **Versi**: 2.0.0 | **Tanggal**: 26 Juni 2026 | **Status**: Production  
> **Classification**: 🔒 RAHASIA

---

## 1. Ringkasan Proyek

**SURVEYOR** adalah platform web pendataan kewilayahan berbasis Laravel 12 + Livewire 4 yang dikembangkan untuk Pemerintah Kota Pekanbaru. Sistem ini dirancang untuk mendigitalisasi proses pendataan warga (survey door-to-door) yang sebelumnya dilakukan secara manual menggunakan formulir kertas.

### Permasalahan yang Diselesaikan

| No  | Masalah                                 | Dampak                                     | Solusi SURVEYOR                                                 |
| -----| -----------------------------------------| --------------------------------------------| -----------------------------------------------------------------|
| 1   | Pendataan manual dengan formulir kertas | Data tidak akurat, duplikasi, sulit diolah | Form survey digital dengan validasi real-time                   |
| 2   | Tidak ada verifikasi data berjenjang    | Data yang masuk tidak tervalidasi          | Workflow verifikasi 3 tingkat (Petugas → Kelurahan → Kecamatan) |
| 3   | Tidak ada peta distribusi warga         | Sulit memetakan persebaran penduduk        | Integrasi PostGIS dan Google Maps untuk visualisasi spasial     |
| 4   | Kerentanan kehilangan data              | Data fisik mudah hilang/rusak              | Backup otomatis, replikasi, disaster recovery                   |
| 5   | Akses informasi terbatas                | Sulit mendapatkan statistik real-time      | Dashboard analytics dan summary real-time                       |
| 6   | Tidak ada audit trail                   | Perubahan data tidak terlacak              | Activity log dan audit trail lengkap                            |

### Solusi yang Dibangun

Platform **SURVEYOR** menyediakan:

- **Sistem pendataan digital** dengan formulir dinamis yang mendukung berbagai jenis field
- **Verifikasi berjenjang** dari petugas lapangan hingga level kecamatan
- **Visualisasi spasial** menggunakan peta interaktif berbasis PostGIS
- **Manajemen akun hierarkis** dengan 7 level role (SUPER-ADMIN, ADMIN, ADMIN-KECAMATAN, ADMIN-KELURAHAN, ADMIN-RW, ADMIN-RT, USER/PETUGAS)
- **Deteksi anomali otomatis** untuk data yang tidak valid
- **Sistem notifikasi** via WhatsApp dan in-app notification
- **Export multi-format** (Excel, PDF, Word)
- **Integrasi SSO** dengan sistem Single Sign-On Pemerintah Kota Pekanbaru

---

## 2. Statistik Kunci

| Metrik                         | Nilai          |
| --------------------------------| ----------------|
| Jumlah Kecamatan               | 15             |
| Jumlah Kelurahan               | 83             |
| Target Pendataan               | 500.000+ warga |
| Jumlah Pengguna Aktif          | 200+ petugas   |
| Uptime Target                  | 99.5%          |
| RTO (Recovery Time Objective)  | ≤ 4 jam        |
| RPO (Recovery Point Objective) | ≤ 1 jam        |

---

## 3. Timeline Proyek

```
Phase 1 (Q3 2025): MVP — Form survey, manajemen akun, dashboard dasar
Phase 2 (Q4 2025): Map View — Integrasi PostGIS, visualisasi blok persil  
Phase 3 (Q1 2026): Verifikasi — Workflow berjenjang, deteksi anomali
Phase 4 (Q2 2026): Enterprise — Backup center, monitoring, keamanan lanjutan
Phase 5 (Q3 2026): Scaling — System management center, audit trail, maintenance
```

---

## 4. Stakeholder Utama

| Stakeholder           | Peran                 | Kepentingan                            |
| -----------------------| -----------------------| ----------------------------------------|
| Walikota Pekanbaru    | Sponsor               | Keputusan strategis                    |
| Diskominfo            | Product Owner         | Pengelolaan dan pengawasan sistem      |
| Dinas Kependudukan    | End User Level Tinggi | Penggunaan data kependudukan           |
| Camat (15 orang)      | Admin Kecamatan       | Verifikasi dan pengawasan data wilayah |
| Lurah (83 orang)      | Admin Kelurahan       | Verifikasi data kelurahan              |
| RT/RW                 | Admin RT/RW           | Koordinasi pendataan lapangan          |
| Petugas Survey (200+) | User Operasional      | Input data lapangan                    |
| Tim IT                | DevOps & Developer    | Pengembangan dan pemeliharaan          |

---

## 5. Keputusan Arsitektur Kunci

### 5.1 Mengapa Laravel + Livewire?

| Pertimbangan     | Keputusan            | Alasan                                                                 |
| ------------------| ----------------------| ------------------------------------------------------------------------|
| Framework PHP    | Laravel 12           | Ecosystem matang, keamanan enterprise-grade, dukungan komunitas besar  |
| Frontend Reaktif | Livewire 4           | SPA-like tanpa kompleksitas JavaScript framework, produktivitas tinggi |
| Database         | PostgreSQL + PostGIS | Dukungan geospasial native, JSONB performant, ACID compliance          |
| Cache & Queue    | Redis                | High-performance in-memory, pub/sub, persistence                       |
| Role Management  | Spatie Permission    | Standar industri, flexible, cache-aware                                |

### 5.2 Mengapa Data Ini Krusial?

Data yang dikelola oleh SURVEYOR merupakan **data kependudukan resmi** Kota Pekanbaru yang meliputi:

- **NIK (Nomor Induk Kependudukan)** — data identitas nasional
- **Nomor Kartu Keluarga** — data keluarga
- **Data demografi** — usia, pekerjaan, pendidikan, status perkawinan
- **Data lokasi** — alamat, koordinat GPS, blok persil
- **Data survey** — hasil pendataan lapangan dengan bukti foto

> ⚠️ **PERINGATAN**: Kebocoran atau kehilangan data ini dapat berdampak pada:
> - Pelanggaran UU Perlindungan Data Pribadi (UU PDP No. 27/2022)
> - Kerugian materiil dan reputasi Pemerintah Kota
> - Gangguan pelayanan publik
> - Potensi penyalahgunaan identitas warga

---

## 6. Fitur Unggulan Sistem

### 6.1 Existing (Sudah Terbangun)
- ✅ Form survey dinamis dengan validasi
- ✅ Verifikasi berjenjang (Kelurahan → Kecamatan)
- ✅ Dashboard statistik real-time
- ✅ Map view dengan PostGIS & Google Maps
- ✅ Role-based access control (7 level)
- ✅ Deteksi anomali otomatis
- ✅ Export Excel/PDF
- ✅ Notifikasi WhatsApp
- ✅ SSO Pekanbaru
- ✅ Sidebar dinamis berbasis config
- ✅ Reusable table components (WithCustomPagination, FilterPanel)

### 6.2 Planned (Akan Dibangun — Phase 5)
- 🔲 System Management Center
- 🔲 Backup Center dengan monitoring
- 🔲 Storage Center
- 🔲 Health Monitoring Dashboard
- 🔲 Database Monitor
- 🔲 Queue Monitor
- 🔲 Scheduler Monitor
- 🔲 Notification Center yang enhanced
- 🔲 Security Center
- 🔲 Audit Trail lengkap
- 🔲 Maintenance Center
- 🔲 System Settings yang enhanced
- 🔲 Visitor Management
- 🔲 Device Management
- 🔲 Access Key Management

---

## 7. Risiko dan Mitigasi

| Risiko                     | Severity　　| Probabilitas | Mitigasi                                    |
| ----------------------------| -------------| --------------| ---------------------------------------------|
| Data breach/kebocoran data | 🔴 Critical | Medium       | Enkripsi, access control ketat, audit trail |
| Server downtime            | 🟠 High　　　| Low          | Monitoring, auto-restart, DR plan           |
| Database corruption        | 🔴 Critical | Low          | Backup rutin, point-in-time recovery        |
| Serangan DDoS/Cyber        | 🟠 High　　　| Medium       | WAF, rate limiting, fail2ban                |
| Kehilangan data backup     | 🔴 Critical | Low          | Multi-tier backup (local + remote + cloud)  |
| Human error operasional    | 🟡 Medium　　| High         | SOP ketat, confirmation dialog, undo        |

---

## 8. Budget dan Sumber Daya

| Komponen          | Keterangan                                 |
| -------------------| --------------------------------------------|
| Server Production | VPS/Dedicated Server (Pemerintah Kota)     |
| Database          | PostgreSQL 16 self-hosted                  |
| Redis             | Self-hosted untuk cache, session, queue    |
| Domain            | surveyor.pekanbaru.go.id (subdomain resmi) |
| SSL               | Let's Encrypt / DigiCert Government        |
| WhatsApp Gateway  | Third-party API                            |
| Google Maps API   | API Key terdaftar                          |
| Tim Pengembangan  | 2-3 developer                              |
| Tim Operasional   | 200+ petugas survey                        |

---

> 📌 **Dokumen ini adalah bagian dari PRD lengkap. Baca dokumen lainnya untuk detail spesifik.**
