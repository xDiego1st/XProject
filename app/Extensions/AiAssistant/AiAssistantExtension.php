<?php

declare(strict_types=1);

namespace App\Extensions\AiAssistant;

use App\Extensions\AiAssistant\Models\AiAssistantLog;
use App\Extensions\AiAssistant\Services\AiCopilotService;
use App\Extensions\AiAssistant\Services\AiPiiRedactionGateway;
use App\Models\User;
use App\Platform\Contracts\PlatformExtensionContract;
use App\Platform\Contracts\RegisteredFileManifestRegistry;
use App\Platform\Iam\FeatureFlagService;
use App\Policies\AiAssistantPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

class AiAssistantExtension implements PlatformExtensionContract
{
    public function key(): string
    {
        return 'ai_assistant';
    }

    public function isEnabled(?User $user = null): bool
    {
        // DEC-13: Strictly opt-in read-only AI extension (false by default).
        if (! (bool) config('platform.extensions.ai_assistant.enabled', false)) {
            return false;
        }

        $resolvedUser = $user ?? auth()->user();

        return app(FeatureFlagService::class)->isEnabled(
            'module.ai_assistant',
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
                'name' => 'ai.assistant.use',
                'display_name' => 'Gunakan Read-Only AI Diagnostics & Copilot',
                'module' => 'ai_assistant',
                'action' => 'use',
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function sidebarItems(): array
    {
        if (! Route::has('admin.system.ai-assistant.index')) {
            return [];
        }

        return [
            [
                'menu_key' => 'ai_assistant',
                'label' => 'AI Copilot (Read-Only)',
                'icon' => 'ni ni-spark',
                'route' => 'admin.system.ai-assistant.index',
                'routes' => ['admin.system.ai-assistant.index'],
                'roles' => ['SUPER-ADMIN', 'ADMIN'],
                'permissions' => ['ai.assistant.use'],
                'feature' => 'module.ai_assistant',
                'feature_flag' => 'module.ai_assistant',
                'extension' => $this->key(),
            ],
        ];
    }

    public function registerFileManifests(RegisteredFileManifestRegistry $registry): void
    {
        // AI Assistant persists redacted usage logs only.
    }

    public function boot(): void
    {
        if (! app()->bound(AiPiiRedactionGateway::class)) {
            app()->singleton(AiPiiRedactionGateway::class);
        }
        if (! app()->bound(AiCopilotService::class)) {
            app()->singleton(AiCopilotService::class);
        }

        Gate::policy(AiAssistantLog::class, AiAssistantPolicy::class);
    }
}
