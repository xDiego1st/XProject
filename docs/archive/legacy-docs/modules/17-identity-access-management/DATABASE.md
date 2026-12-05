# Identity & Access Management (IAM) Center — Database Design

## Module 17: Database Design Document

> **Versi**: 1.0.0 | **Tanggal**: 5 Juli 2026
> **Engine**: PostgreSQL 15+ | **ORM**: Eloquent (Laravel)

---

## 1. Ringkasan Arsitektur Data

Module IAM Center menggunakan pendekatan **extend, bukan replace** terhadap tabel Spatie Permission yang sudah ada. Tabel-tabel baru berfungsi sebagai **lapisan tambahan** yang memperkaya fungsionalitas tanpa merusak struktur yang sudah berjalan.

### 1.1 Tabel yang Sudah Ada (Spatie Permission)

| Tabel | Fungsi | Diubah? |
|-------|--------|---------|
| `roles` | Definisi role | ❌ Tidak diubah |
| `permissions` | Definisi permission | ❌ Tidak diubah |
| `model_has_roles` | Relasi user ↔ role | ❌ Tidak diubah |
| `model_has_permissions` | Relasi user ↔ direct permission | ❌ Tidak diubah |
| `role_has_permissions` | Relasi role ↔ permission | ❌ Tidak diubah |

### 1.2 Tabel Baru (IAM Center)

| Tabel | Fungsi | Relasi Utama |
|-------|--------|-------------|
| `iam_role_metadata` | Metadata tambahan role | `roles.id` (1:1) |
| `iam_permission_groups` | Pengelompokan permission | Standalone |
| `iam_permission_group_items` | Relasi permission ↔ group | `permissions.id`, `iam_permission_groups.id` |
| `iam_user_overrides` | Allow/deny override per user | `users.id`, `permissions.id` |
| `iam_user_scopes` | Data scope restriction | `users.id` |
| `iam_feature_flags` | Definisi feature flag | Standalone |
| `iam_feature_flag_targets` | Target flag (role/user) | `iam_feature_flags.id` |
| `iam_access_requests` | Access request & approval | `users.id` |
| `iam_access_request_comments` | Komentar pada request | `iam_access_requests.id` |
| `iam_login_history` | Riwayat login | `users.id` |
| `iam_audit_logs` | Audit log IAM | `users.id` |
| `iam_route_permissions` | Mapping route ↔ permission | `permissions.id`, `iam_feature_flags.id` |
| `iam_settings` | Key-value settings IAM | Standalone |

---

## 2. Migration Files

### 2.1 Urutan Migration

```
database/migrations/
├── 2026_07_05_000001_create_iam_role_metadata_table.php
├── 2026_07_05_000002_create_iam_permission_groups_table.php
├── 2026_07_05_000003_create_iam_permission_group_items_table.php
├── 2026_07_05_000004_create_iam_user_overrides_table.php
├── 2026_07_05_000005_create_iam_user_scopes_table.php
├── 2026_07_05_000006_create_iam_feature_flags_table.php
├── 2026_07_05_000007_create_iam_feature_flag_targets_table.php
├── 2026_07_05_000008_create_iam_access_requests_table.php
├── 2026_07_05_000009_create_iam_access_request_comments_table.php
├── 2026_07_05_000010_create_iam_login_history_table.php
├── 2026_07_05_000011_create_iam_audit_logs_table.php
├── 2026_07_05_000012_create_iam_route_permissions_table.php
├── 2026_07_05_000013_create_iam_settings_table.php
└── 2026_07_05_000014_seed_iam_default_data.php
```

### 2.2 Migration Detail: iam_role_metadata

```php
Schema::create('iam_role_metadata', function (Blueprint $table) {
    $table->id();
    $table->foreignId('role_id')
        ->unique()
        ->constrained('roles')
        ->cascadeOnDelete();
    $table->string('display_name', 150);
    $table->text('description')->nullable();
    $table->smallInteger('level')->default(1);
    $table->boolean('is_system')->default(false);
    $table->boolean('is_template')->default(true);
    $table->string('color', 20)->default('primary');
    $table->string('icon', 50)->default('ni ni-user');
    $table->jsonb('metadata')->default('{}');
    $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
    $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
    $table->timestamps();
    
    $table->index('level');
    $table->index('is_system');
});
```

### 2.3 Migration Detail: iam_permission_groups

