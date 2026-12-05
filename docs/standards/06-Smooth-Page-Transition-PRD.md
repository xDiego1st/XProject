# 📑 PRD: Zero-FOUC & Smooth Page Transition Framework
## Standar Arsitektur Transisi Mulus & Eliminasi UI Glitch pada Admin Panel SELARAS

> **Dokumen Versi**: 1.0.0  
> **Status**: **DRAFT / PROPOSED** (Menunggu Persetujuan Pengguna)  
> **Target Platform**: Laravel 13 + Livewire 4 + Alpine.js + DashLite / Trezo Admin UI  
> **Fokus Utama**: Menghilangkan efek *race condition* (tampilan berantakan beberapa milidetik sebelum rapi), mencegah *Layout Shift*, dan menciptakan pengalaman navigasi yang *ultra-smooth* (60 FPS).

---

## 1. Latar Belakang & Identifikasi Masalah (Problem Statement)

### 1.1. Gejala yang Dikeluhkan
Saat pengguna berpindah halaman pada area administrasi SELARAS, terjadi anomali visual:
> *"UI stylenya seperti terkena race condition dimana untuk beberapa milidetik tampilan kacau, baru bagus."*

Fenomena ini dikenal di dunia rekayasa antarmuka web modern sebagai kombinasi dari:
1. **FOUC (Flash of Unstyled / Uninitialized Content)**: Elemen HTML tampil dengan format mentah bawaan browser sebelum JavaScript pembungkus (Select2, Alpine, SimpleBar, ApexCharts) selesai diinisialisasi.
2. **Hydration Lag / Plugin Gap**: Jeda waktu sekitar 50ms – 300ms antara saat DOM disisipkan ke halaman dan saat skrip jQuery/Alpine menangkap elemen tersebut untuk mengubahnya menjadi styled widget.
3. **Cumulative Layout Shift (CLS)**: Elemen yang berganti dimensi (misal dropdown `<select>` standar yang tingginya 28px tiba-tiba berubah menjadi Select2 container setinggi 38px) menyebabkan seluruh baris atau kartu di sekitarnya meloncat naik/turun (*jitter*).

### 1.2. Dua Skenario Pergantian Halaman (Dual-Context Breakdown)
Masalah ini muncul dalam dua skenario utama yang memiliki mekanisme teknis berbeda:

| Skenario | Trigger | Mekanisme di Balik Layar | Penyebab Glitch |
| :--- | :--- | :--- | :--- |
| **Skenario A: Pagination Tabel (Data Paging)** | Klik tombol halaman (1, 2, 3, Prev/Next) di tabel | Livewire XHR $\rightarrow$ Server re-render $\rightarrow$ DOM Morphing | Komponen seperti dropdown Select2 (`goToPage`, bulk action) dan baris tabel di-morphing; Select2 hancur dan muncul sebagai `<select>` native selama ~100ms sebelum script re-init berjalan kembali; tinggi container berubah seketika tanpa transisi. |
| **Skenario B: Navigasi Antar Rute Halaman (Route Navigation)** | Klik menu sidebar (misal: Dashboard $\rightarrow$ Pengajuan) | Full HTTP Page Reload | Rantai `@import` CSS di `vendor.css` menyebabkan *render-blocking waterfall*; skrip JS besar di akhir body (`bundle.js`, `scripts.js`) dieksekusi setelah DOM tampil, sehingga elemen form belum ter-skinning. |

---

## 2. Tujuan & Sasaran (Goals & Success Metrics)

1. **Eliminasi 100% Tampilan Kacau (Zero FOUC)**:
   Tidak boleh ada elemen mentah (native dropdown tanpa styling, icon raksasa/rusak, panel unstyled) yang terlihat oleh mata manusia pada kondisi jaringan apa pun.
2. **Cumulative Layout Shift (CLS) < 0.02**:
   Ukuran container tabel, header, dan toolbar tetap stabil (tidak meloncat atau bergetar saat data dimuat).
3. **Smooth Loading Experience (Transisi Halus)**:
   Pergantian halaman data tabel diiringi transisi opacity lembut (`opacity: 0.6` dengan filter blur halus) serta micro-progress bar yang elegan, memberi sinyal visual jelas kepada pengguna bahwa data sedang diperbarui.
4. **Zero State Loss & Memory Safety**:
   Inisialisasi ulang plugin Select2 atau Alpine tidak boleh memicu infinite loop, memory leak, atau duplikasi listener.

---

