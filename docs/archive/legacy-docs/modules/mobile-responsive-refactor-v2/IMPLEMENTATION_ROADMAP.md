# Implementation Roadmap — Mobile Responsive Refactor v2
## SELARAS Pekanbaru (Layanan Lumpur Tinja Terjadwal UPT PAL Kota Pekanbaru)

---

## 📌 Ringkasan Eksekutif Roadmap

Rencana implementasi **Mobile Responsive Refactor v2** disusun ke dalam **6 Fase Berurutan (*Six-Phase Sequential Roadmap*)**. Pendekatan modular ini menjamin stabilitas sistem, menghindari gangguan operasional pada server produksi, dan memastikan setiap perubahan memiliki kriteria penerimaan yang terukur sebelum fase berikutnya dimulai.

```
┌────────────────────────────────────────────────────────────────────────┐
│                   6-PHASE IMPLEMENTATION ROADMAP                       │
├──────────────┬──────────────┬──────────────┬─────────────┬─────────────┤
│ FASE 1       │ FASE 2       │ FASE 3       │ FASE 4      │ FASE 5 & 6  │
│ Global Rules │ Layout Shell │ Reusable     │ Page Views  │ Workflow &  │
│ & Tokens     │ & Viewport   │ Components   │ Refactor    │ Regression  │
└──────────────┴──────────────┴──────────────┴─────────────┴─────────────┘
```

---

## 🚀 FASE 1 — Global Rules & Design System Standardization

### A. Tujuan
Menetapkan aturan standar permanen di direktori `docs/rules/` dan menyelaraskan konfigurasi stylesheet Tailwind & Bootstrap 5 agar seluruh developer dan agent AI memiliki panduan baku yang sama.

### B. Daftar File yang Terlibat
1. `docs/rules/mobile-first-responsive.md`
2. `docs/rules/table-and-viewmode.md`
3. `docs/rules/modal-mobile-behaviour.md`
4. `docs/rules/responsive-form-layout.md`
5. `docs/rules/map-picker-behaviour.md`
6. `docs/rules/admin-action-scroll-highlight.md`
7. `docs/rules/badge-and-status-responsive.md`
8. `docs/rules/responsive-tabs.md`
9. `resources/css/app.css` (Penambahan keyframe animation & utility classes)

### C. Risiko & Mitigasi
* **Risiko**: Tabrakan utilitas CSS antara class Bootstrap 5 dan Tailwind CSS.
* **Mitigasi**: Menerapkan disiplin ketat *Zero Decimal Classes* (`px-3`, bukan `px-2.5`) dan menguji build Vite secara berkala.

### D. Kriteria Penerimaan (Acceptance Criteria)
* Seluruh 8 dokumen aturan telah disahkan dan terpasang di `docs/rules/` serta `.agents/rules/`.
* Class utility animasi `@keyframes actionTargetGlow` dan `.pulse-dot` terdaftar di CSS.

---

## 📱 FASE 2 — Layout Shell & Viewport Refactor

### A. Tujuan
Membersihkan skrip penskalaan viewport yang merusak resolusi mobile, menerapkan safe-area insets, serta mengoptimalkan header, breadcrumb, dan drawer sidebar untuk pengalaman mobile native.

### B. Daftar File yang Terlibat
1. `resources/views/layouts/base.blade.php` (Penghapusan skrip JS viewport hack, update meta tag)
2. `resources/views/layouts/base-user.blade.php` (Penghapusan skrip JS viewport hack)
3. `resources/views/layouts/app.blade.php` (Pembaruan meta viewport standar)
4. `resources/views/partials/header.blade.php` (Penyederhanaan mobile header, safe-area top)
5. `resources/views/partials/sidebar.blade.php` (Touch target tombol close, auto-dismiss backdrop)
6. `resources/views/partials/footer.blade.php` (Safe-area bottom padding)

### C. Risiko & Mitigasi
* **Risiko**: Halaman desktop bergeser saat skrip skala dihilangkan.
* **Mitigasi**: Pastikan `width=device-width, initial-scale=1.0` diterapkan merata tanpa memodifikasi styling desktop.

### D. Kriteria Penerimaan (Acceptance Criteria)
* Skrip `initial-scale=0.9` atau `0.7` dihapus 100% dari seluruh layout Blade.
* Tidak ada horizontal scrollbar pada elemen `body` di seluruh ukuran layar ponsel (320px - 430px).
* Header fixed memiliki padding safe-area yang aman dari potongan Dynamic Island / notch iPhone.

---

## 🧩 FASE 3 — Reusable Component Engine Refactor

### A. Tujuan
Memodernisasi seluruh komponen antarmuka bersama (*reusable components*) agar otomatis responsif, mendukung touch target minimal 44x44px, dan mengadopsi pola Bottom Sheet.

### B. Daftar File yang Terlibat
1. `resources/views/components/custom/table/filter-panel.blade.php` (Transformasi ke Bottom Sheet Drawer)
2. `resources/views/components/custom/table/show-dropdown.blade.php` (Floating Bottom Bulk Action Sheet)
3. `resources/views/components/lltt/armada-card.blade.php` (Armada bertugas tetap selectable, metrik fluid)
4. `resources/views/components/custom/forms/dinamis-field.blade.php` (Enforce font-size 16px mobile)
5. `resources/views/components/custom/forms/select2.blade.php` (Full width 100%, mobile height 44px)
6. `resources/views/components/custom/forms/file-upload.blade.php` (Compact dropzone, kamera instan)
7. `resources/views/components/custom/signature-pad.blade.php` (Canvas DPR scaling, non-blocking touch)
8. `resources/views/components/lltt/status-badge.blade.php` (Word break, font responsif)
9. `resources/views/layouts/pagination-links.blade.php` (Paginasi mobile ringkas)

