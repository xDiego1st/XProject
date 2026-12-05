# Product Requirements Document (PRD) & Arsitektur: Rekonstruksi SIDAK

**Project:** SIDAK — Sistem Informasi Data Kependudukan / Pendataan Terpadu Masyarakat Pekanbaru  
**Target Repository:** Laravel Project Starter Kit (`/Users/rasyidabdulhalim/Herd/STARTER`)  
**Source Repositories:** Surveyor (Business logic & API) + CCTV-MAP (Interactive Map View)  
**Target Database:** `db_sidak` (PostgreSQL 18.1 + PostGIS 3.6.1)  
**Status Dokumen:** Approved / Implemented  

---

## 1. Latar Belakang & Visi Produk

Aplikasi **Surveyor** sebelumnya dibangun untuk melayani pendataan lapangan skala kota bagi Pemerintah Kota Pekanbaru, mencakup puluhan ribu persil bangunan, kepala keluarga (KK), dan ratusan ribu warga, didukung integrasi Organisasi Perangkat Daerah (OPD) seperti Disdukcapil dan PDAM.

Namun, implementasi terdahulu memerlukan penyegaran arsitektur untuk:
1. Mengadopsi standar terkini dari **Project Starter Kit** (PHP 8.5 compatibility, modul keamanan mutakhir, firewall/honeypot, audit trail, dual-theme dark/light mode, IAM modular).
2. Memperbarui antarmuka peta kependudukan interaktif dari **CCTV-MAP** (`/kependudukan`) dengan visualisasi MapLibre GL JS performa tinggi dan rendering vector tile (MVT) langsung dari basis data PostGIS lokal tanpa dependensi API eksternal.
3. Mempertahankan 100% kontrak data, imutabilitas API Surveyor untuk aplikasi mobile APK di lapangan, dan zero-impact terhadap 440 akun pengguna beserta seluruh hash password.

Aplikasi hasil rekonstruksi ini diberi nama resmi: **SIDAK (Sistem Informasi Data Kependudukan Kota Pekanbaru)**.

---

## 2. Arsitektur Solusi & Komponen Sistem

Rekonstruksi SIDAK menggunakan pola arsitektur **Database-First Reconstruction and Feature Parity Integration**:

```
+-----------------------------------------------------------------------------------+
|                                  APLIKASI SIDAK                                   |
+-----------------------------------------------------------------------------------+
| [Klien Lapangan / APK] | [Peta Spasial /kependudukan] | [Dashboard & Portal Admin]|
| Surveyor Mobile App    | MapLibre GL JS + Vector Tile | Livewire 3 + Dual Theme   |
+-----------+------------+--------------+---------------+-------------+-------------+
            |                           |                             |
            v                           v                             v
+------------------------+  +---------------------------+  +------------------------+
| API Endpoints V1       |  | Internal Map Provider     |  | Modul Bisnis Livewire  |
| 17 Controller Imutabel |  | /internal/map-data/*      |  | Dashboard, MV, Warga,  |
| CheckStaticToken /     |  | /internal/map-blocks/*.pbf|  | Anomali, Rekap, OPD,   |
| Sanctum Auth           |  | PostGIS MVT ST_AsMVT      |  | Persil, Verifikasi     |
+-----------+------------+--------------+---------------+-------------+-------------+
            |                           |                             |
            +---------------------------+-----------------------------+
                                        |
                                        v
                 +---------------------------------------------+
                 |          Basis Data PostgreSQL & PostGIS    |
                 |                     db_sidak                |
                 |  - 64 Tabel Bisnis & Sistem                 |
                 |  - 6 Populated Materialized Views           |
                 |  - PostGIS Geometry (Points, MultiPolygons) |
                 |  - 440 Pengguna Terproteksi Penuh           |
                 +---------------------------------------------+
```

---

## 3. Ruang Lingkup Modul & Kebutuhan Fungsional

