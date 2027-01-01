<?php

namespace App\Models;

use App\Models\Concerns\HasImage;
use App\Models\Concerns\Searchable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Player extends Model
{
    use HasFactory, HasImage, Searchable;

    public const SEARCHABLE = ['name', 'last_name'];

    /** From nursery school on */
    public const MIN_AGE = 3;

    public const MAX_AGE = 99;

    public const POSITIONS = [
        'Goalkeeper_(GK)',
        'Center-back_(CB)',
        'Full-back_left_(LB)',
        'Full-back_right_(RB)',
        'Defensive midfielder_(CDM)',
        'Central midfielder_(CM)',
        'Attacking midfielder_(CAM)',
        'Winger_left_(LW)',
        'Winger_right_(RW)',
        'Striker_(ST)',
        'Striker_(CF)',
    ];

    protected $fillable = ['name', 'last_name', 'age', 'position', 'nif', 'team_id'];

    public function scopeOutsideEvents(Builder $query): void
    {
        $query->whereIn('players.team_id', Team::outsideEvents()->select('id'));
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function stats(): HasMany
    {
        return $this->hasMany(PlayerStat::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(GameEvent::class);
    }

    /** Adds played, wins, goals, fouls_commited, yellow_cards, red_cards, rating (the average) and merit. See PlayerStat::totals() */
    public function scopeWithMerit(Builder $query, ?array $championships = null): void
    {
        $totals = ['played', 'wins', ...PlayerStat::STATS, 'merit'];

        $query->leftJoinSub(PlayerStat::totals($championships), 'totals', 'totals.player_id', '=', 'players.id')
            ->select('players.*', 'totals.rating')
            ->selectRaw(collect($totals)->map(fn ($total) => "COALESCE(totals.$total, 0) AS $total")->implode(', '))
            ->withCasts([...array_fill_keys($totals, 'integer'), 'rating' => 'float']);
    }

    /** After withMerit. Players who haven't played yet go last */
    public function scopeRanked(Builder $query): void
    {
        $query->orderByRaw('CASE WHEN totals.played IS NULL THEN 1 ELSE 0 END')
            ->orderByDesc('totals.merit')->orderByDesc('totals.goals')
            ->orderBy('players.name')->orderBy('players.id');
    }

    protected function fullName(): Attribute
    {
        return Attribute::get(fn () => "$this->name $this->last_name");
    }

    protected function positionName(): Attribute
    {
        return Attribute::get(fn () => self::positionLabel($this->position));
    }

    /** The position as it is shown, in the language of the page */
    public static function positionLabel(string $position): string
    {
        return __(str_replace('_', ' ', $position));
    }
}
