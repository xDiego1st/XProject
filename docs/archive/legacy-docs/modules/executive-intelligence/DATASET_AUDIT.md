# BAGIAN 2 — AUDIT MENYELURUH DATASET OPD YANG SUDAH DIIMPORT
## Inventarisasi Faktual OPD, Dataset, Struktur Penyimpanan & Relasi Lintas Sumber

> **Tanggal Audit:** 22 November 2026 (Read-Only Database & Repository Inspection)  
> **Sumber Kebenaran:** PostgreSQL + PostGIS Production/Local Database (`opds`, `opd_datasets`, `opd_dataset_schemas`, `opd_dataset_fields`, `opd_dataset_records`, `opd_ingestion_batches`, `opd_person_matches`, `persons`, `buildings`, `form_answers`).

---

## 1. Ringkasan Eksekutif Populasi & Integrasi OPD Saat Ini

Berdasarkan pemeriksaan langsung terhadap database aktual, ekosistem data SIDAK Kota Pekanbaru saat ini memiliki dua pilar utama yang saling terhubung melalui **HMAC-SHA256 Blind Index NIK (`primary_nik_hash` ↔ `extracted_nik_hash`)**:

| Pilar Data | Tabel Utama | Jumlah Record Aktif | Keterangan Faktual |
|---|---|---:|---|
| **Master Penduduk Terpadu** | `persons` | **173.188** | Seluruhnya terhubung ke hasil survei (`is_surveyed = true`), NIK dienkripsi (`AES-256-CBC`) + blind index `primary_nik_hash` (`CHAR(64)`) + `primary_nik_masked` |
| **Kartu Keluarga (KK)** | `kks` / `kk_anggotas` | **52.805** KK / **173.188** Anggota | Setiap anggota aktif memiliki `person_id`, `building_id`, `form_answer_id`, `kecamatan_id`, `kelurahan_id` |
| **Bangunan & Geospasial Survei** | `buildings` / `form_answers` | **71.424** | Dilengkapi `point_koordinat` (`geography(Point,4326)`), `map_block_id`, atribut kelayakan bangunan, daya listrik, IMB/PBG, NOP survei, dan PDAM survei |
| **Instansi Sektor OPD** | `opds` | **12** | 12 Sektor OPD Pemerintah Kota Pekanbaru terdaftar aktif (termasuk `dp3a` dengan flag `is_top_secret = true`) |
| **Dataset OPD Terdaftar** | `opd_datasets` | **9** | 9 Dataset aktif milik 5 OPD yang sudah memiliki skema aktif dan record ter-ingest |
| **Total Record Dataset OPD** | `opd_dataset_records` | **41.815** | 100% berstatus `record_status = 'active'` dan `validation_status = 'valid'` |
| **Objek Pajak PBB-P2 (Unnested)** | `opd_dataset_records` (Dataset `#2`) | **15.636** NOP | Berasal dari 9.225 record Wajib Pajak (NIK) pada Dataset Bapenda, di mana 1 NIK dapat memiliki >1 NOP di dalam array `response_payload.data[]` |
| **Relasi Pencocokan NIK OPD → Warga** | `opd_person_matches` | **13.796** Matched / **28.019** Unmatched | 13.796 record OPD berhasil tertaut pasti (`exact_nik`) ke `persons.id` yang sudah disurvei; 28.019 record merupakan warga/pelaku di luar cakupan warga yang sudah disurvei |

---

## 2. Inventarisasi Seluruh Instansi OPD (`opds`)

Tabel berikut memuat seluruh 12 instansi OPD yang terdaftar di database:

