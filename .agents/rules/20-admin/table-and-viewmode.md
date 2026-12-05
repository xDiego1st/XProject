---
name: table-and-viewmode
description: "Table Dual View Mode (auto Grid view on mobile < 768px, Table view on desktop) and Mobile Floating Action Button (FAB) standard."
---

# Table Scrollable & Dual View Mode (Grid & List) Rule v2

Dokumen ini merupakan aturan baku untuk seluruh modul daftar data (*index / list pages*) berbasis Laravel Livewire pada aplikasi **SELARAS Pekanbaru** (`layouts/base.blade.php`).

Setiap pembuatan atau pembaruan halaman tabel data WAJIB mematuhi ketentuan responsive v2 berikut:

---

## 1. Adaptive View Mode Engine (Mobile-First Default)

Setiap halaman index data (seperti `SubmissionIndex`, `SubscriptionIndex`, `TableUserList`, `ArmadaInfo`, `OperatorIndex`, dll.) WAJIB mengimplementasikan dual view mode yang adaptif terhadap ukuran layar pengguna:

### A. Aturan Penentuan Mode (Resolution-Aware Default)
1. **Viewport Mobile (< 768px)**:
   - Mode default otomatis menjadi **Grid View (`grid` / `card`)**.
   - Tampilan grid card memberikan keterbacaan optimal tanpa memaksa pengguna menggeser tabel horizontal secara terus-menerus.
2. **Viewport Desktop & Tablet (≥ 768px)**:
   - Mengingat preferensi terakhir pengguna melalui Session / Query String (`session('[module]_view_mode')`).
   - Jika pengguna desktop belum pernah memilih, default adalah **Table Mode (`table` / `list`)**.

### B. Standard Livewire Trait / Controller Implementation
```php
public string $viewMode = 'table';

public function mount(): void
{
    // Cek User-Agent atau fallback session
    $isMobile = request()->header('sec-ch-ua-mobile') === '?1' 
        || preg_match('/(android|iphone|ipad|mobile)/i', (string) request()->userAgent());

    $defaultMode = $isMobile ? 'grid' : 'table';
    $this->viewMode = session('[module]_view_mode', request('view', $defaultMode));
}

public function setViewMode(string $mode): void
{
    $this->viewMode = in_array($mode, ['card', 'grid', 'table', 'list'])
        ? ($mode === 'list' ? 'table' : ($mode === 'card' ? 'grid' : $mode))
        : 'table';
    session(['[module]_view_mode' => $this->viewMode]);
}
```

### C. Client-Side Instant Alpine Fallback
Pada Blade template, gunakan Alpine store atau conditional styling agar jika browser desktop di-resize ke ukuran mobile atau sebaliknya, UI langsung beradaptasi secara elegan tanpa menunggu server round-trip:
```html
<div x-data="{ isMobile: window.innerWidth < 768 }" 
     x-on:resize.window.debounce.150ms="isMobile = window.innerWidth < 768">
```

---

## 2. Floating Action Button (FAB) Standard untuk Aksi "Buat / Tambah"

Tombol primer pembuatan data (seperti *"Buat Pengajuan"*, *"Tambah Armada"*, *"Tambah Pengguna"*) memiliki perilaku ganda:

### A. Tampilan Desktop (≥ 768px)
- Ditampilkan di header action bar kanan.
- Format: Full-button rounded-pill dengan ikon dan teks jelas.
  ```html
  <a href="{{ route('create_route') }}" 
     class="btn btn-sm btn-primary d-none d-md-inline-flex align-items-center gap-2 rounded-pill px-3 shadow-sm">
      <em class="icon ni ni-plus-circle"></em>
      <span>Buat Data Baru</span>
  </a>
  ```

### B. Tampilan Mobile (< 768px) -> Floating Action Button (FAB)
- Header action bar mobile dibersihkan dari tombol teks panjang agar tidak saling bertabrakan dan tidak terdorong keluar layar.
- Tombol dikonversi menjadi **Floating Action Button (FAB)** melayang di sudut kanan bawah:
  ```html
  <!-- Mobile Floating Action Button (FAB) -->
  <div class="d-md-none position-fixed" 
       style="bottom: max(24px, calc(16px + env(safe-area-inset-bottom))); right: max(20px, calc(16px + env(safe-area-inset-right))); z-index: 1040;">
      <a href="{{ route('create_route') }}" 
         class="btn btn-primary rounded-circle shadow-lg d-flex align-items-center justify-content-center"
         style="width: 54px; height: 54px; background: linear-gradient(135deg, #4f46e5, #4338ca); border: 2px solid #ffffff;"
         aria-label="Tambah Data Baru">
          <em class="icon ni ni-plus fs-3 text-white"></em>
      </a>
  </div>
  ```

---

## 3. Responsive Table Wrapper Rules

Jika pengguna memilih **Mode List / Tabel** pada mobile:
1. **Container Wajib**:
   - Seluruh elemen tabel WAJIB dibungkus kontainer:
     `<div class="table-responsive nk-tb-scrollable position-relative" style="-webkit-overflow-scrolling: touch;">`
2. **Min-Width Standar**:
   - Elemen `<table>` WAJIB memiliki `min-width: 780px` (atau `min-width: 860px` jika memiliki > 6 kolom) untuk mencegah kolom squished atau berhimpitan.
3. **Scroll Shadow Edge Indicator**:
   - Kontainer tabel mobile WAJIB menyertakan indikator visual gradien bayangan di tepi kanan/kiri saat tabel dapat digeser, memberikan petunjuk visual jelas kepada pengguna bahwa ada kolom tersembunyi.
4. **Sticky Identity Column (Opsional)**:
   - Kolom pertama (Nomor Tiket / Nama Pemohon / Checkbox) dapat dikonfigurasi `position: sticky; left: 0; background: #ffffff; z-index: 2;` untuk menjaga konteks data saat digeser ke kanan.