```php
Schema::create('iam_permission_groups', function (Blueprint $table) {
    $table->id();
    $table->string('name', 100)->unique();
    $table->string('display_name', 150);
    $table->text('description')->nullable();
    $table->string('icon', 50)->default('ni ni-layers');
    $table->string('color', 20)->default('primary');
    $table->smallInteger('sort_order')->default(0);
    $table->boolean('is_active')->default(true);
    $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
    $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
    $table->timestamps();
    
    $table->index('sort_order');
});
```

### 2.4 Migration Detail: iam_permission_group_items

```php
Schema::create('iam_permission_group_items', function (Blueprint $table) {
    $table->id();
    $table->foreignId('group_id')->constrained('iam_permission_groups')->cascadeOnDelete();
    $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
    $table->smallInteger('sort_order')->default(0);
    $table->timestamp('created_at')->useCurrent();
    
    $table->unique(['group_id', 'permission_id']);
    $table->index('group_id');
    $table->index('permission_id');
});
```

### 2.5 Migration Detail: iam_user_overrides

```php
Schema::create('iam_user_overrides', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
    $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
    $table->string('type', 10); // 'allow' or 'deny'
    $table->text('reason')->nullable();
    $table->foreignId('granted_by')->constrained('users')->restrictOnDelete();
    $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
    $table->timestamp('expires_at')->nullable();
    $table->boolean('is_active')->default(true);
    $table->jsonb('metadata')->default('{}');
    $table->timestamps();
    $table->softDeletes();
    
    // Partial unique index (only active, non-deleted)
    $table->unique(['user_id', 'permission_id', 'type'], 'uq_iam_user_override');
    $table->index('user_id');
    $table->index('permission_id');
    $table->index('type');
    $table->index('expires_at');
});

// Tambahan: check constraint via raw SQL
DB::statement("ALTER TABLE iam_user_overrides ADD CONSTRAINT chk_override_type CHECK (type IN ('allow', 'deny'))");
```

### 2.6 Migration Detail: iam_user_scopes

```php
Schema::create('iam_user_scopes', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
    $table->string('scope_type', 50);
    $table->string('scope_value', 255);
    $table->string('scope_label', 255)->nullable();
    $table->boolean('is_active')->default(true);
    $table->foreignId('granted_by')->constrained('users')->restrictOnDelete();
    $table->text('reason')->nullable();
    $table->jsonb('metadata')->default('{}');
    $table->timestamps();
    $table->softDeletes();
    
    $table->unique(['user_id', 'scope_type', 'scope_value'], 'uq_iam_user_scope');
    $table->index('user_id');
    $table->index('scope_type');
    $table->index('scope_value');
});
```

### 2.7 Migration Detail: iam_feature_flags

```php
Schema::create('iam_feature_flags', function (Blueprint $table) {
    $table->id();
    $table->string('key', 100)->unique();
    $table->string('display_name', 150);
    $table->text('description')->nullable();
    $table->boolean('is_enabled')->default(true);
    $table->string('category', 50)->default('general');
    $table->jsonb('metadata')->default('{}');
    $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
    $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
    $table->timestamps();
    
    $table->index('is_enabled');
    $table->index('category');
});
```

### 2.8 Migration Detail: iam_feature_flag_targets

```php
Schema::create('iam_feature_flag_targets', function (Blueprint $table) {
    $table->id();
    $table->foreignId('feature_flag_id')->constrained('iam_feature_flags')->cascadeOnDelete();
    $table->string('target_type', 20); // 'role' or 'user'
    $table->unsignedBigInteger('target_id');
    $table->boolean('is_enabled');
    $table->text('reason')->nullable();
    $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
    $table->timestamps();
    
    $table->unique(['feature_flag_id', 'target_type', 'target_id'], 'uq_iam_ff_target');
    $table->index('feature_flag_id');
    $table->index(['target_type', 'target_id']);
});

DB::statement("ALTER TABLE iam_feature_flag_targets ADD CONSTRAINT chk_fft_type CHECK (target_type IN ('role', 'user'))");
```

### 2.9 Migration Detail: iam_access_requests

