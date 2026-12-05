# Database Documentation — Arsitektur Basis Data xProject

Direktori ini mendokumentasikan skema basis data aktual **xProject** yang terverifikasi langsung dari **30 file migrasi** (`14` core + `16` ekstensi), **2 Observer**, **13 Seeder** (`SystemBootstrapSeeder` vs `DemoSeeder`), **16 Factory**, dan `config/database.php`.

---

## Ringkasan Cepat

- **Total Tabel Didefinisikan:** **83 tabel** lintas seluruh 30 migrasi (`80` aktif pada konfigurasi default + `3` tabel opt-in `sso_oidc`/`ai_assistant`; 2 tabel historis `iam_access_requests*` berstatus *schema-deprecated* non-destruktif tanpa model/rute aktif).
- **Dukungan Driver (`DEC-04`):** PostgreSQL (primer produksi — partisi bulanan `system_audit_logs` otomatis via `audit:ensure-partitions` + indeks `GIN` + driver DBA penuh), MySQL/MariaDB, dan SQLite (`:memory:` testing di `phpunit.xml`).
- **Peningkatan Terverifikasi (Stage 2–5 & M2–M3):** **14 model orphan telah dihapus**, koneksi legacy `mbtiles` dihapus, **39 indeks FK/hot-path baru** (`26` di `2026_12_05_000003` + `13` di `2026_12_05_000022`), `MassPrunable` pada **9 model** high-growth, **16 Factory** tervalidasi skema (termasuk SOP columns), serta pemisahan aman **`SystemBootstrapSeeder`** vs **`DemoSeeder`** (`production`-guarded).

---

## Daftar Dokumen Basis Data

1. **[Schema Overview & Migrations](schema-overview.md)** — Inventaris seluruh 30 migrasi (`14` core + `16` ekstensi), percabangan PG/MySQL/SQLite, dan kebijakan fresh vs upgrade.
2. **[Entity Relationship Diagrams (ERD)](entity-relationship.md)** — Diagram ERD Mermaid terverifikasi (Core Auth/IAM, System/Storage/Audit/Notifications, Dynamic Forms/Service Catalog/Workflow, Remaining Extensions).
3. **[Complete Table Catalog (83 Tables)](table-catalog.md)** — Katalog lengkap seluruh 83 tabel beserta PK, kolom kunci, FK/cascade, indeks/unique, JSON, soft delete, timestamps, serta peta model.
4. **[Data Integrity & Design Quality Audit](data-integrity.md)** — Analisis integritas referensial, indeks komposit `2026_12_05_000022`, `SystemBootstrapSeeder`/`DemoSeeder`, factory validation, dan kompatibilitas lintas-driver.
