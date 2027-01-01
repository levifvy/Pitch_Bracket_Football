<?php

namespace App\Http\Controllers;

use App\Models\Game;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class GameForfeitController extends Controller
{
    /** One team loses whatever happened on the pitch, for instance because it didn't turn up */
    public function __invoke(Request $request, Game $game)
    {
        Gate::authorize('save-result', $game);
        $data = $request->validateWithBag('incident', [
            'team' => ['required', Rule::in([$game->team1_id, $game->team2_id])],
            'reason' => ['required', Rule::in(array_keys(Game::FORFEITS))],
        ], ['team.*' => __('Choose the team that loses.'), 'reason.*' => __('Choose the reason.')]);

        return redirect()->route('games.show', $game)->with(...$game->forfeit((int) $data['team'], $data['reason'])
            ? ['success', __('The match has been awarded and its result is saved.')]
            : ['info', __('This match had already been awarded.')]);
    }
}
