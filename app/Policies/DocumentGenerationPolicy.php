<?php

declare(strict_types=1);

namespace App\Policies;

use App\Extensions\DocumentGeneration\Models\DocumentTemplate;
use App\Extensions\DocumentGeneration\Models\GeneratedDocument;
use App\Extensions\DocumentGeneration\Services\DocumentGenerationService;
use App\Models\User;

class DocumentGenerationPolicy
{
    public function viewAny(User $user): bool
    {
        if (! app(DocumentGenerationService::class)->isEnabled($user)) {
            return false;
        }

        return $user->hasRole('SUPER-ADMIN')
            || $user->can('documents.view')
            || $user->can('documents.manage');
    }

    public function view(User $user, DocumentTemplate|GeneratedDocument $model): bool
    {
        if ($model instanceof GeneratedDocument && (int) $model->generated_by === (int) $user->id) {
            return app(DocumentGenerationService::class)->isEnabled($user);
        }

        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        if (! app(DocumentGenerationService::class)->isEnabled($user)) {
            return false;
        }

        return $user->hasRole('SUPER-ADMIN') || $user->can('documents.manage');
    }

    public function update(User $user, DocumentTemplate|GeneratedDocument $model): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, DocumentTemplate|GeneratedDocument $model): bool
    {
        return $this->create($user);
    }
}
