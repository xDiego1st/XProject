<?php

namespace App\Support;

class GeoHelper
{
    /**
     * Parse string koordinat "lat,lng" menjadi ['lat' => ..., 'lng' => ...]
     */
    public static function parseLatLng(?string $koordinat): ?array
    {
        if (! $koordinat) {
            return null;
        }

        // Buang spasi berlebih dan pisahkan dengan koma
        $parts = preg_split('/\s*,\s*/', trim($koordinat));

        if (count($parts) !== 2) {
            return null;
        }

        if (! is_numeric($parts[0]) || ! is_numeric($parts[1])) {
            return null;
        }

        // ⚠️ ASUMSI: format "lat,lng"
        $lat = (float) $parts[0];
        $lng = (float) $parts[1];

        return compact('lat', 'lng');
    }

    /**
     * Hitung bounding box dari geometry GeoJSON (Polygon)
     * geometry: ['type' => 'Polygon', 'coordinates' => [ [ [lng, lat, ?], ... ] ]]
     */
    public static function computeBoundingBox(array $geometry): ?array
    {
        if (($geometry['type'] ?? null) !== 'Polygon') {
            return null;
        }

        $rings = $geometry['coordinates'] ?? [];
        if (empty($rings) || empty($rings[0])) {
            return null;
        }

        $coords = $rings[0]; // outer ring
        $first = $coords[0];

        $minLng = $maxLng = (float) ($first[0] ?? 0);
        $minLat = $maxLat = (float) ($first[1] ?? 0);

        foreach ($coords as $c) {
            $lng = (float) ($c[0] ?? 0);
            $lat = (float) ($c[1] ?? 0);

            $minLng = min($minLng, $lng);
            $maxLng = max($maxLng, $lng);
            $minLat = min($minLat, $lat);
            $maxLat = max($maxLat, $lat);
        }

        return [
            'min_lat' => $minLat,
            'max_lat' => $maxLat,
            'min_lng' => $minLng,
            'max_lng' => $maxLng,
        ];
    }

    /**
     * Ambil koordinat polygon dari geometry GeoJSON (Polygon)
     * Return: array [ [lng, lat], ... ] (altitude diabaikan)
     */
    public static function extractPolygonFromGeometry(array $geometry): array
    {
        if (($geometry['type'] ?? null) !== 'Polygon') {
            return [];
        }

        $rings = $geometry['coordinates'] ?? [];
        if (empty($rings) || empty($rings[0])) {
            return [];
        }

        $coords = $rings[0]; // outer ring
        $polygon = [];

        foreach ($coords as $pair) {
            $lng = (float) ($pair[0] ?? 0);
            $lat = (float) ($pair[1] ?? 0);
            $polygon[] = [$lng, $lat];
        }

        return $polygon;
    }

    /**
     * Algoritma ray casting: cek apakah titik (lat,lng) berada di dalam polygon
     * Polygon: array of [lng, lat]
     */
    public static function pointInPolygon(float $lat, float $lng, array $polygon): bool
    {
        $inside = false;
        $numPoints = count($polygon);

        if ($numPoints < 3) {
            return false; // bukan polygon valid
        }

        $px = $lng;
        $py = $lat;

        for ($i = 0, $j = $numPoints - 1; $i < $numPoints; $j = $i++) {
            $xi = (float) $polygon[$i][0]; // lng
            $yi = (float) $polygon[$i][1]; // lat
            $xj = (float) $polygon[$j][0]; // lng
            $yj = (float) $polygon[$j][1]; // lat

            $intersect = (($yi > $py) !== ($yj > $py))
                && ($px < ($xj - $xi) * ($py - $yi) / (($yj - $yi) ?: 1e-12) + $xi);

            if ($intersect) {
                $inside = ! $inside;
            }
        }

        return $inside;
    }

    /**
     * Hitung jumlah titik yang berada di dalam polygon
     * $polygon: array [ [lng, lat], ... ]
     * $surveyPoints: array of ['lat' => ..., 'lng' => ...]
     */
    public static function countPointsInPolygon(array $polygon, array $surveyPoints): int
    {
        if (empty($polygon) || empty($surveyPoints)) {
            return 0;
        }

        // Bounding box polygon untuk quick-reject
        $minX = $maxX = $polygon[0][0];
        $minY = $maxY = $polygon[0][1];

        foreach ($polygon as $p) {
            $minX = min($minX, $p[0]);
            $maxX = max($maxX, $p[0]);
            $minY = min($minY, $p[1]);
            $maxY = max($maxY, $p[1]);
        }

        $count = 0;

        foreach ($surveyPoints as $pt) {
            $lat = $pt['lat'];
            $lng = $pt['lng'];

            // Cek bounding box dulu
            if ($lng < $minX || $lng > $maxX || $lat < $minY || $lat > $maxY) {
                continue;
            }

            if (self::pointInPolygon($lat, $lng, $polygon)) {
                $count++;
            }
        }

        return $count;
    }
}
