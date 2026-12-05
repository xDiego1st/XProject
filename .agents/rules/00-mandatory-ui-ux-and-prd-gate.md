---
trigger: glob
globs: "**/resources/views/**/*.blade.php, **/resources/js/**/*.js, **/resources/css/**/*.css, **/app/Livewire/**/*.php, **/app/Platform/**/*.php, **/app/Extensions/**/*.php, **/app/Modules/**/*.php, **/docs/**/*.md"
description: "Mandatory UI/UX engineering standards (SweetAlert2 confirmations, ToastMagic notifications, searchable Select2 with working Clear X button, client-side modals, component reuse) and 7-Gate PRD compliance protocol."
---

# xProject Mandatory UI/UX Enforcement & 7-Gate PRD Compliance Rule

> **GOVERNANCE PRINCIPLE:** **PRD mendefinisikan kebutuhan bisnis. Global project rules mendefinisikan standar implementasi. Keduanya WAJIB dipenuhi secara otomatis.**
> Full specification & Reusable Component Registry: `docs/standards/09-Mandatory-UI-UX-And-PRD-Governance-Standard.md` | Master Index: `.agents/rules/index.md`.

---

## 1. Non-Negotiable UI/UX Rules (Quick Implementation Blueprint)

### RULE 1 — SweetAlert2 for ALL Confirmations (`.agents/rules/30-components/sweetalert-dialogs.md`)
- **FORBIDDEN**: `window.confirm()`, `wire:confirm`, `wire:confirm.prompt`, `window.alert()`, `onclick="return confirm..."`, and pure Yes/No custom confirmation modals (`<x-confirmation-modal>`, `<x-ui.modal.confirm>`, `<x-shared.modals.confirmation>`).
- **MANDATORY**: Use canonical SweetAlert2 helpers on delete, **bulk actions (`bulkButton`)**, remove, cancel, approve/reject (without form inputs), reset, restore, revoke, high-consequence status toggles, and destructive actions:
  ```blade
  {{-- Client-side zero-roundtrip confirmation (CSP-safe Alpine magic) --}}
  <button type="button"
      @click.prevent="$confirmAction($wire, 'deleteItem', {{ $item->id }}, 'Yakin ingin menghapus data ini?', true)"
      class="btn btn-sm btn-outline-danger">
      <em class="icon ni ni-trash"></em>
  </button>

  {{-- Bulk action confirmation (MANDATORY on every bulk toolbar) --}}
  <button type="button"
      @click.prevent="$confirmBulkAction($wire, 'Yakin ingin memproses data terpilih?')"
      wire:loading.attr="disabled" wire:target="bulkButton"
      class="btn btn-sm btn-primary rounded-3">
      <span wire:loading.remove wire:target="bulkButton">Terapkan</span>
      <span wire:loading wire:target="bulkButton" style="display: none;">
          <span class="spinner-border spinner-border-sm me-1"></span>Memproses...
      </span>
  </button>
  ```
- **Compatibility Guard (`Swal v9.17.2`)**: Valid icons are ONLY `'warning' | 'error' | 'success' | 'info' | 'question'` (**NEVER** `'danger'`). Use `reverseButtons: true`, `onClose` + `purgeOrphanedBackdrops()`, 5 Quad-Ancestor Dark Mode (`.swal2-title` `#f1f5f9`), and single-listener guard (`window.__swalConfirmListenersInstalled`).
- **Valid Modal Exceptions**: `<x-custom.modal.navigation-confirmation />`, 6-digit OTP modal, Sudo password prompt, or multi-field approval/rejection notes modal (NEVER stack `wire:confirm` inside it).

### RULE 2 — ToastMagic for ALL Success & Operational Notifications (`.agents/rules/30-components/toastmagic-notifications.md`)
- **FORBIDDEN**: Black-holed events (`$this->dispatch('sweet-alert', ...)`, `'toast'`, `'alert'`, `'swal:alertto'`), `WithCustomTraits::alertMessage()`, `NioApp.Toast`, `Swal.mixin({ toast: true })`, `window.alert()`, and uppercase `window.ToastMagic.show()` (`TypeError`).
- **MANDATORY**: Trigger ToastMagic ONLY after backend confirms success:
  ```php
  // 1. Livewire action (no redirect) — use App\Traits\WithSweetAlert
  $this->alertMessageSuccess('Berhasil Disimpan', 'Data berhasil disimpan ke sistem.');
  $this->alertMessageError('Gagal Memproses', 'Terjadi kesalahan saat menyimpan data.');

  // 2. Controller or Livewire redirect (navigate: true)
  \Devrabiul\ToastMagic\Facades\ToastMagic::success('Berhasil', 'Perubahan tersimpan.');
  return $this->redirectRoute('admin.module.index', navigate: true);
  ```
  ```javascript
  // 3. Client-side JS / Alpine (lowercase singleton ONLY)
  window.toastMagic?.success('Berhasil', 'Tindakan selesai dijalankan.');
  ```
