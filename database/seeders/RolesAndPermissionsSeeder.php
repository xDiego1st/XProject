<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            // Dashboard
            'dashboard.view',
            'menu.dashboard',

            // Katalog Layanan & SOP
            'services.view',
            'services.manage',

            // Dynamic Forms Studio & Survey Dinamis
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

            // Configurable Workflow Engine
            'workflow.view',
            'workflow.manage',
            'workflow.transition',

            // Generic Import & Streaming Export Extension
            'import_export.view',
            'import_export.manage',
            'import_export.execute',
            'import_export.export',

            // Organization Scope Extension
            'organization_scope.view',
            'organization_scope.manage',

            // Format Pesan WhatsApp
            'whatsapp-templates.view',
            'whatsapp-templates.manage',

            // Format Penomoran Surat
            'letter-formats.view',
            'letter-formats.manage',

            // Manajemen Pengguna
            'users.view',
            'users.manage',
            'users.create',
            'users.update',
            'users.delete',
            'users.reset_password',
            'users.reset_2fa',
            'users.force_logout',
            'user.view',
            'user.create',
            'user.update',
            'user.delete',
            'user.reset_password',
            'user.reset_2fa',
            'user.force_logout',

            // IAM Center (Identitas & Hak Akses)
            'iam.view',
            'iam.manage',
            'iam.scopes.view',
            'iam.scopes.manage',
            'iam.scopes.bypass',
            'menu.iam_center',

            // Notifikasi & Campaigns
            'notifications.view',
            'notifications.manage',
            'menu.notification',
            'campaigns.view',
            'campaigns.manage',

            // Profil Akun
            'profile.view',
            'profile.update',

            // Pengaturan TTD (Tanda Tangan Elektronik)
            'signature.view',
            'signature.manage',

            // Pengaturan Sistem & Monitor
            'menu.system_center',
            'menu.cloud_storage_center',
            'menu.web_settings',
            'system.overview.view',
            'system.maintenance.manage',
            'system.queue.view',
            'system.queue.manage',
            'system.scheduler.view',
            'system.scheduler.run',
            'system.database.view',
            'system.database.manage',
            'system.backup.manage',
            'system.logs.view',
            'system.diagnostics.telescope',
            'security.center.view',
            'security.center.manage',
            'security.sessions.manage',
            'security.sensitive.reveal',
            'security.sensitive.export',
            'audit.logs.view',
            'audit.logs.export',
            'storage.center.view',
            'storage.center.manage',
            'settings.view',
            'settings.manage',

            // Curated Utility Extensions (API Access Keys, Visitor Analytics, Short URLs)
            'access-keys.view',
            'access-keys.manage',
            'visitor.view',
            'visitor.manage',
            'short_urls.view',
            'short_urls.manage',
        ];

        foreach ($permissions as $permName) {
            Permission::firstOrCreate(['name' => $permName, 'guard_name' => 'web']);
        }

        $roleScale = config('platform.role_scale', [
            'SUPER-ADMIN' => 100,
            'ADMIN' => 80,
            'MANAGER' => 50,
            'USER' => 10,
        ]);

        $superAdmin = Role::firstOrCreate(['name' => 'SUPER-ADMIN', 'guard_name' => 'web']);
        if ($superAdmin->wasRecentlyCreated || $superAdmin->level === null) {
            $superAdmin->update(['level' => (int) ($roleScale['SUPER-ADMIN'] ?? 100)]);
        }

        $admin = Role::firstOrCreate(['name' => 'ADMIN', 'guard_name' => 'web']);
        if ($admin->wasRecentlyCreated || $admin->level === null) {
            $admin->update(['level' => (int) ($roleScale['ADMIN'] ?? 80)]);
        }

        $manager = Role::firstOrCreate(['name' => 'MANAGER', 'guard_name' => 'web']);
        if ($manager->wasRecentlyCreated || $manager->level === null) {
            $manager->update(['level' => (int) ($roleScale['MANAGER'] ?? 50)]);
        }

        $user = Role::firstOrCreate(['name' => 'USER', 'guard_name' => 'web']);
        if ($user->wasRecentlyCreated || $user->level === null) {
            $user->update(['level' => (int) ($roleScale['USER'] ?? 10)]);
        }

        // SUPER-ADMIN: Semua permission
        $superAdmin->syncPermissions(Permission::all());

        // ADMIN: Hak akses operasional administrasi lengkap (tanpa IAM Center secara default)
        $adminPermissions = [
            'dashboard.view',
            'menu.dashboard',
            'services.view',
            'services.manage',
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
            'workflow.view',
            'workflow.manage',
            'workflow.transition',
            'import_export.view',
            'import_export.manage',
            'import_export.execute',
            'import_export.export',
            'whatsapp-templates.view',
            'whatsapp-templates.manage',
            'letter-formats.view',
            'letter-formats.manage',
            'users.view',
            'users.manage',
            'users.create',
            'users.update',
            'users.delete',
            'users.reset_password',
            'users.reset_2fa',
            'users.force_logout',
            'user.view',
            'user.create',
            'user.update',
            'user.delete',
            'user.reset_password',
            'user.reset_2fa',
            'user.force_logout',
            'notifications.view',
            'notifications.manage',
            'menu.notification',
            'campaigns.view',
            'campaigns.manage',
            'profile.view',
            'profile.update',
            'signature.view',
            'signature.manage',
            'menu.web_settings',
        ];
        if ($admin->wasRecentlyCreated || $admin->permissions()->count() === 0) {
            $admin->syncPermissions($adminPermissions);
        }

        // MANAGER: Hak akses operasional modul & laporan
        $managerPermissions = [
            'dashboard.view',
            'menu.dashboard',
            'services.view',
            'surveys.view',
            'forms.view',
            'forms.submissions.view',
            'forms.submissions.create',
            'forms.reports.view',
            'formanswer.view',
            'formanswer.create',
            'formanswer.update',
            'workflow.view',
            'workflow.transition',
            'notifications.view',
            'menu.notification',
            'profile.view',
            'profile.update',
        ];
        if ($manager->wasRecentlyCreated || $manager->permissions()->count() === 0) {
            $manager->syncPermissions($managerPermissions);
        }

        // USER: Akses Adaptive Dashboard Shell & self-service
        $userPermissions = [
            'dashboard.view',
            'menu.dashboard',
            'profile.view',
            'profile.update',
            'notifications.view',
            'forms.submissions.create',
            'formanswer.view',
            'formanswer.create',
        ];
        if ($user->wasRecentlyCreated || $user->permissions()->count() === 0) {
            $user->syncPermissions($userPermissions);
        }

        User::whereDoesntHave('roles')->each(function (User $u) use ($user) {
            $u->assignRole($user);
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
