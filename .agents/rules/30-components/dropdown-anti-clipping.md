---
name: dropdown-anti-clipping
description: "Mandatory standard preventing dropdown menus across cards, tables, hero headers, toolbars, and mobile sheets from clipping, getting submerged behind subsequent siblings, or being cut off by overflow: hidden."
---

# Universal Dropdown Anti-Clipping, Stacking Context & Overflow Safety Rule

Dokumen ini merupakan **ATURAN MUTLAK (MANDATORY STANDARD)** bagi seluruh Agent AI dan developer yang mengembangkan, merancang, atau memodifikasi antarmuka di **SELARAS Pekanbaru** (panel Admin DashLite/Trezo, formulir dinamis, lembar kerja operator mobile, kartu hero/header, dan tabel).

Aturan ini dibuat khusus untuk menjamin tombol menu dropdown (misalnya tombol opsi titik 3 `ni-more-v`, menu aksi SPK, rute peta, dll) **TIDAK PERNAH TENGGELAM, TERPOTONG, ATAU TERTELAN** (*never clipped, hidden, or buried behind rows/cards*).

---

## 1. Anatomi Kesalahan & Gejala "Dropdown Tenggelam"

Dropdown menu sering mengalami kecacatan visual berupa:
1. **Terpotong Batas Container (*Container Clipping*)**:
   - Penyebab utama: Container induk (`.card`, `.nk-block-head`, `.header-card`, hero banner, atau `.card-inner`) dipasangi kelas `overflow-hidden` atau CSS `overflow: hidden`.
   - Akibat: Menu dropdown yang memanjang ke bawah (>200px) langsung terpotong tepi bawah kartu sehingga item menu di bawahnya hilang/tidak terlihat.
2. **Tertimpa Elemen/Peta di Bawahnya (*Stacking Context & Z-Index Trap*)**:
   - Penyebab: Kartu atau header yang menampung dropdown tidak memiliki `z-index` eksplisit. Elemen berikutnya di DOM (baris `<div class="row">`, kartu formulir, atau container peta Leaflet/MapLibre GL yang memiliki `z-index: 400`) otomatis merender di atas dropdown.
   - Akibat: Sebagian menu dropdown tertimbun di bawah peta atau kartu di bawahnya ("tenggelam").
3. **Popper Collision pada Mobile / Card Header**:
   - Pada kartu navigasi atau header dekat tepi atas layar seluler, kalkulasi dinamis Popper seringkali salah mengira batas viewport sehingga menu melompat ke posisi aneh atau gagal merender di luar kartu.
4. **Typo Tag HTML**:
   - Penulisan kelas `<div class="drodown">` (kurang huruf `p`) warisan template lama yang kehilangan styling dasar Bootstrap.

---

## 2. Lima Peraturan Emas Anti-Tenggelam (The 5 Golden Commandments)

Setiap kali membuat atau memodifikasi komponen kartu (*card*), header, atau toolbar yang memiliki `<div class="dropdown">`:

### 1. DILARANG KERAS Memasang `overflow-hidden` pada Kartu Penampung Dropdown
❌ **SALAH:**
```blade
<div class="card rounded-4 mb-4 overflow-hidden position-relative" style="background: ...">
    <!-- Di dalamnya ada tombol dropdown titik 3 -->
</div>
```
✅ **BENAR:**
```blade
<div class="card border-0 shadow-sm rounded-4 mb-4 position-relative"
    style="background: ...; overflow: visible !important; z-index: 1050;">
    <!-- Di dalamnya ada tombol dropdown titik 3 -->
</div>
```
> **Catatan Teknis:** Sudut membulat (*border radius* seperti `rounded-4` atau `rounded-3`) pada `.card` Bootstrap sudah merender sudut membulat secara sempurna melalui CSS border tanpa membutuhkan `overflow: hidden`. Jangan pernah mengorbankan fungsionalitas dropdown demi kelas `overflow-hidden` yang tidak perlu.

### 2. Elevasi Stacking Context (`z-index: 1050`)
Kartu atau header yang menampung dropdown WAJIB memiliki `position: relative` dan `z-index: 1050` (atau lebih tinggi daripada layer peta Leaflet/MapLibre yang berada pada `z-index: 400`).

### 3. Penulisan Baku Tombol Dropdown Header / Kartu
Gunakan format standar berikut untuk dropdown pada header kartu, lembar kerja mobile, atau toolbar:
```blade
<div class="dropdown d-inline-block position-relative">
    <button type="button"
        class="btn btn-sm btn-light text-dark rounded-circle shadow-sm d-inline-flex align-items-center justify-content-center border"
        style="width: 38px; height: 38px; background: #ffffff; cursor: pointer;"
        data-bs-toggle="dropdown"
        data-bs-display="static"
        aria-expanded="false"
        data-bs-auto-close="true"
        title="Opsi & Dokumen Lainnya">
        <em class="icon ni ni-more-v" style="font-size: 17px; font-weight: bold; color: #1e293b;"></em>
    </button>
    <ul class="dropdown-menu dropdown-menu-end border-0 shadow-xl rounded-3 py-1.5"
        style="min-width: 220px; z-index: 1065;">
        <li><a class="dropdown-item py-2 px-3 text-dark" href="#">...</a></li>
    </ul>
</div>
```

### 4. Gunakan `data-bs-display="static"` untuk Header Card Dropdowns
Pada kartu header atau navigation banner, tambahkan atribut `data-bs-display="static"` bersama dengan `dropdown-menu-end`. Ini menginstruksikan Bootstrap untuk mengunci posisi dropdown tepat di bawah tombol menggunakan kalkulasi CSS native (`top: 100%; right: 0;`), mencegah *glitch* Popper yang sering melompat atau tertutup pada layar *mobile*.

### 5. Perlindungan Global CSS & JS (Self-Healing Net)
Proyek SELARAS memiliki proteksi global di `resources/css/custom.css` dan `public/assets/js/custom/custom-scripts.js`:
- `.card:has(.dropdown-menu.show)` dan `.card.dropdown-open-card` secara otomatis mendapatkan `overflow: visible !important;` dan `z-index: 1050 !important;`.
- Jangan pernah mem-bypass atau menghapus selector pelindung ini.

---

## 3. Checklist Validasi Wajib Sebelum Menyelesaikan Tugas (Pre-Completion Checklist)

Sebelum menandai tugas selesai atau menjawab pengguna:
1. [ ] **Periksa Kartu Induk**: Apakah kartu induk memiliki kelas `overflow-hidden` atau `style="overflow: hidden"`? Jika ya, **HAPUS** atau ganti menjadi `overflow: visible !important;`.
2. [ ] **Periksa Elemen di Bawahnya**: Apakah ada peta (Leaflet / MapLibre) atau kartu lain di bawahnya? Pastikan kartu induk dropdown memiliki `z-index: 1050;` agar dropdown mengapung di atas peta.
3. [ ] **Periksa Ejaan**: Pastikan pembungkusnya adalah `<div class="dropdown">` (bukan `drodown`).
4. [ ] **Periksa Z-Index Menu**: Pastikan menu memiliki `z-index: 1065;`.
5. [ ] **Uji Tampilan Mobile**: Pastikan menu dropdown terbuka penuh, tidak memotong layar, dan semua opsi (terutama opsi paling bawah) dapat diklik dengan mudah tanpa terpotong.
