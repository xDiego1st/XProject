<?php

declare(strict_types=1);

namespace App\Platform\Search\Providers;

use App\Models\User;
use App\Platform\Contracts\GlobalSearchProviderContract;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class UserSearchProvider implements GlobalSearchProviderContract
{
    public function key(): string
    {
        return 'core.users';
    }

    public function label(): string
    {
        return __('navigation.command_palette.groups.users');
    }

    public function order(): int
    {
        return 20;
    }

    public function canSearch(User $user): bool
    {
        return $user->hasRole('SUPER-ADMIN')
            || $user->can('user.view')
            || $user->can('users.view');
    }

    /**
     * @return array<int, array{title: string, subtitle: string, url: string, icon: string, category: string}>
     */
    public function search(string $query, User $user, int $limit = 5): array
    {
        $needle = trim($query);
        if (mb_strlen($needle) < 2 || ! Schema::hasTable('users') || ! Route::has('admin.users.show')) {
            return [];
        }

        $builder = User::query()->with('roles');

        if (! $user->hasRole('SUPER-ADMIN')) {
            $actorLevel = $user->highestRoleLevel();
            $ownRoles = $user->getRoleNames()->all();
            $builder->whereHas('roles', static function ($q) use ($actorLevel, $ownRoles): void {
                $q->where('level', '<', $actorLevel);
                if ($ownRoles !== []) {
                    $q->whereNotIn('name', $ownRoles);
                }
            });
        }

        $likeOp = $builder->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $term = "%{$needle}%";

        $users = $builder
            ->where(static function ($q) use ($likeOp, $term): void {
                $q->where('name', $likeOp, $term)
                    ->orWhere('username', $likeOp, $term)
                    ->orWhere('email', $likeOp, $term);
            })
            ->orderBy('name')
            ->limit($limit)
            ->get(['id', 'name', 'username', 'email']);

        $results = [];
        foreach ($users as $target) {
            $roleName = $target->roles->first()?->name ?? 'USER';
            $results[] = [
                'title' => (string) $target->name,
                'subtitle' => "@{$target->username} • {$target->email} ({$roleName})",
                'url' => route('admin.users.show', ['id' => encrypt($target->id)]),
                'icon' => 'ni ni-user-alt',
                'category' => 'Pengguna',
            ];
        }

        return $results;
    }
}
