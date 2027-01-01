<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\Tournament;
use App\Support\Title;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class GamePenaltiesController extends Controller
{
    /** The shoot-out of a tiebreak that ended in a draw. It can be corrected by saving it again */
    public function __invoke(Request $request, Game $game)
    {
        Gate::authorize('save-result', $game);
        $data = $request->validateWithBag('penalties', [
            'penalties1' => 'required|integer|between:0,99',
            'penalties2' => 'required|integer|between:0,99',
        ], [], ['penalties1' => $game->team1->name, 'penalties2' => $game->team2->name]);
        if (! Game::possiblePenalties((int) $data['penalties1'], (int) $data['penalties2'])) {
            throw ValidationException::withMessages(['penalties1' => __('A shoot-out can\'t end like that: it stops when one team can\'t be caught, and after :count penalties each the first one ahead wins.', ['count' => Game::PENALTIES])])->errorBag('penalties');
        }

        return redirect()->route('games.show', $game)->with(...DB::transaction(function () use ($game, $data) {
            // Nobody can draw lots in the meantime
            if ($event = $game->category->tournament_id) {
                Tournament::lock($event);
            }
            if ($game->is_tiebreak && (new Title($game->category->refresh()))->criterion === 'lots') {
                return ['error', __('This title has already been decided by lots.')];
            }

            return $game->savePenalties((int) $data['penalties1'], (int) $data['penalties2'])
                ? ['success', __('Penalties saved successfully.')]
                : ['info', __('This match doesn\'t need penalties.')];
        }, 3));
    }
}
