<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class BaseController extends Controller
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;

    // Metode untuk mengirimkan response sukses
    public function sendResponse(array $data, string $message)
    {
        $response = array_merge(['success' => true, 'message' => $message], $data);

        return response()->json($response, 200);
    }

    // Metode untuk mengirimkan response error
    public function sendError($error, $errorMessages = [], $code = 404)
    {
        $response = [
            'success' => false,
            'message' => $error,
        ];

        if (! empty($errorMessages)) {
            $response['data'] = $errorMessages;
        }

        return response()->json($response, $code);
    }

    public function sendErrorSimple($error, $errorMessages = [], $code = 404)
    {
        $response = [
            'message' => $error,
        ];

        if (! empty($errorMessages)) {
            $response['data'] = $errorMessages;
        }

        return response()->json($response, $code);
    }

    public function validateRequest(Request $request, array $rules, array $messages = [], array $attributes = [])
    {
        try {
            return $request->validate($rules, $messages, $attributes);
        } catch (ValidationException $e) {
            $errors = $e->errors();

            $errorMessages = collect($errors)->map(function ($messages) {
                return implode(', ', array_map(function ($message) {
                    // Hapus titik kecuali jika titik itu diapit angka (misal 1.00)
                    return preg_replace('/(?<!\d)\.(?!\d)/', '', $message);
                }, $messages));
            })->implode(', ');

            return response()->json([
                'success' => false,
                'status' => 422,
                'message' => 'Validasi gagal. Silakan periksa input Anda',
                'message_details' => $errorMessages,
                'errors' => $errors,
            ], 422)->throwResponse();
        }
    }

    /**
     * API Fallback handler
     */
    public function apiNotFound(Request $request): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Endpoint API tidak ditemukan.',
            'errors' => [
                [
                    'field' => 'url',
                    'message' => 'Alamat '.$request->path().' tidak terdaftar di sistem.',
                ],
            ],
            'meta' => [
                'timestamp' => now()->toISOString(),
                'request_id' => 'req-'.uniqid(),
                'path' => $request->path(),
                'method' => $request->method(),
            ],
        ], 404);
    }
}
