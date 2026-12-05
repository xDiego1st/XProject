<?php

namespace App\Http\Resources\DinamisForm;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

class FormSectionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $answers = $this->additional['answers'] ?? [];
        $compact = $this->additional['compact'] ?? false;

        $sectionKey = Str::snake($this->title);
        $sectionAnswers = $answers[$sectionKey] ?? [];

        $fields = $this
            ->fields
            ->whereNull('parent_field_id')
            ->sortBy('ordering');

        return [
            'section_key' => $sectionKey,
            'category' => $this->title,
            'desc_category' => $this->description,
            'is_repeatable' => (bool) $this->is_repeatable,
            'custom_conditions' => $this->custom_conditions ?? [],
            'fields' => $this->is_repeatable
                ? $this->mapRepeatableSection($fields, $sectionAnswers, $compact)
                : FormFieldResource::collection($fields)
                    ->additional(['compact' => $compact, 'section_data' => $sectionAnswers])
                    ->resolve(),
        ];
    }

    protected function mapRepeatableSection($fields, array $sectionAnswers, bool $compact): array
    {
        if (empty($sectionAnswers)) {
            return FormFieldResource::collection($fields)
                ->additional(['compact' => $compact, 'section_data' => []])
                ->resolve();
        }

        return collect($sectionAnswers)->map(function ($row) use ($fields, $compact) {
            return FormFieldResource::collection($fields)
                ->additional(['compact' => $compact, 'section_data' => $row])
                ->resolve();
        })->values()->all();
    }
}
