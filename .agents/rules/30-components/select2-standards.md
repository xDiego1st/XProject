# Select2 Standards & Dynamic Dropdown Rules

## Scope & Target
- **Scope**: All views, modals, Livewire components, table filters, bulk actions, and dynamic forms.
- **Components**: `<x-custom.forms.select2>` and Select2 jQuery wrappers.

---

## 1. Mandatory Select2 with Search Requirement (Strict Rule)

1. **Wajib Menggunakan Select2 dengan Search untuk Semua Dropdown `<select>` (Termasuk Semua Modal)**:
   - Seluruh elemen dropdown pilihan dalam project **WAJIB** menggunakan **Select2 dengan kotak pencarian (search)** (`data-search="on"` dan `minimumResultsForSearch: 0`).
   - Penggunaan tag HTML native `<select>` polos **ATAU** Select2 yang mematikan pencarian (`data-search="off"` / `minimumResultsForSearch: Infinity`) di dalam **Modal**, **Formulir**, maupun **Filter Halaman** **DILARANG KERAS**.
   - Pengecualian tunggal hanya untuk dropdown *Bulk Action* ringkas pada toolbar tabel yang diatur terpisah di `bulk-action-and-table-select2.md`.

2. **Standar Wajib Select2 di Dalam Modal (Anti-Focus Bug & Anti-Race Condition)**:
   - **WAJIB `dropdownParent`**: Setiap Select2 di dalam Bootstrap Modal WAJIB menetapkan `dropdownParent: $('#<idModal>')` agar kotak pencarian Select2 bisa diklik/difokuskan dan tidak tertutup backdrop modal.
   - **WAJIB Auto-Retry jQuery/Select2 Mount**: Inisialisasi Alpine/JS WAJIB mengecek `window.jQuery && window.jQuery.fn.select2` dengan fallback retry (`setTimeout(..., 80)`) agar tidak gagal saat script `bundle.js` dimuat setelah Alpine.
   - **WAJIB `wire:ignore` + `wire:key` Dinamis**: Bungkus `<select>` dalam `<div wire:ignore wire:key="...">` agar Livewire morphing tidak menghancurkan container Select2.
   - **WAJIB Keseragaman Tinggi & Presisi Input Form Modal**: Dilarang menambahkan `ms-2` pada `<input class="form-control">` di dalam `.form-control-wrap` (karena membuat input melenceng/overflow). Pastikan seluruh input teks dan Select2 dalam satu baris modal memiliki tinggi seragam (`38px`) dengan padding ikon kiri bersih (`padding-left: 2.35rem`).

3. **Cakupan Penggunaan**:
   - **Filter & Pemilihan**: Seperti "Pilih Layanan untuk Dikelola", filter OPD → Dataset, filter kategori, filter status, pencarian data.
   - **Formulir & Semua Modal**: Modal Tambah/Edit OPD, Modal Edit Konfigurasi Jenis Data (Dataset), Modal Skema Kolom, pilihan kategori, pilihan parent, pemilihan icon/user/role.
   - **Dinamis Form Builder**: Hanya opsi `select2` (Pilihan Dropdown Select2) yang diizinkan; tipe native `select` tunggal telah dihapus.

4. **Larangan `dropdownAutoWidth: true` (Strict Anti-Stretch Rule)**:
   - **DILARANG KERAS** menggunakan `dropdownAutoWidth: true` pada Select2 di seluruh project.
   - `dropdownAutoWidth: true` memicu bug Select2 yang mengukur elemen pencarian atau konten berlebar 100% pada `<body>`, menyebabkan dropdown melebar hingga 100vw / seluruh lebar layar monitor.
   - Selalu gunakan `dropdownAutoWidth: false` dan `width: '100%'`.

---

## 2. Format Data Komponen `<x-custom.forms.select2>`

- Format data array yang dikirimkan ke props `:data` harus menggunakan struktur:
  ```php
  [
      ['value' => 'nilai_1', 'label' => 'Label Pilihan 1'],
      ['value' => 'nilai_2', 'label' => 'Label Pilihan 2'],
  ]
  ```
- Komponen dipanggil dengan sintaks:
  ```blade
  <x-custom.forms.select2 model="namaProperti" label="Nama Label" :data="$options" />
  ```

---

## 3. Penanganan Modal & Dynamic Updates

1. **Modal `dropdownParent`**:
   - Komponen `<x-custom.forms.select2>` sudah otomatis mendeteksi `el.closest('.modal')` untuk `dropdownParent`.
   - Untuk inisialisasi kustom manual:
     ```javascript
     $(element).select2({
         width: '100%',
         dropdownParent: $(element).closest('.modal-content').length 
             ? $(element).closest('.modal-content') 
             : $('body')
     });
     ```
2. **Dynamic Livewire Re-Initialization**:
   - Jika modal dibuka atau data dropdown dimuat ulang secara dinamis, pastikan dispatch event dari backend PHP Livewire:
     ```php
     $this->dispatch('reinitselect2');
     ```
   - Listener di frontend akan otomatis menginisialisasi ulang Select2.

---

## 4. Full-Width & Mobile Viewport Styling

```css
.select2-container {
    width: 100% !important;
    max-width: 100% !important;
}
.select2-container .select2-selection--single {
    height: 36px !important;
    padding: 4px 12px !important;
    border-radius: 6px !important;
    display: flex !important;
    align-items: center !important;
}
.select2-dropdown {
    z-index: 1060 !important;
    border-radius: 12px !important;
    box-shadow: 0 10px 25px rgba(0,0,0,0.15) !important;
}
```
