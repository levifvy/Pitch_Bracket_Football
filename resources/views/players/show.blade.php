@extends('layouts.plantilla')

@section('title', $player->full_name)

@section('content')
    <div class="mx-auto max-w-2xl">
        <x-page-header :title="$player->full_name" :description="$player->position_name" :back="route('players.index')" back-label="Players">
            @can('manage', $player)
                <a href="{{ route('players.edit', $player->id) }}" class="btn btn-secondary">Edit</a>
                <x-delete-button :action="route('players.destroy', $player)" message="{{ $player->full_name }} and their statistics will be deleted. This can't be undone." />
            @endcan
        </x-page-header>
        <div class="card">
            <a href="{{ route('teams.show', $player->team) }}" class="flex items-center gap-4 border-b border-gray-100 p-6 hover:bg-tint">
                <x-crest :name="$player->team->name" size="size-12 text-lg" />
                <span class="min-w-0">
                    <span class="block font-semibold">{{ $player->team->name }}</span>
                    <span class="block text-sm text-gray-600">{{ $player->team->category->name }}</span>
                </span>
            </a>
            <dl class="grid grid-cols-2 p-2 sm:grid-cols-3">
                <x-stat label="Played" :value="$stats->count()" />
                <x-stat label="Goals" :value="$stats->sum('goals')" />
                <x-stat label="Fouls committed" :value="$stats->sum('fouls_commited')" />
                <x-stat label="Yellow cards" :value="$stats->sum('yellow_cards')" booking="yellow" />
                <x-stat label="Red cards" :value="$stats->sum('red_cards')" booking="red" />
                <x-stat label="Age" :value="$player->age" />
                @can('manage', $player)
                    <x-stat label="NIF" :value="$player->nif" />
                @endcan
            </dl>
        </div>

        @if ($stats->isNotEmpty())
            <h2 class="display mt-10 mb-4 text-3xl text-heading">Match by match</h2>
            <ul class="card divide-y divide-gray-100">
                @foreach ($stats as $stat)
                    <li>
                        <a href="{{ route('games.show', $stat->game) }}" class="flex items-center gap-4 px-5 py-3 hover:bg-tint">
                            <span class="min-w-0 flex-1">
                                <span class="block font-semibold">{{ $stat->game->team1->name }} <span class="whitespace-nowrap"><x-game-score :game="$stat->game" /></span> {{ $stat->game->team2->name }}</span>
                                <span class="block text-sm text-gray-600">{{ $stat->game->game_date->format('j M Y') }}, with {{ $stat->team->name }}</span>
                            </span>
                            <span class="text-right text-sm whitespace-nowrap text-gray-600 tabular-nums">{{ $stat->goals }} {{ Str::plural('goal', $stat->goals) }}<span class="block"><x-cards :yellow="$stat->yellow_cards" :red="$stat->red_cards" /></span></span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
