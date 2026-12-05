# Security Remediation Recommendations (Status: Completed)

> [!NOTE]
> **Status Eksekusi (Pasca Stage 1–5 & Campaign M5/M7/M8 — 5 Desember 2026):** Seluruh gelombang remediasi `P0`, `P1`, dan `P2` pada playbook ini telah **selesai dieksekusi & terverifikasi** (`M5SopAndAuthHardeningTest`, `Stage1IamAndLivewireHardeningTest`, `AllPoliciesCoverageTest`, `M7M8UiUxAndCdnSriInvariantsTest`, `composer audit --locked` = 0, `npm audit` = 0). Catatan implementasi aktual: `IamAccessRequestDetail` telah dihapus (*retired*); `config/session.php` memakai `'secure' => env('SESSION_SECURE_COOKIE', str_starts_with((string) env('APP_URL', ''), 'https://'))` (agar kompatibel HTTP lokal sekaligus aman di HTTPS) dan `'serialization' => env('SESSION_SERIALIZATION', 'php')` dengan `SESSION_ENCRYPT=true` (menjaga `ViewErrorBag`); serta `ServiceStatusManager` & `FormBuilderEditor` telah dikunci dari IDOR & ReDoS.

Dokumen ini menyusun rencana perbaikan keamanan terstruktur berdasarkan temuan di [Security Audit Findings Register](audit-findings.md), diurutkan dari tindakan darurat *pre-production blocker* (**P0**) hingga penguatan arsitektur jangka menengah (**P1–P2**).

---

## 1. Gelombang P0 — Immediate Security Hotfixes (Wajib Sebelum Produksi / Rilis)

1. **Tutup 5 Celah Eskalasi Privilege IAM & API (`SEC-C01`, `SEC-C02`, `SEC-C03`, `SEC-C04`, `SEC-H13`):**
   - Tambahkan `Gate::authorize('iam.manage')`, validasi hierarki `canManage()`, dan `#[Locked]` pada `IamAccessManager`, `IamUserOverrideManager`, `IamRoleDetail`, `IamRoleList`, `IamPermissionList`, dan `IamAccessRequestDetail` (wajibkan `SUPER-ADMIN` untuk manipulasi role level 100 & blokir *self-approval*).
   - Perbaiki `Api\UserController.php:183-184` dari `abort_unless($ok, 403)` menjadi `abort_unless($ok->allowed(), 403, $ok->message())`.
   - Hapus `UserResource` dari blok `catch` penolakan otorisasi di `Api\UserController` (`SEC-H01`).
2. **Tutup Celah Livewire Arbitrary Method/Property & SSRF (`SEC-C06`, `SEC-C07`, `SEC-C08`):**
   - Hapus pemanggilan dinamis `$this->{$method}(...$params)` tanpa allowlist di `WithSweetAlert::verifyPasswordAndCall()`; adopsi pola allowlist eksplisit per komponen.
   - Hapus atau kunci ketat `WithCustomTraits::setProperty()` agar tidak dapat menimpa properti `#[Locked]`.
   - Kunci `PageDinamisForm::executeFieldAction()` hanya ke URL yang terdaftar di skema form DB, validasi via `UrlSafetyValidator::isSafeExternalUrl()`, dan jangan pernah meneruskan cookie sesi ke host eksternal.
3. **Kunci Endpoint API & Vendor Terbuka (`SEC-C10`, `SEC-C11`, `SEC-H11`, `SEC-M02`, `SEC-M03`):**
   - Hapus route `POST /api/notifications` (`testStoreDummy`), perbaiki otorisasi `DELETE /api/notifications/delete/{notification}`, dan cabut/batasi `GET /api/{slug}/notifikasi`.
   - Nonaktifkan atau lindungi 37 route `/waku/dashboard/*` dengan middleware IAM (`whatsapp.manage`), cabut `xdiego1st/laravel-mapku` (menutup 3 route `/api/mapping/*`), dan cabut route rusak `/{slug}/summary`.
   - Kembalikan `throttle:api` pada rute form/static-token serta tambahkan `throttle:login` pada `POST /api/login`.
4. **Perbaiki Isolasi Storage, Firewall & Proxy (`SEC-C05`, `SEC-C09`, `SEC-H06`, `SEC-H07`, `SEC-H12`):**
   - Ubah `trustProxies` di `bootstrap/app.php` dari `'*'` menjadi env `TRUSTED_PROXIES` terbatasi CIDR proxy riil.
   - Pindahkan atau hapus disk `uploads`, `signatures`, `file_excel` agar tidak berada di bawah `storage/app/public`.
   - Perbaiki nama parameter `FirewallService::blockIp()` di `LogFailedLogin.php:77-82`, aktifkan inspeksi WAF/bad-bot untuk registered routes di `FirewallService.php:361`, dan hapus `ImageEditorController.php`.
