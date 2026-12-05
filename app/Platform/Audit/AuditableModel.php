<?php

declare(strict_types=1);

namespace App\Platform\Audit;

use App\Models\DinamisForm\FormAnswer;
use App\Models\User;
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

        if ($this instanceof User && $action === 'updated') {
            $ignoredFields = ['last_login_at', 'last_login_ip', 'last_seen', 'updated_at', 'remember_token'];
            $changedColumns = array_values(array_diff($changedColumns, $ignoredFields));

            if ($changedColumns === []) {
                return;
            }

            foreach ($ignoredFields as $field) {
                unset($oldValues[$field], $newValues[$field]);
            }
        }

        if (class_exists(FormAnswer::class) && $this instanceof FormAnswer && $action === 'updated') {
            if (! in_array('answers', $changedColumns, true)) {
                return;
            }
            $changedColumns = ['answers'];
            $oldValues = array_intersect_key($oldValues, ['answers' => true]);
            $newValues = array_intersect_key($newValues, ['answers' => true]);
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
