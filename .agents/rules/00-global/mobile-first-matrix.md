---
name: mobile-first-matrix
description: "Universal mobile-first responsive architecture, cross-viewport breakpoint matrix, safe area insets, iOS anti auto-zoom, and enforceable responsive acceptance criteria for xProject (ProjectStarter v2.1)."
---

# Mobile-First Responsive Architecture & Viewport Standards Rule

Dokumen ini merupakan **STANDAR BAKU MUTLAK** arsitektur antarmuka responsif mobile-first dan lintas-viewport untuk seluruh halaman, layout, dan komponen **xProject (`ProjectStarter v2.1`)**.

Seluruh AI Agent, Solution Architect, Frontend Engineer, dan Fullstack Developer WAJIB mematuhi aturan baku berikut bersama [`docs/standards/10-Responsive-UI-UX-And-Cross-Viewport-Standard.md`](../../../docs/standards/10-Responsive-UI-UX-And-Cross-Viewport-Standard.md) dalam setiap perancangan, refactor, bugfix, dan implementasi PRD baru.

---

## 1. Breakpoint & Device Matrix Standard

xProject mendukung ekosistem perangkat heterogen (smartphone layar kecil `320px`, smartphone modern, tablet portrait/landscape, laptop operasional, hingga desktop workstation) sambil menyelaraskan tiga sistem breakpoint yang aktif di aplikasi (**Bootstrap 5 / DashLite**: `576 / 768 / 992 / 1200 / 1400`, **Tailwind CSS**: `640 / 768 / 1024 / 1280 / 1536`):

| Tier | Breakpoint Width | Representasi Perangkat Riil | Perilaku Layout Standar |
| :--- | :--- | :--- | :--- |
| **Micro** | `320px` - `359px` | iPhone SE Gen 1, Galaxy Fold Cover Screen | Single-column murni (termasuk stat card `< 360px`), topbar ringkas (bahasa pindah ke dropdown profil), tombol pagination `Prev`/`Next` |
| **Compact** | `360px` - `389px` | Galaxy A-series, Redmi standard, Vivo entry | Single-column form/content, stat card 2-kolom ringkas, hero card full-width CTA |
| **Standard Mobile** | `390px` - `411px` | iPhone 12/13/14/15, Pixel 7, Galaxy S23 | Standard mobile layout, 2-column stat cards, bottom-sheet/contained modals |
| **Large Mobile** | `412px` - `575px` | Galaxy S24 Ultra, iPhone Plus / Pro Max | Large mobile layout, expanded toolbar, full pagination labels |
| **Small Tablet (`sm`)** | `576px` - `767px` | Landscape phone, foldable unfolded, iPad Mini | Topbar locale pill tampil, 2-column form/stat grid, sidebar drawer |
| **Tablet Portrait (`md`)**| `768px` - `991px` | iPad 10th gen, Galaxy Tab portrait | Desktop executive header grid, 2-4 stat cards, sidebar off-canvas drawer |
| **Tablet Landscape / Laptop (`lg`)** | `992px` - `1199px`| iPad Pro landscape, small laptop (`1024×768`) | Sidebar drawer / transisi desktop (`>= 1200px` persistent sidebar DashLite) |
| **Desktop Standard (`xl`)** | `1200px` - `1399px`| MacBook Air/Pro 13"–14" (`1280×800`) | Persistent sidebar penuh, full table & inline toolbar |
| **Desktop High-Res (`xxl`)** | `≥ 1400px` | Desktop monitor (`1440×900`, `1920×1080`) | Standard enterprise view, 4-column stat deck, full multi-panel workspace |

**8 Core Mandatory QA Viewports (WAJIB lulus di setiap PRD/UI baru):**
`320×568`, `360×640`, `390×844`, `430×932`, `768×1024`, `1024×768`, `1280×800`, `1440×900`.

---

## 2. Penghapusan Script Viewport Hack & Konfigurasi Viewport Baku

### ❌ DILARANG KERAS (Anti-Pattern Viewport Scaling):
Dilarang menyisipkan JavaScript yang memanipulasi `initial-scale` ke nilai di bawah `1.0` atau mengunci `user-scalable=no` / `maximum-scale=1.0`, seperti:
```javascript
// DILARANG KERAS! Merusak keterbacaan mobile, WCAG reflow, dan koordinat komponen
if (window.screen.width <= 767 || window.innerWidth <= 767) {
    document.getElementById("viewport-meta").setAttribute("content", "width=device-width, initial-scale=0.7, maximum-scale=3.0, user-scalable=yes");
}
```