5. **Selesaikan Konflik CSP Produksi (`SEC-C12`):**
   - Ubah `config/livewire.php:257` menjadi `'csp_safe' => (bool) env('LIVEWIRE_CSP_SAFE', true)`, migrasikan ~55 atribut inline `onclick`/`onchange` (dimulai dari tombol Logout & Select2 bulk bridge) ke listener JS/Alpine CSP-safe, dan pastikan `ToastMagic` menyertakan nonce.
6. **Patch Dependensi & Guard Seeder (`SEC-H15`, Section 5 Audit):**
   - Upgrade `laravel/framework` ke `>= 13.44.1`, Symfony components, `phpunit` `>= 13.4.4`, serta upgrade Vite/PostCSS dan hapus `axios` yang tak terpakai.
   - Tambahkan guard `app()->isProduction()` pada `DatabaseSeeder` dan `UsersSeeder` (serta larang password `'password'`).

---

## 2. Gelombang P1 — Core Hardening & Enforcement Consistency

1. **Tutup Celah Auth & Kebijakan Keamanan (`SEC-H04`, `SEC-H05`, `SEC-H08`, `SEC-H14`, `SEC-H16`):**
   - Implementasikan `MustVerifyEmail` pada `User`, pasang `ensure.has.set.profile` pada `/system/*`, pindahkan `UserActivity` ke grup `web`.
   - Samakan respons error `OtpChallengeService::verifyOtp()` untuk mencegah enumerasi akun.
   - Terapkan enforcement runtime untuk 8 kebijakan `SecurityPolicyEnforcer` (terutama `require_2fa`, `mandatory_2fa_roles`, `session_timeout_minutes`, `ip_whitelist_enabled`), dan gunakan `SecurityPolicyEnforcer` + `AuthSessionInvalidator` di `PageSetProfile`, `UserFormModal`, dan API.
2. **Hardening Bulk Action, Filter & Audit (`SEC-H02`, `SEC-H03`, `SEC-H09`, `SEC-H10`):**
   - Ubah `WithBulkAction::checkBulkActionAuthorization()` menjadi fail-closed & tegakkan policy per-record di dalam job chunk (hilangkan `pluck()` ke RAM).
   - Terapkan strict column allowlist pada `TableFilterService::$columnSearch` dan `WithCustomPagination::$sortColumn`.
   - Perbaiki *prefix-deletion blindspot* di `AuditIntegrityVerifier`, perbaiki `LockTimeoutException` di `RecordAuditEventJob`, pisahkan `AUDIT_HMAC_SECRET` dari `APP_KEY` tanpa fallback literal, dan tambahkan scheduler pembuat partisi bulanan PostgreSQL.
3. **Kunci Storage & Upload (`SEC-M04`, `SEC-M05`, `SEC-M13`, `SEC-M14`):**
   - Hubungkan `FileScannerContract` (`DefaultFileScanner`) ke seluruh upload non-raster, tambahkan `assertFolderWithinRoot()` di `GoogleDriveProvider::delete/exists`, aktifkan `encryptSensitive: true` default di `FormSubmissionService`, dan pasang `FormulaInjectionSanitizer` pada `UserExport`/`PreviewExport`.

---

## 3. Gelombang P2 — Defense-in-Depth & Hygiene

- Daftarkan persistent middleware Livewire (`menu.access`, `iam.permission`, `feature:*`) dan audit `#[Locked]` pada seluruh 90 komponen Livewire.
- Batasi `allowed_classes` di `JobProgress::getRetrySpec()`, kunci CORS & Reverb `allowed_origins` lewat `.env`, ubah `config/session.php` (`secure: true` di prod, `serialization: json`) dan `bcrypt.rounds = 12`, perbaiki jangkar regex `trustHosts`, serta sempurnakan skrip `scripts/lib/identity_replacer.py` (random Reverb secret) & `scripts/lib/git.sh` (secret scanner lengkap).
- Tambahkan test regresi keamanan untuk seluruh 35 endpoint REST API dan 11 Policy yang belum tersentuh test suite.

---

## 4. Dokumen Terkait
- [Security Audit Findings](audit-findings.md)
- [Prioritization Matrix](../roadmap/prioritization.md)
- [Product Evolution Roadmap](../roadmap/product-roadmap.md)
