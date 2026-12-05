# Database Schema Overview & Migration Inventory

## 1. Konfigurasi Koneksi (`config/database.php`)
- **Default Connection:** `env('DB_CONNECTION', 'mysql')` *(inkonsistensi minor: tabel `db_monitor_snapshots` dan `db_slow_query_logs` menggunakan default `'pgsql'`)*.
- **Driver Aktif:** `pgsql` (`utf8`, `search_path: public`, `sslmode: prefer`), `mysql` (`utf8mb4`, `strict: true`), `sqlite` (`foreign_key_constraints: true` — dipakai `phpunit.xml` dengan `:memory:`), `sqlsrv`.
- **Koneksi Orphan Legacy:** `mbtiles` (`driver: sqlite`, `storage/app/tiles/blocks.mbtiles`) — warisan SIDAK GIS dengan **0 referensi** di kode.
- **Redis:** `phpredis` DB `0` (`default`) dan DB `1` (`cache`).

---

## 2. Mekanisme Pemuatan Migrasi Kondisional
1. **Core Migrations (7 file di `database/migrations/`):** selalu dieksekusi oleh `php artisan migrate` (5 baseline squashed `0001_01_01..05` + 2 migrasi rekonsiliasi `2026_12_04_000001..02`).
2. **Extension Migrations (9 folder di `database/migrations/extensions/<key>/`):** dimuat dinamis oleh `PlatformExtensionsServiceProvider::loadExtensionMigrations()` (`:67-81`) **hanya bila** `$key` terdaftar di `config/platform.php` dan `enabled === true`.
   - **Kritikal:** folder `database/migrations/extensions/workflow/` (5 tabel) **tidak pernah dimuat** karena `workflow` tidak ada di `config/platform.php`!

---

## 3. Inventaris Lengkap 16 File Migrasi

