@extends('layouts.plantilla')

@section('title', 'Games')

@section('content')
    <x-page-header title="Games" description="Open a game to see it or save its result.">
        <a href="{{ route('games.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" />New game</a>
    </x-page-header>

    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <x-filters class="mb-0 grow">
            <x-filter-select name="category" label="Category" all="All categories" :options="$categories->pluck('name', 'id')" />
            <x-filter-select name="status" label="Status" all="All games" :options="['upcoming' => 'Upcoming', 'pending' => 'Result pending', 'played' => 'Played']" />
        </x-filters>
        <div class="flex rounded-lg border border-gray-300 bg-surface p-0.5" role="group" aria-label="View">
            @foreach (['grid' => 'Grid', 'list' => 'List'] as $option => $label)
                <a href="{{ request()->fullUrlWithQuery(['view' => $option]) }}" @class(['inline-flex min-h-10 items-center gap-2 rounded-md px-3 text-sm font-semibold', 'bg-brand-700 text-white' => $view === $option, 'text-gray-700 hover:bg-tint' => $view !== $option]) @if ($view === $option) aria-current="true" @endif><x-icon :name="$option" class="size-4" />{{ $label }}</a>
            @endforeach
        </div>
    </div>

    @if ($games->isEmpty())
        <x-empty-state title="No games to show">Create a game or change the filters.</x-empty-state>
    @elseif ($view === 'list')
        @include('games.partials.table', ['actions' => true])
    @else
        <ul class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($games as $game)
                <li class="card flex flex-col p-5">
                    <div class="flex items-center justify-between gap-3">
                        <span class="badge">{{ $game->category->name }}</span>
                        <x-game-status :game="$game" />
                    </div>
                    <div class="my-6 grid grid-cols-[1fr_auto_1fr] items-start gap-3 text-center">
                        @foreach ([$game->team1, $game->team2] as $team)
                            <div class="min-w-0">
                                <x-crest :name="$team->name" size="size-14 text-xl" />
                                <p class="mt-2 font-semibold break-words">{{ $team->name }}</p>
                            </div>
                            @if ($loop->first)
                                <span class="display pt-2 text-3xl whitespace-nowrap text-heading tabular-nums"><x-game-score :game="$game" /></span>
                            @endif
                        @endforeach
                    </div>
                    <p class="mb-4 text-center text-sm text-gray-600"><time datetime="{{ $game->game_date->toIso8601String() }}">{{ $game->game_date->format('D j M Y, H:i') }}</time>@if ($game->venue)<span class="block">{{ $game->venue }}</span>@endif</p>
                    <div class="mt-auto flex items-center border-t border-gray-100 pt-4">
                        <a href="{{ route('games.show', $game) }}" class="btn btn-primary mr-auto">{{ $game->status() === 'pending' && Gate::allows('manage', $game) ? 'Save result' : 'Go to match' }}</a>
                        @include('games.partials.actions')
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
    <div class="mt-6">{{ $games->links() }}</div>
@endsection
