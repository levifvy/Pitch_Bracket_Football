@extends('layouts.plantilla')

@section('title', $game->team1->name . ' vs ' . $game->team2->name)

@php
$editable = Gate::allows('save-result', $game);
$sides = ['home' => $game->team1, 'away' => $game->team2];
// Until the result is saved, the figures are those of the match log
$saved = fn ($player) => $game->isPlayed() ? $stats->get($player->id)?->toArray() : ($tally['players'][$player->id] ?? null);
$goals = collect([$game->team1_id, $game->team2_id])->mapWithKeys(fn ($id) => [$id => $game->isPlayed() ? $game->goalsOf($id) : $tally['teams'][$id]['goals']]);
$statLabels = ['goals' => 'Goals', 'fouls_commited' => 'Fouls', 'yellow_cards' => 'Yellow cards', 'red_cards' => 'Red cards'];
@endphp

@section('content')
    <x-page-header title="Match" :description="$game->category->name . ', ' . $game->game_date->format('D j M Y, H:i') . ($game->venue ? ', ' . $game->venue : '')" :back="route('games.index')" back-label="Games">
        <x-game-status :game="$game" />
        @can('manage', $game)
            <a href="{{ route('games.edit', $game) }}" class="btn btn-secondary">Edit game</a>
            @if ($game->isPlayed())
                <x-delete-button :action="route('games.result.destroy', $game)" message="The result will be deleted and both teams will lose its points. The game stays." label="Delete result" />
            @endif
        @endcan
    </x-page-header>

    @if ($errors->any())
        <ul class="mb-6 rounded-lg border border-danger/40 bg-danger-tint px-4 py-3 text-sm text-danger" role="alert">
            @foreach (array_unique($errors->all()) as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    @endif

    {{-- Never hide the form without saying why --}}
    @if (! $editable)
        <div class="card mb-6 p-5" role="note">
            <p class="font-semibold">You can't save the result of this game</p>
            <p class="mt-1 text-sm text-gray-600">Only the organiser of the category {{ $game->category->name }} or an administrator can do it.</p>
        </div>
    @elseif (! $game->hasStarted())
        <div class="card mb-6 p-5" role="note">
            <p class="font-semibold">This game is scheduled for {{ $game->game_date->format('D j M Y, H:i') }}</p>
            <p class="mt-1 text-sm text-gray-600">If you start it or save its result now, its date will change to the current one.</p>
        </div>
    @endif

    <div x-data="{
              goals1: @js(old('home.goals', $goals[$game->team1_id])),
              goals2: @js(old('away.goals', $goals[$game->team2_id])),
              seconds: @js($game->started_at ? $game->secondsAt(now()) : 0),
              get clock() {
                  return [Math.floor(this.seconds / 3600), Math.floor(this.seconds / 60) % 60, this.seconds % 60].map(n => String(n).padStart(2, '0')).join(':');
              },
              init() {
                  if (@js($game->isLive() && ! $game->isPaused())) {
                      const from = Date.now() - this.seconds * 1000;
                      setInterval(() => this.seconds = Math.floor((Date.now() - from) / 1000), 1000);
                  }
              },
          }">
        <section class="hero-panel px-4 py-8 text-white sm:px-8 sm:py-10" aria-label="Scoreboard">
            <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-3 text-center sm:gap-8">
                <div class="min-w-0">
                    <x-crest :team="$game->team1" size="size-14 text-xl sm:size-20 sm:text-3xl" class="ring-2 ring-white/20" />
                    <h2 class="display mt-3 text-xl break-words sm:text-3xl">{{ $game->team1->name }}</h2>
                </div>
                <p class="display text-6xl whitespace-nowrap tabular-nums sm:text-8xl"><span @if ($editable) x-text="goals1 || 0" @endif>{{ $goals[$game->team1_id] }}</span><span class="mx-2 text-brand-300 sm:mx-4">:</span><span @if ($editable) x-text="goals2 || 0" @endif>{{ $goals[$game->team2_id] }}</span></p>
                <div class="min-w-0">
                    <x-crest :team="$game->team2" size="size-14 text-xl sm:size-20 sm:text-3xl" class="ring-2 ring-white/20" />
                    <h2 class="display mt-3 text-xl break-words sm:text-3xl">{{ $game->team2->name }}</h2>
                </div>
            </div>
            @if ($game->isLive() || ($editable && ! $game->isPlayed() && ($game->started_at || $game->events->isEmpty())))
                <div class="mt-8 flex flex-wrap items-center justify-center gap-3 border-t border-white/10 pt-6">
                    @if (! $game->started_at || $game->isLive())
                        <span class="display w-32 text-center text-3xl text-pitch-300 tabular-nums" x-text="clock" role="timer" aria-label="Match clock">{{ gmdate('H:i:s', $game->started_at ? $game->secondsAt(now()) : 0) }}</span>
                    @endif
                    @if ($editable)
                        @foreach (array_filter([
                            'start' => $game->started_at ? null : 'Start match',
                            'pause' => $game->isLive() && ! $game->isPaused() ? 'Pause' : null,
                            'resume' => $game->isLive() && $game->isPaused() ? 'Resume' : null,
                            'reset' => $game->started_at && $game->events->isEmpty() ? 'Reset' : null,
                        ]) as $action => $label)
                            <form method="POST" action="{{ route('games.clock', $game) }}" data-leaves-result>
                                @csrf
                                <input type="hidden" name="action" value="{{ $action }}">
                                <button type="submit" @class(['btn', 'btn-accent' => $action !== 'reset', 'btn-ghost' => $action === 'reset'])>{{ $label }}</button>
                            </form>
                        @endforeach
                    @endif
                </div>
            @endif
        </section>

        @include('games.partials.log')

        <form method="POST" action="{{ route('games.result.update', $game) }}" data-result-form data-confirm="{{ $game->isPlayed() ? 'This will replace the result saved before.' : 'The match will end and the standings will be updated.' }}" data-confirm-label="Save result">
        @csrf
        @method('PUT')

        <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
            @foreach ($sides as $side => $team)
                @php($result = $game->results->firstWhere('team_id', $team->id))
                <fieldset class="card min-w-0 p-5 sm:p-6">
                    <legend class="sr-only">{{ $team->name }}</legend>
                    <p class="display mb-4 text-2xl text-heading" aria-hidden="true">{{ $team->name }}</p>

                    @if ($editable)
                        <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                            @foreach ($statLabels as $stat => $label)
                                <div>
                                    <label for="{{ $side }}-{{ $stat }}" class="label">{{ $label }}</label>
                                    <input type="number" id="{{ $side }}-{{ $stat }}" name="{{ $side }}[{{ $stat }}]" min="0" max="99" inputmode="numeric" required class="input" value="{{ old("$side.$stat", $result?->$stat ?? $tally['teams'][$team->id][$stat]) }}" @if ($stat === 'goals') x-model.number="goals{{ $loop->parent->iteration }}" @endif>
                                </div>
                            @endforeach
                        </div>
                    @elseif ($result)
                        <dl class="-mx-4 grid grid-cols-2 sm:grid-cols-4">
                            @foreach ($statLabels as $stat => $label)
                                <x-stat :label="$label" :value="$result->$stat" />
                            @endforeach
                        </dl>
                    @else
                        <p class="text-gray-600">The result hasn't been saved yet.</p>
                    @endif

                    @php($squad = $editable ? $squads[$team->id] : $squads[$team->id]->whereIn('id', $stats->keys()))
                    @if ($editable && $squad->isNotEmpty())
                        <p class="mt-5 text-sm text-gray-600">Mark who played. ★ is an optional rating from 1 to 10 for the player ranking.</p>
                    @endif
                    @if ($squad->isNotEmpty())
                        <div class="relative -mx-5 mt-6 overflow-x-auto border-t border-gray-100 sm:-mx-6">
                            <table class="data-table">
                                <caption class="sr-only">Players of {{ $team->name }}</caption>
                                <thead>
                                    <tr>
                                        <th scope="col">{{ $editable ? 'Who played' : 'Player' }}</th>
                                        @foreach (['Goals', 'Fouls'] as $label)<th scope="col" class="num max-sm:!px-0.5 sm:!px-2">{{ $label }}</th>@endforeach
                                        <th scope="col" class="num max-sm:!px-0.5 sm:!px-2"><span class="booking bg-yellow-400"></span><span class="sr-only">Yellow cards</span></th>
                                        <th scope="col" class="num max-sm:!px-0.5 sm:!px-2"><span class="booking bg-red-600"></span><span class="sr-only">Red cards</span></th>
                                        <th scope="col" class="num max-sm:!px-0.5 sm:!px-2"><abbr title="Rating from 1 to 10" class="text-base leading-none no-underline">★</abbr><span class="sr-only">Rating</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($squad as $player)
                                        <tr>
                                            <td>
                                                @if ($editable)
                                                    <label class="flex items-center gap-2 font-medium sm:gap-2.5">
                                                        <input type="checkbox" name="players[{{ $player->id }}][played]" value="1" class="size-5 rounded border-gray-300 text-brand-600 not-checked:bg-surface" @checked(session()->hasOldInput('home') ? old("players.$player->id.played") : $saved($player) !== null)>
                                                        {{ $player->full_name }}
                                                    </label>
                                                @else
                                                    <a href="{{ route('players.show', $player) }}" class="font-medium">{{ $player->full_name }}</a>
                                                @endif
                                            </td>
                                            @foreach ($statLabels as $stat => $label)
                                                <td class="num max-sm:!px-0.5 sm:!px-2">
                                                    @if ($editable)
                                                        <input type="number" name="players[{{ $player->id }}][{{ $stat }}]" min="0" max="{{ ['yellow_cards' => 2, 'red_cards' => 1][$stat] ?? 99 }}" inputmode="numeric" class="input ml-auto !w-8 !px-0.5 text-center sm:!w-12" aria-label="{{ $label }}, {{ $player->full_name }}" value="{{ old("players.$player->id.$stat", ($saved($player)[$stat] ?? 0) ?: '') }}">
                                                    @else
                                                        {{ $stats[$player->id]->$stat }}
                                                    @endif
                                                </td>
                                            @endforeach
                                            <td class="num max-sm:!px-0.5 sm:!px-2">
                                                @if ($editable)
                                                    <input type="number" name="players[{{ $player->id }}][rating]" min="1" max="10" inputmode="numeric" class="input ml-auto !w-8 !px-0.5 text-center sm:!w-12" aria-label="Rating, {{ $player->full_name }}" value="{{ old("players.$player->id.rating", $stats->get($player->id)?->rating) }}">
                                                @else
                                                    {{ $stats[$player->id]->rating ?? '–' }}
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </fieldset>
            @endforeach
        </div>

        @if ($editable)
            <div class="mt-8 flex justify-end">
                <button type="submit" class="btn btn-primary min-h-12 px-8 text-base max-sm:w-full">Save result</button>
            </div>
        @endif
        </form>
    </div>
@endsection
