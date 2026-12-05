<?php

declare(strict_types=1);

namespace Tests\Feature\Platform;

use App\Livewire\Page\Login\Dashboard;
use App\Livewire\Platform\Audit\MyActivityLog;
use App\Livewire\Platform\Audit\UnifiedAuditExplorer;
use App\Livewire\Platform\System\QueueMonitor;
use App\Livewire\Platform\System\SystemManagementCenter;
use App\Livewire\System\DatabaseMonitor;
use App\Models\Notification;
use App\Models\User;
use App\Services\DashboardService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Dotenv\Dotenv;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Livewire\Livewire;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Tests\TestCase;

class Phase8StabilizationAndCliTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->superAdmin = User::factory()->create([
            'name' => 'Phase8 Admin',
            'status_account' => true,
        ]);
        $this->superAdmin->syncRoles(['SUPER-ADMIN']);
    }

    public function test_progressive_shimmer_shell_mounts_stay_within_five_query_budget(): void
    {
        $this->actingAs($this->superAdmin);

        $shellComponents = [
            Dashboard::class,
            UnifiedAuditExplorer::class,
            MyActivityLog::class,
            QueueMonitor::class,
            DatabaseMonitor::class,
            SystemManagementCenter::class,
        ];

        foreach ($shellComponents as $componentClass) {
            $queries = [];
            DB::flushQueryLog();
            DB::enableQueryLog();

            try {
                $testable = Livewire::test($componentClass, ['forceDeferInTests' => true]);
                $testable->assertOk();
                $queries = DB::getQueryLog();
            } finally {
                DB::disableQueryLog();
            }

            $this->assertLessThanOrEqual(
                5,
                count($queries),
                sprintf(
                    'Initial shell mount for [%s] executed %d queries (budget <= 5): %s',
                    $componentClass,
                    count($queries),
                    json_encode(array_column($queries, 'query'))
                )
            );
        }
    }

    public function test_core_admin_routes_render_with_prevent_lazy_loading_enabled(): void
    {
        $this->actingAs($this->superAdmin);

        $coreRoutes = [
            'admin.dashboard' => route('admin.dashboard'),
            'admin.users.index' => route('admin.users.index', ['role' => 'all']),
            'admin.iam.access.index' => route('admin.iam.access.index'),
            'admin.system.overview' => route('admin.system.overview'),
            'admin.system.queue.index' => route('admin.system.queue.index'),
            'admin.system.database.index' => route('admin.system.database.index'),
            'admin.system.backup.index' => route('admin.system.backup.index'),
            'admin.system.security.index' => route('admin.system.security.index'),
            'admin.system.audit.index' => route('admin.system.audit.index'),
            'admin.account.my-activity' => route('admin.account.my-activity'),
            'admin.settings.index' => route('admin.settings.index'),
            'admin.forms.index' => route('admin.forms.index'),
        ];

        $previouslyPrevented = Model::preventsLazyLoading();
        Model::preventLazyLoading(true);

        try {
            foreach ($coreRoutes as $name => $url) {
                $response = $this->get($url);
                $this->assertTrue(
                    $response->isOk(),
                    "Route [{$name}] at [{$url}] failed with status {$response->status()} under Model::preventLazyLoading(true)."
                );
            }
        } finally {
            Model::preventLazyLoading($previouslyPrevented);
        }
    }

    public function test_platform_init_dry_run_exits_zero_and_does_not_modify_env_file(): void
    {
        $tempEnv = sys_get_temp_dir().'/xproject_init_dry_'.uniqid('', true).'.env';
        $originalContent = "APP_NAME=\"Original App\"\nDB_PASSWORD=keep_existing_secret\nEXT_CAMPAIGNS_ENABLED=true\n";
        file_put_contents($tempEnv, $originalContent);

        try {
            $this->artisan('platform:init', [
                '--name' => 'Acme Portal',
                '--slug' => 'acme-portal',
                '--extensions' => 'dynamic_forms,workflow',
                '--env-path' => $tempEnv,
                '--dry-run' => true,
            ])
                ->expectsOutputToContain('Dry-run complete: zero files were written or modified.')
                ->assertExitCode(0);

            $this->assertSame($originalContent, file_get_contents($tempEnv));
        } finally {
            @unlink($tempEnv);
        }
    }

    public function test_platform_init_updates_identity_and_extensions_without_touching_db_passwords(): void
    {
        $tempEnv = sys_get_temp_dir().'/xproject_init_apply_'.uniqid('', true).'.env';
        $initialContent = implode("\n", [
            'APP_NAME="ProjectStarter"',
            'PLATFORM_APP_SLUG=projectstarter',
            'APP_TAGLINE="Initial Tagline"',
            'APP_URL=http://localhost:8000',
            'DB_USERNAME=postgres',
            'DB_PASSWORD=do_not_touch_this_password',
            'EXT_DYNAMIC_FORMS_ENABLED=true',
            'EXT_WORKFLOW_ENABLED=true',
            'EXT_CAMPAIGNS_ENABLED=true',
            '',
        ]);
        file_put_contents($tempEnv, $initialContent);

        try {
            $this->artisan('platform:init', [
                '--name' => 'Acme Portal',
                '--slug' => 'acme-portal',
                '--tagline' => 'Acme Enterprise Portal',
                '--url' => 'https://acme.test',
                '--extensions' => 'dynamic_forms,workflow',
                '--env-path' => $tempEnv,
                '--force' => true,
            ])->assertExitCode(0);

            $updated = (string) file_get_contents($tempEnv);

            $this->assertStringContainsString('APP_NAME="Acme Portal"', $updated);
            $this->assertStringContainsString('PLATFORM_APP_SLUG=acme-portal', $updated);
            $this->assertStringContainsString('APP_TAGLINE="Acme Enterprise Portal"', $updated);
            $this->assertStringContainsString('APP_URL=https://acme.test', $updated);
            $this->assertStringContainsString('DB_PASSWORD=do_not_touch_this_password', $updated);

            $this->assertStringContainsString('EXT_DYNAMIC_FORMS_ENABLED=true', $updated);
            $this->assertStringContainsString('EXT_WORKFLOW_ENABLED=true', $updated);
            $this->assertStringContainsString('EXT_SERVICE_CATALOG_ENABLED=false', $updated);
            $this->assertStringContainsString('EXT_IMPORT_EXPORT_ENABLED=false', $updated);
            $this->assertStringContainsString('EXT_CAMPAIGNS_ENABLED=false', $updated);
            $this->assertStringContainsString('EXT_ORGANIZATION_SCOPE_ENABLED=false', $updated);
            $this->assertStringContainsString('EXT_DOCUMENT_NUMBERING_ENABLED=false', $updated);
            $this->assertStringContainsString('EXT_DIGITAL_SIGNATURE_ENABLED=false', $updated);
            $this->assertStringContainsString('EXT_API_ACCESS_KEYS_ENABLED=false', $updated);
            $this->assertStringContainsString('EXT_VISITOR_ANALYTICS_ENABLED=false', $updated);
            $this->assertStringContainsString('EXT_SHORT_URLS_ENABLED=false', $updated);
        } finally {
            @unlink($tempEnv);
        }
    }

    public function test_platform_init_rejects_unknown_extension_keys(): void
    {
        $tempEnv = sys_get_temp_dir().'/xproject_init_invalid_'.uniqid('', true).'.env';
        file_put_contents($tempEnv, "APP_NAME=\"Demo\"\n");

        try {
            $this->artisan('platform:init', [
                '--name' => 'Demo App',
                '--slug' => 'demo-app',
                '--extensions' => 'dynamic_forms,nonexistent_module',
                '--env-path' => $tempEnv,
                '--force' => true,
            ])->assertExitCode(1);
        } finally {
            @unlink($tempEnv);
        }
    }

    public function test_provisioning_scripts_pass_syntax_checks_and_dry_run_creates_nothing(): void
    {
        $dryRunTarget = '/tmp/xproject_cli_dry_run';
        if (is_dir($dryRunTarget)) {
            @rmdir($dryRunTarget);
        }

        $bashCheck = Process::path(base_path())->run([
            'bash',
            '-n',
            'scripts/create-project.sh',
            'scripts/lib/validation.sh',
            'scripts/lib/github.sh',
            'scripts/lib/project-identity.sh',
            'scripts/lib/dependencies.sh',
            'scripts/lib/git.sh',
        ]);
        $this->assertTrue($bashCheck->successful(), 'bash -n failed: '.$bashCheck->errorOutput());

        $pycacheDir = sys_get_temp_dir().'/xproject_pycache_'.uniqid('', true);
        $pyCheck = Process::path(base_path())
            ->env(['PYTHONPYCACHEPREFIX' => $pycacheDir])
            ->run(['python3', '-m', 'py_compile', 'scripts/lib/identity_replacer.py']);
        $this->assertTrue($pyCheck->successful(), 'py_compile failed: '.$pyCheck->errorOutput());

        $dryRun = Process::path(base_path())->run([
            './scripts/create-project.sh',
            '--dry-run',
            '--name=Demo App',
            '--target='.$dryRunTarget,
        ]);
        $this->assertTrue($dryRun->successful(), 'create-project.sh --dry-run failed: '.$dryRun->errorOutput().$dryRun->output());
        $this->assertDirectoryDoesNotExist($dryRunTarget);
        $this->assertStringContainsString('DRY RUN COMPLETE', $dryRun->output());
    }

    public function test_dual_theme_five_quad_ancestor_selectors_and_clean_theme_keys(): void
    {
        $cssFiles = [
            resource_path('css/app.css'),
            resource_path('css/components/dashboard.css'),
            resource_path('css/components/shimmer-system.css'),
            resource_path('css/components/import-wizard.css'),
            resource_path('css/components/queue-monitor.css'),
            resource_path('css/components/security-center.css'),
            resource_path('css/components/smart-navigation.css'),
            resource_path('css/components/web-settings.css'),
        ];

        $quadSelectors = [
            '.dark-mode',
            '[data-theme="dark"]',
            '[data-bs-theme="dark"]',
            'html.dark-mode',
            'body.dark-mode',
        ];

        foreach ($cssFiles as $cssPath) {
            $this->assertFileExists($cssPath);
            $css = (string) file_get_contents($cssPath);

            foreach ($quadSelectors as $selector) {
                $this->assertStringContainsString(
                    $selector,
                    $css,
                    "Missing 5 Quad-Ancestor selector [{$selector}] in [{$cssPath}]."
                );
            }
        }

        $scanDirs = [
            app_path(),
            config_path(),
            resource_path(),
            base_path('routes'),
            base_path('scripts'),
        ];

        foreach ($scanDirs as $dir) {
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS)
            );

            /** @var SplFileInfo $file */
            foreach ($iterator as $file) {
                if (! $file->isFile()) {
                    continue;
                }

                $content = (string) @file_get_contents($file->getPathname());
                $this->assertDoesNotMatchRegularExpression(
                    '/selaras_theme|selaras-/i',
                    $content,
                    'Legacy selaras theme key found in '.$file->getPathname()
                );
            }
        }
    }

    public function test_scripts_and_readme_contain_zero_forbidden_domain_strings(): void
    {
        $pattern = '/SIDAK|SELARAS|UPT PAL|LLTT|lltt_|PDAM|SIMBG|PATEN|sso-auth-pku|Pekanbaru|WALIKOTA|ADMIN-OPD|ADMIN-KECAMATAN|ADMIN-KELURAHAN/i';

        $targets = [base_path('README.md')];

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(base_path('scripts'), RecursiveDirectoryIterator::SKIP_DOTS)
        );
        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $targets[] = $file->getPathname();
            }
        }

        foreach ($targets as $path) {
            $content = (string) @file_get_contents($path);
            $this->assertDoesNotMatchRegularExpression(
                $pattern,
                $content,
                "Forbidden domain reference found in [{$path}]."
            );
        }
    }

    public function test_dashboard_works_for_user_admin_and_super_admin_within_budget_and_prevent_lazy_loading(): void
    {
        $previouslyPrevented = Model::preventsLazyLoading();
        Model::preventLazyLoading(true);

        try {
            foreach (['USER', 'MANAGER', 'ADMIN', 'SUPER-ADMIN'] as $roleName) {
                $account = User::factory()->create([
                    'name' => "Phase8 {$roleName}",
                    'status_account' => true,
                ]);
                $account->syncRoles([$roleName]);

                $this->actingAs($account);

                DB::flushQueryLog();
                DB::enableQueryLog();

                try {
                    $shell = Livewire::test(Dashboard::class, ['forceDeferInTests' => true]);
                    $shell->assertOk();
                    $queries = DB::getQueryLog();
                } finally {
                    DB::disableQueryLog();
                }

                $this->assertLessThanOrEqual(
                    5,
                    count($queries),
                    "Dashboard initial shell for [{$roleName}] exceeded 5-query budget: ".count($queries)
                );

                Livewire::test(Dashboard::class, ['forceDeferInTests' => true])
                    ->call('loadDataInit')
                    ->assertOk();

                $this->get(route('admin.dashboard'))->assertOk();
            }
        } finally {
            Model::preventLazyLoading($previouslyPrevented);
        }
    }

    public function test_adaptive_dashboard_isolates_data_and_gates_shortcuts_strictly_by_role_permissions(): void
    {
        $regularUser = User::factory()->create([
            'name' => 'Adaptive Regular User',
            'status_account' => true,
        ]);
        $regularUser->syncRoles(['USER']);

        $managerUser = User::factory()->create([
            'name' => 'Adaptive Manager User',
            'status_account' => true,
        ]);
        $managerUser->syncRoles(['MANAGER']);

        $adminUser = User::factory()->create([
            'name' => 'Adaptive Admin User',
            'status_account' => true,
        ]);
        $adminUser->syncRoles(['ADMIN']);

        $otherActor = User::factory()->create([
            'name' => 'Other Secret Actor',
            'status_account' => true,
        ]);
        $otherActor->syncRoles(['ADMIN']);

        // Seed cross-actor audit logs
        DB::table('system_audit_logs')->insert([
            [
                'stream' => 'AUTH',
                'module' => 'auth',
                'action' => 'LOGIN_SUCCESS',
                'status' => 'success',
                'severity' => 'info',
                'actor_id' => $regularUser->id,
                'actor_name' => $regularUser->name,
                'subject_label' => 'OWN_USER_SESSION_EVENT',
                'ip_address' => '10.10.10.11',
                'occurred_at' => now()->subMinutes(5),
            ],
            [
                'stream' => 'IAM',
                'module' => 'iam',
                'action' => 'ROLE_UPDATED',
                'status' => 'success',
                'severity' => 'warning',
                'actor_id' => $otherActor->id,
                'actor_name' => 'SecretOtherAdminActor',
                'subject_label' => 'SENSITIVE_OTHER_ACTOR_SUBJECT',
                'ip_address' => '203.0.113.77',
                'occurred_at' => now()->subMinutes(2),
            ],
        ]);

        // Seed IP blacklist entry (must NOT leak to USER, MANAGER, or default ADMIN)
        DB::table('ip_blacklists')->insert([
            'ip_address' => '198.51.100.99',
            'reason' => 'Blocked attacker test IP',
            'source' => 'manual',
            'strikes' => 5,
            'is_permanent' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Seed personal notification vs private notification for another user
        Notification::create([
            'user_id' => $regularUser->id,
            'type' => 'user',
            'title' => 'Personal Notice For Regular User',
            'body' => 'Own inbox item',
            'action_url' => '/dashboard',
        ]);
        Notification::create([
            'user_id' => $otherActor->id,
            'type' => 'user',
            'title' => 'Secret Private Notice For Other Actor',
            'body' => 'Should not be counted for USER',
            'action_url' => '/dashboard',
        ]);

        $dashboardService = app(DashboardService::class);
        $previouslyPrevented = Model::preventsLazyLoading();
        Model::preventLazyLoading(true);

        try {
            // 1. USER (level 10): strict personal workspace isolation
            $this->actingAs($regularUser);
            $userAnalytics = $dashboardService->getAdaptiveAnalytics($regularUser, '7_days', true);
            $this->assertNull($userAnalytics['kpis']['submissions']);
            $this->assertNull($userAnalytics['kpis']['visitors']);
            $this->assertNull($userAnalytics['kpis']['security']);
            $this->assertSame('personal', $userAnalytics['kpis']['notifications']['scope']);
            $this->assertSame(1, $userAnalytics['kpis']['notifications']['total']);
            $this->assertSame('personal', $userAnalytics['kpis']['audits']['scope']);
            $this->assertSame(1, $userAnalytics['kpis']['audits']['total']);
            $this->assertNull($userAnalytics['systemHealth']);

            $userComponent = Livewire::test(Dashboard::class, ['forceDeferInTests' => true])
                ->call('loadDataInit')
                ->assertOk()
                ->assertSee('WORKSPACE PENGGUNA')
                ->assertDontSee('COMMAND CENTER EKSEKUTIF')
                ->assertSee('OWN_USER_SESSION_EVENT')
                ->assertDontSee('SecretOtherAdminActor')
                ->assertDontSee('SENSITIVE_OTHER_ACTOR_SUBJECT')
                ->assertDontSee('203.0.113.77')
                ->assertDontSee('Blokir IP:')
                ->assertDontSee(route('admin.system.overview'))
                ->assertDontSee(route('admin.iam.access.index'))
                ->assertDontSee(route('admin.users.index', ['role' => 'all']))
                ->assertDontSee(route('admin.system.security.index'))
                ->assertSee(route('admin.profile.show'))
                ->assertSee(route('admin.account.my-activity'))
                ->assertSee(route('admin.notifications.index'));

            $userHtml = $userComponent->html();
            $this->assertStringContainsString('wire:target="refreshDashboard"', $userHtml);
            $this->assertStringContainsString('wire:target="setPeriod(\'this_year\')"', $userHtml);

            // 2. MANAGER (level 50): operational shortcuts only, no IAM / System / Users / other audit logs
            $this->actingAs($managerUser);
            $managerAnalytics = $dashboardService->getAdaptiveAnalytics($managerUser, '7_days', true);
            $this->assertNull($managerAnalytics['kpis']['submissions']);
            $this->assertNull($managerAnalytics['kpis']['security']);
            $this->assertSame('personal', $managerAnalytics['kpis']['audits']['scope']);
            $this->assertSame(0, $managerAnalytics['kpis']['audits']['total']);

            Livewire::test(Dashboard::class, ['forceDeferInTests' => true])
                ->call('loadDataInit')
                ->assertOk()
                ->assertSee('WORKSPACE PENGGUNA')
                ->assertDontSee('COMMAND CENTER EKSEKUTIF')
                ->assertDontSee('SecretOtherAdminActor')
                ->assertDontSee('SENSITIVE_OTHER_ACTOR_SUBJECT')
                ->assertDontSee(route('admin.iam.access.index'))
                ->assertDontSee(route('admin.system.overview'))
                ->assertDontSee(route('admin.users.index', ['role' => 'all']))
                ->assertDontSee(route('admin.system.security.index'))
                ->assertSee(route('admin.forms.services.index'));

            // 3. ADMIN (level 80): users + WA templates + global notifications, but NO IAM / System Overview / Security / Audit Logs by default
            $this->actingAs($adminUser);
            $adminAnalytics = $dashboardService->getAdaptiveAnalytics($adminUser, '7_days', true);
            $this->assertNotNull($adminAnalytics['kpis']['submissions']);
            $this->assertSame('global', $adminAnalytics['kpis']['notifications']['scope']);
            $this->assertNull($adminAnalytics['kpis']['security']);
            $this->assertSame('personal', $adminAnalytics['kpis']['audits']['scope']);

            Livewire::test(Dashboard::class, ['forceDeferInTests' => true])
                ->call('loadDataInit')
                ->assertOk()
                ->assertSee('COMMAND CENTER EKSEKUTIF')
                ->assertSee(route('admin.users.index', ['role' => 'all']))
                ->assertSee(route('admin.system.whatsapp-templates.index'))
                ->assertDontSee(route('admin.iam.access.index'))
                ->assertDontSee(route('admin.system.overview'))
                ->assertDontSee(route('admin.system.security.index'))
                ->assertDontSee('SecretOtherAdminActor');

            // 4. SUPER-ADMIN (level 100): full Command Center & single GROUP BY SQL on this_year
            $this->actingAs($this->superAdmin);
            DB::flushQueryLog();
            DB::enableQueryLog();

            try {
                $superComponent = Livewire::test(Dashboard::class, ['forceDeferInTests' => true])
                    ->call('setPeriod', 'this_year')
                    ->assertOk()
                    ->assertSee('COMMAND CENTER EKSEKUTIF')
                    ->assertSee('SecretOtherAdminActor')
                    ->assertSee(route('admin.iam.access.index'))
                    ->assertSee(route('admin.system.overview'))
                    ->assertSee(route('admin.users.index', ['role' => 'all']))
                    ->assertSee(route('admin.system.security.index'));

                $yearQueries = DB::getQueryLog();
            } finally {
                DB::disableQueryLog();
            }

            $this->assertLessThanOrEqual(
                45,
                count($yearQueries),
                'this_year period should use GROUP BY SQL aggregation instead of 365-iteration loops, executed '.count($yearQueries).' queries.'
            );
            $superComponent->assertSee('Blokir IP:');
        } finally {
            Model::preventLazyLoading($previouslyPrevented);
        }
    }

    public function test_platform_init_preserves_app_key_and_backup_password_and_safely_quotes_special_chars(): void
    {
        $tempEnv = sys_get_temp_dir().'/xproject_init_special_'.uniqid('', true).'.env';
        $initialContent = implode("\n", [
            'APP_NAME="ProjectStarter"',
            'PLATFORM_APP_SLUG=projectstarter',
            'APP_TAGLINE="Initial Tagline"',
            'APP_KEY=base64:keep_this_app_key_intact==',
            'DB_PASSWORD=keep_db_secret',
            'BACKUP_ARCHIVE_PASSWORD="bak$secret\"keep"',
            'EXT_DYNAMIC_FORMS_ENABLED=true',
            '',
        ]);
        file_put_contents($tempEnv, $initialContent);

        try {
            $this->artisan('platform:init', [
                '--name' => 'Acme "Super" & O\'Reilly #1',
                '--slug' => 'acme-super',
                '--tagline' => 'Tag "Line" \\ End',
                '--extensions' => 'short_urls',
                '--env-path' => $tempEnv,
                '--force' => true,
            ])->assertExitCode(0);

            $updated = (string) file_get_contents($tempEnv);
            $this->assertStringContainsString('APP_KEY=base64:keep_this_app_key_intact==', $updated);
            $this->assertStringContainsString('DB_PASSWORD=keep_db_secret', $updated);
            $this->assertStringContainsString('BACKUP_ARCHIVE_PASSWORD="bak$secret\"keep"', $updated);
            $this->assertStringContainsString('EXT_SHORT_URLS_ENABLED=true', $updated);
            $this->assertStringContainsString('EXT_DYNAMIC_FORMS_ENABLED=false', $updated);

            $parsed = Dotenv::parse($updated);
            $this->assertSame('Acme "Super" & O\'Reilly #1', $parsed['APP_NAME']);
            $this->assertSame('Tag "Line" \\ End', $parsed['APP_TAGLINE']);
        } finally {
            @unlink($tempEnv);
        }
    }

    public function test_platform_init_unknown_extension_leaves_env_byte_for_byte_unchanged(): void
    {
        $tempEnv = sys_get_temp_dir().'/xproject_init_unchanged_'.uniqid('', true).'.env';
        $original = "APP_NAME=\"Original\"\nDB_PASSWORD=keep_me\n";
        file_put_contents($tempEnv, $original);

        try {
            $this->artisan('platform:init', [
                '--name' => 'Should Not Write',
                '--slug' => 'should-not-write',
                '--extensions' => 'nonexistent',
                '--env-path' => $tempEnv,
                '--force' => true,
            ])->assertExitCode(1);

            $this->assertSame($original, file_get_contents($tempEnv));
        } finally {
            @unlink($tempEnv);
        }
    }

    public function test_create_project_dry_run_supports_comma_separated_extensions(): void
    {
        $dryRunTarget = '/tmp/xproject_cli_dry_run_ext_'.uniqid('', true);

        $dryRun = Process::path(base_path())->run([
            './scripts/create-project.sh',
            '--dry-run',
            '--name=Demo App',
            '--extensions=dynamic_forms,workflow',
            '--target='.$dryRunTarget,
        ]);

        $this->assertTrue(
            $dryRun->successful(),
            'create-project.sh --dry-run with comma-separated --extensions failed: '.$dryRun->errorOutput().$dryRun->output()
        );
        $this->assertDirectoryDoesNotExist($dryRunTarget);
    }

    public function test_identity_replacer_handles_special_chars_and_preserves_valid_php_configs(): void
    {
        $tempDir = sys_get_temp_dir().'/xproject_replacer_test_'.uniqid('', true);
        mkdir($tempDir.'/config', 0755, true);

        try {
            copy(base_path('composer.json'), $tempDir.'/composer.json');
            copy(base_path('package.json'), $tempDir.'/package.json');
            copy(base_path('.env.example'), $tempDir.'/.env.example');
            copy(base_path('.env.example'), $tempDir.'/.env');
            copy(base_path('README.md'), $tempDir.'/README.md');
            copy(base_path('config/app.php'), $tempDir.'/config/app.php');
            copy(base_path('config/platform.php'), $tempDir.'/config/platform.php');

            $result = Process::path(base_path())->run([
                'python3',
                'scripts/lib/identity_replacer.py',
                '--project-dir',
                $tempDir,
                '--name',
                'O\'Reilly \\ "Tech" $1 \\1',
                '--slug',
                'oreilly-tech',
                '--tagline',
                'Tag \'One\' \\ $HOME',
                '--owner',
                'acme-org',
                '--repo',
                'oreilly-tech',
                '--url',
                'https://oreilly.test',
                '--extensions',
                'dynamic_forms,short_urls',
            ]);

            $this->assertTrue($result->successful(), 'identity_replacer.py failed: '.$result->errorOutput());

            $lintApp = Process::run(['php', '-l', $tempDir.'/config/app.php']);
            $this->assertTrue($lintApp->successful(), 'config/app.php has PHP syntax errors: '.$lintApp->errorOutput().$lintApp->output());

            $lintPlatform = Process::run(['php', '-l', $tempDir.'/config/platform.php']);
            $this->assertTrue($lintPlatform->successful(), 'config/platform.php has PHP syntax errors: '.$lintPlatform->errorOutput().$lintPlatform->output());
        } finally {
            @unlink($tempDir.'/composer.json');
            @unlink($tempDir.'/package.json');
            @unlink($tempDir.'/.env.example');
            @unlink($tempDir.'/.env');
            @unlink($tempDir.'/README.md');
            @unlink($tempDir.'/config/app.php');
            @unlink($tempDir.'/config/platform.php');
            @rmdir($tempDir.'/config');
            @rmdir($tempDir);
        }
    }
}
