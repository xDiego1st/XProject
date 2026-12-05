<?php

declare(strict_types=1);

namespace App\Policies;

use App\Extensions\DynamicForms\Models\FormSubmission;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class FormSubmissionPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('forms.submissions.view')
            || $user->can('forms.submissions.manage')
            || $user->can('forms.view')
            || $user->can('formanswer.view');
    }

    public function view(User $user, FormSubmission $submission): bool
    {
        if ($this->hasPrivilegedAccess($user, 'forms.submissions.view')) {
            return true;
        }

        return $this->isOwner($user, $submission);
    }

    public function create(User $user): bool
    {
        return $user->can('forms.submissions.create')
            || $user->can('forms.submissions.manage')
            || $user->can('formanswer.create');
    }

    public function update(User $user, FormSubmission $submission): bool
    {
        if ($this->hasPrivilegedAccess($user, 'forms.submissions.manage')) {
            return true;
        }

        if (! $this->isOwner($user, $submission)) {
            return false;
        }

        if ($submission->is_draft) {
            return true;
        }

        $state = $submission->workflowState();
        if ($state === null) {
            return false;
        }

        $currentStatus = $state->currentStatus;
        if ($currentStatus !== null && (bool) ($currentStatus->allow_revision ?? false)) {
            return true;
        }

        if (str_starts_with((string) ($state->definition?->key ?? ''), 'sop_form_')) {
            return false;
        }

        if ($currentStatus?->category === 'draft') {
            return true;
        }

        return (bool) $state->is_rejected && ! (bool) ($currentStatus?->is_terminal ?? false);
    }

    public function delete(User $user, FormSubmission $submission): bool
    {
        if ($this->hasPrivilegedAccess($user, 'forms.submissions.manage')) {
            return true;
        }

        return $this->isOwner($user, $submission);
    }

    public function transition(User $user, FormSubmission $submission): bool
    {
        if ($this->hasPrivilegedAccess($user, 'workflow.transition')) {
            return true;
        }

        return $this->isOwner($user, $submission);
    }

    public function viewMedia(User $user, FormSubmission $submission): bool
    {
        return $this->view($user, $submission);
    }

    public function downloadMedia(User $user, FormSubmission $submission): bool
    {
        return $this->view($user, $submission);
    }

    private function isOwner(User $user, FormSubmission $submission): bool
    {
        return $submission->submitted_by !== null
            && (int) $submission->submitted_by === (int) $user->id;
    }

    private function hasPrivilegedAccess(User $user, string $permission): bool
    {
        return $user->can('forms.submissions.manage') || $user->can($permission);
    }
}
