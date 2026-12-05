# Product Requirement Document (PRD)

# Modul 36: Showcase Informasi Layanan Publik & Sistem Manajemen Layanan UPT PAL Pekanbaru

> **Document ID**: `PRD-MOD-36-PUBLIC-SERVICE-INFO-01`  
> **Module Number**: 36  
> **Priority**: P1 (High Enhancement) | **Sprint**: 7.1 | **Estimated Effort**: 4 Man-Days  
> **Role Access**: `SUPER-ADMIN`, `Admin UPT PAL`, `Kepala UPT PAL` *(Akses Publik / Guest untuk membaca katalog dan detail informasi layanan)*  
> **Target Compliance**: Tailwind CSS 3.1 & Bootstrap Hybrid (Public), DashLite 3.x Admin Shell (Backoffice), Livewire v4, UI UX Pro Max Guideline, WCAG AAA/AA Contrast  

---

## 1. Executive Summary & Problem Statement

### 1.1 Latar Belakang (Current State)
Portal digital **SELARAS (Sistem Elektronik Layanan Air Limbah & Sanitasi Berkelanjutan)** milik **UPT Pengelolaan Air Limbah (UPT PAL) Dinas PUPR Kota Pekanbaru** memiliki fungsi utama melayani masyarakat dalam pengelolaan sanitasi air limbah domestik, baik sistem terpusat (SPALD-T perpipaan) maupun sistem setempat (SPALD-S non-perpipaan / lumpur tinja).

Namun, saat ini terdapat beberapa keterbatasan struktural dan edukasi pada antarmuka publik:
1. **Section Dokumentasi Lapangan Kurang Mengedukasi Layanan**:
   - Di halaman beranda (`home.blade.php`), terdapat section dengan subjudul *"Dokumentasi Lapangan"* dan judul *"Proyek & Kegiatan Terkini"*.
   - Section ini hanya menampilkan slider foto kegiatan lapangan umum yang sifatnya dokumentatif pasif, belum berfungsi optimal untuk memperkenalkan dan mengedukasi masyarakat Pekanbaru mengenai ragam layanan resmi yang dapat mereka ajukan.
2. **Ketiadaan Halaman Penjelasan Khusus Per Layanan**:
   - Tautan rute layanan yang ada saat ini (`/layanan/penyedotan`, `/layanan/sambungan-baru`, `/layanan/l2t2`, `/layanan/pembuangan-ipal`, dll.) langsung mengalihkan (*redirect*) pengguna ke formulir pemesanan (*booking wizard*).
   - Warga masyarakat seringkali belum memahami perbedaan antar layanan, persyaratan dokumen yang harus disiapkan, regulasi dasar hukum Perda, alur pengerjaan teknis, estimasi waktu penyelesaian (SLA), hingga simulasi tarif retribusi resmi sebelum memutuskan mengajukan layanan.
3. **Belum Ada CMS Khusus Informasi Layanan di Menu Admin UPT PAL**:
   - Pengelola UPT PAL belum memiliki sarana di panel admin untuk mengubah atau memperbarui informasi layanan secara mandiri (seperti deskripsi, persyaratan dokumen, SOP alur, tarif retribusi, dan gambar ilustrasi).
   - Berbeda dengan modul Berita/Artikel yang sudah memiliki *Rich Text Editor* (`ArticleIndex` & `ArticleForm`), data layanan publik masih bersifat terbatas pada tabel dasar `public_services` tanpa halaman detail dinamis.

---

### 1.2 Target Solusi (Target State)
1. **Mengganti Section "Dokumentasi Lapangan / Proyek & Kegiatan Terkini" Menjadi "Informasi Layanan" di Halaman Beranda**:
   - Menghadirkan section katalog modern bertajuk **"Informasi Layanan"** (*Layanan Sanitasi & Pengelolaan Air Limbah Resmi Kota Pekanbaru*).
   - Menampilkan kartu-kartu interaktif per layanan yang rapi, elegan, berestetika modern, informatif, dan responsif ponsel.
   - Setiap kartu menampilkan: Ikon representatif, badge jenis layanan (*Non-Perpipaan / Perpipaan / Kemitraan IPAL / Lab*), judul layanan, ringkasan singkat (*excerpt*), tarif retribusi resmi, estimasi durasi waktu, tombol **"Detail Layanan"** dan tombol **"Ajukan Layanan"**.
