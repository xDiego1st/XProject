<?php

declare(strict_types=1);

namespace App\Extensions\DynamicForms\Services;

use App\Extensions\DynamicForms\Models\FormSubmission;
use App\Extensions\DynamicForms\Models\FormSubmissionValue;
use App\Models\DinamisForm\Form;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Cross-DB portable form submission reporting & aggregation service (FR-FRM-008).
 * Operates strictly on indexed `form_submission_values` and `form_submissions` without
 * MySQL-only JSON functions (`JSON_EXTRACT` / `JSON_LENGTH`).
 */
class FormReportingService
{
    /**
     * @return array{
     *     total: int,
     *     submitted: int,
     *     drafts: int,
     *     by_workflow_status: array<string, int>,
     *     by_period: array<string, int>
     * }
     */
    public function summary(Form $form, ?string $dateFrom = null, ?string $dateTo = null): array
    {
        $baseQuery = FormSubmission::query()->where('form_id', $form->id);
        $this->applyDateRange($baseQuery, 'created_at', $dateFrom, $dateTo);

        $draftCounts = (clone $baseQuery)
            ->selectRaw('is_draft, COUNT(*) as aggregate')
            ->groupBy('is_draft')
            ->pluck('aggregate', 'is_draft');

        $drafts = (int) ($draftCounts[1] ?? $draftCounts['1'] ?? $draftCounts[true] ?? 0);
        $submitted = (int) ($draftCounts[0] ?? $draftCounts['0'] ?? $draftCounts[false] ?? 0);

        $byWorkflowStatus = $this->aggregateWorkflowStatuses($form, $dateFrom, $dateTo);
        $byPeriod = $this->aggregateByPeriod($form, $dateFrom, $dateTo);

        return [
            'total' => $submitted + $drafts,
            'submitted' => $submitted,
            'drafts' => $drafts,
            'by_workflow_status' => $byWorkflowStatus,
            'by_period' => $byPeriod,
        ];
    }

    /**
     * Aggregate option distribution for `select`, `radio`, `checkbox`, `multi_select`, `toggle`
     * using indexed `form_submission_values` (portable across PostgreSQL, MySQL, and SQLite).
     *
     * @return array<int, array{value: string, count: int}>
     */
    public function fieldDistribution(
        Form $form,
        string $fieldKey,
        ?string $dateFrom = null,
        ?string $dateTo = null,
    ): array {
        $query = FormSubmissionValue::query()
            ->join('form_submissions', 'form_submissions.id', '=', 'form_submission_values.submission_id')
            ->where('form_submission_values.form_id', $form->id)
            ->where('form_submission_values.field_key', $fieldKey)
            ->where('form_submissions.is_draft', false)
            ->whereNull('form_submissions.deleted_at');

        $this->applyDateRange($query, 'form_submissions.submitted_at', $dateFrom, $dateTo);

        $rows = $query
            ->whereNotNull('form_submission_values.value_string')
            ->selectRaw('form_submission_values.value_string as answer_value, COUNT(*) as total')
            ->groupBy('form_submission_values.value_string')
            ->orderByDesc('total')
            ->get();

        return $rows->map(static fn ($row): array => [
            'value' => (string) $row->answer_value,
            'count' => (int) $row->total,
        ])->values()->all();
    }

