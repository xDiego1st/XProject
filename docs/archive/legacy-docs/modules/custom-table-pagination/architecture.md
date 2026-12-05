# Arsitektur Custom Table Pagination System SIDAK

## 1. Single Source of Truth (SSOT)

Sebelum refactor, pagination tersebar dalam dua format:
1. `resources/views/layouts/pagination-links.blade.php` (dengan inline Select2, jQuery, dan `@push('scripts')`).
2. Template bawaan Livewire `{{ $data->links() }}` yang memanggil Tailwind SVG di dalam tema Bootstrap DashLite.

### Solusi Arsitektur Baru:
```mermaid
graph TD
    A["Developer / Blade View"] --> B{"Metode Pemanggilan"}
    B -->|Komponen Reusable| C["<x-custom.table.pagination :paginator='$records' />"]
    B -->|links('layouts.pagination-custom')| D["resources/views/layouts/pagination-custom.blade.php"]
    B -->|Legacy links('layouts.pagination-links')| E["resources/views/layouts/pagination-links.blade.php"]
    B -->|Default Livewire links()| F["resources/views/vendor/livewire/bootstrap.blade.php"]

    C --> D
    E -->|Mendelegasikan| D
    F -->|Mendelegasikan| D
    D --> G["Engine Rendering Baku SIDAK (Visual, Theme, Responsive, a11y)"]
```

## 2. Multi-Theme Adaptation Engine

Pagination SIDAK dibangun menggunakan token CSS adaptif:
- **Light Mode**: Latar tombol `#ffffff`, garis batas `#e2e8f0`, teks `#475569`.
- **Dark Mode**: Menggunakan 5 Quad-Ancestor Selectors (`.dark-mode`, `[data-theme="dark"]`, `[data-bs-theme="dark"]`, `html.dark-mode`, `body.dark-mode`): latar tombol `#192534`, border `#2b3d52`, teks `#cbd5e1`.
- **Blue Super App Theme**: Active page background `var(--bs-primary, #0971fe)`.
- **Emerald Theme**: Active page background otomatis mengikuti `var(--bs-primary, #0fac81)`.

## 3. Livewire State & Lifecycle Integration

- **Debounced Search**: Text search menggunakan `debounce.350ms` dan memicu `updatedTextSearch()` yang mereset halaman ke 1.
- **Page Size Change**: Ketika `$perPage` berubah, hook `updatedPerPage()` di `WithCustomPagination` otomatis memanggil `resetPage()` dan `resetSelect()`.
- **Multiple Paginators**: Parameter `page-name` (misalnya `dbStatsPage`, `tempPage`, `eventsPage`) memastikan navigasi satu tabel tidak mempengaruhi paginator tabel lainnya.
