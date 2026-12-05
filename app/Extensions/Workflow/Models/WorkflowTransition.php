<?php

declare(strict_types=1);

namespace App\Extensions\Workflow\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkflowTransition extends Model
{
    protected $table = 'workflow_transitions';

    protected $fillable = [
        'workflow_definition_id',
        'name',
        'from_status_id',
        'to_status_id',
        'required_permission',
        'allowed_roles',
        'requires_note',
        'is_rejection',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'workflow_definition_id' => 'integer',
            'from_status_id' => 'integer',
            'to_status_id' => 'integer',
            'allowed_roles' => 'array',
            'requires_note' => 'boolean',
            'is_rejection' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function definition(): BelongsTo
    {
        return $this->belongsTo(WorkflowDefinition::class, 'workflow_definition_id');
    }

    public function fromStatus(): BelongsTo
    {
        return $this->belongsTo(WorkflowStatus::class, 'from_status_id');
    }

    public function toStatus(): BelongsTo
    {
        return $this->belongsTo(WorkflowStatus::class, 'to_status_id');
    }

    public function canBeExecutedBy(User $actor): bool
    {
        if ($actor->hasRole('SUPER-ADMIN') || $actor->highestRoleLevel() >= (int) config('platform.role_scale.SUPER-ADMIN', 100)) {
            return true;
        }

        if (! $actor->can('workflow.transition') && ! $actor->can('workflow.manage')) {
            return false;
        }

        if (! empty($this->required_permission) && ! $actor->can((string) $this->required_permission)) {
            return false;
        }

        $roles = array_values(array_filter(array_map('strval', (array) ($this->allowed_roles ?? []))));
        if ($roles !== [] && ! $actor->hasAnyRole($roles)) {
            return false;
        }

        return true;
    }
}
