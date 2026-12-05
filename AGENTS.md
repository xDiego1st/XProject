<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost & xProject Governance Guidelines

## Foundational Context

This application (**xProject / ProjectStarter v2.1**) is a Laravel 13 + Livewire 4 application running on PHP 8.5. Always use APIs matching the installed major version of each package — never assume versions. Confirm installed versions first via `composer show --direct` / `composer show <vendor/package>` and `package.json`.

## Skills Activation

This project has domain-specific skills in `.agents/skills/**`. You MUST activate the relevant skill whenever working in that domain—don't wait until stuck.

## Non-Negotiable UI/UX Engineering Baseline (MANDATORY FOR ALL PRDs & TASKS)

> **GOVERNANCE RULE (ZERO EXCEPTIONS):** **PRD mendefinisikan kebutuhan bisnis. Global project rules mendefinisikan standar implementasi. Keduanya WAJIB dipenuhi secara otomatis meskipun PRD tidak menyebutkannya.**
> Berlaku untuk: membuat/merevisi PRD, menyusun implementation plan, mengimplementasikan PRD, membuat halaman/modal/form/CRUD/filter/dashboard baru, bugfix, refactoring, dan UI enhancement.

1. **RULE 1 — SweetAlert2 for ALL Confirmations** (`@.agents/rules/30-components/sweetalert-dialogs.md`):
   - **WAJIB** menggunakan SweetAlert2 (`v9.17.2` in `bundle.js`) melalui mekanisme reusable kanonis: `$confirmAction($wire, 'method', arg, message, isDanger)` / `$confirmBulkAction($wire, message)` untuk aksi client-side 0ms, atau `WithSweetAlert::alertEvent(...)` / `confirmWithPassword(...)` saat butuh pra-validasi server.
   - **WAJIB** pada: delete, **bulk action (`bulkButton`)**, remove, cancel, approve/reject (tanpa form input tambahan), reset, restore, revoke, perubahan status berkonsekuensi tinggi, tindakan destruktif, dan meninggalkan perubahan belum disimpan.
   - **DILARANG KERAS**: `window.confirm()`, `wire:confirm`, `wire:confirm.prompt`, `window.alert()`, `onclick="return confirm"`, maupun modal konfirmasi Yes/No custom yang menduplikasi SweetAlert (`<x-confirmation-modal>`, `<x-ui.modal.confirm>`, `<x-shared.modals.confirmation>`). Pengecualian teknis yang sah hanya untuk modal ber-input/multi-pilihan terstruktur (`<x-custom.modal.navigation-confirmation />`, OTP 6-digit, Sudo password, atau modal review dengan catatan — tanpa menumpuk `wire:confirm` di dalamnya).
   - **Desain & Perilaku**: Valid icons hanya `'warning' | 'error' | 'success' | 'info' | 'question'` (**DILARANG** `'danger'`). Gunakan `reverseButtons: true` (Cancel kiri, Primary/Danger kanan), dukungan 5 Quad-Ancestor Dark Mode (`.swal2-title` `#f1f5f9`, tombol cancel ramah dark mode, bukan `.btn-light`), proteksi double-submit, `onClose` + `purgeOrphanedBackdrops()`, dan singleton listener (`window.__swalConfirmListenersInstalled`) agar tidak muncul 2 dialog bertumpuk.

2. **RULE 2 — ToastMagic for ALL Success & Operational Notifications** (`@.agents/rules/30-components/toastmagic-notifications.md`):
   - Setiap notifikasi keberhasilan (simpan, ubah, hapus, impor, ekspor, konfigurasi, perubahan status, proses selesai) **WAJIB** memakai **ToastMagic** (`devrabiul/laravel-toaster-magic` `v2.6.0`), hanya setelah backend benar-benar mengonfirmasi sukses.
   - **Livewire (tanpa redirect)**: Gunakan `App\Traits\WithSweetAlert` -> `$this->alertMessageSuccess($title, $text)` / `alertMessageError` / `alertMessageWarning` / `alertMessageInfo` (atau `$this->dispatch('toastMagic', status: 'success', title: '...', message: '...', options: ['showCloseBtn' => true])`). **JANGAN** pakai `WithCustomTraits::alertMessage()` (itu memicu modal `swal:alert`).
   - **Controller / Livewire Redirect (`navigate: true`)**: Antrekan via `Devrabiul\ToastMagic\Facades\ToastMagic::success($title, $desc)` sebelum redirect agar body swap `wire:navigate` tidak menghapus toast.
   - **JavaScript / Alpine**: Panggil singleton huruf kecil `window.toastMagic.success(title, desc)` / `.error(...)` / `.warning(...)` / `.info(...)`. **DILARANG** `window.ToastMagic.show(...)` (huruf besar adalah constructor -> `TypeError`).
   - **DILARANG KERAS**: Event mati tanpa listener (`$this->dispatch('sweet-alert', ...)`, `'toast'`, `'alert'`, `'swal:alertto'`), `NioApp.Toast`, `Swal.mixin({ toast: true })`, `window.alert()`, atau mengganti validasi field `@error` dengan toast semata. Pastikan layout memuat `ToastMagic::styles()` + `CspNonceService::renderWithNonce(ToastMagic::scripts())` dan dukung 5 Quad-Ancestor Dark Mode + lokalisasi ID/EN.

