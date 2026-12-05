# 02 — Repository Audit & Public Website Asset Dependency Analysis

**Status:** Verified `Current State` (100% berdasarkan inspeksi kode sumber aktual secara *read-only*)  
**Repositori Teraudit:**
1. **ProjectStarter Baseline**: `/Users/rasyidabdulhalim/Herd/ProjectStarter` & Workspace Aktif `/Users/rasyidabdulhalim/Herd/XProject`
2. **SIDAK Reference (Read-Only)**: `/Users/rasyidabdulhalim/Herd/SIDAK`

> [!IMPORTANT]
> **Catatan Batasan & Validasi Akses Audit:**  
> Seluruh kode sumber lokal untuk `ProjectStarter`, `XProject`, dan `SIDAK` tersedia penuh dan berhasil diperiksa menggunakan metode *read-only* statis (`read_file`, perbandingan pohon berkas, analisis migrasi/model/service/view). Sesuai aturan keamanan produksi, file `.env`, *dump* basis data, kredensial, dan server produksi `SIDAK` **tidak diakses dan tidak dibaca**.

---

## 1. Perbandingan Baseline `XProject` vs `ProjectStarter`

Hasil perbandingan rekursif (`diff -rq`) antara `/Users/rasyidabdulhalim/Herd/XProject` dan `/Users/rasyidabdulhalim/Herd/ProjectStarter` membuktikan bahwa:

1. **Direktori kode utama identik 100%**: `app/`, `database/`, `routes/`, `resources/`, `public/`, `composer.json`, `composer.lock`, dan `package.json` identik *byte-for-byte*.
2. **Perbedaan tunggal pada `config/app.php`**:
   - `XProject/config/app.php`: `'name' => env('APP_NAME', 'SELARAS Pekanbaru')` (snapshot sebelum penamaan ulang ke `ProjectStarter`).
   - `ProjectStarter/config/app.php`: `'name' => env('APP_NAME', 'ProjectStarter')`, `'tagline' => env('APP_TAGLINE', 'Enterprise Starter Kit Laravel Livewire')`.
3. **Berkas yang hanya ada di `ProjectStarter`**: Skrip otomasi proyek baru `scripts/create-project.sh`, `scripts/lib/*`, `tests/Unit/ProjectProvisioningTest.php`, `.github/`, `.gitignore`, `CHANGELOG.md`, `CONTRIBUTING.md`, `SECURITY.md`, dan dokumentasi instalasi/provisioning.
4. **Berkas yang hanya ada di `XProject`**: Aturan agen AI terbaru (`.agents/rules/**`, `AGENTS.md`) dan dokumentasi standar komponen/performa yang disalin dari pengembangan terakhir `SIDAK`.

---

## 2. Audit Stack Teknologi, Runtime & Dependensi

### 2.1. Backend & Runtime (`composer.json` & `composer.lock`)

