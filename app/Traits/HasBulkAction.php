<?php

namespace App\Traits;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Trait HasBulkAction
 *
 * Reusable Eloquent trait to handle bulk actions executed by BulkLogicActionJob.
 * Models can define custom handlers using the convention: bulkAction{ActionName}()
 * Example: bulkActionVerifyAll(), bulkActionRejectAll(), etc.
 */
trait HasBulkAction
{
    /**
     * Entry point hook called by BulkLogicActionJob for each record.
     */
    public function onBulkAction(string $action): bool
    {
        // 1. Check for custom camelCase method: bulkActionVerifyAll, bulkActionDelete, etc.
        $customMethod = 'bulkAction'.ucfirst(Str::camel($action));
        if (method_exists($this, $customMethod)) {
            Log::info("Executing custom bulk action method '{$customMethod}' on ".get_class($this)." #{$this->getKey()}");
            $result = $this->{$customMethod}();

            return $result !== false;
        }

        // 2. Default standard handlers
        switch ($action) {
            case 'restore':
                return $this->defaultBulkRestore();

            case 'delete':
                return $this->defaultBulkDelete();

            case 'force_delete':
                return $this->defaultBulkForceDelete();
        }

        return false;
    }

    /**
     * Default handler for soft delete / force delete
     */
    protected function defaultBulkDelete(): bool
    {
        if (method_exists($this, 'trashed') && $this->trashed()) {
            $this->forceDelete();
        } else {
            $this->delete();
        }

        return true;
    }

    /**
     * Default handler for restoring from trash
     */
    protected function defaultBulkRestore(): bool
    {
        if (method_exists($this, 'trashed') && $this->trashed()) {
            $this->restore();

            return true;
        }

        return false;
    }

    /**
     * Default handler for permanent deletion
     */
    protected function defaultBulkForceDelete(): bool
    {
        if (method_exists($this, 'forceDelete')) {
            $this->forceDelete();
        } else {
            $this->delete();
        }

        return true;
    }
}
