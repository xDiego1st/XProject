# Identity & Access Management (IAM) Center — Implementation Guide

## Module 17: Technical Implementation Document

> **Versi**: 1.0.0 | **Tanggal**: 5 Juli 2026
> **Stack**: Laravel 11 + Livewire 3 + PostgreSQL 15+ + Spatie Permission v6

---

## 1. Arsitektur Component

### 1.1 Struktur File

```
app/
├── Livewire/
│   └── System/
│       └── Iam/
│           ├── IamDashboard.php                  ← Dashboard utama
│           ├── IamRoleList.php                   ← Daftar role (table)
│           ├── IamRoleDetail.php                 ← Detail role
│           ├── IamRoleForm.php                   ← Create/Edit role (modal)
│           ├── IamPermissionList.php             ← Daftar permission (table)
│           ├── IamPermissionGroupManager.php     ← Kelola permission groups
│           ├── IamUserOverrideManager.php        ← Kelola override per user
│           ├── IamPermissionMatrix.php           ← Matrix role × permission
│           ├── IamAccessSimulator.php            ← Simulasi permission
│           ├── IamRoleComparison.php             ← Perbandingan role
│           ├── IamLoginHistory.php               ← Riwayat login (table)
│           ├── IamSessionManager.php             ← Kelola sesi (table)
│           ├── IamAccessRequestList.php          ← Daftar request (table)
│           ├── IamAccessRequestForm.php          ← Buat/review request
│           ├── IamFeatureFlagManager.php         ← Kelola feature flags (table)
│           ├── IamAuditLog.php                   ← Log audit IAM (table)
│           └── IamSettings.php                   ← Pengaturan IAM
│
├── Models/
│   └── Iam/
│       ├── IamRoleMetadata.php
│       ├── IamPermissionGroup.php
│       ├── IamPermissionGroupItem.php
│       ├── IamUserOverride.php
│       ├── IamUserScope.php
│       ├── IamFeatureFlag.php
│       ├── IamFeatureFlagTarget.php
│       ├── IamAccessRequest.php
│       ├── IamAccessRequestComment.php
│       ├── IamLoginHistory.php
│       ├── IamAuditLog.php
│       ├── IamRoutePermission.php
│       └── IamSetting.php
│
├── Services/
│   └── Iam/
│       ├── EffectivePermissionService.php       ← Kalkulasi effective permission
│       ├── IamAccessResolverService.php         ← Resolve akses berdasarkan context
│       ├── IamScopeService.php                  ← Kelola data scope
│       ├── IamFeatureFlagService.php            ← Kelola feature flags
│       ├── IamSessionService.php                ← Kelola session
│       ├── IamSyncService.php                   ← Sinkronisasi Spatie ↔ IAM
│       ├── IamAuditLogger.php                   ← Logger audit khusus IAM
│       ├── IamSimulatorService.php              ← Simulasi permission
│       └── IamNotificationService.php           ← Kirim notifikasi IAM
│
├── Traits/
│   └── HasDataScope.php                          ← Trait untuk auto-apply scope
│
├── Middleware/
│   └── IamAccessMiddleware.php                   ← Middleware route protection
│
├── Observers/
│   └── Iam/
│       ├── IamUserOverrideObserver.php           ← Observer untuk cache invalidation
│       └── IamFeatureFlagObserver.php            ← Observer untuk flag changes
│
├── Policies/
│   └── Iam/
│       ├── IamRolePolicy.php
│       ├── IamPermissionPolicy.php
│       ├── IamOverridePolicy.php
│       └── IamAccessRequestPolicy.php
│
├── Events/
│   └── Iam/
│       ├── RoleChanged.php
│       ├── OverrideAdded.php
│       ├── OverrideRemoved.php
│       ├── AccessRequestSubmitted.php
│       ├── AccessRequestReviewed.php
│       └── SuspiciousActivityDetected.php
│
├── Listeners/
│   └── Iam/
│       ├── HandleRoleChanged.php
│       ├── HandleOverrideChange.php
│       ├── HandleAccessRequest.php
│       └── HandleSuspiciousActivity.php
│
└── Console/
    └── Commands/
        └── Iam/
            ├── IamExpireOverrides.php             ← Cron: expire overrides
            ├── IamScanUnprotectedRoutes.php       ← Cron: scan unprotected routes
            └── IamCleanupAuditLogs.php            ← Cron: cleanup old logs

resources/views/livewire/system/iam/
├── iam-dashboard.blade.php
├── iam-role-list.blade.php
├── iam-role-detail.blade.php
├── iam-role-form.blade.php
├── iam-permission-list.blade.php
├── iam-permission-group-manager.blade.php
├── iam-user-override-manager.blade.php
├── iam-permission-matrix.blade.php
├── iam-access-simulator.blade.php
├── iam-role-comparison.blade.php
├── iam-login-history.blade.php
├── iam-session-manager.blade.php
├── iam-access-request-list.blade.php
├── iam-access-request-form.blade.php
├── iam-feature-flag-manager.blade.php
├── iam-audit-log.blade.php
├── iam-settings.blade.php
└── partials/
    ├── permission-badge.blade.php
    ├── role-badge.blade.php
    ├── scope-tag.blade.php
    ├── override-source-label.blade.php
    └── simulator-trace-step.blade.php
```

