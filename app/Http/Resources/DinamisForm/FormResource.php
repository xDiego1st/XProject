<?php

namespace App\Http\Resources\DinamisForm;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FormResource extends JsonResource
{
    /**
     * Transform resource ke array
     */
    public function toArray(Request $request): array
    {
        // Data tambahan dari controller
        $answers = $this->additional['answers'] ?? [];
        $compact = $this->additional['compact'] ?? false;
        $answerId = $this->additional['answer_id'] ?? null;
        $answerModel = $this->additional['answer_model'] ?? null;
        $logsAnswer = $this->additional['logs'] ?? [];

        // Relasi creator (jika response berbasis jawaban)
        $creator = $answerModel?->creator;
        $createdBy = $creator ? [
            'id' => $creator->id,
            'name' => $creator->name,
            'role' => $creator->role_name ?? null,
        ] : null;

        // Sections yang sudah di-load dari controller
        $sections = $this
            ->whenLoaded('sections', $this->sections)
            ->sortBy('ordering')
            ->values();

        $data = [];

        // Tampilkan ID jawaban jika ada (mode compact)
        if (! is_null($answerId)) {
            $data['id'] = $answerId;
        }

        $data['form_name'] = $this->name;
        $data['form_desc'] = $this->description;

        // ===============================
        // Struktur Form (Per Section)
        // ===============================

        // ===============================
        // Hitung Total Field (Recursive)
        // ===============================
        if (! $compact) {
            $data['form_input_count'] = $sections->sum(
                fn ($section) => $this->countFieldsRecursive($section->fields)
            );
        }
        if ($compact) {
            $data['form_input'] = $answers;
        } else {
            $data['form_input'] = $sections->map(function ($section) use ($answers, $compact) {
                return (new FormSectionResource($section))->additional([
                    'answers' => $answers,
                    'compact' => $compact,
                ]);
            })->all();
        }

        // Info pembuat jawaban
        if ($createdBy) {
            $data['created_by'] = $createdBy;
        }

        // Log jawaban (jika ada)
        // $data['logs'] = $logsAnswer;

        return $data;
    }

    /**
     * Hitung total field secara recursive
     * termasuk children & deep children
     */
    protected function countFieldsRecursive($fields): int
    {
        $count = 0;

        foreach ($fields as $field) {
            $count++;

            if (! empty($field->children)) {
                $count += $this->countFieldsRecursive($field->children);
            }
        }

        return $count;
    }
}
