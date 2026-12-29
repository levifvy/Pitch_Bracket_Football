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
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Team extends Model
{
    use HasFactory, HasImage, HasOwner, OutsideEvents, Searchable;

    public const SEARCHABLE = ['name'];

    private const TOTALS = ['goals', 'fouls_commited', 'fouls_received', 'red_cards', 'yellow_cards', 'match_results', 'score'];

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

    public function recalculate(): void
    {
        foreach (self::TOTALS as $column) {
            $this->$column = (int) $this->results()->sum($column);
        }
        $this->save();
    }

    /**
     * Adds played, wins, draws, losses and goals_against to each team. Results without the rival's
     * goals, such as the carried over totals, don't say how the match ended: incomplete tells who has any.
     */
    public function scopeWithRecord(Builder $query): void
    {
        $results = fn (?int $outcome = null) => fn ($query) => $query->whereNotNull('goals_against')
            ->when($outcome !== null, fn ($query) => $query->where('match_results', $outcome));

        $query->withCount([
            'results as played' => $results(),
            'results as wins' => $results(1),
            'results as draws' => $results(0),
            'results as losses' => $results(-1),
        ])->withSum('results as goals_against', 'goals_against')
            ->withExists(['results as incomplete' => fn ($query) => $query->whereNull('goals_against')]);
    }

    public function scopeRanked(Builder $query): void
    {
        $query->orderByDesc('score')->orderByDesc('goals')->orderBy('name');
    }
}
