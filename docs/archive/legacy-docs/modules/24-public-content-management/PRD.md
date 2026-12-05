# Product Requirement Document (PRD)

# Modul 24: Manajemen Konten Publik (Public Content Management System / CMS)

> **Document ID**: `PRD-MOD-24-PUBLIC-CMS-01`  
> **Module Number**: 24  
> **Priority**: P1 (High Enhancement) | **Sprint**: 6.4 | **Estimated Effort**: 10 Man-Days  
> **Role Access**: `SUPER-ADMIN`, `Admin UPT PAL`, `Kepala UPT PAL` *(Akses Publik / Guest hanya untuk membaca tampilan frontend)*  
> **Target Compliance**: Kaiser Edition / DashLite Admin Design System, Livewire v3, Tailwind/Bootstrap Hybrid, Responsive Mobile-First Public UI  

---

## 1. Executive Summary & Problem Statement

### 1.1 Latar Belakang (Current State)
Saat ini halaman beranda publik (`/`) dan halaman informasi publik (seperti Berita di `/berita` dan `/berita/{slug}`) pada aplikasi UPT PAL Dinas PUPR Kota Pekanbaru telah diintegrasikan menggunakan template visual yang elegan (`components.layouts.public`). Namun, seluruh konten yang ada di dalamnya masih berstatus **statis (hardcoded di dalam file Blade)**:
1. **Banner Hero Statis:** Teks judul, subjudul, gambar latar belakang, dan tombol aksi (*CTA*) tertulis mati di file Blade, sehingga perubahan pengumuman atau promosi program baru memerlukan campur tangan programmer.
2. **Section Tentang Kami (About Us) Tidak Fleksibel:** Foto dokumentasi instansi, link video YouTube pengenalan program, butir-butir keunggulan layanan, kontak telepon 24/7, serta foto dan profil Kepala UPT PAL masih berupa aset statis.
3. **Showcase Layanan Terbaik Kaku:** Kartu layanan publik yang tampil di beranda belum terhubung langsung secara dinamis dengan master data layanan atau konfigurasi sorotan promo.
4. **Proyek & Dokumentasi Kegiatan Lapangan:** Slider kegiatan operasional di lapangan masih menggunakan gambar dan teks dummy, tidak mencerminkan kegiatan riil penyedotan dan pemeliharaan IPAL terkini oleh tim UPT PAL.
5. **Artikel & Berita Belum Memiliki CMS:** 
   - Halaman berita di beranda dan halaman berita publik (`/berita`) masih memuat data statis tanpa database.
   - Belum ada sarana *Rich Text Editor* bagi admin untuk menulis rilis pers resmi, sosialisasi, atau edukasi sanitasi.
   - Belum memiliki sistem kategori dan tag, tidak ada penghitung jumlah pembaca (*view counter*), dan belum dilengkapi tombol berbagi (*share*) ke media sosial.
   - Halaman berita publik saat ini belum optimal untuk perangkat ponsel (*mobile friendly*) dan perlu dipercantik dengan sentuhan warna yang menarik (*colorful*) sesuai identitas UPT PAL Pekanbaru.
6. **Wrapper Banner Desktop Halaman Dalam Statis:** Komponen `breadcumb-wrapper` pada desktop di setiap halaman publik (seperti halaman Berita, Pengaduan, Pemesanan, dsb.) memiliki latar belakang seragam dan tidak dapat dikustomisasi per halaman melalui antarmuka admin.

### 1.2 Target Solusi (Target State)
Membangun **Modul 24: Manajemen Konten Publik (Public CMS)** yang terpusat di dalam panel admin backoffice, dengan ketentuan:
1. **Dedicated Backoffice Menu:** Menu utama bernama **"Konten Publik"** di sidebar admin dengan sub-menu (*inner children*) yang terorganisir untuk setiap section publik.
2. **Strict Role-Based Access Control (RBAC):** Modul ini **hanya dapat dikelola oleh 3 peran**:
   - `SUPER-ADMIN`
   - `Admin UPT PAL`
   - `Kepala UPT PAL`  
   *(Pengguna publik, Operator, Helper, dan Petugas Lapangan tidak memiliki akses ke antarmuka kelola konten ini).*
3. **Dynamic Public Landing Page:** Mengubah `home.blade.php` agar membaca seluruh konten secara dinamis dari database/pengaturan dengan mekanisme *fallback* ke data default jika database belum diisi.
4. **Full-Featured News/Article Engine:** 
   - Pengelolaan Berita dengan *Rich Text Editor*, multi-kategori, multi-tag, upload gambar sampul berkualitas tinggi.
   - Menghilangkan kolom/fitur komentar (*no comment section*) demi menjaga kebersihan konten dari spam.
   - Dilengkapi *Social Media Share Bar* instan (WhatsApp, Facebook, Twitter/X, Telegram, LinkedIn, Salin Tautan).
   - Dilengkapi *Hit/View Counter* yang akurat berbasis sesi/IP pengunjung unik.
   - Merombak tampilan `/berita` dan `/berita/{slug}` menjadi ultra-responsif, ramah ponsel masyarakat, bergradasi cerah (*colorful*), dan nyaman dibaca.
