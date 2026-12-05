# Complete Table Catalog (72 Tables) & Model Mapping

Dokumen ini menginventarisasi seluruh **72 tabel** dari ke-16 migrasi **xProject** (44 Core + 23 Ekstensi aktif + 5 tabel `workflow` tidak dimuat), beserta daftar **19 model proxy/alias ganda** dan **14 model *orphan*** yang mengarah ke tabel non-eksis.

*(Singkatan: `TS` = `created_at`/`updated_at`, `SD` = `deleted_at`, `UQ` = Unique, `IDX` = Index, `FK` = Foreign Key.)*

---

## 1. Core Framework & Auth (`0001_01_01_000000` — 13 Tabel)

| # | Tabel | PK | Kolom Kunci & JSON | FKs & Cascade | Uniques / Indexes | TS/SD | Model Utama |
| :---: | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| 1 | `users` | `id` | `name`, `username`, `email`, `phone_e164`, `password`, `must_change_password`, `two_factor_*`, `profile_photo_path`, `signature_path`, `status_account`, `locked_until`, `last_login_*`, `last_seen`, `current_team_id` (FK-less) | `deleted_by -> users [null]` | `UQ(username)`, `UQ(email)`, `IDX(phone_e164)`, `IDX(status_account, created_at)` | TS+SD | `App\Models\User` |
| 2 | `password_reset_tokens` | `email` | `token`, `created_at` | — | PK | `created_at` | Framework |
| 3 | `password_reset_otps` | `id` | `challenge_id(uuid)`, `purpose`, `channel`, `otp_hash`, `attempts`, `max_attempts`, `expires_at`, `reset_token_hash`, `consumed_at` | `user_id -> users [cascade]` | `UQ(challenge_id)`, `IDX(expires_at)`, `IDX(user_id, purpose, consumed_at)` | TS | `App\Platform\Auth\Models\PasswordResetOtp` |
| 4 | `sessions` | `id(str)` | `user_id` (FK-less), `ip_address`, `user_agent`, `payload`, `last_activity` | — | `IDX(user_id)`, `IDX(last_activity)` | — | `App\Models\System\Session` |
| 5 | `cache` | `key` | `value`, `expiration` | — | PK | — | Framework |
| 6 | `cache_locks` | `key` | `owner`, `expiration` | — | PK | — | Framework |
| 7 | `jobs` | `id` | `queue`, `payload`, `attempts`, `reserved_at`, `available_at`, `created_at` | — | `IDX(queue)` | Epoch | Framework |
| 8 | `job_batches` | `id(str)` | `name`, `total/pending/failed_jobs`, `options`, `cancelled/finished_at` | — | PK | Epoch | Framework |
| 9 | `failed_jobs` | `id` | `uuid`, `connection`, `queue`, `payload`, `exception`, `failed_at` | — | `UQ(uuid)` | `failed_at` | Framework |
| 10 | `personal_access_tokens` | `id` | `tokenable_type/id`, `name`, `token(64)`, `abilities`, `last_used_at`, `expires_at`, `request_count` | — | `UQ(token)`, `IDX(tokenable_*)` | TS | Sanctum vendor |
| 11 | `telescope_entries` | `sequence` | `uuid`, `batch_id`, `family_hash`, `type`, `content` | — | `UQ(uuid)`, `IDX(batch_id/family_hash/created_at)` | `created_at` | Telescope vendor |
| 12 | `telescope_entries_tags` | `(entry_uuid, tag)` | `entry_uuid`, `tag` | `entry_uuid -> telescope_entries [cascade]` | `IDX(tag)` | — | Telescope vendor |
| 13 | `telescope_monitoring` | `tag` | `tag` | — | PK | — | Telescope vendor |

---

## 2. Unified IAM & Feature Flags (`0001_01_02_000000` — 13 Tabel)

