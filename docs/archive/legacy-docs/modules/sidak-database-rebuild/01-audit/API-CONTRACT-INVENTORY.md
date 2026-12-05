# Mobile API Contract Inventory & Compatibility Guarantee

## 1. Daftar Endpoint API Mobile

Semua endpoint berikut didefinisikan dalam `routes/api.php` dan wajib dipertahankan 100% kompatibel tanpa merubah output JSON atau status code:

| HTTP Method | URL Pattern | Auth Middleware | Controller Method | Fungsi Bisnis |
|---|---|---|---|---|
| POST | `/api/login` | None | `AuthController@login` | Login petugas/pengguna mobile |
| POST | `/api/logout` | `auth:sanctum` | `AuthController@logout` | Logout |
| GET | `/api/profile/detail` | `auth:sanctum` | `AuthController@detail` | Profil pengguna saat ini |
| POST | `/api/profile/updateProfile` | `auth:sanctum` | `AuthController@updateProfile` | Update profil |
| GET | `/api/v1/surveys/{slug}` | `auth:sanctum` | `SurveyController@schema` | Ambil definisi skema form & field |
| POST | `/api/v1/surveys/{slug}/create` | `auth:sanctum` | `SurveyController@submitAnswer` | Kirim data jawaban survey baru |
| GET | `/api/v1/surveys/{slug}/detail/{id}`| `auth:sanctum` | `SurveyController@showAnswer` | Detail jawaban survey per ID |
| POST | `/api/v1/surveys/{slug}/update/{id}`| `auth:sanctum` | `SurveyController@updateAnswer` | Update jawaban survey |
| DELETE| `/api/v1/surveys/{slug}/delete/{id}`| `auth:sanctum` | `SurveyController@deleteAnswer` | Soft delete jawaban survey |
| GET | `/api/v1/surveys/{slug}/data/list` | `auth:sanctum` | `SurveyController@listAnswersUser` | Daftar jawaban milik user yang login |
| GET | `/api/{slug}/data/all` | `check.token` | `SurveyController@listAnswersAll` | Daftar seluruh jawaban (pencarian & filter) |
| GET | `/api/{slug}/summary` | `check.token` | `SummaryController@summary` | Rekapitulasi agregasi data survey |
| GET | `/api/{slug}/summary/mv` | `check.token` | `DashboardController@show` | Rekapitulasi agregasi via Materialized View |
| GET | `/api/{slug}/kk-list` | `check.token` | `KKController@index` | Daftar KK dan Anggota Keluarga |
| POST | `/api/{slug}/check-nik` | `auth:sanctum` | `KKController@checkNik` | Cek keberadaan NIK pada database |
| GET | `/api/{slug}/generate-nik` | `auth:sanctum` | `SurveyController@generateNIK` | Generate NIK sementara (16 digit) |
| GET | `/api/maps/block/{idmapblock}` | `check.token` | `MapBlockController@blocksByID` | GeoJSON poligon blok per ID |
| GET | `/api/maps/list-all` | `check.token` | `MapBlockController@listAvailableAreas` | Daftar wilayah kecamatan/kelurahan berblok |
| GET | `/api/maps/{slug}/koordinat/list` | `check.token` | `SurveyController@listDataWargaPkuKoordinat` | Titik koordinat peta kependudukan |
| GET | `/api/maps/{slug}/detail/data` | `check.token` | `SurveyController@detailDataWargaPkuKoordinat` | Detail popup marker titik koordinat |
| GET | `/api/maps/{slug}/koordinat/search-ids` | `check.token` | `SurveyController@searchDataWargaIds` | Autocomplete ID / nama warga pada peta |
| GET | `/api/wilayah/provinsi` | None | `WilayahController@getProvinsi` | Daftar master provinsi |
| GET | `/api/wilayah/provinsi/{id}/kabupaten` | None | `WilayahController@getKabupatenByProvinsi` | Daftar kabupaten per provinsi |
| GET | `/api/wilayah/kabupaten/{id}/kecamatan` | None | `WilayahController@getKecamatanByKabupaten` | Daftar kecamatan per kabupaten |
| GET | `/api/wilayah/kecamatan/{id}/kelurahan` | None | `WilayahController@getKelurahanByKecamatan` | Daftar kelurahan per kecamatan |
| GET | `/api/wilayah/maps/pekanbaru/kota` | None | `WilayahController@kota` | GeoJSON batas kota Pekanbaru |
| GET | `/api/wilayah/maps/pekanbaru/kecamatan` | None | `WilayahController@kecamatan` | GeoJSON batas kecamatan Pekanbaru |
| GET | `/api/wilayah/maps/pekanbaru/kelurahan` | None | `WilayahController@kelurahan` | GeoJSON batas kelurahan Pekanbaru |

## 2. Struktur Kontrak Kritis Response JSON

### A. Response Schema (`/api/v1/surveys/{slug}`)
```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "Pendataan Terpadu Masyarakat Pekanbaru",
    "slug": "data-warga-pku",
    "description": "...",
    "is_active": true,
    "sections": [
      {
        "id": 1,
        "title": "Informasi Alamat",
        "description": null,
        "ordering": 1,
        "is_repeatable": false,
        "fields": [...]
      }
    ]
  },
  "message": "Data berhasil diambil"
}
```

### B. Response List Answers (`/api/v1/surveys/{slug}/data/list`)
```json
{
  "success": true,
  "data": {
    "current_page": 1,
    "data": [
      {
        "id": 12671,
        "survey_id": 1,
        "created_by": 102,
        "status_survey": 1,
        "status_penolakan": false,
        "pesan_penolakan": null,
        "koordinat": "0.507068,101.447779",
        "answers": {...},
        "created_at": "2026-06-14T04:41:39.000000Z",
        "updated_at": "2026-06-14T04:41:39.000000Z"
      }
    ],
    "first_page_url": "...",
    "from": 1,
    "last_page": 50,
    "per_page": 15,
    "total": 750
  },
  "message": "Data berhasil diambil"
}
```
*Catatan Penting*: Field `survey_id`, `status_survey`, `status_penolakan`, `pesan_penolakan`, dan `koordinat` tetap di-expose pada payload resource agar aplikasi mobile membaca kunci yang sama persis.
