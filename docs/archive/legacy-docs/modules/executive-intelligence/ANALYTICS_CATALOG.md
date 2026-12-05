# BAGIAN 3 — ANALISIS POTENSI INFORMASI STRATEGIS UNTUK WALI KOTA
## Katalog Indikator Eksekutif, Analisis 12 Pertanyaan per Dataset & Insight Lintas-OPD

> **Prinsip Utama:** Seluruh katalog indikator di bawah ini **100% didasarkan pada field aktual yang ditemukan dari hasil audit database** (`DATASET_AUDIT.md` dan `DATA_PROFILING.md`). Dalam implementasinya, seluruh indikator ini disimpan sebagai **konfigurasi metadata dinamis** di database (`analytics_indicators` & `analytics_visualizations`) yang dapat diubah, ditambah, atau dinonaktifkan kapan saja oleh `SUPER-ADMIN` melalui **Analytics Studio**.

---

## 1. Katalog Indikator Eksekutif Berdasarkan Data Aktual

### 1.1 Kategori Indikator yang Didukung Data Aktual Saat Ini
1. **Indikator Kependudukan & Cakupan Survei (`Population Hub`):** `persons` (173.188 warga), `kks` (52.805 KK), `buildings` (71.424 bangunan).
2. **Indikator Perpajakan & Pendapatan Daerah (`Bapenda` — Dataset `#2`):** Wajib Pajak PBB-P2 (9.225 NIK), Objek Pajak (15.636 NOP), Tagihan Tahun Berjalan (Rp 3,40 Miliar), Tunggakan Akumulatif (Rp 17,45 Miliar).
3. **Indikator Infrastruktur & Perizinan Bangunan (`Dinas PUPR` — Dataset `#28`):** Permohonan PBG SIP AMAN (757 permohonan), Retribusi PBG (Rp 5,05 Miliar), Status SK PBG (554 terbit), Titik Geospasial Pembangunan Gedung Baru (757 koordinat).
4. **Indikator Ketenagakerjaan (`Disnaker` — Dataset `#17`):** Pencari Kerja Kartu Kuning/AK-1 (2.616 orang), struktur pendidikan pencaker (71,18% S1), struktur usia & gender.
5. **Indikator Ekonomi Kerakyatan, Koperasi & UMKM (`Dinas Koperasi & UMKM` — Dataset `#20`, `#29`, `#32`):** UMKM Binaan Aktif (26.582 pelaku), Peserta Pelatihan UMKM (848 peserta), Penerima Pinjaman Subsidi Bunga (157 penerima).
6. **Indikator Perdagangan & Sektor Informal (`Disperindag` — Dataset `#22`, `#41`, `#42`):** Pedagang Pasar Tradisional (950 pedagang di 5 pasar), Pedagang CFD (294), Pedagang CND (386).
7. **Indikator Sinergi Lintas-OPD (`Cross-Dataset Analytics`):** Cakupan pembinaan UMKM, kepatuhan pajak pelaku usaha/pemohon PBG, serta transisi pencari kerja ke wirausaha UMKM.

---

## 2. Analisis 12 Pertanyaan Strategis per Dataset Aktual

### 2.1 Dataset `#2` — Bapenda: `Identitas Wajib Pajak (NIK) disandingkan NOP PBB-P2`
1. **Informasi apa yang dapat ditampilkan?** Jumlah Wajib Pajak terhubung warga survei, jumlah objek pajak (NOP), komposisi status pembayaran (`Lunas`, `Belum Bayar`, `Kurang Bayar`), nilai tagihan PBB tahun berjalan, dan total akumulasi tunggakan per kecamatan objek pajak.
2. **Apa indikator paling penting?**
   - **Total Akumulasi Tunggakan PBB-P2** (`SUM(response_payload.data[].total_tunggakan)` = **Rp 17.453.056.891**).
   - **Rasio Kepatuhan Objek Pajak (NOP Lunas)** (`8.586 / 15.636` = **54,91%**).
