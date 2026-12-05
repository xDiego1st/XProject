# Database Documentation — Arsitektur Basis Data xProject

Direktori ini mendokumentasikan skema basis data aktual **xProject** yang diaudit 100% dari **16 file migrasi**, **84 file model Eloquent** (54 di `app/Models/**` + 20 di `app/Platform/**` + 10/11 di `app/Extensions/**`), **2 Observer**, **12 Seeder**, **4 Factory**, dan `config/database.php`.

---

## Ringkasan Cepat

- **Total Tabel Didefinisikan:** **72 tabel** (**44 Core** + **23 Ekstensi aktif** + **5 tabel `workflow` tidak dimuat** karena `workflow` belum terdaftar di `config/platform.php`).
- **Dukungan Driver (`DEC-04`):** PostgreSQL (primer produksi — partisi bulanan `system_audit_logs` + indeks `GIN` + driver DBA penuh), MySQL/MariaDB, dan SQLite (`:memory:` testing di `phpunit.xml`).
- **Temuan Kritis Skema:** 14 file model *orphan* (mengarah ke tabel yang dihapus atau tidak pernah dibuat), 19 file model proxy/alias ganda, 7 tabel dengan benturan `SoftDeletes` + `UNIQUE` non-parsial, rot partisi bulanan PostgreSQL (belum ada scheduler partisi baru), 15+ indeks FK/filter yang hilang, serta hanya 3 model yang memiliki Factory (~5% cakupan).

---

## Daftar Dokumen Basis Data

1. **[Schema Overview & Migrations](schema-overview.md)** — Inventaris seluruh 16 migrasi, percabangan PG/MySQL/SQLite, forensik 2 migrasi rekonsiliasi `2026_12_04_*`, dan konfigurasi koneksi (`mbtiles` legacy).
2. **[Entity Relationship Diagrams (ERD)](entity-relationship.md)** — 4 diagram ERD Mermaid terverifikasi (Core Auth/IAM, System/Storage/Audit/Notifications, Dynamic Forms/Service Catalog/Workflow, Remaining Extensions).
3. **[Complete Table Catalog (72 Tables)](table-catalog.md)** — Katalog lengkap seluruh 72 tabel beserta PK, kolom kunci, FK/cascade, indeks/unique, JSON, soft delete, timestamps, serta peta model (termasuk 19 proxy & 14 orphan).
4. **[Data Integrity & Design Quality Audit](data-integrity.md)** — Analisis integritas referensial, kekurangan indeks, benturan soft-delete/unique, risiko cascade, kolom JSON overloaded, kompatibilitas lintas-driver, N+1 model, seeder & factory hazards.
