# SELARAS — Reusable Client-Side Modal System

Sistem modal terstandarisasi, reusable, dinamis, dan responsif untuk seluruh aplikasi SELARAS Pekanbaru.
Dibangun menggunakan pendekatan **Client-Side Rendering** dengan **Alpine.js** sebagai pengelola visual state (0 request) dan **Livewire 4** sebagai pengelola business logic & validasi data.

---

## 1. Lokasi Berkas Komponen

| File / Komponen | Fungsi |
|---|---|
| [`resources/js/ui/modal.js`](file:///resources/js/ui/modal.js) | Alpine controller `selarasModal` & global helpers `window.openModal` / `window.closeModal`. |
| [`resources/views/components/ui/modal.blade.php`](file:///resources/views/components/ui/modal.blade.php) | Shell modal utama `<x-ui.modal>`. |
| [`resources/views/components/ui/modal/header.blade.php`](file:///resources/views/components/ui/modal/header.blade.php) | Subkomponen header `<x-ui.modal.header>`. |
| [`resources/views/components/ui/modal/body.blade.php`](file:///resources/views/components/ui/modal/body.blade.php) | Subkomponen body `<x-ui.modal.body>`. |
| [`resources/views/components/ui/modal/footer.blade.php`](file:///resources/views/components/ui/modal/footer.blade.php) | Subkomponen footer terstandarisasi `<x-ui.modal.footer>`. |
| [`resources/views/components/ui/modal/confirm.blade.php`](file:///resources/views/components/ui/modal/confirm.blade.php) | Modal dialog konfirmasi `<x-ui.modal.confirm>`. |

---

## 2. Cara Penggunaan Dasar

### A. Membuka & Menutup Modal (Client-Side, 0 Latency)

```blade
<!-- Tombol Trigger (Buka Instan) -->
<button type="button" @click="$dispatch('open-modal', 'modal-sample-id')">
    Buka Modal
</button>

<!-- Komponen Modal -->
<x-ui.modal id="modal-sample-id" title="Judul Modal" size="lg">
    <p>Konten modal di sini...</p>

    <x-slot:footer>
        <button type="button" class="btn btn-light" @click="$dispatch('close-modal', 'modal-sample-id')">
            Batal
        </button>
    </x-slot:footer>
</x-ui.modal>
```

### B. Form Modal Terhubung Livewire

```blade
<x-ui.modal id="modal-petugas" size="lg" title="Tambah Petugas Baru">
    <form wire:submit.prevent="save">
        <div class="row g-3">
            <div class="col-12 col-md-6">
                <label class="form-label fw-bold">Nama Petugas <span class="text-danger">*</span></label>
                <input type="text" class="form-control @error('name') is-invalid @enderror" wire:model="name">
                @error('name') <span class="invalid-feedback">{{ $message }}</span> @enderror
            </div>
        </div>

        <x-ui.modal.footer
            close-modal-id="modal-petugas"
            cancel-text="Batal"
            submit-text="Simpan Petugas"
            submit-target="save"
            processing-text="Menyimpan..."
        />
    </form>
</x-ui.modal>
```

Di PHP Livewire Component:
```php
public function save(): void
{
    $this->validate();

    // Simpan ke database...

    // Tutup modal secara otomatis hanya setelah berhasil
    $this->dispatch('close-modal', 'modal-petugas');
    $this->alertMessage('success', 'Berhasil', 'Data petugas berhasil disimpan.');
}
```

### C. Confirmation Modal

```blade
<x-ui.modal.confirm
    id="modal-confirm-delete"
    title="Hapus Data Petugas?"
    message="Petugas ini akan dipindahkan ke folder sampah. Lanjutkan?"
    confirm-text="Ya, Hapus Data"
    confirm-action="deleteConfirmed"
    variant="danger"
/>
```

---

## 3. Ukuran Modal yang Didukung

- `sm`: max-width 380px (cocok untuk prompt konfirmasi ringkas).
- `md`: max-width 500px (cocok untuk konfirmasi status, dialog mutasi).
- `lg`: max-width 720px (default — standar 2 kolom form).
- `xl`: max-width 860px (standar modal kompleks multi-tab seperti Truk Armada).
- `2xl`: max-width 1024px (tabel perbandingan, pratinjau dokumen).
- `full`: lebar penuh layar.
- Custom `maxWidth`: dapat diisi string sembarang seperti `:maxWidth="'800px'"`.

---

## 4. Aksesibilitas (a11y) & Performa

- **Escape Key**: Menutup modal secara instan (kecuali `persistent=true`).
- **Backdrop Click**: Menutup modal secara instan (kecuali `persistent=true`).
- **Focus Trap**: Navigasi keyboard `Tab` dan `Shift + Tab` terkunci di dalam dialog.
- **Initial Focus**: Memfokuskan input pertama atau elemen `[autofocus]`.
- **Focus Restore**: Mengembalikan fokus ke tombol trigger saat modal ditutup.
- **Scroll Lock**: Mencegah scrolling halaman latar (`body.modal-open`).

