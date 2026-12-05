# BAGIAN 2.2 — DATA PROFILING & ANALISIS KUALITAS DATA AKTUAL
## Laporan Profiling Mendalam 15 Dimensi pada Seluruh Dataset OPD & Kependudukan

> **Prinsip Profiling:** Read-only terhadap data sumber. Seluruh anomali format, inkonsistensi kategori, pergeseran kolom Excel, dan variasi tipe data didokumentasikan beserta mekanisme penanganan otomatisnya di dalam **Dynamic Analytics Engine**.

---

## 1. Matriks Ringkasan Data Profiling Lintas Dataset

| Dataset | Record | Field Schema | Field Kosong / Null | Nilai Unik (Identity) | Field Kategori (Dimensi) | Field Numerik (Metrik) | Field Tanggal (Temporal) | Field Wilayah | Sumber Geospasial | Skor Kualitas & Catatan |
|---|---:|---:|---|---|---|---|---|---|---|...|
| **#2 Bapenda WP & NOP** | 9.225 WP<br>(15.636 NOP) | 3 top + 35 nested | 0% pada NIK/NOP; `titik_koordinat` kosong pada 85,45% NOP | 9.225 NIK;<br>15.636 NOP | `status_sekarang` (`Lunas`, `Belum Bayar`, `Kurang Bayar`), `legacy_status` | `tagihan_sekarang`, `total_tunggakan`, `op_luas_bumi_sppt`, `op_luas_bng_sppt` | `tahun_sekarang`, `tgl_bayar_sekarang`, `jatuh_tempo` | `op_kecamatan`, `op_kelurahan`, `wp_kecamatan`, `wp_kelurahan` | **2.275 NOP** punya `titik_koordinat` & `geometry` + **9.224 WP** punya titik rumah survei | **96/100 (Sangat Baik)** — Data terstruktur dalam array JSON `response_payload.data[]` |
| **#17 Disnaker AK-1** | 2.616 | 17 | 0% SQL NULL, tapi ada `"'-"` (87) & `"null"` (28) | 2.616 NIK | `jenis_kelamin`, `pendidika_n`, `jurusan`, `status_perkawinan` | `umur` (disimpan sbg string angka) | `tgl_daftar` (string tanggal) | `kecamat_an` (12), `keluraha_n` (81), `kabupatenkota` | Relasi `persons` → `buildings` untuk **268** record matched | **92/100 (Baik)** — Nama field mengandung underscore akibat newline header Excel (`pendidika_n`, `kecamat_an`) |
| **#20 Dinkop UMKM Binaan** | 26.582 | 7 | `kelurahan` (0,47%), `lapangan_usaha` (7,25%), `alamat` (24,68%) | 26.582 NIK | `lapangan_usaha` (398 variasi teks) | Count record / Count distinct NIK | `observed_at` | `kecamatan` (15), `kelurahan` (2.874 variasi penulisan) | Relasi `persons` → `buildings` untuk **3.879** record matched | **85/100 (Baik)** — Perlu normalisasi `UPPER(TRIM())` karena perbedaan kapitalisasi (`Perdagangan` vs `PERDAGANGAN`) |
| **#22 Disperindag PKL Pasar** | 950 | 5 | `kolom_f` (100% kosong) | 950 NIK | `keterangan` (5 lokasi Pasar Pemko) | Count pedagang | `observed_at` | `keterangan` (Lokasi Pasar) + domisili via `persons` (122) | Relasi `persons` → `buildings` untuk **122** pedagang | **94/100 (Baik)** — Sangat bersih untuk pengelompokan per pasar |
| **#28 PUPR PBG SIP AMAN** | 757 | 27 | `nomor_sk_pbg` kosong pada 203 permohonan belum selesai | 757 NIK / `no_pendaftaran` | `jenis_permohonan`, `status_terakhir`, `fungsi_bangunan`, `status_bayar`, `mbr` | `nilai_retribusi_rp`, `luas_lantai_m2`, `luas_total_m2`, `jumlah_unit`, `jumlah_lantai` | `tgl_permohonan`, `tanggal_sppst`, `tanggal_terbit` | `kecamatan` (15), `kelurahan` | **100% (757 record)** memiliki `koordinat` bangunan langsung + 57 matched `persons` | **95/100 (Sangat Baik)** — `status_bayar` menyatukan status dan tanggal bayar (`SUDAH BAYAR (YYYY-MM-DD)`) |
| **#29 Dinkop Pelatihan UMKM** | 848 | 12 | `lp` (50,6% kosong), `nama_kegiatan` (50,6% kosong) | 848 NIK | `jenis_usaha`, `lp`, `status_perkawinan`, `nama_kegiatan...`, `barangjasa...` | Count peserta | `tanggal_pelaksanaan_kegiatan` | `kecamatan`, `kelurahan` | Relasi `persons` → `buildings` untuk **134** peserta | **72/100 (Perlu Filter/Cleansing)** — ~50% baris mengalami pergeseran kolom dari file Excel sumber |
| **#32 Dinkop Subsidi Bunga** | 157 | 14 | `kolom_l`..`kolom_o` (100% kosong) | 157 NIK | `sektor_usaha`, `jk_waktu` | `plafond`, `subsidi_bunga` | `tgl_akad` (serial Excel `46072`) | `kecamatan` | Relasi `persons` → `buildings` untuk **27** penerima | **74/100 (Perlu Filter/Cleansing)** — 83 dari 157 baris bergeser 1 kolom ke kiri pada Excel sumber |
| **#41 Disperindag CFD** | 294 | 4 | 0% kosong | 294 NIK | — | Count pedagang | `observed_at` | Domisili via relasi `persons` (44 matched) | Relasi `persons` → `buildings` untuk **44** pedagang | **88/100 (Baik)** — Atribut minimalis (Nama, NIK, Alamat) |
| **#42 Disperindag CND** | 386 | 3 | 0% kosong | 386 NIK | — | Count pedagang | `observed_at` | Domisili via relasi `persons` (41 matched) | Relasi `persons` → `buildings` untuk **41** pedagang | **88/100 (Baik)** — Atribut minimalis (Nama, NIK, Alamat) |

