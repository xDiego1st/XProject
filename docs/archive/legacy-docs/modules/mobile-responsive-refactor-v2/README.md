# Product Requirement Document (PRD) — Mobile Responsive Refactor v2
## SELARAS Pekanbaru (Sistem Elektronik Layanan Air Limbah Dan Sanitasi Berkelanjutan Kota Pekanbaru)
### Layanan Lumpur Tinja Terjadwal (LLTT) — UPT Pengelolaan Air Limbah (PAL) Dinas PUPR Kota Pekanbaru

---

## 📌 Executive Blueprint & Navigasi Modul Dokumentasi

Dokumen ini merupakan panduan induk (*Master Architecture Blueprint*) untuk inisiatif **Mobile Responsive Refactor v2** pada sistem informasi pemerintahan **SELARAS Pekanbaru**.

PRD ini dirancang dengan standar arsitektur perangkat lunak enterprise untuk menjadi acuan tunggal (*single source of truth*) bagi product designer, frontend architect, Livewire specialist, dan mobile performance engineer sebelum dan selama fase eksekusi refaktor antarmuka dilakukan.

```
docs/modules/mobile-responsive-refactor-v2/
├── README.md                      # [MODUL 00] Master Directory & PRD Architecture
├── 01-executive-summary.md        # [MODUL 01] Visi, Latar Belakang, & Metrik Sukses
├── 02-full-ui-audit.md            # [MODUL 02] Audit UI Menyeluruh Seluruh Admin Panel
├── 03-design-system-mobile.md     # [MODUL 03] Design System Khusus Mobile Admin
├── 04-layout-system.md            # [MODUL 04] Arsitektur Layout, Grid & Viewport
├── 05-component-inventory.md      # [MODUL 05] Inventaris Komponen Reusable & Solusi
├── 06-page-by-page-audit.md       # [MODUL 06] Audit Rinci Halaman demi Halaman
├── 07-mobile-interaction.md       # [MODUL 07] Ergonomi Sentuh, Gestur & Drawer
├── 08-map-behaviour.md            # [MODUL 08] Standar Integrasi Peta Digital (4 Mode)
├── 09-admin-workflow.md           # [MODUL 09] Alur Kerja Operasional & Interaksi Admin
├── 10-responsive-testing.md       # [MODUL 10] Matriks Pengujian & Kriteria Kinerja
├── IMPLEMENTATION_ROADMAP.md      # [MODUL 11] Rencana Eksekusi Bertahap (Fase 1 - 6)
└── REGRESSION_CHECKLIST.md        # [MODUL 12] Daftar Periksa Regresi Lintas Resolusi
```

---

## 🏛️ Arsitektur & Teknologi Acuan

Sistem SELARAS Pekanbaru dibangun di atas fondasi teknologi modern:

| Layer | Komponen Teknologi | Peran & Standar Penggunaan |
| :--- | :--- | :--- |
| **Backend Core** | Laravel 13, PHP 8.4 | Enterprise REST/Web engine, Type safety, Enums, Attributes |
| **Stateful Frontend** | Livewire 4, AlpineJS 3 | Real-time reactive UI, DOM morphing, client-side reactivity |
| **Styling & Theme** | Tailwind CSS + DashLite / NioApp (Bootstrap 5) | Responsive utility classes, integer padding/margin (Zero Decimal) |
| **Map Engines** | Leaflet 1.9.4 & MapLibre GL JS 4.7.1 | OpenStreetMap / Google Satellite Hybrid GIS rendering |
| **Realtime Sync** | Laravel Reverb & Pusher JS | WebSocket live telemetry armada & notifikasi instan |
| **Dokumen & Cetak** | DomPDF | SPK, Manifest IPLT, Invoice, dan Lembar Retribusi |
| **Interaksi UI** | SweetAlert2, ToastMagic, Select2 | Dialog konfirmasi terstandarisasi, toast, dan searchable select |

---

## 🎯 Empat Prinsip Dasar Refaktor (Core Tenets)

