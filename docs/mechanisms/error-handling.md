# Error Handling Mechanism

## 1. Tujuan & Ruang Lingkup
Dokumen ini menjelaskan bagaimana **xProject** menangani exception, error validasi, halaman error HTTP untuk pengguna web, format respons error REST API, sanitasi pesan error, serta mekanisme fallback saat terjadi kegagalan sistem.

**Referensi Implementasi Utama:**
- `bootstrap/app.php:98-171` (penanganan exception terpusat Laravel 13; `app/Exceptions/` kosong — 0 file)
- `app/Platform/Support/ErrorExperienceCatalog.php` (831 baris)
- `resources/views/errors/` (`400..504.blade.php`, `custom.blade.php`, `layouts/error-layout.blade.php`, `partials/*`, `blocked-permanent.blade.php`, `blocked-temporary.blade.php`)
- `resources/css/errors.css` (23,9 KB)
- `app/Http/Controllers/Api/BaseController.php`, `app/Http/Middleware/InjectApiMeta.php`

---

## 2. Alur Penanganan Exception (Web vs. API)

```mermaid
flowchart TD
    EX["Exception / HTTP Abort"]
    CHK{"Request path is api/* ?"}
    API_KNOWN{"404 / 405 / 422?"}
    API_ENV["Custom JSON Envelope (success:false, message, errors, meta) - BUG: request_id pakai req-uniqid() bukan Correlation ID"]
    API_DEF["Default Laravel JSON ({message}) - 401/403/429/500/503 tidak konsisten!"]
    WEB["ErrorExperienceCatalog (Zero-DB, 15 HTTP Status Codes)"]
    SAN["sanitizePublicMessage() + sanitizeDisplayPath() + resolveSafePreviousUrl()"]
    VIEW["errors/{code}.blade.php -> error-layout.blade.php (Inline errors.css + @nonce + Dual-Theme)"]

    EX --> CHK
    CHK -- "Ya" --> API_KNOWN
    API_KNOWN -- "Ya" --> API_ENV
    API_KNOWN -- "Tidak" --> API_DEF
    CHK -- "Tidak" --> WEB --> SAN --> VIEW
```

---

## 3. Rincian Implementasi Aktual

### 3.1 Halaman Error Web (`ErrorExperienceCatalog` — Kekuatan Utama)
- **Zero-Database & Zero-CDN Resilience:** Seluruh 15 kode status (`400, 401, 402, 403, 404, 405, 408, 419, 422, 429, 500, 501, 502, 503, 504`) dirender tanpa satu pun query DB dan tanpa ketergantungan bundel dashboard (`vendor.css`) ataupun CDN eksternal (`errors/layouts/error-layout.blade.php:54` meng-inline `resources/css/errors.css` secara lokal).
- **Sanitasi Kebocoran Informasi (`ErrorExperienceCatalog.php:736-762,816-829`):**
  - `sanitizePublicMessage()` menghapus `SQLSTATE`, stack trace, path filesystem absolut, serta potongan secret sebelum ditampilkan ke pengguna akhir.
  - `sanitizeDisplayPath()` menyembunyikan path yang mengandung token bypass pemeliharaan (`>= 24` hex chars).
  - `resolveSafePreviousUrl()` (`:617-640`) memvalidasi referrer hanya untuk host yang sama (mencegah open redirect dari tombol "Kembali").
- **UX Pemulihan:** mendukung 5 Quad-Ancestor Dark Mode anti-FOUC (membaca cookie tema yang dikecualikan dari enkripsi di `bootstrap/app.php:66-70`), kode referensi korelasi siap salin (`REF-XXXX-XXXX`), hitung mundur `Retry-After` otomatis untuk `429`/`503`, serta template blokir firewall khusus (`blocked-permanent` & `blocked-temporary`).
- **Proteksi Flash Input (`bootstrap/app.php:99-103`):** `dontFlash` melarang penyimpanan `current_password`, `password`, dan `password_confirmation` ke flash session.

### 3.2 Penanganan Error REST API (`bootstrap/app.php:105-171`)
- Renderer kustom mengembalikan amplop JSON standar `{success: false, message, errors: [{field, message}], meta: {timestamp, request_id, path, method}}` **khusus untuk 3 jenis exception:**
  1. `NotFoundHttpException` (404)
  2. `MethodNotAllowedHttpException` (405)
  3. `ValidationException` (422)
- Rute fallback API ditangani oleh `Api\BaseController::apiNotFound()`.

---

## 4. Celah & Ketidakkonsistenan Error Handling Terverifikasi

1. **Amplop JSON API Tidak Lengkap (`bootstrap/app.php:105-171`):** Exception `AuthenticationException` (401), `AuthorizationException` (403), `ThrottleRequestsException` (429), `HttpException` (503), dan error tak terduga (500) pada `api/*` **tidak ditangani renderer kustom**, sehingga jatuh kembali ke format default Laravel `{message}` dan merusak konsistensi kontrak API.
2. **Kebocoran Pesan Exception Mentah pada API (`Api/AuthController.php:124,243`):** Mengembalikan `$ex->getMessage()` / `$th->getMessage()` secara langsung pada respons 500 tanpa memeriksa `config('app.debug')`, berisiko mengekspos pesan SQL/internal.
3. **Ketidaksinkronan `request_id` & Header Tanpa Sanitasi:** `bootstrap/app.php:119,141` membuat `'req-'.uniqid()` alih-alih memakai `CorrelationContextMiddleware::currentId($request)`, sementara `app/Http/Middleware/InjectApiMeta.php:14,25` memantulkan header `X-Request-Id` kiriman client tanpa validasi panjang/karakter.
4. **247 Blok `catch (\Throwable)` Sunyi (95 Kosong Total):** Audit statis Batch F menemukan 247 blok `catch` di `app/` tanpa `Log::`/`report()`/`throw`, termasuk `LogFailedLogin.php:101` yang menyembunyikan crash PHP 8 pada auto-block IP, serta blok kosong di `FirewallService` dan `AuthenticateAttemptGuard` yang dapat menyamarkan kegagalan keamanan kritis.
5. **External Font CDN pada Halaman Blokir Firewall:** Berbeda dari `error-layout.blade.php` yang 100% lokal, `errors/blocked-permanent.blade.php:8-10` dan `errors/blocked-temporary.blade.php:8-10` masih memuat Google Fonts (`Plus Jakarta Sans`) dari CDN eksternal.

---

## 5. Dokumen Terkait
- [Application Lifecycle](../architecture/application-lifecycle.md)
- [API Architecture](../api/README.md)
- [Code Quality Audit](../quality/code-quality.md)
