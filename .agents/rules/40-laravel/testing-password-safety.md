---
name: testing-password-safety
description: "Aturan ketat larangan mengubah, menimpa, atau mereset password akun pengguna/admin di database saat melakukan testing atau menulis test cases."
---

# Testing Password & Account Credential Protection Standard

Aturan ini bersifat **WAJIB (MANDATORY)** untuk seluruh pengujian otomatis (Unit, Feature, Integration) dan penulisan test cases di aplikasi.

---

## 1. Aturan Inti: Dilarang Mengubah Password Akun Database
1. **Dilarang Keras Update / Reset Password Akun Eksisting**:
   - Dilarang keras menjalankan instruksi atau query seperti `User::where(...)->update(['password' => ...])` terhadap akun yang telah tersimpan di database lokal atau staging saat melakukan pengujian.
   - Dilarang keras mereset password akun admin, camat, lurah, verifikator, maupun warga eksisting demi kebutuhan testing.
2. **Wajib Menggunakan Akun Dummy Terisolasi**:
   - Setiap pengujian yang membutuhkan autentikasi pengguna (`$this->actingAs($user)`) WAJIB meng-generate akun baru khusus pengujian via Factory:
     ```php
     $user = User::factory()->create([
         'name' => 'Warga Test Dummy',
         'email' => 'test.citizen.'.uniqid().'@example.com',
         'nik' => '147101'.str_pad((string) rand(100000, 999999), 6, '0', STR_PAD_LEFT).'0001',
     ]);
     $user->assignRole('applicant');
     ```
3. **Wajib Isolasi Transaksi Database**:
   - Setiap test class yang menyentuh database WAJIB menggunakan trait `DatabaseTransactions`:
     ```php
     use Illuminate\Foundation\Testing\DatabaseTransactions;
     ```
   - Trait ini menjamin seluruh mutasi data dummy di-rollback seketika setelah test selesai, menjaga integritas data dan kredensial database tetap 100% utuh.
4. **Pengujian Alur Auth / Ubah Password**:
   - Jika menguji alur otentikasi login, perubahan kata sandi, atau reset password, alur tersebut hanya boleh diuji terhadap instance user dummy temporer yang baru dibuat di test tersebut, bukan akun riil.

