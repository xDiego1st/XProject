<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Extensions\DynamicForms\Services\FormSchemaService;
use App\Livewire\Form\PageDinamisForm;
use App\Livewire\System\Iam\IamAccessManager;
use App\Livewire\System\Iam\IamAccessRequestDetail;
use App\Livewire\System\Iam\IamFeatureFlagDetail;
use App\Livewire\System\Iam\IamPermissionList;
use App\Livewire\System\Iam\IamRoleDetail;
use App\Livewire\System\Iam\IamRoleList;
use App\Livewire\System\Iam\IamSimulator;
use App\Livewire\System\Iam\IamUserOverrideManager;
use App\Models\DinamisForm\Form;
use App\Models\Iam\IamAccessRequest;
use App\Models\Iam\IamFeatureFlag;
use App\Models\User;
use App\Platform\Audit\SystemAuditLog;
use App\Services\Filter\TableFilterService;
use App\Traits\WithCustomTraits;
use App\Traits\WithSweetAlert;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class Stage1IamAndLivewireHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $admin;

    protected User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->superAdmin = User::factory()->create([
            'status_account' => 1,
            'password' => Hash::make('SuperSecret!2026'),
        ]);
        $this->superAdmin->syncRoles(['SUPER-ADMIN']);

        $this->admin = User::factory()->create([
            'status_account' => 1,
            'password' => Hash::make('AdminSecret!2026'),
        ]);
        $this->admin->syncRoles(['ADMIN']);

        $this->regularUser = User::factory()->create([
            'status_account' => 1,
            'password' => Hash::make('UserSecret!2026'),
        ]);
        $this->regularUser->syncRoles(['USER']);
    }

    public function test_regular_user_cannot_mount_any_iam_livewire_component(): void
    {
        $role = Role::where('name', 'USER')->firstOrFail();
        $flag = IamFeatureFlag::create([
            'key' => 'module.test_guard',
            'display_name' => 'Test Guard Flag',
            'is_enabled' => true,
            'rollout_percentage' => 100,
        ]);
        $accessRequest = IamAccessRequest::create([
            'requester_id' => $this->admin->id,
            'request_type' => 'role_assignment',
            'target_type' => 'role',
            'target_id' => $role->id,
            'target_name' => 'USER',
            'reason' => 'Need extra access',
            'status' => 'pending',
        ]);

        $this->actingAs($this->regularUser);

        Livewire::test(IamRoleList::class)->assertForbidden();
        Livewire::test(IamRoleDetail::class, ['id' => $role->id])->assertForbidden();
        Livewire::test(IamAccessManager::class)->assertForbidden();
        Livewire::test(IamPermissionList::class)->assertForbidden();
        Livewire::test(IamUserOverrideManager::class, ['userId' => $this->regularUser->id])->assertForbidden();
        Livewire::test(IamFeatureFlagDetail::class, ['id' => $flag->id])->assertForbidden();
        Livewire::test(IamAccessRequestDetail::class, ['id' => $accessRequest->id])->assertForbidden();
        Livewire::test(IamSimulator::class)->assertForbidden();
    }

    public function test_admin_cannot_self_approve_access_request_or_escalate_to_super_admin_role(): void
    {
        $this->admin->givePermissionTo('iam.manage');

        $superAdminRole = Role::where('name', 'SUPER-ADMIN')->firstOrFail();
        $userRole = Role::where('name', 'USER')->firstOrFail();

        $selfRequest = IamAccessRequest::create([
            'requester_id' => $this->admin->id,
            'request_type' => 'role_assignment',
            'target_type' => 'role',
            'target_id' => $userRole->id,
            'target_name' => 'USER',
            'reason' => 'Self approval attempt',
            'status' => 'pending',
        ]);

        $this->actingAs($this->admin);

        // Self-approval MUST be blocked even if actor has iam.manage
        Livewire::test(IamAccessRequestDetail::class, ['id' => $selfRequest->id])
            ->call('approve')
            ->assertForbidden();

        $selfRequest->refresh();
        $this->assertSame('pending', $selfRequest->status);

        // ADMIN cannot mount or edit SUPER-ADMIN role (strict hierarchy)
        Livewire::test(IamRoleDetail::class, ['id' => $superAdminRole->id])
            ->assertForbidden();

        // ADMIN cannot target SUPER-ADMIN user in user override manager
        Livewire::test(IamUserOverrideManager::class, ['userId' => $this->superAdmin->id])
            ->assertForbidden();
    }

    public function test_verify_password_and_call_is_fail_closed_for_unallowlisted_methods(): void
    {
        $this->actingAs($this->superAdmin);

        // Unallowlisted method must be rejected (403)
        Livewire::test(DummySweetAlertComponent::class)
            ->call('verifyPasswordAndCall', 'SuperSecret!2026', 'dangerousUnlistedMethod', [])
            ->assertForbidden();

        // Allowlisted method executes when password matches
        Livewire::test(DummySweetAlertComponent::class)
            ->call('verifyPasswordAndCall', 'SuperSecret!2026', 'safeAllowedMethod', [])
            ->assertSet('allowedCalled', true);
    }

    public function test_set_property_blocks_non_allowlisted_and_locked_properties(): void
    {
        $this->actingAs($this->superAdmin);

        Livewire::test(DummyCustomTraitsComponent::class)
            ->call('setProperty', 'lockedSecret', 'pwned')
            ->assertForbidden();
    }

    public function test_set_property_allows_explicitly_allowlisted_property(): void
    {
        $this->actingAs($this->superAdmin);

        Livewire::test(DummyCustomTraitsComponent::class)
            ->call('setProperty', 'allowedEditable', 'clean-value')
            ->assertSet('allowedEditable', 'clean-value');
    }

    public function test_page_dinamis_form_blocks_ssrf_and_unallowlisted_field_actions(): void
    {
        $this->actingAs($this->superAdmin);

        $form = Form::create([
            'name' => 'SSRF Guard Form',
            'slug' => 'ssrf-guard-form',
            'status' => Form::STATUS_DRAFT,
            'is_active' => true,
        ]);

        $schemaService = app(FormSchemaService::class);
        $schemaService->upsertStructure($form, [
            [
                'title' => 'Data',
                'fields' => [
                    [
                        'field_key' => 'lookup_target',
                        'input_name' => 'Lookup Target',
                        'input_type' => 'text',
                        'action_buttons' => [
                            [
                                'label' => 'Metadata Probe',
                                'url' => 'http://169.254.169.254/latest/meta-data/',
                                'method' => 'GET',
                                'action_type' => 'fill_input',
                            ],
                        ],
                    ],
                ],
            ],
        ], $this->superAdmin->id);
        $schemaService->publishVersion($form->fresh(), $this->superAdmin->id);

        // 1. Unregistered client-supplied URL is rejected with 403 (strict schema allowlist)
        Livewire::test(PageDinamisForm::class, ['slug' => 'ssrf-guard-form'])
            ->call('executeFieldAction', 'http://127.0.0.1:6379/', 'GET', 'fill_input', 'lookup_target')
            ->assertForbidden();

        // 2. Even a schema-registered SSRF metadata URL is blocked with 403 by UrlSafetyValidator
        Livewire::test(PageDinamisForm::class, ['slug' => 'ssrf-guard-form'])
            ->call('executeFieldAction', 'http://169.254.169.254/latest/meta-data/', 'GET', 'fill_input', 'lookup_target', [], 'formdata.data.lookup_target')
            ->assertForbidden();
    }

    public function test_table_filter_service_ignores_non_allowlisted_columns_and_sql_injection_keys(): void
    {
        $query = User::query();

        TableFilterService::applyColumnSearch(
            $query,
            [
                'name' => 'Admin',
                "email') OR 1=1 --" => 'hack',
                'password' => 'secret',
            ],
            [
                ['key' => 'name', 'type' => 'text', 'field' => 'name'],
            ]
        );

        $sql = $query->toSql();
        $this->assertStringContainsString('name', $sql);
        $this->assertStringNotContainsString('1=1', $sql);
        $this->assertStringNotContainsString('password', $sql);
    }

    public function test_legacy_user_activity_route_redirects_to_unified_audit_stream(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->get('/system/audit/user-activity');

        $response->assertRedirect(route('admin.system.audit.index', [
            'stream' => SystemAuditLog::STREAM_USER_ACTIVITY,
        ]));
    }
}

class DummySweetAlertComponent extends Component
{
    use WithSweetAlert;

    public bool $dangerousCalled = false;

    public bool $allowedCalled = false;

    protected function allowedPasswordConfirmedMethods(): array
    {
        return ['safeAllowedMethod'];
    }

    public function dangerousUnlistedMethod(): void
    {
        $this->dangerousCalled = true;
    }

    public function safeAllowedMethod(): void
    {
        $this->allowedCalled = true;
    }

    public function render(): string
    {
        return '<div>dummy-swal</div>';
    }
}

class DummyCustomTraitsComponent extends Component
{
    use WithCustomTraits;

    #[Locked]
    public string $lockedSecret = 'initial-locked';

    public string $allowedEditable = 'initial';

    protected function allowedSettableProperties(): array
    {
        return ['allowedEditable'];
    }

    public function render(): string
    {
        return '<div>dummy-traits</div>';
    }
}
