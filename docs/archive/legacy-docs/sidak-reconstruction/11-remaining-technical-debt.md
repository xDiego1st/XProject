# Remaining Technical Debt & Optimization Recommendations: SIDAK

**Aplikasi:** SIDAK (Sistem Informasi Data Kependudukan Kota Pekanbaru)  
**Tujuan Dokumen:** Panduan pemeliharaan berkelanjutan, optimasi kinerja, dan roadmap arsitektural.

---

## 1. Analisis Hutang Teknis yang Telah Diselesaikan

Selama proses rekonstruksi, sejumlah hutang teknis warisan (legacy) telah berhasil diidentifikasi dan dituntaskan:

1. **Foreign Key Constraints Wilayah:**
   - Tabel `provinsi` sebelumnya kosong di dump awal. Telah diselesaikan dengan penyemaian (seeding) 38 provinsi resmi Republik Indonesia dari `wilayah_data.sql`.
2. **PostgreSQL Strict-Typing pada Polymorphic Media:**
   - Diatasi melalui penerapan trait `HasPolymorphicMedia` pada model `SurveyAnswer`.
3. **Pemberian Sinyal Status Penolakan pada Livewire:**
   - Ditambahkan deklarasi properti `#[Locked] public $f_status_penolakan;` pada komponen `TableMapWargaList` dan `TableSurveyAnomalyList` untuk kompatibilitas penuh dengan PHP 8.2+.
4. **Desentralisasi Peta Spasial:**
   - Menghapus dependensi reverse proxy eksternal CCTV-MAP, digantikan oleh `InternalMapDataProviderController` yang terhubung langsung ke basis data lokal.

---

## 2. Rekomendasi Optimasi Kinerja Jangka Panjang

### A. Otomasi Refresh Materialized Views (MV) Berkelanjutan
- Tabel `mv_dashboard_data_warga_pku*` memuat agregasi dari ratusan ribu data.
- **Rekomendasi:** Pastikan worker queue / cron berjalan untuk memicu `php artisan surveyor:refresh-mv` secara berkala (misal tiap malam pukul 00:00 WIB) agar statistik dashboard tetap akurat terhadap data yang baru dimasukkan oleh petugas lapangan.

### B. Index Maintenance pada PostGIS
- Pastikan indeks GiST pada kolom `geom` di tabel `map_blocks` dan `survey_answers` dirawat secara berkala menggunakan `REINDEX INDEX` jika terjadi operasi bulk insert ribuan persil baru.

### C. Strategi Penyimpanan Berkas Lapangan (Cloud Object Storage)
- Mengingat terdapat lebih dari 150.000 file foto survei, disarankan untuk mengaktifkan modul **Cloud Storage Center** bawaan Starter Kit (S3/MinIO/Wasabi/Google Cloud Storage) saat aplikasi naik ke lingkungan staging/produksi multi-server.

### D. Deprecated Framework Warnings
- Terdapat peringatan internal deprecation pada pustaka `Shetabit/Visitor` terkait PHP 8.4/8.5 nullable types (`Implicitly marking parameter $acceptLanguage as nullable is deprecated`). Peringatan ini tidak menghalangi fungsionalitas, namun paket tersebut disarankan diperbarui ke versi rilis terbaru saat vendor merilis update resmi.
