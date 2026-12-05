# Standard Rule: Bulk Action Toolbar & Table Select2 Architecture

## Status & Scope
- **Status**: MANDATORY / STRICT STANDARD
- **Scope**: All Livewire table and card-grid components with bulk action selectors (e.g., `CrewIndex`, `SubmissionIndex`, `SubscriptionIndex`, `TableUserList`, `TableFaqList`, etc.).

---

## 1. Problem Summary & Root Causes (The "Why")

When implementing bulk action toolbars with Select2 and Livewire, two recurring bugs frequently occur if not architected correctly:

1. **Catastrophic Dropdown Stretch (100vw runaway width)**:
   - **Root Cause**: Setting `dropdownAutoWidth: true` in Select2 along with a search input (`minimumResultsForSearch: 0` or `data-search="on"`).
   - Because Select2 appends the dropdown to `<body>` and measures its children by floating them with `width: auto`, the `.select2-search__field` (which has `width: 100%`) expands to the full width of `<body>` (~1024px+). Select2 measures this and hardcodes `style="width: 1024px;"` on `.select2-dropdown`, ruining the entire screen layout.
2. **"Terapkan" Button Stays Permanently Disabled**:
   - **Root Cause A**: Static Blade rendering of `class="... disabled"` and `disabled` attribute fighting Alpine.js `:class` and `:disabled`. Alpine's ternary `:class="condition ? 'disabled' : ''"` does *not* strip pre-existing static classes from the DOM classList.
   - **Root Cause B**: Attaching global lifecycle hooks like `Livewire.hook('morph.updated', () => { if ($refs...) initSelect2(); })` inside Alpine templates. `$refs` and `initSelect2` are out-of-scope in global closures and throw `ReferenceError: $refs is not defined`, crashing JavaScript during any table interaction (such as checking a checkbox).
   - **Root Cause C**: Competing reactivity layers where Select2 change does not update both Livewire and Alpine synchronously.

---

## 2. Mandatory Architectural Standard (The Solution)

### A. Select2 Configuration Rules
1. **`dropdownAutoWidth: false` is STRICTLY MANDATORY**:
   - Never set `dropdownAutoWidth: true` on any bulk action selector.
   - With `false`, Select2 locks the dropdown width to the exact container width (e.g., 220px–260px).
2. **`minimumResultsForSearch: Infinity` & `data-search="off"`**:
   - Bulk action selectors only have 1–3 static options ("Pilih Aksi Massal...", "Hapus Terpilih", etc.).
   - Disabling the search input saves vertical height, looks cleaner, and eliminates the 100% width measurement trigger.
3. **`dropdownCssClass: 'bulk-select-dropdown'`**:
   - Always assign a dedicated class to allow CSS max-width and border-radius enforcement.

### B. Standard Blade & Alpine.js Markup Template

Every bulk action toolbar **MUST** adhere to this exact blueprint:

