# SIDAK Complete Database Rebuild & Modernization

## Overview
Dokumentasi ini merangkum seluruh perencanaan, arsitektur, migrasi skema, pemulihan data backup, refaktor aplikasi, dan pengujian regresi untuk perombakan menyeluruh database **SIDAK**.

### Tujuan Utama
1. **Universal Dynamic Form Architecture**: Menghilangkan seluruh tabel dan ketergantungan `survey_*` dan menyatukannya ke arsitektur `form_*` (`forms`, `form_sections`, `form_fields`, `form_answers`, `form_statuses`).
2. **Pemisahan Domain Spasial & Workflow**: Tabel `form_answers` dirancang bersih dan generik. Fitur spesifik Data Warga dipisahkan ke tabel ekstensi:
   - Spasial: `form_answer_locations` & `form_answer_blocks`
   - Workflow & Approval: `form_answer_workflow_states` & `form_answer_workflow_histories`
   - Anomali: `form_answer_anomalies` & `form_anomaly_rules`
3. **Pembersihan Skema & Konsolidasi Migrasi**: Merapikan migrasi di `06_surveyor`, menghapus migrasi tambal-sulam `add_*`, dan memastikan `php artisan migrate:fresh` membangun skema final yang efisien dari nol.
4. **Mekanisme Restore & Migrasi Data Idempoten**: Command `php artisan sidak:restore-surveyor` yang dapat membaca backup staging (`db_sidak_staging` / `backup_db_surveyor.dump`), memetakan struktur, mentransformasi data, dan menyimpannya ke `db_sidak` secara terukur tanpa mengubah password atau database sumber.
5. **Kompatibilitas Penuh Mobile API**: Menjamin seluruh kontrak JSON API lama tetap 100% identik sehingga aplikasi mobile tetap berfungsi tanpa perubahan frontend.
6. **Integrasi GIS, Map View, & MVT**: Memperbarui query spasial, PostGIS functions (`map_blocks_mvt`), dan panel peta agar mengonsumsi data `form_answer_locations`.

---

## Struktur Dokumentasi
```text
docs/modules/sidak-database-rebuild/
├── README.md
├── 01-audit/
│   ├── CURRENT-DATABASE-AUDIT.md
│   ├── LEGACY-TABLE-MAPPING.md
│   ├── APPLICATION-DEPENDENCY-AUDIT.md
│   └── API-CONTRACT-INVENTORY.md
│
├── 02-architecture/
│   ├── FINAL-DATABASE-ARCHITECTURE.md
│   ├── DATA-DICTIONARY.md
│   ├── WORKFLOW-ARCHITECTURE.md
│   ├── ANOMALY-ENGINE.md
│   ├── SPATIAL-ARCHITECTURE.md
│   └── ERD.md
│
├── 03-migration/
│   ├── MIGRATION-STRATEGY.md
│   ├── LEGACY-DATA-MAPPING.md
│   ├── BACKUP-RESTORE-GUIDE.md
│   ├── IMPORT-REPEATABILITY.md
│   └── DATA-VALIDATION-REPORT.md
│
├── 04-implementation/
│   ├── IMPLEMENTATION-LOG.md
│   ├── API-COMPATIBILITY.md
│   ├── MAP-REFACTORING.md
│   └── SOP-WORKFLOW-UI.md
│
└── 05-testing/
    ├── TEST-PLAN.md
    ├── MIGRATION-TEST-RESULT.md
    ├── API-REGRESSION-RESULT.md
    ├── DATA-INTEGRITY-RESULT.md
    └── FINAL-VALIDATION.md
```
