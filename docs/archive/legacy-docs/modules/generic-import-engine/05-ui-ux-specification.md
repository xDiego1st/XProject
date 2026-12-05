# 05 — Spesifikasi Desain UI/UX (*UI/UX Specification*)

> **Dokumen:** 05-ui-ux-specification.md  
> **Acuan Visual Utama:** Halaman **Import Integrasi Data OPD** (`/opd/import`) + Komponen Reusable `.agents/rules/30-components/import-wizard-standard.md`  
> **Design System:** DashLite Bootstrap 5 + `resources/css/components/import-wizard.css` (`.iw-*`) + Dual-Theme (Light Mode & 5 Quad-Ancestor Dark Mode Selectors)

---

## 1. Standar & Kepatuhan Visual Wajib SIDAK

Seluruh antarmuka **Generic Import Engine** (`UniversalImportWizard`) **DILARANG** tampil sebagai antarmuka generik yang berbeda dari SIDAK. Seluruh elemen visual wajib menggunakan komponen terstandar SIDAK:

1. **Shell & Komponen Reusable Import (`resources/views/components/custom/import/`)**:
   - `<x-custom.import.wizard-shell>` — kartu utama beraksen gradien atas (`accent="indigo"` untuk Petugas, `accent="cyan"` atau `"primary"` untuk Master Wilayah), hero badge NioIcon (`ni-*`), header tools (*Riwayat Import*, *Unduh Template*, *Reset/Tutup*), serta overlay pemrosesan `.iw-overlay` (`.iw-pulse-orb` + `.iw-shimmer-bar`).
   - `<x-custom.import.stepper>` — stepper horizontal scrollable 8 tahap tanpa *line wrapping*, dengan `.iw-step-badge` (`28px x 28px`, flex-centered), centang hijau otomatis untuk tahap selesai, dan klik mundur (`allowStepBack`) ke tahap sebelumnya yang sudah selesai.
   - `<x-custom.import.dropzone>` — area *drag-and-drop* interaktif dengan Alpine factory `importWizardDropzone()`, chip format file (`.badge.iw-chip-*`), daftar file terpilih + ukuran, dan *2-Phase Scanner Progress Box* (Tahap 1 Transfer Upload → Tahap 2 Live Server Scanning).
   - `<x-custom.import.step-footer>` — footer tombol navigasi `left` (*Kembali / Batal*) dan `right` (*Lanjut / Konfirmasi*).
2. **Standar Dual-Theme (5 Quad-Ancestor Dark Mode Selectors)**:
   - Seluruh class CSS baru untuk mapper, region reconciliation, preview matrix, dan drawer diletakkan di `resources/css/components/import-wizard.css` (di-compile via Vite; **dilarang** menaruh blok `<style>` besar di Blade!).
   - Setiap permukaan kartu, tabel, badge, modal, Select2, dan row highlight **WAJIB** menyediakan aturan Dark Mode untuk kelima selector: `.dark-mode`, `[data-theme="dark"]`, `[data-bs-theme="dark"]`, `html.dark-mode`, dan `body.dark-mode`.
   - Badge lunak wajib memakai compound selector `.badge.<custom-class>` dengan `--bs-badge-color` dan `!important` agar tidak tertimpa putih oleh `vendor.css`.
3. **Standar Select2 dengan Kotak Pencarian Aktif**:
   - **SETIAP** elemen `<select>` pada mapping target field, pemilih profil, selector sheet/header, filter pratinjau/koreksi wilayah, serta dropdown wilayah di Step 4 **WAJIB** memakai Select2 dengan `data-search="on"` dan `minimumResultsForSearch: 0` (dibungkus `<div wire:ignore wire:key="...">` + Alpine `mountSelect2` auto-retry; dan menyertakan `dropdownParent` jika berada di dalam Bootstrap Modal).
