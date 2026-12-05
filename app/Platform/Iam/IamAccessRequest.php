<?php

declare(strict_types=1);

namespace App\Platform\Iam;

use App\Models\Iam\IamAccessRequestComment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class IamAccessRequest extends Model
{
    use SoftDeletes;

    protected $table = 'iam_access_requests';

    protected $fillable = [
        'requester_id',
        'request_type',
        'target_type',
        'target_id',
        'target_name',
        'reason',
        'business_justification',
        'requested_duration',
        'requested_expires_at',
        'priority',
        'status',
        'reviewer_id',
        'reviewer_notes',
        'reviewed_at',
        'applied_at',
        'applied_by',
        'metadata',
    ];

    protected $casts = [
        'requested_expires_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'applied_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function user(): BelongsTo
    {
        return $this->requester();
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(IamAccessRequestComment::class, 'access_request_id');
    }

    public function getUserIdAttribute(): ?int
    {
        return $this->requester_id !== null ? (int) $this->requester_id : null;
    }

    public function getRequestedRolesOrPermissionsAttribute(): array
    {
        $fromMeta = $this->metadata['targets'] ?? $this->metadata['requested_roles_or_permissions'] ?? null;
        if (is_array($fromMeta)) {
            return $fromMeta;
        }

        if (! empty($this->target_name)) {
            return [$this->target_name];
        }

        return [];
    }

    public function getRequestedTargetsAttribute(): array
    {
        return $this->requested_roles_or_permissions;
    }

    public function getExpiresAtAttribute(): mixed
    {
        return $this->requested_expires_at;
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->whereIn('status', ['pending', 'submitted', 'under_review']);
    }
}
