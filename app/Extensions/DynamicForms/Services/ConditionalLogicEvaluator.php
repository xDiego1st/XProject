<?php

declare(strict_types=1);

namespace App\Extensions\DynamicForms\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class ConditionalLogicEvaluator
{
    /**
     * Evaluate section or field `custom_conditions` and return effective state.
     *
     * @param  array<int|string, mixed>|null  $conditions
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>|null  $rowContext
     * @return array{visible: bool, enabled: bool, required: bool}
     */
    public function evaluate(
        ?array $conditions,
        array $payload,
        string $currentSectionKey = '',
        ?array $rowContext = null,
    ): array {
        $state = [
            'visible' => true,
            'enabled' => true,
            'required' => false,
        ];

        if (empty($conditions)) {
            return $state;
        }

        $groups = $this->normalizeGroups($conditions);
        if ($groups === []) {
            return $state;
        }

        $hasShowRule = false;
        $anyShowMatched = false;
        $anyHideMatched = false;
        $hasEnableRule = false;
        $anyEnableMatched = false;
        $anyDisableMatched = false;
        $anyRequireWhenMatched = false;

        foreach ($groups as $group) {
            $action = strtolower(trim((string) ($group['action'] ?? 'show')));
            $matched = $this->evaluateGroup($group, $payload, $currentSectionKey, $rowContext);

            switch ($action) {
                case 'show':
                    $hasShowRule = true;
                    if ($matched) {
                        $anyShowMatched = true;
                    }
                    break;
                case 'hide':
                    if ($matched) {
                        $anyHideMatched = true;
                    }
                    break;
                case 'enable':
                    $hasEnableRule = true;
                    if ($matched) {
                        $anyEnableMatched = true;
                    }
                    break;
                case 'disable':
                    if ($matched) {
                        $anyDisableMatched = true;
                    }
                    break;
                case 'require_when':
                case 'require':
                    if ($matched) {
                        $anyRequireWhenMatched = true;
                    }
                    break;
            }
        }

        if ($hasShowRule && ! $anyShowMatched) {
            $state['visible'] = false;
        }

        if ($anyHideMatched) {
            $state['visible'] = false;
        }

        if ($hasEnableRule && ! $anyEnableMatched) {
            $state['enabled'] = false;
        }

        if ($anyDisableMatched) {
            $state['enabled'] = false;
        }

        if ($anyRequireWhenMatched && $state['visible'] && $state['enabled']) {
            $state['required'] = true;
        }

        return $state;
    }

    /**
     * Evaluate a single logic group (`AND` or `OR`) containing rules or nested groups.
     *
     * @param  array<string, mixed>  $group
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>|null  $rowContext
     */
    public function evaluateGroup(
        array $group,
        array $payload,
        string $currentSectionKey = '',
        ?array $rowContext = null,
    ): bool {
        $combinator = strtoupper(trim((string) (
            $group['logic_operator']
            ?? $group['logic']
            ?? $group['combinator']
            ?? (($group['match'] ?? null) === 'any' ? 'OR' : 'AND')
        )));

        $rules = $group['rules'] ?? $group['conditions'] ?? [];
        if (! is_array($rules) || $rules === []) {
            return true;
        }

        $isOr = $combinator === 'OR';

        foreach ($rules as $rule) {
            if (! is_array($rule)) {
                continue;
            }

            $passed = isset($rule['rules']) && is_array($rule['rules'])
                ? $this->evaluateGroup($rule, $payload, $currentSectionKey, $rowContext)
                : $this->evaluateRule($rule, $payload, $currentSectionKey, $rowContext);

            if ($isOr && $passed) {
                return true;
            }

            if (! $isOr && ! $passed) {
                return false;
            }
        }

        return ! $isOr;
    }

    /**
     * Evaluate a single condition rule against resolved field value.
     *
     * @param  array<string, mixed>  $rule
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>|null  $rowContext
     */
    public function evaluateRule(
        array $rule,
        array $payload,
        string $currentSectionKey = '',
        ?array $rowContext = null,
    ): bool {
        $targetField = (string) ($rule['target_field'] ?? $rule['field'] ?? $rule['target'] ?? '');
        if ($targetField === '') {
            return true;
        }

        $operator = strtolower(trim((string) ($rule['operator'] ?? '=')));
        $expected = $rule['value'] ?? null;
        $actual = $this->resolveFieldValue($targetField, $payload, $currentSectionKey, $rowContext);

        return match ($operator) {
            '=', '==', 'eq', 'equals' => $this->isEqual($actual, $expected),
            '!=', '!==', 'neq', 'not_equals' => ! $this->isEqual($actual, $expected),
            'in' => $this->isIn($actual, $expected),
            'not_in' => ! $this->isIn($actual, $expected),
            '>', 'gt' => $this->compareNumericOrDate($actual, $expected, '>'),
            '<', 'lt' => $this->compareNumericOrDate($actual, $expected, '<'),
            '>=', 'gte' => $this->compareNumericOrDate($actual, $expected, '>='),
            '<=', 'lte' => $this->compareNumericOrDate($actual, $expected, '<='),
            'empty', 'is_empty' => $this->isEmptyValue($actual),
            'not_empty', 'is_not_empty' => ! $this->isEmptyValue($actual),
            'contains' => $this->containsValue($actual, $expected),
            'age_>' => $this->compareAgeGreaterThan($actual, $expected),
            default => false,
        };
    }

