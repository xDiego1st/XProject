# Standard Table & Grid UI Template Rule

## Scope & Target
- **Scope**: All list views, management pages, and tabular data interfaces in SELARAS (adopted from `submission-index.blade.php` and `TableUserList`).

---

## 1. Header Halaman (Executive Block)
- **Struktur Title**:
  - Menggunakan ikon modul dalam kotak gradien vibran berbayang lembut: `<div class="stat-icon-wrap bg-grad-primary shadow-sm" style="width: 50px; height: 50px; border-radius: 14px;">`.
  - Judul halaman tebal (`fs-22px fw-bold text-dark`).
  - Badge penanda filter/kategori aktif dengan gradien berbayang: `<span class="badge rounded-pill px-3 py-1 fs-12px fw-bold">`.
  - Deskripsi ringkas modul di bawah judul (`small text-muted mb-0`).
- **Header Action Tools**:
  - Tombol-tombol aksi header WAJIB dibungkus dengan container yang **tidak pernah wrap** pada layar mobile:
    `<div class="d-flex align-items-center gap-2 flex-nowrap overflow-x-auto pb-1">`.
  - Tombol switch mode berbentuk pill di header:
    - Mode Grid: `<em class="icon ni ni-grid-alt"></em>`
    - Mode Tabel: `<em class="icon ni ni-list"></em>` *(PERHATIAN: Gunakan `ni-list`, JANGAN gunakan `ni-table` karena `ni-table` tidak ada di Nioicon)*.
  - Tombol Buat/Tambah Baru dengan gradien primer: `style="background: linear-gradient(135deg, #4f46e5, #4338ca); border-color: #4338ca;"`.

---

## 2. Metric Stat Cards Deck
- Tampilkan 4 metrik ringkasan kartu di atas tabel:
  - Menggunakan kelas kartu: `.user-stat-card` atau `.table-stat-card` (`.stat-primary`, `.stat-success`, `.stat-info`, `.stat-warning`, `.stat-danger`).
  - Efek aksen garis vertikal di sisi kiri (`::before`), efek hover naik (`transform: translateY(-3px)`), dan ikon bergradien (`.stat-icon-wrap.bg-grad-*`).

---

## 3. Toolbar & Interaksi Data (Standar Baku: "Daftar Pengajuan Layanan")
Seluruh toolbar tabel WAJIB mengadopsi anatomi baku dari **Daftar Pengajuan Layanan** (`submission-index.blade.php`):

- **Kontainer Card & Toolbar**:
  ```blade
  <div class="card user-mgmt-card shadow-sm border-0">
      <div class="card-inner-group">
          <!-- Toolbar Inner (Tanpa hardcoded bg-white/bg-light-alt agar Dark Mode berjalan sempurna) -->
          <div class="card-inner position-relative py-3 border-bottom">
              <div class="card-title-group flex-wrap gap-2 align-items-center justify-content-between">
                  <!-- Sisi Kiri: Bulk Actions atau Navigasi Status -->
                  <div class="card-tools"> ... </div>
                  <!-- Sisi Kanan: Action Tools Lengkap -->
                  <div class="card-tools"> ... </div>
              </div>
              <!-- Expandable Search Bar -->
              <div class="w-100 mt-2 pt-2 border-top" x-show="showSearch" x-transition x-cloak> ... </div>
          </div>
  ```

- **Sisi Kiri Toolbar (`.card-tools`)**:
  - **Opsi A: Modul dengan Aksi Massal (Bulk Actions)**:
    - Select2 single aksi massal dengan lebar minimal `220px` (`.bulk-select-wrap`), **wajib mengikuti aturan `bulk-action-and-table-select2.md`** (`dropdownAutoWidth: false`, `minimumResultsForSearch: Infinity`, Alpine reactivity terpadu tanpa benturan class `disabled` Blade).
    - Tombol dinamis "Terapkan" (`btn btn-sm btn-primary rounded-3` dengan Alpine `:class="{ 'disabled': ... }"`).
    - Pill counter penanda data terpilih bergradien indigo:
      `<span class="badge rounded-pill px-3 py-2 fs-12px" style="background: linear-gradient(135deg, #4f46e5, #6366f1); color: #fff;">` disertai tombol Batal (`btn btn-sm btn-outline-light text-muted rounded-3`).
  - **Opsi B: Modul Berbasis Alur Kerja / Status Tab (seperti Operator IPAL)**:
    - Navigation pills responsif horizontal-scrollable (`.nav.nav-pills.card-tools-nav.flex-nowrap.overflow-x-auto`).
    - Badge counter pada setiap tab status.

