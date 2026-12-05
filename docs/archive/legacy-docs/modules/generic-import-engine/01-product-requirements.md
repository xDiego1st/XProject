# 01 — Product Requirements Document (PRD): SIDAK Generic Import Engine

> **Dokumen:** 01-product-requirements.md  
> **Modul:** Generic Import Engine (Core Platform Infrastructure)  
> **Target Ekosistem:** Laravel 13.43 · Livewire 4.4.9 · PHP 8.5 · PostgreSQL/PostGIS · Scheduler Task V.1.0

---

## 1. Latar Belakang (*Background*)

SIDAK (Sistem Informasi Data Kependudukan & Kewilayahan Kota Pekanbaru) mengelola operasional pendataan warga lintas kecamatan, kelurahan, RW, petugas lapangan (*surveyor*), serta integrasi dataset dari berbagai Perangkat Daerah (OPD). Dalam operasional harian pemerintah daerah, data sumber hampir selalu datang dalam bentuk berkas Excel (`.xlsx`, `.xls`) atau `.csv` yang disusun oleh unit kerja berbeda—seperti Kecamatan, Kelurahan, Bapenda, Dinas Sosial, Dinas Pendidikan, hingga tim lapangan—dengan struktur header, tata letak baris judul, singkatan kolom, format penulisan nomor HP, serta ejaan nama wilayah yang sangat beragam.

Saat ini, SIDAK telah memiliki tiga implementasi import yang berkembang terpisah:
1. **Import Integrasi Data OPD** (`/opd/import`) — sudah matang dari sisi UX multi-tahap, *XML/CSV streaming reader*, *header detection*, *fuzzy schema matching*, dan *Scheduler Task V.1.0*, namun dirancang khusus untuk payload JSONB dinamis dataset OPD.
2. **Import Data Petugas** (`/admin/data/user/user/list`) — menyimpan aturan bisnis kritikal pengelolaan petugas (`PetugasImport`), tetapi masih berjalan sinkron di atas mesin posisional lama (`TableImportExcel` + `GenericExcelImport`) yang mengharuskan baris header tetap di baris ke-4 dan urutan kolom statis `1..9`.
3. **Import GeoJSON Blok Bangunan** (`/data/master/blok-bangunan`) — memiliki pola 7-tahap wizard modern dan rekonsiliasi wilayah (`RegionReconciliationService`), namun khusus untuk file spasial `.geojson`/`.json`.

Sementara itu, halaman **Data Master Wilayah & Target Tagging RW** (`/data/master/wilayah`) belum memiliki fasilitas import massal untuk memperbarui target RW atau mendaftarkan unit RW baru secara terkendali dari spreadsheet laporan kecamatan/kelurahan.

---

## 2. Rumusan Masalah (*Problem Statement*)

Berdasarkan audit kode sumber dan arsitektur aktual SIDAK, terdapat 6 masalah utama yang harus diselesaikan:

