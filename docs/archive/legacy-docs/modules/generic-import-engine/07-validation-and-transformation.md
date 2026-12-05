# 07 — Validasi, Deteksi Cerdas, Normalisasi & Koreksi Kewilayahan

> **Dokumen:** 07-validation-and-transformation.md  
> **Cakupan:** Algoritma Deteksi Header Otomatis, *Smart Data Profiling*, *Intelligent Column Mapping* 8 Lapis, *Confidence Scoring*, Pipeline Normalisasi (termasuk 100% paritas `PetugasImport`), *Intelligent Region Resolver* Pekanbaru (`kabupaten_id = 480`), dan Deduplikasi Multi-Tingkat.

---

## 1. Algoritma Deteksi Baris Header Otomatis (`HeaderDetectionEngine`)

Mesin memindai **maksimal 30 baris pertama** ($r = 1 \dots 30$) dari worksheet aktif dan menghitung skor kelayakan header $S(r)$ untuk setiap baris. **Baris 1 tidak pernah diasumsikan otomatis sebagai header.**

### 1.1. Rumus Skor Heuristik Baris Header

Untuk setiap baris $r$:
$$S(r) = W_{\text{non\_empty}}(r) + W_{\text{text\_ratio}}(r) + W_{\text{schema\_match}}(r) + W_{\text{uniqueness}}(r) + W_{\text{next\_row\_transition}}(r) - P_{\text{banner}}(r)$$

| Komponen | Formula / Aturan Perhitungan | Bobot / Penalti |
|---|---|---|
| $W_{\text{non\_empty}}$ | $\text{filled\_cols}(r) \times 3$ — baris header memiliki banyak kolom terisi secara horizontal. | $+3$ per sel terisi |
| $W_{\text{text\_ratio}}$ | Rasio sel string non-angka murni (bukan nilai tanggal, kode murni, atau nomor urut). | $+2$ per sel string |
| $W_{\text{schema\_match}}$ | Jumlah sel yang cocok (exact atau token) terhadap kamus alias seluruh field pada `FieldSchemaRegistry` + kata kunci umum (`NO`, `NAMA`, `NIK`, `KECAMATAN`, `KELURAHAN`, `RW`, `HP`). | $+15$ per sel cocok schema |
| $W_{\text{uniqueness}}$ | Seluruh sel terisi pada baris $r$ bersifat unik (tidak ada nilai berulang dalam satu baris seperti pada data berulang). | $+10$ jika 100% unik |
| $W_{\text{next\_row\_transition}}$ | Baris $r+1$ (atau $r+2$ bila $r+1$ kosong) memiliki tipe data yang kontras (misal baris $r$ murni teks, sedangkan $r+1$ berisi angka urut `1`, nomor HP `08...`, atau 16-digit NIK). | $+15$ |
| $P_{\text{banner}}$ | Penalti judul/kop laporan: hanya 1–2 sel terisi di baris tersebut (atau satu sel ter-merge lebar `>= 3` kolom), atau mengandung frasa judul (`DAFTAR`, `LAPORAN`, `REKAPITULASI`, `PEMERINTAH KOTA`, `TAHUN 202...`). | $-30$ |

### 1.2. Konversi Skor ke *Header Confidence* & Penanganan Ambigu
- Setelah menemukan $r^* = \arg\max_r S(r)$ dengan $S_1$ (skor tertinggi) dan $S_2$ (skor kedua tertinggi):
  - **High Confidence ($\ge 80\%$):** $r^*$ memiliki $\ge 2$ kecocokan alias skema dan selisih margin $(S_1 - S_2) \ge 15$. Mesin otomatis memilih $r^*$.
  - **Medium / Low Confidence ($< 75\%$):** Misalnya seluruh header memakai kode internal asing atau tidak memiliki kecocokan alias. Sistem tetap menyarankan $r^*$, namun menampilkan **Banner Konfirmasi Wajib di Step 2** agar pengguna menunjuk baris header secara manual pada tabel inspektor 15 baris.

---

## 2. Smart Data Profiling (`DataProfilingService`)

Sebelum pemetaan kolom dijalankan, `DataProfilingService` menganalisis sampel hingga **200 baris pertama di bawah `header_row`** per kolom dan menghasilkan objek `ColumnProfile`:

| Tipe Profil (`inferred_type`) | Aturan Klasifikasi Sampel (Minimal $\ge 70\%$ Baris Non-Kosong Cocok) | Contoh Nilai Sampel |
|---|---|---|
| `nik_16` | 16 digit numerik murni (setelah trim / normalisasi `E+`), bukan diawali `08` / `628`. | `1471012304950001` |
| `phone_id` | Panjang 9–14 digit, diawali `08`, `+62`, `628`, atau format `(08xx) xxxx-xxxx`. | `081275001122`, `6281365009988` |
| `email` | Lolos `filter_var($v, FILTER_VALIDATE_EMAIL)`. | `akhyar@gmail.com` |
| `kemendagri_code` | Format kode wilayah `14.71.xx` atau `1471xxxxxxxx` (4/6/10 digit) atau 2–4 digit dengan leading zero (`01`, `1005`). | `1471071005`, `08`, `1012` |
| `rw_rt` | 1–3 digit (`1` s/d `099`) atau berpola `RW 001` / `RT 02`. | `002`, `5`, `RW 08` |
| `date` | Tanggal valid (`DD/MM/YYYY`, `YYYY-MM-DD`, serial Excel `30000..60000` dengan `numFmt` tanggal, atau bulan Indonesia). | `1995-04-23`, `23/04/1995` |
| `boolean` | Nilai dari himpunan `aktif/nonaktif`, `ya/tidak`, `true/false`, `1/0`. | `Aktif`, `1`, `Ya` |
| `integer` | Angka bulat non-leading-zero (selain `nik_16`, `phone_id`, `rw_rt`). | `45`, `120` |
| `decimal` | Angka desimal `.` atau `,`. | `0.507065`, `101.447779` |
| `text` | Default string umum. | `M. Akhyar`, `Tuah Karya` |

Setiap `ColumnProfile` juga mencatat: `empty_rate` (% kosong), `unique_rate` (% unik), `has_leading_zero` (boolean), `has_scientific_notation_warning` (boolean bila ditemukan pola `E+` pada CSV), dan `min_len`/`max_len`.

---

## 3. Pipeline *Intelligent Column Mapping* 8 Lapis

```mermaid
flowchart LR
    Col["Header Excel + ColumnProfile"] --> L1["L1: Mapping Profile History (>=70% Overlap)"]
    L1 -->|"Tidak cocok"| L2["L2: Exact Match (key / label / alias)"]
    L2 -->|"Tidak cocok"| L3["L3: Normalized Match (Tahan Typo Spasi & Simbol)"]
    L3 -->|"Tidak cocok"| L4["L4: Kamus Sinonim & Bahasa (ID / EN / Singkatan)"]
    L4 -->|"Tidak cocok"| L5["L5: Token Jaccard & Substring Context"]
    L5 -->|"Tidak cocok"| L6["L6: Fuzzy Similarity (similar_text & Levenshtein >= 75%)"]
    L6 --> L7["L7: Data Type Compatibility & Anti-False-Positive Gate"]
    L7 --> L8["L8: Optional AI Semantic Fallback (Pluggable, Non-Blocking)"]
    L8 --> Resolve["Bipartite Conflict Resolution & Confidence Tier"]
```

### 3.1. Penjelasan 8 Lapisan & Skor Keyakinan (*Confidence Scoring*)

