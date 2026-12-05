---
name: admin-scroll-guarantee
description: "Zero-scroll-lock guarantee, anti-overflow containment, and active self-healing recovery protocol for Admin Back-Office views."
---

# Aturan Baku UI: Jaminan Scrolling & Anti-Lockup Halaman Admin (Scrollability Guarantee)

Dokumen ini merupakan aturan wajib bagi seluruh AI coding agent dan pengembang pada antarmuka **Admin Back-Office SELARAS Pekanbaru** (`layouts/base.blade.php`, `resources/views/livewire/lltt/**`, `resources/views/admin/**`). Halaman Admin **TIDAK BOLEH PERNAH MENGALAMI KONDISI TERKUNCI / TIDAK BISA DI-SCROLL** dalam keadaan apa pun.

---

## 🚨 Akar Masalah & Pola Kegagalan yang Pernah Terjadi
1. **Double Nested Scroll Context (`html` vs `body`)**:
   - Menyetel `overflow-y: auto !important` pada elemen `html` DAN `body` sekaligus memecah konteks scrolling menjadi bertingkat (*nested containers*), sehingga browser (terutama Safari & Chrome di macOS) dapat mengunci scroll saat pointer berada di atas kartu konten.
2. **Pembatasan Media Query Rusak (`@media (min-width: 1200px)`)**:
   - Pernah ditulis aturan pemulihan scroll hanya untuk layar `>= 1200px`. Akibatnya, setiap pengguna di layar < 1200px (laptop 13", layar split-screen, tablet, atau jendela resized) mengalami freeze total karena class DashLite `body.nav-shown` menyetel `overflow: hidden`.
3. **SweetAlert2 Auto-Close Scroll Leak**:
   - Notifikasi `Swal.fire` (seperti saat sukses simpan setting atau bukti pembayaran) menyetel `swal2-shown` dan `document.body.style.overflow = 'hidden'`. Saat alert tertutup otomatis oleh timer (4 detik) atau dimorf oleh Livewire, event cleanup tidak terpanggil dan scroll terkunci permanen.
4. **Orphaned `body.modal-open` & Backdrops**:
   - Modal yang ditutup tanpa memanggil pemulihan scroll atau backdrop `.nk-sidebar-overlay` yang tertinggal di DOM menutupi seluruh layar secara tidak terlihat dan mencegat seluruh input wheel/touch.

---

## 🛡️ 4 Pilar Standar Bebas Kunci (Zero-Lock Guarantee)

### 1. Unified Viewport Scroll Root Standard
- `html` dan `body` WAJIB mengadopsi standar viewport scroll tunggal:
  ```css
  html {
      overflow-x: hidden !important;
      overflow-y: auto !important;
      min-height: 100vh !important;
  }

  body {
      overflow-x: hidden !important;
      overflow-y: auto !important;
      min-height: 100vh !important;
  }
  ```

### 2. Universal Anti-Lockup Across ALL Screen Sizes (Zero Media Query Restriction)
- ❌ **DILARANG KERAS** membatasi pemulihan scroll di dalam `@media (min-width: 1200px)`.
- ✅ **WAJIB** menerapkan pemulihan scroll tanpa batas resolusi layar:
  ```css
  body.nav-shown,
  body.toggle-shown,
  body.swal2-shown,
  html.swal2-shown {
      overflow-y: auto !important;
      overflow-x: hidden !important;
      height: auto !important;
  }
  ```

### 3. Modern CSS `:has()` Fail-Safe untuk Modal Open
- Jangan biarkan class `modal-open` mengunci scrolling jika sebenarnya tidak ada modal aktif di layar:
  ```css
  /* Hanya modal yang benar-benar terbuka yang diizinkan mengunci scroll latar */
  body.modal-open:has(.modal.show),
  body.modal-open:has([data-selaras-modal][data-modal-open="true"]) {
      overflow-y: hidden !important;
  }

  /* Jika tidak ada modal yang sedang show, body WAJIB tetap bisa di-scroll */
  body.modal-open:not(:has(.modal.show)):not(:has([data-selaras-modal][data-modal-open="true"])) {
      overflow-y: auto !important;
      overflow-x: hidden !important;
  }
  ```

### 4. Active Self-Healing JavaScript Scroll Supervisor
- Pada `layouts/base.blade.php`, pengawas `purgeOrphanedBackdrops()` harus aktif di berbagai event:
  - `DOMContentLoaded`, `livewire:navigated`, `hidden.bs.modal`, `resize`, `popstate`, `pageshow`.
  - Livewire hooks: `morph.updated`, `commit`.
  - **Self-Healing Wheel Listener**:
    ```javascript
    window.addEventListener('wheel', function() {
        if (!document.querySelector('.modal.show:not([style*="display: none"]), [data-selaras-modal][data-modal-open="true"]')) {
            if (document.body.style.overflow === 'hidden' || document.documentElement.style.overflow === 'hidden' || document.body.classList.contains('modal-open')) {
                purgeOrphanedBackdrops();
            }
        }
    }, { passive: true });
    ```
- Pada pemanggilan SweetAlert (`Swal.fire`), **WAJIB** menyertakan:
  ```javascript
  scrollbarPadding: false,
  heightAuto: false,
  didClose: () => {
      if (typeof window.purgeOrphanedBackdrops === "function") {
          window.purgeOrphanedBackdrops();
      }
  }
  ```
- Bersihkan `.nk-sidebar-overlay` secara otomatis kapan pun sidebar tidak berada dalam status `.nk-sidebar-active` aktif.

---

## 📋 Checklist Verifikasi Agen
Sebelum menyelesaikan tugas apa pun yang menyentuh layout, modal, atau settings:
1. [ ] Apakah halaman admin dapat di-scroll vertikal secara bebas menggunakan mouse wheel dan keyboard?
2. [ ] Apakah scrolling tetap berfungsi normal setelah tombol submit/simpan diklik dan notifikasi SweetAlert muncul/hilang?
3. [ ] Apakah scrolling tetap lancar pada resolusi layar laptop / split screen (< 1200px)?
4. [ ] Apakah tidak ada elemen `.modal-backdrop` atau `.nk-sidebar-overlay` yatim (*orphaned*) yang tertinggal di DOM?