3. **RULE 3 — Searchable Select2 with Working Clear (`X`) Button for ALL `<select>` Elements** (`@.agents/rules/30-components/select2-standards.md`):
   - **SETIAP** `<select>` pada form, filter tabel (`'type' => 'select2'` pada `filterFields()` — **BUKAN** `'select'`), modal, halaman pengaturan, dan form dinamis **WAJIB** memakai komponen kanonis `<x-custom.forms.select2>` (`data-search="on"`, `minimumResultsForSearch: 0`, `dropdownAutoWidth: false`, `width: '100%'`, tinggi seragam `38px`, `dropdownParent` di modal, terbungkus `wire:ignore` + `wire:key`, auto-retry jQuery/Select2). Dilarang membuat native `<select>` polos atau script Select2 ad-hoc per halaman.
   - **Tombol Clear (`X` / `allowClear`) WAJIB Berfungsi Nyata**:
     1. Sertakan `allowClear: true` **DAN** string `placeholder` non-kosong (mencegah `TypeError: placeholder.id` pada Select2 v4.0.x).
     2. Single select wajib memiliki `<option value=""></option>` kosong sebagai child pertama (jangan duplikasi `['value' => '', 'label' => '...']` di `:data`).
     3. Cegah dropdown terbuka otomatis saat `X` diklik (`select2:unselecting`/`select2:clearing` -> `select2:opening` `e.preventDefault()`).
     4. CSS hitbox `.select2-selection__clear` (`right: 32px; z-index: 3`) tidak boleh tertimpa `.select2-selection__arrow` (`right: 6px; width: 24px`) dan `.select2-selection__rendered` wajib `width: 100%; padding-right: 48px`.
     5. Saat `X` diklik, saat `resetFilter()`, atau saat `$this->reset()`: nilai native `<select>`, visual Select2, properti Livewire, state Alpine, dan dependent child select **WAJIB** tersinkron bersih tanpa stale value (`$wire.set` + `select2:sync-values` / `$wire.$watch`).
     6. **DILARANG** memanggil global `reinitSelect2` yang menghancurkan seluruh `.js-select2` di halaman; gunakan `reinitselect2` / `select2:sync-values` / `refreshDynamicSelectbox2`.
   - **Pengecualian Teknis Terdokumentasi (Hanya 2)**: (a) Dropdown Bulk Action ringkas `.bulk-select-wrap` (`data-search="off"`, `minimumResultsForSearch: Infinity`, `allowClear: false`, `dropdownAutoWidth: false` per `bulk-action-and-table-select2.md`), (b) Compact `perPage` pada `<x-custom.table.pagination>`.

4. **RULE 4 — Standard Modal Lifecycle & Design** (`@.agents/rules/20-admin/modal-design-admin.md`, `modal-mobile-standards.md`, `livewire-ui-rules.md`):
   - Modal form/detail yang tidak butuh komputasi server sebelum tampil **WAJIB** dibuka client-side (`0ms`, `data-bs-toggle="modal"` atau Alpine `openModal(...)`) dan ditutup setelah backend sukses via `$this->dispatch('close-...-modal')`. Jangan gunakan `wire:click="openCreateModal"` / `wire:click="closeModal"` hanya untuk toggle visibilitas. Jangan tutup modal sebelum validasi server lulus. Pastikan Dual-Theme (tanpa inline `#ffffff`/`#f8fafc`), keyboard ESC/focus management, dan `dropdownParent` untuk Select2 di dalam modal.

