# Guided Analytics Studio Khusus `ADMIN-OPD` (`/analytics/studio`)

> **Dokumen:** `docs/modules/admin-opd/ANALYTICS_STUDIO.md`  
> **Lingkup:** Transformasi UX `/analytics/studio` menjadi **Guided Analytics Builder** 7 tahap tanpa SQL, isolasi penuh dataset/indikator/grafik/layout/drilldown per OPD, serta mekanisme publikasi `Draft → Preview → Validasi → Publish` ke *Executive Intelligence Wali Kota*.

---

## 1. Evaluasi Masalah UX Existing & Konsep Desain Baru

Hasil audit pada `AnalyticsStudioPage.php` (1.997 baris) dan `analytics-studio-page.blade.php` (2.968 baris) mengidentifikasi 4 hambatan utama bagi pengguna non-teknis dinas (`ADMIN-OPD`):
1. **Terlalu Teknis & Padat Sekaligus:** Tab `indicator_builder` menyetel `$showAllWizardSteps = true`, menumpuk 10 bagian konfigurasi (termasuk istilah teknis `json_array_path`, `metric_cast`, `opd_dataset_unnested`, `regional_resolution_mode`, `drilldown_key`, `map_action_config`) dalam satu halaman panjang.
2. **Alur Terpecah di 6 Tab:** Pengguna harus berpindah manual antara `explorer` → `indicator_builder` → `visualization_builder` → `dashboard_widgets` → `drilldown_config` tanpa penunjuk progres langkah yang jelas.
3. **Tidak Ada Status Draft vs Publish:** Setiap simpan indikator (`saveIndicator()`) langsung membuat widget `is_visible = true` pada dashboard global Wali Kota, dan `syncDashboardWidgetsAuto()` otomatis mendorong semua indikator aktif ke dashboard Wali Kota tanpa pratinjau/persetujuan.
4. **Unscoped:** Dropdown dataset, indikator, visualisasi, drilldown, dan AI recommender memuat seluruh OPD se-kota serta membuka akses ke `population_master` global.

### Solusi: **Guided Analytics Builder** (7 Tahap Visual + *Progressive Disclosure* — Keputusan D5 & D9)
- **Untuk `ADMIN-OPD` (D9):** Halaman `/analytics/studio` menampilkan alur terpandu **7 langkah berurutan** (termasuk konfigurasi Map Layer & Filter untuk dataset sendiri) dengan stepper horizontal (`<x-custom.tabs.scrollable-nav>` + `<x-custom.import.stepper>`), panel bantuan kontekstual (*Help Drawer / Tips Card*), bahasa bisnis non-teknis, zero SQL, dan pratinjau langsung memakai data aktual.
- **Untuk `SUPER-ADMIN` (D9):** Tetap mempertahankan akses penuh ke seluruh tab teknis eksisting (`/analytics/studio`) tanpa perubahan perilaku regresi untuk pengelolaan indikator global `population_master`, irisan lintas-OPD (`cross_dataset`), dan manajemen platform.

---

## 2. Alur Visual 7 Tahap Guided Analytics Builder

