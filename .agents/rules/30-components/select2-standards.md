---
name: select2-standards
description: "Mandatory searchable Select2 standard (Rule 3) including verified working Clear (X / allowClear) button contract, Livewire/Alpine sync, modal dropdownParent, and anti-clobbering safeguards."
---

# RULE 3 — Searchable Select2 & Working Clear (`X`) Button Standard

## Scope & Target
- **Status**: MANDATORY / NON-NEGOTIABLE
- **Scope**: Seluruh `<select>`, dynamic select, dependent/cascading select, multiple select, form, filter tabel (`filterFields()`), modal, halaman konfigurasi, halaman administrasi, komponen Livewire, komponen reusable, dan select yang dirender via JavaScript/data asinkron di **xProject**.
- **Canonical Component**: `<x-custom.forms.select2>` (`resources/views/components/custom/forms/select2.blade.php` + `resources/js/components/select2-field.js`).

---

## 1. Kewajiban Mutlak Select2 dengan Search

1. **Wajib Searchable Select2 pada Semua `<select>`**:
   - Seluruh dropdown pilihan **WAJIB** menggunakan Select2 dengan kotak pencarian aktif (`data-search="on"`, `minimumResultsForSearch: 0`, `dropdownAutoWidth: false`, `width: '100%'`).
   - **DILARANG KERAS** membuat `<select>` native HTML polos (`<select class="form-select">`) pada form, modal, pengaturan, maupun filter halaman.
   - **DILARANG KERAS** memakai `'type' => 'select'` atau `'type' => 'boolean'` (yang merender native `<select>`) pada `filterFields()` di `<x-custom.table.filter-panel>` — wajib gunakan `'type' => 'select2'`, dan selalu kirim prop `:filterFields="$this->filterFields()"` (**DILARANG** passing `:component="$this"` yang membuat panel kosong!).
   - **DILARANG KERAS** mematikan search (`data-search="off"` / `minimumResultsForSearch: Infinity`) di form, filter, atau modal, atau menulis ulang script inisialisasi Select2 ad-hoc per halaman (gunakan komponen reusable `<x-custom.forms.select2>` / `select2Field`).
   - **DILARANG KERAS** memakai `dropdownAutoWidth: true` (memicu bug dropdown melebar `100vw`).
2. **Pengecualian Teknis Terdokumentasi (Hanya 2 Lokasi)**:
   - (a) Dropdown *Bulk Action* ringkas di `.bulk-select-wrap` (`data-search="off"`, `minimumResultsForSearch: Infinity`, `allowClear: false`, `dropdownAutoWidth: false`) sesuai `.agents/rules/30-components/bulk-action-and-table-select2.md`.
   - (b) Selector jumlah baris `perPage` ringkas di dalam komponen kanonis `<x-custom.table.pagination>`.
   - *(Catatan: Pastikan layout memuat jQuery + Select2 `bundle.js`; jangan render `<x-custom.forms.select2>` di layout yang tidak memuat `bundle.js` seperti `layouts.guest` atau `layouts.app` tanpa penyesuaian aset.)*

---

## 2. Format Penggunaan Kanonis `<x-custom.forms.select2>`

```php
// Format array opsi baku
$options = [
    ['value' => 'admin', 'label' => 'Administrator'],
    ['value' => 'operator', 'label' => 'Operator'],
];
```

```blade
{{-- Single Select dengan Search & Tombol Clear (X) Aktif --}}
<x-custom.forms.select2
    model="roleFilter"
    label="Peran Pengguna"
    placeholder="Pilih Peran Pengguna..."
    :data="$options"
    :allow-clear="true"
/>

{{-- Required Field (allowClear=false bila wajib terisi dan tidak boleh kosong) --}}
<x-custom.forms.select2
    model="status"
    label="Status"
    placeholder="Pilih Status..."
    :data="$statusOptions"
    :required="true"
    :allow-clear="false"
/>

{{-- Multiple Select --}}
<x-custom.forms.select2
    model="selectedAbilities"
    label="Hak Akses Token"
    placeholder="Pilih satu atau lebih hak akses..."
    :data="$abilityOptions"
    :multiple="true"
    :allow-clear="true"
/>
```

---

## 3. CRITICAL REQUIREMENT — Kontrak Tombol Clear (`X` / `allowClear`)