2. **Menyediakan Halaman Publik Khusus Per Layanan (`/informasi-layanan/{slug}`)**:
   - Halaman detail resmi yang lengkap, mudah dipahami warga awam, berstruktur jelas:
     - Header Hero & Breadcrumbs (*Beranda > Informasi Layanan > [Nama Layanan]*).
     - Ringkasan & Deskripsi Edukatif Layanan.
     - Persyaratan & Dokumen yang Dibutuhkan (KTP, Titik Lokasi, dsb.).
     - Alur / Prosedur Pelayanan (Visual Stepper SOP).
     - Rincian Tarif Retribusi Resmi (Berdasarkan **Perda Kota Pekanbaru No. 1 Tahun 2024**).
     - Standar Waktu Pelayanan (SLA).
     - FAQ Pertanyaan Umum seputar layanan.
     - Call-to-Action Card: Tombol booking langsung ke formulir terkait dan tombol konsultasi WhatsApp Call Center UPT PAL.
3. **Menyediakan Seeder Resmi & Lengkap UPT PAL Pekanbaru**:
   - Seeder mencakup 6 layanan resmi UPT PAL Kota Pekanbaru dengan konten resmi, legal, akurat, dan komprehensif.
4. **Menyediakan Menu Pengelolaan di Panel Admin UPT PAL (CMS Layanan)**:
   - Menu di sidebar admin: **Konten Publik -> Informasi Layanan** (`system.public.services`).
   - Fitur admin setara dengan modul pengelolaan Berita/Pemberitaan:
     - **Tabel Daftar Layanan**: Pencarian, filter kategori, status publish/draft, reorder nomor urut, tombol pratinjau frontend, edit, dan hapus.
     - **Formulir Kelola Layanan (Create & Edit)**:
       - Judul & Auto-slug generator.
       - Kategori layanan.
       - Pilihan icon class & upload banner cover image (WebP/JPG).
       - Ringkasan singkat (*excerpt*).
       - Editor Konten Lengkap (*Quill Rich Text Editor*).
       - Repeater input: Persyaratan Dokumen & Langkah Alur Pelayanan.
       - Informasi Tarif Retribusi Resmi & Durasi Waktu Pengerjaan.
       - Dasar Hukum / Regulasi Perda.
       - URL Aksi / Tautan Formulir Booking.
       - Status aktif dan pengaturan SEO (Meta Title & Meta Description).

---

## 2. Hak Akses & Matriks Otorisasi (RBAC)

Modul Manajemen Informasi Layanan di Backoffice dilindungi oleh middleware otentikasi dan otorisasi ketat:

| Role Pengguna | Akses Menu Admin | Tambah Layanan Baru | Ubah / Edit Layanan | Ubah Status (Aktif/Draft) | Hapus Layanan | Akses Halaman Publik |
|---|:---:|:---:|:---:|:---:|:---:|:---:|
| **SUPER-ADMIN** | ✅ Penuh | ✅ Ya | ✅ Ya | ✅ Ya | ✅ Ya | ✅ Ya |
| **Admin UPT PAL** | ✅ Penuh | ✅ Ya | ✅ Ya | ✅ Ya | ✅ Ya | ✅ Ya |
| **Kepala UPT PAL** | ✅ Penuh | ✅ Ya | ✅ Ya | ✅ Ya | ✅ Ya | ✅ Ya |
| **Operator / Helper** | ❌ Ditolak (403) | ❌ Tidak | ❌ Tidak | ❌ Tidak | ❌ Tidak | ✅ Ya (Publik) |
| **Masyarakat (Guest/User)** | ❌ Ditolak (403) | ❌ Tidak | ❌ Tidak | ❌ Tidak | ❌ Tidak | ✅ Ya (Publik) |

---

