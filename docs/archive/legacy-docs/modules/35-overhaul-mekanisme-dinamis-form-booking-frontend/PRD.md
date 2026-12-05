# Product Requirements Document (PRD)
## Overhaul Total Mekanisme Dinamis Form Booking Menjadi Frontend-First Reactive Engine

---

### Metadata Dokumen
- **Modul**: Modul 35 — Overhaul Form Booking Publik (Frontend-First Reactive Architecture)
- **Document ID**: `PRD-35-BOOKING-FRONTEND-OVERHAUL-01`
- **Target URL**: `https://surveyor.pekanbaru.go.id/superapp/booking` (Route: `/superapp/booking`)
- **Benchmark URL (Lancar/No-Lag)**: `https://surveyor.pekanbaru.go.id/form/s/data-warga-pku` (Route: `form/s/{slug}`)
- **Aplikasi**: SELARAS SuperApp — UPT PAL Dinas PUPR Kota Pekanbaru
- **Prioritas**: 🔴 **P0 / Blocker** (Critical User Experience, Browser Crash & Conversion Drop)
- **Batasan Ruang Lingkup**: **Murni Sisi Front-End** (Zero Breaking Changes pada Skema Database & Kontrak API Backend)
- **Target Release**: Sprint 9.3 (Q4 2026)
- **Status**: 📝 Draft Final — Siap Direview & Implementasi

---

## 1. Executive Summary & Latar Belakang Masalah

Halaman `/superapp/booking` merupakan portal layanan publik digital paling vital pada aplikasi SELARAS Kota Pekanbaru. Melalui formulir ini, masyarakat dan pelaku usaha mendaftarkan permohonan layanan sanitasi, meliputi penyedotan kakus, sambungan pipa air limbah baru (SPALD-T), perbaikan pipa tersumbat, **Layanan Lumpur Tinja Terjadwal (L2T2)**, hingga pembuangan lumpur tinja swasta ke IPAL Bambu Kuning.

### 1.1. Gejala & Kendala Nyata di Lapangan
Berdasarkan uji coba di lingkungan produksi (`https://surveyor.pekanbaru.go.id/superapp/booking`), pengguna mengalami tiga kegagalan performa fatal:
1. **Memuat Formulir Sangat Lambat (High Initial Load & TTI):**
   Saat membuka halaman atau setelah memilih jenis layanan, halaman mengalami jeda kosong/loading yang lama (3-7 detik di jaringan mobile) sebelum formulir isian data muncul.
2. **Interaksi Pilihan Select Macet / Freeze (Stuck):**
   Saat pengguna memilih opsi dropdown atau memilih kartu interaktif — **khususnya "Pilihan Siklus Pengurasan Rutin (L2T2)"** (1 bulan, 3 bulan, 6 bulan, 12 bulan) — UI tidak memberikan respon visual seketika, kursor macet, tombol tidak dapat diklik.
3. **Browser Menjadi "Not Responding" (Thread Utama CPU 100% Hang):**
   Peramban (terutama Google Chrome di Android dan Desktop) memunculkan dialog error *"Page Unresponsive / Halaman Tidak Menanggapi"* atau tab browser mengalami *crash* mendadak (*Aw, Snap!*).

```
[Kondisi Eksisting: Server-Roundtrip Fragile Loop]
User Klik Siklus / Select 
       │
       ▼
HTTP POST Livewire (/livewire/update)  [Latency 500-1500ms]
       │
       ▼
PHP Re-evaluate & Re-render (Index.php, 1.937 Baris Blade)
       │
       ▼
Morphdom Full-Tree Patching
       │
       ├─► Re-init Bootstrap Tooltip pada SEMUA elemen (Looping tanpa dispose)
       ├─► MutationObserver Body mendeteksi perubahan -> Purge & Re-calc styles
       ├─► jQuery Select2 $watch mendeteksi update -> Trigger 'change.select2'
       ├─► Lenis Scroll ResizeObserver mendeteksi DOM rewrite -> Raf thrashing
       │
       ▼
💥 MAIN THREAD BROWSER TERKUNCI (100% CPU USAGE) ──► NOT RESPONDING!
```

### 1.2. Visi Solusi: "100% Client-Side Reactive State Engine"
Perombakan dilakukan **khusus dari sisi Front-End** tanpa merusak integritas backend Laravel Livewire:
> **"Seluruh perubahan form, seleksi kartu siklus, penggantian opsi dropdown, evaluasi kondisi field (show/hide), kalkulasi tarif instan, dan navigasi tahapan stepper dialihkan 100% ke memori browser lokal (Alpine.js Store). Server Livewire TIDAK LAGI DIHUBUNGI saat pengguna memilih atau mengetik form. Server hanya dihubungi satu kali pada saat tombol akhir 'Submit Permohonan' ditekan."**

---

## 2. Audit Teknis Mendalam & Analisis Akar Masalah (Root Cause Analysis)

Investigasi mendalam pada kode sumber `app/Livewire/Public/Booking/Index.php`, `resources/views/livewire/public/booking/index.blade.php`, `resources/views/components/custom/forms/public-select2.blade.php`, dan `resources/views/partials/scripts.blade.php` mengungkap 6 akar masalah utama:

### 2.1. Akar Masalah 1: `wire:click` Roundtrip pada Elemen Pilihan Visual Statis (`siklus_layanan`)
Pada baris 1487 `index.blade.php`:
```blade
<div wire:click="$set('formdata.siklus_layanan', '{{ $opt['value'] }}')"
     class="p-3 rounded-3 border position-relative text-start cursor-pointer ...">
```
* **Masalah:** Memilih siklus pengurasan rutin hanyalah aksi memilih opsi form (sama seperti radio button). Namun, implementasi saat ini menggunakan `wire:click="$set(...)"`, yang memicu panggilan jaringan HTTP POST AJAX ke server PHP.
* **Dampak:** Pengguna harus menunggu roundtrip jaringan. Jika koneksi lambat atau pengguna mengklik dua kali secara cepat, request menumpuk di antrean Livewire, mengakibatkan UI macet.

### 2.2. Akar Masalah 2: Ledakan Instansiasi Ulang Bootstrap Tooltip pada `morph.updated`
Pada baris 1811 `index.blade.php`:
```javascript
Livewire.hook('morph.updated', (el, component) => {
    initTooltips();
});
```
Dan pada baris 196 & 208 `resources/views/partials/scripts.blade.php`:
```javascript
Livewire.hook('morph.updated', function () {
    safeInitTooltips();
});
```
* **Masalah:** Setiap kali Livewire menerima respon dari server (misal setelah klik kartu siklus), event `morph.updated` ditembakkan. Fungsi `initTooltips()` menjalankan:
  `document.querySelectorAll('[data-bs-toggle="tooltip"]').map(el => new bootstrap.Tooltip(el))`
  Setiap kolom form memiliki icon tanda tanya bantuan (`$field->desc`) dengan atribut `data-bs-toggle="tooltip"`.
* **Dampak Fatal:** Ratusan objek Bootstrap Tooltip baru dibuat di atas objek lama tanpa pernah di-dispose. Bersamaan dengan itu, `MutationObserver` global di `scripts.blade.php` memantau `document.body` dan terus menjalankan `purgeTooltips()`, menciptakan **siklus reflow/layout thrashing tanpa henti** di main thread.

