# Product Requirement Document (PRD)

# Modul 25: Storage Center Enterprise — Deteksi Berkas Hantu (Orphaned Files), Karantina Aman & Manajemen Penyimpanan Cerdas

> **Document ID**: `PRD-MOD-25-STORAGE-ENTERPRISE-01`  
> **Module Number**: 25  
> **Priority**: P1 (High / Enterprise Core) | **Sprint**: 7.1 – 7.2 | **Estimated Effort**: 12 Man-Days  
> **Role Access**: `SUPER-ADMIN` (Dedicated High-Level System Control)  
> **Target Compliance**: Kaiser Edition / DashLite Admin Design System, Livewire v3, ApexCharts, Asynchronous Queue Workers, Safe Quarantine Vault, Zero-Downtime Storage Scanners  

---

## 1. Executive Summary & Problem Statement

### 1.1 Latar Belakang (Current State)
Pada sistem operasional UPT PAL Dinas PUPR Kota Pekanbaru, lalu lintas berkas digital berkembang sangat pesat seiring bertambahnya permohonan layanan LLTT, pengunggahan foto survei dinamis, tanda tangan digital kru lapangan, foto armada, berkas manifest PDF, artikel publik CMS, hingga berkas cadangan (*database backup*).

Saat ini antarmuka **Storage Center** (`/system/storage` / `StorageCenter.php`) masih berada pada tahap fungsional dasar:
1. **Visualisasi Masih Sederhana & Statis:** Hanya menampilkan lingkaran CSS `conic-gradient` dua warna untuk sisa ruang disk dan 4 kartu folder dasar (*Application, Livewire Temp, Backups, Public Storage*).
2. **Fenomena Penumpukan Berkas Hantu (*The Silent Orphaned Files Drain*):**
   - Ketika pengguna mengubah foto profil, foto lama tidak otomatis terhapus dari server.
   - Ketika pendaftaran layanan dibatalkan atau diedit, foto kondisi tangki septik dan tanda tangan pemohon yang lama tetap tertinggal di `storage/app/public/`.
   - Pengunggahan berkas form dinamis yang di-submit berulang kali meninggalkan berkas fisik di disk tanpa tercatat di database (*unregistered / ghost files*).
   - Penggantian gambar banner CMS, cover berita, dan foto kegiatan lapangan meninggalkan puluhan berkas resolusi tinggi yang tak lagi terikat pada model Eloquent manapun.
3. **Ketiadaan Rekonsiliasi Dua Arah (*Bi-Directional Reconciliation*):**
   - Sistem belum mampu mendeteksi berkas fisik mana saja yang **sudah tidak memiliki referensi di database** (*Orphaned Files*).
   - Sistem juga tidak tahu record database mana yang **merujuk ke file yang sebenarnya sudah hilang/rusak** di disk (*Broken Link / Missing Physical Files*).
4. **Risiko Kehilangan Data Fatal (*Zero Safety Net*):**
   - Fitur pembersihan saat ini langsung melakukan `File::delete()` permanen tanpa sistem staging/karantina (*Quarantine Vault*). Kesalahan hapus oleh admin berisiko menghilangkan berkas arsip legal atau dokumen resmi pemohon.
5. **Berkas Duplikat (*Storage Bloat*):**
   - Sering terjadi pengunggahan berkas yang sama secara berulang (misal lampiran KTP, template PDF standar, surat izin) yang memakan kapasitas berlebih tanpa mekanisme deduplikasi.

### 1.2 Target Solusi (Target State)
Mengembangkan **Modul 25: Storage Center Enterprise** yang mengubah halaman manajemen penyimpanan menjadi pusat komando (*Command Center*) visual yang mewah, cerdas, presisi, dan aman bagi enterprise:
1. **Smart Bi-Directional Reconciliation Engine:**
   - Memindai seluruh folder fisik (`storage/app/public/`) dan mencocokkannya secara silang (*cross-reference*) dengan **seluruh tabel dan kolom penyimpan berkas di database**.
   - Mengelompokkan berkas secara otomatis menjadi: **Terdaftar (Valid)**, **Berkas Hantu (Orphaned/Unregistered)**, dan **Tautan Rusak (Broken Database Reference)**.
2. **Safe Quarantine Vault (Sistem Karantina Aman):**
   - Berkas yang terdeteksi hantu tidak langsung dimusnahkan, melainkan dipindahkan ke brankas karantina dengan masa retensi (7, 14, atau 30 hari).
   - Dilengkapi fitur **1-Click Restore** untuk mengembalikan berkas ke lokasi semula dan **Preview Modal** sebelum tindakan diambil.
3. **Deduplication Engine (Pendeteksi Berkas Duplikat):**
   - Mengidentifikasi berkas identik menggunakan algoritma hash checksum (SHA-256 / MD5).
   - Menyediakan opsi konsolidasi dan kalkulasi penghematan ruang disk (*Recoverable Disk Space*).
4. **Visual Analytics & Predictive Forecasting:**
   - Mengganti visual lama dengan **Interactive ApexCharts Storage Ring & Velocity Line Charts**.
   - Menghitung **Storage Health Score (Indeks Nilai A – F)** dan proyeksi hari hingga disk penuh (*Exhaustion Forecast*).
