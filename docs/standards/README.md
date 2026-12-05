# 📏 Standards — README

## Standar Pengembangan SURVEYOR

> **Versi**: 2.0.0 | **Tanggal**: 26 Juni 2026

---

## Prinsip Utama

Semua pengembangan SURVEYOR **WAJIB** mengikuti standar berikut untuk menjaga konsistensi, kualitas, dan maintainability kode.

---

## Standar yang Berlaku

| No | Standar | Deskripsi | Prioritas |
|----|---------|-----------|-----------|
| 01 | [Coding Standard](./01-Coding-Standard.md) | PSR-12, Laravel conventions, PHP 8.3 features | Must |
| 02 | [Naming Convention](./02-Naming-Convention.md) | Penamaan file, class, method, variable, table | Must |
| 03 | [Livewire Standard](./03-Livewire-Standard.md) | Pola pembuatan Livewire component | Must |
| 04 | [UI/UX Standard](./04-UI-UX-Standard.md) | Design system, warna, layout, responsivitas | Must |
| 05 | [Table Standard](./05-Table-Standard.md) | Standar table list menggunakan `WithCustomPagination` | Must |
| 06 | [Filter Standard](./06-Filter-Standard.md) | Standar filter panel menggunakan `WithTableFilter` | Must |
| 07 | [Pagination Standard](./07-Pagination-Standard.md) | Paging, sorting, per-page options | Must |
| 08 | [Validation Standard](./08-Validation-Standard.md) | Server-side dan client-side validation | Must |
| 09 | [Logging Standard](./09-Logging-Standard.md) | Log level, format, retention | Must |
| 10 | [Exception Handling](./10-Exception-Handling.md) | Error handling dan user-facing messages | Must |
| 11 | [Notification Standard](./11-Notification-Standard.md) | SweetAlert, toast, WA, email patterns | Must |
| 12 | [Activity Log Standard](./12-Activity-Log-Standard.md) | Apa yang di-log, format, retention | Must |
| 13 | [Audit Trail Standard](./13-Audit-Trail-Standard.md) | Data change tracking requirements | Must |
| 14 | [Permission Standard](./14-Permission-Standard.md) | Spatie Permission, Policy, Gate patterns | Must |
| 15 | [Sidebar Configuration](./15-Sidebar-Configuration.md) | Cara menambah menu di sidebar config | Must |
| 16 | [Performance Standard](./16-Performance-Standard.md) | Response time, query optimization, caching | Must |

---

## Quick Reference: Table & Filter Standard

### Setiap Table List Component HARUS:

```php
class NamaTableList extends Component
{
    // ✅ WAJIB: Gunakan kedua trait ini
    use WithCustomPagination, WithTableFilter;

    // ✅ WAJIB: Implementasi filterDefinitions()
    protected function filterDefinitions(): array { ... }

    // ✅ WAJIB: Implementasi filterFields() untuk UI FilterPanel
    public function filterFields(): array { ... }

    // ✅ WAJIB: Method search() yang memanggil applyFilters() dan applyTextSearchFilter()
    public function search() { ... }

    // ✅ WAJIB: Render menggunakan paginate
    public function render()
    {
        return view('livewire.data.nama-table-list', [
            'data' => $this->search()->paginate($this->perPage, ['*'], 'page'),
        ])->layout('layouts.base')->layoutData(['title' => '...']);
    }
}
```

### Contoh Referensi UI: `TableUserList`

Lihat [TableUserList.php](file:///Users/rasyidabdulhalim/Herd/Survayer/app/Livewire/Data/TableUserList.php) sebagai template/contoh implementasi standar.

---

## Sidebar Configuration Standard

Untuk menambah menu baru di sidebar, tambahkan entry di `config/sidebar.php`:

```php
[
    'label'          => 'Label Menu',
    'icon'           => 'ni ni-icon-name',
    'route'          => 'route.name',
    'min_role_level' => 8,         // Minimum role level yang bisa akses
    'max_role_level' => 8,         // Optional: max role level
    'desc'           => 'Deskripsi singkat',
    'desc_color'     => 'primary', // primary, success, danger, info, warning
    'permissions'    => ['permission.name'], // Optional: Spatie permissions
    'children'       => [ ... ],   // Optional: sub-menu items
    'counter'        => [          // Optional: badge counter
        'model'      => Model::class,
        'filters'    => [...],
        'scope'      => 'wilayah',
        'role_map'   => [...],
    ],
]
```
