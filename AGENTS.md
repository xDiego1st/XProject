<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.5. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.
- **Account Credentials & Password Protection**: Jangan pernah mengubah, menimpa, atau mereset password akun pengguna/admin di database, seeders, factories, test fixtures, maupun kode aplikasi tanpa instruksi eksplisit dari user.
- **Strict Testing Password & Account Protection**: Saat membuat, memodifikasi, atau menjalankan pengujian (testing), DILARANG KERAS mengubah, meng-overwrite, mereset, atau memodifikasi password akun pengguna/admin yang sudah ada di database. Semua test wajib menggunakan database transaction terisolasi (`Illuminate\Foundation\Testing\DatabaseTransactions` atau `RefreshDatabase`) atau membuat akun pengujian dummy terisolasi via Factory (`User::factory()->create()`) dengan kredensial spesifik test, tanpa pernah memanipulasi atau mereset password akun-akun yang ada di database.
- **Frontend Code Organization & Separation Rules**: Blade templates are strictly for presentation (HTML, rendering components, Livewire directives, simple local Alpine interactions). Never place large JavaScript applications or large CSS blocks inside Blade files. Substantial scripts must reside in `resources/js/` (ES modules in `components/`, `modules/`, `utils/`) and styles in `resources/css/` compiled via Vite. Third-party integrations must be isolated into dedicated JS modules. See @.agents/rules/00-global/frontend-code-organization.md.
- **Status Badges, Anti-Invisible Cascade Contrast & Indicator Dots Centering Rule**: Jangan pernah menaruh `.dot` di dalam badge tanpa `inline-flex align-items-center justify-content: center; gap: 6px; line-height: 1;`. Gunakan selalu komponen reusable `<x-custom.badge.live-status>` atau sertakan `d-inline-flex align-items-center gap-1.5` dengan `.align-self-center` pada dot. **Anti-Invisible Badge (`app.css` vs `vendor.css`)**: Karena `vendor.css` (Bootstrap `.badge { --bs-badge-color: #fff; color: var(--bs-badge-color); }`) dimuat SETELAH `app.css`, DILARANG KERAS mendefinisikan class badge lunak kustom di `app.css`/`resources/css/components/*.css` dengan selector 1-class tanpa `!important` (karena teks akan tertimpa menjadi putih di atas latar putih/terang). Selalu gunakan compound selector `.badge.<custom-class>` + `--bs-badge-color` + `color: ... !important` + `background-color: ... !important` untuk Light Mode dan 5 Quad-Ancestor Dark Mode. Lihat @.agents/rules/30-components/badges-and-steppers.md.
- **Livewire Loading States, Mandatory Button Feedback & Client-Side Modals Rule**: 
  1. **Mandatory Interactive Loading Feedback**: SETIAP tombol aksi Livewire (`wire:click`, `type="submit"`, trigger formulir) WAJIB memiliki state loading (`wire:loading`, `wire:loading.remove`, `wire:loading.attr="disabled"`) dengan indikator spinner atau teks proses yang jelas agar pengguna langsung mengetahui bahwa tombol telah diklik dan aksi sedang diproses.
  2. **Client-Side Trigger for Confirmation & Form Modals**: Setiap tombol pemicu modal konfirmasi/formulir yang tidak membutuhkan komputasi server sebelum dibuka WAJIB dibuka langsung di sisi client (Client-Side) menggunakan atribut Bootstrap `data-bs-toggle="modal" data-bs-target="#<idModal>"` atau event Alpine.js. DILARANG KERAS membuka modal dengan roundtrip server `wire:click="openModal"` yang membuat modal terasa lambat atau ada jeda loading sebelum muncul. Modal ditutup dari server menggunakan dispatch event (misal `$this->dispatch('close-modal')`).
  3. **Anti-Premature Loading Protection**: DILARANG KERAS menempatkan utility class display Bootstrap (`.d-flex`, `.d-inline-flex`, `.d-block`, `.d-inline-block`) langsung pada elemen dengan atribut `wire:loading` atau `wire:loading.remove`, karena class Bootstrap tersebut memiliki properti `!important` (misal `.d-inline-flex { display: inline-flex !important; }`) yang menimpa mekanisme `display: none` milik Livewire dan menyebabkan indikator loading/spinner/teks 'Memproses...' muncul secara prematur saat halaman pertama kali dimuat. SETIAP penggunaan `wire:loading`, `wire:loading.remove`, dan `wire:loading.attr="disabled"` WAJIB menyertakan atribut `wire:target="<methodName>"` yang spesifik (misal `wire:target="goToStep(2)"`) agar tidak terpancing oleh request Livewire lain (seperti perubahan dropdown kecamatan, pencarian, dsb.). Tambahkan `style="display: none;"` pada elemen `wire:loading` untuk perlindungan total sebelum hidrasi Livewire selesai. Lihat @.agents/rules/30-components/livewire-loading-states.md.