| Lapisan | Mekanisme Pencocokan | Skor Dasar | Kategori (*Confidence Tier*) |
|---|---|---|---|
| **L1 — Saved Mapping Profile** | Jika pengguna memilih profil atau terdeteksi profil kompatibel (`header_signature` overlap $\ge 70\%$), terapkan target dari profil untuk kolom bernama sama. | `98%` | `High` ($\ge 90\%$) |
| **L2 — Exact Case-Insensitive Match** | `strtolower(trim($header))` cocok persis dengan `field.key`, `field.label`, atau salah satu entri di `field.aliases`. | `99%–100%` | `High` |
| **L3 — Aggressive Normalized Match** | Mengadaptasi `normalizeHeaderForMatch()` dari `OpdDynamicImportService`: buang semua karakter non-alfanumerik dan spasi (`"KELURAHA N"` → `"kelurahan"`, `"NO_W_A"` → `"nowa"`), lalu cocokkan dengan key/label/aliases yang dinormalisasi sama. | `95%` | `High` |
| **L4 — Synonym & Multi-Language Dictionary** | Normalisasi singkatan & sinonim terstruktur sebelum pencocokan token: `kec`/`nm_kec`/`district` → `kecamatan`, `kel`/`ds`/`desa`/`subdistrict` → `kelurahan`, `telp`/`hp`/`wa`/`whatsapp`/`phone` → `no_wa`, `full name`/`nama petugas` → `name`, `nomor induk` → `nik`. | `92%–96%` | `High` |
| **L5 — Token Overlap & Contextual Match** | Pecah header menjadi token kata (buang stopwords seperti `data`, `kolom`, `wilayah` secara berbobot), hitung Jaccard similarity terhadap token label & alias field (mis. `"Wilayah Kecamatan Petugas"` mengandung token `kecamatan`). | `75%–89%` | `Medium` (*Minta Konfirmasi*) |
| **L6 — Fuzzy String Similarity** | Kombinasi `similar_text` dan jarak *Levenshtein* ternormalisasi terhadap `normalized_header` minimal 4 karakter (e.g. `"Keamatan"` → `"Kecamatan"`). | `70%–84%` (jika $\ge 75\%$) / `< 70%` | `Medium` ($70\text{–}89\%$) atau `Low` ($< 70\%$) |
| **L7 — Data Type Profiling Gate (Wajib)** | Memverifikasi kecocokan `ColumnProfile.inferred_type` terhadap `FieldSchema.dataType`. Menaikkan skor $+5\%$ jika tipe selaras, **MENURUNKAN drastis ($-45\%$ hingga blokir)** jika tipe bertentangan! | Modifier `[-50, +5]` | Penentu final tier |
| **L8 — Optional AI-Assisted Hint** | Hanya dipanggil apabila **masih ada kolom `Unmapped` atau `Low`** DAN fitur AI diaktifkan di pengaturan sistem. Mengirimkan **hanya nama header + tipe profil (tanpa data PII baris)** ke adapter LLM; hasil AI dibatasi maksimal confidence `79%` (`Medium`) sehingga **selalu butuh konfirmasi manusia**. | Maks `79%` | `Medium` (Wajib Konfirmasi) |

### 3.2. Aturan Anti-False-Positive Kritis (L7 Gate)
> [!CAUTION]
> **Contoh Penolakan Otomatis:**
> 1. **Kolom `NO` / `NO URUT` / `#`** dengan nilai `1, 2, 3, ...` → otomatis ditandai `action = SKIP` (`Auto-Skip Kolom Penomoran`), **tidak boleh** masuk ke `rw`, `rt`, atau `target_final` kecuali nama headernya eksplisit menyebut `RW`/`RT`/`Target`.
> 2. **Kolom `NIK` vs `No. HP / WhatsApp`**: Meskipun keduanya bertipe digit angka, `nik` memiliki panjang tepat 16 digit (atau header mengandung `nik`/`ktp`/`induk`), sedangkan `no_wa` panjang 9–14 digit diawali `08`/`628`. Apabila ada header ambigu (misal `"Nomor Identitas"` atau `"No."`) dengan data 16 digit, L7 memblokir pemetaan otomatis ke `no_wa` dan menguncinya ke `Low` / `Unmapped` bila tidak cocok ke `nik`.
> 3. **Bipartite Conflict Prevention**: Apabila dua kolom sumber (misal `Telepon 1` dan `Telepon 2`) sama-sama mengarah ke `no_wa`, hanya kolom dengan skor tertinggi yang otomatis terikat; kolom kedua tetap berstatus `Unmapped` disertai saran alternatif agar pengguna memutuskan sendiri (tidak terjadi penimpaan tak sengaja).

---

## 4. Pipeline Normalisasi & Transformasi (`NormalizationAndTransformPipeline`)

Seluruh transformasi dijalankan secara non-destruktif; nilai asli di `raw_values` **tidak pernah diubah**, sementara hasil tiap tahap disimpan ke `normalized_values`.

### 4.1. Urutan Eksekusi Pipeline per Baris

