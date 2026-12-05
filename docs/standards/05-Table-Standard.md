# 📊 Standar Table & Manajemen Data Enterprise (UI UX Pro Max)

> **Versi**: 2.1.0  
> **Status**: **WAJIB (MANDATORY)** untuk seluruh modul & AI Agent  
> **Modul Acuan / Gold Standard**: `Daftar Pengajuan` (`App\Livewire\Lltt\Submission\SubmissionIndex`)  
> **File Tampilan Acuan**: `resources/views/livewire/lltt/submission/submission-index.blade.php`  

---

## 1. Prinsip Utama (Core Principles)

Seluruh halaman tabel daftar data di SELARAS wajib mengadopsi standar terpadu ini agar pengalaman pengguna (UX) konsisten, performa optimal, dan bebas regresi.

1. **Konsistensi Tampilan**: Struktur visual (Header, Stat Deck, Toolbar, Banners, Table/Grid, Pagination) harus identik antar halaman.
2. **Posisi & Pola Banner Informasi**:
   - Informasi data terpilih **TIDAK BOLEH** ditaruh di samping tombol aksi dropdown toolbar.
   - Banner informasi (baik **Mode Sampah** maupun **Data Terpilih**) diletakkan tepat di bawah toolbar dan di atas area konten tabel/grid secara penuh (*full-width banner*).
3. **Pilihan Aksi Massal (Bulk Action) Mode Sampah**:
   - Pada saat mode sampah aktif (`$withTrash = true`), **HANYA ADA SATU AKSI** yaitu **"Pulihkan Data Terpilih" (`restore`)**. Seluruh aksi lain (termasuk hapus permanen) dihilangkan dari dropdown bulk action.
4. **Fitur Seleksi Lintas Halaman (*Gmail-Style Select All*)**:
   - Checkbox header memilih seluruh data pada halaman aktif.
   - Banner seleksi menampilkan jumlah terpilih + tombol/link tautan: `"Pilih semua X data (sesuai filter)"`.
   - Jika diklik, sistem menandai seluruh data lintas halaman (`$selectAllMatching = true`) dan memproses seluruh record yang cocok dengan filter aktif saat aksi massal diterapkan.

---

## 2. Arsitektur Komponen & Trait Backend

Setiap Livewire Table Component **WAJIB** menggunakan trait standar:

```php
namespace App\Livewire\NamaModul;

use App\Traits\WithCustomPagination;
use App\Traits\WithTableFilter;
use Livewire\Component;

class DataIndex extends Component
{
    use WithCustomPagination; // Menyertakan WithBulkAction, WithPagination, WithSweetAlert
    use WithTableFilter;      // Menyertakan filter state management & Select2 sync

    public string $viewMode = 'table'; // 'table' atau 'grid'

    public function mount(): void
    {
        $this->bulkModel = NamaModel::class;
    }

    public function search()
    {
        $query = NamaModel::query();

        if ($this->withTrash) {
            $query->onlyTrashed();
        }

        $this->applyFilters($query);

        return $query->orderBy('created_at', $this->order ?? 'desc');
    }

    public function render()
    {
        return view('livewire.nama-modul.data-index', [
            'items' => $this->search()->paginate($this->perPage, ['*'], 'page'),
        ])->layout('layouts.base')->layoutData(['title' => 'Judul Halaman']);
    }
}
```

### Kemampuan yang Disediakan Trait:
- **`WithBulkAction`**:
  - `$selected`: Array ID terpilih pada halaman saat ini.
  - `$selectAll`: Boolean status centang checkbox header halaman.
  - `$selectAllMatching`: Boolean status centang seluruh data lintas halaman (*Gmail-style*).
  - `selectAllMatchingRecords()`: Mengaktifkan mode seleksi seluruh data hasil filter.
  - `resetSelect()`: Mengosongkan seleksi, me-reset `$selectAllMatching`, dan mengembalikan state dropdown.
  - `bulkButton()`: Validasi keamanan & notifikasi ToastMagic sederhana sebelum eksekusi antrean latar belakang (`BulkLogicActionJob`).
  - Proteksi Mode Sampah: Memvalidasi otomatis agar pada `$withTrash = true`, hanya aksi `restore` yang dapat diproses.
- **`WithCustomPagination`**:
  - `toggleSwitchTrash()`: Beralih antara data aktif dan data sampah, otomatis membersihkan seleksi (`resetSelect()`) dan kembali ke halaman 1.
  - `setViewMode('table' | 'grid')`: Mengatur mode tampilan list vs kartu.

---

## 3. Struktur Layout Visual Standar (Template Blade)

Setiap halaman table list mengikuti anatomi 7 bagian berikut:

