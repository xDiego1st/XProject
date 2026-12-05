# Inventaris Cakupan Terjemahan ID / EN (`Translation Coverage Audit`) — xProject (`ProjectStarter v2.1`)

> **Dokumen Pendamping:** [`docs/audit/localization-id-en-audit.md`](./localization-id-en-audit.md)  
> **Tanggal Audit:** 5 Desember 2026 (`READ-ONLY`)  
> **Metode:** Inspeksi statis menyeluruh (`lang/`, `resources/views/`, `app/`, `config/`, `routes/`, `resources/js/`, `public/assets/js/`) + verifikasi eksekusi non-mutatif (`php artisan tinker` & PHPUnit terisolasi).

---

## 1. Ringkasan Kuantitatif Cakupan Terjemahan Aktual

| Lapisan / Direktori | Total File / Entitas | Pemanggilan `__()` / `@lang` / `trans()` | Cakupan Efektif ID/EN | Status |
| :--- | :---: | :---: | :---: | :---: |
| **`lang/id/*.php` & `lang/en/*.php`** | 8 file (4 per locale) | — | Hanya 4 file bawaan framework (`auth`, `pagination`, `passwords`, `validation`) | **Incomplete** (`27` key hilang di `id/validation.php`, `id/pagination.php` masih English) |
| **`lang/id.json` & `lang/en.json`** | **0 file** | — | **0%** (tidak ada file JSON translation) | **Missing Indonesian & Missing English** |
| **`resources/views/components/custom/`** | 53 Blade reusable | **0** | **0%** | **Hardcoded** |
| **`resources/views/livewire/`** | 105 Blade Livewire | **0** | **0%** | **Hardcoded** |
| **`resources/views/partials/`** | Header, Sidebar, Footer, Scripts | **0** | **0%** | **Hardcoded (Mixed ID/EN)** |
| **`resources/views/auth/`** | Login, Forgot/Reset Password, 2FA, OTP | **0** | **0%** | **Hardcoded (ID)** |
| **`resources/views/errors/`** | Error layouts & views | **0** | **0%** | **Hardcoded (Mixed EN/ID)** |
| **`resources/views/{profile,api,emails,components/validation-errors}`** | Jetstream/Fortify scaffolding | **18** (`__()`) | **0% di `id`** (JSON key tanpa `lang/id.json`) | **Missing Indonesian** |
| **`resources/views/vendor/{livewire,livewire-filepond}`** | Vendor published views | **32** (`22` `__()`, `10` `@lang`) | **Unused** (pagination memakai `layouts/pagination-custom.blade.php`) | **Unused / Missing ID** |
| **`app/` (Livewire, Controllers, Services, Traits, Policies, Errors)** | 95 Livewire + seluruh platform PHP | **1** (`UpdateUserPassword.php:31`) | **~0%** (1 key JSON tanpa `lang/id.json`) | **Hardcoded** |
| **`config/` (`sidebar.php`, `roles.php`, `platform.php`)** | 38 file config | **0** | **0%** | **Hardcoded** |
| **`routes/` (`breadcrumbs.php`, `web.php`, `api.php`)** | 60+ definisi breadcrumb | **0** | **0%** | **Hardcoded** |
| **`resources/js/` & `public/assets/js/custom/`** | SweetAlert2, Select2, IAM editor, helpers | **0** (tidak ada `window.__i18n`) | **0%** | **Hardcoded (ID)** |

---

## 2. Inventaris File & Key Terjemahan Eksisting (`lang/`)

### 2.1. Tabel Inventaris Key File PHP (`lang/id/*.php` vs `lang/en/*.php`)

