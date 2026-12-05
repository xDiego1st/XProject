# Database Schema Overview & Migration Inventory

## 1. Konfigurasi Koneksi (`config/database.php`)
- **Default Connection:** `env('DB_CONNECTION', 'mysql')` (lingkungan lokal dapat mengatur `pgsql` atau `sqlite`).
- **Driver Aktif:** `pgsql` (`utf8`, `search_path: public`, `sslmode: prefer`), `mysql` (`utf8mb4`, `strict: true`), `sqlite` (`foreign_key_constraints: true` — dipakai `phpunit.xml` dengan `:memory:`), `sqlsrv`.
- **Koneksi Orphan Legacy (`mbtiles`):** **Telah dihapus** pada Stage 2.
- **Redis:** `phpredis` DB `0` (`default`) dan DB `1` (`cache`).

---

## 2. Mekanisme Pemuatan Migrasi Kondisional & Kebijakan Fresh vs Upgrade
1. **Core Migrations (`14` file di `database/migrations/`):** Selalu dieksekusi oleh `php artisan migrate` (5 baseline `0001_01_01..05`, 2 rekonsiliasi `2026_12_04_000001..02`, 3 hardening/index Stage 1–2 `2026_12_05_000001..03`, 3 fitur Stage 3–5 `000010`/`000015`/`000016`, dan 1 migrasi indeks komposit M2 `2026_12_05_000022`).
2. **Extension Migrations (`16` file di `12` folder `database/migrations/extensions/<key>/`):** Dimuat dinamis oleh `PlatformExtensionsServiceProvider::loadExtensionMigrations()` **hanya bila** `$key` terdaftar di `config/platform.php` dan `enabled === true` (`14` default-aktif termasuk `workflow`, `webhooks`, `document_generation`, `reporting` + `2` opt-in `sso_oidc`, `ai_assistant` yang migrasi tabelnya ditempatkan di root dengan `Schema::hasTable` / feature awareness).
3. **Kebijakan Non-Destruktif `iam_access_requests*` (M2):** Migrasi historis `0001_01_02_000000` tidak diubah dan tabel `iam_access_requests` / `iam_access_request_comments` tidak di-`DROP` agar database upgrade tetap menjaga jejak historis tanpa kehilangan data (status: *schema-deprecated*, 0 model/rute aktif).

---

## 3. Inventaris Lengkap 30 File Migrasi

### 3.1 Core Migrations (`14` File — `database/migrations/`)

| # | File Migrasi | Tabel / Perubahan Utama | Catatan Driver |
| :---: | :--- | :--- | :--- |
| 1 | `0001_01_01_000000_create_core_framework_and_users_table.php` | **Buat 13:** `users`, `password_reset_tokens`, `password_reset_otps`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `personal_access_tokens`, `telescope_entries`, `telescope_entries_tags`, `telescope_monitoring`. | Else-branch index pada PG. |
| 2 | `0001_01_02_000000_create_unified_iam_and_feature_flags_tables.php` | **Buat 13:** `iam_permission_groups`, `permissions`, `roles`, `model_has_permissions`, `model_has_roles`, `role_has_permissions`, `iam_user_overrides`, `iam_role_menu_permissions`, `iam_feature_flags`, `iam_feature_flag_targets`, `iam_settings`, `iam_access_requests` *(deprecated)*, `iam_access_request_comments` *(deprecated)*. | Else-branch index pada PG. |
| 3 | `0001_01_03_000000_create_settings_audit_and_security_tables.php` | **Buat 3:** `web_settings`, `system_audit_logs`, `ip_blacklists`. | **PG:** `PARTITION BY RANGE (occurred_at)` + `JSONB` + 3 `GIN`. Non-PG: tabel datar. |
| 4 | `0001_01_04_000000_create_system_storage_and_media_tables.php` | **Buat 10:** `scheduled_task_logs`, `db_monitor_snapshots`, `db_slow_query_logs`, `cloud_storage_connections`, `cloud_storage_uploads`, `backups`, `storage_scan_histories`, `storage_quarantined_files`, `storage_retention_rules`, `media`. | PG-safe string `media.model_id`. |
| 5 | `0001_01_05_000000_create_notification_tables.php` | **Buat 5:** `notification_templates`, `notifications`, `notification_user_reads`, `notification_deliveries`, `user_notification_preferences`. | Else-branch unique/FK pada PG. |
| 6 | `2026_12_04_000001_reconcile_legacy_staging_tables.php` | Migrasi data & hapus 23 tabel legacy + normalisasi `roles.level` `0–100`. | Irreversible. |
| 7 | `2026_12_04_000002_drop_legacy_audit_tables.php` | Hapus 6 tabel audit lama (`audit_logs`, dll.). | Driver-agnostic, irreversible. |
| 8 | `2026_12_05_000001_add_password_policy_tracking_tables.php` | **Buat 1 + Alter `users`:** `password_histories` + `users.password_changed_at`. | Driver-agnostic. |
| 9 | `2026_12_05_000002_backfill_permissions_group_id_from_legacy_items.php` | Backfill `permissions.group_id` dari legacy metadata. | Driver-agnostic. |
| 10 | `2026_12_05_000003_add_stage2_performance_indexes.php` | **+26 indeks FK/query** pada tabel inti & ekstensi (ber-guard `Schema::hasTable`/`hasIndex`). | Cross-driver parity (`Blueprint::index`). |
| 11 | `2026_12_05_000010_add_preferences_and_announcements_tables.php` | **Buat 2 + Alter `users`:** `system_announcements`, `system_announcement_dismissals`, `users.preferences`/`locale`/`timezone`. | Driver-agnostic. |
| 12 | `2026_12_05_000015_create_sso_oidc_tables.php` | **Buat 2 (opt-in `sso_oidc`):** `sso_oidc_providers`, `sso_oidc_identities`. | Driver-agnostic. |
| 13 | `2026_12_05_000016_create_ai_assistant_logs_table.php` | **Buat 1 (opt-in `ai_assistant`):** `ai_assistant_logs`. | Driver-agnostic. |
| 14 | `2026_12_05_000022_add_hot_path_composite_indexes.php` | **+13 indeks komposit hot-path** (M2) pada `form_statuses`, `workflow_*`, `form_submissions`, `system_audit_logs`, `notifications`, `scheduled_task_logs`. | Cross-driver parity (`Blueprint` + `hasIndex`, PG partition-safe). |

