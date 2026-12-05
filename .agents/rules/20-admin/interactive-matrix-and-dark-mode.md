---
name: interactive-matrix-and-dark-mode
description: "Mandatory architectural rules for bulk interactive matrix UIs (Permission Grid, Role Access, Feature Flags, Dynamic Form Checklists) enforcing 100% client-side Alpine.js deferred reactivity (0ms lag-free) and strict Quad-Ancestor Dark Mode styling."
---

# Aturan Baku: Matriks Interaktif Client-Side & Standar Dark Mode Universal

Dokumen ini merupakan aturan baku wajib bagi seluruh agen AI dan pengembang saat membangun atau memodifikasi antarmuka administratif di Project Starter, khususnya modul IAM Center, Manajemen Pengguna, dan formulir matriks berulang.

---

## 1. Aturan Baku Matriks Interaktif: 100% Client-Side (Zero Network Lag)

### ❌ Anti-Pattern Terlarang (Penyebab Utama UI Lag & Freeze):
1. **Dilarang Menembak Server per Centang Checkbox**:
   - DILARANG menggunakan `wire:click="togglePermission('...')"` atau `wire:change="..."` pada setiap baris item checkbox di dalam grid/matriks.
   - DILARANG menggunakan `wire:click="selectAllInGroup(...)"` atau `wire:click="deselectAllInGroup(...)"` untuk operasi pilih semua di kelompok modul.
   - *Alasan Teknis:* Setiap interaksi memicu roundtrip HTTP ke Livewire, memicu query database ulang, mengevaluasi lifecycle PHP, dan me-morphing puluhan elemen DOM. Hal ini menimbulkan delay 300ms–2000ms dan membuat antarmuka terasa sangat lag (tidak smooth).

### ✅ Pola Baku Wajib (0ms Instant Reactivity via Alpine.js):
1. **Kelola State Penuh di Client-Side**:
   - Inisialisasi daftar izin terpilih (`selected: [...]`) dan baseline awal (`original: [...]`) di komponen Alpine.js (`x-data`).
   - Checklist & Unchecklist dijalankan secara instan di memori browser JavaScript:
     ```html
     <!-- Checklist Baris (Client-Side Instant) -->
     <div class="perm-item-row"
          :class="{ 'is-checked': hasPerm('users.view') }"
          @click="togglePerm('users.view')">
         <input type="checkbox"
                class="form-check-input"
                :checked="hasPerm('users.view')"
                @click.stop="togglePerm('users.view')">
         ...
     </div>
     ```
2. **Pilih Semua / Batalkan Semua di Modul (Client-Side)**:
   - Gunakan fungsi Alpine `@click.prevent="selectAllInGroup([...])"` dan `@click.prevent="deselectAllInGroup([...])"`.
3. **Pencarian / Filter Instan**:
   - Gunakan `x-model="search"` dengan `x-show="isItemVisible(...)"` dan `x-show="isGroupVisible(...)"` agar penyaringan berlangsung 60fps tanpa debounce atau roundtrip jaringan.
4. **Sinkronisasi ke Server Hanya Saat Tombol Simpan Ditekan**:
   - Perubahan hanya dikirim ke backend saat pengguna menekan tombol **"Simpan Konfigurasi"** (`$wire.savePermissions(this.selected)`).
   - Tombol "Batalkan" mengembalikan array ke kondisi awal (`this.selected = [...this.original]`) secara instan di memori browser.

---

## 2. Standar Dark Mode Universal: Anti-Card Putih Menyilaukan

### ❌ Anti-Pattern Terlarang:
1. **Dilarang Hardcoded `#ffffff` / `bg-white` Tanpa Dark Mode**:
   - DILARANG mendefinisikan `.sec-stat-card`, `.sec-section-card`, `.perm-card-compact`, panel, atau tabel dengan `background: #ffffff;` tanpa menyertakan blok override dark mode yang sepadan.
   - DILARANG memasang class utilitas Bootstrap `bg-white` pada card atau section admin.

### ✅ Pola Baku Wajib (Quad-Ancestor Rule):
Setiap komponen visual khusus WAJIB memiliki blok CSS Dark Mode yang mencakup keempat ancestor selector:

```css
.dark-mode .your-card,
[data-theme="dark"] .your-card,
[data-bs-theme="dark"] .your-card,
html.dark-mode .your-card,
body.dark-mode .your-card {
    background: #141c26 !important;   /* Surface Gelap Utama */
    border-color: #253347 !important; /* Border Gelap */
    color: #cbd5e1 !important;        /* Teks Sekunder */
    box-shadow: 0 4px 15px -3px rgba(0, 0, 0, 0.35) !important;
}

/* Header & Sub-container */
.dark-mode .your-card-header,
body.dark-mode .your-card-header {
    background: #192534 !important;   /* Sub-surface Gelap */
    border-bottom-color: #253347 !important;
}

/* Teks Judul & Heading */
.dark-mode .your-card .text-dark,
body.dark-mode .your-card .text-dark {
    color: #f1f5f9 !important;        /* Crisp Off-White */
}

/* Input Form */
.dark-mode .sec-input,
body.dark-mode .sec-input {
    background: #192534 !important;
    border-color: #253347 !important;
    color: #f1f5f9 !important;
}
```

---

## 3. Checklist Verifikasi AI Agent Sebelum Melaporkan Task Selesai

1. [ ] **Network Tab Test**: Buka Network tab di browser DevTools / pengujian assertion. Saat mencentang 10 checkbox berturut-turut, pastikan **TIDAK ADA SATUPUN request `/livewire/update`**.
2. [ ] **Batch Save Test**: Pastikan tombol "Simpan Konfigurasi" mengirim seluruh array data terpilih sekaligus ke backend PHP.
3. [ ] **Dark Mode Audit**: Alihkan tampilan ke Dark Mode (`body.dark-mode`). Pastikan:
   - Tidak ada kartu, stat card, panel, bar bawah, atau badge yang tetap berwarna putih menyilaukan.
   - Seluruh teks terbaca jelas (kontras tinggi, tidak ada teks hitam di atas latar gelap).
4. [ ] **Automated Test Coverage**: Jalankan PHPUnit test suite dan pastikan seluruh assertion UI dan backend tetap hijau (100% lulus).

