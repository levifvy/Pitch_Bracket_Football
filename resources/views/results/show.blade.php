@extends('layouts.plantilla')

@section('title', __('Result of :name', ['name' => $result->team->name]))

@section('content')
    <x-page-header :title="$result->team->name" :description="$result->rival() ? __('Against :team, :date', ['team' => $result->rival()->name, 'date' => $result->game->game_date->translatedFormat(__('j M Y'))]) : ($result->carried_over ? __('Totals from before each match had its own result.') : __('Manual result'))" :back="route('results.list')" :back-label="__('Results by team')">
        @if ($result->game_id)
            <a href="{{ route('games.show', $result->game_id) }}" class="btn btn-secondary">{{ __('Go to match') }}</a>
        @elsecan('manage', $result)
            <a href="{{ route('results.edit', $result) }}" class="btn btn-secondary">{{ __('Edit') }}</a>
            <a href="{{ route('results.delete', $result) }}" class="btn btn-secondary text-danger hover:bg-danger-tint">{{ __('Delete') }}</a>
        @endif
    </x-page-header>

    @include('results.partials.summary')
@endsection
