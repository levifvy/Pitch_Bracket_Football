@php
$log = $errors->getBag('event');
$live = $game->isLive();
$canAdd = $editable && ($game->started_at || $game->hasStarted());
// Before pressing Start, writing things down is only for matches that were played without the clock
$late = $canAdd && ! $game->started_at && ! $game->isPlayed();
$empty = $canAdd ? collect([$game->team1, $game->team2])->filter(fn ($team) => $squads[$team->id]->isEmpty()) : collect();

// The kick-off and the pauses go between the events, in order
$moments = $game->events->map(fn ($event) => [$event->happened_at, $event]);
if ($game->started_at) {
    // First, because something may happen in that same second
    $moments->prepend([$game->started_at, __('Kick-off')]);
    $finished = $game->finishedAt();
    foreach ($game->pauses() as [$from, $to, $reason]) {
        $moments->push([$from, $reason ? __('Match suspended (:reason)', ['reason' => __(App\Models\Game::SUSPENSIONS[$reason])]) : __('Clock paused')]);
        // It may have finished without going on
        if ($to && ! $finished?->equalTo($to)) {
            $moments->push([$to, __('Play resumed')]);
        }
    }
    if ($finished) {
        $moments->push([$finished, __('Full time')]);
    }
}
$moments = $moments->sortBy(fn ($moment) => $moment[0]->getTimestamp())->values();
@endphp