| ID | Kode OPD | Nama OPD | Short Name | Stage | Top Secret | Jumlah Dataset Aktif | Total Record Ter-ingest |
|---:|---|---|---|---|---|---:|---:|
| 1 | `bappeda` | Bappeda | Bappeda | `planned` | `false` | 0 | 0 |
| 2 | `bapenda` | Bapenda (Aktif) | Bapenda | `live` | `false` | 1 | **9.225** *(15.636 NOP)* |
| 3 | `dpmptsp` | DPMPTSP | DPMPTSP | `planned` | `false` | 0 | 0 |
| 4 | `dinas-pupr` | Dinas PUPR | PUPR | `planned` | `false` | 1 | **757** |
| 5 | `dinsos` | Dinas Sosial | Dinsos | `planned` | `false` | 0 | 0 |
| 6 | `dinkes` | Dinas Kesehatan | Dinkes | `planned` | `false` | 0 | 0 |
| 7 | `dp3a` | DP3A | DP3A | `planned` | **`true`** | 0 | 0 |
| 8 | `disdalduk-kb` | Disdalduk KB | Disdalduk KB | `planned` | `false` | 0 | 0 |
| 9 | `disnaker` | Disnaker | Disnaker | `planned` | `false` | 1 | **2.616** |
| 10 | `dinas-koperasi-umkm` | Dinas Koperasi & UMKM | Dinkop UMKM | `planned` | `false` | 3 | **27.587** |
| 11 | `disperindag` | Disperindag | Disperindag | `planned` | `false` | 3 | **1.630** |
| 12 | `disdik` | Disdik | Disdik | `planned` | `false` | 0 | 0 |

> [!NOTE]
> Meskipun 7 OPD saat ini belum memiliki dataset yang diimport (`0 dataset`), arsitektur **Dynamic Analytics Engine** dan **Analytics Studio** wajib otomatis mengenali dataset baru segera setelah `SUPER-ADMIN` mengimport Excel atau menyinkronkan API pada ketujuh OPD tersebut di masa depan.

---

## 3. Inventarisasi Lengkap 9 Dataset OPD yang Sudah Diimport (`opd_datasets`)

Berikut adalah matriks audit 16 dimensi untuk seluruh 9 dataset yang saat ini tersedia di database:

### 3.1 Matriks Inventarisasi Utama

