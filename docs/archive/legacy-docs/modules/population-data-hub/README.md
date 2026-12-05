# PRD Teknis — Database Re-Architecture & Population Data Hub (SIDAK Pekanbaru)

> **Status Dokumen:** Draft Final untuk Review & Persetujuan Arsitektur  
> **Tanggal Audit:** 21 November 2026  
> **Target Sistem:** Project Surveyor / SIDAK Pemerintah Kota Pekanbaru (Laravel + PostgreSQL + PostGIS)  
> **Ruang Lingkup Fase Ini:** Audit Menyeluruh, Perancangan Arsitektur, Strategi Migrasi, dan Spesifikasi Teknis (Tanpa Modifikasi Database/Kode Produksi)

---

## 1. Latar Belakang

Aplikasi **Surveyor / SIDAK Kota Pekanbaru** telah berhasil menghimpun **72.331** rekaman survei lapangan (`71.424` aktif, `907` soft-deleted) pada formulir *Pendataan Terpadu Masyarakat Pekanbaru* (`form_id = 1`, slug `data-warga-pku`), yang mencakup **53.058** Kartu Keluarga (`kks`), **174.309** baris anggota keluarga (`173.205` aktif pada `kk_anggotas`), dan **9.264** rekaman hasil integrasi lintas OPD (`integrasi_data_opd` dari Bapenda dan Dinkes).

Sebelumnya, proyek ini telah menyelesaikan fase *SIDAK Complete Database Rebuild & Modernization* (`docs/modules/sidak-database-rebuild/`) yang menstandarkan `survey_answers` menjadi `form_answers` beserta tabel ekstensi spasial (`form_answer_locations`, `form_answer_blocks`), workflow (`form_answer_workflow_states`, `form_answer_workflow_histories`), dan anomali (`form_answer_anomalies`).

Namun, seiring visi Pemerintah Kota Pekanbaru untuk menjadikan SIDAK sebagai **Population Data Hub (Pusat Data Penduduk Terpadu)** lintas Organisasi Perangkat Daerah (OPD), arsitektur *form-centric* saat ini tidak lagi memadai.

---

## 2. Permasalahan Kritis Hasil Audit

Ringkasan temuan faktual dari audit database aktual dan source code (detail lengkap di [DATABASE_AUDIT.md](./DATABASE_AUDIT.md) dan [SOURCE_CODE_AUDIT.md](./SOURCE_CODE_AUDIT.md)):

1. **Tidak Ada Entitas Master Penduduk (`persons`) Berbasis NIK** — Identitas penduduk tersebar di `kk_anggotas` (173.205 baris aktif dengan 17 NIK duplikat, 4.279 NIK sementara), `integrasi_data_opd` (hanya berelasi longgar lewat string `nik`, terdapat 41 NIK `NOT_EXIST` yang belum ada di `kk_anggotas`), dan JSON `form_answers.answers`.
2. **Pencampuran 5 Domain dalam Satu Tabel `kk_anggotas`** — Tabel `kk_anggotas` mencampur identitas personal, kontak, keanggotaan KK, alamat/domisili (teks mentah tanpa FK `kelurahan_id`/`kecamatan_id`), dan profil sosial-ekonomi/riwayat kerja/pelatihan/sertifikasi (JSONB). Kolom `tgl_lahir` bertipe `VARCHAR(255)` dengan format campur aduk (`148.612` DD-MM-YYYY, `24.586` YYYY-MM-DD, `7` format tak standar).
3. **Redundansi Kolom `survey_answer_id` vs `form_answer_id`** — Terjadi pada 3 tabel (`kk_anggotas`, `building_owner_records`, `integrasi_opd_search_index`). Pada `kk_anggotas`, `174.233` baris identik dan `76` baris keduanya NULL (`17` aktif, `59` soft-deleted). Selain itu, command `survey:sync-kk` hanya menulis `survey_answer_id` (melewati mutator Eloquent) sehingga berisiko mengosongkan `form_answer_id`.
4. **Domain Bangunan & Kepemilikan Tidak Berfungsi** — Tabel `building_owners` dan `building_owner_records` berisi **0 baris** meskipun terdapat **24.878** record survei dengan `informasi_bangunan.nik_kepemilikan_bangunan`, disebabkan bug pembacaan key root JSON di `SurveyHelper::syncBuildingOwnership()`. Selain itu, **6.882 bangunan** dihuni oleh ≥ 2 KK (`3.301` ber-2 KK, `3.581` ber-≥3 KK), membuktikan bahwa bangunan dan keluarga harus dipisahkan.
5. **Mutasi Destruktif Data Raw Survei & Riwayat Tidak Terstruktur** — `SurveyHelper::moveNikToNewSurvey()` memodifikasi JSON `form_answers.answers` milik survei lama ketika warga pindah, menghilangkan integritas bukti historis lapangan. Riwayat domisili hanya disimpan sebagai teks bebas dalam JSONB `kk_anggotas.riwayat_menetap`, dan `survey:sync-kk --fresh` melakukan `TRUNCATE ... CASCADE` yang menghapus seluruh riwayat.
6. **Sinkronisasi Non-Idempoten & Tanpa Tracking** — Sinkronisasi KK berjalan sinkron di dalam controller/Livewire tanpa tabel status sinkronisasi, tanpa mekanisme retry, dan pada `SyncKKFromSurveyAnswer` pencocokan non-fresh menggunakan `array_shift` posisional bukan kunci `nik`.
7. **Integrasi OPD Belum Menyimpan Histori Perubahan & Resolusi Konflik** — `integrasi_data_opd` menimpa payload lama setiap kali re-sync (`ON CONFLICT (nik, opd_id) DO UPDATE`), sehingga perubahan status PBB/bansos antar waktu tidak terlacak dan konflik data antar sumber (Surveyor vs OPD) belum memiliki mekanisme tata kelola.