---

## 2. Implementasi Core Services

### 2.1 EffectivePermissionService

Service utama untuk kalkulasi effective permission:

```php
<?php

namespace App\Services\Iam;

use App\Models\Iam\IamUserOverride;
use App\Models\Iam\IamUserScope;
use App\Models\Iam\IamFeatureFlag;
use App\Models\Iam\IamFeatureFlagTarget;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class EffectivePermissionService
{
    /**
     * Kalkulasi effective permission untuk user.
     * 
     * Urutan prioritas:
     * 1. Deny Override (tertinggi) — selalu blokir
     * 2. Feature Flag OFF — blokir permission terkait fitur
     * 3. Allow Override — tambahkan permission
     * 4. Role Permission — template dasar
     * 5. Default — deny (terendah)
     */
    public function calculate(User $user): EffectivePermissionResult
    {
        $cacheKey = "iam:effective:{$user->id}";
        
        return Cache::tags(['iam', "user:{$user->id}"])
            ->remember($cacheKey, 3600, function () use ($user) {
                return $this->doCalculate($user);
            });
    }
    
    protected function doCalculate(User $user): EffectivePermissionResult
    {
        $trace = [];
        
        // Step 1: Kumpulkan permission dari role(s)
        $rolePermissions = $this->getRolePermissions($user);
        $trace[] = new TraceStep('role', 'Collected role permissions', $rolePermissions);
        
        // Step 2: Kumpulkan allow overrides (aktif & belum expired)
        $allowOverrides = $this->getActiveOverrides($user, 'allow');
        $trace[] = new TraceStep('allow_override', 'Collected allow overrides', $allowOverrides);
        
        // Step 3: Kumpulkan deny overrides (aktif & belum expired)
        $denyOverrides = $this->getActiveOverrides($user, 'deny');
        $trace[] = new TraceStep('deny_override', 'Collected deny overrides', $denyOverrides);
        
        // Step 4: Merge role + allow (union)
        $merged = $rolePermissions->merge($allowOverrides->pluck('permission_name'));
        $trace[] = new TraceStep('merge', 'Merged role + allow', $merged);
        
        // Step 5: Subtract deny (deny selalu menang)
        $denyNames = $denyOverrides->pluck('permission_name');
        $afterDeny = $merged->diff($denyNames);
        $trace[] = new TraceStep('subtract_deny', 'After deny subtraction', $afterDeny);
        
        // Step 6: Apply feature flag filter
        $disabledFeatures = $this->getDisabledFeatures($user);
        $afterFlags = $this->filterByFeatureFlags($afterDeny, $disabledFeatures);
        $trace[] = new TraceStep('feature_flag', 'After feature flag filter', $afterFlags);
        
        // Step 7: Get data scopes
        $scopes = $this->getUserScopes($user);
        
        return new EffectivePermissionResult(
            userId: $user->id,
            permissions: $afterFlags->values()->toArray(),
            deniedPermissions: $denyNames->toArray(),
            scopes: $scopes,
            disabledFeatures: $disabledFeatures,
            trace: $trace,
            calculatedAt: now(),
        );
    }
    
    protected function getRolePermissions(User $user): Collection
    {
        return collect($user->getAllPermissions()->pluck('name'));
    }
    
    protected function getActiveOverrides(User $user, string $type): Collection
    {
        return IamUserOverride::where('user_id', $user->id)
            ->where('type', $type)
            ->active()
            ->with('permission')
            ->get()
            ->map(fn ($o) => [
                'permission_name' => $o->permission->name,
                'reason' => $o->reason,
                'expires_at' => $o->expires_at,
                'granted_by' => $o->granted_by,
            ]);
    }
    
    protected function getDisabledFeatures(User $user): array
    {
        $globalDisabled = IamFeatureFlag::where('is_enabled', false)
            ->pluck('key')->toArray();
        
        $roleDisabled = IamFeatureFlagTarget::whereIn(
                'feature_flag_id', 
                IamFeatureFlag::where('is_enabled', true)->pluck('id')
            )
            ->where('target_type', 'role')
            ->whereIn('target_id', $user->roles->pluck('id'))
            ->where('is_enabled', false)
            ->with('featureFlag')
            ->get()
            ->pluck('featureFlag.key')
            ->toArray();
        
        $userDisabled = IamFeatureFlagTarget::whereIn(
                'feature_flag_id',
                IamFeatureFlag::where('is_enabled', true)->pluck('id')
            )
            ->where('target_type', 'user')
            ->where('target_id', $user->id)
            ->where('is_enabled', false)
            ->with('featureFlag')
            ->get()
            ->pluck('featureFlag.key')
            ->toArray();
        
        return array_unique(array_merge($globalDisabled, $roleDisabled, $userDisabled));
    }
    
    protected function filterByFeatureFlags(Collection $permissions, array $disabledFeatures): Collection
    {
        if (empty($disabledFeatures)) {
            return $permissions;
        }
        
        $routePermissions = \App\Models\Iam\IamRoutePermission::whereIn(
                'feature_flag_id',
                IamFeatureFlag::whereIn('key', $disabledFeatures)->pluck('id')
            )
            ->with('permission')
            ->get()
            ->pluck('permission.name')
            ->filter();
        
        return $permissions->diff($routePermissions);
    }
    
    protected function getUserScopes(User $user): array
    {
        return IamUserScope::where('user_id', $user->id)
            ->active()
            ->get()
            ->groupBy('scope_type')
            ->map(fn ($scopes) => $scopes->pluck('scope_value')->toArray())
            ->toArray();
    }
    
    /**
     * Invalidate cache untuk user tertentu.
     */
    public function invalidateCache(User $user): void
    {
        Cache::tags(["user:{$user->id}"])->flush();
    }
    
    /**
     * Invalidate cache untuk semua user.
     */
    public function invalidateAllCache(): void
    {
        Cache::tags(['iam'])->flush();
    }
}
```

