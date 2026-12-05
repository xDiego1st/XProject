# Pengujian & Quality Assurance Custom Table Pagination

Pengujian otomatis dibangun untuk menjamin tidak adanya regresi dan mencegah munculnya pagination liar di masa mendatang.

---

## 1. Automated Test Suites

### A. `Tests\Feature\CustomTablePaginationTest`
Menguji perilaku fungsional komponen dan backend trait:
- `test_with_custom_pagination_trait_has_standardized_properties_and_methods`: Memverifikasi properti `$show = [10, 25, 50, 100, 250]`, default `$perPage = 10`, serta ketersediaan method `updatedPerPage()` dan `jumpToPage()`.
- `test_updated_per_page_resets_pagination_page`: Menguji bahwa perubahan `$perPage` otomatis me-reset halaman ke 1 dan memperbarui data tabel.
- `test_canonical_pagination_view_renders_data_range_and_total`: Memverifikasi bahwa rentang data (1–10 dari 100) dan selector per-page tampil di browser.
- `test_navigation_goto_page_updates_page_and_active_state`: Menguji navigasi antar halaman mengubah slice data dan status aktif tombol.
- `test_jump_to_page_helper_navigates_correctly`: Menguji helper navigasi lompat ke halaman tertentu.
- `test_empty_paginator_renders_clean_empty_message_without_errors`: Menguji kondisi data kosong (`total = 0`) menampilkan pesan "Tidak ada data".
- `test_single_page_paginator_renders_active_page_and_disabled_controls`: Menguji kondisi halaman tunggal menampilkan tombol navigasi nonaktif dengan benar.
- `test_multiple_paginators_operate_independently`: Menguji dua paginator berbeda dalam satu Livewire component (`userPage` dan `logPage`) beroperasi secara independen tanpa saling mempengaruhi.

### B. `Tests\Feature\CustomTablePaginationEnforcementTest`
Menguji arsitektur dan penegakan standar:
- `test_canonical_pagination_components_and_views_exist`: Memastikan file komponen canonical dan view tersedia.
- `test_legacy_pagination_links_delegates_to_canonical_custom`: Memastikan view legacy tidak memuat script inline Select2/jQuery dan mendelegasikan ke view canonical.
- `test_vendor_livewire_bootstrap_delegates_to_canonical_custom`: Memastikan Livewire bootstrap pagination view resmi mengarah ke canonical custom.
- `test_with_custom_pagination_has_sidak_standard_show_options`: Memverifikasi opsi per-page standar.
- `test_no_wild_unstandardized_pagination_links_in_views`: Static check pemindaian seluruh file Blade di `resources/views/livewire` untuk memastikan tidak ada pemanggilan `->links()` tanpa argumen view atau di luar standar resmi.

---

## 2. Menjalankan Pengujian

Jalankan perintah berikut di terminal:
```bash
vendor/bin/phpunit tests/Feature/CustomTablePaginationTest.php tests/Feature/CustomTablePaginationEnforcementTest.php
```

Hasil:
```text
OK (13 tests, 38 assertions)
```
