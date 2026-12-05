# 06 — Roadmap

## Peta Jalan Pengembangan SURVEYOR

> **Versi**: 2.0.0 | **Tanggal**: 26 Juni 2026

---

## 1. Roadmap Overview

```
2025                          2026                          2027
Q3      Q4      Q1      Q2      Q3      Q4      Q1      Q2
│       │       │       │       │       │       │       │
├───────┤       │       │       │       │       │       │
│Phase 1│       │       │       │       │       │       │
│  MVP  │       │       │       │       │       │       │
│       ├───────┤       │       │       │       │       │
│       │Phase 2│       │       │       │       │       │
│       │MapView│       │       │       │       │       │
│       │       ├───────┤       │       │       │       │
│       │       │Phase 3│       │       │       │       │
│       │       │Verify │       │       │       │       │
│       │       │       ├───────┤       │       │       │
│       │       │       │Phase 4│       │       │       │
│       │       │       │Enterpr│       │       │       │
│       │       │       │       ├───────┼───────┤       │
│       │       │       │       │   Phase 5     │       │
│       │       │       │       │ System Mgmt   │       │
│       │       │       │       │  + Advanced   │       │
│       │       │       │       │       │       ├───────┤
│       │       │       │       │       │       │Phase 6│
│       │       │       │       │       │       │ Scale │
│       │       │       │       │       │       │       │
═══════════════════════════════════════════════════════════
```

---

## 2. Phase Detail

### Phase 1: MVP (Q3 2025) ✅ COMPLETED

**Objective**: Membangun fondasi sistem pendataan digital

| Feature | Deskripsi | Status |
|---------|-----------|--------|
| Authentication | Login, register, profile, 2FA | ✅ |
| User Management | CRUD user, role assignment | ✅ |
| Survey Form | Form dinamis, multi-section | ✅ |
| Data Warga | KK & anggota KK management | ✅ |
| Dashboard Basic | Statistik sederhana | ✅ |
| Export Excel | Export data ke XLSX | ✅ |
| Sidebar Config | Dynamic sidebar configuration | ✅ |
| Role System | 7 level role (Spatie Permission) | ✅ |

**Deliverables**:
- Core application deployed ke surveyor.pekanbaru.go.id
- 200+ user terdaftar
- Form survey data warga PKU aktif

---

### Phase 2: Map View & Spatial (Q4 2025) ✅ COMPLETED

**Objective**: Integrasi peta dan data geospasial

| Feature | Deskripsi | Status |
|---------|-----------|--------|
| PostGIS Extension | Enable PostGIS di PostgreSQL | ✅ |
| Map Blocks | Blok persil dengan geometri | ✅ |
| MVT (Map Vector Tiles) | Server-side tile rendering | ✅ |
| Google Maps Integration | Overlay dengan base map | ✅ |
| Kelurahan Boundaries | Batas wilayah kelurahan | ✅ |
| Survey-Block Linking | Menghubungkan survey ke blok | ✅ |
| Map View Page | Interactive map viewer | ✅ |

---

### Phase 3: Verifikasi & Quality (Q1 2026) ✅ COMPLETED

**Objective**: Workflow verifikasi berjenjang dan quality assurance

| Feature | Deskripsi | Status |
|---------|-----------|--------|
| Verifikasi Kelurahan | Approval status 1 → 2 | ✅ |
| Verifikasi Kecamatan | Approval status 2 → 3 | ✅ |
| Penolakan Data | Mekanisme reject dengan alasan | ✅ |
| Deteksi Anomali | Rule-based anomaly detection | ✅ |
| Anomaly Dashboard | Table list data anomali | ✅ |
| Notification WA | WhatsApp notification via gateway | ✅ |
| SSO Integration | SSO Pekanbaru OAuth 2.0 | ✅ |
| Materialized Views | MV untuk dashboard performance | ✅ |

---

### Phase 4: Enterprise Features (Q2 2026) ✅ COMPLETED

**Objective**: Fitur enterprise dan optimasi performa

| Feature | Deskripsi | Status |
|---------|-----------|--------|
| Reusable Table Pattern | `WithCustomPagination` trait | ✅ |
| Filter Panel Reusable | `WithTableFilter` + `FilterPanel` component | ✅ |
| Bulk Actions | Bulk approve/reject/delete via job | ✅ |
| Job Tracking | `WithJobProgress` real-time | ✅ |
| PDF Export | DOMPDF + FPDF export | ✅ |
| Barcode Generation | Milon/Barcode integration | ✅ |
| Import Excel | Maatwebsite Excel import | ✅ |
| Performance Optimization | Indexing, query optimization | ✅ |
| SweetAlert Integration | `WithSweetAlert` trait | ✅ |
| Media Library | Spatie Media Library integration | ✅ |

---

### Phase 5: System Management & Advanced Security (Q3-Q4 2026) 🔄 IN PROGRESS

