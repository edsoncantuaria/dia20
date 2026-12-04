<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_is_rate_limited(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('senha-segura-10'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/entrar', [
                'email' => $user->email,
                'password' => 'senha-errada-10',
            ]);
        }

        $response = $this->post('/entrar', [
            'email' => $user->email,
            'password' => 'senha-errada-10',
        ]);

        $response->assertStatus(429);
    }

    public function test_registration_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/registro', [
                'name' => 'Maria',
                'email' => "maria{$i}@example.com",
                'password' => 'curta',
                'password_confirmation' => 'curta',
            ]);
        }

        $response = $this->post('/registro', [
            'name' => 'Maria',
            'email' => 'maria6@example.com',
            'password' => 'curta',
            'password_confirmation' => 'curta',
        ]);

        $response->assertStatus(429);
    }

    public function test_password_reset_request_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/esqueci-senha', ['email' => 'maria@example.com']);
        }

        $response = $this->post('/esqueci-senha', ['email' => 'maria@example.com']);

        $response->assertStatus(429);
    }
}