### 2.2 IamSimulatorService

Service untuk simulasi permission:

```php
<?php

namespace App\Services\Iam;

use App\Models\User;

class IamSimulatorService
{
    public function __construct(
        protected EffectivePermissionService $effectiveService
    ) {}
    
    /**
     * Simulasi apakah user bisa mengakses permission tertentu.
     */
    public function simulate(User $user, string $permissionName): SimulationResult
    {
        $effective = $this->effectiveService->calculate($user);
        
        $isGranted = in_array($permissionName, $effective->permissions);
        $isDenied = in_array($permissionName, $effective->deniedPermissions);
        
        // Build detailed reason
        $reason = $this->buildReason($user, $permissionName, $effective);
        
        return new SimulationResult(
            user: $user,
            permission: $permissionName,
            granted: $isGranted,
            denied: $isDenied,
            reason: $reason,
            trace: $effective->trace,
            effectivePermissions: $effective,
        );
    }
    
    /**
     * Simulasi bulk: check multiple permissions untuk satu user.
     */
    public function simulateBulk(User $user, array $permissions): array
    {
        return collect($permissions)
            ->mapWithKeys(fn ($perm) => [$perm => $this->simulate($user, $perm)])
            ->toArray();
    }
    
    protected function buildReason(User $user, string $permission, EffectivePermissionResult $effective): string
    {
        // Check deny override
        $denyOverride = IamUserOverride::where('user_id', $user->id)
            ->where('type', 'deny')
            ->active()
            ->whereHas('permission', fn ($q) => $q->where('name', $permission))
            ->first();
        
        if ($denyOverride) {
            return "DENIED via deny override. Reason: \"{$denyOverride->reason}\". "
                 . "Expires: " . ($denyOverride->expires_at ? $denyOverride->expires_at->format('d M Y') : 'Never');
        }
        
        // Check feature flag
        foreach ($effective->disabledFeatures as $flag) {
            // Check if permission is linked to this feature flag
            $linked = IamRoutePermission::whereHas('featureFlag', fn ($q) => $q->where('key', $flag))
                ->whereHas('permission', fn ($q) => $q->where('name', $permission))
                ->exists();
            
            if ($linked) {
                return "DENIED via feature flag '{$flag}' = OFF";
            }
        }
        
        // Check allow override
        $allowOverride = IamUserOverride::where('user_id', $user->id)
            ->where('type', 'allow')
            ->active()
            ->whereHas('permission', fn ($q) => $q->where('name', $permission))
            ->first();
        
        if ($allowOverride) {
            return "GRANTED via allow override. Reason: \"{$allowOverride->reason}\"";
        }
        
        // Check role
        if ($user->hasPermissionTo($permission)) {
            $roles = $user->roles->filter(fn ($role) => $role->hasPermissionTo($permission));
            return "GRANTED via role(s): " . $roles->pluck('name')->join(', ');
        }
        
        return "DENIED — permission not assigned to user's role(s) and no allow override exists";
    }
}
```

