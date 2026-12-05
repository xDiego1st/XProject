# Testing and Regression Report: SIDAK

**Aplikasi:** SIDAK (Sistem Informasi Data Kependudukan Kota Pekanbaru)  
**Suite Pengujian:** `tests/Feature/SidakFeatureParityTest.php`  
**Hasil Akhir Pengujian:** 7 Passed (25 Assertions) / 100% Success Rate  
**Durasi Pengujian:** 2.73 detik  

---

## 1. Ringkasan Eksekutif Pengujian

Pengujian dilakukan untuk membuktikan paritas fungsional penuh dan ketiadaan regresi pada API, Map View, dan modul bisnis SIDAK. Pengujian mematuhi protokol ketat **Database Password Safety in Testing**:
- Semua pengujian menggunakan trait `Illuminate\Foundation\Testing\DatabaseTransactions`.
- Tidak ada password pengguna eksisting yang dimodifikasi, ditimpa, atau diuji dengan credential asli.
- Seluruh akun uji dibuat secara temporer melalui model factory (`User::factory()->create()`) dan dibatalkan (rollback) secara otomatis setelah pengujian selesai.

---

## 2. Rincian Hasil Pengujian Fitur

```
PASS  Tests\Feature\SidakFeatureParityTest
✓ api wilayah geojson endpoints respond with valid geojson
✓ api external maps endpoints respond successfully
✓ api surveys data warga pku endpoint
✓ internal map data endpoints
✓ internal vector tile mvt endpoint
✓ api login rejects invalid credentials safely
✓ surveyor business web routes render for authorized user

Tests:  7 passed (25 assertions)
Duration: 2.73s
```

### Rincian 7 Kasus Uji:

| Kasus Uji | Skenario Pengujian | Hasil | Keterangan |
|---|---|:---:|---|
| **1. API Wilayah GeoJSON** | Request ke `/api/wilayah/maps/pekanbaru/{kota\|kecamatan\|kelurahan}` | **PASS** | Status 200, tipe objek valid `FeatureCollection` |
| **2. API External Maps** | Request dengan header `Authorization: Bearer <APP_STATIC_API_TOKEN>` ke `/api/external-maps/polygon/list-all` & `/koordinat/list` | **PASS** | Status 200, data poligon dan koordinat ter-serialisasi |
| **3. API Survei Lapangan** | Request dengan autentikasi Sanctum ke `/api/v1/surveys/data-warga-pku` | **PASS** | Status 200, skema formulir kependudukan terkirim |
| **4. Internal Map Data** | Request ke `/internal/map-data/list-all` dan `/internal/map-data/summary` | **PASS** | Status 200, data langsung bersumber dari `db_sidak` lokal |
| **5. PostGIS Vector Tile (MVT)** | Streaming petak tile MVT `/internal/map-blocks/14/13014/8120.pbf` | **PASS** | Status 200 (atau 204), format Protocol Buffers binary stream |
| **6. Keamanan Login API** | POST ke `/api/login` dengan username/password sembarang | **PASS** | Status 401/422 ter-reject dengan aman tanpa modifikasi DB |
| **7. Web Business Routes** | Autentikasi sesi role `SUPER-ADMIN` ke 10 rute web bisnis | **PASS** | Seluruh 10 halaman me-render komponen Livewire dengan status 200 |

---

## 3. Daftar 10 Rute Bisnis yang Lolos Pengujian Render:

1. `/dashboard` -> **200 OK** (Livewire `Dashboard::class`)
2. `/data/survey/data-warga-pku/summary/mv` -> **200 OK** (Livewire `SummaryDataWargaPkuMvPage::class`)
3. `/data/survey/data-warga-pku/summary` -> **200 OK** (Livewire `SummaryDataWargaPkuPage::class`)
4. `/data/persil/data-warga-pku/list` -> **200 OK** (Livewire `PageMapWargaList::class`)
5. `/data/anomali/data-warga-pku/list` -> **200 OK** (Livewire `PageSurveyAnomalyList::class`)
6. `/data/warga/data-warga-pku/list` -> **200 OK** (Livewire `PageListDataWarga::class`)
7. `/data/rekap-harian` -> **200 OK** (Livewire `PageRekapHarian::class`)
8. `/opd/dashboard` -> **200 OK** (Livewire `OpdDashboard::class`)
9. `/kependudukan` -> **200 OK** (Livewire `SpatialMapPage::class`)
10. `/download` -> **200 OK** (Landing page aplikasi Surveyor & manual book)
