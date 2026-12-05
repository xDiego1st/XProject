# 08 — Database Architecture, Schema Versioning & Migration Strategy

**Status:** `Target State` Database Blueprint  
**RDBMS Utama:** PostgreSQL 15+ (Optimasi penuh partisi & indeks JSON)  
**Kompatibilitas Portabilitas:** MySQL 8.0+ / MariaDB 10.11+ & SQLite 3.35+ (untuk instalasi ringan & pengujian terisolasi cepat)

---

## 1. Prinsip Desain Basis Data Target & Remediasi Cacat Audit

Berdasarkan audit terhadap 56 migrasi di `ProjectStarter` dan 137+ migrasi di `SIDAK`, arsitektur basis data `ProjectStarter v2.0` menetapkan 6 aturan desain utama:

1. **Squashed Clean Baseline Migrations**: Menghapus 3 berkas migrasi duplikat lintas folder, menghapus siklus *create-then-drop* 40 tabel `lltt_*` dan `paten_*`, menghapus 3 migrasi CMS `public_*`, dan merapikan urutan kronologis tanpa *timestamp* masa depan (`2027_*`).
2. **Cross-DBMS Schema Portability**: Menggunakan tipe kolom standar Laravel Schema Builder (`$table->json(...)` yang otomatis memetakan ke `jsonb` di PostgreSQL apabila dikonfigurasi atau melalui helper migrasi kondisional `Schema::getConnection()->getDriverName() === 'pgsql'`) serta membungkus indeks spesifik PostgreSQL (`GIN`, partisi deklaratif) dengan pemeriksaan driver agar `migrate:fresh` berjalan mulus di PostgreSQL, MySQL, dan SQLite.
3. **Zero Domain Foreign Keys in Core Tables**: Tabel inti (`users`, `roles`, `system_audit_logs`, `notifications`, `notification_deliveries`, `import_jobs`) bebas 100% dari kolom `nik`, `kecamatan_id`, `kelurahan_id`, `opd_id`, maupun `survey_id`.
4. **Konsolidasi Tabel Redundan**:
   - **9 tabel audit/aktivitas** → dikonsolidasikan menjadi **1 tabel utama `system_audit_logs`** (+ opsional `web_analytics_visits`).
   - **2 tabel user override IAM** (`iam_user_overrides` & `user_role_permission_overrides`) → disatukan ke **`iam_user_overrides`**.
   - **2 tabel template pesan** (`notification_templates` & `wa_notification_templates`) → disatukan ke **`notification_templates`**.
5. **Konvensi Audit, Soft Delete & Transaksi**:
   - Entitas master & transaksional penting (`users`, `forms`, `form_submissions`, `service_catalogs`, `organization_units`) menggunakan `SoftDeletes` tanpa pemangkasan otomatis 30 hari yang merusak histori referensi.
   - Mutasi multi-tabel (publikasi versi form, transisi workflow, penomoran surat `SELECT ... FOR UPDATE`, verifikasi OTP) wajib dibungkus `DB::transaction()`.
6. **Predikat SARGable & Indeks Komposit**: Seluruh kolom filter waktu (`occurred_at`, `created_at`, `expires_at`), status, dan polimorfik (`subject_type, subject_id`) dilengkapi indeks komposit terukur.

---

## 2. Spesifikasi Entitas & Tabel Inti per Domain

### 2.1. Domain 1 — Users, Authentication, RBAC & IAM (`13 Tabel`)