| Kode | Masalah | Dampak Operasional & Teknis |
|---|---|---|
| **PM-01** | **Ketergantungan Template Kaku pada Import Petugas** | Operator kecamatan/kelurahan yang mengunggah file Excel dengan kolom tambahan, urutan kolom bergeser, atau nama kolom berbahasa Inggris/singkatan (`KEC`, `KEL`, `NO WA`) akan gagal atau salah memasukkan data ke kolom database yang keliru. |
| **PM-02** | **Defek Integrasi & Kinerja pada Import Data Petugas** | `ImportRegistry::resolve('petugas')` saat ini menghasilkan `abort(404)`, `TableImportExcel` belum mengimplementasikan otorisasi `UserPolicy` di sisi komponen import, seluruh baris dimuat ke properti Livewire (rentan OOM/payload bloat), tidak memanggil `syncWilayahNames()`, dan berisiko menimpa kolom eksisting dengan nilai kosong jika kolom tidak tersedia. |
| **PM-03** | **Duplikasi Mesin Import & Aturan Koreksi Wilayah** | Logika deteksi header, sanitasi formula Excel, normalisasi nomor HP/RW, serta pencocokan Kecamatan/Kelurahan Pekanbaru tersebar di `OpdDynamicImportService`, `PetugasImport`, dan `RegionReconciliationService` tanpa standar terpusat. |
| **PM-04** | **Belum Adanya Import Master Wilayah yang Aman Relasi** | Pengisian 328+ RW beserta target tagging atau pembaruan atribut kelurahan harus dilakukan satu per satu lewat modal UI pada `/data/master/wilayah`, tanpa mekanisme validasi parent-child massal dan proteksi FK. |
| **PM-05** | **Minimnya Visibilitas Kesalahan, Koreksi Massal, & Reprocessing** | Pada import petugas, koreksi nama wilayah yang typo harus dilakukan di Excel lokal lalu upload ulang dari awal; belum ada tabel staging berpaginasi, koreksi kelompok wilayah, *dry run*, maupun fitur *download error report* & *reprocess* baris gagal. |
| **PM-06** | **Risiko Keamanan & Integritas Transaksi Skala Besar** | Pemrosesan sinkron di satu HTTP request rentan timeout (> 500–2.000 baris), tidak idempoten terhadap double-submit, dan tidak memiliki *schema-fingerprint lock* jika master wilayah atau skema entitas berubah antara tahap preview dan eksekusi. |

---

## 3. Visi Produk & Prinsip Desain

**Visi Produk:**  
Menghadirkan **SIDAK Generic Import Engine** sebagai mesin import data tunggal yang **Dynamic, Generic, Reusable, Intelligent, Configurable, Accurate, dan Scalable** untuk seluruh ekosistem SIDAK.

**Ilustrasi Kemampuan Multi-Format (Target Utama):**  
Ketiga file Excel dengan struktur header berbeda di bawah ini **WAJIB** dapat diunggah langsung tanpa modifikasi manual oleh pengguna, lalu dideteksi dan dipetakan secara otomatis ke *Field Schema* `UserImportAdapter` yang sama:

| Sumber File | Header A | Header B | Header C | Header D | Header E |
|---|---|---|---|---|---|
| **File 1 (Standar Indonesia)** | `Nama Petugas` | `NIK` | `Kecamatan` | `Kelurahan` | `No HP` |
| **File 2 (Inggris / Singkatan)** | `FULL NAME` | `NOMOR INDUK` | `KEC` | `KEL` | `TELEPON` |
| **File 3 (Format Lengkap OPD)** | `Nama Lengkap Petugas` | `NIK Petugas` | `Wilayah Kecamatan` | `Wilayah Kelurahan` | `Nomor WhatsApp` |
| **Target Field Schema Kanonik** | `name` | `nik` | `kecamatan_id` | `kelurahan_id` | `no_wa` |

---

## 4. Tujuan & Metrik Keberhasilan (*Objectives & KPIs*)

| ID | Objektif | Indikator Keberhasilan Terukur (KPI) |
|---|---|---|
| **OBJ-01** | Menghilangkan ketergantungan template tunggal | 100% file dengan variasi urutan kolom, judul laporan di baris 1–10, dan header alias Indonesia/Inggris/singkatan dapat diproses tanpa ubah template. |
| **OBJ-02** | Pemetaan kolom cerdas & terkendali | Akurasi rekomendasi mapping otomatis $\ge 90\%$ pada skema Petugas & Wilayah; **0%** auto-mapping *false positive* antara `NIK` dan `no_wa`. |
| **OBJ-03** | Preservasi 100% aturan bisnis eksisting | Seluruh aturan bisnis `PetugasImport` (username, email, HP `62`, RW 3-digit, `pd_asal` disambiguasi, role `USER`, koreksi wilayah) lulus uji paritas 100%. |
| **OBJ-04** | Keandalan skala besar bebas timeout | 0 HTTP `504 Gateway Timeout` dan memory spike PHP tetap konstan (streaming `< 64 MB` delta) hingga 50.000+ baris via `Scheduler Task V.1.0`. |
| **OBJ-05** | Integritas relasi & zero N+1 query | 0 query N+1 pada resolusi wilayah & pencarian duplikat; 0 pemutusan integritas FK pada `kecamatan`, `kelurahan`, dan `regional_rws`. |
| **OBJ-06** | Konsistensi UI/UX SIDAK | 100% memakai `<x-custom.import.*>`, `import-wizard.css`, Dual-Theme 5 Quad-Ancestor Dark Mode, dan Select2 `data-search="on"`. |

