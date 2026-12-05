# Manajemen Kunci Kriptografi (Key Management Architecture)

Dokumen ini merancang tata kelola kunci enkripsi dan lookup blind index yang terpisah, aman, dapat dirotasi tanpa downtime (*zero-downtime rotation*), serta memiliki mekanisme backup dan pemulihan terpisah dari database.

---

## 1. Prinsip Mutlak Key Management

1. **DILARANG Keras Menyimpan Kunci Utama Di Dalam**:
   - Database PostgreSQL (`db_sidak`) maupun tabel konfigurasi DB.
   - Repositori Git / source code / migration / seeder.
   - Frontend JavaScript / Livewire public properties / Blade views.
   - Arsip backup database yang sama tanpa pemisahan proteksi.
2. **Pemisahan dari `APP_KEY`**:
   - Pada kondisi saat ini, `PiiCryptoService` menggunakan `Crypt::encryptString()` (berbasis `APP_KEY`) dan `config/population.php` baris 32 mengatur `'blind_index_key' => env('PII_BLIND_INDEX_KEY') ?: env('APP_KEY')`.
   - **Risiko**: Mengganti `APP_KEY` untuk tujuan operasional (misal rotasi kunci sesi Laravel, insiden XSS/CSRF) akan memutus dekripsi seluruh PII atau membatalkan seluruh 173.188+ blind index sekaligus.
   - **Solusi**: Memisahkan kunci menjadi 4 kelas kunci khusus yang independen dari `APP_KEY`, sambil mempertahankan jalur baca *legacy* (`v0_app_key`) selama masa transisi hingga backfill selesai.

---

## 2. Taksonomi & Pemisahan 4 Kelas Kunci

| Kelas Kunci | Fungsi | Algoritma | Panjang | Variabel / Key Ring |
|---|---|---|---|---|
| **1. NIK Encryption Keys (`K_enc_nik`)** | Enkripsi & autentikasi NIK warga, pemilik bangunan, user SSO, OPD | AES-256-GCM + AAD (`nik`) | 256-bit (32 byte) | `PII_NIK_ENCRYPTION_KEYS` (map `v1 => base64:...`, `v2 => ...`) + `PII_NIK_ACTIVE_KEY_VERSION` |
| **2. KK Encryption Keys (`K_enc_kk`)** | Enkripsi & autentikasi Nomor KK di `kks` & `form_answers` | AES-256-GCM + AAD (`no_kk`) | 256-bit (32 byte) | `PII_KK_ENCRYPTION_KEYS` (map `v1 => base64:...`) + `PII_KK_ACTIVE_KEY_VERSION` |
| **3. NIK Blind-Index Keys (`K_bi_nik`)** | Lookup exact match & cross-OPD join NIK | HMAC-SHA-256 | 256-bit (32 byte) | `PII_NIK_BLIND_INDEX_KEYS` (map `v1 => base64:...`) + `PII_NIK_BLIND_INDEX_ACTIVE_VERSION` |
| **4. KK Blind-Index Keys (`K_bi_kk`)** | Lookup exact match Nomor KK | HMAC-SHA-256 | 256-bit (32 byte) | `PII_KK_BLIND_INDEX_KEYS` (map `v1 => base64:...`) + `PII_KK_BLIND_INDEX_ACTIVE_VERSION` |

> [!IMPORTANT]
> Kunci enkripsi (`K_enc_*`) dan kunci blind index (`K_bi_*`) **tidak pernah boleh bernilai sama** agar kebocoran hash atau rotasi salah satu tidak mengompromikan yang lain.

---

## 3. Opsi Penyimpanan Kunci & Envelope Encryption

### Opsi A (Direkomendasikan untuk Produksi): KMS / HashiCorp Vault + Envelope Encryption
- **Key Encryption Key (KEK)** disimpan di KMS/Vault/HSM instansi (tidak pernah keluar dari KMS/HSM dalam bentuk plaintext).
- **Data Encryption Keys (DEK)** terbungkus (*wrapped DEK*) disimpan di file konfigurasi terisolasi atau secrets store, lalu di-unwrap sekali saat worker startup / di-cache secara aman di memory dengan TTL terukur.

### Opsi B (Infrastruktur On-Premise Tanpa KMS): Root-Owned Secret File + Tmpfs
Jika KMS/Vault belum tersedia di server Pemko Pekanbaru:
1. Simpan kunci aktif & key-ring di file JSON terisolasi di luar webroot dan di luar direktori proyek, misalnya `/etc/sidak/secrets/pii-keyring.json`.
2. Atur kepemilikan dan hak akses OS yang ketat:
   - Owner: `root:www-data` (atau user khusus FPM/Supervisor pool `sidak`).
   - Permission: `0440` (atau `0400` jika pool berjalan sebagai user terpisah), sehingga user non-root lain, backup webroot, dan proses web publik tidak dapat membacanya.
