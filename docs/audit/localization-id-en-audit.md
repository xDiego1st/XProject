# xProject (`ProjectStarter v2.1`) — Comprehensive Indonesian / English Localization Audit Report

> **Tanggal Audit:** 5 Desember 2026  
> **Lingkup:** **READ-ONLY FORENSIC AUDIT** (0 perubahan pada source code, konfigurasi, migration, database, dan dependencies)  
> **Lingkungan Terverifikasi:** Laravel `13.45.0`, Livewire `4.4.8` (`csp_safe=true`), PHP `8.5.13`, `https://xproject.test`  
> **Dokumen Pendamping (Inventaris Cakupan 16 Domain & Key):** [`docs/audit/localization-translation-coverage.md`](./localization-translation-coverage.md)

---

## 1. Executive Summary

**Kesimpulan Utama (Root-Cause Headline):**  
Fitur pergantian bahasa **ID / EN** pada header administrator **SEBENARNYA SUDAH MEMILIKI BACKEND PLUMBING YANG BERFUNGSI** (`POST /account/locale` -> `LocalePreferenceController::update()` -> `UserPreferenceService::setLocale()` -> `users.preferences` + `session('app_locale')` -> `ApplyUserPreferences` middleware -> `App::setLocale()` & `Carbon::setLocale()`). Bukti langsung pada sesi live `https://xproject.test/system/reports` menunjukkan bahwa akun admin yang aktif **sudah berada pada locale `en`** (`<html lang="en">`, tombol header menampilkan **`EN`**, dan tanggal header `date_today()` menampilkan **`Saturday, December 5, 2026`**).

**Namun di mata pengguna fitur tampak "tidak bekerja" karena kombinasi 10 akar masalah (`RC-01` s.d. `RC-10`), dengan penyebab dominan:**
1. **`0%` Instrumentasi Terjemahan pada UI Kustom xProject (`RC-01`):** Dari **276 Blade views** (`53` reusable custom components, `105` Livewire views, `partials/`, `auth/`, `errors/`), **95 Livewire PHP classes**, **`config/sidebar.php`**, **`routes/breadcrumbs.php`**, **`ErrorExperienceCatalog.php`**, serta seluruh **JavaScript modules**, terdapat **`0` pemanggilan `__()`, `@lang`, atau `trans()`** pada UI kustom (hanya `1` di `app/Actions/Fortify/UpdateUserPassword.php:31` dan `50` di scaffolding vendor/Jetstream).
2. **Tidak Ada File Terjemahan Aplikasi (`RC-02`) & Cacat File Bawaan `lang/id/` (`RC-03`):** Folder `lang/` hanya memiliki 4 file bawaan Laravel (`auth`, `pagination`, `passwords`, `validation`), `0` file domain UI, `0` file JSON (`lang/id.json`/`lang/en.json`), `lang/id/pagination.php` belum diterjemahkan (`&laquo; Previous` / `Next &raquo;`), dan `lang/id/validation.php` kehilangan **27 key Laravel 13** yang bocor mentah (`validation.current_password`, `validation.ulid`, `validation.max_digits`) karena `config/app.php` mengatur `'locale' => 'id'` sekaligus `'fallback_locale' => 'id'`.
3. **Cacat Integrasi Livewire, Cache, Persistence Guest/Logout & UX (`RC-04` s.d. `RC-10`):** `@persist('sidebar')` + `Sidebar::mount()`, `ProfileSettings::savePreferences()` tanpa full-shell reload + dead event `sweet-alert` + native `<select>`, cache `DashboardService` 180 detik tanpa locale key, `POST /account/locale` terkunci `auth` + reset ke `id` saat logout, missing `HasLocalePreference` pada `User`, dan tombol header berupa single toggle pill alih-alih dropdown 2 pilihan (`ID — Bahasa Indonesia` / `EN — English`).

### Jawaban Langsung atas 14 Pertanyaan Objektif Audit (§2)

| # | Pertanyaan Audit | Jawaban Faktual Berbasis Bukti |
| :-: | :--- | :--- |
| **1** | Bagaimana mekanisme pergantian bahasa saat ini diimplementasikan? | Header (`partials/header.blade.php:180-196`) merender `<form method="POST" action="{{ route('admin.account.locale.update') }}">` berbentuk single toggle pill (`ID`/`EN`) + cerminan mobile (`L256-265`). Form diproses `LocalePreferenceController::update()` -> `UserPreferenceService::setLocale()` -> `302 back()`, lalu diterapkan di setiap request web oleh middleware `ApplyUserPreferences`. Preferensi juga bisa diubah di `/account/profile?tab=preferences` (`ProfileSettings::savePreferences()`). |
| **2** | Apakah tombol ID/EN benar-benar mengubah locale aplikasi? | **Ya, di sisi server (`App::setLocale` & `Carbon::setLocale`)**, terbukti di PHPUnit dan di DOM live (`<html lang="en">`, badge `EN`, `Saturday, December 5, 2026`). **Tidak secara visual pada konten UI** karena hampir seluruh teks UI hardcoded. |
| **3** | Apakah pilihan bahasa disimpan atau hanya sementara? | **Disimpan permanen** ke kolom JSON `users.preferences['locale']` di PostgreSQL dan ke `session('app_locale')` untuk user terautentikasi. |
| **4** | Apakah bahasa tetap dipertahankan saat halaman direfresh? | **Ya** untuk `app()->getLocale()` (dibaca ulang dari `users.preferences` oleh `ApplyUserPreferences`), tetapi konten halaman tetap tampil dalam teks hardcoded aslinya. |
| **5** | Apakah pilihan bahasa bertahan ketika berpindah halaman? | **Ya** di level `app()->getLocale()` pada semua route `web`; namun komponen `@persist('sidebar')` mempertahankan state `mount()` selama `wire:navigate`. |
| **6** | Apakah pilihan bahasa bertahan setelah logout dan login kembali? | **Terpecah:** Saat **logout**, `session()->invalidate()` menghapus `session('app_locale')` dan tidak ada cookie `app_locale`, sehingga halaman guest `/login` langsung kembali ke `'id'`. Saat **login kembali**, `ApplyUserPreferences` membaca `users.preferences['locale']` dari DB sehingga locale akun kembali ke `'en'` (meski `session('app_locale')` belum disinkronkan ulang saat login). |
| **7** | Apakah semua halaman admin menggunakan sistem translation yang sama? | **Tidak.** Custom views/Livewire/Sidebar/Breadcrumbs/Errors (`0%` translator) tidak memakai sistem translation Laravel; hanya pesan validasi default Laravel & Fortify `auth.failed` yang membaca `lang/{id,en}/*.php`, sementara scaffolding Jetstream memakai JSON key tanpa `lang/id.json`. |
| **8** | Apakah teks masih ditulis secara hardcoded? | **Ya (~99,9% UI kustom).** Campuran hardcoded Indonesia (mayoritas) dan hardcoded Inggris (`View Profile`, `Account Setting`, `Login Activity`, `Sign out`, `ErrorExperienceCatalog` headlines). |
| **9** | Apakah komponen Livewire dan Blade merespons perubahan locale dengan benar? | **Parsial/Tidak Konsisten.** Endpoint `POST /livewire-*/update` menjalankan grup `web` (termasuk `ApplyUserPreferences`), sehingga locale server benar pada Livewire AJAX. Namun `ProfileSettings::savePreferences()` tidak me-reload layout luar (`<html lang>`, header, `@persist('sidebar')`), dan `Sidebar::mount()` menyimpan `$this->menus` statis di state Livewire. |
| **10** | Apakah pesan validasi, notifikasi, error, dan komponen dinamis ikut berubah bahasa? | **Sebagian sangat kecil saja.** Validasi aturan dasar Laravel berubah, tetapi 27 aturan baru Laravel 13 bocor key mentah di `id`, `60` call `->validate()` di Livewire (~`146` pesan inline) & `3` `FormRequest` hardcoded ID, `WithSweetAlert`, `WithBulkAction`, `ErrorExperienceCatalog`, `notification_templates`, dan dialog JS SweetAlert2 100% hardcoded. |
| **11** | Apakah terdapat konflik antara session, cookie, user preference, middleware, dan config? | **Ya:** (a) Tidak ada cookie `app_locale` sehingga logout memutus kontinuitas guest; (b) `ApplyUserPreferences` hanya membaca DB untuk user login tanpa menyinkronkan session; (c) `config/app.php` menyetel `locale = 'id'` dan `fallback_locale = 'id'` sehingga key hilang di `id` gagal fallback ke `en`; (d) API routes tidak menjalankan `ApplyUserPreferences`. |
| **12** | Apakah ada mekanisme cache yang menyebabkan bahasa lama tetap ditampilkan? | **Ya.** `DashboardService::getAdaptiveAnalytics()` (`L191,200,271`) men-cache KPI, grafik, dan `now()->translatedFormat()` selama **180 detik** dengan key tanpa locale (`dashboard_analytics_u{id}_{period}_{sig}`). `SidebarService` & `SidebarMenuRegistry` juga tidak menyertakan locale pada key cache. |
| **13** | Apa penyebab utama fitur belum berfungsi? | **Bukan tombolnya yang mati**, melainkan **implementasi localization berhenti di lapisan fondasi (backend plumbing)** tanpa lapisan presentasi (`lang/` domain files, `__()` di Blade/Livewire/Sidebar/Breadcrumbs/JS), diperparah oleh cache tanpa locale, `@persist('sidebar')`, fallback `id -> id`, dan UX toggle pill. |
| **14** | Bagaimana strategi perbaikan yang paling tepat tanpa merusak mekanisme lain? | Implementasi bertahap **6 Stage (A–F)** di atas `UserPreferenceService` yang sudah ada (tanpa migrasi DB baru untuk locale user): perbaiki UX dropdown & persistence cookie+session+DB, perbaiki cache key + `@persist` sync + `HasLocalePreference`, lengkapi `lang/{id,en}/*.php` + `lang/{id,en}.json`, instrumentasi bertahap dari shared layout/reusable kit -> modul inti -> ekstensi, dan kunci regresi via automated parity & feature tests. |

