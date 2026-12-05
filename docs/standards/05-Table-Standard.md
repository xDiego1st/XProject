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

## 5. Spesifikasi Toolbar Bulk Action (Select2 Anti-Stretch & Wajib Konfirmasi SweetAlert2)

Toolbar dropdown aksi massal diletakkan di sisi kiri toolbar card dan **WAJIB** mengikuti standar terpadu [`bulk-action-and-table-select2.md`](../../.agents/rules/30-components/bulk-action-and-table-select2.md) dan [`sweetalert-dialogs.md`](../../.agents/rules/30-components/sweetalert-dialogs.md) (**pengecualian teknis terdokumentasi**: `dropdownAutoWidth: false`, `data-search="off"`, `minimumResultsForSearch: Infinity`, `allowClear: false`, **ZERO inline `onchange`**, dan tombol **"Terapkan" WAJIB memicu konfirmasi SweetAlert2** via `$confirmBulkAction`):

```blade
<div class="d-flex align-items-center gap-2 flex-wrap"
    x-data="userBulkSelect('selectBulkAction_{{ $this->getId() }}')">
    <div class="bulk-select-wrap" style="min-width: 220px;"
        wire:ignore
        wire:key="bulk-select-wrap-{{ $this->getId() }}-{{ $withTrash ? 'trash' : 'active' }}">
        <select id="selectBulkAction_{{ $this->getId() }}"
            class="form-select js-select2"
            data-search="off"
            data-placeholder="Pilih Aksi Massal..."
            wire:model.live="bulkAction">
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
        class="btn btn-sm btn-primary rounded-3"
        @click.prevent="$confirmBulkAction($wire, 'Yakin ingin memproses seluruh data yang dipilih?')"
        wire:loading.attr="disabled"
        wire:target="bulkButton"
        :disabled="!bulkActionVal || ({{ (empty($selected) && !$selectAllMatching) ? 'true' : 'false' }})"
        :class="{ 'disabled': !bulkActionVal || ({{ (empty($selected) && !$selectAllMatching) ? 'true' : 'false' }}) }">
        <span wire:loading.remove wire:target="bulkButton">Terapkan</span>
        <span wire:loading wire:target="bulkButton" style="display: none;">
            <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Memproses...
        </span>
    </button>
</div>
```

> **PENTING**:
> 1. **DILARANG** memakai `dropdownAutoWidth: true` (memicu bug dropdown melebar `100vw`) dan **DILARANG** atribut inline `onchange="..."` (melanggar strict CSP `script-src-attr`).
> 2. **WAJIB** memicu konfirmasi SweetAlert2 (`$confirmBulkAction($wire, '...')`) sebelum mengeksekusi `bulkButton`, serta menjalankan prosesnya secara asinkron via Scheduler Task V.1.0 (`TrackedJob` + `<x-custom.job-progress-overlay />`).
> 3. Dilarang menempatkan teks jumlah terpilih maupun tombol batal di samping tombol `Terapkan`. Seluruh status dan pembatalan dipusatkan pada `<x-custom.table.selection-banner>`.
> 4. Listener `reset-select2` dan `resetSelect` memastikan dropdown bulk action otomatis kembali ke placeholder kosong saat aksi selesai atau dibatalkan.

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

