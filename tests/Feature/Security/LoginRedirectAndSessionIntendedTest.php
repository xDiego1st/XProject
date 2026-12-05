<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class LoginRedirectAndSessionIntendedTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'SUPER-ADMIN', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'ADMIN', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'USER', 'guard_name' => 'web']);
    }

    public function test_admin_login_discards_waku_qr_intended_url_and_redirects_to_dashboard(): void
    {
        $admin = User::factory()->create(['status_account' => true]);
        $admin->syncRoles(['SUPER-ADMIN']);

        $wakuQrUrl = 'https://example.com/waku/dashboard/qr?session_id=cmvyspxm100bg50nks387d0cd';

        $response = $this
            ->withSession(['url.intended' => $wakuQrUrl])
            ->post('/login', [
                'email' => $admin->email,
                'password' => 'password',
            ]);

        $this->assertAuthenticatedAs($admin);
        $response->assertRedirect(route('admin.dashboard'));
        $this->assertNull(session('url.intended'));
    }

    public function test_administrator_login_discards_waku_qr_intended_url_and_redirects_to_admin_dashboard(): void
    {
        $administrator = User::factory()->create(['status_account' => true]);
        $administrator->syncRoles(['ADMIN']);

        $wakuQrUrl = 'https://example.com/waku/dashboard/qr?session_id=cmvyspxm100bg50nks387d0cd';

        $response = $this
            ->withSession(['url.intended' => $wakuQrUrl])
            ->post('/login', [
                'email' => $administrator->email,
                'password' => 'password',
            ]);

        $this->assertAuthenticatedAs($administrator);
        $response->assertRedirect(route('admin.dashboard'));
        $this->assertNull(session('url.intended'));
    }

    public function test_citizen_user_login_always_redirects_to_home_page(): void
    {
        $user = User::factory()->create(['status_account' => true]);
        $user->syncRoles(['USER']);

        $wakuQrUrl = 'https://example.com/waku/dashboard/qr?session_id=cmvyspxm100bg50nks387d0cd';

        $response = $this
            ->withSession(['url.intended' => $wakuQrUrl])
            ->post('/login', [
                'email' => $user->email,
                'password' => 'password',
            ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('admin.dashboard'));
        $this->assertNull(session('url.intended'));
    }

    public function test_unauthenticated_request_to_waku_qr_returns_json_and_does_not_set_intended_url(): void
    {
        $response = $this->get('/waku/dashboard/qr?session_id=test123');

        $response->assertStatus(401);
        $response->assertJson([
            'success' => false,
            'status' => 401,
        ]);
        $this->assertNull(session('url.intended'));
    }

    public function test_logout_clears_intended_url_and_redirects_to_home(): void
    {
        $user = User::factory()->create(['status_account' => true]);
        $user->syncRoles(['USER']);

        $this->actingAs($user);
        session(['url.intended' => 'https://example.com/some/page']);

        $response = $this->post('/logout');

        $this->assertGuest();
        $response->assertRedirect(route('login'));
        $this->assertNull(session('url.intended'));
    }
}
