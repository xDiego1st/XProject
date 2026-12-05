<?php

use Illuminate\Support\Str;
use Spatie\Backup\Notifications\Notifiable;
use Spatie\Backup\Notifications\Notifications\BackupHasFailedNotification;
use Spatie\Backup\Notifications\Notifications\BackupWasSuccessfulNotification;
use Spatie\Backup\Notifications\Notifications\CleanupHasFailedNotification;
use Spatie\Backup\Notifications\Notifications\CleanupWasSuccessfulNotification;
use Spatie\Backup\Notifications\Notifications\HealthyBackupWasFoundNotification;
use Spatie\Backup\Notifications\Notifications\UnhealthyBackupWasFoundNotification;
use Spatie\Backup\Tasks\Cleanup\Strategies\DefaultStrategy;
use Spatie\Backup\Tasks\Monitor\HealthChecks\MaximumAgeInDays;
use Spatie\Backup\Tasks\Monitor\HealthChecks\MaximumStorageInMegabytes;
use Spatie\DbDumper\Compressors\GzipCompressor;

$backupDisk = env('BACKUP_DISK', env('PLATFORM_PRIVATE_DISK', 'private'));
$archivePassword = env('BACKUP_ARCHIVE_PASSWORD');
$appBackupName = Str::slug((string) env('APP_NAME', 'ProjectStarter')) ?: 'projectstarter';

return [
    'backup' => [
        /*
         * Neutral application identifier used as the archive folder name.
         */
        'name' => $appBackupName,

        'source' => [
            'files' => [
                /*
                 * Directories included in full/media backups.
                 */
                'include' => [
                    storage_path('app/public'),
                    storage_path('app/private'),
                ],

                /*
                 * Directories excluded from file backups to avoid recursion and temp bloat.
                 */
                'exclude' => [
                    storage_path('app/backup-temp'),
                    storage_path('app/backups'),
                    storage_path('app/'.$appBackupName),
                    storage_path('app/private/backups'),
                    storage_path('app/private/'.$appBackupName),
                ],

                'follow_links' => false,
                'ignore_unreadable_directories' => true,
                'relative_path' => storage_path('app'),
            ],

            /*
             * Active database connections to dump.
             */
            'databases' => [
                env('DB_CONNECTION', 'pgsql'),
            ],
        ],

        'database_dump_compressor' => GzipCompressor::class,
        'database_dump_file_timestamp_format' => 'Y-m-d-H-i-s',
        'database_dump_filename_base' => 'database',
        'database_dump_file_extension' => '',

        'destination' => [
            'compression_method' => ZipArchive::CM_DEFAULT,
            'compression_level' => 9,
            'filename_prefix' => '',

            /*
             * Private destination disks (never public).
             */
            'disks' => [
                $backupDisk,
            ],

            'continue_on_failure' => false,
        ],

        'temporary_directory' => storage_path('app/backup-temp'),

        /*
         * Archive encryption: AES-256 (ZipArchive::EM_AES_256 via Spatie Encryption::Aes256 'aes256')
         * when BACKUP_ARCHIVE_PASSWORD is configured, or null when unset.
         */
        'password' => $archivePassword ?: null,
        'encryption' => $archivePassword ? 'aes256' : null,

        /*
         * Verify archive integrity immediately after ZIP creation.
         */
        'verify_backup' => true,

        'tries' => 1,
        'retry_delay' => 0,
    ],

    'notifications' => [
        'notifications' => [
            BackupHasFailedNotification::class => array_values(array_filter([
                filled(env('BACKUP_NOTIFICATION_EMAIL')) ? 'mail' : null,
            ])),
            UnhealthyBackupWasFoundNotification::class => array_values(array_filter([
                filled(env('BACKUP_NOTIFICATION_EMAIL')) ? 'mail' : null,
            ])),
            CleanupHasFailedNotification::class => [],
            BackupWasSuccessfulNotification::class => [],
            HealthyBackupWasFoundNotification::class => [],
            CleanupWasSuccessfulNotification::class => [],
        ],
        'notifiable' => Notifiable::class,
        'mail' => [
            'to' => env('BACKUP_NOTIFICATION_EMAIL') ?: 'admin@example.com',
            'from' => [
                'address' => env('MAIL_FROM_ADDRESS') ?: 'noreply@example.com',
                'name' => env('MAIL_FROM_NAME') ?: env('APP_NAME', 'ProjectStarter'),
            ],
        ],
        'slack' => [
            'webhook_url' => '',
            'channel' => null,
            'username' => null,
            'icon' => null,
        ],
        'discord' => [
            'webhook_url' => '',
            'username' => '',
            'avatar_url' => '',
        ],
        'webhook' => [
            'url' => '',
        ],
    ],

    'log_channel' => null,

    'monitor_backups' => [
        [
            'name' => $appBackupName,
            'disks' => [$backupDisk],
            'health_checks' => [
                MaximumAgeInDays::class => 1,
                MaximumStorageInMegabytes::class => 5000,
            ],
        ],
    ],

    'cleanup' => [
        'strategy' => DefaultStrategy::class,
        'default_strategy' => [
            'keep_all_backups_for_days' => 7,
            'keep_daily_backups_for_days' => 16,
            'keep_weekly_backups_for_weeks' => 8,
            'keep_monthly_backups_for_months' => 4,
            'keep_yearly_backups_for_years' => 2,
            'delete_oldest_backups_when_using_more_megabytes_than' => 5000,
        ],
        'tries' => 1,
        'retry_delay' => 0,
    ],
];
