# Modul 02 — Audit UI/UX Menyeluruh Seluruh Admin Panel
## SELARAS Pekanbaru — Mobile Responsive Refactor v2

---

## 1. Metodologi & Cakupan Audit

Audit ini dilakukan secara menyeluruh terhadap seluruh arsitektur tampilan frontend **SELARAS Pekanbaru**, mencakup:
* Seluruh file layout (`layouts/base.blade.php`, `layouts/base-user.blade.php`, `layouts/app.blade.php`, `layouts/public.blade.php`).
* Komponen parsial global (`partials/header.blade.php`, `partials/sidebar.blade.php`, `partials/footer.blade.php`).
* Seluruh komponen antarmuka bersama (`resources/views/components/` - forms, table, modals, dashboard, lltt).
* Seluruh halaman view Livewire (`resources/views/livewire/` - LLTT, System, User, Data, IAM, Public).

Tingkat keparahan (*severity*) diklasifikasikan sebagai:
- **P1 - CRITICAL**: Merusak fungsi bisnis, memotong data penting, tombol tidak dapat ditekan, atau merusak viewport mobile.
- **P2 - MAJOR**: Gangguan tata letak signifikan, teks meluap (*overflow*), tab bertumpuk, atau scroll tersendat.
- **P3 - MINOR**: Inkonsistensi tipografi, margin/padding kurang rapi, atau micro-animation yang hilang.

---

## 2. Audit 8 Komponen Layer Global

### 2.1. Global Layout
| Elemen | Lokasi File | Temuan Masalah Mobile | Severity | Rekomendasi Solusi |
| :--- | :--- | :--- | :--- | :--- |
| **Viewport Meta** | `layouts/base.blade.php:15-18`, `layouts/base-user.blade.php:16-20` | Script JavaScript mengecilkan viewport (`initial-scale=0.9` / `0.7`), menghasilkan tampilan buram di layar retina dan bug sentuh peta. | **P1** | Hapus skrip JS skala dinamis; gunakan universal responsive meta tag dengan `interactive-widget=overlays-content`. |
| **Header Bar** | `partials/header.blade.php:134-218` | Baris kanan header memuat jam/tanggal, tombol fullscreen, switch dark mode, notifikasi, dan avatar user dalam satu baris. Pada layar < 390px, elemen ini bertumpuk dan menabrak breadcrumb. | **P2** | Sembunyikan tanggal dan tombol fullscreen pada mobile (`d-none d-sm-inline-flex`), hanya tampilkan lonceng notifikasi dan avatar. |
| **Breadcrumbs** | `partials/header.blade.php:54-131` | Breadcrumb mobile memiliki dropdown bertingkat yang sering terpotong di tepi layar iPhone SE (320px). | **P2** | Sederhanakan menjadi tombol Back 1-langkah (`ni-arrow-left`) disertai judul halaman aktif yang di-truncate rapi. |
| **Sidebar Menu** | `partials/sidebar.blade.php:1-155` | Drawer sidebar tidak memiliki gesture swipe-to-close di mobile; tombol tutup panah kiri (`ni-arrow-left`) memiliki touch target sempit (< 30px). | **P2** | Perbesar touch target tombol tutup menjadi 44x44px dan tambahkan backdrop touch dismissal otomatis. |
| **Content Wrapper**| `layouts/base.blade.php:43-49` | Kontainer `.container-fluid` memiliki padding horizontal bawaan 24px yang terlalu boros pada layar ponsel 360px. | **P2** | Terapkan responsive padding: `px-2 px-sm-3 px-md-4`. |
| **Footer Bar** | `partials/footer.blade.php` | Footer hak cipta statis seringkali menutupi tombol bottom action bar pada perangkat dengan home indicator panjang. | **P3** | Tambahkan `padding-bottom: max(16px, env(safe-area-inset-bottom))` pada footer. |

---