| ID | OPD | Kode & Nama Dataset | Metode Ingestion | Total Record | Periode / Tanggal Data | Identifier & Strategi | Matched ke `persons` | Unmatched |
|---:|---|---|---|---:|---|---|---:|---:|
| **2** | **Bapenda** (`bapenda`) | `bapenda_wajib_pajak_nop`<br>*Identitas Wajib Pajak (NIK) disandingkan NOP PBB-P2* | `api` | **9.225** WP<br>*(15.636 NOP)* | Tahun Pajak s/d 2026<br>Sync: `2026-10-25` s/d `2026-11-22` | `nik` (`nik:16digit`) + Nested `nop` di `response_payload.data[]` | **9.224** (99,99%) | **1** (0,01%) |
| **17** | **Disnaker** (`disnaker`) | `disnaker_kartu_kuning_ak1`<br>*Pencari Kerja Terdaftar (Kartu Kuning/AK-1) (NIK)* | `excel` (4 batch file) | **2.616** | Data Pendaftaran Pencaker<br>Ingested: `2026-11-21` | `nik` (`nik:16digit`) | **268** (10,24%) | **2.348** (89,76%) |
| **20** | **Dinas Koperasi & UMKM** | `umkm_binaan_aktif`<br>*Pelaku UMKM binaan aktif (NIK)* | `excel` (`Data NIK.xlsx`) | **26.582** | Data Binaan Aktif<br>Ingested: `2026-11-22` | `nik` (`nik:16digit`) | **3.879** (14,59%) | **22.703** (85,41%) |
| **22** | **Disperindag** | `disperindag_pkl_pasar`<br>*Pedagang pasar tradisional / PKL binaan (NIK)* | `excel` (`REKAPITULASI DATA PEDAGANG PASAR...xlsx`) | **950** | Data Pedagang Pasar<br>Ingested: `2026-11-22` | `nik` (`nik:16digit`) | **122** (12,84%) | **828** (87,16%) |
| **28** | **Dinas PUPR** (`dinas-pupr`) | `dinas_pupr_pbg_sip_aman`<br>*PBG SIP AMAN* | `excel` (`PBG-SIP AMAN_2026-09-29.xlsx`) | **757** | Permohonan PBG 2025–2026<br>Ingested: `2026-11-21` | `source_record_key` (diisi NIK 16 digit) + `no_pendaftaran` | **57** (7,53%) | **700** (92,47%) |
| **29** | **Dinas Koperasi & UMKM** | `dinas_koperasi_umkm_pelatihan_umkm`<br>*Pelatihan UMKM* | `excel` (`PELATIHAN 2025 DAN 2026 UPDATE.xlsx`) | **848** | Pelatihan 2025 & 2026<br>Ingested: `2026-11-22` | `source_record_key` (diisi NIK 16 digit) | **134** (15,80%) | **714** (84,20%) |
| **32** | **Dinas Koperasi & UMKM** | `dinas_koperasi_umkm_penerima_pinjaman_subsidi_bunga`<br>*Penerima Pinjaman Subsidi Bunga* | `excel` (`SUBSIDI BUNGA 2025 DAN 2026...xlsx`) | **157** | Akad 2025 & 2026<br>Ingested: `2026-11-22` | `source_record_key` (diisi NIK 16 digit) | **27** (17,20%) | **130** (82,80%) |
| **41** | **Disperindag** | `disperindag_data_pedagang_cfd`<br>*Data Pedagang CFD* | `excel` (`DATA PEDAGANG CFD DAN CND...xlsx`) | **294** | Pedagang Car Free Day<br>Ingested: `2026-11-22` | `source_record_key` (diisi NIK 16 digit) | **44** (14,97%) | **250** (85,03%) |
| **42** | **Disperindag** | `disperindag_data_pedagang_cnd`<br>*Data Pedagang CND* | `excel` (`DATA PEDAGANG CFD DAN CND...xlsx`) | **386** | Pedagang Car Night Day<br>Ingested: `2026-11-22` | `source_record_key` (diisi NIK 16 digit) | **41** (10,62%) | **345** (89,38%) |

---

### 3.2 Detail Atribut, Lokasi, Kualitas, & Potensi Analitik per Dataset

#### A. Dataset `#2` — Bapenda: `Identitas Wajib Pajak (NIK) disandingkan NOP PBB-P2`
- **Deskripsi & Fungsi:** Data integrasi API BNBA Bapenda yang menyandingkan NIK Wajib Pajak dengan daftar Nomor Objek Pajak (NOP) PBB-P2, rincian tagihan, tunggakan, luas bumi/bangunan, lokasi objek pajak, serta titik koordinat/geometri objek pajak.
- **Schema (`schema_id = 1`, `v1`):**
  - Top-level `opd_dataset_fields`: `nik` (`nik`), `legacy_status` (`string`: `EXIST`/`NOT_EXIST`), `response_payload` (`json`).
  - **Struktur Nested JSONB (`mapped_payload.response_payload.data[]`):** Berupa array objek NOP (total **15.636** objek NOP dari **9.224** NIK `EXIST`), dengan 35 atribut per NOP:
    - Identitas & WP: `nop`, `wp_nik`, `wp_nama`, `wp_alamat`, `wp_rt`, `wp_rw`, `wp_kelurahan`, `wp_kecamatan`, `wp_kota`, `wp_blok_kav_no`.
    - Lokasi Objek Pajak (OP): `op_alamat`, `op_rt`, `op_rw`, `op_kelurahan`, `op_kecamatan`, `kd_kecamatan`, `kd_kelurahan`, `op_blok_kav_no`.
    - Fisik Objek Pajak: `op_luas_bumi_sppt` (numerik m²), `op_luas_bng_sppt` (numerik m²).
    - Keuangan & Status Pajak: `tahun_sekarang`, `tagihan_sekarang` (Rp), `status_sekarang` (`Lunas`, `Belum Bayar`, `Kurang Bayar`), `tgl_bayar_sekarang`, `total_tunggakan` (Rp), `riwayat_tunggakan` (JSON), `tahun`, `tagihan`, `status`, `tgl_bayar`, `jatuh_tempo`, `color`, `color_sekarang`.
    - Geospasial Objek Pajak: `titik_koordinat` (tersedia pada **2.275** NOP), `geometry` (GeoJSON polygon/point tersedia pada **2.275** NOP).
