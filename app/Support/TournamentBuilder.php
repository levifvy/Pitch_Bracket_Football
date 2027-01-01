<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Game;
use App\Models\Player;
use App\Models\Team;
use App\Models\Tournament;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Fills the championships of an event: fictional teams and players, and the calendar.
 */
class TournamentBuilder
{
    public const MIN_TEAMS = 6;

    public const MAX_TEAMS = 10;

    /** The three championships that a new event suggests */
    public const LEVELS = ['Básica' => 7, 'Regular' => 11, 'Profesional' => 11];

    /** Ages of the made-up players, unless the organiser chooses others */
    public const AGES = [17, 36];

    private const KICK_OFFS = ['12:00', '16:15', '18:30', '20:45', '10:00'];

    /** The same that GameController asks for */
    private const MINUTES_BETWEEN_GAMES = 120;

    private const PREFIXES = [
        'Básica' => ['Peña', 'Rayo', 'Racing', 'Juventud', 'Escuela'],
        'Regular' => ['UD', 'CD', 'Unión', 'Cultural', 'Sporting'],
        'Profesional' => ['Real', 'Atlético', 'Deportivo', 'Athletic', 'Real Club'],
    ];

    private const PLACES = [
        'Castellana', 'Manzanares', 'Guadalquivir', 'Montjuïc', 'Turia', 'Nervión', 'Triana', 'Albaicín', 'Sardinero', 'Pisuerga',
        'Moncayo', 'Alcarria', 'Cantábrico', 'Almudena', 'Vallehermoso', 'Pilarica', 'Malvarrosa', 'Zurriola', 'Campo Grande', 'La Mancha',
        'Costa Brava', 'Finisterre', 'Sierra Nevada', 'Doñana', 'Ordesa', 'Teide', 'Tramuntana', 'Albufera', 'Somontano', 'La Rioja',
    ];

    private const NAMES = [
        'Álvaro', 'Hugo', 'Mateo', 'Pablo', 'Adrián', 'Diego', 'Javier', 'Sergio', 'Marcos', 'Iker', 'Unai', 'Pau', 'Jordi', 'Rubén', 'Iván',
        'Raúl', 'Óscar', 'Gonzalo', 'Nicolás', 'Samuel', 'Bruno', 'Izan', 'Aitor', 'Víctor', 'Tomás', 'Lucía', 'Marta', 'Paula', 'Carla', 'Irene',
        'Alba', 'Nerea', 'Laia', 'Ainhoa', 'Noa', 'Claudia', 'Sara', 'Elena', 'Aitana', 'Rocío',
    ];

    private const SURNAMES = [
        'García', 'Martínez', 'López', 'Sánchez', 'Pérez', 'Gómez', 'Ruiz', 'Hernández', 'Jiménez', 'Díaz', 'Moreno', 'Álvarez', 'Romero', 'Navarro',
        'Torres', 'Domínguez', 'Vázquez', 'Ramos', 'Gil', 'Serrano', 'Molina', 'Blanco', 'Suárez', 'Castro', 'Ortega', 'Delgado', 'Ortiz', 'Marín',
        'Iglesias', 'Medina', 'Garrido', 'Cortés', 'Castillo', 'Santos', 'Lozano', 'Guerrero', 'Cano', 'Prieto', 'Méndez', 'Cruz',
    ];

    /** Line-ups by number of players. The substitutes repeat positions from the end, plus a goalkeeper */
    private const LINE_UPS = [
        5 => ['GK', 'CB', 'LW', 'RW', 'ST'],
        6 => ['GK', 'CB', 'CB', 'CM', 'CM', 'ST'],
        7 => ['GK', 'LB', 'CB', 'RB', 'CM', 'CAM', 'ST'],
        8 => ['GK', 'LB', 'CB', 'RB', 'LW', 'CM', 'RW', 'ST'],
        11 => ['GK', 'LB', 'CB', 'CB', 'RB', 'CDM', 'CM', 'CAM', 'LW', 'ST', 'RW'],
    ];

    /** @return array<int, string> Names that no team has yet */
    public static function suggestTeams(string $level, int $count = self::MIN_TEAMS): array
    {
        $taken = Team::pluck('name')->map(self::key(...))->flip();
        $names = [];
        foreach (self::PREFIXES[$level] ?? array_merge(...array_values(self::PREFIXES)) as $prefix) {
            foreach (self::PLACES as $place) {
                $names[] = "$prefix $place";
            }
        }

        return collect($names)->reject(fn ($name) => $taken->has(self::key($name)))->shuffle()->take($count)->values()->all();
    }

    /** Databases such as MySQL take "Peña" and "pena" for the same name */
    public static function key(string $name): string
    {
        return Str::lower(Str::ascii($name));
    }

