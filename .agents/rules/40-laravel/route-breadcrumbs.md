# Route and Breadcrumb Policy

## Scope & Target
- **Scope**: All HTTP web routes (`routes/web.php`, `routes/*.php`) and breadcrumb declarations (`routes/breadcrumbs.php`).
- **Package**: `diglactic/laravel-breadcrumbs`.

---

## 1. Context & Architectural Constraint

This project strictly utilizes `diglactic/laravel-breadcrumbs` to manage breadcrumb trails across all backend and admin views. If a named route is accessed without a corresponding breadcrumb registration, the view renderer throws a runtime exception:
`BreadcrumbsViewException: Breadcrumb not found with name "xyz"`.

---

## 2. Mandatory Rules

1. **Always Register Breadcrumbs for New Routes**:
   - Whenever you create a new named route in `routes/web.php` (or module route files), you **MUST** immediately register a matching breadcrumb definition in `routes/breadcrumbs.php` using the exact same route name.

2. **Breadcrumb Definition Structure**:
   ```php
   use Diglactic\Breadcrumbs\Breadcrumbs;
   use Diglactic\Breadcrumbs\Generator as BreadcrumbTrail;

   // Parent trail
   Breadcrumbs::for('admin.module.index', function (BreadcrumbTrail $trail) {
       $trail->parent('admin.dashboard');
       $trail->push('Nama Modul', route('admin.module.index'));
   });

   // Nested child trail
   Breadcrumbs::for('admin.module.create', function (BreadcrumbTrail $trail) {
       $trail->parent('admin.module.index');
       $trail->push('Tambah Data', route('admin.module.create'));
   });
   ```

3. **Verification**:
   - Before completing any task that adds or renames routes, check `routes/breadcrumbs.php` to ensure zero missing breadcrumb definitions.
