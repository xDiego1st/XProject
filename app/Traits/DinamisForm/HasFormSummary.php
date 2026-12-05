<?php

declare(strict_types=1);

namespace App\Traits\DinamisForm;

use App\Extensions\DynamicForms\Models\FormSubmission;
use App\Extensions\DynamicForms\Services\FormReportingService;
use App\Models\DinamisForm\Form;
use App\Models\DinamisForm\FormAnswer;
use App\Traits\ApiResponder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

trait HasFormSummary
{
    use ApiResponder;

    /**
     * Optional per-slug summary configuration override.
     * Empty by default; any form without custom config uses portable FormReportingService.
     *
     * @var array<string, array<string, mixed>>
     */
    protected array $config = [];

    public function summary(Request $req, string $slug)
    {
        $form = Form::with([
            'sections' => fn ($q) => $q->orderBy('ordering'),
            'sections.fields' => fn ($q) => $q->where('is_searchable', true)->where('is_sensitive', false),
        ])
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $dateFrom = $req->query('date_from');
        $dateTo = $req->query('date_to');
        $summaryConfig = $this->config[$slug] ?? null;

        if (! $summaryConfig) {
            $cacheKey = sprintf(
                'summary:v2:%d:%s:%s',
                $form->id,
                (string) ($dateFrom ?? ''),
                (string) ($dateTo ?? '')
            );

            $data = Cache::remember($cacheKey, now()->addMinutes(1), function () use ($form, $dateFrom, $dateTo): array {
                $reporting = app(FormReportingService::class);
                $summary = $reporting->summary(
                    $form,
                    is_string($dateFrom) ? $dateFrom : null,
                    is_string($dateTo) ? $dateTo : null
                );

                $distributions = [];
                $numeric = [];

                foreach ($form->sections as $section) {
                    foreach ($section->fields as $field) {
                        $key = (string) $field->field_key;
                        $type = (string) $field->input_type;

                        if ($type === 'number') {
                            $numeric[$key] = $reporting->numericSummary(
                                $form,
                                $key,
                                is_string($dateFrom) ? $dateFrom : null,
                                is_string($dateTo) ? $dateTo : null
                            );
                        } elseif (in_array($type, ['select', 'select2', 'multi_select', 'select2_multiple', 'radio', 'checkbox', 'toggle'], true)) {
                            $distributions[$key] = $reporting->fieldDistribution(
                                $form,
                                $key,
                                is_string($dateFrom) ? $dateFrom : null,
                                is_string($dateTo) ? $dateTo : null
                            );
                        }
                    }
                }

                return [
                    'overview' => $summary,
                    'charts' => $distributions,
                    'numeric' => $numeric,
                ];
            });

            return $this->ok(
                $req,
                $data,
                "Summary form '{$form->name}' berhasil diambil"
            );
        }

        $cacheKey = "summary:{$form->id}";

        $data = Cache::remember($cacheKey, now()->addMinutes(1), function () use ($form, $summaryConfig): array {
            return [
                'overview' => $this->buildOverview($form, (array) ($summaryConfig['overview'] ?? [])),
                'hierarchy' => $this->buildHierarchy($form, (array) ($summaryConfig['overview'] ?? [])),
                'charts' => $this->buildCharts($form, (array) ($summaryConfig['charts'] ?? [])),
            ];
        });

        return $this->ok(
            $req,
            $data,
            "Summary form '{$form->name}' berhasil diambil (cached)"
        );
    }

    protected function buildOverview(Form $form, array $cfg): array
    {
        return $this->buildOverviewFromConfig($form, $cfg);
    }

    protected function buildOverviewFromConfig(Form $form, array $cfg): array
    {
        $out = [];

        foreach ($cfg as $key => $rule) {
            if (is_array($rule) && ! isset($rule['type'])) {
                $out[$key] = $this->buildOverviewFromConfig($form, $rule);

                continue;
            }

            $ruleArr = $this->normalizeRule($rule);
            $out[$key] = $this->calculateStat($form, $ruleArr);
        }

        return $out;
    }

    protected function buildHierarchy(Form $form, array $overviewCfg): array
    {
        return [];
    }

    protected function buildCharts(Form $form, array $cfg): array
    {
        $out = [];

        foreach ($cfg as $chartKey => $rule) {
            $ruleArr = $this->normalizeRule($rule);
            $out[$chartKey] = $this->calculateStat($form, $ruleArr);
        }

        return $out;
    }

    protected function normalizeRule(mixed $rule): array
    {
        if (is_array($rule) && isset($rule['type'])) {
            return $rule;
        }
        if (is_string($rule)) {
            return ['type' => $rule];
        }

        return ['type' => 'count'];
    }

    /**
     * Cross-DB portable stat calculation (SQLite, PostgreSQL, MySQL) without MySQL-only JSON functions.
     */
    protected function calculateStat(Form $form, array $rule): mixed
    {
        $rows = $this->loadPortableAnswerPayloads($form);

        return match ($rule['type']) {
            'count' => $rows->count(),
            'json_count' => $this->jsonCount($form, (string) ($rule['key'] ?? ''), $rows),
            'json_deep_count' => $this->jsonDeepCount($form, (string) ($rule['parent'] ?? ''), (string) ($rule['child'] ?? ''), $rows),
            'present' => $rows->filter(fn (array $ans): bool => $this->isAnswerKeyPresent($ans, (string) ($rule['key'] ?? '')))->count(),
            'absent' => $rows->filter(fn (array $ans): bool => ! $this->isAnswerKeyPresent($ans, (string) ($rule['key'] ?? '')))->count(),
            'equals' => $rows->filter(fn (array $ans): bool => $this->extractAnswerValue($ans, (string) ($rule['key'] ?? '')) == ($rule['value'] ?? null))->count(),
            'group' => $this->groupCount($form, (string) ($rule['key'] ?? ''), $rows),
            default => null,
        };
    }