1. **Stage 1 — Raw Formula & Invisible Character Sanitizer**:
   - Trim spasi awal/akhir, hapus zero-width characters (`\u{200B}`, `\u{FEFF}`), non-breaking space (`\u{00A0}` → spasi biasa), dan rapikan newline internal (`normalizeCellText` dari `OpdDynamicImportService`).
   - Sel string berawalan `'='` dikosongkan (`''`) sesuai kebijakan `PetugasImport::preTransform()` (dan hasil formula error `#REF!`, `#N/A` diubah jadi `null` + warning).
2. **Stage 2 — Type-Specific & Leading-Zero Normalizers**:
   - **Identifier Leading Zero (`NIK`, `NIP`, `Kode Wilayah`)**: Hapus karakter selain digit bila murni numerik, tangani scientific notation `.xlsx` (`number_format`), tolak notasi ilmiah CSV yang presisinya terpotong (`0000` di akhir → error), pertahankan string apa adanya tanpa `int` cast.
   - **RW / RT 3-Digit Padder (`pad_digits_3`)**: Ekstrak digit saja lalu `str_pad($digits, 3, '0', STR_PAD_LEFT)` (`"2"` → `"002"`, `"RW 08"` → `"008"`).
   - **Phone 62 Normalizer (`normalize_phone_62`)**: Hapus spasi/strip/plus; `08...` → `628...`; `62...` → tetap; tanpa awalan → `62...` (identik 100% dengan `PetugasImport::normalizePhone()`).
   - **Multi-Format Date Normalizer (`IndonesianDateNormalizer`)**: Konversi serial number Excel, ISO `YYYY-MM-DD`, `DD/MM/YYYY`, `DD-MM-YYYY`, serta nama bulan Indonesia (`Januari`..`Desember`, `Des`, `Agu`, `Mei`) menjadi standar `YYYY-MM-DD`.
   - **Case & Punctuation Normalizer**: Email dipaksa `strtolower`, Username dipaksa `strtolower` tanpa spasi/titik, enum seperti jenis kelamin (`L`/`P`) & status aktif (`true`/`false`) dinormalisasi via tabel alias.
3. **Stage 3 — Adapter Pre-Transform (`UserImportAdapter::preNormalizeRow`)**:
   - Menjalankan seluruh logika bisnis khusus `PetugasImport`:
     - **Generator `username`**: Bila `username` kosong dan `name` terisi:
       1. Sisipkan spasi setelah titik sebelum huruf: `preg_replace('/\.([a-zA-Z])/', '. $1', $namaLengkap)` (`"M.Akhyar"` → `"M. Akhyar"`).
       2. Pecah spasi; jika kata pertama $\le 2$ karakter atau mengandung `.`, hapus kata pertama.
       3. Ambil maksimal 2 kata pertama, gabung `_`, hapus `.`, `strtolower`. Fallback ke seluruh nama tanpa spasi/titik jika kosong.
     - **Disambiguasi Nama Sama + `pd_asal` Beda**: Diperbaiki agar cek dilakukan dalam **batch lookup + intra-batch map** (0 N+1 query!). Jika `LOWER(name)` sudah ada di DB atau muncul di baris sebelumnya dalam file yang sama dengan `pd_asal` berbeda, append `'_' . strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $pdAsal))` (dan angka urut `_2` bila masih bentrok).
     - **Generator `email`**: Bila `email` kosong dan `username` non-empty → `"{$username}@gmail.com"`.
     - **Preview Password User Baru**: Bila baris terklasifikasi **data baru** (`insert`), siapkan preview `($row['password'] ?: $row['username'].'123')`; **jika data eksisting (`update`), field `password` dikunci sebagai `[DIPERTAHANKAN]`**.

---

## 5. Intelligent Region Resolver & Bulk Region Correction

Menggabungkan dan menyempurnakan logika dari `PetugasImport` dan `RegionReconciliationService` menjadi satu layanan terpadu **`App\Services\Import\Region\IntelligentRegionResolver`** (terkunci default pada Kota Pekanbaru `kabupaten_id = 480`).

