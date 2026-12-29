@extends('layouts.plantilla')

@section('content')
    @include('results.partials.header', ['title' => 'Overall results', 'description' => 'All the teams, ranked by score.'])

    @if ($teams->isEmpty())
        <x-empty-state title="No teams yet">The table will fill up once teams are registered.</x-empty-state>
    @else
        @include('results.partials.standings', ['first' => $teams->firstItem()])
        <div class="mt-6">{{ $teams->links() }}</div>
    @endif
@endsection