3. **Apa yang dapat dihitung?** `COUNT DISTINCT extracted_nik_hash` (Wajib Pajak = 9.225), `COUNT(nop)` via JSON array unnest (15.636 NOP), `SUM(tagihan_sekarang)` (Rp 3,40 Miliar), `SUM(total_tunggakan)` (Rp 17,45 Miliar), `AVG(op_luas_bumi_sppt)` (504,11 m²), `AVG(op_luas_bng_sppt)` (57,13 m²).
4. **Apa yang dapat dibandingkan?** Nilai tagihan vs tunggakan antar-kecamatan (`Binawidya` Rp 4,37 Miliar tunggakan vs `Tuah Madani` Rp 3,25 Miliar vs `Bukit Raya` Rp 2,81 Miliar), serta jumlah NOP Lunas vs Belum Bayar per kecamatan.
5. **Apa yang dapat dikelompokkan?** Berdasarkan `status_sekarang`, `op_kecamatan`, `op_kelurahan`, `wp_kota` (Wajib Pajak domisili dalam vs luar kota), dan jumlah kepemilikan NOP per NIK (`1 NOP` vs `Multi-NOP`).
6. **Apa yang dapat dianalisis berdasarkan wilayah?** Konsentrasi tunggakan pajak tertinggi berada di 4 kecamatan berkembang pesat: **Binawidya (Rp 4,37 M)**, **Tuah Madani (Rp 3,25 M)**, **Bukit Raya (Rp 2,81 M)**, dan **Marpoyan Damai (Rp 2,00 M)** yang menyumbang **71,2%** dari total tunggakan.
7. **Apa yang dapat dianalisis berdasarkan waktu?** Tren pembayaran berdasarkan `tgl_bayar_sekarang` dan `tahun_sekarang`, serta struktur umur piutang pada `riwayat_tunggakan`.
8. **Apa yang dapat dihubungkan dengan dataset lain?**
   - Terhubung ke `persons` & `buildings` (**9.224 WP**): melihat kondisi fisik bangunan rumah Wajib Pajak.
   - Terhubung ke `#20 UMKM Binaan` (**340 NIK**): tingkat kepatuhan PBB di kalangan pelaku UMKM binaan.
   - Terhubung ke `#28 PUPR PBG` (**50 NIK**): verifikasi lunas PBB bagi pemohon izin bangunan gedung baru.
9. **Apa yang dapat divisualisasikan di peta?**
   - **Layer Lokasi Objek Pajak Asli (`source = dataset_coordinates`):** Menampilkan **2.275 NOP** yang memiliki `titik_koordinat` & `geometry` langsung dari Bapenda (hijau = Lunas, merah = Belum Bayar).
   - **Layer Domisili Wajib Pajak (`source = person_building_location`):** Menampilkan **9.224 titik rumah warga** sesuai status PBB-nya.
10. **Apa yang menjadi perhatian strategis Wali Kota?** Optimalisasi PAD melalui penagihan terfokus pada 4 kecamatan dengan tunggakan > Rp 2 Miliar serta rekonsiliasi rumah besar/bertingkat di data survei (`buildings`) yang status PBB-nya masih menunggak.
11. **Keterbatasan data:** Dataset ini adalah hasil query API berdasarkan NIK warga yang sudah masuk daftar sinkronisasi SIDAK (9.225 NIK), sehingga belum merepresentasikan 100% populasi NOP se-Kota Pekanbaru (khususnya NOP badan usaha/korporasi atau warga yang belum disurvei). Hanya 2.275 dari 15.636 NOP yang menyertakan `titik_koordinat` objek pajak langsung dari API Bapenda.
12. **Risiko salah interpretasi:**
    - **Jangan menyamakan jumlah NOP (15.636) dengan jumlah Wajib Pajak (9.225)** karena 1 warga dapat memiliki beberapa tanah/bangunan.
    - **Jangan menganggap lokasi rumah domisili Wajib Pajak sama dengan lokasi fisik tanah/objek pajak (`op_alamat`)**.

---

### 2.2 Dataset `#17` — Disnaker: `Pencari Kerja Terdaftar (Kartu Kuning/AK-1)`
1. **Informasi apa yang dapat ditampilkan?** Total pencari kerja terdaftar (2.616), komposisi tingkat pendidikan, jurusan terbanyak, proporsi gender, status perkawinan, dan distribusi per kecamatan/kelurahan.
2. **Apa indikator paling penting?**
   - **Total Pencari Kerja Terdaftar AK-1** (`2.616` jiwa).
   - **Proporsi Pencari Kerja Pendidikan Tinggi (D3/D4/S1/S2/Profesi)** (**2.151 jiwa atau 82,22%**).
