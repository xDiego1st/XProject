# Database Design & Schema Architecture

Dokumen ini mendokumentasikan skema tabel, indeks, constraint, dan relasi yang mendasari modul Target Tagging Wilayah Dinamis.

---

## 1. Entity-Relationship Diagram (ERD)

```mermaid
erDiagram
    kecamatan ||--o{ regional_rws : "has many"
    kelurahan ||--o{ regional_rws : "has many"
    regional_rws ||--o{ regional_rw_target_histories : "tracks history"
    regional_rws ||--o{ regional_rw_assignments : "assigns to"
    users ||--o{ regional_rw_assignments : "receives assignments"
    users ||--o{ regional_rw_target_histories : "modified by"

    regional_rws {
        bigint id PK
        bigint kecamatan_id FK
        bigint kelurahan_id FK
        varchar rw "001, 002, 008"
        varchar name "RW 008"
        integer target_harian "Nullable target"
        text target_notes
        timestamp target_configured_at
        bigint target_configured_by FK
        boolean is_active "Default true"
        bigint created_by
        bigint updated_by
        timestamps timestamps
    }

    regional_rw_target_histories {
        bigint id PK
        bigint regional_rw_id FK
        integer target_sebelumnya
        integer target_baru
        date effective_date
        date end_date "Nullable for active"
        bigint actor_id FK
        varchar actor_role
        text alasan_perubahan
        jsonb metadata
        timestamps timestamps
    }

    regional_rw_assignments {
        bigint id PK
        bigint regional_rw_id FK
        bigint user_id FK
        integer target_individual "Nullable override"
        date start_date
        date end_date
        boolean is_active "Default true"
        timestamps timestamps
    }
```

---

## 2. Definisi Skema Tabel

### A. Tabel `regional_rws`
Tabel master representasi independen Rukun Warga (RW) di Kota Pekanbaru.

| Kolom | Tipe Data | Nullable | Keterangan |
|---|---|:---:|---|
| `id` | `BIGSERIAL` | Tidak | Primary Key |
| `kecamatan_id` | `BIGINT` | Tidak | Foreign key ke `kecamatan.id` (ON DELETE RESTRICT) |
| `kelurahan_id` | `BIGINT` | Tidak | Foreign key ke `kelurahan.id` (ON DELETE CASCADE) |
| `rw` | `VARCHAR(10)` | Tidak | Kode RW ternormalisasi 3 digit (e.g. `'001'`, `'008'`) |
| `name` | `VARCHAR(100)` | Ya | Nama identitas RW (e.g. `'RW 008 Bina Mandiri'`) |
| `target_harian` | `INTEGER` | Ya | Target tagging per hari. `NULL` jika belum diatur |
| `target_notes` | `TEXT` | Ya | Catatan / dasar penetapan target |
| `target_configured_at` | `TIMESTAMP` | Ya | Waktu terakhir target dikonfigurasi |
| `target_configured_by` | `BIGINT` | Ya | ID user pengelola yang mengonfigurasi |
| `is_active` | `BOOLEAN` | Tidak | Status keaktifan wilayah (default `true`) |
| `created_by` | `BIGINT` | Ya | Pembuat data |
| `updated_by` | `BIGINT` | Ya | Pengubah data terakhir |
| `created_at` / `updated_at` | `TIMESTAMP` | Ya | Standard Laravel timestamps |

**Constraint & Indeks:**
- `UNIQUE (kelurahan_id, rw)` bernama `unique_rw_per_kelurahan`. Menjamin kelurahan tidak memiliki RW ganda.
- Indeks: `idx_regional_rws_kecamatan`, `idx_regional_rws_kelurahan`, `idx_regional_rws_rw`, `idx_regional_rws_active`.

---

### B. Tabel `regional_rw_target_histories`
Tabel audit trail dan snapshot *Effective Dating* perubahan target RW.

| Kolom | Tipe Data | Nullable | Keterangan |
|---|---|:---:|---|
| `id` | `BIGSERIAL` | Tidak | Primary Key |
| `regional_rw_id` | `BIGINT` | Tidak | Foreign key ke `regional_rws.id` (ON DELETE CASCADE) |
| `target_sebelumnya` | `INTEGER` | Ya | Nilai target sebelum perubahan |
| `target_baru` | `INTEGER` | Tidak | Nilai target baru yang ditetapkan |
| `effective_date` | `DATE` | Tidak | Tanggal mulai berlakunya target baru |
| `end_date` | `DATE` | Ya | Tanggal berakhir masa berlaku (`NULL` = aktif saat ini) |
| `actor_id` | `BIGINT` | Ya | ID user yang melakukan perubahan |
| `actor_role` | `VARCHAR(50)` | Ya | Role pengelola saat perubahan dilakukan |
| `alasan_perubahan` | `TEXT` | Ya | Alasan/justifikasi resmi perubahan target |
| `metadata` | `JSONB` | Ya | Snapshot relasi wilayah (kecamatan, kelurahan, timestamp) |
| `created_at` / `updated_at` | `TIMESTAMP` | Ya | Standard Laravel timestamps |

**Constraint & Indeks:**
- Indeks: `idx_rw_target_histories_rw_id`, `idx_rw_target_histories_effective`.

---

### C. Tabel `regional_rw_assignments`
Tabel penempatan surveyor ke master RW.

| Kolom | Tipe Data | Nullable | Keterangan |
|---|---|:---:|---|
| `id` | `BIGSERIAL` | Tidak | Primary Key |
| `regional_rw_id` | `BIGINT` | Tidak | Foreign key ke `regional_rws.id` (ON DELETE CASCADE) |
| `user_id` | `BIGINT` | Tidak | Foreign key ke `users.id` (ON DELETE CASCADE) |
| `target_individual` | `INTEGER` | Ya | Override target khusus petugas (jika berbeda dari RW) |
| `start_date` | `DATE` | Ya | Tanggal mulai penugasan |
| `end_date` | `DATE` | Ya | Tanggal berakhir penugasan |
| `is_active` | `BOOLEAN` | Tidak | Status penugasan (default `true`) |
| `created_at` / `updated_at` | `TIMESTAMP` | Ya | Standard Laravel timestamps |

**Constraint & Indeks:**
- Indeks: `idx_rw_assignments_rw_user`, `idx_rw_assignments_active`.
