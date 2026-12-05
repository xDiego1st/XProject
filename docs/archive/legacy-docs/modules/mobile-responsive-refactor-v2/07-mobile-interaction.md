# Modul 07 — Ergonomi Sentuh, Gestur & Interaksi Mobile
## SELARAS Pekanbaru — Mobile Responsive Refactor v2

---

## 1. Prinsip Ergonomi Jempol (Thumb-Zone Architecture)

Pada smartphone modern dengan layar 6.1 hingga 6.8 inci:
* **Area Paling Mudah Dijangkau (*Natural Thumb Zone*)**: Sepertiga bagian bawah layar.
* **Area Menengah (*Stretch Zone*)**: Bagian tengah layar.
* **Area Paling Sulit Dijangkau (*Hard Zone*)**: Sepertiga bagian atas layar (terutama sudut kiri dan kanan atas).

```
┌─────────────────────────┐
│     HARD ZONE           │  <- Hanya untuk Logo, Back Button,
│  (Sulit dijangkau)      │     dan Avatar Profil
├─────────────────────────┤
│     STRETCH ZONE        │  <- Konten Informasi, Tabel, Kartu,
│  (Jangkauan sedang)     │     Peta Digital, Deskripsi
├─────────────────────────┤
│    NATURAL THUMB ZONE   │  <- TEMPAT UTAMA: Sticky Bottom Bar,
│   (Sangat nyaman &      │     FAB, Tombol Tugaskan, Tombol SPK,
│    mudah dijangkau)     │     Tab Navigasi Utama
└─────────────────────────┘
```

---

## 2. Pola Sticky Bottom Action Bar

Pada modul transaksi krusial (seperti `SubmissionDetail`, Approval SPK, Form Penugasan):
- Seluruh tombol keputusan penting dipindahkan ke **Sticky Bottom Action Bar**:
```html
<div class="mobile-sticky-action-bar d-md-none position-fixed bottom-0 start-0 end-0 bg-white border-top shadow-lg"
     style="z-index: 1030; padding: 12px 16px max(16px, env(safe-area-inset-bottom)) 16px;">
    <div class="d-flex align-items-center justify-content-between gap-2">
        <!-- Quick Status Pill -->
        <div class="d-flex align-items-center gap-1.5 overflow-hidden">
            <span class="badge rounded-pill bg-primary-dim text-primary fs-11px text-truncate">
                {{ $submission->status_label ?? 'Draf' }}
            </span>
        </div>
        <!-- Primary Action Button -->
        <div class="d-flex align-items-center gap-2">
            @if ($canAssignArmada)
                <button type="button" wire:click="openAssignment" 
                        class="btn btn-primary rounded-pill px-4 py-2 fw-bold d-inline-flex align-items-center gap-2 shadow-sm">
                    <em class="icon ni ni-truck"></em>
                    <span>Tugaskan Armada</span>
                </button>
            @elseif ($canApproveSpk)
                <button type="button" wire:click="approveSpk" 
                        class="btn btn-success rounded-pill px-4 py-2 fw-bold d-inline-flex align-items-center gap-2 shadow-sm">
                    <em class="icon ni ni-check-circle"></em>
                    <span>Sahkan SPK</span>
                </button>
            @endif
        </div>
    </div>
</div>
```

---

## 3. Pola Floating Action Button (FAB)

Untuk aksi pembuatan data baru (*Create Action*):
* **Posisi**: Menempel di sudut kanan bawah, berjarak `max(24px, calc(16px + env(safe-area-inset-bottom)))` dari dasar dan `20px` dari kanan.
* **Ukuran**: `54px x 54px` (lingkaran penuh dengan shadow elevasi level 3).
* **Scroll-Aware Behaviour**:
  - Saat pengguna men-scroll ke bawah (*scroll down*): FAB mengecil atau meluncur turun menyembunyikan diri agar tidak menghalangi pembacaan data kartu.
  - Saat pengguna men-scroll ke atas (*scroll up*): FAB muncul kembali dengan animasi transisi pegas (*spring transition*).

---

## 4. Pola Slide-Up Bottom Sheet Drawer

Menggantikan modal popup dan filter dropdown konvensional pada mobile:
1. **Visual Pull-Handle**:
   - Bagian atas drawer memuat garis sentuh abu-abu: `<div class="mx-auto my-2 rounded-pill bg-light-subtle" style="width: 36px; height: 4px;"></div>`.
2. **Ketinggian Adaptif**:
   - `height: min(88dvh, 100%)`.
3. **Gestur Sentuh Geser ke Bawah (*Swipe Down to Dismiss*)**:
   - Pengguna dapat menggeser drawer ke bawah untuk menutup sheet secara instan.
4. **Isolasi Scroll**:
   - Menggunakan `overscroll-behavior: contain !important;` agar scroll di dalam drawer tidak menggerakkan halaman di belakangnya.

---

## 5. Pencegahan Tabrakan Gestur (*Gesture Conflict Prevention*)

1. **Peta Leaflet & MapLibre**:
   - Pada mode pratinjau statis: Matikan 100% event sentuh (`dragging: false, touchZoom: false`).
   - Pada mode picker interaktif: Terapkan proteksi dua jari (*two-finger interaction banner*).
2. **Signature Pad**:
   - Canvas tanda tangan menangkap event `touchstart` dan `touchmove` dengan `e.preventDefault()` murni agar goresan tangan tidak memicu scroll vertikal layar.
3. **Horizontal Tabs**:
   - Menggunakan `touch-action: pan-x;` untuk memungkinkan geser horizontal mulus tanpa memblokir scroll vertikal saat jari bergerak menyerong.

---

## 6. Penanganan Virtual Keyboard (Keyboard Avoidance)

1. **Auto-Scroll to Focused Field**:
   Saat keyboard virtual HP muncul, elemen form aktif otomatis diposisikan ke tengah layar pandang (*viewport center*):
   ```javascript
   window.visualViewport.addEventListener('resize', () => {
       const active = document.activeElement;
       if (active && ['INPUT', 'TEXTAREA', 'SELECT'].includes(active.tagName)) {
           setTimeout(() => {
               active.scrollIntoView({ behavior: 'smooth', block: 'center' });
           }, 150);
       }
   });
   ```
2. **Bottom Offset**:
   Elemen sticky footer modal mempertahankan margin aman di atas keyboard sehingga tombol simpan data tidak pernah tertelan.

---

## 7. Pola Pull-to-Refresh untuk Livewire

Pada modul monitoring armada dan pengajuan:
- Sentuhan jari menarik bagian atas daftar ke bawah (*pull down*) memicu indikator pemutar halus dan mengeksekusi aksi Livewire `$wire.$refresh()` secara instan tanpa perlu menekan tombol reload kecil di pojok header.
