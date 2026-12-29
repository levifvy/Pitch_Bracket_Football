@extends('layouts.plantilla')

@section('title', 'Games')

@section('content')
    <x-page-header title="Games" description="Open a game to play it and save its result.">
        <a href="{{ route('games.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" />New game</a>
    </x-page-header>

    @if ($games->isEmpty())
        <x-empty-state title="No games yet">Create the first one to get the league going.</x-empty-state>
    @else
        <ul class="grid gap-5 lg:grid-cols-2">
            @foreach ($games as $game)
                <li class="card flex flex-col p-5">
                    <div class="flex items-center justify-between gap-3 text-sm text-gray-600">
                        <span class="badge">{{ $game->category->name }}</span>
                        <time datetime="{{ $game->game_date->toIso8601String() }}">{{ $game->game_date->format('D j M Y, H:i') }}</time>
                    </div>
                    <div class="my-6 grid grid-cols-[1fr_auto_1fr] items-start gap-3 text-center">
                        @foreach ([$game->team1, $game->team2] as $team)
                            <div class="min-w-0">
                                <x-crest :name="$team->name" size="size-14 text-xl" />
                                <p class="mt-2 font-semibold break-words">{{ $team->name }}</p>
                            </div>
                            @if ($loop->first)
                                <span class="display pt-3 text-2xl text-gray-500">vs</span>
                            @endif
                        @endforeach
                    </div>
                    <div class="mt-auto flex items-center border-t border-gray-100 pt-4">
                        <a href="{{ route('games.show', $game) }}" class="btn btn-primary mr-auto">Go to match</a>
                        <a href="{{ route('games.edit', $game) }}" class="btn-icon" title="Edit" aria-label="Edit game"><x-icon name="pencil" /></a>
                        <x-delete-button :action="route('games.destroy', $game)" message="{{ $game->team1->name }} vs {{ $game->team2->name }} will be deleted." icon />
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
@endsection
