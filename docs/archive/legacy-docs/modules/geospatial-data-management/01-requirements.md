# 01. Kebutuhan Sistem & Spesifikasi Modul

## 1. Tujuan
Menyediakan sistem manajemen data spasial polygon blok bangunan terintegrasi berbasis web bagi Super-Admin dan staf berwenang di lingkungan Pemerintah Kota Pekanbaru, tanpa perlu mengeksekusi artisan command manual.

## 2. Prinsip Keamanan & Integritas Data
1. **Zero Data Loss**: Data polygon existing yang sudah tersimpan di tabel `map_blocks` tidak boleh terhapus atau tertimpa saat pengguna mengunggah berkas GeoJSON baru.
2. **Referential Integrity**: Relasi dengan tabel `form_answer_blocks` wajib dipertahankan; tidak diperbolehkan melakukan operasi cascade delete terhadap pendataan warga.
3. **Insert-Only Default**: Strategi impor default adalah `insert_only` (hanya menambah polygon baru dan melewati duplikat secara aman).
4. **Isolated Metadata**: Semua audit impor disimpan di tabel terpisah (`map_block_import_batches`, `map_block_import_items`, `map_block_import_mappings`).

## 3. Fitur Utama
- **Overview & Metrik**: Menampilkan statistik total polygon, cakupan kecamatan, kelurahan, RW, RT, polygon terhubung pendataan, serta riwayat impor terakhir.
- **Data Table Polygon**: Data table responsif dengan reusable custom pagination, filter kecamatan/kelurahan/RW/RT, detail modal visual, dan pencegahan penghapusan blok berelasi.
- **Wizard Impor GeoJSON (7 Tahap)**:
  1. *Upload*: Validasi MIME, ekstensi `.geojson`/`.json`, dan ukuran berkas.
  2. *Analisis*: Deteksi jumlah feature, Polygon vs MultiPolygon, geometri invalid, bounding box, dan perkiraan duplikasi.
  3. *Mapping Properti*: Pemetaan field GeoJSON ke kolom `map_blocks` (nama blok, RW, RT, properti metadata) dengan fitur simpan preset.
  4. *Rekonsiliasi Wilayah*: Normalisasi toponimi, exact match, fuzzy matching, dan manual mapping kecamatan/kelurahan.
  5. *Validasi & Duplikasi*: Pemeriksaan `unique_hash`, duplikasi spasial PostGIS `ST_Equals`, duplikasi internal berkas, dan konflik metadata.
  6. *Preview*: Tabel pratinjau feature yang siap/dilewati dan peta interaktif MapLibre GL.
  7. *Konfirmasi*: Pemilihan strategi impor dan peluncuran proses batch/background.
- **Ekspor GeoJSON**: Ekspor seluruh atau sebagian polygon (berdasarkan kecamatan, kelurahan, RW, filter aktif, atau pilihan manual) ke format standar GeoJSON RFC 7946.
- **Sinkronisasi Relasi Spasial**: Fitur terpisah untuk mencocokkan titik `form_answer_locations.point_koordinat` dengan `map_blocks.geom` ke tabel `form_answer_blocks`.
