---
name: mobile-first-matrix
description: "Universal mobile-first responsive architecture, breakpoint matrix, safe area insets, and iOS anti auto-zoom standards for SELARAS."
---

# Mobile-First Responsive Architecture & Viewport Standards Rule

Dokumen ini merupakan **STANDAR BAKU MUTLAK** arsitektur antarmuka responsif mobile-first untuk seluruh modul aplikasi **SELARAS Pekanbaru (Sistem Elektronik Layanan Air Limbah Dan Sanitasi Berkelanjutan Kota Pekanbaru / LLTT UPT PAL)**.

Seluruh AI Agent, Solution Architect, Frontend Engineer, dan Fullstack Developer WAJIB mematuhi aturan baku berikut dalam setiap perancangan, refactor, dan penambahan tampilan antarmuka.

---

## 1. Breakpoint & Device Matrix Standard

Aplikasi SELARAS Pekanbaru mendukung ekosistem perangkat heterogen (smartphone lapangan operator, tablet admin UPT, laptop operasional, hingga monitor workstation pimpinan).

Sistem menggunakan acuan breakpoint Tailwind CSS & Bootstrap 5 terintegrasi:

| Tier | Breakpoint Width | Representasi Perangkat Riil | Perilaku Layout Standar |
| :--- | :--- | :--- | :--- |
| **Micro** | `320px` - `359px` | iPhone SE Gen 1, Galaxy Fold Cover Screen | Single-column murni, icon-only header tools, zero-padding outer container |
| **Compact** | `360px` - `389px` | Galaxy A-series, Redmi standard, Vivo entry | Single-column, 1-2 stat card grid, compact action button |
| **Standard Mobile** | `390px` - `411px` | iPhone 12/13/14/15, Pixel 7, Galaxy S23 | Standard mobile layout, 2-column stat cards, bottom action sheet |
| **Large Mobile** | `412px` - `429px` | Galaxy S24 Ultra, Pixel Pro, POCO | Large mobile layout, enhanced micro-tiles |
| **Max Mobile** | `430px` - `639px` | iPhone Plus / Pro Max | Phablet layout, expanded toolbar |
| **Small Tablet (sm)** | `640px` - `767px` | iPad Mini portrait, foldable unfolded | 2-column form grid, expanded card list |
| **Tablet Portrait (md)**| `768px` - `1023px` | iPad 10th gen, Galaxy Tab portrait | Dual-view switch visible, compact sidebar drawer |
| **Tablet Landscape / Laptop (lg)** | `1024px` - `1279px`| iPad Pro landscape, MacBook Air 13" | Full desktop layout, persistent sidebar, full table mode default |
| **Desktop High-Res (xl)** | `1280px` - `1535px`| Desktop monitor 1080p, MacBook Pro 16" | Standard enterprise view, full toolbar expanded |
| **Ultra-Wide (2xl)** | `≥ 1536px` | 2K / 4K Monitor, Executive Dashboard | 4-column layout, full stat cards deck, extended telemetry |

---

## 2. Penghapusan Script Viewport Hack & Konfigurasi Viewport Baku

### ❌ DILARANG KERAS (Anti-Pattern Viewport Scaling):
Dilarang menyisipkan JavaScript yang memanipulasi `initial-scale` ke nilai di bawah `1.0` seperti:
```javascript
// DILARANG KERAS! Menyebabkan blur pada Retina display, bug koordinat Leaflet, dan auto-zoom glitch
if (window.screen.width <= 767 || window.innerWidth <= 767) {
    document.getElementById("viewport-meta").setAttribute("content", "width=device-width, initial-scale=0.7, maximum-scale=3.0, user-scalable=yes");
}
```

### ✅ WAJIB DIGUNAKAN (Universal Responsive Meta Tag):
Pada seluruh layout (`layouts/base.blade.php`, `layouts/base-user.blade.php`, `layouts/app.blade.php`, `layouts/public.blade.php`), gunakan deklarasi viewport standar modern berikut:
```html
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, viewport-fit=cover, interactive-widget=overlays-content">
```
* **`viewport-fit=cover`**: Memastikan tampilan mengisi safe-area layar berponi (iPhone notch / Dynamic Island) dan rounded corners.
* **`interactive-widget=overlays-content`**: Mencegah virtual keyboard Android/iOS merusak layout dan tinggi viewport (`dvh`).

---

## 3. Layout Behaviour & Grid Collapse Rules

1. **Mobile-First Container Padding**:
   - Container utama pada mobile (`< 768px`) WAJIB memiliki padding samping yang ramping: `px-2 px-sm-3` (8px hingga 12px).
   - Dilarang memberi padding horizontal besar (`px-4`, `p-5`) pada container utama mobile karena akan menyisakan ruang konten yang terlalu sempit.
2. **Semua Grid Wajib Collapse pada Mobile**:
   - Seluruh grid multi-kolom (`.row`, `.grid-cols-*`) WAJIB runtuh menjadi `col-12` atau `grid-cols-1` pada breakpoint `< 640px`.
   - Stat card cards deck pada mobile maksimal menampilkan 2 kolom (`col-6 col-md-3`), tidak boleh 4 kolom sejajar.
3. **Semua Flexbox Wajib Memiliki Wrap Policy**:
   - Toolbar dan container grup tombol dilarang menggunakan `flex-nowrap` tanpa penanganan scroll horizontal (`overflow-x-auto`) atau collapse (`flex-wrap`).
   - Pada layar `< 576px`, grup tombol aksi vertikal disarankan menggunakan `d-flex flex-column gap-2` atau bottom action bar.

---

## 4. Zero Horizontal Scroll Rule (Anti-Overflow)