    /**
     * Aggregate numeric statistics (`count`, `sum`, `avg`, `min`, `max`) using portable SQL.
     *
     * @return array{count: int, sum: float, avg: float, min: float|null, max: float|null}
     */
    public function numericSummary(
        Form $form,
        string $fieldKey,
        ?string $dateFrom = null,
        ?string $dateTo = null,
    ): array {
        $query = FormSubmissionValue::query()
            ->join('form_submissions', 'form_submissions.id', '=', 'form_submission_values.submission_id')
            ->where('form_submission_values.form_id', $form->id)
            ->where('form_submission_values.field_key', $fieldKey)
            ->where('form_submissions.is_draft', false)
            ->whereNull('form_submissions.deleted_at')
            ->whereNotNull('form_submission_values.value_number');

        $this->applyDateRange($query, 'form_submissions.submitted_at', $dateFrom, $dateTo);

        $row = $query->selectRaw(
            'COUNT(*) as cnt, COALESCE(SUM(form_submission_values.value_number), 0) as sum_val, AVG(form_submission_values.value_number) as avg_val, MIN(form_submission_values.value_number) as min_val, MAX(form_submission_values.value_number) as max_val'
        )->first();

        $count = (int) ($row?->cnt ?? 0);

        return [
            'count' => $count,
            'sum' => $count > 0 ? round((float) $row->sum_val, 4) : 0.0,
            'avg' => $count > 0 && $row?->avg_val !== null ? round((float) $row->avg_val, 4) : 0.0,
            'min' => $count > 0 && $row?->min_val !== null ? (float) $row->min_val : null,
            'max' => $count > 0 && $row?->max_val !== null ? (float) $row->max_val : null,
        ];
    }

    /**
     * @return array<string, int>
     */
    private function aggregateWorkflowStatuses(Form $form, ?string $dateFrom, ?string $dateTo): array
    {
        if (! (bool) config('platform.extensions.workflow.enabled', true)
            || ! Schema::hasTable('workflow_states')
            || ! Schema::hasTable('workflow_statuses')
        ) {
            return [];
        }

        $submissionIds = FormSubmission::query()
            ->where('form_id', $form->id)
            ->where('is_draft', false)
            ->tap(fn ($q) => $this->applyDateRange($q, 'created_at', $dateFrom, $dateTo))
            ->pluck('id')
            ->map(static fn (mixed $id): string => (string) $id)
            ->all();

        if ($submissionIds === []) {
            return [];
        }

        return DB::table('workflow_states')
            ->join('workflow_statuses', 'workflow_statuses.id', '=', 'workflow_states.current_status_id')
            ->where('workflow_states.subject_type', FormSubmission::class)
            ->whereIn('workflow_states.subject_id', $submissionIds)
            ->selectRaw('workflow_statuses.label as status_label, COUNT(*) as total')
            ->groupBy('workflow_statuses.label')
            ->pluck('total', 'status_label')
            ->map(static fn ($v): int => (int) $v)
            ->all();
    }

    /**
     * @return array<string, int>
     */
    private function aggregateByPeriod(Form $form, ?string $dateFrom, ?string $dateTo): array
    {
        $query = FormSubmission::query()
            ->where('form_id', $form->id)
            ->where('is_draft', false)
            ->select(['id', 'submitted_at', 'created_at']);

        $this->applyDateRange($query, 'created_at', $dateFrom, $dateTo);

        $driver = DB::connection()->getDriverName();
        $monthExpr = match ($driver) {
            'pgsql' => "TO_CHAR(COALESCE(submitted_at, created_at), 'YYYY-MM')",
            'mysql', 'mariadb' => "DATE_FORMAT(COALESCE(submitted_at, created_at), '%Y-%m')",
            default => "strftime('%Y-%m', COALESCE(submitted_at, created_at))",
        };

        return FormSubmission::query()
            ->where('form_id', $form->id)
            ->where('is_draft', false)
            ->tap(fn ($q) => $this->applyDateRange($q, 'created_at', $dateFrom, $dateTo))
            ->selectRaw("{$monthExpr} as period_month, COUNT(*) as total")
            ->groupBy(DB::raw($monthExpr))
            ->orderBy('period_month')
            ->pluck('total', 'period_month')
            ->map(static fn ($v): int => (int) $v)
            ->all();
    }

    private function applyDateRange(mixed $query, string $column, ?string $dateFrom, ?string $dateTo): void
    {
        if ($dateFrom !== null && trim($dateFrom) !== '') {
            $query->where($column, '>=', Carbon::parse($dateFrom)->startOfDay());
        }

        if ($dateTo !== null && trim($dateTo) !== '') {
            $query->where($column, '<=', Carbon::parse($dateTo)->endOfDay());
        }
    }
}
