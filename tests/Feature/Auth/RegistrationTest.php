<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertDatabaseHas('users', ['email' => 'test@example.com', 'phone_number' => null]);
    }

    public function test_phone_number_is_optional_but_must_be_numeric(): void
    {
        $payload = [
            'name' => 'Test User',
            'email' => 'phone@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ];

        $this->post('/register', [...$payload, 'phone_number' => 'abc123'])->assertSessionHasErrors('phone_number');
        $this->assertGuest();

        $this->post('/register', [...$payload, 'phone_number' => '081234567890']);
        $this->assertDatabaseHas('users', ['email' => 'phone@example.com', 'phone_number' => '081234567890']);
    }
}
