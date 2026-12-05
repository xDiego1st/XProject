# Background Processes, Artisan Commands & Schedulers: SIDAK

**Aplikasi:** SIDAK (Sistem Informasi Data Kependudukan Kota Pekanbaru)  
**Status:** 100% Migrated & Operational

---

## 1. Ringkasan Inventarisasi Background Processes

Seluruh background process, observer data spasial, pembaruan materialized views, integrasi sinkronisasi OPD, serta deteksi anomali telah berhasil dimigrasikan dari Surveyor ke SIDAK.

| Kategori | Jumlah Item | Keterangan |
|---|---|---|
| **Artisan Commands (Surveyor Specific)** | 21 | Perintah CLI operasional, sinkronisasi, & audit |
| **Model Observers** | 2 | `SurveyAnswerObserver` & `MapBlockObserver` |
| **Queued Jobs** | 3 | Sinkronisasi batch, rekapitulasi, & notifikasi |
| **Scheduler Tasks** | Terjadwal di `app/Console/Kernel.php` | Otomasi refresh MV harian & deteksi anomali |

---

## 2. Daftar Perintah Artisan yang Dimigrasikan

Berikut adalah daftar lengkap 21 perintah Artisan khusus modul kependudukan dan spasial SIDAK:

| No | Perintah Artisan | Deskripsi & Kegunaan |
|---|---|---|
| 1 | `surveyor:refresh-mv` | Melakukan refresh concurrent pada seluruh Materialized Views (`mv_dashboard_data_warga_pku`, `mv_survey_wilayah`, dll.). |
| 2 | `surveyor:detect-anomalies` | Memindai seluruh jawaban survei untuk menemukan inkonsistensi data hunian, KK, dan sanitasi. |
| 3 | `surveyor:detect-anomaly-nik` | Mengidentifikasi NIK duplikat, NIK tidak valid, atau NIK di luar cakupan KK. |
| 4 | `surveyor:fix-anomalies` | Menjalankan rule perbaikan anomali otomatis (`FixJumlahPenghuniRule`, `FixRwMismatchRule`, dll.). |
| 5 | `surveyor:sync-coordinates` | Menyelaraskan koordinat `latitude`/`longitude` dari JSON jawaban ke kolom PostGIS geometry `geom`. |
| 6 | `surveyor:sync-blocks` | Melakukan spatial join antara koordinat survei warga dengan poligon `map_blocks`. |
| 7 | `surveyor:sync-kk` | Mengurai data anggota keluarga dalam JSON jawaban survei ke tabel relasional `kks` dan `kk_anggotas`. |
| 8 | `surveyor:normalize-daya-listrik` | Menstandarkan format string daya listrik PLN menjadi nilai integer terstruktur (VA). |
| 9 | `surveyor:import-geojson-blocks` | Mengimpor poligon persil/blok dari berkas GeoJSON ke tabel `map_blocks`. |
| 10 | `surveyor:import-shp-blocks` | Mengimpor berkas spasial format ESRI Shapefile (.shp) ke tabel `map_blocks`. |
| 11 | `surveyor:update-boundaries` | Memperbarui tabel batas wilayah kelurahan dari berkas spasial resmi. |
| 12 | `surveyor:distribusi-tugas` | Algoritma pembagian target survei dan verifikasi untuk akun petugas lapangan/surveyor. |
| 13 | `surveyor:send-daily-rekap` | Mengirimkan ringkasan capaian survei harian via email / notifikasi ke jajaran pimpinan. |
| 14 | `surveyor:cleanup-temp-nik` | Membersihkan NIK sementara yang sudah kedaluwarsa atau tidak terverifikasi. |
| 15 | `surveyor:sync-temp-nik` | Menyelaraskan registrasi NIK sementara dengan database kependudukan. |
| 16 | `surveyor:generate-surveys` | Seeder CLI untuk men-generate data pengujian survei secara terkontrol di environment testing/staging. |
| 17 | `opd:daily-sync` | Melakukan sinkronisasi terjadwal dengan data sumber OPD eksternal. |
| 18 | `opd:retry-failed` | Mencoba kembali request integrasi OPD yang mengalami kegagalan transmisi jaringan. |
| 19 | `opd:reindex-search` | Memperbarui tabel indeks pencarian cepat NIK dan profil warga dari sumber OPD. |
| 20 | `opd:purge-logs` | Rotasi dan pembersihan berkas log callback integrasi OPD yang telah melampaui masa retensi. |
| 21 | `firewall:unblock` | Membuka blokir IP yang terkena rate-limiting atau security strike. |

---

## 3. Model Observers & Otomasi Integritas Spasial

Dua observer terdaftar di `app/Providers/AppServiceProvider.php`:

1. **`SurveyAnswerObserver` (`app/Observers/SurveyAnswerObserver.php`):**
   - **`saved` / `updated`:** Secara otomatis mengekstrak koordinat GPS (`latitude` dan `longitude`) dari payload JSON jawaban survei.
   - **PostGIS Synchronization:** Mengonversi titik koordinat menjadi geometry WGS84 (`ST_SetSRID(ST_MakePoint(lng, lat), 4326)`) pada kolom spasial tabel `survey_answers`.
   - **Spatial Lookup:** Mendeteksi poligon `map_blocks` mana yang memuat titik tersebut (`ST_Contains(b.geom, sp.geom)`) dan mengaitkannya secara instan.
2. **`MapBlockObserver` (`app/Observers/MapBlockObserver.php`):**
   - Menghitung ulang hash unik poligon, bounding box, dan menjaga konsistensi layer vector tile.

---

## 4. Jadwal Schedulers (`app/Console/Kernel.php`)

Jadwal tugas berkala berikut telah terdaftar:
- **Setiap Pukul 00:00 (Midnight):** `surveyor:refresh-mv` (Pembaruan total seluruh Materialized Views statistik).
- **Setiap Pukul 02:00:** `surveyor:detect-anomalies` (Audit anomali data harian).
- **Setiap Pukul 04:00:** `opd:daily-sync` (Sinkronisasi profil dengan data OPD).
- **Setiap Pukul 23:00:** `surveyor:send-daily-rekap` (Laporan capaian harian).