### 5.1. Struktur Indeks Memori (Zero N+1)
Saat konstruksi untuk satu `import_job` / batch worker, resolver memuat sekali dari DB (dan bisa di-cache 300 detik):
- **15 Kecamatan** Pekanbaru (`id`, `name`, `code`, `full_code`) → diindeks dalam `$kecamatanIndex` (normalized name, slug, kode).
- **83 Kelurahan** Pekanbaru (`id`, `kecamatan_id`, `name`, `code`, `full_code`, `pos_code`) → diindeks dalam `$kelurahanByKecamatanAndName` (`"{$kecId}|{$normKel}"`), `$kelurahanByName` (`"{$normKel}"` → array kandidat!), dan `$kelurahanByCode`.
- **328+ `RegionalRw`** (`id`, `kecamatan_id`, `kelurahan_id`, `rw`, `target_final`, `is_active`) → diindeks per `"{$kelId}|{$rw3Digit}"` (dimuat saat dibutuhkan oleh `RegionImportAdapter` atau assignment petugas).

### 5.2. Kamus Normalisasi & Pemekaran Historis Kota Pekanbaru

Fungsi `normalizeRegionText(?string $raw)`:
1. Lowercase & trim.
2. Hapus anotasi dalam kurung seperti `"(Dahulu kec Tampan)"` atau `"(Eks ...)"` (diwarisi dari `RegionReconciliationService.php:65`).
3. Hapus prefix administratif: `kecamatan`, `kec.`, `kec`, `kelurahan`, `kel.`, `kel`, `desa` di awal kata.
4. Normalisasi tanda baca (`._-/`) menjadi spasi tunggal.
5. **Kamus Variasi Ejaan Lokal Pekanbaru**:
   - `tuahmadani` ↔ `tuah madani`
   - `airdingin` ↔ `air dingin`
   - `rumbai` / `rumbai pesisir` → mengenali nama resmi DB `"Rumbai (Rumbai Pesisir)"`
   - `limapuluh` ↔ `lima puluh`
   - `pekanbaru kota` / `pku kota` → `pekanbaru kota`
6. **Peta Pemekaran Historis (Ambiguity Map — Wajib Anti Auto-Pick)**:
   - `"tampan"` → memetakan ke **2 kandidat resmi**: `[Binawidya, Tuah Madani]`.
   - `"rumbai pesisir"` (tanpa spesifikasi kelurahan) → memetakan ke kandidat `[Rumbai (Rumbai Pesisir), Rumbai Timur]`.

### 5.3. Matriks Keputusan Resolusi Wilayah

| Skenario Input Excel | Mekanisme Resolver | Status & Output |
|---|---|---|
| `Tampan` / `kec. tampan` / `TAMPAN` **dengan** Kelurahan `Tuah Karya` | `"Tampan"` memicu pemekaran `[Binawidya, Tuah Madani]`, tetapi Kelurahan `Tuah Karya` (anak unik `Tuah Madani`) mempersempit kandidat → **1 kandidat tunggal** (atau tampil di Step 4 sebagai `"Direkomendasikan Kuat: Tuah Madani > Tuah Karya"` bila berasal dari nama kecamatan lama). | `suggested` (Konfirmasi 1-klik di Step 4) atau `matched` jika flag *auto-resolve via unique child* diaktifkan adapter |
| `Tampan` **tanpa** Kelurahan (atau Kelurahan tidak dikenal) | Terdapat $> 1$ kecamatan kandidat (`Binawidya` & `Tuah Madani`). **DILARANG auto-correction!** | `ambiguous` (`needs_manual_correction`) — tampilkan kedua kandidat di Step 4 |
| `Sukajadi` + `Kampung Tengah` | Exact match di `$kecamatanIndex` & `$kelurahanByKecamatanAndName`. | `matched` (`100%`) |
| `Sukajdi` + `Kampung Tengah` | `similar_text("sukajdi", "sukajadi")` $\approx 93\%$, selisih dengan kandidat ke-2 $\ge 12\%$; ditambah Kelurahan `Kampung Tengah` mengonfirmasi `Sukajadi`. | `suggested` (`93%`, minta konfirmasi di Step 4; 1-klik terapkan ke kelompok) |
| `(Kecamatan kosong)` + `Simpang Tiga` | Kelurahan `Simpang Tiga` unik di Pekanbaru (hanya di `Bukit Raya`). Resolver menarik `kecamatan_id = Bukit Raya` secara aman. | `matched` (`95%`, inferred parent) |
| `Sukajadi` + `Simpang Tiga` | `Sukajadi` valid & `Simpang Tiga` valid, tetapi `Simpang Tiga.kecamatan_id !== Sukajadi.id`! | `hierarchy_mismatch` (Error blokir hingga diperbaiki di Step 4) |

