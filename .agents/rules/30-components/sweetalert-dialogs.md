---
name: sweetalert-dialogs
description: "Mandatory SweetAlert2 confirmation dialog standard (Rule 1). Strictly bans window.confirm, wire:confirm, window.alert, and redundant custom Yes/No modals across xProject."
---

# RULE 1 — SweetAlert2 Confirmations & Dialog Standards

## Scope & Target
- **Status**: MANDATORY / NON-NEGOTIABLE
- **Scope**: Seluruh alur konfirmasi pengguna di **xProject** (Livewire 4, Alpine.js, Blade, dan JavaScript), termasuk:
  - Delete / Force Delete data tunggal.
  - **Bulk Actions** (bulk delete, bulk update, bulk restore, bulk revoke, bulk reset — **WAJIB pada setiap tombol "Terapkan" `bulkButton`**).
  - Remove item (section, field, attachment, target override).
  - Cancel operation / cancel campaign / cancel background job.
  - Approve / Reject request (bila tidak membutuhkan form input catatan tambahan).
  - Submit important / irreversible action (publish schema immutable, revoke all sessions).
  - Reset configuration / reset workflow / reset 2FA / reset password.
  - Restore backup / restore trashed item.
  - Logout bila memerlukan konfirmasi.
  - Perubahan status yang memiliki konsekuensi operasional/keamanan penting.
  - Meninggalkan halaman/proses dengan perubahan belum disimpan (*dirty form guard*).

---

## 1. Larangan Mutlak (Zero-Tolerance Prohibitions)

- ❌ **DILARANG KERAS** menggunakan `window.confirm()`, `confirm(...)`, atau `onclick="return confirm(...)"`.
- ❌ **DILARANG KERAS** menggunakan atribut Livewire `wire:confirm="..."` atau `wire:confirm.prompt="..."` (merender dialog konfirmasi native browser yang tidak mengikuti design system).
- ❌ **DILARANG KERAS** menggunakan `window.alert()` atau `alert(...)` sebagai konfirmasi maupun notifikasi.
- ❌ **DILARANG KERAS** membuat modal konfirmasi Yes/No custom yang menduplikasi fungsi SweetAlert2 (`<x-confirmation-modal>`, `<x-ui.modal.confirm>`, `<x-shared.modals.confirmation>`, atau `<div class="modal">` tanpa input tambahan).
- ❌ **DILARANG** menulis `Swal.fire({ ... })` mentah secara berulang dengan warna/urutan tombol berbeda-beda di tiap halaman. Gunakan mekanisme reusable tunggal xProject.

### Pengecualian Teknis yang Sah (Kapan Modal Terstruktur Diizinkan)
Modal custom hanya diizinkan jika konfirmasi membutuhkan **input terstruktur atau pilihan multi-opsi** yang tidak cocok di dialog konfirmasi standar:
1. `<x-custom.modal.navigation-confirmation />` (Smart Navigation 3 pilihan: Tab Baru / Tab Ini / Batal).
2. Modal verifikasi **OTP 6-digit** (`ModalSecurityOtp`) atau **Sudo Mode / re-autentikasi password** (`<x-confirms-password>`, Sudo modal).
3. Modal persetujuan/penolakan yang meminta **input teks/alasan wajib** (mis. `reviewerNotes` pada `#modalReview`) — namun **DILARANG** menumpuk `wire:confirm` pada tombol submit di dalam modal tersebut!

---

## 2. Mekanisme Reusable Kanonis (Single Unified Pattern)

> **Catatan Versi Runtime:** xProject memuat **SweetAlert2 `v9.17.2`** melalui `public/assets/js/bundle.js` (di `layouts/base.blade.php`). Pastikan setiap konfigurasi mematuhi API `v9.17.2`.

### A. Pola Utama (Client-Side Zero-Roundtrip — CSP-Safe Alpine Magic)
Gunakan `$confirmAction` dan `$confirmBulkAction` agar dialog muncul **instan 0ms** tanpa roundtrip HTTP sebelum user menyetujui:

```blade
{{-- 1. Konfirmasi Aksi Tunggal (Hapus / Destruktif: isDanger = true) --}}
<button type="button"
    class="btn btn-sm btn-outline-danger"
    wire:loading.attr="disabled"
    wire:target="deleteItem({{ $item->id }})"
    @click.prevent="$confirmAction($wire, 'deleteItem', {{ $item->id }}, 'Data yang dihapus tidak dapat dipulihkan. Lanjutkan?', true)">
    <span wire:loading.remove wire:target="deleteItem({{ $item->id }})">
        <em class="icon ni ni-trash"></em>
    </span>
    <span wire:loading wire:target="deleteItem({{ $item->id }})" style="display: none;">
        <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
    </span>
</button>

{{-- 2. Konfirmasi Aksi Penting Non-Destruktif (isDanger = false) --}}
<button type="button"
    class="btn btn-sm btn-primary"
    wire:loading.attr="disabled"
    wire:target="publishVersion"
    @click.prevent="$confirmAction($wire, 'publishVersion', null, 'Versi yang dipublikasikan bersifat permanen (immutable). Lanjutkan?', false)">
    <span wire:loading.remove wire:target="publishVersion">Publikasikan</span>
    <span wire:loading wire:target="publishVersion" style="display: none;">
        <span class="spinner-border spinner-border-sm me-1"></span>Memproses...
    </span>
</button>

{{-- 3. Konfirmasi Bulk Action (WAJIB pada seluruh toolbar tabel bulk action) --}}
<button type="button"
    class="btn btn-sm btn-primary rounded-3"
    wire:loading.attr="disabled"
    wire:target="bulkButton"
    @click.prevent="$confirmBulkAction($wire, 'Yakin ingin memproses seluruh data yang dipilih?')">
    <span wire:loading.remove wire:target="bulkButton">Terapkan</span>
    <span wire:loading wire:target="bulkButton" style="display: none;">
        <span class="spinner-border spinner-border-sm me-1"></span>Memproses...
    </span>
</button>
```