## 3. Arsitektur Informasi & Daftar Layanan Resmi

### 3.1 6 Layanan Resmi UPT PAL Dinas PUPR Kota Pekanbaru

Berikut adalah daftar 6 layanan resmi yang akan diintegrasikan ke dalam seeder dan sistem informasi:

| No | Nama Layanan | Kategori | Target Pengguna | Dasar Tarif Retribusi (Perda No. 1/2024) | Tautan Formulir Booking |
|:---:|---|---|---|---|---|
| **01** | **Layanan Sedot Kakus On-Demand (L2T3)** | Non-Perpipaan | Rumah Tangga, Usaha, Kantor | Mulai Rp 150.000 / m³ (Sesuai Zonasi & Volume) | `route('layanan.penyedotan')` |
| **02** | **Layanan Lumpur Tinja Terjadwal (L2T2)** | Non-Perpipaan | Pelanggan Rutin / Warga Terdaftar | Tarif Berlangganan Berkala (SOP 2-3 Thn) | `route('layanan.l2t2')` |
| **03** | **Sambungan Rumah (SR) Baru SPALD-T** | Perpipaan Terpusat | Rumah/Gedung di Jalur Pipa Kota | Retribusi Jasa Pengolahan Air Limbah Bulanan | `route('layanan.sambungan-baru')` |
| **04** | **Perbaikan & Pemeliharaan Pipa Limbah** | Perpipaan Terpusat | Pelanggan Jaringan Perpipaan | Biaya Penanganan Gangguan & Suku Cadang | `route('layanan.perbaikan-pipa')` |
| **05** | **Pembuangan & Pengolahan Lumpur di IPAL** | Kemitraan IPAL | Mitra Swasta / Truk Tinja Berizin | Retribusi Pengolahan IPLT per Tangki Truk | `route('layanan.pembuangan-ipal')` |
| **06** | **Uji Mutu Laboratorium Air Limbah** | Penunjang & Lab | Industri, Rumah Sakit, Komersial | Pengujian Parameter Limbah (BOD, COD, TSS, dll.) | `route('booking')` |

---

### 3.2 Diagram Alur Pengguna (User Journey)

```mermaid
flowchart TD
    A["Masyarakat Mengunjungi Beranda Portal SELARAS"] --> B["Section: Informasi Layanan (Pengganti Dokumentasi Lapangan)"]
    B --> C{"Pilihan Interaksi Warga"}
    C -->|"Tertarik & Ingin Memahami"| D["Klik 'Detail Layanan'"]
    C -->|"Sudah Paham & Siap Pesan"| E["Klik 'Ajukan Layanan'"]
    
    D --> F["Halaman Detail: /informasi-layanan/{slug}"]
    F --> G["Baca Manfaat, Syarat Berkas, Alur SOP, Tarif Perda & FAQ"]
    G --> H["Klik Tombol 'Ajukan Layanan Ini' (CTA)"]
    H --> E
    
    E --> I["Formulir Pendaftaran / Booking Wizard (/superapp/booking)"]
    I --> J["Terbit Nomor Registrasi & Verifikasi Admin UPT PAL"]
    
    subgraph Backoffice CMS
        K["Admin UPT PAL Login ke /login"] --> L["Menu Admin: Konten Publik > Informasi Layanan"]
        L --> M["Kelola Konten: Judul, Quill Rich Text, Syarat, Alur, Tarif"]
        M --> N["Update Live Otomatis ke Frontend"]
    end
```

---

## 4. Spesifikasi Fungsional & Antarmuka

### 4.1 Bagian 1: Section Informasi Layanan di Beranda (`home.blade.php`)
- **Penempatan**: Menggantikan blok kode section `Projects & Kegiatan Terkini` (baris ~640-700 di `resources/views/livewire/public/home.blade.php`).
- **Elemen Header Section**:
  - Subtitle: `INFORMASI LAYANAN` (pill badge bergradasi biru/cyan elegan).
  - Judul Utama: `Layanan Pengelolaan Air Limbah & Sanitasi Kota Pekanbaru`.
  - Deskripsi Pengantar: Penjelasan ringkas bahwa seluruh layanan diselenggarakan secara resmi, terstandarisasi, dan ramah lingkungan oleh UPT PAL Dinas PUPR Kota Pekanbaru.
