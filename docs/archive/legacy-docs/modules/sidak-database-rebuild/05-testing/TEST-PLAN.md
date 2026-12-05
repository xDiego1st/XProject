# Test Plan: SIDAK Database Rebuild & Parity Testing

## 1. Scope of Testing
Rencana pengujian dirancang untuk memverifikasi seluruh lapisan sistem setelah restrukturisasi basis data dari arsitektur legacy Surveyor ke Universal Dynamic Form SIDAK:
1. **Database Layer**: Validasi struktur tabel, foreign key, PostGIS extension, spatial index, dan penghapusan tabel fisik `survey_*`.
2. **Data Integrity Layer**: Rekonsiliasi 100% data dari `db_sidak_staging` ke `db_sidak` untuk answers, lokasi, status, blok, anomali, KK, dan akun pengguna.
3. **Application & Service Layer**: Verifikasi model facades, `WorkflowService`, `MapBlockService`, dan trait form.
4. **API Layer**: Pengujian endpoint API mobile (`/api/v1/surveys/*`), API peta (`/api/maps/*`, `/api/external-maps/*`, `/api/map-v2/*`), dan endpoint tile MVT (`/api/tiles/blocks/*`).
5. **Presentation & UI Layer**: Pengujian rendering web view dashboard, tabel list warga, persil, anomali, counter badge sidebar, dan ekspor data.

---

## 2. Test Execution Commands
- **Feature Parity Suite**:
  `php artisan test tests/Feature/SidakFeatureParityTest.php`
- **Architectural Rebuild Suite**:
  `php artisan test tests/Feature/SidakRebuildArchitecturalTest.php`
- **Combined Test**:
  `php artisan test tests/Feature/SidakFeatureParityTest.php tests/Feature/SidakRebuildArchitecturalTest.php`
