# 03 — System Scope

## Lingkup Sistem SURVEYOR

> **Versi**: 2.0.0 | **Tanggal**: 26 Juni 2026

---

## 1. System Boundary

### 1.1 Dalam Lingkup (In Scope)

```
┌─────────────────────────────────────────────────────────────────────┐
│                        SURVEYOR SYSTEM BOUNDARY                     │
├─────────────────────────────────────────────────────────────────────┤
│                                                                      │
│  ┌────────────────────────────────────────────────────────────────┐  │
│  │                    CORE MODULES                                │  │
│  ├────────────────────────────────────────────────────────────────┤  │
│  │                                                                │  │
│  │  📊 Dashboard Module        📝 Survey Module                  │  │
│  │  ├─ Statistik real-time     ├─ Form dinamis                   │  │
│  │  ├─ Chart & summary         ├─ Verifikasi berjenjang         │  │
│  │  └─ Top surveyor            ├─ Deteksi anomali               │  │
│  │                              └─ Export (Excel/PDF/Word)        │  │
│  │                                                                │  │
│  │  🗺️ Map Module              👥 User Management                │  │
│  │  ├─ PostGIS map view        ├─ CRUD user                      │  │
│  │  ├─ Block persil            ├─ Role assignment                │  │
│  │  ├─ Kelurahan boundary      ├─ Reset password/2FA             │  │
│  │  └─ Google Maps overlay     └─ Bulk actions                   │  │
│  │                                                                │  │
│  │  📋 Data Warga Module       🔔 Notification Module            │  │
│  │  ├─ KK & Anggota KK        ├─ In-app notification            │  │
│  │  ├─ Filter & search         ├─ WhatsApp notification          │  │
│  │  └─ Detail modal            └─ Email notification             │  │
│  │                                                                │  │
│  └────────────────────────────────────────────────────────────────┘  │
│                                                                      │
│  ┌────────────────────────────────────────────────────────────────┐  │
│  │              SYSTEM MANAGEMENT MODULES (Phase 5)              │  │
│  ├────────────────────────────────────────────────────────────────┤  │
│  │                                                                │  │
│  │  🛡️ System Mgmt Center     💾 Backup Center                  │  │
│  │  ├─ System overview         ├─ Auto backup schedule           │  │
│  │  ├─ Module status           ├─ Manual backup trigger          │  │
│  │  ├─ Quick actions           ├─ Backup history & log           │  │
│  │  └─ System health card      ├─ Restore wizard                 │  │
│  │                              ├─ Integrity verification        │  │
│  │  📦 Storage Center           └─ Remote backup sync            │  │
│  │  ├─ Disk usage monitor                                        │  │
│  │  ├─ File type breakdown     🏥 Health Monitoring              │  │
│  │  ├─ Cleanup scheduler       ├─ Server metrics (CPU/RAM/Disk)  │  │
│  │  ├─ Media optimization      ├─ Application metrics            │  │
│  │  └─ Temporary file mgmt     ├─ Service status check           │  │
│  │                              ├─ Uptime history                 │  │
│  │  🗄️ Database Monitor        └─ Alert notifications            │  │
│  │  ├─ Connection pool                                           │  │
│  │  ├─ Query performance       📨 Queue Monitor                  │  │
│  │  ├─ Table statistics        ├─ Job queue dashboard            │  │
│  │  ├─ Index usage             ├─ Failed jobs viewer             │  │
│  │  ├─ Dead tuple monitor      ├─ Retry/delete actions           │  │
│  │  └─ Slow query log          └─ Queue worker status            │  │
│  │                                                                │  │
│  │  ⏰ Scheduler Monitor       📢 Notification Center           │  │
│  │  ├─ Cron job list           ├─ Multi-channel config           │  │
│  │  ├─ Execution history       ├─ Template management            │  │
│  │  ├─ Next run schedule       ├─ Delivery log                   │  │
│  │  └─ Failure alerts          └─ User preferences               │  │
│  │                                                                │  │
│  │  🔐 Security Center         📝 Audit Trail                   │  │
│  │  ├─ Login monitoring        ├─ Full activity log              │  │
│  │  ├─ Brute-force detect      ├─ Data change history            │  │
│  │  ├─ IP whitelist/blacklist  ├─ User session log               │  │
│  │  ├─ Session management      ├─ Export audit report            │  │
│  │  └─ Security alerts         └─ Compliance reporting           │  │
│  │                                                                │  │
│  │  🔧 Maintenance Center      ⚙️ System Settings               │  │
│  │  ├─ Maintenance mode        ├─ Global config                  │  │
│  │  ├─ Cache management        ├─ Feature flags                  │  │
│  │  ├─ Log viewer              ├─ Email/WA config                │  │
│  │  ├─ Artisan commands        ├─ Appearance settings            │  │
│  │  └─ System cleanup          └─ API key management             │  │
│  │                                                                │  │
│  │  👁️ Visitor Management      📱 Device Management             │  │
│  │  ├─ Visitor analytics       ├─ Active sessions                │  │
│  │  ├─ Page views              ├─ Device fingerprints            │  │
│  │  ├─ Browser/OS stats        ├─ Trusted devices                │  │
│  │  └─ Geographic data         └─ Force logout                   │  │
│  │                                                                │  │
│  │  🔑 Access Key Management                                    │  │
│  │  ├─ API token generation                                      │  │
│  │  ├─ Token rotation                                            │  │
│  │  ├─ Usage monitoring                                          │  │
│  │  └─ Expiration management                                     │  │
│  │                                                                │  │
│  └────────────────────────────────────────────────────────────────┘  │
│                                                                      │
└─────────────────────────────────────────────────────────────────────┘
```

