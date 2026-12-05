# Arsitektur Kriptografi & Layanan Data Sensitif Terpusat

Dokumen ini menetapkan rancangan kriptografi modern dan arsitektur **Centralized Sensitive Data Service** (`SensitiveDataService`) untuk seluruh komponen Laravel di proyek **SIDAK Pekanbaru**.

---

## 1. Evaluasi Kriptografi Existing (`PiiCryptoService`)

Berdasarkan inspeksi `app/Services/Population/PiiCryptoService.php`:
1. **Enkripsi Existing**: Menggunakan `Crypt::encryptString($clean)` bawaan Laravel (AES-256-CBC + HMAC-SHA-256) yang terikat langsung pada `APP_KEY`.
2. **Kelemahan Saat Ini**:
   - **Coupling ke `APP_KEY`**: Rotasi `APP_KEY` (misalnya untuk invalidasi sesi atau insiden cookie/signed URL) akan langsung menghancurkan kemampuan dekripsi seluruh data PII di `persons`, `person_identifiers`, `kks`, `building_ownerships`, dan `opd_dataset_records`.
   - **Tidak Ada Key Versioning Header**: Ciphertext Laravel (`eyJpdiI6...`) tidak menyimpan `key_id` atau `version` milik domain PII, sehingga migrasi/rotasi bertahap antar kunci tidak bisa melacak versi kunci tiap baris secara deterministik.
   - **Tidak Ada Domain Binding (AAD)**: Ciphertext `nik` bisa dipindahkan ke kolom `no_kk` dan tetap berhasil didekripsi karena tidak terikat domain konteks.
   - **Blind Index Menggunakan Fallback `APP_KEY`**: `config('population.blind_index_key')` jatuh ke `APP_KEY` jika `PII_BLIND_INDEX_KEY` tidak diatur, dan belum memisahkan namespace antara `nik` dan `no_kk`.

---

## 2. Rancangan Field-Level Authenticated Encryption (AEAD)

### 2.1 Pemilihan Algoritma
- **Algoritma Utama**: **AES-256-GCM** melalui ekstensi standar PHP OpenSSL (`openssl_encrypt` / `openssl_decrypt` dengan cipher `'aes-256-gcm'`), atau `libsodium` `sodium_crypto_aead_xchacha20poly1305_ietf_*` (keduanya teruji secara kriptografis, native di PHP 8.5 tanpa membuat cipher buatan sendiri).
- **Dipilih**: **AES-256-GCM** (256-bit key, 96-bit / 12-byte CSPRNG nonce via `random_bytes(12)`, 128-bit / 16-byte authentication tag).
- **Menjamin 3 Properti Keamanan**:
  1. **Confidentiality**: Plaintext tidak dapat dibaca tanpa DEK 256-bit.
  2. **Integrity & Authenticity**: Tag GCM 128-bit memverifikasi bahwa ciphertext, header versi, maupun AAD tidak pernah dimodifikasi.
  3. **Non-Deterministik**: Setiap pemanggilan `encrypt()` menghasilkan `random_bytes(12)` nonce yang baru, sehingga dua NIK identik menghasilkan ciphertext yang berbeda total. Ciphertext **tidak pernah** dipakai sebagai indeks pencarian.

### 2.2 Additional Authenticated Data (AAD) & Wire Format
Setiap enkripsi menyertakan AAD kanonis:
```text
aad = "sidak:v1:" || domain || ":" || key_id
```
Contoh: `sidak:v1:nik:nik_dek_v1` atau `sidak:v1:no_kk:kk_dek_v1`.  
Jika ciphertext milik `no_kk` disisipkan ke field `nik`, dekripsi pada domain `nik` otomatis **gagal verifikasi tag GCM**.

**Format Penyimpanan Ciphertext (Self-Describing Envelope):**
```text
enc:v1:<key_id>:<base64url(nonce_12B || tag_16B || ciphertext)>
```
Contoh:
```text
enc:v1:nik_v1:k7G9m2X...
```
**Dukungan Legacy Ciphertext (`v0`)**:  
`SensitiveDataService::decrypt()` otomatis mengenali prefix:
- Jika diawali `enc:v1:<key_id>:` → dekripsi menggunakan AES-256-GCM dengan kunci `<key_id>` sesuai domain.
- Jika berbentuk JSON base64 Laravel (`eyJpdiI6...`) → dekripsi melalui `Crypt::decryptString()` sebagai jalur transisi *legacy v0* untuk 173.188 baris `persons` & 52.805 baris `kks` yang sudah ada.

