@extends('layouts.plantilla')

@section('content')
    @include('results.partials.header', ['title' => 'Results by category', 'description' => $event ? 'Each championship has its own table.' : 'Each category has its own table.'])

    <x-filters>
        @if ($event)<input type="hidden" name="event" value="{{ $event->id }}">@endif
        <x-filter-select name="category" :label="$event ? 'Championship' : 'Category'" :all="$event ? 'All championships' : 'All categories'" :options="$names" />
    </x-filters>

    @forelse ($tables as $category)
        <section class="mb-10">
            <h2 class="display mb-3 text-3xl text-heading">{{ $names[$category->id] }}</h2>
            @if ($event)
                @include('events.partials.table', ['teams' => $category->teams, 'overall' => false, 'caption' => 'Ranking of ' . $names[$category->id]])
            @else
                @include('results.partials.standings', ['teams' => $category->teams, 'first' => 1])
            @endif
        </section>
    @empty
        <x-empty-state title="No teams to show">Teams will show up here once they are registered in a category.</x-empty-state>
    @endforelse
@endsection
