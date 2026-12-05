# Standarisasi Komponen Tab Navigasi: Scrollable & Navigasi Prev/Next Wajib

## Scope & Target
- **Scope**: Seluruh elemen tab switcher, nav-tabs, nav-pills, dan strip filter navigasi di seluruh modul sistem (Template Studio, IAM, Submission Details, Form Wizard, Layanan PATEN, Pengaturan Sistem, Profil Pengguna).

---

## 1. Prinsip Utama & Masalah yang Diselesaikan

Dalam implementasi UI konvensional:
1. **Line Wrapping Rusak**: Saat jumlah tab banyak (misal 5-7 tab) atau saat dibuka di resolusi terbatas (laptop 13", split screen, tablet, mobile), tab konvensional sering patah (*wrapping*) menjadi 2-3 baris yang memakan ruang vertikal dan merusak hierarki tampilan.
2. **Tab Terpotong Tanpa Navigasi Jelas**: Ketika tab dibuat `overflow: hidden` atau `overflow-x: auto` tanpa tombol navigasi, pengguna desktop sering tidak menyadari ada tab tersembunyi di sisi kanan, atau kesulitan menggesernya tanpa mousewheel horizontal.

### Standar Baku (Mandatory Rules)
Setiap grup tab navigasi di aplikasi **WAJIB**:
1. **Zero-Wrapping Policy**: Seluruh tab berada dalam satu baris sejajar (`flex-nowrap`, `white-space: nowrap`, `flex-shrink: 0`). Dilarang membiarkan tab jatuh ke baris baru.
2. **Wajib Tombol Navigasi Prev (`<`) & Next (`>`)**: Wajib dilengkapi sepasang tombol panah navigasi kiri dan kanan yang dapat diklik untuk menggeser tab secara halus (*smooth scroll*).
3. **Auto-Boundary Detection (Disabled State)**:
   - Tombol Prev otomatis dinonaktifkan (`:disabled="!canScrollLeft"`) saat scroll berada di batas paling kiri (`scrollLeft <= 4px`).
   - Tombol Next otomatis dinonaktifkan (`:disabled="!canScrollRight"`) saat scroll telah mencapai batas paling kanan.
4. **Auto-Hide saat No-Overflow**: Jika seluruh tab muat sempurna di dalam lebar kontainer (`hasOverflow === false`), tombol panah otomatis disembunyikan agar UI tetap bersih dan minimalis.
5. **Auto-Sync ke Tab Aktif (Active Tab Centering)**: Saat tab aktif berubah (baik via klik, shortcut keyboard seperti Ctrl+1..7, maupun update Livewire/Alpine), sistem secara otomatis menggulirkan tab aktif tersebut ke tengah area pandang (`scrollToActive()`) via `MutationObserver` tanpa memicu pergeseran vertikal halaman.
6. **Dukungan Dual-Theme Penuh (Light & Dark Mode)**: Tombol dan background tab wajib mendukung Dark Mode menggunakan 5 Quad-Ancestor Selectors.

---

## 2. Pilihan Varian Tata Letak (Layout Variants)

Komponen menyediakan 2 varian tampilan:

### A. Varian Flanked (`variant="flanked"`) — *Rekomendasi Default*
Tombol Prev berada di sisi kiri kontainer, tab strip di tengah, dan tombol Next di sisi kanan. Tombol berdiri independen di luar strip sehingga **100% tidak pernah menutupi atau meng-overlap teks tab**.
```
[ ‹ ]  [ Tab 1: Kertas ] [ Tab 2: Kop ] [ Tab 3: Font ] [ Tab 4: Narasi ]  [ › ]
```
Sangat ideal untuk: Toolbar editor, panel form, Studio Template, kartu modal, dan filter bar.

### B. Varian Overlay (`variant="overlay"`)
Tombol melayang (*absolute floating*) di atas tepi kiri dan kanan tab strip, dilengkapi efek gradien halus (*edge fade gradient*).
```
[ ‹ Fade ] [ Tab 1 ] [ Tab 2 ] [ Tab 3 ] [ Tab 4 ] [ Fade › ]
```
Ideal untuk: Halaman landing, full-width header strip, atau strip kategori berlayar penuh.

---

## 3. Cara Penggunaan Komponen Baku Blade

Gunakan selalu komponen terpusat `<x-custom.tabs.scrollable-nav>`:

```blade
<x-custom.tabs.scrollable-nav 
    wrapperClass="mb-3 studio-tabs-nav-wrapper" 
    containerClass="studio-nav-tabs shadow-xs" 
    variant="flanked" 
    :step="200">
    
    <button type="button" class="studio-tab-btn" data-tab="paper"
        :class="editorTab === 'paper' ? 'active' : ''"
        @click="editorTab = 'paper'; if ($wire) $wire.set('editorTab', 'paper')">
        <em class="icon ni ni-layout fs-14px"></em>
        <span>Kertas</span>
    </button>

    <button type="button" class="studio-tab-btn" data-tab="kop"
        :class="editorTab === 'kop' ? 'active' : ''"
        @click="editorTab = 'kop'; if ($wire) $wire.set('editorTab', 'kop')">
        <em class="icon ni ni-building fs-14px"></em>
        <span>Kop Surat</span>
    </button>

    <button type="button" class="studio-tab-btn" data-tab="typography"
        :class="editorTab === 'typography' ? 'active' : ''"
        @click="editorTab = 'typography'; if ($wire) $wire.set('editorTab', 'typography')">
        <em class="icon ni ni-type fs-14px"></em>
        <span>Font & Spasi</span>
    </button>
    
</x-custom.tabs.scrollable-nav>
```

### Parameter & Props Komponen:
| Prop | Tipe | Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `variant` | string | `'flanked'` | Varian tata letak: `'flanked'` (samping) atau `'overlay'` (melayang) |
| `containerClass` | string | `''` | Class CSS untuk kontainer tab internal (misal: `studio-nav-tabs`, `sec-nav-pills`) |
| `wrapperClass` | string | `''` | Class tambahan untuk pembungkus terluar |
| `step` | integer | `220` | Jarak geser horizontal per klik tombol (dalam pixel) |
| `showArrows` | boolean | `true` | Apakah menampilkan tombol panah prev/next |
| `autoHideArrows` | boolean | `true` | Otomatis sembunyikan tombol jika kontainer tidak meluap (*no overflow*) |
| `prevAriaLabel` | string | `'Scroll ke tab sebelumnya'` | Aksesibilitas aria-label tombol kiri |
| `nextAriaLabel` | string | `'Scroll ke tab berikutnya'` | Aksesibilitas aria-label tombol kanan |

---

## 4. Implementasi Alpine.js (`scrollableTabs`)

Komponen didukung oleh modul ES `resources/js/components/scrollable-tabs.js` yang terdaftar di Alpine:

1. **Wheel Converter**: Mengonversi putaran roda mouse vertikal menjadi gulir horizontal saat tab meluap.
2. **MutationObserver**: Mengamati penambahan kelas `.active`, `.active-tab`, atau `aria-selected="true"` pada elemen anak untuk secara otomatis memanggil `scrollToActive()`.
3. **ResizeObserver**: Mendeteksi perubahan ukuran jendela maupun kontainer untuk memperbarui status `hasOverflow`, `canScrollLeft`, dan `canScrollRight`.
4. **Touch & Drag Support**: Mendukung sentuhan jari di mobile dan drag mouse di desktop.

---

## 5. Standar CSS & Dark Mode Wajib

Semua styling tab navigasi dan tombol scrollable nav WAJIB menyertakan Dark Mode dengan 5 Quad-Ancestor Selectors:

```css
/* Styling Tombol Scroll */
.tab-scroll-btn {
    width: 32px;
    height: 32px;
    min-width: 32px;
    border-radius: 50%;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    color: #1e293b;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    z-index: 10;
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    flex-shrink: 0;
    font-size: 15px;
}

.tab-scroll-btn:disabled,
.tab-scroll-btn[disabled] {
    opacity: 0.35 !important;
    cursor: not-allowed !important;
    pointer-events: none !important;
    box-shadow: none !important;
    transform: none !important;
}

/* Wajib 5 Quad-Ancestor Selectors untuk Dark Mode */
.dark-mode .tab-scroll-btn,
[data-theme="dark"] .tab-scroll-btn,
[data-bs-theme="dark"] .tab-scroll-btn,
html.dark-mode .tab-scroll-btn,
body.dark-mode .tab-scroll-btn {
    background: #1e293b !important;
    border-color: #334155 !important;
    color: #94a3b8 !important;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.3) !important;
}

.dark-mode .tab-scroll-btn:hover:not(:disabled),
[data-theme="dark"] .tab-scroll-btn:hover:not(:disabled),
[data-bs-theme="dark"] .tab-scroll-btn:hover:not(:disabled),
html.dark-mode .tab-scroll-btn:hover:not(:disabled),
body.dark-mode .tab-scroll-btn:hover:not(:disabled) {
    background: #334155 !important;
    color: #f8fafc !important;
    border-color: #475569 !important;
}
```

---

## 6. Standar Tunggal Wajib Seluruh Aplikasi: `<x-custom.tabs.scrollable-nav>` + `<x-custom.tabs.tab-pill>` (Audit Ledger Pill Standard)

> [!IMPORTANT]
> **UNIFIED TAB SWITCH UI MANDATE (SINGLE SOURCE OF TRUTH)**:
> **SETIAP** tab switch horizontal di seluruh aplikasi — tanpa terkecuali (Audit Ledger, Security Center, Storage Center, Database Monitor, Queue Monitor, Notification Center, Visitor & Device Center, Pengaturan Sistem & Website, Dynamic Forms Studio, IAM, Profil Pengguna, Detail Pengguna, Modal Tab, dsb.) — **WAJIB** menggunakan pasangan komponen kanonis `<x-custom.tabs.scrollable-nav>` + `<x-custom.tabs.tab-pill>`.
>
> **DILARANG KERAS** membuat atau menggunakan kembali markup tab kustom/legacy seperti `<ul class="nav nav-tabs">`, `<ul class="nav nav-pills">`, `.storage-nav-tabs`, `.profile-nav-pills`, `.cockpit-nav-pills`, `.sec-nav-pills`, `.qm-tab-btn`, atau `.nav-tab-pill`.

### A. Penggunaan untuk Livewire Tab Switch (Standar Utama)
```blade
<x-custom.tabs.scrollable-nav id="exampleTabs" card-class="mb-3">
    <x-custom.tabs.tab-pill
        :active="$activeTab === 'overview'"
        icon="ni-grid-alt"
        title="Overview"
        :count="$counts['total'] ?? 0"
        theme="primary"
        wire:click="changeTab('overview')"
        wireTarget="changeTab('overview')" />
    <x-custom.tabs.tab-pill
        :active="$activeTab === 'alerts'"
        icon="ni-alert-circle"
        icon-color="text-danger"
        title="Peringatan"
        :count="$counts['alerts'] ?? 0"
        theme="rose"
        wire:click="changeTab('alerts')"
        wireTarget="changeTab('alerts')" />
</x-custom.tabs.scrollable-nav>
```

### B. Penggunaan untuk Alpine.js Client-Side Tab Switch
```blade
<x-custom.tabs.scrollable-nav id="alpineTabs" card-class="mb-3">
    <x-custom.tabs.tab-pill
        alpine-active="activeTab === 'profile'"
        @click="activeTab = 'profile'"
        icon="ni-user-circle-fill"
        title="Profil & Identitas"
        theme="primary" />
</x-custom.tabs.scrollable-nav>
```

### C. Penggunaan untuk Navigasi Antar-Halaman (`wire:navigate`) atau Bootstrap Tab (`data-bs-toggle="tab"`)
```blade
<x-custom.tabs.scrollable-nav id="routeTabs" card-class="mb-3">
    <x-custom.tabs.tab-pill
        tag="a"
        href="{{ route('admin.iam.access.index') }}"
        wire:navigate
        :active="$active === 'access'"
        icon="ni-shield-check"
        title="Akses Role & Izin"
        theme="emerald" />
</x-custom.tabs.scrollable-nav>
```

### Parameter `<x-custom.tabs.tab-pill>`:
| Prop | Tipe | Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `active` | boolean | `false` | Menandakan tab aktif (gradien + elevasi aktif, otomatis sinkron Light & Dark Mode) |
| `alpineActive` | string\|null | `null` | Ekspresi Alpine.js opsional (misal `"activeTab === 'profile'"`) untuk tab client-side |
| `theme` | string | `'primary'` | Varian warna aktif: `'primary'`, `'indigo'`, `'emerald'`/`'success'`, `'purple'`, `'amber'`/`'warning'`, `'rose'`/`'danger'`, `'cyan'`/`'info'` |
| `icon` | string | `null` | Nama ikon Nioicon (misal `ni-shield-check`, `ni-layers`) |
| `iconColor` | string | `'text-primary'` | Utility class warna ikon saat state inaktif |
| `title` | string | `''` | Judul teks tab |
| `chip` | string | `null` | Label chip kontekstual opsional |
| `chipTheme` | string | `'primary'` | Tema warna badge chip saat inaktif |
| `count` | integer\|string | `null` | Angka counter badge (otomatis diformat ribuan) |
| `tag` | string\|null | `null` | Tag HTML (`button` default, atau `a` bila `href` diisi) |
| `href` | string\|null | `null` | URL tujuan untuk navigasi tab atau anchor Bootstrap (`#site`) |
| `wireTarget` | string\|null | `null` | Target Livewire spesifik untuk spinner per-tab (otomatis terdeteksi dari `wire:click` jika kosong) |

---

## 7. Standar Wajib: Card Container & Loading Indicator pada Setiap Pergantian Tab Livewire

> [!IMPORTANT]
> **ANTI-FLOATING TABS & MANDATORY TAB-SWITCH FEEDBACK**:
> Navigasi tab utama di halaman admin **WAJIB** berdiri di dalam permukaan **Card** (memiliki latar `#ffffff`, border, shadow halus, dan dukungan 5 Quad-Ancestor Dark Mode `#141c26`) serta **WAJIB** menampilkan indikator loading yang jelas setiap kali pengguna berpindah tab.

### A. Larangan Keras
- ❌ **DILARANG** merender `<x-custom.tabs.scrollable-nav>` atau `<ul class="nav nav-tabs border-0">` mengambang langsung di atas background polos halaman tanpa kontainer Card.
- ❌ **DILARANG** membuat tombol perpindahan tab Livewire (`wire:click="changeTab(...)"` / `setTab(...)` / `setSubView(...)`) tanpa indikator loading per-tab maupun indikator loading pada area konten tab.
- ❌ **DILARANG** meletakkan class `.d-flex` / `.d-inline-flex` langsung pada elemen `<div wire:loading>` overlay konten tab (karena `.d-flex { display: flex !important; }` menyebabkan overlay muncul prematur saat halaman pertama dimuat).

### B. Pola Baku yang Wajib Digunakan
1. **Pembungkus Card**: Bungkus `<x-custom.tabs.scrollable-nav>` di dalam kontainer card dual-theme (misal `.dbm-tabs-card` atau `.card border-0 shadow-sm rounded-4 p-2`).
2. **Spinner Per-Tab**: Pada tiap tombol tab, pasang `wire:loading.attr="disabled"`, sembunyikan ikon saat target tab diproses (`wire:loading.remove wire:target="changeTab('key')"`), dan tampilkan spinner (`<span wire:loading wire:target="changeTab('key')" style="display: none;">`).
3. **Loading Overlay Konten Tab (Anti-Premature)**: Pada kontainer konten tab, tampilkan `.table-micro-progress` di tepi atas + overlay pill loading (dengan `display: flex` ditaruh pada elemen **inner** di dalam `<div wire:loading style="display: none;">`) + dimming halus (`wire:loading.class`) saat `changeTab` berlangsung.

```blade
<div class="dbm-tabs-card mb-4">
    <x-custom.tabs.scrollable-nav variant="flanked" wrapper-class="mb-0" container-class="d-flex align-items-center gap-2">
        @foreach ($tabs as $tabItem)
            <button type="button"
                wire:key="nav-tab-{{ $tabItem['key'] }}"
                wire:click="changeTab('{{ $tabItem['key'] }}')"
                wire:loading.attr="disabled"
                wire:target="changeTab"
                class="dbm-tab-btn {{ $activeTab === $tabItem['key'] ? 'active' : '' }}">
                <span wire:loading.remove wire:target="changeTab('{{ $tabItem['key'] }}')">
                    <em class="icon ni {{ $tabItem['icon'] }}"></em>
                </span>
                <span wire:loading wire:target="changeTab('{{ $tabItem['key'] }}')" style="display: none;">
                    <span class="spinner-border spinner-border-sm" style="width: 13px; height: 13px;" role="status" aria-hidden="true"></span>
                </span>
                <span>{{ $tabItem['label'] }}</span>
            </button>
        @endforeach
    </x-custom.tabs.scrollable-nav>
</div>

<div class="position-relative" style="min-height: 240px;">
    <div wire:loading.delay.shortest wire:target="changeTab" class="table-micro-progress"></div>
    <div wire:loading.block wire:target="changeTab" style="display: none;" class="dbm-tab-loading-overlay">
        <div class="dbm-tab-loading-inner">
            <div class="dbm-tab-loading-card">
                <span class="spinner-border spinner-border-sm text-primary" role="status" aria-hidden="true"></span>
                <span>Memuat data tab...</span>
            </div>
        </div>
    </div>
    <div wire:loading.class="dbm-tab-content-dimmed" wire:target="changeTab">
        {{-- Konten Tab Aktif --}}
    </div>
</div>
```

