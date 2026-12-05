---
name: table-dropdown-menu
description: "Prevents DashLite admin table action dropdown menus from clipping, stacking behind lower rows, or cutting off on short tables."
---

# Admin Table Dropdown Action Menu Behavior Rule

Dokumen ini merupakan **ATURAN BAKU (MANDATORY STANDARD)** untuk seluruh antarmuka tabel dan daftar data (*table & list views*) di panel admin **SELARAS Pekanbaru** (termasuk DashLite `.nk-tb-list`, Bootstrap `.table-responsive`, dan tabel dinamis lainnya).

Setiap agent AI atau developer yang membuat, memodifikasi, atau memodernisasi tabel WAJIB mematuhi spesifikasi di bawah ini agar dropdown tombol aksi **TIDAK PERNAH TENGGELAM** (*never clipped, hidden, or buried behind rows*).

---

## 1. Masalah & Gejala "Dropdown Tenggelam"

Pada antarmuka tabel web (terutama DashLite dan Bootstrap 5), dropdown menu aksi sering mengalami kecacatan visual berupa:
1. **Terpotong Batas Container (*Container Clipping*)**: Dropdown menu terpotong separuh di tepi bawah tabel atau memicu *vertical scrollbar* sempit di dalam kartu sehingga tombol "Edit" atau "Hapus" tidak terlihat.
2. **Tertimpa Baris di Bawahnya (*Row Stacking Context Trap*)**: Baris berikutnya (row 2, row 3) menimpa dropdown yang dibuka dari row 1 karena urutan rendering DOM atau `position: relative` pada sel `.nk-tb-col`.
3. **Tenggelam pada Tabel Pendek (*Short Table Cut-Off*)**: Ketika tabel hanya berisi 1–2 baris data, dropdown menu yang panjang (>250px) tertelan oleh batas `.card-inner` / `.table-responsive`.
4. **Typo Tag HTML**: Penulisan kelas `<div class="drodown">` (kurang huruf `p`) warisan template lama yang kehilangan styling dasar Bootstrap.

---

## 2. Struktur Standar Penulisan HTML (The Golden Markup)

### A. Format Baku Tombol Aksi Tabel
Setiap kolom aksi di dalam baris tabel WAJIB mengikuti struktur berikut:

```blade
<div class="nk-tb-col nk-tb-col-tools" @click.stop>
    <ul class="nk-tb-actions gx-1">
        <li>
            <div class="dropdown">
                <a href="#" class="dropdown-toggle btn btn-icon btn-trigger" data-bs-toggle="dropdown">
                    <em class="icon ni ni-more-h"></em>
                </a>
                <div class="dropdown-menu dropdown-menu-end">
                    <ul class="link-list-opt no-bdr">
                        <li><a href="#"><em class="icon ni ni-eye"></em><span>Detail</span></a></li>
                        <li><a href="#"><em class="icon ni ni-edit"></em><span>Edit</span></a></li>
                        <li class="divider"></li>
                        <li><a href="#" class="text-danger"><em class="icon ni ni-trash"></em><span>Hapus</span></a></li>
                    </ul>
                </div>
            </div>
        </li>
    </ul>
</div>
```

### B. Larangan Keras (Strict Prohibitions)
- ❌ **DILARANG** menulis `<div class="drodown">`. Selalu gunakan `<div class="dropdown">`.
- ❌ **DILARANG** memberikan inline style `overflow: hidden` pada `tr`, `.nk-tb-item`, `.nk-tb-col`, atau `.nk-tb-col-tools`.
- ❌ **DILARANG** menggunakan `data-bs-display="static"` pada dropdown tabel karena akan mematikan engine kalkulasi posisi Popper.

---

## 3. Arsitektur Engine Anti-Tenggelam (Global Architecture)

Sistem telah dilengkapi dengan 3 lapisan proteksi global di `public/assets/js/custom/custom-scripts.js` dan `resources/css/custom.css`:

### Lapisan 1: Popper `strategy: 'fixed'` & Viewport Boundary (JavaScript Engine)
Dropdown tabel secara otomatis di-intercept oleh prototype patch Bootstrap 5:
- **`strategy: 'fixed'`**: Elemen `.dropdown-menu` menggunakan posisi fixed terhadap viewport (bukan kontainer lokal). Hal ini membuat dropdown kebal 100% terhadap `overflow-x: auto` dan `overflow: hidden` dari `.table-responsive`, `.card-inner`, maupun `.card`.
- **`boundary: 'viewport'`**: Popper menghitung ruang bebas berdasarkan layar penuh peramban, dan otomatis membalik ke atas (*flip*) jika posisi baris berada di dekat dasar layar.
- **Scroll Repositioning Tracker**: Saat pengguna melakukan scroll pada layar atau di dalam tabel horizontal, posisi dropdown di-update secara presisi dalam fase tangkap (*capture event phase*).

### Lapisan 2: Row & Cell Stacking Elevation (Z-Index Hierarchy)
Saat dropdown dibuka, sistem secara otomatis memberikan kelas elevasi:
```css
/* Elevasi baris dan kolom aktif */
.nk-tb-item.dropdown-open-row,
.nk-tb-item:has(.dropdown-menu.show),
tr.dropdown-open-row,
tr:has(.dropdown-menu.show) {
    position: relative !important;
    z-index: 1050 !important;
}

.nk-tb-col.dropdown-open-col,
.nk-tb-col:has(.dropdown-menu.show),
td.dropdown-open-col,
td:has(.dropdown-menu.show) {
    position: relative !important;
    z-index: 1051 !important;
}

/* Dropdown menu di dalam tabel selalu di lapisan teratas */
.table-responsive .dropdown-menu,
.nk-tb-list .dropdown-menu,
.nk-tb-col .dropdown-menu,
.nk-tb-actions .dropdown-menu,
.table .dropdown-menu,
.card-inner .dropdown-menu {
    z-index: 1065 !important;
    box-shadow: 0 10px 30px -5px rgba(15, 23, 42, 0.22), 0 4px 12px rgba(15, 23, 42, 0.08) !important;
}
```

### Lapisan 3: Desktop Overflow Relief
Di layar desktop (`min-width: 992px`):
`.card-inner:has(> .nk-tb-list:not(.nk-tb-scrollable))` memiliki `overflow: visible !important;` sehingga container tidak mengunci dropdown ke dalam kotak batas buatan.

---

## 4. Checklist Validasi Bagi Agent & Developer

Sebelum menyelesaikan tugas atau PR yang melibatkan tabel admin, lakukan verifikasi:
1. [ ] Apakah semua tombol aksi menggunakan pembungkus `<div class="dropdown">` (bukan `drodown`)?
2. [ ] Apakah tombol aksi pada **baris pertama** tabel terbuka ke bawah tanpa tertimpa baris kedua?
3. [ ] Apakah tombol aksi pada **baris terakhir** tabel otomatis terbuka ke atas (*flip upward*) tanpa terpotong batas bawah kartu?
4. [ ] Apakah menu aksi pada tabel yang **hanya berisi 1 baris** dapat menampilkan seluruh opsi (termasuk opsi Hapus di paling bawah)?
5. [ ] Apakah menu aksi tetap rapi dan tidak memicu scrollbar vertikal di dalam kartu pada resolusi desktop maupun layar seluler?
