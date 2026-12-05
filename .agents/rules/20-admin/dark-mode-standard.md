---
name: dark-mode-standard
description: "DashLite dual-theme (Dark & Light Mode) compatibility standard. Bans static inline light backgrounds, enforces quad-ancestor dark mode selectors, and guarantees accessible contrast for all Admin & Operational views."
---

# Standarisasi Dual-Theme (Dark Mode & Light Mode) Admin SELARAS Pekanbaru

Dokumen ini merupakan aturan baku arsitektur antarmuka (UI) seluruh modul Admin dan Operasional di **SELARAS Pekanbaru** guna menjamin kompatibilitas sempurna dan bebas cacat tampilan ("anti-putih menyilaukan") antara **Light Mode** dan **Dark Mode** berbasis engine tema DashLite / Trezo.

---

## 1. Prinsip Utama & Anti-Patterns yang Dilarang Keras

Tema DashLite menerapkan Dark Mode melalui class `.dark-mode` pada tag `<body>` atau `<html>` serta atribut `[data-theme="dark"]` / `[data-bs-theme="dark"]`. Kesalahan tampilan pada Dark Mode (seperti box putih di tengah tampilan gelap) diakibatkan oleh 5 anti-pattern berikut:

### ❌ Dilarang (Anti-Patterns):
1. **Dilarang Menulis Inline Background Terang Statis / Gradient Putih**:
   - *Contoh salah:* `style="background: #ffffff;"`, `style="background: #f8fafc;"`, `style="background: #f0fdf4;"`, atau `style="background: linear-gradient(135deg, #f8fafc 0%, #f0fdf4 100%);"` langsung di atribut tag HTML.
   - *Alasan:* Atribut `style="..."` memiliki spesifisitas tertinggi dan mengabaikan stylesheet dark mode, memaksa elemen tetap berwarna putih/terang menyilaukan di Dark Mode.
2. **Dilarang Memberi `!important` pada Inline Background atau Border**:
   - *Contoh salah:* `style="... background: #ffffff !important; border-color: #cbd5e1 !important;"`.
   - *Alasan:* Menutup total kemungkinan override oleh CSS eksternal maupun internal.
3. **Dilarang Memasang Class `bg-white` / `bg-light-subtle` Tanpa Penanganan Dark Mode**:
   - *Contoh salah:* `<div class="p-3 border rounded-3 bg-light-subtle">` atau `<span class="badge bg-white text-muted">`.
   - *Alasan:* Class utilitas Bootstrap tersebut tidak otomatis beradaptasi ke skema gelap DashLite jika tidak didefinisikan rule dark modenya.
4. **Dilarang Hardcoded Teks Gelap Statis di Atas Latar Gelap**:
   - *Contoh salah:* `<strong class="text-dark">` atau `style="color: #1e293b;"` di dalam kontainer yang latar belakangnya berubah gelap pada Dark Mode tanpa rule override teks.
   - *Alasan:* Teks menjadi hitam di atas hitam (kontras hilang total / tidak terbaca).
5. **Dilarang Stepper Berlatar Putih Inline**:
   - *Contoh salah:* Circle stepper unreached diberi inline `background: #ffffff; color: #94a3b8; border: 1px solid #cbd5e1;`.

---

## 2. Aturan Baku Universal: Quad-Ancestor Dark Mode Selectors

Karena DashLite dan Livewire dapat menavigasikan halaman secara dinamis (SPA morphing) dan status dark mode dapat tersimpan pada `body`, `html`, maupun atribut dataset, **SETIAP RULE DARK MODE WAJIB MENYERTAKAN KEEMPAT ANCESTOR SELECTOR INI**:

```css
.dark-mode .your-component-class,
[data-theme="dark"] .your-component-class,
[data-bs-theme="dark"] .your-component-class,
html.dark-mode .your-component-class,
body.dark-mode .your-component-class {
    background: #141c26 !important;  /* Surface Dark Utama */
    border-color: #203247 !important;/* Border Dark */
    color: #cbd5e1 !important;       /* Text Muted/Secondary */
}

/* Override teks gelap agar menjadi terang menyala */
.dark-mode .your-component-class .text-dark,
[data-theme="dark"] .your-component-class .text-dark,
[data-bs-theme="dark"] .your-component-class .text-dark,
html.dark-mode .your-component-class .text-dark,
body.dark-mode .your-component-class .text-dark {
    color: #f1f5f9 !important;       /* Crisp Off-White */
}
```

