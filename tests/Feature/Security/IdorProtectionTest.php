<?php

namespace Tests\Feature\Security;

use App\Livewire\System\DeviceManagement\DeviceList;
use App\Livewire\System\Storage\TableStorageLogs;
use App\Models\DinamisForm\Form;
use App\Models\DinamisForm\FormAnswer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class IdorProtectionTest extends TestCase
{
    use RefreshDatabase;

    protected User $userA;

    protected User $userB;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'SUPER-ADMIN', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'ADMINISTRATOR', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'USER', 'guard_name' => 'web']);

        $this->userA = User::factory()->create();
        $this->userA->assignRole('USER');

        $this->userB = User::factory()->create();
        $this->userB->assignRole('USER');

        $this->admin = User::factory()->create();
        $this->admin->assignRole('SUPER-ADMIN');
    }

    public function test_citizen_cannot_view_another_citizens_form_answer(): void
    {
        $form = Form::create([
            'name' => 'Form Survei Sanitasi',
            'slug' => 'survei-sanitasi-idor-test',
            'is_active' => true,
        ]);

        $answer = FormAnswer::create([
            'form_id' => $form->id,
            'created_by' => $this->userA->id,
            'answers' => json_encode(['nama' => 'User A Secret']),
        ]);

        // User B attempts to access User A's answer
        Sanctum::actingAs($this->userB);

        $response = $this->getJson("/api/forms/{$form->slug}/detail/{$answer->id}");
        $response->assertStatus(403);

        // User A (owner) can access their own answer
        Sanctum::actingAs($this->userA);
        $responseSuccess = $this->getJson("/api/forms/{$form->slug}/detail/{$answer->id}");
        $responseSuccess->assertStatus(200);
    }

    public function test_citizen_cannot_delete_another_citizens_form_answer(): void
    {
        $form = Form::create([
            'name' => 'Form Survei Sanitasi',
            'slug' => 'survei-sanitasi-delete-test',
            'is_active' => true,
        ]);

        $answer = FormAnswer::create([
            'form_id' => $form->id,
            'created_by' => $this->userA->id,
            'answers' => json_encode(['nama' => 'User A Secret']),
        ]);

        // User B attempts to delete User A's answer
        Sanctum::actingAs($this->userB);
        $response = $this->deleteJson("/api/forms/{$form->slug}/delete/{$answer->id}");
        $response->assertStatus(403);

        // Confirm record still exists in database
        $this->assertDatabaseHas('form_answers', ['id' => $answer->id]);
    }

    public function test_non_superadmin_cannot_delete_storage_files(): void
    {
        // Citizen attempting to invoke confirmDeleteFile on TableStorageLogs
        $this->actingAs($this->userA);

        Livewire::test(TableStorageLogs::class)
            ->call('confirmDeleteFile', ['hash' => 'dummyhash', 'category' => 'log'])
            ->assertStatus(403);
    }

    public function test_device_list_prevents_session_termination_idor_and_hierarchy_bypass(): void
    {
        DB::table('sessions')->insert([
            [
                'id' => 'sess-user-a',
                'user_id' => $this->userA->id,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'UserAAgent',
                'payload' => base64_encode('a'),
                'last_activity' => time(),
            ],
            [
                'id' => 'sess-user-b',
                'user_id' => $this->userB->id,
                'ip_address' => '127.0.0.2',
                'user_agent' => 'UserBAgent',
                'payload' => base64_encode('b'),
                'last_activity' => time(),
            ],
            [
                'id' => 'sess-super-admin',
                'user_id' => $this->admin->id,
                'ip_address' => '127.0.0.3',
                'user_agent' => 'SuperAdminAgent',
                'payload' => base64_encode('sa'),
                'last_activity' => time(),
            ],
        ]);

        // 1. User A cannot terminate User B's session (single or bulk)
        Livewire::actingAs($this->userA)
            ->test(DeviceList::class)
            ->call('executeForceLogout', ['sessionId' => 'sess-user-b'])
            ->assertForbidden();

        Livewire::actingAs($this->userA)
            ->test(DeviceList::class)
            ->set('selected', ['sess-user-b'])
            ->call('executeBulkDeleteSessions')
            ->assertForbidden();

        $this->assertDatabaseHas('sessions', ['id' => 'sess-user-b']);

        // 2. User A CAN terminate their own session
        Livewire::actingAs($this->userA)
            ->test(DeviceList::class)
            ->call('executeForceLogout', ['sessionId' => 'sess-user-a'])
            ->assertStatus(200);

        $this->assertDatabaseMissing('sessions', ['id' => 'sess-user-a']);

        // 3. Mid-level Admin (level 80, even with security.sessions.manage) CANNOT terminate SUPER-ADMIN (level 100)
        $adminRole = Role::firstOrCreate(['name' => 'ADMIN', 'guard_name' => 'web'], ['level' => 80]);
        $sessPerm = Permission::firstOrCreate(['name' => 'security.sessions.manage', 'guard_name' => 'web']);
        $adminRole->givePermissionTo($sessPerm);

        $midAdmin = User::factory()->create();
        $midAdmin->assignRole($adminRole);

        Livewire::actingAs($midAdmin)
            ->test(DeviceList::class)
            ->call('executeForceLogout', ['sessionId' => 'sess-super-admin'])
            ->assertForbidden();

        Livewire::actingAs($midAdmin)
            ->test(DeviceList::class)
            ->set('selected', ['sess-super-admin'])
            ->call('executeBulkDeleteSessions')
            ->assertForbidden();

        $this->assertDatabaseHas('sessions', ['id' => 'sess-super-admin']);
    }
}
