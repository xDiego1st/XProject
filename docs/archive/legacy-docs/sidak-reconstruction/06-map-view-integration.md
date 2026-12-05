# Map View Integration Report: SIDAK (`/kependudukan`)

**Aplikasi:** SIDAK (Sistem Informasi Data Kependudukan Kota Pekanbaru)  
**Sumber Referensi Desain:** CCTV-MAP (`/kependudukan`)  
**Mesin Peta:** MapLibre GL JS + PostGIS Vector Tiles (MVT)  
**Status:** 100% Selesai & Beroperasi Langsung dari Database Lokal (`db_sidak`)

---

## 1. Arsitektur Pemetaan Baru (Zero External Proxy)

Pada implementasi CCTV-MAP sebelumnya, halaman peta kependudukan memanggil API eksternal server Surveyor melalui network HTTP proxy atau token eksternal.

Dalam arsitektur **SIDAK**, seluruh aliran data peta dialihkan **100% langsung ke backend lokal** melalui controller `InternalMapDataProviderController`:

```
[Browser / Klien]
       |
       | 1. HTTP GET /kependudukan
       v
[Livewire: SpatialMapPage & DynamicSpatialMap]
       |
       | 2. Muat Aset JS: resources/js/spatial-map.js (MapLibre GL + Turf.js)
       v
[Peta Interaktif MapLibre GL JS]
       |
       +---> A. Boundary GeoJSON: /internal/map-data/boundary/{kota|kecamatan|kelurahan}
       |        (Membaca database/data/14.71_*.geojson langsung)
       |
       +---> B. Vector Tiles (MVT): /internal/map-blocks/{z}/{x}/{y}.pbf
       |        (PostGIS function map_blocks_mvt() merender poligon persil instan)
       |
       +---> C. Titik Warga (Cluster): /internal/map-data/koordinat/list
       |        (Query geometry && ST_MakeEnvelope dengan filter status)
       |
       +---> D. Agregasi Statistik: /internal/map-data/summary
                (DashboardSummaryMvService membaca MV kependudukan lokal)
```

---

## 2. Fitur Peta yang Terintegrasi Penuh

| Fitur Peta | Implementasi di SIDAK | Sumber Komponen |
|---|---|---|
| **Peta Dasar (Basemaps)** | Google Satellite, Carto Positron, OpenStreetMap, ESRI Topo | `dynamic-spatial-map.blade.php` |
| **Layer Batas Wilayah** | Kota Pekanbaru, 15 Kecamatan, 83 Kelurahan (Border & Fill) | `database/data/14.71_*.geojson` |
| **Vector Tiles Poligon Persil** | Binary Protocol Buffers (`.pbf`) via `map_blocks_mvt(z, x, y)` | `db_sidak` PostGIS Native |
| **Pewarnaan Status Persil** | Abu-abu (kosong), Hijau (1 survei), Biru (multi survei), Merah (tumpang tindih) | PostGIS MVT properties |
| **Clustering Marker Warga** | Titik rumah tinggal ter-cluster otomatis berdasarkan kepadatan zoom | MapLibre GeoJSON cluster engine |
| **Popup Profil Warga** | Nama KK, NIK, Alamat RT/RW, Jumlah Jiwa, Status Verifikasi, & Foto Rumah | `SpatialMapPage.php` + AJAX detail |
| **Tindakan Verifikasi Langsung** | Tombol Verifikasi, Reset, Tolak, dan Ubah Lokasi GPS dari Peta | `InternalMapDataProviderController` |
| **Filter Multi-Kriteria** | Filter Status Survei, Status Penolakan, Status Kesejahteraan, Daya PLN, PDAM | `KependudukanFilterSidebar` |
| **Sidebar Log Aktivitas** | `/kependudukan/log` & `/kependudukan/log/blok` | `KependudukanLogPage` |
| **Mode Layar Penuh (Fullscreen)** | Dedicated fullscreen map container responsif | `layouts/map-fullscreen.blade.php` |

---

## 3. Optimasi Kinerja PostGIS & MVT

1. **Fungsi Spasial Database Native (`map_blocks_mvt`):**
   - Menggunakan `ST_TileEnvelope(z, x, y)` dan `ST_AsMVTGeom` untuk mengonversi geometri WGS84 menjadi koordinat petak tile Web Mercator (4096 grid) dalam hitungan milidetik.
   - Deteksi irisan poligon (`ST_Intersects` dan `ST_Intersection`) dilakukan langsung pada level PostGIS untuk menandai poligon bermasalah (`has_overlap = true`).
2. **Kompilasi Aset Frontend (Vite):**
   - Berkas `resources/js/spatial-map.js` telah terkompilasi bersama `maplibre-gl`, `@turf/turf`, dan worker `maplibre-gl-worker-ad1e2886.js` ke dalam `public/build/assets/` dengan ukuran teroptimasi.
3. **Penyimpanan Cache:**
   - Ringkasan statistik peta dicache selama 5 menit via Redis/Cache facade (`internal_map_summary_mv_*`).
