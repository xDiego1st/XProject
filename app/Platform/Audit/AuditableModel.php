<?php

declare(strict_types=1);

namespace App\Platform\Audit;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

trait AuditableModel
{
    public static function bootAuditableModel(): void
    {
        static::created(static function (Model $model): void {
            if (method_exists($model, 'auditModelEvent')) {
                $model->auditModelEvent('created');
            }
        });

        static::updated(static function (Model $model): void {
            if (method_exists($model, 'auditModelEvent')) {
                $model->auditModelEvent('updated');
            }
        });

        static::deleted(static function (Model $model): void {
            if (method_exists($model, 'auditModelEvent')) {
                $model->auditModelEvent('deleted');
            }
        });

        if (method_exists(static::class, 'restored')) {
            static::restored(static function (Model $model): void {
                if (method_exists($model, 'auditModelEvent')) {
                    $model->auditModelEvent('restored');
                }
            });
        }
    }

    /**
     * Fields configured for redaction on this model.
     *
     * @return array<int, string>
     */
    public function getAuditRedactFields(): array
    {
        $redact = [];
        if (property_exists($this, 'auditRedact') && is_array($this->auditRedact)) {
            $redact = $this->auditRedact;
        }

        return array_values(array_unique(array_merge(
            array_map('strval', $this->getHidden()),
            array_map('strval', $redact)
        )));
    }

    /**
     * Optional allowlist of columns to audit on update (returns null to audit all columns).
     *
     * @return array<int, string>|null
     */
    public function getAuditOnlyFields(): ?array
    {
        if (property_exists($this, 'auditOnly') && is_array($this->auditOnly)) {
            return array_values(array_map('strval', $this->auditOnly));
        }

        return null;
    }

    /**
     * Optional list of columns to ignore on update.
     *
     * @return array<int, string>
     */
    public function getAuditIgnoredFields(): array
    {
        if (property_exists($this, 'auditIgnored') && is_array($this->auditIgnored)) {
            return array_values(array_map('strval', $this->auditIgnored));
        }

        return [];
    }

    protected function auditModelEvent(string $action): void
    {
        $user = Auth::user();

        if (! $user && ! app()->runningInConsole()) {
            return;
        }

        $oldValues = [];
        $newValues = [];
        $changedColumns = [];

        if ($action === 'updated') {
            $oldValues = $this->getOriginal();
            $newValues = $this->getAttributes();
            $changedColumns = array_keys($this->getChanges());
        } elseif ($action === 'created') {
            $newValues = $this->getAttributes();
            $changedColumns = array_keys($newValues);
        } elseif ($action === 'deleted') {
            $oldValues = $this->getAttributes();
            $changedColumns = array_keys($oldValues);
        } elseif ($action === 'restored') {
            $newValues = $this->getAttributes();
            $changedColumns = array_keys($newValues);
        }

        if ($action === 'updated') {
            $ignoredFields = $this->getAuditIgnoredFields();
            if ($ignoredFields !== []) {
                $changedColumns = array_values(array_diff($changedColumns, $ignoredFields));

                if ($changedColumns === []) {
                    return;
                }

                foreach ($ignoredFields as $field) {
                    unset($oldValues[$field], $newValues[$field]);
                }
            }

            $onlyFields = $this->getAuditOnlyFields();
            if ($onlyFields !== null) {
                $changedColumns = array_values(array_intersect($changedColumns, $onlyFields));

                if ($changedColumns === []) {
                    return;
                }

                $allowedKeys = array_fill_keys($onlyFields, true);
                $oldValues = array_intersect_key($oldValues, $allowedKeys);
                $newValues = array_intersect_key($newValues, $allowedKeys);
            }
        }

        $redactFields = $this->getAuditRedactFields();

        $oldPayload = $oldValues === [] ? null : AuditPiiRedactor::redact($oldValues, $redactFields);
        $newPayload = $newValues === [] ? null : AuditPiiRedactor::redact($newValues, $redactFields);

        $module = Str::snake(class_basename($this));

        app(UnifiedAuditLogger::class)->log(
            stream: SystemAuditLog::STREAM_DATA_DIFF,
            action: $action,
            subject: $this,
            oldValues: $oldPayload,
            newValues: $newPayload,
            metadata: [
                'changed_columns' => $changedColumns,
            ],
            module: $module !== '' ? $module : 'data',
            status: 'success',
            severity: $action === 'deleted' ? 'warning' : 'info',
            actor: $user,
            extraRedactKeys: $redactFields,
        );
    }
}
