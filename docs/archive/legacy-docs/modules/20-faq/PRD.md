# FAQ Management — Module PRD

## Module 20: FAQ Management

> **Priority**: P2 (Enhancement) | **Sprint**: 6.2  
> **Role Access**: SUPER-ADMIN (Level 8) untuk pengaturan FAQ, Publik / USER untuk melihat FAQ.

---

## 1. Overview

**FAQ Management** adalah modul untuk mengelola daftar Pertanyaan yang Sering Diajukan (Frequently Asked Questions). Modul ini memungkinkan administrator untuk menambah, mengubah, mengurutkan, dan menghapus pertanyaan beserta jawabannya secara dinamis melalui antarmuka admin, sehingga informasi bantuan untuk pengguna selalu *up-to-date* tanpa perlu campur tangan *developer*.

### 1.1 Problem Statement
- Pengguna sering menanyakan pertanyaan dasar yang sama secara berulang ke layanan dukungan atau kontak.
- Teks FAQ yang bersifat statis (hardcoded di Blade) menyulitkan admin apabila ada pembaruan kebijakan atau informasi baru.
- Belum ada sarana terpusat bagi pengguna publik untuk mencari jawaban instan terkait sistem/aplikasi.

### 1.2 Solution
Membangun modul **FAQ Management** berbasis *database*:
- **CRUD Terpusat**: Antarmuka bagi admin untuk membuat, membaca, memperbarui, dan menghapus FAQ.
- **Manajemen Visibilitas**: Menyediakan *toggle* status aktif/nonaktif untuk FAQ tertentu.
- **Frontend Interaktif**: Menampilkan FAQ yang aktif ke publik menggunakan komponen *Accordion* yang responsif.

---

## 2. Fitur Utama

### 2.1 Manajemen Data FAQ (Backend)
- **Tabel Data FAQ**: Halaman yang menampilkan seluruh data FAQ, dilengkapi fitur pencarian (search) dan pagination menggunakan komponen Datatable Livewire.
- **Tambah/Edit FAQ**: Form input modal dinamis untuk mengisi `Pertanyaan` (Question) dan `Jawaban` (Answer). Form jawaban dapat menggunakan *textarea* multi-baris.
- **Status Publikasi**: Fitur (Toggle switch) *Active/Inactive* untuk menyalakan/mematikan FAQ tanpa harus menghapus data dari *database*.
- **Sort/Order (Opsional)**: Kolom untuk mengatur urutan prioritas FAQ agar admin bisa memosisikan pertanyaan terpenting di urutan paling atas.

### 2.2 Tampilan Pengguna Publik (Frontend)
- **Komponen Accordion**: Data FAQ akan ditarik dari database (dengan kriteria `is_active = true`) lalu dirender di halaman publik atau halaman bantuan. Komponen *Accordion* (buka-tutup) memastikan halaman tidak terlalu panjang dan mudah dibaca.
- **Empty State**: Jika tidak ada FAQ yang aktif, halaman secara otomatis menyembunyikan section FAQ atau menampilkan teks "Belum ada pertanyaan sering diajukan saat ini."

---

## 3. Struktur Database (Proposed)

Tabel `faqs`:
- `id` (Primary Key, UUID / BigInt)
- `question` (string, max 255) - Kolom pertanyaan.
- `answer` (text) - Kolom jawaban panjang.
- `is_active` (boolean, default: true) - Penentu apakah FAQ ini tayang di publik atau tidak.
- `order_column` (integer, default: 0) - (Opsional) untuk pengurutan manual posisi FAQ.
- `created_at`, `updated_at`, `deleted_at` (opsional untuk soft delete).

---

## 4. Acceptance Criteria

- [ ] **Migration & Model**: Tabel `faqs` ter-migrasi dengan benar dan Model Eloquent `Faq` sudah didefinisikan beserta atribut `$fillable`.
- [ ] **Menu Admin**: Terdapat sub-menu "FAQ Management" di bawah menu manajemen web atau admin yang bisa diakses oleh `SUPER-ADMIN`.
- [ ] **Proses CRUD Lengkap**: Admin dapat menambah FAQ baru, mengubah pertanyaan/jawaban, dan menghapus FAQ via modal Livewire tanpa menyebabkan halaman utuh ter-*reload*.
- [ ] **Toggle Status**: Mengubah status aktif/non-aktif pada Datatable otomatis tersimpan ke *database*.
- [ ] **Render Publik Berhasil**: Halaman publik (misalnya Landing Page / `public.blade.php`) berhasil merender daftar FAQ dari *database* menggunakan UI *Accordion*, dan hanya FAQ dengan status `is_active` yang akan tampil.
