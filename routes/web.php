<?php

use App\Http\Controllers\Account\LocalePreferenceController;
use App\Http\Controllers\CloudStorage\OAuthController;
use App\Http\Controllers\Extensions\DocumentDownloadController;
use App\Http\Controllers\Extensions\SavedReportDownloadController;
use App\Http\Controllers\Extensions\SsoOidcController;
use App\Http\Controllers\HealthCheckController;
use App\Http\Controllers\Internal\GenericImportDownloadController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\Observability\PrometheusMetricsController;
use App\Http\Controllers\SchedulerTaskDownloadController;
use App\Http\Controllers\Security\BlockedController;
use App\Http\Controllers\Signature\SignatureController;
use App\Http\Controllers\WebSettingsController;
use App\Livewire\Account\MyAccessRequests;
use App\Livewire\Account\NotificationPreferences;
use App\Livewire\Data\TableUserList;
use App\Livewire\Extensions\AiAssistant\AiCopilotWorkbench;
use App\Livewire\Extensions\Campaigns\CampaignManager;
use App\Livewire\Extensions\DocumentGeneration\DocumentCenter;
use App\Livewire\Extensions\DynamicForms\FormBuilder;
use App\Livewire\Extensions\DynamicForms\FormIndex;
use App\Livewire\Extensions\DynamicForms\FormReport;
use App\Livewire\Extensions\DynamicForms\FormSubmissions;
use App\Livewire\Extensions\OrganizationScope\OrganizationUnitManager;
use App\Livewire\Extensions\Reporting\ReportBuilderIndex;
use App\Livewire\Extensions\ShortUrls\ShortUrlManager;
use App\Livewire\Extensions\SsoOidc\SsoProviderManager;
use App\Livewire\Extensions\Webhooks\WebhookManager;
use App\Livewire\Extensions\Workflow\WorkflowStudio;
use App\Livewire\Form\PageDinamisForm;
use App\Livewire\Login\PageSetProfile;
use App\Livewire\Page\Login\Dashboard;
use App\Livewire\Page\Login\PageNotifikasiList;
use App\Livewire\Page\Login\ProfileSettings;
use App\Livewire\Page\Login\WebSettings;
use App\Livewire\Page\System\User\PageUserDetail;
use App\Livewire\Platform\Announcements\AnnouncementManager;
use App\Livewire\Platform\Audit\MyActivityLog;
use App\Livewire\Platform\Audit\UnifiedAuditExplorer;
use App\Livewire\System\AccessKeyManagement\AccessKeyList;
use App\Livewire\System\BackupCenter;
use App\Livewire\System\CloudStorage\Browser\CloudFileBrowser;
use App\Livewire\System\CloudStorage\Dashboard\HealthDashboard;
use App\Livewire\System\CloudStorage\Monitoring\UploadQueueIndex;
use App\Livewire\System\CloudStorage\Providers\ProviderForm;
use App\Livewire\System\CloudStorage\Providers\ProviderIndex;
use App\Livewire\System\CloudStorage\Providers\ProviderSettings;
use App\Livewire\System\DatabaseMonitor;
use App\Livewire\System\DinamisForm\Service\ServiceIndex as DinamisFormServiceIndex;
use App\Livewire\System\DinamisForm\Service\ServiceSchemaBuilder;
use App\Livewire\System\DinamisForm\Service\ServiceStatusManager;
use App\Livewire\System\Iam\IamAccessManager;
use App\Livewire\System\Iam\IamAccessRequestDetail;
use App\Livewire\System\Iam\IamAccessRequestList;
use App\Livewire\System\Iam\IamAuditLog;
use App\Livewire\System\Iam\IamFeatureFlagDetail;
use App\Livewire\System\Iam\IamFeatureFlagList;
use App\Livewire\System\Iam\IamPermissionGroupManager;
use App\Livewire\System\Iam\IamPermissionList;
use App\Livewire\System\Iam\IamRoleDetail;
use App\Livewire\System\Iam\IamRoleList;
use App\Livewire\System\Iam\IamSecuritySetting;
use App\Livewire\System\Iam\IamSimulator;
use App\Livewire\System\Iam\IamUserOverrideManager;
use App\Livewire\System\Iam\IamUserScopeManager;
use App\Livewire\System\LetterFormat\LetterFormatIndex;
use App\Livewire\System\LogViewer;
use App\Livewire\System\NotificationCenter;
use App\Livewire\System\QueueMonitor;
use App\Livewire\System\SchedulerMonitor;
use App\Livewire\System\SecurityCenter;
use App\Livewire\System\Signature\SignatureSetting;
use App\Livewire\System\StorageCenter;
use App\Livewire\System\SystemManagementCenter;
use App\Livewire\System\VisitorDeviceCenter;
use App\Livewire\System\WhatsApp\WaTemplateIndex;
use App\Platform\Audit\SystemAuditLog;
use App\Services\ShortUrlService;
use Illuminate\Support\Facades\Route;