## 3. Analisis Mendalam Akar Masalah (Deep-Dive Root Causes)

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                          ANATOMI TERJADINYA GLITCH                          │
├─────────────────────────────────────────────────────────────────────────────┤
│ 1. Event Terjadi: User klik Halaman 2 (Pagination) atau Menu Rute Baru      │
│    │                                                                        │
│ 2. DOM Masuk ke Layar (Livewire Morphing / Browser Parsing)                 │
│    ├── Markup HTML mentah dirender: <select class="js-select2">             │
│    ├── Elemen tampil dengan style native browser (border kaku, font default)│
│    └── [GLITCH TERJADI DISINI: 50ms - 250ms WAKTU KOSONG (HYDRATION GAP)]   │
│    │                                                                        │
│ 3. Script JS Eksekusi (DOM Ready / Alpine init / livewire:morph)            │
│    ├── jQuery Select2 membungkus <select> menjadi span .select2-container   │
│    ├── Elemen meloncat dari tinggi 28px ke 38px                             │
│    └── Tampilan baru terlihat "BAGUS" (tetapi pengguna sudah melihat cacat) │
└─────────────────────────────────────────────────────────────────────────────┘
```

Secara mendetail, ada 4 akar masalah teknis:
1. **Ketiadaan CSS Pre-styling untuk Uninitialized Plugins**:
   Class `.js-select2` tidak memiliki CSS inline bawaan di `<head>`. Ketika `<select>` masih berstatus mentah (belum memiliki class `.select2-hidden-accessible`), browser menampilkannya apa adanya.
2. **Ketiadaan Stable Dimension (Min-Height) pada Container**:
   Saat berpindah dari halaman dengan 10 baris ke halaman dengan 3 baris, tinggi container tabel runtuh seketika, menyebabkan footer meloncat drastis.
3. **Chained CSS `@import` Waterfall di `vendor.css`**:
   Di `resources/css/vendor.css`, terdapat lebih dari 15 baris `@import url(...)` termasuk link eksternal Google CDN `animate.min.css`. Browser harus menunggu dependensi selesai diunduh secara serial sebelum stylesheet siap secara utuh.
4. **Livewire Morphing tanpa Loading State yang Halus**:
   Komponen pagination memicu pergantian DOM tanpa indikator visual transisi, sehingga pergantian terasa kasar dan terputus-putus (*jarring*).

---

## 4. Kerangka Kerja Solusi 4 Pilar (The 4-Pillar Solution Framework)

Untuk menjamin tampilan selalu mulus, kami merancang kerangka kerja 4 pilar:

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                       4 PILAR ZERO-FOUC & SMOOTH UI                         │
├─────────────────────────────────────────────────────────────────────────────┤
│  Pilar 1: Critical Head CSS & Pre-Hydration Protection                      │
│           (Menyembunyikan kejanggalan sebelum JS berjalan)                  │
├─────────────────────────────────────────────────────────────────────────────┤
│  Pilar 2: Stable Dimensions & Layout Shift Elimination                      │
│           (Mengunci tinggi toolbar, dropdown, dan tabel agar tidak goyang)  │
├─────────────────────────────────────────────────────────────────────────────┤
│  Pilar 3: Livewire Smooth Morphing & Elegant Loading States                 │
│           (Transisi opacity 60fps + subtle loading progress indicator)      │
├─────────────────────────────────────────────────────────────────────────────┤
│  Pilar 4: Select2 Pre-Skinning & Self-Healing Supervisor                   │
│           (Menyamarkan dropdown native agar menyerupai Select2 sejak awal)  │
└─────────────────────────────────────────────────────────────────────────────┘
```

### Pilar 1: Critical Head CSS & Pre-Hydration Protection
- Menambahkan **Critical CSS Inline** tepat di `<head>` file `layouts/base.blade.php`.
- Memastikan aturan `[x-cloak] { display: none !important; }` dan aturan anti-FOUC langsung dievaluasi oleh browser pada *first paint* sebelum file CSS eksternal selesai diunduh:
  ```css
  /* Sembunyikan elemen native yang akan diubah menjadi Select2 sampai inisialisasi selesai */
  select.js-select2:not(.select2-hidden-accessible) {
      opacity: 0 !important;
      position: absolute !important;
      pointer-events: none !important;
  }
  /* Berikan placeholder visual dengan dimensi identik Select2 DashLite */
  .bulk-select-wrap, .pagination-goto-wrap {
      min-height: 38px;
      position: relative;
  }
  ```

### Pilar 2: Stable Dimensions & Layout Shift Elimination
- Memberikan struktur pembungkus dengan dimensi tetap pada area yang rentan loncat:
  - Wrapper bulk action: `min-width: 220px; height: 38px;`
  - Wrapper goto-page pagination: `width: 70px; height: 32px;`
  - Container tabel/grid: `min-height: 480px;` (menjaga posisi footer dan tombol pagination tetap di posisi yang stabil meskipun data sedang dimuat ulang).

### Pilar 3: Livewire Smooth Morphing & Elegant Loading States
- Mengaktifkan efek transisi visual saat Livewire melakukan pagination request:
  - Pada container tabel/grid:
    ```blade
    <div class="table-responsive position-relative"
         wire:loading.class="table-loading-state"
         wire:target="gotoPage, previousPage, nextPage, perPage, order, filter_status, search">
    ```
  - Efek `.table-loading-state`:
    Memberikan `opacity: 0.5; filter: grayscale(20%); pointer-events: none; transition: opacity 0.2s ease;`.
  - Menambahkan **Micro Top Progress Bar** di atas kartu manajemen data yang aktif secara otomatis saat request Livewire berlangsung, memberi umpan balik visual yang sangat halus (*smooth & responsive*).