| # | Tabel | PK | Kolom Kunci & JSON | FKs & Cascade | Uniques / Indexes | TS/SD | Model Kanonis (+ Proxy) |
| :---: | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| 14 | `iam_permission_groups` | `id` | `parent_id`, `name`, `slug`, `display_name`, `sort_order`, `is_active` | `parent_id -> self [null]`, `created/updated_by -> users [null]` | `UQ(name)`, `UQ(slug)`, `IDX(sort_order)` | TS | `Platform\Iam\IamPermissionGroup` |
| 15 | `permissions` | `id` | `group_id`, `name`, `display_name`, `module`, `action`, `guard_name`, `is_system` | `group_id -> iam_permission_groups [null]` | `UQ(name, guard_name)`, `IDX(module)` | TS | `Platform\Iam\Permission` (`Models\Permission`) |
| 16 | `roles` | `id` | `name`, `level(0..100)`, `description`, `is_system`, `guard_name` | — | `UQ(name, guard_name)`, `IDX(level)` | TS | `Platform\Iam\Role` (`Models\Role`) |
| 17 | `model_has_permissions` | `(perm_id, model_id, type)` | Spatie pivot | `permission_id -> permissions [cascade]` | `IDX(model_id, model_type)` | — | Spatie pivot |
| 18 | `model_has_roles` | `(role_id, model_id, type)` | Spatie pivot | `role_id -> roles [cascade]` | `IDX(model_id, model_type)` | — | Spatie pivot |
| 19 | `role_has_permissions` | `(perm_id, role_id)` | Spatie pivot | `permission_id/role_id [cascade]` | PK | — | Spatie pivot |
| 20 | `iam_user_overrides` | `id` | `user_id`, `permission_id`, `effect(allow\|deny)`, `reason`, `expires_at`, `is_active`, `metadata(json)` | `user_id/permission_id [cascade]`, `granted/approved_by [null]` | `UQ(user_id, permission_id)`, `IDX(user_id, effect, expires_at)` | TS+SD | `Platform\Iam\IamUserOverride` |
| 21 | `iam_role_menu_permissions` | `id` | `role_id`, `menu_key`, `route_name`, `is_visible`, `can_access` | `role_id [cascade]`, `updated_by [null]` | `UQ(role_id, menu_key)` | TS | `Platform\Iam\IamRoleMenuPermission` |
| 22 | `iam_feature_flags` | `id` | `key`, `display_name`, `is_enabled`, `rollout_percentage`, `conditions(json)`, `starts_at`, `ends_at`, `category`, `metadata(json)` | `created/updated_by [null]` | `UQ(key)`, `IDX(is_enabled)`, `IDX(category)` | TS | `Platform\Iam\IamFeatureFlag` |
| 23 | `iam_feature_flag_targets` | `id` | `feature_flag_id`, `target_type(role\|user)`, `target_id`, `is_enabled` | `feature_flag_id [cascade]`, `created_by [null]` | `UQ(flag_id, target_type, target_id)`, `IDX(target_type, target_id)` | TS | `Platform\Iam\IamFeatureFlagTarget` |
| 24 | `iam_settings` | `id` | `key`, `value`, `type`, `group`, `is_public` | `updated_by [null]` | `UQ(key)`, `IDX(group)` | TS | `Platform\Iam\IamSetting` |
| 25 | `iam_access_requests` | `id` | `requester_id`, `request_type`, `target_type/id/name`, `priority`, `status`, `reviewer_id`, `metadata(json)` | `requester_id [cascade]`, `reviewer/applied_by [null]` | `IDX(priority/status/requester_id/reviewer_id/created_at)` | TS+SD | `Platform\Iam\IamAccessRequest` |
| 26 | `iam_access_request_comments` | `id` | `access_request_id`, `user_id`, `comment`, `is_internal` | `access_request_id/user_id [cascade]` | `IDX(access_request_id)` | TS | `Platform\Iam\IamAccessRequestComment` |

---

## 3. Settings, Audit, Security, System, Storage & Notifications (`0001_01_03..05` — 18 Tabel)

