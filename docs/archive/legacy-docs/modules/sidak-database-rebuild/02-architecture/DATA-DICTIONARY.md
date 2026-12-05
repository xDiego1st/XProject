# Data Dictionary — Final SIDAK Database Architecture

## 1. Tabel `forms`
Menyimpan master konfigurasi layanan dan pendataan dinamis.

| Kolom | Tipe Data | Nullable | Keterangan |
|---|---|---|---|
| `id` | BIGINT PK | NO | Auto-increment primary key |
| `name` | VARCHAR(255) | NO | Nama layanan / form |
| `slug` | VARCHAR(255) | NO | Unique slug identifier (misal: `data-warga-pku`) |
| `description` | TEXT | YES | Deskripsi kegunaan form |
| `settings` | JSONB | YES | Konfigurasi tambahan form (spatial_enabled, anomaly_enabled, dll.) |
| `is_active` | BOOLEAN | NO | Default: `true`. Status keaktifan layanan |
| `created_at` | TIMESTAMP | YES | Waktu dibuat |
| `updated_at` | TIMESTAMP | YES | Waktu diubah |

---

## 2. Tabel `form_sections`
Menyimpan bagian/section kelompok pertanyaan form.

| Kolom | Tipe Data | Nullable | Keterangan |
|---|---|---|---|
| `id` | BIGINT PK | NO | Auto-increment primary key |
| `form_id` | BIGINT FK | NO | Relasi ke `forms.id` ON DELETE CASCADE |
| `title` | VARCHAR(255) | NO | Judul section |
| `description` | TEXT | YES | Petunjuk pengisian section |
| `custom_conditions` | JSON | YES | Logic kondisi tampilan section |
| `ordering` | INTEGER | NO | Urutan tampilan section (default: 0) |
| `is_repeatable` | BOOLEAN | NO | Apakah section ini dapat diulang (repeater) |
| `created_at` | TIMESTAMP | YES | Waktu dibuat |
| `updated_at` | TIMESTAMP | YES | Waktu diubah |

---

## 3. Tabel `form_fields`
Menyimpan definisi field atau input pertanyaan dalam section.

| Kolom | Tipe Data | Nullable | Keterangan |
|---|---|---|---|
| `id` | BIGINT PK | NO | Auto-increment primary key |
| `form_section_id` | BIGINT FK | YES | Relasi ke `form_sections.id` ON DELETE CASCADE |
| `parent_field_id` | BIGINT FK | YES | Relasi hierarkis ke `form_fields.id` (nested repeater/group) |
| `field_key` | VARCHAR(255) | NO | Key path JSON pada jawaban (index) |
| `field_type` | VARCHAR(50) | NO | Tipe data abstraksi (`string`, `int`, `enum`, `json`) |
| `input_name` | VARCHAR(255) | NO | Label UI pertanyaan |
| `input_type` | VARCHAR(50) | NO | Komponen input (`text`, `select`, `repeater`, `map_picker`, `file`, dll.) |
| `input_desc` | TEXT | YES | Deskripsi / petunjuk input |
| `placeholder` | VARCHAR(255) | YES | Placeholder teks input |
| `rules` | VARCHAR(255) | YES | Aturan validasi Laravel (misal: `required|numeric`) |
| `is_repeatable` | BOOLEAN | NO | Apakah input berupa multi-baris |
| `min_rows` | INTEGER | YES | Minimal baris repeater |
| `max_rows` | INTEGER | YES | Maksimal baris repeater |
| `is_searchable` | BOOLEAN | NO | Apakah diikutsertakan dalam quick search |
| `options` | JSON | YES | Pilihan dropdown / enum options |
| `layout_config` | JSON | YES | Konfigurasi kolom grid (misal: `col-md-6`) |
| `custom_conditions` | JSON | YES | Aturan kondisional show/hide |
| `action_buttons` | JSON | YES | Tombol aksi custom (seperti Generate NIK) |
| `depends_on` | VARCHAR(255) | YES | Ketergantungan ke field lain |
| `ordering` | INTEGER | NO | Urutan field dalam section |
| `created_at` | TIMESTAMP | YES | Waktu dibuat |
| `updated_at` | TIMESTAMP | YES | Waktu diubah |

---

## 4. Tabel `form_answers`
Tabel utama yang menyimpan data hasil pengisian form.

