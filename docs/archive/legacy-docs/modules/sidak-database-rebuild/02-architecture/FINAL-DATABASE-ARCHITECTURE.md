# Final Database Architecture

## 1. Prinsip Desain Universal Dynamic Form
Arsitektur database SIDAK dibangun di atas prinsip pemisahan tanggung jawab (*separation of concerns*) yang ketat:
1. **Definisi Form Dinamis Generik**: Menggunakan keluarga tabel `forms`, `form_sections`, dan `form_fields`. Tidak ada kolom spesifik `data-warga-pku` pada tabel-tabel ini.
2. **Entitas Jawaban Bersih**: Tabel `form_answers` hanya menyimpan payload kuesioner generik (`answers` bertipe `JSONB`), relasi ke form, pembuat (`created_by`), serta audit log.
3. **Pemisahan Domain Spasial**: Kebutuhan spasial (seperti koordinat, titik PostGIS, batas wilayah, poligon blok) ditempatkan pada tabel ekstensi:
   - `form_answer_locations`
   - `form_answer_blocks`
4. **Pemisahan Status & Workflow**:
   - Master status dinamis: `form_statuses`
   - Transisi status & perizinan role: `form_status_transitions`
   - Status terkini masing-masing jawaban: `form_answer_workflow_states`
   - Riwayat mutasi status yang *immutable*: `form_answer_workflow_histories`
5. **Universal Anomaly Engine**:
   - Konfigurasi aturan anomali per form: `form_anomaly_rules`
   - Hasil deteksi anomali: `form_answer_anomalies`
6. **Audit & Idempotensi Impor Backup**:
   - Pencatatan batch migrasi/restore: `data_import_batches`

---

## 2. Tabel Inti dan Relasi (Entity Overview)

### A. Core Dynamic Form
- `forms` (PK: `id`)
  - 1-to-N -> `form_sections` (`form_id`)
  - 1-to-N -> `form_statuses` (`form_id`)
  - 1-to-N -> `form_status_transitions` (`form_id`)
  - 1-to-N -> `form_answers` (`form_id`)
  - 1-to-N -> `form_anomaly_rules` (`form_id`)
- `form_sections` (PK: `id`, FK: `form_id`)
  - 1-to-N -> `form_fields` (`form_section_id`)
- `form_fields` (PK: `id`, FK: `form_section_id`, self-FK: `parent_field_id`)
- `form_answers` (PK: `id`, FK: `form_id`, FK: `created_by` -> `users.id`)
  - 1-to-1 -> `form_answer_locations` (`form_answer_id`)
  - 1-to-1 -> `form_answer_workflow_states` (`form_answer_id`)
  - 1-to-N -> `form_answer_workflow_histories` (`form_answer_id`)
  - 1-to-N -> `form_answer_blocks` (`form_answer_id`)
  - 1-to-N -> `form_answer_anomalies` (`form_answer_id`)
  - 1-to-N -> `kk_anggotas` (`survey_answer_id` / `form_answer_id`)

### B. Spasial & Blok
- `form_answer_locations` (PK: `id`, FK: `form_answer_id` [UNIQUE], FK: `kelurahan_id`, FK: `kecamatan_id`)
  - Mengandung tipe PostGIS `geography(Point, 4326)` dengan spatial index GiST.
- `map_blocks` (PK: `id`)
  - Mengandung tipe PostGIS `geometry(MultiPolygon, 4326)` dengan spatial index GiST.
- `form_answer_blocks` (PK: `id`, FK: `form_answer_id`, FK: `form_id`, FK: `map_block_id`)

### C. Workflow & Status
- `form_statuses` (PK: `id`, FK: `form_id`, UNIQUE: `['form_id', 'key']`)
- `form_status_transitions` (PK: `id`, FK: `form_id`, FK: `from_status_id`, FK: `to_status_id`)
- `form_answer_workflow_states` (PK: `id`, FK: `form_answer_id` [UNIQUE], FK: `form_id`, FK: `current_status_id`)
- `form_answer_workflow_histories` (PK: `id`, FK: `form_answer_id`, FK: `form_id`, FK: `actor_id`)

### D. Anomaly Engine
- `form_anomaly_rules` (PK: `id`, FK: `form_id`)
- `form_answer_anomalies` (PK: `id`, FK: `form_answer_id`, FK: `form_id`, FK: `kelurahan_id`, FK: `detected_kelurahan_id`)

---

## 3. Strategi Indexing & Optimasi Query
1. **JSONB Indexing pada `form_answers`**:
   - Indeks path fungsional B-Tree pada data kependudukan Data Warga:
     - `((answers->'informasi_alamat'->>'kecamatan'))`
     - `((answers->'informasi_alamat'->>'kelurahan'))`
     - `((answers->'informasi_alamat'->>'rw'))`
     - `((answers->'informasi_alamat'->>'rt'))`
2. **Spatial Indexing GiST**:
   - `form_answer_locations.point_koordinat` USING GIST
   - `map_blocks.geom` USING GIST
   - `kelurahan_boundaries.geom` USING GIST
   - `form_answer_anomalies.point_koordinat` USING GIST
3. **Composite Workflow Indexes**:
   - `form_answer_workflow_states(form_id, status_code, is_rejected)`
   - `form_answer_workflow_states(form_id, status_key, is_rejected)`
   - `form_answer_locations(form_id, kelurahan_id, rw, rt)`
