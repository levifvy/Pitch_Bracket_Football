<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\PlayerStat;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class GameResultController extends Controller
{
    /** Who took part in a finished match, and their ratings. The figures come from the match log */
    public function update(Request $request, Game $game)
    {
        Gate::authorize('save-result', $game);
        if (! $game->isPlayed()) {
            return redirect()->route('games.show', $game)->with('error', __('Finish the match before saying who played.'));
        }

        $data = $request->validate([
            'players' => 'nullable|array',
            'players.*' => 'array',
            'players.*.played' => 'nullable|boolean',
            'players.*.rating' => 'nullable|integer|between:1,10',
        ], [], ['players.*.rating' => __('player\'s rating')]);
        $marked = collect($data['players'] ?? [])->filter(fn ($row) => array_filter($row));

        $teams = $game->teamsOfPlayers($marked->keys()->all());
        if ($marked->keys()->contains(fn ($id) => ! in_array($teams[$id] ?? null, [$game->team1_id, $game->team2_id], true))) {
            throw ValidationException::withMessages(['players' => __('One of the players doesn\'t belong to these teams.')]);
        }

        return $game->whileLocked(fn () => $this->save($game, $marked));
    }

    private function save(Game $game, Collection $marked)
    {
        // Somebody else may have just deleted it
        if (! $game->isPlayed()) {
            return redirect()->route('games.show', $game)->with('error', __('Finish the match before saying who played.'));
        }

        // Whoever did something in the match took part, even if nobody marks them
        $saved = $game->playerStats->keyBy('player_id')->map->only(PlayerStat::STATS);
        $active = $saved->filter(fn ($stats) => array_filter($stats))->keys()->merge(array_keys($game->tally()['players']));
        $players = $marked->keys()->merge($active)->unique()->mapWithKeys(fn ($id) => [$id => [
            ...$saved[$id] ?? array_fill_keys(PlayerStat::STATS, 0),
            'rating' => $marked[$id]['rating'] ?? null,
        ]]);
        $figures = fn ($teamId) => $game->results->firstWhere('team_id', $teamId)->only(PlayerStat::STATS);
        $game->recordResult($figures($game->team1_id), $figures($game->team2_id), $players->all());

        return redirect()->route('games.show', $game)->with('success', __('Players saved successfully.'));
    }

    public function destroy(Game $game)
    {
        Gate::authorize('manage', $game);
        $game->clearResult();

        return redirect()->route('games.show', $game)->with('success', __('Result deleted successfully.'));
    }
}