### 2.3 IamAuditLogger

```php
<?php

namespace App\Services\Iam;

use App\Models\Iam\IamAuditLog;

class IamAuditLogger
{
    public static function log(
        string $eventType,
        mixed $target = null,
        ?string $description = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?array $metadata = [],
    ): IamAuditLog {
        $actor = auth()->user();
        
        return IamAuditLog::create([
            'actor_id' => $actor?->id,
            'actor_name' => $actor?->name ?? 'System',
            'actor_role' => $actor?->roles->first()?->name ?? 'N/A',
            'event_type' => $eventType,
            'target_type' => $target ? class_basename($target) : null,
            'target_id' => $target?->id,
            'target_name' => $target?->name ?? $target?->display_name ?? null,
            'description' => $description ?? self::generateDescription($eventType, $target),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'metadata' => $metadata,
        ]);
    }
    
    protected static function generateDescription(string $eventType, mixed $target): string
    {
        $actorName = auth()->user()?->name ?? 'System';
        $targetName = $target?->name ?? $target?->display_name ?? 'Unknown';
        
        return match ($eventType) {
            'role.created' => "{$actorName} membuat role baru: {$targetName}",
            'role.updated' => "{$actorName} memperbarui role: {$targetName}",
            'role.deleted' => "{$actorName} menghapus role: {$targetName}",
            'role.permission_synced' => "{$actorName} menyinkronkan permission role: {$targetName}",
            'user.role_assigned' => "{$actorName} meng-assign role ke user: {$targetName}",
            'user.role_revoked' => "{$actorName} me-revoke role dari user: {$targetName}",
            'user.override_added' => "{$actorName} menambahkan override untuk: {$targetName}",
            'user.override_removed' => "{$actorName} menghapus override untuk: {$targetName}",
            'user.scope_changed' => "{$actorName} mengubah data scope: {$targetName}",
            'feature_flag.toggled' => "{$actorName} mengubah feature flag: {$targetName}",
            'session.revoked' => "{$actorName} me-revoke sesi user: {$targetName}",
            'access_request.submitted' => "Access request disubmit oleh: {$targetName}",
            'access_request.approved' => "{$actorName} menyetujui access request: {$targetName}",
            'access_request.rejected' => "{$actorName} menolak access request: {$targetName}",
            default => "{$actorName} melakukan {$eventType} pada {$targetName}",
        };
    }
}
```

---

## 3. Implementasi Livewire Components

### 3.1 IamRoleList (Table Pattern)