Tombol `X` pada Select2 **TIDAK BOLEH** hanya tampil secara visual; ia **WAJIB benar-benar menghapus pilihan dan menyinkronkan seluruh state**. Patuhi 7 hukum teknis berikut (berdasarkan audit Select2 `v4.0.x` di `bundle.js`):

1. **`allowClear: true` + `placeholder` Non-Kosong (Anti-TypeError)**:
   - Di Select2 `v4.0.x`, `allowClear: true` **WAJIB** disertai string `placeholder` non-kosong (`placeholder: 'Pilih ...'`). Memanggil `.select2({ allowClear: true })` tanpa `placeholder` menyebabkan `this.placeholder === undefined` dan melempar `Uncaught TypeError: Cannot read properties of undefined (reading 'id')` saat `X` diklik!
   - Catatan DashLite: `NioApp.Select2('.js-select2')` menyetel `allowClear: $(el).data('clear') || false`, sehingga setiap `.js-select2` mentah tanpa `select2Field` kehilangan tombol `X` pada full-page load. Selalu gunakan `<x-custom.forms.select2>` / `select2Field`.
2. **Wajib Empty `<option value=""></option>` Kosong pada Single Select**:
   - Single Select2 **WAJIB** memiliki `<option value=""></option>` (teks kosong) sebagai child pertama.
   - **DILARANG** menyisipkan item duplikat `['value' => '', 'label' => 'Semua ...']` di dalam `:data` ketika menggunakan `<x-custom.forms.select2>` (menimpa placeholder kosong dan merusak tombol `X`).
3. **Anti-Dropdown-Reopen Saat `X` Diklik**:
   - Select2 `v4.0.x` `_handleClear` otomatis memicu `toggle` yang membuka dropdown (dan di mobile membuka bottom-sheet!).
   - Wajib pasang guard event (sudah tersedia di `select2-field.js`):
     ```javascript
     el.on('select2:unselecting.s2 select2:clearing.s2', () => {
         el.data('s2-unselecting', true);
     }).on('select2:opening.s2', (e) => {
         if (el.data('s2-unselecting')) {
             el.removeData('s2-unselecting');
             e.preventDefault();
         }
     });
     ```
4. **Geometri CSS & Anti-Overlap Hitbox `.select2-selection__clear`**:
   - Di luar `.dinamis-select2-wrap`, `.select2-selection__arrow` (`width: 36px`) dapat menimpa `.select2-selection__clear` sehingga klik `X` malah membuka dropdown!
   - Selalu gunakan wrapper `.dinamis-select2-wrap` (otomatis pada `<x-custom.forms.select2>`), dengan dimensi baku:
     - Tinggi seragam input & single Select2: **`38px !important`** (menyamakan input teks `.form-control` di form & modal; `32px` hanya diizinkan secara scoped di `.warga-filter-container` bila hitbox clear disesuaikan).
     - `.select2-selection__rendered`: `width: 100% !important; padding-right: 48px !important;` (wajib di dalam container flex agar tidak menyusut ke tengah teks!).
     - `.select2-selection__clear`: `position: absolute !important; right: 32px !important; z-index: 3 !important; pointer-events: auto !important; cursor: pointer !important;`
     - `.select2-selection__arrow`: `right: 6px !important; width: 24px !important;`
5. **Sinkronisasi Penuh Saat Clear (`X`), Reset Filter, Reset Form & Dependent Select**:
   - Saat pengguna menekan `X`:
     1. Nilai terpilih terhapus dan Select2 menampilkan `placeholder`.
     2. Nilai native `<select>` menjadi `''` (single) atau `[]` (multiple).
     3. Properti Livewire langsung diperbarui (`$wire.set(model, isMultiple ? [] : '', Boolean(isLive))`) melalui handler `select2:clear` / `change` tanpa race condition yang memulihkan nilai lama.
     4. State Alpine (jika terikat) diperbarui ke nilai kosong.
     5. Dependent/cascading child select otomatis di-reset opsinya dan dikosongkan (`refreshDynamicSelectbox2` + reset properti child di PHP).
     6. Validasi berjalan normal setelah clear.
   - Saat backend menjalankan **`resetFilter()`**, **`$this->reset(...)`**, atau berpindah data edit pada modal:
     - Karena wrapper memakai `wire:ignore`, Livewire **WAJIB** memancarkan `$this->dispatch('select2:sync-values')` (atau memanfaatkan `$wire.$watch`) agar visual Select2 langsung kembali ke placeholder dan tidak menampilkan *stale value*!
