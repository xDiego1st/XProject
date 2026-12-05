<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationDelivery extends Model
{
    use MassPrunable;

    public const STATUS_PENDING = 'pending';

    public const STATUS_SENT = 'sent';

    public const STATUS_FAILED = 'failed';

    public const STATUS_SKIPPED = 'skipped';

    public const CHANNEL_IN_APP = 'in_app';

    public const CHANNEL_EMAIL = 'email';

    public const CHANNEL_WHATSAPP = 'whatsapp';

    public const CHANNEL_BROADCAST = 'broadcast';

    protected $fillable = [
        'notification_id',
        'campaign_id',
        'user_id',
        'subject_type',
        'subject_id',
        'channel',
        'recipient_masked',
        'template_key',
        'idempotency_key',
        'status',
        'attempts',
        'error_message',
        'sent_at',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
        'attempts' => 'integer',
        'campaign_id' => 'integer',
    ];

    /**
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        $days = max(1, (int) config('platform.pruning.notification_deliveries_days', 90));

        return static::where('created_at', '<=', now()->subDays($days));
    }

    public function notification(): BelongsTo
    {
        return $this->belongsTo(Notification::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(NotificationCampaign::class, 'campaign_id');
    }
}
