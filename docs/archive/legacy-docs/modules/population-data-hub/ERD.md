# 07. Entity Relationship Diagram (ERD) — Population Data Hub

Diagram dipisahkan per domain agar mudah dibaca oleh developer dan arsitek database, sambil menunjukkan entitas penghubung utama (`persons`, `buildings`, `kks`, `form_answers`).

---

## 1. Domain Population & Identity

```mermaid
erDiagram
    persons ||--o{ person_identifiers : "has_history"
    persons ||--o{ person_contacts : "has_contacts"
    persons ||--o{ person_educations : "has_educations"
    persons ||--o{ person_employments : "has_employments"
    persons ||--o{ person_credentials : "has_credentials"
    persons ||--o{ person_data_conflicts : "has_conflicts"
    persons ||--o{ persons : "merged_into"
    temporary_niks }o--o| person_identifiers : "assigned_as_temp_nik"

    persons {
        bigint id PK
        uuid person_uuid UK
        varchar primary_nik "Partial UK (active non-temp)"
        boolean is_nik_temporary
        varchar nik_verification_status
        varchar full_name
        varchar gender
        date birth_date
        varchar religion
        boolean is_pekanbaru_resident
        varchar vital_status
        varchar identity_status
        bigint merged_into_person_id FK
        boolean is_surveyed
        varchar primary_source_type
    }

    person_identifiers {
        bigint id PK
        bigint person_id FK
        varchar identifier_type
        varchar identifier_value
        boolean is_primary
        varchar status
        varchar verification_status
        timestamp effective_from
        timestamp effective_to
    }

    person_contacts {
        bigint id PK
        bigint person_id FK
        varchar contact_type
        varchar contact_value
        boolean is_primary
        boolean is_verified
        varchar source_type
    }

    person_educations {
        bigint id PK
        bigint person_id FK
        varchar education_level
        varchar major
        boolean is_current
        bigint form_answer_id FK
    }

    person_employments {
        bigint id PK
        bigint person_id FK
        varchar record_kind
        varchar employment_status
        varchar occupation_type
        varchar company_name
        varchar job_title
        smallint start_year
        smallint end_year
        boolean is_current
    }

    person_credentials {
        bigint id PK
        bigint person_id FK
        varchar credential_type
        varchar title
        varchar issuer
        smallint issued_year
    }
```

---

## 2. Domain Household & Family

```mermaid
erDiagram
    persons ||--o{ kk_anggotas : "member_of_kk"
    kks ||--o{ kk_anggotas : "has_members"
    persons |o--o{ kks : "head_of_household"
    buildings |o--o{ kk_anggotas : "resides_at"
    form_answers |o--o{ kk_anggotas : "sourced_from"

    kks {
        bigint id PK
        varchar no_kk UK
        boolean is_kk_temporary
        bigint head_of_household_person_id FK
        varchar head_presence_status
        varchar status
        timestamp deleted_at
    }

    kk_anggotas {
        bigint id PK
        bigint person_id FK
        bigint kk_id FK
        bigint form_answer_id FK
        bigint building_id FK
        bigint kecamatan_id FK
        bigint kelurahan_id FK
        varchar status_hubungan
        boolean is_current
        varchar membership_status
        timestamp effective_from
        timestamp effective_to
        timestamp deleted_at
    }
```

---

## 3. Domain Building, Address & Domicile History

```mermaid
erDiagram
    kecamatan ||--o{ kelurahan : "contains"
    kelurahan ||--o{ buildings : "contains"
    regional_rws |o--o{ buildings : "target_rw"
    map_blocks |o--o{ buildings : "spatial_block"
    buildings ||--o{ building_ownerships : "owned_by"
    persons |o--o{ building_ownerships : "owns"
    buildings ||--o{ person_domicile_histories : "occupied_in_history"
    persons ||--o{ person_domicile_histories : "domicile_history"
    kks |o--o{ person_domicile_histories : "with_kk"
    buildings ||--o{ form_answer_locations : "surveyed_by"

    buildings {
        bigint id PK
        uuid building_uuid UK
        bigint latest_form_answer_id FK
        bigint kecamatan_id FK
        bigint kelurahan_id FK
        bigint regional_rw_id FK
        bigint map_block_id FK
        varchar rw
        varchar rt
        text full_address
        geography point_koordinat
        varchar building_type
        varchar building_sub_type
        varchar occupancy_status
        varchar habitability_status
        numeric land_area_m2
        numeric building_area_m2
        varchar electricity_va
        varchar imb_pbg_status
        int family_count
        int occupant_count
    }

    building_ownerships {
        bigint id PK
        bigint building_id FK
        bigint person_id FK
        varchar owner_nik
        varchar owner_name
        varchar ownership_scope
        varchar ownership_status
        boolean is_current
        bigint form_answer_id FK
    }

    person_domicile_histories {
        bigint id PK
        bigint person_id FK
        bigint building_id FK
        bigint kk_id FK
        bigint form_answer_id FK
        bigint kelurahan_id FK
        varchar event_type
        boolean is_current
        timestamp effective_from
        timestamp effective_to
    }
```