### ✅ WAJIB DIGUNAKAN (Universal Responsive Meta Tag):
Pada seluruh layout (`layouts/base.blade.php`, `layouts/guest.blade.php`, `errors/layouts/error-layout.blade.php`, `layouts/app.blade.php`), gunakan deklarasi viewport standar modern berikut:
```html
<meta id="viewport-meta" name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, viewport-fit=cover, interactive-widget=overlays-content">
```
* **`maximum-scale=5.0` (tanpa `user-scalable=no`)**: Memenuhi WCAG 2.1 Reflow & Resize Text hingga `200%+`.
* **`viewport-fit=cover`**: Memastikan tampilan mengisi safe-area layar berponi (iPhone notch / Dynamic Island) dan rounded corners.
* **`interactive-widget=overlays-content`**: Mencegah virtual keyboard Android/iOS merusak layout dan tinggi viewport (`dvh`).

---

## 3. Layout Behaviour & Grid Collapse Rules

1. **Single-Gutter Mobile Container & Anti-Double-Padding**:
   - Container utama pada mobile (`< 768px`) WAJIB memiliki padding samping tunggal yang ramping (`12px` pada `< 576px`, `14px` pada `576px–767px`).
   - Banyak Livewire view membungkus konten dengan `.nk-content > .container-fluid` di dalam `layouts/base.blade.php` yang sudah menyediakan `.nk-content > .container-fluid`. Global CSS (`resources/css/custom.css`) WAJIB menetralkan padding lapis kedua (`.nk-content .nk-content`, `.container-fluid .container-fluid`) agar tidak terjadi pemborosan ruang horizontal hingga `68px` di layar `320px`.
2. **Semua Grid Wajib Collapse pada Mobile**:
   - Seluruh grid multi-kolom (`.row`, `.grid-cols-*`) WAJIB runtuh menjadi `col-12` atau `grid-cols-1` pada layar sempit.
   - Stat card deck (`<x-custom.cards.metric-card>`) menampilkan maksimal 2 kolom pada `360px–575px` (`col-6`) dan runtuh menjadi **1 kolom penuh pada `< 360px`** agar judul dan subjudul tetap terbaca utuh di `320px`.
   - Subjudul metric card WAJIB memakai `d-block text-truncate w-100` (DILARANG `d-inline-block text-truncate` karena melebar menabrak ikon kanan).
3. **Semua Flexbox Wajib Memiliki Wrap Policy & Anti-Flex-Basis Trap**:
   - **ANTI-PATTERN KRITIS**: DILARANG membiarkan `flex: 1 1 300px` (atau `flex-basis` positif apa pun) pada child element ketika parent berubah menjadi `flex-direction: column` pada breakpoint mobile — pada column flex, `flex-basis` berubah menjadi **tinggi vertikal kosong** (`300px` whitespace) dan mendorong tombol aksi jauh ke bawah! WAJIB reset `flex: 0 0 auto !important; width: 100% !important;` pada `< 768px`.
   - Toolbar dan grup tombol dilarang memakai `flex-nowrap` tanpa `overflow-x: auto` atau `flex-wrap: wrap`.

---

## 4. Zero Horizontal Scroll Rule (Anti-Overflow)

> [!CAUTION]
> Tidak boleh ada satupun halaman di seluruh aplikasi (Admin, IAM, System, Cloud, Extensions, Auth, Guest, Error) yang menyebabkan horizontal overflow (`document.documentElement.scrollWidth > window.innerWidth`) pada rentang `320px` – `1920px`.

1. **Global CSS Enforcement**:
   ```css
   html, body {
       max-width: 100vw;
       overflow-x: hidden;
       position: relative;
   }
   ```
2. **Text & Token Break Policy**:
   - Seluruh teks dinamis (judul hero, UUID, nomor dokumen, email, URL, nama file, badge panjang) WAJIB mendukung `overflow-wrap: anywhere` / `word-break: break-word` / `text-break`.
3. **Tabel, Empty State & Konten Lebar**:
   - Tabel data, flowchart, dan matriks lebar WAJIB dibungkus `.table-responsive` dengan `-webkit-overflow-scrolling: touch;`.
   - **Sticky-Left Empty State**: Seluruh `.empty-state-wrap` di dalam tabel lebar WAJIB memakai `position: sticky; left: 0; width: min(100%, calc(100vw - 48px));` pada mobile agar tetap berada tepat di tengah viewport pengguna (bukan tersembunyi di offset horizontal `x > 400px`).