### 1.2 Di Luar Lingkup (Out of Scope)

| Item | Alasan |
|------|--------|
| Aplikasi mobile native | Fokus web-based; mobile via responsive web |
| Integrasi SIAK Dukcapil | Belum ada MOU dan API resmi |
| E-Commerce / Payment | Bukan fungsi pendataan |
| CMS / Blog | Di luar kebutuhan |
| Multi-tenancy | Hanya untuk Kota Pekanbaru |
| AI/ML Predictive | Future phase |

---

## 2. Functional Requirements

### 2.1 Core Modules (Existing)

#### FR-01: Dashboard Module
| ID | Requirement | Priority | Status |
|----|-------------|----------|--------|
| FR-01.1 | Menampilkan total survey, terverifikasi, dan pending | Must | ✅ |
| FR-01.2 | Chart distribusi per kecamatan dan kelurahan | Must | ✅ |
| FR-01.3 | Top surveyor ranking | Should | ✅ |
| FR-01.4 | Filter berdasarkan wilayah (role-scoped) | Must | ✅ |
| FR-01.5 | Summary data warga dengan breakdown demografi | Should | ✅ |

#### FR-02: Survey Module
| ID | Requirement | Priority | Status |
|----|-------------|----------|--------|
| FR-02.1 | Form survey dinamis berdasarkan konfigurasi | Must | ✅ |
| FR-02.2 | Validasi real-time per field | Must | ✅ |
| FR-02.3 | Upload foto bukti survey | Must | ✅ |
| FR-02.4 | Capture koordinat GPS | Must | ✅ |
| FR-02.5 | Verifikasi kelurahan (status 1→2) | Must | ✅ |
| FR-02.6 | Verifikasi kecamatan (status 2→3) | Must | ✅ |
| FR-02.7 | Mekanisme penolakan dengan alasan | Must | ✅ |
| FR-02.8 | Deteksi anomali otomatis (rule-based) | Should | ✅ |
| FR-02.9 | Export data ke Excel/PDF | Must | ✅ |
| FR-02.10 | Bulk action (approve/reject/delete) | Should | ✅ |

#### FR-03: User Management
| ID | Requirement | Priority | Status |
|----|-------------|----------|--------|
| FR-03.1 | CRUD user dengan role assignment | Must | ✅ |
| FR-03.2 | 7 level role hierarkis | Must | ✅ |
| FR-03.3 | Wilayah-scoped access control | Must | ✅ |
| FR-03.4 | Reset password dan 2FA | Must | ✅ |
| FR-03.5 | SSO Pekanbaru integration | Should | ✅ |
| FR-03.6 | Table list dengan `WithCustomPagination` | Must | ✅ |
| FR-03.7 | Filter panel reusable | Must | ✅ |
| FR-03.8 | Bulk user management | Should | ✅ |

#### FR-04: Map Module
| ID | Requirement | Priority | Status |
|----|-------------|----------|--------|
| FR-04.1 | Map view data persil menggunakan PostGIS | Must | ✅ |
| FR-04.2 | Blok persil dengan warna-coded status | Must | ✅ |
| FR-04.3 | Boundary kelurahan overlay | Should | ✅ |
| FR-04.4 | Google Maps integration | Must | ✅ |
| FR-04.5 | Click-to-detail modal | Should | ✅ |

### 2.2 System Management Modules (Phase 5 — New)

