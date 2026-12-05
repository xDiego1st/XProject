# Data Integrity & Database Design Quality Audit

> [!NOTE]
> **Pembaruan Pasca Stage 2 (`P1` — 5 Desember 2026):** Sebagian besar temuan prioritas tinggi pada dokumen ini telah **DISELESAIKAN**: migrasi `2026_12_05_000002` (backfill `permissions.group_id`) & `2026_12_05_000003` menambahkan **26 indeks FK/query** lintas tabel kritis (`service_catalogs`, `form_submission_values`, `form_sections`, `form_fields`, `form_submissions`, `notification_user_reads`, `import_files`, `import_staging_rows`, `scheduled_task_logs`, `short_urls`, `organization_units`, `backups`, `db_monitor_snapshots`, `storage_quarantined_files`), command `audit:ensure-partitions` dijadwalkan bulanan untuk mencegah PG partition rot, `MassPrunable` ditambahkan pada 5 tabel high-growth + `model:prune` memindai `app/Models`, `app/Platform`, `app/Extensions`, `MediaObserver` diregistrasi di `AppServiceProvider`, explicit `$fillable` menggantikan `$guarded = []`, `BackupFactory` diperbaiki, dan koneksi legacy `mbtiles` dihapus.

## 1. Tujuan & Ruang Lingkup
Dokumen ini merangkum seluruh temuan integritas data, kualitas skema, kompatibilitas lintas-RDBMS, risiko N+1 pada lapisan model, serta risiko operasional seeder & factory yang diverifikasi pada **xProject** (seluruh temuan bersifat read-only — tidak ada perubahan database dilakukan).

---

## 2. Integritas Referensial & Foreign Key Gaps

1. **Foreign Key Hilang:**
   - `forms.current_published_version_id` -> tidak memiliki FK ke `form_versions(id)`.
   - `notification_deliveries.campaign_id` -> tidak memiliki FK ke `notification_campaigns(id)`.
   - `notification_campaigns.template_key` & `notification_deliveries.template_key` -> tanpa FK/index ke `notification_templates(key)`.
   - `organization_units` <-> `iam_user_scopes` terikat longgar lewat string `code = scope_value` (mengubah `code` memutus scope tanpa cascade).
   - `users.current_team_id` -> kolom sisa Jetstream Teams tanpa tabel `teams`.
2. **Destructive Cascades (Risiko Kehilangan Data Historis):**
   - `forms` -> `form_versions`, `form_submissions`, `form_submission_values`, `form_answers` semuanya `cascadeOnDelete()`: force-delete 1 form memusnahkan seluruh arsip pengajuan.
   - `service_catalogs.parent_id` memakai `cascadeOnDelete()` (menghapus kategori menghapus seluruh subtree layanan).
   - `users` -> `iam_access_requests` & `iam_access_request_comments` memakai `cascadeOnDelete()` (menghapus jejak review akses).
   - `cloud_storage_connections` -> `cloud_storage_uploads` memakai `cascadeOnDelete()`.
3. **Benturan `SoftDeletes` + `UNIQUE` Non-Parsial (7 Tabel):**
   `users` (`username`, `email`), `iam_user_overrides` (`user_id, permission_id`), `iam_user_scopes` (`user_id, scope_type, scope_value`), `forms` (`slug`), `form_submissions` (`reference_number`), `organization_units` (`code`), dan `media` (`uuid`) memiliki `UNIQUE` penuh bersama `deleted_at` — baris yang di-soft-delete menghalangi penggunaan ulang nilai unik tersebut.
4. **Uniqueness Gaps:** `notification_campaign_recipients` tanpa `UQ(campaign_id, user_id)` (risiko kirim ganda saat retry), `import_staging_rows` tanpa `UQ(import_job_id, import_file_id, row_number)`, `db_slow_query_logs` tanpa `UQ(connection_name, query_hash)`.
5. **Observer Tidak Terdaftar:** `app/Observers/MediaObserver.php` **tidak pernah diregistrasi** di ServiceProvider mana pun, sehingga soft-delete `User`/`FormAnswer`/`FormSubmission` meninggalkan baris `media` tetap aktif. Sementara `FormAnswerObserver` terdaftar namun `$this->actions = []` (no-op).

---

## 3. Kekurangan Indeks Kritis (Khususnya PostgreSQL yang Tidak Auto-Index FK)

