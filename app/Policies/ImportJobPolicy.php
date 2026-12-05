<?php

declare(strict_types=1);

namespace App\Policies;

use App\Extensions\ImportExport\Enums\ImportJobStatus;
use App\Extensions\ImportExport\Models\ImportJob;
use App\Extensions\ImportExport\Services\ImportAdapterRegistry;
use App\Models\User;

class ImportJobPolicy
{
    public function viewAny(User $user, ?string $adapterKey = null): bool
    {
        if ($user->hasRole('SUPER-ADMIN')) {
            return true;
        }

        if ($adapterKey !== null && $adapterKey !== '') {
            $registry = app(ImportAdapterRegistry::class);
            if (! $registry->has($adapterKey)) {
                return false;
            }

            return $registry->resolve($adapterKey)->authorizeAccess($user)->allowed();
        }

        return $user->isAdministrativeUser();
    }

    public function view(User $user, ImportJob $job): bool
    {
        return $this->canAccessJob($user, $job);
    }

    public function update(User $user, ImportJob $job): bool
    {
        return $this->canAccessJob($user, $job);
    }

    public function cancel(User $user, ImportJob $job): bool
    {
        return $this->canAccessJob($user, $job);
    }

    public function downloadReport(User $user, ImportJob $job): bool
    {
        return $this->canAccessJob($user, $job);
    }

    public function reprocess(User $user, ImportJob $job): bool
    {
        return $this->canAccessJob($user, $job);
    }

    public function delete(User $user, ImportJob $job): bool
    {
        if (in_array((string) $job->status, [
            ImportJobStatus::Queued->value,
            ImportJobStatus::Executing->value,
            ImportJobStatus::PausedSlice->value,
        ], true)) {
            return false;
        }

        return $this->canAccessJob($user, $job);
    }

    private function canAccessJob(User $user, ImportJob $job): bool
    {
        if ($user->hasRole('SUPER-ADMIN')) {
            return true;
        }

        $registry = app(ImportAdapterRegistry::class);
        if (! $registry->has($job->adapter_key)) {
            return false;
        }

        $adapter = $registry->resolve($job->adapter_key);
        if (! $adapter->authorizeAccess($user)->allowed()) {
            return false;
        }

        return (int) $job->created_by === (int) $user->id;
    }
}
