<?php

declare(strict_types=1);

namespace Tests\Feature\Stage4;

use App\Extensions\DynamicForms\Models\FormSubmission;
use App\Extensions\DynamicForms\Models\FormVersion;
use App\Extensions\DynamicForms\Services\FormReportingService;
use App\Extensions\Workflow\Events\WorkflowTransitioned;
use App\Extensions\Workflow\Models\WorkflowHistory;
use App\Extensions\Workflow\Services\WorkflowEngineService;
use App\Extensions\Workflow\WorkflowExtension;
use App\Livewire\Extensions\Workflow\WorkflowStudio;
use App\Models\DinamisForm\Form;
use App\Models\Iam\IamUserOverride;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Platform\Audit\SystemAuditLog;
use App\Platform\Iam\UnifiedAuthorizationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class Step5WorkflowEngineAndStudioTest extends TestCase
{
    use DatabaseTransactions;

    private function createUserWithRole(string $roleName): User
    {
        $role = Role::firstOrCreate(
            ['name' => $roleName, 'guard_name' => 'web'],
            ['level' => (int) config("platform.role_scale.{$roleName}", 10)]
        );

        $user = User::factory()->create([
            'email_verified_at' => now(),
            'status_account' => 1,
        ]);
        $user->syncRoles([$role->name]);
        app(UnifiedAuthorizationService::class)->invalidateCache($user);

        return $user;
    }

    private function grantOverride(User $user, string $permName): void
    {
        $perm = Permission::firstOrCreate(['name' => $permName, 'guard_name' => 'web']);
        IamUserOverride::updateOrCreate(
            ['user_id' => $user->id, 'permission_id' => $perm->id],
            ['effect' => 'allow', 'is_active' => true, 'reason' => 'Workflow test']
        );
        app(UnifiedAuthorizationService::class)->invalidateCache($user);
    }

    public function test_polymorphic_workflow_lifecycle_guards_mandatory_rejection_note_sla_and_audit(): void
    {
        Event::fake([WorkflowTransitioned::class]);

        $superAdmin = $this->createUserWithRole('SUPER-ADMIN');
        $manager = $this->createUserWithRole('MANAGER');
        $basicUser = $this->createUserWithRole('USER');
        $this->grantOverride($manager, 'workflow.transition');
        $this->grantOverride($basicUser, 'workflow.transition');

        $engine = app(WorkflowEngineService::class);
        $def = $engine->seedDefaultApprovalTemplate($superAdmin, 'wf_test_'.strtolower(Str::random(5)), 'Test Approval');

        $form = Form::factory()->create();
        $version = FormVersion::query()->create([
            'form_id' => $form->id,
            'version_number' => 1,
            'schema_snapshot' => ['sections' => []],
            'published_at' => now(),
            'published_by' => $superAdmin->id,
        ]);
        $submission = FormSubmission::query()->create([
            'reference_number' => 'SUB-'.strtoupper(Str::random(8)),
            'form_id' => $form->id,
            'form_version_id' => $version->id,
            'submitted_by' => $basicUser->id,
            'is_draft' => false,
            'answers' => ['subject' => 'Permohonan Uji'],
            'submitted_at' => now(),
        ]);

        // 1. Initialize polymorphic workflow state on FormSubmission
        $state = $engine->initialize($submission, $def, $basicUser, 'Pengajuan awal');
        $this->assertSame('draft', $state->currentStatus->key);
        $this->assertSame(1, WorkflowHistory::where('workflow_state_id', $state->id)->count());

        // 2. USER submits Draft -> In Review (sets 48h SLA)
        $submitTrans = $def->transitions()->where('name', 'Ajukan Peninjauan')->firstOrFail();
        $state = $engine->transition($submission, $submitTrans, $basicUser);
        $this->assertSame('in_review', $state->currentStatus->key);
        $this->assertNotNull($state->sla_due_at);
        $this->assertFalse($state->isOverdue());

        // 3. USER cannot approve (restricted to SUPER-ADMIN/ADMIN/MANAGER)
        $approveTrans = $def->transitions()->where('name', 'Setujui Pengajuan')->firstOrFail();
        $this->expectException(AuthorizationException::class);
        try {
            $engine->transition($state, $approveTrans, $basicUser);
        } finally {
            // 4. MANAGER rejecting WITHOUT note fails ValidationException
            $rejectTrans = $def->transitions()->where('name', 'Tolak & Minta Revisi')->firstOrFail();
            $rejectedWithoutNote = false;
            try {
                $engine->transition($state, $rejectTrans, $manager, '');
            } catch (ValidationException) {
                $rejectedWithoutNote = true;
            }
            $this->assertTrue($rejectedWithoutNote);

            // 5. MANAGER rejecting WITH note succeeds
            $state = $engine->transition($state, $rejectTrans, $manager, 'Lampiran KTP belum terbaca jelas.');
            $this->assertSame('rejected', $state->currentStatus->key);
            $this->assertTrue($state->is_rejected);
            $this->assertSame('Lampiran KTP belum terbaca jelas.', $state->rejection_note);

            // 6. Resubmit -> MANAGER approves
            $resubmitTrans = $def->transitions()->where('name', 'Ajukan Ulang Setelah Revisi')->firstOrFail();
            $state = $engine->transition($state, $resubmitTrans, $basicUser, 'Sudah diperbaiki.');
            $state = $engine->transition($state, $approveTrans, $manager, 'Lengkap dan disetujui.');
            $this->assertSame('approved', $state->currentStatus->key);
            $this->assertFalse($state->is_rejected);
            $this->assertNull($state->sla_due_at);

            // 7. Immutable history + FormReportingService aggregation + Audit STREAM_WORKFLOW
            $this->assertSame(5, WorkflowHistory::where('workflow_state_id', $state->id)->count());
            $report = app(FormReportingService::class)->summary($form);
            $this->assertSame(1, $report['by_workflow_status']['Disetujui'] ?? 0);

            $this->assertTrue(
                SystemAuditLog::query()->where('stream', SystemAuditLog::STREAM_WORKFLOW)->where('action', 'workflow.transitioned')->exists()
            );
            Event::assertDispatched(WorkflowTransitioned::class);
        }
    }

    public function test_workflow_studio_livewire_and_tier1_isolation(): void
    {
        $ext = new WorkflowExtension;
        $this->assertSame('workflow', $ext->key());
        $this->assertNotEmpty($ext->permissions());

        $superAdmin = $this->createUserWithRole('SUPER-ADMIN');
        $basicUser = $this->createUserWithRole('USER');

        // Unauthorized user blocked
        $this->actingAs($basicUser)
            ->get(route('admin.system.workflows.index'))
            ->assertForbidden();

        // Authorized SUPER-ADMIN creates workflow & seeds standard template
        Livewire::actingAs($superAdmin)
            ->test(WorkflowStudio::class, ['forceDeferInTests' => true])
            ->assertSet('readyToLoad', false)
            ->call('loadDataInit')
            ->assertSet('readyToLoad', true)
            ->call('seedStandardWorkflow')
            ->assertSee('Persetujuan Dokumen');

        // Tier-1 toggle disables Workflow engine cleanly
        config()->set('platform.extensions.workflow.enabled', false);
        $this->assertFalse(app(WorkflowEngineService::class)->isEnabled($superAdmin));
    }
}