| Komponen / Paket | Versi `ProjectStarter` (Locked) | Versi `SIDAK` | Evaluasi Arsitektur & Temuan Audit |
|---|---|---|---|
| **PHP Runtime** | `^8.3` (`platform.php: 8.4.999`, berjalan di PHP `8.5`) | `^8.3` (teruji di PHP `8.5`) | Di `ProjectStarter`, `WithTableFilter` masih membuat *dynamic property* yang memicu depresiasi di PHP 8.2–8.5 (`SIDAK` sudah memperbaikinya dengan `$dynamicFilterValues`). |
| `laravel/framework` | `^13.0` (`v13.39.0`) | `^13.0` (`v13.43.0`) | **Catatan Penting:** Walau menggunakan Laravel 13, `bootstrap/app.php` di kedua repo masih memakai struktur **Laravel 10 Kernel** (`App\Http\Kernel`, `App\Console\Kernel`, `App\Exceptions\Handler`). |
| `livewire/livewire` | `^4.0` (`v4.4.8`) | `^4.0` | Aktif dengan `inject_assets => true`. `SIDAK` sudah memanfaatkan fitur Livewire 4 `defer.bundle` dan `#[Renderless]`. |
| `laravel/jetstream` & `fortify` | `v5.5.3` & `v1.41.0` | `v5.5.x` & `v1.41.x` | `Features::registration()` dan `Features::emailVerification()` dikomentari statis di `config/fortify.php`. |
| `laravel/sanctum` | `^4.0` (`v4.3.3`) | `^4.0` | `'expiration' => null` (token tidak kedaluwarsa secara *default*). |
| `laravel/reverb` | `^1.11` (`v1.12.0`) | `^1.11` | **Cacat Konfigurasi di Kedua Repo**: Paket terpasang, tetapi koneksi `'reverb'` **belum terdaftar** di `config/broadcasting.php` dan `resources/js/bootstrap.js` masih mengunci `broadcaster: 'pusher'`, `cluster: 'ap1'`. |
| `laravel/telescope` & `tinker` | `v5.26.0` & `^3.0` | `^5.20` & `^3.0` | Keduanya berada di `require` produksi (`composer.json`), bukan `require-dev`. Keberadaan `tinker` di produksi memperparah risiko pada `SchedulerMonitor`. |
| `spatie/laravel-permission` | `^6.24` (`6.25.0`) | `^6.24` | Diperluas dengan kolom `level`, `description`, `is_system` dan tabel `iam_*`. |
| `spatie/laravel-medialibrary` | `^11.17` (`11.23.10`) | `^11.17` | `media.model_id` diubah ke `VARCHAR(255)`. Disk default masih `'public'` (`MEDIA_DISK=public`). |
| `spatie/laravel-backup` | `^10.3` (`10.3.3`) | `^10.3` | Terpasang namun **tidak digunakan** oleh `BackupService` yang justru mengeksekusi `pg_dump` mentah via shell! |
| `maatwebsite/excel`, `dompdf`, `fpdf`, `phpword` | `3.1.70`, `v3.1.2`, `1.13.1`, `1.4.0` | Sama | `codedge/laravel-fpdf` masih menyimpan kop surat Pemerintah Kota Pekanbaru / Dinas PUPR di `FPDF_AutoWrapTable.php`. |
| `devrabiul/laravel-toaster-magic` & `mckenziearts/laravel-notify` | `v2.6` & `v3.2.0` | Sama | Duplikasi dua paket notifikasi *toast* sekaligus; hanya `toaster-magic` yang aktif dipakai di `layouts/base.blade.php`. |
| `shetabit/visitor` | `^4.4` (`v4.5.6`) | `^4.4` | Middleware `LogVisits` terpasang global di grup `web`, memicu `INSERT` sinkron pada **setiap** request web & Livewire! |
| `google/apiclient` | `^2.15.0` (`v2.20.1`) | `^2.15.0` | Digunakan oleh `GoogleDriveProvider`; `league/flysystem-aws-s3-v3` **belum terpasang** meskipun UI menyebut dukungan S3. |
| `xdiego1st/laravel-mapku` & `wa-integration` | `v1.0.4` & `1.2.6` | Sama | Paket internal untuk peta/wilayah dan klien WhatsApp Gateway (`config/waku.php`). |

### 2.2. Frontend & Build Tooling (`package.json` & `vite.config.js`)

