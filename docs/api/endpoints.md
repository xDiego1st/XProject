# Complete API Endpoints Catalog

> [!NOTE]
> **Sinkronisasi 1:1 terhadap `php artisan route:list --path=api --json` & `routes/api.php` (Terverifikasi 5 Desember 2026):**
> Seluruh **32 route `routes/api.php`** (`31` operasi endpoint aktif + `1` fallback `/{fallbackPlaceholder}`) dan `1` webhook vendor (`POST /waku/api/webhook`) terdokumentasi 1:1 di bawah ini serta pada **[OpenAPI 3.1 Specification](openapi.yaml)** (`v2.1.0`). Seluruh endpoint memakai amplop JSON seragam (`{success, message, data/errors, meta}` untuk `401/403/404/405/422/429/500/503`), `per_page <= 100`, enkripsi field sensitif pada submit/update form, dan `FormFieldResource` array-safe. Endpoint legacy berbahaya (`/api/geocode/reverse`, `POST /api/notifications`, `GET /api/{slug}/notifikasi`, `/api/mapping/*`) telah dihapus permanen.

Katalog ini mencantumkan seluruh endpoint REST API aktif aplikasi (`routes/api.php`).

---

## 1. Public & Static-Token Endpoints (`routes/api.php:12-25`)

| # | Method | URI | Controller@Method | Middleware | Status Terverifikasi |
| :---: | :---: | :--- | :--- | :--- | :--- |
| 1 | `POST` | `/api/csp-violations` | `Api\Security\CspViolationReportController` | `api`, `throttle:60,1` | **Implemented.** Truncate 2 KB, catat ke log & `system_audit_logs`. |
| 2 | `POST` | `/api/login` | `Api\AuthController@login` | `api`, `throttle:login` | **Implemented.** `AuthenticateAttemptGuard::attemptApi()` (constant-time dummy `Hash::check()` M5), 2FA & lockout enforcement, `SANCTUM_TOKEN_EXPIRATION`. |
| 3 | `GET` | `/api/forms/{slug}` | `Api\FormController@schema` | `api`, `feature:module.dynamic_forms` | **Implemented.** Mengembalikan skema form aktif (`FormFieldResource` array-safe). |
| 4 | `GET` | `/api/{slug}/data/all` | `Api\FormController@listAnswersAll` | `api`, `check.token`, `feature:module.dynamic_forms` | **Implemented.** Dilindungi `CheckStaticToken` (`config('app.static_api_token')` + `hash_equals`), `throttle:api`, & `per_page <= 100`. |
| 5 | `GET` | `/api/{slug}/summary` | `Api\FormController@summary` | `api`, `check.token`, `feature:module.dynamic_forms` | **Implemented.** Dilindungi `CheckStaticToken` & `throttle:api`. |

---

## 2. Sanctum Authenticated Profile & Auth (`routes/api.php:27-34`)

| # | Method | URI | Controller@Method | Middleware | Status Terverifikasi |
| :---: | :---: | :--- | :--- | :--- | :--- |
| 6 | `POST` | `/api/logout` | `Api\AuthController@logout` | `api`, `auth:sanctum` | **Implemented.** Mencabut token Sanctum aktif saat ini. |
| 7 | `GET` | `/api/profile/detail` | `Api\AuthController@detail` | `api`, `auth:sanctum` | **Implemented.** Profil user terautentikasi (`UserResource`). |
| 8 | `POST` | `/api/profile/changePassword` | `Api\AuthController@changePassword` | `api`, `auth:sanctum` | **Implemented.** Menegakkan `SecurityPolicyEnforcer`, `password_histories`, & pencabutan sesi. |
| 9 | `POST` | `/api/profile/updateProfile` | `Api\AuthController@updateProfile` | `api`, `auth:sanctum` | **Implemented.** Memperbarui profil & foto profil tervalidasi. |
| 10 | `POST` | `/api/profile/deleteProfilePhoto` | `Api\AuthController@deleteProfilePhoto` | `api`, `auth:sanctum` | **Implemented.** Menghapus foto profil user terautentikasi. |

---

## 3. Sanctum Authenticated Dynamic Forms (`routes/api.php:36-44`)

Seluruh 5 endpoint berikut memakai `api`, `auth:sanctum`, dan `feature:module.dynamic_forms` dengan `throttle:api` aktif:

| # | Method | URI | Controller@Method | Policy | Status Terverifikasi |
| :---: | :---: | :--- | :--- | :--- | :--- |
| 11 | `POST` | `/api/forms/{slug}/create` | `Api\FormController@submitAnswer` | `FormAnswerPolicy::create` / `FormSubmissionPolicy` | **Implemented.** `encryptSensitive: true` aktif & `WorkflowEngineService` sync ter-cache. |
| 12 | `GET` | `/api/forms/{slug}/detail/{answerId}` | `Api\FormController@showAnswer` | `FormAnswerPolicy::view` | **Implemented.** `whereNumber('answerId')`. |
| 13 | `POST` | `/api/forms/{slug}/update/{answerId}` | `Api\FormController@updateAnswer` | `FormAnswerPolicy::update` | **Implemented.** `encryptSensitive: true` aktif pada `resubmit()`. |
| 14 | `DELETE` | `/api/forms/{slug}/delete/{answerId}` | `Api\FormController@deleteAnswer` | `FormAnswerPolicy::delete` | **Implemented.** |
| 15 | `GET` | `/api/forms/{slug}/data/list` | `Api\FormController@listAnswersUser` | Owner scope | **Implemented.** `per_page <= 100`. |

