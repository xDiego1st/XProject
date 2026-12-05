# Mandatory UI/UX Engineering Standards, Reusable Component Registry & 7-Gate PRD Compliance Protocol

> **Dokumen Standar:** `09-Mandatory-UI-UX-And-PRD-Governance-Standard` | **Status:** **MANDATORY / NON-NEGOTIABLE**  
> **Target:** Seluruh AI Coding Agent (Antigravity, Codex, Claude Code, Cursor, GitHub Copilot) & Developer **xProject (`ProjectStarter v2.1`)**  
> **Single Source of Truth (SSOT):** [`AGENTS.md`](../../AGENTS.md) | [`.agents/rules/index.md`](../../.agents/rules/index.md) | [Laporan Audit Forensik](../audit/ui-ux-standards-and-agent-governance-audit.md)

---

## 1. Prinsip Tata Kelola & Prioritas Aturan (Governance Principle)

> **HUKUM MUTLAK PENGEMBANGAN xPROJECT:**  
> **PRD mendefinisikan kebutuhan bisnis. Global project rules mendefinisikan standar implementasi. Keduanya WAJIB dipenuhi secara otomatis — meskipun PRD tidak menyebutkannya secara eksplisit.**

Standar dalam dokumen ini berlaku **otomatis dan wajib** untuk seluruh aktivitas berikut:
1. Membuat PRD baru (*PRD Authoring*).
2. Merevisi PRD (*PRD Revision*).
3. Menyusun *Implementation Plan*.
4. Mengimplementasikan PRD.
5. Membuat halaman baru (Admin, Platform, Extension, Module).
6. Membuat atau memodifikasi modal.
7. Membuat atau memodifikasi formulir (*Form / Studio*).
8. Membuat fitur CRUD dan daftar data (*Index / Detail*).
9. Membuat filter tabel dan pencarian.
10. Membuat dashboard, kartu metrik, dan analitik.
11. Memperbaiki bug (*Bugfix*).
12. Melakukan *refactoring*.
13. Melakukan peningkatan antarmuka (*UI/UX Enhancement*).

---

## 2. Standar Wajib UI/UX Non-Negotiable (Rules 1–6)

### RULE 1 — SweetAlert2 untuk SELURUH Konfirmasi Pengguna
- **Referensi Detail:** [`.agents/rules/30-components/sweetalert-dialogs.md`](../../.agents/rules/30-components/sweetalert-dialogs.md)
- **Runtime Aktual:** SweetAlert2 `v9.17.2` (dibundel via `public/assets/js/bundle.js` pada `layouts/base.blade.php`).
- **Wajib Diterapkan Pada:** Delete data, **Bulk Action (`bulkButton`)**, remove item, cancel operation/campaign/job, approve/reject tanpa input tambahan, submit aksi penting/irreversible, reset konfigurasi/workflow/password/2FA, restore backup/item, revoke token/sesi/scope, perubahan status berkonsekuensi penting, tindakan destruktif, logout (jika butuh konfirmasi), dan meninggalkan form dengan perubahan belum disimpan (*unsaved changes*).
- **Dilarang Keras:** `window.confirm()`, `confirm(...)`, `wire:confirm`, `wire:confirm.prompt`, `window.alert()`, `onclick="return confirm(...)"`, maupun modal konfirmasi Yes/No custom yang menduplikasi SweetAlert (`<x-confirmation-modal>`, `<x-ui.modal.confirm>`, `<x-shared.modals.confirmation>`).
- **Pengecualian Teknis yang Sah (Modal Terstruktur):** `<x-custom.modal.navigation-confirmation />` (Smart Navigation 3 pilihan), modal verifikasi OTP 6-digit (`ModalSecurityOtp`), modal Sudo password re-auth, dan modal review yang membutuhkan input teks/catatan wajib (tanpa menumpuk `wire:confirm` di tombol submit-nya).
- **Pola Kanonis Reusable:**
  - Client-side zero-roundtrip: `@click.prevent="$confirmAction($wire, 'methodName', arg, 'Pesan jelas...', true)"` dan `@click.prevent="$confirmBulkAction($wire, 'Pesan jelas...')"` (CSP-safe Alpine magic).
  - Server pre-validated: `$this->confirm(...)` atau `$this->confirmWithPassword(...)` dari `App\Traits\WithSweetAlert`.
- **Standar Desain & Perilaku:**
  - Valid icon `v9.17.2` hanya `'warning' | 'error' | 'success' | 'info' | 'question'` (**DILARANG** `'danger'`).
  - Hierarki tombol `reverseButtons: true` (Cancel kiri, Primary/Danger kanan), `buttonsStyling: false`, tombol cancel ramah Dark Mode (bukan `.btn-light`).
  - 5 Quad-Ancestor Dark Mode wajib (`.swal2-popup` `#141c26`, `.swal2-title` `#f1f5f9 !important`, `.swal2-content` `#cbd5e1 !important`).
  - Aksi tidak berjalan sebelum `isConfirmed === true`, Cancel membatalkan penuh tanpa merusak state, cegah double request (`wire:loading.attr="disabled"` / `showLoaderOnConfirm`), hook `onClose` + `purgeOrphanedBackdrops()`, dan guard singleton listener (`window.__swalConfirmListenersInstalled`) agar dialog tidak pernah muncul ganda.

