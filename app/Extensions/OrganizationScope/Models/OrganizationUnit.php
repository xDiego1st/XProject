<?php

declare(strict_types=1);

namespace App\Extensions\OrganizationScope\Models;

use App\Extensions\OrganizationScope\Services\OrganizationScopeService;
use App\Extensions\OrganizationScope\Traits\HasDataScope;
use App\Models\User;
use App\Platform\Audit\AuditableModel;
use App\Platform\Iam\IamUserScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class OrganizationUnit extends Model
{
    use AuditableModel;
    use HasDataScope;
    use HasFactory;
    use SoftDeletes;

    /**
     * Map organization_unit user scope directly onto this model's primary key (`id`).
     *
     * @var array<string, string>
     */
    protected array $scopeColumnMapping = [
        IamUserScope::TYPE_ORGANIZATION_UNIT => 'id',
    ];

    public const TYPES = [
        'organization' => 'Organisasi / Holding',
        'division' => 'Divisi / Direktorat',
        'department' => 'Departemen',
        'branch' => 'Cabang / Kantor Wilayah',
        'unit' => 'Unit Kerja',
        'team' => 'Tim / Sub-Unit',
    ];

    protected $table = 'organization_units';

    protected $fillable = [
        'parent_id',
        'code',
        'name',
        'type',
        'is_active',
        'metadata',
        'created_by',
    ];

    protected $attributes = [
        'type' => 'unit',
        'is_active' => true,
    ];

    protected $casts = [
        'parent_id' => 'integer',
        'is_active' => 'boolean',
        'metadata' => 'array',
        'created_by' => 'integer',
    ];

    protected static function booted(): void
    {
        $invalidateAll = static function (): void {
            if (app()->bound(OrganizationScopeService::class)) {
                app(OrganizationScopeService::class)->invalidateAll();
            } else {
                (new OrganizationScopeService)->invalidateAll();
            }
        };

        static::saved($invalidateAll);
        static::deleted($invalidateAll);
        static::restored($invalidateAll);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('name');
    }

    public function activeChildren(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')
            ->where('is_active', true)
            ->orderBy('name');
    }

    public function scopes(): HasMany
    {
        return $this->hasMany(IamUserScope::class, 'scope_value', 'code')
            ->where('scope_type', IamUserScope::TYPE_ORGANIZATION_UNIT);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeRoots(Builder $query): Builder
    {
        return $query->whereNull('parent_id');
    }

    /**
     * Resolve all descendant unit IDs using a single O(N) query with cycle protection.
     *
     * @return array<int, int>
     */
    public function descendantIds(bool $includeSelf = false, bool $onlyActive = false): array
    {
        $selfId = (int) $this->getKey();
        if ($selfId <= 0) {
            return [];
        }

        $rows = static::query()
            ->select(['id', 'parent_id', 'is_active'])
            ->get();

        $childrenMap = [];
        $activeMap = [];

        foreach ($rows as $row) {
            $id = (int) $row->id;
            $parentId = $row->parent_id !== null ? (int) $row->parent_id : null;
            $activeMap[$id] = (bool) $row->is_active;

            if ($parentId !== null) {
                $childrenMap[$parentId][] = $id;
            }
        }

        if ($onlyActive && ! ($activeMap[$selfId] ?? false)) {
            return [];
        }

        $result = $includeSelf ? [$selfId] : [];
        $visited = [$selfId => true];
        $queue = $childrenMap[$selfId] ?? [];

        while ($queue !== []) {
            $currentId = array_shift($queue);
            if ($currentId === null || isset($visited[$currentId])) {
                continue;
            }

            $visited[$currentId] = true;

            if ($onlyActive && ! ($activeMap[$currentId] ?? false)) {
                continue;
            }

            $result[] = $currentId;

            foreach ($childrenMap[$currentId] ?? [] as $childId) {
                if (! isset($visited[$childId])) {
                    $queue[] = $childId;
                }
            }
        }

        return array_values(array_unique($result));
    }

    /**
     * @return array<int, int>
     */
    public function selfAndDescendantIds(bool $onlyActive = false): array
    {
        return $this->descendantIds(includeSelf: true, onlyActive: $onlyActive);
    }

    public function wouldCreateCycle(?int $candidateParentId): bool
    {
        if ($candidateParentId === null || $candidateParentId <= 0) {
            return false;
        }

        $selfId = (int) $this->getKey();
        if ($selfId <= 0) {
            return false;
        }

        if ($candidateParentId === $selfId) {
            return true;
        }

        return in_array($candidateParentId, $this->descendantIds(includeSelf: false, onlyActive: false), true);
    }
}
