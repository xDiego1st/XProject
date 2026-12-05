<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class CleanUserRolesCommand extends Command
{
    protected $signature = 'users:clean-roles';

    protected $description = 'Bersihkan anomali duplikasi role dan sinkronkan role standar sistem';

    public function handle(): int
    {
        $this->info('Memulai sinkronisasi dan pembersihan role pengguna...');

        $standardRoles = config('platform.role_scale', [
            'SUPER-ADMIN' => 100,
            'ADMIN' => 80,
            'MANAGER' => 50,
            'USER' => 10,
        ]);

        foreach ($standardRoles as $roleName => $level) {
            $r = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web'], ['level' => $level]);
            if ((int) $r->level !== (int) $level) {
                $r->level = (int) $level;
                $r->save();
            }
        }

        $knownSystemAccounts = [
            'superadmin' => 'SUPER-ADMIN',
            'admin' => 'ADMIN',
        ];

        foreach ($knownSystemAccounts as $username => $expectedRole) {
            $user = User::where('username', $username)->first();
            if ($user) {
                $currentRoles = $user->getRoleNames()->toArray();
                if ($currentRoles !== [$expectedRole]) {
                    $this->warn("Menyelaraskan akun @{$username}: [".implode(', ', $currentRoles)."] -> [{$expectedRole}]");
                    $user->syncRoles([$expectedRole]);
                }
            }
        }

        $adminRoles = ['SUPER-ADMIN', 'ADMIN', 'MANAGER'];
        $cleanedCount = 0;

        User::with('roles')->orderBy('id')->chunkById(200, function ($usersWithRoles) use ($adminRoles, &$cleanedCount): void {
            foreach ($usersWithRoles as $user) {
                $roles = $user->roles->pluck('name')->toArray();

                if (count($roles) > 1) {
                    $hasAdminRole = count(array_intersect($roles, $adminRoles)) > 0;
                    $hasUserRole = in_array('USER', $roles);

                    if ($hasAdminRole && $hasUserRole) {
                        $adminRoleToKeep = array_values(array_intersect($roles, $adminRoles))[0];
                        $this->warn("User ID {$user->id} (@{$user->username}) memiliki role staf dan USER. Mempertahankan '{$adminRoleToKeep}' dan mencopot 'USER'.");
                        $user->syncRoles([$adminRoleToKeep]);
                        $cleanedCount++;

                        continue;
                    }

                    if ($user->username !== 'superadmin' && in_array('SUPER-ADMIN', $roles)) {
                        $otherRoles = array_values(array_diff($roles, ['SUPER-ADMIN']));
                        $roleToKeep = $otherRoles[0] ?? 'USER';
                        $this->warn("User ID {$user->id} (@{$user->username}) bukan superadmin tapi memiliki SUPER-ADMIN. Mempertahankan '{$roleToKeep}'.");
                        $user->syncRoles([$roleToKeep]);
                        $cleanedCount++;

                        continue;
                    }
                }

                if (empty($roles)) {
                    $user->syncRoles(['USER']);
                    $cleanedCount++;
                }
            }
        });

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $this->info("Pembersihan selesai! {$cleanedCount} anomali role telah diperbaiki.");

        $this->table(
            ['ID', 'Role Name', 'Level', 'Total Pengguna'],
            Role::withCount('users')->orderBy('level', 'desc')->get()->map(fn ($r) => [
                $r->id,
                $r->name,
                $r->level,
                $r->users_count,
            ])
        );

        return self::SUCCESS;
    }
}
