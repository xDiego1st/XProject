# Livewire Loading States & Target Specificity Rule (Anti-Premature Loading & Mandatory Feedback)

## Scope & Target
- **Scope**: Semua template Blade, komponen Livewire publik dan admin, tombol aksi formulir, wizard stepper, modal submit, dan komponen interaktif ber-state loading.
- **Affected Files**: `resources/views/**/*.blade.php`, `app/Livewire/**/*.php`

---

## 1. Akar Masalah (Root Cause of Premature Loading Display)

1. **Konflik Utility Class Bootstrap `!important`**:
   Class utilitas display Bootstrap (`.d-flex`, `.d-inline-flex`, `.d-block`, `.d-inline-block`) didefinisikan dengan aturan `!important`, misalnya:
   ```css
   .d-inline-flex { display: inline-flex !important; }
   .d-flex { display: flex !important; }
   ```
   Secara default, Livewire menyembunyikan elemen idle dengan CSS:
   ```css
   [wire\:loading] { display: none; }
   ```
   Karena CSS Livewire tidak memiliki `!important`, kelas `.d-inline-flex` atau `.d-flex` yang dipasang langsung pada `<span wire:loading>` **MEMAKSA** elemen tersebut tetap berstatus `display: inline-flex !important` sejak awal parsing DOM, sehingga spinner dan teks seperti *"Memproses..."* atau *"Mengirim..."* tampil di layar **sebelum pengguna pernah menekan tombol**.

2. **Hilangnya Batasan `wire:target`**:
   Jika `wire:loading` atau `wire:loading.remove` digunakan tanpa atribut `wire:target`, Livewire akan mengaktifkan state loading pada tombol tersebut setiap kali terjadi request jaringan Livewire apapun di halaman (misalnya perubahan dropdown `wire:model.live="kecamatanId"`, input debounced search, polling, dsb.), sehingga tombol berubah menjadi loading tanpa pernah diklik oleh pengguna.

---

## 2. Aturan Wajib (Mandatory Protocols)

### 🚨 Aturan Utama AI Agent (Mandatory Rules):
1. **Wajib Loading Feedback pada SETIAP Tombol Aksi**:
   Setiap tombol aksi (`type="submit"`, `wire:click`, trigger form) **WAJIB** memiliki state loading (`wire:loading`, `wire:loading.remove`, `wire:loading.attr="disabled"`) dengan indikator spinner atau teks proses agar jelas bagi pengguna bahwa tombol telah diklik.
2. **Client-Side Modal Opening (Dilarang Roundtrip Hanya untuk Buka Modal Form/Detail)**:
   Setiap tombol pemicu modal formulir/detail yang tidak membutuhkan komputasi server sebelum dibuka **WAJIB** dibuka langsung di sisi klien (*Client-Side*) menggunakan atribut Bootstrap `data-bs-toggle="modal" data-bs-target="#<idModal>"` atau event Alpine.js. DILARANG KERAS memicu pembukaan modal via server roundtrip `wire:click="openModal"` yang menyebabkan keterlambatan (lag) munculnya modal. Modal ditutup setelah aksi selesai dengan dispatch event dari backend (misal `$this->dispatch('close-modal')`). *(Catatan: Untuk **dialog konfirmasi** tanpa form input tambahan, WAJIB gunakan **SweetAlert2** sesuai `.agents/rules/30-components/sweetalert-dialogs.md`, bukan modal Bootstrap Yes/No).*

### ❌ Dilarang Keras:
1. **DILARANG** menaruh `.d-flex`, `.d-inline-flex`, `.d-block`, `.d-inline-block` langsung pada elemen yang memiliki atribut `wire:loading` atau `wire:loading.remove`.
2. **DILARANG** menggunakan `wire:loading`, `wire:loading.remove`, atau `wire:loading.attr="disabled"` secara generik tanpa mendefinisikan atribut `wire:target="<method>"`.
3. **DILARANG** membiarkan tombol aksi tanpa feedback loading saat request sedang berlangsung.

### ✅ Pola Yang Wajib Digunakan:
1. Letakkan flex container pada tombol pembungkus luar (misalnya `.bk-btn-primary`, `.btn`, dll.).
2. Pada elemen `<span wire:loading>`, sertakan `style="display: none;"` sebagai pengaman awal sebelum JavaScript Livewire selesai menghidrasi DOM.
3. Selalu sebutkan method target secara spesifik pada `wire:target` di semua elemen yang terkait:

```html
<!-- CONTOH BENAR (GOLD STANDARD TOMBOL AKSI) -->
<button type="submit" 
    wire:loading.attr="disabled"
    wire:target="updateSettings"
    class="btn btn-primary d-inline-flex align-items-center gap-1.5">
    
    {{-- Teks/Icon Normal (Hilang saat loading) --}}
    <span wire:loading.remove wire:target="updateSettings">
        <em class="icon ni ni-save me-1"></em>
        <span>Simpan Perubahan</span>
    </span>

    {{-- Indikator Loading (Hanya muncul saat updateSettings diproses) --}}
    <span wire:loading wire:target="updateSettings" style="display: none;">
        <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
        <span>Menyimpan...</span>
    </span>
</button>
```

```html
<!-- CONTOH BENAR (GOLD STANDARD MODAL FORM PEMICU CLIENT-SIDE) -->
<!-- Tombol pemicu: langsung client-side, 0 latency (catatan: konfirmasi sederhana wajib pakai SweetAlert2) -->
<button type="button" 
    class="btn btn-primary d-inline-flex align-items-center gap-2"
    data-bs-toggle="modal" 
    data-bs-target="#modalFormAction">
    <em class="icon ni ni-plus-circle"></em>
    <span>Tambah Data</span>
</button>

<!-- Modal: Elemen permanen di DOM dengan wire:ignore.self -->
<div class="modal fade" id="modalFormAction" tabindex="-1" aria-hidden="true" wire:ignore.self>
    ...
</div>
```

---

## 3. Checklist Verifikasi Developer & AI Agent
Sebelum memfinalisasi perubahan pada tombol atau halaman yang menggunakan Livewire:
- [ ] Apakah tombol aksi sudah memiliki `wire:loading.attr="disabled"` dan `wire:target="..."`?
- [ ] Apakah tombol aksi memiliki indikator spinner/teks loading yang jelas saat diproses?
- [ ] Apakah ada `.d-inline-flex` atau `.d-flex` yang menempel langsung pada elemen `wire:loading`? *(Jika ya, hapus segera).*
- [ ] Apakah atribut `wire:target` sudah ada dan cocok persis dengan `wire:click` atau method submit-nya?
- [ ] Apakah elemen `wire:loading` memiliki fallback inline style `style="display: none;"`?
- [ ] Apakah modal form/detail dibuka secara client-side (`data-bs-toggle="modal"`) tanpa roundtrip server lag, dan apakah konfirmasi tindakan memakai SweetAlert2 (`sweetalert-dialogs.md`)?

