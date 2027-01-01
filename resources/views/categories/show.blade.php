@extends('layouts.plantilla')

@section('title', $category->name)

@section('content')
    <x-page-header :title="$category->name" :description="$category->created_at ? __('Created on :date.', ['date' => $category->created_at->translatedFormat(__('j M Y'))]) : null" :back="$category->tournament ? route('events.show', $category->tournament) : route('categories.index')" :back-label="$category->tournament?->name ?? __('Categories')">
        <a href="{{ route('results.categories', ['category' => $category->id]) }}" class="btn btn-secondary">{{ __('Results') }}</a>
        <a href="{{ route('games.index', ['category' => $category->id]) }}" class="btn btn-secondary">{{ __('Games') }}</a>
        @can('manage', $category)
            <a href="{{ route('categories.edit', $category) }}" class="btn btn-secondary">{{ __('Edit') }}</a>
        @endcan
    </x-page-header>

    @if ($teams->isEmpty())
        <x-empty-state :title="__('No teams in this category')"><a href="{{ route('teams.create') }}" class="link">{{ __('Register a team') }}</a></x-empty-state>
    @else
        @include('results.partials.standings', ['first' => 1])
    @endif
@endsection