3. Jangan pernah memasukkan `/etc/sidak/secrets/` ke dalam `config/backup.php` (`files.include`) maupun `BackupService`.
4. Di file `config/security.php`, konfigurasi dapat membaca path `PII_KEYRING_PATH=/etc/sidak/secrets/pii-keyring.json` dengan fallback environment variables terenkapsulasi untuk CI/testing.

---

## 4. Siklus Hidup & Rotasi Kunci Tanpa Downtime (Zero-Downtime Rotation)

```mermaid
sequenceDiagram
    participant Admin as Security Admin
    participant KeyRing as KeyRing (v1 + v2)
    participant App as SensitiveDataService
    participant DB as PostgreSQL (db_sidak)
    participant Worker as Backfill Worker

    Admin->>KeyRing: 1. Tambah key v2, set active=v2 (v1 tetap dipertahankan)
    App->>DB: 2. New writes dienkripsi dengan v2 (enc:v1:nik_v2:...)
    App->>DB: 3. Old records tetap terbaca karena header mencantumkan v1 / v0
    App->>DB: 4. Lookup blind index query WHERE nik_hash IN (hmac_v2, hmac_v1)
    Worker->>DB: 5. Jalankan backfill bertahap (chunk 1000) re-encrypt v0/v1 -> v2
    Worker->>DB: 6. Regenerasi blind index v1 -> v2
    Admin->>KeyRing: 7. Setelah gate verifikasi 100% v2, tandai v1 = deprecated (simpan untuk restore backup lama)
```

### Aturan Rotasi Kunci Enkripsi
1. Tambahkan kunci baru (`v2`) ke key-ring; ubah `active_version = v2`. **Jangan hapus `v1` atau `v0_legacy_app_key`**.
2. Seluruh penulisan baru (*new writes* / update) otomatis menggunakan `v2` dan menulis header `enc:v1:nik_v2:...`.
3. Pembacaan data lama membaca `<key_id>` dari header ciphertext sehingga rekaman `v1` maupun `v0` tetap dapat didekripsi selama masa migrasi.
4. Jalankan command re-enkripsi bertahap berbasis primary key (`chunkById`) tanpa mengunci tabel.
5. **Retensi Kunci Lama untuk Backup**: Kunci `v1` tidak boleh langsung dimusnahkan setelah backfill selesai; simpan di *Key Archive Vault* terenkripsi agar backup database historis yang masih memuat ciphertext `v1` tetap dapat di-restore dan dibaca di masa depan.

### Aturan Rotasi Blind-Index Key
1. Tambahkan `nik_hash_version` pada tabel berindeks blind index (`persons`, `kk_anggotas`, `kks`, `opd_dataset_records`, `users`) untuk melacak versi kunci HMAC per baris.
2. Saat `K_bi` dirotasi dari `v1` ke `v2`, seluruh query pencarian menggunakan `WHERE nik_hash IN ($hashV2, $hashV1)` sehingga API & jobs tidak gagal di tengah masa migrasi.
3. Jalankan job regenerasi blind index secara bertahap (memerlukan dekripsi sementara di memory worker lalu hitung `HMAC-SHA-256` dengan `v2` dan perbarui `nik_hash_version = 'v2'`).
4. Setelah 100% baris berstatus `v2`, hapus `v1` dari array lookup aktif.

---

## 5. Key Backup, Escrow, Recovery & Batasan Keamanan

- **Key Backup & Escrow**: Kunci master/KEK di-backup secara offline terpisah dari server aplikasi dan terpisah dari dump database (misal di *Password Manager Enterprise / Hardware Token / Split-Custody Offline Vault* minimal 2 dari 3 pejabat berwenang).
- **Uji Pemulihan Kunci (Recovery Drill)**: Sebelum deployment produksi, wajib melakukan simulasi restore backup terenkripsi di lingkungan staging terisolasi menggunakan kunci dari escrow untuk membuktikan bahwa tidak ada kunci yang hilang atau korup.
- **Audit Penggunaan Kunci**: `SensitiveDataAuditLogger` mencatat penggunaan dekripsi & rotasi kunci (siapa, modul, waktu, `key_id`, `record_id`, tujuan) tanpa pernah mencatat isi plaintext maupun byte kunci.
- **Penegasan Batas Keamanan (Security Boundary)**:
  > Apabila seluruh server aplikasi (OS/root/memory PHP-FPM) diambil alih oleh penyerang melalui *Remote Code Execution (RCE)* atau akses root, maka kunci yang sedang aktif diakses oleh aplikasi di lingkungan tersebut juga berpotensi terkompromi. Enkripsi level-aplikasi melindungi data dari kebocoran database, snapshot disk, backup dump, log, SQL injection *read-only*, dan akses unauthorized — bukan sebagai pengganti pengamanan OS, jaringan, dan *application hardening*.
