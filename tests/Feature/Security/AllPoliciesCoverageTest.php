<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Extensions\DynamicForms\Models\FormSubmission;
use App\Extensions\ImportExport\Models\ImportJob;
use App\Extensions\OrganizationScope\Models\OrganizationUnit;
use App\Models\DinamisForm\Form;
use App\Models\DinamisForm\FormAnswer;
use App\Models\Iam\IamUserOverride;
use App\Models\LetterFormat;
use App\Models\Media;
use App\Models\Permission;
use App\Models\ScheduledTaskLog;
use App\Models\ServiceCatalog;
use App\Models\User;
use App\Platform\Iam\IamCacheManager;
use App\Platform\System\Backup\Backup;
use App\Policies\AiAssistantPolicy;
use App\Policies\AuditTrailPolicy;
use App\Policies\BackupPolicy;
use App\Policies\DatabaseMonitorPolicy;
use App\Policies\DocumentGenerationPolicy;
use App\Policies\FormAnswerPolicy;
use App\Policies\FormSubmissionPolicy;
use App\Policies\HealthPolicy;
use App\Policies\ImportJobPolicy;
use App\Policies\LetterFormatPolicy;
use App\Policies\MaintenancePolicy;
use App\Policies\MediaPolicy;
use App\Policies\NotificationCenterPolicy;
use App\Policies\OrganizationUnitPolicy;
use App\Policies\PagePolicy;
use App\Policies\PersonalAccessTokenPolicy;
use App\Policies\QueueMonitorPolicy;
use App\Policies\ReportPolicy;
use App\Policies\ScheduledTaskLogPolicy;
use App\Policies\SchedulerMonitorPolicy;
use App\Policies\SecurityCenterPolicy;
use App\Policies\ServiceCatalogPolicy;
use App\Policies\ShortUrlPolicy;
use App\Policies\SsoOidcPolicy;
use App\Policies\StoragePolicy;
use App\Policies\SystemAnnouncementPolicy;
use App\Policies\SystemManagementPolicy;
use App\Policies\SystemSettingPolicy;
use App\Policies\UserPolicy;
use App\Policies\WebhookPolicy;
use App\Policies\WorkflowPolicy;
use Database\Seeders\IamDefaultSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class AllPoliciesCoverageTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private User $regularUser;

    private User $otherUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(IamDefaultSeeder::class);

        $this->superAdmin = User::factory()->create(['status_account' => true]);
        $this->superAdmin->syncRoles(['SUPER-ADMIN']);

        $this->regularUser = User::factory()->create(['status_account' => true]);
        $this->regularUser->syncRoles(['USER']);

        $this->otherUser = User::factory()->create(['status_account' => true]);
        $this->otherUser->syncRoles(['USER']);
    }

    public function test_all_system_and_module_policies_enforce_super_admin_allow_and_user_deny(): void
    {
        $viewAnyPolicies = [
            AuditTrailPolicy::class,
            BackupPolicy::class,
            DatabaseMonitorPolicy::class,
            DocumentGenerationPolicy::class,
            HealthPolicy::class,
            LetterFormatPolicy::class,
            MaintenancePolicy::class,
            NotificationCenterPolicy::class,
            OrganizationUnitPolicy::class,
            QueueMonitorPolicy::class,
            ReportPolicy::class,
            ScheduledTaskLogPolicy::class,
            SchedulerMonitorPolicy::class,
            SecurityCenterPolicy::class,
            ServiceCatalogPolicy::class,
            ShortUrlPolicy::class,
            StoragePolicy::class,
            SystemAnnouncementPolicy::class,
            SystemManagementPolicy::class,
            SystemSettingPolicy::class,
            WebhookPolicy::class,
            WorkflowPolicy::class,
        ];

        foreach ($viewAnyPolicies as $policyClass) {
            $policy = app($policyClass);
            $this->assertTrue($policy->viewAny($this->superAdmin), "{$policyClass}::viewAny must allow SUPER-ADMIN");
            $this->assertFalse($policy->viewAny($this->regularUser), "{$policyClass}::viewAny must deny regular USER");
        }

        // Explicit manage/export/broadcast boundaries
        $this->assertFalse(app(AuditTrailPolicy::class)->export($this->regularUser));
        $this->assertTrue(app(AuditTrailPolicy::class)->export($this->superAdmin));

        $this->assertFalse(app(BackupPolicy::class)->restore($this->regularUser));
        $this->assertTrue(app(BackupPolicy::class)->restore($this->superAdmin));

        $this->assertFalse(app(DatabaseMonitorPolicy::class)->killConnection($this->regularUser));
        $this->assertTrue(app(DatabaseMonitorPolicy::class)->killConnection($this->superAdmin));

        $this->assertFalse(app(HealthPolicy::class)->manage($this->regularUser));
        $this->assertTrue(app(HealthPolicy::class)->manage($this->superAdmin));

        $this->assertFalse(app(MaintenancePolicy::class)->manage($this->regularUser));
        $this->assertTrue(app(MaintenancePolicy::class)->manage($this->superAdmin));

        $this->assertFalse(app(QueueMonitorPolicy::class)->manage($this->regularUser));
        $this->assertTrue(app(QueueMonitorPolicy::class)->manage($this->superAdmin));

        $this->assertFalse(app(NotificationCenterPolicy::class)->broadcast($this->regularUser));
        $this->assertTrue(app(NotificationCenterPolicy::class)->broadcast($this->superAdmin));

        $this->assertFalse(app(SchedulerMonitorPolicy::class)->manage($this->regularUser));
        $this->assertTrue(app(SchedulerMonitorPolicy::class)->manage($this->superAdmin));

        $this->assertFalse(app(SecurityCenterPolicy::class)->manageSessions($this->regularUser));
        $this->assertTrue(app(SecurityCenterPolicy::class)->manageSessions($this->superAdmin));

        $this->assertFalse(app(StoragePolicy::class)->manage($this->regularUser));
        $this->assertTrue(app(StoragePolicy::class)->manage($this->superAdmin));

        $this->assertFalse(app(SystemManagementPolicy::class)->manage($this->regularUser));
        $this->assertTrue(app(SystemManagementPolicy::class)->manage($this->superAdmin));

        $this->assertFalse(app(SystemSettingPolicy::class)->update($this->regularUser));
        $this->assertTrue(app(SystemSettingPolicy::class)->update($this->superAdmin));

        // Opt-in extensions (SSO OIDC & AI Assistant): fail-closed by default, enforce RBAC when opted in
        $this->assertFalse(app(SsoOidcPolicy::class)->viewAny($this->superAdmin));
        $this->assertFalse(app(AiAssistantPolicy::class)->use($this->superAdmin));

        config()->set('platform.extensions.sso_oidc.enabled', true);
        config()->set('platform.extensions.ai_assistant.enabled', true);
        $this->assertTrue(app(SsoOidcPolicy::class)->viewAny($this->superAdmin));
        $this->assertFalse(app(SsoOidcPolicy::class)->viewAny($this->regularUser));
        $this->assertTrue(app(AiAssistantPolicy::class)->use($this->superAdmin));
        $this->assertFalse(app(AiAssistantPolicy::class)->use($this->regularUser));
    }

    public function test_record_level_and_domain_policies_enforce_ownership_and_fail_closed(): void
    {
        // PagePolicy
        $pagePolicy = app(PagePolicy::class);
        $this->assertFalse($pagePolicy->access($this->regularUser, null)->allowed());
        $this->assertFalse($pagePolicy->access($this->regularUser, 'nonexistent-page-key')->allowed());

        // UserPolicy
        $userPolicy = app(UserPolicy::class);
        $this->assertTrue($userPolicy->view($this->superAdmin, $this->regularUser)->allowed());
        $this->assertFalse($userPolicy->delete($this->regularUser, $this->superAdmin)->allowed());

        // MediaPolicy (fail-closed: requires media.view permission AND owner authorization)
        $media = new Media([
            'model_type' => User::class,
            'model_id' => (string) $this->regularUser->id,
        ]);
        $media->setRelation('model', $this->regularUser);
        $this->assertFalse(app(MediaPolicy::class)->view($this->regularUser, $media));
        $this->assertFalse(app(MediaPolicy::class)->view($this->otherUser, $media));

        $mediaViewPerm = Permission::query()->firstOrCreate(
            ['name' => 'media.view', 'guard_name' => 'web'],
            ['module' => 'media', 'display_name' => 'View Media']
        );
        foreach ([$this->regularUser, $this->otherUser] as $targetUser) {
            IamUserOverride::updateOrCreate(
                ['user_id' => $targetUser->id, 'permission_id' => $mediaViewPerm->id],
                ['effect' => 'allow', 'reason' => 'Test media policy coverage']
            );
            app(IamCacheManager::class)->invalidateUser($targetUser);
        }

        $this->assertTrue(app(MediaPolicy::class)->view($this->regularUser->fresh(), $media));
        $this->assertFalse(app(MediaPolicy::class)->view($this->otherUser->fresh(), $media));
        $this->assertTrue(app(MediaPolicy::class)->download($this->superAdmin, $media));

        // PersonalAccessTokenPolicy
        $token = new PersonalAccessToken([
            'tokenable_type' => User::class,
            'tokenable_id' => $this->regularUser->id,
        ]);
        $this->assertFalse(app(PersonalAccessTokenPolicy::class)->view($this->otherUser, $token));
        $this->assertTrue(app(PersonalAccessTokenPolicy::class)->view($this->superAdmin, $token));

        // ImportJobPolicy
        $importJob = new ImportJob([
            'job_uuid' => (string) Str::uuid(),
            'adapter_key' => 'users',
            'created_by' => $this->regularUser->id,
        ]);
        $this->assertFalse(app(ImportJobPolicy::class)->view($this->otherUser, $importJob));
        $this->assertTrue(app(ImportJobPolicy::class)->view($this->superAdmin, $importJob));

        // ScheduledTaskLogPolicy
        $taskLog = new ScheduledTaskLog(['command_name' => 'model:prune']);
        $this->assertFalse(app(ScheduledTaskLogPolicy::class)->delete($this->regularUser, $taskLog));
        $this->assertTrue(app(ScheduledTaskLogPolicy::class)->delete($this->superAdmin, $taskLog));

        // FormAnswerPolicy & FormSubmissionPolicy
        $form = Form::create(['name' => 'Policy Form', 'slug' => 'policy-form-'.Str::random(6), 'is_active' => true]);
        $answer = FormAnswer::create(['form_id' => $form->id, 'created_by' => $this->regularUser->id, 'answers' => '{}']);
        $this->assertTrue(app(FormAnswerPolicy::class)->view($this->regularUser, $answer));
        $this->assertFalse(app(FormAnswerPolicy::class)->view($this->otherUser, $answer));
        $this->assertTrue(app(FormAnswerPolicy::class)->verify($this->superAdmin, $answer));
        $this->assertFalse(app(FormAnswerPolicy::class)->verify($this->regularUser, $answer));

        $submission = new FormSubmission(['form_id' => $form->id, 'submitted_by' => $this->regularUser->id]);
        $this->assertFalse(app(FormSubmissionPolicy::class)->delete($this->otherUser, $submission));
        $this->assertTrue(app(FormSubmissionPolicy::class)->delete($this->superAdmin, $submission));

        // OrganizationUnit, LetterFormat, ServiceCatalog, Backup record policies
        $this->assertFalse(app(OrganizationUnitPolicy::class)->create($this->regularUser));
        $this->assertTrue(app(OrganizationUnitPolicy::class)->create($this->superAdmin));

        $this->assertFalse(app(LetterFormatPolicy::class)->delete($this->regularUser, new LetterFormat));
        $this->assertTrue(app(LetterFormatPolicy::class)->delete($this->superAdmin, new LetterFormat));

        $this->assertFalse(app(ServiceCatalogPolicy::class)->update($this->regularUser, new ServiceCatalog));
        $this->assertTrue(app(ServiceCatalogPolicy::class)->update($this->superAdmin, new ServiceCatalog));

        $this->assertFalse(app(BackupPolicy::class)->delete($this->regularUser, new Backup));
        $this->assertTrue(app(BackupPolicy::class)->delete($this->superAdmin, new Backup));
    }

    public function test_queue_monitor_and_notification_center_policies_honor_explicit_iam_permissions(): void
    {
        $delegatedUser = User::factory()->create(['status_account' => true]);
        $delegatedUser->syncRoles(['USER']);

        foreach (['system.queue.manage', 'notifications.manage'] as $permName) {
            $perm = Permission::firstOrCreate(['name' => $permName, 'guard_name' => 'web']);
            IamUserOverride::create([
                'user_id' => $delegatedUser->id,
                'permission_id' => $perm->id,
                'effect' => 'allow',
                'is_active' => true,
                'reason' => 'Policy delegation test',
            ]);
        }
        IamCacheManager::invalidateUser($delegatedUser);

        $this->assertTrue(app(QueueMonitorPolicy::class)->viewAny($delegatedUser));
        $this->assertTrue(app(QueueMonitorPolicy::class)->manage($delegatedUser));
        $this->assertTrue(app(NotificationCenterPolicy::class)->viewAny($delegatedUser));
        $this->assertTrue(app(NotificationCenterPolicy::class)->broadcast($delegatedUser));
    }
}