### Modul 1: Dashboard Eksekutif & Statistik Materialized View (MV)
- **Ringkasan Real-time:** Menampilkan agregasi 71,424 total survei, 53,341 KK terdata, dan 173,188 jiwa warga.
- **Materialized View Engine:** Pemanfaatan `mv_dashboard_data_warga_pku*` untuk agregasi cepat per rentang usia, jenis kelamin, disabilitas, status perkawinan, jenjang pendidikan, pekerjaan, BPJS, DTKS, dan kepemilikan sanitasi/air bersih.
- **Hierarchical Regional Scoping:** Filter dinamis otomatis berdasarkan role aktor (Super Admin tingkat Kota, Camat tingkat Kecamatan, Lurah tingkat Kelurahan).

### Modul 2: Peta Spasial Interaktif Kependudukan (`/kependudukan`)
- **Engine Peta:** MapLibre GL JS terintegrasi dengan PostGIS langsung via backend lokal SIDAK (`/internal/map-data/*`).
- **Vector Tiles (MVT):** Endpoint streaming `/internal/map-blocks/{z}/{x}/{y}.pbf` menggunakan fungsi native `map_blocks_mvt(z, x, y)` untuk merender ribuan poligon persil dengan identifikasi warna status overlay (kosong, terverifikasi, ganda, dan deteksi tumpang-tindih/overlap).
- **Cluster & Marker Koordinat Warga:** Menampilkan titik rumah tinggal dengan popup detail informasi responden, anggota keluarga, foto survei, dan aksi verifikasi langsung dari peta.
- **Layer Batas Wilayah:** GeoJSON resmi Kota Pekanbaru, 15 batas Kecamatan, dan 83 batas Kelurahan.

### Modul 3: Manajemen Data Persil Bangunan & Anomali
- **Data Persil (`/data/persil/{slug}/list`):** Pencarian, filter status verifikasi, status penolakan, ekspor data persil, dan audit log pembaruan persil.
- **Deteksi Anomali (`/data/anomali/{slug}/list`):** Identifikasi otomatis data anomali (NIK ganda, inkonsistensi status hunian dihuni tanpa KK, ketidakcocokan RW/RT, anomali daya listrik PLN).

### Modul 4: Integrasi Data OPD (`/opd/*`)
- **Dashboard Integrasi OPD:** Pemantauan sinkronisasi data dengan OPD eksternal (Disdukcapil, PDAM, dll.).
- **NIK Inspector & Import Excel:** Validasi nomor induk kependudukan terhadap data profil warga dan impor rekapitulasi data bantuan sosial/layanan publik.
- **Webhook Callback Events:** Penerimaan data callback eksternal dengan middleware `AuthenticateOpdCallback`.

### Modul 5: Landing Page & Distribusi APK (`/download`)
- Penyediaan halaman unduh resmi aplikasi mobile Surveyor, manual book, dan informasi versi APK untuk petugas lapangan.

---

## 4. Persyaratan Non-Fungsional (Kualitas Sistem)

1. **Keamanan & Perlindungan Akun (Zero-Trust Data Protection):**
   - 440 akun pengguna eksisting tidak boleh diubah password-nya atau ditimpa saat migrasi atau pengujian.
   - Autentikasi API ganda: Personal Access Token (Sanctum) dan Static Token (`check.token`) tetap berjalan sesuai standar.
2. **Kinerja Kueri Spasial:**
   - Seluruh poligon dan koordinat memanfaatkan GiST index PostGIS (`geom` dan `geometry`).
   - MVT vector tile diproses secara native dalam database tanpa transformasi overhead di level PHP.
3. **Kompatibilitas PHP 8.5 & Laravel Framework:**
   - Seluruh migration, model, dan controller telah disesuaikan agar bebas dari error strict-typing PostgreSQL (menggunakan trait `HasPolymorphicMedia` dan penanganan explicit casting).
