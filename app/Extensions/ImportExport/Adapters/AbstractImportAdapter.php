<?php

declare(strict_types=1);

namespace App\Extensions\ImportExport\Adapters;

use App\Extensions\ImportExport\DTO\BatchPersistResult;
use App\Extensions\ImportExport\DTO\BatchResolutionResult;
use App\Extensions\ImportExport\DTO\FieldSchemaRegistry;
use App\Extensions\ImportExport\DTO\ImportContext;
use App\Extensions\ImportExport\Enums\ImportStrategy;
use App\Extensions\ImportExport\Models\ImportJob;
use App\Extensions\ImportExport\Models\ImportStagingRow;
use App\Models\User;
use App\Platform\Contracts\ImportAdapterContract;
use App\Platform\Contracts\LookupReconciliationContract;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Collection;

abstract class AbstractImportAdapter implements ImportAdapterContract
{
    abstract public function entityKey(): string;

    abstract public function entityLabel(): string;

    abstract public function entityDescription(): string;

    abstract public function icon(): string;

    abstract public function accent(): string;

    abstract public function authorizeAccess(User $actor): Response;

    abstract public function resolveScopeKey(User $actor): string;

    abstract public function fieldSchema(): FieldSchemaRegistry;

    /**
     * @param  array<string, mixed>  $normalizedRow
     * @param  array<string, mixed>  $resolvedRelations
     */
    abstract public function buildDeduplicationKey(array $normalizedRow, array $resolvedRelations): ?string;

    /**
     * @param  array<string, mixed>  $normalizedRow
     * @param  array<string, mixed>  $resolvedRelations
     * @return array<string, mixed>
     */
    abstract public function transformRow(array $normalizedRow, array $resolvedRelations, ImportContext $ctx): array;

    /**
     * @param  array<int, array<string, mixed>>  $stagedItems
     */
    abstract public function resolveAndValidateBatch(array $stagedItems, ImportContext $ctx): BatchResolutionResult;

    /**
     * @param  Collection<int, ImportStagingRow>  $stagingRows
     */
    abstract public function persistBatch(Collection $stagingRows, ImportContext $ctx): BatchPersistResult;

    public function key(): string
    {
        return $this->entityKey();
    }

    public function label(): string
    {
        return $this->entityLabel();
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function targetColumns(): array
    {
        $columns = [];
        foreach ($this->fieldSchema()->all() as $field) {
            $columns[$field->key] = $field->toArray();
        }

        return $columns;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public function validationRules(array $row = []): array
    {
        $rules = [];
        foreach ($this->fieldSchema()->all() as $field) {
            if ($field->validationRules !== []) {
                $rules[$field->key] = $field->validationRules;
            } elseif ($field->required) {
                $rules[$field->key] = ['required'];
            }
        }

        return $rules;
    }

    /**
     * @return array<int, ImportStrategy>
     */
    public function supportedStrategies(): array
    {
        return [
            ImportStrategy::Upsert,
            ImportStrategy::InsertOnly,
            ImportStrategy::UpdateOnly,
            ImportStrategy::SkipDuplicate,
            ImportStrategy::RejectDuplicate,
            ImportStrategy::SelectiveMerge,
        ];
    }

    public function defaultStrategy(): ImportStrategy
    {
        return ImportStrategy::Upsert;
    }

    /**
     * Optional LookupReconciliationContract for adapters needing Step 4 bulk reconciliation.
     */
    public function lookupReconciler(): ?LookupReconciliationContract
    {
        return null;
    }

    public function usesLookupReconciliation(): bool
    {
        return $this->lookupReconciler() !== null;
    }

    public function afterJobComplete(ImportJob $job, ImportContext $ctx): void
    {
        // Hook for subclasses
    }

    /**
     * Filters payload strictly against FieldSchemaRegistry whitelist and respects preserveOnBlankUpdate.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $existingAttributes
     * @return array<string, mixed>
     */
    protected function filterWhitelistedAttributes(
        array $payload,
        ImportContext $ctx,
        bool $isUpdate,
        array $existingAttributes = []
    ): array {
        $schema = $this->fieldSchema();
        $allowed = [];

        foreach ($payload as $key => $value) {
            $field = $schema->get((string) $key);
            if ($field === null) {
                continue;
            }

            // Never overwrite secret fields during update
            if ($isUpdate && $field->sensitivity === 'secret') {
                continue;
            }

            // On update, skip fields that were NOT mapped in this import job
            if ($isUpdate && $ctx->mappedFieldKeys !== [] && ! $ctx->isFieldMapped($field->key)) {
                continue;
            }

            $isEmpty = $value === null || (is_string($value) && trim($value) === '');

            // Respect preserveOnBlankUpdate
            if ($isUpdate && $isEmpty && $field->preserveOnBlankUpdate) {
                continue;
            }

            // SelectiveMerge: on update, only fill columns currently empty in DB
            if ($isUpdate && $ctx->strategy === ImportStrategy::SelectiveMerge) {
                $existingVal = $existingAttributes[$field->key] ?? null;
                $existingHasValue = $existingVal !== null && (! is_string($existingVal) || trim($existingVal) !== '');
                if ($existingHasValue) {
                    continue;
                }
            }

            $allowed[$field->key] = $value;
        }

        return $allowed;
    }
}