4. **Standar Livewire Loading States & Client-Side Modals**:
   - Setiap tombol aksi Livewire (`wire:click`, `type="submit"`) **WAJIB** memiliki `wire:loading`, `wire:loading.remove`, `wire:loading.attr="disabled"`, `wire:target="<methodSpesifik>"`, dan `style="display: none;"`.
   - **DILARANG** menaruh `.d-flex`, `.d-inline-flex`, `.d-block` langsung pada elemen host `wire:loading` (bungkus elemen flex di dalamnya agar tidak muncul prematur sebelum hidrasi Livewire).
   - Modal konfirmasi / detail baris / riwayat import dibuka **client-side** (`data-bs-toggle="modal"` atau Alpine/JS dispatch) jika tidak memerlukan pre-fetch server sebelum tampil; bila membutuhkan fetch row detail, gunakan loading spinner di dalam modal body.
5. **Canonical Table Pagination & Scheduler Dock**:
   - Tabel pratinjau Step 5 dan tabel Riwayat Import memakai `<x-custom.table.pagination :paginator="$records" />`.
   - Bottom view selalu menyertakan `<x-custom.job-progress-overlay />` untuk memantau eksekusi asinkron *Scheduler Task V.1.0*.

---

## 2. Integrasi pada Halaman Target Eksisting

### 2.1. Halaman Data Petugas (`/admin/data/user/user/list`)
- **Host Component:** `App\Livewire\Data\TableUserList` (`resources/views/livewire/data/table-user-list.blade.php`).
- **Perubahan pada Header Tools (`table-user-list.blade.php:61-67`):**
  - Tombol `"Import Excel"` dilindungi `@can('create', App\Models\User::class)` dan dilengkapi tombol sekunder `"Riwayat Import"` (`data-bs-toggle="modal" data-bs-target="#modalImportHistory_petugas"`).
  - Klik `"Import Excel"` memicu `wire:click="showImport"` → membuka panel collapsible `<livewire:import.universal-import-wizard entity="petugas" />` tepat di posisi `<livewire:data.table-import-excel type="petugas" />` (di atas kartu tabel pengguna) — **tidak meninggalkan halaman**, tetap terhubung dengan event `reloadTable`.

### 2.2. Halaman Master Wilayah (`/data/master/wilayah`)
- **Host Component:** `App\Livewire\System\MasterWilayahIndex` (`resources/views/livewire/system/master-wilayah-index.blade.php`).
- **Prinsip Pelestarian Hierarchical Region Cards:**
  - Sesuai aturan arsitektur Master Wilayah, halaman `/data/master/wilayah` **WAJIB** mempertahankan 6 Metric Cards Deck, toolbar periode/pencarian, dan *Hierarchical Region Cards* (`KOTA PEKANBARU → KECAMATAN → KELURAHAN → RW`).
  - Pada `<x-custom.table.executive-header>` `<x-slot:actions>`, ditambahkan tombol `"Import Wilayah & Target RW"` (dibatasi `@can('create', \App\Models\Wilayah\RegionalRw::class)`).
  - Saat diklik, panel collapsible `<livewire:import.universal-import-wizard entity="master_wilayah" />` muncul halus (`iw-animate-fade-down`) tepat di antara Executive Header dan Metric Cards Deck. Ketika ditutup atau eksekusi selesai, event `refreshMasterWilayahHierarchy` menyegarkan Metric Cards & kartu hierarki secara otomatis.
  - **Progressive App-Shell Compliance:** Saat wizard dalam kondisi tertutup (`$showWizard = false`), `UniversalImportWizard` melakukan **0 query SQL** dan **0 render staging** saat halaman pertama kali dimuat (`< 5 ms` overhead).

---

## 3. Spesifikasi Wireframe & Interaksi 8 Tahap Wizard