**Objective**: System management center, monitoring, backup, keamanan lanjutan

#### Sprint 5.1 — Foundation (Minggu 1-3)

| Feature | Priority | Effort | Deskripsi |
|---------|----------|--------|-----------|
| System Management Center | P0 | 5d | Hub untuk semua modul manajemen |
| Health Monitoring | P0 | 5d | CPU, RAM, disk, service status monitoring |
| Database Monitor | P0 | 3d | Connection, tables, slow queries |
| Sidebar Integration | P0 | 1d | Menambahkan menu System Management di sidebar |

#### Sprint 5.2 — Backup & Storage (Minggu 4-6)

| Feature | Priority | Effort | Deskripsi |
|---------|----------|--------|-----------|
| Backup Center | P0 | 8d | Auto backup, restore, integrity check |
| Storage Center | P1 | 5d | Disk monitoring, cleanup, optimization |
| Backup Notification | P0 | 2d | Email/WA alert pada backup events |

#### Sprint 5.3 — Queue & Scheduler (Minggu 7-8)

| Feature | Priority | Effort | Deskripsi |
|---------|----------|--------|-----------|
| Queue Monitor | P0 | 5d | Job dashboard, failed jobs, retry |
| Scheduler Monitor | P1 | 3d | Cron list, execution history |

#### Sprint 5.4 — Security & Audit (Minggu 9-12)

| Feature | Priority | Effort | Deskripsi |
|---------|----------|--------|-----------|
| Security Center | P0 | 8d | Login monitor, brute-force, IP mgmt |
| Audit Trail | P0 | 8d | Activity log, data change history |
| Notification Center Enhanced | P1 | 5d | Multi-channel, templates |

#### Sprint 5.5 — Maintenance & Config (Minggu 13-16)

| Feature | Priority | Effort | Deskripsi |
|---------|----------|--------|-----------|
| Maintenance Center | P1 | 5d | Maintenance mode, cache, logs |
| System Settings Enhanced | P1 | 5d | Config management, feature flags |
| Visitor Management | P2 | 3d | Analytics, page views |
| Device Management | P2 | 3d | Active sessions, trusted devices |
| Access Key Management | P2 | 3d | API tokens, rotation |

---

### Phase 6: Scale & Integration (Q1-Q2 2027) 🔲 PLANNED

**Objective**: Skalabilitas, integrasi lanjutan, dan optimasi

| Feature | Priority | Deskripsi |
|---------|----------|-----------|
| Database Partitioning | P1 | Partition large tables by date/region |
| Read Replica | P2 | PostgreSQL streaming replication |
| API v2 | P1 | Enhanced REST API dengan versioning |
| Webhook System | P2 | Event-driven integration layer |
| Report Generator | P1 | Custom report builder |
| Dashboard Builder | P2 | Customizable dashboard widgets |
| Offline Mode | P3 | Service worker untuk basic offline support |
| Multi-language | P3 | i18n support (ID + EN) |
| Data Lake Integration | P3 | Export ke data warehouse |

---

## 3. Module Implementation Order (Phase 5)

Urutan implementasi berdasarkan prioritas dan dependensi:

```
Week 1-2:   ┌──────────────────────────┐
            │ 00-System Mgmt Center    │ ◄── Foundation: hub semua modul
            │ 04-Health Monitoring     │ ◄── Dependency: monitoring base
            └────────────┬─────────────┘
                         │
Week 3-4:   ┌────────────┴─────────────┐
            │ 05-Database Monitor      │ ◄── Depends: Health Monitoring
            │ 01-Dashboard (enhanced)  │ ◄── Depends: System Mgmt Center
            └────────────┬─────────────┘
                         │
Week 5-7:   ┌────────────┴─────────────┐
            │ 02-Backup Center         │ ◄── Critical: data protection
            │ 03-Storage Center        │ ◄── Depends: Health Monitoring
            └────────────┬─────────────┘
                         │
Week 8-9:   ┌────────────┴─────────────┐
            │ 06-Queue Monitor         │ ◄── Depends: Health Monitoring
            │ 07-Scheduler Monitor     │ ◄── Independent
            └────────────┬─────────────┘
                         │
Week 10-12: ┌────────────┴─────────────┐
            │ 09-Security Center       │ ◄── Critical: keamanan
            │ 10-Audit Trail           │ ◄── Depends: Security Center
            └────────────┬─────────────┘
                         │
Week 13-14: ┌────────────┴─────────────┐
            │ 08-Notification Center   │ ◄── Enhancement existing
            │ 11-Maintenance Center    │ ◄── Independent
            └────────────┬─────────────┘
                         │
Week 15-16: ┌────────────┴─────────────┐
            │ 12-System Settings       │ ◄── Enhancement existing
            │ 13-Visitor Management    │ ◄── Uses: shetabit/visitor
            │ 14-Device Management     │ ◄── Depends: Security Center
            │ 15-Access Key            │ ◄── Uses: Sanctum tokens
            └──────────────────────────┘
```

