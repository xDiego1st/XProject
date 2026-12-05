<?php

declare(strict_types=1);

namespace App\Services\System;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class NotificationCenterService
{
    /**
     * Portable query builder for delivery logs (supports null user_id via leftJoin).
     */
    public function getDeliveryLogsQuery(): Builder
    {
        return DB::table('notification_deliveries')
            ->leftJoin('users', 'notification_deliveries.user_id', '=', 'users.id')
            ->select([
                'notification_deliveries.id',
                'notification_deliveries.user_id',
                'notification_deliveries.campaign_id',
                'users.name as user_name',
                'users.email',
                'notification_deliveries.recipient_masked',
                'notification_deliveries.template_key',
                'notification_deliveries.channel',
                'notification_deliveries.status',
                'notification_deliveries.attempts',
                'notification_deliveries.error_message',
                'notification_deliveries.sent_at',
                'notification_deliveries.created_at',
            ]);
    }
}