```
┌────────────────────────────────────────────────────────────────────────┐
│ 1. PAGE HEADER (Judul, Badge Status, Breadcrumb, Tools Aksi Cepat)      │
├────────────────────────────────────────────────────────────────────────┤
│ 2. STAT CARDS DECK (Kartu Metrik Berwarna + Filter Klik Otomatis)      │
├────────────────────────────────────────────────────────────────────────┤
│ 3. FILTER PANEL DRAWER (<x-custom.table.filter-panel ... />)           │
├────────────────────────────────────────────────────────────────────────┤
│ 4. MANAGEMENT CARD TOOLBAR                                             │
│    [Pilih Aksi Massal...] [Terapkan]  |  [Grid/Table] [Cari] [Filter] [⚙] [🗑]│
├────────────────────────────────────────────────────────────────────────┤
│ 5. BANNERS (Full Width di atas Konten)                                 │
│    - Mode Sampah Aktif Banner (<x-custom.table.trash-banner>)          │
│    - Seleksi Data Aktif / Gmail-Style (<x-custom.table.selection-banner>)│
├────────────────────────────────────────────────────────────────────────┤
│ 6. DUAL VIEW KONTEN                                                    │
│    - Table View (<table class="table table-hover ...">)                │
│    - Grid View (<div class="row g-3"> Kartu Responsif)                 │
├────────────────────────────────────────────────────────────────────────┤
│ 7. FOOTER (Pagination DashLite, Info Total Baris & Switcher PerPage)   │
└────────────────────────────────────────────────────────────────────────┘
```

---

## 4. Spesifikasi Standar Banner Informasi

### 4.1. Komponen Banner Mode Sampah (`trash-banner`)
Komponen Blade Reusable: `<x-custom.table.trash-banner :withTrash="$withTrash" label="data pengajuan" />`

- **Visual**: Alert berwarna merah tembus pandang (`alert alert-danger bg-danger-dim border-danger rounded-0 m-0 px-4 py-3`).
- **Icon**: `ni ni-trash-empty text-danger fs-4 me-2`.
- **Teks**:
  `Mode Sampah Aktif: Menampilkan [label] yang telah dihapus (soft-deleted). Anda dapat memulihkan (restore) data yang diperlukan.`
- **Tombol Aksi**: Tombol pill `Kembali ke Data Aktif` (`wire:click="toggleSwitchTrash"`).

### 4.2. Komponen Banner Seleksi Data Gmail-Style (`selection-banner`)
Komponen Blade Reusable: `<x-custom.table.selection-banner :selected="$selected" :selectAllMatching="$selectAllMatching" :total="$items->total()" label="data pengajuan" />`

- **Visual**: Alert berwarna biru tembus pandang (`alert alert-primary bg-primary-dim border-primary rounded-0 m-0 px-4 py-3`).
- **Icon**: `ni ni-check-circle-fill text-primary fs-4 me-2`.
- **Kondisi 1: Seleksi Halaman Aktif (`$selectAllMatching = false`)**:
  - Teks: `[X] Data Terpilih: Menandai [label] pada halaman ini.`
  - Tombol Gmail (muncul jika total data > data halaman aktif):
    `<button wire:click="selectAllMatchingRecords" class="btn btn-xs btn-link text-primary fw-bold text-decoration-underline p-0 ms-2">Pilih semua [Y] [label] (sesuai filter)</button>`
  - Tombol Batalkan: `<button wire:click="resetSelect" class="btn btn-xs btn-outline-primary rounded-pill px-3">Batalkan Pilihan</button>`
- **Kondisi 2: Seluruh Data Lintas Halaman Terpilih (`$selectAllMatching = true`)**:
  - Teks: `Semua Data Terpilih: Seluruh [Y] [label] (pada seluruh halaman) telah dipilih sesuai filter aktif saat ini.`
  - Tombol Batalkan: `<button wire:click="resetSelect" class="btn btn-xs btn-outline-primary rounded-pill px-3">Batalkan Pilihan</button>`

---

## 5. Spesifikasi Toolbar Bulk Action (Select2 dengan Pencarian)

Toolbar dropdown aksi massal diletakkan di sisi kiri toolbar card dan **WAJIB** menggunakan **Select2 dengan fitur pencarian aktif** (`data-search="on"`):

