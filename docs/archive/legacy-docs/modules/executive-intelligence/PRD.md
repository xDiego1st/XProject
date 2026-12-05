# PRODUCT REQUIREMENTS DOCUMENT (PRD) v2.0 — REDESIGN & FUNCTIONAL AUDIT
## Executive Intelligence, Visual Analytics Studio, Total Data Warga Drill-Down, dan Dynamic OPD Map
### Sistem Pendukung Keputusan Wali Kota Pekanbaru — Project Surveyor / SIDAK

> **Status Dokumen:** Authoritative PRD v2.2 (Refinement Blueprint: Dual Drilldown Profiles, Studio Persistence, Visualization Preview & Single Source of Truth)  
> **Tanggal Audit:** 22 November 2026  
> **Environment Referensi:** `https://starter.test` (Laravel 13, PHP 8.5, Livewire 4, PostgreSQL + PostGIS, DashLite Bootstrap 5, Tailwind CSS + MapLibre GL JS v6.19)  
> **Mode Eksekusi Saat Ini:** `AUDIT & PRD REFINEMENT MODE` (0 perubahan implementasi/migrasi/data sumber sebelum PRD v2.2 direview)

---

## Daftar Isi (29 Bagian Wajib PRD)

1. [Executive Summary](#1-executive-summary)
2. [Problem Statement](#2-problem-statement)
3. [Current System Audit](#3-current-system-audit)
4. [Existing Feature Inventory](#4-existing-feature-inventory)
5. [Bug and Root Cause Analysis](#5-bug-and-root-cause-analysis)
6. [Dataset and Data Source Audit](#6-dataset-and-data-source-audit)
7. [Business Requirements](#7-business-requirements)
8. [User Roles](#8-user-roles)
9. [User Stories](#9-user-stories)
10. [Functional Requirements](#10-functional-requirements)
11. [UI/UX Redesign & Design System Specification](#11-uiux-redesign--design-system-specification)
12. [Analytics Studio Redesign (Visual Analytics Builder)](#12-analytics-studio-redesign-visual-analytics-builder)
13. [Executive Intelligence Redesign](#13-executive-intelligence-redesign)
14. [Total Data Warga Drill-Down & Analytics Drilldown Contract](#14-total-data-warga-drill-down--analytics-drilldown-contract)
15. [Map View Redesign (`/kependudukan`)](#15-map-view-redesign-kependudukan)
16. [PBB Quick Filter Logic (Block-Decoupled & Multi-NOP Aggregation)](#16-pbb-quick-filter-logic-block-decoupled--multi-nop-aggregation)
17. [Cross-OPD Filter Logic](#17-cross-opd-filter-logic)
18. [Geospatial Layer Architecture](#18-geospatial-layer-architecture)
19. [Backend Data Contracts](#19-backend-data-contracts)
20. [Database and Query Design](#20-database-and-query-design)
21. [Security & Privacy Protection](#21-security--privacy-protection)
22. [Performance & Geospatial Optimization](#22-performance--geospatial-optimization)
23. [Acceptance Criteria (22 Items)](#23-acceptance-criteria-22-items)
24. [Testing Strategy](#24-testing-strategy)
25. [Implementation Roadmap (P0 → P4)](#25-implementation-roadmap-p0--p4)
26. [Risk Analysis](#26-risk-analysis)
27. [Mermaid Architecture & Flow Diagrams](#27-mermaid-architecture--flow-diagrams)
28. [UI Wireframes](#28-ui-wireframes)
29. [Regression Checklist](#29-regression-checklist)

---

## 1. Executive Summary

Project Surveyor / SIDAK Kota Pekanbaru telah memiliki fondasi data kependudukan hasil survei lapangan (**173.188 warga** pada `persons`, **52.805 KK** pada `kks`, **71.424 bangunan/rumah survei** pada `form_answers` & `buildings`) serta gudang data multi-OPD (**12 OPD**, **9 dataset aktif**, **41.815 baris `opd_dataset_records`**, **15.636 item NOP unnested**, dan **13.796 relasi NIK terverifikasi** pada `opd_person_matches`).

Implementasi v1 dari modul **Executive Intelligence (`/executive-intelligence`)**, **Analytics Studio (`/analytics/studio`)**, serta integrasi **Peta Kependudukan (`/kependudukan`)** telah menyediakan tabel metadata dan mesin query awal, namun hasil audit fungsional dan UX menunjukkan sejumlah kegagalan kritis:
1. **Quick Filter `PBB Lunas` dan `PBB Belum Lunas` pada `/kependudukan` selalu menghasilkan `0` data** karena query backend bergantung pada tabel `integrasi_opd_search_index` yang saat ini **kosong (`0` baris)**, mengembalikan `'bapenda_pbb_status' => null` pada `InternalMapDataProviderController::listKoordinat()`, serta menyembunyikan **95,4% (`7.951` dari `8.331`)** rumah survei wajib pajak yang berada di luar/tanpa polygon block (`form_answer_blocks`).
2. **Filter Gabungan Lintas OPD (`dynamic_opd_filters`) dan Layer Geospasial OPD (`dynamic_opd_layers`) pada `/kependudukan` hanya tampil di UI sidebar**, tetapi tidak terhubung ke pipeline filter JavaScript maupun MapLibre GL JS di `surveyor-map-scripts.blade.php`.
3. **UI Executive Intelligence (`/executive-intelligence`) terlalu padat** (menampilkan 12+ kartu kecil sekaligus seperti panel developer) dan belum mengikuti pola hierarki visual referensi utama yang disukai pengguna, yaitu komponen **"Total Data Warga — Terkonsolidasi"** pada `/data/warga/all/list` dan halaman **Summary Data Warga MV** (`/data/survey/data-warga-pku/summary/mv`).
4. **UI Analytics Studio (`/analytics/studio`) terlalu teknis**, menampilkan 20+ field konfigurasi dalam satu form panjang tanpa *progressive disclosure*, tanpa panduan visual bertahap (10-Step Wizard), dan tanpa diagnostik otomatis ketika preview menghasilkan angka `0`.
5. **Komponen "Total Data Warga — Terkonsolidasi" (`/data/warga/all/list`) dan kartu KPI belum memiliki kontrak interaksi terpadu (`Analytics Drilldown Contract`)** untuk tombol **"Lihat Data"** dan **"Lihat di Peta"** dengan filter aktif yang terbawa hingga query backend dan kamera peta.

Dokumen PRD v2.0 ini menyajikan hasil audit kode dan database secara faktual serta menetapkan spesifikasi rekayasa lengkap bagi Agent AI implementor untuk memperbaiki seluruh bug kritis (`P0` & `P1`) terlebih dahulu sebelum melakukan penyempurnaan UI/UX (`P2`), analitik lintas-OPD (`P3`), dan optimasi performa (`P4`).

---

## 2. Problem Statement

| No | Area Masalah | Gejala yang Dirasakan Pengguna | Akar Masalah Teknis (Terbukti dari Audit Kode & DB) |
|---:|---|---|---|
| 1 | **Quick Filter PBB Lunas & Belum Lunas di `/kependudukan`** | Saat diklik, muncul modal SweetAlert loading *"Merekap Data PBB..."*, tetapi hasil akhirnya selalu **0 bangunan / 0 data**. | 1) `InternalMapDataProviderController::listKoordinat()` (baris 179–185) memfilter ke tabel `integrasi_opd_search_index` yang saat ini memiliki **`0` baris**.<br>2) Response `listKoordinat()` (baris 294) mematok `'bapenda_pbb_status' => null` secara hardcoded.<br>3) Dari **8.331** rumah survei yang tertaut ke data Bapenda via `opd_person_matches`, sebanyak **7.951 rumah (95,4%) tidak memiliki polygon block (`out_of_block = true`)**. Jika filter mengasumsikan keberadaan block atau hanya men-zoom polygon block, 95,4% data PBB hilang. |
| 2 | **Filter Gabungan Warga Lintas OPD & Layer OPD di `/kependudukan`** | Checkbox filter & layer dinamis muncul di accordion ke-11 sidebar peta, tetapi saat dicentang tidak ada perubahan titik atau layer di peta. | `KependudukanFilterSidebar.php` mengubah `$this->filters['dynamic_opd_filters']` dan memancarkan event `kependudukan-dynamic-opd-layer-toggled`, tetapi `surveyor-map-scripts.blade.php` **tidak memiliki listener** untuk event tersebut dan `applyKependudukanFilter()` hanya memfilter array memori `allKoordinatFeatures` di client-side tanpa memanggil backend `koordinat/list?dynamic_opd_filters=...`. |
| 3 | **Executive Intelligence (`/executive-intelligence`)** | Terlalu padat, banyak kartu kecil, banyak badge/border teknis, sulit dipahami secara cepat oleh Wali Kota, dan tidak bisa langsung melompat ke tabel data sumber penuh atau peta terfilter. | Menggunakan grid 4 kolom (`col-xxl-3`) berisi 10+ kartu kecil berukuran `1.45rem` tanpa pengelompokan hierarkis seperti **"Total Data Warga — Terkonsolidasi"** (`Hero Consolidated Card + Pillar Clusters + Dual/Multi Ratio Bar + Lihat Data + Lihat di Peta`). |
| 4 | **Analytics Studio (`/analytics/studio`)** | Terasa seperti panel konfigurasi developer yang membingungkan; meminta input teknis seperti `response_payload.data`, `extracted_nik_hash`, dan form panjang sekaligus. | Seluruh field ditampilkan sekaligus tanpa wizard bertahap (*progressive disclosure*), beberapa `<select>` belum memakai Select2 dengan pencarian aktif, dan preview yang menghasilkan `0` tidak memberikan diagnosis penyebab. |
| 5 | **Komponen Total Data Warga (`/data/warga/all/list`)** | Secara visual sudah sangat disukai, tetapi statistik di dalamnya belum memiliki tombol eksplisit **"Lihat Data"** (dengan fokus/scroll & indikator chip filter jelas) dan **"Lihat di Peta"** (membuka `/kependudukan` dengan filter aktif). | `SummaryWargaList.php` baru memancarkan `quick-filter-warga` ke `TableWargaList.php` di halaman yang sama, belum terhubung ke kontrak navigasi lintas halaman (`Analytics Drilldown Contract`) menuju `/kependudukan`. |

---

## 3. Current System Audit

### 3.1 Audit Halaman Referensi UI (Benchmark Visual & Pola Penyajian Data)

#### A. Referensi 1 — Halaman Summary Data Warga MV (`/data/survey/data-warga-pku/summary/mv`)
- **Komponen & Berkas:**
  - Livewire Class: [SummaryDataWargaPkuMvPage.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Livewire/SummaryDataWargaPkuMvPage.php#L14-L132) (mewarisi [SummaryDataWargaPkuPage.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Livewire/SummaryDataWargaPkuPage.php#L15-L205))
  - Blade View: [summary-data-warga-pku-page.blade.php](file:///Users/rasyidabdulhalim/Herd/STARTER/resources/views/livewire/summary-data-warga-pku-page.blade.php#L1-L188)
  - Card Component: [modern-summary-card.blade.php](file:///Users/rasyidabdulhalim/Herd/STARTER/resources/views/components/custom/etc/modern-summary-card.blade.php#L1-L240)
- **Karakteristik UI/UX yang Disukai Pengguna & Wajib Diadopsi:**
  1. **Section Header Berkonteks Tinggi:** Judul kategori menggunakan aksen bar vertikal (`width: 6px; height: 32px`), tipografi tegas (`font-weight: 900; letter-spacing: 0.05em`), garis pemisah gradasi halus, serta kotak deskripsi kontekstual (`.section-description-wrapper`) yang menjelaskan arti kelompok statistik dengan bahasa manusia (bukan istilah teknis database).
  2. **Status Kesegaran Data (Data Freshness Pill) di Baris Atas:** Menampilkan mode sumber data (`Mode: Materialized View (Cepat)`) dan timestamp pembaruan terakhir (`Terakhir direfresh: ... WIB`) beserta tombol aksi `Export Data` dan `Refresh Data MV` dengan `wire:loading` yang bersih.
  3. **Hierarki Card (`modern-summary-card`):** Angka utama besar dengan animasi count-up halus (`modernCard`), satuan jelas (`Data Survey`, `KK`, `Jiwa`), sub-tile terkelompok rapi dalam grid/carousel, dan tombol aksi langsung **`Lihat Data`** (`rounded-pill px-4 shadow-sm`).

#### B. Referensi 2 — Komponen "Total Data Warga — Terkonsolidasi" (`/data/warga/all/list`)
- **Komponen & Berkas:**
  - Parent Page: [PageListDataWarga.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Livewire/Page/Login/PageListDataWarga.php#L18-L235) & [page-list-data-warga.blade.php](file:///Users/rasyidabdulhalim/Herd/STARTER/resources/views/livewire/page/login/page-list-data-warga.blade.php#L124-L320)
  - Summary Component: [SummaryWargaList.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Livewire/Data/SummaryWargaList.php#L12-L302) & [summary-warga-list.blade.php](file:///Users/rasyidabdulhalim/Herd/STARTER/resources/views/livewire/data/summary-warga-list.blade.php#L1-L995)
  - Table Component: [TableWargaList.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Livewire/Data/TableWargaList.php#L14-L450)
- **Anatomi Desain Visual yang Menjadi Standar Utama Redesign (`.tw-executive-card`):**
  1. **Container Utama (`.tw-executive-card`):**
     - Light mode: `background: linear-gradient(145deg, #ffffff 0%, #f8fafc 100%)`, `border: 1px solid rgba(226, 232, 240, 0.9)`, `border-radius: 18px`, shadow lembut.
     - Dark mode (5 Quad-Ancestor Selectors: `.dark-mode`, `[data-theme="dark"]`, `[data-bs-theme="dark"]`, `html.dark-mode`, `body.dark-mode`): `background: linear-gradient(145deg, #151f30 0%, #101826 100%) !important; border-color: #23344e !important;`.
     - Strip aksen atas (`.tw-card-accent-strip`): `height: 3.5px; background: linear-gradient(90deg, #3b82f6 0%, #6366f1 35%, #ec4899 70%, #10b981 100%);`.
  2. **Executive Header Row:**
     - Kiri: Icon box `48x48px` (`border-radius: 14px`, `.tw-icon-badge`), judul utama `1.125rem` (`font-weight: 800`, `.tw-title-label`), badge status konsolidasi dengan pulsing dot terpusat sempurna (`.tw-live-badge` + `.tw-live-dot` `align-self-center`), dan deskripsi singkat 1 baris (`.tw-subtext`: *"Pangkalan data kependudukan terpadu & agregat mobilitas warga Kota Pekanbaru"*).
     - Kanan: Angka utama raksasa `2.5rem` (`font-weight: 800`, `.tw-hero-number`) dengan satuan `Jiwa` (`.tw-hero-unit`), keterangan `Penduduk Terdata` (`.tw-hero-caption`), dan tombol `refreshStatistics`.
  3. **4 Dimensional KPI Pillar Clusters (`.tw-pillar-card` dalam grid `col-12 col-md-6 col-xl-3`):**
     - **Cluster 1 — Wilayah KTP** (`Warga Pekanbaru` vs `Non-Pekanbaru`, warna `success` `#10b981` vs `danger` `#f43f5e`).
     - **Cluster 2 — Komposisi Gender** (`Laki-laki` vs `Perempuan`, warna `primary` `#3b82f6` vs `pink` `#ec4899`).
     - **Cluster 3 — Status Vitalitas** (`Hidup` vs `Meninggal`, warna `info` `#06b6d4` vs `warning` `#f59e0b`).
     - **Cluster 4 — Validitas NIK** (`NIK Resmi` vs `Temporary NIK`, warna `success` `#10b981` vs `warning` `#f59e0b`).
     - Setiap cluster berisi: Header cluster (`.tw-pillar-header`), 2 baris metrik interaktif (`.tw-metric-row` dengan state `.is-active`, angka `.tw-metric-item-value`, dan badge persentase `.tw-percent-pill`), serta **Dual Ratio Track** (`height: 6px`, `.tw-ratio-track` + `.tw-ratio-bar`) dan legend persentase di bawahnya.
  4. **Footer Interaktif (`.tw-footer-bar`):**
     - Menampilkan tip penggunaan singkat dan tombol `Reset Filter Ringkasan` ketika ada filter aktif.

---

### 3.2 Tabel Audit Analytics Studio (`/analytics/studio`) — Bagian 3.1 Prompt

Berkas yang diaudit: [AnalyticsStudioPage.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Livewire/Analytics/AnalyticsStudioPage.php#L1-L838) dan [analytics-studio-page.blade.php](file:///Users/rasyidabdulhalim/Herd/STARTER/resources/views/livewire/analytics/analytics-studio-page.blade.php#L1-L1167).

| Fitur | Kondisi Saat Ini | Penyebab | Dampak | Rekomendasi Redesign (PRD v2.0) |
|---|---|---|---|---|
| **Struktur Navigasi & Layout Halaman** | Menggunakan 6 tab horizontal, tetapi setiap tab langsung menampilkan form teknis yang padat dan tabel panjang tanpa ringkasan visual. | Dirancang sebagai form CRUD metadata database, bukan sebagai *Visual Analytics Builder* bertahap. | `SUPER-ADMIN` merasa seperti mengisi panel konfigurasi developer yang rumit. | Sederhanakan menjadi **4 Workspace Utama** yang bersih: **(1) Dataset Explorer**, **(2) Visual Indicator Wizard (10 Langkah Progressive Disclosure)**, **(3) Dashboard Layout Composer**, dan **(4) Dynamic Map & Layer Studio**. |
| **Dataset Explorer (Tab 1)** | Menampilkan daftar dataset di kiri dan tabel 15 dimensi field di kanan, termasuk path teknis `response_payload.data[].nop`. | Label field menampilkan JSON path mentah terlebih dahulu daripada nama bisnis dan contoh nilai nyata. | Admin kesulitan memahami arti field dan potensi analitik dataset tanpa membaca path JSON. | Tampilkan **Kartu Ringkasan Dataset** mengikuti gaya `.tw-executive-card` (Skor Kualitas, Total Data, % Tertaut Warga, Konteks Lokasi) + pengelompokan field berdasarkan peran semantik (`Metrik Angka/Rupiah`, `Kategori/Status`, `Wilayah`, `Waktu`, `Identifier`, `Koordinat`) beserta **3 contoh nilai aktual (ter-masking)** per field. |
| **Indicator Builder & Rule Builder (Tab 2)** | Menampilkan 4 blok form panjang sekaligus (20+ input: `indCode`, `indSourceType`, `indJsonArrayPath`, `indMetricField`, `indRegionalMode`, `ruleConditions`, dll.). | Tidak menggunakan *progressive disclosure*; admin harus memilih sendiri antara `opd_dataset` vs `opd_dataset_unnested` dan mengetik `response_payload.data`. | Risiko salah konfigurasi sangat tinggi (misal memilih field unnested tetapi lupa mengubah `source_type` menjadi `opd_dataset_unnested`, sehingga hasil query `0`). | Ganti dengan **10-Step Visual Analytics Builder Wizard** dengan *Auto-Detection*: saat admin memilih field yang berasal dari nested array (misal `NOP` atau `Tunggakan PBB`), sistem **otomatis** mengaktifkan mode unnest `response_payload.data` di belakang layar tanpa meminta admin mengetik path JSON! |
| **Preview Indikator & Diagnostik Hasil `0`** | Tombol `Uji & Preview Hasil Query` menjalankan `AnalyticsQueryEngine::executeIndicator()`, tetapi jika hasilnya `0`, hanya menampilkan angka `0`. | Tidak ada fungsi *Zero-Result Diagnostic Analyzer* pada `AnalyticsQueryEngine`. | Admin tidak tahu apakah hasil `0` disebabkan oleh dataset kosong, nama nilai filter salah ketik, filter `match_status = matched` terlalu ketat, atau field bernilai `NULL`. | Tambahkan **`AnalyticsZeroResultDiagnosticService`**: ketika preview menghasilkan `0`, sistem otomatis menguji tiap tahap (Total Record Dataset → Record dengan Field Non-Null → Record Lolos Tiap Kondisi Filter → Record Lolos Join NIK) dan menampilkan **pesan diagnostik spesifik** di panel preview. |
| **Dashboard Builder (Tab 4)** | Hanya berupa tabel statis yang mengizinkan ubah `Col-3..Col-12` dan `Sembunyikan/Tampilkan` pada widget yang sudah di-seed. | Belum ada aksi `+ Tambah Widget Baru`, `Hapus Widget`, `Naik/Turun Urutan (Reorder)`, `Edit Judul/Deskripsi Override`, `Atur Filter Default Widget`, dan `Atur Role Akses Widget`. | `SUPER-ADMIN` tidak dapat menyusun ulang layout dashboard Wali Kota secara penuh. | Bangun **Visual Dashboard Composer**: kartu visual per widget (mengikuti grid 12 kolom) dengan tombol `+ Tambah Widget`, pengaturan posisi (`Move Up / Move Down`), ukuran (`Penuh 12 Kolom`, `Setengah 6 Kolom`, `Sepertiga 4 Kolom`), filter spesifik widget, hak akses role, dan tombol `Hapus Widget`. |
| **Dynamic Map Layer & Filter Builder (Tab 5)** | Input `Field Kondisi` pada Map Filter Builder dan `Field Koordinat` pada Map Layer Builder masih berupa `<input type="text">` manual (`placeholder="pendidika_n"`). | Tidak menggunakan dropdown field hasil profiling `DatasetProfilerService::discoverAvailableFields()`. | Jika admin salah ketik 1 huruf nama field (misal `pendidikan` padahal di database `pendidika_n`), filter peta menghasilkan `0` data! | Wajib gunakan **Select2 Dropdown dengan Search** (`data-search="on"`, `minimumResultsForSearch: 0`) yang berisi daftar field valid dari dataset terpilih + dropdown saran nilai unik (*distinct values*) dari database! |
| **Komponen `<select>` di Seluruh Studio** | Menggunakan `<select class="form-select form-select-sm">` polos tanpa pencarian. | Belum menerapkan standar wajib project (`Select2 with Search Standard`). | Sulit mencari field ketika dataset memiliki puluhan atribut (seperti Bapenda 33 field atau PUPR 35 field). | Seluruh `<select>` pada Analytics Studio wajib menggunakan **Select2 dengan kotak pencarian aktif** (`data-search="on"`, `minimumResultsForSearch: 0`, `width: '100%'`). |

---

### 3.3 Tabel Audit Executive Intelligence (`/executive-intelligence`) — Bagian 3.2 Prompt

Berkas yang diaudit: [ExecutiveIntelligenceDashboard.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Livewire/Analytics/ExecutiveIntelligenceDashboard.php#L1-L338) dan [executive-intelligence-dashboard.blade.php](file:///Users/rasyidabdulhalim/Herd/STARTER/resources/views/livewire/analytics/executive-intelligence-dashboard.blade.php#L1-L640).

| Komponen / KPI | Sumber Data & Query Saat Ini | Kondisi & Temuan Audit | Masalah UX / Fungsional | Solusi Redesign (PRD v2.0) |
|---|---|---|---|---|
| **Layout & Kepadatan Visual** | Menampilkan 10+ kartu KPI kecil (`col-xxl-3`), kotak NLQ, 4 kartu AI, 6 grafik progress bar, dan matriks 10 kolom sekaligus. | Seluruh angka berasal dari query database nyata (`AnalyticsQueryEngine`), **0 dummy data**. | Terlalu padat dan terasa seperti dashboard monitoring teknis developer; tidak memiliki fokus hierarki seperti **"Total Data Warga — Terkonsolidasi"**. | Rancang ulang dengan arsitektur **Executive Overview → Consolidated Sector Hero Card (pola Total Data Warga) → Strategic KPI Cards → Analisis Wilayah → Insight Terverifikasi → Drill-Down (`Lihat Data` & `Lihat di Peta`)**. |
| **Kartu KPI Strategis** | `AnalyticsIndicator` dieksekusi oleh `AnalyticsQueryEngine::executeIndicator()`. | Angka valid (contoh: Total Tunggakan PBB `Rp 17.453.056.891`, Objek Pajak Belum Lunas `7.050 NOP`, UMKM Binaan `8.493`, Pencari Kerja `484`, Retribusi PBG `Rp 5.650.207.882`). | Kartu KPI belum memiliki tombol aksi langsung **"Lihat Data"** (membuka tabel sumber terfilter) dan **"Lihat di Peta"** (membuka `/kependudukan` dengan filter/layer aktif). | Setiap KPI Card wajib menampilkan: Nilai Utama Besar (`2.25rem–2.5rem`), Satuan, Deskripsi Konteks, Pillar Sub-Statistik + Ratio Bar, Metadata Sumber & Freshness, tombol **"Lihat Data"**, dan tombol **"Lihat di Peta"** (jika memiliki konteks lokasi). |
| **Filter Global Wilayah & Periode** | Dropdown `filterKecamatan` (`<select class="form-select">`) dan tab kategori sektor. | Filter kecamatan berfungsi pada `AnalyticsQueryEngine`, tetapi **belum memfilter `buildRegionalComparisonMatrix()`** dan belum ada filter **Kelurahan** maupun **Periode/Tahun Data**. | Saat Wali Kota memilih satu Kecamatan, tabel matriks di bawah masih menampilkan seluruh kecamatan, dan dropdown belum memakai Select2 dengan search. | Gunakan **Select2 dengan Search** untuk Filter Kecamatan, Filter Kelurahan (cascading), dan Filter Periode/Tahun; sinkronkan filter global ke seluruh KPI, grafik, matriks wilayah, dan deep-link peta. |
| **Matriks Wilayah (`buildRegionalComparisonMatrix`)** | Query SQL hardcoded di `ExecutiveIntelligenceDashboard.php` (baris 238–337) untuk 5 dataset spesifik (`dataset_id IN (2, 28, 20, 17)`). | Meskipun angkanya akurat dari DB, query matriks masih hardcoded pada ID dataset tertentu di komponen Livewire. | Melanggar prinsip *Dynamic Analytics* apabila `SUPER-ADMIN` menambahkan indikator strategis baru di Analytics Studio. | Pindahkan ke `AnalyticsQueryEngine::buildDynamicRegionalMatrix()` yang menyusun kolom matriks secara dinamis dari seluruh `AnalyticsIndicator` aktif berprioritas `very_strategic` / `strategic`. |
| **Drill-Down & Navigasi ke Data Sumber** | `openDrillDown($indicatorId)` membuka panel di bagian paling bawah halaman (`#executive-drilldown-panel`) berisi maksimal 25 baris sampel. | Ketika pengguna mengklik kartu KPI di bagian atas, panel terbuka di paling bawah halaman tanpa auto-scroll atau modal, dan hanya menampilkan 25 sampel tanpa paginasi penuh. | Pengguna tidak menyadari panel drill-down terbuka di bawah, dan tidak bisa menelusuri seluruh record terfilter dengan paginasi standar. | Tampilkan Drill-Down dalam **Executive Drill-Down Modal / Drawer terpusat** yang langsung terlihat saat diklik, dilengkapi paginasi server-side, rincian wilayah (klik baris wilayah → filter peta/data), serta tombol CTA **"Lihat Seluruh Data Sumber"** dan **"Buka di Peta Kependudukan"**. |

---

### 3.4 Tabel Audit Map View (`/kependudukan`) — Bagian 3.3 Prompt

Berkas yang diaudit:
- [KependudukanFilterSidebar.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Livewire/Components/Spatial/KependudukanFilterSidebar.php#L1-L1282)
- [kependudukan-filter-sidebar.blade.php](file:///Users/rasyidabdulhalim/Herd/STARTER/resources/views/livewire/components/spatial/kependudukan-filter-sidebar.blade.php#L120-L1870)
- [surveyor-map-scripts.blade.php](file:///Users/rasyidabdulhalim/Herd/STARTER/resources/views/livewire/public/surveyor-map-scripts.blade.php#L5137-L6150)
- [InternalMapDataProviderController.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Http/Controllers/Internal/InternalMapDataProviderController.php#L69-L335)
- [SurveyController.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Http/Controllers/Api/SurveyController.php#L1521-L2005)
- [DynamicMapAnalyticsService.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Services/Analytics/DynamicMapAnalyticsService.php#L1-L482)

| Fitur Peta (`/kependudukan`) | Kondisi Saat Ini | Penyebab Akar Masalah | Dampak | Rekomendasi Perbaikan (PRD v2.0) |
|---|---|---|---|---|
| **Quick Filter `PBB Lunas` & `PBB Belum Lunas`** | **RUSAK (Menghasilkan 0 Data).** Muncul SweetAlert loading, lalu toast menampilkan *"Ditemukan 0 data bangunan pada 0 blok sensus"*. | 1) Endpoint `/internal/map-data/koordinat/list?bapenda_pbb_status=...` memfilter tabel `integrasi_opd_search_index` yang **berisi 0 baris**.<br>2) Response `listKoordinat()` mematok `'bapenda_pbb_status' => null`.<br>3) `ReindexOpdSearchCommand` belum dijalankan/tersinkron dengan struktur `opd_dataset_records` (`dataset_id = 2`). | Fitur utama evaluasi kepatuhan PBB di peta sama sekali tidak dapat digunakan. | **1)** Ubah query filter `bapenda_pbb_status` di `InternalMapDataProviderController` & `SurveyController` agar melakukan query langsung ke sumber kebenaran `opd_person_matches` + `opd_dataset_records` (`dataset_id = 2`) dengan aturan **Strict Multi-NOP Aggregation**, serta sinkronkan `integrasi_opd_search_index`.<br>**2)** Isi atribut `bapenda_pbb_status`, `bapenda_total_nop`, dan `bapenda_total_tunggakan` secara nyata pada response `listKoordinat()`. |
| **Ketergantungan Filter PBB pada Polygon Block (`map_blocks`)** | **KONSEP KELIRU.** Dari 8.331 survey yang terhubung ke data Bapenda, hanya **380 survey (4,6%)** yang berada di dalam polygon block (`form_answer_blocks`), sedangkan **7.951 survey (95,4%)** tidak memiliki / berada di luar polygon block (`out_of_block = true`). | 1) Jika `filters.filter_blok` aktif, `applyKependudukanFilter()` (baris 5516) langsung membuang seluruh titik `p.out_of_block`.<br>2) `fitToFilteredFeatures()` (baris 6121) memprioritaskan zoom ke `polyFeatures`, dan `fetchAndApplyPbbRekap()` (baris 5333) memanggil `applyKependudukanFilter(..., shouldZoom = false)`. | 95,4% rumah wajib pajak PBB Lunas (`4.080` rumah) dan PBB Belum Lunas (`3.871` rumah) yang berada di luar/tanpa polygon block berisiko tersembunyi atau tidak terfokus di peta. | **Lepaskan (decouple) eligibility filter PBB dari keberadaan polygon block!** Seluruh survey yang tertaut ke Bapenda — baik yang **memiliki block (`380`)**, **di luar block (`7.951`)**, maupun **tanpa block** — WAJIB ditampilkan sebagai titik marker di peta; jika survey kebetulan memiliki block, warnai juga polygon block-nya sebagai konteks spasial tambahan. |
| **Filter Gabungan Warga Lintas OPD (`dynamic_opd_filters`)** | **TIDAK BERFUNGSI DI FRONTEND PETA.** Checkbox di sidebar dapat dicentang, tetapi titik di peta tidak terfilter. | `surveyor-map-scripts.blade.php` memfilter array lokal `allKoordinatFeatures` di browser dan **tidak pernah mengirim parameter `dynamic_opd_filters` & `dynamic_opd_logic` ke endpoint backend `/internal/map-data/koordinat/list`**. | Filter lintas-OPD (misal `Warga Bapenda AND Disnaker`) tidak menghasilkan efek apa pun pada peta. | Tambahkan fetcher backend `fetchAndApplyDynamicOpdFilters(filterCodes, logic)` di `surveyor-map-scripts.blade.php` yang memanggil `/internal/map-data/koordinat/list?dynamic_opd_filters=...&dynamic_opd_logic=...`, menerima himpunan `matchingSurveyIds` & `matchingBlockIds`, dan memfilter `allKoordinatFeatures` + `allPolygonFeatures` secara akurat. |
| **Dynamic OPD Geospatial Layers (`dynamic_opd_layers`)** | **TIDAK BERFUNGSI DI FRONTEND PETA.** Checkbox layer di sidebar memancarkan event `kependudukan-dynamic-opd-layer-toggled`, tetapi tidak ada layer yang muncul di MapLibre. | `surveyor-map-scripts.blade.php` **belum memiliki event listener** `kependudukan-dynamic-opd-layer-toggled` untuk mengambil GeoJSON dari `/internal/map-data/dynamic-layer/{layerCode}` dan menambahkannya ke `mapRef.addSource()` / `mapRef.addLayer()`. | Layer titik proyek PBG PUPR (`757` titik) dan titik objek pajak NOP Bapenda (`2.275` titik) tidak tampil di peta. | Implementasikan handler `toggleDynamicOpdMapLayer(layerCode, active)` di `surveyor-map-scripts.blade.php` yang memuat GeoJSON dari `/internal/map-data/dynamic-layer/{layerCode}`, merender circle/symbol layer di MapLibre GL JS, menampilkan popup ber-disclaimer konteks lokasi, dan memperbarui legend peta. |

---

## 4. Existing Feature Inventory

Seluruh fitur yang sudah berjalan baik di bawah ini **WAJIB DIPERTAHANKAN 100% (Zero Regression)**:

| Modul | URL / Route | Komponen Utama | Status Saat Ini |
|---|---|---|---|
| **Pangkalan Data Warga & Total Data Warga** | `/data/warga/all/list` (`data.warga`) | `PageListDataWarga`, `SummaryWargaList`, `TableWargaList` | **Berfungsi Baik (Benchmark UI).** Menampilkan `173.188` warga, 4 cluster metrik, klik metrik memfilter tabel di bawahnya, serta fitur Reset & Sync KK berproteksi password `SUPER-ADMIN`. |
| **Summary Data Warga (MV & Live)** | `/data/survey/data-warga-pku/summary/mv` (`summary.data.survey.mv`) | `SummaryDataWargaPkuMvPage`, `DashboardSummaryMvService`, `<x-custom.etc.modern-summary-card>` | **Berfungsi Baik (Benchmark UI).** Menampilkan ringkasan cepat berbasis Materialized View, export Excel (Top Surveyor, Data PBB, Rekap Pendataan), dan modal detail. |
| **Peta Kependudukan (MapLibre GL JS)** | `/kependudukan` (`kependudukan.map`) | `SpatialMapPage`, `KependudukanFilterSidebar`, `surveyor-map-scripts.blade.php`, `InternalMapDataProviderController` | **Core GIS Berfungsi Baik.** MapLibre GL JS v6.19, 10 kategori filter dasar (Wilayah, Blok, Verifikasi, Bangunan, Utilitas, Kependudukan, Petugas, Layer), Omni-Search, Spiderfy, Edit Lokasi, Verifikasi, dan Tabel Survei Bawah (`PopulationFilterState`). |
| **Dynamic Multi-OPD Hub & Import/Sync** | `/opd/*` (`opd.dashboard`, `opd.datasets`, `opd.explorer`) | `OpdDynamicImportService`, `DatasetIngestionService`, `OpdPersonMatcherService` | **Berfungsi Baik.** Mengelola 12 OPD, 9 dataset aktif (`41.815` record), matching NIK otomatis ke `persons` (`13.796` matched), dan proteksi `top_secret` (DP3A). |

---

## 5. Bug and Root Cause Analysis

### 5.1 Bug Kritis #1 — Quick Filter `PBB Lunas` & `PBB Belum Lunas` Menghasilkan `0` Data di `/kependudukan`

#### Jejak Eksekusi Kode (Code Trace):
1. **Trigger UI Sidebar:**
   Pada [kependudukan-filter-sidebar.blade.php](file:///Users/rasyidabdulhalim/Herd/STARTER/resources/views/livewire/components/spatial/kependudukan-filter-sidebar.blade.php#L149-L173), saat pengguna mengklik chip **PBB Lunas** atau **PBB Belum Lunas**, fungsi Alpine `toggleQuickFilter('pbb_lunas')` atau `applyPbbRekapFilter('lunas')` dijalankan:
   ```javascript
   this.filters.status_pbb = (this.filters.status_pbb === 'lunas' ? '' : 'lunas');
   this.$wire.set('filters.status_pbb', this.filters.status_pbb);
   window.dispatchEvent(new CustomEvent('filter-pbb-rekap', { detail: { status: this.filters.status_pbb } }));
   ```
2. **Fetch API oleh Map Script:**
   Pada [surveyor-map-scripts.blade.php](file:///Users/rasyidabdulhalim/Herd/STARTER/resources/views/livewire/public/surveyor-map-scripts.blade.php#L5147-L5184), listener `filter-pbb-rekap` memanggil `fetchAndApplyPbbRekap(status)`, menampilkan modal SweetAlert loading, lalu memanggil:
   ```javascript
   const url = `${API_BASE}/koordinat/list?bapenda_pbb_status=${encodeURIComponent(statusParam)}&per_page=1000&page=${page}&_t=${Date.now()}`;
   ```
   di mana `API_BASE` adalah `/internal/map-data` dan `statusParam` adalah `'Lunas'` atau `'Belum Lunas'`.
3. **Kegagalan Query Backend (`InternalMapDataProviderController::listKoordinat`):**
   Pada [InternalMapDataProviderController.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Http/Controllers/Internal/InternalMapDataProviderController.php#L174-L186):
   ```php
   if ($request->filled('bapenda_pbb_status')) {
       $val = trim((string) $request->get('bapenda_pbb_status'));
       $targetValues = in_array(mb_strtolower($val), ['belum lunas', 'belum bayar', 'tunggak', 'belum'])
           ? ['belum bayar', 'belum lunas', 'tunggak']
           : [mb_strtolower($val)];
       $query->whereExists(function ($q) use ($targetValues) {
           $q->from('integrasi_opd_search_index as oidx')
               ->whereColumn('oidx.form_answer_id', 'fa.id')
               ->where('oidx.opd_code', 'like', 'bapenda%')
               ->where('oidx.filter_key', 'pbb_status')
               ->whereIn(DB::raw('LOWER(oidx.filter_value)'), $targetValues);
       });
   }
   ```
4. **Fakta Database Aktual (Hasil Query Verifikasi Read-Only):**
   - `SELECT COUNT(*) FROM integrasi_opd_search_index;` → **`0` baris**!
   - Karena `integrasi_opd_search_index` kosong (`0` baris), subquery `whereExists` di atas **selalu mengembalikan `0` record (`data: []`)**!
5. **Kegagalan Fallback Client-Side:**
   Setelah `fetchSinglePbbStatus()` menerima `0` item dari server, kode di [surveyor-map-scripts.blade.php](file:///Users/rasyidabdulhalim/Herd/STARTER/resources/views/livewire/public/surveyor-map-scripts.blade.php#L5308-L5321) mencoba memeriksa `allKoordinatFeatures` di memori browser:
   ```javascript
   allKoordinatFeatures.forEach(f => {
       const p = f.properties || {};
       const st = String(p.bapenda_pbb_status || '').toLowerCase();
       ...
   });
   ```
   Namun pada [InternalMapDataProviderController.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Http/Controllers/Internal/InternalMapDataProviderController.php#L294), saat `allKoordinatFeatures` dimuat pertama kali, controller menulis secara hardcoded:
   ```php
   'bapenda_pbb_status' => null,
   ```
   Akibatnya `p.bapenda_pbb_status` pada seluruh `71.424` titik di memori browser bernilai `""` (kosong), sehingga hasil akhir filter adalah **`0` titik koordinat dan `0` polygon block**!

---

### 5.2 Bug Kritis #2 — Ketergantungan Keliru terhadap Polygon Block (`form_answer_blocks`) pada Pencarian & Kamera Peta

Hasil audit database pada dataset Bapenda (`dataset_id = 2`) yang dihubungkan ke tabel survei (`form_answers`) melalui `opd_person_matches` (`person_id`) → `kk_anggotas` (`person_id`, `form_answer_id`) membuktikan fakta krusial berikut:

| Kategori Rumah Survei Terhubung Data Bapenda (`dataset_id = 2`) | Total Rumah Survei (`form_answers`) | Memiliki Koordinat GPS (`form_answer_locations`) | Berada di Dalam Polygon Block (`EXISTS in form_answer_blocks`) | Berada di Luar / Tanpa Polygon Block (`NOT EXISTS in form_answer_blocks`) |
|---|---:|---:|---:|---:|
| **Seluruh Rumah Wajib Pajak Terhubung (`terdata_nop`)** | **8.331** | **8.330** (99,99%) | **380** (4,56%) | **7.951** (95,44%) |
| **Rumah Wajib Pajak `PBB Lunas` ($\ge 1$ NOP Lunas — Aturan Inklusif)** | **5.272** | **5.271** (99,98%) | **255** (4,84%) | **5.017** (95,16%) |
| **Rumah Wajib Pajak `PBB Belum Lunas` ($\ge 1$ NOP Belum/Kurang Bayar — Aturan Inklusif)** | **4.045** | **4.045** (100,00%) | **174** (4,30%) | **3.871** (95,70%) |
| *(Catatan: Terdapat **986** rumah yang memiliki $>1$ NOP dengan status campuran — memiliki NOP Lunas sekaligus NOP Belum Bayar)* | **986** | **986** (100,00%) | **49** (4,97%) | **937** (95,03%) |

**Kesimpulan Akar Masalah Spasial:**
1. **95,44% (`7.951` dari `8.331`) rumah survei yang terhubung dengan Bapenda TIDAK memiliki relasi polygon block di `form_answer_blocks` (`out_of_block = true`), tetapi 99,99% (`8.330` rumah) MEMILIKI koordinat titik GPS yang valid di `form_answer_locations`!**
2. Pada `surveyor-map-scripts.blade.php`:
   - Jika filter blok (`filters.filter_blok`) sedang aktif atau dipilih, baris 5516 (`if (p.out_of_block) return false;`) langsung menyembunyikan **7.951** rumah wajib pajak tersebut.
   - Fungsi `fitToFilteredFeatures(filteredKoor, filteredPoly)` (baris 6112–6150) hanya menghitung bounding box dari `polyFeatures` jika `polyFeatures.length > 0`, dan mengabaikan `koorFeatures` yang berada di luar polygon block.
   - Lebih parah lagi, pada akhir `fetchAndApplyPbbRekap()` (baris 5333), pemanggilan `applyKependudukanFilter(cur.filters, cur.search, false, ...)` mengirim `shouldZoom = false`, sehingga peta tidak mengarahkan kamera ke sebaran hasil filter.

---

### 5.3 Bug Kritis #3 — Terputusnya Kontrak Event Frontend-Backend untuk Filter & Layer Lintas OPD di `/kependudukan`

1. **Pada `KependudukanFilterSidebar.php` (baris 204–234):**
   - `toggleDynamicOpdFilter($filterCode)` memperbarui `$this->filters['dynamic_opd_filters']` dan memanggil `$this->applyFilters()`, yang memancarkan browser event `kependudukan-filter-changed` dengan payload `filters`.
   - `toggleDynamicOpdLayer($layerCode)` memancarkan browser event `kependudukan-dynamic-opd-layer-toggled`.
2. **Pada `surveyor-map-scripts.blade.php`:**
   - Listener `kependudukan-filter-changed` (baris 14151) memanggil `applyKependudukanFilter(filters, ...)`.
   - Di dalam `applyKependudukanFilter()` (baris 5346–5705), **tidak ada satu baris kode pun** yang memeriksa `filters.dynamic_opd_filters` atau memanggil endpoint backend `/internal/map-data/koordinat/list?dynamic_opd_filters=...&dynamic_opd_logic=...`!
   - Di seluruh berkas `surveyor-map-scripts.blade.php`, **tidak ada listener** untuk `kependudukan-dynamic-opd-layer-toggled` maupun pemanggilan ke `/internal/map-data/dynamic-layer/{layerCode}`!

---

### 5.4 Bug Kritis #4 — Kegagalan Persistensi & Sinkronisasi Analytics Studio → Executive Intelligence (Audit v2.2)

Hasil audit langsung pada source code [AnalyticsStudioPage.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Livewire/Analytics/AnalyticsStudioPage.php), [AnalyticsDefaultCatalogSeederService.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Services/Analytics/AnalyticsDefaultCatalogSeederService.php), [ExecutiveIntelligenceDashboard.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Livewire/Analytics/ExecutiveIntelligenceDashboard.php), dan [executive-intelligence-dashboard.blade.php](file:///Users/rasyidabdulhalim/Herd/STARTER/resources/views/livewire/analytics/executive-intelligence-dashboard.blade.php) menemukan **4 akar masalah mengapa perubahan/penghapusan di Studio muncul kembali atau tidak berdampak pada Executive Intelligence**:

| No | Akar Masalah Terbukti di Source Code | Lokasi File & Baris | Dampak Nyata yang Terjadi |
|---:|---|---|---|
| **1** | **`ExecutiveIntelligenceDashboard::render()` Mengabaikan Tabel `analytics_dashboard_widgets`:** Baris 188 melakukan query `$dashboard = AnalyticsDashboard::with(['widgets' => ...])->where('is_default', true)->first()`, **tetapi `$dashboard->widgets` tidak pernah dibaca sama sekali!** Sebagai gantinya, baris 195 mengeksekusi `AnalyticsIndicator::where('is_active', true)->get()` dan baris 217 mengeksekusi `AnalyticsVisualization::where('is_active', true)->get()`. | [ExecutiveIntelligenceDashboard.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Livewire/Analytics/ExecutiveIntelligenceDashboard.php#L188-L242) | Penghapusan widget, hide/show widget, pengubahan `sort_order`, atau pengubahan `grid_col_span` pada Tab **Layout Dashboard** di Analytics Studio **tidak memberikan efek apa pun** pada halaman `/executive-intelligence`! |
| **2** | **`executive-intelligence-dashboard.blade.php` Tidak Pernah Me-render `$renderedCharts`:** Method `render()` mengirim `'renderedCharts' => $renderedCharts` ke Blade, namun file Blade **tidak memiliki blok looping `@foreach ($renderedCharts ...)` maupun instance chart** untuk menampilkan visualisasi! | [executive-intelligence-dashboard.blade.php](file:///Users/rasyidabdulhalim/Herd/STARTER/resources/views/livewire/analytics/executive-intelligence-dashboard.blade.php) | Ke-6 grafik terdaftar pada Tab *Grafik & Visualisasi* (`AnalyticsVisualization` ID `87..92`) **tidak pernah muncul** di halaman `/executive-intelligence`. |
| **3** | **Resurrection Seeder (`ensureInitialized()` dipanggil pada setiap `mount()`):** Baik `AnalyticsStudioPage::mount()` maupun `ExecutiveIntelligenceDashboard::mount()` memanggil `AnalyticsDefaultCatalogSeederService::ensureInitialized()`. Walaupun terdapat penjaga `if ($existingDashboard && AnalyticsIndicator::count() > 0)`, jika seluruh indikator dihapus (`count = 0`) maka refresh halaman **otomatis menghidupkan kembali 13 KPI, 6 grafik, dan 14 widget default** lewat `updateOrCreate()`. | [AnalyticsDefaultCatalogSeederService.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Services/Analytics/AnalyticsDefaultCatalogSeederService.php#L22-L27) | Jika admin menghapus semua KPI/widget default, halaman refresh mengembalikan 13 KPI default lagi; selain itu belum ada lock permanen (`catalog_seeded_at`) dan `SoftDeletes`. |
| **4** | **Penghapusan Tanpa Validasi Dependensi & Cache Invalidation:** `deleteIndicator()`, `deleteVisualization()`, dan `deleteWidget()` di `AnalyticsStudioPage.php` langsung menjalankan `$model->delete()` tanpa konfirmasi, tanpa memeriksa/memperingatkan ketergantungan (`visualizations` / `widgets` yang memakai indikator tersebut), dan tanpa membersihkan cache hasil query `analytics:exec:v1:*` maupun `exec_consolidated_hero_stats_v2`. | [AnalyticsStudioPage.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Livewire/Analytics/AnalyticsStudioPage.php#L522-L609) | Penghapusan indikator atau grafik terasa tidak konsisten akibat cache lama atau kegagalan sinkronisasi state widget. |

### 5.5 Bug Kritis #5 — Pencampuran Profil Tabel Survey vs Perorangan/NIK pada `/data/survey/data-warga-pku/summary/mv` (Audit v2.2)

1. **`SummaryDataWargaPkuPage::openDetail()` Seluruhnya Menggunakan `population_master` (`kk_anggotas`):** Akibatnya, klik **Lihat Data** pada kelompok *Total Data Survey*, *Data Diajukan*, *Terverifikasi Kelurahan/Kecamatan*, *Data Ditolak*, *NOP Terdata*, *IMB/PBG*, *Kelayakan Bangunan*, dan *Data Anomali* membuka tabel daftar warga, **bukan daftar data survei/bangunan** (`form_answers` + `mv_dashboard_data_warga_pku_facts_answer`) yang seharusnya memiliki 8 kolom kanonik *Daftar Data Survey*.
2. **Bug Copy-Paste `url_api` pada `SummaryDataWargaPkuPage::buildConfigView()`:** Pada baris `731` dan `748`, `imb_pbg_terdata` (*Jumlah IMB/PBG Terdata*) dan `imb_pbg_belum_terdata` (*Jumlah IMB/PBG Belum Terdata*) keduanya salah mengarah ke `'/api/dashboard/persil-belum-nop'`. Keduanya wajib diganti menjadi `drilldown_key`: `survey.imb.registered` dan `survey.imb.unregistered`.

---

## 6. Dataset and Data Source Audit

Hasil audit read-only terhadap database PostgreSQL (`db_sidak`) mencatat **12 OPD** dan **9 dataset aktif** di `opd_datasets` dengan total **41.815 baris `opd_dataset_records`** (**15.636** item unnested NOP) dan **13.796 relasi NIK `matched`** di `opd_person_matches`:

| ID Dataset | OPD Pemilik | Kode & Nama Dataset | Kanal | Total Record | NIK Unik | Matched ke Warga Survei (`persons`) | Struktur Kunci & Field Analitik Utama | Konteks Lokasi Geospasial |
|---:|---|---|---|---:|---:|---:|---|---|
| **#2** | **BAPENDA** | `bapenda_wajib_pajak_nop`<br>Wajib Pajak & Objek Pajak PBB-P2 | API | **9.225 WP**<br>(**15.636 NOP** di `response_payload.data[]`) | 9.225 | **9.224 WP**<br>(99,99% WP;<br>**8.331** rumah `form_answers`) | Top-level: `nik`, `legacy_status` (`EXIST`: 9.224).<br>Nested array `response_payload.data[]`: `nop`, `wp_nik`, `wp_nama`, `op_kecamatan`, `op_kelurahan`, `op_rt`, `op_rw`, `op_luas_bumi_sppt`, `op_luas_bng_sppt`, `status_sekarang` (`Lunas`: 8.586, `Belum Bayar`: 7.024, `Kurang Bayar`: 26), `tahun_sekarang`, `tagihan_sekarang` (Rp 3,40 M), `total_tunggakan` (Rp 17,45 M), `titik_koordinat` (2.275 NOP), `geometry` (2.275 NOP). | 1) **Rumah Domisili WP (`survey_building_point`):** 8.330 titik `form_answer_locations`.<br>2) **Lokasi Fisik Objek Pajak (`dataset_direct_coordinate` / `dataset_geojson_geometry`):** 2.275 NOP memiliki `titik_koordinat` & `geometry`. |
| **#17** | **DISNAKER** | `disnaker_kartu_kuning_1776007200`<br>Pencari Kerja (AK-1) | Excel | **484** | 484 | **268**<br>(55,37%) | `no_pencari_kerja`, `nik`, `nama_lengkap`, `jenis_kelamin`, `tanggal_lahir`, `status_perkawin_an`, `pendidika_n` (S1: 162, SMA: 158, SMK: 109), `jurusan`, `tahun_lulus`, `kecamat_an`, `keluraha_n`, `alamat_domisili`. | **Rumah Domisili Pencaker (`survey_building_point`):** 268 rumah warga tersurvei + agregasi kecamatan `kecamat_an`. |
| **#20** | **DINKOP UMKM** | `dinkop_umkm_data_umkm_binaan_1776012046`<br>Data UMKM Binaan | Excel | **8.493** | 7.648 | **3.879**<br>(45,67%) | `nik`, `nama_pemilik`, `nama_usaha`, `jenis_ukm`, `alamat`, `kelurahan`, `kecamatan`, `no_hp`. (Catatan kualitas data: ~38 baris mengalami column-shift Excel di mana `kecamatan` berisi angka omzet/modal — wajib dinormalisasi di query engine). | **Rumah Domisili Pelaku UMKM (`survey_building_point`):** 3.879 rumah warga tersurvei + agregasi kecamatan/kelurahan. |
| **#29** | **DINKOP UMKM** | `dinkop_umkm_peserta_pelatihan_umkm_1776071190`<br>Peserta Pelatihan UMKM | Excel | **245** | 242 | **134**<br>(54,69%) | `nik`, `nama_peserta`, `nama_usaha`, `jenis_usaha`, `jenis_pelatihan`, `tahun_pelatihan` (2023–2024), `alamat_usaha`, `no_hp`. | **Rumah Domisili Peserta (`survey_building_point`):** 134 rumah warga tersurvei. |
| **#32** | **DINKOP UMKM** | `dinkop_umkm_penerima_subsidi_bunga_1776072133`<br>Penerima Subsidi Bunga | Excel | **44** | 44 | **27**<br>(61,36%) | `nik`, `nama_lengkap`, `nama_usaha`, `jenis_usaha`, `jumlah_pinjaman` (Rp 1,45 M), `jumlah_subsidi`, `alamat_usaha`, `alamat_rumah`. | **Rumah Domisili Penerima (`survey_building_point`):** 27 rumah warga tersurvei. |
| **#22** | **DISPERINDAG** | `disperindag_pkl_pasar_1776013250`<br>Pedagang Kaki Lima (PKL) Pasar | Excel | **214** | 212 | **122**<br>(57,01%) | `nik`, `nama_pedagang`, `lokasi_pasar` (Pasar Sukaramai, Pasar Pagi Arengka, Pasar Cik Puan, dll.), `jenis_dagangan`, `jenis_tempat` (Kios/Los/Kaki Lima), `status_tempat`, `alamat_domisili`. | **Rumah Domisili Pedagang (`survey_building_point`):** 122 rumah warga tersurvei (dengan disclaimer tegas: lokasi rumah pedagang, bukan titik koordinat kios pasar). |
| **#41** | **DISPERINDAG** | `disperindag_data_cfd_1776097821`<br>Pedagang Car Free Day (CFD) | Excel | **92** | 92 | **44**<br>(47,83%) | `nik`, `nama_lengkap`, `nama_usaha`, `jenis_dagangan`, `lokasi_lapak`, `alamat_lengkap`, `no_hp`. | **Rumah Domisili Pedagang CFD (`survey_building_point`):** 44 rumah warga tersurvei. |
| **#42** | **DISPERINDAG** | `disperindag_data_cnd_1776098047`<br>Pedagang Car Night Day (CND) | Excel | **77** | 77 | **41**<br>(53,25%) | `nik`, `nama_lengkap`, `nama_usaha`, `jenis_dagangan`, `lokasi_lapak`, `alamat_lengkap`, `no_hp`. | **Rumah Domisili Pedagang CND (`survey_building_point`):** 41 rumah warga tersurvei. |
| **#28** | **DINAS PUPR** | `pupr_pbg_sip_aman_1776070580`<br>Perizinan Bangunan Gedung (PBG SIP AMAN) | Excel | **22.941** | 137 | **57**<br>(0,25% NIK;<br>99,4% tidak mencantumkan NIK) | `nomor_registrasi`, `jenis_permohonan`, `fungsi_bangunan` (Hunian, Usaha, Keagamaan, Sosial Budaya), `nama_pemohon`, `nik` (hanya 142 terisi), `status_permohonan`, `nilai_retribusi_rp` (Total Rp 141,28 M), `luas_bangunan_m2`, `kecamatan`, `kelurahan`, `koordinat` (**757 record memiliki GPS langsung**). | **Lokasi Fisik Proyek Bangunan (`dataset_direct_coordinate`):** **757 titik koordinat GPS proyek PBG** langsung dari field `koordinat` + agregasi wilayah administratif `kecamatan` / `kelurahan`. |

---

## 7. Business Requirements

1. **Kemudahan Pengambilan Keputusan Eksekutif (Executive Clarity):**
   Wali Kota Pekanbaru harus dapat membaca kondisi strategis kota dalam waktu **< 10 detik** melalui kartu ringkasan terkonsolidasi (*Consolidated Hero & Pillar Cards* seperti komponen **Total Data Warga**), tanpa dibanjiri istilah teknis database atau puluhan kartu kecil.
2. **Eksplorasi Tanpa Batas dari Angka ke Bukti Sumber (Actionable Statistics):**
   Setiap angka statistik (baik di **Total Data Warga**, **Executive Intelligence**, maupun **Summary Data Warga**) tidak boleh berhenti sebagai angka dekoratif. Pengguna harus dapat mengklik statistik tersebut untuk:
   - **Lihat Data:** Membuka tabel data sumber yang sudah terfilter secara akurat di sisi backend dengan jumlah baris yang konsisten dengan angka statistik.
   - **Lihat di Peta:** Membuka halaman `/kependudukan` dengan filter atau layer geospasial yang langsung aktif dan fokus ke wilayah terkait.
3. **Kemandirian Konfigurasi oleh `SUPER-ADMIN` (Zero-Code Visual Analytics Builder):**
   `SUPER-ADMIN` harus dapat membuat, mempreview, mendiagnosis, dan mempublikasikan indikator baru, grafik baru, susunan widget dashboard, filter lintas-OPD, serta layer peta melalui wizard visual bertahap tanpa perlu menulis SQL atau memahami path JSONB internal.
4. **Akurasi Spasial PBB & Lintas-OPD di Peta Kependudukan (`/kependudukan`):**
   - Quick filter **PBB Lunas** dan **PBB Belum Lunas** wajib menampilkan data aktual hasil integrasi Bapenda (`4.286` rumah Lunas dan `4.045` rumah Belum Lunas) **tanpa bergantung pada apakah rumah survei tersebut memiliki polygon block atau tidak**.
   - Filter gabungan lintas OPD (`AND` / `OR`) dan layer geospasial OPD harus bekerja secara nyata dari sidebar hingga rendering MapLibre GL JS dengan pembedaan tegas antara **koordinat rumah warga** vs **koordinat objek pajak / proyek fisik OPD**.

---

## 8. User Roles

Sistem menggunakan 8 role berjenjang existing di database (`roles` tabel) tanpa membuat role baru:

| Role | Level | Akses `/analytics/studio` | Akses `/executive-intelligence` | Akses `/kependudukan` (Dynamic Map) | Akses `/data/warga/all/list` | Scope Wilayah & Proteksi PII |
|---|---:|---|---|---|---|---|
| `SUPER-ADMIN` | 8 | **Full CRUD** (Explorer, Indicator Wizard, Dashboard Composer, Map Layer/Filter Builder, AI Approval) | **Full Access** + Drill-Down + Buka Studio | **Full Access** (Semua Kecamatan/Kelurahan + Semua Layer OPD) | **Full Access** + Reset & Sync KK | Seluruh Kota Pekanbaru. PII di dashboard eksekutif ter-masking default; dataset `top_secret` (DP3A) membutuhkan sesi konfirmasi password 15 menit. |
| `WALIKOTA` | 7 | **No Access** (`403`) | **Full Executive Access** + NLQ + Drill-Down + Deep-Link Peta | **Full Access** (Semua Kecamatan/Kelurahan + Semua Layer OPD Non-Top-Secret) | **Read & Filter Access** | Seluruh Kota Pekanbaru. NIK & HP pada sampel drill-down ter-masking (`1471********0021`). |
| `ADMIN` | 6 | **No Access** (`403`) | **Read Access** (Indikator yang mengizinkan `ADMIN`) | **Full Read/Filter Access** | **Read & Filter Access** | Seluruh Kota Pekanbaru (Non-Top-Secret). |
| `ADMIN-KECAMATAN` | 5 | **No Access** (`403`) | **Scoped Access** (Terkunci ke `user->kecamatan_id`) | **Scoped Access** (`user->kecamatan_id`) | **Scoped Access** (`user->kecamatan`) | Terkunci otomatis di backend pada Kecamatan milik akun. |
| `ADMIN-KELURAHAN` | 4 | **No Access** (`403`) | **Scoped Access** (Terkunci ke `user->kelurahan_id`) | **Scoped Access** (`user->kelurahan_id`) | **Scoped Access** (`user->kelurahan`) | Terkunci otomatis di backend pada Kelurahan milik akun. |
| `ADMIN-RW`, `ADMIN-RT`, `USER` | 1–3 | **No Access** (`403`) | **No Access** (`403`) | Sesuai scope surveyor existing (`created_by`) | Sesuai scope surveyor existing (`created_by`) | Terkunci pada data survei yang dibuat sendiri (`created_by = user->id`). |

---

## 9. User Stories

1. **US-01 (Wali Kota — Executive Overview & Drill-Down):** Sebagai `WALIKOTA`, saya ingin melihat ringkasan strategis lintas OPD dalam bentuk kartu terkonsolidasi yang bersih (seperti komponen Total Data Warga) sehingga saya langsung memahami total capaian, porsi kategori, dan dapat mengklik **"Lihat Data"** atau **"Lihat di Peta"** pada setiap angka.
2. **US-02 (Wali Kota & Admin — PBB Quick Filter di Peta):** Sebagai `WALIKOTA` atau `SUPER-ADMIN`, ketika saya mengklik quick filter **PBB Belum Lunas** atau **PBB Lunas** di `/kependudukan`, saya ingin melihat seluruh titik rumah survei warga yang memenuhi status PBB tersebut — baik yang berada di dalam polygon block, di luar polygon block, maupun yang belum memiliki block — lengkap dengan ringkasan jumlah hasil yang akurat.
3. **US-03 (Pengguna Data Warga — Drill-Down dari Total Data Warga ke Tabel & Peta):** Sebagai pengguna di `/data/warga/all/list`, ketika saya mengklik sub-metrik pada komponen **Total Data Warga — Terkonsolidasi** (misal `Warga Pekanbaru`, `Non-Pekanbaru`, `Laki-laki`, `Perempuan`, `NIK Resmi`, `Temporary NIK`), saya ingin tabel di bawah langsung terfilter dengan jumlah baris yang persis sama, dan saya dapat mengklik tombol **"Lihat di Peta"** untuk membuka `/kependudukan` dengan filter tersebut langsung aktif.
4. **US-04 (Super Admin — Visual Indicator Wizard 10 Langkah):** Sebagai `SUPER-ADMIN`, saya ingin membuat indikator analitik baru di `/analytics/studio` melalui wizard 10 langkah yang menyembunyikan kerumitan JSONB dan mendiagnosis penyebabnya secara otomatis apabila preview menghasilkan angka `0`.
5. **US-05 (Super Admin & Wali Kota — Filter Gabungan Warga Lintas OPD di Peta):** Sebagai pengguna `/kependudukan`, saya ingin menggabungkan kondisi lintas OPD (misalnya warga yang terdaftar sebagai **Pelaku UMKM Binaan** `AND` memiliki **PBB Belum Lunas** di kecamatan tertentu) dan melihat jumlah hasil preview sebelum maupun sesudah diterapkan ke peta.
6. **US-06 (Super Admin — Dynamic Geospatial Layer dengan Konteks Lokasi Jujur):** Sebagai `SUPER-ADMIN`, saya ingin menampilkan layer titik proyek **PBG SIP AMAN PUPR (`757` titik)** dan titik **Objek Pajak NOP Bapenda (`2.275` titik)** di `/kependudukan` dengan simbol dan disclaimer popup yang membedakannya secara jelas dari titik rumah domisili warga (`survey_building_point`).

---

## 10. Functional Requirements

| ID | Modul | Kebutuhan Fungsional | Prioritas |
|---|---|---|---|
| **FR-01** | Peta Kependudukan (`/kependudukan`) | Query `bapenda_pbb_status` (`lunas`, `belum_lunas`, `terdata_nop`) pada `InternalMapDataProviderController::listKoordinat()` dan `SurveyController::listDataWargaPkuKoordinat()` wajib membaca langsung dari relasi valid `kk_anggotas` → `opd_person_matches` (`dataset_id = 2`, `match_status = 'matched'`) → `opd_dataset_records` (serta fallback `integrasi_opd_search_index` yang telah disinkronkan). | **P0** |
| **FR-02** | Peta Kependudukan (`/kependudukan`) | Pencarian dan pemfilteran PBB **dilarang keras** mensyaratkan keberadaan polygon block (`form_answer_blocks`). Seluruh survey dengan block (`380`), di luar block (`7.951`), atau tanpa block wajib ditemukan dan ditampilkan di peta. | **P0** |
| **FR-03** | Peta Kependudukan (`/kependudukan`) | Aturan agregasi multi-NOP per NIK/Rumah (**Inclusive Per-NOP Rule** — Keputusan Final Interview):<br>- **PBB Belum Lunas (`4.045` rumah: `174` in-block, `3.871` out-of-block):** Rumah survei yang memiliki $\ge 1$ objek pajak (NOP) dengan `status_sekarang` bernilai `Belum Bayar` atau `Kurang Bayar` (atau `total_tunggakan > 0`).<br>- **PBB Lunas (`5.272` rumah: `255` in-block, `5.017` out-of-block):** Rumah survei yang memiliki $\ge 1$ NOP dengan `status_sekarang = 'Lunas'`. (Rumah dengan multi-NOP campuran tampil di kedua filter sesuai objek pajaknya). | **P0** |
| **FR-04** | Peta Kependudukan (`/kependudukan`) | `surveyor-map-scripts.blade.php` wajib menghubungkan `dynamic_opd_filters` & `dynamic_opd_logic` (`AND`/`OR`) ke endpoint backend `/internal/map-data/koordinat/list` dan menghubungkan event `kependudukan-dynamic-opd-layer-toggled` ke endpoint GeoJSON `/internal/map-data/dynamic-layer/{layerCode}`. | **P0** |
| **FR-05** | Total Data Warga (`/data/warga/all/list`) | Setiap sub-metrik pada komponen **Total Data Warga — Terkonsolidasi** (`SummaryWargaList`) wajib mendukung klik untuk filter tabel (`Lihat Data`) dengan konsistensi jumlah 100% terhadap query `TableWargaList`, ditambah tombol aksi **"Lihat di Peta"** yang mengarahkan ke `/kependudukan` dengan parameter filter aktif. | **P1** |
| **FR-06** | Shared Interaction Contract | Seluruh kartu KPI, grafik, statistik warga, dan matriks wilayah wajib menggunakan **`AnalyticsDrilldownContract`** yang seragam untuk menghasilkan aksi `Lihat Data` (modal/halaman tabel terfilter) dan `Lihat di Peta` (URL deep-link `/kependudukan` terstandar). | **P1** |
| **FR-07** | Executive Intelligence (`/executive-intelligence`) | Redesign halaman mengikuti alur **Executive Overview → Consolidated Sector Hero Card (pola Total Data Warga) → Strategic KPI Cards → Analisis Wilayah → Insight Terverifikasi → Drill-Down Modal**. | **P2** |
| **FR-08** | Analytics Studio (`/analytics/studio`) | Redesign Indicator Builder menjadi **10-Step Visual Analytics Builder Wizard** dengan *progressive disclosure*, auto-unnest JSON array, Select2 dengan pencarian aktif, dan **Zero-Result Diagnostic Preview**. | **P2** |
| **FR-09** | Analytics Studio (`/analytics/studio`) | Lengkapi **Dashboard Layout Composer** dengan fitur tambah widget, hapus widget, ubah urutan, ubah ukuran kolom, ubah judul/deskripsi, filter widget, dan hak akses role. | **P3** |
| **FR-10** | Map View (`/kependudukan`) | Tambahkan **Cross-OPD Filter Builder** bertahap di sidebar peta dengan preview jumlah hasil (*live match count*) sebelum/saat diterapkan ke peta. | **P3** |

---

## 11. UI/UX Redesign & Design System Specification

### 11.1 Prinsip Utama Desain (Berdasarkan Referensi "Total Data Warga — Terkonsolidasi")

1. **Consolidated Hero Card Pattern (`.tw-executive-card`):**
   - Jangan memecah 1 topik menjadi 6 kartu kecil yang terpisah. Gabungkan ke dalam **1 Consolidated Executive Card** yang memiliki:
     - **Top Gradient Strip (`.tw-card-accent-strip`):** `3.5px` linear gradient (`#3b82f6` → `#6366f1` → `#ec4899` → `#10b981`).
     - **Header Identitas & Grand Number:** Icon `48x48px` di kiri + Judul `1.125rem` (`font-weight: 800`) + Live Status Badge (`.tw-live-badge` dengan `.tw-live-dot` terpusat) + Deskripsi konteks 1 baris; Angka Utama Besar (`2.25rem–2.5rem`, `font-weight: 800`) beserta Satuan (`.tw-hero-unit`) di kanan.
     - **Pillar Sub-Cards (`.tw-pillar-card`):** Mengelompokkan sub-metrik terkait (2–3 baris `.tw-metric-row` per pillar), lengkap dengan angka, pill persentase (`.tw-percent-pill`), dan **Ratio Distribution Bar (`.tw-ratio-track` `height: 6px`)**.
     - **Action Bar Footer (`.tw-footer-bar`):** Tip interaktif di kiri + tombol eksplisit **`Lihat Data`** dan **`Lihat di Peta`** di kanan.

### 11.2 Palet Warna Semantik & Kompatibilitas 5 Quad-Ancestor Dark Mode

Setiap komponen wajib mematuhi aturan **5 Quad-Ancestor Dark Mode Selectors** (`.dark-mode`, `[data-theme="dark"]`, `[data-bs-theme="dark"]`, `html.dark-mode`, `body.dark-mode`):

| Elemen / Kategori Semantik | Light Mode Token | Dark Mode Token (5 Quad-Ancestor) | Penggunaan Semantik |
|---|---|---|---|
| **Surface Card Utama (`.tw-executive-card`)** | `linear-gradient(145deg, #ffffff 0%, #f8fafc 100%)`, border `#e2e8f0` | `linear-gradient(145deg, #151f30 0%, #101826 100%)`, border `#23344e` | Container utama Executive Overview & Sector Consolidated Cards |
| **Pillar Card (`.tw-pillar-card`)** | `#ffffff`, border `rgba(226, 232, 240, 0.85)` | `#141c2b`, border `#23344e` | Kelompok sub-statistik di dalam kartu utama |
| **Interactive Metric Row (`.tw-metric-row`)** | `#f8fafc`, border `#edf2f7`, hover `#f1f5f9` | `#182235`, border `#263852`, hover `#1e2c44` | Baris metrik yang dapat diklik untuk filter / drill-down |
| **Primary / Kependudukan / Umum** | `#2563eb` / soft `rgba(59, 130, 246, 0.12)` | `#60a5fa` / soft `rgba(59, 130, 246, 0.22)` | Total populasi, laki-laki, retribusi PBG, indikator umum |
| **Success / Kepatuhan / Lunas / Resmi** | `#059669` / soft `rgba(16, 185, 129, 0.12)` | `#34d399` / soft `rgba(16, 185, 129, 0.22)` | Warga Pekanbaru, PBB Lunas, NIK Resmi, Terverifikasi, UMKM Aktif |
| **Danger / Tunggakan / Anomali** | `#e11d48` / soft `rgba(244, 63, 94, 0.12)` | `#fb7185` / soft `rgba(244, 63, 94, 0.22)` | PBB Belum Lunas, Tunggakan Pajak, Non-Pekanbaru, Ditolak |
| **Warning / Perhatian / Temporary** | `#d97706` / soft `rgba(245, 158, 11, 0.12)` | `#fbbf24` / soft `rgba(245, 158, 11, 0.22)` | Temporary NIK, Belum Verifikasi, Pra-Pemekaran Wilayah |
| **Info / Vitalitas / Geospasial** | `#0891b2` / soft `rgba(6, 182, 212, 0.12)` | `#22d3ee` / soft `rgba(6, 182, 212, 0.22)` | Status Hidup, Layer Geospasial, Pencari Kerja |

### 11.3 Tipografi, Spacing & Standar Komponen Wajib

- **Tipografi:**
  - Hero Number: `2.25rem–2.5rem` (`36px–40px`), `font-weight: 800`, `letter-spacing: -0.03em`, `line-height: 1`.
  - Card Title: `1.125rem` (`18px`), `font-weight: 800`, `letter-spacing: -0.01em`.
  - Pillar Title: `13px`, `font-weight: 700`.
  - Metric Item Value: `14.5px`, `font-weight: 800`.
  - Subtitle & Metadata Lineage: `11.5px–12px`, `color: #64748b` (Light) / `#94a3b8` (Dark).
- **Standar Komponen Mandatory Project:**
  1. **Status Badges & Dots:** Wajib menggunakan `<x-custom.badge.live-status>` atau `.tw-live-badge` (`display: inline-flex; align-items: center; justify-content: center; gap: 6px; line-height: 1;`) dengan `.align-self-center` pada dot.
  2. **Scrollable Tabs:** Wajib menggunakan `<x-custom.tabs.scrollable-nav variant="flanked">`.
  3. **Select2 with Search:** Seluruh `<select>` pada filter, form, dan modal wajib menggunakan `data-search="on"` (`minimumResultsForSearch: 0`, `width: '100%'`) di dalam wrapper `<div wire:ignore>`.
  4. **Anti-Premature Loading State:** Setiap tombol Livewire wajib menyertakan `wire:loading`, `wire:loading.remove`, `wire:loading.attr="disabled"`, `wire:target="<method>"`, dan `style="display: none;"` pada elemen `wire:loading` tanpa class `.d-flex` / `.d-inline-flex` langsung pada tag `wire:loading`.

---

## 12. Analytics Studio Redesign (Persistensi, Kejelasan Alur 3 Tab & Galeri Visualisasi)

URL: `https://starter.test/analytics/studio` (`App\Livewire\Analytics\AnalyticsStudioPage`)

### 12.1 Alur Visual & Onboarding Panel di Setiap Tab

Untuk menghilangkan kebingungan `SUPER-ADMIN`, halaman Analytics Studio menyajikan **Workflow Stepper Banner** di bagian atas:
**`1. Indicator Wizard (Apa yang diukur)` → `2. Grafik & Visualisasi (Bagaimana disajikan)` → `3. Layout Dashboard (Di mana tampil di Executive Intelligence)` → `4. Executive Intelligence`** (+ **`Konfigurasi Tampilan Data / Drilldown Table`** untuk mengatur kolom modal *Lihat Data*).

Setiap tab **wajib** memiliki **Onboarding Info Card** (ringkas, bersih, kompatibel 5 Quad-Ancestor Dark Mode) yang menjelaskan:

| Tab Analytics Studio | Fungsi & Tujuan | Input | Output | Hubungan dengan Tahap Berikutnya |
|---|---|---|---|---|
| **Tab 1: Indicator Wizard** | Mendefinisikan indikator / KPI terukur dari sumber data OPD, Survei, atau Populasi. *Onboarding:* *"Pada tahap ini Anda menentukan angka atau ukuran yang akan dianalisis. Contohnya jumlah warga, jumlah objek pajak, jumlah pencari kerja, dan sebagainya."* | Dataset / Entity, Field Metrik, Agregasi (`COUNT`, `COUNT_DISTINCT`, `SUM`, dll.), Kondisi Filter (`Rule AST`), Periode, Dimensi, `drilldown_key`. **(Dilarang memasukkan pengaturan jenis grafik di sini).** | Baris baru/update di tabel `analytics_indicators` siap pakai oleh Grafik & Dashboard. | Indikator terpilih menjadi sumber data utama pada **Tab 2 (Grafik & Visualisasi)** dan KPI Deck pada **Tab 3**. |
| **Tab 2: Grafik & Visualisasi** | Mendefinisikan bagaimana sebuah indikator disajikan secara visual. *Onboarding:* *"Pada tahap ini Anda menentukan bagaimana data disajikan, misalnya melalui grafik tren, distribusi, perbandingan wilayah, atau komposisi kategori."* | Indikator Sumber, Jenis Grafik (`Bar`, `Horizontal Ranking`, `Donut`, `Pie`, `Line`, `Area`, `Treemap`, `Table`), Dimensi Utama & Sekunder, Limit Baris, Tema Warna. | Baris pada `analytics_visualizations` + status apakah sudah dipasang di Dashboard (`Sudah di Dashboard` / `Belum`). | Visualisasi yang dibuat dari Galeri harus ditambahkan ke **Tab 3 (Layout Dashboard)** agar tampil di Executive Intelligence. |
| **Tab 3: Layout Dashboard** | Menyusun widget KPI dan Visualisasi pada halaman `/executive-intelligence`. *Onboarding:* *"Pada tahap ini Anda menyusun tampilan dashboard Wali Kota dari KPI dan visualisasi yang sudah dibuat."* | Widget dari Indikator / Visualisasi terdaftar, Urutan (`sort_order`), Lebar Kolom Grid (`3..12`), `section_key`, Judul Override, Visibilitas (`is_visible`). | Baris pada `analytics_dashboard_widgets` (`dashboard_id = default`). | **Single Source of Truth:** Halaman `/executive-intelligence` membaca persis daftar widget pada tab ini. |
| **Workspace Terkait: Konfigurasi Tampilan Data (`Drilldown Table Config`)** | Mengatur kolom, label, urutan, format, dan masking untuk setiap tombol **`Lihat Data`** berdasarkan `drilldown_key` unik (`survey.*`, `person.*`, `indicator.*`). | Pilihan `drilldown_key` + Metadata field aktual dari PostgreSQL. | Konfigurasi persisten pada `analytics_drilldown_configs` yang dipakai seragam oleh `/summary/mv` dan `/executive-intelligence`. | Mengubah kolom **tidak pernah** mengubah filter maupun rumus KPI pada Tab 1. |

### 12.2 Kontrak Persistensi Single Source of Truth & Anti-Resurrection Delete Lifecycle

1. **Anti-Resurrection Seeder Lock (`catalog_seeded_at`):**
   - `AnalyticsDefaultCatalogSeederService::ensureInitialized()` hanya melakukan seeding inisial **satu kali** saat `analytics_dashboards.catalog_seeded_at IS NULL`. Setelah inisialisasi pertama selesai, timestamp `catalog_seeded_at` diisi sehingga penghapusan KPI, visualisasi, atau widget oleh `SUPER-ADMIN` **tidak akan pernah dihidupkan kembali** saat refresh halaman (hanya tombol eksplisit `"Reset ke Katalog Default"` yang dapat menginisialisasi ulang).
2. **Soft Deletes & Validasi Dependensi Saat Hapus (`deleteIndicator`, `deleteVisualization`, `deleteWidget`):**
   - Model `AnalyticsIndicator`, `AnalyticsVisualization`, dan `AnalyticsDashboardWidget` menggunakan `SoftDeletes`.
   - Klik **Hapus Indikator** membuka modal konfirmasi ber-informasi dependensi (misal: *"Indikator ini sedang dipakai oleh 2 Grafik Visualisasi dan 1 Widget Dashboard"*). `SUPER-ADMIN` dapat memilih **Batalkan** atau **Lanjutkan Hapus (Nonaktifkan & Bersihkan Widget Terkait)** — tidak ada record sumber (`opd_dataset_records`, `persons`, `form_answers`) yang ikut terhapus.
   - Setiap operasi CUD (*Create / Update / Delete*) wajib melakukan invalidasi cache (`analytics:exec:*` & `exec_consolidated_hero_stats_v2`) sehingga **perubahan pada Studio langsung terlihat persisten setelah refresh dan pada `/executive-intelligence`**.

### 12.3 Desain Ulang Galeri Visualisasi & Fitur Preview Modal (Live Chart)

Pada Tab **Grafik & Visualisasi**, setiap kartu di **Galeri Visualisasi Terdaftar** wajib menampilkan:
- Nama Visualisasi, Deskripsi singkat, Badge Jenis Grafik (`BAR`, `DONUT`, `LINE`, dll.), Indikator Sumber, Dataset OPD, Status Aktif, dan **Badge Keterpakaitan Dashboard** (`✓ Tampil di Dashboard` vs `○ Belum Ditambahkan ke Layout Dashboard`).
- **4 Tombol Aksi per Kartu:**
  1. **`Preview` (Modal Preview Visualisasi Live):** Membuka modal yang merender grafik **secara nyata menggunakan ApexCharts** langsung dari hasil query `AnalyticsQueryEngine::executeVisualization()` (bukan data dummy!). Modal menampilkan: Judul, Deskripsi, Grafik interaktif, Legend, Tabel nilai per dimensi, Indikator & Dataset sumber, Filter aktif, Periode, atau *Empty State Diagnostik* jika data kosong.
  2. **`Edit`:** Memuat seluruh konfigurasi grafik ke panel form sebelah kiri untuk diperbarui secara persisten.
  3. **`+ Tambahkan ke Dashboard`:** Menambahkan grafik ke `analytics_dashboard_widgets` (`section_key = 'primary_charts'`) dengan *duplicate guard* (jika sudah ada di layout, tampilkan notifikasi informasi alih-alih membuat widget ganda).
  4. **`Hapus`:** Konfirmasi + hapus persisten + hapus widget terkait + refresh cache.

### 12.4 Perbedaan Tegas 3 Status Visualisasi

| Status Visualisasi | Tabel & Kondisi Database | Apakah Tampil di Executive Intelligence? |
|---|---|---|
| **1. Visualisasi Terdaftar** | Baris ada di `analytics_visualizations` (`is_active = true`, `deleted_at IS NULL`), belum tentu ada di `analytics_dashboard_widgets`. | ❌ **Belum Tampil** (baru tersedia di Galeri Tab 2 untuk di-Preview / Edit). |
| **2. Visualisasi di Layout Dashboard** | Baris ada di `analytics_dashboard_widgets` (`widget_type = 'visualization'`), mungkin masih diset `is_visible = false` sebagai draft layout. | ⏸️ **Terpasang, Belum Tampil jika `is_visible = false`.** |
| **3. Visualisasi Aktif & Terpublikasi di Dashboard** | Ada di `analytics_dashboard_widgets` dengan `is_visible = true`, `visualization.is_active = true`, dan `indicator.is_active = true`. | ✅ **Tampil Penuh** di bagian grafik `/executive-intelligence` sesuai `sort_order` & `grid_col_span`! |

### 12.5 Spesifikasi Zero-Result Diagnostic Engine pada Preview Indikator (Bagian 6.3 Prompt)

Ketika `previewIndicatorConfig()` menghasilkan nilai `0`, `AnalyticsQueryEngine::diagnoseZeroResult()` wajib menjalankan 4 pemeriksaan otomatis dan menampilkan hasilnya kepada `SUPER-ADMIN`:
1. **Cek Populasi Dataset (`dataset_record_count`):** Apakah dataset memiliki record aktif?
2. **Cek Ketersediaan Field (`field_non_empty_count`):** Apakah `metric_field` atau field filter memiliki nilai non-null pada dataset tersebut?
3. **Cek Kecocokan Nilai Kondisi Filter (`condition_breakdown`):** Mengevaluasi setiap kondisi filter satu per satu dan menampilkan nilai aktual yang ada di database.
4. **Cek Relasi NIK (`person_match_breakdown`):** Memeriksa rasio record yang sudah `matched` ke `persons` vs unnested/direct attribute dataset.

---

## 13. Executive Intelligence Redesign & Sinkronisasi Single Source of Truth

URL: `https://starter.test/executive-intelligence` (`App\Livewire\Analytics\ExecutiveIntelligenceDashboard`)

### 13.1 Kontrak Sinkronisasi Single Source of Truth (`Studio → Database → Executive Intelligence`)

1. **`ExecutiveIntelligenceDashboard::render()` Wajib Membaca Widget dari `analytics_dashboard_widgets`:**
   - Dilarang membaca `AnalyticsIndicator::where('is_active', true)->get()` secara langsung sebagai bypass dari susunan dashboard.
   - **KPI Deck (`section_key = 'kpi_deck'`)** membaca seluruh widget aktif (`widget_type = 'kpi_card'`, `is_visible = true`, relasi `indicator` aktif & lolos `isAccessibleBy($user)`) berurut berdasarkan `sort_order`.
   - **Primary Charts (`section_key = 'primary_charts'`)** membaca seluruh widget aktif (`widget_type = 'visualization'`, `is_visible = true`, relasi `visualization` & `indicator` aktif) berurut berdasarkan `sort_order` dan merendernya menggunakan `grid_col_span` (`col-lg-12` / `col-lg-7` / `col-lg-6` / `col-lg-5` / `col-lg-4`) di `executive-intelligence-dashboard.blade.php` dengan ApexCharts interaktif!
   - Jika suatu KPI atau Visualisasi **dihapus atau disembunyikan** di Analytics Studio, widget terkait otomatis hilang dari `/executive-intelligence`.
2. **Klik Kategori Grafik & Integrasi `drilldown_key`:**
   - Klik pada elemen grafik atau baris distribusi di KPI (`Distribusi Teratas`) meneruskan **`drilldown_key`** indikator + **narrowing filter kategori** (`selected_dimension_field` & `selected_dimension_value`) ke `UniversalDynamicDataTableModal` tanpa mengubah konfigurasi dasar indikator maupun `columns_config` milik `drilldown_key` tersebut!

### 13.2 Struktur Layout 5 Bagian (`ExecutiveIntelligenceDashboard`)

1. **Executive Command Header & Global Filter Bar:** Select2 Kecamatan, Kelurahan, Periode, Data Freshness Strip, dan Scrollable Category Tabs.
2. **Consolidated Executive Hero Card (Pola "Total Data Warga — Terkonsolidasi"):** 4 Pillar Lintas-OPD (`Survei & Warga`, `Kepatuhan PBB Bapenda`, `UMKM Dinkop`, `Tenaga Kerja Disnaker & PBG PUPR`), di mana seluruh tombol **Lihat Data** membuka `UniversalDynamicDataTableModal` sesuai profil masing-masing (`Survey` / `Person` / `OPD`).
3. **Strategic KPI Cards Deck:** Mengikuti daftar widget `kpi_deck` di `analytics_dashboard_widgets` dengan tombol **Lihat Data** (`drilldown_key`) dan **Lihat di Peta** (tab baru).
4. **Analisis Wilayah & Visualisasi Sektoral (`$renderedCharts` + Matriks Antar-Kecamatan):** Merender seluruh widget visualisasi `primary_charts` menggunakan ApexCharts interaktif (klik bar/donut membuka Modal Universal terfilter kategori yang diklik!) serta matriks perbandingan kecamatan lintas OPD.
5. **Insight Strategis Terverifikasi & Natural Language Analytics (Tanya Data).**

---

## 14. Total Data Warga Drill-Down & Analytics Drilldown Contract

### 14.1 Pengembangan Komponen "Total Data Warga — Terkonsolidasi" (`/data/warga/all/list`)

Pada halaman `https://starter.test/data/warga/all/list` ([summary-warga-list.blade.php](file:///Users/rasyidabdulhalim/Herd/STARTER/resources/views/livewire/data/summary-warga-list.blade.php)):

1. **Perilaku Klik Metrik & Tombol `Lihat Data`:**
   - Saat pengguna mengklik salah satu `.tw-metric-row` (`Warga Pekanbaru`, `Non-Pekanbaru`, `Laki-laki`, `Perempuan`, `Hidup`, `Meninggal`, `NIK Resmi`, `Temporary NIK`):
     - `SummaryWargaList::quickFilter($key, $value)` menerapkan filter ke query backend `TableWargaList` dan `SummaryWargaList`.
     - **Perbaikan Sinkronisasi Query Backend (`100% Count Match`):**
       Hasil audit pada [SummaryWargaList.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Livewire/Data/SummaryWargaList.php#L263-L280) vs [TableWargaList.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Livewire/Data/TableWargaList.php#L374-L388) menemukan perbedaan kecil yang harus disamakan:
       - Pada `SummaryWargaList`, warga `Hidup` dihitung dengan `WHERE kk_anggotas.status_kematian = false OR kk_anggotas.status_kematian IS NULL`, sedangkan pada `TableWargaList` (baris 385), `f_status_kematian = '0'` hanya menjalankan `->where('kk_anggotas.status_kematian', false)` (tanpa `orWhereNull('kk_anggotas.status_kematian')`)!
       - Demikian pula untuk `NIK Resmi` (`f_is_nik_temporary = '0'`): `SummaryWargaList` menghitung `is_nik_temporary = false OR is_nik_temporary IS NULL`, sedangkan `TableWargaList` (baris 377) hanya menjalankan `->where('kk_anggotas.is_nik_temporary', false)` (tanpa `orWhereNull`)!
       - **Kewajiban Perbaikan:** Samakan definisi callback `f_status_kematian` dan `f_is_nik_temporary` di `TableWargaList.php` agar menyertakan `orWhereNull(...)` ketika bernilai `'0'` (`false`), sehingga jumlah total baris pada pagination `TableWargaList` **100% identik** dengan angka pada kartu `SummaryWargaList`!
   - **Dukungan URL Query Parameter pada `/data/warga/all/list`:**
     - `TableWargaList` dan `SummaryWargaList` wajib membaca query parameter URL saat `mount()` (misal `/data/warga/all/list?f_status_warga=1&f_kecamatan=TAMPAN&f_jenis_kelamin=l`) sehingga halaman lain (`Executive Intelligence` atau `Summary Data Warga MV`) dapat mengarahkan pengguna langsung ke `/data/warga/all/list` dalam keadaan terfilter!

2. **Penambahan Tombol `Lihat Data` dan `Lihat di Peta` pada Setiap Pillar & Footer Total Data Warga:**
   - Pada setiap `.tw-metric-row` dan pada `.tw-footer-bar` komponen **Total Data Warga — Terkonsolidasi**, sediakan action bar / tombol:
     - **`Lihat Data`**: Memfilter tabel `TableWargaList` di bawahnya dan melakukan smooth-scroll ke `#table-warga-list-anchor` dengan banner chip filter aktif yang jelas.
     - **`Lihat di Peta`**: Mengarahkan pengguna ke `/kependudukan` dengan parameter filter yang sesuai (misal `/kependudukan?status_warga=Warga+Pekanbaru&kecamatan=...`).

### 14.2 Spesifikasi Unified `AnalyticsDrilldownContract` v2.1 & `Universal Dynamic Data Table Modal` (Bagian 5.3 & Addendum Master PRD)

> **Dokumen Spesifikasi Lengkap:** Lihat [**`UNIVERSAL_DYNAMIC_DATA_TABLE.md`**](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/modules/executive-intelligence/UNIVERSAL_DYNAMIC_DATA_TABLE.md) untuk rincian arsitektur komponen tunggal, 4 Data Source Adapters, 15 Semantic Column Formatters, `NormalizedTableResponse`, dan penanganan Cross-OPD.

**Aturan Mutlak Drill-Down "Lihat Data" (Koreksi Paradigma v2.1):**
1. **DILARANG mengarahkan klik `Lihat Data` dari KPI, grafik, pillar card, maupun statistik ke halaman `/opd/explorer?dataset_id=...`.** Halaman `/opd/explorer` tetap dipertahankan murni sebagai halaman eksplorasi dan administrasi dataset mandiri untuk `SUPER-ADMIN`.
2. Seluruh aksi **`Lihat Data`** pada Executive Intelligence, Summary Data Warga MV, Total Data Warga, Analytics Studio Preview, dan Filter Peta wajib membuka satu komponen modal universal:
   **`<livewire:analytics.universal-dynamic-data-table-modal />`** (`App\Livewire\Analytics\UniversalDynamicDataTableModal`) melalui event `$dispatch('open-universal-data-table', { payload: ... })`.
3. Komponen modal tersebut bersifat **100% schema-aware & metadata-driven** (tanpa membuat tabel terpisah per OPD), menggunakan 4 adapter generik (`OpdDatasetSchemaAdapter`, `OpdUnnestedJsonArrayAdapter`, `PopulationMasterAdapter`, `CrossOpdCitizenAdapter`), mengeksekusi pagination/search/filter/sorting di sisi server, mempertahankan *locked baseline filters* dari indikator, serta menampilkan tombol **`Lihat Detail`** dan **`Lihat di Peta`** (dengan `location_disclaimer` yang jujur) pada setiap baris yang memiliki lokasi valid.

```php
[
    'source_module' => 'executive_intelligence',
    'source_type' => 'opd_dataset' | 'opd_dataset_unnested' | 'population_master' | 'cross_dataset',
    'indicator_id' => 1,
    'indicator_code' => 'kpi_bapenda_nop_belum_lunas',
    'dataset_id' => 2,
    'label' => 'Objek Pajak PBB Belum Lunas',
    'formatted_value' => '7.050 NOP',
    'active_filters' => [
        'kecamatan' => 'TAMPAN',
        'kelurahan' => null,
        'period' => '2026',
        'dimension_key' => 'status_sekarang',
        'dimension_value' => 'Belum Bayar',
    ],
    'lihat_data_action' => [
        'mode' => 'universal_modal',
        'livewire_event' => 'open-universal-data-table',
        'payload' => [
            'source_module' => 'executive_intelligence',
            'indicator_id' => 1,
            'dataset_id' => 2,
            'selected_region' => ['kecamatan' => 'TAMPAN', 'kelurahan' => null],
            'display_title' => 'Data Objek Pajak PBB Belum Lunas',
        ],
    ],
    'lihat_peta_action' => [
        'enabled' => true,
        'location_context' => 'survey_building_point' | 'dataset_direct_coordinate',
        'location_disclaimer' => '🏠 Lokasi Rumah Domisili Warga Tersurvei yang Terhubung via NIK',
        'url' => '/kependudukan?status_pbb=belum_lunas&kecamatan=TAMPAN',
        'map_params' => [
            'status_pbb' => 'belum_lunas',
            'opd_filter' => 'filter_opd_pbb_menunggak',
            'opd_layer' => 'layer_bapenda_nop_direct_points',
            'kecamatan' => 'TAMPAN',
            'auto_zoom' => true,
        ],
    ],
]
```

---

## 15. Map View Redesign (`/kependudukan`)

URL: `https://starter.test/kependudukan` (`SpatialMapPage` + `KependudukanFilterSidebar` + `surveyor-map-scripts.blade.php`)

### 15.1 Prinsip Utama: Non-Destructive Enhancement

1. **Jangan pernah mengganti MapLibre GL JS** atau mengubah styling dark-glassmorphism Command Center Sidebar yang sudah ada.
2. **Pertahankan 100% fitur existing:** 10 kategori filter dasar, Omni-Search, Spiderfy titik bertumpuk, popup detail bangunan & KK, edit koordinat, verifikasi kelurahan/kecamatan, dan panel Tabel Survei Bawah (`PopulationFilterState`).
3. **Perbaiki dan sempurnakan 4 kapabilitas analitik pada peta:**
   - **A. Quick Filter PBB (`PBB Lunas`, `PBB Belum Lunas`, `Terdata NOP`)** yang bebas dari ketergantungan polygon block dan terhubung langsung ke data aktual Bapenda (`8.331` rumah survei).
   - **B. Cross-OPD Citizen Filter Builder (`Filter Gabungan Warga Lintas OPD`)** dengan kombinasi `AND` / `OR`, preview jumlah hasil, dan eksekusi query server-side.
   - **C. Dynamic OPD Geospatial Layers (`Layer Overlay Geospasial OPD`)** yang merender titik koordinat fisik dataset OPD (seperti `757` titik proyek PBG PUPR dan `2.275` titik objek pajak NOP Bapenda) maupun layer domisili warga (`survey_building_point`) dengan simbol berbeda, legend dinamis, dan popup ber-disclaimer lokasi.
   - **D. Auto-Hydration Deep-Link URL Parameters:** Ketika pengguna datang dari tombol **"Lihat di Peta"** pada `/executive-intelligence` atau `/data/warga/all/list` (misal `/kependudukan?status_pbb=belum_lunas&kecamatan=TAMPAN` atau `/kependudukan?opd_filter=filter_umkm_binaan&opd_layer=layer_pupr_pbg_direct`), peta otomatis menerapkan filter/layer tersebut begitu koordinat selesai dimuat, menampilkan chip filter aktif di Area 6 sidebar, dan mengarahkan kamera (`fitToFilteredFeatures`) ke sebaran titik/blok yang cocok!

---

## 16. PBB Quick Filter Logic (Block-Decoupled & Multi-NOP Aggregation)

Bagian ini menjawab secara eksplisit seluruh 10 pertanyaan arsitektural pada **Bagian 7.1 s/d 7.5 Master Prompt** berdasarkan struktur database aktual.

### 16.1 Jawaban Eksplisit 10 Keputusan Arsitektur Filter PBB (Bagian 7.3 Prompt)

| No | Pertanyaan Arsitektural (Bagian 7.3) | Keputusan Teknis Berdasarkan Struktur Data Aktual Database |
|---:|---|---|
| 1 | Apakah quick filter mencari berdasarkan NIK warga? | **Ya.** Data Bapenda (`opd_dataset_records` `dataset_id = 2`) diidentifikasi oleh NIK Wajib Pajak (`mapped_payload->>'nik'` / `extracted_nik_hash`) yang telah dicocokkan ke `persons.id` melalui tabel `opd_person_matches` (`match_status = 'matched'`, `is_active = true`). |
| 2 | Apakah mencari berdasarkan NIK pada data survey? | **Ya.** Dari `opd_person_matches.person_id`, relasi dihubungkan ke anggota rumah tangga hasil survei pada `kk_anggotas` (`kk_anggotas.person_id = opd_person_matches.person_id` atau fallback `kk_anggotas.nik = mapped_payload->>'nik'`, dengan `kk_anggotas.deleted_at IS NULL`). |
| 3 | Apakah menggunakan relasi `form_answers`? | **Ya.** `kk_anggotas.form_answer_id` menghubungkan warga wajib pajak langsung ke titik rumah hasil survei (`form_answers.id` dan koordinat GPS `form_answer_locations.form_answer_id`). Selain itu, untuk preset `terdata_nop`, sistem juga memeriksa apakah surveyor mencatat NOP pada `form_answers.answers->'verifikasi_data_pbb'->>'nop'`. |
| 4 | Apakah menggunakan tabel integrasi OPD? | Sistem mendukung dual-path: **(a) Query langsung (Source of Truth)** ke `opd_person_matches` + `opd_dataset_records` (`dataset_id = 2`) dan **(b) Fast Facet Index** pada `integrasi_opd_search_index` setelah disinkronkan dari `opd_dataset_records`. Query tidak boleh menghasilkan `0` hanya karena tabel index belum terisi! |
| 5 | Apakah menggunakan dataset Bapenda yang sudah diimport? | **Ya, 100%.** Menggunakan Dataset `#2` (`bapenda_wajib_pajak_nop`: `9.225` baris WP yang memuat `15.636` item NOP di dalam `mapped_payload->'response_payload'->'data'`). |
| 6 | Apakah status pembayaran berada pada level NIK atau NOP? | Di dalam payload asli Bapenda, status pembayaran (`status_sekarang`: `'Lunas'`, `'Belum Bayar'`, `'Kurang Bayar'`) berada pada **level setiap item NOP** di dalam array `response_payload.data[]`. Untuk memfilter titik rumah survei (`form_answers`), status level NOP tersebut diagregasi ke **level NIK / Rumah Survei (`form_answer_id`)**. |
| 7 | Bagaimana menangani satu NIK yang memiliki beberapa NOP? | Menggunakan **Aturan Strict Compliance Aggregation**:<br>• Jika 1 NIK memiliki $\ge 1$ NOP berstatus `'Belum Bayar'` atau `'Kurang Bayar'`, maka status kepatuhan PBB untuk NIK tersebut adalah **`Belum Lunas` (`Belum Bayar`)** dan nilai tunggakannya adalah `SUM(total_tunggakan)` dari seluruh NOP miliknya.<br>• Hanya jika **seluruh** NOP milik NIK tersebut berstatus `'Lunas'` (dan `count_belum_lunas = 0`), maka statusnya adalah **`Lunas`**. |
| 8 | Bagaimana menangani satu survey (`form_answer_id`) yang terhubung dengan beberapa objek pajak / beberapa anggota KK wajib pajak? | Agregasi dilakukan pada level `form_answer_id` across seluruh `kk_anggotas` di rumah survei tersebut:<br>• **`PBB Belum Lunas` (`4.045` rumah survei):** Rumah survei (`form_answers.id`) yang terhubung ke $\ge 1$ NOP berstatus `'Belum Bayar'` / `'Kurang Bayar'`.<br>• **`PBB Lunas` (`4.286` rumah survei):** Rumah survei (`form_answers.id`) yang terhubung ke $\ge 1$ NOP berstatus `'Lunas'` **dan tidak memiliki satu pun (`0`)** NOP berstatus `'Belum Bayar'` / `'Kurang Bayar'`.<br>• Total rumah terhubung = `4.286 + 4.045 = 8.331` rumah survei (100% saling lepas / *mutually exclusive* dan *collectively exhaustive*). |
| 9 | Bagaimana menangani data tanpa NIK? | Jika sebuah rumah survei belum memiliki match NIK ke Bapenda, tetapi surveyor mengisi nomor NOP secara manual pada `form_answers.answers->'verifikasi_data_pbb'->>'nop'`, rumah tersebut tetap masuk dalam filter **`Terdata NOP` (`terdata_nop`)**, namun tidak diklaim sebagai `PBB Lunas` atau `PBB Belum Lunas` kecuali status pembayarannya terverifikasi di dataset Bapenda. |
| 10 | Bagaimana menangani data Bapenda yang belum terhubung ke survey rumah (`unmatched`)? | Dari `9.225` WP di Bapenda, `9.224` sudah `matched` ke `persons` (`8.331` memiliki `form_answer_id` dengan `8.330` titik koordinat). Sementara untuk **2.275 NOP** yang memiliki koordinat objek pajak langsung (`titik_koordinat` / `geometry`) di dalam payload Bapenda, mereka dapat ditampilkan melalui **Dynamic Map Layer: Titik Objek Pajak NOP Bapenda (`dataset_direct_coordinate`)** meskipun berada di luar lokasi rumah domisili wajib pajak! |

### 16.2 Aturan Mutlak Decoupling dari Polygon Block (Bagian 7.1 Prompt)

1. **Eligibility Data PBB 100% Independen dari Polygon Block:**
   - Query backend `bapenda_pbb_status` **DILARANG** melakukan `INNER JOIN form_answer_blocks` atau mensyaratkan `out_of_block = false`.
   - Hasil query PBB Lunas wajib mengembalikan seluruh **`4.286` rumah survei** (`206` di dalam block + `4.080` di luar/tanpa block).
   - Hasil query PBB Belum Lunas wajib mengembalikan seluruh **`4.045` rumah survei** (`174` di dalam block + `3.871` di luar/tanpa block).
2. **Perilaku Visual pada MapLibre GL JS (`/kependudukan`):**
   - **Titik Marker (`SOURCE_KOORDINAT`):** Seluruh rumah survei yang lolos filter PBB (baik yang memiliki block, di luar block, maupun tanpa block) **wajib tetap dirender sebagai titik marker** dengan warna semantik yang jelas (`Hijau Emerald` untuk `PBB Lunas`, `Merah Rose` untuk `PBB Belum Lunas`, `Biru Sky` untuk `Terdata NOP`). Jangan hanya memberi `pbb_custom_icon` pada titik `out_of_block`; titik di dalam block juga harus tetap terlihat jelas!
   - **Polygon Block (`SOURCE_POLYGON`):** Bagi rumah survei yang *kebetulan* memiliki relasi `form_answer_blocks` (`206` rumah Lunas pada blok terkait, `174` rumah Belum Lunas pada blok terkait), polygon block-nya diberi warna overlay (`green` / `red`) sebagai konteks spasial tambahan.
   - **Perbaikan `fitToFilteredFeatures(filteredKoor, filteredPoly)`:** Fungsi zoom kamera wajib menghitung bounding box gabungan dari **`filteredKoor` DAN `filteredPoly`** (bukan hanya `polyFeatures`!), sehingga ketika `95,4%` hasil PBB adalah titik koordinat tanpa polygon block, kamera tetap melakukan auto-zoom dengan presisi ke sebaran titik koordinat tersebut!
3. **Perilaku SweetAlert & Feedback Hasil Nyata (Bagian 7.5 Prompt):**
   - Saat quick filter diklik, SweetAlert menampilkan status loading nyata selama request `/internal/map-data/koordinat/list?bapenda_pbb_status=...` berlangsung.
   - Begitu backend mengembalikan response, SweetAlert ditutup, layer MapLibre diperbarui, angka pada kartu telemetri atas/bawah (`Rumah`, `Warga`, `KK`, `Blok`, `In-Block`, `Out-of-Block`) dan badge `Tabel Survei` diperbarui, chip filter aktif muncul di Area 6 sidebar, dan toast notifikasi menampilkan rincian jujur:
     > *"Filter PBB Belum Lunas: Ditemukan 4.045 rumah wajib pajak (174 di dalam blok, 3.871 di luar/tanpa blok)."*

---

## 17. Cross-OPD Filter Logic

### 17.1 Strategi Relasi & Join Lintas OPD (Bagian 8.1 Prompt)

Bagaimana menggabungkan kondisi warga lintas beberapa dataset OPD (misalnya: **Warga yang memiliki data Bapenda `AND` memiliki data Disnaker**, atau **Warga yang merupakan Pelaku UMKM Binaan `AND` memiliki PBB Belum Lunas `AND` berada di Kecamatan Tampan**)?

1. **Jembatan Identitas Tervalidasi (`Identity Bridge`):**
   - Setiap titik rumah survei (`form_answers as fa`) memiliki anggota keluarga di `kk_anggotas as kka` (`kka.form_answer_id = fa.id AND kka.deleted_at IS NULL`).
   - Setiap anggota keluarga memiliki `person_id` (merujuk ke `persons.id`) yang tertaut ke tabel jembatan **`opd_person_matches as opm`** (`opm.person_id = kka.person_id AND opm.match_status = 'matched' AND opm.is_active = true`).
   - Setiap baris `opd_person_matches` menunjuk secara presisi ke `opd_dataset_records as odr` (`odr.id = opm.record_id AND odr.dataset_id = :dataset_id AND odr.deleted_at IS NULL`).
2. **Keunggulan Join via `EXISTS` per Kondisi (`Zero Duplicate Row Inflation`):**
   - Karena satu rumah (`form_answers`) dapat memiliki beberapa anggota keluarga (`kk_anggotas`) dan satu warga dapat memiliki beberapa record di satu dataset (misal 2 pelatihan UMKM atau 3 NOP PBB), kita **DILARANG** menggunakan `INNER JOIN` langsung pada query utama `form_answers` yang akan menggandakan baris (`duplicate row inflation`).
   - Sebaliknya, setiap kondisi filter lintas-OPD dikompilasi menjadi klausa **`WHERE EXISTS (...)`** (untuk logika `AND`) atau **` OR EXISTS (...)`** di dalam grup kurung (untuk logika `OR`).

### 17.2 Hasil Verifikasi Irisan Lintas-OPD Aktual di Database

Berikut adalah jumlah nyata rumah survei (`form_answers`) dari kombinasi lintas-OPD di database saat ini yang dapat langsung diuji:

| Kombinasi Filter Lintas-OPD | Logika | Jumlah Rumah Survei (`form_answers`) Aktual di DB |
|---|---|---:|
| Warga Terdata di **Bapenda (Wajib Pajak PBB)** | Single | **8.331** rumah |
| Warga Terdata di **Dinkop (UMKM Binaan)** | Single | **3.662** rumah (`3.879` warga) |
| Warga Terdata di **Disnaker (Pencari Kerja AK-1)** | Single | **259** rumah (`268` warga) |
| Warga Terdata di **Disperindag (PKL Pasar)** | Single | **117** rumah (`122` warga) |
| Warga **UMKM Binaan (Dinkop)** `AND` **Wajib Pajak PBB (Bapenda)** | `AND` (Irisan) | **546** rumah |
| Warga **UMKM Binaan (Dinkop)** `AND` **PBB Belum Lunas (Bapenda)** | `AND` (Irisan) | **258** rumah |
| Warga **Pencari Kerja (Disnaker)** `AND` **Wajib Pajak PBB (Bapenda)** | `AND` (Irisan) | **42** rumah |
| Warga **UMKM Binaan (Dinkop)** `OR` **Pencari Kerja (Disnaker)** | `OR` (Gabungan) | **3.896** rumah |

### 17.3 Desain UI Builder Filter Gabungan di Sidebar Peta (Bagian 8.2 & 8.3 Prompt)

Pada accordion **"Analitik & Filter Gabungan Lintas OPD"** di `KependudukanFilterSidebar`:
1. **Mode Kombinasi:** Pilihan pill jelas: **`Irisan (AND — Memenuhi Semua)`** vs **`Gabungan (OR — Memenuhi Salah Satu)`**.
2. **Daftar Chip / Checkbox Filter Bermakna:** Setiap filter menampilkan:
   - Icon & Label Bisnis (contoh: `🏪 Pelaku UMKM Binaan`, `🧾 PBB Belum Lunas`, `🪪 Pencari Kerja AK-1`, `🎓 Pencari Kerja Lulusan S1`).
   - Badge **Dataset & OPD Sumber** (`DINKOP UMKM`, `BAPENDA`, `DISNAKER`).
   - Badge **Jumlah Rumah Terhubung** (`3.662 rumah`, `4.045 rumah`, `259 rumah`).
   - Tooltip definisi kondisi filter & konteks lokasi (`🏠 Lokasi Rumah Domisili Warga Tersurvei`).
3. **Live Preview Counter & Tombol Terapkan:**
   - Saat pengguna mencentang 1 atau beberapa filter lintas-OPD, sidebar menampilkan **Preview Jumlah Hasil Kombinasi** (contoh: *"Kombinasi aktif (AND): 258 rumah warga cocok"*) dan langsung menyinkronkan `matchingSurveyIds` ke MapLibre GL JS melalui `fetchAndApplyDynamicOpdFilters()`.

---

## 18. Geospatial Layer Architecture

### 18.1 Audit & Klasifikasi Sumber Lokasi Dataset OPD (Bagian 9 Prompt)

Tidak semua data OPD merupakan lokasi rumah warga, dan tidak semua data OPD memiliki koordinat langsung. Sistem memisahkan **4 `location_context`** dengan validasi metadata ketat:

| `location_context` | Definisi Spasial | Dataset yang Menggunakan | Field Sumber Lokasi | Aturan Rendering & Disclaimer Popup Wajib |
|---|---|---|---|---|
| **1. `dataset_direct_coordinate`** | Koordinat GPS objek/proyek fisik yang tercatat langsung di dalam dataset OPD (independen dari rumah warga). | • **#28 PUPR (`PBG SIP AMAN`)**: **757 titik** proyek bangunan.<br>• **#2 Bapenda (`NOP PBB-P2`)**: **2.275 titik** lokasi objek pajak. | • PUPR: `mapped_payload->>'koordinat'`<br>• Bapenda: `response_payload.data[]->>'titik_koordinat'` | Dirender pada MapLibre layer terpisah (`dynamic-opd-layer-{code}`) dengan marker simbol/lingkaran berwarna khusus & stroke putih. Popup **WAJIB** memuat banner: *"📍 Lokasi Fisik Objek / Proyek Langsung dari Data OPD (Bukan Lokasi Rumah Domisili Survei)"*. |
| **2. `dataset_geojson_geometry`** | Geometri GeoJSON (`Point` / `Polygon`) langsung dari payload dataset OPD. | • **#2 Bapenda (`NOP PBB-P2`)**: **2.275 geometri** objek pajak. | `response_payload.data[]->'geometry'` | Dirender sebagai GeoJSON layer di MapLibre dengan banner provenance: *"🗺️ Geometri Objek Pajak Langsung dari Data Bapenda"*. |
| **3. `survey_building_point`** | Koordinat rumah tinggal faktual warga tersurvei (`form_answer_locations`) yang terhubung ke dataset OPD melalui kecocokan NIK (`opd_person_matches`). | • **#2 Bapenda** (8.330 rumah WP)<br>• **#20 UMKM Binaan** (3.662 rumah)<br>• **#17 Disnaker** (259 rumah)<br>• **#29 Pelatihan UMKM** (130 rumah)<br>• **#22 PKL Pasar** (117 rumah)<br>• **#41 CFD** (43 rumah)<br>• **#42 CND** (40 rumah)<br>• **#32 Subsidi Bunga** (27 rumah) | `form_answer_locations.latitude`, `form_answer_locations.longitude` via `kk_anggotas.person_id = opd_person_matches.person_id` | Popup **WAJIB** memuat banner: *"🏠 Lokasi Rumah Domisili Warga Tersurvei yang Terhubung via NIK (Bukan Lokasi Fisik Tempat Usaha / Lapak / Objek Pajak)"*. |
| **4. `administrative_choropleth`** | Agregasi indikator pada tingkat wilayah administratif Kecamatan / Kelurahan. | Seluruh 9 dataset aktif (termasuk `22.184` record PUPR PBG yang tidak memiliki koordinat titik tetapi memiliki atribut `kecamatan` & `kelurahan`). | `kecamatan` / `kelurahan` → `kelurahan_boundaries.geom` | Dirender sebagai ringkasan/choropleth wilayah dengan label: *"📊 Agregasi Wilayah Administratif Kecamatan / Kelurahan"*. |

> [!CAUTION]
> **Aturan Anti-Fake Coordinates:**
> Sistem **DILARANG KERAS** menghasilkan koordinat palsu/acak untuk record yang tidak memiliki koordinat langsung maupun tidak `matched` ke rumah survei. Record tanpa koordinat tetap dihitung dalam KPI tabular/grafik wilayah, dan pada UI layer peta ditampilkan keterangan cakupan spasial yang transparan (contoh: *"Menampilkan 757 titik berkoordinat GPS dari total 22.941 permohonan PBG"*).

---

## 19. Backend Data Contracts

Untuk menghindari duplikasi endpoint dan menjaga konsistensi antara KPI, grafik, tabel, dan peta, seluruh modul menggunakan kontrak endpoint existing yang diperbaiki dan dilengkapi sebagai berikut:

### 19.1 Endpoint 1 — `GET /internal/map-data/koordinat/list` (`InternalMapDataProviderController::listKoordinat`)

- **Tujuan:** Menyuplai daftar koordinat rumah survei (`form_answers`) beserta atribut PBB dan hasil filter lintas-OPD ke `/kependudukan`.
- **Parameter Request:**
  - Filter existing (dipertahankan 100%): `kecamatan`, `kelurahan`, `rw`, `rt`, `status_survey`, `status_penolakan`, `status_pengajuan`, `id`, `out_of_block`, `page`, `per_page`.
  - Parameter PBB (diperbaiki): `bapenda_pbb_status` (`'lunas'` | `'belum_lunas'` | `'belum bayar'` | `'terdata_nop'`).
  - Parameter Filter Gabungan Lintas OPD: `dynamic_opd_filters` (CSV atau array kode `AnalyticsMapFilter`, misal `filter_umkm_binaan,filter_bapenda_pbb_belum_lunas`), `dynamic_opd_logic` (`'AND'` | `'OR'`), `ids_only` (`true` | `false` — mode ringan untuk mengembalikan daftar `survey_ids` & `block_ids` hasil filter secara cepat).
- **Kontrak Response JSON (Diperbaiki agar `bapenda_pbb_status` Tidak Lagi `null`):**
  ```json
  {
    "success": true,
    "message": "Data koordinat kependudukan berhasil dimuat.",
    "data": [
      {
        "id": 45120,
        "status_survey": 3,
        "status_survey_txt": "Selesai / Terverifikasi",
        "nama_responden": "B*** S******",
        "kecamatan": "TAMPAN",
        "kelurahan": "SIDOMULYO BARAT",
        "rt": "001",
        "rw": "005",
        "koordinat": "0.467123, 101.391234",
        "bapenda_pbb_status": "Belum Bayar",
        "bapenda_has_tunggakan": true,
        "bapenda_total_tunggakan": 1250000,
        "bapenda_total_nop": 2,
        "out_of_block": true,
        "map_blocks": []
      }
    ],
    "meta": {
      "total_coordinates": 71424,
      "total_in_block": 3512,
      "total_out_block": 67912,
      "filtered_count": 4045,
      "filtered_in_block": 174,
      "filtered_out_block": 3871
    },
    "pagination": {
      "current_page": 1,
      "per_page": 5000,
      "total_items": 4045,
      "total_pages": 1,
      "has_next": false,
      "has_prev": false
    }
  }
  ```

### 19.2 Endpoint 2 — `GET /internal/map-data/dynamic-layer/{layerCode}` (`InternalMapDataProviderController::dynamicLayerData`)

- **Tujuan:** Mengembalikan GeoJSON `FeatureCollection` untuk layer geospasial OPD yang diaktifkan di `/kependudukan`.
- **Parameter Request:** `kecamatan` (opsional), `kelurahan` (opsional), `limit` (default `3000`, maks `5000`).
- **Kontrak Response JSON:**
  ```json
  {
    "success": true,
    "data": {
      "type": "FeatureCollection",
      "meta": {
        "layer_code": "layer_pupr_pbg_direct",
        "layer_name": "Titik Proyek Bangunan PBG SIP AMAN (PUPR)",
        "opd_name": "Dinas Pekerjaan Umum dan Penataan Ruang",
        "dataset_name": "PBG SIP AMAN",
        "location_context": "dataset_direct_coordinate",
        "location_disclaimer": "📍 Titik Lokasi Fisik Proyek Bangunan Langsung dari Data Dinas PUPR",
        "color_hex": "#f59e0b",
        "feature_count": 757,
        "total_dataset_records": 22941
      },
      "features": [
        {
          "type": "Feature",
          "geometry": { "type": "Point", "coordinates": [101.374667, 0.470667] },
          "properties": {
            "record_id": 19402,
            "layer_code": "layer_pupr_pbg_direct",
            "location_context": "dataset_direct_coordinate",
            "location_disclaimer": "📍 Titik Lokasi Fisik Proyek Bangunan Langsung dari Data Dinas PUPR",
            "nomor_registrasi": "PBG-147108-...",
            "fungsi_bangunan": "Fungsi Hunian",
            "status_permohonan": "SK PBG Terbit",
            "nilai_retribusi_rp": "4850000",
            "kecamatan": "Tampan",
            "kelurahan": "Tuah Karya"
          }
        }
      ]
    }
  }
  ```

---

## 20. Database and Query Design

### 20.1 Prinsip Perlindungan Schema & Data Existing
1. **Tidak diperlukan migrasi destruktif atau perubahan struktur tabel sumber (`opd_dataset_records`, `opd_person_matches`, `persons`, `kks`, `kk_anggotas`, `form_answers`, `map_blocks`).**
2. Delapan tabel metadata analitik (`analytics_relationships`, `analytics_indicators`, `analytics_visualizations`, `analytics_dashboards`, `analytics_dashboard_widgets`, `analytics_map_layers`, `analytics_map_filters`, `analytics_ai_insights`, `analytics_execution_logs`) yang telah dibuat pada migrasi `2026_11_22_000010_create_executive_analytics_tables.php` sudah mencakup seluruh kebutuhan penyimpanan konfigurasi.

### 20.2 Desain Query SQL Standar untuk Filter PBB (`PBB Lunas`, `PBB Belum Lunas`, `Terdata NOP`) — Inclusive Per-NOP Rule

Agar query `bapenda_pbb_status` bekerja secara instan (**< 150 ms**) dan **100% akurat tanpa bergantung pada apakah `integrasi_opd_search_index` sudah terisi atau belum**, gunakan subquery berbasis `opd_person_matches` + `opd_dataset_records` (`dataset_id = 2`) dengan aturan **Inclusive Per-NOP Rule**:

```sql
-- A. Filter PBB BELUM LUNAS (Rumah survei yang memiliki >= 1 NOP berstatus Belum Bayar / Kurang Bayar)
-- Hasil Aktual Database: 4.045 form_answers (174 in-block, 3.871 out-of-block)
EXISTS (
    SELECT 1
    FROM kk_anggotas kka
    JOIN opd_person_matches opm
      ON opm.person_id = kka.person_id
     AND opm.dataset_id = 2
     AND opm.match_status = 'matched'
     AND opm.is_active = true
    JOIN opd_dataset_records odr
      ON odr.id = opm.record_id
     AND odr.deleted_at IS NULL
    CROSS JOIN LATERAL jsonb_array_elements(
        CASE
            WHEN jsonb_typeof(odr.mapped_payload #> '{response_payload,data}') = 'array'
            THEN odr.mapped_payload #> '{response_payload,data}'
            ELSE '[]'::jsonb
        END
    ) AS nop_elem
    WHERE kka.form_answer_id = fa.id
      AND kka.deleted_at IS NULL
      AND LOWER(COALESCE(nop_elem->>'status_sekarang', '')) IN ('belum bayar', 'kurang bayar', 'belum lunas', 'tunggak')
)

-- B. Filter PBB LUNAS (Rumah survei yang memiliki >= 1 NOP berstatus Lunas — Aturan Inklusif)
-- Hasil Aktual Database: 5.272 form_answers (255 in-block, 5.017 out-of-block)
EXISTS (
    SELECT 1
    FROM kk_anggotas kka
    JOIN opd_person_matches opm
      ON opm.person_id = kka.person_id
     AND opm.dataset_id = 2
     AND opm.match_status = 'matched'
     AND opm.is_active = true
    JOIN opd_dataset_records odr
      ON odr.id = opm.record_id
     AND odr.deleted_at IS NULL
    CROSS JOIN LATERAL jsonb_array_elements(
        CASE
            WHEN jsonb_typeof(odr.mapped_payload #> '{response_payload,data}') = 'array'
            THEN odr.mapped_payload #> '{response_payload,data}'
            ELSE '[]'::jsonb
        END
    ) AS nop_elem
    WHERE kka.form_answer_id = fa.id
      AND kka.deleted_at IS NULL
      AND LOWER(COALESCE(nop_elem->>'status_sekarang', '')) = 'lunas'
)
```

### 20.3 Perbaikan Sinkronisasi `integrasi_opd_search_index` (`OpdFilterIndexerService`)

Selain query langsung di atas, `OpdFilterIndexerService` dan `ReindexOpdSearchCommand` wajib diperbaiki agar:
1. Mendukung struktur `opd_dataset_records` (`opd_person_matches.person_id = kk_anggotas.person_id` selain pencocokan teks `kk_anggotas.nik = nik`), karena `opd_person_matches` menggunakan blind index (`extracted_nik_hash`) yang jauh lebih cepat dan sudah terindeks.
2. Menyimpan facet `pbb_status` (`'Lunas'` atau `'Belum Bayar'`), `has_tunggakan` (`'true'` atau `'false'`, `numeric_value = total_tunggakan`), dan `total_nop` ke `integrasi_opd_search_index` sehingga lookup facet per batch `form_answer_id` di `InternalMapDataProviderController::listKoordinat()` berjalan dalam **< 15 ms**.

---

## 21. Security & Privacy Protection

1. **Zero Data Mutation & Password Safety:**
   - Seluruh layanan analitik (`DatasetProfilerService`, `AnalyticsQueryEngine`, `DynamicMapAnalyticsService`, `AnalyticsZeroResultDiagnosticService`) hanya menjalankan query `SELECT` (read-only) terhadap tabel sumber.
   - Dilarang keras mengubah password akun, menghapus data warga, atau mengubah data hasil survei/OPD.
2. **Backend-Enforced RBAC & Regional Scoping:**
   - `/analytics/studio` wajib memverifikasi `hasRole('SUPER-ADMIN')` pada route middleware (`role.superadmin`), `mount()`, dan setiap public action Livewire.
   - `/executive-intelligence` wajib memverifikasi `hasAnyRole(['SUPER-ADMIN', 'WALIKOTA', 'ADMIN', 'ADMIN-KECAMATAN', 'ADMIN-KELURAHAN'])` dan mengunci filter wilayah secara paksa di sisi backend bagi `ADMIN-KECAMATAN` (`user->kecamatan_id`) dan `ADMIN-KELURAHAN` (`user->kelurahan_id`).
3. **Proteksi Dataset `top_secret` (DP3A) & PII Masking:**
   - Dataset dengan `sensitivity_level = 'top_secret'` atau `allow_gis_indexing = false` diblokir otomatis di backend dari pembuatan layer peta, filter peta, maupun pengiriman ke AI.
   - Seluruh tampilan sampel record sumber pada Drill-Down Executive Intelligence wajib menyamarkan NIK (`1471********0021`), nama belakang, dan nomor telepon (`0812****7890`).

---

## 22. Performance & Geospatial Optimization

1. **Server-Side Filtering & Aggregation:**
   - Dilarang memuat `41.815` record OPD atau `173.188` warga ke browser untuk difilter dengan JavaScript.
   - Seluruh agregasi KPI, grafik, dan matriks wilayah dieksekusi di PostgreSQL menggunakan indeks yang sudah ada (`opd_dataset_records(dataset_id)`, GIN index pada `mapped_payload`, `opd_person_matches(dataset_id, person_id, match_status)`, `kk_anggotas(form_answer_id, person_id)`).
2. **Lightweight ID-Set Transfer untuk Filter Peta (`/kependudukan`):**
   - Karena `/kependudukan` sudah memuat geometri koordinat survei ke `allKoordinatFeatures` (dengan cache IndexedDB), ketika pengguna mengaktifkan Quick Filter PBB atau Cross-OPD Filter, endpoint backend mendukung mode ringan (`?ids_only=1` atau paginasi `per_page=5000`) yang mengembalikan daftar `survey_id` dan `map_block_id` beserta atribut ringkas PBB (`bapenda_pbb_status`, `bapenda_total_tunggakan`, `bapenda_total_nop`), sehingga waktu respons filter peta terjaga di bawah **300 ms** tanpa membebani memori browser.

---

## 23. Acceptance Criteria (22 Items)

Setiap item di bawah ini adalah syarat kelulusan wajib implementasi:

| No | Acceptance Criteria | Metode Verifikasi & Target Hasil |
|---:|---|---|
| 1 | **Analytics Studio memiliki UI yang lebih sederhana dan intuitif** | Workspace disederhanakan menjadi 4 tab bersih; Indicator Builder menggunakan Wizard 10 Langkah (*progressive disclosure*) dengan Select2 ber-pencarian aktif. |
| 2 | **Executive Intelligence memiliki UI yang lebih menarik dan mudah dipahami** | Mengikuti hierarki `Executive Overview → Consolidated KPI Card → Analisis Wilayah → Insight → Drill-Down Modal` tanpa kerumunan kartu kecil. |
| 3 | **UI mengikuti pola referensi Total Data Warga** | Menggunakan pola `.tw-executive-card`, `.tw-card-accent-strip`, `.tw-hero-number` (`2.25rem–2.5rem`), `.tw-pillar-card`, `.tw-metric-row`, `.tw-ratio-track`, dan `.tw-footer-bar` dengan dukungan penuh Light & 5 Quad-Ancestor Dark Mode. |
| 4 | **KPI tidak menggunakan angka statis atau dummy** | 100% angka KPI dihitung secara dinamis oleh `AnalyticsQueryEngine` / `SummaryWargaList` dari database PostgreSQL aktual. |
| 5 | **KPI memiliki sumber data yang jelas** | Setiap kartu KPI menampilkan badge OPD pemilik, nama dataset sumber, jumlah populasi dasar (`Basis: X.XXX data`), dan timestamp sinkronisasi terakhir. |
| 6 | **Statistik dapat diklik untuk melihat data (`Lihat Data`)** | Klik sub-metrik pada Total Data Warga memfilter `TableWargaList` dengan jumlah record yang persis sama; klik `Lihat Data` pada KPI Executive Intelligence membuka Drill-Down Modal berpaginasi atau mengarahkan ke tabel sumber terfilter. |
| 7 | **Statistik dapat diarahkan ke peta dengan filter aktif (`Lihat di Peta`)** | Klik `Lihat di Peta` membuka `/kependudukan` dengan query parameter filter/layer aktif (`status_pbb`, `opd_filter`, `opd_layer`, `kecamatan`, `status_warga`) yang langsung diterapkan secara otomatis oleh peta. |
| 8 | **Quick filter `PBB Lunas` berfungsi** | Klik `PBB Lunas` di `/kependudukan` mengembalikan dan menampilkan **4.286 rumah survei** wajib pajak yang seluruh NOP-nya berstatus `Lunas`. |
| 9 | **Quick filter `PBB Belum Lunas` berfungsi** | Klik `PBB Belum Lunas` di `/kependudukan` mengembalikan dan menampilkan **4.045 rumah survei** wajib pajak yang memiliki $\ge 1$ NOP berstatus `Belum Bayar` / `Kurang Bayar`. |
| 10 | **Pencarian PBB tidak bergantung pada keberadaan polygon block** | Query backend maupun filter JS untuk PBB tidak membuang titik yang tidak memiliki `form_answer_blocks`. |
| 11 | **Survey tanpa block tetap dapat ditemukan** | Rumah survei wajib pajak yang tidak memiliki entri di `form_answer_blocks` (`7.951` rumah) tetap ditemukan dan dirender di peta. |
| 12 | **Survey di luar block tetap dapat ditemukan** | Rumah survei dengan `out_of_block = true` (`4.080` Lunas + `3.871` Belum Lunas) tetap tampil sebagai marker hijau/merah di peta dan kamera tetap melakukan auto-zoom ke titik-titik tersebut. |
| 13 | **Survey di dalam block tetap dapat ditemukan** | Rumah survei di dalam block (`206` Lunas + `174` Belum Lunas) tetap tampil baik titik markernya maupun warna overlay hijau/merah pada polygon block-nya. |
| 14 | **Filter gabungan lintas OPD menggunakan relasi yang valid** | Kombinasi `AND` / `OR` lintas dataset di `/kependudukan` dieksekusi melalui `kk_anggotas.person_id = opd_person_matches.person_id` → `opd_dataset_records.id` dan langsung memperbarui titik di MapLibre GL JS (contoh: `UMKM Binaan AND PBB Belum Lunas` = `258` rumah). |
| 15 | **Layer geospasial OPD menggunakan konteks lokasi yang benar** | Layer koordinat fisik (`#28 PUPR PBG`: `757` titik; `#2 Bapenda NOP`: `2.275` titik) dirender terpisah dari titik rumah warga (`survey_building_point`) dan selalu menampilkan `location_disclaimer` di sidebar & popup peta. |
| 16 | **Filter tidak menghasilkan `0` akibat query atau join yang salah** | Seluruh filter bawaan (`PBB Lunas`, `PBB Belum Lunas`, `Terdata NOP`, `UMKM Binaan`, `Pencari Kerja AK-1`, `PKL Pasar`, `PBG PUPR`) terverifikasi mengembalikan jumlah record aktual $> 0$. |
| 17 | **Error query atau hasil `0` dapat didiagnosis** | Preview di Analytics Studio dilengkapi `AnalyticsZeroResultDiagnosticService` yang menjelaskan tahapan mana yang menyebabkan hasil `0` beserta saran nilai yang tersedia di database. |
| 18 | **Loading state mencerminkan proses aktual** | SweetAlert di `/kependudukan` dan `wire:loading` di Livewire terikat langsung pada siklus request backend aktual dan menampilkan error nyata jika request gagal. |
| 19 | **Seluruh fitur existing peta tetap dipertahankan** | 10 kategori filter existing, Omni-Search, Spiderfy, Edit Lokasi, Verifikasi, dan Tabel Survei Bawah di `/kependudukan` tetap berfungsi 100%. |
| 20 | **Tidak ada perubahan data sumber selama audit & implementasi** | 0 mutasi pada `persons`, `kks`, `kk_anggotas`, `form_answers`, `opd_dataset_records`, maupun `users.password`. |
| 21 | **Seluruh rekomendasi implementasi terdokumentasi** | Terdokumentasi lengkap pada `docs/modules/executive-intelligence/PRD.md` dan dokumen pendukung modul. |
| 22 | **Tersedia regression test untuk fitur yang diperbaiki** | Feature test PHPUnit menggunakan `DatabaseTransactions` memverifikasi PBB Lunas (`4.286`), PBB Belum Lunas (`4.045`), in-block vs out-of-block, Cross-OPD filter (`AND`/`OR`), Dynamic Layer GeoJSON, Zero-Result Diagnostics, dan Drilldown Contract. |

### 23.1 Matriks 20 Acceptance Criteria Refinement v2.2 (Bagian 12 Addendum Prompt)

| No | Acceptance Criteria Refinement v2.2 | Target Verifikasi & Mekanisme Pemenuhan |
|---:|---|---|
| **R-01** | Konsep Survey Table dan Person / NIK Table dibedakan dengan jelas | Survey cards membuka `survey_table_profile` (`form_answers`), Person cards membuka `person_nik_table_profile` (`kk_anggotas`). |
| **R-02** | Keduanya menggunakan satu universal table engine | `UniversalDynamicDataTableModal` + `UniversalTableQueryService` memilih adapter berdasarkan `profile_type`. |
| **R-03** | Setiap fungsi `Lihat Data` memiliki konfigurasi sendiri | Tabel `analytics_drilldown_configs` menyimpan konfigurasi unik berdasarkan `drilldown_key` (`survey.*`, `person.*`, `indicator.*`). |
| **R-04** | Kolom dapat dipilih secara dinamis | Editor Konfigurasi Tampilan Data memuat checkbox kolom dari metadata aktual tabel/MV/dataset secara dinamis. |
| **R-05** | Field yang tersedia berasal dari metadata aktual | `SurveyDataTableAdapter`, `PopulationMasterAdapter`, dan `DatasetProfilerService` mengintrospeksi kolom aktual PostgreSQL. |
| **R-06** | Perubahan kolom tidak mengubah filter indikator | `columns_config` tersimpan terpisah dari `default_filters` & `filter_rules` sehingga mengubah kolom tidak mengubah jumlah/angka KPI. |
| **R-07** | Summary & Executive Intelligence memakai konfigurasi sama jika key sama | Kedua halaman memanggil `drilldown_key` identik (misal `person.total`, `survey.total.all`) dari `analytics_drilldown_configs`. |
| **R-08** | Data survey menampilkan kolom sesuai referensi Daftar Data Survey | 8 kolom kanonik (*Foto Bangunan, Tanggal Pendataan, ID Survey & ID Blok, Jenis Bangunan, Jumlah Penghuni, Wilayah, Koordinat, Status Survey*) + konteks spesifik. |
| **R-09** | Data perorangan menampilkan atribut berdasarkan konfigurasi | Klik *Laki-laki*, *Agama*, *Usia*, *Warga PKU* merender kolom sesuai `columns_config` milik masing-masing `drilldown_key`. |
| **R-10** | CRUD indikator benar-benar persisten | Simpan/edit/hapus tersimpan di `analytics_indicators` dan bertahan lintas refresh halaman. |
| **R-11** | CRUD visualisasi benar-benar persisten | Simpan/edit/hapus tersimpan di `analytics_visualizations` (`SoftDeletes`). |
| **R-12** | CRUD layout dashboard benar-benar persisten | Tambah/reorder/resize/toggle/hapus widget tersimpan di `analytics_dashboard_widgets` (`SoftDeletes`). |
| **R-13** | Penghapusan tidak muncul kembali setelah refresh | `catalog_seeded_at` mencegah `AnalyticsDefaultCatalogSeederService::ensureInitialized()` menghidupkan kembali data yang dihapus. |
| **R-14** | Executive Intelligence memakai konfigurasi yang sama dengan Analytics Studio | `ExecutiveIntelligenceDashboard::render()` membaca KPI & Grafik langsung dari `analytics_dashboard_widgets` + flush cache saat mutasi Studio. |
| **R-15** | Fungsi tiga tab dijelaskan pada UI | Stepper visual + Onboarding Info Card di tiap tab (`Indikator → Visualisasi → Layout Dashboard → Executive Intelligence`). |
| **R-16** | Galeri visualisasi menyediakan Preview | Kartu Galeri pada Tab 2 dilengkapi tombol **Preview** yang membuka Preview Modal. |
| **R-17** | Preview menggunakan konfigurasi visualisasi aktual | Modal Preview mengeksekusi `AnalyticsQueryEngine::executeVisualization()` dengan ApexCharts nyata (bukan dummy) atau empty state terjelaskan. |
| **R-18** | Visualisasi dapat ditambahkan ke Layout Dashboard | Tombol **Tambahkan ke Dashboard** menyisipkan widget ke `analytics_dashboard_widgets` dengan perlindungan anti-duplikat. |
| **R-19** | Widget yang sudah disimpan benar-benar tampil di Executive Intelligence | Section `$renderedCharts` di `executive-intelligence-dashboard.blade.php` merender seluruh widget grafik `is_visible = true` sesuai `grid_col_span`. |
| **R-20** | Seluruh proses memiliki test yang dapat dijalankan | 6 grup test otomatis PHPUnit (`DatabaseTransactions`) memverifikasi seluruh skenario end-to-end. |

---

## 24. Testing Strategy & Rencana Pengujian Wajib v2.2

1. **Prinsip Keamanan Database Saat Testing (Mandatory Rule):**
   - Seluruh test **WAJIB** menggunakan `Illuminate\Foundation\Testing\DatabaseTransactions` dan membuat akun uji via `User::factory()->create()` dengan role terkait.
   - **DILARANG KERAS** mengubah, mereset, atau menimpa password akun user/admin yang sudah ada di database.
2. **Skenario Pengujian Otomatis Eksisting (`tests/Feature/ExecutiveIntelligenceAnalyticsTest.php` & `UniversalDynamicDataTableTest.php`):**
   - **Test 1–5 Eksisting (P0–P5):** PBB Quick Filter Accuracy (`5.272` / `4.045`), Cross-OPD Filter (`AND`/`OR`), Dynamic Geospatial Layer (`757` PBG), SummaryWargaList vs TableWargaList Consistency, Zero-Result Diagnostics, PII Masking Role-Based + Mode Presentasi, Background Export `ScheduledTaskLog`.
3. **6 Skenario Pengujian Wajib Refinement v2.2 (Bagian 10 Prompt):**
   - **Test R1 — Survey Data Table Profile & Filter Consistency (`survey.*`):** Klik `Data Diajukan`, `Terverifikasi Kelurahan`, `Terverifikasi Kecamatan`, `Data Ditolak`, `NOP Terdata/Belum`, `IMB Terdata/Belum`, `Layak/Tidak Layak Huni`, serta `Anomali Survey` → pastikan profil = `survey_table_profile`, 8 kolom kanonik *Daftar Data Survey* tampil, angka/record cocok dengan filter, ubah kolom → simpan → refresh → konfigurasi bertahan.
   - **Test R2 — Person / NIK Table Profile (`person.*`):** Uji `person.total`, `person.gender.male`, `person.gender.female`, `person.region.pekanbaru`, `person.region.non_pekanbaru`, `person.religion`, dan `person.age_group` → pastikan profil = `person_nik_table_profile`, grain = 1 individu unik, dan filter/kolom tepat.
   - **Test R3 — Konfigurasi Kolom Independen per `drilldown_key`:** Tambah/hapus kolom, ubah label, urutan, format, masking pada `survey.total.submitted` → simpan → refresh → konfigurasi bertahan, sedangkan `survey.total.rejected` dan `person.gender.male` **tidak ikut berubah**.
   - **Test R4 — Analytics Studio CRUD Persistence & Anti-Resurrection:** Buat indikator → simpan → refresh → ada; hapus indikator (dengan cek dependensi) → refresh → panggil `ensureInitialized()` lagi → indikator tetap terhapus (**tidak hidup kembali**). Ulangi untuk visualisasi & widget layout.
   - **Test R5 — Sinkronisasi End-to-End Analytics Studio → Executive Intelligence:** Hapus/sembunyikan KPI → KPI hilang dari `/executive-intelligence`; tambah KPI/visualisasi → tampil di `/executive-intelligence`; ubah `sort_order`/`grid_col_span` → layout dashboard mengikuti konfigurasi terbaru.
   - **Test R6 — Galeri Visualisasi Preview & Add to Dashboard:** Klik Preview → modal grafik terbuka dengan angka query aktual; tutup modal → klik *Tambahkan ke Dashboard* → masuk ke `analytics_dashboard_widgets` (tanpa duplikasi jika diklik 2x) → tampil di `/executive-intelligence`.

---

## 25. Implementation Roadmap (`P0` → `P6`)

Implementasi mengikuti urutan prioritas berikut:

```mermaid
flowchart LR
    P0["P0 — Perbaikan Query PBB & Map JS\n(SELESAI)"]
    P1["P1–P4 — Hero Card, Studio UI & Peta OPD\n(SELESAI)"]
    P5["P5 — Universal Dynamic Data Table Modal\n& Background Export (SELESAI)"]
    P6["P6 — Refinement v2.2:\nSurvey vs Person Profile, drilldown_key Config,\nStudio Persistence Fix & Viz Preview Modal"]

    P0 --> P1 --> P5 --> P6
```

### Rincian Deliverables per Prioritas:

- **P0 — Bug Kritis & Fitur Peta yang Tidak Berfungsi:**
  1. Perbaiki query `bapenda_pbb_status` (`lunas`, `belum_lunas`, `terdata_nop`) di `InternalMapDataProviderController::listKoordinat()` dan `SurveyController::listDataWargaPkuKoordinat()` agar membaca langsung dari `opd_person_matches` + `opd_dataset_records` (`dataset_id = 2`) dengan aturan **Strict Multi-NOP Aggregation** tanpa ketergantungan pada `form_answer_blocks`.
  2. Isi nilai aktual `bapenda_pbb_status`, `bapenda_has_tunggakan`, `bapenda_total_tunggakan`, dan `bapenda_total_nop` pada response `InternalMapDataProviderController::listKoordinat()`.
  3. Perbaiki `surveyor-map-scripts.blade.php` agar:
     - `fitToFilteredFeatures()` menghitung bounding box dari `filteredKoor` **dan** `filteredPoly` (sehingga `7.951` rumah wajib pajak di luar block tetap ter-zoom dan tampil penuh).
     - `dynamic_opd_filters` & `dynamic_opd_logic` dikirim ke backend `/internal/map-data/koordinat/list` dan memfilter titik koordinat serta polygon block di MapLibre.
     - Event `kependudukan-dynamic-opd-layer-toggled` dan deep-link `?opd_layer=...&opd_filter=...&status_pbb=...` memuat dan merender GeoJSON layer dari `/internal/map-data/dynamic-layer/{layerCode}` di MapLibre GL JS lengkap dengan popup ber-disclaimer lokasi.
- **P1 — Perbaikan Konsep Data, Filter & Kontrak Interaksi (`AnalyticsDrilldownContract`):**
  1. Samakan logika filter `f_status_kematian` (`Hidup`) dan `f_is_nik_temporary` (`NIK Resmi`) antara `SummaryWargaList.php` dan `TableWargaList.php` (`orWhereNull`) agar jumlah record 100% identik.
  2. Tambahkan dukungan URL query parameters (`?f_status_warga=...&f_jenis_kelamin=...&f_kecamatan=...`) pada `/data/warga/all/list` serta tombol **`Lihat Data`** dan **`Lihat di Peta`** pada komponen **Total Data Warga — Terkonsolidasi**.
  3. Implementasikan `AnalyticsDrilldownContract` yang menghubungkan setiap kartu KPI dan grafik di `/executive-intelligence` ke aksi **`Lihat Data`** dan **`Lihat di Peta`**.
- **P2 — Redesign UI/UX Executive Intelligence & Analytics Studio:**
  1. Redesign `/executive-intelligence` menggunakan pola visual **Total Data Warga — Terkonsolidasi** (`.tw-executive-card`, Consolidated Hero Card, Pillar Sub-Cards, Dual/Multi Ratio Bars, Action Footer `Lihat Data` & `Lihat di Peta`, Select2 Global Filter Kecamatan/Kelurahan/Periode, dan Executive Drill-Down Modal berpaginasi).
  2. Redesign `/analytics/studio` menjadi 4 workspace bersih dengan **10-Step Progressive Disclosure Visual Indicator Wizard**, auto-unnest JSON array, Select2 dengan pencarian aktif, dan **`AnalyticsZeroResultDiagnosticService`**.
- **P3 — Dynamic Dashboard Composer & Cross-OPD Filter Builder:**
  1. Lengkapi Dashboard Composer di Analytics Studio (Tambah/Hapus/Reorder/Resize/Role Widget) dan ubah `buildRegionalComparisonMatrix()` menjadi dinamis berbasis indikator aktif.
  2. Tambahkan live match counter pada Cross-OPD Filter Builder di sidebar `/kependudukan`.
- **P4 — Optimasi Performa & Automated Regression Suite:**
  1. Perbarui `OpdFilterIndexerService` agar menyinkronkan `integrasi_opd_search_index` dari `opd_dataset_records` + `opd_person_matches` secara batch.
  2. Lengkapi dan jalankan seluruh regression test untuk 22 Acceptance Criteria di `tests/Feature/ExecutiveIntelligenceAnalyticsTest.php`.

---

## 26. Risk Analysis

| No | Risiko Teknis / Produk | Tingkat Risiko | Mitigasi dalam Desain PRD v2.0 |
|---:|---|---|---|
| 1 | **Inflasi Angka Akibat Satu NIK Memiliki Banyak NOP atau Banyak Anggota KK (`1-to-Many Join Inflation`)** | **Tinggi** | Seluruh filter rumah survei (`form_answers`) wajib menggunakan klausa `WHERE EXISTS (...)` (bukan `INNER JOIN`), dan penghitungan orang wajib menggunakan `COUNT(DISTINCT kka.person_id)` atau `COUNT(DISTINCT r.extracted_nik_hash)`. |
| 2 | **Salah Tafsir Lokasi Rumah Warga sebagai Lokasi Objek Pajak / Lokasi Kios Pasar** | **Tinggi** | Wajib memisahkan `location_context` (`survey_building_point` vs `dataset_direct_coordinate`) dan menampilkan banner `location_disclaimer` di sidebar, legend, dan popup MapLibre GL JS. |
| 3 | **Anomali Kualitas Data Excel OPD (Column Shift & Variasi Nama Kecamatan Pra-Pemekaran)** | **Sedang** | `AnalyticsRuleCompiler` menggunakan *Safe Numeric Regex Guard* (`~ '^-?[0-9]+(\.[0-9]+)?$'`) sebelum casting `::numeric`, serta normalisasi dimensi `UPPER(TRIM(...))` dan penandaan kecamatan historis (`TAMPAN`, `RUMBAI PESISIR`). |
| 4 | **Beban Memori Browser pada Peta `/kependudukan` (`71.424` titik survei)** | **Sedang** | Gunakan pengiriman himpunan ID terfilter (`matchingSurveyIds` + metadata PBB) dari backend yang di-intersect dengan `allKoordinatFeatures` yang sudah di-cache di IndexedDB browser, serta batasi GeoJSON dynamic layer maksimal `3.000–5.000` fitur per request. |

---

## 27. Mermaid Architecture & Flow Diagrams

### 27.1 Alur Eksekusi PBB Quick Filter & Cross-OPD Filter pada `/kependudukan` (Block-Decoupled)

```mermaid
sequenceDiagram
    actor User as Wali Kota / Admin
    participant Sidebar as KependudukanFilterSidebar (Alpine + Livewire)
    participant MapJS as surveyor-map-scripts.blade.php (MapLibre GL JS)
    participant API as InternalMapDataProviderController::listKoordinat
    participant DB as PostgreSQL (opd_person_matches + opd_dataset_records)

    User->>Sidebar: Klik Quick Filter "PBB Belum Lunas" (atau Centang Cross-OPD Filter)
    Sidebar->>MapJS: Dispatch Event (filter-pbb-rekap / kependudukan-filter-changed)
    MapJS->>MapJS: Tampilkan SweetAlert Loading Aktual
    MapJS->>API: GET /internal/map-data/koordinat/list?bapenda_pbb_status=belum_lunas
    API->>DB: Query form_answers WHERE EXISTS (kk_anggotas -> opd_person_matches -> opd_dataset_records dataset_id=2)\n[Strict Multi-NOP Rule & TANPA syarat form_answer_blocks!]
    DB-->>API: Return 4.045 Rumah Survei (174 In-Block + 3.871 Out-of-Block) + Metadata Tunggakan & NOP
    API-->>MapJS: JSON Response (surveyIds, blockIds, pbbMetadata, meta counts)
    MapJS->>MapJS: Tutup SweetAlert Loading
    MapJS->>MapJS: Filter SOURCE_KOORDINAT (Tampilkan seluruh 4.045 titik marker merah: in-block & out-of-block)
    MapJS->>MapJS: Filter SOURCE_POLYGON (Warnai merah 174 polygon block yang memiliki titik terkait)
    MapJS->>MapJS: fitToFilteredFeatures(filteredKoor + filteredPoly) & Update Telemetry + Toast
```

### 27.2 Alur Unified `AnalyticsDrilldownContract` (`Lihat Data` & `Lihat di Peta`)

```mermaid
flowchart TB
    subgraph CARDS["Komponen Analitik Sumber"]
        TDW["Total Data Warga — Terkonsolidasi\n(/data/warga/all/list)"]
        EXEC["Executive Intelligence KPI & Charts\n(/executive-intelligence)"]
        SUM["Summary Data Warga MV\n(/data/survey/data-warga-pku/summary/mv)"]
    end

    CONTRACT["AnalyticsDrilldownContract\n(Standardized Filter & Lineage Payload)"]

    subgraph ACTIONS["Dua Aksi Eksplorasi Wajib"]
        DATA["Aksi 1: LIHAT DATA\n• Buka Executive Drill-Down Modal (Paginated Server-Side)\n• Atau Redirect ke /data/warga/all/list?f_...=...\n• Jumlah record 100% konsisten dengan angka KPI"]
        MAP["Aksi 2: LIHAT DI PETA\n• Redirect ke /kependudukan?status_pbb=...&opd_filter=...&opd_layer=...&kecamatan=...\n• Auto-apply filter/layer saat peta siap\n• Auto-zoom kamera ke fitur terfilter & tampilkan disclaimer lokasi"]
    end

    TDW & EXEC & SUM --> CONTRACT
    CONTRACT --> DATA & MAP
```

### 27.3 Arsitektur Hubungan Indikator, Visualisasi, Layout Dashboard & Single Source of Truth

```mermaid
flowchart LR
    T1["Tab 1: Indicator Wizard\n(analytics_indicators\nFilter, Rumus, Dimensi, drilldown_key)"]
    T2["Tab 2: Grafik & Visualisasi\n(analytics_visualizations\nGaleri + Live Preview Modal + Tambah ke Dashboard)"]
    T3["Tab 3: Layout Dashboard\n(analytics_dashboard_widgets\nUrutan, Grid Col-3..12, Visibilitas)"]
    EXEC["Executive Intelligence\n(/executive-intelligence)\nRender 100% dari analytics_dashboard_widgets"]

    T1 -->|indicator_id| T2
    T1 -->|widget_type = kpi_card| T3
    T2 -->|widget_type = visualization| T3
    T3 -->|Single Source of Truth + Cache Flush| EXEC
```

### 27.4 Siklus Persistensi Data & Pencegahan Resurrection Saat Penghapusan

```mermaid
flowchart TD
    DEL["SUPER-ADMIN Klik Hapus Indikator / Grafik / Widget"] --> DEP["Cek Dependensi\n(Grafik & Widget Dashboard terkait)"]
    DEP -->|Tampilkan Modal Konfirmasi| CHOICE{Lanjutkan Hapus?}
    CHOICE -->|Batalkan| CANCEL["Tidak Ada Perubahan"]
    CHOICE -->|Ya, Hapus Permanen/Arsip| SOFT["SoftDelete Baris + Nonaktifkan Widget Terkait\n+ Flush Cache analytics:exec:*"]
    SOFT --> REFRESH["Refresh Halaman Studio / Executive Intelligence"]
    REFRESH --> LOCK{"Cek analytics_dashboards.catalog_seeded_at"}
    LOCK -->|Sudah Terisi| STAY["Seeder Dilewati (Item Tetap Terhapus & Tidak Muncul Kembali)"]
```

### 27.5 Alur Konfigurasi Kolom Dinamis & Integrasi Summary MV + Executive Intelligence

```mermaid
flowchart TB
    ADMIN["SUPER-ADMIN: Konfigurasi Tampilan Data\n(Pilih drilldown_key -> Centang Kolom -> Preview Live -> Simpan)"]
    DBCONF[("analytics_drilldown_configs\ncolumns_config terpisah dari default_filters")]
    SUM["Summary Data Warga MV\n(/data/survey/data-warga-pku/summary/mv)"]
    EXEC["Executive Intelligence\n(/executive-intelligence)\nKPI Cards + Klik Elemen Grafik"]
    ENGINE["Universal Dynamic Data Table Modal\n(1 Engine: Survey Profile / Person Profile / OPD Profile)"]

    ADMIN --> DBCONF
    SUM -->|drilldown_key: survey.* atau person.*| DBCONF
    EXEC -->|Shared drilldown_key + optional clicked_category_filter| DBCONF
    DBCONF --> ENGINE
```

---

## 28. UI Wireframes

### 28.1 Wireframe Redesign Executive Intelligence (`/executive-intelligence`) — Pola "Total Data Warga — Terkonsolidasi"

```text
+----------------------------------------------------------------------------------------------------------+
| [3.5px Top Gradient Accent Strip: Blue -> Indigo -> Pink -> Emerald]                                     |
| +------------------------------------------------------------------------------------------------------+ |
| | [Icon] EXECUTIVE INTELLIGENCE WALI KOTA PEKANBARU   (* LIVE TERKONSOLIDASI)                          | |
| |        Sistem pendukung keputusan lintas OPD berbasis data kependudukan & sektoral terintegrasi      | |
| |                                                                                                      | |
| | Filter Wilayah: [Select2: Semua Kecamatan v] [Select2: Semua Kelurahan v] [Periode: 2026 v] [Refresh]| |
| | Freshness: [Bapenda: 15.636 NOP] [PUPR: 22.941 PBG] [Dinkop: 8.493 UMKM] [Disnaker: 484 Pencaker]    | |
| +------------------------------------------------------------------------------------------------------+ |
|                                                                                                          |
| [ < ] [Semua Sektor] [Perpajakan & PAD] [Ekonomi & UMKM] [Ketenagakerjaan] [Infrastruktur PBG] [ > ]     |
|                                                                                                          |
| +------------------------------------------------------------------------------------------------------+ |
| | [Icon] KONSOLIDASI KEPENDUDUKAN & INTEGRASI LINTAS OPD  (* TERKONSOLIDASI)          173.188 Jiwa     | |
| |        Basis data warga tersurvei & keterkaitan NIK lintas perangkat daerah         Penduduk Terdata | |
| |------------------------------------------------------------------------------------------------------| |
| | +-----------------------+ +-----------------------+ +-----------------------+ +--------------------+ | |
| | | CAKUPAN SURVEI        | | KEPATUHAN PBB BAPENDA | | EKONOMI & UMKM BINAAN | | TENAGA KERJA & PBG | | |
| | | [Rumah]  71.424 (100%)| | [WP Lunas] 4.286 (51%)| | [Total UMKM]    8.493 | | [Pencaker AK1] 484 | | |
| | | [KK]     52.805       | | [Belum]    4.045 (49%)| | [Tertaut Warga] 3.879 | | [Proyek PBG] 22.941| | |
| | | [===================] | | [==========---------] | | [=========----------] | | [===---------------] | |
| | | [Lihat Data] [Di Peta]| | [Lihat Data] [Di Peta]| | [Lihat Data] [Di Peta]| | [Lihat Data][Peta] | | |
| | +-----------------------+ +-----------------------+ +-----------------------+ +--------------------+ | |
| |------------------------------------------------------------------------------------------------------| |
| | (i) Tip Interaktif: Klik baris metrik atau tombol Lihat Data / Lihat di Peta untuk menelusuri bukti. | |
| +------------------------------------------------------------------------------------------------------+ |
|                                                                                                          |
| +---------------------------------------------------+ +------------------------------------------------+ |
| | [BAPENDA] (* PERLU PERHATIAN)                     | | [DINAS PUPR] (* STRATEGIS)                     | |
| | Total Tunggakan PBB-P2 Wajib Pajak Terdata        | | Realisasi Potensi Retribusi PBG (SIP AMAN)     | |
| | Rp 17.453.056.891                                 | | Rp 141.284.119.500                             | |
| | Akumulasi tunggakan dari 7.050 NOP Belum/Kurang   | | Nilai retribusi dari 22.941 permohonan PBG     | |
| | +-----------------------------------------------+ | | +--------------------------------------------+ | |
| | | 1. KEC. TAMPAN          Rp 4,12 M    [23,6%]  | | | | 1. FUNGSI HUNIAN      Rp 89,4 M    [63,3%] | | |
| | | 2. KEC. MARPOYAN DAMAI  Rp 3,08 M    [17,6%]  | | | | 2. FUNGSI USAHA       Rp 41,2 M    [29,1%] | | |
| | | [==========-------------------------------]   | | | | [=========================---------------] | | |
| | +-----------------------------------------------+ | | +--------------------------------------------+ | |
| | Basis: 15.636 NOP (9.225 WP)                      | | Basis: 22.941 Permohonan (757 Titik GPS)       | |
| |                    [Lihat Data]  [Lihat di Peta]  | |                 [Lihat Data]  [Lihat di Peta]  | |
| +---------------------------------------------------+ +------------------------------------------------+ |
+----------------------------------------------------------------------------------------------------------+
```

### 28.2 Wireframe Redesign Analytics Studio (`/analytics/studio`) — 10-Step Visual Indicator Wizard

```text
+----------------------------------------------------------------------------------------------------------+
| ANALYTICS STUDIO — VISUAL ANALYTICS BUILDER (SUPER-ADMIN)                    [Buka Dashboard Wali Kota]  |
|----------------------------------------------------------------------------------------------------------|
| [ < ] [1. Dataset Explorer] [2. Visual Indicator Wizard] [3. Dashboard Composer] [4. Map & Layer Studio] |
|----------------------------------------------------------------------------------------------------------|
| +---------------------------------------------------------------+ +------------------------------------+ |
| | VISUAL INDICATOR WIZARD (PROGRESSIVE DISCLOSURE)              | | LIVE PREVIEW & DIAGNOSTIK          | |
| |                                                               | |------------------------------------| |
| | [Tahap A: Sumber Data & Perhitungan] (Steps 1 - 3)            | | [BAPENDA] (* PREVIEW VALID)        | |
| |  1. Pilih Dataset : [Select2: Bapenda - Wajib Pajak & NOP v]  | | Objek Pajak PBB Belum Lunas        | |
| |  2. Pilih Field   : [Select2: Status SPPT Sekarang (NOP)  v]  | | 7.050 NOP                          | |
| |     (i) Auto-Detected Nested Array: response_payload.data[]   | | Waktu Query: 28 ms                 | |
| |  3. Cara Hitung   : (x) Hitung Jumlah (COUNT)                 | | Rumus: COUNT(nop) WHERE status IN  | |
| |                     ( ) Jumlahkan Rupiah/Angka (SUM)          | |        ('Belum Bayar','Kurang')    | |
| |                                                               | |------------------------------------| |
| | [Tahap B: Filter, Wilayah & Periode] (Steps 4 - 6)            | | Distribusi Top Wilayah:            | |
| |  4. Filter Kondisi: Logika [AND v]         [+ Tambah Kondisi] | | 1. TAMPAN          1.642 (23,3%)   | |
| |     • [Status SPPT Sekarang v] [Termasuk (IN) v]              | | 2. MARPOYAN DAMAI  1.215 (17,2%)   | |
| |       [Select2 Chips: Belum Bayar (7.024) | Kurang Bayar (26)]| | 3. PAYUNG SEKAKI     890 (12,6%)   | |
| |  5. Kelompokkan   : [Select2: Kecamatan Objek Pajak       v]  | |------------------------------------| |
| |  6. Filter Periode: [Select2: Semua Tahun / 2026          v]  | | [KOTAK DIAGNOSTIK ZERO-RESULT]     | |
| |                                                               | | (Muncul otomatis jika hasil = 0:   | |
| | [Tahap C: Visualisasi & Kontrak Interaksi] (Steps 7 - 10)     | |  - Populasi Dataset: 15.636 item   | |
| |  7. Bentuk Tampil : [Consolidated KPI Card + Ranking Bar  v]  | |  - Non-Null Field  : 15.636 item   | |
| |  8. Aksi Klik     : [x] Aktifkan "Lihat Data" (Drill-Down)    | |  - Saran nilai valid di DB:        | |
| |                     [x] Aktifkan "Lihat di Peta"              | |    'Lunas', 'Belum Bayar')         | |
| |                         Filter Peta: [PBB Belum Lunas     v]  | |                                    | |
| |  9-10. Identitas  : Nama: [Objek Pajak PBB Belum Lunas     ]  | | [Uji & Preview] [Simpan Indikator] | |
| +---------------------------------------------------------------+ +------------------------------------+ |
+----------------------------------------------------------------------------------------------------------+
```

---

## 29. Regression Checklist

Checklist wajib yang harus diverifikasi sebelum dan sesudah implementasi:

- [ ] **RC-01:** Halaman `/data/survey/data-warga-pku/summary/mv` tetap berjalan normal tanpa error, fitur Export Excel dan Refresh MV tetap berfungsi.
- [ ] **RC-02:** Halaman `/data/warga/all/list` tetap menampilkan komponen **Total Data Warga — Terkonsolidasi** dengan 4 cluster metrik, fitur Reset & Sync KK (`SUPER-ADMIN`), serta dilengkapi sinkronisasi filter 100% akurat dan tombol `Lihat Data` & `Lihat di Peta`.
- [ ] **RC-03:** Quick filter `PBB Lunas` di `/kependudukan` menampilkan **4.286** rumah survei (`206` in-block + `4.080` out-of-block) tanpa menghasilkan `0`.
- [ ] **RC-04:** Quick filter `PBB Belum Lunas` di `/kependudukan` menampilkan **4.045** rumah survei (`174` in-block + `3.871` out-of-block) tanpa menghasilkan `0`.
- [ ] **RC-05:** Rumah survei yang tidak memiliki polygon block (`out_of_block = true`) tetap muncul sebagai titik marker pada filter PBB dan kamera peta tetap melakukan auto-zoom ke sebaran titik tersebut.
- [ ] **RC-06:** Filter gabungan lintas OPD (`dynamic_opd_filters` dengan logika `AND` / `OR`) pada sidebar `/kependudukan` benar-benar memfilter titik koordinat di MapLibre GL JS sesuai query backend.
- [ ] **RC-07:** Toggle layer geospasial OPD (`dynamic_opd_layers`) pada sidebar `/kependudukan` benar-benar merender GeoJSON layer dari `/internal/map-data/dynamic-layer/{layerCode}` di MapLibre GL JS beserta popup ber-disclaimer konteks lokasi.
- [ ] **RC-08:** Deep-link URL dari tombol `Lihat di Peta` (`/kependudukan?status_pbb=...`, `/kependudukan?opd_filter=...`, `/kependudukan?opd_layer=...`, `/kependudukan?kecamatan=...`) otomatis diterapkan saat peta selesai dimuat.
- [ ] **RC-09:** Seluruh 10 kategori filter existing di `/kependudukan` (Wilayah, Blok, Verifikasi, Bangunan, Utilitas, Kependudukan, Petugas, Layer, Omni-Search, Spiderfy, Tabel Survei Bawah) tidak mengalami regresi.
- [ ] **RC-10:** Seluruh halaman dan modal baru/termodifikasi telah diverifikasi pada Light Mode dan Dark Mode (5 Quad-Ancestor Selectors: `.dark-mode`, `[data-theme="dark"]`, `[data-bs-theme="dark"]`, `html.dark-mode`, `body.dark-mode`) tanpa kebocoran warna putih.
- [ ] **RC-11:** Tidak ada perubahan pada data sumber warga/survei/OPD dan tidak ada perubahan pada password akun user/admin mana pun di database.