| Tahap | Nama Langkah | Fungsi & Aksi Pengguna | Panduan Kontekstual & Validasi Wajib |
|---:|---|---|---|
| **1** | **Pilih Dataset** | Memilih 1 dataset aktif milik instansi OPD sendiri (`opd_datasets.opd_id = ctx.opdId`). | Menampilkan nama dataset, channel (`API`/`Excel`), jumlah record, % padan NIK, dan waktu update terakhir. **Empty State edukatif** jika belum ada dataset: tombol langsung ke `/opd/sources` & `/opd/import`. **Dilarang** menampilkan autocomplete atau daftar dataset OPD lain. |
| **2** | **Pahami Data** | Menampilkan hasil *Data Profiling* otomatis (`DatasetProfilerService::profileDataset`) khusus dataset terpilih: skor kualitas data, daftar kolom ramah bahasa manusia, tipe data (Angka, Kategori, Tanggal, Wilayah, NIK), tingkat keterisian (*null rate*), nilai sampel ter-masking, serta **rekomendasi otomatis potensi indikator**. | Penjelasan per tipe kolom (*"Kolom Angka cocok untuk dijumlah/rata-rata; Kolom Kategori cocok untuk pengelompokan grafik"*). Jika dataset berupa nested JSON (seperti Bapenda `response_payload.data[]`), tampilkan sub-field langsung sebagai pilihan normal tanpa memaksa pengguna mengetik `json_array_path`. |
| **3** | **Buat Indikator** | **Indicator Wizard** tanpa SQL: (a) Pilih *Apa yang ingin dihitung?* (`Jumlah Data`, `Jumlah Warga Unik`, `Total Nilai / Rupiah`, `Rata-rata`, `Tertinggi/Terendah`, `Persentase / Rasio`), (b) Pilih *Kolom nilai* (otomatis terfilter hanya kolom numerik bila `SUM`/`AVG`), (c) Tambah *Filter Sederhana* (operator ramah sesuai tipe data, mis. `Sama dengan`, `Lebih dari`, `Antara tanggal`), (d) Pilih *Kelompokkan berdasarkan* (Wilayah domisili SIDAK `person_kecamatan`/`person_kelurahan` atau kolom kategori dataset), (e) Nama, satuan, format angka, warna & target. | **Progressive Disclosure:** Opsi lanjutan (`require_person_matched`, `normalize_dimension`, `drilldown_columns`, `cross_dataset` antar-dataset **OPD yang sama**, dan **Map Layer / Map Filter** untuk dataset sendiri) dilipat dalam akordeon *"Pengaturan Lanjutan (Opsional)"*. Live Preview mengeksekusi `AnalyticsQueryEngine` terhadap data produksi sebenarnya + menjalankan `AnalyticsZeroResultDiagnosticService` jika hasil `0` agar pengguna langsung tahu penyebabnya. |
| **4** | **Buat Grafik** | Memilih tipe visualisasi yang **benar-benar didukung** engine rendering existing (`bar`, `horizontal_bar`, `donut`, `pie`, `line`, `table`, `regional_ranking` — **sembunyikan tipe yang belum ter-render sempurna di frontend!**), memilih dimensi pengelompokan, urutan (`Tertinggi dulu`, `Terendah dulu`, `Abjad`), dan batas top-N (`5`, `10`, `15`). | Menampilkan *live preview* grafik persis seperti tampilan pada `/executive-intelligence`, tooltip penjelasan kapan memilih Bar vs Donut vs Ranking Wilayah, serta contoh output. |
| **5** | **Susun Dashboard** | Mengatur tata letak card KPI (`kpi_deck`) dan grafik (`primary_charts`) pada **Dashboard Instansi OPD Sendiri** (`analytics_dashboards.opd_id = ctx.opdId`): atur lebar kolom (`Setengah Layar` / `Penuh`), urutan tampilan, dan visibilitas. | Menjamin isolasi penuh: perubahan tata letak hanya menulis ke `analytics_dashboard_widgets` milik `dashboard_id` instansi OPD tersebut dan **tidak pernah** mengubah urutan atau struktur global dashboard Wali Kota. |
| **6** | **Preview & Validasi** | Pratinjau utuh *What-You-See-Is-What-You-Get* (WYSIWYG) bagaimana KPI Card, Grafik, dan Modal **"Lihat Data"** (*Universal Dynamic Data Table*) akan tampil bagi pimpinan, disertai **Checklist Validasi Otomatis** sebelum publikasi. | Validasi otomatis memverifikasi 6 gerbang: (1) Dataset & OPD aktif, (2) Schema valid (`AnalyticsSchemaGuardService`), (3) Dataset bukan `top_secret` (dilarang tayang di dashboard Wali Kota umum), (4) Hasil eksekusi sukses tanpa error SQL, (5) Kolom drilldown aman & PII masked, (6) Judul & deskripsi informatif terisi. |
| **7** | **Publikasikan** | Menentukan status publikasi widget (`Draft`, `Publikasikan ke Executive Intelligence`, atau `Tarik ke Draft / Arsipkan`) serta menampilkan riwayat audit publikasi widget OPD. | **Auto-Publish Langsung (D5):** setelah lulus 6 gerbang validasi Tahap 6, widget langsung berstatus `published` (`published_to_executive = true`) tanpa antrean approval dan segera tampil di `/executive-intelligence` Wali Kota. Kendali `draft` / `published` / `archived` sepenuhnya berada di tangan `ADMIN-OPD` pemiliknya dengan pencatatan audit log lengkap. |

---

## 3. Diagram Alur Publikasi Analytics Mandiri (Mermaid #4)

```mermaid
stateDiagram-v2
    [*] --> draft : ADMIN-OPD membuat Indikator / Grafik / Widget
    draft --> draft : Edit konfigurasi dan Live Preview
    draft --> validation : Klik Validasi dan Publikasikan

    state validation <<choice>>
    validation --> draft : Gagal Validasi - Schema invalid atau Top Secret
    validation --> published : Lolos Validasi - Auto-Publish Langsung ke Wali Kota

    published --> draft : ADMIN-OPD Unpublish - Segera hilang dari Wali Kota
    published --> archived : ADMIN-OPD Mengarsipkan Widget
    draft --> archived : Diarsipkan
```

---

## 4. Aturan Teknis & Isolasi Backend pada `AnalyticsStudioPage`

