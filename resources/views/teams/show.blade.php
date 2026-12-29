@extends('layouts.plantilla')

@section('title', $team->name)

@section('content')
    <x-page-header :title="$team->name" :back="route('teams.index')" back-label="Teams">
        @auth
            <a href="{{ route('teams.edit', $team) }}" class="btn btn-secondary">Edit</a>
            <x-delete-button :action="route('teams.destroy', $team)" message="{{ $team->name }} will be deleted. This can't be undone." />
        @endauth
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
            <h2 class="display text-2xl text-brand-950">About the team</h2>
            <p class="mt-2 max-w-prose text-gray-700">{{ $team->description ?: 'This team has no description yet.' }}</p>
        </div>
    </div>

    <dl class="card mt-6 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5">
        <x-stat label="Goals" :value="$team->goals" />
        <x-stat label="Fouls committed" :value="$team->fouls_commited" />
        <x-stat label="Fouls received" :value="$team->fouls_received" />
        <x-stat label="Yellow cards" :value="$team->yellow_cards" booking="yellow" />
        <x-stat label="Red cards" :value="$team->red_cards" booking="red" />
    </dl>
@endsection
