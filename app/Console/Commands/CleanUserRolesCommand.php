<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class CleanUserRolesCommand extends Command
{
    protected $signature = 'users:clean-roles
                            {--dry-run : Pratinjau anomali role yang akan diperbaiki tanpa menyimpan perubahan ke database}
                            {--force : Izinkan eksekusi di lingkungan production dan lewati konfirmasi interaktif}';

    protected $description = 'Bersihkan anomali duplikasi role dan sinkronkan role standar sistem';

    public function handle(): int
    {
        $isDryRun = (bool) $this->option('dry-run');
        $isForce = (bool) $this->option('force');

        if (! $isDryRun && app()->isProduction() && ! $isForce) {
            $this->error('Perintah users:clean-roles diblokir di lingkungan production tanpa flag --force (gunakan --dry-run untuk simulasi).');

            return self::FAILURE;
        }

        if (! $isDryRun && ! $isForce && ! app()->runningUnitTests() && $this->input->isInteractive()) {
            $confirmed = $this->confirm(
                'Sinkronisasi ini akan memodifikasi role pengguna yang terdeteksi memiliki anomali. Lanjutkan?',
                false
            );

            if (! $confirmed) {
                $this->warn('Operasi users:clean-roles dibatalkan oleh operator.');

                return self::INVALID;
            }
        }

        $this->info($isDryRun
            ? '[DRY-RUN] Memindai anomali dan rencana sinkronisasi role pengguna...'
            : 'Memulai sinkronisasi dan pembersihan role pengguna...');

        $standardRoles = config('platform.role_scale', [
            'SUPER-ADMIN' => 100,
            'ADMIN' => 80,
            'MANAGER' => 50,
            'USER' => 10,
        ]);

        foreach ($standardRoles as $roleName => $level) {
            if ($isDryRun) {
                $existingRole = Role::where('name', $roleName)->where('guard_name', 'web')->first();
                if (! $existingRole) {
                    $this->line("[DRY-RUN] Akan membuat role standar '{$roleName}' (level {$level}).");
                } elseif ((int) $existingRole->level !== (int) $level) {
                    $this->line("[DRY-RUN] Akan memperbarui level role '{$roleName}': {$existingRole->level} -> {$level}.");
                }

                continue;
            }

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
                    $this->warn(($isDryRun ? '[DRY-RUN] Akan menyelaraskan' : 'Menyelaraskan')." akun @{$username}: [".implode(', ', $currentRoles)."] -> [{$expectedRole}]");
                    if (! $isDryRun) {
                        $user->syncRoles([$expectedRole]);
                    }
                }
            }
        }

        $adminRoles = ['SUPER-ADMIN', 'ADMIN', 'MANAGER'];
        $cleanedCount = 0;

        User::with('roles')->orderBy('id')->chunkById(200, function ($usersWithRoles) use ($adminRoles, &$cleanedCount, $isDryRun): void {
            foreach ($usersWithRoles as $user) {
                $roles = $user->roles->pluck('name')->toArray();

                if (count($roles) > 1) {
                    $hasAdminRole = count(array_intersect($roles, $adminRoles)) > 0;
                    $hasUserRole = in_array('USER', $roles);

                    if ($hasAdminRole && $hasUserRole) {
                        $adminRoleToKeep = array_values(array_intersect($roles, $adminRoles))[0];
                        $this->warn(($isDryRun ? '[DRY-RUN] ' : '')."User ID {$user->id} (@{$user->username}) memiliki role staf dan USER. Mempertahankan '{$adminRoleToKeep}' dan mencopot 'USER'.");
                        if (! $isDryRun) {
                            $user->syncRoles([$adminRoleToKeep]);
                        }
                        $cleanedCount++;

                        continue;
                    }

                    if ($user->username !== 'superadmin' && in_array('SUPER-ADMIN', $roles)) {
                        $otherRoles = array_values(array_diff($roles, ['SUPER-ADMIN']));
                        $roleToKeep = $otherRoles[0] ?? 'USER';
                        $this->warn(($isDryRun ? '[DRY-RUN] ' : '')."User ID {$user->id} (@{$user->username}) bukan superadmin tapi memiliki SUPER-ADMIN. Mempertahankan '{$roleToKeep}'.");
                        if (! $isDryRun) {
                            $user->syncRoles([$roleToKeep]);
                        }
                        $cleanedCount++;

                        continue;
                    }
                }

                if (empty($roles)) {
                    if ($isDryRun) {
                        $this->warn("[DRY-RUN] User ID {$user->id} (@{$user->username}) tidak memiliki role. Akan diberikan role 'USER'.");
                    } else {
                        $user->syncRoles(['USER']);
                    }
                    $cleanedCount++;
                }
            }
        });

        if (! $isDryRun) {
            app()[PermissionRegistrar::class]->forgetCachedPermissions();
        }

        $this->info($isDryRun
            ? "[DRY-RUN] Simulasi selesai! {$cleanedCount} anomali role terdeteksi (tidak ada perubahan database)."
            : "Pembersihan selesai! {$cleanedCount} anomali role telah diperbaiki.");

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