6. **Multiple Select Clear Behavior**:
   - Pengguna dapat menghapus satu item (klik `×` pada chip tag) maupun menghapus seluruh pilihan jika `allowClear: true` diaktifkan pada multi-select.
   - Pastikan chip `.select2-selection__choice` dan tombol hapusnya memiliki styling 5 Quad-Ancestor Dark Mode yang kontras.
7. **LARANGAN KERAS Global Destructive `reinitSelect2`**:
   - **DILARANG** memancarkan `$this->dispatch('reinitSelect2')` (huruf kapital `S`) yang ditangani oleh listener global legacy `custom-scripts.js` karena ia menghancurkan **seluruh** `.js-select2` di halaman dan menginisialisasi ulang dengan bare `{ allowClear: true }` (menghapus `minimumResultsForSearch`, `width: '100%'`, `placeholder`, dan `tags`).
   - Gunakan event scoped yang aman: `reinitselect2` (huruf kecil), `select2:sync-values`, atau `refreshDynamicSelectbox2`.

---

## 4. Standar Select2 di Dalam Modal & Livewire Lifecycle

1. **WAJIB `dropdownParent` di Modal**: Setiap Select2 di dalam Bootstrap Modal atau Alpine Modal wajib menyetel `dropdownParent: el.closest('.modal')` (otomatis di `select2-field.js`) agar input search dapat diklik/difokuskan dan dropdown tidak terpotong backdrop.
2. **WAJIB `wire:ignore` + `wire:key` Dinamis**: Bungkus `<select>` dalam `<div wire:ignore wire:key="...">` agar Livewire DOM morphing tidak merusak instance Select2, dengan auto-retry mount hingga `window.jQuery?.fn?.select2` tersedia.
3. **Anti-Duplikasi Listener**: Bersihkan listener dengan namespace (`el.off('.select2Field')`) dan hancurkan instance pada `destroy()`.
4. **Presisi Input Modal**: Dilarang memasang `ms-2` pada `<input class="form-control">` di dalam `.form-control-wrap`; sejajarkan seluruh input teks dan Select2 pada tinggi **`38px`** (`padding-left: 2.35rem` untuk ikon kiri).

---

## 5. Aksesibilitas (a11y) & 5 Quad-Ancestor Dark Mode

- Setiap Select2 wajib terasosiasi dengan `<label for="...">` yang jelas, mendukung navigasi keyboard (Arrow Up/Down, Enter, Escape, Backspace/Delete untuk clear), focus ring yang terlihat, `aria-label` / `title` pada tombol clear, dan menampilkan state validasi `.select2-has-error` + `@error($model)`.
- Semua container `.select2-selection--single`, `.select2-selection--multiple`, `.select2-selection__choice`, `.select2-dropdown`, `.select2-search__field`, dan `.select2-selection__clear` wajib menyertakan 5 Quad-Ancestor Dark Mode Selectors (`.dark-mode`, `[data-theme="dark"]`, `[data-bs-theme="dark"]`, `html.dark-mode`, `body.dark-mode`).

---

## 6. Checklist Verifikasi Gate 6

- [ ] Tidak ada `<select>` native baru di form, modal, pengaturan, atau `filterFields()` (`'type' => 'select2'`).
- [ ] Menggunakan `<x-custom.forms.select2>` dengan `minimumResultsForSearch: 0`, `dropdownAutoWidth: false`, `width: '100%'`, dan `dropdownParent` di modal.
- [ ] Tombol Clear (`X`) tampil, dapat diklik (tidak tertutup panah dropdown), tidak membuka dropdown saat diklik, menampilkan placeholder, mengosongkan native `<select>` & properti Livewire, dan mereset dependent select.
- [ ] Reset Filter / Reset Form / Ganti Data Edit Modal langsung menyinkronkan tampilan Select2 (zero stale value).
- [ ] Zero dispatch global destruktif `reinitSelect2`; kompatibel penuh Light & 5 Quad-Ancestor Dark Mode.
