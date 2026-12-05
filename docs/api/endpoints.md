# Complete API Endpoints Catalog

> [!NOTE]
> **Pembaruan Pasca Stage 1 & Stage 2 (5 Desember 2026):** Seluruh endpoint aktif kini terdokumentasi formal pada **[OpenAPI 3.1 Specification](openapi.yaml)**, memakai amplop error JSON seragam untuk semua kode status (`401/403/404/405/422/429/500/503`), `per_page <= 100`, enkripsi field sensitif pada submit/update form, serta `FormFieldResource` array-safe. Endpoint berbahaya/legacy (`/api/geocode/reverse`, `POST /api/notifications`, `GET /api/{slug}/notifikasi`, `/api/mapping/*`) telah dihapus permanen. Tabel di bawah mencatat referensi historis audit awal beserta status terkininya.

Katalog ini mencantumkan seluruh endpoint REST API aplikasi (`routes/api.php`).

---

## 1. Public & Static-Token Endpoints (`routes/api.php:13-28`)

| # | Method | URI | Controller@Method | Middleware | Status & Temuan Terverifikasi |
| :---: | :---: | :--- | :--- | :--- | :--- |
| 1 | `POST` | `/api/csp-violations` | `Api\Security\CspViolationReportController` | `api`, `throttle:60,1` | **Implemented.** Truncate 2 KB, catat ke log & `system_audit_logs`. |
| 2 | `POST` | `/api/login` | `Api\AuthController@login` | `api` | **Partially Implemented.** Tanpa `throttle:login`, tanpa 2FA, `env('TOKEN_EXPIRES_IN')` (`:58`), leak `$ex->getMessage()` (`:124`). |
| 3 | `GET` | `/api/geocode/reverse` | `Api\GeocodeController@reverse` | `api` (**NO AUTH**) | **Backend Only / Legacy Risk.** Open proxy ke OSM Nominatim tanpa auth & tanpa validasi rentang `lat`/`lon`. |
| 4 | `GET` | `/api/forms/{slug}` | `Api\FormController@schema` | `api`, `feature:module.dynamic_forms` | **Implemented.** Catatan: `FormFieldResource.php:484` cast `$rules` ke string tanpa cek array. |
| 5 | `GET` | `/api/{slug}/data/all` | `Api\FormController@listAnswersAll` | `check.token`, `feature:module.dynamic_forms` (**no `throttle:api`**) | **Partially Implemented.** Tanpa rate limit; `CheckStaticToken` fallback `env()`. |
| 6 | `GET` | `/api/{slug}/summary` | `Api\FormController@summary` | `check.token`, `feature:module.dynamic_forms` (**no `throttle:api`**) | **Partially Implemented.** Tanpa rate limit. |

---

## 2. Sanctum Authenticated Profile & Auth (`routes/api.php:30-36`)

| # | Method | URI | Controller@Method | Middleware | Status & Temuan Terverifikasi |
| :---: | :---: | :--- | :--- | :--- | :--- |
| 7 | `POST` | `/api/logout` | `Api\AuthController@logout` | `api`, `auth:sanctum` | **Implemented.** Menghapus token aktif saat ini. |
| 8 | `GET` | `/api/profile/detail` | `Api\AuthController@detail` | `api`, `auth:sanctum` | **Partially Implemented.** `UserResource` masih mengembalikan field legacy null (`nik`, `no_wa`, `rt`, `rw`, `kecamatan`, `kelurahan`). |
| 9 | `POST` | `/api/profile/changePassword` | `Api\AuthController@changePassword` | `api`, `auth:sanctum` | **Implemented (Bug minor).** `:183` membaca `config('TOKEN_EXPIRES_IN')` (selalu `null`). |
| 10 | `POST` | `/api/profile/updateProfile` | `Api\AuthController@updateProfile` | `api`, `auth:sanctum` | **Implemented (Bug minor).** `:259` membaca `config('TOKEN_EXPIRES_IN')` (selalu `null`). |
| 11 | `POST` | `/api/profile/deleteProfilePhoto` | `Api\AuthController@deleteProfilePhoto` | `api`, `auth:sanctum` | **Implemented.** |

---

## 3. Sanctum Authenticated Dynamic Forms (`routes/api.php:40-50`)

Seluruh 5 endpoint berikut memakai `auth:sanctum` + `feature:module.dynamic_forms` tetapi **melepas `throttle:api`**.

| # | Method | URI | Controller@Method | Policy | Status & Temuan Terverifikasi |
| :---: | :---: | :--- | :--- | :--- | :--- |
| 12 | `POST` | `/api/forms/{slug}/create` | `Api\FormController@submitAnswer` | `FormAnswerPolicy::create/store` | **Partially Implemented.** Tidak mengaktifkan `encryptSensitive: true` pada `FormSubmissionService::submit()`. |
| 13 | `GET` | `/api/forms/{slug}/detail/{answerId}` | `Api\FormController@showAnswer` | `FormAnswerPolicy::view` | **Implemented.** |
| 14 | `POST` | `/api/forms/{slug}/update/{answerId}` | `Api\FormController@updateAnswer` | `FormAnswerPolicy::update` | **Partially Implemented.** Tidak mengaktifkan `encryptSensitive: true` pada `resubmit()`. |
| 15 | `DELETE` | `/api/forms/{slug}/delete/{answerId}` | `Api\FormController@deleteAnswer` | `FormAnswerPolicy::delete` | **Implemented.** |
| 16 | `GET` | `/api/forms/{slug}/data/list` | `Api\FormController@listAnswersUser` | Policy / owner scope | **Implemented.** |

