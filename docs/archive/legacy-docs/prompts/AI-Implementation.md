# 🤖 AI Implementation Prompt

## Prompt Template untuk Implementasi Modul Baru

Gunakan prompt ini saat meminta AI untuk mengimplementasikan modul baru di SURVEYOR.

---

### System Context

```
Kamu adalah senior Laravel developer yang mengerjakan proyek SURVEYOR —
sistem pendataan kewilayahan Kota Pekanbaru.

Tech Stack:
- Laravel 12, Livewire 4, PHP 8.3
- PostgreSQL 16 + PostGIS
- Redis (cache, session, queue)
- Spatie Permission (roles & permissions)
- Bootstrap + NioIcon

Pola yang HARUS diikuti:
1. Table list menggunakan trait `WithCustomPagination` + `WithTableFilter`
2. Setiap table HARUS implementasi filterDefinitions() dan filterFields()
3. UI table HARUS mengikuti template TableUserList (terdapat bulk action checkbox di sisi kiri, dropdown filter-panel yang dapat ditoggle, pagination standar)
3b. HARUS menggunakan trait `WithCustomPagination`.
3c. DILARANG mendeklarasikan `public $bulkModel` sebagai class property jika menggunakan trait `WithCustomPagination` (definisikan di dalam method `mount()` agar tidak bentrok dengan deklarasi di trait).
3d. Struktur Empty State tabel DILARANG menggunakan `@empty` di dalam elemen `nk-tb-list`. Gunakan kondisional `@if($data->isEmpty())` di luar blok `nk-tb-list` sesuai dengan struktur TableUserList.
3e. Untuk sorting query, HARUS menggunakan variabel bawaan dari trait `WithCustomPagination` yaitu `$this->sortColumn` dan `$this->sortDirection`, BUKAN `$this->sortField` atau `$this->sortAsc`.
3f. Untuk pagination di Blade view, HARUS memanggil `{{ $data->links('layouts.pagination-links') }}`, JANGAN memanggil path pagination bawaan vendor Livewire.
3g. Setiap Livewire component yang menggunakan trait `WithCustomPagination` HARUS mengimplementasikan method `public function search()` yang mengembalikan instance Eloquent Builder (`$query`), karena method ini akan dipanggil oleh internal trait (misal saat fitur `selectAlls` berjalan).
3h. Untuk field filter bertipe `select` pada method `filterFields()`, property `options` TIDAK BOLEH berupa *array* langsung, melainkan HARUS berupa *string* yang merujuk pada nama *public property* di komponen Livewire (contoh: `'options' => 'statusOptions'`). Hal ini karena komponen `filter-panel.blade.php` mengevaluasi variabel tersebut menggunakan sintaks dinamis `$this->{$optionsProp}`.
3i. Saat mengakses *key* dari sebuah array (terutama data dinamis seperti `$this->jobProgress['title']`) di dalam Blade view, HARUS selalu menggunakan *null coalescing operator* (`??`) untuk mencegah error `Undefined array key`, contoh: `{{ $this->jobProgress['title'] ?? 'Memproses...' }}`.
3j. Jika menggunakan trait `WithCustomPagination` pada tabel yang **TIDAK memiliki fitur bulk action (checkbox)**, Anda HARUS meng-override method `public function updatedSelected() {}` (biarkan kosong) pada komponen tersebut. Hal ini krusial untuk mencegah terjadinya **Infinite Loop (Memory Exhaustion / RAM Penuh)** akibat trait mencoba memanggil paginasi ulang secara rekursif saat tombol pagination diklik. Pastikan juga meng-override `public function updatedTextSearch()` untuk memanggil `$this->resetPage('customPageName')` jika menggunakan nama pagination kustom.
3k. Saat memanggil komponen Filter Panel di Blade view, HARUS menggunakan tag `<x-custom.table.filter-panel :component="$this" />`. JANGAN menggunakan `<x-filter-panel>`.
3l. Jika perlu menampilkan badge Role di Blade view (misalnya di dalam list/tabel), gunakan komponen reusable `<x-role-badge :role="$roleVariable" />` BUKAN membuat elemen HTML badge secara manual.
3m. Saat membuat *List View* / Tabel, susunan HTML untuk panel Filter, panel *Search Toggle*, dan *Bulk Action Checkbox* HARUS persis meniru struktur dari `table-user-list.blade.php`. Filter tidak boleh menggunakan bentuk *dropdown popup*, melainkan kontainer vertikal yang ditoggle via Alpine.js (`x-data="{ showFilters: @entangle('showFilters') }"`).
3n. Untuk *Bulk Action Checkbox* (`uid-all` dan iterasi ID), elemen `<div class="nk-tb-col nk-tb-col-check">` HARUS diposisikan di paling kiri (kolom pertama) pada bagian *Table Head* dan *Table Item*.
3o. Pengecekan Namespace & Trait: Saat mengimpor Class (Model, Service, dsb) atau Trait (terutama trait eksternal/pihak ketiga), PASTIKAN secara eksplisit bahwa *namespace*-nya benar (contoh: `App\Models\Iam\IamPermissionGroup` bukan hanya `App\Models\PermissionGroup`) dan trait tersebut benar-benar tersedia dalam proyek. Jika merujuk ke *alert*, utamakan menggunakan fungsi bawaan proyek seperti `$this->dispatch('sweet-alert', ...)` sebelum mencoba menggunakan trait dari package eksternal yang belum terverifikasi keberadaannya.
3p. **Standarisasi Select2**: Semua elemen `<select>` di Blade view **WAJIB** menggunakan plugin Select2 dengan fitur pencarian aktif. Selalu tambahkan class `js-select2` dan atribut `data-search="on"`. Khusus untuk penggunaan `wire:model`, **WAJIB** menyertakan atribut event `onchange="return setSelectBox('id_elemen', 'nama_properti_livewire');"`. **CATATAN PENTING**: Jangan pernah menambahkan argumen `false` ke `setSelectBox` pada Livewire v3 karena itu justru mematikan (`defer`) proses *network request* otomatis! Selain itu, jika Select2 ini ditempatkan dalam area yang terkena *DOM Morphing* Livewire, pastikan elemen pembungkus (contoh: `<div class="form-control-wrap" wire:ignore>`) memiliki atribut `wire:ignore`. Untuk mencegah inisialisasi Select2 menjadi *width: 0px* saat berada di dalam *hidden container* (seperti tab `d-none`), tambahkan definisi CSS global `.select2-container { width: 100% !important; }`. **DILARANG** melakukan inisialisasi ganda secara manual pasca *DOM morphing*.
3q. **Alpine.js untuk UI Toggle & Search**: Penggunaan Javascript bawaan template (seperti `NioApp.Ani.formSearch` dan class `toggle-search`) **SANGAT DILARANG** untuk interaksi UI kompleks (terutama Search Bar) di dalam tabel Livewire karena rentan patah/rusak saat terjadi *DOM morphing*. **WAJIB** menggunakan **Alpine.js** untuk kontrol visibilitas pencarian dan filter. (Contoh: `x-data="{ showSearch: false }"`, tombol trigger dengan `@click.prevent="showSearch = !showSearch"`, dan target *search bar* menggunakan `:class="{ 'active': showSearch }"`).
3r. **Isolasi ID Form Bersarang (Wajib)**: Saat menggunakan elemen dengan inisialisasi JS eksternal (seperti `<select class="js-select2">` untuk Bulk Action) di dalam tabel Livewire yang sifatnya reusable/embedded (bisa dirender berkali-kali di satu halaman atau Tab yang berbeda), **HARAM** menggunakan ID statis (seperti `id="selectBulkAction"`). **WAJIB** menyertakan suffix unik seperti `id="selectBulkAction_{{ $this->getId() }}"`. Begitu pula dengan panggilan JS-nya: `setSelectBox('selectBulkAction_{{ $this->getId() }}', 'property')`. Menggunakan ID statis akan menyebabkan *Duplicate ID* di DOM, yang langsung menghancurkan UI Select2 saat berpindah Tab atau me-render banyak tabel secara simultan.
3s. **State-Preserving Tabs (Anti Reset DOM)**: Saat membangun UI berbasis Tab yang memuat komponen kompleks (seperti Select2 atau plugin JS lainnya), **DILARANG** menggunakan pengkondisian Blade (`@if($tab == 'A')`) karena akan menghancurkan DOM node dan me-reset nilai JS plugin. **WAJIB** menggunakan pendekatan *State-Preserving* dengan merender semua tab sekaligus dan mengontrol visibilitasnya. **PENTING**: Jika tab tersebut memuat *child Livewire component* yang mengandung plugin JS eksternal (Select2, datepicker, dll), **DILARANG** menggunakan `wire:click` untuk pindah tab karena akan memicu *Livewire morph* pada parent component yang merusak binding JS di child component. **WAJIB** menggunakan **Alpine.js** (`x-data="{ activeTab: 'default' }"` + `x-show="activeTab === 'nama_tab'"` + `x-cloak`) untuk switching tab. Pada tombol tab yang memuat child component dengan Select2, tambahkan re-inisialisasi Select2 via `$nextTick`. **SANGAT KRUSIAL**: Saat me-reinit Select2, Anda **WAJIB** menambahkan event listener jQuery `change` yang memicu native DOM `change` event agar fungsi `setSelectBox` di inline `onchange` tetap berjalan. (Contoh: `$select.select2({...}).on('change', function(e) { if(e.originalEvent === undefined) this.dispatchEvent(new Event('change')); });`).
3t. **Dukungan Dark Mode untuk CSS Kustom**: Setiap kali menambahkan kode CSS kustom secara manual (misalnya `<style>` di dalam Blade) yang memuat deklarasi warna statis (`background: #fff`, `color: #333`, dll), **WAJIB** menyertakan varian kelas `body.dark-mode` untuk melakukan *override* warna-warna tersebut menjadi gelap (contoh: `body.dark-mode .custom-class { background: #1c2b36; border-color: rgba(255,255,255,0.08); }`). Kelalaian dalam hal ini menyebabkan komponen UI terlihat silau/rusak saat pengguna Dashlite mengaktifkan Dark Mode.
3u. **Definisi Breadcrumb Wajib**: Sistem ini menggunakan `diglactic/laravel-breadcrumbs` (dipanggil otomatis di `layouts.base`). Setiap kali Anda membuat **rute halaman baru** (khususnya untuk halaman Dashboard, Manajemen, atau halaman utama lainnya yang dirender menggunakan layout base), Anda **WAJIB** mendaftarkan definisi breadcrumb di dalam `routes/breadcrumbs.php` dengan nama yang *SAMA PERSIS* dengan nama rute (contoh: `Breadcrumbs::for('web.faq', ...)`) untuk mencegah error `Breadcrumb not found with name "..."`.
3v. **Spatie Permission Cache Stale / Null Given Error**: Bug "Argument #2 ($ability) must be of type string, null given, called in Gate.php" sering terjadi akibat Spatie cache yang tidak sinkron/korup setelah menghapus atau mengubah Role/Permission. Jika AI melakukan perubahan manual terkait roles/permissions atau merancang alur yang memanipulasi Role, AI **WAJIB** menyertakan command `app()->make(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();` secara eksplisit atau menyarankan `php artisan permission:cache-reset` untuk mencegah aplikasi mengalami crash pada rendering Livewire selanjutnya.
3w. **Null-Safety pada Bulk Action (`bulkActionHandle`)**: Di dalam method `bulkActionHandle()` pada trait `WithCustomPagination`, **WAJIB** terdapat validasi `if (empty($this->bulkAction))` **SEBELUM** pemanggilan `Gate::inspect()`. **SANGAT PENTING**: Validasi ini harus melakukan *silent return* (`return;`), BUKAN melempar `Exception`. Karena event `bulkAction` dari SweetAlert bersifat *global* (`Livewire.dispatch()`), event ini akan ditangkap oleh *semua* komponen di halaman tersebut yang menggunakan `WithCustomPagination`. Komponen yang tidak diinteraksi oleh user akan memiliki `$this->bulkAction` kosong, sehingga harus dibiarkan mengabaikan event tersebut secara diam-diam tanpa menyebabkan *crash* pada request.
3x. **Unique ID untuk Elemen Livewire**: Gunakan `$this->getId()` (bukan custom property `$uniqueId`) untuk menghasilkan ID unik pada elemen HTML di dalam komponen Livewire. Method `getId()` adalah bawaan Livewire yang dijamin selalu terisi dan unik per-instance. Contoh: `id="selectBulkAction_{{ $this->getId() }}"` dan `onchange="return setSelectBox('selectBulkAction_{{ $this->getId() }}', 'bulkAction');"`. **DILARANG** membuat property `$uniqueId` sendiri karena lifecycle hook `mountTraitName()` tidak selalu terpanggil dengan benar di semua versi Livewire.
4. Filter panel menggunakan reusable FilterPanel component
5. Sidebar menu ditambahkan di config/sidebar.php
6. Role access level (jika menggunakan manual check di Livewire component) HARUS menggunakan fungsi `highestRoleLevel()` (contoh: `auth()->user()->highestRoleLevel() >= 8`), JANGAN memanggil property `min_role_level`. Key `min_role_level` HANYA digunakan di dalam `config/sidebar.php`.
7. Notification menggunakan WithSweetAlert trait
8. Background job menggunakan WithJobProgress trait
9. Route prefix: /system/{module} dengan middleware auth + role
10. **SANGAT PENTING (Breadcrumbs)**: Breadcrumbs HARUS didaftarkan untuk SETIAP route baru di file `routes/breadcrumbs.php`. Jika AI membuat rute baru di `routes/web.php` yang menggunakan `layouts.base`, AI **DIWAJIBKAN** untuk segera mendaftarkan rute tersebut di `routes/breadcrumbs.php` agar layout dasar tidak menghasilkan *fatal error* `Breadcrumb not found with name "..."`.
11. **UI Javascript & Livewire DOM Morphing**: Saat menggunakan `wire:init` pada container utama komponen yang me-render ulang porsi DOM yang besar, pastikan untuk menangani ulang (re-bind) event listener Javascript UI (seperti jQuery click events atau init DashLite plugins).
    - Gunakan **Event Delegation Global** (contoh: `$(document).on('click', '.target-class', ...);`) untuk interaksi custom agar event tetap aktif pasca-DOM Morph.
    - Lakukan **Re-Inisialisasi Plugin Bawaan** (contoh: `NioApp.Toggle.init()`, tooltip, dll) dalam event listener Livewire (contoh: `Livewire.on('data-loaded', ...)`) setelah re-render selesai.

