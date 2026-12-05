# Regression Testing Checklist — Mobile Responsive Refactor v2
## SELARAS Pekanbaru (Layanan Lumpur Tinja Terjadwal UPT PAL Kota Pekanbaru)

Dokumen ini merupakan lembar verifikasi regresi (*Quality Assurance Regression Checklist*) untuk menjamin bahwa pembaruan antarmuka pada rilis **Mobile Responsive Refactor v2** tidak merusak tata letak desktop, tablet, maupun variasi perangkat smartphone.

---

## 🖥️ Matriks Resolusi Pengujian Wajib

| Tipe Perangkat | Resolusi CSS | Kondisi Verifikasi | Status |
| :--- | :--- | :--- | :---: |
| **Desktop Ultra-Wide** | `1920px x 1080px` | Workstation monitor, full dashboard deck | [ ] PENDING |
| **Desktop Standar** | `1440px x 900px` | Laptop MacBook Pro 15", Dell XPS | [ ] PENDING |
| **Desktop Compact** | `1280px x 800px` | Laptop standar 13", ThinkPad | [ ] PENDING |
| **Tablet Landscape**| `1024px x 768px` | iPad 10th gen landscape | [ ] PENDING |
| **Tablet Portrait** | `768px x 1024px` | iPad portrait, Galaxy Tab | [ ] PENDING |
| **Phablet / Max Mobile**| `430px x 932px` | iPhone 14/15/16 Pro Max | [ ] PENDING |
| **Standard Mobile** | `412px x 915px` | Samsung Galaxy S23 / S24 Ultra | [ ] PENDING |
| **Standard Mobile** | `390px x 844px` | iPhone 12 / 13 / 14 / 15 standard | [ ] PENDING |
| **Compact Mobile** | `360px x 800px` | Redmi, Vivo, Samsung A-series | [ ] PENDING |
| **Micro Mobile** | `320px x 568px` | iPhone SE Gen 1, Fold Cover | [ ] PENDING |

---

## 📋 Checklist Pengujian per Komponen & Halaman

### 1. Global Layout & Shell (`layouts/base.blade.php`)
- [ ] **Desktop (1440px)**: Sidebar menu terbuka penuh secara persistent, tidak ada pergeseran logo UPT PAL.
- [ ] **Desktop (1440px)**: Header menampilkan tanggal lengkap, tombol fullscreen, switch tema gelap/terang, lonceng notifikasi, dan avatar profil.
- [ ] **Tablet (768px)**: Sidebar otomatis beralih ke mode compact mini-bar atau off-canvas drawer.
- [ ] **Mobile (390px / 320px)**: Sidebar terbuka sebagai drawer halus dengan backdrop gelap transparan; menyentuh area luar langsung menutup drawer.
- [ ] **Mobile (390px / 320px)**: Header fixed tidak tertutup oleh Dynamic Island / notch iPhone (`env(safe-area-inset-top)`).
- [ ] **Mobile (390px / 320px)**: Breadcrumb tampil ringkas (tombol panah kembali + judul halaman terpotong rapi).
- [ ] **Seluruh Resolusi**: Tidak ada skrip JavaScript yang mengubah meta viewport ke `initial-scale=0.9` atau `0.7`.
- [ ] **Seluruh Resolusi**: Elemen `body` dan `html` memiliki `overflow-x: hidden;` (zero horizontal scroll).

---

### 2. Dual View Mode & Daftar Data (`SubmissionIndex` & `TableUserList`)
- [ ] **Desktop (1440px)**: Tampilan default adalah **Mode Tabel** (kecuali user pernah memilih Grid dalam sesi aktif).
- [ ] **Desktop (1440px)**: Tombol *"Buat Pengajuan"* tampil penuh di kanan header tools dengan teks dan ikon.
- [ ] **Desktop (1440px)**: Tabel menampilkan seluruh kolom data terdistribusi simetris tanpa teks bertumpuk.
- [ ] **Tablet (768px)**: Switch pill `Grid / Tabel` tampil jelas di header kanan.
- [ ] **Mobile (390px / 320px)**: Tampilan default otomatis adalah **Mode Grid (Kartu)**.
- [ ] **Mobile (390px / 320px)**: Tombol *"Buat Pengajuan"* di header digantikan oleh **Floating Action Button (FAB)** melayang di kanan bawah layar.
- [ ] **Mobile (390px / 320px)**: Jika beralih ke Mode Tabel, tabel dibungkus kontainer scrollable dengan `min-width: 780px` dan gradien bayangan di tepi kanan.
- [ ] **Mobile (390px / 320px)**: Paginasi tampil ringkas (*"Halaman X dari Y"*) tanpa tombol angka halaman berbaris yang patah.

---

### 3. Filter Panel & Bulk Actions
- [ ] **Desktop (1440px)**: Menekan tombol filter membuka panel card dropdown di bawah toolbar.
- [ ] **Desktop (1440px)**: Toolbar aksi massal tampil sejajar di kiri atas tabel saat checkbox dicentang.
- [ ] **Mobile (390px / 320px)**: Menekan tombol filter membuka **Slide-Up Bottom Sheet Drawer** (85dvh) dengan tombol *"Terapkan Filter"* lebar penuh.
- [ ] **Mobile (390px / 320px)**: Memilih data memunculkan **Bottom Floating Bulk Action Bar** di atas safe-area dengan counter pill yang jelas.