### 2.3. Akar Masalah 3: Feedback Loop Reaktivitas Antara jQuery Select2 dan Alpine.js
Pada komponen `resources/views/components/custom/forms/public-select2.blade.php`:
```javascript
el.on('change', function(e) {
    let currentVal = el.val();
    if ($wire.get('{{ $model }}') !== currentVal) {
        $wire.set('{{ $model }}', currentVal, isReactive ? true : false);
    }
});

let syncValFromLivewire = (newVal) => {
    ...
    el.val(newVal).trigger('change.select2');
};

this.$watch(() => $wire.get('{{ $model }}'), (val) => {
    syncValFromLivewire(val);
});

window.addEventListener('select2:sync-values', () => {
    syncValFromLivewire($wire.get('{{ $model }}'));
});
```
* **Masalah:**
  1. Komponen ini memasang `setInterval` 50ms untuk mengecek kesiapan jQuery Select2.
  2. Komponen mendaftarkan event listener ke `window` (`select2:sync-values`, `reinitSelect2`) **tanpa pernah membersihkannya (unlisten) saat unmount/morph**, mengakibatkan *memory leak*.
  3. Ketika model Livewire diperbarui (misalnya akibat klik `siklus_layanan`), watcher Alpine `$watch(() => $wire.get(...))` memanggil `syncValFromLivewire()`, yang mengeksekusi `el.val(newVal).trigger('change.select2')`. Pemanggilan event ini memicu handler `el.on('change')`, yang kembali memanggil `$wire.set()`.
* **Dampak:** Terjadi **Infinite Ping-Pong Event Loop** antara Alpine, jQuery Select2, dan Livewire. Inilah penyebab utama **halaman menjadi NOT RESPONDING** saat berinteraksi dengan form!

### 2.4. Akar Masalah 4: Template Monolitik Raksasa (170 KB HTML) & Livewire DOM Morphing
* File `index.blade.php` berukuran **170.641 byte (1.937 baris)** dan komponen PHP `Index.php` berukuran **83.341 byte (1.916 baris)**.
* Di dalamnya tertanam seluruh markup: Hero banner, Stepper, Grid Kategori, Grid Layanan, Sub-layanan, Form Dinamis (ratusan elemen input), 4 buah Modal (Preview, Success, Legacy Claim, Lookup), Card Siklus L2T2, Card Waktu IPAL, Card Armada Truk, dan puluhan blok CSS inline.
* Setiap kali terjadi update Livewire sekecil apapun, server me-render ulang seluruh 1.937 baris Blade, mengirimkan diff raksasa, dan peramban dipaksa membandingkan serta me-replace ribuan node DOM (*Morphdom*).

### 2.5. Akar Masalah 5: Lenis Smooth Scroll ResizeObserver Thrashing
Pada `public/front-assets/js/main.js`, pustaka Lenis diinisialisasi secara global dan mengikat `ResizeObserver` pada `window` dan `document.documentElement`. Ketika Livewire me-morph DOM form yang besar, `ResizeObserver` memicu event scroll recalculation berulang-ulang di tengah siklus rendering, memperparah browser freeze.

### 2.6. Akar Masalah 6: Redundant Sequential HTTP Fallback pada Data Wilayah
Jika file cache wilayah lokal tidak terbaca, `PekanbaruWilayahService` melakukan panggilan HTTP berantai (16 kali request sequential) ke API e-Surat Pekanbaru dengan timeout 2 detik per request. Hal ini memblokir thread PHP hingga puluhan detik pada first load.

---

## 3. Studi Komparasi Mendalam: Mengapa `/form/s/data-warga-pku` Lancar, Sedangkan `/superapp/booking` Macet Total?

Sebuah paradoks teknis yang sangat menarik di SELARAS:
Formulir pada rute `https://surveyor.pekanbaru.go.id/form/s/data-warga-pku` (dibangun dari `FormSeeder.php` dan dijalankan oleh `PageDinamisForm.php`) memiliki puluhan kolom isian kompleks (Pendataan KK repeater bersarang, Informasi Bangunan, PBB, PDAM, dll), **namun berjalan sangat mulus, responsif, dan tidak pernah mengalami freeze ataupun "Not Responding"**.

Sebaliknya, form publik pada `/superapp/booking` yang konsepnya sama-sama menggunakan komponen dinamis justru mengalami kemacetan parah dan crash. Mengapa hal ini bisa terjadi?

Berikut adalah hasil dekonstruksi komparasi teknis antar kedua halaman:

### 3.1. Perbedaan Komponen Select: `<x-custom.forms.select2>` vs `<x-custom.forms.public-select2>`
Perbedaan paling mendasar dan mematikan terletak pada implementasi komponen dropdown:

1. **Pada `/form/s/data-warga-pku` (Admin / Surveyor):**
   * Menggunakan komponen `resources/views/components/custom/forms/select2.blade.php`.
   * Memasang direktif `wire:ignore` langsung pada **elemen pembungkus terluar** (`<div wire:ignore wire:key="...">`).
   * **SAMA SEKALI TIDAK MEMILIKI** Alpine watcher `$watch(() => $wire.get('{{ $model }}'))`.
   * Mekanisme sinkronisasinya bersifat satu arah: saat pengguna memilih opsi pada dropdown jQuery Select2, ia memanggil `$wire.set('{{ $model }}', el.val())`. Tidak ada event balik dari server yang memicu event `change` buatan pada jQuery.
   * Hasil: **Zero Infinite Loop. Respon instan.**

2. **Pada `/superapp/booking` (Publik):**
   * Menggunakan komponen `resources/views/components/custom/forms/public-select2.blade.php`.
   * **TIDAK** memasang `wire:ignore` pada pembungkus terluar (hanya pada inner container).
   * Memasang watcher Alpine aktif:
     ```javascript
     this.$watch(() => $wire.get('{{ $model }}'), (val) => {
         syncValFromLivewire(val); // Didalamnya: el.val(newVal).trigger('change.select2');
     });
     ```
   * Begitu ada data lain di form yang berubah (misal user memilih Siklus L2T2), Livewire mengirimkan snapshot state baru. Seluruh komponen `public-select2` di halaman (10-15 instance) serentak mengeksekusi `$watch`, menembakkan event `change`, yang memicu `el.on('change')`, lalu kembali memanggil `$wire.set()`.
   * Hasil: **Terjadi tabrakan request dan peramban masuk ke dalam loop tak terhingga (Not Responding).**

### 3.2. Pemicu Aksi Visual: `wire:click="$set"` vs Native Form State
1. **Pada `/form/s/data-warga-pku`:**
   * Seluruh seksi dan baris data dikendalikan secara lokal oleh script `dinamis-form-alpine-v2.js` (826 baris arsitektur Alpine mandiri).
   * Membuka/menutup accordion seksi, menambah baris repeater KK, dan memilih radio dilakukan di memori browser dengan `x-data="sectionRow"`. Server Livewire tidak pernah dipanggil untuk hal-hal sepele.
2. **Pada `/superapp/booking`:**
   * Komponen kartu pilihan visual dipasangi direktif `wire:click` server:
     - Kartu Siklus L2T2: `wire:click="$set('formdata.siklus_layanan', ...)"`
     - Tombol Cepat Hari Pembuangan IPAL: `wire:click="$set('formdata.waktu_booking_pembuangan', ...)"`
     - Pilihan Sesi Jam IPAL: `wire:click="$set('formdata.sesi_jam_pembuangan', ...)"`
     - Tombol Tanggal Mulai Layanan: `wire:click="$set('formdata.tanggal_mulai_layanan', ...)"`
   * Akibatnya, setiap klik memicu siklus hidup Livewire server penuh (query database, kalkulasi PHP, kompilasi Blade, pengiriman snapshot JSON besar, dan DOM patching).