1. **Mobile First, Desktop Preserving**:
   - Memastikan seluruh pengguna smartphone (petugas lapangan, supir armada, admin darurat) memperoleh kecepatan dan kenyamanan setara aplikasi native mobile.
   - **TIDAK MERUSAK** antarmuka desktop yang digunakan operator kantor pada layar 1080p, 2K, atau multi-monitor.
2. **Reusable Component Centric**:
   - Refaktor difokuskan pada pembaruan komponen bersama (*reusable components*) seperti `<x-custom.table.filter-panel>`, `<x-lltt.armada-card>`, `<x-custom.forms.map-picker-v2>`, dan layout wrappers, bukan mengotori view per halaman dengan kode duplikat.
3. **Ergonomi Jempol (*Thumb-Zone Optimization*)**:
   - Seluruh tombol aksi kritis (Buat Pengajuan, Tugaskan Armada, Simpan, Verifikasi) dipindahkan ke sepertiga bawah layar via **Floating Action Button (FAB)** dan **Sticky Bottom Action Bar**.
4. **Zero Layout Shift & Zero Gesture Hijacking**:
   - Peta digital tidak boleh lagi mencuri gestur scroll halaman pengguna.
   - Hilangkan skrip hack `initial-scale=0.9` agar rendering retina tajam dan akurat 100%.

---

## 📋 Tautan Cepat Dokumen PRD

* 👉 [01. Ringkasan Eksekutif & Latar Belakang](file:///Users/rasyidabdulhalim/Herd/StarterProjectLaravelLivewire/docs/modules/mobile-responsive-refactor-v2/01-executive-summary.md)
* 👉 [02. Audit UI/UX Menyeluruh](file:///Users/rasyidabdulhalim/Herd/StarterProjectLaravelLivewire/docs/modules/mobile-responsive-refactor-v2/02-full-ui-audit.md)
* 👉 [03. Mobile Admin Design System](file:///Users/rasyidabdulhalim/Herd/StarterProjectLaravelLivewire/docs/modules/mobile-responsive-refactor-v2/03-design-system-mobile.md)
* 👉 [04. Sistem Layout & Breakpoint](file:///Users/rasyidabdulhalim/Herd/StarterProjectLaravelLivewire/docs/modules/mobile-responsive-refactor-v2/04-layout-system.md)
* 👉 [05. Inventaris Komponen Reusable](file:///Users/rasyidabdulhalim/Herd/StarterProjectLaravelLivewire/docs/modules/mobile-responsive-refactor-v2/05-component-inventory.md)
* 👉 [06. Audit Detail Halaman demi Halaman](file:///Users/rasyidabdulhalim/Herd/StarterProjectLaravelLivewire/docs/modules/mobile-responsive-refactor-v2/06-page-by-page-audit.md)
* 👉 [07. Interaksi Mobile & Bottom Sheet](file:///Users/rasyidabdulhalim/Herd/StarterProjectLaravelLivewire/docs/modules/mobile-responsive-refactor-v2/07-mobile-interaction.md)
* 👉 [08. Standar Perilaku Peta Digital](file:///Users/rasyidabdulhalim/Herd/StarterProjectLaravelLivewire/docs/modules/mobile-responsive-refactor-v2/08-map-behaviour.md)
* 👉 [09. Alur Kerja Operasional Admin](file:///Users/rasyidabdulhalim/Herd/StarterProjectLaravelLivewire/docs/modules/mobile-responsive-refactor-v2/09-admin-workflow.md)
* 👉 [10. Pengujian Responsif & Metrik Kinerja](file:///Users/rasyidabdulhalim/Herd/StarterProjectLaravelLivewire/docs/modules/mobile-responsive-refactor-v2/10-responsive-testing.md)
* 👉 [Implementation Roadmap (Fase 1 - 6)](file:///Users/rasyidabdulhalim/Herd/StarterProjectLaravelLivewire/docs/modules/mobile-responsive-refactor-v2/IMPLEMENTATION_ROADMAP.md)
* 👉 [Regression Testing Checklist](file:///Users/rasyidabdulhalim/Herd/StarterProjectLaravelLivewire/docs/modules/mobile-responsive-refactor-v2/REGRESSION_CHECKLIST.md)
