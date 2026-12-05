# Modul IAM Center (Identity & Access Management)

**IAM Center** adalah pusat tata kelola identitas dan otorisasi terpadu di dalam **ProjectStarter**. Modul ini dirancang khusus untuk administrator sistem tingkat tinggi (`SUPER-ADMIN`) guna mengontrol hak akses, izin fungsional, dan sakelar fitur secara real-time.

---

## Fitur Utama IAM Center

### 1. Live IAM Matrix (Pusat Akses & Matrix Perizinan)
- Matriks checklist izin visual yang memetakan seluruh permission sistem terhadap role yang ada.
- Perubahan izin disimpan secara reaktif menggunakan Livewire dengan konfirmasi SweetAlert dan notifikasi ToastMagic.
- Dukungan filter per grup modul (misal: `users`, `system`, `forms`, `audit`).

### 2. Access Simulator & Permission Debugger
- Alat evaluasi (*debugger*) untuk mensimulasikan apakah seorang pengguna tertentu memiliki izin untuk melakukan tindakan (*action*) spesifik pada sumber daya tertentu.
- Menampilkan jejak evaluasi lengkap (*trace steps*):
  1. *Check Super Admin Bypass* (Evaluasi `Gate::before`).
  2. *Check Explicit Deny Override* (Pengecualian spesifik pengguna).
  3. *Check Explicit Allow Override*.
  4. *Check Direct Permissions*.
  5. *Check Role Permissions Hierarchy*.

### 3. Dynamic Feature Flags & Runtime Toggles
- Mengaktifkan atau menonaktifkan fitur tertentu secara instan tanpa perlu melakukan deployment ulang kode (*zero-downtime toggling*).
- Mendukung strategi peluncuran bertahap (*canary release*) dan pengecualian per peran.

### 4. Per-User Permission Overrides
- Memungkinkan pemberian hak akses khusus (*Allow Override*) atau pencabutan hak akses (*Deny Override*) pada pengguna tertentu tanpa harus mengubah konfigurasi role global.

---

## Contoh Kode Evaluasi Akses di Controller / Blade

```php
// Menggunakan Gate standar Laravel
if (Gate::allows('users.create')) {
    // Pengguna diizinkan membuat user baru
}

// Menggunakan Blade Directive
@can('system.backup.view')
    <a href="{{ route('admin.system.backup.index') }}">Pusat Cadangan Sistem</a>
@endcan
```

