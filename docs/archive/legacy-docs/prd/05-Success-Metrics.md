# 05 — Success Metrics

## KPI, SLA, dan Metrik Keberhasilan

> **Versi**: 2.0.0 | **Tanggal**: 26 Juni 2026

---

## 1. Key Performance Indicators (KPI)

### 1.1 KPI Operasional

| ID | KPI | Formula | Target | Frekuensi Pengukuran |
|----|-----|---------|--------|---------------------|
| KPI-01 | Coverage Pendataan | (Total KK ter-survey / Total KK Pekanbaru) × 100% | ≥ 95% | Bulanan |
| KPI-02 | Tingkat Verifikasi | (Data terverifikasi kecamatan / Total data) × 100% | ≥ 80% | Mingguan |
| KPI-03 | Tingkat Anomali | (Data anomali / Total data) × 100% | ≤ 5% | Mingguan |
| KPI-04 | Waktu Input per KK | Average time from start to submit | ≤ 10 menit | Harian |
| KPI-05 | Waktu Verifikasi | Average time from submit to verified | ≤ 48 jam | Mingguan |
| KPI-06 | Active User Rate | (User login 7 hari terakhir / Total user) × 100% | ≥ 70% | Mingguan |

### 1.2 KPI Teknis

| ID | KPI | Formula | Target | Frekuensi |
|----|-----|---------|--------|-----------|
| KPI-07 | System Uptime | (Uptime minutes / Total minutes) × 100% | ≥ 99.5% | Bulanan |
| KPI-08 | Response Time P95 | 95th percentile response time | ≤ 500ms | Real-time |
| KPI-09 | Error Rate | (5xx errors / Total requests) × 100% | ≤ 0.1% | Harian |
| KPI-10 | Backup Success Rate | (Successful backups / Total scheduled) × 100% | 100% | Harian |
| KPI-11 | Queue Health | (Failed jobs / Total jobs) × 100% | ≤ 1% | Harian |
| KPI-12 | Database Performance | Average query execution time | ≤ 50ms | Real-time |

### 1.3 KPI Keamanan

| ID | KPI | Formula | Target | Frekuensi |
|----|-----|---------|--------|-----------|
| KPI-13 | Security Incidents | Total security incidents per bulan | 0 critical | Bulanan |
| KPI-14 | Data Breach | Total data breach incidents | 0 | Ongoing |
| KPI-15 | 2FA Adoption | (Users with 2FA / Total admin users) × 100% | ≥ 90% | Bulanan |
| KPI-16 | Failed Login Rate | (Failed logins / Total login attempts) × 100% | ≤ 5% | Harian |
| KPI-17 | Audit Coverage | (Audited actions / Total critical actions) × 100% | 100% | Bulanan |

---

## 2. Service Level Agreement (SLA)

### 2.1 Availability SLA

| Tier | Service | Target Uptime | Max Downtime/Month | Response Time |
|------|---------|---------------|---------------------|---------------|
| Tier 1 | Core System (Login, Survey, Dashboard) | 99.5% | 3.6 jam | ≤ 500ms |
| Tier 2 | Map View, Export, Notification | 99.0% | 7.2 jam | ≤ 1000ms |
| Tier 3 | System Management, Monitoring | 98.0% | 14.4 jam | ≤ 2000ms |

### 2.2 Incident Response SLA

| Severity | Deskripsi | Response Time | Resolution Time | Notification |
|----------|-----------|---------------|-----------------|--------------|
| 🔴 P1 Critical | System down, data loss, security breach | ≤ 15 menit | ≤ 4 jam | Immediate (WA + Phone) |
| 🟠 P2 High | Major feature unavailable, performance degradation | ≤ 30 menit | ≤ 8 jam | Within 30 min (WA + Email) |
| 🟡 P3 Medium | Minor feature issue, workaround available | ≤ 2 jam | ≤ 24 jam | Within 2 hours (Email) |
| 🟢 P4 Low | Cosmetic issue, enhancement request | ≤ 8 jam | Next sprint | Next business day (Email) |

### 2.3 Backup SLA

