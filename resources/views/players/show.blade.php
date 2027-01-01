@extends('layouts.plantilla')

@section('title', $player->full_name)

@section('content')
    <div class="mx-auto max-w-2xl">
        <x-page-header :title="$player->full_name" :description="$player->position_name" :back="route('players.index')" :back-label="__('Players')">
            @can('manage', $player)
                <a href="{{ route('players.edit', $player->id) }}" class="btn btn-secondary">{{ __('Edit') }}</a>
                <x-delete-button :action="route('players.destroy', $player)" :message="__(':name and their statistics will be deleted. This can\'t be undone.', ['name' => $player->full_name])" />
            @endcan
        </x-page-header>
        <div class="hero-panel mb-6 flex items-center gap-5 p-6">
            <x-avatar :player="$player" size="size-24 text-3xl sm:size-28" class="ring-4 ring-white/20" />
            <div>
                <p class="display text-5xl leading-none tabular-nums">{{ $player->merit }}</p>
                <p class="mt-1 text-sm text-brand-100">{{ __('points of merit') }}</p>
                <a href="{{ route('results.players') }}" class="mt-2 inline-block text-sm underline decoration-white/40 underline-offset-4 hover:decoration-white">{{ __('Player ranking') }}</a>
            </div>
        </div>
        <div class="card">
            <a href="{{ route('teams.show', $player->team) }}" class="flex items-center gap-4 border-b border-gray-100 p-6 hover:bg-tint">
                <x-crest :team="$player->team" size="size-12 text-lg" />
                <span class="min-w-0">
                    <span class="block font-semibold">{{ $player->team->name }}</span>
                    <span class="block text-sm text-gray-600">{{ $player->team->category->name }}</span>
                </span>
            </a>
            <dl class="grid grid-cols-2 p-2 sm:grid-cols-3">
                <x-stat :label="__('Played')" :value="$player->played" />
                <x-stat :label="__('Won')" :value="$player->wins" />
                <x-stat :label="__('Goals')" :value="$player->goals" />
                <x-stat :label="__('Fouls committed')" :value="$player->fouls_commited" />
                <x-stat :label="__('Yellow cards')" :value="$player->yellow_cards" booking="yellow" />
                <x-stat :label="__('Red cards')" :value="$player->red_cards" booking="red" />
                <x-stat :label="__('Average rating')" :value="$player->rating === null ? '–' : number_format($player->rating, 1)" />
                <x-stat :label="__('Age')" :value="$player->age" />
                @can('manage', $player)
                    <x-stat label="NIF" :value="$player->nif" />
                @endcan
            </dl>
        </div>

        @if ($stats->isNotEmpty())
            <h2 class="display mt-10 mb-4 text-3xl text-heading">{{ __('Match by match') }}</h2>
            @if ($stats->contains(fn ($stat) => $stat->game->category->tournament_id && $stat->game->category_id !== $stat->team->category_id))
                <p class="-mt-2 mb-4 text-sm text-gray-600">{{ __('The matches of the events the team has entered only count in those events.') }}</p>
            @endif
            <ul class="card divide-y divide-gray-100">
                @foreach ($stats as $stat)
                    <li>
                        <a href="{{ route('games.show', $stat->game) }}" class="flex items-center gap-4 px-5 py-3 hover:bg-tint">
                            <span class="min-w-0 flex-1">
                                <span class="block font-semibold">{{ $stat->game->team1->name }} <span class="whitespace-nowrap"><x-game-score :game="$stat->game" /></span> {{ $stat->game->team2->name }}</span>
                                <span class="block text-sm text-gray-600">{{ $stat->game->game_date->translatedFormat(__('j M Y')) }}, {{ __('with :team', ['team' => $stat->team->name]) }}{{ $stat->game->category->tournament_id ? ', ' . $stat->game->category->name : '' }}</span>
                                @if ($log = $events->get($stat->game_id))
                                    <span class="mt-1 block text-sm text-gray-600">{{ $log->map(fn ($event) => $event->label() . ' ' . $stat->game->minuteOf($event) . "' (" . $event->happened_at->format('H:i') . ')')->implode(', ') }}</span>
                                @endif
                            </span>
                            <span class="text-right text-sm whitespace-nowrap text-gray-600 tabular-nums"><span class="display block text-lg text-heading">{{ __(':merit merit', ['merit' => $stat->merit()]) }}</span>{{ trans_choice(':count goal|:count goals', $stat->goals) }}@if ($stat->rating), {{ __('rated :rating', ['rating' => $stat->rating]) }}@endif<span class="block"><x-cards :yellow="$stat->yellow_cards" :red="$stat->red_cards" /></span></span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
