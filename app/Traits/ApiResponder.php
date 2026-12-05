<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

trait ApiResponder
{
    protected function meta(Request $request): array
    {
        return $request->attributes->get('api_meta', [
            'timestamp' => now()->toISOString(),
            'request_id' => 'req-'.uniqid(),
        ]);
    }

    protected function ok(Request $request, mixed $data, string $message = 'OK', int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'meta' => $this->meta($request),
        ], $status);
    }

    // error umum
    protected function fail(Request $request, string $message = 'Terjadi kesalahan', array $errors = [], int $status = 400): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors' => $errors ?: null,
            'meta' => $this->meta($request),
        ], $status);
    }

    // error validasi (list field/message)
    // protected function failValidation(Request $request, array $messages, string $message = 'Validasi gagal', int $status = 422): JsonResponse
    // {
    //     // $messages bisa berupa array: ['email'=>['Format email tidak valid'], ...]
    //     $flat = [];
    //     foreach ($messages as $field => $msgs) {
    //         foreach ((array) $msgs as $m) {
    //             $flat[] = ['field' => $field, 'message' => $m];
    //         }
    //     }

    //     return response()->json([
    //         'success' => false,
    //         'message' => $message,
    //         'errors'  => $flat,
    //         'meta'    => $this->meta($request),
    //     ], $status);
    // }
    protected function failValidation(
        Request $request,
        array $messages,
        string $message = 'Validasi gagal',
        int $status = 422
    ): JsonResponse {
        $errors = [];

        foreach ($messages as $field => $msgs) {
            $errors[] = [
                'field' => $field,
                'message' => $msgs[0],
            ];
        }

        return response()->json([
            'success' => false,
            'message' => $message,
            'errors' => $errors,
            'meta' => $this->meta($request),
        ], $status);
    }

    protected function okPaginated(
        Request $request,
        LengthAwarePaginator $paginator,
        mixed $rows,
        string $message = 'Data berhasil diambil',
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $rows,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total_items' => $paginator->total(),
                'total_pages' => $paginator->lastPage(),
                'has_next' => $paginator->hasMorePages(),
                'has_prev' => $paginator->currentPage() > 1,
            ],
            'meta' => $this->meta($request),
        ]);
    }

    public function success($request, $message = null, $data = null, $status = 200, array $meta = [])
    {
        $response = [
            'success' => true,
            'message' => $message,
            'data' => $data,
            'meta' => array_merge($meta, [
                'timestamp' => now()->toISOString(),
                'request_id' => $request->header('X-Request-ID') ?? uniqid('req-', true),
            ]),
        ];

        return response()->json($response, $status);
    }
}
