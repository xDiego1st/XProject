# ADDENDUM MASTER PRD (v2.2 — REFINEMENT) — UNIVERSAL DYNAMIC DATA TABLE, DRILLDOWN PROFILES & DYNAMIC CONFIGURATION
## Arsitektur Komponen Tabel Universal Multi-Profil (`Survey`, `Person/NIK`, `Dataset OPD`) dengan `drilldown_key` Terkonfigurasi & Persistensi Database

> **Status Dokumen:** Addendum Master PRD v2.2 (Refinement Blueprint — Audit Code & DB Verified)  
> **Tanggal:** 22 November 2026  
> **Prinsip Utama:** *"Satu Table Engine Universal, Profil Tampilan Jelas (`Survey Table` vs `Person/NIK Table` vs `Dataset OPD`), Konfigurasi Independen per `drilldown_key`, dan Persistensi Single Source of Truth."*  
> **Mode Saat Ini:** `AUDIT & PRD REFINEMENT MODE` (0 perubahan kode/migrasi/data sumber sebelum review selesai)

---

## Daftar Isi

1. [Konsep Utama & Koreksi Paradigma "Lihat Data"](#1-konsep-utama--koreksi-paradigma-lihat-data)
2. [Audit Menyeluruh Pemanggilan "Lihat Data" Existing & Pemisahan Peran dengan OPD Explorer](#2-audit-menyeluruh-pemanggilan-lihat-data-existing--pemisahan-peran-dengan-opd-explorer)
3. [Arsitektur Komponen Universal & Multi-Profil (`UniversalDynamicDataTableModal`)](#3-arsitektur-komponen-universal--multi-profil-universaldynamicdatatablemodal)
4. [Arsitektur Data Source Adapter & 3 Profil Tabel Utama](#4-arsitektur-data-source-adapter--3-profil-tabel-utama)
5. [Dynamic Column Configuration & 15 Tipe Formatter Semantik](#5-dynamic-column-configuration--15-tipe-formatter-semantik)
6. [Kontrak Response Terstandar (`NormalizedTableResponse`)](#6-kontrak-response-terstandar-normalizedtableresponse)
7. [Desain & Perilaku Modal (`Universal Dynamic Data Table Modal`)](#7-desain--perilaku-modal-universal-dynamic-data-table-modal)
8. [Dynamic Filter & Server-Side Search Engine (Baseline Indicator Filters + User Filters)](#8-dynamic-filter--server-side-search-engine-baseline-indicator-filters--user-filters)
9. [Penanganan Tabel Gabungan Lintas OPD (`Cross-OPD Universal Table`)](#9-penanganan-tabel-gabungan-lintas-opd-cross-opd-universal-table)
10. [Row Detail (`Lihat Detail`) & Validated Geospatial Action (`Lihat di Peta`)](#10-row-detail-lihat-detail--validated-geospatial-action-lihat-di-peta)
11. [Spesifikasi `AnalyticsDrilldownContract` v2.2 & Konsep `drilldown_key`](#11-spesifikasi-analyticsdrilldowncontract-v22--konsep-drilldown_key)
12. [Titik Integrasi di Seluruh Aplikasi (10 Integration Points)](#12-titik-integrasi-di-seluruh-aplikasi-10-integration-points)
13. [Keamanan, Otorisasi Backend & Perlindungan Privasi (PII Masking)](#13-keamanan-otorisasi-backend--perlindungan-privasi-pii-masking)
14. [Performa Server-Side & Optimasi Query PostgreSQL](#14-performa-server-side--optimasi-query-postgresql)
15. [Diagram Mermaid (Arsitektur, Alur `drilldown_key` & Konfigurasi Kolom)](#15-diagram-mermaid-arsitektur-alur-drilldown_key--konfigurasi-kolom)
16. [Wireframe UI Modal Universal & Halaman Konfigurasi Tampilan Data](#16-wireframe-ui-modal-universal--halaman-konfigurasi-tampilan-data)
17. [Strategi Pengujian & Matriks 20 Acceptance Criteria](#17-strategi-pengujian--matriks-20-acceptance-criteria)
18. [Keputusan Desain Terkunci (Hasil Review `/grill-me` Fase P5)](#18-keputusan-desain-terkunci-hasil-review-grill-me-fase-p5)
19. [Profil 1: Survey Data Table Profile & Katalog 18 `drilldown_key` Survey](#19-profil-1-survey-data-table-profile--katalog-18-drilldown_key-survey)
20. [Profil 2: Person / NIK Data Table Profile & Katalog `drilldown_key` Perorangan](#20-profil-2-person--nik-data-table-profile--katalog-drilldown_key-perorangan)
21. [Halaman Khusus Konfigurasi Tampilan Data (`Drilldown Table Configuration`)](#21-halaman-khusus-konfigurasi-tampilan-data-drilldown-table-configuration)

---

## 1. Konsep Utama & Koreksi Paradigma "Lihat Data"

### 1.1 Masalah pada Konsep Sebelumnya
Pada implementasi sebelumnya, aksi **Lihat Data** memiliki tiga kelemahan arsitektural:
1. **Navigasi Keliru ke `/opd/explorer?dataset_id=...`:**
   - Pada `AnalyticsDrilldownContract.php` (baris 47) dan `executive-intelligence-dashboard.blade.php` (baris 628, 657, 707), tombol **Lihat Data** mengarahkan pengguna ke halaman `/opd/explorer?dataset_id=20` (atau `dataset_id=28`).
   - Padahal `OpdDatasetExplorer` (`app/Livewire/Opd/OpdDatasetExplorer.php` baris 45) dikunci khusus untuk `SUPER-ADMIN` (`abort(403)` bagi `WALIKOTA` dan `ADMIN`), menggunakan parameter URL `?dataset=` (bukan `dataset_id`), dan merupakan halaman eksplorasi mentah seluruh isi dataset tanpa membawa kondisi filter indikator (`filter_rules`), dimensi wilayah, maupun aturan unnesting item (`response_payload.data[]`).
2. **Panel Drill-Down Statis 5 Kolom di Bawah Halaman Executive Intelligence:**
   - Ketika pengguna mengklik `Lihat Data` pada kartu KPI di `/executive-intelligence`, sistem merender tabel statis di bagian bawah halaman (`#executive-drilldown-panel`) dengan 5 kolom kaku (`ID Record`, `NIK Ter-Masking`, `Referensi / NOP`, `Status Match Warga`, dan `Atribut Data Sumber` yang digabung menjadi satu string teks) serta dibatasi hanya 50 sampel tanpa pencarian, tanpa sorting, dan tanpa filter dinamis per kolom.
3. **Toast Error `"Fitur belum tersedia"` pada Halaman Summary Data Warga MV (`/data/survey/data-warga-pku/summary/mv`):**
   - Pada `SummaryDataWargaPkuPage.php` (baris 933–942), klik tombol **Lihat Data** pada kartu `<x-custom.etc.modern-summary-card>` memancarkan event `open-summary-modal` yang hanya menampilkan toast error `"Fitur belum tersedia — API Endpoint: $url"`.

### 1.2 Paradigma Baru: Universal Dynamic Data Table Modal
Seluruh aksi **Lihat Data** dari fitur analitik mana pun **TIDAK BOLEH** melakukan redirect ke `/opd/explorer`. Sebaliknya, seluruhnya membuka **satu komponen modal universal**:

> **`Universal Dynamic Data Table Modal` (`<livewire:analytics.universal-dynamic-data-table-modal />`)**
> - **Satu Komponen, Banyak Sumber Data, Konfigurasi Kolom Dinamis.**
> - Muncul sebagai **Large / Near-Fullscreen Modal Dialog** langsung di atas halaman yang sedang dibuka (`Executive Intelligence`, `Total Data Warga`, `Summary Data Warga MV`, `Analytics Studio`, maupun `Peta Kependudukan`).
> - Menyusun kolom, formatter, filter, pencarian, sorting, dan pagination secara **100% dinamis di sisi server (server-side)** berdasarkan metadata schema dataset (`opd_dataset_fields`), struktur JSONB/unnested array, atau entitas master populasi (`persons`, `kk_anggotas`, `kks`, `buildings`, `form_answers`).
> - Memastikan jumlah total record (`pagination.total_items`) di dalam modal **100% konsisten dengan angka pada KPI, grafik, atau statistik yang diklik**.

---

## 2. Audit Menyeluruh Pemanggilan "Lihat Data" Existing & Pemisahan Peran dengan OPD Explorer

### 2.1 Tabel Audit Seluruh Pemanggilan `Lihat Data` di Codebase Saat Ini

| No | Lokasi Berkas & Baris | Perilaku Saat Ini | Masalah yang Ditemukan | Perilaku Baru dengan Universal Dynamic Data Table Modal |
|---:|---|---|---|---|
| 1 | [AnalyticsDrilldownContract.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Services/Analytics/AnalyticsDrilldownContract.php#L44-L53) | Menghasilkan `'lihat_data_url' => route('opd.explorer', ['dataset_id' => ...])` atau `route('warga.list', ...)` | Mengarahkan pengguna keluar dari dashboard menuju `/opd/explorer` (yang menolak role `WALIKOTA` dengan 403 dan kehilangan filter KPI). | Mengembalikan payload kontrak `drilldown_context` terenkripsi/tervalidasi dan memancarkan event Livewire/Alpine `$dispatch('open-universal-data-table', { context: ... })` untuk membuka modal di tempat. |
| 2 | [executive-intelligence-dashboard.blade.php](file:///Users/rasyidabdulhalim/Herd/STARTER/resources/views/livewire/analytics/executive-intelligence-dashboard.blade.php#L539-L709) (Hero Card Pillars 1–4) | Pillar 1 mengarah ke `route('warga.list')`; Pillar 3 & 4 mengarah ke `route('opd.explorer', ['dataset_id' => 20 / 28])`. | Klik pada Pillar UMKM atau PBG PUPR memindahkan halaman ke `/opd/explorer` tanpa filter. | Mengklik baris metrik atau tombol **Lihat Data** pada Pillar 1–4 langsung membuka **Universal Dynamic Data Table Modal** dengan kolom spesifik dataset terkait (`Bangunan Survei`, `KK`, `NOP PBB Bapenda`, `UMKM Binaan Dinkop`, `Pencari Kerja Disnaker`, `Permohonan PBG PUPR`). |
| 3 | [executive-intelligence-dashboard.blade.php](file:///Users/rasyidabdulhalim/Herd/STARTER/resources/views/livewire/analytics/executive-intelligence-dashboard.blade.php#L830-L885) (Consolidated Sector KPI Cards) | Memanggil `wire:click="openDrillDown($indicatorId, 'records')"` yang membuka `#executive-drilldown-panel` di bagian bawah halaman dengan 5 kolom statis dan maks 50 sampel. | Kolom tidak dinamis (semua atribut ditumpuk di 1 kolom), hanya 50 sampel (bukan server-side pagination penuh atas seluruh populasi KPI), dan bukan modal dialog. | Mengklik **Lihat Data** atau baris distribusi wilayah pada kartu KPI langsung membuka **Universal Dynamic Data Table Modal** dengan kolom dinamis sesuai dataset indikator dan query server-side penuh (`COUNT` / `COUNT_DISTINCT` sesuai definisi indikator). |
| 4 | [executive-intelligence-dashboard.blade.php](file:///Users/rasyidabdulhalim/Herd/STARTER/resources/views/livewire/analytics/executive-intelligence-dashboard.blade.php#L1169-L1175) (Regional Comparison Matrix) | Tombol `Data` pada baris kecamatan mengarah ke `route('warga.list', ['f_kecamatan' => ...])`. | Mengeluarkan Wali Kota dari halaman Executive Intelligence. | Membuka **Universal Dynamic Data Table Modal** untuk Kecamatan terpilih (dengan switcher tab cepat di dalam modal: `Warga Tersurvei`, `NOP PBB Belum Bayar`, `Proyek PBG PUPR`, `UMKM Binaan`, `Pencari Kerja AK-1` di kecamatan tersebut). |
| 5 | [SummaryDataWargaPkuPage.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Livewire/SummaryDataWargaPkuPage.php#L933-L942) & [modern-summary-card.blade.php](file:///Users/rasyidabdulhalim/Herd/STARTER/resources/views/components/custom/etc/modern-summary-card.blade.php#L46-L215) | Tombol **Lihat Data** memancarkan `$dispatch('open-summary-modal', { url, title })` yang ditangkap oleh `openDetail($url)` dan menampilkan toast error `"Fitur belum tersedia"`. | Fitur Lihat Data pada `/data/survey/data-warga-pku/summary/mv` belum berfungsi. | Event `open-summary-modal` dihubungkan ke **Universal Dynamic Data Table Modal** (`PopulationMasterAdapter`), menerjemahkan konteks kartu/url menjadi filter populasi/bangunan yang valid sehingga langsung menampilkan tabel data warga/survei terkait di dalam modal! |
| 6 | [summary-warga-list.blade.php](file:///Users/rasyidabdulhalim/Herd/STARTER/resources/views/livewire/data/summary-warga-list.blade.php#L996-L1003) (Total Data Warga — Terkonsolidasi) | Klik sub-metrik memfilter `TableWargaList` di bawahnya, dan tombol `Lihat Data` melakukan scroll ke tabel bawah. | Selain memfilter tabel halaman `/data/warga/all/list`, komponen ini belum bisa membuka tampilan modal universal ketika dipanggil atau ketika pengguna ingin melihat rincian cepat dalam modal. | Mempertahankan sinkronisasi filter ke `TableWargaList` di halaman `/data/warga/all/list` **dan** mendukung pembukaan **Universal Dynamic Data Table Modal** untuk drill-down lintas dimensi. |
| 7 | [opd-list.blade.php](file:///Users/rasyidabdulhalim/Herd/STARTER/resources/views/livewire/opd/opd-list.blade.php#L364) & [opd-matching-center.blade.php](file:///Users/rasyidabdulhalim/Herd/STARTER/resources/views/livewire/opd/opd-matching-center.blade.php#L240) | Menu admin manajemen OPD (`route('opd.explorer', ['dataset' => $ds->id])`). | **Bukan bug (Valid).** Ini adalah menu manajemen dataset khusus `SUPER-ADMIN` di modul Integrasi OPD. | **Tetap dipertahankan** mengarah ke `/opd/explorer` sebagai halaman eksplorasi & administrasi dataset mandiri bagi `SUPER-ADMIN`. |

### 2.2 Perbedaan Tegas Peran `OPD Explorer` vs `Universal Dynamic Data Table Modal`

| Aspek | Halaman `OPD Explorer` (`/opd/explorer`) | `Universal Dynamic Data Table Modal` |
|---|---|---|
| **Tujuan Utama** | Administrasi, inspeksi raw payload JSON, audit riwayat perubahan record, dan unlock sesi `top_secret` oleh `SUPER-ADMIN`. | Menampilkan bukti data detail yang membentuk angka KPI, grafik, statistik warga, filter PBB, dan filter gabungan lintas-OPD. |
| **Cara Akses** | Menu sidebar mandiri `Integrasi Data OPD → Dataset Explorer` (`SUPER-ADMIN`). | Muncul sebagai **Modal Dialog** di atas halaman aktif saat tombol **Lihat Data** atau elemen statistik diklik. |
| **Cakupan Sumber Data** | Hanya 1 tabel `opd_dataset_records` per satu waktu pada level baris mentah. | Seluruh dataset OPD (baris maupun unnested item seperti `15.636` NOP Bapenda), data warga (`persons`/`kk_anggotas`), data survei (`form_answers`/`buildings`), dan **hasil join gabungan lintas-OPD**. |
| **Konteks Filter** | Tanpa konteks indikator (menampilkan seluruh baris dataset). | Otomatis mengunci (*pre-apply*) kondisi filter, agregasi unik (`COUNT DISTINCT`), dimensi wilayah, dan periode dari KPI/statistik yang diklik. |
| **Role Pengguna** | Khusus `SUPER-ADMIN`. | `WALIKOTA`, `SUPER-ADMIN`, `ADMIN`, `ADMIN-KECAMATAN`, `ADMIN-KELURAHAN` (dengan RBAC & PII masking otomatis di backend). |

---

## 3. Arsitektur Komponen Universal (`UniversalDynamicDataTableModal`)

Sistem terdiri dari **1 Komponen Livewire Modal Reusable** di lapisan presentasi yang didukung oleh **3 Layanan Backend Modular** di `app/Services/Analytics/Table/`:

1. **Komponen Livewire & Blade View:**
   - Class: `App\Livewire\Analytics\UniversalDynamicDataTableModal` (`app/Livewire/Analytics/UniversalDynamicDataTableModal.php`)
   - View: `resources/views/livewire/analytics/universal-dynamic-data-table-modal.blade.php`
   - Trait yang digunakan: `App\Traits\WithCustomPagination` (menggunakan komponen paginasi standar project `<x-custom.table.pagination :paginator="$records" />` dengan pilihan `$show = [10, 25, 50, 100, 250]`).
   - Listener Global: `#[On('open-universal-data-table')]` dan kompatibilitas mundur `#[On('open-summary-modal')]`.

2. **Layanan Backend (`app/Services/Analytics/Table/`):**
   - **`UniversalTableQueryService`**: Orchestrator utama yang menerima `AnalyticsDrilldownContext`, memvalidasi otorisasi & scope wilayah pengguna, memilih *Data Source Adapter* yang tepat, mengeksekusi query server-side (pagination, search, dynamic filter, sorting), dan mengembalikan `NormalizedTableResponse`.
   - **`UniversalColumnResolverService`**: Membangun daftar konfigurasi kolom dinamis (`UniversalColumnDefinition[]`) dari metadata `opd_dataset_fields`, introspeksi sub-field JSONB unnested (`response_payload.data[]`), atau skema master populasi, lengkap dengan penentuan tipe data, formatter semantik, alignment, lebar kolom, dan aturan masking PII.
   - **`UniversalValueFormatterService`**: Memformat nilai mentah sel tabel sesuai 15 tipe data semantik (Rupiah, Persentase, Tanggal Indonesia, Badge Status Semantik, NIK/PII Ter-Masking, Koordinat dengan tombol peta, Ringkasan Objek JSON/Array) serta membersihkan anomali tampilan.

---

## 4. Arsitektur Data Source Adapter (`UniversalTableAdapterInterface`)

Sesuai Bagian 8 Addendum Prompt, kita **tidak membuat adapter terpisah untuk setiap OPD** (tidak ada `BapendaTableAdapter` atau `DisnakerTableAdapter`). Sebaliknya, kita merancang **4 Adapter Generik Berbasis Pola Penyimpanan Data** yang mampu menangani seluruh 12 OPD saat ini maupun ratusan dataset OPD baru di masa depan:

```php
namespace App\Services\Analytics\Table\Contracts;

use App\Models\User;
use App\Services\Analytics\Table\DTO\UniversalTableRequest;
use App\Services\Analytics\Table\DTO\NormalizedTableResponse;

interface UniversalTableAdapterInterface
{
    public function supports(string $sourceType): bool;

    public function resolveColumns(UniversalTableRequest $request, ?User $actor = null): array;

    public function resolveAvailableFilters(UniversalTableRequest $request, ?User $actor = null): array;

    public function fetchTableData(UniversalTableRequest $request, ?User $actor = null): NormalizedTableResponse;

    public function fetchRowDetail(UniversalTableRequest $request, string $rowId, ?User $actor = null): array;
}
```

### Empat Concrete Adapters Generik:

| No | Nama Adapter Class | `source_type` yang Ditangani | Sumber Tabel & Cara Kerja Generik | Contoh Dataset / Fitur yang Menggunakan |
|---:|---|---|---|---|
| **1** | **`OpdDatasetSchemaAdapter`** | `opd_dataset` | Membaca `opd_dataset_records` berdasarkan `dataset_id` dan menyusun kolom secara dinamis dari `opd_dataset_fields` pada `active_schema_version_id`. Menerapkan `AnalyticsRuleCompiler` untuk filter indikator maupun filter tambahan pengguna pada `mapped_payload`. | • **Disnaker** (`#17 Kartu Kuning AK-1` — 484 baris)<br>• **Dinkop UMKM** (`#20 UMKM Binaan` — 8.493 baris; `#29 Pelatihan` — 245 baris; `#32 Subsidi Bunga` — 44 baris)<br>• **Disperindag** (`#22 PKL Pasar` — 214 baris; `#41 CFD` — 92 baris; `#42 CND` — 77 baris)<br>• **Dinas PUPR** (`#28 PBG SIP AMAN` — 22.941 baris)<br>• Seluruh dataset OPD baru di masa depan! |
| **2** | **`OpdUnnestedJsonArrayAdapter`** | `opd_dataset_unnested` | Membaca `opd_dataset_records` dengan `CROSS JOIN LATERAL jsonb_array_elements(...)` pada `json_array_path` (misal `response_payload.data`). Menyusun kolom secara dinamis dari sub-field objek di dalam array JSONB. Jika indikator menghitung `COUNT_DISTINCT` pada suatu key (misal `nop`), query menggunakan `DISTINCT ON` / `GROUP BY` pada key tersebut sehingga jumlah baris 100% cocok dengan angka KPI! | • **Bapenda** (`#2 Wajib Pajak & Objek Pajak PBB-P2`: `15.636` objek pajak NOP, `7.050` NOP Belum Lunas, `8.586` NOP Lunas)<br>• Dataset API OPD masa depan yang menyimpan daftar transaksi/item di dalam nested JSON array. |
| **3** | **`PopulationMasterAdapter`** | `population_master` | Membaca entitas Golden Master Kependudukan (`kk_anggotas`, `persons`, `kks`, `buildings`, `form_answers`) beserta relasi wilayah (`kecamatan`, `kelurahan`) dan status PBB/OPD terhubung. | • **Total Data Warga — Terkonsolidasi** (`/data/warga/all/list`)<br>• **Summary Data Warga MV** (`/data/survey/data-warga-pku/summary/mv`)<br>• **Quick Filter PBB & Filter Titik Survei di Peta** (`/kependudukan`: `5.272` Rumah PBB Lunas, `4.045` Rumah PBB Belum Lunas, `8.331` Rumah Terdata NOP). |
| **4** | **`CrossOpdCitizenAdapter`** | `cross_dataset` | Menangani hasil irisan (`AND`) atau gabungan (`OR`) warga/rumah survei lintas beberapa dataset OPD melalui `opd_person_matches` + `kk_anggotas`. Menyajikan **Common Columns** (Identitas Warga Ter-Masking, Wilayah Domisili, Daftar OPD Terhubung) + **Dataset-Specific Attributes** (melalui kolom ringkasan dinamis & *Expandable Row* per dataset). | • **Filter Gabungan Warga Lintas OPD** di `/kependudukan` dan `/executive-intelligence` (contoh: *Warga Pelaku UMKM Binaan `AND` PBB Belum Lunas* = `258` rumah; *Warga Pencari Kerja `AND` Wajib Pajak PBB* = `42` rumah). |

---

## 5. Dynamic Column Configuration & 15 Tipe Formatter Semantik

### 5.1 Struktur Metadata Kolom (`UniversalColumnDefinition`)

Setiap kolom yang dihasilkan oleh `UniversalColumnResolverService` memiliki struktur kontrak berikut:

```php
[
    'field_key' => 'response_payload.data[].total_tunggakan', // Identifier field di query/payload
    'column_id' => 'total_tunggakan',                         // Slug stabil untuk toggle visibilitas & sort
    'label' => 'Total Tunggakan PBB',                         // Label manusiawi (Human-readable)
    'data_type' => 'currency',                                // Salah satu dari 15 tipe data standar
    'format' => 'currency_idr',                               // Sub-format tampilan
    'alignment' => 'text-end',                                // 'text-start' | 'text-center' | 'text-end'
    'width' => 'auto',
    'min_width' => '140px',
    'max_width' => '260px',
    'sortable' => true,
    'searchable' => false,
    'filterable' => true,
    'filter_control' => 'number_range',                       // 'text' | 'select' | 'multi_select' | 'number_range' | 'date_range' | 'boolean'
    'visible' => true,
    'default_visible' => true,
    'priority' => 2,                                          // 1 (Primary/Sticky) s/d 5 (Secondary/Optional)
    'tooltip' => 'Akumulasi tunggakan SPPT PBB-P2 pada objek pajak ini',
    'masking_rule' => 'none',                                 // 'none' | 'nik_mask' | 'name_mask' | 'phone_mask' | 'top_secret_redact'
    'responsive_class' => 'd-table-cell',                     // Adaptif pada layar tablet/mobile
]
```

### 5.2 Aturan Inferensi & Pemformatan 15 Tipe Data Wajib

`UniversalColumnResolverService` menentukan `data_type` dan `formatter` berdasarkan kombinasi metadata `opd_dataset_fields.data_type`, `inferred_role` dari `DatasetProfilerService`, serta pola nama field (tanpa hardcode nama OPD):

| No | Tipe Data (`data_type`) | Aturan Deteksi Metadata / Pola Field | Formatter Tampilan (`UniversalValueFormatterService`) | Alignment & Lebar Min | Kontrol Filter Dinamis |
|---:|---|---|---|---|---|
| 1 | **`identifier`** | `is_nik_field = true`, `data_type IN ('nik', 'nop')`, atau key `nik`, `wp_nik`, `nop`, `no_pencari_kerja`, `nomor_registrasi`, `no_kk` | Font `font-monospace fw-bold`. Jika NIK, wajib melalui aturan **`nik_mask`** (`1471********0021`) kecuali role berwenang dengan sesi terbuka. | `text-start` (`155px`) | `text` (Prefix/Exact Search) |
| 2 | **`string`** | `data_type = 'string'` umum (`nama_usaha`, `alamat`, `jurusan`, `lokasi_jalan`) | Teks bersih dengan `text-truncate` jika $> 45$ karakter + `title` tooltip penuh. Jika merupakan field nama orang (`nama`, `nama_lengkap`, `wp_nama`, `nama_pemilik`) pada layar eksekutif, terapkan **`name_mask`** (`Budi S******`). | `text-start` (`160px`) | `text` (`ILIKE %...%`) |
| 3 | **`integer`** | `data_type = 'integer'` atau field jumlah bulat (`jumlah_unit`, `jumlah_lantai`, `jumlah_penghuni`, `tahun_lulus`, `rt`, `rw`) | Format ribuan Indonesia `number_format($val, 0, ',', '.')` (kecuali field tahun 4 digit `2024`–`2026` ditampilkan tanpa titik ribuan). | `text-end` (`100px`) | `number_range` / `select` (jika tahun) |
| 4 | **`decimal`** | `data_type = 'decimal'` atau field luas/ukuran (`luas_bangunan_m2`, `op_luas_bumi_sppt`, `op_luas_bng_sppt`) | Format desimal Indonesia `number_format($val, 2, ',', '.')` + satuan (`m²` jika field mengandung `luas`). | `text-end` (`120px`) | `number_range` |
| 5 | **`currency`** | `data_type = 'currency'` atau key mengandung `rupiah`, `_rp`, `tagihan`, `tunggakan`, `retribusi`, `pinjaman`, `subsidi`, `omzet`, `modal` | Format Rupiah tegas: `Rp ` + `number_format((float) $val, 0, ',', '.')` dengan warna semantik (`text-danger fw-bold` jika field mengandung `tunggakan` dan nilai $> 0$). | `text-end` (`150px`) | `number_range` (`Min Rp` – `Max Rp`) |
| 6 | **`percentage`** | `data_type = 'percentage'` atau key mengandung `persen`, `_pct`, `rasio` | `number_format((float) $val, 1, ',', '.') . '%'` + mini progress bar `48px`. | `text-end` (`120px`) | `number_range` (`0` – `100`) |
| 7 | **`date`** | `data_type = 'date'` atau key mengandung `tgl_`, `tanggal_`, `jatuh_tempo` (termasuk konversi otomatis Excel serial date integer `45000`–`46500`) | Format tanggal Indonesia: `14 Agu 2026` (`Carbon::parse()->translatedFormat('d M Y')`). | `text-center` (`125px`) | `date_range` |
| 8 | **`datetime`** | `data_type = 'datetime'` atau `last_synced_at`, `created_at`, `observed_at` | Format `14 Agu 2026, 14:30 WIB`. | `text-center` (`150px`) | `date_range` |
| 9 | **`boolean`** | `data_type = 'boolean'` atau nilai `'true'`/`'false'`, `'Ya'`/`'Tidak'` (`status_warga_pekanbaru`, `is_nik_temporary`, `mbr`) | Pill ringkas: `<span class="badge bg-success-soft">Ya</span>` atau `<span class="badge bg-outline-secondary">Tidak</span>`. | `text-center` (`95px`) | `boolean` (`Semua` / `Ya` / `Tidak`) |
| 10 | **`enum`** | Field kategori dengan kardinalitas rendah (`distinct_count <= 25`, misal `jenis_kelamin`, `pendidika_n`, `fungsi_bangunan`, `jenis_tempat`) | Pill netral `badge bg-primary-soft` atau teks bersih terkapitalisasi rapi. | `text-start` (`130px`) | `select` / `multi_select` (diisi nilai unik aktual dari DB) |
| 11 | **`status`** | Key mengandung `status` (`status_sekarang`, `status_bayar`, `status_terakhir`, `match_status`, `legacy_status`) | **Semantic Status Badge** dengan warna otomatis:<br>• `Lunas`, `Selesai`, `Terverifikasi`, `matched`, `EXIST`, `Aktif` → Hijau (`bg-success-soft`)<br>• `Belum Bayar`, `Belum Lunas`, `Ditolak`, `Tunggak`, `invalid` → Merah (`bg-danger-soft`)<br>• `Kurang Bayar`, `Proses`, `Diajukan`, `unmatched` → Kuning/Amber (`bg-warning-soft`) | `text-center` (`135px`) | `select` (Dropdown nilai status aktual) |
| 12 | **`coordinate`** | Key mengandung `koordinat`, `titik_koordinat`, atau pasangan `latitude, longitude` (mendukung pemisah `,` maupun `;`) | Badge koordinat `📍 0.4823, 101.4716` + tombol klik langsung **`Peta`** yang membuka `/kependudukan` terfokus pada titik tersebut! | `text-center` (`160px`) | `boolean` (`Memiliki Koordinat` / `Tanpa Koordinat`) |
| 13 | **`json`** | `data_type = 'json'` atau nilai berupa associative array / JSON object (`response_payload`, `geometry`) | **Dilarang menampilkan raw JSON panjang di dalam sel!** Ditampilkan sebagai chip ringkasan terstruktur (contoh: `📦 15 Atribut Objek` atau `🗺️ Polygon Geometry`) dengan tombol **`Lihat Struktur`** yang membuka drawer detail terformat rapi. | `text-center` (`140px`) | Tidak difilter langsung |
| 14 | **`array`** | Nilai berupa array of objects/items (contoh: `response_payload.data[]` atau `riwayat_tunggakan[]`) | Ditampilkan sebagai pill jumlah item (contoh: `📋 3 Objek Pajak (NOP)` atau `📅 2 Tahun Tunggakan`) yang saat diklik mengekspansi sub-tabel item di bawah baris tersebut. | `text-center` (`145px`) | Tidak difilter langsung |
| 15 | **`url`** | Nilai diawali `http://` atau `https://` atau path foto survei (`foto_bangunan_tampak_depan`) | Tombol tautan aman `rel="noopener noreferrer"` atau thumbnail preview foto. | `text-center` (`110px`) | `boolean` |

### 5.3 Pemilihan Kolom Default yang Cerdas (Smart Default Visible Columns)
Jika sebuah dataset memiliki 33–38 atribut (seperti Bapenda atau PUPR PBG), menampilkan 38 kolom sekaligus akan membuat tabel terlalu lebar dan padat. Oleh karena itu, `UniversalColumnResolverService` menerapkan aturan **Smart Default Visibility**:
1. Secara default menampilkan **6 hingga 8 kolom berprioritas tertinggi (`priority 1..2`)**:
   - Kolom Identifier Utama (`NOP`, `NIK Ter-Masking`, `Nomor Registrasi`)
   - Kolom Nama / Subjek (`Nama WP / Pemilik / Pemohon Ter-Masking`, `Nama Usaha`)
   - Kolom Field Metrik & Dimensi yang digunakan langsung oleh Indikator/KPI yang diklik (misal `Status Pembayaran`, `Total Tunggakan PBB`, `Nilai Retribusi PBG`, `Pendidikan Terakhir`, `Jenis UMKM`)
   - Kolom Wilayah (`Kecamatan`, `Kelurahan`)
   - Kolom Waktu/Tahun (`Tahun Pajak`, `Tanggal`)
   - Kolom Status Keterhubungan / Koordinat (`Status Match Warga`, `Koordinat`)
2. Seluruh kolom lainnya (`priority 3..5`, misal `RT`, `RW`, `Luas Bumi`, `Luas Bangunan`, `Jatuh Tempo`, dll.) tetap tersedia dan dapat dicentang/ditampilkan kapan saja oleh pengguna melalui dropdown **"Pengaturan Kolom (Tampil X dari Y Kolom)"** di toolbar modal, atau dilihat lengkap melalui tombol **"Lihat Detail"** pada setiap baris!

---

## 6. Kontrak Response Terstandar (`NormalizedTableResponse`)

Setiap adapter wajib mengembalikan struktur `NormalizedTableResponse` yang identik sehingga `UniversalDynamicDataTableModal` dapat merender sumber data apa pun tanpa percabangan kode per OPD:

```php
[
    'context' => [
        'source_module' => 'executive_intelligence', // 'executive_intelligence' | 'total_data_warga' | 'summary_data_warga' | 'analytics_studio' | 'kependudukan_map'
        'source_type' => 'opd_dataset_unnested',     // 'opd_dataset' | 'opd_dataset_unnested' | 'population_master' | 'cross_dataset'
        'indicator_id' => 2,
        'indicator_code' => 'kpi_bapenda_nop_belum_lunas',
        'title' => 'Data Objek Pajak PBB Belum Lunas',
        'description' => 'Daftar objek pajak (NOP) yang memenuhi kriteria indikator PBB Belum Lunas / Kurang Bayar.',
        'formula_human' => "COUNT(nop) WHERE status_sekarang IN ('Belum Bayar', 'Kurang Bayar')",
    ],
    'dataset_metadata' => [
        'opd_id' => 1,
        'opd_name' => 'Badan Pendapatan Daerah (Bapenda)',
        'opd_short_name' => 'BAPENDA',
        'dataset_id' => 2,
        'dataset_code' => 'bapenda_wajib_pajak_nop',
        'dataset_name' => 'Wajib Pajak & Objek Pajak PBB-P2',
        'schema_version' => 1,
        'integration_channel' => 'api',
        'sensitivity_level' => 'internal',
        'period_label' => 'Tahun Pajak 2026',
        'last_synced_at' => '22 Nov 2026, 00:44 WIB',
        'location_context' => 'survey_building_point',
        'location_disclaimer' => '🏠 Lokasi Rumah Domisili Wajib Pajak Tersurvei via NIK (5.272 Lunas / 4.045 Belum Lunas) & 📍 2.275 Titik Koordinat Objek Pajak',
    ],
    'columns' => [
        // Array of UniversalColumnDefinition
    ],
    'rows' => [
        [
            'row_id' => 'odr:1452:nop:147108001200401230', // Stable unique row identifier (bukan nomor urut!)
            'record_id' => 1452,
            'form_answer_id' => 45120,                     // Tersedia jika tertaut ke rumah survei
            'person_id' => 98210,
            'cells' => [
                'nop' => [
                    'raw' => '147108001200401230',
                    'formatted' => '147108001200401230',
                    'data_type' => 'identifier',
                ],
                'wp_nik' => [
                    'raw' => '1471********0021',
                    'formatted' => '1471********0021',
                    'data_type' => 'identifier',
                ],
                'wp_nama' => [
                    'raw' => 'A**** F****',
                    'formatted' => 'A**** F****',
                    'data_type' => 'string',
                ],
                'op_kecamatan' => [
                    'raw' => 'TAMPAN',
                    'formatted' => 'TAMPAN',
                    'data_type' => 'enum',
                ],
                'status_sekarang' => [
                    'raw' => 'Belum Bayar',
                    'formatted' => 'Belum Bayar',
                    'data_type' => 'status',
                    'badge_color' => 'danger',
                ],
                'total_tunggakan' => [
                    'raw' => 1250000,
                    'formatted' => 'Rp 1.250.000',
                    'data_type' => 'currency',
                ],
            ],
            'actions' => [
                'can_view_detail' => true,
                'can_view_on_map' => true,
                'map_url' => '/kependudukan?status_pbb=belum_lunas&kecamatan=TAMPAN&id=45120',
                'map_location_context' => 'survey_building_point',
                'map_location_label' => 'Lihat Rumah WP di Peta',
            ],
        ],
    ],
    'pagination' => [
        'current_page' => 1,
        'per_page' => 25,
        'total_items' => 7050,
        'total_pages' => 282,
        'from' => 1,
        'to' => 25,
    ],
    'applied_filters' => [
        'locked_indicator_filters' => [
            ['label' => 'Status SPPT: Belum Bayar / Kurang Bayar', 'field' => 'status_sekarang', 'removable' => false],
        ],
        'user_dynamic_filters' => [
            ['key' => 'op_kecamatan', 'label' => 'Kecamatan: TAMPAN', 'value' => 'TAMPAN', 'removable' => true],
        ],
    ],
    'available_filters' => [
        // Metadata kontrol filter dinamis sesuai kolom dataset aktif
    ],
    'permissions' => [
        'can_export' => true,
        'can_view_masked_pii' => true,
        'can_unlock_full_pii' => false,
    ],
    'available_actions' => [
        'header_map_url' => '/kependudukan?status_pbb=belum_lunas&kecamatan=TAMPAN',
        'header_map_label' => 'Lihat Seluruh Hasil di Peta',
    ],
]
```

---

## 7. Desain & Perilaku Modal (`Universal Dynamic Data Table Modal`)

### 7.1 Dimensi & Perilaku Viewport
- Menggunakan modal berukuran besar (**Near-Fullscreen Executive Dialog**: `max-width: 96vw; width: 1440px; max-height: 92vh;`) dengan opsi tombol **Toggle Fullscreen (`100vw x 100vh`)** di pojok kanan header.
- **Zero Page Navigation:** Membuka modal tidak memuat ulang halaman di belakangnya; ketika modal ditutup (`ESC`, tombol `✕ Tutup`, atau klik backdrop), pengguna tetap berada tepat di posisi scroll semula pada `Executive Intelligence`, `Total Data Warga`, `Summary Data Warga MV`, atau `Analytics Studio`.
- **Sticky Layout 4 Lapis:**
  1. **Sticky Modal Header:**
     - Strip aksen gradasi atas (`3.5px`, `.tw-card-accent-strip`).
     - Badge OPD Pemilik, Badge Nama Dataset, Badge Versi Skema, dan Timestamp Pembaruan Data (`Sync: ... WIB`).
     - Judul Konteks Analitik (contoh: **`Data Objek Pajak PBB Belum Lunas`**) + Badge Jumlah Record Total (`7.050 Data`) yang selaras dengan angka KPI.
     - Deskripsi singkat indikator & barisan **Locked Indicator Filter Pills** (menunjukkan kriteria dasar indikator yang sedang dianalisis).
     - Tombol header kanan: **`Lihat Semua di Peta`** (jika memiliki konteks lokasi valid), **`Fullscreen`**, dan **`✕ Tutup`**.
  2. **Sticky Modal Toolbar:**
     - **Kotak Pencarian Server-Side (`wire:model.live.debounce.350ms="searchQuery"`):** Mencari lintas field teks/identifier yang ditandai `searchable = true`.
     - **Tombol Toggle Filter Dinamis (`Filter Data` + badge jumlah filter aktif):** Membuka panel filter kontekstual berbasis metadata kolom dataset saat ini.
     - **Dropdown Pengaturan Kolom (`Kolom (7/33)`):** Checkbox interaktif untuk menampilkan/menyembunyikan kolom mana pun dari dataset tanpa reload halaman.
     - **Selector Per-Page (`10`, `25`, `50`, `100`, `250`)** & Tombol **`Segarkan`**.
  3. **Scrollable Table Area (`max-height: calc(92vh - 250px); overflow: auto;`):**
     - Header tabel `position: sticky; top: 0; z-index: 10;` dengan klik header untuk **Server-Side Sorting (`ASC` / `DESC`)** pada kolom yang `sortable = true`.
     - Shimmer/skeleton loading overlay yang halus saat berpindah halaman atau memfilter.
     - Kolom aksi di sisi kanan setiap baris: **`Detail`** (membuka panel rincian seluruh atribut record) dan **`Peta`** (jika baris tersebut memiliki koordinat langsung atau tertaut ke titik rumah survei).
  4. **Sticky Modal Footer:**
     - Menggunakan **Canonical Custom Table Pagination System SIDAK** (`<x-custom.table.pagination :paginator="$paginator" />`) yang menampilkan informasi rentang baris (`Menampilkan 1–25 dari 7.050 data`) dan kontrol navigasi halaman dengan dukungan penuh Light Mode & 5 Quad-Ancestor Dark Mode.

---

## 8. Dynamic Filter & Server-Side Search Engine (Baseline Indicator Filters + User Filters)

### 8.1 Pemisahan `Locked Baseline Filters` vs `User Dynamic Filters`
Salah satu syarat terpenting pada Bagian 6 & 13 Addendum Prompt adalah:
> *"Pastikan filter yang berasal dari KPI atau grafik sudah diterapkan sejak modal dibuka. Pengguna boleh menambahkan filter baru tanpa menghilangkan kondisi awal indikator. Sediakan tombol reset filter tambahan."*

Untuk menjamin integritas tersebut:
1. **`$lockedContextFilters` (Dikunci dari Definisi Indikator / Konteks Klik):**
   - Disimpan sebagai state terkunci saat modal dibuka (contoh: ketika pengguna mengklik KPI `Objek Pajak PBB Belum Lunas` pada saat filter global Kecamatan di dashboard adalah `TAMPAN`, maka `status_sekarang IN ('Belum Bayar', 'Kurang Bayar')` dan `kecamatan = 'TAMPAN'` menjadi **Baseline Filter Indikator**).
   - Ditampilkan di header modal dengan ikon gembok kecil (`🔒 Kriteria Indikator: Status SPPT IN [Belum Bayar, Kurang Bayar]`). Pengguna tidak dapat menghapus kriteria dasar indikator ini agar makna modal tetap konsisten dengan KPI yang diklik.
2. **`$userDynamicFilters` (Filter Eksplorasi Tambahan oleh Pengguna di Dalam Modal):**
   - Di dalam panel filter modal, sistem merender kontrol filter secara dinamis berdasarkan `available_filters` dari dataset aktif:
     - Field bertipe `enum` / `status` / `region` → **Select2 Dropdown dengan Search** yang berisi daftar nilai unik aktual dari database.
     - Field bertipe `currency` / `integer` / `decimal` → **Number Range (`Min` – `Max`)** (contoh: filter `Total Tunggakan PBB >= Rp 5.000.000`).
     - Field bertipe `date` / `datetime` → **Date Range (`Dari Tanggal` – `Sampai Tanggal`)**.
     - Field bertipe `boolean` → **Select (`Semua` / `Ya` / `Tidak`)**.
   - Semua `$userDynamicFilters` digabungkan menggunakan operator `AND` di atas `$lockedContextFilters`.
   - Tombol **`Reset Filter Tambahan`** menghapus seluruh `$userDynamicFilters` dan `$searchQuery`, mengembalikan tabel tepat ke kondisi awal KPI.

---

## 9. Penanganan Tabel Gabungan Lintas OPD (`Cross-OPD Universal Table`)

Ketika pengguna membuka modal dari **Filter Gabungan Warga Lintas OPD** (misalnya: *Warga Pelaku UMKM Binaan `AND` Memiliki PBB Belum Lunas* = `258` rumah survei), memaksakan seluruh 33 kolom Bapenda + 10 kolom Dinkop UMKM menjadi 43 kolom datar akan merusak keterbacaan.

Oleh karena itu, `CrossOpdCitizenAdapter` menggunakan arsitektur **Common Columns + Dataset-Specific Attributes**:

1. **Common Columns (Kolom Utama yang Selalu Konsisten pada Hasil Lintas-OPD):**
   - `ID Survei / Rumah` (`#45120`)
   - `NIK Warga (Ter-Masking)` (`1471********0021`)
   - `Nama Responden / Warga (Ter-Masking)` (`A**** F****`)
   - `Wilayah Domisili Survei` (`Kec. TAMPAN / Kel. SIDOMULYO BARAT / RT 001 RW 005`)
   - `OPD & Dataset Terhubung` (Badge multi-OPD: `[BAPENDA: PBB-P2]` + `[DINKOP: UMKM Binaan]`)
   - `Ringkasan Atribut Kunci Lintas-OPD` (Pill terformat per OPD, contoh: `PBB: Belum Bayar (Rp 1.250.000)` &bull; `UMKM: Kuliner`)
2. **Dataset-Specific Attributes (Expandable Row & Drawer Detail Multi-Tab):**
   - Ketika pengguna mengklik tombol **`Rincian Lintas OPD (▾)`** atau **`Lihat Detail`** pada suatu baris, baris tersebut mengekspansi panel bertab untuk setiap dataset OPD yang terhubung pada warga/rumah tersebut:
     - **Tab 1 — Data Bapenda (PBB-P2):** Menampilkan tabel objek pajak (NOP, Status, Tunggakan, Alamat OP) milik NIK tersebut.
     - **Tab 2 — Data Dinkop (UMKM Binaan):** Menampilkan Nama Usaha, Jenis UKM, Alamat Usaha, dll.
     - **Tab 3 — Data Kependudukan & Rumah Survei:** Menampilkan informasi anggota KK dan kondisi bangunan survei.

---

## 10. Row Detail (`Lihat Detail`) & Validated Geospatial Action (`Lihat di Peta`)

### 10.1 Panel/Sub-Modal `Lihat Detail` Record
Setiap baris pada `UniversalDynamicDataTableModal` memiliki tombol **`Detail`** yang membuka **Record Detail Drawer / Sub-Panel** di sisi kanan modal:
- Menampilkan **seluruh field** pada record tersebut (termasuk field sekunder yang disembunyikan dari kolom tabel utama), dikelompokkan secara rapi menurut kategori semantiknya (`Identitas & Referensi`, `Metrik & Nilai`, `Wilayah & Lokasi`, `Status & Waktu`, serta `Sub-Tabel Item Nested Array` jika ada seperti daftar NOP atau riwayat tunggakan).
- Seluruh field tetap mematuhi kebijakan PII masking dan `top_secret` protection.

### 10.2 Action `Lihat di Peta` yang Jujur terhadap Konteks Lokasi
Tombol **`Lihat di Peta`** (baik pada tingkat baris maupun pada header modal) hanya ditampilkan apabila record/dataset memiliki konteks lokasi geospasial yang valid:
1. **Jika record memiliki koordinat objek/proyek fisik langsung (`dataset_direct_coordinate`, misal 757 proyek PBG PUPR atau 2.275 NOP Bapenda berkoordinat):**
   - Tombol berlabel **`📍 Lihat Lokasi Objek di Peta`** dengan tooltip disclaimer: *"Lokasi fisik proyek/objek pajak langsung dari koordinat GPS dataset OPD"*.
   - Mengarahkan/memfokuskan `/kependudukan` langsung ke koordinat `[lng, lat]` objek tersebut dengan layer `opd_layer` aktif.
2. **Jika record terhubung ke rumah domisili warga tersurvei (`survey_building_point` via `form_answer_id`):**
   - Tombol berlabel **`🏠 Lihat Rumah Warga di Peta`** dengan tooltip disclaimer: *"Lokasi rumah tinggal faktual warga tersurvei yang terhubung via NIK (bukan lokasi fisik lapak/objek pajak)"*.
   - Mengarahkan/memfokuskan `/kependudukan` ke `survey_id = form_answer_id` beserta filter aktifnya.
3. **Jika record tidak memiliki koordinat langsung dan belum `matched` ke rumah survei (`form_answer_id IS NULL`):**
   - Tombol `Lihat di Peta` pada baris tersebut otomatis dinonaktifkan (`disabled`) dengan keterangan jujur: *"Belum memiliki titik koordinat / belum tertaut rumah survei"*.

---

## 11. Spesifikasi `AnalyticsDrilldownContract` v2.1

Kontrak interaksi untuk membuka `UniversalDynamicDataTableModal` dari komponen mana pun menggunakan event Livewire:
`$dispatch('open-universal-data-table', { payload: ... })` atau pemanggilan method helper `AnalyticsDrilldownContract::buildModalPayload(...)`:

```php
[
    'source_module' => 'executive_intelligence', // 'executive_intelligence' | 'total_data_warga' | 'summary_data_warga_mv' | 'analytics_studio' | 'kependudukan_map'
    'source_type' => 'opd_dataset_unnested',     // 'opd_dataset' | 'opd_dataset_unnested' | 'population_master' | 'cross_dataset'
    'indicator_id' => 2,                         // Jika dipicu dari AnalyticsIndicator
    'visualization_id' => null,                  // Jika dipicu dari AnalyticsVisualization
    'dataset_id' => 2,                           // Jika dipicu dari dataset spesifik
    'target_entity' => 'records',                // 'records' | 'persons' | 'kk_anggotas' | 'kks' | 'buildings' | 'form_answers'
    'json_array_path' => 'response_payload.data',
    'distinct_key' => null,                      // Jika KPI menggunakan COUNT_DISTINCT, misal 'response_payload.data[].nop'
    'locked_filter_rules' => [                   // Diambil & divalidasi ulang di backend dari definisi indikator!
        'logical_operator' => 'AND',
        'conditions' => [
            ['field' => 'response_payload.data[].status_sekarang', 'operator' => 'in_list', 'value' => ['Belum Bayar', 'Kurang Bayar']],
        ],
    ],
    'cross_opd_filter_codes' => [],              // Untuk Cross-OPD table, misal ['filter_opd_umkm_binaan', 'filter_opd_pbb_menunggak']
    'cross_opd_logic' => 'AND',
    'selected_dimension_field' => 'response_payload.data[].op_kecamatan',
    'selected_dimension_value' => 'TAMPAN',      // Jika pengguna mengklik baris wilayah/kategori tertentu pada KPI atau grafik
    'selected_region' => [
        'kecamatan' => 'TAMPAN',
        'kelurahan' => null,
    ],
    'period' => '2026',
    'display_title' => 'Data Objek Pajak PBB Belum Lunas — Kec. Tampan',
    'description' => 'Daftar objek pajak (NOP) yang memenuhi kriteria indikator PBB Belum Lunas.',
]
```

> [!IMPORTANT]
> **Validasi Ulang di Backend (Zero Frontend Trust for Authorization & Indicator Rules):**
> Ketika `indicator_id` dikirim ke `UniversalDynamicDataTableModal`, backend **wajib memuat ulang model `AnalyticsIndicator` dari database**, memeriksa `$indicator->isAccessibleBy(auth()->user())` dan `$dataset->isTopSecret()`, serta mengambil `filter_rules`, `source_type`, `dataset_id`, dan `json_array_path` asli dari database. Parameter frontend hanya boleh menambahkan *narrowing context* (seperti `selected_dimension_value` atau `selected_region`), tidak pernah boleh melemahkan filter keamanan atau mengakses dataset di luar otorisasi role!

---

## 12. Titik Integrasi di Seluruh Aplikasi (10 Integration Points)

1. **Executive Intelligence KPI Cards (`/executive-intelligence`):**
   - Tombol **Lihat Data** pada setiap Consolidated Sector KPI Card membuka `UniversalDynamicDataTableModal` untuk `indicator_id` tersebut.
2. **Executive Intelligence Hero Card Pillars (`/executive-intelligence`):**
   - Klik baris metrik atau tombol **Lihat Data** pada ke-4 Pillar (`Cakupan Survei Warga`, `Kepatuhan PBB Bapenda`, `Ekonomi & UMKM Binaan`, `Tenaga Kerja & PBG PUPR`) membuka `UniversalDynamicDataTableModal` (menggantikan seluruh link `route('opd.explorer')` dan link keluar halaman).
3. **Executive Intelligence Distribusi Wilayah & Grafik (`/executive-intelligence`):**
   - Klik pada baris wilayah/kategori di dalam kartu KPI atau grafik membuka `UniversalDynamicDataTableModal` dengan `selected_dimension_value` terfilter otomatis pada wilayah/kategori yang diklik.
4. **Executive Intelligence Regional Comparison Matrix (`/executive-intelligence`):**
   - Tombol **Data** pada setiap baris Kecamatan membuka `UniversalDynamicDataTableModal` terfilter pada Kecamatan tersebut.
5. **Executive AI Insights (`/executive-intelligence`):**
   - Tombol **Lihat Bukti Data** pada kartu insight membuka `UniversalDynamicDataTableModal` untuk indikator/dataset yang mendasari insight tersebut.
6. **Komponen "Total Data Warga — Terkonsolidasi" (`/data/warga/all/list`):**
   - Selain memfilter `TableWargaList` di bawahnya, menyediakan tombol **Buka di Modal Universal** (atau saat digunakan sebagai komponen di dashboard lain) yang membuka `UniversalDynamicDataTableModal` via `PopulationMasterAdapter`.
7. **Halaman Summary Data Warga MV (`/data/survey/data-warga-pku/summary/mv`):**
   - Menangkap event `open-summary-modal` dari seluruh `<x-custom.etc.modern-summary-card>` dan membuka `UniversalDynamicDataTableModal` (menggantikan toast error `"Fitur belum tersedia"`!).
8. **Analytics Studio Live Preview (`/analytics/studio`):**
   - Pada panel Live Preview di Indicator Wizard, menyediakan tombol **Lihat Sampel Data di Modal Universal** agar `SUPER-ADMIN` dapat memverifikasi baris data yang membentuk angka preview.
9. **Peta Kependudukan — Quick Filter PBB (`/kependudukan`):**
   - Menyediakan tombol **Lihat Tabel Data Universal** untuk membuka rincian `5.272` rumah PBB Lunas atau `4.045` rumah PBB Belum Lunas di dalam modal.
10. **Peta Kependudukan — Filter Gabungan Lintas OPD (`/kependudukan`):**
    - Menyediakan tombol **Lihat Data Gabungan Lintas OPD** yang membuka `UniversalDynamicDataTableModal` via `CrossOpdCitizenAdapter` (`Common Columns + Dataset-Specific Attributes`).

---

## 13. Keamanan, Otorisasi Backend & Perlindungan Privasi (PII Masking)

1. **Enforced Role & Scope Check di `UniversalTableQueryService`:**
   - Memeriksa autentikasi pengguna dan hak akses terhadap dataset/indikator (`SUPER-ADMIN`, `WALIKOTA`, `ADMIN`, `ADMIN-KECAMATAN`, `ADMIN-KELURAHAN`).
   - Bagi `ADMIN-KECAMATAN` dan `ADMIN-KELURAHAN`, query backend secara otomatis mengunci klausa wilayah ke `user->kecamatan_id` / `user->kelurahan_id`.
2. **Proteksi Dataset `top_secret` (DP3A):**
   - Jika dataset memiliki `sensitivity_level = 'top_secret'`, modal menolak menampilkan baris individual kecuali pengguna adalah `SUPER-ADMIN` yang memiliki sesi `opd_top_secret_unlocked_until` aktif.
3. **Role-Based PII Masking & Mode Presentasi (`UniversalValueFormatterService`):**
   - `SUPER-ADMIN` dan `WALIKOTA` melihat NIK, NOP, dan No. KK secara penuh secara default untuk keperluan pengambilan keputusan eksekutif, dilengkapi tombol toggle **"Mode Presentasi (Samarkan PII)"** di header modal yang menyamarkan NIK (`147108******0001`) dan No. HP (`0812****7890`) secara instan saat presentasi layar besar / rapat publik.
   - Role selain `SUPER-ADMIN` dan `WALIKOTA` (`ADMIN`, `ADMIN-KECAMATAN`, `ADMIN-KELURAHAN`, `VIEWER`) secara default selalu menerima NIK & No. HP dalam kondisi ter-masking (`147108******0001` / `0812****7890`).
4. **Zero SQL Injection pada Dynamic Sorting & Filtering:**
   - Nama kolom `sort_by` dan `filter_key` wajib divalidasi terhadap daftar whitelist `column_id` yang dihasilkan oleh `UniversalColumnResolverService` serta divalidasi dengan `AnalyticsRuleCompiler::assertSafeFieldIdentifier()`.
   - Seluruh nilai pencarian dan filter dikirim 100% menggunakan PDO parameter binding (`?`).

---

## 14. Performa Server-Side & Optimasi Query PostgreSQL

1. **100% Server-Side Pagination, Search, Sort & Filter:**
   - Tidak pernah memanggil `->get()` tanpa `LIMIT` / `OFFSET` pada dataset besar (`22.941` permohonan PBG, `15.636` NOP PBB, `173.188` warga).
   - Setiap request modal hanya memuat `per_page` baris (`10`, `25`, `50`, `100`, atau `250` baris).
2. **Optimasi Count Query & Caching Ringan:**
   - Query `COUNT(*)` untuk total pagination menggunakan cache singkat berbasis hash query (`30–60 detik`) agar perpindahan halaman (`page 1 → page 2 → page 3`) berjalan dalam **< 40 ms** tanpa menghitung ulang `COUNT(*)` berulang kali pada query yang sama.
3. **Zero N+1 Query:**
   - Pada `PopulationMasterAdapter` dan `CrossOpdCitizenAdapter`, relasi ke `opd_person_matches`, `opd_dataset_records`, dan `form_answer_locations` dimuat secara batch (`whereIn`) hanya untuk `10–250` ID baris yang sedang tampil di halaman aktif!

---

## 15. Diagram Mermaid (Arsitektur & Aliran Data dari KPI ke Modal Tabel)

### 15.1 Sequence Diagram: Alur Klik "Lihat Data" hingga Render Modal Universal

```mermaid
sequenceDiagram
    actor Admin as SUPER-ADMIN
    actor User as Wali Kota / Admin
    participant UI as Summary MV / Executive Intelligence
    participant ConfigDB as DB: analytics_drilldown_configs
    participant Modal as UniversalDynamicDataTableModal
    participant Service as UniversalTableQueryService
    participant Profile as Survey / Person-NIK / OPD Adapter

    Admin->>ConfigDB: Atur kolom, label, urutan, format, masking per drilldown_key
    Note over ConfigDB: Perubahan columns_config TIDAK mengubah default_filters/KPI!

    User->>UI: Klik "Lihat Data" (membawa drilldown_key + optional clicked category)
    UI->>Modal: Dispatch open-universal-data-table(drilldown_key, narrowing_filters)
    Modal->>Service: fetchPage(context, tableState, auth()->user())
    Service->>ConfigDB: Muat profil & columns_config milik drilldown_key ini
    ConfigDB-->>Service: profile_type + default_filters (locked) + columns_config
    Service->>Profile: Pilih Adapter (SurveyDataTable / PersonNIK / OPD / Cross-OPD)
    Profile-->>Modal: NormalizedTableResponse (Grain & Kolom Akurat, 100% Terkonsolidasi)
```

### 15.2 Component Architecture Diagram (1 Engine, 3 Profil Utama, Konfigurasi per `drilldown_key`)

```mermaid
flowchart TB
    subgraph TRIGGERS["Titik Pemicu 'Lihat Data' (Berbasis drilldown_key)"]
        T1["Summary Data Warga MV: Kelompok Survey\n(survey.total.*, survey.nop.*, survey.imb.*, survey.anomaly.*)"]
        T2["Summary Data Warga MV: Kelompok Perorangan\n(person.total, person.gender.*, person.region.*, person.religion, person.age_group)"]
        T3["Executive Intelligence: KPI, Grafik & Hero\n(Shared drilldown_key / indicator.{code} + Clicked Chart Category)"]
        T4["Total Data Warga & Peta Kependudukan"]
    end

    CONFIG[("analytics_drilldown_configs\n(Per-Key: profile_type, default_filters,\ncolumns_config, allowed_roles)")]
    MODAL["UniversalDynamicDataTableModal\n(Single Reusable Modal Component)"]
    QS["UniversalTableQueryService\n(RBAC, PII Masking, Locked Baseline + User Filter)"]

    subgraph PROFILES["1 Engine → 3 Profil Tampilan & Adapter"]
        P1["Profil 1: Survey Data Table\n(SurveyDataTableAdapter: form_answers + facts_answer\n8 Kolom Kanonik Daftar Data Survey)"]
        P2["Profil 2: Person / NIK Data Table\n(PopulationMasterAdapter: kk_anggotas + facts_warga\nGrain 1 Individu Unik + Atribut Dinamis)"]
        P3["Profil 3: Dynamic OPD & Cross-OPD\n(OpdDatasetSchema / OpdUnnested / CrossOpdCitizen)"]
    end

    T1 & T2 & T3 & T4 --> MODAL
    MODAL <--> CONFIG
    MODAL --> QS
    QS --> P1 & P2 & P3
```

---

## 16. Wireframe UI Modal Universal Dynamic Data Table

```text
+======================================================================================================================+
| [3.5px Top Gradient Accent Strip: Blue -> Indigo -> Pink -> Emerald]                                                 |
| [BAPENDA] [Dataset: Wajib Pajak & NOP PBB-P2] [Schema v1] [Sync: 22 Nov 2026, 00:44 WIB]      [Lihat di Peta] [⛶] [✕]|
| DATA OBJEK PAJAK PBB BELUM LUNAS                                                                 [7.050 Data Cocok]  |
| Daftar objek pajak (NOP) yang memenuhi kriteria indikator PBB Belum Lunas / Kurang Bayar.                            |
| 🔒 Kriteria Indikator: [Status SPPT IN (Belum Bayar, Kurang Bayar)]                                                  |
+----------------------------------------------------------------------------------------------------------------------+
| [🔍 Cari NOP, NIK, Nama, Alamat...]   [🌪️ Filter Dinamis (1) ▾]   [👁️ Kolom (7/18) ▾]   [Tampil: 25 ▾]   [🔄 Refresh] |
| +------------------------------------------------------------------------------------------------------------------+ |
| | Filter Dinamis Dataset Bapenda:                                                                                  | |
| | [Kecamatan OP: TAMPAN ▾] [Kelurahan OP: Semua ▾] [Tahun Pajak: Semua ▾] [Tunggakan Min: Rp 0] [Reset Filter]     | |
| +------------------------------------------------------------------------------------------------------------------+ |
+----------------------------------------------------------------------------------------------------------------------+
| NOP ⇅              | NIK WP (Masked)  | Nama WP       | Kecamatan OP ⇅ | Tahun ⇅ | Status SPPT  | Total Tunggakan ⇅ | Aksi          |
|--------------------|------------------|---------------|----------------|---------|--------------|-------------------|---------------|
| 147108001200401230 | 1471********0021 | A**** F****   | TAMPAN         | 2026    | [Belum Bayar]| Rp 4.250.000      | [Detail][Peta]|
| 147108001200401891 | 1471********0089 | D*** S******  | TAMPAN         | 2026    | [Belum Bayar]| Rp 2.180.000      | [Detail][Peta]|
| 147108001500200412 | 1471********0144 | B*** R******  | TAMPAN         | 2026    | [Kurang Byr] | Rp 1.050.000      | [Detail][Peta]|
| ...                | ...              | ...           | ...            | ...     | ...          | ...               | ...           |
+----------------------------------------------------------------------------------------------------------------------+
| Menampilkan 1 sampai 25 dari 1.642 data (Terfilter dari 7.050 data indikator)     [«] [‹] [1] [2] [3] ... [66] [›] [»]|
+======================================================================================================================+
```

---

## 17. Strategi Pengujian & Matriks 20 Acceptance Criteria

| No | Acceptance Criteria (Bagian 17 Addendum Prompt) | Mekanisme Pemenuhan dalam Desain Arsitektur |
|---:|---|---|
| 1 | Hanya terdapat satu implementasi utama Universal Dynamic Data Table | Satu komponen `<livewire:analytics.universal-dynamic-data-table-modal />` digunakan di seluruh aplikasi. |
| 2 | Komponen dapat menampilkan dataset dari berbagai OPD | Didukung oleh `OpdDatasetSchemaAdapter` & `OpdUnnestedJsonArrayAdapter` untuk seluruh 9 dataset aktif (Bapenda, Disnaker, Dinkop, Disperindag, PUPR) maupun dataset baru. |
| 3 | Kolom dapat berubah berdasarkan metadata dataset | `UniversalColumnResolverService` membangun definisi kolom secara dinamis dari `opd_dataset_fields` dan introspeksi JSONB. |
| 4 | Tipe field memiliki formatter yang sesuai | `UniversalValueFormatterService` memformat 15 tipe data semantik (Rupiah, Persen, Tanggal ID, Status Badge, Koordinat, Masked Identifier, JSON/Array Summary). |
| 5 | Filter dapat dibuat secara dinamis | Panel filter di dalam modal merender kontrol (`Select2`, `Number Range`, `Date Range`, `Boolean`) sesuai metadata `filter_control` kolom dataset aktif. |
| 6 | Search berjalan melalui backend | Pencarian `searchQuery` dieksekusi di PostgreSQL (`ILIKE`) pada field yang `searchable = true`. |
| 7 | Pagination berjalan melalui backend | Menggunakan `LIMIT` & `OFFSET` di PostgreSQL + `WithCustomPagination` & `<x-custom.table.pagination>`. |
| 8 | Sorting berjalan melalui backend | Klik header kolom menjalankan `ORDER BY` di PostgreSQL dengan validasi whitelist kolom dan safe numeric casting. |
| 9 | Modal dapat digunakan untuk dataset kecil maupun besar | Mendukung dataset 44 baris (`Subsidi Bunga`) hingga 173.188 baris (`Data Warga`) tanpa memuat seluruh data ke memori browser. |
| 10 | Hasil KPI dapat ditampilkan dalam modal | Klik `Lihat Data` pada seluruh KPI di `/executive-intelligence` membuka modal ini dengan `locked_filter_rules` dari KPI tersebut. |
| 11 | Hasil grafik dapat ditampilkan dalam modal | Klik elemen/baris pada grafik di `/executive-intelligence` membuka modal ini dengan filter dimensi yang diklik. |
| 12 | Hasil statistik Total Data Warga dapat ditampilkan dalam modal | Komponen `Total Data Warga` dapat membuka modal ini melalui `PopulationMasterAdapter`. |
| 13 | Hasil filter PBB dapat ditampilkan dalam modal | Klik detail data PBB Lunas (`5.272` rumah / `8.586` NOP) atau Belum Lunas (`4.045` rumah / `7.050` NOP) dapat dibuka langsung di modal ini. |
| 14 | Hasil filter lintas OPD dapat ditampilkan dalam modal | `CrossOpdCitizenAdapter` menampilkan hasil gabungan `AND`/`OR` lintas OPD dengan pola `Common Columns + Expandable Dataset-Specific Attributes`. |
| 15 | Data detail sesuai dengan definisi indikator | Backend memvalidasi ulang dan menerapkan `filter_rules`, `source_type`, serta `COUNT_DISTINCT` key dari indikator sehingga jumlah baris modal konsisten dengan angka KPI. |
| 16 | Action Lihat di Peta bekerja apabila tersedia lokasi valid | Tombol `Lihat di Peta` muncul hanya jika record memiliki koordinat langsung atau tertaut ke rumah survei (`form_answer_id`), lengkap dengan `location_disclaimer`. |
| 17 | Tidak ada navigasi otomatis ke OPD Explorer untuk kebutuhan drill-down | Seluruh link `route('opd.explorer')` pada komponen drill-down analitik diganti menjadi pembukaan `UniversalDynamicDataTableModal`. |
| 18 | OPD Explorer tetap berfungsi sebagai halaman eksplorasi mandiri | Rute `/opd/explorer` dan komponen `OpdDatasetExplorer` tetap utuh 100% untuk penggunaan eksplorasi mandiri oleh `SUPER-ADMIN`. |
| 19 | Permission dan masking diterapkan | Validasi RBAC, scope wilayah Kecamatan/Kelurahan, blokir `top_secret` DP3A, dan PII masking diterapkan di backend `UniversalTableQueryService`. |
| 20 | Komponen dapat digunakan kembali tanpa membuat tabel khusus untuk setiap OPD | Penambahan OPD atau dataset baru otomatis dikenali dari `opd_dataset_fields` tanpa perlu membuat komponen Blade/Livewire baru. |

---

## 18. Keputusan Desain Terkunci (Hasil Review `/grill-me` Fase P5)

Kelima cabang desain berikut telah disepakati bersama pengguna dan menjadi acuan final implementasi Fase P5:

1. **Cakupan Aktivasi Penuh (5 Titik Analitik Utama):**
   - `<livewire:analytics.universal-dynamic-data-table-modal />` langsung diaktifkan pada seluruh titik analitik utama:
     1. `/executive-intelligence` (Consolidated Hero Pillars, Sector KPI Cards, Charts/Distribusi Wilayah, Cross-OPD Regional Matrix, AI Insights)
     2. `/analytics/studio` (Live Preview & Zero-Result Diagnostic)
     3. `/data/survey/data-warga-pku/summary/mv` (menghidupkan tombol `Lihat Data` pada `<x-custom.etc.modern-summary-card>`)
     4. `/data/warga/all/list` (komponen `Total Data Warga — Terkonsolidasi`)
     5. `/kependudukan` (tombol **Lihat Tabel Data Universal** untuk Quick Filter PBB & Filter Gabungan Lintas OPD)
2. **Privasi Data Sensitif (Role-Based + Mode Presentasi):**
   - `SUPER-ADMIN` dan `WALIKOTA` melihat NIK/NOP penuh secara default + memiliki tombol toggle **"Mode Presentasi (Samarkan PII)"** di header modal.
   - Role lain (`ADMIN`, `ADMIN-KECAMATAN`, `ADMIN-KELURAHAN`, dll.) selalu melihat NIK & No. HP ter-masking (`147108******0001`).
3. **Ekspor Data dari Modal (Selalu Background Job — Standar Scheduler Task V.1.0):**
   - Seluruh ekspor Excel/CSV dari dalam `UniversalDynamicDataTableModal` **selalu** diproses secara asinkron melalui `TrackedJob` (`app/Jobs/Tracked/ExportUniversalAnalyticsTableJob.php`) + trait `WithJobProgress` + `<x-custom.job-progress-overlay />`, memproses query secara *chunked* (500–1000 baris) dan mencatat log eksekusi ke `scheduled_task_logs` agar selalu terpantau di Scheduler Monitor tanpa risiko timeout atau kehabisan memori.
4. **Konfigurasi Kolom Dinamis (Hybrid):**
   - *Auto-Discovery* cerdas memilih 6–8 kolom terbaik secara otomatis dari `analytics_dataset_fields` / `opd_dataset_fields`.
   - `SUPER-ADMIN` dapat melakukan *override* pilihan dan urutan kolom per indikator (`drilldown_columns`) di **Analytics Studio**.
   - Pengguna akhir tetap memiliki popover **"Atur Kolom"** di dalam modal untuk menyembunyikan/menampilkan kolom sementara selama sesi eksplorasi.
5. **Integrasi "Lihat di Peta" (Buka di Tab Baru):**
   - Baik tombol **Lihat di Peta** pada header modal (seluruh hasil terfilter) maupun pada baris data spesifik (zoom & fokus ke titik/bangunan) selalu membuka `/kependudukan` di **Tab Baru (`target="_blank" rel="noopener noreferrer"`)** agar posisi modal, filter aktif, dan halaman Executive Intelligence tidak hilang.

---

## 19. Profil 1: Survey Data Table Profile & Katalog 18 `drilldown_key` Survey

### 19.1 Audit Pemisahan Profil Tabel & Temuan Bug di `/data/survey/data-warga-pku/summary/mv`

Hasil pengujian aktual pada [SummaryDataWargaPkuPage.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Livewire/SummaryDataWargaPkuPage.php) dan [DashboardSummaryMvService.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Services/DashboardSummaryMvService.php) membuktikan 3 koreksi arsitektural wajib:
1. **`SummaryDataWargaPkuPage::openDetail()` Sebelumnya Memaksa Seluruh Kartu Menggunakan `source_type = 'population_master'`:** Akibatnya, klik **Lihat Data** pada kartu survei (`Total Data Survey`, `Data Diajukan`, `Terverifikasi Kelurahan`, `Data Ditolak`, `NOP Terdata`, `IMB/PBG`, `Bangunan Layak Huni`, `Total Data Anomali`) menampilkan baris warga (`kk_anggotas`), **bukan record survei/bangunan (`form_answers`)**!
2. **Bug Copy-Paste `url_api` pada Kartu IMB/PBG:** Pada `SummaryDataWargaPkuPage::buildConfigView()` baris `731` dan `748`, baik `imb_pbg_terdata` (*Jumlah IMB/PBG Terdata*) maupun `imb_pbg_belum_terdata` (*Jumlah IMB/PBG Belum Terdata*) sama-sama keliru mengisi `'url_api' => '/api/dashboard/persil-belum-nop'`. Keduanya wajib diganti ke identitas `drilldown_key` yang akurat (`survey.imb.registered` dan `survey.imb.unregistered`).
3. **Konsep `drilldown_key` sebagai Kunci Konfigurasi Tunggal:** Setiap aksi **Lihat Data** kini wajib membawa `drilldown_key` unik sehingga dua indikator yang membaca tabel dasar yang sama (`form_answers` atau `kk_anggotas`) dapat memiliki **filter default (`default_filters`)** dan **konfigurasi kolom (`columns_config`)** yang terpisah serta independen. Mengubah kolom untuk `survey.total.submitted` tidak pernah menimpa `survey.total.rejected`, dan mengubah kolom tidak pernah mengubah filter perhitungan KPI!

### 19.2 Struktur Kolom Default **Survey Data Table Profile (`survey_table_profile`)**

Ketika `drilldown_key` termasuk dalam profil survei (`survey.*`), `UniversalDynamicDataTableModal` menggunakan **`SurveyDataTableAdapter`** yang menggabungkan tabel `form_answers` + `mv_dashboard_data_warga_pku_facts_answer` (atau `form_answer_workflow_states` + `form_answer_locations` + `form_answer_blocks` + `media`) dengan **grain = 1 baris per bangunan survei (`form_answer_id`)**, serta mengikuti 8 kolom kanonik halaman **Daftar Data Survey** ([table-map-warga-list.blade.php](file:///Users/rasyidabdulhalim/Herd/STARTER/resources/views/livewire/data/table-map-warga-list.blade.php)):

| No | `column_key` | Nama Kolom Default | Sumber Data & Logika Render (Mengikuti Daftar Data Survey Existing) | Default Visible |
|---:|---|---|---|---|
| **1** | `foto_bangunan` | **Foto Bangunan** | `answers->'verifikasi_surveyor'->>'foto_bangunan_tampak_depan'` atau media koleksi `survey_uploads` (`default-image-data-warga.png` jika kosong), dirender sebagai thumbnail `56x56px` yang dapat diklik untuk preview penuh. | ✅ Ya |
| **2** | `tanggal_pendataan` | **Tanggal Pendataan** | `form_answers.created_at` diformat `d M Y, H:i` (WIB). | ✅ Ya |
| **3** | `id_survey_blok` | **ID Survey & ID Blok** | Badge `#form_answers.id` + badge `#map_blocks.id` dari `form_answer_blocks` (atau badge *"Blok tidak terdata"* jika di luar/tanpa blok). | ✅ Ya |
| **4** | `jenis_bangunan` | **Jenis Bangunan** | Dual badge `jenis_bangunan` (`Hunian` / `Usaha` / `Fasilitas Umum` / `Lainnya`) + `sub_jenis_bangunan` (`Rumah Tinggal`, `Ruko`, dll.) dari `answers->'informasi_bangunan'`. | ✅ Ya |
| **5** | `jumlah_penghuni` | **Jumlah Penghuni** | Badge jumlah penghuni (`total_warga` / `answers->'informasi_alamat'->>'jumlah_penghuni'`) beserta badge `total_kk` KK. | ✅ Ya |
| **6** | `wilayah` | **Wilayah** | Badge berurutan: `RT` (kuning), `RW` (info), `Kelurahan`, `Kecamatan`. | ✅ Ya |
| **7** | `koordinat` | **Koordinat** | Ringkasan `alamat_lengkap` + tombol **`Lihat di Peta`** (buka `/kependudukan?focus_answer={id}` di tab baru) jika `latitude, longitude` valid. | ✅ Ya |
| **8** | `status_survey` | **Status Survey** | Badge status dari `form_answer_workflow_states`: `Diajukan` (`status=1, rejected=false`), `Terverifikasi Kelurahan` (`status=2, rejected=false`), `Terverifikasi Kecamatan` (`status>=3, rejected=false`), `Ditolak Oleh: Kelurahan/Kecamatan` (`rejected=true`) + catatan `pesan_penolakan`. | ✅ Ya |
| *Ops.* | `nop_pbb`, `imb_pbg`, `kelayakan_bangunan`, `status_hunian`, `pdam_status`, `anomaly_count`, `pesan_penolakan` | *Atribut Tambahan Survei* | Dapat diaktifkan otomatis oleh preset `drilldown_key` terkait atau diatur oleh `SUPER-ADMIN` di *Drilldown Table Configuration*. Contoh: `survey.nop.*` menampilkan kolom **`nop_pbb`** secara default; `survey.anomaly.*` menampilkan kolom **`anomaly_count`**; `survey.total.rejected` menampilkan kolom **`pesan_penolakan`**. | Kontekstual |

### 19.3 Katalog Lengkap 18 `drilldown_key` Kelompok Survey & Aturan Rekonsiliasi Angka

Seluruh filter di bawah diaudit langsung dari query `DashboardSummaryMvService::buildOverview()` ([DashboardSummaryMvService.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Services/DashboardSummaryMvService.php#L125-L162)):

| No | `drilldown_key` | Nama Statistik (`Lihat Data`) | Kondisi Filter Query Aktual (`mv_dashboard_data_warga_pku_facts_answer`) | Aturan Rekonsiliasi Jumlah dengan Card |
|---:|---|---|---|---|
| 1 | `survey.total.all` | Total Data Survey | `survey_id = 1` (seluruh `form_answers` aktif) | 100% sama: `COUNT(*) = total_pendataan` |
| 2 | `survey.total.submitted` | Data Diajukan | `status_survey = 1 AND status_penolakan IS FALSE` | 100% sama (`COUNT(*)`) |
| 3 | `survey.total.verified_kelurahan` | Data Terverifikasi Kelurahan | `status_survey = 2 AND status_penolakan IS FALSE` | 100% sama (`COUNT(*)`) |
| 4 | `survey.total.verified_kecamatan` | Data Terverifikasi Kecamatan | `status_survey >= 3 AND status_penolakan IS FALSE` | 100% sama (`COUNT(*)`) |
| 5 | `survey.total.rejected` | Data Ditolak | `status_penolakan IS TRUE` | 100% sama (`Ditolak Kel + Kec`) |
| 6 | `survey.nop.registered` | Jumlah NOP Terdata | `nop_status = 'Ada'` | 100% sama (`COUNT(*)`) + default tampil kolom `nop_pbb` |
| 7 | `survey.nop.unregistered` | Jumlah Belum Ada NOP / Tidak Terdata | `nop_status = 'Tidak Ada'` | 100% sama (`COUNT(*)`) |
| 8 | `survey.imb.registered` | Jumlah IMB/PBG Terdata | `imb_pbg = 'Ada'` | 100% sama (`COUNT(*)`) + default tampil kolom `imb_pbg` |
| 9 | `survey.imb.unregistered` | Jumlah IMB/PBG Belum Terdata | `imb_pbg != 'Ada' OR imb_pbg IS NULL` | 100% sama (`COUNT(*)`) |
| 10 | `survey.building.type` | Berdasarkan Jenis Bangunan | `jenis_bangunan IS NOT NULL` (+ sub-filter dimensi jika klik kategori: `Hunian`, `Usaha`, `Fasilitas Umum`, `Lainnya`) | 100% sama per kategori jenis bangunan |
| 11 | `survey.building.eligible` | Jumlah Bangunan Layak Huni | `kelayakan_bangunan = 'Layak'` | 100% sama (`COUNT(*)`) + tampil kolom `kelayakan_bangunan` |
| 12 | `survey.building.ineligible` | Jumlah Bangunan Tidak Layak Huni | `kelayakan_bangunan = 'Tidak Layak'` | 100% sama (`COUNT(*)`) + tampil kolom `kelayakan_bangunan` |
| 13 | `survey.anomaly.all` | Total Data Anomali | `anomaly_count > 0` | **Rekonsiliasi Eksplisit:** Header menampilkan `COUNT(*)` survey unik **dan** `SUM(anomaly_count)` total temuan aturan anomali agar persis sama dengan angka `total_data_anomali`! |
| 14 | `survey.anomaly.pending` | Data Survey Anomali Masih Diajukan | `anomaly_count > 0 AND status_survey = 1 AND status_penolakan IS FALSE` | Menampilkan `COUNT(*)` survey & `SUM(anomaly_count)` temuan |
| 15 | `survey.anomaly.verified_kelurahan` | Data Survey Anomali Terverifikasi Kelurahan | `anomaly_count > 0 AND status_survey = 2 AND status_penolakan IS FALSE` | Menampilkan `COUNT(*)` survey & `SUM(anomaly_count)` temuan |
| 16 | `survey.anomaly.verified_kecamatan` | Data Survey Anomali Terverifikasi Kecamatan | `anomaly_count > 0 AND status_survey >= 3 AND status_penolakan IS FALSE` | Menampilkan `COUNT(*)` survey & `SUM(anomaly_count)` temuan |
| 17 | `survey.anomaly.rejected_kelurahan` | Data Survey Anomali Sudah Ditolak Kelurahan | `anomaly_count > 0 AND status_survey = 1 AND status_penolakan IS TRUE` | Menampilkan `COUNT(*)` survey & `SUM(anomaly_count)` temuan |
| 18 | `survey.anomaly.rejected_kecamatan` | Data Survey Anomali Sudah Ditolak Kecamatan | `anomaly_count > 0 AND status_survey >= 2 AND status_penolakan IS TRUE` | Menampilkan `COUNT(*)` survey & `SUM(anomaly_count)` temuan |

---

## 20. Profil 2: Person / NIK Data Table Profile & Katalog `drilldown_key` Perorangan

### 20.1 Grain Data Individu & Anti-Duplikasi

Untuk seluruh indikator kelompok perorangan pada **Summary Data Warga MV**, **Total Data Warga — Terkonsolidasi**, dan KPI kependudukan di **Executive Intelligence**, sistem wajib menggunakan **Person / NIK Data Table Profile (`person_nik_table_profile`)**:
- **Grain Baku:** **1 baris = 1 individu (`kk_anggotas.id` aktif dengan `deleted_at IS NULL`)** yang tertaut ke entitas induk `persons` (`person_id`) dan survei rumah (`form_answer_id`), sehingga tidak pernah terjadi duplikasi baris akibat *join 1-to-many* ke dataset OPD (`opd_person_matches`) atau ke tabel transaksi!
- **Sumber Field Dinamis Aktual (`kk_anggotas` + `mv_dashboard_data_warga_pku_facts_warga`):**
  - `nik`, `nama`, `jk` (`L`/`P`), `tgl_lahir`, `usia` / `usia_range`, `agama`, `status_warga_pekanbaru` / `status_warga_pku`, `status_hubungan`, `status_bekerja`, `jenis_pekerjaan`, `pendidikan_terakhir`, `jurusan_terakhir`, `alamat`, `kecamatan`, `kelurahan`, `rw`, `rt`, `no_kk`, `status_kematian`, `is_nik_temporary`, `opd_sectors_summary` (dari batch `opd_person_matches`).
- **Keterhubungan Dataset OPD (opsional per `drilldown_key`):** Untuk KPI lintas-OPD (misal *Pencari Kerja AK-1* atau *UMKM Binaan* pada level orang), backend tetap mengunci `1 baris = 1 orang unik` dan menyertakan atribut ringkasan OPD melalui batch query.

### 20.2 Katalog `drilldown_key` Kelompok Perorangan / NIK (`person.*`)

| No | `drilldown_key` | Nama Fungsi Lihat Data | Kondisi Filter Query Aktual (`kk_anggotas` / `facts_warga`) | Kolom Default Terkonfigurasi (Dapat Diubah `SUPER-ADMIN`) |
|---:|---|---|---|---|
| 1 | `person.total` | Jumlah Warga | Seluruh warga aktif (`kk_anggotas.deleted_at IS NULL`) | `nik`, `nama`, `jk`, `status_warga_pekanbaru`, `kecamatan`, `kelurahan`, `status_kematian` |
| 2 | `person.kk.head` | Jumlah Kartu Keluarga (KK) | `DISTINCT ON (kk_id)` memprioritaskan `status_hubungan = 'Kepala Keluarga'` | `no_kk`, `nik`, `nama`, `jumlah_anggota_kk`, `kecamatan`, `kelurahan`, `rw_rt` |
| 3 | `person.gender.male` | Warga Laki-laki | `LOWER(TRIM(ka.jk)) = 'l'` | `nik`, `nama`, `usia`, `tgl_lahir`, `kecamatan`, `kelurahan` |
| 4 | `person.gender.female` | Warga Perempuan | `LOWER(TRIM(ka.jk)) = 'p'` | `nik`, `nama`, `usia`, `tgl_lahir`, `kecamatan`, `kelurahan` |
| 5 | `person.region.pekanbaru` | Warga Pekanbaru | `ka.status_warga_pekanbaru = true` | `nik`, `nama`, `status_warga_pekanbaru`, `alamat`, `kecamatan`, `kelurahan` |
| 6 | `person.region.non_pekanbaru` | Non Warga Pekanbaru | `ka.status_warga_pekanbaru = false` | `nik`, `nama`, `status_warga_pekanbaru`, `alamat`, `kecamatan`, `kelurahan` |
| 7 | `person.religion` | Total Warga Berdasarkan Agama | `ka.agama IS NOT NULL` (+ sub-filter jika klik agama spesifik: `Islam`, `Kristen`, `Katolik`, `Hindu`, `Buddha`, `Khonghucu`) | `nik`, `nama`, `agama`, `jk`, `kecamatan`, `kelurahan` |
| 8 | `person.age_group` | Berdasarkan Usia Warga | Penghitungan usia dari `ka.tgl_lahir` / `usia_range` (+ sub-filter jika klik rentang usia: `Balita (0-4)` .. `Lansia (60+)` / `Tidak Diketahui`) | `nik`, `nama`, `tgl_lahir`, `usia_range`, `jk`, `kecamatan`, `kelurahan` |

---

## 21. Halaman Khusus Konfigurasi Tampilan Data (`Drilldown Table Configuration`)

Untuk memenuhi kebutuhan *dynamic per-action column customization* tanpa menyatukan seluruh indikator ke satu pengaturan global:

### 21.1 Lokasi & Daftar Konfigurasi (`analytics_drilldown_configs`)
- Ditempatkan sebagai workspace utama pada **`/analytics/studio`** (Tab **"Konfigurasi Tampilan Data / Drilldown Table"**) khusus `SUPER-ADMIN`.
- Menampilkan daftar seluruh `drilldown_key` dengan pencarian nama/key dan filter kategori (`Semua` | `Survey & Bangunan` | `Perorangan / NIK` | `Dataset OPD` | `Lintas OPD`), memuat kolom:
  - Nama Fungsi `Lihat Data` & `drilldown_key`
  - Kategori & Profil Tabel (`Survey Table Profile` / `Person / NIK Profile` / `Dynamic OPD Profile`)
  - Sumber Data / Dataset & Indikator Terkait
  - Jumlah Kolom Aktif (misal `8 dari 15 kolom`)
  - Status (`Aktif` / `Default` / `Terkustomisasi`) & Timestamp Terakhir Diubah (`updated_at`)

### 21.2 Lima Panel Editor Detail per `drilldown_key`

Saat `SUPER-ADMIN` membuka salah satu konfigurasi `drilldown_key`, editor menampilkan 5 bagian terstruktur:
- **A. Informasi Sumber (Read-Only Tervalidasi):** Nama indikator/fungsi, Deskripsi, Jenis Data & Profil Tabel, Dataset/Tabel Sumber, `drilldown_key`, dan ringkasan query tervalidasi (`default_filters` yang **tidak bisa** dirusak oleh pengaturan kolom).
- **B. Pemilihan Kolom Dinamis (Checkbox Berbasis Metadata Aktual):** Seluruh field yang diizinkan oleh adapter & permission dimuat secara dinamis (`SurveyDataTableAdapter::availableFields()`, `PopulationMasterAdapter::availableFields()`, `DatasetProfilerService::discoverAvailableFields()`). Tidak ada daftar kolom statis yang di-hardcode di Blade.
- **C. Pengaturan Per Kolom (Tabel Interaktif Atribut Kolom):** Untuk setiap kolom yang dicentang, `SUPER-ADMIN` dapat mengatur:
  1. `visible` (Tampil / Sembunyi default)
  2. `label` (Nama header kolom sesuai istilah kebijakan)
  3. `order` (Urutan kolom: Geser Naik/Turun atau nomor urut)
  4. `width` (Otomatis / Compact / Sedang / Lebar)
  5. `alignment` (`left` / `center` / `right`)
  6. `format` (Salah satu dari 15 *Semantic Formatters*)
  7. `sortable` (Bisa di-sort)
  8. `searchable` (Masuk cakupan search box)
  9. `filterable` (Muncul sebagai filter dinamis di modal)
  10. `tooltip` (Teks bantuan saat hover header)
  11. `masking_rule` (`role_based_default` / `always_mask` / `none_if_permitted`)
  12. `pin_column` (`none` / `left`)
  13. `responsive_priority` (`always` / `tablet_up` / `desktop_only`)
- **D. Live Preview:** Panel pratinjau tabel di sisi kanan/bawah yang menggunakan data sampel terproteksi RBAC & PII masking dan **langsung berubah seketika** ketika `SUPER-ADMIN` mencentang/menghapus centang kolom atau mengubah label/urutan/formatnya.
- **E. Aksi Persistensi:**
  - **`Simpan Konfigurasi`** → Menyimpan `columns_config` ke tabel `analytics_drilldown_configs` untuk `drilldown_key` tersebut saja dan membersihkan cache metadata kolom agar bertahan permanen setelah refresh dan otomatis berlaku baik dari `/data/survey/data-warga-pku/summary/mv` maupun `/executive-intelligence`.
  - **`Reset ke Default`** → Mengembalikan `columns_config` milik `drilldown_key` tersebut ke preset awal profilnya tanpa memengaruhi `drilldown_key` lain.
  - **`Preview Modal`** → Membuka `<livewire:analytics.universal-dynamic-data-table-modal />` langsung untuk menguji tampilan final end-to-end.
  - **`Batalkan`** → Mengabaikan perubahan yang belum disimpan.
