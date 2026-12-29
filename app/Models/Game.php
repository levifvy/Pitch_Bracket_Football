<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Game extends Model
{
    use HasFactory;

    protected $fillable = ['category_id', 'team1_id', 'team2_id', 'game_date', 'venue'];

    protected $casts = [
        'game_date' => 'datetime',
        'played_at' => 'datetime',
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

    public function isPlayed(): bool
    {
        return $this->played_at !== null;
    }

    public function hasStarted(): bool
    {
        return $this->game_date->isPast();
    }

    /** played, pending (it has started, but nobody has saved its result) or upcoming */
    public function status(): string
    {
        return match (true) {
            $this->isPlayed() => 'played',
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
                    'category_id' => $this->category_id,
                    'goals_against' => $rival['goals'],
                ]);
            }

            $teams = $this->playerStats()->pluck('team_id', 'player_id')
                ->union(Player::whereKey(array_keys($players))->pluck('team_id', 'id'));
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
            $this->played_at = null;
            $this->save();
        });
    }
}
