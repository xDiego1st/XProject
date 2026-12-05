<?php

declare(strict_types=1);

namespace App\Extensions\DigitalSignature;

use App\Models\User;
use App\Platform\Contracts\PlatformExtensionContract;
use App\Platform\Contracts\RegisteredFileManifestRegistry;
use App\Platform\Iam\FeatureFlagService;
use App\Services\Signature\SignatureService;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class DigitalSignatureExtension implements PlatformExtensionContract
{
    public function key(): string
    {
        return 'digital_signature';
    }

    public function name(): string
    {
        return 'Digital Signature';
    }

    public function featureFlagKey(): string
    {
        return 'module.digital_signature';
    }

    public function isEnabled(?User $user = null): bool
    {
        if (! (bool) config('platform.extensions.digital_signature.enabled', true)) {
            return false;
        }

        $resolvedUser = $user ?? auth()->user();

        return app(FeatureFlagService::class)->isEnabled(
            $this->featureFlagKey(),
            $resolvedUser instanceof User ? $resolvedUser : null
        );
    }

    /**
     * @return array<int, string|array<string, mixed>>
     */
    public function permissions(): array
    {
        return [
            [
                'name' => 'signature.view',
                'display_name' => 'Lihat Tanda Tangan Digital',
                'module' => 'digital_signature',
                'action' => 'view',
            ],
            [
                'name' => 'signature.manage',
                'display_name' => 'Kelola Pengaturan Tanda Tangan Digital',
                'module' => 'digital_signature',
                'action' => 'manage',
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function sidebarItems(): array
    {
        $configured = config('sidebar', []);
        if (is_array($configured)) {
            foreach ($configured as $item) {
                if (($item['route'] ?? null) === 'admin.signature.settings') {
                    return [];
                }
            }
        }

        if (! Route::has('admin.signature.settings')) {
            return [];
        }

        return [
            [
                'menu_key' => 'digital_signature',
                'label' => 'Pengaturan TTD',
                'icon' => 'ni ni-pen2',
                'route' => 'admin.signature.settings',
                'routes' => ['admin.signature.settings'],
                'roles' => ['SUPER-ADMIN', 'ADMIN'],
                'permissions' => ['signature.manage'],
                'check_ttd_allowed' => true,
                'feature' => $this->featureFlagKey(),
                'feature_flag' => $this->featureFlagKey(),
                'extension' => $this->key(),
            ],
        ];
    }

    /**
     * NFR-MAIN-001: Register users.signature_path inside DigitalSignatureExtension instead of Core.
     */
    public function registerFileManifests(RegisteredFileManifestRegistry $registry): void
    {
        $registry->register('extension.digital_signature.user_signatures', static function (): array {
            if (! Schema::hasTable('users') || ! Schema::hasColumn('users', 'signature_path')) {
                return [];
            }

            return User::withTrashed()
                ->whereNotNull('signature_path')
                ->where('signature_path', '!=', '')
                ->pluck('signature_path')
                ->map(static fn (mixed $path): string => ltrim(trim(str_replace('\\', '/', (string) $path)), '/'))
                ->filter(static fn (string $path): bool => $path !== '')
                ->values()
                ->all();
        });
    }

    public function boot(): void
    {
        if (! app()->bound(SignatureService::class)) {
            app()->singleton(SignatureService::class);
        }
    }
}
