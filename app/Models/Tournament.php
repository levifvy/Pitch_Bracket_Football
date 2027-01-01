<?php

namespace App\Models;

use App\Models\Concerns\HasOwner;
use App\Support\Title;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Collection as BaseCollection;
use Illuminate\Support\Facades\DB;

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
        // The database deletes everything else, but not the pictures. What happens in an event doesn't
        // count for the teams that come from outside, so there are no other totals to work out again
        static::deleting(function (Tournament $tournament) {
            $categories = $tournament->categories()->pluck('id');
            Category::rehomeTeams($categories->all());
            $teams = Team::whereIn('category_id', $categories)->pluck('id');
            Player::whereIn('team_id', $teams)->whereNotNull('image')->get()->each->delete();
            Team::whereKey($teams)->whereNotNull('image')->get()->each->delete();
        });
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class)->orderBy('id');
    }

    /** Every team that plays in it, once. It's a query, not a relation */
    public function teams(): Builder
    {
        return Team::whereHas('championships', fn ($query) => $query->where('tournament_id', $this->id));
    }

    public function games(): HasManyThrough
    {
        return $this->hasManyThrough(Game::class, Category::class);
    }

    /** How big it is and how much of it has been played */
    public function scopeWithProgress(Builder $query): void
    {
        $query->withCount(['categories', 'games', 'games as played_count' => fn ($query) => $query->whereNotNull('played_at')])
            ->selectSub(DB::table('category_team')->join('categories', 'categories.id', 'category_team.category_id')
                ->whereColumn('categories.tournament_id', 'tournaments.id')->selectRaw('COUNT(DISTINCT category_team.team_id)'), 'teams_count');
    }

    /** The first team of each championship, once it has started */
    public function leaders(): Collection
    {
        return $this->standings()->unique('category_id')->filter(fn ($team) => $team->played > 0)->sortBy('category_id')->values();
    }

    /** @return BaseCollection<int, Title> The table and the winner of each championship, by its id */
    public function titles(): BaseCollection
    {
        return $this->categories->toBase()->keyBy('id')->map(fn ($category) => new Title($category));
    }

    /**
     * Teams with their record, points and goal difference, ordered as in a football table. Those that
     * play several of its championships appear once for each.
     */
    public function standings(?BaseCollection $titles = null): Collection
    {
        return new Collection(($titles ?? $this->titles())->flatMap->table->sort(Title::compare(...))->values());
    }
}