---

## 4. Sidebar Configuration Plan (Phase 5)

### New Sidebar Menu Structure

```php
// config/sidebar.php — Tambahan untuk Phase 5

/*
 * |--------------------------------------------------------------------------
 * | SYSTEM MANAGEMENT (SUPER-ADMIN Only)
 * |--------------------------------------------------------------------------
 */
[
    'heading' => 'System Management',
],
[
    'label' => 'System Center',
    'icon' => 'ni ni-setting',
    'min_role_level' => 8,
    'children' => [
        ['label' => 'System Overview',    'icon' => 'ni ni-dashboard',     'route' => 'system.overview',     'min_role_level' => 8],
        ['label' => 'Backup Center',      'icon' => 'ni ni-download-cloud','route' => 'system.backup',       'min_role_level' => 8],
        ['label' => 'Storage Center',     'icon' => 'ni ni-server',        'route' => 'system.storage',      'min_role_level' => 8],
        ['label' => 'Health Monitor',     'icon' => 'ni ni-activity-round','route' => 'system.health',       'min_role_level' => 8],
        ['label' => 'Database Monitor',   'icon' => 'ni ni-db',            'route' => 'system.database',     'min_role_level' => 8],
        ['label' => 'Queue Monitor',      'icon' => 'ni ni-loader',        'route' => 'system.queue',        'min_role_level' => 8],
        ['label' => 'Scheduler Monitor',  'icon' => 'ni ni-calendar',      'route' => 'system.scheduler',    'min_role_level' => 8],
    ],
],
[
    'label' => 'Security & Audit',
    'icon' => 'ni ni-shield-star',
    'min_role_level' => 8,
    'children' => [
        ['label' => 'Security Center',    'icon' => 'ni ni-lock-alt',      'route' => 'system.security',     'min_role_level' => 8],
        ['label' => 'Audit Trail',        'icon' => 'ni ni-file-text',     'route' => 'system.audit',        'min_role_level' => 7],
        ['label' => 'Notification Center','icon' => 'ni ni-bell',          'route' => 'system.notification', 'min_role_level' => 7],
    ],
],
[
    'label' => 'Maintenance',
    'icon' => 'ni ni-opt',
    'min_role_level' => 8,
    'children' => [
        ['label' => 'Maintenance Center', 'icon' => 'ni ni-setting-alt',   'route' => 'system.maintenance',  'min_role_level' => 8],
        ['label' => 'System Settings',    'icon' => 'ni ni-opt-alt',       'route' => 'system.settings',     'min_role_level' => 8],
        ['label' => 'Visitor Analytics',  'icon' => 'ni ni-eye',           'route' => 'system.visitors',     'min_role_level' => 8],
        ['label' => 'Device Management',  'icon' => 'ni ni-mobile',        'route' => 'system.devices',      'min_role_level' => 8],
        ['label' => 'Access Keys',        'icon' => 'ni ni-signin',        'route' => 'system.keys',         'min_role_level' => 8],
    ],
],
```

---

## 5. Release Strategy

| Release Type | Frequency | Scope | Deployment |
|-------------|-----------|-------|------------|
| Hotfix | As needed | Bug fix critical | Immediate |
| Patch | Weekly | Bug fixes, minor improvements | Rolling |
| Minor | Bi-weekly (per sprint) | New features, enhancements | Scheduled |
| Major | Per phase | Phase completion | Planned downtime |

### Deployment Checklist

- [ ] All tests passing
- [ ] Code review approved
- [ ] Database migration tested
- [ ] Backup taken before deployment
- [ ] Staging tested
- [ ] Rollback plan documented
- [ ] Stakeholders notified
- [ ] Deployment window confirmed
- [ ] Post-deployment verification

---

## 6. Dependencies & Risks

### 6.1 External Dependencies

| Dependency | Risk | Mitigation |
|------------|------|------------|
| SSO Pekanbaru | Service downtime | Fallback ke local login |
| WhatsApp Gateway | API changes/downtime | Queue retry + fallback email |
| Google Maps API | Quota exceeded | Rate limiting + caching tiles |
| PostgreSQL 16 | Upgrade needed | Test di staging first |
| Redis | Memory limits | Monitor + eviction policy |

### 6.2 Internal Risks

| Risk | Impact | Probability | Mitigation |
|------|--------|-------------|------------|
| Developer bandwidth | Delay | Medium | Prioritization + phased delivery |
| Scope creep | Budget/time overrun | High | Strict change management |
| Technical debt | Quality degradation | Medium | Refactoring budget in each sprint |
| User resistance | Low adoption | Low | Training + UX improvement |

---

> 📌 **Roadmap direvisi setiap kuartal berdasarkan feedback stakeholder dan perubahan prioritas.**