5. **Desktop Wrapper Banner Customizer:** Fitur pengelolaan gambar latar belakang, judul, dan overlay motif banner desktop per halaman publik secara visual melalui UI.

---

## 2. Hak Akses & Matriks Otorisasi (RBAC)

Modul Konten Publik memiliki aturan keamanan ketat sesuai arahan organisasi:

| Role Pengguna | Akses Menu Backoffice | Tambah / Edit Konten | Publikasi / Unpublish | Hapus Konten | Lihat Frontend Publik |
|---|:---:|:---:|:---:|:---:|:---:|
| **SUPER-ADMIN** | ✅ Penuh | ✅ Ya | ✅ Ya | ✅ Ya | ✅ Ya |
| **Admin UPT PAL** | ✅ Penuh | ✅ Ya | ✅ Ya | ✅ Ya | ✅ Ya |
| **Kepala UPT PAL** | ✅ Penuh | ✅ Ya | ✅ Ya | ✅ Ya | ✅ Ya |
| **Operator / Helper** | ❌ Ditolak (403) | ❌ Tidak | ❌ Tidak | ❌ Tidak | ✅ Ya (Tampilan Publik) |
| **Masyarakat (Guest/User)** | ❌ Ditolak (403) | ❌ Tidak | ❌ Tidak | ❌ Tidak | ✅ Ya (Tampilan Publik) |

> [!IMPORTANT]
> Seluruh rute backoffice untuk modul ini dilindungi oleh middleware:
> `['auth', 'verified', 'role:SUPER-ADMIN|Admin UPT PAL|Kepala UPT PAL']`.

---

## 3. Struktur Menu Backoffice (Sidebar Hierarchy)

Di dalam file konfigurasi `config/sidebar.php`, modul ini diletakkan di bawah heading baru dengan hierarki menu berikut:

```
MANAJEMEN KONTEN PUBLIK
└── 🌐 Konten Publik (Parent Menu)
    ├── 🖼️ Banner Hero & Wrapper      (/system/public/hero)
    ├── 🏢 Tentang Kami (About Us)     (/system/public/about)
    ├── ⭐ Layanan Unggulan            (/system/public/services)
    ├── 📷 Proyek & Kegiatan           (/system/public/projects)
    └── 📰 Artikel & Berita            (/system/public/articles)
        ├── 📑 Semua Berita            (/system/public/articles)
        └── 🏷️ Kategori & Tag          (/system/public/articles/categories)
```

---

## 4. Rincian Fitur & Spesifikasi Teknis

### 4.1 Section 1: Banner Hero (Beranda)
* **Tujuan**: Mengelola banner utama di bagian paling atas halaman beranda, baik satu banner utama maupun multi-slide slider.
* **Fitur & Field Pengelolaan**:
  - **Daftar Slide Banner**: Menampilkan tabel/kartu slide yang aktif dan tidak aktif, tombol ubah urutan (*drag & drop* atau input angka order).
  - **Form Tambah/Edit Slide**:
    - `hero_title` (Judul Utama - text, max 150): Mendukung pemisahan baris dengan styling tegas (misal: "Layanan Penyedotan Lumpur Tinja Secara Terjadwal").
    - `hero_subtitle` (Subjudul/Instansi - text, max 200): Misal "UPT PAL Dinas Pekerjaan Umum dan Penataan Ruang Kota Pekanbaru".
    - `cta_text` (Label Tombol Aksi - text, max 50): Default "Ajukan Layanan".
    - `cta_url` (Tautan Tombol Aksi - text): Default mengarah ke `route('booking')`.
    - `bg_image` (Gambar Latar - file upload, format WebP/JPG/PNG, max 2MB, dimensi rekomendasi 1920x800px).
    - `is_active` (Status Aktif - toggle switch).
    - `order_column` (Urutan - integer).
  - **Tautan Media Sosial Banner**: Pengaturan link media sosial yang menempel di pojok banner hero (Facebook, Instagram, Twitter/X, YouTube).

---

