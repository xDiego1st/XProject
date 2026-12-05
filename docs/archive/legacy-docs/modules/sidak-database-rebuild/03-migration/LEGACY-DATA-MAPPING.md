# Legacy Data Mapping & Transformation Specification

## 1. Pemetaan Struktur Form

### `surveys` -> `forms`
```sql
INSERT INTO forms (id, name, slug, description, is_active, settings, created_at, updated_at)
SELECT 
    id, name, slug, description, is_active,
    '{"spatial_enabled": true, "workflow_enabled": true, "anomaly_enabled": true}'::jsonb,
    created_at, updated_at
FROM surveys;
```

### `survey_sections` -> `form_sections`
```sql
INSERT INTO form_sections (id, form_id, title, description, custom_conditions, ordering, is_repeatable, created_at, updated_at)
SELECT 
    id, survey_id, title, description, null, ordering, is_repeatable, created_at, updated_at
FROM survey_sections;
```

### `survey_fields` -> `form_fields`
```sql
INSERT INTO form_fields (
    id, form_section_id, parent_field_id, field_key, field_type,
    input_name, input_type, input_desc, placeholder, rules,
    is_repeatable, min_rows, max_rows, is_searchable, options,
    layout_config, custom_conditions, action_buttons, depends_on,
    ordering, created_at, updated_at
)
SELECT
    id, survey_section_id, parent_field_id, key, tipe_field,
    nama_input, tipe_input, desc_field, null, rules,
    is_repeatable, null, null, is_searchable, json_data_select,
    null, null, null, null,
    ordering, created_at, updated_at
FROM survey_fields;
```

---

## 2. Pemetaan & Dekomposisi `survey_answers`

### A. Inti Jawaban -> `form_answers`
```sql
INSERT INTO form_answers (id, form_id, created_by, answers, logs, created_at, updated_at, deleted_at)
SELECT id, survey_id, created_by, answers, logs, created_at, updated_at, deleted_at
FROM survey_answers;
```

### B. Ekstensi Spasial -> `form_answer_locations`
```sql
INSERT INTO form_answer_locations (
    form_answer_id, form_id, kelurahan_id, kecamatan_id,
    koordinat, latitude, longitude, point_koordinat,
    rw, rt, alamat, created_at, updated_at
)
SELECT 
    sa.id,
    sa.survey_id,
    sa.kelurahan_id,
    kel.kecamatan_id,
    sa.koordinat,
    CASE 
        WHEN sa.koordinat ~ '^-?[0-9]+\.?[0-9]*,-?[0-9]+\.?[0-9]*$' 
        THEN split_part(sa.koordinat, ',', 1)::numeric 
        ELSE NULL 
    END,
    CASE 
        WHEN sa.koordinat ~ '^-?[0-9]+\.?[0-9]*,-?[0-9]+\.?[0-9]*$' 
        THEN split_part(sa.koordinat, ',', 2)::numeric 
        ELSE NULL 
    END,
    sa.point_koordinat,
    sa.answers->'informasi_alamat'->>'rw',
    sa.answers->'informasi_alamat'->>'rt',
    sa.answers->'informasi_alamat'->>'alamat',
    sa.created_at,
    sa.updated_at
FROM survey_answers sa
LEFT JOIN kelurahan kel ON kel.id = sa.kelurahan_id;
```

### C. Ekstensi Status Workflow -> `form_answer_workflow_states`
```sql
INSERT INTO form_answer_workflow_states (
    form_answer_id, form_id, current_status_id,
    status_key, status_code, is_rejected, rejection_note,
    rejection_category, rejection_stage, last_action, last_action_at,
    created_at, updated_at
)
SELECT
    sa.id,
    sa.survey_id,
    CASE 
        WHEN sa.status_survey = 1 THEN (SELECT id FROM form_statuses WHERE form_id = sa.survey_id AND key = 'diajukan' LIMIT 1)
        WHEN sa.status_survey = 2 THEN (SELECT id FROM form_statuses WHERE form_id = sa.survey_id AND key = 'verifikasi_kelurahan' LIMIT 1)
        WHEN sa.status_survey >= 3 THEN (SELECT id FROM form_statuses WHERE form_id = sa.survey_id AND key = 'selesai' LIMIT 1)
        ELSE NULL
    END,
    CASE 
        WHEN sa.status_survey = 1 THEN 'diajukan'
        WHEN sa.status_survey = 2 THEN 'verifikasi_kelurahan'
        WHEN sa.status_survey >= 3 THEN 'selesai'
        ELSE 'diajukan'
    END,
    COALESCE(sa.status_survey, 1),
    COALESCE(sa.status_penolakan, false),
    sa.pesan_penolakan,
    CASE WHEN sa.status_penolakan IS TRUE THEN 'penolakan_lapangan' ELSE NULL END,
    CASE 
        WHEN sa.status_penolakan IS TRUE AND sa.status_survey = 1 THEN 'kelurahan'
        WHEN sa.status_penolakan IS TRUE AND sa.status_survey >= 2 THEN 'kecamatan'
        ELSE NULL
    END,
    CASE WHEN sa.status_penolakan IS TRUE THEN 'reject' ELSE 'verify' END,
    sa.updated_at,
    sa.created_at,
    sa.updated_at
FROM survey_answers sa;
```

### D. Relasi Blok Spasial -> `form_answer_blocks`
```sql
INSERT INTO form_answer_blocks (id, form_answer_id, form_id, map_block_id, created_at, updated_at)
SELECT id, survey_answer_id, survey_id, map_block_id, created_at, updated_at
FROM survey_has_blocks;
```

### E. Anomali Spasial -> `form_answer_anomalies`
```sql
INSERT INTO form_answer_anomalies (
    id, form_answer_id, form_id, rule_type,
    kelurahan_id, detected_kelurahan_id, reason, severity,
    is_ignored, point_koordinat, created_at, updated_at
)
SELECT
    id, survey_answer_id, 1, 'spatial_boundary',
    kelurahan_id, detected_kelurahan_id, reason, 'warning',
    is_ignored, point_koordinat, created_at, updated_at
FROM survey_answer_anomalies;
```
