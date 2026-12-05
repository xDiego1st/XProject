# Konsep Desain: Modern Colorful Government Super App Dashboard

## 1. Filosofi & Karakteristik Desain
Redesign antarmuka Dashboard SIDAK mengadopsi standar **Modern Colorful Government Super App**, yaitu perpaduan antara kejelasan data birokrasi pemerintahan dengan estetika antarmuka modern yang ramah pengguna.

Karakteristik utama:
1. **Hierarki Visual Jelas**: Tipografi tegas dengan angka statistik besar (*bold metric typography*) yang langsung terbaca dalam 3 detik pertama.
2. **Color Palette Fungsional**: Setiap indikator statistik memiliki tema warna unik yang mencerminkan urgensi dan status tahapan verifikasi data.
3. **Interaktivitas Terpandu**: Setiap kartu statistik dilengkapi tombol eksplisit **"Lihat Data →"** yang memberikan petunjuk aksi jelas bagi pengguna.
4. **Dual-Theme Parity**: Tampilan light mode dan dark mode dirancang secara setara dengan kontras warna yang nyaman untuk mata (tidak bocor putih atau silau di malam hari).

---

## 2. Palet Warna Kartu Statistik (8 Kategori)

| No | Kategori | Warna Aksen | Hex Code | Ikon | Filosofi Warna |
|---|---|---|---|---|---|
| 1 | **Total Data Survei** | Royal Blue | `#2563EB` | `ni-layers` | Melambangkan basis data utama kota yang komprehensif |
| 2 | **Menunggu Verifikasi Kelurahan** | Warm Amber | `#D97706` | `ni-clock` | Melambangkan antrean kerja dan data yang memerlukan perhatian awal |
| 3 | **Terverifikasi Kelurahan** | Cyan / Sky | `#06B6D4` | `ni-check-round-cut` | Melambangkan progres kelancaran data yang bergerak ke tingkat berikutnya |
| 4 | **Terverifikasi Final (Kecamatan)** | Emerald Green | `#059669` | `ni-shield-check` | Melambangkan data final yang sah, tervalidasi, dan aman |
| 5 | **Data Survei Ditolak** | Rose Red | `#E11D48` | `ni-cross-circle` | Melambangkan peringatan penolakan untuk segera direvisi oleh surveyor |
| 6 | **Data Anomali Lapangan** | Violet Purple | `#8B5CF6` | `ni-alert-circle` | Melambangkan temuan spasial atau inkonsistensi kependudukan khusus |
| 7 | **Total Kartu Keluarga (KK)** | Deep Teal | `#0D9488` | `ni-home` | Melambangkan entitas rumah tangga dan pemukiman warga |
| 8 | **Total Anggota Warga** | Indigo | `#4F46E5` | `ni-users` | Melambangkan demografi kependudukan perorangan/jiwa |

---

## 3. Komponen Card Modern (`.dash-stat-card`)
- **Struktur**:
  - Top accent border (4px gradient) sesuai kategori.
  - Icon circular badge dengan background ber-opacity 10% dan teks berwarna identik.
  - Tag pill indikator tahapan (Total, Tahap 1, Tahap 2, Final, Revisi, Anomali, Entitas KK, Jiwa).
  - Judul metrik berukuran sedang (`13px text-soft`).
  - Angka metrik berukuran besar (`1.85rem fw-bold`) dengan pemisah ribuan standar Indonesia (`number_format(..., 0, ',', '.')`).
  - Deskripsi singkat fungsi data (`12px text-soft`).
  - Tombol aksi berlebar penuh: **Lihat Data →** (`.dash-stat-btn`).
- **Efek Hover**:
  - `transform: translateY(-4px)`
  - Bayangan dinamis: `box-shadow: 0 12px 24px -6px rgba(0,0,0,0.08)`
  - Transisi warna tombol menjadi solid dengan teks putih.