- **Kartu Layanan (Service Showcase Cards)**:
  - Layout: Responsive Grid (1 kolom di mobile, 2 kolom di tablet, 3 kolom di desktop).
  - Visual: Modern glassmorphism card dengan border halus, efek hover lift-up (`transform: translateY(-4px)`), dan shadow aksen.
  - Setiap kartu memuat:
    1. **Header Kartu**: Ikon unik berlatar rounded squircle + Badge Kategori (warna pembeda per kategori: Emerald untuk Non-Perpipaan, Blue untuk Perpipaan, Amber untuk Kemitraan IPAL, Purple untuk Laboratorium).
    2. **Judul Layanan**: Tipografi tegas (*Outfit*, font-weight 700).
    3. **Deskripsi Ringkas (*Excerpt*)**: 2 baris ringkas penjelas esensi layanan.
    4. **Fitur Kunci / Metadata Pill**:
       - *Tarif*: Ikon dompet + ringkasan tarif retribusi resmi.
       - *Durasi*: Ikon jam + estimasi waktu proses (misal: "1-3 Hari Kerja").
    5. **Aksi Ganda (Action Footer)**:
       - Tombol Tautan **"Detail Layanan"** (`/informasi-layanan/{slug}`): Gaya outline tombol dengan ikon panah.
       - Tombol Utama **"Ajukan Layanan"**: Tombol solid bertema dengan ikon chevron, mengarah langsung ke route booking terkait.

---

### 4.2 Bagian 2: Halaman Publik Detail Layanan (`/informasi-layanan/{slug}`)
- **Komponen Livewire**: `App\Livewire\Public\Service\ServiceDetail`
- **View Template**: `resources/views/livewire/public/service/service-detail.blade.php` (menggunakan layout `layouts.public`).
- **Fitur Halaman**:
  1. **Breadcrumbs Navigasi**: `Beranda` > `Informasi Layanan` > `[Judul Layanan]`.
  2. **Hero Header Khusus Layanan**:
     - Judul besar layanan, badge kategori, dan status verifikasi resmi UPT PAL.
     - Ringkasan eksekutif layanan.
  3. **Struktur Konten Tabular / Section Vertikal**:
     - **Tab / Bagian 1: Gambaran & Manfaat Layanan**: Konten kaya hasil Rich Text Editor dari admin (penjelasan komprehensif, standar mutu teknis, manfaat sanitasi).
     - **Tab / Bagian 2: Persyaratan Pengajuan**: Daftar periksa berkas (KTP pemohon, titik lokasi GPS, akses jalan armada, dll.) disajikan dengan icon checklist hijau.
     - **Tab / Bagian 3: Alur & Prosedur Pelayanan**: Stepper horizontal / vertikal SOP resmi (Mulai pendaftaran online -> Verifikasi data -> Disposisi armada -> Pelaksanaan penyedotan/pemasangan -> Cetak bukti bayar & manifest pengolahan).
     - **Tab / Bagian 4: Tarif & Dasar Hukum**: Rincian tarif retribusi daerah resmi berdasarkan Perda No. 1 Tahun 2024 dan dasar hukum pendukung.
     - **Tab / Bagian 5: Tanya Jawab (FAQ)**: Accordion FAQ yang menjawab keraguan umum masyarakat terkait layanan tersebut.
  4. **Sidebar / Floating Card Aksi (Sticky Desktop & Bottom Sheet Mobile)**:
     - Kartu konfirmasi siap booking dengan tombol besar **"Ajukan Layanan Sekarang"**.
     - Tombol cepat **"Konsultasi WhatsApp UPT PAL"**.
     - Box kontak layanan: Alamat kantor UPT PAL Tenayan Raya, jam operasional layanan (08:00 - 16:00 WIB).
     - Widget Rekomendasi Layanan Lainnya.

---