---

## 4. Sanctum Authenticated Users & Roles (`routes/api.php:49-62`)

| # | Method | URI | Controller@Method | Status Terverifikasi |
| :---: | :---: | :--- | :--- | :--- |
| 16 | `GET` | `/api/account/users` | `Api\UserController@index` | **Implemented.** Scoped by actor role hierarchy (`per_page <= 100`). |
| 17 | `GET` | `/api/account/users/{id}` | `Api\UserController@show` | **Implemented.** `UserPolicy::view` + `whereNumber('id')`. |
| 18 | `POST` | `/api/account/users` | `Api\UserController@store` | **Implemented.** Enforces `UserPolicy::createWithPayload` (`allowed()`) & `SecurityPolicyEnforcer`. |
| 19 | `POST` | `/api/account/users/delete` | `Api\UserController@destroy` | **Implemented.** Batch soft-delete; anti-IDOR denied records omit `UserResource`. |
| 20 | `POST` | `/api/account/users/force-delete` | `Api\UserController@forceDelete` | **Implemented.** Batch permanent delete; anti-IDOR enforced. |
| 21 | `POST` | `/api/account/users/restore` | `Api\UserController@restore` | **Implemented.** Batch restore; anti-IDOR enforced. |
| 22 | `POST` | `/api/account/users/{id}` | `Api\UserController@update` | **Implemented.** `UserPolicy::update` + `whereNumber('id')`. |
| 23 | `POST` | `/api/account/users/{id}/toggle-status` | `Api\UserController@toggleStatus` | **Implemented.** `UserPolicy::toggleStatus` + invalidasi sesi saat suspend. |
| 24 | `POST` | `/api/account/users/{id}/change-password` | `Api\UserController@changePassword` | **Implemented.** `UserPolicy::changePassword`, `SecurityPolicyEnforcer`, & `AuthSessionInvalidator`. |
| 25 | `GET` | `/api/account/roles` | `Api\RoleController@listRoles` | **Implemented.** Assignable roles dalam hierarki aktor. |
| 26 | `GET` | `/api/account/users/role/{role}` | `Api\RoleController@usersByRole` | **Implemented.** Scoped by actor role hierarchy (`per_page <= 100`). |

---

## 5. Sanctum Notifications & API Fallback (`routes/api.php:64-71`)

| # | Method | URI | Controller@Method | Status Terverifikasi |
| :---: | :---: | :--- | :--- | :--- |
| 27 | `GET` | `/api/notifications` | `Api\NotificationController@index` | **Implemented.** `per_page <= 100`. |
| 28 | `POST` | `/api/notifications/read-all` | `Api\NotificationController@markAllAsRead` | **Implemented.** Bulk mark visible notifications as read. |
| 29 | `GET` | `/api/notifications/unread-count` | `Api\NotificationController@unreadCount` | **Implemented.** |
| 30 | `POST` | `/api/notifications/read/{notification}` | `Api\NotificationController@markAsRead` | **Implemented.** |
| 31 | `DELETE` | `/api/notifications/delete/{notification}` | `Api\NotificationController@destroy` | **Implemented.** Notifikasi global/sistem dibatasi hanya untuk admin. |
| 32 | `GET\|HEAD` | `/api/{fallbackPlaceholder}` | `Api\BaseController@apiNotFound` | **Implemented.** Mengembalikan amplop error JSON `404` standar. |

---

## 6. Vendor & Root Operational Endpoints (`route:list`)

1. **`xdiego1st/wa-integration`:**
   - `POST /waku/api/webhook` (`waku.webhook`, middleware `api`) — webhook penerima pesan WhatsApp.
   - Dashboard `/waku/dashboard/*` dinonaktifkan secara default (`WAKU_DASHBOARD_ENABLED=false`) dan dilindungi `iam.permission:whatsapp.manage`.
2. **Root Origin Endpoints (tercakup di `openapi.yaml`):**
   - `GET /metrics` (`Observability\PrometheusMetricsController`) — Prometheus text exposition (bearer token / IP allowlist).
   - `GET /documents/verify/{hash}` (`Extensions\DocumentDownloadController@verify`) — verifikasi SHA-256 publik tanpa PII.
3. **Permanently Removed Legacy Endpoints:**
   - `GET /api/geocode/reverse`, `POST /api/notifications` (`testStoreDummy`), `GET /api/{slug}/notifikasi`, `GET /api/{slug}/summary` (tanpa prefix `check.token` lama), serta 3 rute `xdiego1st/laravel-mapku` (`/api/mapping/*`) telah dihapus permanen.

---

## 7. Dokumen Terkait
- **[OpenAPI 3.1 Specification](openapi.yaml)**
- [API Architecture](README.md)
- [Security Audit Findings](../security/audit-findings.md)
- [Testing Strategy](../quality/testing-strategy.md)
