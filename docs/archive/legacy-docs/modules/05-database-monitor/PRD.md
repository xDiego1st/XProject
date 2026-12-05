# PRODUCT REQUIREMENTS DOCUMENT (PRD) v2.1 — ENTERPRISE POSTGRESQL OBSERVABILITY, DBA WORKBENCH & CONTEXTUAL TOOLTIP SYSTEM
## Module 05: Database Monitor — Sistem Pemantauan & Diagnostik Basis Data PostgreSQL SIDAK

> **Status Dokumen:** Authoritative PRD v2.1 (Final Locked Specification — Post `/grill-me` Alignment)  
> **Priority:** P0 (Critical Infrastructure) | **Role Access:** `SUPER-ADMIN` Only (Level 5+)  
> **Environment Referensi:** Laravel 13, PHP 8.5, Livewire 4, PostgreSQL 18.1 + PostGIS 3.6.1 + `pg_trgm` 1.6, DashLite Bootstrap 5, Alpine.js, ApexCharts, Prism.js  
> **Routes:** `/system/database-monitor` (`admin.system.database.index`) & alias `/system/database` (`system.database`)  
> **Mode Eksekusi Saat Ini:** `IMPLEMENTATION READY (P0 → P4)`

---

## Daftar Isi (20 Bagian Wajib PRD)

