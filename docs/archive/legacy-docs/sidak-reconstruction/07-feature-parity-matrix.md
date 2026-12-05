# Feature Parity Matrix: Surveyor vs SIDAK

**Aplikasi Asal:** Surveyor  
**Aplikasi Hasil Rekonstruksi:** SIDAK (Sistem Informasi Data Kependudukan Kota Pekanbaru)  
**Status Paritas:** 100% Paritas Fitur Lengkap

---

## 1. Matriks Paritas 10 Modul Bisnis Utama

| Modul Bisnis | Status di Surveyor | Status di SIDAK | URL / Route di SIDAK | Catatan Verifikasi |
|:---|:---:|:---:|:---|:---|
| **1. Dashboard Eksekutif & Statistik** | Ada | **Ada & Diperbarui** | `/dashboard` | Menampilkan metrik real-time 71.424 survei & grafik demografi |
| **2. Statistik Data Survey (MV)** | Ada | **Ada** | `/data/survey/{slug}/summary/mv` | Agregasi instan via `mv_dashboard_data_warga_pku*` |
| **3. Statistik Data Survey (Standar)** | Ada | **Ada** | `/data/survey/{slug}/summary` | Agregasi dinamis fleksibel |
| **4. Data Survey / Persil Bangunan** | Ada | **Ada** | `/data/persil/{slug}/list` | List persil, filter status, audit riwayat blok |
| **5. Anomali Data Survey** | Ada | **Ada** | `/data/anomali/{slug}/list` | Deteksi NIK duplikat, mismatch RW, hunian tanpa KK |
| **6. Rekapitulasi Harian** | Ada | **Ada** | `/data/rekap-harian` | Rekap produktivitas surveyor lapangan & export Excel |
| **7. Data Warga & NIK** | Ada | **Ada** | `/data/warga/{slug}/list` | Daftar KK & anggota keluarga (173.188 jiwa) |
| **8. Integrasi Data OPD** | Ada | **Ada** | `/opd/dashboard` & `/opd/sources` | Monitoring sinkronisasi, NIK inspector, callback events |
| **9. Map View Spasial (`/kependudukan`)** | Ada (CCTV-MAP) | **Diadopsi Penuh** | `/kependudukan` & `/map-view` | MapLibre GL JS + PostGIS MVT langsung dari local DB |
| **10. Landing Page & Download APK** | Ada | **Ada** | `/download` & `/download/apk` | Distribusi mobile app Surveyor, user manual, & versi |

---

## 2. Matriks Paritas API Mobile & Eksternal

| Kategori API | Jumlah Endpoint | Status SHA-256 | Keterangan Autentikasi |
|---|:---:|:---:|:---|
| **Autentikasi Mobile (`/api/login`, `/api/logout`, `/api/profile/*`)** | 6 | **100% Identik** | Sanctum Token (Kompatibel dengan APK Lapangan) |
| **Survei Lapangan (`/api/v1/surveys/*`)** | 7 | **100% Identik** | Skema formulir, submit jawaban, update jawaban, upload foto |
| **Peta Wilayah (`/api/wilayah/maps/pekanbaru/*`)** | 3 | **100% Identik** | GeoJSON batas kota, kecamatan, dan kelurahan |
| **GIS & Map Blocks (`/api/maps/*`, `/api/map-v2/*`)** | 4 | **100% Identik** | Viewport blocks & markers untuk aplikasi mobile |
| **External Maps API (`/api/external-maps/*`)** | 12 | **100% Identik** | Guarded by `CheckStaticToken` (`APP_STATIC_API_TOKEN`) |
| **OPD Callback API (`/api/opd/callback/*`)** | 2 | **100% Identik** | Guarded by `AuthenticateOpdCallback` |
| **Notifikasi API (`/api/notifications/*`)** | 6 | **100% Identik** | In-app notification endpoints |

---

## 3. Matriks Paritas Role & Otorisasi Pengguna (RBAC)

Hierarki otorisasi wilayah pada `App\Support\ScopeUser` dan `config/roles.php` dipertahankan secara utuh:

1. **`SUPER-ADMIN`:** Kendali penuh seluruh data Kota Pekanbaru dan konfigurasi sistem Starter Kit.
2. **`WALIKOTA`:** Akses pemantauan eksekutif dan statistik makro seluruh kota.
3. **`ADMIN`:** Administrator operasional dan verifikator data tingkat kota.
4. **`ADMIN-KECAMATAN`:** Dibatasi hanya dapat melihat dan memverifikasi data di kecamatan penugasannya (`$user->kecamatan_id`).
5. **`ADMIN-KELURAHAN`:** Dibatasi hanya dapat melihat dan memverifikasi data di kelurahan penugasannya (`$user->kelurahan_id`).
6. **`ADMIN-RW`:** Dibatasi sesuai penugasan RW.
7. **`ADMIN-RT`:** Dibatasi sesuai penugasan RT.
8. **`USER`:** Petugas lapangan/surveyor (hanya dapat melihat data survei yang dibuat oleh dirinya sendiri via `$user->id`).
9. **`ADMIN-INTEGRASI-OPD`:** Khusus untuk operator integrasi data OPD (dialihkan otomatis ke `/opd/dashboard`).
