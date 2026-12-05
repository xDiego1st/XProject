# PRD & Master Architecture Plan: Audit Menyeluruh, Perbaikan Crash `Kode Kesalahan: 5`, Integrasi IAM Permission & Arsitektur Geospasial Skala 500.000+ Data — Peta Kependudukan SIDAK

> **Dokumen ID**: `PRD-SPATIAL-KEPENDUDUKAN-001`  
> **Versi**: `v1.0 (Final Approved — Hasil Alignment /grill-me)`  
> **Modul Terkait**: Peta Kependudukan (`/kependudukan`), Log Verifikasi (`/kependudukan/log`), Log Blok Polygon (`/kependudukan/log/blok`), Internal Map Data Provider, IAM Center, Master Wilayah / Map Blocks  
> **Tanggal Penyusunan**: 25 November 2026  
> **Status**: **Final Approved v1.0 — Seluruh Keputusan Desain & Matriks IAM Terkunci (Siap Eksekusi)**  
> **Penulis**: Audit Forensik & Arsitektur Sistem SIDAK

---

## Daftar Isi
1. [Ringkasan Eksekutif, Baseline Aktual & Target Skala (`500k × 500k Ready`)](#1-ringkasan-eksekutif-baseline-aktual--target-skala-500k--500k-ready)
2. [Analisis Forensik Root Cause Crash `Kode kesalahan: 5` saat Menghapus Blok Polygon](#2-analisis-forensik-root-cause-crash-kode-kesalahan-5-saat-menghapus-blok-polygon)
3. [Audit Menyeluruh Fitur, Tombol, Route & 11 Temuan Bug / Celah Keamanan](#3-audit-menyeluruh-fitur-tombol-route--11-temuan-bug--celah-keamanan)
4. [Arsitektur Integrasi IAM Permission Menyeluruh (`kependudukan_map` + `map_blocks`)](#4-arsitektur-integrasi-iam-permission-menyeluruh-kependudukan_map--map_blocks)
5. [Arsitektur Geospasial Skala Tinggi: 100.000–500.000+ Koordinat & 100.000–500.000+ Polygon](#5-arsitektur-geospasial-skala-tinggi-100000500000-koordinat--100000500000-polygon)
6. [Roadmap Implementasi Bertahap, Strategi Testing & Rekap Keputusan Final](#6-roadmap-implementasi-bertahap-strategi-testing--rekap-keputusan-final)

---

## 1. Ringkasan Eksekutif, Baseline Aktual & Target Skala (`500k × 500k Ready`)

> [!CAUTION]
> **Temuan Paling Mendesak**: Peta Kependudukan saat ini berada pada ambang batas memori browser akibat memuat **seluruh koordinat dan seluruh polygon satu kota sekaligus ke RAM browser**, disertai kebocoran PII NIK massal pada endpoint daftar koordinat, celah eskalasi hak akses pada aksi *Edit Koordinat Sekaligus*, serta pemblokiran sistem IAM Center akibat pengecekan `SUPER-ADMIN` secara hardcoded. Pada pertumbuhan menuju **100.000–500.000+ titik dan polygon**, arsitektur *full-client fetch* saat ini dipastikan memicu crash browser **`Kode kesalahan: 5`** secara masif.

### 1.1 Baseline Data & Infrastruktur Aktual (Hasil Inspeksi Langsung DB & Kode)

| Komponen / Tabel Database | Volume Aktual | Tipe Kolom Spasial / Indeks Existing | Catatan Audit Kondisi Saat Ini |
| :--- | ---: | :--- | :--- |
| `form_answers` | **71.546** baris | B-Tree `idx_fa_form_active_id_desc`, JSONB ekspresi kec/kel/rw/rt | Mengalami *sequential scan* jika filter memakai `answers->>... ILIKE` |
| `form_answer_locations` | **72.458** baris | `point_koordinat` (`USER-DEFINED` **`geography`**), GiST `idx_form_answer_locations_point_gist` | **Belum** punya functional GiST index `(point_koordinat::geometry)` untuk `&& ST_MakeEnvelope(...)` |
| `buildings` | **71.545** baris | `point_koordinat` (`geography`), `map_block_id` (`int8`), GiST `idx_buildings_point_gist` | Tidak ikut disinkronkan saat bulk marker move / terkadang saat blok dihapus |
| `kk_anggotas` | **173.385** baris | B-Tree per `form_answer_id` & `person_id` | Seluruh `nik_encrypted` didekripsi PHP per halaman `5.000` baris di `listKoordinat` |
| `map_blocks` | **1.933** baris | `geom` (**`geometry`**), GiST `map_blocks_geom_gix` (`WHERE geom IS NOT NULL`) | Memuat 83 request HTTP per-kelurahan & di-cache utuh ke IndexedDB; fungsi PostGIS `map_blocks_mvt` sudah ada namun nonaktif (`enable_postgis_mvt = false`) |
| `roles` & `permissions` | **8** Role, **60** Perm | `SUPER-ADMIN`, `WALIKOTA`, `ADMIN`, `ADMIN-KECAMATAN`, `ADMIN-KELURAHAN`, `ADMIN-RW`, `ADMIN-RT`, `USER` | Belum ada grup permission `kependudukan_map`; `WALIKOTA` tidak dikenali oleh pengecekan `PIMPINAN` di Map |
| Monolit JS/CSS Frontend | **16.073** baris | File `resources/views/livewire/public/surveyor-map-scripts.blade.php` | Berisi CSS + JS raksasa, 2 engine tabel terpisah, fungsi duplikat (`isSuperAdminUser`, `exportSummaryTableCsv`) |

### 1.2 Target Service Level Objective (SLO) pada Skala 500.000+ Entitas

| Metrik Performa & Keamanan | Kondisi Sekarang (71k Titik / 1,9k Blok) | Proyeksi Lama pada 500k × 500k | Target Arsitektur Baru (500k × 500k) |
| :--- | :--- | :--- | :--- |
| **JS Heap Browser Puncak** | ±350–650 MB (lonjakan >1,2 GB saat hapus blok) | **> 3,5 GB (Crash Tab / `Kode kesalahan: 5`)** | **< 120 MB konstan** (desktop & mobile) |
| **Payload Awal Halaman (`/kependudukan`)** | 15+ request JSON koordinat (5.000/page) + ~83 request polygon + IndexedDB blob raksasa | 100+ request + download **> 900 MB JSON** | **< 150 KB** pada load pertama (MVT tiles + Server Cluster < 30 KB) |
| **Waktu Hapus / Update 1 Polygon** | 800 ms – hang/crash `Kode kesalahan: 5` | **100% Crash Tab Browser** | **< 50 ms UI response** via `setFeatureState` + DB TX < 20 ms |
| **Time to Interactive Peta** | 4–12 detik menunggu chunking kota | > 60 detik / Timeout | **< 800 ms** (Shell + Basemap + Cluster/Tile Viewport) |
| **Query Pan/Zoom Viewport Koordinat** | Di-filter di CPU JS main thread (`allKoordinatFeatures.filter`) | Freeze UI 3–8 detik per geser | **< 80 ms** (Server GiST BBox / Cluster SQL) |
| **Keamanan & Kebocoran NIK Massal** | `nik` & `nik_list` plaintext dikirim di bulk `listKoordinat` | 500k × 3 KK = **1,5 juta NIK** bocor ke memory browser | **0 NIK di payload list peta** (lazy load ter-masking di `detailKoordinat` + guard IAM) |
| **Kepatuhan IAM Granular** | Hardcoded `SUPER-ADMIN` & `PIMPINAN` | Tidak dapat diatur lewat IAM Center | **100% Terkendali IAM Center + Scope Wilayah** |

---

## 2. Analisis Forensik Root Cause Crash `Kode kesalahan: 5` saat Menghapus Blok Polygon

### 2.1 Arti Teknis `Kode kesalahan: 5` di Chromium
Pada Google Chrome / Microsoft Edge (berbasis Chromium), pesan *"Aw, Snap! Kode kesalahan: 5"* (`RESULT_CODE_KILLED` / `SIGTRAP` / Renderer OOM Kill) menandakan **proses renderer tab browser dihentikan paksa oleh kernel/Chromium Memory Coordinator atau V8 Isolates** karena batas alokasi heap V8 atau buffer IPC *Structured Clone* antar-thread (Main Thread ↔ Web Worker / IndexedDB Process) terlampaui dalam waktu singkat.

### 2.2 Anatomi 5 Faktor Penyebab Crash pada `deletePolygonBlock(dataMapId)`

Inspeksi pada `resources/views/livewire/public/surveyor-map-scripts.blade.php` mengungkap badai memori beruntun (*Quadruple Synchronous Memory & IPC Spike*) tepat pada baris `4386–4490`:

1. **Faktor #1 — Pembengkakan Objek `allKoordinatFeatures` Hingga 3× Lipat (`parseCoordinateFeatures`, baris `4717–4755`)**:
   - Pada baris **`4749`**, fungsi `parseCoordinateFeatures()` menulis `raw_item: item` langsung ke dalam `properties` **setiap fitur** di array global `allKoordinatFeatures`.
   - Padahal, setiap field utama sudah disalin sebagai properti terpisah (`baris 4712–4748`). Akibatnya, `71.546+` objek raksasa (lengkap dengan array `nik_list`, foto URL, alamat, atribut PBB/PDAM) tersimpan **ganda** di RAM browser dan ikut diserialisasi penuh via *Structured Clone Algorithm* setiap kali MapLibre memperbarui source peta.

2. **Faktor #2 — Dua Panggilan Sinkron `GeoJSONSource.setData()` Masif dalam Satu Tick (`baris 4456–4457`)**:
   - Setelah `DELETE ${API_BASE}/polygon/${dataMapId}` sukses (`baris 4425–4433`), fungsi menghapus elemen di `allPolygonFeatures` (`baris 4435`) dan mengiterasi seluruh `71.546+` fitur di `allKoordinatFeatures` (`baris 4441–4454`).
   - Seketika itu juga, kode memanggil:
     ```javascript
     updatePolygonSource();   // baris 4456 -> MapLibre SOURCE_POLYGON.setData(seluruh allPolygonFeatures)
     updateKoordinatSource(); // baris 4457 -> MapLibre SOURCE_KOORDINAT.setData(seluruh allKoordinatFeatures)
     ```
   - Terlebih fatal: `updateKoordinatSource()` (`baris 5053–5080`) **tidak menggunakan `currentKependudukanFilters`**! Ia hanya membaca dropdown kategori tunggal (`getCurrentFilter().category`) dan menyuntikkan **seluruh `71.546+` fitur** ke `SOURCE_KOORDINAT.setData(...)`.
   - MapLibre GL JS mengirim salinan lengkap kedua `FeatureCollection` tersebut melalui IPC `postMessage` (*Structured Clone*) ke `maplibre-gl-worker`, lalu Worker membangun ulang pohon spasial `Supercluster` (71k+ titik) dan memotong ulang seluruh tile `geojson-vt` (seluruh polygon) **secara bersamaan**.

3. **Faktor #3 — *Structured Clone* Ketiga secara Bersamaan ke IndexedDB (`baris 4465`)**:
   - Tepat di baris `4465`:
     ```javascript
     dbSet(POLYGON_CACHE_KEY, allPolygonFeatures); // tanpa await / tanpa idle scheduling
     ```
   - Chromium melakukan *Structured Clone* ketiga atas puluhan ribu objek GeoJSON polygon ke backend Storage/IndexedDB pada milidetik yang sama ketika Worker MapLibre menahan dua salinan `FeatureCollection` sebelumnya. Ketika jumlah polygon atau koordinat tinggi (terutama pada perangkat dengan batas heap per-tab 2–4 GB atau banyak blok kompleks), akumulasi memori puncak melampaui ambang batas → **Tab langsung mati dengan `Kode kesalahan: 5`**.

4. **Faktor #4 — Lonjakan GPU Compositor Bersamaan (`baris 4389, 4467–4477`)**:
   - `closeBlockPopup()` + `closeDetailDrawer()` + `closeDetailModal()` + `swal.fire(...)` (dengan efek backdrop dark overlay) merender ulang DOM glassmorphism di atas kanvas WebGL yang sedang mengunggah ulang vertex buffer polygon dan simbol titik.

5. **Faktor #5 — Celah Integritas & Invalidasi Cache Backend (`ShpController::destroy` & `InternalMapDataProviderController::destroyBlock`)**:
   - Di `app/Http/Controllers/Api/GIS/ShpController.php:349–361`, `$mapBlock->delete()` tidak dibungkus transaksi DB eksplisit bersama pelepasan relasi `form_answer_blocks` (`WHERE map_block_id = ?`), pembersihan `buildings.map_block_id = NULL`, invalidasi cache `internal_map_telemetry_meta` / `internal_map_summary_mv_*`, dan pembaruan versi tile MVT. Jika terjadi *foreign key cascade* besar pada ratusan survei tanpa transaksi/indeks yang rapi atau cache meta tidak dihapus, status di server dan klien menjadi tidak sinkron.

### 2.3 Perbandingan Alur Lama vs Alur Baru Bebas Crash

```mermaid
sequenceDiagram
    autonumber
    participant UI as "Browser Main Thread"
    participant Worker as "MapLibre Web Worker"
    participant IDB as "Chromium IndexedDB IPC"
    participant API as "Laravel Backend + PostGIS"

    Note over UI,API: "ALUR LAMA (Penyebab Kode Kesalahan: 5)"
    UI->>API: "DELETE /internal/map-data/polygon/{id}"
    API-->>UI: "200 OK (Tanpa invalidate tile/summary cache)"
    par "3x Heavy Structured Clone Bersamaan (OOM)"
        UI->>Worker: "SOURCE_POLYGON.setData(Semua Polygon Kota)"
        UI->>Worker: "SOURCE_KOORDINAT.setData(71k+ Titik + raw_item!)"
        UI->>IDB: "dbSet(POLYGON_CACHE_KEY, allPolygonFeatures)"
    end
    Worker--xUI: "V8/IPC OOM -> Tab Crash (Kode kesalahan: 5)"

    Note over UI,API: "ALUR BARU (Zero-Crash & Instan < 50 ms)"
    UI->>API: "DELETE /internal/map-data/polygon/{id} (IAM Guard)"
    API->>API: "DB::transaction: Hapus form_answer_blocks + Null buildings.map_block_id + Invalidate BBox Tile Epoch & Telemetry Cache"
    API-->>UI: "200 OK { deleted_block_id, reverted_survey_ids[], tile_epoch }"
    UI->>Worker: "map.setFeatureState({ source: blocks-mvt, id }, { deleted: true })"
    UI->>Worker: "Update state in_block hanya untuk titik di viewport aktif"
    UI->>UI: "Hindari dbSet raksasa (Invalidate/Delete key via requestIdleCallback)"
```

---

## 3. Audit Menyeluruh Fitur, Tombol, Route & 11 Temuan Bug / Celah Keamanan

### 3.1 Matriks Inventarisasi Audit Seluruh Fitur & Tombol Peta Kependudukan

| Kategori | Fitur / Komponen / Tombol | Lokasi Implementasi Saat Ini | Status Audit | Temuan Utama & Aksi Perbaikan |
| :--- | :--- | :--- | :--- | :--- |
| **Navigasi & Layout** | Halaman Utama Peta (`/kependudukan`) | `SpatialMapPage.php`, `spatial-map-page.blade.php` | ⚠️ Perlu IAM | Tidak memverifikasi permission `kependudukan.map.view` (hanya `auth`); tersedia link ke `/kependudukan/log` khusus `SUPER-ADMIN`. |
| **Navigasi & Layout** | Tombol Logout Peta | `spatial-map-page.blade.php:37`, `dynamic-spatial-map.blade.php:719-735` | ⚠️ Bug DOM | `<form id="spatial-logout-global-form">` dirender **2 kali** dengan ID identik di halaman yang sama. Satukan menjadi 1 form tunggal. |
| **Sidebar Filter** | Filter Hierarki Wilayah (Kecamatan, Kelurahan, RW, RT) | `KependudukanFilterSidebar.php`, `kependudukan-filter-sidebar.blade.php` | ⚠️ Performa & Scope | Di backend `listKoordinat`, filter `ADMIN-RW` & `ADMIN-RT` belum dikunci; filter memakai `ILIKE` JSONB non-SARGable. |
| **Sidebar Filter** | Filter Status Survei, Penolakan, Petugas & Dalam/Luar Blok | `KependudukanFilterSidebar.php` | ⚠️ Sinkronisasi | Bekerja saat dipicu sidebar, tetapi **hilang/ter-reset** saat `updateKoordinatSource()` dipanggil setelah mutasi marker/polygon. |
| **Sidebar Filter** | Filter Bapenda PBB & Lintas Dataset OPD + Indicator Deep-Link | `KependudukanFilterSidebar.php`, `DynamicMapAnalyticsService.php` | ✅ Berjalan | `?indicator_id=` sudah tersambung dari *Executive Intelligence*; perlu dijaga permission `kependudukan.layers.opd` & `opd.view.top_secret`. |
| **Pencarian** | Cari Nama/NIK/KK, NOP, PDAM, **ID Survey**, **ID Map Block** + **Sorot di Peta** | `KependudukanFilterSidebar.php`, `InternalMapDataProviderController::searchWarga` | ⚠️ Perlu IAM & Scale | Visual pulse sudah disamakan; pada skala 500k wajib query langsung ke server saat titik belum ada di viewport (tidak mengandalkan `allKoordinatFeatures`). |
| **Kontrol Peta** | Switcher Basemap (Satellite/Hybrid/Streets), Batas Kota/Kec/Kel, Inspector Polygon | `dynamic-spatial-map.blade.php` | ✅ Stabil | Boundary GeoJSON statis tetap aman; aktifkan `kependudukan.layers.opd` untuk Dynamic OPD Layers. |
| **Digitasi Blok** | Tombol **Gambar Blok Permukiman** (Single & Batch Multi-Polygon) | `#spatial-draw-polygon-btn`, `bulkStoreBlocks` (`line 1062`) | ❌ Hardcoded + Bug Log | Muncul hanya jika `SUPER-ADMIN`; fungsi audit log `KependudukanBlockLog::create` memakai kolom salah (`actor_id` vs `user_id`) sehingga log **gagal tersimpan diam-diam**. |
| **Edit Blok** | Edit Vertex Geometri Blok & Edit Metadata Blok | `surveyor-map-scripts.blade.php`, `updateBlock` (`line 1088`), `ShpController::update` | ❌ Hardcoded + Cache | Muncul hanya jika `SUPER-ADMIN`; tidak menginvalidasi cache tile MVT & cache metadata wilayah. |
| **Hapus Blok** | Tombol Hapus Blok Polygon | `deletePolygonBlock` (`line 4386`), `destroyBlock` (`line 1133`) | ❌ **CRASH `Kode: 5`** | Memicu 3× *Structured Clone* sinkron hingga browser tab crash; butuh cleanup DB atomik + MVT `setFeatureState`. |
| **Detail Rumah** | Drawer / Modal Detail Titik Koordinat (Tab KK, PBB, PDAM, OPD, Log) | `detailKoordinat` (`line 581`), `opdCatalog` (`line 1318`), `opdDatasetRecords` | ⚠️ Masking & IAM | Tab `all_dataset` OPD hardcode `['SUPER-ADMIN', 'WALIKOTA', 'ADMIN']`; fungsi reveal masking di JS hardcode `isSuperAdminUser()` / `isAdminRole()`. |
| **Masking PII** | Reveal NIK / NOP / No. PDAM | `DataMasker`, `canRevealMaskedData` (`line 8637`), `isSuperAdminUser` (`line 1509, 8623`) | ❌ Abaikan IAM | Mengabaikan permission IAM `population.view.unmasked` & fungsi `isSuperAdminUser()` didefinisikan 2 kali; `listKoordinat` mengirim NIK utuh secara diam-diam. |
| **Geser 1 Titik** | Mode Edit Posisi Marker (`update-lokasi`) | `updateMarker` (`line 898`) | ⚠️ Celah Scope & Log | Belum membatasi wilayah `ADMIN-KECAMATAN`/`ADMIN-KELURAHAN`/`ADMIN-RW`/`ADMIN-RT`, tidak memperbarui tabel `buildings`, dan tidak menulis log saat survei non-ditolak digeser. |
| **Geser Banyak Titik** | Mode **Edit Koordinat Sekaligus** (≤ 30 Titik di Viewport) | `#spatial-batch-edit-coords-btn` (`line 1327`), `bulkUpdateMarkers` (`line 1057`) | ❌ **KRITIS (SEC + BUG)** | Muncul untuk hampir semua user termasuk `USER` & `WALIKOTA`; API memalsukan user menjadi `SUPER-ADMIN` (`applySuperAdminUser`) tanpa cek izin, tanpa sinkronisasi `form_answer_blocks` & `buildings`, tanpa log! |
| **Verifikasi** | Verifikasi Tahap 1/2, Tolak + Alasan, Reset ke Diajukan | `verifyKoordinat` (`747`), `resetKoordinat` (`802`), `rejectKoordinat` (`839`) | ⚠️ Hardcoded Role | Menggunakan cek role manual alih-alih `SpatialAuthorizationService` + permission IAM; `resetKoordinat` terkunci mutlak ke `SUPER-ADMIN`. |
| **Foto & Editor** | Lightbox Foto Rumah/Responden + **Image Editor** | `POST /internal/image-editor/save`, `ImageEditorController::save` | ❌ **KRITIS (SECURITY)** | **Tanpa cek IAM/kepemilikan/wilayah**, rawan *path traversal* menimpa file di `storage/public` tanpa validasi MIME gambar & audit trail. Wajib ikuti `kependudukan.photo.edit_own` (`status_code < 3`) / `edit_any`, overwrite path asli + cache-busting `?v=timestamp`. |
| **Tabulasi Data** | Panel Tabulasi Data Bawah & Ringkasan Statistik + **Ekspor CSV/Excel** | `SummaryTable` (`10612`), `SurveyDataTable` (`14547`), `exportSummaryTableCsv` (`11469`, `15385`) | ❌ Duplikat + OOM + PII | 2 kode tabel + 2 fungsi export CSV identik hidup berdampingan; memproses seluruh array RAM JS (lumpuh di 500k) dan tanpa guard `kependudukan.export.data` + `population.export.unmasked`. Wajib disatukan ke Server-Side Paginated + Export CSV/XLSX async. |
| **Log Audit** | `/kependudukan/log` & `/kependudukan/log/blok` | `KependudukanLogPage.php`, `KependudukanBlockLogPage.php`, `routes/web.php:264-265` | ❌ Hardcoded Role | Dikunci mutlak `middleware('role.superadmin')` & `abort(403)` di `mount()`, sehingga admin/pengawas yang diberi izin via IAM tetap tertolak. |

---

### 3.2 Rincian Teknis 11 Bug & Celah Keamanan yang Ditemukan

#### 1. `[CRITICAL-01]` Eskalasi Hak Akses & Korupsi Spasial pada **Edit Koordinat Sekaligus** (`markers/bulk-update`)
- **Bukti Kode**:
  - Frontend (`resources/views/livewire/components/spatial/dynamic-spatial-map.blade.php:1327-1340`): Tombol `#spatial-batch-edit-coords-btn` hanya dibungkus `@unless ($isPimpinan)`. Di sisi lain, `isCurrentUserPimpinan()` (`DynamicSpatialMap.php:459`) memeriksa string `'PIMPINAN'`, padahal role pimpinan resmi di database SIDAK adalah **`WALIKOTA`**. Akibatnya, baik `USER` biasa, `ADMIN-RT`, maupun `WALIKOTA` melihat tombol edit massal ini!
  - Backend (`app/Http/Controllers/Internal/InternalMapDataProviderController.php:1057-1060` → `MapDataController.php:645-650` → `MarkerController.php:140-188`):
    - `InternalMapDataProviderController::bulkUpdateMarkers()` langsung meneruskan request ke `MapDataController::bulkUpdateMarker()` tanpa memeriksa role, permission, ataupun cakupan wilayah!
    - `MapDataController::bulkUpdateMarker()` memanggil `$this->applySuperAdminUser($request)` (baris `647`) yang menyuntikkan objek pengguna tiruan `SUPER-ADMIN` (`superadmin@pekanbaru.go.id`).
    - `MarkerController::bulkUpdate()` lalu langsung menimpa `form_answers.answers->informasi_alamat->koordinat` dan `form_answer_locations` untuk ID survei mana pun di Kota Pekanbaru, sekaligus **melewatkan**:
      1. Recalculation `form_answer_blocks` (`ST_Contains` / `ST_Intersects`), sehingga titik yang digeser keluar/masuk blok tetap tercatat di blok lama!
      2. Update kolom `buildings` (`latitude`, `longitude`, `point_koordinat`, `map_block_id`).
      3. Pencatatan `KependudukanVerificationLog` & riwayat `form_answers.logs`.
      4. Mekanisme `SurveyLifecycleService::resubmitAfterRevision()` bila survei berstatus ditolak.

#### 2. `[CRITICAL-02]` Kebocoran Massal 173.385 NIK Plaintext & Bottleneck CPU AES di `listKoordinat`
- **Bukti Kode**: `app/Http/Controllers/Internal/InternalMapDataProviderController.php:378-386` & `515-528`.
- **Dampak**: Setiap panggilan `listKoordinat` mengambil seluruh baris `kk_anggotas` untuk `5.000` survei sekaligus, memanggil `$cryptoInternal->decryptOrPlaintext(...)` dalam loop PHP untuk setiap anggota KK, lalu mengembalikan `nik` dan `nik_list` dalam format **plaintext 16 digit** ke klien—bahkan untuk user yang **tidak** memiliki `population.view.unmasked` atau untuk survei yang seharusnya berstatus `is_locked` pada `detailKoordinat`. Pada skala 500.000 rumah (±1,5 juta anggota KK), proses dekripsi & pengiriman plaintext ini membakar CPU PHP serta menciptakan risiko kebocoran PII skala kota.

#### 3. `[CRITICAL-03]` Kerentanan *Unauthorized Overwrite* & *Path Traversal* di `ImageEditorController::save`
- **Bukti Kode**: `app/Http/Controllers/ImageEditorController.php:11-58` (`POST /internal/image-editor/save`, `routes/web.php:247`).
- **Dampak**: Setiap user terautentikasi (bahkan `USER`/`WALIKOTA`) dapat mengirim `image_url` berisi path relatif (seperti `/storage/../../../...` atau path gambar survei milik warga/wilayah lain) dan menimpa file di `Storage::disk('public')` dengan payload arbitrary base64 tanpa pengecekan izin IAM (`kependudukan.photo.edit_own` / `kependudukan.photo.edit_any`), tanpa verifikasi scope/status survei terkait, tanpa validasi *canonical realpath* maupun `getimagesizefromstring()`/`image/jpeg`/`image/png` resmi, serta tanpa mencatat log audit.
- **Kebijakan Penyimpanan Resmi (Approved)**: File foto hasil *rotate/crop* **menimpa file pada path asli** di disk `public` agar hemat ruang penyimpanan (tanpa membuat duplikat `_original`), respons API wajib mengembalikan URL dengan parameter **cache-busting timestamp (`?v={unix_ts}`)** agar UI Lightbox & drawer langsung menampilkan hasil edit terbaru, validasi kepemilikan & `status_code < 3` untuk `edit_own`, serta wajib menulis entri `EDIT_FOTO` ke `kependudukan_verification_logs`.

#### 4. `[CRITICAL-04]` Route Internal Langsung `/internal/map-markers/*` & `/internal/map-blocks/*` Tanpa Penjagaan Konsisten
- **Bukti Kode**: `routes/web.php:248-259` (`MarkerController::update`, `bulkUpdate`, `destroy`, `SurveyController::verifyDataWargaPku`, `ShpController::*`).
- **Dampak**: Endpoint `internal/map-markers/*` langsung mengeksekusi `MarkerController` (yang hanya mengecek payload koordinat tanpa IAM permission maupun wilayah user), membuka celah bypass terhadap aturan otorisasi yang ada di `/internal/map-data/*`.

#### 5. `[HIGH-05]` Hilangnya Scoping `ADMIN-RW`/`ADMIN-RT` di `listKoordinat` & Celah Lintas Wilayah pada `updateMarker`
- **Bukti Kode**: `InternalMapDataProviderController.php:122-130` & `898-1055`.
- **Dampak**:
  - Blok scoping `listKoordinat` (baris `122-130`) hanya menyaring `ADMIN-KELURAHAN`, `ADMIN-KECAMATAN`, dan `SURVEYOR`/`USER`. Peran `ADMIN-RW` dan `ADMIN-RT` menerima data koordinat satu kota penuh!
  - Pada `updateMarker` (`baris 918-925`), tidak ada validasi apakah `ADMIN-KECAMATAN`, `ADMIN-KELURAHAN`, `ADMIN-RW`, atau `ADMIN-RT` menggeser titik di dalam wilayah otoritasnya. Selain itu, tabel `buildings` (`latitude`, `longitude`, `point_koordinat`, `map_block_id`) tidak ikut diperbarui dan pergeseran marker berstatus normal tidak masuk ke `kependudukan_verification_logs`.

#### 6. `[HIGH-06]` Hardcoded `SUPER-ADMIN` Lockout yang Mematikan IAM Center & `MapBlockPolicy`
- **Bukti Kode**:
  - `app/Policies/MapBlockPolicy.php:15-22` (`before()` langsung me-return `false` untuk semua user non-`SUPER-ADMIN`).
  - `InternalMapDataProviderController.php:805` (`resetKoordinat`), `1065` (`bulkStoreBlocks`), `1091` (`updateBlock`), `1136` (`destroyBlock`), `1377` (`opdDatasetRecords` `all_dataset`).
  - `KependudukanLogPage.php:67`, `KependudukanBlockLogPage.php:85`, `routes/web.php:264-265` (`middleware('role.superadmin')`).
  - `DynamicSpatialMap.php:411-454` & `surveyor-map-scripts.blade.php:1509, 8623`.
- **Dampak**: Meskipun Super Admin sudah menetapkan permission `map-blocks.*` atau mengaktifkan `IamUserOverride` di menu **IAM Center** (sejalan dengan `docs/modules/geospatial-data-management/09-permissions.md`), seluruh modul Peta Kependudukan tetap memblokir pengguna tersebut.

#### 7. `[HIGH-07]` Silent Failure Pencatatan Log pada `bulkStoreBlocks`
- **Bukti Kode**: `InternalMapDataProviderController.php:1071-1083`.
- **Dampak**: Pembuatan log mengisi key `'actor_id'`, `'actor_name'`, `'description'`, padahal skema tabel `kependudukan_block_logs` memakai `'user_id'`, `'user_name'`, `'user_role'`, `'block_id'`, `'nama_blok'`, `'keterangan'`, `'action'` (seperti terlihat di `updateBlock:1108` & `KependudukanBlockLog::scopeByUser:71`). Exception dari PostgreSQL ditelan oleh `catch (\Throwable $e)` sehingga **aksi menggambar/menambah blok polygon baru tidak pernah tercatat di `/kependudukan/log/blok`**.

#### 8. `[HIGH-08]` Reset Filter Peta Kependudukan Secara Tidak Sengaja (`updateKoordinatSource`)
- **Bukti Kode**: `surveyor-map-scripts.blade.php:5053-5080`.
- **Dampak**: Setelah edit marker atau hapus polygon, `updateKoordinatSource()` tidak mempertimbangkan filter sidebar (`PopulationFilterState` / `currentKependudukanFilters`) sehingga filter kecamatan/kelurahan/PBB/OPD/indikator langsung buyar di layar.

#### 9. `[MEDIUM-09]` Duplikasi Mesin Tabel In-Memory & Fungsi Ekspor CSV Tanpa Penjagaan IAM
- **Bukti Kode**: `SummaryTable` (`surveyor-map-scripts.blade.php:10612–11590`) vs `SurveyDataTable` (`14547–15900`), serta dua deklarasi fungsi bernama sama persis `exportSummaryTableCsv()` pada baris `11469` dan `15385`.
- **Dampak**: Mengunci tab UI dengan dua kode redundan; fungsi kedua menimpa fungsi pertama di lexical scope; tidak memeriksa `kependudukan.export.data` maupun `population.export.unmasked`.

#### 10. `[MEDIUM-10]` Non-SARGable JSONB `ILIKE` pada Filter Wilayah `listKoordinat`
- **Bukti Kode**: `InternalMapDataProviderController.php:135-145` (`orWhereRaw("fa.answers->'informasi_alamat'->>'kecamatan' ILIKE ?")`).
- **Dampak**: Menggagalkan pemanfaatan indeks B-Tree (`idx_fal_kecamatan_kelurahan_fa`) dan memaksa PostgreSQL memindai seluruh tabel `form_answers`.

#### 11. `[LOW-11]` Duplikasi Elemen DOM `id="spatial-logout-global-form"` & Inkonsistensi `PIMPINAN` vs `WALIKOTA`
- **Bukti Kode**: `spatial-map-page.blade.php:37` + `dynamic-spatial-map.blade.php:732`; `DynamicSpatialMap.php:459-498`.
- **Dampak**: `id` HTML duplikat dan ketidakcocokan nama role `WALIKOTA` vs `PIMPINAN` menyebabkan tombol yang seharusnya tersembunyi untuk Walikota tetap muncul di UI.

---

## 4. Arsitektur Integrasi IAM Permission Menyeluruh (`kependudukan_map` + `map_blocks`)

### 4.1 Model Otorisasi Dua Sumbu (`Capability` × `Regional/Ownership Scope`)

Untuk menghilangkan inkonsistensi antar controller, Blade, dan JavaScript, seluruh otorisasi Peta Kependudukan dipusatkan pada satu service baru: **`App\Services\Spatial\SpatialAuthorizationService`** yang mengombinasikan **2 Sumbu Wewenang**:

1. **Sumbu 1 — Capability Permission (via `EffectivePermissionService`)**:
   - Memeriksa hak fitur secara efektif (Role Permission + `IamUserOverride` *allow/deny* + `IamFeatureFlag` + caching per-user).
   - **Larangan Mutlak**: Hapus seluruh pemalsuan user tiruan `$this->applySuperAdminUser($request)` pada endpoint mutasi (`MapDataController::bulkUpdateMarker`, `bulkStoreBlocks`, `updateBlock`, `destroyBlock`, `updateMarker`, `destroyMarker`)! Endpoint internal wajib meneruskan identitas `$actor` asli setelah lolos gerbang IAM.
2. **Sumbu 2 — Regional & Ownership Scope + Strict Server-Side Visibility (`IamUserScope` + Wilayah User + Kepemilikan)**:
   - Seluruh endpoint daftar titik, klaster viewport, pencarian, ekspor, tabulasi data, serta mutasi (`verifikasi`, `tolak`, `reset`, `update-lokasi`, `edit foto`) menerapkan **filter ketat di query SQL backend** (bukan sekadar menyembunyikan di JS):
     - `SUPER-ADMIN`, `WALIKOTA`, `ADMIN` *(atau user dengan `IamUserScope` kota)*: Cakupan seluruh Kota Pekanbaru.
     - `ADMIN-KECAMATAN`: Hanya titik survei di `kecamatan_id`-nya (+ override multi-kecamatan `IamUserScope` jika ada).
     - `ADMIN-KELURAHAN`: Hanya titik survei di `kelurahan_id`-nya.
     - `ADMIN-RW`: Hanya titik survei pada kombinasi `(kelurahan_id, rw)` miliknya — **perbaikan bug**: sebelumnya `detailKoordinat` hanya mengecek `$rowRw === $userRw` tanpa mengecek kelurahan!
     - `ADMIN-RT`: Hanya titik survei pada kombinasi `(kelurahan_id, rw, rt)` miliknya — **perbaikan bug**: wajib cocok `kelurahan_id` + `rw` + `rt`!
     - `USER` / `SURVEYOR`: Hanya memuat titik survei milik dirinya sendiri (`created_by = user.id`), **tetapi tetap melihat layer warna Blok Polygon (`map-blocks.view`: kosong/terisi)** di peta sebagai panduan agar tidak tumpang tindih dengan blok yang sudah didata di lapangan.

> [!IMPORTANT]
> **Kepatuhan Mutlak Aturan `AGENTS.md` (Account Credentials & Password Protection)**:  
> Seeder `KependudukanMapPermissionSeeder` dan pembaruan `MapBlockPermissionSeeder` WAJIB bersifat **aditif & idempoten** (`Permission::firstOrCreate` + `givePermissionTo`), **tanpa** pernah menyentuh, mereset, atau mengubah tabel `users`, password, maupun mencabut `IamUserOverride` yang telah dikonfigurasi administrator di IAM Center.

---

### 4.2 Taksonomi Permission Baru & Pemetaan ke `IamPermissionGroup`

Integrasikan langsung ke `IamPermissionGroup::syncDefaultGroupsAndItems()` (`app/Models/Iam/IamPermissionGroup.php`) agar langsung tampil rapi di **IAM Center → Pengaturan Hak Akses**:

#### A. Grup Baru: `kependudukan_map` (*Peta Kependudukan & Geospasial Warga*, `sort_order: 13`, Total 16 Permissions Granular)

| Permission Key | Deskripsi Fungsional | Aktor / Tombol / Endpoint yang Dikendalikan |
| :--- | :--- | :--- |
| `kependudukan.map.view` | Mengakses halaman & data dasar Peta Kependudukan | Route `GET /kependudukan`, endpoint `/internal/map-data/list-all`, `summary`, `koordinat/viewport*`, `boundary/*` |
| `kependudukan.search.use` | Pencarian spesifik warga/NIK/NOP/PDAM/ID & *Sorot di Peta* | Endpoint `/internal/map-data/search-warga`, tombol **Sorot di Peta**, pencarian sidebar |
| `kependudukan.detail.view` | Membuka rincian rumah & anggota keluarga pada marker | Klik marker, drawer/modal detail rumah, `/internal/map-data/koordinat/detail`, `opd-catalog` |
| `kependudukan.table.view` | Membuka panel Tabulasi Data Bawah & Ringkasan Wilayah | Tab & panel `survey-data-table-panel`, endpoint server-side table `/internal/map-data/table` |
| `kependudukan.export.data` | Mengekspor data tabel peta ke CSV / Excel (`.xlsx`) | Tombol **Ekspor CSV / Excel**, dispatch streaming atau `ExportKependudukanMapJob` *(NIK tetap ter-masking kecuali punya `population.export.unmasked`)* |
| `kependudukan.survey.verify` | Memverifikasi pengajuan survei langsung dari Peta | Tombol **Verifikasi** di drawer/modal, `POST /internal/map-data/koordinat/{id}/verifikasi` (tetap tunduk pada tahap 1/2 & wilayah) |
| `kependudukan.survey.reject` | Menolak pengajuan survei dengan alasan revisi | Tombol **Tolak** di drawer/modal, `POST /internal/map-data/koordinat/{id}/tolak` |
| `kependudukan.survey.reset` | Me-reset status verifikasi/penolakan kembali ke Diajukan | Tombol **Reset Status**, `POST /internal/map-data/koordinat/{id}/reset` *(menggantikan hardcode `SUPER-ADMIN`)* |
| `kependudukan.marker.move_own` | Menggeser posisi 1 koordinat survei milik sendiri **sebelum diverifikasi final (`status_code < 3`)** | Tombol **Edit Posisi Marker** pada titik milik sendiri (`created_by = user.id` dan `status_code < 3`), `PUT /internal/map-data/koordinat/{id}/update-lokasi` |
| `kependudukan.marker.move_any` | Menggeser posisi 1 koordinat survei lintas petugas dalam cakupan wilayah (termasuk data terverifikasi) | Tombol **Edit Posisi Marker** lintas surveyor (dalam cakupan wilayah user), `PUT /internal/map-data/koordinat/{id}/update-lokasi` |
| `kependudukan.marker.bulk_move` | Mengaktifkan mode **Edit Koordinat Sekaligus** (≤ 30 titik viewport) | Tombol `#spatial-batch-edit-coords-btn`, `POST /internal/map-data/markers/bulk-update` + validasi scope & sync `form_answer_blocks` / `buildings` per-titik |
| `kependudukan.photo.edit_own` | Memutar/memotong & menyimpan foto bangunan/responden milik sendiri **sebelum diverifikasi final (`status_code < 3`)** | Tombol **Edit Foto** di Lightbox milik sendiri (`created_by = user.id` & `status_code < 3`) + `POST /internal/image-editor/save` |
| `kependudukan.photo.edit_any` | Memutar/memotong & menyimpan foto bangunan/responden lintas petugas dalam cakupan wilayah | Tombol **Edit Foto** lintas surveyor + `POST /internal/image-editor/save` |
| `kependudukan.layers.opd` | Mengaktifkan Layer Peta Dinamis & Filter Lintas OPD dari Analytics Studio | Endpoint `/internal/map-data/dynamic-layers`, `dynamic-layer/{code}`, filter Bapenda/OPD (top-secret tetap butuh `opd.view.top_secret`) |
| `kependudukan.logs.survey` | Mengakses halaman Audit Trail Log Verifikasi Survei Kependudukan | Route `GET /kependudukan/log` & ekspor log (`KependudukanLogPage`) |
| `kependudukan.logs.block` | Mengakses halaman Audit Trail Log Digitasi Blok Polygon | Route `GET /kependudukan/log/blok` & ekspor log (`KependudukanBlockLogPage`) |

#### B. Integrasi Grup Existing `map_blocks` & `population_hub` di Peta Kependudukan

| Grup & Permission Existing | Perbaikan Integrasi yang Wajib Dilakukan (Final Policy) |
| :--- | :--- |
| `map-blocks.view` | Mengizinkan overlay layer polygon blok di peta & membuka detail blok (`polygon/block/{id}`, MVT tiles). Tetap aktif untuk semua role (termasuk Surveyor/USER sebagai panduan blok kosong/terisi di lapangan). |
| `map-blocks.create` | Menampilkan & mengotorisasi tombol **Gambar Blok Permukiman** (single & batch draw) + `POST /internal/map-data/polygon/bulk-store`. *(Sebelumnya hilang dari `MapBlockPermissionSeeder.php` meski ada di `IamPermissionGroup`, wajib dipastikan ter-seed!)* |
| `map-blocks.update` | Menampilkan & mengotorisasi tombol **Edit Geometri Vertex Blok** & **Edit Info Blok** + `PUT /internal/map-data/polygon/{id}` dalam cakupan wilayah. |
| `map-blocks.delete` | **Satu izin tunggal terpadu**: Pemilik `map-blocks.delete` berhak menghapus **baik blok kosong (`0` survei) maupun blok yang sudah memiliki titik survei (`> 0` survei)**. Dialog konfirmasi menampilkan jumlah titik terdampak; backend dalam `DB::transaction` otomatis melepas relasi `form_answer_blocks`, meng-null-kan `buildings.map_block_id`, menginvalidasi cache tile/summary, dan menulis `KependudukanBlockLog`. `MapBlockPolicy::delete` dan `forceDelete` disatukan menggunakan `map-blocks.delete` (tanpa permission terpisah). |
| `population.view.unmasked` | Menggantikan `canRevealMaskedData()` (`isSuperAdminUser()`) agar tombol mata reveal NIK/NOP mengikuti IAM. |
| `population.export.unmasked` | Menentukan apakah file hasil ekspor CSV/XLSX (`ExportKependudukanMapJob`) berisi NIK plaintext atau NIK ter-masking (`147101******0001`). |
| `opd.view.top_secret` | Menyaring dataset OPD & layer peta berklasifikasi *Sangat Rahasia* pada `opdCatalog` & `dynamicLayers`. |

---

### 4.3 Matriks Default Permission per Role (Final Approved — Postur Ketat / Least-Privilege Default)

> [!NOTE]
> Sesuai kesepakatan tata kelola, postur awal bersifat **ketat (*least-privilege default*)**: fitur berisiko tinggi (kelola blok polygon, reset status verifikasi, bulk edit koordinat, geser/edit foto milik petugas lain, ekspor non-kota, dan audit log peta) secara default **hanya aktif untuk `SUPER-ADMIN`** (dan `kependudukan.export.data` untuk `SUPER-ADMIN` & `ADMIN`). Administrator tetap dapat memberikan atau mencabut izin apa pun kapan saja per role atau per akun via **IAM Center (`IamUserOverride`)** secara *real-time*.

| Permission Key | `SUPER-ADMIN` | `WALIKOTA` | `ADMIN` | `ADMIN-KECAMATAN` | `ADMIN-KELURAHAN` | `ADMIN-RW` | `ADMIN-RT` | `USER` (Surveyor) |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| `kependudukan.map.view` | ✅ Kota | ✅ Kota | ✅ Kota | ✅ Kec | ✅ Kel | ✅ RW | ✅ RT | ✅ Milik Sendiri |
| `kependudukan.search.use` | ✅ Kota | ✅ Kota | ✅ Kota | ✅ Kec | ✅ Kel | ✅ RW | ✅ RT | ✅ Milik Sendiri |
| `kependudukan.detail.view` | ✅ Kota | ✅ Kota | ✅ Kota | ✅ Kec | ✅ Kel | ✅ RW | ✅ RT | ✅ Milik Sendiri |
| `kependudukan.table.view` | ✅ Kota | ✅ Kota | ✅ Kota | ✅ Kec | ✅ Kel | ✅ RW | ✅ RT | ✅ Milik Sendiri |
| `kependudukan.export.data` | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ |
| `kependudukan.survey.verify` | ✅ | ❌ | ✅ | ✅ (Thp 2) | ✅ (Thp 1) | ❌ | ❌ | ❌ |
| `kependudukan.survey.reject` | ✅ | ❌ | ✅ | ✅ (Thp 2) | ✅ (Thp 1) | ❌ | ❌ | ❌ |
| `kependudukan.survey.reset` | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |
| `kependudukan.marker.move_own` | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ (`status_code < 3`) |
| `kependudukan.marker.move_any` | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |
| `kependudukan.marker.bulk_move` | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |
| `kependudukan.photo.edit_own` | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ (`status_code < 3`) |
| `kependudukan.photo.edit_any` | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |
| `kependudukan.layers.opd` | ✅ | ✅ | ✅ | ✅ Kec | ✅ Kel | ❌ | ❌ | ❌ |
| `kependudukan.logs.survey` | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |
| `kependudukan.logs.block` | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |
| `map-blocks.view` | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ (Layer Konteks) |
| `map-blocks.create` | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |
| `map-blocks.update` | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |
| `map-blocks.delete` | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |
| `map-blocks.import` / `export` / `rebuild-relations` | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |

### 4.4 Kontrak Sinkronisasi Backend ↔ Frontend (`_SpatialMapConfig.capabilities`)

`DynamicSpatialMap::render()` menyuntikkan objek ringkas yang dihitung oleh `SpatialAuthorizationService::exportFrontendCapabilities($user)` (contoh untuk role default **`ADMIN-KELURAHAN`**):

```json
{
  "role": "ADMIN-KELURAHAN",
  "scope": { "level": "kelurahan", "kecamatan_id": 12, "kelurahan_id": 45, "rw": null, "rt": null },
  "capabilities": {
    "canViewMap": true,
    "canSearch": true,
    "canViewDetail": true,
    "canViewTable": true,
    "canExportData": false,
    "canRevealUnmasked": false,
    "canExportUnmasked": false,
    "canVerifySurvey": true,
    "canRejectSurvey": true,
    "canResetSurvey": false,
    "canMoveOwnMarker": false,
    "canMoveAnyMarker": false,
    "canBulkMoveMarkers": false,
    "canEditOwnPhoto": false,
    "canEditAnyPhoto": false,
    "canViewOpdLayers": true,
    "canViewSurveyLogs": false,
    "canViewBlockLogs": false,
    "canViewBlocks": true,
    "canCreateBlock": false,
    "canUpdateBlock": false,
    "canDeleteBlock": false
  }
}
```
Seluruh tombol Blade (`@if($capabilities['canCreateBlock'])`), opsi Edit Foto di Lightbox (`canEditOwnPhoto && status_code < 3` / `canEditAnyPhoto`), opsi Geser Marker (`canMoveOwnMarker && status_code < 3` / `canMoveAnyMarker`), dan helper JS (`hasSpatialCap('canDeleteBlock')`) menggunakan objek ini, sedangkan keamanan **tetap divalidasi ulang 100% di sisi backend** pada setiap request API.

---

## 5. Arsitektur Geospasial Skala Tinggi: 100.000–500.000+ Koordinat & 100.000–500.000+ Polygon

> [!IMPORTANT]
> **Prinsip Emas Skala 500k × 500k**: Browser hanya boleh merender **apa yang terlihat di viewport layar saat ini** pada tingkat detail yang sesuai level zoom. Database PostgreSQL + PostGIS menyimpan seluruh 500.000 titik dan 500.000 polygon dengan indeks GiST, lalu mengirimkan data secara adaptif sesuai zoom.

### 5.1 Diagram Arsitektur Hybrid PostGIS MVT + Viewport Streaming

```mermaid
flowchart TD
    Browser["Browser MapLibre GL JS (JS Heap < 120 MB)"]
    Sidebar["Sidebar Filter + Search + Tabulasi Server-Side"]

    subgraph API["Laravel Spatial Data Gateway (IAM Guard + Scope)"]
        AuthSvc["SpatialAuthorizationService (EffectivePermission + IamUserScope)"]
        MvtCtrl["GET /internal/map-blocks/z/x/y.pbf?v=epoch"]
        ClusterCtrl["GET /internal/map-data/koordinat/viewport-clusters"]
        VpCtrl["GET /internal/map-data/koordinat/viewport"]
        TableCtrl["GET /internal/map-data/table (Keyset Paginated)"]
        ExportJob["ExportKependudukanMapJob (TrackedJob Scheduler V.1.0)"]
        MutCtrl["Mutasi Marker/Block/Verif (DB::transaction + Audit Log)"]
    end

    subgraph PG["PostgreSQL + PostGIS (500k+ Koordinat & 500k+ Polygon)"]
        BlocksTbl["map_blocks (geom GiST + survey_count trigger + BBox Tile Invalidation)"]
        LocTbl["form_answer_locations (point_koordinat::geometry GiST Index)"]
        StateTbl["form_answer_workflow_states (Covering Index status_code, is_rejected)"]
        IndicatorSvc["DynamicMapAnalyticsService (indicator_id & OPD Join)"]
    end

    Browser -->|"Zoom >= 14: MVT Vector Tile"| MvtCtrl
    Browser -->|"Zoom < 15: Server Grid Cluster (< 25 KB)"| ClusterCtrl
    Browser -->|"Zoom >= 15: BBox Slim Tuple + AbortController"| VpCtrl
    Sidebar -->|"Tabel Bawah Page 1..N"| TableCtrl
    Sidebar -->|"Export > 500 Baris"| ExportJob
    Browser -->|"Drag / Hapus Blok / Verif"| MutCtrl

    MvtCtrl --> AuthSvc --> BlocksTbl
    ClusterCtrl --> AuthSvc --> LocTbl
    VpCtrl --> AuthSvc --> LocTbl
    VpCtrl --> StateTbl
    VpCtrl --> IndicatorSvc
    MutCtrl -->|"Bump Tile Epoch BBox + setFeatureState"| BlocksTbl
    MutCtrl -->|"Recalc ST_Contains + Sync buildings"| LocTbl
```

### 5.2 Simulasi Kapasitas Memori & Payload (Mengapa Arsitektur Lama Runtuh di >100k)

| Skenario Skala | Payload Jaringan Awal (Arsitektur Lama) | JS Heap Browser (Arsitektur Lama) | Payload Awal (Arsitektur Baru) | JS Heap Browser (Arsitektur Baru) |
| :--- | :--- | :--- | :--- | :--- |
| **Aktual (71k Titik, 1,9k Blok)** | ~85–140 MB JSON | 350–650 MB (puncak >1,2 GB saat hapus blok) | ~180 KB (MVT + Cluster awal) | ~45 MB |
| **100.000 Titik + 100.000 Blok** | ~320 MB JSON + IndexedDB raksasa | **1,4–2,2 GB (Runtuh di Android / Tab OOM)** | ~220 KB | **~55–75 MB** |
| **500.000 Titik + 500.000 Blok** | **> 1,6 GB JSON (Browser / Nginx Timeout)** | **> 5,5 GB (100% `Kode kesalahan: 5`)** | **~250 KB** | **~75–110 MB** |

---

### 5.3 Pilar 1 — 500.000+ Blok Polygon dengan PostGIS MVT (`map_blocks_mvt`) & Zero-Crash Mutation

1. **Aktifkan & Sempurnakan PostGIS MVT Vector Tiles (`/internal/map-blocks/{z}/{x}/{y}.pbf?v={epoch}`)**:
   - Di database saat ini sudah tersedia fungsi `public.map_blocks_mvt(z, x, y, only_with_survey)` dengan guard zoom dan `ST_AsMVT`. Namun ada 3 hal yang perlu ditingkatkan agar sanggup melayani **500.000 blok** tanpa bergantung pada `REFRESH MATERIALIZED VIEW`:
     - **Denormalisasi Terkelola `map_blocks.survey_count` + `status_overlay_code`**: Tambahkan kolom `survey_count integer NOT NULL DEFAULT 0` pada `map_blocks` yang diperbarui secara instan & inkremental oleh **Trigger PostgreSQL** pada `INSERT/UPDATE/DELETE` di `form_answer_blocks` (hanya menyentuh 1–2 `map_block_id` terdampak, O(1) milidetik!). Dengan demikian `map_blocks_mvt()` tidak perlu lagi menjalankan correlated subquery `(SELECT COUNT(*) FROM form_answer_blocks ...)` maupun bergantung pada `mv_map_blocks_viewport` yang mahal saat di-refresh pada 500k baris!
     - **Multi-Tier Zoom & Penyederhanaan Adaptif (Approved)**:
       - **Zoom `< 14`**: Tampilkan hanya Batas Kota/Kecamatan/Kelurahan + **Bubble Cluster Agregat Server-Side** (`koordinat/viewport-clusters`). **0** polygon blok & **0** pin mentah dirender agar antarmuka level kota bersih & super ringan.
       - **Zoom `14`**: Mulai aktifkan **MVT Blok Polygon ter-simplifikasi** (`ST_SimplifyPreserveTopology(ST_Transform(geom, 3857), tolerance)`, ukuran tile `< 100 KB`, dibuka tepat dari guard `z >= 14` di `map_blocks_mvt()` & `getTile()`) dipadukan dengan Bubble Cluster sub-area.
       - **Zoom `>= 15`**: **MVT Blok Polygon presisi penuh** (properti minimal `id`, `kecamatan_slug`, `kelurahan_slug`, `block_name`, `survey_count`, `status_overlay`) dipadukan dengan **Pin Titik Koordinat Asli** per viewport layar.
     - **Regional Scope & Filter Tile**: Untuk role ber-scope wilayah (`ADMIN-KECAMATAN`, `ADMIN-KELURAHAN`), tambahkan filter `kecamatan_slug` / `kelurahan_id` di key cache tile dan klausa `WHERE` MVT sehingga user kelurahan hanya melihat blok miliknya.
2. **Mekanisme Hapus/Edit Blok Instan 0 ms tanpa `Kode kesalahan: 5`**:
   - Gunakan `promoteId: 'id'` pada Vector Tile Source `blocks-mvt` di MapLibre.
   - Saat user menghapus blok `#id`:
     - API `DELETE /internal/map-data/polygon/{id}` mengembalikan `{ deleted_block_id, bbox, reverted_survey_ids, tile_epoch }`.
     - Frontend memanggil `map.setFeatureState({ source: SOURCE_POLYGON, sourceLayer: 'blocks', id: Number(id) }, { deleted: true })`. Paint layer menyembunyikan fitur dengan `['boolean', ['feature-state', 'deleted'], false]` dalam **< 2 ms (tanpa alokasi memori ulang 500k objek!)**.
     - Background tile epoch dinaikkan untuk *tile refresh* halus saat peta digeser; **IndexedDB raksasa `POLYGON_CACHE_KEY` dihapus total** (browser HTTP cache & Redis tile cache menggantikannya secara alami).
3. **Edit Geometri 1 Blok (*Lazy Single Geometry Edit*)**:
   - Saat user mengeklik **"Edit Geometri"** pada 1 blok, frontend memanggil `GET /internal/map-data/polygon/block/{id}` untuk mengambil GeoJSON **khusus 1 polygon tersebut** dan memasukkannya ke `MapboxDraw`, bukan memuat 500.000 polygon ke editor sekaligus!

---

### 5.4 Pilar 2 — 500.000+ Titik Koordinat dengan Multi-Zoom Clustering & Slim BBox Streaming

1. **Zoom `< 15`: Server-Side Spatial Grid Clustering (`GET /internal/map-data/koordinat/viewport-clusters`)**:
   - PostgreSQL menjalankan query agregasi grid spasial di atas bounding box viewport (`ST_MakeEnvelope`):
     ```sql
     SELECT
         FLOOR(ST_X(fal.point_koordinat::geometry) / :gridSize) AS gx,
         FLOOR(ST_Y(fal.point_koordinat::geometry) / :gridSize) AS gy,
         AVG(ST_Y(fal.point_koordinat::geometry)) AS lat,
         AVG(ST_X(fal.point_koordinat::geometry)) AS lng,
         COUNT(*) AS point_count,
         COUNT(*) FILTER (WHERE COALESCE(fws.status_code, 1) = 3 AND NOT COALESCE(fws.is_rejected, false)) AS verified_count,
         COUNT(*) FILTER (WHERE COALESCE(fws.is_rejected, false)) AS rejected_count
     FROM form_answer_locations fal
     JOIN form_answers fa ON fa.id = fal.form_answer_id AND fa.deleted_at IS NULL
     LEFT JOIN form_answer_workflow_states fws ON fws.form_answer_id = fa.id
     WHERE fal.point_koordinat::geometry && ST_MakeEnvelope(:minLng, :minLat, :maxLng, :maxLat, 4326)
     GROUP BY gx, gy
     LIMIT 600;
     ```
   - Hasil untuk seluruh Kota Pekanbaru pada `500.000` titik hanya berkisar **150–500 objek cluster (< 25 KB JSON)** dengan waktu eksekusi ~15–45 ms. Klik cluster langsung melakukan `flyTo` / zoom-in otomatis.
2. **Zoom `>= 15`: Slim Viewport BBox Streaming (`GET /internal/map-data/koordinat/viewport`)**:
   - Frontend mengirim `bbox`, `zoom`, dan seluruh filter aktif sidebar (`kecamatan_id`, `kelurahan_id`, `rw`, `rt`, `status`, `petugas`, `block_mode`, `pbb_status`, `opd_filters`, `indicator_id`, `search`).
   - Backend menggunakan indeks GiST `&& ST_MakeEnvelope(...)` dengan **Slim Payload** (~50 byte/titik):
     - Hanya mengembalikan field visual esensial: `id`, `lng`, `lat`, `status_survey`, `status_penolakan`, `out_of_block`, `pbb_flag`, `marker_icon`, `map_block_id`.
     - **TIDAK ada** `raw_item`, **TIDAK ada** dekripsi NIK (`nik`/`nik_list`), **TIDAK ada** teks alamat/foto panjang!
   - Manajemen memori & jaringan klien:
     - Gunakan `AbortController` agar pan/zoom cepat membatalkan request viewport sebelumnya.
     - Terapkan **LRU Cache in-memory di JS (maksimal 8.000–12.000 fitur)** dengan penggabungan *sliding viewport* tanpa pernah menahan ratusan ribu titik di RAM.
     - Batasi `limit` per viewport (misalnya maksimal `4.000` titik pada zoom `15–16`, penuh hingga `6.000` pada zoom `>= 17`); jika masih terpotong (*dense area*), sisakan marker padat atau tampilkan indikator zoom-in.
3. **Deep-Link & Pencarian "Sorot di Peta" pada Skala 500k**:
   - Pencarian ID Survey, ID Blok, Nama, NIK, NOP, atau PDAM dilakukan langsung ke endpoint backend `search-warga` (atau dengan indeks `person_nik_hash` / `kk_anggotas` / `buildings.survey_pbb_nop`).
   - Ketika user klik **Sorot di Peta** atau membuka URL `?focus_answer=27271&lat=...&lng=...&indicator_id=...`:
     - Sistem langsung `flyTo` ke koordinat target pada zoom `18–19`.
     - Titik target selalu disuntikkan sebagai fitur prioritas ke source highlight radar pulse (`.kependudukan-active-marker-container`) bahkan sebelum stream viewport selesai!

---

### 5.5 Pilar 3 — Tabel Server-Side Terpadu & Ekspor Asinkron Scheduler Task V.1.0 (CSV & `.xlsx`)

Sesuai standar **Modular & Parameterized Reusable Table Component**, **Canonical Custom Table Pagination**, dan **Bulk Action Scheduler Task V.1.0 (`AGENTS.md`)**:
1. **Unifikasi Tabel Panel Bawah (`SummaryTable` + `SurveyDataTable` → 1 Server-Side Paginated Engine)**:
   - Hapus kedua engine array JS lama yang memfilter/menyortir di memori klien.
   - Panel bawah secara default memuat **seluruh data sesuai Filter Sidebar & Scope User secara Server-Side Paginated** (`GET /internal/map-data/table` / Livewire `WithCustomPagination` + `WithTableFilter` dengan pilihan `10 / 25 / 50 / 100` baris per halaman), **ditambah toggle opsional *"Filter Area Layar Peta (Viewport)"*** untuk mengerucutkan tabel hanya ke bounding box layar saat ini bila dibutuhkan operator.
   - Mendukung penuh filter `?indicator_id=` dan klik baris langsung memanggil *flyTo + highlight radar pulse* + buka drawer detail.
2. **Ekspor Dual-Format (CSV & Excel `.xlsx`) dengan Scheduler Task V.1.0**:
   - **Data `<= 500` baris**: Ekspor streaming langsung format **CSV** atau **Excel (`.xlsx`)** yang terotorisasi backend (`kependudukan.export.data`).
   - **Data `> 500` baris (hingga 500.000 baris)**: WAJIB didorong ke antrean asinkron via **`ExportKependudukanMapJob extends TrackedJob`** + trait `WithJobProgress` + komponen `<x-custom.job-progress-overlay />`:
     - Mendukung pilihan output format **`csv`** maupun **`xlsx`** di tombol ekspor.
     - Memproses query dengan `chunkById(1000)` secara hemat memori (`O(1) RAM PHP`) ke file `.csv` / `.xlsx` di storage terproteksi.
     - Memeriksa hak `population.export.unmasked`: jika **tidak** memiliki izin tersebut, seluruh NIK & NOP dalam file ekspor otomatis di-masking di server sebelum ditulis ke disk!
     - Mencatat riwayat ke `ScheduledTaskLog` agar terpantau transparan di menu **Scheduler Monitor**.

---

### 5.6 Pilar 4 — Rencana Migrasi & Indexing PostgreSQL/PostGIS untuk 500k+ Baris

| Target Tabel & Nama Indeks / Kolom Baru | Definisi PostgreSQL / PostGIS | Alasan Teknis & Dampak pada Skala 500k+ |
| :--- | :--- | :--- |
| `form_answer_locations` → **`idx_fal_geom_4326_gist`** | `CREATE INDEX CONCURRENTLY idx_fal_geom_4326_gist ON form_answer_locations USING gist ((point_koordinat::geometry)) WHERE point_koordinat IS NOT NULL;` | Kolom `point_koordinat` saat ini bertipe `geography`. Operator BBox cepat `&& ST_MakeEnvelope(..., 4326)` dan `ST_SnapToGrid` beroperasi di `geometry`; tanpa functional GiST index ini, query BBox tetap melakukan *sequential scan*! |
| `buildings` → **`idx_buildings_geom_4326_gist`** | `CREATE INDEX CONCURRENTLY idx_buildings_geom_4326_gist ON buildings USING gist ((point_koordinat::geometry)) WHERE point_koordinat IS NOT NULL;` | Mempercepat pencocokan bangunan terdekat dan layer spasial gedung pada 500k entitas. |
| `map_blocks` → kolom **`survey_count`** + Trigger | `ALTER TABLE map_blocks ADD COLUMN survey_count integer NOT NULL DEFAULT 0;` + trigger `AFTER INSERT OR DELETE OR UPDATE ON form_answer_blocks` | Mengeliminasi `COUNT(*)` subquery per blok dan ketergantungan `REFRESH MATERIALIZED VIEW` pada 500k polygon ketika `map_blocks_mvt()` dipanggil. |
| `form_answer_workflow_states` → **`idx_fws_fa_status_rejected`** | `CREATE INDEX CONCURRENTLY idx_fws_fa_status_rejected ON form_answer_workflow_states (form_answer_id, status_code, is_rejected);` | Mendukung *Index-Only Scan* untuk seluruh query cluster, viewport, dan kartu metrik status. |
| `form_answer_locations` → Refactor Filter SARGable | Ubah filter nama kec/kel di `listKoordinat` dari `orWhereRaw("answers->>... ILIKE")` menjadi pemetaan ID via tabel master `kecamatan`/`kelurahan` (`WHERE fal.kecamatan_id = ?`) | Mengubah waktu filter wilayah 500k baris dari ratusan/ribuan ms (*seq scan*) menjadi `< 5 ms` (*bitmap index scan* via `idx_fal_kecamatan_kelurahan_fa`). |

---

### 5.7 Pilar 5 — Dekomposisi Monolit 16.073 Baris ke Vite ES Modules & Dual-Theme Compliance

Mematuhi aturan **`frontend-code-organization.md`**, **`dark-mode-standard.md`**, dan **`select2-standards.md`** di `AGENTS.md`:
1. **Modularisasi `resources/views/livewire/public/surveyor-map-scripts.blade.php` (`16.073` baris)**:
   - Pecah secara bertahap menjadi modul ES terkompilasi Vite di `resources/js/modules/spatial/`:
     - `spatial-auth.js` (`hasSpatialCap`, masking PII berbasis IAM `canRevealUnmasked`, state scope),
     - `spatial-mvt-blocks.js` (MVT vector tile source/layers, `setFeatureState` hapus/edit instan, lazy single-block geometry loader),
     - `spatial-viewport-points.js` (Server grid clusters zoom `< 15`, BBox streaming zoom `>= 15`, `AbortController`, LRU cache, zero `raw_item`),
     - `spatial-highlight-pulse.js` & `kependudukan-deep-link.js` (unified dual-radar-wave pulse + URL hydration),
     - `spatial-batch-marker-editor.js` (Batch edit <= 30 titik dengan konfirmasi diff & atomic commit),
     - `spatial-data-table.js` (satu engine tabel server-side terpaginasi + trigger `ExportKependudukanMapJob`).
   - Pindahkan seluruh blok `<style>` raksasa di `surveyor-map-scripts.blade.php` ke `resources/css/modules/spatial-kependudukan.css`.
2. **Kepatuhan UI/UX SIDAK**:
   - Seluruh modal, drawer, panel tabulasi, dan Select2 di dalam modal WAJIB mendukung Light Mode & **5 Quad-Ancestor Dark Mode Selectors** (`.dark-mode`, `[data-theme="dark"]`, `[data-bs-theme="dark"]`, `html.dark-mode`, `body.dark-mode`) serta Select2 aktif kotak pencarian (`minimumResultsForSearch: 0`, `dropdownParent`).
   - Seluruh tombol aksi Livewire & modal ekspor mematuhi **Anti-Premature Loading** (`wire:target` spesifik, `style="display: none;"`, tanpa `.d-flex`/`.d-inline-flex` langsung pada elemen `wire:loading`).

---

## 6. Roadmap Implementasi Bertahap, Strategi Testing & Keputusan Konfirmasi

### 6.1 Roadmap 3 Fase

| Fase | Fokus Utama | Deliverable Kunci & Kriteria Lulus |
| :--- | :--- | :--- |
| **Fase 1 (Darurat: Crash, Security & Full IAM)** | Hentikan crash `Kode kesalahan: 5`, tutup seluruh celah keamanan/korupsi data & aktifkan IAM Center sepenuhnya | 1. Hapus `raw_item` dari `parseCoordinateFeatures()`, cegah double unfiltered `setData()`, hapus unawaited `dbSet(POLYGON_CACHE_KEY)` & sinkronkan cleanup DB transaksi pada `destroyBlock`/`ShpController::destroy`.<br>2. Hapus `applySuperAdminUser()` pada mutasi marker/blok; buat **`SpatialAuthorizationService`**.<br>3. Tambahkan grup IAM **`kependudukan_map`** + perbaiki `MapBlockPolicy` + seed `KependudukanMapPermissionSeeder` (aman/idempoten tanpa mengubah password user).<br>4. Perbaiki `markers/bulk-update` (validasi IAM & scope per titik + recalc `form_answer_blocks` + sync `buildings` + tulis `KependudukanVerificationLog`).<br>5. Hilangkan dekripsi/leak NIK dari `listKoordinat`; amankan `ImageEditorController::save` + route `map-markers/*` & `map-blocks/*`; perbaiki logging `bulkStoreBlocks`; samakan role `WALIKOTA` & `PIMPINAN`; hapus duplikat `#spatial-logout-global-form`. |
| **Fase 2 (High-Scale 500k Geospatial Engine)** | Performa konstan `< 120 MB` RAM untuk **500k titik × 500k polygon** | 1. Migrasi `CONCURRENTLY` index `idx_fal_geom_4326_gist`, `idx_buildings_geom_4326_gist`, `idx_fws_fa_status_rejected`, kolom & trigger `map_blocks.survey_count`.<br>2. Optimalkan & aktifkan PostGIS MVT `/internal/map-blocks/{z}/{x}/{y}.pbf` dengan epoch invalidation + `setFeatureState` + on-demand single-block geometry editor.<br>3. Implementasi `koordinat/viewport-clusters` (`z < 15`) & `koordinat/viewport` (`z >= 15`) + LRU cache + `AbortController` dengan paritas penuh seluruh filter sidebar & `?indicator_id=`. |
| **Fase 3 (Tabel Server-Side, Export Async & Vite Modularization)** | Stabilitas jangka panjang & kebersihan frontend | 1. Ganti dual in-memory table dengan 1 tabel server-side terpaginasi (`WithCustomPagination`) + `ExportKependudukanMapJob` (`TrackedJob` + `<x-custom.job-progress-overlay />` + `ScheduledTaskLog`).<br>2. Dekomposisi `surveyor-map-scripts.blade.php` ke `resources/js/modules/spatial/*` & `spatial-kependudukan.css` via `npm run build`. |

### 6.2 Strategi Pengujian Otomatis (`tests/Feature/Spatial/`)

Sesuai aturan `AGENTS.md` (*Strict Testing Password & Account Protection*):
- Seluruh test WAJIB membungkus DB dengan `Illuminate\Foundation\Testing\DatabaseTransactions` dan membuat akun uji terisolasi lewat `User::factory()->create()`, **tanpa pernah menyentuh atau mengubah password akun admin/pengguna yang ada di database**.
- Skenario Feature & Security Test yang wajib dibuat dan lulus:
  1. **`KependudukanIamAuthorizationTest`**:
     - `USER` / `WALIKOTA` / `ADMIN-KELURAHAN` ditolak (`403`) saat menembak `POST /internal/map-data/markers/bulk-update` tanpa `kependudukan.marker.bulk_move`, dan ditolak saat menggeser titik di luar wilayah kec/kel/RW/RT-nya.
     - Pemberian izin `map-blocks.*` atau `kependudukan.*` kepada non-`SUPER-ADMIN` melalui Role Permission atau `IamUserOverride` benar-benar membuka tombol di `_SpatialMapConfig.capabilities` dan endpoint terkait (termasuk `/kependudukan/log` dan `/kependudukan/log/blok`).
     - `ImageEditorController::save` menolak `403` user tanpa `kependudukan.photo.edit_own` / `edit_any`, menolak edit foto survei `USER` yang sudah berstatus `status_code >= 3`, menolak traversal `../`, menolak MIME non-gambar, menimpa path asli tanpa duplikasi file, mengembalikan URL cache-busting `?v=`, dan menulis log `EDIT_FOTO`.
     - `listKoordinat`, `viewport-clusters`, & `viewport` tidak mengembalikan `nik` / `nik_list` plaintext dan menegakkan filter ketat di SQL per role (Kec/Kel/RW/RT & `USER` own-only).
  2. **`KependudukanMutationIntegrityTest`**:
     - `destroyBlock` mengizinkan pemilik tunggal `map-blocks.delete` menghapus blok kosong maupun blok berisi survei, melepas `form_answer_blocks`, me-reset `buildings.map_block_id = null`, memperbarui `map_blocks.survey_count`, serta mencatat `KependudukanBlockLog`.
     - `bulkStoreBlocks` berhasil menulis baris ke `kependudukan_block_logs` dengan kolom valid (`user_id`, bukan `actor_id`).
     - `updateMarker` (menegakkan guard `status_code < 3` untuk `move_own`) & `bulkUpdateMarkers` memperbarui `form_answers`, `form_answer_locations`, `buildings` (`latitude`, `longitude`, `map_block_id`), relasi `form_answer_blocks`, `KependudukanVerificationLog`, serta status penolakan jika sebelumnya ditolak.
  3. **`KependudukanHighScaleSpatialTest`**:
     - `viewport-clusters` mengembalikan agregasi akurat di dalam BBox dan tetap menghormati `indicator_id` & scope user.
     - `viewport` mengembalikan slim tuple payload tanpa `raw_item` maupun `nik`.
     - Endpoint MVT `.pbf` merespons `200`/`204` dengan header `application/vnd.mapbox-vector-tile` yang valid mulai zoom `>= 14`.
     - Ekspor CSV & Excel (`.xlsx`) menegakkan `kependudukan.export.data` dan `population.export.unmasked`.

---

### 6.3 Rekap Keputusan Arsitektur & Kebijakan Final (Hasil Alignment `/grill-me`)

Seluruh 8 cabang desain teknis dan kebijakan tata kelola IAM di bawah ini sudah **dikonfirmasi dan dikunci** sebagai acuan tunggal implementasi Fase 1–3:

| No | Topik Keputusan | Keputusan Final yang Dikunci |
| :--- | :--- | :--- |
| **1** | **Aturan Hapus Blok Polygon Berisi Survei** | **Satu izin terpadu (`map-blocks.delete`)**: siapa pun yang memiliki `map-blocks.delete` berhak menghapus blok kosong maupun blok berisi survei; dialog menampilkan jumlah titik terdampak dan transaksi backend otomatis melepas relasi `form_answer_blocks` serta meng-null-kan `buildings.map_block_id`. |
| **2** | **Default Role `ADMIN` (Kota)** | **Postur ketat (Least-Privilege Default)**: `ADMIN` secara default mendapat `kependudukan.export.data`, `verify`, `reject`, dan `layers.opd`. Seluruh izin sensitif (`map-blocks.create/update/delete`, `reset`, `bulk_move`, `move_any`, `edit_any`, `logs.*`) **default OFF untuk non-`SUPER-ADMIN`** dan hanya aktif jika diberikan lewat **IAM Center**. |
| **3** | **Geser 1 Titik & Edit Foto (Wilayah & Surveyor)** | **Sangat ketat**: `kependudukan.marker.move_any` & `kependudukan.photo.edit_any` default hanya `SUPER-ADMIN`. `USER` (Surveyor) tetap mendapat `kependudukan.marker.move_own` dan `kependudukan.photo.edit_own` **hanya untuk survei miliknya selama belum terverifikasi final (`status_code < 3`)**. |
| **4** | **Visibilitas Titik & Blok di Peta** | **Filter ketat di query server**: Admin Kec/Kel/(Kelurahan+RW)/(Kelurahan+RW+RT) hanya memuat titik di wilayah kewenangannya; `USER` hanya memuat titik miliknya sendiri **+ tetap melihat layer warna Blok Polygon (`map-blocks.view`)** sebagai panduan lapangan. |
| **5** | **Penyimpanan Hasil Edit Foto (`ImageEditor`)** | **Timpa file pada path asli** di disk `public` (hemat storage) + respons menyertakan URL ber-**cache-busting timestamp (`?v=...`)** + validasi MIME gambar nyata, otorisasi IAM/wilayah, dan pencatatan log audit `EDIT_FOTO`. |
| **6** | **Multi-Tier Zoom Rendering (500k Scale)** | **`z < 14`**: Batas wilayah + Bubble Cluster server (`viewport-clusters`). **`z = 14`**: MVT Blok Polygon ter-simplifikasi + Bubble Cluster. **`z >= 15`**: MVT Blok Polygon presisi penuh + Pin Titik Koordinat Asli per viewport layar (`viewport`). |
| **7** | **Tabulasi Data Bawah & Format Ekspor** | Tabel **Server-Side Paginated** memuat seluruh data sesuai Filter Sidebar & Scope User + **toggle opsional *"Filter Area Layar Peta (Viewport)"***; mendukung ekspor **CSV & Excel (`.xlsx`)** dengan **Scheduler Task V.1.0 (`ExportKependudukanMapJob`)** untuk `> 500` baris. |
| **8** | **Izin Default Layer OPD & Ekspor Data** | **`kependudukan.export.data`** default **hanya `SUPER-ADMIN` & `ADMIN`** (role lain default OFF sampai di-grant di IAM Center); **`kependudukan.layers.opd`** aktif default untuk `SUPER-ADMIN`, `WALIKOTA`, `ADMIN`, `ADMIN-KECAMATAN`, `ADMIN-KELURAHAN`. |

> [!TIP]
> Dokumen ini berstatus **Final Approved v1.0** dan siap dieksekusi bertahap mulai dari **Fase 1 (Perbaikan Crash `Kode kesalahan: 5`, Patching 4 Celah Keamanan/Korupsi Data, & Integrasi IAM Center + Feature Tests)** begitu Anda memberikan persetujuan eksekusi kode.
