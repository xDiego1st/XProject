---
name: modal-design-admin
description: "Admin modal design standard, royal blue gradient header, pill buttons, and explicit exemption for dinamis-form modals."
---

# Admin Modal Design Standard Rule (Tema "Tambah Petugas Baru")

Aturan ini merupakan **STANDAR BAKU DESAIN & TEMA VISUAL** untuk seluruh modal form / CRUD / interaksi data tabel pada panel admin aplikasi **SELARAS Pekanbaru** (`layouts/base.blade.php`).

Seluruh agent AI atau developer yang membuat, memodifikasi, atau memodernisasi modal dialog WAJIB mengadopsi standar visual dari modul **Tambah Petugas Baru** (`resources/views/livewire/lltt/crew/crew-index.blade.php`).

---

## ⚠️ PENGECUALIAN MUTLAK (STRICT EXCEPTION)

> [!IMPORTANT]
> **Modal dari `dinamis-form` DIKECUALIKAN!**
> Seluruh modal yang dibuat oleh, terintegrasi dengan, atau bersumber dari komponen arsitektur **`dinamis-form`** (`resources/views/components/custom/forms/dinamis-form.blade.php`, builder skema dinamis di `resources/views/livewire/system/dinamis-form/*`, serta form preview dinamis) **TIDAK BOLEH** dipaksakan mengikuti aturan ini. Hal ini karena modul `dinamis-form` memiliki hierarki DOM dinamis, parser skema JSON, dan controller AlpineJS mandiri (`dinamis-form-alpine-v2.js`) yang sangat sensitif terhadap mutasi layout.

---

## 1. Anatomi & Spesifikasi Komponen Modal

Setiap modal dialog wajib memiliki struktur 3 bagian: **Colorful Gradient Header**, **Structured Body with Icons & Hints**, dan **Pill Button Footer**.

```
┌─────────────────────────────────────────────────────────────┐
│ GRADIENT HEADER (#1e3a8a -> #2563eb -> #0284c7)             │
│ [Glass Icon 46px]  Judul Modal (Bolder White)        [✕ 32px]│
│                    Sub-deskripsi (White-50, 11.5px)         │
├─────────────────────────────────────────────────────────────┤
│ MODAL BODY (px-4 py-4)                                      │
│  - Optional: Visual Preview / Context Banner (Rounded-4)    │
│  - Form Groups:                                             │
│    • Label (fw-bold text-dark mb-1) + Tanda Wajib (*)       │
│    • .form-control-wrap with .form-icon-left (Warna Tematik)│
│    • .form-control.rounded-3.ps-5                           │
│    • Helper Hint Teks (10.5px text-muted) di bawah input    │
│  - Status / Switch Card: Rounded-3 dengan dot status        │
├─────────────────────────────────────────────────────────────┤
│ MODAL FOOTER (py-3 px-4 border-top, justify-content-end)    │
│                                  [Batal Pill] [Simpan Pill] │
└─────────────────────────────────────────────────────────────┘
```

---

## 2. Implementasi Header (Royal Blue Gradient)

Header menggunakan gradien royal blue yang elegan, ikon avatar kaca transparan (*glassmorphism*), dan tombol tutup bundar:

```blade
<div class="modal-header border-0 px-4 py-3"
    style="background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 50%, #0284c7 100%);">
    <div class="d-flex align-items-center gap-3">
        <!-- Glassmorphism Icon Avatar -->
        <div class="user-avatar user-avatar-md rounded-circle shadow-sm"
            style="width: 46px; height: 46px; background: rgba(255, 255, 255, 0.2); backdrop-filter: blur(8px); color: #ffffff; font-size: 20px;">
            <em class="icon ni ni-{{ $editId ? 'check-circle' : 'plus-circle' }}"></em>
        </div>
        <div>
            <h5 class="modal-title fw-bolder text-white mb-0 fs-5">
                {{ $editId ? 'Ubah Data ...' : 'Tambah ... Baru' }}
            </h5>
            <span class="text-white-50 small" style="font-size: 11.5px;">
                Tulis deskripsi tujuan modal atau petunjuk singkat entri berkas di sini.
            </span>
        </div>
    </div>
    <!-- Circular Glass Close Button (Client-Side 0ms Dismiss — NEVER wire:click="closeModal") -->
    <button type="button" class="close btn btn-sm btn-icon rounded-circle text-white border-0"
        data-bs-dismiss="modal" aria-label="Tutup"
        style="background: rgba(255, 255, 255, 0.15); width: 32px; height: 32px;">
        <em class="icon ni ni-cross"></em>
    </button>
</div>
```

---

## 3. Implementasi Form Body & Input Fields

