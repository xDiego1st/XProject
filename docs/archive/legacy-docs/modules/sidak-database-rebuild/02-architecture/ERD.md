# Entity Relationship Diagram (ERD) — Final SIDAK Architecture

```mermaid
erDiagram
    forms ||--o{ form_sections : "contains"
    forms ||--o{ form_statuses : "defines"
    forms ||--o{ form_status_transitions : "configures"
    forms ||--o{ form_answers : "collects"
    forms ||--o{ form_anomaly_rules : "specifies"

    form_sections ||--o{ form_fields : "contains"
    form_fields ||--o{ form_fields : "nested_parent"

    form_statuses ||--o{ form_status_transitions : "from_status"
    form_statuses ||--o{ form_status_transitions : "to_status"

    users ||--o{ form_answers : "created_by"

    form_answers ||--|| form_answer_locations : "has_location"
    form_answers ||--|| form_answer_workflow_states : "current_state"
    form_answers ||--o{ form_answer_workflow_histories : "workflow_audit"
    form_answers ||--o{ form_answer_blocks : "assigned_to_block"
    form_answers ||--o{ form_answer_anomalies : "detected_anomalies"
    form_answers ||--o{ kk_anggotas : "contains_residents"

    map_blocks ||--o{ form_answer_blocks : "contains_answers"
    kelurahan ||--o{ form_answer_locations : "administrative_kelurahan"
    kecamatan ||--o{ form_answer_locations : "administrative_kecamatan"
    form_anomaly_rules ||--o{ form_answer_anomalies : "rule_definition"

    forms {
        bigint id PK
        string name
        string slug UK
        text description
        jsonb settings
        boolean is_active
    }

    form_sections {
        bigint id PK
        bigint form_id FK
        string title
        integer ordering
        boolean is_repeatable
    }

    form_fields {
        bigint id PK
        bigint form_section_id FK
        bigint parent_field_id FK
        string field_key
        string field_type
        string input_name
        string input_type
        json options
    }

    form_answers {
        bigint id PK
        bigint form_id FK
        bigint created_by FK
        jsonb answers
        json logs
        timestamp deleted_at
    }

    form_answer_locations {
        bigint id PK
        bigint form_answer_id FK
        bigint form_id FK
        bigint kelurahan_id FK
        bigint kecamatan_id FK
        string koordinat
        geography point_koordinat
        string rw
        string rt
    }

    form_answer_workflow_states {
        bigint id PK
        bigint form_answer_id FK
        bigint form_id FK
        bigint current_status_id FK
        string status_key
        integer status_code
        boolean is_rejected
        text rejection_note
        string rejection_stage
    }

    form_answer_workflow_histories {
        bigint id PK
        bigint form_answer_id FK
        bigint form_id FK
        string action
        text action_message
        bigint actor_id
        string actor_name
        string actor_role
        jsonb meta
    }

    form_answer_blocks {
        bigint id PK
        bigint form_answer_id FK
        bigint form_id FK
        bigint map_block_id FK
    }

    form_answer_anomalies {
        bigint id PK
        bigint form_answer_id FK
        bigint form_id FK
        string rule_type
        text reason
        boolean is_ignored
        geography point_koordinat
    }
```
