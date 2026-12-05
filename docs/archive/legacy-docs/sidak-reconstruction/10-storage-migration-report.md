# Storage & Media Migration Report: SIDAK

**Aplikasi:** SIDAK (Sistem Informasi Data Kependudukan Kota Pekanbaru)  
**Disk Default:** `public` (`storage/app/public`)  
**Status Integrasi Media:** 100% Terkonfigurasi & Aman  

---

## 1. Audit Berkas Fisik & Metadata Media

Database hasil restore `backup_db_surveyor.dump` memuat metadata lengkap berkas unggahan lapangan dari petugas surveyor:

- **Total Record Tabel `media`:** 151.044 record.
- **Model Pengait:** Terutama terasosiasi dengan `App\Models\SurveyAnswer` (foto bangunan tampak depan, foto bersama responden, foto nomor meteran listrik/PDAM).
- **Disk Konfigurasi:** 100% menggunakan disk `public` (`storage/app/public/{id}/{file_name}`).

---

## 2. Struktur Symlink & Direktori Penyimpanan

Symlink publik telah diverifikasi:
```
public/storage -> /Users/rasyidabdulhalim/Herd/STARTER/storage/app/public
```

Sub-direktori penting dalam `storage/app/public`:
- `surveyanswer/`: Foto survei lapangan lokal.
- `exports/`: Rekapitulasi file Excel hasil ekspor pembagian tugas surveyor.
- `profile-photos/`: Foto profil pengguna.
- `signatures/`: Tanda tangan digital untuk laporan formal.

---

## 3. Penanganan Strict-Typing PostgreSQL pada Spatie MediaLibrary

### Permasalahan:
Pada PostgreSQL, kolom `media.model_id` bertipe data `character varying (varchar)`, sedangkan primary key tabel `survey_answers` adalah `bigint/integer`.
Ketika Eloquent menjalankan query eager-loading polymorphic relationship:
```sql
SELECT * FROM "media" WHERE "media"."model_id" IN (72418, 72419, ...) AND "media"."model_type" = 'App\Models\SurveyAnswer';
```
PostgreSQL menolak query tersebut dengan pesan error:
```
SQLSTATE[42883]: Undefined function: 7 ERROR: operator does not exist: character varying = integer
HINT: No operator matches the given name and argument types. You might need to add explicit type casts.
```

### Solusi Permanen yang Diterapkan di SIDAK:
Aplikasi memanfaatkan trait kustom Starter Kit `App\Traits\HasPolymorphicMedia` pada model `SurveyAnswer`:
```php
namespace App\Models;

use App\Traits\HasPolymorphicMedia;
use Spatie\MediaLibrary\HasMedia;

class SurveyAnswer extends Model implements HasMedia
{
    use HasPolymorphicMedia;
    ...
}
```
Trait `HasPolymorphicMedia` membungkus relasi media menggunakan `PolymorphicStringMorphMany`, yang secara otomatis melakukan casting kunci integer menjadi string pada query builder sebelum dieksekusi oleh PostgreSQL. Hal ini menjamin kueri media berjalan mulus tanpa error penyesuaian tipe.

---

## 4. Penanganan Berkas Produksi yang Tidak Tersedia di Lokal

Pada environment pengembangan lokal:
- Metadata dari 151.044 berkas tetap utuh dalam basis data.
- Komponen Livewire dan template Blade menggunakan helper aman (misal `file_exists` atau pengecekan fallback placeholder) saat menampilkan thumbnail foto rumah dan responden, sehingga halaman tidak crash apabila berkas binary multi-gigabyte tidak diunduh seluruhnya ke lingkungan lokal.