---

## 2. Profil Detail & Distribusi Nilai per Dataset

### 2.1 Dataset `#2` — Bapenda (`bapenda_wajib_pajak_nop`)
- **Total Wajib Pajak (Record Level):** `9.225` record (`9.224` berstatus `EXIST`, `1` berstatus `NOT_EXIST`).
- **Total Objek Pajak (Nested Array `response_payload.data[]` Level):** `15.636` NOP unik (rata-rata `1,69` NOP per Wajib Pajak).
- **Distribusi Status Pembayaran (`status_sekarang`):**
  - `Lunas`: **8.586** NOP (54,91%) — Nilai Tagihan Pokok Terbayar: **Rp 1.335.840.532**
  - `Belum Bayar`: **7.024** NOP (44,92%) — Nilai Tagihan Tahun Berjalan: **Rp 2.056.784.685** | Total Akumulasi Tunggakan: **Rp 16.423.239.083**
  - `Kurang Bayar`: **26** NOP (0,17%) — Nilai Tagihan: **Rp 11.372.007**
- **Distribusi Objek Pajak per Kecamatan (`op_kecamatan`):**
  1. `TUAH MADANI`: 4.611 NOP (2.637 Lunas, 1.972 Belum Bayar, 2 Kurang Bayar) — Tunggakan: **Rp 3,25 Miliar**
  2. `BINAWIDYA`: 2.982 NOP (1.830 Lunas, 1.147 Belum Bayar, 5 Kurang Bayar) — Tunggakan: **Rp 4,37 Miliar**
  3. `BUKIT RAYA`: 2.496 NOP (1.255 Lunas, 1.238 Belum Bayar, 3 Kurang Bayar) — Tunggakan: **Rp 2,81 Miliar**
  4. `MARPOYAN DAMAI`: 1.960 NOP (930 Lunas, 1.025 Belum Bayar, 5 Kurang Bayar) — Tunggakan: **Rp 2,00 Miliar**
  5. `TENAYAN RAYA`: 1.258 NOP (705 Lunas, 551 Belum Bayar, 2 Kurang Bayar) — Tunggakan: **Rp 1,45 Miliar**
  6. `KULIM`: 846 NOP (380 Lunas, 461 Belum Bayar, 5 Kurang Bayar) — Tunggakan: **Rp 525,66 Juta**
  7. `PAYUNG SEKAKI`: 413 NOP (219 Lunas, 193 Belum Bayar, 1 Kurang Bayar) — Tunggakan: **Rp 895,44 Juta**
  8. `RUMBAI TIMUR`: 253 NOP (166 Lunas, 87 Belum Bayar) — Tunggakan: **Rp 157,22 Juta**
  9. `RUMBAI`: 235 NOP (145 Lunas, 90 Belum Bayar) — Tunggakan: **Rp 630,19 Juta**
  10. `LIMA PULUH`: 208 NOP (119 Lunas, 87 Belum Bayar, 2 Kurang Bayar) — Tunggakan: **Rp 424,07 Juta**
  11. `SAIL`: 161 NOP (98 Lunas, 63 Belum Bayar) — Tunggakan: **Rp 290,90 Juta**
  12. `RUMBAI BARAT`: 93 NOP (42 Lunas, 51 Belum Bayar) — Tunggakan: **Rp 417,05 Juta**
  13. `SUKAJADI`: 55 NOP (23 Lunas, 32 Belum Bayar) — Tunggakan: **Rp 106,05 Juta**
  14. `SENAPELAN`: 34 NOP (20 Lunas, 14 Belum Bayar) — Tunggakan: **Rp 68,82 Juta**
  15. `PEKANBARU KOTA`: 31 NOP (17 Lunas, 13 Belum Bayar, 1 Kurang Bayar) — Tunggakan: **Rp 48,26 Juta**

