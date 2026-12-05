# Panduan Konfigurasi Smart Navigation Confirmation

Dokumen ini menjelaskan cara mengonfigurasi, menambah, mengubah, dan menonaktifkan aturan **Smart Navigation Confirmation** pada aplikasi SIDAK.

---

## 1. Konfigurasi Statis via `config/sidebar.php`

Untuk menambahkan aturan konfirmasi permanen pada menu sidebar, tambahkan key `navigation_confirm` pada array item menu di `config/sidebar.php`:

```php
[
    'label' => 'Command Center Peta',
    'icon' => 'ni ni-globe',
    'route' => 'kependudukan.map',
    'desc' => 'Peta Interaktif MapLibre GL JS',
    'desc_color' => 'success',
    'min_role_level' => 1,
    'navigation_confirm' => [
        'enabled' => true,
        'layout' => 'map',
        'layout_name' => 'Peta Layar Penuh (GIS)',
        'desc' => 'Halaman ini menggunakan antarmuka peta interaktif layar penuh (Spatial Command Center) yang berbeda dari tampilan admin utama. Kami sarankan membuka di tab baru.',
        'allow_new_tab' => true,
        'allow_same_tab' => true,
    ],
],
```

### Parameter Konfigurasi:

| Parameter | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `enabled` | `bool` | Ya | `true` untuk memunculkan modal konfirmasi saat diklik. |
| `layout` | `string` | Ya | Identifier layout: `map`, `public`, `fullscreen`, `different`. |
| `layout_name` | `string` | Ya | Nama label yang muncul pada badge layout di header modal. |
| `title` | `string` | Tidak | Judul nama menu (default mengambil dari `label` menu). |
| `desc` | `string` | Ya | Teks penjelasan detail mengapa halaman ini menggunakan layout khusus. |
| `allow_new_tab` | `bool` | Tidak | Menampilkan tombol "Buka di Tab Baru" (default: `true`). |
| `allow_same_tab` | `bool` | Tidak | Menampilkan tombol "Lanjutkan di Tab Ini" (default: `true`). |

---

## 2. Pengelolaan Dinamis via Antarmuka Administrator

Administrator dengan role `SUPER-ADMIN` atau `ADMINISTRATOR` dapat mengonfigurasi seluruh aturan secara grafis tanpa mengubah source code:

1. **Akses Menu**:
   - Buka **Pengaturan Web** (`/admin/web/settings`) lalu klik tab **Navigasi Sidebar**, atau
   - Buka langsung rute `/admin/system/smart-navigation`.
2. **Fitur Pengelolaan**:
   - **Pencarian Cepat**: Filter menu berdasarkan label, rute, atau section heading.
   - **Filter Status/Layout**: Menampilkan hanya rute dengan konfirmasi aktif, nonaktif, atau per layout target.
   - **Quick Switch Toggle**: Aktifkan atau nonaktifkan konfirmasi dengan satu kali klik pada toggle switch.
   - **Modal Konfigurasi Detail**: Klik ikon gerigi (pengaturan) untuk mengubah judul, tipe layout, label badge, deskripsi, dan tombol yang diizinkan.
   - **Tombol Reset ke Default**: Mengembalikan seluruh aturan ke pengaturan bawaan sistem.

---

## 3. Penyimpanan & Cache Database

- **Model Penyimpanan**: Menggunakan model `App\Models\WebSettings` dengan key:
  `sidebar_navigation_confirmations`.
- **Format Penyimpanan**: JSON string yang berisi array asosiatif terindeks route name.
- **Mekanisme Caching**:
  - `SmartNavigationService::getAllRules()` di-cache selama 1 jam (`CACHE_TTL = 3600`).
  - Cache otomatis dibersihkan (`SmartNavigationService::clearCache()`) saat admin menyimpan atau mereset pengaturan.

---

## 4. Menambahkan Konfirmasi pada Rute Baru

Jika Anda membuat modul baru yang menggunakan layout selain `layouts.base` (misal layout live streaming, layout presentasi, dsb.):

1. Daftarkan menu di `config/sidebar.php` dengan `navigation_confirm` terisi.
2. Pastikan rute tersebut tidak menggunakan `wire:navigate` bawaan agar modal dapat mengontrol eksekusi navigasi.
3. Tambahkan aturan di `App\Services\Sidebar\SmartNavigationService::getDefaultRules()` jika ingin menjadi aturan default aplikasi.