| Paket NPM | `ProjectStarter` | `SIDAK` | Hasil Audit Penggunaan Aktual |
|---|---|---|---|
| `vite` / `laravel-vite-plugin` | `^4.0.0` / `^0.8.0` | Sama | Mem-bundle `resources/css/app.css`, `vendor.css`, `custom-style-public.css`, `resources/js/app.js`, `theme-manager.js`. |
| `tailwindcss` + `@tailwindcss/forms`, `typography` | `^3.1.0` | Sama | Digunakan berdampingan dengan **Bootstrap 5 / Softnio DashLite** (Admin memakai DashLite + utility selektif; Auth/Terms memakai Tailwind + DashLite). |
| `laravel-echo` & `pusher-js` | `^2.5.0` / `^8.6.0` | Sama | Diimpor di `resources/js/bootstrap.js`. |
| `leaflet` | `^1.9.4` | `^1.9.4` | **Tidak terpakai di bundle Vite** (`dinamis-form` memanggil CDN `jsdelivr`). |
| `motion` | `^14.9.0` | `^14.9.0` | **100% Dead Dependency** (tidak diimpor di mana pun). |
| `mcp-postgres-server` | `^0.3.1` | `^0.3.1` | **Salah tempat**: Paket CLI MCP server AI masuk ke `dependencies` aplikasi web. |
| `maplibre-gl`, `@turf/turf`, `hls.js` | Tidak di `package.json` (ada statis di `public/front-assets/`) | Ada di `package.json` (`^6.19.0`, `^7.4.0`, `^1.7.4`) | Di `SIDAK` dipakai untuk GIS Command Center & CCTV; di `ProjectStarter` berkas statis MapLibre dipakai oleh `map-picker-v2`. |

---

## 3. Audit Struktur Backend, Routing, Middleware, Database & Provisioning `ProjectStarter`

### 3.1. Temuan Kritis pada Routing & Middleware
1. **Tabrakan Rute Jetstream vs Web (`routes/jetstream.php` vs `routes/web.php`)**:
   - `routes/jetstream.php` mendaftarkan `GET /user/profile` dengan nama `profile.show`.
   - `routes/web.php` (dimuat belakangan) menimpa URI `GET /user/profile` menjadi `admin.profile.show` (`ProfileSettings::class`) sekaligus menimpa nama rute `profile.show` pada `GET /profile-redirect`.
2. **4 Endpoint API Rusak Bawaan (`routes/api.php`)**:
   - `pdam/jdl-zona2`, `pdam/summary`, `gis/pipeline-zona2`, `gis/pipeline-zona2/summary` memanggil `PdamGeojsonController` yang mengimpor kelas yang tidak terpasang (`Laragiser\Mapping\Support\CoordinateConverter`) dan membaca berkas yang tidak ada (`database/data/JDL_Zona2.json`).
   - Endpoint `{slug}/generate-nik` dan `{slug}/generate-kk` pada `Api\FormController` menghasilkan NIK/KK sintetis berkode Pekanbaru (`1471` / `99...`).
3. **Beban Penulisan DB Sinkron per Request pada Global/Web/API Middleware**:
   - `App\Http\Middleware\UserActivity` (global): Menjalankan `User::where('id', Auth::id())->update(['last_seen' => ...])` pada setiap request tanpa *throttling*.
   - `Shetabit\Visitor\Middlewares\LogVisits` (`web`): Menjalankan `INSERT` ke `shetabit_visits` pada setiap halaman & *update* Livewire.
   - `App\Http\Middleware\CleanExpiredTokens` (`api`): Menjalankan `PersonalAccessToken::where('expires_at', '<', now())->delete()` pada setiap request API.
4. **Middleware Tidak Terpakai / Stub**: `TrackTokenUsage.php` kosong (stub); `AuthenticateFileAccess.php` tidak terdaftar di `Kernel.php`; `IamAccessMiddleware` mengabaikan parameter `$permission` dan hanya memeriksa `hasRole('SUPER-ADMIN')`.

