@extends('layouts.plantilla')

@section('content')
    @include('results.partials.header', ['title' => 'Results by team', 'description' => 'What each team did in every match, newest first.'])

    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <x-filters class="mb-0 grow">
            @if ($event)<input type="hidden" name="event" value="{{ $event->id }}">@endif
            <x-filter-select name="team" label="Team" all="All teams" :options="$teams->pluck('name', 'id')" />
        </x-filters>
        @if (! $event && auth()->check())
            <a href="{{ route('results.create') }}" class="btn btn-secondary"><x-icon name="plus" class="size-4" />Manual result</a>
        @endif
    </div>

    @if ($selected)
        <div class="mb-6">@include('results.partials.record', ['team' => $selected])</div>
    @endif

    @if ($results->isEmpty())
        <x-empty-state title="There are no results yet." />
    @else
        <div class="card relative overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Team</th>
                        <th scope="col" class="max-md:hidden">Rival</th>
                        <th scope="col" class="max-sm:hidden">Result</th>
                        <th scope="col" class="num">Goals</th>
                        <th scope="col" class="num"><abbr title="Goals against" class="no-underline">Against</abbr></th>
                        <th scope="col" class="num max-lg:hidden"><abbr title="Fouls committed" class="no-underline">Fouls</abbr></th>
                        <th scope="col" class="num max-sm:hidden">Cards</th>
                        <th scope="col" class="num">Score</th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($results as $result)
                        <tr>
                            <td>
                                <a href="{{ route('results.show', $result) }}" class="block">
                                    <span class="block font-semibold text-gray-900">{{ $result->team->name }}</span>
                                    <span class="block text-xs text-gray-600">{{ $names[$result->category_id] ?? $result->category->name }}@if ($result->rival())<span class="md:hidden">, vs {{ $result->rival()->name }}</span>@endif</span>
                                </a>
                            </td>
                            <td class="max-md:hidden">
                                @if ($rival = $result->rival())
                                    {{ $rival->name }}<span class="block text-xs text-gray-600">{{ $result->game->game_date->format('j M Y') }}</span>
                                @else
                                    <span class="text-gray-600">{{ $result->carried_over ? 'Previous totals' : 'Manual result' }}</span>
                                @endif
                            </td>
                            <td class="max-sm:hidden">{{ $result->outcome() ?? '–' }}</td>
                            <td class="num">{{ $result->goals }}</td>
                            <td class="num">{{ $result->goals_against ?? '–' }}</td>
                            <td class="num max-lg:hidden">{{ $result->fouls_commited }}</td>
                            <td class="num whitespace-nowrap max-sm:hidden"><x-cards :yellow="$result->yellow_cards" :red="$result->red_cards" /></td>
                            <td class="num display text-xl text-heading">{{ $result->score }}</td>
                            <td>
                                @can('manage', $result)
                                    <div class="flex justify-end">
                                        <a href="{{ $result->game_id ? route('games.show', $result->game_id) : route('results.edit', $result) }}" class="btn-icon" title="Edit" aria-label="Edit result"><x-icon name="pencil" /></a>
                                        @unless ($result->game_id)
                                            <a href="{{ route('results.delete', $result) }}" class="btn-icon btn-icon-danger" title="Delete" aria-label="Delete result"><x-icon name="trash" /></a>
                                        @endunless
                                    </div>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-6">{{ $results->links() }}</div>
    @endif
@endsection