---

## 3. Tujuan Re-Architecture

1. Membangun **Master Penduduk Terpusat (`persons`)** berbasis NIK dengan dukungan histori identitas (`person_identifiers`), NIK sementara (`temporary_niks`), dan tata kelola duplikasi/merge.
2. Memisahkan domain data secara bersih dan proporsional: **Population & Identity**, **Household & Family**, **Building & Address**, **Survey & Form**, **Cross-OPD Integration**, serta **History & Data Governance**.
3. Menghapus redundansi kolom `survey_answer_id` secara aman dan menstandarkan seluruh referensi ke `form_answer_id`.
4. Mempertahankan `form_answers` sebagai **Immutable Raw Survey Ledger** dan membangun pipeline sinkronisasi yang **idempoten, transaksional, dapat di-retry, dan dapat direkonsiliasi**.
5. Menyediakan **Data Provenance** dan **Temporal History** (domisili, keanggotaan KK, pendidikan, pekerjaan, perubahan data OPD) tanpa mengorbankan performa dashboard, GIS/PostGIS, dan API mobile.
6. Menjamin **Zero Data Loss** dan **Backward Compatibility** penuh selama migrasi bertahap terhadap data produksi.

---

## 4. Arsitektur yang Direkomendasikan (Ringkasan Eksekutif)

Arsitektur baru menggunakan pola **Layered Population Data Hub**:

- **Layer 1 — Raw Capture & Verification (Dipertahankan):** `forms`, `form_sections`, `form_fields`, `form_answers`, `form_answer_locations`, `form_answer_blocks`, `form_answer_anomalies`, `form_answer_workflow_states`, `form_answer_workflow_histories`, `media`, `map_blocks`, `kelurahan_boundaries`, `regional_rws`.
- **Layer 2 — Golden Master Population (Baru):** `persons`, `person_identifiers`, `person_contacts`, `person_educations`, `person_employments`, `person_credentials`, `person_domicile_histories`, `person_data_conflicts`.
- **Layer 3 — Household & Building Domain (Dikembangkan & Baru):** `kks` (evolved), `kk_anggotas` (evolved dengan `person_id` & temporal history, hapus `survey_answer_id`), `buildings` (baru), `building_ownerships` (baru, menggantikan `building_owners` & `building_owner_records` yang kosong).
- **Layer 4 — Dynamic Multi-OPD & Multi-Dataset Integration Hub (Direvisi — Zero Hardcoded OPD Tables):** `opds` (provider), `opd_datasets` (dataset registry), `opd_dataset_connections` (API/Excel/Webhook channel), `opd_dataset_schemas` & `opd_dataset_fields` (dynamic schema versioning & canonical mapping), `opd_ingestion_batches`, `opd_dataset_records` & `opd_dataset_record_histories` (raw+mapped JSONB + versioned history), serta `opd_person_matches` (NIK matching engine lintas dataset). Tabel eksisting `opd_data_sources`, `integrasi_data_opd`, `integrasi_opd_search_index` (hapus `survey_answer_id`), `opd_sync_runs`, dan `opd_callback_events` dipertahankan untuk kompatibilitas & indexing facet GIS. Detail lengkap di [OPD_MULTI_DATASET_ARCHITECTURE.md](./OPD_MULTI_DATASET_ARCHITECTURE.md).
- **Layer 5 — Synchronization & Reconciliation Control (Baru):** `survey_sync_logs` untuk idempotensi, pelacakan kegagalan, retry, dan rekonsiliasi.