```php
<?php

namespace App\Livewire\System\Iam;

use App\Traits\WithCustomPagination;
use App\Traits\WithTableFilter;
use Livewire\Component;
use Spatie\Permission\Models\Role;

class IamRoleList extends Component
{
    use WithCustomPagination, WithTableFilter;
    
    public string $search = '';
    
    protected function filterDefinitions(): array
    {
        return [
            'filter_system' => [
                'type' => 'callback',
                'callback' => function ($query, $value) {
                    $query->whereHas('metadata', fn ($q) => 
                        $q->where('is_system', $value === 'yes')
                    );
                },
            ],
            'filter_level_min' => [
                'type' => 'callback',
                'callback' => function ($query, $value) {
                    $query->whereHas('metadata', fn ($q) => 
                        $q->where('level', '>=', $value)
                    );
                },
            ],
            'filter_level_max' => [
                'type' => 'callback',
                'callback' => function ($query, $value) {
                    $query->whereHas('metadata', fn ($q) => 
                        $q->where('level', '<=', $value)
                    );
                },
            ],
        ];
    }
    
    public function filterFields(): array
    {
        return [
            [
                'key' => 'filter_system',
                'label' => 'System Role',
                'type' => 'select',
                'options' => 'systemOptions',
                'placeholder' => 'Semua',
                'col' => 'col-md-3 col-sm-6',
            ],
            [
                'key' => 'filter_level_min',
                'label' => 'Level Min',
                'type' => 'select',
                'options' => 'levelOptions',
                'placeholder' => 'Min',
                'col' => 'col-md-3 col-sm-6',
            ],
            [
                'key' => 'filter_level_max',
                'label' => 'Level Max',
                'type' => 'select',
                'options' => 'levelOptions',
                'placeholder' => 'Max',
                'col' => 'col-md-3 col-sm-6',
            ],
        ];
    }
    
    public function getSystemOptionsProperty(): array
    {
        return [
            'yes' => 'System Role',
            'no' => 'Custom Role',
        ];
    }
    
    public function getLevelOptionsProperty(): array
    {
        return collect(range(1, 10))
            ->mapWithKeys(fn ($l) => [$l => "Level {$l}"])
            ->toArray();
    }
    
    public function search()
    {
        $query = Role::with(['metadata', 'permissions'])
            ->withCount(['users', 'permissions']);
        
        if ($this->search) {
            $query->where(function ($q) {
                $q->where('name', 'ilike', "%{$this->search}%")
                  ->orWhereHas('metadata', fn ($q) => 
                      $q->where('display_name', 'ilike', "%{$this->search}%")
                  );
            });
        }
        
        return $query;
    }
    
    public function cloneRole(int $roleId): void
    {
        $this->authorize('create', \App\Models\Iam\IamRoleMetadata::class);
        
        $sourceRole = Role::with(['permissions', 'metadata'])->findOrFail($roleId);
        
        $newRole = Role::create([
            'name' => $sourceRole->name . '_copy_' . now()->timestamp,
            'guard_name' => $sourceRole->guard_name,
        ]);
        
        $newRole->syncPermissions($sourceRole->permissions);
        
        $sourceRole->metadata->replicate([
            'role_id', 'is_system', 'created_at', 'updated_at',
        ])->fill([
            'role_id' => $newRole->id,
            'display_name' => $sourceRole->metadata->display_name . ' (Copy)',
            'is_system' => false,
            'created_by' => auth()->id(),
        ])->save();
        
        IamAuditLogger::log('role.created', $newRole, null, null, [
            'cloned_from' => $sourceRole->name,
        ]);
        
        $this->alertMessage('success', 'Role Cloned', 'Role berhasil di-clone.');
    }
    
    public function render()
    {
        return view('livewire.system.iam.iam-role-list', [
            'roles' => $this->search()->paginate($this->perPage),
        ])->layout('layouts.base')
          ->layoutData(['title' => 'IAM Center — Roles']);
    }
}
```

### 3.2 IamAuditLog (Table Pattern)