### 3.3. Ekosistem Layout: `layouts.base` (67 Baris) vs `layouts.public` (1.240 Baris)
1. **Pada `/form/s/data-warga-pku`:**
   * Menggunakan `layouts.base` yang sangat minimalis (hanya 67 baris).
   * **Zero Lenis Smooth Scroll**.
   * **Zero Swiper JS, Zero DateTimePicker jQuery, Zero Magnific Popup**.
   * Tidak ada skrip pemantau resize keyboard mobile yang agresif.
2. **Pada `/superapp/booking`:**
   * Menggunakan `layouts.public` yang sangat berat (1.240 baris).
   * Menjalankan **Lenis Smooth Scroll** dengan RAF GSAP Ticker yang terus berjalan di setiap frame layar (60-120 FPS).
   * Saat Livewire me-morph 170 KB HTML form booking, ResizeObserver Lenis mendeteksi perubahan ukuran kontainer secara masif dan mencoba menghitung ulang posisi scroll, memicu *layout thrashing*.

### 3.4. Tabrakan Tooltip Lifecycle Hooks & MutationObserver
* Pada `/form/s/data-warga-pku`, inisialisasi tooltip berjalan normal sesuai siklus halaman admin.
* Pada `/superapp/booking`, terdapat penumpukan hook:
  - Di `index.blade.php`: `Livewire.hook('morph.updated', (el, component) => initTooltips());`
  - Di `scripts.blade.php`: `Livewire.hook('morph.updated', () => safeInitTooltips());`
  - Di `scripts.blade.php`: `MutationObserver` pada `document.body` yang memanggil `purgeTooltips()`.
  Ketika Livewire me-morph form publik, ketiga script ini saling bertabrakan: ribuan tooltip dibuat ulang, dihapus, dan di-recalculate gaya CSS-nya secara bersamaan, mengunci thread utama CPU hingga 100%.

### 3.5. Matriks Komparasi 8 Dimensi: Admin (`data-warga-pku`) vs Public (`booking`)

| No | Dimensi Arsitektur | `/form/s/data-warga-pku` (Admin / Surveyor) | `/superapp/booking` (Public Booking) | Status & Dampak di Publik |
| :-: | :--- | :--- | :--- | :--- |
| **1** | **Komponen Select2** | `<x-custom.forms.select2>` dengan `wire:ignore` di root wrapper | `<x-custom.forms.public-select2>` tanpa `wire:ignore` di root | 💥 **Pemicu Utama Infinite Loop** |
| **2** | **Watcher Alpine `$watch`** | **TIDAK ADA** watcher `$wire.get()` | **ADA** watcher `$wire.get()` yang memicu `change.select2` | 💥 **Ping-pong reaktivitas tanpa henti** |
| **3** | **Seleksi Kartu Siklus L2T2** | Tidak ada kartu visual berkoneksi server | Memakai `wire:click="$set('formdata.siklus_layanan', ...)"` | ⏳ **Latensi jaringan 1.5 detik & Freeze** |
| **4** | **Layout Halaman** | `layouts.base` (67 baris, murni fungsional) | `layouts.public` (1.240 baris, sarat animasi & script) | 🐢 **Beban bundle awal sangat berat** |
| **5** | **Smooth Scroll Engine** | Tidak ada Lenis | Lenis + GSAP RAF Ticker aktif terus-menerus | ⚡ **ResizeObserver thrashing saat morph** |
| **6** | **Tooltip Management** | Normal Lifecycle | Hook `morph.updated` ganda + MutationObserver body | 💥 **Memory leak & Reflow storm** |
| **7** | **State Handling Library** | Menggunakan `dinamis-form-alpine-v2.js` | Dicampur manual di dalam Blade monolitik 1.937 baris | 🧩 **Sulit didebug & tidak terisolasi** |
| **8** | **Ukuran Template Blade** | Render dinamis modular terpisah | Monolitik 170 KB (1.937 baris) me-render 4 modal sekaligus | 📦 **Overhead DOM diffing raksasa** |

---

## 4. Arsitektur Solusi Baru: Frontend-First Reactive Architecture

Berdasarkan fakta bahwa `data-warga-pku` dapat berjalan sangat mulus karena mengisolasi DOM dan tidak memiliki loop reaktivitas, maka perombakan pada form publik `/superapp/booking` mengadopsi prinsip **Frontend-First Pure Client Reactive Engine**:

```
[Arsitektur Baru: 100% Client-Side Reactive Form Engine]

  ┌────────────────────────────────────────────────────────────────────────┐
  │                        BROWSER CLIENT-SIDE RAM                         │
  │                                                                        │
  │   Alpine.js Store: 'bookingEngine'                                     │
  │   ├── catalog: preloaded services & sub-services                       │
  │   ├── schemas: preloaded field configurations                          │
  │   ├── formData: { siklus_layanan, alamat_kelurahan, dll }              │
  │   └── rules: client-side conditional evaluator                         │
  └──────┬──────────────────────┬──────────────────────┬───────────────────┘
         │                      │                      │
   Klik Kartu Siklus      Pilih Dropdown         Ketik Input
   (L2T2 1/3/6/12 bln)    (Kelurahan/Kecamatan)  (Nama, NIK, No WA)
         │                      │                      │
         ▼                      ▼                      ▼
  formData.siklus = opt   formData.kel = val    formData.nama = txt
         │                      │                      │
         └──────────────────────┴──────────────────────┘
                                │
                    [Instant 0ms / 60 FPS]
                    Visual Update di Browser
                    (Tanpa Server Roundtrip!)
                                │
                    (Hanya Saat Submit Akhir)
                                ▼
            $wire.submitBooking(JSON.stringify(formData))
```

### Prinsip Utama Perombakan Front-End:
1. **Zero-Roundtrip Input & Selection:** Seluruh interaksi input, select, radio, checkbox, card cycle picker, dan conditional show/hide berjalan secara lokal di memori JavaScript/Alpine tanpa menghubungi server.
2. **Katalog & Skema Preloaded Sekali di Awal:** Livewire hanya bertindak menyediakan data katalog (`services`), skema form (`selectedServiceSchema`), dan master wilayah Pekanbaru dalam bentuk JSON murni pada first-paint.
3. **Penggantian Total jQuery Select2:** Membuang plugin jQuery Select2 dari form booking dan menggantinya dengan **Modern Alpine Custom Select Component** (`<x-booking.custom-select>`) yang ringan (<3KB), zero-dependency, berbasis virtual filter, dan menggunakan native `<select>` di mobile.
4. **Pembersihan Total Memory Leak & Tooltip Hang:** Mematikan pemanggilan brute-force `initTooltips()` pada `morph.updated`, mengisolasi form dari intervensi Lenis scroll (`data-lenis-prevent="true"`), dan memastikan seluruh listener memiliki mekanisme cleanup otomatis.
5. **Dekomposisi Template Modular:** Memecah `index.blade.php` (1.937 baris) menjadi 7 komponen terpisah yang rapi dan terisolasi.

---

## 5. Rincian Kebutuhan Fungsional (Functional Requirements - FR)

