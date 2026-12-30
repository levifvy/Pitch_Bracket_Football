<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\GameEvent;
use App\Models\Player;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class GameEventController extends Controller
{
    public function store(Request $request, Game $game)
    {
        Gate::authorize('save-result', $game);

        // "who" is the team and the player, "3-15", or only the team, "3-", when it has no players yet
        $data = $request->validateWithBag('event', [
            'type' => ['required', Rule::in(array_keys(GameEvent::TYPES))],
            'who' => ['required', 'string', 'regex:/^\d{1,18}-\d{0,18}$/'],
            // During the match the time is always the real one
            'minute' => $game->isLive() ? 'exclude' : 'required|integer|between:1,' . Game::MAX_HOURS * 60,
        ], [
            'type.required' => 'Choose what happened.',
            'who.required' => 'Choose who it was.',
            'minute.required' => 'Say in which minute it happened: the match isn\'t in progress.',
        ]);
        [$teamId, $playerId] = array_map(intval(...), explode('-', $data['who']));
        $event = new GameEvent([
            'type' => $data['type'],
            'team_id' => $teamId,
            'player_id' => $playerId ?: null,
            'happened_at' => isset($data['minute']) ? $this->time($game, (int) $data['minute'], $data['type']) : now()->startOfSecond(),
        ]);

        $game->changeEvents(function () use ($game, $event) {
            if ($problem = $this->problem($game, $event)) {
                throw ValidationException::withMessages($problem)->errorBag('event');
            }
            $game->events()->save($event);
        });

        $message = $event->label() . ' added.';
        if ($event->type === 'yellow_card' && $event->player_id && $game->events()->where(['type' => 'yellow_card', 'player_id' => $event->player_id])->count() === 2) {
            $message .= ' It\'s the second one for ' . $event->player->full_name . ', so add the red card too.';
        }

        return $this->back($game, $message);
    }

    public function destroy(Game $game, GameEvent $event)
    {
        Gate::authorize('save-result', $game);
        $game->changeEvents(fn () => $event->delete());

        return $this->back($game, $event->label() . ' deleted.');
    }

    /** Whoever is sent off can do nothing else, so a red card goes at the end of its minute */
    private function time(Game $game, int $minute, string $type): Carbon
    {
        $time = $game->timeOfMinute($minute);
        if ($type !== 'red_card') {
            return $time;
        }
        $end = $time->copy()->addSeconds(59);

        return $game->finishedAt()?->gt($time) ? $end->min($game->finishedAt()) : $end->min(now()->startOfSecond());
    }

    private function back(Game $game, string $message)
    {
        return redirect()->to(route('games.show', $game) . '#match-log')->with('event', $message);
    }

    /** @return array<string, string>|null */
    private function problem(Game $game, GameEvent $event): ?array
    {
        if (! in_array($event->team_id, [$game->team1_id, $game->team2_id], true)
            || ($event->player_id && ($game->teamsOfPlayers([$event->player_id])[$event->player_id] ?? null) !== $event->team_id)) {
            return ['who' => 'Choose a player of one of the two teams.'];
        }

        if (! $event->player_id && Player::where('team_id', $event->team_id)->exists()) {
            return ['who' => 'Choose the player who did it.'];
        }

        $time = $event->happened_at;
        if (! $game->started_at && ! $game->hasStarted()) {
            return ['minute' => 'Start the match before adding what happens in it.'];
        }
        if ($time->isFuture()) {
            return ['minute' => 'It can\'t have happened in the future.'];
        }
        if ($game->finishedAt()?->lt($time)) {
            return ['minute' => 'The match finished in minute ' . (intdiv($game->playedSeconds(), 60) + 1) . '.'];
        }

        if ($event->player_id) {
            $own = $game->events()->where('player_id', $event->player_id)->get();
            $limit = ['yellow_card' => 2, 'red_card' => 1][$event->type] ?? 99;
            if ($own->where('type', $event->type)->count() >= $limit) {
                return ['type' => $event->player->full_name . ' can\'t have more than ' . $limit . ' of these in a match.'];
            }

            $sentOff = $own->firstWhere('type', 'red_card')?->happened_at;
            if ($sentOff && $time->gt($sentOff)) {
                return ['who' => $event->player->full_name . ' had already been sent off by then.'];
            }
            if ($event->type === 'red_card' && $own->contains(fn ($other) => $other->happened_at->gt($time))) {
                return ['minute' => $event->player->full_name . ' has later events in this match, so they can\'t have been sent off by then.'];
            }
        }

        return null;
    }
}
