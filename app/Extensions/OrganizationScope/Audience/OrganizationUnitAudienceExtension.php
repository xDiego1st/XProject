<?php

declare(strict_types=1);

namespace App\Extensions\OrganizationScope\Audience;

use App\Extensions\OrganizationScope\Models\OrganizationUnit;
use App\Models\User;
use App\Platform\Contracts\NotificationAudienceExtensionContract;
use App\Platform\Iam\IamUserScope;
use Illuminate\Support\Facades\Schema;

class OrganizationUnitAudienceExtension implements NotificationAudienceExtensionContract
{
    public function key(): string
    {
        return 'organization_unit';
    }

    public function label(): string
    {
        return 'Anggota Unit Organisasi (Hierarkis)';
    }

    /**
     * Resolve all active users scoped to the specified organization unit(s) and optionally their descendant units.
     *
     * @param  array<string, mixed>  $criteria
     * @return iterable<int, User>
     */
    public function resolveRecipients(array $criteria = []): iterable
    {
        if (! Schema::hasTable('organization_units') || ! Schema::hasTable('iam_user_scopes')) {
            return [];
        }

        $unitCodes = array_values(array_filter(array_map('strval', (array) ($criteria['unit_codes'] ?? []))));
        $unitIds = array_values(array_filter(array_map('intval', (array) ($criteria['unit_ids'] ?? []))));
        $includeDescendants = (bool) ($criteria['include_descendants'] ?? true);

        if ($unitCodes === [] && $unitIds === []) {
            return [];
        }

        $seedUnits = OrganizationUnit::query()
            ->active()
            ->where(function ($query) use ($unitCodes, $unitIds): void {
                if ($unitCodes !== []) {
                    $query->orWhereIn('code', $unitCodes);
                }
                if ($unitIds !== []) {
                    $query->orWhereIn('id', $unitIds);
                }
            })
            ->get();

        if ($seedUnits->isEmpty()) {
            return [];
        }

        $targetUnitIds = [];
        foreach ($seedUnits as $unit) {
            if ($includeDescendants) {
                $targetUnitIds = array_merge($targetUnitIds, $unit->selfAndDescendantIds(onlyActive: true));
            } else {
                $targetUnitIds[] = (int) $unit->id;
            }
        }
        $targetUnitIds = array_values(array_unique($targetUnitIds));

        $targetCodes = OrganizationUnit::query()
            ->whereIn('id', $targetUnitIds)
            ->pluck('code')
            ->map(static fn (mixed $c): string => (string) $c)
            ->all();

        $scopeMatches = array_values(array_unique(array_merge(
            $targetCodes,
            array_map('strval', $targetUnitIds)
        )));

        $userIds = IamUserScope::query()
            ->active()
            ->where('scope_type', IamUserScope::TYPE_ORGANIZATION_UNIT)
            ->whereIn('scope_value', $scopeMatches)
            ->pluck('user_id')
            ->unique()
            ->filter()
            ->values()
            ->all();

        if ($userIds === []) {
            return [];
        }

        return User::query()
            ->whereIn('id', $userIds)
            ->where(function ($q): void {
                $q->where('status_account', 1)->orWhereNull('status_account');
            })
            ->orderBy('id')
            ->get();
    }
}
