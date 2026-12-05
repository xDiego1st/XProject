# Reusable Component Specifications & Loading States

> **Modul**: Unified Audit & User Activity Management  
> **Kepatuhan Aturan**: Reusable Table Standards, Anti-Premature Loading State  

---

## 1. Spesifikasi Komponen Reusable Baku

Sesuai aturan arsitektur frontend AGENTS.md, antarmuka audit **wajib menggunakan komponen reusable baku berparameter**:

### 1.1 Komponen Lencana Status Berdenyut (`<x-custom.badge.live-status>`)
- **Tujuan**: Menampilkan status aktif dengan animasi pinging dot yang terpusat secara vertikal.
- **Penggunaan**:
  ```html
  <x-custom.badge.live-status color="rose" label="USER ACTIVITY • OPERATIONAL AUDIT" />
  ```
- **Varian Warna**: `rose`, `emerald`, `amber`, `indigo`, `cyan`.

---

### 1.2 Komponen Panel Filter Modular (`<x-custom.table.filter-panel>`)
- **Tujuan**: Menyediakan form filter input yang terdefinisi secara deklaratif pada backend Livewire melalui method `filterFields()`.
- **Penggunaan**:
  ```html
  <div x-show="showFilters" style="display: none;" x-transition class="p-3 border-bottom bg-light-subtle">
      <x-custom.table.filter-panel :component="$this" title="Filter Log Aktivitas" icon="ni-filter-fill" />
  </div>
  ```
- **Prinsip**: Tidak ada perulangan markup HTML form filter di Blade; form di-render secara otomatis dari array metadata PHP backend.

---

### 1.3 Komponen Tab Navigasi Bergulir (`<x-custom.tabs.scrollable-nav>`)
- **Tujuan**: Memastikan baris tab navigasi tidak melipat (*zero-wrapping*) di layar sempit, dilengkapi tombol geser Prev dan Next.
- **Penggunaan**:
  ```html
  <x-custom.tabs.scrollable-nav :items="$tabs" :active="$activeCategory" />
  ```

---

### 1.4 Komponen Empty State (`<x-custom.table.empty-state>`)
- **Tujuan**: Menampilkan placeholder profesional ketika hasil pencarian atau filter menghasilkan 0 baris.
- **Penggunaan**:
  ```html
  <x-custom.table.empty-state 
      colspan="7" 
      icon="ni-history" 
      title="Tidak ada rekaman aktivitas yang ditemukan" 
      description="Coba ubah kata kunci pencarian, pilih rentang tanggal lain, atau reset filter." />
  ```

---

## 2. Aturan Kritis: Anti-Premature Loading States (Livewire Loading Rule)

### Masalah Nyata yang Dilarang Keras:
DILARANG menempatkan utility class display Bootstrap (`.d-flex`, `.d-inline-flex`, `.d-block`) langsung pada elemen dengan atribut `wire:loading` atau `wire:loading.remove`, karena class Bootstrap tersebut memiliki properti `!important` yang menimpa mekanisme `display: none` milik Livewire. Hal ini menyebabkan spinner atau teks loading muncul sesaat secara prematur saat halaman pertama kali dimuat.

### Pola Implementasi yang Benar:
1. **Sertakan Atribut `style="display: none;"`** secara inline pada elemen `wire:loading`.
2. **Wajib Menyertakan `wire:target` yang Spesifik**:
   ```html
   <!-- Tombol Buka Detail dengan Loading State Benar -->
   <button type="button" 
           class="btn btn-outline-light btn-xs rounded-pill px-2-5 text-dark" 
           wire:click="viewDetail({{ $log->id }})" 
           wire:loading.attr="disabled"
           wire:target="viewDetail({{ $log->id }})"
           title="Lihat Detail Aktivitas">
       <!-- Icon Normal -->
       <span wire:loading.remove wire:target="viewDetail({{ $log->id }})">
           <em class="icon ni ni-eye"></em>
       </span>
       <!-- Spinner Loading (Tersembunyi secara Default) -->
       <span wire:loading wire:target="viewDetail({{ $log->id }})" style="display: none;">
           <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
       </span>
   </button>
   ```

3. **Indikator Loading Global pada Tabel**:
   ```html
   <!-- Loading Overlay pada Tabel Saat Filter Berganti -->
   <div wire:loading.flex wire:target="search, filter_category, filter_module, resetFilter" 
        style="display: none;" 
        class="position-absolute inset-0 bg-white bg-opacity-75 align-items-center justify-content-center z-10">
       <div class="text-center p-3">
           <div class="spinner-border text-primary" role="status"></div>
           <div class="small fw-bold text-muted mt-2">Memperbarui log aktivitas...</div>
       </div>
   </div>
   ```
