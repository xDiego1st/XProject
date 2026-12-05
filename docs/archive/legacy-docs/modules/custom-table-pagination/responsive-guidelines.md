# Panduan Responsive Design Custom Table Pagination SIDAK

Komponen Custom Table Pagination dirancang dengan prinsip **Mobile-First** untuk memastikan seluruh fitur dapat digunakan dengan mudah dari smartphone berlayar sempit (320px) hingga layar desktop lebar (1920px+).

---

## 1. Spesifikasi Perangkat & Breakpoint

| Viewport | Lebar Layar | Layout Pagination | Karakteristik Navigasi | Area Sentuh |
|---|---|---|---|---|
| **Mobile Compact** | `< 576px` (320px, 360px, 375px, 390px, 414px) | 3-Baris Vertikal Terstruktur | Tombol Sentuh Penuh "Sebelumnya" & "Selanjutnya" mengapit badge halaman aktif | Minimal **44 × 44 px** |
| **Tablet** | `576px – 767px` | Flex Baris Horizontal (Auto-wrap) | Numbered pages ringkas dengan ellipsis | Minimal **34 × 34 px** |
| **Desktop Standar** | `768px – 1024px` | Flex 3-Area (Kiri, Tengah, Kanan) | First, Prev, Numbered, Next, Last, Jump to Page, Selector Per Page | **34 × 34 px** |
| **Desktop Lebar** | `> 1024px` | Flex 3-Area Luas | Lengkap dengan indikator rentang data detail | **34 × 34 px** |

---

## 2. Struktur Tampilan Mobile (`< 576px`)

```text
+-------------------------------------------------------+
|        Menampilkan 1–10 dari 2.485 data [Spinner]     |
+-------------------------------------------------------+
| [ ‹ Sebelumnya ]   Hal. 1 / 249   [ Selanjutnya › ]   |
+-------------------------------------------------------+
| Tampilkan: [ 10 ▼ ] data            Ke: [ 15 ] [Go]  |
+-------------------------------------------------------+
```

### Keunggulan Layout Mobile:
1. **Zero Horizontal Overflow**: Tidak ada elemen yang memaksa lebar tabel melebar ke samping di perangkat seluler.
2. **Akurasi Sentuhan Jari (Ergonomi)**: Tombol "Sebelumnya" dan "Selanjutnya" memiliki tinggi minimal 44px dengan teks yang jelas, meminimalkan salah sentuh (*fat finger*).
3. **Informasi Tidak Hilang**: Rentang record dan total data tetap tampil lengkap di baris atas.
4. **Selector Per Page Tetap Tersedia**: Pengguna seluler tetap dapat mengubah ukuran data per halaman.

---

## 3. Struktur Tampilan Desktop (`>= 576px`)

```text
+--------------------------------------------------------------------------------------------------------------------+
| Menampilkan 1–10 dari 2.485 data (Hal. 1 / 249)  |  «  ‹  1  2  3  ...  25  ›  »  |  Ke hal: [ 15 ] [Go]  Tampilkan: [10 ▼] data |
+--------------------------------------------------------------------------------------------------------------------+
```

### Keunggulan Layout Desktop:
1. **Navigasi Cepat**: Tersedia tombol langsung ke Halaman Pertama (`«`) dan Halaman Terakhir (`»`).
2. **Dynamic Window**: Menggunakan 1–2 tautan di sekitar halaman aktif dengan pemisah ellipsis (`...`).
3. **Jump to Page**: Pengguna dapat mengetik nomor halaman dan menekan tombol `Enter` untuk navigasi instan ke halaman manapun.