---

### 2.2 Dataset `#17` — Disnaker (`disnaker_kartu_kuning_ak1`)
- **Total Pencari Kerja:** `2.616` orang.
- **Distribusi Jenis Kelamin (`jenis_kelamin`):**
  - `PEREMPUAN`: **1.474** (56,35%)
  - `LAKI-LAKI`: **1.142** (43,65%)
- **Distribusi Tingkat Pendidikan (`pendidika_n`):**
  - `S1`: **1.862** (71,18%) — *Temuan strategis: Mayoritas pencari kerja terdaftar adalah lulusan Sarjana (S1)*
  - `SMK`: **198** (7,57%)
  - `D3`: **155** (5,93%)
  - `SMA atau Sederajat`: **146** (5,58%)
  - `'-` (Tidak terisi di sumber): **87** (3,33%)
  - `D4`: **72** (2,75%)
  - `Profesi`: **40** (1,53%)
  - `S2`: **22** (0,84%)
  - `SMP atau Sederajat`: **18** (0,69%), `D1`: **8**, `SD atau Sederajat`: **4**, `D2`: **1**.
- **Distribusi Kecamatan (`kecamat_an`) — Top 5:**
  - `Tampan` *(nomenklatur lama pra-pemekaran Binawidya/Tuah Madani)*: **699** (26,72%)
  - `Marpoyan Damai`: **397** (15,18%)
  - `Bukit Raya`: **341** (13,04%)
  - `Tenayan Raya`: **281** (10,74%)
  - `Payung Sekaki`: **277** (10,59%)

---

