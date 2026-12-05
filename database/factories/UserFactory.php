<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class UserFactory extends Factory
{
    protected $model = User::class;

    protected static ?string $passwordHash = null;

    public function configure(): static
    {
        return $this->afterCreating(function (User $user) {
            if ($user->roles()->count() === 0 && ! $user->hasAnyRole()) {
                $role = Role::firstOrCreate(['name' => 'USER', 'guard_name' => 'web'], ['level' => config('platform.role_scale.USER', 10)]);
                $user->assignRole($role);
            }
        });
    }

    public function definition(): array
    {
        static::$passwordHash ??= Hash::make('password');

        $uniqueNum = fake()->unique()->numberBetween(100000, 999999);
        $cleanUsername = strtolower(fake()->unique()->lexify('user_????')).'_'.$uniqueNum;
        $cleanPhone = '+62812'.fake()->numerify('########');

        return [
            'name' => fake()->name(),
            'username' => $cleanUsername,
            'email' => $cleanUsername.'@example.test',
            'email_verified_at' => now(),
            'password' => static::$passwordHash,
            'remember_token' => Str::random(10),
            'profile_photo_path' => null,
            'current_team_id' => null,
            'alamat' => fake()->streetAddress().', '.fake()->city(),
            'keterangan_alamat' => null,
            'phone_e164' => $cleanPhone,
            'status_account' => 1,
        ];
    }

    /**
     * State: Pengguna khusus performance testing dengan penanda jelas
     */
    public function performance(?string $batchId = null): static
    {
        $batch = $batchId ?: date('Ymd_His');

        return $this->state(function (array $attributes) use ($batch) {
            $uniqueId = fake()->unique()->numberBetween(100000, 999999);
            $username = 'perf_'.$batch.'_'.$uniqueId;

            return [
                'username' => $username,
                'email' => $username.'@perf.example.test',
            ];
        });
    }

    /**
     * State: Profil pengguna belum lengkap (untuk pengujian validasi)
     */
    public function incompleteProfile(): static
    {
        return $this->state(fn () => [
            'status_account' => 0,
            'alamat' => null,
            'keterangan_alamat' => null,
        ]);
    }

    /**
     * State: Email belum terverifikasi
     */
    public function unverified(): static
    {
        return $this->state(fn () => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Compatibility no-op for Jetstream scaffold tests (teams feature is disabled in this starter).
     */
    public function withPersonalTeam(?callable $callback = null): static
    {
        return $this;
    }
}
