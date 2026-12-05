# Audit Trail — Module PRD

## Module 10: Audit Trail

> **Priority**: P0 (Critical) | **Sprint**: 5.4 | **Effort**: 8 days
> **Role Access**: SUPER-ADMIN (full), ADMIN (view filtered)

---

## 1. Overview

Audit Trail mencatat seluruh aktivitas penting dalam sistem untuk keperluan audit, compliance UU PDP, dan investigasi insiden. Setiap perubahan data krusial HARUS tercatat dengan format who-what-when-where.

## 2. Key Features

| Feature | Priority | Description |
|---------|----------|-------------|
| Activity Log | Must | Full log: user, action, model, old/new values, IP, timestamp |
| Data Change History | Must | Before/after snapshot untuk setiap update |
| Filter & Search | Must | Filter by user, action, model, date range |
| Export Report | Must | Export ke Excel/PDF untuk auditor |
| User Session Log | Should | Login/logout history per user |
| Retention Policy | Should | Auto-archive setelah 1 tahun |
| Tamper Protection | Should | Hash chain untuk integrity verification |

## 3. Database Schema

```sql
CREATE TABLE audit_logs (
    id              BIGSERIAL PRIMARY KEY,
    user_id         BIGINT REFERENCES users(id),
    user_name       VARCHAR(100),
    action          VARCHAR(50) NOT NULL,  -- created, updated, deleted, restored, login, ...
    auditable_type  VARCHAR(100),          -- App\Models\SurveyAnswer
    auditable_id    BIGINT,
    old_values      JSONB,
    new_values      JSONB,
    ip_address      INET,
    user_agent      TEXT,
    url             TEXT,
    tags            VARCHAR(100)[],        -- ['critical', 'data-change']
    created_at      TIMESTAMP DEFAULT NOW()
);

-- Indexes for performance
CREATE INDEX idx_audit_user ON audit_logs(user_id);
CREATE INDEX idx_audit_action ON audit_logs(action);
CREATE INDEX idx_audit_model ON audit_logs(auditable_type, auditable_id);
CREATE INDEX idx_audit_created ON audit_logs(created_at DESC);
CREATE INDEX idx_audit_tags ON audit_logs USING GIN(tags);
```

## 4. Implementation

Table list menggunakan `WithCustomPagination` + `WithTableFilter` + Filter Panel.

```php
class AuditTrail extends Component
{
    use WithCustomPagination, WithTableFilter;

    protected function filterDefinitions(): array
    {
        return [
            'filter_user' => ['type' => 'relation', 'relation' => 'user', 'field' => 'name', 'operator' => 'like'],
            'filter_action' => ['field' => 'action', 'operator' => 'exact'],
            'filter_model' => ['field' => 'auditable_type', 'operator' => 'exact'],
            'filter_date_from' => ['type' => 'callback', ...],
            'filter_date_to' => ['type' => 'callback', ...],
        ];
    }
}
```

## 5. Models to Audit

| Model | Actions | Priority |
|-------|---------|----------|
| User | create, update, delete, login, logout, password_reset | Must |
| SurveyAnswer | create, update, delete, verify, reject | Must |
| KkAnggota | create, update, delete | Must |
| Backup | create, restore, delete | Must |
| WebSettings | update | Must |
| Role/Permission | assign, revoke | Must |

## 6. Acceptance Criteria

| # | Kriteria |
|---|---------|
| 1 | Semua aksi CRUD pada model kritis ter-log |
| 2 | Old/new values tersimpan untuk setiap update |
| 3 | Filter dan search berfungsi |
| 4 | Export ke Excel/PDF berhasil |
| 5 | Audit data tidak bisa dimodifikasi (append-only) |
