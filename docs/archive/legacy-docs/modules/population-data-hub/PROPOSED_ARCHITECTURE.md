# 05. Proposed Architecture — Population Data Hub SIDAK Pekanbaru

---

## 1. Filosofi & Prinsip Arsitektur Target

Transformasi dari **Form-Centric Survey App** menjadi **NIK-Centric Population Data Hub** dilakukan dengan pendekatan **Layered Domain Architecture**:

1. **Golden Master Identity (`persons`)** menjadi jangkar tunggal seluruh data penduduk lintas Surveyor dan lintas OPD.
2. **Pemisahan Domain yang Proporsional (Pragmatic 3NF)** — tidak membuat tabel per field, melainkan berdasarkan entitas bisnis, relasi 1:N, kebutuhan histori temporal, dan batas kewenangan OPD.
3. **Immutable Raw Capture** — `form_answers` tetap menyimpan payload JSON asli lapangan tanpa pernah dimutasi akibat perpindahan domisili warga.
4. **Provenance & Conflict Governance** — setiap data mengetahui sumbernya (`source_type`, `source_id`, `source_record_id`, `observed_at`, `verification_status`) dan konflik antar-sumber dicatat tanpa langsung menimpa data otoritatif.

---

## 2. Evaluasi 20 Kandidat Domain

Sesuai Section 4B, berikut hasil evaluasi arsitektural terhadap 20 kandidat domain:

| No | Kandidat Domain | Keputusan | Tabel Target | Alasan Teknis |
|---|---|---|---|---|
| 1 | Identitas penduduk | **Tabel Baru (Master)** | `persons` | Entitas sentral Golden Record (1 orang = 1 `person_id`), bebas duplikasi lintas survei & OPD. |
| 2 | Identitas kependudukan (riwayat NIK & ID eksternal) | **Tabel Baru** | `person_identifiers` | Mendukung koreksi NIK, upgrade NIK sementara (`00...`) → NIK resmi, serta pemetaan ID lintas OPD tanpa kehilangan histori. |
| 3 | Kontak penduduk | **Tabel Baru** | `person_contacts` | 1 orang bisa memiliki >1 nomor HP/WA/email dari sumber berbeda; mencegah overwrite nomor HP saat re-survei. |
| 4 | Data keluarga / Kartu Keluarga | **Pertahankan & Kembangkan** | `kks` | Sudah eksis (53.058 baris); ditambah `head_of_household_person_id`, `head_presence_status`, `is_kk_temporary`, `status`, `deleted_at`. |
| 5 | Keanggotaan keluarga | **Pertahankan & Kembangkan** | `kk_anggotas` | Diubah menjadi tabel keanggotaan temporal (`person_id`, `is_current`, `effective_from`, `effective_to`, `membership_status`) sambil mempertahankan kompatibilitas baca selama transisi; hapus `survey_answer_id`. |
| 6 | Data kartu keluarga | **Digabung ke Domain 4** | `kks` | Tidak perlu tabel terpisah dari `kks`; `status_keberadaan_kepala_keluarga` (yang secara aktual ada di level elemen KK) disimpan di `kks`. |
| 7 | Alamat tempat tinggal | **Digabung ke Bangunan + Domisili** | `buildings` + `person_domicile_histories` | Alamat fisik melekat pada entitas `buildings` (terhubung `kelurahan_id`, `kecamatan_id`, PostGIS `point_koordinat`), sedangkan keterkaitan penduduk dengan alamat bersifat temporal di `person_domicile_histories`. |
| 8 | Riwayat domisili | **Tabel Baru** | `person_domicile_histories` | Menggantikan log string bebas `kk_anggotas.riwayat_menetap` menjadi histori temporal terstruktur & queryable. |
| 9 | Data bangunan | **Tabel Baru** | `buildings` | Memisahkan objek fisik bangunan dari event survei (`form_answers`). Mendukung 1 bangunan : N KK (6.882 bangunan eksisting) dan 1 bangunan : N survei lintas waktu. |
| 10 | Kepemilikan bangunan | **Tabel Baru (Menggantikan 2 Tabel Kosong)** | `building_ownerships` | Menggantikan `building_owners` & `building_owner_records` (0 baris). Menghubungkan `building_id` ↔ `person_id` (atau `owner_nik`/`owner_name` jika pemilik belum terdata di `persons`). |
| 11 | Kepemilikan tanah | **Digabung ke Domain 9 & 10** | `buildings.land_ownership_status` + `building_ownerships.ownership_scope` | Formulir saat ini hanya mencatat status hak tanah (`SHM`, `HGB`, dll.) tanpa NIK pemilik tanah terpisah; bila di masa depan pemilik tanah berbeda, `building_ownerships` sudah mendukung `ownership_scope = 'land' | 'building' | 'both'`. |
| 12 | Data hasil survei | **Pertahankan** | `form_answers` + `form_answer_locations`, `*_blocks`, `*_anomalies`, `*_workflow_*`, `media` | Sudah matang dari rebuild sebelumnya; tambah `survey_sync_logs` untuk kontrol sinkronisasi. |
| 13 | Data pendidikan | **Tabel Baru** | `person_educations` | Menyimpan pendidikan terakhir & riwayat perubahan pendidikan (`education_level`, `major`, `is_current`, `effective_at`). |
| 14 | Data pekerjaan | **Tabel Baru** | `person_employments` | Menyatukan status bekerja terkini (`status_bekerja`, `jenis_pekerjaan`) dan `pengalaman_kerja[]` (466 item) dalam satu tabel dengan `record_kind` (`current_status` vs `work_experience`). |
| 15–16 | Riwayat pelatihan & sertifikasi | **Digabung (1 Tabel Baru)** | `person_credentials` | Volume kecil (`82` pelatihan + `76` sertifikasi) dan struktur identik (`title`, `issuer`, `issued_year`); tidak perlu 2 tabel terpisah. Dibedakan via `credential_type` (`training` \| `certification`). |
| 17 | Data PBB (Survei vs Bapenda) | **Survei → `buildings`, OPD → Dynamic Dataset** | `buildings` (atribut survei `pbb_nop`, `pbb_taxpayer_name`, `pbb_notes`) + `opd_datasets` / `opd_dataset_records` (`bapenda_*`) | Tidak membuat tabel fisik khusus per OPD (`opd_pbb_objects` dibatalkan). Data PBB dari Bapenda dikelola melalui Dynamic Multi-Dataset Engine agar Bapenda bebas menambah banyak dataset (Objek PBB, Wajib Pajak, Tunggakan, Pembayaran) tanpa perubahan skema DB. |
| 18 | Data PDAM (Survei vs PDAM) | **Survei → `buildings`, OPD → Dynamic Dataset** | `buildings` (atribut survei `pdam_customer_no`, `pdam_owner_name`) + `opd_datasets` / `opd_dataset_records` (`pdam_*`) | Tidak membuat tabel fisik khusus per OPD (`opd_pdam_accounts` dibatalkan). Dataset PDAM (Pelanggan, Sambungan, Tunggakan, Pembayaran) dikelola dinamis via Dataset Registry. |
| 19 | Data bantuan sosial (Dinsos) | **Dynamic Multi-Dataset Engine** | `opd_datasets` + `opd_dataset_records` + `opd_person_matches` | Tidak membuat tabel fisik khusus (`opd_social_assistances` dibatalkan). Dinsos dapat mendaftarkan banyak dataset (DTKS, PKH, BPNT, PBI, Riwayat Bantuan) dengan skema masing-masing via UI tanpa DDL baru. |
| 20 | Data tambahan OPD lainnya (Dinkes, Disdik, Disnaker, dll.) | **Dynamic Multi-Dataset Engine** | `opds` + `opd_datasets` + `opd_dataset_connections` + `opd_dataset_schemas` + `opd_dataset_fields` + `opd_ingestion_batches` + `opd_dataset_records` + `opd_dataset_record_histories` + `opd_person_matches` + `integrasi_opd_search_index` | Satu mesin generik untuk seluruh OPD, mendukung API & Excel secara independen per dataset, schema versioning, dataset tanpa NIK, raw payload provenance, dan NIK matching lintas dataset. Lihat [OPD_MULTI_DATASET_ARCHITECTURE.md](./OPD_MULTI_DATASET_ARCHITECTURE.md). |