#### FR-10: System Management Center
| ID | Requirement | Priority | Status |
|----|-------------|----------|--------|
| FR-10.1 | Overview dashboard dengan status semua modul | Must | 🔲 |
| FR-10.2 | Quick action panel (clear cache, restart queue, dll) | Must | 🔲 |
| FR-10.3 | System health cards (database, redis, queue, storage) | Must | 🔲 |
| FR-10.4 | Recent activity log summary | Should | 🔲 |
| FR-10.5 | Alert panel untuk critical issues | Must | 🔲 |
| FR-10.6 | Environment information display | Should | 🔲 |

#### FR-11: Backup Center
| ID | Requirement | Priority | Status |
|----|-------------|----------|--------|
| FR-11.1 | Scheduled automatic database backup (3x/hari) | Must | 🔲 |
| FR-11.2 | Manual backup trigger dengan progress indicator | Must | 🔲 |
| FR-11.3 | Backup history list dengan status dan ukuran | Must | 🔲 |
| FR-11.4 | Backup integrity verification (checksum/hash) | Must | 🔲 |
| FR-11.5 | One-click restore dari backup | Must | 🔲 |
| FR-11.6 | Remote backup ke server eksternal | Should | 🔲 |
| FR-11.7 | Backup retention policy (auto-purge old backups) | Must | 🔲 |
| FR-11.8 | Notification on backup success/failure | Must | 🔲 |
| FR-11.9 | Media files backup terpisah | Should | 🔲 |
| FR-11.10 | Point-in-time recovery (PITR) support | Could | 🔲 |

#### FR-12: Storage Center
| ID | Requirement | Priority | Status |
|----|-------------|----------|--------|
| FR-12.1 | Disk usage monitoring dengan visual chart | Must | 🔲 |
| FR-12.2 | Breakdown per tipe file (images, docs, logs) | Must | 🔲 |
| FR-12.3 | Large files detection dan cleanup suggestion | Should | 🔲 |
| FR-12.4 | Temporary files automatic cleanup | Must | 🔲 |
| FR-12.5 | Media optimization (compress images) | Should | 🔲 |
| FR-12.6 | Storage growth trend chart | Should | 🔲 |
| FR-12.7 | Alert pada threshold disk usage (80%, 90%, 95%) | Must | 🔲 |
| FR-12.8 | Orphaned media detection | Could | 🔲 |

#### FR-13: Health Monitoring
| ID | Requirement | Priority | Status |
|----|-------------|----------|--------|
| FR-13.1 | Server CPU, RAM, dan disk monitoring real-time | Must | 🔲 |
| FR-13.2 | Application response time monitoring | Must | 🔲 |
| FR-13.3 | Service status check (PostgreSQL, Redis, Nginx, Queue) | Must | 🔲 |
| FR-13.4 | Uptime percentage tracking | Must | 🔲 |
| FR-13.5 | SSL certificate expiration monitor | Should | 🔲 |
| FR-13.6 | DNS resolution check | Could | 🔲 |
| FR-13.7 | Auto-recovery actions (restart service) | Could | 🔲 |
| FR-13.8 | Historical metrics chart (24h, 7d, 30d) | Should | 🔲 |

#### FR-14: Database Monitor
| ID | Requirement | Priority | Status |
|----|-------------|----------|--------|
| FR-14.1 | Active connection monitoring | Must | 🔲 |
| FR-14.2 | Table size dan row count overview | Must | 🔲 |
| FR-14.3 | Index usage statistics | Should | 🔲 |
| FR-14.4 | Dead tuple monitoring (for VACUUM) | Must | 🔲 |
| FR-14.5 | Slow query log viewer | Must | 🔲 |
| FR-14.6 | Materialized view refresh monitor | Should | 🔲 |
| FR-14.7 | Connection pool utilization | Should | 🔲 |
| FR-14.8 | Database size growth trend | Should | 🔲 |

#### FR-15: Queue Monitor
| ID | Requirement | Priority | Status |
|----|-------------|----------|--------|
| FR-15.1 | Queue dashboard (pending, processing, completed, failed) | Must | 🔲 |
| FR-15.2 | Failed jobs list dengan error detail | Must | 🔲 |
| FR-15.3 | Retry individual atau bulk failed jobs | Must | 🔲 |
| FR-15.4 | Delete failed jobs | Must | 🔲 |
| FR-15.5 | Queue worker status monitoring | Must | 🔲 |
| FR-15.6 | Queue throughput metrics (jobs/minute) | Should | 🔲 |
| FR-15.7 | Job type breakdown chart | Should | 🔲 |
| FR-15.8 | Alert pada queue backlog threshold | Must | 🔲 |

