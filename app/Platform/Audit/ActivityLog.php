<?php

declare(strict_types=1);

namespace App\Platform\Audit;

final class ActivityLog
{
    /**
     * Record a business or user activity event into the unified audit ledger.
     *
     * @param  array<string, mixed>  $metadata
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public static function record(
        string $action,
        mixed $subject = null,
        array $metadata = [],
        string $stream = SystemAuditLog::STREAM_USER_ACTIVITY,
        string $module = 'business',
        string $severity = 'info',
        ?array $oldValues = null,
        ?array $newValues = null,
    ): void {
        app(UnifiedAuditLogger::class)->log(
            stream: $stream,
            action: $action,
            subject: $subject,
            oldValues: $oldValues,
            newValues: $newValues,
            metadata: $metadata,
            module: $module,
            status: 'success',
            severity: $severity,
        );
    }
}