---

## 5. Prinsip Desain

1. **NIK sebagai Business Key, `person_id` sebagai Surrogate Key Internal** — Menghindari masalah ketika NIK sementara (`00...`) diganti NIK resmi atau dikoreksi.
2. **Pragmatic 3NF (Bukan Over-Normalization)** — Hanya membuat tabel baru jika memiliki identitas entitas sendiri, relasi 1-to-N, kebutuhan histori temporal, atau domain OPD independen.
3. **Immutable Raw Survey** — `form_answers.answers` tidak lagi dimutasi untuk perpindahan warga; perpindahan dikelola di `person_domicile_histories` dan `kk_anggotas`.
4. **Provenance First** — Setiap atribut lintas sumber membawa asal (`source_type`, `source_record_id`, `observed_at`, `verification_status`).
5. **Expand → Backfill → Verify → Dual-Read/Write → Cutover → Contract** — Tidak ada migrasi destruktif sebelum 100% validasi lolos.

---

## 6. Indeks Dokumentasi PRD

| No | Dokumen | Isi Utama |
|---|---|---|
| 01 | [README.md](./README.md) | Ringkasan eksekutif, latar belakang, permasalahan, tujuan, dan peta dokumen |
| 02 | [DATABASE_AUDIT.md](./DATABASE_AUDIT.md) | Audit lengkap tabel, kolom, constraint, index, jumlah record, kualitas data, dan variasi JSON aktual |
| 03 | [SOURCE_CODE_AUDIT.md](./SOURCE_CODE_AUDIT.md) | Audit model, observer, service, job, command, Livewire, API, export, dan dependency map |
| 04 | [CURRENT_ARCHITECTURE.md](./CURRENT_ARCHITECTURE.md) | Arsitektur database & alur sinkronisasi saat ini beserta keterbatasannya |
| 05 | [PROPOSED_ARCHITECTURE.md](./PROPOSED_ARCHITECTURE.md) | Evaluasi domain, perbandingan alternatif desain, dan arsitektur target Population Data Hub |
| 06 | [DATABASE_SCHEMA.md](./DATABASE_SCHEMA.md) | Spesifikasi DDL detail tiap tabel baru & perubahan tabel lama (kolom, tipe, FK, index) |
| 07 | [ERD.md](./ERD.md) | Entity Relationship Diagram (Mermaid) per domain |
| 08 | [DATA_MAPPING.md](./DATA_MAPPING.md) | Pemetaan lengkap seluruh key JSON `form_answers.answers` dan payload OPD ke tabel target |
| 09 | [SYNCHRONIZATION_DESIGN.md](./SYNCHRONIZATION_DESIGN.md) | Arsitektur sinkronisasi idempoten, transaksi, retry, queue, dan rekonsiliasi |
| 10 | [MIGRATION_STRATEGY.md](./MIGRATION_STRATEGY.md) | Rencana migrasi bertahap (Tahap A–E), penghapusan `survey_answer_id`, backfill, dan rollback |
| 11 | [FEATURE_IMPACT_ANALYSIS.md](./FEATURE_IMPACT_ANALYSIS.md) | Matriks dampak seluruh fitur aplikasi, risiko, dan rencana adaptasi |
| 12 | [SECURITY_AND_DATA_GOVERNANCE.md](./SECURITY_AND_DATA_GOVERNANCE.md) | Privasi NIK/KK/HP, RBAC/scope wilayah, enkripsi, audit trail, retensi, dan tata kelola konflik |
| 13 | [IMPLEMENTATION_ROADMAP.md](./IMPLEMENTATION_ROADMAP.md) | Urutan fase implementasi berbasis dependensi dan prioritas risiko |
| 14 | [ACCEPTANCE_CRITERIA.md](./ACCEPTANCE_CRITERIA.md) | Kriteria penerimaan terukur (data integrity, fungsional, performa, keamanan, rollback, 10 skenario multi-dataset) |
| 15 | [OPD_MULTI_DATASET_ARCHITECTURE.md](./OPD_MULTI_DATASET_ARCHITECTURE.md) | Arsitektur dinamis Multi-OPD & Multi-Dataset (API & Excel Engine, Schema Registry, Versioning, NIK Matching, UI) |
| 16 | [UNIFIED_OPD_MASTER_PRD.md](./UNIFIED_OPD_MASTER_PRD.md) | **PRD Redesign Terpadu:** Penggabungan Master Sumber OPD + Dataset Hub (12 Sektor OPD → Multi-Dataset Hybrid API/Excel), Safe Cascade Delete Wajib Konfirmasi Password, & Proteksi Data Sangat Rahasia (DP3A) |