---

## 2. Current Implementation (Phase 1 — Language Switcher Discovery)

### 2.1. Lokasi & Anatomi Switcher Aktual

1. **Header Desktop (`resources/views/partials/header.blade.php:179-196`):**
   - Menentukan bahasa aktif dari locale backend aktual: `$currentAppLocale = app()->getLocale() === 'en' ? 'en' : 'id';` dan target toggle `$nextAppLocale = $currentAppLocale === 'en' ? 'id' : 'en';`.
   - Merender **tombol submit tunggal** (bukan dropdown dua pilihan `ID — Bahasa Indonesia` / `EN — English`) dengan teks `{{ strtoupper($currentAppLocale) }}` di dalam `<form method="POST" action="{{ route('admin.account.locale.update') }}">` dan `<input type="hidden" name="locale" value="{{ $nextAppLocale }}">`.
   - Tooltip hardcoded Indonesia: `Ganti bahasa antarmuka ke {{ strtoupper($nextAppLocale) }}`.
2. **Header Mobile `< 576px` (`resources/views/partials/header.blade.php:256-265`):**
   - Pill topbar disembunyikan (`d-none d-sm-inline-flex`) dan dicerminkan di dalam User Profile Dropdown (`<li class="d-sm-none">`) menggunakan form identik yang disubmit via event delegation CSP-safe `[data-csp-submit-closest-form]` (`resources/js/utils/csp-helpers.js:961-967`).
3. **Halaman Preferensi Profil (`resources/views/livewire/page/login/profile-settings.blade.php:828-888` & `app/Livewire/Page/Login/ProfileSettings.php:66-82`):**
   - Menyediakan 4 native `<select class="form-select">` (`prefLocale`, `prefTimezone`, `prefDateFormat`, `prefTableDensity`) yang memanggil `wire:submit.prevent="savePreferences"` menggunakan konstanta `UserPreferenceService::ALLOWED_LOCALES`.
4. **Route & Controller:**
   - `routes/web.php:131`: `Route::post('/account/locale', [LocalePreferenceController::class, 'update'])->name('admin.account.locale.update');` berada di dalam grup middleware `web`, `auth`, `Laravel\Jetstream\Http\Middleware\AuthenticateSession`, `verified`, dan `ensure.has.set.profile`.
   - `app/Http/Controllers/Account/LocalePreferenceController.php:15-25`: memvalidasi `locale` (`required|string|in:id,en`), memanggil `$preferences->setLocale($user, $validated['locale'])`, dan mengembalikan `return back();` (`HTTP 302`).

### 2.2. Diagram Alur Implementasi Aktual (As-Is)

```mermaid
flowchart LR
    U["User clicks ID / EN pill (header.blade.php:184)"] --> F["HTML Form POST /account/locale (_token + locale)"]
    F --> C["LocalePreferenceController::update() (validate in:id,en)"]
    C --> S["UserPreferenceService::setLocale()"]
    S --> SES["session()->put('app_locale', locale)"]
    S --> DB["users.preferences JSON saved (2 extra Schema::has* queries)"]
    S --> R["HTTP 302 Redirect back()"]
    R --> MW["GET page -> web group -> ApplyUserPreferences"]
    MW --> APP["App::setLocale() + Carbon::setLocale()"]
    APP --> PARTIAL["Berubah: <html lang>, badge ID/EN, date_today(), default Laravel Validator"]
    APP --> FROZEN["TIDAK Berubah: Sidebar, Breadcrumbs, Header menu, Dashboard, Tables, Modals, Alerts, Errors (99.9% Hardcoded)"]
```

---

## 3. Architecture Analysis (Phases 2, 3, 4, 5, 7 & 8)

### 3.1. Konfigurasi Localization Laravel & Konteks Eksekusi (Phase 2)

- **`config/app.php`:** `'locale' => 'id'` (`L81`), `'fallback_locale' => 'id'` (`L93`), `'faker_locale' => 'en_US'` (`L105`), `'timezone' => 'Asia/Jakarta'` (`L69`). Tidak ada konfigurasi `available_locales` di `config/app.php`; daftar bahasa di-hardcode pada konstanta `UserPreferenceService::ALLOWED_LOCALES` (`['id' => 'Bahasa Indonesia (ID)', 'en' => 'English (EN)']`).
- **Resolution per Konteks Runtime:**

| Konteks Eksekusi | Locale Aktual yang Berjalan | Celah / Temuan |
| :--- | :--- | :--- |
| **Application Boot / Artisan CLI** | `'id'` (`config('app.locale')`) | Konsisten untuk boot default. |
| **Web Request (Authenticated)** | `$user->preferences['locale']` via `ApplyUserPreferences` | Berjalan benar di grup `web`, namun fallback `id -> id` membocorkan key validasi hilang. |
| **Web Request (Guest)** | `session('app_locale')` -> fallback `'id'` | Tidak ada route guest switcher; logout menghapus session sehingga selalu kembali ke `'id'`. |
| **Livewire AJAX (`POST /livewire-96913871/update`)** | Grup `web` aktif -> `ApplyUserPreferences` berjalan | Locale server tetap terjaga selama Livewire update, tetapi mutasi locale dari dalam Livewire (`ProfileSettings`) tidak menyegarkan layout luar & `@persist('sidebar')`. |
| **REST API (`routes/api.php`)** | Selalu `'id'` (`config('app.locale')`) | `ApplyUserPreferences` **tidak terdaftar** pada `$middleware->api(...)` (`bootstrap/app.php:95-98`); tidak membaca `Accept-Language` atau `$user->preferences['locale']`; seluruh amplop error `401/403/404/405/422/429` hardcoded Indonesia (`bootstrap/app.php:127-250`). |
| **Queued Jobs (`TrackedJob`, Exports, Bulk)** | Selalu `'id'` (worker boot default) | Job tidak menyimpan/memulihkan locale aktor pengirim. |
| **Notifications & Email** | Selalu `'id'` / single-language template | `App\Models\User` **tidak mengimplementasikan `HasLocalePreference`** (`preferredLocale()`); tabel `notification_templates` tidak memiliki kolom/varian locale. |
| **Documents & Reports Export** | Hardcoded template/kolom | Tidak mengikuti locale pengguna aktif. |

### 3.2. Evaluasi Skenario Locale Persistence (Phase 3)

| Scenario | Expected Behavior | Status Backend (`app()->getLocale()`) | Status UI Terlihat | Verdict |
| :--- | :--- | :--- | :--- | :---: |
| **User memilih EN** | Antarmuka berubah ke English | Berubah ke `en`, disimpan ke DB & session | Hanya `<html lang>`, badge `EN`, & `date_today()` berubah; UI lainnya tetap ID | **FAIL (UI)** |
| **User memilih ID** | Antarmuka berubah ke Indonesia | Berubah ke `id`, disimpan ke DB & session | Badge `ID` & `date_today()` berubah; bagian hardcoded EN (`View Profile`, `ErrorExperienceCatalog`) tetap EN | **FAIL (Konsistensi)** |
| **Refresh halaman** | Bahasa tetap | Tetap (dibaca ulang dari `users.preferences`) | Tetap inkonsisten (`EN` badge + konten ID) | **PARTIAL** |
| **Berpindah halaman (`<a>` / `wire:navigate`)** | Bahasa tetap | Tetap pada setiap request `web` | Sidebar `@persist('sidebar')` mempertahankan `$this->menus` awal `mount()` | **PARTIAL** |
| **Membuka halaman admin lain** | Bahasa tetap | Tetap (`ApplyUserPreferences` aktif) | Seluruh 56 halaman admin tetap hardcoded | **FAIL (UI)** |
| **Livewire update** | Bahasa tetap | Tetap (`POST /livewire-*/update` menjalankan `web`) | Tetap; namun `ProfileSettings::savePreferences()` membuat header/sidebar tidak sinkron hingga hard reload | **PARTIAL** |
| **Livewire navigation (`wire:navigate`)** | Bahasa tetap | Tetap | `@persist('sidebar')` & `@persist('scheduler-task-dock')` tidak di-remount | **RISK / PARTIAL** |
| **Logout** | Tidak terjadi inkonsistensi locale | **Reset ke `id`**: `session()->invalidate()` menghapus `app_locale`, tidak ada cookie | `/login` langsung kembali ke `id` (dan hardcoded ID) | **FAIL** |
| **Login kembali** | Preferensi sesuai kebijakan aplikasi | Kembali ke locale tersimpan di `users.preferences` (`en`), namun `session('app_locale')` belum disinkronkan | Badge `EN` kembali muncul, konten UI tetap ID | **PARTIAL** |
| **Membuka tab baru** | Preferensi konsisten | Konsisten untuk user login (dari DB); untuk guest bergantung session browser | Sama seperti di atas | **PASS (Auth) / PARTIAL (Guest)** |
| **Session expired** | Fallback yang benar | Kembali ke `config('app.locale')` (`id`) karena tidak ada cookie | Kembali ke `id` tanpa error | **PASS (Fallback)** |

