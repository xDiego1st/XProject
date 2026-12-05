---
name: modal-scroll-lenis
description: "Lenis smooth scroll compatibility, natural mouse wheel forwarding, and modal scroll isolation standards for public views."
---

# Aturan Desain & Interaksi Modal: Scrollable Modal & Lenis Smooth Scroll Compatibility

## Konteks & Latar Belakang
Aplikasi ini mengaktifkan **Lenis Smooth Scroll** (`window.lenis`) secara global pada halaman publik.
Secara default, Lenis mencegat (*hijacks*) seluruh event mouse wheel dan touch pada `window`/`document`. Jika modal dibuat tanpa atribut dan handler pencegah Lenis yang lengkap, pengguna **tidak akan bisa men-scroll konten modal saat mouse diarahkan ke area modal**.

Setiap kali membuat atau memperbarui komponen Modal (seperti Modal Preview, Modal Konfirmasi, Modal Detail, dsb.), WAJIB mengikuti standar interaksi scroll berikut:

---

## 1. Atribut Wajib Lenis Prevention & Natural Scroll
Tambahkan atribut proteksi Lenis pada backdrop, dialog, content, dan scrollable body:
- `data-lenis-prevent="true"`
- `data-lenis-prevent-wheel="true"`
- `data-lenis-prevent-touch="true"`
- Class `allow-natural-scroll` pada backdrop dan modal body.

Contoh pada markup Blade:
```html
<div class="custom-modal-backdrop allow-natural-scroll" tabindex="-1" role="dialog" aria-modal="true"
    x-data="{ ... }"
    @wheel="forwardWheel($event)"
    data-lenis-prevent="true"
    data-lenis-prevent-wheel="true"
    data-lenis-prevent-touch="true">
    <div class="custom-modal-dialog" data-lenis-prevent="true" data-lenis-prevent-wheel="true" data-lenis-prevent-touch="true">
        <div class="custom-modal-content" data-lenis-prevent="true" data-lenis-prevent-wheel="true" data-lenis-prevent-touch="true">
            <!-- Header -->
            ...
            <!-- Scrollable Body -->
            <div class="custom-modal-body allow-natural-scroll" x-ref="modalBody"
                data-lenis-prevent="true" data-lenis-prevent-wheel="true" data-lenis-prevent-touch="true"
                @wheel.stop>
                ...
            </div>
            <!-- Footer -->
            ...
        </div>
    </div>
</div>
```

---

## 2. Event Handler `forwardWheel` (Mouse Hover Scroll Forwarding)
Seringkali mouse pengguna berada di area header modal, padding dialog, atau tepi modal. Agar scroll mouse tetap berfungsi mulus saat cursor berada di area mana pun di dalam modal:
1. Pasang `@wheel="forwardWheel($event)"` pada backdrop modal luar.
2. Pasang `@wheel.stop` pada elemen scrollable body (`x-ref="modalBody"`).
3. Buat method `forwardWheel(e)` di Alpine.js:
```javascript
forwardWheel(e) {
    e.stopPropagation();
    const bodyEl = this.$refs.modalBody;
    if (!bodyEl) return;
    if (!bodyEl.contains(e.target) || e.target === bodyEl) {
        bodyEl.scrollTop += e.deltaY;
        e.preventDefault();
    }
}
```

---

## 3. Lifecycle Lenis & Body Scroll Retention (Anti-Reset Scroll)
Saat modal terbuka:
1. **Simpan Posisi Scroll Aktif**:
   `this.savedScroll = window.lenis ? window.lenis.scroll : (window.scrollY || window.pageYOffset || document.documentElement.scrollTop || 0);`
2. Hentikan Lenis: `if (window.lenis && typeof window.lenis.stop === 'function') window.lenis.stop();`
3. Kunci scroll body: `document.body.classList.add('modal-open'); document.body.style.overflow = 'hidden';`
4. **Jaga Posisi Scroll Tetap Utuh**:
   Pastikan di `$nextTick` posisi scroll tetap sinkron pada `savedScroll`.

Saat modal ditutup / dibersihkan:
1. Pulihkan body: `document.body.classList.remove('modal-open'); document.body.style.overflow = '';`
2. Mulai kembali Lenis: `if (window.lenis && typeof window.lenis.start === 'function') window.lenis.start();`
3. **Kembalikan Scroll ke Posisi Semula**:
   `if (window.lenis && typeof window.lenis.scrollTo === 'function') { window.lenis.scrollTo(this.savedScroll, { immediate: true }); } else { window.scrollTo({ top: this.savedScroll, behavior: 'instant' }); }`
