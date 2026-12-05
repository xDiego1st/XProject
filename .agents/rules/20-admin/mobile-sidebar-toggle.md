---
name: mobile-sidebar-toggle
description: "Livewire SPA delegated event supervisor protocol for mobile sidebar menu toggle and desktop compact toggle navigation."
---

# Aturan Baku UI: Pengendalian Navigasi Toggle Sidebar Mobile & Kompak di Livewire SPA

Dokumen ini merupakan aturan wajib bagi seluruh AI coding agent dan pengembang pada antarmuka **Admin Back-Office SELARAS Pekanbaru** (`resources/views/partials/header.blade.php`, `resources/views/partials/sidebar.blade.php`, `resources/views/partials/scripts.blade.php`). Tombol pembuka sidebar mobile (`.nk-nav-toggle`) dan ciutkan navigasi desktop (`.nk-nav-compact`) **TIDAK BOLEH PERNAH HILANG RESPON / TIDAK BISA DI-KLIK SETELAH BERPINDAH HALAMAN**.

---

## 🚨 Akar Masalah & Pola Kegagalan yang Pernah Terjadi
1. **Kegagalan Siklus Hidup Event Listener pada Livewire SPA (`wire:navigate`)**:
   - Library bawaan DashLite (`scripts.js`) memuat skrip dengan atribut `data-navigate-once` dan mengaitkan listener jQuery langsung ke elemen saat `DOMContentLoaded`:
     ```javascript
     $toggle.on('click', function (e) { NioApp.Toggle.trigger($(this).data('target'), attr); ... });
     ```
   - Komponen header (`resources/views/partials/header.blade.php`) berada **di luar** `@persist('sidebar')`. Saat pengguna berpindah halaman menggunakan `wire:navigate`, Livewire membuang elemen `.nk-header` lama dan me-render elemen `.nk-header` baru.
   - Karena `scripts.js` berstatus `data-navigate-once`, skrip tersebut tidak dieksekusi ulang. Akibatnya, tombol `.nk-nav-toggle` baru di header kehilangan seluruh event listener click.
2. **Double Event Listener & Race Condition jika Di-Rebind Manual**:
   - Memanggil ulang `$toggle.on('click')` pada setiap `livewire:navigated` menyebabkan penggandaan listener pada elemen yang dipersistensikan (seperti tombol `.nk-nav-toggle` panah kiri di dalam `.nk-sidebar`), mengakibatkan bug double-toggle (menu langsung terbuka lalu tertutup kembali seketika).
3. **Drawer Menempel Lintas Navigasi**:
   - Saat pengguna di mobile membuka drawer sidebar lalu mengklik menu tautan untuk navigasi, drawer tidak otomatis tertutup sehingga menghalangi pandangan halaman baru.

---

## 🛡️ Standar Delegated Capture Supervisor

### 1. Delegated Event Listener Tunggal pada `document` (Capture Phase)
- Seluruh event klik pada `.nk-nav-toggle`, `.nk-nav-compact`, dan `.nk-sidebar-overlay` WAJIB dicegat menggunakan delegasi event pada objek `document` dengan fasa capture (`true`):
  ```javascript
  document.addEventListener('click', function (e) {
      var navToggle = e.target.closest('.nk-nav-toggle');
      if (navToggle) {
          e.preventDefault();
          e.stopPropagation();
          e.stopImmediatePropagation();
          var target = navToggle.getAttribute('data-target') || 'sidebarMenu';
          toggleMobileSidebar(target);
          return;
      }
      // ...
  }, true);
  ```
- **Mengapa Capture Phase?**: Fasa capture berjalan lebih dahulu sebelum event sampai ke elemen target. Dengan memanggil `e.stopImmediatePropagation()`, kita menghentikan event agar tidak memicu handler jQuery lama/usang, sekaligus menjamin tombol baru hasil morphing Livewire langsung bekerja tanpa perlu re-binding.

### 2. Guard Window Singleton
- Hindari duplikasi pendaftaran listener dengan memeriksa variabel window:
  ```javascript
  if (window._sidebarToggleSupervisorBound) return;
  window._sidebarToggleSupervisorBound = true;
  ```

### 3. Operasi State Mobile Sidebar
- Saat Buka:
  - Tambahkan class `.nk-sidebar-active` pada `.nk-sidebar`.
  - Tambahkan class `.toggle-active` pada `.nk-nav-toggle`.
  - Tambahkan class `.nav-shown` pada `document.body`.
  - Sisipkan `<div class="nk-sidebar-overlay" data-target="sidebarMenu"></div>` tepat setelah sidebar.
- Saat Tutup:
  - Hapus class `.nk-sidebar-active`.
  - Hapus class `.toggle-active`.
  - Hapus class `.nav-shown` dan pulihkan style scrolling pada body (`removeProperty('overflow')`).
  - Hapus seluruh elemen `.nk-sidebar-overlay`.

### 4. Siklus Auto-Close pada Navigasi dan Resize
- Saat pengguna berpindah halaman (`livewire:navigating` dan `livewire:navigated`):
  - Mobile drawer WAJIB otomatis tertutup agar halaman tujuan langsung terlihat bersih.
- Saat pengguna mengklik link navigasi di dalam sidebar (`.nk-sidebar .nk-menu-link:not(.nk-menu-toggle)`):
  - Mobile drawer WAJIB otomatis tertutup seketika.
- Saat ukuran layar membesar ke desktop (`window.innerWidth >= 1200`):
  - Tutup drawer mobile dan hapus overlay jika masih tertinggal.

