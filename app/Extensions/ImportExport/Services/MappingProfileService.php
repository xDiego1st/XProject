<?php

declare(strict_types=1);

namespace App\Extensions\ImportExport\Services;

use App\Extensions\ImportExport\DTO\FieldSchemaRegistry;
use App\Extensions\ImportExport\Models\ImportMappingProfile;
use App\Extensions\ImportExport\Models\ImportMappingProfileVersion;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MappingProfileService
{
    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function listProfilesForActor(
        string $adapterKey,
        User $actor,
        string $scopeKey,
        string $currentSchemaFingerprint
    ): Collection {
        $query = ImportMappingProfile::query()
            ->with('latestVersion')
            ->where('adapter_key', $adapterKey)
            ->where('is_active', true)
            ->orderByDesc('updated_at');

        if (! $actor->hasRole('SUPER-ADMIN')) {
            $query->where(function ($q) use ($actor): void {
                $q->where('created_by', $actor->id)->orWhereNull('created_by');
            });
        }

        return $query->get()
            ->filter(function (ImportMappingProfile $profile) use ($actor, $scopeKey): bool {
                if ($actor->hasRole('SUPER-ADMIN')) {
                    return true;
                }
                $opts = (array) ($profile->latestVersion?->options ?? []);
                $visibility = (string) ($opts['visibility_scope'] ?? 'private');
                $ownerId = (int) ($profile->created_by ?? 0);
                $profScope = (string) ($opts['scope_key'] ?? '');

                return $visibility === 'global'
                    || ($visibility === 'scope' && $profScope === $scopeKey)
                    || $ownerId === (int) $actor->id;
            })
            ->values()
            ->map(function (ImportMappingProfile $profile) use ($currentSchemaFingerprint): array {
                $version = $profile->latestVersion;
                $opts = (array) ($version?->options ?? []);
                $fp = (string) ($opts['schema_fingerprint'] ?? '');
                $isCompatible = $version !== null && ($fp === '' || $fp === $currentSchemaFingerprint);

                return [
                    'id' => $profile->id,
                    'name' => $profile->name,
                    'description' => $profile->description,
                    'visibility_scope' => (string) ($opts['visibility_scope'] ?? 'private'),
                    'usage_count' => (int) ($opts['usage_count'] ?? 0),
                    'active_version_id' => $version?->id,
                    'version_number' => $version?->version_number ?? 1,
                    'header_row' => (int) ($opts['header_row'] ?? 1),
                    'is_compatible' => $isCompatible,
                    'schema_fingerprint' => $fp,
                    'header_signature' => (array) ($opts['header_signature'] ?? []),
                    'column_mappings' => (array) ($version?->mappings ?? []),
                ];
            });
    }

    /**
     * @param  array<int, string>  $normalizedHeaders
     * @return array{profile_id: int, version_id: int, name: string, overlap_pct: int, version: ImportMappingProfileVersion}|null
     */
    public function findBestMatchingProfile(
        string $adapterKey,
        array $normalizedHeaders,
        User $actor,
        string $scopeKey,
        string $currentSchemaFingerprint
    ): ?array {
        $cleanHeaders = array_values(array_unique(array_filter($normalizedHeaders)));
        if ($cleanHeaders === []) {
            return null;
        }

        $profiles = $this->listProfilesForActor($adapterKey, $actor, $scopeKey, $currentSchemaFingerprint);
        $best = null;
        $bestOverlap = 0;

        foreach ($profiles as $p) {
            if (! $p['is_compatible'] || empty($p['active_version_id'])) {
                continue;
            }

            $sig = array_values(array_unique(array_filter((array) $p['header_signature'])));
            if ($sig === []) {
                continue;
            }

            $intersect = count(array_intersect($cleanHeaders, $sig));
            $overlapPct = (int) round(($intersect / max(1, count($sig))) * 100);

            if ($overlapPct >= 70 && $overlapPct > $bestOverlap) {
                $version = ImportMappingProfileVersion::find($p['active_version_id']);
                if ($version !== null) {
                    $bestOverlap = $overlapPct;
                    $best = [
                        'profile_id' => (int) $p['id'],
                        'version_id' => (int) $p['active_version_id'],
                        'name' => (string) $p['name'],
                        'overlap_pct' => $overlapPct,
                        'version' => $version,
                    ];
                }
            }
        }

        return $best;
    }

    /**
     * @param  array<int, array<string, mixed>>  $columnMappings
     */
    public function saveProfile(
        string $adapterKey,
        string $name,
        ?string $description,
        string $visibilityScope,
        User $actor,
        string $scopeKey,
        FieldSchemaRegistry $schema,
        int $headerRow,
        array $columnMappings
    ): ImportMappingProfile {
        if ($visibilityScope === 'global' && ! $actor->hasRole('SUPER-ADMIN')) {
            $visibilityScope = 'scope';
        }

        $headerSignature = array_values(array_unique(array_filter(array_map(
            static fn (array $m): string => (string) ($m['normalized_header'] ?? ''),
            $columnMappings
        ))));

        return DB::transaction(function () use (
            $adapterKey,
            $name,
            $description,
            $visibilityScope,
            $actor,
            $scopeKey,
            $schema,
            $headerRow,
            $headerSignature,
            $columnMappings
        ): ImportMappingProfile {
            $profile = ImportMappingProfile::firstOrCreate(
                [
                    'adapter_key' => $adapterKey,
                    'name' => trim($name),
                    'created_by' => $actor->id,
                ],
                [
                    'description' => $description,
                    'is_active' => true,
                ]
            );

            $nextVersion = ((int) $profile->versions()->max('version_number')) + 1;

            ImportMappingProfileVersion::create([
                'profile_id' => $profile->id,
                'version_number' => $nextVersion,
                'mappings' => array_values($columnMappings),
                'options' => [
                    'schema_fingerprint' => $schema->fingerprint(),
                    'header_row' => max(1, $headerRow),
                    'header_signature' => $headerSignature,
                    'visibility_scope' => $visibilityScope,
                    'scope_key' => $scopeKey,
                    'usage_count' => 1,
                    'last_used_at' => now()->toIso8601String(),
                ],
                'created_by' => $actor->id,
            ]);

            if ($description !== null) {
                $profile->update(['description' => $description]);
            }

            return $profile->fresh(['latestVersion']);
        });
    }

    public function markProfileUsed(ImportMappingProfile $profile): void
    {
        $latest = $profile->latestVersion;
        if ($latest !== null) {
            $opts = (array) ($latest->options ?? []);
            $opts['usage_count'] = ((int) ($opts['usage_count'] ?? 0)) + 1;
            $opts['last_used_at'] = now()->toIso8601String();
            $latest->update(['options' => $opts]);
        }
        $profile->touch();
    }
}
