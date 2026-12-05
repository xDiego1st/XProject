# Testing Plan & Quality Assurance Results

Dokumen ini mendokumentasikan suite pengujian otomatis, kepatuhan terhadap aturan keamanan data (khususnya perlindungan password akun pengguna), dan hasil eksekusi uji fitur.

---

## 1. Prinsip Keamanan & Integritas Pengujian

Sesuai aturan baku SIDAK:
- **Strict Testing Password & Account Protection**: DILARANG KERAS mengubah, menimpa, atau mereset password pengguna atau admin di basis data dalam pengujian atau seeders.
- **DatabaseTransactions Isolation**: Seluruh pengujian wajib menggunakan trait `Illuminate\Foundation\Testing\DatabaseTransactions` agar setiap perubahan data dummy selama pengujian di-rollback secara sempurna dan tidak meninggalkan jejak atau mengotori basis data operasional.
- **Pemanfaatan Factory Terisolasi**: Pengguna uji coba dibuat via `User::factory()->create()` dengan username dan email acak ber-prefix unik (`uniqid()`).

---

## 2. Cakupan Test Suite (`tests/Feature/RegionalTaggingTargetTest.php`)

Test suite mencakup 12 unit skenario yang menguji seluruh alur kerja kritis:

| No | Nama Pengujian | Deskripsi & Verifikasi | Status |
|:---:|---|---|:---:|
| 1 | `test_rw_normalization_formats_various_inputs_consistently` | Memverifikasi normalisasi 3-digit dari input `'8'`, `'08'`, `'008'`, `'RW 008'`, `'RW.012'`. | **PASSED** |
| 2 | `test_super_admin_can_add_rw_in_any_kelurahan` | Memverifikasi SUPER-ADMIN bebas menambahkan RW baru di kelurahan mana pun. | **PASSED** |
| 3 | `test_camat_can_only_add_rw_in_own_kecamatan` | Memverifikasi Camat berhasil menambah RW di kecamatannya dan diblokir (403 Forbidden) saat mencoba di kecamatan lain. | **PASSED** |
| 4 | `test_lurah_can_only_add_rw_in_own_kelurahan` | Memverifikasi Lurah berhasil menambah RW di kelurahannya dan diblokir (403 Forbidden) saat mencoba di kelurahan lain. | **PASSED** |
| 5 | `test_duplicate_rw_in_same_kelurahan_is_rejected` | Memverifikasi penolakan duplikasi RW pada kelurahan yang sama. | **PASSED** |
| 6 | `test_rw_can_exist_and_have_target_without_survey_data` | Memverifikasi RW baru dapat didaftarkan dan diberi target harian tanpa bergantung pada keberadaan data survey. | **PASSED** |
| 7 | `test_target_update_creates_history_snapshot_with_effective_dating` | Memverifikasi snapshot Effective Dating: laporan masa lalu tetap membaca target lama, sedangkan masa efektif baru membaca target baru. | **PASSED** |
| 8 | `test_negative_target_is_rejected` | Memverifikasi penolakan nilai target negatif dengan melempar `InvalidArgumentException`. | **PASSED** |
| 9 | `test_working_calendar_marks_weekends_as_non_working_days` | Memverifikasi hari Sabtu dan Minggu terdeteksi sebagai non-working days dan penghitungan hari kerja efektif akurat. | **PASSED** |
| 10 | `test_surveyor_gets_dynamic_rw_target_from_assigned_rw` | Memverifikasi surveyor menerima target harian dinamis sesuai RW penugasannya (bukan statis 10). | **PASSED** |
| 11 | `test_rekap_harian_drilldown_modal_loads_surveyor_target_data` | Memverifikasi modal drilldown Rekap Harian berhasil dipanggil via event Livewire. | **PASSED** |
| 12 | `test_rekap_harian_export_maps_user_target_dynamically` | Memverifikasi baris ekspor Excel memetakan target dinamis dan label RW yang benar. | **PASSED** |

---

## 3. Hasil Eksekusi Uji Coba

Perintah eksekusi:
```bash
php artisan test --filter=RegionalTaggingTargetTest
```

Keluaran terminal:
```text
   PASS  Tests\Feature\RegionalTaggingTargetTest
  ✓ rw normalization formats various inputs consistently                 0.21s  
  ✓ super admin can add rw in any kelurahan                              0.35s  
  ✓ camat can only add rw in own kecamatan                               0.48s  
  ✓ lurah can only add rw in own kelurahan                               0.29s  
  ✓ duplicate rw in same kelurahan is rejected                           0.21s  
  ✓ rw can exist and have target without survey data                     0.06s  
  ✓ target update creates history snapshot with effective dating         0.07s  
  ✓ negative target is rejected                                          0.06s  
  ✓ working calendar marks weekends as non working days                  0.06s  
  ✓ surveyor gets dynamic rw target from assigned rw                     0.06s  
  ✓ rekap harian drilldown modal loads surveyor target data              0.99s  
  ✓ rekap harian export maps user target dynamically                     0.07s  

  Tests:    12 passed (37 assertions)
  Duration: 3.04s
```

Semua 12 pengujian lulus dengan 37 asersi tanpa kegagalan atau error.
