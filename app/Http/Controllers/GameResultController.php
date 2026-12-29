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
        // Whoever is in the match log took part, even if nobody marked them
        foreach ($game->tally()['players'] as $id => $stats) {
            $players[$id] ??= [...array_fill_keys(PlayerStat::STATS, 0), 'rating' => null];
        }
        $this->checkPlayers($game, $players, $home, $away);

        $game->recordResult($home, $away, $players->all());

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
        $teams = $game->teamsOfPlayers($players->keys()->all());
        $log = $game->tally();

        foreach ($players->keys() as $id) {
            if (! in_array($teams[$id] ?? null, [$game->team1_id, $game->team2_id], true)) {
                throw ValidationException::withMessages(['players' => 'One of the players doesn\'t belong to these teams.']);
            }
        }

        foreach ($log['players'] as $id => $stats) {
            foreach (self::LABELS as $stat => $label) {
                if ($players[$id][$stat] < $stats[$stat]) {
                    $name = Player::find($id)->full_name;
                    throw ValidationException::withMessages(['players' => "The match log has $stats[$stat] $label for $name. Write at least that many, or delete them from the log."]);
                }
            }
        }

        foreach ([[$game->team1, $home], [$game->team2, $away]] as [$team, $totals]) {
            $squad = $players->filter(fn ($stats, $id) => $teams[$id] === $team->id);
            foreach (self::LABELS as $stat => $label) {
                // Fewer is fine: own goals, for example, belong to no player of the team
                if ($squad->sum($stat) + $log['others'][$team->id][$stat] > $totals[$stat]) {
                    throw ValidationException::withMessages(['players' => "The players of $team->name and the match log add up to more $label than the team."]);
                }
            }
        }
    }
}