---

## 5. Ruang Lingkup (*Scope & Out of Scope*)

### 5.1. In-Scope (Fase 1 s/d Fase 5)
1. **Core Import Engine**: Upload handler, streaming spreadsheet reader (`.xlsx`, `.xlsm`, `.xls`, `.csv`), deteksi sheet & header otomatis, *Smart Data Profiling*, 8-layer *Intelligent Mapping Engine* + *Confidence Scoring*, *Mapping Profiles*, *Normalization & Transformation Pipeline*, *Validation Engine*, *Staging Data Preview* + *Inline Preview Editing*, *Duplicate Detection*, *Dry-Run Simulation*, eksekusi asinkron `TrackedJob`, serta *Import History*, *Error Report Export*, dan *Reprocessing* baris gagal.
2. **Import Adapter Framework & Field Schema Registry**: Kontrak `ImportAdapterInterface`, `AbstractImportAdapter`, `ImportAdapterRegistry` (server-side whitelist), dan DTO `FieldSchemaRegistry`.
3. **Intelligent Region Resolver & Bulk Region Correction**: Layanan resolusi wilayah Kota Pekanbaru terpadu untuk `Kecamatan`, `Kelurahan`, dan `RegionalRw` dengan antarmuka koreksi massal dan audit trail.
4. **Target Implementasi 1 — `UserImportAdapter` (Import Data Petugas)**: Integrasi penuh pada `/admin/data/user/user/list` (`TableUserList`).
5. **Target Implementasi 2 — `RegionImportAdapter` (Import Master Wilayah & Target RW)**: Integrasi penuh pada `/data/master/wilayah` (`MasterWilayahIndex`) tanpa mengubah paradigma *Hierarchical Region Cards*.
6. **Jalur Konvergensi Modul Lain**: Rancangan adapter untuk `LegacyCustomerImportAdapter` dan konvergensi bertahap `OpdDatasetImportAdapter` + `IntelligentRegionResolver` pada `MapBlockImportService`.

### 5.2. Out-of-Scope
1. Pemrosesan API Callback real-time OPD (`OpdCallbackController`) dan penjadwalan sync API harian (`OpdSyncRuns`).
2. Parsing geometri poligon GIS (`.geojson`/`.shp`) di `MapBlockImportService` — fitur ini tetap di modul Spasial, namun nantinya dapat memanggil `IntelligentRegionResolver` bersama.
3. Ketergantungan wajib pada layanan AI berbayar eksternal (*LLM API*). Layer AI bersifat **opsional/pluggable** dan sistem wajib berfungsi 100% deterministik saat AI nonaktif.
4. Operasi *destructive full-replace / truncate table* atau pembuatan tabel master baru untuk RT (`regional_rts`) — RT diperlakukan sesuai arsitektur aktual SIDAK sebagai atribut operasional, bukan tabel master terpisah.

---

## 6. Persona Pengguna & Hak Akses (*User Personas*)

