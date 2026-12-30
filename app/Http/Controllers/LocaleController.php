<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LocaleController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $locale = $request->validate([
            'locale' => ['required', Rule::in(array_keys(config('dia20.locales')))],
        ])['locale'];

        $request->user()?->update(['locale' => $locale]);

        return back()->withCookie(cookie()->forever(SetLocale::COOKIE, $locale));
    }
}