---

## 3. Spesifikasi Komponen Khusus Admin & Operasional

### A. Panel Logistik, Alamat & Kalkulasi Jarak Geografis
- **Struktur Blade**:
  ```blade
  <!-- Flat Address Panel -->
  <div class="p-2.5 p-sm-3 rounded-3 border submission-address-panel">
      ...
      <span class="badge submission-coord-badge font-monospace border rounded-pill px-2 py-0.5">
          {{ $lat }}, {{ $lng }}
      </span>
  </div>

  <!-- Flat Logistics & Route Panel -->
  <div class="rounded-3 mb-2.5 p-2.5 p-sm-3 border submission-logistics-box">
      <div class="p-2.5 rounded-2 submission-route-inner-box border border-primary border-opacity-25 shadow-2xs">
          ...
      </div>
  </div>
  ```
- **Spesifikasi CSS**:
  - `submission-address-panel`: Light `#f8fafc`, Dark `#141c26`, Border `#203247`.
  - `submission-coord-badge`: Light `#ffffff` (text `#64748b`), Dark `#192534` (text `#94a3b8`, border `#2b3d52`).
  - `submission-logistics-box`: Light gradient `linear-gradient(135deg, #f8fafc 0%, #f0fdf4 100%)`, Dark gradient `linear-gradient(135deg, #16202c 0%, #141c26 100%)`, Border `#243548`.
  - `submission-route-inner-box`: Light `#ffffff`, Dark `#192534`, Border `#2b3d52`.

### B. Saluran Pembayaran & QRIS Kas Daerah
- Container QRIS menggunakan class `.submission-qris-panel` dan placeholder `.submission-qris-placeholder`.
- Di Dark Mode:
  - `submission-qris-panel`: `linear-gradient(180deg, #1c1917 0%, #141c26 100%)`, Border `#44403c`.
  - `submission-qris-placeholder`: `#1e293b`.

### C. Stepper Status & Indikator Alur Kerja (11 Tahap)
- Jangan gunakan inline background ternary. Gunakan class semantik:
  - `.submission-stepper-current`: Gradient ungu `#854fff` -> `#5b28d6`, teks `#ffffff`, glow shadow.
  - `.submission-stepper-past`: Hijau toska `#1ee0ac`, teks `#ffffff`.
  - `.submission-stepper-unreached`:
    - Light Mode: Background `#ffffff`, teks `#94a3b8`, border `#cbd5e1`.
    - Dark Mode: Background `#192534`, teks `#64748b`, border `#2b3d52`.

### D. Modal Dialog & Sticky Modal Footer
- Modal footer yang menempel di bawah (sticky) pada layar ponsel menggunakan class `.submission-sticky-modal-footer`.
- Dilarang memberi `background: #ffffff !important;` pada inline style footer.
- Di Dark Mode:
  - Background `#141c26 !important;`
  - Border `#203247 !important;`
  - Box shadow `0 -4px 16px rgba(0, 0, 0, 0.4)`.

### E. Toolbar Tabel, Select2 & Filter
- Semua Select2 di toolbar wajib berada di dalam container `.bulk-select-wrap`.
- Di Dark Mode:
  - Background box: `#182230`
  - Border box: `#2b3d52`
  - Teks: `#e2e8f0` / `#b6c6e3`
  - Active / Highlight option: `#3b82f6` (teks `#ffffff`)

---

## 4. Matriks Token Warna Baku (Light vs Dark)

| Elemen UI | Light Mode Token | Dark Mode Token (`body.dark-mode`) |
| :--- | :--- | :--- |
| **Card Surface Utama** | `#ffffff` (border: `#e2e8f0`) | `#141c26` (border: `#203247`) |
| **Flat Panel / Inner Box** | `#f8fafc` / `#f1f5f9` | `#192534` (border: `#2b3d52`) |
| **Logistics Gradient** | `linear-gradient(135deg, #f8fafc, #f0fdf4)` | `linear-gradient(135deg, #16202c, #141c26)` |
| **Teks Judul / Utama** | `#0f172a` / `#1e293b` | `#f1f5f9` / `#ffffff` |
| **Teks Sekunder / Muted** | `#64748b` | `#94a3b8` / `#b6c6e3` |
| **Badge Netral / Koordinat** | `#ffffff` (border: `#e2e8f0`) | `#192534` (border: `#2b3d52`) |
| **Border Pembeda Sub-Level** | `#cbd5e1` / `#e2e8f0` | `#243548` / `#2b3d52` |
| **Modal Sticky Footer** | `#ffffff` | `#141c26` (border: `#203247`) |

