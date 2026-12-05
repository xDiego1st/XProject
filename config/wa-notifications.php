<?php

return [
    /*
     * |--------------------------------------------------------------------------
     * | Master Switch
     * |--------------------------------------------------------------------------
     * | Aktifkan / nonaktifkan seluruh notifikasi WhatsApp secara global.
     */
    'enabled' => env('WA_NOTIFICATIONS_ENABLED', true),

    /*
     * |--------------------------------------------------------------------------
     * | Pengaturan Umum & Branding
     * |--------------------------------------------------------------------------
     */
    'settings' => [
        // Nama instansi / sistem yang ditampilkan di pesan
        'app_name' => env('WA_APP_NAME', env('APP_NAME', 'Portal Layanan')),
        // Nomor WhatsApp Call Center / Official Support (format 62...)
        'contact_phone' => env('WA_CONTACT_PHONE', '6281234567890'),
        // URL base aplikasi
        'app_url' => env('APP_URL', 'http://localhost'),
        // Queue yang digunakan untuk pengiriman background async
        'queue' => env('WA_NOTIFICATION_QUEUE', 'notifications'),
        // Jumlah percobaan ulang jika pengiriman gagal
        'max_retries' => 3,
        // Jeda antar percobaan (dalam detik)
        'retry_delays' => [30, 60, 120],
        // Cek konektivitas sesi sebelum kirim
        'check_active_session' => env('WA_CHECK_ACTIVE_SESSION', true),
    ],

    /*
     * |--------------------------------------------------------------------------
     * | Header & Footer Template Pesan
     * |--------------------------------------------------------------------------
     */
    'header' => "🏛️ *{app_name}*\n━━━━━━━━━━━━━━━━━━━\n",
    'footer' => "\n━━━━━━━━━━━━━━━━━━━\n"
        ."📞 Bantuan & Layanan: {contact_phone}\n"
        .'_Pesan otomatis dikirim oleh sistem resmi._',

    /*
     * |--------------------------------------------------------------------------
     * | TEMPLATE NOTIFIKASI PENGGUNA (USER)
     * |--------------------------------------------------------------------------
     * | Template format pesan dapat ditambahkan dan disesuaikan melalui
     * | menu Manajemen Format & Template Pesan WhatsApp.
     */
    'user' => [],

    /*
     * |--------------------------------------------------------------------------
     * | TEMPLATE NOTIFIKASI ADMINISTRATOR & SISTEM
     * |--------------------------------------------------------------------------
     * | Template format pesan dapat ditambahkan dan disesuaikan melalui
     * | menu Manajemen Format & Template Pesan WhatsApp.
     */
    'admin' => [],
];
