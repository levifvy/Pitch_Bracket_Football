<?php

namespace App\Models;

use App\Models\Concerns\HasOwner;
use App\Models\Concerns\Searchable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * A league. Whoever creates it organises its games and results.
 */
class Category extends Model
{
    use HasFactory, HasOwner, Searchable;

    public const SEARCHABLE = ['name'];

    protected $fillable = ['name'];

    protected static function booted(): void
    {
        static::deleting(fn (Category $category) => $category->teams()->get()->each->delete());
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

    public function teams(): HasMany
    {
        return $this->hasMany(Team::class);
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
