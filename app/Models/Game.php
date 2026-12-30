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

class Game extends Model
{
    use HasFactory, OutsideEvents;

    /** The longest that a match can last, with its pauses. After that its clock stops being shown */
    public const MAX_HOURS = 4;

    protected $fillable = ['category_id', 'team1_id', 'team2_id', 'game_date', 'venue'];

    protected $casts = [
        'game_date' => 'datetime',
        'played_at' => 'datetime',
        'started_at' => 'datetime',
        'breaks' => 'array',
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
        return ! $this->isPlayed() && $this->started_at?->gt(now()->subHours(self::MAX_HOURS));
    }

    public function isPaused(): bool
    {
        $break = collect($this->breaks)->last();

        return $break && $break[1] === null;
    }

    /** When it really started or, if nobody started the clock, when it was scheduled */
    public function kickOff(): Carbon
    {
        return ($this->started_at ?? $this->game_date)->copy();
    }

    /** When it finished, if somebody started its clock. Without it, only when its result was saved is known */
    public function finishedAt(): ?Carbon
    {
        return $this->started_at && $this->isPlayed() ? $this->played_at->copy()->min($this->started_at->copy()->addHours(self::MAX_HOURS)) : null;
    }

    /** Seconds of play so far or, once it has finished, in all */
    public function playedSeconds(): int
    {
        return $this->started_at ? $this->secondsAt($this->finishedAt() ?? now()->min($this->started_at->copy()->addHours(self::MAX_HOURS))) : 0;
    }

    /** Seconds that its clock has been stopped. A match nobody finished doesn't go on for ever */
    public function stoppedSeconds(): int
    {
        $end = $this->finishedAt() ?? now()->min($this->started_at->copy()->addHours(self::MAX_HOURS));

        return collect($this->pauses())->sum(fn ($pause) => max(0, ($pause[1] ?? $end)->getTimestamp() - $pause[0]->getTimestamp()));
    }

    /** @return array<int, array{Carbon, ?Carbon}> When each pause began and ended. The current one has no end */
    public function pauses(): array
    {
        $time = fn (?int $timestamp) => $timestamp === null ? null : Carbon::createFromTimestamp($timestamp, config('app.timezone'));

        return array_map(fn ($break) => [$time($break[0]), $time($break[1])], $this->breaks ?? []);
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

    /** Returns whether the clock could do it */
    public function moveClock(string $action): bool
    {
        return DB::transaction(function () use ($action) {
            $game = self::whereKey($this->id)->lockForUpdate()->first();
            $breaks = $game->breaks ?? [];
            $now = now()->startOfSecond();

            $possible = ! $game->isPlayed() && match ($action) {
                'start' => ! $game->started_at && $game->events()->doesntExist(),
                'reset' => $game->started_at && $game->events()->doesntExist(),
                'pause' => $game->isLive() && ! $game->isPaused(),
                'resume' => $game->isLive() && $game->isPaused(),
                'finish' => $game->started_at || $game->hasStarted(),
            };
            if (! $possible) {
                return false;
            }

            if ($action === 'finish') {
                $game->finish($now);

                return true;
            }
            if ($action === 'pause') {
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
            // If nobody finished it in time, it can't have lasted longer than this
            $this->played_at = $now->copy()->min($this->started_at->copy()->addHours(self::MAX_HOURS));
            if ($this->isPaused()) {
                $breaks = $this->breaks;
                $breaks[array_key_last($breaks)][1] = max(end($breaks)[0], $this->played_at->getTimestamp());
                $this->breaks = $breaks;
            }
        }
        $tally = $this->tally();
        $this->recordResult($tally['teams'][$this->team1_id], $tally['teams'][$this->team2_id], $tally['players']);
    }

    /** played, live, pending (it has started, but nobody has saved its result) or upcoming */
    public function status(): string
    {
        return match (true) {
            $this->isPlayed() => 'played',
            $this->isLive() => 'live',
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
     * none of its players, such as the own goals of the rival.
     *
     * @return array{players: array, teams: array, others: array}
     */
    public function tally(): array
    {
        $none = array_fill_keys(PlayerStat::STATS, 0);
        $teams = $others = [$this->team1_id => $none, $this->team2_id => $none];
        $players = [];

        foreach ($this->events as $event) {
            $ownGoal = $event->type === GameEvent::OWN_GOAL;
            $stat = $ownGoal ? 'goals' : GameEvent::STATS[$event->type];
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

    /**
     * Adds or deletes events. If the result is saved already, it follows them: figures that came from
     * the events change with them, and those that were written by hand are never lowered.
     */
    public function changeEvents(callable $change): void
    {
        DB::transaction(function () use ($change) {
            self::whereKey($this->id)->lockForUpdate()->first();
            $this->refresh()->load('events');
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
        DB::transaction(function () use ($home, $away, $players) {
            self::whereKey($this->id)->lockForUpdate()->first();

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
            $this->save();
        });
    }

    public function clearResult(): void
    {
        DB::transaction(function () {
            $this->results()->get()->each->delete();
            $this->playerStats()->delete();
            // The match goes on from where it finished, so the time since then is a pause
            if ($end = $this->finishedAt()) {
                $this->breaks = [...$this->breaks ?? [], [$end->getTimestamp(), null]];
            }
            $this->played_at = null;
            $this->save();
        });
    }
}
