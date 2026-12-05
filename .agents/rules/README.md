# AI Rules Architecture & Governance Guide

This directory contains domain-scoped rules for AI assistants (Antigravity and pair programming agents) working on **SELARAS Pekanbaru**.

---

## 🏛️ Directory Structure

```
.agents/rules/
├── index.md                        # Master index mapping file globs to rule files
├── README.md                       # Architecture & governance guide (this file)
├── 00-global/                      # Cross-cutting integrity and mobile foundation
│   ├── safety-and-integrity.md     # Code formatting, zero destructive DB commands, Git safety
│   └── mobile-first-matrix.md      # Breakpoints, touch targets, anti auto-zoom, safe areas
├── 10-public/                      # Public Citizen Portal (Tailwind CSS 3.1)
│   ├── public-design-system.md     # Tailwind 3.1 palette, Outfit/Inter typography, Vuexy conventions
│   └── modal-scroll-lenis.md       # Lenis scroll conflict prevention for public modals
├── 20-admin/                       # Admin Back-Office (DashLite + Trezo + custom.css)
│   ├── dashlite-trezo-core.md      # Dual-template asset hierarchy and color system
│   ├── dark-mode-standard.md       # Dark mode body.dark-mode standards
│   ├── form-spacing-admin.md       # Bootstrap 5 integer spacing (bans decimal utilities)
│   ├── modal-design-admin.md       # Admin gradient headers, pill buttons (dinamis-form exempted)
│   ├── table-dropdown-menu.md      # Fixes DashLite z-index clipping & Popper placement
│   ├── table-and-viewmode.md       # Grid (<768px) and Table (≥768px) dual view modes
│   └── action-scroll-highlight.md  # 5-step target protocol, smooth scroll, pulse glow
├── 30-components/                  # Shared interactive widgets & components
│   ├── select2-standards.md        # Mandatory Select2 dropdown rules & dynamic reinit
│   ├── map-picker-telemetry.md     # 4-mode Leaflet/MapLibre engine (Picker, Preview, Tracking, History)
│   ├── responsive-tabs.md          # Horizontal scrollable tabs with edge fade indicators
│   ├── badges-and-steppers.md      # Status tags and circular step badge flex centering
│   ├── button-spacing.md           # Default gap-3 with permitted compact toolbar gap-2
│   ├── modal-mobile-standards.md   # Drawer/bottom sheet mode, virtual keyboard avoidance
│   ├── sweetalert-dialogs.md       # SweetAlert2 confirmations (bans native confirm)
│   ├── standard-table-and-grid-template.md # Master UI table/grid template (submission-index standard)
│   └── responsive-form-layout.md   # Form grid collapse, camera capture, touch targets
└── 40-laravel/                     # Backend framework and routing policies
    └── route-breadcrumbs.md        # Mandatory breadcrumb registration for named routes
```

---

## 📐 Dual-Frontend Architecture Contract

SELARAS uses two distinct frontend styling systems that must never be conflated:

1. **Public Citizen Portal (`10-public`)**:
   - Layouts: `layouts/public.blade.php`, `layouts/base-user.blade.php`
   - Framework: **Tailwind CSS 3.1** via Vite (`resources/css/app.css` & `custom-style-public.css`)
   - Scrolling: **Lenis Smooth Scroll**
   - Rules: Adhere to standard Tailwind utility classes, modern sans typography (Outfit/Inter).

2. **Admin Back-Office (`20-admin`)**:
   - Layouts: `layouts/base.blade.php`, `layouts/app.blade.php`
   - Framework: **DashLite** (`dashlite.css`, Bootstrap 5) + **Trezo** (`resources/css/style.css`) + **`custom.css`** (10,000+ lines)
   - Rules: Must use Bootstrap 5 integer spacing utilities (`p-3`, `gap-3`). Decimal classes (`p-2.5`, `p-3.5`) are forbidden in Admin views.

---

## 🔒 Safety & Enforcement
- Before writing code, inspect `.agents/rules/index.md`.
- Never execute destructive artisan commands (`migrate:fresh`, `db:wipe`, `migrate:reset`).
- Run `vendor/bin/pint --dirty --format agent` on modified PHP files before finishing.
