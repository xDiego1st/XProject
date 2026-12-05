---
name: executive-header-actions
description: "Mandatory UI standard for Executive Header Action Tools: limit visible buttons to 1–2 primary actions, group secondary actions inside the More button (⋮) dropdown, and collapse header action buttons to icon-only with Bootstrap tooltips on mobile (<576px)."
---

# Executive Header Action Tools, More Button & Mobile Icon-Only Tooltip Standard

Aturan baku UI untuk sisi kanan header halaman (`<!-- Sisi Kanan: Action Tools (Slot) -->` pada `<x-custom.table.executive-header>`) di seluruh aplikasi SIDAK / SELARAS Pekanbaru.

---

## 1. Prinsip Utama

1. **Maksimal 1–2 Tombol Terlihat Langsung (`<x-slot:actions>`)**:
   - Tampilkan hanya aksi paling utama (misal **Primary CTA** seperti `Tambah Data` + maksimal 1 aksi cepat seperti `Segarkan`).
   - **DILARANG** menjejerkan 4–6 tombol sekaligus di sisi kanan header karena memenuhi ruang horizontal dan berantakan di layar sempit.
2. **Aksi Sekunder Masuk ke More Button (`<x-slot:moreActions>`)**:
   - Semua aksi tambahan (Import, Riwayat Import, Export, Buka Semua, Tutup Semua, Pengaturan, dsb.) WAJIB dikelompokkan ke dalam dropdown **More Button** (`ni-more-v`) bawaan `<x-custom.table.executive-header>` melalui `<x-slot:moreActions>` dan `<x-custom.table.header-more-item>`.
3. **Mobile (`< 576px`): Icon-Only + Tooltip Wajib**:
   - Setiap tombol aksi header WAJIB menggunakan `<x-custom.table.header-action-button>` (atau class `.exec-action-btn` + `.exec-action-label`) sehingga pada tampilan desktop menampilkan **ikon + label**, sedangkan pada tampilan mobile (`< 576px`) otomatis menyusut menjadi **ikon saja (icon-only)** berukuran `38×38px` dengan atribut tooltip (`data-bs-toggle="tooltip"`, `data-bs-placement="bottom"`, `title="..."`, `aria-label="..."`).
   - Tombol **More Button** (`⋮`) wajib dibungkus `<span data-bs-toggle="tooltip" title="Opsi Lainnya">` agar tidak bentrok dengan `data-bs-toggle="dropdown"` pada `<button>`.
4. **Anti-Clipping & Dual-Theme Wajib**:
   - `.exec-header-wrap` wajib `position: relative; z-index: 1050; overflow: visible !important;`.
   - More button dropdown wajib memakai `data-bs-display="static"`, `dropdown-menu-end`, `z-index: 1065`, serta styling dari `resources/css/components/executive-header-actions.css` yang kompatibel penuh Light Mode dan 5 Quad-Ancestor Dark Mode.
5. **Livewire Loading State Aman**:
   - Setiap tombol aksi dan item dropdown Livewire wajib memiliki `wire:target` spesifik, `wire:loading.attr="disabled"`, `wire:loading.remove`, dan `wire:loading style="display: none;"` (otomatis ditangani oleh `<x-custom.table.header-action-button>` dan `<x-custom.table.header-more-item>`).

---

## 2. Contoh Penggunaan Baku

```blade
<x-custom.table.executive-header
    title="Data Master Wilayah & Target Tagging RW"
    badge="Hierarchical Region Cards"
    icon="ni-map-pin"
    description="Dashboard pemantauan hierarkis Kecamatan, Kelurahan, dan RW."
>
    <x-slot:actions>
        <x-custom.table.header-action-button
            icon="ni-plus-circle"
            label="Tambah RW"
            tooltip="Tambah RW Baru"
            loading-label="Membuka..."
            variant="primary"
            wire-click="openCreateModal"
        />
        <x-custom.table.header-action-button
            icon="ni-reload"
            label="Segarkan"
            tooltip="Segarkan Data"
            loading-label="Menyegarkan..."
            icon-class="text-primary"
            wire-click="refreshData"
        />
    </x-slot:actions>

    <x-slot:moreActions>
        <li class="exec-more-section">Import Data</li>
        <x-custom.table.header-more-item
            icon="ni-upload-cloud"
            label="Import Wilayah & Target"
            loading-label="Membuka..."
            icon-class="text-info"
            wire-click="openImportWizard"
        />
        <li><hr class="dropdown-divider my-1"></li>
        <li class="exec-more-section">Tampilan</li>
        <x-custom.table.header-more-item
            icon="ni-unfold-less"
            label="Buka Semua"
            loading-label="Membuka..."
            wire-click="expandAll"
        />
    </x-slot:moreActions>
</x-custom.table.executive-header>
```

---

## 3. Komponen & Aset Terkait
- `resources/views/components/custom/table/executive-header.blade.php`
- `resources/views/components/custom/table/header-action-button.blade.php`
- `resources/views/components/custom/table/header-more-item.blade.php`
- `resources/css/components/executive-header-actions.css`
