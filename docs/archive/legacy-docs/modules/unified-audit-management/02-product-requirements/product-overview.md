# Product Overview — Unified Audit & User Activity Management

> **Modul**: Unified Audit & User Activity Management  
> **Status**: Approved PRD  
> **Target Pengguna**: Super-Admin, Administrator Sistem, Auditor TI, Pimpinan Kecamatan/Kelurahan  

---

## 1. Visi Produk & Latar Belakang Bisnis

Dalam penyelenggaraan pelayanan perizinan dan non-perizinan perkotaan (PATEN Kota Pekanbaru), akuntabilitas aparatur pemerintah dan keterlacakan sistem informasi merupakan amanat hukum yang diatur dalam **Peraturan Walikota Pekanbaru Tahun 2026** serta **Undang-Undang No. 27 Tahun 2022 tentang Pelindungan Data Pribadi (UU PDP)**.

Sebelumnya, administrator menghadapi tantangan besar:
1. **Tidak Ada Rekam Jejak Aktivitas Operasional**: Ketika pemohon mengeluhkan status permohonannya berubah atau berkasnya diakses, sistem tidak dapat menjawab siapa petugas yang membuka dokumen tersebut jika petugas tidak melakukan update status database.
2. **Fragmentasi Log**: Informasi keamanan tersebar di Security Center, audit mutasi di Advanced Audit Trail, dan audit hak akses di IAM Center.
3. **Pencatatan Ganda & Pemborosan Sumber Daya**: Peristiwa login tercatat di dua tabel berbeda dengan format yang berlainan.

**Visi Produk**: Membangun **Unified Audit & User Activity Management** sebagai pusat kendali pengawasan 360 derajat yang merekam seluruh interaksi pengguna, mutasi data, dan insiden keamanan secara terintegrasi, transparan, anti-manipulasi, dan mematuhi regulasi tata kelola pemerintahan digital modern.

---

## 2. Tujuan Bisnis & Sasaran Terukur (Business Goals & KPIs)

| Sasaran Bisnis (Goal) | Indikator Kinerja Utama (KPI) | Target Kinerja |
|---|---|---|
| **Keterlacakan Operasional Penuh** | Persentase aksi verifikasi, unduh, dan ekspor yang memiliki jejak aktor & IP | **100% Tercatat** |
| **Peniadaan Data Duplikat** | Rasio duplikasi log autentikasi | **0% Duplikasi (Single Ingestion)** |
| **Integritas Anti-Manipulasi** | Keberhasilan verifikasi rantai kriptografis SHA-256 | **100% Valid & Tamper-Evident** |
| **Performa Sistem Tanpa Latensi Tambahan** | Overhead waktu respons HTTP akibat proses logging audit | **< 5 ms (Diproses Asinkron via Queue)** |
| **Kecepatan Investigasi Insiden** | Waktu yang dibutuhkan admin untuk menelusuri riwayat 1 pengguna (Timeline 360°) | **< 3 detik (Sebelumnya > 2 menit berpindah menu)** |
| **Kepatuhan Regulasi UU PDP & Perwako** | Pemenuhan audit log akses PII dan hak subjek data | **100% Kepatuhan (Compliance Ready)** |

---

## 3. Ruang Lingkup Sistem (System Scope)

### In-Scope (Dalam Lingkup):
1. Pembangunan antarmuka **Log Aktivitas Pengguna (User Activity Log)** dengan visual yang identik dengan acuan IAM Audit Log.
2. Pembangunan **User Activity Timeline 360°** pada halaman Detail Pengguna (`/system/users/detail/{id}`).
3. Konsolidasi pipeline login/logout agar tidak terjadi duplicate insert di `iam_login_history` dan `security_events`.
4. Perbaikan dan pembersihan kode ganda di `AppServiceProvider.php`.
5. Pengintegrasian tab navigasi terpadu di Pusat Audit Trail Sistem (`/system/advanced-audit-trail`).
6. Penyediaan kemampuan filter terpadu, pencarian debounced, dan ekspor laporan berkas (Excel/CSV).
7. Penataan ulang navigasi sidebar di `config/sidebar.php` sesuai Opsi C.

### Out-of-Scope (Di Luar Lingkup):
1. Mengubah struktur autentikasi dasar Fortify / Jetstream.
2. Mengubah business logic verifikasi e-Surat atau alur TTE yang sudah berjalan.
3. Membangun sistem analitik trafik web baru (analitik pengunjung publik tetap dikelola oleh `VisitorDeviceCenter` berbasis `shetabit/visitor`).
