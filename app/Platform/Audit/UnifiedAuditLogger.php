<?php

declare(strict_types=1);

namespace App\Platform\Audit;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UnifiedAuditLogger
{
    /**
     * Record an audit event asynchronously across any unified stream.
     *
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     * @param  array<string, mixed>  $metadata
     * @param  array<int, string>  $extraRedactKeys
     */
    public function log(
        string $stream = SystemAuditLog::STREAM_SYSTEM,
        string $action = 'unknown',
        mixed $subject = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        array $metadata = [],
        string $module = 'core',
        string $status = 'success',
        string $severity = 'info',
        mixed $actor = null,
        ?int $durationMs = null,
        array $extraRedactKeys = [],
        ?string $subjectType = null,
        ?string $subjectId = null,
        ?string $subjectLabel = null,
    ): void {
        [$payload, $redactKeys] = $this->buildPayload(
            stream: $stream,
            action: $action,
            subject: $subject,
            oldValues: $oldValues,
            newValues: $newValues,
            metadata: $metadata,
            module: $module,
            status: $status,
            severity: $severity,
            actor: $actor,
            durationMs: $durationMs,
            extraRedactKeys: $extraRedactKeys,
            subjectType: $subjectType,
            subjectId: $subjectId,
            subjectLabel: $subjectLabel,
        );

        $pending = RecordAuditEventJob::dispatch($payload, $redactKeys);

        $isSyncOrTest = app()->runningUnitTests()
            || config('queue.default') === 'sync'
            || (DB::transactionLevel() > 0 && app()->environment('testing'));

        if (! $isSyncOrTest) {
            $pending->afterCommit();
        }
    }

