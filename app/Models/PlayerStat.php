<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * What one player did in one match. It keeps the team they played for, even if they change team later.
 */
class PlayerStat extends Model
{
    public const STATS = ['goals', 'fouls_commited', 'yellow_cards', 'red_cards'];

    /** Points of merit for the outcome of the team. What the player does is worth the same as for the team */
    public const WIN = 3;

    public const DRAW = 1;

    /** The organiser may rate each player from 1 to 10. Every point above or below this one counts */
    public const AVERAGE_RATING = 5;

    protected $fillable = ['game_id', 'player_id', 'team_id', 'rating', ...self::STATS];

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /** Merit in this match. It must follow the same rules as totals() */
    public function merit(): int
    {
        $outcome = $this->game->results->firstWhere('team_id', $this->team_id)?->match_results;

        return collect(self::STATS)->sum(fn ($stat) => Result::POINTS[$stat] * $this->$stat)
            + match ($outcome) { 1 => self::WIN, 0 => self::DRAW, default => 0 }
            + ($this->rating === null ? 0 : $this->rating - self::AVERAGE_RATING);
    }

    /**
     * One row for each player who has taken part in a match, with their totals and their merit. Only in
     * these championships or, without them, in all that counts for their team (see Result::scopeCounted).
     */
    public static function totals(?array $championships = null): Builder
    {
        $points = collect(self::STATS)->map(fn ($stat) => "player_stats.$stat * (" . Result::POINTS[$stat] . ')')->implode(' + ');
        $outcome = 'CASE results.match_results WHEN 1 THEN ' . self::WIN . ' WHEN 0 THEN ' . self::DRAW . ' ELSE 0 END';
        $rating = 'COALESCE(player_stats.rating - ' . self::AVERAGE_RATING . ', 0)';

        return DB::table('player_stats')
            ->leftJoin('results', fn ($join) => $join->on('results.game_id', 'player_stats.game_id')->on('results.team_id', 'player_stats.team_id'))
            ->join('games', 'games.id', 'player_stats.game_id')
            ->when($championships !== null, fn ($query) => $query->whereIn('games.category_id', $championships), fn ($query) => $query
                ->join('teams', 'teams.id', 'player_stats.team_id')
                ->where(fn ($query) => $query->whereIn('games.category_id', Category::outsideEvents()->select('id')->toBase())->orWhereColumn('games.category_id', 'teams.category_id')))
            ->groupBy('player_stats.player_id')
            ->select('player_stats.player_id')
            ->selectRaw('COUNT(*) AS played, SUM(CASE WHEN results.match_results = 1 THEN 1 ELSE 0 END) AS wins')
            ->selectRaw(collect(self::STATS)->map(fn ($stat) => "SUM(player_stats.$stat) AS $stat")->implode(', '))
            ->selectRaw("AVG(player_stats.rating) AS rating, SUM($points + $outcome + $rating) AS merit");
    }
}