- Keep form validation inline (`@error('field')`); reserve SweetAlert2 for confirmations, NOT ToastMagic.

### RULE 3 — Searchable Select2 with Working Clear (`X`) Button (`.agents/rules/30-components/select2-standards.md`)
- **FORBIDDEN**: Native HTML `<select>` in forms, modals, filters (`'type' => 'select'` in `filterFields()`), or settings; disabling search (`minimumResultsForSearch: Infinity` / `data-search="off"`) outside documented exceptions; `dropdownAutoWidth: true`; ad-hoc page Select2 scripts; destructive global `$this->dispatch('reinitSelect2')`.
- **MANDATORY**: Always reuse `<x-custom.forms.select2>` (and `'type' => 'select2'` in `filterFields()`, passing `:filterFields="$this->filterFields()"` — NEVER `:component="$this"`):
  ```blade
  <x-custom.forms.select2
      model="categoryId"
      label="Kategori"
      placeholder="Pilih Kategori..."
      :data="$categoryOptions"
      :allow-clear="true"
  />
  ```
- **Working Clear (`X`) Contract**:
  1. `allowClear: true` + non-empty `placeholder` string (prevents Select2 v4.0.x `TypeError: placeholder.id`).
  2. Single `<select>` MUST have an empty-text `<option value=""></option>` first child (never duplicate `['value' => '', 'label' => '...']` in `:data`).
  3. Block auto-reopen on clear (`select2:unselecting`/`select2:clearing` -> `select2:opening` `e.preventDefault()`).
  4. Hitbox safety: `.select2-selection__clear` (`right: 32px; z-index: 3`) must never sit under `.select2-selection__arrow` (`right: 6px; width: 24px`); `.select2-selection__rendered` must have `width: 100%; padding-right: 48px`.
  5. Full sync on Clear, `resetFilter()`, `$this->reset()`, multi-select, and dependent cascading selects (`$wire.set` + `select2:sync-values`).
- **Narrow Exceptions Only**: (a) `.bulk-select-wrap` bulk action dropdown (`data-search="off"`, `minimumResultsForSearch: Infinity`, `allowClear: false`), (b) `<x-custom.table.pagination>` compact `perPage`.

### RULE 4 & RULE 5 — Standard Modals & Component Reuse First
- Open form/detail modals client-side (`data-bs-toggle="modal"` / Alpine) when no server fetch is required; close via server event `$this->dispatch('close-...-modal')` only after validation/persistence succeeds. Never hardcode inline light backgrounds (`#ffffff`, `#f8fafc`).
- Always reuse: `<x-custom.table.{executive-header,header-action-button,header-more-item,card,toolbar,filter-panel,selection-banner,trash-banner,empty-state,pagination}>`, `<x-custom.tabs.{scrollable-nav,tab-pill}>`, `<x-custom.cards.metric-card>`, `<x-custom.badge.live-status>`, `<x-custom.forms.select2>`, `<x-custom.shimmer.*>`, `<x-custom.job-progress-overlay>`, `<x-custom.import.*>`.

---

## 2. Mandatory Gate 6 & Gate 7 Completion Protocol

Before claiming ANY UI/feature/PRD task is done, verify Gate 6 (0 `wire:confirm`/`window.confirm`/`alert`, SweetAlert on confirmations & bulk actions, ToastMagic on success with 0 dead `sweet-alert` dispatches, 0 native `<select>`, working Select2 search + Clear `X` + reset sync, client-side modals, Dual-Theme 5 Quad-Ancestors, `wire:target` + `style="display: none;"`, strict CSP `@nonce` & zero inline `onclick`/`onchange`) and include **Gate 7 — Final Compliance Report**:

| Standard | Compliance | Evidence |
| :--- | :---: | :--- |
| SweetAlert2 Confirmations | PASS / FAIL / N/A | File & component/method |
| ToastMagic Notifications | PASS / FAIL / N/A | File & dispatch/facade |
| Select2 Search | PASS / FAIL / N/A | File & `<x-custom.forms.select2>` |
| Select2 Clear (`X`) & Reset Sync | PASS / FAIL / N/A | Markup, `allowClear`, sync & test evidence |
| Modal Standard | PASS / FAIL / N/A | File, trigger & Dual-Theme check |
| Reusable Components | PASS / FAIL / N/A | Reused `<x-custom.*>` references |
| Dual-Theme & Loading States | PASS / FAIL / N/A | 5 Quad-Ancestors & `wire:target` check |

> **HARD STOP:** Any `FAIL` blocks completion. Any `N/A` requires explicit justification.
