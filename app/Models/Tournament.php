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

    /**
     * Whatever changes its matches or its titles in bulk waits for its turn. Call it in a transaction,
     * before reading anything else. Its teams are locked too if matches will be scheduled.
     */
    public static function lock(int $id, bool $teams = false): void
    {
        self::whereKey($id)->lockForUpdate()->first();
        if ($teams) {
            Team::whereHas('championships', fn ($query) => $query->where('tournament_id', $id))->orderBy('id')->lockForUpdate()->get('id');
        }
    }

    /** The first team of each championship, once it has started */
    public function leaders(): Collection
    {
        return new Collection($this->titles()->map(fn ($title) => $title->table->first())->filter(fn ($team) => $team?->played > 0)->sortBy('category_id')->values());
    }

    /** @return BaseCollection<int, Title> The table and the winner of each championship, by its id */
    public function titles(): BaseCollection
    {
        return $this->categories->toBase()->keyBy('id')->map(fn ($category) => new Title($category));
    }

    /**
     * Teams with their record, points and goal difference, ordered as in a football table. Those that
     * play several of its championships appear once for each. Championships may have more or fewer
     * matches, so between them what counts is the average.
     */
    public function standings(?BaseCollection $titles = null): Collection
    {
        $sorted = [];
        $tables = ($titles ?? $this->titles())->map->table;
        $record = fn ($team) => [$team->average, $team->difference, $team->goals];
        $teams = $tables->flatten(1)->sort(fn ($a, $b) => [...$record($b), $a->red_cards, $a->yellow_cards, $a->name]
            <=> [...$record($a), $b->red_cards, $b->yellow_cards, $b->name])->values();

        // The matches between level teams and their tiebreaks say nothing about other championships. So
        // those of the same one share out the places they have got, in the order of their own table
        foreach ($teams->keys()->groupBy(fn ($i) => json_encode([$teams[$i]->category_id, ...$record($teams[$i])])) as $places) {
            $level = $tables[$teams[$places[0]]->category_id]->filter(fn ($team) => $record($team) === $record($teams[$places[0]]))->values();
            foreach ($places as $n => $place) {
                $sorted[$place] = $level[$n];
            }
        }
        ksort($sorted);

        return new Collection($sorted);
    }
}
