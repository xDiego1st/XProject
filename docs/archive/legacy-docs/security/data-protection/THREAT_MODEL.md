# Pemodelan Ancaman Keamanan (Threat Model — STRIDE)

Dokumen ini menganalisis permukaan serangan (*attack surface*), skenario ancaman spesifik terhadap arsitektur **SIDAK / Surveyor Pekanbaru**, batas kepercayaan (*trust boundaries*), serta register risiko residual.

---

## 1. Trust Boundaries & Aliran Ancaman

```mermaid
flowchart TB
    subgraph Untrusted["Zona Eksternal / Tidak Terpercaya"]
        U1[Penyerang Eksternal / Internet]
        U2[Kompromi Endpoint Client / Mobile Device]
        U3[Operator / Insider dengan Akses DB / Backup]
    end

    subgraph AppDMZ["Zona Aplikasi (Laravel + PHP-FPM + Queue Workers)"]
        TB1{{Trust Boundary 1: Auth, Rate Limit, RBAC, Policy}}
        A1[API & Livewire Controllers]
        A2[SensitiveDataService + Key Memory]
        A3[Queue Workers & Scheduler]
    end

    subgraph DataTier["Zona Penyimpanan Data (PostgreSQL, Redis, Storage)"]
        TB2{{Trust Boundary 2: Cryptographic Boundary}}
        D1[(PostgreSQL: Ciphertext + Blind Index)]
        D2[(Redis: Job Queue & Cache)]
        D3[(Logs & File Exports / Backups)]
    end

    subgraph KeyTier["Zona Kunci (Isolated Key Store)"]
        TB3{{Trust Boundary 3: OS Permission / KMS Boundary}}
        K1[(KMS / Vault / Root-Owned Secret File)]
    end

    U1 -->|T5: Scraping API/Map| TB1
    U2 -->|T6: Insider / Over-privilege| TB1
    TB1 --> A1 --> A2
    A2 -->|T8: RCE Memory Read| TB3
    K1 --> A2
    A2 --> TB2
    U3 -->|T1: SQL Dump / DB Theft| D1
    U3 -->|T2: Backup Dump Leak| D3
    U3 -->|T3: Queue/Redis Inspection| D2
    U3 -->|T4: Log File Read| D3
```

---

## 2. Analisis Ancaman STRIDE & Skenario Spesifik SIDAK