- **Kelengkapan & Duplikasi:** 0% NIK kosong, 0 record NIK duplikat (9.225 distinct NIK), 15.636 distinct NOP.
- **Potensi Analitik & Peta:** Sangat Tinggi — Total Tagihan PBB Tahun Berjalan (**Rp 3,40 Miliar**), Total Akumulasi Tunggakan (**Rp 17,45 Miliar**), Rasio Kepatuhan NOP (**8.586 Lunas** vs **7.024 Belum Bayar** / **26 Kurang Bayar**), Distribusi Tunggakan per Kecamatan Objek Pajak (`op_kecamatan`), dan Peta Objek Pajak vs Peta Domisili Wajib Pajak.

#### B. Dataset `#17` — Disnaker: `Pencari Kerja Terdaftar (Kartu Kuning/AK-1) (NIK)`
- **Deskripsi & Fungsi:** Daftar pencari kerja resmi pemegang Kartu Kuning (AK-1) di Kota Pekanbaru.
- **Schema (`schema_id = 4`, `v1`, 17 field):** `kolom_a` (`string`), `no` (`string`), `nama` (`string`), `nik` (`nik`), `tgl_daftar` (`string`), `email` (`string`), `jenis_kelamin` (`string`), `pendidika_n` (`string`), `jurusan` (`string`), `provinsi` (`string`), `kabupatenkota` (`string`), `kecamat_an` (`string`), `keluraha_n` (`string`), `alamat_sesuai` (`string`), `no_hp` (`string`), `status_perkawinan` (`string`), `umur` (`string`).
- **Lokasi:** Memiliki `kecamat_an` (12 kecamatan), `keluraha_n` (81 kelurahan), dan `alamat_sesuai`. Tidak memiliki koordinat langsung; lokasi titik rumah dapat dipetakan untuk **268** pencaker yang `matched` ke `persons` → `buildings`.
- **Kelengkapan & Kualitas:** 0% field kosong (tetapi terdapat nilai placeholder tekstual seperti `pendidika_n = "'-"` sebanyak 87 baris dan `status_perkawinan = "null"` sebanyak 28 baris). Field `umur` dan `tgl_daftar` bertipe `string` di schema sehingga memerlukan safe numeric/date casting di Analytics Engine.

#### C. Dataset `#20` — Dinas Koperasi & UMKM: `Pelaku UMKM binaan aktif (NIK)`
- **Deskripsi & Fungsi:** Basis data terbesar di modul OPD saat ini (**26.582** pelaku UMKM) yang mencatat identitas pemilik/pengelola, lokasi usaha/domisili, dan lapangan usaha.
- **Schema (`schema_id = 20`, `v1`, 7 field):** `nik` (`nik`), `nama_pemilikpengelola` (`string`), `alamat` (`string`), `telphp` (`string`), `kecamatan` (`string`), `kelurahan` (`string`), `lapangan_usaha` (`string`).
- **Lokasi:** Memiliki `kecamatan` (15 kecamatan) dan `kelurahan` + **3.879** pelaku tertaut langsung ke titik bangunan rumah (`persons` → `buildings`).
- **Kelengkapan & Kualitas:** `kecamatan` 100% terisi; `kelurahan` kosong 124 baris (0,47%); `lapangan_usaha` kosong 1.927 baris (7,25%); `alamat` kosong 6.561 baris (24,68%). Terdapat variasi kapitalisasi kategori pada `lapangan_usaha` (misal `"Perdagangan"` 3.618 vs `"PERDAGANGAN"` 2.889; `"Jasa"` 1.172 vs `"JASA"` 520) yang menuntut fitur **Case-Insensitive Grouping (`UPPER(TRIM(...))`)** pada Analytics Engine!

