@extends('layouts.plantilla')

@section('content')
    @include('results.partials.header', ['title' => __('Results by category'), 'description' => $event ? __('Each championship has its own table.') : __('Each category has its own table.')])

    <x-filters>
        @if ($event)<input type="hidden" name="event" value="{{ $event->id }}">@endif
        <x-filter-select name="category" :label="$event ? __('Championship') : __('Category')" :all="$event ? __('All championships') : __('All categories')" :options="$names" />
    </x-filters>

    @forelse ($tables as $category)
        <section class="mb-10">
            <h2 class="display mb-3 text-3xl text-heading">{{ $names[$category->id] }}</h2>
            @if ($event)
                @include('events.partials.table', ['teams' => $category->teams, 'overall' => false, 'caption' => __('Ranking of :name', ['name' => $names[$category->id]])])
            @else
                @include('results.partials.standings', ['teams' => $category->teams, 'first' => 1])
            @endif
        </section>
    @empty
        <x-empty-state :title="__('No teams to show')">{{ __('Teams will show up here once they are registered in a category.') }}</x-empty-state>
    @endforelse
@endsection
