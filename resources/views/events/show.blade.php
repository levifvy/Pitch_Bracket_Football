@extends('layouts.plantilla')

@section('title', $tournament->name)

@php
$names = $tournament->categories->mapWithKeys(fn ($category) => [$category->id => $category->setRelation('tournament', $tournament)->shortName()]);
$all = $games->flatten(1);
$played = $all->filter->isPlayed()->count();
$sum = fn ($column) => $standings->sum($column);
@endphp

@section('content')
    @if ($teamOptions)@include('events.partials.team-options')@endif
    <x-page-header :title="$tournament->name" :description="$tournament->categories->count() . ' ' . Str::plural('championship', $tournament->categories->count()) . ', ' . $standings->unique('id')->count() . ' teams. ' . $played . ' of ' . $all->count() . ' matches played.'" :back="route('events.index')" back-label="Events">
        <a href="{{ route('results.index', ['event' => $tournament->id]) }}" class="btn btn-secondary">Results</a>
        @can('manage', $tournament)
            @if ($tournament->categories->count() < App\Http\Controllers\TournamentController::MAX_CHAMPIONSHIPS)
                <a href="{{ route('events.championships.create', $tournament) }}" class="btn btn-secondary">Add championship</a>
            @endif
            <a href="{{ route('events.edit', $tournament) }}" class="btn btn-secondary">Edit</a>
            <x-delete-button :action="route('events.destroy', $tournament)" message="{{ $tournament->name }} and all its championships, teams, players and results will be deleted. This can't be undone." />
        @endcan
    </x-page-header>

    <section class="hero-panel p-6 sm:p-8" aria-label="Summary">
        <dl class="grid grid-cols-2 gap-6 sm:grid-cols-4">
            @foreach (['Goals' => 'goals', 'Fouls' => 'fouls_commited', 'Yellow cards' => 'yellow_cards', 'Red cards' => 'red_cards'] as $label => $column)
                <div><dt class="text-sm text-brand-100">{{ $label }}</dt><dd class="display text-4xl tabular-nums">{{ $sum($column) }}</dd></div>
            @endforeach
        </dl>
        @can('manage', $tournament)
            <div class="mt-6 flex flex-wrap items-center gap-3 border-t border-white/10 pt-6">
                @if ($playable)
                    @foreach (['all' => ['Simulate all', 'btn-accent'], 'round' => ['Simulate next round', 'btn-ghost']] as $scope => [$label, $class])
                        <form method="POST" action="{{ route('events.simulate', $tournament) }}">
                            @csrf
                            <input type="hidden" name="scope" value="{{ $scope }}">
                            <button type="submit" class="btn {{ $class }}">{{ $label }}</button>
                        </form>
                    @endforeach
                @elseif ($played < $all->count())
                    <p class="text-sm text-brand-100">The matches that are left can't be simulated: their date hasn't passed yet, or somebody has started to write them down.</p>
                @endif
                @if ($played)
                    <form method="POST" action="{{ route('events.reset', $tournament) }}" data-confirm="Every result of this event will be deleted, also those written by hand. The teams and the calendar stay.">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-ghost">Delete results</button>
                    </form>
                @endif
            </div>
        @endcan
    </section>

    <h2 class="display mt-12 mb-4 text-3xl text-heading">Overall ranking</h2>
    @include('events.partials.table', ['teams' => $standings, 'overall' => true, 'caption' => 'Overall ranking'])

    @if ($scorers->isNotEmpty() || $best->isNotEmpty())
        <div class="mt-12 grid gap-6 lg:grid-cols-2">
            @foreach ([['Top scorers', $scorers, 'goals', 'goal'], ['Best players', $best, 'merit', null]] as [$title, $players, $column, $unit])
                <section>
                    <h2 class="display mb-4 text-3xl text-heading">{{ $title }}</h2>
                    <ol class="card divide-y divide-gray-100">
                        @foreach ($players as $player)
                            <li>
                                <a href="{{ route('players.show', $player) }}" class="flex items-center gap-4 px-5 py-3 hover:bg-tint">
                                    <x-avatar :player="$player" />
                                    <span class="min-w-0 flex-1"><span class="block font-semibold">{{ $player->full_name }}</span><span class="block text-sm text-gray-600">{{ $player->team->name }}, {{ $standings->where('id', $player->team_id)->map(fn ($team) => $names[$team->category_id])->join(', ') }}</span></span>
                                    <span class="display text-2xl whitespace-nowrap text-heading tabular-nums">{{ $player->$column }}<span class="ml-1 font-sans text-xs font-normal text-gray-600">{{ $unit ? Str::plural($unit, $player->$column) : 'merit' }}</span></span>
                                </a>
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endforeach
        </div>
    @endif

    @foreach ($tournament->categories as $category)
        @php
        $teams = $byCategory->get($category->id, collect());
        $matches = $games->get($category->id, collect());
        $over = $matches->isNotEmpty() && $matches->every->isPlayed();
        @endphp
        <section class="mt-12" aria-labelledby="championship-{{ $category->id }}">
            <div class="mb-4 flex flex-wrap items-end justify-between gap-x-6 gap-y-2">
                <div>
                    <h2 id="championship-{{ $category->id }}" class="scroll-mt-24 display text-3xl text-heading">{{ $names[$category->id] }}</h2>
                    <p class="text-sm text-gray-600">{{ $category->players_per_team }} players per team, {{ $teams->count() }} teams.@if ($over && $teams->isNotEmpty()) <strong class="font-semibold text-heading">Champion: {{ $teams->first()->name }}</strong>@endif</p>
                </div>
                <a href="{{ route('results.players', ['category' => $category->id]) }}" class="link text-sm">Player ranking</a>
            </div>
            @if ($teams->isNotEmpty())
                @include('events.partials.table', ['teams' => $teams, 'overall' => false, 'caption' => 'Ranking of ' . $names[$category->id]])
            @endif
            @can('manage', $category)
                @include('events.partials.manage-teams')
            @endcan
            @if ($matches->isNotEmpty())
                <details class="card mt-4">
                    <summary class="cursor-pointer px-5 py-4 font-semibold">Matches of {{ $names[$category->id] }}</summary>
                    <div class="grid gap-x-8 gap-y-6 border-t border-gray-100 p-5 md:grid-cols-2 xl:grid-cols-3">
                        @foreach ($matches->groupBy('round') as $round => $list)
                            <div class="min-w-0">
                                <h3 class="text-sm font-semibold text-gray-600">{{ $round ? "Round $round" : 'Other matches' }}, {{ $list->first()->game_date->format('j M Y') }}</h3>
                                <ul class="mt-1 divide-y divide-gray-100">
                                    @foreach ($list as $game)
                                        <li><a href="{{ route('games.show', $game) }}" class="grid grid-cols-[1fr_auto_1fr] items-center gap-2 py-2 text-sm hover:text-accent"><span class="text-right">{{ $game->team1->name }}</span><span class="display text-lg whitespace-nowrap text-heading"><x-game-score :game="$game" /></span><span>{{ $game->team2->name }}</span></a></li>
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    </div>
                </details>
            @endif
        </section>
    @endforeach
@endsection
