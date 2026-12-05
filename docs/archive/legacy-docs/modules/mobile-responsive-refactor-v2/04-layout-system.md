# Modul 04 — Arsitektur Layout, Grid & Viewport System
## SELARAS Pekanbaru — Mobile Responsive Refactor v2

---

## 1. Arsitektur Struktur Layout Utama (DashLite Shell)

Sistem admin **SELARAS Pekanbaru** menggunakan layout dasar yang terstruktur dalam file `resources/views/layouts/base.blade.php`:

```
┌────────────────────────────────────────────────────────────┐
│ .nk-app-root                                               │
│ ┌────────────────────────────────────────────────────────┐ │
│ │ .nk-main                                               │ │
│ │ ┌───────────────┬────────────────────────────────────┐ │ │
│ │ │ .nk-sidebar   │ .nk-wrap                           │ │ │
│ │ │ (Off-canvas   │ ┌────────────────────────────────┐ │ │ │
│ │ │  drawer on    │ │ .nk-header (Fixed top, sticky) │ │ │ │
│ │ │  mobile)      │ ├────────────────────────────────┤ │ │ │
│ │ │               │ │ .nk-content                    │ │ │ │
│ │ │               │ │   .container-fluid             │ │ │ │
│ │ │               │ │     .nk-content-inner          │ │ │ │
│ │ │               │ │       {{ $slot }}              │ │ │ │
│ │ │               │ ├────────────────────────────────┤ │ │ │
│ │ │               │ │ .nk-footer (Safe-area padded)  │ │ │ │
│ │ │               │ └────────────────────────────────┘ │ │ │
│ │ └───────────────┴────────────────────────────────────┘ │ │
│ └────────────────────────────────────────────────────────┘ │
└────────────────────────────────────────────────────────────┘
```

---

## 2. Standar Viewport & Penghapusan Skrip Hack

### A. Viewport Tag Standar Baku
Setiap layout (`base.blade.php`, `base-user.blade.php`, `app.blade.php`, `public.blade.php`) wajib menyertakan tag viewport murni berikut:
```html
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, viewport-fit=cover, interactive-widget=overlays-content">
```

### B. Penghapusan Skrip Dinamis Bermasalah
Skrip eksisting yang menyusutkan viewport secara paksa:
```html
<!-- WAJIB DIHAPUS DARI SELURUH FILE LAYOUT -->
<script>
    if (window.screen.width <= 767 || window.innerWidth <= 767) {
        document.getElementById('viewport-meta').setAttribute('content', 'width=device-width, initial-scale=0.9, ...');
    }
</script>
```
*Dampak penghapusan*: Tampilan kembali tajam (*pixel-perfect*), font tidak lagi menyusut di bawah batas keterbacaan, dan peta GIS Leaflet/MapLibre menghitung koordinat sentuhan jari secara presisi 100%.

---

## 3. Matriks Breakpoint & Perilaku Layout

| Breakpoint | Lebar Viewport | Status Sidebar | Status Tampilan Data | Status Header Tools |
| :--- | :--- | :--- | :--- | :--- |
| **Micro (xs)** | `320px - 359px` | Off-canvas Drawer | **Grid Mode Only (1 Kolom)** | FAB Only, Icon Search |
| **Compact** | `360px - 389px` | Off-canvas Drawer | **Grid Mode Default (1 Kolom)** | FAB, Icon Tools |
| **Standard Mobile** | `390px - 411px` | Off-canvas Drawer | **Grid Mode Default (1 Kolom)** | FAB + Bottom Sheet Filter |
| **Large Mobile** | `412px - 639px` | Off-canvas Drawer | **Grid Mode Default (1 Kolom)** | FAB + Bottom Sheet Filter |
| **Tablet Portrait (sm)** | `640px - 767px` | Off-canvas Drawer | **Grid Mode Default (2 Kolom)** | Dual-View Switch, FAB |
| **Tablet Landscape (md)**| `768px - 1023px` | Compact Mini-Bar | **Tabel / Grid (User Preference)** | Full Toolbar |
| **Desktop (lg/xl)** | `≥ 1024px` | Persistent Full Sidebar | **Tabel Mode Default** | Full Toolbar + Action Button |

---

## 4. Penanganan Safe Area Insets (iOS Dynamic Island & Android Bars)

Elemen antarmuka yang bersentuhan dengan tepi terluar layar wajib diberi penyesuaian (*padding inset*):

```css
/* 1. Header Bar Fixed */
.nk-header.nk-header-fixed {
    padding-top: max(8px, env(safe-area-inset-top));
    padding-left: max(16px, env(safe-area-inset-left));
    padding-right: max(16px, env(safe-area-inset-right));
}

/* 2. Content Body Spacing */
.nk-content {
    padding-top: max(75px, calc(65px + env(safe-area-inset-top))) !important;
    padding-bottom: max(32px, calc(16px + env(safe-area-inset-bottom)));
}

/* 3. Sticky Bottom Action Bar */
.mobile-sticky-action-bar {
    position: fixed;
    bottom: 0;
    left: 0;
    right: 0;
    z-index: 1030;
    background: rgba(255, 255, 255, 0.98);
    backdrop-filter: blur(8px);
    border-top: 1px solid #e2e8f0;
    padding-top: 12px;
    padding-left: max(16px, env(safe-area-inset-left));
    padding-right: max(16px, env(safe-area-inset-right));
    padding-bottom: max(16px, env(safe-area-inset-bottom));
    box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.06);
}

/* 4. Floating Action Button (FAB) */
.mobile-fab-container {
    position: fixed;
    bottom: max(24px, calc(16px + env(safe-area-inset-bottom)));
    right: max(20px, calc(16px + env(safe-area-inset-right)));
    z-index: 1040;
}
```

---

## 5. Dynamic Viewport Units (`100dvh` vs `100vh`)

Pada browser mobile (Chrome Android dan Safari iOS), saat pengguna men-scroll, baris alamat browser (*address bar*) akan mengecil atau bersembunyi. Penggunaan `100vh` klasik menyebabkan bagian bawah modal atau form terpotong karena browser tidak menghitung dinamisnya address bar.

* **Aturan Baku**:
  - Untuk seluruh modal layar penuh, bottom sheet, dan sidebar mobile:
    Gunakan **`100dvh` (Dynamic Viewport Height)** dengan fallback `100vh`:
    ```css
    .modal-bottom-sheet {
        max-height: 92vh;
        max-height: 92dvh;
    }
    .mobile-fullscreen-dialog {
        height: 100vh;
        height: 100dvh;
    }
    ```

---

## 6. Penanganan Rotasi Layar (Landscape Mode Handling)

Saat smartphone diputar horizontal (tinggi viewport < 500px):
1. **Header Collapse**: Header fixed menyusutkan tinggi dari 65px menjadi 48px.
2. **Modal Adaptation**: Bottom sheet beralih dari format drawer bawah menjadi modal 2-kolom yang dapat di-scroll penuh secara independen.
3. **Peta Auto-Resize**: Memanggil `map.invalidateSize()` secara otomatis setelah rotasi selesai.
