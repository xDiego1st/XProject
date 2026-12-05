# Dependency and Configuration Audit: SIDAK

**Aplikasi:** SIDAK (Sistem Informasi Data Kependudukan Kota Pekanbaru)  
**Lingkungan Operasional:** PHP 8.5 / Laravel 10 (Boost Compatible) / PostgreSQL 18.1 / PostGIS 3.6.1  
**Status Audit:** Verified & Operational

---

## 1. Audit Dependensi PHP & Composer

Perbandingan dependensi utama antara Surveyor dan SIDAK:

| Paket / Dependensi | Surveyor | Starter Kit (SIDAK) | Status Integrasi |
|---|---|---|---|
| **PHP** | `^8.1` / `^8.2` | `^8.2` (PHP 8.5 Tested) | **Sangat Kompatibel** |
| **Laravel Framework** | `10.x` | `10.x` | **Sangat Kompatibel** |
| **Livewire** | `v3.x` | `v3.x` | **Sangat Kompatibel** |
| **Spatie Laravel Permission** | `^6.0` | `^6.0` | **Sangat Kompatibel** |
| **Spatie Laravel MediaLibrary** | `^11.0` | `^11.0` | **Sangat Kompatibel** (Menggunakan Trait `HasPolymorphicMedia`) |
| **Maatwebsite / Laravel Excel** | `^3.1` | `^3.1` | **Sangat Kompatibel** |
| **Laravel Sanctum** | `^3.3` | `^3.3` | **Sangat Kompatibel** |
| **Laravel Fortify & Jetstream** | Terpasang | Terpasang | **Sangat Kompatibel** |
| **Shetabit / Visitor** | Terpasang | Terpasang | **Sangat Kompatibel** |
| **Grimzy / Laravel Mysql Spatial** | Legacy | Tidak Diperlukan (Menggunakan native PostGIS SQL functions) | **Ditingkatkan ke PostGIS Native** |

---

## 2. Audit Dependensi JavaScript & NPM

Paket frontend yang ditambahkan ke `package.json` untuk mendukung Map View:

```json
{
  "dependencies": {
    "maplibre-gl": "^4.7.1",
    "@turf/turf": "^7.1.0",
    "hls.js": "^1.5.17"
  }
}
```

### Konfigurasi Vite (`vite.config.js`)
Berkas `resources/js/spatial-map.js` telah didaftarkan dalam input array Vite:
```javascript
laravel({
    input: [
        'resources/css/app.css',
        'resources/css/vendor.css',
        'resources/css/custom-style-public.css',
        'resources/js/app.js',
        'resources/js/theme-manager.js',
        'resources/js/spatial-map.js',
    ],
    refresh: true,
}),
```
Hasil `npm run build` menghasilkan `manifest.json` yang memuat seluruh bundle peta (`spatial-map-*.js`, `spatial-map-*.css`, dan `maplibre-gl-worker-*.js`).

---

## 3. Konfigurasi Database & Extension PostGIS

Berkas `.env` SIDAK terkonfigurasi pada database PostgreSQL lokal:
- `DB_CONNECTION=pgsql`
- `DB_HOST=127.0.0.1`
- `DB_PORT=5432`
- `DB_DATABASE=db_sidak`
- `DB_USERNAME=rasyidabdulhalim`
- `APP_NAME="SIDAK"`
- `APP_TAGLINE="Sistem Informasi Data Kependudukan Kota Pekanbaru"`
- `APP_STATIC_API_TOKEN="e3yzzChmckgYRsCmp0ScZusd3XGgADUZLEIGUfyJl5KAWut97P5YR7ufbVwhWi2S"`

### Extension PostgreSQL yang Aktif di `db_sidak`
1. `postgis` (v3.6.1): Dukungan tipe data spasial `GEOMETRY` (Points, MultiPolygons), fungsi `ST_Contains`, `ST_Intersects`, `ST_TileEnvelope`, `ST_AsMVT`, dan GiST Indexing.
2. `pg_trgm` (v1.6): Mendukung indeks GIN / GiST pencarian substring teks cepat pada nama warga dan NIK.