---

### RULE 2 — ToastMagic untuk SELURUH Notifikasi Keberhasilan & Operasional
- **Referensi Detail:** [`.agents/rules/30-components/toastmagic-notifications.md`](../../.agents/rules/30-components/toastmagic-notifications.md)
- **Runtime Aktual:** `devrabiul/laravel-toaster-magic` `v2.6.0` (`config/laravel-toaster-magic.php`).
- **Tipe Didukung:** `success`, `error`, `warning`, `info`.
- **Matriks Penggunaan:**
  - **Keberhasilan operasi** (simpan, update, hapus, impor, ekspor, konfigurasi, status berubah, proses selesai) -> **WAJIB ToastMagic (`success`)**, dipicu hanya setelah operasi backend benar-benar sukses.
  - **Error / Warning / Info operasional** -> **ToastMagic (`error` / `warning` / `info`)**.
  - **Validasi field form** -> **Inline `@error('field')` + `.is-invalid`** (jangan mengganti validasi field dengan toast semata).
  - **Konfirmasi tindakan** -> **SweetAlert2**, BUKAN ToastMagic.
- **Pola Kanonis Reusable:**
  1. **Livewire (tanpa redirect):** `use App\Traits\WithSweetAlert;` -> `$this->alertMessageSuccess($title, $msg)` / `alertMessageError` / `alertMessageWarning` / `alertMessageInfo` (memancarkan event `toastMagic`). **DILARANG** `WithCustomTraits::alertMessage()` (memicu modal `swal:alert`).
  2. **HTTP Controller / Livewire Redirect (`navigate: true`):** `Devrabiul\ToastMagic\Facades\ToastMagic::success($title, $desc)` sebelum redirect agar body swap `wire:navigate` tidak memotong animasi toast.
  3. **Client-Side JS / Alpine:** Singleton huruf kecil `window.toastMagic.success(title, desc)` / `.error(...)` / `.warning(...)` / `.info(...)`. **DILARANG** `window.ToastMagic.show(...)` (constructor huruf kapital -> `TypeError`).
- **Dilarang Keras:** Dead events tanpa listener (`sweet-alert`, `toast`, `alert`, `swal:alertto`), `NioApp.Toast`, `toastr`, `Swal.mixin({ toast: true })`, `window.alert()`, notifikasi sukses palsu sebelum backend selesai, dan session flash yang tidak dibaca view.
- **Dual-Theme & Layout:** Layout aktif wajib memuat `{!! ToastMagic::styles() !!}` & `{!! CspNonceService::renderWithNonce(ToastMagic::scripts()) !!}`, dengan override 5 Quad-Ancestor Dark Mode untuk `.toast-item` agar tidak bocor putih.

---

### RULE 3 — Searchable Select2 + Tombol Clear (`X`) Berfungsi untuk SEMUA `<select>`
- **Referensi Detail:** [`.agents/rules/30-components/select2-standards.md`](../../.agents/rules/30-components/select2-standards.md)
- **Runtime Aktual:** Select2 `v4.0.x` + jQuery `v3.7.0` (`public/assets/js/bundle.js`) + `<x-custom.forms.select2>` (`resources/js/components/select2-field.js`).
- **Aturan Wajib:**
  - Seluruh `<select>` pada form, modal, pengaturan, form dinamis, dan **filter tabel (`'type' => 'select2'` pada `filterFields()` dengan prop `:filterFields="$this->filterFields()"`)** WAJIB menggunakan `<x-custom.forms.select2>` dengan search aktif (`data-search="on"`, `minimumResultsForSearch: 0`, `dropdownAutoWidth: false`, `width: '100%'`, tinggi seragam `38px`, `dropdownParent` di modal, terbungkus `wire:ignore` + `wire:key`).
  - **Dilarang Keras:** Native `<select>` polos (`form-select`), `'type' => 'select'` di `filterFields()`, `:component="$this"` pada `<x-custom.table.filter-panel>`, mematikan search (`minimumResultsForSearch: Infinity` / `data-search="off"`) di luar pengecualian resmi, `dropdownAutoWidth: true`, script Select2 ad-hoc berulang per halaman, dan dispatch global destruktif `reinitSelect2`.
