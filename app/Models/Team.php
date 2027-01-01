<?php

namespace App\Models;

use App\Models\Concerns\HasImage;
use App\Models\Concerns\HasOwner;
use App\Models\Concerns\OutsideEvents;
use App\Models\Concerns\Searchable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class Team extends Model
{
    use HasFactory, HasImage, HasOwner, OutsideEvents, Searchable;

    public const SEARCHABLE = ['name'];

    public const TOTALS = ['goals', 'fouls_commited', 'fouls_received', 'red_cards', 'yellow_cards', 'match_results', 'score'];

    protected $fillable = ['name', 'slug', 'category_id', 'description'];

    protected static function booted(): void
    {
        static::creating(function (Team $team) {
            $team->slug ??= self::uniqueSlug($team->name);
        });

        // Deleted one by one so that the rivals' totals are recalculated
        static::deleting(function (Team $team) {
            $team->games()->get()->each->delete();
            // The database deletes the players, but not their photos
            $team->players()->whereNotNull('image')->get()->each->delete();
        });
    }

    public static function uniqueSlug(string $name): string
    {
        $base = $slug = Str::slug($name) ?: 'team';

        // "create" would be hidden behind the teams/create page
        for ($i = 2; $slug === 'create' || self::where('slug', $slug)->exists(); $i++) {
            $slug = "$base-$i";
        }

        return $slug;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** Teams invented for an event have no description of their own, so it's written in the visitor's language */
    public function about(): ?string
    {
        $event = $this->category?->tournament;

        return $this->description ?: ($event ? __('Fictional team of :event.', ['event' => $event->name]) : null);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function players(): HasMany
    {
        return $this->hasMany(Player::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(Result::class);
    }

    /**
     * Games played at home or away. It's a query, not a relation: a team is in either of two columns.
     */
    public function games(): Builder
    {
        return Game::where(fn ($query) => $query->where('team1_id', $this->id)->orWhere('team2_id', $this->id));
    }

    /** The championships it has entered, besides its own category */
    public function championships(): BelongsToMany
    {
        return $this->belongsToMany(Category::class)->orderByDesc('categories.id');
    }

    /** Where it can play: its own category and its championships */
    public function scopeInCategories(Builder $query, array $ids): void
    {
        $query->where(fn ($query) => $query->whereIn('teams.category_id', $ids)
            ->orWhereHas('championships', fn ($query) => $query->whereIn('categories.id', $ids)));
    }

    /** The same as scopeInCategories, as text for the forms */
    public function categoryIds(): array
    {
        return collect([$this->category_id, ...$this->championships->modelKeys()])->unique()->map(strval(...))->values()->all();
    }

    /** Every team, for the team picker: first those of the league and then those of the events */
    public static function options(): Collection
    {
        return self::with('category')->orderBy('name')->get(['id', 'name', 'category_id'])
            ->sortBy(fn ($team) => $team->category->tournament_id !== null)
            ->map(fn ($team) => ['id' => $team->id, 'name' => $team->name, 'detail' => $team->category->name])->values();
    }

    /** Whether any of these teams has games that somebody else organises */
    public static function playForOthers(array $ids, User $user): bool
    {
        return ! $user->is_admin && Game::where(fn ($query) => $query->whereIn('team1_id', $ids)->orWhereIn('team2_id', $ids))
            ->whereNotIn('category_id', Category::managedBy($user)->select('id'))->exists();
    }

    /** What it does in the championships of an event stays there: only its own category counts */
    public function recalculate(): void
    {
        foreach (self::TOTALS as $column) {
            $this->$column = (int) $this->results()->counted($this->category_id)->sum($column);
        }
        $this->save();
    }

    /**
     * Adds played, wins, draws, losses and goals_against to each team. Results without the rival's
     * goals, such as the carried over totals, don't say how the match ended: incomplete tells who has any.
     * With championships, only what they did in them.
     */
    public function scopeWithRecord(Builder $query, ?array $championships = null): void
    {
        $counted = fn ($query) => $championships !== null ? $query->withoutTiebreaks()->whereIn('results.category_id', $championships) : $query->counted();
        $results = fn (?int $outcome = null) => fn ($query) => $counted($query)->whereNotNull('goals_against')
            ->when($outcome !== null, fn ($query) => $query->where('match_results', $outcome));

        $query->withCount([
            'results as played' => $results(),
            'results as wins' => $results(1),
            'results as draws' => $results(0),
            'results as losses' => $results(-1),
        ])->withSum(['results as goals_against' => $counted], 'goals_against')
            ->withExists(['results as incomplete' => fn ($query) => $counted($query)->whereNull('goals_against')]);
    }

    public function scopeRanked(Builder $query): void
    {
        $query->orderByDesc('score')->orderByDesc('goals')->orderBy('name');
    }
}
