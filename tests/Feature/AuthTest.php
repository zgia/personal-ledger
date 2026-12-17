<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_from_business_pages_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/transactions')->assertRedirect('/login');
        $this->get('/statistics')->assertRedirect('/login');
        $this->get('/categories')->assertRedirect('/login');
    }

    public function test_user_authenticates_with_username_and_password(): void
    {
        $user = User::factory()->create([
            'username' => 'alice',
            'password' => 'secret-password',
        ]);

        $this->post('/login', [
            'username' => 'alice',
            'password' => 'secret-password',
            'remember' => true,
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_invalid_password_is_rejected(): void
    {
        User::factory()->create([
            'username' => 'alice',
            'password' => 'secret-password',
        ]);

        $this->post('/login', [
            'username' => 'alice',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_user_can_log_out(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
    }
}