### 4.3 Bagian 3: Modul Manajemen Layanan di Backoffice Admin UPT PAL
- **Lokasi Rute Admin**:
  - `GET /system/public/services` -> `App\Livewire\System\Public\Service\ServiceIndex` (Daftar Layanan).
  - `GET /system/public/services/create` -> `App\Livewire\System\Public\Service\ServiceForm` (Tambah Layanan).
  - `GET /system/public/services/{id}/edit` -> `App\Livewire\System\Public\Service\ServiceForm` (Edit Layanan).
- **Fitur Daftar Layanan (`ServiceIndex`)**:
  - Tampilan tabel DashLite (`.nk-tb-list`) dengan filter: Pencarian teks, filter kategori, filter status (Aktif / Draft).
  - Kolom tabel: No Urut, Cover/Icon, Nama Layanan, Kategori, Tarif, Durasi SOP, Status Toggle (Aktif/Nonaktif switch langsung tanpa reload), Jumlah Kunjungan (*Views*), Aksi (Lihat Publik, Edit, Hapus dengan SweetAlert).
- **Fitur Formulir Layanan (`ServiceForm`)**:
  - Mengadopsi arsitektur yang sama persis dengan `ArticleForm`:
    - **Judul Layanan & Auto Slug**: Input judul otomatis meng-generate slug URL ramah SEO.
    - **Kategori Layanan**: Dropdown kategori (Non-Perpipaan, Perpipaan Terpusat, Kemitraan IPAL, Penunjang Laboratorium).
    - **Icon & Media**: Input class ikon (FontAwesome 6 / RemixIcon) dan upload gambar cover representatif (preview instan, validasi gambar maks 2MB).
    - **Ringkasan (*Excerpt*)**: Textarea ringkasan singkat untuk tampilan kartu depan beranda.
    - **Konten Lengkap (*Rich Text Editor*)**: Terintegrasi dengan **Quill Editor** (fitur format teks tebal, miring, list, tabel, heading, dan quote).
    - **Persyaratan Berkas (Dynamic Items Repeater)**: Admin dapat menambah, mengedit, atau menghapus item persyaratan dokumen dengan tombol `+ Tambah Syarat`.
    - **Alur Pelayanan (Dynamic Steps Repeater)**: Admin dapat menyusun langkah SOP (Judul langkah & deskripsi langkah).
    - **Informasi Tarif & SOP**: Input teks ringkasan tarif retribusi dan estimasi waktu penyelesaian.
    - **Dasar Hukum**: Input teks regulasi perda pendukung.
    - **Action Booking URL**: Input tautan rute tujuan pengajuan pemesanan.
    - **Status Publikasi & SEO**: Toggle status (Publish / Draft), Meta Title, Meta Description.

---

## 5. Skema Database & Migrasi

Pembaruan skema database dilakukan pada tabel `public_services` agar mampu menampung konten kaya dan terstruktur tanpa merusak backward compatibility:

### 5.1 Perubahan Kolom Tabel `public_services`

```php
Schema::table('public_services', function (Blueprint $table) {
    if (!Schema::hasColumn('public_services', 'category')) {
        $table->string('category', 100)->default('Non-Perpipaan')->after('title');
    }
    if (!Schema::hasColumn('public_services', 'excerpt')) {
        $table->text('excerpt')->nullable()->after('cover_image');
    }
    if (!Schema::hasColumn('public_services', 'content')) {
        $table->longText('content')->nullable()->after('description');
    }
    if (!Schema::hasColumn('public_services', 'requirements')) {
        $table->json('requirements')->nullable()->after('content');
    }
    if (!Schema::hasColumn('public_services', 'workflow')) {
        $table->json('workflow')->nullable()->after('requirements');
    }
    if (!Schema::hasColumn('public_services', 'legal_basis')) {
        $table->string('legal_basis', 255)->nullable()->after('workflow');
    }
    if (!Schema::hasColumn('public_services', 'tariff_info')) {
        $table->string('tariff_info', 255)->nullable()->after('legal_basis');
    }
    if (!Schema::hasColumn('public_services', 'duration_info')) {
        $table->string('duration_info', 100)->nullable()->after('tariff_info');
    }
    if (!Schema::hasColumn('public_services', 'target_audience')) {
        $table->string('target_audience', 150)->nullable()->after('duration_info');
    }
    if (!Schema::hasColumn('public_services', 'booking_url')) {
        $table->string('booking_url', 255)->nullable()->after('action_url');
    }
    if (!Schema::hasColumn('public_services', 'views_count')) {
        $table->unsignedBigInteger('views_count')->default(0)->after('order_column');
    }
    if (!Schema::hasColumn('public_services', 'meta_title')) {
        $table->string('meta_title', 255)->nullable()->after('is_active');
    }
    if (!Schema::hasColumn('public_services', 'meta_description')) {
        $table->text('meta_description')->nullable()->after('meta_title');
    }
    if (!Schema::hasColumn('public_services', 'created_by')) {
        $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete()->after('meta_description');
    }
    if (!Schema::hasColumn('public_services', 'updated_by')) {
        $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete()->after('created_by');
    }
});
```

