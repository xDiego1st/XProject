# Button Spacing & Action Button Standards

## Scope & Target
- **Scope**: All buttons (`<button>`, `<a>` with `.btn`), button groups, and action button toolbars across Livewire, Blade templates, and modals.

---

## 1. Default Button Spacing: `gap-3`

1. **Di Dalam Button (Icon + Teks Label)**:
   - Standar tombol reguler menggunakan `gap-3`:
     ```html
     <button class="btn btn-primary d-inline-flex align-items-center justify-content-center gap-3">
         <em class="icon ni ni-plus"></em>
         <span>Tambah Data Baru</span>
     </button>
     ```
2. **Antar Button (Container Aksi / Dialog Footer)**:
   - Container pembungkus tombol utama (modal footer, form action bar, card action groups) WAJIB menggunakan `gap-3`:
     ```html
     <div class="d-flex align-items-center gap-3">
         <button type="button" class="btn btn-outline-light">Batal</button>
         <button type="submit" class="btn btn-primary">Simpan</button>
     </div>
     ```

---

## 2. Pengecualian Terkendali (Permitted Compact Spacing)

Untuk mencegah button overflow atau wrapping yang merusak tampilan pada layar smartphone (< 576px):
1. **Compact Mobile Toolbars & Table Action Chips**:
   - Diizinkan menggunakan `gap-2` pada baris tombol aksi tabel padat (`user-action-btn`), filter toolbar, atau header navigation strips:
     ```html
     <div class="d-flex align-items-center gap-2 flex-nowrap">
         <button class="btn btn-sm btn-icon btn-white border">...</button>
         <button class="btn btn-sm btn-icon btn-white border">...</button>
     </div>
     ```
2. **Small Buttons (`.btn-sm` / `.btn-xs`)**:
   - Spacing internal icon-to-label pada tombol kecil dapat menggunakan `gap-2` agar proporsional dengan ukuran font 12px.

---

## 3. Aturan Integritas Class
- ❌ **Dilarang** menggunakan class pecahan/desimal seperti `gap-1.5` atau `gap-2.5` pada lingkungan Bootstrap 5 / DashLite Admin.
- ✅ Gunakan class standar Bootstrap `gap-2` atau `gap-3`.