5. **RULE 5 — Check Reusable Components First**:
   - Sebelum menulis markup UI baru, **WAJIB** periksa Reusable Component Registry di `@docs/standards/09-Mandatory-UI-UX-And-PRD-Governance-Standard.md` dan `resources/views/components/custom/`. Dilarang menduplikasi komponen yang sudah ada.

## Mandatory 7-Gate PRD Execution & Compliance Protocol

Setiap kali menerima PRD atau tugas fitur/UI baru, agent **WAJIB** menjalankan seluruh 7 gerbang berikut tanpa diminta ulang:
- **Gate 1 — Read Project Rules**: Baca `AGENTS.md`, `@.agents/rules/index.md`, dan seluruh domain rules `.agents/rules/**` yang relevan dengan area kerja.
- **Gate 2 — Inspect Existing Components**: Periksa komponen eksisting (SweetAlert, ToastMagic, `<x-custom.forms.select2>`, modal, `<x-custom.table.*>`, `<x-custom.tabs.*>`, `<x-custom.badge.live-status>`, `<x-custom.shimmer.*>`, JS modules).
- **Gate 3 — Map PRD to UI/UX Standards**: Petakan setiap kebutuhan PRD ke standar wajib (`| PRD Requirement | Mandatory Standard | Existing Implementation |`).
- **Gate 4 — Implementation Plan**: Rencana implementasi WAJIB mencantumkan rule files yang dibaca, komponen existing yang dipakai ulang, standar UI/UX relevan, file diubah, risiko integrasi, dan rencana pengujian.
- **Gate 5 — Compliant Implementation**: Implementasikan sesuai seluruh global rules, strict CSP (`@nonce`, zero inline `onclick`/`onchange`), dan Dual-Theme.
- **Gate 6 — UI/UX Compliance Validation**: Verifikasi sebelum klaim selesai: 0 `window.confirm`/`wire:confirm`/`alert`, SweetAlert pada semua konfirmasi & bulk action, ToastMagic pada semua operasi sukses (0 `sweet-alert`/`toast` dead dispatch), 0 native `<select>` baru, semua Select2 searchable + tombol `X` bekerja & reset sinkron, modal standar, 0 duplicate event listener, 0 duplikasi komponen, Light & 5 Quad-Ancestor Dark Mode bersih.
- **Gate 7 — Final Compliance Report (WAJIB dalam respon akhir)**:
  Laporkan tabel status `| Standard | Compliance (PASS/FAIL/N/A) | Evidence |` untuk: `SweetAlert`, `ToastMagic`, `Select2 Search`, `Select2 Clear (X)`, `Modal Standard`, `Reusable Components`, `Dual-Theme & Loading States`. **Jika ada `FAIL`, pekerjaan BELUM selesai; jika `N/A`, jelaskan alasannya.**

## Core Architecture & Platform Conventions

