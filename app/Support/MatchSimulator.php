<?php

namespace App\Support;

use App\Models\Game;
use App\Models\GameEvent;
use App\Models\PlayerStat;
use App\Models\Result;
use App\Models\Team;
use App\Models\Tournament;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Plays matches at random. Each one gets a match log, and its result is what the log adds up to, as if
 * somebody had written it down during the match.
 */
class MatchSimulator
{
    /** Minutes, goals and fouls of each team in a normal match: the fewer players, the more goals */
    private const FORMATS = [
        5 => [40, 3.0, 5],
        6 => [40, 2.7, 6],
        7 => [50, 2.4, 7],
        8 => [60, 2.1, 8],
        11 => [90, 1.35, 12],
    ];

    private const HALF_TIME = 15 * 60;

    private const HOME_ADVANTAGE = 1.12;

    /** One foul in every so many ends in a yellow or a red card */
    private const FOULS_PER_YELLOW = 7;

    private const FOULS_PER_RED = 200;

    private const GOALS_PER_OWN_GOAL = 30;

    /** How likely each position is to score */
    private const SCORERS = ['ST' => 100, 'CF' => 100, 'LW' => 60, 'RW' => 60, 'CAM' => 50, 'CM' => 30, 'CDM' => 20, 'LB' => 14, 'RB' => 14, 'CB' => 12, 'GK' => 0];

    /** Matches that are over by now and that nobody has started to write down */
    public static function playable(Tournament $tournament)
    {
        return $tournament->games()->whereNull('played_at')->whereNull('started_at')
            ->where('game_date', '<=', now()->subHours(3))->whereDoesntHave('events');
    }

    /** Plays the next round of each championship, or all of them. Returns the number of matches */
    public function play(Tournament $tournament, bool $all): int
    {
        return DB::transaction(function () use ($tournament, $all) {
            Tournament::whereKey($tournament->id)->lockForUpdate()->first();
            $games = self::playable($tournament)->with(['category', 'team1.players', 'team2.players'])->orderBy('round')->get();
            if (! $all) {
                $next = $games->groupBy('category_id')->map->min('round');
                $games = $games->filter(fn ($game) => $game->round === $next[$game->category_id]);
            }

            $rows = ['game_events' => [], 'results' => [], 'player_stats' => []];
            foreach ($games as $game) {
                foreach ($this->playGame($game) as $table => $new) {
                    array_push($rows[$table], ...$new);
                }
            }
            foreach ($rows as $table => $list) {
                foreach (array_chunk($list, 100) as $chunk) {
                    DB::table($table)->insert($chunk);
                }
            }
            $this->recalculate($games->pluck('team1_id')->merge($games->pluck('team2_id')));

            return $games->count();
        });
    }

    /** Leaves the event as if nothing had been played */
    public function reset(Tournament $tournament): void
    {
        DB::transaction(function () use ($tournament) {
            $games = $tournament->games()->pluck('games.id');
            foreach (['game_events', 'results', 'player_stats'] as $table) {
                DB::table($table)->whereIn('game_id', $games)->delete();
            }
            Game::whereKey($games)->update(['played_at' => null, 'started_at' => null, 'breaks' => null, 'forfeit_team_id' => null, 'forfeit_reason' => null]);
            $this->recalculate($tournament->teams()->pluck('id'));
        });
    }

    private function recalculate(Collection $teams): void
    {
        Team::whereKey($teams->unique())->get()->each->recalculate();
    }

    private function playGame(Game $game): array
    {
        [$minutes, $goals, $fouls] = self::FORMATS[$game->category->players_per_team] ?? self::FORMATS[11];
        $teams = [$game->team1, $game->team2];
        $edge = (($teams[0]->strength ?? 50) - ($teams[1]->strength ?? 50)) / 35;
        $expected = [$goals * self::HOME_ADVANTAGE * exp($edge / 2), $goals / self::HOME_ADVANTAGE * exp(-$edge / 2)];
        $length = $minutes * 60;

        $squads = array_map(fn ($team) => $this->lineUp($team, $game->category->players_per_team ?? 11, $length), $teams);
        $log = [];
        // Fouls come first, in order: whoever is sent off can't do anything else
        foreach ([0, 1] as $side) {
            foreach ($this->moments($this->poisson($fouls), $length) as $second) {
                $id = $this->pick($squads[$side], $second, fn ($player) => $player['code'] === 'GK' ? 1 : 10);
                if ($id === null) {
                    continue;
                }
                $log[] = ['foul', $side, $id, $second];
                $red = random_int(1, self::FOULS_PER_RED) === 1;
                $secondYellow = false;
                if (! $red && random_int(1, self::FOULS_PER_YELLOW) === 1) {
                    $log[] = ['yellow_card', $side, $id, $second];
                    $secondYellow = $red = ++$squads[$side][$id]['yellows'] === 2;
                }
                if ($red) {
                    $log[] = ['red_card', $side, $id, $second, $secondYellow];
                    $squads[$side] = $this->sendOff($squads[$side], $id, $second);
                }
            }
        }
        foreach ([0, 1] as $side) {
            foreach ($this->moments($this->poisson($expected[$side]), $length) as $second) {
                $own = random_int(1, self::GOALS_PER_OWN_GOAL) === 1;
                $from = $own ? 1 - $side : $side;
                $id = $this->pick($squads[$from], $second, fn ($player) => $own ? 100 - self::SCORERS[$player['code']] : self::SCORERS[$player['code']]);
                $log[] = [$own && $id ? 'own_goal' : 'goal', $own && $id ? $from : $side, $id, $second];
            }
        }

        return $this->save($game, $squads, $log, $length);
    }