### 3.2. Temuan Kritis pada Service Providers
- **`AppServiceProvider.php` (Baris 106–198 & 201–293)**: Mendaftarkan `Event::listen(Login::class, ...)` dan `Event::listen(Failed::class, ...)` **dua kali secara identik**, menyebabkan setiap login/gagal login menulis **2 baris duplikat** ke `iam_login_history` dengan `'location_city' => 'Pekanbaru'`.
- **`EventServiceProvider.php` & `LogLogout.php`**: `LogSuccessfulLogin`, `LogFailedLogin`, dan `LogLogout` di `ProjectStarter` memanggil `Redis::sadd()`/`Redis::srem()` tanpa `try/catch` (menyebabkan error 500 saat login/logout jika Redis mati atau aplikasi memakai driver cache `database`/`file`). Selain itu, `TriggerCloudUploadListener` tidak pernah didaftarkan ke `BackupCompleted`.
- **`TelescopeServiceProvider.php`**: Di `ProjectStarter`, `hideRequestParameters(['_token'])` lupa menyembunyikan `password`, `password_confirmation`, dan header `authorization`, sementara Gate memeriksa `highestRoleLevel() >= 8` padahal `SUPER-ADMIN` di `ProjectStarter` memiliki `level = 5`.

### 3.3. Temuan Kritis pada Migrasi, Model, dan Seeder (`56` Migrasi & `68` Kelas Model di `ProjectStarter`)
1. **3 Berkas Migrasi Duplikat Persis Lintas Folder** (semuanya dimuat bersamaan oleh `AppServiceProvider::loadMigrationsFrom`):
   - `01_core/2014_10_11_000001_create_permission_tables.php` == `02_iam/2014_10_11_000001_create_permission_tables.php`
   - `02_iam/2026_06_26_174045_create_ip_blacklists_table.php` == `04_audit/2026_06_26_174045_create_ip_blacklists_table.php`
   - `02_iam/2026_06_26_174045_create_security_events_table.php` == `04_audit/2026_06_26_174045_create_security_events_table.php`
2. **Siklus Migrasi *Create-then-Drop* Tabel Legacy LLTT**:
   - `04_audit/2026_09_08_230100_create_lltt_security_audits_table.php` dan `05_features/2026_09_20_183000_create_pipe_tariffs_and_auto_ttd_sessions.php` membuat tabel `lltt_*`, lalu beberapa milidetik kemudian `05_features/2026_11_05_000001_cleanup_lltt_tables.php` mengeksekusi `DROP TABLE IF EXISTS "..." CASCADE` terhadap 40 tabel `lltt_*` menggunakan sintaks khusus PostgreSQL!
3. **Ketidakcocokan SQL Lintas Database**:
   - Indeks `GIN` mentah PostgreSQL, `ALTER COLUMN ... USING`, operator `ilike`, dan indeks fungsional JSONB `(answers->'informasi_alamat'->>'kecamatan')` menghalangi pengujian `sqlite` `:memory:` pada `phpunit.xml`.
4. **Kode Rusak (*Fatal Error* Aktif) di `ProjectStarter`**:
   - `LegacyCustomerImport.php` & `WithFormDinamisAutoFill.php`: Mengimpor model terhapus `App\Models\LlttLegacyCustomer`.
   - `PetugasImport.php`: Memanggil `Kecamatan::where(...)` pada kelas non-Eloquent `App\Models\Wilayah\Kecamatan`.
   - `StorageService.php` (baris 309–398 / 461–474): Melakukan query ke tabel terhapus `lltt_assignments`, `lltt_invoices`, `lltt_manifests`.
   - `User.php` (baris 426): Relasi `form_answers()` mereferensikan `App\Models\FormAnswer` (seharusnya `App\Models\DinamisForm\FormAnswer`).
   - `PageDinamisForm.php` (baris 60): Mode edit memanggil `Form::findOrFail($this->ids)` alih-alih `FormAnswer` dan properti `->data` alih-alih `->answers`.
   - `DokumenSeeder.php` & `SurveyAnswerSeeder.php`: Seeder yatim (*orphaned*) yang mengacu ke tabel SIMBG `dokumen_pemohons` dan model SIDAK `Survey`.
