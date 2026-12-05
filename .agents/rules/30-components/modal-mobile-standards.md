# Modal Mobile Behaviour & Responsive Drawer Standards Rule

## Scope & Target
- **Scope**: All modal components across SELARAS (Fleet & Operator Modals, SPK Assignment, Confirmation Modals, Lightbox/Photo Detail, and System Settings).

---

## 1. Anatomi & Arsitektur Layout Modal Mobile

Setiap modal dalam aplikasi wajib mengadopsi struktur 3-bagian terisolasi: **Sticky Header**, **Independent Scrollable Body**, dan **Sticky Footer**.

```
┌──────────────────────────────────────────────┐
│  STICKY HEADER (Fixed at top, z-index: 10)   │
│  [Icon] [Title & Subtitle]            [✕ Close]│
├──────────────────────────────────────────────┤
│  SCROLLABLE TABS STRIP (flex-nowrap scroll)  │
│  [Tab 1: Akun] [Tab 2: Armada] [Tab 3: Kru]  │
├──────────────────────────────────────────────┤
│                                              │
│  SCROLLABLE MODAL BODY                       │
│  - max-height: calc(100dvh - 180px)          │
│  - overscroll-behavior: contain              │
│  - touch-action: pan-y                       │
│  - Form Inputs, Map, Field Groups            │
│                                              │
├──────────────────────────────────────────────┤
│  STICKY FOOTER (Fixed at bottom, z-index: 10)│
│  [Batal / Prev]            [Simpan / Submit] │
└──────────────────────────────────────────────┘
```

---

## 2. Dimensi & Tinggi Viewport Responsif (`dvh` & `90vh`)

1. **Desktop / Tablet (≥ 768px)**:
   - Lebar modal mengikuti varian: `modal-sm` (400px), `modal-md` (540px), `modal-lg` (800px), `modal-xl` (1040px).
   - Tinggi maksimal dialog: `max-height: 90vh`.
   - Posisi: Vertically centered (`modal-dialog-centered`).
2. **Mobile (< 768px) -> Bottom Sheet Mode**:
   - Lebar modal: **100% penuh** (`max-width: 100vw; margin: 0;`).
   - Modal menempel di dasar layar (*bottom-aligned*), dengan sudut atas melengkung (`border-top-left-radius: 20px; border-top-right-radius: 20px;`).
   - Tinggi: Menggunakan Dynamic Viewport Height (`height: min(92dvh, 100%);`).
   - Dilengkapi garis pill penanda sentuh (*drag handle indicator*) di bagian atas header.

---

## 3. Scroll Trapping & Lenis Smooth Scroll Prevention

Aplikasi menggunakan library smooth-scrolling. Konten modal harus bebas dari interupsi scroll halaman belakang:

1. **Atribut Pencegah Lenis**:
   Setiap modal dialog, backdrop, dan body wajib memiliki atribut:
   ```html
   data-lenis-prevent="true"
   data-lenis-prevent-wheel="true"
   data-lenis-prevent-touch="true"
   ```
2. **Body Scroll Lock**:
   Saat modal aktif (`show`):
   ```javascript
   document.body.style.overflow = 'hidden';
   document.body.style.touchAction = 'none';
   if (window.lenis) window.lenis.stop();
   ```
   Saat modal ditutup:
   ```javascript
   document.body.style.overflow = '';
   document.body.style.touchAction = '';
   if (window.lenis) window.lenis.start();
   ```
3. **CSS Modal Body**:
   ```css
   .custom-modal-body, .modal-body {
       flex: 1 1 auto;
       overflow-y: auto !important;
       overscroll-behavior: contain !important;
       -webkit-overflow-scrolling: touch;
       touch-action: pan-y !important;
   }
   ```

---

## 4. Scrollable Tabs Strip Navigation Standard

Modal kompleks dengan navigasi multistep/multitab:

1. **Container Scrollable Sejajar**:
   ```html
   <div class="modal-tabs-wrapper px-3 py-2 bg-light border-bottom overflow-x-auto flex-nowrap"
        style="-webkit-overflow-scrolling: touch; scroll-snap-type: x mandatory;">
       <div class="d-flex align-items-center gap-2" style="width: max-content;">
           <button type="button" 
                   class="btn btn-sm rounded-pill px-3 py-2 text-nowrap d-inline-flex align-items-center gap-2"
                   style="scroll-snap-align: start;"
                   :class="activeTab === 'account' ? 'btn-primary' : 'btn-white text-muted border'">
               <em class="icon ni ni-user-circle"></em>
               <span>1. Akun Operator</span>
           </button>
       </div>
   </div>
   ```
2. **Indikator Titik Error (Validation Indicator)**:
   - Jika tab memuat kesalahan validasi, letakkan badge titik merah di dalam teks tab (`<span class="dot dot-danger ms-1"></span>`), bukan posisi absolute yang menimpa border.

---

## 5. Keyboard Avoidance & Virtual Keyboard Offset

Saat pengguna mengisi form pada perangkat mobile, virtual keyboard akan muncul dan menutupi separuh bawah layar.

1. **Meta Viewport Protection**:
   Pastikan meta viewport memuat `interactive-widget=overlays-content`.
2. **Auto-Scroll ke Active Input**:
   Gunakan listener AlpineJS pada elemen modal body:
   ```javascript
   window.visualViewport?.addEventListener('resize', () => {
       const activeEl = document.activeElement;
       if (activeEl && (activeEl.tagName === 'INPUT' || activeEl.tagName === 'TEXTAREA')) {
           activeEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
       }
   });
   ```
3. **Sticky Footer Dynamic Padding**:
   Modal footer tetap terlihat di atas keyboard berkat CSS `position: sticky; bottom: 0; background: #ffffff; z-index: 10;`.

---

## 6. Fullscreen Mode & Nested Confirmation Modal Rules

1. **Fullscreen Toggle**:
   - Untuk modal yang memuat peta interaktif (seperti MapPicker), sertakan tombol maximize fullscreen di header:
     `<button type="button" class="btn btn-icon btn-sm" @click="isMaximized = !isMaximized">`
2. **Nested Modal Rule & Z-Index Hierarchy**:
   - Jika sebuah modal memicu modal konfirmasi (misal: SweetAlert atau konfirmasi hapus):
     - Z-Index modal primer: `1050`.
     - Z-Index modal backdrop primer: `1040`.
     - Z-Index modal konfirmasi sekunder (SweetAlert): `1070`.
     - Z-Index modal backdrop sekunder: `1060`.
   - Penutupan modal sekunder TIDAK BOLEH memulihkan scroll body jika modal primer masih aktif.
