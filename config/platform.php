<?php

use App\Extensions\AiAssistant\AiAssistantExtension;
use App\Extensions\ApiAccessKeys\ApiAccessKeysExtension;
use App\Extensions\Campaigns\CampaignsExtension;
use App\Extensions\DigitalSignature\DigitalSignatureExtension;
use App\Extensions\DocumentGeneration\DocumentGenerationExtension;
use App\Extensions\DocumentNumbering\DocumentNumberingExtension;
use App\Extensions\DynamicForms\DynamicFormsExtension;
use App\Extensions\ImportExport\ImportExportExtension;
use App\Extensions\OrganizationScope\OrganizationScopeExtension;
use App\Extensions\Reporting\ReportingExtension;
use App\Extensions\ServiceCatalog\ServiceCatalogExtension;
use App\Extensions\SsoOidc\SsoOidcExtension;
use App\Extensions\VisitorAndShortUrl\ShortUrlExtension;
use App\Extensions\VisitorAndShortUrl\VisitorAnalyticsExtension;
use App\Extensions\Webhooks\WebhooksExtension;
use App\Extensions\Workflow\WorkflowExtension;

return [
    'name' => env('APP_NAME', 'ProjectStarter'),
    'slug' => env('PLATFORM_APP_SLUG', 'projectstarter'),
    'tagline' => env('APP_TAGLINE', 'Enterprise Application Platform Foundation'),
    'home_redirect' => env('PLATFORM_HOME_REDIRECT', '/dashboard'),

    'auth' => [
        'registration_enabled' => (bool) env('AUTH_REGISTRATION_ENABLED', false),
        'email_verification_required' => (bool) env('AUTH_EMAIL_VERIFICATION_REQUIRED', false),
        'otp_channels' => ['email', 'whatsapp'],
        'otp_ttl_minutes' => (int) env('AUTH_OTP_TTL_MINUTES', 10),
        'otp_max_attempts' => (int) env('AUTH_OTP_MAX_ATTEMPTS', 5),
        'last_seen_throttle_seconds' => 300,
    ],

    'role_scale' => [
        'SUPER-ADMIN' => 100,
        'ADMIN' => 80,
        'MANAGER' => 50,
        'USER' => 10,
    ],

    'audit' => [
        'retention_days' => (int) env('AUDIT_RETENTION_DAYS', 180),
        'hmac_secret' => env('AUDIT_HMAC_SECRET', env('APP_KEY')),
        'queue' => env('AUDIT_QUEUE', 'audit'),
    ],

    'storage' => [
        'private_disk' => env('PLATFORM_PRIVATE_DISK', 'private'),
        'public_disk' => env('PLATFORM_PUBLIC_DISK', 'public'),
        'signed_url_ttl_minutes' => (int) env('PLATFORM_SIGNED_URL_TTL', 15),
    ],

    'notifications' => [
        'whatsapp_driver' => 'waku', // DEC-09
        'queue' => env('NOTIFICATION_QUEUE', 'notifications'),
    ],

    'backup' => [
        'archive_password' => env('BACKUP_ARCHIVE_PASSWORD'),
        'restore_cli_only' => true, // DEC-11
    ],

    // Layer 1 of 2-Tier Extension Control (DEC-05, DEC-14): ALL enabled => true by default
    'extensions' => [
        'dynamic_forms' => [
            'enabled' => (bool) env('EXT_DYNAMIC_FORMS_ENABLED', true),
            'class' => DynamicFormsExtension::class,
        ],
        'service_catalog' => [
            'enabled' => (bool) env('EXT_SERVICE_CATALOG_ENABLED', true),
            'class' => ServiceCatalogExtension::class,
        ],
        'import_export' => [
            'enabled' => (bool) env('EXT_IMPORT_EXPORT_ENABLED', true),
            'class' => ImportExportExtension::class,
        ],
        'campaigns' => [
            'enabled' => (bool) env('EXT_CAMPAIGNS_ENABLED', true),
            'class' => CampaignsExtension::class,
        ],
        'organization_scope' => [
            'enabled' => (bool) env('EXT_ORGANIZATION_SCOPE_ENABLED', true),
            'class' => OrganizationScopeExtension::class,
        ],
        'document_numbering' => [
            'enabled' => (bool) env('EXT_DOCUMENT_NUMBERING_ENABLED', true),
            'class' => DocumentNumberingExtension::class,
        ],
        'digital_signature' => [
            'enabled' => (bool) env('EXT_DIGITAL_SIGNATURE_ENABLED', true),
            'class' => DigitalSignatureExtension::class,
        ],
        'api_access_keys' => [
            'enabled' => (bool) env('EXT_API_ACCESS_KEYS_ENABLED', true),
            'class' => ApiAccessKeysExtension::class,
        ],
        'visitor_analytics' => [
            'enabled' => (bool) env('EXT_VISITOR_ANALYTICS_ENABLED', true),
            'class' => VisitorAnalyticsExtension::class,
        ],
        'short_urls' => [
            'enabled' => (bool) env('EXT_SHORT_URLS_ENABLED', true),
            'class' => ShortUrlExtension::class,
        ],
        'workflow' => [
            'enabled' => (bool) env('EXT_WORKFLOW_ENABLED', true),
            'class' => WorkflowExtension::class,
        ],
        'webhooks' => [
            'enabled' => (bool) env('EXT_WEBHOOKS_ENABLED', true),
            'class' => WebhooksExtension::class,
        ],
        'document_generation' => [
            'enabled' => (bool) env('EXT_DOCUMENT_GENERATION_ENABLED', true),
            'class' => DocumentGenerationExtension::class,
        ],
        'reporting' => [
            'enabled' => (bool) env('EXT_REPORTING_ENABLED', true),
            'class' => ReportingExtension::class,
        ],
        // DEC-12: Strictly opt-in Enterprise SSO / OIDC (false by default)
        'sso_oidc' => [
            'enabled' => (bool) env('EXT_SSO_OIDC_ENABLED', false),
            'class' => SsoOidcExtension::class,
        ],
        // DEC-13: Strictly opt-in Read-Only AI Assistant & Copilot (false by default)
        'ai_assistant' => [
            'enabled' => (bool) env('EXT_AI_ASSISTANT_ENABLED', false),
            'class' => AiAssistantExtension::class,
        ],
    ],
];
