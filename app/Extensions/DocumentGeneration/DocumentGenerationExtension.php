<?php

declare(strict_types=1);

namespace App\Extensions\DocumentGeneration;

use App\Extensions\DocumentGeneration\Models\DocumentTemplate;
use App\Extensions\DocumentGeneration\Models\GeneratedDocument;
use App\Extensions\DocumentGeneration\Services\DocumentGenerationService;
use App\Models\User;
use App\Platform\Contracts\PlatformExtensionContract;
use App\Platform\Contracts\RegisteredFileManifestRegistry;
use App\Platform\Iam\FeatureFlagService;
use App\Policies\DocumentGenerationPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class DocumentGenerationExtension implements PlatformExtensionContract
{
    public function key(): string
    {
        return 'document_generation';
    }

    public function isEnabled(?User $user = null): bool
    {
        if (! (bool) config('platform.extensions.document_generation.enabled', true)) {
            return false;
        }

        $resolvedUser = $user ?? auth()->user();

        return app(FeatureFlagService::class)->isEnabled(
            'module.document_generation',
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
                'name' => 'documents.view',
                'display_name' => 'Lihat Template & Dokumen Terbitan',
                'module' => 'document_generation',
                'action' => 'view',
            ],
            [
                'name' => 'documents.manage',
                'display_name' => 'Kelola Template & Terbitkan Dokumen Resmi',
                'module' => 'document_generation',
                'action' => 'manage',
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function sidebarItems(): array
    {
        if (! Route::has('admin.system.documents.index')) {
            return [];
        }

        return [
            [
                'menu_key' => 'documents',
                'label' => 'Document Center',
                'icon' => 'ni ni-file-docs',
                'route' => 'admin.system.documents.index',
                'routes' => ['admin.system.documents.index'],
                'roles' => ['SUPER-ADMIN', 'ADMIN'],
                'permissions' => ['documents.view', 'documents.manage'],
                'feature' => 'module.document_generation',
                'feature_flag' => 'module.document_generation',
                'extension' => $this->key(),
            ],
        ];
    }

    public function registerFileManifests(RegisteredFileManifestRegistry $registry): void
    {
        $registry->register('ext.document_generation.files', static function (): array {
            if (! Schema::hasTable('generated_documents')) {
                return [];
            }

            return GeneratedDocument::withTrashed()
                ->whereNotNull('storage_path')
                ->where('storage_path', '!=', '')
                ->pluck('storage_path')
                ->all();
        });
    }

    public function boot(): void
    {
        if (! app()->bound(DocumentGenerationService::class)) {
            app()->singleton(DocumentGenerationService::class);
        }

        Gate::policy(DocumentTemplate::class, DocumentGenerationPolicy::class);
        Gate::policy(GeneratedDocument::class, DocumentGenerationPolicy::class);
    }
}
