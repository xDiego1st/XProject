# RENCANA IMPLEMENTASI BERBASIS PRIORITAS (P0 → P4) & 22 ACCEPTANCE CRITERIA (v2.0)
## Roadmap Eksekusi Perbaikan & Redesign Executive Intelligence, Analytics Studio, dan Dynamic OPD Map

> **Acuan Master PRD:** Lihat [PRD.md — Bagian 23, 24, 25, dan 29](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/modules/executive-intelligence/PRD.md#23-acceptance-criteria-22-items) untuk spesifikasi lengkap setiap prioritas.
> **Prinsip Utama:** Jangan memprioritaskan redesign visual di atas perbaikan query yang salah. Selesaikan bug kritis data & filter (`P0` dan `P1`) terlebih dahulu, baru lanjutkan ke redesign UI/UX (`P2`), kapabilitas dinamis lanjutan (`P3`), dan optimasi/regression test (`P4`).

---

## 1. Roadmap Implementasi Berdasarkan Prioritas (`P0` s/d `P4`)

### 🚨 Prioritas P0 — Bug Kritis & Fitur Peta yang Tidak Berfungsi
1. **Perbaikan Query Backend Filter PBB (`InternalMapDataProviderController::listKoordinat` & `SurveyController::listDataWargaPkuKoordinat`):**
   - Ganti ketergantungan tunggal pada `integrasi_opd_search_index` (yang saat ini berisi `0` baris) dengan query langsung ke `kk_anggotas` → `opd_person_matches` (`dataset_id = 2`, `match_status = 'matched'`) → `opd_dataset_records` menggunakan aturan **Inclusive Per-NOP Rule**:
     - `PBB Belum Lunas` (`belum_lunas` / `belum bayar` / `tunggak`): Rumah survei dengan $\ge 1$ NOP berstatus `Belum Bayar` / `Kurang Bayar` (**4.045 rumah**: `174` in-block, `3.871` out-of-block).
     - `PBB Lunas` (`lunas`): Rumah survei dengan $\ge 1$ NOP berstatus `Lunas` (**5.272 rumah**: `255` in-block, `5.017` out-of-block).
     - `Terdata NOP` (`terdata_nop`): Seluruh **8.331 rumah** wajib pajak Bapenda ditambah rumah survei yang memiliki `answers->'verifikasi_data_pbb'->>'nop'`.
   - **Pastikan 100% Block-Decoupled:** Jangan pernah mensyaratkan `form_answer_blocks` pada query PBB.
   - Isi atribut `bapenda_pbb_status`, `bapenda_has_tunggakan`, `bapenda_total_tunggakan`, dan `bapenda_total_nop` secara nyata pada response `listKoordinat()` (hapus hardcode `null`).
2. **Penyambungan Frontend MapLibre GL JS (`resources/views/livewire/public/surveyor-map-scripts.blade.php`):**
   - Perbaiki `fitToFilteredFeatures(koorFeatures, polyFeatures)` agar menghitung bounding box gabungan dari `koorFeatures` **dan** `polyFeatures`, serta aktifkan zoom (`shouldZoom = true`) setelah `fetchAndApplyPbbRekap()` selesai sehingga `7.951` rumah wajib pajak di luar polygon block langsung terlihat jelas.
   - Hubungkan `filters.dynamic_opd_filters` & `filters.dynamic_opd_logic` (`AND`/`OR`) di `applyKependudukanFilter()` ke fetcher backend `/internal/map-data/koordinat/list?dynamic_opd_filters=...&dynamic_opd_logic=...`.
   - Tambahkan listener `window.addEventListener('kependudukan-dynamic-opd-layer-toggled', ...)` untuk mengambil GeoJSON dari `/internal/map-data/dynamic-layer/{layerCode}` dan merendernya di MapLibre GL JS lengkap dengan popup ber-disclaimer lokasi (`location_disclaimer`).
   - Tambahkan auto-hydration saat peta selesai memuat koordinat awal untuk mengeksekusi query parameter URL deep-link (`?status_pbb=...`, `?opd_filter=...`, `?opd_layer=...`, `?kecamatan=...`).

---

### 🔗 Prioritas P1 — Perbaikan Konsep Data, Filter & Kontrak Interaksi (`AnalyticsDrilldownContract`)
1. **Sinkronisasi 100% Jumlah Record `SummaryWargaList` vs `TableWargaList` (`/data/warga/all/list`):**
   - Perbaiki callback filter `f_status_kematian` (`'0'` = Hidup) dan `f_is_nik_temporary` (`'0'` = NIK Resmi) pada [TableWargaList.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Livewire/Data/TableWargaList.php#L374-L388) agar menyertakan `orWhereNull(...)` sama persis seperti query agregasi di [SummaryWargaList.php](file:///Users/rasyidabdulhalim/Herd/STARTER/app/Livewire/Data/SummaryWargaList.php#L196-L198).
   - Tambahkan dukungan pembacaan URL query parameters (`f_status_warga`, `f_jenis_kelamin`, `f_status_kematian`, `f_is_nik_temporary`, `f_kecamatan`, `f_kelurahan`) pada `PageListDataWarga`, `SummaryWargaList`, dan `TableWargaList`.
2. **Implementasi `AnalyticsDrilldownContract` v2.1 & `Universal Dynamic Data Table Modal` (`Lihat Data` & `Lihat di Peta`):**
   - Bangun satu komponen modal universal `<livewire:analytics.universal-dynamic-data-table-modal />` (`App\Livewire\Analytics\UniversalDynamicDataTableModal`) yang didukung oleh `UniversalTableQueryService`, `UniversalColumnResolverService`, `UniversalValueFormatterService` (15 tipe formatter semantik), dan 4 adapter generik (`OpdDatasetSchemaAdapter`, `OpdUnnestedJsonArrayAdapter`, `PopulationMasterAdapter`, `CrossOpdCitizenAdapter`).
   - Ganti seluruh navigasi `Lihat Data` pada Executive Intelligence (Hero Card Pillars, KPI Cards, Grafik, Regional Matrix, AI Insights) dan Summary Data Warga MV (`open-summary-modal`) yang sebelumnya mengarah ke `/opd/explorer?dataset_id=...` agar membuka **Universal Dynamic Data Table Modal** langsung di atas halaman aktif, sementara `/opd/explorer` tetap dipertahankan sebagai halaman eksplorasi mandiri bagi `SUPER-ADMIN`.
   - Lihat spesifikasi lengkap di [UNIVERSAL_DYNAMIC_DATA_TABLE.md](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/modules/executive-intelligence/UNIVERSAL_DYNAMIC_DATA_TABLE.md).

---

### 🎨 Prioritas P2 — Redesign UI/UX Executive Intelligence & Analytics Studio
1. **Redesign Executive Intelligence (`/executive-intelligence`):**
   - Terapkan pola visual **"Total Data Warga — Terkonsolidasi"** (`.tw-executive-card`, `.tw-card-accent-strip`, `.tw-hero-number` `2.25rem–2.5rem`, `.tw-pillar-card`, `.tw-metric-row`, `.tw-ratio-track`, `.tw-footer-bar`).
   - Susun layout dengan hierarki: **Executive Command Header (dengan Select2 Kecamatan/Kelurahan/Periode & Data Freshness Strip) → Consolidated Hero Card Lintas-OPD → Strategic KPI Cards Deck (dengan tombol `Lihat Data` & `Lihat di Peta`) → Analisis Wilayah & Grafik → Insight Strategis Terverifikasi → Executive Drill-Down Modal Berpaginasi**.
   - Pastikan kompatibilitas 100% pada Light Mode dan Dark Mode (5 Quad-Ancestor Selectors).
2. **Redesign Analytics Studio (`/analytics/studio`):**
   - Sederhanakan navigasi menjadi **4 Workspace Visual**: `(1) Dataset Explorer`, `(2) Visual Indicator Wizard (10 Langkah Progressive Disclosure)`, `(3) Dashboard Layout Composer`, dan `(4) Dynamic Map & Layer Studio`.
   - Otomatiskan deteksi `opd_dataset_unnested` (`response_payload.data[]`) ketika pengguna memilih field dari nested JSON array.
   - Terapkan **Select2 dengan pencarian aktif** (`data-search="on"`, `minimumResultsForSearch: 0`) pada seluruh dropdown dataset, field, operator, dan wilayah.
   - Bangun **`AnalyticsZeroResultDiagnosticService`** pada panel preview indikator untuk mendiagnosis secara otomatis mengapa suatu konfigurasi menghasilkan angka `0` beserta saran nilai yang tersedia di database.

---

### 🧩 Prioritas P3 — Dynamic Dashboard Composer & Cross-OPD Filter Builder
1. **Visual Dashboard Layout Composer di Analytics Studio:**
   - Tambahkan fitur `+ Tambah Widget`, `Hapus Widget`, `Geser Urutan (Up/Down)`, `Ubah Ukuran Kolom (Col-4 / Col-6 / Col-12)`, `Edit Judul & Deskripsi Override`, dan `Atur Role Akses`.
2. **Dynamic Regional Comparison Matrix & Cross-OPD Map Preview Counter:**
   - Buat matriks perbandingan kecamatan di `/executive-intelligence` mendukung filter Kecamatan aktif dan tombol `Lihat Data` / `Lihat di Peta` per baris kecamatan.
   - Tampilkan jumlah rumah terhubung (`live match count`) pada setiap item filter lintas-OPD di sidebar `/kependudukan`.

---

### ⚡ Prioritas P4 — Optimasi Performa, Sinkronisasi Facet Index & Regression Test Suite
1. **Sinkronisasi Batch `integrasi_opd_search_index`:**
   - Perbarui `OpdFilterIndexerService` dan `ReindexOpdSearchCommand` agar dapat membangun indeks facet pencarian peta langsung dari `opd_dataset_records` + `opd_person_matches` secara batch chunked.
2. **Pengujian Otomatis 22 Acceptance Criteria (`tests/Feature/ExecutiveIntelligenceAnalyticsTest.php`):**
   - Jalankan pengujian PHPUnit terisolasi dengan `DatabaseTransactions` (tanpa menyentuh password akun existing) untuk memvalidasi seluruh 22 Acceptance Criteria.

---

### ⚙️ Prioritas P6 — Refinement v2.2: Dual Drilldown Profiles (`Survey` vs `Person/NIK`), `drilldown_key` Configuration, Studio Persistence, & Visualization Preview Modal
1. **Pemisahan Profil Tabel Drill-Down & Registrasi `drilldown_key` (`analytics_drilldown_configs`):**
   - Tambahkan profil **`SurveyDataTableAdapter` (`survey_table_profile`)** dengan 8 kolom kanonik *Daftar Data Survey* untuk seluruh indikator survei/bangunan/NOP/IMB/anomali pada `/data/survey/data-warga-pku/summary/mv` dan `/executive-intelligence`.
   - Perbaiki copy-paste URL `imb_pbg_terdata` & `imb_pbg_belum_terdata` di `SummaryDataWargaPkuPage::buildConfigView()` dan hubungkan `openDetail()` menggunakan `drilldown_key` masing-masing (`survey.*` vs `person.*`).
   - Implementasikan **Halaman Khusus Konfigurasi Tampilan Data (`Drilldown Table Configuration`)** dengan live preview agar `SUPER-ADMIN` dapat mengatur kolom per `drilldown_key` secara independen tanpa mengubah filter KPI.
2. **Perbaikan Total Persistensi & Sinkronisasi Analytics Studio → Executive Intelligence:**
   - Tambahkan `catalog_seeded_at` pada `analytics_dashboards` serta `SoftDeletes` pada `analytics_indicators`, `analytics_visualizations`, dan `analytics_dashboard_widgets` agar item yang dihapus **tidak pernah hidup kembali** oleh `AnalyticsDefaultCatalogSeederService::ensureInitialized()`.
   - Tambahkan konfirmasi hapus ber-validasi dependensi + flush cache (`analytics:exec:*`).
   - Perbaiki `ExecutiveIntelligenceDashboard::render()` agar **membaca KPI dan Grafik dari `analytics_dashboard_widgets`** (`Single Source of Truth`), serta merender section `$renderedCharts` pada `executive-intelligence-dashboard.blade.php`.
3. **Onboarding Penjelas Alur Studio & Galeri Visualisasi dengan Preview Modal:**
   - Tambahkan panel penjelas (*Fungsi, Tujuan, Input, Output, Hubungan*) di tiap tab Analytics Studio (`Indikator → Visualisasi → Layout Dashboard → Executive Intelligence`).
   - Lengkapi Galeri Visualisasi dengan tombol **`Preview`** (Modal Grafik Live dari database), **`Edit`**, **`Tambahkan ke Dashboard`** (anti-duplikat), dan **`Hapus`**.

---

## 2. Matriks Pemenuhan 22 Acceptance Criteria (Bagian 15 Master Prompt)

| No | Acceptance Criteria | Prioritas | Target Verifikasi |
|---:|---|---|---|
| 1 | Analytics Studio memiliki UI yang lebih sederhana dan intuitif | **P2** | 4 Workspace bersih + 10-Step Progressive Disclosure Wizard + Select2 Search |
| 2 | Executive Intelligence memiliki UI yang lebih menarik dan mudah dipahami | **P2** | Hierarki Executive Overview → Consolidated KPI → Analisis Wilayah → Insight → Drill-Down Modal |
| 3 | UI mengikuti pola referensi Total Data Warga | **P2** | Menggunakan desain `.tw-executive-card`, `.tw-pillar-card`, `.tw-metric-row`, `.tw-ratio-track` + 5 Quad-Ancestor Dark Mode |
| 4 | KPI tidak menggunakan angka statis atau dummy | **P0/P1** | 100% berasal dari query PostgreSQL aktual |
| 5 | KPI memiliki sumber data yang jelas | **P1/P2** | Menampilkan badge OPD, nama dataset, jumlah populasi dasar, dan waktu sinkronisasi |
| 6 | Statistik dapat diklik untuk melihat data (`Lihat Data`) | **P1** | Klik statistik memfilter tabel `/data/warga/all/list` atau membuka Drill-Down Modal berpaginasi dengan jumlah record 100% konsisten |
| 7 | Statistik dapat diarahkan ke peta dengan filter aktif (`Lihat di Peta`) | **P0/P1** | Deep-link `/kependudukan?...` otomatis menerapkan filter/layer dan men-zoom peta |
| 8 | Quick filter `PBB Lunas` berfungsi | **P0** | Mengembalikan **4.286** rumah survei wajib pajak Lunas |
| 9 | Quick filter `PBB Belum Lunas` berfungsi | **P0** | Mengembalikan **4.045** rumah survei wajib pajak Belum Lunas |
| 10 | Pencarian PBB tidak bergantung pada keberadaan polygon block | **P0** | Query PBB tidak memfilter `form_answer_blocks` |
| 11 | Survey tanpa block tetap dapat ditemukan | **P0** | `7.951` rumah wajib pajak tanpa entri `form_answer_blocks` tetap ditemukan |
| 12 | Survey di luar block tetap dapat ditemukan | **P0** | `4.080` rumah Lunas & `3.871` rumah Belum Lunas dengan `out_of_block = true` tampil dan ter-zoom di peta |
| 13 | Survey di dalam block tetap dapat ditemukan | **P0** | `206` rumah Lunas & `174` rumah Belum Lunas di dalam block tampil titik marker dan warna polygon block-nya |
| 14 | Filter gabungan lintas OPD menggunakan relasi yang valid | **P0/P3** | Join via `kk_anggotas.person_id = opd_person_matches.person_id` → `opd_dataset_records.id` dengan kombinasi `AND`/`OR` berfungsi di MapLibre |
| 15 | Layer geospasial OPD menggunakan konteks lokasi yang benar | **P0/P2** | Memisahkan `dataset_direct_coordinate` (`757` PBG PUPR, `2.275` NOP Bapenda) vs `survey_building_point` dengan `location_disclaimer` wajib |
| 16 | Filter tidak menghasilkan `0` akibat query atau join yang salah | **P0** | Seluruh filter PBB dan lintas-OPD terverifikasi mengembalikan data aktual $> 0$ |
| 17 | Error query dapat didiagnosis | **P2** | `AnalyticsZeroResultDiagnosticService` menampilkan diagnosis 4 tahap ketika preview bernilai `0` |
| 18 | Loading state mencerminkan proses aktual | **P0/P2** | SweetAlert di peta dan `wire:loading` di Livewire terikat ke request backend nyata |
| 19 | Seluruh fitur existing peta tetap dipertahankan | **P0** | 10 kategori filter existing, Omni-Search, Spiderfy, Edit Lokasi, Verifikasi, dan Tabel Survei Bawah utuh 100% |
| 20 | Tidak ada perubahan data sumber selama audit | **P0–P4** | 0 mutasi pada data warga, survei, dataset OPD, maupun password akun |
| 21 | Seluruh rekomendasi implementasi terdokumentasi | **P0** | Terdokumentasi lengkap di `docs/modules/executive-intelligence/PRD.md` |
| 22 | Tersedia regression test untuk fitur yang diperbaiki | **P4** | Feature test PHPUnit dengan `DatabaseTransactions` lulus 100% |