| ID | Kategori STRIDE | Skenario Ancaman | Dampak pada Kondisi Saat Ini | Kontrol Mitigasi pada Arsitektur Baru |
|---|---|---|---|---|
| **T1** | **Information Disclosure** | **Kompromi Database PostgreSQL / SQL Injection / Read-Replica Leak**: Penyerang memperoleh akses `SELECT` ke `db_sidak` atau mencuri snapshot disk PostgreSQL. | **Fatal**: 173.188 NIK di `kk_anggotas`, 52.805 No. KK di `kks`, 72.331 JSONB `form_answers.answers`, dan 41.815 JSONB `opd_dataset_records` terbaca langsung dalam plaintext. | Seluruh NIK dan No. KK disimpan sebagai **AES-256-GCM ciphertext** dengan nonce acak. Penyerang hanya melihat `enc:v1:...`, `nik_masked` (`1471********0001`), dan `nik_hash` (HMAC dengan kunci di luar DB). |
| **T2** | **Information Disclosure** | **Kebocoran File Backup / Dump (`backup_db_surveyor.dump`, `storage/app/backups/`)**: File dump disalin dari server, repositori, atau cloud storage. | **Fatal**: `backup_db_surveyor.dump` ada di root proyek tanpa enkripsi; `BackupService` membuat `.sql.gz` polos. | Hapus dump plaintext dari workspace; seluruh `pg_dump` wajib dienkripsi AES-256 dengan kunci backup terpisah dari DB; seluruh record di dalam dump sudah berstatus ciphertext. |
| **T3** | **Information Disclosure** | **Inspeksi Queue Redis / Tabel `jobs` & `failed_jobs`**: Operator atau attacker membaca payload antrean sinkronisasi OPD. | **Tinggi**: `HighSpeedChunkSyncJob` & `RefreshOpdNikJob` menyimpan array NIK plaintext di `jobs.payload` dan `failed_jobs.exception`. | Queue payload hanya membawa `person_id` atau `nik_hash` (bukan NIK plaintext). Exception handler melakukan redaksi pola 16 digit & token sensitif. |
| **T4** | **Information Disclosure** | **Kebocoran File Log, Telescope & Audit Trail**: Membaca `laravel.log`, `form_answers.logs`, `form_answer_workflow_histories`, atau `telescope_entries`. | **Tinggi**: 2.511 histori workflow & 2.134 log survei menyimpan NIK plaintext; `RefreshOpdNikJob::failed()` mencetak NIK mentah ke log. | Wajib gunakan `SensitiveDataService::mask()` di `SurveyLogHelper`, redaksi di exception/log channel, dan sembunyikan payload sensitif di Telescope. |
| **T5** | **Information Disclosure / Scraping** | **Mass Harvesting via API & GIS Map View**: Aktor dengan akun Surveyor/Admin memanen ribuan NIK lewat `/internal/map-data/coordinates` atau `/api/survey`. | **Tinggi**: `/internal/map-data/coordinates` mengirim `nik` & `nik_list` hingga 5.000 rumah sekali request tanpa masking. | Hapus `nik_list` dari response bulk marker peta; terapkan masking default pada API/UI; batasi *rate limit* endpoint lookup NIK & wajibkan audit trail untuk akses *unmasked*. |
| **T6** | **Elevation of Privilege / Insider** | **Penyalahgunaan Hak Akses Internal & Ekspor Massal**: Admin OPD/Kelurahan/Surveyor mengekspor Excel berisi ribuan NIK penuh di luar wilayah/kebutuhan tugasnya. | **Tinggi**: `DaftarSurveyExport` & `ExportDaftarSurveyJob` mengekspor `nik_kepemilikan_bangunan` dan `no_kk` penuh untuk semua yang bisa menekan tombol Export. | Terapkan `SensitiveDataAccessPolicy` (RBAC + Row-Level Scope + permission khusus `pii.export.unmasked`), masking default untuk Excel, dan audit log setiap ekspor/dekripsi penuh. |
| **T7** | **Information Disclosure (Cryptanalysis)** | **Equality Leakage & Frequency Analysis pada Blind Index**: Penyerang dengan akses DB mengamati bahwa dua baris di `kk_anggotas` dan `opd_dataset_records` punya `nik_hash` sama, atau mencoba *offline brute-force* 16 digit NIK. | **Sedang** (jika memakai SHA-256 biasa seperti bug di `MapOpdCatalogService`!). Ruang NIK 16 digit Indonesia dapat di-bruteforce sangat cepat bila tanpa *secret key*. | Wajib gunakan **HMAC-SHA-256 dengan secret key 256-bit** (`K_bi_nik` di luar DB). Penyerang DB tanpa akses `K_bi_nik` **tidak dapat** menghitung hash dari kandidat NIK, sehingga serangan *rainbow table* / brute-force offline terhadap 16 digit NIK dicegah. |
| **T8** | **Tampering / Spoofing** | **Ciphertext Substitution / Domain Swap Attack**: Penyerang DB menyalin ciphertext `no_kk` ke kolom `nik` atau memodifikasi bit ciphertext. | **Sedang**: `Crypt::encryptString` (CBC+HMAC) tidak mengikat nama domain field ke MAC tag. | **AES-256-GCM dengan AAD** mengikat string konteks `domain:nik|v:1` ke dalam authentication tag GCM; manipulasi bit atau pemindahan antar-domain langsung gagal verifikasi tag. |
| **T9** | **Full Compromise (Boundary Limit)** | **Kompromi Total Server Aplikasi (Root / RCE)**: Penyerang menguasai server aplikasi PHP-FPM/Worker dan membaca memori serta environment/secret key. | **Batas Keamanan Mutlak**: Aplikasi memerlukan akses ke DEK untuk melayani enkripsi/dekripsi. | **Penegasan Batas Keamanan**: Tidak ada skema enkripsi sisi-aplikasi yang mampu melindungi data secara penuh jika seluruh server aplikasi dan kunci aktifnya telah dikuasai penyerang. Mitigasi lanjutan: KMS/HSM untuk KEK, prinsip *least privilege* OS (`0400`), pemisahan worker dekripsi berizin tinggi, serta deteksi anomali rate-limit dekripsi pada `SensitiveDataAuditLogger`. |

---

## 3. Register Risiko Residual

| ID Ancaman | Likelihood (Sebelum) | Impact | Risk (Sebelum) | Kontrol Utama | Residual Risk (Sesudah) |
|---|---|---|---|---|---|
| T1 (DB Leak) | Tinggi | Kritis | **KRITIS** | AES-256-GCM + Zero Plaintext + KMS/Isolated Key | **Rendah** |
| T2 (Backup Leak) | Tinggi | Kritis | **KRITIS** | Hapus dump root + Encrypted Backup terpisah dari key | **Rendah** |
| T3 (Queue Leak) | Sedang | Tinggi | **TINGGI** | ID/Hash-only job payload + Redacted `failed_jobs` | **Rendah** |
| T4 (Log Leak) | Tinggi | Tinggi | **TINGGI** | Masked logging + Sanitasi historis + Telescope filter | **Rendah** |
| T5 (API/Map Scraping) | Tinggi | Kritis | **KRITIS** | Hapus `nik_list` di peta + Masking + Rate Limit | **Rendah** |
| T6 (Insider Export) | Sedang | Tinggi | **TINGGI** | `SensitiveDataAccessPolicy` + Audit Log | **Rendah–Sedang** |
| T7 (Blind Index Inference) | Sedang | Sedang | **SEDANG** | HMAC-SHA-256 + Domain Separation + Key di luar DB | **Rendah** *(equality linkage tetap ada by-design untuk exact match)* |
| T8 (Ciphertext Swap) | Rendah | Tinggi | **SEDANG** | AEAD GCM Tag + AAD Domain Binding | **Sangat Rendah** |
| T9 (Full Server RCE) | Rendah | Kritis | **TINGGI** | OS Hardening + KMS + Anomaly Alerting | **Sedang** *(Batas intrinsik arsitektur aplikasi)* |