3. **Apa yang dapat dihitung?** `COUNT(*)` (2.616), `COUNT DISTINCT extracted_nik_hash` (2.616), `AVG(CAST(umur AS NUMERIC))` (rata-rata usia pencaker), persentase per jenjang pendidikan (`pendidika_n`), dan rasio pencaker per kecamatan.
4. **Apa yang dapat dibandingkan?** Jumlah pencaker antar-kecamatan (`Tampan` 699 vs `Marpoyan Damai` 397 vs `Bukit Raya` 341), perbandingan pencaker Laki-Laki (1.142) vs Perempuan (1.474), serta jumlah pencaker vs jumlah program pelatihan/UMKM di wilayah yang sama.
5. **Apa yang dapat dikelompokkan?** `pendidika_n`, `jurusan`, `jenis_kelamin`, `status_perkawinan`, `kecamat_an`, `keluraha_n`, dan kelompok umur.
6. **Apa yang dapat dianalisis berdasarkan wilayah?** Kecamatan dengan kantong pencari kerja terpadat (`Tampan/Binawidya/Tuah Madani`, `Marpoyan Damai`, `Bukit Raya`, `Tenayan Raya`, `Payung Sekaki`).
7. **Apa yang dapat dianalisis berdasarkan waktu?** Tren pendaftaran kartu kuning berdasarkan `tgl_daftar`.
8. **Apa yang dapat dihubungkan dengan dataset lain?**
   - Terhubung ke `persons` (**268 pencaker**): melihat latar belakang keluarga (`kks`) dan kondisi rumah (`buildings`) pencari kerja.
   - Terhubung ke `#20 UMKM Binaan` (**27 NIK**) & `#29 Pelatihan UMKM` (**3 NIK**): melihat seberapa banyak pencari kerja yang beralih atau merangkap menjadi wirausaha UMKM.
9. **Apa yang dapat divisualisasikan di peta?** Peta sebaran domisili pencari kerja (Choropleth kepadatan per Kecamatan/Kelurahan & titik rumah untuk 268 pencaker yang `matched` ke survei bangunan).
10. **Apa yang menjadi perhatian strategis Wali Kota?** Tingginya proporsi pencari kerja berpendidikan **S1 (71,18%)** menunjukkan kebutuhan mendesak akan job fair terarah, inkubasi wirausaha muda terdidik, dan penyelarasan kurikulum vokasi/perguruan tinggi dengan industri lokal.
11. **Keterbatasan data:** Belum terdapat field status penempatan kerja (*sudah bekerja / belum terserap*) pada skema Excel AK-1 yang diimport saat ini; kecamatan masih menggunakan nomenklatur 12 kecamatan (`Tampan`, `Rumbai Pesisir`).
12. **Risiko salah interpretasi:** Pencari kerja pemilik Kartu Kuning (AK-1) tidak selalu berarti pengangguran mutlak (sebagian mengurus AK-1 untuk syarat melamar CPNS/BUMN atau perpindahan kerja).

---

### 2.3 Dataset `#20`, `#29`, `#32` — Dinas Koperasi & UMKM (`UMKM Binaan`, `Pelatihan UMKM`, `Subsidi Bunga`)
1. **Informasi apa yang dapat ditampilkan?** Total UMKM binaan aktif (26.582), distribusi lapangan usaha, jangkauan pelatihan UMKM (848 peserta), serta realisasi penerima pinjaman subsidi bunga (157 penerima).
2. **Apa indikator paling penting?**
   - **Total Pelaku UMKM Binaan Aktif** (`26.582` pelaku).
   - **Rasio Jangkauan Pelatihan & Subsidi Bunga terhadap Populasi UMKM Binaan** (Pelatihan: `848` record; Subsidi Bunga: `157` record).
