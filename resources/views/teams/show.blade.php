@extends('layouts.plantilla')

@section('title', $team->name)

@section('content')
    <x-page-header :title="$team->name" :back="route('teams.index')" back-label="Teams">
        @can('manage', $team)
            <a href="{{ route('teams.edit', $team) }}" class="btn btn-secondary">Edit</a>
            <x-delete-button :action="route('teams.destroy', $team)" message="{{ $team->name }} will be deleted. This can't be undone." />
        @endcan
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-[1fr_2fr]">
        <div class="flex items-center gap-5 rounded-xl bg-brand-950 p-6 text-white">
            <x-crest :name="$team->name" size="size-16 text-2xl" class="ring-2 ring-white/20" />
            <div>
                <p class="display text-5xl leading-none tabular-nums">{{ $team->score }}</p>
                <p class="mt-1 text-sm text-brand-200">points in {{ $team->category->name }}</p>
            </div>
        </div>
        <div class="card p-6">
            <h2 class="display text-2xl text-heading">About the team</h2>
            <p class="mt-2 max-w-prose text-gray-700">{{ $team->description ?: 'This team has no description yet.' }}</p>
        </div>
    </div>

    <dl class="card mt-6 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5">
        <x-stat label="Played" :value="$team->played" />
        <x-stat label="Won" :value="$team->wins" />
        <x-stat label="Drawn" :value="$team->draws" />
        <x-stat label="Lost" :value="$team->losses" />
        <x-stat label="Goals against" :value="$team->goals_against ?? 0" />
        <x-stat label="Goals" :value="$team->goals" />
        <x-stat label="Fouls committed" :value="$team->fouls_commited" />
        <x-stat label="Fouls received" :value="$team->fouls_received" />
        <x-stat label="Yellow cards" :value="$team->yellow_cards" booking="yellow" />
        <x-stat label="Red cards" :value="$team->red_cards" booking="red" />
    </dl>

    <div class="mt-10 mb-4 flex items-end justify-between gap-4">
        <h2 class="display text-3xl text-heading">Latest games</h2>
        <a href="{{ route('results.list', ['team' => $team->id]) }}" class="link text-sm">All its results</a>
    </div>
    @if ($games->isEmpty())
        <p class="text-gray-600">This team has no games yet.</p>
    @else
        @include('games.partials.table')
    @endif

    {{-- Like the rest of the players' pages, only for registered users --}}
    @auth
        <div class="mt-10 mb-4 flex items-end justify-between gap-4">
            <h2 class="display text-3xl text-heading">Squad</h2>
            <a href="{{ route('players.index', ['team' => $team->id]) }}" class="link text-sm">Player list</a>
        </div>
        @if ($players->isEmpty())
            <p class="text-gray-600">This team has no players yet.</p>
        @else
            <ul class="card divide-y divide-gray-100">
                @foreach ($players as $player)
                    <li>
                        <a href="{{ route('players.show', $player) }}" class="flex items-center gap-4 px-5 py-3 hover:bg-tint">
                            <span class="min-w-0 flex-1"><span class="block font-semibold">{{ $player->full_name }}</span><span class="block text-sm text-gray-600">{{ $player->position_name }}</span></span>
                            <span class="text-right text-sm text-gray-600 tabular-nums">{{ $player->played }} {{ Str::plural('game', $player->played) }}, {{ $player->goals ?? 0 }} {{ Str::plural('goal', $player->goals ?? 0) }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    @endauth
@endsection
