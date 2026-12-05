<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Laravel\Telescope\IncomingEntry;
use Laravel\Telescope\Telescope;
use Laravel\Telescope\TelescopeApplicationServiceProvider;

class TelescopeServiceProvider extends TelescopeApplicationServiceProvider
{
    /**
     * Sensitive request parameters that must always be redacted by Telescope (FR-SYS-009).
     *
     * @var array<int, string>
     */
    public const HIDDEN_PARAMETERS = [
        '_token',
        'password',
        'password_confirmation',
        'current_password',
        'new_password',
        'token',
        'secret',
        'otp',
        'recovery_codes',
        'api_key',
        'client_secret',
    ];

    /**
     * Sensitive request headers that must always be redacted by Telescope (FR-SYS-009).
     *
     * @var array<int, string>
     */
    public const HIDDEN_HEADERS = [
        'authorization',
        'cookie',
        'x-csrf-token',
        'x-xsrf-token',
        'x-api-key',
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->hideSensitiveRequestDetails();

        $isLocal = $this->app->environment('local');

        Telescope::filter(function (IncomingEntry $entry) use ($isLocal) {
            return $isLocal ||
                $entry->isReportableException() ||
                $entry->isFailedRequest() ||
                $entry->isFailedJob() ||
                $entry->isScheduledTask() ||
                $entry->hasMonitoredTag();
        });
    }

    /**
     * Prevent sensitive request details from being logged by Telescope across all environments.
     */
    protected function hideSensitiveRequestDetails(): void
    {
        Telescope::hideRequestParameters(self::HIDDEN_PARAMETERS);

        Telescope::hideRequestHeaders(self::HIDDEN_HEADERS);
    }

    /**
     * Register the Telescope gate.
     *
     * Determines who can access Telescope in non-local environments (FR-SYS-009).
     */
    protected function gate(): void
    {
        Gate::define('viewTelescope', function (User $user): bool {
            return $user->hasRole('SUPER-ADMIN')
                || $user->can('system.diagnostics.telescope');
        });
    }
}