- **Kontrak Wajib Tombol Clear (`X` / `allowClear`):**
  1. `allowClear: true` **WAJIB** disertai `placeholder` string non-kosong (menghindari `TypeError: Cannot read properties of undefined (reading 'id')`).
  2. Single `<select>` WAJIB memiliki `<option value=""></option>` (teks kosong) sebagai child pertama (jangan gandakan `['value' => '', 'label' => '...']` pada `:data`).
  3. Cegah dropdown terbuka otomatis saat `X` diklik (`select2:unselecting`/`select2:clearing` -> `select2:opening` `e.preventDefault()`).
  4. CSS hitbox `.select2-selection__clear` (`right: 32px; z-index: 3`) harus bebas dari tumpukan `.select2-selection__arrow` (`right: 6px; width: 24px`) dan `.select2-selection__rendered` wajib `width: 100%; padding-right: 48px`.
  5. Klik `X`, klik `Reset Filter`, `$this->reset()`, maupun pergantian data edit modal WAJIB menyinkronkan native `<select>`, visual Select2 (kembali ke placeholder), properti Livewire, state Alpine, validasi, dan dependent/cascading child select (`$wire.set` + `select2:sync-values` / `refreshDynamicSelectbox2`).
  6. Multiple select harus memungkinkan hapus satuan (chip `×`) maupun hapus seluruh pilihan sesuai konfigurasi, dengan dukungan 5 Quad-Ancestor Dark Mode pada chip.
- **Pengecualian Teknis Terdokumentasi (Hanya 2):**
  1. Dropdown Bulk Action ringkas `.bulk-select-wrap` (`data-search="off"`, `minimumResultsForSearch: Infinity`, `allowClear: false`, `dropdownAutoWidth: false`).
  2. Selector `perPage` ringkas di dalam `<x-custom.table.pagination>`.

---

### RULE 4, 5 & 6 — Modal Standar, Component Reuse, Dual-Theme & Strict CSP
- **Modal Standar:** Buka modal form/detail 0ms client-side (`data-bs-toggle="modal"` / Alpine) bila tidak butuh pra-komputasi server; tutup dari server (`$this->dispatch('close-...-modal')`) hanya setelah validasi & persistensi sukses; jaga modal tetap terbuka saat validasi gagal; wajib `dropdownParent` untuk Select2 di dalam modal; dilarang `style="background: #ffffff"` / `#f8fafc` statis; ikuti struktur sticky header/scrollable body/sticky footer & 5 Quad-Ancestor Dark Mode.
- **Component Reuse First:** Cek Section 3 di bawah sebelum menulis markup UI baru.
- **Strict CSP & Loading Safety:** Setiap `<script>` wajib `@nonce`, 0 atribut event inline (`onclick`/`onchange`/`onsubmit`), setiap tombol aksi Livewire wajib punya `wire:target="..."` + `wire:loading.attr="disabled"` + `wire:loading style="display: none;"` (tanpa `.d-flex`/`.d-inline-flex` langsung pada elemen `wire:loading`), dan halaman admin memakai `WithProgressiveDeferredLoad` (`< 50ms`, `<= 5` query initial shell) + `<x-custom.shimmer.*>`.

---

## 3. Reusable Component & UI Trait Registry (98 Blade Components + 30 UI Traits)

> **GATE 2 MANDATE:** Periksa tabel di bawah ini **SEBELUM** membuat komponen atau markup UI baru. Prioritaskan komponen berstatus **Canonical (WAJIB PAKAI)**.

### 3.1 Form, Input & Select2 Components (`19` Blade Components)

| Component | Implementation | Usage | Status | Recommendation |
| :--- | :--- | :---: | :--- | :--- |
| `<x-custom.forms.select2>` | `resources/views/components/custom/forms/select2.blade.php` + `resources/js/components/select2-field.js` | 35 (19 files) | **Canonical** | **WAJIB** digunakan untuk semua single/multi Select2 di form, modal, dan toolbar. |
| `<x-custom.forms.dinamis-form>` | `resources/views/components/custom/forms/dinamis-form.blade.php` | 9 (8 files) | **Canonical** | Gunakan untuk form berbasis skema dinamis JSON. |
| `<x-custom.forms.dinamis-field>` | `resources/views/components/custom/forms/dinamis-field.blade.php` | 1 (recursive) | **Canonical** | Field renderer internal `dinamis-form` (pastikan teruskan `:required` ke `select2`). |
| `<x-custom.forms.file-uploads>` | `resources/views/components/custom/forms/file-uploads.blade.php` | 1 | **Active** | Gunakan untuk unggah berkas Livewire/FilePond di form. |
| `<x-custom.forms.map-picker-v2>` | `resources/views/components/custom/forms/map-picker-v2.blade.php` | 1 | **Canonical** | Gunakan untuk picker peta MapLibre v2 (4 mode). |
| `<x-custom.forms.select-box>`, `select2-array`, `select2-pluck` | `resources/views/components/custom/forms/{select-box,select2-array,select2-pluck}.blade.php` | 0 | **Deprecated** | **JANGAN PAKAI**; gunakan `<x-custom.forms.select2>`. Jadwalkan penghapusan di PRD bersih-bersih. |
| `<x-custom.forms.file-upload>`, `map-picker`, `summer-note-basic` | `resources/views/components/custom/forms/{file-upload,map-picker,summer-note-basic}.blade.php` | 0 | **Deprecated** | **JANGAN PAKAI**; digantikan `file-uploads`, `map-picker-v2`, dan Quill editor. |
| `<x-shared.forms.input>`, `date-picker`, `searchable-select` | `resources/views/components/shared/forms/*.blade.php` | 0 | **Unused (Legacy Tailwind)** | **JANGAN PAKAI** pada Admin `layouts/base.blade.php` (stack Tailwind lama). |
| Jetstream Primitives (`<x-input>`, `input-error`, `form-section`, `label`, `checkbox`, `validation-errors`, `action-message`, `action-section`) | `resources/views/components/{input,input-error,...}.blade.php` | 25 total | **Legacy Jetstream** | Hanya untuk halaman Jetstream `/user/profile` & `/user/api-tokens`; jangan pakai di modul baru. |

