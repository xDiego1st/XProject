# Responsive Form Layout & Field Architecture Rule

## Scope & Target
- **Scope**: Form layouts, form groups, input fields, and interactive Livewire form components in SELARAS (including `DinamisForm`, Fleet & Operator Add/Edit Forms, SPK Assignment, User Profiles, and Master Data).

---

## 1. Grid Collapse & Input Sizing Policy

1. **Aturan Runtuh Kolom (Single-Column on Mobile)**:
   - Seluruh baris form multi-kolom (`.row.g-3`) WAJIB runtuh menjadi `col-12` pada layar `< 768px`.
   - Dilarang memaksakan 2 field berdampingan pada mobile jika memuat label teks panjang atau input format nominal/tanggal.
2. **Standard Input Height & Typography**:
   - Tinggi default elemen input (`.form-control`, `.form-select`): **`42px`**, sedangkan `.select2-container .select2-selection--single` WAJIB: **`36px !important`** (bukan 46px).
   - **Aturan Anti Auto-Zoom iOS**:
     Pada mobile (`< 768px`), seluruh input teks WAJIB memiliki `font-size: 16px !important;`.
   - Sudut kelengkungan (*border radius*): Menggunakan `rounded-3` (8px).

---

## 2. Posisi Label, Bantuan, & Pesan Validasi

1. **Label Posisi Atas (Top-Aligned Labels)**:
   - Label formulir diletakkan di atas input (`<label class="form-label fw-bold fs-13px text-dark mb-2">`).
   - Tanda wajib diisi (*required asterisk*) menggunakan warna merah tegas: `<span class="text-danger">*</span>`.
2. **Pesan Validasi Error (Livewire Validation)**:
   - Pesan error ditempatkan tepat di bawah input dengan margin atas teratur:
     ```html
     @error('field_name')
         <span class="d-flex align-items-center gap-1 text-danger fs-12px mt-1 animate__animated animate__fadeIn">
             <em class="icon ni ni-alert-circle"></em>
             <span>{{ $message }}</span>
         </span>
     @enderror
     ```
   - Input yang mengalami error wajib menerima class border merah: `.is-invalid` atau `border-danger`.

---

## 3. Komponen Select2 & Public Select2 Behaviour

1. **Full-Width Enforcement**:
   - Seluruh instance Select2 WAJIB diinisialisasi dengan konfigurasi `width: '100%'`:
     ```javascript
     $(element).select2({
         width: '100%',
         dropdownParent: $(element).closest('.modal-content').length 
             ? $(element).closest('.modal-content') 
             : $('body')
     });
     ```
2. **CSS Overrides untuk Mobile Viewport**:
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
3. **Dropdown Positioning pada Virtual Keyboard**:
   - Jika Select2 dibuka saat keyboard aktif, dropdown harus memposisikan dirinya di area yang terlihat (*flip direction auto*).

---

## 4. File Upload, Attachment & Photo Capture Behaviour

1. **Mobile Direct Camera Capture**:
   - Pada form mobile yang membutuhkan foto fisik (seperti foto septic tank, foto armada, bukti transfer retribusi), input file WAJIB mendukung penangkapan langsung dari kamera HP:
     ```html
     <input type="file" wire:model="photo" accept="image/*" capture="environment" class="d-none" id="cameraUploadInput">
     ```
2. **Responsive Dropzone**:
   - Dropzone pada desktop dapat berukuran `160px` tinggi, namun pada mobile harus kompak (**`100px` - `120px`**) agar tidak memakan seluruh bidang layar.
   - Menyediakan tombol jelas: *"Ambil Foto dari Kamera"* atau *"Pilih dari Galeri"*.
3. **Thumbnail Pratinjau Terpadu**:
   - Foto pratinjau wajib menggunakan kontainer `aspect-ratio: 16/9` atau `aspect-ratio: 1/1` dengan `object-fit: cover; border-radius: 12px;`.
   - Dilengkapi tombol hapus (*trash icon*) yang mudah ditekan jempol (`40x40px`).

---

## 5. Checkbox, Radio, & Toggle Switch Standards

1. **Touch Target Expansion**:
   - Seluruh Checkbox & Radio WAJIB dibungkus dalam container card atau label sentuh penuh:
     ```html
     <label class="custom-control-label-card d-flex align-items-center gap-3 p-3 rounded-3 border cursor-pointer transition-all"
            :class="selected ? 'bg-primary-dim border-primary' : 'bg-white border-light-subtle'">
         <input type="checkbox" wire:model="item" class="form-check-input flex-shrink-0" style="width: 20px; height: 20px;">
         <div class="flex-grow-1">
             <div class="fw-bold text-dark fs-14px">Label Opsi Pilihan</div>
             <small class="text-muted">Keterangan rinci opsi pilihan yang dapat dipahami pengguna.</small>
         </div>
     </label>
     ```
2. **Switch Controls**:
   - Komponen toggle switch pada mobile wajib memiliki dimensi minimal panjang 48px dan tinggi 26px.

---

## 6. Form Action Buttons (Sticky Save / Submit Bar)

1. **Dekstop Layout**:
   - Tombol "Batal" dan "Simpan Data" berada di kanan bawah form dengan jarak `gap-3`.
2. **Mobile Layout (< 768px)**:
   - Dilarang menempatkan tombol submit di bagian bawah halaman panjang tanpa sticky bar.
   - Formulir bertingkat wajib menyediakan **Sticky Bottom Form Action Bar**:
     ```html
     <div class="mobile-sticky-form-footer d-md-none position-fixed bottom-0 start-0 end-0 bg-white border-top p-3 shadow-lg"
          style="z-index: 1030; padding-bottom: max(16px, env(safe-area-inset-bottom));">
         <div class="d-flex align-items-center gap-2">
             <button type="button" wire:click="cancel" class="btn btn-outline-secondary rounded-pill flex-fill py-2">
                 Batal
             </button>
             <button type="submit" wire:loading.attr="disabled" class="btn btn-primary rounded-pill flex-fill py-2 shadow-sm">
                 <span wire:loading.remove>Simpan Data</span>
                 <span wire:loading><em class="icon ni ni-loader animate-spin me-1"></em>Menyimpan...</span>
             </button>
         </div>
     </div>
     ```

---

## 7. Zero Decimal Class Rule (Bootstrap 5 & DashLite Admin Scope)

Pada template Admin (DashLite / Bootstrap 5):
* ❌ DILARANG: `p-2.5`, `py-3.5`, `gap-1.5`, `mb-2.5`.
* ✅ WAJIB: `p-3`, `py-3`, `px-4`, `gap-3`, `mb-3`, `mb-4`.
*(Catatan: Halaman Public Portal berbasis Tailwind CSS dapat menggunakan utility standard Tailwind seperti `p-3.5` sesuai konfigurasi Tailwind).*
