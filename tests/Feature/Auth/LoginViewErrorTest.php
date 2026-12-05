<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class LoginViewErrorTest extends TestCase
{
    use DatabaseTransactions;

    public function test_login_page_renders_isolated_input_inner_containers(): void
    {
        $response = $this->get(route('login'));

        $response->assertStatus(200);
        $response->assertSee('form-control-wrap');
        $response->assertSee('name="email"', false);
        $response->assertSee('name="password"', false);
    }

    public function test_login_validation_error_renders_properly_with_toastmagic(): void
    {
        $response = $this->from(route('login'))->post(route('login'), [
            'email' => 'invalid-user@example.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');

        $followed = $this->followRedirects($response);
        $followed->assertStatus(200);
        $followed->assertSee('alert-danger');
        $followed->assertSee('name="email"', false);
    }
}
