<?php

namespace Tests\Feature\Profile;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Jetstream\Http\Livewire\UpdateProfileInformationForm;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserProfileFormRoleVisibilityTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;

    protected User $operatorUser;

    protected User $customerUser;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'SUPER-ADMIN', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'ADMIN', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'MANAGER', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'USER', 'guard_name' => 'web']);

        $this->adminUser = User::factory()->create([
            'name' => 'Admin Profil Test',
            'email' => 'admin.profile@example.com',
            'phone_e164' => '+6281211112222',
            'alamat' => 'Kantor Pusat',
            'status_account' => true,
        ]);
        $this->adminUser->syncRoles(['ADMIN']);

        $this->operatorUser = User::factory()->create([
            'name' => 'Manager Operasional Test',
            'email' => 'manager.ops@example.com',
            'phone_e164' => '+6281233334444',
            'status_account' => true,
        ]);
        $this->operatorUser->syncRoles(['MANAGER']);

        $this->customerUser = User::factory()->create([
            'name' => 'Pengguna Standar Test',
            'email' => 'user.standar@example.com',
            'phone_e164' => '+6281255556666',
            'alamat' => 'Jl. Melati No. 45',
            'status_account' => true,
        ]);
        $this->customerUser->syncRoles(['USER']);
    }

    public function test_non_pelanggan_change_profile_does_not_show_nik_alamat_and_administrative_inputs(): void
    {
        $this->actingAs($this->adminUser);

        // Pastikan model mengidentifikasi user bukan pelanggan
        $this->assertFalse($this->adminUser->isPelanggan());
        $this->assertTrue($this->adminUser->isAdministrativeUser());

        Livewire::actingAs($this->adminUser)
            ->test(UpdateProfileInformationForm::class)
            ->assertSee('Nama Lengkap')
            ->assertSee('Alamat Email')
            ->assertSee('Nomor WhatsApp Resmi')
            ->assertDontSee('Alamat Domisili Lengkap')
            ->assertDontSee('id="state-alamat"', false)
            ->assertDontSee('id="state-keterangan-alamat"', false);
    }

    public function test_operator_change_profile_also_does_not_show_nik_and_domisili_inputs(): void
    {
        $this->actingAs($this->operatorUser);

        $this->assertFalse($this->operatorUser->isPelanggan());
        $this->assertTrue($this->operatorUser->isAdministrativeUser());

        Livewire::actingAs($this->operatorUser)
            ->test(UpdateProfileInformationForm::class)
            ->assertSee('Nama Lengkap')
            ->assertSee('Alamat Email')
            ->assertSee('Nomor WhatsApp Resmi')
            ->assertDontSee('Alamat Domisili Lengkap')
            ->assertDontSee('id="state-alamat"', false)
            ->assertDontSee('id="state-keterangan-alamat"', false);
    }

    public function test_pelanggan_change_profile_does_show_alamat_and_keterangan_alamat(): void
    {
        $this->actingAs($this->customerUser);

        // User adalah pelanggan
        $this->assertTrue($this->customerUser->isPelanggan());
        $this->assertFalse($this->customerUser->isAdministrativeUser());

        Livewire::actingAs($this->customerUser)
            ->test(UpdateProfileInformationForm::class)
            ->assertSee('Alamat Domisili Lengkap')
            ->assertSee('Keterangan Alamat')
            ->assertSee('id="state-alamat"', false)
            ->assertSee('id="state-keterangan-alamat"', false);
    }

    public function test_admin_updating_profile_preserves_existing_nik_and_alamat(): void
    {
        $this->actingAs($this->adminUser);

        Livewire::actingAs($this->adminUser)
            ->test(UpdateProfileInformationForm::class)
            ->set('state.name', 'Admin Profil Updated')
            ->set('state.email', 'admin.updated@example.com')
            ->set('state.phone_e164', '+6281299990000')
            ->call('updateProfileInformation');

        $this->adminUser->refresh();

        $this->assertEquals('Admin Profil Updated', $this->adminUser->name);
        $this->assertEquals('admin.updated@example.com', $this->adminUser->email);
        $this->assertEquals('+6281299990000', $this->adminUser->phone_e164);
        $this->assertEquals('Kantor Pusat', $this->adminUser->alamat);
    }
}
