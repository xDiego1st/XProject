# Data Integrity & Database Design Quality Audit

> [!NOTE]
> **Pembaruan Pasca Stage 2 & Campaign M2–M3 (5 Desember 2026):** Seluruh temuan prioritas tinggi pada dokumen ini telah **DISELESAIKAN**:
> - **Indeks & Partisi (Stage 2 + M2):** `2026_12_05_000002` (backfill `permissions.group_id`), `2026_12_05_000003` (+26 indeks FK/query), dan `2026_12_05_000022` (**+13 indeks komposit hot-path** untuk `form_statuses`, `workflow_*`, `form_submissions`, `system_audit_logs`, `notifications`, `scheduled_task_logs` dengan `EXPLAIN QUERY PLAN` terverifikasi). `audit:ensure-partitions` dijadwalkan bulanan; `MassPrunable` aktif di **9 model** high-growth; `MediaObserver` terdaftar; explicit `$fillable` menggantikan `$guarded = []`; koneksi `mbtiles` dihapus; dan `iam_access_requests*` dipertahankan secara non-destruktif (*schema-deprecated*).
> - **Pemisahan Seeder & Factory (M3):** `DatabaseSeeder` tidak lagi memanggil `queue:clear`/`storage:clear` dan kini mengorkestrasi **`SystemBootstrapSeeder`** (data referensi idempoten & non-overwriting untuk semua lingkungan termasuk produksi) serta **`DemoSeeder`** (data demo dev yang menolak lingkungan `production`). `WebSettingsSeeder` mengganti nomor contoh dengan dummy `6281234567890`, `UsersSeeder` tidak pernah menimpa password/profil pengguna eksisting, `FormSeeder` membersihkan 4 dead `action_buttons` sambil menjaga `slug = 'data-warga-pku'`, duplikat `FormAnswerFactory` di root dihapus, dan **16 Factory** (termasuk `FormStatusFactory`, `WorkflowDefinitionFactory`, `WorkflowStatusFactory`, `IpBlacklistFactory`, `WebSettingsFactory`) lolos uji `->create()`.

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

## 5. Status Seeder & Factory Pasca Pembaruan M3 (13 Seeder, 16 Factory)

*(Catatan historis audit awal sebelum M3 mencatat bahaya `DatabaseSeeder` memanggil `queue:clear`/`storage:clear`, `WebSettingsSeeder` menimpa nilai admin, duplikasi `FormAnswerFactory`, serta kurangnya factory. Seluruhnya telah diperbaiki dan diuji pada `SeederIsolationAndFactoriesTest`:)*
- **`SystemBootstrapSeeder` (Aman untuk Produksi):** Menjalankan `RolesAndPermissionsSeeder`, `IamDefaultSeeder`, `WebSettingsSeeder` (`6281234567890`, non-overwriting upsert), `StorageRetentionRuleSeeder` (`firstOrCreate`), dan `NotificationTemplateSeeder` (`firstOrCreate`) secara idempoten tanpa menimpa pengaturan atau kata sandi eksisting.
- **`DemoSeeder` (Guarded Non-Produksi):** Menjalankan `UsersSeeder` (pencarian `username`/`email` tanpa menimpa password), `FormSeeder` (slug `data-warga-pku` dipertahankan, 4 dead `action_buttons` dibersihkan), `DinamisFormStatusSeeder`, `ServiceCatalogSeeder`, dan `LetterFormatSeeder`; otomatis dilewati di `production` kecuali dipaksa eksplisit.
- **16 Factory Valid Skema:** `UserFactory`, `BackupFactory`, `FormFactory`, `FormAnswerFactory` (kanonis `DinamisForm/`), `FormStatusFactory` (dengan kolom SOP `000020`/`000021`), `WorkflowDefinitionFactory`, `WorkflowStatusFactory` (dengan kolom SLA & SOP `000011`/`000012`), `OrganizationUnitFactory`, `LetterFormatFactory`, `NotificationFactory`, `SystemAnnouncementFactory`, `ServiceCatalogFactory`, `ShortUrlFactory`, `IpBlacklistFactory`, dan `WebSettingsFactory` (`Platform\Settings` + `Models`).

---

## 6. Dokumen Terkait
- [Complete Table Catalog](table-catalog.md)
- [Performance Audit](../quality/performance-audit.md)
- [Testing Strategy](../quality/testing-strategy.md)
