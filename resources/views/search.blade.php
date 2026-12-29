@extends('layouts.plantilla')

@section('title', $q === '' ? 'Search' : "Search: $q")

@section('content')
    <x-page-header title="Search" :description="$q === '' ? 'Write a name in the search box to begin.' : ($total ? 'Matches for “' . $q . '”.' : null)" />

    @if ($q !== '' && $total === 0)
        <x-empty-state title="Nothing matches “{{ $q }}”">Check the spelling or try a shorter word.</x-empty-state>
    @endif

    <div class="space-y-10">
        @foreach ($groups as $group => $items)
            @continue($items->isEmpty())
            <section>
                <h2 class="display mb-3 text-3xl text-heading">{{ Str::ucfirst($group) }}</h2>
                @if ($group === 'games')
                    @include('games.partials.table', ['games' => $items])
                @else
                    <ul class="card divide-y divide-gray-100">
                        @foreach ($items as $item)
                            @php([$url, $name, $detail] = match ($group) {
                                'teams' => [route('teams.show', $item), $item->name, $item->category->name],
                                'players' => [route('players.show', $item), $item->full_name, $item->team->name . ', ' . $item->team->category->name],
                                'categories' => [route('results.categories', ['category' => $item->id]), $item->name, $item->teams_count . ' ' . Str::plural('team', $item->teams_count)],
                                'news' => [route('news.show', $item), $item->title, $item->source],
                            })
                            <li><a href="{{ $url }}" class="block px-5 py-3 hover:bg-tint"><span class="block font-semibold">{{ $name }}</span><span class="block text-sm text-gray-600">{{ $detail }}</span></a></li>
                        @endforeach
                    </ul>
                @endif
                @if ($items->count() === $limit)
                    <p class="mt-2 text-sm text-gray-600">Only the first {{ $limit }} are shown. Add another word to narrow it down.</p>
                @endif
            </section>
        @endforeach
    </div>

    @guest
        @if ($q !== '')
            <p class="mt-10 text-gray-600"><a href="{{ route('login') }}" class="link">Log in</a> to search players, games and news too.</p>
        @endif
    @endguest
@endsection
