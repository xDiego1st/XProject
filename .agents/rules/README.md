# AI Rules Architecture & Governance Guide — xProject (`ProjectStarter v2.1`)

This directory contains domain-scoped engineering standards for AI coding agents (Antigravity, Codex, Claude Code, Cursor, GitHub Copilot) and engineers working on **xProject (`ProjectStarter v2.1`)**.

> **Note on Legacy Domain References:** Some retained rule files originated from predecessor municipal systems (SELARAS / SIDAK) and contain legacy module names in examples. Their core technical, UI/UX, Dual-Theme, Livewire 4, and performance rules remain authoritative for **xProject** unless superseded by [`AGENTS.md`](file:///AGENTS.md) or [`docs/standards/09-Mandatory-UI-UX-And-PRD-Governance-Standard.md`](file:///docs/standards/09-Mandatory-UI-UX-And-PRD-Governance-Standard.md).

---

## 🏛️ Multi-Agent Single-Source-of-Truth (SSOT) Architecture

1. **Primary Root Rule (`AGENTS.md`, strictly `< 24 KB`)**: Always loaded by Antigravity, OpenAI Codex, and Laravel Boost; contains the Non-Negotiable UI/UX Baseline, Mandatory 7-Gate PRD Compliance Protocol, and core Laravel/Livewire/safety standards.
2. **One-Level-Deep Auto-Loaded Glob Rule (`.agents/rules/00-mandatory-ui-ux-and-prd-gate.md`)**: Uses valid Antigravity `trigger: glob` frontmatter so UI/Livewire/Extension/PRD work automatically loads canonical SweetAlert2, ToastMagic, Select2 + Clear (`X`), Modal, and Gate 6/7 rules.
3. **Thin Cross-Agent Bridges (Zero Duplication)**:
   - `CLAUDE.md` -> imports `@AGENTS.md` and `@.agents/rules/index.md` for Claude Code.
   - `.cursor/rules/00-xproject-mandatory-standards.mdc` -> `alwaysApply: true` pointer for Cursor.
   - `.github/copilot-instructions.md` -> workspace pointer for GitHub Copilot.
4. **Domain Rule Library (`.agents/rules/{00-global,10-public,20-admin,30-components,40-laravel}/`)**: Deep technical blueprints indexed in `.agents/rules/index.md`:

```text
.agents/rules/
├── 00-mandatory-ui-ux-and-prd-gate.md     # Auto-loaded Antigravity glob rule (UI/UX + Gates 6–7)
├── index.md                               # Master scope & path-glob mapping
├── README.md                              # Architecture & governance guide (this file)
├── 00-global/                             # Cross-cutting safety, mobile, CSP/frontend, smart sidebar
│   ├── safety-and-integrity.md
│   ├── mobile-first-matrix.md
│   ├── frontend-code-organization.md
│   └── dynamic-sidebar-navigation.md
├── 10-public/                             # Guest / optional Public Portal standards (if enabled)
│   ├── public-design-system.md
│   └── modal-scroll-lenis.md
├── 20-admin/                              # Admin Back-Office (layouts/base.blade.php, DashLite/Bootstrap 5)
│   ├── dashlite-trezo-core.md
│   ├── dark-mode-standard.md
│   ├── livewire-ui-rules.md
│   ├── client-vs-server-boundary.md
│   ├── interactive-matrix-and-dark-mode.md
│   ├── form-spacing-admin.md
│   ├── modal-design-admin.md
│   ├── table-dropdown-menu.md
│   ├── table-and-viewmode.md
│   ├── action-scroll-highlight.md
│   ├── admin-scroll-guarantee.md
│   ├── mobile-sidebar-toggle.md
│   ├── sidebar-counter-invalidation.md
│   ├── user-activity-log-monitoring.md
│   └── progressive-shimmer-and-query-performance.md
├── 30-components/                         # Canonical interactive components & feedback widgets
│   ├── sweetalert-dialogs.md              # RULE 1: SweetAlert2 for ALL confirmations
│   ├── toastmagic-notifications.md        # RULE 2: ToastMagic for ALL operational notifications
│   ├── select2-standards.md               # RULE 3: Searchable Select2 + Working Clear (X)
│   ├── bulk-action-and-table-select2.md
│   ├── bulk-action-scheduler-task-standard.md
│   ├── standard-table-and-grid-template.md
│   ├── executive-header-actions.md
│   ├── responsive-tabs.md
│   ├── badges-and-steppers.md
│   ├── button-spacing.md
│   ├── dropdown-anti-clipping.md
│   ├── livewire-loading-states.md
│   ├── modal-mobile-standards.md
│   ├── responsive-form-layout.md
│   ├── import-wizard-standard.md
│   └── map-picker-telemetry.md
└── 40-laravel/                            # Routing, breadcrumbs & testing credential safety
    ├── route-breadcrumbs.md
    └── testing-password-safety.md
```

---

## 📐 Frontend Layout & Styling Contract (Actual xProject Architecture)

1. **Admin & Platform Back-Office (`resources/views/layouts/base.blade.php`)**:
   - **Assets**: Vite `@vite(['resources/css/app.css', 'resources/css/vendor.css', 'resources/js/app.js'])`, DashLite Bootstrap 5 (`vendor.css` loaded **after** `app.css`), `bundle.js` (jQuery 3.7, Bootstrap 5, Select2 v4.0.x, SweetAlert2 v9.17.2), and `ToastMagic` (`v2.6.0`).
   - **Rules**: Use Bootstrap 5 integer spacing (`p-3`, `gap-3`, `mb-3`; never decimal utilities like `p-2.5` in Admin views), 5 Quad-Ancestor Dark Mode Selectors, strict CSP (`@nonce`, zero inline `onclick`/`onchange`), and canonical `<x-custom.*>` components.
2. **Guest, Auth & Onboarding (`resources/views/layouts/guest.blade.php`)**:
   - **Assets**: Vite `app.css`, `auth.css`, `app.js`, `auth-ui.js`, and `ToastMagic`. Does **not** load `bundle.js` or `vendor.css`.
   - *(Note: `10-public/` rules remain preserved for downstream projects that add a public citizen portal; `layouts/app.blade.php` is a legacy Jetstream shell and must not be used for new xProject pages.)*

---

## 🔒 Safety & Enforcement
- Always execute **Gates 1–7** (`AGENTS.md` + `docs/standards/09-Mandatory-UI-UX-And-PRD-Governance-Standard.md`) on every PRD or feature task.
- Never execute destructive artisan commands (`migrate:fresh`, `db:wipe`, `migrate:reset`) or mutate existing DB passwords.
- Run `vendor/bin/pint --dirty --format agent` on modified PHP files before finishing.