<section id="match-log" class="card mt-6 scroll-mt-24 p-5 sm:p-6" aria-labelledby="match-log-title">
    <h2 id="match-log-title" class="display text-2xl text-heading">{{ __('Match log') }}</h2>

    @if ($message = session('event'))
        <p class="mt-3 rounded-lg bg-success-tint px-4 py-3 text-sm text-success" role="status">{{ $message }}</p>
    @endif
    @if ($log->any())
        <ul class="mt-3 rounded-lg border border-danger/40 bg-danger-tint px-4 py-3 text-sm text-danger" role="alert">
            @foreach ($log->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    @endif

    @if ($late)
        <details class="mt-3" @if ($log->any() || $game->events->isNotEmpty()) open @endif>
            <summary class="link cursor-pointer text-sm">{{ __('Already played without the clock? Write it down here') }}</summary>
    @endif
    @if ($canAdd)
        <form method="POST" action="{{ route('games.events.store', $game) }}" class="mt-4" data-leaves-result>
            @csrf
            <fieldset>
                <legend class="label">{{ __('What happened?') }}</legend>
                @foreach ([array_diff_key(App\Models\GameEvent::TYPES, App\Models\GameEvent::LESS_COMMON), App\Models\GameEvent::LESS_COMMON] as $types)
                    @if (! $loop->first)<p class="py-2 text-sm text-gray-600">{{ __('Less common') }}</p>@endif
                    <div class="flex flex-wrap gap-2">
                        @foreach ($types as $type => $label)
                            <label class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-lg border border-gray-300 px-3 text-sm font-medium text-gray-700 hover:bg-tint has-checked:border-accent has-checked:bg-tint has-checked:text-accent has-focus-visible:outline-2 has-focus-visible:outline-brand-500">
                                <input type="radio" name="type" value="{{ $type }}" class="sr-only" required @checked(old('type', 'goal') === $type)>
                                <x-event-icon :type="$type" />{{ __($label) }}
                            </label>
                        @endforeach
                    </div>
                @endforeach
            </fieldset>
            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_auto]">
                <div>
                    <label for="event-who" class="label">{{ __('Who') }}</label>
                    <select id="event-who" name="who" class="input" required>
                        <option value="">{{ __('Choose a player') }}</option>
                        @foreach ([$game->team1, $game->team2] as $team)
                            <optgroup label="{{ $team->name }}">
                                @forelse ($squads[$team->id] as $player)
                                    <option value="{{ $team->id }}-{{ $player->id }}" @selected(old('who') === "$team->id-$player->id")>{{ $player->full_name }}</option>
                                @empty
                                    <option value="{{ $team->id }}-" @selected(old('who') === "$team->id-")>{{ $team->name }} ({{ __('no players yet') }})</option>
                                @endforelse
                                @if ($squads[$team->id]->isNotEmpty())
                                    <option value="{{ $team->id }}-" @selected(old('who') === "$team->id-")>{{ __('Coaching staff of :team', ['team' => $team->name]) }}</option>
                                @endif
                            </optgroup>
                        @endforeach
                    </select>
                </div>
                @if ($live)
                    <div data-live="minute">
                        <p class="label">{{ __('Time') }}</p>
                        <p class="flex min-h-11 items-center gap-2 text-gray-700 tabular-nums" x-data="matchClock({{ $game->playedSeconds() }}, @js(! $game->isPaused()))"><span class="display text-2xl text-heading" x-text="`${minute}'`"></span><span class="text-sm">{{ __('The exact time is saved for you.') }}</span></p>
                    </div>
                @else
                    <div>
                        <label for="event-minute" class="label">{{ __('Minute') }}</label>
                        <input type="number" id="event-minute" name="minute" min="1" max="{{ App\Models\Game::MAX_HOURS * 60 }}" inputmode="numeric" class="input" required value="{{ old('minute') }}">
                    </div>
                @endif
                <button type="submit" class="btn btn-primary min-h-11 px-8 max-lg:w-full sm:max-lg:col-span-2 lg:mt-6.5 lg:self-start">{{ __('Save') }}</button>
            </div>
            @if ($live)
                <details class="mt-3" @if (old('past_minute')) open @endif>
                    <summary class="link cursor-pointer text-sm">{{ __('Did it happen earlier? Say the minute') }}</summary>
                    <div class="mt-3 max-w-sm">
                        <label for="event-past-minute" class="label">{{ __('Minute') }}</label>
                        <input type="number" id="event-past-minute" name="past_minute" min="1" max="{{ App\Models\Game::MAX_HOURS * 60 }}" inputmode="numeric" class="input" value="{{ old('past_minute') }}">
                        <p class="mt-1 text-sm text-gray-600">{{ __('Leave it empty if it has just happened.') }}</p>
                    </div>
                </details>
            @endif
            @if ($empty->isNotEmpty())
                <p class="mt-3 text-sm text-gray-600">{{ trans_choice(':teams has no players yet.|:teams have no players yet.', $empty->count(), ['teams' => $empty->pluck('name')->join(' ' . __('and') . ' ')]) }} {!! __(':link to say who it was.', ['link' => '<a href="' . route('players.create') . '" class="link">' . e(__('Add players')) . '</a>']) !!}</p>
            @endif
        </form>
    @endif
    @if ($late)
        </details>
    @endif
    @if ($editable && ! $canAdd)
        <p class="mt-2 text-gray-600">{{ __('Start the match to write down who scores, commits a foul or gets a card, and when.') }}</p>
    @endif

    <div data-live="log">
    @if ($moments->isNotEmpty())
        <ol @class(['divide-y divide-gray-100', 'mt-6 border-t border-gray-100' => $canAdd, 'mt-3' => ! $canAdd])>
            @foreach ($moments as [$time, $event])
                <li class="flex items-center gap-3 py-3">
                    @if (is_string($event))
                        <span class="w-10 shrink-0"></span>
                        <span class="min-w-0 flex-1 text-sm text-gray-600">{{ $event }}, <time datetime="{{ $time->toIso8601String() }}">{{ $time->translatedFormat(__('j M Y, H:i:s')) }}</time></span>
                    @else
                        <span class="display w-10 shrink-0 text-right text-lg text-heading tabular-nums">{{ $game->minuteOf($event) }}'</span>
                        <x-event-icon :type="$event->type" @class(['opacity-60 grayscale' => $event->isAnnulled()]) />
                        <div class="min-w-0 flex-1">
                            @php($who = $event->type === App\Models\GameEvent::STAFF_RED_CARD ? __('coaching staff') : ($event->player?->full_name ?? __('unknown player')))
                            <span class="block font-medium">@if ($event->isAnnulled())<s class="text-gray-500">@endif{{ $event->label() }}, @if ($event->player)<a href="{{ route('players.show', $event->player) }}" class="link">{{ $who }}</a>@else{{ $who }}@endif @if ($event->isAnnulled())</s> <span class="badge">{{ __('Annulled: :reason', ['reason' => __(App\Models\GameEvent::ANNULMENTS[$event->annulled_reason])]) }}</span>@endif</span>
                            <span class="block text-sm text-gray-600">{{ $event->team->name }}, <time datetime="{{ $time->toIso8601String() }}">{{ $time->translatedFormat(__('j M Y, H:i:s')) }}</time></span>
                            @if ($editable && $event->isAnnulled())
                                <form method="POST" action="{{ route('games.events.update', [$game, $event]) }}" data-leaves-result>
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="annulled" value="0">
                                    <button type="submit" class="link py-2 text-sm">{{ __('Make it count again') }}</button>
                                </form>
                            @elseif ($editable)
                                <details>
                                    <summary class="link cursor-pointer py-2 text-sm">{{ __('Annul') }}</summary>
                                    <form method="POST" action="{{ route('games.events.update', [$game, $event]) }}" class="flex flex-wrap items-end gap-3 pb-2" data-leaves-result>
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="annulled" value="1">
                                        <div>
                                            <label for="annul-{{ $event->id }}" class="label">{{ __('Reason') }}</label>
                                            <select id="annul-{{ $event->id }}" name="reason" class="input" required>
                                                @foreach ($event->annulments() as $value => $name)<option value="{{ $value }}">{{ __($name) }}</option>@endforeach
                                            </select>
                                        </div>
                                        <button type="submit" class="btn btn-secondary">{{ __('Annul') }}</button>
                                    </form>
                                </details>
                            @endif
                        </div>
                        @if ($editable)
                            <x-delete-button :action="route('games.events.destroy', [$game, $event])" :message="__($game->isPlayed() ? ':event of :player will be deleted from the log, and the result will be updated.' : ':event of :player will be deleted from the log.', ['event' => $event->label(), 'player' => $who])" icon />
                        @endif
                    @endif
                </li>
            @endforeach
        </ol>
    @elseif (! $editable || $canAdd)
        <p class="mt-4 text-gray-600">{{ __('Nothing has been written down yet.') }}</p>
    @endif
    </div>
</section>