### 3.3. Middleware & Request Lifecycle (Phase 4)

Pada `bootstrap/app.php:82-91`, `$middleware->web(...)` menambahkan `ApplyUserPreferences::class` di bagian `append` (berjalan **setelah** `StartSession` dan `AuthenticateSession`, dan **sebelum** route middleware `auth` & controller/Livewire rendering).

```mermaid
sequenceDiagram
    participant B as Browser
    participant W as Web Middleware (StartSession + AuthSession)
    participant P as ApplyUserPreferences
    participant R as Controller / Livewire
    participant V as Blade / View Render

    Note over B,V: 1. Switch Locale Request (POST /account/locale)
    B->>W: POST /account/locale (locale=en, _token)
    W->>P: handle() -> reads OLD user.preferences['locale'] ('id')
    P->>R: LocalePreferenceController::update()
    R->>R: UserPreferenceService::setLocale(user, 'en') -> DB + Session
    R-->>B: HTTP 302 Redirect back()

    Note over B,V: 2. Subsequent Request (GET /dashboard or POST /livewire-*/update)
    B->>W: GET /dashboard (or Livewire update)
    W->>P: handle() -> reads NEW user.preferences['locale'] ('en')
    P->>P: App::setLocale('en') + Carbon::setLocale('en')
    P->>R: Livewire Component mount()/render()
    R->>V: Render Blade (date_today()=EN, <html lang="en">, hardcoded strings=ID)
    V-->>B: HTML / Livewire JSON Response
```

**Catatan Konfigurasi & Cache:** `php artisan config:cache` tidak memblokir `App::setLocale()` karena runtime locale diubah pada instance `Application` per request. Namun `ApplyUserPreferences` hanya mengandalkan `config('app.locale')` sebagai default; bila `fallback_locale` sama-sama `'id'`, cache config hanya mengunci fallback yang keliru tersebut.

### 3.4. Integrasi Livewire, Blade & Frontend (Phase 5)

1. **Ketidaksinkronan `ProfileSettings::savePreferences()` (`app/Livewire/Page/Login/ProfileSettings.php:66-82`):**
   - Menjalankan `App::setLocale($saved['locale'])` di dalam XHR Livewire tanpa melakukan hard redirect -> `<html lang>`, pill `ID`/`EN` di `partials/header.blade.php`, tanggal `date_today()`, dan `@persist('sidebar')` tetap menampilkan bahasa lama sampai refresh manual.
   - Baris `81` memanggil `$this->dispatch('sweet-alert', ...)` (**dead event** tanpa listener, melanggar Rule 2 ToastMagic di `AGENTS.md`).
   - View `profile-settings.blade.php:843-872` menggunakan 4 `<select class="form-select">` native (melanggar Rule 3 Searchable Select2).
2. **Stale `@persist('sidebar')` (`resources/views/layouts/base.blade.php:498` + `app/Livewire/Partials/Sidebar.php:16-19`):**
   - `Sidebar` membekukan `$this->menus = $sidebarService->build(false);` di `mount()` dan dipersistensikan antar `wire:navigate`. Bila sidebar diterjemahkan kelak tanpa reactive refresh atau hard reload saat switch bahasa, sidebar akan tertinggal di bahasa lama sementara konten halaman berubah.
3. **Header & User Dropdown Campuran ID/EN (`resources/views/partials/header.blade.php`):**
   - Saat locale `en` aktif di live browser: tombol cari berbunyi `Cari ⌘K`, tooltip bahasa berbunyi `Ganti bahasa antarmuka ke ID`, dan user dropdown mencampur `View Profile`, `Account Setting`, `Login Activity`, `Aktivitas Saya`, `Bahasa: EN → ID`, `Sign out`.
4. **JavaScript & Alpine.js Hardcoded Labels:**
   - `resources/js/utils/csp-helpers.js` (`L67-68,98-99,139`), `resources/views/partials/scripts.blade.php` (`L101-102,132-133`), `public/assets/js/custom/custom-scripts.js:100`, dan `resources/js/modules/iam/iam-access-editor.js` (`L111,119,138`) mem-hardcode `'Ya, Hapus'`, `'Ya, Lanjutkan'`, `'Batal'`, `'Apakah Anda yakin?'`. Belum ada bridge kamus `window.__i18n` yang disuntikkan dari Blade.

### 3.5. Database & User Preference Audit (Phase 7)

- **Migrasi Eksisting:** `database/migrations/2026_12_05_000010_add_preferences_and_announcements_tables.php` (`L13-17`) sudah menambahkan kolom `json('preferences')->nullable()` pada tabel `users`.
- **Model `User` (`app/Models/User.php`):** Kolom `'preferences'` sudah ada di `$fillable` (`L80`) dan di-cast `'preferences' => 'array'` (`L239`).
- **Kesimpulan Migrasi:** **TIDAK diperlukan migrasi database baru** untuk menyimpan preferensi bahasa pengguna terautentikasi; mekanisme `users.preferences` + `UserPreferenceService` sudah tersedia dan aktif.
- **Temuan Efisiensi & Integritas:**
  1. `UserPreferenceService::update()` (`L107`) memanggil `Schema::hasTable('users') && Schema::hasColumn('users', 'preferences')` pada **setiap** klik ganti bahasa (menambah 2 query metadata `information_schema` setiap request mutasi).
  2. `'preferences'` tidak masuk `User::$auditIgnored` (`User.php:87-93`), sehingga setiap klik tombol bahasa oleh admin mencatat record audit model `User` baru.
  3. Tiga preferensi pendamping di kolom yang sama (`timezone`, `date_format`, `table_density`) disimpan di DB tetapi **belum pernah dikonsumsi** oleh `ApplyUserPreferences` maupun komponen tabel/tanggal.

### 3.6. Cache & Performance Audit (Phase 8)

| Sumber Cache | File & Lokasi | Cache Key Aktual | Masalah Terkait Locale |
| :--- | :--- | :--- | :--- |
| **Dashboard Analytics (`180s`)** | `app/Services/DashboardService.php:191,200,271` | `dashboard_analytics_u{id}_{period}_{permSig}` & `superadmin_dashboard_analytics_{period}` | **KRITIS:** Men-cache `period_label`, `generated_at` (`now()->translatedFormat()`), KPI titles, dan chart labels **tanpa `app()->getLocale()`** -> ganti bahasa tetap menampilkan teks cache bahasa lama hingga 3 menit! |
| **Sidebar Dynamic Forms (`60s`)** | `app/Platform/Settings/SidebarService.php:164` | `sidebar_dynamic_forms` | Tidak menyertakan locale bila deskripsi fallback dinamis dilokalisasi. |
| **Sidebar Menu Registry** | `app/Platform/Iam/SidebarMenuRegistry.php:278,368` | `iam:v{ver}:route_to_menu_key_map` & role cache | Menyimpan metadata/label menu tanpa segmentasi locale. |
| **Compiled Blade Views** | `storage/framework/views/` | Hash file Blade | **Aman** bila memakai `{{ __('...') }}` (dievaluasi saat runtime PHP, bukan compile-time). |
| **Full-Page Reload saat Switch** | `LocalePreferenceController::update()` (`return back()`) | — | Reload penuh memang **tepat dan disarankan** saat ganti bahasa karena menyegarkan `<html lang>`, `@persist('sidebar')`, header, dan `window.__i18n` secara atomik (terjadi jarang). |

---

## 4. Translation Coverage Summary (Phase 6)

Rincian penuh per key `lang/` dan pemetaan seluruh **16 domain aplikasi** tersedia pada laporan pendamping [`docs/audit/localization-translation-coverage.md`](./localization-translation-coverage.md). Ringkasan temuan:
- **0 pemanggilan `__()` / `@lang` / `trans()`** pada `53` komponen reusable (`resources/views/components/custom/`), `105` Livewire views (`resources/views/livewire/`), `partials/`, `auth/`, `errors/`, `config/`, dan `routes/`.
- **1 pemanggilan `__()`** di seluruh `app/` (`app/Actions/Fortify/UpdateUserPassword.php:31`), memakai JSON key tanpa `lang/id.json`.
- **27 key validasi Laravel 13 hilang** di `lang/id/validation.php` (`67` vs `94` key di `en`), `0` atribut di `validation.attributes`, dan `lang/id/pagination.php` masih berbahasa Inggris (`&laquo; Previous` / `Next &raquo;`).
- **60 pemanggilan `->validate()`** di `app/Livewire/` (~`146` baris pesan inline) dan `3` `FormRequest` menyisipkan pesan validasi hardcoded Indonesia.

