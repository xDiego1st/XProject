<?php

namespace Tests\Feature\System;

use App\Livewire\System\Iam\IamSecuritySetting;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

class IamSecuritySettingBlueprintTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        (new RolesAndPermissionsSeeder)->run();

        $this->superAdmin = User::firstOrCreate(
            ['username' => 'superadmin_iam_test'],
            [
                'name' => 'Super Admin IAM Test',
                'email' => 'superadmin_iam_test@example.com',
                'password' => bcrypt('password'),
            ]
        );
        $this->superAdmin->syncRoles(['SUPER-ADMIN']);
    }

    public function test_iam_security_renders_reusable_blueprint_button_and_dropdown(): void
    {
        $this->actingAs($this->superAdmin);

        Livewire::test(IamSecuritySetting::class)
            ->assertSee('Pilih Blueprint')
            ->assertSee('High-Security Enterprise')
            ->assertSee('Balanced Standard')
            ->assertSee('Flexible Dev Mode')
            ->assertSee('Simpan Konfigurasi');
    }

    public function test_applying_blueprints_updates_posture_and_thresholds(): void
    {
        $this->actingAs($this->superAdmin);

        Livewire::test(IamSecuritySetting::class)
            ->call('applyPreset', 'enterprise')
            ->assertSet('minPasswordLength', 10)
            ->assertSet('require2fa', true)
            ->assertDispatched('toastMagic', status: 'info')
            ->call('applyPreset', 'flexible')
            ->assertSet('minPasswordLength', 8)
            ->assertSet('require2fa', false)
            ->assertDispatched('toastMagic', status: 'info');
    }
}