    /**
     * @param  array<int|string, mixed>  $conditions
     * @return array<int, array<string, mixed>>
     */
    private function normalizeGroups(array $conditions): array
    {
        if (isset($conditions['rules']) || isset($conditions['action']) || isset($conditions['logic_operator'])) {
            return [$conditions];
        }

        return array_values(array_filter($conditions, static fn (mixed $item): bool => is_array($item)));
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>|null  $rowContext
     */
    private function resolveFieldValue(
        string $targetField,
        array $payload,
        string $currentSectionKey = '',
        ?array $rowContext = null,
    ): mixed {
        if ($rowContext !== null && array_key_exists($targetField, $rowContext)) {
            return $rowContext[$targetField];
        }

        if (str_contains($targetField, '.')) {
            $direct = data_get($payload, $targetField);
            if ($direct !== null) {
                return $direct;
            }

            $parts = explode('.', $targetField);
            $leaf = end($parts);
            if ($rowContext !== null && is_string($leaf) && array_key_exists($leaf, $rowContext)) {
                return $rowContext[$leaf];
            }
            if (is_string($leaf) && array_key_exists($leaf, $payload)) {
                return $payload[$leaf];
            }

            return null;
        }

        if ($currentSectionKey !== '' && isset($payload[$currentSectionKey]) && is_array($payload[$currentSectionKey])) {
            if (array_key_exists($targetField, $payload[$currentSectionKey])) {
                return $payload[$currentSectionKey][$targetField];
            }
        }

        if (array_key_exists($targetField, $payload)) {
            return $payload[$targetField];
        }

        foreach ($payload as $value) {
            if (is_array($value) && ! array_is_list($value) && array_key_exists($targetField, $value)) {
                return $value[$targetField];
            }
        }

        return null;
    }

    private function isEmptyValue(mixed $value): bool
    {
        if ($value === null) {
            return true;
        }

        if (is_string($value)) {
            return trim($value) === '';
        }

        if (is_array($value)) {
            return $value === [];
        }

        return false;
    }

    private function isEqual(mixed $actual, mixed $expected): bool
    {
        if (is_array($actual)) {
            return in_array($expected, $actual, false);
        }

        if (is_bool($actual) || is_bool($expected)) {
            $normActual = filter_var($actual, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            $normExpected = filter_var($expected, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($normActual !== null && $normExpected !== null) {
                return $normActual === $normExpected;
            }
        }

        if ($actual === null && $expected === null) {
            return true;
        }

        if ($actual === null || $expected === null) {
            return false;
        }

        return Str::lower(trim((string) $actual)) === Str::lower(trim((string) $expected));
    }

    private function isIn(mixed $actual, mixed $expected): bool
    {
        $list = is_array($expected)
            ? $expected
            : array_filter(array_map('trim', explode(',', (string) $expected)), static fn (string $v): bool => $v !== '');

        if ($list === []) {
            return false;
        }

        $normalizedList = array_map(static fn (mixed $v): string => Str::lower(trim((string) $v)), $list);

        if (is_array($actual)) {
            foreach ($actual as $item) {
                if (in_array(Str::lower(trim((string) $item)), $normalizedList, true)) {
                    return true;
                }
            }

            return false;
        }

        if ($actual === null) {
            return false;
        }

        return in_array(Str::lower(trim((string) $actual)), $normalizedList, true);
    }

    private function compareNumericOrDate(mixed $actual, mixed $expected, string $operator): bool
    {
        if ($this->isEmptyValue($actual) || $this->isEmptyValue($expected)) {
            return false;
        }

        if (is_numeric($actual) && is_numeric($expected)) {
            $a = (float) $actual;
            $e = (float) $expected;

            return match ($operator) {
                '>' => $a > $e,
                '<' => $a < $e,
                '>=' => $a >= $e,
                '<=' => $a <= $e,
                default => false,
            };
        }

        try {
            $aDate = Carbon::parse((string) $actual);
            $eDate = Carbon::parse((string) $expected);

            return match ($operator) {
                '>' => $aDate->gt($eDate),
                '<' => $aDate->lt($eDate),
                '>=' => $aDate->gte($eDate),
                '<=' => $aDate->lte($eDate),
                default => false,
            };
        } catch (\Throwable) {
            return false;
        }
    }

    private function containsValue(mixed $actual, mixed $expected): bool
    {
        if (is_array($actual)) {
            return in_array($expected, $actual, false);
        }

        if ($actual === null || $expected === null) {
            return false;
        }

        return Str::contains(Str::lower((string) $actual), Str::lower((string) $expected));
    }

    private function compareAgeGreaterThan(mixed $actual, mixed $expected): bool
    {
        if ($this->isEmptyValue($actual) || ! is_numeric($expected)) {
            return false;
        }

        try {
            return Carbon::parse((string) $actual)->age > (int) $expected;
        } catch (\Throwable) {
            return false;
        }
    }
}
