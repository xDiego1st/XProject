# Desain Blind Index (HMAC-SHA-256 Search & Matching Engine)

Karena enkripsi AES-256-GCM bersifat non-deterministik (nilai NIK yang sama menghasilkan ciphertext berbeda setiap kali dienkripsi), sistem membutuhkan **Blind Index** agar pencarian eksak, validasi keunikan, dan pencocokan lintas tabel/OPD tetap berjalan cepat di PostgreSQL.

---

## 1. Spesifikasi Kriptografi Blind Index

- **Fungsi Kriptografi**: `HMAC-SHA-256` (`hash_hmac('sha256', $message, $key)`), menghasilkan 64 karakter heksadesimal lowercase (`CHAR(64)`).
- **Larangan Mutlak**:
  - DILARANG menggunakan `SHA-256` polos tanpa secret key (rentan *offline brute-force* karena ruang NIK 16 digit sangat terstruktur: kode wilayah + tanggal lahir + nomor urut).
  - DILARANG menggunakan `MD5`.
  - DILARANG menyimpan plaintext sebagai kolom bantu.
  - DILARANG menggunakan encryption key (`K_enc_*`) sebagai HMAC key (`K_bi_*`).
- **Domain Separation**:
  Setiap tipe identifier memiliki prefix domain dan kunci HMAC tersendiri:
  ```text
  BlindIndex(NIK)   = HMAC-SHA-256(K_bi_nik_v,   "nik:"   || normalize(nik))
  BlindIndex(NoKK)  = HMAC-SHA-256(K_bi_kk_v,    "no_kk:" || normalize(no_kk))
  ```
  Dengan demikian, walaupun sebuah Nomor KK 16 digit secara kebetulan identik dengan suatu NIK 16 digit, nilai blind index keduanya **pasti berbeda**.
- **Shared Cross-Table & Cross-OPD Namespace**:
  Seluruh tabel yang menyimpan atau mencocokkan NIK **wajib menggunakan kunci `K_bi_nik_v` dan normalisasi yang persis sama** agar SQL `JOIN` dan `WHERE IN (...)` antara `persons`, `person_identifiers`, `kk_anggotas`, `building_ownerships`, `opd_dataset_records`, `opd_person_matches`, `opd_nik_sync_states`, `integrasi_opd_search_index`, `temporary_niks`, dan `users` bekerja secara langsung tanpa dekripsi.

---

## 2. Aturan Normalisasi Identifier Kanonis

1. **Perlakukan Selalu Sebagai String**: NIK dan Nomor KK tidak boleh dikonversi ke `int`/`float` agar *leading zero* (seperti `002611...` pada temporary NIK atau `0...` pada kode tertentu) tidak pernah hilang.
2. **Langkah Normalisasi `SensitiveDataService::normalize()`**:
   - Konversi `null` menjadi `''`.
   - Ganti spasi Unicode non-standar (`\u00A0`, `\u202F`, `\u3000`, karakter zero-width) dengan spasi ASCII.
   - Hapus whitespace berlebih dan `trim()`.
   - Untuk domain `Nik`: jika setelah penghapusan tanda baca (`-`, `.`, spasi) tersisa 16 digit angka, gunakan string 16 digit bersih; jika berupa token sistem lain, pertahankan representasi uppercase yang di-trim.
   - Untuk domain `NoKk`: pertahankan token sistem (`TEMP-KK-<id>`, `RECOVER-KK-<id>`) apa adanya selain trim/spasi, atau string digit bersih untuk No. KK 16 digit.

---

## 3. Perbaikan Bug Hash Mismatch di `MapOpdCatalogService`

Pada hasil audit `app/Services/Opd/MapOpdCatalogService.php` baris 430 dan 455:
```php
// BUG SAAT INI (SHA-256 polos tanpa HMAC key!):
$hash = hash('sha256', $cleanNik);
```
Sementara di tabel `opd_dataset_records.extracted_nik_hash` dan `persons.primary_nik_hash`, hash dihitung menggunakan `PiiCryptoService::blindIndex()` (`hash_hmac('sha256', $clean, $key)`). Akibatnya fallback lookup `whereIn('r.extracted_nik_hash', $nikHashes)` pada `MapOpdCatalogService` **tidak pernah cocok** dengan record OPD saat `person_id` bernilai null (misalnya NIK pemilik bangunan).

**Perbaikan**: `MapOpdCatalogService` wajib menggunakan `kk_anggotas.nik_hash` secara langsung dari DB dan memanggil `SensitiveDataService::blindIndex($ownerNik, IdentifierDomain::Nik)` untuk NIK pemilik bangunan.

---

## 4. Inventaris Kolom & Index Blind Index PostgreSQL