| Translation Key | Indonesian (`lang/id/`) | English (`lang/en/`) | Usage Location | Status |
| :--- | :--- | :--- | :--- | :---: |
| `auth.failed` | `Kombinasi email dan password tidak cocok dengan data kami.` | `These credentials do not match our records.` | Laravel Fortify login failure exception | **Complete** |
| `auth.password` | `Kata sandi yang diberikan salah.` | `The provided password is incorrect.` | Laravel Auth guard password check | **Complete** |
| `auth.throttle` | `Terlalu banyak percobaan masuk. Silakan coba lagi dalam :seconds detik.` | `Too many login attempts. Please try again in :seconds seconds.` | Fortify login rate limiter | **Complete** |
| `pagination.previous` | `&laquo; Previous` *(belum diterjemahkan!)* | `&laquo; Previous` | `resources/views/vendor/livewire/*.blade.php` *(tidak dipakai oleh `layouts/pagination-custom.blade.php`)* | **Inconsistent / Unused** |
| `pagination.next` | `Next &raquo;` *(belum diterjemahkan!)* | `Next &raquo;` | `resources/views/vendor/livewire/*.blade.php` *(tidak dipakai oleh `layouts/pagination-custom.blade.php`)* | **Inconsistent / Unused** |
| `passwords.reset` | `Kata sandi Anda telah direset!` | `Your password has been reset.` | Laravel Password Broker | **Complete** |
| `passwords.sent` | `Kami telah mengirim tautan reset kata sandi ke email Anda!` | `We have emailed your password reset link.` | Laravel Password Broker | **Complete** |
| `passwords.throttled` | `Harap tunggu sebelum mencoba lagi.` | `Please wait before retrying.` | Laravel Password Broker | **Complete** |
| `passwords.token` | `Token reset kata sandi ini tidak valid.` | `This password reset token is invalid.` | Laravel Password Broker | **Complete** |
| `passwords.user` | `Kami tidak dapat menemukan pengguna dengan alamat email tersebut.` | `We can't find a user with that email address.` | Laravel Password Broker | **Complete** |
| `validation.*` (66 aturan dasar: `accepted`, `required`, `email`, `min`, `max`, `unique`, `in`, dll.) | Tersedia (66 aturan + `custom`) | Tersedia (93 aturan + `custom` + `attributes`) | `Validator` default (kecuali dioverride inline `$messages`) | **Complete** *(parsial)* |
| `validation.ascii` | *(Hilang — bocor key mentah `validation.ascii`)* | `The :attribute field must only contain single-byte alphanumeric characters and symbols.` | Validator Laravel 13 | **Missing Indonesian** |
| `validation.can` | *(Hilang)* | `The :attribute field contains an unauthorized value.` | Validator Laravel 13 | **Missing Indonesian** |
| `validation.current_password` | *(Hilang — teruji bocor `validation.current_password`)* | `The password is incorrect.` | Fortify / Sudo / Security password validation | **Missing Indonesian** |
| `validation.decimal` | *(Hilang)* | `The :attribute field must have :decimal decimal places.` | Validator Laravel 13 | **Missing Indonesian** |
| `validation.declined` / `declined_if` | *(Hilang)* | `The :attribute field must be declined...` | Validator Laravel 13 | **Missing Indonesian** |
| `validation.doesnt_end_with` / `doesnt_start_with` | *(Hilang)* | `The :attribute field must not end/start with...` | Validator Laravel 13 | **Missing Indonesian** |
| `validation.enum` | *(Hilang — bocor `validation.enum`)* | `The selected :attribute is invalid.` | PHP 8.1+ Enum validation | **Missing Indonesian** |
| `validation.lowercase` / `uppercase` | *(Hilang)* | `The :attribute field must be lowercase/uppercase.` | Validator Laravel 13 | **Missing Indonesian** |
| `validation.mac_address` | *(Hilang)* | `The :attribute field must be a valid MAC address.` | Validator Laravel 13 | **Missing Indonesian** |
| `validation.max_digits` / `min_digits` | *(Hilang — teruji bocor `validation.max_digits`)* | `The :attribute field must not have more/at least :max/:min digits.` | Validator Laravel 13 | **Missing Indonesian** |
| `validation.missing` / `missing_if` / `missing_unless` / `missing_with` / `missing_with_all` | *(Hilang — 5 key)* | `The :attribute field must be missing...` | Validator Laravel 13 | **Missing Indonesian** |
| `validation.prohibited` / `prohibited_if` / `prohibited_unless` / `prohibits` | *(Hilang — 4 key)* | `The :attribute field is prohibited...` | Validator Laravel 13 | **Missing Indonesian** |
| `validation.required_array_keys` / `required_if_accepted` | *(Hilang — 2 key)* | `The :attribute field must contain entries for...` | Validator Laravel 13 | **Missing Indonesian** |
| `validation.ulid` | *(Hilang — teruji bocor `validation.ulid`)* | `The :attribute field must be a valid ULID.` | Validator Laravel 13 | **Missing Indonesian** |
| `validation.attributes` | *(Key array tidak ada sama sekali)* | `[]` (kosong, 0 entri) | Semua pesan `:attribute` (nama field tampil mentah spt `name`, `phone_e164`) | **Missing Indonesian & Missing English** |

> **Dampak Konfigurasi Fallback (`config/app.php:81,93`):** Karena `'locale' => 'id'` dan `'fallback_locale' => 'id'` bernilai sama, ke-27 key yang hilang di `lang/id/validation.php` **tidak bisa fallback ke `lang/en/validation.php`**, sehingga Laravel mencetak key mentah (`validation.ulid`, `validation.max_digits`, `validation.current_password`) langsung ke UI saat bahasa Indonesia aktif (terverifikasi via eksekusi `tinker`).