#### D. Dataset `#22` — Disperindag: `Pedagang pasar tradisional / PKL binaan (NIK)`
- **Deskripsi & Fungsi:** Daftar pedagang di 5 pasar tradisional Pemerintah Kota Pekanbaru.
- **Schema (`schema_id = 9`, `v1`, 5 field):** `nama` (`string`), `nik` (`nik`), `alamat` (`string`), `keterangan` (`string` — berisi Nama Pasar), `kolom_f` (`string` — 100% kosong).
- **Distribusi Aktual `keterangan` (Nama Pasar):** `PASAR CIKPUAN` (365), `PASAR SIMPANG BARU` (205), `PASAR LIMAPULUH` (197), `PASAR PALAPA` (113), `PASAR RUMBAI` (70).
- **Lokasi:** Nama pasar pada `keterangan` + alamat pedagang + **122** pedagang tertaut ke `persons` (dapat dianalisis asal domisili kecamatan pedagang vs lokasi pasar tempat berjualan).

#### E. Dataset `#28` — Dinas PUPR: `PBG SIP AMAN`
- **Deskripsi & Fungsi:** Data permohonan Persetujuan Bangunan Gedung (PBG) dari sistem SIP AMAN Dinas PUPR (**757** permohonan).
- **Schema (`schema_id = 5`, `v1`, 27 field):** `no_pendaftaran`, `tgl_permohonan`, `jenis_permohonan`, `status_terakhir`, `nama_pemohon`, `nik`, `no_hp_wa`, `alamat_pemohon`, `atas_nama`, `fungsi_bangunan`, `nama_bangunan`, `lokasi_jalan`, `kelurahan`, `kecamatan`, `koordinat`, `luas_lantai_m2`, `luas_total_m2`, `jumlah_unit`, `jumlah_lantai`, `mbr`, `keagamaan`, `nilai_retribusi_rp`, `status_bayar`, `nomor_sppst`, `tanggal_sppst`, `nomor_sk_pbg`, `tanggal_terbit`.
- **Lokasi Geospasial:** **100% (757 record) memiliki titik `koordinat` langsung (`lat, lng`)** lokasi bangunan yang dimohonkan PBG, serta `kecamatan` (15 kecamatan) dan `kelurahan`!
- **Potensi Analitik:** Total potensi/realisasi Retribusi PBG (**Rp 5,05 Miliar** dari 571 permohonan ber-retribusi), Pipeline Status Permohonan (`Selesai`: 554, `Dibatalkan`: 80, `Catatan Perbaikan Berkas Persyaratan`: 78, `Perbaikan Dokumen Teknis`: 22, `Menunggu Pembayaran Retribusi`: 7, dll.), Status Bayar (`BELUM BAYAR`: 201 vs `SUDAH BAYAR (...)`: 556), Fungsi Bangunan (Hunian, Usaha UMKM, Sosial Budaya, Keagamaan), dan Peta Sebaran Pembangunan Gedung Baru.

#### F. Dataset `#29` — Dinas Koperasi & UMKM: `Pelatihan UMKM`
- **Deskripsi & Fungsi:** Data peserta pelatihan dan penerima fasilitasi pemberdayaan UMKM Tahun 2025 & 2026 (**848** record).
- **Schema (`schema_id = 19`, `v1`, 12 field):** `pelaku_usaha`, `nik`, `status_perkawinan`, `alamat`, `kelurahan`, `kecamatan`, `jenis_usaha`, `nama_usaha`, `lp`, `nama_kegiatan_pelatihanseminar_yang_diikuti`, `tanggal_pelaksanaan_kegiatan`, `barangjasa_yang_diserahkan_ke_masayarakat`.
- **Temuan Kualitas Data Penting:** Pada sebagian baris (sekitar 429 baris dari sheet tahun tertentu di file Excel asal), terjadi pergeseran struktur kolom pada file Excel sumber di mana kolom `kecamatan` terisi tanggal pelaksanaan (misal `"04 Juli 2025"`, `"29-31 JULI 2025"`) dan kolom `jenis_usaha` terisi jenis bantuan barang/uang saku (`"Payung Tenda"`, `"Uang Saku"`, `"Mixer"`). Hal ini didokumentasikan secara transparan pada `DATA_PROFILING.md` dan dapat difilter dengan mudah menggunakan **Rule Builder** (`NOT CONTAINS '2025'`).

