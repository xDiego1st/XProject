# Complete Table Catalog (83 Tables) & Model Mapping

Dokumen ini menginventarisasi seluruh **83 tabel** dari **30 file migrasi** **xProject** (`50` Core/Platform/Opt-in + `33` Ekstensi), seluruh **14 model *orphan* sebelumnya telah dibersihkan** pada Stage 2, dan 2 tabel historis (`iam_access_requests*`) berstatus *schema-deprecated* non-destruktif tanpa model/rute aktif.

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
| 25 | `iam_access_requests` *(Schema-Deprecated)* | `id` | `requester_id`, `request_type`, `target_type/id/name`, `priority`, `status`, `reviewer_id`, `metadata(json)` | `requester_id [cascade]`, `reviewer/applied_by [null]` | `IDX(priority/status/requester_id/reviewer_id/created_at)` | TS+SD | **Retired** (0 model/rute aktif; dipertahankan non-destruktif) |
| 26 | `iam_access_request_comments` *(Schema-Deprecated)* | `id` | `access_request_id`, `user_id`, `comment`, `is_internal` | `access_request_id/user_id [cascade]` | `IDX(access_request_id)` | TS | **Retired** (0 model/rute aktif; dipertahankan non-destruktif) |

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

## 4. Extension, Security & Platform Tables (`39` Tabel Tambahan — Total `83` Tabel)

