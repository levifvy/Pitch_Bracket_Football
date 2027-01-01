@extends('layouts.plantilla')

@section('content')
    @include('results.partials.header', ['title' => __('Overall results'), 'description' => $event ? __('Every team of the event in one table.') : __('All the teams of the league, ranked by score.')])

    @if ($teams->isEmpty())
        <x-empty-state :title="__('No teams yet')">{{ __('The table will fill up once teams are registered.') }}</x-empty-state>
    @elseif ($event)
        @include('events.partials.table', ['overall' => true, 'caption' => __('Overall ranking of :name', ['name' => $event->name])])
    @else
        @include('results.partials.standings', ['first' => $teams->firstItem()])
        <div class="mt-6">{{ $teams->links() }}</div>
    @endif
@endsection
