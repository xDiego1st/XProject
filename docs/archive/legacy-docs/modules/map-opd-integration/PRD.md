# PRD — Dynamic OPD Integration Cards & Universal Dataset Detail Viewer
## Map Kependudukan (`/kependudukan`) — Modal Detail Block Data Rumah (Tab Integrasi OPD)

**Versi Dokumen:** 1.0 (Post-Audit Blueprint)  
**Tanggal:** 22 November 2026  
**Modul:** Map Kependudukan × Master Perencanaan Integrasi Data Sektoral OPD (SIDAK Pekanbaru)  
**Status:** Keputusan Desain Terkunci via `/grill-me` — Siap Implementasi

### Keputusan Desain Terkunci (`/grill-me`)
1. **Default Scope Data:** Konteks **Rumah Ini** (`house` — NIK penghuni & pemilik rumah), dilengkapi switch tab konteks ke **Seluruh Block** (`block`) dan (khusus `SUPER-ADMIN`/`WALIKOTA`/`ADMIN`) **Pratinjau Seluruh Dataset** (`all_dataset`).
2. **Tampilan OPD Tahap Perencanaan:** OPD yang memiliki dataset aktif ditampilkan di bagian atas (dikelompokkan per OPD); OPD tanpa dataset dilipat dalam section collapsible **"OPD Tahap Perencanaan"** di bagian bawah.
3. **Kebijakan PII (NIK & No. HP):** Tampilkan NIK & PII penuh secara langsung tanpa toggle untuk role **`SUPER-ADMIN` dan `ADMIN`**, dan **masking otomatis** (`147101******0001` / `0812****8901`) untuk seluruh role lainnya (tervalidasi penuh di backend).
4. **Detail Record:** **Inline Expandable Detail Row** di dalam tabel (klik tombol `Detail` membuka panel terstruktur berisi seluruh atribut + sub-tabel nested seperti `riwayat_tunggakan` tanpa modal bertumpuk).
5. **Sinkronisasi `integration_stage`:** Auto-resolve status efektif `Aktif` jika `records_count > 0`, auto-update `opd_datasets.integration_stage = 'live'` saat ingestion baru sukses, serta sinkronisasi data sekali (data fix) untuk 8 dataset Excel existing agar selaras di `/opd/sources` maupun `/kependudukan`.

---

## 1. Ringkasan Eksekutif & Tujuan Produk

Menjadikan Tab **Integrasi OPD** pada **Modal Detail Block Data Rumah** di halaman `/kependudukan` sebagai **Dynamic OPD Data Hub** yang:
1. Menggunakan halaman **Perencanaan Integrasi Data Sektoral OPD** (`/opd/sources`, tabel `opds`, `opd_datasets`, `opd_dataset_schemas`, `opd_dataset_fields`, `opd_dataset_records`, `opd_person_matches`) sebagai **Single Source of Truth**.
2. Menghapus seluruh kartu OPD hardcoded statis (12 kartu HTML statis) dan menggantinya dengan **Dynamic OPD Integration Cards** yang dikelompokkan per OPD serta mendukung multi-dataset per OPD.
3. Mengganti renderer Bapenda-only pada seksi **Data Yang Terintegrasi (Aktif)** menjadi **Universal Dynamic Dataset Viewer** berbasis metadata `opd_dataset_fields` + *schema-aware JSON/nested array resolver* yang mendukung search, filter, sort, pagination server-side, dan detail record tanpa navigasi keluar ke `/opd/explorer`.
4. Memisahkan secara tegas **konteks data** (data OPD yang terhubung dengan NIK warga pada rumah/block yang sedang dibuka vs data koordinat objek vs dataset yang belum terhubung) serta menegakkan **authorization & PII masking di backend**.

---

## 2. Audit Implementasi Existing (Temuan Aktual Source Code & Database)

### 2.1 Inventaris Komponen Aktual di Codebase