---

## 5. Touch Target & Ergonomic Rules

1. **Minimum Touch Area**:
   - Tombol aksi, toggle header, item dropdown, dan kontrol pagination mobile WAJIB memiliki tinggi/target sentuh minimal `36px–44px` (`min-height: 40px` untuk CTA utama di mobile).
2. **Button Spacing & Separation**:
   - Jarak antar elemen klik minimal `8px` (`gap-2`) untuk mencegah salah sentuh (*fat-finger error*).
   - Pada Select2 single select, tombol Clear (`X` / `.select2-selection__clear`) WAJIB terpisah secara geometris dari panah dropdown (`.select2-selection__arrow`) dengan `right: 30px; z-index: 4` vs `right: 6px` agar tidak saling tumpang tindih saat disentuh.
3. **Non-Obstructing Footer**:
   - Global admin footer (`.nk-footer`) **DILARANG** memakai `position: sticky !important; bottom: 0 !important;` (menutupi 22–39% viewport mobile/landscape). WAJIB gunakan Flexbox bottom footer (`mt-auto` di dalam `.nk-wrap.d-flex.flex-column.min-vh-100`).

---

## 6. Safe Area Insets (iPhone Notch & Android Gesture Bars)

Seluruh elemen antarmuka yang menempel di tepi layar (Sticky Header, FAB `#backToTop`, Bottom Action Bar, Bottom Sheet Modal, ToastMagic) WAJIB mendukung CSS Safe Area Inset:

```css
/* Sticky Header */
.nk-header-fixed {
    padding-top: env(safe-area-inset-top, 0px);
    padding-left: env(safe-area-inset-left, 0px);
    padding-right: env(safe-area-inset-right, 0px);
}

/* Floating Action Button (FAB) */
.back-to-top-btn, .mobile-fab-btn {
    bottom: max(16px, calc(16px + env(safe-area-inset-bottom)));
    right: max(16px, calc(16px + env(safe-area-inset-right)));
}

/* Bottom Action Bar / Sheet */
.mobile-bottom-bar, .modal-dialog-bottom-sheet .modal-content {
    padding-bottom: max(16px, env(safe-area-inset-bottom));
}
```

---

## 7. Landscape & Device Orientation Behaviour

1. **Orientation Change Handling (`max-height: 500px`)**:
   - Saat perangkat berputar ke orientasi Landscape pendek (`568×320`, `844×390`):
     - Modal dialog membatasi tinggi ke `max-height: calc(100dvh - 16px)` dengan `.modal-body { overflow-y: auto; }` dan header/footer ringkas.
     - Footer tidak boleh sticky sehingga seluruh area tinggi layar tersedia untuk konten.
2. **Chart & Map Auto-Resize**:
   - Seluruh container ApexCharts (`.apexcharts-canvas`, `.apexcharts-svg`) WAJIB dibatasi `max-width: 100% !important;` dan instance peta Leaflet / MapLibre mendengarkan `orientationchange` / `resize` (`invalidateSize()`).

---

## 8. Mobile Accessibility (a11y) & Font Sizing Standards

1. **Zero iOS Auto-Zoom Rule**:
   - **KETENTUAN MUTLAK**: Seluruh field input teks (`input[type="text"]`, `input[type="search"]`, `input[type="email"]`, `input[type="password"]`, `select`, `textarea`, dan `.select2-search__field`) pada mobile (`< 768px`) WAJIB memiliki `font-size: 16px !important;` untuk mencegah auto-zoom paksa iOS Safari.
2. **Contrast Ratio & Dual-Theme**:
   - Seluruh teks, badge, tombol tooltip (`?`), SweetAlert2, ToastMagic, dan modal footer WAJIB memenuhi rasio kontras WCAG AA (`>= 4.5:1`) pada **Light Mode** maupun **5 Quad-Ancestor Dark Mode** (`.dark-mode`, `[data-theme="dark"]`, `[data-bs-theme="dark"]`, `html.dark-mode`, `body.dark-mode`).
3. **Screen Reader & Focus Accessibility**:
   - Setiap tombol icon-only wajib memiliki `aria-label` deskriptif dan indikator fokus keyboard yang jelas.

---

## 9. Mobile Web Performance & Resource Budget

