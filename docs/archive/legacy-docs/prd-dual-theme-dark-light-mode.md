# Product Requirement Document (PRD): Dual-Theme (Dark Mode & Light Mode) System Standard
**Sistem Elektronik Layanan Air Limbah Domestik Terpadu (SELARAS Pekanbaru)**

- **Versi:** 1.0.0
- **Status:** Approved / Enforced
- **Lingkup:** Modul Back-Office Admin UPT PAL, Dashboard Operator Truk Tangki, dan Modul LLTT
- **Stack:** Laravel 13 + Livewire 4 + DashLite & Trezo + Custom CSS Engine

---

## 1. Executive Summary & Problem Statement

### 1.1 Latar Belakang
Petugas Admin UPT PAL dan Operator Armada Lapangan menggunakan aplikasi SELARAS pada berbagai kondisi pencahayaan:
- Di kantor administrasi dengan pencahayaan terang (Light Mode).
- Di ruang kontrol malam hari atau operasional lapangan mobile malam hari saat petugas armada memverifikasi rute dan titik tangki tinja (Dark Mode).

### 1.2 Masalah yang Ditemukan (Root Cause)
Pada modul Detail Pengajuan Layanan (`/system/lltt/pengajuan/{id}`), saat mode gelap aktif:
1. **Container Rute & Jarak Logistik Menyala Putih**: Terjadi kebocoran latar belakang putih terang akibat penggunaan inline style `style="background: linear-gradient(135deg, #f8fafc 0%, #f0fdf4 100%); border-color: #cbd5e1 !important;"`. Atribut inline style memiliki spesifisitas tertinggi dan mengabaikan stylesheet dark mode.
2. **Badge Koordinat GPS Menyilaukan**: Penggunaan class Bootstrap statis `badge bg-white text-muted` yang dikecualikan dari selektor dark mode global.
3. **Modal Footer Putih**: Atribut `style="background: #ffffff !important;"` pada footer SPK modal yang sticky di layar seluler.
4. **Stepper Belum Tercapai Berlatar Putih**: Circle node unreached menggunakan inline `background: #ffffff;`.

### 1.3 Tujuan Solusi (Objectives)
- **Eliminasi 100% Kebocoran Warna Terang** pada Dark Mode di seluruh antarmuka admin dan operasional.
- **Konsistensi Desain Visual**: Menghadirkan palet warna Slate/Navy (`#141c26` / `#192534`) yang ergonomis, tidak membuat mata lelah, dan memenuhi standar WCAG AA (rasio kontras minimal 4.5:1 untuk teks normal).
- **Arsitektur Bebas Kesalahan AI (AI-Proof Guardrails)**: Menetapkan aturan baku di level sistem promt (`AGENTS.md`) dan linting rules agar agen AI tidak mengulangi kesalahan serupa.

---

## 2. Arsitektur Dual-Theme & Desain Token

### 2.1 State Management Dual-Theme
Theme toggle dikendalikan oleh engine DashLite yang menyisipkan class `.dark-mode` pada elemen `body` dan/atau `html`, serta atribut data:
- `body.dark-mode` / `html.dark-mode`
- `[data-theme="dark"]`
- `[data-bs-theme="dark"]`

Setiap deklarasi CSS kustom WAJIB menggunakan **Quad-Ancestor Selector** agar tahan terhadap mekanisme re-render dan morphing Livewire 4.

### 2.2 Token Matrix Warna Baku