### 4.2 Section 2: Tentang Kami (About Us) & Video Profil
* **Tujuan**: Memperkenalkan UPT PAL, program LLTT, armada, video resmi edukasi, serta figur Kepala UPT PAL.
* **Fitur & Field Pengelolaan**:
  - **Media & Foto**:
    - `photo_1` (Foto Utama 1 - upload): Foto sisi kiri atas (default: `about_6_1_new.jpg`).
    - `photo_2` (Foto Pendukung 2 - upload): Foto sisi kanan bawah (default: `about_6_2_new.jpg`).
    - `badge_text` (Teks Melingkar pada Tag Foto): Misal "UPT PAL PUPR Pekanbaru".
  - **Video YouTube Interaktif**:
    - `youtube_video_url` (URL Video YouTube): Mendukung link standar (`https://www.youtube.com/watch?v=...`) maupun shortlink (`https://youtu.be/...`).
    - Sistem secara otomatis memvalidasi dan memutar video di dalam modal *lightbox / popup video* saat pengunjung menekan tombol *Play*.
  - **Konten Narasi**:
    - `section_badge` (Badge Kecil): Default "About Us".
    - `section_title` (Judul Section): Default "Tentang LLTT Pekanbaru".
    - `description` (Deskripsi Lengkap): Paragraf penjelasan program kerja sanitasi aman berkelanjutan.
  - **Poin Keunggulan (Checklist Repeater)**:
    - Pengguna dapat menambah, mengedit, dan menghapus butir poin keunggulan (default: *Layanan Resmi Pemerintah, Terjadwal & Berkala, Armada Profesional & Memadai, Menjaga Lingkungan Pekanbaru*).
  - **Kontak & Call Center 24/7**:
    - `call_title` (Judul Tombol): "Call Us 24/7" / "Hubungi Call Center".
    - `call_number` (Nomor Telepon): Nomor hotline resmi yang dapat diklik langsung (*tel: / wa.me*).
  - **Profil Kepala UPT PAL**:
    - `leader_avatar` (Foto Pejabat): Foto resmi Kepala UPT PAL.
    - `leader_name` (Nama Pejabat): Nama lengkap beserta gelar.
    - `leader_title` (Jabatan/Instansi): "Kepala UPT PAL Dinas PUPR Kota Pekanbaru".

---

### 4.3 Section 3: Layanan Terbaik Untuk Anda (Services Showcase)
* **Tujuan**: Memaparkan 4 atau lebih pilar layanan utama UPT PAL di halaman muka agar masyarakat langsung memahami cakupan layanan.
* **Fitur & Field Pengelolaan**:
  - **Header Section**:
    - Subtitle ("Layanan Kami"), Title ("Layanan Terbaik Untuk Anda"), Narasi Ringkas.
    - Tombol CTA Header ("Daftar Sekarang" -> diarahkan ke pendaftaran booking).
  - **Daftar Kartu Layanan (CRUD Showcase Items)**:
    - `service_code_label` (Nomor Urut Box, misal: "01", "02").
    - `title` (Nama Layanan: misal "Pelanggan Perpipaan", "Pelanggan Non Perpipaan", "Instansi Pemerintah", "Fasilitas Komersial").
    - `icon_class` (Ikon FontAwesome/Flaticon, misal `fal fa-water`, `fal fa-truck`, `fal fa-building`, `fal fa-industry`).
    - `cover_image` (Gambar Latar Kartu - upload, resolusi 600x400px).
    - `short_description` (Keterangan singkat layanan).
    - `target_url` (Tautan saat kartu diklik, default mengarah ke form pemesanan layanan terkait).
    - `is_active` (Toggle aktif/nonaktif).
    - `order_column` (Urutan penampilan pada slider).

---

### 4.4 Section 4: Proyek & Kegiatan Terkini (Dokumentasi Lapangan)
* **Tujuan**: Menampilkan bukti nyata kerja lapangan tim UPT PAL dalam bentuk slider dokumentasi interaktif.
* **Fitur & Field Pengelolaan**:
  - **Header Section**: Subtitle ("Dokumentasi Lapangan"), Title ("Proyek & Kegiatan Terkini").
  - **CRUD Item Dokumentasi Lapangan**:
    - `title` (Judul Kegiatan, contoh: "Pemeliharaan IPAL Domestik", "Penyedotan Massal Kawasan Perumahan", "Inspeksi Pipa Induk").
    - `category_tag` (Kategori Singkat, contoh: "Modern Construction", "Perawatan Berkala", "Tanggap Darurat").
    - `documentation_image` (Foto Dokumentasi Lapangan Asli - upload, WebP/JPG, 800x600px).
    - `activity_date` (Tanggal Kegiatan Dilaksanakan).
    - `description` (Ringkasan aktivitas yang dilakukan oleh petugas).
    - `is_featured` (Tampilkan di slider beranda).
    - `order_column` (Urutan prioritas slide).

---

