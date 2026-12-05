<?php

declare(strict_types=1);

namespace Tests\Feature\Ui;

use App\Livewire\Data\TableUserList;
use App\Livewire\Page\Login\PageNotifikasiList;
use App\Livewire\Page\Login\ProfileSettings;
use App\Livewire\Page\Login\WebSettings;
use App\Livewire\System\AccessKeyManagement\AccessKeyList;
use App\Livewire\System\CloudStorage\Browser\CloudFileBrowser;
use App\Livewire\System\Iam\IamAccessManager;
use App\Livewire\System\Iam\IamAccessRequestList;
use App\Livewire\System\Iam\IamFeatureFlagList;
use App\Livewire\System\Iam\IamPermissionGroupManager;
use App\Livewire\System\Iam\IamPermissionList;
use App\Livewire\System\Iam\IamRoleList;
use App\Livewire\System\Iam\IamSecuritySetting;
use App\Livewire\System\Iam\IamSimulator;
use App\Livewire\System\Iam\IamUserOverrideManager;
use App\Livewire\System\LetterFormat\LetterFormatIndex;
use App\Livewire\System\NotificationCenter;
use App\Livewire\System\Whatsapp\WaTemplateIndex;
use App\Models\User;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use Database\Seeders\IamDefaultSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use Tests\TestCase;

class Stage2ProgressiveDeferredLoadTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(IamDefaultSeeder::class);

        $this->superAdmin = User::factory()->create(['status_account' => true]);
        $this->superAdmin->syncRoles(['SUPER-ADMIN']);
    }

    public function test_heavy_admin_pages_use_progressive_deferred_load_and_render_shimmer_before_hydration(): void
    {
        Auth::login($this->superAdmin);

        $pages = [
            TableUserList::class,
            PageNotifikasiList::class,
            NotificationCenter::class,
            IamAccessManager::class,
            IamRoleList::class,
            IamPermissionList::class,
            IamPermissionGroupManager::class,
            IamUserOverrideManager::class,
            IamFeatureFlagList::class,
            IamAccessRequestList::class,
            IamSimulator::class,
            IamSecuritySetting::class,
            AccessKeyList::class,
            LetterFormatIndex::class,
            WaTemplateIndex::class,
            CloudFileBrowser::class,
            WebSettings::class,
            ProfileSettings::class,
        ];

        foreach ($pages as $componentClass) {
            $traits = class_uses_recursive($componentClass);
            $this->assertContains(
                WithProgressiveDeferredLoad::class,
                $traits,
                "{$componentClass} must use WithProgressiveDeferredLoad."
            );

            // Verify deferred shimmer initial shell renders cleanly without throwing null errors
            Livewire::test($componentClass, ['forceDeferInTests' => true])
                ->assertSet('readyToLoad', false)
                ->assertSeeHtml('wire:init="loadDataInit"')
                ->call('loadDataInit')
                ->assertSet('readyToLoad', true);
        }
    }
}