4. Pasang `MutationObserver` pengaman di `init()` untuk mendeteksi jika modal dihapus dari DOM oleh Livewire re-render tanpa sempat mengeksekusi `closeModal()`.

---

## 4. CSS Wajib untuk Modal Body (Dilarang height: 100vh pada body)
> **PERINGATAN KRUSIAL**: DILARANG KERAS menetapkan `height: 100vh !important` pada `body` saat modal terbuka! Menetapkan `height: 100vh` akan menciutkan tinggi dokumen dan memaksa browser mereset posisi scroll (`window.scrollY`) ke 0 (puncak halaman).

Gunakan aturan CSS yang aman:
```css
body.modal-open,
body.has-custom-modal {
    overflow: hidden !important;
    overscroll-behavior: none !important;
    touch-action: none !important;
    /* JANGAN PERNAH menambahkan height: 100vh !important disini */
}

.custom-modal-body {
    flex: 1 1 auto;
    overflow-y: auto !important;
    max-height: calc(min(90vh, 780px) - 220px); /* Kurangi tinggi header + footer */
    overscroll-behavior: contain !important;
    -webkit-overflow-scrolling: touch;
    touch-action: pan-y !important;
}

/* Responsif Mobile */
@media (max-width: 575.98px) {
    .custom-modal-body {
        max-height: calc(100dvh - 220px) !important;
    }
}
```

---

## 5. Arsitektur File & Standar Visual Modal Halaman Public (Wajib Terpisah)
Setiap pembuatan atau pembaruan modal pada halaman publik (public booking, tracking, klaim akun, info rincian, dsb.) WAJIB mematuhi ketentuan arsitektur dan visual berikut:

### A. Wajib Dibuat Sebagai File Partial Terpisah
- **Lokasi File**: Seluruh modal publik WAJIB dibuat sebagai file Blade terpisah di direktori:
  `resources/views/partials/public/[nama-modal].blade.php`
- **DILARANG KERAS**: Menuliskan modal secara inline di dalam file komponen field (`dinamis-field`), layout umum, atau langsung menumpuk di tengah-tengah form view.
- **Penyertaan File**: Modal disertakan secara eksplisit di bagian bawah view halaman publik utama menggunakan `@include`:
  ```blade
  <!-- Bagian Bawah resources/views/livewire/public/booking/index.blade.php -->
  @include('partials.public.booking-preview-modal')
  @include('partials.public.booking-success-modal')
  @include('partials.public.booking-legacy-claim-modal')
  @include('partials.public.booking-lookup-preview-modal')
  ```

### B. Standar Visual & Hierarki Desain Mewah (Luxury UI)
Setiap modal publik wajib mengadopsi standar visual dari **Booking Preview Modal**:
1. **Backdrop & Container**:
   - Menggunakan class `.bk-preview-modal-backdrop.allow-natural-scroll`.
   - Menggunakan atribut pencegahan Lenis: `data-lenis-prevent="true" data-lenis-prevent-wheel="true" data-lenis-prevent-touch="true"`.
   - Dialog: `.bk-preview-modal-dialog` (maksimal lebar `540px - 620px`).
   - Content: `.bk-preview-modal-content` dengan sudut membulat mewah (`border-radius: 20px`).
2. **Executive Header**:
   - Latar belakang gradien vibran berbayang lembut (misal: emerald/forest green untuk success, navy/sapphire untuk info).
   - Ikon modul di dalam lingkaran pulse ring:
     `<div class="bk-preview-icon-wrapper mx-auto mb-2"><div class="bk-preview-icon-ring"></div><div class="bk-preview-icon-badge"><i class="..."></i></div></div>`
   - Badge pill di bawah ikon: `.bk-pill-preview`.
   - Judul tebal (`.bk-preview-modal-title`) dan subtitle keterangan putih transparan (`.bk-preview-modal-subtitle`).
   - Tombol close bulat elegan di sudut kanan atas: `.bk-preview-close-btn`.
3. **Structured Modal Body**:
   - Kartu data utama: `.bk-preview-service-card` dengan border lembut dan bayangan halus.
   - Tag status / arsip: `.bk-preview-tag`.
   - Grid tile spesifikasi data: `.bk-preview-spec-tile` berisi label kecil uppercase, ikon berwarna di lingkaran lembut (`.bk-spec-icon-badge`), dan nilai teks tebal rapi.
   - Kotak info notifikasi: Alert bergaris aksen dengan ikon dan teks penjelas.
4. **Sticky Footer Actions**:
   - Container: `.bk-preview-modal-footer.bg-white.border-top`.
   - Tombol-tombol berbentuk rounded-pill penuh (`.bk-preview-btn-edit`, `.bk-preview-btn-confirm`) dengan transisi halus dan gap yang cukup (`gap-3`).
