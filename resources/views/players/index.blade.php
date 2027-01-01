@extends('layouts.plantilla')

@section('title', __('Players'))

@section('content')
    <x-page-header :title="__('Players')">
        <a href="{{ route('results.players') }}" class="btn btn-secondary">{{ __('Player ranking') }}</a>
        <a href="{{ route('players.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" />{{ __('New player') }}</a>
    </x-page-header>

    <x-filters :clear="request()->hasAny(['q', 'team']) ? route('players.index') : null">
        <x-filter-select name="team" :label="__('Team')" :all="__('All teams')" :options="$teams->pluck('name', 'id')" />
        <x-filter-search :label="__('Player')" />
    </x-filters>

    @if ($players->isEmpty())
        <x-empty-state :title="__('No players to show')">{{ __('Add a player or change the filters.') }}</x-empty-state>
    @else
        <div class="card relative overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">{{ __('Player') }}</th>
                        <th scope="col" class="hidden sm:table-cell">{{ __('Position') }}</th>
                        <th scope="col" class="hidden md:table-cell">{{ __('Team') }}</th>
                        <th scope="col" class="num hidden lg:table-cell">{{ __('Age') }}</th>
                        <th scope="col"><span class="sr-only">{{ __('Actions') }}</span></th>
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
                                    <a href="{{ route('players.edit', $player) }}" class="btn-icon" title="{{ __('Edit') }}" aria-label="{{ __('Edit :name', ['name' => $player->name]) }}"><x-icon name="pencil" /></a>
                                    <x-delete-button :action="route('players.destroy', $player)" :message="__(':name will be deleted. This can\'t be undone.', ['name' => $player->full_name])" icon />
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