| Persona | Role SIDAK | Kebutuhan Utama | Batasan Otorisasi & Scope |
|---|---|---|---|
| **Super Administrator** | `SUPER-ADMIN` | Mengelola import lintas kota Pekanbaru (Petugas semua PD/Wilayah, Master Wilayah Kecamatan/Kelurahan/RW, Mapping Profile global, dan monitoring seluruh histori import). | Akses penuh seluruh entitas dan strategi yang diizinkan adapter; tetap tunduk pada proteksi anti-reset password eksisting & larangan delete wilayah berelasi. |
| **Admin Kota / Administrator** | `ADMINISTRATOR`, `ADMIN` | Mengimpor petugas di bawah levelnya serta memperbarui data/target RW tingkat kota. | Dibatasi level role (`canManage`) pada `UserPolicy` dan scope wilayah bila akun terikat ke kecamatan/kelurahan tertentu. |
| **Admin Kecamatan (Camat)** | `ADMIN-KECAMATAN` | Mengunggah daftar petugas kecamatan atau target RW dari rapat koordinasi kecamatan dalam format Excel beragam. | Terisolasi ketat pada `kecamatan_id` miliknya; baris dari kecamatan lain otomatis ditandai error otorisasi `SCOPE_VIOLATION` dan ditolak saat eksekusi. |
| **Admin Kelurahan (Lurah)** | `ADMIN-KELURAHAN` | Mengimpor daftar petugas RW dan target tagging harian di kelurahannya tanpa harus mengetik manual satu per satu. | Terisolasi ketat pada `kelurahan_id` miliknya (dan `kecamatan_id` induk); tidak dapat membuat role admin setara/lebih tinggi. |
| **Admin OPD (Konvergensi Fase 5)** | `ADMIN-OPD` | Menggunakan wizard seragam untuk dataset OPD milik instansinya. | Terkunci oleh `OpdScopeResolverService` (`pd_asal` -> `opd_id`). |

---

## 7. User Journeys Utama

### Journey A — Upload File Petugas dengan Format Kolom Bebas (Admin Kecamatan)
1. Camat membuka `/admin/data/user/user/list`, klik tombol **Import Excel**.
2. Mengunggah file Excel laporan rekap petugas di mana baris 1–3 berisi kop surat kecamatan, baris 4 berisi header (`NO`, `NAMA LENGKAP PETUGAS`, `WILAYAH KELURAHAN`, `NO RW`, `NOMOR WHATSAPP`, `PD ASAL`), dan tidak memiliki kolom `Kecamatan` maupun `Username`/`Email`.
3. Sistem memindai file via XML streaming, mendeteksi header di **baris ke-4**, dan menampilkan pratinjau sampel 15 baris teratas.
4. Mesin *Intelligent Mapping* memetakan `NAMA LENGKAP PETUGAS` -> `name` (99%), `WILAYAH KELURAHAN` -> `kelurahan_id` (97%), `NO RW` -> `rw` (96%), `NOMOR WHATSAPP` -> `no_wa` (98%), `PD ASAL` -> `pd_asal` (100%), dan otomatis menandai `NO` sebagai `SKIP` (kolom penomoran).
5. Karena akun Camat terikat pada Kecamatan `Bukit Raya` (atau kelurahan unik di Pekanbaru), `UserImportAdapter` menyimpulkan konteks `kecamatan_id` secara aman, memvalidasi bahwa seluruh kelurahan termasuk dalam `Bukit Raya`, mem-padding `rw` (`"5"` -> `"005"`), menormalisasi `no_wa` ke `62...`, dan meng-generate `username` + `email` otomatis untuk petugas baru.
6. Di tahap **Validasi & Pratinjau**, Camat melihat 3 petugas baru, 12 petugas update lokasi RW (dengan `.diff-pill` lama → baru), dan 25 petugas identik (auto-skip). Camat mengonfirmasi strategi **Upsert (Tambah Baru & Perbarui Perubahan)** dan memantau progres *Scheduler Task V.1.0* hingga laporan selesai.

### Journey B — Penanganan Typo & Pemekaran Wilayah pada 120 Baris (Bulk Region Correction)
1. `SUPER-ADMIN` mengunggah daftar 500 petugas dari Bapenda yang masih memakai nama lama `"Kec. Tampan"` untuk 80 baris dan salah ketik `"Sukajdi"` untuk 40 baris.
2. Pada **Step 4 — Normalisasi & Koreksi Wilayah**, sistem mengelompokkan nilai unik menjadi hanya **2 kelompok masalah**:
   - Kelompok 1: `Tampan | Tuah Karya` (80 baris) -> Sistem **tidak memilih otomatis** karena `"Tampan"` mekar menjadi `Binawidya` & `Tuah Madani`; sistem menampilkan kandidat `Tuah Madani > Tuah Karya` (berdasarkan kelurahan anak `Tuah Karya`!).
   - Kelompok 2: `Sukajdi | Kampung Tengah` (40 baris) -> Sistem memberi saran `Sukajadi > Kampung Tengah` (confidence 88%).
