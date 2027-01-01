<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Something that a player did during a match, and when. The team is the one they played for that day.
 */
class GameEvent extends Model
{
    public const OWN_GOAL = 'own_goal';

    /** Of somebody who isn't a player, so it has none and adds nothing to the figures */
    public const STAFF_RED_CARD = 'staff_red_card';

    public const TYPES = [
        'goal' => 'Goal',
        'foul' => 'Foul',
        'yellow_card' => 'Yellow card',
        'red_card' => 'Red card',
        ...self::LESS_COMMON,
    ];

    public const LESS_COMMON = [
        self::OWN_GOAL => 'Own goal',
        'penalty_goal' => 'Penalty scored',
        'penalty_missed' => 'Penalty missed',
        'injury' => 'Injury',
        self::STAFF_RED_CARD => 'Coach sent off',
    ];

    /** Why the referee may annul something. The first ones are only for goals */
    public const ANNULMENTS = [
        ...self::GOAL_ANNULMENTS,
        'review' => 'Video review',
        'mistake' => 'Mistaken identity',
        'referee' => 'Decision of the referee',
    ];

    public const GOAL_ANNULMENTS = [
        'offside' => 'Offside',
        'handball' => 'Handball',
        'earlier_foul' => 'Earlier foul',
    ];

    /** What each event adds to the player and to their team. An own goal adds a goal to the rival instead, and the types that aren't here add nothing */
    public const STATS = [
        'goal' => 'goals',
        'penalty_goal' => 'goals',
        'foul' => 'fouls_commited',
        'yellow_card' => 'yellow_cards',
        'red_card' => 'red_cards',
    ];

    protected $fillable = ['team_id', 'player_id', 'type', 'happened_at', 'second_yellow'];

    protected $casts = ['happened_at' => 'datetime', 'annulled_at' => 'datetime', 'second_yellow' => 'boolean'];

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

    /** Everything but what has been annulled */
    public function scopeCounted(Builder $query): void
    {
        $query->whereNull('annulled_at');
    }

    public function isAnnulled(): bool
    {
        return $this->annulled_at !== null;
    }

    public function annul(string $reason): void
    {
        $this->forceFill(['annulled_at' => now(), 'annulled_reason' => $reason])->save();
    }

    public function restore(): void
    {
        $this->forceFill(['annulled_at' => null, 'annulled_reason' => null])->save();
    }

    /** The reasons that make sense for it */
    public function annulments(): array
    {
        return in_array($this->type, ['goal', 'penalty_goal', self::OWN_GOAL], true) ? self::ANNULMENTS : array_diff_key(self::ANNULMENTS, self::GOAL_ANNULMENTS);
    }

    public function label(): string
    {
        return __(self::TYPES[$this->type]);
    }
}