### Navigasi Stepper Utama (Header Card Wizard)
```text
+---------------------------------------------------------------------------------------------------+
| [Icon] Import Data Dinamis — Entitas: Data Petugas (User)   [Schema-Aware]                        |
|        Unggah Excel/CSV dengan format kolom fleksibel dan pemetaan cerdas                         |
|                                               [Riwayat Import] [Unduh Template] [Ulangi] [Tutup]  |
+---------------------------------------------------------------------------------------------------+
| (✓) Unggah ── (✓) Konfigurasi ── (3) Petakan Kolom ── (4) Wilayah ── (5) Pratinjau ── ... ── (8) |
+---------------------------------------------------------------------------------------------------+
```
- Langkah berstatus `completed` dapat diklik kembali apabila pengguna belum masuk tahap eksekusi (`executing`).
- Indikator khusus **Perlu Perhatian** (titik amber) muncul pada label Step 3 jika masih ada field wajib belum dipetakan atau confidence rendah, dan pada Step 4 jika ada baris dengan ketidakcocokan wilayah.

---

### STEP 1 — Unggah Berkas (*Upload File*)

**Struktur Layout:**
1. *Optional Resume Banner* (`beforeStepper`): Jika pengguna memiliki draft job yang belum selesai (`status IN ('uploaded','configured','mapped','ready')` dalam 24 jam terakhir), tampilkan alert dengan tombol **"Lanjutkan Sesi Sebelumnya"** atau **"Mulai Sesi Baru"**.
2. `<x-custom.import.dropzone>` dengan dukungan multi-file `.xlsx`, `.xlsm`, `.xls`, `.csv` (maks 200 MB/file, tergantung konfigurasi `config/import.php`).
3. Saat upload & scanning berjalan, dropzone berganti ke **2-Phase Live Scanner Card**:
   - **Fase 1:** Progress transfer browser → server (`uploadProgress %`).
   - **Fase 2:** Live server scan progress polling (`/internal/import/scan-progress/{token}` atau Livewire `#[Renderless]`) dengan *4-Stage Scanner Pills*: `1. Unggah` → `2. Lembar Kerja` → `3. Baris Header` → `4. Profil Kolom`.
4. Footer bantuan: Tombol **"Unduh Format Contoh (.xlsx)"** yang men-generate template dinamis langsung dari `FieldSchemaRegistry` adapter aktif beserta 1 baris contoh dummy valid.

```text
+---------------------------------------------------------------------------------------------------+
|  +---------------------------------------------------------------------------------------------+  |
|  |                                    [ Cloud Upload Icon ]                                    |  |
|  |                 Seret & Lepaskan Berkas Excel / CSV di Sini, atau Pilih File                |  |
|  |        Format didukung: [.xlsx / .xls]  [.csv]  [Multi-Sheet]  [Maks 200 MB / File]         |  |
|  |                                                                                             |  |
|  |                      [ Choose Files ...                  ]  (Browse)                        |  |
|  |                      ------------------------------------------------                       |  |
|  |                      Belum memiliki acuan? [Unduh Contoh Format (.xlsx)]                    |  |
|  +---------------------------------------------------------------------------------------------+  |
|  (i) Deteksi Cerdas: Baris judul di atas tabel & variasi nama kolom akan dikenali otomatis.     |
+---------------------------------------------------------------------------------------------------+
```

---

### STEP 2 — Deteksi & Konfigurasi (*Detect & Configure*)

**Tujuan:** Memberi visibilitas & kendali manual penuh atas worksheet terpilih, posisi baris header (menangani kasus judul laporan di baris 1–3 dan header di baris 4), serta hasil *Smart Data Profiling*.

**Komponen & Interaksi:**
1. **Kartu File & Worksheet Selector:** Menampilkan setiap berkas terunggah (nama, ukuran, SHA-256 ringkas), checkbox worksheet yang akan diimpor, estimasi jumlah baris per sheet, serta tombol `[Jadikan Acuan Header]`.
2. **Kontrol Baris Header & Opsi Pembacaan:**
   - Input angka **Posisi Baris Header (`1..30`)** + tombol **"Deteksi Otomatis Ulang"**.
   - Badge indikator: e.g. `Header Terdeteksi Otomatis: Baris 4 (Keyakinan: 95%)` atau warning amber `Header Kurang Meyakinkan (62%) — Silakan Pilih Baris Header di Bawah`.
   - Switch opsional: `Abaikan baris & kolom tersembunyi (hidden)`.