3. `SUPER-ADMIN` memilih wilayah target pada dropdown Select2 untuk masing-masing kelompok dan klik **Terapkan ke Kelompok** (1 klik untuk 80 baris, 1 klik untuk 40 baris). Seluruh koreksi dicatat sebagai audit `region_overrides` dan langsung mem-validasi ulang baris terkait.

### Journey C — Import Master Wilayah & Target Tagging RW (`/data/master/wilayah`)
1. `SUPER-ADMIN` membuka `/data/master/wilayah` dan klik **Import Wilayah & Target RW** di header.
2. Mengunggah Excel rekap target RW se-Kota Pekanbaru (`Kecamatan`, `Kelurahan`, `RW`, `Nama Wilayah RW`, `Target Tagging Harian`).
3. `RegionImportAdapter` memvalidasi hierarki 3 tingkat (`Kecamatan -> Kelurahan -> RegionalRw`), menormalisasi nomor RW menjadi 3 digit (`001`), mendeteksi mana RW yang sudah ada di `regional_rws` (akan memperbarui `target_final` + mencatat snapshot ke `regional_rw_target_histories` via `RegionalTargetService`) dan mana RW baru yang belum terdaftar.
4. Jika file memiliki baris per-RT (misal `RW 001` muncul di `RT 001`, `RT 002`, `RT 003`), adapter mendeteksi apakah target pada `RT` identik atau bertentangan, dan memberikan opsi agregasi yang aman ke tingkat `RW` tanpa menimbulkan duplikasi pada constraint `unique_rw_per_kelurahan`.
5. Setelah konfirmasi, eksekusi berjalan dan tampilan *Hierarchical Region Cards* otomatis ter-refresh menampilkan target & RW terbaru.

---

## 8. Functional Requirements (`FR`)

