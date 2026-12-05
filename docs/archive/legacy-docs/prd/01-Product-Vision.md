# 01 — Product Vision

## Visi Produk SURVEYOR

> **Versi**: 2.0.0 | **Tanggal**: 26 Juni 2026

---

## 1. Vision Statement

> *"Mewujudkan Kota Pekanbaru sebagai kota cerdas (smart city) melalui digitalisasi pendataan kewilayahan yang akurat, aman, dan real-time — menjadi sumber data tunggal (single source of truth) untuk seluruh kebutuhan data kependudukan Kota Pekanbaru."*

---

## 2. Mission Statement

1. **Mendigitalisasi** seluruh proses pendataan warga dari manual ke digital
2. **Memastikan akurasi** data melalui validasi berlapis dan verifikasi berjenjang
3. **Melindungi** data pribadi warga sesuai UU PDP dengan standar keamanan enterprise
4. **Menyediakan** informasi kependudukan real-time untuk pengambilan keputusan
5. **Membangun** infrastruktur data yang tahan bencana (disaster-resilient)
6. **Mengintegrasikan** data kewilayahan dengan sistem pemerintahan lainnya

---

## 3. Value Proposition

### 3.1 Untuk Pemerintah Kota

| Sebelum SURVEYOR | Setelah SURVEYOR |
|-------------------|------------------|
| Data manual tersebar di 83 kelurahan | Data terpusat dan terstruktur |
| Proses pendataan berbulan-bulan | Real-time entry dan verifikasi |
| Tidak ada visualisasi spasial | Peta interaktif persebaran warga |
| Sulit menghasilkan statistik | Dashboard dan laporan otomatis |
| Data rentan hilang/rusak | Backup otomatis multi-tier |
| Tidak ada audit trail | Setiap perubahan terlacak |
| Akses data hanya di kantor | Akses web dari mana saja |

### 3.2 Untuk Petugas Lapangan

| Sebelum | Setelah |
|---------|---------|
| Membawa puluhan lembar formulir | Cukup bawa smartphone/tablet |
| Entry ulang data ke komputer | Input langsung ke sistem |
| Sulit melacak progress | Dashboard progress real-time |
| Tidak ada panduan pengisian | Form dengan validasi dan helper |
| Tidak ada konfirmasi | Notifikasi WA status verifikasi |

### 3.3 Untuk Warga

| Aspek | Manfaat |
|-------|---------|
| Efisiensi | Pendataan lebih cepat |
| Akurasi | Data lebih akurat |
| Perlindungan | Data dilindungi sesuai UU PDP |
| Pelayanan | Pelayanan publik lebih tepat sasaran |

---

## 4. Product Principles

### 4.1 Prinsip Desain

```
┌──────────────────────────────────────────────────────┐
│                  DESIGN PRINCIPLES                    │
├──────────────────────────────────────────────────────┤
│                                                       │
│  🔒 KEAMANAN PERTAMA (Security First)                │
│     Data kependudukan adalah aset krusial            │
│     yang memerlukan perlindungan maksimal            │
│                                                       │
│  ⚡ PERFORMA OPTIMAL (Performance Matters)           │
│     Sistem harus responsif bahkan dengan             │
│     500.000+ record data                             │
│                                                       │
│  🎯 KETERPERCAYAAN DATA (Data Integrity)             │
│     Setiap data harus tervalidasi dan                │
│     dapat dipertanggungjawabkan                      │
│                                                       │
│  🔄 KETERSEDIAAN TINGGI (High Availability)          │
│     Target uptime 99.5%, RPO ≤ 1 jam                │
│                                                       │
│  🧩 MODULARITAS (Modular Design)                     │
│     Sistem mudah diperluas dan dimodifikasi          │
│                                                       │
│  👤 USER-CENTRIC (Kemudahan Pengguna)                │
│     Interface intuitif untuk semua level              │
│     pengguna termasuk petugas lapangan               │
│                                                       │
└──────────────────────────────────────────────────────┘
```

### 4.2 Prinsip Teknis