---

## 3. Perbandingan Alternatif Desain Kunci

### 3.1 Penyimpanan NIK: Langsung di `persons` vs Tabel `person_identifiers` Terpisah

| Opsi | Kelebihan | Kekurangan |
|---|---|---|
| **Opsi A:** Hanya di `persons.nik` | Query sederhana, 1 tabel | Tidak bisa melacak riwayat koreksi NIK, upgrade NIK sementara (`00...`) → NIK resmi, atau konflik NIK antar OPD. |
| **Opsi B:** Hanya di `person_identifiers` (tanpa kolom di `persons`) | Sangat murni secara teoritis | Setiap pencarian NIK & join OPD wajib melakukan 2x join; memperlambat query dashboard & pencarian cepat. |
| **Opsi C (DIREKOMENDASIKAN — Hybrid):** `persons.primary_nik` (canonical active NIK, partial unique) + `person_identifiers` (riwayat & multi-ID) | Lookup O(1) via `persons.primary_nik`, sekaligus menyimpan histori koreksi NIK, NIK sementara lama, dan ID lintas OPD secara audit-compliant. | Perlu sinkronisasi atomik saat `primary_nik` diubah (mudah dijaga via `PersonIdentityService` dalam DB transaction). |

### 3.2 Penanganan Data Kosong / Belum Terisi (`NULL` vs Status Khusus)