5. **Background Asynchronous Worker & Real-time Progress:**
   - Proses pemindaian dan pembersihan disk skala besar dijalankan di antrean latar belakang (*Queue Jobs*) dengan chunking memori, dipantau secara real-time via `WithJobProgress` Livewire.
6. **Bulk Action Toolbar dengan Select2 & Checkbox:**
   - Navigasi tabel modern dengan filter cepat, pagination kustom, pencarian instan, dan aksi massal (*Karantina Terpilih, Hapus Permanen, Whitelist*).

---

## 2. Hak Akses & Matriks Otorisasi (RBAC & Security Clearance)

Modul Storage Center Enterprise memiliki dampak langsung terhadap integritas berkas sistem dan kapasitas infrastruktur server, sehingga **hanya dapat diakses oleh peran level tertinggi**:

| Aksi / Kemampuan | SUPER-ADMIN | Admin UPT PAL | Kepala UPT PAL | Operator / Kru | Guest / Publik |
|---|:---:|:---:|:---:|:---:|:---:|
| **Membuka Halaman Storage Center** | ✅ Akses Penuh | ❌ 403 Forbidden | ❌ 403 Forbidden | ❌ 403 Forbidden | ❌ 403 Forbidden |
| **Menjalankan Scan Berkas Hantu (Quick/Deep)** | ✅ Ya | ❌ Tidak | ❌ Tidak | ❌ Tidak | ❌ Tidak |
| **Melihat Preview File & Metadata** | ✅ Ya | ❌ Tidak | ❌ Tidak | ❌ Tidak | ❌ Tidak |
| **Memindahkan File ke Karantina** | ✅ Ya | ❌ Tidak | ❌ Tidak | ❌ Tidak | ❌ Tidak |
| **Memulihkan File dari Karantina (Restore)** | ✅ Ya | ❌ Tidak | ❌ Tidak | ❌ Tidak | ❌ Tidak |
| **Hapus Permanen Berkas / Kosongkan Log** | ✅ Wajib Konfirmasi | ❌ Tidak | ❌ Tidak | ❌ Tidak | ❌ Tidak |
| **Mengubah Kebijakan Retensi & Whitelist** | ✅ Ya | ❌ Tidak | ❌ Tidak | ❌ Tidak | ❌ Tidak |

> [!CAUTION]
> Tindakan destruktif (*Hapus Permanen Berkas*, *Purge Karantina*, dan *Kosongkan Log*) wajib dilengkapi **SweetAlert2 double-confirmation dialog** serta verifikasi password atau token sesi administratif.

---

## 3. Arsitektur Informasi & Navigasi Antarmuka

### 3.1 Penempatan Menu Sidebar
Di dalam `config/sidebar.php`, modul ini berpusat di bawah kelompok menu **PUSAT SISTEM / SYSTEM CENTER**:

```
PUSAT SISTEM
├── 📊 System Management Center   (/system/management)
├── 💾 Storage Center Enterprise    (/system/storage)
│   ├── 🧭 Overview & Health Score
│   ├── 👻 Berkas Hantu (Orphaned Files Scanner)
│   ├── 🔗 Berkas Rusak (Broken Database Links)
│   ├── 👥 Berkas Duplikat (Deduplication)
│   ├── 📦 Brankas Karantina (Quarantine Vault)
│   ├── 🐘 Berkas Raksasa (Large Files > 10MB)
│   ├── 📜 Log Sistem & Arsip Rotasi
│   └── 🛡️ Pengaturan Whitelist & Kebijakan
```

### 3.2 Layout Antarmuka Multi-Tab (Tabbed Workflow)
Halaman Storage Center mengadopsi struktur antarmuka terpadu (*Single-Page Application feel*) dengan 6 Tab Navigasi:
1. **Tab 1: Overview & Storage Diagnostic** (Grafik Ringkasan, Health Index, Pemetaan Direktori, dan Trend Proyeksi).
2. **Tab 2: Berkas Hantu (Orphaned Files)** (Daftar file fisik tanpa relasi database + tombol Scan & Aksi Karantina).
3. **Tab 3: Berkas Rusak (Broken Links)** (Daftar record database yang kehilangan file fisik di storage).
4. **Tab 4: Berkas Duplikat (Duplicates)** (Pendeteksi salinan berkas kembar berdasarkan SHA-256 checksum).
5. **Tab 5: Brankas Karantina (Quarantine)** (Tempat penampungan berkas sementara sebelum pembersihan permanen).
6. **Tab 6: Berkas Raksasa & Log (Large Files & Logs)** (Analisis file raksasa > 10MB dan rotasi file `laravel.log`).

---

## 4. Rincian Fitur & Spesifikasi Fungsional

```
┌──────────────────────────────────────────────────────────────────────────────────────────────────────────────────┐
│                                          STORAGE CENTER ENTERPRISE                                               │
├────────────────────────────────┬─────────────────────────────────────────────────┬───────────────────────────────┤
│        KAPASITAS TOTAL         │               BERKAS HANTU (ORPHANED)           │      KESEHATAN STORAGE        │
│          500.00 GB             │               1.420 File (14.8 GB)              │          GRADE B+             │
│   Terpakai: 312.4 GB (62.5%)   │          "Dapat Dikosongkan Aman"               │      94 Hari Menuju Penuh     │
└────────────────────────────────┴─────────────────────────────────────────────────┴───────────────────────────────┘
```

