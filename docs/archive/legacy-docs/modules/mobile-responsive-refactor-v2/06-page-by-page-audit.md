# Modul 06 — Audit Rinci Halaman demi Halaman Admin Panel
## SELARAS Pekanbaru — Mobile Responsive Refactor v2

Dokumen ini merupakan audit mendalam dan checklist teknis untuk setiap modul halaman di lingkungan panel administrasi **SELARAS Pekanbaru**.

---

## 1. Dashboard Utama Admin UPT (`AdminUptDashboard`)
* **File View**: `resources/views/livewire/lltt/dashboard/admin-upt-dashboard.blade.php`
* **File Komponen**: `app/Livewire/Lltt/Dashboard/AdminUptDashboard.php`
* **Komponen Terdampak**: Metric Cards Deck, ApexCharts Chart Container, Quick Action Grid, Recent Activity List.
* **Responsive Issue**:
  - Stat cards 4 kolom runtuh menjadi 2 kolom (`col-6`) yang sempit di layar < 380px, menyebabkan angka jutaan rupiah terpotong.
  - Chart ApexCharts memicu horizontal scrollbar saat jari menyentuh garis grafik di mobile.
* **Severity**: **P2 (Major)**
* **Solusi UX**:
  - Konversi stat cards menjadi kartu metrik fluid (1 kolom di iPhone SE, 2 kolom terstruktur di ≥ 380px).
  - Matikan zoom toolbar chart pada mobile dan sematkan legend di bawah grafik.
* **Solusi Teknis**:
  - Ganti class grid: `<div class="col-12 col-sm-6 col-xxl-3">`.
  - Tambahkan konfigurasi ApexCharts: `chart: { toolbar: { show: false } }`.

---

## 2. Daftar Pengajuan Layanan (`SubmissionIndex`)
* **File View**: `resources/views/livewire/lltt/submission/submission-index.blade.php`
* **File Komponen**: `app/Livewire/Lltt/Submission/SubmissionIndex.php`
* **Komponen Terdampak**: Header Tools, Dual-View Switch, Filter Panel, Action Buttons, Bulk Action Toolbar.
* **Responsive Issue**:
  - Default view mode adalah tabel (`table`), sehingga pengguna ponsel disajikan kolom terhimpit.
  - Tombol *"Buat Pengajuan"* berukuran lebar (140px) mendesak tombol filter dan switch keluar dari layar.
  - Checkbox bulk action dan Select2 meluap di mobile.
* **Severity**: **P1 (Critical)**
* **Solusi UX**:
  - Default otomatis **Grid Mode** pada resolusi `< 768px`.
  - Tombol *"Buat Pengajuan"* dikonversi menjadi **Floating Action Button (FAB)** melayang di kanan bawah pada layar ponsel.
  - Bulk action dikonversi menjadi **Bottom Floating Action Bar**.
* **Solusi Teknis**:
  - Update `SubmissionIndex::mount()` untuk mendeteksi user-agent mobile dan memilih grid default.
  - Terapkan komponen `<x-custom.table.filter-panel>` dengan mode Bottom Sheet.

---

## 3. Detail Pengajuan Layanan (`SubmissionDetail`)
* **File View**: `resources/views/livewire/lltt/submission/submission-detail.blade.php`
* **File Komponen**: `app/Livewire/Lltt/Submission/SubmissionDetail.php`
* **Komponen Terdampak**: Navigasi Tab, Peta Preview, Live Tracking Map, Pemilihan Armada, Bukti Foto, Action Cards.
* **Responsive Issue**:
  - Halaman sangat panjang (> 3.000 baris kode). Tombol penugasan armada di atas tidak terlihat saat admin memeriksa riwayat di bawah.
  - Peta preview merebut gestur sentuh scroll halaman (*scroll hijacking*).
  - Peta live tracking muncul bahkan saat pengajuan masih berstatus Draf.
  - Nomor SPK panjang menyebabkan kartu informasi meluap melebihi layar.
