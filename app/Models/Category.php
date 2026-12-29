<?php

namespace App\Models;

use App\Models\Concerns\HasOwner;
use App\Models\Concerns\Searchable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