### 4.1 Fitur 1: Smart Bi-Directional Reconciliation Engine (Deteksi File Hantu)
* **Tujuan**: Mengidentifikasi secara akurat file fisik yang ada di server namun tidak pernah atau sudah tidak lagi direferensikan oleh data apapun di database, serta mendeteksi broken links.
* **Katalog Pemetaan Database (Database Registry Map)**:
  Mesin pemindai memeriksa seluruh tabel dan kolom berkas aplikasi:
  1. `users`: `profile_photo_path`, `signature`.
  2. `lltt_armadas`: `photo`, `stnk_photo`, `kir_photo`.
  3. `lltt_assignments`: `operator_signature`, `customer_signature`, `photos` (parsing JSON array).
  4. `lltt_invoices`: `proof_of_payment`, `qr_code_path`.
  5. `lltt_manifests`: `inspector_signature`, `pdf_path`.
  6. `public_hero_banners`: `bg_image`.
  7. `public_about_sections`: `photo_1`, `photo_2`, `leader_avatar`.
  8. `public_service_showcases`: `cover_image`.
  9. `public_documentation_projects`: `documentation_image`.
  10. `public_articles`: `cover_image`, dan parsing tag `src="..."` pada kolom `content` (HTML).
  11. `cloud_storage_files`: `file_path`.
  12. `form_answers`: parsing berkas attachment pada kolom JSON `answers_payload`.
* **Cakupan Pemindaian Direktori Fisik**:
  - `storage/app/public/profile-photos/`
  - `storage/app/public/uploads/`
  - `storage/app/public/signatures/`
  - `storage/app/public/file-excel/`
  - `storage/app/public/cms/`
  - `storage/app/public/manifests/`
* **Klasifikasi Status Hasil Rekonsiliasi**:
  - `ORPHANED`: File fisik ditemukan di disk, namun string path/nama filenya tidak ada di seluruh kolom database terkait.
  - `BROKEN_LINK`: Path berkas tercatat di record database, namun file fisik tidak ditemukan di disk fisik.
  - `REGISTERED`: File fisik valid dan cocok dengan record database aktif.
* **Whitelist & Exclusion Engine**:
  - Pengecualian otomatis terhadap file sistem: `.gitignore`, `.gitkeep`, `default-avatar.png`, `logo-placeholder.svg`, dan favicon.
  - Admin dapat menambahkan pola custom whitelist (contoh: regex `^system-assets/.*` atau ekstensi `.lock`).

---

### 4.2 Fitur 2: Safe Quarantine Vault (Brankas Karantina Aman)
* **Tujuan**: Memberikan jaring pengaman (*fail-safe staging*) agar file yang diputuskan untuk dibersihkan tidak langsung lenyap dari disk, mencegah insiden data loss.
* **Mekanisme Kerja**:
  1. Admin memilih file-file berstatus `ORPHANED` melalui tabel atau tombol aksi massal.
  2. Saat memilih **"Pindahkan ke Karantina"**, file fisik dipindahkan secara atomik dari direktori aslinya (misal: `storage/app/public/uploads/xxx.jpg`) ke direktori karantina terisolasi: `storage/app/quarantine/{scan_batch_id}/xxx.jpg`.
  3. Metadata file (path asal, path karantina, ukuran, hash, tanggal masuk, tanggal kedaluwarsa, dan identitas admin) dicatat di tabel `storage_quarantined_files`.
  4. File di dalam karantina tidak lagi dapat diakses melalui URL publik (*zero public access*).
* **Fitur di Dalam Brankas Karantina**:
  - **1-Click Instant Restore:** Mengembalikan file karantina secara presisi ke path direktori aslinya jika di kemudian hari ternyata file tersebut masih diperlukan.
  - **Quick Preview Modal:** Melihat isi file (gambar, pratinjau dokumen PDF, atau teks ringkas).
  - **Masa Retensi Terjadwal (*TTL / Time-To-Live*):**
    - Pilihan masa simpan karantina: 7 hari, 14 hari, atau 30 hari (default: 14 hari).
    - Status badge: *Aktif*, *Mendekati Kedaluwarsa*, *Kedaluwarsa*.
  - **Auto-Purge Scheduler:** Background command otomatis (`storage:purge-quarantine`) yang menghapus permanen berkas karantina yang sudah melampaui tanggal kedaluwarsa.
  - **Manual Immediate Purge:** Opsi hapus permanen seketika bagi admin yang ingin segera membebaskan kapasitas disk.

---

### 4.3 Fitur 3: Deduplication Engine (Pendeteksi File Duplikat)
* **Tujuan**: Menemukan file-file yang memiliki isi identik namun tersimpan berkali-kali di direktori yang sama atau berbeda.
* **Mekanisme Kerja**:
  1. Pemindai menghitung checksum SHA-256 untuk berkas di atas ukuran ambang batas (default: > 50 KB).
  2. Mengelompokkan berkas yang memiliki hash identik ke dalam satu **Duplicate Group**.
  3. Menghitung **Potensi Ruang Hemat**: Jika ada 5 file identik berukuran 10 MB, maka potensi penghematan adalah $4 \times 10\text{ MB} = 40\text{ MB}$.
