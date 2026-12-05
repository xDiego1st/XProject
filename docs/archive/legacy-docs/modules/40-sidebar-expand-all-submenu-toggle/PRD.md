# PRD — Modul 40: Sidebar Expand All / Collapse All Submenu Toggle & State Persistence

## Modul 40: Navigasi Sidebar — Buka & Tutup Semua Sub-Menu (Expand/Collapse All Toggle)

> **Document ID:** `PRD-40-SIDEBAR-EXPAND-ALL-SUBMENU-TOGGLE-01`  
> **Priority:** P1 (High Usability & Productivity Enhancement)  
> **Sprint Target:** Sprint 10.3  
> **Role Access:** Semua Role Pengguna Admin / Dasbor Internal (SUPER-ADMIN, Kepala UPT PAL, Admin UPT PAL, dsb.)  
> **Status:** ✅ Approved & Implemented  
> **Tanggal:** 30 Oktober 2026 | **Versi:** 1.0.0  

---

## 1. Executive Summary

Sidebar administrasi SELARAS memiliki struktur hierarki navigasi yang kaya (*multi-level menu*) dengan berbagai kelompok menu (*Pillars*) yang memiliki anak menu (*children menus* / sub-menu). Pada navigasi standar, sub-menu yang tidak aktif berada dalam posisi terlipat (*collapsed*), sehingga pengguna yang ingin mengeksplorasi modul lain harus mengklik satu per satu menu induk.

Fitur **Buka / Tutup Semua Sub-Menu (*Expand / Collapse All*)** menghadirkan tombol aksi cepat (*quick toggle button*) yang diletakkan tepat di sebelah kanan kolom pencarian menu (`Cari menu... (⌘K)`). Fitur ini memberikan kendali penuh kepada pengguna untuk:
1. **Buka Semua (*Expand All*):** Menampilkan seluruh anak menu (*children menus*) secara serentak sehingga seluruh struktur menu terbuka dan mudah diakses tanpa klik berulang.
2. **Tutup Semua (*Collapse All*):** Mengembalikan seluruh anak menu ke posisi terlipat rapat (*collapsed*), menyisakan hanya menu aktif pada halaman yang sedang dibuka untuk menjaga kerapian antarmuka.
3. **Persistensi Status (*State Persistence*):** Pilihan preferensi pengguna disimpan di `localStorage` per peramban (*browser*), sehingga status buka/tutup tidak hilang saat halaman disegarkan (*refresh*) atau saat berpindah rute dengan navigasi Livewire SPA.
4. **Optimalisasi Tanpa Konflik (*Zero Conflict & High Performance*):** Terintegrasi harmonis dengan fitur pencarian instan menu, tidak menimbulkan pergeseran tata letak (*Cumulative Layout Shift* = 0), dan mendukung penuh mode gelap (*Dark Mode*) serta tampilan *mobile*.

---

## 2. Problem Statement & Latar Belakang

