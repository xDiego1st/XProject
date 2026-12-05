# 06 — Alur Kerja Import Universal (*Import Workflow & Edge Cases*)

> **Dokumen:** 06-import-workflow.md  
> **Cakupan:** Alur lengkap Step 1–8, aturan transisi & *guard*, pemrosesan Multi-File & Multi-Sheet, kebijakan penanganan struktur spreadsheet kompleks (formula, merged cells, hidden rows, date serial, scientific notation, artefak PDF), *Dry Run*, dan *Reprocessing*.

---

## 1. Alur Tahapan Wizard 8-Langkah (*Step Transitions & Guards*)

| Tahap | Key | Tujuan Utama | Syarat Masuk (*Entry Guard*) | Syarat Lanjut (*Exit Guard*) |
|---|---|---|---|---|
| **Step 1** | `UPLOAD` | Unggah 1..N file Excel/CSV & pemindaian struktur awal | Aktor lolos `authorizeAccess()` adapter target | Minimal 1 file lolos MIME, ekstensi, ukuran, & keamanan arsip |
| **Step 2** | `CONFIGURE` | Pilih worksheet aktif, tentukan baris header, cek *Data Profiling* | `import_files` minimal 1 tersedia | Minimal 1 worksheet terpilih dan `header_row` valid (`1..30`) |
| **Step 3** | `MAPPING` | Auto-mapping 8 lapis, override manual, simpan/pakai profil | Headers non-kosong terbaca dari sheet acuan | **Semua field wajib** adapter terpetakan (atau tersedia dari scope aktor) & **0 konflik** duplicate mapping target |
| **Step 4** | `CORRECTION` | Normalisasi, rekonsiliasi wilayah, & koreksi kelompok | Pemetaan Step 3 terkonfirmasi & staging rows terbentuk | Tidak ada baris berstatus wilayah ambigu yang belum diputuskan jika kebijakan adapter mewajibkan resolusi *(atau siap diisolasi sebagai error/skip)* |
| **Step 5** | `PREVIEW` | Inspeksi validasi, diff, duplikasi, & edit inline staging | Pipeline validasi & deduplikasi selesai di staging | Minimal 1 baris potensial diproses *(atau user tetap boleh ekspor laporan error jika semua error)* |
| **Step 6** | `STRATEGY` | Pilih strategi import, jalankan *Dry Run*, & konfirmasi dampak | Pengguna berada di Preview valid & `schema_fingerprint` cocok | Strategi diizinkan adapter, checkbox konfirmasi dampak sensitif dicentang, dan tidak ada lock job duplikat aktif |
| **Step 7** | `EXECUTING` | Eksekusi asinkron `ExecuteGenericImportJob` + progress live | `ExecuteGenericImportJob` ter-dispatch ke queue `bulk` | Job mencapai status terminal (`completed`, `completed_with_errors`, `failed`, `cancelled`) |
| **Step 8** | `REPORT` | Ringkasan hasil, unduh laporan error, & *Reprocessing* | Status job terminal | Pengguna klik *Impor Baru*, *Impor Ulang Gagal*, atau *Tutup* |

> [!TIP]
> **Smart Fast-Forward untuk Pengalaman Ringkas:**  
> Meskipun mesin mendukung 8 langkah penuh, untuk file kecil yang bersih (`0` konflik mapping, `0` error/ambiguitas wilayah pada Step 4), UI menyediakan tombol pintas pada Step 3 langsung ke Step 5 dengan menandai Step 4 otomatis selesai (`Auto-Resolved ✓`) sehingga operator tidak merasa terbebani klik berlebih saat mengunggah data rapi.

---

## 2. Pemrosesan Multi-File & Multi-Sheet

Mengadopsi dan menyempurnakan fitur multi-file & multi-sheet dari `TableImportOpdExcel`:

1. **Multi-Sheet dalam Satu Workbook:**
   - Pada Step 2, sistem menampilkan seluruh worksheet beserta estimasi baris non-kosong (`total_rows`). Sheet kosong (`0` baris data) otomatis tidak dicentang, sedangkan sheet berisi data dicentang secara default.
   - Satu sheet ditunjuk sebagai **Acuan Header (`active_sheet`)**.
   - Ketika sistem melakukan staging (Step 3 → Step 4), untuk setiap sheet terpilih lainnya:
     - Engine membaca baris `header_row` sheet tersebut dan mencocokkan nama headernya dengan `import_mappings` (pencocokan berbasis *normalized header name*, bukan semata posisi huruf kolom!).
     - **Keuntungan:** Jika di `Sheet Januari` kolom `NO WA` ada di kolom `C`, sedangkan di `Sheet Februari` berada di kolom `E`, engine tetap dapat memetakannya ke `no_wa` secara otomatis.
     - Apabila suatu sheet memiliki struktur header yang sama sekali tidak kompatibel (`< 50%` kolom terpetakan cocok dan kehilangan field wajib), sheet tersebut **ditolak dengan warning spesifik per sheet** (tidak mengimpor data sampah secara diam-diam).
2. **Multi-File Upload:**
   - Berlaku aturan konsistensi berbasis nama header ter-normalisasi antar-file; setiap baris staging menyimpan provenance `import_file_id`, `sheet_name`, dan `source_row_number` untuk pelacakan audit dan laporan error.
3. **Evaluasi Multi-Sheet Relasional (Berbeda Entitas per Sheet):**
   - Sesuai panduan Section 10.2, apabila sebuah workbook memiliki sheet `Kecamatan`, sheet `Kelurahan`, dan sheet `RW` secara terpisah, **engine tidak memaksakan multi-sheet relational transaction gabungan dalam satu job** karena meningkatkan risiko kegagalan parsial antar-tabel yang rumit. Sebagai gantinya, pengguna mengimpor satu jenis entitas/hierarki dalam satu sesi `import_job` (atau menggunakan 1 sheet denormalized `Kecamatan | Kelurahan | RW | Target` yang langsung diselesaikan bertingkat oleh `RegionImportAdapter`).

---

## 3. Kebijakan Penanganan Struktur Excel Tidak Lazim (*Cell & Formula Policy*)

