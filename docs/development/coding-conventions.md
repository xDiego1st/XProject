# Coding Conventions & UI Engineering Standards

Dokumen ini menyatukan standar penulisan kode PHP, Laravel 13, Livewire 4, Blade, CSS/JS, dan aksesibilitas UI **xProject** (terintegrasi dengan `AGENTS.md` serta dokumen standar terpelihara di `docs/standards/`).

---

## 1. Standar Backend PHP 8.5 & Laravel 13
1. **Strict Types & Explicit Types:** Mulai setiap file PHP baru dengan `declare(strict_types=1);`, gunakan *constructor property promotion*, explicit parameter type hints & return types, serta kurung kurawal `{}` bahkan untuk kontrol satu baris.
2. **Arah Ketergantungan 4 Lapisan:**
   - `App\Platform\*` **DILARANG** mengimpor kelas konkret dari `App\Extensions\*`, `App\Modules\*`, maupun `App\Services\*` (gunakan interface di `App\Platform\Contracts\*`).
   - Untuk kode baru, impor kelas kanonis dari `App\Platform\*` (bukan compatibility shim di `App\Services\*` atau `App\Models\Iam\*`).
3. **Konfigurasi & Environment:** DILARANG memanggil `env()` di luar `config/*.php` (mematahkan `php artisan config:cache`).
4. **Otorisasi Backend Wajib:**
   - Jangan pernah hanya menyembunyikan tombol di Blade atau hanya mengandalkan route middleware `GET` (Livewire tidak mengulang route middleware di `POST /livewire-*/update` kecuali persistent middleware terdaftar).
   - Setiap method mutasi Livewire & controller API wajib memanggil `Gate::authorize(...)` / Policy eksplisit, menggunakan `#[Locked]` pada properti ID sensitif, dan menerapkan allowlist kolom pada `orderBy()` / filter dinamis.
5. **Error Handling:** Hindari blok `catch (\Throwable) {}` kosong tanpa logging/rethrow, terutama pada jalur keamanan, audit, dan queue retry.
6. **Format Kode:** Gunakan `./vendor/bin/pint` (standar PSR-12 / Laravel).

---

## 2. Standar Livewire 4, Blade & Pemisahan Frontend

1. **Pemisahan Ketat Blade vs Asset (`resources/js/` & `resources/css/`):**
   - File Blade hanya untuk markup presentasi, direktif Livewire, dan interaksi Alpine ringan. Hindari menambah blok `<style>`/`<script>` besar ke dalam Blade (ekstrak ke `resources/css/` & `resources/js/`).
   - Setiap `<script>` wajib memakai `@nonce`, dan **DILARANG** memakai atribut event HTML inline (`onclick`, `onchange`, `onsubmit`, `onerror`) agar kompatibel dengan strict CSP produksi (`script-src-attr`).
2. **Client vs Server State Boundary, Confirmations & Notifications:**
   - **Konfirmasi Tindakan (RULE 1):** SELURUH konfirmasi (hapus, bulk action `bulkButton`, batal, reset, restore, revoke, ubah status kritis, tindakan destruktif) **WAJIB** memakai **SweetAlert2** (`$confirmAction` / `$confirmBulkAction` / `WithSweetAlert`). **DILARANG** `window.confirm()`, `wire:confirm`, `window.alert()`, atau modal konfirmasi Yes/No custom duplikat.
   - **Notifikasi Keberhasilan & Operasional (RULE 2):** SELURUH notifikasi sukses **WAJIB** memakai **ToastMagic** (`WithSweetAlert::alertMessageSuccess()` -> `toastMagic`, `ToastMagic::success()` sebelum redirect, atau `window.toastMagic.success()` di JS). **DILARANG** event mati (`sweet-alert`, `toast`, `alert`, `swal:alertto`), `WithCustomTraits::alertMessage()`, `NioApp.Toast`, atau `window.ToastMagic.show()` (`TypeError`).
   - **Modal Form/Detail (RULE 4):** Modal formulir/detail yang tidak membutuhkan komputasi server dibuka **0ms sisi client** (`data-bs-toggle="modal"` atau Alpine event), tetap terbuka saat validasi gagal, dan ditutup dari server via `$this->dispatch('close-...-modal')` setelah sukses. Modal server-prepared (`@if($show...)`) hanya dipakai bila membutuhkan komputasi/load state server (mis. `ServiceStatusManager`) dengan `dropdownParent` Select2 & `select2:sync-values`.
   - **Loading States:** Setiap tombol aksi Livewire wajib memiliki `wire:loading`, `wire:loading.remove`, `wire:loading.attr="disabled"` dengan **`wire:target="methodName"` spesifik** dan `style="display: none;"`. DILARANG memasang `.d-flex`/`.d-inline-flex`/`.d-block` langsung pada elemen ber-`wire:loading`.
