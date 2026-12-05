# 10. Pengujian Otomatis & Verifikasi

## 1. Rencana Pengujian
Pengujian otomatis diimplementasikan pada `tests/Feature/Spatial/MapBlockManagementTest.php` dan `tests/Unit/Spatial/GeoJsonParserTest.php` dengan cakupan:
1. **GeoJSON Parsing & Struktur**:
   - Membaca FeatureCollection valid.
   - Menolak format JSON corrupt atau non-FeatureCollection.
   - Menangani tipe geometri Polygon dan MultiPolygon.
2. **Rekonsiliasi Wilayah**:
   - Menangani perbedaan huruf kapital/kecil.
   - Menghapus prefix `Kec.` dan suffix `(Dahulu kec Tampan)`.
   - Fuzzy scoring untuk nama mirip.
3. **Deteksi Duplikasi**:
   - Hash identik (`unique_hash`).
   - PostGIS spatial equivalence (`ST_Equals`).
4. **Strategi Impor**:
   - Mode `insert_only`: Data baru tersimpan, duplikat dilewati tanpa galat.
5. **Ekspor GeoJSON**:
   - Menghasilkan GeoJSON valid RFC 7946 dengan SRID 4326.
6. **Sinkronisasi Spasial**:
   - Menghubungkan titik survei di dalam polygon ke `form_answer_blocks`.
7. **Keamanan & Otorisasi**:
   - Super admin dapat mengakses seluruh antarmuka.
   - Role tanpa izin ditolak (403 Forbidden).