### 2.2. Dashboard & Telemetri
| Elemen | Lokasi File | Temuan Masalah Mobile | Severity | Rekomendasi Solusi |
| :--- | :--- | :--- | :--- | :--- |
| **Metric Stat Cards** | `livewire/lltt/dashboard/admin-upt-dashboard.blade.php:62-180` | Card deck 4 kolom dipaksakan menjadi 2 kolom padat di mobile (`col-6`), teks persentase tren terpotong. | **P2** | Atur grid adaptif: 1 kolom di < 360px, 2 kolom terstruktur di ≥ 360px, dengan font angka fluid. |
| **Grafik ApexCharts** | `livewire/lltt/dashboard/admin-upt-dashboard.blade.php:190-280` | Grafik volume penyedotan bulanan memiliki tooltip yang keluar layar (*overflow-x*) saat disentuh dengan jari. | **P2** | Konfigurasi `chart.toolbar.show: false` dan `tooltip.fixed.enabled: true` pada layar mobile. |
| **Quick Action Grid**| `livewire/lltt/dashboard/admin-upt-dashboard.blade.php:290-340` | Grid tombol pintas aksi admin terlalu rapat, memicu salah tekan antara "Buat SPK" dan "Live Tracking". | **P2** | Terapkan grid 2x2 yang lapang dengan tombol minimal tinggi 56px dan icon berlatar warna cerah. |

---

### 2.3. Halaman CRUD & Pengelolaan Data
| Elemen | Lokasi File | Temuan Masalah Mobile | Severity | Rekomendasi Solusi |
| :--- | :--- | :--- | :--- | :--- |
| **Dual View Mode Switch**| `livewire/lltt/submission/submission-index.blade.php:70-85` | Default view mode saat pertama kali dibuka adalah tabel (`table`), memaksa pengguna HP melihat baris tabel yang terpotong. | **P1** | Otomatiskan default **Grid View** pada layar mobile (< 768px). |
| **Tombol Buat Data** | `livewire/lltt/submission/submission-index.blade.php:106-113` | Tombol *"Buat Pengajuan"* berukuran panjang (140px+) berada di header tools; pada layar < 400px tombol ini terdorong keluar layar ke kanan. | **P1** | Konversi menjadi **Floating Action Button (FAB)** bulat melayang di sudut kanan bawah pada mobile. |
| **Filter Panel** | `components/custom/table/filter-panel.blade.php:1-120` | Filter panel membuka container dropdown lebar yang mendorong isi halaman ke bawah sejauh 600px+. | **P2** | Ubah filter panel pada mobile menjadi **Slide-Up Bottom Sheet Drawer** dengan backdrop blur. |
| **Bulk Action Bar** | `components/custom/table/show-dropdown.blade.php` | Toolbar aksi massal memiliki Select2 `min-width: 220px` yang tumpah keluar kontainer di layar 360px. | **P2** | Ubah menjadi **Bottom Action Bar** mengapung saat checkbox dicentang. |
| **Paginasi** | `layouts/pagination-links.blade.php:1-90` | Tombol deret angka halaman (1, 2, 3, 4, 5, 6, ...) berderet panjang dan pecah menjadi 2 baris tidak simetris. | **P2** | Sederhanakan paginasi mobile menjadi model *"Halaman X dari Y"* dengan tombol *"Sebelumnya"* dan *"Berikutnya"*. |

---

### 2.4. Halaman Detail Transaksi
| Elemen | Lokasi File | Temuan Masalah Mobile | Severity | Rekomendasi Solusi |
| :--- | :--- | :--- | :--- | :--- |
| **Sticky Action Bar**| `livewire/lltt/submission/submission-detail.blade.php:210-260` | Tombol utama (Tugaskan Armada, SPK, Verifikasi) berada di atas halaman; pengguna yang membaca riwayat di bawah harus scroll 2.000px kembali ke atas. | **P1** | Tambahkan **Sticky Bottom Action Bar** di bagian bawah layar mobile dengan tombol aksi kontekstual. |
| **Nomor SPK & Tiket**| `livewire/lltt/submission/submission-detail.blade.php:899` | String nomor SPK panjang tanpa pemisah kata memicu pelebaran paksa kartu (*card expansion*) di iPhone SE. | **P1** | Bungkus dalam **Monospace Chip** dengan `word-break: break-all;` dan tombol 1-tap copy. |
| **Galeri Bukti Foto**| `livewire/lltt/submission/submission-detail.blade.php:1650-1750`| Thumbnail foto lapangan (septic tank, rumah, bukti bayar) berukuran statis dan lambat dimuat. | **P2** | Terapkan grid 2-kolom dengan `aspect-ratio: 1/1`, lazy-loading, dan touch lightbox modal yang bisa di-swipe. |

---