### 2.2. Inventaris Pemanggilan JSON Key (`__()`) Eksisting Tanpa `lang/id.json`

Seluruh 19 key JSON di bawah ini tetap tampil dalam Bahasa Inggris bahkan saat `app()->getLocale() === 'id'` karena `lang/id.json` tidak ada:

| Translation Key (JSON) | Indonesian (`lang/id.json`) | English (Implicit Key) | Usage Location | Status |
| :--- | :--- | :--- | :--- | :---: |
| `The provided password does not match your current password.` | *(Tidak ada `lang/id.json`)* | Sama dengan key | `app/Actions/Fortify/UpdateUserPassword.php:31` | **Missing Indonesian** |
| `Whoops! Something went wrong.` | *(Tidak ada `lang/id.json`)* | Sama dengan key | `resources/views/components/validation-errors.blade.php:3` | **Missing Indonesian** |
| `Profile` / `API Tokens` | *(Tidak ada `lang/id.json`)* | Sama dengan key | `resources/views/profile/show.blade.php:4`, `resources/views/api/index.blade.php:4` | **Missing Indonesian** |
| `Delete Account`, `Permanently delete your account.`, `Once your account is deleted...`, `Are you sure you want to delete your account?...`, `Password`, `Cancel` | *(Tidak ada `lang/id.json`)* | Sama dengan key | `resources/views/profile/delete-user-form.blade.php:3-48` | **Missing Indonesian** |
| `You have been invited to join the :team team!`, `Create Account`, `Accept Invitation`, dll. (6 key) | *(Tidak ada `lang/id.json`)* | Sama dengan key | `resources/views/emails/team-invitation.blade.php:2-22` | **Missing Indonesian** |
| `Drag & Drop your files or <span class="filepond--label-action"> Browse </span>` & `livewire-filepond::filepond` | *(Tidak ada `lang/id.json` / vendor lang)* | Sama dengan key | `resources/views/vendor/livewire-filepond/upload.blade.php:5,40` | **Missing Indonesian** |
| `Showing`, `to`, `of`, `results`, `Go to page :page` | *(Tidak ada `lang/id.json`)* | Sama dengan key | `resources/views/vendor/livewire/tailwind.blade.php:45-94` | **Unused / Missing Indonesian** |

---

## 3. Audit Teks Hardcoded per 16 Domain Aplikasi xProject