| # | Tabel | PK | Kolom Kunci & JSON | FKs & Cascade | Uniques / Indexes | TS/SD | Model Utama |
| :---: | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| 27 | `web_settings` | `id` | `key`, `group`, `value`, `value_type`, `is_public_safe` | `updated_by [null]` | `UQ(key)`, `IDX(group)` | TS | `Platform\Settings\WebSettings` |
| 28 | `system_audit_logs` | **PG:** `(id, occurred_at)` / Lain: `id` | `correlation_id`, `stream`, `module`, `action`, `severity`, `actor_*`, `subject_*`, `old_values/new_values/metadata(JSONB PG)`, `partition_key`, `chain_seq`, `prev_hmac`, `row_hmac`, `occurred_at` | None (immutable ledger) | 6 composite `IDX` + **PG 3 `GIN`** | `occurred_at` | `Platform\Audit\SystemAuditLog` |
| 29 | `ip_blacklists` | `id` | `ip_address`, `reason`, `source`, `strikes`, `is_permanent`, `expires_at`, `metadata(json)` | `created_by [null]` | `UQ(ip_address)`, `IDX(is_permanent, expires_at)` | TS | `Models\System\IpBlacklist` |
| 30 | `scheduled_task_logs` | `id` | `command_name`, `status`, `duration_ms`, `exit_code`, `output_excerpt`, `started/finished_at` | — | `IDX(command_name, started_at)`, `IDX(status, started_at)` | TS | `Models\ScheduledTaskLog` (`MassPrunable`) |
| 31 | `db_monitor_snapshots` | `id` | `connection_name`, `active/max_connections`, `cache_hit_ratio`, `deadlocks_count`, `database_size_bytes`, `metrics(json)`, `captured_at` | — | `IDX(captured_at)` | TS | `Platform\System\Database\DbMonitorSnapshot` |
| 32 | `db_slow_query_logs` | `id` | `connection_name`, `query_hash`, `sql_fingerprint`, `duration_ms`, `calls_count`, `mean_time_ms`, `last_seen_at` | — | `IDX(duration_ms)`, `IDX(mean_time_ms)`, `IDX(query_hash, last_seen_at)` | TS | `Platform\System\Database\DbSlowQueryLog` |
| 33 | `cloud_storage_connections` | `id` | `name`, `driver`, `is_default`, `is_active`, `credentials_encrypted`, `root_folder`, `token_expires_at`, `health_status` | `created/updated_by [null]` | `IDX(is_default)`, `IDX(driver, is_active)` | TS | `Models\CloudStorageConnection` |
| 34 | `cloud_storage_uploads` | `id` | `connection_id`, `subject_type/id`, `local/remote_path`, `size_bytes`, `sha256_checksum`, `status` | `connection_id [cascade]` | `IDX(status)`, `IDX(subject_type, subject_id)` | TS | `Models\CloudStorageUpload` |
| 35 | `backups` | `id` | `filename`, `disk`, `path`, `backup_type`, `strategy`, `size_bytes`, `sha256_checksum`, `is_encrypted`, `status`, `tables_included/metadata(json)`, `retention_until` | `cloud_connection_id [null]`, `created_by [null]` | `IDX(retention_until)`, `IDX(status, created_at)` | TS+SD | `Platform\System\Backup\Backup` (3 alias) |
| 36 | `storage_scan_histories` | `id(uuid)` | `scan_type`, `total/orphaned/broken/duplicates_count`, `status`, `scan_summary(json)` | `initiated_by [null]` | PK | TS | `Models\StorageScanHistory` |
| 37 | `storage_quarantined_files` | `id` | `original/quarantine_path`, `file_name`, `file_size`, `file_hash_sha256`, `expires_at`, `status` | `quarantined_by [null]` | `IDX(expires_at)` | TS | `Models\StorageQuarantinedFile` |
| 38 | `storage_retention_rules` | `id` | `key`, `value`, `description`, `is_active` | `updated_by [null]` | `UQ(key)` | TS | `Models\StorageRetentionRule` |
| 39 | `media` | `id` | `model_type`, **`model_id(str 255)`**, `uuid`, `collection_name`, `file_name`, `mime_type`, `disk(def 'private')`, `size`, 4 `json` cols | — (polymorphic) | `UQ(uuid)`, `IDX(order_column)`, `IDX(model_type, model_id)` | TS+SD | `Models\Media` |
| 40 | `notification_templates` | `id` | `key`, `name`, `category`, `trigger_event`, `channels(json)`, `in_app/email/wa_*`, `available_placeholders(json)`, `is_system`, `is_active` | `updated_by [null]` | `UQ(key)` | TS | `Models\NotificationTemplate` |
| 41 | `notifications` | `id` | `user_id`, `type`, `target_roles(json)`, `user_ids(json)`, `category`, `title`, `body`, `action_url`, `is_read`, `read_at` | `user_id [null]` | `IDX(user_id, is_read, created_at)`, `IDX(type, created_at)` | TS | `Models\Notification` |
| 42 | `notification_user_reads` | `id` | `notification_id`, `user_id`, `read_at` | `notification_id/user_id [cascade]` | `UQ(notification_id, user_id)` | — | `Models\NotificationUserRead` |
| 43 | `notification_deliveries` | `id` | `notification_id`, `campaign_id` (FK-less), `user_id`, `subject_type/id`, `channel`, `recipient_masked`, `template_key`, `idempotency_key`, `status`, `attempts` | `notification_id [cascade]`, `user_id [null]` | `IDX(campaign_id)`, `UQ(idempotency_key)`, `IDX(subject_*)`, `IDX(status, created_at)` | TS | `Models\NotificationDelivery` |
| 44 | `user_notification_preferences` | `id` | `user_id`, `category`, `channel`, `is_enabled` | `user_id [cascade]` | `UQ(user_id, category, channel)` | TS | `Models\UserNotificationPreference` |

