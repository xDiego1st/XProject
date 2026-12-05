<?php

namespace App\Models\DinamisForm;

use App\Models\User;
use App\Services\StatusRegistry;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FormStatus extends Model
{
    use HasFactory;

    protected $table = 'form_statuses';

    protected $fillable = [
        'form_id',
        'key',
        'category',
        'label',
        'desc',
        'color',
        'icon',
        'order',
        'sla_hours',
        'allowed_roles',
        'allowed_from_keys',
        'requires_note',
        'allow_requester',
        'allow_revision',
        'notify_applicant',
    ];

    protected $casts = [
        'order' => 'integer',
        'sla_hours' => 'integer',
        'allowed_roles' => 'array',
        'allowed_from_keys' => 'array',
        'requires_note' => 'boolean',
        'allow_requester' => 'boolean',
        'allow_revision' => 'boolean',
        'notify_applicant' => 'boolean',
    ];

    protected static function booted(): void
    {
        $flushCache = function () {
            app(StatusRegistry::class)->flush();
        };

        static::created($flushCache);
        static::updated($flushCache);
        static::deleted($flushCache);
    }

    public function form()
    {
        return $this->belongsTo(Form::class);
    }

    /**
     * Check whether the actor is permitted to transition a record into this SOP stage.
     * SUPER-ADMIN automatically has unrestricted access.
     */
    public function canBeExecutedBy(User $actor, bool $isOwner = false): bool
    {
        if ($actor->hasRole('SUPER-ADMIN') || $actor->highestRoleLevel() >= (int) config('platform.role_scale.SUPER-ADMIN', 100)) {
            return true;
        }

        if ($isOwner && (bool) ($this->allow_requester ?? false)) {
            return true;
        }

        $roles = is_array($this->allowed_roles)
            ? array_values(array_filter(
                array_map(static fn ($r): string => trim((string) $r), $this->allowed_roles),
                static fn (string $r): bool => $r !== '' && strtoupper($r) !== 'SUPER-ADMIN'
            ))
            : [];

        if ($roles === []) {
            return true;
        }

        return $actor->hasAnyRole($roles);
    }

    /**
     * Check whether transitioning from `$fromStatusKey` into this status is permitted.
     */
    public function canTransitionFrom(string $fromStatusKey): bool
    {
        $from = strtoupper(trim($fromStatusKey));
        $allowed = is_array($this->allowed_from_keys)
            ? array_values(array_filter(
                array_map(static fn ($k): string => strtoupper(trim((string) $k)), $this->allowed_from_keys),
                static fn (string $k): bool => $k !== ''
            ))
            : [];

        return $allowed === [] || in_array($from, $allowed, true);
    }
}