| Token Kategori | Properti | Nilai Light Mode | Nilai Dark Mode (`body.dark-mode`) |
| :--- | :--- | :--- | :--- |
| **Surface Base** | Card Utama | `#ffffff` | `#141c26` |
| **Surface Flat Panel** | Panel Alamat / Detail | `#f8fafc` | `#141c26` |
| **Surface Sub-Box** | Sub-Container / Rute | `#ffffff` | `#192534` |
| **Surface Logistics** | Gradient Logistik | `linear-gradient(135deg, #f8fafc, #f0fdf4)` | `linear-gradient(135deg, #16202c, #141c26)` |
| **Surface QRIS** | Panel Pembayaran | `linear-gradient(180deg, #fffbeb, #ffffff)` | `linear-gradient(180deg, #1c1917, #141c26)` |
| **Surface Sticky Footer**| Modal Footer Mobile | `#ffffff` | `#141c26` |
| **Border Neutral** | Garis batas card/panel | `#e2e8f0` / `#cbd5e1` | `#203247` / `#2b3d52` |
| **Text Primary** | Heading & Bold | `#0f172a` / `#1e293b` | `#f1f5f9` / `#ffffff` |
| **Text Secondary** | Muted info | `#64748b` | `#94a3b8` / `#cbd5e1` |
| **Badge Netral** | Koordinat GPS / ID | `#ffffff` (border: `#e2e8f0`) | `#192534` (border: `#2b3d52`) |

---

## 3. Spesifikasi Komponen UI (Technical Blueprint)

### 3.1 Kontainer Alamat & Panel Logistik Rute
```blade
<!-- Alamat & Koordinat Box -->
<div class="p-2.5 p-sm-3 rounded-3 border submission-address-panel">
    <div class="d-flex align-items-center justify-content-between mb-1.5 flex-wrap gap-1">
        <div class="d-flex align-items-center">
            <em class="icon ni ni-map-pin text-danger me-1 fs-5"></em>
            <strong class="text-dark small">Alamat Lokasi Pengerjaan:</strong>
        </div>
        <span class="badge submission-coord-badge font-monospace border rounded-pill px-2 py-0.5">
            0.50707, 101.44778
        </span>
    </div>
    ...
    <!-- Flat Logistics & Route Container (Tanpa inline style warna) -->
    <div class="rounded-3 mb-2.5 p-2.5 p-sm-3 border submission-logistics-box">
        <div class="p-2.5 rounded-2 submission-route-inner-box border border-primary border-opacity-25 shadow-2xs">
            ...
        </div>
    </div>
</div>
```

### 3.2 Stepper Status Alur Kerja (11 Tahap)
Lingkaran tahapan alur kerja dilarang menggunakan inline ternary style. Gunakan 3 state class:
- `.submission-stepper-current`: Aktif saat ini (Gradient ungu, glow effect).
- `.submission-stepper-past`: Telah selesai dilalui (Toska).
- `.submission-stepper-unreached`: Belum tercapai (Light: abu-abu putih; Dark: slate `#192534`, teks `#64748b`).

### 3.3 Modal Sticky Footer
- Gunakan class `.submission-sticky-modal-footer`.
- Dilarang keras menyematkan `background: #ffffff !important;` pada atribut `style=""`.

---

## 4. Anti-Patterns & Quality Gate Rules

### 4.1 Anti-Patterns yang Dilarang (Zero Tolerance)
1. ❌ Menuliskan `style="background: #fff..."` atau `style="background-color: white"` di elemen apapun dalam view Blade.
2. ❌ Menggunakan `class="bg-white"` pada kontainer konten tanpa aturan pendamping di Dark Mode.
3. ❌ Membiarkan teks `.text-dark` berada di kontainer yang menggelap tanpa aturan teks pembalik (`color: #f1f5f9 !important;`).
4. ❌ Menuliskan `border-color: #... !important` secara inline.

### 4.2 Quality Assurance Checklist
Setiap agen dan developer wajib mengonfirmasi checklist ini:
- [x] Tampilan Dark Mode tidak memiliki glare/spot putih di panel detail pengajuan.
- [x] Teks pada panel logistik dan rute terbaca tajam dan jelas di kedua mode.
- [x] Badge koordinat GPS tidak menyala putih pekat.
- [x] Modal footer SPK dan dialog konfirmasi memiliki warna latar yang selaras dengan dialog body.
- [x] Selektor CSS mencakup 5 bentuk ancestor universal.

