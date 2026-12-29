@extends('layouts.plantilla')

@section('title', $category->name)

@section('content')
    <x-page-header :title="$category->name" :description="'Created on ' . ($category->created_at?->format('j M Y') ?? 'an unknown date') . '.'" :back="$category->tournament ? route('events.show', $category->tournament) : route('categories.index')" :back-label="$category->tournament?->name ?? 'Categories'">
        <a href="{{ route('results.categories', ['category' => $category->id]) }}" class="btn btn-secondary">Results</a>
        <a href="{{ route('games.index', ['category' => $category->id]) }}" class="btn btn-secondary">Games</a>
        @can('manage', $category)
            <a href="{{ route('categories.edit', $category) }}" class="btn btn-secondary">Edit</a>
        @endcan
    </x-page-header>

    @if ($teams->isEmpty())
        <x-empty-state title="No teams in this category"><a href="{{ route('teams.create') }}" class="link">Register a team</a></x-empty-state>
    @else
        @include('results.partials.standings', ['first' => 1])
    @endif
@endsection
