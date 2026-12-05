# Survey Lifecycle & Event Triggers

## 1. Peta Transisi Status & Domain Events

Seluruh operasi perubahan status survei kini diwajibkan melewati `SurveyLifecycleService`.

| Status Code | Status Key | Aksi | Actor Berwenang | Domain Event | Trigger Notifikasi Transaksional |
|---|---|---|---|---|---|
| **1** | `diajukan` | Submit Survei Baru | Surveyor (`USER`) | `SurveySubmittedToKelurahan` | `survey_masuk_kelurahan` → Admin Kelurahan |
| **2** | `verifikasi_kelurahan` | Verifikasi Kelurahan | `ADMIN-KELURAHAN` | `SurveyForwardedToKecamatan` | `survey_masuk_kecamatan` → Admin Kecamatan |
| **3** | `verifikasi_kecamatan` | Verifikasi Lengkap | `ADMIN-KECAMATAN`, `SUPER-ADMIN` | `SurveyVerifiedComplete` | `survey_terverifikasi_lengkap` → Surveyor Pembuat Data |
| **1/2/3** | `is_rejected = true` | Penolakan Survei | Seluruh Level Verifikator | `SurveyRejected` | `survey_ditolak_petugas` → Surveyor Pembuat Data |
| **1** | `diajukan` (reset) | Revisi & Ajukan Ulang | Surveyor (`USER`) | `resubmitAfterRevision()` | Menghapus status tolak dan mengembalikan ke antrean kelurahan |

---

## 2. Penyeragaman Entry Points

Semua jalur penolakan dan verifikasi berikut telah dihubungkan langsung ke `SurveyLifecycleService`:

1. **API Endpoints (`SurveyController`)**:
   - `PATCH /api/survey/v1/update-status/{id}`: Memanggil `$lifecycle->reject()`, `$lifecycle->reset()`, atau `$lifecycle->verifyByRole()`.
   - `PUT /api/survey/v1/answers/{id}`: Saat data yang ditolak diedit oleh surveyor, memanggil `$lifecycle->resubmitAfterRevision()`.
2. **Detail Blok Persil (`PageDetailBlokSurvey`)**:
   - Aksi Verifikasi / Tolak pada tombol verifikator memanggil `$lifecycle->verifyByRole()` dan `$lifecycle->reject()`.
   - `autoResetPenolakan()` memanggil `$lifecycle->resubmitAfterRevision()` saat ada modifikasi data/foto/lokasi.
3. **Formulir Survei (`PageFormSurveyAnswer`)**:
   - Saat perbaikan survei tersimpan, status penolakan dibersihkan secara formal via `$lifecycle->resubmitAfterRevision()`.
4. **Tabel & Peta Warga (`TableMapWargaList`)**:
   - Aksi massal tolak (*bulk reject*) dan reset (*bulk reset*) mengeksekusi lifecycle per baris secara konsisten.
5. **Model FormAnswer (`bulkActionVerify`)**:
   - Aksi verifikasi massal terintegrasi dengan lifecycle service.