| Area | Lokasi File / Route Aktual | Temuan Audit |
|---|---|---|
| **Master Perencanaan OPD** | Route `/opd/sources` (`opd.sources.index`) → [OpdList.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Livewire/Opd/OpdList.php) | Sudah lengkap mengelola CRUD `opds`, `opd_datasets`, `opd_dataset_connections`, `opd_dataset_schemas`, `opd_dataset_fields`, drag-and-drop `sort_order`, dan safe cascade deletion. Hanya bisa diakses `SUPER-ADMIN`. |
| **Map Kependudukan** | Route `/kependudukan` (`kependudukan.map`) → [dynamic-spatial-map.blade.php](file:///Users/rasyidabdulhalim/Herd/STARTER/resources/views/livewire/components/spatial/dynamic-spatial-map.blade.php) | Modal Detail Block Data Rumah memiliki tab `integrasi_opd` (`#modal-panel-integrasi_opd`, baris 2856–3190). |
| **Seksi "Perencanaan Integrasi Data Sektoral OPD"** | [dynamic-spatial-map.blade.php](file:///Users/rasyidabdulhalim/Herd/STARTER/resources/views/livewire/components/spatial/dynamic-spatial-map.blade.php#L2883-L3189) | **100% HTML STATIS HARDCODED** (12 blok `<div>` manual: Bappeda s.d. Disdik). Tidak membaca DB `opds`/`opd_datasets`, tidak bisa diklik, tidak menampilkan multi-dataset, dan statusnya usang. |
| **Seksi "Data Yang Terintegrasi (Aktif)"** | [surveyor-map-scripts.blade.php](file:///Users/rasyidabdulhalim/Herd/STARTER/resources/views/livewire/public/surveyor-map-scripts.blade.php#L9315-L9458) (`renderIntegrasiOpd`) | **100% HARDCODED SKEMA BAPENDA PBB-P2** (`row.nop`, `row.wp_nama`, `row.wp_nik`, `row.op_alamat`, `row.tagihan_sekarang`, `row.total_tunggakan`, `row.riwayat_tunggakan`). Dataset non-Bapenda akan rusak/tampil `-` dan `Rp 0`. |
| **API Detail Rumah/Block** | [SurveyController.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Http/Controllers/Api/SurveyController.php#L2210-L2297) & [InternalMapDataProviderController.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Http/Controllers/Internal/InternalMapDataProviderController.php#L540-L583) | Mengambil `$integrations` dari **tabel/view legacy** `integrasi_data_opd` JOIN `opd_data_sources` (bukan `opd_datasets` + `opd_dataset_records` + `opd_person_matches`). Dataset baru tanpa `legacy_opd_data_source_id` tidak pernah muncul. |
| **Reusable Table Engine Existing** | [UniversalColumnResolverService.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Services/Analytics/Table/UniversalColumnResolverService.php) & [UniversalTableQueryService.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Services/Analytics/Table/UniversalTableQueryService.php) | Sudah tersedia untuk analitik (auto-discovery kolom, formatter, PII masking, nested JSONB `response_payload.data[]`, dan pagination server-side) — pola resolver-nya dapat di-reuse pada service Map OPD Viewer! |
| **Authorization / Policies** | [OpdDataSourcePolicy.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Policies/OpdDataSourcePolicy.php), [MapBlockPolicy.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Policies/MapBlockPolicy.php), [OpdDataset.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Models/Opd/OpdDataset.php) | `OpdDataset::isTopSecret()` tersedia, regional locking tersedia di `InternalMapDataProviderController`, namun endpoint detail belum memfilter `sensitivity_level = 'top_secret'` atau `is_active = false` dan belum menerapkan masking NIK di payload JSON. |

### 2.2 Audit Data Aktual di Database PostgreSQL (Per 22 Nov 2026)

| OPD (`opds`) | `opd.stage` | Dataset (`opd_datasets`) | Channel | `dataset.stage` | Sensitivitas | Fields | Total Record | Matched Warga (`opd_person_matches`) | Last Synced |
|---|---|---|---|---|---|---:|---:|---:|---|
| 1. Bappeda | `planned` | *(belum ada)* | - | - | - | 0 | 0 | 0 | - |
| 2. Bapenda (Aktif) | `live` | `bapenda_wajib_pajak_nop` — Identitas Wajib Pajak (NIK) disandingkan NOP PBB-P2 | `api` | `live` | `confidential` | 3 (nested JSON) | 9.225 | 9.224 | 2026-11-22 00:44 |
| 3. DPMPTSP | `planned` | *(belum ada)* | - | - | - | 0 | 0 | 0 | - |
| 4. Dinas PUPR | `live` | `dinas_pupr_pbg_sip_aman` — PBG SIP AMAN | `excel` | `planned` ⚠️ | `confidential` | 27 | 757 | 57 | 2026-11-21 23:56 |
| 5. Dinas Sosial | `planned` | *(belum ada)* | - | - | - | 0 | 0 | 0 | - |
| 6. Dinas Kesehatan | `planned` | *(belum ada)* | - | - | - | 0 | 0 | 0 | - |
| 7. DP3A (`top_secret=1`) | `planned` | *(belum ada)* | - | - | `top_secret` | 0 | 0 | 0 | - |
| 8. Disdalduk KB | `planned` | *(belum ada)* | - | - | - | 0 | 0 | 0 | - |
| 9. Disnaker | `live` | `disnaker_kartu_kuning_ak1` — Pencari Kerja Terdaftar (Kartu Kuning/AK-1) | `excel` | `planned` ⚠️ | `internal` | 17 | 2.616 | 268 | 2026-11-21 23:51 |
| 10. Dinas Koperasi & UMKM | `live` | `umkm_binaan_aktif` — Pelaku UMKM binaan aktif (NIK) | `excel` | `planned` ⚠️ | `internal` | 7 | 26.582 | 3.879 | 2026-11-22 00:56 |
| 10. Dinas Koperasi & UMKM | `live` | `dinas_koperasi_umkm_pelatihan_umkm` — Pelatihan UMKM | `excel` | `planned` ⚠️ | `confidential` | 12 | 848 | 134 | 2026-11-22 00:54 |
| 10. Dinas Koperasi & UMKM | `live` | `dinas_koperasi_umkm_penerima_pinjaman_subsidi_bunga` — Penerima Pinjaman Subsidi Bunga | `excel` | `planned` ⚠️ | `confidential` | 14 | 157 | 27 | 2026-11-22 00:19 |
| 11. Disperindag | `live` | `disperindag_pkl_pasar` — Pedagang pasar tradisional / PKL binaan | `excel` | `planned` ⚠️ | `internal` | 5 | 950 | 122 | 2026-11-22 00:21 |
| 11. Disperindag | `live` | `disperindag_data_pedagang_cfd` — Data Pedagang CFD | `excel` | `planned` ⚠️ | `confidential` | 4 | 294 | 44 | 2026-11-22 01:00 |
| 11. Disperindag | `live` | `disperindag_data_pedagang_cnd` — Data Pedagang CND | `excel` | `planned` ⚠️ | `confidential` | 3 | 386 | 41 | 2026-11-22 01:00 |
| 12. Disdik | `planned` | *(belum ada)* | - | - | - | 0 | 0 | 0 | - |

### 2.3 Ringkasan 6 Gap Kritis Hasil Audit

1. **Card Statis & Tidak Sinkron:** 8 dataset aktif (PUPR, Disnaker, Dinkop UMKM ×3, Disperindag ×3) sama sekali tidak tampil di card Tab Integrasi OPD `/kependudukan`.
2. **Ketidaksinkronan `opd_datasets.integration_stage`:** 8 dataset hasil import Excel sudah memiliki data aktual dan `last_synced_at`, tetapi `integration_stage` masih `'planned'`. Diperlukan resolver status efektif + auto-update `integration_stage = 'live'` saat ingestion selesai.
3. **Renderer Hardcoded Bapenda:** `renderIntegrasiOpd()` hanya bisa membaca array NOP PBB-P2 dan mengekspos NIK mentah.
4. **Query Legacy `integrasi_data_opd`:** `SurveyController` masih membaca view legacy `integrasi_data_opd`, bukan arsitektur multi-dataset `opd_dataset_records` + `opd_person_matches`.
5. **Kotoran Label Header Excel & Nested JSON:** Beberapa `opd_dataset_fields.display_label` mengandung karakter newline (`"TGL.\nDAFTAR"`, `"PENDIDIKA\nN"`), dan Bapenda menyimpan array objek pajak di dalam `mapped_payload.response_payload.data[]`.
6. **Belum Ada Pemisahan Konteks Block vs NIK vs Spasial:** Tidak ada indikator eksplisit apakah record yang tampil terkait NIK penghuni rumah, NIK pemilik bangunan, atau objek spasial, dan belum ada pembatasan akses `top_secret` + dataset nonaktif di API.

---

## 3. Arsitektur End-to-End & Single Source of Truth

### 3.1 Alur Sistem (Mermaid)

```mermaid
flowchart LR
    A["Perencanaan Integrasi OPD<br/>(/opd/sources)<br/>opds + opd_datasets"] --> B["Dataset Metadata & Schema<br/>opd_dataset_schemas<br/>opd_dataset_fields<br/>opd_dataset_connections"]
    B --> C["Dynamic OPD Integration Service<br/>(Backend Catalog + Block Context Resolver)"]
    C --> D["Dynamic Integration Cards<br/>(Grouped by OPD, Live Status & Block Match Badge)"]
    D -->|"Klik Card Dataset"| E["Dataset Selection State<br/>(Active Card Highlight + Maintain Block Context)"]
    E --> F["API: /internal/map-data/opd-datasets/{dataset}/records<br/>(Auth + Policy + Masking + Server-Side Query)"]
    F --> G["Data Yang Terintegrasi (Aktif)<br/>Header Konteks + Metadata Strip"]
    G --> H["Universal Dynamic Dataset Viewer<br/>(Dynamic Columns, Search, Filter, Sort, Pagination, Record Detail)"]
```

### 3.2 Prinsip Single Source of Truth (Tanpa Tabel Konfigurasi Duplikat)

- **Tidak membuat tabel baru untuk konfigurasi card Map Kependudukan.**
- Seluruh metadata dibaca langsung dari skema existing:
  - `opds`: `id`, `code`, `name`, `short_name`, `description`, `icon`, `color_theme`, `integration_stage`, `is_top_secret`, `sort_order`, `is_active`.
  - `opd_datasets`: `id`, `opd_id`, `code`, `name`, `description`, `category`, `integration_channel`, `integration_stage`, `has_nik_attribute`, `record_identity_strategy`, `sensitivity_level`, `active_schema_version_id`, `is_active`, `allow_gis_indexing`, `last_synced_at`.
  - `opd_dataset_schemas` & `opd_dataset_fields`: versi skema aktif, label kolom, tipe data, `is_nik_field`, `is_identity_key`, `is_searchable_facet`, `ordering`.
  - `opd_ingestion_batches`: status batch sinkronisasi terakhir (`completed`, `failed`, `running`) untuk mendeteksi status **"Perlu Perhatian"**.
  - `opd_person_matches` & `opd_dataset_records`: penghitungan jumlah record dataset total, jumlah warga tertaut global, dan jumlah record relevan dengan **block rumah / NIK penghuni yang sedang dibuka**.
- **Perubahan minimal yang direkomendasikan (tanpa mengubah skema utama):**
  - Saat `DatasetIngestionService` / `ExcelDatasetImporter` / `ApiDatasetFetcher` berhasil menyimpan record (`records_count > 0`), otomatis promosikan `opd_datasets.integration_stage = 'live'` (jika sebelumnya `'planned'`).
  - Tidak ada perubahan DDL/migrasi wajib pada tabel `opd_*` karena seluruh kolom yang dibutuhkan sudah tersedia di PostgreSQL saat ini.

---

## 4. Desain Dynamic OPD Integration Cards

### 4.1 Grouping & Layout

- Seksi **Perencanaan Integrasi Data Sektoral OPD** dirender secara dinamis dari API `/internal/map-data/opd-catalog?form_answer_id={id}&map_block_id={blockId}`.
- **Grouping per OPD** (diurutkan berdasarkan `opds.sort_order`):
  - OPD yang memiliki ≥ 1 dataset menampilkan **OPD Section Header** (Ikon OPD, Nama OPD, jumlah dataset, badge ringkas jumlah match pada rumah/block ini) diikuti **grid card dataset** (`grid-cols-1 sm:grid-cols-2 lg:grid-cols-3`).
  - OPD yang belum memiliki dataset (seperti Bappeda, DPMPTSP, Dinsos, Dinkes, Disdalduk KB, Disdik) dikelompokkan dalam bagian collapsible **"OPD Dalam Tahap Perencanaan (Belum Ada Dataset Aktif)"** agar tidak memenuhi layar ketika jumlah dataset aktif bertambah banyak.
  - Filter cepat di atas daftar card: **Semua**, **Ada Data di Rumah Ini**, **Aktif**, **Direncanakan**, plus kotak pencarian instan nama OPD/dataset.

### 4.2 Informasi yang Ditampilkan pada Setiap Card Dataset

Setiap card hanya menampilkan field yang tersedia (tanpa placeholder kosong/membingungkan):
- **Header:** Ikon/accent tema OPD, Nama Dataset, Badge Status Efektif.
- **Konteks Rumah/Block Aktif (Highlight Utama):**
  - Jika ada record cocok dengan penghuni rumah/block ini: badge hijau mencolok **`✓ {N} Data Terhubung di Rumah Ini`**.
  - Jika dataset aktif tetapi tidak ada penghuni rumah ini yang tercatat di dataset tersebut: badge netral **`0 Data di Rumah Ini`**.
- **Metadata Ringkas:**
  - Metode integrasi (`API` / `Excel` / `Hybrid` / `Callback`).
  - Kategori data (hanya tampil jika `category` tidak kosong).
  - Statistik ringkas: `{total_records} total record` • `{matched_warga} warga tertaut` (dipisahkan jelas, tidak pernah disamakan).
  - Waktu pembaruan terakhir (`last_synced_at` dalam format relatif/WIB jika tersedia).
- **Selected State:** Card yang sedang aktif ditampilkan di seksi **Data Yang Terintegrasi (Aktif)** memiliki border highlight (`ring-2 ring-emerald-400 bg-emerald-950/30`) + pill **`Sedang Ditampilkan`**.

### 4.3 Resolusi Status Efektif Dataset (Berbasis Kondisi Sistem Aktual)

| Status Tampil | Warna Badge | Kondisi Aktual dari Database | Dapat Diklik? |
|---|---|---|---|
| **Aktif** | Emerald | `is_active = true` AND (`integration_stage = 'live'` OR `records_count > 0`) AND batch terakhir tidak gagal | Ya (memuat data) |
| **Perlu Perhatian** | Amber/Rose | `is_active = true` AND batch sinkronisasi terakhir berstatus `failed` atau `active_schema_version_id IS NULL` | Ya (menampilkan data lama + banner peringatan) |
| **Menunggu Integrasi** | Sky | `is_active = true` AND `records_count = 0` AND memiliki `activeConnection` | Ya (menampilkan info status belum ada data tersinkron) |
| **Direncanakan** | Slate | `is_active = true` AND `integration_stage = 'planned'` AND `records_count = 0` | Ya (menampilkan info perencanaan, tanpa data palsu) |
| **Sangat Rahasia (Terkunci)** | Pink/Rose | `isTopSecret() = true` AND user tidak memiliki role berwenang | Tidak (disabled + penjelasan kebijakan privasi) |
| **Nonaktif** | Hidden / Gray | `is_active = false` | **Tidak ditampilkan sebagai aktif** dan diblokir `403/404` di backend |

---

## 5. Interaksi Card & Seksi "Data Yang Terintegrasi (Aktif)"

### 5.1 Alur Interaksi Saat Card Diklik

1. User membuka Modal Detail Block Data Rumah → klik tab **Integrasi OPD**.
2. Secara default saat tab dibuka:
   - Sistem memuat katalog OPD & dataset dari `/internal/map-data/opd-catalog` dengan `form_answer_id` (dan opsional `map_block_id`).
   - **Auto-select cerdas:** Jika ada dataset yang memiliki `house_match_count > 0` (misal Bapenda atau UMKM), sistem otomatis memilih dataset pertama yang memiliki data terhubung di rumah tersebut dan langsung menampilkannya di **Data Yang Terintegrasi (Aktif)**.
3. Ketika user mengklik card dataset lain:
   - Card tersebut ditandai sebagai **Selected (`activeDatasetId`)**.
   - Halaman **tetap berada di Modal Detail Block Data Rumah** (nol navigasi keluar ke `/opd/explorer`).
   - Seksi **Data Yang Terintegrasi (Aktif)** menampilkan **Skeleton Loading State** yang jelas.
   - Frontend memanggil `GET /internal/map-data/opd-datasets/{datasetId}/records` dengan membawa `form_answer_id`, `scope`, `page`, `per_page`, `search`, `sort_by`, `sort_dir`, dan `filters`.
   - Jika dataset berstatus `Direncanakan` / `Menunggu Integrasi` / `0 data di rumah ini`, tampilkan **Empty/Info State** yang jujur dan informatif (tanpa data dummy).

### 5.2 Header Area "Data Yang Terintegrasi (Aktif)"

Menampilkan informasi terstruktur & ringkas (dengan progressive disclosure untuk detail teknis):
- **Baris Utama:** Nama OPD, Nama Dataset, Badge Status Efektif, Badge Metode Integrasi (`API`/`Excel`).
- **Context Pill (Wajib Jelas):**
  - `🏠 Data OPD Terkait Warga di Rumah Ini ({N} record dari {M} NIK terhubung)` — mode default!
  - `🏘️ Data OPD Terkait Warga di Block Ini` — jika user memilih cakupan seluruh rumah dalam `map_block_id` (jika rumah berada di dalam block).
  - `🌐 Pratinjau Seluruh Dataset OPD (Khusus SUPER-ADMIN / WALIKOTA / ADMIN)` — toggle eksplisit terpisah agar tidak pernah tercampur dengan data rumah/block!
- **Statistik Terpisah (Anti-Konflasi):**
  - `Record Cocok (Rumah/Block)`: jumlah baris record yang relevan.
  - `Warga Terhubung (NIK)`: jumlah individu unik (`COUNT DISTINCT person_id / nik_hash`) yang cocok — **tidak disamakan dengan jumlah record** (misal 1 warga bisa punya 3 NOP PBB).
  - `Total Atribut`: jumlah field aktif pada schema versi `v{N}`.
  - `Pembaruan Terakhir`: timestamp `last_synced_at`.

---

## 6. Universal Dynamic Dataset Viewer & Penanganan Schema/JSON

### 6.1 Satu Komponen Reusable untuk Seluruh OPD

Tidak membuat tabel khusus Bapenda, Disnaker, Dinkop, PUPR, atau Disperindag. Satu **Universal Dynamic Dataset Viewer** (didukung backend service `MapOpdDatasetViewerService` yang me-reuse `UniversalColumnResolverService`) menangani seluruh dataset:

- **Dynamic Columns & Labels:**
  - Dibaca dari `opd_dataset_fields` pada `active_schema_version_id`.
  - Sanitasi label otomatis: menghapus `\r\n` / spasi ganda (mis. `"TGL.\nDAFTAR"` → `"Tgl. Daftar"`, `"PENDIDIKA\nN"` → `"Pendidikan"`).
  - Prioritas kolom default (6–7 kolom paling informatif di tabel utama agar tidak meluber horizontal; seluruh atribut lainnya tetap tampil di **Record Detail Drawer/Accordion**).
- **Dynamic Data Types & Formatting:**
  - `nik` → monospace + masking berbasis role (`147101******0001`).
  - `nop` → monospace highlight + tombol salin.
  - `currency` (`tagihan`, `tunggakan`, `retribusi`, `nilai_pinjaman`) → format `Rp 1.250.000`.
  - `status_badge` (`status_sekarang`, `status_terakhir`, `status_pencari_kerja`) → pill berwarna semantik (hijau/merah/amber).
  - `date` → format lokal `d M Y`.
  - `coordinate` → tampilkan dengan label **"Koordinat Objek Dataset (Bukan Lokasi Rumah Warga)"** agar tidak rancu dengan titik rumah survei.
- **Fitur Interaktif Server-Side:**
  - Search (pencarian teks pada atribut utama JSONB / NIK ter-hash).
  - Filtering dinamis (hanya untuk kolom dengan `is_searchable_facet = true` atau kategori ber-kardinalitas rendah seperti status/kecamatan/tahun).
  - Sorting (`sort_by`, `sort_dir` tervalidasi whitelist kolom schema).
  - Server-side Pagination (`per_page`: 10 / 25 / 50) — tidak pernah memuat seluruh dataset ke browser.
  - **Detail Record Expandable / Drawer:** menampilkan seluruh atribut key-value record (termasuk sub-tabel seperti `riwayat_tunggakan` pada objek nested JSON) secara terstruktur, **bukan dump JSON mentah**.

### 6.2 Penanganan Nested JSON & Schema Evolution

1. **Flat JSONB Dataset (Excel — Disnaker, Dinkop UMKM, Disperindag, PUPR):**
   - Setiap baris `opd_dataset_records` = 1 record di viewer; nilai diambil dari `mapped_payload->>'{field_key}'`.
2. **Nested Array JSONB Dataset (API — Bapenda `response_payload.data[]`):**
   - Deteksi otomatis jika schema memiliki field bertipe `json` yang berisi array objek (seperti `response_payload.data[]`).
   - Backend melakukan `CROSS JOIN LATERAL jsonb_array_elements(...)` agar setiap objek pajak (NOP) tampil sebagai 1 baris terstruktur dengan kolom dinamis (`NOP`, `Nama WP`, `Status`, `Tahun`, `Tagihan`, `Tunggakan`, `Alamat OP`), sementara sub-array `riwayat_tunggakan` disajikan sebagai expandable sub-table di detail record!
   - **Tidak pernah menampilkan string JSON mentah `{...}` di sel tabel.**
3. **Schema Versioning & Evolusi Atribut:**
   - Setiap record menyimpan `schema_id` asalnya. Jika dataset naik ke schema `v2` (atribut baru ditambah atau atribut lama dihapus):
     - Atribut baru yang belum ada pada record lama menampilkan fallback aman `—`.
     - Atribut lama yang tidak ada lagi di `v2` tetap dapat dilihat pada bagian *"Atribut Historis (Schema v1)"* di panel Detail Record tanpa merusak kolom tabel utama.

---

## 7. Konteks Data Block Rumah, Relasi NIK, & Provenance Spasial

| Konteks | Definisi Teknis | Label Wajib di UI | Aturan Isolasi |
|---|---|---|---|
| **Konteks Rumah (`house`) — Default** | Record `opd_dataset_records` yang terhubung via `opd_person_matches` (atau `extracted_nik_hash`) ke himpunan NIK penghuni (`kk_anggotas.person_id` / `kk_anggotas.nik`) dan NIK pemilik bangunan (`answers.informasi_bangunan.nik_kepemilikan_bangunan`) pada `form_answer_id` aktif. | `🏠 Terhubung via NIK Warga Rumah Ini` | Menyertakan nama warga penghuni & peran (`Kepala Keluarga` / `Anggota` / `Pemilik Bangunan`) pada tiap baris hasil. |
| **Konteks Block (`block`)** | Agregasi seluruh `form_answer_id` yang tergabung dalam `form_answer_blocks.map_block_id` aktif, lalu di-join ke `opd_person_matches`. | `🏘️ Terhubung via NIK Warga di Block #{kode_blok}` | Menyertakan kolom `ID Survey / Rumah` agar pengguna tahu record milik rumah mana dalam block. |
| **Objek Pajak / Koordinat Dataset** | Dataset yang punya alamat/koordinat sendiri (seperti `op_alamat` Bapenda atau `koordinat` PBG PUPR). | `📍 Lokasi Objek/Proyek Dataset (Berbeda dari Titik Rumah Domisili)` | **Dilarang** menganggap alamat/koordinat objek pajak atau proyek PBG identik dengan titik GPS rumah warga. |
| **Dataset Tanpa Relasi NIK (`has_nik_attribute = false`)** | Dataset non-NIK / wilayah saja. | `ℹ️ Dataset Tanpa Relasi NIK (Tidak Terikat Langsung ke Rumah Ini)` | Tidak menampilkan baris seolah-olah milik penghuni rumah; hanya menampilkan ringkasan / pratinjau jika role diizinkan. |

---

## 8. Keamanan, Permission & PII Masking (Backend Enforced)

1. **Autentikasi & Role Authorization di Backend:**
   - Seluruh endpoint berada di bawah middleware `auth` (`internal/map-data/opd-*`).
   - Enforcement **Regional Scope** identik dengan `InternalMapDataProviderController::detailKoordinat`: jika `form_answer_id` berada di luar kewenangan Kecamatan/Kelurahan/RW/RT milik `ADMIN-KECAMATAN`, `ADMIN-KELURAHAN`, `ADMIN-RW`, atau `ADMIN-RT`, endpoint mengembalikan `403 Forbidden` (tidak cukup hanya menyembunyikan tombol di frontend).
   - **Dataset Nonaktif (`is_active = false` atau `opd.is_active = false`):** tidak ditampilkan sebagai aktif pada katalog dan **ditolak `404/403`** jika diakses langsung dengan memanipulasi `dataset_id` pada URL.
   - **Dataset Sangat Rahasia (`isTopSecret() = true`, mis. DP3A):** hanya boleh diakses oleh role yang memiliki izin eksplisit (`SUPER-ADMIN` / permission `opd.view.top_secret`); role lain menerima `403 Forbidden`.
   - **Scope `all_dataset` (pratinjau penuh dataset):** hanya diizinkan untuk `SUPER-ADMIN`, `WALIKOTA`, dan `ADMIN` (bukan admin tingkat kelurahan/RT).
2. **Kebijakan PII Masking:**
   - Field bertipe `nik` atau `is_nik_field = true` serta nomor HP/WA (`no_hp`, `telphp`, `no_hp_wa`) ditampilkan penuh secara langsung untuk role **`SUPER-ADMIN` dan `ADMIN`** (tervalidasi di backend).
   - Untuk seluruh role lainnya (`WALIKOTA`, `ADMIN-KECAMATAN`, `ADMIN-KELURAHAN`, `ADMIN-RW`, `ADMIN-RT`, dll.), NIK dan nomor HP otomatis di-mask di backend (`147101******0001` / `0812****8901`) sebelum dikirim dalam payload JSON.

---

## 9. Kontrak API & Strategi Query

### 9.1 Endpoint 1 — Katalog Dinamis OPD & Dataset (Context-Aware)

- **Route:** `GET /internal/map-data/opd-catalog`
- **Query Params:** `form_answer_id` (required, int), `map_block_id` (optional, int)
- **Strategi Query (Tanpa N+1):**
  1. Validasi akses regional atas `form_answer_id` dan kumpulkan himpunan `person_id` + `nik_hash` milik rumah (dan opsional seluruh rumah di `map_block_id`).
  2. 1 query `Opd::with(['datasets' => ...])` untuk mengambil OPD aktif + dataset aktif (beserta `activeSchema` & `latestBatch`).
  3. 1 agregasi SQL ke `opd_dataset_records` (`GROUP BY dataset_id`) untuk `total_records`.
  4. 1 agregasi SQL ke `opd_person_matches` (`WHERE is_active = true AND match_status = 'matched' GROUP BY dataset_id`) untuk `global_matched_warga` (di-cache 120 detik).
  5. 1 agregasi SQL ke `opd_person_matches` (`WHERE person_id IN (...) GROUP BY dataset_id`) untuk `house_match_records` dan `house_matched_persons` (`COUNT(DISTINCT person_id)`).
- **Response Ringkas:**
  ```json
  {
    "success": true,
    "context": {
      "form_answer_id": 12345,
      "map_block_id": 456,
      "house_person_count": 4,
      "recommended_dataset_id": 2
    },
    "opds": [
      {
        "id": 10,
        "code": "dinas-koperasi-umkm",
        "name": "Dinas Koperasi & UMKM",
        "icon": "ni-bag",
        "color_theme": "info",
        "is_top_secret": false,
        "datasets": [
          {
            "id": 20,
            "code": "umkm_binaan_aktif",
            "name": "Pelaku UMKM binaan aktif (NIK)",
            "integration_channel": "excel",
            "effective_status": "active",
            "effective_status_label": "Aktif",
            "has_nik_attribute": true,
            "total_records": 26582,
            "global_matched_persons": 3879,
            "house_match_records": 2,
            "house_matched_persons": 1,
            "fields_count": 7,
            "last_synced_at": "2026-11-22 00:56 WIB",
            "can_access": true
          }
        ]
      }
    ]
  }
  ```

### 9.2 Endpoint 2 — Universal Dynamic Dataset Viewer Records

- **Route:** `GET /internal/map-data/opd-datasets/{dataset}/records`
- **Query Params:** `form_answer_id` (required), `map_block_id` (optional), `scope` (`house` | `block` | `all_dataset`, default `house`), `page` (default 1), `per_page` (`10|25|50`, default 10), `search`, `sort_by`, `sort_dir`, `filters[field]=val`.
- **Response Ringkas:**
  - `dataset`: metadata header (OPD, nama, deskripsi, status efektif, schema version, `last_synced_at`, `context_label`, `total_records`, `matched_persons_count`, `spatial_disclaimer`).
  - `columns`: array definisi kolom dinamis (`key`, `label`, `data_type`, `formatter`, `sortable`, `filterable`, `default_visible`).
  - `filters_meta`: daftar opsi facet filter untuk dataset terpilih.
  - `rows`: array record terformat (`record_id`, `matched_citizen_name`, `matched_citizen_role`, `cells`, `detail_attributes`, `nested_sections`, `schema_version`).
  - `pagination`: `current_page`, `per_page`, `total`, `last_page`, `from`, `to`.

---

## 10. UI/UX & Dual-Theme Design (Konsisten dengan Map Kependudukan)

- **Struktur 2-Panel Vertikal yang Bersih di Tab Integrasi OPD:**
  1. **Bagian Atas — Data Yang Terintegrasi (Aktif):**
     - Header dataset terpilih + Context Pill (`🏠 Rumah Ini` / `🏘️ Block Ini`) + statistik ringkas (Record Cocok vs Warga Terhubung).
     - Toolbar compact: input pencarian, dropdown filter facet (jika tersedia), dan selector jumlah baris per halaman.
     - Tabel responsif dinamis dengan tombol **`Detail`** per baris (membuka panel/accordion detail seluruh atribut + sub-tabel nested seperti riwayat tunggakan).
     - Pagination compact dengan info rentang data.
  2. **Bagian Bawah — Perencanaan Integrasi Data Sektoral OPD (Dynamic Cards):**
     - Search bar instan + pill filter status (`Semua`, `Ada Data di Rumah Ini`, `Aktif`, `Direncanakan`).
     - Grouping per OPD dengan grid card dataset compact (maksimal 3 kolom di desktop, 2 di tablet, 1 di mobile).
     - OPD tanpa dataset dilipat dalam `<details>` *"OPD Tahap Perencanaan ({N} OPD)"* agar area kerja tetap fokus dan nyaman meski kelak terdapat 50+ dataset.
- **Kompatibilitas Tema:** Mengikuti desain glassmorphism gelap pada Modal Detail Block `/kependudukan` (`bg-slate-900/80`, `border-slate-800`) sekaligus mendukung Light Mode Map jika aktif.

---

## 11. Acceptance Criteria (20 Kriteria Wajib)

1. Seluruh card OPD & dataset pada tab Integrasi OPD berasal dari tabel `opds` & `opd_datasets` (Single Source of Truth `/opd/sources`).
2. Tidak ada tabel konfigurasi card duplikat khusus Map Kependudukan.
3. Tidak ada HTML card hardcoded untuk OPD tertentu (Bapenda, Disnaker, Dinsos, dll.).
4. Satu OPD dengan banyak dataset (mis. Dinkop UMKM 3 dataset, Disperindag 3 dataset) tampil terkelompok rapi per OPD.
5. Menambah dataset baru di `/opd/sources` otomatis memunculkan card-nya di `/kependudukan` tanpa mengubah kode frontend.
6. Status setiap card (Aktif, Perlu Perhatian, Menunggu Integrasi, Direncanakan, Sangat Rahasia) mencerminkan kondisi aktual database.
7. Setiap card dataset yang diizinkan dapat diklik dan menampilkan *selected state* yang jelas.
8. Klik card memuat dataset tersebut pada seksi **Data Yang Terintegrasi (Aktif)** secara interaktif di modal yang sama.
9. Universal Dataset Viewer menyesuaikan kolom secara dinamis dari `opd_dataset_fields` dataset terpilih.
10. Tidak ada skema kolom hardcoded khusus Bapenda/Disnaker/Dinsos di frontend viewer.
11. Viewer mendukung server-side search, filtering, sorting, dan pagination.
12. Dataset flat JSONB (Excel: Disnaker, Dinkop, Disperindag, PUPR) maupun nested JSON array (API: Bapenda `response_payload.data[]`) keduanya tampil bersih tanpa raw JSON dump; perubahan versi skema ditangani dengan fallback aman.
13. Jumlah record dataset tidak disamakan dengan jumlah warga terhubung (`COUNT DISTINCT person_id`), dan konteks rumah/block tidak dicampur dengan keseluruhan dataset.
14. Alamat/koordinat objek pajak atau proyek PBG diberi label provenance jelas dan tidak disamakan dengan koordinat rumah warga.
15. Dataset nonaktif (`is_active = false`) tidak ditampilkan sebagai aktif dan ditolak backend jika dipanggil langsung via `dataset_id`.
16. Authorization (role, regional scope, dan proteksi `top_secret`) serta PII masking NIK/HP ditegakkan penuh di backend.
17. Perubahan nama, urutan, status, atau schema dataset di `/opd/sources` langsung tercermin pada `/kependudukan`.
18. Tidak ada navigasi/redirect paksa ke `/opd/explorer` saat melihat data integrasi di modal block rumah.
19. UI tetap ringkas, responsif, dan nyaman saat jumlah OPD/dataset sangat banyak (dilengkapi pencarian, filter status, dan section collapsible untuk OPD tahap perencanaan).
20. Seluruh perilaku utama dan batas keamanan memiliki PHPUnit Feature Tests terisolasi (`DatabaseTransactions` + factory users).

---

## 12. Rencana Implementasi & Test Plan

### 12.1 Tahapan Implementasi (Siap Dikerjakan Setelah Approval)
- **Fase 1 (Backend Service & API):**
  - Buat `App\Services\Opd\MapOpdCatalogService` (Single Source of Truth katalog OPD+dataset + agregasi match konteks rumah/block).
  - Buat `App\Services\Opd\MapOpdDatasetViewerService` (Universal Dynamic Dataset Viewer server-side: flat JSONB + nested JSON array + schema fallback + PII masking + pagination).
  - Tambahkan 2 endpoint di `InternalMapDataProviderController` (`opdCatalog`, `opdDatasetRecords`) lengkap dengan authorization regional, blokir nonaktif, dan blokir `top_secret`.
  - Sinkronkan `DatasetIngestionService` agar otomatis memperbarui `opd_datasets.integration_stage = 'live'` saat ingestion sukses.
- **Fase 2 (Frontend Dynamic Cards & Universal Viewer di `/kependudukan`):**
  - Ganti 12 card statis di [dynamic-spatial-map.blade.php](file:///Users/rasyidabdulhalim/Herd/STARTER/resources/views/livewire/components/spatial/dynamic-spatial-map.blade.php#L2856-L3190) menjadi container dinamis untuk **Data Yang Terintegrasi (Aktif)** dan **Perencanaan Integrasi Data Sektoral OPD**.
  - Pisahkan logika JS baru ke modul terdedikasi `resources/js/modules/map-opd-integration-hub.js` (mematuhi aturan organisasi kode frontend) dan hubungkan dari `surveyor-map-scripts.blade.php` saat modal block rumah dibuka.
- **Fase 3 (Automated Feature Testing):**
  - Buat `tests/Feature/MapOpdIntegrationHubTest.php` menggunakan `DatabaseTransactions` & isolated factory users (tanpa pernah menyentuh password/data asli):
    1. Katalog dinamis sinkron dengan `opds` & `opd_datasets` (termasuk multi-dataset per OPD dan dataset baru otomatis muncul).
    2. Viewer menampilkan atribut dinamis untuk dataset flat JSONB (Excel) dan nested array JSONB (Bapenda) dengan search, sort, pagination, dan detail record.
    3. Konteks rumah/block hanya mengembalikan data warga rumah/block terkait dan memisahkan `record_count` vs `matched_persons_count`.
    4. Keamanan: dataset `is_active = false` ditolak `403/404`, dataset `top_secret` ditolak untuk role non-berwenang, admin kecamatan/kelurahan di luar wilayah rumah ditolak `403`, dan NIK di-mask otomatis.
    5. Schema evolution fallback: record schema lama tetap tampil aman saat schema baru menambah/menghapus field.