    /**
     * The settings have the names of the new teams, and the ids of those that exist already.
     *
     * @param  array{name: string, players_per_team: int, legs: int, ages: array{int, int}, teams: array<int, string>, team_ids: array<int, int>}  $settings
     */
    public function addChampionship(Tournament $tournament, array $settings, ?Carbon $start): Category
    {
        $category = new Category(['name' => "$tournament->name: $settings[name]"]);
        $category->forceFill([
            'tournament_id' => $tournament->id,
            'user_id' => $tournament->user_id,
            'players_per_team' => $settings['players_per_team'],
            'legs' => $settings['legs'],
        ])->save();

        $teams = collect($settings['teams'])->map(function ($name) use ($category, $tournament) {
            $team = new Team(['name' => $name, 'category_id' => $category->id]);
            $team->forceFill(['user_id' => $tournament->user_id, 'strength' => random_int(35, 65)])->save();

            return $team;
        });
        $this->addPlayers($teams, $settings['players_per_team'], $settings['ages']);
        $teams = $teams->concat(Team::findMany($settings['team_ids']));
        $category->entrants()->attach($teams->pluck('id'));
        $this->addGames($category, $teams, $start);

        return $category;
    }

    /**
     * Enters teams that exist already. If nobody has touched the calendar it's made again. Otherwise it
     * stays as it is, and the new teams get their matches after the last round.
     *
     * @param  Collection<int, Team>  $new
     */
    public function addTeams(Category $category, Collection $new): void
    {
        $old = $category->entrants()->get();
        $category->entrants()->attach($new->pluck('id'));
        $teams = $old->concat($new);
        if ($this->isUntouched($category)) {
            $this->remakeCalendar($category, $teams);

            return;
        }

        $pairs = [];
        $rivals = $old->pluck('id')->all();
        foreach ($new as $team) {
            foreach ($rivals as $i => $rival) {
                $pair = $i % 2 ? [$rival, $team->id] : [$team->id, $rival];
                $pairs[] = $pair;
                if ($category->legs === 2) {
                    $pairs[] = array_reverse($pair);
                }
            }
            $rivals[] = $team->id;
        }
        $rounds = self::spread($pairs);
        $last = Carbon::parse($category->games()->max('game_date'))->startOfDay();
        // If the calendar is over, one a day until yesterday: matches with a future date can't be simulated
        $date = $last->isBefore(today())
            ? fn ($i) => today()->subDays(count($rounds) - $i)
            : fn ($i) => $last->copy()->addWeeks($i + 1);
        $this->insertGames($category, $teams, $rounds, $date, (int) $category->games()->max('round') + 1);
    }

    /** Takes out a team that hasn't played yet. If it was created for this championship, it's deleted */
    public function removeTeam(Category $category, Team $team): void
    {
        $untouched = $this->isUntouched($category);
        $team->games()->where('category_id', $category->id)->get()->each->delete();
        $category->entrants()->detach($team);
        if ($team->category_id === $category->id) {
            $other = $team->championships()->first();
            $other ? $team->fill(['category_id' => $other->id])->recalculate() : $team->delete();
        }
        if ($untouched) {
            $this->remakeCalendar($category, $category->entrants()->get());
        }
    }

    /** @param  bool  $deleted  Whether removeTeam() will delete the team */
    public static function removalWarning(Category $category, Team $team, bool $deleted): string
    {
        return __(':team will leave :championship, and its matches there will be deleted.', ['team' => $team->name, 'championship' => $category->name])
            . ($deleted ? ' ' . __('It was created for this championship, so the team and its players will be deleted too.') : '');
    }

    /** Whether the calendar is still as it was made: nothing played, started, changed or added by hand */
    private function isUntouched(Category $category): bool
    {
        return $category->games()->where(fn ($query) => $query->whereNotNull('played_at')->orWhereNotNull('started_at')
            ->orWhereNull('round')->orWhereColumn('updated_at', '>', 'created_at')->orWhereHas('events'))->doesntExist();
    }

    private function remakeCalendar(Category $category, Collection $teams): void
    {
        [$first, $last] = [$category->games()->min('game_date'), $category->games()->max('game_date')];
        $over = ! $last || Carbon::parse($last)->isBefore(today());
        $category->games()->delete();
        $this->addGames($category, $teams, $over ? null : Carbon::parse($first)->startOfDay());
    }

    /** Puts the matches in as few rounds as it can, without anybody playing twice in the same one */
    private static function spread(array $pairs): array
    {
        $rounds = [];
        while ($pairs) {
            $busy = $round = [];
            foreach ($pairs as $i => $pair) {
                if (! array_intersect($pair, $busy)) {
                    array_push($busy, ...$pair);
                    $round[] = $pair;
                    unset($pairs[$i]);
                }
            }
            $rounds[] = $round;
        }

        return $rounds;
    }

