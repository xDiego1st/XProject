<?php

declare(strict_types=1);

namespace App\Platform\Iam;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role as SpatieRole;

class MenuAccessRegistry
{
    /**
     * Neutral route name -> menu key mapping (aligned with config/sidebar.php & routes/web.php).
     *
     * @var array<string, array<int, string>>
     */
    private const ROUTE_TO_MENU_KEYS = [
        'admin.dashboard' => ['dashboard'],
        'admin.profile.show' => ['profile'],
        'admin.notifications.index' => ['notifications'],

        'admin.forms.services.index' => ['service_catalog', 'services_catalog', 'layanan_sop'],
        'admin.forms.services.status' => ['service_catalog', 'services_catalog', 'dynamic_forms'],
        'admin.forms.services.schema' => ['service_catalog', 'services_catalog', 'dynamic_forms'],
        'admin.forms.services.status.service' => ['service_catalog', 'services_catalog', 'dynamic_forms'],
        'admin.forms.index' => ['forms', 'dynamic_forms'],
        'admin.forms.builder' => ['forms', 'dynamic_forms'],
        'admin.forms.submissions' => ['forms', 'dynamic_forms'],
        'admin.forms.report' => ['forms', 'dynamic_forms'],
        'admin.forms.legacy-redirect' => ['forms', 'dynamic_forms'],
        'admin.forms.fill' => ['dynamic_forms'],

        'admin.system.whatsapp-templates.index' => ['whatsapp_templates'],
        'admin.system.letter-formats.index' => ['letter_formats'],

        'admin.users.index' => ['user_management', 'users', 'user_list'],
        'admin.users.show' => ['user_management', 'users', 'user_list'],

        'admin.iam.access.index' => ['iam_center'],
        'admin.iam.roles.index' => ['iam_center'],
        'admin.iam.roles.show' => ['iam_center'],
        'admin.iam.permissions.index' => ['iam_center'],
        'admin.iam.permission-groups.index' => ['iam_center'],
        'admin.iam.overrides.index' => ['iam_center'],
        'admin.iam.feature-flags.index' => ['iam_center'],
        'admin.iam.feature-flags.show' => ['iam_center'],
        'admin.iam.scopes.index' => ['iam_center'],
        'admin.iam.access-requests.index' => ['iam_center'],
        'admin.iam.access-requests.show' => ['iam_center'],
        'admin.iam.audit-logs.index' => ['iam_center'],
        'admin.iam.simulator.index' => ['iam_center'],
        'admin.iam.settings.index' => ['iam_center'],

        'admin.system.overview' => ['system_overview', 'system_center'],
        'admin.system.queue.index' => ['queue_monitor', 'system_center'],
        'admin.system.scheduler.index' => ['scheduler_monitor', 'system_center'],
        'admin.system.notifications.index' => ['notification_center', 'system_center'],
        'admin.system.notifications.templates' => ['notification_center', 'system_center'],
        'admin.system.database.index' => ['database_monitor', 'system_center'],
        'admin.system.backup.index' => ['backup_center', 'system_center'],
        'admin.system.storage.index' => ['storage_center', 'system_center'],
        'admin.system.security.index' => ['security_center', 'system_center'],
        'admin.system.audit.index' => ['audit_trail', 'security_center', 'system_center'],
        'admin.system.user-activity.index' => ['audit_trail', 'security_center', 'system_center'],
        'admin.system.audit-trail.index' => ['audit_trail', 'security_center', 'system_center'],
        'admin.system.visitor-device.index' => ['visitor_device', 'system_center'],
        'admin.system.access-keys.index' => ['access_keys', 'system_center'],
        'admin.system.organization-units.index' => ['organization_units', 'iam_center', 'system_center'],
        'admin.system.short-urls.index' => ['short_urls', 'system_center'],
        'admin.system.announcements.index' => ['announcements', 'system_center'],
        'admin.system.workflows.index' => ['workflows', 'system_center'],
        'admin.system.webhooks.index' => ['webhooks', 'system_center'],
        'admin.system.documents.index' => ['documents', 'system_center'],
        'admin.system.reports.index' => ['reports', 'system_center'],
        'admin.system.sso-oidc.index' => ['sso_oidc', 'system_center'],
        'admin.system.ai-assistant.index' => ['ai_assistant', 'system_center'],

        'admin.system.storage.dashboard' => ['cloud_storage_center', 'cloud_storage'],
        'admin.system.storage.providers.index' => ['cloud_storage_center', 'cloud_storage'],
        'admin.system.storage.providers.create' => ['cloud_storage_center', 'cloud_storage'],
        'admin.system.storage.providers.settings' => ['cloud_storage_center', 'cloud_storage'],
        'admin.system.storage.queue.index' => ['cloud_storage_center', 'cloud_storage'],
        'admin.system.storage.browser.index' => ['cloud_storage_center', 'cloud_storage'],
        'admin.system.storage.oauth.callback' => ['cloud_storage_center', 'cloud_storage'],

        'admin.settings.index' => ['web_settings'],
        'admin.signature.settings' => ['signature_settings'],
        'admin.signature.preview' => ['signature_settings'],

        'admin.extensions.campaigns.index' => ['campaigns'],
    ];