### 3.2 Table, Toolbar, Filter, Selection & Pagination Components (`13` Blade Components)

| Component | Implementation | Usage | Status | Recommendation |
| :--- | :--- | :---: | :--- | :--- |
| `<x-custom.table.executive-header>` | `resources/views/components/custom/table/executive-header.blade.php` | 52 | **Canonical** | **WAJIB** untuk header halaman admin (maks 1–2 aksi di `actions`, sisanya di `moreActions`). |
| `<x-custom.table.header-action-button>` | `resources/views/components/custom/table/header-action-button.blade.php` | 55 (41 files) | **Canonical** | **WAJIB** di `<x-slot:actions>` (otomatis mobile icon-only + tooltip + `wire:loading`). |
| `<x-custom.table.header-more-item>` | `resources/views/components/custom/table/header-more-item.blade.php` | 36 (18 files) | **Canonical** | **WAJIB** di `<x-slot:moreActions>` (dropdown `ni-more-v`, anti-clipping). |
| `<x-custom.table.card>` | `resources/views/components/custom/table/card.blade.php` | 45 (33 files) | **Canonical** | **WAJIB** untuk kontainer kartu tabel (`:ready="$readyToLoad"` + shimmer + micro-progress). |
| `<x-custom.table.toolbar>` | `resources/views/components/custom/table/toolbar.blade.php` | 27 (23 files) | **Canonical** | **WAJIB** untuk toolbar search, filter toggle, display (`perPage`/`order`), & slot `left`/`right`. |
| `<x-custom.table.filter-panel>` | `resources/views/components/custom/table/filter-panel.blade.php` | 31 | **Canonical** | **WAJIB** dengan `:filterFields="$this->filterFields()"` (JANGAN `:component="$this"`) dan `'type' => 'select2'`. |
| `<x-custom.table.selection-banner>` | `resources/views/components/custom/table/selection-banner.blade.php` | 20 (17 files) | **Canonical** | **WAJIB** pada semua tabel bulk action (tanpa `@if(!empty($selected))`, sertakan `:excluded-ids`). |
| `<x-custom.table.trash-banner>` | `resources/views/components/custom/table/trash-banner.blade.php` | 4 | **Canonical** | **WAJIB** pada tabel yang memiliki fitur soft-delete / mode sampah. |
| `<x-custom.table.empty-state>` | `resources/views/components/custom/table/empty-state.blade.php` | 75 (57 files) | **Canonical** | **WAJIB** untuk state tabel/list kosong (jangan buat `<td colspan>` manual). |
| `<x-custom.table.pagination>` | `resources/views/components/custom/table/pagination.blade.php` (`layouts.pagination-custom`) | 53 (43 files) | **Canonical** | **WAJIB** untuk seluruh paginasi tabel. Dilarang `$paginator->links()` polos. |
| `<x-custom.table.filter-panel-styles>` | `resources/views/components/custom/table/filter-panel-styles.blade.php` | 14 | **No-Op Stub** | Sudah tergabung di `custom.css`; tidak perlu dipanggil ulang di view baru. |
| `<x-custom.table.column-input>`, `show-dropdown` | `resources/views/components/custom/table/{column-input,show-dropdown}.blade.php` | 0 | **Unused / Superseded** | Superseded oleh `<x-custom.table.toolbar>` dan `<x-custom.table.filter-panel>`. |

### 3.3 Modals, Tabs, Cards, Badges, Import, Shimmer & Utility Components (`66` Blade Components)

