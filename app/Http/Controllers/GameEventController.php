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

        // "who" is the team and the player, "3-15", or only the team, "3-", for its coaching staff or
        // when it has no players yet
        $minute = 'integer|between:1,' . Game::MAX_HOURS * 60;
        $data = $request->validateWithBag('event', [
            'type' => ['required', Rule::in(array_keys(GameEvent::TYPES))],
            'who' => ['required', 'string', 'regex:/^\d{1,18}-\d{0,18}$/'],
            // During the match the time is the real one, unless somebody forgot to write it down
            'minute' => $game->isLive() ? 'exclude' : "required|$minute",
            'past_minute' => $game->isLive() ? "nullable|$minute" : 'exclude',
        ], [
            'type.required' => __('Choose what happened.'),
            'who.required' => __('Choose who it was.'),
            'minute.required' => __('Say in which minute it happened: the match isn\'t in progress.'),
        ], ['past_minute' => __('minute')]);
        [$teamId, $playerId] = array_map(intval(...), explode('-', $data['who']));
        $minute = (int) ($data['minute'] ?? $data['past_minute'] ?? 0);
        $event = new GameEvent([
            'type' => $data['type'],
            'team_id' => $teamId,
            'player_id' => $playerId ?: null,
        ]);

        $red = null;
        $game->changeEvents(function () use ($game, $event, $minute, &$red) {
            // Somebody may have just moved the clock
            $event->happened_at = $minute ? $this->time($game, $minute, $event->type) : now()->startOfSecond();
            $this->check($this->whoProblem($game, $event) ?? $this->minuteProblem($game, $minute) ?? $this->problem($game, $event));
            $game->events()->save($event);
            $red = $this->sendOff($game, $event);
        });

        return $this->back($game, __(':event added.', ['event' => $event->label()]) . $this->sentOffText($red));
    }

    /** Annuls an event, which stays in the log but doesn't count, or makes it count again */
    public function update(Request $request, Game $game, GameEvent $event)
    {
        Gate::authorize('save-result', $game);
        $data = $request->validateWithBag('event', [
            'annulled' => 'required|boolean',
            'reason' => ['exclude_unless:annulled,1', 'required', Rule::in(array_keys($event->annulments()))],
        ], ['reason.*' => __('Choose the reason.')]);
        $annul = (bool) $data['annulled'];

        $red = null;
        $game->changeEvents(function () use ($game, $event, $annul, $data, &$red) {
            $event->refresh();
            // Somebody else has just done the same
            if ($event->isAnnulled() === $annul) {
                return;
            }
            if ($annul) {
                $event->annul($data['reason']);
                $this->redWithoutYellows($game, $event)?->annul($data['reason']);
            } else {
                $this->check($this->yellowsProblem($game, $event) ?? $this->problem($game, $event));
                $event->restore();
                $red = $this->sendOff($game, $event);
            }
        });

        return $this->back($game, $annul
            ? __(':event annulled. It doesn\'t count any more.', ['event' => $event->label()])
            : __(':event counts again.', ['event' => $event->label()]) . $this->sentOffText($red));
    }

    public function destroy(Game $game, GameEvent $event)
    {
        Gate::authorize('save-result', $game);
        $game->changeEvents(function () use ($game, $event) {
            $event->delete();
            $this->redWithoutYellows($game, $event)?->delete();
        });

        return $this->back($game, __(':event deleted.', ['event' => $event->label()]));
    }

    /** The second yellow card is also a red one. Returns it, unless the player had been sent off already */
    private function sendOff(Game $game, GameEvent $event): ?GameEvent
    {
        if ($event->type !== 'yellow_card' || ! $event->player_id) {
            return null;
        }
        $own = $game->events()->where('player_id', $event->player_id)->get();
        $yellows = $own->where('type', 'yellow_card')->whereNull('annulled_at');
        $reds = $own->where('type', 'red_card');
        if ($yellows->count() < 2 || $reds->whereNull('annulled_at')->isNotEmpty()) {
            return null;
        }

        $last = $yellows->last();
        // The one that was annulled along with this same card comes back with it
        $red = $event->wasRecentlyCreated ? null : $reds->firstWhere('second_yellow', true);
        $red ??= new GameEvent(['type' => 'red_card', 'team_id' => $event->team_id, 'player_id' => $event->player_id, 'second_yellow' => true]);
        $red->happened_at = $this->time($game, $game->minuteOf($last), 'red_card')->max($last->happened_at);
        $this->check($this->problem($game, $red));
        $red->annulled_at = $red->annulled_reason = null;
        $game->events()->save($red);

        return $red;
    }

    /** The red card that came from two yellow ones, if they aren't two any more */
    private function redWithoutYellows(Game $game, GameEvent $event): ?GameEvent
    {
        if ($event->type !== 'yellow_card' || ! $event->player_id) {
            return null;
        }
        $counted = $game->events()->counted()->where('player_id', $event->player_id)->get();

        return $counted->where('type', 'yellow_card')->count() < 2 ? $counted->firstWhere('second_yellow', true) : null;
    }

    private function sentOffText(?GameEvent $red): string
    {
        return $red ? ' ' . __('It\'s the second one for :player, so the red card has been added too.', ['player' => $red->player->full_name]) : '';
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

    /** @param array<string, string>|null $problem */
    private function check(?array $problem): void
    {
        if ($problem) {
            throw ValidationException::withMessages($problem)->errorBag('event');
        }
    }

    /** @return array<string, string>|null */
    private function whoProblem(Game $game, GameEvent $event): ?array
    {
        if (! in_array($event->team_id, [$game->team1_id, $game->team2_id], true)
            || ($event->player_id && ($game->teamsOfPlayers([$event->player_id])[$event->player_id] ?? null) !== $event->team_id)) {
            return ['who' => __('Choose a player of one of the two teams.')];
        }
        if ($event->type === GameEvent::STAFF_RED_CARD) {
            return $event->player_id ? ['who' => __('Choose the coaching staff of the team, at the end of its players.')] : null;
        }

        return ! $event->player_id && Player::where('team_id', $event->team_id)->exists() ? ['who' => __('Choose the player who did it.')] : null;
    }

    /** A red card that came from two yellow ones can't count without them */
    private function yellowsProblem(Game $game, GameEvent $event): ?array
    {
        return $event->second_yellow && $game->events()->counted()->where(['player_id' => $event->player_id, 'type' => 'yellow_card'])->count() < 2
            ? ['type' => __('This red card came from two yellow ones. Make the yellow card count again instead.')]
            : null;
    }

    /** While the clock is stopped, real time goes on but the minutes don't */
    private function minuteProblem(Game $game, int $minute): ?array
    {
        $played = intdiv($game->playedSeconds(), 60) + 1;

        return $game->started_at && ! $game->isPlayed() && $minute > $played
            ? ['minute' => __('The match has only reached minute :minute.', ['minute' => $played])]
            : null;
    }

    /** @return array<string, string>|null */
    private function problem(Game $game, GameEvent $event): ?array
    {
        $time = $event->happened_at;
        if (! $game->started_at && ! $game->hasStarted()) {
            return ['minute' => __('Start the match before adding what happens in it.')];
        }
        if ($time->isFuture()) {
            return ['minute' => __('It can\'t have happened in the future.')];
        }
        if ($game->finishedAt()?->lt($time)) {
            return ['minute' => __('The match finished in minute :minute.', ['minute' => intdiv($game->playedSeconds(), 60) + 1])];
        }

        if ($event->player_id) {
            $own = $game->events()->counted()->where('player_id', $event->player_id)->get();
            $limit = ['yellow_card' => 2, 'red_card' => 1][$event->type] ?? 99;
            if ($own->where('type', $event->type)->count() >= $limit) {
                return ['type' => __(':player can\'t have more than :count of these in a match.', ['player' => $event->player->full_name, 'count' => $limit])];
            }

            $sentOff = $own->firstWhere('type', 'red_card')?->happened_at;
            if ($sentOff && $time->gt($sentOff)) {
                return ['who' => __(':player had already been sent off by then.', ['player' => $event->player->full_name])];
            }
            if ($event->type === 'red_card' && $own->contains(fn ($other) => $other->happened_at->gt($time))) {
                return ['minute' => __(':player has later events in this match, so they can\'t have been sent off by then.', ['player' => $event->player->full_name])];
            }
        }

        return null;
    }
}
