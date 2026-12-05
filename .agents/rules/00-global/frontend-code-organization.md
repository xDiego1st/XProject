# FRONTEND CODE ORGANIZATION & SEPARATION RULES

**Priority:** MANDATORY  
**Scope:** Entire Laravel Application  
**Stack:** Laravel 13, Livewire 4, Alpine.js, Vite, JavaScript, CSS

## 1. CORE PRINCIPLE

Keep Blade templates clean, readable, and focused on presentation.

Do not place large JavaScript or CSS implementations directly inside Blade files.

Every implementation must follow separation of concerns.

## 2. BLADE RULES

Blade files are responsible for:

- HTML structure.
- Rendering components.
- Displaying server-provided data.
- Conditional rendering.
- Livewire directives.
- Simple Alpine.js interactions.
- Reusable component composition.

Blade MUST NOT become a container for large JavaScript applications.

Avoid:
- Large inline script blocks.
- Large inline style blocks.
- Business logic.
- Complex data transformations.
- Repeated JavaScript functions.
- Duplicated CSS declarations.
- Complex authorization calculations.

## 3. JAVASCRIPT RULES

All substantial JavaScript must be stored in:

`resources/js/`

Organize JavaScript by responsibility and module.

Example:

```text
resources/js/
├── app.js
├── components/
│   ├── modal.js
│   ├── dropdown.js
│   └── select.js
├── modules/
│   ├── users/
│   ├── iam/
│   └── dashboard/
└── utils/
```

Requirements:

1. Use ES modules and explicit imports/exports.
2. Avoid unnecessary global variables.
3. Avoid duplicate event listeners.
4. Clean up event listeners when necessary.
5. Use delegated events when appropriate.
6. Prevent initialization from running multiple times.
7. Follow existing Alpine.js and Livewire integration patterns.
8. Do not introduce another JavaScript framework without approval.

## 4. CSS RULES

Substantial styles must be stored in:

`resources/css/`

Organize styles by component and module.

Avoid:
- Large inline style blocks.
- Duplicated CSS.
- Unnecessary `!important`.
- Unscoped selectors that affect unrelated modules.
- Styling that conflicts with the existing design system.

Prefer reusable design tokens and component styles.

## 5. ALLOWED INLINE IMPLEMENTATIONS

Short, local Alpine.js interactions are permitted.

Examples:
- Toggle dropdown.
- Toggle visibility.
- Simple tabs.
- Expand/collapse.
- Local component state.

Large interactions, reusable behavior, complex event handling, and third-party integrations must be extracted into dedicated modules.

## 6. LIVEWIRE SEPARATION

Use Livewire for:
- Database interactions.
- Server-side validation.
- Business operations.
- Authorization.
- Data persistence.

Use Alpine.js or JavaScript for:
- Modal open/close.
- Local UI state.
- Animations.
- Client-side interactions.
- Temporary visual states.

Do not trigger Livewire requests merely to perform simple client-side visual interactions.

## 7. THIRD-PARTY LIBRARIES

Initialize third-party libraries in dedicated JavaScript modules.

Examples:
- Select2.
- Chart.js.
- MapLibre.
- Data visualization libraries.
- Rich text editors.
- Date pickers.

Requirements:
- Initialize only when the corresponding element exists.
- Avoid duplicate initialization.
- Handle Livewire DOM updates.
- Clean up instances when necessary.
- Avoid global initialization on every page when not required.

## 8. VITE INTEGRATION

Follow the existing Vite configuration.

Use explicit entry points or a deliberate shared application bundle.

Do not introduce unnecessary entry points for every small component.

Avoid importing the same library multiple times.

Verify production build compatibility after changing imports or asset structure.

## 9. AUTHORIZATION

Never implement authorization only in JavaScript or Blade.

Frontend visibility may use server-side permission-aware components.

Backend operations must always enforce authorization independently.

Never expose sensitive data to the browser merely because a component is hidden.

## 10. EXISTING CODE

Before editing:

1. Inspect the existing asset structure.
2. Inspect Vite configuration.
3. Inspect app.js and app.css.
4. Identify existing reusable components.
5. Follow existing conventions.
6. Avoid unnecessary file movement.
7. Preserve working functionality.

Do not reorganize the entire frontend without a clear technical reason.

## 11. COMPLETION CHECKLIST

- [ ] Blade contains presentation, not large scripts.
- [ ] JavaScript is extracted appropriately.
- [ ] CSS is organized appropriately.
- [ ] No duplicated event listeners.
- [ ] No unnecessary global variables.
- [ ] Livewire and Alpine responsibilities are separated.
- [ ] Third-party libraries initialize safely.
- [ ] Existing design system is preserved.
- [ ] Vite production build succeeds.
- [ ] Playwright regression tests pass.

**FINAL RULE: Blade is a presentation layer, not a dumping ground for JavaScript, CSS, or business logic.**