| Kandidat Tabel | PK & FK Utama | Unique & Index Penting | Kolom Utama, Tipe Data & Retensi |
|---|---|---|---|
| `users` | PK: `id` (`bigIncrements`); FK: `deleted_by -> users.id` (`nullOnDelete`) | Unique: `email`, `username`; Index: `[status_account, created_at]`, `phone_e164` | `name`, `username`, `email`, `phone_e164` (`varchar(24)` nullable), `email_verified_at`, `phone_verified_at`, `password`, `must_change_password` (`bool`), `two_factor_*`, `profile_photo_path`, `signature_path`, `signature_updated_at`, `status_account` (`tinyint`, default `1`), `locked_until` (`timestamp` nullable), `last_login_at`, `last_login_ip`, `last_seen`, `softDeletes`, `timestamps`. *(Retensi: Permanen selama audit mengacu).* |
| `password_reset_otps` | PK: `id`; FK: `user_id -> users.id` (`cascadeOnDelete`) | Unique: `challenge_id` (`uuid`); Index: `[user_id, purpose, consumed_at]`, `expires_at` | `channel` (`email\|whatsapp`), `otp_hash`, `destination_masked`, `attempts`, `max_attempts`, `resend_count`, `expires_at`, `verified_at`, `reset_token_hash`, `reset_token_expires_at`, `consumed_at`, `ip_address`, `timestamps`. *(Retensi: Prune harian > 7 hari).* |
| `roles` & `permissions` *(+3 tabel pivot Spatie)* | PK: `id`; FK: `permissions.group_id -> iam_permission_groups.id` | Unique: `[name, guard_name]`; Index: `roles.level`, `permissions.module` | `roles`: `name`, `guard_name`, `level` (`smallint` `0–100`), `description`, `is_system` (`bool`). `permissions`: `name`, `display_name`, `module`, `action`, `is_system`. |
| `iam_permission_groups` | PK: `id`; Self-FK: `parent_id` | Unique: `slug` | `name`, `slug`, `icon`, `sort_order`, `description`, `timestamps`. |
| `iam_user_overrides` | PK: `id`; FK: `user_id`, `permission_id`, `granted_by -> users.id` | Unique: `[user_id, permission_id]`; Index: `[user_id, effect, expires_at]` | `effect` (`allow\|deny`), `reason` (`text`), `expires_at` (`timestamp` nullable), `timestamps`. |
| `iam_role_menu_permissions` | PK: `id`; FK: `role_id -> roles.id`, `updated_by -> users.id` | Unique: `[role_id, menu_key]` | `menu_key`, `route_name`, `is_visible` (`bool`), `can_access` (`bool`), `timestamps`. |
| `iam_feature_flags` & `iam_feature_flag_targets` | PK: `id`; FK: `feature_flag_id` (`cascadeOnDelete`) | Unique: `iam_feature_flags.key`, `[feature_flag_id, target_type, target_id]` | `is_enabled`, `rollout_percentage` (`0–100`), `conditions` (`json`), `starts_at`, `ends_at`. |
| `organization_units` & `iam_user_scopes` *(Ext)* | PK: `id`; Self-FK `parent_id`; FK `user_id -> users.id` | Unique: `organization_units.code`, `[user_id, scope_type, scope_value]` | Pohon unit organisasi generik (`name`, `code`, `type`, `parent_id`, `is_active`) dan cakupan akses baris (`scope_type`, `scope_value`). |

### 2.2. Domain 2 — System Configuration, Queue, DB Monitor & Backup (`6 Tabel`)

| Kandidat Tabel | PK & FK Utama | Unique & Index Penting | Kolom Utama, Tipe Data & Retensi |
|---|---|---|---|
| `web_settings` | PK: `id`; FK: `updated_by -> users.id` | Unique: `key`; Index: `group` | `key` (`varchar(120)`), `group` (`branding\|system\|contact\|legal\|navigation`), `value` (`text` nullable), `value_type` (`string\|boolean\|integer\|json\|encrypted`), `is_public_safe` (`bool`), `timestamps`. |
| `iam_settings` | PK: `id`; FK: `updated_by -> users.id` | Unique: `key`; Index: `group` | Kebijakan keamanan runtime (`password.*`, `lockout.*`, `session.*`, `2fa.*`). |
| `scheduled_task_logs` | PK: `id` | Index: `[command_name, started_at]`, `[status, started_at]` | `command_name`, `status` (`running\|completed\|failed`), `duration_ms`, `exit_code`, `output_excerpt`, `started_at`, `finished_at`. *(Retensi: Prune 30 hari).* |
| `db_monitor_snapshots` & `db_slow_query_logs` | PK: `id` | Index: `captured_at`, `[query_hash, last_seen_at]`, `mean_time_ms` | Telemetri berkala koneksi/cache-hit/deadlock/ukuran DB & log query lambat tersanitasi (`sql_fingerprint`, `duration_ms`, `connection_name`). *(Retensi: Snapshot 30 hari, Slow Query 14 hari).* |
| `backups` | PK: `id`; FK: `created_by -> users.id`, `cloud_connection_id -> cloud_storage_connections.id` | Index: `[status, created_at]` | `filename`, `disk`, `path`, `backup_type` (`database\|full\|media`), `size_bytes` (`bigint`), `sha256_checksum` (`char(64)`), `is_encrypted` (`bool`), `cloud_upload_status`, `completed_at`, `timestamps`. |

