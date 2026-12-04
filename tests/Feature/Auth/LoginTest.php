<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $this->get('/entrar')->assertOk();
    }

    public function test_user_can_login_with_correct_credentials(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('senha-segura-10'),
        ]);

        $response = $this->post('/entrar', [
            'email' => $user->email,
            'password' => 'senha-segura-10',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('dashboard'));
    }

    public function test_user_cannot_login_with_invalid_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('senha-segura-10'),
        ]);

        $response = $this->from('/entrar')->post('/entrar', [
            'email' => $user->email,
            'password' => 'senha-errada-10',
        ]);

        $this->assertGuest();
        $response->assertRedirect('/entrar');
        $response->assertSessionHasErrors('email');
    }

    public function test_user_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/sair');

        $this->assertGuest();
        $response->assertRedirect(route('home'));
    }
}