3. **Tabel Inspektor 15 Baris Pertama (*Raw Sheet Inspector*):**
   - Menampilkan baris `1..15` dari worksheet acuan secara compact dengan label status di kolom paling kiri:
     - Baris `1..headerRow-1`: badge abu `Judul / Diabaikan` (latar netral redup).
     - Baris `headerRow`: highlight aksen indigo + badge `BARIS HEADER AKTIF` + tombol radio *"Pilih sbg Header"* di tiap baris sehingga pengguna cukup 1 klik untuk memindahkan posisi header jika tebakan mesin meleset!
     - Baris `> headerRow`: badge hijau `Data Sampel`.
4. **Ringkasan Profil Kolom Terdeteksi:** Menampilkan jumlah kolom header terisi, kolom kosong yang diabaikan, potensi header duplikat (otomatis diberi penanda disambiguasi `Nama (Kolom C)` vs `Nama (Kolom F)`), serta deteksi pola sensitif (e.g. peringatan keras bila kolom NIK terdeteksi berformat `E+` / `0000` terpotong dari CSV).

```text
+---------------------------------------------------------------------------------------------------+
| File: rekap_petugas_kecamatan.xlsx (420 KB)    Header: [Baris 4 v] [Deteksi Ulang]                |
| Sheet Terpilih: [x] Data Petugas (~312 baris)   [ ] Rekapitulasi Kosong (0 baris)                 |
| [x] Abaikan baris/kolom tersembunyi                                                               |
+---------------------------------------------------------------------------------------------------+
| INSPEKTOR 15 BARIS PERTAMA (Klik "Jadikan Header" jika posisi header berbeda)                      |
| Baris | Status        | Kol A | Kol B               | Kol C       | Kol D       | Kol E          |
|   1   | Diabaikan     |       | DATA PETUGAS...     |             |             |                |
|   2   | Diabaikan     |       | KOTA PEKANBARU      |             |             |                |
|   3   | Kosong        |       |                     |             |             |                |
|  [4]  | [HEADER AKTIF]| NO    | NAMA LENGKAP        | KEC         | KEL         | NOMOR WHATSAPP |
|   5   | Data Sampel   | 1     | M.Akhyar            | Tampan      | Tuah Karya  | 081275001122   |
|   6   | Data Sampel   | 2     | Siti Aminah         | Sukajdi     | Kampung Tgh | 6281365009988  |
+---------------------------------------------------------------------------------------------------+
| [< Kembali ke Unggah]                                      [Lanjut ke Pemetaan Kolom >]           |
+---------------------------------------------------------------------------------------------------+
```

---

### STEP 3 — Petakan Kolom (*Map Columns*)

**Mengikuti pola visual `table-opd-mapper` pada Import OPD**, diperkaya dengan fitur produktivitas untuk file dengan puluhan hingga ratusan kolom:

1. **Mapping Toolbar (Sticky di atas tabel mapper):**
   - **Mapping Profile Selector (Select2 search):** Pilih profil tersimpan (*"Format Petugas Kecamatan"*) atau tampilkan banner hijau bila profil cocok otomatis (`header overlap >= 70%`). Jika profil lama tidak kompatibel dengan `schema_fingerprint` terkini, tampilkan badge merah `Tidak Kompatibel (Skema Berubah)`.
   - **Search & Filter Kolom:** Input cari nama header/field + filter pill: `Semua (12)` | `Terpetakan (8)` | `Perlu Konfirmasi (2)` | `Belum Dipetakan (1)` | `Dilewati (1)`.
   - **Quick Actions:** `Auto-Petakan Ulang`, `Bersihkan Mapping`, dan `Tampilkan/Tutup Grup Field` (*Collapsible Required vs Optional checklist*).
2. **Checklist Kelengkapan Field Wajib (*Required Schema Pills*):**
   - Baris chip di atas tabel menunjukkan semua field wajib adapter (`name`, `kecamatan_id`, `kelurahan_id` pada Petugas; `kecamatan`, `kelurahan`, `rw` pada Wilayah) dengan status hijau `✓ Terpetakan` atau merah `✗ Belum Dipetakan`. **Tombol Lanjut dinonaktifkan (`disabled`)** selama masih ada field wajib yang belum dipetakan (kecuali `kecamatan_id` untuk user scope `ADMIN-KECAMATAN`/`ADMIN-KELURAHAN` yang di-inject dari akun aktor).
