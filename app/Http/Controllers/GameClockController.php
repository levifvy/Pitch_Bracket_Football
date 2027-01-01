<?php

namespace App\Http\Controllers;

use App\Models\Game;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class GameClockController extends Controller
{
    /** Starts, pauses, resumes, suspends, finishes or resets the match */
    public function __invoke(Request $request, Game $game)
    {
        Gate::authorize('save-result', $game);
        $action = $request->validate(['action' => 'required|in:start,pause,resume,suspend,finish,reset'])['action'];
        $reason = $action === 'suspend' ? $request->validateWithBag('incident', [
            'reason' => ['required', Rule::in(array_keys(Game::SUSPENSIONS))],
        ], ['reason.*' => __('Choose the reason.')])['reason'] : null;

        $moved = $game->moveClock($action, $reason);
        if ($moved && $action === 'finish' && $game->refresh()->needsPenalties()) {
            return redirect()->to(route('games.show', $game) . '#penalties')->with('info', __('The match ended in a draw. Save the penalties to decide the winner.'));
        }

        // Nothing changes if somebody else has just done the same
        return redirect()->route('games.show', $game)->with(...$moved
            ? ['success', ['start' => __('The match has started.'), 'pause' => __('The clock is paused.'), 'resume' => __('The match goes on.'), 'suspend' => __('The match is suspended. It can go on whenever you want, even another day.'), 'finish' => __('The match has finished and its result is saved.'), 'reset' => __('The clock is back to zero.')][$action]]
            : ['info', __('The clock had already changed. This is how it is now.')]);
    }
}
