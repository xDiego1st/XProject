<?php

namespace App\Http\Resources\DinamisForm;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FormFieldResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $sectionData = $this->additional['section_data'] ?? [];
        $compact = $this->additional['compact'] ?? false;

        $value = $compact
            ? ($sectionData[$this->field_key] ?? $this->default_value ?? null)
            : null;

        if ($compact) {
            return [
                'field_key' => $this->field_key,
                'input_name' => $this->input_name,
                'input_desc' => $this->input_desc,
                'value' => $value,
            ];
        }

        $rulesArr = is_array($this->rules)
            ? array_values(array_filter(array_map('strval', $this->rules)))
            : array_values(array_filter(explode('|', (string) ($this->rules ?? ''))));
        $minlength = null;
        $maxlength = null;
        foreach ($rulesArr as $rule) {
            if (str_starts_with($rule, 'digits:')) {
                $val = explode(':', $rule)[1];
                $minlength = $val;
                $maxlength = $val;
            } elseif (str_starts_with($rule, 'digits_between:')) {
                $vals = explode(',', explode(':', $rule)[1]);
                $minlength = $vals[0];
                $maxlength = $vals[1];
            } elseif (str_starts_with($rule, 'min:') && in_array('string', $rulesArr)) {
                $minlength = explode(':', $rule)[1];
            } elseif (str_starts_with($rule, 'max:') && in_array('string', $rulesArr)) {
                $maxlength = explode(':', $rule)[1];
            }
        }

        $customConditions = $this->custom_conditions ?? [];
        if (is_array($customConditions)) {
            foreach ($customConditions as &$conditionBlock) {
                if (isset($conditionBlock['rules']) && is_array($conditionBlock['rules'])) {
                    foreach ($conditionBlock['rules'] as &$ruleCond) {
                        $targetField = $ruleCond['target_field'] ?? '';
                        $ruleCond['target_type'] = str_contains((string) $targetField, '.') ? 'absolute' : 'relative';
                    }
                }
            }
        }

        $data = [
            'field_key' => $this->field_key,
            'input_name' => $this->input_name,
            'input_desc' => $this->input_desc,
            'placeholder' => $this->placeholder ?? ($this->layout_config['placeholder'] ?? null),
            'input_type' => $this->input_type,
            'field_type' => $this->field_type,
            'depends_on' => $this->depends_on,
            'rules' => $this->rules,
            'is_required' => in_array('required', $rulesArr),
            'is_repeatable' => (bool) $this->is_repeatable,
            'min_rows' => $this->min_rows,
            'max_rows' => $this->max_rows,
            'minlength' => $minlength,
            'maxlength' => $maxlength,
            'layout_config' => $this->layout_config ?? [],
            'custom_conditions' => $customConditions,
            'action_buttons' => $this->action_buttons ?? [],
            'fields' => [],
        ];

        if ($this->input_type != 'json' && $this->field_type == 'json') {
            $data['options'] = $this->options ?? [];
        } elseif ($this->field_type != 'select' && $this->input_type == 'select') {
            $data['options'] = $this->options ?? [];
        }

        if ($this->relationLoaded('children') && $this->children->isNotEmpty()) {
            $childValue = $sectionData[$this->field_key] ?? [];

            $data['fields'] = $this->is_repeatable
                ? $this->mapRepeatableChildren($childValue, $compact)
                : $this->mapNonRepeatableChildren($childValue, $compact);
        }

        return $data;
    }

    protected function mapRepeatableChildren($childValue, bool $compact): array
    {
        if (is_array($childValue) && ! empty($childValue)) {
            return collect($childValue)->map(function ($row) use ($compact) {
                return self::collection(
                    $this->children->sortBy('ordering')
                )
                    ->additional(['compact' => $compact, 'section_data' => $row])
                    ->resolve();
            })->values()->all();
        }

        return self::collection(
            $this->children->sortBy('ordering')
        )
            ->additional(['compact' => $compact, 'section_data' => []])
            ->resolve();
    }

    protected function mapNonRepeatableChildren($childValue, bool $compact): array
    {
        return self::collection(
            $this->children->sortBy('ordering')
        )
            ->additional(['compact' => $compact, 'section_data' => is_array($childValue) ? $childValue : []])
            ->resolve();
    }
}
