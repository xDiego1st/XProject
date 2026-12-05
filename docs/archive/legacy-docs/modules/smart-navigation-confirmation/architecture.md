# Arsitektur Teknis Smart Navigation Confirmation System

Dokumen ini menjelaskan arsitektur teknis, aliran data, integrasi frontend-backend, dan penanganan siklus hidup modal pada modul **Smart Navigation Confirmation**.

---

## 1. Diagram Arsitektur

```mermaid
graph TD
    subgraph Backend [Backend & Service Layer]
        Config["config/sidebar.php"] --> SS["SidebarService::build()"]
        DB[("WebSettings (sidebar_navigation_confirmations)")] --> SNS["SmartNavigationService"]
        SNS -->|Enrich Rules| SS
        SS --> LivewireSidebar["App\\Livewire\\Partials\\Sidebar"]
    end

    subgraph Frontend [Presentation Layer - Blade & Alpine]
        LivewireSidebar --> BladeSidebar["resources/views/partials/sidebar.blade.php"]
        BladeSidebar -->|Check Confirm| AnchorTag["<a @click.prevent='window.dispatchEvent...'>"]
        AnchorTag -->|CustomEvent: open-smart-nav-modal| Modal["<x-custom.modal.navigation-confirmation />"]
    end

    subgraph ModalActions [Eksekusi Navigasi]
        Modal -->|Buka di Tab Baru| Action1["window.open(url, '_blank', 'noopener,noreferrer')"]
        Modal -->|Lanjutkan di Tab Ini| Action2["window.location.href = url (Full Page Reload)"]
        Modal -->|Batalkan| Action3["closeModal() & purgeOrphanedBackdrops()"]
    end
```

---

## 2. Struktur Data Konfirmasi Navigasi

Setiap menu yang memerlukan konfirmasi memiliki struktur metadata berikut:

```php
'navigation_confirm' => [
    'enabled' => true,            // true = aktifkan modal konfirmasi
    'layout' => 'map',            // kode layout: map, public, fullscreen, different
    'layout_name' => 'Peta Layar Penuh (GIS)', // label untuk badge layout di modal
    'title' => 'Peta Kependudukan (GIS)',      // judul tampilan menu
    'desc' => 'Penjelasan mengenai lingkungan tampilan tujuan.',
    'allow_new_tab' => true,      // izinkan tombol "Buka di Tab Baru"
    'allow_same_tab' => true,     // izinkan tombol "Lanjutkan di Tab Ini"
]
```

---

## 3. Aliran Eksekusi Client-Side (Zero Latency)

Untuk memastikan pengalaman pengguna yang sangat cepat tanpa jeda jaringan:
1. **Pemberian Metadata pada Link**:
   Ketika Blade merender sidebar, atribut konfirmasi diubah menjadi payload JSON aman menggunakan direktif `@js($confirmPayload)`.
2. **Intersepsi Klik Client-Side**:
   Elemen anchor mengeksekusi `@click.prevent="window.dispatchEvent(new CustomEvent('open-smart-nav-modal', { detail: @js($payload) }))"`.
   Tidak ada roundtrip HTTP ke server Livewire (`wire:click`), sehingga modal terbuka secara instan (0 milidetik).
3. **Penyimpanan State Alpine**:
   Komponen modal `<x-custom.modal.navigation-confirmation />` menggunakan fungsi `smartNavigationModal()` yang mendengarkan event global `open-smart-nav-modal`.
4. **Preservasi Sidebar**:
   Komponen sidebar berada di dalam direktif `@persist('main-sidebar')`, sehingga modal dan script Alpine tetap hidup sepanjang sesi navigasi SPA tanpa perlu re-inisialisasi.

---

## 4. Penanganan Siklus Hidup & Anti-Backdrop Leak

Untuk mencegah bug umum di mana backdrop modal tertinggal atau scroll body terkunci saat pengguna berpindah halaman:
1. Ketika modal dibuka:
   - State `isOpen = true` diaktifkan.
   - Class `modal-open` ditambahkan ke `document.body`.
   - Tombol utama ("Buka di Tab Baru") difokuskan secara otomatis via `$nextTick`.
2. Ketika modal ditutup ("Batalkan" atau ESC):
   - State `isOpen = false` diaktifkan.
   - Class `modal-open` dihapus dari `document.body`.
   - Pemanggilan self-healing `window.purgeOrphanedBackdrops()` dijalankan untuk memastikan tidak ada sisa `.modal-backdrop` di DOM.
3. Ketika pengguna memilih "Lanjutkan di Tab Ini":
   - Modal segera ditutup dan dibersihkan dari DOM.
   - Navigasi dilakukan melalui `window.location.href = url` (Full Page Load), memastikan layout tujuan memuat CSS dan JavaScript khususnya sendiri tanpa bentrok dengan layout lama.

---

## 5. Kompatibilitas Dual-Theme & Dark Mode

Desain modal mengikuti standar SIDAK UI dengan dukungan 5 Quad-Ancestor Selectors:
1. `.dark-mode .smart-nav-card`
2. `[data-theme="dark"] .smart-nav-card`
3. `[data-bs-theme="dark"] .smart-nav-card`
4. `html.dark-mode .smart-nav-card`
5. `body.dark-mode .smart-nav-card`

Tema Blue Super App dan Emerald Theme didukung melalui token CSS custom `--bs-primary`, `.theme-emerald`, dan varian border/ring aksen.
