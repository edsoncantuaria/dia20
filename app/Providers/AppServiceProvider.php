<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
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
