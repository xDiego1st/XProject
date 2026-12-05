# 10 — Responsive UI/UX & Cross-Viewport Engineering Standard — xProject (`ProjectStarter v2.1`)

> **Status:** **MANDATORY** untuk seluruh halaman, komponen, modal, tabel, form, dashboard, dan PRD di **xProject (`ProjectStarter v2.1`)**  
> **Single Source of Truth (SSOT):** [`AGENTS.md`](../../AGENTS.md) | [`.agents/rules/00-global/mobile-first-matrix.md`](../../.agents/rules/00-global/mobile-first-matrix.md) | [`09-Mandatory-UI-UX-And-PRD-Governance-Standard.md`](./09-Mandatory-UI-UX-And-PRD-Governance-Standard.md)  
> **Audit & Bukti QA Lintas-Viewport:** [`docs/audit/responsive-ui-ux-audit-and-viewport-qa.md`](../audit/responsive-ui-ux-audit-and-viewport-qa.md)

---

## 1. Tujuan & Prinsip Arsitektur

Standar ini menjamin seluruh antarmuka **xProject** bekerja secara ergonomis, konsisten, bebas *horizontal overflow*, dan bebas regresi desktop pada seluruh spektrum perangkat — mulai dari smartphone layar sempit (`320px`), smartphone standar (`360px–430px`), tablet portrait/landscape (`768px–1024px`), hingga laptop & desktop (`1280px–1920px+`), baik pada **Light Mode** maupun **5 Quad-Ancestor Dark Mode**.

Prinsip inti:
1. **True Responsive Adaptation, Bukan Sekadar Mengecilkan Desktop:** Setiap breakpoint menata ulang hierarki visual, kepadatan aksi, dan alur interaksi sesuai karakteristik layar sentuh vs pointer desktop.
2. **Global UI/UX Standards Tetap Mutlak:** Optimasi responsif **TIDAK BOLEH** menggantikan atau mematahkan **SweetAlert2** (konfirmasi), **ToastMagic** (notifikasi), **Select2 + Search + Clear (`X`)**, **Standard Modal Lifecycle**, **Strict CSP (`@nonce`, `@alpinejs/csp`)**, maupun **Reusable Component Registry**.
3. **Zero Desktop Regression:** Semua penyesuaian mobile wajib di-scope menggunakan `@media` yang presisi agar tampilan `1280×800` dan `1440×900` tetap tajam dan proporsional.

---

## 2. Unified Breakpoint Strategy

xProject menggunakan tiga lapisan CSS secara berdampingan (**Bootstrap 5**, **DashLite**, dan **Tailwind CSS**). Seluruh pengembangan baru wajib memahami titik transisi berikut agar tidak terjadi tabrakan breakpoint (`±1px` collision):

| Tier | Rentang Lebar | Bootstrap 5 / DashLite | Tailwind CSS | Perilaku Layout xProject |
| :--- | :--- | :--- | :--- | :--- |
| **Micro Mobile** | `320px – 359px` | `< sm` (`< 576px`) | `< sm` (`< 640px`) | 1-kolom penuh (termasuk stat card `< 360px`), topbar ringkas (locale pindah ke dropdown profil), pagination `Prev`/`Next` (`< 410px`) |
| **Compact / Standard Mobile** | `360px – 575px` | `< sm` (`< 576px`) | `< sm` (`< 640px`) | 1-kolom form & hero stack, stat card 2-kolom (`col-6`), modal terbatasi `calc(100vw - 16px)`, ToastMagic `inset-inline: 10px` |
| **Small Tablet / Landscape Phone** | `576px – 767px` | `sm` (`>= 576px`) | `sm` (`>= 640px`) | Topbar locale pill aktif, form 2-kolom bila sesuai, header card mulai transisi |
| **Tablet Portrait** | `768px – 991px` | `md` (`>= 768px`) | `md` (`>= 768px`) | Executive Header Grid desktop aktif (`icon` span 2 baris), 2–4 stat cards, sidebar tetap off-canvas drawer |
| **Tablet Landscape / Small Laptop** | `992px – 1199px` | `lg` (`>= 992px`) | `lg` (`>= 1024px`) | Header fullscreen toggle tampil (`d-lg-block`), konten lebih lega, sidebar DashLite menjadi persistent pada `>= 1200px` |
| **Desktop Standard** | `1200px – 1399px` | `xl` (`>= 1200px`) | `xl` (`>= 1280px`) | Persistent sidebar penuh (`290px`), inline table toolbar, 4-kolom metric deck |
| **Desktop Wide** | `>= 1400px` | `xxl` (`>= 1400px`) | `2xl` (`>= 1536px`) | Full enterprise workspace (`1440×900`, `1920×1080`) |

