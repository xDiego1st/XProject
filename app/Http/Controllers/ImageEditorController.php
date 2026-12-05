<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ImageEditorController extends Controller
{
    public function save(Request $request)
    {
        $request->validate([
            'image_url' => 'required|string',
            'base64_data' => 'required|string',
        ]);

        try {
            $imageUrl = $request->input('image_url');
            $base64Data = $request->input('base64_data');

            // Ekstrak path dari URL
            // Contoh URL: http://localhost:8000/storage/images/xyz.jpg -> /storage/images/xyz.jpg
            $parsedUrl = parse_url($imageUrl, PHP_URL_PATH);

            // Cek apakah URL memiliki segment /storage/
            if (strpos($parsedUrl, '/storage/') !== false) {
                // Ambil path setelah /storage/
                $path = substr($parsedUrl, strpos($parsedUrl, '/storage/') + 9);
            } else {
                // Jika tidak ada /storage/, coba gunakan nama file atau logic lain
                // Sementara fallback: anggap pathnya valid
                $path = ltrim($parsedUrl, '/');
            }

            // Decode base64
            // Format: data:image/jpeg;base64,/9j/4AAQSkZJRg...
            $imageParts = explode(';base64,', $base64Data);
            if (count($imageParts) == 2) {
                $decodedImage = base64_decode($imageParts[1]);

                // Simpan menimpa file aslinya di disk public
                if (Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->put($path, $decodedImage);

                    return response()->json(['success' => true, 'message' => 'Gambar berhasil disimpan', 'path' => $path]);
                } else {
                    return response()->json(['success' => false, 'message' => 'File gambar asli tidak ditemukan di server.'], 404);
                }
            } else {
                return response()->json(['success' => false, 'message' => 'Format Base64 tidak valid.'], 400);
            }
        } catch (\Exception $e) {
            Log::error('Image Edit Error: '.$e->getMessage());

            return response()->json(['success' => false, 'message' => 'Terjadi kesalahan saat menyimpan gambar.'], 500);
        }
    }
}
