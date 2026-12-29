<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * What one player did in one match. It keeps the team they played for, even if they change team later.
 */
class PlayerStat extends Model
{
    public const STATS = ['goals', 'fouls_commited', 'yellow_cards', 'red_cards'];

    protected $fillable = ['game_id', 'player_id', 'team_id', ...self::STATS];

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }
}