### 3.2 Extension Migrations (`16` File — `database/migrations/extensions/*/*.php`)

| # | Extension Key | File Migrasi | Tabel / Perubahan Utama |
| :-: | :--- | :--- | :--- |
| 15 | `dynamic_forms` | `extensions/dynamic_forms/0001_01_10_000000_create_dynamic_forms_tables.php` | **Buat 8:** `forms`, `form_sections`, `form_fields`, `form_statuses`, `form_answers`, `form_versions`, `form_submissions`, `form_submission_values`. |
| 16 | `dynamic_forms` | `extensions/dynamic_forms/2026_12_05_000020_add_sop_governance_columns_to_form_statuses_table.php` | **Alter `form_statuses`:** tambah `sla_hours`, `allowed_roles`, `requires_note` (idempoten, `: void`). |
| 17 | `dynamic_forms` | `extensions/dynamic_forms/2026_12_05_000021_add_transition_rules_and_automations_to_form_statuses_table.php` | **Alter `form_statuses`:** tambah `allowed_from_keys`, `allow_requester`, `allow_revision`, `notify_applicant` + `chunkById(200)` backfill. |
| 18 | `workflow` | `extensions/workflow/0001_01_11_000000_create_workflow_tables.php` | **Buat 5:** `workflow_definitions`, `workflow_statuses`, `workflow_transitions`, `workflow_states`, `workflow_histories`. |
| 19 | `workflow` | `extensions/workflow/2026_12_05_000011_add_sla_columns_to_workflow_tables.php` | **Alter `workflow_*`:** kolom SLA (`sla_hours`, `due_at`, dll.). |
| 20 | `workflow` | `extensions/workflow/2026_12_05_000012_add_sop_flags_to_workflow_tables.php` | **Alter `workflow_statuses` & `workflow_transitions`:** `allow_revision`, `notify_applicant`, `allow_requester`. |
| 21 | `service_catalog` | `extensions/service_catalog/0001_01_12_000000_create_service_catalogs_table.php` | **Buat 1:** `service_catalogs`. |
| 22 | `import_export` | `extensions/import_export/0001_01_13_000000_create_import_export_tables.php` | **Buat 6:** `import_mapping_profiles`, `import_mapping_profile_versions`, `import_jobs`, `import_files`, `import_mappings`, `import_staging_rows`. |
| 23 | `campaigns` | `extensions/campaigns/0001_01_14_000000_create_notification_campaigns_tables.php` | **Buat 2:** `notification_campaigns`, `notification_campaign_recipients`. |
| 24 | `organization_scope` | `extensions/organization_scope/0001_01_15_000000_create_organization_scope_tables.php` | **Buat 2:** `organization_units`, `iam_user_scopes`. |
| 25 | `document_numbering` | `extensions/document_numbering/0001_01_16_000000_create_letter_formats_table.php` | **Buat 1:** `letter_formats`. |
| 26 | `visitor_analytics` | `extensions/visitor_analytics/0001_01_17_000000_create_visitor_analytics_tables.php` | **Buat 2:** `web_analytics_visits`, `shetabit_visits`. |
| 27 | `short_urls` | `extensions/short_urls/0001_01_18_000000_create_short_urls_table.php` | **Buat 1:** `short_urls`. |
| 28 | `webhooks` | `extensions/webhooks/2026_12_05_000012_create_webhooks_tables.php` | **Buat 2:** `webhook_endpoints`, `webhook_deliveries`. |
| 29 | `document_generation` | `extensions/document_generation/2026_12_05_000013_create_document_generation_tables.php` | **Buat 2:** `document_templates`, `generated_documents`. |
| 30 | `reporting` | `extensions/reporting/2026_12_05_000014_create_saved_reports_table.php` | **Buat 1:** `saved_reports`. |

---

## 4. Dokumen Terkait
- [Entity Relationship Diagrams](entity-relationship.md)
- [Complete Table Catalog](table-catalog.md)
- [Data Integrity Audit](data-integrity.md)