#### G. Dataset `#32` — Dinas Koperasi & UMKM: `Penerima Pinjaman Subsidi Bunga`
- **Deskripsi & Fungsi:** Daftar pelaku usaha mikro penerima program Pinjaman Subsidi Bunga Pemerintah Kota Pekanbaru Tahun 2025–2026 (**157** penerima).
- **Schema (`schema_id = 8`, `v1`, 14 field):** `kolom_a`, `nama`, `alamat`, `kecamatan`, `nik`, `sektor_usaha`, `plafond`, `tgl_akad`, `jk_waktu`, `subsidi_bunga`, `kolom_l`..`kolom_o` (kosong).
- **Temuan Kualitas Data Penting:** Terdapat 74 baris yang struktur kolomnya normal (`sektor_usaha` = `"Perdagangan"`/`"Kuliner"`, `plafond` = `"15000000"`, `subsidi_bunga` = `"1800000"`), serta 83 baris yang bergeser 1 kolom ke kiri pada file Excel sumber (`sektor_usaha` berisi angka plafond `"15000000"`/`"10000000"`, sementara `plafond` berisi serial tanggal Excel `"45771"` dan `jk_waktu` berisi nilai subsidi bunga).

#### H. Dataset `#41` — Disperindag: `Data Pedagang CFD`
- **Deskripsi & Fungsi:** Data pedagang terdaftar pada kawasan Car Free Day (CFD) Kota Pekanbaru (**294** pedagang).
- **Schema (`schema_id = 21`, `v1`, 4 field):** `no` (`string`), `nama` (`string`), `nik` (`nik`), `alamat` (`string`).
- **Lokasi & Relasi:** Tidak memiliki kolom kecamatan/kelurahan eksplisit (hanya teks `alamat` bebas), namun **44** pedagang berhasil `matched` ke `persons` sehingga domisili kecamatan/kelurahan dan lokasi rumahnya dapat dianalisis lewat relasi `opd_person_matches` → `persons` → `person_domicile_histories` / `buildings`!

#### I. Dataset `#42` — Disperindag: `Data Pedagang CND`
- **Deskripsi & Fungsi:** Data pedagang terdaftar pada kawasan Car Night Day (CND) Kota Pekanbaru (**386** pedagang).
- **Schema (`schema_id = 22`, `v1`, 3 field):** `nama_pedagang` (`string`), `nik` (`nik`), `alamat` (`string`).
- **Lokasi & Relasi:** Sama seperti CFD, hanya memiliki teks `alamat`, namun **41** pedagang tertaut pasti (`matched`) ke `persons` sehingga dapat dipetakan ke wilayah domisili dan bangunan survei.

---

## 4. Audit Identifikasi NIK & Relasi Antar-Dataset

### 4.1 Mekanisme Penyimpanan & Keamanan NIK Aktual
1. **Enkripsi & Blind Index:**
   - Pada `persons`, kolom `primary_nik` menyimpan ciphertext `AES-256-CBC` (`PiiCryptoService::encrypt()`), sedangkan pencarian/join menggunakan `primary_nik_hash` (`HMAC-SHA256` dengan `APP_KEY`, 64 karakter hex) dan tampilan UI menggunakan `primary_nik_masked` (contoh: `1471********0021`).
   - Pada `opd_dataset_records`, kolom `extracted_nik` juga **dienkripsi** (`AES-256-CBC`), `extracted_nik_hash` menyimpan blind index `HMAC-SHA256`, dan `extracted_nik_masked` menyimpan versi tersamar.
   - Di dalam JSONB `mapped_payload->>'nik'` dan `source_record_key`, nilai NIK 16 digit tersimpan untuk keperluan pencocokan & inspeksi internal `SUPER-ADMIN`.