```php
Schema::create('iam_access_requests', function (Blueprint $table) {
    $table->id();
    $table->foreignId('requester_id')->constrained('users')->cascadeOnDelete();
    $table->string('request_type', 30);
    $table->string('target_type', 30);
    $table->unsignedBigInteger('target_id')->nullable();
    $table->string('target_name', 150)->nullable();
    $table->text('reason');
    $table->text('business_justification')->nullable();
    $table->string('requested_duration', 50)->nullable();
    $table->timestamp('requested_expires_at')->nullable();
    $table->string('priority', 10)->default('medium');
    $table->string('status', 20)->default('drafted');
    $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
    $table->text('reviewer_notes')->nullable();
    $table->timestamp('reviewed_at')->nullable();
    $table->timestamp('applied_at')->nullable();
    $table->foreignId('applied_by')->nullable()->constrained('users')->nullOnDelete();
    $table->jsonb('metadata')->default('{}');
    $table->timestamps();
    $table->softDeletes();
    
    $table->index('requester_id');
    $table->index('status');
    $table->index('reviewer_id');
    $table->index('priority');
    $table->index(['created_at']);
});
```

### 2.10 Migration Detail: iam_access_request_comments

```php
Schema::create('iam_access_request_comments', function (Blueprint $table) {
    $table->id();
    $table->foreignId('access_request_id')->constrained('iam_access_requests')->cascadeOnDelete();
    $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
    $table->text('comment');
    $table->boolean('is_internal')->default(false);
    $table->timestamps();
    
    $table->index('access_request_id');
});
```

### 2.11 Migration Detail: iam_login_history

```php
Schema::create('iam_login_history', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
    $table->string('email', 255)->nullable();
    $table->string('status', 20);
    $table->string('failure_reason', 100)->nullable();
    $table->ipAddress('ip_address')->nullable();
    $table->text('user_agent')->nullable();
    $table->string('device_type', 30)->nullable();
    $table->string('browser', 100)->nullable();
    $table->string('os', 100)->nullable();
    $table->string('location_country', 100)->nullable();
    $table->string('location_city', 100)->nullable();
    $table->string('session_id', 255)->nullable();
    $table->jsonb('metadata')->default('{}');
    $table->timestamp('created_at')->useCurrent();
    
    $table->index('user_id');
    $table->index('status');
    $table->index('ip_address');
    $table->index(['created_at']);
});
```

### 2.12 Migration Detail: iam_audit_logs

```php
Schema::create('iam_audit_logs', function (Blueprint $table) {
    $table->id();
    $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
    $table->string('actor_name', 150)->nullable();
    $table->string('actor_role', 50)->nullable();
    $table->string('event_type', 80);
    $table->string('target_type', 80)->nullable();
    $table->unsignedBigInteger('target_id')->nullable();
    $table->string('target_name', 200)->nullable();
    $table->text('description');
    $table->jsonb('old_values')->nullable();
    $table->jsonb('new_values')->nullable();
    $table->ipAddress('ip_address')->nullable();
    $table->text('user_agent')->nullable();
    $table->jsonb('metadata')->default('{}');
    $table->timestamp('created_at')->useCurrent();
    
    $table->index('actor_id');
    $table->index('event_type');
    $table->index(['target_type', 'target_id']);
    $table->index(['created_at']);
});

// GIN index untuk pencarian di JSONB
DB::statement('CREATE INDEX idx_iam_audit_old_gin ON iam_audit_logs USING GIN (old_values)');
DB::statement('CREATE INDEX idx_iam_audit_new_gin ON iam_audit_logs USING GIN (new_values)');
```

### 2.13 Migration Detail: iam_route_permissions

```php
Schema::create('iam_route_permissions', function (Blueprint $table) {
    $table->id();
    $table->string('route_name', 200);
    $table->string('route_path', 500)->nullable();
    $table->string('http_method', 10)->default('GET');
    $table->foreignId('permission_id')->nullable()->constrained('permissions')->nullOnDelete();
    $table->foreignId('feature_flag_id')->nullable()->constrained('iam_feature_flags')->nullOnDelete();
    $table->text('description')->nullable();
    $table->boolean('is_active')->default(true);
    $table->timestamps();
    
    $table->unique(['route_name', 'http_method']);
    $table->index('route_name');
    $table->index('permission_id');
});
```

### 2.14 Migration Detail: iam_settings

```php
Schema::create('iam_settings', function (Blueprint $table) {
    $table->id();
    $table->string('key', 150)->unique();
    $table->text('value')->nullable();
    $table->string('type', 20)->default('string');
    $table->string('group', 50)->default('general');
    $table->string('display_name', 200)->nullable();
    $table->text('description')->nullable();
    $table->boolean('is_public')->default(false);
    $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
    $table->timestamps();
    
    $table->index('key');
    $table->index('group');
});
```