* **Opsi Resolusi Duplikat**:
  - *Keep Oldest File:* Mempertahankan file pertama yang dibuat, memindahkan sisanya ke Karantina.
  - *Keep Newest File:* Mempertahankan file paling mutakhir, memindahkan versi lama ke Karantina.
  - *Custom Selection:* Admin mencentang manual file yang ingin dipertahankan.

---

### 4.4 Fitur 4: Large Files & Resource Hogs Detection
* **Tujuan**: Memberikan visibilitas instan terhadap berkas-berkas raksasa yang menjadi beban utama penyimpanan server.
* **Fitur**:
  - Filter berjenjang: Berkas > 10 MB, > 50 MB, > 100 MB, dan > 500 MB.
  - Visual badge berdasarkan tipe berkas (Video, Audio, PDF, Database Dump SQL, Zip Archive, Log File).
  - Indikator Usia Berkas (*Age Indicator*): Contoh *"Dibuat 8 bulan yang lalu, tidak pernah diakses sejak 120 hari"*.
  - Saran Optimasi Media: Jika terdeteksi file PNG/JPG > 3MB, sistem memunculkan rekomendasi: *"Dapat dikonversi ke WebP untuk menghemat ~75% kapasitas"*.

---

### 4.5 Fitur 5: Log Rotation & Intelligent Cleanup
* **Tujuan**: Mencegah file log Laravel (`storage/logs/laravel.log`) dan log worker bertumbuh tanpa batas hingga melumpuhkan server.
* **Fitur**:
  - **Live Log Size Gauge:** Pemantauan ukuran file log aktif secara real-time.
  - **Mini Log Tail Viewer (Modal):** Menampilkan 100 baris log error terakhir dengan syntax highlighting gelap (*Dark Terminal Mode*) langsung di browser tanpa perlu akses SSH/SFTP.
  - **Arsipkan & Kompresi (*Rotate & Gzip*):** Opsi membungkus file log lama menjadi `laravel-YYYY-MM-DD.log.gz` dan membuat file log baru yang bersih.
  - **Pembersihan Log Terjadwal:** Kebijakan retensi otomatis menyimpan maksimal 7 atau 14 file arsip log terakhir.

---

### 4.6 Fitur 6: Visual Analytics Dashboard & Predictive Forecasting (Kaiser Edition UI)
* **Tujuan**: Mengubah data kapasitas menjadi visualisasi interaktif tingkat eksekutif yang memukau.
* **Komponen Visual Utama**:
  1. **Storage Consumption Semi-Donut / Gauge Meter (ApexCharts):**
     - Meteran setengah lingkaran interaktif dengan gradasi warna cerdas:
       * *Hijau Emerald* (0% – 74.9%): Status Sehat (*Normal*).
       * *Kuning Amber* (75% – 89.9%): Status Waspada (*Warning*).
       * *Merah Karmin* (>= 90%): Status Kritis (*Critical*).
     - Menampilkan indikator angka persentase, total digunakan, dan sisa kapasitas bebas.
  2. **Storage Health Index Card (Nilai Kesehatan A – F):**
     - Indeks kesehatan dihitung berdasarkan persentase ruang bebas, rasio file hantu terhadap total data, dan keberadaan log raksasa.
     - Contoh: **Grade A (Excellent)**, **Grade B (Good)**, **Grade C (Needs Cleanup)**, **Grade F (Critical Risk)**.
  3. **Predictive Exhaustion Timeline (Prediksi Hari Menuju Disk Penuh):**
     - Menghitung laju pertumbuhan penyimpanan rata-rata harian (*Average Daily Growth Rate*).
     - Memberikan estimasi konkret: *"Berdasarkan tren 30 hari terakhir (+180 MB/hari), kapasitas disk Anda diperkirakan habis dalam **142 hari** (sekitar 18 November 2026)"*.
  4. **Directory Treemap / Sunburst Breakdown:**
     - Menampilkan kontribusi ukuran direktori aplikasi secara visual berbanding lurus dengan luas kotak (*Treemap*):
       * `storage/app/public/uploads`
       * `storage/app/public/signatures`
       * `storage/app/backups`
       * `storage/logs`
       * `storage/app/livewire-tmp`
       * `database (MySQL Data)`
       * `vendor & core application`

---

### 4.7 Fitur 7: Bulk Action Toolbar dengan Select2 & Checkbox Interaktif
* **Tujuan**: Memungkinkan pengelolaan ratusan berkas hantu atau duplikat secara cepat dan efisien.
* **Spesifikasi Antarmuka**:
  - Mengikuti pedoman desain standar yang sudah disempurnakan:
    * Checkbox **Select All** di header tabel.
    * Checkbox per-baris dengan visual baris terpilih (*row highlight* `.is-selected` bergaris aksen biru).
    * Counter pill interaktif: `<span class="badge bg-primary">X baris terpilih</span>` dan tombol **Batal**.
    * Dropdown aksi massal menggunakan **Select2** dengan tinggi presisi $36\text{ px}$, teks tengah vertikal sempurna, dan panah chevron terpusat:
      - `quarantine` -> Pindahkan ke Karantina
      - `whitelist` -> Masukkan ke Pengecualian (Whitelist)
      - `delete_permanent` -> Hapus Permanen Seketika
      - `download_zip` -> Unduh Paket Arsip ZIP

