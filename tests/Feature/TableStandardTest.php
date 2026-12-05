<?php

namespace Tests\Feature;

use App\Livewire\Data\TableUserList;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TableStandardTest extends TestCase
{
    use DatabaseTransactions;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Gate::before(fn () => true);

        $this->user = User::first() ?? User::factory()->create();
        $role = Role::firstOrCreate(['name' => 'SUPER-ADMIN', 'guard_name' => 'web']);
        $this->user->assignRole($role);
        Auth::login($this->user);
    }

    public function test_table_user_list_renders_standardized_banners(): void
    {
        Livewire::test(TableUserList::class)
            ->set('selected', ['1'])
            ->assertSee('Data Terpilih')
            ->set('withTrash', true)
            ->assertSee('Mode Sampah Aktif')
            ->assertSee('Pulihkan Akun Terpilih')
            ->assertDontSee('Hapus Akun Terpilih');
    }
}