| # | File Migrasi | Tabel Dibuat / Diubah / Dihapus | Catatan Driver (`pgsql` vs `mysql`/`sqlite`) |
| :---: | :--- | :--- | :--- |
| 1 | `0001_01_01_000000_create_core_framework_and_users_table.php` | **Buat 13:** `users`, `password_reset_tokens`, `password_reset_otps`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `personal_access_tokens`, `telescope_entries`, `telescope_entries_tags`, `telescope_monitoring`. Else-alter `users` & `personal_access_tokens`. | Else-branch `CREATE INDEX IF NOT EXISTS` hanya untuk `pgsql`. |
| 2 | `0001_01_02_000000_create_unified_iam_and_feature_flags_tables.php` | **Buat 13:** `iam_permission_groups`, `permissions`, `roles`, `model_has_permissions`, `model_has_roles`, `role_has_permissions`, `iam_user_overrides`, `iam_role_menu_permissions`, `iam_feature_flags`, `iam_feature_flag_targets`, `iam_settings`, `iam_access_requests`, `iam_access_request_comments`. | Else-branch index hanya untuk `pgsql`. |
| 3 | `0001_01_03_000000_create_settings_audit_and_security_tables.php` | **Buat 3:** `web_settings`, `system_audit_logs`, `ip_blacklists`. | **PG-only:** `system_audit_logs` dibuat via raw DDL `PARTITION BY RANGE (occurred_at)`, `PK (id, occurred_at)`, `JSONB` + 3 indeks `GIN`, 1 partisi bulan migrasi + `_default`. Non-PG: tabel datar `PK id`, `JSON`. **Bug MySQL:** `COALESCE("group", 'system')` memakai kutip ganda PG (`:61`). |
| 4 | `0001_01_04_000000_create_system_storage_and_media_tables.php` | **Buat 10:** `scheduled_task_logs`, `db_monitor_snapshots`, `db_slow_query_logs`, `cloud_storage_connections`, `cloud_storage_uploads`, `backups`, `storage_scan_histories`, `storage_quarantined_files`, `storage_retention_rules`, `media`. | PG-only alter untuk `media.model_id VARCHAR(255)`, `DROP CONSTRAINT`, & indeks else-branch. |
| 5 | `0001_01_05_000000_create_notification_tables.php` | **Buat 5:** `notification_templates`, `notifications`, `notification_user_reads`, `notification_deliveries`, `user_notification_preferences`. | Else-branch `DROP CONSTRAINT` & unique index `"key"` hanya untuk `pgsql`. |
| 6 | `2026_12_04_000001_reconcile_legacy_staging_tables.php` | Migrasi data `storage_policies` -> `storage_retention_rules`; **Hapus 23 tabel legacy** (7 public portal, 3 legacy IAM/WA, 11 legacy storage/cloud, 2 legacy backup) + seluruh `lltt_%` di PG; normalisasi `roles.level` ke skala `0–100`. | Irreversible (`down()` kosong). **Bug MySQL:** `DROP CONSTRAINT` FK `orphaned_file_id` hanya jalan di `pgsql`, sehingga `dropColumn` gagal pada MySQL bila FK ada. |
| 7 | `2026_12_04_000002_drop_legacy_audit_tables.php` | **Hapus 6 tabel audit lama:** `audit_logs`, `advanced_audit_logs`, `iam_audit_logs`, `security_events`, `iam_login_history`, `lltt_security_audits`. | Driver-agnostic, tanpa migrasi data ke `system_audit_logs`, irreversible. |
| 8 | `extensions/dynamic_forms/0001_01_10_000000_create_dynamic_forms_tables.php` | **Buat 8:** `forms`, `form_sections`, `form_fields`, `form_statuses`, `form_answers`, `form_versions`, `form_submissions`, `form_submission_values`. | Driver-agnostic. |
| 9 | `extensions/workflow/0001_01_11_000000_create_workflow_tables.php` | **Buat 5 [TIDAK DIMUAT]:** `workflow_definitions`, `workflow_statuses`, `workflow_transitions`, `workflow_states`, `workflow_histories`. | Driver-agnostic, namun **tidak pernah dijalankan** (`workflow` absen di `config/platform.php`). |
| 10 | `extensions/service_catalog/0001_01_12_000000_create_service_catalogs_table.php` | **Buat 1:** `service_catalogs` (else-alter drop `price_umum`, `price_komersil`). | Driver-agnostic; butuh tabel `forms` (`dynamic_forms`). |
| 11 | `extensions/import_export/0001_01_13_000000_create_import_export_tables.php` | **Buat 6:** `import_mapping_profiles`, `import_mapping_profile_versions`, `import_jobs`, `import_files`, `import_mappings`, `import_staging_rows`. | Driver-agnostic. |
| 12 | `extensions/campaigns/0001_01_14_000000_create_notification_campaigns_tables.php` | **Buat 2:** `notification_campaigns`, `notification_campaign_recipients`. | Driver-agnostic. |
| 13 | `extensions/organization_scope/0001_01_15_000000_create_organization_scope_tables.php` | **Buat 2:** `organization_units`, `iam_user_scopes`. | Driver-agnostic. |
| 14 | `extensions/document_numbering/0001_01_16_000000_create_letter_formats_table.php` | **Buat 1:** `letter_formats`. | Driver-agnostic. |
| 15 | `extensions/visitor_analytics/0001_01_17_000000_create_visitor_analytics_tables.php` | **Buat 2:** `web_analytics_visits`, `shetabit_visits` (compat). | Driver-agnostic. |
| 16 | `extensions/short_urls/0001_01_18_000000_create_short_urls_table.php` | **Buat 1:** `short_urls`. | Driver-agnostic. |

---

## 4. Dokumen Terkait
- [Entity Relationship Diagrams](entity-relationship.md)
- [Complete Table Catalog](table-catalog.md)
- [Data Integrity Audit](data-integrity.md)