### FR-01: Preloading Katalog Layanan & Skema Form ke Alpine.js
* **Deskripsi:** Seluruh data layanan, sub-layanan, tarif Perda 1/2024, dan skema field form di-render satu kali sebagai variabel JavaScript / JSON terstruktur di halaman.
* **Kriteria Penerimaan:**
  1. Variabel Alpine `catalog` dan `schemas` tersedia seketika saat halaman selesai dimuat.
  2. Beralih antar kategori (*Perpipaan* $\leftrightarrow$ *Non-Perpipaan*) dan antar jenis layanan tidak memunculkan skeleton loading atau network spinner.
  3. Perubahan jenis layanan langsung merender kolom form yang relevan dari memori lokal dalam waktu **< 16 ms (1 frame)**.

### FR-02: Zero-Latency Siklus Pengurasan Rutin L2T2 Selector
* **Deskripsi:** Pilihan siklus pengurasan berkala (1 Bulan, 3 Bulan, 6 Bulan, 12 Bulan) pada layanan L2T2 harus merespon klik secara instan tanpa jeda dan tanpa freeze.
* **Kriteria Penerimaan:**
  1. Klik pada kartu siklus langsung mengaktifkan status visual (*active border, badge highlight, check icon*) dalam waktu **0 ms**.
  2. Nilai `formdata.siklus_layanan` langsung terisi di Alpine Store lokal.
  3. **Sama sekali tidak ada HTTP request ke server** saat kartu siklus diklik.
  4. Halaman tidak mengalami stutter atau freeze meskipun pengguna mengklik opsi secara bergantian dengan cepat.

### FR-03: Modern Lightweight Alpine Custom Select (Pengganti jQuery Select2)
* **Deskripsi:** Seluruh elemen `<select>` (termasuk *alamat_kelurahan*, *alamat_kecamatan*, *punya_tangki_septik*, *jenis_bangunan*, *frekuensi_penyedotan*, dll) dialihkan menggunakan komponen custom select murni berbasis Alpine.js.
* **Kriteria Penerimaan:**
  1. **Zero jQuery:** Tidak ada pemanggilan `$(el).select2()`, `setInterval`, maupun library Select2.
  2. **Pencarian Cepat:** Pencarian 83 kelurahan di Pekanbaru merespon ketikan dalam **< 5 ms** tanpa lag.
  3. **Mobile-Native Friendly:** Pada layar smartphone (`<= 768px`), komponen secara cerdas dapat menggunakan UI native picker `<select>` peramban untuk kenyamanan dan performa terbaik, atau dropdown modal sheet yang ramah sentuhan.
  4. **Auto-Fill & Cascade Wilayah Instan:** Pemilihan kelurahan langsung mengisi kecamatan yang bersesuaian secara instan melalui mapping JavaScript lokal tanpa roundtrip backend.

### FR-04: Client-Side Dynamic Conditioning Engine (Aturan Show/Hide Lapangan)
* **Deskripsi:** Kondisi field dinamis yang sebelumnya diperiksa di PHP melalui `shouldDisplayField()` dialihkan ke fungsi evaluator JavaScript di browser.
* **Matriks Aturan Client-Side:**
  | Field Target | Kondisi Muncul (Alpine `x-show`) | Trigger / Pemicu |
  | :--- | :--- | :--- |
  | `foto_tangki_septik` | `isPenyedotanOrPipa && formData.punya_tangki_septik === 'YA'` | Dropdown Kepemilikan Tangki |
  | `jarak_tangki_septik_ke_sumur_bor` | `formData.punya_tangki_septik === 'YA'` | Dropdown Kepemilikan Tangki |
  | `jarak_parkir_truk_ke_tangki_septik` | `formData.punya_tangki_septik === 'YA'` | Dropdown Kepemilikan Tangki |
  | `bukti_dukung_r1` | `selectedSubServiceSlug === 'r1'` | Pilihan Sub-Layanan Sambungan Baru |
  | `status_kepemilikan` | `selectedServiceSlug === 'sambungan-baru'` | Pilihan Layanan Sambungan Baru |
  | `banner_perpipaan_4_kecamatan` | `kategori === 'Perpipaan'` | Tab Kategori Layanan |
  | `notifikasi_luar_cakupan` | `kategori === 'Perpipaan' && !isKecamatanPerpipaan(formData.alamat_kecamatan)` | Dropdown Kecamatan |
  | `warning_ipal_volume` | `isIpalDumping && parseFloat(formData.estimasi_limbah_yang_dibuang) > 4` | Input Estimasi Volume Limbah |

### FR-05: Realtime Calculation & Client-Side Validation
* **Deskripsi:** Validasi form dan perhitungan tarif tambahan (seperti retribusi IPAL kelipatan Rp 50.000 per rit jika > 4 m³, atau mismatch penghuni R2 > 5 jiwa) dikalkulasi secara instan di sisi browser.
* **Kriteria Penerimaan:**
  1. Peringatan tarif IPAL langsung muncul seketika saat angka volume diinput tanpa perlu menekan enter atau blur.
  2. Validasi kolom wajib (*required fields*) divalidasi langsung di browser saat tombol Submit ditekan, dengan efek *smooth scroll* langsung ke field pertama yang bermasalah.

### FR-06: Asynchronous Multi-Upload Berkas dengan Instant Blob Preview
* **Deskripsi:** Pengunggahan foto KTP, foto armada, foto lokasi, atau berkas pendukung langsung menampilkan preview gambar instan di browser menggunakan `URL.createObjectURL(file)` sebelum berkas selesai diunggah ke server.
* **Kriteria Penerimaan:**
  1. Pengguna memilih foto $\rightarrow$ thumbnail preview langsung tampil dalam **< 50 ms**.
  2. Terdapat indikator progress upload visual per berkas.
  3. Pengguna dapat menghapus antrean foto sebelum dikirim tanpa perlu me-reload form.

### FR-07: Single-Shot Submission Payload
* **Deskripsi:** Seluruh isi form dikumpulkan dalam satu objek JavaScript utuh dan dikirimkan ke server Livewire hanya saat tombol konfirmasi ditekan.
* **Kriteria Penerimaan:**
  1. Pemanggilan method backend: `$wire.submitBooking(JSON.stringify(this.formData))`.
  2. Menampilkan modal konfirmasi preview pengajuan secara instan (membaca data dari memori Alpine).
  3. Setelah validasi backend sukses, modal sukses tiket booking langsung terbuka.

---

## 6. Spesifikasi Desain Komponen Baru (Technical Component Design)

Untuk merombak mekanisme monolitik lama, form dipecah menjadi 7 komponen modern:

```
resources/views/
├── livewire/public/booking/
│   └── index.blade.php                     <-- Wrapper Utama & Provider State (Kecil & Rapi)
└── components/booking/
    ├── stepper.blade.php                   <-- Komponen Indikator Langkah 1-2-3
    ├── service-catalog.blade.php           <-- Komponen Grid Pemilihan Kategori & Layanan
    ├── cycle-selector.blade.php            <-- Komponen Kartu Pilihan Siklus Rutin L2T2 (0ms)
    ├── custom-select.blade.php             <-- Komponen Dropdown Alpine Murni (Gantikan Select2)
    ├── form-engine.blade.php               <-- Komponen Render Kolom Dinamis Berbasis JSON
    ├── upload-zone.blade.php               <-- Komponen Multi-Upload dengan Blob Preview
    └── confirmation-modal.blade.php        <-- Komponen Modal Rincian & Konfirmasi
```

