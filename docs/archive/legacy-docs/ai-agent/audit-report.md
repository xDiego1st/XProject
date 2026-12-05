# Comprehensive Audit & Architecture Rationalization Report: AI Rules & Frontend Design Systems

**Project**: SELARAS Pekanbaru (`xDiego1st/StarterProjectLaravelLivewire`)  
**Audit Date**: 2026-10-11  
**Author / Role**: Senior Laravel Architect, Livewire Specialist, Frontend Architecture Consultant & AI Agent Configuration Engineer  
**Status**: Audit & Planning Phase (Zero Code / Schema Mutation)

---

## 1. Executive Summary

An in-depth technical audit was conducted on the SELARAS codebase to evaluate all existing AI agent rules, skill definitions, and dual frontend design systems (Public Portal vs. Admin Back-Office). 

### Key Findings
1. **Dual Heterogeneous Frontend Design Systems**:
   - **Public Portal & Applicant Wizard**: Powered by a combination of **Tailwind CSS 3.1**, **Vuexy** front-page components, **Bootstrap 5 (front-assets)**, and **Lenis Smooth Scroll**.
   - **Admin Back-Office**: Powered by **DashLite 3.x** (page skeleton, sidebar, navigation, table listings), **Trezo** (analytics widgets, timeline, charts, UI cards), and a massive **`custom.css`** (over 10,000 lines) that unifies Dark Mode and mobile responsiveness.
