# Badges, Status Indicators, and Stepper Centering Standards

## Scope & Target
- **Scope**: Status tags, badges, pill indicators, ticket/SPK chips, step numbering circles (1, 2, 3...), and workflow stepper bullets across SELARAS.

---

## 1. Responsive Status Badges & SOP Display

### A. Wrapping & Multi-Line Handling
1. **Dilarang Mengunci `white-space: nowrap` pada Badge Panjang**:
   - Jika teks badge melebihi 20 karakter, badge WAJIB mendukung pelipatan teks:
     ```css
     .badge-responsive {
         white-space: normal !important;
         text-align: left;
         line-height: 1.35;
         display: inline-flex;
         align-items: center;
         max-width: 100%;
         word-break: break-word;
     }
     ```
2. **Compact Mode pada Mobile (< 576px)**:
   - Pada kartu grid padat, teks panjang dikonversi menjadi format ringkas atau icon-only dengan tooltip:
     - Desktop: `[✓ MENUNGGU VERIFIKASI]`
     - Mobile: `[✓ Verifikasi]` atau `[✓ Menunggu]`

### B. Ukuran Font & Padding Proporsional
| Ukuran Layar | Font Size | Padding | Dimensi Ikon |
| :--- | :--- | :--- | :--- |
| **Mobile (< 768px)** | `10px` - `11px` (`fs-11px`) | `px-2 py-1` | `10px` |
| **Desktop (≥ 768px)** | `11.5px` - `12.5px` (`fs-12px`)| `px-3 py-1` | `12px` |

---

## 2. Matriks Standar Warna & Status Alur SOP LLTT

Setiap badge status WAJIB mengadopsi palet warna tematik yang seragam:

| Tahapan SOP LLTT | Status Key | Warna Background | Teks | Ikon Standar |
| :--- | :--- | :--- | :--- | :--- |
| 1. Pengajuan Masuk | `DRAF` / `DIAJUKAN` | `#f1f5f9` (Slate Soft) | `#334155` | `ni-file-text` |
| 2. Verifikasi Berkas | `VERIFIKASI` | `#eff6ff` (Indigo Tint) | `#1d4ed8` | `ni-check-round-cut` |
| 3. Penjadwalan & SPK | `DITUGASKAN` | `#f5f3ff` (Violet Tint) | `#6d28d9` | `ni-truck` |
| 4. Menuju Lokasi | `DALAM_PERJALANAN` | `#e0f2fe` (Sky Tint) | `#0369a1` | `ni-navigate` |
| 5. Di Lokasi Pemohon | `TIBA_LOKASI` | `#e0e7ff` (Blue Tint) | `#3730a3` | `ni-map-pin` |
| 6. Proses Sedot Tinja | `PENYEDOTAN` | `#fef3c7` (Amber Tint) | `#92400e` | `ni-property` |
| 7. Pembuangan ke IPLT| `MENUJU_IPLT` | `#ffedd5` (Orange Tint) | `#9a3412` | `ni-building` |
| 8. Menunggu Bayar | `TAGIHAN_TERBIT` | `#fae8ff` (Fuchsia Tint)| `#86198f` | `ni-money` |
| 9. Layanan Selesai | `SELESAI` | `#dcfce7` (Emerald Tint)| `#15803d` | `ni-check-circle` |
| 10. Batal / Ditolak | `DITOLAK` / `BATAL` | `#fee2e2` (Rose Tint) | `#b91c1c` | `ni-cross-circle` |

---

## 3. Penanganan Nomor SPK & Tiket Panjang (Monospace Chip)

Nomor SPK memiliki format panjang (contoh: `SPK/Layanan Terjadwal/2026/09/25/00192`):