| ID | Kategori | Deskripsi Requirement | Prioritas |
|---|---|---|---|
| **FR-01** | Upload & Reader | Mendukung unggah `.xlsx`, `.xlsm`, `.xls`, dan `.csv` hingga 200 MB/file (konfigurasi per adapter), multi-file & multi-sheet, serta pemantauan transfer + pemindaian *real-time*. | P0 |
| **FR-02** | Sheet & Header Detection | Mendeteksi daftar worksheet (nama, baris, kolom) dan menebak posisi baris header (`1..30`) secara otomatis meskipun terdapat judul laporan, baris kosong, atau *merged cells*; menyediakan kontrol manual jika confidence `< 75%` atau pengguna ingin mengubah baris header. | P0 |
| **FR-03** | Smart Data Profiling | Menganalisis 100–500 baris sampel per kolom untuk mendeteksi persentase kosong, keunikan nilai, leading zero, dan klasifikasi tipe (`nik_16`, `phone_id`, `email`, `kemendagri_code`, `rw_rt`, `date`, `integer`, `decimal`, `boolean`, `text`). | P1 |
| **FR-04** | Field Schema Registry | Setiap adapter wajib mendaftarkan `FieldSchema` lengkap (key, label, tipe, required, aliases, normalizer, validator, relasi, identifier flag, editable flag, sensitivitas PII). | P0 |
| **FR-05** | Intelligent Column Mapping | Memetakan header file ke `FieldSchema` menggunakan kombinasi deterministik 8 lapis + *Confidence Scoring* (`High >= 90%`, `Medium 70–89%`, `Low < 70%`, `Unmapped`) dengan alasan pemetaan yang transparan. | P0 |
| **FR-06** | Anti-False-Positive Mapping | Mencegah auto-mapping berisiko tinggi akibat kemiripan tipe saja (misal kolom 16 digit NIK tidak boleh otomatis dipetakan ke `no_wa`). | P0 |
| **FR-07** | Manual Mapping & Conflict Guard | Menyediakan dropdown Select2 berfitur cari per kolom sumber, filter `mapped/unmapped`, pencarian field tujuan, opsi `Lewati Kolom (SKIP)`, dan pencegahan konflik dua kolom sumber memetakan satu field tujuan yang sama secara tidak sengaja. | P0 |
| **FR-08** | Mapping Profiles | Menyimpan, memuat, merekomendasikan otomatis (overlap header $\ge 70\%$), memversikan, dan menandai profil lama tidak kompatibel jika *schema version* atau *schema fingerprint* berubah. | P0 |
| **FR-09** | Normalization Pipeline | Menjalankan trim whitespace/zero-width chars, normalisasi kapital/tanda baca, HP `62`, tanggal multi-format & serial Excel, angka, leading zero identifier (`NIK`, `RW`, `RT`, kode wilayah), sanitasi `=`, serta menyimpan nilai asli, ternormalisasi, dan final secara terpisah. | P0 |
| **FR-10** | Intelligent Region Resolver | Menyelesaikan teks Kecamatan/Kelurahan/RW Pekanbaru (`kabupaten_id = 480`), menghapus prefix (`Kec.`, `Kel.`, anotasi `(Dahulu...)`), menangani singkatan/pemekaran (*Tampan*, *Rumbai Pesisir*), dan tidak melakukan *silent auto-correction* saat kandidat ambigu. | P0 |
| **FR-11** | Bulk Region Correction | Mengelompokkan baris bermasalah wilayah berdasarkan pasangan `(raw_kecamatan, raw_kelurahan)` unik agar pengguna dapat memperbaiki puluhan/ratusan baris sekaligus dalam satu klik, atau per baris, dengan audit trail override. | P0 |
| **FR-12** | Validation & Deduplication | Memvalidasi format field, kelengkapan kolom wajib, relasi parent-child wilayah, duplikat internal file (`duplicate_in_file`), duplikat database (`identical`, `update`, `conflict`), serta otorisasi scope per baris. | P0 |
| **FR-13** | Interactive Preview & Inline Edit | Menampilkan ringkasan KPI, filter status (`Semua`, `Valid`, `Warning`, `Error`, `Duplikat`, `Baru`, `Update`, `Dilewati`), pencarian teks, tabel matriks sticky berpaginasi, detail kesalahan per baris/kolom (nilai diterima vs diharapkan + saran), dan edit nilai staging langsung di preview untuk field yang diizinkan. | P0 |
| **FR-14** | Configurable Import Strategy | Mendukung pemilihan strategi yang diizinkan adapter (`insert_only`, `update_only`, `upsert`, `skip_duplicate`, `reject_duplicate`, `selective_merge`), dengan proteksi *non-destructive default* dan ringkasan dampak sebelum konfirmasi. | P0 |
| **FR-15** | Dry-Run Simulation | Menjalankan kalkulasi penuh hasil insert/update/skip/error/konflik pada staging tanpa melakukan commit ke tabel produksi. | P1 |
| **FR-16** | Async Queue Execution | Menjalankan eksekusi di background queue `bulk` menggunakan `TrackedJob` (`Scheduler Task V.1.0`) untuk beban besar dengan *Soft Time-Sliced Continuation*, pembaruan progres real-time, dan pencatatan di `scheduled_task_logs`. | P0 |
| **FR-17** | Import History, Report & Reprocessing | Menyimpan riwayat import lengkap, menyediakan unduhan laporan error `.xlsx` (terproteksi formula injection), serta tombol **"Impor Ulang Baris Gagal"** yang memvalidasi ulang baris gagal terhadap state DB terkini. | P0 |
| **FR-18** | User Import Adapter Parity | Mempertahankan 100% aturan `PetugasImport`, memperbaiki bug `404` & `syncWilayahNames()`, melindungi password user eksisting, dan mencegah overwrite kolom yang tidak dipetakan. | P0 |
| **FR-19** | Master Wilayah Adapter | Mendukung import `kecamatan` (opsional/validasi), `kelurahan` (atribut non-destruktif seperti `pos_code`), dan `regional_rws` (`rw`, `name`, `target_final`, `is_active` + histori snapshot `RegionalTargetService`) serta penolakan mutasi PK/delete/re-parenting berisiko. | P0 |