```php
<?php

namespace App\Livewire\System\Iam;

use App\Models\Iam\IamAuditLog;
use App\Traits\WithCustomPagination;
use App\Traits\WithTableFilter;
use Livewire\Component;

class IamAuditLog extends Component
{
    use WithCustomPagination, WithTableFilter;
    
    public string $search = '';
    
    protected function filterDefinitions(): array
    {
        return [
            'filter_event_type' => ['field' => 'event_type', 'operator' => 'exact'],
            'filter_target_type' => ['field' => 'target_type', 'operator' => 'exact'],
            'filter_actor' => ['field' => 'actor_id', 'operator' => 'exact'],
            'filter_date_from' => [
                'type' => 'callback',
                'callback' => fn ($query, $value) => $query->where('created_at', '>=', $value),
            ],
            'filter_date_to' => [
                'type' => 'callback',
                'callback' => fn ($query, $value) => $query->where('created_at', '<=', $value . ' 23:59:59'),
            ],
        ];
    }
    
    public function filterFields(): array
    {
        return [
            [
                'key' => 'filter_event_type',
                'label' => 'Event Type',
                'type' => 'select',
                'options' => 'eventTypeOptions',
                'placeholder' => 'Semua Event',
                'col' => 'col-md-3 col-sm-6',
            ],
            [
                'key' => 'filter_target_type',
                'label' => 'Target',
                'type' => 'select',
                'options' => 'targetTypeOptions',
                'placeholder' => 'Semua Target',
                'col' => 'col-md-3 col-sm-6',
            ],
            [
                'key' => 'filter_date_from',
                'label' => 'Dari Tanggal',
                'type' => 'date',
                'col' => 'col-md-3 col-sm-6',
            ],
            [
                'key' => 'filter_date_to',
                'label' => 'Sampai Tanggal',
                'type' => 'date',
                'col' => 'col-md-3 col-sm-6',
            ],
        ];
    }
    
    public function search()
    {
        $query = IamAuditLog::with('actor')
            ->orderBy('created_at', 'desc');
        
        if ($this->search) {
            $query->where(function ($q) {
                $q->where('description', 'ilike', "%{$this->search}%")
                  ->orWhere('actor_name', 'ilike', "%{$this->search}%")
                  ->orWhere('target_name', 'ilike', "%{$this->search}%");
            });
        }
        
        return $query;
    }
    
    public function render()
    {
        return view('livewire.system.iam.iam-audit-log', [
            'logs' => $this->search()->paginate($this->perPage),
        ])->layout('layouts.base')
          ->layoutData(['title' => 'IAM Center — Audit Log']);
    }
}
```

---

## 4. Middleware Implementation

### 4.1 IamAccessMiddleware

```php
<?php

namespace App\Http\Middleware;

use App\Services\Iam\EffectivePermissionService;
use App\Services\Iam\IamFeatureFlagService;
use Closure;
use Illuminate\Http\Request;

class IamAccessMiddleware
{
    public function __construct(
        protected EffectivePermissionService $effectiveService,
        protected IamFeatureFlagService $featureFlagService,
    ) {}
    
    public function handle(Request $request, Closure $next, ?string $permission = null)
    {
        $user = $request->user();
        
        if (!$user) {
            abort(403, 'Unauthorized');
        }
        
        // SUPER-ADMIN bypass (level 8+)
        $roleMetadata = $user->roles->first()?->metadata;
        if ($roleMetadata && $roleMetadata->level >= 8) {
            return $next($request);
        }
        
        if ($permission) {
            $effective = $this->effectiveService->calculate($user);
            
            if (!in_array($permission, $effective->permissions)) {
                abort(403, "Anda tidak memiliki izin untuk mengakses resource ini ({$permission}).");
            }
        }
        
        return $next($request);
    }
}
```

### 4.2 Registrasi Middleware

```php
// bootstrap/app.php atau app/Http/Kernel.php
->withMiddleware(function (Middleware $middleware) {
    $middleware->alias([
        'iam.access' => \App\Http\Middleware\IamAccessMiddleware::class,
        'iam.permission' => \App\Http\Middleware\IamAccessMiddleware::class,
    ]);
})
```

---

## 5. Trait HasDataScope