---

## 5. Checklist Verifikasi Developer Sebelum Commit

Sebelum menyatakan tugas perbaikan UI selesai:
1. [ ] **Verifikasi Dark Mode Aktif**: Periksa elemen pada mode gelap (`body.dark-mode`), pastikan tidak ada kontainer putih, abu-abu terang, atau gradient pastel yang tersisa.
2. [ ] **Verifikasi Light Mode Tetap Bagus**: Pastikan Light Mode tidak rusak, teks terbaca jelas, dan kontras warna tetap harmonis.
3. [ ] **Verifikasi Teks Hitam `.text-dark`**: Pastikan semua teks berlabel `.text-dark` di dalam kontainer yang berubah gelap telah memiliki override `#f1f5f9` atau `#ffffff`.
4. [ ] **Verifikasi Badge Koordinat & Tag**: Pastikan badge GPS atau ID tidak menyala putih pekat.
5. [ ] **Verifikasi Stepper**: Pastikan tahapan status alur kerja (stepper) yang belum dilalui tidak menyala putih di Dark Mode.
6. [ ] **Verifikasi Quad Ancestor**: Pastikan seluruh CSS dark mode menyertakan `.dark-mode`, `[data-theme="dark"]`, `[data-bs-theme="dark"]`, `html.dark-mode`, dan `body.dark-mode`.

---

## 6. Protokol Wajib Agent AI: Dual-Theme (Dark & Light Mode) Mandatory Verification

Setiap kali Agent AI membuat halaman baru, komponen baru, form baru, atau memodifikasi tampilan UI yang sudah ada:

### ⚠️ KEWAJIBAN MUTLAK AGENT AI:
1. **Dilarang Menulis Inline Background Terang**:
   - Dilarang keras menggunakan `style="background: #ffffff;"`, `style="background: #f8fafc;"`, `style="background: #fff;"`, `style="background: white;"` atau inline linear-gradient pastel (`#eff6ff`, `#f0fdf4`, `#fefce8`, `#f5f3ff`) pada tag elemen HTML/Blade.
   - Gunakan selalu class semantik CSS terpisah yang memiliki pasangan Light Mode dan Quad-Ancestor Dark Mode.
2. **Quad-Ancestor Selector Wajib**:
   - Setiap kali menulis styling dark mode di file CSS atau block `<style>`, WAJIB menyertakan 5 ancestor selector sekaligus:
     ```css
     .dark-mode .selector,
     [data-theme="dark"] .selector,
     [data-bs-theme="dark"] .selector,
     html.dark-mode .selector,
     body.dark-mode .selector {
         background: #141c26 !important;
         border-color: #203247 !important;
         color: #cbd5e1 !important;
     }
     ```
3. **Audit Komponen Khusus**:
   - **Tabel & Toolbar**: Cek `thead`, search input, filter panel, pagination footer, dan Select2 bulk action dropdown.
   - **Kartu Metrik & Stat Cards**: Jangan biarkan kartu metrik menyala putih di dark mode. Berikan surface `#141c26` dan border `#203247`.
   - **Modal Dialog**: Periksa `modal-header`, `modal-body`, `modal-footer`, dan sub-card di dalam modal agar tidak bocor putih (`#ffffff` / `bg-white`).
   - **Text Contrast**: Pastikan teks `.text-dark`, `text-slate-800`, `text-slate-700` memiliki override `#f1f5f9` atau `#ffffff` di Dark Mode agar tidak hitam di atas hitam.
4. **Verifikasi Browser Mandatori**:
   - Sebelum menyatakan pekerjaan UI selesai, Agent AI wajib memverifikasi tampilan pada mode Light dan mode Dark (misalnya dengan mengaktifkan class `dark-mode` atau `[data-theme="dark"]`) dan memastikan tidak ada elemen yang bocor putih menyilaukan.