| Kolom | Tipe Data | Nullable | Keterangan |
|---|---|---|---|
| `id` | BIGINT PK | NO | Auto-increment primary key |
| `form_id` | BIGINT FK | NO | Relasi ke `forms.id` ON DELETE CASCADE |
| `created_by` | BIGINT FK | YES | Relasi ke `users.id` (petugas pembuat) ON DELETE SET NULL |
| `answers` | JSONB | NO | Data seluruh jawaban kuesioner |
| `logs` | JSON | YES | Log ringkas mutasi sistem |
| `created_at` | TIMESTAMP | YES | Waktu submit |
| `updated_at` | TIMESTAMP | YES | Waktu update terakhir |
| `deleted_at` | TIMESTAMP | YES | Soft deletes timestamp |

---

## 5. Tabel `form_answer_locations`
Menyimpan atribut spasial, koordinat, dan wilayah administratif jawaban.

| Kolom | Tipe Data | Nullable | Keterangan |
|---|---|---|---|
| `id` | BIGINT PK | NO | Auto-increment primary key |
| `form_answer_id` | BIGINT FK | NO | UNIQUE relasi ke `form_answers.id` ON DELETE CASCADE |
| `form_id` | BIGINT FK | NO | Relasi ke `forms.id` ON DELETE CASCADE |
| `kelurahan_id` | BIGINT FK | YES | Relasi ke `kelurahan.id` ON DELETE SET NULL |
| `kecamatan_id` | BIGINT FK | YES | Relasi ke `kecamatan.id` ON DELETE SET NULL |
| `koordinat` | VARCHAR(255) | YES | String koordinat teks format `lat,lng` |
| `latitude` | NUMERIC(10,8)| YES | Garis lintang WGS84 |
| `longitude` | NUMERIC(11,8)| YES | Garis bujur WGS84 |
| `point_koordinat` | GEOGRAPHY(Point,4326) | YES | Titik koordinat spasial PostGIS (GiST Indexed) |
| `rw` | VARCHAR(10) | YES | Nomor RW |
| `rt` | VARCHAR(10) | YES | Nomor RT |
| `alamat` | TEXT | YES | String alamat lengkap |
| `created_at` | TIMESTAMP | YES | Waktu pencatatan |
| `updated_at` | TIMESTAMP | YES | Waktu update |

---

## 6. Tabel `form_answer_blocks`
Menyimpan relasi antara hasil jawaban form dengan poligon blok peta.

| Kolom | Tipe Data | Nullable | Keterangan |
|---|---|---|---|
| `id` | BIGINT PK | NO | Auto-increment primary key |
| `form_answer_id` | BIGINT FK | NO | Relasi ke `form_answers.id` ON DELETE CASCADE |
| `form_id` | BIGINT FK | NO | Relasi ke `forms.id` ON DELETE CASCADE |
| `map_block_id` | BIGINT FK | NO | Relasi ke `map_blocks.id` ON DELETE CASCADE |
| `created_at` | TIMESTAMP | YES | Waktu dibuat |
| `updated_at` | TIMESTAMP | YES | Waktu diubah |

---

## 7. Tabel `form_statuses`
Master status tahapan alur verifikasi dinamis masing-masing form.

| Kolom | Tipe Data | Nullable | Keterangan |
|---|---|---|---|
| `id` | BIGINT PK | NO | Auto-increment primary key |
| `form_id` | BIGINT FK | NO | Relasi ke `forms.id` ON DELETE CASCADE |
| `key` | VARCHAR(100) | NO | Key status unik per form (misal: `diajukan`, `verifikasi_kelurahan`) |
| `category` | VARCHAR(50) | YES | Kategori: `diajukan`, `diproses`, `selesai`, `cancel` |
| `label` | VARCHAR(150) | NO | Label status untuk UI |
| `desc` | TEXT | YES | Keterangan tahapan status |
| `color` | VARCHAR(50) | NO | Warna badge (primary, success, info, warning, danger) |
| `icon` | VARCHAR(100) | YES | Icon CSS / FontAwesome / Nioicon |
| `order` | INTEGER | NO | Urutan tahapan SOP |
| `is_initial` | BOOLEAN | NO | Apakah merupakan status awal saat form disubmit (default: false) |
| `is_final` | BOOLEAN | NO | Apakah merupakan status akhir penyelesaian (default: false) |
| `is_rejection` | BOOLEAN | NO | Apakah merupakan status kondisi ditolak (default: false) |
| `created_at` | TIMESTAMP | YES | Waktu dibuat |
| `updated_at` | TIMESTAMP | YES | Waktu diubah |

---

## 8. Tabel `form_status_transitions`
Menyimpan konfigurasi transisi status dan hak akses peran (role permissions).

