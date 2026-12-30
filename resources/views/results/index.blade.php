@extends('layouts.plantilla')

@section('content')
    @include('results.partials.header', ['title' => 'Overall results', 'description' => $event ? 'Every team of the event in one table.' : 'All the teams of the league, ranked by score.'])

    @if ($teams->isEmpty())
        <x-empty-state title="No teams yet">The table will fill up once teams are registered.</x-empty-state>
    @elseif ($event)
        @include('events.partials.table', ['overall' => true, 'caption' => 'Overall ranking of ' . $event->name])
    @else
        @include('results.partials.standings', ['first' => $teams->firstItem()])
        <div class="mt-6">{{ $teams->links() }}</div>
    @endif
@endsection
