{{-- For a monitor that the public sees from afar: always dark, and everything grows with the screen --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <title>{{ __(':team1 vs :team2', ['team1' => $game->team1->name, 'team2' => $game->team2->name]) }} · {{ config('app.name') }}</title>
    <meta name="robots" content="noindex">
    @include('layouts.partials.head')
</head>
<body class="bg-brand-950 font-sans text-white antialiased">
    <main class="board" x-data="scoreboard(@js($state), @js(App\Support\Scoreboard::url($game, 'games.screen.data')))" :class="idle && 'cursor-none'" @mousemove.window="wake()">
        <h1 class="sr-only">{{ __('Scoreboard') }}</h1>

        <div class="board-clock">
            <p class="display board-time" x-show="clock" x-text="clock" role="timer" aria-label="{{ __('Time played') }}"></p>
            <p class="board-status"><span class="board-light" :class="state.running ? 'bg-pitch-400' : 'bg-yellow-400'" aria-hidden="true"></span><span x-text="state.status"></span></p>
        </div>

        <div class="board-match">
            @foreach ([$game->team1, $game->team2] as $i => $team)
                <section @class(['board-team', $i ? 'col-start-3' : 'col-start-1']) aria-label="{{ $team->name }}">
                    <x-crest :team="$team" size="board-crest" />
                    <h2 @class(['display board-name', 'board-name-long' => Str::length($team->name) > 14])>{{ $team->name }}</h2>
                    <div>
                        <p class="board-dots" aria-hidden="true">
                            <template x-for="n in state.teams[{{ $i }}].size" :key="n">
                                <span :class="n <= state.teams[{{ $i }}].players ? 'bg-white' : 'board-dot-out'"></span>
                            </template>
                        </p>
                        <p class="board-players" :class="state.teams[{{ $i }}].players < state.teams[{{ $i }}].size && 'board-players-short'" x-text="state.teams[{{ $i }}].playersLabel"></p>
                    </div>
                </section>
            @endforeach
            <p class="display board-score">
                <span x-text="state.teams[0].goals"></span><span class="board-colon" aria-hidden="true">:</span><span x-text="state.teams[1].goals"></span>
            </p>
        </div>

        {{-- What has just happened is shown here for a few seconds. Its place is kept, so nothing moves or is covered --}}
        <div class="board-band" aria-live="polite">
            <div class="board-info" x-show="!alert">
                <p class="board-note" x-show="state.note" x-text="state.note"></p>
                <p>{{ $game->category->name }}@if ($game->venue), {{ $game->venue }}@endif</p>
            </div>
            <template x-for="event in alert ? [alert] : []" :key="event.key">
                <div class="board-alert" :class="event.style">
                    @foreach ([$game->team1, $game->team2] as $i => $team)
                        <div x-show="event.team === {{ $i }}"><x-crest :team="$team" size="board-alert-crest" /></div>
                    @endforeach
                    <p class="display board-alert-title" :class="event.annulled && 'line-through decoration-[0.08em]'" x-text="event.label"></p>
                    <div class="board-alert-who">
                        <p class="display board-alert-name" x-text="event.who ?? teamNames[event.team]"></p>
                        <p x-text="[event.annulled, event.who && teamNames[event.team]].filter(Boolean).join(' · ')"></p>
                    </div>
                    <p class="display board-alert-minute" x-text="`${event.minute}'`"></p>
                </div>
            </template>
        </div>

        <p class="board-offline" x-show="failures > 2" x-cloak role="status">{{ __('No connection. Trying again…') }}</p>
        <button type="button" class="btn btn-ghost board-fullscreen" x-show="!idle && !fullscreen" @click="enlarge()">{{ __('Full screen') }}</button>
    </main>
    <script type="application/json" id="team-names">@json([$game->team1->name, $game->team2->name])</script>
</body>
</html>