---

## 9. Non-Functional Requirements (`NFR`)

| ID | Kategori | Spesifikasi Target |
|---|---|---|
| **NFR-01** | **Performa Memori** | Pembacaan XML/CSV streaming pada upload, staging, dan eksekusi menggunakan konsumsi memori konstan (`< 64 MB` delta PHP heap untuk file 50.000 baris), menghindari loading seluruh workbook PhpSpreadsheet ke RAM untuk `.xlsx`/`.csv`. |
| **NFR-02** | **Query Budget & Zero N+1** | Initial render halaman host saat wizard tertutup wajib `<= 50 ms` dan `0` query staging tambahan; resolusi wilayah & pencarian duplikat menggunakan batch query (`whereIn` per 500 record) & in-memory lookup. |
| **NFR-03** | **Ketahanan HTTP & Antrean** | Livewire payload tidak pernah membawa seluruh baris file (`rows` disimpan di tabel staging PostgreSQL, hanya 10–50 baris per halaman yang di-render ke DOM); job eksekusi mendukung retry idempoten dan *time-slicing* (`420s` per slice). |
| **NFR-04** | **Keamanan Zero-Trust** | Target entitas diselesaikan via whitelist server (`ImportAdapterRegistry`), authorization diperiksa di UI, Livewire action, DAN background worker, file mentah disimpan di disk `private`, serta sanitasi XXE/Zip-Bomb/Formula Injection aktif. |
| **NFR-05** | **Integritas Data** | Tidak ada mutasi tabel produksi sebelum Step 6 dikonfirmasi; proteksi `schema_fingerprint` memblokir eksekusi jika definisi skema berubah pasca preview; proteksi idempotensi mencegah duplikasi saat double-submit atau retry job. |
| **NFR-06** | **Kepatuhan UI/UX SIDAK** | Konsisten 100% dengan `import-wizard.css`, 5 Quad-Ancestor Dark Mode Selectors, Select2 `minimumResultsForSearch: 0`, Livewire loading guard, dan responsive mobile (`>= 44x44px` touch targets, zero horizontal break). |

---

## 10. Aturan Bisnis Inti (*Business Rules*)

- **BR-01 (Whitelist Ketat):** Tidak ada kolom dari spreadsheet yang boleh langsung dimasukkan ke `Model::create($row)` atau `Model::update($row)`. Hanya key yang terdaftar dan berstatus `editable = true` di `FieldSchemaRegistry` yang diproses.
- **BR-02 (Partial Update Safety):** Pada strategi `update_only` atau `upsert`, field tujuan yang **tidak dipetakan** oleh pengguna di Step 3 **TIDAK BOLEH** ikut ditulis atau ditimpa dengan `null`/string kosong pada record eksisting.
- **BR-03 (Password Protection Invariant):** Untuk `UserImportAdapter`, import **DILARANG KERAS** mengubah, menimpa, atau mereset `password` pengguna yang sudah ada di database (`existingUser !== null`). Password hanya di-hash & diisi saat membuat user baru.
- **BR-04 (Preservasi Aturan `PetugasImport`):** Seluruh perilaku spesifik petugas (pembersihan awalan `=`, generator `username` cerdas termasuk `M.Akhyar`, suffix `_pdasal` bila nama sama tetapi `pd_asal` beda, generator `email` `@gmail.com`, normalisasi `no_wa` ke `62`, normalisasi `rw` 3-digit `002`, auto-assign role `USER`, sinkronisasi `kecamatan`/`kelurahan` text & ID) bersifat wajib.
- **BR-05 (No Silent Ambiguous Region Correction):** Apabila nama wilayah cocok ke lebih dari satu kandidat (misal `"Tampan"` ke `Binawidya` vs `Tuah Madani`, atau kelurahan dengan kemiripan skor `< 12%` selisih dari kandidat kedua), resolver wajib mengembalikan status `suggested`/`ambiguous` agar operator memilih secara eksplisit.
- **BR-06 (Proteksi Hierarki Master Wilayah):** `RegionImportAdapter` wajib memvalidasi bahwa `Kelurahan` berada di bawah `Kecamatan` yang benar. Pemindahan `kelurahan.kecamatan_id` atau `kecamatan.kabupaten_id` secara otomatis **DIBLOKIR** secara default karena berpotensi mengacaukan data historis `buildings`, `form_answer_locations`, dan laporan eksekutif.
- **BR-07 (Tidak Ada Penghapusan via Import):** Tidak ada adapter fase 1–4 yang boleh melakukan `DELETE` atau `soft-delete` record eksisting di database produksi melalui file Excel.
- **BR-08 (Audit Trail Lengkap):** Setiap eksekusi import wajib terekam di `import_jobs`, `scheduled_task_logs`, dan audit khusus entitas (misalnya `regional_rw_target_histories` saat mengubah `target_final` RW).