- Follow sibling file conventions, descriptive method/variable names, and check reusable components before writing new ones.
- **Account Credentials & Password Protection (Strict & Testing)**: DILARANG KERAS mengubah, menimpa, atau mereset password akun pengguna/admin eksisting di database, seeders, factories, test fixtures, maupun kode aplikasi tanpa instruksi eksplisit. Semua test wajib memakai `DatabaseTransactions`/`RefreshDatabase` dan akun dummy terisolasi via `User::factory()->create()`.
- **Frontend Code Organization & Strict CSP** (`@.agents/rules/00-global/frontend-code-organization.md`): Blade hanya untuk presentasi, komponen, Livewire, dan interaksi Alpine ringan. JS substansial wajib di `resources/js/` (ES modules), CSS di `resources/css/` via Vite. Setiap `<script>` wajib `@nonce`; dilarang atribut event HTML inline (`onclick`, `onchange`, `onsubmit`).
- **Status Badges & Anti-Invisible Cascade Contrast** (`@.agents/rules/30-components/badges-and-steppers.md`): Gunakan `<x-custom.badge.live-status>` atau `d-inline-flex align-items-center gap-2` + `.align-self-center` pada `.dot`. Karena `vendor.css` dimuat SETELAH `app.css` (`.badge { --bs-badge-color: #fff }`), badge lunak kustom wajib pakai compound selector `.badge.<custom>` + `--bs-badge-color` + `color`/`background-color` `!important` untuk Light Mode & 5 Quad-Ancestor Dark Mode.
- **Livewire Loading States & Anti-Premature Protection** (`@.agents/rules/30-components/livewire-loading-states.md`): Setiap tombol aksi server (`wire:click`, `type="submit"`) WAJIB punya `wire:loading`, `wire:loading.remove`, `wire:loading.attr="disabled"` dengan **`wire:target="<method>"` spesifik** dan `style="display: none;"`. **DILARANG** memasang `.d-flex`, `.d-inline-flex`, `.d-block`, `.d-inline-block` langsung pada elemen ber-`wire:loading` / `wire:loading.remove`.
- **Dual-Theme (Light & 5 Quad-Ancestor Dark Mode)** (`@.agents/rules/20-admin/dark-mode-standard.md`): Dilarang inline background terang statis (`#ffffff`, `#f8fafc`, gradient pastel) tanpa dark mode. Setiap CSS dark mode WAJIB memakai 5 selector: `.dark-mode`, `[data-theme="dark"]`, `[data-bs-theme="dark"]`, `html.dark-mode`, `body.dark-mode`. Verifikasi card, tabel, `thead`, badge, Select2, SweetAlert, ToastMagic, dan modal di kedua tema.
- **Scrollable Tabs & Tab-Switch Loading** (`@.agents/rules/30-components/responsive-tabs.md`): Semua tab horizontal WAJIB memakai `<x-custom.tabs.scrollable-nav>` + `<x-custom.tabs.tab-pill>` di dalam Card dual-theme (`app-tabs-card`), `flex-nowrap`, tombol Prev/Next, dan spinner per-tab + overlay konten (tanpa `.d-flex` pada `wire:loading`). Dilarang tab legacy (`nav-tabs`, `nav-pills`, `.sec-nav-pills`, `.qm-tab-btn`, dll.).
- **Modular Table Components & Backend Contract** (`@.agents/rules/30-components/standard-table-and-grid-template.md`): Wajib pakai `<x-custom.table.executive-header>`, `<x-custom.cards.metric-card>`, `<x-custom.table.card>`, `<x-custom.table.toolbar>`, `<x-custom.table.filter-panel :filterFields="$this->filterFields()">` (JANGAN `:component="$this"`!), `<x-custom.badge.live-status>`, `<x-custom.table.empty-state>`, `<x-custom.table.pagination :paginator="$records" />`. Backend wajib memakai `WithCustomPagination` + `WithTableFilter` + `public function search()` yang mengembalikan Query Builder.
- **Executive Header Actions & Mobile Icon-Only Tooltips** (`@.agents/rules/30-components/executive-header-actions.md`): Maksimal 1–2 tombol aksi utama di `<x-slot:actions>` (`<x-custom.table.header-action-button>`), seluruh aksi sekunder masuk `<x-slot:moreActions>` (`ni-more-v` + `<x-custom.table.header-more-item>`, `data-bs-display="static"`, `z-index: 1065`). Mobile `< 576px` wajib icon-only dengan tooltip aktif.
- **Canonical Table Pagination** (`docs/standards/custom-table-pagination.md`): WAJIB `<x-custom.table.pagination :paginator="$records" />` (`layouts.pagination-custom`) + `$show = [10, 25, 50, 100, 250]`. Dilarang `$paginator->links()` polos atau markup pagination manual.
- **Dynamic Sidebar Smart Navigation** (`@.agents/rules/00-global/dynamic-sidebar-navigation.md`): Rute cross-layout/eksternal wajib memakai metadata `navigation_confirm` di `config/sidebar.php` + `<x-custom.modal.navigation-confirmation />` + `SmartNavigationService::isSafeDestination()`, tanpa memasang konfirmasi pada parent accordion.
- **Hierarchical Region Cards (Master Wilayah)**: Jika modul `/data/master/wilayah` hadir, pertahankan arsitektur Hierarchical Region Cards (`KOTA -> KECAMATAN -> KELURAHAN -> RW`), single SQL aggregation, `WorkingCalendarService::countWorkingDays()`, dan proteksi hapus RW terhubung.
- **Bulk Action Scheduler Task V.1.0 & Cross-Page Selection (Gmail Model)** (`@.agents/rules/30-components/bulk-action-and-table-select2.md`, `bulk-action-scheduler-task-standard.md`): Semua aksi massal WAJIB dikonfirmasi SweetAlert (`$confirmBulkAction`) dan berjalan asinkron via `TrackedJob` + `WithJobProgress` + `<x-custom.job-progress-overlay />` + log `scheduled_task_logs`. WAJIB `wire:model.live="selected"`, render `<x-custom.table.selection-banner :selected="$selected" :select-all-matching="$selectAllMatching" :excluded-ids="$excludedIds" :total="$data->total()" />` tanpa `@if(!empty($selected))`, gunakan `$this->hasBulkSelection()` / `effectiveSelectedCount()`, kirim `'excluded_ids'` (`whereNotIn`), panggil `$this->resetSelect()` sebelum `$this->resetPage()`, dan DILARANG `->pluck('id')->toArray()` pada `ALL_MATCHING`.
- **Unified Import Wizard** (`@.agents/rules/30-components/import-wizard-standard.md`): Gunakan `<x-custom.import.{wizard-shell,stepper,dropzone,step-footer}>` + `import-wizard.css`, asinkron via `TrackedJob` untuk >500 baris.
- **Progressive App-Shell Shimmer & Query Budget** (`@.agents/rules/20-admin/progressive-shimmer-and-query-performance.md`): Initial mount admin `< 50ms`, `<= 5` query ringan memakai `WithProgressiveDeferredLoad` (`$readyToLoad` + `wire:init="loadDataInit"`) atau `lazy` + `HasShimmerPlaceholder` + `<x-custom.shimmer.*>`. Zero polling sebelum `$readyToLoad`, modal tertutup = 0 query, single-pass SQL aggregation, predikat tanggal SARGable, 0 double `COUNT(*)`, 0 N+1, dan deklarasi eksplisit semua properti `WithTableFilter` (PHP 8.5).

