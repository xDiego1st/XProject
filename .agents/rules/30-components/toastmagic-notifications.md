---
name: toastmagic-notifications
description: "Mandatory ToastMagic (devrabiul/laravel-toaster-magic v2.6.0) notification standard for all success, error, warning, and info operational feedback across Livewire, HTTP redirects, and JavaScript."
---

# RULE 2 — ToastMagic Notification & Operational Feedback Standard

## Scope & Target
- **Status**: MANDATORY / NON-NEGOTIABLE
- **Scope**: Seluruh operasi CRUD, penyimpanan form, pembaruan data, penghapusan, impor, ekspor, perubahan konfigurasi, toggle status, eksekusi proses, serta umpan balik operasional di **xProject** (Livewire 4, HTTP Controllers, dan JavaScript/Alpine).
- **Package**: `devrabiul/laravel-toaster-magic` (`^2.0`, installed assets `v2.6.0`, config `config/laravel-toaster-magic.php`).

---

## 1. Aturan Mutlak & Batasan Mekanisme Umpan Balik

| Kondisi Operasi | Mekanisme Wajib | Dilarang |
| :--- | :--- | :--- |
| **Keberhasilan Operasi** (simpan, update, hapus, impor, ekspor, konfigurasi, status berubah, proses selesai) | **ToastMagic** (`status: 'success'`) | Event mati (`sweet-alert`, `toast`, `alert`), `NioApp.Toast`, `Swal.mixin({ toast: true })`, `window.alert()`, modal blocking untuk sukses rutin |
| **Kegagalan / Error Operasional** (exception, izin ditolak, koneksi gagal) | **ToastMagic** (`status: 'error'`) | Silent catch tanpa feedback, `window.alert()`, `window.ToastMagic.show()` |
| **Peringatan / Informasi Non-Blocking** | **ToastMagic** (`status: 'warning' \| 'info'`) | Banner session flash yang tidak dirender view |
| **Validasi Field Formulir** (`$this->validate()`) | **Inline Form Validation (`@error('field')` + `.is-invalid`)** *(opsional ditambah ringkasan ToastMagic error jika form panjang)* | Mengganti validasi field inline seluruhnya dengan toast |
| **Konfirmasi Tindakan Pengguna** | **SweetAlert2** (`.agents/rules/30-components/sweetalert-dialogs.md`) | Menggunakan ToastMagic atau `wire:confirm` untuk konfirmasi |

### Prinsip Integritas Notifikasi
1. **Dilarang Notifikasi Sukses Palsu**: Toast sukses WAJIB dipicu **hanya setelah** operasi backend benar-benar berhasil (`DB::commit`, model tersimpan/terhapus, atau job antrean ter-dispatch).
2. **Dilarang Duplikasi Notifikasi**: Jangan memancarkan dua event untuk satu aksi (contoh kesalahan lama di `IamAccessManager`: memanggil `toastMagic` sekaligus `sweet-alert`).
3. **Anti-Hilang & Anti-Replay Saat `wire:navigate`**:
   - Pada aksi Livewire **tanpa redirect**, dispatch event `toastMagic`.
   - Pada aksi yang melakukan **redirect** (`$this->redirect(..., navigate: true)` atau `return redirect()->route(...)`), antrekan via PHP Facade `ToastMagic::success(...)` agar swap `<body>` milik `wire:navigate` tidak menghapus `.toast-container` di tengah animasi.
4. **Dukungan Lokalisasi ID/EN**: Gunakan helper terjemahan (`__(...)`) bila key lokalisasi tersedia pada modul.

---

## 2. Pola Implementasi Kanonis (Verified v2.6.0 API)

### A. Livewire Component (Tanpa Redirect) — WAJIB `App\Traits\WithSweetAlert`
Trait `App\Traits\WithSweetAlert` memancarkan event browser `toastMagic` yang otomatis ditangani oleh listener `livewire-toaster-magic-v3.js` (kompatibel penuh dengan Livewire 4):

```php
use App\Traits\WithSweetAlert;

class ExampleManager extends Component
{
    use WithSweetAlert;

    public function save(): void
    {
        $this->validate();

        // ... simpan data ke database ...

        $this->alertMessageSuccess('Berhasil Disimpan', 'Data konfigurasi berhasil diperbarui.');
        // Varian lain:
        // $this->alertMessageError('Gagal Menyimpan', 'Terjadi kesalahan saat memproses permintaan.');
        // $this->alertMessageWarning('Perhatian', 'Beberapa baris dilewati karena tidak lengkap.');
        // $this->alertMessageInfo('Diproses di Latar Belakang', 'Tugas sedang dijalankan oleh Scheduler Task V.1.0.');
    }
}
```

Atau bila perlu opsi kustom (`timeOut`, tombol aksi, dll.):
```php
$this->dispatch(
    'toastMagic',
    status: 'success', // 'success' | 'error' | 'warning' | 'info'
    title: 'Data Berhasil Diperbarui',
    message: 'Perubahan telah tersimpan dan diterapkan.',
    options: [
        'showCloseBtn' => true,
        'timeOut' => 4000,
    ],
);
```

