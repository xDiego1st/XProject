<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeocodeController extends Controller
{
    public function reverse(Request $request)
    {
        $lat = $request->query('lat');
        $lon = $request->query('lon');

        if (! $lat || ! $lon) {
            return response()->json(['error' => 'Missing coordinates'], 400);
        }

        try {
            // Free reverse geocoding via Nominatim
            $response = Http::withHeaders([
                'User-Agent' => 'StarterProjectLaravelLivewire/1.0',
                'Accept-Language' => 'id-ID,id;q=0.9',
            ])
                ->timeout(10)
                ->get('https://nominatim.openstreetmap.org/reverse', [
                    'format' => 'json',
                    'lat' => $lat,
                    'lon' => $lon,
                ]);

            if ($response->successful()) {
                $data = $response->json();

                return response()->json([
                    'success' => true,
                    'display_name' => $data['display_name'] ?? null,
                    'address' => $data['address'] ?? null,
                ]);
            }

            return response()->json(['error' => 'Failed to fetch geocoding data'], $response->status());
        } catch (\Exception $e) {
            Log::error('Reverse geocoding error: '.$e->getMessage());

            return response()->json(['error' => 'Internal server error'], 500);
        }
    }
}
