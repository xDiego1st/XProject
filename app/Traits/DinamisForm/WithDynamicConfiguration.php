<?php

namespace App\Traits\DinamisForm;

use Carbon\Carbon;
use Illuminate\Support\Arr;

trait WithDynamicConfiguration
{
    /**
     * Evaluate dynamic custom conditions.
     *
     * @param  array|null  $conditions  Array of condition objects
     */
    protected function evaluateCustomConditions(?array $conditions, array $formdata, array $actionTypes = ['show', 'hide'], ?string $currentPath = null): bool
    {
        // By default, if no conditions exist, it evaluates to true (e.g. show/display)
        if (empty($conditions) || ! is_array($conditions)) {
            return true;
        }

        // Handle case where it is a single object instead of array of objects (backward compatibility)
        if (isset($conditions['action']) || isset($conditions['rules'])) {
            $conditions = [$conditions];
        }

        foreach ($conditions as $conditionBlock) {
            $action = $conditionBlock['action'] ?? 'show';

            if (! in_array($action, $actionTypes, true)) {
                continue;
            }

            $rules = $conditionBlock['rules'] ?? [];
            if (empty($rules)) {
                continue;
            }

            $logicOperator = strtoupper($conditionBlock['logic_operator'] ?? $conditionBlock['operator'] ?? 'AND');

            $ruleResults = [];
            foreach ($rules as $rule) {
                $targetField = $rule['target_field'] ?? null;
                $ruleOp = $rule['operator'] ?? '=';
                $expectedValue = $rule['value'] ?? null;

                if (! $targetField) {
                    $ruleResults[] = false;

                    continue;
                }

                $resolvedTarget = $targetField;
                if ($currentPath && str_starts_with($currentPath, 'formdata.')) {
                    $pathParts = explode('.', $currentPath);
                    array_shift($pathParts);  // remove 'formdata'
                    array_pop($pathParts);  // remove current field name

                    if (! str_contains($targetField, '.')) {
                        $resolvedTarget = empty($pathParts) ? $targetField : implode('.', $pathParts).'.'.$targetField;
                    }
                }

                // Fallback: try resolved target, then raw target
                $actualValue = Arr::get($formdata, $resolvedTarget) ?? Arr::get($formdata, $targetField);

                $isMatch = false;
                switch ($ruleOp) {
                    case '=':
                    case '==':
                        $isMatch = ($actualValue == $expectedValue);
                        break;
                    case '!=':
                    case '!==':
                        $isMatch = ($actualValue != $expectedValue);
                        break;
                    case 'in':
                        $isMatch = is_array($expectedValue) && in_array($actualValue, $expectedValue);
                        break;
                    case 'not_in':
                        $isMatch = is_array($expectedValue) && ! in_array($actualValue, $expectedValue);
                        break;
                    case 'contains':
                        $isMatch = is_string($actualValue) && str_contains($actualValue, (string) $expectedValue);
                        break;
                    case '>':
                        $isMatch = $actualValue > $expectedValue;
                        break;
                    case '<':
                        $isMatch = $actualValue < $expectedValue;
                        break;
                    case 'empty':
                        $isMatch = empty($actualValue);
                        break;
                    case 'not_empty':
                        $isMatch = ! empty($actualValue);
                        break;
                    case 'age_>':
                    case 'age_<':
                    case 'age_>=':
                    case 'age_<=':
                        if ($actualValue) {
                            try {
                                $age = Carbon::parse($actualValue)->age;
                                if ($ruleOp === 'age_>') {
                                    $isMatch = $age > (int) $expectedValue;
                                } elseif ($ruleOp === 'age_<') {
                                    $isMatch = $age < (int) $expectedValue;
                                } elseif ($ruleOp === 'age_>=') {
                                    $isMatch = $age >= (int) $expectedValue;
                                } elseif ($ruleOp === 'age_<=') {
                                    $isMatch = $age <= (int) $expectedValue;
                                }
                            } catch (\Exception $e) {
                                $isMatch = false;
                            }
                        }
                        break;
                    default:
                        $isMatch = false;
                }
                $ruleResults[] = $isMatch;
            }

            $overallMatch = true;
            if ($logicOperator === 'OR') {
                $overallMatch = in_array(true, $ruleResults, true);
            } else {  // AND
                $overallMatch = ! in_array(false, $ruleResults, true);
            }

            if ($action === 'hide') {
                return ! $overallMatch;
            }

            if ($action === 'show') {
                return $overallMatch;
            }

            return $overallMatch;
        }

        return true;
    }

    /**
     * Parse layout config array to CSS class string.
     */
    protected function parseLayoutConfig(?array $config): string
    {
        if (empty($config)) {
            return 'col-md-12 mb-3';
        }

        $classes = [];

        if (isset($config['width_percentage'])) {
            $pct = (int) $config['width_percentage'];
            if ($pct > 80) {
                $classes[] = 'col-md-12';
            } elseif ($pct > 60) {
                $classes[] = 'col-md-9';
            } elseif ($pct > 40) {
                $classes[] = 'col-md-6';
            } elseif ($pct > 25) {
                $classes[] = 'col-md-4';
            } elseif ($pct > 10) {
                $classes[] = 'col-md-3';
            } else {
                $classes[] = 'col-md-2';
            }
        } elseif (! empty($config['width'])) {
            $classes[] = $config['width'];
        } else {
            $classes[] = 'col-md-12';
        }

        if (isset($config['margin_bottom'])) {
            $classes[] = 'mb-'.$config['margin_bottom'];
        } elseif (! empty($config['margin'])) {
            $classes[] = $config['margin'];
        } else {
            $classes[] = 'mb-3';
        }

        return implode(' ', $classes);
    }
}
