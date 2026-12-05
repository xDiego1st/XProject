<?php

declare(strict_types=1);

namespace App\Extensions\VisitorAndShortUrl;

use App\Models\User;
use App\Platform\Contracts\PlatformExtensionContract;
use App\Platform\Contracts\RegisteredFileManifestRegistry;
use App\Platform\Iam\FeatureFlagService;
use App\Services\ShortUrlService;

class ShortUrlExtension implements PlatformExtensionContract
{
    public function key(): string
    {
        return 'short_urls';
    }

    public function isEnabled(?User $user = null): bool
    {
        if (! (bool) config('platform.extensions.short_urls.enabled', true)) {
            return false;
        }

        $resolvedUser = $user ?? auth()->user();

        return app(FeatureFlagService::class)->isEnabled(
            'module.short_urls',
            $resolvedUser instanceof User ? $resolvedUser : null
        );
    }

    /**
     * @return array<int, string|array<string, mixed>>
     */
    public function permissions(): array
    {
        return [
            [
                'name' => 'short_urls.view',
                'display_name' => 'Lihat Daftar Tautan Pendek',
                'module' => 'short_urls',
                'action' => 'view',
            ],
            [
                'name' => 'short_urls.manage',
                'display_name' => 'Kelola & Buat Tautan Pendek',
                'module' => 'short_urls',
                'action' => 'manage',
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function sidebarItems(): array
    {
        return [];
    }

    public function registerFileManifests(RegisteredFileManifestRegistry $registry): void
    {
        // Short URLs extension stores relational redirect mappings only.
    }

    public function boot(): void
    {
        if (! app()->bound(ShortUrlService::class)) {
            app()->singleton(ShortUrlService::class);
        }
    }
}