| # | Tabel | Extension / Domain | PK | Kolom Kunci & JSON | FKs & Cascade | Uniques / Indexes | TS/SD | Model Utama |
| :---: | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| 45 | `forms` | `dynamic_forms` | `id` | `name`, `slug`, `status`, `is_active`, `current_published_version_id` | `created/updated_by [null]` | `UQ(slug)`, `IDX(status)`, `IDX(is_active)` | TS+SD | `Models\DinamisForm\Form` |
| 46 | `form_sections` | `dynamic_forms` | `id` | `form_id`, `title`, `custom_conditions(json)`, `ordering`, `is_repeatable` | `form_id [cascade]` | `IDX(ordering)`, `IDX(form_id, ordering)` (`000003`) | TS | `Models\DinamisForm\FormSection` |
| 47 | `form_fields` | `dynamic_forms` | `id` | `form_section_id`, `parent_field_id`, `field_uuid`, `field_key`, `field_type`, `rules`, `is_sensitive`, `options/layout_config/custom_conditions/action_buttons(json)` | `form_section_id/parent_field_id [cascade]` | `IDX(field_uuid/field_key/ordering)` + composite `000003` | TS | `Models\DinamisForm\FormField` |
| 48 | `form_statuses` | `dynamic_forms` | `id` | `form_id`, `key`, `category`, `label`, `color`, `icon`, `order`, SOP cols (`sla_hours`, `allowed_roles(json)`, `allowed_from_keys(json)`, `requires_note`, `allow_requester`, `allow_revision`, `notify_applicant`) | `form_id [cascade]` | `UQ(form_id, key)`, `IDX(form_id, order)` (`idx_form_statuses_form_order`) | TS | `Models\DinamisForm\FormStatus` |
| 49 | `form_answers` | `dynamic_forms` | `id` | `form_id`, `created_by`, `answers(json)`, `logs(json)` (legacy) | `form_id [cascade]`, `created_by [null]` | `IDX(form_id, created_at)` | TS+SD | `Models\DinamisForm\FormAnswer` |
| 50 | `form_versions` | `dynamic_forms` | `id` | `form_id`, `version_number`, `schema_snapshot(json)`, `published_at` | `form_id [cascade]`, `published_by [null]` | `UQ(form_id, version_number)` | TS | `Extensions\DynamicForms\Models\FormVersion` |
| 51 | `form_submissions` | `dynamic_forms` | `id` | `reference_number`, `form_id`, `form_version_id`, `submitted_by`, `is_draft`, `answers(json)`, `submitted_at` | `form_id/form_version_id [cascade]`, `submitted_by [null]` | `UQ(reference_number)`, `IDX(form_id, deleted_at, created_at)` (`000022`) | TS+SD | `Extensions\DynamicForms\Models\FormSubmission` |
| 52 | `form_submission_values` | `dynamic_forms` | `id` | `submission_id`, `form_id`, `field_key`, `value_string(500)`, `value_number(18,4)`, `value_date`, `value_boolean` | `submission_id/form_id [cascade]` | `IDX(submission_id)` (`000003`) + 3 composite `IDX` | TS | `Extensions\DynamicForms\Models\FormSubmissionValue` |
| 53–57 | `workflow_definitions`, `workflow_statuses`, `workflow_transitions`, `workflow_states`, `workflow_histories` | `workflow` (**Active**) | `id` | Definisi SOP, status (+ `sla_hours`, `allow_revision`, `notify_applicant`), transisi (+ `allow_requester`), state polimorfik, riwayat transisi | Internal FK cascade/restrict | `UQ(key)`, `UQ(def, key)`, `UQ(subject_type, subject_id)` + 7 hot-path `IDX` (`000022`) | TS | `Extensions\Workflow\Models\{WorkflowDefinition,WorkflowStatus,WorkflowTransition,WorkflowState,WorkflowHistory}` |
| 58 | `service_catalogs` | `service_catalog` | `id` | `parent_id`, `form_id`, `name`, `type`, `is_active` | `parent_id [cascade]`, `form_id/created/updated_by [null]` | Indeks sekunder `parent_id`, `form_id`, `is_active`, `deleted_at` (`000003`) | TS+SD | `Models\ServiceCatalog` |
| 59–64 | `import_mapping_profiles`, `import_mapping_profile_versions`, `import_jobs`, `import_files`, `import_mappings`, `import_staging_rows` | `import_export` | `id` | Profil pemetaan, versi, job UUID, file metadata, kolom mapping, staging rows (`MassPrunable`) | FK cascade ke `import_jobs`/`profiles` | `UQ(job_uuid)`, `UQ(profile_id, version_number)` + indeks `000003` | TS / SD | `Extensions\ImportExport\Models\*` |
| 65–66 | `notification_campaigns`, `notification_campaign_recipients` | `campaigns` | `id` | Kampanye terjadwal, channels, audience criteria, recipient status | `campaign_id [cascade]` | `IDX(status)`, `IDX(scheduled_at)`, `IDX(campaign_id, status)` | TS / SD | `Models\NotificationCampaign`, `Models\NotificationCampaignRecipient` |
| 67–68 | `organization_units`, `iam_user_scopes` | `organization_scope` | `id` | Hierarki unit organisasi (`HasDataScope`) & penugasan scope pengguna | `parent_id`, `user_id [cascade]` | `UQ(code)`, `UQ(user_id, scope_type, scope_value)` + `000003` | TS+SD | `Extensions\OrganizationScope\Models\OrganizationUnit`, `Platform\Iam\IamUserScope` |
| 69 | `letter_formats` | `document_numbering` | `id` | `name`, `code`, `pattern`, `default_prefix`, `padding_length`, `reset_frequency`, `current_sequence`, `last_reset_at` | `created/updated_by [null]` | `UQ(code)` | TS | `Models\LetterFormat` |
| 70–71 | `web_analytics_visits`, `shetabit_visits` | `visitor_analytics` | `id` | `method`, `path`, `url`, `device`, `platform`, `browser`, `ip_address`, `user_id`, `visited_at` (`MassPrunable`) | `user_id [null]` | 5 composite `IDX` (`visited_at`, `ip`, `browser`, `platform`) | TS | `Extensions\VisitorAndShortUrl\Models\WebAnalyticsVisit` |
| 72 | `short_urls` | `short_urls` | `id` | `code`, `original_url`, `clicks_count`, `expires_at` | `created_by [null]` | `UQ(code)`, `IDX(expires_at)` (`000003`) | TS | `Models\ShortUrl` |
| 73 | `password_histories` | Core Auth (`2026_12_05_000001`) | `id` | `user_id`, `password`, `created_at` | `user_id [cascade]` | `IDX(user_id, created_at)` | `created_at` | `Platform\Auth\Models\PasswordHistory` |
| 74–75 | `system_announcements`, `system_announcement_dismissals` | Core Platform (`2026_12_05_000010`) | `id` | Pengumuman terjadwal per-role & status dismissal per-user | `announcement_id`, `user_id [cascade]` | `UQ(announcement_id, user_id)` | TS | `Platform\Announcements\Models\{SystemAnnouncement,SystemAnnouncementDismissal}` |
| 76–77 | `webhook_endpoints`, `webhook_deliveries` | `webhooks` (`2026_12_05_000012`) | `id` | Endpoint HMAC-SHA-256, circuit breaker, & delivery logs (`MassPrunable`) | `webhook_endpoint_id [cascade]` | `IDX(event, status)` | TS / SD | `Extensions\Webhooks\Models\{WebhookEndpoint,WebhookDelivery}` |
| 78–79 | `document_templates`, `generated_documents` | `document_generation` (`000013`) | `id` | Template HTML tersanitasi, nomor surat atomik, & hash SHA-256 publik | `template_id`, `generated_by [null]` | `UQ(verification_hash)` | TS / SD | `Extensions\DocumentGeneration\Models\{DocumentTemplate,GeneratedDocument}` |
| 80 | `saved_reports` | `reporting` (`2026_12_05_000014`) | `id` | Definisi laporan deklaratif (`source_key`, `columns`, `filters`) | `created_by [null]` | `IDX(source_key)` | TS | `Extensions\Reporting\Models\SavedReport` |
| 81–82 | `sso_oidc_providers`, `sso_oidc_identities` | `sso_oidc` (`2026_12_05_000015`, opt-in) | `id` | Provider OIDC (PKCE S256) & pemetaan identitas eksternal ke `user_id` | `provider_id`, `user_id [cascade]` | `UQ(slug)`, `UQ(provider_id, subject)` | TS | `Extensions\SsoOidc\Models\{SsoOidcProvider,SsoOidcIdentity}` |
| 83 | `ai_assistant_logs` | `ai_assistant` (`2026_12_05_000016`, opt-in) | `id` | Jejak penggunaan AI Copilot teredaksi PII & token budget (`MassPrunable`) | `user_id [null]` | `IDX(user_id, created_at)` | TS | `Extensions\AiAssistant\Models\AiAssistantLog` |

---

## 5. Status Pembersihan Model *Orphan* & Proxy Kompatibilitas
- **Model *Orphan* (14 file sebelumnya):** **0 tersisa** — seluruh 14 model tanpa tabel aktif telah dibersihkan pada Stage 2.
- **Tabel Schema-Deprecated:** `iam_access_requests` dan `iam_access_request_comments` tetap dipertahankan secara non-destruktif di `0001_01_02_000000` (tanpa model/rute/UI aktif) demi keamanan data historis saat upgrade.
- **Proxy Kompatibilitas Aktif (`app/Models/*`):** Dipertahankan untuk integritas `getMorphClass()` dan backward compatibility (mis. `App\Models\{Role,Permission}`, `App\Models\WebSettings`, `App\Models\System\{SystemAuditLog,ScheduledTaskLog}`, `App\Models\Iam\*`).

---

## 6. Dokumen Terkait
- [Schema Overview](schema-overview.md)
- [Entity Relationship Diagrams](entity-relationship.md)
- [Data Integrity Audit](data-integrity.md)
