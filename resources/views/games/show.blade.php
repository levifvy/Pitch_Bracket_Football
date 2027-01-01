@extends('layouts.plantilla')

@section('title', __(':team1 vs :team2', ['team1' => $game->team1->name, 'team2' => $game->team2->name]))

@php
$editable = Gate::allows('save-result', $game);
// Until the match finishes, the figures are those of its log
$goals = collect([$game->team1_id, $game->team2_id])->mapWithKeys(fn ($id) => [$id => $game->isPlayed() ? $game->goalsOf($id) : $tally['teams'][$id]['goals']]);
// Changes with the clock and the log, so that open pages know when to update
$version = md5(json_encode([$game->started_at, $game->breaks, $game->played_at, $game->events->map->only('id', 'annulled_at'), $game->forfeit_team_id, $game->penalties1, $game->penalties2, $goals]));
@endphp

@section('content')
    <x-page-header :title="__('Match')" :description="$game->category->name . ', ' . $game->game_date->translatedFormat(__('D j M Y, H:i')) . ($game->venue ? ', ' . $game->venue : '')" :back="route('games.index')" :back-label="__('Games')">
        <x-game-status :game="$game" />
        @if ($editable)
            <a href="{{ App\Support\Scoreboard::url($game) }}" target="_blank" class="btn btn-secondary">{{ __('Public screen') }}</a>
        @endif
        @can('manage', $game)
            <a href="{{ route('games.edit', $game) }}" class="btn btn-secondary">{{ __('Edit game') }}</a>
            @if ($game->isPlayed())
                <x-delete-button :action="route('games.result.destroy', $game)" :message="__('The result will be deleted and both teams will lose its points. The game stays.')" :label="__('Delete result')" />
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
            <p class="font-semibold">{{ __('You can\'t save the result of this game') }}</p>
            <p class="mt-1 text-sm text-gray-600">{{ __('Only the organiser of the category :category or an administrator can do it.', ['category' => $game->category->name]) }}</p>
        </div>
    @elseif (! $game->hasStarted())
        <div class="card mb-6 p-5" role="note">
            <p class="font-semibold">{{ __('This game is scheduled for :date', ['date' => $game->game_date->translatedFormat(__('D j M Y, H:i'))]) }}</p>
            <p class="mt-1 text-sm text-gray-600">{{ __('If you start it now, its date will change to the current one.') }}</p>
        </div>
    @endif

    <div id="match" data-version="{{ $version }}" data-status="{{ $game->status() }}" @if ($game->isLive()) data-follow @endif>
        <section class="hero-panel px-4 py-8 text-white sm:px-8 sm:py-10" aria-label="{{ __('Scoreboard') }}" data-live="score">
            <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-3 text-center sm:gap-8">
                <div class="min-w-0">
                    <x-crest :team="$game->team1" size="size-14 text-xl sm:size-20 sm:text-3xl" class="ring-2 ring-white/20" />
                    <h2 class="display mt-3 text-xl break-words sm:text-3xl">{{ $game->team1->name }}</h2>
                </div>
                <p class="display text-6xl whitespace-nowrap tabular-nums sm:text-8xl">{{ $goals[$game->team1_id] }}<span class="mx-2 text-brand-300 sm:mx-4">:</span>{{ $goals[$game->team2_id] }}</p>
                <div class="min-w-0">
                    <x-crest :team="$game->team2" size="size-14 text-xl sm:size-20 sm:text-3xl" class="ring-2 ring-white/20" />
                    <h2 class="display mt-3 text-xl break-words sm:text-3xl">{{ $game->team2->name }}</h2>
                </div>
            </div>
            @if ($game->hasPenalties())
                <p class="mt-6 text-center text-lg font-semibold">{{ __('Penalties: :score. :team wins.', ['score' => "{$game->penalties1}–{$game->penalties2}", 'team' => $game->winnerId() === $game->team1_id ? $game->team1->name : $game->team2->name]) }}</p>
            @elseif ($game->is_tiebreak && ! $game->winnerId())
                <p class="mt-6 text-center text-brand-100">{{ __('Tiebreak') }}. {{ $game->extra_time ? __('If it ends in a draw, there is extra time and then penalties.') : __('If it ends in a draw, there are penalties.') }}</p>
            @endif
            @if ($game->forfeit_team_id)
                <p class="mt-6 text-center text-brand-100">{{ __('Match awarded: :team loses.', ['team' => $game->forfeitTeam->name]) }} {{ __('Reason: :reason.', ['reason' => __(App\Models\Game::FORFEITS[$game->forfeit_reason])]) }}</p>
            @endif
        </section>

        <div data-live="clock">@include('games.partials.clock')</div>

        @if ($game->needsPenalties())
            @include('games.partials.penalties')
        @endif

        @include('games.partials.log')

        <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2" data-live="boxes">
            @foreach ([$game->team1, $game->team2] as $team)
                @include('games.partials.score-box')
            @endforeach
        </div>

        @if ($game->isPlayed())
            @include('games.partials.players')
        @endif
    </div>
@endsection