### Pilar 4: Select2 Pre-Skinning & Self-Healing Lifecycle Supervisor
- Mencegah kerusakan Select2 saat DOM Morphing dengan memanfaatkan atribut `wire:key` yang presisi.
- Mengoptimalkan integrasi hook `Livewire.hook('morph.updated')` dan `morph.updating` di `partials/scripts.blade.php`:
  - Sebelum morphing dimulai (`morph.updating`): sembunyikan dropdown secara halus tanpa mengubah dimensi container.
  - Setelah morphing selesai (`morph.updated`): jalankan inisialisasi cepat dengan `requestAnimationFrame` untuk mencegah jeda render.

---

## 5. Rencana Implementasi Bertahap (Execution Plan)

### Fase 1: Optimasi Header & Critical Inline Styling
1. Sisipkan blok `<style id="anti-fouc-critical">` langsung di `<head>` pada [resources/views/layouts/base.blade.php](file:///Users/rasyidabdulhalim/Herd/SELARAS/resources/views/layouts/base.blade.php).
2. Optimalkan pemuatan CSS di `vendor.css` (hilangkan `@import` eksternal yang memblokir rendering).
3. Pastikan `[x-cloak]` terpasang permanen di level paling awal.

### Fase 2: Penguncian Dimensi & Pre-Skinning Komponen Form
1. Perbarui komponen [pagination-links.blade.php](file:///Users/rasyidabdulhalim/Herd/SELARAS/resources/views/layouts/pagination-links.blade.php) agar wrapper `goToPage` memiliki dimensi presisi dan tidak berkedip saat morphing.
2. Perbarui wrapper `bulk-select-wrap` pada [table-user-list.blade.php](file:///Users/rasyidabdulhalim/Herd/SELARAS/resources/views/livewire/data/table-user-list.blade.php) dan [submission-index.blade.php](file:///Users/rasyidabdulhalim/Herd/SELARAS/resources/views/livewire/lltt/submission/submission-index.blade.php).

### Fase 3: Pemasangan Livewire Loading States & Micro Progress Bar
1. Tambahkan kelas utilitas CSS untuk `.table-loading-state` dan `.card-loading-shimmer` pada `resources/css/app.css`.
2. Pasang direktif `wire:loading` pada tabel pengajuan, tabel pengguna, dan tabel langganan.

### Fase 4: Lifecycle Hook Supervisor pada JavaScript
1. Sempurnakan fungsi `safeInitSelect2()` dan `initPaginationSelect()` di [partials/scripts.blade.php](file:///Users/rasyidabdulhalim/Herd/SELARAS/resources/views/partials/scripts.blade.php).
2. Manfaatkan `requestAnimationFrame` untuk menjamin rendering DOM terjadi pada siklus refresh layar berikutnya tanpa *frame drop*.

---

## 6. Skenario Pengujian & Kriteria Keberhasilan (Testing & Verification)

| No | Kasus Uji | Skenario Pengujian | Hasil yang Diharapkan |
| :--- | :--- | :--- | :--- |
| **TC-01** | Pagination Ganti Halaman | Klik Halaman 2 pada tabel Pengajuan dengan simulasi DevTools Network Fast 3G | Tabel meredup halus (opacity 0.6), progress bar muncul di atas tabel, data halaman 2 tampil mulus tanpa ada dropdown berantakan atau pergeseran layout. |
| **TC-02** | Select2 Zero Flash | Perhatikan dropdown "Pilih Aksi Massal..." dan dropdown "PAGE [X] OF [Y]" saat ganti halaman | Dropdown tidak pernah menampilkan wujud `<select>` native abu-abu polos; selalu berwujud Select2 DashLite yang rapi. |
| **TC-03** | Route Navigation Antar Halaman | Klik menu sidebar dari Dashboard ke Daftar Pengajuan | Halaman terbuka tanpa kedipan layout putih kasar (FOUC); sidebar menu tetap stabil di posisinya. |
| **TC-04** | Regresi Fungsional | Pilih beberapa baris pada halaman 1 $\rightarrow$ pindah halaman 2 $\rightarrow$ kembali halaman 1 | State seleksi, bulk action, dan fitur Gmail-style tetap bekerja normal 100%. |

---

## 7. Rekomendasi Keputusan untuk Pengguna

Setelah Anda menyetujui konsep PRD ini, kita akan mengeksekusi implementasi mulai dari **Fase 1 (Critical Anti-FOUC Head CSS)** hingga **Fase 4 (Livewire Smooth Morphing State)** secara rapi dan teruji.