Karena banyak field bersifat sparse (PBB 6,9%, PDAM 0,2%, No HP 4,7%, Sertifikasi 0,04%):
- **Atribut Opsional (Contoh: `major`, `occupation_type`, `pbb_notes`):** Cukup menggunakan `NULL` (tidak perlu membuat baris di tabel anak jika array kosong, misal tidak membuat baris `person_credentials` jika `riwayat_pelatihan = []`).
- **Status Ketersediaan / Verifikasi Domain (Contoh: NIK, Integrasi OPD, PBB):** Menggunakan kolom status eksplisit (`verification_status` / `status`):
  - `not_provided` — belum diisi / belum tersedia di lapangan.
  - `not_applicable` — tidak berlaku (misal bangunan non-hunian untuk KK, atau anak balita untuk pekerjaan).
  - `unverified` — terisi dari survei lapangan, belum diverifikasi sumber otoritatif.
  - `not_found_in_source` — sudah dicek ke OPD tetapi tidak ditemukan (HTTP 404).
  - `verified` — cocok dan terverifikasi oleh OPD otoritatif (Dukcapil/Bapenda/PDAM).
  - `conflict` — terdapat perbedaan antara sumber lapangan dan sumber OPD (memicu entri di `person_data_conflicts`).
  - `deprecated` / `superseded` — data historis yang sudah tidak berlaku.

---

## 4. Arsitektur Data Provenance & Resolusi Konflik

Setiap tabel domain baru dan tabel integrasi OPD membawa standar kolom provenance (sesuai relevansi):
- `source_type` (`surveyor`, `opd_api`, `opd_excel`, `opd_callback`, `admin_manual`, `system_migration`)
- `source_id` (ID `opd_data_sources` jika berasal dari OPD, atau `forms.id` jika dari survei)
- `source_record_id` (misal `form_answers.id`, `opd_sync_runs.id`, atau external ID dari OPD)
- `observed_at` (waktu fakta diamati di lapangan / ditarik dari OPD)
- `effective_from` / `effective_to` (masa berlaku administratif untuk data temporal)
- `verification_status` (`unverified`, `verified`, `conflict`, `superseded`)

**Kebijakan Validasi Sumber (Source Trust Hierarchy — Rekomendasi):**
1. **Identitas Dasar (NIK, Nama, Tgl Lahir, JK):** Dukcapil (jika terhubung) > Verifikasi Admin Kecamatan/Kelurahan > Input Surveyor > OPD Sekunder.
2. **Domisili Aktual Lapangan:** Survei Terverifikasi Terbaru > Input Surveyor Terbaru > Alamat KTP/OPD.
3. **Status PBB / NOP:** Bapenda API (`bapenda-nop`) > Input Surveyor (`verifikasi_data_pbb`).
4. **Status Sambungan Air:** PDAM API > Input Surveyor (`verifikasi_data_pdam`).
5. **Konflik:** Jika sumber dengan prioritas setara atau berbeda menghasilkan nilai berbeda pada atribut kunci (`full_name`, `birth_date`, `nik`, `pbb_nop`), sistem **TIDAK otomatis menimpa** secara diam-diam, melainkan membuat tiket pada `person_data_conflicts` agar diverifikasi oleh admin berwenang.

---

## 5. Keputusan Desain Final (Terkonfirmasi via Architecture Review)

Seluruh keputusan desain utama telah dikunci bersama stakeholder:

1. **Kebijakan NIK OPD Belum Disurvei (`NOT_EXIST`):** **Tidak** auto-create di `persons`. Record tetap disimpan di `opd_dataset_records` dengan `opd_person_matches (match_status = 'unmatched')` dan otomatis tertaut (`unmatched → matched`) ketika NIK tersebut terdata di survei lapangan.
2. **Identitas Bangunan (`buildings`) & Survei Ulang:** Saat backfill, `1 form_answers = 1 buildings`. Ke depan, survei ulang mendukung pemilihan `building_id` eksplisit dari peta/mobile, disertai deteksi otomatis kandidat bangunan terdekat (radius ≤ 10m + `kelurahan_id` sama) untuk review admin tanpa auto-merge diam-diam.
3. **Perpindahan Domisili & Raw JSON `form_answers`:** Mutasi JSON `form_answers.answers` lama saat perpindahan NIK tetap dipertahankan seperti perilaku eksisting agar query JSONB & Materialized View lama tetap konsisten 100%, **sambil** mencatat histori relasional terstruktur di `person_domicile_histories` dan `kk_anggotas (is_current)`.
4. **Enkripsi PII (NIK & No KK):** Menggunakan **enkripsi level aplikasi AES-256** pada `primary_nik` dan `no_kk` (serta `person_identifiers`, `extracted_nik`, `matched_nik`), dipasangkan dengan **blind index HMAC-SHA256 (`*_hash CHAR(64)`)** untuk exact-match/unique constraint dan kolom `*_masked` (`1471********0001`) untuk tampilan tabel cepat tanpa dekripsi massal.
5. **Transisi `integrasi_data_opd`:** Migrasi penuh ke `opds` + `opd_datasets` + `opd_dataset_records` & `opd_person_matches`, lalu mengganti `integrasi_data_opd` menjadi **PostgreSQL Compatibility VIEW** (tanpa dual-write).