---

## 3. Arsitektur `SensitiveDataService` & Komponen Pendukung

Semua modul aplikasi (Controller, Command, Job, Livewire, Export, Sync Handler) dilarang melakukan enkripsi/dekripsi secara ad-hoc dan **wajib** melalui layanan terpusat di namespace `App\Services\Security\`.

```mermaid
classDiagram
    class IdentifierDomain {
        <<enumeration>>
        +Nik
        +NoKk
        +Phone
        +GenericPii
        +aadPrefix() string
        +blindIndexPrefix() string
    }

    class SensitiveDataService {
        +normalize(value, domain) string
        +validate(value, domain) ValidationResult
        +encrypt(plaintext, domain) ?string
        +decrypt(ciphertext, domain, context) ?string
        +blindIndex(plaintext, domain, version) ?string
        +allBlindIndexes(plaintext, domain) array
        +mask(plaintext, domain) ?string
        +extractMetadataFromNik(nik) array
        +needsReEncryption(ciphertext, domain) bool
    }

    class SensitiveFieldResolver {
        +protectSurveyAnswers(answers) array
        +projectAnswersForActor(answers, actor, purpose) array
        +extractIdentifiersFromAnswers(answers) array
        +protectOpdPayload(payload, schemaFields) array
        +detectSensitiveKeys(keyName, value) ?IdentifierDomain
    }

    class SensitiveIdentifierRepository {
        +findPersonByNik(nik) ?Person
        +findKkByNoKk(noKk) ?Kk
        +findKkAnggotasByNiks(niks) Collection
        +findOpdRecordsByNik(datasetId, nik) Collection
    }

    class SensitiveDataAccessPolicy {
        +canViewMasked(actor) bool
        +canDecrypt(actor, domain, purpose, recordScope) bool
        +canExportUnmasked(actor, module) bool
    }

    class SensitiveDataAuditLogger {
        +logAccess(actor, action, domain, module, recordId, purpose) void
    }

    class SensitiveDataMigrationService {
        +reEncryptRecord(ciphertext, domain) string
        +regenerateBlindIndex(ciphertext, domain) string
    }

    SensitiveDataService --> IdentifierDomain
    SensitiveFieldResolver --> SensitiveDataService
    SensitiveFieldResolver --> SensitiveDataAccessPolicy
    SensitiveIdentifierRepository --> SensitiveDataService
    SensitiveDataAccessPolicy --> SensitiveDataAuditLogger
    SensitiveDataMigrationService --> SensitiveDataService