- **Sisi Kanan Toolbar (`.card-tools`)**:
  - Wrapper: `<div class="d-flex align-items-center gap-1">`
  1. **Dual View Mode Switcher**:
     ```blade
     <button type="button" wire:click.prevent="setViewMode('{{ $viewMode === 'grid' ? 'table' : 'grid' }}')"
         class="btn btn-icon btn-trigger {{ $viewMode === 'grid' ? 'text-primary bg-primary-dim' : 'text-secondary' }}"
         title="{{ $viewMode === 'grid' ? 'Ganti ke Tampilan List / Tabel' : 'Ganti ke Tampilan Card Grid' }}">
         <em class="icon ni {{ $viewMode === 'grid' ? 'ni-list' : 'ni-grid-alt' }} fs-16px"></em>
     </button>
     ```
  2. **Toggle Pencarian Cepat**:
     Tombol pemicu expandable search: `ni-search fs-16px` dengan status aktif `text-primary`.
  3. **Toggle Filter Spesifik Kolom**:
     Tombol pemicu panel filter: `ni-filter fs-16px` dengan badge absolut jumlah filter aktif.
  4. **Dropdown Pengaturan Tampilan (`ni-setting`)**:
     Dropdown bersudut bulat (`border-radius: 12px;`) berisi pilihan jumlah baris per halaman (`$perPage`: 10, 25, 50, 100) dan urutan waktu (`$order`: DESC / ASC).
  5. **Switch Tong Sampah / Trash**:
     Tombol `ni-trash` / `ni-cross` dengan status aktif merah berlatar merah pekat/dim dan badge counter sampah.
  6. **Reset Filter Button**:
     Tombol reload merah (`ni-reload text-danger bg-danger-dim`) yang muncul otomatis ketika filter atau pencarian terisi.

- **Pencarian Cepat Expandable**:
  - Jangan gunakan overlay popup yang menutupi toolbar. Gunakan kontainer expandable:
    `<div class="w-100 mt-2 pt-2 border-top" x-show="showSearch" x-transition x-cloak>`
  - Input pill responsif:
    ```blade
    <div class="form-control-wrap position-relative w-100">
        <div class="form-icon form-icon-left text-primary ps-2">
            <em class="icon ni ni-search fs-18px"></em>
        </div>
        <input type="text" x-ref="searchInput" wire:model.live.debounce.350ms="search"
            class="form-control form-control-md rounded-pill ps-5 pe-5 border-primary shadow-sm w-100"
            placeholder="Ketik kata kunci pencarian..."
            @keydown.escape="showSearch = false; $wire.set('search', '')">
        <button type="button" @click.prevent="showSearch = false; $wire.set('search', '')"
            class="btn btn-icon btn-sm text-muted position-absolute end-0 top-50 translate-middle-y me-2 rounded-circle hover-text-danger"
            style="width: 28px; height: 28px; z-index: 5;" title="Tutup Pencarian">
            <em class="icon ni ni-cross fs-16px"></em>
        </button>
    </div>
    ```

- **Filter Panel Modular**:
  - Memanfaatkan component `<x-custom.table.filter-panel>` dengan tombol close di header dan footer panel.

- **Trash Alert Banner**:
  - Banner peringatan di atas tabel saat `$withTrash` aktif dengan badge peringatan dan tombol kembali ke data aktif.

---

## 4. Mode Grid (Card Layout)
- **Top Selection Bar**:
  - Baris seleksi di atas kartu: Checkbox *"Pilih Semua di Halaman Ini"* (`wire:model.live="selectAll"`) dan label jumlah data.
- **Ukuran Kolom**:
  - Menggunakan grid responsif Bootstrap: `<div class="row g-3">` dengan kolom `<div class="col-sm-6 col-lg-4 col-xxl-3">`.
- **Anatomi Kartu (`.user-grid-card`)**:
  1. **Top Accent Strip**: `<div class="user-card-accent" style="[gradient/warna status];"></div>`.
  2. **Pinned Top-Left**: Checkbox seleksi atau badge khusus (`position-absolute top-0 start-0 m-3`).
  3. **Pinned Top-Right**: Dropdown menu opsi (`ni-more-h` dalam `position-absolute top-0 end-0 m-3`).
  4. **Centered Profile / Entity Block**:
     - Avatar bundar (`72x72px`) dengan border putih dan titik status live pulse (`bottom: 2px; right: 4px;`).
     - **Catatan Penting ID/UUID**: Selalu gunakan `abs(crc32((string) $item->id)) % count($avatarGradients)` agar aman untuk model ber-ID UUID (string) maupun integer auto-increment tanpa memicu error PHP *"A non-numeric value encountered"*.
     - Judul / Nama entitas di tengah (bold, truncated, hover-primary).
     - Tag identitas / username / nomor tiket di tengah (`.user-username-tag`).
     - Badge kategori / role bergradien vibran di tengah.
     - Badge status di tengah.
  5. **Beautified Contact Pills (`.user-card-contact-list`)**:
     - Didesain dalam pill interaktif (`.user-card-contact-pill`) dengan ikon di lingkaran berlatar lembut, label uppercase kecil, nilai teks terpotong rapi, dan link interaktif (Email `mailto:`, WhatsApp `wa.me`, Maps URL).
  6. **Micro-Tiles Grid**:
     - 2 kolom kotak meta (`.user-meta-tile`) untuk informasi tambahan.
  7. **Card Footer**:
     - Tombol aksi utama dengan gradien primer (*"Detail"*) + tombol aksi sekunder (*"Edit"* / *"Pratinjau"*).