---

## 5. Arsitektur Data & Skema Database

Untuk mendukung audit trail, pelacakan berkas hantu, karantina, dan histori pemindaian, dirancang 6 tabel database baru:

### 5.1 Skema ERD (Entity Relationship Diagram)

```
┌───────────────────────────────┐
│     storage_scan_histories    │
├───────────────────────────────┤
│ id (PK, UUID)                 │
│ scan_type (quick/deep)        │
│ total_files_scanned           │
│ total_bytes_scanned           │
│ orphaned_files_count          │
│ orphaned_bytes_count          │
│ broken_links_count            │
│ duplicates_count              │
│ duration_seconds              │
│ initiated_by (FK -> users)    │
│ status (running/done/failed)  │
│ created_at, updated_at        │
└───────────────┬───────────────┘
                │ 1
                │
                ├───────────────────────────────────────────┐
                │ N                                         │ N
┌───────────────┴───────────────┐           ┌───────────────┴───────────────┐
│     storage_orphaned_files    │           │      storage_broken_links     │
├───────────────────────────────┤           ├───────────────────────────────┤
│ id (PK, BigInt)               │           │ id (PK, BigInt)               │
│ scan_id (FK -> scan_histories)│           │ scan_id (FK -> scan_histories)│
│ file_path                     │           │ target_table                  │
│ file_name                     │           │ target_column                 │
│ file_extension                │           │ record_id                     │
│ mime_type                     │           │ missing_file_path             │
│ file_size                     │           │ last_verified_at              │
│ file_hash_sha256              │           │ resolution_status             │
│ status (detected/quarantined) │           │ created_at, updated_at        │
│ created_at, updated_at        │           └───────────────────────────────┘
└───────────────┬───────────────┘
                │ 1
                │
                │ 1
┌───────────────┴───────────────┐
│   storage_quarantined_files   │
├───────────────────────────────┤
│ id (PK, BigInt)               │
│ orphaned_file_id (Nullable FK)│
│ original_path                 │
│ quarantine_path               │
│ file_name                     │
│ file_size                     │
│ file_hash_sha256              │
│ quarantined_by (FK -> users)  │
│ expires_at                    │
│ restored_at (Nullable)        │
│ purged_at (Nullable)          │
│ status (active/restored/purged│
│ created_at, updated_at        │
└───────────────────────────────┘
```

---

### 5.2 Rincian Migrasi Database Baru

#### 1. Tabel `storage_scan_histories`
Mencatat histori eksekusi pemindaian disk server:
```php
Schema::create('storage_scan_histories', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->enum('scan_type', ['quick', 'deep'])->default('deep');
    $table->unsignedBigInteger('total_files_scanned')->default(0);
    $table->unsignedBigInteger('total_bytes_scanned')->default(0);
    $table->unsignedInteger('orphaned_files_count')->default(0);
    $table->unsignedBigInteger('orphaned_bytes_count')->default(0);
    $table->unsignedInteger('broken_links_count')->default(0);
    $table->unsignedInteger('duplicates_count')->default(0);
    $table->unsignedBigInteger('duplicates_bytes_count')->default(0);
    $table->decimal('duration_seconds', 8, 2)->default(0);
    $table->foreignId('initiated_by')->nullable()->constrained('users')->nullOnDelete();
    $table->enum('status', ['pending', 'running', 'completed', 'failed'])->default('pending');
    $table->text('error_message')->nullable();
    $table->json('scan_summary')->nullable();
    $table->timestamps();
});
```

#### 2. Tabel `storage_orphaned_files`
Menampung temuan berkas fisik yang tidak memiliki induk relasi di database:
```php
Schema::create('storage_orphaned_files', function (Blueprint $table) {
    $table->id();
    $table->foreignUuid('scan_id')->constrained('storage_scan_histories')->cascadeOnDelete();
    $table->string('file_path', 1000)->index();
    $table->string('file_name', 255);
    $table->string('file_extension', 20)->nullable()->index();
    $table->string('mime_type', 100)->nullable();
    $table->unsignedBigInteger('file_size')->default(0);
    $table->string('file_hash_sha256', 64)->nullable()->index();
    $table->timestamp('file_last_modified')->nullable();
    $table->enum('status', ['detected', 'whitelisted', 'quarantined', 'deleted_permanently'])->default('detected');
    $table->timestamps();
});
```

#### 3. Tabel `storage_broken_links`
Menampung record database yang referensi berkas fisiknya hilang/rusak:
```php
Schema::create('storage_broken_links', function (Blueprint $table) {
    $table->id();
    $table->foreignUuid('scan_id')->constrained('storage_scan_histories')->cascadeOnDelete();
    $table->string('target_table', 100)->index();
    $table->string('target_column', 100);
    $table->string('record_id', 100)->index();
    $table->string('missing_file_path', 1000);
    $table->enum('resolution_status', ['unresolved', 'cleared_field', 'replaced'])->default('unresolved');
    $table->timestamps();
});
```

