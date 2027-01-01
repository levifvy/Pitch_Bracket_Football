@extends('layouts.plantilla')

@section('content')
    @include('results.partials.header', ['title' => __('Results by player'), 'description' => $event ? __('What each player did in the event, ranked by merit.') : __('All the players of the league, ranked by merit.')])

    <x-filters>
        @if ($event)<input type="hidden" name="event" value="{{ $event->id }}">@endif
        <x-filter-select name="category" :label="$event ? __('Championship') : __('Category')" :all="$event ? __('All championships') : __('All categories')" :options="$names" />
        <x-filter-select name="position" :label="__('Position')" :all="__('All positions')" :options="collect(App\Models\Player::POSITIONS)->mapWithKeys(fn ($position) => [$position => App\Models\Player::positionLabel($position)])" />
    </x-filters>

    @if ($players->isEmpty())
        <x-empty-state :title="__('No players to show')">{{ __('Add a player or change the filters.') }}</x-empty-state>
    @else
        <div class="card relative overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col" class="num w-12">#</th>
                        <th scope="col">{{ __('Player') }}</th>
                        <th scope="col" class="max-lg:hidden">{{ __('Team') }}</th>
                        <th scope="col" class="num max-sm:hidden"><abbr title="{{ __('Games played') }}" class="no-underline">P</abbr></th>
                        <th scope="col" class="num max-md:hidden"><abbr title="{{ __('Won') }}" class="no-underline">W</abbr></th>
                        <th scope="col" class="num">{{ __('Goals') }}</th>
                        <th scope="col" class="num max-md:hidden"><abbr title="{{ __('Fouls committed') }}" class="no-underline">{{ __('Fouls') }}</abbr></th>
                        <th scope="col" class="num max-sm:hidden">{{ __('Cards') }}</th>
                        <th scope="col" class="num max-sm:hidden"><abbr title="{{ __('Average rating, from 1 to 10') }}" class="no-underline">{{ __('Rating') }}</abbr></th>
                        <th scope="col" class="num">{{ __('Merit') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($players as $player)
                        <tr>
                            <td class="num display text-xl text-accent">{{ $player->played ? $players->firstItem() + $loop->index : '–' }}</td>
                            <td>
                                <a href="{{ route('players.show', $player) }}" class="flex items-center gap-3">
                                    <x-avatar :player="$player" />
                                    <span class="min-w-0">
                                        <span class="block font-semibold text-gray-900">{{ $player->full_name }}</span>
                                        <span class="block text-xs text-gray-600"><span class="lg:hidden">{{ $player->team->name }}</span><span class="max-lg:hidden">{{ $player->position_name }}</span></span>
                                        {{-- What the hidden columns say --}}
                                        <span class="mt-0.5 block text-xs text-gray-600 md:hidden"><span class="sm:hidden">{{ trans_choice(':count game|:count games', $player->played) }}, </span>{{ __(':count won', ['count' => $player->wins]) }}, {{ trans_choice(':count foul|:count fouls', $player->fouls_commited) }}</span>
                                        <span class="mt-0.5 block text-xs text-gray-600 sm:hidden">@if ($player->rating !== null)<span class="mr-3">★ {{ number_format($player->rating, 1) }}</span>@endif<x-cards :yellow="$player->yellow_cards" :red="$player->red_cards" /></span>
                                    </span>
                                </a>
                            </td>
                            <td class="max-lg:hidden">
                                <a href="{{ route('teams.show', $player->team) }}" class="block">{{ $player->team->name }}@unless ($event)<span class="block text-xs text-gray-600">{{ $player->team->category->name }}</span>@endunless</a>
                            </td>
                            <td class="num max-sm:hidden">{{ $player->played }}</td>
                            <td class="num max-md:hidden">{{ $player->wins }}</td>
                            <td class="num">{{ $player->goals }}</td>
                            <td class="num max-md:hidden">{{ $player->fouls_commited }}</td>
                            <td class="num whitespace-nowrap max-sm:hidden"><x-cards :yellow="$player->yellow_cards" :red="$player->red_cards" /></td>
                            <td class="num max-sm:hidden">{{ $player->rating === null ? '–' : number_format($player->rating, 1) }}</td>
                            <td class="num display text-2xl text-heading">{{ $player->merit }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-6">{{ $players->links() }}</div>
    @endif

    <section class="card mt-8 p-6">
        <h2 class="display text-2xl text-heading">{{ __('How merit works') }}</h2>
        <div class="mt-3">@include('results.partials.merit')</div>
    </section>
@endsection
