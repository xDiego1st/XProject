<?php

declare(strict_types=1);

namespace App\Platform\Iam;

use App\Models\Iam\IamRoleMenuPermission;
use App\Models\Role;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SidebarMenuRegistry
{
    public const CACHE_TTL = 3600;

    /**
     * Master list of neutral platform menus configurable via IAM Center.
     *
     * @return array<int, array{
     *     key: string,
     *     label: string,
     *     heading: string,
     *     icon: string,
     *     route: string,
     *     routes: array<int, string>,
     *     desc: string
     * }>
     */
    public static function getMasterMenuList(): array
    {
        return [
            [
                'key' => 'dashboard',
                'label' => 'Dashboard Admin',
                'heading' => 'Dasbor & Utama',
                'icon' => 'ni ni-dashboard',
                'route' => 'admin.dashboard',
                'routes' => ['admin.dashboard'],
                'desc' => 'Ringkasan Eksekutif & Statistik Utama',
            ],
            [
                'key' => 'service_catalog',
                'label' => 'Katalog Layanan & SOP',
                'heading' => 'Layanan & Form Dinamis',
                'icon' => 'ni ni-grid-alt',
                'route' => 'admin.forms.services.index',
                'routes' => [
                    'admin.forms.services.index',
                    'admin.forms.services.status',
                    'admin.forms.services.schema',
                    'admin.forms.services.status.service',
                ],
                'desc' => 'Pengelolaan Katalog Layanan & Skema Form Dinamis',
            ],
            [
                'key' => 'forms',
                'label' => 'Dynamic Forms',
                'heading' => 'Layanan & Form Dinamis',
                'icon' => 'ni ni-file-text',
                'route' => 'admin.forms.index',
                'routes' => [
                    'admin.forms.index',
                    'admin.forms.builder',
                    'admin.forms.submissions',
                    'admin.forms.report',
                ],
                'desc' => 'Studio Formulir Dinamis, Schema Builder, Submissions & Pelaporan',
            ],
            [
                'key' => 'workflows',
                'label' => 'Workflow Studio',
                'heading' => 'Layanan & Form Dinamis',
                'icon' => 'ni ni-git-branch',
                'route' => 'admin.system.workflows.index',
                'routes' => ['admin.system.workflows.index'],
                'desc' => 'Mesin Alur Persetujuan Polimorfik, Status, SLA & Riwayat Transisi',
            ],
            [
                'key' => 'whatsapp_templates',
                'label' => 'Format Pesan WhatsApp',
                'heading' => 'Format & Template Sistem',
                'icon' => 'ni ni-whatsapp',
                'route' => 'admin.system.whatsapp-templates.index',
                'routes' => ['admin.system.whatsapp-templates.index'],
                'desc' => 'Template Notifikasi & Komunikasi WhatsApp',
            ],
            [
                'key' => 'letter_formats',
                'label' => 'Format Penomoran Surat',
                'heading' => 'Format & Template Sistem',
                'icon' => 'ni ni-file-text',
                'route' => 'admin.system.letter-formats.index',
                'routes' => ['admin.system.letter-formats.index'],
                'desc' => 'Template Penomoran Dokumen Otomatis',
            ],
            [
                'key' => 'documents',
                'label' => 'Document Center',
                'heading' => 'Format & Template Sistem',
                'icon' => 'ni ni-file-docs',
                'route' => 'admin.system.documents.index',
                'routes' => ['admin.system.documents.index'],
                'desc' => 'Penerbitan Dokumen Resmi, Penomoran, TTD Digital & Verifikasi Hash',
            ],
            [
                'key' => 'reports',
                'label' => 'Report Builder',
                'heading' => 'Format & Template Sistem',
                'icon' => 'ni ni-bar-chart-fill',
                'route' => 'admin.system.reports.index',
                'routes' => ['admin.system.reports.index'],
                'desc' => 'Penyusun Laporan Deklaratif & Ekspor XLSX/CSV Terotorisasi',
            ],
            [
                'key' => 'campaigns',
                'label' => 'Campaigns',
                'heading' => 'Kampanye & Siaran',
                'icon' => 'ni ni-send-alt',
                'route' => 'admin.extensions.campaigns.index',
                'routes' => ['admin.extensions.campaigns.index'],
                'desc' => 'Kampanye Siaran Notifikasi Multi-Channel',
            ],
            [
                'key' => 'user_management',
                'label' => 'Management Pengguna',
                'heading' => 'Akses & Pengguna',
                'icon' => 'ni ni-users',
                'route' => 'admin.users.index',
                'routes' => ['admin.users.index', 'admin.users.show'],
                'desc' => 'Daftar Akun Pengguna & Manajemen Peran',
            ],
            [
                'key' => 'iam_center',
                'label' => 'IAM CENTER',
                'heading' => 'Akses & Pengguna',
                'icon' => 'ni ni-shield-check',
                'route' => 'admin.iam.access.index',
                'routes' => [
                    'admin.iam.access.index',
                    'admin.iam.roles.index',
                    'admin.iam.roles.show',
                    'admin.iam.permissions.index',
                    'admin.iam.permission-groups.index',
                    'admin.iam.overrides.index',
                    'admin.iam.feature-flags.index',
                    'admin.iam.feature-flags.show',
                    'admin.iam.scopes.index',
                    'admin.iam.access-requests.index',
                    'admin.iam.access-requests.show',
                    'admin.iam.audit-logs.index',
                    'admin.iam.simulator.index',
                    'admin.iam.settings.index',
                ],
                'desc' => 'Pusat Kendali Otorisasi, Hak Akses & Matriks Role',
            ],
            [
                'key' => 'organization_units',
                'label' => 'Organization Units',
                'heading' => 'Akses & Pengguna',
                'icon' => 'ni ni-building',
                'route' => 'admin.system.organization-units.index',
                'routes' => ['admin.system.organization-units.index'],
                'desc' => 'Struktur Hirarki Unit Organisasi & Pembatasan Data Scope',
            ],
            [
                'key' => 'short_urls',
                'label' => 'Short URLs',
                'heading' => 'Pusat Sistem & Infrastruktur',
                'icon' => 'ni ni-link-alt',
                'route' => 'admin.system.short-urls.index',
                'routes' => ['admin.system.short-urls.index'],
                'desc' => 'Manajemen Tautan Pendek & Statistik Redirect',
            ],
            [
                'key' => 'announcements',
                'label' => 'Announcement Center',
                'heading' => 'Pusat Sistem & Infrastruktur',
                'icon' => 'ni ni-bell-fill',
                'route' => 'admin.system.announcements.index',
                'routes' => ['admin.system.announcements.index'],
                'desc' => 'Pusat Pengumuman In-App Terjadwal & Target Role',
            ],
            [
                'key' => 'webhooks',
                'label' => 'Webhooks Hub',
                'heading' => 'Pusat Sistem & Infrastruktur',
                'icon' => 'ni ni-share-alt',
                'route' => 'admin.system.webhooks.index',
                'routes' => ['admin.system.webhooks.index'],
                'desc' => 'Integrasi Event Outbound HMAC-SHA-256 & Delivery Replay',
            ],
            [
                'key' => 'system_center',
                'label' => 'System Center',
                'heading' => 'Pusat Sistem & Infrastruktur',
                'icon' => 'ni ni-setting',
                'route' => 'admin.system.overview',
                'routes' => [
                    'admin.system.overview',
                    'admin.system.queue.index',
                    'admin.system.scheduler.index',
                    'admin.system.notifications.index',
                    'admin.system.notifications.templates',
                    'admin.system.database.index',
                    'admin.system.backup.index',
                    'admin.system.storage.index',
                    'admin.system.security.index',
                    'admin.system.audit.index',
                    'admin.system.user-activity.index',
                    'admin.system.audit-trail.index',
                    'admin.system.visitor-device.index',
                    'admin.system.access-keys.index',
                ],
                'desc' => 'Monitor Kesehatan Sistem, Antrean, Database, Backup & Keamanan',
            ],
            [
                'key' => 'cloud_storage_center',
                'label' => 'Cloud Storage Center',
                'heading' => 'Pusat Sistem & Infrastruktur',
                'icon' => 'ni ni-cloud',
                'route' => 'admin.system.storage.dashboard',
                'routes' => [
                    'admin.system.storage.dashboard',
                    'admin.system.storage.providers.index',
                    'admin.system.storage.providers.create',
                    'admin.system.storage.providers.settings',
                    'admin.system.storage.queue.index',
                    'admin.system.storage.browser.index',
                    'admin.system.storage.oauth.callback',
                ],
                'desc' => 'Pengelolaan Cloud Provider, Antrean Upload & Browser Berkas',
            ],
            [
                'key' => 'web_settings',
                'label' => 'Pengaturan Web',
                'heading' => 'Pusat Sistem & Infrastruktur',
                'icon' => 'ni ni-setting-alt',
                'route' => 'admin.settings.index',
                'routes' => ['admin.settings.index'],
                'desc' => 'Pengaturan Umum Situs & Identitas Aplikasi',
            ],
            [
                'key' => 'notifications',
                'label' => 'Notifikasi',
                'heading' => 'Akun & Preferensi',
                'icon' => 'ni ni-bell',
                'route' => 'admin.notifications.index',
                'routes' => ['admin.notifications.index'],
                'desc' => 'Pusat Notifikasi Akun',
            ],
            [
                'key' => 'signature_settings',
                'label' => 'Pengaturan TTD',
                'heading' => 'Akun & Preferensi',
                'icon' => 'ni ni-pen2',
                'route' => 'admin.signature.settings',
                'routes' => ['admin.signature.settings', 'admin.signature.preview'],
                'desc' => 'Konfigurasi Tanda Tangan Digital',
            ],
        ];
    }

    public static function getGroupedMenus(): Collection
    {
        return collect(self::getMasterMenuList())->groupBy('heading');
    }

    /**
     * Map route names to menu keys for middleware lookup.
     *
     * @return array<string, string>
     */
    public static function getRouteToMenuKeyMap(): array
    {
        $ver = (int) Cache::get(UnifiedAuthorizationService::GLOBAL_VERSION_KEY, 1);

        return Cache::remember("iam:v{$ver}:route_to_menu_key_map", self::CACHE_TTL, static function (): array {
            $map = [];
            foreach (self::getMasterMenuList() as $menu) {
                foreach ($menu['routes'] as $routeName) {
                    $map[$routeName] = $menu['key'];
                }
            }

            return $map;
        });
    }

    /**
     * Compute default menu access permissions for a neutral platform role.
     *
     * @return array<string, array{is_visible: bool, can_access: bool}>
     */
    public static function getDefaultPermissionsForRole(Role $role): array
    {
        $roleName = strtoupper((string) $role->name);
        $roleLevel = (int) $role->level;
        $isSuperAdmin = $roleName === 'SUPER-ADMIN' || $roleLevel >= 100;
        $isAdmin = $roleName === 'ADMIN' || $roleName === 'ADMINISTRATOR' || ($roleLevel >= 80 && ! $isSuperAdmin);
        $isManager = $roleName === 'MANAGER' || ($roleLevel >= 50 && $roleLevel < 80);

        $permissions = [];

        foreach (self::getMasterMenuList() as $menu) {
            $key = $menu['key'];

            if ($isSuperAdmin) {
                $permissions[$key] = ['is_visible' => true, 'can_access' => true];

                continue;
            }

            if ($isAdmin) {
                $allowed = in_array($key, [
                    'dashboard',
                    'service_catalog',
                    'forms',
                    'whatsapp_templates',
                    'letter_formats',
                    'campaigns',
                    'user_management',
                    'organization_units',
                    'notifications',
                    'signature_settings',
                ], true);

                $permissions[$key] = ['is_visible' => $allowed, 'can_access' => $allowed];

                continue;
            }

            if ($isManager) {
                $allowed = in_array($key, [
                    'dashboard',
                    'service_catalog',
                    'forms',
                    'notifications',
                ], true);

                $permissions[$key] = ['is_visible' => $allowed, 'can_access' => $allowed];

                continue;
            }

            // USER & custom low-level roles: Adaptive Dashboard Shell + Notifications only
            $allowed = in_array($key, [
                'dashboard',
                'notifications',
            ], true);

            $permissions[$key] = ['is_visible' => $allowed, 'can_access' => $allowed];
        }

        return $permissions;
    }

    /**
     * Retrieve role menu permissions (versioned cache, DB-backed with safe default fallback).
     *
     * @return array<string, array{is_visible: bool, can_access: bool}>
     */
    public static function getPermissionsForRole(Role $role): array
    {
        $ver = (int) Cache::get(UnifiedAuthorizationService::GLOBAL_VERSION_KEY, 1);
        $cacheKey = "iam:v{$ver}:menu_perms:role_{$role->id}";

        return Cache::remember($cacheKey, self::CACHE_TTL, static function () use ($role): array {
            $defaults = self::getDefaultPermissionsForRole($role);

            if (! Schema::hasTable('iam_role_menu_permissions')) {
                return $defaults;
            }

            $records = IamRoleMenuPermission::query()
                ->where('role_id', $role->id)
                ->get()
                ->keyBy('menu_key');

            if ($records->isEmpty()) {
                return $defaults;
            }

            $permissions = [];
            foreach (self::getMasterMenuList() as $menu) {
                $key = $menu['key'];
                if (isset($records[$key])) {
                    $permissions[$key] = [
                        'is_visible' => (bool) $records[$key]->is_visible,
                        'can_access' => (bool) $records[$key]->can_access,
                    ];
                } else {
                    $permissions[$key] = $defaults[$key] ?? ['is_visible' => false, 'can_access' => false];
                }
            }

            return $permissions;
        });
    }

    /**
     * Persist role menu permissions and invalidate cache.
     *
     * @param  array<string, array{is_visible: bool, can_access: bool}>  $permissions
     */
    public static function savePermissionsForRole(Role $role, array $permissions, ?int $updatedBy = null): void
    {
        if (! Schema::hasTable('iam_role_menu_permissions')) {
            return;
        }

        $routeByKey = [];
        foreach (self::getMasterMenuList() as $menu) {
            $routeByKey[$menu['key']] = $menu['route'] ?? null;
        }

        foreach ($permissions as $menuKey => $perms) {
            IamRoleMenuPermission::updateOrCreate(
                [
                    'role_id' => $role->id,
                    'menu_key' => $menuKey,
                ],
                [
                    'route_name' => $routeByKey[$menuKey] ?? null,
                    'is_visible' => (bool) ($perms['is_visible'] ?? true),
                    'can_access' => (bool) ($perms['can_access'] ?? true),
                    'updated_by' => $updatedBy,
                ]
            );
        }

        self::flushRoleCache($role);
    }

    public static function flushRoleCache(Role $role): void
    {
        self::flushRoleIdCache((int) $role->id);
    }

    public static function flushRoleIdCache(int $roleId): void
    {
        $ver = (int) Cache::get(UnifiedAuthorizationService::GLOBAL_VERSION_KEY, 1);
        Cache::forget("iam:v{$ver}:menu_perms:role_{$roleId}");
        Cache::forget("iam:v{$ver}:route_to_menu_key_map");
    }

    public static function flushAllCache(): void
    {
        app(UnifiedAuthorizationService::class)->invalidateAllCache();
    }

    public static function syncAllRolesDefaults(): void
    {
        if (! Schema::hasTable('iam_role_menu_permissions')) {
            return;
        }

        foreach (Role::all() as $role) {
            $hasExisting = IamRoleMenuPermission::query()->where('role_id', $role->id)->exists();
            if (! $hasExisting) {
                self::savePermissionsForRole($role, self::getDefaultPermissionsForRole($role));
            }
        }
    }
}