---

## 4. Extension Tables (`0001_01_10..18` — 23 Aktif + 5 `workflow` Tidak Dimuat)

| # | Tabel | Extension | PK | Kolom Kunci & JSON | FKs & Cascade | Uniques / Indexes | TS/SD | Model Utama |
| :---: | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| 45 | `forms` | `dynamic_forms` | `id` | `name`, `slug`, `status`, `is_active`, `current_published_version_id` (FK-less) | `created/updated_by [null]` | `UQ(slug)`, `IDX(status)`, `IDX(is_active)` | TS+SD | `Models\DinamisForm\Form` |
| 46 | `form_sections` | `dynamic_forms` | `id` | `form_id`, `title`, `custom_conditions(json)`, `ordering`, `is_repeatable` | `form_id [cascade]` | `IDX(ordering)`, `IDX(is_repeatable)` | TS | `Models\DinamisForm\FormSection` |
| 47 | `form_fields` | `dynamic_forms` | `id` | `form_section_id`, `parent_field_id`, `field_uuid`, `field_key`, `field_type`, `rules`, `is_sensitive`, `options/layout_config/custom_conditions/action_buttons(json)` | `form_section_id/parent_field_id [cascade]` | `IDX(field_uuid/field_key/is_repeatable/is_searchable/ordering)` | TS | `Models\DinamisForm\FormField` |
| 48 | `form_statuses` | `dynamic_forms` | `id` | `form_id`, `key`, `category`, `label`, `color`, `icon`, `order` | `form_id [cascade]` | `IDX(key)`, `UQ(form_id, key)` | TS | `Models\DinamisForm\FormStatus` |
| 49 | `form_answers` | `dynamic_forms` | `id` | `form_id`, `created_by`, `answers(json)`, `logs(json)` (legacy) | `form_id [cascade]`, `created_by [null]` | `IDX(form_id, created_at)` | TS+SD | `Models\DinamisForm\FormAnswer` |
| 50 | `form_versions` | `dynamic_forms` | `id` | `form_id`, `version_number`, `schema_snapshot(json)`, `published_at` | `form_id [cascade]`, `published_by [null]` | `UQ(form_id, version_number)` | TS | `Extensions\DynamicForms\Models\FormVersion` |
| 51 | `form_submissions` | `dynamic_forms` | `id` | `reference_number`, `form_id`, `form_version_id`, `submitted_by`, `is_draft`, `answers(json)`, `submitted_at` | `form_id/form_version_id [cascade]`, `submitted_by [null]` | `UQ(reference_number)`, `IDX(form_id, is_draft, created_at)` | TS+SD | `Extensions\DynamicForms\Models\FormSubmission` |
| 52 | `form_submission_values` | `dynamic_forms` | `id` | `submission_id`, `form_id`, `field_key`, `value_string(500)`, `value_number(18,4)`, `value_date`, `value_boolean` | `submission_id/form_id [cascade]` | 3 composite `IDX(form_id, field_key, value_*)` | TS | `Extensions\DynamicForms\Models\FormSubmissionValue` |
| 53–57 | `workflow_definitions`, `workflow_statuses`, `workflow_transitions`, `workflow_states`, `workflow_histories` | `workflow` (**UNMOUNTED**) | `id` | Skema definisi, status, transisi, state polimorfik, riwayat | Internal FK cascade/restrict | `UQ(key)`, `UQ(def, key)`, `UQ(subject_type, subject_id)` | TS | **NONE (0 model di codebase!)** |
| 58 | `service_catalogs` | `service_catalog` | `id` | `parent_id`, `form_id`, `name`, `type`, `is_active` | `parent_id [cascade]`, `form_id/created/updated_by [null]` | **NONE beyond PK!** | TS+SD | `Models\ServiceCatalog` |
| 59 | `import_mapping_profiles` | `import_export` | `id` | `name`, `adapter_key`, `is_active` | `created_by [null]` | `IDX(adapter_key)` | TS+SD | `Extensions\ImportExport\Models\ImportMappingProfile` |
| 60 | `import_mapping_profile_versions` | `import_export` | `id` | `profile_id`, `version_number`, `mappings(json)`, `options(json)` | `profile_id [cascade]`, `created_by [null]` | `UQ(profile_id, version_number)` | TS | `Extensions\ImportExport\Models\ImportMappingProfileVersion` |
| 61 | `import_jobs` | `import_export` | `id` | `job_uuid`, `adapter_key`, `status`, `lookup_overrides(json, overloaded)`, `total/valid/error/processed_rows` | `profile_id/created_by [null]` | `UQ(job_uuid)`, `IDX(adapter_key)`, `IDX(status)` | TS | `Extensions\ImportExport\Models\ImportJob` |
| 62 | `import_files` | `import_export` | `id` | `import_job_id`, `disk`, `file_path`, `sheet_name`, `header_row`, `detected_headers(json, overloaded)`, `row_count` | `import_job_id [cascade]` | PK | TS | `Extensions\ImportExport\Models\ImportFile` |
| 63 | `import_mappings` | `import_export` | `id` | `import_job_id`, `source_column`, `target_field`, `transform_rules(json)` | `import_job_id [cascade]` | `UQ(import_job_id, target_field)` | TS | `Extensions\ImportExport\Models\ImportMapping` |
| 64 | `import_staging_rows` | `import_export` | `id` | `import_job_id`, `import_file_id`, `row_number`, `raw/normalized_data/errors(json)`, `validation_status`, `has_lookup_issue` | `import_job_id/import_file_id [cascade]` | `IDX(import_job_id, validation_status)` | TS | `Extensions\ImportExport\Models\ImportStagingRow` |
| 65 | `notification_campaigns` | `campaigns` | `id` | `title`, `template_key`, `channels/audience_criteria(json)`, `status`, `scheduled/started/completed_at`, counts | `created_by [null]` | `IDX(status)`, `IDX(scheduled_at)` | TS+SD | `Models\NotificationCampaign` |
| 66 | `notification_campaign_recipients` | `campaigns` | `id` | `campaign_id`, `user_id`, `recipient_identifier`, `status`, `processed_at` | `campaign_id [cascade]`, `user_id [null]` | `IDX(campaign_id, status)` | TS | `Models\NotificationCampaignRecipient` |
| 67 | `organization_units` | `organization_scope` | `id` | `parent_id`, `code`, `name`, `type`, `is_active`, `metadata(json)` | `parent_id/created_by [null]` | `UQ(code)`, `IDX(type)` | TS+SD | `Extensions\OrganizationScope\Models\OrganizationUnit` |
| 68 | `iam_user_scopes` | `organization_scope` | `id` | `user_id`, `scope_type`, `scope_value`, `scope_label`, `is_active`, `metadata(json)` | `user_id [cascade]`, `granted_by [null]` | `UQ(user_id, scope_type, scope_value)`, `IDX(scope_type/value)` | TS+SD | `Platform\Iam\IamUserScope` |
| 69 | `letter_formats` | `document_numbering` | `id` | `name`, `code`, `pattern`, `default_prefix`, `padding_length`, `reset_frequency`, `current_sequence`, `last_reset_at` | `created/updated_by [null]` | `UQ(code)` | TS | `Models\LetterFormat` |
| 70 | `web_analytics_visits` | `visitor_analytics` | `id` | `method`, `path`, `url`, `device`, `platform`, `browser`, `ip_address`, `user_id`, `visited_at` | `user_id [null]` | 5 `IDX` (`method`, `device`, `visited_at + ip/browser/platform`) | TS | `Extensions\VisitorAndShortUrl\Models\WebAnalyticsVisit` |
| 71 | `shetabit_visits` | `visitor_analytics` | `id` | Tabel kompatibilitas legacy Shetabit (`geo_raw(json)`, morphs) | — | `IDX(method/created_at/ip)` | TS | Vendor `Shetabit\Visitor\Models\Visit` |
| 72 | `short_urls` | `short_urls` | `id` | `code`, `original_url`, `clicks_count`, `expires_at` | `created_by [null]` | `UQ(code)` | TS | `Models\ShortUrl` |