### 2.3. Domain 3 — Unified Audit & Activity Ledger + Security Firewall (`2 Tabel Inti`)

| Kandidat Tabel | PK & FK Utama | Unique & Index Penting | Kolom Utama, Tipe Data & Retensi |
|---|---|---|---|
| `system_audit_logs` *(Monthly Range Partitioned on PG)* | PK: `[id, occurred_at]` (PG) / `id` (MySQL/SQLite) | Index: `[stream, occurred_at]`, `[actor_id, occurred_at]`, `[subject_type, subject_id, occurred_at]`, `correlation_id`, `[severity, occurred_at]` | `correlation_id` (`uuid`), `session_id`, `stream` (`AUTH\|IAM\|SECURITY\|DATA_DIFF\|SENSITIVE_ACCESS\|USER_ACTIVITY\|WORKFLOW\|SYSTEM`), `module`, `action`, `status`, `severity`, `actor_id`, `actor_type`, `actor_name`, `actor_role`, `actor_scope_type`, `actor_scope_id`, `subject_type`, `subject_id`, `subject_label`, `old_values` (`json`), `new_values` (`json`), `metadata` (`json`), `ip_address`, `http_method`, `request_path`, `user_agent`, `duration_ms`, `partition_key` (`char(7)` `YYYY-MM`), `chain_seq` (`bigint`), `prev_hmac` (`char(64)`), `row_hmac` (`char(64)`), `occurred_at`. *(Append-only; Retensi online 180 hari → arsip terenkripsi).* |
| `ip_blacklists` | PK: `id`; FK: `created_by -> users.id` | Unique: `ip_address`; Index: `[is_permanent, expires_at]` | `ip_address` (`varchar(45)`), `reason`, `source` (`auto_bruteforce\|manual`), `strikes` (`int`), `is_permanent` (`bool`), `expires_at`, `metadata` (`json`), `timestamps`. |

### 2.4. Domain 4 — Cloud Storage & Media (`5 Tabel`)
- `cloud_storage_connections` (`id`, `name`, `driver` [`local\|s3\|gdrive`], `is_default`, `is_active`, `credentials_encrypted` [`text` encrypted JSON], `root_folder`, `token_expires_at`, `health_status`, `last_checked_at`, `timestamps`).
- `cloud_storage_uploads` (`id`, `connection_id`, `subject_type`, `subject_id`, `local_path`, `remote_path`, `size_bytes`, `sha256_checksum`, `status`, `error_message`, `completed_at`, `timestamps`).
- `storage_scan_histories` & `storage_quarantined_files` & `storage_retention_rules` (menggantikan nama ambigu `StoragePolicy`).
- `media` (Spatie MediaLibrary dengan `model_id` `varchar(255)` dan kolom `disk` default `'private'`).

### 2.5. Domain 5 — Multi-Channel Notification & Campaigns (`6 Tabel`)
- `notification_templates` (`id`, `key` unique, `name`, `category`, `trigger_event`, `channels` `json`, `in_app_title`, `in_app_body`, `in_app_url`, `email_subject`, `email_body`, `wa_body`, `available_placeholders` `json`, `is_system`, `is_active`, `updated_by`, `timestamps`).
- `notifications` (`id`, `user_id` nullable, `type` `user\|role\|all\|system`, `target_roles` `json` nullable, `category`, `title`, `body`, `action_url`, `is_read`, `read_at`, `timestamps`) + `notification_user_reads` (`notification_id`, `user_id`, `read_at`, unique `[notification_id, user_id]`).
- `notification_deliveries` (`id`, `notification_id` nullable, `campaign_id` nullable, `user_id` nullable, `subject_type`, `subject_id`, `channel` `in_app\|email\|whatsapp\|broadcast`, `recipient_masked`, `template_key`, `idempotency_key` unique, `status` `pending\|sent\|failed\|skipped`, `attempts`, `error_message`, `sent_at`, `timestamps`).
- `user_notification_preferences` (`id`, `user_id`, `category`, `channel`, `is_enabled`, unique `[user_id, category, channel]`).
- `notification_campaigns` & `notification_campaign_recipients` *(Configurable Extension)*.