3. **Apa yang dapat dihitung?** Jumlah pelaku UMKM per kecamatan, distribusi kategori lapangan usaha (terkonsolidasi case-insensitive), jumlah jenis kegiatan pelatihan (`RAKOR KEMITRAAN`, `TATA BOGA AKT 1-4`, `PELATIHAN PEMBUKUAN/MANAJEMEN KKMP`), serta total plafond kredit & subsidi bunga (pada baris tervalidasi numerik).
4. **Apa yang dapat dibandingkan?** Kepadatan UMKM antar-kecamatan (`Bukit Raya` 3.834, `Payung Sekaki` 3.680, `Tampan` 3.334, `Tenayan Raya` 3.269, `Marpoyan Damai` 3.109) dibandingkan dengan alokasi kuota peserta pelatihan dan penerima subsidi bunga di kecamatan tersebut.
5. **Apa yang dapat dikelompokkan?** `kecamatan`, `kelurahan`, `lapangan_usaha`, `nama_kegiatan_pelatihanseminar_yang_diikuti`, `barangjasa_yang_diserahkan_ke_masayarakat`, `sektor_usaha`.
6. **Apa yang dapat dianalisis berdasarkan wilayah?** Ketimpangan rasio pembinaan lanjutan (pelatihan/subsidi) dibanding jumlah populasi UMKM dasar di tiap kecamatan.
7. **Apa yang dapat dianalisis berdasarkan waktu?** Pelaksanaan kegiatan pelatihan (`tanggal_pelaksanaan_kegiatan` tahun 2025 vs 2026) dan periode akad subsidi bunga.
8. **Apa yang dapat dihubungkan dengan dataset lain?**
   - Irisan antara `#20 UMKM Binaan` dengan `#29 Pelatihan UMKM` (**168 NIK**) dan `#32 Subsidi Bunga` (**22 NIK**).
   - Irisan antara `#20 UMKM Binaan` dengan `#22 PKL Pasar` (**85 NIK**), `#41 CFD` (**46 NIK**), dan `#42 CND` (**19 NIK**).
   - Irisan dengan `persons` (**3.879 UMKM** terdata di survei rumah tangga).
9. **Apa yang dapat divisualisasikan di peta?** Peta sebaran **3.879 rumah pelaku UMKM binaan** yang sudah tersurvei, lengkap dengan filter sektor usaha (Kuliner, Perdagangan, Jasa, Konveksi) dan status keikutsertaan pelatihan/subsidi.
10. **Apa yang menjadi perhatian strategis Wali Kota?** Dari 26.582 UMKM binaan, baru sebagian kecil yang tersentuh pelatihan formal dan subsidi bunga bank — membuka ruang kebijakan perluasan akses pembiayaan mikro dan pelatihan berbasis klaster kecamatan.
11. **Keterbatasan data:** Terdapat variasi penulisan kategori `lapangan_usaha` di `#20` serta pergeseran kolom (*column shift*) pada sebagian baris file Excel `#29` dan `#32`.
12. **Risiko salah interpretasi:** Alamat pada `#20` adalah alamat KTP/domisili pemilik UMKM atau lokasi usaha yang tercatat saat pendaftaran, sehingga untuk pemetaan titik bangunan harus dinyatakan sebagai *"Lokasi Domisili Pelaku UMKM Tersurvei"*.

---

### 2.4 Dataset `#22`, `#41`, `#42` — Disperindag (`PKL Pasar Tradisional`, `Pedagang CFD`, `Pedagang CND`)
1. **Informasi apa yang dapat ditampilkan?** Jumlah pedagang pada 5 Pasar Pemerintah Kota (`Pasar Cikpuan` 365, `Pasar Simpang Baru` 205, `Pasar Limapuluh` 197, `Pasar Palapa` 113, `Pasar Rumbai` 70), jumlah pedagang kawasan Car Free Day (294), dan Car Night Day (386).
2. **Apa indikator paling penting?**
   - **Total Pedagang Pasar & Kawasan Ekonomi Temporer Terdata** (`1.630` pedagang).
   - **Tingkat Integrasi Pedagang Pasar/CFD/CND ke Program Pembinaan & Subsidi UMKM** (`85` PKL Pasar & `46` Pedagang CFD terdaftar di UMKM Binaan; `26` PKL Pasar menerima Subsidi Bunga).