---

## 4. Sanctum Authenticated Users & Roles (`routes/api.php:55-64`)

| # | Method | URI | Controller@Method | Status & Temuan Terverifikasi |
| :---: | :---: | :--- | :--- | :--- |
| 17 | `GET` | `/api/account/users` | `Api\UserController@index` | **Broken.** Query kolom non-eksis `no_wa`, `nik`, `kecamatan`, `kelurahan`, `rt`, `rw` + `scopeForActor` -> SQL error; `per_page` unclamped. |
| 18 | `GET` | `/api/account/users/{id}` | `Api\UserController@show` | **Partially Implemented.** `UserPolicy::view`, field legacy null di `UserResource`. |
| 19 | `POST` | `/api/account/users` | `Api\UserController@store` | **Broken & CRITICAL (`SEC-C03`).** `abort_unless(Response::deny(), 403)` selalu truthy (eskalasi `SUPER-ADMIN`!) + validasi `unique:users,no_wa/nik` crash SQL. |
| 20 | `POST` | `/api/account/users/delete` | `Api\UserController@destroy` | **HIGH IDOR (`SEC-H01`).** Mengembalikan full `UserResource($user)` saat `authorize()` gagal (`:429`). |
| 21 | `POST` | `/api/account/users/force-delete` | `Api\UserController@forceDelete` | **HIGH IDOR (`SEC-H01`).** Sama (`:615`). |
| 22 | `POST` | `/api/account/users/restore` | `Api\UserController@restore` | **HIGH IDOR (`SEC-H01`).** Sama (`:523`). |
| 23 | `POST` | `/api/account/users/{id}` | `Api\UserController@update` | **Broken.** Validasi `no_wa`/`nik` non-eksis (`:282-299`). |
| 24 | `POST` | `/api/account/users/{id}/toggle-status` | `Api\UserController@toggleStatus` | **Broken bagi non-SUPER-ADMIN.** `UserPolicy::toggleStatus` tidak ada; tidak mencabut sesi. |
| 25 | `POST` | `/api/account/users/{id}/change-password` | `Api\UserController@changePassword` | **Broken / Vulnerable.** `UserPolicy::changePassword` tidak ada; bypass `SecurityPolicyEnforcer` & `AuthSessionInvalidator`. |
| 26 | `GET` | `/api/account/roles` | `Api\RoleController@listRoles` | **Partially Implemented.** Mengacu `forActor` di beberapa cabang. |
| 27 | `GET` | `/api/account/users/role/{role}` | `Api\RoleController@usersByRole` | **Broken.** Query kolom legacy non-eksis & `per_page` unclamped. |

---

## 5. Sanctum Notifications, Legacy Settings Dump & Fallback (`routes/api.php:68-79`)

| # | Method | URI | Controller@Method | Status & Temuan Terverifikasi |
| :---: | :---: | :--- | :--- | :--- |
| 28 | `GET` | `/api/notifications` | `Api\NotificationController@index` | **Implemented.** |
| 29 | `POST` | `/api/notifications` | `Api\NotificationController@testStoreDummy` | **CRITICAL (`SEC-C10`).** Dummy debug endpoint tanpa authz & tanpa batas `count` -> flooding & siaran global palsu! |
| 30 | `POST` | `/api/notifications/read-all` | `Api\NotificationController@markAllAsRead` | **Implemented (N+1).** Loop `updateOrCreate` (`:146-158`). |
| 31 | `GET` | `/api/notifications/unread-count` | `Api\NotificationController@unreadCount` | **Implemented.** |
| 32 | `POST` | `/api/notifications/read/{notification}` | `Api\NotificationController@markAsRead` | **Implemented.** |
| 33 | `DELETE` | `/api/notifications/delete/{notification}` | `Api\NotificationController@destroy` | **CRITICAL (`SEC-C10`).** User biasa dapat menghapus notifikasi `all`/`role`/`system` milik semua pengguna. |
| 34 | `GET` | `/api/{slug}/notifikasi` | `Api\UserController@notifikasi` | **CRITICAL (`SEC-C11`).** Membocorkan seluruh tabel `web_settings` ke user mana pun. |
| 35 | `ANY` | `/api/{fallbackPlaceholder}` | `Api\BaseController@apiNotFound` | **Implemented.** 404 JSON envelope. |

---

## 6. Vendor Auto-Registered Endpoints (Terdeteksi di `route:list`)

1. **`xdiego1st/laravel-mapku` (3 route, middleware `[]` — ZERO auth & throttle):**
   - `GET /api/mapping/boundary/{level?}`
   - `GET|OPTIONS /api/mapping/tile/{layer}/{z}/{x}/{y}`
2. **`xdiego1st/wa-integration` (38 route):**
   - `POST /waku/api/webhook` (`api`)
   - 37 rute `/waku/dashboard/*` (termasuk `ai/config`, `ai/persona`, `ai/playground/chat`, `ai/toggle`, `automations/*`) hanya memakai `['web', 'auth']` (**tanpa IAM** — lihat `SEC-H11`).

---

## 7. Dokumen Terkait
- **[OpenAPI 3.1 Specification](openapi.yaml)**
- [API Architecture](README.md)
- [Security Audit Findings](../security/audit-findings.md)
- [Testing Blind Spots](../quality/testing-strategy.md)