#### FR-16: Scheduler Monitor
| ID | Requirement | Priority | Status |
|----|-------------|----------|--------|
| FR-16.1 | List semua scheduled tasks/cron jobs | Must | 🔲 |
| FR-16.2 | Last run dan next run timestamp | Must | 🔲 |
| FR-16.3 | Execution duration dan status (success/fail) | Must | 🔲 |
| FR-16.4 | Output log viewer per task | Should | 🔲 |
| FR-16.5 | Manual trigger scheduled task | Should | 🔲 |
| FR-16.6 | Alert pada scheduled task failure | Must | 🔲 |

#### FR-17: Notification Center
| ID | Requirement | Priority | Status |
|----|-------------|----------|--------|
| FR-17.1 | Multi-channel notification config (WA, Email, In-app) | Must | 🔲 |
| FR-17.2 | Notification template management | Should | 🔲 |
| FR-17.3 | Delivery status log per notification | Must | 🔲 |
| FR-17.4 | User notification preferences | Should | 🔲 |
| FR-17.5 | Broadcast notification ke group/role | Must | 🔲 |
| FR-17.6 | Notification queue status | Should | 🔲 |

#### FR-18: Security Center
| ID | Requirement | Priority | Status |
|----|-------------|----------|--------|
| FR-18.1 | Login attempt monitoring (success/fail) | Must | 🔲 |
| FR-18.2 | Brute-force attack detection dan blocking | Must | 🔲 |
| FR-18.3 | Active session viewer per user | Must | 🔲 |
| FR-18.4 | IP whitelist/blacklist management | Should | 🔲 |
| FR-18.5 | Forced session termination | Must | 🔲 |
| FR-18.6 | Security event log | Must | 🔲 |
| FR-18.7 | Password policy enforcement | Should | 🔲 |
| FR-18.8 | 2FA adoption monitoring | Should | 🔲 |
| FR-18.9 | CSRF/XSS protection status | Should | 🔲 |

#### FR-19: Audit Trail
| ID | Requirement | Priority | Status |
|----|-------------|----------|--------|
| FR-19.1 | Full activity log (who, what, when, where) | Must | 🔲 |
| FR-19.2 | Data change history (before/after) | Must | 🔲 |
| FR-19.3 | Filter dan search audit log | Must | 🔲 |
| FR-19.4 | Export audit report (Excel/PDF) | Must | 🔲 |
| FR-19.5 | Retention policy untuk audit data | Should | 🔲 |
| FR-19.6 | Compliance reporting | Should | 🔲 |
| FR-19.7 | Tamper-proof log storage | Should | 🔲 |

#### FR-20: Maintenance Center
| ID | Requirement | Priority | Status |
|----|-------------|----------|--------|
| FR-20.1 | Maintenance mode toggle (dengan custom message) | Must | 🔲 |
| FR-20.2 | Cache management (view, clear per type) | Must | 🔲 |
| FR-20.3 | Log file viewer dan download | Must | 🔲 |
| FR-20.4 | Artisan command runner (whitelisted) | Should | 🔲 |
| FR-20.5 | System cleanup wizard | Should | 🔲 |
| FR-20.6 | Maintenance schedule planner | Could | 🔲 |

#### FR-21: System Settings
| ID | Requirement | Priority | Status |
|----|-------------|----------|--------|
| FR-21.1 | Global configuration management | Must | 🔲 |
| FR-21.2 | Feature flags toggle | Should | 🔲 |
| FR-21.3 | Email/WhatsApp gateway config | Must | 🔲 |
| FR-21.4 | Appearance settings (logo, colors, title) | Should | 🔲 |
| FR-21.5 | API rate limiting config | Should | 🔲 |
| FR-21.6 | Sidebar configuration management | Must | Exists (config/sidebar.php) |

#### FR-22: Visitor Management
| ID | Requirement | Priority | Status |
|----|-------------|----------|--------|
| FR-22.1 | Visitor analytics (total visits, unique visitors) | Should | 🔲 |
| FR-22.2 | Page view tracking | Should | 🔲 |
| FR-22.3 | Browser dan OS distribution | Could | 🔲 |
| FR-22.4 | Geographic data visitor | Could | 🔲 |
| FR-22.5 | Visitor trend chart | Should | 🔲 |

#### FR-23: Device Management
| ID | Requirement | Priority | Status |
|----|-------------|----------|--------|
| FR-23.1 | Active session per device per user | Must | 🔲 |
| FR-23.2 | Device fingerprinting | Should | 🔲 |
| FR-23.3 | Trusted device management | Should | 🔲 |
| FR-23.4 | Force logout device tertentu | Must | 🔲 |
| FR-23.5 | Device history log | Should | 🔲 |