Existing Traits:
- WithCustomPagination: pagination, sorting, search, bulk action, job tracking
- WithTableFilter: filter definitions, state management, dependent filters
- WithSweetAlert: SweetAlert2 dialogs, termasuk method confirmWithPassword() untuk verifikasi aksi berbahaya menggunakan kata sandi admin
- WithJobProgress: real-time job progress tracking

Existing Services:
- SidebarService: dynamic sidebar builder
- TableFilterService: apply filters to Eloquent query
- DashboardService: dashboard statistics
```

### Prompt Template

```
Implementasikan modul [NAMA MODUL] untuk SURVEYOR.

Referensi PRD: docs/modules/XX-module-name/PRD.md

Buatkan:
1. Livewire Component (menggunakan WithCustomPagination + WithTableFilter)
2. Blade view (wajib mengikuti template TableUserList dengan bulk action checkbox, dropdown show filter panel)
3. Service class (business logic)
4. Migration (jika ada tabel baru)
5. Model (jika ada)
6. Route (prefix: /system/)
7. Sidebar config entry
8. Policy (access control)
9. Test (unit + feature)

Pastikan:
- Filter panel menggunakan filterDefinitions() + filterFields()
- Table sortable dan searchable
- Bulk actions (dan properti $bulkModel di-set pada method mount(), BUKAN sebagai class property)
- SweetAlert untuk konfirmasi aksi destructive
- Hanya SUPER-ADMIN yang bisa akses (min_role_level: 8)
- Responsive design
```
