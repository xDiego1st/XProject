# Settings & Configuration Mechanism

## 1. Tujuan & Ruang Lingkup
Dokumen ini menguraikan seluruh sumber konfigurasi pada **xProject**, prioritas pembacaannya, mekanisme caching & invalidasi, sanitasi unggahan branding, serta temuan celah konfigurasi aktual.

**Referensi Implementasi Utama:**
- `config/*.php` (38 file konfigurasi, terutama `config/platform.php`, `config/sidebar.php`, `config/security.php`, `config/csp.php`, `config/cache.php`)
- `app/Platform/Settings/{TypedWebSettingsRepository,WebSettings,RasterImageUploadService,SidebarService,SmartNavigationService}.php`
- `app/Platform/Iam/IamSetting.php`, `app/Platform/Auth/AuthSettings.php`, `app/Platform/Security/SecurityPolicyEnforcer.php`
- `app/Livewire/Page/Login/WebSettings.php`, `app/Services/System/SystemSettingService.php`, `app/Http/Controllers/WebSettingsController.php`

---

## 2. Hierarki 3 Lapis Konfigurasi & Prioritas Pembacaan

```mermaid
flowchart TB
    L1["Layer A: Environment (.env) - Secret & Infra (Tidak pernah diedit via Web UI)"]
    L2["Layer B: config/*.php (38 file) - Static Defaults & Tier-1 Extension Toggle"]
    L3["Layer C: Runtime Database - web_settings (TypedWebSettingsRepository) & iam_settings (IamSetting)"]
    APP["Application Runtime (Settings, Branding, Sidebar, Auth/Security Policies)"]

    L1 --> L2 --> L3 --> APP
```

| Lapisan | Sumber & Contoh Kunci | Sifat & Akses | Mekanisme Cache |
| :--- | :--- | :--- | :--- |
| **Layer A (`.env`)** | `APP_KEY`, `DB_*`, `AUDIT_HMAC_SECRET`, `BACKUP_ARCHIVE_PASSWORD`, `WAKU_API_KEY`, `EXT_*_ENABLED` | Rahasia & infrastruktur deploy; **read-only dari Web UI** | Dikompilasi oleh `php artisan config:cache` |
| **Layer B (`config/*.php`)** | `config/platform.php`, `config/sidebar.php`, `config/security.php`, `config/csp.php`, `config/backup.php` | Nilai fallback & registry ekstensi | Config cache Laravel |
| **Layer C1 (`web_settings`)** | Identitas aplikasi, logo/favicon/banner, kontak, login notice HTML, teks legal (`terms_and_condition`, `privacy_policy`), aturan Smart Navigation | Dinamis via Web UI (`GET /web/settings`, dilindungi `page.access:web-settings` / `settings.manage`) | **2-tier cache:** static in-memory `$memoizedRecords` + `Cache::remember('websettings:all_map:v2', 600)`. Auto-flush via `WebSettings::booted()` `saved`/`deleted`. |
| **Layer C2 (`iam_settings`)** | Kebijakan password, lockout, `single_session`, `registration_enabled`, `email_verification_required`, `ttd.allowed_roles`, `ip_whitelist` | Dinamis via IAM Security Settings (`GET /system/iam/settings`, dilindungi `iam.manage` / `security.center.manage` + Sudo Mode) | **PERFORMA GAP:** `IamSetting::get()` (`:59-67`) **tidak di-cache** (eksekusi query DB setiap pemanggilan, termasuk pada setiap render sidebar!). Hook `saved`/`deleted` membersihkan cache `SecurityPolicyEnforcer` & `IamCacheManager`. |

---

## 3. Detail Mekanisme Internal

### 3.1 `TypedWebSettingsRepository`
- Mendukung 5 tipe data: `string`, `boolean`, `integer`, `json`, dan `encrypted` (menggunakan `Crypt::encryptString`/`Crypt::decryptString`).
- Memaksa `is_public_safe = false` secara otomatis untuk setiap kunci bertipe `encrypted` dan menyediakan metode `publicSafe()` untuk eksposur publik.
- Melakukan *dual-write* ke kolom lama (`name`, `data`, `type`) bila masih ada pada skema staging demi kompatibilitas.
- **Peringatan Kebocoran API:** `GET /api/{slug}/notifikasi` (`app/Http/Controllers/Api/UserController.php:703-723`) memanggil `WebSettings::pluck('value', 'key')->toArray()` secara langsung — **melewati `publicSafe()`** dan membocorkan seluruh isi tabel `web_settings` ke setiap pengguna Sanctum!

### 3.2 Branding & Sanitasi Gambar (`RasterImageUploadService`)
- Digunakan oleh `app/Livewire/Page/Login/WebSettings.php:334,451,454,464`, `SystemSettingService.php:30`, dan `SystemSettingModal.php:59`.
- Menegakkan allowlist raster ketat (`png`, `jpg`, `jpeg`, `webp`), ukuran `32 B – 2 MB`, dimensi `8x8 – 4096x4096 px`, penolakan ekstensi ganda (`.php.png`), pemindaian byte mentah (`<?php`, `<script`, `<svg`, `<!DOCTYPE`, `<!ENTITY`, `<iframe>`, `javascript:`, `__halt_compiler`), validasi `finfo` + `getimagesizefromstring()`, dan **re-encoding biner GD** untuk menghapus EXIF/polyglot.
- Konten HTML login notice dan teks legal disanitasi oleh `App\Platform\Auth\Support\HtmlNoticeSanitizer` (allowlist DOMDocument).

### 3.3 Temuan Celah & Ketidakkonsistenan Konfigurasi
1. **Pemanggilan `env()` di luar `config/`** (rusak saat `php artisan config:cache`): `app/Http/Middleware/CheckStaticToken.php:13` (`APP_STATIC_API_TOKEN`) dan `app/Http/Controllers/Api/AuthController.php:58` (`TOKEN_EXPIRES_IN`).
2. **Bug Kunci Cache Laravel 13 (`config/cache.php:18`)**: membaca `env('CACHE_DRIVER', 'file')` alih-alih `env('CACHE_STORE', ...)`.
3. **Konflik Kunci Smart Navigation (`SmartNavigationService.php:26,225`)**: membaca `config('sidebar.smart_navigation_defaults')` dan `config('sidebar.trusted_external_domains')`, padahal `config/sidebar.php` hanya mengembalikan array numerik menu (kedua kunci selalu `[]`).
4. **Stub Uji Kanal (`SystemSettingService.php:67-98`)**: `testEmail()` dan `testWA()` hanya menulis `Log::info(...)` dan mengembalikan `true` tanpa mengirim email/WA sungguhan.
5. **Pengaturan User (User Preferences):** terbatas pada preferensi notifikasi per kategori/kanal (`user_notification_preferences` via `GET /account/notifications/preferences`) dan tema Dark/Light sisi client (`app_theme` / `dashlite_theme` / `trezo_theme` di cookie & `localStorage`). Belum ada tabel preferensi pengguna terpadu (bahasa, timezone, densitas tabel).

---

## 4. Dokumen Terkait
- [Configuration Operations](../operations/configuration.md)
- [Core Settings & UI Module](../modules/core-settings-and-ui/README.md)
- [Smart Navigation Confirmation](../modules/smart-navigation-confirmation/README.md)