```blade
<div class="d-flex align-items-center gap-2 flex-wrap"
    x-data="{
        bulkActionVal: @entangle('bulkAction').live,
        initSelect2() {
            let el = $('#selectBulkAction_{{ $this->getId() }}');
            if (!el.length || !$.fn.select2) return;
            if (el.hasClass('select2-hidden-accessible')) {
                el.select2('destroy');
            }
            el.select2({
                placeholder: el.data('placeholder') || 'Pilih Aksi Massal...',
                allowClear: false,
                width: '100%',
                dropdownAutoWidth: false,
                minimumResultsForSearch: Infinity,
                dropdownCssClass: 'bulk-select-dropdown'
            });
            el.off('change.bulkSelect2').on('change.bulkSelect2', (e) => {
                let val = $(e.target).val() || '';
                this.bulkActionVal = val;
                $wire.set('bulkAction', val);
            });
        },
        resetBulkSelect() {
            let el = $('#selectBulkAction_{{ $this->getId() }}');
            if (el.length && $.fn.select2 && el.hasClass('select2-hidden-accessible')) {
                el.val('').trigger('change.select2');
            }
            this.bulkActionVal = '';
        }
    }"
    x-init="
        initSelect2();
        $wire.watch('withTrash', () => {
            $nextTick(() => { initSelect2(); });
        });
        $wire.on('reset-select2', () => { resetBulkSelect(); });
        $wire.on('resetSelect', () => { resetBulkSelect(); });
    ">
    <!-- Wrapper with wire:ignore and unique wire:key. Must have x-init to re-hydrate upon wire:key toggle -->
    <div class="bulk-select-wrap" style="min-width: 220px;"
        wire:ignore
        wire:key="bulk-select-wrap-{{ $this->getId() }}-{{ isset($withTrash) && $withTrash ? 'trash' : 'active' }}"
        x-init="$nextTick(() => initSelect2())">
        <select id="selectBulkAction_{{ $this->getId() }}"
            class="form-select js-select2" data-search="off"
            data-placeholder="Pilih Aksi Massal..."
            wire:model.live="bulkAction">
            <option value="">Pilih Aksi Massal...</option>
            <option value="delete">Hapus Data Terpilih</option>
        </select>
    </div>

    <!-- Terapkan Button: Mandatory SweetAlert2 Confirmation + Dynamic Alpine Object Syntax (NEVER static disabled class, ZERO inline onchange) -->
    <button type="button"
        class="btn btn-sm btn-primary rounded-3"
        @click.prevent="$confirmBulkAction($wire, 'Yakin ingin memproses seluruh data yang dipilih?')"
        wire:loading.attr="disabled"
        wire:target="bulkButton"
        :disabled="!bulkActionVal || ({{ (empty($selected) && !$selectAllMatching) ? 'true' : 'false' }})"
        :class="{ 'disabled': !bulkActionVal || ({{ (empty($selected) && !$selectAllMatching) ? 'true' : 'false' }}) }">
        <span wire:loading.remove wire:target="bulkButton">Terapkan</span>
        <span wire:loading wire:target="bulkButton" style="display: none;">
            <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Memproses...
        </span>
    </button>
</div>
```

---

## 3. Strict Checklist for Developers & Agents