| Component | Implementation | Usage | Status | Recommendation |
| :--- | :--- | :---: | :--- | :--- |
| `<x-custom.modal.navigation-confirmation>` | `resources/views/components/custom/modal/navigation-confirmation.blade.php` | 1 (global) | **Canonical Singleton** | Dikelola global di `layouts/base.blade.php` via metadata `config/sidebar.php`. |
| `<x-custom.modal.admin-brand-info>` | `resources/views/components/custom/modal/admin-brand-info.blade.php` | 1 (global) | **Canonical Singleton** | Modal info aplikasi di footer admin. |
| `<x-ui.modal>` (+ `header`, `body`, `footer`) | `resources/views/components/ui/modal*.blade.php` + `resources/js/ui/modal.js` | 0 active | **Candidate Consolidation** | Controller Alpine `appModal` bagus, namun butuh perbaikan inline `#ffffff` Dark Mode sebelum dijadikan wrapper universal (saat ini 45+ modal masih raw Bootstrap). |
| `<x-ui.modal.confirm>`, `<x-shared.modals.confirmation>`, `<x-custom.modal>`, `<x-custom.preview-image>` | `resources/views/components/{ui/modal/confirm,shared/modals/confirmation,custom/modal,custom/preview-image}.blade.php` | 0 | **Deprecated / Redundant** | **DILARANG PAKAI** untuk konfirmasi (gunakan SweetAlert2). |
| `<x-dialog-modal>`, `<x-confirmation-modal>`, `<x-modal>`, `<x-confirms-password>` | `resources/views/components/*.blade.php` | 13 total | **Legacy Jetstream** | Hanya di `/user/profile` & `/user/api-tokens`; jangan pakai di fitur baru (konfirmasi wajib SweetAlert2). |
| `<x-custom.tabs.scrollable-nav>` + `<x-custom.tabs.tab-pill>` | `resources/views/components/custom/tabs/{scrollable-nav,tab-pill}.blade.php` + `scrollable-tabs.js` | 28 / 95 (27 files) | **Canonical** | **WAJIB** untuk SEMUA tab horizontal (halaman maupun modal). Dilarang `.nav-tabs`/`.nav-pills`/custom tab. |
| `<x-custom.cards.metric-card>` | `resources/views/components/custom/cards/metric-card.blade.php` | 95 (24 files) | **Canonical** | **WAJIB** untuk KPI metric cards deck. |
| `<x-custom.badge.live-status>` | `resources/views/components/custom/badge/live-status.blade.php` | 128 (57 files) | **Canonical** | **WAJIB** untuk badge status (menjamin dot centering & kontras Light/Dark Mode). |
| `<x-role-badge>`, `<x-shared.badges.status-badge>` | `resources/views/components/{role-badge,shared/badges/status-badge}.blade.php` | 1 / 1 | **Specialized / Legacy** | Untuk status generik gunakan `<x-custom.badge.live-status>`. |
| `<x-custom.import.{wizard-shell,stepper,dropzone,step-footer}>` | `resources/views/components/custom/import/*.blade.php` + `import-wizard-dropzone.js` | 1–5 each | **Canonical** | **WAJIB** untuk seluruh fitur multi-step Import Wizard. |
| `<x-custom.shimmer.{table,metric-cards,cards-grid,chart,livewire-placeholder}>` | `resources/views/components/custom/shimmer/*.blade.php` | 82 total | **Canonical** | **WAJIB** bersama `WithProgressiveDeferredLoad` / `HasShimmerPlaceholder`. |
| `<x-custom.job-progress-overlay>` | `resources/views/components/custom/job-progress-overlay.blade.php` | 20 | **Canonical** | **WAJIB** pada setiap halaman tabel ber-bulk action / async `TrackedJob`. |
| `<x-custom.tooltip-hint>` | `resources/views/components/custom/tooltip-hint.blade.php` | 318 (63 files) | **Canonical** | **WAJIB** untuk ikon bantuan tooltip dual-theme. |
| `<x-custom.button>` | `resources/views/components/custom/button.blade.php` | 10 (5 files) | **Active (Needs Dark Fix)** | Catatan: varian default memakai `bg-white` (`L14,22,23`); hati-hati di Dark Mode. |
| `<x-theme-toggle>`, `<x-user-avatar>`, `<x-custom.signature-pad>`, `<x-banner>` | `resources/views/components/*.blade.php` | 1–2 each | **Active** | Komponen utilitas shell & signature. |
| `<x-custom.btn-submit>`, `<x-custom.wirebtn>`, `<x-custom.loading-overlay>`, `<x-custom.etc.*>` (`modern-summary-card` [1], `summary-group-*`, `loading-overlay`, `signature-pad`), `<x-shared.cards.stat-card>`, `<x-dashboard.*>`, Jetstream chrome (`app-logo`, `application-mark`, `authentication-card`, `dropdown*`, `nav-link`, `responsive-nav-link`, `switchable-team`, `welcome`, `button`, `secondary-button`, `danger-button`, `section-title`, `section-border`) | `resources/views/components/**` | 0–4 | **Unused / Legacy** | **JANGAN PAKAI** yang berstatus `0` uses; perhatikan `wirebtn` memiliki bug nested `wire:loading`. |
| *(Gap Teridentifikasi)* Reusable Bulk Action Toolbar & Alert Component | *(Belum ada komponen khusus)* | 19 bulk wraps / 38+ raw `.alert` | **Missing Component Gap** | Rekomendasi PRD berikutnya: ekstrak `<x-custom.table.bulk-action-bar>` (termasuk `$confirmBulkAction`) & `<x-custom.alert>` Dual-Theme. |

