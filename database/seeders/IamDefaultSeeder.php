<?php

namespace Database\Seeders;

use App\Models\Iam\IamFeatureFlag;
use App\Models\Iam\IamPermissionGroup;
use App\Models\Iam\IamPermissionGroupItem;
use App\Models\Iam\IamRoleMetadata;
use App\Models\Iam\IamSetting;
use App\Platform\Iam\SidebarMenuRegistry;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class IamDefaultSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Default Permission Groups
        $groups = [
            ['name' => 'dashboard', 'slug' => 'dashboard', 'display_name' => 'Dashboard & Ringkasan', 'icon' => 'ni ni-dashboard', 'color' => 'indigo', 'sort_order' => 1],
            ['name' => 'layanan_sop', 'slug' => 'layanan_sop', 'display_name' => 'Katalog Layanan & SOP', 'icon' => 'ni ni-grid-alt', 'color' => 'azure', 'sort_order' => 2],
            ['name' => 'surveys', 'slug' => 'surveys', 'display_name' => 'Form Dinamis', 'icon' => 'ni ni-clipboard-check', 'color' => 'info', 'sort_order' => 3],
            ['name' => 'workflow', 'slug' => 'workflow', 'display_name' => 'Workflow Engine', 'icon' => 'ni ni-git-branch', 'color' => 'purple', 'sort_order' => 4],
            ['name' => 'format_templates', 'slug' => 'format_templates', 'display_name' => 'Format Pesan & Penomoran Surat', 'icon' => 'ni ni-file-text', 'color' => 'teal', 'sort_order' => 5],
            ['name' => 'user_management', 'slug' => 'user_management', 'display_name' => 'Manajemen Pengguna', 'icon' => 'ni ni-users', 'color' => 'primary', 'sort_order' => 6],
            ['name' => 'iam_center', 'slug' => 'iam_center', 'display_name' => 'IAM CENTER', 'icon' => 'ni ni-shield-star', 'color' => 'danger', 'sort_order' => 7],
            ['name' => 'account_settings', 'slug' => 'account_settings', 'display_name' => 'Akun, Notifikasi & TTD', 'icon' => 'ni ni-user-circle', 'color' => 'secondary', 'sort_order' => 8],
            ['name' => 'system_infrastructure', 'slug' => 'system_infrastructure', 'display_name' => 'Sistem & Infrastruktur', 'icon' => 'ni ni-setting', 'color' => 'cyan', 'sort_order' => 9],
            ['name' => 'campaigns', 'slug' => 'campaigns', 'display_name' => 'Kampanye & Siaran', 'icon' => 'ni ni-send-alt', 'color' => 'indigo', 'sort_order' => 10],
            ['name' => 'import_export', 'slug' => 'import_export', 'display_name' => 'Impor & Ekspor Massal', 'icon' => 'ni ni-upload-cloud', 'color' => 'teal', 'sort_order' => 11],
            ['name' => 'organization_scope', 'slug' => 'organization_scope', 'display_name' => 'Unit Organisasi & Data Scope', 'icon' => 'ni ni-building', 'color' => 'azure', 'sort_order' => 12],
        ];

        foreach ($groups as $group) {
            IamPermissionGroup::updateOrCreate(
                ['name' => $group['name']],
                $group
            );
        }

        // 1.1. Hubungkan Permission ke Modul Group
        $groupPermissions = [
            'dashboard' => ['dashboard.view', 'menu.dashboard'],
            'layanan_sop' => ['services.view', 'services.manage'],
            'surveys' => [
                'surveys.view',
                'surveys.manage',
                'forms.view',
                'forms.manage',
                'forms.publish',
                'forms.submissions.view',
                'forms.submissions.create',
                'forms.submissions.manage',
                'forms.submissions.export',
                'forms.reports.view',
                'formanswer.view',
                'formanswer.create',
                'formanswer.update',
                'formanswer.delete',
            ],
            'workflow' => ['workflow.view', 'workflow.manage', 'workflow.transition'],
            'campaigns' => ['campaigns.view', 'campaigns.manage'],
            'format_templates' => ['whatsapp-templates.view', 'whatsapp-templates.manage', 'letter-formats.view', 'letter-formats.manage'],
            'user_management' => [
                'users.view', 'users.manage', 'users.create', 'users.update', 'users.delete',
                'users.reset_password', 'users.reset_2fa', 'users.force_logout',
                'user.view', 'user.create', 'user.update', 'user.delete', 'user.reset_password', 'user.reset_2fa', 'user.force_logout',
            ],
            'iam_center' => ['iam.view', 'iam.manage', 'iam.scopes.view', 'iam.scopes.manage', 'iam.scopes.bypass', 'menu.iam_center'],
            'account_settings' => ['profile.view', 'profile.update', 'notifications.view', 'notifications.manage', 'menu.notification', 'signature.view', 'signature.manage'],
            'system_infrastructure' => [
                'menu.system_center', 'menu.cloud_storage_center', 'menu.web_settings',
                'system.overview.view', 'system.maintenance.manage',
                'system.queue.view', 'system.queue.manage',
                'system.scheduler.view', 'system.scheduler.run',
                'system.database.view', 'system.database.manage',
                'system.backup.manage', 'system.logs.view', 'system.diagnostics.telescope',
                'security.center.view', 'security.center.manage', 'security.sessions.manage',
                'security.sensitive.reveal', 'security.sensitive.export',
                'audit.logs.view', 'audit.logs.export',
                'storage.center.view', 'storage.center.manage',
                'settings.view', 'settings.manage',
                'access-keys.view', 'access-keys.manage',
                'visitor.view', 'visitor.manage',
                'short_urls.view', 'short_urls.manage',
            ],
            'import_export' => ['import_export.view', 'import_export.manage', 'import_export.execute', 'import_export.export'],
            'organization_scope' => ['organization_scope.view', 'organization_scope.manage'],
        ];

        $hasLegacyGroupItems = Schema::hasTable('iam_permission_group_items');

        foreach ($groupPermissions as $groupName => $permNames) {
            $groupModel = IamPermissionGroup::where('name', $groupName)->first();
            if (! $groupModel) {
                continue;
            }
            $sortOrder = 1;
            foreach ($permNames as $pName) {
                $pModel = Permission::firstOrCreate(['name' => $pName, 'guard_name' => 'web']);
                if ($pModel) {
                    $parts = explode('.', $pName, 2);
                    $pModel->forceFill([
                        'group_id' => $groupModel->id,
                        'module' => $parts[0] ?? $groupName,
                        'action' => $parts[1] ?? 'access',
                        'display_name' => Str::headline(str_replace(['.', '_', '-'], ' ', $pName)),
                        'is_system' => true,
                    ])->save();

                    if ($hasLegacyGroupItems) {
                        IamPermissionGroupItem::updateOrCreate(
                            ['group_id' => $groupModel->id, 'permission_id' => $pModel->id],
                            ['sort_order' => $sortOrder++]
                        );
                    }
                }
            }
        }

        // 2. Default IAM Settings
        $settings = [
            ['key' => 'iam.default_role', 'value' => 'USER', 'type' => 'string', 'group' => 'general'],
            ['key' => 'iam.require_approval', 'value' => 'false', 'type' => 'boolean', 'group' => 'general'],
            ['key' => 'iam.max_sessions', 'value' => '5', 'type' => 'integer', 'group' => 'session'],
            ['key' => 'iam.session_lifetime', 'value' => '120', 'type' => 'integer', 'group' => 'session'],
            ['key' => 'iam.audit.retention_days', 'value' => '180', 'type' => 'integer', 'group' => 'audit'],
            ['key' => 'iam.notification.on_role_change', 'value' => 'true', 'type' => 'boolean', 'group' => 'notification'],
            ['key' => 'iam.notification.on_override_change', 'value' => 'true', 'type' => 'boolean', 'group' => 'notification'],
            ['key' => 'iam.notification.on_access_request', 'value' => 'true', 'type' => 'boolean', 'group' => 'notification'],
            ['key' => 'ttd.allowed_roles', 'value' => json_encode(['SUPER-ADMIN', 'ADMIN']), 'type' => 'json', 'group' => 'signature'],
        ];

        foreach ($settings as $setting) {
            IamSetting::updateOrCreate(
                ['key' => $setting['key']],
                $setting
            );
        }

        $roleScale = config('platform.role_scale', [
            'SUPER-ADMIN' => 100,
            'ADMIN' => 80,
            'MANAGER' => 50,
            'USER' => 10,
        ]);

        // 3. Default Role Metadata
        $roleMetadata = [
            [
                'role_name' => 'SUPER-ADMIN',
                'display_name' => 'Super Administrator',
                'description' => 'Akses kendali penuh atas arsitektur sistem, IAM, dan keamanan platform.',
                'level' => (int) ($roleScale['SUPER-ADMIN'] ?? 100),
                'is_system' => true,
                'color' => 'danger',
                'icon' => 'ni ni-shield-star',
            ],
            [
                'role_name' => 'ADMIN',
                'display_name' => 'Administrator',
                'description' => 'Pengelola operasional aplikasi, pengguna, dan layanan.',
                'level' => (int) ($roleScale['ADMIN'] ?? 80),
                'is_system' => true,
                'color' => 'primary',
                'icon' => 'ni ni-shield-check',
            ],
            [
                'role_name' => 'MANAGER',
                'display_name' => 'Manager',
                'description' => 'Supervisor operasional modul dan pelaporan.',
                'level' => (int) ($roleScale['MANAGER'] ?? 50),
                'is_system' => true,
                'color' => 'info',
                'icon' => 'ni ni-briefcase',
            ],
            [
                'role_name' => 'USER',
                'display_name' => 'Pengguna',
                'description' => 'Pengguna standar aplikasi dengan akses Adaptive Dashboard Shell.',
                'level' => (int) ($roleScale['USER'] ?? 10),
                'is_system' => true,
                'color' => 'secondary',
                'icon' => 'ni ni-user',
            ],
        ];

        $hasLegacyRoleMetadata = Schema::hasTable('iam_role_metadata');

        foreach ($roleMetadata as $meta) {
            $role = Role::firstOrCreate(['name' => $meta['role_name'], 'guard_name' => 'web']);
            $role->update([
                'level' => $meta['level'],
                'description' => $meta['description'],
                'is_system' => $meta['is_system'],
            ]);

            if ($hasLegacyRoleMetadata) {
                IamRoleMetadata::updateOrCreate(
                    ['role_id' => $role->id],
                    [
                        'display_name' => $meta['display_name'],
                        'level' => $meta['level'],
                        'is_system' => $meta['is_system'],
                        'color' => $meta['color'],
                        'icon' => $meta['icon'],
                        'is_template' => true,
                    ]
                );
            }
        }

        if ($hasLegacyRoleMetadata) {
            $activeRoleIds = Role::whereIn('name', ['SUPER-ADMIN', 'ADMIN', 'MANAGER', 'USER'])->pluck('id');
            IamRoleMetadata::whereNotIn('role_id', $activeRoleIds)->delete();
        }

        // 4. Default Feature Flags (synced with config/platform.php extensions)
        $featureFlags = [
            ['key' => 'module.dynamic_forms', 'display_name' => 'Extension: Dynamic Forms', 'is_enabled' => true, 'category' => 'extension'],
            ['key' => 'module.service_catalog', 'display_name' => 'Extension: Service Catalog', 'is_enabled' => true, 'category' => 'extension'],
            ['key' => 'module.import_export', 'display_name' => 'Extension: Import & Streaming Export', 'is_enabled' => true, 'category' => 'extension'],
            ['key' => 'module.campaigns', 'display_name' => 'Extension: Notification Campaigns', 'is_enabled' => true, 'category' => 'extension'],
            ['key' => 'module.organization_scope', 'display_name' => 'Extension: Organization Scope', 'is_enabled' => true, 'category' => 'extension'],
            ['key' => 'module.document_numbering', 'display_name' => 'Extension: Document Numbering', 'is_enabled' => true, 'category' => 'extension'],
            ['key' => 'module.digital_signature', 'display_name' => 'Extension: Digital Signature', 'is_enabled' => true, 'category' => 'extension'],
            ['key' => 'module.api_access_keys', 'display_name' => 'Extension: API Access Keys', 'is_enabled' => true, 'category' => 'extension'],
            ['key' => 'module.visitor_analytics', 'display_name' => 'Extension: Visitor Analytics', 'is_enabled' => true, 'category' => 'extension'],
            ['key' => 'module.short_urls', 'display_name' => 'Extension: Short URLs', 'is_enabled' => true, 'category' => 'extension'],
        ];

        foreach ($featureFlags as $flag) {
            IamFeatureFlag::updateOrCreate(
                ['key' => $flag['key']],
                $flag
            );
        }

        // 5. Default Role Menu Access Matrix
        SidebarMenuRegistry::syncAllRolesDefaults();
    }
}
