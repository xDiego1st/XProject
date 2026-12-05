# Standar Resmi Custom Table Pagination System SIDAK

Dokumen ini merupakan spesifikasi teknis dan standar baku resmi antarmuka pagination tabel untuk seluruh halaman administrator, operasional, dan modal dalam aplikasi **SIDAK**.

---

## 1. Tujuan & Filosofi Desain

Sistem Custom Table Pagination SIDAK dibangun sebagai **Single Source of Truth** untuk seluruh kebutuhan paginasi data. Tujuan utama:
1. **Konsistensi Visual & Interaksi**: Tidak ada lagi variasi tombol, font, warna, atau posisi pagination antar modul.
2. **Kepatuhan Multi-Tema**: Menyesuaikan secara otomatis pada **Blue Super App Theme**, **Emerald Theme**, **Light Mode**, dan **Dark Mode** tanpa kebocoran warna terang/putih di mode gelap.
3. **Mobile First & Zero-Overflow**: Dirancang khusus agar nyaman digunakan di perangkat layar sentuh (`320px` hingga `414px`), dengan target area sentuh minimal **44 × 44 px**, tanpa ada overflow horizontal.
4. **Integrasi State Livewire yang Andal**: Mendukung pemilihan jumlah data per halaman (`$perPage`), lompat ke halaman tertentu (*Jump to Page*), filter, pencarian, dan pengurutan tanpa me-reset state yang tidak relevan.
5. **Micro Loading Progress Bar**: Menggunakan loading bar horizontal bervibrasi halus di sisi atas kontainer pagination yang otomatis aktif saat proses Livewire berlangsung (`wire:loading` dengan perlindungan anti-premature `style="display: none;"`), menggantikan spinner konvensional.
6. **Aksesibilitas (a11y)**: Menggunakan elemen semantik `<nav>`, atribut ARIA lengkap (`aria-label`, `aria-current="page"`, `aria-disabled`), kontras warna WCAG AA, dan indikator fokus yang jelas.

---

## 2. Arsitektur Komponen

### A. Lokasi File Utama
- **Blade Component Reusable**: `resources/views/components/custom/table/pagination.blade.php`
- **Canonical Livewire View**: `resources/views/layouts/pagination-custom.blade.php`
- **Legacy Delegate View**: `resources/views/layouts/pagination-links.blade.php` (mendelegasikan ke `pagination-custom`)
- **Livewire Vendor Fallback**: `resources/views/vendor/livewire/bootstrap.blade.php` (mendelegasikan ke `pagination-custom`)
- **Backend Trait**: `app/Traits/WithCustomPagination.php`
- **Stylesheet Resmi**: `resources/css/custom.css` (terkompilasi dalam bundle Vite `vendor.css`)

---

## 3. Cara Penggunaan untuk Developer & AI Agent

### Cara 1: Menggunakan Blade Component `<x-custom.table.pagination>` (Sangat Direkomendasikan)
Gunakan komponen ini di bagian bawah tabel card:

```blade
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <!-- Thead & Tbody -->
    </table>
</div>

<!-- Canonical Custom Pagination SIDAK -->
<x-custom.table.pagination :paginator="$records" />
```

#### Parameter Komponen:
| Parameter | Tipe Data | Nilai Default | Keterangan |
|---|---|---|---|
| `:paginator` | `LengthAwarePaginator \| Paginator` | **Wajib** | Instance paginator dari Livewire / Eloquent. |
| `per-page-model` | `string` | `'perPage'` | Nama properti Livewire untuk binding selector jumlah data. |
| `:per-page-options` | `array` | `[10, 25, 50, 100, 250]` | Opsi jumlah data yang dapat dipilih pengguna. |
| `:show-per-page` | `bool` | `true` | Menampilkan atau menyembunyikan selector per-page. |
| `:show-info` | `bool` | `true` | Menampilkan teks rentang data (Showing 1–10 of 100). |
| `:show-jump` | `bool` | `true` | Menampilkan input lompat ke halaman tertentu. |
| `:show-numbers` | `bool` | `true` | Menampilkan nomor halaman (numbered buttons). |
| `page-name` | `string\|null` | `null` | Diisi jika komponen memiliki multiple paginators (contoh: `'dbStatsPage'`). Default autodetect. |
| `:bordered` | `bool` | `true` | Memberikan border-top dan padding card-inner standar DashLite. |

