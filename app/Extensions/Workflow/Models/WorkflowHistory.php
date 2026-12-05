<?php

declare(strict_types=1);

namespace App\Extensions\Workflow\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkflowHistory extends Model
{
    public $timestamps = false;

    protected $table = 'workflow_histories';

    protected $fillable = [
        'workflow_state_id',
        'from_status_id',
        'to_status_id',
        'actor_id',
        'note',
        'metadata',
        'transitioned_at',
    ];

    protected function casts(): array
    {
        return [
            'workflow_state_id' => 'integer',
            'from_status_id' => 'integer',
            'to_status_id' => 'integer',
            'actor_id' => 'integer',
            'metadata' => 'array',
            'transitioned_at' => 'datetime',
        ];
    }

    public function state(): BelongsTo
    {
        return $this->belongsTo(WorkflowState::class, 'workflow_state_id');
    }

    public function fromStatus(): BelongsTo
    {
        return $this->belongsTo(WorkflowStatus::class, 'from_status_id');
    }

    public function toStatus(): BelongsTo
    {
        return $this->belongsTo(WorkflowStatus::class, 'to_status_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