3. **Tabel Pemetaan Kolom (`table-iw-mapper`, Sticky `<thead>`):**
   - **Kolom 1 — Kolom Excel:** Badge huruf kolom (`A`, `B`, ...).
   - **Kolom 2 — Header & Tipe Terdeteksi:** Nama header file + chip tipe data (`Teks`, `NIK 16-Digit`, `No. HP`, `Tanggal`, `Angka`) + statistik ringkas (`0% kosong · 98% unik`).
   - **Kolom 3 — Contoh Nilai (3 Sampel):** Menampilkan hingga 3 nilai sampel dari baris data dengan monospace chip + tooltip nilai lengkap.
   - **Kolom 4 — Field Tujuan (`Select2` wajib `data-search="on"`):**
     - Opsi terkelompok (`<optgroup>`): `Lewati Kolom (Tidak Diimpor)`, `Field Wajib`, `Field Opsional`, dan (jika diaktifkan adapter) `Gabung Beberapa Kolom`.
     - Peringatan konflik inline berwarna merah apabila 2 kolom sumber memilih `target_field_key` yang sama tanpa mode merge eksplisit.
   - **Kolom 5 — Keyakinan & Alasan (*Confidence & Reason*):**
     - `95%–100%` → `.badge.iw-chip-emerald` (**Tinggi**), e.g. *"Cocok eksak kamus alias"*.
     - `70%–89%` → `.badge.iw-chip-amber` (**Konfirmasi**), e.g. *"Kemiripan token 84% + profil teks"* (meminta toggle konfirmasi atau cek user).
     - `1%–69%` → `.badge.iw-chip-rose` (**Manual**), tidak otomatis diikat, user memilih manual.
     - `0%` → `.badge.iw-chip-soft` (**Belum Dipetakan** / **Dilewati**).
4. **Card Footer Mapping:** Switch `Simpan konfigurasi ini sebagai Mapping Profile` + input nama profil + scope visibility (`Pribadi` / `Unit Wilayah` / `Global`).

```text
+---------------------------------------------------------------------------------------------------+
| Profil Tersimpan: [Pilih / Terapkan Profil (Select2) v]  |  Cari Kolom: [____________]            |
| Filter: [Semua 6] [Terpetakan 4] [Perlu Konfirmasi 1] [Dilewati 1]       [Auto-Map] [Reset]       |
| Status Field Wajib: [✓ Nama Lengkap]  [✓ Kecamatan]  [✓ Kelurahan]  [○ NIK (Opsional)]            |
+---------------------------------------------------------------------------------------------------+
| Kol | Header File & Profil   | Contoh Nilai         | Field Tujuan (Select2)       | Keyakinan    |
|  A  | NO (Angka Urut · 100%) | 1, 2, 3              | [-- Lewati Kolom (SKIP) --]  | [Auto-Skip]  |
|  B  | NAMA LENGKAP (Teks)    | M.Akhyar / Siti A.   | [Nama Lengkap (name) *   v]  | [99% Tinggi] |
|  C  | KEC (Teks · 12 unik)   | Tampan / Sukajdi     | [Kecamatan (kecamatan) * v]  | [94% Tinggi] |
|  D  | KEL (Teks · 45 unik)   | Tuah Karya / K. Tgh  | [Kelurahan (kelurahan) * v]  | [94% Tinggi] |
|  E  | NOMOR WHATSAPP (HP)    | 081275001122         | [No. WhatsApp (no_wa)    v]  | [97% Tinggi] |
|  F  | KET TAMBAHAN (Teks)    | Koordinator zona A   | [-- Pilih Field Tujuan -- v] | [Belum Map]  |
+---------------------------------------------------------------------------------------------------+
| [ ] Simpan sebagai Mapping Profile: [Format Petugas Kecamatan___________] [Unit Wilayah v]       |
| [< Kembali ke Konfigurasi]                       [Proses Staging, Normalisasi & Wilayah >]       |
+---------------------------------------------------------------------------------------------------+
```

