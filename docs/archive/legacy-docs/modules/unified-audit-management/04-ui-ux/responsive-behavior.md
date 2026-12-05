# Responsive Behavior & Mobile Optimization

> **Modul**: Unified Audit & User Activity Management  
> **Prinsip**: Mobile-First Readability, Zero-Wrapping Tabs, Touch-Friendly Targets  

---

## 1. Prioritas Tampilan Kolom Tabel Responsif (Column Collapsing Strategy)

Pada layar kecil (smartphone & tablet potret), ruang horizontal sangat terbatas. Tabel audit menerapkan aturan prioritas kolom:

| Kolom Tabel | Prioritas Tampilan Desktop ($> 1200\text{ px}$) | Prioritas Tablet ($768 - 1199\text{ px}$) | Prioritas Mobile ($< 768\text{ px}$) | Penanganan Mobile |
|---|:---:|:---:|:---:|---|
| **No** | Wajib | Wajib | Sembunyi | Nomor urut disembunyikan untuk menghemat ruang |
| **Waktu & IP** | Wajib | Wajib | Wajib (Kompak) | Ditampilkan bertumpuk: Waktu di atas, IP font kecil monospace |
| **Aktor & Peran** | Wajib | Wajib | Wajib | Avatar inisial lingkaran + Nama tebal |
| **Modul & Kategori** | Wajib | Wajib | Sembunyi | Dipindahkan ke dalam baris detail atau badge kecil |
| **Tindakan & Target**| Wajib | Wajib | Wajib | Teks dibatasi maksimal 2 baris (`line-clamp-2`) |
| **Status & Risiko** | Wajib | Kompak | Ikon Saja | Badge ringkas |
| **Tombol Aksi** | Wajib | Wajib | Wajib | Tombol lingkaran tap target minimal $44 \times 44\text{ px}$ |

---

## 2. Standar Navigasi Tab Bergulir (Zero-Wrapping Standard)

Sesuai aturan AGENTS.md:
- Setiap baris tab / switch navigasi horizontal di seluruh aplikasi **WAJIB bersifat horizontal scrollable tanpa line-wrapping**:
  ```css
  .sec-nav-pills {
      display: flex;
      flex-wrap: nowrap !important;
      white-space: nowrap !important;
      overflow-x: auto;
      scrollbar-width: none;
      -webkit-overflow-scrolling: touch;
  }
  .sec-tab-btn {
      flex-shrink: 0 !important;
      white-space: nowrap !important;
  }
  ```
- Dilengkapi tombol geser kiri (`tab-scroll-prev`) dan tombol geser kanan (`tab-scroll-next`) yang secara otomatis bersembunyi jika seluruh tab muat di layar, dan otomatis aktif saat terjadi overflow.

---

## 3. Ukuran Sentuh Minimal (Touch Target Sizing)

Untuk mencegah salah klik (*fat-finger errors*) pada operator yang menggunakan smartphone:
- Seluruh tombol aksi, tombol filter, dan pagination memiliki ukuran area sentuh minimal **$44 \times 44\text{ piksel}$** sesuai panduan WCAG 2.1.
- Jarak antar tombol minimal $8\text{ px}$ (`gap-2`).

---

## 4. Modal Layar Penuh pada Ponsel (Mobile Fullscreen Modal)

Pada layar dengan lebar di bawah $576\text{ px}$ (`xs`):
- Modal detail aktivitas otomatis berubah menjadi **Full-screen Bottom Sheet** (`modal-fullscreen-sm-down`).
- Header modal menetap di bagian atas (*sticky header*).
- Tombol tutup mudah dijangkau oleh ibu jari di bagian bawah layar (*sticky footer*).