    protected function jsonCount(Form $form, string $key, ?Collection $rows = null): int
    {
        if ($key === '') {
            return 0;
        }

        $rows ??= $this->loadPortableAnswerPayloads($form);

        return (int) $rows->sum(function (array $ans) use ($key): int {
            $val = $this->extractAnswerValue($ans, $key);

            return is_array($val) ? count($val) : 0;
        });
    }

    protected function jsonDeepCount(Form $form, string $parent, string $child, ?Collection $rows = null): int
    {
        if ($parent === '' || $child === '') {
            return 0;
        }

        $rows ??= $this->loadPortableAnswerPayloads($form);

        return (int) $rows->sum(function (array $ans) use ($parent, $child): int {
            $data = $this->extractAnswerValue($ans, $parent);
            if (! is_array($data)) {
                return 0;
            }

            return collect($data)->sum(
                fn (mixed $item): int => is_array($item) && is_array($item[$child] ?? null) ? count($item[$child]) : 0
            );
        });
    }

    protected function groupCount(Form $form, string $key, ?Collection $rows = null): array
    {
        if ($key === '') {
            return [];
        }

        if (Schema::hasTable('form_submission_values')) {
            $dist = app(FormReportingService::class)->fieldDistribution($form, $key);
            if ($dist !== []) {
                return collect($dist)
                    ->mapWithKeys(static fn (array $item): array => [$item['value'] !== '' ? $item['value'] : 'Unknown' => $item['count']])
                    ->all();
            }
        }

        $rows ??= $this->loadPortableAnswerPayloads($form);
        $counts = [];

        foreach ($rows as $ans) {
            $val = $this->extractAnswerValue($ans, $key);
            if (is_array($val)) {
                foreach ($val as $item) {
                    $label = is_scalar($item) && trim((string) $item) !== '' ? (string) $item : 'Unknown';
                    $counts[$label] = ($counts[$label] ?? 0) + 1;
                }
            } else {
                $label = is_scalar($val) && trim((string) $val) !== '' ? (string) $val : 'Unknown';
                $counts[$label] = ($counts[$label] ?? 0) + 1;
            }
        }

        return $counts;
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    protected function loadPortableAnswerPayloads(Form $form): Collection
    {
        $payloads = collect();

        if (Schema::hasTable('form_submissions')) {
            $submissions = FormSubmission::query()
                ->where('form_id', $form->id)
                ->where('is_draft', false)
                ->get(['answers']);

            foreach ($submissions as $sub) {
                if (is_array($sub->answers)) {
                    $payloads->push($sub->answers);
                }
            }
        }

        if ($payloads->isEmpty() && Schema::hasTable('form_answers')) {
            $answers = FormAnswer::query()
                ->where('form_id', $form->id)
                ->get(['answers']);

            foreach ($answers as $ans) {
                $decoded = is_array($ans->answers)
                    ? $ans->answers
                    : (json_decode((string) $ans->answers, true) ?: []);
                if (is_array($decoded)) {
                    $payloads->push($decoded);
                }
            }
        }

        return $payloads;
    }

    /**
     * @param  array<string, mixed>  $answers
     */
    protected function extractAnswerValue(array $answers, string $key): mixed
    {
        if (array_key_exists($key, $answers)) {
            return $answers[$key];
        }

        foreach ($answers as $sectionValue) {
            if (is_array($sectionValue) && ! array_is_list($sectionValue) && array_key_exists($key, $sectionValue)) {
                return $sectionValue[$key];
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $answers
     */
    protected function isAnswerKeyPresent(array $answers, string $key): bool
    {
        $val = $this->extractAnswerValue($answers, $key);

        return $val !== null && $val !== '' && $val !== [];
    }

    protected function summarizeRowsFromConfig($rows, array $cfg): array
    {
        $out = [];

        foreach ($cfg as $key => $rule) {
            if (is_array($rule) && ! isset($rule['type'])) {
                $out[$key] = $this->summarizeRowsFromConfig($rows, $rule);
            } else {
                $ruleArr = $this->normalizeRule($rule);
                $out[$key] = $this->calculateRowStat($rows, $ruleArr);
            }
        }

        return $out;
    }

    protected function calculateRowStat($rows, array $rule)
    {
        return match ($rule['type']) {
            'json_count' => $rows->sum(fn ($r) => count($r->answers[$rule['key']] ?? [])),
            'json_deep_count' => $rows->sum(
                fn ($r) => collect($r->answers[$rule['parent']] ?? [])->sum(
                    fn ($kk) => count($kk[$rule['child']] ?? [])
                )
            ),
            'present' => $rows->filter(fn ($r) => ! empty($r->answers[$rule['key']]))->count(),
            'absent' => $rows->filter(fn ($r) => empty($r->answers[$rule['key']]))->count(),
            'equals' => $rows->filter(fn ($r) => ($r->answers[$rule['key']] ?? null) == $rule['value'])->count(),
            default => count($rows),
        };
    }

    protected function emptyOverview(array $cfg): array
    {
        $out = [];
        foreach ($cfg as $key => $rule) {
            $out[$key] = is_array($rule) && ! isset($rule['type'])
                ? $this->emptyOverview($rule)
                : 0;
        }

        return $out;
    }

    protected function accumulateOverviewDynamic(array &$target, array $src): void
    {
        foreach ($src as $key => $val) {
            if (is_array($val)) {
                $this->accumulateOverviewDynamic($target[$key], $val);
            } else {
                $target[$key] += $val;
            }
        }
    }
}
