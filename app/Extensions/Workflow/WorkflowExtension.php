<?php

declare(strict_types=1);

namespace App\Extensions\Workflow;

use App\Extensions\Workflow\Models\WorkflowDefinition;
use App\Extensions\Workflow\Services\WorkflowEngineService;
use App\Models\User;
use App\Platform\Contracts\PlatformExtensionContract;
use App\Platform\Contracts\RegisteredFileManifestRegistry;
use App\Platform\Iam\FeatureFlagService;
use App\Policies\WorkflowPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

class WorkflowExtension implements PlatformExtensionContract
{
    public function key(): string
    {
        return 'workflow';
    }

    public function isEnabled(?User $user = null): bool
    {
        if (! (bool) config('platform.extensions.workflow.enabled', true)) {
            return false;
        }

        $resolvedUser = $user ?? auth()->user();

        return app(FeatureFlagService::class)->isEnabled(
            'module.workflow',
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
                'name' => 'workflow.view',
                'display_name' => 'Lihat Definisi & Status Workflow',
                'module' => 'workflow',
                'action' => 'view',
            ],
            [
                'name' => 'workflow.manage',
                'display_name' => 'Kelola Definisi, Status & Transisi Workflow',
                'module' => 'workflow',
                'action' => 'manage',
            ],
            [
                'name' => 'workflow.transition',
                'display_name' => 'Eksekusi Transisi & Persetujuan Workflow',
                'module' => 'workflow',
                'action' => 'transition',
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function sidebarItems(): array
    {
        if (! Route::has('admin.system.workflows.index')) {
            return [];
        }

        return [
            [
                'menu_key' => 'workflows',
                'label' => 'Workflow Studio',
                'icon' => 'ni ni-git-branch',
                'route' => 'admin.system.workflows.index',
                'routes' => ['admin.system.workflows.index'],
                'roles' => ['SUPER-ADMIN', 'ADMIN', 'MANAGER'],
                'permissions' => ['workflow.view', 'workflow.manage', 'workflow.transition'],
                'feature' => 'module.workflow',
                'feature_flag' => 'module.workflow',
                'extension' => $this->key(),
            ],
        ];
    }

    public function registerFileManifests(RegisteredFileManifestRegistry $registry): void
    {
        // Workflow extension stores state machines and immutable audit histories only.
    }

    public function boot(): void
    {
        if (! app()->bound(WorkflowEngineService::class)) {
            app()->singleton(WorkflowEngineService::class);
        }

        Gate::policy(WorkflowDefinition::class, WorkflowPolicy::class);
    }
}
