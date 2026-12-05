<?php

use App\Jobs\Tracked\ExportUserJob;

return [
    'export' => [
        'users' => [
            'job' => ExportUserJob::class,
            'queue' => 'default',  // You can use 'export' if there is an export queue
            'title' => 'Mengekspor Data Pengguna',
            'message' => 'Menyiapkan proses export...',
        ],
    ],
];
