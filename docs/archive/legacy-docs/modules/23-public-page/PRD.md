# Public Page — Module PRD

## Module 23: Halaman Publik (Public Page)

> **Priority**: P2 (Enhancement) | **Sprint**: 6.3  
> **Role Access**: PUBLIC (Guest)

---

## 1. Overview

**Halaman Publik (Public Page)** adalah modul yang menangani halaman depan aplikasi (landing page) yang diakses oleh pengguna sebelum melakukan login. Modul ini bertujuan untuk menyajikan informasi layanan yang disediakan oleh UPT PAL Dinas PUPR Kota Pekanbaru (LLTT), sekaligus menjadi gerbang masuk atau navigasi ke pendaftaran pengaduan dan layanan publik lainnya.

### 1.1 Problem Statement
- Sebelumnya, pengguna yang mengakses halaman utama (`/`) langsung dialihkan ke halaman login, sehingga tidak ada informasi publik yang ditampilkan bagi pengunjung biasa.
- Diperlukan halaman landing page yang menarik dan informatif (menggunakan template `home-custom.html`) yang responsif dan memuat layanan, artikel, kontak, dan kegiatan terkini instansi.

### 1.2 Solution
Mengimplementasikan template HTML yang telah disediakan menjadi komponen Livewire (serta layout Blade):
- **Layout Terpisah**: Membuat layout frontend (`public.blade.php`) agar CSS, JS, dan struktur dasar halaman publik terisolasi dari layout dashboard admin.
- **Komponen Home**: Memecah halaman menjadi komponen Livewire (`App\Livewire\Public\Home`) yang akan diakses melalui rute root (`/`).
- **Migrasi Asset**: Memindahkan aset frontend ke direktori yang tidak bentrok dengan aset backend (`public/front-assets`).

---

## 2. Fitur Utama

### 2.1 Halaman Utama (Beranda)
- **Hero Section**: Menampilkan banner dengan animasi dan judul utama LLTT Kota Pekanbaru.
- **Tentang Kami**: Informasi singkat mengenai program Layanan Penyedotan Lumpur Tinja Terjadwal.
- **Layanan**: Daftar layanan yang disediakan (Pelanggan Perpipaan, Non Perpipaan, Instansi Pemerintah, Fasilitas Komersial).
- **Proyek/Dokumentasi**: Slider kegiatan lapangan.
- **Berita/Artikel Terkini**: Daftar berita terbaru.

### 2.2 Integrasi Layout
- **Header & Footer**: Menggunakan desain dari template. Terdapat tombol navigasi cepat untuk login, pendaftaran layanan, atau pengaduan.
- **Isolasi Aset**: Semua file CSS (Bootstrap, Swiper, dsb) dan JS (jQuery, dsb) untuk template publik dimuat khusus di layout `public.blade.php` menggunakan direktori `front-assets`.

---

## 3. Struktur Komponen & Routing

### 3.1 Routing & Navigation
- **Route**: `Route::get('/', \App\Livewire\Public\Home::class)->name('home')`

### 3.2 Struktur Komponen Livewire
- `Home` (`App\Livewire\Public\Home`) sebagai komponen utama halaman depan.
- Menggunakan layout `components.layouts.public`.
- View komponen berada di `resources/views/livewire/public/home.blade.php`.

---

## 4. Acceptance Criteria

- [ ] **Routing**: Saat mengakses URL `/`, pengunjung disajikan halaman publik (landing page) tanpa di-redirect ke halaman login.
- [ ] **Tampilan**: Halaman memuat template HTML dengan benar (semua gambar, CSS, dan file JavaScript termuat dari `front-assets` tanpa terjadi 404).
- [ ] **Layouting**: Halaman publik memiliki layout mandiri (`public.blade.php`) dan tidak memengaruhi atau terpengaruh oleh desain dashboard admin.
- [ ] **Navigasi**: Halaman login (jika diperlukan) tetap bisa diakses secara manual melalui rute `/login`.