#### FR-24: Access Key Management
| ID | Requirement | Priority | Status |
|----|-------------|----------|--------|
| FR-24.1 | API token (Sanctum) generation dan listing | Must | 🔲 |
| FR-24.2 | Token permission scoping | Must | 🔲 |
| FR-24.3 | Token usage monitoring (last used, request count) | Should | 🔲 |
| FR-24.4 | Token rotation support | Should | 🔲 |
| FR-24.5 | Token expiration management | Must | 🔲 |
| FR-24.6 | Revoke token | Must | 🔲 |

---

## 3. Non-Functional Requirements

### 3.1 Performance

| Metrik | Target | Toleransi |
|--------|--------|-----------|
| P50 response time | ≤ 200ms | ≤ 500ms |
| P95 response time | ≤ 500ms | ≤ 1000ms |
| P99 response time | ≤ 1000ms | ≤ 2000ms |
| Database query time (avg) | ≤ 50ms | ≤ 200ms |
| Livewire component render | ≤ 300ms | ≤ 800ms |
| File upload (5MB) | ≤ 5s | ≤ 10s |
| Report generation | ≤ 30s | ≤ 60s |
| Concurrent users supported | 200+ | 500+ |

### 3.2 Reliability & Availability

| Metrik | Target |
|--------|--------|
| Uptime | ≥ 99.5% (≤ 43.8 jam/tahun downtime) |
| RTO | ≤ 4 jam |
| RPO | ≤ 1 jam |
| MTBF | ≥ 720 jam (30 hari) |
| MTTR | ≤ 2 jam |

### 3.3 Security

| Requirement | Detail |
|-------------|--------|
| Authentication | Laravel Fortify + 2FA + SSO |
| Authorization | Spatie Permission (role + permission based) |
| Data Encryption | TLS 1.3 in-transit, AES-256 at-rest (sensitive fields) |
| Session Management | Redis-backed, 120-minute timeout |
| Password Policy | Min 8 char, complexity requirements |
| OWASP Top 10 | Addressed via Laravel built-in protections |
| Audit Logging | All CRUD operations on sensitive data |
| Rate Limiting | API: 60 req/min, Login: 5 attempts/5 min |

### 3.4 Scalability

| Aspek | Current | Target |
|-------|---------|--------|
| Data records | 100.000+ | 1.000.000+ |
| Concurrent users | 50 | 200+ |
| Storage | 50GB | 500GB |
| Database size | 10GB | 100GB |

### 3.5 Maintainability

| Aspek | Standard |
|-------|----------|
| Code coverage | ≥ 60% (critical paths: 80%) |
| Documentation | All public APIs documented |
| Coding standard | PSR-12 + Laravel conventions |
| Dependency updates | Monthly security patches |
| Log retention | 90 days (application), 1 year (audit) |

---

## 4. Integration Points

### 4.1 External Systems

| System | Type | Protocol | Status |
|--------|------|----------|--------|
| SSO Pekanbaru | Authentication | OAuth 2.0 | ✅ Active |
| WhatsApp Gateway | Notification | REST API | ✅ Active |
| Google Maps API | Map tiles | REST API | ✅ Active |
| Mapillary | Street imagery | REST API | ✅ Active |

### 4.2 Internal Services

| Service | Purpose | Technology |
|---------|---------|------------|
| PostgreSQL | Primary database | TCP/5432 |
| Redis | Cache, session, queue | TCP/6379 |
| Nginx | Web server, reverse proxy | HTTP/HTTPS |
| Supervisor | Process management | Unix |
| Cron | Task scheduling | OS-level |

---

## 5. Data Requirements

### 5.1 Data Classification

| Kategori | Contoh Data | Classification | Retention |
|----------|-------------|---------------|-----------|
| PII Sensitif | NIK, No KK | 🔴 Confidential | Permanent |
| PII Umum | Nama, alamat | 🟠 Restricted | Permanent |
| Data Survey | Jawaban survey, foto | 🟡 Internal | Permanent |
| Data Sistem | Log, session | 🟢 Internal | 90 hari |
| Data Audit | Audit trail | 🟠 Restricted | 1 tahun |
| Data Publik | Statistik agregat | ⚪ Public | Permanent |

### 5.2 Data Volume Projections

| Tahun | Survey Answers | KK Anggotas | Media Files | DB Size | Storage |
|-------|---------------|-------------|-------------|---------|---------|
| 2025 | 50.000 | 200.000 | 100.000 | 5 GB | 20 GB |
| 2026 | 150.000 | 600.000 | 300.000 | 15 GB | 60 GB |
| 2027 | 300.000 | 1.200.000 | 600.000 | 30 GB | 120 GB |

---

> 📌 **Setiap penambahan scope baru harus melalui proses change request formal.**
