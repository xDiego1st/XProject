# Migration Strategy & Zero-Downtime Deployment

> **Modul**: Unified Audit & User Activity Management  
> **Prinsip**: Non-destructive, Zero-Downtime, Backward-Compatible  

---

## 1. Rencana Migrasi Bertahap (Phased Migration Plan)

Untuk menjamin agar aplikasi operasional PATEN tidak mengalami *downtime* atau kegagalan transaksi saat pembaruan skema audit diterapkan, migrasi dibagi ke dalam **3 Tahap Terisolasi**:

```mermaid
flowchart TD
    M1["TAHAP 1: SKEMA BARU (Non-Breaking)<br>• Jalankan migrasi create_user_activity_logs_table<br>• Tambahkan correlation_id nullable pada tabel lama"]
    --> M2["TAHAP 2: DEPLOY CODE & PIPELINE GANDA<br>• Aktifkan UserActivityLogger & EventServiceProvider refactor<br>• Hapus duplikat listener di AppServiceProvider<br>• Sistem mulai mencatat ke skema baru"]
    --> M3["TAHAP 3: DATA CLEANUP & BACKWARD FIX<br>• Deduplikasi record historis di iam_login_history<br>• Redirect query DashboardService ke tabel baru<br>• Pensiunkan tabel legacy audit_logs secara aman"]

    classDef stage fill:#e0e7ff,stroke:#4f46e5,stroke-width:2px;
    class M1,M2,M3 stage;
```

---

## 2. Rincian Migrasi File per File

### 2.1 File Migrasi 1: Pembuatan Tabel `user_activity_logs`
- Berkas: `database/migrations/2026_11_16_000001_create_user_activity_logs_table.php`
- Sifat: Murni penambahan tabel baru, tidak menyentuh tabel bisnis yang sudah ada.
- Dampak terhadap aplikasi berjalan: **Nol risiko (Zero Risk)**.

### 2.2 File Migrasi 2: Penambahan Kolom Korelasi
- Berkas: `database/migrations/2026_11_16_000002_add_correlation_id_to_audit_tables.php`
- Tindakan:
  ```php
  Schema::table('advanced_audit_logs', function (Blueprint $table) {
      $table->uuid('correlation_id')->nullable()->after('id')->index();
  });
  Schema::table('iam_audit_logs', function (Blueprint $table) {
      $table->uuid('correlation_id')->nullable()->after('id')->index();
  });
  Schema::table('security_events', function (Blueprint $table) {
      $table->uuid('correlation_id')->nullable()->after('id')->index();
  });
  ```
- Catatan: Menambahkan kolom nullable pada PostgreSQL berlangsung instan tanpa *table rewrite lock*.

---

## 3. Strategi Deduplikasi Data Historis (`iam_login_history`)

Sebelum sistem baru diaktifkan, dilakukan pembersihan data duplikat yang tercipta akibat bug di `AppServiceProvider`:

```sql
-- Query Identifikasi & Pembersihan Duplikat Sesi Login
DELETE FROM iam_login_history a
USING iam_login_history b
WHERE a.id > b.id
  AND a.user_id = b.user_id
  AND a.email = b.email
  AND a.ip_address = b.ip_address
  AND a.created_at = b.created_at;
```

Query ini menghapus baris kedua dari setiap pasangan duplikat yang memiliki waktu dan user identik, mengembalikan integritas jumlah metrik login hari ini.

---

## 4. Penanganan Tabel Legacy `audit_logs`

1. **JANGAN Langsung `DROP TABLE`**:
   - Di `DashboardService.php`, arahkan pemanggilan agregasi terlebih dahulu ke `AdvancedAuditLog` dan `UserActivityLog`.
2. **Graceful Deprecation**:
   - Berikan anotasi `@deprecated` pada model `App\Models\System\AuditLog`.
   - Setelah 1 siklus rilis dan terbukti tidak ada error log yang memanggil tabel lama, barulah dibuat migration `dropIfExists('audit_logs')`.

---

## 5. Rencana Pemulihan (Rollback Plan)

Jika terjadi anomali tak terduga selama deployment:
1. **Rollback Migrasi**: `php artisan migrate:rollback --step=2`.
2. Kolom baru yang nullable tidak akan mematahkan query SELECT atau INSERT existing.
3. Seluruh logging darurat tetap dapat beralih ke log berkas Laravel (`storage/logs/laravel.log`) tanpa mengganggu proses pelayanan surat warga.