### 2.5. Komponen Formulir & Input
| Elemen | Lokasi File | Temuan Masalah Mobile | Severity | Rekomendasi Solusi |
| :--- | :--- | :--- | :--- | :--- |
| **Input Font Size** | `components/custom/forms/dinamis-field.blade.php` | Field input memiliki ukuran font 12px-13px, memicu iOS Safari melakukan auto-zoom paksa saat disentuh. | **P1** | Terapkan `font-size: 16px !important;` untuk seluruh field input mobile. |
| **Select2 Dropdown** | `components/custom/forms/select2.blade.php:1-85` | Dropdown Select2 menempel di body dan posisinya meleset saat virtual keyboard muncul. | **P1** | Kaitkan dropdown container ke parent modal/card terdekat dan beri tinggi touch target 44px. |
| **Upload Dokumen** | `components/custom/forms/file-upload.blade.php` | Tidak ada opsi langsung membuka kamera smartphone untuk memotret bukti fisik secara instan. | **P2** | Tambahkan atribut `accept="image/*" capture="environment"` untuk jalan pintas kamera langsung. |

---

### 2.6. Komponen Modal
| Elemen | Lokasi File | Temuan Masalah Mobile | Severity | Rekomendasi Solusi |
| :--- | :--- | :--- | :--- | :--- |
| **Modal Tab Navigation**| `livewire/lltt/operator/operator-index.blade.php:236-290` | 3 tab (Akun, Armada, Kru) berjejer kaku dengan `flex-fill`; pada mobile teks saling tumpang tindih dan keluar batas modal. | **P1** | Ubah menjadi **Horizontal Scroll Strip** dengan `scroll-snap-type: x mandatory` dan `flex-nowrap`. |
| **Modal Height & Footer**| `livewire/lltt/operator/operator-index.blade.php:294, 690` | `modal-body` memiliki `max-height: 65vh;` statis; saat keyboard HP muncul, tombol *"Simpan"* tertutup sepenuhnya. | **P1** | Gunakan tinggi dinamis `height: min(92dvh, 100%)` dengan **Sticky Footer** di atas virtual keyboard. |
| **Scroll Background Chaining**| Seluruh modal | Saat pengguna men-scroll isi modal di HP hingga mentok, halaman latar belakang di belakang modal ikut bergerak liar. | **P1** | Terapkan `overscroll-behavior: contain` pada modal body dan kunci body scroll via JavaScript. |

---

### 2.7. Komponen Peta Digital (Leaflet & MapLibre)
| Elemen | Lokasi File | Temuan Masalah Mobile | Severity | Rekomendasi Solusi |
| :--- | :--- | :--- | :--- | :--- |
| **Map Gesture Hijacking**| `livewire/lltt/submission/submission-detail.blade.php:1581`, `components/custom/forms/map-picker.blade.php` | Peta pratinjau menangkap sentuhan satu jari yang ditujukan untuk scroll halaman (*scroll trapped*). | **P1** | **Strict Readonly Mode**: Matikan seluruh interaksi sentuh, drag, dan zoom pada peta pratinjau; sediakan tombol buka Google Maps luar. |
| **Live Tracking Gating**| `livewire/lltt/submission/submission-detail.blade.php:1570-1593`| Container peta live tracking di-render meski status masih draf atau verifikasi berkas, memboroskan memori WebGL HP. | **P1** | Sembunyikan peta sepenuhnya kecuali status berada pada tahapan operasional lapangan aktif. |

---

### 2.8. Interaksi & Ergonomi Mobile
| Elemen | Lokasi File | Temuan Masalah Mobile | Severity | Rekomendasi Solusi |
| :--- | :--- | :--- | :--- | :--- |
| **Touch Target Kritis**| Seluruh komponen tabel (`.action-btn-*`) | Tombol aksi mata (lihat) dan pensil (edit) berukuran `24px x 24px`, sulit ditekan jari orang dewasa. | **P1** | Tingkatkan ukuran touch target menjadi minimal `44px x 44px` dengan padding transparan. |
| **Tabrakan Toast & FAB**| `layouts/base.blade.php:31, 58` | Notifikasi ToastMagic muncul di sudut kanan bawah, menimpa tombol aksi melayang (FAB) dan tombol simpan. | **P2** | Atur posisi toast mobile berada di bagian atas layar (`top-center` / `top-right`) dengan safe-area offset. |

---

## 3. Analisis 8 Priority Issues Eksisting

