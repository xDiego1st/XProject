# Universal Anomaly Engine Architecture

## 1. Arsitektur Engine Anomali Generik
Sistem anomali sebelumnya (`survey_answer_anomalies`) dirancang spesifik hanya untuk anomali titik koordinat kelurahan pada survey data warga.

Dalam arsitektur baru, Anomaly Engine dirancang universal:
1. `form_anomaly_rules`: Master aturan yang dapat dikonfigurasi per-form.
2. `form_answer_anomalies`: Hasil pemeriksaan yang dicatat per pengisian form.

## 2. Kategori Aturan Anomali (Rule Types)
1. **Spatial Boundary Mismatch (`spatial_boundary`)**:
   - Memeriksa apakah titik koordinat pada `form_answer_locations` berada di dalam poligon batas wilayah kelurahan (`kelurahan_boundaries`) menggunakan fungsi PostGIS `ST_Contains(b.geom, loc.point_koordinat)`.
   - Jika koordinat jatuh di wilayah kelurahan lain, catat kelurahan asal vs kelurahan terdeteksi.
2. **Duplicate Identity Check (`duplicate_field`)**:
   - Mendeteksi duplikasi nilai penting (seperti NIK, Nomor KK, Nomor Pelanggan PDAM, atau NOP PBB) lintas pengisian form.
3. **Conditional Logic Mismatch (`conditional_mismatch`)**:
   - Memeriksa inkonsistensi jawaban (misal: status bangunan "Dihuni", namun data jumlah penghuni kosong).

## 3. Alur Deteksi & Re-Evaluasi
- **Deteksi Otomatis Saat Submit/Update**: Dispatched melalui Observer / Event `FormAnswerSaved`.
- **Deteksi Batch / Scheduled**: Melalui Artisan Command `php artisan sidak:detect-anomalies {form_slug?}`.
- **Penyelesaian & Pengabaian**: Verifikator dapat menandai `is_ignored = true` dengan mencatat `ignored_by` dan `ignored_at`.
