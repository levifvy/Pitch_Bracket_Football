<?php

namespace App\Http\Controllers;

use App\Models\Game;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class GameClockController extends Controller
{
    /** Starts, pauses, resumes, finishes or resets the match */
    public function __invoke(Request $request, Game $game)
    {
        Gate::authorize('save-result', $game);
        $action = $request->validate(['action' => 'required|in:start,pause,resume,finish,reset'])['action'];

        // Nothing changes if somebody else has just done the same
        return redirect()->route('games.show', $game)->with(...$game->moveClock($action)
            ? ['success', ['start' => __('The match has started.'), 'pause' => __('The clock is paused.'), 'resume' => __('The match goes on.'), 'finish' => __('The match has finished and its result is saved.'), 'reset' => __('The clock is back to zero.')][$action]]
            : ['info', __('The clock had already changed. This is how it is now.')]);
    }
}
