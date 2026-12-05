<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Extensions\DynamicForms\DynamicFormsExtension;
use App\Livewire\Components\FormBuilderEditor;
use App\Livewire\System\DinamisForm\Service\ServiceStatusManager;
use App\Models\DinamisForm\Form;
use App\Models\DinamisForm\FormStatus;
use App\Models\ServiceCatalog;
use App\Models\User;
use App\Platform\Auth\AuthenticateAttemptGuard;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use ReflectionProperty;
use Tests\TestCase;

class M5SopAndAuthHardeningTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $plainUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        app(DynamicFormsExtension::class)->boot();

        $this->admin = User::factory()->create(['status_account' => 1]);
        $this->admin->assignRole('SUPER-ADMIN');

        $this->plainUser = User::factory()->create(['status_account' => 1]);
        $this->plainUser->assignRole('USER');
    }

    public function test_service_status_manager_locks_sensitive_properties_and_blocks_unauthorized_users(): void
    {
        foreach (['formId', 'isEdit', 'statusIndex', 'editingStatusId'] as $lockedProp) {
            $reflection = new ReflectionProperty(ServiceStatusManager::class, $lockedProp);
            $attributes = array_map(static fn ($attr): string => $attr->getName(), $reflection->getAttributes());
            $this->assertContains('Livewire\\Attributes\\Locked', $attributes, "ServiceStatusManager::\${$lockedProp} must be #[Locked].");
        }

        $form = Form::factory()->create(['created_by' => $this->admin->id]);
        $service = ServiceCatalog::factory()->create(['form_id' => $form->id]);

        Livewire::actingAs($this->plainUser)
            ->test(ServiceStatusManager::class, ['id' => $service->id])
            ->assertForbidden();
    }

    public function test_service_status_manager_rejects_cross_form_idor_on_edit_delete_and_locked_mutation(): void
    {
        $formA = Form::factory()->create(['created_by' => $this->admin->id]);
        $serviceA = ServiceCatalog::factory()->create(['form_id' => $formA->id]);
        $statusA = FormStatus::factory()->create([
            'form_id' => $formA->id,
            'key' => 'STATUS_A',
            'label' => 'Status Form A',
            'order' => 1,
        ]);

        $formB = Form::factory()->create(['created_by' => $this->admin->id]);
        ServiceCatalog::factory()->create(['form_id' => $formB->id]);
        $statusB = FormStatus::factory()->create([
            'form_id' => $formB->id,
            'key' => 'STATUS_B',
            'label' => 'Status Form B',
            'order' => 1,
        ]);

        // Cross-form editStatus must fail with 404 (ModelNotFoundException via where('form_id', $this->formId))
        Livewire::actingAs($this->admin)
            ->test(ServiceStatusManager::class, ['id' => $serviceA->id])
            ->assertOk()
            ->assertSet('formId', $formA->id)
            ->call('editStatus', $statusB->id)
            ->assertStatus(404);

        // Cross-form deleteStatus must fail with 404 and leave Form B status intact
        Livewire::actingAs($this->admin)
            ->test(ServiceStatusManager::class, ['id' => $serviceA->id])
            ->call('deleteStatus', $statusB->id)
            ->assertStatus(404);

        $this->assertDatabaseHas('form_statuses', ['id' => $statusB->id, 'form_id' => $formB->id]);

        // Attempting to tamper with #[Locked] editingStatusId or formId via Livewire update must throw
        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::actingAs($this->admin)
            ->test(ServiceStatusManager::class, ['id' => $serviceA->id])
            ->call('editStatus', $statusA->id)
            ->assertSet('editingStatusId', $statusA->id)
            ->set('editingStatusId', $statusB->id);
    }

    public function test_form_builder_editor_enforces_authorization_locked_props_and_rejects_invalid_or_redos_regex(): void
    {
        foreach (['formId', 'canManage', 'canPublish', 'context', 'inspectingVersionNumber'] as $lockedProp) {
            $reflection = new ReflectionProperty(FormBuilderEditor::class, $lockedProp);
            $attributes = array_map(static fn ($attr): string => $attr->getName(), $reflection->getAttributes());
            $this->assertContains('Livewire\\Attributes\\Locked', $attributes, "FormBuilderEditor::\${$lockedProp} must be #[Locked].");
        }

        Livewire::actingAs($this->plainUser)
            ->test(FormBuilderEditor::class, [
                'formId' => null,
                'canManage' => true,
                'canPublish' => true,
                'context' => 'studio',
            ])
            ->assertForbidden();

        // Reject catastrophic backtracking ReDoS pattern /(a+)+/
        Livewire::actingAs($this->admin)
            ->test(FormBuilderEditor::class, [
                'formId' => null,
                'canManage' => true,
                'canPublish' => true,
                'context' => 'studio',
                'initialName' => 'Regex ReDoS Guard Form',
            ])
            ->call('addField', 0, 'text')
            ->set('sections.0.fields.0.input_name', 'Kode Referensi')
            ->set('sections.0.fields.0.field_key', 'kode_ref')
            ->set('sections.0.fields.0.rules', 'nullable|regex:/(a+)+/')
            ->set('sections.0.fields.0.rules_initial', 'nullable')
            ->call('saveDraftSchema')
            ->assertHasErrors(['sections']);

        // Reject malformed PCRE syntax /[unclosed/
        Livewire::actingAs($this->admin)
            ->test(FormBuilderEditor::class, [
                'formId' => null,
                'canManage' => true,
                'canPublish' => true,
                'context' => 'studio',
                'initialName' => 'Regex Syntax Guard Form',
            ])
            ->call('addField', 0, 'text')
            ->set('sections.0.fields.0.input_name', 'Kode Syntax')
            ->set('sections.0.fields.0.field_key', 'kode_syntax')
            ->set('sections.0.fields.0.rules', 'nullable|regex:/[unclosed/')
            ->set('sections.0.fields.0.rules_initial', 'nullable')
            ->call('saveDraftSchema')
            ->assertHasErrors(['sections']);

        // Valid regex pattern persists cleanly
        Livewire::actingAs($this->admin)
            ->test(FormBuilderEditor::class, [
                'formId' => null,
                'canManage' => true,
                'canPublish' => true,
                'context' => 'studio',
                'initialName' => 'Valid Regex Form',
            ])
            ->call('addField', 0, 'text')
            ->set('sections.0.fields.0.input_name', 'Kode Valid')
            ->set('sections.0.fields.0.field_key', 'kode_valid')
            ->set('sections.0.fields.0.rules', 'nullable|regex:/^REF-[0-9]{4}$/')
            ->set('sections.0.fields.0.rules_initial', 'nullable')
            ->call('saveDraftSchema')
            ->assertHasNoErrors()
            ->assertDispatched('form-builder-saved');
    }

    public function test_form_builder_editor_rejects_quantified_alternation_redos_and_allows_unquantified_alternation(): void
    {
        // Reject quantified alternation group /(a|a)+/ (catastrophic backtracking risk)
        Livewire::actingAs($this->admin)
            ->test(FormBuilderEditor::class, [
                'formId' => null,
                'canManage' => true,
                'canPublish' => true,
                'context' => 'studio',
                'initialName' => 'Quantified Alternation ReDoS Form',
            ])
            ->call('addField', 0, 'text')
            ->set('sections.0.fields.0.input_name', 'Alternation ReDoS')
            ->set('sections.0.fields.0.field_key', 'alt_redos')
            ->set('sections.0.fields.0.rules', 'nullable|regex:/(a|a)+/')
            ->set('sections.0.fields.0.rules_initial', 'nullable')
            ->call('saveDraftSchema')
            ->assertHasErrors(['sections']);

        // Allow safe unquantified alternation group /^(a|b)$/
        Livewire::actingAs($this->admin)
            ->test(FormBuilderEditor::class, [
                'formId' => null,
                'canManage' => true,
                'canPublish' => true,
                'context' => 'studio',
                'initialName' => 'Safe Alternation Form',
            ])
            ->call('addField', 0, 'text')
            ->set('sections.0.fields.0.input_name', 'Alternation Aman')
            ->set('sections.0.fields.0.field_key', 'alt_safe')
            ->set('sections.0.fields.0.rules', 'nullable|regex:/^(a|b)$/')
            ->set('sections.0.fields.0.rules_initial', 'nullable')
            ->call('saveDraftSchema')
            ->assertHasNoErrors()
            ->assertDispatched('form-builder-saved');
    }

    public function test_authenticate_attempt_guard_executes_dummy_hash_check_on_unknown_or_ineligible_users(): void
    {
        $guard = app(AuthenticateAttemptGuard::class);

        // Warm static dummy timing hash using the real HashManager before spying on Hash::check()
        $this->assertNull($guard->attemptWeb('warmup-'.uniqid().'@example.com', 'WarmupPass123!'));

        Hash::partialMock()
            ->shouldReceive('check')
            ->twice()
            ->andReturn(false);

        $webResult = $guard->attemptWeb('unknown-user-'.uniqid().'@example.com', 'WrongPassword123!');
        $this->assertNull($webResult);

        $apiResult = $guard->attemptApi('unknown-api-'.uniqid().'@example.com', 'WrongPassword123!');
        $this->assertFalse($apiResult['ok']);
        $this->assertSame(401, $apiResult['status']);
        $this->assertSame(AuthenticateAttemptGuard::GENERIC_FAILURE_MESSAGE, $apiResult['message']);
    }
}