5. **Celah Skrip Provisioning (`scripts/create-project.sh` & `scripts/lib/identity_replacer.py`)**:
   - Skrip provisioning 10-tahap hanya mengganti identitas pada **8 target sempit** (`composer.json`, `package.json`, `.env*`, `config/app.php`, `layouts/public.blade.php`, `README.md`, `docs/README.md`), sehingga ratusan string `SELARAS`, `UPT PAL`, `Dinas PUPR`, `Diskominfotiksan`, `Pekanbaru`, `sso.pekanbaru.go.id`, dan kunci `localStorage` `selaras_theme` ikut terbawa ke proyek baru.
   - Berkas sampah repositori masih tertinggal di root `ProjectStarter`: `composer.phar` (3.1 MB), `client_body_temp/`, `fastcgi_temp/`, `proxy_temp/`, `.playwright-mcp/`, `public/build_old/`, `public/build_root_backup/`, `public/herd-ca.crt`, `public/mix-manifest.json`.

---

## 4. Ringkasan Celah Keamanan & Fungsional Kritis (`P0`/`P1`) Lintas Repositori

Tabel berikut merangkum cacat implementasi paling kritis yang ditemukan pada kode sumber aktual dan wajib diatasi dalam spesifikasi PRD:

| ID Temuan | Lokasi Kode Aktual | Repo Terdampak | Deskripsi Cacat Aktual |
|---|---|:---:|---|
| **AUD-SEC-01** | `app/Livewire/System/SchedulerMonitor.php` (`executeRun`) | Keduanya | Menerima string `$data['command']` dari klien tanpa `$this->authorize('manage')` dan tanpa *allowlist*, langsung mengeksekusi `Artisan::call($command)` (**RCE Vector** terlebih `laravel/tinker` ada di `require` produksi). |
| **AUD-SEC-02** | `app/Livewire/Page/Login/WebSettings.php` (`updateLogoFromBase64`) | Keduanya | Mengekstrak ekstensi file mentah dari header string Base64 klien (`data:image/<ext>;base64,...`) tanpa validasi MIME/ekstensi maupun re-authz, lalu menulis ke `public/storage/logos/` (**Arbitrary File Upload / Stored XSS**). |
| **AUD-SEC-03** | `app/Livewire/Modals/SystemSettingModal.php` (`save`) | Keduanya | Tidak memiliki pemeriksaan otorisasi di `mount()` maupun `save()`; pengguna terautentikasi mana pun dapat mengubah `login_notice_message` yang di-render `{!! $noticeHTML !!}` pada `/login` (**Stored XSS**). |
| **AUD-SEC-04** | `app/Livewire/System/Signature/SignatureSetting.php` | Keduanya | Properti `public bool $isSuperAdmin` tidak diberi atribut `#[Locked]` (**Privilege Escalation** mengubah `ttd.allowed_roles`), serta mengizinkan unggah `.svg` yang disajikan *inline* tanpa CSP sandbox (**Stored XSS**). |
| **AUD-SEC-05** | `app/Livewire/Data/DeviceList.php` & `routes/web.php` (`/storage-center/view/*`) | Keduanya | `executeForceLogout` menghapus sesi `sessions` tanpa cek kepemilikan (`SUPER-ADMIN` dapat di-logout paksa); rute penampil log memakai hash `md5` yang mudah ditebak tanpa middleware `SUPER-ADMIN`. |
| **AUD-SEC-06** | `JetstreamServiceProvider.php` & `EnsureUserProfileIsComplete.php` | Keduanya | Login web tidak memeriksa `status_account == 0`, sehingga akun yang telah dinonaktifkan admin tetap bisa login ke aplikasi web. |
| **AUD-SEC-07** | `config/roles.php` vs `RolesAndPermissionsSeeder` vs `Policies/*` | Keduanya | Konflik skala `roles.level` (`1..5` di Starter vs `1..8` di SIDAK). Di SIDAK, `ADMIN-KELURAHAN (4)` dan `ADMIN-KECAMATAN (5)` lolos cek `level >= 4` pada `SecurityCenterPolicy` dan `AuditTrailPolicy` (bisa memblokir IP dan men-`TRUNCATE` log audit!). |
| **AUD-SEC-08** | `AuthorizationService` vs `EffectivePermissionService` & `IamSecuritySetting` | Keduanya | **Split-Brain IAM**: `EffectivePermissionService`, `iam_user_overrides`, dan `iam_feature_flags` tidak terhubung ke `User::checkPermissionTo()`; `Cache::tags` gagal pada cache non-Redis; `IamUserScopeManager` error SQL (`scope_key` vs `scope_type`); 18 kebijakan di `IamSecuritySetting` 0% ditegakkan saat *runtime*. |
| **AUD-SEC-09** | `UniversalImportWizard.php` (`$importJobId`) & `ExportUserJob.php` | SIDAK / Keduanya | `$importJobId` di SIDAK tidak `#[Locked]` dan `currentJob()` tidak memeriksa kepemilikan job; `ExportUserJob` di kedua repo menyimpan file Excel data pengguna di disk `'public'` dengan nama timestamp yang dapat ditebak. |
| **AUD-INF-10** | `BackupService.php`, `UploadBackupToCloudJob.php`, `GoogleDriveProvider.php` | Keduanya | `restore()` hanya komentar simulasi (`return true`); `UploadBackupToCloudJob` membuat & mengunggah file teks `'dummy backup data'` (17 byte) jika path meleset; `GoogleDriveProvider` mengunci `'created' => time()` sehingga token OAuth gagal *refresh* setelah 1 jam; `SystemHealthService` memakai `rand(40, 75)` untuk metrik RAM. |
| **AUD-FRM-11** | `ServiceSchemaBuilder::saveSchema()` | Keduanya | Menghapus seluruh `FormSection` dan menulis ulang dari array UI terbatas sehingga menghapus permanen `rules` lanjutan, `custom_conditions`, `action_buttons`, `depends_on`, dan `placeholder`! |