### 3.4 Backend UI Traits, Widgets & JS Controllers (`30` PHP Traits/Classes)

| Trait / Class | Canonical Location | Status | Purpose & Guidance |
| :--- | :--- | :--- | :--- |
| `WithCustomPagination` | `app/Platform/UI/Traits/WithCustomPagination.php` *(proxy: `app/Traits/`)* | **Canonical** | **WAJIB** pada semua tabel admin (`$show = [10,25,50,100,250]`, Gmail Cross-Page Selection, `search()` builder contract). |
| `WithBulkAction` | `app/Platform/UI/Traits/WithBulkAction.php` *(proxy: `app/Traits/`)* | **Canonical** | **WAJIB** untuk seleksi lintas halaman (`$selectAllMatching`, `$excludedIds`) & async `BulkLogicActionJob`. |
| `WithTableFilter` | `app/Platform/UI/Traits/WithTableFilter.php` *(proxy: `app/Traits/`)* | **Canonical** | **WAJIB** untuk filter PHP 8.5-safe (`filterDefinitions()`, `filterFields()`, `applyFilters()`). Wajib kirim `select2:sync-values` saat `resetFilter()`. |
| `WithProgressiveDeferredLoad` | `app/Platform/UI/Traits/WithProgressiveDeferredLoad.php` | **Canonical** | **WAJIB** untuk App-Shell First (`$readyToLoad` + `wire:init="loadDataInit"`). |
| `HasShimmerPlaceholder` | `app/Platform/UI/Traits/HasShimmerPlaceholder.php` | **Canonical** | **WAJIB** pada child component `lazy` untuk merender `<x-custom.shimmer.livewire-placeholder>`. |
| `WithJobProgress` / `TracksProgress` | `app/Platform/TaskQueue/{WithJobProgress,TracksProgress}.php` | **Canonical** | **WAJIB** untuk eksekusi latar belakang Scheduler Task V.1.0. |
| `WithSweetAlert` | `app/Traits/WithSweetAlert.php` | **Canonical (Notifications & Confirm)** | **WAJIB** untuk `$this->alertMessageSuccess/Error/Warning/Info(...)` (`toastMagic`) dan `$this->confirm(...)` / `confirmWithPassword(...)`. |
| `WithCustomTraits` | `app/Traits/WithCustomTraits.php` | **Legacy (CAUTION)** | **JANGAN PAKAI** `alertMessage*()` untuk toast (memicu modal `swal:alert`!). |
| `AbstractDashboardWidget` + 4 Core Widgets | `app/Platform/UI/Widgets/*.php` | **Canonical** | Gunakan untuk widget dashboard modular via `DashboardWidgetRegistry`. |
| `DinamisForm/*` (6 traits) & `SelectOptionFormatter` | `app/Traits/DinamisForm/*.php`, `app/Support/SelectOptionFormatter.php` | **Active** | Engine form dinamis, cascading select, auto-fill, dan formatter opsi. |

---

## 4. Mandatory 7-Gate PRD Workflow Compliance Protocol

Setiap kali AI Agent menerima PRD baru atau tugas implementasi fitur/UI, agent **WAJIB** melewati ketujuh gerbang berikut secara berurutan:

```mermaid
flowchart LR
    G1["Gate 1: Read Project Rules"] --> G2["Gate 2: Inspect Existing Components"]
    G2 --> G3["Gate 3: Map PRD to UI/UX Standards"]
    G3 --> G4["Gate 4: Implementation Plan"]
    G4 --> G5["Gate 5: Compliant Implementation"]
    G5 --> G6["Gate 6: UI/UX Validation"]
    G6 --> G7["Gate 7: Final Compliance Report"]
    G7 -- "Any FAIL" --> G5
```

### Gate 1 — Read Project Rules
- Baca `AGENTS.md`, `.agents/rules/index.md`, dan seluruh domain rules `.agents/rules/**` yang mencakup direktori/fitur target.
- Jangan hanya mengandalkan instruksi dalam prompt atau isi PRD semata.

### Gate 2 — Inspect Existing Components
- Periksa Registry di Section 3 dokumen ini serta implementasi aktual di `resources/views/components/custom/` dan `resources/js/components/`:
  - SweetAlert2 wrapper (`$confirmAction`, `$confirmBulkAction`, `WithSweetAlert`).
  - ToastMagic (`WithSweetAlert::alertMessage*`, `ToastMagic` facade, `window.toastMagic`).
  - Select2 (`<x-custom.forms.select2>`, `select2-field.js`).
  - Reusable modals, table components, tabs, metric cards, badges, shimmer, job overlay, dan design tokens.

