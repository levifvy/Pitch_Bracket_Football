@extends('layouts.plantilla')

@section('title', 'Standings')

@section('content')
    <x-page-header title="Standings" description="Teams ranked by score.">
        <a href="{{ route('results.list') }}" class="btn btn-secondary">All results</a>
        @auth
            <a href="{{ route('results.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" />New result</a>
        @endauth
    </x-page-header>

    @if ($teams->isEmpty())
        <x-empty-state title="No teams yet">The table will fill up once teams are registered.</x-empty-state>
    @else
        <div x-data="{ category: '' }">
            <div class="mb-4 max-w-xs">
                <label for="category-filter" class="label">Category</label>
                <select id="category-filter" class="input" x-model="category">
                    <option value="">All categories</option>
                    @foreach ($teams->pluck('category')->unique('id')->sortBy('name') as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="card overflow-x-auto">
                <table class="data-table standings">
                    <thead>
                        <tr>
                            <th scope="col" class="num w-12">#</th>
                            <th scope="col">Team</th>
                            <th scope="col" class="num">Goals</th>
                            <th scope="col" class="num hidden md:table-cell">Fouls committed</th>
                            <th scope="col" class="num hidden md:table-cell">Fouls received</th>
                            <th scope="col" class="num hidden sm:table-cell">Cards</th>
                            <th scope="col" class="num">Score</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($teams as $team)
                            <tr x-show="!category || category === '{{ $team->category_id }}'">
                                {{-- Numbered with a CSS counter, so positions stay right when filtering --}}
                                <td class="num position display text-xl text-brand-600"></td>
                                <td>
                                    <a href="{{ route('teams.show', $team) }}" class="flex items-center gap-3">
                                        <x-crest :name="$team->name" class="max-sm:hidden" />
                                        <span class="min-w-0">
                                            <span class="block font-semibold text-gray-900">{{ $team->name }}</span>
                                            <span class="block text-xs text-gray-600">{{ $team->category->name }}</span>
                                        </span>
                                    </a>
                                </td>
                                <td class="num">{{ $team->goals }}</td>
                                <td class="num hidden md:table-cell">{{ $team->fouls_commited }}</td>
                                <td class="num hidden md:table-cell">{{ $team->fouls_received }}</td>
                                <td class="num hidden whitespace-nowrap sm:table-cell">
                                    <span title="Yellow cards">{{ $team->yellow_cards }} <span class="booking bg-yellow-400"></span></span>
                                    <span title="Red cards" class="ml-3">{{ $team->red_cards }} <span class="booking bg-red-600"></span></span>
                                </td>
                                <td class="num display text-2xl text-brand-950">{{ $team->score }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