2. **Validitas NIK pada Dataset OPD:**
   - Seluruh **41.815** record pada 9 dataset OPD memiliki `extracted_nik_hash` yang terisi (**0% kosong**) dan `extracted_nik_masked` berformat 16 karakter (`100% valid`).

### 4.2 Klasifikasi Relasi Antar-Dataset

Sesuai aturan Bagian 2.3 Master Prompt, sistem membedakan secara tegas 5 tingkat relasi berikut:

| Kategori Relasi | Definisi & Kunci Penghubung | Contoh Aktual di Database SIDAK | Status Validitas untuk Join Analitik |
|---|---|---|---|
| **1. Relasi Pasti (Deterministic Surrogate/Hash Join)** | Menggunakan `opd_person_matches.person_id = persons.id` (`match_status = 'matched'`) atau `r1.extracted_nik_hash = r2.extracted_nik_hash` antar-dataset OPD | • **13.796** record OPD tertaut ke `persons`<br>• **686** NIK warga muncul di $\ge 2$ dataset OPD berbeda secara bersamaan | **DISETUJUI PENUH** untuk Cross-Dataset Analytics & Map Filter |
| **2. Relasi Identifier Tervalidasi (Validated Business Key)** | Pencocokan kode standar lintas tabel: `nop` Bapenda ↔ `buildings.survey_pbb_nop` | • Pencocokan NOP pada `bapenda_wajib_pajak_nop` terhadap `buildings.survey_pbb_nop` | **DISETUJUI** dengan normalisasi digit (`REGEXP_REPLACE(nop, '\D', '', 'g')`) |
| **3. Relasi Agregasi Wilayah (Regional Dimension Join)** | Penggabungan agregat pada level Kecamatan (`kecamatan_id` / normalized kecamatan name) atau Kelurahan | • Membandingkan jumlah Pencaker Disnaker per Kecamatan vs Jumlah UMKM Binaan per Kecamatan vs Tunggakan PBB per Kecamatan | **DISETUJUI** untuk perbandingan indikator makro kewilayahan (bukan klaim individu yang sama) |
| **4. Relasi Pencocokan Atribut (Attribute-Based Candidate)** | Kemiripan nama + tanggal lahir + alamat tanpa kecocokan NIK | • Kandidat ambigu pada `opd_person_matches` (`match_status = 'ambiguous'`) | **DILARANG** digabung otomatis di dashboard; harus diverifikasi manual di Data Matching Center |
| **5. Relasi Belum Dapat Dipastikan (Unverified / Free-Text)** | Dataset yang hanya memiliki teks `alamat` bebas tanpa `kecamatan`/`kelurahan` dan `match_status = 'unmatched'` | • 250 record `Data Pedagang CFD` & 345 record `Data Pedagang CND` yang `unmatched` | **HANYA** dihitung pada level Kota atau di-join via NIK ke dataset lain; tidak dipaksakan ke kelurahan dari potongan jalan |

---

## 5. Temuan Faktual Irisan Lintas-OPD (Cross-Dataset Overlap Matrix)

Hasil query pada `opd_dataset_records` berdasarkan `extracted_nik_hash` membuktikan bahwa **sudah terdapat irisan nyata warga/pelaku yang tercatat di beberapa dataset OPD sekaligus**:

