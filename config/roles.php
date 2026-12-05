<?php

return [
    'SUPER-ADMIN' => [
        'label' => 'Super Administrator',
        'bg' => 'bg-danger-subtle text-danger',
        'text' => 'text-white',
        'gradient' => 'background: linear-gradient(135deg, #ef4444 0%, #b91c1c 100%); color: #fff; box-shadow: 0 2px 6px rgba(239, 68, 68, 0.35);',
        'icon' => 'ni-shield-star',
        'desc' => 'Pemilik sistem dengan kewenangan penuh',
    ],
    'ADMIN' => [
        'label' => 'Administrator',
        'bg' => 'bg-primary-subtle text-primary',
        'text' => 'text-white',
        'gradient' => 'background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%); color: #fff; box-shadow: 0 2px 6px rgba(59, 130, 246, 0.35);',
        'icon' => 'ni-shield-check',
        'desc' => 'Pengelola operasional sistem dan modul administrasi',
    ],
    'MANAGER' => [
        'label' => 'Manager',
        'bg' => 'bg-info-subtle text-info',
        'text' => 'text-white',
        'gradient' => 'background: linear-gradient(135deg, #06b6d4 0%, #0e7490 100%); color: #fff; box-shadow: 0 2px 6px rgba(6, 182, 212, 0.35);',
        'icon' => 'ni-briefcase',
        'desc' => 'Pengelola operasional modul dan persetujuan',
    ],
    'USER' => [
        'label' => 'Pengguna',
        'bg' => 'bg-secondary-subtle text-secondary',
        'text' => 'text-white',
        'gradient' => 'background: linear-gradient(135deg, #64748b 0%, #475569 100%); color: #fff;',
        'icon' => 'ni-user',
        'desc' => 'Pengguna standar dengan akses terbatas sesuai izin',
    ],
];