| Tabel | Kolom Blind Index | Kolom Versi | Index PostgreSQL | Status Saat Ini |
|---|---|---|---|---|
| `persons` | `primary_nik_hash` (`char(64)`) | `+ primary_nik_hash_version` (baru) | `idx_persons_primary_nik_hash`, `uq_persons_primary_nik_hash_active` | Sudah ada, perlu kolom versi |
| `person_identifiers` | `identifier_hash` (`char(64)`) | `+ identifier_hash_version` (baru) | `idx_pi_type_hash`, `uq_pi_active_nik_hash` | Sudah ada, perlu kolom versi |
| `kks` | `no_kk_hash` (`char(64)`) | `+ no_kk_hash_version` (baru) | `uq_kks_no_kk_hash` | Sudah ada, perlu kolom versi |
| `kk_anggotas` | `nik_hash` (`char(64)`) *(BARU)* | `+ nik_hash_version` (baru) | `idx_kk_anggotas_nik_hash`, `uq_kk_anggotas_form_answer_nik_hash` | **Belum ada** -> Phase 3 |
| `building_ownerships` | `owner_nik_hash` (`char(64)`) | `+ owner_nik_hash_version` (baru) | `idx_bo_owner_nik_hash` | Sudah ada, perlu kolom versi |
| `opd_dataset_records` | `extracted_nik_hash` (`char(64)`) | `+ extracted_nik_hash_version` (baru) | `idx_opd_records_nik_hash` | Sudah ada, perlu kolom versi |
| `opd_person_matches` | `matched_nik_hash` (`char(64)`) | — | `idx_opm_nik_hash` | Sudah ada |
| `opd_nik_sync_states` | `nik_hash` (`char(64)`) | — | `uq_opd_nik_sync_state (dataset_id, nik_hash)` | Sudah ada |
| `integrasi_opd_search_index` | `nik_hash` (`char(64)`) | — | `idx_iosi_nik_hash`, ganti `uq_opd_search_entry` agar pakai `nik_hash` | Kolom ada (kosong), constraint masih pakai `nik` |
| `temporary_niks` | `nik_hash` (`char(64)`) *(BARU)* | — | `uq_temporary_niks_nik_hash` | **Belum ada** -> Phase 3 |
| `users` | `nik_hash` (`char(64)`) *(BARU)* | `+ nik_hash_version` (baru) | `uq_users_nik_hash` | **Belum ada** -> Phase 3 |
| `kependudukan_verification_logs` | `responden_nik_hash` (`char(64)`) *(BARU)* | — | `idx_kvl_responden_nik_hash` | **Belum ada** -> Phase 3 |

---

## 5. Keterbatasan Blind Index, Equality Leakage & Strategi Pencarian UI/API

### 5.1 Risiko Equality Leakage
- **Sifat Kriptografis**: Blind index bersifat deterministik untuk input yang sama (pada versi kunci yang sama). Artinya, seseorang yang memiliki akses langsung ke database dapat mengetahui bahwa baris A di `kk_anggotas` dan baris B di `opd_dataset_records` merujuk pada warga yang sama (*equality leakage*), meskipun ia **tidak mengetahui** nilai NIK asli maupun nama di balik hash tersebut jika tabel disegregasi.
- **Mitigasi**:
  1. Kunci `K_bi_nik` diisolasi di luar DB untuk memblokir serangan tebak-hash (*offline dictionary/brute-force*).
  2. Batasi endpoint API pencarian NIK (`/api/kk/check-nik`, `/api/maps/search`, dll.) dengan *rate limiting* dan otorisasi agar tidak bisa disalahgunakan sebagai *oracle* penghitung blind index.
  3. Lakukan rotasi berkala `K_bi_nik` sesuai kebijakan organisasi dan regenerasi kolom `*_hash`.

### 5.2 Penanganan Pencarian Parsial (Menggantikan `ILIKE '%...%'`)
Blind index **hanya mendukung pencarian exact match (`=`, `IN`)**, bukan substring (`ILIKE '%3171%'`) atau range search. Untuk menjaga UX pencarian di Admin/API (`Api\SurveyController`, `TableWargaList`, `TableMapWargaList`, `UniversalTableQueryService`, `MapDataController`):

```mermaid
flowchart TD
    Q[Input Pencarian Pengguna: $q] --> CheckDigit{Hanya Digit?}
    CheckDigit -->|Ya, Panjang == 16| Exact[Hitung $hashes = allBlindIndexes($q)<br/>Query: WHERE nik_hash IN ($hashes)]
    CheckDigit -->|Ya, Panjang 4..8| MaskedSearch{Cocok Prefix / Suffix?}
    MaskedSearch -->|4 digit awal| Prefix[Query: WHERE nik_masked LIKE '1471%']
    MaskedSearch -->|4 digit akhir| Suffix[Query: WHERE nik_masked LIKE '%0001']
    CheckDigit -->|Bukan / Teks Nama| NameSearch[Query: WHERE nama ILIKE '%$q%'<br/>atau ID Survei / Alamat]
```

Dengan strategi ini, pencarian NIK lengkap 16 digit bekerja lebih cepat dari sebelumnya (< 1 ms lewat B-Tree `CHAR(64)` daripada `ILIKE '%...%'`), pencarian berdasarkan 4 digit kode wilayah awal (`1471`) atau 4 digit akhiran (`0001`) tetap didukung melalui kolom `nik_masked` yang aman, dan pencarian teks nama/alamat tidak pernah menyentuh ciphertext.
