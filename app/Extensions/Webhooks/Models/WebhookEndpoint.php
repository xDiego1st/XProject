<?php

declare(strict_types=1);

namespace App\Extensions\Webhooks\Models;

use App\Models\User;
use App\Platform\Audit\AuditableModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class WebhookEndpoint extends Model
{
    use AuditableModel;
    use SoftDeletes;

    protected $table = 'webhook_endpoints';

    protected $fillable = [
        'name',
        'url',
        'secret',
        'events',
        'is_active',
        'timeout_seconds',
        'max_retries',
        'consecutive_failures',
        'circuit_breaker_threshold',
        'disabled_at',
        'disabled_reason',
        'last_delivered_at',
        'created_by',
    ];

    protected $hidden = [
        'secret',
    ];

    protected function casts(): array
    {
        return [
            'secret' => 'encrypted',
            'events' => 'array',
            'is_active' => 'boolean',
            'timeout_seconds' => 'integer',
            'max_retries' => 'integer',
            'consecutive_failures' => 'integer',
            'circuit_breaker_threshold' => 'integer',
            'disabled_at' => 'datetime',
            'last_delivered_at' => 'datetime',
            'created_by' => 'integer',
        ];
    }

    /**
     * @return array<int, string>
     */
    public function getAuditRedactFields(): array
    {
        return ['secret'];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(WebhookDelivery::class, 'webhook_endpoint_id')->orderByDesc('created_at');
    }

    public function subscribesTo(string $event): bool
    {
        $events = array_values(array_filter(array_map('strval', (array) ($this->events ?? []))));
        if (in_array('*', $events, true) || in_array($event, $events, true)) {
            return true;
        }

        foreach ($events as $pattern) {
            if (str_ends_with($pattern, '.*')) {
                $prefix = substr($pattern, 0, -1);
                if (str_starts_with($event, $prefix)) {
                    return true;
                }
            }
        }

        return false;
    }
}
