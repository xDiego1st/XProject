<?php

declare(strict_types=1);

namespace App\Policies;

use App\Extensions\AiAssistant\Models\AiAssistantLog;
use App\Extensions\AiAssistant\Services\AiCopilotService;
use App\Models\User;

class AiAssistantPolicy
{
    public function use(User $user, ?AiAssistantLog $log = null): bool
    {
        if (! app(AiCopilotService::class)->isEnabled($user)) {
            return false;
        }

        return $user->hasRole('SUPER-ADMIN') || $user->can('ai.assistant.use');
    }
}