### 2.1. Mandatory QA Viewports
- **8 Core Viewports (WAJIB pada setiap halaman/PRD):** `320×568`, `360×640`, `390×844`, `430×932`, `768×1024`, `1024×768`, `1280×800`, `1440×900`.
- **Extended & Stress Viewports:** `375×667`, `414×896`, `600×960`, `820×1180`, `1920×1080`; boundary `±1px` (`575/576/577`, `767/768/769`, `991/992/993`, `1199/1200/1201`); landscape (`568×320`, `844×390`); zoom reflow (`125%`, `150%`, `200%`).

---

## 3. Global Foundation Standards

### 3.1. Viewport Meta Tag (Anti-Scaling Hack)
Seluruh layout (`resources/views/layouts/base.blade.php`, `resources/views/layouts/guest.blade.php`, `resources/views/errors/layouts/error-layout.blade.php`) WAJIB menggunakan meta viewport standar tanpa script manipulasi `initial-scale`:
```html
<meta id="viewport-meta" name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, viewport-fit=cover, interactive-widget=overlays-content">
```
- **DILARANG:** `initial-scale=0.7`, `maximum-scale=1.0`, atau `user-scalable=no`.

### 3.2. Single-Gutter Container & Anti-Double-Padding
- `layouts/base.blade.php` sudah membungkus `$slot` dalam `.nk-content > .container-fluid > .nk-content-inner`.
- Untuk mencegah pemborosan ruang horizontal hingga `68px` pada layar `320px` akibat view Livewire yang membungkus ulang `.nk-content > .container-fluid`, `resources/css/custom.css` menetralkan padding lapis dalam (`.nk-content .nk-content`, `.container-fluid .container-fluid`) sehingga seluruh halaman hanya memakai **1 gutter konsisten** (`12px` pada `< 576px`, `14px` pada `576px–767px`).
- Gunakan pengecualian `:not(.exec-hero-card):not(.dash-hero-surface)` bila menetralkan `padding-top` `.nk-block` agar padding kartu hero tidak terhapus.

### 3.3. Non-Obstructing Flexbox Footer
- Global footer (`resources/views/partials/footer.blade.php` + `resources/css/app.css`) WAJIB menggunakan **Flexbox bottom footer** (`nk-footer mt-auto app-admin-footer`, `position: relative !important; margin-top: auto !important;`) di dalam `.nk-wrap.d-flex.flex-column.min-vh-100`.
- **DILARANG:** `position: sticky !important; bottom: 0 !important;` pada global footer karena menutupi 22%–39% area baca di mobile portrait/landscape.
- Tagline footer wajib mengizinkan `white-space: normal` pada `< 768px` dan mendukung 5 Quad-Ancestor Dark Mode.

---

## 4. Component-by-Component Responsive Standards

### 4.1. Global Top Header & Navigation
- **File kanonis:** `resources/views/partials/header.blade.php`, `resources/views/livewire/notification-component.blade.php`, `resources/css/custom.css`.
- **Specificity Guard:** Selector item kanan topbar WAJIB memakai `.right-header-content .header-right-item:not(.d-none)` agar utility Bootstrap `.d-none` / `.d-sm-inline-flex` / `.d-lg-block` tidak pernah tertimpa.
- **Mobile Density (`< 576px`):**
  - Fullscreen toggle disembunyikan di bawah `lg` (`d-none d-lg-block`).
  - Pill Bahasa topbar (`.header-locale-topbar`) disembunyikan di bawah `sm` dan dicerminkan di dalam **User Profile Dropdown** (`d-sm-none`, CSP-safe `data-csp-submit-closest-form`) agar kontrol bahasa tetap 100% dapat diakses di `320px`.
  - Seluruh dropdown header (Notifikasi, Profil) dibatasi `max-width: calc(100vw - 16px)`.
  - Dilarang memakai class Bootstrap 4/Tailwind non-valid seperti `mr-2`, `px-2.5`, `gap-1.5` di template Bootstrap 5.

