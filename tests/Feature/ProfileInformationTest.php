<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProfileInformationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Role::firstOrCreate(['name' => 'USER']);
    }

    public function test_authenticated_user_can_view_profile_page(): void
    {
        $user = User::factory()->create();
        $user->assignRole('USER');

        $response = $this->actingAs($user)->get(route('admin.profile.show'));

        $response->assertStatus(200);
    }
}
