<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LocaleController extends Controller
{
    /**
     * Saves the chosen language in a cookie, so it's kept with or without an account.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'locale' => ['required', 'string', Rule::in(array_keys(config('app.locales')))],
        ]);

        return back(fallback: route('home'))->withCookie(cookie()->forever('locale', $data['locale']));
    }
}