### 4.2. Mobile Sidebar Drawer
- **File kanonis:** `resources/views/partials/sidebar.blade.php`, `resources/css/components/sidebar.css`.
- Pada `<= 420px`, lebar drawer dibatasi `width: min(290px, calc(100vw - 36px))` sehingga pada layar `320px` tetap tersedia **strip backdrop `36px`** yang mudah disentuh untuk menutup drawer.
- Input pencarian menu sidebar memakai `font-size: 16px` pada mobile (anti iOS auto-zoom) dan logo sidebar mempertahankan dimensi stabil (`height: 38px`) untuk `CLS ≈ 0`.

### 4.3. Page Header Card & Bespoke Hero Headers
- **File kanonis:** `resources/views/components/custom/table/executive-header.blade.php`, `resources/css/components/executive-header-actions.css`.
- **Anti-`flex-basis` Column Trap:** Setiap kolom utama hero (`.exec-hero-main-col`, `.dash-hero-main-col`) WAJIB mereset `flex: 0 0 auto !important; width: 100% !important; min-width: 0 !important;` saat parent berubah menjadi `flex-direction: column` pada `< 768px`. Tidak boleh ada `flex: 1 1 300px` yang berubah menjadi ruang kosong vertikal `300px`!
- **Struktur CSS Grid (`.exec-hero-grid`):**
  - **Desktop (`>= 768px`):** Ikon span 2 baris di kiri; baris 1 berisi badge/eyebrow + judul `<h2>` + inline `<x-custom.tooltip-hint>`; baris 2 berisi deskripsi; slot aksi rata kanan.
  - **Mobile (`< 768px`):** Baris 1 berisi ikon (`40px`) sejajar dengan badge + judul + tombol `?` (high-contrast Light & Dark); baris 2 berisi deskripsi full-width; baris 3 berisi tombol aksi utama full-width berlabel (`min-height: 40px`) dan overflow `moreActions` yang tetap membuka ke dalam viewport (`overflow: visible`).
- **Dynamic Text Safety:** Judul hero (`.exec-hero-title`, `.dash-hero-title`, `.sec-hero-banner h2`) wajib memakai `overflow-wrap: anywhere; word-break: break-word;` dan badge panjang mendukung wrapping agar kata 50+ karakter tanpa spasi tidak memicu overflow.
- **Strict Asset Separation:** CSS komponen wajib dimuat via Vite (`executive-header-actions.css`), bukan `<style>` inline ratusan baris di dalam Blade.

### 4.4. Metric / KPI Stat Cards
- **File kanonis:** `resources/views/components/custom/cards/metric-card.blade.php`, `resources/css/custom.css`.
- Subjudul WAJIB memakai `d-block text-truncate w-100` (DILARANG `d-inline-block text-truncate` yang melebar ke belakang `.stat-icon-wrap`).
- Padding & ukuran ikon diperringkas pada `< 576px` (`12px` padding, `36×36px` icon).
- Grid stat card runtuh menjadi **1 kolom penuh pada `< 360px`** (`320px`) dan maksimal **2 kolom pada `360px–575px`**.

### 4.5. Tables, Empty States, Toolbar & Bulk Action Bar
- **File kanonis:** `resources/views/components/custom/table/{card,toolbar,selection-banner,empty-state}.blade.php`, `resources/css/custom.css`.
- Seluruh tabel multi-kolom dibungkus `.table-responsive` dengan scroll horizontal terisolasi (`-webkit-overflow-scrolling: touch;`) — `document.documentElement.scrollWidth` WAJIB tetap `<= window.innerWidth`.
- **Sticky-Left Empty State:** `.empty-state-wrap` di dalam tabel lebar memakai `position: sticky; left: 0; width: min(100%, calc(100vw - 48px));` pada mobile agar ikon, pesan, dan CTA kosong selalu terlihat tepat di tengah viewport.
- Toolbar pencarian, bulk-action select, dan tombol filter wrap rapi pada `< 768px` tanpa overlap.

