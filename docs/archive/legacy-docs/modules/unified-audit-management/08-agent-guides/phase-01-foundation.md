# Phase 01 Guide — Database Foundation & Schema Migration

> **Fase**: 01 dari 08  
> **Target**: Skema Basis Data PostgreSQL & Model `UserActivityLog`  

---

## 1. Objective
Menyiapkan tabel baru `user_activity_logs` lengkap dengan indeks performa komposit dan GIN JSONB, serta menambahkan kolom nullable `correlation_id` pada tabel audit lama (`advanced_audit_logs`, `iam_audit_logs`, `security_events`) tanpa menyebabkan downtime.

---

## 2. Existing Files to Inspect
- `database/migrations/04_audit/2026_06_26_202958_create_advanced_audit_logs_table.php`
- `database/migrations/02_iam/2026_07_05_000011_create_iam_audit_logs_table.php`
- `database/migrations/04_audit/2026_06_26_174045_create_security_events_table.php`
- `app/Models/Paten/PatenAuditLog.php` (sebagai referensi append-only guard)

---

## 3. Files to Create or Modify
1. **Create**: `database/migrations/2026_11_16_000001_create_user_activity_logs_table.php`
2. **Create**: `database/migrations/2026_11_16_000002_add_correlation_id_to_audit_tables.php`
3. **Create**: `app/Models/System/UserActivityLog.php`
4. **Create**: `database/factories/System/UserActivityLogFactory.php` (untuk kebutuhan testing terisolasi)

---

## 4. Implementation Steps

### Step 1: Buat Migrasi `create_user_activity_logs_table`
Jalankan `php artisan make:migration create_user_activity_logs_table`. Isi dengan definisi skema dari [Database Design Specification](file:///Users/rasyidabdulhalim/Herd/PATEN/docs/modules/unified-audit-management/03-database/database-design.md). Pastikan seluruh indeks B-Tree, partial index risk level, dan GIN index terpasang.

### Step 2: Buat Migrasi `add_correlation_id_to_audit_tables`
Tambahkan kolom `$table->uuid('correlation_id')->nullable()->index();` pada `advanced_audit_logs`, `iam_audit_logs`, dan `security_events`.

### Step 3: Buat Model `App\Models\System\UserActivityLog`
- Gunakan `$table = 'user_activity_logs'`.
- Definisikan `$guarded = ['id']`.
- Definisikan `$casts = ['metadata' => 'array', 'created_at' => 'datetime']`.
- Terapkan append-only guard di `booted()`: melempar `RuntimeException` pada `updating` dan `deleting`.
- Tambahkan relasi `user()` (`BelongsTo`) dan `target()` (`MorphTo`).

### Step 4: Eksekusi Migrasi
Jalankan:
```bash
php artisan migrate --pretend
php artisan migrate
```

---

## 5. Definition of Done (DoD)
- [ ] Tabel `user_activity_logs` berhasil terbuat di database PostgreSQL.
- [ ] Kolom `correlation_id` tersedia pada `advanced_audit_logs`, `iam_audit_logs`, dan `security_events`.
- [ ] Model `UserActivityLog` melempar exception saat dicoba update atau delete.
- [ ] `php artisan migrate:status` menunjukkan seluruh migrasi berstatus `[Ran]`.
