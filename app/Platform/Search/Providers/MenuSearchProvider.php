<?php

declare(strict_types=1);

namespace App\Platform\Search\Providers;

use App\Models\User;
use App\Platform\Contracts\GlobalSearchProviderContract;
use App\Platform\Iam\FeatureFlagService;
use App\Platform\Iam\MenuAccessRegistry;
use App\Platform\Iam\SidebarMenuRegistry;
use Illuminate\Support\Facades\Route;

class MenuSearchProvider implements GlobalSearchProviderContract
{
    public function key(): string
    {
        return 'core.menus';
    }

    public function label(): string
    {
        return 'Navigasi & Menu';
    }

    public function order(): int
    {
        return 10;
    }

    public function canSearch(User $user): bool
    {
        return true;
    }

    /**
     * @return array<int, array{title: string, subtitle: string, url: string, icon: string, category: string}>
     */
    public function search(string $query, User $user, int $limit = 6): array
    {
        $needle = mb_strtolower(trim($query));
        $results = [];

        foreach (SidebarMenuRegistry::getMasterMenuList() as $menu) {
            $routeName = (string) ($menu['route'] ?? '');
            if ($routeName === '' || ! Route::has($routeName)) {
                continue;
            }

            if (! $this->canAccessRoute($user, $routeName)) {
                continue;
            }

            $label = (string) ($menu['label'] ?? $routeName);
            $desc = (string) ($menu['desc'] ?? ($menu['heading'] ?? 'Menu'));

            if ($needle !== '') {
                $haystack = mb_strtolower($label.' '.$desc.' '.$routeName);
                if (! str_contains($haystack, $needle)) {
                    continue;
                }
            }

            try {
                $params = $routeName === 'admin.users.index' ? ['role' => 'ALL'] : [];
                $url = route($routeName, $params);
            } catch (\Throwable) {
                continue;
            }

            $results[] = [
                'title' => $label,
                'subtitle' => $desc,
                'url' => $url,
                'icon' => (string) ($menu['icon'] ?? 'ni ni-arrow-right'),
                'category' => 'Menu',
            ];

            if (count($results) >= $limit) {
                break;
            }
        }

        // Always offer self-service quick links when matching
        $personalShortcuts = [
            ['title' => 'Pengaturan Profil & Preferensi', 'subtitle' => 'Bahasa, zona waktu, 2FA, dan akun', 'route' => 'admin.profile.show', 'icon' => 'ni ni-user-circle'],
            ['title' => 'Pengajuan Hak Akses Saya', 'subtitle' => 'Self-service permohonan izin & peran', 'route' => 'admin.account.access-requests', 'icon' => 'ni ni-shield-check'],
            ['title' => 'Aktivitas Saya', 'subtitle' => 'Riwayat aktivitas pribadi', 'route' => 'admin.account.my-activity', 'icon' => 'ni ni-history'],
        ];

        foreach ($personalShortcuts as $shortcut) {
            if (count($results) >= $limit) {
                break;
            }
            if (! Route::has($shortcut['route'])) {
                continue;
            }
            if ($needle !== '' && ! str_contains(mb_strtolower($shortcut['title'].' '.$shortcut['subtitle']), $needle)) {
                continue;
            }

            $results[] = [
                'title' => $shortcut['title'],
                'subtitle' => $shortcut['subtitle'],
                'url' => route($shortcut['route']),
                'icon' => $shortcut['icon'],
                'category' => 'Akun',
            ];
        }

        return $results;
    }

    protected function canAccessRoute(User $user, string $routeName): bool
    {
        $extFlag = MenuAccessRegistry::getExtensionFlagForRoute($routeName);
        if ($extFlag !== null) {
            $extKey = str_starts_with($extFlag, 'module.') ? substr($extFlag, 7) : $extFlag;
            if (! (bool) config("platform.extensions.{$extKey}.enabled", true)) {
                return false;
            }
            if (! app(FeatureFlagService::class)->isEnabled($extFlag, $user)) {
                return false;
            }
        }

        if ($user->hasRole('SUPER-ADMIN') || $user->highestRoleLevel() >= (int) config('platform.role_scale.SUPER-ADMIN', 100)) {
            return true;
        }

        $required = MenuAccessRegistry::getRequiredPermissionsForRoute($routeName);
        if ($required !== []) {
            foreach ($required as $perm) {
                if ($user->can($perm)) {
                    return true;
                }
            }

            return false;
        }

        $primaryRole = $user->roles()->first();
        if ($primaryRole !== null) {
            $explicit = MenuAccessRegistry::checkRoleMenuAccess($primaryRole, $routeName);
            if ($explicit !== null) {
                return $explicit;
            }
        }

        return $routeName === 'admin.dashboard';
    }
}