---

## 5. Test & Reproduction Matrix (Phase 9)

Seluruh pengujian dijalankan secara **100% non-mutatif** (tanpa mengubah data pengguna atau konfigurasi database lokal):

| Test ID | Scenario | Expected | Actual | Result | Verification Method & Evidence |
| :--- | :--- | :--- | :--- | :---: | :--- |
| `LOC-01` | Inspect active live admin header & page (`/system/reports`) | Bila `EN` aktif, seluruh UI tampil dalam English | `htmlLang="en"`, badge `EN`, `headerDateText="Saturday, December 5, 2026"`, tetapi `searchBtn="Cari ⌘K"`, tooltip `"Ganti bahasa antarmuka ke ID"`, sidebar `"Dasbor & Utama"`, hero desc/button `"Buat Laporan"`, empty state `"Belum ada laporan tersimpan"`, user menu campur `"View Profile"` + `"Aktivitas Saya"` | **FAIL (UI Hardcoded)** | **Verified by execution** — Passive read-only Chrome DevTools DOM snapshot (`pageId: 1`, `https://xproject.test/system/reports`, zero clicks/POSTs) |
| `LOC-02` | `POST /account/locale` (`locale=en`) + invalid locale (`fr`) + `GET` middleware apply | `en` tersimpan ke DB, `fr` ditolak `422`/validation error, request berikut `app()->getLocale() === 'en'` | `POST /account/locale` redirect `302`, `UserPreferenceService::get($user)['locale'] === 'en'`, `fr` gagal validasi, `GET /account/access-requests` -> `app()->getLocale() === 'en'` | **PASS (Backend Plumbing)** | **Verified by execution** — Isolated PHPUnit `Step3CommandPaletteLocaleAndAnnouncementsTest::test_user_preferences_and_locale_switcher_persist_and_apply_middleware` (`1 passed, 10 assertions, 0.66s`) |
| `LOC-03` | `ProfileSettings::savePreferences()` persist `prefLocale='id'` via Livewire | Preferensi tersimpan & seluruh tampilan sinkron ke `id` | DB `users.preferences` berubah ke `id`, **tetapi** tidak ada redirect (outer layout/header/`@persist('sidebar')` tidak re-render) dan memicu dead event `sweet-alert` | **PARTIAL / FAIL (Shell Sync & Toast)** | **Verified by execution** (PHPUnit persistence) + **Verified by static code inspection** (`ProfileSettings.php:66-82`, `profile-settings.blade.php:843-872`) |
| `LOC-04` | Validasi standar & aturan Laravel 13 baru (`required`, `ulid`, `max_digits`, `current_password`) di `id` vs `en` | Pesan terjemahan manusiawi di `id` dan `en` | Di `en`: seluruhnya terbaca (`The code field must be a valid ULID.`). Di `id`: `required` -> `name harus diisi.`, **tetapi** `ulid` -> `validation.ulid`, `max_digits` -> `validation.max_digits`, `current_password` -> `validation.current_password` (key mentah bocor!) | **FAIL (Key Leak in ID)** | **Verified by execution** — Read-only `php artisan tinker --execute` (`config.locale=id`, `config.fallback=id`) |
| `LOC-05` | `__('pagination.previous')`, `__('pagination.next')`, `__('Delete Account')`, `date_today()` di `id` vs `en` | ID mengeluarkan teks Indonesia, EN mengeluarkan English | `date_today()` berubah (`Sabtu, 5 Desember 2026` vs `Saturday, December 5, 2026`), **tetapi** `pagination.previous` tetap `&laquo; Previous` di `id` & `__('Delete Account')` tetap `Delete Account` di `id` | **FAIL (Missing ID JSON & Pagination)** | **Verified by execution** — Read-only `php artisan tinker --execute` |
| `LOC-06` | Livewire AJAX update (`POST /livewire-*/update`) mempertahankan locale | Middleware `ApplyUserPreferences` berjalan pada Livewire update | Route `POST livewire-96913871/update` memiliki middleware `web` yang memuat `ApplyUserPreferences` | **PASS (Middleware)** | **Verified by static code inspection** (`php artisan route:list --json` + `bootstrap/app.php:82-91`) |
| `LOC-07` | Logout & buka halaman guest `/login` setelah memilih `EN` | Preferensi bahasa tetap konsisten / dapat diganti di `/login` | `POST /logout` meng-invalidate session (`app_locale` hilang), tidak ada cookie `app_locale`, `POST /account/locale` dilindungi `auth` -> `/login` langsung kembali ke `id` | **FAIL (Guest/Logout Reset)** | **Verified by static code inspection** (`ApplyUserPreferences.php:22-30`, `routes/web.php:131`, `resources/views/auth/login.blade.php`) |
| `LOC-08` | Dashboard analytics cache saat ganti `ID <-> EN` | Label KPI, grafik, dan `generated_at` langsung mengikuti bahasa baru | Cache key `dashboard_analytics_u{id}_{period}_{sig}` (`TTL 180s`) tidak menyertakan locale -> data bahasa lama bertahan 3 menit | **FAIL (Stale Cache)** | **Verified by static code inspection** (`DashboardService.php:191,200,270-276`) |
| `LOC-09` | Klik live `ID -> EN -> ID` & logout/re-login pada akun admin asli di browser lokal | Verifikasi end-to-end live DB write | Sengaja **tidak dieksekusi** agar mematuhi aturan audit `READ-ONLY` (dilarang mengubah database lokal) | **Not tested (By Audit Scope)** | Dibatasi oleh §3 Strict Audit Scope (`Dilarang mengubah database`); alur HTTP & DB sudah terverifikasi terisolasi di `LOC-02` |

---

## 6. Root Cause Analysis (Phase 10)

Seluruh 10 root cause di bawah ini **terbukti secara empiris** melalui eksekusi dan/atau inspeksi kode langsung (bukan dugaan):

### `RC-01` — `0%` Instrumentasi Translator pada Seluruh UI Kustom xProject
- **Severity:** **Critical**
- **Description:** Seluruh template Blade kustom, Livewire components, konfigurasi menu sidebar, breadcrumbs, katalog halaman error, dan skrip JavaScript menulis teks antarmuka secara hardcoded tanpa memanggil `__()`, `@lang`, atau `trans()`.
- **Evidence:** Scan penuh repository menunjukkan `0` pemanggilan `__()`/`@lang` di `resources/views/components/custom/` (`53` file), `resources/views/livewire/` (`105` file), `resources/views/partials/`, `resources/views/auth/`, `resources/views/errors/`, `config/`, dan `routes/`, serta hanya `1` di `app/` (`UpdateUserPassword.php:31`). Live DOM `/system/reports` dengan `htmlLang="en"` tetap merender teks Indonesia.
- **Affected Files:** `resources/views/{partials,auth,errors,layouts/pagination-custom,components/custom,livewire}/**/*.blade.php`, `config/sidebar.php`, `routes/breadcrumbs.php`, `app/Platform/Support/ErrorExperienceCatalog.php`, `app/Livewire/**/*.php`.
- **Affected Components:** Header, Sidebar, Breadcrumbs, Command Palette, Dashboard, seluruh 56 halaman Admin/IAM/System/Extensions, Table/Filter/Pagination kit, Modals, Auth & Error pages.
- **User Impact:** Pengguna melihat tombol `ID`/`EN` berubah tetapi 99,9% isi layar tidak berubah bahasa.
- **Technical Impact:** Perubahan `App::setLocale()` pada middleware tidak memiliki konsumen di lapisan presentasi.
- **Recommended Fix:** Bangun kamus domain `lang/{id,en}/*.php` + `lang/{id,en}.json` dan migrasi bertahap mulai dari global shell & reusable UI kit -> modul inti -> ekstensi (Stage D).
- **Validation Method:** Feature test rendering halaman inti dalam `id` vs `en` yang mengassert perubahan string nyata + grep audit anti-hardcoded.

### `RC-02` — Tidak Adanya File Terjemahan Aplikasi & Hilangnya `lang/{id,en}.json`
- **Severity:** **Critical**
- **Description:** Direktori `lang/` hanya menyimpan 4 file default framework (`auth`, `pagination`, `passwords`, `validation`) tanpa satupun file domain aplikasi maupun `lang/id.json` / `lang/en.json`.
- **Evidence:** `find lang -type f` hanya menghasilkan 8 file; `php artisan tinker` membuktikan `__('Delete Account')` di locale `id` tetap mengembalikan `'Delete Account'`.
- **Affected Files:** `lang/id/`, `lang/en/`, `app/Actions/Fortify/UpdateUserPassword.php:31`, `resources/views/{profile,api,emails,components/validation-errors}/*.blade.php`.
- **Affected Components:** Seluruh sistem terjemahan Laravel & tampilan Fortify/Jetstream.
- **User Impact:** Tidak ada sumber string Inggris untuk UI aplikasi, dan string JSON Jetstream/Fortify tetap Inggris di mode Indonesia.
- **Technical Impact:** Translator selalu mengembalikan key mentah.
- **Recommended Fix:** Buat struktur domain `lang/{id,en}/*.php` + `lang/id.json` & `lang/en.json` sesuai Stage D.
- **Validation Method:** Automated parity test memverifikasi kesamaan seluruh key antara `lang/id/*` dan `lang/en/*`.