---

## 5. Audit Mendalam Pembersihan Public Website & Analisis Ketergantungan Aset (Bagian 7)

Sesuai kebutuhan pemisahan **Public Website** dari **Authentication** dan **Admin Platform**, berikut inventarisasi lengkap seluruh elemen publik di `ProjectStarter` beserta pemetaan dependensi asetnya:

### 5.1. Daftar Elemen Public Website & Public CMS yang Harus Dihapus

| Lapisan | Berkas / Komponen Aktual di `ProjectStarter` |
|---|---|
| **Public Routes (`routes/web.php`)** | `GET /` (`public.home` → diganti redirect konfigurabel ke `/login` atau `/dashboard`), `GET /home`, `GET /superapp/faq` (`public.faq.index`), `GET /superapp/berita*` (`public.articles.*`), `GET /informasi-layanan*` (`public.services.*`), `GET /profile` (`public.profile.show`). *(Catatan: `GET form/s/{slug}/{id?}` bernama `public.forms.show` berada di grup Admin `layouts.app` — diganti namanya menjadi `admin.forms.fill`, bukan dihapus!)* |
| **Admin Public CMS Routes & Breadcrumbs** | Grup `Route::prefix('public')->name('admin.cms.')` di `routes/web.php` (baris 199–210: `hero`, `about`, `services`, `partners`, `articles`, `categories`), `routes/breadcrumbs.php` (baris 88–145), dan grup menu `'Konten & Informasi Publik'` di `config/sidebar.php` (baris 79–116). |
| **Livewire Components (17 Kelas)** | `app/Livewire/Public/{Home,Faq,Profile,Pengaduan}.php`, `Public/Berita/{Index,Detail}.php`, `Public/Service/{ServiceIndex,ServiceDetail}.php`; serta CMS Admin `app/Livewire/System/Public/{HeroManager,AboutManager,PartnersManager,ServicesManager}.php`, `System/Public/Service/{ServiceIndex,ServiceForm}.php`, `System/Public/Article/{ArticleIndex,ArticleForm,CategoryManager}.php` (+ direktori kosong `app/Livewire/Page/Public` dan `app/Traits/Public`). |
| **Layouts, Partials & Blade Views** | `resources/views/layouts/public.blade.php` + `app/View/Components/PublicLayout.php`; layout mati Vuexy `resources/views/layouts/base-user.blade.php` + `BaseUserLayout.php`; `resources/views/partials/public/*` (5 file); `resources/views/components/public/*` (2 file); `resources/views/livewire/public/**` (8 file); `resources/views/livewire/system/public/**` (9 file). |
| **Models, Migrations, Seeders & Tests** | **6 Model CMS**: `PublicHomeSection`, `PublicService`, `PublicPartner`, `PublicArticleCategory`, `PublicArticle`, `PublicPageBanner`. **3 Migrasi CMS**: `2026_09_10_030000_create_public_content_management_tables.php`, `2026_10_12_000000_add_content_fields_to_public_services_table.php`, `2026_10_24_000000_create_public_partners_table.php`. **3 Seeder CMS**: `PublicContentManagementSeeder`, `PublicServiceInformationSeeder`, `PublicPartnersSeeder`. **Test**: `tests/Feature/PublicHomeEmptyStateTest.php`. |