/*
 * |--------------------------------------------------------------------------
 * | 1. ENTRY & GUEST ROUTES
 * |--------------------------------------------------------------------------
 */
Route::get('/', fn () => auth()->check() ? redirect()->route('admin.dashboard') : redirect()->route('login'))->name('home');
Route::get('/home', fn () => redirect()->route('home'));
Route::get('/profile-redirect', fn () => redirect()->route('admin.profile.show'))->name('profile.show');
Route::get('/blocked', [BlockedController::class, 'show'])->name('security.blocked');

/*
 * |--------------------------------------------------------------------------
 * | 2. AUTHENTICATED APPLICATION ROUTES (Adaptive Dashboard Shell)
 * |--------------------------------------------------------------------------
 */
Route::middleware(['auth', config('jetstream.auth_session'), 'verified'])->group(function () {
    // Private Authenticated Download untuk Scheduler Task V.1.0
    Route::get('/scheduler-tasks/download/{token}', [SchedulerTaskDownloadController::class, 'download'])
        ->name('scheduler-tasks.download');
    Route::get('/internal/scheduler-tasks/{token}/download', [SchedulerTaskDownloadController::class, 'download'])
        ->name('internal.scheduler-tasks.download');

    // Private Authenticated Download untuk Universal Import Wizard (Extension: ImportExport)
    Route::get('/internal/imports/{jobUuid}/{type}', [GenericImportDownloadController::class, 'download'])
        ->middleware('feature:module.import_export')
        ->name('internal.imports.download');

    // Private Authenticated Download untuk Generated Documents & Saved Reports
    Route::get('/internal/documents/{document}/download', [DocumentDownloadController::class, 'download'])
        ->middleware('feature:module.document_generation')
        ->name('internal.documents.download');
    Route::get('/internal/reports/{savedReport}/download', [SavedReportDownloadController::class, 'download'])
        ->middleware('feature:module.reporting')
        ->name('internal.reports.download');

    // Private Media Serving & Download (Policy-guarded)
    Route::get('/media/{media}', [MediaController::class, 'show'])->name('media.show');
    Route::get('/media/{media}/download', [MediaController::class, 'download'])->name('media.download');

    // Alur Pengisian Profil Awal
    Route::get('/s/profile', PageSetProfile::class)->name('admin.profile.setup');

    Route::middleware('ensure.has.set.profile')->group(function () {
        // Dashboard & Pengaturan Akun
        Route::get('/dashboard', Dashboard::class)->middleware('menu.access')->name('admin.dashboard');
        Route::get('/account/profile', ProfileSettings::class)->name('admin.profile.show');
        Route::get('/account/my-activity', MyActivityLog::class)->name('admin.account.my-activity');
        Route::get('/account/access-requests', MyAccessRequests::class)->name('admin.account.access-requests');
        Route::post('/account/locale', [LocalePreferenceController::class, 'update'])->name('admin.account.locale.update');
        Route::get('/account/notifications/preferences', NotificationPreferences::class)->name('admin.account.notification-preferences');
        Route::get('/set-profile', PageSetProfile::class)->name('admin.profile.set');
        Route::get('/web/settings', WebSettings::class)->middleware('menu.access')->name('admin.settings.index');
        Route::get('/web/notification', PageNotifikasiList::class)->middleware('menu.access')->name('admin.notifications.index');
        Route::get('/system/signature/settings', SignatureSetting::class)
            ->middleware(['menu.access', 'feature:module.digital_signature'])
            ->name('admin.signature.settings');
        Route::get('/system/signature/preview/{userId}', [SignatureController::class, 'preview'])
            ->middleware(['menu.access', 'feature:module.digital_signature'])
            ->name('admin.signature.preview');

        // Manajemen Pengguna & Detail
        Route::get('data/user/{role}/list', TableUserList::class)->middleware('menu.access')->name('admin.users.index');
        Route::get('system/users/detail/{id}', PageUserDetail::class)->middleware('menu.access')->name('admin.users.show');
    });

    // Form Dinamis
    Route::get('form/s/{slug}/{id?}', PageDinamisForm::class)
        ->middleware(['ensure.has.set.profile', 'menu.access', 'feature:module.dynamic_forms'])
        ->name('admin.forms.fill');
});

