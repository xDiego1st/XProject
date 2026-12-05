<?php

namespace App\Support;

class SelectOptionFormatter
{
    /**
     * @param  string|array|null  $data
     */
    public static function format($data): string
    {
        if (blank($data)) {
            return '-';
        }

        // Normalisasi: string → decode, array → pakai langsung
        if (is_string($data)) {
            $data = json_decode($data, true);
        }

        if (! is_array($data)) {
            return '-';
        }

        /**
         * CASE A: Flat options
         * [ {label, value}, ... ]
         */
        if (isset($data[0]['label'])) {
            return collect($data)
                ->pluck('label')
                ->implode(', ');
        }

        /**
         * CASE B: Grouped options
         * { Group: [ {label}, ... ] }
         */
        if (self::isAssociativeArray($data)) {
            $groups = [];

            foreach ($data as $group => $options) {
                if (! is_array($options)) {
                    continue;
                }

                $labels = collect($options)
                    ->pluck('label')
                    ->implode(', ');

                $groups[] = "{$group}: {$labels}";
            }

            return implode(' | ', $groups);
        }

        /**
         * CASE C: JSON schema (anggota_keluarga)
         */
        if (isset($data[0]['type'])) {
            return collect($data)
                ->where('type', 'select')
                ->map(function ($field) {
                    $labels = collect($field['options'] ?? [])
                        ->pluck('label')
                        ->implode(', ');

                    return "{$field['label']}: {$labels}";
                })
                ->implode(' | ');
        }

        return '-';
    }

    protected static function isAssociativeArray(array $array): bool
    {
        return array_keys($array) !== range(0, count($array) - 1);
    }
}
