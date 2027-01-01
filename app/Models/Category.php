<?php

namespace App\Models;

use App\Models\Concerns\HasOwner;
use App\Models\Concerns\Searchable;
use App\Support\TournamentBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * A league. Whoever creates it organises its games and results.
 */
class Category extends Model
{
    use HasFactory, HasOwner, Searchable;

    public const SEARCHABLE = ['name'];

    protected $fillable = ['name'];

    protected $casts = ['lots_teams' => 'array', 'lots_at' => 'datetime'];

    protected static function booted(): void
    {
        static::deleting(function (Category $category) {
            self::rehomeTeams([$category->id]);
            $category->teams()->get()->each->delete();
        });
    }

    /** Where the user can create games: the categories they organise and those without an organiser */
    public function scopeOpenTo(Builder $query, User $user): void
    {
        $query->when(! $user->is_admin, fn ($query) => $query->where(fn ($query) => $query->where('user_id', $user->id)->orWhereNull('user_id')));
    }

    public function scopeOutsideEvents(Builder $query): void
    {
        $query->whereNull('categories.tournament_id');
    }

    /** Championships that the user organises and that have room for another team */
    public function scopeOpenToTeams(Builder $query, User $user): void
    {
        $query->whereNotNull('tournament_id')->managedBy($user)->has('entrants', '<', TournamentBuilder::MAX_TEAMS);
    }

    /** Who drew lots for the title */
    public function lotsDrawer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lots_by');
    }

    /** The event that this championship belongs to, if any */
    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class);
    }

    /** Championships have the name of their event in front, so that they can be told apart anywhere else */
    public function shortName(): string
    {
        return $this->tournament ? Str::after($this->name, $this->tournament->name . ': ') : $this->name;
    }

    /** The teams whose own category is this one */
    public function teams(): HasMany
    {
        return $this->hasMany(Team::class);
    }

    /** The teams that play this championship. They may belong to another category */
    public function entrants(): BelongsToMany
    {
        return $this->belongsToMany(Team::class);
    }

    /**
     * Its teams with their record and their totals in it, best score first. In a championship they are
     * copies to be shown, never saved: their category and their totals are those of the championship.
     */
    public function table(): Collection
    {
        if (! $this->tournament_id) {
            return $this->teams()->withRecord()->ranked()->get()->each->setRelation('category', $this);
        }

        $totals = $this->results()->withoutTiebreaks()->totals()->toBase()->get()->keyBy('team_id');

        return $this->entrants()->withRecord([$this->id])->withCount('championships')->get()->each(function (Team $team) use ($totals) {
            foreach (Team::TOTALS as $column) {
                $team->$column = (int) ($totals->get($team->id)?->$column);
            }
            // It was created for this championship and plays no other
            $team->only_here = $team->category_id === $this->id && $team->championships_count === 1;
            $team->category_id = $this->id;
            $team->setRelation('category', $this);
        })->sortBy([['score', 'desc'], ['goals', 'desc'], ['name', 'asc']])->values();
    }

    /**
     * Before these championships are deleted: the teams that were created for them, but have entered
     * others too, move to one of those instead of being deleted.
     */
    public static function rehomeTeams(array $leaving): void
    {
        foreach (Team::whereIn('category_id', $leaving)->has('championships')->get() as $team) {
            if ($other = $team->championships()->whereNotIn('categories.id', $leaving)->first()) {
                $team->category_id = $other->id;
                $team->recalculate();
            }
        }
    }

    public function games(): HasMany
    {
        return $this->hasMany(Game::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(Result::class);
    }
}
