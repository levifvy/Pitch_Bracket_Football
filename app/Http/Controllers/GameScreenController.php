<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Support\Scoreboard;
use Illuminate\Http\Request;

/**
 * The screen for the public, on a monitor next to the pitch. Its links are signed: see Scoreboard::url()
 */
class GameScreenController extends Controller
{
    public function show(Request $request, Game $game)
    {
        $this->useLanguage($request);

        return view('games.screen', ['game' => $game, 'state' => (new Scoreboard($game))->state()]);
    }

    /** What the screen asks for every few seconds */
    public function data(Request $request, Game $game)
    {
        $this->useLanguage($request);

        return response()->json((new Scoreboard($game))->state())->header('Cache-Control', 'no-store');
    }

    private function useLanguage(Request $request): void
    {
        $locale = $request->query('lang');
        if (is_string($locale) && array_key_exists($locale, config('app.locales'))) {
            app()->setLocale($locale);
        }
    }
}
