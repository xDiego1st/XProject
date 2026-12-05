<?php

namespace App\Http\Resources\DinamisForm;

use App\Models\Form;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Support\Str;

class FormAnswerSummaryCollection extends ResourceCollection
{
    protected Form $form;

    public function __construct($resource, Form $form)
    {
        parent::__construct($resource);
        $this->form = $form;
    }

    public function toArray(Request $request): array
    {
        return $this->collection->map(function ($answer) {
            return new FormAnswerSummaryResource($answer, $this->form);
        })->toArray();
    }

    public function with(Request $request): array
    {
        return [
            'success' => true,
            'message' => 'Data berhasil diambil',
            'meta' => [
                'timestamp' => now()->toISOString(),
                'request_id' => 'req-'.Str::random(8),
            ],
        ];
    }
}