### ISSUE 01: Table View & View Mode Standar Global
* **Kondisi Eksisting**: Halaman seperti `SubmissionIndex` memuat tabel berukuran lebar secara default. Tombol *"Buat Pengajuan"* berdimensi 140px mendesak tombol switch dan filter keluar dari viewport mobile.
* **Akar Masalah**: View mode default di-hardcode ke `'table'` tanpa mendeteksi lebar layar atau user-agent mobile. Header tools menggunakan `flex-nowrap` tanpa penanganan overflow responsif.
* **Solusi Baku**:
  1. Default otomatis **Grid Mode** pada resolusi `< 768px`.
  2. Dekstop tetap mengingat session terakhir pengguna (`session('submission_view_mode')`).
  3. Tombol *"Buat Pengajuan"* dikonversi menjadi **Floating Action Button (FAB)** bulat melayang pada mobile.

---

### ISSUE 02: Pengaturan Status & Alur SOP (`ServiceStatusManager`)
* **Lokasi**: `resources/views/livewire/system/dinamis-form/service/service-status-manager.blade.php`.
* **Kondisi Eksisting**:
  - Tombol header *"Reset Alur Standar LLTT"* dan *"Tambah Status Baru"* berukuran raksasa dan bertabrakan pada mobile.
  - Kartu visualisasi flowchart berukuran statis `width: 210px` dengan tanda panah koneksi yang patah tidak beraturan.
  - Badge kategori alur dan status terminal memuat teks panjang yang keluar menembus container kartu.
  - Tabel rincian di bawah tidak memiliki mode card grid untuk layar HP.
* **Solusi Baku**:
  1. Tombol header diubah menjadi icon button atau dropdown action pada mobile.
  2. Flowchart horizontal diberi scroll container terisolasi dengan penanda swipe halus.
  3. Badge status menggunakan `word-break: break-word` dan font responsif `fs-11px`.
  4. Sediakan alternatif Card View untuk daftar rincian status pada layar mobile.

---

### ISSUE 03: Modal Edit Armada & Akun Operator
* **Lokasi**: `resources/views/livewire/lltt/operator/operator-index.blade.php:204-700`.
* **Kondisi Eksisting**:
  - Tiga tab navigasi modal (*Informasi Akun Login*, *Spesifikasi Armada*, *Penetapan Kru*) dipaksakan berjejer dengan `text-nowrap` dan `flex-fill`, merusak lebar modal pada layar < 576px.
  - `modal-body` menggunakan batas statis `max-height: 65vh; overflow-y: auto;`. Saat keyboard muncul untuk mengisi plat nomor atau password, form body terhimpit dan tombol submit hilang.
* **Solusi Baku**:
  1. Terapkan **Scrollable Tab Strip** dengan snap alignment dan dot penanda error validasi.
  2. Gunakan tinggi dinamis `min(92dvh, 100%)` berformat **Bottom Sheet** pada mobile.
  3. Jadikan footer modal berstatus `position: sticky; bottom: 0;` di atas virtual keyboard.

---

### ISSUE 04: Map Preview Readonly (Zero Scroll Trapping)
* **Kondisi Eksisting**: Komponen Leaflet dan MapLibre pada halaman detail pengajuan mengaktifkan event drag dan zoom secara default.
* **Akar Masalah**: Pustaka peta menangkap event touchstart dan touchmove, memutus scroll container jendela utama.
* **Solusi Baku**:
  1. Matikan seluruh opsi interaksi: `dragging: false, touchZoom: false, scrollWheelZoom: false, doubleClickZoom: false, boxZoom: false, tap: false, keyboard: false, zoomControl: false`.
  2. Sematkan banner melayang di bawah peta: *"Buka Navigasi Google Maps"* yang membuka aplikasi Google Maps secara native di smartphone petugas.

---

### ISSUE 05: Admin Workflow Interaction (Scroll, Highlight, Focus, Pulse)
* **Kondisi Eksisting**: Saat admin menekan tombol *"Tugaskan Armada"* atau *"Buat SPK"*, halaman hanya berganti tab secara diam-diam. Pada halaman detail yang sangat panjang, admin bingung di mana formulir penugasan berada.
* **Solusi Baku**:
  1. Jalankan **5-Step Target Protocol**: Buka tab -> Smooth scroll dengan offset sticky header (-80px) -> Berikan animasi pulsa cahaya keyframe (`action-highlight-pulse`) -> Auto-focus pada field pencarian armada / input jam -> Beri feedback visual status.

---