### 2.3 Dataset `#20` — Dinas Koperasi & UMKM (`umkm_binaan_aktif`)
- **Total Pelaku UMKM Binaan:** `26.582` pelaku usaha.
- **Distribusi Kecamatan (`kecamatan`):**
  - `Bukit Raya`: **3.834** (14,42%)
  - `Payung Sekaki`: **3.680** (13,84%)
  - `Tampan` *(nomenklatur lama)*: **3.334** (12,54%)
  - `Tenayan Raya`: **3.269** (12,30%)
  - `Marpoyan Damai`: **3.109** (11,70%)
  - `Sukajadi`: **2.028** (7,63%)
  - `Rumbai Pesisir` *(nomenklatur lama)*: **1.886** (7,09%)
  - `Rumbai`: **1.664** (6,26%)
  - `Pekanbaru Kota`: **1.113** (4,19%)
  - `Senapelan`: **1.066** (4,01%)
  - `Lima Puluh`: **967** (3,64%)
  - `Sail`: **602** (2,26%)
  - `Kulim`: **16**, `Rumbai Timur`: **9**, `Tuah Madani`: **5**.
- **Distribusi Sektor / Lapangan Usaha (`lapangan_usaha` setelah normalisasi Case-Insensitive):**
  - `PERDAGANGAN`: **6.507** (`3.618` "Perdagangan" + `2.889` "PERDAGANGAN")
  - `MAKANAN & MINUMAN JADI / KULINER`: **8.056** gabungan (`2.284` "Olahan Makanan/Minuman" + `1.965` "KULINER" + `1.662` "Makanan jadi (siap konsumi)" + `1.603` "Makanan dan minuman jadi (siap konsumsi)" + `545` "Minuman jadi (siap konsumsi)")
  - `PERDAGANGAN, HOTEL DAN RESTORAN`: **2.316**
  - `JASA`: **1.692** (`1.172` "Jasa" + `520` "JASA")

---

### 2.4 Dataset `#28` — Dinas PUPR (`dinas_pupr_pbg_sip_aman`)
- **Total Permohonan PBG:** `757` permohonan (**100% memiliki titik koordinat GPS**).
- **Total Nilai Retribusi PBG:** **Rp 5.049.667.862** (dari 571 permohonan yang memiliki nilai retribusi > 0).
- **Distribusi Status Terakhir (`status_terakhir`):**
  - `Selesai` (SK PBG Terbit): **554** (73,18%)
  - `Dibatalkan`: **80** (10,57%)
  - `Catatan Perbaikan Berkas Persyaratan`: **78** (10,30%)
  - `Perbaikan Dokumen Teknis`: **22** (2,91%)
  - `Menunggu Pembayaran Retribusi`: **7** (0,92%)
  - `Tidak Aktif - Lewat Batas Pembayaran Retribusi`: **4** (0,53%)
  - `Catatan Perbaikan Kelengkapan Administrasi`: **4** (0,53%)
  - Lainnya (`Pengesahan PBG`, `Pemeriksaan Dokumen`, dll.): **8** (1,06%).
- **Distribusi Kecamatan Lokasi Bangunan (`kecamatan`):**
  - `Tuah Madani`: **130** (17,17%)
  - `Bukit Raya`: **114** (15,06%)
  - `Marpoyan Damai`: **106** (14,00%)
  - `Binawidya`: **103** (13,61%)
  - `Payung Sekaki`: **90** (11,89%)
  - `Tenayan Raya`: **63** (8,32%)
  - `Kulim`: **42** (5,55%)
  - `Sukajadi`: **31** (4,10%)
  - `Rumbai`: **22**, `Rumbai Timur`: **18**, `Pekanbaru Kota`: **9**, `Rumbai Barat`: **8**, `Sail`: **8**, `Lima Puluh`: **7**, `Senapelan`: **6**.

---

## 3. Daftar Anomali Kualitas Data & Mitigasi Engine Analitik

Berdasarkan instruksi Bagian 2.2 (*"Jangan mengubah data sumber saat melakukan profiling"*), seluruh anomali berikut **tidak diubah secara destruktif di tabel sumber**, melainkan ditangani secara cerdas oleh **Dynamic Analytics Engine**:

| No | Jenis Anomali yang Ditemukan | Dataset Terdampak | Detail Faktual | Penanganan di Dynamic Analytics Engine |
|---:|---|---|---|---|
| 1 | **Nested JSON Array (1-to-N di dalam 1 Record)** | `#2 Bapenda` | 1 baris `opd_dataset_records` mewakili 1 NIK Wajib Pajak, tetapi kolom `mapped_payload->'response_payload'->'data'` menyimpan array 1 s/d puluhan objek NOP PBB-P2 | Analytics Engine mendukung **JSON Array Unnest Mode (`json_array_path = response_payload.data`)** menggunakan `LATERAL jsonb_array_elements(...)` sehingga dapat menghitung `COUNT(nop)` maupun `SUM(total_tunggakan)` secara akurat di level SQL! |
| 2 | **Ketidakkonsistenan Kapitalisasi & Spasi Kategori** | `#20 UMKM Binaan`, `#32 Subsidi Bunga` | `"Perdagangan"` vs `"PERDAGANGAN"`, `"Tuah Madani"` vs `"Tuahmadani"` vs `"TUAH MADANI"` | Analytics Engine menyediakan opsi **Normalisasi Dimensi (`normalize_dimension = true`)** yang mengelompokkan dengan `UPPER(TRIM(...))` serta kamus pemetaan sinonim wilayah Pekanbaru. |
| 3 | **Nomenklatur Kecamatan Lama vs Baru (Pemekaran Wilayah)** | `#17 Disnaker`, `#20 UMKM Binaan`, `#29 Pelatihan`, `#32 Subsidi` | Data OPD masih memuat nama kecamatan pra-pemekaran: `"Tampan"` (sekarang `Binawidya` & `Tuah Madani`) dan `"Rumbai Pesisir"` (sekarang `Rumbai Timur`) | Analytics Engine menyediakan mode tampilan **"As-Is (Sesuai Data Sumber OPD)"** dengan badge keterangan *"(Nomenklatur Pra-Pemekaran)"* ATAU **"Resolusi via Domisili Survei (`persons`)"** untuk record yang `matched`. |
| 4 | **Angka & Tanggal Disimpan sebagai Tipe `string` di JSONB** | `#17 Disnaker` (`umur`), `#28 PUPR` (`nilai_retribusi_rp`, `luas_total_m2`), `#32 Subsidi` (`plafond`, `subsidi_bunga`) | Di `opd_dataset_fields`, kolom seperti `nilai_retribusi_rp` dan `plafond` bertipe `string` karena di-generate otomatis saat import Excel | Analytics Engine menggunakan **Safe Regex Numeric Cast** di PostgreSQL (`CASE WHEN val ~ '^-?[0-9]+(\.[0-9]+)?$' THEN val::numeric ELSE NULL END`) sehingga `SUM`, `AVG`, `MIN`, `MAX`, dan operator `>` / `<` tetap berjalan tanpa SQL error! |
| 5 | **Pergeseran Kolom Excel (Column Shift) pada Sebagian Baris** | `#29 Pelatihan UMKM` (~429 baris), `#32 Subsidi Bunga` (83 baris) | Pada `#32`, 83 baris memiliki nilai rupiah plafond di kolom `sektor_usaha` (`"15000000"`). Pada `#29`, ~429 baris memiliki tanggal di kolom `kecamatan` | **Rule Builder** mendukung filter validasi pola (misal `sektor_usaha NOT REGEXP '^[0-9]+$'` atau `plafond >= 1000000`), dan **AI Data Intelligence** otomatis mendeteksi & memberi peringatan (*Data Quality Warning*) pada indikator terkait. |
| 6 | **Format Tanggal Serial Excel (`46072`) & String Campuran** | `#32 Subsidi Bunga` (`tgl_akad`), `#28 PUPR` (`status_bayar = "SUDAH BAYAR (2026-06-17)"`) | `tgl_akad` berisi angka serial Excel (`46072`) atau teks `"12 Bulan"` (akibat column shift) | Analytics Engine dilengkapi fungsi konversi serial tanggal Excel (`1899-12-30 + interval 'N days'`) dan operator `STARTS_WITH` / `CONTAINS` (misal `status_bayar STARTS_WITH 'SUDAH BAYAR'`). |