### 5.4. Mekanisme Bulk Region Correction & Audit Trail
1. Pada Step 4, semua baris dengan `has_region_issue = true` dikelompokkan berdasarkan `region_pair_key` (`"{norm_kec}|{norm_kel}"`).
2. Saat pengguna memilih wilayah target (`kelurahan_id` → otomatis menentukan `kecamatan_id` induknya) dan menekan **"Terapkan ke Kelompok"**:
   - Sistem menyimpan pasangan ke `import_jobs.region_overrides[pairKey]`.
   - Satu query SQL massal meng-update seluruh baris `import_staging_rows` dengan `import_job_id = X AND region_pair_key = pairKey`: memperbarui `resolved_relations`, mencatat `manual_edits['region_correction'] = {raw_kec, raw_kel, resolved_kecamatan_id, resolved_kelurahan_id, actor_id, at}`, mengubah `has_region_issue = false`, dan menjalankan ulang validasi baris kelompok tersebut.
   - Nilai asli di `raw_values` tetap utuh 100%.

---

## 6. Validasi Multi-Tingkat & Deteksi Duplikasi (`ValidationAndDeduplicationEngine`)

Urutan validasi pada staging rows:
1. **Tier 1 — Format & Tipe Field (`FieldSchema.validationRules`)**: e.g. `name required`, `nik 16 digits`, `email valid`, `target_final integer 0..100000`, `rw regex /^[0-9]{3}$/`.
2. **Tier 2 — Relasi Hierarki & Scope Aktor**: Cek keberadaan FK wilayah & cek apakah baris berada dalam scope `kecamatan_id`/`kelurahan_id` milik aktor (`ScopeUser` / `RegionalRwPolicy`).
3. **Tier 3 — Deduplikasi Intra-File (`duplicate_in_file`)**:
   - Setiap baris dihitung `dedup_key_hash`:
     - `UserImportAdapter`: prioritas `nik_hash` (jika ada) → `username` → `email` → `sha256(lower(name) . '|' . lower(pd_asal))`.
     - `RegionImportAdapter`: `sha256(kelurahan_id . '|' . rw3Digit)` (setelah agregasi RT bila diaktifkan).
   - Jika `dedup_key_hash` muncul lebih dari 1 kali dalam `import_job` yang sama, baris kemunculan ke-2 dst ditandai `validation_status = 'duplicate_file'` beserta nomor baris sumber pertama (`"Duplikat dengan baris #14 dalam berkas ini"`).
4. **Tier 4 — Deduplikasi & Diff terhadap Database (`new`, `update`, `identical`, `conflict`)**:
   - Dilakukan via query batch (`500` record per chunk) dari `Adapter::findExistingBatch()`.
   - Membandingkan hanya field yang **dipetakan** (ditambah field turunan adapter seperti `kecamatan_id`/`kelurahan_id`):
     - Tidak ditemukan di DB → `row_action = 'insert'`.
     - Ditemukan di DB & ada perbedaan nilai → `row_action = 'update'`, membangun `diff_payload` human-readable (nama kecamatan/kelurahan, bukan angka ID).
     - Ditemukan di DB & seluruh atribut identik → `row_action = 'identical'`, `is_skipped = true`.
     - Ditemukan bentrok unik pada field berbeda (misal nama cocok user A, tetapi `email`/`nik` di file milik user B) → `validation_status = 'conflict'`.
   - **Larangan Auto-Merge Fuzzy**: Sesuai Section 10.4, engine **TIDAK PERNAH** melakukan auto-merge/update berdasarkan kemiripan nama teks (misal `"Ahmad Fauzi"` vs `"Ahmat Fauzi"`); pencocokan eksisting wajib deterministik pada identifier/composite key ter-normalisasi eksak.