    private function addPlayers(Collection $teams, int $size, array $ages): void
    {
        $codes = collect(Player::POSITIONS)->keyBy(fn ($position) => Str::between($position, '(', ')'));
        $starters = self::LINE_UPS[$size];
        $squad = [...$starters, 'GK', ...array_slice(array_reverse($starters), 0, intdiv($size, 2) - 1)];
        $rows = [];

        foreach ($teams as $team) {
            $used = [];
            foreach ($squad as $position) {
                do {
                    $name = [Arr::random(self::NAMES), Arr::random(self::SURNAMES) . ' ' . Arr::random(self::SURNAMES)];
                } while (isset($used[implode(' ', $name)]));
                $used[implode(' ', $name)] = true;
                $rows[] = [
                    'name' => $name[0],
                    'last_name' => $name[1],
                    'age' => random_int(...$ages),
                    'position' => $codes[$position],
                    // Clearly not a real identity number
                    'nif' => 'FIC-' . Str::upper(Str::random(12)),
                    'team_id' => $team->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }
        foreach (array_chunk($rows, 100) as $chunk) {
            Player::insert($chunk);
        }
    }

    /** Everybody plays everybody, one round a week. Without a start, the last round was yesterday */
    private function addGames(Category $category, Collection $teams, ?Carbon $start): void
    {
        $rounds = self::rounds($teams->pluck('id')->shuffle()->all(), $category->legs);
        $start ??= today()->subDay()->subWeeks(count($rounds) - 1);
        $this->insertGames($category, $teams, $rounds, fn ($i) => $start->copy()->addWeeks($i));
    }

    /** Level teams are drawn in pairs at random. If they are an odd number, one goes through without playing */
    public function addTiebreak(Category $category, Collection $teams, Carbon $date, bool $extraTime): void
    {
        $round = (int) $category->games()->max('round') + 1;
        foreach ($teams->shuffle()->chunk(2)->map->values()->filter(fn ($pair) => count($pair) === 2) as [$home, $away]) {
            Game::forceCreate([
                'category_id' => $category->id,
                'team1_id' => $home->id,
                'team2_id' => $away->id,
                'round' => $round,
                'game_date' => $date,
                'is_tiebreak' => true,
                'extra_time' => $extraTime,
            ]);
        }
    }

    /** @param  callable(int): Carbon  $date  The day of each round, counting from 0 */
    private function insertGames(Category $category, Collection $teams, array $rounds, callable $date, int $first = 1): void
    {
        // The teams may be playing other championships on the same days
        $ids = $teams->pluck('id');
        $busy = [];
        $others = Game::whereBetween('game_date', [$date(0)->startOfDay(), $date(count($rounds) - 1)->endOfDay()])
            ->where(fn ($query) => $query->whereIn('team1_id', $ids)->orWhereIn('team2_id', $ids))->get();
        foreach ($others as $game) {
            $busy[$game->team1_id][] = $game->game_date;
            $busy[$game->team2_id][] = $game->game_date;
        }

        $now = now();
        $rows = [];
        foreach ($rounds as $i => $pairs) {
            foreach ($pairs as $n => [$home, $away]) {
                $taken = [...$busy[$home] ?? [], ...$busy[$away] ?? []];
                $times = array_map(fn ($k) => $date($i)->setTimeFromTimeString(self::KICK_OFFS[($n + $k) % count(self::KICK_OFFS)]), array_keys(self::KICK_OFFS));
                $free = array_find($times, fn ($time) => ! array_any($taken, fn ($other) => abs($time->diffInMinutes($other)) < self::MINUTES_BETWEEN_GAMES));
                $rows[] = [
                    'category_id' => $category->id,
                    'team1_id' => $home,
                    'team2_id' => $away,
                    'round' => $first + $i,
                    'game_date' => $free ?? $times[0],
                    'venue' => 'Campo ' . $teams->firstWhere('id', $home)->name,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }
        Game::insert($rows);
    }

    /**
     * Circle method: the first team stays and the others turn around it. With an odd number, one rests.
     *
     * @return array<int, array<int, array{int, int}>>
     */
    public static function rounds(array $ids, int $legs): array
    {
        if (count($ids) % 2) {
            $ids[] = null;
        }
        $size = count($ids);
        $rounds = [];
        for ($round = 0; $round < $size - 1; $round++) {
            for ($i = 0; $i < $size / 2; $i++) {
                $pair = [$ids[$i], $ids[$size - 1 - $i]];
                if (! in_array(null, $pair, true)) {
                    $rounds[$round][] = ($i === 0 ? $round : $i) % 2 ? array_reverse($pair) : $pair;
                }
            }
            array_splice($ids, 1, 0, [array_pop($ids)]);
        }

        return $legs === 2 ? [...$rounds, ...array_map(fn ($pairs) => array_map(array_reverse(...), $pairs), $rounds)] : $rounds;
    }
}