> [!CAUTION]
> Tidak boleh ada satupun halaman di admin panel yang menyebabkan horizontal scrollbar pada elemen `body` atau `html` di semua ukuran layar (320px - 1536px).

1. **Global CSS Enforcement**:
   ```css
   html, body {
       max-width: 100vw;
       overflow-x: hidden;
       position: relative;
   }
   ```
2. **Text & Token Break Policy**:
   - Seluruh teks dinamis (Nomor Tiket, Nomor SPK, UUID, Alamat Pemohon, URL, Nama Dokumen) WAJIB dilengkapi class utility:
     - `text-break` (Bootstrap 5) atau `break-words break-all` (Tailwind).
     - Dilarang membiarkan string kode panjang tanpa pembungkus wrap.
3. **Tabel & Konten Lebar**:
   - Komponen tabel data, flowchart SOP, atau timeline horizontal WAJIB dibungkus dalam container terisolasi dengan class `.table-responsive` atau `.nk-tb-scrollable` dengan atribut CSS `-webkit-overflow-scrolling: touch;`.

---

## 5. Touch Target & Ergonomic Rules

1. **Minimum Touch Area**:
   - Mengacu pada pedoman Apple Human Interface Guidelines (HIG) dan Android Material Design 3:
     - **Ukuran target sentuh minimal**: `44px x 44px` (iOS) atau `48px x 48px` (Android).
   - Tombol icon-only pada mobile (`.btn-icon`) WAJIB memiliki dimensi minimal `40px x 40px` (dengan padding hit-area 44px).
2. **Button Spacing & Separation**:
   - Jarak antar tombol yang dapat diklik minimal `8px` (`gap-2`) untuk mencegah salah sentuh (*fat-finger error*).
3. **Thumb-Zone Optimization**:
   - Aksi-aksi kritis (Simpan, Tugaskan Armada, Buat SPK, Verifikasi Berkas) pada mobile WAJIB ditempatkan di sepertiga bawah layar (*natural thumb zone*) melalui pola **Sticky Bottom Action Bar**.

---

## 6. Safe Area Insets (iPhone Notch & Android Gesture Bars)

Seluruh elemen antarmuka yang menempel di tepi layar (Sticky Header, Floating Action Button, Bottom Action Bar, Bottom Sheet Modal, Toast) WAJIB mendukung CSS Safe Area Inset:

```css
/* Sticky Header */
.nk-header-fixed {
    padding-top: max(12px, env(safe-area-inset-top));
    padding-left: max(16px, env(safe-area-inset-left));
    padding-right: max(16px, env(safe-area-inset-right));
}

/* Floating Action Button (FAB) */
.mobile-fab-btn {
    bottom: max(20px, calc(16px + env(safe-area-inset-bottom)));
    right: max(20px, calc(16px + env(safe-area-inset-right)));
}

/* Bottom Action Bar / Sheet */
.mobile-bottom-bar, .modal-bottom-sheet {
    padding-bottom: max(16px, env(safe-area-inset-bottom));
}
```

---

## 7. Landscape & Device Orientation Behaviour

1. **Orientation Change Handling**:
   - Saat perangkat berputar ke orientasi Landscape (tinggi viewport < 500px):
     - Modal dialog beralih ke mode scroll penuh dengan header ringkas.
     - Sticky bottom bar mengecilkan padding agar konten utama tetap terbaca.
2. **Leaflet & MapLibre Auto-Resize**:
   - Seluruh instance peta wajib mendengarkan event orientationchange dan resize:
     ```javascript
     window.addEventListener('orientationchange', () => {
         setTimeout(() => { if (window.currentMap) window.currentMap.invalidateSize(); }, 300);
     });
     ```

---

## 8. Mobile Accessibility (a11y) & Font Sizing Standards

1. **Zero iOS Auto-Zoom Rule**:
   - Pada iOS Safari, input teks dengan `font-size` di bawah `16px` akan memicu browser memperbesar (zoom in) halaman secara paksa saat input disentuh, merusak layout halaman.
   - **KETENTUAN MUTLAK**: Seluruh field input teks (`input[type="text"]`, `input[type="search"]`, `select`, `textarea`) pada mobile (`< 768px`) WAJIB memiliki `font-size: 16px !important;` (atau `text-base` di Tailwind).
2. **Contrast Ratio**:
   - Seluruh teks informasi penting wajib memenuhi standar WCAG AA (rasio kontras minimal 4.5:1 terhadap background).
   - Badge status dengan teks putih wajib memiliki background dengan tingkat saturasi dan kegelapan yang cukup.
3. **Screen Reader Tags**:
   - Tombol icon-only wajib menyertakan `aria-label` deskriptif (contoh: `aria-label="Filter status pengajuan"`).

---

## 9. Mobile Web Performance & Resource Budget

1. **Core Web Vitals Thresholds**:
   - **Largest Contentful Paint (LCP)**: ≤ 2.5 detik pada jaringan 4G mobile.
   - **Interaction to Next Paint (INP)**: ≤ 200 ms.
   - **Cumulative Layout Shift (CLS)**: ≤ 0.1 (seluruh gambar dan map container wajib memiliki dimensi `aspect-ratio` atau `min-height` tetap).
2. **Lazy Loading Peta & Asset Berat**:
   - Komponen peta Leaflet / MapLibre dilarang diinisialisasi jika elemen berada di dalam tab tersembunyi (`x-show="false"` atau accordion tertutup).
   - Inisialisasi peta hanya dieksekusi saat tab aktif atau saat viewport mendekati elemen.
3. **DOM Size Limiting**:
   - Livewire komponen tabel pada mobile dibatasi default `perPage = 10` atau `15` data untuk menjaga performa rendering memori perangkat mobile rendah.