1. [Executive Summary & Evolusi dari PRD v1.0 ke v2.0](#1-executive-summary--evolusi-dari-prd-v10-ke-v20)
2. [Current System Audit & Problem Statement](#2-current-system-audit--problem-statement)
3. [Goals, Non-Goals & Success Metrics (KPIs)](#3-goals-non-goals--success-metrics-kpis)
4. [User Personas, Roles & Authorization Matrix](#4-user-personas-roles--authorization-matrix)
5. [User Stories (US-05.01 s.d. US-05.16)](#5-user-stories-us-0501-sd-us-0516)
6. [Arsitektur Informasi, Navigasi & Layout Halaman](#6-arsitektur-informasi-navigasi--layout-halaman)
7. [Spesifikasi Fungsional Mendalam Per Tab (Tab 1 – Tab 8)](#7-spesifikasi-fungsional-mendalam-per-tab-tab-1--tab-8)
8. [Sistem Tooltips, Diagnostic Popovers & Glosarium Interaktif](#8-sistem-tooltips-diagnostic-popovers--glosarium-interaktif)
9. [Backend Architecture, Services, Jobs & Scheduled Commands](#9-backend-architecture-services-jobs--scheduled-commands)
10. [Database Schema & Migration Design](#10-database-schema--migration-design)
11. [PostgreSQL 14–18 Version-Safe SQL Query Blueprints](#11-postgresql-1418-version-safe-sql-query-blueprints)
12. [Security, Privacy, Safety & Audit Compliance](#12-security-privacy-safety--audit-compliance)
13. [UI/UX Design System, Dual-Theme Dark/Light & Mobile-First Standards](#13-uiux-design-system-dual-theme-darklight--mobile-first-standards)
14. [Performance, Polling & Resource Efficiency Strategy](#14-performance-polling--resource-efficiency-strategy)
15. [Mermaid Architecture, Data Flow & Sequence Diagrams](#15-mermaid-architecture-data-flow--sequence-diagrams)
16. [ASCII UI Wireframes](#16-ascii-ui-wireframes)
17. [Acceptance Criteria (25 Verifiable Criteria)](#17-acceptance-criteria-25-verifiable-criteria)
18. [Testing & Verification Strategy](#18-testing-verification-strategy)
19. [Phased Implementation Roadmap (P0 → P4)](#19-phased-implementation-roadmap-p0--p4)
20. [Risk Analysis & Mitigation Matrix](#20-risk-analysis--mitigation-matrix)

---

## 1. Executive Summary & Evolusi dari PRD v1.0 ke v2.0

Halaman **Database Monitor** (`/system/database-monitor`) berperan sebagai pusat kendali observabilitas dan pemeliharaan basis data **PostgreSQL + PostGIS** untuk seluruh ekosistem **SIDAK (Sistem Pendukung Keputusan & Pendataan Kota Pekanbaru)**. Pada implementasi v1.0, modul ini baru menyediakan 4 kartu ringkasan statis dan 1 tabel statistik tabel dasar (`pg_stat_user_tables`) dengan tombol `VACUUM` per baris secara sinkron.

PRD v2.0 ini merancang transformasi total halaman Database Monitor menjadi **Enterprise PostgreSQL 18 Observability & DBA Workbench** yang aman, terstruktur dalam **8 workspace tab terfokus**, dilengkapi **Composite Database Health Score (0–100)**, mesin analitik pertumbuhan historis (`db_monitor_snapshots`), detektor slow query 3 lapis + **Safe Read-Only Visual EXPLAIN Plan**, manajemen **Materialized View (MV)** terintegrasi `mv_meta`, penasihat index dan konfigurasi server, serta **Sistem Informasi Kontekstual 3-Tier (Micro Tooltips, Rich Diagnostic Popovers, dan Slide-Over Glossary & Incident Playbook Drawer)** agar operator `SUPER-ADMIN` maupun engineer dapat memahami setiap metrik, ambang batas bahaya, dampak operasional, dan tindakan mitigasi aman tanpa perlu login SSH ke server.

### 1.1 Matriks Celah Fitur (PRD v1.0 vs Implementasi Aktual vs Target PRD v2.0)

| # | Fitur / Kapabilitas | Status PRD v1.0 | Implementasi Aktual Saat Ini | Target PRD v2.0 |
|---:|---|---|---|---|
| 1 | **Connection Monitor & Lock Tree** | Must | Hanya agregat angka `active`, `idle`, `total` pada KPI card; daftar sesi & lock tidak ada | Tab `connections` penuh: live `pg_stat_activity`, wait events, filter, query inspector, blocking lock tree (`pg_blocking_pids`), safe cancel/terminate + audit |
| 2 | **Table Statistics & Bloat Inspector** | Must | 1 tabel dasar dengan `n_live_tup`, `n_dead_tup`, `total_size`, `last_vacuum` | Tab `tables` penuh: rasio bloat %, pemecahan Heap/Index/TOAST, badge spasial PostGIS, Scan Efficiency bar, Modal Table Inspector, Bulk `VACUUM / ANALYZE` via Scheduler Task V.1.0 |
| 3 | **Index Usage & Optimization** | Should | **Belum diimplementasikan (0%)** | Tab `indexes` penuh: `idx_scan` vs `seq_scan`, unused index (`idx_scan = 0`, kecualikan PK/Unique), invalid/duplicate detector, missing index advisor, `REINDEX CONCURRENTLY` |
| 4 | **Slow Query Log & EXPLAIN Plan** | Must | **Belum diimplementasikan (0%)** | Tab `queries` penuh: 3-Layer Hybrid Engine (Live active queries, native `pg_stat_statements` auto-detect + setup guide, Laravel `db_slow_query_logs` ber-masking PII) + Safe Read-Only Visual `EXPLAIN` |
| 5 | **DB Size Overview & Breakdown** | Must | Hanya menampilkan total ukuran 1 DB (`db_sidak`) | Breakdown Heap vs Index vs TOAST, ukuran seluruh DB pada cluster PostgreSQL, serta ukuran relasi terbesar |
| 6 | **Materialized View (MV) Status** | Should | **Belum diimplementasikan (0%)** | Tab `matviews` penuh: inventaris `pg_matviews` + `mv_meta`, status `ispopulated`, deteksi kelayakan `CONCURRENTLY`, refresh satuan & massal via `TrackedJob` |
| 7 | **Dead Tuple Monitor & Maintenance** | Must | `VACUUM` sinkron per baris (berisiko timeout) tanpa audit log | Deteksi multi-ambang, alert otomatis, `VACUUM` / `VACUUM ANALYZE` / `ANALYZE` asinkron via `DatabaseMaintenanceBulkJob` + `ScheduledTaskLog` |
| 8 | **Growth Trend & History** | Should | **Belum diimplementasikan (0%)** | `db_monitor_snapshots` per jam via `db:monitor-snapshot` + 4 ApexCharts interaktif (Size Growth, Connections/Cache Trend, Top 10 Tables Stacked, DML Composition) |
| 9 | **Config, Tuning & Extensions** | Baru (v2.0) | **Belum ada** | Tab `config` penuh: inspeksi `pg_settings`, Tuning Advisor (`shared_buffers`, `work_mem`, `track_io_timing`, dll.), matriks ekstensi aktif/tersedia, dan XID wraparound |
| 10 | **Tooltips, Popovers & Glosarium DBA** | Baru (v2.0) | Hanya 1 kotak alert `bg-white` singkat tentang dead tuples | **Sistem 3-Tier (32+ item)**: Micro Tooltips, Diagnostic Popovers 4-blok (Apa Ini / Ambang Ideal / Dampak / Rekomendasi), & Drawer Glosarium + Playbook Insiden |
| 11 | **RBAC, Keamanan & Audit Trail** | Must | Policy ada tetapi **tidak dipanggil**; rute tanpa `role.superadmin` | Proteksi ganda (`role.superadmin` + `DatabaseMonitorPolicy`), whitelist katalog PG, PII masking, self-PID guard, dan pencatatan `UserActivityLogger` + `ScheduledTaskLog` |

---

## 2. Current System Audit & Problem Statement

Audit faktual terhadap kode sumber dan database PostgreSQL 18.1 aktual pada workspace SIDAK menemukan **7 kelompok masalah kritis**:

### 2.1 Audit Kode Sumber & UI Aktual

| No | Area Audit & Lokasi Berkas | Temuan Faktual (Verified) | Risiko / Dampak | Solusi PRD v2.0 |
|---:|---|---|---|---|
| 1 | **Celah Keamanan Otorisasi (P0)**<br>[DatabaseMonitorPolicy.php](file:///Users/rasyidabdulhalim/Herd/SIDAK/app/Policies/DatabaseMonitorPolicy.php#L12-L20)<br>[DatabaseMonitor.php](file:///Users/rasyidabdulhalim/Herd/SIDAK/app/Livewire/System/DatabaseMonitor.php#L14-L17)<br>[TableDatabaseStatistics.php](file:///Users/rasyidabdulhalim/Herd/SIDAK/app/Livewire/System/Database/TableDatabaseStatistics.php#L29-L113)<br>[web.php](file:///Users/rasyidabdulhalim/Herd/SIDAK/routes/web.php#L321-L336) | 1) `DatabaseMonitorPolicy` terdaftar di [AuthServiceProvider.php](file:///Users/rasyidabdulhalim/Herd/SIDAK/app/Providers/AuthServiceProvider.php#L52) hanya mengizinkan `SUPER-ADMIN`, tetapi **tidak pernah dipanggil** (`$this->authorize(...)`) di `DatabaseMonitor::mount()` maupun `TableDatabaseStatistics`.<br>2) Route `/system/database-monitor` dan `/system/database` tidak memasang middleware `role.superadmin`. | Pengguna non-`SUPER-ADMIN` yang terautentikasi dan mengakses URL langsung dapat melihat struktur skema database dan memicu `VACUUM`. | Pasang `middleware('role.superadmin')` pada kedua route di `routes/web.php` dan wajib panggil `$this->authorize('viewAny', DatabaseMonitorPolicy::class)` serta `authorize('manage', ...)` di setiap aksi Livewire. |
| 2 | **State Tab Mati (`Dead Code`)**<br>[DatabaseMonitor.php](file:///Users/rasyidabdulhalim/Herd/SIDAK/app/Livewire/System/DatabaseMonitor.php#L11-L22)<br>[database-monitor.blade.php](file:///Users/rasyidabdulhalim/Herd/SIDAK/resources/views/livewire/system/database-monitor.blade.php#L121-L130) | Properti `#[Url(history: true)] public string $activeTab = 'overview'` dan method `changeTab($tab)` sudah ada di class PHP, tetapi view Blade tidak merender navigasi tab maupun panel konten tab apa pun. | Fitur multi-tab tidak pernah eksis di UI; seluruh halaman hanya menampilkan 1 tabel statistik. | Implementasikan 8 tab resmi menggunakan `<x-custom.tabs.scrollable-nav variant="flanked">` yang tersinkronisasi dengan `$activeTab` dan lazy-loaded per tab. |
| 3 | **Eksekusi `VACUUM` Sinkron & Overlay Progress Mati**<br>[TableDatabaseStatistics.php](file:///Users/rasyidabdulhalim/Herd/SIDAK/app/Livewire/System/Database/TableDatabaseStatistics.php#L95-L113)<br>[database-monitor.blade.php](file:///Users/rasyidabdulhalim/Herd/SIDAK/resources/views/livewire/system/database-monitor.blade.php#L128-L130) | `executeVacuum()` menjalankan `DB::statement("VACUUM ...")` langsung pada HTTP request Livewire. Selain itu, `<x-custom.job-progress-overlay />` dibungkus `@if (method_exists($this, 'alertEvent'))`, padahal `DatabaseMonitor` tidak memakai trait `WithSweetAlert` / `WithJobProgress` sehingga overlay tidak pernah ter-render. | Pada tabel besar (seperti di `db_sidak_staging` 4.551 MB), `VACUUM` sinkron berisiko memicu HTTP 504 timeout dan melanggar standar **Scheduler Task V.1.0**. | Pindahkan seluruh aksi massal & maintenance berat ke `DatabaseMaintenanceBulkJob extends TrackedJob`, terapkan trait `WithJobProgress`, dan render `<x-custom.job-progress-overlay />` tanpa kondisi palsu. |
| 4 | **Pelanggaran Standar UI SIDAK**<br>[database-monitor.blade.php](file:///Users/rasyidabdulhalim/Herd/SIDAK/resources/views/livewire/system/database-monitor.blade.php#L11-L120)<br>[table-database-statistics.blade.php](file:///Users/rasyidabdulhalim/Herd/SIDAK/resources/views/livewire/system/database/table-database-statistics.blade.php#L63-L188) | 1) Menggunakan `bg-white` dan `bg-light` statis tanpa Quad-Ancestor Dark Mode.<br>2) Menggunakan inline gradient statis pada ikon/badge header.<br>3) Tombol `Vacuum` tidak memiliki `wire:loading`, `wire:loading.attr="disabled"`, dan `wire:target`.<br>4) Badge `.dot` dipasang langsung tanpa `inline-flex align-items-center justify-content-center`.<br>5) Tidak memakai komponen baku (`executive-header`, `metric-card`, `scrollable-nav`, `live-status`, `toolbar`, `empty-state`).<br>6) `TableDatabaseStatistics` belum mengimplementasikan `public function search(): Builder` yang disyaratkan `WithCustomPagination`. | Tampilan bocor putih menyilaukan di Dark Mode, tombol tampak tidak responsif saat diklik, dot badge melayang, dan pagination/selection trait rawan error jika diaktifkan. | Refactor total UI menggunakan komponen baku SIDAK, CSS terpisah `resources/css/components/database-monitor.css` dengan **5 Quad-Ancestor Dark Mode Selectors**, dan ES module terpisah di `resources/js/modules/system/database-monitor.js`. |
| 5 | **Bug Query & Ketidaksesuaian PostgreSQL 18.1**<br>[DatabaseMonitorService.php](file:///Users/rasyidabdulhalim/Herd/SIDAK/app/Services/System/DatabaseMonitorService.php#L53-L85)<br>[TableDatabaseStatistics.php](file:///Users/rasyidabdulhalim/Herd/SIDAK/app/Livewire/System/Database/TableDatabaseStatistics.php#L34-L38) | 1) `getDatabaseSize()` & `getCacheHitRatio()` mematok nama DB dari `config('database.connections.pgsql.database')` secara hardcoded bukan `current_database()`, sehingga salah jika koneksi `staging` atau alias dipilih.<br>2) `$schemaOptions` mematok opsi `pg_catalog`, padahal query memakai `pg_stat_user_tables` yang mengecualikan `pg_catalog` (hasil selalu 0).<br>3) Server memakai **PostgreSQL 18.1**: metrik checkpoint sejak PG 17 telah dipindahkan dari `pg_stat_bgwriter` ke `pg_stat_checkpointer`, sedangkan `pg_stat_user_tables` menambah `last_seq_scan`, `last_idx_scan`, `total_vacuum_time`, dan `total_autovacuum_time`. | Filter `pg_catalog` menghasilkan tabel kosong palsu; query `pg_stat_bgwriter` kolom checkpoint lama akan gagal error SQL pada PostgreSQL 17/18! | Gunakan `current_database()` dan koneksi dinamis yang terisolasi whitelist; ambil opsi schema secara dinamis dari `pg_stat_user_tables`; buat adapter version-aware (`SELECT current_setting('server_version_num')::int`) untuk PG 14–16 vs PG 17–18+. |
| 6 | **Nihil Audit Trail & Edukasi Operator** | Aksi `VACUUM` saat ini tidak mencatat log ke `UserActivityLogger` maupun `scheduled_task_logs`. Tidak ada tooltip atau penjelasan istilah DBA di seluruh halaman. | Operator tidak memiliki rekam jejak forensik dan berisiko salah menekan aksi atau salah memahami metrik seperti `Seq Scan` atau `Dead Tuples`. | Wajib catat setiap aksi maintenance & terminasi koneksi ke `UserActivityLogger` dan `ScheduledTaskLog`; pasang Sistem Tooltips & Popover 3-Tier di seluruh halaman. |

### 2.2 Baseline Telemetri Aktual Cluster PostgreSQL SIDAK (`db_sidak`)

Hasil inspeksi read-only terhadap instance PostgreSQL lokal SIDAK menunjukkan kondisi nyata yang menjadi landasan desain threshold dan advisor PRD v2.0:

| Dimensi Telemetri | Fakta Aktual Terukur (`db_sidak`) | Implikasi Desain Fitur PRD v2.0 |
|---|---|---|
| **Engine & Ekstensi Aktif** | `PostgreSQL 18.1`, `postgis 3.6.1`, `pg_trgm 1.6`, `plpgsql 1.0` | Dukungan penuh metrik PG 18 (`pg_stat_checkpointer`, vacuum/scan timing) dan deteksi indeks spasial `GiST` / `GIN` PostGIS. |
| **Ekstensi Observabilitas Tersedia (Belum Terpasang)** | `pg_stat_statements 1.12` (belum preload di `shared_preload_libraries`), `pgstattuple 1.5`, `pg_buffercache 1.6` | Tab Slow Query & Config tidak boleh error jika `pg_stat_statements` belum aktif; tampilkan **Guided Setup Card** + fallback Layer-1 (`pg_stat_activity`) & Layer-3 (`db_slow_query_logs`). |
| **Kapasitas & Ukuran Cluster** | `db_sidak` (`35 MB`), `db_surveyor` (`53 MB`), `db_sidak_staging` (**4.551 MB** / ~4,5 GB), `db_tpid` (`266 MB`), `db_cctv` (`243 MB`) | Connection Switcher dan eksekusi maintenance asinkron sangat krusial karena database staging/produksi berukuran multi-gigabyte. |
| **Inventaris Entitas & Index** | **161 tabel user** (`public`), **556 index** (`5.688 kB`), di mana **489 index (`87,9%`) memiliki `idx_scan = 0`** (`4.544 kB`) | Tab Indexes harus memisahkan **Primary Key / Unique Constraint** dari non-unique unused index dan memberi tooltip peringatan agar admin tidak sembarangan menghapus index FK/PK atau index pada environment dev/fresh-reset. |
| **Materialized Views** | **5 Materialized Views**: `mv_dashboard_data_warga_pku_facts_answer` (`24 kB`), `mv_dashboard_data_warga_pku_facts_warga` (`32 kB`), `mv_dashboard_data_warga_pku_wilayah` (`16 kB`), `mv_map_blocks_viewport` (`40 kB`), `mv_survey_wilayah` (`24 kB`) + tabel `mv_meta` | Tab MV langsung terintegrasi dengan tabel `mv_meta` yang sudah ada serta mendukung tombol refresh tunggal (`CONCURRENTLY`) maupun batch refresh. |
| **Statistik I/O & Parameter Tuning** | `temp_files = 2.753` (`~19,87 GiB` `temp_bytes`), `work_mem = 4 MB`, `shared_buffers = 128 MB`, `log_min_duration_statement = -1`, `track_io_timing = off`, `statement_timeout = 0` | Config Advisor perlu menyorot tingginya `temp_bytes` terhadap `work_mem = 4 MB`, status `track_io_timing = off`, serta ketiadaan `idle_in_transaction_session_timeout` dengan tooltip rekomendasi tuning. |

---

## 3. Goals, Non-Goals & Success Metrics (KPIs)

### 3.1 Tujuan Utama (Goals)
1. **Zero-SSH Routine Diagnostics:** `SUPER-ADMIN` mampu mendiagnosis bottleneck koneksi, lock, tabel bloat, index tidak terpakai, query lambat, kesegaran Materialized View, dan parameter tuning langsung dari UI web SIDAK.
2. **Guided DBA Intelligence (Contextual Education):** Setiap metrik, singkatan teknis, kolom tabel, status warna, dan tombol aksi dilengkapi tooltip atau diagnostic popover berbahasa Indonesia yang lugas sehingga meminimalkan human error.
3. **Production-Safe Maintenance Execution:** Seluruh aksi pemeliharaan berat berjalan asinkron via **Scheduler Task V.1.0 (`TrackedJob`)**, tervalidasi whitelist katalog, terproteksi konfirmasi ganda untuk aksi destruktif, dan tercatat lengkap di Audit Trail.
4. **Dual-Theme & Mobile Excellence:** 100% bebas cacat visual pada Light Mode, Dark Mode (Quad-Ancestor), dan layar mobile (`>= 360px`).

### 3.2 Batasan Tegas (Non-Goals / Guardrails)
1. **Bukan SQL Editor / phpPgAdmin Bebas:** Halaman ini **TIDAK** menyediakan konsol eksekusi SQL bebas (`DROP`, `DELETE`, `UPDATE`, `INSERT`, `ALTER`, `TRUNCATE`). Satu-satunya input SQL yang diizinkan adalah pada modal **Safe Read-Only `EXPLAIN` Inspector** yang secara ketat hanya menerima 1 statement `SELECT` atau `WITH ... SELECT` di dalam transaksi `READ ONLY` berbatas waktu (`5.000 ms`).
2. **Tidak Ada Penghapusan Index atau Perubahan Konfigurasi Server Otomatis:** Advisor hanya menghasilkan rekomendasi visual dan skrip SQL `DROP INDEX CONCURRENTLY` / `CREATE INDEX CONCURRENTLY` / `ALTER SYSTEM` yang siap disalin (*copy-to-clipboard*), bukan eksekusi langsung tanpa review DBA.
3. **Zero PII Exposure:** Monitor basis data tidak pernah menampilkan isi baris tabel warga (`persons`, NIK, nomor HP, alamat) selain metadata performa; parameter literal pada slow query & `pg_stat_activity` wajib disanitasi (*PII masking*).

### 3.3 Success Metrics (KPIs)

| Metrik | Target v2.0 | Cara Pengukuran |
|---|---|---|
| **Waktu Diagnostik Awal (TTI Overview)** | `< 250 ms` untuk render tab aktif | Short-lived cache `10s–15s` + lazy tab queries |
| **Cakupan Tooltip & Popover Kontekstual** | `100%` KPI cards, kolom tabel teknis, tombol aksi, & setting advisor | Checklist UI komponen `<x-custom.ui.info-tooltip>` (32+ item) |
| **Kepatuhan Otorisasi & Audit** | `0` celah bypass non-`SUPER-ADMIN`; `100%` aksi Tier 1 & Tier 2 tercatat | Feature Test `DatabaseMonitorSecurityTest` + `UserActivityLogger` |
| **Kompatibilitas PostgreSQL 14–18** | `0` query error pada PG 14, 15, 16, 17, dan 18.1 | Version-branching adapter (`server_version_num`) |
| **Stabilitas UI Saat Auto-Poll** | `0` ghost tooltip / elemen putih bocor di Dark Mode | Morph-safe lifecycle hook + QA Light/Dark browser check |

---

## 4. User Personas, Roles & Authorization Matrix

### 4.1 Persona Pengguna
1. **Infrastructure Engineer / Lead DBA (`SUPER-ADMIN`):** Membutuhkan metrik mendalam (`pg_stat_activity`, `pg_locks`, `EXPLAIN (FORMAT JSON)`, `pg_stat_checkpointer`, `work_mem`, index bloat) untuk memecahkan insiden performa produksi.
2. **Operational Super-Admin (`SUPER-ADMIN` Non-DBA):** Bertanggung jawab memantau kesehatan harian SIDAK, menjalankan `Refresh MV` saat data warga/peta tertinggal, atau `VACUUM ANALYZE` saat ada peringatan dead tuples — sangat terbantu oleh **Health Score**, **Advisory Banner**, dan **Rich Diagnostic Popovers**.
3. **Admin / Operator / Surveyor / Warga (Non-`SUPER-ADMIN`):** **Dilarang total** mengakses rute, komponen Livewire, maupun endpoint ekspor Database Monitor (`HTTP 403` / redirect via `role.superadmin` + Policy).

### 4.2 Matriks Otorisasi & Tingkat Risiko Aksi

| Tier Risiko | Kategori Aksi | Hak Akses Wajib | Mekanisme Pengaman UI | Audit & Logging Wajib |
|---|---|---|---|---|
| **Tier 0 (Read-Only)** | Lihat Overview, Tabel, Koneksi, Lock Tree, Index, Slow Queries, MV, Config, History, Export Diagnostik, Safe `EXPLAIN` (SELECT-only) | `SUPER-ADMIN` (`viewAny`) | Sanitasi/masking literal PII pada query SQL; `READ ONLY` TX 5s untuk `EXPLAIN` | Export dicatat di `UserActivityLogger` (`LOW`) |
| **Tier 1 (Safe Maintenance)** | `ANALYZE`, `VACUUM`, `VACUUM ANALYZE`, `REFRESH MATERIALIZED VIEW [CONCURRENTLY]`, Capture Snapshot Manual | `SUPER-ADMIN` (`manage`) | Konfirmasi SweetAlert2 + validasi identifier terhadap katalog PostgreSQL + mode `Read-Only` blocker jika koneksi non-primary ditandai read-only | `UserActivityLogger` (`MEDIUM`) + `ScheduledTaskLog` (untuk job) |
| **Tier 2 (High-Impact DBA)** | `pg_cancel_backend(pid)`, `pg_terminate_backend(pid)`, `REINDEX INDEX CONCURRENTLY`, Bulk Maintenance (`VACUUM/ANALYZE`), Reset Slow Query Logs, Update Alert Thresholds | `SUPER-ADMIN` (`manage`) | **Verifikasi Ulang Password `SUPER-ADMIN`** (`confirmWithPassword` + `Hash::check` + `protected` executors); Input alasan wajib (terminate PID); Self-PID & system-backend guard; eksekusi massal wajib via `TrackedJob`; mode `staging` otomatis **Read-Only Diagnostics** | `UserActivityLogger` (`HIGH`) + `ScheduledTaskLog` (`pending` → `success`/`failed`) |

---

## 5. User Stories (US-05.01 s.d. US-05.16)

| ID | Sebagai... | Saya ingin... | Agar... | Priority |
|---|---|---|---|---|
| **US-05.01** | `SUPER-ADMIN` | Melihat **Composite Database Health Score (0–100)** dan 6 KPI utama saat membuka halaman | Saya langsung mengetahui kondisi kesehatan PostgreSQL dalam 3 detik pertama | Must |
| **US-05.02** | `SUPER-ADMIN` | Mengarahkan kursor atau mengetuk ikon `(?)` pada metrik/kolom/tombol apa pun untuk melihat **Tooltip atau Popover Diagnostik** | Saya memahami arti metrik (`Cache Hit`, `Dead Tuples`, `Seq Scan`, `XID Age`, dll.), batas aman, dan langkah perbaikannya tanpa menebak | Must |
| **US-05.03** | `SUPER-ADMIN` | Membuka **Slide-Over Glosarium & Playbook Insiden DBA** | Saya memiliki panduan referensi cepat berbahasa Indonesia untuk skenario *dashboard lambat*, *koneksi penuh*, atau *disk membengkak* | Should |
| **US-05.04** | `SUPER-ADMIN` | Mengganti interval atau menjeda **Smart Auto-Refresh** (`Off/10s/30s/60s/5m`) | Tampilan tidak berkedip atau mengganggu saat saya sedang membaca query panjang atau modal EXPLAIN | Must |
| **US-05.05** | `SUPER-ADMIN` | Melihat grafik **Tren Pertumbuhan Ukuran DB, Koneksi, & Cache Hit** (`24j/7h/30h/90h`) | Saya bisa memprediksi kebutuhan kapasitas disk dan mendeteksi lonjakan beban historis | Must |
| **US-05.06** | `SUPER-ADMIN` | Melihat tabel statistik lengkap dengan rasio bloat, proporsi Heap/Index/TOAST, badge spasial PostGIS, serta **Modal Table Inspector** | Saya bisa mengaudit struktur kolom, constraint, index, dan aktivitas autovacuum sebuah tabel secara detail | Must |
| **US-05.07** | `SUPER-ADMIN` | Menjalankan **Bulk `VACUUM` / `VACUUM ANALYZE` / `ANALYZE`** untuk tabel terpilih atau seluruh tabel kotor | Proses berjalan di latar belakang via **Scheduler Task V.1.0** tanpa timeout HTTP request | Must |
| **US-05.08** | `SUPER-ADMIN` | Memantau koneksi `pg_stat_activity` lengkap dengan filter state/durasi dan **Blocking Lock Tree** | Saya dapat mengidentifikasi query yang menggantung (`idle in transaction`) atau memblokir query lain | Must |
| **US-05.09** | `SUPER-ADMIN` | Membatalkan (`pg_cancel_backend`) atau memutus (`pg_terminate_backend`) sesi bermasalah dengan alasan audit | Insiden deadlock atau koneksi tersumbat dapat diselesaikan secara aman tanpa memutus sesi sendiri/sistem | Must |
| **US-05.10** | `SUPER-ADMIN` | Mengaudit efisiensi index, daftar **Unused Index** (terpisah dari PK/Unique), **Duplicate Index**, **Invalid Index**, dan rekomendasi Missing Index | Saya bisa mengurangi pemborosan ruang disk dan memperbaiki tabel besar yang masih sering `Seq Scan` | Should |
| **US-05.11** | `SUPER-ADMIN` | Melihat **Slow Query Logs** (> threshold ms) meskipun ekstensi `pg_stat_statements` belum terpasang di server | Saya tetap mendapat visibilitas query lambat dari aplikasi Laravel (`db_slow_query_logs`) maupun panduan aktifkan `pg_stat_statements` | Must |
| **US-05.12** | `SUPER-ADMIN` | Menginspeksi **Visual `EXPLAIN` Plan** untuk sebuah query `SELECT` secara read-only | Saya melihat node yang melakukan `Seq Scan` mahal atau estimasi baris meleset secara visual beserta tips optimasinya | Must |
| **US-05.13** | `SUPER-ADMIN` | Melihat daftar seluruh **Materialized Views** SIDAK beserta status `ispopulated`, kelayakan `CONCURRENTLY`, dan `last_refresh` | Saya dapat memantau kesegaran data ringkasan dan melakukan refresh tunggal atau massal dari satu panel | Must |
| **US-05.14** | `SUPER-ADMIN` | Mengaudit parameter `pg_settings`, rekomendasi tuning (`shared_buffers`, `work_mem`, `track_io_timing`), dan status ekstensi | Saya dapat menyalin konfigurasi PostgreSQL yang optimal untuk kapasitas server SIDAK | Should |
| **US-05.15** | `SUPER-ADMIN` | Mengatur ambang batas peringatan (*alert thresholds*) dan melihat riwayat seluruh aktivitas pemeliharaan DBA | Setiap perubahan dan operasi tercatat transparan dan ambang batas sesuai kebutuhan kapasitas server | Should |
| **US-05.16** | `SUPER-ADMIN` | Berpindah antara koneksi database yang terdaftar (mis. `pgsql` Primary vs `staging`) dan mengekspor laporan kesehatan | Saya dapat memantau database utama maupun staging dengan proteksi read-only yang jelas | Could |

---

## 6. Arsitektur Informasi, Navigasi & Layout Halaman

### 6.1 Global Executive Header & Live Control Bar
Menggunakan komponen baku `<x-custom.table.executive-header>`:
- **Sisi Kiri:**
  - Ikon modul gradien biru-indigo (`ni-db`), Judul **`Database Monitor`**, Badge versi **`PostgreSQL 18.1 · PostGIS 3.6.1`**, Badge status koneksi **`Terhubung · db_sidak`** (menggunakan `<x-custom.badge.live-status>`), dan informasi uptime instance (`Up sejak ...`).
- **Sisi Kanan (`actions` slot):**
  1. **Pemilih Koneksi Database (Select2 with Search):** Memilih koneksi PostgreSQL aktif dari whitelist konfigurasi (`pgsql` sebagai Primary dengan hak aksi penuh; `staging` jika terkonfigurasi otomatis berjalan dalam mode **`Read-Only Diagnostics`** yang menonaktifkan seluruh aksi mutasi).
  2. **Smart Auto-Refresh Controller:**
     - Indikator live pulse + timestamp pembaruan terakhir (`Diperbarui: 10:45:12 WIB`).
     - Tombol **Pause / Resume** polling (`alpine` state).
     - **Interval Selector (Select2):** `Mati (Manual)`, `10 Detik`, `30 Detik (Default)`, `60 Detik`, `5 Menit`.
     - **Auto-Pause Otomatis:** Polling otomatis terjeda saat tab browser tidak aktif (`visibilitychange`), atau ketika modal/drawer/popover sedang terbuka, dan langsung aktif kembali saat ditutup.
     - Tombol **Refresh Sekarang** (`wire:click="refreshNow"`) dengan spinner `wire:loading` + `wire:target="refreshNow"`.
  3. **Tombol `Panduan & Glosarium DBA`** (`btn-outline-info`) → Membuka Slide-Over Glossary & Incident Playbook Drawer (client-side).
  4. **Tombol `Export Diagnostik`** → Dropdown ekspor laporan kesehatan snapshot saat ini dalam format **JSON** atau **Markdown/CSV** (menggunakan download response aman tanpa PII).

### 6.2 Database Health Score Hero Card (Pola Visual `.tw-executive-card`)
Ditempatkan tepat di bawah Executive Header dengan strip aksen gradien atas dan dukungan penuh Quad-Ancestor Dark Mode:
- **Skor Komposit (`0–100`) & Grade Kesehatan (`A` ≥90 Optimal, `B` 75–89 Baik, `C` 60–74 Perlu Perhatian, `D` 40–59 Degradasi, `F` <40 Kritis).**
- **Formula Bobot Transparan (dapat dibuka detailnya lewat Popover `"Lihat Rumus Skor"`):**
  1. **Cache Hit Ratio (25%)**: `100` poin jika `>= 99%`, turun proporsional hingga `0` pada `< 85%`.
  2. **Connection Headroom (20%)**: `100` poin jika utilisasi `< 60%`, `60` pada `60–80%`, `20` pada `80–90%`, `0` jika `> 90%` atau terdapat koneksi `idle in transaction > 5m`.
  3. **Dead Tuple Hygiene (20%)**: `100` poin jika `0` tabel melebihi ambang bloat, penalti per tabel dengan `n_dead_tup > threshold` atau rasio dead tuple `> 20%`.
  4. **Index Efficiency (15%)**: Evaluasi proporsi scan index vs sequential scan pada tabel berukuran `> 1 MB` serta penalti apabila terdapat `invalid index`.
  5. **Transaction, Lock & Deadlock Stability (10%)**: Evaluasi rasio `xact_rollback` (`< 2%` ideal), `deadlocks = 0`, dan `waiting locks = 0`.
  6. **Materialized View Freshness (10%)**: `100` poin jika seluruh MV terpopulasi (`ispopulated = true`) dan tidak melewati batas SLA kesegaran (`24 jam`).
- **6 Pillar Mini Progress Bars** + **Top Actionable Advisory Strip** dengan tombol CTA langsung ke tab terkait (misal: *"2 tabel membutuhkan VACUUM ANALYZE → Buka Tab Tabel"*).

### 6.3 6-Card Executive KPI Deck (`<x-custom.cards.metric-card>`)
Menggunakan grid responsif `col-6 col-md-4 col-xl-2` dengan ikon `(?)` tooltip/popover pada pojok label judul masing-masing kartu:
1. **Kapasitas Database:** Ukuran total DB (`35 MB`) + sub-info proporsi `Tabel / Index` dan delta 7 hari (jika snapshot tersedia).
2. **Koneksi & Pool:** `total / max_connections` + progress bar mini + rincian `aktif · idle · idle-in-tx`.
3. **Cache Hit Ratio:** `%` buffer cache hit + status (`Sangat Optimal >= 99%` / `Perlu Evaluasi`) + info Index Cache Hit %.
4. **Kesehatan Tuples:** Total `Dead Tuples` & jumlah tabel `Needs Vacuum` (`> 100` atau `> 20%` rasio bloat) + badge peringatan warna dinamis.
5. **Transaksi & Temp I/O:** Rasio commit (`%`), jumlah `Deadlocks`, `Waiting Locks`, dan `Temp Files` (`temp_bytes`).
6. **Entitas, MV & Ekstensi:** Total tabel user (`161`), total index (`556`), jumlah MV aktif (`5`), serta badge versi `PostGIS 3.6.1`.

### 6.4 Navigasi 8 Tab Horizontal (`<x-custom.tabs.scrollable-nav variant="flanked">`)
Tersinkronisasi dengan URL query string (`#[Url(history: true)] public string $activeTab = 'overview'`):

| Kode Tab (`$activeTab`) | Label UI | Ikon DashLite | Badge Dinamis |
|---|---|---|---|
| `overview` | **Ringkasan & Tren** | `ni-dashboard` | Jumlah advisory aktif |
| `tables` | **Tabel & Vacuum** | `ni-table-view` | Jumlah tabel needs vacuum |
| `connections` | **Koneksi & Lock** | `ni-activity-round` | Jumlah active / waiting locks |
| `indexes` | **Analisis Index** | `ni-layers` | Jumlah unused/invalid index |
| `queries` | **Slow Query & EXPLAIN** | `ni-spark` | Jumlah slow queries (24j) |
| `matviews` | **Materialized Views** | `ni-view-grid-fill` | Jumlah MV / stale MV |
| `config` | **Konfigurasi & Tuning** | `ni-setting` | Jumlah rekomendasi tuning |
| `history` | **Riwayat & Alert** | `ni-history` | Jumlah log 24j terakhir |

---

## 7. Spesifikasi Fungsional Mendalam Per Tab (Tab 1 – Tab 8)

### 7.1 Tab 1 — Ringkasan & Tren Pertumbuhan (`overview`)
- **Automated DBA Health Advisory Panel:** Mesin aturan berbasis telemetri nyata yang menghasilkan kartu peringatan terurut berdasarkan tingkat keparahan (`CRITICAL`, `WARNING`, `INFO`, `OPTIMAL`). Setiap item menampilkan: Judul masalah, bukti angka aktual, tooltip penjelasan, dan tombol navigasi 1-klik ke tab solusi.
  - Contoh aturan nyata untuk `db_sidak`: deteksi `temp_bytes` tinggi relatif terhadap `work_mem = 4 MB`, `log_min_duration_statement = -1`, `track_io_timing = off`, `unused_idx` tinggi, koneksi `idle in transaction > 60s`, atau MV belum di-refresh (`last_refresh IS NULL`).
- **4 Grafik Visual Interaktif (ApexCharts — Dual-Theme Light/Dark Synced):**
  1. **Tren Pertumbuhan Ukuran Database (Area Spline):** Mengambil data dari `db_monitor_snapshots` dengan selector rentang waktu (**Select2**: `24 Jam`, `7 Hari`, `30 Hari`, `90 Hari`), menampilkan Total DB Size, Tables Size, dan Indexes Size. Jika snapshot `< 2` titik data, tampilkan empty-state edukatif dengan tombol `"Ambil Snapshot Awal Sekarang"`.
  2. **Tren Utilisasi Koneksi & Cache Hit Ratio (Dual-Axis Line Chart):** Membandingkan tren `active_connections` + `idle_in_tx_connections` vs `% cache_hit_ratio` sepanjang waktu.
  3. **Top 10 Tabel Terbesar (Horizontal Stacked Bar):** Memecah ukuran tiap tabel menjadi **Heap Data**, **Indexes**, dan **TOAST** (`pg_relation_size`, `pg_indexes_size`, sisa TOAST) sehingga admin langsung tahu apakah pembengkakan berasal dari data baris atau index.
  4. **Komposisi Aktivitas DML & Proporsi Penyimpanan (Donut + Column Chart):** Perbandingan `tup_inserted`, `tup_updated`, `tup_deleted`, serta `tup_returned` vs `tup_fetched`.
- **Panel Infrastruktur PostgreSQL:**
  - **Checkpointer & Background Writer (`pg_stat_checkpointer` pada PG 17/18+ / `pg_stat_bgwriter` pada PG <=16):** Menampilkan `num_timed`, `num_requested`, rasio requested checkpoint (peringatan jika > 20% menandakan `max_wal_size` terlalu kecil), `write_time`, `sync_time`, `buffers_clean`, dan `buffers_alloc`.
  - **Transaction ID (XID) Wraparound Monitor:** Menampilkan `age(datfrozenxid)` untuk setiap database di cluster terhadap batas `2.000.000.000` dengan progress bar persentase aman dan tooltip edukatif.
  - **Cluster Databases Overview:** Daftar database pada instance PostgreSQL yang sama (misal `db_sidak`, `db_surveyor`, `db_sidak_staging`, dll.) beserta ukuran dan persentase porsi penyimpanan cluster.
  - **Tombol Aksi:** `"Ambil Snapshot Sekarang"` (`wire:click="captureSnapshot"`) dengan loading feedback penuh.

### 7.2 Tab 2 — Tabel, Bloat & Vacuum (`tables`)
Meng-upgrade komponen existing `App\Livewire\System\Database\TableDatabaseStatistics` agar patuh 100% pada **Standard Table & Grid Template** (`WithCustomPagination`, `WithTableFilter`, `WithJobProgress`, method `public function search(): Builder`, `<x-custom.table.toolbar>`, `<x-custom.table.filter-panel>`, `<x-custom.table.pagination>`, `<x-custom.job-progress-overlay />`).

- **Filter Panel & Pencarian (Semua dropdown wajib Select2 with Search):**
  - Pencarian nama tabel (`ilike` pada `relname` atau `schemaname`).
  - **Schema** (dinamis dari `SELECT DISTINCT schemaname FROM pg_stat_user_tables ORDER BY schemaname`, tanpa opsi palsu `pg_catalog`).
  - **Status Vacuum / Bloat:** `Semua`, `Perlu Vacuum (> 100 dead tuples)`, `Bloat Tinggi (> 1.000 atau >= 20%)`, `Belum Pernah Di-Vacuum`, `Belum Pernah Di-Analyze`.
  - **Efisiensi Scan:** `Semua`, `Dominan Seq Scan (seq_scan > idx_scan & live > 1.000)`.
  - **Tipe Tabel:** `Semua`, `Tabel Spasial (PostGIS geometry/geography)`.
- **Kolom Tabel Statistik:**
  1. Checkbox multi-select (`selected`) + Select All Matching banner.
  2. **Nama Tabel & Schema:** Nama tabel, badge schema, dan badge **`PostGIS`** jika memiliki kolom `geometry`/`geography` di `geometry_columns` / `geography_columns`.
  3. **Ukuran Partisi (Total + Breakdown):** Total size badge + sub-teks `Data: X · Index: Y · TOAST: Z`.
  4. **Live Tuples:** Estimasi baris aktif + total DML (`+ins / ~upd / -del`).
  5. **Dead Tuples & Rasio Bloat %:** Menampilkan jumlah `n_dead_tup` serta persentase estimasi bloat `n_dead_tup / GREATEST(n_live_tup + n_dead_tup, 1) * 100` dengan `<x-custom.badge.live-status>` (Emerald <5%, Amber 5–20%, Rose >20% atau >1.000).
  6. **Scan Efficiency Ratio:** Progress bar mini `Index Scan %` vs `Seq Scan %` + indikator warning jika `seq_scan` mendominasi pada tabel besar.
  7. **Pemeliharaan Terakhir:** Waktu `last_vacuum` / `last_autovacuum` + `last_analyze` / `last_autoanalyze` (dengan tooltip tanggal presisi WIB dan durasi total dari `total_autovacuum_time` pada PG 18).
  8. **Aksi Per Baris:** Tombol **`Inspeksi`** (membuka Table Inspector Modal), **`VACUUM`**, **`VACUUM ANALYZE`**, dan **`ANALYZE`** dengan `wire:loading` + `wire:target` spesifik per aksi.
- **Bulk Actions (Wajib Asinkron via Scheduler Task V.1.0):**
  - Dropdown Select2 (`Pilih Aksi Massal...`): `VACUUM Terpilih`, `VACUUM ANALYZE Terpilih`, `ANALYZE Terpilih`, serta tombol cepat `"Vacuum Semua Tabel Kotor (>100 Dead Tuples)"`.
  - Seluruh bulk action memicu **`DatabaseMaintenanceBulkJob extends TrackedJob`** ke antrean `bulk` dan menampilkan progres real-time di `<x-custom.job-progress-overlay />`.
- **Modal Detail Table Inspector (Server-Loaded dengan Loading Feedback):**
  - Tab mini di dalam modal: (1) **Kolom & Tipe Data** (`information_schema.columns`: nama, tipe, nullable, default, komentar), (2) **Index & Constraint** (PK, Unique, FK referensi, ukuran per index, jumlah `idx_scan`), (3) **Statistik Autovacuum & I/O** (`autovacuum_count`, `autoanalyze_count`, `total_vacuum_time`, `total_autovacuum_time`, `n_tup_hot_upd`, `last_seq_scan`, `last_idx_scan`), (4) **Quick Actions** khusus tabel tersebut.

### 7.3 Tab 3 — Koneksi Aktif & Blocking Lock Tree (`connections`)
Terdiri atas dua sub-tampilan utama yang mudah dialihkan:

- **Sub-Panel A: Live Connections (`pg_stat_activity`)**
  - **Mini Summary Strip:** Total Connections vs `max_connections` (dengan persentase kapasitas), `active`, `idle`, `idle in transaction`, `waiting on lock`, dan `Long-Running (> 10s)`.
  - **Filter (Select2 with Search):** State (`active`, `idle`, `idle in transaction`, `idle in transaction (aborted)`), Database (`current_database()` / semua), User (`usename`), Application Name, dan Pencarian teks SQL/PID.
  - **Kolom Tabel:** `PID`, `User & App Name`, `Client IP`, `State Badge` (`<x-custom.badge.live-status>`), `Durasi Query / State` (diurutkan terlama di atas secara default), `Wait Event` (`wait_event_type: wait_event` + tooltip penjelasan arti wait event seperti `Lock:relation`, `IO:DataFileRead`, `Client:ClientRead`), `Cuplikan Query` (ter-masking PII), dan **Aksi**:
    - `Lihat Query Lengkap` (Modal Prism SQL + metadata sesi lengkap).
    - `Cancel Query` (`pg_cancel_backend(pid)` — membatalkan query saja tanpa memutus koneksi).
    - `Terminate Session` (`pg_terminate_backend(pid)` — memutus paksa koneksi; **wajib dialog alasan audit** + konfirmasi ganda).
  - **Tombol Quick Hygiene:** `"Batalkan Semua Idle-in-Transaction > 5 Menit"` (hanya mengeksekusi PID client backend selain diri sendiri).
  - **Guardrail Mutlak:** Tombol Cancel/Terminate **nonaktif** untuk sesi milik worker/request saat ini (`pid = pg_backend_pid()`) maupun proses internal PostgreSQL (`backend_type != 'client backend'`).

- **Sub-Panel B: Blocking Lock Tree (`pg_locks` + `pg_blocking_pids`)**
  - Menampilkan grafik/daftar hierarki **Root Blocker → Blocked Waiters** menggunakan query `pg_blocking_pids(pid)`.
  - Setiap node menampilkan: `Blocker PID` vs `Blocked PID`, `Relation / Tabel Terkunci`, `Lock Mode` (misal `ExclusiveLock`, `AccessExclusiveLock`, `ShareLock` + tooltip arti lock mode), `Durasi Menunggu`, dan query masing-masing sesi.
  - Empty-state positif ketika tidak ada lock blocking: *"Tidak Ada Antrean Lock (0 Blocking Sessions) — Seluruh transaksi berjalan lancar tanpa saling mengunci."*

### 7.4 Tab 4 — Analisis & Optimasi Index (`indexes`)
- **Mini KPI Strip (5 Kartu):** Total Index (`556`), Total Ukuran Index (`5,6 MB`), Unused Non-Constraint Index (`idx_scan = 0`, bukan PK/Unique), Candidate Redundant/Duplicate Indexes, Invalid Indexes (`indisvalid = false` — paling kritis!).
- **Filter Panel (Select2 with Search):**
  - Kategori Masalah: `Semua Index`, `Invalid Index (Prioritas Kritis)`, `Unused Index (idx_scan = 0, Non-PK/Unique)`, `Duplicate / Redundant Candidates`, `Low Efficiency (Banyak Seq Scan)`, `Primary & Unique Constraints`.
  - Filter Tabel (`relname`), Access Method (`btree`, `gist`, `gin`, `hash`, `brin`), dan Pencarian nama index/tabel.
- **Kolom Tabel Index:**
  - Nama Index + Badge Metode (`BTREE`, `GIST` PostGIS, `GIN` JSONB/Text, `BRIN`), Nama Tabel, Badge Constraint (`PK`, `UNIQUE`, `PARTIAL`, `INVALID`), Ukuran Index (`pg_relation_size`), `idx_scan` (total pemakaian), `idx_tup_read`, `idx_tup_fetch`, Status Efisiensi (`<x-custom.badge.live-status>`), dan **Aksi**:
    - `Lihat DDL & Analisis` (Modal menampilkan `pg_get_indexdef(indexrelid)`, alasan rekomendasi, dan tooltip peringatan konteks seperti *"Jangan hapus index hanya berdasarkan `idx_scan = 0` di lingkungan lokal/baru restart sebelum memverifikasi pola query produksi minimal 7–30 hari."*).
    - `Reindex Concurrently` (`REINDEX INDEX CONCURRENTLY` asinkron via `TrackedJob` jika valid & bukan temp, atau `REINDEX` standar bila `INVALID`).
    - `Salin SQL DROP CONCURRENTLY` (**Read-Only Copy**, bukan eksekusi langsung!).
- **Advisor Panel Tambahan:**
  1. **Duplicate & Overlapping Index Detector:** Mendeteksi dua index pada tabel yang sama di mana kolom pembentuk index A merupakan prefix identik dari index B dengan metode yang sama (misal `(kecamatan_id)` redundant terhadap `(kecamatan_id, kelurahan_id)`).
  2. **Missing Index Advisor:** Mengidentifikasi tabel berukuran `> 512 KB` atau `n_live_tup > 1.000` dengan rasio `seq_scan / (seq_scan + idx_scan) > 70%` dan `seq_tup_read` tinggi sebagai kandidat prioritas penambahan index.

### 7.5 Tab 5 — Slow Query Log & Safe Read-Only EXPLAIN Plan (`queries`)
Mengadopsi **Arsitektur Hybrid 3-Lapis** agar tetap bekerja optimal baik saat `pg_stat_statements` sudah maupun belum diaktifkan:

- **Lapisan 1 — Live Long-Running Queries (`pg_stat_activity`):** Selalu aktif tanpa konfigurasi apa pun, menampilkan query yang sedang berjalan `> 1 detik`.
- **Lapisan 2 — Native PostgreSQL `pg_stat_statements` (Auto-Detect):**
  - Sistem mengecek `pg_extension` dan `shared_preload_libraries`.
  - Jika **Aktif:** Menampilkan Top Slow Queries berdasarkan `total_exec_time`, `mean_exec_time`, `calls`, `rows`, `shared_blks_hit/read`, dan `temp_blks_written`.
  - Jika **Belum Aktif (seperti pada environment `db_sidak` saat ini):** Menampilkan **Guided Activation Banner** yang berisi status deteksi akurat (`Extension tersedia v1.12, shared_preload_libraries belum memuat pg_stat_statements`) + cuplikan konfigurasi `postgresql.conf` dan perintah `CREATE EXTENSION IF NOT EXISTS pg_stat_statements;` siap salin (tanpa menampilkan error SQL).
- **Lapisan 3 — Laravel Slow Query Collector (`db_slow_query_logs`):**
  - Mekanisme listener ter-throttle pada `DB::listen()` (dikendalikan toggle & ambang ms pada `WebSettings` / `web_settings`, default `100 ms`, dapat di-disable kapan saja).
  - Menyimpan query yang melampaui threshold ke `db_slow_query_logs` dengan: `query_hash` (SHA-256 dari SQL ternormalisasi), `sql_normalized`, `sql_sample_sanitized` (nilai literal NIK/email/token disensor), `execution_time_ms`, `route_name`, `request_path`, `caller_hint` (file & line app non-vendor), dan `occurred_at`.
  - **Mode Tampilan:** Aggregated Summary (berdasarkan `query_hash`: jumlah kemunculan, rata-rata ms, max ms, rute pemicu terbanyak) vs Raw Timeline.
- **Modal Visual `EXPLAIN` Plan Inspector (Safe Read-Only Sandbox — Mode Fleksibel):**
  - Dapat dibuka langsung dari tombol **`Explain Plan`** pada baris Slow Query (otomatis mengisi query) atau tombol **"Uji EXPLAIN Query SELECT"** di tab `queries`.
  - **Validasi Keamanan Berlapis (Wajib Lulus 100%):**
    1. Menolak multi-statement (keberadaan tanda `;` di tengah query setelah trimming).
    2. Menolak seluruh kata kunci mutasi/DDL/fungsi berbahaya (`INSERT`, `UPDATE`, `DELETE`, `DROP`, `ALTER`, `TRUNCATE`, `CREATE`, `GRANT`, `REVOKE`, `VACUUM`, `COPY`, `CALL`, `DO`, `SET`, `pg_terminate_backend`, `pg_sleep`, `dblink`).
    3. Hanya mengizinkan statement tunggal berawalan `SELECT` atau `WITH` (yang tidak mengandung CTE mutasi).
    4. Dieksekusi secara ketat di dalam transaksi `BEGIN TRANSACTION READ ONLY` + `SET LOCAL statement_timeout = '5000ms'` → default estimasi `EXPLAIN (FORMAT JSON, VERBOSE, COSTS)` + opsi toggle `EXPLAIN (ANALYZE, BUFFERS, FORMAT JSON, VERBOSE, COSTS)` → **selalu ditutup `ROLLBACK`**.
  - **Visual Plan Tree UI:** Merender pohon JSON plan menjadi kartu node bertingkat (Nested Loop, Hash Join, Seq Scan, Index Scan, Bitmap Heap Scan, Sort) lengkap dengan:
    - Cost bar (% dari total cost plan), Estimated Rows, Plan Width, Filter/Index Condition.
    - Badge warna diagnostik: **`Seq Scan`** (Amber/Rose + tooltip saran index), **`Sort (Disk/Top-N)`** (Info/Amber + saran `work_mem`), **`Index Only Scan` / `Index Scan`** (Emerald).
    - **Automated Plain-Indonesian Plan Insights:** Ringkasan otomatis hasil pembacaan pohon plan (contoh: *"Node paling mahal adalah Seq Scan pada tabel `form_answers` (82% total cost) karena filter kolom belum ter-index."*).

### 7.6 Tab 6 — Materialized Views (MV) Manager (`matviews`)
- **Sumber Data Terpadu:** Menggabungkan katalog `pg_matviews`, `pg_class` (ukuran & estimasi baris `reltuples`), `pg_index` (mendeteksi apakah MV memiliki minimal 1 `UNIQUE INDEX` valid yang menjadi syarat mutlak PostgreSQL untuk `REFRESH MATERIALIZED VIEW CONCURRENTLY`), dan tabel existing **`mv_meta`** (`last_refresh`).
- **Pemetaan Konteks Modul SIDAK:** Menampilkan deskripsi human-readable untuk setiap MV yang ada:
  - `mv_dashboard_data_warga_pku_facts_answer` → Ringkasan Fakta Jawaban Survei Warga
  - `mv_dashboard_data_warga_pku_facts_warga` → Ringkasan Fakta Demografi & NIK Warga
  - `mv_dashboard_data_warga_pku_wilayah` → Agregasi Wilayah Kecamatan/Kelurahan/RW/RT
  - `mv_map_blocks_viewport` → Cache Geospasial Viewport Blok Peta
  - `mv_survey_wilayah` → Agregasi Sebaran Survei Per Wilayah
- **Kolom & Fitur:**
  - Nama MV & Modul Terkait, Status Populasi (`ispopulated`), Ukuran Total + Index Size, Estimasi Baris, Mode Refresh Tersedia (`CONCURRENTLY Aman` vs `Blocking Lock — Belum Ada Unique Index` + tooltip penjelasan!), `Last Refresh` dari `mv_meta` + Badge SLA Kesegaran (`Segar < 6j`, `Menua 6–24j`, `Perlu Refresh > 24j / Belum Tercatat`).
  - **Aksi:**
    - `Lihat Definisi SQL` (Modal Prism menampilkan `pg_get_viewdef(oid, true)` dan daftar index pada MV).
    - `Refresh Sekarang` (Otomatis menggunakan `CONCURRENTLY` bila memenuhi syarat, memperbarui `mv_meta.last_refresh`, membersihkan cache summary terkait bila relevan, dan mencatat audit log).
    - Tombol Global **`Refresh Semua MV`** → Meluncurkan **`RefreshAllMaterializedViewsJob extends TrackedJob`** pada **Scheduler Task V.1.0**.

### 7.7 Tab 7 — Konfigurasi, Tuning Advisor & Ekstensi (`config`)
- **Server & Capability Overview Card:** Menampilkan versi lengkap PostgreSQL, `server_start_time` & uptime, encoding (`UTF8`), timezone, serta kapabilitas role database saat ini (`rolsuper`, `pg_monitor`, `pg_signal_backend`).
- **Automated Tuning & Guardrail Advisor (Top Section):** Evaluasi otomatis terhadap 10+ parameter kritikal `pg_settings` dengan badge status (`Optimal`, `Perlu Penyesuaian`, `Nonaktif`), nilai saat ini, rekomendasi nilai ideal, penjelasan dampak dalam Bahasa Indonesia, serta tombol **Salin Snippet `postgresql.conf` / `ALTER SYSTEM`** (hanya copy, tidak dieksekusi otomatis):
  - `shared_buffers`, `effective_cache_size`, `work_mem` (dikaitkan dengan `temp_bytes`), `maintenance_work_mem`, `max_connections`, `autovacuum`, `checkpoint_timeout`, `max_wal_size`, `log_min_duration_statement`, `track_io_timing`, `idle_in_transaction_session_timeout`, `statement_timeout`.
- **PostgreSQL Settings Explorer (`pg_settings`):** Tabel yang dapat dicari berdasarkan nama/deskripsi dan difilter berdasarkan `category` menggunakan **Select2 with Search**, lengkap dengan tooltip arti parameter (`short_desc`), unit, `context` (`postmaster` butuh restart vs `sighup` reload vs `user` session), dan penanda parameter yang dimodifikasi dari default (`source != 'default'`).
- **Extensions Matrix (`pg_extension` JOIN `pg_available_extensions`):** Menampilkan ekstensi yang sudah aktif (`postgis`, `pg_trgm`, `plpgsql`) dan ekstensi observabilitas yang tersedia tetapi belum aktif (`pg_stat_statements`, `pgstattuple`, `pg_buffercache`) beserta kegunaannya bagi SIDAK.

### 7.8 Tab 8 — Riwayat Pemeliharaan DBA & Ambang Alert (`history`)
- **Panel A: Audit Log & Riwayat Tugas Latar Belakang:**
  - Menggabungkan data dari `user_activity_logs` (`module = 'DATABASE_MONITOR'`) dan `scheduled_task_logs` (`command LIKE 'db:%' OR command LIKE 'bulk:db-%'`).
  - Menampilkan timestamp, aktor (`SUPER-ADMIN`), aksi (`VACUUM`, `CANCEL_PID`, `TERMINATE_PID`, `REFRESH_MV`, `UPDATE_THRESHOLDS`), target objek, alasan operator (jika ada), durasi eksekusi, dan status (`SUCCESS` / `FAILED`).
- **Panel B: Pengaturan Ambang Alert & Retensi (Disimpan di `web_settings` via `WebSettings` / `DatabaseSettingsRepository`):**
  - Formulir validasi penuh untuk mengonfigurasi:
    - Ambang Warning & Critical Dead Tuples (jumlah absolut & persentase bloat).
    - Ambang Minimum Cache Hit Ratio Warning (default `99%`) & Critical (default `95%`).
    - Ambang Utilisasi Koneksi Warning (default `75%`) & Critical (`90%`).
    - Slow Query Collector: Toggle Aktif/Nonaktif, Ambang Durasi (`ms`, default `100ms`), Retensi Log (hari, default `14 hari`).
    - Snapshot Trend: Retensi Snapshot (hari, default `90 hari`) & Toggle Notifikasi Critical In-App (cooldown 4 jam).
    - Ambang SLA Kesegaran Materialized View (jam, default `24 jam`).
  - Tombol `"Simpan Konfigurasi Alert"` dengan `wire:loading`, validasi server, dan audit log.
- **Panel C: Navigasi Silang Infrastruktur:** Kartu tautan cepat ke **Backup Center**, **Scheduler Monitor**, **Queue Monitor**, dan **Advanced Audit Trail**.

---

## 8. Sistem Tooltips, Diagnostic Popovers & Glosarium Interaktif

Salah satu fokus utama PRD v2.0 adalah menjadikan Database Monitor **self-explanatory** bagi setiap administrator melalui arsitektur bantuan kontekstual **3-Tier** yang konsisten:

### 8.1 Arsitektur 3-Tier Contextual Help

| Tier | Komponen UI | Trigger Interaksi | Cakupan Penggunaan | Aturan UX & Teknis |
|---|---|---|---|---|
| **Tier 1: Micro Tooltip** | `<x-custom.ui.info-tooltip type="tooltip" :text="..." />` | Hover (desktop) / Focus (keyboard) | Tombol aksi ikon, badge status singkat, header kolom ringan, kontrol auto-refresh | Teks maksimal `160 karakter`. Wajib `container="body"` dan `boundary="viewport"` agar tidak terpotong `table-responsive` atau `card`. |
| **Tier 2: Rich Diagnostic Popover** | `<x-custom.ui.info-tooltip type="popover" :title="..." :meaning="..." :threshold="..." :impact="..." :action="..." />` | Click / Tap (desktop & mobile) + tutup via ESC / klik di luar | Seluruh 6 KPI Card, Health Score, kolom metrik kompleks (`Dead Tuples`, `Seq Scan`, `Wait Event`, `XID Age`, `CONCURRENTLY`, `EXPLAIN Node`, `Tuning Parameter`) | Merender 4 bagian terstruktur: **(1) Apa Ini?**, **(2) Ambang Ideal**, **(3) Dampak Jika Bermasalah**, **(4) Rekomendasi Tindakan**. Menggunakan ikon `(?)` ber-hit-area minimal `28x28px` (atau `44x44px` wrapper di mobile). |
| **Tier 3: Slide-Over Glosarium & Playbook Drawer** | Offcanvas Bootstrap / Alpine Drawer (`#dbMonitorGlossaryDrawer`) | Klik tombol **"Panduan & Glosarium DBA"** di Header | Referensi lengkap 25+ istilah PostgreSQL, **Matriks Keputusan Aksi**, dan **4 Playbook Insiden SIDAK** | Dibuka 100% di sisi client (zero roundtrip server), memiliki input pencarian instan Alpine (`x-model="glossaryQuery"`), dan 100% mendukung Dark Mode. |
| **Pelengkap: Mode Panduan Per-Tab** | Toggle global `Mode Panduan` + Banner Edukatif Collapsible per Tab | Toggle switch di Control Bar (tersimpan di `localStorage`) | Penjelasan ringkas tujuan tiap tab dan langkah aman yang direkomendasikan sebelum menekan tombol | Dapat disembunyikan agar layar lebih padat bagi DBA senior, atau dinyalakan kapan saja untuk administrator operasional. |

### 8.2 Livewire 4 Morph-Safe & CSP-Safe Lifecycle Management
Karena Database Monitor menggunakan `wire:poll` dan perpindahan tab Livewire 4:
1. Seluruh inisialisasi Tooltip dan Popover Bootstrap 5 wajib dikelola oleh ES Module khusus `resources/js/modules/system/database-monitor.js` (tidak boleh ada inline `<script>` besar di Blade).
2. Sebelum setiap morphing (`Livewire.hook('morph.updating', ...)`) dan sebelum navigasi (`livewire:navigating`), JS controller memanggil `.dispose()` pada instance tooltip/popover yang elemen pemicunya hilang agar **tidak pernah muncul tooltip hantu (ghost tooltip)** yang tersangkut di sudut layar.
3. Saat salah satu Rich Diagnostic Popover sedang terbuka, **Smart Auto-Refresh otomatis terjeda sementara** (`pausedByUserInteraction = true`) agar popover tidak tertutup tiba-tiba oleh `wire:poll`.

### 8.3 Matriks Lengkap Konten Tooltips & Diagnostic Popovers (32 Item Wajib Bahasa Indonesia)

| # | Lokasi / Elemen UI | Tier | Judul / Label | Konten Edukatif, Ambang Ideal & Rekomendasi |
|---:|---|---|---|---|
| 1 | **Database Health Score (0–100)** | Tier 2 (Popover) | Skor Kesehatan Database | **Apa Ini:** Indeks komposit berbobot dari Cache Hit (25%), Kapasitas Koneksi (20%), Kebersihan Dead Tuples (20%), Efisiensi Index (15%), Stabilitas Lock/Rollback (10%), dan Kesegaran MV (10%). **Ideal:** `>= 90` (Grade A). **Tindakan:** Ikuti kartu Advisory di Tab Ringkasan jika skor `< 75`. |
| 2 | **KPI: Kapasitas Database** | Tier 2 (Popover) | Total Ukuran Basis Data | **Apa Ini:** Total ruang disk fisik yang ditempati oleh tabel (Heap), Index, TOAST, dan katalog internal untuk database aktif (`current_database()`). **Ideal:** Pertumbuhan stabil & ruang disk server tersisa `>= 25%`. **Tindakan:** Cek Tab Tabel atau Tab Index jika pertumbuhan melonjak drastis. |
| 3 | **KPI: Koneksi & Pool** | Tier 2 (Popover) | Utilisasi Koneksi PostgreSQL | **Apa Ini:** Jumlah koneksi aktif/idle dari aplikasi web, worker queue, dan scheduler dibanding batas `max_connections`. **Ideal:** `< 75%` kapasitas dan `idle in transaction = 0`. **Dampak:** Jika mencapai 100%, user akan menerima error `remaining connection slots are reserved`. **Tindakan:** Tutup sesi menggantung di Tab Koneksi. |
| 4 | **KPI: Cache Hit Ratio** | Tier 2 (Popover) | Rasio Pembacaan Memori (RAM Cache) | **Apa Ini:** Persentase blok data yang ditemukan di RAM (`shared_buffers` / OS cache) tanpa harus membaca disk fisik (`blks_hit / (blks_hit + blks_read)`). **Ideal:** `>= 99%` untuk beban OLTP seperti SIDAK. **Dampak:** `< 95%` membuat halaman dan query analitik melambat karena I/O disk. **Tindakan:** Evaluasi `shared_buffers` atau kurangi `Seq Scan` pada tabel besar. |
| 5 | **KPI: Kesehatan Tuples** | Tier 2 (Popover) | Live vs Dead Tuples (MVCC Bloat) | **Apa Ini:** PostgreSQL memakai arsitektur MVCC; baris lama yang di-`UPDATE`/`DELETE` tidak langsung dihapus fisik tetapi ditandai sebagai `Dead Tuples`. **Ideal:** Dead tuples `< 5%` dari live tuples atau `< 100` baris per tabel. **Dampak:** Penumpukan membuat ukuran tabel membengkak dan scan lambat. **Tindakan:** Jalankan `VACUUM` atau `VACUUM ANALYZE`. |
| 6 | **KPI: Transaksi & Temp I/O** | Tier 2 (Popover) | Commit Ratio, Deadlocks & Temp Files | **Apa Ini:** Persentase transaksi sukses (`xact_commit`), jumlah kebuntuan saling kunci (`deadlocks`), dan file sementara di disk akibat operasi sort/hash melampaui `work_mem`. **Ideal:** Commit `> 98%`, Deadlock `0`, Temp Files minimal. **Tindakan:** Naikkan `work_mem` bertahap atau optimalkan query yang melakukan sort besar. |
| 7 | **KPI: Entitas, MV & Ekstensi** | Tier 2 (Popover) | Objek Skema & Spasial PostGIS | **Apa Ini:** Ringkasan jumlah tabel pengguna, index, Materialized View, dan ekstensi aktif (`postgis`, `pg_trgm`). **Tindakan:** Gunakan Tab MV untuk menyegarkan data agregasi peta/warga secara berkala. |
| 8 | **Tab Overview: Checkpointer** | Tier 2 (Popover) | Checkpoint & Background Writer | **Apa Ini:** Proses penulisan halaman memori kotor (dirty buffers) dari RAM ke disk agar database tahan crash. **Ideal:** `num_timed > 80%` dari total checkpoint (menandakan checkpoint terjadwal rapi, bukan terpaksa oleh penuhnya WAL). **Tindakan:** Jika `num_requested` tinggi, perbesar `max_wal_size`. |
| 9 | **Tab Overview: XID Wraparound** | Tier 2 (Popover) | Usia Transaction ID (`age(datfrozenxid)`) | **Apa Ini:** PostgreSQL memakai ID transaksi 32-bit; `VACUUM FREEZE` mencegah ID transaksi berputar kembali (*wraparound*) yang dapat memaksa database masuk mode read-only darurat. **Ideal:** `< 500 juta` (<25% batas 2 miliar). **Kritis:** `> 1,5 miliar` wajib segera di-vacuum. |
| 10 | **Tab Tabel: Heap vs Index vs TOAST** | Tier 2 (Popover) | Anatomi Penyimpanan Tabel | **Apa Ini:** **Heap** menyimpan data baris utama, **Index** menyimpan struktur pencarian, dan **TOAST** menyimpan nilai kolom berukuran besar (seperti teks panjang/GeoJSON) di luar baris utama. **Tindakan:** Jika ukuran Index jauh lebih besar dari Heap, audit index redundant atau bloat index di Tab Index. |
| 11 | **Tab Tabel: Rasio Bloat %** | Tier 2 (Popover) | Persentase Dead Tuples | **Apa Ini:** Perbandingan `n_dead_tup / (n_live_tup + n_dead_tup)`. **Ideal:** `< 5%` (Hijau). **Waspada:** `5%–20%` (Kuning). **Tinggi:** `> 20%` (Merah — autovacuum perlu dibantu manual dengan `VACUUM ANALYZE`). |
| 12 | **Tab Tabel: Scan Efficiency Bar** | Tier 2 (Popover) | Rasio `Index Scan` vs `Seq Scan` | **Apa Ini:** Perbandingan seberapa sering query memakai index (`idx_scan`) dibanding membaca seluruh tabel dari awal sampai akhir (`seq_scan`). **Ideal:** Untuk tabel `> 1.000` baris, `Index Scan >= 70%`. **Catatan:** Tabel referensi kecil (<500 baris) memang lebih cepat memakai `Seq Scan`. |
| 13 | **Tab Tabel: Last Vacuum & Last Analyze** | Tier 1 (Tooltip) | Waktu Pemeliharaan Otomatis/Manual | Menampilkan waktu relatif & timestamp WIB untuk `VACUUM` (pembersihan ruang mati) dan `ANALYZE` (pembaruan statistik untuk Query Planner), termasuk jumlah eksekusi autovacuum. |
| 14 | **Tab Tabel: Tombol `VACUUM`** | Tier 1 (Tooltip) | Reclaim Dead Tuples (Non-Blocking) | Membersihkan dead tuples agar slot ruang dapat dipakai ulang tanpa mengunci operasi `SELECT`/`INSERT`/`UPDATE`/`DELETE`. |
| 15 | **Tab Tabel: Tombol `VACUUM ANALYZE`** | Tier 1 (Tooltip) | Pembersihan + Update Statistik Planner | Menjalankan `VACUUM` sekaligus `ANALYZE` agar Query Planner memilih index yang paling optimal setelah banyak perubahan data. |
| 16 | **Tab Tabel: Tombol `ANALYZE`** | Tier 1 (Tooltip) | Perbarui Statistik Distribusi Data | Ringan dan cepat: memperbarui histogram statistik tabel tanpa menyapu dead tuples; direkomendasikan setelah impor data massal OPD/survei. |
| 17 | **Tab Tabel: Badge `PostGIS`** | Tier 1 (Tooltip) | Tabel Geospasial Aktif | Menandakan tabel menyimpan kolom koordinat/poligon (`geometry` / `geography`) yang dipakai modul peta SIDAK. |
| 18 | **Tab Koneksi: State `idle in transaction`** | Tier 2 (Popover) | Transaksi Terbuka yang Menganggur | **Apa Ini:** Koneksi yang sudah membuka `BEGIN` tetapi belum melakukan `COMMIT` atau `ROLLBACK`. **Dampak:** Menahan `VACUUM` agar tidak bisa membersihkan dead tuples dan berpotensi menahan lock tabel! **Tindakan:** Jika bertahan `> 5 menit`, gunakan Cancel/Terminate. |
| 19 | **Tab Koneksi: `Wait Event`** | Tier 2 (Popover) | Penyebab Koneksi Menunggu | **Apa Ini:** Menunjukkan apa yang sedang ditunggu sesi aktif (`Lock` = antre kunci tabel/baris, `IO` = menunggu baca/tulis disk, `Client` = menunggu aplikasi PHP membaca hasil). **Tindakan:** Jika banyak `Lock`, buka sub-panel **Blocking Lock Tree**. |
| 20 | **Tab Koneksi: Blocking Lock Tree** | Tier 2 (Popover) | Pohon Sesi Pemblokir (`pg_blocking_pids`) | **Apa Ini:** Memvisualisasikan sesi induk (*Root Blocker*) yang menahan kunci (`ExclusiveLock` / `AccessExclusiveLock`) sehingga transaksi lain terpaksa antre. **Tindakan:** Selesaikan/batalkan *Root Blocker* paling atas, bukan korban yang menunggu di bawahnya. |
| 21 | **Tab Koneksi: Tombol Cancel vs Terminate** | Tier 1 (Tooltip) | Perbedaan Cancel vs Terminate PID | **Cancel (`pg_cancel_backend`):** Hanya membatalkan query aktif secara halus (koneksi tetap hidup). **Terminate (`pg_terminate_backend`):** Memutus paksa koneksi & melakukan rollback transaksi. |
| 22 | **Tab Index: `Unused Index (idx_scan = 0)`** | Tier 2 (Popover) | Index Belum Pernah Dipakai Scan | **Apa Ini:** Index yang belum mencatat `idx_scan` sejak statistik terakhir di-reset. **Peringatan Penting:** JANGAN menghapus Primary Key, Unique Constraint, atau index pada server lokal/dev yang baru restart! Hanya pertimbangkan `DROP INDEX CONCURRENTLY` setelah pengamatan produksi `>= 30 hari`. |
| 23 | **Tab Index: `Invalid Index`** | Tier 2 (Popover) | Index Rusak (`indisvalid = false`) | **Apa Ini:** Biasanya terjadi jika pembuatan `CREATE INDEX CONCURRENTLY` sebelumnya gagal di tengah jalan. **Dampak:** Index tidak dipakai planner tetapi tetap memperlambat setiap `INSERT`/`UPDATE` dan memakan disk! **Tindakan:** Perbaiki dengan `REINDEX` atau salin perintah `DROP INDEX CONCURRENTLY`. |
| 24 | **Tab Index: `Duplicate / Redundant`** | Tier 2 (Popover) | Index Tumpang Tindih | **Apa Ini:** Index pada kolom awal yang sudah dicakup index komposit lain dengan metode akses sama (contoh `(kecamatan_id)` tumpang tindih dengan `(kecamatan_id, kelurahan_id)`). **Dampak:** Overhead penulisan ganda saat insert/update. |
| 25 | **Tab Index: `idx_tup_read` vs `idx_tup_fetch`** | Tier 1 (Tooltip) | Efektivitas Seleksi Index | `read` = entri index terpindai; `fetch` = baris tabel hidup yang diambil ke memori. Selisih sangat besar menandakan index kurang selektif. |
| 26 | **Tab Queries: `pg_stat_statements`** | Tier 2 (Popover) | Telemetri Query Agregat Bawaan PG | **Apa Ini:** Ekstensi resmi PostgreSQL yang merekam statistik eksekusi setiap pola query unik langsung di engine database. **Catatan:** Membutuhkan `shared_preload_libraries = 'pg_stat_statements'` di `postgresql.conf`. Jika belum aktif, SIDAK otomatis memakai **Layer-3 Slow Query Collector**. |
| 27 | **Tab Queries: Node `Seq Scan` vs `Index Scan` di EXPLAIN** | Tier 2 (Popover) | Pembacaan Rencana Eksekusi Query | **`Index Scan / Index Only Scan` (Hijau):** Query langsung melompat ke baris target lewat index. **`Seq Scan` (Kuning/Merah):** Query membaca seluruh tabel berurutan. Jika cost `%` tinggi pada tabel besar, tambahkan index pada kolom klausa `WHERE`/`JOIN`. |
| 28 | **Tab Queries: Mode `EXPLAIN` Aman** | Tier 1 (Tooltip) | Sandbox Read-Only 5 Detik | Menjalankan `EXPLAIN` murni di dalam transaksi `READ ONLY` berbatas waktu `5.000 ms` lalu `ROLLBACK`; hanya mengizinkan 1 query `SELECT`/`WITH`. |
| 29 | **Tab MV: Mode `CONCURRENTLY`** | Tier 2 (Popover) | Refresh Tanpa Mengunci Pembaca (`SELECT`) | **Apa Ini:** Memperbarui isi Materialized View sementara pengguna dashboard/peta tetap bisa membaca data lama tanpa error/loading macet. **Syarat:** MV wajib memiliki minimal 1 `UNIQUE INDEX` valid. Tanpa unique index, refresh mengunci akses baca sementara. |
| 30 | **Tab Config: `shared_buffers` & `work_mem`** | Tier 2 (Popover) | Tuning Memori PostgreSQL | **`shared_buffers`** (ideal ~25% RAM server) adalah cache utama RAM PostgreSQL. **`work_mem`** (default 4 MB) adalah jatah memori per operasi Sort/Hash per query; terlalu kecil memicu `temp_files` ke disk, terlalu besar berisiko OOM bila koneksi banyak. |
| 31 | **Tab Config: `track_io_timing`** | Tier 1 (Tooltip) | Pelacakan Latensi Disk I/O | Jika `on`, PostgreSQL mengukur waktu baca/tulis blok disk secara presisi (overhead sangat rendah di OS modern, sangat membantu analisis slow query). |
| 32 | **Header: `Smart Auto-Refresh`** | Tier 1 (Tooltip) | Kontrol Polling Real-Time | Mengatur interval pembaruan metrik otomatis; otomatis terjeda saat Anda membuka modal/popover atau berpindah tab browser agar tidak mengganggu inspeksi. |

---

## 9. Backend Architecture, Services, Jobs & Scheduled Commands

### 9.1 Dekomposisi Service (`app/Services/System/Database/`)
Alih-alih menumpuk seluruh logika ke dalam satu class raksasa `DatabaseMonitorService`, arsitektur dibagi menjadi 1 facade + 7 service spesialis yang *testable* dan *single-responsibility*:

| Service Class | Tanggung Jawab Utama |
|---|---|
| `DatabaseMonitorService` | Orchestrator koneksi (validasi whitelist `config('database.connections')` driver `pgsql`), kalkulator **Health Score (0–100)**, short-lived cache `10s–15s`, dan generator laporan ekspor diagnostik. |
| `DatabaseTelemetryService` | Query version-aware (`server_version_num`) untuk overview DB (`current_database()`), `pg_stat_database`, `pg_stat_checkpointer` (PG 17+) / `pg_stat_bgwriter` (PG <=16), `age(datfrozenxid)`, daftar DB cluster, serta pembacaan/penyimpanan `db_monitor_snapshots`. |
| `DatabaseTableInspectorService` | Query `pg_stat_user_tables` + breakdown Heap/Index/TOAST + detektor kolom PostGIS, detail kolom (`information_schema.columns`), constraint/FK, index tabel, dan whitelist identifier validation sebelum DDL maintenance. |
| `DatabaseConnectionLockService` | Query `pg_stat_activity`, masking PII pada teks query, konstruksi pohon lock (`pg_locks` + `pg_blocking_pids`), dan eksekusi aman `pg_cancel_backend` / `pg_terminate_backend` dengan proteksi self-PID & system backend. |
| `DatabaseIndexAdvisorService` | Analisis `pg_stat_user_indexes` + `pg_index`, identifikasi `invalid`, `unused` (non-PK/Unique), `duplicate` (leading-column prefix analyzer), missing-index candidates, serta generasi skrip `DROP/CREATE INDEX CONCURRENTLY`. |
| `DatabaseSlowQueryService` | 3-Layer aggregator (Live `pg_stat_activity`, detektor `pg_stat_statements`, & `db_slow_query_logs`), normalizer + PII sanitizer, serta **Safe Read-Only `EXPLAIN` Sandbox Validator & JSON Plan Tree Parser**. |
| `DatabaseMatviewService` | Query `pg_matviews` + `pg_class` + `pg_index` (unique index detector) + `mv_meta`, single refresh (`CONCURRENTLY` aware), invalidasi cache summary terkait, dan update `mv_meta.last_refresh`. |
| `DatabaseConfigAdvisorService` | Pembaca `pg_settings`, Rule Engine penasihat parameter tuning, matriks `pg_extension` + `pg_available_extensions`, serta informasi server & role permissions. |

### 9.2 Scheduler Task V.1.0 Background Jobs (`app/Jobs/Tracked/`)
Sesuai standar mutlak SIDAK (`bulk-action-scheduler-task-standard.md`), setiap operasi pemeliharaan massal wajib berjalan asinkron:
1. **`App\Jobs\Tracked\DatabaseMaintenanceBulkJob extends TrackedJob`**
   - Parameter: `string $connectionName`, `string $action` (`vacuum`, `vacuum_analyze`, `analyze`, `reindex_concurrently`), `array $targets` (`[['schema' => 'public', 'name' => '...'], ...]`), `bool $allNeedingVacuum`, `int $actorId`, `string $token`, `array $meta`.
   - Siklus hidup: `progressInit()` → log `ScheduledTaskLog` (`status: 'pending'`) → validasi tiap target ke katalog `pg_stat_user_tables` / `pg_indexes` → eksekusi sekuensial satu per satu dengan update `progressTick()` → `progressDone()` / `progressFail()` → log `ScheduledTaskLog` (`status: 'success'/'failed'`, `duration`, `output`) & `UserActivityLogger`.
2. **`App\Jobs\Tracked\RefreshAllMaterializedViewsJob extends TrackedJob`**
   - Menjalankan refresh seluruh MV di `pg_matviews` secara berurutan (memilih `CONCURRENTLY` bila memenuhi syarat), memperbarui `mv_meta.last_refresh`, membersihkan cache terkait, mencatat `ScheduledTaskLog` + `UserActivityLogger`, dan mengirim progres ke `<x-custom.job-progress-overlay />`.

### 9.3 Artisan Console Commands, Alerting Proaktif & Penjadwalan (`routes/console.php`)
1. `php artisan db:monitor-snapshot {--connection=pgsql} {--no-alerts}`:
   - Dijadwalkan **`hourly()`** di `routes/console.php`.
   - Mengambil metrik point-in-time dan menyimpannya ke `db_monitor_snapshots`, sekaligus menghapus snapshot di atas retensi hari (default `90` hari) dan menulis ringkasan ke `ScheduledTaskLog`.
   - Menjalankan `DatabaseAlertDispatcherService`: jika terdeteksi pelanggaran `CRITICAL` (koneksi `>= 90%`, cache hit `< 95%`, deadlock `> 0`, health score `< 50`, atau MV stale), mengirimkan notifikasi In-App ke seluruh `SUPER-ADMIN` melalui `NotificationOrchestrator::dispatchTransactional()` dengan **anti-spam cache cooldown 4 jam** per `(connection, alert_key)`.
2. `php artisan db:prune-slow-queries {--days=14}`:
   - Dijadwalkan **`dailyAt('02:30')`** di `routes/console.php` untuk menjaga tabel `db_slow_query_logs` tetap ramping dan cepat.

### 9.4 Dekomposisi Komponen Livewire (`app/Livewire/System/`)
- **Parent Shell:** `App\Livewire\System\DatabaseMonitor` (Executive Header, Health Score Hero, 6 KPI Cards, 8 Scrollable Tabs, Smart Polling, Glossary Drawer trigger, Connection Switcher, Diagnostic Export).
- **8 Child Components (Lazy-Rendered Berdasarkan `$activeTab`):**
  - `App\Livewire\System\Database\TabOverviewHealth`
  - `App\Livewire\System\Database\TableDatabaseStatistics` (upgrade komponen existing)
  - `App\Livewire\System\Database\TabConnectionsLocks`
  - `App\Livewire\System\Database\TabIndexesOptimization`
  - `App\Livewire\System\Database\TabSlowQueries`
  - `App\Livewire\System\Database\TabMaterializedViews`
  - `App\Livewire\System\Database\TabConfigExtensions`
  - `App\Livewire\System\Database\TabMaintenanceHistory`

---

## 10. Database Schema & Migration Design

Hanya **2 tabel baru** yang diperlukan; seluruh preferensi ambang batas & konfigurasi disimpan di tabel `web_settings` yang sudah ada via `App\Models\WebSettings` (`DatabaseSettingsRepository`).

### 10.1 Tabel `db_monitor_snapshots`
Menyimpan riwayat metrik berkala untuk grafik **Tren Pertumbuhan DB, Koneksi, & Cache Hit Ratio** pada Tab 1 (`overview`).

| Kolom | Tipe Data PostgreSQL | Keterangan & Index |
|---|---|---|
| `id` | `bigserial PRIMARY KEY` | Primary key |
| `connection_name` | `varchar(64) NOT NULL` | Nama koneksi di `config('database.connections')` |
| `database_name` | `varchar(128) NOT NULL` | Nama aktual dari `current_database()` |
| `db_size_bytes` | `bigint NOT NULL DEFAULT 0` | Total ukuran database (`pg_database_size`) |
| `tables_size_bytes` | `bigint NOT NULL DEFAULT 0` | Agregat ukuran heap tabel user |
| `indexes_size_bytes` | `bigint NOT NULL DEFAULT 0` | Agregat ukuran index tabel user |
| `active_connections` | `integer NOT NULL DEFAULT 0` | Jumlah koneksi berstatus `active` |
| `idle_connections` | `integer NOT NULL DEFAULT 0` | Jumlah koneksi berstatus `idle` |
| `idle_in_tx_connections` | `integer NOT NULL DEFAULT 0` | Jumlah koneksi `idle in transaction*` |
| `max_connections` | `integer NOT NULL DEFAULT 100` | Nilai `SHOW max_connections` |
| `cache_hit_ratio` | `numeric(5,2) NOT NULL DEFAULT 0` | Persentase buffer heap hit |
| `index_cache_hit_ratio` | `numeric(5,2) NOT NULL DEFAULT 0` | Persentase index block hit (`pg_statio_user_indexes`) |
| `total_tables` | `integer NOT NULL DEFAULT 0` | Jumlah tabel di `pg_stat_user_tables` |
| `total_live_tuples` | `bigint NOT NULL DEFAULT 0` | Sum `n_live_tup` |
| `total_dead_tuples` | `bigint NOT NULL DEFAULT 0` | Sum `n_dead_tup` |
| `tables_needing_vacuum` | `integer NOT NULL DEFAULT 0` | Count tabel dengan dead tuples > ambang |
| `temp_bytes` | `bigint NOT NULL DEFAULT 0` | Nilai kumulatif `temp_bytes` pada saat snapshot |
| `deadlocks` | `bigint NOT NULL DEFAULT 0` | Nilai kumulatif `deadlocks` |
| `health_score` | `smallint NOT NULL DEFAULT 100` | Skor komposit `0–100` |
| `top_tables_json` | `jsonb NULL` | Top 10 tabel terbesar pada titik waktu snapshot |
| `captured_at` | `timestamp NOT NULL` | Waktu pengambilan snapshot (indexed) |
| `created_at` | `timestamp NULL` | Timestamp pembuatan record |

**Indexes:** `INDEX idx_db_snap_conn_captured (connection_name, captured_at)` dan `INDEX idx_db_snap_captured (captured_at)`.

### 10.2 Tabel `db_slow_query_logs`
Menyimpan log query lambat aplikasi Laravel (Lapisan 3) tanpa ketergantungan mutlak pada ekstensi eksternal.

| Kolom | Tipe Data PostgreSQL | Keterangan & Index |
|---|---|---|
| `id` | `bigserial PRIMARY KEY` | Primary key |
| `connection_name` | `varchar(64) NOT NULL` | Koneksi target |
| `query_hash` | `char(64) NOT NULL` | SHA-256 dari `sql_normalized` untuk pengelompokan pola |
| `sql_normalized` | `text NOT NULL` | Pola SQL dengan placeholder `?` |
| `sql_sample_sanitized` | `text NOT NULL` | Sampel SQL dengan nilai sensitif/PII disensor |
| `execution_time_ms` | `numeric(10,2) NOT NULL` | Durasi eksekusi dalam milidetik |
| `route_name` | `varchar(160) NULL` | Nama route Laravel (atau `console:command`) |
| `request_path` | `varchar(255) NULL` | Path URL tanpa query string sensitif |
| `caller_hint` | `varchar(255) NULL` | File & baris aplikasi pemanggil (non-vendor) |
| `actor_role` | `varchar(64) NULL` | Role umum pemanggil (tanpa menyimpan PII user) |
| `occurred_at` | `timestamp NOT NULL` | Waktu kejadian (indexed) |
| `created_at` | `timestamp NULL` | Timestamp insert |

**Indexes:** `INDEX idx_db_slow_conn_time (connection_name, occurred_at)`, `INDEX idx_db_slow_hash_time (query_hash, occurred_at)`, dan `INDEX idx_db_slow_exec_ms (execution_time_ms DESC)`.

### 10.3 Kunci Konfigurasi di `web_settings` (`App\Models\WebSettings`)
Disimpan melalui `DatabaseSettingsRepository` (`WebSettings::get/bool/set` dengan prefix `db_monitor.*`):
- `db_monitor.dead_tuples_warning` (`100`) & `db_monitor.dead_tuples_bloat_pct` (`20`)
- `db_monitor.cache_hit_warning` (`99`) & `db_monitor.cache_hit_critical` (`95`)
- `db_monitor.conn_warning_pct` (`75`) & `db_monitor.conn_critical_pct` (`90`)
- `db_monitor.slow_query_enabled` (`true`), `db_monitor.slow_query_threshold_ms` (`100`), & `db_monitor.slow_query_retention_days` (`14`)
- `db_monitor.snapshot_retention_days` (`90`) & `db_monitor.mv_stale_hours` (`24`)
- `db_monitor.critical_alerts_enabled` (`true`)

---

## 11. PostgreSQL 14–18 Version-Safe SQL Query Blueprints

Seluruh query di service layer wajib terparameterisasi dan kompatibel lintas versi PostgreSQL 14 hingga 18.1:

### 11.1 Database Size & Heap/Index Breakdown (`current_database()`)
```sql
SELECT
    current_database() AS database_name,
    pg_database_size(current_database()) AS total_bytes,
    COALESCE(SUM(pg_relation_size(relid)), 0) AS heap_bytes,
    COALESCE(SUM(pg_indexes_size(relid)), 0) AS index_bytes,
    COALESCE(SUM(pg_total_relation_size(relid) - pg_relation_size(relid) - pg_indexes_size(relid)), 0) AS toast_bytes,
    COUNT(*) AS total_tables
FROM pg_stat_user_tables;
```

### 11.2 Enhanced Table Statistics & Scan Efficiency
```sql
SELECT
    s.relid,
    s.schemaname,
    s.relname,
    s.n_live_tup,
    s.n_dead_tup,
    ROUND((s.n_dead_tup::numeric / GREATEST(s.n_live_tup + s.n_dead_tup, 1)) * 100, 2) AS dead_ratio_pct,
    s.seq_scan,
    s.idx_scan,
    CASE WHEN (s.seq_scan + s.idx_scan) = 0 THEN 0
         ELSE ROUND((s.idx_scan::numeric / (s.seq_scan + s.idx_scan)) * 100, 1)
    END AS idx_scan_pct,
    s.n_tup_ins,
    s.n_tup_upd,
    s.n_tup_del,
    s.n_tup_hot_upd,
    s.last_vacuum,
    s.last_autovacuum,
    s.last_analyze,
    s.last_autoanalyze,
    pg_total_relation_size(s.relid) AS total_size_bytes,
    pg_relation_size(s.relid) AS heap_size_bytes,
    pg_indexes_size(s.relid) AS index_size_bytes,
    GREATEST(pg_total_relation_size(s.relid) - pg_relation_size(s.relid) - pg_indexes_size(s.relid), 0) AS toast_size_bytes,
    pg_size_pretty(pg_total_relation_size(s.relid)) AS total_size_human,
    EXISTS (
        SELECT 1 FROM geometry_columns gc
        WHERE gc.f_table_schema = s.schemaname AND gc.f_table_name = s.relname
    ) AS has_postgis_geom
FROM pg_stat_user_tables s;
```

### 11.3 Blocking Lock Tree (`pg_locks` + `pg_blocking_pids`)
```sql
SELECT
    a.pid,
    a.usename,
    a.application_name,
    a.state,
    a.wait_event_type,
    a.wait_event,
    EXTRACT(EPOCH FROM (clock_timestamp() - a.query_start))::numeric(10,2) AS duration_sec,
    pg_blocking_pids(a.pid) AS blocking_pids,
    LEFT(a.query, 500) AS query_snippet,
    l.locktype,
    l.mode AS lock_mode,
    l.granted,
    c.relname AS locked_relation
FROM pg_stat_activity a
LEFT JOIN pg_locks l ON l.pid = a.pid AND NOT l.granted
LEFT JOIN pg_class c ON c.oid = l.relation
WHERE a.datname = current_database()
  AND a.backend_type = 'client backend'
  AND (CARDINALITY(pg_blocking_pids(a.pid)) > 0
       OR a.pid = ANY (SELECT UNNEST(pg_blocking_pids(sa.pid)) FROM pg_stat_activity sa WHERE sa.datname = current_database()))
ORDER BY duration_sec DESC NULLS LAST;
```

### 11.4 Index Efficiency, Unused & Invalid Detection
```sql
SELECT
    ui.schemaname,
    ui.relname AS table_name,
    ui.indexrelname AS index_name,
    am.amname AS access_method,
    ix.indisprimary AS is_primary,
    ix.indisunique AS is_unique,
    ix.indisvalid AS is_valid,
    ix.indpred IS NOT NULL AS is_partial,
    ui.idx_scan,
    ui.idx_tup_read,
    ui.idx_tup_fetch,
    pg_relation_size(ui.indexrelid) AS index_size_bytes,
    pg_size_pretty(pg_relation_size(ui.indexrelid)) AS index_size_human,
    pg_get_indexdef(ui.indexrelid) AS index_definition
FROM pg_stat_user_indexes ui
JOIN pg_index ix ON ix.indexrelid = ui.indexrelid
JOIN pg_class ic ON ic.oid = ui.indexrelid
JOIN pg_am am ON am.oid = ic.relam;
```

### 11.5 Materialized Views + `CONCURRENTLY` Eligibility + `mv_meta`
```sql
SELECT
    mv.schemaname,
    mv.matviewname,
    mv.ispopulated,
    pg_total_relation_size(c.oid) AS total_size_bytes,
    pg_size_pretty(pg_total_relation_size(c.oid)) AS total_size_human,
    pg_size_pretty(pg_indexes_size(c.oid)) AS index_size_human,
    c.reltuples::bigint AS estimated_rows,
    EXISTS (
        SELECT 1
        FROM pg_index i
        WHERE i.indrelid = c.oid
          AND i.indisunique = true
          AND i.indisvalid = true
          AND i.indpred IS NULL
    ) AS supports_concurrently,
    pg_get_viewdef(c.oid, true) AS sql_definition,
    mm.last_refresh
FROM pg_matviews mv
JOIN pg_namespace n ON n.nspname = mv.schemaname
JOIN pg_class c ON c.relnamespace = n.oid AND c.relname = mv.matviewname AND c.relkind = 'm'
LEFT JOIN mv_meta mm ON mm.mv_name = mv.matviewname
ORDER BY mv.schemaname, mv.matviewname;
```

### 11.6 Version-Aware Checkpointer & XID Wraparound Query
- Jika `server_version_num >= 170000` (PostgreSQL 17 & **18.1**): query `pg_stat_checkpointer` (`num_timed`, `num_requested`, `num_done`, `write_time`, `sync_time`, `buffers_written`) **dan** `pg_stat_bgwriter` (`buffers_clean`, `maxwritten_clean`, `buffers_alloc`).
- Jika `server_version_num < 170000` (PG 14–16): query kolom checkpoint langsung dari `pg_stat_bgwriter` (`checkpoints_timed`, `checkpoints_req`, `checkpoint_write_time`, `checkpoint_sync_time`, `buffers_checkpoint`, `buffers_clean`, `buffers_alloc`).
- **XID Wraparound:**
```sql
SELECT
    datname,
    age(datfrozenxid) AS xid_age,
    ROUND((age(datfrozenxid)::numeric / 2000000000) * 100, 2) AS wraparound_pct,
    pg_database_size(datname) AS size_bytes,
    pg_size_pretty(pg_database_size(datname)) AS size_human
FROM pg_database
WHERE datistemplate = false
ORDER BY xid_age DESC;
```

### 11.7 Safe Read-Only `EXPLAIN` Wrapper
```php
DB::connection($conn)->transaction(function ($db) use ($validatedSingleSelectSql) {
    $db->statement('SET TRANSACTION READ ONLY');
    $db->statement("SET LOCAL statement_timeout = '5000ms'");
    return $db->select('EXPLAIN (FORMAT JSON, VERBOSE, COSTS) ' . $validatedSingleSelectSql);
});
```

---

## 12. Security, Privacy, Safety & Audit Compliance

1. **Pertahanan Berlapis (Defense-in-Depth Authorization):**
   - Route `/system/database-monitor` dan `/system/database` di `routes/web.php` WAJIB dibungkus `->middleware('role.superadmin')`.
   - `DatabaseMonitor::mount()` dan seluruh child Livewire components (`TableDatabaseStatistics`, `TabConnectionsLocks`, dll.) WAJIB memanggil `$this->authorize('viewAny', DatabaseMonitorPolicy::class)` di `mount()` serta `$this->authorize('manage', DatabaseMonitorPolicy::class)` di **setiap method mutasi**.
2. **Zero SQL Injection via Katalog Whitelist:**
   - Sebelum mengeksekusi `VACUUM`, `ANALYZE`, `REINDEX INDEX`, atau `REFRESH MATERIALIZED VIEW`, service wajib memverifikasi kecocokan persis `(schema, object_name)` terhadap katalog `pg_stat_user_tables` / `pg_indexes` / `pg_matviews`, lalu meng-quote identifier dengan `'"' . str_replace('"', '""', $id) . '"'`.
3. **Session Control Guardrails (`pg_cancel_backend` / `pg_terminate_backend`):**
   - Wajib memeriksa `pid !== pg_backend_pid()` agar admin tidak memutus koneksinya sendiri.
   - Wajib menolak PID dengan `backend_type != 'client backend'` (melindungi `autovacuum launcher`, `checkpointer`, `walwriter`, `bgwriter`).
   - Wajib meminta **input alasan operasional** pada SweetAlert dialog sebelum `pg_terminate_backend` dieksekusi.
4. **Sandbox Ketat Safe `EXPLAIN`:**
   - Validasi AST/Regex menolak multi-statement (`;`), komentar SQL tersembunyi yang menyelipkan statement kedua, dan melarang keras segala kata kunci non-baca (`INSERT`, `UPDATE`, `DELETE`, `DROP`, `ALTER`, `TRUNCATE`, `CREATE`, `VACUUM`, `GRANT`, `REVOKE`, `COPY`, `DO`, `CALL`, `SET`, `pg_sleep`, `pg_terminate_backend`).
   - Wajib berjalan dalam transaksi `READ ONLY` dengan `statement_timeout = 5000ms`.
5. **PII Sanitization & Credential Protection:**
   - Semua cuplikan query yang ditampilkan di Tab Koneksi, disimpan ke `db_slow_query_logs`, atau diekspor ke Laporan Diagnostik WAJIB melewati `DatabasePiiSanitizer` untuk menyensor angka 16-digit (NIK/KK), alamat email, literal password/token, dan koordinat/telepon sensitif.
   - Tidak ada kredensial database (`DB_PASSWORD`, `DB_STAGING_PASSWORD`) yang pernah dikirim ke properti Livewire publik atau tampilan Blade.
   - Pengujian otomatis wajib menggunakan `DatabaseTransactions` dan dummy factory (`User::factory()->create()`) serta **dilarang keras** mengubah atau mereset password akun yang ada di database.
6. **Audit Trail Terintegrasi (`UserActivityLogger` + `ScheduledTaskLog`):**
   - Setiap aksi Tier 1 & Tier 2 memanggil `UserActivityLogger::log('DATABASE_MONITOR', 'INFRASTRUCTURE', $action, $description, null, $status, $riskLevel, $metadata)`.
   - Setiap eksekusi job latar belakang (`DatabaseMaintenanceBulkJob`, `RefreshAllMaterializedViewsJob`) dan cron `db:monitor-snapshot` wajib mencatat status `pending`, `success`, `failed`, dan `duration` pada tabel `scheduled_task_logs`.

---

## 13. UI/UX Design System, Dual-Theme Dark/Light & Mobile-First Standards

Seluruh implementasi antarmuka **WAJIB** mematuhi aturan baku `.agents/rules/`:

1. **Pemisahan Kode Frontend (Zero Inline Bloat):**
   - Styling khusus ditempatkan di `resources/css/components/database-monitor.css` (diimpor ke `resources/css/app.css`).
   - Logika JavaScript (Smart Polling + Visibility API, Tooltip/Popover lifecycle morph-safe, Glossary Drawer search, ApexCharts Dark/Light sync, Clipboard copy) ditempatkan di ES Module `resources/js/modules/system/database-monitor.js` dan diekspos melalui `resources/js/app.js`.
2. **Dual-Theme (5 Quad-Ancestor Dark Mode Selectors):**
   - Dilarang menulis `bg-white`, `bg-light`, atau inline `style="background: #ffffff"` / gradient pastel di Blade.
   - Setiap kelas kustom wajib menyertakan 5 selector sekaligus: `.dark-mode`, `[data-theme="dark"]`, `[data-bs-theme="dark"]`, `html.dark-mode`, `body.dark-mode`.
   - **Matriks Token Warna Database Monitor:**

| Elemen UI | Light Mode Token | Dark Mode Token (Quad-Ancestor) |
|---|---|---|
| **Health Score Hero & Cards** | `#ffffff` -> `#f8fafc` (border `#e2e8f0`) | `#151f30` -> `#101826` (border `#23344e`) |
| **Alert & Advisory Panel** | `#f8fafc` / semantic soft tint | `#16202c` (border `#243548`) |
| **Diagnostic Popover Surface** | `#ffffff` (border `#cbd5e1`, text `#1e293b`) | `#182230` (border `#2b3d52`, text `#e2e8f0`) |
| **SQL Code Viewer & EXPLAIN Box** | `#f8fafc` (border `#e2e8f0`, code `#0f172a`) | `#0f172a` (border `#23344e`, code `#e2e8f0`) |
| **Search Input & Select2 Wrap** | `#ffffff` (border `#cbd5e1`) | `#182230` (border `#2b3d52`, text `#e2e8f0`) |
| **Teks Utama `.text-dark`** | `#0f172a` / `#1e293b` | `#f1f5f9` / `#ffffff` |
| **Teks Muted / Subjudul** | `#64748b` | `#94a3b8` / `#b6c6e3` |

3. **Komponen Reusable Baku SIDAK:**
   - Header: `<x-custom.table.executive-header>`
   - KPI Deck: `<x-custom.cards.metric-card>` (diperluas opsional slot/prop `tooltip`)
   - Navigasi Tab: `<x-custom.tabs.scrollable-nav variant="flanked">`
   - Status Badges: `<x-custom.badge.live-status>` (zero floating `.dot`)
   - Table Toolbar & Filter: `<x-custom.table.toolbar>` & `<x-custom.table.filter-panel>`
   - Empty State & Pagination: `<x-custom.table.empty-state>` & `<x-custom.table.pagination :paginator="$records" />`
   - Progress Overlay: `<x-custom.job-progress-overlay />`
4. **Select2 with Search Standard:**
   - **SEMUA** elemen `<select>` (Connection switcher, Interval selector, filter schema/vacuum/state/index/category/timeframe, maupun dropdown di dalam modal) WAJIB menggunakan **Select2** dengan `data-search="on"`, `minimumResultsForSearch: 0`, `width: '100%'`, `<div wire:ignore wire:key="...">`, dan `dropdownParent` saat berada di dalam Bootstrap Modal.
5. **Livewire Loading States & Anti-Premature Loading:**
   - Setiap tombol aksi Livewire wajib menyertakan `wire:loading`, `wire:loading.remove`, `wire:loading.attr="disabled"`, atribut `wire:target="<methodName>"` yang spesifik, `style="display: none;"` pada elemen `wire:loading`, serta **dilarang keras** memasang kelas `.d-flex`, `.d-inline-flex`, atau `.d-block` langsung pada elemen `wire:loading`.
6. **Mobile-First Responsive Matrix (`>= 360px`):**
   - KPI grid `col-6 col-md-4 col-xl-2` (2 kolom rapi di mobile).
   - Hit area tombol dan ikon `(?)` minimal `44x44px` di viewport sentuh.
   - Navigasi tab anti-wrapping (`flex-nowrap`) dengan tombol scroll Prev (`<`) / Next (`>`).
   - Tabel berbungkus `.table-responsive` dengan hint scroll horizontal halus; Modal menggunakan `.modal-fullscreen-sm-down` pada ponsel.

---

## 14. Performance, Polling & Resource Efficiency Strategy

1. **Lazy Tab Rendering:** Hanya komponen Livewire anak untuk `$activeTab` yang sedang aktif yang di-mount dan dieksekusi query-nya (`@if ($activeTab === 'tables') ... @elseif ...`), mencegah query ke `pg_stat_user_indexes`, `pg_locks`, dan `pg_settings` berjalan sekaligus saat halaman baru dibuka.
2. **Short-Lived Per-Connection Cache (`10s`):** Agregasi mahal pada Header/KPI/Overview di-cache `10 detik` per koneksi (`db_monitor:overview:{conn}`) dan dibypass secara eksplisit saat admin menekan tombol `"Refresh Sekarang"`.
3. **Smart Polling Controller:** Default `30 detik`, otomatis *pause* ketika tab browser tidak terlihat (`document.visibilityState === 'hidden'`) atau saat modal/popover/EXPLAIN sedang aktif — mencegah beban polling sia-sia dan mencegah form/popover tertutup tiba-tiba.
4. **Circuit Breaker pada Layer-3 Slow Query Collector (`DB::listen`):**
   - Melewatkan (*skip*) query yang berasal dari atau menyentuh tabel internal monitoring (`db_slow_query_logs`, `db_monitor_snapshots`, `sessions`, `cache`, `jobs`, `telescope_*`, `scheduled_task_logs`) untuk menjamin **0% risiko infinite logging loop**.
   - Membatasi laju penulisan (`RateLimiter`: maksimal `50` log slow query per menit) dan memotong SQL maksimal `4.000 karakter` agar tidak membebani performa request web utama.
5. **Zero Heavy Synchronous Bulk Loops:** Semua aksi `Bulk VACUUM`, `Bulk ANALYZE`, `REINDEX CONCURRENTLY`, dan `Refresh All MVs` didelegasikan ke queue `bulk` melalui `TrackedJob`.

---

## 15. Mermaid Architecture, Data Flow & Sequence Diagrams

### 15.1 Arsitektur Sistem Database Monitor v2.0

```mermaid
flowchart TD
    Admin["SUPER-ADMIN Browser (Light/Dark + Mobile)"] -->|"HTTPS + middleware role.superadmin"| ParentLW["DatabaseMonitor Livewire Shell (8 Tabs + Health Score + Smart Poll)"]
    ParentLW -->|"Alpine + Bootstrap 5 Lifecycle"| TooltipSys["3-Tier Tooltip, Popover & Glossary Drawer"]
    ParentLW -->|"Lazy Render Active Tab"| ChildLW["8 Child Livewire Modules (Overview, Tables, Connections, Indexes, Queries, MV, Config, History)"]
    ChildLW -->|"Policy Authorize + Short Cache 10s"| Services["Modular DB Services (Telemetry, Table, ConnectionLock, Index, SlowQuery, MV, Config)"]
    Services -->|"Version-Aware Catalog Queries"| PG18["PostgreSQL 18.1 + PostGIS 3.6.1 (pg_stat_*, pg_locks, pg_matviews, pg_settings)"]
    Services -->|"Read & Write Telemetry"| LocalTables["SIDAK Tables (db_monitor_snapshots, db_slow_query_logs, mv_meta, web_settings)"]
    ChildLW -->|"Dispatch Bulk / Heavy Tasks"| QueueJob["Scheduler Task V.1.0 (DatabaseMaintenanceBulkJob & RefreshAllMaterializedViewsJob)"]
    QueueJob -->|"Progress Events"| Overlay["Job Progress Overlay Component"]
    QueueJob -->|"Audit Record"| AuditTables["Audit Tables (scheduled_task_logs & user_activity_logs)"]
    Cron["Hourly Artisan Schedule (db:monitor-snapshot)"] -->|"Record Point-in-Time"| LocalTables
```

### 15.2 Alur Eksekusi Bulk Maintenance via Scheduler Task V.1.0

```mermaid
sequenceDiagram
    actor Admin as SUPER-ADMIN
    participant UI as TableDatabaseStatistics (Livewire + Blade)
    participant Policy as DatabaseMonitorPolicy
    participant Queue as DatabaseMaintenanceBulkJob (TrackedJob)
    participant PG as PostgreSQL 18 Catalog & Engine
    participant Audit as ScheduledTaskLog & UserActivityLogger

    Admin->>UI: Pilih tabel & klik Terapkan ("VACUUM ANALYZE")
    UI->>Admin: Tampilkan Konfirmasi SweetAlert2
    Admin->>UI: Konfirmasi Eksekusi
    UI->>Policy: authorize('manage')
    Policy-->>UI: Diizinkan (SUPER-ADMIN)
    UI->>Queue: startJob(DatabaseMaintenanceBulkJob, targets, action)
    UI-->>Admin: Reset seleksi & tampilkan Job Progress Overlay
    Queue->>Audit: Log status 'pending' ke scheduled_task_logs
    loop Untuk setiap tabel tervalidasi whitelist
        Queue->>PG: Validasi relname di pg_stat_user_tables
        Queue->>PG: Eksekusi VACUUM (ANALYZE) "schema"."table"
        Queue-->>UI: progressTick() via JobProgress cache
    end
    Queue->>Audit: Catat hasil akhir ke scheduled_task_logs & user_activity_logs
    Queue-->>UI: progressDone(ringkasan durasi & jumlah tabel)
    UI-->>Admin: Perbarui progress bar 100% & refresh tabel statistik
```

### 15.3 Alur Inspeksi Safe Read-Only `EXPLAIN` Plan

```mermaid
sequenceDiagram
    actor Admin as SUPER-ADMIN
    participant UI as TabSlowQueries + EXPLAIN Modal
    participant Validator as ExplainSafetyValidator
    participant PG as PostgreSQL Read-Only Transaction
    participant Parser as JsonPlanTreeParser

    Admin->>UI: Klik "Explain Plan" pada Slow Query / Paste Query SELECT
    UI->>Validator: Kirim SQL mentah + Authorize manage/viewAny
    Validator->>Validator: Cek 1 statement, tolak DML/DDL/mutasi/semicolon ganda
    alt Query Tidak Valid / Mengandung Mutasi
        Validator-->>UI: Tolak dengan pesan keamanan eksplisit
    else Query Valid (Single SELECT / WITH SELECT)
        Validator->>PG: BEGIN TRANSACTION READ ONLY + SET LOCAL statement_timeout = 5000ms
        PG->>PG: EXPLAIN (FORMAT JSON, VERBOSE, COSTS) sql_query
        PG-->>Validator: JSON Plan Output
        Validator->>PG: ROLLBACK
        Validator->>Parser: Analisis Node, % Cost, Seq Scan vs Index Scan
        Parser-->>UI: Render Visual Plan Tree + Tips Optimasi Bahasa Indonesia
    end
```

---

## 16. ASCII UI Wireframes

### 16.1 Tata Letak Utama Halaman Database Monitor (`/system/database-monitor`)

```text
+------------------------------------------------------------------------------------------------------+
| [DB Icon] DATABASE MONITOR  [PostgreSQL 18.1 · PostGIS 3.6.1]  [● Terhubung: db_sidak]               |
| Pemantauan kesehatan, koneksi, index, slow query, & MV real-time  | Up: 3 hari 14 jam                |
|                                                                                                      |
| Controls: [Select2: pgsql (Primary) v] [|| Auto: 30s v] [Refresh] [? Glosarium DBA] [Export v]       |
+------------------------------------------------------------------------------------------------------+
| +--------------------------------------------------------------------------------------------------+ |
| | █████████████████████ GARIS AKSEN GRADIEN (EXECUTIVE HEALTH HERO CARD) █████████████████████████ | |
| |  SKOR KESEHATAN DATABASE  [?]       |  Cache Hit   Koneksi   Tuples   Index   Locks/TX   MV      | |
| |     [ 92 / 100 ]   Grade A          |  [==99.1%]   [= 12%]   [=98%]   [=65%]  [=100%]   [=80%]   | |
| |  Advisory: 2 info tuning ditemukan  |  -> "work_mem 4 MB memicu temp_files — Cek Tab Config"     | |
| +--------------------------------------------------------------------------------------------------+ |
|                                                                                                      |
| +---------------+ +---------------+ +---------------+ +---------------+ +------------+ +-----------+ |
| | KAPASITAS [?] | | KONEKSI [?]   | | CACHE HIT [?] | | TUPLES [?]    | | TX/TEMP [?]| | ENTITAS[?]| |
| | 35,0 MB       | | 14 / 100      | | 90,54 %       | | 400 Dead      | | 99,9% Cmt  | | 161 Tabel | |
| | Heap/Idx/TOAST| | 2 aktif/12 idl| | Perlu Evaluasi| | 0 Perlu Vac   | | 2.753 Temp | | 5 MV·556Idx| |
| +---------------+ +---------------+ +---------------+ +---------------+ +------------+ +-----------+ |
|                                                                                                      |
| [<] [Ringkasan & Tren] [Tabel & Vacuum] [Koneksi & Lock] [Index] [Slow Query] [MV (5)] [Config] [>] |
+------------------------------------------------------------------------------------------------------+
|                                                                                                      |
|  WORKSPACE TAB AKTIF (Lazy Loaded, Select2 Search Filters, Reusable Table & ApexCharts)              |
|  ...                                                                                                 |
+------------------------------------------------------------------------------------------------------+
| [Scheduler Task V.1.0 Floating Progress Overlay — tampil otomatis saat ada Bulk Job berjalan]        |
+------------------------------------------------------------------------------------------------------+
```

### 16.2 Anatomi Rich Diagnostic Popover (Tier 2) & Visual `EXPLAIN` Modal

```text
+-------------------------------------------------------+
| [?] APA ITU DEAD TUPLES & RASIO BLOAT?            [X] |
+-------------------------------------------------------+
| Apa Ini:                                              |
| Baris lama sisa UPDATE/DELETE pada mekanisme MVCC     |
| PostgreSQL yang belum direclaim ke ruang bebas.       |
|                                                       |
| Ambang Ideal:                                         |
| < 5% dari total baris (atau < 100 baris).             |
|                                                       |
| Dampak Jika Bermasalah:                               |
| Ukuran file tabel membengkak dan sequential scan      |
| harus melompati halaman sampah sehingga melambat.     |
|                                                       |
| Rekomendasi Tindakan:                                 |
| Jalankan [VACUUM ANALYZE] atau aktifkan Bulk Task.    |
+-------------------------------------------------------+

Modal Visual EXPLAIN Plan (Tab 5):
+-----------------------------------------------------------------------------------+
| Visual EXPLAIN Plan Inspector (Read-Only Sandbox · Timeout 5.000 ms)          [X] |
+-----------------------------------------------------------------------------------+
| Tips Otomatis: [!] Node paling berat: Seq Scan pada `form_answers` (84% cost).    |
| Pertimbangkan index pada kolom filter kecamatan_id + status_verifikasi.          |
|                                                                                   |
| v Limit  (Cost: 12450.2 | 1.2% | Rows: 50)                                        |
|   v Hash Join  (Cost: 12300.0 | 14.8% | Rows: 8.331)                              |
|     +-- [INDEX SCAN] pk_persons (Cost: 420.0 | 3.4% | Rows: 8.331) [OPTIMAL]      |
|     +-- [SEQ SCAN]   form_answers (Cost: 10450.5 | 84.0% | Rows: 71.424) [BERAT]  |
|                      Filter: (status = 'verified')                                |
+-----------------------------------------------------------------------------------+
```

---

## 17. Acceptance Criteria (25 Verifiable Criteria)

| ID | Kategori | Kriteria Penerimaan yang Dapat Diuji (Verifiable) |
|---|---|---|
| **AC-01** | Security | Pengguna dengan role selain `SUPER-ADMIN` (misal `ADMIN` atau `USER`) ditolak mengakses route `/system/database-monitor` dan `/system/database` (`403` atau redirect aman oleh `role.superadmin`). |
| **AC-02** | Security | Pemanggilan aksi Livewire mutasi (`triggerVacuum`, `cancelConnection`, `terminateConnection`, `refreshMatview`, `bulkAction`) secara langsung oleh non-`SUPER-ADMIN` gagal dengan `AuthorizationException` via `DatabaseMonitorPolicy`. |
| **AC-03** | Security | `VACUUM`, `ANALYZE`, `REINDEX`, dan `REFRESH MATERIALIZED VIEW` menolak input nama tabel/schema/index yang tidak terdaftar pada katalog `pg_stat_*` / `pg_matviews` (anti-SQL injection). |
| **AC-04** | Security | Aksi `pg_cancel_backend` / `pg_terminate_backend` memblokir terminasi PID sesi sendiri (`pg_backend_pid()`) maupun backend sistem (`backend_type != 'client backend'`), serta mewajibkan alasan untuk terminasi. |
| **AC-05** | Overview | Halaman utama menampilkan **Database Health Score (0–100)**, **6 KPI Cards** dengan data `current_database()`, serta panel **Advisory** yang akurat sesuai kondisi database. |
| **AC-06** | Overview | Tab `overview` menampilkan 4 grafik ApexCharts dan membaca statistik checkpoint dari `pg_stat_checkpointer` pada PostgreSQL 17/18+ serta `pg_stat_bgwriter` pada PG <=16 tanpa error SQL. |
| **AC-07** | Overview | Perintah `php artisan db:monitor-snapshot` berhasil menyimpan 1 baris ke `db_monitor_snapshots` dan membersihkan data melebihi retensi hari. |
| **AC-08** | Tables | `TableDatabaseStatistics` mengimplementasikan `public function search(): Builder`, memuat daftar schema secara dinamis dari `pg_stat_user_tables` (tanpa `pg_catalog` palsu), dan menampilkan Heap/Index/TOAST serta rasio bloat %. |
| **AC-09** | Tables | Klik tombol **Inspeksi** membuka modal berisi daftar kolom, tipe data, index, dan statistik vacuum/scan tabel tersebut. |
| **AC-10** | Tables | Setiap tombol aksi tabel memiliki `wire:loading`, `wire:loading.attr="disabled"`, dan `wire:target` spesifik tanpa memicu premature loading di initial load. |
| **AC-11** | Tables | Aksi massal (`Bulk VACUUM`, `Bulk VACUUM ANALYZE`, `Bulk ANALYZE`, `Vacuum All Needing`) berjalan asinkron via `DatabaseMaintenanceBulkJob extends TrackedJob`, memunculkan `<x-custom.job-progress-overlay />`, dan tercatat di `scheduled_task_logs` + `user_activity_logs`. |
| **AC-12** | Connections | Tab `connections` menampilkan sesi `pg_stat_activity` terfilter dan pohon **Blocking Lock Tree** berbasis `pg_blocking_pids(pid)` tanpa membocorkan nilai PII mentah. |
| **AC-13** | Connections | Tombol `Cancel Query` dan `Terminate Session` menjalankan fungsi PG yang sesuai, mencatat `UserActivityLogger`, dan memperbarui daftar koneksi. |
| **AC-14** | Polling | Smart Auto-Refresh dapat diubah (`Off/10s/30s/60s/5m`), dijeda manual, dan otomatis terjeda ketika tab disembunyikan atau modal/popover terbuka. |
| **AC-15** | Indexes | Tab `indexes` mengelompokkan index `Invalid`, `Unused (idx_scan = 0)` dengan memisahkan PK/Unique, mendeteksi kandidat **Duplicate Index**, dan memberi peringatan edukatif agar tidak sembarangan menghapus index. |
| **AC-16** | Queries | Tab `queries` menampilkan live queries, mendeteksi ketersediaan `pg_stat_statements` secara otomatis (menampilkan panduan konfigurasi jika nonaktif tanpa error), dan menampilkan data dari `db_slow_query_logs`. |
| **AC-17** | Queries | Slow Query Collector tidak mencatat query milik sistem monitoring sendiri (zero infinite loop) dan menyensor NIK/email/token pada `sql_sample_sanitized`. |
| **AC-18** | Queries | Safe Read-Only `EXPLAIN` Modal menolak query `INSERT/UPDATE/DELETE/DROP/ALTER` atau multi-statement, serta merender visual pohon `EXPLAIN (FORMAT JSON)` untuk query `SELECT` yang valid. |
| **AC-19** | Matviews | Tab `matviews` menampilkan seluruh `pg_matviews` (`mv_dashboard_*`, `mv_map_blocks_viewport`, `mv_survey_wilayah`), status `supports_concurrently`, dan timestamp `mv_meta.last_refresh`. |
| **AC-20** | Config & History | Tab `config` menampilkan parameter `pg_settings` + Tuning Advisor + matriks ekstensi, sedangkan Tab `history` menampilkan gabungan log audit DBA dan form update ambang batas alert via `WebSettings` (`DatabaseSettingsRepository`). |
| **AC-21** | Tooltips | Seluruh 32+ elemen UI yang dipetakan pada Bagian 8.3 memiliki Micro Tooltip (Tier 1) atau Rich Diagnostic Popover 4-blok (Tier 2) berbahasa Indonesia yang tidak terpotong batas tabel/card. |
| **AC-22** | Glossary | Tombol `"Panduan & Glosarium DBA"` membuka Drawer interaktif di client-side (zero server roundtrip) lengkap dengan fitur pencarian istilah dan 4 Playbook insiden. |
| **AC-23** | Tooltips Lifecycle | Setelah `wire:poll` atau perpindahan tab Livewire terjadi berulang kali, tidak ada ghost tooltip yang tersangkut di layar. |
| **AC-24** | UI Standards | Seluruh `<select>` memakai Select2 dengan kotak pencarian aktif (`data-search="on"`), menggunakan `<x-custom.badge.live-status>` dan `<x-custom.table.pagination>`, serta CSS/JS terpisah di Vite (`resources/css/components/database-monitor.css` & `resources/js/modules/system/database-monitor.js`). |
| **AC-25** | Dual-Theme & Mobile | Diverifikasi di browser pada Light Mode, Dark Mode (Quad-Ancestor, nol bocor `bg-white`), dan viewport mobile `375px` tanpa overflow horizontal maupun tombol terpotong. |

---

## 18. Testing & Verification Strategy

Sesuai aturan `tests` dan `testing-password-safety.md`, seluruh test WAJIB dibungkus `Illuminate\Foundation\Testing\DatabaseTransactions`, menggunakan factory terisolasi (`User::factory()->create()`), dan **tidak pernah mengubah/mereset password akun database yang ada**.

### 18.1 Test Suite yang Wajib Dibuat / Diperbarui

| Jenis Test | Lokasi Berkas | Skenario Pengujian Kunci |
|---|---|---|
| **Feature: Security & Access** | `tests/Feature/System/DatabaseMonitorSecurityTest.php` | Verifikasi redirect/403 untuk `ADMIN` & `USER`; akses `200 OK` untuk `SUPER-ADMIN`; otorisasi per-method Livewire; validasi whitelist tabel/MV anti-SQL injection; penolakan terminate self-PID & system backend; validasi penolakan `EXPLAIN` pada `DELETE/UPDATE/DROP`/multi-statement. |
| **Feature: Core UI & Tabs** | `tests/Feature/System/DatabaseMonitorFeatureTest.php` | Render ke-8 tab (`overview`, `tables`, `connections`, `indexes`, `queries`, `matviews`, `config`, `history`); filter `TableDatabaseStatistics` dengan `search()`; eksekusi `db:monitor-snapshot` command; update alert threshold settings; export diagnostic JSON/Markdown. |
| **Feature: Async Maintenance Jobs** | `tests/Feature/System/DatabaseMonitorMaintenanceJobTest.php` | Dispatch `DatabaseMaintenanceBulkJob` & `RefreshAllMaterializedViewsJob` ke queue `bulk`; verifikasi penulisan status `pending` → `success` di `scheduled_task_logs` dan audit log di `user_activity_logs`. |
| **Unit: Pure Logic & Safety** | `tests/Unit/Services/DatabaseHealthScoreTest.php`<br>`tests/Unit/Services/DatabaseExplainValidatorTest.php`<br>`tests/Unit/Services/DatabasePiiSanitizerTest.php` | Uji kalkulasi Health Score (0–100 & Grade A–F); uji edge-case parser `EXPLAIN` (komentar, CTE mutasi, semicolon ganda, `SELECT` kompleks); uji masking NIK 16-digit, email, dan bearer token. |
| **Regression Check** | `tests/Feature/SystemInfrastructureMenuAccessTest.php`<br>`tests/Feature/Layout/StickyFooterAndLayoutIntegrityTest.php` | Pastikan rute dan integritas layout sticky footer `database-monitor.blade.php` tetap lulus 100%. |

### 18.2 Checklist Verifikasi Visual & Browser QA
1. Jalankan `npm run build` dan muat `/system/database-monitor` sebagai `SUPER-ADMIN`.
2. Uji **Light Mode** dan **Dark Mode** (`body.dark-mode` / toggle tema DashLite) di setiap 8 tab: pastikan nol card putih bocor, nol teks `.text-dark` tak terbaca, Select2 dropdown gelap, ApexCharts sinkron warna gelap, dan Diagnostic Popover kontras tajam.
3. Uji `wire:poll` sambil membuka dan menutup tooltip/popover: verifikasi nol ghost tooltip tertinggal di DOM `body`.
4. Uji viewport mobile (`375x812`): pastikan 6 KPI cards tertata 2 kolom rapi, tombol panah Prev/Next pada 8 tabs bekerja, dan tombol aksi memiliki hit area memadai.

---

## 19. Phased Implementation Roadmap (P0 → P4)

| Fase | Fokus Pekerjaan | Estimasi | Deliverable Utama |
|---|---|---|---|
| **Phase P0**<br>*Security, Foundation & Core UI* | Tambah `middleware('role.superadmin')` di `routes/web.php`, pasang `DatabaseMonitorPolicy` di semua komponen, perbaiki `current_database()`, dynamic schema, PG 17/18 checkpointer adapter, susun shell 8 scrollable tabs, `<x-custom.ui.info-tooltip>`, JS module morph-safe, CSS Dual-Theme Quad-Ancestor, dan tooltips dasar. | 2 Hari | Halaman aman 100%, tampilan Dark/Light bersih, 8 tab navigable, sistem tooltip Tier 1 & Tier 2 aktif. |
| **Phase P1**<br>*Core DBA Operations & Scheduler Task V.1.0* | Upgrade `TableDatabaseStatistics` (`search()`, bloat %, scan efficiency bar, Table Inspector Modal, `DatabaseMaintenanceBulkJob`), Tab `connections` + Blocking Lock Tree + safe cancel/terminate + Audit Log, dan Tab `matviews` (`mv_meta`, `CONCURRENTLY`, `RefreshAllMaterializedViewsJob`). | 3 Hari | Seluruh aksi tabel, koneksi, lock, dan MV berjalan aman, asinkron, dan terekam audit trail. |
| **Phase P2**<br>*Query & Index Intelligence* | Implementasi Tab `indexes` (Unused/Invalid/Duplicate/Missing Index Advisor + `REINDEX CONCURRENTLY`) dan Tab `queries` (migrasi `db_slow_query_logs`, Layer-3 Collector dengan PII masking & circuit breaker, auto-detect `pg_stat_statements`, serta Safe Read-Only Visual `EXPLAIN`). | 3 Hari | Analitik index mendalam dan inspeksi EXPLAIN plan visual aman beroperasi penuh. |
| **Phase P3**<br>*Trends, Config Advisor & Alerting* | Migrasi `db_monitor_snapshots`, command `db:monitor-snapshot` hourly di `routes/console.php`, 4 grafik ApexCharts di Tab `overview`, Composite Health Score & Advisory Engine, Tab `config` (Tuning Advisor + Extensions), dan Tab `history` (log gabungan + form ambang alert). | 2 Hari | Dashboard tren historis, skor kesehatan komposit, dan manajemen konfigurasi siap produksi. |
| **Phase P4**<br>*Glossary Drawer, Polish & QA* | Implementasi Slide-Over Glosarium & Playbook Drawer (Tier 3), Export Diagnostik JSON/Markdown, penulisan seluruh Feature/Unit tests, formatting `vendor/bin/pint --dirty --format agent`, serta verifikasi browser Light/Dark/Mobile. | 2 Hari | Modul siap rilis produksi dengan cakupan test dan QA penuh. |

---

## 20. Risk Analysis & Mitigation Matrix

| No | Risiko Teknis / Operasional | Tingkat Risiko | Dampak | Strategi Mitigasi |
|---:|---|---|---|---|
| 1 | **Lock Contention pada `REINDEX` / `REFRESH MV`** | Tinggi | Query dashboard/warga terhenti sementara jika berjalan blocking | Utamakan `CONCURRENTLY` (`REINDEX INDEX CONCURRENTLY`, `REFRESH MATERIALIZED VIEW CONCURRENTLY`) dan wajib tampilkan badge peringatan eksplisit bila MV belum memiliki `UNIQUE INDEX`. |
| 2 | **Salah Putus Koneksi Produksi (`pg_terminate_backend`)** | Tinggi | Memutus transaksi user atau worker queue penting | Wajib dialog konfirmasi dengan input alasan wajib; sediakan opsi lebih halus **`Cancel Query`**; blokir self-PID dan non-`client backend` di backend. |
| 3 | **Penyalahgunaan `EXPLAIN` / Query Lambat Mengunci DB** | Tinggi | Serangan DoS atau eksekusi query mutasi via input EXPLAIN | Validasi ketat 1-statement `SELECT`/`WITH` saja, blokir seluruh DDL/DML/fungsi sistem, jalankan dalam `BEGIN TRANSACTION READ ONLY` + `SET LOCAL statement_timeout = '5000ms'` + `ROLLBACK`. |
| 4 | **Infinite Loop & Pembengkakan Tabel Slow Query Collector** | Tinggi | `DB::listen` memicu log untuk insert ke `db_slow_query_logs` berulang kali | Pasang circuit breaker skip untuk query tabel monitoring/session/cache/telescope, terapkan rate limit 50/menit, dan jadwalkan pruning harian `db:prune-slow-queries`. |
| 5 | **Perbedaan Skema Katalog Antar Versi PostgreSQL (14 vs 18)** | Sedang | Error SQL kolom hilang pada `pg_stat_bgwriter` vs `pg_stat_checkpointer` | Deteksi `server_version_num` di `DatabaseTelemetryService` untuk bercabang bersih antara PG <=16 dan PG 17/18+; bungkus query opsional dalam `try/catch` terukur. |
| 6 | **Ghost Tooltips & Beban Server Akibat `wire:poll`** | Sedang | Tooltip menempel di layar saat DOM di-morph atau membebani DB saat banyak tab dibuka | Kelola `.dispose()` di hook `morph.updating` & `livewire:navigating`; pause polling saat halaman tersembunyi/modal terbuka; gunakan short-lived cache `10s`. |
| 7 | **Ekstensi `pg_stat_statements` Belum Preloaded di Produksi** | Rendah–Sedang | Tab Slow Query kosong atau error jika bergantung ke ekstensi tunggal | Deteksi otomatis tanpa error, tampilkan Guided Setup Card beserta fallback **Layer-1 (`pg_stat_activity`)** dan **Layer-3 (`db_slow_query_logs`)**. |
| 8 | **Kebocoran Tema Putih di Dark Mode pada Modal / Popover / Chart** | Sedang | Kontras rusak dan tidak nyaman dilihat pada malam hari | Terapkan 5 Quad-Ancestor Selectors di `database-monitor.css`, sinkronkan opsi `theme.mode` ApexCharts ke status `dark-mode`, dan lakukan QA visual dual-theme. |
