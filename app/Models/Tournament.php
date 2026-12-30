<?php

namespace App\Models;

use App\Models\Concerns\HasOwner;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/**
 * What the pages call an event: a set of championships, each of them a category with its own teams.
 */
class Tournament extends Model
{
    use HasOwner;

    public const WIN = 3;

    public const DRAW = 1;

    protected $fillable = ['name'];

    protected static function booted(): void
    {
        // The database deletes everything else, but not the pictures. Its teams only play each other,
        // so there are no other totals to work out again
        static::deleting(function (Tournament $tournament) {
            $teams = $tournament->teams()->pluck('teams.id');
            Player::whereIn('team_id', $teams)->whereNotNull('image')->get()->each->delete();
            Team::whereKey($teams)->whereNotNull('image')->get()->each->delete();
        });
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class)->orderBy('id');
    }

    public function teams(): HasManyThrough
    {
        return $this->hasManyThrough(Team::class, Category::class);
    }

    public function games(): HasManyThrough
    {
        return $this->hasManyThrough(Game::class, Category::class);
    }

    /** How big it is and how much of it has been played */
    public function scopeWithProgress(Builder $query): void
    {
        $query->withCount(['categories', 'teams', 'games', 'games as played_count' => fn ($query) => $query->whereNotNull('played_at')]);
    }

    /** The first team of each championship, once it has started */
    public function leaders(): Collection
    {
        return $this->standings()->unique('category_id')->filter(fn ($team) => $team->played > 0)->sortBy('category_id')->values();
    }

    /** Teams with their record, points and goal difference, ordered as in a football table */
    public function standings(): Collection
    {
        $teams = $this->teams()->with('category')->withRecord()->get();

        foreach ($teams as $team) {
            $team->points = $team->wins * self::WIN + $team->draws * self::DRAW;
            $team->difference = $team->goals - $team->goals_against;
            $team->average = $team->played ? $team->points / $team->played : 0;
        }

        // Championships may have more or fewer matches, so between them what counts is the average.
        // In the same championship it gives the same order as the points, once a round is complete
        return $teams->sort(fn ($a, $b) => [$b->average, $b->difference, $b->goals, $a->red_cards, $a->yellow_cards, $a->name]
            <=> [$a->average, $a->difference, $a->goals, $b->red_cards, $b->yellow_cards, $b->name])->values();
    }
}