| Kombinasi Irisan Dataset Lintas-OPD | Jumlah Individu (NIK Unik) | Sudah Terdata di Survei (`matched` ke `persons`) | Belum Terdata Survei (`unmatched`) | Makna Kebijakan bagi Wali Kota |
|---|---:|---:|---:|---|
| **Bapenda (WP PBB) ∩ Dinkop (`umkm_binaan_aktif`)** | **340** | **340** | 0 | Pelaku UMKM Binaan yang juga merupakan Wajib Pajak PBB-P2 terdaftar & warga terdata survei |
| **Dinkop (`umkm_binaan_aktif`) ∩ Dinkop (`pelatihan_umkm`)** | **168** | 32 | 136 | Pelaku UMKM Binaan yang telah mengikuti program Pelatihan UMKM (vs ~26.414 UMKM binaan yang belum pernah ikut pelatihan) |
| **Dinkop (`umkm_binaan_aktif`) ∩ Disperindag (`pkl_pasar`)** | **85** | 11 | 74 | Pedagang pasar tradisional yang juga terdaftar sebagai UMKM binaan Dinkop |
| **Bapenda (WP PBB) ∩ Dinas PUPR (`pbg_sip_aman`)** | **50** | **50** | 0 | Pemohon izin bangunan PBG yang sudah terhubung dengan data Wajib Pajak PBB-P2 & survei rumah |
| **Dinkop (`umkm_binaan_aktif`) ∩ Disperindag (`pedagang_cfd`)** | **46** | 9 | 37 | Pedagang CFD yang sudah masuk pembinaan UMKM |
| **Disnaker (`kartu_kuning_ak1`) ∩ Dinkop (`umkm_binaan_aktif`)** | **27** | 5 | 22 | Pencari kerja Kartu Kuning yang juga merintis/memiliki UMKM binaan |
| **Disperindag (`pkl_pasar`) ∩ Dinkop (`pinjaman_subsidi_bunga`)** | **26** | 1 | 25 | Pedagang pasar tradisional yang menerima fasilitas Pinjaman Subsidi Bunga |
| **Dinkop (`umkm_binaan_aktif`) ∩ Dinkop (`pinjaman_subsidi_bunga`)** | **22** | 4 | 18 | UMKM binaan yang memperoleh fasilitas Pinjaman Subsidi Bunga |
| **Bapenda (WP PBB) ∩ Disnaker (`kartu_kuning_ak1`)** | **9** | **9** | 0 | Pencari kerja terdaftar dari keluarga Wajib Pajak PBB yang sudah disurvei |
| **4 Dataset Sekaligus (`Bapenda` ∩ `UMKM Binaan` ∩ `Pelatihan UMKM` ∩ `Subsidi Bunga`)** | **1** | **1** | 0 | Warga yang terdata lengkap dari hulu ke hilir (Survei + WP PBB + UMKM Binaan + Pelatihan + Subsidi Bunga) |

---

## 6. Audit GapIndeks Geospasial (`integrasi_opd_search_index`)

Saat audit dilakukan, ditemukan bahwa tabel `integrasi_opd_search_index` **masih berisi 0 baris** (`COUNT(*) = 0`).
- **Penyebab:** Proses backfill/import awal pada `opd_dataset_records` mengisi `opd_person_matches` tetapi belum memicu pengisian tabel `integrasi_opd_search_index` untuk ke-9 dataset yang sudah masuk, serta `opd_dataset_fields.is_searchable_facet` pada semua field saat ini masih bernilai `false`.
- **Solusi Arsitektural pada Implementasi:**
  1. Pada **Analytics Engine & Dynamic Map Service**, query filter peta tidak boleh hanya bergantung pada `integrasi_opd_search_index` yang statis, melainkan mampu melakukan **Dynamic Subquery (`WHERE EXISTS`) langsung ke `opd_dataset_records` + `opd_person_matches` + `kk_anggotas`** maupun **sinkronisasi facet otomatis** ke `integrasi_opd_search_index` ketika `SUPER-ADMIN` mengaktifkan Map Filter/Layer di Analytics Studio!
  2. Menyediakan fitur **Rebuild / Sync Map Facet Index** di Analytics Studio agar `integrasi_opd_search_index` selalu terisi untuk filter cepat.