```blade
<div class="bulk-select-wrap" style="min-width: 220px;"
    wire:key="bulk-select-wrap-{{ $withTrash ? 'trash' : 'active' }}"
    x-data="{
        initSelect2() {
            let el = $(this.$refs.bulkSelect);
            if (!el.length || !$.fn.select2) return;
            if (el.hasClass('select2-hidden-accessible')) {
                el.select2('destroy');
            }
            el.select2({
                placeholder: el.data('placeholder') || 'Pilih Aksi Massal...',
                allowClear: true,
                width: '100%',
                dropdownAutoWidth: true,
                minimumResultsForSearch: 0
            });
            el.off('change.bulkSelect2').on('change.bulkSelect2', function () {
                $wire.set('bulkAction', $(this).val());
            });
        }
    }"
    x-init="
        initSelect2();
        $wire.on('reset-select2', () => {
            let el = $(this.$refs.bulkSelect);
            if (el.length && $.fn.select2) {
                el.val('').trigger('change.select2');
            }
        });
        $wire.on('resetSelect', () => {
            let el = $(this.$refs.bulkSelect);
            if (el.length && $.fn.select2) {
                el.val('').trigger('change.select2');
            }
        });
    ">
    <select x-ref="bulkSelect" id="selectBulkAction_{{ $this->getId() }}"
        class="form-select js-select2" data-search="on"
        data-placeholder="Pilih Aksi Massal..."
        wire:model="bulkAction"
        onchange="return setSelectBox('selectBulkAction_{{ $this->getId() }}', 'bulkAction');">
        <option value="">Pilih Aksi Massal...</option>
        @if ($withTrash)
            {{-- MODE SAMPAH: HANYA ADA SATU OPSI YAITU PULIHKAN --}}
            <option value="restore">Pulihkan Data Terpilih</option>
        @else
            {{-- MODE NORMAL: AKSI DOMAIN + HAPUS KE SAMPAH --}}
            <option value="verify_all">Verifikasi Terpilih</option>
            <option value="delete">Pindah ke Sampah</option>
        @endif
    </select>
</div>

<button type="button"
    class="btn btn-sm btn-primary rounded-3 {{ (!empty($selected) || $selectAllMatching) && !empty($bulkAction) ? '' : 'disabled' }}"
    wire:click.prevent="bulkButton" wire:loading.attr="disabled"
    wire:target="bulkButton"
    {{ (empty($selected) && !$selectAllMatching) || empty($bulkAction) ? 'disabled' : '' }}>
    <span>Terapkan</span>
</button>
```

> **PENTING**:
> 1. Wajib mengaktifkan pencarian (`data-search="on"` & `minimumResultsForSearch: 0`) pada Select2 bulk action.
> 2. Dilarang menempatkan teks jumlah terpilih maupun tombol batal di samping tombol `Terapkan`. Seluruh status dan pembatalan dipusatkan pada `selection-banner`.
> 3. Integrasi Alpine `x-init` dan listener event `reset-select2` serta `resetSelect` memastikan dropdown Select2 langsung kembali ke placeholder kosong saat aksi selesai atau dibatalkan.

---

## 6. Spesifikasi Filter Panel: Filter Kolom Spesifik (Fast Query) vs Global Search

Pada panel filter collapsible (`<x-custom.table.filter-panel>`):
1. **Dilarang menggunakan input omnibus umum "Kata Kunci Pencarian"** di dalam filter drawer jika memicu kondisi multi-`OR` lintas tabel/relasi (`ticket OR address OR customer.name OR customer.phone`), karena menyebabkan query database lambat (*full table scan*).
2. **Pisahkan menjadi input teks spesifik satu per satu**, contohnya pada modul pengajuan:
   - **Nomor Tiket**: Query langsung ke kolom `ticket_number` (indexed / fast).
   - **Nama Pemohon**: Query terarah ke relasi `customer.name`.
   - **No. HP / WA**: Query terarah ke relasi `customer.no_wa`.
   - **Alamat Lokasi**: Query langsung ke kolom `address`.
3. Input pencarian global cepat (`$search`) hanya disediakan pada icon pencarian expandable di toolbar kartu untuk kebutuhan quick-scan darurat, sementara filter drawer ditujukan untuk pencarian presisi tinggi dengan eksekusi query cepat.

---

## 7. Checklist untuk AI Agent & Pengembang Baru

Saat membuat atau merombak halaman tabel baru di SELARAS, pastikan:

- [ ] Menggunakan trait `WithCustomPagination` dan `WithTableFilter`.
- [ ] Mengatur `$this->bulkModel = ModelTarget::class;` pada `mount()`.
- [ ] Menyediakan method `search()` yang mendukung query `$this->withTrash` (`onlyTrashed()`) dan `applyFilters($query)`.
- [ ] Memasang dropdown bulk action yang **hanya menampilkan `restore`** jika `$withTrash = true`.
- [ ] Memasang komponen `<x-custom.table.trash-banner ... />` di atas konten tabel.
- [ ] Memasang komponen `<x-custom.table.selection-banner ... />` di atas konten tabel.
- [ ] Di dalam filter-panel, pecah pencarian menjadi field spesifik (No. Tiket, Nama, HP, Alamat, dll.) agar eksekusi query cepat.
- [ ] Menghubungkan checkbox baris dan grid dengan ekspresi `$isSelected = $selectAllMatching || in_array((string) $item->id, array_map('strval', $selected));`.
- [ ] Tidak menampilkan badge seleksi dan tombol batal di dalam baris toolbar.
- [ ] Menguji alur: Centang halaman $\rightarrow$ Klik "Pilih semua data sesuai filter" $\rightarrow$ Terapkan Aksi Massal $\rightarrow$ Verifikasi background job berjalan sukses.

