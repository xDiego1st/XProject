<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use App\Models\Backup;
use App\Models\DinamisForm\Form;
use App\Models\DinamisForm\FormAnswer;
use App\Models\DinamisForm\FormStatus;
use App\Models\LetterFormat;
use App\Models\Notification;
use App\Models\ServiceCatalog;
use App\Models\ShortUrl;
use App\Models\User;
use App\Models\WebSettings;
use App\Platform\Announcements\SystemAnnouncement;
use Database\Factories\Extensions\OrganizationScope\Models\OrganizationUnitFactory;
use Database\Factories\Extensions\Workflow\Models\WorkflowDefinitionFactory;
use Database\Factories\Extensions\Workflow\Models\WorkflowStatusFactory;
use Database\Factories\Platform\Settings\WebSettingsFactory as PlatformWebSettingsFactory;
use Database\Factories\System\IpBlacklistFactory;
use Database\Factories\WebSettingsFactory;
use Database\Seeders\DemoSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SystemBootstrapSeeder;
use Database\Seeders\UsersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SeederIsolationAndFactoriesTest extends TestCase
{
    use RefreshDatabase;

    public function test_system_bootstrap_seeder_is_idempotent_and_never_overwrites_existing_web_settings(): void
    {
        $this->seed(SystemBootstrapSeeder::class);

        WebSettings::set('Site Name', 'Custom Portal Instansi', 'string', 'branding', true);
        WebSettings::set('Phone', '628999888777', 'string', 'contact', true);

        // Re-run SystemBootstrapSeeder in a simulated production environment
        $originalEnv = $this->app->environment();
        $this->app->detectEnvironment(static fn (): string => 'production');
        try {
            $this->app->make(SystemBootstrapSeeder::class)->run();
        } finally {
            $this->app->detectEnvironment(static fn (): string => $originalEnv);
        }

        $this->assertSame('Custom Portal Instansi', WebSettings::get('Site Name'));
        $this->assertSame('628999888777', WebSettings::get('Phone'));
        $this->assertSame('6281234567890', WebSettings::get('whatsapp'));
    }

    public function test_demo_seeder_skips_in_production_without_force(): void
    {
        $this->seed(SystemBootstrapSeeder::class);

        $userCountBefore = User::count();
        $formCountBefore = Form::count();
        $serviceCountBefore = ServiceCatalog::count();
        $letterFormatCountBefore = LetterFormat::count();

        $originalEnv = $this->app->environment();
        $this->app->detectEnvironment(static fn (): string => 'production');
        try {
            $this->app->make(DemoSeeder::class)->run();
        } finally {
            $this->app->detectEnvironment(static fn (): string => $originalEnv);
        }

        $this->assertSame($userCountBefore, User::count());
        $this->assertSame($formCountBefore, Form::count());
        $this->assertSame($serviceCountBefore, ServiceCatalog::count());
        $this->assertSame($letterFormatCountBefore, LetterFormat::count());
    }

    public function test_users_seeder_never_overwrites_existing_user_passwords_or_profile_attributes(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $customSecret = 'Unique-Operator-Secret-#2026!';
        $existingAdmin = User::factory()->create([
            'name' => 'Custom Admin Name',
            'username' => 'custom_admin_handle',
            'email' => 'admin@example.com',
            'password' => Hash::make($customSecret),
            'status_account' => 1,
        ]);
        $existingAdmin->syncRoles(['ADMIN']);
        $originalHash = (string) $existingAdmin->password;

        $this->seed(UsersSeeder::class);

        $reloaded = $existingAdmin->fresh();
        $this->assertNotNull($reloaded);
        $this->assertSame($originalHash, (string) $reloaded->password);
        $this->assertTrue(Hash::check($customSecret, (string) $reloaded->password));
        $this->assertSame('Custom Admin Name', $reloaded->name);
        $this->assertSame('custom_admin_handle', $reloaded->username);
    }

    public function test_all_active_factories_create_schema_valid_records(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $user = User::factory()->create();
        $backup = Backup::factory()->create(['created_by' => $user->id]);
        $form = Form::factory()->create(['created_by' => $user->id, 'updated_by' => $user->id]);
        $formStatus = FormStatus::factory()->create(['form_id' => $form->id]);
        $formAnswer = FormAnswer::factory()->create(['form_id' => $form->id, 'created_by' => $user->id]);
        $wfDef = WorkflowDefinitionFactory::new()->create(['created_by' => $user->id]);
        $wfStatus = WorkflowStatusFactory::new()->create(['workflow_definition_id' => $wfDef->id]);
        $orgUnit = OrganizationUnitFactory::new()->create(['created_by' => $user->id]);
        $letterFormat = LetterFormat::factory()->create();
        $notification = Notification::factory()->create(['user_id' => $user->id]);
        $announcement = SystemAnnouncement::factory()->create(['created_by' => $user->id]);
        $serviceCatalog = ServiceCatalog::factory()->create(['form_id' => $form->id]);
        $shortUrl = ShortUrl::factory()->create(['created_by' => $user->id]);
        $ipBlacklist = IpBlacklistFactory::new()->create(['created_by' => $user->id]);
        $platformSetting = PlatformWebSettingsFactory::new()->create(['updated_by' => $user->id]);
        $legacySetting = WebSettingsFactory::new()->create(['updated_by' => $user->id]);

        $models = [
            $user,
            $backup,
            $form,
            $formStatus,
            $formAnswer,
            $wfDef,
            $wfStatus,
            $orgUnit,
            $letterFormat,
            $notification,
            $announcement,
            $serviceCatalog,
            $shortUrl,
            $ipBlacklist,
            $platformSetting,
            $legacySetting,
        ];

        foreach ($models as $model) {
            $this->assertTrue($model->exists, 'Factory failed to persist '.get_class($model));
        }

        $this->assertIsArray($formStatus->allowed_roles);
        $this->assertIsArray($formStatus->allowed_from_keys);
        $this->assertNotNull($wfStatus->allow_revision);
        $this->assertNotNull($wfStatus->notify_applicant);
    }
}
