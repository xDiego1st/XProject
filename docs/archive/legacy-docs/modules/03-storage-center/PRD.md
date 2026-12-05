# Storage Center — Module PRD

## Module 03: Storage Center

> **Priority**: P1 | **Sprint**: 5.2 | **Effort**: 5 days
> **Role Access**: SUPER-ADMIN (Level 8)

---

## 1. Overview

Storage Center memonitor dan mengelola penggunaan disk/storage server. Mengingat SURVEYOR menyimpan foto survey, dokumen, dan backup, monitoring storage sangat penting untuk mencegah kehabisan ruang disk.

## 2. Key Features

| Feature | Priority | Description |
|---------|----------|-------------|
| Disk Usage Dashboard | Must | Visual chart penggunaan disk (used/free/total) |
| Breakdown per Tipe | Must | Images, documents, logs, backups, temp files |
| Trend Chart | Should | Pertumbuhan storage 30/60/90 hari |
| Large Files Detection | Should | List file > 50MB untuk review |
| Temp Files Cleanup | Must | Auto & manual cleanup temporary/livewire uploads |
| Media Optimization | Should | Compress/resize gambar yang terlalu besar |
| Orphaned Files | Could | Deteksi media tanpa model terkait |
| Alert Thresholds | Must | Warning 80%, High 90%, Critical 95% disk usage |
| Log Files Management | Should | View, download, rotate, clear log files |

## 3. Implementation Pattern

```php
class StorageCenter extends Component
{
    use WithCustomPagination, WithTableFilter;

    // Table: large files list, log files, orphaned media
    // Filter: type, size range, date
    // Actions: delete, compress, download
}
```

## 4. Table List (Mengikuti TableUserList Pattern)

- **Large Files Table**: path, size, type, last modified, [actions: view/delete]
- **Temp Files Table**: filename, size, age, [actions: delete/cleanup all]
- **Log Files Table**: filename, size, date, [actions: view/download/clear]

Semua table menggunakan `WithCustomPagination` + `WithTableFilter` + Filter Panel component.

## 5. Acceptance Criteria

| # | Kriteria |
|---|---------|
| 1 | Dashboard menampilkan disk usage chart (pie/donut) |
| 2 | Breakdown per tipe file akurat |
| 3 | Cleanup temporary files berfungsi |
| 4 | Alert muncul saat disk > 80% |
| 5 | Large files terdeteksi dan bisa dihapus |