### ISSUE 06: Armada "Sedang Bertugas" Tetap Selectable & Override Modal
* **Lokasi**: `resources/views/components/lltt/armada-card.blade.php:24, 244-263`.
* **Kondisi Eksisting**: Jika armada berstatus `on_duty` (sedang melayani tiket lain), card dinonaktifkan (`clickAction = null`) dan hanya menampilkan peringatan terkunci. Admin tidak bisa melihat rincian tugas apa yang sedang dikerjakan armada tersebut.
* **Solusi Baku**:
  1. Kartu armada tetap dapat diklik (`selectable`).
  2. Menampilkan badge jelas: `[Bertugas: #TIKET-1234]`.
  3. Saat diklik, sistem memunculkan **Modal Lihat Tugas & Override Penugasan**:
     - Menampilkan rincian pelanggan saat ini, alamat, dan estimasi waktu selesai.
     - Menyediakan tombol konfirmasi berotoritas admin: *"Tugaskan Sebagai Antrean Berikutnya"* atau *"Override Armada"*.

---

### ISSUE 07: Nomor SPK & Tiket Overflow
* **Kondisi Eksisting**: String seperti `SPK/Layanan Terjadwal/2026/09/25/00192` dicetak dalam elemen inline tanpa pemutus kata, menyebabkan kartu informasi pada iPhone melebar melebihi layar (*horizontal blow-out*).
* **Solusi Baku**:
  1. Bungkus dalam **Monospace Chip Component**.
  2. Terapkan `word-break: break-all;` atau `overflow-hidden text-truncate`.
  3. Lengkapi dengan tombol salin 1-sentuh (*1-tap copy to clipboard*) dengan feedback ikon centang hijau.

---

### ISSUE 08: Live Tracking Armada Berbasis Tahapan Status
* **Lokasi**: `resources/views/livewire/lltt/submission/submission-detail.blade.php:1568-1594`.
* **Kondisi Eksisting**: Kartu `Live Tracking Armada` tampil permanen di halaman detail pengajuan terlepas dari status tiket (bahkan saat status masih Draf atau Menunggu Verifikasi Dokumen).
* **Solusi Baku**:
  1. Sembunyikan container peta secara kondisional:
     `@if(in_array($submission->status_key, ['DALAM_PERJALANAN', 'TIBA_LOKASI', 'SEDANG_PENYEDOTAN', 'SELESAI']))`.
  2. Pada status lainnya, ganti dengan banner ringkas atau sembunyikan sepenuhnya untuk menghemat konsumsi memori WebGL dan baterai ponsel petugas.

---

## 4. Minimal 20 Temuan Masalah Tambahan Hasil Audit

Berikut adalah **24 masalah nyata tambahan** yang ditemukan langsung dari penelusuran basis kode:

1. **Bug Viewport JS Scaling (`base.blade.php:16-18`)**:
   - Skrip `window.screen.width <= 767` mengubah meta viewport ke `initial-scale=0.9`. Mengakibatkan blur parah pada layar iPhone Retina display dan distorsi tap target pada Leaflet.
2. **Ketiadaan Safe-Area Inset pada Header (`partials/header.blade.php:1`)**:
   - Header fixed (`.nk-header-fixed`) tidak memiliki `padding-top: env(safe-area-inset-top)`, sehingga judul dan tombol hamburger tertutup oleh Dynamic Island / notch iPhone.
3. **Pencarian Cepat Menutup Toolbar (`submission-index.blade.php:47-49`)**:
   - Expandable search membuka input bar yang menutupi seluruh tombol aksi tanpa tombol pembatalan yang jelas di mobile.
4. **Select2 Mengambang Keluar Viewport di HP (`components/custom/forms/select2.blade.php`)**:
   - Posisi dropdown Select2 menggunakan perhitungan absolute yang meleset jika halaman di-scroll saat dropdown terbuka di mobile.
5. **Tombol "Terapkan" Bulk Action Terlalu Sempit (`components/custom/table/show-dropdown.blade.php`)**:
   - Tombol eksekusi bulk action hanya memiliki tinggi 28px, sering tertekan bersamaan dengan checkbox tabel di sampingnya.
6. **Stat Card 2-Kolom Terhimpit di iPhone SE (`submission-index.blade.php:123`)**:
   - `<div class="col-6 col-md-3">` membuat lebar kartu hanya 145px pada iPhone SE (320px), mengakibatkan angka nominal tarif terpotong.
7. **Paginasi Pecah Menjadi 2 Baris (`layouts/pagination-links.blade.php:20-60`)**:
   - Navigasi halaman angka (1, 2, 3, 4, 5) meluap melebihi 360px dan jatuh menjadi baris kedua yang berantakan.
