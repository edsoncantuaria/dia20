<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_screen_can_be_rendered(): void
    {
        $this->get('/esqueci-senha')->assertOk();
    }

    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/esqueci-senha', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
            $response = $this->get('/redefinir-senha/'.$notification->token);
            $response->assertOk();

            return true;
        });
    }

    public function test_password_can_be_reset_with_valid_token_and_cannot_be_reused(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'maria@example.com',
            'password' => Hash::make('senha-antiga-10'),
        ]);

        $this->post('/esqueci-senha', ['email' => 'maria@example.com'])
            ->assertSessionHas('status');

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use (&$token) {
            $token = $notification->token;

            return true;
        });

        $this->assertNotNull($token);

        $response = $this->post('/redefinir-senha', [
            'token' => $token,
            'email' => 'maria@example.com',
            'password' => 'senha-nova-12345',
            'password_confirmation' => 'senha-nova-12345',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('status');

        $user->refresh();
        $this->assertTrue(Hash::check('senha-nova-12345', $user->password));

        // Token cannot be reused
        $response2 = $this->post('/redefinir-senha', [
            'token' => $token,
            'email' => 'maria@example.com',
            'password' => 'outra-senha-12345',
            'password_confirmation' => 'outra-senha-12345',
        ]);

        $response2->assertSessionHasErrors('email');
        $user->refresh();
        $this->assertTrue(Hash::check('senha-nova-12345', $user->password));
    }

    public function test_password_reset_requires_minimum_length(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'maria@example.com']);
        $this->post('/esqueci-senha', ['email' => 'maria@example.com']);

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use (&$token) {
            $token = $notification->token;

            return true;
        });

        $response = $this->post('/redefinir-senha', [
            'token' => $token,
            'email' => 'maria@example.com',
            'password' => 'curta',
            'password_confirmation' => 'curta',
        ]);

        $response->assertSessionHasErrors('password');
    }
}
