<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\GameEvent;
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

        // "who" is the team and the player, "3-15", or only the team, "3-", when the player is unknown
        $data = $request->validateWithBag('event', [
            'type' => ['required', Rule::in(array_keys(GameEvent::TYPES))],
            'who' => ['required', 'string', 'regex:/^\d{1,18}-\d{0,18}$/'],
            'happened_at' => [$game->isLive() ? 'nullable' : 'required', 'date'],
        ], [
            'type.required' => 'Choose what happened.',
            'who.required' => 'Choose who it was.',
            'happened_at.required' => 'Say when it happened: the match isn\'t in progress.',
        ]);
        [$teamId, $playerId] = array_map(intval(...), explode('-', $data['who']));
        $event = new GameEvent([
            'type' => $data['type'],
            'team_id' => $teamId,
            'player_id' => $playerId ?: null,
            'happened_at' => isset($data['happened_at']) ? Carbon::parse($data['happened_at']) : now()->startOfSecond(),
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

        $time = $event->happened_at;
        if (! $game->started_at && ! $game->hasStarted()) {
            return ['happened_at' => 'Start the match before adding what happens in it.'];
        }
        if ($time->isFuture()) {
            return ['happened_at' => 'It can\'t have happened in the future.'];
        }
        if ($time->lt($game->kickOff()) || $time->gt($game->kickOff()->addHours(Game::MAX_HOURS))) {
            return ['happened_at' => 'The match kicked off on ' . $game->kickOff()->format('j M Y, H:i:s') . '. Choose a time within the ' . Game::MAX_HOURS . ' hours after that.'];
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
                return ['happened_at' => $event->player->full_name . ' has later events in this match, so they can\'t have been sent off by then.'];
            }
        }

        return null;
    }
}
