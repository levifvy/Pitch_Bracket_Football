@extends('layouts.plantilla')

@section('content')
    @include('results.partials.header', ['title' => 'Results by player', 'description' => 'Players who have taken part in a match, ranked by goals.'])

    <x-filters>
        <x-filter-select name="category" label="Category" all="All categories" :options="$categories->pluck('name', 'id')" />
    </x-filters>

    @if ($players->isEmpty())
        <x-empty-state title="No player results yet">They show up when the result of a game says who played.</x-empty-state>
    @else
        <div class="card relative overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col" class="num w-12">#</th>
                        <th scope="col">Player</th>
                        <th scope="col" class="max-md:hidden">Team</th>
                        <th scope="col" class="num max-sm:hidden">Played</th>
                        <th scope="col" class="num max-md:hidden"><abbr title="Fouls committed" class="no-underline">Fouls</abbr></th>
                        <th scope="col" class="num">Cards</th>
                        <th scope="col" class="num">Goals</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($players as $player)
                        <tr>
                            <td class="num display text-xl text-accent">{{ $players->firstItem() + $loop->index }}</td>
                            <td>
                                <a href="{{ route('players.show', $player) }}" class="block">
                                    <span class="block font-semibold text-gray-900">{{ $player->full_name }}</span>
                                    <span class="block text-xs text-gray-600"><span class="md:hidden">{{ $player->team->name }}</span><span class="max-md:hidden">{{ $player->position_name }}</span></span>
                                </a>
                            </td>
                            <td class="max-md:hidden">
                                <a href="{{ route('teams.show', $player->team) }}" class="block">{{ $player->team->name }}<span class="block text-xs text-gray-600">{{ $player->team->category->name }}</span></a>
                            </td>
                            <td class="num max-sm:hidden">{{ $player->played }}</td>
                            <td class="num max-md:hidden">{{ $player->fouls }}</td>
                            <td class="num whitespace-nowrap"><x-cards :yellow="$player->yellow_cards" :red="$player->red_cards" /></td>
                            <td class="num display text-2xl text-heading">{{ $player->goals }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-6">{{ $players->links() }}</div>
    @endif
@endsection
