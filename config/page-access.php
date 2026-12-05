<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Page Access Rules
    |--------------------------------------------------------------------------
    | Key = pageKey (dipakai di route & @can)
    | Value:
    |  - roles: role yang diizinkan (array)
    |  - message: pesan deny custom (opsional)
    */

    'web-settings' => [
        'roles' => ['SUPER-ADMIN'],
        'message' => 'Ditolak: Halaman Web Settings hanya untuk SUPER-ADMIN.',
    ],

    // contoh:
    // 'audit-log' => [
    //     'roles' => ['SUPER-ADMIN', 'ADMIN'],
    //     'message' => 'Ditolak: Audit Log hanya untuk SUPER-ADMIN atau ADMIN.',
    // ],
];
