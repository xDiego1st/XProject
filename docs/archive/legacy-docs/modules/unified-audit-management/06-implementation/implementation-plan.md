# Implementation Plan & Staged Execution Roadmap

> **Modul**: Unified Audit & User Activity Management  
> **Prinsip**: Staged Phased Rollout, Continuous Verification, Zero Breakage  

---

## 1. Diagram Ketergantungan Antar Fase (Implementation Dependency Diagram)

```mermaid
flowchart TD
    P1["FASE 1: Fondasi Skema & Database<br>• Migration user_activity_logs<br>• Migration correlation_id di tabel audit lama"]
    --> P2["FASE 2: Unified Ingestion Engine<br>• Middleware Context & Correlation ID<br>• UserActivityLogger Service & DTO<br>• Job ProcessUserActivityLogJob"]

    P2 --> P3["FASE 3: Konsolidasi Pipeline Autentikasi<br>• Perbaikan duplikasi AppServiceProvider<br>• EventServiceProvider Auth Listeners<br>• Deduplikasi historis iam_login_history"]

    P3 --> P4["FASE 4: Fitur Inti User Activity Log<br>• Livewire UserActivityLogPage<br>• Blade template (Design referensi IAM)<br>• Metric Cards, Search, Filter Panel, Modal"]

    P4 --> P5["FASE 5: Integrasi Pusat Audit & Timeline 360°<br>• Multi-tab AdvancedAuditTrail<br>• UserActivityTimeline pada PageUserDetail<br>• Pengalihan query DashboardService"]

    P5 --> P6["FASE 6: Konsolidasi Navigasi & Testing<br>• Update config/sidebar.php (Opsi C)<br>• Unit & Feature Testing (Pest / PHPUnit)<br>• Verifikasi Bebas Duplikasi & Validasi Final"]

    classDef stage fill:#e0e7ff,stroke:#4f46e5,stroke-width:2px;
    class P1,P2,P3,P4,P5,P6 stage;
```

---

## 2. Rincian 6 Fase Implementasi

### Fase 1: Fondasi Skema Basis Data & Konfigurasi
- **Objektif**: Menyiapkan struktur penyimpanan PostgreSQL tanpa menyentuh data existing.
- **Deliverables**:
  1. `database/migrations/2026_11_16_000001_create_user_activity_logs_table.php`
  2. `database/migrations/2026_11_16_000002_add_correlation_id_to_audit_tables.php`
  3. Model `App\Models\System\UserActivityLog` lengkap dengan casts, index hints, dan append-only guard.
- **Validasi**: Migrasi berjalan sukses (`php artisan migrate:status`).

### Fase 2: Unified Ingestion Engine & Queue Pipeline
- **Objektif**: Membangun service penangkap jejak aktivitas dan background worker.
- **Deliverables**:
  1. Middleware `App\Http\Middleware\CorrelationContextMiddleware` (injeksi UUIDv7).
  2. Service `App\Services\System\UserActivityLogger` (metode `log()`, sanitasi data, redaksi PII).
  3. Job `App\Jobs\System\ProcessUserActivityLogJob` (antrean asinkron).
- **Validasi**: Test dispatch job menghasilkan baris data valid di `user_activity_logs`.

### Fase 3: Konsolidasi Pipeline Autentikasi (Anti-Duplikasi)
- **Objektif**: Mengeliminasi pencatatan ganda saat login/logout.
- **Deliverables**:
  1. Refactor `app/Providers/AppServiceProvider.php` (hapus blok listener ganda di baris 200–263).
  2. Update listener di `app/Providers/EventServiceProvider.php` agar hanya mencatat 1 baris ke `iam_login_history`.
  3. Pembersihan event `login_success` biasa dari `security_events`.
- **Validasi**: Simulasi 1x login hanya menghasilkan tepat 1 baris di `iam_login_history` dan 0 baris di `security_events`.

### Fase 4: Pembangunan UI/UX User Activity Log
- **Objektif**: Menyajikan antarmuka visual User Activity Log mengikuti acuan IAM Audit.
- **Deliverables**:
  1. Livewire Component: `App\Livewire\System\Audit\UserActivityLogPage.php`.
  2. Blade View: `resources/views/livewire/system/audit/user-activity-log-page.blade.php`.
  3. Implementasi 4 Metric Cards, Filter Panel, Debounced Search, dan Detail Modal.
- **Validasi**: Seluruh elemen tampil sempurna di Light Mode & Dark Mode tanpa kebocoran warna putih.

### Fase 5: Integrasi Pusat Audit Hub & User Timeline 360°
- **Objektif**: Mengintegrasikan tab User Activity ke Pusat Audit Trail dan merombak tab pada Detail User.
- **Deliverables**:
  1. Update `App\Livewire\System\AdvancedAuditTrail.php` (tambahkan tab `activity` dan `paten`).
  2. Komponen baru `App\Livewire\System\User\UserActivityTimeline.php`.
  3. Update `PageUserDetail.blade.php` menggantikan sub-tabel lama dengan Timeline 360°.
  4. Perbaikan query pada `App\Services\DashboardService.php`.
- **Validasi**: Timeline memuat riwayat gabungan login, operasional, dan mutasi data secara kronologis.

### Fase 6: Konsolidasi Navigasi & Pengujian Komprehensif
- **Objektif**: Mengintegrasikan menu ke sidebar dan memvalidasi keandalan sistem.
- **Deliverables**:
  1. Update `config/sidebar.php` menambahkan submenu *Log Aktivitas Pengguna*.
  2. Pembuatan test suite: `tests/Feature/System/UserActivityLogTest.php`.
  3. Pengujian keamanan dan beban performa.
- **Validasi**: Seluruh pengujian lolos 100% tanpa regresi.