### 5.2 Model Eloquent `App\Models\PublicService`
- **Casts**:
  - `requirements` => `'array'`
  - `workflow` => `'array'`
  - `is_active` => `'boolean'`
  - `views_count` => `'integer'`
  - `order_column` => `'integer'`
- **Scopes**:
  - `scopeActive($query)`: Menyaring layanan yang aktif (`is_active = true`) dan mengurutkan berdasarkan `order_column ASC`.
  - `scopeByCategory($query, $category)`: Menyaring berdasarkan kategori layanan.

---

## 6. Rincian Data Seeder Resmi UPT PAL Kota Pekanbaru

Data seeder dirancang kredibel, profesional, dan mencerminkan regulasi resmi Pemerintah Kota Pekanbaru:

### 1. Layanan Sedot Kakus On-Demand (L2T3 - Non-Perpipaan)
- **Slug**: `sedot-kakus-on-demand`
- **Kategori**: `Non-Perpipaan`
- **Icon**: `fas fa-truck-droplet`
- **Excerpt**: Layanan pengurasan tangki septik secara cepat (On-Demand) bagi rumah tangga, instansi, dan fasilitas komersial dengan armada vakum bersertifikasi UPT PAL.
- **Tarif Resmi**: Sesuai Perda Kota Pekanbaru No. 1 Tahun 2024 tentang Pajak Daerah dan Retribusi Daerah (Rp 150.000 / m³ untuk Rumah Tangga; Penyesuaian volume & zonasi tempat usaha).
- **Durasi SOP**: 1 - 2 Hari Kerja setelah konfirmasi penjadwalan.
- **Persyaratan**: KTP pemohon, alamat jelas & titik GPS, tangki septik memiliki lubang kontrol/akses hisap, jalan dapat dilalui armada truk vakum (lebar minimal 2,5 meter).
- **Alur Pelayanan**:
  1. *Pengajuan Mandiri*: Mengisi formulir booking online di portal SELARAS.
  2. *Verifikasi Petugas*: Dispatcher UPT PAL memverifikasi volume dan akses lokasi.
  3. *Penugasan Armada*: Operator truk tangki ditugaskan menuju lokasi pemohon.
  4. *Pelaksanaan Sedot*: Petugas melakukan penyedotan sesuai SOP sanitasi aman.
  5. *Penerbitan Manifest & Pembayaran*: Pembayaran retribusi via QRIS / transfer resmi kas daerah dan terbit e-Manifest pengolahan limbah.

### 2. Layanan Lumpur Tinja Terjadwal (L2T2 - Non-Perpipaan)
- **Slug**: `lumpur-tinja-terjadwal-l2t2`
- **Kategori**: `Non-Perpipaan`
- **Icon**: `fas fa-calendar-check`
- **Excerpt**: Program penyedotan tangki septik berkala setiap 2 hingga 3 tahun sekali untuk menjaga fungsi resapan tanah dan mencegah pencemaran air tanah pemukiman.
- **Tarif Resmi**: Tarif retribusi berkala terstandarisasi dengan fasilitas notifikasi jadwal otomatis dari sistem.
- **Durasi SOP**: Terjadwal berkala (Siklus 2 - 3 tahun) dengan pemberitahuan pra-kunjungan H-3.
- **Persyaratan**: Nomor Induk Kependudukan (NIK), sertifikat kepemilikan/sewa rumah, tangki septik standar SNI/kedap air.

