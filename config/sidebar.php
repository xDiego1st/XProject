<?php

return [
    /*
     * |--------------------------------------------------------------------------
     * | 1. DASBOR & UTAMA
     * |--------------------------------------------------------------------------
     */
    [
        'heading' => 'Dasbor & Utama',
        'color' => 'indigo',
    ],
    // 1. Dashboard Admin
    [
        'label' => 'Dashboard Admin',
        'icon' => 'ni ni-dashboard',
        'route' => 'admin.dashboard',
        'roles' => ['SUPER-ADMIN', 'ADMIN', 'MANAGER', 'USER'],
        'permissions' => ['menu.dashboard', 'dashboard.view'],
    ],

    /*
     * |--------------------------------------------------------------------------
     * | 2. LAYANAN & FORM DINAMIS
     * |--------------------------------------------------------------------------
     */
    [
        'heading' => 'Layanan & Form Dinamis',
        'color' => 'azure',
    ],
    // 2. Katalog Layanan & SOP
    [
        'menu_key' => 'service_catalog',
        'label' => 'Katalog Layanan & SOP',
        'icon' => 'ni ni-grid-alt',
        'route' => 'admin.forms.services.index',
        'roles' => ['SUPER-ADMIN', 'ADMIN'],
        'permissions' => ['services.view', 'services.manage'],
        'feature' => 'module.service_catalog',
        'feature_flag' => 'module.service_catalog',
        'extension' => 'service_catalog',
    ],
    // 2b. Dynamic Forms Studio (Standalone Extension)
    [
        'menu_key' => 'forms',
        'label' => 'Dynamic Forms',
        'icon' => 'ni ni-file-text',
        'route' => 'admin.forms.index',
        'routes' => [
            'admin.forms.index',
            'admin.forms.builder',
            'admin.forms.submissions',
            'admin.forms.report',
        ],
        'roles' => ['SUPER-ADMIN', 'ADMIN'],
        'permissions' => ['forms.view', 'forms.manage'],
        'feature' => 'module.dynamic_forms',
        'feature_flag' => 'module.dynamic_forms',
        'extension' => 'dynamic_forms',
    ],
    // 3. Form Survey Dinamis
    [
        'label' => 'Form Survey Dinamis',
        'icon' => 'ni ni-clipboad-check',
        'roles' => ['SUPER-ADMIN', 'ADMIN'],
        'permissions' => ['surveys.view', 'surveys.manage', 'forms.view', 'forms.manage'],
        'dynamic_forms' => true,
        'feature' => 'module.dynamic_forms',
        'feature_flag' => 'module.dynamic_forms',
        'extension' => 'dynamic_forms',
    ],
    // 3b. Workflow & Approval Studio (Extension: Workflow)
    [
        'menu_key' => 'workflows',
        'label' => 'Workflow Studio',
        'icon' => 'ni ni-network',
        'route' => 'admin.system.workflows.index',
        'roles' => ['SUPER-ADMIN', 'ADMIN', 'MANAGER'],
        'permissions' => ['workflow.view', 'workflow.manage', 'workflow.transition'],
        'feature' => 'module.workflow',
        'feature_flag' => 'module.workflow',
        'extension' => 'workflow',
    ],

    /*
     * |--------------------------------------------------------------------------
     * | 3. FORMAT & TEMPLATE SISTEM
     * |--------------------------------------------------------------------------
     */
    [
        'heading' => 'Format & Template Sistem',
        'color' => 'teal',
    ],
    // 4. Format Pesan WhatsApp
    [
        'label' => 'Format Pesan WhatsApp',
        'icon' => 'ni ni-whatsapp',
        'route' => 'admin.system.whatsapp-templates.index',
        'roles' => ['SUPER-ADMIN', 'ADMIN'],
        'permissions' => ['whatsapp-templates.view', 'whatsapp-templates.manage'],
    ],
    // 5. Format Penomoran Surat (Extension: DocumentNumbering)
    [
        'menu_key' => 'letter_formats',
        'label' => 'Format Penomoran Surat',
        'icon' => 'ni ni-file-text',
        'route' => 'admin.system.letter-formats.index',
        'roles' => ['SUPER-ADMIN', 'ADMIN'],
        'permissions' => ['letter-formats.view', 'letter-formats.manage'],
        'feature' => 'module.document_numbering',
        'feature_flag' => 'module.document_numbering',
        'extension' => 'document_numbering',
    ],
    // 5b. Document Generation Center (Extension: DocumentGeneration)
    [
        'menu_key' => 'documents',
        'label' => 'Document Center',
        'icon' => 'ni ni-file-docs',
        'route' => 'admin.system.documents.index',
        'roles' => ['SUPER-ADMIN', 'ADMIN'],
        'permissions' => ['documents.view', 'documents.manage'],
        'feature' => 'module.document_generation',
        'feature_flag' => 'module.document_generation',
        'extension' => 'document_generation',
    ],
    // 5c. Declarative Report Builder (Extension: Reporting)
    [
        'menu_key' => 'reports',
        'label' => 'Report Builder',
        'icon' => 'ni ni-bar-chart-fill',
        'route' => 'admin.system.reports.index',
        'roles' => ['SUPER-ADMIN', 'ADMIN', 'MANAGER'],
        'permissions' => ['reports.view', 'reports.manage', 'reports.export'],
        'feature' => 'module.reporting',
        'feature_flag' => 'module.reporting',
        'extension' => 'reporting',
    ],

    /*
     * |--------------------------------------------------------------------------
     * | 3b. KAMPANYE & SIARAN (Extension: Campaigns)
     * |--------------------------------------------------------------------------
     */
    [
        'heading' => 'Kampanye & Siaran',
        'color' => 'indigo',
    ],
    [
        'label' => 'Campaigns',
        'icon' => 'ni ni-send-alt',
        'route' => 'admin.extensions.campaigns.index',
        'roles' => ['SUPER-ADMIN', 'ADMIN'],
        'permissions' => ['campaigns.view', 'campaigns.manage'],
        'feature' => 'module.campaigns',
        'feature_flag' => 'module.campaigns',
        'extension' => 'campaigns',
    ],

    /*
     * |--------------------------------------------------------------------------
     * | 4. AKSES & PENGGUNA
     * |--------------------------------------------------------------------------
     */
    [
        'heading' => 'Akses & Pengguna',
        'color' => 'purple',
    ],
    // 6. Management Pengguna
    [
        'label' => 'Management Pengguna',
        'icon' => 'ni ni-users',
        'roles' => ['SUPER-ADMIN', 'ADMIN'],
        'permissions' => ['users.view', 'users.manage'],
        'dynamic_spatie_roles' => true,
    ],
    // 9. IAM CENTER
    [
        'label' => 'IAM CENTER',
        'icon' => 'ni ni-shield-check',
        'route' => 'admin.iam.access.index',
        'roles' => ['SUPER-ADMIN'],
        'permissions' => ['iam.view', 'iam.manage'],
        'children' => [
            [
                'label' => 'Pengaturan Akses Role',
                'icon' => 'ni ni-dot',
                'route' => 'admin.iam.access.index',
            ],
            [
                'label' => 'Akses Pengguna & Override',
                'icon' => 'ni ni-dot',
                'route' => 'admin.iam.overrides.index',
            ],
            [
                'label' => 'Katalog Izin (Permissions)',
                'icon' => 'ni ni-dot',
                'route' => 'admin.iam.permissions.index',
            ],
            [
                'label' => 'Access Simulator',
                'icon' => 'ni ni-dot',
                'route' => 'admin.iam.simulator.index',
            ],
            [
                'label' => 'Feature Flags',
                'icon' => 'ni ni-dot',
                'route' => 'admin.iam.feature-flags.index',
            ],
            [
                'label' => 'Audit Log IAM',
                'icon' => 'ni ni-dot',
                'route' => 'admin.iam.audit-logs.index',
            ],
            [
                'label' => 'Pengaturan Keamanan IAM',
                'icon' => 'ni ni-dot',
                'route' => 'admin.iam.settings.index',
            ],
            [
                'menu_key' => 'organization_units',
                'label' => 'Organization Units',
                'icon' => 'ni ni-dot',
                'route' => 'admin.system.organization-units.index',
                'permissions' => ['organization_scope.view', 'organization_scope.manage'],
                'feature' => 'module.organization_scope',
                'feature_flag' => 'module.organization_scope',
                'extension' => 'organization_scope',
            ],
            [
                'label' => 'Cakupan Data (Scopes)',
                'icon' => 'ni ni-dot',
                'route' => 'admin.iam.scopes.index',
                'permissions' => ['iam.scopes.view', 'iam.scopes.manage', 'iam.view', 'iam.manage'],
                'feature' => 'module.organization_scope',
                'feature_flag' => 'module.organization_scope',
                'extension' => 'organization_scope',
            ],
        ],
    ],

    /*
     * |--------------------------------------------------------------------------
     * | 6. PUSAT SISTEM & INFRASTRUKTUR (System Architecture)
     * |--------------------------------------------------------------------------
     */
    [
        'heading' => 'Pusat Sistem & Infrastruktur',
        'color' => 'cyan',
    ],
    // 10. System Center
    [
        'label' => 'System Center',
        'icon' => 'ni ni-setting',
        'route' => 'admin.system.overview',
        'roles' => ['SUPER-ADMIN'],
        'permissions' => ['menu.system_center'],
        'children' => [
            [
                'label' => 'System Overview',
                'icon' => 'ni ni-dashboard',
                'route' => 'admin.system.overview',
                'desc' => 'Dashboard Status Sistem',
                'desc_color' => 'primary',
            ],
            [
                'label' => 'Queue Monitor',
                'icon' => 'ni ni-layers',
                'route' => 'admin.system.queue.index',
                'desc' => 'Monitor Antrean',
                'desc_color' => 'info',
            ],
            [
                'label' => 'Scheduler Monitor',
                'icon' => 'ni ni-clock',
                'route' => 'admin.system.scheduler.index',
                'desc' => 'Monitor Jadwal',
                'desc_color' => 'warning',
            ],
            [
                'label' => 'Notification Center',
                'icon' => 'ni ni-bell',
                'route' => 'admin.system.notifications.index',
                'desc' => 'Pusat Pesan',
                'desc_color' => 'success',
            ],
            [
                'label' => 'Database Monitor',
                'icon' => 'ni ni-db',
                'route' => 'admin.system.database.index',
                'desc' => 'Monitor Basis Data',
                'desc_color' => 'warning',
            ],
            [
                'label' => 'Backup Center',
                'icon' => 'ni ni-hard-drive',
                'route' => 'admin.system.backup.index',
                'desc' => 'Manajemen Backup',
                'desc_color' => 'primary',
            ],
            [
                'label' => 'Storage Center',
                'icon' => 'ni ni-server',
                'route' => 'admin.system.storage.index',
                'desc' => 'Manajemen Penyimpanan',
                'desc_color' => 'primary',
            ],
            [
                'label' => 'Visitor & Devices',
                'icon' => 'ni ni-monitor',
                'route' => 'admin.system.visitor-device.index',
                'desc' => 'Trafik & Sesi Aktif',
                'desc_color' => 'success',
                'feature' => 'module.visitor_analytics',
                'feature_flag' => 'module.visitor_analytics',
                'extension' => 'visitor_analytics',
            ],
            [
                'label' => 'Access Key Management',
                'icon' => 'ni ni-lock-alt',
                'route' => 'admin.system.access-keys.index',
                'desc' => 'Manajemen Kunci Akses API',
                'desc_color' => 'warning',
                'feature' => 'module.api_access_keys',
                'feature_flag' => 'module.api_access_keys',
                'extension' => 'api_access_keys',
            ],
            [
                'menu_key' => 'short_urls',
                'label' => 'Short URLs',
                'icon' => 'ni ni-link-alt',
                'route' => 'admin.system.short-urls.index',
                'desc' => 'Tautan Pendek & Statistik Klik',
                'desc_color' => 'info',
                'permissions' => ['short_urls.view', 'short_urls.manage'],
                'feature' => 'module.short_urls',
                'feature_flag' => 'module.short_urls',
                'extension' => 'short_urls',
            ],
            [
                'menu_key' => 'announcements',
                'label' => 'Announcement Center',
                'icon' => 'ni ni-bell-fill',
                'route' => 'admin.system.announcements.index',
                'desc' => 'Pengumuman In-App Terjadwal',
                'desc_color' => 'warning',
                'permissions' => ['announcements.view', 'announcements.manage', 'menu.web_settings'],
            ],
            [
                'menu_key' => 'webhooks',
                'label' => 'Webhooks Hub',
                'icon' => 'ni ni-share-alt',
                'route' => 'admin.system.webhooks.index',
                'desc' => 'Integrasi Event HMAC & Delivery Log',
                'desc_color' => 'primary',
                'permissions' => ['webhooks.view', 'webhooks.manage'],
                'feature' => 'module.webhooks',
                'feature_flag' => 'module.webhooks',
                'extension' => 'webhooks',
            ],
            [
                'menu_key' => 'sso_oidc',
                'label' => 'Enterprise SSO (OIDC)',
                'icon' => 'ni ni-shield-star',
                'route' => 'admin.system.sso-oidc.index',
                'desc' => 'Identity Provider OIDC & PKCE',
                'desc_color' => 'indigo',
                'permissions' => ['sso_oidc.manage'],
                'feature' => 'module.sso_oidc',
                'feature_flag' => 'module.sso_oidc',
                'extension' => 'sso_oidc',
            ],
            [
                'menu_key' => 'ai_assistant',
                'label' => 'AI Copilot (Read-Only)',
                'icon' => 'ni ni-spark',
                'route' => 'admin.system.ai-assistant.index',
                'desc' => 'Diagnostik Audit, Form Draft & Docs',
                'desc_color' => 'purple',
                'permissions' => ['ai.assistant.use'],
                'feature' => 'module.ai_assistant',
                'feature_flag' => 'module.ai_assistant',
                'extension' => 'ai_assistant',
            ],
        ],
    ],
    // 10b. Security Center (Dedicated Top-Level Group)
    [
        'label' => 'Security Center',
        'icon' => 'ni ni-shield-check',
        'roles' => ['SUPER-ADMIN'],
        'permissions' => ['menu.security_center', 'menu.system_center'],
        'children' => [
            [
                'label' => 'Pusat Audit Trail Sistem',
                'icon' => 'ni ni-shield-star',
                'route' => 'admin.system.audit.index',
                'desc' => 'Pusat Rekam Jejak Terpadu',
                'desc_color' => 'success',
            ],
            [
                'label' => 'Security Center & Threat Defense',
                'icon' => 'ni ni-shield',
                'route' => 'admin.system.security.index',
                'desc' => 'Pertahanan Ancaman & Firewall',
                'desc_color' => 'purple',
            ],
        ],
    ],
    // 11. Cloud Storage Center
    [
        'label' => 'Cloud Storage Center',
        'icon' => 'ni ni-cloud',
        'roles' => ['SUPER-ADMIN'],
        'permissions' => ['menu.cloud_storage_center'],
        'children' => [
            [
                'label' => 'Dashboard',
                'icon' => 'ni ni-dashboard',
                'route' => 'admin.system.storage.dashboard',
            ],
            [
                'label' => 'Providers',
                'icon' => 'ni ni-server',
                'route' => 'admin.system.storage.providers.index',
            ],
            [
                'label' => 'Upload Queue',
                'icon' => 'ni ni-layers',
                'route' => 'admin.system.storage.queue.index',
            ],
            [
                'label' => 'Cloud Browser',
                'icon' => 'ni ni-folder',
                'route' => 'admin.system.storage.browser.index',
            ],
        ],
    ],
    // 12. Pengaturan Web
    [
        'label' => 'Pengaturan Web',
        'icon' => 'ni ni-setting-alt',
        'route' => 'admin.settings.index',
        'roles' => ['SUPER-ADMIN'],
        'permissions' => ['menu.web_settings'],
    ],

    /*
     * |--------------------------------------------------------------------------
     * | 7. AKUN & PENGATURAN PRIBADI
     * |--------------------------------------------------------------------------
     */
    [
        'heading' => 'Akun & Preferensi',
        'color' => 'slate',
    ],
    // 13. Notifikasi
    [
        'label' => 'Notifikasi',
        'icon' => 'ni ni-bell',
        'route' => 'admin.notifications.index',
        'roles' => ['SUPER-ADMIN', 'ADMIN', 'MANAGER', 'USER'],
        'permissions' => ['notifications.view'],
    ],
    // 13b. Preferensi Notifikasi
    [
        'label' => 'Preferensi Notifikasi',
        'icon' => 'ni ni-bell-off',
        'route' => 'admin.account.notification-preferences',
        'roles' => ['SUPER-ADMIN', 'ADMIN', 'MANAGER', 'USER'],
    ],
    // 11. Profile Saya
    [
        'label' => 'Profile Saya',
        'icon' => 'ni ni-user-circle',
        'route' => 'admin.profile.show',
        'roles' => ['SUPER-ADMIN', 'ADMIN', 'MANAGER', 'USER'],
    ],
    // 11b. Aktivitas Saya
    [
        'label' => 'Aktivitas Saya',
        'icon' => 'ni ni-history',
        'route' => 'admin.account.my-activity',
        'roles' => ['SUPER-ADMIN', 'ADMIN', 'MANAGER', 'USER'],
    ],
    // 11c. Pengajuan Akses Saya
    [
        'label' => 'Pengajuan Akses Saya',
        'icon' => 'ni ni-shield-check',
        'route' => 'admin.account.access-requests',
        'roles' => ['SUPER-ADMIN', 'ADMIN', 'MANAGER', 'USER'],
    ],
    // 12. Pengaturan TTD (Kondisional: SUPER-ADMIN & role yang diizinkan; Extension: DigitalSignature)
    [
        'menu_key' => 'signature_settings',
        'label' => 'Pengaturan TTD',
        'icon' => 'ni ni-pen2',
        'route' => 'admin.signature.settings',
        'roles' => ['SUPER-ADMIN', 'ADMIN'],
        'permissions' => ['signature.manage'],
        'check_ttd_allowed' => true,
        'feature' => 'module.digital_signature',
        'feature_flag' => 'module.digital_signature',
        'extension' => 'digital_signature',
    ],
];