---

### 6.1. Komponen Baru 1: `<x-booking.cycle-selector>` (Pilihan Siklus L2T2 Bebas Freeze)

Komponen ini menggantikan baris 1414-1520 `index.blade.php`. Menggunakan Alpine.js murni tanpa atribut `wire:click`.

#### Spesifikasi Blade/Alpine (`resources/views/components/booking/cycle-selector.blade.php`):
```blade
@props(['model' => 'formData.siklus_layanan'])

<div class="col-12 mb-3" x-data="{
    options: [
        {
            value: 'Setiap 1 Bulan (Rutin Bulanan)',
            title: 'Setiap 1 Bulan',
            subtitle: 'Rutin Bulanan',
            desc: 'Untuk fasilitas umum, restoran, atau hunian berkapasitas tinggi.',
            badge: 'Intensif',
            badgeBg: '#fef3c7',
            badgeColor: '#b45309'
        },
        {
            value: 'Setiap 3 Bulan (Triwulan)',
            title: 'Setiap 3 Bulan',
            subtitle: 'Triwulan',
            desc: 'Cocok untuk ruko, kantor usaha, dan indekos/kontrakan.',
            badge: 'Komersial',
            badgeBg: '#e0e7ff',
            badgeColor: '#4338ca'
        },
        {
            value: 'Setiap 6 Bulan (Semester — Rekomendasi)',
            title: 'Setiap 6 Bulan',
            subtitle: 'Semester (Rekomendasi)',
            desc: 'Siklus ideal standar sanitasi untuk rumah tinggal keluarga.',
            badge: 'Populer',
            badgeBg: '#dcfce7',
            badgeColor: '#15803d'
        },
        {
            value: 'Setiap 12 Bulan (1 Tahun Sekali)',
            title: 'Setiap 12 Bulan',
            subtitle: '1 Tahun Sekali',
            desc: 'Pembersihan tahunan untuk rumah tinggal sederhana / penghuni sedikit.',
            badge: 'Tahunan',
            badgeBg: '#f1f5f9',
            badgeColor: '#475569'
        }
    ]
}">
    <div class="p-3.5 p-md-4 rounded-4 border shadow-2xs"
         style="background: linear-gradient(145deg, #eff6ff 0%, #ffffff 100%); border-color: #93c5fd !important;">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                     style="width: 38px; height: 38px; background: #dbeafe; color: #1d4ed8;">
                    <i class="fas fa-calendar-alt fs-6"></i>
                </div>
                <div>
                    <h6 class="mb-0 fw-bold text-dark" style="font-size: 14.5px;">
                        Pilihan Siklus Pengurasan Rutin (L2T2) <span class="text-danger">*</span>
                    </h6>
                    <small class="text-muted d-block" style="font-size: 11.5px;">
                        Pilih periode frekuensi penyedotan berkala yang sesuai kebutuhan bangunan Anda
                    </small>
                </div>
            </div>
            <span class="badge rounded-pill px-3 py-1.5"
                  style="background: #dbeafe; color: #1e40af; border: 1px solid #93c5fd; font-size: 11px; font-weight: 700;">
                <i class="fas fa-sync-alt me-1"></i> Rutin Berkala
            </span>
        </div>

        <div class="row g-2 g-md-3">
            <template x-for="opt in options" :key="opt.value">
                <div class="col-12 col-md-6">
                    <div @click="{{ $model }} = opt.value"
                         class="p-3 rounded-3 border position-relative text-start cursor-pointer transition-all h-100 d-flex flex-column justify-content-between"
                         :style="{{ $model }} === opt.value
                            ? 'background: #eff6ff; border-color: #3b82f6 !important; box-shadow: 0 2px 8px rgba(59, 130, 246, 0.2); cursor: pointer;'
                            : 'background: #ffffff; border-color: #e2e8f0; cursor: pointer;'">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-1.5">
                                <span class="badge rounded-pill px-3 py-0.5"
                                      :style="{{ $model }} === opt.value 
                                        ? 'background: #2563eb; color: #ffffff;' 
                                        : 'background: ' + opt.badgeBg + '; color: ' + opt.badgeColor + ';'"
                                      style="font-size: 10.5px; font-weight: 700;"
                                      x-text="opt.badge">
                                </span>
                                <template x-if="{{ $model }} === opt.value">
                                    <i class="fas fa-check-circle text-primary fs-5"></i>
                                </template>
                                <template x-if="{{ $model }} !== opt.value">
                                    <i class="far fa-circle text-muted fs-5 opacity-40"></i>
                                </template>
                            </div>
                            <h6 class="fw-bold mb-0"
                                :class="{{ $model }} === opt.value ? 'text-primary' : 'text-dark'"
                                style="font-size: 13.5px;">
                                <span x-text="opt.title"></span>
                                <small class="fw-normal text-muted" x-text="'(' + opt.subtitle + ')'"></small>
                            </h6>
                            <p class="text-muted mb-0 mt-1" style="font-size: 11.5px; line-height: 1.35;"
                               x-text="opt.desc">
                            </p>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        <template x-if="errors['siklus_layanan']">
            <div class="text-danger mt-2 d-flex align-items-center gap-1" style="font-size: 11.5px; font-weight: 600;">
                <i class="fas fa-exclamation-circle"></i>
                <span x-text="errors['siklus_layanan']"></span>
            </div>
        </template>
    </div>
</div>
```
* **Keunggulan:** Klik pada siklus berjalan **100% di memori browser (0ms latency)**, tidak ada pengiriman AJAX, tidak ada morphdom, dan kartu berpindah status seketika dengan 60 FPS visual feedback.

---

### 6.2. Komponen Baru 2: `<x-booking.custom-select>` (Pengganti Total `public-select2`)

Komponen ini membuang seluruh ketergantungan jQuery Select2, tidak ada polling `setInterval`, tidak ada leaking window listener, dan sangat cepat bahkan dengan ratusan data.

