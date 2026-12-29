@extends('layouts.plantilla')

@section('title', $game->team1->name . ' vs ' . $game->team2->name)

@section('content')
    <x-page-header title="Match" :description="$game->category->name . ', ' . $game->game_date->format('D j M Y, H:i')" :back="route('games.index')" back-label="Games" />

    @if ($errors->any())
        <ul class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    @endif

    <form method="POST" action="{{ route('teams.storeResults') }}" data-confirm="The statistics of both teams will be updated with this match." data-confirm-label="Save results"
          x-data="{
              goals1: @js((int) old('goals1', 0)),
              goals2: @js((int) old('goals2', 0)),
              seconds: 0,
              timer: null,
              toggle() {
                  this.timer = this.timer ? clearInterval(this.timer) : setInterval(() => this.seconds++, 1000);
              },
              reset() {
                  this.timer = clearInterval(this.timer);
                  this.seconds = 0;
              },
              get clock() {
                  return [Math.floor(this.seconds / 3600), Math.floor(this.seconds / 60) % 60, this.seconds % 60].map(n => String(n).padStart(2, '0')).join(':');
              },
          }">
        @csrf

        <section class="rounded-xl bg-brand-950 px-4 py-8 text-white sm:px-8 sm:py-10" aria-label="Scoreboard">
            <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-3 text-center sm:gap-8">
                <div class="min-w-0">
                    <x-crest :name="$game->team1->name" size="size-14 text-xl sm:size-20 sm:text-3xl" class="ring-2 ring-white/20" />
                    <h2 class="display mt-3 text-xl break-words sm:text-3xl">{{ $game->team1->name }}</h2>
                </div>
                <p class="display text-6xl whitespace-nowrap tabular-nums sm:text-8xl"><span x-text="goals1 || 0">0</span><span class="mx-2 text-brand-300 sm:mx-4">:</span><span x-text="goals2 || 0">0</span></p>
                <div class="min-w-0">
                    <x-crest :name="$game->team2->name" size="size-14 text-xl sm:size-20 sm:text-3xl" class="ring-2 ring-white/20" />
                    <h2 class="display mt-3 text-xl break-words sm:text-3xl">{{ $game->team2->name }}</h2>
                </div>
            </div>
            <div class="mt-8 flex flex-wrap items-center justify-center gap-3 border-t border-white/10 pt-6">
                <span class="display w-32 text-center text-3xl text-pitch-300 tabular-nums" x-text="clock" role="timer">00:00:00</span>
                <button type="button" class="btn btn-accent w-24" @click="toggle()" x-text="timer ? 'Pause' : 'Start'">Start</button>
                <button type="button" class="btn btn-ghost" @click="reset()">Reset</button>
            </div>
        </section>

        <div class="mt-6 grid gap-6 md:grid-cols-2">
            @foreach ([1 => $game->team1, 2 => $game->team2] as $n => $team)
                <fieldset class="card p-6">
                    <legend class="sr-only">{{ $team->name }}</legend>
                    <p class="display mb-4 text-2xl text-brand-950" aria-hidden="true">{{ $team->name }}</p>
                    <input type="hidden" name="team_id{{ $n }}" value="{{ $team->id }}">
                    <input type="hidden" name="category_id{{ $n }}" value="{{ $game->category_id }}">
                    <div class="grid grid-cols-2 gap-4">
                        <div class="col-span-2">
                            <label for="goals{{ $n }}" class="label">Goals</label>
                            <input type="number" id="goals{{ $n }}" name="goals{{ $n }}" min="0" inputmode="numeric" required class="input display text-2xl sm:text-2xl" x-model.number="goals{{ $n }}">
                        </div>
                        @foreach (['fouls_commited' => 'Fouls committed', 'fouls_received' => 'Fouls received', 'yellow_cards' => 'Yellow cards', 'red_cards' => 'Red cards'] as $field => $label)
                            <x-field :name="$field . $n" :label="$label" type="number" min="0" inputmode="numeric" value="0" required />
                        @endforeach
                    </div>
                </fieldset>
            @endforeach
        </div>

        <div class="mt-8 flex justify-end">
            <button type="submit" class="btn btn-primary min-h-12 px-8 text-base max-sm:w-full">Save results</button>
        </div>
    </form>
@endsection