#### 4. Tabel `storage_quarantined_files`
Mencatat berkas yang diamankan sementara di dalam brankas karantina:
```php
Schema::create('storage_quarantined_files', function (Blueprint $table) {
    $table->id();
    $table->foreignId('orphaned_file_id')->nullable()->constrained('storage_orphaned_files')->nullOnDelete();
    $table->string('original_path', 1000);
    $table->string('quarantine_path', 1000);
    $table->string('file_name', 255);
    $table->unsignedBigInteger('file_size')->default(0);
    $table->string('file_hash_sha256', 64)->nullable();
    $table->foreignId('quarantined_by')->nullable()->constrained('users')->nullOnDelete();
    $table->timestamp('expires_at')->index();
    $table->timestamp('restored_at')->nullable();
    $table->timestamp('purged_at')->nullable();
    $table->enum('status', ['active', 'restored', 'purged'])->default('active');
    $table->timestamps();
});
```

#### 5. Tabel `storage_whitelists`
Pola nama berkas atau direktori yang dikecualikan dari pemindaian berkas hantu:
```php
Schema::create('storage_whitelists', function (Blueprint $table) {
    $table->id();
    $table->string('pattern_type', 50)->default('path'); // path, extension, regex
    $table->string('pattern_value', 500);
    $table->string('description', 255)->nullable();
    $table->boolean('is_active')->default(true);
    $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
    $table->timestamps();
});
```

#### 6. Tabel `storage_policies`
Konfigurasi ambang batas peringatan, periode retensi, dan jadwal auto-purge:
```php
Schema::create('storage_policies', function (Blueprint $table) {
    $table->id();
    $table->string('key')->unique();
    $table->text('value')->nullable();
    $table->string('description')->nullable();
    $table->timestamps();
});
```

---

## 6. Desain UI/UX & Tampilan Visual (Kaiser Edition)

### 6.1 Skema Warna & Palet Visual
Mengadopsi tema resmi DashLite Enterprise dengan aksen dinamis:
- **Primary Navy / Royal Blue** (`#0971f1` / `#0d6efd`): Aksen utama navigasi, header, dan kartu analitik.
- **Success Emerald** (`#10b981` / `#dcfce7`): Status disk normal, badge terdaftar (*Registered*), dan tombol pulihkan (*Restore*).
- **Warning Amber** (`#f59e0b` / `#fef3c7`): Status disk waspada (>= 75%), indikator berkas duplikat, dan tombol karantina.
- **Danger Crimson** (`#ef4444` / `#fee2e2`): Status disk kritis (>= 90%), berkas hantu (*Orphaned*), broken links, dan aksi hapus permanen.
- **Purple Amethyst** (`#8b5cf6` / `#ede9fe`): Indikator brankas karantina (*Quarantine Vault*).
- **Slate Gray** (`#64748b` / `#f1f5f9`): Teks sekunder, pill counter, dan border card.

---

### 6.2 Visual Blueprint Halaman Storage Center

```
┌──────────────────────────────────────────────────────────────────────────────────────────────────────────────────┐
│  💾 STORAGE CENTER ENTERPRISE                                     [ 🔄 Scan Storage ] [ ⚡ Bersihkan Temp & Log ]│
│  Pusat Diagnostik Kapasitas, Rekonsiliasi Berkas Hantu & Otomasi Pemeliharaan Disk Server                        │
├──────────────────────────────────────────────────────────────────────────────────────────────────────────────────┤
│  [  🧭 Overview & Health  ] [  👻 Berkas Hantu (1.420)  ] [  🔗 Broken Links (12)  ] [  📦 Karantina (84)  ]   │
├──────────────────────────────────────────────────────────────────────────────────────────────────────────────────┤
│                                                                                                                  │
│  ┌─────────────────────────┐ ┌─────────────────────────┐ ┌─────────────────────────┐ ┌─────────────────────────┐  │
│  │     KAPASITAS TOTAL     │ │    RUANG BISA DIBERSIHKAN│ │      STATUS KESEHATAN   │ │   PREDIKSI HABISNYA DISK │  │
│  │   312.4 GB / 500.0 GB   │ │         28.45 GB        │ │       GRADE B+ (GOOD)   │ │         142 HARI         │  │
│  │     [Meter 62.5%]       │ │   Orphaned + Duplicates │ │   "Perlu Karantina Log" │ │  Estimasi: 18 Nov 2026   │  │
│  └─────────────────────────┘ └─────────────────────────┘ └─────────────────────────┘ └─────────────────────────┘  │
│                                                                                                                  │
│  ┌────────────────────────────────────────────────────────────────────────────────────────────────────────────┐  │
│  │  TOOLBAR AKSI MASSAL (SELECT2 + CHECKBOX)                                                                  │  │
│  │  [Aksi Massal: Pindahkan ke Karantina ▼] [Terapkan] | (✓) 18 baris terpilih [Batal]     [🔍 Cari Berkas..]  │  │
│  ├────────────────────────────────────────────────────────────────────────────────────────────────────────────┤  │
│  │  [✓]  #  Tipe      Nama Berkas & Path Asal             Ukuran     Tgl Modifikasi   Status       Aksi       │  │
│  ├────────────────────────────────────────────────────────────────────────────────────────────────────────────┤  │
│  │  [✓]  1  [JPG]     uploads/septic_tank_survey_991.jpg  4.2 MB     12 Des 2025      👻 ORPHANED   [📦] [👁️] │  │
│  │  [✓]  2  [PDF]     manifests/old_draft_manifest.pdf    1.8 MB     04 Jan 2026      👻 ORPHANED   [📦] [👁️] │  │
│  │  [ ]  3  [PNG]     signatures/old_operator_sig.png     240 KB     18 Feb 2026      👻 ORPHANED   [📦] [👁️] │  │
│  └────────────────────────────────────────────────────────────────────────────────────────────────────────────┘  │
│  [ « Sebelumnya ] 1  2  3  4  5 [ Selanjutnya » ]                               Menampilkan 1-10 dari 1.420 Data │
└──────────────────────────────────────────────────────────────────────────────────────────────────────────────────┘
```