---

## 4. Domain Survey & Form (Dipertahankan + Sync Control)

```mermaid
erDiagram
    forms ||--o{ form_sections : "has"
    form_sections ||--o{ form_fields : "has"
    forms ||--o{ form_answers : "captures"
    form_answers ||--|| form_answer_locations : "has_location"
    form_answers ||--|| form_answer_workflow_states : "has_state"
    form_answers ||--o{ form_answer_workflow_histories : "has_workflow_log"
    form_answers ||--o{ form_answer_blocks : "in_blocks"
    form_answers ||--o{ form_answer_anomalies : "has_anomalies"
    form_answers ||--o| survey_sync_logs : "tracked_by"
    map_blocks ||--o{ form_answer_blocks : "contains"

    form_answers {
        bigint id PK
        bigint form_id FK
        bigint created_by FK
        jsonb answers
        json logs
        timestamp deleted_at
    }

    survey_sync_logs {
        bigint id PK
        bigint form_answer_id UK_FK
        int sync_version
        char payload_hash
        varchar status
        smallint attempts
        jsonb entities_summary
        text error_message
        timestamp last_synced_at
    }
```

---

## 5. Domain Dynamic Multi-OPD & Multi-Dataset Integration

> Diagram detail lengkap juga tersedia di [OPD_MULTI_DATASET_ARCHITECTURE.md](./OPD_MULTI_DATASET_ARCHITECTURE.md).

```mermaid
erDiagram
    opds ||--o{ opd_datasets : "provides"
    opd_datasets ||--o{ opd_dataset_connections : "channels_api_excel"
    opd_datasets ||--o{ opd_dataset_schemas : "schema_versions"
    opd_dataset_schemas ||--o{ opd_dataset_fields : "dynamic_fields"
    opd_datasets ||--o{ opd_ingestion_batches : "ingested_in"
    opd_datasets ||--o{ opd_dataset_records : "stores_records"
    opd_dataset_schemas ||--o{ opd_dataset_records : "mapped_with"
    opd_dataset_records ||--o{ opd_dataset_record_histories : "versioned_in"
    opd_dataset_records ||--o{ opd_person_matches : "matched_via_nik"
    persons |o--o{ opd_person_matches : "linked_opd_records"
    persons |o--o{ person_data_conflicts : "cross_source_conflicts"
    opd_datasets ||--o{ integrasi_opd_search_index : "gis_facet_index"

    opds {
        bigint id PK
        varchar code UK
        varchar name
        boolean is_active
    }

    opd_datasets {
        bigint id PK
        bigint opd_id FK
        varchar code UK
        varchar name
        varchar integration_channel
        boolean has_nik_attribute
        varchar history_policy
        bigint active_schema_version_id FK
    }

    opd_dataset_schemas {
        bigint id PK
        bigint dataset_id FK
        int version
        varchar status
        char schema_hash
    }

    opd_dataset_fields {
        bigint id PK
        bigint schema_id FK
        varchar source_field_name
        varchar field_key
        varchar data_type
        boolean is_nik_field
        boolean is_searchable_facet
        varchar canonical_attribute
    }

    opd_dataset_records {
        bigint id PK
        bigint dataset_id FK
        bigint schema_id FK
        varchar source_record_key
        varchar extracted_nik
        jsonb raw_payload
        jsonb mapped_payload
        char payload_hash
        varchar record_status
        varchar match_status
    }

    opd_person_matches {
        bigint id PK
        bigint person_id FK
        bigint record_id FK
        bigint dataset_id FK
        varchar matched_nik
        varchar match_method
        varchar match_status
        numeric confidence_score
    }
```
