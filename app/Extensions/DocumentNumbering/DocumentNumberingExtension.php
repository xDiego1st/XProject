<?php

declare(strict_types=1);

namespace App\Extensions\DocumentNumbering;

use App\Models\LetterFormat;
use App\Models\User;
use App\Platform\Contracts\PlatformExtensionContract;
use App\Platform\Contracts\RegisteredFileManifestRegistry;
use App\Platform\Iam\FeatureFlagService;
use App\Policies\LetterFormatPolicy;
use App\Services\LetterFormat\LetterNumberService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

class DocumentNumberingExtension implements PlatformExtensionContract
{
    public function key(): string
    {
        return 'document_numbering';
    }

    public function name(): string
    {
        return 'Document Numbering';
    }

    public function featureFlagKey(): string
    {
        return 'module.document_numbering';
    }

    public function isEnabled(?User $user = null): bool
    {
        if (! (bool) config('platform.extensions.document_numbering.enabled', true)) {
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
                'name' => 'letter-formats.view',
                'display_name' => 'Lihat Format Penomoran Surat',
                'module' => 'document_numbering',
                'action' => 'view',
            ],
            [
                'name' => 'letter-formats.manage',
                'display_name' => 'Kelola Format Penomoran Surat',
                'module' => 'document_numbering',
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
                if (($item['route'] ?? null) === 'admin.system.letter-formats.index') {
                    return [];
                }
            }
        }

        if (! Route::has('admin.system.letter-formats.index')) {
            return [];
        }

        return [
            [
                'menu_key' => 'letter_formats',
                'label' => 'Format Penomoran Surat',
                'icon' => 'ni ni-file-text',
                'route' => 'admin.system.letter-formats.index',
                'routes' => ['admin.system.letter-formats.index'],
                'roles' => ['SUPER-ADMIN', 'ADMIN'],
                'permissions' => ['letter-formats.view', 'letter-formats.manage'],
                'feature' => $this->featureFlagKey(),
                'feature_flag' => $this->featureFlagKey(),
                'extension' => $this->key(),
            ],
        ];
    }

    public function registerFileManifests(RegisteredFileManifestRegistry $registry): void
    {
        // Document numbering stores configuration templates in database only.
    }

    public function boot(): void
    {
        Gate::policy(LetterFormat::class, LetterFormatPolicy::class);

        if (! app()->bound(LetterNumberService::class)) {
            app()->singleton(LetterNumberService::class);
        }
    }
}