1. **Core Web Vitals Thresholds**:
   - **LCP**: `≤ 2.5 detik` (4G mobile), **INP**: `≤ 200 ms`, **CLS**: `≤ 0.1` (logo, header, dan container chart memiliki dimensi tetap).
2. **Progressive App-Shell & Lazy Asset**:
   - Ikuti [`progressive-shimmer-and-query-performance.md`](../20-admin/progressive-shimmer-and-query-performance.md): initial mount `< 50ms`, `<= 5` query ringan; peta/chart di dalam tab tersembunyi hanya diinisialisasi saat tab aktif.
3. **DOM Size Limiting**:
   - Tabel Livewire memakai default `perPage = 10` (`$show = [10, 25, 50, 100, 250]`) melalui komponen kanonis `<x-custom.table.pagination>`.

---

## 10. Mandatory Responsive Acceptance Criteria & Anti-Regression Enforcement

Kriteria berikut WAJIB dipenuhi dan diverifikasi pada setiap PRD, fitur, maupun refactor UI baru di xProject:

| Area | Mandatory Acceptance Criteria | Anti-Pattern yang Dilarang |
| :--- | :--- | :--- |
| **Viewport & Overflow** | `scrollWidth <= innerWidth` pada seluruh 8 Core Viewports (`320`–`1440px`), landscape, dan zoom `100%`–`200%` | Viewport JS scaling hack (`initial-scale=0.7`), `user-scalable=no`, elemen fixed width `> 100vw` |
| **Topbar & Sidebar** | Avatar & tombol utama tampil penuh di `320px`; dropdown `max-width: calc(100vw - 16px)`; mobile sidebar `min(290px, calc(100vw - 36px))` | Selector `.header-right-item { display: inline-flex !important }` tanpa `:not(.d-none)` yang merusak Bootstrap `.d-none` |
| **Page Header Card** | Memakai `<x-custom.table.executive-header>` (CSS Grid `.exec-hero-grid`), tinggi proporsional tanpa whitespace vertikal, tooltip `?` inline di `<h2>`, CTA mobile berlabel & full-width | `flex: 1 1 300px` di dalam column flex mobile, `<style>` inline besar berulang di Blade tanpa `@nonce` |
| **Metric Cards** | 1 kolom pada `< 360px`, 2 kolom pada `360px–575px`, 4 kolom desktop; subjudul `d-block text-truncate w-100` | `d-inline-block text-truncate` yang menabrak ikon stat card |
| **Table, Filter & Pagination** | Scroll terisolasi `.table-responsive`; empty state sticky-left; filter panel pakai `:filterFields="$this->filterFields()"` + searchable Select2 Clear `X`; pagination `<x-custom.table.pagination>` dengan Select2 `perPage` & label `Prev`/`Next` `< 410px` | `:component="$this"` di filter panel, native `<select>` polos, tombol pagination bertabrakan di `320px` |
| **Modals, SweetAlert2 & ToastMagic** | Modal fit `calc(100vw - 16px)` & `max-height: 92dvh` + scroll internal; Select2 dalam modal punya `dropdownParent`; SweetAlert2 & ToastMagic fit `calc(100vw - 20px)` (`inset-inline: 10px` `<= 575.98px`) di Light & Dark Mode | Modal full-screen `height: 100%` berlebihan, ToastMagic `inset-inline-end: 20px` terpotong di `320px`, SweetAlert2/ToastMagic light-only |
| **CSP & Alpine Compliance** | Zero inline `onclick`/`onchange`, setiap `<script>`/`<style>` memakai `@nonce`, zero inline arrow functions di `x-init` (`@alpinejs/csp`) | Arrow function `() => {}` pada `x-init`, script/style tanpa `@nonce` |
| **Zero Desktop Regression** | Verifikasi visual & fungsional di `1280×800` & `1440×900` (Light & Dark Mode) selain `320px`–`768px` | Mengubah layout desktop tanpa scoping `@media` yang tepat |

> **Reference Standar Lengkap:** [`docs/standards/10-Responsive-UI-UX-And-Cross-Viewport-Standard.md`](../../../docs/standards/10-Responsive-UI-UX-And-Cross-Viewport-Standard.md)  
> **Reference Laporan Audit & Matriks QA Viewport:** [`docs/audit/responsive-ui-ux-audit-and-viewport-qa.md`](../../../docs/audit/responsive-ui-ux-audit-and-viewport-qa.md)