- **Dual-Theme (Dark & Light Mode) Mandatory Verification Protocol**: Setiap kali membuat atau memodifikasi halaman/komponen/tabel/modal, Agent AI WAJIB memastikan kompatibilitas penuh di Light Mode dan Dark Mode. Dilarang keras menggunakan inline background statis putih/terang (`#ffffff`, `#f8fafc`, gradient pastel) tanpa penanganan dark mode. Setiap penambahan rule CSS dark mode WAJIB menggunakan 5 Quad-Ancestor Selectors (`.dark-mode`, `[data-theme="dark"]`, `[data-bs-theme="dark"]`, `html.dark-mode`, `body.dark-mode`). Selalu verifikasi bahwa card, tabel, thead, badge, dropdown Select2, search input, dan modal tidak bocor putih di Dark Mode. Lihat @.agents/rules/20-admin/dark-mode-standard.md.
- **Mandatory Scrollable Tabs, Unified Tab-Pill UI, Card Container & Tab-Switch Loading Standard**: Setiap baris tab / switch navigasi horizontal di seluruh aplikasi (Livewire tab, Alpine client-side tab, Bootstrap tab, maupun navigasi antar-rute) **WAJIB** menggunakan pasangan komponen kanonis `<x-custom.tabs.scrollable-nav>` + `<x-custom.tabs.tab-pill>` (standar UI `/system/audit`, mendukung tema `primary`, `indigo`, `emerald`, `purple`, `amber`, `rose`, `cyan`, serta prop `alpine-active` untuk Alpine.js). **DILARANG KERAS** membuat atau memakai ulang tab legacy (`nav-tabs`, `nav-pills`, `.storage-nav-tabs`, `.profile-nav-pills`, `.cockpit-nav-pills`, `.sec-nav-pills`, `.qm-tab-btn`, `.nav-tab-pill`) atau membiarkan tab mengambang tanpa permukaan **Card** dual-theme (`app-tabs-card`). Setiap tab WAJIB bersifat horizontal scrollable tanpa line-wrapping (`flex-nowrap`, `white-space: nowrap`, `flex-shrink: 0`) dengan tombol Prev (`<`) & Next (`>`), serta pada perpindahan tab Livewire WAJIB menyertakan **loading indicator per-tab** (otomatis disediakan oleh `<x-custom.tabs.tab-pill>` dengan `wireTarget` spesifik + `style="display: none;"`) dan **loading progress bar / overlay** pada kontainer konten tab (tanpa menaruh `.d-flex` langsung pada elemen `wire:loading`). Lihat @.agents/rules/30-components/responsive-tabs.md.
- **Modular & Parameterized Reusable Table Component Standard**: Dalam merancang atau memodernisasi antarmuka tabel data/list view di seluruh aplikasi, Agent AI WAJIB mengutamakan pemanggilan komponen reusable berbasis parameter daripada menulis ulang template boilerplate yang panjang. Komponen baku mencakup: (1) Executive Header: `<x-custom.table.executive-header title="..." badge="..." icon="..." description="...">`, (2) Metric Cards Deck: `<x-custom.cards.metric-card title="..." value="..." subtitle="..." theme="..." icon="..." />`, (3) Scrollable Navigation Tabs: `<x-custom.tabs.scrollable-nav :items="$tabs" :active="$tab" ... />`, (4) Table Card Container: `<x-custom.table.card>`, (5) Table Toolbar: `<x-custom.table.toolbar :show-search="true" :show-filter="true" :show-display="true" :per-page="$perPage" :show-options="$show" :order="$order" ...>`, (6) Filter Panel Modular: `<x-custom.table.filter-panel :filterFields="$this->filterFields()" ...>`, (7) Centered Status Badge: `<x-custom.badge.live-status status="..." label="..." />`, (8) Empty State: `<x-custom.table.empty-state colspan="..." title="..." description="..." />`, dan (9) Canonical Custom Table Pagination: `<x-custom.table.pagination :paginator="$records" />`. Pada backend Livewire, tabel WAJIB menggunakan trait `WithCustomPagination` dan `WithTableFilter` serta WAJIB mengimplementasikan method `public function search()` yang mengembalikan Query Builder (bukan paginator) agar method `updatedSelected()` dan paginasi `WithCustomPagination` berjalan lancar tanpa `BadMethodCallException`. Lihat @.agents/rules/30-components/standard-table-and-grid-template.md.
- **Mandatory Executive Header Action Tools, More Button & Mobile Icon-Only Tooltip Standard**: Pada sisi kanan `<x-custom.table.executive-header>` (`<!-- Sisi Kanan: Action Tools (Slot) -->`), tampilkan maksimal 1–2 tombol aksi utama di `<x-slot:actions>` menggunakan `<x-custom.table.header-action-button>` dan kelompokkan seluruh aksi sekunder (Import, Riwayat, Export, Buka/Tutup Semua, dsb.) ke dalam **More Button** (`ni-more-v`) melalui `<x-slot:moreActions>` + `<x-custom.table.header-more-item>` (dengan anti-clipping `z-index: 1050` / `data-bs-display="static"` / `z-index: 1065` dan 5 Quad-Ancestor Dark Mode). Pada tampilan mobile (`< 576px`), tombol aksi header WAJIB tampil **hanya ikon (icon-only)** dengan **tooltip** aktif (`data-bs-toggle="tooltip"`, `data-bs-placement="bottom"`, `title`, `aria-label`). Lihat @.agents/rules/30-components/executive-header-actions.md.
- **Mandatory Canonical Custom Table Pagination System Standard**: Setiap AI Agent yang membuat, memperbaiki, atau mengembangkan halaman admin yang memiliki tabel dengan pagination WAJIB menggunakan Custom Table Pagination System SIDAK via `<x-custom.table.pagination :paginator="$records" />` atau canonical custom view `layouts.pagination-custom`. DILARANG KERAS: (1) Menggunakan `$paginator->links()` tanpa argumen view atau memanggil template Tailwind default yang menghasilkan SVG raksasa di UI Bootstrap DashLite, (2) Membuat markup HTML pagination manual atau tombol navigasi sendiri per halaman, (3) Membuat selector jumlah data per-page independen yang inkonsisten antar modul, (4) Menghapus informasi rentang data paginator, (5) Menambahkan inline background statis terang (`bg-white`, `bg-light-alt`) pada wrapper pagination tanpa penanganan quad-ancestor dark mode. KEWAJIBAN: (1) Gunakan komponen `<x-custom.table.pagination :paginator="$records" />`, (2) Gunakan trait `WithCustomPagination` dengan pilihan `$show = [10, 25, 50, 100, 250]`, (3) Dukung penuh Blue Super App Theme, Emerald Theme, Light Mode, dan Dark Mode secara otomatis, (4) Pastikan layout mobile responsif compact (touch target >= 44x44px) tanpa horizontal overflow. Lihat panduan lengkap di `docs/standards/custom-table-pagination.md`.
- **Mandatory Dynamic Sidebar Smart Navigation Standard**: Setiap AI Agent yang menambah, mengubah, atau merefaktor menu sidebar di `config/sidebar.php`, `SidebarService`, atau komponen sidebar WAJIB mematuhi standar **Smart Navigation Confirmation**. DILARANG KERAS: (1) Menghubungkan menu yang mengarah ke layout berbeda (`layouts.cctv-fullscreen`, `layouts.map`, `layouts.public`, landing page, atau URL eksternal) langsung dengan `wire:navigate` atau navigasi instan tanpa modal konfirmasi, (2) Memasang trigger konfirmasi modal pada menu parent / header accordion (`has-sub`, `.nk-menu-toggle`) yang hanya bertugas membuka/menutup submenu, (3) Melakukan hardcoded per-rute di file Blade tanpa melalui konfigurasi deklaratif `config/sidebar.php` atau `SmartNavigationService`. KEWAJIBAN: (1) Daftarkan metadata `navigation_confirm` pada rute cross-layout (`enabled`, `layout`, `layout_name`, `desc`, `allow_new_tab`, `allow_same_tab`), (2) Gunakan komponen terpusat `<x-custom.modal.navigation-confirmation />`, (3) Pastikan opsi "Buka di Tab Baru" selalu tersedia untuk mencegah admin kehilangan sesi atau formulir yang sedang diisi, (4) Jalankan validasi keamanan `isSafeDestination()` untuk mencegah Open Redirect. Lihat panduan lengkap di `.agents/rules/00-global/dynamic-sidebar-navigation.md` dan `docs/modules/smart-navigation-confirmation/`.
- **Hierarchical Region Cards Dashboard Standard for Master Wilayah**: Halaman Data Master Wilayah & Target Tagging RW (`/data/master/wilayah`) WAJIB menggunakan arsitektur **Hierarchical Region Cards** (`KOTA PEKANBARU` → `KECAMATAN` → `KELURAHAN` → `RW`). DILARANG mengembalikannya ke tabel datar konvensional. Setiap perubahan wajib mempertahankan: 6 Metric Cards summary deck, single SQL aggregation query tanpa N+1, auto-expanding search dengan text highlighting, kalkulasi target periode multi-hari proporsional terhadap hari kerja (`WorkingCalendarService::countWorkingDays()`), modal snapshot historis, proteksi hapus RW terhubung data survey/surveyor, serta kompatibilitas 5 Quad-Ancestor Dark Mode dan mobile responsive. Lihat `docs/modules/regional-tagging-target/hierarchical-cards-dashboard.md`.
- **Mandatory Select2 with Search Standard (All Modals, Forms & Filters)**: SETIAP elemen `<select>` pada seluruh halaman, filter, formulir, dan **WAJIB di dalam setiap Modal** HARUS menggunakan **Select2 dengan kotak pencarian aktif** (`data-search="on"`, `minimumResultsForSearch: 0`, `dropdownAutoWidth: false`, `width: '100%'`). DILARANG KERAS menggunakan native `<select>` polos maupun menonaktifkan search (`data-search="off"` / `minimumResultsForSearch: Infinity`) pada modal/form/filter. Di dalam Bootstrap Modal, WAJIB menyertakan `dropdownParent: $('#<idModal>')`, membungkus `<select>` dengan `<div wire:ignore wire:key="...">`, serta menggunakan auto-retry mount hingga `window.jQuery.fn.select2` tersedia. Dilarang menaruh `ms-2` pada `<input>` di dalam `.form-control-wrap` dan pastikan tinggi input teks sejajar dengan Select2 (`38px`). Lihat @.agents/rules/30-components/select2-standards.md.
- **Mandatory Bulk Action Scheduler Task V.1.0 & Cross-Page Selection (Gmail Model) Standard**: Setiap aksi massal (bulk action, bulk delete, bulk update, bulk sync, bulk export) pada seluruh tabel aplikasi WAJIB menggunakan arsitektur **Scheduler Task V.1.0** secara asinkron di latar belakang via `TrackedJob` (`app/Jobs/Tracked/*`) dan trait `WithJobProgress`, SERTA menerapkan **Cross-Page Selection (Gmail Exclusion Model)** dari `WithCustomPagination` + `WithBulkAction`. DILARANG KERAS: (1) mengeksekusi operasi massal secara sinkron di thread HTTP request Livewire, (2) memuat seluruh ID ke memory (`->pluck('id')->toArray()` atau `->get()`) di `selectAllMatchingRecords()` atau handler `ALL_MATCHING`, (3) memakai deferred `wire:model="selected"` (WAJIB `wire:model.live="selected"`), (4) melakukan hardcode `:selectAllMatching="false"` pada `<x-custom.table.selection-banner>`, atau (5) meng-override `updatedSelected()`/`updatedPaginators()` sehingga menghapus `$selectAllMatching` saat berpindah halaman (`?page=2..N`). WAJIB: (1) render `<x-custom.table.selection-banner :selected="$selected" :select-all-matching="$selectAllMatching" :excluded-ids="$excludedIds" :total="$data->total()" label="..." />` tanpa wrapper `@if(!empty($selected))`, (2) gunakan `$this->hasBulkSelection()` & `$this->effectiveSelectedCount()`, (3) teruskan `'excluded_ids'` ke setiap job/export `ALL_MATCHING` dan terapkan `whereNotIn`, (4) override `selectionPageName()` jika memakai custom paginator `pageName`, (5) panggil `$this->resetSelect()` sebelum `$this->resetPage()` saat filter berubah, (6) sertakan `<x-custom.job-progress-overlay />` dan catat log ke `scheduled_task_logs`. Lihat @.agents/rules/30-components/bulk-action-and-table-select2.md dan @.agents/rules/30-components/bulk-action-scheduler-task-standard.md.
- **Mandatory Unified Import Wizard Standard (Import Integrasi OPD Architecture)**: Setiap fitur import wizard di seluruh aplikasi (termasuk Excel/CSV, GeoJSON, atau format data lainnya) WAJIB mengikuti standar visual dan mekanisme Import Integrasi OPD menggunakan komponen reusable `<x-custom.import.wizard-shell>`, `<x-custom.import.stepper>` (mendukung N tahapan dinamis), `<x-custom.import.dropzone>`, dan `<x-custom.import.step-footer>` beserta aset CSS terkompilasi `resources/css/components/import-wizard.css`. Eksekusi impor skala besar (> 500 baris/feature) WAJIB dijalankan secara asinkron via Scheduler Task V.1.0 (`TrackedJob` + `WithJobProgress` + `<x-custom.job-progress-overlay />`), kompatibel penuh Dual-Theme (5 Quad-Ancestor Dark Mode Selectors), Select2 pencarian aktif, dan dilengkapi Livewire loading states yang aman. Lihat @.agents/rules/30-components/import-wizard-standard.md.
- **Mandatory Progressive App-Shell Shimmer, Lazy/Defer Loading & Query Budget Standard**: Setiap halaman dan komponen Livewire admin WAJIB menerapkan pola **App-Shell First** (`< 50ms`, `<= 5` query ringan saat initial mount) menggunakan trait `WithProgressiveDeferredLoad` (`$readyToLoad` + `wire:init="loadDataInit"`) atau `lazy` + `HasShimmerPlaceholder` (`placeholder()`) dengan komponen Dual-Theme `<x-custom.shimmer.*>` (mendukung Light Mode + 5 Quad-Ancestor Dark Mode Selectors, tanpa polling aktif sebelum `$readyToLoad`, dan modal tertutup = 0 query). Di lapisan backend/database, wajib menggunakan single-pass SQL conditional aggregation (`COUNT(*) FILTER`), menghindari `STRING_AGG(DISTINCT ...)` pada join besar, memakai predikat tanggal SARGable, menghapus double `COUNT(*)` sebelum `paginate()`, menerapkan eager loading/batch lookup bebas N+1, men-cache scan disk/hashing berat, serta mendeklarasikan seluruh property `WithTableFilter` secara eksplisit demi kepatuhan PHP 8.5. Lihat @.agents/rules/20-admin/progressive-shimmer-and-query-performance.md dan `docs/standards/07-Progressive-Shimmer-And-Admin-Performance-PRD.md`.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.
- **Database Password Safety in Testing**: Jangan pernah mengubah, menimpa, atau mereset password akun pengguna atau admin di database saat melakukan testing atau setup test fixtures. Selalu gunakan akun dummy terisolasi via factory (e.g. `User::factory()->create()`) dan bungkus test dengan `DatabaseTransactions` agar state database produksi/lokal tidak berubah.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== livewire/core rules ===

# Livewire

- Livewire allows you to build dynamic, reactive interfaces in PHP without writing JavaScript.
- You can use Alpine.js for client-side interactions instead of JavaScript frameworks.
- Keep state server-side so the UI reflects it. Validate and authorize in actions as you would in HTTP requests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

=== spatie/laravel-medialibrary/core rules ===

## Media Library

- `spatie/laravel-medialibrary` associates files with Eloquent models, with support for collections, conversions, and responsive images.
- Always activate the `medialibrary-development` skill when working with media uploads, conversions, collections, responsive images, or any code that uses the `HasMedia` interface or `InteractsWithMedia` trait.

</laravel-boost-guidelines>