#### Spesifikasi Blade/Alpine (`resources/views/components/booking/custom-select.blade.php`):
```blade
@props([
    'name',
    'label' => '',
    'options' => [],
    'placeholder' => 'Pilih opsi...',
    'disabled' => false,
    'required' => false,
    'model' => null
])

<div class="custom-select-container position-relative"
     x-data="{
         open: false,
         search: '',
         selected: @js($model ? null : ''),
         options: @js($options),
         get filteredOptions() {
             if (!this.search) return this.options;
             return this.options.filter(item => {
                 let label = (item.label || item.name || item.value || item).toString().toLowerCase();
                 return label.includes(this.search.toLowerCase());
             });
         },
         get selectedLabel() {
             let curVal = {{ $model ?? 'selected' }};
             if (!curVal) return '{{ $placeholder }}';
             let found = this.options.find(item => (item.value || item.id || item) == curVal);
             return found ? (found.label || found.name || found.value || found) : curVal;
         },
         selectOption(item) {
             let val = item.value !== undefined ? item.value : (item.id !== undefined ? item.id : item);
             {{ $model ? $model . ' = val;' : 'this.selected = val;' }}
             this.open = false;
             this.search = '';
             $dispatch('select-changed', { name: '{{ $name }}', value: val });
         }
     }"
     @click.outside="open = false"
     @keydown.escape.window="open = false">

    {{-- Trigger Button --}}
    <div class="form-control d-flex align-items-center justify-content-between cursor-pointer"
         :class="{ 'border-primary shadow-xs': open, 'bg-light text-muted': {{ $disabled ? 'true' : 'false' }} }"
         @click="if (!{{ $disabled ? 'true' : 'false' }}) open = !open"
         style="min-height: 44px; border-radius: 8px; user-select: none;">
        <span class="text-truncate"
              :class="{ 'text-muted': !{{ $model ?? 'selected' }}, 'fw-semibold text-dark': {{ $model ?? 'selected' }} }"
              x-text="selectedLabel"></span>
        <i class="fas fa-chevron-down text-muted transition-transform"
           :class="{ 'rotate-180': open }"
           style="font-size: 12px; transition: transform 0.2s ease;"></i>
    </div>

    {{-- Dropdown Menu (Teleport/Absolute) --}}
    <div x-show="open"
         x-transition:enter="transition ease-out duration-100"
         x-transition:enter-start="opacity-0 transform scale-95"
         x-transition:enter-end="opacity-100 transform scale-100"
         x-transition:leave="transition ease-in duration-75"
         x-transition:leave-start="opacity-100 transform scale-100"
         x-transition:leave-end="opacity-0 transform scale-95"
         class="position-absolute start-0 end-0 mt-1 bg-white border rounded-3 shadow-lg p-2"
         style="z-index: 1050; max-height: 280px; display: none;">

        {{-- Search Input (Hanya jika opsi > 5) --}}
        <template x-if="options.length > 5">
            <div class="p-1 mb-2">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light border-end-0">
                        <i class="fas fa-search text-muted" style="font-size: 11px;"></i>
                    </span>
                    <input type="text"
                           x-model="search"
                           x-ref="searchInput"
                           class="form-control border-start-0"
                           placeholder="Cari {{ $label }}..."
                           @click.stop
                           style="border-radius: 0 6px 6px 0; font-size: 12.5px;">
                </div>
            </div>
        </template>

        {{-- Option List --}}
        <div class="overflow-y-auto" style="max-height: 200px;" data-lenis-prevent="true">
            <template x-for="(item, idx) in filteredOptions" :key="idx">
                <div class="px-2.5 py-2 rounded-2 cursor-pointer d-flex align-items-center justify-content-between mb-0.5 transition-colors"
                     :class="(item.value || item.id || item) == {{ $model ?? 'selected' }} ? 'bg-primary-subtle text-primary fw-bold' : 'text-dark hover-bg-light'"
                     @click="selectOption(item)"
                     style="font-size: 13px; cursor: pointer;">
                    <span x-text="item.label || item.name || item.value || item"></span>
                    <template x-if="(item.value || item.id || item) == {{ $model ?? 'selected' }}">
                        <i class="fas fa-check text-primary" style="font-size: 11px;"></i>
                    </template>
                </div>
            </template>
            <template x-if="filteredOptions.length === 0">
                <div class="p-3 text-center text-muted small">
                    <i class="fas fa-search me-1"></i> Tidak ditemukan hasil yang cocok.
                </div>
            </template>
        </div>
    </div>
</div>
```
* **Keunggulan:**
  1. Sangat ringan (~2 KB), tanpa dependensi jQuery.
  2. Bekerja mulus dengan reactivity Alpine `x-model`.
  3. Memiliki atribut `data-lenis-prevent="true"` sehingga scroll di dalam daftar dropdown tidak bentrok dengan Lenis.
  4. Otomatis menutup saat klik di luar area (`@click.outside`).

---

### 6.3. Struktur Alpine.js Booking Engine Central (`bookingEngine`)

Seluruh state form dikelola di root container menggunakan `Alpine.data('bookingEngine', ...)`:

```javascript
document.addEventListener('alpine:init', () => {
    Alpine.data('bookingEngine', () => ({
        // 1. Preloaded Catalogs & Schemas (Dari PHP Server Render)
        categories: @json($kategoriCards),
        services: @json($services),
        schemas: @json($allServiceSchemas),
        wilayahMapping: @json($wilayahMapping), // Mapping Kelurahan -> Kecamatan Pekanbaru

        // 2. State Pilihan Layanan
        activeKategori: @js($kategori_layanan ?? 'Non Perpipaan'),
        activeServiceId: @js($jenis_layanan ?? ''),
        activeSubServiceId: @js($sub_jenis_layanan ?? ''),
        currentStep: 1,

        // 3. Form Data State (Single Source of Truth)
        formData: @json($initialFormData ?? []),
        uploadedFiles: {},
        errors: {},
        isSubmitting: false,

        // 4. Computed Getters
        get activeService() {
            return this.services.find(s => s.id == this.activeServiceId) || null;
        },
        get currentFields() {
            if (!this.activeServiceId) return [];
            return this.schemas[this.activeServiceId] || [];
        },
        get isL2t2() {
            return this.activeService && (this.activeService.name.toLowerCase().includes('l2t2') || this.activeService.name.toLowerCase().includes('terjadwal'));
        },
        get isPerpipaan() {
            return this.activeKategori.toLowerCase().includes('perpipaan') && !this.activeKategori.toLowerCase().includes('non');
        },

        // 5. Action Methods (0ms Client-Side Switching)
        selectKategori(catName) {
            this.activeKategori = catName;
            this.activeServiceId = '';
            this.activeSubServiceId = '';
            this.errors = {};
        },
        selectService(serviceId) {
            this.activeServiceId = serviceId;
            this.activeSubServiceId = '';
            this.errors = {};
            this.initFormForService(serviceId);
            this.currentStep = 2;
        },
        initFormForService(serviceId) {
            let fields = this.schemas[serviceId] || [];
            fields.forEach(f => {
                if (this.formData[f.name] === undefined) {
                    this.formData[f.name] = (f.type === 'checkbox' || f.type === 'select2_multiple') ? [] : '';
                }
            });
        },

        // 6. Dynamic Wilayah Auto-Cascade (Instan tanpa AJAX)
        onKelurahanChanged(kelName) {
            let kelNormalized = (kelName || '').trim().toLowerCase();
            let matchedKec = this.wilayahMapping[kelNormalized] || '';
            if (matchedKec) {
                this.formData.alamat_kecamatan = matchedKec;
            }
        },

        // 7. Client-Side Conditional Field Evaluator
        isFieldVisible(field) {
            let name = field.name;
            if (name === 'bukti_dukung_r1') {
                return (this.formData.sub_jenis_layanan || '').toUpperCase().includes('R1');
            }
            if (name === 'foto_tangki_septik' || name === 'jarak_tangki_septik_ke_sumur_bor' || name === 'jarak_parkir_truk_ke_tangki_septik') {
                return (this.formData.punya_tangki_septik || '').toUpperCase() === 'YA';
            }
            if (name === 'status_kepemilikan') {
                return this.activeService && this.activeService.name.toLowerCase().includes('sambungan baru');
            }
            return true;
        },

        // 8. Submit Final (Hanya satu request ke Livewire)
        async submitFinalBooking() {
            if (!this.validateClientSide()) {
                return;
            }
            this.isSubmitting = true;
            try {
                await $wire.submitBookingFromClient(JSON.stringify(this.formData));
            } catch (err) {
                console.error('Booking submission error:', err);
            } finally {
                this.isSubmitting = false;
            }
        }
    }));
});
```

---

