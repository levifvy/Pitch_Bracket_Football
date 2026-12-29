@extends('layouts.plantilla')

@section('title', 'Players')

@section('content')
    <x-page-header title="Players">
        <a href="{{ route('results.players') }}" class="btn btn-secondary">Player ranking</a>
        <a href="{{ route('players.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" />New player</a>
    </x-page-header>

    <x-filters :clear="request()->hasAny(['q', 'team']) ? route('players.index') : null">
        <x-filter-select name="team" label="Team" all="All teams" :options="$teams->pluck('name', 'id')" />
        <x-filter-search label="Player" />
    </x-filters>

    @if ($players->isEmpty())
        <x-empty-state title="No players to show">Add a player or change the filters.</x-empty-state>
    @else
        <div class="card relative overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Player</th>
                        <th scope="col" class="hidden sm:table-cell">Position</th>
                        <th scope="col" class="hidden md:table-cell">Team</th>
                        <th scope="col" class="num hidden lg:table-cell">Age</th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($players as $player)
                        <tr>
                            <td>
                                <a href="{{ route('players.show', $player) }}" class="flex items-center gap-3">
                                    <x-avatar :player="$player" />
                                    <span class="min-w-0">
                                        <span class="block font-semibold text-gray-900">{{ $player->full_name }}</span>
                                        <span class="block text-xs text-gray-600 md:hidden">{{ $player->team->name }}</span>
                                    </span>
                                </a>
                            </td>
                            <td class="hidden sm:table-cell">{{ $player->position_name }}</td>
                            <td class="hidden md:table-cell">
                                <a href="{{ route('teams.show', $player->team) }}" class="block">{{ $player->team->name }}<span class="block text-xs text-gray-600">{{ $player->team->category->name }}</span></a>
                            </td>
                            <td class="num hidden lg:table-cell">{{ $player->age }}</td>
                            <td>
                                @can('manage', $player)
                                <div class="flex justify-end">
                                    <a href="{{ route('players.edit', $player) }}" class="btn-icon" title="Edit" aria-label="Edit {{ $player->name }}"><x-icon name="pencil" /></a>
                                    <x-delete-button :action="route('players.destroy', $player)" message="{{ $player->full_name }} will be deleted. This can't be undone." icon />
                                </div>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-6">{{ $players->links() }}</div>
    @endif
@endsection