```php
<?php

namespace App\Traits;

use App\Models\Iam\IamUserScope;
use App\Services\Iam\IamScopeService;

trait HasDataScope
{
    /**
     * Apply data scope filtering secara otomatis.
     */
    public function scopeApplyUserScope($query, ?\App\Models\User $user = null)
    {
        $user = $user ?? auth()->user();
        
        if (!$user) {
            return $query;
        }
        
        // SUPER-ADMIN bypass
        $roleMetadata = $user->roles->first()?->metadata;
        if ($roleMetadata && $roleMetadata->level >= 8) {
            return $query;
        }
        
        $scopes = IamUserScope::where('user_id', $user->id)
            ->where('is_active', true)
            ->whereNull('deleted_at')
            ->get()
            ->groupBy('scope_type');
        
        // Jika user tidak punya scope, return unfiltered (backward compatibility)
        if ($scopes->isEmpty()) {
            return $query;
        }
        
        foreach ($scopes as $scopeType => $scopeValues) {
            $values = $scopeValues->pluck('scope_value')->toArray();
            
            match ($scopeType) {
                'wilayah_provinsi' => $query->whereIn($this->getScopeColumn('provinsi_id'), $values),
                'wilayah_kota' => $query->whereIn($this->getScopeColumn('kota_id'), $values),
                'wilayah_kecamatan' => $query->whereIn($this->getScopeColumn('kecamatan_id'), $values),
                'wilayah_kelurahan' => $query->whereIn($this->getScopeColumn('kelurahan_id'), $values),
                'unit_kerja' => $query->whereIn($this->getScopeColumn('unit_kerja_id'), $values),
                default => null,
            };
        }
        
        return $query;
    }
    
    /**
     * Override di model untuk custom column mapping.
     */
    protected function getScopeColumn(string $defaultColumn): string
    {
        $mapping = $this->scopeColumnMapping ?? [];
        return $mapping[$defaultColumn] ?? $defaultColumn;
    }
}
```

---

## 6. Blade Directives

### 6.1 Registrasi Custom Directives

```php
// app/Providers/AppServiceProvider.php atau custom provider

Blade::directive('iamCan', function ($expression) {
    return "<?php if(app(\App\Services\Iam\IamAccessResolverService::class)->canUser(auth()->user(), {$expression})): ?>";
});

Blade::directive('endIamCan', function () {
    return '<?php endif; ?>';
});

Blade::directive('iamFeature', function ($expression) {
    return "<?php if(app(\App\Services\Iam\IamFeatureFlagService::class)->isEnabled({$expression}, auth()->user())): ?>";
});

Blade::directive('endIamFeature', function () {
    return '<?php endif; ?>';
});
```

---

## 7. Routes

```php
// routes/web.php

Route::middleware(['auth:sanctum', 'iam.permission:iam.dashboard'])
    ->prefix('system/iam')
    ->name('system.iam.')
    ->group(function () {
        Route::get('/', IamDashboard::class)->name('dashboard');
        
        // Roles
        Route::get('/roles', IamRoleList::class)->name('roles')
            ->middleware('iam.permission:iam.roles.view');
        Route::get('/roles/{id}', IamRoleDetail::class)->name('roles.detail')
            ->middleware('iam.permission:iam.roles.view');
        
        // Permissions
        Route::get('/permissions', IamPermissionList::class)->name('permissions')
            ->middleware('iam.permission:iam.permissions.view');
        Route::get('/permission-groups', IamPermissionGroupManager::class)->name('permission-groups')
            ->middleware('iam.permission:iam.permissions.manage');
        
        // User Overrides
        Route::get('/overrides', IamUserOverrideManager::class)->name('overrides')
            ->middleware('iam.permission:iam.override.manage');
        Route::get('/overrides/{userId}', IamUserOverrideManager::class)->name('overrides.user')
            ->middleware('iam.permission:iam.override.manage');
        
        // Tools
        Route::get('/matrix', IamPermissionMatrix::class)->name('matrix')
            ->middleware('iam.permission:iam.roles.view');
        Route::get('/simulator', IamAccessSimulator::class)->name('simulator')
            ->middleware('iam.permission:iam.simulator');
        Route::get('/compare', IamRoleComparison::class)->name('compare')
            ->middleware('iam.permission:iam.roles.view');
        
        // Feature Flags
        Route::get('/feature-flags', IamFeatureFlagManager::class)->name('feature-flags')
            ->middleware('iam.permission:iam.feature-flag.manage');
        
        // Sessions & Login
        Route::get('/sessions', IamSessionManager::class)->name('sessions')
            ->middleware('iam.permission:iam.session.manage');
        Route::get('/login-history', IamLoginHistory::class)->name('login-history')
            ->middleware('iam.permission:iam.session.manage');
        
        // Access Requests
        Route::get('/access-requests', IamAccessRequestList::class)->name('access-requests')
            ->middleware('iam.permission:iam.dashboard');
        Route::get('/access-requests/{id}', IamAccessRequestForm::class)->name('access-requests.detail')
            ->middleware('iam.permission:iam.dashboard');
        
        // Audit
        Route::get('/audit', IamAuditLog::class)->name('audit')
            ->middleware('iam.permission:iam.audit.view');
        
        // Settings
        Route::get('/settings', IamSettings::class)->name('settings')
            ->middleware('iam.permission:iam.settings');
    });
```

