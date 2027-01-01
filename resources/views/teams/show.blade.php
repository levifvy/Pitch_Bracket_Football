@extends('layouts.plantilla')

@section('title', $team->name)

@section('content')
    <x-page-header :title="$team->name" :back="route('teams.index')" :back-label="__('Teams')">
        @can('manage', $team)
            <a href="{{ route('teams.edit', $team) }}" class="btn btn-secondary">{{ __('Edit') }}</a>
            <x-delete-button :action="route('teams.destroy', $team)" :message="__(':name will be deleted. This can\'t be undone.', ['name' => $team->name])" />
        @endcan
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-[1fr_2fr]">
        <div class="flex items-center gap-5 hero-panel p-6 text-white">
            <x-crest :team="$team" size="size-16 text-2xl" class="ring-2 ring-white/20" />
            <div>
                <p class="display text-5xl leading-none tabular-nums">{{ $team->score }}</p>
                <p class="mt-1 text-sm text-brand-200">{{ __('points in :category', ['category' => $team->category->name]) }}</p>
            </div>
        </div>
        <div class="card p-6">
            <h2 class="display text-2xl text-heading">{{ __('About the team') }}</h2>
            <p class="mt-2 max-w-prose text-gray-700">{{ $team->description ?: __('This team has no description yet.') }}</p>
        </div>
    </div>

    <div class="mt-6">@include('results.partials.record')</div>

    @if ($team->championships->isNotEmpty() || $available->isNotEmpty())
        <h2 class="display mt-10 mb-4 text-3xl text-heading">{{ __('Championships') }}</h2>
        <div class="card divide-y divide-gray-100">
            @foreach ($team->championships as $championship)
                <div class="flex items-center gap-4 px-5 py-3">
                    <a href="{{ route('events.show', $championship->tournament) }}#championship-{{ $championship->id }}" class="min-w-0 flex-1 hover:text-accent">
                        <span class="block font-semibold">{{ $championship->shortName() }}</span>
                        <span class="block text-sm text-gray-600">{{ $championship->tournament->name }}</span>
                    </a>
                    @if (Gate::allows('manage', $team) || Gate::allows('manage', $championship))
                        <x-delete-button :action="route('championships.teams.destroy', [$championship, $team])" :message="App\Support\TournamentBuilder::removalWarning($championship, $team, $team->category_id === $championship->id && $team->championships->count() === 1)" :label="__('Withdraw')" />
                    @endif
                </div>
            @endforeach
            @if ($available->isNotEmpty())
                <form method="POST" action="{{ route('teams.championships.store', $team) }}" class="flex flex-wrap items-end gap-3 p-5">
                    @csrf
                    <div class="min-w-0 flex-1">
                        <x-field name="championship_id" :label="__('Add it to a championship')" type="select" required>
                            <option value="" disabled selected>{{ __('Choose a championship') }}</option>
                            @foreach ($available as $championship)
                                <option value="{{ $championship->id }}">{{ $championship->name }}</option>
                            @endforeach
                        </x-field>
                    </div>
                    <button type="submit" class="btn btn-primary">{{ __('Add') }}</button>
                </form>
            @endif
        </div>
    @endif

    <div class="mt-10 mb-4 flex items-end justify-between gap-4">
        <h2 class="display text-3xl text-heading">{{ __('Latest games') }}</h2>
        <a href="{{ route('results.list', ['team' => $team->id]) }}" class="link text-sm">{{ __('All its results') }}</a>
    </div>
    @if ($games->isEmpty())
        <p class="text-gray-600">{{ __('This team has no games yet.') }}</p>
    @else
        @include('games.partials.table')
    @endif

    {{-- Like the rest of the players' pages, only for registered users --}}
    @auth
        <div class="mt-10 mb-4 flex items-end justify-between gap-4">
            <h2 class="display text-3xl text-heading">{{ __('Squad') }}</h2>
            <a href="{{ route('players.index', ['team' => $team->id]) }}" class="link text-sm">{{ __('Player list') }}</a>
        </div>
        @if ($players->isEmpty())
            <p class="text-gray-600">{{ __('This team has no players yet.') }}</p>
        @else
            <ul class="card divide-y divide-gray-100">
                @foreach ($players as $player)
                    <li>
                        <a href="{{ route('players.show', $player) }}" class="flex items-center gap-4 px-5 py-3 hover:bg-tint">
                            <x-avatar :player="$player" /><span class="min-w-0 flex-1"><span class="block font-semibold">{{ $player->full_name }}</span><span class="block text-sm text-gray-600">{{ $player->position_name }}</span></span>
                            <span class="text-right text-sm text-gray-600 tabular-nums"><span class="display block text-lg text-heading">{{ __(':merit merit', ['merit' => $player->merit]) }}</span>{{ trans_choice(':count game|:count games', $player->played) }}, {{ trans_choice(':count goal|:count goals', $player->goals) }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    @endauth
@endsection