### 2.1 Anomali & Hambatan Pengguna
1. **Aksesibilitas Lambat untuk Pengguna *Power User*:** Administrator atau pimpinan yang sering mengelola lintas modul harus berulang kali mengklik menu induk untuk melihat isi sub-menu.
2. **Keterbatasan Eksplorasi Cepat:** Dalam rapat atau monitoring harian, pimpinan (seperti Kepala UPT PAL atau SUPER-ADMIN) sering kali ingin melihat lanskap seluruh fitur yang tersedia dalam satu pandangan utuh (*bird's-eye view*).
3. **Ketiadaan Preferensi Persisten:** Jika pengguna membuka beberapa menu secara manual, setiap kali rute berpindah (*page transition*) atau *refresh*, menu kembali terlipat ke kondisi awal.

### 2.2 Dampak Solusi
- **Efisiensi Navigasi:** Memangkas waktu klik navigasi hingga 75% saat pengguna memerlukan akses cepat ke sub-modul tersembunyi.
- **Fleksibilitas Antarmuka:** Memberikan kebebasan personalisasi antarmuka navigasi (mode ringkas vs mode terbuka penuh).
- **Pengalaman Halus (*Frictionless UX*):** Transisi animasi yang mulus dengan umpan balik visual (*tooltip*, perubahan ikon, status aktif).

---

## 3. Alur Kerja & Diagram Logika Sistem

```mermaid
flowchart TD
    Start["Pengguna Klik Tombol Toggle\n(#sidebarExpandAllToggleBtn)"] --> CheckCurrentState{"Status Saat Ini?"}
    
    CheckCurrentState -->|Collapsed (Off)| ActionExpand["Aktifkan Mode 'Expand All':\n1. Set state = true\n2. Buka semua .nk-menu-sub (display: block)\n3. Tambahkan class .active pada .has-sub\n4. Ubah icon: ni-unfold-less\n5. Update tooltip: 'Tutup Semua Sub-Menu'\n6. Tambahkan style aktif (primary tint)\n7. Simpan localStorage = 'true'"]
    
    CheckCurrentState -->|Expanded (On)| ActionCollapse["Aktifkan Mode 'Collapse All':\n1. Set state = false\n2. Sembunyikan .nk-menu-sub non-aktif (display: none)\n3. Hapus class .active pada .has-sub non-aktif\n4. Pertahankan menu halaman saat ini (.current-page)\n5. Ubah icon: ni-unfold-more\n6. Update tooltip: 'Buka Semua Sub-Menu'\n7. Kembalikan style default\n8. Simpan localStorage = 'false'"]

    ActionExpand --> EndState["Selesai & Sinkron"]
    ActionCollapse --> EndState

    PageLoad["Halaman Dimuat / livewire:navigated"] --> ReadStorage["Baca localStorage('selaras_sidebar_expand_all')"]
    ReadStorage --> IsTrue{"Nilai == 'true'?"}
    IsTrue -->|Ya| RestoreExpand["Otomatis Terapkan Mode Expand All"]
    IsTrue -->|Tidak / Null| RestoreDefault["Biarkan Mode Standar (Collapsed)"]
```

---

## 4. Spesifikasi Fungsional

### 4.1 Elemen Antarmuka (UI Components)
1. **Container Penempatan:**
   - Elemen `.sidebar-search-container` pada `resources/views/partials/sidebar.blade.php` diubah menjadi *flex row* (`d-flex align-items-center gap-1`).
   - Sisi kiri: Kolom pencarian `#sidebarMenuSearchInput` (`flex-grow-1`).
   - Sisi kanan: Tombol toggle `#sidebarExpandAllToggleBtn` (`flex-shrink-0`).

2. **Spesifikasi Tombol Toggle (`#sidebarExpandAllToggleBtn`):**
   - **Dimensi:** Tinggi 34px, Lebar 34px (serasi 1:1 dengan tinggi kolom pencarian).
   - **Bentuk:** *Rounded* 8px (`border-radius: 8px`), terintegrasi dengan variabel `--sb-search-bg` dan `--sb-search-border`.
   - **Aksesibilitas (A11y):**
     - `aria-label="Buka Semua Sub-Menu"` / `"Tutup Semua Sub-Menu"`
     - `aria-pressed="false"` (saat tertutup) dan `aria-pressed="true"` (saat terbuka)
     - `data-bs-toggle="tooltip"`, `data-bs-placement="bottom"`
     - Fokus keyboard jelas via `:focus-visible` (ring konsisten).

3. **Status Visual:**
   | Status | Ikon | Tooltip / Judul | `aria-pressed` | Styling CSS |
   |---|---|---|---|---|
   | **Collapsed (Tutup)** | `<em class="icon ni ni-unfold-more"></em>` | *"Buka Semua Sub-Menu"* | `false` | Netral / muted border & bg, hover ke surface |
   | **Expanded (Buka)** | `<em class="icon ni ni-unfold-less"></em>` | *"Tutup Semua Sub-Menu"* | `true` | Class `.is-expanded`: background primary tint, border primary, warna aksen primary |

### 4.2 Logika Perilaku & Interaksi
1. **Saat Klik Expand All:**
   - Semua elemen `.nk-menu-item.has-sub` diberi class `active`.
   - Semua elemen `.nk-menu-sub` di bawahnya ditampilkan (`style.display = 'block'`).
   - Tanda panah *chevron* DashLite berputar 90 derajat secara otomatis karena class `.active`.
   - Tombol toggle berubah menjadi status aktif (`.is-expanded`, `ni-unfold-less`).
   - LocalStorage disetel ke `'true'`.

2. **Saat Klik Collapse All:**
   - Semua elemen `.nk-menu-item.has-sub:not(.current-page)` dihapus class `active`-nya.
   - Semua elemen `.nk-menu-sub` yang bukan merupakan induk dari halaman aktif disembunyikan (`style.display = 'none'`).
   - Induk dari halaman aktif (`.current-page`) tetap terbuka agar pengguna tidak kehilangan konteks navigasi saat ini.
   - Tombol toggle kembali ke status normal (`ni-unfold-more`).
   - LocalStorage disetel ke `'false'`.

3. **Harmoni dengan Pencarian Instan Menu (`#sidebarMenuSearchInput`):**
   - Ketika pengguna mengetik di kolom pencarian, sistem pencarian instan memfilter menu yang relevan.
   - Ketika teks pencarian dikosongkan (atau tombol clear diklik / tombol Escape ditekan), sistem memeriksa status toggle:
     - Jika status toggle aktif (`Expand All`), seluruh menu dikembalikan ke posisi terbuka penuh.
     - Jika status toggle tidak aktif, menu dikembalikan ke posisi standar (hanya menu halaman aktif yang terbuka).

4. **Persistensi State (`localStorage`):**
   - Kunci penyimpanan: `selaras_sidebar_expand_all`.
   - Listener diterapkan pada `DOMContentLoaded` dan event `livewire:navigated` (untuk mendukung navigasi SPA Livewire 4).

---

## 5. Optimalisasi & Non-Functional Requirements (NFR)

1. **Performa & Zero Layout Shift (CLS = 0):**
   - Dimensi tombol dibuat tetap 34x34px dengan `flex-shrink: 0`.
   - Perubahan ikon dan status tidak mengubah lebar sidebar atau kolom pencarian.
2. **Dukungan Mode Gelap (*Dark Mode*) & Tema Dasbor:**
   - Menggunakan token CSS variabel yang sudah ada di sidebar: `--sb-search-bg`, `--sb-search-border`, `--sb-text`, `--sb-text-muted`, `--sb-active-accent`.
3. **Sidebar Ringkas (*Compact Mode*):**
   - Saat sidebar dalam mode *compact* (layar desktop diminimalkan), elemen kontainer pencarian dan tombol toggle secara alami disembunyikan sesuai aturan CSS `.is-compact:not(:hover) .sidebar-search-container`, sehingga tidak merusak tampilan sidebar mini.
4. **Responsivitas Ponsel (*Mobile Responsiveness*):**
   - Pada layar *mobile*, tombol toggle tetap mudah diakses di samping kolom pencarian dengan *touch target* minimal yang sesuai standar W3C.

---

## 6. Rencana Pengujian (Testing Strategy)

1. **Unit & Feature Test (PHPUnit):**
   - File: `tests/Feature/SidebarExpandAllSubmenuTest.php`
   - Memastikan tombol toggle `#sidebarExpandAllToggleBtn` dirender dengan atribut yang tepat.
   - Memastikan ikon default `ni-unfold-more` dan atribut aksesibilitas terpasang.
   - Memastikan rendering sidebar berhasil tanpa error untuk berbagai tingkatan peran (SUPER-ADMIN, Kepala UPT PAL, dsb.).
2. **Browser Interaction Test:**
   - Memverifikasi klik tombol toggle membuka seluruh `.nk-menu-sub`.
   - Memverifikasi klik kedua menutup sub-menu non-aktif.
   - Memverifikasi penyimpanan nilai di `localStorage`.
   - Memverifikasi saat pencarian dibersihkan, status sub-menu mengikuti toggle state.

---

## 7. Kesimpulan & Status Implementasi

Modul 40 melengkapi pengalaman navigasi administrasi SELARAS dengan memberikan kontrol ekspansi sub-menu satu sentuhan (*one-touch accordion expand/collapse*) yang intuitif, cepat, persisten, dan terintegrasi mulus dengan arsitektur Livewire 4 dan DashLite.

