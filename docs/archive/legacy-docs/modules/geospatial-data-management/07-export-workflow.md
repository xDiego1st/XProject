# 07. Alur Kerja Ekspor GeoJSON

## 1. Spesifikasi Ekspor
- Format standar: **GeoJSON FeatureCollection** sesuai standar IETF RFC 7946.
- Koordinat SRID: **WGS 84 (`EPSG:4326`)** `[longitude, latitude]`.
- Kolom `properties`: Menyertakan `id`, `block_name`, `kecamatan_slug`, `kelurahan_slug`, `kelurahan_id`, `rw`, `rt`, `unique_hash`, dan metadata asli dari JSONB.
- Kolom `geometry`: Mengonversi polygon fisik PostGIS menggunakan `ST_AsGeoJSON(geom)`.

## 2. Pilihan Lingkup Ekspor
1. **Seluruh Kota Pekanbaru**: Mengunduh seluruh polygon yang tersimpan di `map_blocks`.
2. **Berdasarkan Kecamatan**: Menyaring polygon berdasarkan `kecamatan_slug`.
3. **Berdasarkan Kelurahan**: Menyaring polygon berdasarkan `kelurahan_id` atau `kelurahan_slug`.
4. **Berdasarkan RW / RT**: Menyaring polygon hingga level RW spesifik.
5. **Berdasarkan Hasil Filter Aktif**: Mengunduh data sesuai kata kunci pencarian dan filter yang sedang diterapkan di antarmuka tabel.
6. **Berdasarkan Pilihan Manual (Selected IDs)**: Mengunduh kumpulan polygon yang dicentang secara langsung oleh administrator.

## 3. Optimasi Performa & Streaming
Untuk volume ribuan feature, sistem menggunakan streaming download (`StreamedResponse`) menggunakan Eloquent chunking atau cursor guna mencegah konsumsi memori berlebih.
Penamaan berkas otomatis informatif:
`map_blocks_pekanbaru_{filter}_{tanggal}.geojson`
Contoh: `map_blocks_binawidya_delima_2026-11-20.geojson`.