---

### STEP 4 — Normalisasi & Koreksi Kewilayahan (*Normalize & Correct*)

Step 4 dibagi menjadi dua tab menggunakan `<x-custom.tabs.scrollable-nav>`:

- **Tab 1 — Koreksi & Rekonsiliasi Wilayah (Aktif untuk `UserImportAdapter` & `RegionImportAdapter`):**
  - 4 KPI Tile (`.iw-kpi-tile`): `Cocok Otomatis`, `Perlu Konfirmasi / Pemekaran`, `Tidak Dikenali / Salah Hierarki`, `Sudah Dikoreksi Manual`.
  - **Tabel Koreksi Kelompok (*Bulk Region Correction*):** Setiap pasangan unik `(raw_kecamatan, raw_kelurahan)` ditampilkan satu baris beserta jumlah baris terdampak (`80 baris`, `40 baris`):
    - Kolom `Wilayah di File`: Teks mentah Kecamatan & Kelurahan + badge jumlah baris terdampak (klik angka untuk melihat daftar nomor baris).
    - Kolom `Analisis & Kandidat`: Menampilkan badge alasan (misal `Ambigu Pemekaran Tampan` atau `Typo 88% -> Sukajadi`) + tombol cepat *"Pilih Saran: Tuah Madani → Tuah Karya"*.
    - Kolom `Wilayah Tujuan Master (Select2 search)`: Dropdown berjenjang berisi daftar master `Kecamatan > Kelurahan` Kota Pekanbaru (`kabupaten_id = 480`).
    - Kolom `Aksi`: Tombol **"Terapkan ke Kelompok (80 Baris)"** dengan loading state aman.
  - Apabila seluruh baris wilayah 100% cocok eksak (`0` masalah), sistem menampilkan banner hijau *"Semua wilayah valid & cocok 100%"* sehingga user bisa langsung klik Lanjut dalam 1 detik (atau opsi auto-advance pada *Smart Mode*).
- **Tab 2 — Ringkasan Transformasi & Normalisasi Data:**
  - Menampilkan pratinjau nilai **Sebelum → Sesudah** untuk aturan normalisasi otomatis (e.g., `no_wa: 081275... → 6281275...`, `rw: 2 → 002`, `username: M.Akhyar → akhyar`, `email: → akhyar@gmail.com`, sanitasi `=`).

```text
+---------------------------------------------------------------------------------------------------+
| [Tab 1: Rekonsiliasi & Koreksi Wilayah (2 Kelompok Masalah)]   [Tab 2: Ringkasan Normalisasi (5)] |
+---------------------------------------------------------------------------------------------------+
| [ 380 Baris Cocok ]   [ 80 Baris Ambigu Pemekaran ]   [ 40 Baris Saran Typo ]   [ 0 Ditolak ]     |
+---------------------------------------------------------------------------------------------------+
| Wilayah di File Excel    | Baris | Status & Kandidat Master       | Wilayah Tujuan Master (Select2) |
| Kec: Tampan              |  80   | [Ambigu Pemekaran Tampan]      | [Tuah Madani > Tuah Karya   v]  |
| Kel: Tuah Karya          | baris | Saran kuat: Tuah Madani >      |  [Terapkan ke 80 Baris]        |
|                          |       | Tuah Karya (Kel. anak cocok)   |                                 |
+--------------------------+-------+--------------------------------+---------------------------------+
| Kec: Sukajdi             |  40   | [Saran Typo (88%)]             | [Sukajadi > Kampung Tengah  v]  |
| Kel: Kampung Tengah      | baris | Kandidat: Sukajadi > K. Tengah |  [Terapkan Saran]               |
+---------------------------------------------------------------------------------------------------+
| [< Kembali ke Pemetaan]                                     [Lanjut ke Validasi & Pratinjau >]    |
+---------------------------------------------------------------------------------------------------+
```