### Gate 3 — Map PRD to UI/UX Standards
Setiap PRD / Implementation Plan **WAJIB** menyertakan tabel pemetaan standar seperti contoh berikut:

| PRD Requirement | Mandatory Standard | Existing Implementation |
| :--- | :--- | :--- |
| Hapus data / aksi destruktif / bulk action | **RULE 1 — SweetAlert2** | `$confirmAction` / `$confirmBulkAction` / `WithSweetAlert` |
| Simpan / ubah / hapus / impor / ekspor sukses | **RULE 2 — ToastMagic** | `WithSweetAlert::alertMessageSuccess()` / `ToastMagic::success()` / `window.toastMagic.success()` |
| Filter kategori / status / form dropdown | **RULE 3 — Searchable Select2 + Clear `X`** | `<x-custom.forms.select2>` / `filterFields()` `'type' => 'select2'` |
| Modal tambah/edit/detail | **RULE 4 — Standard Client-Side Dual-Theme Modal** | `data-bs-toggle="modal"` + server `close-*-modal` + `dropdownParent` |
| Halaman daftar data / tabel | **RULE 5 — Modular Table + Shimmer + Pagination** | `<x-custom.table.{executive-header,card,toolbar,filter-panel,selection-banner,empty-state,pagination}>` + `WithProgressiveDeferredLoad` |
| Navigasi tab horizontal | **Scrollable Tabs Standard** | `<x-custom.tabs.scrollable-nav>` + `<x-custom.tabs.tab-pill>` |

### Gate 4 — Implementation Plan
Rencana implementasi **WAJIB** secara eksplisit menyebutkan:
1. Daftar file rule yang sudah dibaca (`AGENTS.md`, `.agents/rules/index.md`, dan domain rules spesifik).
2. Daftar komponen reusable eksisting yang akan dipakai ulang.
3. Standar UI/UX wajib yang relevan (hasil Gate 3).
4. Daftar file yang akan dibuat/diubah.
5. Risiko integrasi (Livewire morphing, `wire:ignore`, `dropdownParent`, listener duplication, Dark Mode, strict CSP, password/DB safety).
6. Rencana pengujian (PHPUnit terisolasi `DatabaseTransactions`/`RefreshDatabase` + verifikasi visual Light/Dark Mode & Select2 Clear `X`).

### Gate 5 — Implementation
Implementasikan fitur dengan mematuhi seluruh global rules tanpa penyimpangan.

### Gate 6 — UI/UX Compliance Validation
Jalankan seluruh pemeriksaan di Section 5 (Master Checklist) sebelum menyatakan tugas selesai.

### Gate 7 — Final Compliance Report (WAJIB Ditampilkan di Respon Akhir)
Agent **WAJIB** menyertakan tabel laporan kepatuhan berikut di setiap penyelesaian PRD / tugas UI:

| Standard | Compliance | Evidence |
| :--- | :---: | :--- |
| **SweetAlert2 Confirmations** | PASS / FAIL / N/A | File path, komponen/helper, dan aksi terkonfirmasi |
| **ToastMagic Notifications** | PASS / FAIL / N/A | File path, trait/facade/JS call, dan zero dead dispatch |
| **Select2 Search** | PASS / FAIL / N/A | File path, `<x-custom.forms.select2>` / `filterFields()` |
| **Select2 Clear (`X`) & Reset Sync** | PASS / FAIL / N/A | Bukti `allowClear`, empty `<option>`, anti-reopen, & reset sync |
| **Modal Standard** | PASS / FAIL / N/A | File path, client-side trigger, `dropdownParent`, Dual-Theme |
| **Reusable Components** | PASS / FAIL / N/A | Daftar `<x-custom.*>` & traits yang dipakai ulang |
| **Dual-Theme, Loading & CSP** | PASS / FAIL / N/A | 5 Quad-Ancestors, `wire:target` + `display: none`, `@nonce` |

> **HARD GATE:** Jika ada satu pun status **`FAIL`**, agent **DILARANG** mengklaim pekerjaan selesai. Jika ada status **`N/A`**, agent **WAJIB** menuliskan alasan teknis yang valid.

---

### Template Header Wajib untuk Setiap PRD Baru & Execution Prompt

Tempelkan blok berikut pada setiap dokumen PRD baru atau prompt eksekusi PRD agar standar global selalu terkunci sejak awal:

```markdown
## Mandatory Global Governance & UI/UX Compliance Clause
This PRD defines business requirements only. Implementation MUST automatically satisfy all xProject global engineering rules in `AGENTS.md`, `.agents/rules/index.md`, and `docs/standards/09-Mandatory-UI-UX-And-PRD-Governance-Standard.md` via **Gates 1–7**:
- Confirmations -> SweetAlert2 (`sweetalert-dialogs.md`); zero `window.confirm`/`wire:confirm`/`alert` or redundant Yes/No modals.
- Success & operational notifications -> ToastMagic (`toastmagic-notifications.md`); zero dead `sweet-alert`/`toast`/`alert` events.
- All `<select>` elements (forms, modals, filters) -> Searchable Select2 (`select2-standards.md`) with verified working Clear (`X`) button & Livewire/reset sync.
- Reuse existing `<x-custom.*>` components, follow client-side Dual-Theme modal standards, strict CSP (`@nonce`, zero inline `onclick`/`onchange`), and output the **Gate 7 Final Compliance Report** before completing work.
```

---

## 5. Master UI/UX Pre-Implementation & Pre-Completion Compliance Checklist

### A. SweetAlert2 Confirmations (Rule 1)
- [ ] Zero `window.confirm()`, `confirm()`, `wire:confirm`, `wire:confirm.prompt`, `window.alert()`, atau `onclick="return confirm"`.
- [ ] Zero modal konfirmasi Yes/No custom yang menduplikasi SweetAlert2.
- [ ] Seluruh aksi delete, **bulk action (`bulkButton`)**, cancel, reset, restore, revoke, dan status kritis memakai SweetAlert2 reusable (`$confirmAction` / `$confirmBulkAction` / `WithSweetAlert`).
- [ ] Valid icons `v9.17.2` (`warning|error|success|info|question` — bukan `'danger'`), `reverseButtons: true`, label kontekstual, 5 Quad-Ancestor Dark Mode kontras (`.swal2-title` `#f1f5f9`), proteksi double-submit, dan tidak ada listener duplikat.

### B. ToastMagic Notifications (Rule 2)
- [ ] Seluruh notifikasi keberhasilan memakai ToastMagic (`WithSweetAlert::alertMessageSuccess()`, `ToastMagic::success()` sebelum redirect, atau `window.toastMagic.success()`).
- [ ] Zero dead events (`sweet-alert`, `toast`, `alert`, `swal:alertto`), zero `WithCustomTraits::alertMessage()`, zero `NioApp.Toast`, zero `window.ToastMagic.show()` (`TypeError`).
- [ ] Toast hanya tampil setelah backend sukses; tidak ganda; tidak hilang/replay salah saat `wire:navigate`.
- [ ] Validasi form tetap inline via `@error`; toast mendukung Light & 5 Quad-Ancestor Dark Mode.

### C. Select2 & Working Clear (`X`) Button (Rule 3)
- [ ] Zero native `<select>` baru di form, modal, pengaturan, atau `filterFields()` (`'type' => 'select2'` + `:filterFields="$this->filterFields()"`).
- [ ] Menggunakan `<x-custom.forms.select2>` (`minimumResultsForSearch: 0`, `dropdownAutoWidth: false`, `width: '100%'`, tinggi `38px`, `dropdownParent` di modal, `wire:ignore`).
- [ ] Tombol Clear (`X`) terverifikasi berfungsi: `allowClear: true` + non-empty `placeholder`, blank `<option value=""></option>`, tidak tertimpa panah dropdown, tidak membuka dropdown saat diklik, mengosongkan native `<select>` + Livewire + Alpine + dependent child select.
- [ ] Reset Filter (`resetFilter()`), Reset Form (`$this->reset()`), dan ganti data edit modal langsung menyinkronkan tampilan Select2 tanpa stale value (`select2:sync-values`).
- [ ] Zero dispatch global destruktif `reinitSelect2` dan zero script Select2 duplikat per halaman.

### D. Modals, Reusable Components, Dual-Theme, Performance & Safety
- [ ] Modal form/detail dibuka client-side (`0ms`) saat tidak butuh pra-komputasi server; tetap terbuka saat validasi gagal; ditutup via event server setelah sukses.
- [ ] Seluruh tab horizontal memakai `<x-custom.tabs.scrollable-nav>` + `<x-custom.tabs.tab-pill>`; tabel memakai `<x-custom.table.*>` + `<x-custom.table.pagination>`; badge memakai `<x-custom.badge.live-status>`; halaman admin memakai `WithProgressiveDeferredLoad` + `<x-custom.shimmer.*>`.
- [ ] Semua tombol aksi Livewire memiliki `wire:target` spesifik + `wire:loading.attr="disabled"` + `wire:loading style="display: none;"` tanpa `.d-flex`/`.d-inline-flex` pada elemen `wire:loading`.
- [ ] Zero inline background terang statis (`#ffffff`, `#f8fafc`), seluruh CSS dark mode memakai 5 Quad-Ancestor Selectors, strict CSP (`@nonce`, 0 inline `onclick`/`onchange`), dan zero mutasi password DB.