### 4.5 Section 5: Artikel & Berita (Full CMS, Mobile-Friendly & Colorful UI)
* **Tujuan**: Menyediakan portal publikasi berita, rilis resmi dinas, tips sanitasi, dan sosialisasi kepada masyarakat dengan desain berkelas, cerah (*colorful*), dan nyaman dibuka di ponsel pintar (*smartphone*).
* **Karakteristik & Ketentuan Khusus**:
  1. **Rich Text Editor**: Form input berita menggunakan editor teks kaya (mendukung format bold/italic, heading H2/H3, bullet points, blockquote, penambahan gambar di dalam teks, dan tautan).
  2. **No Comment Policy**: Halaman berita **tidak menyediakan form atau daftar komentar** demi keamanan dari spam dan menjaga konten tetap netral dan satu arah dari instansi.
  3. **Multi-Channel Social Sharing Bar**:
     - Pengunjung dapat membagikan berita dengan satu sentuhan ke:
       * 🟢 WhatsApp (`https://api.whatsapp.com/send?text=...`)
       * 🔵 Facebook (`https://www.facebook.com/sharer/sharer.php?u=...`)
       * ⚫ X / Twitter (`https://twitter.com/intent/tweet?text=...&url=...`)
       * 🔷 Telegram (`https://t.me/share/url?url=...&text=...`)
       * 💼 LinkedIn (`https://www.linkedin.com/sharing/share-offsite/?url=...`)
       * 📋 Salin Tautan (Copy Link to Clipboard) dengan notifikasi pop-up / toast konfirmasi berhasil.
  4. **Kategori & Tag Berwarna-Warni (*Colorful Taxonomy*)**:
     - Setiap artikel terikat pada satu Kategori Utama (dengan palet warna tersendiri, misal: *Inovasi = Oranye Jingga*, *Kegiatan = Hijau Emerald*, *Pengumuman = Biru Safir*, *Tips Sanitasi = Ungu/Teal*).
     - Artikel dapat memiliki beberapa Tag pencarian (*misal: #SedotTinja, #PekanbaruBersih, #PUPR, #Sanitasi*).
  5. **Hit & View Counter (Statistik Pembaca)**:
     - Field `views_count` bertambah secara otomatis setiap kali halaman detail diakses oleh pengguna unik (menggunakan cookie/session locking 2 jam agar tidak terjadi spam refresh).
     - Menampilkan badge jumlah pembaca di kartu beranda, list berita, dan header detail berita (contoh: `👁️ 1.250 Dilihat`).
  6. **Pembaruan Halaman Publik Berita (`/berita` & `/berita/{slug}`)**:
     - **Tampilan Mobile-Friendly**: Dioptimalkan khusus untuk layar 360px – 430px (layar Android/iOS umum masyarakat). Jarak sentuh tombol nyaman (*touch target >= 44px*), ukuran huruf mudah dibaca (*fluid typography*).
     - **Tema Colorful & Cantik**: Menggunakan aksen warna gradien modern yang selaras dengan tema superapp UPT PAL (tersedia varian gradien Hijau UPT PAL dan Biru Modern), kartu melengkung (*rounded 20px - 24px*), bayangan halus (*soft elevation shadow*), dan efek transisi lembut.
     - **Fitur Halaman List (`/berita`)**:
       * Bar pencarian berita interaktif Livewire.
       * Filter tombol pill kategori yang dapat digeser (*horizontal swipeable category pills* di mobile).
       * Berita Utama Unggulan (*Featured Hero News Card*).
       * Grid berita terbaru dengan pagination dinamis tanpa reload halaman penuh.
     - **Fitur Halaman Detail (`/berita/{slug}`)**:
       * Gambar sampul lebar dengan tombol melayang kembali (*back button overlay*).
       * Header artikel: Badge kategori berwarna, tanggal publikasi, nama penulis/editor (Admin UPT PAL), dan indikator jumlah pembaca.
       * Konten artikel bersih dengan tipografi bersahabat, penyorotan kutipan (*quote box*), dan gambar responsif.
       * Tombol aksi Berbagi ke Media Sosial di bagian bawah artikel.
       * Navigasi artikel sebelumnya & selanjutnya (*Previous / Next Story*).
       * Rekomendasi 3 berita terkait (*Related Articles*).

---

### 4.6 Section 6: Wrapper Banner Desktop Terpadu (Digabungkan ke Menu Banner Hero)
* **Tujuan**: Mengatur banner wrapper desktop (`breadcumb-wrapper`) yang tampil seragam di seluruh sub-halaman publik selain beranda (seperti halaman Berita, Pendaftaran Layanan, Pengaduan, Profil Akun, FAQ, Syarat & Ketentuan, dsb.) langsung melalui antarmuka admin yang terpadu di menu Banner Hero.
* **Karakteristik & Ketentuan Arsitektur**:
  - **1 Banner Wrapper untuk Semua Halaman**: Seluruh halaman publik berbagi 1 setelan gambar latar (*background*), motif overlay, dan opasitas yang sama persis. Tidak ada pengaturan berbeda per rute/halaman demi konsistensi visual instansi dan kemudahan pengelolaan.
  - **Judul Halaman Dinamis Otomatis**: Teks judul besar di dalam wrapper banner otomatis menyesuaikan nama halaman aktif yang sedang diakses pengguna publik (misal: "Artikel & Berita", "Pendaftaran Layanan Sedot Tinja", dsb.).
  - **Penggabungan Menu**: Seluruh kontrol visual banner wrapper desktop digabungkan ke tab kedua pada menu **Banner Hero & Wrapper** (`/system/public/hero`), menghilangkan kebutuhan menu terpisah.
* **Fitur & Field Pengelolaan**:
  - **Live Preview 1:1**: Kotak simulasi interaktif menampilkan pratinjau langsung latar banner, motif overlay, dan tingkat transparansi secara *real-time*.
  - `bg_image`: Upload gambar latar belakang desktop (WebP/JPG/PNG, dimensi rekomendasi 1920x400px atau 1920x450px) dengan tombol reset ke bawaan.
  - `overlay_pattern`: Upload gambar motif/pola transparan (WebP/PNG) dengan tombol reset ke bawaan.
  - `overlay_opacity`: Slider tingkat kegelapan overlay (0% hingga 100%, nilai default 75% - 85%).
  - `show_breadcrumb`: Toggle switch untuk menampilkan atau menyembunyikan navigasi remah roti (*breadcrumbs* `Home > Sub-halaman`).

---

## 5. Arsitektur Database & Skema Tabel

Modul 24 menggunakan 5 tabel database khusus untuk memastikan pemisahan tanggung jawab (*separation of concerns*) yang bersih dan performa kueri yang cepat:

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                             DATABASE SCHEMA MAP                             │
├───────────────────────────────┬─────────────────────────────────────────────┤
│ 1. public_home_sections       │ Konten tunggal (Hero, About Us, dll)       │
│ 2. public_services            │ Kartu layanan unggulan di beranda           │
│ 3. public_projects            │ Kegiatan & dokumentasi lapangan             │
│ 4. public_articles & taxonomies│ Berita, Kategori, Tag & Relasinya           │
│ 5. public_page_banners        │ Wrapper banner desktop per rute halaman     │
└───────────────────────────────┴─────────────────────────────────────────────┘
```

### 5.1 Tabel `public_home_sections`
Menyimpan konfigurasi section statis dan pengaturan umum landing page dalam bentuk key-value atau record terstruktur:

| Kolom | Tipe Data | Nullable | Keterangan |
|---|---|:---:|---|
| `id` | bigint unsigned (PK) | NO | Auto Increment |
| `section_key` | varchar(50) (UNIQUE) | NO | `hero`, `about_us`, `services_header`, `projects_header`, `news_header` |
| `title` | varchar(255) | YES | Judul section |
| `subtitle` | varchar(255) | YES | Subjudul / badge section |
| `content` | text | YES | Paragraf narasi penjelasan |
| `media_1` | varchar(255) | YES | Path foto/video 1 (misal: foto about 1, hero bg) |
| `media_2` | varchar(255) | YES | Path foto 2 (misal: foto about 2) |
| `video_url` | varchar(255) | YES | URL video YouTube |
| `cta_text` | varchar(100) | YES | Label tombol aksi |
| `cta_url` | varchar(255) | YES | URL tujuan tombol aksi |
| `extra_attributes` | json | YES | Menyimpan repeater checklist, profil pejabat, no telp, link sosmed |
| `updated_by` | bigint unsigned (FK) | YES | Relasi ke `users.id` (pencatat admin terakhir) |
| `created_at`, `updated_at` | timestamp | YES | Waktu perubahan |

### 5.2 Tabel `public_services`
Menyimpan kartu layanan unggulan yang dipamerkan di beranda publik:

| Kolom | Tipe Data | Nullable | Keterangan |
|---|---|:---:|---|
| `id` | bigint unsigned (PK) | NO | Auto Increment |
| `order_number` | varchar(10) | YES | Nomor urut visual (contoh: "01", "02") |
| `title` | varchar(150) | NO | Nama layanan |
| `slug` | varchar(150) | NO | URL-friendly slug |
| `icon_class` | varchar(100) | YES | Class ikon (contoh: `fal fa-water`) |
| `cover_image` | varchar(255) | YES | Path gambar ilustrasi |
| `description` | text | YES | Deskripsi ringkas layanan |
| `action_url` | varchar(255) | YES | Tautan saat diklik (default: `/booking`) |
| `order_column` | integer | NO | Urutan tampilan kartu (default: 0) |
| `is_active` | boolean | NO | Status tampil (default: true) |
| `created_at`, `updated_at` | timestamp | YES | Timestamps |

### 5.3 Tabel `public_projects`
Menyimpan data kegiatan dan dokumentasi proyek lapangan UPT PAL:

| Kolom | Tipe Data | Nullable | Keterangan |
|---|---|:---:|---|
| `id` | bigint unsigned (PK) | NO | Auto Increment |
| `title` | varchar(200) | NO | Judul proyek / kegiatan |
| `category_tag` | varchar(100) | YES | Label kategori / lokasi (contoh: "Pemeliharaan IPAL") |
| `image_path` | varchar(255) | NO | Foto dokumentasi kegiatan |
| `activity_date` | date | YES | Tanggal pelaksanaan kegiatan |
| `description` | text | YES | Ringkasan teknis kegiatan |
| `order_column` | integer | NO | Urutan slider |
| `is_featured` | boolean | NO | Tampil di slider beranda (default: true) |
| `created_at`, `updated_at` | timestamp | YES | Timestamps |

### 5.4 Tabel Terkait Berita & Artikel
#### 5.4.1 Tabel `public_article_categories`
| Kolom | Tipe Data | Nullable | Keterangan |
|---|---|:---:|---|
| `id` | bigint unsigned (PK) | NO | Auto Increment |
| `name` | varchar(100) | NO | Nama kategori (misal: "Inovasi", "Kegiatan", "Sosialisasi") |
| `slug` | varchar(100) (UNIQUE) | NO | Slug kategori |
| `color_hex` | varchar(20) | YES | Warna badge (contoh: `#f57b25`, `#0c4a34`, `#0284c7`) |
| `is_active` | boolean | NO | Status aktif (default: true) |
| `created_at`, `updated_at` | timestamp | YES | Timestamps |

#### 5.4.2 Tabel `public_articles`
| Kolom | Tipe Data | Nullable | Keterangan |
|---|---|:---:|---|
| `id` | bigint unsigned (PK) | NO | Auto Increment |
| `category_id` | bigint unsigned (FK) | YES | Relasi ke `public_article_categories.id` |
| `author_id` | bigint unsigned (FK) | YES | Relasi ke `users.id` |
| `title` | varchar(255) | NO | Judul artikel berita |
| `slug` | varchar(255) (UNIQUE) | NO | Slug URL ramah SEO |
| `cover_image` | varchar(255) | YES | Path gambar sampul utama |
| `excerpt` | text | YES | Ringkasan singkat untuk list berita & card beranda |
| `content` | longtext | NO | Isi lengkap berita (format HTML dari Rich Text Editor) |
| `tags` | json | YES | Array string tag (contoh: `["Sanitasi", "PUPR", "LumpurTinja"]`) |
| `views_count` | bigint unsigned | NO | Jumlah pembaca (default: 0) |
| `status` | enum | NO | `draft`, `published`, `archived` (default: `published`) |
| `published_at` | datetime | YES | Waktu publikasi tayang |
| `created_at`, `updated_at` | timestamp | YES | Timestamps |

### 5.5 Tabel `public_page_banners`
Menyimpan konfigurasi wrapper banner desktop untuk setiap halaman publik:

| Kolom | Tipe Data | Nullable | Keterangan |
|---|---|:---:|---|
| `id` | bigint unsigned (PK) | NO | Auto Increment |
| `page_route` | varchar(100) (UNIQUE) | NO | Nama rute atau path (contoh: `berita`, `booking`, `pengaduan`, `faq`, `default`) |
| `title` | varchar(200) | YES | Judul besar di banner |
| `subtitle` | varchar(255) | YES | Subjudul / breadcrumb note |
| `bg_image` | varchar(255) | YES | Path file gambar latar desktop |
| `overlay_image` | varchar(255) | YES | Path file overlay motif |
| `overlay_opacity` | decimal(3,2) | NO | Nilai opacity overlay (0.00 hingga 1.00, default: 0.75) |
| `show_breadcrumb` | boolean | NO | Menampilkan navigasi breadcrumb (default: true) |
| `is_active` | boolean | NO | Status aktif (default: true) |
| `created_at`, `updated_at` | timestamp | YES | Timestamps |

---

## 6. Struktur Komponen & Routing

### 6.1 Routing Backoffice (CMS)
Semua rute pengelolaan konten publik diatur di dalam grup rute berotentikasi dan terproteksi peran:

```php
Route::middleware(['auth', config('jetstream.auth_session'), 'verified', 'restrict.user.dashboard', 'role:SUPER-ADMIN,Admin UPT PAL,Kepala UPT PAL'])
    ->prefix('system/public')
    ->name('system.public.')
    ->group(function () {
        // 1. Banner Hero
        Route::get('/hero', \App\Livewire\System\Public\HeroManager::class)->name('hero');

        // 2. Tentang Kami (About Us)
        Route::get('/about', \App\Livewire\System\Public\AboutManager::class)->name('about');

        // 3. Layanan Unggulan (Services)
        Route::get('/services', \App\Livewire\System\Public\ServicesManager::class)->name('services');

        // 4. Proyek & Kegiatan Terkini
        Route::get('/projects', \App\Livewire\System\Public\ProjectsManager::class)->name('projects');

        // 5. Artikel & Berita
        Route::get('/articles', \App\Livewire\System\Public\Article\ArticleIndex::class)->name('articles');
        Route::get('/articles/create', \App\Livewire\System\Public\Article\ArticleForm::class)->name('articles.create');
        Route::get('/articles/{id}/edit', \App\Livewire\System\Public\Article\ArticleForm::class)->name('articles.edit');
        Route::get('/articles/categories', \App\Livewire\System\Public\Article\CategoryManager::class)->name('articles.categories');

        // 6. Wrapper Banner Halaman Desktop
        Route::get('/banner-wrapper', \App\Livewire\System\Public\BannerWrapperManager::class)->name('banners');
    });
```

### 6.2 Routing Frontend Publik
Rute publik yang sudah ada tetap dipertahankan, namun komponennya diperkaya untuk membaca data dari database:

```php
// Halaman Depan Publik (Dynamic Home)
Route::get('/', \App\Livewire\Public\Home::class)->name('home');

// Halaman Berita Publik (Revamped Mobile-Friendly & Colorful)
Route::get('/berita', \App\Livewire\Public\Berita\Index::class)->name('berita');
Route::get('/berita/{slug}', \App\Livewire\Public\Berita\Detail::class)->name('berita.detail');
```

---

## 7. Desain & Antarmuka Pengguna (UI/UX Specification)

### 7.1 Panel Admin Backoffice (Kaiser / DashLite Design System)
* Mengadopsi standar desain yang sudah terbukti di modul LLTT:
  - Header halaman konsisten dengan judul tegas, remah roti (*breadcrumb*), dan tombol aksi cepat.
  - Kartu ringkasan metrik (*Metric Summary Cards*) di bagian atas daftar artikel (Total Artikel, Total Views Pembaca, Berita Tayang, Berita Draft).
  - Preview langsung (*Live Preview Thumbnail*) saat memilih gambar untuk diunggah.
  - Toggle switch Ajax instan untuk menyalakan/mematikan penayangan item di beranda tanpa reload halaman.
  - Integrasi editor teks kaya (*Rich Text Editor*) yang ringan, stabil, dan terisolasi dengan baik menggunakan Alpine.js (`x-data`, `wire:ignore`).

### 7.2 Halaman Publik Berita (`/berita` & `/berita/{slug}`)
* **Aset Warna & Gradien Modern**:
  - Mengikuti sistem tema ganda yang sudah tertanam di `public.blade.php`:
    * Varian Hijau (*Green Classic UPT PAL*): Emerald Green `#0c4a34`, Fresh Green `#15803d`, Warm Orange `#f57b25`.
    * Varian Biru (*Modern Blue Tech*): Deep Slate `#0f172a`, Royal Blue `#1d4ed8`, Sky Cyan `#38bdf8`.
* **Mobile-First Responsiveness**:
  - Layout satu kolom pada layar `< 768px` dengan margin kartu yang nyaman dan sudut membulat elegan (`border-radius: 20px`).
  - Gambar artikel menggunakan rasio aspek 16:9 dengan `object-fit: cover` agar foto dokumentasi tidak terdistorsi di layar mana pun.
  - Tombol berbagi (*Share Buttons*) di mobile ditampilkan sebagai bar horizontal melayang (*sticky footer share bar*) atau baris tombol ikon yang mudah dijangkau ibu jari (*thumb-friendly*).
* **Tipografi & Kenyamanan Membaca**:
  - Menggunakan font Google Fonts `Inter` dan `Outfit`.
  - Konten berita memiliki jarak baris (*line-height: 1.8*), warna teks kontras ramah mata (`#334155`), dan blok kutipan bergaya elegan (*blockquote* berwarna tema dengan aksen garis tebal).

---

## 8. Rencana Integrasi & Seeder Data Awal

Untuk memastikan sistem tidak kosong saat pertama kali dipasang, dibuat seeder khusus:
`PublicContentManagementSeeder` yang bertugas untuk:
1. Memindahkan seluruh teks statis yang saat ini ada di `home.blade.php` ke dalam tabel `public_home_sections` sebagai nilai bawaan (*initial seed*).
2. Memasukkan 4 kartu layanan bawaan (*Pelanggan Perpipaan, Non Perpipaan, Instansi, Komersial*) ke tabel `public_services`.
3. Memasukkan 4 dokumentasi kegiatan lapangan awal ke tabel `public_projects`.
4. Memasukkan kategori awal (*Inovasi, Kegiatan, Sosialisasi, Lingkungan*) dan 3 data berita awal beserta tag ke tabel `public_articles`.
5. Memasukkan konfigurasi banner wrapper bawaan untuk setiap rute ke tabel `public_page_banners`.

---

## 9. Kriteria Penerimaan (Acceptance Criteria)

### 9.1 Keamanan & Otorisasi
- [ ] **Role Isolation**: Menu "Konten Publik" di sidebar backoffice **hanya** muncul untuk `SUPER-ADMIN`, `Admin UPT PAL`, dan `Kepala UPT PAL`.
- [ ] **Middleware Guard**: Akses langsung melalui URL `/system/public/*` oleh peran lain (seperti Operator, Helper, atau Publik) menghasilkan respon HTTP 403 Forbidden.

### 9.2 Banner Hero
- [ ] Admin dapat mengubah judul, subjudul, teks tombol, link tombol, dan mengunggah gambar latar banner hero.
- [ ] Perubahan yang disimpan langsung terlihat saat halaman utama `/` dibuka kembali.

### 9.3 Section Tentang Kami & Video Profil
- [ ] Admin dapat mengganti 2 foto berdampingan pada section Tentang Kami.
- [ ] Admin dapat memasukkan link YouTube baru, dan saat pengunjung menekan tombol *Play* di beranda publik, video YouTube yang benar muncul di popup video tanpa error.
- [ ] Admin dapat menambah, mengedit, dan menghapus butir checklist keunggulan.
- [ ] Admin dapat memperbarui nama pejabat dan foto Kepala UPT PAL.

### 9.4 Layanan Terbaik & Dokumentasi Lapangan
- [ ] Admin dapat menambah kartu layanan baru atau menyembunyikan kartu tertentu dari beranda dengan toggle status aktif.
- [ ] Slider dokumentasi kegiatan lapangan di beranda menampilkan foto dan judul kegiatan yang telah diinput di CMS.

### 9.5 Artikel & Berita
- [ ] Admin dapat menulis artikel menggunakan Rich Text Editor dengan formatting rapi dan upload gambar sampul.
- [ ] Artikel dapat dikaitkan dengan kategori warna dan multi-tag.
- [ ] Tidak ada fitur komentar pada halaman berita (bebas komentar).
- [ ] Tautan tombol berbagi ke WhatsApp, Facebook, X, Telegram, LinkedIn, dan Salin Link berfungsi dengan baik dan memuat judul serta URL berita yang valid.
- [ ] Counter `views_count` bertambah dengan benar saat artikel dibaca, dengan proteksi anti-spam reload.
- [ ] Halaman `/berita` dan `/berita/{slug}` tampil rapi, responsif, cantik, dan nyaman diakses dari layar smartphone.

### 9.6 Desktop Wrapper Banner
- [ ] Admin dapat mengunggah gambar latar banner desktop untuk masing-masing halaman dalam (`/berita`, `/pengaduan`, `/booking`, dll).
- [ ] Pada tampilan desktop, halaman publik memuat banner yang telah disesuaikan melalui UI.

---

## 10. Roadmap Implementasi (Sprint 6.4)

| Fase | Durasi | Target Pengerjaan |
|---|:---:|---|
| **Fase 1: Database & Seeding** | 2 Hari | Pembuatan migrasi 5 tabel, Model Eloquent, dan `PublicContentManagementSeeder`. |
| **Fase 2: Backoffice Hero, About, Services, & Projects** | 3 Hari | Komponen Livewire untuk Banner Hero, Tentang Kami, Layanan Unggulan, dan Slider Proyek beserta integrasi upload file. |
| **Fase 3: CMS Berita (Articles, Categories, Tags)** | 2 Hari | Modul CRUD Berita dengan Rich Text Editor, Kategori berwarna, dan manajemen tag. |
| **Fase 4: Revamp Frontend Berita & Dynamic Home Integration** | 2 Hari | Mengubah `home.blade.php` menjadi dinamis, merombak `/berita` dan `/berita/{slug}` menjadi mobile-friendly, colorful, dan menambahkan Social Share Bar. |
| **Fase 5: Desktop Wrapper Banner & Final QA** | 1 Hari | Fitur Banner Wrapper per halaman, integrasi `breadcrumb.blade.php`, pengujian hak akses 3 role, dan verifikasi akhir. |