| Kasus Khusus Spreadsheet | Kebijakan Sistem pada Generic Import Engine | Implementasi Teknis |
|---|---|---|
| **1. Formula Cells & Cached Values** | Ambil **nilai hasil kalkulasi yang tersimpan (*cached value*)** pada file `.xlsx` (XML node `<v>`) untuk formula biasa seperti `=CONCAT(...)` atau `=VLOOKUP(...)`. Namun, **tolak/kosongkan** apabila sel dimulai dengan string literal `'='` di CSV atau bila hasil formula adalah error Excel (`#REF!`, `#DIV/0!`, `#VALUE!`, `#NAME?`, `#N/A`), tandai dengan warning/error sel. | Pada `XMLReader`, `<c>` dengan `<f>` tetap memiliki `<v>` cached value; jika `<c t="e">` (error) atau `<v>` error Excel → konversi ke `null` + catat warning `EXCEL_FORMULA_ERROR`. |
| **2. Formula Injection (CSV/Excel Security)** | Seluruh teks yang diawali `=`, `+` *(kecuali nomor HP valid seperti `+62...`)*, `-` *(kecuali angka negatif/koordinat)*, `@` saat ditulis ke **file laporan ekspor** wajib diberi prefix kutip tunggal `'` atau disanitasi pada tahap ekspor. Pada saat baca input Petugas/Umum, teks diawali `'='` dikosongkan sesuai aturan `PetugasImport`. | Helper `FormulaInjectionSanitizer::sanitizeForImport()` & `sanitizeForExport()`. |
| **3. Merged Cells** | **Di Baris Header:** Mendukung *horizontal merged header* (e.g. sel `D3:E3` `"Wilayah"` di atas `D4` `"Kecamatan"` dan `E4` `"Kelurahan"` digabung menjadi konteks `"Wilayah - Kecamatan"` & `"Wilayah - Kelurahan"` untuk membantu mapping!). **Di Baris Data:** Tidak melakukan *fill-down* otomatis pada sel merge vertikal secara buta karena berisiko menggandakan identitas orang; adapter dapat mengaktifkan `fillDownMergedParentColumns` secara eksplisit hanya bila relevan (misal pada tabel Master Wilayah di mana nama Kecamatan di-merge ke beberapa baris Kelurahan). | Baca tag `<mergeCells>` pada sheet XML (untuk `.xlsx`) atau `$sheet->getMergeCells()` (untuk `.xls`) saat fase Step 2 inspeksi header. |
| **4. Hidden Rows & Hidden Columns** | Secara default **tetap dibaca** tetapi diberi badge informasi di Step 2 (`"Terdeteksi 14 baris tersembunyi & 2 kolom tersembunyi"`), dengan checkbox *"Abaikan baris & kolom tersembunyi"* yang dapat diaktifkan pengguna. | XML attribute `<row hidden="1">` dan `<col hidden="1">`. |
| **5. Empty Rows & Trailing Blank Columns** | Baris yang seluruh sel terpetakannya kosong otomatis dilewati saat staging. Kolom kosong tanpa header & tanpa data sampel tidak ditampilkan di tabel mapping agar tidak mengotori UI. | Pruning kolom kosong dan empty row check di `StreamingSpreadsheetReader`. |
| **6. Duplicate Headers** | Jika dalam satu sheet terdapat dua header sama (misal dua kolom bernama `"Nama"` atau `"Keterangan"`), mesin **tidak menimpa** key pertama, melainkan membedakan key internal dengan akhiran huruf kolom (`Nama [Kolom C]` dan `Nama [Kolom G]`) dan menampilkan badge peringatan `Header Duplikat`. | Penamaan unik berbasis `column_letter` pada Step 2 & `import_mappings`. |
| **7. Excel Date Serial & Multi-Format Tanggal** | Excel menyimpan tanggal sebagai angka serial sejak `1900-01-01` (e.g. `45628`). Engine memeriksa format gaya (`numFmtId` di `xl/styles.xml`) **atau** konteks tipe field `FieldDataType::Date` untuk mengonversi serial `PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject()` serta mendukung format `DD/MM/YYYY`, `DD-MM-YYYY`, `YYYY-MM-DD`, dan bulan Indonesia (`12 Januari 1990`). | `IndonesianDateNormalizer`. |
| **8. Numeric Identifier & Leading Zero (`NIK`, `RW`, `RT`, Kode)** | **DILARANG** melakukan *type-casting* ke `int`/`float` pada identifier. Pada `.xlsx`, nilai string atau format teks `002` dipertahankan apa adanya. Jika Excel menyimpan angka biasa (`2` untuk RW `002`), normalizer `pad_digits_3` memulihkannya. Jika file CSV mengandung notasi ilmiah (`1.47101E+15` atau `1,47101E+15`), deteksi pola `E+` dan tampilkan **Error Kritis** karena Excel sudah menghancurkan 4 digit terakhir menjadi `0000` saat ekspor CSV! | `IdentifierLeadingZeroNormalizer` + `ScientificNotationDetector`. |
| **9. Pergeseran Kolom & Baris Pecahan (Artefak PDF→Excel)** | Mewarisi kemampuan teruji dari `OpdDynamicImportService`: deteksi pergeseran kolom terhadap kolom identifier primer dan penggabungan baris lanjutan (*continuation row*) bila adapter mengaktifkan `repairPdfArtifacts = true`. | `PdfArtifactRepairer` opsional per adapter. |

---

## 4. Alur *Dry Run Simulation* (Simulasi Tanpa Mutasi Produksi)

Pengguna pada **Step 6** dapat menekan **"Jalankan Simulasi (Dry Run)"** sebelum menjalankan import sungguhan:

1. Engine men-set `import_jobs.is_dry_run = true`.
2. Membaca seluruh baris di `import_staging_rows` (menggunakan logika strategi yang dipilih: `insert_only`, `update_only`, `upsert`, `skip_duplicate`, `reject_duplicate`).
3. Menjalankan simulasi lengkap *database constraint check*, *scope authorization check* per baris, *parent-child hierarchy check*, dan *unique key collision check* (termasuk mendeteksi tabrakan `email` / `username` yang akan ter-generate antar baris baru dalam batch!).
4. Menghasilkan **Dry Run Impact Report** secara instan (sinkron untuk $\le 2.500$ baris; via queue untuk $> 2.500$ baris):
   - Estimasi `Akan Di-Insert`: X baris
   - Estimasi `Akan Di-Update`: Y baris (beserta rincian jumlah field yang berubah)
   - Estimasi `Akan Di-Skip`: Z baris
   - Estimasi `Akan Gagal saat Eksekusi DB`: W baris (beserta alasan spesifik)
   - Peringatan dampak relasi (e.g. *"32 target harian RW akan berubah dan tercatat pada riwayat target"*).
5. Tidak ada satu pun query `INSERT`/`UPDATE`/`DELETE` yang dijalankan ke tabel `users`, `kecamatan`, `kelurahan`, `regional_rws`, atau `regional_rw_target_histories`.

---

## 5. Alur *Import History*, Unduh Laporan Error, & *Reprocessing*

### 5.1. Pencatatan Riwayat Import
Setiap sesi import yang sudah melewati Step 1 tercatat di `import_jobs`. Pengguna yang berwenang dapat melihat daftar riwayat dengan filter berdasarkan `entity_type`, `status`, rentang tanggal, dan nama berkas.

### 5.2. Unduh Laporan Baris Gagal (*Error Report Export*)
Ketika job selesai dengan status `completed_with_errors` atau `failed` (atau saat pratinjau menemukan error):
- `ImportReportExportService` men-stream baris dari `import_staging_rows` dengan `validation_status IN ('error', 'conflict', 'duplicate_file', 'duplicate_db')` atau `execution_status = 'failed'`.
- Menghasilkan berkas `.xlsx` dengan struktur:
  - Semua kolom asli yang diunggah pengguna (menggunakan `raw_values` agar mudah diperbaiki).
  - Ditambah 3 kolom di kanan: `STATUS_PROSES`, `KOLOM_BERMASALAH`, dan `PESAN_ERROR_DAN_SARAN`.
  - Seluruh nilai sel dilewatkan `FormulaInjectionSanitizer::sanitizeForExport()` sebelum ditulis ke `PhpOffice\PhpSpreadsheet`.

### 5.3. *Reprocessing* Baris Gagal (Tanpa Upload Ulang)
Pengguna dapat mengklik **"Impor Ulang Baris Gagal"** dari Step 8 maupun Modal Riwayat Import:
1. Engine memeriksa apakah `import_staging_rows` untuk `parent_job_id` masih tersedia (belum kedaluwarsa 7 hari) dan masih ada baris dengan `execution_status = 'failed'` atau `validation_status = 'error'`.
2. Sistem membuat `import_job` baru dengan `parent_job_id = old_job.id`, menyalin `import_mappings` dan `region_overrides`, serta menyalin **hanya baris yang gagal/error** ke `import_staging_rows` milik job baru (mengambil `raw_values` + `manual_edits` yang sudah ada).
3. Engine secara otomatis menjalankan ulang **`ValidationAndDeduplicationEngine` terhadap kondisi database produksi TERKINI** (karena antara waktu gagal dan waktu reprocess bisa jadi master kelurahan sudah ditambahkan atau user lain sudah dibuat).
4. Pengguna diarahkan langsung ke **Step 4 / Step 5** pada job baru untuk memperbaiki sisa masalah atau mengeksekusi ulang.
