<?php

declare(strict_types=1);

namespace App\Platform\Iam;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\PermissionRegistrar;

/**
 * Driver-agnostic versioned cache manager for IAM & Feature Flags.
 * Never uses Cache::tags() so invalidation works identically across array, file, database, and redis drivers.
 */
final class IamCacheManager
{
    public const GLOBAL_VERSION_KEY = 'iam:global_version';

    public const FEATURE_FLAG_VERSION_KEY = 'iam:ff:version';

    public const MENU_VERSION_KEY = 'iam:menu:version';

    public static function globalVersion(): int
    {
        return max(1, (int) Cache::get(self::GLOBAL_VERSION_KEY, 1));
    }

    public static function userVersion(int|string $userId): int
    {
        return max(1, (int) Cache::get(self::userVersionKey($userId), 1));
    }

    public static function featureFlagVersion(): int
    {
        return max(1, (int) Cache::get(self::FEATURE_FLAG_VERSION_KEY, 1));
    }

    public static function menuVersion(): int
    {
        return max(1, (int) Cache::get(self::MENU_VERSION_KEY, 1));
    }

    public static function userEffectiveKey(int|string $userId): string
    {
        return sprintf(
            'iam:v%d:u:%s:v%d:effective',
            self::globalVersion(),
            (string) $userId,
            self::userVersion($userId)
        );
    }

    public static function userDisabledFlagsKey(int|string $userId): string
    {
        return sprintf(
            'iam:v%d:ff:v%d:u:%s:v%d:disabled',
            self::globalVersion(),
            self::featureFlagVersion(),
            (string) $userId,
            self::userVersion($userId)
        );
    }

    public static function featureFlagsCatalogKey(): string
    {
        return sprintf(
            'iam:v%d:ff:v%d:catalog',
            self::globalVersion(),
            self::featureFlagVersion()
        );
    }

    public static function roleMenuPermissionsKey(int|string $roleId): string
    {
        return sprintf(
            'iam:v%d:menu:v%d:role:%s',
            self::globalVersion(),
            self::menuVersion(),
            (string) $roleId
        );
    }

    public static function routePermissionsMapKey(): string
    {
        return sprintf(
            'iam:v%d:route_permissions',
            self::globalVersion()
        );
    }

    public static function invalidateUser(User|int|string $user): void
    {
        $userId = $user instanceof User ? $user->getKey() : $user;
        $key = self::userVersionKey($userId);
        $next = self::userVersion($userId) + 1;
        Cache::forever($key, $next);

        // Also clear legacy key if any code reads it
        $legacyVersion = (int) Cache::get('iam:auth:global_version', 1);
        Cache::forget("iam:auth:v{$legacyVersion}:user_{$userId}");
    }

    public static function invalidateAll(): void
    {
        Cache::forever(self::GLOBAL_VERSION_KEY, self::globalVersion() + 1);
        Cache::forever(self::FEATURE_FLAG_VERSION_KEY, self::featureFlagVersion() + 1);
        Cache::forever(self::MENU_VERSION_KEY, self::menuVersion() + 1);
        Cache::forever('iam:auth:global_version', max(1, (int) Cache::get('iam:auth:global_version', 1)) + 1);

        try {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        } catch (\Throwable) {
            // Safe ignore if Spatie registrar is not bound yet
        }
    }

    public static function invalidateFeatureFlags(): void
    {
        Cache::forever(self::FEATURE_FLAG_VERSION_KEY, self::featureFlagVersion() + 1);
        Cache::forever(self::GLOBAL_VERSION_KEY, self::globalVersion() + 1);
    }

    public static function invalidateMenus(): void
    {
        Cache::forever(self::MENU_VERSION_KEY, self::menuVersion() + 1);
    }

    private static function userVersionKey(int|string $userId): string
    {
        return 'iam:user_version:'.(string) $userId;
    }
}
