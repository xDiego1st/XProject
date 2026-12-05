# User Data Integrity & Baseline Report: SIDAK

**Status:** Baseline Terkunci & Terverifikasi  
**Target Integritas:** 100% Data Existing Preserved

---

## 1. Ringkasan Baseline Data Autentikasi & IAM

Berdasarkan audit langsung terhadap database hasil pemulihan `db_sidak`:

| Parameter | Nilai Baseline | Keterangan |
|---|---|---|
| **Total Akun Pengguna (`users`)** | 440 | Termasuk seluruh akun Super Admin, Admin OPD, Camat, Lurah, dan Petugas Lapangan |
| **Fingerprint SHA-256 Data Pengguna** | `e93397b7ab3cc53bed9d0c9add997b869a4cbb866d1c893b044ed02836b0546c` | Verifikasi kriptografis seluruh kolom sensitif & profil |
| **Total Role (`roles`)** | 8 | Sesuai sistem otorisasi hierarki wilayah Surveyor |
| **Total Hak Akses (`permissions`)** | 17 | Hak akses granular sistem |
| **Total Penugasan Role (`model_has_roles`)** | 440 | 1 user = 1 role definitif |
| **Fingerprint Penugasan Role** | `a0e3b3f6cbec4bf32f96fc676948df265b811610d77747ad10dd8d9678378d85` | Kunci integritas role assignment |
| **Total Relasi Role-Permission** | 76 | Matriks perizinan default |
| **Fingerprint Role-Permission** | `4a23e985699a9a56762998a2fc102e72248ad5f0645be1d3df73b2b3887d7470` | Kunci integritas matriks perizinan |
| **Token Akses Personal (`personal_access_tokens`)** | 2,829 | Token aktif petugas lapangan & API client |

---

## 2. Distribusi Role Pengguna Eksisting

| Role ID | Nama Role | Guard | Jumlah User | Lingkup Tugas / Scope Wilayah |
|---|---|---|---|---|
| 1 | `SUPER-ADMIN` | `web` | 5 | Akses menyeluruh seluruh Kota Pekanbaru & konfigurasi sistem |
| 2 | `WALIKOTA` | `web` | 1 | Akses eksekutif monitoring & dashboard statistik |
| 3 | `ADMIN` | `web` | 2 | Administrator sistem & verifikator utama |
| 4 | `ADMIN-KECAMATAN` | `web` | 16 | Scope administrasi per-kecamatan |
| 5 | `ADMIN-KELURAHAN` | `web` | 84 | Scope administrasi per-kelurahan |
| 6 | `ADMIN-RW` | `web` | 0 | Tersedia untuk hierarki RW |
| 7 | `ADMIN-RT` | `web` | 0 | Tersedia untuk hierarki RT |
| 8 | `USER` | `web` | 332 | Surveyor / Petugas Lapangan pendataan |

---

## 3. Protokol & Larangan Mutlak Perlindungan Data User

Sesuai aturan mutlak proyek rekonstruksi SIDAK:
1. **Dilarang** menjalankan UserSeeder pada database hasil restore.
2. **Dilarang** mengganti, mereset, atau melakukan re-hashing password akun pengguna.
3. **Dilarang** mengubah username, email, ID, atau status akun pengguna.
4. **Dilarang** mengubah role assignment atau permission assignment secara massal.
5. **Dilarang** mengubah atau menghapus token personal access tokens yang masih aktif.
6. **Dilarang** mengubah foreign key `kecamatan_id` dan `kelurahan_id` pada pengguna yang membatasi scope wilayah.

---

## 4. Pengujian Autentikasi Terisolasi

Semua pengujian login hanya dilakukan secara lokal terhadap akun yang sudah tersedia dengan perlindungan password tidak bocor pada file log, repositori Git, maupun dokumen publik.
Verifikasi login akan mencakup:
- Akun Super Admin
- Akun Petugas Lapangan (USER)
- Akun Lurah (ADMIN-KELURAHAN)
- Akun Camat (ADMIN-KECAMATAN)
