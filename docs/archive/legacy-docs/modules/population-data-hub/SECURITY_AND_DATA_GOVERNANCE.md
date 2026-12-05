# 12. Security & Data Governance — Keamanan, Privasi & Tata Kelola Data Penduduk

> **Konteks Regulasi & Risiko:** Sebagai *Population Data Hub* Pemerintah Kota Pekanbaru yang menampung >173.000 NIK, >53.000 Nomor KK, nomor telepon, alamat koordinat presisi, serta data lintas OPD (PBB, kesehatan, bansos), sistem wajib mematuhi prinsip perlindungan data pribadi (UU PDP No. 27 Tahun 2022) dan mempertahankan kerangka IAM/RBAC SIDAK yang sudah ada.

---

## 1. Klasifikasi Data Pribadi (Data Classification)

| Tingkat Sensitivitas | Contoh Field / Tabel | Kebijakan Penyimpanan | Kebijakan Tampilan & Log |
|---|---|---|---|
| **Sangat Sensitif (PII Kunci)** | `persons.primary_nik`, `person_identifiers.identifier_value`, `kks.no_kk_encrypted`, `opd_dataset_records.extracted_nik`, `building_ownerships.owner_nik` | **Terkonfirmasi:** Enkripsi level aplikasi **AES-256** (`TEXT`) + **Blind Index HMAC-SHA256** (`*_hash CHAR(64)` dengan kunci terpisah `PII_BLIND_INDEX_KEY` di `.env`) untuk exact-match & unique constraint + `*_masked` (`1471********0001`) untuk tampilan tabel cepat | **Wajib di-mask** (`1471********0001`) di seluruh application log (`OpdIntegrationService::maskNik()`), error trace, dan tampilan list non-otoritatif; dekripsi hanya untuk role berwenang + dicatat di `user_activity_logs` |
| **Sensitif (PII Kontak & Demografi)** | `person_contacts.contact_value` (`no_hp`), `persons.birth_date`, `opd_dataset_records` (`sensitivity_level IN ('confidential','restricted_pii')`) | Terisolasi di tabel domain & dataset registry dengan klasifikasi sensitivitas per dataset; tidak pernah diekspos pada endpoint publik/map tanpa otorisasi | Masking parsial nomor HP (`0812****7890`) untuk role tanpa izin `view full pii` |
| **Sensitif Kredensial Sistem** | `opd_data_sources.auth_credentials`, `callback_secret` | **Sudah terenkripsi** (`Crypt::encryptString`) & `$hidden` dari JSON/Livewire (dipertahankan!) | Dilarang keras keluar ke log, Telescope, atau API response |
| **Internal Operasional** | `buildings`, `map_blocks`, statistik agregat wilayah | Akses berdasarkan role & scope wilayah | Boleh diagregasi pada dashboard pimpinan |

---

## 2. Pembatasan Akses Berdasarkan Role, Wilayah & OPD

Memanfaatkan 8 role aktual pada tabel `roles` (`level 1–8`), `HasRowLevelSecurity`, `ScopedQuery`, `iam_user_scopes`, dan Policy Laravel:

| Role (Aktual di DB) | Level | Scope Akses `persons`, `kks`, `buildings` | Akses Data OPD (`integrasi_data_opd` & domain OPD) | Akses Unmasked NIK / Export PII |
|---|---:|---|---|---|
| `SUPER-ADMIN` | 8 | Seluruh Kota Pekanbaru | Semua OPD | Penuh (wajib tercatat di `user_activity_logs` & `advanced_audit_logs`) |
| `WALIKOTA` | 7 | Seluruh Kota (Read-Only Eksekutif) | Ringkasan lintas OPD | Default masked; agregat statistik |
| `ADMIN` | 6 | Seluruh Kota (sesuai permission) | Sesuai izin OPD | Sesuai permission `export population pii` |
| `ADMIN-KECAMATAN` | 5 | Hanya `kecamatan_id = user.kecamatan_id` (via FK ID, bukan teks!) | Terbatas warga di kecamatannya | Hanya wilayah kecamatannya + audit log |
| `ADMIN-KELURAHAN` | 4 | Hanya `kelurahan_id = user.kelurahan_id` | Terbatas warga di kelurahannya | Hanya wilayah kelurahannya + audit log |
| `ADMIN-RW` | 3 | Hanya `kelurahan_id` + `rw` sesuai penugasan | Terbatas warga RW-nya (tanpa data medis sensitif) | Masked by default |
| `ADMIN-RT` | 2 | Hanya `kelurahan_id` + `rw` + `rt` sesuai penugasan | Terbatas warga RT-nya (tanpa data medis sensitif) | Masked by default |
| `USER` (Surveyor) | 1 | Hanya survei yang dibuat sendiri (`created_by = user.id`) atau RW penugasan aktif | Tidak ada akses massal OPD (hanya status verifikasi terbatas) | Tidak boleh export massal |

