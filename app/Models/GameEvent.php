<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Something that a player did during a match, and when. The team is the one they played for that day.
 */
class GameEvent extends Model
{
    public const OWN_GOAL = 'own_goal';

    public const TYPES = [
        'goal' => 'Goal',
        self::OWN_GOAL => 'Own goal',
        'foul' => 'Foul',
        'yellow_card' => 'Yellow card',
        'red_card' => 'Red card',
    ];

    /** What each event adds to the player and to their team. An own goal adds a goal to the rival instead */
    public const STATS = [
        'goal' => 'goals',
        'foul' => 'fouls_commited',
        'yellow_card' => 'yellow_cards',
        'red_card' => 'red_cards',
    ];

    protected $fillable = ['team_id', 'player_id', 'type', 'happened_at'];

    protected $casts = ['happened_at' => 'datetime'];

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }

    public function label(): string
    {
        return __(self::TYPES[$this->type]);
    }
}