---

## 5. Mode Tabel (Responsive Table)
- **Kontainer**:
  - Wajib dibungkus: `<div class="p-0 card-inner table-responsive nk-tb-scrollable">`.
  - Tabel menggunakan: `<table class="table table-hover align-middle mb-0" style="min-width: 780px;">`.
- **Header Tabel (`.user-table-head`)**:
  - Font 11px uppercase bold, warna teks `#475569`, padding `14px 16px`.
- **Baris Data (`.user-row-item`)**:
  - Transisi hover lembut dengan indikator border kiri berwarna (`border-left: 3px solid #6366f1`).
  - Sorotan saat dicentang: `.is-selected` (`background: #eff6ff`).
  - Kolom identitas memuat avatar dengan pulse dot, judul entitas yang bisa diklik, tag kode/username, dan badge kontak.
  - Kolom aksi memuat tombol kotak membulat (`.user-action-btn`): View (`action-btn-view`), Edit (`action-btn-edit`), More (`action-btn-more`).

---

## 6. Livewire Trait & State Persistence
- View mode disimpan di session:
  ```php
  $this->viewMode = session('[module]_view_mode', request('view', 'table'));
  ```
  dan query string:
  ```php
  protected $queryString = [
      'viewMode' => ['as' => 'view', 'except' => 'table'],
  ];
  ```
- Method pengubah mode:
  ```php
  public function setViewMode(string $mode): void
  {
      $this->viewMode = in_array($mode, ['card', 'grid', 'table', 'list'])
          ? ($mode === 'list' ? 'table' : ($mode === 'card' ? 'grid' : $mode))
          : 'table';
      session(['[module]_view_mode' => $this->viewMode]);
  }
  ```
- Gunakan `WithCustomPagination` untuk paging dinamis dan seleksi massal.

---

## 7. Standar Pagination (Paging Area Resmi SIDAK)
- **Komponen Livewire**:
  - Wajib mendefinisikan properti pagination bootstrap atau menggunakan `WithCustomPagination`:
    ```php
    use App\Traits\WithCustomPagination;

    class MyTableComponent extends Component
    {
        use WithCustomPagination;

        public $perPage = 10;
        public $show = [10, 25, 50, 100, 250];
        ...
    }
    ```
- **Blade Template**:
  - HARUS menggunakan Canonical Custom Table Pagination component:
    ```blade
    <!-- Canonical Custom Table Pagination System SIDAK -->
    <x-custom.table.pagination :paginator="$data" />
    ```
    atau apabila memanggil view langsung:
    ```blade
    {{ $data->links('layouts.pagination-custom') }}
    ```
  - **PANTANGAN MUTLAK**:
    1. JANGAN memanggil `$data->links()` tanpa argumen karena Livewire akan merender template Tailwind bawaan yang memicu ikon SVG raksasa dan tata letak rusak pada antarmuka admin DashLite.
    2. JANGAN membungkus `links()` ke dalam custom flex row sempit atau menambahkan teks deskripsi manual di sampingnya karena `<x-custom.table.pagination>` sudah merupakan komponen responsif full-width lengkap yang memuat info data, navigasi numbered, jump-to-page, dan per-page selector.
    3. JANGAN menambahkan kelas background hardcoded seperti `bg-light-alt` atau `bg-white` pada wrapper pagination agar kompatibel dengan Dark Mode.
    4. DILARANG membuat tombol navigasi sendiri atau pagination HTML manual per halaman.

---

## 8. Modular Component Architecture (Tabel Reusable Berbasis Parameter)

Dalam merancang atau memodernisasi tabel list/agenda di seluruh modul aplikasi, utamakan pemanggilan komponen reusable berbasis parameter berikut daripada menulis ulang markup HTML secara repetitif:

### 1. Executive Header Block
```blade
<x-custom.table.executive-header
    title="Surat Masuk Kelurahan"
    badge="Tingkat I - Kelurahan"
    icon="ni-inbox-in"
    description="Pemeriksaan berkas dan persetujuan TTE..."
>
    <x-slot:actions>
        <!-- Filter Wilayah atau Tombol Tambah Data -->
    </x-slot:actions>
</x-custom.table.executive-header>
```

### 2. Metric Cards Deck
```blade
<div class="row g-3 mb-4">
    <x-custom.cards.metric-card title="Total Masuk" :value="$stats['total']" subtitle="Semua berkas masuk" theme="primary" icon="ni-inbox-in" />
    <x-custom.cards.metric-card title="Siap Proses" :value="$stats['ready']" subtitle="Menunggu TTE Lurah" theme="success" icon="ni-check-circle-fill" />
    <x-custom.cards.metric-card title="Alur Bertingkat" :value="$stats['tiered']" subtitle="Terbit Pengantar Camat" theme="info" icon="ni-send-fill" />
    <x-custom.cards.metric-card title="Perlu Revisi" :value="$stats['revision']" subtitle="Dikembalikan ke warga" theme="warning" icon="ni-alert-circle-fill" />
</div>
```

### 3. Scrollable Navigation Tabs (Prev/Next Supported)
```blade
<x-custom.tabs.scrollable-nav id="myModuleTabs" variant="flanked" class="mb-3">
    <li class="nav-item">
        <button type="button" wire:click="setTab('all')"
            class="nav-link py-2 px-3 fw-semibold d-inline-flex align-items-center gap-1.5 {{ $tab === 'all' ? 'active' : '' }}">
            <em class="icon ni ni-inbox {{ $tab === 'all' ? 'text-primary' : 'text-secondary' }}"></em>
            <span>Semua Data</span>
            <span class="badge bg-primary text-white rounded-pill px-1.5 ms-1" style="font-size: 10px;">{{ $stats['total'] }}</span>
        </button>
    </li>
</x-custom.tabs.scrollable-nav>
```

### 4. Table Card Container & Toolbar
```blade
<div x-data="{ showFilters: @entangle('showFilters'), showSearch: false }">
    <x-custom.table.card>
        <x-custom.table.toolbar
            :show-search="true"
            search-model="search"
            search-placeholder="Cari Nomor Registrasi, Nama Warga, NIK..."
            :show-filter="true"
            filter-target="showFilters"
            :filter-active-count="0"
            :show-display="true"
            :per-page="$perPage"
            :show-options="$show"
            :order="$order"
        />

        <div x-show="showFilters" style="display: none;" x-transition>
            <x-custom.table.filter-panel :filterFields="$this->filterFields()" title="Filter Spesifik Permohonan" icon="ni-filter-fill" />
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                ...
                <tbody>
                    @forelse($requests as $req)
                        ...
                    @empty
                        <x-custom.table.empty-state colspan="7" title="Belum ada surat masuk" />
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Canonical Custom Pagination SIDAK -->
        <x-custom.table.pagination :paginator="$requests" />
    </x-custom.table.card>
</div>
```

### 5. Backend Livewire Contract for `WithCustomPagination` & Cross-Page Selection
Setiap komponen Livewire tabel yang menggunakan `WithCustomPagination`:
- **WAJIB** menyediakan method `public function search()` yang mengembalikan Eloquent/Query Builder (bukan paginator) agar `resolveCurrentPageIds()`, `syncSelectionForCurrentPage()`, `updatedSelected()`, dan paginasi berjalan normal.
- Paginasi dipanggil via `$this->search()->paginate($this->perPage)` di method `render()` atau computed property, dan **WAJIB** mengeset `$this->totalData = $paginator->total();`.
- Jika tabel menggunakan custom paginator `pageName` (selain `'page'`), **WAJIB** meng-override `protected function selectionPageName(): string` agar sinkronisasi checkbox halaman 2..N pada mode `selectAllMatching` selalu membaca halaman yang tepat.
- Seluruh checkbox baris **WAJIB** memakai `wire:model.live="selected"` (DILARANG deferred `wire:model="selected"`), dan setiap tabel ber-bulk action **WAJIB** merender `<x-custom.table.selection-banner :selected="$selected" :select-all-matching="$selectAllMatching" :excluded-ids="$excludedIds" :total="$data->total()" label="..." />` tanpa hardcode `:selectAllMatching="false"`.
- Saat filter atau pencarian berubah, panggil `$this->resetSelect()` **sebelum** `$this->resetPage()` (sudah otomatis pada `WithTableFilter`). Lihat detail lengkap di [`bulk-action-and-table-select2.md`](file:///.agents/rules/30-components/bulk-action-and-table-select2.md).

