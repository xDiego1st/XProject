<?php

namespace App\Http\Resources\DinamisForm;

use App\Models\DinamisForm\Form;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

class FormAnswerSummaryResource extends JsonResource
{
    protected Form $form;

    public function __construct($resource, Form $form)
    {
        parent::__construct($resource);
        $this->form = $form;
    }

    public function toArray(Request $request): array
    {
        // 🔥 Decode manual (hindari cast berat)
        $answers = $this->getRawOriginal('answers')
            ? json_decode($this->getRawOriginal('answers'), true)
            : [];

        $logs = $this->getRawOriginal('logs')
            ? json_decode($this->getRawOriginal('logs'), true)
            : [];

        $data = [
            'id' => $this->id,
        ];

        foreach ($this->form->sections as $section) {
            $sectionKey = $section->slug ?? Str::slug($section->title, '_');
            $fields = $section->fields;

            // 🔁 Repeatable section
            if ($section->is_repeatable) {
                $data[$sectionKey] = $this->mapRepeatableSection(
                    $answers[$sectionKey] ?? [],
                    $fields
                );

                continue;
            }

            // 🔹 Non-repeatable section
            $data[$sectionKey] = $this->mapSingleSection(
                $answers[$sectionKey] ?? [],
                $fields
            );
        }

        if ($creator = $this->creator) {
            $data['created_by'] = [
                'id' => $creator->id,
                'name' => $creator->name,
                'no_wa' => $creator->no_wa,
                'email' => $creator->email,
            ];
        }
        $data['logs'] = $logs;
        $data['created_at'] = $this->created_at;
        $data['updated_at'] = $this->updated_at;

        return $data;
    }

    /**
     * Mapping section repeatable (array of object)
     */
    protected function mapRepeatableSection(array $rows, $fields): array
    {
        if (! is_array($rows)) {
            return [];
        }

        return collect($rows)
            ->filter(fn ($row) => is_array($row))
            ->map(function ($row) use ($fields) {
                $item = [];
                foreach ($fields as $field) {
                    $item[$field->key] = $row[$field->key] ?? null;
                }

                return $item;
            })
            ->values()
            ->all();
    }

    /**
     * Mapping section non-repeatable (object)
     */
    protected function mapSingleSection($sectionValue, $fields): array
    {
        $item = [];

        foreach ($fields as $field) {
            $item[$field->key] = is_array($sectionValue)
                ? ($sectionValue[$field->key] ?? null)
                : null;
        }

        return $item;
    }
}