### `RC-03` — Cacat `lang/id/validation.php` (`-27` Key), `lang/id/pagination.php` Belum Diterjemahkan, dan Konflik `fallback_locale = 'id'`
- **Severity:** **High**
- **Description:** `lang/id/validation.php` (`67` key) tertinggal 27 aturan validasi Laravel 13 dibanding `lang/en/validation.php` (`94` key) dan tidak memiliki array `attributes`; `lang/id/pagination.php` masih berisi `'&laquo; Previous'` / `'Next &raquo;'`; dan `config/app.php:93` menyetel `'fallback_locale' => 'id'` yang identik dengan `'locale' => 'id'`.
- **Evidence:** Output `tinker` saat `locale=id`: `validation.ulid`, `validation.max_digits`, `validation.current_password` tercetak mentah; `pagination.previous` tercetak `&laquo; Previous`.
- **Affected Files:** `config/app.php:81,93`, `lang/id/validation.php`, `lang/en/validation.php`, `lang/id/pagination.php`, `resources/views/layouts/pagination-custom.blade.php`.
- **Affected Components:** Seluruh form validasi Laravel/Livewire dan komponen pagination.
- **User Impact:** Error validasi menampilkan key teknis mentah seperti `validation.current_password` dan nama kolom mentah (`phone_e164`).
- **Technical Impact:** Mekanisme fallback bawaan Laravel menjadi lumpuh total untuk locale default `id`.
- **Recommended Fix:** Lengkapi seluruh 27 key + `attributes` di `lang/id/validation.php` & `lang/en/validation.php`, terjemahkan `lang/id/pagination.php`, hubungkan `pagination-custom.blade.php` ke translator, dan atur `fallback_locale` yang tepat (`en` + CI key parity guard).
- **Validation Method:** Unit test yang memvalidasi `array_diff_key` antara `lang/id/*` dan `lang/en/*` menghasilkan `[]` (nol selisih).

### `RC-04` — Hardcoded Validation Messages, SweetAlert2, ToastMagic & JS Dialogs
- **Severity:** **High**
- **Description:** Sebanyak `60` pemanggilan `->validate()` di `app/Livewire/` (~`146` pesan inline), `3` `FormRequest` (`StoreUserRequest`, `UpdateUserRequest`), `PageSetProfile::messages()`, `WithSweetAlert.php`, `WithBulkAction.php`, serta skrip JS (`csp-helpers.js`, `scripts.blade.php`, `custom-scripts.js`, `iam-access-editor.js`) mem-hardcode pesan Indonesia langsung di kode.
- **Evidence:** `WithSweetAlert.php:66,71,99,126,148-149` (`'Berhasil'`, `'Gagal :('`, `'Apakah kamu yakin?'`), `csp-helpers.js:67-68` (`'Ya, Hapus'`, `'Ya, Lanjutkan'`, `'Batal'`), `StoreUserRequest.php:38`.
- **Affected Files:** `app/Traits/WithSweetAlert.php`, `app/Platform/UI/Traits/WithBulkAction.php`, `app/Http/Requests/*.php`, `app/Livewire/**/*.php`, `resources/js/utils/csp-helpers.js`, `resources/views/partials/scripts.blade.php`, `resources/js/modules/iam/iam-access-editor.js`.
- **Affected Components:** Seluruh dialog konfirmasi SweetAlert2, notifikasi ToastMagic, bulk actions, dan form validation feedback.
- **User Impact:** Konfirmasi hapus, notifikasi sukses/gagal, dan error form tetap berbahasa Indonesia saat mode `EN`.
- **Technical Impact:** Tidak ada kontrak i18n antara backend Laravel dan layer JavaScript/Alpine.
- **Recommended Fix:** Ganti literal PHP dengan `__('...')`, dan suntikkan kamus JS terkurasi (`window.__i18n`) via `<script @nonce>` di `layouts/base.blade.php` & `layouts/guest.blade.php` untuk SweetAlert2/Select2/JS helpers (Stage E).
- **Validation Method:** Feature test pada `WithSweetAlert`, `FormRequest`, dan browser test membuka SweetAlert2 & ToastMagic di `id` dan `en`.

### `RC-05` — Stale Shell State pada `@persist('sidebar')` & `ProfileSettings::savePreferences()`
- **Severity:** **High**
- **Description:** `<livewire:partials.sidebar />` dibungkus `@persist('sidebar')` (`layouts/base.blade.php:498`) dengan `$this->menus` diisi hanya di `Sidebar::mount()` (`Sidebar.php:16-19`). Di sisi lain, `ProfileSettings::savePreferences()` (`ProfileSettings.php:66-82`) mengubah locale melalui Livewire AJAX tanpa hard reload, memicu dead event `sweet-alert`, dan memakai 4 `<select>` native.
- **Evidence:** Inspeksi langsung `layouts/base.blade.php:498`, `Sidebar.php:16-19`, `ProfileSettings.php:80-81`, `profile-settings.blade.php:843-872`.
- **Affected Files:** `resources/views/layouts/base.blade.php`, `app/Livewire/Partials/Sidebar.php`, `app/Livewire/Page/Login/ProfileSettings.php`, `resources/views/livewire/page/login/profile-settings.blade.php`.
- **Affected Components:** Sidebar navigasi persisten, halaman Profil -> Tab Preferensi, Header topbar.
- **User Impact:** Mengubah bahasa di `/account/profile?tab=preferences` tidak langsung memperbarui badge header, `<html lang>`, tanggal, maupun sidebar, dan tidak memunculkan ToastMagic sukses.
- **Technical Impact:** Inkonsistensi DOM antar komponen Livewire yang di-persist dan komponen layout luar.
- **Recommended Fix:** Pindahkan pembangunan `$menus` sidebar ke `render()` / `#[Computed]` (bukan static state `mount()`), gunakan `ToastMagic::success(...)` + full redirect (`navigate: false`) di `ProfileSettings::savePreferences()` saat locale berubah, dan migrasi 4 `<select>` ke `<x-custom.forms.select2>`.
- **Validation Method:** Livewire feature test + browser QA mengubah locale dari Tab Preferensi dan memverifikasi header, sidebar, dan toast langsung sinkron.

### `RC-06` — UX Header Switcher Tidak Eksplisit (Single Toggle Pill) & Label Menu Campuran ID/EN
- **Severity:** **Medium**
- **Description:** Header hanya menampilkan 1 tombol pill kecil (`ID` atau `EN`) yang melakukan toggle langsung tanpa menampilkan daftar dua pilihan jelas (`ID — Bahasa Indonesia` & `EN — English`) dengan indikator aktif, sementara dropdown profil mencampur hardcoded Inggris (`View Profile`, `Account Setting`, `Login Activity`, `Sign out`) dan Indonesia (`Aktivitas Saya`).
- **Evidence:** `resources/views/partials/header.blade.php:183-196,245-278` + live DOM snapshot (`LOC-01`).
- **Affected Files:** `resources/views/partials/header.blade.php`.
- **Affected Components:** Header administrator (desktop & mobile).
- **User Impact:** Pengguna bingung apakah tulisan `EN` berarti bahasa yang sedang aktif atau tombol untuk mengganti ke English, serta melihat bahasa menu bercampur aduk.
- **Technical Impact:** Ketidakseragaman pola dropdown dengan komponen header lainnya.
- **Recommended Fix:** Ubah menjadi dropdown language selector responsif Dual-Theme dengan 2 opsi eksplisit (`ID — Bahasa Indonesia`, `EN — English`) + checkmark aktif yang mem-POST `locale` terpilih, dan terjemahkan seluruh label header & user dropdown (Stage A).
- **Validation Method:** Verifikasi visual 320px–1440px Light/Dark Mode + feature test memilih `id` dan `en` secara eksplisit.

