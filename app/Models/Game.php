<?php

namespace App\Models;

use App\Models\Concerns\OutsideEvents;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class Game extends Model
{
    use HasFactory, OutsideEvents;

    /** The longest that a match can last, with its pauses. After that its clock stops being shown */
    public const MAX_HOURS = 4;

    public const SUSPENSIONS = [
        'weather' => 'Bad weather',
        'pitch' => 'Pitch or floodlights',
        'injury' => 'Serious injury',
        'trouble' => 'Trouble on or off the pitch',
        'other' => 'Another reason',
    ];

    public const FORFEITS = [
        'no_show' => 'It didn\'t turn up',
        'players' => 'Too few players',
        'ineligible' => 'Ineligible player',
        'walked_off' => 'It left the pitch',
        'other' => 'Another reason',
    ];

    /** Hours that must pass between two games of the same team */
    public const HOURS_BETWEEN_GAMES = 2;

    /** Penalties of each team before sudden death */
    public const PENALTIES = 5;

    /** The winner of a match that is awarded wins at least by these goals to none */
    public const FORFEIT_GOALS = 3;

    protected $fillable = ['category_id', 'team1_id', 'team2_id', 'game_date', 'venue'];

    protected $casts = [
        'game_date' => 'datetime',
        'played_at' => 'datetime',
        'started_at' => 'datetime',
        'breaks' => 'array',
        'is_tiebreak' => 'boolean',
        'extra_time' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::deleting(fn (Game $game) => $game->results()->get()->each->delete());
    }

    public function team1(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'team1_id');
    }

    public function team2(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'team2_id');
    }

    /** The team that lost without the match deciding it */
    public function forfeitTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'forfeit_team_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(Result::class);
    }

    public function playerStats(): HasMany
    {
        return $this->hasMany(PlayerStat::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(GameEvent::class)->orderBy('happened_at')->orderBy('id');
    }

    public function isPlayed(): bool
    {
        return $this->played_at !== null;
    }

    public function hasStarted(): bool
    {
        return $this->game_date->isPast();
    }

    /** Its clock was started and nobody has saved the result yet */
    public function isLive(): bool
    {
        return ! $this->isPlayed() && $this->started_at && ! $this->isSuspended() && $this->deadline()->isFuture();
    }

    public function isPaused(): bool
    {
        $break = collect($this->breaks)->last();

        return $break && $break[1] === null;
    }

    /** Stopped until it goes on, perhaps another day. It's a pause with a reason */
    public function isSuspended(): bool
    {
        $break = collect($this->breaks)->last();

        return ! $this->isPlayed() && $break && $break[1] === null && isset($break[2]);
    }

    /** The latest that it can finish. The time it was suspended doesn't count */
    private function deadline(): Carbon
    {
        $suspended = collect($this->breaks)->sum(fn ($break) => isset($break[2]) && $break[1] ? $break[1] - $break[0] : 0);

        return $this->started_at->copy()->addHours(self::MAX_HOURS)->addSeconds($suspended);
    }

    /** When it really started or, if nobody started the clock, when it was scheduled */
    public function kickOff(): Carbon
    {
        return ($this->started_at ?? $this->game_date)->copy();
    }

    /** When it finished, if somebody started its clock. Without it, only when its result was saved is known */
    public function finishedAt(): ?Carbon
    {
        return $this->started_at && $this->isPlayed() ? $this->played_at->copy()->min($this->deadline()) : null;
    }

    /** Seconds of play so far or, once it has finished, in all */
    public function playedSeconds(): int
    {
        return $this->started_at ? $this->secondsAt($this->finishedAt() ?? now()->min($this->deadline())) : 0;
    }

    /** Seconds that its clock has been stopped, without the suspensions. A match nobody finished doesn't go on for ever */
    public function stoppedSeconds(): int
    {
        $end = $this->finishedAt() ?? now()->min($this->deadline());

        return collect($this->pauses())->whereNull(2)->sum(fn ($pause) => max(0, ($pause[1] ?? $end)->getTimestamp() - $pause[0]->getTimestamp()));
    }

    /** @return array<int, array{Carbon, ?Carbon, ?string}> When each pause began and ended, and why if it was a suspension. The current one has no end */
    public function pauses(): array
    {
        $time = fn (?int $timestamp) => $timestamp === null ? null : Carbon::createFromTimestamp($timestamp, config('app.timezone'));

        return array_map(fn ($break) => [$time($break[0]), $time($break[1]), $break[2] ?? null], $this->breaks ?? []);
    }

    /** The moment when that minute of play began: the opposite of minuteOf() */
    public function timeOfMinute(int $minute): Carbon
    {
        $time = $this->kickOff()->addMinutes($minute - 1);
        foreach ($this->breaks ?? [] as [$from, $to]) {
            if ($to && $time->getTimestamp() >= $from) {
                $time->addSeconds($to - $from);
            }
        }

        return $time;
    }

    /** Seconds played by then, without the pauses */
    public function secondsAt(Carbon $time): int
    {
        $time = $time->getTimestamp();
        $paused = collect($this->breaks)->sum(fn ($break) => max(0, min($break[1] ?? $time, $time) - $break[0]));

        return max(0, $time - $this->kickOff()->getTimestamp() - $paused);
    }

    /** As in football, the first minute is 1 */
    public function minuteOf(GameEvent $event): int
    {
        return intdiv($this->secondsAt($event->happened_at), 60) + 1;
    }

    /** Returns whether the clock could do it. Suspending the match needs a reason */
    public function moveClock(string $action, ?string $reason = null): bool
    {
        return $this->locked(function (Game $game) use ($action, $reason) {
            $breaks = $game->breaks ?? [];
            $now = now()->startOfSecond();

            $possible = ! $game->isPlayed() && match ($action) {
                'start' => ! $game->started_at && $game->events()->doesntExist(),
                'reset' => $game->started_at && $game->events()->doesntExist(),
                'pause' => $game->isLive() && ! $game->isPaused(),
                'resume' => $game->isSuspended() || ($game->isLive() && $game->isPaused()),
                'suspend' => $game->started_at && ! $game->isSuspended(),
                'finish' => $game->started_at || $game->hasStarted(),
            };
            if (! $possible) {
                return false;
            }

            if ($action === 'finish') {
                $game->finish($now);

                return true;
            }
            if ($action === 'suspend') {
                // If it was paused already, it stopped then
                $last = $game->isPaused() ? array_key_last($breaks) : count($breaks);
                $breaks[$last] = [$breaks[$last][0] ?? $now->min($game->deadline())->getTimestamp(), null, $reason];
            } elseif ($action === 'pause') {
                $breaks[] = [$now->getTimestamp(), null];
            } elseif ($action === 'resume') {
                $breaks[array_key_last($breaks)][1] = $now->getTimestamp();
            } else {
                $breaks = [];
                $game->started_at = $action === 'start' ? $now : null;
                // It was brought forward or put off
                if ($action === 'start' && ! $game->game_date->between($now->copy()->subHours(self::MAX_HOURS), $now)) {
                    $game->game_date = $now->copy()->startOfMinute();
                }
            }
            $game->breaks = $breaks ?: null;

            return $game->save();
        });
    }

    /** The result is what the match log adds up to */
    private function finish(Carbon $now): void
    {
        if ($this->started_at) {
            $breaks = $this->breaks;
            // If nobody finished it in time, it can't have lasted longer than this. And if it was
            // suspended and never went on, it finished then
            $this->played_at = $this->isSuspended() ? Carbon::createFromTimestamp(end($breaks)[0], config('app.timezone')) : $now->copy()->min($this->deadline());
            if ($breaks && end($breaks)[1] === null) {
                $breaks[array_key_last($breaks)][1] = max(end($breaks)[0], $this->played_at->getTimestamp());
                $this->breaks = $breaks;
            }
        }
        $tally = $this->tally();
        $this->recordResult($tally['teams'][$this->team1_id], $tally['teams'][$this->team2_id], $tally['players']);
    }

    /** This team loses, whatever the result was. Returns false if the match was already awarded */
    public function forfeit(int $teamId, string $reason): bool
    {
        return $this->locked(function (Game $game) use ($teamId, $reason) {
            if ($game->forfeit_team_id) {
                return false;
            }
            $game->forfeit_team_id = $teamId;
            $game->forfeit_reason = $reason;

            if ($game->isPlayed()) {
                $figures = fn ($id) => $game->results->firstWhere('team_id', $id)->only(PlayerStat::STATS);
                $players = $game->playerStats->keyBy('player_id')->map->only([...PlayerStat::STATS, 'rating']);
                $game->recordResult($figures($game->team1_id), $figures($game->team2_id), $players->all());
            } else {
                $game->finish(now()->startOfSecond());
            }

            return true;
        });
    }

    /** played, live, suspended, pending (it has started, but nobody has saved its result) or upcoming */
    public function status(): string
    {
        return match (true) {
            $this->isPlayed() => 'played',
            $this->isLive() => 'live',
            $this->isSuspended() => 'suspended',
            $this->hasStarted() => 'pending',
            default => 'upcoming',
        };
    }

    public function scopeStatus(Builder $query, ?string $status): void
    {
        match ($status) {
            'played' => $query->whereNotNull('played_at'),
            'pending' => $query->whereNull('played_at')->where('game_date', '<=', now()),
            'upcoming' => $query->whereNull('played_at')->where('game_date', '>', now()),
            default => null,
        };
    }

    /** Games of any of these teams that are too close to that time */
    public function scopeClashing(Builder $query, Carbon $date, array $teams): void
    {
        $query->where('game_date', '>', $date->copy()->subHours(self::HOURS_BETWEEN_GAMES))
            ->where('game_date', '<', $date->copy()->addHours(self::HOURS_BETWEEN_GAMES))
            ->where(fn ($query) => $query->whereIn('team1_id', $teams)->orWhereIn('team2_id', $teams));
    }

    /** Only a tiebreak needs a winner. In the others a draw is a result like any other */
    public function needsPenalties(): bool
    {
        return $this->is_tiebreak && $this->isPlayed() && $this->goalsOf($this->team1_id) === $this->goalsOf($this->team2_id);
    }

    public function hasPenalties(): bool
    {
        return $this->penalties1 !== null && $this->penalties2 !== null;
    }

    /** Null if it hasn't been played, or if it ended in a draw and no penalties have been saved */
    public function winnerId(): ?int
    {
        if (! $this->isPlayed()) {
            return null;
        }

        return [-1 => $this->team2_id, 0 => null, 1 => $this->team1_id][$this->goalsOf($this->team1_id) <=> $this->goalsOf($this->team2_id) ?: $this->penalties1 <=> $this->penalties2];
    }

    /** A shoot-out stops as soon as one team can't be caught, and after five penalties each it's sudden death */
    public static function possiblePenalties(int $one, int $other): bool
    {
        [$most, $least] = [max($one, $other), min($one, $other)];

        return match (true) {
            $most === $least => false,
            $most > self::PENALTIES => $most - $least === 1,
            $most === self::PENALTIES => $most - $least <= 2,
            default => $most - $least <= 3,
        };
    }

    /** Returns false if the match doesn't need them (any more) */
    public function savePenalties(int $one, int $other): bool
    {
        return $this->locked(function (Game $game) use ($one, $other) {
            return $game->needsPenalties() && $game->forceFill(['penalties1' => $one, 'penalties2' => $other])->save();
        });
    }

    public function goalsOf(int $teamId): int
    {
        return (int) $this->results->firstWhere('team_id', $teamId)?->goals;
    }

    /**
     * The team that each player played for in this match, by player id. Those who took part keep it
     * even if they have changed team since.
     */
    public function teamsOfPlayers(array $ids): Collection
    {
        return $this->playerStats()->pluck('team_id', 'player_id')
            ->union($this->events()->whereNotNull('player_id')->pluck('team_id', 'player_id'))
            ->union(Player::whereKey($ids)->pluck('team_id', 'id'));
    }

    /**
     * What the events add up to: for each player, for each team, and what belongs to a team but to
     * none of its players, such as the own goals of the rival. What was annulled doesn't count.
     *
     * @return array{players: array, teams: array, others: array}
     */
    public function tally(): array
    {
        $none = array_fill_keys(PlayerStat::STATS, 0);
        $teams = $others = [$this->team1_id => $none, $this->team2_id => $none];
        $players = [];

        foreach ($this->events->whereNull('annulled_at') as $event) {
            $ownGoal = $event->type === GameEvent::OWN_GOAL;
            $stat = $ownGoal ? 'goals' : GameEvent::STATS[$event->type] ?? null;
            if (! $stat) {
                // It adds nothing, but whoever did it took part
                if ($event->player_id) {
                    $players[$event->player_id] ??= $none;
                }
                continue;
            }
            $team = ! $ownGoal ? $event->team_id : ($event->team_id === $this->team1_id ? $this->team2_id : $this->team1_id);

            $teams[$team][$stat]++;
            if ($event->player_id) {
                $players[$event->player_id] ??= $none;
            }
            if ($event->player_id && ! $ownGoal) {
                $players[$event->player_id][$stat]++;
            } else {
                $others[$team][$stat]++;
            }
        }

        return compact('players', 'teams', 'others');
    }

    /** Nobody else can change the match meanwhile, and it's as they left it */
    public function whileLocked(callable $change): mixed
    {
        return $this->locked(function () use ($change) {
            $this->refresh();

            return $change();
        });
    }

    /**
     * Gives the match as it is now, with nobody else changing it. The event goes first, as in whatever changes
     * its matches or its titles in bulk: so they wait for each other. If the match has been deleted, it isn't found.
     *
     * @param  array<int, int>  $events  Others that the change affects. All of them are locked in the same order
     */
    public function locked(callable $change, array $events = []): mixed
    {
        while (true) {
            // Read before the transaction, or MySQL would go on showing what there was before the wait
            $category = $this->category_id;
            $ids = collect([...$events, $this->category?->tournament_id])->filter()->unique()->sort();

            [$done, $result] = DB::transaction(function () use ($change, $category, $ids) {
                $ids->each(fn ($id) => Tournament::lock($id));
                $game = self::whereKey($this->id)->lockForUpdate()->firstOrFail();

                return $game->category_id === $category ? [true, $change($game)] : [false, null];
            });
            if ($done) {
                return $result;
            }
            // Somebody has just moved it, perhaps to another event: that is the one to lock. And whoever
            // could change it before may not be able to any more
            $this->refresh();
            Gate::authorize('manage', $this);
        }
    }

    /**
     * Adds, annuls or deletes events. If the result is saved already, it follows them: figures that came from
     * the events change with them, and those that were written by hand are never lowered.
     */
    public function changeEvents(callable $change): void
    {
        $this->whileLocked(function () use ($change) {
            $this->load('events');
            $before = $this->tally();
            $change();
            $this->load('events', 'results', 'playerStats');

            if ($this->isPlayed()) {
                $this->followEvents($before, $this->tally());
            }
        });
    }

    private function followEvents(array $before, array $after): void
    {
        $follow = fn (int $saved, int $old, int $new) => $saved === $old ? $new : max($saved, $new);
        $saved = $this->playerStats->keyBy('player_id');
        $teams = $this->teamsOfPlayers([]);
        $players = [];

        foreach ($saved->keys()->merge(array_keys($after['players']))->unique() as $id) {
            foreach (PlayerStat::STATS as $stat) {
                $players[$id][$stat] = $follow((int) $saved->get($id)?->$stat, $before['players'][$id][$stat] ?? 0, $after['players'][$id][$stat] ?? 0);
            }
            $players[$id]['rating'] = $saved->get($id)?->rating;
        }

        $totals = [];
        foreach ([$this->team1_id, $this->team2_id] as $teamId) {
            $result = $this->results->firstWhere('team_id', $teamId);
            foreach (PlayerStat::STATS as $stat) {
                $old = $before['others'][$teamId][$stat] + $saved->where('team_id', $teamId)->sum($stat);
                $new = $after['others'][$teamId][$stat] + collect($players)->filter(fn ($row, $id) => $teams[$id] === $teamId)->sum($stat);
                $totals[$teamId][$stat] = $follow((int) $result?->$stat, $old, $new);
            }
        }

        $this->recordResult($totals[$this->team1_id], $totals[$this->team2_id], $players);
    }

    /**
     * Saves the result, replacing any previous one, so that saving twice never counts twice.
     *
     * @param  array<string, int>  $home
     * @param  array<string, int>  $away
     * @param  array<int, array<string, int>>  $players  Stats of each player who took part, by player id
     */
    public function recordResult(array $home, array $away, array $players = []): void
    {
        $this->locked(function () use ($home, $away, $players) {
            // In a match that was awarded the goals are at least these. The rest stays as it was
            if ($this->forfeit_team_id) {
                $won = $this->forfeit_team_id === $this->team1_id ? $away['goals'] - $home['goals'] : $home['goals'] - $away['goals'];
                if ($won < self::FORFEIT_GOALS) {
                    $home['goals'] = $this->forfeit_team_id === $this->team1_id ? 0 : self::FORFEIT_GOALS;
                    $away['goals'] = self::FORFEIT_GOALS - $home['goals'];
                }
            }

            foreach ([[$this->team1_id, $home, $away], [$this->team2_id, $away, $home]] as [$teamId, $own, $rival]) {
                $this->results()->updateOrCreate(['team_id' => $teamId], [
                    ...$own,
                    // A foul committed by one team is a foul received by the other
                    'fouls_received' => $rival['fouls_commited'] ?? 0,
                    'category_id' => $this->category_id,
                    'goals_against' => $rival['goals'],
                ]);
            }

            $teams = $this->teamsOfPlayers(array_keys($players));
            $this->playerStats()->delete();
            foreach ($players as $id => $stats) {
                $this->playerStats()->create([...$stats, 'player_id' => $id, 'team_id' => $teams[$id]]);
            }

            // Saving the result of an upcoming game means that it has been played already
            if (! $this->hasStarted()) {
                $this->game_date = now()->startOfMinute();
            }
            $this->played_at ??= now();
            // A goal added or annulled later may have given it a winner
            if ($home['goals'] !== $away['goals']) {
                $this->penalties1 = $this->penalties2 = null;
            }
            $this->save();
        });
    }

    public function clearResult(): void
    {
        $this->whileLocked(function () {
            $this->results()->get()->each->delete();
            $this->playerStats()->delete();
            // The match goes on from where it finished, so the time since then is a pause
            if ($end = $this->finishedAt()) {
                $breaks = $this->breaks ?? [];
                $last = array_key_last($breaks);
                // If it finished because it never went on, it's suspended again
                if ($last !== null && isset($breaks[$last][2]) && $breaks[$last][1] === $end->getTimestamp()) {
                    $breaks[$last][1] = null;
                } else {
                    $breaks[] = [$end->getTimestamp(), null];
                }
                $this->breaks = $breaks;
            }
            $this->played_at = $this->forfeit_team_id = $this->forfeit_reason = $this->penalties1 = $this->penalties2 = null;
            $this->save();
        });
    }
}