```html
<!-- Monospace SPK Chip dengan 1-Tap Copy -->
<div class="d-inline-flex align-items-center gap-2 px-2 py-1 rounded-pill bg-light border"
     x-data="{ copied: false }"
     style="max-width: 100%;">
    <em class="icon ni ni-file-code text-primary flex-shrink-0" style="font-size: 11px;"></em>
    <span class="font-monospace fw-bold text-primary text-truncate" 
          style="font-size: 11px; max-width: 180px;"
          title="{{ $spkNumber }}">
        {{ $spkNumber }}
    </span>
    <button type="button" 
            class="btn btn-xs btn-icon btn-white rounded-circle shadow-none flex-shrink-0"
            @click="navigator.clipboard.writeText('{{ $spkNumber }}'); copied = true; setTimeout(() => copied = false, 2000)"
            title="Salin Nomor SPK">
        <em class="icon" :class="copied ? 'ni ni-check text-success' : 'ni ni-copy text-muted'"></em>
    </button>
</div>
```

---

## 4. Step Number, Stepper & Circular Badge Centering

### Anti-Pattern Penyebab Angka Tidak Simetris
1. **Menggunakan `.badge` bawaan**: `.badge` memiliki default `display: inline-block;` dan padding bawaan `.35em .65em`.
2. **Kombinasi dengan `p-1`**: Mengambil 8px ruang di lingkaran 20x20px sehingga angka bergeser.
3. **Menggunakan `line-height` sembarang**: Menyebabkan baseline tipografi miring.

### Standar Baku (Golden Standard)
Setiap elemen angka atau simbol di dalam badge lingkaran **WAJIB** menerapkan struktur berikut:

```html
<span class="rounded-circle d-inline-flex align-items-center justify-content-center p-0 fw-bold flex-shrink-0 bg-{color} bg-opacity-25 text-{color}"
    style="width: 22px; height: 22px; min-width: 22px; min-height: 22px; font-size: 11px; line-height: 1;">
    1
</span>
```

### Komponen Wajib:
1. **Flex Centering Mutlak**: `d-inline-flex`, `align-items-center`, `justify-content-center`.
2. **Zero Padding**: `p-0` (reset padding mutlak).
3. **Proporsi Dimensi**: Simetris (`20px x 20px`, `22px x 22px`, atau `24px x 24px`) ditambah `flex-shrink-0`.
4. **Tipografi**: `line-height: 1;`, `font-size: 11px;`, `fw-bold`.

### Larangan Keras:
- ❌ **Dilarang** menggunakan class `.badge` bersamaan dengan `rounded-circle` untuk angka langkah.
- ❌ **Dilarang** memberikan padding `p-1`, `p-2`, `py-1`, atau `px-1` pada lingkaran angka langkah.
- ❌ **Dilarang** menetapkan `line-height` selain `1`.

---

## 5. Standar Wajib: Badge Status dengan Titik Indikator (Status Dot Indicator)

> [!CRITICAL]
> **HUKUM BAKU KELENGKAPAN VISUAL (ZERO-TOLERANCE ANTI-PATTERN)**:
> Jangan pernah membuat badge dengan titik indikator (dot) yang tidak rata tengah secara vertikal atau menempel di pojok kiri atas teks. Kasus ini terjadi berulang kali karena kelalaian memahami model Flexbox vs Inline Baseline.

### A. Anatomi Masalah & Mengapa Sering Rusak
1. **Penyebab Utama (Root Cause)**:
   - Di DashLite & Bootstrap, `.badge` memiliki default `display: inline-block;` (atau `inline-flex` tanpa `align-items: center`).
   - Elemen `.dot` memiliki default `display: inline-block; width: 8px; height: 8px;` yang secara otomatis bertumpu pada **text baseline** tipografi atau meregang (*stretch*) ke batas atas padding badge (`py-1`).
   - Akibatnya: Dot selalu melayang 4px-6px lebih tinggi dari titik tengah huruf (*cap-height*), menabrak pojok atas kata seperti `[•Berhasil]`, dan merusak estetika antarmuka enterprise.