### B. Pola Sekunder (Server Pre-Validated Confirmation via `WithSweetAlert`)
Hanya gunakan saat backend perlu memvalidasi prasyarat/otorisasi/jumlah relasi terdampak sebelum menampilkan pesan konfirmasi:
```php
use App\Traits\WithSweetAlert;

// Konfirmasi standar dari server
$this->confirm(
    title: 'Hapus Koneksi Penyimpanan?',
    text: "Koneksi ini masih dipakai oleh {$count} arsip.",
    method: 'deleteConnectionConfirmed',
    params: ['id' => $id],
    icon: 'warning',
    confirmButtonText: 'Ya, Hapus',
    cancelButtonText: 'Batal',
);

// Konfirmasi ber-password (tindakan sangat sensitif)
$this->confirmWithPassword(
    title: 'Konfirmasi Password Diperlukan',
    text: 'Masukkan kata sandi Anda untuk menjalankan tindakan ini.',
    method: 'executeCriticalAction',
    params: ['id' => $id],
);
```

---

## 3. Persyaratan Desain, Kompatibilitas `v9.17.2`, Perilaku & Dark Mode

1. **Valid Icon Contract (`Swal v9.17.2`)**:
   - Hanya izinkan `'warning'`, `'error'`, `'success'`, `'info'`, atau `'question'`.
   - ❌ **DILARANG** mengirim `'danger'` sebagai `icon` (Swal v9.17.2 menolak `'danger'` dan merender tanpa ikon!).
2. **Hierarki Tombol & Konsistensi Bahasa**:
   - Gunakan `reverseButtons: true` (Cancel di kiri, Primary/Danger Action di kanan) dengan label kontekstual yang jelas (`Ya, Hapus`, `Ya, Cabut Akses`, `Ya, Lanjutkan`, `Batal` — hindari label generik `"Yes"` / `"No"` dengan tombol hapus berwarna hijau!).
   - Gunakan `buttonsStyling: false` dengan kelas tombol design system (`btn btn-danger rounded-pill px-4` / `btn btn-primary rounded-pill px-4` dan tombol batal ramah dual-theme seperti `btn btn-outline-secondary rounded-pill px-4` — **hindari `.btn-light`** yang bocor putih menyilaukan di Dark Mode).
3. **5 Quad-Ancestor Dark Mode Wajib**:
   - Styling SweetAlert2 wajib menyertakan 5 ancestor selectors (`.dark-mode`, `[data-theme="dark"]`, `[data-bs-theme="dark"]`, `html.dark-mode`, `body.dark-mode`) mencakup `.swal2-popup` (`#141c26`, `border-radius: 16px`), `.swal2-title` (`#f1f5f9 !important` — **jangan biarkan jatuh ke `#364a63` yang kontrasnya 1.9:1!**), `.swal2-content` / `.swal2-html-container` (`#cbd5e1 !important`), dan `.swal2-footer`.
4. **Perilaku Eksekusi Aman & Anti-Double Execution**:
   - Aksi tidak boleh dijalankan sebelum `result.isConfirmed === true`.
   - Tombol Cancel/Backdrop/ESC harus membatalkan tanpa efek samping dan mempertahankan state halaman/form.
   - Cegah request ganda dengan `showLoaderOnConfirm: true` / `allowOutsideClick: () => !Swal.isLoading()` atau disable tombol target via `wire:loading.attr="disabled" wire:target="..."`.
   - **Dilarang** menampilkan pesan sukses sebelum backend mengonfirmasi hasil; setelah backend sukses, tampilkan notifikasi via **ToastMagic** (`.agents/rules/30-components/toastmagic-notifications.md`).
   - **Anti-Duplicate Event Listener**: Event global (`swal:confirm`, `swal:confirmWithPassword`, `swal:alert`) WAJIB didaftarkan **satu kali** di satu modul terpusat dengan guard singleton (`window.__swalConfirmListenersInstalled`) — **DILARANG** mendaftarkan listener duplikat di dua file JS atau di dalam `<script>` inline per-halaman tanpa `data-navigate-once`.
5. **Kompatibilitas Modal, Z-Index & Anti-Scroll-Lock**:
   - SweetAlert2 tampil di `z-index: 1070` (di atas modal `1050`).
   - Sertakan `scrollbarPadding: false`, `heightAuto: false`, dan hook penutupan yang kompatibel dengan `v9.17.2` (`onClose` pada v9, `didClose` hanya pada v10+) untuk memanggil `window.purgeOrphanedBackdrops?.()` **tanpa** membuka kunci scroll body jika modal primer masih aktif di belakangnya.

---

## 4. Checklist Verifikasi Gate 6

- [ ] Zero `window.confirm()`, `wire:confirm`, `window.alert()`, dan modal Yes/No duplikat.
- [ ] Seluruh aksi destruktif, bulk action (`bulkButton`), cancel, reset, revoke, dan status kritis memakai SweetAlert2 reusable.
- [ ] Valid icon (`warning|error|success|info|question`), urutan tombol `reverseButtons: true`, label kontekstual, dan tidak ada listener duplikat (dialog hanya muncul 1 kali).
- [ ] Cancel membatalkan proses dengan bersih; konfirmasi tidak memicu double request; sukses ditampilkan oleh ToastMagic setelah backend selesai.
- [ ] Kontras judul, isi, dan tombol SweetAlert2 lulus Light Mode & 5 Quad-Ancestor Dark Mode, serta scroll halaman tidak terkunci setelah dialog ditutup.