8. **ToastMagic Menabrak Floating Action Button (`layouts/base.blade.php:58`)**:
   - Toast popup muncul di kanan bawah dengan `z-index: 1050`, menutupi tombol FAB dan tombol simpan formulir.
9. **Signature Pad Tidak Responsif (`components/custom/signature-pad.blade.php`)**:
   - Canvas tanda tangan digital memiliki lebar piksel tetap; pada HP goresan tanda tangan menjadi terdistorsi dan tidak sejajar dengan ujung jari.
10. **File Upload Dropzone Terlalu Tinggi (`components/custom/forms/file-upload.blade.php`)**:
    - Kontainer drag-and-drop memiliki tinggi 180px, menghabiskan 40% layar vertikal ponsel saat mengisi form permohonan.
11. **Tidak Ada Indikator Geser pada Tabel (`components/custom/table/filter-panel.blade.php`)**:
    - Tabel yang dapat di-scroll horizontal tidak memiliki gradien bayangan di tepi kanan, membuat pengguna HP mengira data terpotong permanen.
12. **Dropdown Menu Terpotong di Tepi Kanan Layar (`.dropdown-menu-end`)**:
    - Menu opsi pada kartu pengguna atau kartu armada meluap ke luar sisi kanan layar ponsel, memicu munculnya scroll horizontal semu.
13. **Navigasi Tab Detail Tanpa Scroll Snap (`submission-detail.blade.php:300-360`)**:
    - Tab tahapan pengajuan tidak menggunakan snap physics; tab sering berhenti di posisi setengah terpotong di tengah layar.
14. **Ukuran Font Input Memicu Auto-Zoom iOS Safari (`dinamis-field.blade.php:40-90`)**:
    - Input teks dengan font 13px memicu Safari memperbesar layar otomatis setiap kali form disentuh, merusak orientasi layout.
15. **Modal Lightbox Foto Tidak Responsif (`armada-info.blade.php:1041-1064`)**:
    - Lightbox pratinjau foto armada truk tidak memiliki batasan `max-height: 80vh`, membuat tombol tutup di pojok atas terdorong keluar layar.
16. **Kolom Identitas Tabel Kehilangan Konteks saat Di-scroll Horizontal (`table-user-list.blade.php`)**:
    - Kolom nama dan nomor tiket tidak berstatus sticky, sehingga saat tabel digeser ke kanan, admin tidak tahu baris mana yang sedang dilihat.
17. **Empty State Terlalu Besar di Mobile (`submission-index.blade.php:1378-1392`)**:
    - Ilustrasi ikon truk kosong berukuran 64px dengan padding 48px memakan satu layar penuh, menyembunyikan navigasi bawah.
18. **Loading Skeleton Berukuran Desktop (`components/custom/loading-overlay.blade.php`)**:
    - Placeholder skeleton merender 8 kolom tabel desktop di mobile, memicu layout shift drastis saat data kartu asli muncul.
19. **Spinner Loading Tidak Centered di Viewport Mobile (`components/custom/job-progress-overlay.blade.php`)**:
    - Overlay progress bar terpusat pada lebar kontainer desktop sehingga di HP posisinya bergeser ke kanan.
20. **Badge Status Berwarna Pudar Kurang Kontras (`components/lltt/status-badge.blade.php`)**:
    - Varian `.badge-dim` memiliki latar belakang sangat muda yang sulit terbaca di bawah terik sinar matahari oleh petugas lapangan.
21. **Section Form Panjang Tanpa Accordion (`service-status-manager.blade.php`)**:
    - Seluruh konfigurasi alur SOP ditampilkan memanjang tanpa collapsible accordion, menghasilkan scroll halaman melebihi 4.000 pixel.
22. **SweetAlert Konfirmasi Terpotong di Layar 320px**:
    - Dialog konfirmasi hapus data memiliki padding horizontal 32px yang membuat tombol "Ya, Lanjutkan" terhimpit menjadi vertikal patah.
23. **Ketiadaan Pull-to-Refresh pada Tampilan Mobile**:
    - Petugas lapangan harus menekan tombol reload kecil di header atas untuk mengecek status pembaruan tugas armada.
24. **Tabrakan Class CSS Desimal (`form-spacing-and-fields.md`)**:
    - Ditemukan penggunaan class seperti `gap-1.5`, `py-2.5`, dan `mb-2.5` di beberapa komponen Blade yang diabaikan oleh Bootstrap 5 sehingga nilainya jatuh menjadi 0px.
