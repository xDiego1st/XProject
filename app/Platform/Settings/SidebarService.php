<?php

declare(strict_types=1);

namespace App\Platform\Settings;

use App\Models\Iam\IamSetting;
use App\Models\User;
use App\Platform\Iam\FeatureFlagService;
use App\Platform\Iam\SidebarMenuRegistry;
use App\Providers\PlatformExtensionsServiceProvider;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class SidebarService
{
    public function build(bool $withCounters = false): array
    {
        $user = Auth::user();
        $config = $this->getConfiguredMenuItems();
        $result = [];
        $lastHeading = null;
        $headingItems = [];

        foreach ($config as $item) {
            if (isset($item['heading'])) {
                $lastHeading = $item;
                $headingItems = [];

                continue;
            }

            if (! $this->canShow($item, $user)) {
                continue;
            }

            if (! empty($item['dynamic_spatie_roles'])) {
                $item['children'] = $this->buildDynamicRoleChildren($user);
            }

            if (! empty($item['dynamic_forms'])) {
                $item['children'] = $this->buildDynamicFormChildren();
            }

            if (! empty($item['children'])) {
                $children = [];
                foreach ($item['children'] as $child) {
                    if (! $this->canShow($child, $user)) {
                        continue;
                    }
                    $children[] = $child;
                }
                if (! empty($children)) {
                    $item['children'] = $children;
                    $headingItems[] = $item;
                }
            } elseif (! empty($item['route']) || ! empty($item['url'])) {
                $headingItems[] = $item;
            }

            if (! empty($headingItems)) {
                if ($lastHeading) {
                    $result[] = $lastHeading;
                    $lastHeading = null;
                }
                $result = array_merge($result, $headingItems);
                $headingItems = [];
            }
        }

        SmartNavigationService::enrichMenuItems($result);

        return $this->translateMenuTree($result);
    }

    /**
     * Translate menu headings, labels, and descriptions at runtime while keeping config/sidebar.php cacheable.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    protected function translateMenuTree(array $items): array
    {
        foreach ($items as &$item) {
            if (isset($item['heading']) && is_string($item['heading'])) {
                $item['heading'] = ui_trans($item['heading']);
            }
            if (isset($item['label']) && is_string($item['label'])) {
                $item['label'] = ui_trans($item['label']);
            }
            if (isset($item['desc']) && is_string($item['desc'])) {
                $item['desc'] = ui_trans($item['desc']);
            }
            if (! empty($item['children']) && is_array($item['children'])) {
                $item['children'] = $this->translateMenuTree($item['children']);
            }
        }
        unset($item);

        return $items;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function getConfiguredMenuItems(): array
    {
        $config = config('sidebar', []);
        if (! is_array($config)) {
            $config = [];
        }

        if (app()->bound(PlatformExtensionsServiceProvider::class)) {
            $extensionItems = app(PlatformExtensionsServiceProvider::class)->sidebarItems();
            if (! empty($extensionItems)) {
                $config = array_merge($config, $extensionItems);
            }
        }

        return $config;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function buildDynamicRoleChildren(mixed $user): array
    {
        $roles = Role::orderByDesc('level')->orderBy('id')->get();
        $actorLevel = (int) ($user?->roles()->max('level') ?? 0);
        $isSuperAdmin = $user && method_exists($user, 'hasRole') && $user->hasRole('SUPER-ADMIN');

        $dynamicChildren = [
            [
                'label' => 'Semua Pengguna',
                'icon' => 'ni ni-dot',
                'route' => 'admin.users.index',
                'params' => ['role' => 'all'],
                'counter' => [
                    'key' => 'users.total',
                    'model' => User::class,
                ],
                'desc' => 'Seluruh Akun Terdaftar',
            ],
        ];

        $userRoleNames = $user && method_exists($user, 'getRoleNames')
            ? $user->getRoleNames()->toArray()
            : [];

        foreach ($roles as $role) {
            if (! $isSuperAdmin) {
                if ((int) $role->level >= $actorLevel || in_array($role->name, $userRoleNames, true)) {
                    continue;
                }
            }

            $meta = config("roles.{$role->name}", []);
            $label = $meta['label'] ?? $role->name;
            $dynamicChildren[] = [
                'label' => $label,
                'icon' => 'ni ni-dot',
                'route' => 'admin.users.index',
                'params' => ['role' => Str::slug($role->name)],
                'counter' => [
                    'key' => 'users.by_role',
                    'model' => User::class,
                    'filters' => ['role' => $role->name],
                    'context' => ['role' => $role->name],
                ],
                'desc' => $meta['desc'] ?? "Role: {$role->name}",
                'min_role_level' => (int) $role->level,
            ];
        }

        return $dynamicChildren;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function buildDynamicFormChildren(): array
    {
        if (! (bool) config('platform.extensions.dynamic_forms.enabled', true)) {
            return [];
        }

        $forms = Cache::remember('sidebar_dynamic_forms_'.app()->getLocale(), 60, static function (): array {
            try {
                if (! Schema::hasTable('forms')) {
                    return [];
                }

                return DB::table('forms')
                    ->select('id', 'name', 'slug', 'description', 'is_active')
                    ->where('is_active', true)
                    ->orderBy('id')
                    ->get()
                    ->map(static fn (object $form): array => [
                        'id' => $form->id,
                        'name' => $form->name,
                        'slug' => $form->slug,
                        'desc' => $form->description,
                    ])
                    ->all();
            } catch (\Throwable) {
                return [];
            }
        });

        $formChildren = [];
        $answerModelClass = 'App\\Models\\DinamisForm\\FormAnswer';

        if (is_iterable($forms)) {
            foreach ($forms as $form) {
                $id = is_array($form) ? ($form['id'] ?? null) : ($form->id ?? null);
                $name = is_array($form) ? ($form['name'] ?? null) : ($form->name ?? null);
                $slug = is_array($form) ? ($form['slug'] ?? null) : ($form->slug ?? null);
                $desc = is_array($form) ? ($form['desc'] ?? null) : ($form->desc ?? null);

                if (! $name || ! $slug) {
                    continue;
                }

                $child = [
                    'label' => $name,
                    'icon' => 'ni ni-file-text',
                    'route' => 'admin.forms.fill',
                    'params' => ['slug' => $slug],
                ];

                if ($id) {
                    $counter = [
                        'key' => 'dynamic_forms.submissions',
                        'context' => ['form_id' => $id],
                        'filters' => ['form_id' => $id],
                    ];

                    if (class_exists($answerModelClass)) {
                        $counter['model'] = $answerModelClass;
                    }

                    $child['counter'] = $counter;
                }

                if ($desc) {
                    $child['desc'] = Str::limit((string) $desc, 38);
                }

                $formChildren[] = $child;
            }
        }

        return $formChildren;
    }

    protected function canShow(array $item, mixed $user): bool
    {
        if (! $user) {
            return false;
        }

        // 2-Tier Extension Config Gate (DEC-05)
        if (! empty($item['extension'])) {
            $extKey = (string) $item['extension'];
            if (! (bool) config("platform.extensions.{$extKey}.enabled", true)) {
                return false;
            }
        }

        if (! empty($item['feature'])) {
            $featureKey = (string) $item['feature'];
            if (str_starts_with($featureKey, 'module.')) {
                $extKey = substr($featureKey, 7);
                if (! (bool) config("platform.extensions.{$extKey}.enabled", true)) {
                    return false;
                }
            }

            if (! app(FeatureFlagService::class)->isEnabled($featureKey, $user)) {
                return false;
            }
        }

        if (! empty($item['dynamic_forms'])) {
            if (! (bool) config('platform.extensions.dynamic_forms.enabled', true)) {
                return false;
            }
            if (! app(FeatureFlagService::class)->isEnabled('module.dynamic_forms', $user)) {
                return false;
            }
        }

        if (isset($item['min_role_level']) && method_exists($user, 'highestRoleLevel')) {
            if ($user->highestRoleLevel() < $item['min_role_level']) {
                return false;
            }
        }

        if (isset($item['roles']) && method_exists($user, 'hasAnyRole')) {
            if (! $user->hasAnyRole($item['roles'])) {
                return false;
            }
        }

        if (! empty($item['check_ttd_allowed'])) {
            if (! (bool) config('platform.extensions.digital_signature.enabled', true)) {
                return false;
            }

            $allowedRoles = IamSetting::get('ttd.allowed_roles', ['SUPER-ADMIN', 'ADMIN']);
            if (is_string($allowedRoles)) {
                $allowedRoles = json_decode($allowedRoles, true) ?: [$allowedRoles];
            }
            if (! is_array($allowedRoles)) {
                return false;
            }
            $allowedRoles = array_values(array_unique(array_map(
                static fn ($r) => strtoupper((string) $r) === 'ADMINISTRATOR' ? 'ADMIN' : $r,
                $allowedRoles
            )));
            if (! $user->hasAnyRole($allowedRoles)) {
                return false;
            }
        }

        // Menu matrix visibility check (iam_role_menu_permissions)
        $isSuperAdmin = method_exists($user, 'hasRole') && $user->hasRole('SUPER-ADMIN');
        if (! $isSuperAdmin && ! empty($item['route'])) {
            $routeMap = SidebarMenuRegistry::getRouteToMenuKeyMap();
            $menuKey = $item['menu_key'] ?? ($routeMap[$item['route']] ?? null);
            if ($menuKey !== null && method_exists($user, 'roles') && $user->roles->isNotEmpty()) {
                $menuVisible = false;
                foreach ($user->roles as $role) {
                    $perms = SidebarMenuRegistry::getPermissionsForRole($role);
                    if (! empty($perms[$menuKey]['is_visible']) && ! empty($perms[$menuKey]['can_access'])) {
                        $menuVisible = true;
                        break;
                    }
                }
                if (! $menuVisible) {
                    return false;
                }
            }
        }

        if (! empty($item['permissions'])) {
            foreach ($item['permissions'] as $permission) {
                if ($user->can($permission)) {
                    return true;
                }
            }

            return false;
        }

        return true;
    }
}
