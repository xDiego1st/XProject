<?php

declare(strict_types=1);

namespace Tests\Feature\Architecture;

use App\Models\Iam\IamFeatureFlag;
use App\Models\User;
use App\Platform\Iam\FeatureFlagService;
use App\Platform\Security\SessionInventoryService;
use App\Providers\PlatformExtensionsServiceProvider;
use App\Services\System\SecurityCenterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Tests\TestCase;

class PlatformBoundaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_layer_has_no_forbidden_upward_or_legacy_or_test_imports(): void
    {
        $platformDir = app_path('Platform');
        $this->assertDirectoryExists($platformDir);

        $forbiddenPatterns = [
            'upward extension import' => '/^use\s+App\\\\Extensions\\\\/m',
            'upward module import' => '/^use\s+App\\\\Modules\\\\/m',
            'legacy DinamisForm import' => '/^use\s+App\\\\Models\\\\DinamisForm\\\\/m',
            'legacy CloudStorage import' => '/^use\s+App\\\\Services\\\\CloudStorage\\\\/m',
            'legacy IAM DTO import' => '/^use\s+App\\\\Services\\\\Iam\\\\/m',
            'Mockery test dependency' => '/\bMockery\b/',
        ];

        $violations = [];
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($platformDir));

        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $relativePath = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->getPathname());
            $contents = file_get_contents($file->getPathname());
            if ($contents === false) {
                continue;
            }

            foreach ($forbiddenPatterns as $label => $pattern) {
                if (preg_match($pattern, $contents) === 1) {
                    $violations[] = "{$relativePath}: forbidden {$label}";
                }
            }
        }

        $this->assertSame([], $violations, "Platform architectural boundary violations found:\n".implode("\n", $violations));
    }

    public function test_extensions_boot_on_tier1_config_even_when_tier2_flag_uses_targeted_rollout(): void
    {
        config()->set('platform.extensions.dynamic_forms.enabled', true);

        // Tier-2 flag configured as disabled globally (e.g., targeted rollout to specific users/roles only)
        IamFeatureFlag::query()->updateOrCreate(
            ['key' => 'module.dynamic_forms'],
            ['display_name' => 'Extension: Dynamic Forms', 'is_enabled' => false, 'category' => 'extension']
        );
        app(FeatureFlagService::class)->invalidateAllCache();

        $provider = new PlatformExtensionsServiceProvider($this->app);
        $provider->register();
        $provider->boot();

        $permissionNames = collect($provider->permissions())
            ->map(static fn (string|array $item): string => is_array($item) ? (string) ($item['name'] ?? '') : $item)
            ->all();

        // Extension still boots structurally under Tier 1 so Tier 2 targeted rollouts evaluate per-user at request time
        $this->assertContains('forms.view', $permissionNames);
    }

    public function test_security_center_service_delegates_session_revocation_to_canonical_session_inventory_service(): void
    {
        $user = User::factory()->create(['status_account' => true]);

        DB::table('sessions')->insert([
            'id' => 'sess-boundary-test-1',
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => base64_encode('test'),
            'last_activity' => time(),
        ]);

        $sessions = app(SecurityCenterService::class)->getActiveSessions($user->id);
        $this->assertCount(1, $sessions);

        $revoked = app(SecurityCenterService::class)->terminateSessionForActor($user, $user->id, 'sess-boundary-test-1');
        $this->assertTrue($revoked);
        $this->assertSame(0, app(SessionInventoryService::class)->queryPersonalSessions($user)->count());
    }
}