> [!CAUTION]
> **PERINGATAN SPLIT-BRAIN TRAIT:** **DILARANG** memanggil `alertMessage*()` dari `App\Traits\WithCustomTraits` untuk notifikasi toast! `WithCustomTraits::alertMessage()` memancarkan `swal:alert` (modal SweetAlert blocking di tengah layar), **bukan** `toastMagic`.

### B. HTTP Controller atau Livewire Action yang Melakukan Redirect
```php
use Devrabiul\ToastMagic\Facades\ToastMagic;

ToastMagic::success('Berhasil Disimpan', 'Perubahan pengaturan berhasil diterapkan.');

return redirect()->route('admin.settings.index');
// Atau di Livewire:
// return $this->redirectRoute('admin.settings.index', navigate: true);
```

### C. Client-Side JavaScript / Alpine.js (Singleton Huruf Kecil!)
```javascript
// BENAR — gunakan singleton instance `window.toastMagic` (huruf kecil 't')
if (window.toastMagic && typeof window.toastMagic.success === 'function') {
    window.toastMagic.success('Berhasil Disalin', 'Tautan berhasil disalin ke papan klip.');
}
// Varian lain:
// window.toastMagic.error('Gagal', 'Format berkas tidak didukung.');
// window.toastMagic.warning('Perhatian', 'Batas ukuran berkas 5 MB.');
// window.toastMagic.info('Info', 'Sinkronisasi dimulai.');
```

> [!CAUTION]
> **BUG `TypeError` YANG WAJIB DIHINDARI:** `window.ToastMagic` (huruf kapital `T`) adalah **class constructor**, BUKAN singleton instance! Memanggil `window.ToastMagic.show(msg, 'error')` pasti melempar `TypeError: window.ToastMagic.show is not a function`. Selalu gunakan `window.toastMagic` (huruf kecil).

---

## 3. Larangan Keras (Anti-Patterns & Dead Events)

- ❌ **DILARANG** memancarkan event mati tanpa listener:
  - `$this->dispatch('sweet-alert', ...)` *(0 listener di seluruh repo — gagal diam-diam!)*
  - `$this->dispatch('toast', ...)` *(0 listener)*
  - `$this->dispatch('alert', ...)` *(0 listener)*
  - `$this->dispatch('swal:alertto', ...)` *(0 listener)*
- ❌ **DILARANG** menggunakan `NioApp.Toast(...)`, `toastr.*`, `alert:message`, `Swal.mixin({ toast: true })`, atau `window.alert(...)` untuk notifikasi baru.
- ❌ **DILARANG** menulis `session()->flash('warning' | 'error' | 'flash_warning', ...)` tanpa memastikan layout/view target merender ToastMagic atau membaca key flash tersebut.

---

## 4. Persyaratan Layout, CSP & Dual-Theme (5 Quad-Ancestor Dark Mode)

1. **Kelengkapan Layout**: Setiap layout aplikasi yang menampung interaksi pengguna (`layouts/base.blade.php`, `layouts/guest.blade.php`, dan layout aktif lainnya) wajib memuat:
   - Di `<head>`: `{!! ToastMagic::styles() !!}`
   - Sebelum `</body>`: `{!! \App\Platform\Security\CspNonceService::renderWithNonce(ToastMagic::scripts()) !!}`
2. **Hygiene Listener SPA**: Interceptor `toastMagic` pada layout/scripts wajib memakai guard singleton atau `data-navigate-once` agar tidak menumpuk di setiap `wire:navigate`.
3. **5 Quad-Ancestor Dark Mode**: CSS bawaan ToastMagic hanya menarget `body[theme="dark"]` (yang tidak pernah disetel oleh xProject). Oleh karena itu, setiap kustomisasi `.toast-item`, `.toast-heading`, `.toast-description`, dan `.toast-close-btn` **WAJIB** menggunakan 5 Quad-Ancestor Selectors (`.dark-mode`, `[data-theme="dark"]`, `[data-bs-theme="dark"]`, `html.dark-mode`, `body.dark-mode`) serta sudut membulat konsisten pada seluruh tipe (`success`, `error`, `warning`, `info`) agar tidak bocor putih di Dark Mode.

---

## 5. Checklist Verifikasi Gate 6

- [ ] Seluruh operasi sukses memakai `WithSweetAlert::alertMessageSuccess(...)`, `ToastMagic::success(...)`, atau `window.toastMagic.success(...)`.
- [ ] Zero event mati (`sweet-alert`, `toast`, `alert`, `swal:alertto`) dan zero `window.ToastMagic.show(...)`.
- [ ] Toast hanya muncul setelah backend mengonfirmasi keberhasilan (zero premature fake success).
- [ ] Tidak ada notifikasi ganda atau toast tertinggal/replay setelah `wire:navigate`.
- [ ] Validasi form tetap tampil inline via `@error`, dan konfirmasi tetap memakai SweetAlert2.
- [ ] Tampilan toast terbaca kontras di Light Mode dan Dark Mode.