---

### 4. Modal Formulir & Navigasi Tab (`OperatorIndex`)
- [ ] **Desktop (1440px)**: Modal dialog berposisi centered dengan lebar 860px.
- [ ] **Mobile (390px / 320px)**: Modal beralih menjadi **Bottom Sheet Modal** dengan sudut atas melengkung 20px.
- [ ] **Mobile (390px / 320px)**: Tiga tab navigasi (*Akun*, *Armada*, *Kru*) berada dalam **Horizontal Scroll Strip** yang dapat di-swipe tanpa teks tumpang tindih.
- [ ] **Mobile (390px / 320px)**: Saat virtual keyboard HP muncul untuk mengisi kata sandi atau plat nomor:
  - Layar otomatis men-scroll input aktif ke tengah layar pandang.
  - Tombol *"Simpan Data"* pada footer modal tetap terlihat di atas keyboard virtual tanpa tertutup.
- [ ] **Seluruh Resolusi**: Men-scroll isi modal hingga batas atas/bawah tidak menyebabkan halaman di belakang modal ikut bergeser (*overscroll-behavior: contain*).

---

### 5. Komponen Peta Digital (`MapPickerV2` & Leaflet Preview)
- [ ] **Mode Picker (Form Pemesanan)**:
  - Pin tengah melayang (*floating center pin*) naik dan mantul saat peta digeser.
  - Reverse geocoding otomatis mengisi nama jalan dan RT/RW di Pekanbaru.
  - Tombol GPS mendeteksi lokasi ponsel dengan akurat.
- [ ] **Mode Preview (Detail Pengajuan)**:
  - **100% Interaksi Mati**: Menyentuh peta dengan satu jari pada HP meluncur mulus melewati peta tanpa menghentikan scroll halaman.
  - Tombol *"Buka Navigasi Google Maps"* di dasar peta berfungsi membuka rute langsung di aplikasi Google Maps.
- [ ] **Mode Live Tracking**:
  - Peta live tracking HANYA muncul jika pengajuan berstatus: `DALAM_PERJALANAN`, `TIBA_LOKASI`, `SEDANG_PENYEDOTAN`, `SELESAI`.
  - Pada status draf/verifikasi, container peta tidak di-render (menghemat memori WebGL HP).
- [ ] **Seluruh Resolusi**: Berpindah tab atau meninggalkan halaman membersihkan instance peta tanpa memicu memory leak (*WebGL Context Loss*).

---

### 6. Alur Kerja Admin & Detail Transaksi (`SubmissionDetail`)
- [ ] **Desktop (1440px)**: Tab navigasi detail tampil sejajar di atas kartu informasi.
- [ ] **Mobile (390px / 320px)**: Tombol aksi utama (Tugaskan Armada / Sahkan SPK) selalu terlihat pada **Sticky Bottom Action Bar**.
- [ ] **Mobile (390px / 320px)**: Menekan *"Tugaskan Armada"* memicu smooth scroll ke form armada dengan animasi pulsa cahaya (`action-highlight-pulse`) dan auto-focus pada input pencarian armada.
- [ ] **Mobile (390px / 320px)**: Armada berstatus `on_duty` (sedang bertugas) tetap dapat disentuh untuk memunculkan **Modal Lihat Rincian Tugas Aktif & Konfirmasi Override**.
- [ ] **Mobile (390px / 320px)**: Nomor SPK panjang tampil dalam Monospace Chip yang terpotong rapi dengan tombol 1-sentuh salin ke clipboard.

---

### 7. Pengaturan Status & Alur SOP (`ServiceStatusManager`)
- [ ] **Desktop (1440px)**: Flowchart visual alur SOP tampil dari kiri ke kanan dengan tanda panah koneksi.
- [ ] **Mobile (390px / 320px)**: Flowchart dikonversi menjadi **Vertical Connected Timeline** yang ringkas.
- [ ] **Mobile (390px / 320px)**: Tombol header *"Reset Alur Standar"* dan *"Tambah Status"* tidak saling menabrak dan berukuran proporsional.
- [ ] **Mobile (390px / 320px)**: Badge status panjang melakukan pelipatan kata otomatis (*word-break*) tanpa keluar dari kartu.

---

### 8. Formulir & Elemen Input
- [ ] **Mobile (390px / 320px)**: Seluruh field input teks memiliki `font-size: 16px !important;` sehingga browser Safari di iPhone TIDAK melakukan auto-zoom.
- [ ] **Mobile (390px / 320px)**: Dropdown Select2 memiliki lebar 100% penuh dan tinggi sentuh 44px.
- [ ] **Mobile (390px / 320px)**: Dropzone upload file memiliki tinggi 110px dan menyediakan tombol pintas foto kamera langsung (`capture="environment"`).
- [ ] **Mobile (390px / 320px)**: Canvas tanda tangan digital Kepala UPT menyesuaikan lebar layar HP tanpa goresan tumpul atau blur.