## Verification, Structure, Bundling & Docs

- Prefer unit/feature tests over ad-hoc verification scripts or tinker.
- Stick to existing directory structure (`app/Platform/`, `app/Extensions/`, `app/Modules/`); do not add dependencies without approval.
- Run `npm run build` (or ask user to run `npm run dev`) if frontend assets don't reflect changes.
- Only create documentation files when explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Prefer Laravel Boost MCP tools (`database-query`, `database-schema`, `get-absolute-url`, `browser-logs`, `search-docs`) over manual shell/tinker alternatives.
- Use `search-docs` with topic queries and `packages` scoping before changes relying on version-specific Laravel ecosystem APIs.

## Project Rules (MANDATORY DISCOVERY)

- This project maintains committed, area-grouped rules in **`.agents/rules/`** (NOT `.ai/rules`). Before entering plan mode or creating/editing any file, you **MUST** open `@.agents/rules/index.md` and `@docs/standards/09-Mandatory-UI-UX-And-PRD-Governance-Standard.md`, read every rule file covering the path(s)/domain(s) in scope, and search `.agents/rules` (`grep -rin 'keyword' .agents/rules`) for cross-cutting rules. Never skip this step.

## Artisan & Tinker

- Use `php artisan list` / `route:list` / `config:show` directly. Never run destructive DB commands (`migrate:fresh`, `db:wipe`, `migrate:reset`). For tinker, always use single quotes around `--execute '...'`.

=== php rules ===

# PHP

- Always use curly braces `{}` for control structures, even single-line bodies.
- Use PHP 8 constructor property promotion; avoid empty zero-parameter `__construct()`.
- Declare explicit parameter types, return types, TitleCase Enum keys, and PHPDoc array shapes (prefer PHPDoc over inline comments).

=== deployments rules ===

# Deployment

- Laravel Cloud is supported for production deployment; never deploy, commit, or push without explicit user instruction.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior/logic changes (skip for pure copy/styling/layout/docs changes), run affected tests, and read `testing-best-practices` skill first.
- **Database Password Safety in Testing**: Never modify, overwrite, or reset existing user/admin passwords in DB; always isolate with `User::factory()->create()` and `DatabaseTransactions` / `RefreshDatabase`.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:* --no-interaction` (including factories/seeders for new models), Eloquent API Resources for APIs, named `route()` for URLs, and factories + `fake()` in tests.

=== livewire/core rules ===

# Livewire

- Use Livewire for server state, validation, and explicit backend authorization (`Gate::authorize(...)`); use Alpine.js for instant client-side UI state.

=== pint/core rules ===

# Laravel Pint Code Formatter

- Run `vendor/bin/pint --dirty --format agent` after modifying any PHP files (never `--test` alone when fixing).

=== phpunit/core rules ===

# PHPUnit

- Use PHPUnit (`php artisan make:test --phpunit {Name}`) and run targeted tests with `php artisan test --compact`.

=== spatie/laravel-medialibrary/core rules ===

## Media Library

- Always activate the `medialibrary-development` skill when working with `HasMedia`, `InteractsWithMedia`, media collections, conversions, or responsive images.

</laravel-boost-guidelines>
