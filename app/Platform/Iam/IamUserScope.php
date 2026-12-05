<?php

declare(strict_types=1);

namespace App\Platform\Iam;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;

class IamUserScope extends Model
{
    use SoftDeletes;

    public const TYPE_ORGANIZATION_UNIT = 'organization_unit';

    public const TYPE_DEPARTMENT = 'department';

    public const TYPE_BRANCH = 'branch';

    public const TYPE_PROJECT_CODE = 'project_code';

    public const TYPE_UNIT_KERJA = 'unit_kerja';

    protected $table = 'iam_user_scopes';

    protected $fillable = [
        'user_id',
        'scope_type',
        'scope_value',
        'scope_label',
        'is_active',
        'granted_by',
        'reason',
        'metadata',
    ];

    protected $attributes = [
        'scope_type' => self::TYPE_ORGANIZATION_UNIT,
        'is_active' => true,
    ];

    protected $casts = [
        'user_id' => 'integer',
        'granted_by' => 'integer',
        'is_active' => 'boolean',
        'metadata' => 'array',
    ];

    protected static function booted(): void
    {
        $invalidateUserScopeCache = static function (self $scope): void {
            if (! $scope->user_id) {
                return;
            }

            $key = 'org_scope:user_version:'.(string) $scope->user_id;
            $next = max(1, (int) Cache::get($key, 1)) + 1;
            Cache::forever($key, $next);
        };

        static::saved($invalidateUserScopeCache);
        static::deleted($invalidateUserScopeCache);
        static::restored($invalidateUserScopeCache);
    }

    /**
     * Allowlisted scope_type values across the platform.
     *
     * @return array<string, string>
     */
    public static function allowedScopeTypes(): array
    {
        return [
            self::TYPE_ORGANIZATION_UNIT => 'Unit Organisasi',
            self::TYPE_DEPARTMENT => 'Departemen / Divisi',
            self::TYPE_BRANCH => 'Cabang / Lokasi',
            self::TYPE_PROJECT_CODE => 'Kode Proyek',
            self::TYPE_UNIT_KERJA => 'Unit Kerja',
        ];
    }

    public static function isAllowedScopeType(string $type): bool
    {
        return array_key_exists($type, self::allowedScopeTypes());
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function grantedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOfType(Builder $query, string $scopeType): Builder
    {
        return $query->where('scope_type', $scopeType);
    }

    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }
}
