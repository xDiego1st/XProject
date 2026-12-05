<?php

declare(strict_types=1);

namespace App\Extensions\Reporting\Sources;

use App\Models\User;
use App\Platform\Contracts\ReportSourceContract;
use Illuminate\Support\Facades\Schema;

class UsersReportSource implements ReportSourceContract
{
    public function key(): string
    {
        return 'users';
    }

    public function label(): string
    {
        return 'Direktori Pengguna';
    }

    public function description(): string
    {
        return 'Laporan akun pengguna, peran, status aktif, dan tanggal registrasi (tanpa kredensial sensitif).';
    }

    public function requiredPermission(): string
    {
        return 'user.view';
    }

    public function canAccess(User $user): bool
    {
        return $user->hasRole('SUPER-ADMIN') || $user->can('user.view') || $user->can('users.view');
    }

    /**
     * @return array<string, string>
     */
    public function columns(): array
    {
        return [
            'id' => 'ID',
            'name' => 'Nama Lengkap',
            'username' => 'Username',
            'email' => 'Email',
            'role' => 'Peran Utama',
            'status' => 'Status Akun',
            'created_at' => 'Tanggal Daftar',
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return iterable<int, array<string, mixed>>
     */
    public function rows(User $actor, array $filters = []): iterable
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        $query = User::query()->with('roles')->orderBy('id');

        if (! $actor->hasRole('SUPER-ADMIN')) {
            $level = $actor->highestRoleLevel();
            $ownRoles = $actor->getRoleNames()->all();
            $query->whereHas('roles', static function ($q) use ($level, $ownRoles): void {
                $q->where('level', '<', $level);
                if ($ownRoles !== []) {
                    $q->whereNotIn('name', $ownRoles);
                }
            });
        }

        if (! empty($filters['date_from'])) {
            $query->where('created_at', '>=', (string) $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->where('created_at', '<=', (string) $filters['date_to'].' 23:59:59');
        }

        foreach ($query->lazyById(200) as $user) {
            yield [
                'id' => $user->id,
                'name' => (string) $user->name,
                'username' => (string) $user->username,
                'email' => (string) $user->email,
                'role' => (string) ($user->roles->first()?->name ?? 'USER'),
                'status' => ((int) ($user->status_account ?? 1) === 1) ? 'Aktif' : 'Ditangguhkan',
                'created_at' => $user->created_at?->format('Y-m-d H:i:s') ?? '',
            ];
        }
    }
}