Setiap input wajib memiliki pembungkus ikon di sisi kiri (`.form-icon-left`) dan keterangan pemandu di bawah input:

### A. Pola Input Standar dengan Ikon
```blade
<div class="col-12 col-md-6">
    <label class="form-label fw-bold text-dark mb-1" for="fieldName">
        Nama Field <span class="text-danger">*</span>
    </label>
    <div class="form-control-wrap">
        <div class="form-icon form-icon-left text-primary">
            <em class="icon ni ni-user"></em>
        </div>
        <input type="text" wire:model="fieldName"
            class="form-control rounded-3 ps-5 @error('fieldName') is-invalid @enderror"
            id="fieldName" placeholder="Contoh pengisian...">
        @error('fieldName')
            <span class="invalid-feedback">{{ $message }}</span>
        @enderror
    </div>
    <span class="text-muted small" style="font-size: 10.5px;">Keterangan bantuan atau petunjuk format input.</span>
</div>
```

### B. Palet Warna Ikon Input yang Dianjurkan
- Identitas / Kode / User: `text-primary` (`ni-user`, `ni-id-card`, `ni-ticket`)
- WhatsApp / Kontak HP: `text-success` (`ni-whatsapp`, `ni-call`)
- Lokasi / Alamat / Maps: `text-danger` (`ni-map-pin`, `ni-navigate`)
- Kategori / Jenis / Status: `text-info` atau `text-warning` (`ni-layers`, `ni-calendar`)
- Koordinat / GPS: `text-azure` (`ni-crosshair`)

### C. Pola Kotak Switch Status Aktif (Dual-Theme Safe — Zero Inline Light Background)
```blade
<div class="col-12 pt-1">
    {{-- Gunakan class semantik Dual-Theme (didefinisikan di resources/css/ dengan 5 Quad-Ancestor Dark Mode, BUKAN style="background: #f8fafc") --}}
    <div class="card rounded-3 p-3 shadow-none border modal-status-switch-card">
        <div class="d-flex align-items-center justify-content-between">
            <div>
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="dot dot-{{ $is_active ? 'success' : 'danger' }}"></span>
                    <span class="fw-bold text-dark fs-13px">Status Keaktifan</span>
                    <span class="badge {{ $is_active ? 'bg-success-dim text-success' : 'bg-danger-dim text-danger' }} rounded-pill px-2 py-0" style="font-size: 10.5px;">
                        {{ $is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>
                <span class="text-muted small" style="font-size: 11px;">
                    Penjelasan konsekuensi status aktif/nonaktif pada sistem operasional.
                </span>
            </div>
            <div class="custom-control custom-switch custom-control-lg">
                <input type="checkbox" class="custom-control-input" id="isActiveSwitch" wire:model="is_active">
                <label class="custom-control-label" for="isActiveSwitch"></label>
            </div>
        </div>
    </div>
</div>
```

---

## 4. Implementasi Footer (Pill Buttons)

Tombol di bagian bawah modal dibuat dengan sudut membulat penuh (*pill*), kontras yang jelas, serta status indikator *loading*:

```blade
<div class="col-12 text-end pt-3 border-top d-flex align-items-center justify-content-end gap-2">
    <!-- Tombol Batal (Client-Side 0ms Dismiss; server hanya dispatch close-modal saat submit sukses) -->
    <button type="button" class="btn btn-outline-secondary rounded-pill px-4 shadow-none"
        data-bs-dismiss="modal">
        Batal
    </button>
    <!-- Tombol Simpan Bergradien -->
    <button type="submit"
        class="btn btn-primary rounded-pill px-4 py-2 fw-bold shadow-sm d-inline-flex align-items-center gap-2"
        style="background: linear-gradient(135deg, #1e40af 0%, #2563eb 100%); border: none;"
        wire:loading.attr="disabled"
        wire:target="save">
        <span wire:loading.remove wire:target="save">
            <em class="icon ni ni-save me-1"></em>Simpan Data
        </span>
        <span wire:loading wire:target="save" style="display: none;">
            <em class="spinner-border spinner-border-sm me-1"></em>Menyimpan...
        </span>
    </button>
</div>
```

---

## 5. Kompatibilitas Dark Mode

Pastikan modal mendukung dark mode (`body.dark-mode`):
1. Jangan menyematkan inline `style="background: #ffffff;"` mati pada `.modal-body` tanpa fallback CSS.
2. Form labels menggunakan `.form-label.fw-bold` yang secara otomatis terbalik warnanya menjadi putih di mode gelap.
3. Card preview atau switch card di dalam body wajib menghargai mode gelap (misal: latar gelap transparan di mode gelap).