---

## 7. Arsitektur Background Worker & Optimasi Performa

Pemindaian storage server yang berisi ribuan berkas tidak boleh dijalankan secara synchronous pada request web biasa untuk menghindari **HTTP 504 Gateway Timeout** atau kehabisan memori server (*PHP Memory Limit Exhaustion*).

### 7.1 Daftar Job Antrean Latar Belakang (Queue Jobs)

1. **`ScanStorageOrphansJob`**:
   - Berjalan pada antrean prioritas rendah (`queue: default` / `low`).
   - Menggunakan generator file iterator (`\RecursiveIteratorIterator` dengan mode *yield stream*).
   - Membaca database menggunakan **cursor pagination** (`chunkById(500)`) untuk mengumpulkan seluruh path berkas yang terdaftar tanpa memuat seluruh baris tabel ke dalam RAM.
   - Memperbarui progress persentase (0% – 100%) ke cache/database yang dipantau oleh komponen Livewire secara reaktif.
2. **`QuarantineFilesBatchJob`**:
   - Memindahkan berkas-berkas terpilih ke folder karantina secara batch.
   - Menggunakan operasi filesystem native `rename()` untuk kecepatan pemindahan instan (*instant zero-copy move* jika pada partisi disk yang sama).
3. **`PurgeExpiredQuarantineJob`**:
   - Dijalankan terjadwal setiap tengah malam via Laravel Scheduler (`schedule:run`).
   - Menghapus permanen file karantina yang nilai `expires_at < now()`.

---

## 8. Alur Kerja & Skenario Penggunaan (Step-by-Step Workflows)

### 8.1 Alur Pemindaian Berkas Hantu (Orphan Scan Workflow)

```mermaid
sequenceDiagram
    autonumber
    actor Admin as SUPER-ADMIN
    participant UI as Livewire UI (StorageCenter)
    participant Queue as Laravel Queue Worker
    participant DB as MySQL Database
    participant Disk as Physical Filesystem

    Admin->>UI: Klik tombol "Mulai Pindai Berkas Hantu"
    UI->>DB: Buat record storage_scan_histories (status: running)
    UI->>Queue: Dispatch ScanStorageOrphansJob(scan_id)
    UI-->>Admin: Tampilkan overlay progress bar reaktif (0%)
    
    Queue->>DB: Kumpulkan set seluruh path berkas terdaftar (Cursor Query)
    Queue->>Disk: Crawl direktori fisik storage/app/public/
    
    loop Setiap Berkas Fisik
        Queue->>Queue: Cek apakah path ada di Daftar DB?
        alt Tidak ada di DB & bukan Whitelist
            Queue->>DB: Insert ke storage_orphaned_files (status: detected)
        else Ada di DB
            Queue->>Queue: Tandai valid
        end
    end

    Queue->>DB: Update storage_scan_histories (status: completed, durasi, ringkasan)
    UI-->>Admin: Notifikasi selesai! Tampilkan tab Berkas Hantu & Total Kapasitas
```

---

### 8.2 Alur Karantina & Pemulihan (Quarantine & Restore Workflow)

```mermaid
sequenceDiagram
    autonumber
    actor Admin as SUPER-ADMIN
    participant UI as Storage Center Table
    participant Service as StorageService
    participant Disk as Physical Storage
    participant Vault as Quarantine Directory
    participant DB as MySQL Database

    Admin->>UI: Pilih 50 file hantu -> Pilih Aksi "Pindahkan ke Karantina"
    UI->>Service: quarantineFiles(ids, retention_days=14)
    loop Setiap File
        Service->>Disk: Pindahkan file dari uploads/xxx ke quarantine/batch_id/xxx
        Service->>DB: Update status orphaned -> quarantined
        Service->>DB: Insert storage_quarantined_files (expires_at = now + 14 hari)
    end
    UI-->>Admin: Alert Berhasil! Ruang disk publik berkurang, file aman di karantina.

    opt Jika Ada File Yang Ternyata Masih Dibutuhkan (Restore)
        Admin->>UI: Buka Tab Karantina -> Klik "Pulihkan Berkas"
        UI->>Service: restoreQuarantinedFile(quarantine_id)
        Service->>Vault: Pindahkan kembali file ke uploads/xxx
        Service->>DB: Update status karantina -> restored
        UI-->>Admin: File kembali aktif di folder aslinya!
    end
```

---

## 9. Keamanan, Integritas Data & Audit Trail

1. **Pencegahan Penghapusan Direktori Sistem (*Path Traversal Protection*):**
   - Seluruh operasi file divalidasi dengan `realpath()` dan dipastikan berada di dalam `storage_path()`.
   - Dilarang keras menerima input path mentah dari user tanpa validasi *whitelist canonical path*.
