# Security Center — Module PRD

## Module 09: Security Center

> **Priority**: P0 (Critical) | **Sprint**: 5.4 | **Effort**: 8 days
> **Role Access**: SUPER-ADMIN only

---

## 1. Overview

Security Center adalah pusat monitoring dan manajemen keamanan SURVEYOR. Mengingat sistem mengelola data PII sensitif (NIK, No KK), keamanan merupakan prioritas tertinggi.

## 2. Key Features

| Feature | Priority | Description |
|---------|----------|-------------|
| Login Monitor | Must | Table login attempts (success/fail) dengan IP, UA, timestamp |
| Brute-force Detection | Must | Auto-block IP setelah 5 failed attempts dalam 5 menit |
| Active Sessions | Must | List semua active sessions per user |
| IP Whitelist/Blacklist | Should | Manage allowed/blocked IPs |
| Force Logout | Must | Terminate session user tertentu |
| Security Event Log | Must | Log semua security events |
| 2FA Adoption Dashboard | Should | Persentase user yang sudah enable 2FA |
| Password Policy | Should | Enforce minimum requirements |
| Suspicious Activity | Should | Flag unusual patterns (login from new IP, etc) |

## 3. Database Schema

```sql
CREATE TABLE security_events (
    id              BIGSERIAL PRIMARY KEY,
    event_type      VARCHAR(50) NOT NULL,  -- login_success, login_failed, brute_force_blocked, ...
    user_id         BIGINT REFERENCES users(id),
    ip_address      INET,
    user_agent      TEXT,
    metadata        JSONB,
    severity        VARCHAR(10) DEFAULT 'info',
    created_at      TIMESTAMP DEFAULT NOW()
);

CREATE TABLE ip_blacklist (
    id              BIGSERIAL PRIMARY KEY,
    ip_address      INET NOT NULL UNIQUE,
    reason          TEXT,
    blocked_until   TIMESTAMP,
    created_by      BIGINT REFERENCES users(id),
    created_at      TIMESTAMP DEFAULT NOW()
);
```

## 4. Implementation (Table Pattern)

```php
class SecurityCenter extends Component
{
    use WithCustomPagination, WithTableFilter;

    // Login attempts table
    protected function filterDefinitions(): array
    {
        return [
            'filter_event_type' => ['field' => 'event_type', 'operator' => 'exact'],
            'filter_ip' => ['field' => 'ip_address', 'operator' => 'like'],
            'filter_severity' => ['field' => 'severity', 'operator' => 'exact'],
        ];
    }

    public function filterFields(): array { ... }
}
```

## 5. Acceptance Criteria

| # | Kriteria |
|---|---------|
| 1 | Login attempts ter-log dengan IP dan user agent |
| 2 | Brute-force auto-block berfungsi |
| 3 | Active sessions viewable dan terminatable |
| 4 | Security events searchable dan filterable |
| 5 | 2FA adoption metrics ditampilkan |
