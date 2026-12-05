# REST API Architecture — xProject

## 1. Tujuan & Ruang Lingkup
Dokumen ini memaparkan arsitektur antarmuka REST API **xProject** (`routes/api.php`, `bootstrap/app.php`, `app/Http/Controllers/Api/*`), mekanisme autentikasi, amplop respons & error seragam, pembatasan laju (*rate limiting*), CORS berbasis env, serta spesifikasi kontrak **[OpenAPI 3.1](openapi.yaml)** pasca konsolidasi Stage 1–2 (prefix `/api/*` dipertahankan stabil tanpa breaking change versi).

---

## 2. Permukaan API Terdaftar (`php artisan route:list`)

| Kategori | Jumlah Route | Middleware Utama | Kondisi Aktual (Pasca Stage 2) |
| :--- | :---: | :--- | :--- |
| **Application API (`routes/api.php`)** | **32** (`31` endpoint + `1` fallback) | `api` (`statefulApi`, `throttleApi('api')`, `InjectApiMeta`) + `auth:sanctum` / `check.token` / `feature:module.dynamic_forms` | **Implemented & Verified:** Endpoint legacy berbahaya (`/api/geocode/reverse`, `POST /api/notifications`, `GET /api/{slug}/notifikasi`) dihapus; seluruh endpoint tersisa memiliki otorisasi Policy, batas `per_page <= 100`, dan cakupan uji penuh (`Stage1RestApiHardeningTest` + `Stage2ApiEnvelopeAndEndpointsTest`). |
| **Vendor `xdiego1st/laravel-mapku`** | **0 (Removed)** | — | Paket dan 3 rute publik `/api/mapping/*` dihapus permanen pada Stage 1. |
| **Vendor `xdiego1st/wa-integration` (`/waku/*`)** | **1 webhook (+ dashboard opt-in)** | `POST /waku/api/webhook` (`api`); dashboard dinonaktifkan default (`WAKU_DASHBOARD_ENABLED=false`) & terkunci `iam.permission:whatsapp.manage` | **Hardened (Stage 1).** |

---

## 3. Autentikasi, Rate Limiting, CORS & Amplop Error Seragam

1. **Sanctum Bearer PAT (`auth:sanctum`):**
   - Diterbitkan via `POST /api/login` (`Api\AuthController::login`) dengan `throttle:login`, enforcement kebijakan akun/2FA/lockout, dan kedaluwarsa terkonfigurasi (`SANCTUM_TOKEN_EXPIRATION`).
2. **Static Shared Token (`check.token` — `app/Http/Middleware/CheckStaticToken.php`):**
   - Melindungi `GET /api/{slug}/data/all` & `GET /api/{slug}/summary` menggunakan `hash_equals()` dari `config('app.static_api_token')` (0 `env()` langsung) dengan `throttle:api` aktif.
3. **CORS (`config/cors.php`):**
   - Paths: `['api/*', 'sanctum/csrf-cookie']`, `allowed_origins` dikendalikan via env `CORS_ALLOWED_ORIGINS` (default aman ke `APP_URL`, tanpa wildcard `['*']`), `supports_credentials` via `CORS_SUPPORTS_CREDENTIALS`.
4. **Metadata & Amplop Error Seragam (`InjectApiMeta`, `ApiResponder`, `Authenticate`, `bootstrap/app.php`):**
   - `InjectApiMeta` menyuntikkan `api_meta` (`timestamp`, `request_id`, `path`, `method`) dengan sanitasi ketat `X-Request-Id` (`^[A-Za-z0-9._-]{1,64}$`).
   - Seluruh kode status error HTTP (**401, 403, 404, 405, 422, 429, 500, 503**) mengembalikan amplop JSON seragam `{success: false, message, errors, meta}` dan menyembunyikan pesan exception internal ketika `APP_DEBUG=false`.
   - Paginasi API (`UserController::index`, `RoleController::usersByRole`, `FormController::listAnswersAll`, `FormController::listAnswersUser`) seluruhnya di-clamp pada rentang `1..100`.

---

## 4. Kontrak & Dokumen Terkait
- **[OpenAPI 3.1 Specification](openapi.yaml)**
- **[Complete API Endpoints Catalog](endpoints.md)**
- [Security Audit Findings](../security/audit-findings.md)
- [Error Handling Mechanism](../mechanisms/error-handling.md)