---

### STEP 5 — Validasi & Pratinjau Data (*Validate & Preview*)

**Mengikuti pola visual `table-preview-matrix` Import OPD** dengan peningkatan interaktif penuh:

1. **Baris Filter Pill Interaktif (8 Statistik Real-Time dari `import_staging_rows`):**
   - `Semua` | `Valid` | `Warning` | `Error` | `Duplikat File/DB` | `Data Baru` | `Update` | `Identik (Auto-Skip)`
2. **Toolbar Pratinjau:** Input search live debounced (`wire:model.live.debounce.350ms="previewSearch"`), dropdown jumlah baris (`10, 25, 50, 100, 250`), dan tombol `Export Preview (.xlsx)`.
3. **Tabel Matriks 2D Sticky (`.table-preview-scroll` + `.table-preview-matrix`):**
   - **3 Kolom Sticky Kiri:** `# (Nomor Baris File)`, `Skip` (switch toggle `is_skipped`), dan **Kolom Identitas Utama** (`Nama Lengkap / NIK` untuk Petugas, atau `Kecamatan / Kelurahan / RW` untuk Wilayah).
   - **Kolom Dinamis Terpetakan:** Menampilkan nilai final, `.diff-pill` (`nilai lama → nilai baru`) jika update, ikon pensil kecil jika sudah diedit inline (`manual_edits`), serta highlight merah `.cell-error-bg` / kuning jika terdapat masalah pada sel spesifik.
   - **Kolom Aksi & Status Kanan:** Badge status baris (`.badge.iw-chip-*`) + tombol **"Detail / Edit"** membuka *Row Validation & Inline Edit Drawer/Modal*.
