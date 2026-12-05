---
name: action-scroll-highlight
description: "Admin action smooth-scroll and interactive target highlight pulse protocol for long transactional pages."
---

# Admin Action Smooth-Scroll & Interactive Target Highlight Rule

Dokumen ini merupakan aturan baku untuk interaksi alur kerja administratif (*Admin Workflow Interactions*) pada aplikasi **SELARAS Pekanbaru** (terutama pada halaman detail pengajuan `SubmissionDetail`, Approval SPK Kepala UPT, Penugasan Operator, dan Penerbitan Manifest).

---

## 1. Latar Belakang & Masalah UX

Pada halaman detail transaksi yang panjang (> 2.000 pixel tinggi konten):
- Tombol aksi di bagian atas (seperti *"Tugaskan Armada"*, *"Buat SPK"*, *"Verifikasi Dokumen"*) seringkali hanya mengubah state internal atau berpindah tab tanpa memberikan petunjuk visual yang jelas kepada admin di mana formulir aksi tersebut berada.
- Admin harus mencari-cari (*hunting*) form penugasan di antara puluhan card informasi lainnya, memicu frustrasi dan perlambatan waktu proses operasional.

---

## 2. Standar Alur Aksi 5-Langkah (The 5-Step Target Protocol)

Setiap tombol aksi alur kerja admin WAJIB menjalankan urutan 5 langkah terpadu berikut:

```
┌────────────────────────────────────────────────────────────────────────┐
│                      5-STEP TARGET PROTOCOL                            │
├─────────────┬─────────────┬─────────────┬─────────────┬────────────────┤
│ 1. ACTIVATE │ 2. SCROLL   │ 3. HIGHLIGHT│ 4. FOCUS    │ 5. FEEDBACK    │
│ Open tab/   │ Smooth to   │ Keyframe    │ Focus input │ Badge / status │
│ container   │ target -65px│ pulse glow  │ or element  │ confirmation   │
└─────────────┴─────────────┴─────────────┴─────────────┴────────────────┘
```

---

## 3. Spesifikasi Teknis Implementasi

### A. Helper Global AlpineJS / JavaScript (`scrollAndHighlight`)
Definisikan fungsi pembantu global yang dapat dipanggil dari Livewire dispatch atau klik tombol:

```javascript
window.scrollAndHighlight = function (targetSelector, options = {}) {
    const targetEl = document.querySelector(targetSelector);
    if (!targetEl) return;

    const offset = options.offset || 80; // Offset untuk mengakomodasi sticky header 65px + margin
    const elementPosition = targetEl.getBoundingClientRect().top;
    const offsetPosition = elementPosition + window.pageYOffset - offset;

    // 1. Smooth Scroll
    window.scrollTo({
        top: offsetPosition,
        behavior: 'smooth'
    });

    // 2. Beri Efek Highlight Pulse
    targetEl.classList.remove('action-highlight-pulse');
    void targetEl.offsetWidth; // Trigger reflow
    targetEl.classList.add('action-highlight-pulse');

    // 3. Fokus Elemen jika Berupa Input
    const focusable = targetEl.querySelector('input:not([type="hidden"]), select, textarea, button.btn-primary');
    if (focusable) {
        setTimeout(() => focusable.focus(), 400);
    }

    // 4. Hapus class highlight setelah animasi selesai
    setTimeout(() => {
        targetEl.classList.remove('action-highlight-pulse');
    }, 2800);
};
```

### B. Keyframe Animation CSS (`action-highlight-pulse`)
Tambahkan ke stylesheet global (`resources/css/app.css`):
```css
@keyframes actionTargetGlow {
    0% {
        box-shadow: 0 0 0 0 rgba(79, 70, 229, 0.6);
        border-color: #6366f1 !important;
        transform: scale(1);
    }
    30% {
        box-shadow: 0 0 0 12px rgba(79, 70, 229, 0);
        border-color: #4f46e5 !important;
        transform: scale(1.008);
    }
    60% {
        box-shadow: 0 0 0 6px rgba(79, 70, 229, 0.3);
        border-color: #6366f1 !important;
    }
    100% {
        box-shadow: 0 0 0 0 rgba(79, 70, 229, 0);
        border-color: inherit;
        transform: scale(1);
    }
}

.action-highlight-pulse {
    animation: actionTargetGlow 1.8s cubic-bezier(0.16, 1, 0.3, 1) forwards !important;
    position: relative;
    z-index: 5;
}
```

---

## 4. Pola Panggilan pada Tombol Livewire

Ketika tombol aksi diklik di baris header:
```blade
<button wire:click="activateAssignmentTab" 
        @click="setTimeout(() => window.scrollAndHighlight('#assignmentFormCard'), 250)"
        class="btn btn-sm btn-primary rounded-pill px-3 shadow-sm">
    <em class="icon ni ni-truck"></em>
    <span>Tugaskan Armada</span>
</button>
```
Atau di-dispatch langsung dari PHP Livewire controller:
```php
$this->dispatch('scroll-to-target', target: '#assignmentFormCard');
```
Dan ditangkap di browser listener:
```javascript
window.addEventListener('scroll-to-target', event => {
    window.scrollAndHighlight(event.detail.target);
});
```