### 3. Sambungan Rumah (SR) Baru SPALD-T (Perpipaan Terpusat)
- **Slug**: `sambungan-rumah-spald-t`
- **Kategori**: `Perpipaan Terpusat`
- **Icon**: `fas fa-network-wired`
- **Excerpt**: Pemasangan pipa sambungan limbah rumah tangga langsung ke jaringan pipa air limbah kota menuju IPAL Terpusat Kota Pekanbaru tanpa memerlukan tangki septik mandiri.
- **Tarif Resmi**: Retribusi jasa pelayanan air limbah sistem perpipaan bulanan sesuai kategori tarif pelanggan (Rumah Tangga / Niaga / Sosial).
- **Durasi SOP**: 3 - 7 Hari Kerja (Survei teknis, pemasangan pipa koneksi, dan komisioning aliran).
- **Persyaratan**: Lokasi bangunan berada pada koridor jaringan pipa induk SPALD-T Kota Pekanbaru, fotokopi KTP & PBB, persetujuan pemasangan bak kontrol.

### 4. Perbaikan & Pemeliharaan Jaringan Pipa Air Limbah
- **Slug**: `perbaikan-pipa-air-limbah`
- **Kategori**: `Perpipaan Terpusat`
- **Icon**: `fas fa-wrench`
- **Excerpt**: Penanganan gangguan saluran mampet, kebocoran pipa, pembersihan bak kontrol (*manhole*), dan pemeliharaan rutin jaringan pipa air limbah domestik.
- **Tarif Resmi**: Bebas biaya untuk pemeliharaan jaringan publik; tarif penanganan khusus sesuai tingkat perbaikan instalasi persil.
- **Durasi SOP**: 1 x 24 Jam sejak pelaporan gangguan terverifikasi (Layanan Tanggap Cepat).

### 5. Pembuangan & Pengolahan Lumpur di IPAL (Mitra Swasta)
- **Slug**: `pembuangan-lumpur-ipal-mitra`
- **Kategori**: `Kemitraan IPAL`
- **Icon**: `fas fa-industry`
- **Excerpt**: Layanan penerimaan dan pengolahan limbah lumpur tinja bagi pengusaha truk sedot tinja swasta berizin resmi di Instalasi Pengolahan Lumpur Tinja (IPLT) Pekanbaru.
- **Tarif Resmi**: Retribusi pengolahan per ritase tangki truk sesuai kapasitas volume yang tercatat pada jembatan timbang/manifest IPLT.
- **Durasi SOP**: Pelayanan langsung di lokasi IPAL/IPLT (Senin - Sabtu, 08:00 - 17:00 WIB).

### 6. Uji Mutu Laboratorium Air Limbah Domestik
- **Slug**: `uji-mutu-lab-air-limbah`
- **Kategori**: `Penunjang Laboratorium`
- **Icon**: `fas fa-flask-vial`
- **Excerpt**: Pengujian sampel kualitas air limbah domestik baku mutu lingkungan (BOD, COD, TSS, Minyak & Lemak, pH) dengan laporan hasil uji terakreditasi resmi.
- **Tarif Resmi**: Sesuai tarif pengujian per parameter laboratorium lingkungan daerah.
- **Durasi SOP**: 5 - 7 Hari Kerja (Pengambilan sampel hingga penerbitan Sertifikat Hasil Uji / SHU).

---

## 7. Rute & Navigasi

### 7.1 Rute Publik
- `Route::get('/informasi-layanan', \App\Livewire\Public\Service\ServiceIndex::class)->name('informasi-layanan');` *(Katalog Publik)*
- `Route::get('/informasi-layanan/{slug}', \App\Livewire\Public\Service\ServiceDetail::class)->name('informasi-layanan.detail');` *(Detail Khusus Layanan)*

