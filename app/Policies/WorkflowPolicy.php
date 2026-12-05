<?php

declare(strict_types=1);

namespace App\Policies;

use App\Extensions\Workflow\Models\WorkflowDefinition;
use App\Extensions\Workflow\Services\WorkflowEngineService;
use App\Models\User;

class WorkflowPolicy
{
    public function viewAny(User $user): bool
    {
        if (! app(WorkflowEngineService::class)->isEnabled($user)) {
            return false;
        }

        return $user->hasRole('SUPER-ADMIN')
            || $user->can('workflow.view')
            || $user->can('workflow.manage')
            || $user->can('workflow.transition');
    }

    public function view(User $user, WorkflowDefinition $definition): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        if (! app(WorkflowEngineService::class)->isEnabled($user)) {
            return false;
        }

        return $user->hasRole('SUPER-ADMIN') || $user->can('workflow.manage');
    }

    public function update(User $user, WorkflowDefinition $definition): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, WorkflowDefinition $definition): bool
    {
        return $this->create($user);
    }

    public function transition(User $user): bool
    {
        if (! app(WorkflowEngineService::class)->isEnabled($user)) {
            return false;
        }

        return $user->hasRole('SUPER-ADMIN')
            || $user->can('workflow.transition')
            || $user->can('workflow.manage');
    }
}
