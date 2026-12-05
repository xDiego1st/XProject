# Modul 03 — Design System Khusus Mobile Admin
## SELARAS Pekanbaru — Mobile Responsive Refactor v2

---

## 1. Filosofi & Karakteristik Visual Mobile Admin

Design System Mobile Admin **SELARAS Pekanbaru** dirancang untuk menghadirkan pengalaman antarmuka yang:
* **Presisi & Fungsional**: Berorientasi pada kecepatan membaca status operasional sanitasi di lapangan.
* **Ergonomis Satu Tangan (*One-Handed Navigation*)**: Menempatkan elemen sentuh utama di zona jangkauan jempol (*Thumb Zone*).
* **Harmonis & Mewah (*Enterprise Luxury*)**: Memadukan warna tema resmi Dinas PUPR / Kota Pekanbaru (Navy, Indigo, Emerald, Amber) dengan kontras tinggi berstandar aksesibilitas WCAG AA.
* **Zero Layout Shift**: Menghindari pergeseran visual saat data asinkron Livewire dimuat.

---

## 2. Tipografi Responsif (Fluid Typography Scale)

Sistem menggunakan font keluarga **Public Sans** / **Inter** / **Figtree** yang dioptimasi untuk keterbacaan di layar kecil:

| Token Tipografi | Ukuran Desktop (≥ 768px) | Ukuran Mobile (< 768px) | Weight | Line Height | Penggunaan Utama |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **`title-hero`** | `28px` (1.75rem) | `22px` (1.375rem) | 800 (Bold) | 1.2 | Judul Halaman Eksekutif |
| **`title-section`**| `20px` (1.25rem) | `17px` (1.0625rem)| 700 (Bold) | 1.3 | Judul Card / Header Modul |
| **`title-card`** | `16px` (1.0rem) | `14.5px` (0.9rem) | 600 (Semibold)| 1.35| Nama Armada, Nama Pelanggan |
| **`body-normal`** | `14px` (0.875rem) | `13.5px` (0.84rem)| 400 (Regular) | 1.5 | Deskripsi Alamat, Catatan Petugas |
| **`body-compact`**| `12.5px` (0.78rem) | `11.5px` (0.72rem)| 500 (Medium) | 1.4 | Meta Tile, Tanggal Pengajuan |
| **`badge-micro`** | `11px` (0.6875rem)| `10px` (0.625rem) | 700 (Bold) | 1.2 | Label Kode Tiket, Pill Status |
| **`input-field`** | `14px` (0.875rem) | **`16px` (1.0rem)** | 500 (Medium) | 1.4 | **Form Inputs (Anti iOS Auto-Zoom)**|

> [!IMPORTANT]
> Seluruh elemen `<input>`, `<select>`, dan `<textarea>` pada mobile (`< 768px`) WAJIB memiliki `font-size: 16px !important;`. Hal ini mutlak untuk mencegah browser Safari di iPhone melakukan auto-zoom paksa yang merusak viewport.

---

## 3. Sistem Jarak 4pt / 8pt (Integer Spacing Scale)

Disiplin tanpa desimal (*Zero Decimal Utility Classes*):

| Skala Spacing | Nilai Piksel | Class Bootstrap 5 | Class Tailwind CSS | Penggunaan |
| :--- | :--- | :--- | :--- | :--- |
| **`space-1`** | `4px` | `p-1`, `gap-1`, `mb-1` | `p-1`, `gap-1`, `mb-1` | Jarak antar ikon dan teks inline |
| **`space-2`** | `8px` | `p-2`, `gap-2`, `mb-2` | `p-2`, `gap-2`, `mb-2` | Jarak antar tombol di toolbar, margin label |
| **`space-3`** | `12px` - `16px` | `p-3`, `gap-3`, `mb-3` | `p-3`, `gap-3`, `mb-3` | Padding dalam kartu mini, jarak antar field form |
| **`space-4`** | `20px` - `24px` | `p-4`, `gap-4`, `mb-4` | `p-5`, `gap-5`, `mb-5` | Padding dalam modal body, pemisah section besar |
| **`space-5`** | `32px` | `p-5`, `mb-5` | `p-8`, `mb-8` | Jarak antar blok utama (desktop only) |

---

## 4. Sudut Lengkung (Border Radius) & Elevasi (Shadow Scale)

### A. Border Radius Tokens
* **`radius-sm` (`rounded-2`)**: `6px` — Badge kecil, chip, input field ringkas.
* **`radius-md` (`rounded-3`)**: `10px` — Form inputs standar, action buttons, alert boxes.
* **`radius-lg` (`rounded-4`)**: `16px` — Card container, modal dialog, stat cards.
* **`radius-sheet`**: `20px` — Sudut atas Bottom Sheet Drawer (`border-top-left-radius: 20px; border-top-right-radius: 20px;`).
* **`radius-pill` (`rounded-pill`)**: `9999px` — Tombol FAB, status pills, filter pills, badge kategori.