```

### Tanggung Jawab Setiap Komponen

1. **`SensitiveDataService`** *(dan kompatibilitas `PiiCryptoService` sebagai adapter tipis agar kode eksisting tidak langsung patah)*:
   - `normalize(?string $value, IdentifierDomain $domain)`:
     - Memproses NIK dan No. KK murni sebagai **string** (tidak pernah `int` agar *leading zero* seperti `002611...` tetap utuh).
     - Menghapus whitespace Unicode non-standar (`\u00A0`, `\u202F`, `\u3000`, zero-width spaces) dan karakter pemisah jika seluruhnya digit.
   - `encrypt` / `decrypt`: AES-256-GCM + AAD + dukungan *key versioning* + pembacaan *legacy v0*.
   - `blindIndex` / `allBlindIndexes`: HMAC-SHA-256 dengan pemisahan kunci & domain (`nik` vs `no_kk`).
   - `mask`: format konsisten `1471********0001` (4 digit awal + bintang + 4 digit akhir untuk panjang >= 8; seluruhnya `*` bila < 8).
   - `extractMetadataFromNik(string $nik)`: mengekstrak tanggal lahir dan jenis kelamin **sebelum** nilai dienkripsi (menggantikan kebutuhan membaca NIK plaintext untuk kalkulasi usia/tgl lahir di kemudian hari).

2. **`SensitiveFieldResolver`**:
   - Membaca metadata dari `form_fields` (untuk `form_answers.answers`) dan `opd_dataset_fields` (`is_nik_field`, `data_type = 'nik'`, `canonical_attribute = 'canonical.nik'`) plus aturan semantik fallback (`nik`, `no_kk`, `nik_kepemilikan_bangunan`, `nik_pemilik_kendaraan`, `wp_nik`, `no_ktp`, `nomor_induk_kependudukan`, dll.).
   - Menyediakan `protectSurveyAnswers()` untuk menulis payload JSONB terenkripsi + metadata `_hash` & `_masked`, dan `projectAnswersForActor()` untuk menampilkan data sesuai hak akses.

3. **`SensitiveIdentifierRepository`**:
   - Satu-satunya gateway query pencarian berdasarkan blind index lintas tabel (`persons`, `person_identifiers`, `kk_anggotas`, `kks`, `building_ownerships`, `opd_dataset_records`, `temporary_niks`, `users`).

4. **`SensitiveDataAccessPolicy` & `SensitiveDataAuditLogger`**:
   - Menegakkan prinsip **Explicit Decryption**: Tidak ada accessor otomatis di Eloquent yang memunculkan NIK plaintext saat model diserialisasi (`toArray()`, `toJson()`, Livewire hydration, API Resource).
   - Dekripsi eksplisit hanya diizinkan pada boundary yang memiliki **otorisasi** dan **tujuan bisnis jelas** (misal: `outbound_opd_sync`, `authorized_form_edit`, `authorized_detail_view`, `authorized_export`).
   - Setiap pembacaan/ekspor PII tak tersamarkan dicatat ke tabel audit (`user_id`, `role`, `module`, `record_id`, `domain`, `purpose`, `ip_address`, `timestamp`) **tanpa pernah mencatat nilai NIK/No. KK plaintext**.

5. **`SensitiveDataMigrationService`**:
   - Mengelola *key rotation* re-enkripsi (`needsReEncryption()` -> decrypt key lama -> encrypt key aktif) dan regenerasi blind index untuk backfill.

---

## 4. Perlindungan Serialisasi Model, Exception & Debugging

Untuk mencegah kebocoran tidak disengaja di luar database:
1. **Eloquent `$hidden` Wajib** pada seluruh model sensitif:
   - `Kk`: sembunyikan `no_kk`, `no_kk_encrypted`, `no_kk_hash`.
   - `KkAnggota`: sembunyikan `nik`, `nik_encrypted`, `nik_hash`.
   - `Person`: sudah menyembunyikan `primary_nik`, `primary_nik_hash`.
   - `PersonIdentifier`: sembunyikan `identifier_value`, `identifier_hash`.
   - `BuildingOwnership`: sembunyikan `owner_nik`, `owner_nik_hash`.
   - `OpdDatasetRecord`: sembunyikan `extracted_nik`, `extracted_nik_hash`, `raw_payload`, `mapped_payload` dari serialisasi default publik.
   - `User`: sembunyikan `nik`, `nik_encrypted`, `nik_hash` dari API serialization default.
2. **Redaksi Log & Exception**:
   - Tambahkan Monolog Processor pada `config/logging.php` yang menyamarkan pola 16 digit atau field bernama `nik` / `no_kk` dari pesan exception dan context log.
   - Perbarui `App\Providers\TelescopeServiceProvider::hideRequestParameters()` untuk menyembunyikan parameter `nik`, `niks`, `no_kk`, `answers` di lingkungan non-local.
   - Tambahkan `__debugInfo()` atau custom caster pada DTO sensitif agar `dd()` / `dump()` tidak mencetak kunci kriptografi maupun plaintext massal.

---

## 5. Evaluasi Internal Person Identifier (`persons.id` / `person_uuid`)

Saat ini *Population Data Hub* sudah memperkenalkan `persons.id` dan `persons.person_uuid`, namun sejumlah tabel dan query masih mengandalkan NIK plaintext (`kk_anggotas.nik`, `integrasi_opd_search_index.nik`, `SurveyController` join `ido.nik = ka.nik`).
- **Keputusan Arsitektur**:
  - Seluruh relasi antar-modul internal (`kk_anggotas.person_id`, `kks.head_of_household_person_id`, `building_ownerships.person_id`, `person_domicile_histories.person_id`, `opd_person_matches.person_id`, `integrasi_opd_search_index.person_id`, dan queue job OPD) **wajib menggunakan `person_id` / `person_uuid`**, bukan NIK plaintext.
  - NIK diperlakukan murni sebagai **atribut identitas eksternal yang dilindungi** dan dicocokkan antar-sistem hanya melalui **Blind Index (`nik_hash`)**.
  - Foreign key existing (`kk_id`, `form_answer_id`, `person_id`, `building_id`) **dipertahankan penuh** tanpa refactoring destruktif.