2. **AI Rules Disorganization & Fragmentation**:
   - 19 detailed rule files exist in [`.agents/rules/`](file:///Users/rasyidabdulhalim/Herd/SELARAS/.agents/rules/).
   - 8 identical duplicate rule files exist in [`docs/rules/`](file:///Users/rasyidabdulhalim/Herd/SELARAS/docs/rules/), creating maintenance drift.
   - Rules lack explicit scoping metadata: certain rules state `"Framework CSS proyek ini adalah Bootstrap 5 & DashLite (BUKAN Tailwind CSS)"`, which is accurate for the Admin panel but directly contradicts the Tailwind-powered Public Portal (`base-user.blade.php`).
3. **Agent Skills & Tool Coexistence**:
   - **UI UX Pro Max** (installed in `.agents/skills/ui-ux-pro-max`) provides elite design intelligence but defaults to modern standalone CSS/Tailwind stacks; it must be scoped so it does not inject Tailwind utility classes into DashLite admin views.
   - **Laravel Boost** (v2.10.3) provides backend API guidelines (`AGENTS.md`) and MCP tools (`database-query`, `search-docs`), which complement SELARAS domain rules without conflict.
   - **7 Specialized Livewire Skills** (`livewire-architecture`, `livewire-performance`, `livewire-dynamic-forms`, `livewire-security`, `livewire-testing`, `laravel-safe-refactoring`, `livewire-ui-ux-integration`) bridge the gap between general AI and SELARAS production idioms.

This document proposes a unified, layered architecture that eliminates rule contradictions, defines strict design system boundaries, and provides an actionable migration roadmap.

---

## 2. Existing Rules Inventory

Below is the complete inventory of all 19 rule files discovered in [`.agents/rules/`](file:///Users/rasyidabdulhalim/Herd/SELARAS/.agents/rules/):

| File Path | Core Purpose | Scope | Duplication / Conflict Status | Project-Specific Behavior | Recommendation | Potential Impact of Change |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `admin-action-scroll-highlight.md` | Auto-scrolls and pulses target card when table action clicked. | Admin / Livewire | Duplicated in `docs/rules/` | Critical for operator table-to-card workflow. | **Reorganize** to `admin/` | High: Agents could remove visual pulse feedback. |
| `admin-modal-design-standard.md` | Standardizes sticky header/footer, scrollable body, modal sizing. | Admin / Livewire | None | Explicitly exempts `dinamis-form` modals from rigid constraints. | **Reorganize** to `admin/` | High: Modifying without `dinamis-form` exemption breaks form builder. |
| `admin-table-dropdown-behavior.md` | Prevents table action dropdowns from clipping or stacking under rows. | Admin / DashLite | None | Fixes DashLite z-index trap & legacy `<div class="drodown">` typo. | **Reorganize** to `admin/` | Critical: Action menus could get clipped on short tables. |
| `badge-and-status-responsive.md` | Prevents long status text (e.g. LLTT SOP status) from overflowing on mobile. | Shared / UI | Duplicated in `docs/rules/` | Enforces `text-wrap` and mobile max-width. | **Reorganize** to `components/` | Moderate: Badges may break layout on 360px screens. |
| `button-gap.md` | Mandates `gap-3` inside and between buttons. Forbids `gap-1`, `gap-2`. | Admin / Bootstrap | None | Overly rigid: breaks compact toolbars. | **Merge** into button standards | Moderate: Allows flexible compact buttons without layout breakage. |
| `dark-mode-standardization.md` | Enforces DashLite `body.dark-mode` compatibility, bans inline white styles. | Admin / DashLite | None | Enforces dark mode variables for custom containers (`.df-sec`). | **Reorganize** to `admin/` | High: Light blinding boxes appear in dark mode if violated. |
| `form-spacing-and-fields.md` | Forbids decimal utilities (`p-3.5`, `gap-2.5`) in Bootstrap 5. | Admin / Bootstrap | **Conflicting** statement: claims "BUKAN Tailwind". | Critical for Bootstrap, but invalid for public Tailwind views. | **Reorganize & Clarify** Scope to Admin | Critical: Clarification prevents breaking public Tailwind views. |
| `map-picker-behaviour.md` | Governs 4 operational modes for Leaflet & MapLibre GL. | Shared / Telemetry | Duplicated in `docs/rules/` | Critical telemetry, debounce, and coordinate validation rules. | **Reorganize** to `components/` | Critical: Telemetry and armada tracking would break. |
| `mobile-first-responsive.md` | Breakpoint matrix (<768px, 768-1024px, >1024px), viewport standards. | Global | Duplicated in `docs/rules/` | Foundation rule for all mobile-first refactoring. | **Retain as Core Global** | Critical: Mobile responsiveness regression across all devices. |
| `modal-mobile-behaviour.md` | Full-screen modal on mobile, prevents background scroll leak. | Shared / Mobile | Duplicated in `docs/rules/` | Disables body scroll when modal open. | **Merge** with modal standards | Moderate: Double scrollbar bug on mobile. |
| `modal-scroll-lenis.md` | Prevents Lenis smooth scroll from hijacking modal wheel/touch. | Public / Lenis | None | Mandates `data-lenis-prevent="true"` on modal containers. | **Reorganize** to `public/` | Critical: Public modal body cannot be scrolled on desktop without this. |
| `responsive-form-layout.md` | Grid collapse to `col-12` on mobile, input heights, iOS 16px anti-zoom. | Shared / Forms | Duplicated in `docs/rules/` | Mandates 42px input height (Select2 36px) and 16px font on iOS. | **Reorganize** to `components/` | High: iOS auto-zooms and breaks layout if font < 16px. |
| `responsive-tabs.md` | Horizontal scrollable tabs with edge fade, prevents multi-line wrapping. | Shared / UI | Duplicated in `docs/rules/` | Prevents tab bar from occupying half of phone screen. | **Reorganize** to `components/` | Moderate: Tabs wrap into ugly 4-line blocks on mobile. |
| `route-breadcrumbs.md` | Requires registering breadcrumb in `breadcrumbs.php` for every named route. | Laravel / Routing | None | Prevents `Breadcrumb not found` fatal exceptions. | **Reorganize** to `laravel/` | Critical: Missing breadcrumbs throw 500 fatal exceptions. |
| `select2-requirement.md` | Mandates `<x-custom.forms.select2>`, forbids raw native `<select>`. | Admin / Forms | None | Standardizes searchable dropdown UX. | **Reorganize** to `components/` | Moderate: Inconsistent dropdown appearance. |
| `standard-table-and-grid-template.md` | Standardizes executive title block, stats icon, pill badges, and toolbar. | Admin / Livewire | None | Standardizes UI based on `SubmissionIndex` and `TableUserList`. | **Reorganize** to `admin/` | High: Admin pages look disjointed without consistent header/table format. |
| `step-badge-centering.md` | Fixes off-center step numbers (1, 2, 3) in circular badges. | Shared / UI | None | Forbids `.badge p-1`, mandates flex centering. | **Reorganize** to `components/` | Low: Minor visual polish issue. |
| `sweetalert.md` | Mandates SweetAlert2 (`Swal.fire`) instead of native `confirm()`. | Shared / Dialogs | None | Dispatches Alpine/browser event for confirmation dialogues. | **Reorganize** to `components/` | Moderate: Ugly browser popups vs branded modal alerts. |
| `table-and-viewmode.md` | Implements Dual View Mode (auto Grid on mobile, Table on desktop). | Admin / Livewire | Duplicated in `docs/rules/` | Enforces responsive toggle with LocalStorage memory. | **Reorganize** to `admin/` | High: Tables overflow horizontally on small screens without grid mode. |

---

## 3. Public Design System Analysis

The Public Portal serves two distinct user journeys:
1. **Public Information & Landing Pages** ([`resources/views/layouts/public.blade.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/resources/views/layouts/public.blade.php)): Unauthenticated citizens exploring services, news, FAQs, and tracking SPK/manifests.
2. **Citizen Booking & Applicant Portal** ([`resources/views/layouts/base-user.blade.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/resources/views/layouts/base-user.blade.php)): Authenticated applicants booking desludging services (`/superapp/booking`), viewing history, and managing subscriptions.

### Asset Composition & Architecture
* **Typography**: Google Fonts `Inter` (sans-serif) and `Outfit` (headings/branding).
* **CSS Assets in `public.blade.php`**:
  - `front-assets/css/bootstrap.min.css`: Base grid and components.
  - `front-assets/css/style.css`: Landing page hero, cards, and theme variables.
  - `resources/css/custom-style-public.css` (via Vite, 307 KB): Heavy public layout customizations.
  - `front-assets/css/select2.min.css`: Dropdown styling.
  - `front-assets/css/maplibre-gl.css`: Public map rendering.
* **CSS Assets in `base-user.blade.php`**:
  - `resources/css/app.css` (via Vite): **Tailwind CSS 3.1** preflight and utility classes.
  - `assets_vuexy/vendor/css/rtl/core.css` & `theme-default.css`: Vuexy wizard layout.
  - `assets_vuexy/vendor/css/pages/wizard-ex-checkout.css`: Multi-step checkout styling.
  - `assets_vuexy/vendor/libs/bs-stepper/bs-stepper.css`: Stepper indicator.
* **JavaScript Integrations**:
  - **Lenis Smooth Scroll** (`window.lenis`): Smooth inertia scrolling on landing pages. Requires `data-lenis-prevent="true"` on all modals.
  - **Swiper Bundle**: Touch carousel on testimonials and service banners.
  - **MapLibre GL / Leaflet**: Service coverage and coordinate selection.

### Component Taxonomy
* **Shared Public Components**: `<x-custom.forms.public-select2>`, Header navigation, Footer, WhatsApp floating CTA, Mobile Bottom Navigation bar.
* **Page-Specific Components**: `<x-booking.cycle-selector>`, IPAL tariff calculator, Retribusi schedule picker, Legacy customer claim wizard.

---

## 4. Admin DashLite & Trezo Design System Analysis

The Admin Back-Office ([`resources/views/layouts/base.blade.php`](file:///Users/rasyidabdulhalim/Herd/SELARAS/resources/views/layouts/base.blade.php)) manages operational modules: LLTT Dispatching, Armada Tracking, IPLT Reception, Invoicing, IAM, and System Configuration.

### Template Ownership Matrix

| UI Region / Feature | Owning Framework | Core Classes & Selectors | Asset Source |
| :--- | :--- | :--- | :--- |
| **Page Root & Shell** | **DashLite 3.x** | `.nk-body`, `.nk-app-root`, `.nk-main`, `.nk-wrap` | `assets/css/dashlite.css` |
| **Sidebar & Primary Navigation** | **DashLite 3.x** | `.nk-sidebar`, `.nk-menu`, `.nk-menu-item`, `.nk-menu-link` | `assets/css/dashlite.css` |
| **Header Toolbar & Profile Menu** | **DashLite 3.x** | `.nk-header`, `.nk-quick-nav`, `.user-card` | `assets/css/dashlite.css` |
| **Data Tables & List Views** | **DashLite 3.x** | `.nk-tb-list`, `.nk-tb-item`, `.nk-tb-col`, `.nk-tb-actions` | `assets/css/dashlite.css` |
| **Form Spacing & Grid System** | **Bootstrap 5** | `.row`, `.col-*`, `.g-3`, `.form-group`, `.form-control` | DashLite Bootstrap 5 bundle |
| **Analytical Widgets & Stat Cards** | **Trezo** | `.card-bg-gradient`, `.trezo-stat-widget`, `.metric-card` | `resources/css/style.css` (Trezo) |
| **Timeline & Step Trackers** | **Trezo** | `.timeline-item`, `.timeline-badge`, `.process-tracker` | `resources/css/style.css` (Trezo) |
| **Charts & Vector Maps** | **Trezo / Libs** | ApexCharts wrappers, JSVectorMap | `assets/css/apexcharts.css`, `jsvectormap.css` |
| **Dark Mode Reconciliation** | **Custom Glue** | `body.dark-mode .df-sec`, `body.dark-mode .nk-tb-item` | `resources/css/custom.css` (10,000+ lines) |
| **Dual View Mode (Grid/List)** | **Custom Glue** | `.view-mode-grid`, `.view-mode-table`, `.card-view-item` | `resources/css/custom.css` |

### CSS Overlap & Specificity Friction
1. **Trezo vs. DashLite Variables**: Both templates define `--bs-*` root variables (Trezo in `resources/css/style.css` and DashLite in `dashlite.css`). `custom.css` acts as the tie-breaker by using high specificity or `!important` to force DashLite's color tokens on table rows and Trezo's tokens on card widgets.
2. **Dark Mode Mechanism**: DashLite toggles Dark Mode via `body.dark-mode`, whereas Trezo uses `[data-bs-theme=dark]`. `custom.css` maps `body.dark-mode` to Trezo's component selectors (`.dark-mode .df-sec`), ensuring seamless theme switching.

---

## 5. UI UX Pro Max & Laravel Boost Integration Analysis

### UI UX Pro Max Evaluation
* **Role**: Design System Intelligence, color palette generator, WCAG accessibility evaluator, typography pair recommender, and animation skeleton generator.
* **Activation**: Discovered automatically by Antigravity at `.agents/skills/ui-ux-pro-max/SKILL.md`. Executed via `python3 .agents/skills/ui-ux-pro-max/scripts/search.py`.
* **Risk & Coexistence Rule**:
  - UI UX Pro Max includes built-in stacks (`html-tailwind`, `react`, `vue`, etc.).
  - **RULE**: When generating UI guidance for the **Public Portal**, query `--stack html-tailwind`.
  - **RULE**: When generating UI guidance for the **Admin Panel**, query with `--domain ux` or `--domain color`, but **do not** use modern React or standalone Tailwind output. Translate token values to DashLite / Bootstrap classes (`bg-primary`, `.nk-tb-list`, `p-3`).

### Laravel Boost Evaluation
* **Role**: Backend architecture standards, Eloquent optimization, and real-time MCP tooling.
* **Activation**: Configured in `boost.json` (`"agents": ["copilot", "antigravity"]`) and `.agents/mcp_config.json`. Rules loaded via `AGENTS.md`.
* **Coexistence Rule**:
  - Boost governs PHP, testing, security, and Livewire server lifecycle.
  - Boost guidelines in `AGENTS.md` explicitly avoid dictating frontend styling templates, leaving frontend design authority to SELARAS rules and UI UX Pro Max.

---

## 6. Contradictions, Duplication, and Risks

### Confirmed Conflicts (Must Be Resolved)

1. **The "Bukan Tailwind" Contradiction**:
   - `form-spacing-and-fields.md` states: `"Framework CSS proyek ini adalah Bootstrap 5 & DashLite (BUKAN Tailwind CSS)"`.
   - `package.json` installs `tailwindcss` ^3.1.0, and `base-user.blade.php` imports `resources/css/app.css` (compiled with Tailwind).
   - **Resolution**: Re-scope this rule strictly to Admin views (`.nk-*`, `layouts/base.blade.php`), and document that the Public Portal legitimately utilizes Tailwind CSS.

2. **File Duplication Drift**:
   - 8 identical rule files exist in both `.agents/rules/` and `docs/rules/`.
   - Edits made to one folder leave the other stale, causing version divergence.
   - **Resolution**: Consolidate `.agents/rules/` as the single active source of truth. Convert `docs/rules/` into a documentation index that points to `.agents/rules/`.

3. **Rigid Button Gap Constraint**:
   - `button-gap.md` mandates `gap-3` on ALL buttons and button containers globally, forbidding `gap-1` or `gap-2`.
   - On mobile tables and compact action bars, `gap-3` (16px) causes button groups to break into vertical stacks or overflow cards.
   - **Resolution**: Allow `.btn-group-sm` or `.action-toolbar` to use `gap-2` while retaining `gap-3` for primary form action bars.

### Potential Risks (Mitigated via Clear Standards)

1. **Lenis Scroll Hijack on Public Modals**:
   - Lenis captures document wheel events. If an agent creates a new modal without `data-lenis-prevent="true"`, desktop users cannot scroll the modal.
   - Mitigated by retaining `modal-scroll-lenis.md`.
2. **Select2 Livewire DOM Dehydration**:
   - Select2 mutates the DOM. When Livewire updates, Select2 events can detach.
   - Mitigated by retaining `select2-requirement.md` and using `<x-custom.forms.select2>` with `wire:ignore`.

---

## 7. Proposed Directory Structure

To ensure clean discovery by Google Antigravity while maintaining organized separation of concerns, the following structure is proposed:

```
.agents/
├── mcp_config.json                 # Antigravity MCP Server Configuration
├── rules/                          # Hierarchical Rules Directory (Auto-discovered)
│   ├── 00-global/                  # Global Safety & Responsive Rules
│   │   ├── safety-and-integrity.md # No destructive commands, Git protection, Pint
│   │   └── mobile-first-matrix.md  # Breakpoint matrix, viewport standards, touch targets
│   ├── 10-public/                  # Public Portal Design Rules
│   │   ├── public-design-system.md # Tailwind 3, Outfit/Inter typography, front-assets
│   │   └── modal-scroll-lenis.md   # Lenis scroll isolation for public modals
│   ├── 20-admin/                   # Admin Back-Office Design Rules
│   │   ├── dashlite-trezo-core.md  # DashLite shell + Trezo widgets + custom.css hierarchy
│   │   ├── dark-mode-standard.md   # body.dark-mode compliance, no static inline white
│   │   ├── table-and-viewmode.md   # Dual view mode (Grid on mobile, Table on desktop)
│   │   ├── table-dropdown-menu.md  # DashLite z-index and clipping prevention
│   │   ├── modal-design-admin.md   # Sticky header/footer (exempts dinamis-form)
│   │   └── form-spacing-admin.md   # Bootstrap integer spacing (no decimals), input heights
│   ├── 30-components/              # Shared Component Standards
│   │   ├── select2-standards.md    # Select2 wrapper requirements & wire:ignore
│   │   ├── map-picker-telemetry.md # 4-mode map architecture (Picker, Preview, Tracking, History)
│   │   ├── responsive-tabs.md      # Edge-fade horizontal scrolling tabs
│   │   ├── badges-and-steppers.md  # Badge wrapping & flex-centered step numbers
│   │   └── sweetalert-dialogs.md   # Swal.fire event dispatching
│   └── 40-laravel/                 # Framework Architecture Rules
│       ├── route-breadcrumbs.md    # diglactic/laravel-breadcrumbs mandatory registration
│       └── livewire-syntax.md      # Livewire 4 attributes (#[Locked], #[Computed], dispatch)
└── skills/                         # On-Demand Agent Skills (Auto-discovered)
    ├── livewire-architecture/      # Component design & boundaries
    ├── livewire-performance/       # Profiling, payload size, N+1 prevention
    ├── livewire-dynamic-forms/     # Metadata-driven DinamisForm engine
    ├── livewire-security/          # Authorization, #[Locked], IDOR prevention
    ├── livewire-testing/           # Automated PHPUnit test development
    ├── laravel-safe-refactoring/   # Dependency mapping & zero-regression protocol
    ├── livewire-ui-ux-integration/ # Blade components & Tailwind/Alpine integration
    └── ui-ux-pro-max/              # Design system & WCAG intelligence
```

---

## 8. Proposed Rule & Skill Responsibilities

```
┌────────────────────────────────────────────────────────────────────────┐
│                        LAYER 1: GLOBAL RULES                           │
│  .agents/rules/00-global/ (Safety, Mobile Matrix, Working Principles)  │
└───────────────────────────────────┬────────────────────────────────────┘
                                    │
         ┌──────────────────────────┴──────────────────────────┐
         ▼                                                     ▼
┌─────────────────────────────────┐   ┌─────────────────────────────────┐
│     LAYER 2: PUBLIC RULES       │   │      LAYER 3: ADMIN RULES       │
│  .agents/rules/10-public/       │   │  .agents/rules/20-admin/        │
│  - Tailwind CSS 3.1             │   │  - DashLite 3.x Skeleton        │
│  - Vuexy Wizard Layout          │   │  - Trezo Analytics Widgets      │
│  - Lenis Modal Scroll Shield    │   │  - Bootstrap 5 Spacing (No Dec) │
│  - Mobile Bottom Bar            │   │  - DashLite Table Z-Index Trap  │
└────────────────┬────────────────┘   └────────────────┬────────────────┘
                 │                                     │
                 └──────────────────┬──────────────────┘
                                    ▼
┌────────────────────────────────────────────────────────────────────────┐
│                  LAYER 4: SHARED COMPONENT RULES                       │
│  .agents/rules/30-components/ (Select2, Maps, Tabs, Badges, SweetAlert)│
└───────────────────────────────────┬────────────────────────────────────┘
                                    │
                                    ▼
┌────────────────────────────────────────────────────────────────────────┐
│               LAYER 5: ON-DEMAND DOMAIN SKILLS (L4)                    │
│  .agents/skills/ (Architecture, Performance, Forms, Security, Testing) │
└───────────────────────────────────┬────────────────────────────────────┘
                                    │
                                    ▼
┌────────────────────────────────────────────────────────────────────────┐
│              LAYER 6: EXTERNAL AI ENGINES & TOOLING                    │
│  - Laravel Boost MCP (database-query, search-docs, browser-logs)       │
│  - UI UX Pro Max CLI (Palettes, Typography Pairs, Accessibility Audits)│
└────────────────────────────────────────────────────────────────────────┘
```

---

## 9. Migration Plan

The proposed migration plan reorganizes files into clear layers without losing any project-specific behavior:

| Current File | Proposed Destination | Action | Rationale | Conflicts / Dependencies | Risk Level | Verification Procedure |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `.agents/rules/mobile-first-responsive.md` | `.agents/rules/00-global/mobile-first-matrix.md` | **Reorganize** | Foundation rule applicable across both Public and Admin. | None | Low | Verify Antigravity loads rule on any file edit. |
| `.agents/rules/modal-scroll-lenis.md` | `.agents/rules/10-public/modal-scroll-lenis.md` | **Reorganize** | Applicable only where Lenis smooth scroll is active (`public.blade.php`). | Depends on `window.lenis`. | Low | Verify public modal scrolls cleanly on desktop. |
| `.agents/rules/dark-mode-standardization.md` | `.agents/rules/20-admin/dark-mode-standard.md` | **Reorganize** | Governs DashLite `body.dark-mode` admin theme. | Depends on DashLite CSS classes. | Low | Verify admin components render correctly in dark mode. |
| `.agents/rules/admin-table-dropdown-behavior.md` | `.agents/rules/20-admin/table-dropdown-menu.md` | **Reorganize** | Prevents DashLite table clipping and stacking traps. | Depends on `.nk-tb-list`. | Low | Test 1-row table action dropdown on admin view. |
| `.agents/rules/table-and-viewmode.md` | `.agents/rules/20-admin/table-and-viewmode.md` | **Reorganize** | Admin table dual-view mode (Grid on mobile, Table on desktop). | Uses custom.css view-mode classes. | Low | Toggle view mode on mobile viewport (<768px). |
| `.agents/rules/admin-modal-design-standard.md` | `.agents/rules/20-admin/modal-design-admin.md` | **Reorganize** | Standardizes admin modals with explicit `dinamis-form` exemption. | Preserves dinamis-form exemption. | Low | Verify admin modals & dynamic form modals open cleanly. |
| `.agents/rules/admin-action-scroll-highlight.md` | `.agents/rules/20-admin/action-scroll-highlight.md` | **Reorganize** | Admin table-to-card pulse animation. | Livewire scroll target classes. | Low | Click action in admin table and verify scroll. |
| `.agents/rules/form-spacing-and-fields.md` | `.agents/rules/20-admin/form-spacing-admin.md` | **Reorganize & Clarify** | Restrict "no decimal utilities" rule strictly to Admin Bootstrap/DashLite. | Clarifies scope vs Tailwind public views. | Medium | Verify admin forms retain integer classes and public forms allow Tailwind. |
| `.agents/rules/button-gap.md` | `.agents/rules/30-components/button-spacing.md` | **Merge & Refine** | Relaxes rigid `gap-3` to allow `gap-2` in compact toolbars. | Prevents mobile toolbar wrapping. | Medium | Check mobile button toolbars on both admin and public. |
| `.agents/rules/step-badge-centering.md` | `.agents/rules/30-components/badges-and-steppers.md` | **Merge** | Combines with `badge-and-status-responsive.md`. | None | Low | Inspect circular numbers (1, 2, 3) in stepper wizards. |
| `.agents/rules/badge-and-status-responsive.md` | `.agents/rules/30-components/badges-and-steppers.md` | **Merge** | Prevents status badges from breaking cards on mobile. | Combined with stepper badge rules. | Low | Check long status badges on phone screen. |
| `.agents/rules/modal-mobile-behaviour.md` | `.agents/rules/30-components/modal-mobile-standards.md` | **Reorganize** | Fullscreen / bottom-sheet behavior on mobile. | Applicable to both public and admin. | Low | Open modal on 375px mobile viewport simulator. |
| `.agents/rules/select2-requirement.md` | `.agents/rules/30-components/select2-standards.md` | **Reorganize** | Select2 component wrapper & Livewire `wire:ignore`. | Uses `<x-custom.forms.select2>`. | Low | Test searchable dropdown in Livewire form. |
| `.agents/rules/map-picker-behaviour.md` | `.agents/rules/30-components/map-picker-telemetry.md` | **Reorganize** | 4-mode map architecture (Picker, Preview, Tracking, History). | Leaflet 1.9.4 & MapLibre GL 4.7.1. | Low | Verify coordinate picker and armada tracker. |
| `.agents/rules/responsive-tabs.md` | `.agents/rules/30-components/responsive-tabs.md` | **Reorganize** | Horizontal scrolling tabs with edge fade. | CSS overflow & fade indicators. | Low | Scroll tabs horizontally on mobile screen. |
| `.agents/rules/sweetalert.md` | `.agents/rules/30-components/sweetalert-dialogs.md` | **Reorganize** | Mandates Swal.fire instead of native confirm. | SweetAlert2 library. | Low | Trigger delete confirmation dialogue. |
| `.agents/rules/route-breadcrumbs.md` | `.agents/rules/40-laravel/route-breadcrumbs.md` | **Reorganize** | Mandatory breadcrumb registration. | `diglactic/laravel-breadcrumbs`. | Low | Add new test route and verify breadcrumb requirement. |
| `docs/rules/*` (8 duplicate files) | `docs/rules/README.md` | **Retire & Point** | Replace 8 duplicate files with a single README pointing to `.agents/rules/`. | Eliminates maintenance divergence. | Low | Verify no external scripts depend on `docs/rules/*.md`. |

---

## 10. Validation Checklist

Use this checklist during and after implementing the migration plan:

- [ ] **Directory Integrity**: Confirm `.agents/rules/` contains the categorized sub-folders (`00-global/`, `10-public/`, `20-admin/`, `30-components/`, `40-laravel/`).
- [ ] **Discovery Verification**: Verify that Antigravity discovers rules across all sub-directories.
- [ ] **Scope Clarity**: Confirm `form-spacing-admin.md` explicitly scopes itself to Admin DashLite views and does not forbid Tailwind in Public views.
- [ ] **Exemption Preservation**: Confirm `modal-design-admin.md` preserves the strict exemption for `dinamis-form` modals.
- [ ] **Duplicate Elimination**: Confirm `docs/rules/` duplicates are replaced by a single pointer document to prevent drift.
- [ ] **UI UX Pro Max Coexistence**: Confirm UI UX Pro Max is instructed to query `--stack html-tailwind` for Public views and avoid standalone Tailwind output for Admin views.
- [ ] **Zero Code Mutation**: Confirm zero application source files, CSS, JS, Blade layouts, routes, or database tables were modified during the audit.
- [ ] **Git Cleanliness**: Run `git status` and `git diff` to ensure only the planned configuration files were created.
