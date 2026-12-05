# REST API Architecture — xProject

## 1. Tujuan & Ruang Lingkup
Dokumen ini memaparkan arsitektur antarmuka REST API **xProject** (`routes/api.php`, `bootstrap/app.php`, `app/Http/Controllers/Api/*`), mekanisme autentikasi, amplop respons & error, pembatasan laju (*rate limiting*), CORS, serta temuan kritis pada permukaan endpoint aplikasi maupun vendor.

---

## 2. Permukaan API Terdaftar (`php artisan route:list`)

| Kategori | Jumlah Route | Middleware Utama | Kondisi Aktual |
| :--- | :---: | :--- | :--- |
| **Application API (`routes/api.php`)** | **35** | `api` (`statefulApi`, `throttleApi('api')`, `InjectApiMeta`) + `auth:sanctum` / `check.token` / `feature:module.dynamic_forms` | Campuran **Implemented**, **Broken** (`UserController`, `RoleController`), dan **Critical Security Vulns** (`NotificationController`, `UserController::notifikasi`, `store()`) |
| **Vendor `xdiego1st/laravel-mapku` (`/api/mapping/*`)** | **3** | **Kosong `[]` (tanpa auth, tanpa throttle)** | Proxy tile/boundary terbuka warisan SIDAK — **segera dicabut** |
| **Vendor `xdiego1st/wa-integration` (`/waku/*`)** | **38** | 1 webhook (`POST waku/api/webhook`, `api`) + 37 rute `/waku/dashboard/*` (`['web', 'auth']` tanpa IAM!) | Permukaan tak terlindungi IAM — **segera batasi/nonaktifkan** |

---

## 3. Autentikasi, Rate Limiting & CORS

1. **Sanctum Bearer PAT (`auth:sanctum`):**
   - Diterbitkan via `POST /api/login` (`Api\AuthController::login`) atau manajemen kunci di `/system/access-key-management`.
   - **Celah:** `config/sanctum.php:52` `'expiration' => null` (token tak pernah kedaluwarsa), `POST /api/login` tidak memakai `throttle:login` (hanya `throttle:api` 120/m, dan `Limit::none()` di `local`), tidak memeriksa 2FA, dan tidak memblokir `must_change_password`.
2. **Static Shared Token (`check.token` — `app/Http/Middleware/CheckStaticToken.php`):**
   - Melindungi `GET /api/{slug}/data/all` & `GET /api/{slug}/summary` menggunakan `hash_equals()`.
   - **Celah:** kedua endpoint melepas `throttle:api` (`withoutMiddleware(['throttle:api'])` di `routes/api.php:23-28`), dan `CheckStaticToken.php:13` jatuh ke `env('APP_STATIC_API_TOKEN')`.
3. **CORS (`config/cors.php`):**
   - Paths: `['api/*', 'sanctum/csrf-cookie']`, `allowed_origins: ['*']`, `allowed_methods: ['*']`, `allowed_headers: ['*']`, `supports_credentials: false`. Untuk produksi, origin wajib dibatasi lewat `.env`.
4. **Metadata & Amplop Error (`InjectApiMeta`, `ApiResponder`, `bootstrap/app.php:105-171`):**
   - `InjectApiMeta` menyuntikkan `api_meta` (`timestamp`, `request_id`, `path`, `method`). *Celah:* memantulkan header `X-Request-Id` mentah tanpa validasi (`:14,25`).
   - Amplop error JSON kustom `{success: false, message, errors, meta}` hanya menangani **404, 405, dan 422**; status **401, 403, 429, 500, 503** masih mengembalikan format default Laravel `{message}` (dan `AuthController:124,243` membocorkan `$ex->getMessage()` mentah).

---

## 4. Dokumen Terkait
- **[Complete API Endpoints Catalog](endpoints.md)**
- [Security Audit Findings](../security/audit-findings.md)
- [Error Handling Mechanism](../mechanisms/error-handling.md)
