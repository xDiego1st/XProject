---
name: dashlite-trezo-core
description: "Core architecture standard for DashLite 3.x shell, Trezo widgets, and custom.css glue in the Admin Back-Office (layouts/base.blade.php)."
---

# Admin Back-Office Core Architecture: DashLite & Trezo Standards

This rule governs all administrative, operational, dispatching, and system management views in **SELARAS Pekanbaru** rendered via `layouts/base.blade.php`.

---

## 1. Framework Authority & Component Ownership
1. **DashLite 3.x (Structural Authority)**:
   - Owns the page shell: `.nk-body`, `.nk-app-root`, `.nk-main`, `.nk-wrap`.
   - Owns navigation and sidebar: `.nk-sidebar`, `.nk-menu`, `.nk-menu-item`, `.nk-menu-link`.
   - Owns table listings: `.nk-tb-list`, `.nk-tb-item`, `.nk-tb-col`, `.nk-tb-actions`.
   - Owns header toolbar: `.nk-header`, `.nk-quick-nav`.
2. **Trezo Template (Widget & Presentation Authority)**:
   - Owns metric cards, analytics stat decks, and gradient headers: `.card-bg-gradient`, `.metric-card`.
   - Owns timeline and tracking widgets: `.timeline-item`, `.timeline-badge`.
   - Owns charts and vector maps: ApexCharts wrappers and JSVectorMap.
3. **Custom CSS Glue (`resources/css/custom.css`)**:
   - Reconciles Dark Mode between DashLite and Trezo.
   - Houses mobile responsiveness overrides and Dual View Mode (Grid vs. Table).
   - Never overwrite or discard `resources/css/custom.css`.

---

## 2. Admin CSS Class Conventions
- **Bootstrap 5 Classes**: Admin views use standard Bootstrap 5 grid and utility classes (`.row`, `.col-12`, `.col-md-6`, `.g-3`).
- **No Tailwind Injections in DashLite Tables**: Do NOT replace DashLite table structures (`.nk-tb-list`) with generic Tailwind `<table>` tags unless refactoring the entire component.
- **Integer Utility Spacing**: Always use integer spacing classes (`p-3`, `px-4`, `mb-3`, `gap-3`). Never use decimal classes (`p-3.5`, `gap-2.5`) on Bootstrap/DashLite views.