1. **Clean Architecture** — Pemisahan concern yang jelas (Controller → Service → Repository → Model)
2. **DRY (Don't Repeat Yourself)** — Penggunaan Trait reusable (`WithCustomPagination`, `WithTableFilter`)
3. **Convention over Configuration** — Mengikuti konvensi Laravel standar
4. **Fail-Safe Design** — Sistem tetap berjalan meski ada komponen yang gagal
5. **Defense in Depth** — Keamanan berlapis dari infrastructure hingga application layer
6. **Observability** — Setiap aspek sistem dapat dimonitor dan ditelusuri

---

## 5. Target Users Persona

### Persona 1: Pak Hendra — SUPER-ADMIN
```
Role:        SUPER-ADMIN (Level 8)
Jabatan:     Pengelola Sistem Diskominfo
Umur:        35 tahun
Teknis:      Menengah-Tinggi
Kebutuhan:   - Monitoring seluruh sistem
             - Manajemen user dan role
             - Konfigurasi sistem
             - Backup dan recovery
             - Audit trail
Frustasi:    - Tidak tahu status kesehatan sistem
             - Sulit melacak perubahan data
             - Backup manual memakan waktu
```

### Persona 2: Ibu Sari — ADMIN-KECAMATAN
```
Role:        ADMIN-KECAMATAN (Level 5)
Jabatan:     Staff IT Kecamatan
Umur:        30 tahun
Teknis:      Menengah
Kebutuhan:   - Verifikasi data dari kelurahan
             - Monitoring progress pendataan
             - Laporan per kecamatan
             - Manajemen akun kelurahan
Frustasi:    - Data yang masuk banyak duplikasi
             - Sulit melihat progress per kelurahan
             - Notifikasi tidak real-time
```

### Persona 3: Pak Ahmad — USER/PETUGAS
```
Role:        USER (Level 1)
Jabatan:     Petugas Survey Kelurahan
Umur:        28 tahun
Teknis:      Rendah-Menengah
Kebutuhan:   - Input data survey cepat dan mudah
             - Upload foto bukti
             - Cek status verifikasi
             - Navigasi ke lokasi survey
Frustasi:    - Form terlalu banyak field
             - Upload gagal karena sinyal
             - Tidak tahu apakah data sudah masuk
```

---

## 6. Product Positioning

```
┌────────────────────────────────────────────────────────┐
│              PRODUCT POSITIONING MAP                    │
├────────────────────────────────────────────────────────┤
│                                                         │
│  Kompleksitas Tinggi                                   │
│       ▲                                                │
│       │    ┌──────────────┐                            │
│       │    │  SURVEYOR    │ ← Target posisi            │
│       │    │  Enterprise  │                            │
│       │    └──────────────┘                            │
│       │                                                │
│       │         ┌──────────────┐                       │
│       │         │  ERP Kota    │                       │
│       │         └──────────────┘                       │
│       │                                                │
│       │  ┌──────────────┐                              │
│       │  │  Google Form │                              │
│       │  │  + Spreadsheet│                             │
│       │  └──────────────┘                              │
│       │                                                │
│       └──────────────────────────────────► Keamanan    │
│         Rendah                        Tinggi           │
│                                                         │
└────────────────────────────────────────────────────────┘
```

---

## 7. Success Criteria (High-Level)

| Kriteria | Target | Status |
|----------|--------|--------|
| Data warga terdigitalisasi | 500.000+ record | 🔄 In Progress |
| Uptime sistem | ≥ 99.5% | ✅ Achieved |
| Waktu input per survey | ≤ 10 menit | ✅ Achieved |
| Zero data loss incident | 0 incident | ✅ Achieved |
| User satisfaction score | ≥ 4.0/5.0 | 🔄 In Progress |
| Backup success rate | 100% | 🔲 Pending Setup |

---

## 8. Out of Scope (Bukan Tujuan Saat Ini)

- ❌ Integrasi langsung dengan Dukcapil Nasional
- ❌ Aplikasi mobile native (Android/iOS)
- ❌ Multi-tenancy untuk kota lain
- ❌ Machine learning untuk prediksi kependudukan
- ❌ Blockchain untuk audit trail
- ❌ Offline-first PWA mode

---

## 9. Competitive Landscape

| Aspek | Google Form | Kobo Toolbox | SIAK (Dukcapil) | **SURVEYOR** |
|-------|------------|--------------|-----------------|--------------|
| Customizable Form | ⭐⭐ | ⭐⭐⭐⭐ | ⭐⭐ | ⭐⭐⭐⭐⭐ |
| Verifikasi Berjenjang | ❌ | ❌ | ⭐⭐⭐ | ⭐⭐⭐⭐⭐ |
| Peta Spasial | ❌ | ⭐⭐⭐ | ❌ | ⭐⭐⭐⭐ |
| Role Management | ⭐ | ⭐⭐ | ⭐⭐⭐ | ⭐⭐⭐⭐⭐ |
| Data Security | ⭐⭐ | ⭐⭐⭐ | ⭐⭐⭐⭐ | ⭐⭐⭐⭐ |
| Self-hosted | ❌ | ✅ | ✅ | ✅ |
| Biaya | Free | Free | Pemerintah | In-house |
| Integrasi Lokal | ❌ | ❌ | ⭐⭐⭐ | ⭐⭐⭐⭐⭐ |

---

> 📌 **Visi ini menjadi panduan untuk seluruh keputusan desain dan pengembangan SURVEYOR.**