    /**
     * Route name -> required permission candidates (OR semantics: user needs any one of these).
     *
     * @var array<string, array<int, string>>
     */
    private const ROUTE_REQUIRED_PERMISSIONS = [
        'admin.forms.services.index' => ['services.view', 'services.manage'],
        'admin.forms.services.status' => ['services.view', 'services.manage', 'surveys.view', 'surveys.manage'],
        'admin.forms.services.schema' => ['services.manage', 'surveys.manage'],
        'admin.forms.services.status.service' => ['services.view', 'services.manage', 'surveys.view', 'surveys.manage'],
        'admin.forms.index' => ['forms.view', 'forms.manage'],
        'admin.forms.builder' => ['forms.view', 'forms.manage'],
        'admin.forms.submissions' => ['forms.submissions.view', 'forms.submissions.manage', 'forms.view'],
        'admin.forms.report' => ['forms.reports.view', 'forms.submissions.view', 'forms.view'],
        'admin.forms.legacy-redirect' => ['forms.view', 'forms.manage'],
        'admin.system.whatsapp-templates.index' => ['whatsapp-templates.view', 'whatsapp-templates.manage'],
        'admin.system.notifications.templates' => ['notifications.manage', 'notifications.templates.manage', 'whatsapp-templates.manage'],
        'admin.system.letter-formats.index' => ['letter-formats.view', 'letter-formats.manage'],
        'admin.system.visitor-device.index' => ['visitor.view', 'visitor.manage'],
        'admin.system.access-keys.index' => ['access-keys.view', 'access-keys.manage'],
        'admin.system.organization-units.index' => ['organization_scope.view', 'organization_scope.manage'],
        'admin.system.short-urls.index' => ['short_urls.view', 'short_urls.manage'],
        'admin.system.announcements.index' => ['announcements.view', 'announcements.manage', 'menu.web_settings'],
        'admin.system.workflows.index' => ['workflow.view', 'workflow.manage', 'workflow.transition'],
        'admin.system.webhooks.index' => ['webhooks.view', 'webhooks.manage'],
        'admin.system.documents.index' => ['documents.view', 'documents.manage'],
        'admin.system.reports.index' => ['reports.view', 'reports.manage', 'reports.export'],
        'admin.system.sso-oidc.index' => ['sso_oidc.manage'],
        'admin.system.ai-assistant.index' => ['ai.assistant.use'],
        'admin.iam.scopes.index' => ['iam.scopes.view', 'iam.scopes.manage', 'iam.view', 'iam.manage'],
        'admin.extensions.campaigns.index' => ['campaigns.view', 'campaigns.manage'],
        'admin.system.audit.index' => ['audit.logs.view'],
        'admin.system.user-activity.index' => ['audit.logs.view'],
        'admin.system.audit-trail.index' => ['audit.logs.view'],
        'admin.users.index' => ['users.view', 'users.manage', 'user.view'],
        'admin.signature.settings' => ['signature.view', 'signature.manage'],
        'admin.signature.preview' => ['signature.view', 'signature.manage'],
    ];

    /**
     * Route name -> extension feature flag key for 2-tier runtime gating.
     *
     * @var array<string, string>
     */
    private const ROUTE_EXTENSION_FLAGS = [
        'admin.forms.services.index' => 'module.service_catalog',
        'admin.forms.services.status' => 'module.service_catalog',
        'admin.forms.services.schema' => 'module.service_catalog',
        'admin.forms.services.status.service' => 'module.service_catalog',
        'admin.forms.index' => 'module.dynamic_forms',
        'admin.forms.builder' => 'module.dynamic_forms',
        'admin.forms.submissions' => 'module.dynamic_forms',
        'admin.forms.report' => 'module.dynamic_forms',
        'admin.forms.legacy-redirect' => 'module.dynamic_forms',
        'admin.forms.fill' => 'module.dynamic_forms',
        'admin.extensions.campaigns.index' => 'module.campaigns',
        'admin.system.letter-formats.index' => 'module.document_numbering',
        'admin.signature.settings' => 'module.digital_signature',
        'admin.signature.preview' => 'module.digital_signature',
        'admin.system.access-keys.index' => 'module.api_access_keys',
        'admin.system.visitor-device.index' => 'module.visitor_analytics',
        'admin.system.organization-units.index' => 'module.organization_scope',
        'admin.system.short-urls.index' => 'module.short_urls',
        'admin.system.workflows.index' => 'module.workflow',
        'admin.system.webhooks.index' => 'module.webhooks',
        'admin.system.documents.index' => 'module.document_generation',
        'admin.system.reports.index' => 'module.reporting',
        'admin.system.sso-oidc.index' => 'module.sso_oidc',
        'admin.system.ai-assistant.index' => 'module.ai_assistant',
        'admin.iam.scopes.index' => 'module.organization_scope',
        'internal.imports.download' => 'module.import_export',
    ];

