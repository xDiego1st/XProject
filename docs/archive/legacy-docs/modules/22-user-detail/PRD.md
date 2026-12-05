# User Detail Page — Module PRD

## Module 22: User Detail Page

> **Priority**: P2 (Enhancement) | **Sprint**: 6.2  
> **Role Access**: SUPER-ADMIN, ADMIN (Level 7+) untuk melihat detail user lain. USER hanya dapat melihat profilnya sendiri.

---

## 1. Overview

**User Detail Page** adalah modul halaman khusus yang menampilkan informasi komprehensif mengenai profil dan aktivitas seorang pengguna di dalam sistem. Halaman ini berfungsi sebagai pusat pantauan (hub) bagi administrator untuk menganalisa jejak rekam, status keamanan akun, serta riwayat interaksi pengguna tanpa harus berpindah-pindah ke modul audit trail umum.

### 1.1 Problem Statement
- Administrator kesulitan mendapatkan gambaran utuh tentang aktivitas seorang pengguna karena data tersebar di berbagai tabel (users, audit trail, login log, dsb).
- Pemeriksaan keamanan akun (seperti status 2FA, kapan terakhir password diubah, dan history login terakhir) membutuhkan query database manual.
- Tidak ada antarmuka terpusat bagi HR/Admin untuk meninjau riwayat perubahan krusial yang dilakukan oleh seorang pegawai/user tertentu dalam sistem.

### 1.2 Solution
Membangun halaman **Detail User** yang bersifat dinamis dan tab-based:
- **Comprehensive Profile**: Menampilkan biodata dasar, role, OPD/instansi, dan status akun secara visual.
- **Security & Login Activity**: Menampilkan log riwayat login, perangkat/browser yang digunakan, dan status fitur keamanan akun.
- **User Specific Audit Trail**: Menarik histori aktivitas spesifik yang dilakukan oleh pengguna (menggunakan tabel audit trail).
- **Tabbed Interface**: Mengelompokkan informasi ke dalam tab (Profile, Login History, Audit Trail, Settings) agar antarmuka tetap bersih dan mudah dibaca.

---

## 2. Fitur Utama

### 2.1 Ringkasan Profil (Header Section)
- **User Card**: Menampilkan Foto Avatar (jika ada) atau inisial nama, Nama Lengkap, Email, Username, Role, dan badge Status (Aktif/Non-Aktif).
- **Key Metrics**: Informasi cepat mengenai tanggal bergabung (Dibuat pada), tanggal login terakhir, dan jumlah aktivitas di bulan ini.

### 2.2 Tabbed Content Area
Halaman ini menggunakan antarmuka berbasis Tab (`State-Preserving Tabs` menggunakan Alpine.js sesuai standar `AI-Implementation.md`) yang berisi:

#### A. Tab Informasi Pribadi & Pekerjaan
- Menampilkan data detail user: NIK, Kecamatan, Kelurahan, RW, Unit Kerja / OPD Asal, dan level hierarki role.
- Informasi kontak (No. HP, Email).

#### B. Tab Aktivitas Login (Login History)
- Menampilkan tabel riwayat login pengguna.
- Kolom: Waktu Login, IP Address, User Agent (Browser/OS), Status Login (Sukses/Gagal).
- Mendukung fitur pagination khusus untuk log login.

#### C. Tab Audit Trail Pribadi (User Activity Log)
- Menampilkan aktivitas operasional yang dilakukan user di dalam aplikasi (Create, Update, Delete) berdasarkan tabel `audit_trails`.
- Kolom: Waktu, Modul/Entitas yang diubah, Deskripsi Aktivitas, dan perubahan Data (Before/After) dalam bentuk modal pop-up.

#### D. Tab Keamanan & Pengaturan (Admin Only)
- Menampilkan status keamanan: 2FA Aktif/Nonaktif, tanggal terakhir ganti password.
- Action Buttons khusus admin: Paksa Reset Password, Cabut Sesi (Force Logout), Buka Blokir Akun, dll.

---

## 3. Struktur Komponen & Routing

### 3.1 Routing & Navigation
- **Route**: `/system/users/detail/{uuid}` (atau `{id}`).
- **Breadcrumb**: Mendaftarkan `Breadcrumbs::for('user.detail', ...)` di `routes/breadcrumbs.php`.

### 3.2 Struktur Komponen Livewire
- `PageUserDetail` (sebagai komponen utama yang menampung layout dan state activeTab).
- `TableUserLoginHistory` (Child component: merender datatable riwayat login).
- `TableUserAuditTrail` (Child component: merender datatable histori aktivitas).

---

## 4. Acceptance Criteria

- [ ] **Routing & Layout**: Rute `/system/users/detail/{id}` berhasil dibuat dan merender komponen Livewire utama dengan layout standar admin (`layouts.base`). Breadcrumb terdaftar tanpa error.
- [ ] **Profil Header**: Card profil menampilkan informasi dasar user (Nama, Email, Role, Status) dengan benar.
- [ ] **State-Preserving Tabs**: Implementasi tab menggunakan Alpine.js (`x-data="{ activeTab: 'profile' }"`) berhasil berjalan tanpa me-reset state komponen di dalamnya (sesuai aturan `3s` AI-Implementation).
- [ ] **Riwayat Login**: Tab Login History berhasil menarik data riwayat login milik spesifik ID user tersebut dengan paginasi.
- [ ] **Riwayat Aktivitas**: Tab Audit Trail berhasil memfilter log audit berdasarkan `user_id` yang sedang dilihat.
- [ ] **Keamanan Data**: Pengguna non-admin tidak dapat mengakses halaman detail milik orang lain (menggunakan `Gate` atau Middleware).
