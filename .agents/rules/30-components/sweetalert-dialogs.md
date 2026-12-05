# SweetAlert Confirmations & Dialog Standards

## Scope & Target
- **Scope**: All user-confirmation flows, delete dialogs, bulk action triggers, status change approvals, and dismissal alerts across SELARAS.

---

## 1. Strict Ban on Native Browser Confirmations

- ❌ **DILARANG KERAS**: Menggunakan `window.confirm()` atau atribut Livewire `wire:confirm="Yakin ingin menghapus?"`.
- ✅ **WAJIB**: Menggunakan **SweetAlert2 (`Swal.fire`)** untuk seluruh dialog konfirmasi.

---

## 2. Pola Implementasi Baku

### A. Livewire Event Dispatch
Dari controller/komponen Livewire:
```php
$this->dispatch('swal:confirm', [
    'title' => 'Hapus Armada?',
    'text' => 'Data armada yang dihapus akan dipindahkan ke tempat sampah.',
    'icon' => 'warning',
    'confirmButtonText' => 'Ya, Hapus',
    'cancelButtonText' => 'Batal',
    'action' => 'deleteConfirmed',
    'id' => $armadaId,
]);
```

### B. Alpine.js Client-Side Trigger
```html
<button type="button" class="btn btn-sm btn-outline-danger"
    @click="
        Swal.fire({
            title: 'Hapus Data?',
            text: 'Tindakan ini tidak dapat dibatalkan.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#e11d48',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal',
            customClass: {
                popup: 'rounded-4 shadow-lg border-0',
                confirmButton: 'btn btn-danger rounded-pill px-4',
                cancelButton: 'btn btn-light rounded-pill px-4'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                $wire.call('destroy', {{ $item->id }});
            }
        })
    ">
    <em class="icon ni ni-trash"></em>
</button>
```

---

## 3. Z-Index Compatibility in Modals

Jika SweetAlert dipanggil dari dalam Modal yang sedang terbuka:
- SweetAlert otomatis memiliki `z-index: 1070` (di atas modal `z-index: 1050`).
- Saat dialog SweetAlert ditutup atau dibatalkan, jangan biarkan body scroll terkunci terbuka jika modal primer masih aktif.