* **Severity**: **P1 (Critical)**
* **Solusi UX**:
  - Tambahkan **Sticky Bottom Action Bar** berisi tombol aksi kontekstual ("Tugaskan Armada", "Verifikasi", "Buat SPK").
  - Jadikan peta preview **Strict Readonly** (nonaktifkan seluruh interaksi sentuh).
  - Sembunyikan live tracking map kecuali pengajuan berada pada status lapangan aktif (`DALAM_PERJALANAN`, `TIBA_LOKASI`, `SEDANG_PENYEDOTAN`, `SELESAI`).
  - Bungkus nomor SPK dalam **Monospace Chip** dengan tombol 1-tap copy.
* **Solusi Teknis**:
  - Terapkan event dispatch `scrollAndHighlight` saat tombol alur kerja ditekan.
  - Tambahkan CSS `overscroll-behavior: contain` dan batasi inisialisasi MapLibre secara kondisional.

---

## 4. Jadwal & Penugasan Armada Lapangan (`OperatorMobile` / `Assignment`)
* **File View**: `resources/views/livewire/lltt/assignment/operator-mobile.blade.php`
* **File Komponen**: `app/Livewire/Lltt/Assignment/OperatorMobile.php`
* **Komponen Terdampak**: Task Cards, Route Guidance Map, Status Progress Stepper, Upload Foto Sebelum/Sesudah.
* **Responsive Issue**:
  - Tombol update status ("Mulai Berangkat", "Tiba di Lokasi", "Selesai Sedot") berukuran kecil dan sulit ditekan supir armada di kabin truk.
  - Upload foto bukti tidak memiliki jalan pintas kamera langsung.
* **Severity**: **P1 (Critical)**
* **Solusi UX**:
  - Terapkan tombol aksi raksasa (*Large Action Thumb Button*) dengan tinggi minimal 56px di bagian bawah layar.
  - Sediakan jalan pintas langsung ke kamera smartphone (`capture="environment"`).
* **Solusi Teknis**:
  - Terapkan safe-area padding pada bottom control bar operator.

---

## 5. Manajemen Armada Truk Tangki (`ArmadaInfo` & `ArmadaDetail`)
* **File View**: `resources/views/livewire/lltt/operator/armada-info.blade.php`, `resources/views/livewire/lltt/armada/armada-detail.blade.php`
* **File Komponen**: `app/Livewire/Lltt/Operator/ArmadaInfo.php`, `app/Livewire/Lltt/Armada/ArmadaDetail.php`
* **Komponen Terdampak**: `<x-lltt.armada-card>`, Stat Decks, Modal Lightbox Foto, Tab Kru.
* **Responsive Issue**:
  - Armada yang sedang bertugas (`on_duty`) dikunci sehingga admin tidak dapat melihat rincian tiket yang sedang dikerjakan.
  - Modal lightbox foto armada tidak memiliki batas tinggi responsif.
* **Severity**: **P1 (Critical)**
* **Solusi UX**:
  - Kartu armada sedang bertugas tetap dapat diklik untuk membuka **Modal Rincian Tugas Aktif & Override**.
  - Lightbox foto dibatasi maksimal `85vh` dengan tombol close berposisi safe.
* **Solusi Teknis**:
  - Modifikasi file `<x-lltt.armada-card>` untuk mendukung trigger modal override.

---

## 6. Kelola Operator & Kru (`OperatorIndex`)
* **File View**: `resources/views/livewire/lltt/operator/operator-index.blade.php`
* **File Komponen**: `app/Livewire/Lltt/Operator/OperatorIndex.php`
* **Komponen Terdampak**: Modal Tambah/Edit Armada & Operator, Tab Navigasi Modal, List Operator.
* **Responsive Issue**:
  - Tab navigasi modal (*Akun*, *Armada*, *Kru*) pecah dan berhimpitan di layar < 576px.
  - Modal body memiliki `max-height: 65vh;` statis; saat keyboard aktif, tombol submit tertutup total.
* **Severity**: **P1 (Critical)**
* **Solusi UX**:
  - Tab navigasi modal dikonversi menjadi **Scrollable Strip dengan Snap Physics**.
  - Modal beralih menjadi **Bottom Sheet Drawer** (92dvh) dengan footer sticky di atas keyboard.
* **Solusi Teknis**:
  - Terapkan aturan `docs/rules/modal-mobile-behaviour.md`.

---