---

## 8. Scheduled Commands (Cron Jobs)

```php
// app/Console/Kernel.php atau routes/console.php

Schedule::command('iam:expire-overrides')
    ->everyFiveMinutes()
    ->description('Expire overrides yang sudah melewati expires_at');

Schedule::command('iam:scan-unprotected-routes')
    ->daily()
    ->description('Scan route yang belum dipetakan di IAM');

Schedule::command('iam:cleanup-audit-logs')
    ->daily()
    ->description('Cleanup audit logs yang melebihi retention period');
```

### 8.1 IamExpireOverrides Command

```php
<?php

namespace App\Console\Commands\Iam;

use App\Models\Iam\IamUserOverride;
use App\Services\Iam\EffectivePermissionService;
use App\Services\Iam\IamAuditLogger;
use Illuminate\Console\Command;

class IamExpireOverrides extends Command
{
    protected $signature = 'iam:expire-overrides';
    protected $description = 'Deactivate expired permission overrides';
    
    public function handle(EffectivePermissionService $effectiveService): int
    {
        $expired = IamUserOverride::where('is_active', true)
            ->where('expires_at', '<=', now())
            ->whereNull('deleted_at')
            ->get();
        
        foreach ($expired as $override) {
            $override->update(['is_active' => false]);
            
            IamAuditLogger::log(
                'user.override_expired',
                $override,
                "Override {$override->type} untuk permission {$override->permission->name} telah kedaluwarsa",
            );
            
            // Invalidate cache
            $effectiveService->invalidateCache($override->user);
        }
        
        $this->info("Expired {$expired->count()} overrides.");
        
        return Command::SUCCESS;
    }
}
```

---

## 9. Observer Implementation

```php
<?php

namespace App\Observers\Iam;

use App\Models\Iam\IamUserOverride;
use App\Services\Iam\EffectivePermissionService;
use App\Services\Iam\IamNotificationService;

class IamUserOverrideObserver
{
    public function __construct(
        protected EffectivePermissionService $effectiveService,
        protected IamNotificationService $notificationService,
    ) {}
    
    public function created(IamUserOverride $override): void
    {
        $this->effectiveService->invalidateCache($override->user);
        $this->notificationService->notifyOverrideAdded($override);
    }
    
    public function updated(IamUserOverride $override): void
    {
        $this->effectiveService->invalidateCache($override->user);
    }
    
    public function deleted(IamUserOverride $override): void
    {
        $this->effectiveService->invalidateCache($override->user);
        $this->notificationService->notifyOverrideRemoved($override);
    }
}
```

---

## 10. Sprint Implementation Order

| Sprint | Fase | Deliverable | Estimasi |
|--------|------|-------------|----------|
| 6.2.1 | Foundation | Database migrations, models, services dasar | 3 hari |
| 6.2.2 | Core IAM | Role management, permission management, groups | 4 hari |
| 6.2.3 | Override System | User overrides (allow/deny), data scope, effective permission | 5 hari |
| 6.2.4 | IAM Tools | Simulator, role comparison, permission matrix | 4 hari |
| 6.2.5 | Session & Auth | Login history, session manager, feature flags | 3 hari |
| 6.2.6 | Workflow | Access requests, approval flow, notifications | 3 hari |
| 6.2.7 | Polish | Dashboard, audit log, settings, UI polish, testing | 3 hari |

**Total Estimasi: 25 hari kerja**

---

*Dokumen ini berisi panduan implementasi teknis lengkap untuk Module 17 — IAM Center. Semua komponen mengikuti standar project SURVEYOR.*