/*
 * |--------------------------------------------------------------------------
 * | 3. SYSTEM MANAGEMENT & INFRASTRUCTURE ROUTES
 * |--------------------------------------------------------------------------
 */
Route::middleware(['auth', config('jetstream.auth_session'), 'verified', 'ensure.has.set.profile', 'menu.access'])
    ->prefix('system')
    ->group(function () {
        // Pusat Pemantauan Sistem & Infrastruktur
        Route::name('admin.system.')->group(function () {
            Route::get('/overview', SystemManagementCenter::class)->name('overview');
            Route::get('/queue-monitor', QueueMonitor::class)->name('queue.index');
            Route::get('/scheduler-monitor', SchedulerMonitor::class)->name('scheduler.index');
            Route::get('/scheduler', fn () => redirect()->route('admin.system.scheduler.index'))->name('scheduler.alias');
            Route::get('/logs', LogViewer::class)->name('logs.index');
            Route::get('/notification-center', NotificationCenter::class)->name('notifications.index');
            Route::get('/notifications/templates', fn () => redirect()->route('admin.system.notifications.index', ['tab' => 'templates']))->name('notifications.templates');
            Route::get('/whatsapp-templates', WaTemplateIndex::class)->name('whatsapp-templates.index');
            Route::get('/letter-formats', LetterFormatIndex::class)
                ->middleware('feature:module.document_numbering')
                ->name('letter-formats.index');
            Route::get('/database-monitor', DatabaseMonitor::class)->name('database.index');
            Route::get('/backup-center', BackupCenter::class)->name('backup.index');
            Route::get('/storage-center', StorageCenter::class)->name('storage.index');
            Route::get('/security-center', SecurityCenter::class)->name('security.index');
            Route::get('/audit', UnifiedAuditExplorer::class)->name('audit.index');
            Route::get('/audit/user-activity', fn () => redirect()->route('admin.system.audit.index', ['stream' => SystemAuditLog::STREAM_USER_ACTIVITY]))->name('user-activity.index');
            Route::get('/advanced-audit-trail', UnifiedAuditExplorer::class)->name('audit-trail.index');
            Route::get('/visitor-device-center', VisitorDeviceCenter::class)
                ->middleware('feature:module.visitor_analytics')
                ->name('visitor-device.index');
            Route::get('/access-key-management', AccessKeyList::class)
                ->middleware('feature:module.api_access_keys')
                ->name('access-keys.index');
            Route::get('/organization-units', OrganizationUnitManager::class)
                ->middleware('feature:module.organization_scope')
                ->name('organization-units.index');
            Route::get('/short-urls', ShortUrlManager::class)
                ->middleware('feature:module.short_urls')
                ->name('short-urls.index');
            Route::get('/announcements', AnnouncementManager::class)
                ->name('announcements.index');
            Route::get('/workflows', WorkflowStudio::class)
                ->middleware('feature:module.workflow')
                ->name('workflows.index');
            Route::get('/webhooks', WebhookManager::class)
                ->middleware('feature:module.webhooks')
                ->name('webhooks.index');
            Route::get('/documents', DocumentCenter::class)
                ->middleware('feature:module.document_generation')
                ->name('documents.index');
            Route::get('/reports', ReportBuilderIndex::class)
                ->middleware('feature:module.reporting')
                ->name('reports.index');
            Route::get('/sso-oidc', SsoProviderManager::class)
                ->middleware('feature:module.sso_oidc')
                ->name('sso-oidc.index');
            Route::get('/ai-assistant', AiCopilotWorkbench::class)
                ->middleware('feature:module.ai_assistant')
                ->name('ai-assistant.index');
        });

        // Cloud Storage Management Center
        Route::prefix('cloud-storage')->name('admin.system.storage.')->group(function () {
            Route::get('/dashboard', HealthDashboard::class)->name('dashboard');
            Route::get('/providers', ProviderIndex::class)->name('providers.index');
            Route::get('/providers/add', ProviderForm::class)->name('providers.create');
            Route::get('/providers/{id}/settings', ProviderSettings::class)->name('providers.settings');
            Route::get('/queue', UploadQueueIndex::class)->name('queue.index');
            Route::get('/browser', CloudFileBrowser::class)->name('browser.index');
            Route::get('/oauth/callback', [OAuthController::class, 'callback'])->name('oauth.callback');
        });

        // IAM Center (Identitas & Manajemen Hak Akses)
        Route::prefix('iam')->middleware('iam.permission')->name('admin.iam.')->group(function () {
            Route::get('/access', IamAccessManager::class)->name('access.index');
            Route::get('/roles', IamRoleList::class)->name('roles.index');
            Route::get('/roles/{id}', IamRoleDetail::class)->name('roles.show');
            Route::get('/permissions', IamPermissionList::class)->name('permissions.index');
            Route::get('/permission-groups', IamPermissionGroupManager::class)->name('permission-groups.index');
            Route::get('/overrides', IamUserOverrideManager::class)->name('overrides.index');
            Route::get('/feature-flags', IamFeatureFlagList::class)->name('feature-flags.index');
            Route::get('/feature-flags/{id}', IamFeatureFlagDetail::class)->name('feature-flags.show');
            Route::get('/scopes', IamUserScopeManager::class)
                ->middleware('feature:module.organization_scope')
                ->name('scopes.index');
            Route::get('/access-requests', IamAccessRequestList::class)->name('access-requests.index');
            Route::get('/access-requests/{id}', IamAccessRequestDetail::class)->name('access-requests.show');
            Route::get('/audit-logs', IamAuditLog::class)->name('audit-logs.index');
            Route::get('/simulator', IamSimulator::class)->name('simulator.index');
            Route::get('/settings', IamSecuritySetting::class)->name('settings.index');
        });

        // Notification Campaigns Extension
        Route::get('/campaigns', CampaignManager::class)
            ->middleware('feature:module.campaigns')
            ->name('admin.extensions.campaigns.index');

        // Dynamic Forms Studio (Standalone Extension)
        Route::prefix('forms')
            ->middleware('feature:module.dynamic_forms')
            ->name('admin.forms.')
            ->group(function () {
                Route::get('/', FormIndex::class)->name('index');
                Route::get('/{id}/builder', FormBuilder::class)->whereNumber('id')->name('builder');
                Route::get('/{id}/submissions', FormSubmissions::class)->whereNumber('id')->name('submissions');
                Route::get('/{id}/report', FormReport::class)->whereNumber('id')->name('report');
            });

        // Form Dinamis & Katalog Layanan (Backward-compatible redirect + ServiceCatalog Extension)
        Route::get('/dinamis-form', fn () => redirect()->route('admin.forms.index'))
            ->middleware('feature:module.dynamic_forms')
            ->name('admin.forms.legacy-redirect');

        Route::prefix('dinamis-form')
            ->middleware('feature:module.service_catalog')
            ->name('admin.forms.services.')
            ->group(function () {
                Route::get('/layanan', DinamisFormServiceIndex::class)->name('index');
                Route::get('/layanan/status-sop', ServiceStatusManager::class)->name('status');
                Route::get('/layanan/{id}/form', ServiceSchemaBuilder::class)->name('schema');
                Route::get('/layanan/{id}/status-sop', ServiceStatusManager::class)->name('status.service');
            });
    });

