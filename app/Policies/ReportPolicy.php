<?php

declare(strict_types=1);

namespace App\Policies;

use App\Extensions\Reporting\Models\SavedReport;
use App\Extensions\Reporting\Services\ReportBuilderService;
use App\Models\User;

class ReportPolicy
{
    public function viewAny(User $user): bool
    {
        if (! app(ReportBuilderService::class)->isEnabled($user)) {
            return false;
        }

        return $user->hasRole('SUPER-ADMIN')
            || $user->can('reports.view')
            || $user->can('reports.manage')
            || $user->can('reports.export');
    }

    public function view(User $user, SavedReport $report): bool
    {
        if ((int) $report->created_by === (int) $user->id) {
            return $this->viewAny($user);
        }

        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        if (! app(ReportBuilderService::class)->isEnabled($user)) {
            return false;
        }

        return $user->hasRole('SUPER-ADMIN') || $user->can('reports.manage');
    }

    public function update(User $user, SavedReport $report): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, SavedReport $report): bool
    {
        return $this->create($user);
    }

    public function export(User $user, SavedReport $report): bool
    {
        if (! app(ReportBuilderService::class)->isEnabled($user)) {
            return false;
        }

        return $user->hasRole('SUPER-ADMIN') || $user->can('reports.export') || $user->can('reports.manage');
    }
}