### `RC-07` — Hilangnya Preferensi Bahasa Saat Logout & Tidak Adanya Guest Switcher
- **Severity:** **Medium**
- **Description:** `POST /account/locale` terkunci middleware `auth` + `verified` + `ensure.has.set.profile` (`routes/web.php:131`). Tidak ada cookie `app_locale` yang disimpan; saat `POST /logout` menjalankan `session()->invalidate()`, `session('app_locale')` terhapus sehingga halaman guest (`/login`, `/forgot-password`) langsung kembali ke `'id'`.
- **Evidence:** `routes/web.php:125-131`, `app/Http/Middleware/ApplyUserPreferences.php:22-30`, `app/Platform/Settings/UserPreferenceService.php:116-126`.
- **Affected Files:** `routes/web.php`, `app/Http/Controllers/Account/LocalePreferenceController.php`, `app/Platform/Settings/UserPreferenceService.php`, `app/Http/Middleware/ApplyUserPreferences.php`, `resources/views/layouts/guest.blade.php`.
- **Affected Components:** Guest layout, halaman login/lupa password, alur logout -> login ulang.
- **User Impact:** Pengguna yang sudah memilih English langsung dilempar kembali ke Bahasa Indonesia begitu logout dan tidak bisa memilih English di halaman login.
- **Technical Impact:** Tidak ada lapisan persistensi guest yang bertahan melintasi invalidasi session.
- **Recommended Fix:** Tambahkan route `POST /locale` di grup `web` (terbuka untuk guest & auth dengan rate limit), simpan cookie `app_locale` (1 tahun) bersamaan dengan session & DB (bila auth), dan tambahkan switcher ringkas di `layouts/guest.blade.php` (Stage B).
- **Validation Method:** Feature test `POST /locale` sebagai guest, test logout mempertahankan cookie locale di `/login`, dan test login ulang menyinkronkan session & DB.

### `RC-08` — Cache Aplikasi Locale-Blind (`DashboardService`, `SidebarService`, `SidebarMenuRegistry`)
- **Severity:** **Medium**
- **Description:** Beberapa `Cache::remember()` menyimpan struktur array yang memuat teks UI/tanggal terformat (`translatedFormat`) tanpa menyertakan `app()->getLocale()` dalam cache key.
- **Evidence:** `app/Services/DashboardService.php:191,200,270-276` (`dashboard_analytics_u{id}_{period}_{sig}`, TTL `180s`), `app/Platform/Settings/SidebarService.php:164`, `app/Platform/Iam/SidebarMenuRegistry.php:278,368`.
- **Affected Files:** `app/Services/DashboardService.php`, `app/Platform/Settings/SidebarService.php`, `app/Platform/Iam/SidebarMenuRegistry.php`.
- **Affected Components:** Dashboard Executive Analytics & Sidebar Menu Registry.
- **User Impact:** Setelah terjemahan diterapkan, mengganti ID <-> EN pada `/dashboard` akan tetap menampilkan label & tanggal bahasa sebelumnya hingga 3 menit.
- **Technical Impact:** Cross-locale cache poisoning antar sesi/preferensi pengguna.
- **Recommended Fix:** Tambahkan segmen `_{$locale}` ke cache key yang memuat label/tanggal terlokalisasi (atau cache data mentah saja dan terjemahkan label saat presentasi) (Stage C).
- **Validation Method:** Feature test memanggil `DashboardService::getAdaptiveAnalytics()` di `id` lalu langsung di `en` dan memastikan output label/tanggal berbeda tanpa `forceRefresh`.

### `RC-09` — Tidak Adanya `HasLocalePreference` pada `User`, Middleware API, & Locale Propagation ke Jobs/Notifications
- **Severity:** **Medium**
- **Description:** `App\Models\User` tidak mengimplementasikan `Illuminate\Contracts\Translation\HasLocalePreference`, `$middleware->api()` tidak me-resolve locale (`Accept-Language` / user preference), `notification_templates` tidak menyimpan varian locale, dan `TrackedJob` tidak meneruskan locale pengirim.
- **Evidence:** `app/Models/User.php:42`, `bootstrap/app.php:95-98,127-250`, `database/migrations/0001_01_05_000000_create_notification_tables.php:17-35`.
- **Affected Files:** `app/Models/User.php`, `bootstrap/app.php`, `app/Platform/TaskQueue/TrackedJob.php`, `app/Platform/Notifications/*`.
- **Affected Components:** Email/notifikasi terantre, REST API error responses, background export jobs.
- **User Impact:** Notifikasi, email, dan respons API selalu memakai Bahasa Indonesia meskipun pengguna memilih English.
- **Technical Impact:** Konteks bahasa terputus saat melintasi boundary queue/API.
- **Recommended Fix:** Implementasikan `HasLocalePreference::preferredLocale()` di `User`, tambahkan middleware locale ringan pada grup `api`, dan kirimkan locale pada metadata job yang menghasilkan file/notifikasi user-facing (Stage C & E).
- **Validation Method:** Unit test `$user->preferredLocale()` + feature test header `Accept-Language: en` pada endpoint API error `401/404/422`.

### `RC-10` — Query `Schema::hasColumn` Berulang, Noise Audit Log, & Preferensi Pendamping Belum Diterapkan
- **Severity:** **Low**
- **Description:** `UserPreferenceService::update()` menjalankan `Schema::hasTable` & `Schema::hasColumn` setiap penyimpanan; kolom `preferences` tidak masuk `User::$auditIgnored`; dan `timezone`, `date_format`, `table_density` belum diaplikasikan di runtime.
- **Evidence:** `app/Platform/Settings/UserPreferenceService.php:107-109`, `app/Models/User.php:87-93`, `app/Http/Middleware/ApplyUserPreferences.php:22-34`.
- **Affected Files:** `app/Platform/Settings/UserPreferenceService.php`, `app/Models/User.php`, `app/Http/Middleware/ApplyUserPreferences.php`.
- **Affected Components:** User preference persistence & performa query request.
- **User Impact:** Pengaturan timezone/format tanggal/kepadatan tabel di Profil belum berdampak visual.
- **Technical Impact:** Overhead 2 query `information_schema` & polusi tabel audit log setiap kali pengguna mengganti bahasa.
- **Recommended Fix:** Cache pengecekan kolom sekali per proses (atau hapus setelah migrasi stabil), tambahkan `'preferences'` ke `$auditIgnored` bila diinginkan, dan terapkan `timezone`/`date_format`/`table_density` secara bertahap (Stage B).
- **Validation Method:** Query count assertion pada feature test `POST /account/locale`.

---

## 7. Affected Components & Risk Assessment

- **Komponen Terdampak Langsung:** Header (`partials/header.blade.php`), Guest Layout (`layouts/guest.blade.php`), Base Layout (`layouts/base.blade.php`), Sidebar (`Sidebar.php`, `SidebarService.php`, `config/sidebar.php`), Breadcrumbs (`routes/breadcrumbs.php`), Dashboard (`Dashboard.php`, `DashboardService.php`, `dashboard.blade.php`), Profile Preferences (`ProfileSettings.php`, `profile-settings.blade.php`), Locale Plumbing (`LocalePreferenceController.php`, `UserPreferenceService.php`, `ApplyUserPreferences.php`, `User.php`), Reusable UI Kit (`layouts/pagination-custom.blade.php`, `components/custom/**`), Traits (`WithSweetAlert.php`, `WithBulkAction.php`), Error System (`ErrorExperienceCatalog.php`, `bootstrap/app.php`), JS Helpers (`csp-helpers.js`, `scripts.blade.php`), dan seluruh 105 Livewire views + `lang/{id,en}/*`.
- **Risiko Jika Tidak Diperbaiki:**
  1. **Kepercayaan & Persepsi Kualitas Produk (High):** Tombol `ID`/`EN` terlihat seperti *broken feature* di header utama semua halaman admin.
  2. **Kebocoran Key Teknis di Produksi (High):** Validasi aturan baru Laravel 13 menampilkan raw key (`validation.current_password`, `validation.ulid`, `validation.max_digits`) saat locale default `id`.
  3. **Pelanggaran Standar Governance Internal (Medium):** Tab Preferensi di `ProfileSettings` saat ini masih memakai dead event `sweet-alert` dan 4 native `<select>` yang bertentangan dengan Rule 2 & Rule 3 `AGENTS.md`.
  4. **Utang Teknis Membesar (Medium):** Setiap modul/PRD baru yang dibangun tanpa konvensi `lang/` akan terus menambah ratusan string hardcoded baru.

---

## 8. Recommended Localization Architecture (Phase 11)

### A. Locale Resolution Priority (Single Deterministic Resolver)
Terapkan satu resolver terpusat (`UserPreferenceService::resolveRequestLocale(Request $request)`) dengan urutan prioritas:
1. **Authenticated User Preference (`$user->preferences['locale']`)** — sumber kebenaran utama bagi pengguna login (konsisten lintas perangkat/browser/tab).
2. **Active Session (`session('app_locale')`)** — menjaga konsistensi dalam sesi aktif dan sinkron otomatis saat login.
3. **Cookie (`app_locale`, signed/encrypted, TTL 365 hari)** — mempertahankan pilihan bahasa pengguna guest serta setelah `logout` di halaman `/login` & `/forgot-password`.
4. **Application Default (`config('app.locale', 'id')`)** — fallback aman untuk pengunjung pertama kali.
5. **Fallback Locale (`config('app.fallback_locale', 'en')`)** — mencegah kebocoran raw key saat key belum lengkap di `id`, sambil mewajibkan CI parity test agar `id` dan `en` selalu 100% lengkap.
*(Untuk REST API: `$request->user()?->preferences['locale']` -> header `X-Locale` / `Accept-Language` yang dinormalisasi ke `id|en` -> `config('app.locale')`.)*

