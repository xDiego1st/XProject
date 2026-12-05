<?php

declare(strict_types=1);

namespace App\Extensions\Workflow\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkflowStatus extends Model
{
    public const CATEGORIES = ['draft', 'in_progress', 'approved', 'rejected', 'completed'];

    protected $table = 'workflow_statuses';

    protected $fillable = [
        'workflow_definition_id',
        'key',
        'label',
        'category',
        'color',
        'icon',
        'is_initial',
        'is_terminal',
        'allow_revision',
        'notify_applicant',
        'sla_hours',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'workflow_definition_id' => 'integer',
            'is_initial' => 'boolean',
            'is_terminal' => 'boolean',
            'allow_revision' => 'boolean',
            'notify_applicant' => 'boolean',
            'sla_hours' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function definition(): BelongsTo
    {
        return $this->belongsTo(WorkflowDefinition::class, 'workflow_definition_id');
    }

    public function outgoingTransitions(): HasMany
    {
        return $this->hasMany(WorkflowTransition::class, 'from_status_id')->orderBy('sort_order')->orderBy('id');
    }

    public function incomingTransitions(): HasMany
    {
        return $this->hasMany(WorkflowTransition::class, 'to_status_id')->orderBy('sort_order')->orderBy('id');
    }
}
