<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // O texto padrão do framework é em primeira pessoa e só em inglês.
        ResetPassword::toMailUsing(fn ($notifiable, string $token): MailMessage => (new MailMessage)
            ->subject(__('Redefinição de senha'))
            ->greeting(__('Olá!'))
            ->line(__('Foi pedida a redefinição da senha desta conta.'))
            ->action(__('Redefinir senha'), url(route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ], false)))
            ->line(__('O link vale por :count minutos.', ['count' => config('auth.passwords.users.expire')]))
            ->line(__('Se o pedido não foi seu, nenhuma ação é necessária.'))
            ->salutation('Dia 20'));

        $perMinute = (int) config('dia20.rate_limit_per_minute');

        RateLimiter::for('login', function (Request $request) use ($perMinute) {
            $email = (string) $request->input('email', '');

            return Limit::perMinute($perMinute)->by(strtolower($email).'|'.$request->ip());
        });

        RateLimiter::for('register', function (Request $request) use ($perMinute) {
            return Limit::perMinute($perMinute)->by($request->ip());
        });

        RateLimiter::for('password-reset', function (Request $request) use ($perMinute) {
            return Limit::perMinute($perMinute)->by($request->ip());
        });

        RateLimiter::for('cnpj', function (Request $request) {
            return Limit::perMinute(20)->by((string) $request->user()?->id);
        });
    }
}