---

## 11. Ketergantungan (*Dependencies*) & Risiko

### 11.1. Ketergantungan Sistem
- **Infrastruktur Eksisting SIDAK**: Laravel 13, Livewire 4, PostgreSQL + PostGIS, Queue Worker pada koneksi aktif dengan queue `bulk` berjalan, Redis/Cache untuk `JobProgress` & Distributed Locks, serta aset kompilasi Vite (`resources/css/components/import-wizard.css`, `resources/js/components/import-wizard-dropzone.js`, jQuery Select2).
- **Layanan Internal yang Dipakai Ulang**: `SensitiveDataService`, `PiiCryptoService`, `AuthorizationService`, `OpdScopeResolverService`, `RegionalTargetService`, `WorkingCalendarService`, `UserActivityLogger`, dan `SchedulerTaskRecoveryService`.

### 11.2. Risiko & Strategi Mitigasi

| Risiko | Dampak | Probabilitas | Mitigasi dalam Rancangan |
|---|---|---|---|
| **R-01:** File Excel besar (`.xls` biner lama atau `.xlsx` tanpa `<dimension>`) memicu OOM | Tinggi | Sedang | Gunakan `XMLReader` O(1) streaming untuk `.xlsx`/`.xlsm` dan `fgetcsv` untuk `.csv`; untuk `.xls` biner gunakan `RowRangeReadFilter` chunk 2.000 baris + lepas `disconnectWorksheets()`; paksa konversi warning bila `.xls` melebihi 50 MB. |
| **R-02:** CSV mengubah NIK 16-digit menjadi notasi ilmiah `1.47101E+15` yang kehilangan 4 digit terakhir menjadi `0000` | Tinggi | Tinggi | Deteksi pola presisi hilang (`...0000` atau `E+` pada kolom NIK di CSV) dan tampilkan **Error/Warning Eksplisit** pada Step 2 & Step 5 agar operator tidak mengimpor NIK korup. |
| **R-03:** Regresi aturan bisnis `PetugasImport` saat migrasi ke `UserImportAdapter` | Tinggi | Sedang | Pertahankan `TableImportExcel` sementara di balik feature flag, buat test suite paritas 1-ke-1 membandingkan output `PetugasImport` vs `UserImportAdapter` sebelum cutover penuh. |
| **R-04:** Duplikasi RW atau kerusakan target histori pada Master Wilayah saat import file ber-kolom RT | Sedang | Tinggi | Agregasi & validasi konsistensi tingkat RW di `RegionImportAdapter` sebelum commit ke `regional_rws`, serta gunakan selalu `RegionalTargetService::updateTarget()` agar snapshot `regional_rw_target_histories` selalu tercipta. |
| **R-05:** Dua admin mengimpor file yang sama atau menimpa entitas yang sama bersamaan | Sedang | Sedang | Terapkan `idempotency_key` berbasis hash file + mapping dan `Cache::lock` per `(entity_type, scope_key)` pada fase eksekusi. |