### C. Risiko & Mitigasi
* **Risiko**: Modifikasi komponen reusable dapat mempengaruhi halaman yang tidak terduga.
* **Mitigasi**: Gunakan pengecekan resolusi via media query atau AlpineJS condition agar antarmuka desktop tetap identik seperti sebelumnya.

### D. Kriteria Penerimaan (Acceptance Criteria)
* Filter panel membuka slide-up drawer pada layar < 768px dan mempertahankan mode desktop pada ≥ 768px.
* Kartu armada yang sedang bertugas dapat diklik dan memicu modal penugasan.
* Seluruh input form pada mobile memiliki ukuran font minimal 16px.

---

## 📄 FASE 4 — Page-by-Page Admin Views Refactor

### A. Tujuan
Menerapkan standar baru pada seluruh halaman view Livewire berdasarkan prioritas dampak operasional (High, Medium, Low).

### B. Daftar File yang Terlibat (Berdasarkan Prioritas)

#### 🔴 Prioritas Tinggi (High Priority):
1. `resources/views/livewire/lltt/submission/submission-index.blade.php` (Grid default, Mobile FAB)
2. `resources/views/livewire/lltt/submission/submission-detail.blade.php` (Sticky bottom action, readonly map, monospace SPK chip)
3. `resources/views/livewire/lltt/operator/operator-index.blade.php` (Modal Bottom Sheet, scrollable tabs, keyboard avoidance)
4. `resources/views/livewire/system/dinamis-form/service/service-status-manager.blade.php` (Flowchart vertical timeline, badge wrap)
5. `resources/views/livewire/lltt/operator/armada-info.blade.php` (Armada card integration, lightbox clamp)

#### 🟡 Prioritas Sedang (Medium Priority):
6. `resources/views/livewire/lltt/dashboard/admin-upt-dashboard.blade.php` (Fluid stat cards, chart toolbar hide)
7. `resources/views/livewire/lltt/subscription/subscription-index.blade.php` (Dual-view mode, FAB)
8. `resources/views/livewire/lltt/report/retribusi-iplt-report.blade.php` (Scrollable table indicator, date filter modal)
9. `resources/views/livewire/lltt/settings/kepala-upt-settings.blade.php` (Responsive signature canvas)
10. `resources/views/livewire/user/table-user-list.blade.php` (Card grid view default mobile)

#### 🟢 Prioritas Rendah (Low Priority):
11. `resources/views/livewire/system/iam/role-management.blade.php` (Accordion permissions)
12. `resources/views/livewire/system/dinamis-form/dinamis-form-index.blade.php` (Move up/down buttons)
13. `resources/views/livewire/user/profile.blade.php` (Responsive 2FA & session cards)

### C. Kriteria Penerimaan (Acceptance Criteria)
* Seluruh halaman prioritas tinggi telah diverifikasi pada iPhone SE (320px) dan Galaxy S23 (412px).
* Tidak ada elemen yang terpotong atau memaksa pelebaran layar.

---

## ⚡ FASE 5 — Admin Workflow & Interaction Engineering

### A. Tujuan
Menyempurnakan alur kerja administratif dengan menambahkan engine smooth-scroll, target highlighting, auto-focus, dan pemisahan mode peta digital.

### B. Daftar File yang Terlibat
1. `resources/js/app.js` (Registrasi fungsi global `scrollAndHighlight`)
2. `resources/views/livewire/lltt/submission/submission-detail.blade.php` (Kondisional live tracking, dispatch highlight)
3. `resources/views/components/custom/forms/map-picker-v2.blade.php` & `public/front-assets/js/map-picker-v2.js` (Pemisahan 4 mode peta)
4. `app/Livewire/Lltt/Submission/SubmissionDetail.php` (Penyempurnaan event dispatching)

### C. Kriteria Penerimaan (Acceptance Criteria)
* Menekan tombol "Tugaskan Armada" pada detail pengajuan otomatis men-scroll layar secara halus ke form armada, memicu animasi pulsa cahaya, dan memfokuskan kursor pada kotak cari armada.
* Peta live tracking hanya muncul saat pengajuan berada pada status perjalanan/lapangan aktif.

---

## 🔍 FASE 6 — Regression Testing & Performance Certification

### A. Tujuan
Melakukan pengujian regresi komprehensif pada resolusi desktop, tablet, dan smartphone, serta memastikan skor performa Google Lighthouse Mobile mencapai standar target.

### B. Daftar Prosedur Uji
1. Eksekusi checklist regresi di `REGRESSION_CHECKLIST.md`.
2. Pengujian Lighthouse Mobile pada halaman Dashboard, Submission Index, dan Submission Detail.
3. Verifikasi memory leak WebGL MapLibre pada navigasi Livewire berulang.

### C. Kriteria Kelulusan Akhir
* Lighthouse Mobile Performance Score **≥ 88**.
* Core Web Vitals: LCP ≤ 2.5s, CLS ≤ 0.05, INP ≤ 150ms.
* Nol kerusakan layout pada desktop 1440px dan 1920px.
