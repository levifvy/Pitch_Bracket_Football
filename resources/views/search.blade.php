@extends('layouts.plantilla')

@section('title', $q === '' ? __('Search') : __('Search: :query', ['query' => $q]))

@section('content')
    <x-page-header :title="__('Search')" :description="$q === '' ? __('Write a name in the search box to begin.') : ($total ? __('Matches for “:query”.', ['query' => $q]) : null)" />

    @if ($q !== '' && $total === 0)
        <x-empty-state :title="__('Nothing matches “:query”', ['query' => $q])">{{ __('Check the spelling or try a shorter word.') }}</x-empty-state>
    @endif

    <div class="space-y-10">
        @foreach ($groups as $group => $items)
            @continue($items->isEmpty())
            <section>
                <h2 class="display mb-3 text-3xl text-heading">{{ __(Str::ucfirst($group)) }}</h2>
                @if ($group === 'games')
                    @include('games.partials.table', ['games' => $items])
                @else
                    <ul class="card divide-y divide-gray-100">
                        @foreach ($items as $item)
                            @php([$url, $name, $detail] = match ($group) {
                                'teams' => [route('teams.show', $item), $item->name, $item->category->name],
                                'players' => [route('players.show', $item), $item->full_name, $item->team->name . ', ' . $item->team->category->name],
                                'categories' => [route('results.categories', ['category' => $item->id]), $item->name, trans_choice(':count team|:count teams', $item->tournament_id ? $item->entrants_count : $item->teams_count)],
                            })
                            <li><a href="{{ $url }}" class="block px-5 py-3 hover:bg-tint"><span class="block font-semibold">{{ $name }}</span><span class="block text-sm text-gray-600">{{ $detail }}</span></a></li>
                        @endforeach
                    </ul>
                @endif
                @if ($items->count() === $limit)
                    <p class="mt-2 text-sm text-gray-600">{{ __('Only the first :count are shown. Add another word to narrow it down.', ['count' => $limit]) }}</p>
                @endif
            </section>
        @endforeach
    </div>

    @guest
        @if ($q !== '')
            <p class="mt-10 text-gray-600">{!! __(':link to search players and games too.', ['link' => '<a href="' . route('login') . '" class="link">' . e(__('Log in')) . '</a>']) !!}</p>
        @endif
    @endguest
@endsection