3. **Apa yang dapat dihitung?** `COUNT(*)` per pasar (`keterangan`), jumlah pedagang yang merangkap di CFD sekaligus CND (**9 NIK** berjualan di CFD & CND sekaligus), serta persentase pedagang yang sudah terverifikasi di data survei warga (`122` Pasar, `44` CFD, `41` CND).
4. **Apa yang dapat dibandingkan?** Kapasitas pedagang antar-pasar tradisional serta proporsi pedagang pasar yang telah mendapatkan subsidi bunga/pelatihan dibanding pasar lainnya.
5. **Apa yang dapat dikelompokkan?** Lokasi pasar (`keterangan`), status matching kependudukan (`matched` vs `unmatched`), dan kecamatan domisili asal pedagang (via join ke `persons`).
6. **Apa yang dapat dianalisis berdasarkan wilayah?** Analisis *Origin-Destination* sederhana: dari kecamatan mana saja asal domisili para pedagang yang berjualan di Pasar Cikpuan, Pasar Simpang Baru, CFD, dan CND.
7. **Apa yang dapat dianalisis berdasarkan waktu?** Snapshot periode pendataan (`observed_at`).
8. **Apa yang dapat dihubungkan dengan dataset lain?** Terhubung kuat dengan `#20 UMKM Binaan`, `#29 Pelatihan UMKM`, `#32 Subsidi Bunga`, `#2 Bapenda`, dan `persons`.
9. **Apa yang dapat divisualisasikan di peta?** Sebaran domisili pedagang pasar tradisional, CFD, dan CND yang telah tertaut ke bangunan survei (`207` titik bangunan).
10. **Apa yang menjadi perhatian strategis Wali Kota?** Penataan kawasan CFD/CND dan revitalisasi Pasar Cikpuan/Simpang Baru/Limapuluh berbasis data by-name-by-address (BNBA) yang terhubung dengan akses kredit subsidi bunga.
11. **Keterbatasan data:** Dataset `#41` (CFD) dan `#42` (CND) hanya memuat `nama`, `nik`, dan `alamat` tanpa kolom kecamatan/kelurahan eksplisit atau jenis dagangan.
12. **Risiko salah interpretasi:** Titik koordinat dari relasi `persons` → `buildings` adalah **lokasi tempat tinggal pedagang**, bukan titik lapak/kios di dalam pasar atau jalan CFD.

---

### 2.5 Dataset `#28` — Dinas PUPR: `PBG SIP AMAN`
1. **Informasi apa yang dapat ditampilkan?** Jumlah permohonan PBG (757), status penyelesaian SK PBG (554 Selesai, 80 Dibatalkan, 104 Perbaikan Berkas/Teknis), total nilai retribusi PBG (Rp 5,05 Miliar), fungsi bangunan, luas lantai/bangunan, serta peta titik lokasi pembangunan.
2. **Apa indikator paling penting?**
   - **Total Nilai Retribusi PBG Terdata** (**Rp 5.049.667.862**).
   - **Rasio Penyelesaian Penerbitan SK PBG (`Selesai`)** (`554 / 757` = **73,18%**).
   - **Bottleneck Permohonan Tertahan di Perbaikan Berkas/Teknis** (`104` permohonan atau **13,74%**).
3. **Apa yang dapat dihitung?** `COUNT(*)` (757), `SUM(nilai_retribusi_rp)` (Rp 5,05 Miliar), `AVG(luas_lantai_m2)`, `SUM(jumlah_unit)`, distribusi `status_terakhir`, dan rasio `status_bayar` (`BELUM BAYAR`: 201 vs `SUDAH BAYAR`: 556).
4. **Apa yang dapat dibandingkan?** Pertumbuhan pembangunan gedung baru antar-kecamatan (`Tuah Madani` 130, `Bukit Raya` 114, `Marpoyan Damai` 106, `Binawidya` 103, `Payung Sekaki` 90), serta kontribusi retribusi per fungsi bangunan (Hunian vs Usaha vs Usaha UMKM).
5. **Apa yang dapat dikelompokkan?** `kecamatan`, `kelurahan`, `status_terakhir`, `jenis_permohonan`, `fungsi_bangunan`, `mbr` (Masyarakat Berpenghasilan Rendah vs Non-MBR).
6. **Apa yang dapat dianalisis berdasarkan wilayah?** Sabuk pertumbuhan konstruksi Kota Pekanbaru terlihat jelas terkonsentrasi di kawasan pinggiran berkembang (`Tuah Madani`, `Bukit Raya`, `Marpoyan Damai`, `Binawidya`, `Payung Sekaki`).
7. **Apa yang dapat dianalisis berdasarkan waktu?** Tren bulanan permohonan (`tgl_permohonan`), tanggal pembayaran (`status_bayar`), dan tanggal penerbitan SK (`tanggal_terbit`).
8. **Apa yang dapat dihubungkan dengan dataset lain?**
   - Terhubung ke `persons` (**57 pemohon**) dan `#2 Bapenda` (**50 pemohon**): melihat keterkaitan antara penerbitan PBG baru dengan pembaruan objek pajak PBB-P2 Bapenda!
9. **Apa yang dapat divisualisasikan di peta?** **Layer Geospasial Langsung 757 Titik Proyek PBG (`koordinat` asli bangunan)** dengan warna berdasarkan `status_terakhir` (Hijau = SK PBG Terbit, Kuning = Proses/Perbaikan, Merah = Dibatalkan/Belum Bayar).
10. **Apa yang menjadi perhatian strategis Wali Kota?**
    - Percepatan layanan perizinan untuk 104 berkas yang tertahan di tahap perbaikan dokumen.
    - Penagihan 201 permohonan berstatus `BELUM BAYAR`.
    - **Ekstensifikasi Pajak Daerah:** Setiap SK PBG yang telah terbit (`554 bangunan baru`) harus otomatis menjadi target pemutakhiran nilai NJOP/SPPT PBB-P2 di Bapenda!