| Metric | Target | Measurement |
|--------|--------|-------------|
| RPO (Recovery Point Objective) | ≤ 1 jam | Gap antara backup terakhir dan waktu kegagalan |
| RTO (Recovery Time Objective) | ≤ 4 jam | Waktu dari kegagalan hingga sistem pulih |
| Backup Frequency — Database | 3x/hari (06:00, 14:00, 22:00) | Scheduled |
| Backup Frequency — Full | 1x/minggu (Minggu 02:00) | Scheduled |
| Backup Frequency — Media | 1x/hari (01:00) | Scheduled |
| Backup Retention — Daily | 30 hari | Auto-purge |
| Backup Retention — Weekly | 12 minggu | Auto-purge |
| Backup Retention — Monthly | 12 bulan | Auto-purge |
| Backup Integrity Check | 1x/minggu | Automated checksum |
| DR Drill | 1x/kuartal | Manual test |

---

## 3. Performance Benchmarks

### 3.1 Page Load Times

| Page | Target P50 | Target P95 | Acceptable Max |
|------|------------|------------|----------------|
| Login Page | ≤ 100ms | ≤ 300ms | 500ms |
| Dashboard | ≤ 300ms | ≤ 800ms | 1500ms |
| Survey List (paginated) | ≤ 200ms | ≤ 500ms | 1000ms |
| Survey Form | ≤ 300ms | ≤ 600ms | 1200ms |
| Map View | ≤ 500ms | ≤ 1500ms | 3000ms |
| User List | ≤ 200ms | ≤ 500ms | 1000ms |
| System Management Center | ≤ 300ms | ≤ 800ms | 1500ms |
| Backup Center | ≤ 200ms | ≤ 600ms | 1200ms |
| Health Monitoring | ≤ 500ms | ≤ 1000ms | 2000ms |
| Export (1000 records) | ≤ 5s | ≤ 15s | 30s |

### 3.2 Database Performance

| Query Type | Target | Max Acceptable |
|------------|--------|----------------|
| Simple SELECT | ≤ 10ms | 50ms |
| JOIN query (2-3 tables) | ≤ 30ms | 100ms |
| Aggregation query | ≤ 50ms | 200ms |
| Full-text search | ≤ 50ms | 200ms |
| Geospatial query | ≤ 100ms | 500ms |
| Materialized view refresh | ≤ 10s | 30s |

### 3.3 Queue Performance

| Metric | Target | Max Acceptable |
|--------|--------|----------------|
| Job processing time (avg) | ≤ 5s | 30s |
| Queue wait time (avg) | ≤ 2s | 10s |
| Throughput | ≥ 100 jobs/min | ≥ 50 jobs/min |
| Failed job rate | ≤ 0.5% | 1% |
| Queue backlog | ≤ 100 jobs | 500 jobs |

---

## 4. Quality Metrics

### 4.1 Data Quality

| Metric | Formula | Target |
|--------|---------|--------|
| Completeness | (Fields filled / Required fields) × 100% | ≥ 98% |
| Accuracy | (Verified correct / Total verified) × 100% | ≥ 95% |
| Consistency | (No-duplicate / Total records) × 100% | ≥ 99% |
| Timeliness | (On-time entries / Total entries) × 100% | ≥ 90% |
| Uniqueness | (Unique NIK / Total NIK) × 100% | 100% |

### 4.2 Code Quality

| Metric | Target |
|--------|--------|
| PHPStan Level | ≥ Level 5 |
| Test Coverage | ≥ 60% (Critical paths: 80%) |
| Code Duplication | ≤ 5% |
| Cyclomatic Complexity | ≤ 10 per method |
| Technical Debt Ratio | ≤ 5% |

### 4.3 User Experience

| Metric | Target | Measurement |
|--------|--------|-------------|
| User Satisfaction Score | ≥ 4.0/5.0 | Quarterly survey |
| Task Completion Rate | ≥ 95% | Analytics |
| Error Recovery Rate | ≥ 90% | Analytics |
| Training Effectiveness | ≥ 80% pass rate | Post-training test |
| Support Ticket Volume | ≤ 20/week | Helpdesk |

---

## 5. Monitoring Dashboard Metrics

### 5.1 Real-time Dashboard Indicators

