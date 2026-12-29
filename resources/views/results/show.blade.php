@extends('layouts.plantilla')

@section('title', $result->team->name . ' result')

@section('content')
    <x-page-header :title="$result->team->name" :description="$result->rival() ? 'Against ' . $result->rival()->name . ', ' . $result->game->game_date->format('j M Y') : ($result->carried_over ? 'Totals from before each match had its own result.' : 'Manual result.')" :back="route('results.list')" back-label="Results by team">
        @if ($result->game_id)
            <a href="{{ route('games.show', $result->game_id) }}" class="btn btn-secondary">Go to match</a>
        @elsecan('manage', $result)
            <a href="{{ route('results.edit', $result) }}" class="btn btn-secondary">Edit</a>
            <a href="{{ route('results.delete', $result) }}" class="btn btn-secondary text-danger hover:bg-danger-tint">Delete</a>
        @endif
    </x-page-header>

    @include('results.partials.summary')
@endsection