11. **Keterbatasan data:** Kolom numerik (`nilai_retribusi_rp`, `luas_total_m2`) disimpan sebagai string di schema v1; sebagian baris `luas_total_m2` menggunakan pemisah desimal yang perlu dinormalisasi.
12. **Risiko salah interpretasi:** `alamat_pemohon` (domisili pemohon) berbeda dengan `lokasi_jalan` / `kecamatan` / `koordinat` (lokasi fisik proyek bangunan gedung yang dibangun).

---

## 3. Matriks Prioritas Rekomendasi Indikator Dashboard Wali Kota

| Kode Indikator | Nama Indikator Eksekutif | Prioritas | Dataset & Field Sumber | Formula / Agregasi | Visualisasi Utama |
|---|---|---|---|---|---|
| `KPI-POP-01` | **Total Warga & KK Terdata Survei** | **Sangat Strategis** | `persons` / `kks` / `buildings` | `COUNT(persons.id)` & `COUNT(kks.id)` | KPI Card + Regional Bar |
| `KPI-PAD-01` | **Total Akumulasi Tunggakan PBB-P2 Terintegrasi** | **Sangat Strategis** | `#2 Bapenda` (`response_payload.data[].total_tunggakan`) | `SUM(total_tunggakan)` via JSON Array Unnest | KPI Card + Horizontal Bar per Kecamatan |
| `KPI-PAD-02` | **Rasio Kepatuhan Objek Pajak PBB (Lunas vs Belum Bayar)** | **Sangat Strategis** | `#2 Bapenda` (`response_payload.data[].status_sekarang`) | `COUNT(Lunas) / COUNT(NOP) * 100` | KPI Card + Stacked Bar & Donut Chart |
| `KPI-INF-01` | **Realisasi & Potensi Retribusi PBG (SIP AMAN)** | **Sangat Strategis** | `#28 PUPR PBG` (`nilai_retribusi_rp`, `status_bayar`) | `SUM(CAST(nilai_retribusi_rp AS NUMERIC))` | KPI Card + Bar Chart per Kecamatan |
| `KPI-INF-02` | **Tingkat Penyelesaian SK PBG & Bottleneck Perizinan** | **Strategis** | `#28 PUPR PBG` (`status_terakhir`) | `COUNT` grouped by `status_terakhir` | Donut Chart + Funnel/Table |
| `KPI-EKO-01` | **Sebaran Pelaku UMKM Binaan Aktif per Wilayah & Sektor** | **Sangat Strategis** | `#20 Dinkop UMKM` (`kecamatan`, `lapangan_usaha`) | `COUNT(id)` grouped by `UPPER(TRIM(kecamatan))` | KPI Card + Bar Chart + Treemap Sektor |
| `KPI-EKO-02` | **Cakupan Pelatihan & Pinjaman Subsidi Bunga UMKM** | **Strategis** | `#29 Pelatihan UMKM` & `#32 Subsidi Bunga` | `COUNT DISTINCT extracted_nik_hash` & Cross-Join `#20` | KPI Card + Comparison Chart |
| `KPI-KER-01` | **Profil Pencari Kerja Terdaftar (AK-1) menurut Pendidikan & Wilayah** | **Sangat Strategis** | `#17 Disnaker` (`pendidika_n`, `kecamat_an`, `jenis_kelamin`) | `COUNT(id)` grouped by `pendidika_n` & `kecamat_an` | KPI Card + Horizontal Bar & Pie |
| `KPI-DAG-01` | **Distribusi Pedagang Pasar Tradisional, CFD & CND** | **Operasional** | `#22 PKL Pasar`, `#41 CFD`, `#42 CND` (`keterangan`) | `COUNT(id)` per Pasar & Kawasan | Bar Chart + Cross-Dataset Table |
| `KPI-XOPD-01` | **Indeks Integrasi Lintas-OPD & Sinergi Program Warga** | **Eksploratif & Strategis** | `opd_dataset_records` ∩ `opd_person_matches` ∩ `persons` | `COUNT DISTINCT extracted_nik_hash` across $\ge 2$ datasets | Matrix Table + Cross-Dataset Map Layer |
