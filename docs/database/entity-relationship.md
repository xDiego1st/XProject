# Entity Relationship Diagrams (ERD)

Seluruh diagram ERD berikut dibangun **100% dari bukti migrasi (`database/migrations/**/*`) dan relasi model Eloquent aktual** (bukan asumsi). Relasi putus-putus/catatan menandakan tautan logis tanpa Foreign Key di level database.

---

## 1. Core Auth, Users & Unified IAM

```mermaid
erDiagram
    users ||--o{ password_reset_otps : "has OTP challenges"
    users ||--o{ sessions : "logical user_id (no DB FK)"
    users ||--o{ personal_access_tokens : "morphs tokenable"
    users ||--o{ model_has_roles : "morphs"
    roles ||--o{ model_has_roles : "assigned"
    roles ||--o{ role_has_permissions : "grants"
    permissions ||--o{ role_has_permissions : "granted"
    users ||--o{ model_has_permissions : "morphs"
    permissions ||--o{ model_has_permissions : "direct"
    iam_permission_groups ||--o{ iam_permission_groups : "parent_id"
    iam_permission_groups ||--o{ permissions : "group_id"
    users ||--o{ iam_user_overrides : "user_id"
    permissions ||--o{ iam_user_overrides : "permission_id"
    roles ||--o{ iam_role_menu_permissions : "role_id"
    iam_feature_flags ||--o{ iam_feature_flag_targets : "feature_flag_id"
    users ||--o{ iam_access_requests : "requester_id"
    iam_access_requests ||--o{ iam_access_request_comments : "access_request_id"
    users ||--o{ iam_user_scopes : "user_id"

    users {
        bigint id PK
        string username UK
        string email UK
        string phone_e164
        tinyint status_account
        boolean must_change_password
        timestamp locked_until
        timestamp deleted_at
    }
    roles {
        bigint id PK
        string name UK
        smallint level
        boolean is_system
    }
    permissions {
        bigint id PK
        bigint group_id FK
        string name UK
        string module
    }
    iam_user_overrides {
        bigint id PK
        bigint user_id FK
        bigint permission_id FK
        string effect
        timestamp expires_at
    }
    iam_feature_flags {
        bigint id PK
        string key UK
        boolean is_enabled
        tinyint rollout_percentage
    }
```

---

## 2. Audit, Security, System Ops, Storage & Notifications

```mermaid
erDiagram
    users ||--o{ ip_blacklists : "created_by"
    users ||--o{ web_settings : "updated_by"
    users ||--o{ system_audit_logs : "logical actor_id (no DB FK)"
    cloud_storage_connections ||--o{ cloud_storage_uploads : "connection_id"
    cloud_storage_connections ||--o{ backups : "cloud_connection_id"
    users ||--o{ backups : "created_by"
    users ||--o{ storage_scan_histories : "initiated_by"
    users ||--o{ storage_quarantined_files : "quarantined_by"
    notifications ||--o{ notification_user_reads : "notification_id"
    users ||--o{ notification_user_reads : "user_id"
    notifications ||--o{ notification_deliveries : "notification_id"
    users ||--o{ user_notification_preferences : "user_id"
    notification_campaigns ||--o{ notification_campaign_recipients : "campaign_id"
    notification_campaigns ||--o{ notification_deliveries : "logical campaign_id (no DB FK)"

    system_audit_logs {
        bigint id PK
        timestamp occurred_at PK
        uuid correlation_id
        string stream
        string action
        char partition_key
        bigint chain_seq
        char row_hmac
    }
    cloud_storage_connections {
        bigint id PK
        string driver
        text credentials_encrypted
        boolean is_default
    }
    backups {
        bigint id PK
        string filename
        bigint cloud_connection_id FK
        char sha256_checksum
        boolean is_encrypted
    }
    notifications {
        bigint id PK
        bigint user_id FK
        string type
        json target_roles
        json user_ids
    }
    notification_deliveries {
        bigint id PK
        bigint notification_id FK
        bigint campaign_id
        string channel
        string idempotency_key UK
        string status
    }
```

---

## 3. Dynamic Forms, Service Catalog & Unmounted Workflow

```mermaid
erDiagram
    forms ||--o{ form_sections : "form_id (cascade)"
    form_sections ||--o{ form_fields : "form_section_id (cascade)"
    form_fields ||--o{ form_fields : "parent_field_id (cascade)"
    forms ||--o{ form_statuses : "form_id (cascade)"
    forms ||--o{ form_answers : "form_id (cascade, legacy)"
    forms ||--o{ form_versions : "form_id (cascade)"
    forms ||--o{ form_submissions : "form_id (cascade)"
    form_versions ||--o{ form_submissions : "form_version_id (cascade)"
    form_submissions ||--o{ form_submission_values : "submission_id (cascade)"
    forms ||--o{ service_catalogs : "form_id (nullOnDelete)"
    service_catalogs ||--o{ service_catalogs : "parent_id (cascade)"
    workflow_definitions ||--o{ workflow_statuses : "UNMOUNTED MIGRATION"
    workflow_definitions ||--o{ workflow_transitions : "UNMOUNTED MIGRATION"
    workflow_definitions ||--o{ workflow_states : "UNMOUNTED MIGRATION"
    workflow_states ||--o{ workflow_histories : "UNMOUNTED MIGRATION"

    forms {
        bigint id PK
        string slug UK
        string status
        bigint current_published_version_id
        timestamp deleted_at
    }
    form_versions {
        bigint id PK
        bigint form_id FK
        int version_number
        json schema_snapshot
    }
    form_submissions {
        bigint id PK
        string reference_number UK
        bigint form_id FK
        bigint form_version_id FK
        json answers
    }
    form_submission_values {
        bigint id PK
        bigint submission_id FK
        string field_key
        string value_string
        decimal value_number
    }
    service_catalogs {
        bigint id PK
        bigint parent_id FK
        bigint form_id FK
        string name
    }
```

---

## 4. Import/Export, Organization Scope, Document Numbering, Analytics & Short URLs

```mermaid
erDiagram
    import_mapping_profiles ||--o{ import_mapping_profile_versions : "profile_id"
    import_mapping_profiles ||--o{ import_jobs : "profile_id"
    import_jobs ||--o{ import_files : "import_job_id"
    import_jobs ||--o{ import_mappings : "import_job_id"
    import_jobs ||--o{ import_staging_rows : "import_job_id"
    import_files ||--o{ import_staging_rows : "import_file_id"
    organization_units ||--o{ organization_units : "parent_id (nullOnDelete)"
    organization_units ||--o{ iam_user_scopes : "logical code = scope_value (no DB FK)"
    users ||--o{ letter_formats : "created_by"
    users ||--o{ web_analytics_visits : "user_id"
    users ||--o{ short_urls : "created_by"

    import_jobs {
        bigint id PK
        uuid job_uuid UK
        string adapter_key
        string status
        json lookup_overrides
    }
    organization_units {
        bigint id PK
        bigint parent_id FK
        string code UK
        string name
        string type
    }
    letter_formats {
        bigint id PK
        string code UK
        string pattern
        int current_sequence
    }
    short_urls {
        bigint id PK
        string code UK
        text original_url
        bigint clicks_count
    }
```

---

## 5. Dokumen Terkait
- [Schema Overview & Migrations](schema-overview.md)
- [Complete Table Catalog (72 Tables)](table-catalog.md)
- [Data Integrity Audit](data-integrity.md)