| # | Domain Aplikasi | File & Lokasi Representatif | Contoh Teks Hardcoded Aktual | Status |
| :-: | :--- | :--- | :--- | :---: |
| **1** | **Authentication** | `resources/views/auth/login.blade.php` (`L2,9,10,19,37,39,74,78,81,92,108`), `forgot-password.blade.php`, `reset-password.blade.php`, `two-factor-challenge.blade.php`, `layouts/guest.blade.php:110-112` | `Masuk ke Akun`, `Email atau Username`, `Kata Sandi`, `Lupa kata sandi?`, `Ingat saya di perangkat ini`, `Memproses...`, `Pemberitahuan` | **Hardcoded (ID)** |
| **2** | **Dashboard** | `resources/views/livewire/page/login/dashboard.blade.php` (`L12-16,649`), `app/Services/DashboardService.php` (`L270-335`), `app/Livewire/Components/Dashboard/{WelcomeBanner,MetricCards}.php` | `Hari Ini`, `7 Hari`, `30 Hari`, `Tahun Ini`, `IAM Center & Keamanan Akses`, `Format Pesan & Penomoran Dokumen`, `Profil & Keamanan Akun`, label grafik & KPI (di-cache 180 detik tanpa locale!) | **Hardcoded (ID) + Cached** |
| **3** | **Navigation (Header, Sidebar, Breadcrumbs, Command Palette)** | `resources/views/partials/header.blade.php` (`L9-19,156,172,175,191,245-278`), `config/sidebar.php` (`L1-505`), `app/Platform/Settings/SidebarService.php` (`L111,119`), `routes/breadcrumbs.php` (`L1-352`), `resources/views/livewire/platform/search/global-command-palette.blade.php` (`L66-103`) | Header campur: `Cari`, `Ganti bahasa antarmuka ke ID`, `View Profile`, `Account Setting`, `Login Activity`, `Aktivitas Saya`, `Bahasa: EN → ID`, `Sign out`; Sidebar: `Dasbor & Utama`, `Layanan & Form Dinamis`, `Semua Pengguna`; Breadcrumbs: `Profil Saya`, `Pengaturan Website`, `Daftar Pengguna` | **Hardcoded (Mixed ID/EN)** |
| **4** | **User Management** | `app/Livewire/Data/TableUserList.php`, `resources/views/livewire/data/table-user-list.blade.php`, `page-user-detail.blade.php`, `app/Http/Requests/{StoreUserRequest,UpdateUserRequest}.php` | Header halaman, label form, status aktif/terkunci, validasi `Format nomor telepon E.164 tidak valid.` (`StoreUserRequest.php:38`), tombol aksi & modal | **Hardcoded (ID)** |
| **5** | **Role, Permission & IAM** | `resources/views/livewire/system/iam/*.blade.php` (12 halaman), `app/Livewire/System/Iam/*.php`, `resources/js/modules/iam/iam-access-editor.js` (`L111,119,138`) | Judul & deskripsi hero, label matriks RBAC, filter status, dialog konfirmasi JS `Apakah Anda yakin ingin menyimpan perubahan konfigurasi hak akses...`, `Batal` | **Hardcoded (ID)** |
| **6** | **Settings (Web & IAM Security)** | `resources/views/livewire/page/login/web-settings.blade.php`, `iam-security-setting.blade.php`, `app/Livewire/Page/Login/WebSettings.php` | Tab pengaturan branding, email/WA, kebijakan password, pesan toast sukses/gagal | **Hardcoded (ID)** |
| **7** | **Profile & Account Preferences** | `resources/views/livewire/page/login/profile-settings.blade.php` (`L832-881`), `app/Livewire/Page/Login/ProfileSettings.php` (`L81`), `app/Platform/Settings/UserPreferenceService.php` (`L29-39`), `app/Livewire/Login/PageSetProfile.php:292` | `Preferensi Aplikasi & Bahasa`, `Bahasa Antarmuka (Locale)`, `Zona Waktu (Timezone)`, `Format Tanggal`, `Kepadatan Tabel`, `Nyaman (Standard)`, `Simpan Preferensi`, `Preferensi Disimpan` | **Hardcoded (ID)** |
| **8** | **Administration & Platform Extensions** | `resources/views/livewire/extensions/**/*.blade.php` (`reports`, `workflows`, `webhooks`, `documents`, `campaigns`, `short-urls`, `organization-units`, `sso-oidc`, `ai-assistant`) & `platform/announcements/` | Contoh live pada `/system/reports` saat `htmlLang="en"`: `Pilih sumber data, kolom, dan rentang tanggal secara aman...`, `Buat Laporan`, `Belum ada laporan tersimpan` | **Hardcoded (Mixed EN/ID)** |
| **9** | **System Monitoring & Cloud Storage** | `resources/views/livewire/system/{system-management-center,queue-monitor,scheduler-monitor,log-viewer,database-monitor,backup-center,storage-center,security-center,visitor-device-center}.blade.php` & `cloud-storage/**/*.blade.php` | Label metrik CPU/DB/Queue, tombol backup/restore, status health check, pesan konfirmasi | **Hardcoded (ID)** |
| **10** | **Notifications, Email & WA Templates** | `resources/views/livewire/notification-component.blade.php`, `notification-center.blade.php`, `account/notification-preferences.blade.php`, `database/migrations/0001_01_05_000000_create_notification_tables.php` | Tabel `notification_templates` tidak punya kolom `locale` / varian terjemahan (`in_app_title`, `email_subject`, `wa_body` single-language); `User` tidak mengimplementasikan `HasLocalePreference` | **Hardcoded / Single-Language Schema** |
| **11** | **Activity & Unified Audit Logs** | `resources/views/livewire/platform/audit/{unified-audit-explorer,my-activity-log}.blade.php`, `iam-audit-log.blade.php` | Filter kategori audit, label kolom aksi/pelaku/waktu, detail payload modal | **Hardcoded (ID)** |
| **12** | **Forms (Dynamic Forms & Service Catalog)** | `resources/views/livewire/extensions/dynamic-forms/*.blade.php`, `resources/views/livewire/system/dinamis-form/**/*.blade.php`, `resources/views/livewire/form/page-dinamis-form.blade.php` | Label builder formulir, status SOP, tombol submit, pesan validasi dinamis | **Hardcoded (ID)** |
| **13** | **Tables, Filters, Bulk Actions & Pagination** | `resources/views/layouts/pagination-custom.blade.php` (`L55-120`), `resources/views/components/custom/table/{toolbar,filter-panel,selection-banner,trash-banner,empty-state}.blade.php`, `app/Platform/UI/Traits/WithBulkAction.php` (`L241,300,335-336`) | `Navigasi Halaman Data`, `Menampilkan ... dari ... data`, `Tidak ada data yang ditampilkan`, `Filter Data`, `Akses ditolak.`, `Memulai proses antrean di latar belakang...` | **Hardcoded (ID)** |
| **14** | **Modals & Navigation Confirmation** | `resources/views/components/custom/modal/navigation-confirmation.blade.php` (`L50,71-72,174`), `resources/views/livewire/modals/*.blade.php` | `Konfirmasi Berpindah Tampilan`, `Tujuan Navigasi`, tombol `Batal` / `Simpan` pada puluhan modal Livewire | **Hardcoded (ID)** |
| **15** | **Error Pages & API Error Envelopes** | `app/Platform/Support/ErrorExperienceCatalog.php` (`L105-330`, 15 kode HTTP), `bootstrap/app.php` (`L127-250`) | **Hybrid EN+ID** di Error Pages (`headline`: `"Something Doesn't Look Right"`, `category`: `'Permintaan Tidak Valid'`, `description`/`hints`: ID); API envelopes hardcoded ID (`'Akses ditolak.'`, `'Endpoint API tidak ditemukan.'`) | **Hardcoded (Hybrid EN/ID)** |
| **16** | **General Components, SweetAlert2, ToastMagic & JS** | `app/Traits/WithSweetAlert.php` (`L66,71,99,126,148-149`), `resources/js/utils/csp-helpers.js` (`L67-68,98-99,139`), `resources/views/partials/scripts.blade.php` (`L101-102,132-133`), `public/assets/js/custom/custom-scripts.js:100`, `resources/views/partials/footer.blade.php` | `'Berhasil'`, `'Gagal :('`, `'Validasi Gagal'`, `'Apakah kamu yakin?'`, `'Konfirmasi Keamanan'`, `'Ya, Hapus'`, `'Ya, Lanjutkan'`, `'Batal'`, `Powered by` | **Hardcoded (ID)** |

