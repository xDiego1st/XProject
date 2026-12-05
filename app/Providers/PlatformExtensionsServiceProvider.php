<?php

declare(strict_types=1);

namespace App\Providers;

use App\Platform\Contracts\PlatformExtensionContract;
use App\Platform\Contracts\RegisteredFileManifestRegistry;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

class PlatformExtensionsServiceProvider extends ServiceProvider
{
    /**
     * @var array<int, PlatformExtensionContract|class-string<PlatformExtensionContract>>
     */
    protected array $extensions = [];

    /**
     * @var array<int, string|array<string, mixed>>
     */
    protected array $mergedPermissions = [];

    /**
     * @var array<int, array<string, mixed>>
     */
    protected array $mergedSidebarItems = [];

    public function registerExtension(PlatformExtensionContract|string $extension): void
    {
        $this->extensions[] = $extension;
    }

    /**
     * @return array<int, string|array<string, mixed>>
     */
    public function permissions(): array
    {
        return $this->mergedPermissions;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function sidebarItems(): array
    {
        return $this->mergedSidebarItems;
    }

    /**
     * Register extension services.
     */
    public function register(): void
    {
        $this->app->instance(self::class, $this);
    }

    /**
     * Bootstrap enabled platform extensions and their migrations.
     */
    public function boot(): void
    {
        $this->loadExtensionMigrations();
        $this->bootRegisteredExtensions();
    }

    protected function loadExtensionMigrations(): void
    {
        $extensions = config('platform.extensions', []);

        foreach ($extensions as $key => $settings) {
            if (! (bool) ($settings['enabled'] ?? false)) {
                continue;
            }

            $migrationPath = database_path("migrations/extensions/{$key}");
            if (is_dir($migrationPath)) {
                $this->loadMigrationsFrom($migrationPath);
            }
        }
    }

    protected function bootRegisteredExtensions(): void
    {
        $manifestRegistry = $this->app->make(RegisteredFileManifestRegistry::class);

        $candidates = $this->extensions;

        foreach (config('platform.extensions', []) as $settings) {
            if (! empty($settings['class']) && is_string($settings['class'])) {
                $candidates[] = $settings['class'];
            }
        }

        foreach ($this->app->tagged('platform.extensions') as $taggedExtension) {
            $candidates[] = $taggedExtension;
        }

        $bootedKeys = [];

        foreach ($candidates as $candidate) {
            $extension = $this->resolveExtension($candidate);
            $key = $extension->key();

            if (isset($bootedKeys[$key])) {
                continue;
            }

            // Tier 1 (config/platform.php) controls structural boot so Tier 2 FeatureFlag
            // targeted rollouts (per-user / per-role) can be evaluated at request time.
            $configEnabled = (bool) config("platform.extensions.{$key}.enabled", true);
            if (! $configEnabled) {
                continue;
            }

            $bootedKeys[$key] = true;

            $this->mergedPermissions = array_merge($this->mergedPermissions, $extension->permissions());
            $this->mergedSidebarItems = array_merge($this->mergedSidebarItems, $extension->sidebarItems());

            $extension->registerFileManifests($manifestRegistry);
            $extension->boot();
        }
    }

    /**
     * @param  PlatformExtensionContract|class-string<PlatformExtensionContract>  $extension
     */
    protected function resolveExtension(PlatformExtensionContract|string $extension): PlatformExtensionContract
    {
        if ($extension instanceof PlatformExtensionContract) {
            return $extension;
        }

        $instance = $this->app->make($extension);

        if (! $instance instanceof PlatformExtensionContract) {
            throw new InvalidArgumentException(sprintf(
                'Platform extension [%s] must implement %s.',
                $extension,
                PlatformExtensionContract::class
            ));
        }

        return $instance;
    }
}
