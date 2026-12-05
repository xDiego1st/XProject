# API Immutability Report: SIDAK Reconstruction

**Tanggal Pelaksanaan:** 2026-11-18  
**Status Kesesuaian:** 100% Identik (Byte-for-byte & Kriptografis Hash Match)

---

## 1. Verifikasi Checksum SHA-256: `routes/api.php`

| File | Sumber (Surveyor) | Target (SIDAK) | Status |
|---|---|---|---|
| `routes/api.php` | `0e41fe4282938cd10be1d2d0c002e304b70d49908da47cb24a639341dead4ce1` | `0e41fe4282938cd10be1d2d0c002e304b70d49908da47cb24a639341dead4ce1` | **MATCH (100% Identik)** |

---

## 2. Verifikasi Checksum SHA-256: Seluruh API Controller

| No | Controller Path | SHA-256 Checksum | Status |
|---|---|---|---|
| 1 | `AuthController.php` | `6f135bf80ef78f46711d4645bac445a30e03aa0d5d8c99207f0fbc0c07e16cfe` | Identik |
| 2 | `BaseController.php` | `503017740761073ac8bf6cfd4b382a534d7d8333b5229a8c9e0b1a25c8ec45ee` | Identik |
| 3 | `DashboardController.php` | `0c8787f5722b6d4988b1e60ab16db4b8da48a8ab346ea7daf6b3d3566d953a4e` | Identik |
| 4 | `KKController.php` | `ecd884c3b89ffb3701f83468f5b3cbba596513095a19120d918b13df034ff6fe` | Identik |
| 5 | `MarkerController.php` | `028aac9fe987fa8c5b5eba71a2af586f0fe33ee5075624cf9599b72e28ead47b` | Identik |
| 6 | `NotificationController.php` | `09ac01ff50a122c869ae5df26b749077d13f32e3f578578afd001c4e45f7043c` | Identik |
| 7 | `OpdCallbackController.php` | `441e045840a559c00ffbc7bfe65959f7851ff16e514b4fa421c84dab1516f671` | Identik |
| 8 | `RoleController.php` | `6e70392f77eb1996f2bea618b2d2b587dd11714823ac646653808244cf0f80df` | Identik |
| 9 | `SummaryController.php` | `3f4a8aa0aef46682fe4e7f7c6a0cd2b9da330378d3a4f3863b7c3b62cb71f170` | Identik |
| 10 | `SurveyController.php` | `bd5ca1e53b77a067a82020031a25505cf68761605e5b0ef1dadb0f650eba8cfd` | Identik |
| 11 | `UserController.php` | `51a17a6a0a4ad5d1e5861444e34830b78b3549938ee6c5e9896c341973c4a348` | Identik |
| 12 | `WilayahController.php` | `d4522fc3fb7f236bb9234be4db0a9e7446f498e260a9827aed8825c917bbf7c1` | Identik |
| 13 | `Maps/MapDataController.php` | `9592db88eeecd0bc3c655dd5e8abe9c2bcc655c78a0fb893808fc69ced9bf66e` | Identik |
| 14 | `GIS/MapBlockController.php` | `05c1d1d0b133602d2071be1e3b5e4b71a1ca7890dbf6d603f92c500653f37a3a` | Identik |
| 15 | `GIS/MapV2Controller.php` | `b245ba55ad03ee0e707d851099ce1aec52bb1a09f60b2629d2335134bfab293f` | Identik |
| 16 | `GIS/ShpController.php` | `f3ec50a1bbbc83ea5f968f202e79d549bc07fd071bb26b067a501dcd1cfb4c70` | Identik |

---

## 3. Laporan Paritas Route API

Perbandingan eksekusi `php artisan route:list --path=api` membuktikan:
- Seluruh 82 endpoint API asli Surveyor terdaftar secara identik pada SIDAK.
- Middleware grup dan alias terpasang lengkap:
  - `check.token` -> `\App\Http\Middleware\CheckStaticToken::class`
  - `auth.opd.callback` -> `\App\Http\Middleware\AuthenticateOpdCallback::class`
  - `auth:sanctum`
  - `throttle:api` & `throttle:120,1`
- Tidak ada perubahan HTTP method, parameter URI, nama method controller, maupun struktur payload.
- Seluruh dependensi controller (Model `SurveyAnswer`, `MapBlock`, `KK`, Service `OpdIntegrationService`, Observer, Action) telah terhubung secara native ke database lokal `db_sidak`.
