<?php

declare(strict_types=1);

namespace App\Extensions\ImportExport\Reconcilers;

use App\Platform\Contracts\LookupReconciliationContract;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

class RoleLookupReconciler implements LookupReconciliationContract
{
    public function key(): string
    {
        return 'roles';
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array{matched: bool, resolved_value: mixed, candidates: array<int, array<string, mixed>>}
     */
    public function reconcile(mixed $rawValue, array $context = []): array
    {
        $raw = trim((string) $rawValue);
        if ($raw === '' || ! Schema::hasTable('roles')) {
            return [
                'matched' => false,
                'resolved_value' => null,
                'candidates' => [],
            ];
        }

        $overrides = is_array($context['overrides'] ?? null) ? $context['overrides'] : [];
        $overrideKey = strtolower($raw);
        if (isset($overrides[$overrideKey]) && is_string($overrides[$overrideKey]) && $overrides[$overrideKey] !== '') {
            return [
                'matched' => true,
                'resolved_value' => $overrides[$overrideKey],
                'candidates' => [],
            ];
        }

        $roles = Role::query()->orderByDesc('level')->orderBy('name')->get(['id', 'name', 'level']);
        $normalizedInput = strtolower(str_replace(['_', ' '], '-', $raw));

        foreach ($roles as $role) {
            $nameLower = strtolower((string) $role->name);
            $metaLabel = strtolower((string) config("roles.{$role->name}.label", ''));
            if ($nameLower === strtolower($raw) || $nameLower === $normalizedInput || ($metaLabel !== '' && $metaLabel === strtolower($raw))) {
                return [
                    'matched' => true,
                    'resolved_value' => $role->name,
                    'candidates' => [],
                ];
            }
        }

        $candidates = [];
        foreach ($roles as $role) {
            similar_text(strtolower((string) $role->name), $normalizedInput, $percent);
            if ($percent >= 45.0) {
                $candidates[] = [
                    'value' => (string) $role->name,
                    'label' => "{$role->name} (Lv. ".(int) ($role->level ?? 10).')',
                    'score' => round($percent, 1),
                ];
            }
        }

        usort($candidates, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        return [
            'matched' => false,
            'resolved_value' => null,
            'candidates' => array_slice($candidates, 0, 5),
        ];
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public function lookupOptions(string $scopeKey = ''): array
    {
        if (! Schema::hasTable('roles')) {
            return [];
        }

        return Role::query()
            ->orderByDesc('level')
            ->orderBy('name')
            ->get(['name', 'level'])
            ->map(static fn (Role $r): array => [
                'value' => (string) $r->name,
                'label' => "{$r->name} (Lv. ".(int) ($r->level ?? 10).')',
            ])
            ->values()
            ->all();
    }
}
