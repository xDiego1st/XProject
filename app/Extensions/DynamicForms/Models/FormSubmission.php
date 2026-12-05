<?php

declare(strict_types=1);

namespace App\Extensions\DynamicForms\Models;

use App\Extensions\Workflow\Models\WorkflowState;
use App\Models\DinamisForm\Form;
use App\Models\User;
use App\Platform\Audit\AuditableModel;
use App\Platform\Contracts\WorkflowSubjectContract;
use App\Policies\FormSubmissionPolicy;
use App\Traits\HasPolymorphicMedia;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;

#[UsePolicy(FormSubmissionPolicy::class)]
class FormSubmission extends Model implements HasMedia, WorkflowSubjectContract
{
    use AuditableModel;
    use HasPolymorphicMedia;
    use SoftDeletes;

    protected $table = 'form_submissions';

    protected $fillable = [
        'reference_number',
        'form_id',
        'form_version_id',
        'submitted_by',
        'is_draft',
        'answers',
        'submitted_at',
    ];

    protected $casts = [
        'form_id' => 'integer',
        'form_version_id' => 'integer',
        'submitted_by' => 'integer',
        'is_draft' => 'boolean',
        'answers' => 'array',
        'submitted_at' => 'datetime',
    ];

    public function registerMediaCollections(): void
    {
        $this
            ->addMediaCollection('submission_uploads')
            ->useDisk('private');

        $this
            ->addMediaCollection('form_uploads')
            ->useDisk('private');
    }

    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class, 'form_id');
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(FormVersion::class, 'form_version_id');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function values(): HasMany
    {
        return $this->hasMany(FormSubmissionValue::class, 'submission_id');
    }

    public function workflowState(): ?WorkflowState
    {
        if (! $this->exists || ! class_exists(WorkflowState::class)) {
            return null;
        }

        return WorkflowState::query()
            ->where('subject_type', $this->getWorkflowSubjectType())
            ->where('subject_id', (string) $this->getWorkflowSubjectId())
            ->with(['currentStatus', 'definition'])
            ->first();
    }

    public function getWorkflowSubjectType(): string
    {
        return static::class;
    }

    public function getWorkflowSubjectId(): int|string
    {
        return (string) $this->getKey();
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public function onWorkflowStateChanged(?string $fromState, string $toState, array $context = []): void
    {
        // Workflow state and transition history are stored generically in workflow_states / workflow_histories.
    }

    /**
     * Dynamically include any `is_sensitive` field keys from the pinned FormVersion snapshot
     * so UnifiedAuditLogger / AuditableModel automatically redacts them.
     *
     * @return array<int, string>
     */
    public function getAuditRedactFields(): array
    {
        $redact = array_map('strval', $this->getHidden());

        $version = $this->relationLoaded('version')
            ? $this->getRelation('version')
            : ($this->form_version_id ? FormVersion::query()->find($this->form_version_id) : null);

        $snapshot = $version?->schema_snapshot;
        if (is_array($snapshot) && isset($snapshot['sections']) && is_array($snapshot['sections'])) {
            foreach ($snapshot['sections'] as $section) {
                $this->collectSensitiveFieldKeys($section['fields'] ?? [], $redact);
            }
        }

        return array_values(array_unique($redact));
    }

    /**
     * @param  array<int, array<string, mixed>>  $fields
     * @param  array<int, string>  $redact
     */
    private function collectSensitiveFieldKeys(array $fields, array &$redact): void
    {
        foreach ($fields as $field) {
            if (! is_array($field)) {
                continue;
            }

            if (! empty($field['is_sensitive']) && ! empty($field['field_key'])) {
                $redact[] = (string) $field['field_key'];
            }

            if (! empty($field['children']) && is_array($field['children'])) {
                $this->collectSensitiveFieldKeys($field['children'], $redact);
            }
        }
    }
}