### B. Unified Persistence Strategy
- **Satu Endpoint Terpadu (`POST /locale`, alias backward-compatible `POST /account/locale`)** di grup `web` (dengan throttle wajar) yang dapat diakses baik oleh **Guest** maupun **Authenticated User**:
  - Selalu menyetel `session()->put('app_locale', $locale)` **dan** `Cookie::queue('app_locale', $locale, 60 * 24 * 365, ...)`.
  - Jika `$user instanceof User`, sekaligus memperbarui `users.preferences['locale']`.
  - Mengembalikan `back()` (hard redirect) agar `<html lang>`, `@persist('sidebar')`, `window.__i18n`, header, dan konten halaman ter-render atomik dalam bahasa baru.
- **Jangan gunakan `localStorage`** untuk menyimpan locale agar tidak pernah terjadi konflik/FOUC antara state server SSR dan browser.
- Implementasikan `Illuminate\Contracts\Translation\HasLocalePreference` pada `App\Models\User`.

### C. Translation File Organization
Mempertahankan struktur standar Laravel `lang/` yang ringan dan modular:
```text
lang/
├── id/
│   ├── auth.php, pagination.php, passwords.php, validation.php  (dilengkapi 100% parity + attributes)
│   ├── common.php        (tombol CRUD, status umum, aksi modal, konfirmasi, toast)
│   ├── navigation.php    (header, user menu, sidebar headings & labels, breadcrumbs, footer, command palette)
│   ├── table.php         (toolbar, filter panel, bulk bar, selection banner, pagination-custom, empty states)
│   ├── dashboard.php     (periode, KPI cards, chart titles, shortcuts)
│   ├── users.php, iam.php, settings.php, profile.php, system.php, notifications.php, forms.php, errors.php
├── en/
│   └── (cerminan 100% identik dengan lang/id/)
├── id.json               (terjemahan string Fortify/Jetstream & vendor JSON keys)
└── en.json               (cerminan eksplisit atau baseline JSON keys)
```
Untuk JavaScript (`SweetAlert2`, `Select2`, `iam-access-editor.js`), suntikkan objek ringkas `window.__i18n` berisi subset string UI dari `__('common.js')` pada `<head>`/`<body>` via `<script @nonce>` di `layouts/base.blade.php` & `layouts/guest.blade.php` (100% patuh Strict CSP).

### D. Translation & Governance Standards
- **Key Naming:** `snake_case` hierarkis maksimal 3 level (`<domain>.<section>.<key>`, contoh: `navigation.sidebar.dashboard`, `table.pagination.showing`, `common.actions.save`).
- **Placeholders:** Nama deskriptif (`:count`, `:name`, `:from`, `:to`, `:total`) dan gunakan `trans_choice()` untuk pluralisasi (`EN`: `1 item` / `2 items`; `ID`: `:count data`).
- **Locale-Aware Formatting Helper:** Buat helper terpusat (mis. `format_number($n)` dengan `,`/`.` sesuai locale dan `format_user_date()` menghormati locale + `timezone` + `date_format` preferensi user).
- **UI/UX Governance Alignment (`AGENTS.md`):** Pertahankan SweetAlert2, ToastMagic (perbaiki `ProfileSettings` dari dead `sweet-alert` ke ToastMagic), Searchable Select2 + Clear `X` (perbaiki 4 native `<select>` di `ProfileSettings`), Dual-Theme 5 Quad-Ancestor, dan Strict CSP (`@nonce`, zero inline `onclick`/`onchange`).
- **Integritas Data:** Bahasa hanya mengubah label presentasi — jangan pernah menerjemahkan nilai enum/kode role/status yang disimpan ke database.

### E. Future Scalability
Penambahan bahasa ke-3 (mis. `ms` atau `ja`) di masa depan cukup dilakukan dengan menambah 1 entri di `config('app.available_locales')` / `UserPreferenceService::ALLOWED_LOCALES` dan 1 direktori `lang/{code}/` + `lang/{code}.json` tanpa mengubah controller, middleware, atau view.

---

## 9. Fix Implementation Plan / Roadmap (Phase 12 — Untuk Review, BELUM Dieksekusi)

### Stage A — Core Locale Switching & Header Dropdown UX
- **Objective:** Mengganti single toggle pill header menjadi dropdown selector 2 opsi (`ID — Bahasa Indonesia`, `EN — English`) dengan indikator aktif yang jelas, konsisten Dual-Theme & responsif `320px–1440px`, serta memperbaiki Tab Preferensi di `ProfileSettings`.
- **Files to Modify:** `resources/views/partials/header.blade.php`, `resources/views/layouts/guest.blade.php`, `app/Livewire/Page/Login/ProfileSettings.php`, `resources/views/livewire/page/login/profile-settings.blade.php`, `resources/css/custom.css`.
- **Files to Verify Only:** `resources/js/utils/csp-helpers.js`, `resources/views/components/custom/forms/select2.blade.php`.
- **Technical Changes:** Dropdown ID/EN di header (desktop & mobile) + switcher ringkas di guest topbar; ganti 4 native `<select>` di `ProfileSettings` ke `<x-custom.forms.select2>`; ganti dead `sweet-alert` ke `ToastMagic::success(...)` + full redirect (`navigate: false`) saat locale berubah.
- **Dependencies:** Tidak ada (fondasi `UserPreferenceService` sudah ada).
- **Risks:** Kerapatan topbar `320px` -> wajib diuji ulang agar header kanan tetap `<= 320px`.
- **Acceptance Criteria:** Pilihan `ID — Bahasa Indonesia` dan `EN — English` terlihat jelas dengan active check, klik `EN`/`ID` mengubah `app()->getLocale()` & menampilkan ToastMagic sukses.
- **Testing Requirements:** Feature test HTTP switch `id`/`en` & browser check `320px` + `1440px` Light/Dark Mode.

### Stage B — Unified Locale Persistence (Auth + Guest + Logout)
- **Objective:** Menyatukan persistensi `DB (auth) + Session + Cookie` agar pilihan bahasa bertahan saat refresh, navigasi, logout, login kembali, dan tab baru, sekaligus menghilangkan 2 query `Schema::has*` berulang.
- **Files to Modify:** `routes/web.php`, `app/Http/Controllers/Account/LocalePreferenceController.php`, `app/Platform/Settings/UserPreferenceService.php`, `app/Http/Middleware/ApplyUserPreferences.php`, `app/Models/User.php`, `bootstrap/app.php`.
- **Files to Verify Only:** `database/migrations/2026_12_05_000010_add_preferences_and_announcements_tables.php` (tidak perlu migrasi baru).
- **Technical Changes:** Buka route `POST /locale` untuk `web` (guest & auth) sambil mempertahankan alias `POST /account/locale`; queue cookie `app_locale`; resolve prioritas `user -> session -> cookie -> config`; sinkronkan session saat auth; implementasikan `HasLocalePreference` pada `User`; hapus redundant `Schema::has*` berulang; tambah `'preferences'` ke `$auditIgnored` bila disetujui.
- **Dependencies:** Stage A.
- **Risks:** Konflik enkripsi cookie -> biarkan cookie terenkripsi (default Laravel) atau kecualikan hanya jika dibaca JS (tidak perlu dibaca JS!).
- **Acceptance Criteria:** Seluruh 11 skenario Phase 3 (termasuk logout -> `/login` dan login kembali) lulus tanpa inkonsistensi.
- **Testing Requirements:** Feature test lengkap untuk guest, auth, logout, re-login, expired session, dan `$user->preferredLocale()`.

### Stage C — Middleware, Livewire `@persist`, Cache Keys & API/Job Propagation
- **Objective:** Menghapus seluruh stale state dari `@persist('sidebar')` dan cache locale-blind, serta menambahkan resolusi locale untuk API & background jobs.
- **Files to Modify:** `app/Livewire/Partials/Sidebar.php`, `app/Platform/Settings/SidebarService.php`, `app/Platform/Iam/SidebarMenuRegistry.php`, `app/Services/DashboardService.php`, `bootstrap/app.php`, `app/Platform/TaskQueue/TrackedJob.php`, `app/helpers.php`.
- **Files to Verify Only:** `resources/views/layouts/base.blade.php`, `config/livewire.php`.
- **Technical Changes:** Ubah `Sidebar::$menus` agar dibangun secara dinamis / computed sesuai locale; tambahkan `app()->getLocale()` ke cache key `DashboardService` & registry menu yang menyimpan label; tambahkan middleware API locale ringan (`Accept-Language` / user pref); buat helper format angka/tanggal sadar locale.
- **Dependencies:** Stage B.
- **Risks:** Perubahan cache key dapat sedikit meningkatkan jumlah entri cache (hanya ×2 untuk `id`/`en`, sangat kecil).
- **Acceptance Criteria:** Ganti bahasa langsung memperbarui label & tanggal Dashboard tanpa menunggu TTL 180 detik; sidebar selalu sinkron; API merespons dalam bahasa yang diminta.
- **Testing Requirements:** Feature test cache isolation `id` vs `en` pada `DashboardService` & test API `Accept-Language: en`.

