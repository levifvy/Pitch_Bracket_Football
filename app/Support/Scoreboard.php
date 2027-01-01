<?php

namespace App\Support;

use App\Models\Game;
use App\Models\GameEvent;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * What the screen for the public shows of a match, with its texts in the current language.
 */
class Scoreboard
{
    /** When the category doesn't say how many play */
    public const PLAYERS = 11;

    public function __construct(private Game $game)
    {
        $game->loadMissing(['team1', 'team2', 'category', 'results', 'events.player', 'forfeitTeam']);
    }

    /**
     * The monitor needs no account: whoever has the link can see it, in the language it was made in.
     * It's relative, so that it's still valid behind a proxy or with another domain.
     */
    public static function url(Game $game, string $route = 'games.screen'): string
    {
        return URL::signedRoute($route, [$game, 'lang' => app()->getLocale()], absolute: false);
    }

    public function state(): array
    {
        $game = $this->game;
        $tally = $game->tally()['teams'];
        $size = $game->category->players_per_team ?? self::PLAYERS;
        $running = $game->isLive() && ! $game->isPaused();

        return [
            'running' => $running,
            // Null when nobody used the clock
            'seconds' => $game->started_at ? $game->playedSeconds() : null,
            'kickOff' => $game->started_at || $game->isPlayed() ? null : $game->game_date->format('H:i'),
            'status' => $this->status($running),
            'note' => $this->note(),
            'teams' => array_map(function (int $id) use ($game, $tally, $size) {
                // Until the match finishes, the figures are those of its log
                $result = $game->isPlayed() ? $game->results->firstWhere('team_id', $id) : null;
                $players = max(0, $size - ($result ? (int) $result->red_cards : $tally[$id]['red_cards']));

                return [
                    'goals' => $result ? (int) $result->goals : $tally[$id]['goals'],
                    'players' => $players,
                    'size' => $size,
                    'playersLabel' => trans_choice(':count player|:count players', $players),
                ];
            }, [$game->team1_id, $game->team2_id]),
            'events' => $game->events->map($this->event(...))->values()->all(),
        ];
    }

    private function event(GameEvent $event): array
    {
        return [
            'id' => $event->id,
            'type' => $event->type,
            'team' => $event->team_id === $this->game->team1_id ? 0 : 1,
            'label' => $event->label(),
            'who' => $event->type === GameEvent::STAFF_RED_CARD ? Str::ucfirst(__('coaching staff')) : $event->player?->full_name,
            'minute' => $this->game->minuteOf($event),
            'annulled' => $event->isAnnulled() ? __('Annulled: :reason', ['reason' => __(GameEvent::ANNULMENTS[$event->annulled_reason])]) : null,
        ];
    }

    private function status(bool $running): string
    {
        return match (true) {
            $this->game->isPlayed() => __('Full time'),
            $this->game->isSuspended() => __('Suspended'),
            $running => __('In play'),
            $this->game->isLive() => __('Paused'),
            $this->game->started_at !== null => __('Not finished'),
            default => __('Not started'),
        };
    }

    /** What the figures alone don't explain */
    private function note(): ?string
    {
        $game = $this->game;
        $reason = fn (string $reason) => __('Reason: :reason.', ['reason' => __($reason)]);

        return match (true) {
            $game->hasPenalties() => __('Penalties: :score. :team wins.', ['score' => "{$game->penalties1}–{$game->penalties2}", 'team' => $game->winnerId() === $game->team1_id ? $game->team1->name : $game->team2->name]),
            $game->forfeit_team_id !== null => __('Match awarded: :team loses.', ['team' => $game->forfeitTeam->name]) . ' ' . $reason(Game::FORFEITS[$game->forfeit_reason]),
            $game->isSuspended() => $reason(Game::SUSPENSIONS[$game->pauses()[count($game->pauses()) - 1][2]]),
            ! $game->started_at && ! $game->isPlayed() => $game->game_date->translatedFormat(__('D j M Y, H:i')),
            default => null,
        };
    }
}
