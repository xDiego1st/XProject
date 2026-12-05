# xProject — GitHub Copilot Workspace Instructions

> **Single Source of Truth (SSOT):** Before planning or modifying code, always read `AGENTS.md`, `.agents/rules/index.md`, and `docs/standards/09-Mandatory-UI-UX-And-PRD-Governance-Standard.md`.

## Governance Principle

**PRD defines business requirements. Global project rules define implementation standards. Both MUST be satisfied automatically on every task (PRD creation/implementation, CRUD, modals, forms, filters, dashboards, bugfixes, refactoring, UI updates), even when not explicitly restated in the prompt.**

## Non-Negotiable UI/UX Baseline

1. **SweetAlert2 for ALL Confirmations** (`.agents/rules/30-components/sweetalert-dialogs.md`):
   - Mandatory for delete, bulk actions (`bulkButton`), remove, cancel, approve/reject (without form inputs), reset, restore, revoke, consequential status changes, and destructive actions.
   - Use `$confirmAction`, `$confirmBulkAction`, or `WithSweetAlert`. Never use `window.confirm()`, `wire:confirm`, `window.alert()`, or redundant pure Yes/No modals. Valid Swal v9 icons: `'warning' | 'error' | 'success' | 'info' | 'question'` (never `'danger'`).
2. **ToastMagic for ALL Success & Operational Notifications** (`.agents/rules/30-components/toastmagic-notifications.md`):
   - Use `WithSweetAlert::alertMessageSuccess/Error/Warning/Info` (`toastMagic`), `ToastMagic::success(...)` facade before redirects, or lowercase `window.toastMagic.success(...)` in JS (never `window.ToastMagic.show()`).
   - Never dispatch dead events (`sweet-alert`, `toast`, `alert`, `swal:alertto`), `WithCustomTraits::alertMessage()`, `NioApp.Toast`, or premature success toasts.
3. **Searchable Select2 + Working Clear (`X`) Button for ALL `<select>` Elements** (`.agents/rules/30-components/select2-standards.md`):
   - Use canonical `<x-custom.forms.select2>` (`minimumResultsForSearch: 0`, `dropdownAutoWidth: false`, `width: '100%'`, `dropdownParent` in modals, `wire:ignore`, `38px` height) and `'type' => 'select2'` in `filterFields()` with `:filterFields="$this->filterFields()"`.
   - Clear (`X`) must work end-to-end: `allowClear: true`, non-empty `placeholder`, blank `<option value=""></option>`, anti-reopen guard (`select2:unselecting`/`select2:opening`), non-overlapping clear hitbox, and Livewire/reset/cascading sync. Never dispatch destructive global `reinitSelect2`.
   - Only narrow exceptions: `.bulk-select-wrap` (`data-search="off"`) and `<x-custom.table.pagination>` `perPage`.
4. **Standard Modals, Component Reuse, Dual-Theme & Safety**:
   - Open form/detail modals client-side (`0ms`); inspect the Reusable Component Registry in `docs/standards/09-Mandatory-UI-UX-And-PRD-Governance-Standard.md` before writing new markup; enforce 5 Quad-Ancestor Dark Mode, `wire:target` + `style="display: none;"`, strict CSP (`@nonce`, zero inline `onclick`/`onchange`), and never alter existing DB passwords or run destructive DB commands.

## Mandatory 7-Gate PRD Compliance Protocol

Always execute **Gates 1–7** (`Read Rules` -> `Inspect Components` -> `Map PRD to UI/UX Standards` -> `Implementation Plan` -> `Implementation` -> `Compliance Validation` -> `Final Compliance Report Table [PASS/FAIL/N/A with evidence]`). Never mark work complete if any standard is `FAIL`.