### 4.6. Filter Panel & Searchable Select2
- **File kanonis:** `resources/views/components/custom/table/filter-panel.blade.php`, `app/Platform/UI/Traits/WithTableFilter.php`, `resources/js/components/select2-field.js`, `resources/js/app.js`, `resources/views/partials/scripts.blade.php`.
- **Contract Binding:** Pemanggilan komponen WAJIB `:filterFields="$this->filterFields()"` (**DILARANG** `:component="$this"`).
- **Select2 + Clear (`X`):**
  - Field tipe `select`, `select2`, dan `boolean` pada filter panel dirender sebagai **Searchable Select2** dengan `<option value=""></option>` pertama dan `allowClear: true`.
  - Diinisialisasi melalui helper CSP-safe `hydrateFilterPanelSelect2($el)` di `globalAppScope` (tanpa arrow function inline di `x-init`).
  - Hitbox `.select2-selection__clear` (`right: 30px; z-index: 4`) terpisah jelas dari `.select2-selection__arrow` (`right: 6px; width: 24px`) dan `.select2-selection__rendered` memiliki `padding-right: 48px`.
  - Klik `X` mencegah dropdown terbuka otomatis (`select2:unselecting`/`select2:clearing` -> `select2:opening` `e.preventDefault()`) dan menyinkronkan nilai kosong ke Livewire (`$wire.set` + `$wire.$watch` + event `reset-filter-select2`).
  - Input pencarian `.select2-search__field` menggunakan `font-size: 16px` di mobile dan dropdown Select2 dibatasi agar tidak keluar viewport.

### 4.7. Canonical Pagination
- **File kanonis:** `resources/views/layouts/pagination-custom.blade.php`, `resources/js/components/pagination-jump.js`, `resources/js/app.js`.
- Wajib dipanggil via `<x-custom.table.pagination :paginator="$records" />`.
- Selector `perPage` memakai Select2 terintegrasi (`paginationPerPageSelect` terdaftar di Vite `app.js` & `globalAppScope`) sehingga konsisten lintas halaman.
- Pada `< 410px` (termasuk `320px`), label tombol navigasi berpindah otomatis ke `Prev` / `Next` agar tidak bertabrakan dengan indikator halaman.

### 4.8. Modals, SweetAlert2 & ToastMagic
- **Standard Modals (`resources/css/custom.css`):**
  - Pada `< 576px`: `.modal-dialog` fit ke `calc(100vw - 16px)` dengan `margin: 8px auto`; `.modal-content` dibatasi `height: auto !important; max-height: 92dvh; display: flex; flex-direction: column;`; `.modal-body` memakai `overflow-y: auto; flex: 1 1 auto;`; `.modal-footer` tetap terjangkau dengan background & border Dual-Theme (Light & 5 Quad-Ancestor Dark Mode).
  - Pada landscape pendek (`max-height: 500px`): `max-height: calc(100dvh - 16px)` dengan padding header/footer ringkas.
  - Select2 di dalam modal wajib menggunakan `dropdownParent` mengarah ke `.modal` terkait.
- **SweetAlert2 (`v9.17.2`):**
  - Dibatasi `max-width: calc(100vw - 24px)`, tombol aksi wrap ergonomis pada layar sempit, dan 5 Quad-Ancestor Dark Mode (`background: #141c26`, `.swal2-title: #f1f5f9`, tombol cancel kontras tinggi).
- **ToastMagic (`v2.6.0`):**
  - Karena `ToastMagic::styles()` dimuat setelah `@vite`, aturan mobile wajib memakai selector berspesifisitas tinggi `body .toast-container.toast-top-end` (`inset-inline: 10px !important; width: calc(100vw - 20px) !important;`) dan `body .toast-container .toast-item { --tm-toast-max-width: 100% !important; width: 100% !important; }` pada `<= 575.98px`, plus 5 Quad-Ancestor Dark Mode (`#141c26`, `#f1f5f9`).

