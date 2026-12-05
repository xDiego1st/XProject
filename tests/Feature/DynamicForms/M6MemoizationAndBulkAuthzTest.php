<?php

declare(strict_types=1);

namespace Tests\Feature\DynamicForms;

use App\Extensions\DynamicForms\DynamicFormsExtension;
use App\Extensions\DynamicForms\Models\FormSubmission;
use App\Extensions\DynamicForms\Models\FormVersion;
use App\Jobs\Tracked\BulkLogicActionJob;
use App\Livewire\Extensions\DynamicForms\FormSubmissions;
use App\Models\DinamisForm\Form;
use App\Models\User;
use App\Platform\Iam\UnifiedAuthorizationService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class M6MemoizationAndBulkAuthzTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        foreach ([
            'forms.view',
            'forms.submissions.view',
            'forms.submissions.manage',
            'forms.submissions.export',
        ] as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        app(DynamicFormsExtension::class)->boot();
        app(UnifiedAuthorizationService::class)->invalidateAllCache();
    }

    public function test_user_highest_role_level_memoizes_across_gate_checks_and_invalidates_on_role_mutations(): void
    {
        $user = User::factory()->create(['status_account' => 1]);
        $user->syncRoles(['USER']);

        $fresh = $user->fresh('roles');
        $this->assertNotNull($fresh);

        // Warm Gate permissions cache once so we isolate role-relation queries on repeated checks
        Gate::forUser($fresh)->allows('forms.view');

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->assertSame(10, $fresh->highestRoleLevel());
        $this->assertFalse($fresh->isAdministrativeUser());
        Gate::forUser($fresh)->allows('forms.view');
        Gate::forUser($fresh)->allows('forms.submissions.view');
        $this->assertSame(10, $fresh->highestRoleLevel());
        $this->assertFalse($fresh->isAdministrativeUser());

        $roleQueries = collect(DB::getQueryLog())
            ->filter(static fn (array $entry): bool => str_contains((string) ($entry['query'] ?? ''), 'model_has_roles'))
            ->count();
        DB::disableQueryLog();

        $this->assertSame(0, $roleQueries, 'Repeated highestRoleLevel/isAdministrativeUser checks must not re-query model_has_roles.');

        $fresh->syncRoles(['ADMIN']);
        $this->assertSame(80, $fresh->highestRoleLevel());
        $this->assertTrue($fresh->isAdministrativeUser());

        $fresh->assignRole('SUPER-ADMIN');
        $this->assertSame(100, $fresh->highestRoleLevel());

        $fresh->removeRole('SUPER-ADMIN');
        $this->assertSame(80, $fresh->highestRoleLevel());
    }

    public function test_form_submissions_bulk_action_rejects_cross_form_ids_and_honors_form_submission_policy_delete(): void
    {
        Queue::fake();

        $manager = User::factory()->create(['status_account' => 1]);
        $manager->assignRole('SUPER-ADMIN');

        $formA = Form::factory()->create(['created_by' => $manager->id]);
        $versionA = FormVersion::create([
            'form_id' => $formA->id,
            'version_number' => 1,
            'schema_snapshot' => ['sections' => []],
            'published_at' => now(),
            'published_by' => $manager->id,
        ]);

        $formB = Form::factory()->create(['created_by' => $manager->id]);
        $versionB = FormVersion::create([
            'form_id' => $formB->id,
            'version_number' => 1,
            'schema_snapshot' => ['sections' => []],
            'published_at' => now(),
            'published_by' => $manager->id,
        ]);

        $submissionA = FormSubmission::create([
            'reference_number' => 'SUB-A-001',
            'form_id' => $formA->id,
            'form_version_id' => $versionA->id,
            'submitted_by' => $manager->id,
            'is_draft' => false,
            'answers' => [],
            'submitted_at' => now(),
        ]);

        $submissionB = FormSubmission::create([
            'reference_number' => 'SUB-B-001',
            'form_id' => $formB->id,
            'form_version_id' => $versionB->id,
            'submitted_by' => $manager->id,
            'is_draft' => false,
            'answers' => [],
            'submitted_at' => now(),
        ]);

        // 1. Manager on Form A selects both Submission A and cross-form Submission B -> only Submission A is queued
        Livewire::actingAs($manager)
            ->test(FormSubmissions::class, ['id' => $formA->id])
            ->set('bulkAction', 'delete')
            ->set('selected', [(string) $submissionA->id, (string) $submissionB->id])
            ->call('bulkButton')
            ->assertDispatched('toastMagic', status: 'success');

        Queue::assertPushed(BulkLogicActionJob::class, static function (BulkLogicActionJob $job) use ($submissionA, $submissionB): bool {
            return $job->modelClass === FormSubmission::class
                && $job->action === 'delete'
                && in_array($submissionA->id, $job->ids, true)
                && ! in_array($submissionB->id, $job->ids, true);
        });

        // 2. Viewer with only `forms.submissions.view` (no `forms.submissions.manage`) respects FormSubmissionPolicy::delete:
        // own submission allowed, other user's submission denied.
        Queue::fake();
        $viewerRole = Role::firstOrCreate(['name' => 'VIEWER_LIMITED', 'guard_name' => 'web'], ['level' => 30]);
        $viewerRole->syncPermissions(['forms.submissions.view']);

        $viewer = User::factory()->create(['status_account' => 1]);
        $viewer->syncRoles(['VIEWER_LIMITED']);
        app(UnifiedAuthorizationService::class)->invalidateCache($viewer);

        $otherOwner = User::factory()->create(['status_account' => 1]);
        $otherOwner->syncRoles(['USER']);

        $viewerOwnSubmission = FormSubmission::create([
            'reference_number' => 'SUB-OWN-001',
            'form_id' => $formA->id,
            'form_version_id' => $versionA->id,
            'submitted_by' => $viewer->id,
            'is_draft' => false,
            'answers' => [],
            'submitted_at' => now(),
        ]);

        $otherUserSubmission = FormSubmission::create([
            'reference_number' => 'SUB-OTHER-001',
            'form_id' => $formA->id,
            'form_version_id' => $versionA->id,
            'submitted_by' => $otherOwner->id,
            'is_draft' => false,
            'answers' => [],
            'submitted_at' => now(),
        ]);

        // Selecting ONLY another user's submission must be denied and push 0 jobs
        Livewire::actingAs($viewer)
            ->test(FormSubmissions::class, ['id' => $formA->id])
            ->set('bulkAction', 'delete')
            ->set('selected', [(string) $otherUserSubmission->id])
            ->call('bulkButton')
            ->assertDispatched('toastMagic', status: 'warning', title: 'Akses Ditolak');

        Queue::assertNotPushed(BulkLogicActionJob::class);

        // Selecting BOTH own and other's submission queues ONLY own submission
        Livewire::actingAs($viewer)
            ->test(FormSubmissions::class, ['id' => $formA->id])
            ->set('bulkAction', 'delete')
            ->set('selected', [(string) $viewerOwnSubmission->id, (string) $otherUserSubmission->id])
            ->call('bulkButton')
            ->assertDispatched('toastMagic', status: 'success');

        Queue::assertPushed(BulkLogicActionJob::class, static function (BulkLogicActionJob $job) use ($viewerOwnSubmission, $otherUserSubmission): bool {
            return in_array($viewerOwnSubmission->id, $job->ids, true)
                && ! in_array($otherUserSubmission->id, $job->ids, true);
        });
    }
}