---

## 3. Eloquent Models

### 3.1 Model Namespace

Semua model IAM ditempatkan di:

```
app/Models/Iam/
├── IamRoleMetadata.php
├── IamPermissionGroup.php
├── IamPermissionGroupItem.php
├── IamUserOverride.php
├── IamUserScope.php
├── IamFeatureFlag.php
├── IamFeatureFlagTarget.php
├── IamAccessRequest.php
├── IamAccessRequestComment.php
├── IamLoginHistory.php
├── IamAuditLog.php
├── IamRoutePermission.php
└── IamSetting.php
```

### 3.2 Model Relationships

```php
// IamRoleMetadata.php
class IamRoleMetadata extends Model
{
    public function role(): BelongsTo
    {
        return $this->belongsTo(\Spatie\Permission\Models\Role::class, 'role_id');
    }
}

// IamUserOverride.php
class IamUserOverride extends Model
{
    use SoftDeletes;
    
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
    
    public function permission(): BelongsTo
    {
        return $this->belongsTo(\Spatie\Permission\Models\Permission::class);
    }
    
    public function grantedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by');
    }
    
    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('expires_at')
                  ->orWhere('expires_at', '>', now());
            });
    }
    
    public function scopeAllows($query)
    {
        return $query->where('type', 'allow');
    }
    
    public function scopeDenies($query)
    {
        return $query->where('type', 'deny');
    }
}

// IamAccessRequest.php
class IamAccessRequest extends Model
{
    use SoftDeletes;
    
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }
    
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
    
    public function comments(): HasMany
    {
        return $this->hasMany(IamAccessRequestComment::class, 'access_request_id');
    }
    
    public function scopePending($query)
    {
        return $query->whereIn('status', ['submitted', 'under_review']);
    }
}
```

---

## 4. Seeder Data Default

```php
// database/seeders/IamDefaultSeeder.php

// Default Permission Groups
$groups = [
    ['name' => 'user_management', 'display_name' => 'User Management', 'icon' => 'ni ni-users', 'color' => 'primary', 'sort_order' => 1],
    ['name' => 'data_warga', 'display_name' => 'Data Warga', 'icon' => 'ni ni-user-list', 'color' => 'success', 'sort_order' => 2],
    ['name' => 'survey_management', 'display_name' => 'Survey Management', 'icon' => 'ni ni-clipborad-check', 'color' => 'info', 'sort_order' => 3],
    ['name' => 'system_management', 'display_name' => 'System Management', 'icon' => 'ni ni-setting', 'color' => 'warning', 'sort_order' => 4],
    ['name' => 'iam_center', 'display_name' => 'IAM Center', 'icon' => 'ni ni-shield-star', 'color' => 'danger', 'sort_order' => 5],
    ['name' => 'reports', 'display_name' => 'Reports', 'icon' => 'ni ni-growth', 'color' => 'secondary', 'sort_order' => 6],
];

// Default IAM Settings
$settings = [
    ['key' => 'iam.default_role', 'value' => 'VIEWER', 'type' => 'string', 'group' => 'general'],
    ['key' => 'iam.require_approval', 'value' => 'true', 'type' => 'boolean', 'group' => 'general'],
    ['key' => 'iam.max_sessions', 'value' => '5', 'type' => 'integer', 'group' => 'session'],
    ['key' => 'iam.session_lifetime', 'value' => '120', 'type' => 'integer', 'group' => 'session'],
    ['key' => 'iam.override.require_reason', 'value' => 'true', 'type' => 'boolean', 'group' => 'override'],
    ['key' => 'iam.override.require_expiry', 'value' => 'false', 'type' => 'boolean', 'group' => 'override'],
    ['key' => 'iam.audit.retention_days', 'value' => '365', 'type' => 'integer', 'group' => 'audit'],
    ['key' => 'iam.notification.on_role_change', 'value' => 'true', 'type' => 'boolean', 'group' => 'notification'],
    ['key' => 'iam.notification.on_override_change', 'value' => 'true', 'type' => 'boolean', 'group' => 'notification'],
    ['key' => 'iam.notification.on_access_request', 'value' => 'true', 'type' => 'boolean', 'group' => 'notification'],
];

// Default Role Metadata
$roleMetadata = [
    ['role_name' => 'SUPER-ADMIN', 'display_name' => 'Super Administrator', 'level' => 8, 'is_system' => true, 'color' => 'danger', 'icon' => 'ni ni-shield-star'],
    ['role_name' => 'ADMIN', 'display_name' => 'Administrator', 'level' => 6, 'is_system' => true, 'color' => 'warning', 'icon' => 'ni ni-shield-check'],
    ['role_name' => 'SUPERVISOR', 'display_name' => 'Supervisor', 'level' => 5, 'is_system' => true, 'color' => 'info', 'icon' => 'ni ni-user-check'],
    ['role_name' => 'OPERATOR', 'display_name' => 'Operator', 'level' => 3, 'is_system' => true, 'color' => 'success', 'icon' => 'ni ni-user'],
    ['role_name' => 'VIEWER', 'display_name' => 'Viewer', 'level' => 1, 'is_system' => true, 'color' => 'secondary', 'icon' => 'ni ni-eye'],
];

// Default Feature Flags
$featureFlags = [
    ['key' => 'module_dashboard', 'display_name' => 'Module Dashboard', 'is_enabled' => true, 'category' => 'module'],
    ['key' => 'module_warga', 'display_name' => 'Module Data Warga', 'is_enabled' => true, 'category' => 'module'],
    ['key' => 'module_survey', 'display_name' => 'Module Survey', 'is_enabled' => true, 'category' => 'module'],
    ['key' => 'module_system', 'display_name' => 'Module System', 'is_enabled' => true, 'category' => 'module'],
    ['key' => 'module_iam', 'display_name' => 'Module IAM Center', 'is_enabled' => true, 'category' => 'module'],
    ['key' => 'bulk_export', 'display_name' => 'Bulk Export', 'is_enabled' => true, 'category' => 'feature'],
    ['key' => 'bulk_import', 'display_name' => 'Bulk Import', 'is_enabled' => true, 'category' => 'feature'],
];
```