## 7. Data Pelanggan Lama / Legacy Customer (`LegacyCustomerIndex`)
* **File View**: `resources/views/livewire/lltt/legacy-customer/legacy-customer-index.blade.php`
* **File Komponen**: `app/Livewire/Lltt/LegacyCustomer/LegacyCustomerIndex.php`
* **Komponen Terdampak**: Tabel Pelanggan, Modal Klaim Akun, Peta Geotagging Alamat Lama.
* **Responsive Issue**:
  - Tabel memuat 8 kolom (Nama, NIK, No. Sambungan, Alamat, Status Klaim, Aksi) yang sangat lebar di mobile.
* **Severity**: **P2 (Major)**
* **Solusi UX**:
  - Sediakan Card Grid View untuk menampilkan kartu profil pelanggan ringkas dengan tombol klaim cepat.
* **Solusi Teknis**:
  - Implementasikan dual view mode sesuai `docs/rules/table-and-viewmode.md`.

---

## 8. Tarif & Master Layanan Sanitasi (`ServiceIndex`)
* **File View**: `resources/views/livewire/system/dinamis-form/service/service-index.blade.php`
* **File Komponen**: `app/Livewire/System/DinamisForm/Service/ServiceIndex.php`
* **Komponen Terdampak**: Card Layanan, Tombol Konfigurasi SOP, Form Tarif Retribusi.
* **Responsive Issue**:
  - Badge tarif dan tombol konfigurasi SOP bertabrakan pada mobile view.
* **Severity**: **P2 (Major)**
* **Solusi UX**:
  - Susun kartu layanan secara vertikal dengan hierarki visual yang jelas: Judul Layanan -> Besaran Tarif -> Tombol Alur SOP.
* **Solusi Teknis**:
  - Ganti flexbox inline menjadi `d-flex flex-column gap-2` pada mobile.

---

## 9. Retribusi & Laporan IPLT (`RetribusiIpltReport`)
* **File View**: `resources/views/livewire/lltt/report/retribusi-iplt-report.blade.php`
* **File Komponen**: `app/Livewire/Lltt/Report/RetribusiIpltReport.php`
* **Komponen Terdampak**: Tabel Rekapitulasi Pembayaran, Filter Rentang Tanggal, Tombol Export Excel/PDF.
* **Responsive Issue**:
  - Filter rentang tanggal (Start Date - End Date) berukuran panjang dan mendorong tombol export keluar layar.
  - Tabel rincian setoran IPLT terpotong tanpa indikator scroll horizontal.
* **Severity**: **P2 (Major)**
* **Solusi UX**:
  - Susun filter tanggal dalam modal atau collapsible drawer.
  - Berikan indikator bayangan geser (*scroll shadow*) pada tabel setoran retribusi.
* **Solusi Teknis**:
  - Terapkan class `.nk-tb-scrollable` dan responsive pagination.

---

## 10. Pengaturan Status & Alur SOP (`ServiceStatusManager`)
* **File View**: `resources/views/livewire/system/dinamis-form/service/service-status-manager.blade.php`
* **File Komponen**: `app/Livewire/System/DinamisForm/Service/ServiceStatusManager.php`
* **Komponen Terdampak**: Flowchart SOP Pipeline, Tombol Reset & Tambah, Terminal Status Section, Rincian Tabel Status.
* **Responsive Issue**:
  - Tombol header *"Reset Alur Standar"* dan *"Tambah Status Baru"* berdimensi lebar dan saling menabrak di mobile.
  - Flowchart node (lebar statis 210px) dan tanda panah koneksi pecah berantakan.
  - Badge kategori dan status terminal meluap keluar batas kartu.
* **Severity**: **P1 (Critical)**
* **Solusi UX**:
  - Flowchart dikonversi menjadi **Vertical Connected Step Timeline** pada mobile.
  - Tombol header dirampingkan menjadi icon pill buttons.
  - Teks badge status panjang dilipat rapi (*word-break*).
* **Solusi Teknis**:
  - Terapkan aturan `docs/rules/badge-and-status-responsive.md`.

---

