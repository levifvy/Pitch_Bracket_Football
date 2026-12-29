@php
$log = $errors->getBag('event');
$canAdd = $editable && ($game->started_at || $game->hasStarted());

// The kick-off and the pauses go between the events, in order
$moments = $game->events->map(fn ($event) => [$event->happened_at, $event]);
if ($game->started_at) {
    $moments->push([$game->started_at, 'Kick-off']);
    foreach ($game->breaks ?? [] as [$from, $to]) {
        $moments->push([Illuminate\Support\Carbon::createFromTimestamp($from, config('app.timezone')), 'Clock paused']);
        if ($to) {
            $moments->push([Illuminate\Support\Carbon::createFromTimestamp($to, config('app.timezone')), 'Play resumed']);
        }
    }
}
$moments = $moments->sortBy(fn ($moment) => $moment[0]->getTimestamp())->values();
@endphp

<section id="match-log" class="card mt-6 scroll-mt-24 p-5 sm:p-6" aria-labelledby="match-log-title">
    <h2 id="match-log-title" class="display text-2xl text-heading">Match log</h2>

    @if ($message = session('event'))
        <p class="mt-3 rounded-lg bg-success-tint px-4 py-3 text-sm text-success" role="status">{{ $message }}</p>
    @endif
    @if ($log->any())
        <ul class="mt-3 rounded-lg border border-danger/40 bg-danger-tint px-4 py-3 text-sm text-danger" role="alert">
            @foreach ($log->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    @endif

    @if ($canAdd)
        <form method="POST" action="{{ route('games.events.store', $game) }}" class="mt-4" data-leaves-result>
            @csrf
            <fieldset>
                <legend class="label">What happened</legend>
                <div class="flex flex-wrap gap-2">
                    @foreach (App\Models\GameEvent::TYPES as $type => $label)
                        <label class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-lg border border-gray-300 px-3 text-sm font-medium text-gray-700 hover:bg-tint has-checked:border-accent has-checked:bg-tint has-checked:text-accent has-focus-visible:outline-2 has-focus-visible:outline-brand-500">
                            <input type="radio" name="type" value="{{ $type }}" class="sr-only" required @checked(old('type', 'goal') === $type)>
                            <x-event-icon :type="$type" />{{ $label }}
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_auto]">
                <div>
                    <label for="event-who" class="label">Who</label>
                    <select id="event-who" name="who" class="input" required>
                        <option value="">Choose a player</option>
                        @foreach ([$game->team1, $game->team2] as $team)
                            <optgroup label="{{ $team->name }}">
                                @foreach ($squads[$team->id] as $player)
                                    <option value="{{ $team->id }}-{{ $player->id }}" @selected(old('who') === "$team->id-$player->id")>{{ $player->full_name }}</option>
                                @endforeach
                                <option value="{{ $team->id }}-" @selected(old('who') === "$team->id-")>Unknown player of {{ $team->name }}</option>
                            </optgroup>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="event-time" class="label">Date and time</label>
                    <input type="datetime-local" step="1" id="event-time" name="happened_at" class="input" @required(! $game->isLive()) value="{{ old('happened_at', $game->isLive() ? '' : $game->kickOff()->format('Y-m-d\TH:i:s')) }}">
                    <p class="mt-1.5 text-sm text-gray-500">{{ $game->isLive() ? 'Leave it empty to use the current time.' : 'The match kicked off at ' . $game->kickOff()->format('H:i') . '.' }}</p>
                </div>
                <button type="submit" class="btn btn-primary min-h-11 max-lg:w-full sm:max-lg:col-span-2 lg:mt-6.5 lg:self-start">Add to the log</button>
            </div>
        </form>
    @elseif ($editable)
        <p class="mt-2 text-gray-600">Start the match to write down who scores, commits a foul or gets a card, and when.</p>
    @endif

    @if ($moments->isNotEmpty())
        <ol @class(['divide-y divide-gray-100', 'mt-6 border-t border-gray-100' => $canAdd, 'mt-3' => ! $canAdd])>
            @foreach ($moments as [$time, $event])
                <li class="flex items-center gap-3 py-3">
                    @if (is_string($event))
                        <span class="w-10 shrink-0"></span>
                        <span class="min-w-0 flex-1 text-sm text-gray-600">{{ $event }}, <time datetime="{{ $time->toIso8601String() }}">{{ $time->format('j M Y, H:i:s') }}</time></span>
                    @else
                        <span class="display w-10 shrink-0 text-right text-lg text-heading tabular-nums">{{ $game->minuteOf($event) }}'</span>
                        <x-event-icon :type="$event->type" />
                        <span class="min-w-0 flex-1">
                            <span class="block font-medium">{{ $event->label() }}, @if ($event->player)<a href="{{ route('players.show', $event->player) }}" class="link">{{ $event->player->full_name }}</a>@else unknown player @endif</span>
                            <span class="block text-sm text-gray-600">{{ $event->team->name }}, <time datetime="{{ $time->toIso8601String() }}">{{ $time->format('j M Y, H:i:s') }}</time></span>
                        </span>
                        @if ($editable)
                            <x-delete-button :action="route('games.events.destroy', [$game, $event])" message="{{ $event->label() }} of {{ $event->player?->full_name ?? 'an unknown player' }} will be deleted from the log{{ $game->isPlayed() ? ', and the result will be updated' : '' }}." icon />
                        @endif
                    @endif
                </li>
            @endforeach
        </ol>
    @elseif (! $editable || $canAdd)
        <p class="mt-4 text-gray-600">Nothing has been written down yet.</p>
    @endif
</section>