3. **App-Shell First & Shimmer Loading:**
   - Halaman admin baru wajib menggunakan `App\Platform\UI\Traits\WithProgressiveDeferredLoad` (`$readyToLoad` + `wire:init="loadDataInit"`) dan `<x-custom.shimmer.*>` agar *initial mount* `<50ms` & `<=5` query ringan.
   - Jangan gunakan `wire:poll` sebelum `$readyToLoad` dan selalu tambahkan modifier `.visible` pada polling non-kritis.
4. **Komponen Kanonis Wajib (`resources/views/components/custom/`):**
   - **Tabel Modular:** `<x-custom.table.executive-header>` (maks 1–2 aksi utama + `<x-slot:moreActions>`), `<x-custom.cards.metric-card>`, `<x-custom.table.card>`, `<x-custom.table.toolbar>`, `<x-custom.table.filter-panel>`, `<x-custom.table.selection-banner>`, `<x-custom.table.empty-state>`.
   - **Pagination Kanonis:** **WAJIB** `<x-custom.table.pagination :paginator="$records" />` (`layouts.pagination-custom`) + `WithCustomPagination` (`$show = [10, 25, 50, 100, 250]`). DILARANG `$paginator->links()` polos.
   - **Tab Horizontal Scrollable:** **WAJIB** `<x-custom.tabs.scrollable-nav>` + `<x-custom.tabs.tab-pill>`. DILARANG `.nav-tabs` / `.nav-pills` legacy.
   - **Status Badges:** **WAJIB** `<x-custom.badge.live-status>` atau compound selector `.badge.<custom>` dengan `--bs-badge-color` + `!important` (mengatasi cascade `vendor.css` yang dimuat setelah `app.css`).
   - **Select2 + Working Clear (`X`) Button (RULE 3):** Setiap `<select>` pada form, filter (`'type' => 'select2'` di `filterFields()` dengan `:filterFields="$this->filterFields()"`), dan modal wajib memakai `<x-custom.forms.select2>` (`data-search="on"`, `minimumResultsForSearch: 0`, `dropdownAutoWidth: false`, `width: '100%'`, tinggi `38px`, `dropdownParent` di modal, terbungkus `wire:ignore`). Tombol Clear (`X`) wajib berfungsi penuh (`allowClear: true`, `placeholder` non-kosong, `<option value=""></option>` kosong, anti-reopen guard, non-overlapping hitbox, dan sinkronisasi penuh Livewire/reset/cascading tanpa global `reinitSelect2`).
   - **Bulk Action Asinkron:** Wajib dikonfirmasi SweetAlert2 (`$confirmBulkAction`), memakai **Scheduler Task V.1.0** (`TrackedJob` + `WithJobProgress` + `<x-custom.job-progress-overlay />`), dan **Gmail Exclusion Model** (`wire:model.live="selected"`, meneruskan `excluded_ids`, TANPA `->pluck('id')` seluruh tabel ke RAM!).
5. **Dual-Theme (5 Quad-Ancestor Dark Mode Selectors):**
   Setiap aturan CSS dark mode wajib mencakup kelima selector:
   `.dark-mode`, `[data-theme="dark"]`, `[data-bs-theme="dark"]`, `html.dark-mode`, `body.dark-mode`. Hindari inline `background: #fff` statis.

---

## 3. Referensi Standar Terpelihara (`docs/standards/`)

Dokumen berikut dipertahankan di lokasi aslinya karena masih dirujuk langsung oleh `AGENTS.md` *(catatan: beberapa contoh modul di dalamnya masih mencantumkan nama proyek warisan SIDAK/SELARAS, namun aturan teknis UI/performa intinya tetap berlaku)*:
- [**Mandatory UI/UX Standards, Component Registry & 7-Gate PRD Compliance Protocol**](../standards/09-Mandatory-UI-UX-And-PRD-Governance-Standard.md)
- [Custom Table Pagination Standard](../standards/custom-table-pagination.md)
- [Table & Cross-Page Bulk Standard](../standards/05-Table-Standard.md)
- [Smooth Page Transition & Anti-FOUC PRD](../standards/06-Smooth-Page-Transition-PRD.md)
- [Progressive Shimmer & Admin Performance PRD](../standards/07-Progressive-Shimmer-And-Admin-Performance-PRD.md)

---

## 4. Dokumen Terkait
- [Module & Extension Development](module-development.md)
- [Troubleshooting](troubleshooting.md)
- [Code Quality Audit](../quality/code-quality.md)
