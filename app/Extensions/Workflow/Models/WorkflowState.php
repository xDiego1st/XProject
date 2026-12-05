<?php

declare(strict_types=1);

namespace App\Extensions\Workflow\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkflowState extends Model
{
    protected $table = 'workflow_states';

    protected $fillable = [
        'workflow_definition_id',
        'subject_type',
        'subject_id',
        'current_status_id',
        'is_rejected',
        'rejection_note',
        'sla_due_at',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'workflow_definition_id' => 'integer',
            'current_status_id' => 'integer',
            'is_rejected' => 'boolean',
            'sla_due_at' => 'datetime',
            'updated_by' => 'integer',
        ];
    }

    public function definition(): BelongsTo
    {
        return $this->belongsTo(WorkflowDefinition::class, 'workflow_definition_id');
    }

    public function currentStatus(): BelongsTo
    {
        return $this->belongsTo(WorkflowStatus::class, 'current_status_id');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(WorkflowHistory::class, 'workflow_state_id')->orderByDesc('transitioned_at')->orderByDesc('id');
    }

    public function isOverdue(): bool
    {
        if ($this->sla_due_at === null) {
            return false;
        }

        if ($this->currentStatus?->is_terminal) {
            return false;
        }

        return $this->sla_due_at->isPast();
    }
}
