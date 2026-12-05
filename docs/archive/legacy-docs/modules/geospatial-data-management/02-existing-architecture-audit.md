# 02. Audit Arsitektur Existing

## 1. Audit Implementasi Referensi (Surveyor Legacy)
Pada implementasi warisan (`app/Console/Commands/ImportGeojsonBlocks.php` dan `ImportSHPBlocks.php`), ditemukan pola arsitektur berikut:
- **Format GeoJSON**: Membaca berkas JSON yang memiliki array `features` atau berupa array langsung dari feature.
- **Pembersihan Bersyarat**: Command lama menggunakan pola pembersihan seluruh kelurahan (`MapBlock::where('kelurahan_id', $kelId)->delete()`) jika opsi `--only-new` tidak diaktifkan. Pola ini berbahaya untuk aplikasi UI dan telah diganti menjadi kebijakan **Insert-Only Default** dengan perlindungan integritas relasi.
- **Algoritma Unique Hash**:
  - Legacy GeoJSON: `hash('sha256', $kelId . '|' . $geometryHash)` di mana `$geometryHash = hash('sha256', json_encode($geometry))`.
  - Legacy SHP: `md5($kecamatanSlug . '|' . $kelurahanSlug . '|' . $rw . '|' . $rt . '|' . md5(geom))`.
  - Sistem SIDAK mempertahankan kompatibilitas dengan memeriksa kombinasi hash dan spasial PostGIS `ST_Equals`.
- **Bounding Box**: Dihitung dari koordinat min/max (latitude dan longitude) untuk mengisi `min_lat`, `max_lat`, `min_lng`, `max_lng`.

## 2. Audit Skema Database `map_blocks`
- **Tabel**: `map_blocks`
- **SRID Geometri**: `4326` (WGS 84, Lat/Lng).
- **Tipe Kolom `geom`**: `geometry(Polygon,4326)`. MultiPolygon dikonversi/diekstrak ke Polygon pertama yang valid (`ST_GeometryN(ST_MakeValid(geom), 1)`).
- **Index**: GiST index `map_blocks_geom_gix` pada kolom `geom`, B-Tree index pada `unique_hash` (UNIQUE), `kelurahan_id`, `kecamatan_slug`, `kelurahan_slug`.
- **Relasi Foreign Key**: Direferensikan oleh `form_answer_blocks.map_block_id` dengan foreign key constraint.

## 3. Audit Relasi Form Answer (`form_answer_blocks`)
- `SurveyBlockSyncService.php` menggunakan query PostGIS:
  ```sql
  INSERT INTO form_answer_blocks (form_answer_id, form_id, map_block_id, created_at, updated_at)
  SELECT fal.form_answer_id, fal.form_id, mb.id, NOW(), NOW()
  FROM form_answer_locations fal
  JOIN map_blocks mb ON ST_Intersects(mb.geom, fal.point_koordinat::geometry)
  ON CONFLICT (form_answer_id, map_block_id) DO NOTHING;
  ```
- Ini menegaskan bahwa relasi titik terhadap polygon blok menggunakan `ST_Intersects`, dengan perlindungan duplikasi `ON CONFLICT (form_answer_id, map_block_id) DO NOTHING`.
