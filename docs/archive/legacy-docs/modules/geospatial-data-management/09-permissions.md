# 09. Matriks Hak Akses & Perizinan (IAM)

## 1. Daftar Permission Granular
Modul ini mengimplementasikan hak akses terperinci:
- `map-blocks.view`: Melihat data polygon blok dan statistik overview.
- `map-blocks.import`: Melakukan proses unggah dan impor GeoJSON ke `map_blocks`.
- `map-blocks.export`: Melakukan ekspor data polygon ke GeoJSON.
- `map-blocks.update`: Memperbarui metadata polygon blok.
- `map-blocks.delete`: Menghapus polygon blok yang belum berelasi dengan pendataan.
- `map-blocks.manage-import-history`: Mengelola dan menghapus catatan riwayat impor.
- `map-blocks.rebuild-relations`: Menjalankan sinkronisasi ulang spasial titik survei terhadap polygon blok.

## 2. Pemetaan Hak Akses Role
| Role | View | Import | Export | Update | Delete | History | Rebuild |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|
| **SUPER-ADMIN** | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| **ADMINISTRATOR** | ✅ | ✅ | ✅ | ✅ | ⚠️ * | ✅ | ✅ |
| **ADMIN-KECAMATAN** | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ |
| **ADMIN-KELURAHAN** | ✅ | ❌ | ✅ | ❌ | ❌ | ❌ | ❌ |
| **USER / SURVEYOR** | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |

*\* Hanya polygon yang belum memiliki relasi pada tabel `form_answer_blocks`.*
