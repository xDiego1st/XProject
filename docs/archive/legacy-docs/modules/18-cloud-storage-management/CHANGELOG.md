# Changelog
**Module**: 18 — Cloud Storage Management Center

Seluruh perubahan penting pada pengembangan modul Cloud Storage Management akan dicatat di file ini. Format didasarkan pada [Keep a Changelog](https://keepachangelog.com/en/1.0.0/).

## [Unreleased]

### Added
- **Documentation**: Inisialisasi PRD, arsitektur database, desain UI, Workflow diagram, Implementasi sistem, dan strategi testing untuk keseluruhan modul.
- **Provider Architecture**: Menganalisis kebutuhan untuk arsitektur *provider-agnostic* (dukungan GDrive, S3, MinIO, dll) menggunakan *Strategy Pattern*.
- **Database Schema**: Perancangan 8 tabel baru termasuk relasi, kolom metadata audit, enkripsi token pada tingkat Eloquent, dan *JSONB config container*.
- **OAuth Integration**: Perencanaan *OAuth User Data flow* tanpa mengandalkan *Service Account*.
- **Queue System**: Perancangan antrean unggahan independen yang tahan banting dengan fitur *auto-retry*, resume, dan log parsial.

### Planned (Phase 1 Execution)
- Implementasi `CloudStorageManager` beserta `GoogleDriveProvider`.
- Pembangunan UI untuk *Provider Connect, Upload Queue*, dan *Dashboard Monitoring*.
- Pembuatan fitur "Manual Upload" pada Modul 02 (*Backup Center*).
- Integrasi ke *Laravel Horizon / Queue worker* untuk pemrosesan *background job*.
