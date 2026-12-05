<?php

declare(strict_types=1);

namespace App\Platform\Announcements;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AnnouncementService
{
    public const CACHE_VERSION_KEY = 'platform:announcements:version';

    public const CACHE_TTL_SECONDS = 300;

    private static function tableExists(string $table): bool
    {
        $conn = DB::getDefaultConnection();

        /** @var array<string, bool> $tables */
        $tables = Cache::remember('platform:schema:tables:'.$conn, 300, static function (): array {
            try {
                return array_fill_keys(
                    array_map('strtolower', Schema::getTableListing(schemaQualified: false)),
                    true
                );
            } catch (\Throwable) {
                return [];
            }
        });

        if ($tables === []) {
            return Schema::hasTable($table);
        }

        return isset($tables[strtolower($table)]);
    }

    public function cacheVersion(): int
    {
        return max(1, (int) Cache::get(self::CACHE_VERSION_KEY, 1));
    }

    public function invalidateCache(): void
    {
        Cache::forever(self::CACHE_VERSION_KEY, $this->cacheVersion() + 1);
    }

    /**
     * Fetch active, scheduled, role-matched, non-dismissed announcements for the given user.
     *
     * @return Collection<int, SystemAnnouncement>
     */
    public function activeForUser(?User $user): Collection
    {
        if (! $user instanceof User) {
            return collect();
        }

        if (! self::tableExists('system_announcements')) {
            return collect();
        }

        $cacheKey = 'platform:announcements:active:rows:v'.$this->cacheVersion();
        /** @var array<int, array<string, mixed>> $cachedRows */
        $cachedRows = Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, static function (): array {
            return SystemAnnouncement::query()
                ->currentlyActive()
                ->orderByDesc('created_at')
                ->limit(10)
                ->get()
                ->map(static fn (SystemAnnouncement $model): array => $model->getAttributes())
                ->all();
        });

        if (! is_array($cachedRows) || $cachedRows === []) {
            return collect();
        }

        $active = collect($cachedRows)->map(static function (array $attributes): SystemAnnouncement {
            $instance = new SystemAnnouncement;

            return $instance->newFromBuilder($attributes);
        });

        $dismissedIds = self::tableExists('system_announcement_dismissals')
            ? DB::table('system_announcement_dismissals')
                ->where('user_id', $user->id)
                ->whereIn('announcement_id', $active->pluck('id')->all())
                ->pluck('announcement_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all()
            : [];

        $dismissedLookup = array_flip($dismissedIds);
        $userRoles = array_map('strtoupper', $user->getRoleNames()->all());

        return $active->filter(static function (SystemAnnouncement $item) use ($dismissedLookup, $userRoles): bool {
            if (! $item->isCurrentlyScheduled()) {
                return false;
            }

            if ($item->is_dismissible && isset($dismissedLookup[(int) $item->id])) {
                return false;
            }

            $targets = array_values(array_filter(array_map(
                static fn (mixed $r): string => strtoupper(trim((string) $r)),
                (array) ($item->target_roles ?? [])
            )));

            if ($targets === []) {
                return true;
            }

            return array_intersect($userRoles, $targets) !== [];
        })->values();
    }

    public function dismiss(User $user, int $announcementId): bool
    {
        if (! Schema::hasTable('system_announcements') || ! Schema::hasTable('system_announcement_dismissals')) {
            return false;
        }

        $announcement = SystemAnnouncement::query()->find($announcementId);
        if (! $announcement instanceof SystemAnnouncement || ! $announcement->is_dismissible) {
            return false;
        }

        DB::table('system_announcement_dismissals')->updateOrInsert(
            [
                'announcement_id' => $announcement->id,
                'user_id' => $user->id,
            ],
            [
                'dismissed_at' => now(),
            ]
        );

        return true;
    }
}