### 6.4. Standarisasi Reaktivitas Dinamis Form & Eliminasi Anti-Pattern Hardcoding pada Komponen UI (`public-select2`)

#### 1. Masalah Desain Sebelumnya (The Anti-Pattern):
Sebelum perbaikan ini, komponen `resources/views/components/custom/forms/public-select2.blade.php` memuat array hardcoded berisi 15 nama field domain spesifik:
```javascript
let isReactive = [
    'alamat_kelurahan', 'alamat_kecamatan', 'punya_tangki_septik',
    'tahu_lokasi_tangki_septik', 'lubang_penyedotan_tersedia', 'sumber_limbah',
    'jenis_bangunan', 'status_kepemilikan', 'persetujuan_pemilik_rumah',
    'sumber_air', 'status_layanan_pdam', 'status_penyedotan_terakhir',
    'status_kesediaan_layanan', 'frekuensi_penyedotan', 'siklus_layanan'
].some(field => '{{ $model }}'.includes(field));
$wire.set('{{ $model }}', currentVal, isReactive ? true : false);
```
**Mengapa ini adalah anti-pattern yang berbahaya?**
1. **Pelanggaran Separation of Concerns (SoC) & DRY:** Komponen UI generik seperti `public-select2` seharusnya murni mengelola tampilan dan input interaktif. Memasukkan nama kolom database/bisnis ke dalam komponen UI menyebabkan kebocoran domain logic (*domain logic leakage*).
2. **Kerapuhan Arsitektur (Fragile Architecture):** Setiap kali ada field dinamis baru yang membutuhkan reaktivitas (misalnya field izin pemilik rumah `persetujuan_pemilik_rumah`), pengembang terpaksa harus mengedit komponen UI `public-select2`. Jika lupa, field baru tersebut tidak akan memicu re-render kondisional di Livewire.
3. **Ketidaksesuaian dengan Standar `dinamis-form` (`FormSeeder.php`):** Pada sistem `dinamis-form` utama (seperti `FormSeeder.php` dan `WithFormDinamis.php`), seluruh aturan ketergantungan dan reaktivitas diatur secara deklaratif melalui basis data (kolom `is_reactive`, `custom_conditions`, dan `depends_on`).

---

#### 2. Arsitektur Reaktivitas Berjenjang 4-Tier (Pure Component & Schema-Driven)

Sebagai gantinya, SELARAS menerapkan arsitektur reaktivitas terisolasi yang decoupled dan deklaratif:

```
┌────────────────────────────────────────────────────────────────────────┐
│ Tier 1: DATABASE / SEEDER LAYER (FormSeeder & LlttFormSeeder)          │
│ • Menetapkan `'is_reactive' => true` pada field yang mempengaruhi UI   │
│ • Menyimpan aturan ketergantungan pada `custom_conditions`             │
│   (Contoh: `persetujuan_pemilik_rumah` target_field: status_kepemilikan)│
│ • Menyimpan cascading pada `depends_on` (Kecamatan depend on Kelurahan) │
└───────────────────────────────────┬────────────────────────────────────┘
                                    │ Schema Hydration & Cache
                                    ▼
┌────────────────────────────────────────────────────────────────────────┐
│ Tier 2: BACKEND & LIVEWIRE LAYER (LlttService & Index.php)             │
│ • `LlttService::getEffectiveFormSchemaAttribute`: memetakan properti   │
│   `is_reactive` dan `depends_on` ke skema runtime                      │
│ • `Index::isReactiveField($fieldName)`: evaluator dinamis otomatis     │
│   1. Cek properti `is_reactive` pada skema                             │
│   2. Cek lifecycle hook `updatedFormdata[Field]`                       │
│   3. Cek dependensi relasional: apakah field ini menjadi target        │
│      kondisional field lain (`custom_conditions.target_field`)         │
└───────────────────────────────────┬────────────────────────────────────┘
                                    │ Passing Props
                                    ▼
┌────────────────────────────────────────────────────────────────────────┐
│ Tier 3: COMPONENT ORCHESTRATION LAYER (dinamis-field.blade.php)        │
│ • Mengevaluasi `$isFieldReactive` secara dinamis                       │
│ • Meneruskan prop `:isLive="$isFieldReactive"` dan                    │
│   `:isReactive="$isFieldReactive"` ke komponen UI anak                 │
│ • Mengaktifkan `wire:model.live` secara cerdas untuk radio / checkbox  │
└───────────────────────────────────┬────────────────────────────────────┘
                                    │ Pure UI Binding
                                    ▼
┌────────────────────────────────────────────────────────────────────────┐
│ Tier 4: PURE UI COMPONENT (public-select2.blade.php)                   │
│ • @props(['isLive' => false, 'isReactive' => false])                   │
│ • ZERO HARDCODED KEYS! Bebas dari nama field bisnis apapun             │
│ • `$wire.set('{{ $model }}', val, isReactive ? true : false);`         │
└────────────────────────────────────────────────────────────────────────┘
```

---

#### 3. Matriks 15 Field Dinamis dan Deklarasi Reaktivitasnya:

| No | Field Key | Alasan Reaktivitas | Sumber Deklarasi Dinamis |
| :-: | :--- | :--- | :--- |
| 1 | `alamat_kelurahan` | Sinkronisasi instan Kecamatan & Cek Cakupan Layanan | Seeder `'is_reactive' => true` + Hook `updatedFormdataAlamatKelurahan()` |
| 2 | `alamat_kecamatan` | Validasi zona coverage SPALDT / IPAL | Seeder `'is_reactive' => true` + Hook `updatedFormdataAlamatKecamatan()` |
| 3 | `status_kepemilikan` | Memunculkan kolom izin `persetujuan_pemilik_rumah` (Kontrak/Sewa) atau keterangan lainnya | Seeder `'is_reactive' => true` + Ditargetkan oleh `custom_conditions` `persetujuan_pemilik_rumah` |
| 4 | `persetujuan_pemilik_rumah` | Validasi kelayakan pendaftaran sambungan pipa | Seeder `'is_reactive' => true` |
| 5 | `punya_tangki_septik` | Memunculkan foto tangki, jarak sumur bor, jarak parkir truk | Seeder `'is_reactive' => true` + Ditargetkan oleh `custom_conditions` `foto_tangki_septik` |
| 6 | `tahu_lokasi_tangki_septik` | Memunculkan jarak ke sumur bor | Seeder `'is_reactive' => true` + Ditargetkan oleh `custom_conditions` `jarak_tangki_septik_ke_sumur_bor` |
| 7 | `lubang_penyedotan_tersedia` | Memvalidasi kesiapan armada & instruksi teknis | Seeder `'is_reactive' => true` |
| 8 | `sumber_limbah` | Memunculkan isian `sumber_limbah_lainnya` pada pembuangan IPAL | Seeder `'is_reactive' => true` + Ditargetkan oleh `custom_conditions` |
| 9 | `jenis_bangunan` | Menghitung simulasi retribusi dan sub-kategori bangunan | Seeder `'is_reactive' => true` |
| 10 | `sumber_air` | Menentukan kemunculan data sambungan PDAM vs Non-PDAM | Seeder `'is_reactive' => true` |
| 11 | `status_layanan_pdam` | Menentukan kolom validasi nomor meter air | Seeder `'is_reactive' => true` |
| 12 | `status_penyedotan_terakhir` | Memvalidasi riwayat sedot tinja untuk rekam medis sanitasi | Seeder `'is_reactive' => true` |
| 13 | `status_kesediaan_layanan` | Memvalidasi persetujuan SOP L2T2 | Seeder `'is_reactive' => true` |
| 14 | `frekuensi_penyedotan` | Rekam pola pengurasan tangki septik | Seeder `'is_reactive' => true` |
| 15 | `siklus_layanan` | Menghitung jadwal siklus periodik dan tagihan retribusi | Seeder `'is_reactive' => true` |