### 4.1 Batasan `source_type` dan `join_config` untuk `ADMIN-OPD`
| `source_type` | `SUPER-ADMIN` | `ADMIN-OPD` | Validasi Server |
|---|---|---|---|
| `opd_dataset` | ✅ Semua dataset | ✅ **Hanya `dataset_id ∈ ctx.allowedDatasetIds`** | `OpdScopeResolverService::assertOwnsDataset()` |
| `opd_dataset_unnested` | ✅ Semua dataset | ✅ **Hanya `dataset_id ∈ ctx.allowedDatasetIds`** | Otomatis disetel oleh sistem bila user memilih field nested array |
| `cross_dataset` | ✅ Lintas OPD mana pun | ✅ **Hanya bila `dataset_id` DAN `join_config.target_dataset_id` keduanya milik `ctx.opdId`** | Tolak `403` bila `target_dataset_id` milik OPD lain |
| `population_master` | ✅ (`persons`, `buildings`, `kks`) | ❌ **DILARANG (`403`)** | `ADMIN-OPD` tidak boleh membuat indikator atas populasi global SIDAK; relasi wilayah warga tetap bisa dipakai melalui `person_kecamatan` / `person_kelurahan` pada dataset sendiri (`regional_resolution_mode = 'person_domicile'`) |

### 4.2 Query Engine Parity & Drilldown ("Lihat Data")
- **Satu Mesin Eksekusi:** Tahap 3/4/6 Preview dan `/executive-intelligence` produksi **wajib** sama-sama memanggil `AnalyticsQueryEngine::executeIndicator()` dan `UniversalTableQueryService::fetchPage()` (berbagi `AnalyticsRuleCompiler` & `personDomicileLateralSql`).
- **Keamanan `studio_preview_override`:** Saat ini `UniversalTableQueryService` membatasi `studio_preview_override` hanya untuk `SUPER-ADMIN`. Perluas agar `ADMIN-OPD` dengan `analytics.indicators.manage_own` juga dapat memakai live preview tabel *"Lihat Data"*, **dengan syarat ketat di backend**:
  1. `studio_preview_override.source_type` wajib bukan `population_master` / `survey_answers`.
  2. `studio_preview_override.dataset_id` wajib milik `$ctx->opdId`.
  3. Jika ada `join_config.target_dataset_id`, wajib juga milik `$ctx->opdId`.
  4. Kolom PII pada hasil preview tetap tunduk pada kebijakan masking (`147101******0001`).
- **Auto-Sync `analytics_drilldown_configs`:** Setiap `saveIndicator()` otomatis menyinkronkan konfigurasi drilldown `indicator.{code}` dengan `dataset_id` milik OPD dan `allowed_roles = ['SUPER-ADMIN', 'WALIKOTA', 'ADMIN', 'ADMIN-OPD']`, namun pada saat eksekusi `UniversalTableQueryService::resolveAndAuthorizeContext()`, role `ADMIN-OPD` tetap dicek `dataset.opd_id === ctx.opdId` secara mutlak.

### 4.3 Visibilitas Audit Publikasi di `SUPER-ADMIN` (Keputusan D5)
Sesuai Keputusan **D5**, publikasi dan penarikan publikasi (`draft` ↔ `published` / `archived`) merupakan wewenang mandiri penuh `ADMIN-OPD` pemiliknya tanpa antrean approval dan tanpa tombol disable oleh `SUPER-ADMIN`:
- `SUPER-ADMIN` tetap memiliki tab pemantauan read-only **"Audit Publikasi Lintas OPD"** untuk memantau widget terpublikasi (`Nama OPD`, `Widget`, `Dataset`, `Status Publikasi`, `Dipublikasikan Oleh`, `Terakhir Diubah`) beserta jejak audit di `user_activity_logs`.
- Setiap perubahan status `draft ↔ published / archived` oleh `ADMIN-OPD` langsung menaikkan versi cache `exec_dashboard_cache_ver` dan `exec_opd_cache_ver:{opdId}` sehingga widget **seketika tampil atau hilang** di dashboard Wali Kota tanpa menunggu TTL cache habis.

---

## 5. Kepatuhan UI/UX Standar SIDAK pada Guided Analytics Studio
- **Dual-Theme Light & Dark Mode:** Hapus blok `<style>` inline 715 baris di `analytics-studio-page.blade.php` dan pindahkan ke modul CSS Vite `resources/css/components/analytics-studio.css` dengan dukungan penuh 5 Quad-Ancestor Dark Mode Selectors (`.dark-mode`, `[data-theme="dark"]`, `[data-bs-theme="dark"]`, `html.dark-mode`, `body.dark-mode`).
- **Select2 dengan Pencarian Aktif:** Seluruh dropdown pilihan dataset, kolom, operator filter, dimensi, dan tipe grafik menggunakan Select2 dengan `data-search="on"` dan `minimumResultsForSearch: 0`.
- **Safe Livewire Loading States:** Setiap tombol `Next Step`, `Jalankan Preview`, `Simpan Draft`, `Validasi`, dan `Publikasikan` wajib memakai `wire:loading`, `wire:loading.remove`, `wire:loading.attr="disabled"`, `wire:target="..."` spesifik, dan `style="display: none;"` (tanpa `.d-flex` langsung pada elemen `wire:loading`).
- **App-Shell First:** Pertahankan `WithProgressiveDeferredLoad` (`$readyToLoad`) dengan `<x-custom.shimmer.*>` saat halaman pertama kali dibuka (`< 50ms`).