### Penguatan Scope Wilayah & Scope OPD
1. **Migrasi dari `ScopedByWilayahName` (teks) ke FK ID (`kecamatan_id`, `kelurahan_id`):** Menghilangkan celah kebocoran/miss-scope akibat perbedaan kapitalisasi atau spasi nama kelurahan.
2. **OPD-Level Scoping (`iam_user_scopes` dengan `scope_type = 'opd'`):** Jika ke depan ada user khusus OPD (misal operator Bapenda atau Dinkes), mereka hanya boleh membaca data domain OPD miliknya sendiri + atribut identitas minimal penduduk (Prinsip *Least Privilege*).

---

## 3. Proteksi API & Integrasi Lintas OPD

1. **Autentikasi & Otorisasi API:**
   - Endpoint internal & mobile tetap menggunakan `auth:sanctum` / `check.token` dengan *token abilities* eksplisit per OPD/klien.
   - Endpoint publik peta (`external-maps`, `map-v2`) **dilarang keras** mengembalikan NIK, No KK, atau No HP dalam payload JSON marker/viewport.
2. **Keamanan Webhook/Callback OPD (`opd_callback_events`):**
   - Wajib validasi HMAC signature menggunakan `opd_data_sources.getDecryptedCallbackSecret()`, validasi `event_id` untuk anti-replay (sudah ada `UNIQUE (opd_id, event_id)`), dan IP allowlist bila tersedia.
3. **Rate Limiting & Circuit Breaker:**
   - Pertahankan `rate_limit_per_minute` dan Circuit Breaker pada `OpdIntegrationService` agar API OPD tidak terkena *throttling* atau *denial of service*.

---

## 4. Audit Akses, Audit Perubahan, Retensi & Kebijakan Ekspor

1. **Audit Perubahan Data (Write Audit):**
   - Aktifkan trait `Auditable` pada `Person`, `PersonIdentifier`, `Building`, `BuildingOwnership`, dan `PersonDataConflict` sehingga setiap mutasi tercatat ke `advanced_audit_logs` (dilengkapi `correlation_id`, `actor_id`, `old_payload`, `new_payload`, `hash_signature`).
2. **Audit Akses PII (Read Audit):**
   - Setiap akses **View Detail NIK Unmasked** (misal di `OpdNikInspector` atau profil penduduk) dan setiap **Export Excel/PDF yang mengandung NIK/No KK** wajib mencatat event ke `user_activity_logs` (`module = 'population_hub'`, `action = 'view_pii' | 'export_pii'`, `risk_level = 'high'`, `metadata` berisi jumlah baris & filter — **tanpa** menyalin daftar NIK mentah ke log).
3. **Kebijakan Ekspor Data:**
   - Ekspor massal wajib melalui `TrackedJob` (Scheduler Task V.1.0), dibatasi oleh scope wilayah aktor, memiliki opsi default **Masked NIK**, dan memerlukan permission eksplisit `population.export.unmasked` untuk mengunduh NIK utuh.
4. **Kebijakan Retensi & Archival:**
   - `form_answers` (Raw Survey) & `person_domicile_histories`: retensi permanen (arsip administratif daerah).
   - `opd_dataset_record_histories`: retensi aktif mengikuti `opd_datasets.retention_days` (default 5 tahun di database utama), selebihnya dapat diarsipkan ke cold storage/backup terenkripsi.
   - `survey_sync_logs` (completed) & `opd_callback_events`: retensi 1 tahun (pruning terjadwal via command seperti `PurgeOpdLogsCommand`).
   - Soft-deleted records (`persons`, `kks`, `buildings`) tidak pernah di-hard-delete secara otomatis demi integritas audit.

---

## 5. Tata Kelola Kualitas & Konflik Data (`person_data_conflicts`)

- Setiap perbedaan atribut kritis antar-sumber (Surveyor vs Dukcapil vs Bapenda) dicatat pada `person_data_conflicts` dan ditinjau melalui antrean verifikasi oleh `ADMIN` / `ADMIN-KECAMATAN`.
- Setiap resolusi wajib menyertakan `resolved_by`, `resolved_at`, dan `resolution_note` sehingga jejak keputusan administratif selalu dapat dipertanggungjawabkan.
