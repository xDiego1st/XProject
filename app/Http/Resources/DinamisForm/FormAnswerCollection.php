<?php

namespace App\Http\Resources\DinamisForm;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Support\Str;

class FormAnswerCollection extends ResourceCollection
{
    /**
     * Format JSON:
     * success, message, data, pagination, meta
     */
    public function toResponse($request)
    {
        $paginator = $this->resource;  // LengthAwarePaginator

        // pastikan setiap item sudah array siap tampil
        $items = collect($this->collection)->map(function ($item) use ($request) {
            return $item instanceof Arrayable
                ? $item->toArray($request)
                : $item;
        })->values()->all();

        // base URL untuk pagination links
        $baseUrl = url()->current();
        $queryParams = $request->except('page');  // pertahankan filter lain

        $nextLink = null;
        $prevLink = null;

        if (method_exists($paginator, 'hasMorePages') && $paginator->hasMorePages()) {
            $nextLink = $baseUrl.'?'.http_build_query(array_merge($queryParams, [
                'page' => $paginator->currentPage() + 1,
            ]));
        }

        if (method_exists($paginator, 'currentPage') && $paginator->currentPage() > 1) {
            $prevLink = $baseUrl.'?'.http_build_query(array_merge($queryParams, [
                'page' => $paginator->currentPage() - 1,
            ]));
        }

        $body = [
            'success' => true,
            'message' => $this->additional['message'] ?? 'Data berhasil diambil',
            'data' => $items,
            'pagination' => [
                'current_page' => method_exists($paginator, 'currentPage') ? $paginator->currentPage() : null,
                'per_page' => method_exists($paginator, 'perPage') ? $paginator->perPage() : null,
                'total_pages' => method_exists($paginator, 'lastPage') ? $paginator->lastPage() : null,
                'total_items' => method_exists($paginator, 'total') ? $paginator->total() : null,
                'has_next' => method_exists($paginator, 'hasMorePages') ? $paginator->hasMorePages() : null,
                'next_link' => $nextLink,
                'has_prev' => method_exists($paginator, 'currentPage') ? $paginator->currentPage() > 1 : null,
                'previous_link' => $prevLink,
            ],
            'meta' => [
                'timestamp' => now()->toISOString(),
                'request_id' => 'req-'.Str::random(8),
            ],
        ];

        return response()->json($body, 200);
    }
}