### B. Elevation & Shadows (Sleek Dark & Clean Light)
* **Level 1 (Subtle Card)**: `box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);` — Card item grid standar.
* **Level 2 (Hover & Card Lift)**: `box-shadow: 0 6px 16px -2px rgba(0, 0, 0, 0.08);` — State hover dan kartu aktif.
* **Level 3 (Floating Bar / Header)**: `box-shadow: 0 10px 25px -4px rgba(0, 0, 0, 0.12);` — Sticky bottom bar, fixed header.
* **Level 4 (Modal & Bottom Sheet)**: `box-shadow: 0 20px 40px -8px rgba(15, 23, 42, 0.25);` — Bottom Sheet modal drawer.

---

## 5. Standar Dimensi Ikon, Tombol & Badge

### A. Dimensi Ikon (Nioicon & Tabler Icons)
* **Micro (`12px`)**: Indikator tren persentase, ikon kalender kecil di dalam chip.
* **Small (`16px`)**: Ikon di dalam tombol standar, ikon kontak telepon/maps.
* **Medium (`20px`)**: Ikon navigasi tab, ikon header card.
* **Feature (`24px` - `28px`)**: Ikon stat cards header, floating center pin peta.

### B. Dimensi Tombol (Minimum Touch Area)
* **Standar Sentuh Apple HIG & Material 3**: Seluruh target sentuh wajib memiliki bidang minimal **`44px x 44px`**.
* **Button Height Standards**:
  - Tombol Standar Form: **`44px`** (`py-2 px-4`).
  - Tombol Icon-Only (`.btn-icon`): **`40px x 40px`** (dengan 4px hit area transparan = 44px).
  - Floating Action Button (FAB): **`54px x 54px`** dengan ikon `24px`.

### C. Badge Status Standar
* Tinggi badge status: **`24px` - `26px`** pada mobile.
* Padding: `px-2.5 py-1` (atau `px-3 py-1`).
* Fitur auto-wrap: `white-space: normal; word-break: break-word;` saat teks melebihi 18 karakter.

---

## 6. Pola Komponen Inti Mobile Admin

### A. Card Grid Pattern (`.data-grid-card`)
Struktur kartu grid pengganti baris tabel di layar HP:
```html
<div class="data-grid-card p-3 rounded-4 bg-white border border-light-subtle shadow-sm mb-3 position-relative">
    <!-- Top Row: ID & Status -->
    <div class="d-flex align-items-center justify-content-between mb-2">
        <span class="font-monospace fw-bold text-primary fs-12px">#TK-2026-0925-01</span>
        <span class="badge rounded-pill bg-success-dim text-success px-2 py-1 fs-11px">Layanan Selesai</span>
    </div>
    <!-- Entity Identity -->
    <div class="d-flex align-items-center gap-2 mb-2">
        <div class="user-avatar bg-primary-dim text-primary rounded-circle" style="width: 38px; height: 38px;">
            <em class="icon ni ni-user"></em>
        </div>
        <div>
            <h6 class="text-dark fw-bold mb-0 fs-14px">Rasyid Abdul Halim</h6>
            <small class="text-muted fs-11px">Kec. Tampan, Pekanbaru</small>
        </div>
    </div>
    <!-- Micro-Tiles -->
    <div class="row g-2 mb-3">
        <div class="col-6">
            <div class="p-2 rounded-3 bg-light text-center">
                <small class="text-muted d-block fs-10px">Armada</small>
                <strong class="text-dark fs-12px">Truk 01 (BM 8123 AP)</strong>
            </div>
        </div>
        <div class="col-6">
            <div class="p-2 rounded-3 bg-light text-center">
                <small class="text-muted d-block fs-10px">Tarif Retribusi</small>
                <strong class="text-success fs-12px">Rp 150.000</strong>
            </div>
        </div>
    </div>
    <!-- Card Action -->
    <div class="d-flex align-items-center gap-2 pt-2 border-top">
        <a href="#" class="btn btn-sm btn-outline-primary rounded-pill flex-fill py-2">Rincian Lengkap</a>
        <button type="button" class="btn btn-sm btn-light btn-icon rounded-circle" style="width: 36px; height: 36px;">
            <em class="icon ni ni-more-h"></em>
        </button>
    </div>
</div>
```

---

### B. Empty State Pattern (Mobile Compact)
* Ikon tidak boleh melebihi `40px x 40px`.
* Padding vertikal dibatasi maksimal `32px`.
* Tombol CTA lebar penuh dengan teks instruksi ringkas.

---

### C. Loading Skeleton Pattern (Mobile Shimmer)
* Menggantikan skeleton tabel desktop dengan **Shimmer Card** berbentuk kartu grid.
* Menggunakan animasi CSS shimmer linier lembut (`background: linear-gradient(90deg, #f1f5f9 25%, #e2e8f0 50%, #f1f5f9 75%);`).

---

### D. Timeline Pattern (Mobile Vertical Flow)
* Pada desktop: Flowchart SOP dapat dirender horizontal.
* Pada mobile: Flowchart otomatis dikonversi menjadi **Timeline Vertikal** yang menyusut ke bawah dengan titik sirkular penanda progres (*connected step nodes*) dan garis vertikal penghubung.

---

### E. Bottom Sheet Drawer Pattern
* Menampung filter panel, form pemilihan armada cepat, dan konfirmasi override.
* Menempel di dasar layar (`bottom: 0`), dilengkapi *pull-bar indicator* (garis horizontal 36x4px abu-abu) di bagian atas untuk petunjuk visual sentuhan.
