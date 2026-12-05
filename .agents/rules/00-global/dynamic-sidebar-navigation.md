# Mandatory Dynamic Sidebar Navigation & Cross-Layout Standard

## Ringkasan Aturan
Setiap AI Agent yang membuat, memodifikasi, atau merefaktor menu sidebar dinamis di aplikasi SIDAK WAJIB mematuhi arsitektur **Smart Navigation Confirmation** untuk setiap rute yang mengarah ke tata letak berbeda (Cross-Layout) atau eksternal.

---

## 1. Larangan Mutlak (Prohibitions)

1. **DILARANG** menghubungkan menu yang membuka layout berbeda (`layouts.cctv-fullscreen`, `layouts.map`, `layouts.public`, standalone view seperti `download-apk-surveyor.blade.php`, atau URL eksternal) langsung menggunakan `wire:navigate` atau navigasi instan tanpa modal konfirmasi.
2. **DILARANG** memasang event pemicu konfirmasi modal pada menu induk accordion (`has-sub`, `.nk-menu-toggle`). Menu parent hanya bertugas untuk expand/collapse submenu tanpa memicu modal atau mengubah rute.
3. **DILARANG** menulis pengecekan hardcoded rute (misalnya `@if(!str_starts_with($route, 'kependudukan.'))`) di dalam Blade. Seluruh pengecekan harus berbasis metadata deklaratif `navigation_confirm` yang dikelola oleh `App\Services\Sidebar\SmartNavigationService`.
4. **DILARANG** melakukan navigasi asinkron saat membuka tab baru yang dapat memicu popup blocker browser. Eksekusi `window.open` wajib sinkron pada user click handler dengan flag `noopener,noreferrer`.
5. **DILARANG** mengizinkan navigasi ke skema URI berbahaya (`javascript:`, `data:`, `vbscript:`) atau URL phising eksternal tanpa validasi via `SmartNavigationService::isSafeDestination()`.

---

## 2. Kewajiban Pengembang (Mandatory Practices)

1. **Deklarasi Metadata di `config/sidebar.php`**:
   Saat menambahkan menu dengan layout berbeda, sertakan struktur metadata:
   ```php
   'navigation_confirm' => [
       'enabled' => true,
       'layout' => 'map', // map | public | fullscreen | different
       'layout_name' => 'Peta Layar Penuh (GIS)',
       'desc' => 'Halaman ini menggunakan antarmuka peta interaktif layar penuh yang berbeda dari tampilan admin utama.',
       'allow_new_tab' => true,
       'allow_same_tab' => true,
   ],
   ```
2. **Penggunaan Komponen Reusable**:
   Gunakan selalu komponen modal kanonikal:
   `<x-custom.modal.navigation-confirmation />`
   yang terintegrasi di `resources/views/partials/sidebar.blade.php`.
3. **Pemberian 3 Pilihan kepada Pengguna**:
   - **Buka di Tab Baru** (Disarankan) -> tab saat ini tetap utuh, pekerjaan/form pengguna aman.
   - **Lanjutkan di Tab Ini** -> navigasi penuh via `window.location.href` dengan unmount modal yang bersih.
   - **Batalkan** -> modal ditutup, tetap di halaman saat ini.
4. **Dukungan Dual-Theme & A11y**:
   - Wajib kompatibel dengan Light Mode dan Dark Mode (5 Quad-Ancestor Selectors).
   - Touch target tombol minimal 44x44px untuk kenyamanan perangkat sentuh/ponsel.
   - Keyboard support: Tombol `Escape` wajib menutup modal.
5. **Pengelolaan via Admin Panel**:
   Setiap aturan navigasi wajib dapat diaktifkan/dinonaktifkan dan diedit keterangannya secara runtime melalui Admin Panel (`/admin/web/settings` -> Tab Navigasi Sidebar atau `/admin/system/smart-navigation`).