---

## 7. Pembersihan Main-Thread Blockers (Tooltips, Observers & Lenis)

Untuk menjamin thread peramban bebas dari freeze 100%:

### 7.1. Eliminasi Brute-Force Tooltip Re-init
* Menghapus baris berikut pada `index.blade.php`:
  ```javascript
  // SEBELUMNYA (MEMICU FREEZE):
  Livewire.hook('morph.updated', (el, component) => {
      initTooltips();
  });
  ```
* **Sebagai gantinya:** Menggunakan **Pure CSS Tooltip** atau insialisasi on-demand hanya saat kursor mengarah ke elemen bantuan (`mouseenter` via lightweight directive). Tidak ada query selector global ke seluruh DOM body.

### 7.2. Isolasi Lenis Smooth Scroll
* Pada pembungkus form booking (`<div class="bk-booking-container">`), tambahkan atribut pencegah Lenis:
  `data-lenis-prevent="true" data-lenis-prevent-wheel="true" data-lenis-prevent-touch="true"`
* Hal ini mencegah ResizeObserver Lenis memantau dan menginterupsi manipulasi DOM form.

### 7.3. Perbaikan Fallback Cache Wilayah Pekanbaru di Backend
* Pastikan `PekanbaruWilayahService.php` selalu memprioritaskan pembacaan `resource_path('data/pekanbaru_wilayah.json')`.
* Jika fallback network e-Surat gagal dalam 500ms, langsung alihkan ke data statis tanpa melakukan 16 panggilan HTTP sequential.

---

## 8. Matriks Perbandingan Kinerja: Before vs After

| Metrik Kinerja | Kondisi Eksisting (Saat Ini) | Target Arsitektur Baru (Modul 35) | Peningkatan |
| :--- | :--- | :--- | :--- |
| **Waktu Pemuatan Awal (FCP / LCP)** | 4.8 detik – 6.5 detik | **< 1.2 detik** | 🚀 **~75% Lebih Cepat** |
| **Latency Klik Kartu Siklus L2T2** | 800ms – 2.500ms (Sering Freeze) | **0 ms (Instan di RAM Browser)** | ⚡ **Nol Latensi (Realtime)** |
| **Respon Dropdown Select (Kelurahan)** | 1.200ms (Stuck / Lagging) | **< 10 ms (Pencarian Instan)** | 🚀 **120x Lebih Cepat** |
| **CPU Main Thread Usage saat Memilih** | 100% Hang (Not Responding) | **< 5% CPU Usage** | 🛡️ **Zero Crash / No Freeze** |
| **Jumlah HTTP Request saat Isi Form** | 25 – 45 Request (Server Poll) | **1 Request (Hanya saat Submit)** | 📉 **Pengurangan 98% Traffic** |
| **Ketergantungan Eksternal Form** | jQuery + Select2 + Livewire Morph | **Pure Alpine.js + Vanilla JS** | 📦 **Modern & Ringan** |
| **Kompatibilitas Mobile Browser** | Lambat, Dropdown Sering Macet | **Native-Friendly, Smooth Touch** | 📱 **100% Mobile Ready** |

---

## 9. Rencana Implementasi & Roadmap Tahapan (Phasing Plan)

Implementasi dilaksanakan secara bertahap tanpa downtime dan tanpa mengubah backend schema:

```mermaid
gantt
    title Roadmap Overhaul Form Booking Frontend (Sprint 9.3)
    dateFormat  YYYY-MM-DD
    section Fase 1: Komponen Dasar
    Pembuatan Komponen Cycle Selector & Custom Select :2026-10-12, 2d
    section Fase 2: State Engine
    Implementasi Alpine bookingEngine Store & Preload Data :2026-10-14, 2d
    Dekomposisi Template index.blade.php ke 7 Modul :2026-10-16, 2d
    section Fase 3: Pembersihan Memory
    Pembersihan Tooltip Hooks, MutationObserver & Lenis :2026-10-18, 1d
    Integrasi Single-Shot Submit ke Livewire :2026-10-19, 1d
    section Fase 4: QA & Testing
    Uji Performa di Mobile (Chrome/Safari) & Desktop :2026-10-20, 2d
    Deploy ke Server Produksi :2026-10-22, 1d
```

### Rincian Pekerjaan Tiap Fase:
* **Fase 1 (Komponen UI Mandiri):**
  - Membuat `components/booking/cycle-selector.blade.php` (Card siklus 1, 3, 6, 12 bulan).
  - Membuat `components/booking/custom-select.blade.php` (Dropdown Alpine dengan live search).
* **Fase 2 (Alpine State Store & Modularisasi):**
  - Menyiapkan variabel JSON catalog & schema pada `Index.php` controller.
  - Membangun Alpine store `bookingEngine`.
  - Memecah `index.blade.php` menjadi komponen modular.
* **Fase 3 (Pembersihan Thread & Konektor Backend):**
  - Mencabut `Livewire.hook('morph.updated')` tooltip cascades.
  - Menambahkan method `$wire.submitBookingFromClient(jsonPayload)` pada `Index.php`.
* **Fase 4 (Benchmark & Verifikasi):**
  - Pengujian Lighthouse Score (Target: Performance > 90).
  - Uji stres klik siklus berkali-kali pada perangkat low-end Android.

---

## 10. Kriteria Keberhasilan (Acceptance Criteria & Definition of Done)

Proyek overhaul form ini dinyatakan selesai dan berhasil apabila memenuhi seluruh kriteria berikut:
1. ✅ **Zero Freezing pada Kartu Siklus:** Memilih opsi siklus pengurasan rutin (1, 3, 6, 12 bulan) berubah warna dan status seketika (0ms) tanpa ada jeda atau not responding.
2. ✅ **Zero jQuery Select2:** Seluruh dropdown di form booking menggunakan komponen Alpine native yang responsif dan dapat dicari secara instan.
3. ✅ **Zero HTTP Request Selama Pengisian:** Tidak ada request `/livewire/update` yang dikirim saat pengguna memilih opsi, mengetik teks, atau berpindah antar tahapan.
4. ✅ **Validasi & Kondisional Instan:** Field kondisional (seperti foto tangki septik saat memilih "YA") muncul dalam waktu < 16ms tanpa loading spinner.
5. ✅ **Kompabilitas Backend Utuh:** Pengajuan booking tetap tersimpan dengan format data yang identik pada tabel `lltt_submissions`, `lltt_subscriptions`, dan `form_answers`.
6. ✅ **Bebas Crash di Mobile:** Tidak ada dialog "Page Unresponsive" saat form diakses melalui Google Chrome mobile di perangkat Android maupun Safari di iOS.

---

**Disiapkan Oleh:** Tim Engineering Core SELARAS Pekanbaru  
**Disetujui Oleh:** Kepala UPT PAL Dinas PUPR Kota Pekanbaru  
**Tanggal Efektif:** 10 Oktober 2026
