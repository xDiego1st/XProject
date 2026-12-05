# 11. Panduan Deployment & Operasional

## 1. Persyaratan Lingkungan
- **Database**: PostgreSQL 14+ dengan ekstensi **PostGIS** aktif (`CREATE EXTENSION IF NOT EXISTS postgis;`).
- **PHP**: PHP 8.2+ dengan ekstensi `json`, `mbstring`, `pdo_pgsql`.
- **Storage**: Konfigurasi private disk di `storage/app/private/map_blocks/`.

## 2. Tahapan Deployment
1. Menjalankan migrasi basis data untuk tabel pendukung impor:
   ```bash
   php artisan migrate --force
   ```
2. Mengisi izin spasial ke sistem IAM:
   ```bash
   php artisan db:seed --class=MapBlockPermissionSeeder
   ```
3. Menjalankan pembersihan cache konfigurasi dan rute:
   ```bash
   php artisan optimize:clear
   ```
4. Memastikan queue worker berjalan untuk memproses batch impor berukuran besar:
   ```bash
   php artisan queue:work --queue=default,high
   ```

## 3. Prosedur Darurat & Rollback
- Modul ini menggunakan tabel pendukung terisolasi sehingga tidak menimbulkan dampak samping pada skema tabel `map_blocks` existing.
- Jika terjadi kegagalan impor batch, riwayat dapat dibatalkan melalui antarmuka Riwayat Impor tanpa memengaruhi data blok yang sudah ada sebelumnya.