    /** The first players of the squad start, and some of the others come on for them */
    private function lineUp(Team $team, int $size, int $length): array
    {
        $squad = $team->players->sortBy('id')->values();
        $row = fn ($player, $from, $to, $for = null) => ['code' => preg_match('/\((\w+)\)/', $player->position, $code) ? $code[1] : 'CM', 'from' => $from, 'to' => $to, 'for' => $for, 'yellows' => 0];
        $players = $squad->take($size)->mapWithKeys(fn ($player) => [$player->id => $row($player, 0, $length)])->all();
        $bench = $squad->slice($size)->filter(fn ($player) => ! str_contains($player->position, '(GK)'));

        foreach ($bench as $player) {
            $out = array_keys(array_filter($players, fn ($other) => $other['from'] === 0 && $other['to'] === $length && $other['code'] !== 'GK'));
            if ($out && random_int(1, 10) <= 7) {
                $second = random_int(intdiv($length, 2), intdiv($length * 9, 10));
                $replaced = $out[array_rand($out)];
                $players[$replaced]['to'] = $second;
                $players[$player->id] = $row($player, $second + 1, $length, $replaced);
            }
        }

        return $players;
    }

    /** Their team goes on with one player fewer, so whoever was going to come on for them stays on the bench */
    private function sendOff(array $players, int $id, int $second): array
    {
        $players[$id]['to'] = $second - 1;

        return array_filter($players, fn ($player) => $player['for'] !== $id);
    }

    /** Somebody who is on the pitch at that moment, or null if nobody can */
    private function pick(array $players, int $second, callable $weight): ?int
    {
        $weights = array_filter(array_map(fn ($player) => $player['from'] <= $second && $second <= $player['to'] ? $weight($player) : 0, $players));
        if (! $weights) {
            return null;
        }
        $left = random_int(1, array_sum($weights));
        foreach ($weights as $id => $value) {
            if (($left -= $value) <= 0) {
                return $id;
            }
        }
    }

    /** @return array<int, int> Seconds of play, in order */
    private function moments(int $count, int $length): array
    {
        $moments = array_map(fn () => random_int(20, $length - 1), array_fill(0, $count, null));
        sort($moments);

        return $moments;
    }

    private function poisson(float $mean): int
    {
        $limit = exp(-$mean);
        for ($count = 0, $product = mt_rand() / mt_getrandmax(); $product > $limit; $count++) {
            $product *= mt_rand() / mt_getrandmax();
        }

        return $count;
    }

    /** Rows for the match log, the results and the players */
    private function save(Game $game, array $squads, array $log, int $length): array
    {
        $teamIds = [$game->team1_id, $game->team2_id];
        $half = intdiv($length, 2);
        $start = $game->game_date;
        $time = fn (int $second) => $start->copy()->addSeconds($second + ($second > $half ? self::HALF_TIME : 0))->toDateTimeString();
        $stamps = ['created_at' => now()->toDateTimeString(), 'updated_at' => now()->toDateTimeString()];

        $rows = ['game_events' => [], 'results' => [], 'player_stats' => []];
        foreach ($log as $entry) {
            [$type, $side, $id, $second] = $entry;
            $rows['game_events'][] = ['game_id' => $game->id, 'team_id' => $teamIds[$side], 'player_id' => $id, 'type' => $type, 'happened_at' => $time($second), 'second_yellow' => $entry[4] ?? false, ...$stamps];
        }

        $game->started_at = $start;
        $game->breaks = [[$start->getTimestamp() + $half, $start->getTimestamp() + $half + self::HALF_TIME]];
        $game->played_at = $time($length);
        $game->save();

        $game->setRelation('events', collect($rows['game_events'])->map(fn ($row) => new GameEvent($row)));
        $tally = $game->tally();
        foreach ([0, 1] as $side) {
            [$own, $rival] = [$tally['teams'][$teamIds[$side]], $tally['teams'][$teamIds[1 - $side]]];
            $result = new Result([
                ...$own,
                'game_id' => $game->id,
                'team_id' => $teamIds[$side],
                'category_id' => $game->category_id,
                'goals_against' => $rival['goals'],
                'fouls_received' => $rival['fouls_commited'],
            ]);
            $rows['results'][] = [...$result->settle()->getAttributes(), ...$stamps];

            foreach ($squads[$side] as $id => $player) {
                $stats = $tally['players'][$id] ?? array_fill_keys(PlayerStat::STATS, 0);
                $rows['player_stats'][] = [
                    'game_id' => $game->id, 'player_id' => $id, 'team_id' => $teamIds[$side], ...$stats,
                    'rating' => $this->rating($stats, $player['code'], $result),
                    ...$stamps,
                ];
            }
        }

        return $rows;
    }

    private function rating(array $stats, string $position, Result $result): int
    {
        $rating = 5.5 + random_int(-12, 12) / 10
            + 1.2 * $stats['goals'] - 0.5 * $stats['yellow_cards'] - 2 * $stats['red_cards']
            + 0.6 * $result->match_results
            + ($result->goals_against === 0 && in_array($position, ['GK', 'CB', 'LB', 'RB'], true) ? 1 : 0);

        return (int) max(1, min(10, round($rating)));
    }
}