4. **Paginasi Kanonik:** `<x-custom.table.pagination :paginator="$stagingRows" />`.
5. **Modal Detail Baris & Edit Staging Inline:**
   - Menampilkan per-kolom: *Nilai Asli File* vs *Nilai Hasil Normalisasi* vs *Nilai Diharapkan*, pesan kesalahan detail + saran perbaikan, alasan duplikasi (jika duplikat, menampilkan link ke baris #X atau record DB ID #Y), serta form edit inline untuk field dengan `editableInPreview = true` (langsung memvalidasi ulang baris tersebut di staging).

---

### STEP 6 — Strategi Import & Konfirmasi (*Import Strategy & Confirmation*)

1. **Pilihan Strategi Import (`.iw-strategy-card` Grid, difilter oleh `allowedStrategies` adapter):**
   - `insert_only` (*Hanya Tambah Data Baru — Lewati yang Sudah Ada*)
   - `update_only` (*Hanya Perbarui Data Eksisting — Abaikan Data Baru*)
   - `upsert` (*Tambah Baru & Perbarui Data yang Berubah*) — default untuk `UserImportAdapter` & `RegionImportAdapter`.
   - `skip_duplicate` / `reject_duplicate` / `selective_merge` (*Sesuai dukungan adapter*).
2. **Opsi Tambahan & Dry Run Simulation:**
   - Tombol **"Jalankan Simulasi (Dry Run)"** — menghitung ulang efek akhir sesuai strategi terpilih tanpa menulis ke DB produksi dan menampilkan ringkasan simulasi secara instan.
   - Toggle **"Mode Atomik Ketat"** (tersedia jika total baris valid $\le 1.000$ — membatalkan seluruh transaksi apabila 1 baris gagal saat write DB).
3. **Panel Ringkasan Dampak & Guardrail:**
   - Menampilkan kartu angka proyeksi dampak setelah strategi diterapkan: `Akan Ditambahkan (Insert)`, `Akan Diperbarui (Update)`, `Akan Dilewati (Skip / Identik)`, `Ditolak (Error / Konflik / Di Luar Scope)`.
   - Jika `adapter` menandai adanya dampak sensitif (misal `UserImportAdapter`: catatan *"Password pengguna lama tidak akan diubah"*; atau `RegionImportAdapter`: jumlah RW eksisting yang target hariannya akan diperbarui dan tercatat ke histori target), tampilkan **Kotak Peringatan & Checkbox Konfirmasi Eksplisit**.

---

### STEP 7 — Eksekusi Import (*Import Execution*)

- Setelah pengguna klik **"Konfirmasi & Mulai Import"**:
  - `UniversalImportWizard` mengunci job agar tidak double-submit (`idempotency_key`), men-dispatch `ExecuteGenericImportJob` ke queue `bulk` via `$this->startJob(...)`, dan beralih ke Step 7.
  - **Tampilan Live Progress Card:** Menampilkan progress bar animasi `.iw-shimmer-bar`, persentase, batch slice aktif (`Slice #1`), metrik *real-time* (`Diproses`, `Berhasil Insert`, `Berhasil Update`, `Dilewati`, `Gagal`, `Sisa Baris`), informasi *"Anda aman berpindah halaman — tugas tetap berjalan di Scheduler Task V.1.0"*, dan tombol **"Batalkan Proses"**.
  - **Persistent Overlay:** `<x-custom.job-progress-overlay />` tetap aktif di pojok layar hingga selesai.

---

### STEP 8 — Laporan Hasil & Riwayat (*Import Report & History*)

1. **Kartu Laporan Akhir:** Menampilkan nama berkas, target entitas, aktor, waktu mulai & selesai, durasi total, strategi yang dipakai, dan 5 KPI hasil akhir (`Total Baris`, `Berhasil Dibuat`, `Berhasil Diperbarui`, `Dilewati`, `Gagal`).
2. **Aksi Pasca-Import:**
   - **"Unduh Laporan Error (.xlsx)"** (muncul bila `failed > 0` atau `error > 0`) — file Excel berisi seluruh baris bermasalah lengkap dengan kolom `NOMOR_BARIS_ASLI`, `KODE_ERROR`, `PESAN_KESALAHAN`, dan nilai input yang telah disanitasi terhadap formula injection.
   - **"Impor Ulang Baris Gagal"** — membuat `import_job` anak (`parent_job_id`) yang menyalin baris gagal untuk dikoreksi di Step 4/5 dan divalidasi ulang terhadap kondisi DB terkini tanpa upload ulang file dari awal!
   - **"Impor Berkas Baru"** / **"Lihat Data Master / Pengguna"** (menutup wizard & menyegarkan tabel host).
3. **Modal Riwayat Import (`ImportHistoryModal`):** Dapat dibuka dari Step 1 atau tombol di halaman host; menampilkan daftar histori import terfilter sesuai `ImportJobPolicy` (pemilik sendiri / wilayahnya, atau semua untuk `SUPER-ADMIN`), lengkap dengan filter entitas, status, badge Dry Run, tombol unduh laporan, dan opsi reprocessing.

---

## 4. Perilaku Responsif, Empty State, & Error State

- **Mobile (`< 576px`):** Stepper berubah ke versi singkat (`Unggah`, `Konfig`, `Mapping`, `Wilayah`, `Pratinjau`, `Strategi`, `Proses`, `Laporan`) dengan *horizontal swipe* bebas overflow; KPI grid tersusun 2 kolom (`col-6`); pada tabel pratinjau kolom sticky dikompresi (`#` dan `Skip` tetap ringkas, lebar kolom identitas `160px`) agar sel data tetap dapat digeser horizontal dengan mulus; seluruh tombol memenuhi touch target minimum `44 x 44 px`.
- **Empty State:** Apabila file kosong (0 baris data setelah header), filter pratinjau tidak menemukan baris cocok, atau riwayat import kosong, render `<x-custom.table.empty-state>` dengan ikon NioIcon, judul informatif, dan tombol reset filter.
- **Error State:** Kegagalan upload MIME/ukuran, error XML rusak, `schema_fingerprint` kedaluwarsa, atau worker timeout ditampilkan melalui alert banner kontekstual berbatas kiri tebal (`border-left: 4px solid #dc2626`) dengan instruksi langkah pemulihan yang jelas—bukan pesan generik *"Data tidak valid"*.
