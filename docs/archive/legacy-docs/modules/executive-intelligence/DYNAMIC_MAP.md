# SPESIFIKASI TEKNIS PETA DINAMIS, PERBAIKAN FILTER PBB & FILTER LINTAS OPD (v2.0)
## Integrasi Non-Destruktif dengan Peta Kependudukan (`/kependudukan` — MapLibre GL JS)

> **Acuan Master PRD:** Lihat [PRD.md — Bagian 15, 16, 17, dan 18](file:///Users/rasyidabdulhalim/Herd/STARTER/docs/modules/executive-intelligence/PRD.md#15-map-view-redesign-kependudukan) untuk konteks bisnis, jejak audit kode, dan kontrak API lengkap.

---

## 1. Perbaikan Konsep & Query Quick Filter PBB (`PBB Lunas` & `PBB Belum Lunas`) — Prioritas `P0`

### 1.1 Akar Masalah Mengapa Implementasi Sebelumnya Menghasilkan `0`
1. `InternalMapDataProviderController::listKoordinat()` (baris 174–186) dan `SurveyController::listDataWargaPkuKoordinat()` (baris 1525–1541) mencari ke tabel `integrasi_opd_search_index` yang saat ini **kosong (`0` baris)**.
2. `InternalMapDataProviderController::listKoordinat()` (baris 294) mengembalikan `'bapenda_pbb_status' => null` secara hardcoded pada setiap item koordinat.
3. Dari **8.331** rumah survei (`form_answers`) yang tertaut ke dataset Bapenda (`dataset_id = 2`) melalui `opd_person_matches`, sebanyak **7.951 rumah (95,44%) berada di luar / tanpa polygon block (`out_of_block = true`)** dan hanya **380 rumah (4,56%) berada di dalam polygon block (`form_answer_blocks`)**.

### 1.2 Prinsip Baru yang Wajib Diterapkan
1. **Bebas Ketergantungan Polygon Block (Block-Decoupled Eligibility):**
   - Keberadaan atau ketiadaan `form_answer_blocks` **bukan syarat** suatu rumah survei masuk ke dalam hasil filter PBB.
   - Rumah survei **tanpa block**, **di luar block (`out_of_block = true`)**, maupun **di dalam block (`out_of_block = false`)** wajib ditemukan dan ditampilkan seluruhnya di peta.
2. **Aturan Agregasi Multi-NOP pada Level Rumah Survei (`Inclusive Per-NOP Rule` — Keputusan Final Interview):**
   - **`PBB Belum Lunas` (`4.045` rumah survei: `174` in-block + `3.871` out-of-block):** Rumah survei (`form_answers.id`) yang anggota keluarganya (`kk_anggotas.person_id`) tertaut di `opd_person_matches` (`dataset_id = 2`, `match_status = 'matched'`) ke record Bapenda yang memiliki **minimal 1 NOP** dengan `LOWER(status_sekarang) IN ('belum bayar', 'kurang bayar', 'belum lunas', 'tunggak')`.
   - **`PBB Lunas` (`5.272` rumah survei: `255` in-block + `5.017` out-of-block):** Rumah survei (`form_answers.id`) yang tertaut ke record Bapenda dengan **minimal 1 NOP** berstatus `LOWER(status_sekarang) = 'lunas'`. (986 rumah yang memiliki $>1$ NOP dengan status campuran tampil pada kedua filter sesuai objek pajaknya).
   - **`Terdata NOP` (`8.331` rumah survei Bapenda + survey dengan `verifikasi_data_pbb->>'nop'` terisi):** Seluruh rumah survei yang tertaut ke objek pajak Bapenda atau memiliki NOP tercatat pada form survei.
3. **Perilaku Visual & Kamera MapLibre GL JS (`surveyor-map-scripts.blade.php`):**
   - Seluruh titik koordinat yang lolos filter (`5.272` Lunas atau `4.045` Belum Lunas) ditampilkan sebagai titik marker (`SOURCE_KOORDINAT`) dengan warna hijau (`PBB Lunas`) atau merah (`PBB Belum Lunas`), baik yang berada di luar block maupun di dalam block.
   - Polygon block (`SOURCE_POLYGON`) yang terkait dengan survey tersebut (`255` rumah Lunas / `174` rumah Belum Lunas pada blok terkait) diberi warna overlay hijau/merah, sedangkan polygon block lain yang tidak relevan disembunyikan selama filter aktif.
   - Fungsi `fitToFilteredFeatures(filteredKoor, filteredPoly)` wajib menghitung bounding box dari **`filteredKoor` DAN `filteredPoly`** sehingga kamera otomatis men-zoom ke sebaran `7.951` titik di luar block maupun `380` titik di dalam block.

---

## 2. Penyambungan Filter Gabungan Warga Lintas OPD (`Cross-OPD Citizen Filters`) — Prioritas `P0` & `P3`

### 2.1 Jembatan Relasi Valid (`form_answers` → `kk_anggotas` → `opd_person_matches` → `opd_dataset_records`)

```mermaid
flowchart LR
    FA["form_answers (fa)\n71.424 Titik Rumah Survei"]
    KKA["kk_anggotas (kka)\n(form_answer_id, person_id)"]
    OPM["opd_person_matches (opm)\n(person_id, record_id, dataset_id,\nmatch_status = 'matched')"]
    ODR["opd_dataset_records (odr)\n(mapped_payload JSONB + RuleCompiler)"]

    FA -- "EXISTS kka.form_answer_id = fa.id" --> KKA
    KKA -- "opm.person_id = kka.person_id" --> OPM
    OPM -- "odr.id = opm.record_id" --> ODR
```

### 2.2 Kontrak Sinkronisasi Frontend (`surveyor-map-scripts.blade.php`) ke Backend (`listKoordinat`)
1. Ketika `filters.dynamic_opd_filters` memiliki $\ge 1$ kode filter aktif pada `applyKependudukanFilter(filters, ...)`:
   - `surveyor-map-scripts.blade.php` memanggil helper `fetchAndApplyDynamicOpdFilters(filters.dynamic_opd_filters, filters.dynamic_opd_logic || 'AND')`.
   - Helper tersebut melakukan request `GET /internal/map-data/koordinat/list?dynamic_opd_filters=...&dynamic_opd_logic=AND&per_page=10000` (dengan cache berbasis hash kombinasi filter).
   - Server mengeksekusi `DynamicMapAnalyticsService::applyDynamicFiltersToCoordinateQuery()` dan mengembalikan daftar `form_answer_id` (`activeDynamicOpdMatchingSurveyIds`) serta `map_block_id` (`activeDynamicOpdMatchingBlockIds`).
   - `applyKependudukanFilter()` memfilter `allKoordinatFeatures` dan `allPolygonFeatures` menggunakan himpunan ID tersebut, memperbarui counter telemetri, memperbarui `PopulationFilterState` (Tabel Survei Bawah), dan menampilkan jumlah hasil aktual pada toast notifikasi.

---

## 3. Empat Konteks Lokasi Geospasial (`location_context`) & Rendering MapLibre GL JS

| Kode `location_context` | Nama Konteks Lokasi | Sumber Koordinat / Geometri | Dataset Aktual yang Mendukung | Label Provenance Wajib di UI & Popup Peta |
|---|---|---|---|---|
| `dataset_direct_coordinate` | **Lokasi Fisik Langsung dari Dataset OPD** | Field koordinat (`lat, lng`) langsung di dalam record dataset OPD | • **#28 Dinas PUPR (`PBG SIP AMAN`)**: **757 titik** `koordinat` lokasi proyek bangunan gedung<br>• **#2 Bapenda (`NOP PBB-P2`)**: **2.275 titik** `titik_koordinat` objek pajak | *"📍 Titik Lokasi Fisik Objek / Proyek Langsung dari Data OPD (Bukan Lokasi Rumah Domisili Survei)"* |
| `dataset_geojson_geometry` | **Geometri Polygon / Bidang Objek OPD** | Field GeoJSON `geometry` langsung di dalam record dataset OPD | • **#2 Bapenda (`NOP PBB-P2`)**: **2.275 bidang/titik** `geometry` objek pajak | *"🗺️ Geometri Bidang Objek Pajak Langsung dari Data Bapenda"* |
| `survey_building_point` | **Lokasi Rumah Domisili Warga Terhubung (via NIK Match)** | `opd_person_matches` (`match_status = 'matched'`) → `kk_anggotas` → `form_answer_locations` | • **#2 Bapenda**: 8.330 rumah WP<br>• **#20 UMKM Binaan**: 3.662 rumah<br>• **#17 Disnaker AK-1**: 259 rumah<br>• **#29 Pelatihan UMKM**: 130 rumah<br>• **#22 PKL Pasar**: 117 rumah<br>• **#28 PUPR PBG**: 57 rumah<br>• **#41 CFD**: 43 rumah<br>• **#42 CND**: 40 rumah<br>• **#32 Subsidi Bunga**: 27 rumah | *"🏠 Lokasi Rumah Domisili Warga Tersurvei yang Terhubung via NIK (Bukan Lokasi Lapak/Objek Pajak)"* |
| `administrative_choropleth` | **Agregasi Wilayah Administratif (Kecamatan / Kelurahan)** | `kelurahan_boundaries.geom` atau agregasi per Kecamatan | Seluruh 9 dataset aktif | *"📊 Agregasi Wilayah Administratif Kecamatan / Kelurahan"* |

### 3.1 Kontrak Event `kependudukan-dynamic-opd-layer-toggled` di `surveyor-map-scripts.blade.php`
1. Saat event `kependudukan-dynamic-opd-layer-toggled` diterima (atau saat parameter URL `?opd_layer={layerCode}` terdeteksi saat load awal):
   - Jika `active === true`:
     - Fetch `GET /internal/map-data/dynamic-layer/{layerCode}?kecamatan=...&kelurahan=...`.
     - Daftarkan GeoJSON source `dynamic_opd_src_{layerCode}` dan circle/symbol layer `dynamic_opd_lyr_{layerCode}` pada `mapRef` dengan warna `meta.color_hex` dan border putih kontras.
     - Pasang click handler pada layer tersebut yang membuka popup MapLibre berisi **banner kuning/amber `meta.location_disclaimer`**, nama OPD & dataset sumber, serta atribut `properties` yang telah di-masking PII-nya.
   - Jika `active === false`:
     - Sembunyikan atau hapus layer `dynamic_opd_lyr_{layerCode}` dari `mapRef`.