### 2.6. Domain 6 — Dynamic Form v2 (Hybrid Storage), Versioning & Generic Workflow (`10 Tabel`)

#### Strategi *Form Schema Versioning* & *Hybrid Submission Storage* (Kritis)
1. Saat admin merancang/mengedit formulir di Builder mandiri (`/system/forms` — `forms`, `form_sections`, `form_fields`), perubahan terjadi pada ruang kerja **Draft Builder** tanpa mengganggu formulir yang sedang tayang.
2. Saat admin menekan **Publish Version**, di dalam satu transaksi `DB::transaction()`:
   - Sistem menaikkan `version_number` (`1, 2, 3, ...`) dan membekukan seluruh definisi section, field (beserta `field_uuid`), opsi, aturan validasi, dan aturan kondisional ke dalam kolom JSON immutable `form_versions.schema_snapshot`.
   - `forms.current_published_version_id` menunjuk ke versi baru tersebut.
3. **Hybrid Submission Storage (`DEC-07`)**: Setiap `form_submissions` menyimpan `form_version_id` dan objek lengkap `answers` (`JSON`, termasuk repeater bersarang), **serta** secara otomatis memproyeksikan field ber-flag *searchable/reportable* ke tabel relasional terindeks `form_submission_values` (`submission_id`, `form_id`, `field_key`, `value_string`, `value_number`, `value_date`, `value_boolean`) untuk menjamin kecepatan filter, cek unik, dan agregasi statistik lintas PostgreSQL, MySQL, dan SQLite.

### 2.7. Domain 7 — Generic Import Engine & Conditional Utilities (`9 Tabel Ekstensi`)
- `import_mapping_profiles`, `import_mapping_profile_versions`, `import_jobs` (kolom `region_overrides` diganti menjadi `lookup_overrides` `json` generik), `import_files`, `import_mappings`, `import_staging_rows` (`has_lookup_issue` menggantikan `has_region_issue`).
- `service_catalogs` (bersih tanpa `price_umum`/`price_komersil`), `letter_formats`, `short_urls`, `web_analytics_visits` (opsional asinkron).

---

## 3. Conceptual Entity-Relationship Diagram (Mermaid ERD)

```mermaid
erDiagram
    USERS ||--o{ IAM_USER_OVERRIDES : "has overrides"
    USERS ||--o{ PASSWORD_RESET_OTPS : "requests otp"
    USERS ||--o{ USER_NOTIFICATION_PREFERENCES : "configures"
    USERS ||--o{ SYSTEM_AUDIT_LOGS : "acts as actor"
    USERS ||--o{ FORM_SUBMISSIONS : "submits"

    ROLES ||--o{ IAM_ROLE_MENU_PERMISSIONS : "controls menu"
    IAM_PERMISSION_GROUPS ||--o{ PERMISSIONS : "groups"
    PERMISSIONS ||--o{ IAM_USER_OVERRIDES : "targeted by"
    IAM_FEATURE_FLAGS ||--o{ IAM_FEATURE_FLAG_TARGETS : "rolls out to"

    CLOUD_STORAGE_CONNECTIONS ||--o{ CLOUD_STORAGE_UPLOADS : "stores"
    CLOUD_STORAGE_CONNECTIONS ||--o{ BACKUPS : "archives to"

    NOTIFICATION_TEMPLATES ||--o{ NOTIFICATION_DELIVERIES : "renders"
    NOTIFICATIONS ||--o{ NOTIFICATION_USER_READS : "read by"
    NOTIFICATIONS ||--o{ NOTIFICATION_DELIVERIES : "tracks delivery"
    NOTIFICATION_CAMPAIGNS ||--o{ NOTIFICATION_CAMPAIGN_RECIPIENTS : "targets"

    FORMS ||--o{ FORM_SECTIONS : "draft builder sections"
    FORM_SECTIONS ||--o{ FORM_FIELDS : "draft builder fields"
    FORM_FIELDS ||--o{ FORM_FIELDS : "repeater children"
    FORMS ||--o{ FORM_VERSIONS : "publishes immutable"
    FORM_VERSIONS ||--o{ FORM_SUBMISSIONS : "binds schema snapshot"
    FORM_SUBMISSIONS ||--o{ FORM_SUBMISSION_VALUES : "projects indexed values"
    FORMS ||--o{ SERVICE_CATALOGS : "optionally linked"

    WORKFLOW_DEFINITIONS ||--o{ WORKFLOW_STATUSES : "defines states"
    WORKFLOW_DEFINITIONS ||--o{ WORKFLOW_TRANSITIONS : "defines rules"
    WORKFLOW_STATUSES ||--o{ WORKFLOW_TRANSITIONS : "from / to"
    FORM_SUBMISSIONS ||--o| WORKFLOW_STATES : "current state (polymorphic)"
    WORKFLOW_STATES ||--o{ WORKFLOW_HISTORIES : "records approvals"

    USERS {
        bigint id PK
        string username UK
        string email UK
        string phone_e164
        tinyint status_account
        timestamp locked_until
        string signature_path
    }
    SYSTEM_AUDIT_LOGS {
        bigint id PK
        timestamp occurred_at PK
        uuid correlation_id
        string stream
        string module
        string action
        bigint actor_id FK
        string subject_type
        string subject_id
        json old_values
        json new_values
        char row_hmac
    }
    FORMS {
        bigint id PK
        string slug UK
        string title
        string status
        bigint current_published_version_id FK
    }
    FORM_VERSIONS {
        bigint id PK
        bigint form_id FK
        int version_number
        json schema_snapshot
        timestamp published_at
    }
    FORM_SUBMISSIONS {
        bigint id PK
        string reference_number UK
        bigint form_id FK
        bigint form_version_id FK
        bigint submitted_by FK
        boolean is_draft
        json answers
    }
    WORKFLOW_STATES {
        bigint id PK
        string subject_type
        string subject_id
        bigint current_status_id FK
        boolean is_rejected
        text rejection_note
    }
```

