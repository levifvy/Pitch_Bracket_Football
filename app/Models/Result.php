<?php

namespace App\Models;

use App\Models\Concerns\OutsideEvents;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * What one team did in one match. Team totals are always the sum of their results.
 */
class Result extends Model
{
    use OutsideEvents;

    /** Points that each event adds to the score. match_results is 1 (win), 0 (draw) or -1 (loss) */
    public const POINTS = [
        'goals' => 5,
        'fouls_commited' => -2,
        'yellow_cards' => -3,
        'red_cards' => -4,
        'match_results' => 10,
    ];

    protected $fillable = [
        'category_id',
        'team_id',
        'game_id',
        'goals',
        'goals_against',
        'fouls_commited',
        'fouls_received',
        'red_cards',
        'yellow_cards',
        'match_results',
    ];

    protected $casts = ['carried_over' => 'boolean'];

    protected static function booted(): void
    {
        static::saving(fn (Result $result) => $result->settle() && true);

        static::saved(function (Result $result) {
            // The original values are still available here, before Eloquent syncs them
            foreach (array_unique(array_filter([$result->team_id, $result->getOriginal('team_id')])) as $id) {
                Team::find($id)?->recalculate();
            }
        });

        static::deleted(fn (Result $result) => Team::find($result->team_id)?->recalculate());
    }

    /**
     * What counts for the totals of a team: everything but tiebreaks and the championships it entered from
     * another category. Without a home, the query must be part of one of teams.
     */
    public function scopeCounted(Builder $query, ?int $home = null): void
    {
        $query->withoutTiebreaks()->where(fn ($query) => $query
            ->whereIn('results.category_id', Category::outsideEvents()->select('id'))
            ->when($home, fn ($query) => $query->orWhere('results.category_id', $home), fn ($query) => $query->orWhereColumn('results.category_id', 'teams.category_id')));
    }

    /** Tiebreaks decide a title, but add nothing to any table */
    public function scopeWithoutTiebreaks(Builder $query): void
    {
        $query->where(fn ($query) => $query->whereNull('results.game_id')
            ->orWhereNotIn('results.game_id', Game::where('is_tiebreak', true)->select('id')));
    }

    /** What each team adds up to in these results */
    public function scopeTotals(Builder $query): void
    {
        $query->groupBy('team_id')->select('team_id')
            ->selectRaw(collect(Team::TOTALS)->map(fn ($column) => "SUM($column) AS $column")->implode(', '));
    }

    /** Works out who won and the score */
    public function settle(): static
    {
        if ($this->goals_against !== null) {
            $this->match_results = (int) $this->goals <=> (int) $this->goals_against;
        } elseif ($this->getOriginal('goals_against') !== null) {
            $this->match_results = 0;
        }
        $this->score = collect(self::POINTS)->map(fn ($points, $stat) => $points * (int) $this->$stat)->sum();

        return $this;
    }

    /** Won, Drawn or Lost, or null when the rival's goals are unknown */
    public function outcome(): ?string
    {
        return $this->goals_against === null ? null : [-1 => __('Lost (match)'), 0 => __('Drawn (match)'), 1 => __('Won (match)')][$this->match_results];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function rival(): ?Team
    {
        return $this->game?->team1_id === $this->team_id ? $this->game?->team2 : $this->game?->team1;
    }
}
