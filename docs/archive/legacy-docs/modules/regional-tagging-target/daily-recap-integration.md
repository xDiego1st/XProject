# Daily Recap Web Integration & Drilldown Modal

Dokumen ini menjelaskan integrasi target tagging RW dengan halaman **Rekap Harian** (`PageRekapHarian.php` dan `page-rekap-harian.blade.php`), termasuk struktur tabel, kartu metrik, dan modal drilldown kinerja petugas.

---

## 1. Struktur Kolom Tabel Rekap Harian

Halaman Rekap Harian (`/rekap/harian`) telah diperbarui dengan kolom-kolom performa target dinamis:

1. **Hari / Tanggal & Status Kalender**:
   - Menampilkan nama hari (Indonesia locale, e.g. *Jum'at*) dan tanggal lengkap (*20 November 2026*).
   - Menampilkan badge indikator kalender kerja jika tanggal tersebut merupakan hari libur: `<span class="badge bg-warning-dim">Libur</span>`.
2. **Rencana Target**:
   - Menampilkan total target RW terakumulasi untuk seluruh surveyor aktif dalam cakupan wilayah aktor:
     $$\sum_{u \in \text{ActorsSurveyors}} T_{\text{harian}}(u, d)$$
   - Menampilkan jumlah RW yang telah dikonfigurasi targetnya.
3. **Realisasi (Tagging)**:
   - Badge outline primary dengan angka realisasi tagging yang terkumpul pada hari tersebut.
4. **Pencapaian & Sisa Target**:
   - Menampilkan persentase pencapaian numerik (e.g. `92.5%`) berwarna hijau jika tercapai atau oranye/merah jika belum.
   - Sisa target yang belum terselesaikan (`Sisa: 45`).
   - Progress bar horizontal yang mencerminkan capaian visual.
5. **Status Pencapaian**:
   - Badge berpusat kanonikal `<x-custom.badge.live-status>`:
     - `Tercapai` (Dot hijau)
     - `Belum Tercapai` (Dot merah)
     - `Libur` (Dot biru info)
     - `Belum Diatur` (Light)
6. **Data Kependudukan**:
   - Menampilkan jumlah KK dan NIK yang terdata.
7. **Aksi**:
   - **Tombol Rincian Petugas** (Ikon mata): Membuka Modal Drilldown Kinerja Petugas untuk tanggal tersebut secara instan di browser.
   - **Dropdown Export**: Unduh laporan dalam format Excel Lengkap, Excel Compact, atau PDF Compact.

---

## 2. Modal Drilldown Kinerja Petugas (`#detailSurveyorModal`)

Pengguna tidak perlu mengunduh file Excel hanya untuk mengetahui siapa petugas yang mencapai target dan siapa yang belum pada hari tertentu. Fitur drilldown modal menyediakan:

1. **Header Eksekutif**:
   - Judul modal: *Rincian Kinerja Petugas & Target RW*.
   - Subtitle: Tanggal terpilih (e.g. *Jum'at, 20 November 2026*).
   - Tombol shortcut langsung *Export Excel* untuk tanggal tersebut.
2. **4 Ringkasan Kartu Metrik**:
   - **Rencana Target RW**: Total target akumulatif seluruh surveyor.
   - **Realisasi Tagging**: Total tagging, total KK, dan total NIK.
   - **Pencapaian Target**: Persentase agregat & progress bar visual.
   - **Status Surveyor**: Jumlah petugas yang berhasil mencapai target vs total petugas (e.g. *28 / 32 Petugas Tercapai*).
3. **Filter Pencarian Real-Time**:
   - Input pencarian interaktif untuk menyaring berdasarkan nama petugas, asal OPD, kecamatan, kelurahan, nomor RW, atau status pencapaian.
4. **Tabel Rincian Petugas**:
   - Kolom No, Nama Petugas & Asal OPD, Penempatan (Kecamatan, Kelurahan, RW), Target RW (tagging/hari), Tagging Hari Ini, Sisa Target, % Pencapaian, Status Badge, dan KK/NIK.

---

## 3. Kompatibilitas Dual-Theme (Dark & Light Mode)

Sesuai aturan baku SIDAK Quad-Ancestor:
- Modal, header, footer, background kartu, dan baris tabel didukung oleh selector 5-level:
  `.dark-mode`, `[data-theme="dark"]`, `[data-bs-theme="dark"]`, `html.dark-mode`, `body.dark-mode`.
- Tidak ada kebocoran warna terang atau kontras teks yang rusak saat berpindah tema.

---

## 4. Canonical Custom Pagination

Pagination pada halaman Rekap Harian diimplementasikan menggunakan Custom Table Pagination System SIDAK kanonikal:
```blade
<div class="card-inner py-3">
    <x-custom.table.pagination :paginator="$data" />
</div>
```
Menghilangkan risiko render SVG raksasa dan menjaga konsistensi UI di seluruh sistem.
