# Panduan Implementasi Custom Table Pagination

## 1. Integrasi pada Blade View

### Tabel Standar
```blade
<x-custom.table.card>
    <x-custom.table.toolbar :per-page="$perPage" :show-options="$show" ... />

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            ...
        </table>
    </div>

    <!-- Gunakan komponen resmi -->
    <x-custom.table.pagination :paginator="$data" />
</x-custom.table.card>
```

### Tabel di Dalam Modal Dialog
```blade
<div class="modal-body p-0">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            ...
        </table>
    </div>

    <!-- Pagination di modal tidak menggunakan border ganda -->
    <x-custom.table.pagination :paginator="$records" :bordered="true" />
</div>
```

### Tabel dengan Custom Page Name (Multi-Table)
```blade
<!-- Tabel A: Events -->
<x-custom.table.pagination :paginator="$events" page-name="eventsPage" />

<!-- Tabel B: Blacklists -->
<x-custom.table.pagination :paginator="$blacklists" page-name="blacklistPage" />
```

## 2. Integrasi Backend Livewire

```php
namespace App\Livewire\Data;

use App\Traits\WithCustomPagination;
use Livewire\Component;

class MyTable extends Component
{
    use WithCustomPagination;

    public $perPage = 10;
    public $show = [10, 25, 50, 100, 250];

    public function search()
    {
        return MyModel::query()->when($this->textSearch, ...);
    }

    public function render()
    {
        return view('livewire.data.my-table', [
            'data' => $this->search()->paginate($this->perPage),
        ]);
    }
}
```
