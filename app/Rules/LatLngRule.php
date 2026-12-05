<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\ValidationRule;

class LatLngRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, \Closure $fail): void
    {
        // Pastikan ada koma
        if (strpos($value, ',') === false) {
            $fail("Format $attribute tidak valid. Gunakan format 'lat,lng'.");

            return;
        }

        // Pecah lat dan lng
        [$lat, $lng] = explode(',', $value);

        // Pastikan lat dan lng angka
        if (! is_numeric($lat) || ! is_numeric($lng)) {
            $fail("Format $attribute harus berupa angka latitude dan longitude.");

            return;
        }

        $lat = (float) $lat;
        $lng = (float) $lng;

        // Validasi rentang latitude dan longitude
        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            $fail("$attribute harus berada dalam rentang koordinat yang benar.");
        }
    }
}
