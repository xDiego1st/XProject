<?php

return [
    'api' => [
        'unauthenticated' => 'Unauthenticated. Token autentikasi tidak valid atau tidak disertakan.',
        'forbidden' => 'Akses ditolak.',
        'throttled' => 'Terlalu banyak permintaan. Silakan coba lagi beberapa saat.',
        'not_found' => 'Endpoint API tidak ditemukan.',
        'not_found_url' => 'Alamat :path tidak terdaftar di sistem.',
        'method_not_allowed' => 'Metode HTTP tidak diizinkan untuk endpoint ini.',
        'method_not_allowed_detail' => 'Metode :method tidak diizinkan untuk :path.',
        'invalid_input' => 'Input tidak valid.',
        'validation_failed' => 'Validasi gagal',
        'service_unavailable' => 'Layanan sedang dalam pemeliharaan. Silakan coba lagi beberapa saat.',
        'bad_request' => 'Permintaan tidak valid.',
        'conflict' => 'Terjadi konflik status data.',
        'unprocessable' => 'Permintaan API tidak dapat diproses.',
        'internal_error' => 'Terjadi kesalahan internal server.',
    ],

    'recovery' => [
        'home' => 'Ke Beranda',
        'dashboard' => 'Buka Dasbor',
        'sign_in' => 'Masuk (Sign In)',
        'back' => 'Halaman Sebelumnya',
        'reload' => 'Muat Ulang',
        'retry_after' => 'Coba Lagi',
        'copy_ref' => 'Salin ID Referensi',
    ],

    'catalog' => [
        400 => [
            'category' => 'Permintaan Tidak Valid',
            'description' => 'Server tidak dapat memahami atau memproses permintaan yang dikirimkan karena format parameter atau struktur tautan tidak sesuai.',
            'reassurance' => 'Tenang — data akun Anda tetap aman. Cukup periksa kembali alamat tautan atau ulangi tindakan dari halaman sebelumnya.',
        ],
        401 => [
            'category' => 'Autentikasi Diperlukan',
            'description' => 'Halaman atau sumber daya ini memerlukan verifikasi identitas terlebih dahulu sebelum dapat diakses.',
            'reassurance' => 'Silakan masuk menggunakan kredensial akun Anda untuk melanjutkan aktivitas dengan aman.',
        ],
        402 => [
            'category' => 'Aktivasi Diperlukan',
            'description' => 'Fitur atau kapasitas layanan yang diminta memerlukan aktivasi paket atau status layanan aktif terlebih dahulu.',
            'reassurance' => 'Hubungi administrator sistem untuk memverifikasi status lisensi atau kuota modul Anda.',
        ],
        403 => [
            'category' => 'Akses Dibatasi',
            'description' => 'Akun Anda tidak memiliki izin otorisasi untuk membuka halaman atau menjalankan tindakan pada area ini.',
            'reassurance' => 'Kebijakan keamanan IAM melindungi data sensitif. Hak akses hanya dapat ditentukan dan disesuaikan oleh SUPER-ADMIN.',
        ],
        404 => [
            'category' => 'Halaman Tidak Ditemukan',
            'description' => 'Halaman atau data yang Anda cari mungkin telah dipindahkan, dihapus, atau alamat tautannya salah ketik.',
            'reassurance' => 'Tidak ada yang rusak pada akun Anda. Gunakan tombol di bawah untuk kembali ke jalur navigasi yang tersedia.',
        ],
        405 => [
            'category' => 'Metode Tidak Didukung',
            'description' => 'Metode permintaan HTTP yang dikirimkan tidak diizinkan oleh rute tujuan ini.',
            'reassurance' => 'Kembali ke halaman sebelumnya dan gunakan tombol aksi resmi yang tersedia pada antarmuka.',
        ],
        408 => [
            'category' => 'Waktu Permintaan Habis',
            'description' => 'Koneksi browser membutuhkan waktu terlalu lama sebelum server menerima permintaan secara utuh.',
            'reassurance' => 'Periksa kestabilan jaringan internet Anda lalu muat ulang halaman.',
        ],
        419 => [
            'category' => 'Sesi Formulir Kedaluwarsa',
            'description' => 'Token keamanan halaman telah habis masa berlakunya karena halaman terlalu lama dibiarkan terbuka.',
            'reassurance' => 'Muat ulang halaman ini untuk mendapatkan token keamanan baru yang segar.',
        ],
        422 => [
            'category' => 'Validasi Gagal',
            'description' => 'Beberapa data yang Anda kirimkan belum memenuhi aturan validasi yang dipersyaratkan.',
            'reassurance' => 'Kembali ke formulir dan periksa kolom yang ditandai sebelum mengirim ulang.',
        ],
        429 => [
            'category' => 'Batas Permintaan Tercapai',
            'description' => 'Sistem mendeteksi terlalu banyak permintaan dalam waktu singkat untuk menjaga stabilitas layanan.',
            'reassurance' => 'Tunggu sejenak hingga batas waktu berakhir, lalu lanjutkan aktivitas Anda seperti biasa.',
        ],
        500 => [
            'category' => 'Kesalahan Internal Server',
            'description' => 'Terjadi kendala tak terduga saat server memproses permintaan Anda. Insiden ini telah dicatat untuk ditindaklanjuti.',
            'reassurance' => 'Data Anda tetap terjaga. Coba muat ulang beberapa saat lagi atau sertakan ID Referensi saat melapor ke tim teknis.',
        ],
        501 => [
            'category' => 'Fitur Belum Tersedia',
            'description' => 'Kemampuan atau endpoint yang diminta belum diaktifkan pada konfigurasi server saat ini.',
            'reassurance' => 'Kembali ke dasbor utama untuk menggunakan fitur operasional yang sudah tersedia.',
        ],
        502 => [
            'category' => 'Gangguan Gateway Hulu',
            'description' => 'Server perantara menerima respons tidak valid dari layanan hulu yang sedang dihubungi.',
            'reassurance' => 'Gangguan ini umumnya bersifat sementara. Tunggu beberapa detik lalu muat ulang halaman.',
        ],
        503 => [
            'category' => 'Pemeliharaan Layanan',
            'description' => 'Sistem sedang menjalani pemeliharaan terjadwal atau peningkatan performa agar layanan semakin andal.',
            'reassurance' => 'Seluruh data tersimpan aman. Silakan kembali beberapa saat lagi setelah pemeliharaan selesai.',
        ],
        504 => [
            'category' => 'Gateway Waktu Habis',
            'description' => 'Layanan hulu tidak merespons tepat waktu dalam batas tunggu gateway server.',
            'reassurance' => 'Muat ulang halaman beberapa saat lagi atau periksa status antrean sistem.',
        ],
    ],
];
