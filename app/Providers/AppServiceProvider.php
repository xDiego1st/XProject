<?php

namespace App\Providers;

use App\Extensions\DynamicForms\Models\FormSubmission;
use App\Listeners\Security\LogFailedLogin;
use App\Listeners\Security\LogLogout;
use App\Listeners\Security\LogSuccessfulLogin;
use App\Models\DinamisForm\FormAnswer;
use App\Models\ScheduledTaskLog;
use App\Models\User;
use App\Observers\FormAnswerObserver;
use App\Observers\MediaObserver;
use App\Platform\TaskQueue\Listeners\SchedulerTaskQueueListener;
use App\Services\StatusRegistry;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Events\ScheduledTaskFailed;
use Illuminate\Console\Events\ScheduledTaskFinished;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobQueueing;
use Illuminate\Queue\Events\JobTimedOut;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Laravel\Telescope\TelescopeApplicationServiceProvider;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(StatusRegistry::class);

        if (class_exists(TelescopeApplicationServiceProvider::class)) {
            $this->app->register(TelescopeServiceProvider::class);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Prevent POSIX utime failure on multi-user view cache (e.g. CLI vs web server user)
        set_error_handler(function ($severity, $message, $file = null, $line = null) {
            if (str_contains($message, 'touch(): Utime failed') || (str_contains((string) $file, 'BladeCompiler.php') && str_contains($message, 'touch()'))) {
                return true;
            }

            return false;
        }, E_WARNING | E_USER_WARNING);

        RateLimiter::for('api', function (HttpRequest $request) {
            if (app()->runningInConsole() || app()->environment('local')) {
                return Limit::none();
            }

            return Limit::perMinute(120)->by(
                optional($request->user())->id ?: $request->ip()
            );
        });

        FormAnswer::observe(FormAnswerObserver::class);
        FormAnswer::observe(MediaObserver::class);
        User::observe(MediaObserver::class);
        if (class_exists(FormSubmission::class)) {
            FormSubmission::observe(MediaObserver::class);
        }

        Role::creating(function ($role) {
            if (empty($role->level)) {
                $role->level = match (strtoupper($role->name ?? '')) {
                    'SUPER-ADMIN' => config('platform.role_scale.SUPER-ADMIN', 100),
                    'ADMINISTRATOR', 'ADMIN' => config('platform.role_scale.ADMIN', 80),
                    'MANAGER' => config('platform.role_scale.MANAGER', 50),
                    default => config('platform.role_scale.USER', 10),
                };
            }
        });

        // Configure Trusted Proxies from cached config (zero env() calls outside config/).
        $rawProxies = config('security.trusted_proxies');
        if (is_string($rawProxies) && trim($rawProxies) !== '') {
            $trimmedProxies = trim($rawProxies);
            TrustProxies::at(
                $trimmedProxies === '*'
                    ? '*'
                    : array_values(array_filter(array_map('trim', explode(',', $trimmedProxies))))
            );
        }

        // Jangan pakai request() di sini. Cukup cek env/konfigurasi.
        if (config('app.env') === 'production' || str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        View::composer('*', function ($view) {
            $currentRoute = Request::route() ? Request::route()->getName() : null;
            $view->with('currentRoute', $currentRoute);
        });

        // Record Scheduled Tasks
        Event::listen(ScheduledTaskFinished::class, function ($event) {
            if (! Schema::hasTable('scheduled_task_logs')) {
                return;
            }

            $cmd = $event->task->command ?: $event->task->name ?: 'closure';
            ScheduledTaskLog::create([
                'command' => $cmd,
                'status' => $event->task->exitCode === 0 ? 'completed' : 'failed',
                'duration' => $event->runtime,
                'exit_code' => $event->task->exitCode,
                'output' => null,
                'finished_at' => now(),
            ]);
        });

        Event::listen(ScheduledTaskFailed::class, function ($event) {
            if (! Schema::hasTable('scheduled_task_logs')) {
                return;
            }

            $cmd = $event->task->command ?: $event->task->name ?: 'closure';
            ScheduledTaskLog::create([
                'command' => $cmd,
                'status' => 'failed',
                'duration' => 0,
                'exit_code' => 1,
                'output' => $event->exception ? $event->exception->getMessage() : null,
                'finished_at' => now(),
            ]);
        });

        if (! Event::hasListeners(Registered::class)) {
            Event::listen(Registered::class, SendEmailVerificationNotification::class);
        }

        Event::listen(Login::class, LogSuccessfulLogin::class);
        Event::listen(Failed::class, LogFailedLogin::class);
        Event::listen(Logout::class, LogLogout::class);

        Event::listen(JobQueueing::class, [SchedulerTaskQueueListener::class, 'handleJobQueueing']);
        Event::listen(JobTimedOut::class, [SchedulerTaskQueueListener::class, 'handleJobTimedOut']);
        Event::listen(JobFailed::class, [SchedulerTaskQueueListener::class, 'handleJobFailed']);
    }
}
