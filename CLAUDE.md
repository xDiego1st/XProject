# xProject — Claude Code Instruction Entrypoint

> **Single Source of Truth (SSOT):** Do NOT duplicate project rules here. Always load and obey the canonical governance files imported below.

@AGENTS.md
@.agents/rules/index.md

## Mandatory Operating Mandate for Claude Code

1. **PRD = Business Requirements; Global Rules = Implementation Standards.** Both are mandatory on every task (PRD authoring, planning, feature build, CRUD, modal, form, filter, dashboard, bugfix, refactoring, UI enhancement), even when the PRD does not mention them.
2. **Non-Negotiable UI/UX Baseline:**
   - **Rule 1 (Confirmations):** SweetAlert2 ONLY (`$confirmAction`, `$confirmBulkAction`, `WithSweetAlert`). Zero `window.confirm()`, `wire:confirm`, `window.alert()`, or redundant Yes/No modals.
   - **Rule 2 (Success & Operational Feedback):** ToastMagic ONLY (`WithSweetAlert::alertMessage*` -> `toastMagic`, `ToastMagic::success(...)` before redirects, `window.toastMagic.success(...)` in JS). Zero dead `sweet-alert`/`toast`/`alert` dispatches or `window.ToastMagic.show()`.
   - **Rule 3 (Selects):** Searchable Select2 via `<x-custom.forms.select2>` (`'type' => 'select2'` in `filterFields()`) with a **verified working Clear (`X`) button** (`allowClear: true`, non-empty `placeholder`, blank `<option value=""></option>`, anti-reopen guard, non-overlapping hitbox, full Livewire/reset sync). Zero native `<select>` outside documented exceptions (`.bulk-select-wrap`, `<x-custom.table.pagination>`).
   - **Rule 4 & 5:** Standard client-side Dual-Theme modals & mandatory Reusable Component check (`docs/standards/09-Mandatory-UI-UX-And-PRD-Governance-Standard.md`).
3. **Mandatory 7-Gate PRD Protocol:** Execute **Gates 1–7** on every PRD/feature task and output the **Gate 7 Final Compliance Report Table** (`PASS / FAIL / N/A` with evidence). Any `FAIL` blocks task completion.