    /**
     * Record an audit event synchronously (bypasses async queue).
     *
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     * @param  array<string, mixed>  $metadata
     * @param  array<int, string>  $extraRedactKeys
     */
    public static function recordSync(
        string $stream = SystemAuditLog::STREAM_SYSTEM,
        string $action = 'unknown',
        mixed $subject = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        array $metadata = [],
        string $module = 'core',
        string $status = 'success',
        string $severity = 'info',
        mixed $actor = null,
        ?int $durationMs = null,
        array $extraRedactKeys = [],
        ?string $subjectType = null,
        ?string $subjectId = null,
        ?string $subjectLabel = null,
    ): ?SystemAuditLog {
        $logger = app(self::class);
        [$payload, $redactKeys] = $logger->buildPayload(
            stream: $stream,
            action: $action,
            subject: $subject,
            oldValues: $oldValues,
            newValues: $newValues,
            metadata: $metadata,
            module: $module,
            status: $status,
            severity: $severity,
            actor: $actor,
            durationMs: $durationMs,
            extraRedactKeys: $extraRedactKeys,
            subjectType: $subjectType,
            subjectId: $subjectId,
            subjectLabel: $subjectLabel,
        );

        RecordAuditEventJob::dispatchSync($payload, $redactKeys);

        return SystemAuditLog::query()
            ->where('action', $action)
            ->when($payload['correlation_id'] !== null, static fn ($q) => $q->where('correlation_id', $payload['correlation_id']))
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Primary convenience entry point (works both statically and via DI instance).
     *
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     * @param  array<string, mixed>  $metadata
     * @param  array<int, string>  $extraRedactKeys
     */
    public static function record(
        string $stream = SystemAuditLog::STREAM_SYSTEM,
        string $action = 'unknown',
        mixed $subject = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        array $metadata = [],
        string $module = 'core',
        string $status = 'success',
        string $severity = 'info',
        mixed $actor = null,
        ?int $durationMs = null,
        array $extraRedactKeys = [],
        ?string $subjectType = null,
        ?string $subjectId = null,
        ?string $subjectLabel = null,
    ): void {
        app(self::class)->log(
            stream: $stream,
            action: $action,
            subject: $subject,
            oldValues: $oldValues,
            newValues: $newValues,
            metadata: $metadata,
            module: $module,
            status: $status,
            severity: $severity,
            actor: $actor,
            durationMs: $durationMs,
            extraRedactKeys: $extraRedactKeys,
            subjectType: $subjectType,
            subjectId: $subjectId,
            subjectLabel: $subjectLabel,
        );
    }

    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     * @param  array<string, mixed>  $metadata
     * @param  array<int, string>  $extraRedactKeys
     * @return array{0: array<string, mixed>, 1: array<int, string>}
     */
    private function buildPayload(
        string $stream,
        string $action,
        mixed $subject,
        ?array $oldValues,
        ?array $newValues,
        array $metadata,
        string $module,
        string $status,
        string $severity,
        mixed $actor,
        ?int $durationMs,
        array $extraRedactKeys,
        ?string $subjectType,
        ?string $subjectId,
        ?string $subjectLabel,
    ): array {
        $resolvedStream = strtoupper(trim($stream));
        if (! in_array($resolvedStream, SystemAuditLog::STREAMS, true)) {
            $resolvedStream = SystemAuditLog::STREAM_SYSTEM;
        }

        $resolvedActor = $actor ?? Auth::user();
        $request = app()->bound('request') ? request() : null;

        [$actorId, $actorType, $actorName, $actorRole, $actorScopeType, $actorScopeId] = $this->resolveActor($resolvedActor);
        [$resolvedSubType, $resolvedSubId, $resolvedSubLabel, $modelRedactKeys] = $this->resolveSubject($subject);

        $finalSubjectType = $subjectType ?? $resolvedSubType;
        $finalSubjectId = $subjectId ?? $resolvedSubId;
        $finalSubjectLabel = $subjectLabel ?? $resolvedSubLabel;
        if ($finalSubjectLabel !== null) {
            $finalSubjectLabel = Str::limit($finalSubjectLabel, 250, '');
        }

        $redactKeys = array_values(array_unique(array_merge($extraRedactKeys, $modelRedactKeys)));

        $redactedOld = $oldValues !== null ? AuditPiiRedactor::redact($oldValues, $redactKeys) : null;
        $redactedNew = $newValues !== null ? AuditPiiRedactor::redact($newValues, $redactKeys) : null;
        $redactedMeta = $metadata !== [] ? AuditPiiRedactor::redact($metadata, $redactKeys) : null;

        $correlationId = CorrelationContextMiddleware::currentId($request instanceof Request ? $request : null);
        $sessionId = null;
        if ($request instanceof Request && $request->hasSession()) {
            try {
                $sessionId = $request->session()->getId();
            } catch (\Throwable) {
                $sessionId = null;
            }
        }

        $payload = [
            'correlation_id' => $correlationId,
            'session_id' => $sessionId,
            'stream' => $resolvedStream,
            'module' => $module !== '' ? $module : 'core',
            'action' => $action !== '' ? $action : 'unknown',
            'status' => $status !== '' ? $status : 'success',
            'severity' => $severity !== '' ? $severity : 'info',
            'actor_id' => $actorId,
            'actor_type' => $actorType,
            'actor_name' => $actorName,
            'actor_role' => $actorRole,
            'actor_scope_type' => $actorScopeType,
            'actor_scope_id' => $actorScopeId,
            'subject_type' => $finalSubjectType,
            'subject_id' => $finalSubjectId,
            'subject_label' => $finalSubjectLabel,
            'old_values' => $redactedOld,
            'new_values' => $redactedNew,
            'metadata' => $redactedMeta,
            'ip_address' => $request instanceof Request ? $request->ip() : null,
            'http_method' => $request instanceof Request ? $request->method() : null,
            'request_path' => $request instanceof Request ? Str::limit($request->fullUrl(), 2000, '') : null,
            'user_agent' => $request instanceof Request ? Str::limit((string) $request->userAgent(), 1000, '') : null,
            'duration_ms' => $durationMs,
            'occurred_at' => Carbon::now()->startOfSecond()->toIso8601String(),
        ];

        return [$payload, $redactKeys];
    }

    /**
     * @return array{0: int|null, 1: string|null, 2: string, 3: string, 4: string|null, 5: string|null}
     */
    private function resolveActor(mixed $actor): array
    {
        if (! $actor instanceof Model) {
            return [null, null, app()->runningInConsole() ? 'Console/System' : 'System', 'system', null, null];
        }

        $actorId = is_numeric($actor->getKey()) ? (int) $actor->getKey() : null;
        $actorType = $actor::class;
        $actorName = (string) ($actor->getAttribute('name') ?? $actor->getAttribute('username') ?? $actor->getAttribute('email') ?? 'User');

        $actorRole = 'user';
        if (method_exists($actor, 'getRoleNames')) {
            $roles = $actor->getRoleNames();
            if ($roles->isNotEmpty()) {
                $actorRole = (string) $roles->first();
            }
        }

        $scopeType = null;
        $scopeId = null;
        if (method_exists($actor, 'iamScopes')) {
            try {
                $firstScope = $actor->relationLoaded('iamScopes')
                    ? $actor->getRelation('iamScopes')->first()
                    : null;
                if ($firstScope) {
                    $scopeType = isset($firstScope->scope_type) ? (string) $firstScope->scope_type : null;
                    $scopeId = isset($firstScope->scope_value) ? (string) $firstScope->scope_value : null;
                }
            } catch (\Throwable) {
                $scopeType = null;
                $scopeId = null;
            }
        }

        return [$actorId, $actorType, $actorName, $actorRole, $scopeType, $scopeId];
    }

    /**
     * @return array{0: string|null, 1: string|null, 2: string|null, 3: array<int, string>}
     */
    private function resolveSubject(mixed $subject): array
    {
        if ($subject === null) {
            return [null, null, null, []];
        }

        if ($subject instanceof Model) {
            $type = $subject::class;
            $key = $subject->getKey();
            $id = $key !== null ? (string) $key : null;
            $label = $subject->getAttribute('name')
                ?? $subject->getAttribute('title')
                ?? $subject->getAttribute('display_name')
                ?? $subject->getAttribute('username')
                ?? $subject->getAttribute('key')
                ?? ($id !== null ? class_basename($type).' #'.$id : class_basename($type));

            $redact = [];
            if (method_exists($subject, 'getHidden')) {
                $redact = array_merge($redact, $subject->getHidden());
            }
            if (property_exists($subject, 'auditRedact') && is_array($subject->auditRedact)) {
                $redact = array_merge($redact, $subject->auditRedact);
            }
            if (method_exists($subject, 'getAuditRedactFields')) {
                $redact = array_merge($redact, (array) $subject->getAuditRedactFields());
            }

            return [$type, $id, Str::limit((string) $label, 250, ''), array_values(array_unique(array_map('strval', $redact)))];
        }

        if (is_array($subject)) {
            $type = isset($subject['type']) ? (string) $subject['type'] : null;
            $id = isset($subject['id']) ? (string) $subject['id'] : null;
            $label = isset($subject['label']) ? (string) $subject['label'] : null;

            return [$type, $id, $label !== null ? Str::limit($label, 250, '') : null, []];
        }

        if (is_string($subject)) {
            return [$subject, null, class_basename($subject), []];
        }

        return [is_object($subject) ? $subject::class : null, null, null, []];
    }
}