### 7.2 Rute Admin Backoffice
- `Route::prefix('public')->name('system.public.')->middleware(['auth', 'iam.permission'])->group(function () {`
  - `Route::get('/services', \App\Livewire\System\Public\Service\ServiceIndex::class)->name('services');`
  - `Route::get('/services/create', \App\Livewire\System\Public\Service\ServiceForm::class)->name('services.create');`
  - `Route::get('/services/{id}/edit', \App\Livewire\System\Public\Service\ServiceForm::class)->name('services.edit');`
- `});`

### 7.3 Integrasi Breadcrumbs (`routes/breadcrumbs.php`)
```php
Breadcrumbs::for('system.public.services', function (BreadcrumbTrail $trail) {
    $trail->parent('system.dashboard');
    $trail->push('Konten Publik', route('system.public.hero'));
    $trail->push('Informasi Layanan', route('system.public.services'));
});

Breadcrumbs::for('system.public.services.create', function (BreadcrumbTrail $trail) {
    $trail->parent('system.public.services');
    $trail->push('Tambah Layanan Baru', route('system.public.services.create'));
});

Breadcrumbs::for('system.public.services.edit', function (BreadcrumbTrail $trail, $id) {
    $trail->parent('system.public.services');
    $trail->push('Edit Informasi Layanan', route('system.public.services.edit', $id));
});
```

---

## 8. Rencana Tahapan Eksekusi (Implementation Milestones)

| Fase | Uraian Kegiatan | Target Output |
|:---:|---|---|
| **Fase 1** | **Migrasi & Model Update** | Menambahkan kolom data kaya ke `public_services` & memperbarui casts di `PublicService.php`. |
| **Fase 2** | **Database Seeder Resmi** | Membuat `PublicServiceInformationSeeder` berisi 6 layanan lengkap UPT PAL Pekanbaru. |
| **Fase 3** | **Modul Admin UPT PAL (CMS)** | Membangun `ServiceIndex` (tabel listing DashLite) & `ServiceForm` (Quill editor + repeater). |
| **Fase 4** | **Redesign Section Beranda** | Mengganti section *Dokumentasi Lapangan* pada `home.blade.php` dengan *Informasi Layanan* modern. |
| **Fase 5** | **Halaman Detail Publik** | Membangun komponen `ServiceDetail.php` beserta template Blade responsif (`/informasi-layanan/{slug}`). |
| **Fase 6** | **Integrasi & Pengujian** | Menjalankan Vite build (`npm run build`), formatter Pint, dan verifikasi alur pemesanan. |

---

## 9. Kriteria Keberhasilan (Acceptance Criteria)

1. [ ] **Section Home Beranda Terganti**: Section bertajuk *"Dokumentasi Lapangan / Proyek & Kegiatan Terkini"* berganti sepenuhnya menjadi *"Informasi Layanan"* yang menampilkan kartu 6 layanan resmi UPT PAL secara estetik dan responsif.
2. [ ] **Halaman Detail Layanan Tersedia**: Seluruh layanan dapat dibuka melalui URL `/informasi-layanan/{slug}` dengan konten lengkap (deskripsi, syarat berkas, alur SOP, tarif Perda, dan tombol CTA pengajuan).
3. [ ] **Seeder Berhasil Dijalankan**: Seeder memuat 6 data resmi tanpa error, siap ditampilkan saat instalasi sistem.
4. [ ] **Panel Admin Berfungsi Penuh**: Admin UPT PAL dapat menambah, mengedit teks (menggunakan Quill Editor), mengatur cover, mengubah status aktif/nonaktif, dan menghapus data layanan langsung dari menu admin.
5. [ ] **UI/UX & Aksesibilitas**: Rasio kontras teks memenuhi WCAG AAA/AA, responsive mobile-friendly, dan bebas error konsol/scroll.
6. [ ] **Kualitas Kode**: Lolos formatting `vendor/bin/pint --dirty --format agent` dan build aset `npm run build` sukses.
