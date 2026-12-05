# Backup Center — README

## Module 02: Backup Center

> **Status**: 🔲 Planned | **Sprint**: 5.2 | **Priority**: P0 Critical

---

## Quick Links

| Dokumen | Deskripsi |
|---------|-----------|
| [PRD.md](./PRD.md) | Product Requirements — Detail lengkap fitur backup |
| [DATABASE.md](./DATABASE.md) | Schema: backups, backup_logs, backup_schedules |
| [UI.md](./UI.md) | Wireframe dashboard, history table, restore wizard |
| [API.md](./API.md) | Endpoint: trigger, status, download, restore |
| [IMPLEMENTATION.md](./IMPLEMENTATION.md) | BackupService, BackupJob, pg_dump strategy |
| [TESTING.md](./TESTING.md) | Unit, feature, integration tests |
| [ACCEPTANCE.md](./ACCEPTANCE.md) | 10 acceptance criteria |
| [CHANGELOG.md](./CHANGELOG.md) | Version history |

---

## Summary

Backup Center mengelola seluruh lifecycle backup dan restore data SURVEYOR. Mengingat data kependudukan yang dikelola bersifat **sangat krusial**, modul ini dirancang dengan multi-tier backup strategy, integrity verification, dan automated retention.

### Key Features
- 💾 Auto backup 3x/hari (database) + 1x/hari (media) + 1x/minggu (full)
- 🔧 Manual backup trigger dengan progress indicator
- 📋 Backup history table (menggunakan `WithCustomPagination` + Filter Panel)
- ✅ SHA-256 checksum verification
- 🔄 One-click restore wizard dengan double confirmation
- 🗑️ Auto-purge dengan retention policy (30d daily, 12w weekly, 12m monthly)
- 📢 Notification (WA + Email) on success/failure
- ⬇️ Download backup files
- 📊 Storage usage monitoring untuk backup

### Backup Strategy
```
Tier 1: Local → /storage/backups/ (30 days)
Tier 2: Remote → rsync external server (90 days) [optional]
Tier 3: Cold → S3-compatible (1 year) [future]
```

### Access Control
- **SUPER-ADMIN**: Full access (trigger, restore, delete, config)
- **ADMIN**: View backup status only
- **Others**: No access
