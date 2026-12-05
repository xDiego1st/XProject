<?php

return [
    /*
     * |--------------------------------------------------------------------------
     * | Universal Dynamic Form Engine Configuration (Starter Kit Ready)
     * |--------------------------------------------------------------------------
     * |
     * | File konfigurasi ini mengatur parameter default untuk seluruh sistem
     * | Form Dinamis, termasuk generator auto-fill dummy data pada lingkungan
     * | lokal/pengujian.
     * |
     */
    'autofill' => [
        // Fitur auto-fill hanya diizinkan di lingkungan lokal untuk keamanan data
        'enabled' => env('APP_ENV') === 'local',
        // Faker Locale standar
        'faker_locale' => env('STARTER_FAKER_LOCALE', 'id_ID'),
        // Koordinat default peta jika field bertipe map/koordinat/gps
        'default_coordinates' => [
            'latitude' => (float) env('STARTER_DEFAULT_LAT', -6.2088),
            'longitude' => (float) env('STARTER_DEFAULT_LNG', 106.8456),
            'radius_offset' => 0.03,  // Sebaran titik acak (+/- ~3km)
        ],
        // Kamus kata kunci opsi yang menyatakan afirmasi positif / persetujuan / izin.
        // Auto-fill engine akan memprioritaskan opsi yang mengandung kata kunci ini
        // agar pengajuan form tidak gagal pada validasi persetujuan/kebijakan.
        'affirmative_keywords' => [
            'ya',
            'yes',
            'setuju',
            'agree',
            'bersedia',
            'ada',
            'aktif',
            'active',
            'izinkan',
            'allow',
            'true',
            '1',
            'sendiri',
            'milik sendiri',
        ],
        // Batas maksimal kedalaman rekursi untuk nested JSON repeaters
        'max_recursion_depth' => 8,
        // Konfigurasi media dummy untuk tipe input file & camera
        'media' => [
            'storage_directory' => database_path('data'),
            'enable_camera_base64' => true,
        ],
    ],

    /*
     * |--------------------------------------------------------------------------
     * | Wilayah & Geocoding Provider
     * |--------------------------------------------------------------------------
     * |
     * | Kelas service penyedia data hierarki wilayah (Provinsi/Kota/Kecamatan/Kelurahan).
     * | Jika null, engine menggunakan fallback daftar wilayah generik.
     * |
     */
    'wilayah_provider' => null,
];