---

## 4. Audit Formatting, Dynamic Values & Integritas Data

| Aspek | Kondisi Aktual | Dampak & Catatan Teknis |
| :--- | :--- | :--- |
| **Placeholder Variables (`:attribute`, `:min`, `:seconds`)** | Hanya dipakai pada `lang/{id,en}/{auth,validation}.php`. Sebanyak `60` pemanggilan `->validate()` di `app/Livewire/` (~`146` baris pesan inline) dan `3` `FormRequest` menyisipkan string hardcoded Indonesia tanpa translator. | Saat locale `en`, error validasi form kustom tetap berbahasa Indonesia; pada aturan Laravel 13 baru di `id`, key mentah bocor. |
| **Pluralization (`trans_choice` / `@choice`)** | **0 penggunaan** di seluruh codebase (`header.blade.php:103` bahkan menulis inline `{{ $totalItems }} level{{ $totalItems > 1 ? 's' : '' }}` dalam bahasa Inggris hardcoded). | Format jamak tidak mengikuti kaidah ID (tanpa sufiks `-s`) vs EN (`1 item` / `2 items`). |
| **Date & Timezone Formatting** | `ApplyUserPreferences` menjalankan `Carbon::setLocale($locale)` sehingga `date_today()` (`app/helpers.php:38`) berubah (`Sabtu, 5 Desember 2026` vs `Saturday, December 5, 2026`). Namun preferensi `$prefs['timezone']` dan `$prefs['date_format']` dari `UserPreferenceService` **belum pernah diterapkan** di middleware maupun helper tanggal! | Perubahan zona waktu & format tanggal di `/account/profile?tab=preferences` tersimpan di DB tetapi tidak berpengaruh ke tampilan tanggal. |
| **Number & Currency Formatting** | `layouts/pagination-custom.blade.php:73-75` mem-hardcode pemisah ribuan titik (`number_format(..., 0, ',', '.')`) ala Indonesia meski locale aktif `en`. | Pada `en`, angka tetap terformat `1.250` alih-alih `1,250`. |
| **Validation Attributes** | `validation.attributes` tidak ada di `lang/id/validation.php` dan kosong (`[]`) di `lang/en/validation.php`. | Pesan validasi menampilkan nama kolom mentah (`name harus diisi.`, `phone_e164`). |
| **Integritas Data Bisnis** | Pilihan bahasa **tidak mengubah** data bisnis yang tersimpan (role, enum status, kode DB tetap kanonis); hanya kolom `users.preferences['locale']` yang diperbarui. | Aman secara integritas data; seluruh rencana terjemahan wajib tetap menjaga nilai DB/enum language-agnostic (presentasi saja yang diterjemahkan). |