// Acknowledgement Pemberitahuan
Route::post('/notice/ack', [WebSettingsController::class, 'ack'])->name('notice.ack');

// Short URL Redirect Resolver
Route::get('/s/{code}', function ($code) {
    $url = ShortUrlService::resolve($code);
    if (! $url) {
        abort(404);
    }

    return redirect()->away($url);
});

// Public leak-safe Document SHA-256 Verification Endpoint
Route::get('/documents/verify/{hash}', [DocumentDownloadController::class, 'verify'])
    ->name('documents.verify');

// Private Media Temporary Signed URL (Signature-verified)
Route::get('/media/{media}/signed', [MediaController::class, 'signed'])->name('media.signed');

// Optional Enterprise SSO / OIDC Auth Routes (returns 404 unless EXT_SSO_OIDC_ENABLED=true)
Route::middleware('guest')->prefix('auth/oidc')->name('auth.oidc.')->group(function () {
    Route::get('/{providerSlug}/redirect', [SsoOidcController::class, 'redirect'])->name('redirect');
    Route::get('/{providerSlug}/callback', [SsoOidcController::class, 'callback'])->name('callback');
});

// Health Check & Zero-Downtime Deployment Probes (Unauthenticated, Leak-Safe)
Route::get('/up', [HealthCheckController::class, 'liveness'])->name('health.liveness');
Route::get('/up/ready', [HealthCheckController::class, 'readiness'])->name('health.readiness');

// Prometheus Metrics Endpoint (Token / Internal IP Protected)
Route::get('/metrics', PrometheusMetricsController::class)->name('observability.metrics');
