<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UsersSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('UsersSeeder dilewati di environment production (gunakan CLI/admin provisioning untuk akun produksi).');

            return;
        }

        $users = [
            [
                'name' => 'Super Administrator',
                'username' => 'superadmin',
                'email' => 'superadmin@example.com',
                'password' => Hash::make('password'),
                'phone_e164' => '+6281234567891',
                'status_account' => 1,
                'email_verified_at' => now(),
                'roles' => ['SUPER-ADMIN'],
            ],
            [
                'name' => 'Administrator',
                'username' => 'admin',
                'email' => 'admin@example.com',
                'password' => Hash::make('password'),
                'phone_e164' => '+6281234567892',
                'status_account' => 1,
                'email_verified_at' => now(),
                'roles' => ['ADMIN'],
            ],
            [
                'name' => 'Pengguna Contoh',
                'username' => 'user',
                'email' => 'user@example.com',
                'password' => Hash::make('password'),
                'phone_e164' => '+6281234567893',
                'status_account' => 1,
                'email_verified_at' => now(),
                'roles' => ['USER'],
            ],
        ];

        foreach ($users as $row) {
            $roles = $row['roles'];
            unset($row['roles']);

            foreach ($roles as $roleName) {
                Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            }

            $user = User::query()
                ->where('username', $row['username'])
                ->orWhere('email', $row['email'])
                ->first();

            if (! $user) {
                $user = User::create($row);
            }

            if ($user->wasRecentlyCreated || $user->roles()->count() === 0) {
                $user->syncRoles($roles);
            }
        }

        User::whereDoesntHave('roles')->each(function (User $u) {
            $u->assignRole('USER');
        });
    }
}
