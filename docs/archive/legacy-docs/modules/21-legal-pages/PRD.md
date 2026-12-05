# Legal & Help Pages — Module PRD

## Module 21: Legal & Help Pages

> **Priority**: P2 (Enhancement) | **Sprint**: 6.2  
> **Role Access**: Publik / USER untuk melihat halaman. SUPER-ADMIN untuk mengubah konten pengaturan.

---

## 1. Overview

**Legal & Help Pages** adalah modul untuk mengelola dan menampilkan halaman-halaman statis yang bersifat wajib secara hukum dan bantuan bagi pengguna, seperti **Terms & Condition** (Syarat & Ketentuan), **Privacy Policy** (Kebijakan Privasi), serta pemetaan link **Help** ke modul **FAQ** yang telah dibangun sebelumnya.

### 1.1 Problem Statement
- Halaman Login dan *footer* sistem saat ini memiliki tautan *Terms & Condition*, *Privacy Policy*, dan *Help* yang belum mengarah ke halaman mana pun (tautan kosong / `#`).
- Meng-hardcode teks kebijakan hukum ke dalam file HTML/Blade tidak disarankan karena kebijakan dapat berubah sewaktu-waktu dan membutuhkan rilis ulang aplikasi.
- Halaman *Help* sering kali diharapkan mengarah pada pusat bantuan yang dinamis, bukan sekadar teks diam.

### 1.2 Solution
- Menyimpan teks konten `Terms & Condition` dan `Privacy Policy` ke dalam sistem *key-value* `web_settings`, sehingga Admin bisa mengubahnya via _Dashboard_.
- Membuat *Seeder* awal (`LegalAndFaqSeeder`) untuk menyuntikkan data *dummy* FAQ dan teks *default* Kebijakan Privasi dan Syarat & Ketentuan.
- Membuat halaman *Blade* publik untuk me-render teks Terms & Privacy.
- Memetakan tautan **Help** langsung menuju rute FAQ atau memunculkan _Accordion_ FAQ yang sudah ada.

---

## 2. Fitur Utama

### 2.1 Dynamic Legal Pages
- **Terms & Condition Page**: Rute `/terms` yang membaca data `terms_and_condition` dari tabel `web_settings`.
- **Privacy Policy Page**: Rute `/privacy` yang membaca data `privacy_policy` dari tabel `web_settings`.

### 2.2 FAQ Integration (Help)
- Tautan **Help** pada navigasi dan footer dihubungkan ke halaman muka atau membuka modal FAQ yang telah dirender oleh modul 20.

---

## 3. Database & Seeder

- Tidak ada *Migration* baru yang dibutuhkan (memanfaatkan tabel `web_settings` dan `faqs`).
- Seeder **`LegalAndFaqSeeder`** akan dibuat untuk:
  - Menyuntikkan 3 data FAQ bawaan.
  - Menyuntikkan konfigurasi `terms_and_condition` (HTML string).
  - Menyuntikkan konfigurasi `privacy_policy` (HTML string).

---

## 4. Acceptance Criteria

- [ ] **PRD & Seeder**: Dokumen PRD terbuat dan file `LegalAndFaqSeeder` sudah tersedia serta dimasukkan ke dalam `DatabaseSeeder`.
- [ ] **Routing Publik**: Terdapat rute GET `/terms` dan `/privacy` yang bisa diakses publik.
- [ ] **Render HTML**: Halaman `/terms` dan `/privacy` merender teks HTML dengan rapi (memanfaatkan layout publik).
- [ ] **Tautan Footer**: Tautan di footer form Login sudah mengarah ke rute yang benar, dan *Help* mengarah ke FAQ.