2. **Audit Trail Lengkap (`iam_audit_logs`):**
   - Setiap aksi pemindaian, karantina, pemulihan, dan penghapusan permanen tercatat dengan detail:
     * `user_id`, `ip_address`, `user_agent`.
     * `action`: `STORAGE_SCAN_INITIATED`, `STORAGE_FILES_QUARANTINED`, `STORAGE_FILE_RESTORED`, `STORAGE_PERMANENT_PURGE`.
     * `details`: Jumlah berkas, total byte yang dibebaskan, dan daftar file hash.
3. **Pemberitahuan Otomatis Kapasitas Kritis:**
   - Jika hasil pemindaian menemukan kapasitas disk > 85% atau berkas hantu > 5 GB, sistem otomatis mengirimkan peringatan ke **Notification Center** dan bot WhatsApp admin.

---

## 10. Rencana Implementasi & Sprint Breakdown

Modul ini diestimasikan selesai dalam **12 Man-Days (Sprint 7.1 – 7.2)**:

| Fase | Durasi | Ruang Lingkup Pengerjaan | Target Deliverables |
|---|:---:|---|---|
| **Fase 1: Database & Core Service** | Hari 1 – 3 | Migrasi 6 tabel storage, `StorageService` upgrade, database registry catalog crawler, recursive filesystem iterator, whitelist filter. | Skema database terinstal, unit test scanning engine berhasil membedakan registered vs orphaned. |
| **Fase 2: Background Jobs & Karantina** | Hari 4 – 6 | Pembuatan `ScanStorageOrphansJob`, `QuarantineFilesJob`, integrasi `WithJobProgress`, sistem karantina aman, 1-click restore, dan scheduler auto-purge. | Pemindaian berjalan di background tanpa timeout, proses karantina dan pemulihan berfungsi 100%. |
| **Fase 3: Deduplikasi & Log Rotation** | Hari 7 – 8 | Mesin hashing SHA-256 berkas duplikat, kalkulator recoverable space, tail log viewer, dan kompresi arsip log `laravel.log.gz`. | Tab Duplikat dan Tab Log beroperasi penuh dengan aksi cerdas. |
| **Fase 4: Perombakan UI/UX (Kaiser Edition)** | Hari 9 – 11 | Desain antarmuka baru DashLite, ApexCharts storage gauge, trend chart, folder treemap, Select2 bulk action toolbar dengan vertical centering presisi, preview modal. | Halaman `/system/storage` tampil mewah, responsif, interaktif, dan mulus. |
| **Fase 5: Testing & Hardening** | Hari 12 | Stress test dengan 10.000 file dummy, pengujian RBAC, verifikasi audit trail, validasi path traversal security. | Dokumentasi modul selesai, zero bug, siap rilis produksi. |

---

## 11. Kriteria Penerimaan (Acceptance Criteria)

| ID | Skenario Pengujian | Hasil yang Diharapkan | Status |
|:---:|---|---|:---:|
| **AC-01** | Akses Role selain `SUPER-ADMIN` | Sistem memblokir akses dan mengembalikan respons HTTP `403 Forbidden`. | Wajib |
| **AC-02** | Eksekusi Pemindaian Berkas Hantu | Sistem memindai storage dan database tanpa timeout, menampilkan daftar berkas yang tidak terdaftar di DB secara presisi. | Wajib |
| **AC-03** | Pengecualian File Whitelist | File sistem seperti `.gitignore`, `.gitkeep`, dan placeholder default tidak terdeteksi sebagai berkas hantu. | Wajib |
| **AC-04** | Pemindahan ke Karantina Aman | File yang dikarantina berpindah fisik ke folder karantina, hilang dari akses publik, dan tercatat di tabel `storage_quarantined_files`. | Wajib |
| **AC-05** | Pemulihan Berkas (Restore) | File di karantina dapat dikembalikan ke path direktori aslinya dengan 1 klik tanpa kerusakan data. | Wajib |
| **AC-06** | Deteksi Berkas Duplikat | Sistem mampu mendeteksi dua atau lebih berkas dengan isi sama (hash identik) dan menghitung potensi ruang yang dapat dihemat. | Wajib |
| **AC-07** | Deteksi Tautan Rusak (Broken Links) | Sistem mampu menemukan record database yang berkas fisiknya sudah tidak ada di disk. | Wajib |
| **AC-08** | Interaktivitas UI & Bulk Action | Toolbar aksi massal menggunakan Select2 dengan teks tengah vertikal sempurna, checkbox multi-select berfungsi akurat dengan penyorotan baris. | Wajib |
| **AC-09** | Visual Donut / Gauge ApexCharts | Grafik kapasitas berubah warna otomatis (Hijau < 75%, Kuning 75-90%, Merah >= 90%) dan menampilkan Health Score. | Wajib |
| **AC-10** | Audit Trail Logging | Seluruh aksi pemindaian, karantina, restore, dan hapus permanen tercatat di log audit sistem. | Wajib |

---

> **Disahkan Oleh**: Tim Arsitektur Sistem & Tim Pengembang Antigravity  
> **Tanggal Rilis Dokumen**: 11 September 2026  
> **Versi Dokumen**: `2.5.0-ENTERPRISE`