| Kolom | Tipe Data | Nullable | Keterangan |
|---|---|---|---|
| `id` | BIGINT PK | NO | Auto-increment primary key |
| `form_id` | BIGINT FK | NO | Relasi ke `forms.id` ON DELETE CASCADE |
| `from_status_id` | BIGINT FK | YES | Relasi ke `form_statuses.id` (null = status awal) |
| `to_status_id` | BIGINT FK | NO | Relasi ke `form_statuses.id` |
| `action_key` | VARCHAR(100) | NO | Identifier aksi (misal: `verify_kelurahan`, `reject`) |
| `action_name` | VARCHAR(150) | NO | Label tombol aksi (misal: `Verifikasi Kelurahan`) |
| `allowed_roles` | JSON | YES | Array role yang berwenang (misal: `["SUPER-ADMIN", "ADMIN-KELURAHAN"]`) |
| `requires_note` | BOOLEAN | NO | Wajib mengisi alasan tindakan (misal penolakan) |
| `requires_scope_check`| BOOLEAN | NO | Validasi kecocokan wilayah aktor (kelurahan/kecamatan) |
| `is_active` | BOOLEAN | NO | Status keaktifan transisi (default: true) |
| `order` | INTEGER | NO | Urutan aksi |
| `created_at` | TIMESTAMP | YES | Waktu dibuat |
| `updated_at` | TIMESTAMP | YES | Waktu diubah |

---

## 9. Tabel `form_answer_workflow_states`
Menyimpan kondisi status terkini dari setiap jawaban pengisian form.

| Kolom | Tipe Data | Nullable | Keterangan |
|---|---|---|---|
| `id` | BIGINT PK | NO | Auto-increment primary key |
| `form_answer_id` | BIGINT FK | NO | UNIQUE relasi ke `form_answers.id` ON DELETE CASCADE |
| `form_id` | BIGINT FK | NO | Relasi ke `forms.id` ON DELETE CASCADE |
| `current_status_id`| BIGINT FK | YES | Relasi ke `form_statuses.id` ON DELETE SET NULL |
| `status_key` | VARCHAR(100) | NO | Key status saat ini (index) |
| `status_code` | INTEGER | NO | Kode numerik untuk kompatibilitas mobile (`1=Diajukan, 2=Kelurahan, 3=Kecamatan`) |
| `is_rejected` | BOOLEAN | NO | Apakah pengajuan sedang dalam status penolakan |
| `rejection_note` | TEXT | YES | Catatan/alasan penolakan dari verifikator |
| `rejection_stage`| VARCHAR(100) | YES | Tahapan penolakan (`kelurahan`, `kecamatan`, `admin`) |
| `last_actor_id` | BIGINT FK | YES | User ID yang melakukan tindakan terakhir |
| `last_actor_name`| VARCHAR(150) | YES | Snapshot nama aktor terakhir |
| `last_actor_role`| VARCHAR(100) | YES | Snapshot role aktor terakhir |
| `last_action` | VARCHAR(100) | YES | Aksi terakhir yang dijalankan |
| `last_action_at` | TIMESTAMP | YES | Waktu tindakan terakhir |
| `created_at` | TIMESTAMP | YES | Waktu dibuat |
| `updated_at` | TIMESTAMP | YES | Waktu diubah |

---

## 10. Tabel `form_answer_workflow_histories`
Catatan riwayat tindakan persetujuan, penolakan, atau reset yang bersifat kekal (*immutable*).

| Kolom | Tipe Data | Nullable | Keterangan |
|---|---|---|---|
| `id` | BIGINT PK | NO | Auto-increment primary key |
| `form_answer_id` | BIGINT FK | NO | Relasi ke `form_answers.id` ON DELETE CASCADE |
| `form_id` | BIGINT FK | NO | Relasi ke `forms.id` ON DELETE CASCADE |
| `from_status_id` | BIGINT | YES | Status ID asal |
| `to_status_id` | BIGINT | YES | Status ID tujuan |
| `from_status_key`| VARCHAR(100) | YES | Key status asal |
| `to_status_key` | VARCHAR(100) | YES | Key status tujuan |
| `action` | VARCHAR(100) | NO | Nama aksi yang dieksekusi |
| `action_message` | TEXT | YES | Pesan deskriptif audit trail |
| `actor_id` | BIGINT | YES | User ID aktor pelaksana tindakan |
| `actor_name` | VARCHAR(150) | YES | Nama aktor pelaksana tindakan |
| `actor_role` | VARCHAR(100) | YES | Role aktor saat melakukan aksi |
| `meta` | JSONB | YES | Metadata tambahan (alasan, kelurahan, kecamatan, IP, dll.) |
| `created_at` | TIMESTAMP | NO | Waktu eksekusi aksi audit |

