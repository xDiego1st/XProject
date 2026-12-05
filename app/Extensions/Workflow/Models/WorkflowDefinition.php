<?php

declare(strict_types=1);

namespace App\Extensions\Workflow\Models;

use App\Models\User;
use App\Platform\Audit\AuditableModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkflowDefinition extends Model
{
    use AuditableModel;

    protected $table = 'workflow_definitions';

    protected $fillable = [
        'key',
        'name',
        'description',
        'subject_type',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'created_by' => 'integer',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function statuses(): HasMany
    {
        return $this->hasMany(WorkflowStatus::class, 'workflow_definition_id')->orderBy('sort_order')->orderBy('id');
    }

    public function transitions(): HasMany
    {
        return $this->hasMany(WorkflowTransition::class, 'workflow_definition_id')->orderBy('sort_order')->orderBy('id');
    }

    public function states(): HasMany
    {
        return $this->hasMany(WorkflowState::class, 'workflow_definition_id');
    }

    public function initialStatus(): ?WorkflowStatus
    {
        return $this->statuses()->where('is_initial', true)->first()
            ?? $this->statuses()->first();
    }
}