- [ ] **NO `dropdownAutoWidth: true`**: Always `dropdownAutoWidth: false`.
- [ ] **NO search input on bulk select**: `minimumResultsForSearch: Infinity` and `data-search="off"`.
- [ ] **Unified Alpine scope**: Wrap both the `.bulk-select-wrap` AND the "Terapkan" button inside the single `x-data` container.
- [ ] **No static `disabled` class collision**: Use Alpine object syntax `:class="{ 'disabled': condition }"` and `:disabled="condition"`. Do *not* hardcode `class="... disabled"` or `disabled` from Blade on the button.
- [ ] **No `Livewire.hook` inside Alpine template**: Never register global hooks that reference Alpine `$refs` or internal methods.
- [ ] **Synchronous Model & Alpine Update**: Update both `this.bulkActionVal = val` and `$wire.set('bulkAction', val)` on Select2 change.
- [ ] **Always reset on events**: Listen to `resetSelect` and `reset-select2` to clear both Select2 UI and `this.bulkActionVal = ''`.
- [ ] **MANDATORY SweetAlert2 Confirmation & Strict CSP**: Trigger bulk execution through `@click.prevent="$confirmBulkAction($wire, '...')"`, NEVER unconfirmed `wire:click="bulkButton"` and NEVER inline `onchange="..."` attributes.
- [ ] **MANDATORY Scheduler Task V.1.0 Execution**: All bulk actions triggered by the "Terapkan" button MUST execute asynchronously in the background via `TrackedJob` (`WithJobProgress`) with `<x-custom.job-progress-overlay />` and log to `ScheduledTaskLog`. See [`bulk-action-scheduler-task-standard.md`](file:///.agents/rules/30-components/bulk-action-scheduler-task-standard.md).

---

## 4. Mandatory Cross-Page Selection & Select-All-Matching (Gmail Model) Standard

Seluruh tabel Livewire yang memiliki checkbox seleksi (`selected`) dan/atau aksi massal **WAJIB** mematuhi arsitektur **Cross-Page Selection (Gmail Exclusion Model)** yang ditenagai secara terpusat oleh `WithCustomPagination` + `WithBulkAction` + `<x-custom.table.selection-banner>`:

### A. Larangan Keras (Anti-Patterns yang Pernah Menyebabkan Bug)
1. **DILARANG memakai deferred `wire:model="selected"`**: Semua checkbox baris **WAJIB** menggunakan `wire:model.live="selected"` agar perubahan centang langsung memperbarui state server, tombol aksi massal, dan `<x-custom.table.selection-banner>`.
2. **DILARANG melakukan hardcode `:selectAllMatching="false"`**: Banner seleksi **WAJIB** menerima properti dinamis `:select-all-matching="$selectAllMatching"` dan `:excluded-ids="$excludedIds"`.
3. **DILARANG memanggil `->pluck('id')->toArray()` pada `selectAllMatchingRecords()`**: Memuat puluhan/ratusan ribu ID ke properti Livewire memicu `Allowed memory size exhausted` dan membengkakkan payload snapshot. Biarkan `WithBulkAction::selectAllMatchingRecords()` memanggil `syncSelectionForCurrentPage()` yang hanya mengisi `$this->selected` dengan ID halaman aktif (`O(perPage)` RAM).
4. **DILARANG meng-override `updatedSelectAll()` / `updatedSelected()` / `updatedPaginators()` / `updatedPage()` secara ad-hoc**: Override manual yang men-set `$this->selectAllMatching = false` saat pindah halaman akan menghapus status seleksi dan membuat checkbox halaman 2..N kosong! Jika komponen menggunakan custom paginator `pageName` (mis. `'dbStatsPage'`, `'blacklistPage'`) atau custom ordering, cukup override `protected function selectionPageName(): string` dan/atau `protected function resolveCurrentPageIds(?string $pageName = null): array`.
5. **DILARANG memanggil `$this->resetPage()` sebelum `$this->resetSelect()`** saat filter/pencarian berubah: Selalu panggil `$this->resetSelect()` **terlebih dahulu** sebelum `$this->resetPage()` agar perubahan filter tidak mewariskan `$selectAllMatching = true` ke himpunan data baru.

### B. Kontrak Wajib Komponen & Blade View
1. **Canonical Selection Banner**:
   ```blade
   <x-custom.table.selection-banner
       :selected="$selected"
       :select-all-matching="$selectAllMatching"
       :excluded-ids="$excludedIds"
       :total="$data->total()"
       label="catatan data" />
   ```
   - JANGAN bungkus `<x-custom.table.selection-banner>` dengan `@if (!empty($selected))` karena dalam mode `selectAllMatching` bisa saja seluruh baris pada halaman aktif sedang dikecualikan (`$selected = []`), namun ratusan baris pada halaman lain masih terpilih! Komponen `selection-banner` sendiri sudah mengecek `@if ($selectAllMatching || $resolvedSelectedCount > 0)`.
2. **Perpindahan Halaman (`?page=2..N`)**:
   - Saat `$selectAllMatching === true` dan pengguna berpindah halaman (`gotoPage`, `nextPage`, `previousPage`), `WithCustomPagination::syncSelectionForCurrentPage()` mempertahankan `$selectAllMatching = true`, mengisi `$this->selected` dengan ID halaman aktif yang tidak termasuk `$this->excludedIds`, dan mengatur `$this->selectAll` secara akurat sehingga seluruh checkbox halaman 2..N otomatis tercentang.
3. **Model Pengecualian Per Baris (Gmail Exclusion)**:
   - Saat `$selectAllMatching === true` dan pengguna menghilangkan centang pada 1 baris tertentu, baris tersebut dimasukkan ke `$this->excludedIds` tanpa membatalkan seleksi pada halaman lain.
   - Highlight baris di Blade **WAJIB** memperhitungkan `$excludedIds`:
     ```php
     $isSelected = ($selectAllMatching && ! in_array((string) $row->id, $excludedIds ?? [], true))
         || in_array((string) $row->id, array_map('strval', $selected), true);
     ```
   - Setiap background job (`TrackedJob`), query service, dan fitur export yang menerima mode `ALL_MATCHING` **WAJIB** menyertakan `'excluded_ids' => $this->selectAllMatching ? $this->excludedIds : []` dan menerapkan `whereNotIn('<table.id>', $excludedIds)`.
4. **Penghitungan Jumlah & Validasi Seleksi**:
   - Gunakan helper `$this->hasBulkSelection()` dan `$this->effectiveSelectedCount($total)` dari `WithBulkAction` (JANGAN memakai `empty($this->selected)` atau `count($this->selected)` semata untuk validasi tombol bulk/modal/export).
   - Set `$this->totalData = $paginator->total();` di `render()`.