---

## 5. Daftar 14 Model *Orphan* & 19 Model Proxy Ganda
- **8 Model menunjuk tabel yang SUDAH DIHAPUS oleh `2026_12_04_000001`:** `BackupLog`, `BackupSchedule`, `StorageBrokenLink`, `StorageOrphanedFile`, `StorageUnusedAsset`, `StorageWhitelist`, `WaNotificationSetting`, `WaNotificationTemplate` *(perhatian: `Backup::logs()`, `StorageScanHistory::brokenLinks/orphanedFiles()`, dan `WaNotificationTemplate::findActiveByEvent()` tidak memiliki guard `Schema::hasTable`!)*.
- **6 Model menunjuk tabel yang TIDAK PERNAH ADA di migrasi:** `IamPermissionGroupItem`, `IamRoleMetadata`, `IamRoutePermission` (masing-masing ada di `app/Platform/Iam/` + proxy di `app/Models/Iam/`).
- **19 Proxy/Alias Model Ganda:** 12 di `app/Models/Iam/*`, 2 `App\Models\{Role,Permission}`, `App\Models\WebSettings`, `App\Models\System\SystemAuditLog`, `App\Models\System\ScheduledTaskLog`, serta 2 `class_alias()` untuk `Backup` (`App\Models\Backup` & `App\Models\System\Backup`).
- **1 Policy-only Dummy Model (sengaja tanpa tabel):** `App\Models\SystemManagement` (`$table = null`).

---

## 6. Dokumen Terkait
- [Schema Overview](schema-overview.md)
- [Entity Relationship Diagrams](entity-relationship.md)
- [Data Integrity Audit](data-integrity.md)