---

## 4. Strategi Organisasi Migrasi Masa Depan (`ProjectStarter v2.0`)

Untuk menggantikan struktur migrasi lama yang memuat duplikasi dan kode PostgreSQL mentah, seluruh migrasi `ProjectStarter v2.0` ditata dalam urutan numerik satu jalur di `database/migrations/` (tanpa pemanggilan ganda `loadMigrationsFrom` yang memicu duplikasi):

1. `0001_01_01_000000` – Core Framework & Neutral Users (`users`, `sessions`, `password_reset_tokens`, `password_reset_otps`, `jobs`, `failed_jobs`, `personal_access_tokens`).
2. `0001_01_02_000000` – Unified IAM & Feature Flags (`roles`, `permissions`, pivots, `iam_permission_groups`, `iam_user_overrides`, `iam_role_menu_permissions`, `iam_feature_flags`, `iam_settings`).
3. `0001_01_03_000000` – Application Config, Audit Ledger & Security (`web_settings`, `system_audit_logs`, `ip_blacklists`).
4. `0001_01_04_000000` – System Observability, Cloud Storage & Media (`scheduled_task_logs`, `db_monitor_snapshots`, `db_slow_query_logs`, `backups`, `cloud_storage_*`, `storage_*`, `media`).
5. `0001_01_05_000000` – Multi-Channel Notifications (`notification_templates`, `notifications`, `notification_user_reads`, `notification_deliveries`, `user_notification_preferences`).
6. `database/migrations/extensions/<extension_key>/*` – **Conditional Extension Migrations** (dimuat oleh `PlatformExtensionsServiceProvider` **hanya** apabila `config("platform.extensions.<extension_key>.enabled") === true`): `dynamic_forms` (`forms`, `form_sections`, `form_fields`, `form_versions`, `form_submissions`, `form_submission_values`), `workflow` (`workflow_*`), `service_catalog` (`service_catalogs`), `import_export` (`import_*`), `campaigns` (`notification_campaigns*`), `organization_scope` (`organization_units`, `iam_user_scopes`), `document_numbering` (`letter_formats`), `visitor_analytics` (`web_analytics_visits`), `short_urls` (`short_urls`).

> [!WARNING]
> **Pengingat Fase PRD:** Sesuai batasan tugas, tidak ada satu pun berkas migrasi yang dibuat, diubah, atau dijalankan saat ini. Rancangan urutan di atas merupakan cetak biru eksekusi untuk **Phase 1**.