### Cara 2: Paginator Multiple dalam Satu Komponen
Jika satu halaman Livewire memiliki lebih dari satu tabel:
```blade
<!-- Tabel Pengguna -->
<x-custom.table.pagination :paginator="$users" page-name="userPage" />

<!-- Tabel Audit Log -->
<x-custom.table.pagination :paginator="$auditLogs" page-name="logPage" />
```

### Cara 3: Memanggil View Langsung
Jika menggunakan metode bawaan `$paginator->links()`:
```blade
{{ $records->links('layouts.pagination-custom') }}
```

---

## 4. Standar Backend: `WithCustomPagination`

Setiap komponen tabel Livewire WAJIB menggunakan trait `App\Traits\WithCustomPagination`:

```php
namespace App\Livewire\Admin;

use App\Traits\WithCustomPagination;
use App\Traits\WithTableFilter;
use Livewire\Component;

class UserList extends Component
{
    use WithCustomPagination, WithTableFilter;

    // Nilai default perPage dan show options resmi SIDAK
    public $perPage = 10;
    public $show = [10, 25, 50, 100, 250];

    public function search()
    {
        return User::query()
            ->when($this->textSearch, fn ($q) => $q->where('name', 'ILIKE', "%{$this->textSearch}%"));
    }

    public function render()
    {
        return view('livewire.admin.user-list', [
            'data' => $this->search()->paginate($this->perPage),
        ]);
    }
}
```

### Fitur Otomatis `WithCustomPagination`:
1. **Hook `updatedPerPage()`**: Otomatis me-reset nomor halaman ke 1 (`resetPage()`) dan membersihkan seleksi checkbox massal (`resetSelect()`) ketika ukuran halaman diubah.
2. **Helper `jumpToPage($page, $pageName)`**: Memvalidasi nomor halaman bilangan bulat positif sebelum menavigasikan paginator.
3. **Anti-Crash Protection**: Memastikan `updatedSelected()` tidak melempar `BadMethodCallException` bila komponen tidak membutuhkan pencarian/checkbox massal.

---

## 5. Larangan Mutlak (Anti-Patterns)

1. ❌ **DILARANG** memanggil `$data->links()` tanpa argumen view atau membiarkan Livewire menggunakan template Tailwind bawaan yang menghasilkan ikon SVG raksasa.
2. ❌ **DILARANG** membuat markup HTML pagination manual atau tombol navigasi "Prev/Next" buatan sendiri per halaman.
3. ❌ **DILARANG** menaruh script JavaScript inline (`<script>`, jQuery `.select2()`, `@push('scripts')`) di dalam template Blade pagination.
4. ❌ **DILARANG** menambahkan hardcoded class background terang (`bg-white`, `bg-light-alt`) pada wrapper pagination karena merusak tampilan Dark Mode.
5. ❌ **DILARANG** membuat selector jumlah data per-page independen dengan nilai sembarang di luar opsi resmi SIDAK `[10, 25, 50, 100, 250]`.
6. ❌ **DILARANG** menaruh class display Bootstrap (`.d-flex`, `.d-block`) langsung pada elemen dengan atribut `wire:loading` tanpa inline style `display: none;` untuk mencegah loading prematur.

---

## 6. Protokol Verifikasi AI Agent

Sebelum menyatakan implementasi tabel selesai:
1. Jalankan `vendor/bin/phpunit tests/Feature/CustomTablePaginationTest.php tests/Feature/CustomTablePaginationEnforcementTest.php`.
2. Pastikan tidak ada pesan kegagalan enforcement test.
3. Pastikan Dark Mode tidak bocor putih dengan menguji ancestor `.dark-mode`.
4. Pastikan tampilan mobile pada lebar `320px` - `414px` rapi dan tombol sentuh mudah ditekan.