    /**
     * @return array<int, string>
     */
    public static function getMenuKeysForRoute(?string $routeName): array
    {
        if (! $routeName) {
            return [];
        }

        $keys = [];

        if (isset(self::ROUTE_TO_MENU_KEYS[$routeName])) {
            $keys = self::ROUTE_TO_MENU_KEYS[$routeName];
        } elseif (str_starts_with($routeName, 'admin.forms.services.')) {
            $keys = ['service_catalog', 'services_catalog'];
        } elseif (str_starts_with($routeName, 'admin.forms.')) {
            $keys = ['forms', 'dynamic_forms'];
        } elseif (str_starts_with($routeName, 'admin.iam.')) {
            $keys = ['iam_center'];
        } elseif (str_starts_with($routeName, 'admin.system.storage.')) {
            $keys = ['cloud_storage_center', 'cloud_storage'];
        } elseif (str_starts_with($routeName, 'admin.system.')) {
            $keys = ['system_center'];
        }

        $sidebarMap = SidebarMenuRegistry::getRouteToMenuKeyMap();
        if (isset($sidebarMap[$routeName]) && ! in_array($sidebarMap[$routeName], $keys, true)) {
            $keys[] = $sidebarMap[$routeName];
        }

        return $keys;
    }

    public static function getExtensionFlagForRoute(?string $routeName): ?string
    {
        if (! $routeName) {
            return null;
        }

        return self::ROUTE_EXTENSION_FLAGS[$routeName] ?? null;
    }

    /**
     * @return array<int, string>
     */
    public static function getRequiredPermissionsForRoute(?string $routeName): array
    {
        if (! $routeName) {
            return [];
        }

        return self::ROUTE_REQUIRED_PERMISSIONS[$routeName] ?? [];
    }

    /**
     * Load cached iam_role_menu_permissions entries for a role (ZERO Cache::tags).
     *
     * @return array<string, array{menu_key: string, route_name: ?string, is_visible: bool, can_access: bool}>
     */
    public static function getRoleMenuPermissions(SpatieRole $role): array
    {
        $cacheKey = IamCacheManager::roleMenuPermissionsKey($role->id);

        return Cache::remember($cacheKey, 3600, function () use ($role): array {
            if (! Schema::hasTable('iam_role_menu_permissions')) {
                return [];
            }

            $rows = IamRoleMenuPermission::query()
                ->where('role_id', $role->id)
                ->get();

            $map = [];
            foreach ($rows as $row) {
                $map[$row->menu_key] = [
                    'menu_key' => $row->menu_key,
                    'route_name' => $row->route_name,
                    'is_visible' => (bool) $row->is_visible,
                    'can_access' => (bool) $row->can_access,
                ];
            }

            return $map;
        });
    }

    /**
     * Determine whether a role has explicit menu access configured in iam_role_menu_permissions.
     * Returns true (allowed), false (explicitly denied), or null (no explicit rule configured).
     */
    public static function checkRoleMenuAccess(SpatieRole $role, ?string $routeName): ?bool
    {
        if (! $routeName) {
            return null;
        }

        $entries = self::getRoleMenuPermissions($role);
        if ($entries === []) {
            return null;
        }

        // 1. Exact route_name match takes precedence
        foreach ($entries as $entry) {
            if (! empty($entry['route_name']) && $entry['route_name'] === $routeName) {
                return (bool) $entry['can_access'];
            }
        }

        // 2. Specific menu_key match (ordered most-specific to parent)
        foreach (self::getMenuKeysForRoute($routeName) as $menuKey) {
            if (isset($entries[$menuKey])) {
                return (bool) $entries[$menuKey]['can_access'];
            }
        }

        return null;
    }

    /**
     * @param  array<string, array{route_name?: ?string, is_visible?: bool, can_access?: bool}>  $permissions
     */
    public static function saveRoleMenuPermissions(SpatieRole $role, array $permissions, ?int $updatedBy = null): void
    {
        foreach ($permissions as $menuKey => $perms) {
            IamRoleMenuPermission::updateOrCreate(
                [
                    'role_id' => $role->id,
                    'menu_key' => $menuKey,
                ],
                [
                    'route_name' => $perms['route_name'] ?? null,
                    'is_visible' => (bool) ($perms['is_visible'] ?? true),
                    'can_access' => (bool) ($perms['can_access'] ?? true),
                    'updated_by' => $updatedBy ?? auth()->id(),
                ]
            );
        }

        IamCacheManager::invalidateMenus();
    }
}
