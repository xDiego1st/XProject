<?php

declare(strict_types=1);

namespace Tests\Feature\Stage4;

use App\Extensions\DynamicForms\Models\FormSubmission;
use App\Extensions\DynamicForms\Models\FormVersion;
use App\Extensions\DynamicForms\Services\FormReportingService;
use App\Extensions\DynamicForms\Services\FormSubmissionService;
use App\Extensions\Workflow\Events\WorkflowTransitioned;
use App\Extensions\Workflow\Models\WorkflowDefinition;
use App\Extensions\Workflow\Models\WorkflowHistory;
use App\Extensions\Workflow\Services\WorkflowEngineService;
use App\Extensions\Workflow\WorkflowExtension;
use App\Helpers\StatusHelper;
use App\Livewire\Extensions\DynamicForms\FormSubmissions;
use App\Livewire\Partials\Sidebar;
use App\Livewire\System\DinamisForm\Service\ServiceStatusManager;
use App\Models\DinamisForm\Form;
use App\Models\DinamisForm\FormStatus;
use App\Models\Iam\IamUserOverride;
use App\Models\NotificationDelivery;
use App\Models\Permission;
use App\Models\Role;
use App\Models\ServiceCatalog;
use App\Models\User;
use App\Platform\Audit\SystemAuditLog;
use App\Platform\Iam\UnifiedAuthorizationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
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

    public function test_standalone_workflow_studio_is_removed_and_service_sop_drives_submission_approvals(): void
    {
        $ext = new WorkflowExtension;
        $this->assertSame('workflow', $ext->key());
        $this->assertNotEmpty($ext->permissions());
        $this->assertSame([], $ext->sidebarItems());

        $superAdmin = $this->createUserWithRole('SUPER-ADMIN');
        $admin = $this->createUserWithRole('ADMIN');
        $basicUser = $this->createUserWithRole('USER');
        $this->grantOverride($admin, 'forms.submissions.view');
        $this->grantOverride($admin, 'forms.submissions.manage');
        $this->grantOverride($admin, 'workflow.transition');
        $this->grantOverride($basicUser, 'workflow.transition');

        // Standalone Workflow Studio route and sidebar menu are removed
        $this->assertFalse(Route::has('admin.system.workflows.index'));
        $this->actingAs($superAdmin)
            ->get('/system/workflows')
            ->assertNotFound();

        $sidebarHtml = Livewire::actingAs($superAdmin)
            ->test(Sidebar::class)
            ->assertOk()
            ->html();
        $this->assertStringNotContainsString('Workflow Studio', $sidebarHtml);

        // Configure a Service's SOP stages via ServiceStatusManager (Satu Pintu)
        $form = Form::factory()->create(['created_by' => $superAdmin->id]);
        FormVersion::query()->create([
            'form_id' => $form->id,
            'version_number' => 1,
            'schema_snapshot' => ['sections' => []],
            'published_at' => now(),
            'published_by' => $superAdmin->id,
        ]);
        $service = ServiceCatalog::create([
            'name' => 'Layanan Izin Terpadu '.Str::random(4),
            'type' => 'layanan',
            'form_id' => $form->id,
            'is_active' => true,
        ]);

        Livewire::actingAs($superAdmin)
            ->test(ServiceStatusManager::class, ['id' => $service->id])
            ->assertOk()
            ->call('createStatus')
            ->set('statusKey', 'VERIFIKASI_KHUSUS')
            ->set('statusCategory', 'diproses')
            ->set('statusLabel', 'Verifikasi Khusus')
            ->set('statusDesc', 'Tahap pemeriksaan dokumen khusus.')
            ->set('statusColor', 'info')
            ->set('statusIcon', 'fas fa-user-check')
            ->set('statusOrder', 2)
            ->set('statusSlaHours', 12)
            ->set('statusAllowedRoles', ['ADMIN'])
            ->set('statusRequiresNote', false)
            ->call('saveStatus')
            ->assertHasNoErrors();

        $rejectFormStatus = FormStatus::where('form_id', $form->id)->where('key', 'DITOLAK')->firstOrFail();
        $rejectFormStatus->update([
            'allowed_roles' => ['ADMIN'],
            'requires_note' => true,
        ]);
        app(WorkflowEngineService::class)->syncFormSopDefinition((int) $form->id, $superAdmin);

        $syncedDef = WorkflowDefinition::where('key', 'sop_form_'.$form->id)->first();
        $this->assertNotNull($syncedDef);

        // Submitting via FormSubmissionService auto-initializes the Service SOP initial stage (diajukan)
        $submission = app(FormSubmissionService::class)->submit($form, [], $basicUser);
        $state = $submission->workflowState();
        $this->assertNotNull($state);
        $this->assertSame('diajukan', $state->currentStatus->key);

        // USER cannot transition to DITOLAK (restricted to ADMIN)
        $rejectTransition = $syncedDef->transitions()
            ->where('from_status_id', $state->current_status_id)
            ->where('name', 'Ditolak')
            ->firstOrFail();

        $userBlocked = false;
        try {
            app(WorkflowEngineService::class)->transition($submission, $rejectTransition, $basicUser, 'Coba tolak');
        } catch (AuthorizationException) {
            $userBlocked = true;
        }
        $this->assertTrue($userBlocked);

        // ADMIN in FormSubmissions modal must provide mandatory note for DITOLAK
        Livewire::actingAs($admin)
            ->test(FormSubmissions::class, ['id' => $form->id])
            ->call('inspectSubmission', $submission->id)
            ->set('selectedTransitionId', (string) $rejectTransition->id)
            ->set('transitionNote', '')
            ->call('executeSopTransition')
            ->assertHasErrors(['transitionNote'])
            ->set('transitionNote', 'Dokumen lampiran tidak lengkap.')
            ->call('executeSopTransition')
            ->assertHasNoErrors()
            ->assertDispatched('toastMagic');

        $updatedState = $submission->workflowState();
        $this->assertSame('ditolak', $updatedState?->currentStatus?->key);
        $this->assertTrue((bool) $updatedState?->is_rejected);
        $this->assertSame('Dokumen lampiran tidak lengkap.', $updatedState?->rejection_note);

        // Tier-1 toggle disables Workflow engine cleanly
        config()->set('platform.extensions.workflow.enabled', false);
        $this->assertFalse(app(WorkflowEngineService::class)->isEnabled($superAdmin));
    }

    public function test_sop_transition_rules_enforce_allowed_from_keys_requester_cancel_revision_lock_and_applicant_notifications(): void
    {
        Queue::fake();

        $superAdmin = $this->createUserWithRole('SUPER-ADMIN');
        $admin = $this->createUserWithRole('ADMIN');
        $requester = $this->createUserWithRole('USER'); // Plain requester without workflow.transition
        $this->grantOverride($admin, 'workflow.transition');

        $form = Form::factory()->create(['created_by' => $superAdmin->id]);
        FormVersion::query()->create([
            'form_id' => $form->id,
            'version_number' => 1,
            'schema_snapshot' => ['sections' => []],
            'published_at' => now(),
            'published_by' => $superAdmin->id,
        ]);

        StatusHelper::seedDefaultStatusesForForm((int) $form->id);

        // Add revision-enabled status and silent internal status
        FormStatus::query()->create([
            'form_id' => $form->id,
            'key' => 'PERLU_REVISI',
            'category' => 'cancel',
            'label' => 'Perlu Revisi',
            'desc' => 'Pemohon diminta melengkapi berkas.',
            'color' => 'warning',
            'icon' => 'fas fa-edit',
            'order' => 5,
            'sla_hours' => 48,
            'allowed_roles' => ['ADMIN'],
            'requires_note' => true,
            'allowed_from_keys' => ['DIAJUKAN', 'DIVERIFIKASI'],
            'allow_requester' => false,
            'allow_revision' => true,
            'notify_applicant' => true,
        ]);

        FormStatus::query()->create([
            'form_id' => $form->id,
            'key' => 'KOORDINASI_INTERNAL',
            'category' => 'diproses',
            'label' => 'Koordinasi Internal',
            'desc' => 'Tahap internal petugas tanpa notifikasi pemohon.',
            'color' => 'secondary',
            'icon' => 'fas fa-comments',
            'order' => 3,
            'sla_hours' => 12,
            'allowed_roles' => ['ADMIN'],
            'requires_note' => false,
            'allowed_from_keys' => ['DIAJUKAN', 'DIVERIFIKASI'],
            'allow_requester' => false,
            'allow_revision' => false,
            'notify_applicant' => false,
        ]);

        $engine = app(WorkflowEngineService::class);
        $def = $engine->syncFormSopDefinition((int) $form->id, $superAdmin);
        $this->assertNotNull($def);

        // 1. Requester submits #1 -> only Dibatalkan (allow_requester=true from DIAJUKAN) is available to requester
        $sub1 = app(FormSubmissionService::class)->submit($form, [], $requester);
        $state1 = $sub1->workflowState();
        $this->assertNotNull($state1);

        $requesterTransitions = $engine->availableTransitions($state1, $requester);
        $this->assertSame(['dibatalkan'], $requesterTransitions->pluck('toStatus.key')->values()->all());

        // Requester cancels own submission while in DIAJUKAN (must supply note)
        $cancelTrans = $requesterTransitions->firstOrFail();
        $state1 = $engine->transition($sub1, $cancelTrans, $requester, 'Salah memilih layanan.');
        $this->assertSame('dibatalkan', $state1->currentStatus->key);

        // Terminal DIBATALKAN (allow_revision=false) locks FormSubmissionPolicy::update
        $this->assertFalse(Gate::forUser($requester)->allows('update', $sub1->fresh()));

        // 2. Submit #2 -> DIAJUKAN (allow_revision=false) locks update; SUPER-ADMIN executes Diverifikasi (even though allowed_roles=['ADMIN','MANAGER'] has no SUPER-ADMIN)
        $sub2 = app(FormSubmissionService::class)->submit($form, [], $requester);
        $state2 = $sub2->workflowState();
        $this->assertNotNull($state2);
        $this->assertFalse(Gate::forUser($requester)->allows('update', $sub2->fresh()));

        $verifyTrans = $engine->availableTransitions($state2, $superAdmin)
            ->first(static fn ($t): bool => $t->toStatus?->key === 'diverifikasi');
        $this->assertNotNull($verifyTrans);
        $state2 = $engine->transition($sub2, $verifyTrans, $superAdmin, 'Diverifikasi super admin.');
        $this->assertSame('diverifikasi', $state2->currentStatus->key);

        // From DIVERIFIKASI: Dibatalkan (allowed_from_keys=['DIAJUKAN']) MUST NOT exist; Ditolak (['DIAJUKAN','DIVERIFIKASI']) MUST exist
        $fromVerifyKeys = $engine->availableTransitions($state2, $superAdmin)->pluck('toStatus.key')->all();
        $this->assertNotContains('dibatalkan', $fromVerifyKeys);
        $this->assertContains('ditolak', $fromVerifyKeys);

        // Move to SEDANG_DIPROSES -> neither Dibatalkan nor Ditolak may exist
        $processTrans = $engine->availableTransitions($state2, $superAdmin)
            ->first(static fn ($t): bool => $t->toStatus?->key === 'sedang_diproses');
        $this->assertNotNull($processTrans);
        $state2 = $engine->transition($sub2, $processTrans, $superAdmin);
        $fromProcessKeys = $engine->availableTransitions($state2, $superAdmin)->pluck('toStatus.key')->all();
        $this->assertNotContains('dibatalkan', $fromProcessKeys);
        $this->assertNotContains('ditolak', $fromProcessKeys);

        // 3. Submit #3 -> notify_applicant=false sends NO notification; notify_applicant=true sends notification; allow_revision unlocks update & resubmit returns to diajukan
        $sub3 = app(FormSubmissionService::class)->submit($form, [], $requester);
        $state3 = $sub3->workflowState();
        $this->assertNotNull($state3);

        $silentTrans = $engine->availableTransitions($state3, $admin)
            ->first(static fn ($t): bool => $t->toStatus?->key === 'koordinasi_internal');
        $this->assertNotNull($silentTrans);
        $engine->transition($sub3, $silentTrans, $admin);

        $this->assertSame(
            0,
            NotificationDelivery::query()
                ->where('user_id', $requester->id)
                ->where('subject_type', FormSubmission::class)
                ->where('subject_id', (string) $sub3->id)
                ->count()
        );

        // Submit #4 -> move to PERLU_REVISI (notify_applicant=true, allow_revision=true)
        $sub4 = app(FormSubmissionService::class)->submit($form, [], $requester);
        $state4 = $sub4->workflowState();
        $this->assertNotNull($state4);

        $revTrans = $engine->availableTransitions($state4, $admin)
            ->first(static fn ($t): bool => $t->toStatus?->key === 'perlu_revisi');
        $this->assertNotNull($revTrans);
        $engine->transition($sub4, $revTrans, $admin, 'Mohon unggah ulang scan KTP.');

        $this->assertGreaterThan(
            0,
            NotificationDelivery::query()
                ->where('user_id', $requester->id)
                ->where('subject_type', FormSubmission::class)
                ->where('subject_id', (string) $sub4->id)
                ->count()
        );

        // Revision status unlocks FormSubmissionPolicy::update for requester and resubmit returns to diajukan
        $this->assertTrue(Gate::forUser($requester)->allows('update', $sub4->fresh()));
        $this->actingAs($requester);
        app(FormSubmissionService::class)->resubmit($sub4->fresh(), []);
        $this->assertSame('diajukan', $sub4->workflowState()?->currentStatus?->key);

        // Submit #5 -> move to DITOLAK (allow_revision=false) locks update
        $sub5 = app(FormSubmissionService::class)->submit($form, [], $requester);
        $state5 = $sub5->workflowState();
        $this->assertNotNull($state5);
        $rejectTrans = $engine->availableTransitions($state5, $admin)
            ->first(static fn ($t): bool => $t->toStatus?->key === 'ditolak');
        $this->assertNotNull($rejectTrans);
        $engine->transition($sub5, $rejectTrans, $admin, 'Tidak memenuhi persyaratan.');
        $this->assertFalse(Gate::forUser($requester)->allows('update', $sub5->fresh()));
    }
}