---

## 11. Tabel `form_anomaly_rules` & `form_answer_anomalies`
Konfigurasi aturan dan hasil pemeriksaan anomali data form.

### `form_anomaly_rules`
| Kolom | Tipe Data | Nullable | Keterangan |
|---|---|---|---|
| `id` | BIGINT PK | NO | Auto-increment primary key |
| `form_id` | BIGINT FK | NO | Relasi ke `forms.id` ON DELETE CASCADE |
| `name` | VARCHAR(255) | NO | Nama aturan anomali |
| `rule_type` | VARCHAR(100) | NO | Tipe aturan (`spatial_boundary`, `duplicate_field`, `conditional_mismatch`) |
| `field_key` | VARCHAR(255) | YES | Field target pemeriksaan |
| `parameters` | JSONB | YES | Parameter konfigurasi aturan |
| `severity` | VARCHAR(50) | NO | Tingkat keparahan (`info`, `warning`, `critical`) |
| `is_active` | BOOLEAN | NO | Keaktifan aturan |
| `created_at` | TIMESTAMP | YES | Waktu dibuat |
| `updated_at` | TIMESTAMP | YES | Waktu diubah |

### `form_answer_anomalies`
| Kolom | Tipe Data | Nullable | Keterangan |
|---|---|---|---|
| `id` | BIGINT PK | NO | Auto-increment primary key |
| `form_answer_id` | BIGINT FK | NO | Relasi ke `form_answers.id` ON DELETE CASCADE |
| `form_id` | BIGINT FK | NO | Relasi ke `forms.id` ON DELETE CASCADE |
| `anomaly_rule_id`| BIGINT FK | YES | Relasi ke `form_anomaly_rules.id` ON DELETE SET NULL |
| `rule_type` | VARCHAR(100) | NO | Tipe anomali |
| `kelurahan_id` | BIGINT FK | YES | Relasi kelurahan tercatat |
| `detected_kelurahan_id`| BIGINT FK | YES | Relasi kelurahan hasil kalkulasi spasial ST_Contains |
| `reason` | TEXT | NO | Deskripsi indikasi anomali |
| `severity` | VARCHAR(50) | NO | Tingkat keparahan (default: `warning`) |
| `is_ignored` | BOOLEAN | NO | Apakah anomali diabaikan oleh verifikator |
| `ignored_by` | BIGINT FK | YES | User ID yang mengabaikan anomali |
| `ignored_at` | TIMESTAMP | YES | Waktu pengabaian anomali |
| `point_koordinat`| GEOGRAPHY(Point,4326) | YES | Titik koordinat spasial anomali |
| `created_at` | TIMESTAMP | YES | Waktu terdeteksi |
| `updated_at` | TIMESTAMP | YES | Waktu diubah |

---

## 12. Tabel `data_import_batches`
Mencatat proses batch migrasi dan restore dari backup Surveyor secara idempoten dan terukur.

| Kolom | Tipe Data | Nullable | Keterangan |
|---|---|---|---|
| `id` | BIGINT PK | NO | Auto-increment primary key |
| `batch_uuid` | UUID | NO | UUID unik batch proses migrasi |
| `source_type` | VARCHAR(50) | NO | Sumber (`staging_database`, `dump_file`) |
| `source_name` | VARCHAR(255) | NO | Nama database / file sumber |
| `source_checksum` | VARCHAR(64) | YES | SHA-256 hash sumber data |
| `status` | VARCHAR(50) | NO | `pending`, `processing`, `completed`, `failed`, `dry_run` |
| `total_source_records` | JSONB | YES | Rekap jumlah baris pada database sumber |
| `total_imported_records`| JSONB | YES | Rekap jumlah baris berhasil dimigrasikan |
| `total_skipped_records` | JSONB | YES | Rekap jumlah baris yang dilewati |
| `total_failed_records` | JSONB | YES | Rekap jumlah baris gagal |
| `mapping_version` | VARCHAR(50) | NO | Versi aturan pemetaan skema |
| `error_details` | JSONB | YES | Log error detail jika terjadi kegagalan |
| `summary_report` | TEXT | YES | Laporan teks ringkasan akhir |
| `started_at` | TIMESTAMP | YES | Waktu mulai proses |
| `completed_at` | TIMESTAMP | YES | Waktu selesai proses |
| `created_at` | TIMESTAMP | YES | Waktu dibuat |
| `updated_at` | TIMESTAMP | YES | Waktu diubah |
