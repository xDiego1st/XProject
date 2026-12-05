<?php

declare(strict_types=1);

namespace Tests\Feature\Iam;

use App\Livewire\Data\TableUserList;
use App\Livewire\Modals\UserFormModal;
use App\Livewire\System\Iam\IamPermissionGroupManager;
use App\Livewire\System\Iam\IamRoleDetail;
use App\Models\Iam\IamFeatureFlag;
use App\Models\Iam\IamFeatureFlagTarget;
use App\Models\Iam\IamRoleMenuPermission;
use App\Models\Iam\IamUserOverride;
use App\Models\User;
use App\Platform\Iam\FeatureFlagService;
use App\Platform\Iam\IamCacheManager;
use App\Platform\Iam\IamSimulatorService;
use App\Platform\Iam\SudoModeService;
use App\Platform\Iam\UnifiedAuthorizationService;
use App\Platform\Security\UrlSafetyValidator;
use App\Policies\SecurityCenterPolicy;
use App\Rules\SecureProfilePhoto;
use App\Services\Iam\AuthorizationService;
use Database\Seeders\IamDefaultSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UnifiedIamEngineTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdmin;

    protected User $admin;

    protected User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(IamDefaultSeeder::class);

        app(UnifiedAuthorizationService::class)->invalidateAllCache();

        $this->superAdmin = User::factory()->create(['status_account' => true]);
        $this->superAdmin->syncRoles(['SUPER-ADMIN']);

        $this->admin = User::factory()->create(['status_account' => true]);
        $this->admin->syncRoles(['ADMIN']);

        $this->regularUser = User::factory()->create(['status_account' => true]);
        $this->regularUser->syncRoles(['USER']);
    }

    public function test_deterministic_six_step_precedence_and_simulator_parity(): void
    {
        $engine = app(UnifiedAuthorizationService::class);
        $legacyFacade = app(AuthorizationService::class);
        $simulator = app(IamSimulatorService::class);

        $deletePerm = Permission::where('name', 'users.delete')->firstOrFail();
        $viewAuditPerm = Permission::where('name', 'audit.logs.view')->firstOrFail();

        // Step 1: SUPER-ADMIN always ALLOW (even if a deny override exists)
        IamUserOverride::create([
            'user_id' => $this->superAdmin->id,
            'permission_id' => $deletePerm->id,
            'effect' => 'deny',
            'reason' => 'Test deny override ignored for SUPER-ADMIN',
            'granted_by' => $this->superAdmin->id,
            'is_active' => true,
        ]);

        $this->assertTrue($engine->hasPermission($this->superAdmin, 'users.delete'));
        $this->assertTrue($legacyFacade->hasPermission($this->superAdmin, 'users.delete'));
        $this->assertTrue(Gate::forUser($this->superAdmin)->allows('users.delete'));
        $this->assertTrue($simulator->simulate($this->superAdmin, 'users.delete')->granted);
        $this->assertSame(1, $engine->explain($this->superAdmin, 'users.delete')['winning_step']);

        // Step 2: Active DENY override beats role permission (ADMIN has users.delete)
        $denyOverride = IamUserOverride::create([
            'user_id' => $this->admin->id,
            'permission_id' => $deletePerm->id,
            'effect' => 'deny',
            'reason' => 'Suspended delete privilege',
            'granted_by' => $this->superAdmin->id,
            'is_active' => true,
            'expires_at' => now()->addHour(),
        ]);

        $this->assertFalse($engine->hasPermission($this->admin, 'users.delete'));
        $this->assertFalse($legacyFacade->hasPermission($this->admin, 'users.delete'));
        $this->assertFalse(Gate::forUser($this->admin)->allows('users.delete'));
        $this->assertFalse($this->admin->can('users.delete'));
        $this->assertFalse($simulator->simulate($this->admin, 'users.delete')->granted);
        $this->assertSame(2, $engine->explain($this->admin, 'users.delete')['winning_step']);

        // Step 2 expired DENY override falls back to Step 4 Role ALLOW
        $denyOverride->update(['expires_at' => now()->subMinute()]);
        $this->assertTrue($engine->hasPermission($this->admin, 'users.delete'));
        $this->assertSame(4, $engine->explain($this->admin, 'users.delete')['winning_step']);

        // Inactive DENY override also falls back to Step 4 Role ALLOW
        $denyOverride->update(['expires_at' => null, 'is_active' => false]);
        $this->assertTrue($engine->hasPermission($this->admin, 'users.delete'));
        $this->assertSame(4, $engine->explain($this->admin, 'users.delete')['winning_step']);

        // Step 3: Active ALLOW override grants permission even when role lacks it (USER lacks audit.logs.view)
        $allowOverride = IamUserOverride::create([
            'user_id' => $this->regularUser->id,
            'permission_id' => $viewAuditPerm->id,
            'effect' => 'allow',
            'reason' => 'Temporary audit reviewer',
            'granted_by' => $this->superAdmin->id,
            'is_active' => true,
            'expires_at' => now()->addHour(),
        ]);

        $this->assertTrue($engine->hasPermission($this->regularUser, 'audit.logs.view'));
        $this->assertTrue(Gate::forUser($this->regularUser)->allows('audit.logs.view'));
        $this->assertTrue($simulator->simulate($this->regularUser, 'audit.logs.view')->granted);
        $this->assertSame(3, $engine->explain($this->regularUser, 'audit.logs.view')['winning_step']);

        // Expired ALLOW override is rejected and falls back to Step 6 default DENY
        $allowOverride->update(['expires_at' => now()->subMinute()]);
        $this->assertFalse($engine->hasPermission($this->regularUser, 'audit.logs.view'));
        $this->assertFalse(Gate::forUser($this->regularUser)->allows('audit.logs.view'));
        $this->assertFalse($simulator->simulate($this->regularUser, 'audit.logs.view')->granted);
        $this->assertSame(6, $engine->explain($this->regularUser, 'audit.logs.view')['winning_step']);

        // Inactive ALLOW override is also rejected
        $allowOverride->update(['expires_at' => null, 'is_active' => false]);
        $this->assertFalse($engine->hasPermission($this->regularUser, 'audit.logs.view'));
        $this->assertSame(6, $engine->explain($this->regularUser, 'audit.logs.view')['winning_step']);

        // Step 5: Module/Feature Flag gating blocks role permission when flag is disabled
        IamFeatureFlag::updateOrCreate(
            ['key' => 'module.document_numbering'],
            [
                'display_name' => 'Penomoran Surat',
                'is_enabled' => false,
                'rollout_percentage' => 0,
            ]
        );
        app(FeatureFlagService::class)->invalidateCache();

        $this->assertFalse($engine->hasPermission($this->admin, 'letter-formats.view'));
        $this->assertFalse($simulator->simulate($this->admin, 'letter-formats.view')->granted);
        $this->assertSame(5, $engine->explain($this->admin, 'letter-formats.view')['winning_step']);

        // Step 6: Default DENY for ungranted permission
        $this->assertFalse($engine->hasPermission($this->regularUser, 'system.maintenance.manage'));
        $this->assertSame(6, $engine->explain($this->regularUser, 'system.maintenance.manage')['winning_step']);
    }

    public function test_role_hierarchy_uses_zero_to_hundred_scale(): void
    {
        $manager = User::factory()->create(['status_account' => true]);
        $manager->syncRoles(['MANAGER']);

        $this->assertSame(100, (int) Role::where('name', 'SUPER-ADMIN')->value('level'));
        $this->assertSame(80, (int) Role::where('name', 'ADMIN')->value('level'));
        $this->assertSame(50, (int) Role::where('name', 'MANAGER')->value('level'));
        $this->assertSame(10, (int) Role::where('name', 'USER')->value('level'));

        $this->assertSame(100, $this->superAdmin->highestRoleLevel());
        $this->assertSame(80, $this->admin->highestRoleLevel());
        $this->assertSame(50, $manager->highestRoleLevel());
        $this->assertSame(10, $this->regularUser->highestRoleLevel());
    }

    public function test_versioned_cache_invalidation_works_without_cache_tags_on_file_driver(): void
    {
        $originalDriver = config('cache.default');
        $engine = app(UnifiedAuthorizationService::class);
        $simulator = app(IamSimulatorService::class);
        $deletePerm = Permission::where('name', 'users.delete')->firstOrFail();

        try {
            foreach (['array', 'file', 'database'] as $driver) {
                config(['cache.default' => $driver]);
                Cache::setDefaultDriver($driver);
                Cache::store($driver)->flush();

                // Clean state before priming each driver
                IamUserOverride::withTrashed()
                    ->where('user_id', $this->admin->id)
                    ->where('permission_id', $deletePerm->id)
                    ->forceDelete();
                $engine->invalidateAllCache();

                // Prime cache and verify Gate == IamSimulatorService == Engine parity
                $this->assertTrue($engine->hasPermission($this->admin, 'users.delete'), "Driver {$driver}: initial allow");
                $this->assertTrue(Gate::forUser($this->admin)->allows('users.delete'), "Driver {$driver}: Gate initial allow");
                $this->assertTrue($simulator->simulate($this->admin, 'users.delete')->granted, "Driver {$driver}: Simulator initial allow");

                // Mutate via DENY override -> version bump invalidates cache cleanly without Cache::tags
                $override = IamUserOverride::create([
                    'user_id' => $this->admin->id,
                    'permission_id' => $deletePerm->id,
                    'effect' => 'deny',
                    'reason' => "Cache invalidation check on {$driver}",
                    'granted_by' => $this->superAdmin->id,
                    'is_active' => true,
                ]);

                $this->assertFalse($engine->hasPermission($this->admin, 'users.delete'), "Driver {$driver}: deny override applied");
                $this->assertFalse(Gate::forUser($this->admin)->allows('users.delete'), "Driver {$driver}: Gate deny parity");
                $this->assertFalse($simulator->simulate($this->admin, 'users.delete')->granted, "Driver {$driver}: Simulator deny parity");

                // Delete override -> version bump restores Role ALLOW parity immediately
                $override->forceDelete();

                $this->assertTrue($engine->hasPermission($this->admin, 'users.delete'), "Driver {$driver}: restored after delete");
                $this->assertTrue(Gate::forUser($this->admin)->allows('users.delete'), "Driver {$driver}: Gate restored parity");
                $this->assertTrue($simulator->simulate($this->admin, 'users.delete')->granted, "Driver {$driver}: Simulator restored parity");
            }
        } finally {
            config(['cache.default' => $originalDriver]);
            Cache::setDefaultDriver($originalDriver);
        }
    }

    public function test_feature_flag_service_middleware_and_blade_directive(): void
    {
        $flags = app(FeatureFlagService::class);

        $flag = IamFeatureFlag::updateOrCreate(
            ['key' => 'module.document_numbering'],
            [
                'display_name' => 'Format Penomoran Surat',
                'is_enabled' => false,
                'rollout_percentage' => 0,
            ]
        );
        $flags->invalidateCache();

        $this->assertFalse($flags->isEnabled('module.document_numbering', $this->admin));

        // Feature middleware blocks access when flag disabled
        $this->actingAs($this->admin)
            ->get(route('admin.system.letter-formats.index'))
            ->assertStatus(403);

        // User-specific target enables flag only for targeted user
        IamFeatureFlagTarget::create([
            'feature_flag_id' => $flag->id,
            'target_type' => 'user',
            'target_id' => $this->admin->id,
            'is_enabled' => true,
        ]);
        $flags->invalidateCache($this->admin);

        $this->assertTrue($flags->isEnabled('module.document_numbering', $this->admin));
        $this->assertFalse($flags->isEnabled('module.document_numbering', $this->regularUser));

        $this->actingAs($this->admin);
        $rendered = Blade::render("@feature('module.document_numbering')ENABLED @else DISABLED @endfeature");
        $this->assertStringContainsString('ENABLED', $rendered);
    }

    public function test_enforce_menu_route_access_enforces_role_menu_permissions(): void
    {
        $adminRole = Role::where('name', 'ADMIN')->firstOrFail();

        IamRoleMenuPermission::updateOrCreate(
            ['role_id' => $adminRole->id, 'menu_key' => 'whatsapp_templates'],
            [
                'route_name' => 'admin.system.whatsapp-templates.index',
                'is_visible' => false,
                'can_access' => false,
                'updated_by' => $this->superAdmin->id,
            ]
        );
        IamCacheManager::invalidateMenus();

        $this->actingAs($this->admin)
            ->get(route('admin.system.whatsapp-templates.index'))
            ->assertStatus(403);

        // SUPER-ADMIN bypass remains intact
        $this->actingAs($this->superAdmin)
            ->get(route('admin.system.whatsapp-templates.index'))
            ->assertStatus(200);

        // USER and MANAGER roles are blocked on /system/* routes while /dashboard remains accessible for USER
        $manager = User::factory()->create(['status_account' => true]);
        $manager->syncRoles(['MANAGER']);

        $this->actingAs($this->regularUser)
            ->get(route('admin.dashboard'))
            ->assertStatus(200);

        foreach ([$this->regularUser, $manager] as $nonAdmin) {
            $this->actingAs($nonAdmin)
                ->get(route('admin.system.overview'))
                ->assertStatus(403);

            $this->actingAs($nonAdmin)
                ->get(route('admin.system.security.index'))
                ->assertStatus(403);

            $this->actingAs($nonAdmin)
                ->get(route('admin.system.whatsapp-templates.index'))
                ->assertStatus(403);
        }
    }

    public function test_url_safety_validator_blocks_ssrf_and_open_redirects(): void
    {
        // External URL SSRF guards
        $this->assertFalse(UrlSafetyValidator::isSafeExternalUrl('http://example.com/avatar.png'));
        $this->assertFalse(UrlSafetyValidator::isSafeExternalUrl('https://user:pass@example.com/avatar.png'));
        $this->assertFalse(UrlSafetyValidator::isSafeExternalUrl('https://127.0.0.1/avatar.png'));
        $this->assertFalse(UrlSafetyValidator::isSafeExternalUrl('https://169.254.169.254/latest/meta-data/'));
        $this->assertFalse(UrlSafetyValidator::isSafeExternalUrl('https://10.0.0.5/internal.png'));
        $this->assertFalse(UrlSafetyValidator::isSafeExternalUrl('https://172.16.0.1/internal.png'));
        $this->assertFalse(UrlSafetyValidator::isSafeExternalUrl('https://192.168.1.10/internal.png'));
        $this->assertFalse(UrlSafetyValidator::isSafeExternalUrl('https://100.64.0.1/cgnat.png'));
        $this->assertFalse(UrlSafetyValidator::isSafeExternalUrl('https://[::1]/internal.png'));
        $this->assertFalse(UrlSafetyValidator::isSafeExternalUrl('https://[::ffff:127.0.0.1]/internal.png'));
        $this->assertFalse(UrlSafetyValidator::isSafeExternalUrl('https://localhost/internal.png'));
        $this->assertFalse(UrlSafetyValidator::isSafeExternalUrl('file:///etc/passwd'));

        // Internal open-redirect guards
        $this->assertTrue(UrlSafetyValidator::isInternalSafeUrl('/dashboard'));
        $this->assertTrue(UrlSafetyValidator::isInternalSafeUrl('/admin/dashboard?tab=overview'));
        $this->assertTrue(UrlSafetyValidator::isInternalSafeUrl(config('app.url').'/dashboard'));
        $this->assertFalse(UrlSafetyValidator::isInternalSafeUrl('//evil.example/phish'));
        $this->assertFalse(UrlSafetyValidator::isInternalSafeUrl('https://evil.example/phish'));
        $this->assertFalse(UrlSafetyValidator::isInternalSafeUrl('javascript:alert(1)'));
    }

    public function test_secure_profile_photo_scans_full_file_beyond_one_megabyte_and_gd_fails_closed(): void
    {
        Storage::fake('public');

        $im = imagecreatetruecolor(10, 10);
        ob_start();
        imagepng($im);
        $pngHeader = (string) ob_get_clean();
        unset($im);

        // Construct valid-header PNG (> 1.1 MB) with malicious <?php payload AFTER 1MB offset
        $padding = str_repeat('A', 1050000);
        $polyglotPayload = $pngHeader.$padding.'<?php system($_GET["c"]); ?>';

        $tmpPath = tempnam(sys_get_temp_dir(), 'polyglot_');
        file_put_contents($tmpPath, $polyglotPayload);

        try {
            $uploaded = new UploadedFile($tmpPath, 'avatar.png', 'image/png', null, true);

            $validator = Validator::make(
                ['photo' => $uploaded],
                ['photo' => [new SecureProfilePhoto]]
            );

            $this->assertTrue($validator->fails(), 'Full-file scan must detect malicious payload beyond 1MB.');
        } finally {
            @unlink($tmpPath);
        }

        // Fail-closed GD re-encoding in User::updateProfilePhoto() rejects corrupt image bytes
        $corruptPath = tempnam(sys_get_temp_dir(), 'corrupt_');
        file_put_contents($corruptPath, 'NOT_A_REAL_IMAGE_BYTES_'.str_repeat('X', 200));

        try {
            $corruptUpload = new UploadedFile($corruptPath, 'fake.png', 'image/png', null, true);

            $this->expectException(ValidationException::class);
            $this->admin->updateProfilePhoto($corruptUpload);
        } finally {
            @unlink($corruptPath);
        }
    }

    public function test_sudo_mode_required_for_super_admin_role_assignment_and_expires_after_ten_minutes(): void
    {
        $sudo = app(SudoModeService::class);
        $this->superAdmin->forceFill(['password' => Hash::make('SudoSecret123!')])->save();
        $this->actingAs($this->superAdmin);

        // Denied without sudo confirmation
        $this->assertTrue(Gate::forUser($this->superAdmin)->denies('changeRole', [$this->regularUser, 'SUPER-ADMIN']));
        $this->assertTrue(Gate::forUser($this->superAdmin)->denies('createWithPayload', [User::class, ['role_name' => 'SUPER-ADMIN']]));

        // Livewire UserFormModal rejects SUPER-ADMIN creation without sudoPassword when sudo is inactive
        Livewire::actingAs($this->superAdmin)
            ->test(UserFormModal::class)
            ->set('formdata.akun.name', 'Candidate Super')
            ->set('formdata.akun.username', 'candidate_super')
            ->set('formdata.akun.email', 'candidate_super@example.com')
            ->set('formdata.akun.role_name', 'SUPER-ADMIN')
            ->set('formdata.akun.password', 'StrongPass#2026!')
            ->set('formdata.akun.password_confirmation', 'StrongPass#2026!')
            ->set('formdata.akun.status_account', true)
            ->call('submit')
            ->assertHasErrors(['sudoPassword']);

        // Confirm sudo with wrong password fails
        $this->assertFalse($sudo->confirm($this->superAdmin, 'WrongPassword'));
        $this->assertFalse($sudo->isActive());

        // Confirm sudo with valid password unlocks SUPER-ADMIN role operations
        $this->assertTrue($sudo->confirm($this->superAdmin, 'SudoSecret123!'));
        $this->assertTrue($sudo->isActive());
        $this->assertTrue(Gate::forUser($this->superAdmin)->allows('changeRole', [$this->regularUser, 'SUPER-ADMIN']));

        // Expires after 10 minutes
        $this->travel(11)->minutes();
        $this->assertFalse($sudo->isActive());
        $this->assertTrue(Gate::forUser($this->superAdmin)->denies('changeRole', [$this->regularUser, 'SUPER-ADMIN']));
    }

    public function test_bulk_and_single_password_reset_generate_cryptographic_random_password_with_must_change_flag(): void
    {
        $targetA = User::factory()->create([
            'password' => Hash::make('InitialPass1!'),
            'must_change_password' => false,
            'status_account' => true,
        ]);
        $targetA->syncRoles(['USER']);

        $targetB = User::factory()->create([
            'password' => Hash::make('InitialPass2!'),
            'must_change_password' => false,
            'status_account' => true,
        ]);
        $targetB->syncRoles(['USER']);

        // Bulk model reset
        $targetA->onBulkAction('reset_password');
        $targetB->onBulkAction('reset_password');

        $targetA->refresh();
        $targetB->refresh();

        $this->assertTrue((bool) $targetA->must_change_password);
        $this->assertTrue((bool) $targetB->must_change_password);
        $this->assertFalse(Hash::check('password123', $targetA->password));
        $this->assertFalse(Hash::check('password123', $targetB->password));
        $this->assertNotSame($targetA->password, $targetB->password);

        // Livewire TableUserList single resetPassword()
        $targetC = User::factory()->create([
            'password' => Hash::make('InitialPass3!'),
            'must_change_password' => false,
            'status_account' => true,
        ]);
        $targetC->syncRoles(['USER']);

        Livewire::actingAs($this->superAdmin)
            ->test(TableUserList::class, ['role' => 'all'])
            ->call('resetPassword', $targetC->id);

        $targetC->refresh();
        $this->assertTrue((bool) $targetC->must_change_password);
        $this->assertFalse(Hash::check('password123', $targetC->password));
    }

    public function test_explicit_permissions_replace_raw_role_level_checks_in_system_policies(): void
    {
        // High-level custom role WITHOUT explicit security.center.view or audit.logs.view permission
        $highLevelRole = Role::firstOrCreate(
            ['name' => 'HIGH_LEVEL_AUDITOR_STUB', 'guard_name' => 'web'],
            ['level' => 90]
        );

        $highLevelUser = User::factory()->create(['status_account' => true]);
        $highLevelUser->syncRoles([$highLevelRole->name]);

        // Denied on SecurityCenter policy despite level = 90
        $this->assertTrue(Gate::forUser($highLevelUser)->denies('viewAny', SecurityCenterPolicy::class));
        $this->actingAs($highLevelUser)
            ->get(route('admin.system.security.index'))
            ->assertStatus(403);

        // Grant explicit permission -> Allowed!
        $highLevelRole->givePermissionTo('security.center.view');
        app(UnifiedAuthorizationService::class)->invalidateAllCache();

        $this->assertTrue(Gate::forUser($highLevelUser)->allows('viewAny', SecurityCenterPolicy::class));
        $this->actingAs($highLevelUser)
            ->get(route('admin.system.security.index'))
            ->assertStatus(200);
    }

    public function test_timed_user_override_expires_naturally_in_cache_without_db_mutation(): void
    {
        $engine = app(UnifiedAuthorizationService::class);
        $deletePerm = Permission::where('name', 'users.delete')->firstOrFail();

        IamUserOverride::create([
            'user_id' => $this->admin->id,
            'permission_id' => $deletePerm->id,
            'effect' => 'deny',
            'reason' => 'Timed deny 30s',
            'granted_by' => $this->superAdmin->id,
            'is_active' => true,
            'expires_at' => now()->addSeconds(30),
        ]);

        // Cached as denied while override is active
        $this->assertFalse($engine->hasPermission($this->admin, 'users.delete'));

        // Advance time beyond expires_at without mutating the override record
        $this->travel(45)->seconds();

        $this->assertTrue($engine->hasPermission($this->admin, 'users.delete'));
    }

    public function test_feature_flag_conditions_and_schedule_windows_are_evaluated(): void
    {
        $flags = app(FeatureFlagService::class);

        $flag = IamFeatureFlag::create([
            'key' => 'beta.conditioned_feature',
            'display_name' => 'Conditioned Feature',
            'is_enabled' => true,
            'rollout_percentage' => 100,
            'conditions' => [
                'roles' => ['ADMIN'],
                'min_role_level' => 80,
            ],
            'starts_at' => now()->subMinute(),
            'ends_at' => now()->addHour(),
        ]);
        $flags->invalidateCache();

        $this->assertTrue($flags->isEnabled('beta.conditioned_feature', $this->admin));
        $this->assertFalse($flags->isEnabled('beta.conditioned_feature', $this->regularUser));

        // Expired schedule disables flag even when is_enabled=true
        $flag->update(['ends_at' => now()->subSecond()]);
        $flags->invalidateCache();

        $this->assertFalse($flags->isEnabled('beta.conditioned_feature', $this->admin));
    }

    public function test_iam_role_detail_and_permission_group_manager_enforce_sudo_and_authorization(): void
    {
        $superRole = Role::where('name', 'SUPER-ADMIN')->firstOrFail();
        $this->superAdmin->forceFill(['password' => Hash::make('RoleSudo123!')])->save();

        // Without active sudo or password, updating SUPER-ADMIN role is forbidden (403)
        Livewire::actingAs($this->superAdmin)
            ->test(IamRoleDetail::class, ['id' => $superRole->id])
            ->call('updateRole')
            ->assertForbidden();

        // With invalid sudoPassword, validation error is added
        Livewire::actingAs($this->superAdmin)
            ->test(IamRoleDetail::class, ['id' => $superRole->id])
            ->set('sudoPassword', 'WrongPass')
            ->call('updateRole')
            ->assertHasErrors(['sudoPassword']);

        // With valid sudoPassword, updateRole succeeds and activates sudo mode
        Livewire::actingAs($this->superAdmin)
            ->test(IamRoleDetail::class, ['id' => $superRole->id])
            ->set('sudoPassword', 'RoleSudo123!')
            ->call('updateRole')
            ->assertHasNoErrors()
            ->assertDispatched('sweet-alert');

        $this->assertTrue(app(SudoModeService::class)->isActive());

        // Unauthorized user cannot reorder or edit in IamPermissionGroupManager
        Livewire::actingAs($this->regularUser)
            ->test(IamPermissionGroupManager::class)
            ->call('reorder', [1])
            ->assertForbidden();
    }
}