| Tabel | Indeks yang Hilang | Dampak Query |
| :--- | :--- | :--- |
| `service_catalogs` | **0 indeks sekunder** (`parent_id`, `form_id`, `is_active`, `deleted_at`) | Full scan pada tree layanan & mapping form |
| `form_submission_values` | `IDX(submission_id)` | Setiap `syncIndexedValues()` & join `FormSubmission::values()` memicu full table scan di PG |
| `form_sections` & `form_fields` | `(form_id, ordering)`, `(form_section_id, ordering)`, `(parent_field_id, ordering)` | Slow render form dinamis bersarang |
| `form_submissions` | `form_version_id`, `submitted_by`, `submitted_at`, `deleted_at` | Slow listing & filter riwayat |
| `notifications` | Kolom `user_ids` & `target_roles` bertipe `JSON` (bukan `JSONB`) tanpa `GIN` | `whereJsonContains` di `scopeVisibleFor()` selalu sequential scan |
| `notification_user_reads` | `IDX(user_id)` | Lookup unread per user tidak bisa memakai prefix `UQ(notification_id, user_id)` |
| `import_files` & `import_staging_rows` | `import_job_id`, `import_file_id`, `(import_job_id, has_lookup_issue)`, `(import_job_id, row_number)` | Lambat saat staging import skala besar |
| `scheduled_task_logs` | `IDX(created_at)` | `MassPrunable` menjalankan `WHERE created_at <= ...` tanpa indeks |
| `short_urls`, `organization_units`, `backups`, `db_monitor_snapshots`, `storage_quarantined_files` | `expires_at`, `parent_id`, `cloud_connection_id`, `(connection_name, captured_at)`, `(status, expires_at)` | Filter rutin tidak terindeks |

---

## 4. Kompatibilitas Lintas-Driver & Pertumbuhan Tabel Tak Terpangkas

1. **PostgreSQL Monthly Partitioning Rot (`0001_01_03`):** `system_audit_logs` hanya membuat partisi untuk bulan migrasi berjalan + `_default`; **tidak ada command/scheduler pembuat partisi bulanan baru**. Mulai bulan berikutnya, semua data menumpuk di partisi `_default`.
2. **MySQL Upgrade Bugs:** `0001_01_03:61` memakai `COALESCE("group", 'system')` (kutip ganda PG gagal di MySQL tanpa `ANSI_QUOTES`), dan `2026_12_04_000001` hanya menjalankan `DROP CONSTRAINT` di `pgsql` sebelum `dropColumn('orphaned_file_id')`.
3. **Unpruned High-Growth Tables:** Hanya `ScheduledTaskLog` dan `WebAnalyticsVisit` (yang terlewat oleh `model:prune`!) memakai `MassPrunable`. Tabel **`db_monitor_snapshots`** (~105k baris/tahun), **`db_slow_query_logs`**, **`password_reset_otps`**, **`notification_deliveries`**, **`import_staging_rows`**, dan **`shetabit_visits`** tidak memiliki mekanisme pemangkasan otomatis.
4. **Overloaded JSON Columns:** `import_jobs.lookup_overrides`, `import_files.detected_headers`, `import_staging_rows.normalized_data` (menyelipkan kunci `_meta`), serta `notification_templates.channels` (menyelipkan flag `'no_wa_header'`/`'no_wa_footer'`).
5. **Mass-Assignment `$guarded = []`:** Masih ada pada 4 model `DinamisForm` (`Form`, `FormSection`, `FormField`, `FormAnswer`); `User::$fillable` menyertakan kolom non-eksis `created_by`/`updated_by`; `FormField::$casts` menyertakan kolom non-eksis `is_required`.

---

## 5. Risiko Seeder & Factory Terverifikasi (12 Seeder, 4 Factory)

- **`DatabaseSeeder.php` [HIGH PROD HAZARD]:** Tanpa guard `app()->isProduction()`, saat `! runningUnitTests()` langsung mengeksekusi `queue:clear --force` dan `storage:clear` (menghapus direktori di `storage/app/public`!).
- **`UsersSeeder.php` [CRITICAL SECURITY HAZARD]:** Menanamkan password hardcoded `'password'` untuk `superadmin`, `admin`, `user` tanpa environment guard dan `must_change_password = false`.
- **`LetterFormatSeeder.php` [HIGH OPS HAZARD]:** `updateOrCreate` menyertakan `'current_sequence' => 0` — re-seeding mereset nomor surat ke 0!
- **`FormSeeder.php`:** Masih menanamkan slug domain lama `data-warga-pku` dengan `url(...)` yang membekukan `APP_URL` ke JSON DB, memiliki **8 kunci PHP array duplikat `'input_desc'`**, dan mengabaikan trait `SeedsDinamisForm` yang justru tidak terpakai.
- **Defisit Factory (~5% cakupan):** Hanya 3 model punya factory (`User`, `Backup`, `FormAnswer`) dari 60+ model domain; **`BackupFactory` rusak** (`Backup` tidak `use HasFactory`) dan **`UserFactory` mengimpor `App\Models\Team` yang tidak eksis**.

---

## 6. Dokumen Terkait
- [Complete Table Catalog](table-catalog.md)
- [Performance Audit](../quality/performance-audit.md)
- [Testing Strategy](../quality/testing-strategy.md)
