<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\Player;
use App\Models\PlayerStat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class GameResultController extends Controller
{
    private const LABELS = ['goals' => 'goals', 'fouls_commited' => 'fouls', 'yellow_cards' => 'yellow cards', 'red_cards' => 'red cards'];

    public function update(Request $request, Game $game)
    {
        Gate::authorize('save-result', $game);

        $rules = ['players' => 'nullable|array', 'players.*' => 'array', 'players.*.played' => 'nullable|boolean'];
        $attributes = [];
        foreach (self::LABELS as $stat => $label) {
            foreach (['home', 'away'] as $side) {
                $rules["$side.$stat"] = 'required|integer|between:0,99';
                $attributes["$side.$stat"] = $label;
            }
            $rules["players.*.$stat"] = 'nullable|integer|between:0,' . (['yellow_cards' => 2, 'red_cards' => 1][$stat] ?? 99);
            $attributes["players.*.$stat"] = "player's $label";
        }
        $rules['players.*.rating'] = 'nullable|integer|between:1,10';
        $attributes['players.*.rating'] = "player's rating";
        $data = $request->validate($rules, [], $attributes);
        $home = array_map(intval(...), $data['home']);
        $away = array_map(intval(...), $data['away']);

        // Only the players who took part are saved
        $players = collect($data['players'] ?? [])
            ->filter(fn ($row) => array_filter($row))
            ->map(fn ($row) => [
                ...collect(PlayerStat::STATS)->mapWithKeys(fn ($stat) => [$stat => (int) ($row[$stat] ?? 0)]),
                'rating' => $row['rating'] ?? null,
            ]);
        $this->checkPlayers($game, $players, $home, $away);

        // A foul committed by one team is a foul received by the other
        $game->recordResult(
            [...$home, 'fouls_received' => $away['fouls_commited']],
            [...$away, 'fouls_received' => $home['fouls_commited']],
            $players->all(),
        );

        return redirect()->route('games.show', $game)->with('success', 'Result saved successfully.');
    }

    public function destroy(Game $game)
    {
        Gate::authorize('manage', $game);
        $game->clearResult();

        return redirect()->route('games.show', $game)->with('success', 'Result deleted successfully.');
    }

    private function checkPlayers(Game $game, $players, array $home, array $away): void
    {
        $teams = $game->playerStats()->pluck('team_id', 'player_id')->union(Player::whereKey($players->keys())->pluck('team_id', 'id'));

        foreach ($players->keys() as $id) {
            if (! in_array($teams[$id] ?? null, [$game->team1_id, $game->team2_id], true)) {
                throw ValidationException::withMessages(['players' => 'One of the players doesn\'t belong to these teams.']);
            }
        }

        foreach ([[$game->team1, $home], [$game->team2, $away]] as [$team, $totals]) {
            $squad = $players->filter(fn ($stats, $id) => $teams[$id] === $team->id);
            foreach (self::LABELS as $stat => $label) {
                // Fewer is fine: own goals, for example, belong to no player of the team
                if ($squad->sum($stat) > $totals[$stat]) {
                    throw ValidationException::withMessages(['players' => "The players of $team->name add up to more $label than the team."]);
                }
            }
        }
    }
}
