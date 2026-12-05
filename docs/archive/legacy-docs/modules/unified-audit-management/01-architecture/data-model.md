# Data Model & Entity Relationship Architecture

> **Modul**: Unified Audit & User Activity Management  
> **Format Diagram**: Mermaid Entity-Relationship Diagram (ERD)  

---

## 1. Unified Event Schema (Kanonikal Kontrak Data)

Setiap event audit di seluruh sistem mengikuti kanonikal kontrak data yang seragam sebelum didistribusikan ke tabel proyeksi spesifiknya:

```json
{
  "correlation_id": "018c2b74-8d9e-71a0-9c12-426614174000",
  "session_id": "kUIB1CW9fOPmYXKLpt5nlrkznKuY0cT2A0TUXTeZ",
  "timestamp": "2026-11-15T09:30:00.000Z",
  "actor": {
    "id": 1,
    "name": "Budi Santoso",
    "role": "VERIFIKATOR-KECAMATAN",
    "unit_type": "KECAMATAN",
    "unit_id": 3
  },
  "action": {
    "module": "e-surat",
    "category": "OPERATION",
    "name": "VERIFY_LETTER_SUBMISSION",
    "description": "Budi Santoso menyetujui verifikasi permohonan surat SKU-2026-0045"
  },
  "target": {
    "type": "PatenLetterSubmission",
    "id": 45,
    "name": "Surat Keterangan Usaha — Ny. Aminah"
  },
  "network": {
    "ip_address": "180.252.164.22",
    "user_agent": "Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/130.0.0.0",
    "device_type": "desktop",
    "browser": "Chrome",
    "os": "Windows"
  },
  "status": "SUCCESS",
  "risk_level": "LOW",
  "execution_time_ms": 42,
  "metadata": {
    "checklist_verified": true,
    "notes": "Seluruh berkas persyaratan lengkap dan sesuai KTP"
  }
}
```

---

## 2. Diagram Relasi Entitas (Database ERD)

```mermaid
erDiagram
    users ||--o{ user_activity_logs : "executes"
    users ||--o{ advanced_audit_logs : "mutates"
    users ||--o{ iam_audit_logs : "modifies_permissions"
    users ||--o{ iam_login_history : "logs_in"
    users ||--o{ security_events : "triggers_incident"
    users ||--o{ paten_audit_logs : "governs"

    users {
        bigint id PK
        string name
        string email
        string username
        bigint kelurahan_id FK
        bigint kecamatan_id FK
        timestamp last_seen
        timestamp created_at
    }

    user_activity_logs {
        bigint id PK
        uuid correlation_id
        string session_id
        bigint user_id FK
        string actor_name
        string actor_role
        string actor_unit_type
        bigint actor_unit_id
        string module
        string event_category
        string action
        text description
        string target_type
        bigint target_id
        string target_name
        inet ip_address
        text user_agent
        string device_type
        string browser
        string os
        text request_url
        string http_method
        string status
        string risk_level
        integer execution_time_ms
        jsonb metadata
        timestamp created_at
    }

    advanced_audit_logs {
        bigint id PK
        bigint user_id FK
        string actor_name
        string actor_role
        string event_type
        string auditable_type
        bigint auditable_id
        jsonb old_payload
        jsonb new_payload
        jsonb changed_columns
        inet ip_address
        text user_agent
        text request_url
        string hash_signature
        timestamp created_at
    }

    iam_audit_logs {
        bigint id PK
        bigint actor_id FK
        string actor_name
        string actor_role
        string event_type
        string target_type
        bigint target_id
        string target_name
        text description
        jsonb old_values
        jsonb new_values
        inet ip_address
        text user_agent
        jsonb metadata
        timestamp created_at
    }

    iam_login_history {
        bigint id PK
        bigint user_id FK
        string email
        string status
        string failure_reason
        inet ip_address
        text user_agent
        string device_type
        string browser
        string os
        string location_country
        string location_city
        string session_id
        jsonb metadata
        timestamp created_at
    }

    security_events {
        bigint id PK
        string event_type
        bigint user_id FK
        inet ip_address
        text user_agent
        jsonb metadata
        string severity
        timestamp created_at
        timestamp updated_at
    }

    ip_blacklists {
        bigint id PK
        inet ip_address
        string reason
        timestamp blocked_until
        integer strikes
        jsonb metadata
        timestamp created_at
        timestamp updated_at
    }

    paten_audit_logs {
        bigint id PK
        timestamp occurred_at
        bigint actor_user_id FK
        string actor_role
        string actor_unit_type
        bigint actor_unit_id
        string event_category
        string action_name
        string auditable_type
        bigint auditable_id
        jsonb old_values
        jsonb new_values
        string ip_address
        text user_agent
    }
```

---

## 3. Matriks Kolom Standar Antar Tabel

| Konsep Audit | `user_activity_logs` | `advanced_audit_logs` | `iam_audit_logs` | `iam_login_history` | `paten_audit_logs` |
|---|---|---|---|---|---|
| **ID Aktor** | `user_id` | `user_id` | `actor_id` | `user_id` | `actor_user_id` |
| **Snapshot Nama Aktor** | `actor_name` | `actor_name` | `actor_name` | Diturunkan dari User | Diturunkan dari User |
| **Snapshot Peran Aktor** | `actor_role` | `actor_role` | `actor_role` | Diturunkan dari User | `actor_role` |
| **Unit Kerja Wilayah** | `actor_unit_type` & `actor_unit_id` | - | - | - | `actor_unit_type` & `actor_unit_id` |
| **Jenis Event / Aksi** | `action` + `event_category` | `event_type` (`created`, dll.) | `event_type` (`role.created`) | `status` (`success`, `failed`) | `event_category` + `action_name` |
| **Target Entitas** | `target_type` + `target_id` + `target_name` | `auditable_type` + `auditable_id` | `target_type` + `target_id` + `target_name` | - | `auditable_type` + `auditable_id` |
| **Jejak Data Mutasi** | - | `old_payload` & `new_payload` | `old_values` & `new_values` | - | `old_values` & `new_values` |
| **Jejak Jaringan Klien** | `ip_address` & `user_agent` | `ip_address` & `user_agent` | `ip_address` & `user_agent` | `ip_address` & `user_agent` | `ip_address` & `user_agent` |
| **Metadata Perangkat/OS** | `device_type`, `browser`, `os` | - | - | `device_type`, `browser`, `os` | - |
| **Korelasi Request** | `correlation_id` (UUIDv7) | Ditambahkan via migrasi | Ditambahkan via migrasi | `session_id` | - |
| **Status / Severity** | `status` & `risk_level` | - | - | `status` | `severity` di `security_events` |
| **Integritas Kriptografis**| Standard append-only | `hash_signature` (SHA-256) | Mengikuti DB integrity | Standard append-only | Immutability exception |