### 5.2. Matriks Ketergantungan Aset CSS, JS, Font, Gambar & Paket NPM

> [!CAUTION]
> **PERINGATAN KRITIS PENGHAPUSAN ASET:**  
> Ditemukan **8 jebakan aset/rute bersama (*Shared Dependencies*)** di mana modul Admin, Dynamic Form, atau Authentication bergantung langsung pada berkas berlabel `public` atau `front-assets`. Menghapus berkas-berkas pada Kategori (B) tanpa relokasi terlebih dahulu akan merusak sistem!

| Kategori Ketergantungan | Daftar Berkas / Paket Aktual | Bukti Pemakaian di Kode Sumber | Tindakan yang Direkomendasikan |
|---|---|---|---|
| **(A) Murni Public Website (AMAN DIHAPUS setelah Kategori B diekstrak)** | • `resources/css/custom-style-public.css` *(setelah 150 baris CSS `.custom-public-select2-wrapper` dipindahkan atau komponen diganti)*<br>• `resources/js/components/{article-index-manager,partner-sortable,slug-manager}.js` + `resources/js/armada-tracker.js` *(hapus beserta impor di `resources/js/app.js`)*<br>• `public/front-assets/{css,js,fonts,img,sass}/*` **KECUALI 3 file MapLibre di bawah!**<br>• Paket NPM mati: `motion`, `mcp-postgres-server`, `leaflet` (jika disatukan ke MapLibre lokal) | `custom-style-public.css` hanya dimuat di `layouts/public.blade.php`. Ketiga komponen JS hanya dipakai di `livewire/system/public/**`. `armada-tracker.js` adalah pelacak truk tinja LLTT. | Hapus bersih dari `vite.config.js`, `resources/`, `public/front-assets/`, dan `package.json`. |
| **(B1) JEBAKAN ASET BERSAMA di `public/front-assets/` (WAJIB RELOKASI, JANGAN DIHAPUS!)** | • `public/front-assets/css/maplibre-gl.css`<br>• `public/front-assets/js/vendor/maplibre-gl.js`<br>• `public/front-assets/js/map-picker-v2.js` | Dipanggil langsung oleh **Admin Layout** `layouts/base.blade.php:45`, `partials/scripts.blade.php:7-8`, **Dynamic Form** `components/custom/forms/map-picker-v2.blade.php:286-295`, dan `service-form-preview-modal.blade.php:275-280`! | **Relokasi** ke `public/assets/vendor/maplibre/` (dan muat *on-demand* via `@stack`, bukan global di setiap halaman admin) sebelum menghapus `public/front-assets/`. |
| **(B2) JEBAKAN KOMPONEN SELECT2 DINAMIS** | • `resources/views/components/custom/forms/public-select2.blade.php`<br>• `resources/js/components/public-select2-field.js`<br>• `custom-style-public.css` (baris 5002–5155) | Dipanggil oleh `components/custom/forms/dinamis-field.blade.php:571` saat me-render field bertipe select! | Ganti pemanggilan baris 571 di `dinamis-field.blade.php` menjadi komponen standar `<x-custom.forms.select2>`, lalu hapus `public-select2`. |
| **(B3) JEBAKAN QUILL RICH-TEXT EDITOR** | • `resources/js/components/quill-editor.js`<br>• `public/assets/css/quill.snow.css`<br>• `public/assets/js/quill.min.js` | Dipakai oleh halaman **Admin Web Settings** (`livewire/page/login/web-manages.blade.php` baris 363 & 377) untuk editor Syarat & Ketentuan serta Kebijakan Privasi! | **PERTAHANKAN** seluruh aset Quill di `resources/js/` dan `public/assets/`. |
| **(B4) JEBAKAN REDIRECT AUTH & MIDDLEWARE ROLE** | • `app/Http/Responses/LoginResponse.php`<br>• `app/Http/Responses/LogoutResponse.php`<br>• `app/Http/Middleware/RestrictDashboardForUserRole.php` | Ketiganya memanggil `route('public.home')` dan `route('public.profile.show')`! Jika rute publik dihapus tanpa memperbarui 3 kelas ini, **Login dan Logout akan error 500 (`RouteNotFoundException`)**! | **Confirmed Decision**: Hapus `RestrictDashboardForUserRole` sehingga semua role terautentikasi (termasuk `USER`) masuk ke satu shell `/dashboard` adaptif sesuai permission; arahkan `LogoutResponse` ke `route('login')`; arahkan `GET /` ke `/login` (guest) atau `/dashboard` (auth). |
| **(B5) JEBAKAN HALAMAN LOGIN (`auth/login.blade.php`) & MODUL FAQ** | • `resources/views/auth/login.blade.php` (3.125 baris!)<br>• `partials/login-notice-modal.blade.php`<br>• `Faq` model + `FaqManagement` + `FaqAccordion` | `login.blade.php` memanggil `route('public.home')` (baris 2301), `route('public.faq.index')` (baris 3098), `route('auth.sso.redirect')` (baris 2527), `@livewire('components.faq-accordion')` (baris 3073), serta ilustrasi IPAL (`public/images/login/*`). | **Confirmed Decision**: Rancang ulang seluruh halaman auth menjadi **Centered Card Minimalis-Modern Dual-Theme** (CSS/JS Vite); pertahankan *Login Notice Banner* opsional dari Settings; **hapus total modul FAQ publik/login (`Faq`, `faqs`, `FaqManagement`, `FaqAccordion`)** serta hapus total fitur SSO. |
| **(C) Aset Inti Admin & Auth (WAJIB DIPERTAHANKAN)** | • `resources/css/{app,vendor}.css`, `resources/js/{app,bootstrap,theme-manager}.js`<br>• `tailwind.config.js` (`@tailwindcss/forms`, `@tailwindcss/typography`)<br>• `public/assets/**` (DashLite CSS, skins, Nioicon/DMSans fonts, bundle.js, scripts.js, charts)<br>• `layouts/{base,app,guest,map-fullscreen}.blade.php` & `partials/{header,sidebar,footer,styles,scripts}.blade.php`<br>• `ServiceCatalog` model *(milik Admin Dynamic Form, BUKAN Public CMS!)* | Digunakan penuh oleh seluruh halaman Admin Platform, Modal, Tabel, Profil Jetstream, `terms.blade.php`, dan `policy.blade.php`. | **PERTAHANKAN 100%** dan bersihkan kunci `localStorage` `selaras_theme` menjadi `app_theme`. |