### Stage D — Translation Files & 16-Domain UI Instrumentation
- **Objective:** Membangun kamus terjemahan terstruktur `lang/{id,en}/*.php` + `lang/{id,en}.json` dan mengganti hardcoded UI text secara bertahap.
- **Files to Modify:**
  - *Wave 1 (Global Shell & Reusable Kit — Dampak instan ke seluruh 61 halaman):* `lang/{id,en}/{common,navigation,table,auth}.php`, `lang/{id,en}.json`, `resources/views/partials/{header,sidebar,footer}.blade.php`, `config/sidebar.php` (gunakan `label_key` / `heading_key` agar config tetap cacheable!), `routes/breadcrumbs.php`, `resources/views/layouts/pagination-custom.blade.php`, `resources/views/components/custom/{table,modal,import,badge}/**/*.blade.php`, `resources/views/auth/*.blade.php`, `resources/views/livewire/platform/search/global-command-palette.blade.php`.
  - *Wave 2 (Core Modules):* `lang/{id,en}/{dashboard,users,iam,settings,profile,notifications}.php`, `resources/views/livewire/page/login/{dashboard,profile-settings,web-settings}.blade.php`, `resources/views/livewire/data/table-user-list.blade.php`, `resources/views/livewire/system/iam/*.blade.php`.
  - *Wave 3 (System Operations & Extensions):* `lang/{id,en}/{system,forms}.php`, `resources/views/livewire/system/**/*.blade.php`, `resources/views/livewire/extensions/**/*.blade.php`.
- **Files to Verify Only:** `app/Platform/Settings/SidebarService.php` (penerjemahan `label_key` / `heading_key` saat runtime `build()`).
- **Technical Changes:** **PENTING untuk `config/sidebar.php`:** jangan panggil `__('...')` langsung di dalam file `config/*.php` (karena `php artisan config:cache` akan membekukan hasil string ke 1 bahasa!); simpan `'label_key' => 'navigation.sidebar.dashboard'` di `config/sidebar.php` lalu panggil `__(...)` di `SidebarService::build()` saat runtime!
- **Dependencies:** Stage A, B, C.
- **Risks:** Volume string besar (276 Blade views) -> harus dieksekusi bertahap per Wave agar setiap PR mudah di-review dan diverifikasi.
- **Acceptance Criteria:** Seluruh shell, navigasi, tabel, pagination, auth, dashboard, dan modul terjemah utuh 100% di ID & EN dengan zero raw key leak.
- **Testing Requirements:** Feature tests rendering halaman Wave 1–3 dalam `id` dan `en` + uji visual `320px–1440px` (cek panjang teks EN vs ID agar tidak overflow).

### Stage E — Validation Parity, SweetAlert2, ToastMagic, Errors & JS i18n Bridge
- **Objective:** Memastikan seluruh pesan validasi, SweetAlert2, ToastMagic, halaman error 15 kode HTTP, dan label JS mengikuti bahasa aktif.
- **Files to Modify:** `config/app.php` (`fallback_locale`), `lang/id/{validation,pagination}.php`, `lang/en/validation.php`, `lang/{id,en}/errors.php`, `app/Traits/WithSweetAlert.php`, `app/Platform/UI/Traits/WithBulkAction.php`, `app/Http/Requests/{StoreUserRequest,UpdateUserRequest}.php`, `app/Platform/Support/ErrorExperienceCatalog.php`, `bootstrap/app.php`, `resources/views/layouts/{base,guest}.blade.php` (inject `window.__i18n` via `@nonce`), `resources/js/utils/csp-helpers.js`, `resources/views/partials/scripts.blade.php`, `resources/js/modules/iam/iam-access-editor.js`.
- **Files to Verify Only:** `lang/{id,en}/{auth,passwords}.php`.
- **Technical Changes:** Lengkapi 27 key hilang + `attributes` pada `lang/id/validation.php`; terjemahkan `lang/id/pagination.php`; pindahkan inline pesan `$this->validate()` yang redundan ke `lang/{id,en}/validation.php` atau `__('...')`; lokaliskan `WithSweetAlert`, `ErrorExperienceCatalog`, API envelopes, dan tombol SweetAlert2 JS via `window.__i18n`.
- **Dependencies:** Stage D Wave 1.
- **Risks:** Strict CSP (`@nonce`) wajib diterapkan pada script injeksi `window.__i18n` (atau atribut `data-i18n` JSON pada `<body>` agar 0 inline script!).
- **Acceptance Criteria:** 0 kebocoran key `validation.*` di `id`, dialog SweetAlert2 & ToastMagic berubah antara ID/EN, 15 halaman error & API responses berubah sesuai locale.
- **Testing Requirements:** Validation parity test + feature test error pages (`404`/`403`) & API `401`/`422` dalam `id` dan `en`.

### Stage F — Automated Testing & CI Regression Guard
- **Objective:** Mencegah kemunculan kembali missing keys, broken switcher, atau regresi locale pada PRD mendatang.
- **Files to Create (saat implementasi nanti):** `tests/Unit/Localization/TranslationKeyParityTest.php`, `tests/Feature/Localization/LocaleSwitchingAndPersistenceTest.php`.
- **Files to Update:** `tests/Feature/Stage3/Step3CommandPaletteLocaleAndAnnouncementsTest.php`.
- **Acceptance Criteria:** Seluruh test parity key (`id` === `en`), persistence (guest/auth/logout/re-login), cache isolation, dan UI rendering ID/EN lulus 100% di `php artisan test`.

---

## 10. Audit Limitations

1. **Non-Mutating Live Browser Scope:** Sesuai §3 Strict Audit Scope (*dilarang mengubah database*), kami tidak menekan submit live `POST /account/locale` atau `ProfileSettings::savePreferences()` pada akun administrator asli di browser; pengujian mutasi HTTP, validasi, dan middleware diverifikasi melalui PHPUnit terisolasi (`Step3CommandPaletteLocaleAndAnnouncementsTest`) dan `tinker` read-only, ditambah snapshot DOM live pasif saat `htmlLang="en"` sudah aktif pada sesi browser.
2. **Template Database Dinamis (`notification_templates`, `document_templates`, `web_settings` teks legal):** Konten dinamis buatan admin di database saat ini berformat single-column; lokalisasi konten CMS/template memerlukan keputusan produk apakah membutuhkan skema multi-bahasa (`_id`/`_en` atau JSON translatable) pada fase lanjutan.
3. **Paket Vendor Eksternal (`/waku/dashboard`):** Berada di luar codebase aplikasi (`vendor/`) sehingga tidak tercakup dalam modifikasi kamus internal.

---

## 11. Completion Checklist (PRD §17)

- [x] Language switcher header berhasil ditemukan (`partials/header.blade.php:179-196,256-265` & `profile-settings.blade.php:828-888`).
- [x] Seluruh action pergantian bahasa sudah ditelusuri (HTML form POST, CSP delegation `data-csp-submit-closest-form`, Livewire `savePreferences`).
- [x] Route dan handler sudah diperiksa (`routes/web.php:131`, `LocalePreferenceController.php`).
- [x] Laravel locale configuration sudah diperiksa (`config/app.php:69-105`).
- [x] Middleware sudah diperiksa (`bootstrap/app.php:82-98`, `ApplyUserPreferences.php`).
- [x] Locale persistence sudah diperiksa (11 skenario Phase 3).
- [x] User preference mechanism sudah diperiksa (`UserPreferenceService.php`, `User.php`, migrasi `2026_12_05_000010`).
- [x] Blade integration sudah diperiksa (276 views, 0 custom `__()`).
- [x] Livewire integration sudah diperiksa (`@persist('sidebar')`, `Sidebar::mount()`, `ProfileSettings`, `/livewire-*/update`).
- [x] Alpine/JavaScript integration sudah diperiksa (`csp-helpers.js`, `scripts.blade.php`, `iam-access-editor.js`).
- [x] Translation files sudah diinventarisasi (`lang/{id,en}/{auth,pagination,passwords,validation}.php`, 0 JSON files).
- [x] Hardcoded UI text sudah diaudit di seluruh 16 domain (`localization-translation-coverage.md`).
- [x] Validation dan notification messages sudah diperiksa (27 missing ID keys, 60 `validate()`, `WithSweetAlert`, `notification_templates`).
- [x] Cache-related issues sudah dievaluasi (`DashboardService` 180s, `SidebarService`, `SidebarMenuRegistry`).
- [x] Test matrix sudah dibuat (`LOC-01` s.d. `LOC-09` membedakan metode verifikasi secara jujur).
- [x] Root cause sudah diidentifikasi lengkap (`RC-01` s.d. `RC-10`).
- [x] Recommended architecture sudah dibuat (Bagian 8 A–E).
- [x] Fix implementation plan sudah dibuat (Bagian 9 Stage A–F).
- [x] Audit report sudah dibuat (`docs/audit/localization-id-en-audit.md` & `docs/audit/localization-translation-coverage.md`).
- [x] Tidak ada source code yang diubah.
- [x] Tidak ada konfigurasi yang diubah.
- [x] Tidak ada database yang diubah.
- [x] Tidak ada dependency yang diubah.
