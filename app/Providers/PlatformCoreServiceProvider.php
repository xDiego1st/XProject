<?php

declare(strict_types=1);

namespace App\Providers;

use App\Http\Middleware\EnforceMenuRouteAccess;
use App\Http\Middleware\EnsureUserProfileIsComplete;
use App\Http\Middleware\FeatureFlagMiddleware;
use App\Http\Middleware\IamAccessMiddleware;
use App\Models\DinamisForm\FormAnswer;
use App\Models\ScheduledTaskLog;
use App\Models\SystemManagement;
use App\Models\User;
use App\Platform\Announcements\AnnouncementService;
use App\Platform\Announcements\SystemAnnouncement;
use App\Platform\Contracts\CustomFieldTypeRegistry;
use App\Platform\Contracts\DashboardWidgetRegistry;
use App\Platform\Contracts\FileScannerContract;
use App\Platform\Contracts\RegisteredFileManifestRegistry;
use App\Platform\Contracts\ReportSourceRegistry;
use App\Platform\Contracts\SidebarCounterRegistry;
use App\Platform\Iam\FeatureFlagService;
use App\Platform\Iam\IamSimulatorService;
use App\Platform\Iam\SudoModeService;
use App\Platform\Iam\UnifiedAuthorizationService;
use App\Platform\Search\GlobalSearchRegistry;
use App\Platform\Search\Providers\AuditCorrelationSearchProvider;
use App\Platform\Search\Providers\MenuSearchProvider;
use App\Platform\Search\Providers\UserSearchProvider;
use App\Platform\Settings\TypedWebSettingsRepository;
use App\Platform\Settings\UserPreferenceService;
use App\Platform\Storage\CloudStorageManager;
use App\Platform\Storage\DefaultFileScanner;
use App\Platform\Storage\StorageFilesystemBridge;
use App\Platform\System\Backup\Backup;
use App\Platform\System\Database\DbMonitorSnapshot;
use App\Platform\UI\Widgets\AuditOverviewWidget;
use App\Platform\UI\Widgets\QueueHealthWidget;
use App\Platform\UI\Widgets\SecurityPostureWidget;
use App\Platform\UI\Widgets\UserStatsWidget;
use App\Policies\AuditTrailPolicy;
use App\Policies\BackupPolicy;
use App\Policies\DatabaseMonitorPolicy;
use App\Policies\FormAnswerPolicy;
use App\Policies\HealthPolicy;
use App\Policies\MaintenancePolicy;
use App\Policies\MediaPolicy;
use App\Policies\NotificationCenterPolicy;
use App\Policies\PagePolicy;
use App\Policies\QueueMonitorPolicy;
use App\Policies\ScheduledTaskLogPolicy;
use App\Policies\SchedulerMonitorPolicy;
use App\Policies\SecurityCenterPolicy;
use App\Policies\StoragePolicy;
use App\Policies\SystemAnnouncementPolicy;
use App\Policies\SystemManagementPolicy;
use App\Policies\SystemSettingPolicy;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class PlatformCoreServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected array $policies = [
        FormAnswer::class => FormAnswerPolicy::class,
        User::class => UserPolicy::class,
        Media::class => MediaPolicy::class,
        QueueMonitorPolicy::class => QueueMonitorPolicy::class,
        NotificationCenterPolicy::class => NotificationCenterPolicy::class,
        SchedulerMonitorPolicy::class => SchedulerMonitorPolicy::class,
        DatabaseMonitorPolicy::class => DatabaseMonitorPolicy::class,
        DbMonitorSnapshot::class => DatabaseMonitorPolicy::class,
        SecurityCenterPolicy::class => SecurityCenterPolicy::class,
        SystemManagement::class => SystemManagementPolicy::class,
        StoragePolicy::class => StoragePolicy::class,
        AuditTrailPolicy::class => AuditTrailPolicy::class,
        MaintenancePolicy::class => MaintenancePolicy::class,
        SystemSettingPolicy::class => SystemSettingPolicy::class,
        ScheduledTaskLog::class => ScheduledTaskLogPolicy::class,
        Backup::class => BackupPolicy::class,
        HealthPolicy::class => HealthPolicy::class,
        SystemAnnouncement::class => SystemAnnouncementPolicy::class,
    ];

    /**
     * Register core platform singletons and contracts.
     */
    public function register(): void
    {
        $this->app->singleton(RegisteredFileManifestRegistry::class);
        $this->app->singleton(SidebarCounterRegistry::class);
        $this->app->singleton(DashboardWidgetRegistry::class);
        $this->app->singleton(CustomFieldTypeRegistry::class);
        $this->app->singleton(ReportSourceRegistry::class);
        $this->app->singleton(GlobalSearchRegistry::class);
        $this->app->singleton(UserPreferenceService::class);
        $this->app->singleton(AnnouncementService::class);

        $this->app->singleton(FeatureFlagService::class);
        $this->app->singleton(UnifiedAuthorizationService::class);
        $this->app->singleton(IamSimulatorService::class);
        $this->app->singleton(SudoModeService::class);

        $this->app->singleton(FileScannerContract::class, DefaultFileScanner::class);
        $this->app->singleton(CloudStorageManager::class);
    }

    /**
     * Bootstrap core platform policies, gates, directives, and file manifests.
     */
    public function boot(): void
    {
        $this->registerBladeDirectives();
        $this->registerPoliciesAndGates();
        $this->registerStorageDrivers();
        $this->registerCoreFileManifests();
        $this->registerCoreDashboardWidgets();
        $this->registerCoreGlobalSearchProviders();
        $this->registerLivewirePersistentMiddleware();
    }

    protected function registerCoreGlobalSearchProviders(): void
    {
        $registry = $this->app->make(GlobalSearchRegistry::class);

        $registry->register(MenuSearchProvider::class);
        $registry->register(UserSearchProvider::class);
        $registry->register(AuditCorrelationSearchProvider::class);
    }

    protected function registerCoreDashboardWidgets(): void
    {
        $registry = $this->app->make(DashboardWidgetRegistry::class);

        $registry->register(UserStatsWidget::class);
        $registry->register(SecurityPostureWidget::class);
        $registry->register(QueueHealthWidget::class);
        $registry->register(AuditOverviewWidget::class);
    }

    protected function registerLivewirePersistentMiddleware(): void
    {
        Livewire::addPersistentMiddleware([
            EnforceMenuRouteAccess::class,
            IamAccessMiddleware::class,
            FeatureFlagMiddleware::class,
            EnsureUserProfileIsComplete::class,
        ]);
    }

    protected function registerBladeDirectives(): void
    {
        Blade::directive('nonce', static function (): string {
            return '<?php if (app()->has("csp-nonce")): ?>nonce="<?php echo e(app("csp-nonce")); ?>"<?php endif; ?>';
        });

        Blade::directive('cspNonce', static function (): string {
            return '<?php echo app()->has("csp-nonce") ? e(app("csp-nonce")) : ""; ?>';
        });

        // CSP-Safe @entangle directive that avoids global window.Livewire in Alpine CSP mode
        Blade::directive('entangle', static function ($expression): string {
            return <<<EOT
            <?php if ((object) ({$expression}) instanceof \Livewire\WireDirective) : ?>\$safeEntangle('{{ \$__livewire->getId() }}', '{{ {$expression}->value() }}', {{ {$expression}->hasModifier('live') ? 'true' : 'false' }})<?php else : ?>\$safeEntangle('{{ \$__livewire->getId() }}', '{{ {$expression} }}', false)<?php endif; ?>
            EOT;
        });

        Blade::if('feature', static function (string $key): bool {
            return app(FeatureFlagService::class)->isEnabled($key, auth()->user());
        });
    }

    protected function registerPoliciesAndGates(): void
    {
        foreach ($this->policies as $model => $policy) {
            Gate::policy($model, $policy);
        }

        // SUPER-ADMIN selalu boleh (bypass semua gate/policy),
        // KECUALI aksi destruktif atau perubahan role/sudo yang memiliki aturan proteksi khusus di policy.
        Gate::before(static function (User $user, string $ability): ?bool {
            if (in_array($ability, ['delete', 'forceDelete', 'force_delete', 'restore', 'changeRole', 'createWithPayload', 'toggleStatus'], true)) {
                return null;
            }

            if ($user->hasRole('SUPER-ADMIN') || $user->highestRoleLevel() >= (int) config('platform.role_scale.SUPER-ADMIN', 100)) {
                return true;
            }

            return null;
        });

        Gate::define('page.access', [PagePolicy::class, 'access']);
    }

    protected function registerStorageDrivers(): void
    {
        Storage::extend('platform-local', static fn ($app, array $config) => StorageFilesystemBridge::make($app, $config, 'local'));
        Storage::extend('platform-s3', static fn ($app, array $config) => StorageFilesystemBridge::make($app, $config, 's3'));
        Storage::extend('platform-gdrive', static fn ($app, array $config) => StorageFilesystemBridge::make($app, $config, 'gdrive'));
    }

    protected function registerCoreFileManifests(): void
    {
        $registry = $this->app->make(RegisteredFileManifestRegistry::class);

        // Register core User profile_photo_path only; signature_path belongs to DigitalSignature extension.
        $registry->register('core.user_profile_photos', static function (): array {
            if (! Schema::hasTable('users')) {
                return [];
            }

            return User::withTrashed()
                ->whereNotNull('profile_photo_path')
                ->where('profile_photo_path', '!=', '')
                ->pluck('profile_photo_path')
                ->all();
        });

        $registry->register('core.web_settings_assets', static function (): array {
            if (! Schema::hasTable('web_settings')) {
                return [];
            }

            return app(TypedWebSettingsRepository::class)->collectManagedAssetPaths();
        });

        $registry->register('core.backups', static function (): array {
            if (! Schema::hasTable('backups')) {
                return [];
            }

            return Backup::query()
                ->whereNotNull('path')
                ->where('path', '!=', '')
                ->pluck('path')
                ->map(static fn (mixed $path): string => ltrim(trim(str_replace('\\', '/', (string) $path)), '/'))
                ->filter(static fn (string $path): bool => $path !== '')
                ->values()
                ->all();
        });
    }
}
