# Multi-Tier Authorization & Geographic Scope

Dokumen ini menjelaskan struktur hak akses berjenjang (*multi-tier authorization*) dan pembatasan scope geografis (*geographic scoping*) untuk pengelolaan target tagging wilayah.

---

## 1. Matriks Kewenangan Berdasarkan Role

| Role Pengguna | Wilayah Akses | Hak Melihat RW | Hak Tambah RW | Hak Atur Target RW | Hak Lihat Histori |
|---|---|:---:|:---:|:---:|:---:|
| **SUPER-ADMIN / WALIKOTA** | Seluruh Kota Pekanbaru | Seluruh | Bebas di Kelurahan manapun | Seluruh RW | Seluruh Kota |
| **ADMIN-KECAMATAN (Camat)** | Kecamatan Terkait | Seluruh Kelurahan di Kecamatannya | Hanya di kelurahan kecamatannya | RW di kecamatannya | Wilayah Kecamatannya |
| **ADMIN-KELURAHAN (Lurah)** | Kelurahan Terkait | Hanya di kelurahannya | Hanya di kelurahannya | RW di kelurahannya | Wilayah Kelurahannya |
| **USER (Petugas Survey)** | RW Penugasan | Hanya RW Penugasannya | Tidak | Tidak (Read-Only) | Riwayat Target Sendiri |

---

## 2. Larangan Tegas (*Forbidden Boundaries*)

1. **Akun Camat (ADMIN-KECAMATAN)**:
   - Dilarang keras menambah RW pada kelurahan yang berada di kecamatan lain.
   - Dilarang keras mengubah target RW di luar batas administratif kecamatannya.
   - Livewire action dan service akan menolak request tersebut dengan status **403 Forbidden**.
2. **Akun Lurah (ADMIN-KELURAHAN)**:
   - Dilarang keras mengelola RW di luar kelurahannya.
   - Dilarang keras mengubah relasi kecamatan induk.
   - Dropdown pilihan kelurahan dikunci hanya untuk kelurahannya sendiri.
3. **Petugas Survey (USER)**:
   - Petugas berstatus murni penerima penugasan (*read-only beneficiary*).
   - Menu **Data Master → Wilayah** tidak dapat diakses oleh role USER.
   - Petugas hanya dapat memantau capaian target melalui Dashboard dan Rekap Harian.

---

## 3. Implementasi Kebijakan Otorisasi (`RegionalRwPolicy`)

Penegakan hak akses TIDAK hanya mengandalkan penyembunyian tombol di Blade (*security by obscurity*), melainkan ditegakkan secara absolut di server layer melalui `app/Policies/RegionalRwPolicy.php`:

```php
// create method checking geographic scope
public function create(User $user, ?int $kelurahanId = null): bool
{
    if ($user->hasAnyRole(['SUPER-ADMIN', 'ADMINISTRATOR', 'ADMIN', 'WALIKOTA'])) {
        return true;
    }

    if (! $kelurahanId) {
        return $user->hasAnyRole(['ADMIN-KECAMATAN', 'ADMIN-KELURAHAN']);
    }

    $kelurahan = Kelurahan::find($kelurahanId);
    if (! $kelurahan) {
        return false;
    }

    if ($user->hasRole('ADMIN-KECAMATAN')) {
        return (int) $user->kecamatan_id === (int) $kelurahan->kecamatan_id;
    }

    if ($user->hasRole('ADMIN-KELURAHAN')) {
        return (int) $user->kelurahan_id === (int) $kelurahan->id;
    }

    return false;
}

// updateTarget checking geographic scope
public function updateTarget(User $user, RegionalRw $rw): bool
{
    if ($user->hasAnyRole(['SUPER-ADMIN', 'ADMINISTRATOR', 'ADMIN', 'WALIKOTA'])) {
        return true;
    }

    if ($user->hasRole('ADMIN-KECAMATAN')) {
        return (int) $user->kecamatan_id === (int) $rw->kecamatan_id;
    }

    if ($user->hasRole('ADMIN-KELURAHAN')) {
        return (int) $user->kelurahan_id === (int) $rw->kelurahan_id;
    }

    return false;
}
```

Setiap pemanggilan aksi di komponen Livewire `MasterWilayahIndex` memanggil:
```php
Gate::authorize('create', [RegionalRw::class, (int) $this->create_kelurahan_id]);
Gate::authorize('updateTarget', $rw);
```
Sehingga manipulasi parameter ID via network request langsung ditolak dengan `403 Forbidden`.
