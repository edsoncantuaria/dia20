<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public const COOKIE = 'dia20_locale';

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->cookie(self::COOKIE) ?? $request->user()?->preferredLocale();

        if (is_string($locale) && array_key_exists($locale, config('dia20.locales'))) {
            app()->setLocale($locale);
        }

        return $next($request);
    }
}