2. **Larangan Keras (Violations)**:
   - ❌ **DILARANG** menulis: `<span class="badge ..."><span class="dot ..."></span> Teks</span>` tanpa flex centering eksplisit.
   - ❌ **DILARANG** mengandalkan spasi teks HTML biasa (`&nbsp;` atau spasi ketikan) untuk memisahkan dot dengan teks.
   - ❌ **DILARANG** menggunakan `margin-top: -Xpx` atau `top: -Xpx` sebagai tambal sulam manual.

---

### B. Solusi 1: Komponen Reusable Baku (WAJIB DIGUNAKAN)
Selalu prioritaskan komponen Blade resmi: `<x-custom.badge.live-status>`.

```blade
{{-- 1. Status Tabel Data (Light Theme, Static Dot, Case Natural/TitleCase) --}}
<x-custom.badge.live-status color="emerald" theme="light" size="xs" :pulse="false" label="Berhasil" />
<x-custom.badge.live-status color="amber"   theme="light" size="xs" :pulse="false" label="Terblokir" />
<x-custom.badge.live-status color="rose"    theme="light" size="xs" :pulse="false" label="Gagal" />
<x-custom.badge.live-status color="cyan"    theme="light" size="xs" :pulse="false" label="Sedang Diproses" />
<x-custom.badge.live-status color="slate"   theme="light" size="xs" :pulse="false" label="Nonaktif" />

{{-- 2. Status Hero Banner / Header (Dark Theme, Pulsing Ping Animation) --}}
<x-custom.badge.live-status color="emerald" theme="dark" size="sm" :pulse="true" label="LIVE IAM MATRIX • HYBRID RBAC ACTIVE" />
<x-custom.badge.live-status color="teal"    theme="dark" size="sm" :pulse="true" label="RUNTIME TOGGLE • DYNAMIC GOVERNANCE" />
<x-custom.badge.live-status color="purple"  theme="dark" size="sm" :pulse="true" label="LIVE HARDENING • SHIELD ACTIVE" />
```

**Props Tersedia**:
- `color`: `emerald` (success), `teal`, `amber` (warning), `rose` (danger), `cyan` (info), `indigo`, `purple`, `slate`.
- `theme`: `light` (soft pastel untuk card/tabel), `dark` (translucent glow untuk hero/dark banner).
- `size`: `xs` (10.5px untuk tabel/row), `sm` (11px default), `md` (12px hero banner).
- `pulse`: `true` (animasi ping pendar halus), `false` (titik solid statis).
- `dot`: `true` (tampilkan dot), `false` (tanpa dot / icon mode).
- `uppercase`: `false` (default: mempertahankan case bawaan), `true` (UPPERCASE).

---

### C. Solusi 2: Standar HTML Murni (Jika Komponen Tidak Digunakan)
Jika karena alasan teknis khusus harus menuliskan markup HTML murni di Blade:
1. Container badge **WAJIB** memiliki: `display: inline-flex; align-items: center; justify-content: center; line-height: 1; vertical-align: middle; gap: 5px;`.
2. Titik dot **WAJIB** memiliki: `flex-shrink: 0; align-self: center; margin: 0;`.
3. Teks label **WAJIB** dibungkus span dengan `line-height: 1; align-self: center;`.

```html
<!-- Golden Standard Pure HTML Badge with Dot -->
<span class="badge rounded-pill bg-success-dim text-success px-2.5 py-1 fs-11px fw-bold d-inline-flex align-items-center gap-1.5"
      style="line-height: 1; vertical-align: middle;">
    <span class="dot dot-success flex-shrink-0 align-self-center" style="margin: 0; top: 0;"></span>
    <span class="align-self-center" style="line-height: 1;">Berhasil</span>
</span>
```

---

