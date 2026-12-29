<?php

namespace App\Models;

use App\Models\Concerns\Searchable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Player extends Model
{
    use HasFactory, Searchable;

    public const SEARCHABLE = ['name', 'last_name'];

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

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function stats(): HasMany
    {
        return $this->hasMany(PlayerStat::class);
    }

    protected function fullName(): Attribute
    {
        return Attribute::get(fn () => "$this->name $this->last_name");
    }

    protected function positionName(): Attribute
    {
        return Attribute::get(fn () => str_replace('_', ' ', $this->position));
    }
}
