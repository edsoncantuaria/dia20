<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/registro');
        $response->assertOk();
    }

    public function test_user_can_register(): void
    {
        $response = $this->post('/registro', [
            'name' => 'Maria',
            'email' => 'maria@example.com',
            'password' => 'senha-segura-10',
            'password_confirmation' => 'senha-segura-10',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('onboarding'));
        $this->assertDatabaseHas('users', ['email' => 'maria@example.com']);
    }

    public function test_registration_requires_minimum_password_length(): void
    {
        $response = $this->from('/registro')->post('/registro', [
            'name' => 'Maria',
            'email' => 'maria@example.com',
            'password' => 'curta',
            'password_confirmation' => 'curta',
        ]);

        $response->assertRedirect('/registro');
        $response->assertSessionHasErrors('password');
        $this->assertGuest();
    }

    public function test_registration_requires_unique_email(): void
    {
        User::factory()->create(['email' => 'maria@example.com']);

        $response = $this->from('/registro')->post('/registro', [
            'name' => 'Maria',
            'email' => 'maria@example.com',
            'password' => 'senha-segura-10',
            'password_confirmation' => 'senha-segura-10',
        ]);

        $response->assertRedirect('/registro');
        $response->assertSessionHasErrors('email');
    }
}