---

## 5. Performance Considerations

### 5.1 Index Strategy

| Tabel | Query Pattern | Index Type | Kolom |
|-------|--------------|-----------|-------|
| `iam_user_overrides` | Cari override aktif per user | Partial B-tree | `(user_id) WHERE deleted_at IS NULL AND is_active = TRUE` |
| `iam_user_overrides` | Cron: cari expired overrides | Partial B-tree | `(expires_at) WHERE is_active = TRUE` |
| `iam_user_scopes` | Cari scope per user | Partial B-tree | `(user_id) WHERE deleted_at IS NULL` |
| `iam_login_history` | Sort by newest | B-tree DESC | `(created_at DESC)` |
| `iam_audit_logs` | Full-text search di JSON | GIN | `USING GIN (old_values)`, `USING GIN (new_values)` |
| `iam_access_requests` | Filter by status | B-tree | `(status)` |

### 5.2 Caching Strategy

| Data | Cache Driver | TTL | Invalidation |
|------|-------------|-----|--------------|
| Effective permissions per user | Redis (tagged) | 1 jam | On override/role/scope change |
| Feature flags | Redis | 5 menit | On flag toggle |
| Permission groups | Redis | 1 jam | On group change |
| Route-permission mapping | Redis | 1 jam | On mapping change |
| IAM settings | Redis | 15 menit | On setting change |

### 5.3 Estimated Data Volume

| Tabel | Estimasi Record (1 Tahun) | Growth Rate |
|-------|--------------------------|-------------|
| `iam_user_overrides` | ~500 | Rendah |
| `iam_user_scopes` | ~200 | Rendah |
| `iam_feature_flags` | ~50 | Sangat rendah |
| `iam_login_history` | ~100.000 | Tinggi |
| `iam_audit_logs` | ~50.000 | Tinggi |
| `iam_access_requests` | ~500 | Rendah |

### 5.4 Partitioning (Opsional)

Untuk tabel dengan volume tinggi, pertimbangkan table partitioning:

```sql
-- Partisi iam_login_history per bulan
CREATE TABLE iam_login_history (
    ...
) PARTITION BY RANGE (created_at);

-- Partisi iam_audit_logs per bulan
CREATE TABLE iam_audit_logs (
    ...
) PARTITION BY RANGE (created_at);
```

---

*Dokumen ini mendefinisikan seluruh skema database untuk Module 17 — IAM Center. Semua tabel dirancang untuk kompatibel dengan PostgreSQL 15+ dan Eloquent ORM.*