### 4.9. Dashboards, Charts, Auth & Error Pages
- **Charts:** `.apexcharts-canvas` & `.apexcharts-svg` dibatasi `max-width: 100% !important;`; toolbar periode (`.dash-period-switcher`) mendukung horizontal scroll halus di mobile.
- **Auth (`layouts/guest.blade.php`, `resources/css/auth.css`):** Kartu login/forgot-password/legal fit `320px` tanpa scroll horizontal, input `16px`, tombol sentuh `>= 44px`, topbar notice & theme toggle proporsional.
- **Error Pages (`errors/layouts/error-layout.blade.php`):** Meta viewport seragam, kartu kode HTTP & tombol kembali tersusun vertikal rapi di semua viewport.

---

## 5. Accessibility, Touch Ergonomics & CSP Rules

1. **Zero iOS Auto-Zoom:** Semua input, textarea, select, dan `.select2-search__field` wajib `font-size: 16px` pada `< 768px`.
2. **WCAG 2.1 Reflow:** Konten dapat dibaca pada lebar efektif `320px` dan zoom `200%` tanpa scroll dua dimensi.
3. **Touch Targets:** Kontrol interaktif utama minimal `40px–44px` dengan jarak minimal `8px`.
4. **Strict CSP & `@alpinejs/csp`:**
   - Setiap `<script>` dan `<style>` di Blade wajib memiliki `@nonce`.
   - Zero atribut inline `onclick`, `onchange`, `onsubmit`.
   - Zero arrow function (`() => {}`) di dalam `x-init` atau ekspresi Alpine; selalu panggil method bernama di `globalAppScope` atau `Alpine.data(...)`.

---

## 6. Mandatory Responsive Acceptance Criteria (Pre-Merge Checklist)

Setiap PRD dan PR UI baru di xProject wajib lolos seluruh 8 kategori berikut sebelum dinyatakan selesai:

- [ ] **A. Zero Horizontal Overflow:** `document.documentElement.scrollWidth <= window.innerWidth` di seluruh 8 Core Viewports (`320`–`1440px`), landscape (`568×320`, `844×390`), dan zoom `200%`.
- [ ] **B. Topbar & Sidebar Ergonomics:** Avatar & tombol topbar tidak terpotong di `320px`; sidebar drawer menyisakan backdrop tappable `>= 36px` dan menutup saat backdrop disentuh.
- [ ] **C. Page Header & Metric Cards:** Memakai `<x-custom.table.executive-header>` & `<x-custom.cards.metric-card>`, nol ruang kosong vertikal berlebih (`flex-basis` reset), CTA mobile berlabel & full-width, subjudul tidak menabrak ikon.
- [ ] **D. Table, Empty State, Filter & Pagination:** Tabel scroll hanya di dalam `.table-responsive`; empty state tetap di tengah layar mobile; filter panel memakai `:filterFields="$this->filterFields()"` dengan searchable Select2 + Clear `X` bekerja; pagination `<x-custom.table.pagination>` rapi di `320px`.
- [ ] **E. Form, Select2 & Modal Containment:** Input `16px` di mobile, tombol Clear `X` Select2 tidak bertumpuk dengan panah dan tidak membuka ulang dropdown, modal fit `92dvh` dengan scroll body & footer dual-theme.
- [ ] **F. Global UI/UX Standards Preserved:** SweetAlert2 untuk semua konfirmasi & bulk action, ToastMagic untuk semua notifikasi sukses (fit `100vw - 20px` di `320px`), 0 duplikasi komponen reusable.
- [ ] **G. Dual-Theme & Strict CSP:** Kontras tinggi di Light Mode & 5 Quad-Ancestor Dark Mode, 0 error console JS/Alpine/CSP.
- [ ] **H. Zero Desktop Regression:** Layout `1280×800` & `1440×900` diverifikasi utuh secara visual dan fungsional, serta `npm run build` + `vendor/bin/pint --dirty` + PHPUnit suite lulus 100%.