## 11. Pengaturan Pejabat & TTD Digital Kepala UPT (`KepalaUptSettings`)
* **File View**: `resources/views/livewire/lltt/settings/kepala-upt-settings.blade.php`
* **File Komponen**: `app/Livewire/Lltt/Settings/KepalaUptSettings.php`
* **Komponen Terdampak**: Form NIP/Pangkat, Canvas Signature Pad, Upload Stempel Resmi, Auto-TTD Session Toggle.
* **Responsive Issue**:
  - Canvas tanda tangan digital memiliki ukuran piksel statis, memicu goresan tumpul dan keluar batas di smartphone Kepala UPT.
* **Severity**: **P1 (Critical)**
* **Solusi UX**:
  - Canvas tanda tangan otomatis menyesuaikan lebar layar ponsel (100% responsive width).
  - Tambahkan tombol pintas bersihkan dan simpan yang mudah ditekan jempol.
* **Solusi Teknis**:
  - Update `signature-pad.blade.php` dengan penanganan DPR dan touch event non-blocking.

---

## 12. Master Data & Form Dinamis Engine (`DinamisFormIndex`)
* **File View**: `resources/views/livewire/system/dinamis-form/dinamis-form-index.blade.php`
* **File Komponen**: `app/Livewire/System/DinamisForm/DinamisFormIndex.php`
* **Komponen Terdampak**: Form Builder, Input Type Selector, Field Ordering List.
* **Responsive Issue**:
  - Drag-and-drop urutan field form dinamis sulit dikendalikan via layar sentuh.
* **Severity**: **P2 (Major)**
* **Solusi UX**:
  - Sediakan tombol panah naik/turun (*Move Up / Move Down*) sebagai alternatif drag-and-drop sentuh pada mobile.
* **Solusi Teknis**:
  - Terapkan tombol `wire:click="moveFieldUp(...)"` pada tampilan layar < 768px.

---

## 13. Manajemen Pengguna Sistem (`TableUserList`)
* **File View**: `resources/views/livewire/user/table-user-list.blade.php`
* **File Komponen**: `app/Livewire/User/TableUserList.php`
* **Komponen Terdampak**: User Grid Card, Table View, Bulk Role Assignment, Filter Panel.
* **Responsive Issue**:
  - Kolom tabel nama, email, role, dan 2FA sangat padat di layar ponsel.
* **Severity**: **P2 (Major)**
* **Solusi UX**:
  - Default **Card Grid View** pada mobile; setiap kartu menampilkan avatar, nama, role badge, dan tombol edit cepat.
* **Solusi Teknis**:
  - Adopsi acuan baku dari `docs/rules/table-and-viewmode.md`.

---

## 14. Hak Akses & Role Permission IAM (`RoleManagement`)
* **File View**: `resources/views/livewire/system/iam/role-management.blade.php`
* **File Komponen**: `app/Livewire/System/Iam/RoleManagement.php`
* **Komponen Terdampak**: Matriks Checkbox Izin (Permissions Matrix), Modal Tambah Role.
* **Responsive Issue**:
  - Matriks perizinan Spatie (ratusan checkbox izin modul) berbentuk tabel lebar yang tidak dapat dibaca di ponsel.
* **Severity**: **P2 (Major)**
* **Solusi UX**:
  - Kelompokkan izin per modul dalam **Collapsible Accordion Cards** dengan opsi centang *"Pilih Semua Izin Modul Ini"*.
* **Solusi Teknis**:
  - Gunakan AlpineJS `x-data="{ open: false }"` untuk setiap grup permission.

---

## 15. Profil Pengguna & Keamanan Akun (`UserProfile`)
* **File View**: `resources/views/livewire/user/profile.blade.php`
* **File Komponen**: `app/Livewire/User/Profile.php`
* **Komponen Terdampak**: Form Ubah Kata Sandi, Aktivasi 2FA Google Authenticator, Riwayat Login Sesi.
* **Responsive Issue**:
  - QR Code 2FA berukuran terlalu besar atau tidak terpusat di mobile, tabel sesi perangkat aktif memicu horizontal scrollbar.
* **Severity**: **P2 (Major)**
* **Solusi UX**:
  - Pusatkan QR Code 2FA dengan ukuran proporsional (160x160px) dan sediakan tombol salin kunci rahasia (*secret key*).
  - Tampilkan riwayat sesi dalam format list card dengan tombol *"Putus Sesi Ini"*.
* **Solusi Teknis**:
  - Terapkan layout 1 kolom penuh pada layar mobile.