### D. Automated Checklist Verifikasi Sebelum Menyerahkan Kode
1. [ ] Apakah badge ber-dot menggunakan `<x-custom.badge.live-status>` atau menyertakan `d-inline-flex align-items-center gap-1.5`?
2. [ ] Apakah titik dot berada persis di tengah garis tinggi huruf (*mathematical vertical center*)?
3. [ ] Apakah jarak antara dot dan teks teratur rapi via CSS `gap` (bukan spasi ketikan mentah)?
4. [ ] Apakah tidak ada konflik spesifisitas `!important` warna latar vs teks (seperti DashLite `.bg-teal`)?
5. [ ] Apakah tidak ada badge kustom di `app.css` yang kalah oleh `.badge { color: #fff }` dari `vendor.css`?

---

## 6. Standar Wajib: Anti-Invisible Badge & Proteksi Cascade `app.css` vs `vendor.css`

> [!CAUTION]
> **ROOT CAUSE BUG TEKS PUTIH DI ATAS BADGE PUTIH (WAJIB DIPATUHI SEMUA AI AGENT)**:
> Pada `resources/views/layouts/base.blade.php`, bundel CSS dimuat berurutan:
> `@vite(['resources/css/app.css', 'resources/css/vendor.css', 'resources/js/app.js'])`
> Artinya, **`vendor.css`** (berisi Bootstrap 5 `style.css` + `dashlite.css`) dimuat **SETELAH `app.css`**.
> Di `style.css`, Bootstrap mendefinisikan `.badge { --bs-badge-color: #fff; color: var(--bs-badge-color); }`.
> Jika sebuah class badge lunak kustom (contoh: `.xyz-badge-soft { background: #f1f5f9; color: #475569; }`) didefinisikan di `app.css` atau modul CSS yang di-import di `app.css` dengan spesifisitas 1-class `(0,1,0)` tanpa `!important`, maka `.badge { color: #fff }` dari `vendor.css` **PASTI MENANG** dan membuat teks badge menjadi **putih di atas background putih/terang (tidak terbaca)**.

### A. Larangan Keras
- ❌ **DILARANG** membuat class badge kustom di `app.css` / `resources/css/components/*.css` dengan selector tunggal (`.foo-badge-soft { color: ... }`) tanpa compound selector `.badge.foo-badge-soft`, tanpa `--bs-badge-color`, dan tanpa `!important`.
- ❌ **DILARANG** memasang `<span class="badge ...">` berlatar terang/pastel (`#f1f5f9`, `#f8fafc`, `bg-light`, `bg-*-dim`) tanpa jaminan warna teks gelap kontras tinggi (WCAG AA `>= 4.5:1`) di Light Mode maupun warna teks terang kontras tinggi di Dark Mode (5 Quad-Ancestor Selectors).

### B. Pola Baku yang Wajib Digunakan
1. **Opsi 1 (Utama)**: Gunakan komponen reusable `<x-custom.badge.live-status>` untuk badge status/label (sudah menjamin kontras Light & Dark Mode).
2. **Opsi 2 (Badge Kustom di `resources/css/components/*.css`)**: Wajib menggunakan compound selector `.badge.<nama-class>` + `--bs-badge-color` + `!important` pada `background-color`, `color`, dan `border-color`, lengkap dengan 5 Quad-Ancestor Selectors untuk Dark Mode:
```css
/* Light Mode — Wajib compound .badge.* + --bs-badge-color + !important */
.xyz-badge-soft,
.badge.xyz-badge-soft {
    --bs-badge-color: #334155;
    background-color: #e2e8f0 !important;
    color: #334155 !important;
    border: 1px solid #cbd5e1 !important;
    font-weight: 600;
}

/* Dark Mode — Wajib 5 Quad-Ancestor Selectors */
.dark-mode .badge.xyz-badge-soft,
[data-theme="dark"] .badge.xyz-badge-soft,
[data-bs-theme="dark"] .badge.xyz-badge-soft,
html.dark-mode .badge.xyz-badge-soft,
body.dark-mode .badge.xyz-badge-soft {
    --bs-badge-color: #e2e8f0;
    background-color: #1e293b !important;
    color: #e2e8f0 !important;
    border-color: #334155 !important;
}
```
