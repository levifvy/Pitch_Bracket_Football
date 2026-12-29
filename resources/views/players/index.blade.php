@extends('layouts.plantilla')

@section('title', 'Players')

@section('content')
    <x-page-header title="Players">
        <a href="{{ route('players.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" />New player</a>
    </x-page-header>

    @if ($players->isEmpty())
        <x-empty-state title="No players yet">Add players once their team is registered.</x-empty-state>
    @else
        <div class="card overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Player</th>
                        <th scope="col" class="hidden sm:table-cell">Position</th>
                        <th scope="col" class="hidden md:table-cell">Team</th>
                        <th scope="col" class="num hidden lg:table-cell">Age</th>
                        <th scope="col" class="hidden lg:table-cell">NIF</th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($players as $player)
                        <tr>
                            <td>
                                <a href="{{ route('players.show', $player) }}" class="block">
                                    <span class="block font-semibold text-gray-900">{{ $player->name }} {{ $player->last_name }}</span>
                                    <span class="block text-xs text-gray-600 md:hidden">{{ $player->team->name }}</span>
                                </a>
                            </td>
                            <td class="hidden sm:table-cell">{{ str_replace('_', ' ', $player->position) }}</td>
                            <td class="hidden md:table-cell">
                                <a href="{{ route('teams.show', $player->team) }}" class="block">{{ $player->team->name }}<span class="block text-xs text-gray-600">{{ $player->team->category->name }}</span></a>
                            </td>
                            <td class="num hidden lg:table-cell">{{ $player->age }}</td>
                            <td class="hidden tabular-nums lg:table-cell">{{ $player->nif }}</td>
                            <td>
                                <div class="flex justify-end">
                                    <a href="{{ route('players.edit', $player) }}" class="btn-icon" title="Edit" aria-label="Edit {{ $player->name }}"><x-icon name="pencil" /></a>
                                    <x-delete-button :action="route('players.destroy', $player)" message="{{ $player->name }} {{ $player->last_name }} will be deleted. This can't be undone." icon />
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