```
┌────────────────────────────────────────────────────────────────┐
│                 SYSTEM HEALTH DASHBOARD                        │
├────────────────────────────────────────────────────────────────┤
│                                                                 │
│  ┌──────────┐  ┌──────────┐  ┌──────────┐  ┌──────────┐      │
│  │  UPTIME  │  │   CPU    │  │   RAM    │  │   DISK   │      │
│  │  99.7%   │  │   35%    │  │   62%    │  │   45%    │      │
│  │  🟢 OK   │  │  🟢 OK  │  │  🟡 WARN │  │  🟢 OK  │      │
│  └──────────┘  └──────────┘  └──────────┘  └──────────┘      │
│                                                                 │
│  ┌──────────┐  ┌──────────┐  ┌──────────┐  ┌──────────┐      │
│  │  DB CONN │  │   REDIS  │  │  QUEUE   │  │  BACKUP  │      │
│  │   15/100 │  │  128MB   │  │  3 pend  │  │  ✅ OK   │      │
│  │  🟢 OK   │  │  🟢 OK  │  │  🟢 OK  │  │  🟢 OK  │      │
│  └──────────┘  └──────────┘  └──────────┘  └──────────┘      │
│                                                                 │
│  ┌──────────┐  ┌──────────┐  ┌──────────┐  ┌──────────┐      │
│  │  P95 RT  │  │  ERRORS  │  │  USERS   │  │  SURVEY  │      │
│  │  320ms   │  │  0.02%   │  │  42 on   │  │  1.2K/d  │      │
│  │  🟢 OK   │  │  🟢 OK  │  │  🟢 OK  │  │  🟢 OK  │      │
│  └──────────┘  └──────────┘  └──────────┘  └──────────┘      │
│                                                                 │
└────────────────────────────────────────────────────────────────┘
```

### 5.2 Alert Thresholds

| Metric | 🟢 Normal | 🟡 Warning | 🟠 High | 🔴 Critical |
|--------|-----------|------------|---------|-------------|
| CPU Usage | < 60% | 60-75% | 75-90% | > 90% |
| RAM Usage | < 70% | 70-80% | 80-90% | > 90% |
| Disk Usage | < 70% | 70-80% | 80-90% | > 90% |
| DB Connections | < 50 | 50-75 | 75-90 | > 90 |
| Queue Backlog | < 50 | 50-200 | 200-500 | > 500 |
| Response Time P95 | < 500ms | 500-1000ms | 1-2s | > 2s |
| Error Rate | < 0.1% | 0.1-0.5% | 0.5-1% | > 1% |
| Failed Jobs (daily) | 0 | 1-5 | 5-20 | > 20 |

---

## 6. Reporting Schedule

| Report | Content | Frequency | Audience | Format |
|--------|---------|-----------|----------|--------|
| Daily Health | System status, errors, queue | Harian 08:00 | SUPER-ADMIN | Auto-email |
| Weekly Summary | KPIs, progress, issues | Senin 09:00 | ADMIN + Diskominfo | PDF |
| Monthly Report | Full KPI dashboard | Tanggal 1 | Manajemen | Presentasi |
| Quarterly Review | OKR progress, trends | Per kuartal | All Tier 1 | Meeting |
| Annual Report | Year in review, planning | Desember | Walikota + Diskominfo | Dokumen formal |

---

## 7. Continuous Improvement

### 7.1 Review Cycle

```
Plan → Measure → Analyze → Improve → Plan ...

1. PLAN:    Set targets and thresholds
2. MEASURE: Collect metrics automatically
3. ANALYZE: Weekly review of dashboards
4. IMPROVE: Identify bottlenecks, implement fixes
5. REPEAT:  Adjust targets based on actuals
```

### 7.2 Improvement Triggers

| Trigger | Action |
|---------|--------|
| KPI below target 2 weeks straight | Root cause analysis + action plan |
| SLA breach | Immediate incident report + RCA |
| User satisfaction < 3.5/5.0 | UX review + feedback session |
| Error rate spike > 1% | Emergency hotfix |
| Backup failure | Immediate manual backup + investigation |
| Security incident | Incident response protocol |

---

> 📌 **Metrik dan target direvisi setiap kuartal berdasarkan pencapaian aktual dan perubahan kebutuhan.**
